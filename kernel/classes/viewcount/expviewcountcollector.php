<?php
/**
 * File containing the expViewCountCollector class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Brings the access logs of every node that serves an installation to the one node that counts them
 * (exp:viewcount:collect, the cronjob part view_count_collect).
 *
 * Each node's web server writes its own access log, so a counter that reads the log of the node it runs on misses
 * every visit the other nodes served. With logfile.ini [ViewCountSettings] Nodes[] set, one run:
 *
 * 1. asks PrimaryCommand whether this node is the one that counts (exit 0: yes, 1: no, anything else: no answer);
 *    empty, this node always counts. Elsewhere the run ends here, so one node counts at a time;
 * 2. takes over the count state and the copies of the node that counted before (from every other node, the newer
 *    file wins), so a node taking over goes on where the other one stopped. A state names its log's inode, which
 *    differs from disk to disk; the reader knows a log by its first line too (event "moved"), so nothing is counted
 *    twice when the state moved;
 * 3. copies each configured access log of each node, and its rotated copies (RotatedSuffixes[]), to
 *    <MirrorDir>/<node>/<the log's path>. A log that grew is appended to (only the new bytes cross the network);
 *    one that was rotated or replaced is copied anew. A node or log that cannot be reached is a warning, caught up
 *    by the next run.
 *
 * exp:viewcount:update then reads every copy, each with a resume state of its own.
 *
 * A remote node is reached with RemoteShell (ssh by default) and rsync, as the user the run is for: that user needs
 * a key the other nodes accept and read access to their logs. A run as root (--allow-root-user, e.g. for the logs of
 * Plesk's /var/www/vhosts/system/) gives the copies to the owner of the state folder.
 */
class expViewCountCollector
{
    /** Report format version. */
    const FORMAT = 'exp-viewcount-collect/1';

    /** Exit codes. */
    const EXIT_OK = 0;
    const EXIT_ERROR = 1;

    /** @var expViewCountConfiguration */
    private $config;

    /** @var array */
    private $options;

    /** @var callable string command => array( int exit code, string output ) */
    private $shell;

    /** @var callable|null string node, string path => string|null: the node's file as a local path (tests) */
    private $remotePath;

    /**
     * @param expViewCountConfiguration $config
     * @param array $options dry_run (bool), force (bool: no primary check), progress (callable)
     * @param array $services shell (callable command => array( exit, output )), remote_path (callable node, path =>
     *                        a local path for that node's file, in place of RemoteShell and rsync: tests)
     */
    public function __construct( expViewCountConfiguration $config, array $options = array(), array $services = array() )
    {
        $this->config = $config;
        $this->options = $options + array( 'dry_run' => false, 'force' => false, 'progress' => null );
        $this->shell = isset( $services['shell'] ) ? $services['shell'] : array( __CLASS__, 'shell' );
        $this->remotePath = isset( $services['remote_path'] ) ? $services['remote_path'] : null;
    }

    /** The file in MirrorDir in which the collecting node notes itself: "<node> <unix time>". */
    const MARKER = '.collected-by';

    /**
     * Whether exp:viewcount:update and updateviewcount.php count on this node: in a cluster (Nodes[]) PrimaryCommand's
     * answer, or with UpdateFollowsCollect=enabled the note of the last exp:viewcount:collect (this node, at most
     * MarkerMaxAge seconds old), for a count that runs as a user who cannot ask the load balancer itself.
     *
     * @param array $settings expViewCountConfiguration::settings()
     * @return bool|null true count here, false not here, null no answer
     */
    public static function countsHere( array $settings )
    {
        if ( empty( $settings['nodes'] ) )
            return true;
        if ( empty( $settings['update_follows_collect'] ) )
            return self::isPrimary( $settings );
        $note = @file_get_contents( rtrim( $settings['mirror_dir'], '/' ) . '/' . self::MARKER );
        if ( $note === false || !preg_match( '/^(\S+)\s+(\d+)/', trim( $note ), $m ) )
            return false;
        return $m[1] === (string)$settings['node_name'] && time() - (int)$m[2] <= (int)$settings['marker_max_age'];
    }

