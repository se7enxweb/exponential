<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The site events an extension registers in expworkflow.ini ([SiteEvents] List[], [SiteEvent_<name>] Label, Scope,
 * Sample). A hook may subscribe to a registered name. D:add-newsletter-subscriber-webhooks/2
 */
class expWorkflowSiteEvents
{
    /** A dot is required, so a site event can never be read as a definition identifier. */
    const NAME_PATTERN = '/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+\z/';

    /** @var array name => array( label, scope, sample ) */
    protected $events = array();

    const JOB_TYPE = 'expworkflow.webhook';

    /** @var expWorkflowQueue|null */
    protected $queue;

    /** @var expWorkflowHookSource|null */
    protected $hooks;

    /** @var callable|null fn( string $message ), default eZDebug::writeError() */
    protected $log;

    /**
     * @param array|null $registry array( 'List' => string[], 'blocks' => array( name => array( 'Label', 'Scope', 'Sample' ) ) );
     *        null reads expworkflow.ini and needs the kernel.
     * @param expWorkflowQueue|null $queue null is expqueue, @param expWorkflowHookSource|null $hooks null is the database (test seams)
     */
    public function __construct( ?array $registry = null, ?expWorkflowQueue $queue = null, ?expWorkflowHookSource $hooks = null, ?callable $log = null )
    {
        $this->queue = $queue;
        $this->hooks = $hooks;
        $this->log = $log;
        $registry = $registry ?? self::readIni();
        $blocks = isset( $registry['blocks'] ) ? (array) $registry['blocks'] : array();
        foreach ( isset( $registry['List'] ) ? (array) $registry['List'] : array() as $name )
        {
            if ( !is_string( $name ) || !preg_match( self::NAME_PATTERN, $name ) )
            {
                if ( is_string( $name ) && $name !== '' && class_exists( 'eZDebug', false ) )
                    eZDebug::writeWarning( 'Site event name "' . addcslashes( $name, "\0..\37" ) . '" is not valid and is skipped', __METHOD__ );
                continue;
            }
            if ( isset( $this->events[$name] ) )
                continue;
            $block = isset( $blocks[$name] ) ? (array) $blocks[$name] : array();
            $label = isset( $block['Label'] ) && is_string( $block['Label'] ) && $block['Label'] !== '' ? $block['Label'] : $name;
            $scope = isset( $block['Scope'] ) && is_string( $block['Scope'] ) ? $block['Scope'] : '';
            $this->events[$name] = array( 'label' => $label, 'scope' => $scope, 'sample' => self::decodeSample( $block['Sample'] ?? '' ) );
        }
    }

    /**
     * @return expWorkflowSiteEvents
     */
    public static function fromIni(): self
    {
        return new self();
    }

    /**
     * Static entry for extensions: queues one webhook job per enabled hook subscribed to the event. Never throws.
     *
     * @param array $data Snapshot sent to the hook, `event` is added.
     * @param string $key Identifies this occurrence; the same key never queues twice per hook.
     */
    public static function emit( string $event, string $scope, array $data, string $key ): void
    {
        try
        {
            self::fromIni()->report( $event, $scope, $data, $key );
        }
        catch ( Throwable $e )
        {
            self::writeError( null, $event, $e->getMessage() );
        }
    }

    /** D:add-newsletter-subscriber-webhooks/4 */
    public function report( string $event, string $scope, array $data, string $key ): void
    {
        try
        {
            if ( !$this->isRegistered( $event ) )
            {
                $this->error( $event, 'site event is not registered' );
                return;
            }
            $hooks = ( $this->hooks ?? new expWorkflowDbHookSource() )->enabledMatchingSiteEvent( $event, $scope );
            if ( !$hooks )
                return;
            // Outward jobs of a bulk path are born suppressed. D:add-newsletter-subscriber-webhooks/4
            $bulk = expWorkflowBulk::reason();
            $queue = $this->queue ?? new expWorkflowExpQueue();
            foreach ( $hooks as $hook )
            {
                $host = parse_url( $hook->url, PHP_URL_HOST );
                $queue->enqueue( self::JOB_TYPE,
                    array( 'site_event' => $event, 'scope' => $scope, 'hook' => (int) $hook->id, 'snapshot' => $data + array( 'event' => $event ) )
                        + ( $bulk !== null ? array( 'suppressed' => $bulk ) : array() ),
                    array( 'idempotency_key' => 'expwf-site:' . $event . ':' . $key . ':hook:' . (int) $hook->id,
                           'resource' => 'webhook:' . ( is_string( $host ) && $host !== '' ? strtolower( $host ) : 'unknown' ) ) );
            }
        }
        catch ( Throwable $e )
        {
            $this->error( $event, $e->getMessage() );
        }
    }

    protected function error( string $event, string $message ): void
    {
        self::writeError( $this->log, $event, $message );
    }

    protected static function writeError( ?callable $log, string $event, string $message ): void
    {
        $text = 'Site event "' . addcslashes( $event, "\0..\37" ) . '" not reported: ' . $message;
        if ( $log !== null )
            call_user_func( $log, $text );
        elseif ( class_exists( 'eZDebug', false ) )
            eZDebug::writeError( $text, __CLASS__ );
    }

    /**
     * @return array name => array( 'label' => string, 'scope' => string, 'sample' => array )
     */
    public function registered(): array
    {
        return $this->events;
    }

    public function isRegistered( string $name ): bool
    {
        return isset( $this->events[$name] );
    }

    protected static function decodeSample( $json ): array
    {
        if ( !is_string( $json ) || $json === '' )
            return array();
        $sample = json_decode( $json, true );
        return is_array( $sample ) ? $sample : array();
    }

    protected static function readIni(): array
    {
        $ini = eZINI::instance( 'expworkflow.ini' );
        $list = $ini->hasVariable( 'SiteEvents', 'List' ) ? array_values( array_filter( (array) $ini->variable( 'SiteEvents', 'List' ), 'strlen' ) ) : array();
        $blocks = array();
        foreach ( $list as $name )
        {
            $group = 'SiteEvent_' . $name;
            if ( !$ini->hasGroup( $group ) )
                continue;
            foreach ( array( 'Label', 'Scope', 'Sample' ) as $key )
            {
                if ( $ini->hasVariable( $group, $key ) )
                    $blocks[$name][$key] = $ini->variable( $group, $key );
            }
        }
        return array( 'List' => $list, 'blocks' => $blocks );
    }
}
