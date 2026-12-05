<?php
/**
 * The set sites (doc/eng-us/headless/multi-site.md): the siteaccesses of an installation for front ends, on the
 * contract.
 *
 *   GET /api/content/v1/sites/sites                  sitesList     the siteaccesses the requester may see
 *   GET /api/content/v1/sites/sites/{name}           sitesSite     one of them
 *   GET /api/content/v1/sites/sites/{name}/config    sitesConfig   the reviewed settings of rest.ini
 *                                                                  [SitesApiSettings] ExposedSettingList[]
 *
 * A request without setup/system_info sees the siteaccess it reached and those of [SitesApiSettings]
 * PublicSiteAccessList[]; with setup/system_info (never a public request) every siteaccess of
 * AvailableSiteAccessList[]. A setting is answered only when the allowlist names it and its name is not one of a
 * database, mail, password, secret, key or token: the allowlist cannot open those.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiSiteOperations implements expApiOperationProvider
{
    /** Setting names that are never answered, whatever the allowlist says (case-insensitive, anywhere in file, group or key). */
    const DENIED = '/(database|password|passwd|secret|token|apikey|api_key|privatekey|credential|smtp|mail|dsn|salt|hash|server|user(name)?$|port$)/i';

    /** @var callable|null tests: function( string $siteaccess, string $file ): eZINI instead of eZSiteAccess::getIni() */
    public static $iniSource = null;

    public function set()
    {
        return 'sites';
    }

    public function description()
    {
        return 'The siteaccesses of the installation: languages, root node, design, address, and reviewed settings.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $strings = array( 'type' => 'array', 'items' => $string );
        return array(
            'SitesSite' => array( 'type' => 'object', 'required' => array( 'name', 'current', 'public', 'locale', 'languages', 'rootNodeId', 'design', 'url', 'requireLogin' ),
                                  'properties' => array(
                                      'name' => $string,
                                      'current' => array( 'type' => 'boolean', 'description' => 'The siteaccess this request reached.' ),
                                      'public' => array( 'type' => 'boolean', 'description' => 'Named in PublicSiteAccessList[].' ),
                                      'locale' => $string,
                                      'languages' => $strings + array( 'description' => 'SiteLanguageList[] in fallback order.' ),
                                      'rootNodeId' => array( 'type' => 'integer' ),
                                      'design' => $string,
                                      'url' => array( 'type' => 'string', 'description' => 'The address of its start page, as siteaccess_url() gives it.' ),
                                      'requireLogin' => array( 'type' => 'boolean', 'description' => 'Only signed-in users see it (an administration, an intranet).' ),
                                  ) ),
            'SitesSites' => array( 'type' => 'object', 'required' => array( 'current', 'items' ),
                                   'properties' => array( 'current' => $string, 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SitesSite' ) ) ) ),
            'SitesSetting' => array( 'type' => 'object', 'required' => array( 'file', 'group', 'name', 'value' ),
                                     'properties' => array( 'file' => $string, 'group' => $string, 'name' => $string,
                                                            'value' => array( 'type' => array( 'string', 'array', 'null' ), 'items' => $string,
                                                                              'description' => 'A text, a list, or null when it is not set.' ) ) ),
            'SitesConfig' => array( 'type' => 'object', 'required' => array( 'name', 'settings' ),
                                    'properties' => array( 'name' => $string, 'settings' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/SitesSetting' ) ) ) ),
        );
    }

    public function operations()
    {
        $name = array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ),
                       'properties' => array( 'name' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_\-]{1,64}$' ) ) );
        return array(
            array( 'id' => 'sites.list', 'http' => array( 'GET', '/sites' ), 'summary' => 'The siteaccesses the requester may see.',
                   'input' => array( 'type' => 'object', 'properties' => array() ), 'output' => array( '$ref' => '#/components/schemas/SitesSites' ),
                   'policy' => 'public', 'handler' => array( __CLASS__, 'listSites' ) ),
            array( 'id' => 'sites.site', 'http' => array( 'GET', '/sites/{name}' ), 'summary' => 'One siteaccess: languages, root node, design, address.',
                   'input' => $name, 'output' => array( '$ref' => '#/components/schemas/SitesSite' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'site' ) ),
            array( 'id' => 'sites.config', 'http' => array( 'GET', '/sites/{name}/config' ), 'summary' => 'The reviewed settings of a siteaccess that ExposedSettingList[] opens.',
                   'input' => $name, 'output' => array( '$ref' => '#/components/schemas/SitesConfig' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'config' ) ),
        );
    }

    // ------------------------------------------------------------------ settings

    /**
     * @return string[] a list setting of rest.ini [SitesApiSettings]
     */
    public static function listSetting( $name )
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( !$ini->hasVariable( 'SitesApiSettings', $name ) )
            return array();
        return array_values( array_unique( array_filter( array_map( 'trim', (array)$ini->variable( 'SitesApiSettings', $name ) ), 'strlen' ) ) );
    }

    /**
     * @return string the siteaccess of this request
     */
    protected static function currentName()
    {
        $access = eZSiteAccess::current();
        return is_array( $access ) && isset( $access['name'] ) ? (string)$access['name'] : '';
    }

    /**
     * @param string[] $available AvailableSiteAccessList[]
     * @param string[] $public PublicSiteAccessList[]
     * @param string $current
     * @param bool $everything the requester has setup/system_info on a request that is not public
     * @return string[] the siteaccesses the requester may see, in AvailableSiteAccessList order
     */
    public static function visibleNames( array $available, array $public, $current, $everything )
    {
        $names = array();
        foreach ( $available as $name )
        {
            if ( $everything || $name === $current || in_array( $name, $public, true ) )
                $names[] = (string)$name;
        }
        if ( $current !== '' && !in_array( $current, $names, true ) )
            array_unshift( $names, $current );
        return $names;
    }

    /**
     * @return string[]
     */
    protected static function visibleFor( expApiOperationCall $call )
    {
        $access = $call->user->hasAccessTo( 'setup', 'system_info' );
        $everything = !$call->public && isset( $access['accessWord'] ) && $access['accessWord'] === 'yes';
        return self::visibleNames( (array)eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' ),
                                   self::listSetting( 'PublicSiteAccessList' ), self::currentName(), $everything );
    }

    /**
     * @return eZINI
     */
    protected static function ini( $siteaccess, $file )
    {
        return self::$iniSource !== null ? call_user_func( self::$iniSource, $siteaccess, $file ) : eZSiteAccess::getIni( $siteaccess, $file );
    }

    // ------------------------------------------------------------------ handlers

    public static function listSites( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( self::visibleFor( $call ) as $name )
            $items[] = self::siteAnswer( $name );
        return array( 'current' => self::currentName(), 'items' => $items );
    }

    public static function site( array $input, expApiOperationCall $call )
    {
        if ( !in_array( (string)$input['name'], self::visibleFor( $call ), true ) )
            throw new expApiProblem( 404, 'There is no siteaccess ' . $input['name'] . ' this request may see.' );
        return self::siteAnswer( (string)$input['name'] );
    }

    public static function config( array $input, expApiOperationCall $call )
    {
        $name = (string)$input['name'];
        if ( !in_array( $name, self::visibleFor( $call ), true ) )
            throw new expApiProblem( 404, "There is no siteaccess $name this request may see." );
        $settings = array();
        foreach ( self::allowed( self::listSetting( 'ExposedSettingList' ) ) as $entry )
        {
            list( $file, $group, $key ) = $entry;
            $ini = self::ini( $name, $file );
            $value = $ini instanceof eZINI && $ini->hasVariable( $group, $key ) ? $ini->variable( $group, $key ) : null;
            if ( is_array( $value ) )
                $value = array_values( array_filter( array_map( 'strval', $value ), 'strlen' ) );
            else if ( $value !== null )
                $value = (string)$value;
            $settings[] = array( 'file' => $file, 'group' => $group, 'name' => $key, 'value' => $value );
        }
        return array( 'name' => $name, 'settings' => $settings );
    }

    /**
     * @param string[] $list entries <file>/<group>/<key> (site.ini/SiteSettings/SiteName)
     * @return array[] array( file, group, key ) of the well-formed entries of .ini files whose names are not denied
     */
    public static function allowed( array $list )
    {
        $out = array();
        foreach ( $list as $entry )
        {
            if ( !preg_match( '#^([a-z0-9_.\-]+\.ini)/([A-Za-z0-9_\-]+)/([A-Za-z0-9_\-]+)$#', (string)$entry, $m ) )
                continue;
            if ( preg_match( self::DENIED, $m[1] ) || preg_match( self::DENIED, $m[2] ) || preg_match( self::DENIED, $m[3] ) )
                continue;
            $out[] = array( $m[1], $m[2], $m[3] );
        }
        return $out;
    }

    /**
     * @param string $name
     * @return array SitesSite
     */
    protected static function siteAnswer( $name )
    {
        $site = self::ini( $name, 'site.ini' );
        $content = self::ini( $name, 'content.ini' );
        $get = function ( $ini, $group, $key, $default ) {
            return $ini instanceof eZINI && $ini->hasVariable( $group, $key ) ? $ini->variable( $group, $key ) : $default;
        };
        $url = '';
        if ( class_exists( 'ezpSiteAccessURL' ) )
        {
            try
            {
                $url = (string)ezpSiteAccessURL::root( $name );
            }
            catch ( Exception $e )
            {
                $url = '';
            }
        }
        return array(
            'name' => (string)$name, 'current' => $name === self::currentName(), 'public' => in_array( $name, self::listSetting( 'PublicSiteAccessList' ), true ),
            'locale' => (string)$get( $site, 'RegionalSettings', 'Locale', '' ),
            'languages' => array_values( array_filter( array_map( 'strval', (array)$get( $site, 'RegionalSettings', 'SiteLanguageList', array() ) ), 'strlen' ) ),
            'rootNodeId' => (int)$get( $content, 'NodeSettings', 'RootNode', 2 ),
            'design' => (string)$get( $site, 'DesignSettings', 'SiteDesign', '' ),
            'url' => $url,
            'requireLogin' => (string)$get( $site, 'SiteAccessSettings', 'RequireUserLogin', 'false' ) === 'true',
        );
    }
}

?>