    /**
     * Whether this node counts: PrimaryCommand's answer (true, false, null for none), true when it is empty.
     *
     * @param array $settings expViewCountConfiguration::settings()
     * @param callable|null $shell
     * @return bool|null
     */
    public static function isPrimary( array $settings, $shell = null )
    {
        $command = isset( $settings['primary_command'] ) ? trim( (string)$settings['primary_command'] ) : '';
        if ( $command === '' )
            return true;
        list( $exit ) = call_user_func( $shell ?: array( __CLASS__, 'shell' ), $command );
        if ( $exit === 0 )
            return true;
        return $exit === 1 ? false : null;
    }

    /**
     * Does the run.
     *
     * @return array the report: format, node, nodes, primary, dry_run, pulled, logs (list of hash node, log, mirror,
     *               action), errors, warnings, exit_code
     */
    public function run()
    {
        $settings = $this->config->settings();
        $me = (string)$settings['node_name'];
        $report = array( 'format' => self::FORMAT, 'node' => $me, 'nodes' => $settings['nodes'], 'primary' => null,
                         'dry_run' => (bool)$this->options['dry_run'], 'mirror_dir' => $settings['mirror_dir'],
                         'pulled' => array(), 'logs' => array(), 'errors' => array(), 'warnings' => array(), 'exit_code' => self::EXIT_OK );
        if ( !$settings['nodes'] )
        {
            $report['warnings'][] = 'logfile.ini [ViewCountSettings] Nodes[] is empty: every node counts its own log (exp:viewcount:update), nothing to collect';
            return $report;
        }
        if ( !in_array( $me, $settings['nodes'], true ) )
            $report['warnings'][] = "this node ($me) is not in Nodes[]: set [ViewCountSettings] NodeName to its name there";

        $primary = $this->options['force'] ? true : self::isPrimary( $settings, $this->shell );
        $report['primary'] = $primary;
        if ( $primary === null )
        {
            $report['errors'][] = 'PrimaryCommand gave no answer (an exit code other than 0 or 1): nothing collected';
            $report['exit_code'] = self::EXIT_ERROR;
            return $report;
        }
        $marker = rtrim( $settings['mirror_dir'], '/' ) . '/' . self::MARKER;
        if ( $primary === false )
        {
            // another node counts now: a count here must not follow an old note of this node
            if ( !$this->options['dry_run'] && is_file( $marker ) )
                @unlink( $marker );
            return $report;
        }

        // 2. the state and the copies of the node that counted before
        foreach ( $settings['nodes'] as $node )
        {
            if ( $node === $me )
                continue;
            $this->progress( "state of $node" );
            $ok = $this->pullNewer( $node, $settings['state_dir'] );
            if ( $ok && strpos( $settings['mirror_dir'] . '/', rtrim( $settings['state_dir'], '/' ) . '/' ) !== 0 )
                $ok = $this->pullNewer( $node, $settings['mirror_dir'] );
            if ( $ok )
                $report['pulled'][] = $node;
            else
                $report['warnings'][] = "$node: its count state could not be read (not reachable, or nothing there yet)";
        }

        // 3. every node's copy of every log
        $mirrored = 0;
        foreach ( $this->config->collectLogs() as $log )
        {
            foreach ( $settings['nodes'] as $node )
            {
                $mirror = expViewCountConfiguration::mirrorPath( $settings['mirror_dir'], $node, $log );
                $entry = array( 'node' => $node, 'log' => $log, 'mirror' => $mirror, 'action' => '' );
                $action = $this->mirror( $node, $log, $mirror );
                $entry['action'] = $action;
                if ( $action === 'missing' )
                {
                    // a log another node does not have (a host it does not serve) is no fault
                    $report['logs'][] = $entry;
                    continue;
                }
                if ( $action === 'failed' )
                    $report['warnings'][] = "$node: $log could not be copied; the next run catches up";
                else
                {
                    ++$mirrored;
                    foreach ( $settings['rotated_suffixes'] as $suffix )
                        $this->copyWhole( $node, $log . $suffix, $mirror . $suffix );
                }
                $report['logs'][] = $entry;
            }
        }
        if ( !$this->options['dry_run'] && $mirrored && self::ensureDir( $settings['mirror_dir'] ) )
            @file_put_contents( $marker, $me . ' ' . time() . "\n" );
        if ( !$this->options['dry_run'] )
            $this->giveToOwner( $settings );
        if ( $this->config->collectLogs() && !$mirrored )
        {
            $report['errors'][] = 'no access log could be copied from any node';
            $report['exit_code'] = self::EXIT_ERROR;
        }
        return $report;
    }

