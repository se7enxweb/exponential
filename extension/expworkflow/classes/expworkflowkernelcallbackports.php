<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel side of expWorkflowCallbackPorts. Every setting can be injected (tests); without it the value comes
 * from `expworkflow.ini` [Callback]. D:add-workflow-inbound-callbacks/6, /9, /12
 */
class expWorkflowKernelCallbackPorts implements expWorkflowCallbackPorts
{
    const LOG_FILE = 'expworkflow-callback.log';
    const FAILURE_WINDOW = 900;

    /** @var array injected settings: enabled, key, secrets, clockSkew, maxBodyBytes, maxRequests, maxFailures, rateDirectory */
    protected $config;
    /** @var expWorkflowDbInstanceRepository|null */
    protected $repository;
    /** @var bool the missing limiter was reported in this request */
    protected $warned = false;

    public function __construct( array $config = array() )
    {
        $this->config = $config;
    }

    protected function setting( $name, $default )
    {
        if ( !class_exists( 'eZINI' ) )
            return $default;
        $ini = eZINI::instance( 'expworkflow.ini' );
        return $ini->hasVariable( 'Callback', $name ) ? $ini->variable( 'Callback', $name ) : $default;
    }

    /** A whole number of at least $min from a setting; anything else is the default, never "no limit". */
    protected function number( $configKey, $name, $default, $min = 1 )
    {
        $value = array_key_exists( $configKey, $this->config ) ? $this->config[$configKey] : $this->setting( $name, null );
        if ( is_string( $value ) && preg_match( '/^\s*\d+\s*\z/', $value ) )
            $value = (int) $value;
        return is_int( $value ) && $value >= $min ? $value : $default;
    }

    protected function repository()
    {
        if ( $this->repository === null )
            $this->repository = new expWorkflowDbInstanceRepository();
        return $this->repository;
    }

    public function enabled()
    {
        $value = array_key_exists( 'enabled', $this->config ) ? $this->config['enabled'] : $this->setting( 'Enabled', 'disabled' );
        return $value === true || $value === 'enabled';
    }

    public function tokenKey()
    {
        return array_key_exists( 'key', $this->config ) ? $this->config['key'] : expWorkflowCallbackToken::key();
    }

    public function clockSkew()
    {
        return $this->number( 'clockSkew', 'ClockSkew', 300 );
    }

    public function maxBodyBytes()
    {
        return $this->number( 'maxBodyBytes', 'MaxBodyBytes', 16384 );
    }

    /** `<VarDir>/cache/expworkflow/callback-rate`, absolute. D:add-workflow-inbound-callbacks/6 */
    protected function rateDirectory()
    {
        if ( isset( $this->config['rateDirectory'] ) )
            return (string) $this->config['rateDirectory'];
        $directory = eZDir::path( array( eZSys::cacheDirectory(), 'expworkflow', 'callback-rate' ) );
        return strpos( $directory, '/' ) === 0 ? $directory : eZSys::rootDir() . '/' . $directory;
    }

    public function allowAddress( $address )
    {
        // Feature-detected: without the kernel's limiter there is no rate limit, said once per request.
        if ( !class_exists( 'expGraphQLRateLimiter' ) )
        {
            if ( !$this->warned && class_exists( 'eZLog' ) )
                eZLog::write( 'rate limit unavailable: expGraphQLRateLimiter missing', self::LOG_FILE );
            $this->warned = true;
            return true;
        }
        $hit = ( new expGraphQLRateLimiter( $this->rateDirectory() ) )->hit( 'cb-ip:' . self::addressBucket( $address ), $this->number( 'maxRequests', 'MaxRequestsPerMinute', 30 ), 60 );
        return !empty( $hit['allowed'] );
    }

