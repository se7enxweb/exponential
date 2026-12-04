<?php
/**
 * The content REST API (/api/content/v1) and its contract (doc/eng-us/headless/rest-and-openapi.md): the settings
 * of rest.ini [ContentApiSettings], the API version, and the hashes clients compare to find drift.
 *
 * The API reads the same classes as the GraphQL API (expGraphQLClassCatalogue: one exposure list in graphql.ini) through
 * the same data layer (expGraphQLRepository); it needs no GraphQL library. Its OpenAPI 3.1 document is generated
 * from those classes (expContentApiOpenApi).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApi
{
    /** The major version of the API, in its path (/api/content/v1). Within it changes are additive only. */
    const VERSION = 1;

    /** The versions this kernel answers. */
    const VERSIONS = array( 1 );

    /** The OpenAPI version of the document. */
    const OPENAPI_VERSION = '3.1.0';

    /** The path of the API after rest.ini [System] ApiPrefix. */
    const PATH = '/content/v1';

    /** The cache tag of every contract answer (the OpenAPI document, the SDL, the version): purged on a class change. */
    const SCHEMA_TAG = 'exp-schema';

    /**
     * @param string $name
     * @param mixed $default
     * @return mixed a setting of rest.ini [ContentApiSettings]
     */
    public static function setting( $name, $default = null )
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( !$ini->hasVariable( 'ContentApiSettings', $name ) )
            return $default;
        return $ini->variable( 'ContentApiSettings', $name );
    }

    /**
     * @param string $name
     * @param int $default
     * @return int a positive whole number setting (the default when it is not one)
     */
    public static function intSetting( $name, $default )
    {
        $value = (int)self::setting( $name, $default );
        return $value > 0 ? $value : (int)$default;
    }

    /**
     * @param string $name
     * @return string[]
     */
    public static function listSetting( $name )
    {
        $value = self::setting( $name, array() );
        return is_array( $value ) ? array_values( array_filter( array_map( 'strval', $value ), 'strlen' ) ) : array();
    }

    /**
     * Whether the API answers in this siteaccess. Enabled=graphql (the default) follows the GraphQL API
     * (graphql.ini Enabled and SiteAccessList[]): one switch for headless. enabled or disabled decide alone, with
     * SiteAccessList[] of [ContentApiSettings].
     *
     * @param string|null $siteAccess
     * @return bool
     */
    public static function isEnabled( $siteAccess = null )
    {
        $mode = (string)self::setting( 'Enabled', 'graphql' );
        if ( $mode === 'graphql' )
            return expGraphQL::isEnabled( $siteAccess );
        if ( $mode !== 'enabled' )
            return false;
        $list = self::listSetting( 'SiteAccessList' );
        if ( !$list )
            return true;
        if ( $siteAccess === null )
            $siteAccess = expGraphQL::currentSiteAccess();
        return in_array( $siteAccess, $list, true );
    }

    /**
     * Who may read the contract at all (the OpenAPI document, the SDL, the classes; each shows only the classes the user
     * may read, expGraphQLClassCatalogue::readableBy()): SchemaAccess=graphql (the default)
     * follows graphql.ini Introspection; signed-in, enabled (everybody) or disabled (nobody; the console still exports).
     *
     * @param bool $signedIn
     * @return bool
     */
    public static function schemaReadable( $signedIn )
    {
        $mode = (string)self::setting( 'SchemaAccess', 'graphql' );
        if ( $mode === 'graphql' )
            $mode = (string)expGraphQL::setting( 'Introspection', 'signed-in' );
        if ( $mode === 'enabled' )
            return true;
        if ( $mode === 'signed-in' )
            return (bool)$signedIn;
        return false;
    }

    /**
     * @param array $query limit, offset, cursor of a request
     * @return array array( limit, offset ), or array( null, message ) when the cursor is not one this API gave
     */
    public static function page( array $query )
    {
        $max = self::intSetting( 'MaxLimit', 100 );
        $default = min( $max, self::intSetting( 'DefaultLimit', 25 ) );
        $limit = isset( $query['limit'] ) && $query['limit'] !== '' ? (int)$query['limit'] : $default;
        $limit = max( 1, min( $max, $limit ) );
        if ( isset( $query['cursor'] ) && $query['cursor'] !== '' )
        {
            $position = expGraphQLConnection::decodeCursor( (string)$query['cursor'] );
            if ( $position === null )
                return array( null, 'The cursor is not one this API gave.' );
            return array( $limit, $position + 1 );
        }
        $offset = isset( $query['offset'] ) ? max( 0, (int)$query['offset'] ) : 0;
        return array( $limit, $offset );
    }

    /**
     * @return string[] the image aliases an image field lists by default (rest.ini ImageAliases[], or original)
     */
    public static function defaultImageAliases()
    {
        $aliases = self::listSetting( 'ImageAliases' );
        return $aliases ? $aliases : array( 'original' );
    }

    /**
     * The GraphQL schema of the siteaccess in the schema language, from a cache file named by its hash (a class change
     * gives a new hash, so a new file). Needs webonyx/graphql-php (expGraphQL::loadLibrary()).
     *
     * @param eZUser|null $user null: every class of the API (the console)
     * @param bool $public a public request: never the internal classes
     * @return array array( SDL, schema hash )
     */
    public static function graphqlSdl( $user = null, $public = false )
    {
        $builder = $user === null && !$public ? expGraphQLSchemaBuilder::fromSettings()
                 : new expGraphQLSchemaBuilder( expGraphQLClassCatalogue::cached()->readableBy( $user, $public ), expGraphQLNaming::fromSettings(),
                                                expGraphQLSchemaExtensions::fromSettings() );
        $hash = $builder->schemaHash();
        $dir = expGraphQLClassCatalogue::cacheDirectory();
        $file = $dir . '/sdl-' . preg_replace( '/[^0-9a-f]/', '', $hash ) . '.graphql';
        if ( is_file( $file ) )
        {
            $sdl = (string)file_get_contents( $file );
            if ( $sdl !== '' )
                return array( $sdl, $hash );
        }
        $sdl = $builder->sdl() . "\n";
        eZFile::create( basename( $file ), $dir, $sdl, true );
        return array( $sdl, $hash );
    }

    /**
     * A content class was stored or removed (site.ini [Event] content/class/cache): the contract changed. The class
     * catalogue, the OpenAPI document and the SDL follow by themselves (their cache files are named by the class
     * expiry and the hashes); front ends that cache answers hear a clear event of the journal (webhooks and the event
     * stream that ask for clear), so they drop what they kept.
     *
     * @param mixed $classIds
     */
    public static function classChanged( $classIds = null )
    {
        if ( class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::cacheCleared( 'graphql' );
    }

    /**
     * @return string the version of the kernel (6.0.15 ...), '' when unknown
     */
    public static function kernelVersion()
    {
        return class_exists( 'eZPublishSDK' ) ? (string)eZPublishSDK::version() : '';
    }
}

?>
