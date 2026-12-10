<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One outgoing webhook (row of expwf_hook), read side only; writing and the admin come with the webhook admin.
 * `events` is a JSON list of objects {definition, transition?, stage?}: definition '*' matches every definition,
 * transition or stage narrow it, none of both means every transition of the definition.
 * D:add-workflow-integrations/1
 */
class expWorkflowHook
{
    use expWorkflowTemplateAccess;

    /** @var int */
    public $id;

    /** @var string */
    public $name;

    /** @var string */
    public $url;

    /** @var string */
    public $secretRef;

    /** @var array Decoded events; malformed JSON gives an empty list, so such a hook matches nothing. */
    public $events;

    /** @var bool */
    public $enabled;

    /** @var string Body template (D7); empty means the default JSON body. */
    public $payloadTpl;

    /**
     * @param array $values Keys: id, name, url, secret_ref, events (JSON string or list), enabled.
     */
    public function __construct( array $values )
    {
        $this->id = (int) ( $values['id'] ?? 0 );
        $this->name = (string) ( $values['name'] ?? '' );
        $this->url = (string) ( $values['url'] ?? '' );
        $this->secretRef = (string) ( $values['secret_ref'] ?? '' );
        $this->enabled = (bool) ( $values['enabled'] ?? true );
        $this->payloadTpl = (string) ( $values['payload_tpl'] ?? '' );
        $events = $values['events'] ?? array();
        if ( is_string( $events ) )
            $events = json_decode( $events, true );
        $this->events = is_array( $events ) ? array_values( array_filter( $events, 'is_array' ) ) : array();
    }

    /**
     * @return array The decoded events (D6): a list of {definition, transition?, stage?}; empty for malformed JSON.
     */
    public function events()
    {
        return $this->events;
    }

    /**
     * @param string $identifier Definition identifier of the fired instance.
     * @param string $transition Transition id that fired.
     * @param string $stage Id of the stage entered.
     * @return bool an event of this hook matches
     */
    public function matches( $identifier, $transition, $stage )
    {
        foreach ( $this->events as $event )
        {
            // Site event entries have no definition and never match a transition. D:add-newsletter-subscriber-webhooks/3
            $definition = $event['definition'] ?? null;
            if ( !is_string( $definition ) || ( $definition !== '*' && $definition !== $identifier ) )
                continue;
            if ( isset( $event['transition'] ) && $event['transition'] !== $transition )
                continue;
            if ( isset( $event['stage'] ) && $event['stage'] !== $stage )
                continue;
            return true;
        }
        return false;
    }

    /**
     * @param string $event Registered site event name.
     * @param string $scope Scope of the fired event; an entry without scope matches every scope.
     * @return bool an event entry of this hook matches. D:add-newsletter-subscriber-webhooks/3
     */
    public function matchesSiteEvent( string $event, string $scope ): bool
    {
        foreach ( $this->events as $entry )
        {
            if ( !isset( $entry['event'] ) || $entry['event'] !== $event )
                continue;
            if ( !array_key_exists( 'scope', $entry ) || $entry['scope'] === $scope )
                return true;
        }
        return false;
    }

    /**
     * @return expWorkflowHook|null the hook with this name, enabled or not
     */
    public static function fetchByName( $name, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $rows = $db->arrayQuery( "SELECT * FROM expwf_hook WHERE name = '" . $db->escapeString( (string) $name ) . "' ORDER BY id", array( 'limit' => 1 ) );
        return $rows ? self::fromRow( $rows[0] ) : null;
    }

    /**
     * @return expWorkflowHook|null the hook with this id, enabled or not. D:add-workflow-webhooks-and-importers/9
     */
    public static function fetchById( $id, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT * FROM expwf_hook WHERE id = ' . (int) $id, array( 'limit' => 1 ) );
        return $rows ? self::fromRow( $rows[0] ) : null;
    }

    /**
     * @return expWorkflowHook[] all hooks in id order, enabled or not
     */
    public static function fetchAll( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        foreach ( $db->arrayQuery( 'SELECT * FROM expwf_hook ORDER BY id' ) as $row )
            $out[] = self::fromRow( $row );
        return $out;
    }

    /**
     * Inserts the hook (id 0, and sets the id) or updates it; sets created and modified. Events are stored as JSON.
     * D:add-workflow-webhooks-and-importers/10
     */
    public function save( $db = null )
    {
        $db = $db ?: eZDB::instance();
        $now = time();
        $events = $db->escapeString( json_encode( $this->events, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        $name = $db->escapeString( $this->name );
        $url = $db->escapeString( $this->url );
        $ref = $db->escapeString( $this->secretRef );
        $tpl = $db->escapeString( $this->payloadTpl );
        $enabled = $this->enabled ? 1 : 0;
        if ( $this->id > 0 )
        {
            $db->query( "UPDATE expwf_hook SET name = '$name', url = '$url', secret_ref = '$ref', events = '$events', "
                . "payload_tpl = '$tpl', enabled = $enabled, modified = $now WHERE id = " . (int) $this->id );
            return;
        }
        $db->query( 'INSERT INTO expwf_hook ( name, url, secret_ref, events, payload_tpl, enabled, created, modified ) '
            . "VALUES ( '$name', '$url', '$ref', '$events', '$tpl', $enabled, $now, $now )" );
        $this->id = (int) $db->lastSerialID( 'expwf_hook', 'id' );
    }

    /**
     * @return expWorkflowHook[] enabled hooks with a matching event, in id order
     */
    public static function enabledMatching( $identifier, $transition, $stage, $db = null )
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        foreach ( $db->arrayQuery( 'SELECT * FROM expwf_hook WHERE enabled = 1 ORDER BY id' ) as $row )
        {
            $hook = self::fromRow( $row );
            if ( $hook->matches( $identifier, $transition, $stage ) )
                $out[] = $hook;
        }
        return $out;
    }

    /**
     * @return expWorkflowHook[] enabled hooks with an entry for this site event and scope, in id order.
     *         D:add-newsletter-subscriber-webhooks/3
     */
    public static function enabledMatchingSiteEvent( string $event, string $scope, $db = null ): array
    {
        $db = $db ?: eZDB::instance();
        $out = array();
        foreach ( $db->arrayQuery( 'SELECT * FROM expwf_hook WHERE enabled = 1 ORDER BY id' ) as $row )
        {
            $hook = self::fromRow( $row );
            if ( $hook->matchesSiteEvent( $event, $scope ) )
                $out[] = $hook;
        }
        return $out;
    }

    protected static function fromRow( array $row )
    {
        return new self( array(
            'id' => $row['id'], 'name' => $row['name'], 'url' => $row['url'], 'secret_ref' => $row['secret_ref'],
            'events' => $row['events'], 'payload_tpl' => $row['payload_tpl'] ?? '', 'enabled' => (int) $row['enabled'] === 1,
        ) );
    }
}
