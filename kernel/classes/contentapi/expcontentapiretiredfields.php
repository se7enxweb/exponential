<?php
/**
 * File containing the expContentApiRetiredFields class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The fields an administrator removed from a class of the API contract (doc/eng-us/headless/rest-and-openapi.md,
 * "Class changes are contract changes"). A removed attribute does not leave the contract at once: it stays in both
 * formats (the OpenAPI document and the GraphQL schema) as a deprecated field of the same type that reads null (or the
 * empty value of a type without null), until the
 * installation runs a later release. Clients generated from the contract keep compiling for one version and see the
 * deprecation; exp:api:contract:check accepts the removal at the next release because the field was deprecated in the
 * baseline.
 *
 * The record is one row of ezsite_data (name exp_api_retired_fields, value JSON): a list of
 * array( class, attribute, datatype, name, release, removed ). No table of its own.
 *
 * Everything but load() and save() needs no database, so it is unit tested with plain arrays.
 */
class expContentApiRetiredFields
{
    /** The name of the row in ezsite_data. */
    const SITE_DATA_NAME = 'exp_api_retired_fields';

    /** @var array|null the records of this request */
    protected static $records = null;

    /**
     * @return array the stored records (every release)
     */
    public static function load()
    {
        if ( self::$records !== null )
            return self::$records;
        self::$records = array();
        try
        {
            $db = eZDB::instance();
            $rows = $db->arrayQuery( "SELECT value FROM ezsite_data WHERE name='" . $db->escapeString( self::SITE_DATA_NAME ) . "'" );
            if ( is_array( $rows ) && isset( $rows[0]['value'] ) )
            {
                $list = json_decode( (string)$rows[0]['value'], true );
                if ( is_array( $list ) )
                    self::$records = self::valid( $list );
            }
        }
        catch ( Throwable $e )
        {
            eZDebug::writeWarning( 'The retired fields of the API contract could not be read: ' . $e->getMessage(), __METHOD__ );
        }
        return self::$records;
    }

    /**
     * @param array $records
     */
    public static function save( array $records )
    {
        $records = self::valid( $records );
        $db = eZDB::instance();
        $name = $db->escapeString( self::SITE_DATA_NAME );
        $value = $db->escapeString( json_encode( $records, JSON_UNESCAPED_SLASHES ) );
        $db->begin();
        $db->query( "DELETE FROM ezsite_data WHERE name='$name'" );
        if ( $records )
            $db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( '$name', '$value' )" );
        $db->commit();
        self::$records = $records;
    }

    /**
     * Forgets the records of this request (tests, after save() in another process).
     */
    public static function reset()
    {
        self::$records = null;
    }

    /**
     * @param array $records
     * @return array the records that have every key, once per class and attribute (the newest wins)
     */
    public static function valid( array $records )
    {
        $out = array();
        foreach ( $records as $record )
        {
            if ( !is_array( $record ) || !isset( $record['class'], $record['attribute'], $record['datatype'], $record['release'] ) )
                continue;
            $out[$record['class'] . '/' . $record['attribute']] = array(
                'class' => (string)$record['class'],
                'attribute' => (string)$record['attribute'],
                'datatype' => (string)$record['datatype'],
                'name' => isset( $record['name'] ) ? (string)$record['name'] : (string)$record['attribute'],
                'release' => (string)$record['release'],
                'removed' => isset( $record['removed'] ) ? (int)$record['removed'] : 0,
            );
        }
        return array_values( $out );
    }

    /**
     * @param array $records
     * @param string $release the release the installation runs
     * @return array the records of that release: a field stays for the release it was removed in, and goes with the next
     */
    public static function active( array $records, $release )
    {
        return array_values( array_filter( $records, function ( $record ) use ( $release ) {
            return (string)$record['release'] === (string)$release;
        } ) );
    }

    /**
     * @return array the records of the release the installation runs
     */
    public static function current()
    {
        return self::active( self::load(), expContentApi::kernelVersion() );
    }

    /**
     * The attributes of the defined class that the stored version no longer has.
     *
     * @param array $before attribute identifier => array( datatype, name ) of the class before
     * @param string[] $after the attribute identifiers after
     * @return array identifier => array( datatype, name )
     */
    public static function removed( array $before, array $after )
    {
        return array_diff_key( $before, array_flip( $after ) );
    }

    /**
     * Adds the removed attributes of a class to the records (and takes back a record of an attribute that is there
     * again).
     *
     * @param array $records
     * @param string $class the class identifier
     * @param array $removed identifier => array( datatype, name )
     * @param string[] $present the attribute identifiers the class has now
     * @param string $release
     * @param int $now
     * @return array the records
     */
    public static function withRemoval( array $records, $class, array $removed, array $present, $release, $now )
    {
        $out = array();
        foreach ( $records as $record )
        {
            if ( $record['class'] === (string)$class && in_array( $record['attribute'], $present, true ) )
                continue;
            $out[] = $record;
        }
        foreach ( $removed as $identifier => $info )
            $out[] = array( 'class' => (string)$class, 'attribute' => (string)$identifier, 'datatype' => (string)$info['datatype'],
                            'name' => isset( $info['name'] ) ? (string)$info['name'] : (string)$identifier,
                            'release' => (string)$release, 'removed' => (int)$now );
        return self::valid( $out );
    }

    /**
     * Records the attributes a stored class lost (eZContentClass::storeVersioned() of the defined version).
     *
     * @param string $class the class identifier
     * @param array $before identifier => array( datatype, name ) of the defined class before the store
     * @param string[] $after the attribute identifiers stored
     */
    public static function recordStore( $class, array $before, array $after )
    {
        $removed = self::removed( $before, $after );
        $records = self::load();
        $mentioned = false;
        foreach ( $records as $record )
        {
            if ( $record['class'] === (string)$class )
                $mentioned = true;
        }
        if ( !$removed && !$mentioned )
            return;
        $next = self::withRemoval( $records, $class, $removed, $after, expContentApi::kernelVersion(), time() );
        if ( $next !== $records )
            self::save( $next );
    }

