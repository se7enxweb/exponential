<?php
/**
 * The view counter in a cluster, without a database or ssh: every node is a folder of its own (the collector's
 * remote_path service), the alias lookup, the node check and the writer are stand-ins.
 *
 * - every node's log of every host is copied and counted, each line once;
 * - a log that grew is appended to, and the next count reads only the new lines;
 * - a rotated log: the rest of the rotated copy, then the new log, nothing lost or counted twice;
 * - a state taken over from another node (other inodes: another disk) goes on where it stopped (the event "moved"),
 *   where it used to count the whole log again (kracker.org, 2026-11-26);
 * - only the node PrimaryCommand names collects; a command without an answer is an error.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expViewCountTestFiles.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expViewCountCollectorTest extends PHPUnit\Framework\TestCase
{
    use expViewCountTestFiles;

    /** @var array[] the counts the writer was given */
    private $written = array();

    /** @var array alias => node */
    private $aliases = array( 'news' => 10, 'about' => 12, 'contact' => 20 );

    protected function tearDown(): void
    {
        $this->removeViewCountDir();
    }

    /** The folder that stands for a node's file system. */
    private function nodeRoot( $node )
    {
        return $this->viewCountDir() . '/node-' . $node;
    }

    /** Writes lines to a node's log (appended). */
    private function nodeLog( $node, $log, array $lines )
    {
        $file = $this->nodeRoot( $node ) . $log;
        if ( !is_dir( dirname( $file ) ) )
            mkdir( dirname( $file ), 0775, true );
        file_put_contents( $file, implode( '', $lines ), FILE_APPEND );
        return $file;
    }

    /**
     * The configuration of node $me: the sites read the copies in $me's mirror folder, as fromINI() does with Nodes[].
     */
    private function config( $me, array $logs, array $nodes, array $settings = array() )
    {
        $state = $this->nodeRoot( $me ) . '/var/viewcount';
        $mirrorDir = $state . '/nodes';
        $sites = array();
        foreach ( $logs as $log => $siteName )
            foreach ( $nodes as $node )
                if ( is_file( expViewCountConfiguration::mirrorPath( $mirrorDir, $node, $log ) ) )
                    $sites[] = new expViewCountSite( array( 'name' => $siteName, 'logFile' => expViewCountConfiguration::mirrorPath( $mirrorDir, $node, $log ),
                                                        'indexPage' => '/content/view/full/2' ) );
        return new expViewCountConfiguration( $settings + array( 'state_dir' => $state, 'mirror_dir' => $mirrorDir, 'lock_timeout' => 0,
                                                                 'nodes' => $nodes, 'node_name' => $me ), $sites );
    }

    /** The collector of node $me over the folders of the nodes, and the logs it copies. */
    private function collector( $me, array $logs, array $nodes, array $settings = array(), array $options = array() )
    {
        $config = $this->config( $me, $logs, $nodes, $settings );
        // collectLogs(): the configured logs, not the copies
        $configured = new expViewCountConfiguration( $config->settings(), array_map( function ( $log ) {
            return new expViewCountSite( array( 'name' => 'x', 'logFile' => $log ) );
        }, array_keys( $logs ) ) );
        return new expViewCountCollector( $configured, $options, array(
            'remote_path' => function ( $node, $path ) {
                // a path below a node's var folder (state, copies) is that node's own; a log is below its root
                if ( strpos( $path, $this->viewCountDir() ) === 0 )
                    return preg_replace( '#/node-[^/]+/#', '/node-' . $node . '/', $path, 1 );
                return $this->nodeRoot( $node ) . $path;
            },
            'shell' => function ( $command ) {
                return array( (int)trim( $command, 'exit ' ), '' );
            },
        ) );
    }

    private function countViews( $me, array $logs, array $nodes )
    {
        $this->written = array();
        $config = $this->config( $me, $logs, $nodes );
        $resolver = new expViewCountPathResolver( function ( $path ) {
            $key = mb_strtolower( $path );
            return isset( $this->aliases[$key] ) ? $this->aliases[$key] : false;
        }, array(), function () {} );
        $report = ( new expViewCountUpdater( $config, array( 'legacy_dir' => $this->viewCountDir() . '/legacy' ), array(
            'resolver' => $resolver,
            'matcher' => function ( $host, $port, array $elements ) { return array( 'site', 0 ); },
            'writer' => function ( array $counts ) { $this->written[] = $counts; return true; },
            'node_exists' => function ( array $ids ) { return $ids; },
            'node_name' => function ( $id ) { return "Node $id"; },
        ) ) )->run();
        $this->assertSame( expViewCountUpdater::EXIT_OK, $report['exit_code'], implode( "\n", expViewCountUpdater::lines( $report ) ) );
        $total = array();
        foreach ( $this->written as $counts )
            foreach ( $counts as $node => $n )
                $total[$node] = ( isset( $total[$node] ) ? $total[$node] : 0 ) + $n;
        ksort( $total );
        return $total;
    }

    public function testEveryNodesLogOfEveryHostIsCopiedAndCountedOnce()
    {
        $logs = array( '/logs/www.example.com/access_log' => 'site', '/logs/shop.example.com/access_log' => 'site' );
        $nodes = array( 'web1', 'web2' );
        $this->nodeLog( 'web1', '/logs/www.example.com/access_log', array( self::combined( '/news' ), self::combined( '/about' ) ) );
        $this->nodeLog( 'web2', '/logs/www.example.com/access_log', array( self::combined( '/news' ) ) );
        $this->nodeLog( 'web2', '/logs/shop.example.com/access_log', array( self::combined( '/contact' ) ) );

        $report = $this->collector( 'web1', $logs, $nodes )->run();
        $this->assertSame( expViewCountCollector::EXIT_OK, $report['exit_code'], implode( "\n", expViewCountCollector::lines( $report ) ) );
        $actions = array_count_values( array_column( $report['logs'], 'action' ) );
        $this->assertSame( 3, $actions['copied'] );
        $this->assertSame( 1, $actions['missing'], 'web1 has no log of the shop host: no fault' );
        $this->assertSame( array( 10 => 2, 12 => 1, 20 => 1 ), $this->countViews( 'web1', $logs, $nodes ) );

        // the logs grow: appended to the copies, only the new lines counted
        $this->nodeLog( 'web2', '/logs/www.example.com/access_log', array( self::combined( '/about' ) ) );
        $report = $this->collector( 'web1', $logs, $nodes )->run();
        $this->assertContains( 'appended', array_column( $report['logs'], 'action' ) );
        $this->assertContains( 'unchanged', array_column( $report['logs'], 'action' ) );
        $this->assertSame( array( 12 => 1 ), $this->countViews( 'web1', $logs, $nodes ) );
        $this->assertSame( array(), $this->countViews( 'web1', $logs, $nodes ), 'nothing new: nothing counted' );
    }

    public function testARotatedLogIsReadToItsEndThenTheNewLog()
    {
        $logs = array( '/logs/access_log' => 'site' );
        $nodes = array( 'web1' );
        $file = $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/news' ) ) );
        $this->collector( 'web1', $logs, $nodes, array( 'rotated_suffixes' => array( '.1' ) ) )->run();
        $this->assertSame( array( 10 => 1 ), $this->countViews( 'web1', $logs, $nodes ) );

        // two more lines, then the web server's log is rotated (moved to .1) and a new one started
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/about' ), self::combined( '/about' ) ) );
        rename( $file, $file . '.1' );
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/contact', 200, 'Mozilla/5.0 (X11) Firefox/141.0' ) ) );
        $report = $this->collector( 'web1', $logs, $nodes, array( 'rotated_suffixes' => array( '.1' ) ) )->run();
        $this->assertSame( 'copied', $report['logs'][0]['action'], 'another first line: copied anew' );
        $this->assertSame( array( 12 => 2, 20 => 1 ), $this->countViews( 'web1', $logs, $nodes ) );
    }

    public function testAStateTakenOverFromAnotherNodeGoesOnWhereItStopped()
    {
        $logs = array( '/logs/access_log' => 'site' );
        $nodes = array( 'web1', 'web2' );
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/news' ), self::combined( '/about' ) ) );
        $this->nodeLog( 'web2', '/logs/access_log', array( self::combined( '/contact' ) ) );
        $this->collector( 'web1', $logs, $nodes )->run();
        $this->assertSame( array( 10 => 1, 12 => 1, 20 => 1 ), $this->countViews( 'web1', $logs, $nodes ) );

        // web2 takes over: the state and the copies of web1 (new files, so other inodes), then one new line on web1
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/news' ) ) );
        $report = $this->collector( 'web2', $logs, $nodes )->run();
        $this->assertSame( array( 'web1' ), $report['pulled'] );
        $this->assertSame( array( 10 => 1 ), $this->countViews( 'web2', $logs, $nodes ), 'only the new line: the state was taken over, not started anew' );
    }

    public function testTheReaderKnowsAMovedLogByItsFirstLine()
    {
        $file = $this->viewCountDir() . '/logs/access_log';
        file_put_contents( $file, self::combined( '/news' ) . self::combined( '/about' ) );
        $reader = new expViewCountLogReader( $file );
        $current = $reader->stat();
        $entry = array( 'inode' => $current['inode'] + 1000, 'device' => $current['device'] + 1, 'offset' => 10, 'head' => $current['head'] );
        $plan = $reader->plan( $entry, $current );
        $this->assertSame( 'moved', $plan['event'] );
        $this->assertSame( 10, $plan['segments'][0]['start'] );
        $entry['head'] = sha1( 'another log' );
        $this->assertNotSame( 'moved', $reader->plan( $entry, $current )['event'], 'another first line is another log' );
        $entry['head'] = $current['head'];
        $entry['offset'] = $current['size'] + 1;
        $this->assertNotSame( 'moved', $reader->plan( $entry, $current )['event'], 'shorter than the offset: not the same log' );
    }

    public function testOnlyTheNodeThePrimaryCommandNamesCollects()
    {
        $logs = array( '/logs/access_log' => 'site' );
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/news' ) ) );
        $report = $this->collector( 'web1', $logs, array( 'web1' ), array( 'primary_command' => 'exit 1' ) )->run();
        $this->assertFalse( $report['primary'] );
        $this->assertSame( array(), $report['logs'] );
        $this->assertSame( expViewCountCollector::EXIT_OK, $report['exit_code'] );
        $report = $this->collector( 'web1', $logs, array( 'web1' ), array( 'primary_command' => 'exit 3' ) )->run();
        $this->assertNull( $report['primary'] );
        $this->assertSame( expViewCountCollector::EXIT_ERROR, $report['exit_code'] );
        $report = $this->collector( 'web1', $logs, array( 'web1' ), array( 'primary_command' => 'exit 1' ), array( 'force' => true ) )->run();
        $this->assertSame( 'copied', $report['logs'][0]['action'], '--force collects anyway' );
    }

    /** UpdateFollowsCollect: the count runs where the last collect noted itself, not after another node took over. */
    public function testTheCountCanFollowTheCollect()
    {
        $logs = array( '/logs/access_log' => 'site' );
        $this->nodeLog( 'web1', '/logs/access_log', array( self::combined( '/news' ) ) );
        $follow = array( 'update_follows_collect' => true, 'marker_max_age' => 3600 );
        $settings = $this->config( 'web1', $logs, array( 'web1', 'web2' ), $follow )->settings();
        $this->assertFalse( expViewCountCollector::countsHere( $settings ), 'no collect yet: no count' );
        $this->collector( 'web1', $logs, array( 'web1', 'web2' ), $follow )->run();
        $this->assertTrue( expViewCountCollector::countsHere( $settings ) );
        $this->assertFalse( expViewCountCollector::countsHere( array( 'node_name' => 'web2' ) + $settings ), 'the note names web1' );
        $this->assertFalse( expViewCountCollector::countsHere( array( 'marker_max_age' => -1 ) + $settings ), 'an old note is not followed' );
        // web1 no longer counts: its collect removes the note
        $this->collector( 'web1', $logs, array( 'web1', 'web2' ), $follow + array( 'primary_command' => 'exit 1' ) )->run();
        $this->assertFalse( expViewCountCollector::countsHere( $settings ) );
        $this->assertTrue( expViewCountCollector::countsHere( array( 'nodes' => array() ) + $settings ), 'without Nodes[] every node counts' );
    }

    /**
     * The state folder, the copies' folder and every folder below it are private: never wider than 0770, even with
     * the default [FileSettings] StorageDirPermissions=0777 (they were made 0777 before).
     */
    public function testTheStateAndCopyFoldersAreNeverOpenToOtherUsers()
    {
        // Windows has no POSIX modes: fileperms() reports every folder as 0777 there
        if ( DIRECTORY_SEPARATOR === '\\' )
            $this->markTestSkipped( 'folder modes are POSIX only' );
        $ini = eZINI::instance( 'site.ini' );
        $saved = $ini->variable( 'FileSettings', 'StorageDirPermissions' );
        $ini->setVariable( 'FileSettings', 'StorageDirPermissions', '0777' );
        try
        {
            $logs = array( '/logs/www.example.com/access_log' => 'site' );
            $this->nodeLog( 'web1', '/logs/www.example.com/access_log', array( self::combined( '/news' ) ) );
            $this->nodeLog( 'web2', '/logs/www.example.com/access_log', array( self::combined( '/about' ) ) );
            $report = $this->collector( 'web1', $logs, array( 'web1', 'web2' ) )->run();
            $this->assertSame( expViewCountCollector::EXIT_OK, $report['exit_code'], implode( "\n", expViewCountCollector::lines( $report ) ) );
            $this->countViews( 'web1', $logs, array( 'web1', 'web2' ) );

            $state = $this->nodeRoot( 'web1' ) . '/var/viewcount';
            $folders = array( $state );
            $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $state, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
            foreach ( $items as $item )
                if ( $item->isDir() )
                    $folders[] = $item->getPathname();
            $this->assertContains( $state . '/nodes', $folders );
            $this->assertGreaterThan( 2, count( $folders ), 'the copies have folders of their own' );
            foreach ( $folders as $folder )
            {
                $mode = fileperms( $folder ) & 0777;
                $this->assertSame( 0, $mode & 0007, sprintf( '%s is %04o: open to other users', $folder, $mode ) );
                $this->assertSame( $mode, $mode & expViewCountState::DIR_MODE_MAX );
            }
            $this->assertSame( 0770, expViewCountState::directoryMode() );
            $ini->setVariable( 'FileSettings', 'StorageDirPermissions', '0750' );
            $this->assertSame( 0750, expViewCountState::directoryMode(), 'a narrower installation mode stays as it is' );
        }
        finally
        {
            $ini->setVariable( 'FileSettings', 'StorageDirPermissions', $saved );
        }
    }

    public function testWithoutNodesNothingIsCollected()
    {
        $report = $this->collector( 'web1', array( '/logs/access_log' => 'site' ), array() )->run();
        $this->assertSame( array(), $report['logs'] );
        $this->assertNotEmpty( $report['warnings'] );
        $this->assertSame( expViewCountCollector::EXIT_OK, $report['exit_code'] );
    }
}
