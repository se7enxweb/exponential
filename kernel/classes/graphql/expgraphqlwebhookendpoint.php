<?php
/**
 * File containing the expGraphQLWebhookEndpoint class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A webhook end point kept in the database (table exp_webhook_endpoint), beside the end points of graphql.ini
 * (expGraphQLWebhooks). The set webhooks of the API and Setup > GraphQL create end points here; the console imports
 * the ones of settings/override (exp:graphql:webhooks --import).
 *
 * A row holds what a [GraphQLWebhook_<name>] block holds: the address, the filters (settings, JSON: Events,
 * SiteAccessList, ClassList, SubtreeList, Payload, Query, QueryUser, Delivery), the NAME of the signing secret in the
 * secret store (never the secret: expSecrets keeps it, encrypted) and whether it is switched on. When graphql.ini has
 * an end point of the same name, the settings one is used and the row is not (expGraphQLWebhooks::fromSettings()).
 *
 * @since 6.0.15
 * @package kernel
 */
class expGraphQLWebhookEndpoint extends eZPersistentObject
{
    const TABLE = 'exp_webhook_endpoint';

    /** The filter settings a row keeps in its settings column */
    const SETTINGS = array( 'Events', 'SiteAccessList', 'ClassList', 'SubtreeList', 'Payload', 'Query', 'QueryUser', 'Delivery' );

    /** @var bool|null tests: whether the table exists, instead of asking the database */
    public static $tableForTest = null;

    public static function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $definition = array(
                'fields' => array(
                    'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'name' => array( 'name' => 'Name', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'url' => array( 'name' => 'URL', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'settings' => array( 'name' => 'Settings', 'datatype' => 'text', 'default' => '', 'required' => true ),
                    'secret' => array( 'name' => 'Secret', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'enabled' => array( 'name' => 'Enabled', 'datatype' => 'integer', 'default' => 1, 'required' => true ),
                    'created' => array( 'name' => 'Created', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'modified' => array( 'name' => 'Modified', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'creator_id' => array( 'name' => 'CreatorID', 'datatype' => 'integer', 'default' => 0, 'required' => true,
                                           'foreign_class' => 'eZUser', 'foreign_attribute' => 'contentobject_id', 'multiplicity' => '1..*' ),
                    'modifier_id' => array( 'name' => 'ModifierID', 'datatype' => 'integer', 'default' => 0, 'required' => true,
                                            'foreign_class' => 'eZUser', 'foreign_attribute' => 'contentobject_id', 'multiplicity' => '1..*' ),
                ),
                'keys' => array( 'id' ),
                'increment_key' => 'id',
                'sort' => array( 'name' => 'asc' ),
                'class_name' => 'expGraphQLWebhookEndpoint',
                'name' => self::TABLE,
            );
        }
        return $definition;
    }

    /**
     * Whether the table exists: an installation made before it (until the upgrade step 6.0.15-webhook-endpoint-table
     * ran) has only the end points of graphql.ini.
     *
     * @return bool
     */
    public static function tableExists()
    {
        if ( self::$tableForTest !== null )
            return self::$tableForTest;
        try
        {
            return expKernelTableSchema::exists( self::TABLE ) === true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * @param string $name
     * @return expGraphQLWebhookEndpoint|null
     */
    public static function fetchByName( $name )
    {
        if ( !self::tableExists() )
            return null;
        $row = self::fetchObject( self::definition(), null, array( 'name' => (string)$name ) );
        return $row instanceof self ? $row : null;
    }

    /**
     * @return expGraphQLWebhookEndpoint[] by name; none when the table does not exist
     */
    public static function fetchList()
    {
        if ( !self::tableExists() )
            return array();
        try
        {
            $list = self::fetchObjectList( self::definition(), null, null, array( 'name' => 'asc' ) );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'The webhook end points of the database could not be read: ' . $e->getMessage(), __METHOD__ );
            return array();
        }
        return is_array( $list ) ? $list : array();
    }

    /**
     * The row as the settings of expGraphQLWebhooks::endpoint() (pure).
     *
     * @return array URL, Events, SiteAccessList, ClassList, SubtreeList, Secret, Payload, Query, QueryUser, Delivery, Enabled, Source
     */
    public function toSettings()
    {
        $stored = json_decode( (string)$this->attribute( 'settings' ), true );
        $settings = array();
        foreach ( self::SETTINGS as $key )
            if ( is_array( $stored ) && array_key_exists( $key, $stored ) )
                $settings[$key] = $stored[$key];
        return $settings + array( 'URL' => (string)$this->attribute( 'url' ), 'Secret' => (string)$this->attribute( 'secret' ),
                                  'Enabled' => (int)$this->attribute( 'enabled' ) ? 'enabled' : 'disabled', 'Source' => 'table' );
    }

    /**
     * Sets the row from settings as expGraphQLWebhooks::addChanges() takes them (pure; not stored).
     *
     * @param array $settings
     * @param array $endpoint expGraphQLWebhooks::endpoint() of the same settings (the cleaned values)
     */
    public function fromEndpoint( array $settings, array $endpoint )
    {
        $kept = array( 'Events' => $endpoint['events'], 'SiteAccessList' => $endpoint['siteAccesses'], 'ClassList' => $endpoint['classes'],
                       'SubtreeList' => $endpoint['subtrees'], 'Payload' => $endpoint['payload'] );
        if ( $endpoint['payload'] === 'query' )
        {
            $kept['Query'] = $endpoint['query'];
            $kept['QueryUser'] = $endpoint['user'];
        }
        if ( $endpoint['delivery'] === 'queue' || isset( $settings['Delivery'] ) )
            $kept['Delivery'] = $endpoint['delivery'];
        $this->setAttribute( 'name', $endpoint['name'] );
        $this->setAttribute( 'url', $endpoint['url'] );
        $this->setAttribute( 'settings', json_encode( $kept, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        $this->setAttribute( 'secret', $endpoint['secret'] );
        // switched off and on again only when the settings name it (webhooks.update), as in graphql.ini
        if ( isset( $settings['Enabled'] ) || !$this->attribute( 'id' ) )
            $this->setAttribute( 'enabled', $endpoint['enabled'] ? 1 : 0 );
    }
}

?>