    /**
     * Adds the active records to the classes of a catalogue (before it is filtered): a retired field is an attribute
     * with retired true, not required, deprecated with the reason, and no id (it reads null).
     *
     * @param array $classes the classes of expGraphQLClassCatalogue::fromDatabase()
     * @param array $records active records
     * @return array the classes
     */
    public static function mergeInto( array $classes, array $records )
    {
        foreach ( $classes as $index => $class )
        {
            $have = array();
            foreach ( $class['attributes'] as $attribute )
                $have[$attribute['identifier']] = true;
            foreach ( $records as $record )
            {
                if ( $record['class'] !== $class['identifier'] || isset( $have[$record['attribute']] ) )
                    continue;
                $classes[$index]['attributes'][] = array(
                    'id' => 0, 'identifier' => $record['attribute'], 'datatype' => $record['datatype'], 'name' => $record['name'],
                    'description' => '', 'required' => false, 'translatable' => true, 'searchable' => false, 'options' => array(),
                    'retired' => true,
                    'deprecated' => self::reason( $record ),
                );
                $have[$record['attribute']] = true;
            }
        }
        return $classes;
    }

    /**
     * What a retired field of this JSON Schema reads in the content REST API: null where the schema allows it, else the
     * empty value of its type, so the field keeps its type and the contract does not break.
     *
     * @param array $schema the schema of the field (expContentApiFieldMapper::schema())
     * @return mixed
     */
    public static function emptySchemaValue( array $schema )
    {
        $type = isset( $schema['type'] ) ? $schema['type'] : null;
        if ( $type === null || ( is_array( $type ) && in_array( 'null', $type, true ) ) )
            return null;
        if ( isset( $schema['oneOf'] ) || isset( $schema['anyOf'] ) )
        {
            foreach ( isset( $schema['oneOf'] ) ? $schema['oneOf'] : $schema['anyOf'] as $option )
                if ( is_array( $option ) && isset( $option['type'] ) && $option['type'] === 'null' )
                    return null;
        }
        switch ( is_array( $type ) ? reset( $type ) : $type )
        {
            case 'array': return array();
            case 'boolean': return false;
            case 'string': return '';
            case 'integer': return 0;
            case 'number': return 0.0;
            case 'object': return new stdClass();
        }
        return null;
    }

    /**
     * What a retired field of this GraphQL type reads: null where the type allows it, else the empty value of the type
     * (an empty list, false, '', 0).
     *
     * @param mixed $type a GraphQL output type
     * @return mixed
     */
    public static function emptyGraphQLValue( $type )
    {
        if ( !$type instanceof \GraphQL\Type\Definition\NonNull )
            return null;
        $inner = $type->getWrappedType();
        if ( $inner instanceof \GraphQL\Type\Definition\ListOfType )
            return array();
        switch ( $inner instanceof \GraphQL\Type\Definition\Type ? $inner->name : '' )
        {
            case 'Boolean': return false;
            case 'String': case 'ID': return '';
            case 'Int': return 0;
            case 'Float': return 0.0;
        }
        return null;
    }

    /**
     * @param array $record
     * @return string the deprecation reason of a retired field (English, as the other contract texts)
     */
    public static function reason( array $record )
    {
        return 'Removed from the class in ' . $record['release'] . '; reads null and leaves the contract with the next release.';
    }

    /**
     * The warnings the class edit shows while its draft lacks attributes the defined class has and the class is in the
     * contract of the APIs.
     *
     * @param string $class the class identifier
     * @param array $defined identifier => name of the defined class's attributes
     * @param string[] $draft the attribute identifiers of the draft
     * @param bool $inContract the class is shown by the APIs (graphql.ini ClassList[], ExcludedClassList[], API on)
     * @return string[] the field identifiers that would leave the contract
     */
    public static function pendingRemovals( $class, array $defined, array $draft, $inContract )
    {
        if ( !$inContract )
            return array();
        return array_values( array_map( 'strval', array_keys( array_diff_key( $defined, array_flip( $draft ) ) ) ) );
    }

    /**
     * @param string $classIdentifier
     * @return bool the class is part of the contract of the APIs in this siteaccess
     */
    public static function classInContract( $classIdentifier )
    {
        if ( !class_exists( 'expGraphQL' ) || !class_exists( 'expGraphQLClassCatalogue' ) )
            return false;
        // the class is edited in the administration, which is usually not among the siteaccesses that serve the APIs
        // (SiteAccessList[]): what counts is whether the contract is served at all, not in the siteaccess of the edit
        $apiMode = class_exists( 'expContentApi' ) ? (string)expContentApi::setting( 'Enabled', 'graphql' ) : 'disabled';
        return self::servedAnywhere( (string)expGraphQL::setting( 'Enabled', 'enabled' ), $apiMode )
            && expGraphQLClassCatalogue::isExposedIdentifier( (string)$classIdentifier, expGraphQLClassCatalogue::settings() );
    }

    /**
     * @param string $graphqlEnabled graphql.ini [GraphQLSettings] Enabled
     * @param string $apiMode rest.ini Enabled of the content API (enabled, disabled, or graphql: follows GraphQL)
     * @return bool GraphQL or the content API is on in at least one siteaccess (SiteAccessList[] only narrows where)
     */
    public static function servedAnywhere( $graphqlEnabled, $apiMode )
    {
        if ( $graphqlEnabled === 'enabled' )
            return true;
        return $apiMode === 'enabled';
    }
}