    /**
     * The key the address limit counts under: an IPv6 client usually holds a whole /64, so it counts per /64; IPv4
     * (also IPv4-mapped) per address; anything else as given. D:add-workflow-inbound-callbacks/6
     */
    public static function addressBucket( $address )
    {
        $address = (string) $address;
        $packed = filter_var( $address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) !== false ? @inet_pton( $address ) : false;
        if ( !is_string( $packed ) || strlen( $packed ) !== 16 )
            return $address;
        if ( strncmp( $packed, str_repeat( "\0", 10 ) . "\xff\xff", 12 ) === 0 )
            return (string) inet_ntop( substr( $packed, 12 ) );
        return inet_ntop( substr( $packed, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
    }

    /** One counter file per instance uuid: "<window start> <count>". */
    protected function failureFile( $uuid )
    {
        $key = sha1( 'cb-fail:' . $uuid );
        return $this->rateDirectory() . '/fail/' . substr( $key, 0, 2 ) . '/' . $key;
    }

    /** @return array window start and failures counted inside the current window */
    protected function window( $handle, $now )
    {
        $line = trim( (string) stream_get_contents( $handle ) );
        return preg_match( '/^(\d+) (\d+)$/', $line, $m ) && (int) $m[1] + self::FAILURE_WINDOW > $now
            ? array( (int) $m[1], (int) $m[2] ) : array( $now, 0 );
    }

    public function instanceFailuresExceeded( $uuid )
    {
        $file = $this->failureFile( $uuid );
        $handle = is_file( $file ) ? @fopen( $file, 'r' ) : false;
        if ( $handle === false )
            return false;
        flock( $handle, LOCK_SH );
        list( , $count ) = $this->window( $handle, time() );
        fclose( $handle );
        return $count >= $this->number( 'maxFailures', 'MaxFailuresPerInstance', 10 );
    }

    /** Modes as the kernel's rate limiter sets them (EZP_FILE_MODE_MAX / EZP_DIR_MODE_MAX), counted by FPM and Velocity alike. */
    protected static function fileMode()
    {
        return class_exists( 'expGraphQLResponseCache' ) ? expGraphQLResponseCache::fileMode( 0666 ) : 0666;
    }

    protected static function dirMode()
    {
        return class_exists( 'expGraphQLResponseCache' ) ? expGraphQLResponseCache::dirMode( 0777 ) : 0777;
    }

    protected function makeDirectory( $dir )
    {
        if ( is_dir( $dir ) )
            return true;
        $parent = dirname( $dir );
        if ( $parent !== $dir && !is_dir( $parent ) && !$this->makeDirectory( $parent ) )
            return false;
        if ( !@mkdir( $dir, self::dirMode() ) && !is_dir( $dir ) )
            return false;
        @chmod( $dir, self::dirMode() );
        return true;
    }

    public function recordInstanceFailure( $uuid )
    {
        $file = $this->failureFile( $uuid );
        if ( !$this->makeDirectory( dirname( $file ) ) )
            return;
        $new = !is_file( $file );
        $handle = @fopen( $file, 'c+' );
        if ( $handle === false )
            return;
        if ( $new )
            @chmod( $file, self::fileMode() );
        flock( $handle, LOCK_EX );
        list( $start, $count ) = $this->window( $handle, time() );
        ftruncate( $handle, 0 );
        rewind( $handle );
        fwrite( $handle, $start . ' ' . ( $count + 1 ) );
        fflush( $handle );
        flock( $handle, LOCK_UN );
        fclose( $handle );
        // Every well-formed uuid gets a counter, known or not, so they must leave again; cron does most of it. D:add-workflow-inbound-callbacks/6
        $oneIn = $this->number( 'pruneOneIn', 'FailurePruneOneIn', 500, 0 );
        if ( $oneIn > 0 && mt_rand( 1, $oneIn ) === 1 )
            $this->pruneFailureCounters( time(), 50 );
    }

    /**
     * Deletes counter files not touched for two windows (the window is over, the count is zero again), looking at no
     * more than $limit files, starting at a random one of the 256 directories. Unknown uuids get a counter too, so
     * this is what keeps clients from filling the disk. D:add-workflow-inbound-callbacks/6
     *
     * @return int files deleted
     */
    public function pruneFailureCounters( $now, $limit )
    {
        $root = $this->rateDirectory() . '/fail';
        if ( !is_dir( $root ) )
            return 0;
        $limit = max( 1, (int) $limit );
        $cutoff = (int) $now - 2 * self::FAILURE_WINDOW;
        $first = mt_rand( 0, 255 );
        $removed = 0;
        for ( $i = 0; $i < 256 && $limit > 0; $i++ )
        {
            $dir = $root . '/' . sprintf( '%02x', ( $first + $i ) % 256 );
            if ( !is_dir( $dir ) )
                continue;
            foreach ( new DirectoryIterator( $dir ) as $entry )
            {
                if ( $limit <= 0 )
                    break;
                if ( !$entry->isFile() )
                    continue;
                $limit--;
                $modified = @filemtime( $entry->getPathname() );
                if ( $modified !== false && $modified < $cutoff && @unlink( $entry->getPathname() ) )
                    $removed++;
            }
        }
        return $removed;
    }

    public function instance( $uuid )
    {
        return $this->repository()->loadByUuid( (string) $uuid );
    }

    public function definition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    public function hook( $name )
    {
        return expWorkflowHook::fetchByName( (string) $name );
    }

    public function secret( $ref )
    {
        $secrets = $this->config['secrets'] ?? expWorkflowWebhookSecret::fromIni();
        return $secrets->resolve( (string) $ref );
    }

    public function fire( expWorkflowInstance $instance, expWorkflowDefinition $definition, $transitionId, array $options )
    {
        $engine = new expWorkflowEngine( $this->repository(), new expWorkflowKernelStageEffects() );
        return $engine->fire( $instance, $definition, $transitionId, 'callback', $options );
    }

    /** Anything but address characters becomes `?`, and the length is bounded: REMOTE_ADDR and proxy headers are the client's. */
    public static function cleanAddress( $address )
    {
        return substr( (string) preg_replace( '/[^0-9A-Fa-f:.]/', '?', (string) $address ), 0, 45 );
    }

    public function log( $status, $reason, $address, $instanceUuid )
    {
        $clean = static function ( $value ) { return preg_replace( '/[^A-Za-z0-9_:.\-]/', '?', (string) $value ); };
        $reason = in_array( $reason, expWorkflowCallbackService::REASONS, true ) ? $reason : '?';
        eZLog::write( 'status=' . (int) $status . ' reason=' . $reason . ' address=' . self::cleanAddress( $address )
            . ' instance=' . $clean( $instanceUuid ), self::LOG_FILE );
    }

    /** An exception in a port: the class only, never its message (it could carry request data). */
    public function logError( $address, Throwable $e )
    {
        eZLog::write( 'status=500 error=' . preg_replace( '/[^A-Za-z0-9_\\\\]/', '?', get_class( $e ) ) . ' address=' . self::cleanAddress( $address ),
            self::LOG_FILE );
    }

    /**
     * Deletes up to $limit rows of `expwf_callback` created before $olderThan, oldest first.
     * D:add-workflow-inbound-callbacks/8
     *
     * @return int rows deleted
     */
    public static function pruneCallbacks( $olderThan, $limit, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $ids = array();
        foreach ( $db->arrayQuery( 'SELECT id FROM expwf_callback WHERE created < ' . (int) $olderThan . ' ORDER BY id ASC',
                                   array( 'limit' => max( 1, (int) $limit ) ) ) as $row )
            $ids[] = (int) $row['id'];
        if ( $ids === array() )
            return 0;
        $db->query( 'DELETE FROM expwf_callback WHERE id IN (' . implode( ', ', $ids ) . ')' );
        return count( $ids );
    }
}