    /**
     * Copies a node's log to its mirror: appends what the log has more when the mirror is its beginning (the same
     * first line, not longer), else copies it anew.
     *
     * @return string appended, copied, unchanged, missing, failed (dry run: would-append, would-copy)
     */
    private function mirror( $node, $log, $mirror )
    {
        $local = $this->localPath( $node, $log );
        if ( $local !== null )
        {
            $source = expViewCountLogReader::statFile( $local );
            if ( $source === null )
                return 'missing';
            $target = expViewCountLogReader::statFile( $mirror );
            $append = $target !== null && $target['head'] !== '' && $target['head'] === $source['head'] && $target['size'] <= $source['size'];
            if ( $append && $target['size'] === $source['size'] )
                return 'unchanged';
            if ( $this->options['dry_run'] )
                return $append ? 'would-append' : 'would-copy';
            if ( !self::ensureDir( dirname( $mirror ) ) )
                return 'failed';
            return ( $append ? self::appendTail( $local, $mirror, $target['size'] ) : self::copyFile( $local, $mirror ) ) ? ( $append ? 'appended' : 'copied' ) : 'failed';
        }
        // a remote node: rsync, which sends only what differs
        list( $exit ) = call_user_func( $this->shell, $this->remoteCommand( $node, array( 'test', '-r', $log ) ) );
        if ( $exit !== 0 )
            return $exit === 1 ? 'missing' : 'failed';
        if ( $this->options['dry_run'] )
            return 'would-copy';
        if ( !self::ensureDir( dirname( $mirror ) ) )
            return 'failed';
        list( $exit ) = call_user_func( $this->shell, $this->rsyncCommand( array( '-t', '--inplace' ), $node, $log, $mirror ) );
        return $exit === 0 ? 'copied' : 'failed';
    }

    /** A rotated copy, as it is (it no longer grows): only when it is not there yet or changed. */
    private function copyWhole( $node, $file, $mirror )
    {
        if ( $this->options['dry_run'] )
            return;
        $local = $this->localPath( $node, $file );
        if ( $local !== null )
        {
            clearstatcache();
            if ( !is_file( $local ) )
                return;
            if ( is_file( $mirror ) && filesize( $mirror ) === filesize( $local ) && filemtime( $mirror ) >= filemtime( $local ) )
                return;
            if ( self::ensureDir( dirname( $mirror ) ) )
                self::copyFile( $local, $mirror );
            return;
        }
        call_user_func( $this->shell, $this->rsyncCommand( array( '-t' ), $node, $file, $mirror ) );
    }

    /**
     * Takes the files of another node's folder that are newer than this node's copy (lock files left out).
     *
     * @return bool false when the node could not be read
     */
    private function pullNewer( $node, $dir )
    {
        $local = $this->localPath( $node, $dir );
        if ( $local !== null )
        {
            if ( !is_dir( $local ) )
                return false;
            if ( !$this->options['dry_run'] )
                self::syncNewer( $local, $dir );
            return true;
        }
        if ( $this->options['dry_run'] )
            return true;
        if ( !self::ensureDir( $dir ) )
            return false;
        list( $exit ) = call_user_func( $this->shell, $this->rsyncCommand( array( '-a', '--update', '--inplace', '--exclude=*.lock' ), $node,
                                                                           rtrim( $dir, '/' ) . '/', rtrim( $dir, '/' ) . '/' ) );
        return $exit === 0;
    }

    /** The node's file as a local path: this node's own, or one the remote_path service maps (tests); null for remote. */
    private function localPath( $node, $path )
    {
        if ( $this->remotePath !== null )
            return call_user_func( $this->remotePath, $node, $path );
        $settings = $this->config->settings();
        return $node === $settings['node_name'] ? $path : null;
    }

    /** @return string the shell command that runs $argv on $node with RemoteShell */
    private function remoteCommand( $node, array $argv )
    {
        $settings = $this->config->settings();
        return $settings['remote_shell'] . ' ' . escapeshellarg( $node ) . ' ' . escapeshellarg( implode( ' ', array_map( 'escapeshellarg', $argv ) ) );
    }

    /** @return string rsync of $node:$from to the local $to over RemoteShell */
    private function rsyncCommand( array $options, $node, $from, $to )
    {
        $settings = $this->config->settings();
        return 'rsync ' . implode( ' ', array_map( 'escapeshellarg', $options ) ) . ' -e ' . escapeshellarg( $settings['remote_shell'] )
               . ' ' . escapeshellarg( $node . ':' . $from ) . ' ' . escapeshellarg( $to );
    }

    /** A run as root gives the state and the copies to the owner of the state folder's parent (the var folder). */
    private function giveToOwner( array $settings )
    {
        if ( !function_exists( 'posix_geteuid' ) || posix_geteuid() !== 0 )
            return;
        $owner = @fileowner( dirname( rtrim( $settings['state_dir'], '/' ) ) );
        $group = @filegroup( dirname( rtrim( $settings['state_dir'], '/' ) ) );
        if ( $owner === false || $owner === 0 )
            return;
        foreach ( array_unique( array( $settings['state_dir'], $settings['mirror_dir'] ) ) as $dir )
            if ( is_dir( $dir ) )
                call_user_func( $this->shell, 'chown -R ' . (int)$owner . ':' . (int)$group . ' ' . escapeshellarg( $dir ) );
    }

    private function progress( $message )
    {
        if ( is_callable( $this->options['progress'] ) )
            call_user_func( $this->options['progress'], $message );
    }

    /** Appends the bytes of $from after $offset to $to. */
    public static function appendTail( $from, $to, $offset )
    {
        $in = @fopen( $from, 'rb' );
        $out = @fopen( $to, 'ab' );
        if ( !$in || !$out )
        {
            if ( $in )
                fclose( $in );
            if ( $out )
                fclose( $out );
            return false;
        }
        fseek( $in, (int)$offset );
        $ok = stream_copy_to_stream( $in, $out ) !== false;
        fclose( $in );
        fclose( $out );
        return $ok;
    }

    /** Copies $from to $to through a temporary file, so a reader never sees half of it. */
    public static function copyFile( $from, $to )
    {
        $tmp = $to . '.collect-' . getmypid();
        if ( !@copy( $from, $tmp ) )
            return false;
        @touch( $tmp, (int)@filemtime( $from ) );
        return @rename( $tmp, $to );
    }

    /** The files of $from newer than (or missing in) $to, copied there; *.lock left out. */
    public static function syncNewer( $from, $to )
    {
        $from = rtrim( $from, '/' );
        $to = rtrim( $to, '/' );
        if ( !is_dir( $from ) )
            return;
        $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $from, FilesystemIterator::SKIP_DOTS ) );
        foreach ( $items as $file )
        {
            if ( !$file->isFile() || substr( $file->getFilename(), -5 ) === '.lock' )
                continue;
            $target = $to . substr( $file->getPathname(), strlen( $from ) );
            if ( is_file( $target ) && filemtime( $target ) >= $file->getMTime() )
                continue;
            if ( self::ensureDir( dirname( $target ) ) )
                self::copyFile( $file->getPathname(), $target );
        }
    }

    private static function ensureDir( $dir )
    {
        // the mode of the installation's settings and limits (eZDir::directoryPermission(), EZP_DIR_MODE_MAX)
        return is_dir( $dir ) || eZDir::mkdir( $dir, false, true ) || is_dir( $dir );
    }

    /**
     * Runs a shell command.
     *
     * @param string $command
     * @return array exit code, output
     */
    public static function shell( $command )
    {
        $output = array();
        $exit = 0;
        exec( $command . ' 2>&1', $output, $exit );
        return array( (int)$exit, implode( "\n", $output ) );
    }

    /**
     * The report as lines of text.
     *
     * @param array $report
     * @return string[]
     */
    public static function lines( array $report )
    {
        $lines = array();
        if ( $report['primary'] === false )
            $lines[] = "skipped: {$report['node']} is not the node that counts (PrimaryCommand)";
        foreach ( $report['pulled'] as $node )
            $lines[] = "state taken over from $node (newer files)";
        $counts = array();
        foreach ( $report['logs'] as $log )
            $counts[$log['action']] = ( isset( $counts[$log['action']] ) ? $counts[$log['action']] : 0 ) + 1;
        if ( $report['logs'] )
        {
            ksort( $counts );
            $parts = array();
            foreach ( $counts as $action => $n )
                $parts[] = "$n $action";
            $lines[] = count( $report['logs'] ) . ' log(s) of ' . count( $report['nodes'] ) . ' node(s) into ' . $report['mirror_dir'] . ': ' . implode( ', ', $parts );
        }
        foreach ( $report['warnings'] as $warning )
            $lines[] = 'Warning: ' . $warning;
        foreach ( $report['errors'] as $error )
            $lines[] = 'Error: ' . $error;
        return $lines;
    }
}
