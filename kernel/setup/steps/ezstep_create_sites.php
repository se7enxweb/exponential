<?php
/**
 * File containing the eZStepCreateSites class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  Error codes:

  EZSW-001: Failed to load database schema file
  EZSW-002: Failed to load database data file
  EZSW-003: Failed to initialize database schema
  EZSW-004: Failed to initialize database data
  EZSW-005: Failed to connect to database
  EZSW-006: Failed to initialize datatype related database data

  EZSW-020: Failed to fetch administrator user object
  EZSW-021: Failed to fetch administrator content object
  EZSW-022: Failed to create new version for administrator object
  EZSW-023: Failed to find first_name field of administrator object
  EZSW-024: Failed to find last_name field of administrator object
  EZSW-025: Failed to publish administrator object

  EZSW-040: Failed to initialize the site package <package>
  EZSW-041: Could not fetch site package <package>

  EZSW-050: Could not fetch addon package <package>
  EZSW-051: Could not install addon package <package>

  EZSW-060: Could not fetch style package <package>

  EZSW-070: Could not create ezpreference for <user_id>

  EZSW-080: The site package post-install stopped before its last step
  EZSW-081: The editor siteaccess could not be made from the admin siteaccess
  EZSW-082: The adminui siteaccess could not be made from the admin siteaccess

*/


/*!
  \class eZStepCreateSites ezstep_create_sites.php
  \brief The class eZStepCreateSites does

*/

class eZStepCreateSites extends eZStepInstaller
{
    /**
     * Modules the editor siteaccess refuses (404): site administration and developer tools, not editing.
     */
    const EDITOR_DISABLED_MODULES = array( 'setup', 'visual', 'explayouts_ui', 'explayouts_ui_api', 'git_manager',
                                           'xrowextract', 'bccie', 'syndication', 'audit', 'oauthadmin', 'class', 'role',
                                           'section', 'state', 'workflow', 'trigger', 'package', 'rss' );

    /**
     * Top menu tabs the editor siteaccess hides; each one's module is also in EDITOR_DISABLED_MODULES, or is a
     * kernel module (setup, design) that the rules above or the policies already keep away.
     */
    const EDITOR_HIDDEN_TABS = array( 'explayouts_ui_dashboard', 'setup', 'design', 'gitmanager', 'xrowextract',
                                      'bccie_overview', 'syndication' );

    /**
     * Node view tabs of the editor siteaccess before its access extensions' tabs (see editorAdditionalTabs()).
     */
    const EDITOR_ADDITIONAL_TABS = array( 'roles', 'policies', 'eztags', 'authors' );

    /**
     * The Admin UI siteaccess (extension exp_adminui, design adminui): made from the admin siteaccess whenever the
     * extension is in the installation, reached by URI only (/adminui), never given a host or port of its own.
     */
    const ADMINUI_SITEACCESS = 'adminui';
    const ADMINUI_EXTENSION = 'exp_adminui';
    const ADMINUI_SITE_DESIGN = 'adminui';
    const ADMINUI_ADDITIONAL_SITE_DESIGNS = array( 'admin4l', 'admin4', 'admin3', 'admin2', 'admin' );

    /**
     * Admin siteaccess files the adminui siteaccess does not take over: they would win over the icon set and the
     * editor settings exp_adminui ships for the siteaccess (settings/siteaccess outranks an extension's own
     * siteaccess settings). They are written as files without settings instead, so a copy left from an earlier
     * installation is emptied too.
     */
    const ADMINUI_EMPTIED_FILES = array( 'icon.ini.append.php', 'ezoe.ini.append.php' );

    /**
     * Admin UI siteaccesses made in this request, so the setup does not make one a second time after a site
     * package's post-install has made it.
     *
     * @var array
     */
    static $AdminUISiteAccessesMade = array();

    public $Error;
    /**
     * Constructor
     *
     * @param eZTemplate $tpl
     * @param eZHTTPTool $http
     * @param eZINI $ini
     * @param array $persistenceList
     */
    public function __construct( $tpl, $http, $ini, &$persistenceList )
    {
        parent::__construct( $tpl, $http, $ini, $persistenceList, 'create_sites', 'Create sites' );
    }

    function processPostData()
    {
        return true; // Always proceede
    }

    function init()
    {
        $this->Error = array( 'errors' => array()  );

        set_time_limit( 10*60 );

        $siteType = $this->chosenSiteType();

        // If we are installing a package without extension packages we
        // generate the autoload array for extensions.
        // For the time being we only do this for the plain_site package.
        if ( $siteType['identifier'] == 'plain_site' )
        {
            ezpAutoloader::updateExtensionAutoloadArray();
        }

        $saveData = true; // set to true to save data

        //$ini = eZINI::create();

        $accessMap = array( 'url' => array(),
                            'hostname' => array(),
                            'port' => array(),
                            'accesses' => array() );

        $primaryLanguage     = null;
        $allLanguages        = array();
        $allLanguageCodes    = array();
        $variationsLanguages = array();
        $primaryLanguageCode = $this->PersistenceList['regional_info']['primary_language'];
        $extraLanguageCodes  = isset( $this->PersistenceList['regional_info']['languages'] ) ? $this->PersistenceList['regional_info']['languages'] : array();
        $extraLanguageCodes  = array_diff( $extraLanguageCodes, array( $primaryLanguageCode ) );

        /*
        if ( isset( $this->PersistenceList['regional_info']['variations'] ) )
        {
            $variations = $this->PersistenceList['regional_info']['variations'];
            foreach ( $variations as $variation )
            {
                $locale = eZLocale::create( $variation );
                if ( $locale->localeCode() == $primaryLanguageCode )
                {
                    $primaryLanguage = $locale;
                }
                else
                {
                    $variationsLanguages[] = $locale;
                }
            }
        }
        */

        if ( $primaryLanguage === null )
            $primaryLanguage = eZLocale::create( $primaryLanguageCode );

        $allLanguages[] = $primaryLanguage;

        foreach ( $extraLanguageCodes as $extraLanguageCode )
        {
            $allLanguages[] = eZLocale::create( $extraLanguageCode );
            $allLanguageCodes[] = $extraLanguageCode;
        }

        // If we have already figured out charset we used that
        if ( isset( $this->PersistenceList['regional_info']['site_charset'] ) and
             strlen( $this->PersistenceList['regional_info']['site_charset'] ) > 0 )
        {
            $charset = $this->PersistenceList['regional_info']['site_charset'];
        }
        else
        {
            // Figure out charset automatically if it is not set yet
            $canUseUnicode = $this->PersistenceList['database_info']['use_unicode'];
            $charset = $this->findAppropriateCharset( $primaryLanguage, $allLanguages, $canUseUnicode );
        }

        if ( !$charset )
        {
            // Make sure kickstart functionality stops
            $this->setAllowKickstart( false );
            return 'LanguageOptions';
        }
        else
        {
            $i18nINI = eZINI::create( 'i18n.ini' );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $i18nINI->setReadOnlySettingsCheck( false );

            $i18nINI->setVariable( 'CharacterSettings', 'Charset', $charset );
            $i18nINI->save( false, '.php', 'append', true );
        }

        $siteINISettings = array();
        $result = true;

            $accessType = $siteType['access_type'];
            $resultArray = array( 'errors' => array() );

            // In demo mode (EXP_DEMO_MODE=1) eZUser::store() keeps an administrator's stored password; the
            // installation sets the administrator password inside expDemoMode::installing(), so it goes through
            $initialize = function () use ( $siteType, &$accessMap, $charset, &$allLanguageCodes, &$allLanguages, &$primaryLanguage, &$resultArray )
            {
                return $this->initializePackage( $siteType, $accessMap, $charset,
                                                 $allLanguageCodes, $allLanguages, $primaryLanguage, $this->PersistenceList['admin'],
                                                 $resultArray );
            };
            $result = class_exists( 'expDemoMode' ) ? expDemoMode::installing( $initialize ) : $initialize();
            if ( !$result )
            {
                $this->Error['errors'] = array_merge( $this->Error['errors'], $resultArray['errors'] );
                $this->Error['errors'][] = array( 'code' => 'EZSW-040',
                                                  'text' => "Failed to initialize site package '" . $siteType['identifier'] . "'" );
                //$result = false;
                return false;
            }

            if ( $resultArray['common_settings'] )
            {
                $extraCommonSettings = $resultArray['common_settings'];

                foreach ( $extraCommonSettings as $extraSetting )
                {
                    if ( $extraSetting === false )
                        continue;

                    $iniName = $extraSetting['name'];
                    $settings = $extraSetting['settings'];
                    $resetArray = false;
                    if ( isset( $extraSetting['reset_arrays'] ) )
                        $resetArray = $extraSetting['reset_arrays'];

                    if ( $iniName == 'site.ini' )
                    {
                        $siteINISettings[] = $settings;
                        continue;
                    }

                    if ( file_exists( 'settings/override/' . $iniName . '.append' ) ||
                         file_exists( 'settings/override/' . $iniName . '.append.php' ) )
                    {
                        $tmpINI = eZINI::instance( $iniName, 'settings/override', null, null, false, true );
                    }
                    else
                    {
                        $tmpINI = eZINI::create( $iniName );
                    }
                    // Set ReadOnlySettingsCheck to false: towards
                    // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
                    $tmpINI->setReadOnlySettingsCheck( false );
                    $tmpINI->setVariables( $settings );
                    $tmpINI->save( false, '.append.php', false, true, "settings/override", $resetArray );
                }
            }

        if ( !$result )
        {
            // Display errors
            return false;
        }

        $ini = eZINI::instance();
        // Set ReadOnlySettingsCheck to false: towards
        // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
        $ini->setReadOnlySettingsCheck( false );

        $regionalInfo = $this->PersistenceList['regional_info'];
        $emailInfo = $this->PersistenceList['email_info'];

        $imageINI = eZINI::create( 'image.ini' );
        // Set ReadOnlySettingsCheck to false: towards
        // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
        $imageINI->setReadOnlySettingsCheck( false );

        // Only the ImageMagick fallback is configured here. The converter
        // order (GD first, ImageMagick second) comes from settings/image.ini
        // and is deliberately not written to the override, so a later change
        // of the default still reaches this installation.
        $imageINI->setVariable( 'ImageMagick', 'IsEnabled', 'false' );
        if ( $this->PersistenceList['imagemagick_program']['result'] )
        {
            $imageINI->setVariable( 'ImageMagick', 'ExecutablePath', $this->PersistenceList['imagemagick_program']['path'] );
            $imageINI->setVariable( 'ImageMagick', 'Executable', $this->PersistenceList['imagemagick_program']['program'] );

            $imageINI->setVariable( 'ImageMagick', 'IsEnabled', 'true' );
        }

        $saveResult = false;
        if ( !$saveData )
            $saveResult = true;
        if ( $saveData )
            $saveResult = $imageINI->save( false, '.php', 'append', true );

        if ( $saveResult and
             $charset !== false )
        {
            /*$i18nINI = eZINI::create( 'i18n.ini' );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $i18nINI->setReadOnlySettingsCheck( false );

            $i18nINI->setVariable( 'CharacterSettings', 'Charset', $charset );
            if ( $saveData )
                $saveResult = $i18nINI->save( false, '.php', 'append', true );
            */
        }

        switch ( $accessType )
        {
            case 'port':
            {
                $matchOrder = 'port';
            } break;
            case 'hostname':
            {
                $matchOrder = 'host';
            } break;
            case 'url':
            default:
            {
                $matchOrder = 'uri';
            } break;
        }
        $hostMatchMapItems = array();
        foreach ( $accessMap['hostname'] as $hostName => $siteAccessName )
        {
            $hostMatchMapItems[] = $hostName . ';' . $siteAccessName;
        }
        $portMatchMapItems = array();
        foreach ( $accessMap['port'] as $port => $siteAccessName )
        {
            $portMatchMapItems[$port] = $siteAccessName;
        }
        // the adminui siteaccess is matched by URI only, whatever the others are matched by
        if ( in_array( self::ADMINUI_SITEACCESS, (array)$accessMap['accesses'], true ) && !in_array( 'uri', explode( ';', $matchOrder ), true ) )
            $matchOrder = 'uri;' . $matchOrder;
        $ini->setVariable( 'SiteAccessSettings', 'MatchOrder', $matchOrder );
        $ini->setVariable( 'SiteAccessSettings', 'HostMatchMapItems', $hostMatchMapItems );
        foreach ( $portMatchMapItems as $port => $siteAccessName )
        {
            $ini->setVariable( 'PortAccessSettings', $port, $siteAccessName );
        }
        $ini->setVariable( 'SiteSettings', 'SiteList', $accessMap['sites'] );
        $ini->setVariable( 'SiteAccessSettings', 'AvailableSiteAccessList', $accessMap['accesses'] );
        $ini->setVariable( "SiteAccessSettings", "CheckValidity", "false" );
        // Clean urls (no /index.php in any generated link) whenever the web
        // server rewrites them, which Velocity and the shipped .htaccess both do.
        // It has to be in settings/override: eZSys decides before a siteaccess
        // is matched. A site package may still write its own value afterwards.
        if ( $this->serverRewritesUrls() )
            $ini->setVariable( 'SiteAccessSettings', 'ForceVirtualHost', 'true' );
        // SQL Server: the encryption of the connection in settings/override as well, not only in the siteaccesses.
        // The cluster file handler (DFS on SQL Server) connects before a siteaccess is matched, and reads it there.
        if ( !empty( $this->PersistenceList['database_info']['sqlserver'] ) && is_array( $this->PersistenceList['database_info']['sqlserver'] ) )
            foreach ( $this->PersistenceList['database_info']['sqlserver'] as $name => $value )
                $ini->setVariable( 'SQLServerSettings', $name, $value );
        // A database over ODBC: [ODBCSettings] in settings/override as well (the cluster file handler and the
        // command line tools open the database before a siteaccess is matched)
        if ( eZSetupODBCParameters( $this->PersistenceList['database_info'] ) )
            foreach ( eZSetupODBCParameters( $this->PersistenceList['database_info'] ) as $name => $value )
                $ini->setVariable( 'ODBCSettings', $name, $value );
        // A MySQL-wire database (TiDB, Vitess, SingleStore, Xpand, Aurora): its TLS the same way
        if ( !empty( $this->PersistenceList['database_info']['mysqlwire'] ) && is_array( $this->PersistenceList['database_info']['mysqlwire'] ) )
            foreach ( $this->PersistenceList['database_info']['mysqlwire'] as $name => $value )
                $ini->setVariable( 'MySQLWireSettings', $name, $value );
        // The databases of the PostgreSQL wire protocol the same: TLS and the pooler, for the cluster file handler too
        if ( !empty( $this->PersistenceList['database_info']['postgresql_wire'] ) && is_array( $this->PersistenceList['database_info']['postgresql_wire'] ) )
            foreach ( $this->PersistenceList['database_info']['postgresql_wire'] as $name => $value )
                $ini->setVariable( 'PostgreSQLWireSettings', $name, $value );
        // libSQL and Turso the same: the server's URL and TLS
        if ( !empty( $this->PersistenceList['database_info']['libsql'] ) && is_array( $this->PersistenceList['database_info']['libsql'] ) )
            foreach ( $this->PersistenceList['database_info']['libsql'] as $name => $value )
                $ini->setVariable( 'LibSQLSettings', $name, $value );
        // With this following line commented out, php default session management is used
        // $ini->setVariable( 'Session', 'SessionNameHandler', 'custom' );
        $ini->setVariable( 'MailSettings', 'AdminEmail', $this->PersistenceList['admin']['email'] );
        $ini->setVariable( 'MailSettings', 'EmailSender', false );

        $defaultAccess = 'admin';
        if ( isset( $accessMap['accesses'][0] ) )
            $defaultAccess = $accessMap['accesses'][0];
        $ini->setVariable( 'SiteSettings', 'DefaultAccess', $defaultAccess );

        if ( $emailInfo['type'] == 1 )
        {
            $ini->setVariable( 'MailSettings', 'Transport', 'sendmail' );
        }
        else
        {
            $ini->setVariable( 'MailSettings', 'Transport', 'SMTP' );
            $ini->setVariable( 'MailSettings', 'TransportServer', $emailInfo['server'] );
            $ini->setVariable( 'MailSettings', 'TransportUser', $emailInfo['user'] );
            $ini->setVariable( 'MailSettings', 'TransportPassword', $emailInfo['password'] );
        }

        // Enable design location cache
        $ini->setVariable( 'DesignSettings', 'DesignLocationCache', 'enabled' );

        // The site's time zone: kickstart.ini [language_options] TimeZone (exp:install --timezone), else the zone of
        // the primary language's country, else PHP's date.timezone, else UTC (expInstallTimeZone::choose()). Left
        // empty, dates, timed publishing and {cache_until( 'tomorrow' )} followed whatever zone the server's PHP
        // happened to have (a container image's America/Los_Angeles: "today" began at 09:00 in Germany). A site
        // package may still write its own value afterwards.
        $timeZone = expInstallTimeZone::choose( isset( $this->PersistenceList['regional_info']['timezone'] ) ? $this->PersistenceList['regional_info']['timezone'] : '',
                                                isset( $this->PersistenceList['regional_info']['primary_language'] ) ? $this->PersistenceList['regional_info']['primary_language'] : '',
                                                (string)ini_get( 'date.timezone' ) );
        $ini->setVariable( 'TimeZoneSettings', 'TimeZone', $timeZone['zone'] );

        if ( $saveData )
        {
            foreach ( $siteINISettings as $siteINISetting )
            {
                $ini->setVariables( $siteINISetting );
            }
        }

        if ( $saveData )
        {
            $saveResult = $ini->save( false, '.php', 'append', true, true, true );
            $this->setUpMailPreferences( $siteType );
            // Under LiteSpeed (the wizard's request, or EXP_INSTALL_LITESPEED=1 for the kickstarter): LSCache headers
            // (Enabled=auto) and exp_proxy_purge's LiteSpeed driver; nothing anywhere else
            if ( class_exists( 'ezpLiteSpeedCache' ) )
            {
                try
                {
                    ezpLiteSpeedCache::setUpNewInstallation( isset( $siteType['url'] ) ? (string)$siteType['url'] : '', 'site' );
                }
                catch ( Throwable $e )
                {
                    eZDebug::writeError( 'LiteSpeed setup: ' . $e->getMessage(), __METHOD__ );
                }
            }
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, system.install.run): an installation made (the wizard, the kickstarter,
        // exp:install); never the database or mail passwords
        if ( class_exists( 'expAuditHook' ) )
        {
            $persistence = $this->PersistenceList;
            expAuditHook::emit( 'system.install.run', function () use ( $accessMap, $persistence ) {
                $packages = array();
                foreach ( array( 'site_packages', 'chosen_package_list' ) as $key )
                {
                    if ( isset( $persistence[$key] ) && is_array( $persistence[$key] ) )
                        foreach ( $persistence[$key] as $p )
                            $packages[] = is_array( $p ) ? (string)( isset( $p['name'] ) ? $p['name'] : json_encode( $p ) ) : (string)$p;
                }
                return array( 'object' => array( 'type' => 'installation', 'id' => isset( $accessMap['sites'][0] ) ? (string)$accessMap['sites'][0] : 'site' ),
                              'verb' => 'install',
                              'after' => array( 'siteaccesses' => isset( $accessMap['accesses'] ) ? array_values( (array)$accessMap['accesses'] ) : array(),
                                                'packages' => array_values( array_unique( $packages ) ),
                                                'database_engine' => isset( $persistence['database_info']['type'] ) ? (string)$persistence['database_info']['type'] : null ) );
            } );
        }

        return true; // Never show, generate sites
    }

    function display()
    {
        $errors = array();
        if ( is_array( $this->Error ) )
        {
            $errors = $this->Error['errors'];
        }

        $this->Tpl->setVariable( 'error_list', $errors );

        $result = array();
        // Display template
        $result['content'] = $this->Tpl->fetch( "design:setup/init/create_sites.tpl" );
        $result['path'] = array( array( 'text' => ezpI18n::tr( 'design/standard/setup/init',
                                                          'Creating sites' ),
                                        'url' => false ) );
        return $result;
    }

    /**
     * settings/siteaccess/<editor> from the installed admin siteaccess: the
     * admin for content editing only. Its own design (editor, falling back to
     * admin4l, admin4, admin3, admin2, admin), the extensions' admin settings, no Layouts,
     * Setup, Design, Git, Export or CIE tab and the modules behind them off.
     *
     * @return bool
     */
    /**
     * The e-mail preferences of the new installation (settings/override/mailpreferences.ini.append.php, never
     * committed): the site secret of the links in mail is generated now, and the sender details the site details
     * step asked for are written. An empty postal address is allowed; the status page warns until it is entered.
     *
     * @param array $siteType
     */
    function setUpMailPreferences( array $siteType )
    {
        if ( !class_exists( 'expMailSecret' ) || !class_exists( 'expMailSenderDetails' ) )
            return;
        try
        {
            expMailSecret::reset();
            expMailSecret::get();
            $name = isset( $siteType['organisation_name'] ) ? trim( (string)$siteType['organisation_name'] ) : '';
            $address = isset( $siteType['organisation_address'] ) ? trim( (string)$siteType['organisation_address'] ) : '';
            // the name the step prefilled with the title is the site name already: it is left to follow the site name
            if ( $name !== '' && isset( $siteType['title'] ) && $name === trim( (string)$siteType['title'] ) )
                $name = '';
            if ( $name !== '' || $address !== '' )
                expMailSenderDetails::save( $name, $address );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'E-mail preferences: ' . $e->getMessage(), __METHOD__ );
        }
    }

    /**
     * The fallback languages of the site with the content's own languages added where they are needed: for every
     * object in none of the chosen languages and none of the fallbacks so far, its initial language (the first of
     * its list) is added after them. Content that has a chosen language adds nothing.
     *
     * @param string[] $chosen the chosen languages, the primary first
     * @param string[] $fallback the fallback languages so far (the clean data's language)
     * @param array[] $objectLanguages per content object its languages, the initial one first
     *        (eZContentObjectPackageHandler::objectLanguageLists())
     * @return string[] the fallback languages, each once
     */
    static function contentFallbackLanguages( array $chosen, array $fallback, array $objectLanguages )
    {
        $fallback = array_values( array_unique( $fallback ) );
        foreach ( $objectLanguages as $languages )
        {
            $languages = array_values( array_filter( array_map( 'strval', (array)$languages ), 'strlen' ) );
            if ( !$languages || array_intersect( $languages, $chosen ) || array_intersect( $languages, $fallback ) )
                continue;
            $fallback[] = $languages[0];
        }
        return $fallback;
    }

    /**
     * The packages a site package requires, and the packages those require, down the whole chain: each once, a
     * package's own requirements before it, in the order the package.xml files list them. Only "ezpackage"
     * requirements; a required package that is not in the repository stays in the list, but its own requirements
     * are unknown. contentObjectLanguageLists() reads the languages of the whole chain with it (from 6.0.15 on;
     * before only the direct requirements' languages were compared). Installing follows the chain on its own:
     * eZPackage::install() installs a package's requirements first.
     *
     * @param eZPackage|object $sitePackage anything with attribute( 'name' ) and attribute( 'dependencies' )
     * @param callable|null $fetch name => package object or false (default: eZPackage::fetch())
     * @return array[] the requirement entries (type, name, min-version ...), the site package itself not included
     */
    static function requirementsInInstallOrder( $sitePackage, $fetch = null )
    {
        if ( $fetch === null )
        {
            $fetch = function( $name ) { return eZPackage::fetch( $name, false, false, false ); };
        }
        $order = array();
        $visiting = array( (string)$sitePackage->attribute( 'name' ) => true );
        $walk = function( $package ) use ( &$walk, &$order, &$visiting, $fetch )
        {
            $dependencies = $package->attribute( 'dependencies' );
            foreach ( isset( $dependencies['requires'] ) ? (array)$dependencies['requires'] : array() as $require )
            {
                if ( !isset( $require['type'] ) || $require['type'] != 'ezpackage' || !isset( $require['name'] ) )
                    continue;
                $name = (string)$require['name'];
                // listed already, or on the way down (a cycle): once is enough
                if ( isset( $order[$name] ) || isset( $visiting[$name] ) )
                    continue;
                $visiting[$name] = true;
                $required = call_user_func( $fetch, $name );
                if ( is_object( $required ) )
                    $walk( $required );
                $order[$name] = $require;
                unset( $visiting[$name] );
            }
        };
        $walk( $sitePackage );
        return array_values( $order );
    }

    /**
     * The languages of every content object the site package's required packages install (those of install type
     * "install"), read from the packages: one list per object, its initial language first. Empty when the site
     * package is not there.
     *
     * @param string $sitePackageName
     * @return array[]
     */
    static function contentObjectLanguageLists( $sitePackageName )
    {
        $sitePackage = $sitePackageName ? eZPackage::fetch( $sitePackageName, false, false, false ) : false;
        if ( !is_object( $sitePackage ) )
            return array();
        $dependencies = $sitePackage->attribute( 'dependencies' );
        $handler = eZPackage::packageHandler( 'ezcontentobject' );
        if ( !is_object( $handler ) || !method_exists( $handler, 'objectLanguageLists' ) )
            return array();
        $lists = array();
        foreach ( self::requirementsInInstallOrder( $sitePackage ) as $require )
        {
            $package = eZPackage::fetch( $require['name'], false, false, false );
            if ( !is_object( $package ) || $package->attribute( 'install_type' ) != 'install' )
                continue;
            // installItemsList( $type ) also returns the items of other types: filtered here
            foreach ( $package->installItemsList() as $item )
                if ( isset( $item['type'] ) && $item['type'] == 'ezcontentobject' )
                    $lists = array_merge( $lists, $handler->objectLanguageLists( $package, $item ) );
        }
        return $lists;
    }

    /**
     * The common settings (settings/override) of a new installation with ezoe.ini [EditorSettings]
     * CustomTagControls=enabled: the Online Editor's controls on custom tags (move, edit, remove, labels).
     * A site package that sets CustomTagControls itself keeps its value; its other ezoe.ini settings stay.
     * The custom tag controls are rebuilt from LoveStack (mugoweb/ezpublish-legacy, commit 63334f1681).
     *
     * @param array $commonSettings list of array( 'name' => ini file, 'settings' => block => setting => value )
     * @return array the list with the setting
     */
    static function withCustomTagControls( array $commonSettings )
    {
        foreach ( $commonSettings as $key => $setting )
        {
            if ( !is_array( $setting ) || !isset( $setting['name'] ) || $setting['name'] !== 'ezoe.ini' )
                continue;
            if ( !isset( $setting['settings']['EditorSettings']['CustomTagControls'] ) )
                $commonSettings[$key]['settings']['EditorSettings']['CustomTagControls'] = 'enabled';
            return $commonSettings;
        }
        $commonSettings[] = array( 'name' => 'ezoe.ini',
                                   'settings' => array( 'EditorSettings' => array( 'CustomTagControls' => 'enabled' ) ) );
        return $commonSettings;
    }

    /**
     * The node view tabs of the editor siteaccess (admininterface.ini [WindowControlsSettings] AdditionalTabs[]): the
     * editor's own list, then the tabs its access extensions declare in their own settings. The editor's list
     * starts with an empty AdditionalTabs[], and an access extension's settings are read before the siteaccess's,
     * so without this an access extension copied from the admin siteaccess (expai) would be switched on without
     * its tabs. Global extensions are read after the siteaccess and add their tabs themselves.
     *
     * @param array $accessExtensions ActiveAccessExtensions[] of the editor siteaccess (a copy of the admin's)
     * @param string $extensionRoot the extension directory of the installation
     * @return array tab identifiers, each once, in order
     */
    static function editorAdditionalTabs( array $accessExtensions, $extensionRoot = 'extension' )
    {
        $tabs = self::EDITOR_ADDITIONAL_TABS;
        foreach ( self::extensionAdditionalTabs( $accessExtensions, $extensionRoot ) as $tab )
        {
            if ( !in_array( $tab, $tabs, true ) )
                $tabs[] = $tab;
        }
        return $tabs;
    }

    /**
     * The AdditionalTabs[] that extensions declare in their own settings/admininterface.ini(.append.php), in the
     * order of the extension list, each once. An extension without the file, or not in the installation, adds none.
     *
     * @param array $extensions extension names
     * @param string $extensionRoot the extension directory of the installation
     * @return array
     */
    static function extensionAdditionalTabs( array $extensions, $extensionRoot = 'extension' )
    {
        $tabs = array();
        $root = rtrim( (string)$extensionRoot, '/' );
        foreach ( $extensions as $extension )
        {
            $extension = trim( (string)$extension );
            if ( $extension === '' || !preg_match( '#^[A-Za-z0-9_.-]+$#', $extension ) || strpos( $extension, '..' ) !== false )
                continue;
            $dir = $root . '/' . $extension . '/settings';
            foreach ( array( 'admininterface.ini', 'admininterface.ini.append', 'admininterface.ini.append.php' ) as $file )
            {
                if ( !is_file( $dir . '/' . $file ) )
                    continue;
                $ini = new eZINI( $file, $dir, null, false, null, true );
                if ( !$ini->hasVariable( 'WindowControlsSettings', 'AdditionalTabs' ) )
                    continue;
                foreach ( (array)$ini->variable( 'WindowControlsSettings', 'AdditionalTabs' ) as $tab )
                {
                    $tab = trim( (string)$tab );
                    if ( $tab !== '' && !in_array( $tab, $tabs, true ) )
                        $tabs[] = $tab;
                }
            }
        }
        return $tabs;
    }

    function createEditorSiteAccess( $adminSiteaccessName, $editorSiteaccessName )
    {
        $adminDir = "settings/siteaccess/$adminSiteaccessName";
        $editorDir = "settings/siteaccess/$editorSiteaccessName";
        $files = glob( $adminDir . '/*.ini.append.php' );
        if ( !$files || !eZDir::mkdir( $editorDir, false, true ) && !is_dir( $editorDir ) )
            return false;
        foreach ( $files as $file )
        {
            if ( !copy( $file, $editorDir . '/' . basename( $file ) ) )
                return false;
        }

        $site = new eZINI( 'site.ini.append.php', $editorDir, null, null, null, true, true );
        $site->setReadOnlySettingsCheck( false );
        $site->setVariable( 'DesignSettings', 'SiteDesign', 'editor' );
        $site->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'admin4l', 'admin4', 'admin3', 'admin2', 'admin' ) );
        $site->setVariable( 'SiteAccessSettings', 'ExtensionSettingsSiteAccess', $adminSiteaccessName );
        $site->setVariable( 'SiteSettings', 'SiteName', 'Editor' );
        // exp_adminui once, as the admin has it (activateAdminUIAccessExtension()), so AdminUI is a design choice of
        // the editor's UI switch as well
        $editorAccessExtensions = self::withAdminUIAccessExtension(
            $site->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' )
                ? (array)$site->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) : array(),
            eZExtension::baseDirectory() );
        // without the imports (sqliimport): they belong to the administration (expInstallDefaultExtensions::EDITOR_EXCLUDED)
        if ( class_exists( 'expInstallDefaultExtensions' ) )
            $editorAccessExtensions = expInstallDefaultExtensions::editorAccessExtensions( $editorAccessExtensions );
        if ( $editorAccessExtensions || $site->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' ) )
            $site->setVariable( 'ExtensionSettings', 'ActiveAccessExtensions', $editorAccessExtensions );
        // its own address, not the admin's (SiteURL is written without the scheme)
        $urls = $this->siteaccessURLs();
        $editorURL = preg_replace( '#^[a-zA-Z0-9]+://#', '', rtrim( (string)$urls['editor_url'], '/' ) );
        if ( $editorURL !== '' )
            $site->setVariable( 'SiteSettings', 'SiteURL', $editorURL );
        $rules = array( 'access;enable', 'moduleall', 'access;disable' );
        foreach ( self::EDITOR_DISABLED_MODULES as $module )
            $rules[] = 'module;' . $module;
        $site->setVariable( 'SiteAccessRules', 'Rules', $rules );
        if ( !$site->save( false, false, false, false, true, true ) )
            return false;

        $menu = new eZINI( 'menu.ini.append.php', $editorDir, null, null, null, true, true );
        $menu->setVariable( 'TopAdminMenu', 'Tabs', array( 'dashboard', 'content', 'media', 'users', 'shop', 'eztags', 'newsletter' ) );
        $menu->setVariable( 'TopAdminMenu', 'HiddenTabs', self::EDITOR_HIDDEN_TABS );
        $toolbar = new eZINI( 'toolbar.ini.append.php', $editorDir, null, null, null, true, true );
        // Bookmarks first, then the interface choices (uiswitch); no Clear cache (the editor has no setup module)
        $toolbar->setVariable( 'Toolbar_admin_right', 'Tool', array( 'admin_bookmarks', 'admin_ui_switch', 'admin_current_user', 'admin_preferences' ) );
        $toolbar->setVariable( 'Toolbar_admin_developer', 'Tool', array() );
        $interface = new eZINI( 'admininterface.ini.append.php', $editorDir, null, null, null, true, true );
        $accessExtensions = $site->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' )
            ? (array)$site->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) : array();
        $interface->setVariable( 'WindowControlsSettings', 'AdditionalTabs',
                                 self::editorAdditionalTabs( $accessExtensions, eZExtension::baseDirectory() ) );
        $interface->setVariable( 'WindowControlsSettings', 'HiddenTabs', array( 'layouts' ) );
        return $menu->save( false, false, false, false, true, true )
            && $toolbar->save( false, false, false, false, true, true )
            && $interface->save( false, false, false, false, true, true );
    }

    /**
     * Whether the installation has the exp_adminui extension, which the adminui siteaccess needs for its design.
     *
     * @param string $extensionRoot the extension directory of the installation
     * @return bool
     */
    static function adminUIAvailable( $extensionRoot = 'extension' )
    {
        return is_dir( rtrim( (string)$extensionRoot, '/' ) . '/' . self::ADMINUI_EXTENSION );
    }

    /**
     * The extension that serves the REST API of a new installation: ezprestapi, which answers the content reads at
     * /api/ezp/v1/... and /api/ezp/v2/... and the writes at v2 from one route table, or, on a tree that does not
     * have it, the deprecated v1 provider ezprestapiprovider. Never both: one extension, one activation.
     *
     * @param string $extensionRoot the extension directory of the installation
     * @return string|null null when neither is on disk
     */
    static function restApiExtension( $extensionRoot = 'extension' )
    {
        foreach ( array( 'ezprestapi', 'ezprestapiprovider' ) as $extension )
        {
            if ( is_dir( rtrim( (string)$extensionRoot, '/' ) . '/' . $extension ) )
                return $extension;
        }
        return null;
    }

    /**
     * The ActiveAccessExtensions[] of the admin and editor siteaccesses with exp_adminui added once, at the end, when
     * the installation has the extension. Why: the UI switch's design provider offers a design only when its
     * directory is in an active design extension, so AdminUI is a choice of the design menu on the admin and the
     * editor only with exp_adminui switched on there; its global settings (design.ini DesignExtensions[]) come
     * along. It stays an access extension, never in ActiveExtensions[], and the siteaccesses keep their own
     * SiteDesign. Without the extension the list is returned as it was (empty and repeated names left out).
     *
     * @param array $accessExtensions ActiveAccessExtensions[] of the siteaccess
     * @param string $extensionRoot the extension directory of the installation
     * @return array
     */
    static function withAdminUIAccessExtension( array $accessExtensions, $extensionRoot = 'extension' )
    {
        $list = array();
        foreach ( $accessExtensions as $extension )
        {
            $extension = trim( (string)$extension );
            if ( $extension !== '' && !in_array( $extension, $list, true ) )
                $list[] = $extension;
        }
        if ( self::adminUIAvailable( $extensionRoot ) && !in_array( self::ADMINUI_EXTENSION, $list, true ) )
            $list[] = self::ADMINUI_EXTENSION;
        return $list;
    }

    /**
     * Adds exp_adminui to ActiveAccessExtensions[] of a siteaccess's site.ini.append.php (withAdminUIAccessExtension()),
     * once, when the installation has the extension. The file is written only when the list changes.
     *
     * @param string $siteaccessDir settings/siteaccess/<name>
     * @param string $extensionRoot the extension directory of the installation
     * @return bool|null true done (or nothing to do), null skipped (no exp_adminui), false failed
     */
    static function activateAdminUIAccessExtension( $siteaccessDir, $extensionRoot = 'extension' )
    {
        if ( !self::adminUIAvailable( $extensionRoot ) )
            return null;
        $siteaccessDir = rtrim( (string)$siteaccessDir, '/' );
        if ( !file_exists( $siteaccessDir . '/site.ini.append.php' ) )
            return false;
        $site = new eZINI( 'site.ini.append.php', $siteaccessDir, null, null, null, true, true );
        $site->setReadOnlySettingsCheck( false );
        $current = $site->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' )
                 ? array_values( (array)$site->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) ) : array();
        $list = self::withAdminUIAccessExtension( $current, $extensionRoot );
        if ( $list === $current )
            return true;
        $site->setVariable( 'ExtensionSettings', 'ActiveAccessExtensions', $list );
        return (bool)$site->save( false, false, false, false, true, true );
    }

    /**
     * The address of the adminui siteaccess: the admin siteaccess's SiteURL with the siteaccess name as its path
     * (example.com/admin -> example.com/adminui, admin.example.com -> admin.example.com/adminui). It is reached by
     * URI matching only, so its address is a path on whatever host or port the admin siteaccess has.
     *
     * @param string $adminSiteURL the admin siteaccess's SiteURL, with or without a scheme
     * @param string $adminSiteaccessName
     * @param string $name the adminui siteaccess's name
     * @return string without a scheme, '' when the admin siteaccess has no SiteURL
     */
    static function adminUISiteURL( $adminSiteURL, $adminSiteaccessName, $name = self::ADMINUI_SITEACCESS )
    {
        $url = preg_replace( '#^[a-zA-Z0-9]+://#', '', rtrim( trim( (string)$adminSiteURL ), '/' ) );
        if ( $url === '' )
            return '';
        $suffix = '/' . $adminSiteaccessName;
        if ( (string)$adminSiteaccessName !== '' && substr( $url, -strlen( $suffix ) ) === $suffix )
            $url = substr( $url, 0, -strlen( $suffix ) );
        return $url . '/' . $name;
    }

    /**
     * What the adminui siteaccess's site.ini.append.php changes in the copy of the admin one: its name, address,
     * design chain and the extension switched on for it alone. Everything else (database, languages, VarDir,
     * RequireUserLogin, LoginPage, ShowHiddenNodes, RelatedSiteAccessList, access rules) stays as the admin has it.
     *
     * @param string $adminSiteURL
     * @param string $adminSiteaccessName
     * @param array $accessExtensions the ActiveAccessExtensions the admin siteaccess has
     * @param string $name
     * @return array [block][setting] => value
     */
    static function adminUISiteINIChanges( $adminSiteURL, $adminSiteaccessName, array $accessExtensions = array(), $name = self::ADMINUI_SITEACCESS )
    {
        $accessExtensions = array_values( array_unique( array_merge( array_values( array_filter( array_map( 'strval', $accessExtensions ), 'strlen' ) ),
                                                                     array( self::ADMINUI_EXTENSION ) ) ) );
        $changes = array( 'SiteSettings' => array( 'SiteName' => 'Admin UI' ),
                          'ExtensionSettings' => array( 'ActiveAccessExtensions' => $accessExtensions ),
                          'DesignSettings' => array( 'SiteDesign' => self::ADMINUI_SITE_DESIGN,
                                                     'AdditionalSiteDesignList' => self::ADMINUI_ADDITIONAL_SITE_DESIGNS ),
                          'SiteAccessSettings' => array( 'RequireUserLogin' => 'true' ) );
        $url = self::adminUISiteURL( $adminSiteURL, $adminSiteaccessName, $name );
        if ( $url !== '' )
            $changes['SiteSettings']['SiteURL'] = $url;
        return $changes;
    }

    /**
     * settings/siteaccess/<adminui> from the admin siteaccess: a copy of every admin settings file, then the changes
     * of adminUISiteINIChanges() in site.ini and the icon and editor settings files emptied (ADMINUI_EMPTIED_FILES).
     * Writes files only; whether the siteaccess is wanted is createAdminUISiteAccess()'s question.
     *
     * @param string $adminDir settings/siteaccess/<admin>
     * @param string $targetDir settings/siteaccess/<adminui>
     * @param string $adminSiteaccessName
     * @param string $name
     * @return bool
     */
    static function writeAdminUISiteAccess( $adminDir, $targetDir, $adminSiteaccessName, $name = self::ADMINUI_SITEACCESS )
    {
        $files = glob( rtrim( $adminDir, '/' ) . '/*.ini.append.php' );
        if ( !$files || !file_exists( rtrim( $adminDir, '/' ) . '/site.ini.append.php' ) )
            return false;
        if ( !is_dir( $targetDir ) && !eZDir::mkdir( $targetDir, false, true ) && !is_dir( $targetDir ) )
            return false;
        foreach ( $files as $file )
        {
            if ( in_array( basename( $file ), self::ADMINUI_EMPTIED_FILES, true ) )
                continue;
            if ( !copy( $file, $targetDir . '/' . basename( $file ) ) )
                return false;
        }
        foreach ( self::ADMINUI_EMPTIED_FILES as $emptied )
        {
            $text = "<?php /* #?ini charset=\"utf-8\"?\n"
                  . "# $name: the " . ( $emptied === 'icon.ini.append.php' ? 'icon set' : 'editor settings' )
                  . " come from the " . self::ADMINUI_EXTENSION . " extension (its settings/siteaccess/" . self::ADMINUI_SITEACCESS . ")\n"
                  . "*/ ?>\n";
            if ( file_put_contents( $targetDir . '/' . $emptied, $text ) === false )
                return false;
        }

        $site = new eZINI( 'site.ini.append.php', $targetDir, null, null, null, true, true );
        $site->setReadOnlySettingsCheck( false );
        $adminURL = $site->hasVariable( 'SiteSettings', 'SiteURL' ) ? (string)$site->variable( 'SiteSettings', 'SiteURL' ) : '';
        $accessExtensions = $site->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' )
                          ? (array)$site->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) : array();
        foreach ( self::adminUISiteINIChanges( $adminURL, $adminSiteaccessName, $accessExtensions, $name ) as $block => $settings )
        {
            foreach ( $settings as $setting => $value )
                $site->setVariable( $block, $setting, $value );
        }
        return (bool)$site->save( false, false, false, false, true, true );
    }

    /**
     * Makes the adminui siteaccess from the installed admin siteaccess when the exp_adminui extension is in the
     * installation, and logs why not when it is not. Called by the multisite package's post-install
     * (sevenx-multi-site-installer.php) and by the setup after the post-install, once per request.
     *
     * @param string $adminSiteaccessName
     * @param string $siteaccessRoot settings/siteaccess of the installation
     * @param string $extensionRoot extension of the installation
     * @param bool $log write the outcome to var/log/setup.log
     * @return bool|null true made, null skipped (no exp_adminui), false failed
     */
    static function createAdminUISiteAccess( $adminSiteaccessName, $siteaccessRoot = 'settings/siteaccess', $extensionRoot = 'extension', $log = true )
    {
        $name = self::ADMINUI_SITEACCESS;
        $siteaccessRoot = rtrim( (string)$siteaccessRoot, '/' );
        $targetDir = $siteaccessRoot . '/' . $name;
        if ( !self::adminUIAvailable( $extensionRoot ) )
        {
            if ( $log )
                eZLog::write( "eZStepCreateSites: no $name siteaccess, the " . self::ADMINUI_EXTENSION . " extension is not in $extensionRoot", 'setup.log' );
            return null;
        }
        if ( isset( self::$AdminUISiteAccessesMade[$targetDir] ) )
            return true;
        $made = self::writeAdminUISiteAccess( $siteaccessRoot . '/' . $adminSiteaccessName, $targetDir, $adminSiteaccessName, $name );
        if ( $made )
            self::$AdminUISiteAccessesMade[$targetDir] = true;
        if ( $log )
            eZLog::write( "eZStepCreateSites: the $name siteaccess " . ( $made ? 'was made' : 'could not be made' ) . " from $siteaccessRoot/$adminSiteaccessName", 'setup.log' );
        return $made;
    }

    function initializePackage( // $package,
                                $siteType,
                                &$accessMap, $charset,
                                &$extraLanguageCodes, &$allLanguages, &$primaryLanguage,
                                &$admin,
                                &$resultArray )
    {
        // Time limit #3:
        // For MongoDB installs the package importer does thousands of individual
        // round-trip writes (one per attribute, word-index entry, url-alias …).
        // Remove the PHP script execution limit entirely; PHP-FPM's
        // request_terminate_timeout is the only remaining wall-clock cap.
        @set_time_limit( 0 );

        // The canonical public/admin siteaccess names for this installation.
        $userSiteaccessName = 'site';
        $adminSiteaccessName = 'admin';

        switch ( $siteType['access_type'] )
        {
            case 'port':
            {
                $accessMap['port'][$siteType['access_type_value']] = $userSiteaccessName;
                $accessMap['port'][$siteType['admin_access_type_value']] = $adminSiteaccessName;
            } break;
            case 'hostname':
            {
                $accessMap['hostname'][$siteType['access_type_value']] = $userSiteaccessName;
                $accessMap['hostname'][$siteType['admin_access_type_value']] = $adminSiteaccessName;
            } break;
            case 'url':
            default:
            {
                $accessMap['url'][$siteType['access_type_value']] = $userSiteaccessName;
                $accessMap['url'][$siteType['admin_access_type_value']] = $adminSiteaccessName;
            } break;
        }
        $accessMap['accesses'][] = $userSiteaccessName;
        $accessMap['accesses'][] = $adminSiteaccessName;
        // the editor siteaccess (the admin for content editing only): always there, like the admin one
        $editorSiteaccessName = 'editor';
        $editorAccessValue = trim( (string)( isset( $siteType['editor_access_type_value'] ) ? $siteType['editor_access_type_value'] : '' ) );
        if ( $editorAccessValue === '' ) // kickstart data or a wizard session from before the editor siteaccess
            $editorAccessValue = (string)eZStepSiteAccess::editorAccessValueFor( $siteType );
        $editorMap = in_array( $siteType['access_type'], array( 'port', 'hostname' ) ) ? $siteType['access_type'] : 'url';
        $accessMap[$editorMap][$editorAccessValue] = $editorSiteaccessName;
        $accessMap['accesses'][] = $editorSiteaccessName;
        // the Admin UI siteaccess when exp_adminui is in the installation: by URI only (/adminui), so it is
        // listed but given no host, port or path entry of the access map
        if ( self::adminUIAvailable() )
            $accessMap['accesses'][] = self::ADMINUI_SITEACCESS;
        $accessMap['sites'][] = $userSiteaccessName;
        $userDesignName = $siteType['identifier'];

        $languageObjects = $allLanguages;

        $databaseMap = eZSetupDatabaseMap();

        $databaseInfo = $this->PersistenceList['database_info'];
        $databaseInfo['info'] = $databaseMap[$databaseInfo['type']];

        $dbServer = $databaseInfo['server'];
        $dbPort = $databaseInfo['port'];
        $dbName = $databaseInfo['dbname'] ?? $databaseInfo['database'] ?? '';
        $dbSocket = $databaseInfo['socket'];
        $dbUser = $databaseInfo['user'];
        // libSQL and Turso: the auth token the database page keeps sealed, written as the Password exp:install writes
        $dbPwd = eZStepInstaller::databasePassword( $databaseInfo );
        $dbCharset = $charset;
        $dbDriver = $databaseInfo['info']['driver'];
        // a driver kept in an extension (Oracle: ezoracle): its settings (schema
        // handler, column translations) are needed from the first CREATE TABLE
        eZSetupActivateDatabaseExtension( $databaseInfo['info'] );

        $dbName = $siteType['database'];
        if ( $databaseInfo['type'] == 'sqlite3' || eZStepInstaller::libSQLEmbedded( $databaseInfo ) )
        {
            // A file, not a server: the siteaccesses get Server=, Port=, User=,
            // Password=, Socket=disabled whatever kickstart.ini or an earlier
            // MySQL choice left in the wizard's answers, and utf-8, the only
            // encoding SQLite stores text in
            $dbServer = $dbPort = $dbUser = $dbPwd = $dbSocket = '';
            $dbCharset = 'utf-8';
            if ( trim( (string)$dbName ) === '' )
                $dbName = ( $databaseInfo['dbname'] ?? '' ) !== '' ? $databaseInfo['dbname'] : eZStepInstaller::SQLITE_DEFAULT_FILE_NAME;
        }
        $dbParameters = array( 'server' => $dbServer,
                               'port' => $dbPort,
                               'user' => $dbUser,
                               'password' => $dbPwd,
                               'socket' => $dbSocket,
                               'database' => $dbName,
                               'charset' => $dbCharset );
        if ( !empty( $databaseInfo['sqlserver'] ) )
            $dbParameters['sqlserver'] = $databaseInfo['sqlserver'];
        if ( !empty( $databaseInfo['mysqlwire'] ) )
            $dbParameters['mysqlwire'] = $databaseInfo['mysqlwire'];
        if ( !empty( $databaseInfo['libsql'] ) )
            $dbParameters['libsql'] = $databaseInfo['libsql'];
        if ( !empty( $databaseInfo['postgresql_wire'] ) )
            $dbParameters['postgresql_wire'] = $databaseInfo['postgresql_wire'];
        // a database over ODBC: its [ODBCSettings], the dialect first (expODBCDB::resolve())
        if ( eZSetupODBCParameters( $databaseInfo ) )
            $dbParameters['odbc'] = eZSetupODBCParameters( $databaseInfo );
        try
        {
            $db = eZDB::instance( $dbDriver, $dbParameters, true );
        }
        catch ( Exception $e )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-005',
                                              'text' => ( "Failed connecting to database $dbName\n" .
                                                          $e->getMessage() ) );
            eZLog::write( "eZStepCreateSites: exception connecting to database '$dbName' on server '{$dbParameters['server']}', user '{$dbParameters['user']}': " . get_class( $e ) . ' - ' . $e->getMessage(), 'setup.log' );
            return false;
        }
        if ( !$db->isConnected() )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-005',
                                              'text' => ( "Failed connecting to database $dbName\n" .
                                                          $db->errorMessage() ) );
            eZLog::write( "eZStepCreateSites: not connected to database '$dbName' on server '{$dbParameters['server']}', user '{$dbParameters['user']}', error: " . $db->errorMessage(), 'setup.log' );
            return false;
        }
        eZDB::setInstance( $db );

        $result = true;

        // Initialize the database by inserting schema and data

        if ( !isset( $siteType['existing_database'] ) )
        {
            $siteType['existing_database'] = false;
        }
        if ( $siteType['existing_database'] == eZStepInstaller::DB_DATA_REMOVE )
        {
            eZDBTool::cleanup( $db );
            // cleanup() drops only the kernel's own tables (ez*); the tables of extensions
            // (expaudit_*, explayouts_* ...) stayed and the schema load failed with "table
            // already exists" on a second install. A SQLite database is a file that is
            // emptied completely, as a removed MySQL or PostgreSQL database would be; a DuckDB file the same.
            // A MonetDB schema the same: its tables, views and sequences are dropped.
            if ( in_array( strtolower( $db->databaseName() ), array( 'sqlite', 'duckdb', 'monetdb' ), true ) && method_exists( $db, 'removeDatabase' ) )
                $db->removeDatabase( $dbName );
            // MongoDB and Oracle the same way: the collections and tables of extensions (expuser_session,
            // expaudit_*, explayouts_* ...) kept the previous installation's rows, which the new one then read
            // (the sessions of earlier installs listed as signed in, migrations seen as done). The database is
            // dropped on MongoDB; on Oracle, Db2, Informix, SAP HANA and SAP ASE every table and sequence of the schema is.
            else if ( strtolower( $db->databaseName() ) === 'mongo' && method_exists( $db, 'removeDatabase' ) )
                $db->removeDatabase( $dbName );
            else if ( in_array( strtolower( $db->databaseName() ), array( 'oracle', 'db2', 'informix', 'hana', 'ase' ), true ) )
            {
                foreach ( array( eZDBInterface::RELATION_TABLE, eZDBInterface::RELATION_SEQUENCE ) as $relationType )
                {
                    if ( !( $db->supportedRelationTypeMask() & ( 1 << $relationType ) ) )
                        continue;
                    foreach ( (array)$db->relationList( $relationType ) as $relation )
                    {
                        // Oracle Text's own tables (DR$<index>$...) and the recycle bin go with the table they
                        // belong to; dropping one of them on its own fails
                        if ( preg_match( '/^(dr\$|bin\$)/i', (string)$relation ) )
                            continue;
                        $db->removeRelation( $relation, $relationType );
                    }
                }
            }
        }

        if ( $siteType['existing_database'] != eZStepInstaller::DB_DATA_KEEP )
        {
            $result = true;
            $schemaArray = eZDbSchema::read( 'share/db_schema.dba', true );
            if ( !$schemaArray )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-001',
                                                  'message' => "Failed loading database schema file share/db_schema.dba" );
                $result = false;
            }

            if ( $result )
            {
                $result = true;
                $dataArray = eZDbSchema::read( 'share/db_data.dba', true );
                if ( !$dataArray )
                {
                    $resultArray['errors'][] = array( 'code' => 'EZSW-002',
                                                      'text' => "Failed loading database data file share/db_data.dba" );
                    $result = false;
                }

                if ( $result )
                {
                    $schemaArray = array_merge( $schemaArray, $dataArray );
                    $schemaArray['type'] = strtolower( $db->databaseName() );
                    $schemaArray['instance'] = $db;
                    $result = true;
                    $dbSchema = eZDbSchema::instance( $schemaArray );
                    if ( !$dbSchema )
                    {
                        $resultArray['errors'][] = array( 'code' => 'EZSW-003',
                                                          'text' => "Failed loading " . $db->databaseName() . " schema handler" );
                        $result = false;
                    }

                    if ( $result )
                    {
                        $result = true;
                        // This will insert the schema, then the data and
                        // run any sequence value correction SQL if required
                        $params = array( 'schema' => true,
                                         'data' => true );

                        if ( $db->databaseName() == 'mysql' )
                        {
                            $engines = $db->arrayQuery( 'SHOW ENGINES' );
                            foreach( $engines as $engine )
                            {
                                if ( $engine['Engine'] == 'InnoDB' && in_array( $engine['Support'], array( 'YES', 'DEFAULT' ) ) )
                                {
                                    $params['table_type'] = 'innodb';
                                    break;
                                }
                            }
                        }

                        if ( !$dbSchema->insertSchema( $params ) )
                        {
                            $resultArray['errors'][] = array( 'code' => 'EZSW-004',
                                                              'text' => ( "Failed inserting data to " . $db->databaseName() . "\n" .
                                                                          $db->errorMessage() ) );
                            $result = false;
                        }
                    }
                }
            }

            if ( $result && class_exists( 'expAuditIndexSchema' ) && expAuditIndexSchema::fullTextKind( $db ) === 'like' )
            {
                // The schema holds the audit index's tables; the full-text part of it (SQLite FTS5
                // table, MySQL FULLTEXT index, ...) is not a table a .dba can declare. A database
                // without it answers searches with LIKE, so a refused statement is no failure.
                expAuditIndexSchema::installFullText( $db );
            }

            if ( $result && $db->databaseName() != 'sqlite' )
            {
                // Inserting data from the dba-data files of the datatypes
                eZDataType::loadAndRegisterAllTypes();
                $registeredDataTypes = eZDataType::registeredDataTypes();
                foreach ( $registeredDataTypes as $dataType )
                {
                    if ( !$dataType->importDBDataFromDBAFile() )
                    {
                        $resultArray['errors'][] = array( 'code' => 'EZSW-002',
                                                          'text' => "Failed importing datatype related data into database: \n" .
                                                                    'datatype - ' . $dataType->DataTypeString . ", \n" .
                                                                    'dba-data file - ' . $dataType->getDBAFilePath() );
                    }
                }
            }
        }
        if ( !$result )
        {
            return false;
        }

        // Database initialization done

        // The content languages are cached in a file (ezcontentlanguage_cache.php)
        // that outlives the database it was read from. A reinstall over an
        // existing site (DatabaseAction=remove) left the previous database's
        // languages in it: fetchByLocale() below found them, addLanguage() was
        // skipped, the new database kept an empty ezcontentlanguage table, and
        // every URL alias lookup then failed ("no row was chosen for action
        // eznode:2", "The node 'users/partners' doesn't exist"). The languages
        // are read from the new database from here on.
        eZContentLanguage::expireCache();

        // Prepare languages
        $primaryLanguageLocaleCode = $primaryLanguage->localeCode();
        $primaryLanguageName = $primaryLanguage->languageName();
        $prioritizedLanguages = array_merge( array( $primaryLanguageLocaleCode ), $extraLanguageCodes );
        // The clean data stays in its own language (see
        // eZStepInstaller::CLEAN_DATA_LANGUAGE), so a site in any other
        // language needs it as the last language it falls back to, or none
        // of that content can be found. It is a fallback only: it does not
        // count as a chosen language, so no translation siteaccess is made for it.
        $cleanDataLanguageCode = eZStepInstaller::CLEAN_DATA_LANGUAGE;
        $fallbackLanguageCodes = in_array( $cleanDataLanguageCode, $prioritizedLanguages )
                                 ? array() : array( $cleanDataLanguageCode );
        // The same for the content the site package installs, when no language map was chosen (the kickstarter
        // and exp:install have no package language step, so the content comes in in its own languages): an
        // object in none of the chosen languages needs its language as a fallback. The CJW starter content is
        // in ger-DE, with eng-US translations of a fifth of it; installed with eng-US alone, every lookup of the
        // rest missed: the image paths of the import logged "pathWithNames() failed to fetch path" (125 times),
        // the site package's steps found the starter's nodes "not installed", and the site could not show them.
        if ( !isset( $this->PersistenceList['package_info']['language_map'] ) )
            $fallbackLanguageCodes = self::contentFallbackLanguages( $prioritizedLanguages, $fallbackLanguageCodes,
                                                                     self::contentObjectLanguageLists( $this->chosenSitePackage() ) );
        $siteLanguageList = array_merge( $prioritizedLanguages, $fallbackLanguageCodes );

        // The clean data's language is the first one the database gets. Its
        // rows carry language id 2 and masks built on it, and the first
        // language added is id 2: with eng-GB chosen, the site package's
        // pre-install named a class attribute in eng-GB, which added eng-GB
        // first, and every base object whose attributes say eng-US claimed
        // to be eng-GB.
        if ( !eZContentLanguage::fetchByLocale( $cleanDataLanguageCode ) )
        {
            $cleanDataLocale = eZLocale::create( $cleanDataLanguageCode );
            eZContentLanguage::addLanguage( $cleanDataLanguageCode,
                                            $cleanDataLocale ? $cleanDataLocale->internationalLanguageName() : $cleanDataLanguageCode );
            eZContentLanguage::expireCache();
        }
        // ... and the language everything done to that data works in until the
        // packages are in. The default otherwise is the ContentObjectLocale of
        // the setup's own settings, eng-GB: the site package's pre-install
        // added attributes to the base objects in it, which created eng-GB
        // as a language nobody chose, with rows for objects that do not have it.
        $GLOBALS['eZContentObjectDefaultLanguage'] = $cleanDataLanguageCode;

        $installParameters = array( 'path' => '.' );
        $installParameters['ini'] = array();
        $siteINIChanges = array();
        $url = $siteType['url'];
        if ( preg_match( "#^[a-zA-Z0-9]+://(.*)$#", $url, $matches ) )
        {
            $url = $matches[1];
        }

        $siteINIChanges['SiteAccessSettings'] = array( 'RelatedSiteAccessList' => $accessMap['accesses'] );

        $siteINIChanges['ContentSettings'] = array( 'TranslationList' => implode( ';', $extraLanguageCodes ) );
        $siteINIChanges['SiteSettings'] = array( 'SiteName' => $siteType['title'],
                                                 'SiteURL' => $url );
        $siteINIChanges['DatabaseSettings'] = array( 'DatabaseImplementation' => $dbDriver,
                                                     'Server' => $dbServer,
                                                     'Port' => $dbPort,
                                                     'Database' => $dbName,
                                                     'User' => $dbUser,
                                                     'Password' => $dbPwd,
                                                     // Empty meant the database server's default: latin1 on a stock
                                                     // MySQL, which transliterates what it cannot store, silently
                                                     'Charset' => ( $dbCharset ? $dbCharset : 'utf-8' ) );
        $siteINIChanges['FileSettings'] = array( 'VarDir' => 'var/' . $siteType['identifier'] );
        // SQL Server: the encryption the installation connected with
        if ( !empty( $databaseInfo['sqlserver'] ) )
            $siteINIChanges['SQLServerSettings'] = $databaseInfo['sqlserver'];
        if ( !empty( $databaseInfo['mysqlwire'] ) )
            $siteINIChanges['MySQLWireSettings'] = $databaseInfo['mysqlwire'];
        if ( !empty( $databaseInfo['postgresql_wire'] ) )
            $siteINIChanges['PostgreSQLWireSettings'] = $databaseInfo['postgresql_wire'];
        if ( !empty( $databaseInfo['libsql'] ) )
            $siteINIChanges['LibSQLSettings'] = $databaseInfo['libsql'];
        if ( eZSetupODBCParameters( $databaseInfo ) )
            $siteINIChanges['ODBCSettings'] = eZSetupODBCParameters( $databaseInfo );
        if ( trim( $dbSocket ) != '' )
            $siteINIChanges['DatabaseSettings']['Socket'] = $dbSocket;
        else
            $siteINIChanges['DatabaseSettings']['Socket'] = 'disabled';
        if ( $admin['email'] )
        {
            $siteINIChanges['InformationCollectionSettings'] = array( 'EmailReceiver' => false );
            $siteINIChanges['UserSettings'] = array( 'RegistrationEmail' => false );
            $siteINIChanges['MailSettings'] = array( 'AdminEmail' =>  $admin['email'],
                                                     'EmailSender' => false );
        }
        $siteINIChanges['RegionalSettings'] = array( 'Locale' => $primaryLanguage->localeFullCode(),
                                                     'ContentObjectLocale' => $primaryLanguage->localeCode(),
                                                     'SiteLanguageList' => $siteLanguageList );
        if ( $primaryLanguage->localeCode() == 'eng-GB' )
            $siteINIChanges['RegionalSettings']['TextTranslation'] = 'disabled';
        else
            $siteINIChanges['RegionalSettings']['TextTranslation'] = 'enabled';

        $installParameters['ini']['siteaccess'][$adminSiteaccessName]['site.ini.append'] = $siteINIChanges;
        $installParameters['ini']['siteaccess'][$userSiteaccessName]['site.ini.append'] = $siteINIChanges;
        $installParameters['ini']['siteaccess'][$userSiteaccessName]['site.ini']['DesignSettings'] = array( 'SiteDesign' => $userDesignName );
        $installParameters['variables']['user_siteaccess'] = $userSiteaccessName;
        $installParameters['variables']['admin_siteaccess'] = $adminSiteaccessName;
        $installParameters['variables']['design'] = $userDesignName;

        $tmpSiteINI = eZINI::create( 'site.ini' );
        // Set ReadOnlySettingsCheck to false: towards
        // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
        $tmpSiteINI->setReadOnlySettingsCheck( false );

        $tmpSiteINI->setVariable( 'FileSettings', 'VarDir', $siteINIChanges['FileSettings']['VarDir'] );

        // Change the current translation variables, before other parts start using them
        $tmpSiteINI->setVariable( 'RegionalSettings', 'Locale', $siteINIChanges['RegionalSettings']['Locale'] );
        $tmpSiteINI->setVariable( 'RegionalSettings', 'ContentObjectLocale', $siteINIChanges['RegionalSettings']['ContentObjectLocale'] );
        $tmpSiteINI->setVariable( 'RegionalSettings', 'TextTranslation', $siteINIChanges['RegionalSettings']['TextTranslation'] );

        $tmpSiteINI->save( false, '.append.php', false, true, "settings/siteaccess/$userSiteaccessName" );

        /*
        $typeFunctionality = eZSetupFunctionality( $siteType['identifier'] );
        $extraFunctionality = array_merge( isset( $this->PersistenceList['additional_packages'] ) ?
                                           $this->PersistenceList['additional_packages'] :
                                           array(),
                                           $typeFunctionality['required'] );
        $extraFunctionality = array_unique( $extraFunctionality );
        */

        // Add a policy to permit editors using OE
        eZPolicy::createNew( 3, array( 'ModuleName' => 'ezoe', 'FunctionName' => '*' ) );

        // Install site package and it's required packages
        $sitePackageName = $this->chosenSitePackage();
        $sitePackage = eZPackage::fetch( $sitePackageName );
        if ( !is_object( $sitePackage ) )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-041',
                                              'text' => " Could not fetch site package: '$sitePackageName'" );
            return false;
        }

        $dependecies = $sitePackage->attribute('dependencies');
        $requires = $dependecies['requires'];
        $requiredPackages = array();

        // Include setting files
        $settingsFiles = $sitePackage->attribute( 'settings-files' );
        foreach( $settingsFiles as $settingsFileName )
        {
            if ( file_exists( $sitePackage->path() . '/settings/' . $settingsFileName ) )
            {
                include_once( $sitePackage->path() . '/settings/' . $settingsFileName );
            }
        }

        // Call user function for additional setup tasks.
        if ( function_exists( 'eZSitePreInstall' ) )
            eZSitePreInstall( $siteType );

        // Make sure objects use the selected main language instead of eng-GB.
        //
        // This relabels clean data written in eng-GB, which is what the
        // upstream data was, as the primary language. The clean data here is
        // in eng-US and is kept in it (see eZStepInstaller::CLEAN_DATA_LANGUAGE),
        // so it only runs for eng-GB clean data. Run on any eng-GB row it found,
        // it turned a language the pre-install had created, or one the user
        // chose next to the primary one, into a second copy of the primary
        // language: two eng-US rows, masks that stopped matching, and a
        // post-install that could no longer find the users node.
        $engLanguageObj = ( $cleanDataLanguageCode == 'eng-GB' ) ? eZContentLanguage::fetchByLocale( 'eng-GB' ) : false;

        if ( $engLanguageObj != false && $primaryLanguageLocaleCode != 'eng-GB' )
        {
            $engLanguageID = (int)$engLanguageObj->attribute( 'id' );
            $updateSql = "UPDATE ezcontent_language
SET
locale='$primaryLanguageLocaleCode',
name='$primaryLanguageName'
WHERE
id=$engLanguageID";
            $db->query( $updateSql );
            eZContentLanguage::expireCache();
            $primaryLanguageObj = eZContentLanguage::fetchByLocale( $primaryLanguageLocaleCode );

            // Add it if it is missing (most likely)
            if ( !$primaryLanguageObj )
            {
                $primaryLanguageObj = eZContentLanguage::addLanguage( $primaryLanguageLocaleCode, $primaryLanguageName );
            }

            $primaryLanguageID = (int)$primaryLanguageObj->attribute( 'id' );

            // Find objects which are always available. eZDB::bitAnd() writes the
            // bit test in each database's dialect (BITAND on Oracle, & elsewhere).
            $sql = "SELECT id
FROM
ezcontentobject
WHERE
" . $db->bitAnd( 'language_mask', 1 ) . " = 1";
            $objectList = array();
            $list = $db->arrayQuery( $sql );
            foreach ( (array)$list as $row )
            {
                $objectList[] = (int)$row['id'];
            }
            // this runs on the base data only (a few dozen objects), far below
            // Oracle's 1000 items per IN list; IN ( 0 ) when there is none, as
            // "IN ( )" is not SQL
            $inSql = 'IN ( ' . ( $objectList ? implode( ', ', $objectList ) : '0' ) . ' )';

            // Updates databases that have eng-GB data to the new locale.
            $updateSql = "UPDATE ezcontentobject_name
SET
content_translation='$primaryLanguageLocaleCode',
real_translation='$primaryLanguageLocaleCode',
language_id=$primaryLanguageID
WHERE
content_translation='eng-GB' OR
real_translation='eng-GB'";
            $db->query( $updateSql );
            // Fix always available
            $updateSql = "UPDATE ezcontentobject_name
SET
language_id=language_id+1
WHERE
contentobject_id $inSql";
            $db->query( $updateSql );

            // attributes
            $updateSql = "UPDATE ezcontentobject_attribute
SET
language_code='$primaryLanguageLocaleCode',
language_id=$primaryLanguageID
WHERE
language_code='eng-GB'";
            $db->query( $updateSql );
            // Fix always available
            $updateSql = "UPDATE ezcontentobject_attribute
SET
language_id=language_id+1
WHERE
contentobject_id $inSql";
            $db->query( $updateSql );

            // version
            $updateSql = "UPDATE ezcontentobject_version
SET
initial_language_id=$primaryLanguageID,
language_mask=$primaryLanguageID
WHERE
initial_language_id=$engLanguageID";
            $db->query( $updateSql );
            // Fix always available
            $updateSql = "UPDATE ezcontentobject_version
SET
language_mask=language_mask+1
WHERE
contentobject_id $inSql";
            $db->query( $updateSql );

            // object
            $updateSql = "UPDATE ezcontentobject
SET
initial_language_id=$primaryLanguageID,
language_mask=$primaryLanguageID
WHERE
initial_language_id=$engLanguageID";
            $db->query( $updateSql );
            // Fix always available
            $updateSql = "UPDATE ezcontentobject
SET
language_mask=language_mask+1
WHERE
id $inSql";
            $db->query( $updateSql );

            // content object state groups & states
            $mask = $primaryLanguageID | 1;

            $db->query( "UPDATE ezcobj_state_group
                         SET language_mask = $mask, default_language_id = $primaryLanguageID
                         WHERE default_language_id = $engLanguageID" );

            $db->query( "UPDATE ezcobj_state
                         SET language_mask = $mask, default_language_id = $primaryLanguageID
                         WHERE default_language_id = $engLanguageID" );

            $db->query( "UPDATE ezcobj_state_group_language
                         SET language_id = $primaryLanguageID
                         WHERE language_id = $engLanguageID" );

            $db->query( "UPDATE ezcobj_state_language
                         SET language_id = $primaryLanguageID
                         WHERE language_id = $engLanguageID" );

            // ezcontentclass_name
            $updateSql = "UPDATE ezcontentclass_name
SET
language_locale='$primaryLanguageLocaleCode'
WHERE
language_locale='eng-GB'";
            $db->query( $updateSql );

            // use high-level api, because it's impossible to update serialized names with direct sqls.
            // use direct access to 'NameList' to avoid unnecessary sql-requests and because
            // we do 'replacement' of existing language(with some 'id') with another language code.
            $contentClassList = eZContentClass::fetchList();
            foreach( $contentClassList as $contentClass )
            {
                // Only carry a name across when there is one to carry.
                //
                // This block converts a base install seeded in eng-GB to the
                // chosen primary language. When the base data is already seeded
                // in that language there is no eng-GB entry at all, so name()
                // returns an empty string - and that empty string was written
                // straight over the real name. eZContentClass::store() then
                // serialised it as a:2:{s:6:"eng-US";s:0:"";...}, which is what
                // an initDefault() name list looks like, leaving every class the
                // base data seeds - folder, article, user, user_group, image,
                // file, link, comment, common_ini_settings, template_look - and
                // all of their attributes with a blank label in every interface
                // that prints one.
                //
                // The ezcontentclass_name rows escaped because the UPDATE above
                // only rewrites rows whose locale is eng-GB, and because
                // setHasDirtyData( false ) below deliberately skips rewriting
                // them - which is why the names survived in that table while the
                // serialized column was emptied.
                $classAttributes = $contentClass->fetchAttributes();
                foreach( $classAttributes as $classAttribute )
                {
                    $engName = $classAttribute->NameList->name( 'eng-GB' );
                    if ( $engName !== false && trim( (string)$engName ) !== '' )
                        $classAttribute->NameList->setName( $engName, $primaryLanguageLocaleCode );
                    $classAttribute->NameList->setAlwaysAvailableLanguage( $primaryLanguageLocaleCode );
                    $classAttribute->NameList->removeName( 'eng-GB' );
                    $classAttribute->store();
                }

                $engName = $contentClass->NameList->name( 'eng-GB' );
                if ( $engName !== false && trim( (string)$engName ) !== '' )
                    $contentClass->NameList->setName( $engName, $primaryLanguageLocaleCode );
                $contentClass->NameList->setAlwaysAvailableLanguage( $primaryLanguageLocaleCode );
                $contentClass->NameList->removeName( 'eng-GB' );
                $contentClass->NameList->setHasDirtyData( false ); // to not update 'ezcontentclass_name', because we've already updated it.
                $contentClass->store();
            }

        }
        // Setup all languages
        foreach ( $allLanguages as $languageObject )
        {
            $primaryLanguageObj = eZContentLanguage::fetchByLocale( $languageObject->localeCode() );
            // Add it if it is missing (most likely)
            if ( !$primaryLanguageObj )
            {
                $primaryLanguageObj = eZContentLanguage::addLanguage( $languageObject->localeCode(), $languageObject->internationalLanguageName() );
            }
        }
        // ... and the fallback languages: one the import would create only when it reaches the first object in
        // it is not in the list set below, and every lookup of that content during the import still misses
        foreach ( $fallbackLanguageCodes as $fallbackLanguageCode )
        {
            if ( !eZContentLanguage::fetchByLocale( $fallbackLanguageCode ) )
            {
                $fallbackLocale = eZLocale::create( $fallbackLanguageCode );
                eZContentLanguage::addLanguage( $fallbackLanguageCode,
                                                $fallbackLocale ? $fallbackLocale->internationalLanguageName() : $fallbackLanguageCode );
            }
        }
        eZContentLanguage::expireCache();
        // Make sure priority list is changed to the new chosen languages
        eZContentLanguage::setPrioritizedLanguages( $siteLanguageList );

        if ( $siteType['existing_database'] != eZStepInstaller::DB_DATA_KEEP )
        {
            $user = eZUser::instance( 14 );  // Must be initialized to make node assignments work correctly
            if ( !is_object( $user ) )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-020',
                                                  'text' => "Could not fetch administrator user object" );
                return false;
            }
            // Make sure Admin is the currently logged in user
            // This makes sure all new/changed objects get this as creator
            $user->loginCurrent();

            // by default(if 'language_map' is not set) create all necessary languages
            $languageMap = ( isset( $this->PersistenceList['package_info'] ) && isset( $this->PersistenceList['package_info']['language_map'] ) )
                                ? $this->PersistenceList['package_info']['language_map']
                                : true;

            if ( is_array( $languageMap ) && count( $languageMap ) > 0 )
            {
                //
                // Create necessary languages and set them as "prioritized languages" to avoid
                // drawbacks in fetch functions, like eZContentObjectTreeNode::fetch().
                //
                $prioritizedLanguageObjects = eZContentLanguage::prioritizedLanguages(); // returned objects
                foreach ( $languageMap as $fromLanguage => $toLanguage )
                {
                    if ( $toLanguage != 'skip' )
                    {
                        $prioritizedLanguageObjects[] = eZContentLanguage::fetchByLocale( $toLanguage, true );
                    }
                }
                $prioritizedLanguageLocales = array();
                foreach ( $prioritizedLanguageObjects as $language )
                {
                    $locale = $language->attribute( 'locale' );
                    if ( !in_array( $locale, $prioritizedLanguageLocales ) )
                    {
                        $prioritizedLanguageLocales[] = $locale;
                    }
                }
                eZContentLanguage::setPrioritizedLanguages( $prioritizedLanguageLocales );
            }


            // MongoDB: the built-in search engine indexes every word of every
            // attribute for each published object (SELECT + INSERT per word per
            // object). With ~200 demo objects × hundreds of words each, this
            // alone accounts for tens of thousands of extra MongoDB round-trips.
            // Disable the engine for the bulk import; re-enable it afterwards.
            // Search can be rebuilt via the indexcontent cron job post-install.
            $searchEngineGlobalKey = 'eZSearchPlugin_' . ( $GLOBALS['eZCurrentAccess']['name'] ?? '' );
            $previousSearchEngineInstance = $GLOBALS[$searchEngineGlobalKey] ?? null;
            $searchEngineWasSet = array_key_exists( $searchEngineGlobalKey, $GLOBALS );
            if ( $db->databaseName() === 'mongo' )
                $GLOBALS[$searchEngineGlobalKey] = false; // returning false makes all eZSearch calls no-ops

            foreach ( $requires as $require )
            {
                if ( $require['type'] != 'ezpackage' )
                    continue;

                $packageName = $require['name'];
                $package = eZPackage::fetch( $packageName, false, false, false );

                if ( is_object( $package ) )
                {
                    $requiredPackages[] = $package;
                    if ( $package->attribute( 'install_type' ) == 'install' )
                    {
                        $installParameters = array( 'use_dates_from_package' => true,
                                                    'site_access_map' => array( '*' => $userSiteaccessName ),
                                                    'top_nodes_map' => array( '*' => 2 ),
                                                    'design_map' => array( '*' => $userDesignName ),
                                                    'language_map' => $languageMap,
                                                    'restore_dates' => true,
                                                    'user_id' => $user->attribute( 'contentobject_id' ),
                                                    'non-interactive' => true );
                        $status = $package->install( $installParameters );
                        if ( !$status )
                        {
                            $errorText = "Unable to install package '$packageName'";
                            if ( isset( $installParameters['error']['description'] ) )
                                $errorText .= ": " . $installParameters['error']['description'];

                            $resultArray['errors'][] = array( 'code' => 'EZSW-051',
                                                              'text' => $errorText );
                            return false;
                        }
                    }
                }
                else
                {
                    // Restore search engine before returning on error
                    if ( $searchEngineWasSet )
                        $GLOBALS[$searchEngineGlobalKey] = $previousSearchEngineInstance;
                    else
                        unset( $GLOBALS[$searchEngineGlobalKey] );

                    $resultArray['errors'][] = array( 'code' => 'EZSW-050',
                                                      'text' => "Could not fetch required package: '$packageName'" );
                    return false;
                }
                unset( $package );
            }
        }

        // Restore search engine instance now that bulk package import is done.
        // The indexcontent cron job will rebuild the search index post-install.
        if ( $searchEngineWasSet )
            $GLOBALS[$searchEngineGlobalKey] = $previousSearchEngineInstance;
        else
            unset( $GLOBALS[$searchEngineGlobalKey] );

        $GLOBALS['eZContentObjectDefaultLanguage'] = $primaryLanguageLocaleCode;

        $nodeRemoteMap = array();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->find( 'ezcontentobject_tree', [], ['node_id' => 1, 'remote_id' => 1] );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT node_id, remote_id FROM ezcontentobject_tree" );
        }
        foreach ( $rows as $row )
        {
            $remoteID = $row['remote_id'];
            if ( strlen( trim( $remoteID ) ) > 0 )
                $nodeRemoteMap[$remoteID] = $row['node_id'];
        }

        $objectRemoteMap = array();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->find( 'ezcontentobject', [], ['id' => 1, 'remote_id' => 1] );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT id, remote_id FROM ezcontentobject" );
        }
        foreach ( $rows as $row )
        {
            $remoteID = $row['remote_id'];
            if ( strlen( trim( $remoteID ) ) > 0 )
                $objectRemoteMap[$remoteID] = $row['id'];
        }

        $classRemoteMap = array();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->find( 'ezcontentclass', [], ['id' => 1, 'identifier' => 1, 'remote_id' => 1] );
        }
        else
        {
            $rows = $db->arrayQuery( "SELECT id, identifier, remote_id FROM ezcontentclass" );
        }
        foreach ( $rows as $row )
        {
            $remoteID = $row['remote_id'];
            if ( strlen( trim( $remoteID ) ) > 0 )
                $classRemoteMap[$remoteID] = array( 'id' => $row['id'],
                                                    'identifier' => $row['identifier'] );
        }

        $siteCSS = false;
        $classesCSS = false;

        foreach( $requiredPackages as $package )
        {
            if ( $package->attribute( 'type' ) == 'sitestyle' )
            {
                $fileList = $package->fileList( 'default' );
                foreach ( $fileList as $file )
                {
                    $fileIdentifier = $file["variable-name"];
                    if ( $fileIdentifier == 'sitecssfile' )
                    {
                        $siteCSS = $package->fileItemPath( $file, 'default' );
                    }
                    else if ( $fileIdentifier == 'classescssfile' )
                    {
                        $classesCSS = $package->fileItemPath( $file, 'default' );
                    }
                }
            }
        }

        $parameters = array( 'node_remote_map' => $nodeRemoteMap,
                             'object_remote_map' => $objectRemoteMap,
                             'class_remote_map' => $classRemoteMap,
                             //'extra_functionality' => $extraFunctionality,
                             'preview_design' => $userDesignName,
                             'design_list' => array( $userDesignName, 'admin2', 'admin' ),
                             'user_siteaccess' => $userSiteaccessName,
                             'admin_siteaccess' => $adminSiteaccessName,
                             'package_object' => $sitePackage,
                             'siteaccess_urls' => $this->siteaccessURLs(),
                             'access_map' => $accessMap,
                             'site_type' => $siteType,
                             'all_language_codes' => $prioritizedLanguages,
                             // Content languages the site falls back to without
                             // having chosen them: SiteLanguageList ends with
                             // them, and no siteaccess is made for them
                             'fallback_language_codes' => $fallbackLanguageCodes,
                             // What the siteaccesses got: a site package that
                             // writes settings/override needs the chosen driver,
                             // which the global site.ini does not know yet
                             'database_settings' => $siteINIChanges['DatabaseSettings'] );

        // The chosen languages by name, so a site package does not have to
        // rely on the primary being the first of all_language_codes (every
        // chosen language, the primary first), and the answer of the package
        // language step (package language => site language, or 'skip'; true
        // when the step was not needed)
        $parameters['primary_language'] = $primaryLanguageLocaleCode;
        $parameters['extra_language_codes'] = array_values( $extraLanguageCodes );
        $parameters['language_map'] = isset( $languageMap ) ? $languageMap : true;


        $siteINIStored = false;
        $siteINIAdminStored = false;
        $designINIStored = false;

        if ( function_exists( 'eZSiteINISettings' ) )
            $extraSettings = eZSiteINISettings( $parameters );
        else
            $extraSettings = array();

        if ( function_exists( 'eZSiteAdminINISettings' ) )
            $extraAdminSettings = eZSiteAdminINISettings( $parameters );
        else
            $extraAdminSettings = array();

        if ( function_exists( 'eZSiteCommonINISettings' ) )
            $extraCommonSettings = eZSiteCommonINISettings( $parameters );
        else
            $extraCommonSettings = array();

        $isUntranslatedSettingAdded = false;
        foreach ( $extraAdminSettings as $key => $extraAdminSetting )
        {
            if ( $extraAdminSetting['name'] == 'site.ini' )
            {
                $extraAdminSettings[$key]['settings']['RegionalSettings']['ShowUntranslatedObjects'] = 'enabled';
                $isUntranslatedSettingAdded = true;
                break;
            }
        }
        if ( !$isUntranslatedSettingAdded )
        {
            $extraAdminSettings[] = array( 'name' => 'site.ini',
                                           'settings' => array( 'RegionalSettings' => array( 'ShowUntranslatedObjects' => 'enabled' ) ) );
        }

        // Enable OE and ODF extensions by default
        $extensionsToEnable = array();
        // Included in "fat" install, needs to override $extraCommonSettings extensions
        $extensionsPrepended = array( 'ezjscore', /*@EZP_BUILD_EXTENSION_ACTIVATE@*/ 'ezoe', 'ezformtoken' );
        // The image editor: expimageeditor (admin4), not ezie. Both replace the same include of admin4's image edit
        // template and only one wins, so the wizard activates one. ezie stays installed by composer.json: a site
        // package that lists it (sevenx_multisite) still activates it for the classic admin designs.
        // exp_proxy_purge (composer.json requires it) purges Varnish, nginx and CDNs when content changes. Its own
        // default is [GeneralSettings] Enabled=disabled with no Drivers[]: active, it sends, collects and queues
        // nothing until the administrator names a driver and its servers and switches it on.
        foreach (
            array(
                'expimageeditor', 'ezodf', self::restApiExtension(), 'ezmultiupload', 'eztags',
                'ezautosave', 'ezownerchange', 'exp_proxy_purge', 'ez_network', 'ez_network_demo'
            ) as $extension
        )
        {
            if ( $extension !== null && file_exists( "extension/$extension" ) )
            {
                $extensionsToEnable[] = $extension;
            }
        }
        // two-step sign-in, whatever the site package (expInstallDefaultExtensions; its settings and field come below)
        if ( class_exists( 'expInstallDefaultExtensions' ) )
        {
            foreach ( expInstallDefaultExtensions::globalExtensions( eZExtension::baseDirectory() ) as $extension )
            {
                if ( !in_array( $extension, $extensionsToEnable, true ) )
                    $extensionsToEnable[] = $extension;
            }
        }
        // the extension that carries the database driver (Oracle: ezoracle):
        // without it the site cannot even connect
        $databaseMapForSite = eZSetupDatabaseMap();
        $databaseTypeForSite = $this->PersistenceList['database_info']['type'] ?? '';
        if ( !empty( $databaseMapForSite[$databaseTypeForSite]['extension'] ) )
        {
            array_unshift( $extensionsPrepended, $databaseMapForSite[$databaseTypeForSite]['extension'] );
        }

        // The wizard's settings go over the site package's for the user and
        // admin siteaccesses. Its SiteURL is the host of the request running
        // the installation -- "localhost" for the kickstarter, which runs on
        // the command line -- while a site package that sets one knows the
        // siteaccess's real address, so the package's is kept.
        $wizardSiteINIChanges = function ( array $packageSettings ) use ( $siteINIChanges )
        {
            $changes = $siteINIChanges;
            if ( isset( $packageSettings['SiteSettings']['SiteURL'] ) && (string)$packageSettings['SiteSettings']['SiteURL'] !== '' )
                $changes['SiteSettings']['SiteURL'] = (string)$packageSettings['SiteSettings']['SiteURL'];
            return $changes;
        };

        $settingAdded = false;
        foreach ( $extraCommonSettings as $key => $extraCommonSetting )
        {
            if ( $extraCommonSetting['name'] == 'site.ini' &&
                 isset( $extraCommonSettings[$key]['settings']['ExtensionSettings']['ActiveExtensions'] ) )
            {
                $settingAdded = true;
                // Each extension listed once, where it first appears: the site
                // package's list already names several of the extensions
                // prepended and enabled here, and a plain merge wrote eight of
                // them twice into settings/override/site.ini.append.php.
                $extraCommonSettings[$key]['settings']['ExtensionSettings']['ActiveExtensions'] =
                    array_values( array_unique( array_merge( $extensionsPrepended, $extraCommonSettings[$key]['settings']['ExtensionSettings']['ActiveExtensions'], $extensionsToEnable ) ) );
                break;
            }
        }

        if ( !$settingAdded )
        {
            $extraCommonSettings[] = array( 'name' => 'site.ini',
                                            'settings' => array( 'ExtensionSettings' => array( 'ActiveExtensions' => array_values( array_unique( array_merge( $extensionsPrepended, $extensionsToEnable ) ) ) ) ) );
        }

        // A new installation closes open registration and the ezjscnode node data calls, which
        // settings/site.ini and ezjscore.ini keep open for upgraded sites: registering needs the
        // user/register policy (PolicyOmitListExclude[], read by expPolicyOmitList), the node data the
        // ezjscore/call policy with the function list ezjscnode (doc/eng-us/guides/roles-and-policies.md, 8).
        // Portions derived from LoveStack (mugoweb/ezpublish-legacy, commits 98854ab935 and aa307a7ff3), Copyright (C) Mugo Web, GPL v2
        $extraCommonSettings[] = array( 'name' => 'site.ini',
                                        'settings' => array( 'RoleSettings' => array( 'PolicyOmitListExclude' => array( 'user/register' ) ) ) );
        $extraCommonSettings[] = array( 'name' => 'ezjscore.ini',
                                        'settings' => array( 'ezjscServer_ezjscnode' => array( 'RequirePolicy' => 'enabled' ) ) );

        // Enable dynamic tree menu for the admin interface by default
        $enableDynamicTreeMenuAdded = false;
        foreach ( $extraAdminSettings as $key => $extraSetting )
        {
            if ( $extraSetting['name'] == 'contentstructuremenu.ini' )
            {
                if ( isset( $extraSetting['settings']['TreeMenu'] ) )
                {
                    $extraAdminSettings[$key]['settings']['TreeMenu']['Dynamic'] = 'enabled';
                }
                else
                {
                    $extraAdminSettings[$key]['settings'] = array( 'TreeMenu' => array( 'Dynamic' => 'enabled' ) );
                }
                $enableDynamicTreeMenuAdded = true;
                break;
            }
        }
        if ( !$enableDynamicTreeMenuAdded )
        {
            $extraAdminSettings[] = array( 'name' => 'contentstructuremenu.ini',
                                           'settings' => array( 'TreeMenu' => array( 'Dynamic' => 'enabled' ) ) );
        }

        // New installations show the Online Editor's custom tag controls (ezoe.ini [EditorSettings]
        // CustomTagControls); the shipped default stays disabled, so an upgraded site keeps its editor as it was
        $extraCommonSettings = self::withCustomTagControls( $extraCommonSettings );

        // The extensions of the installation, for the access extensions and tables of the default extensions below
        $installActiveExtensions = array();
        foreach ( $extraCommonSettings as $extraCommonSetting )
        {
            if ( is_array( $extraCommonSetting ) && $extraCommonSetting['name'] == 'site.ini'
                 && isset( $extraCommonSetting['settings']['ExtensionSettings']['ActiveExtensions'] ) )
                $installActiveExtensions = array_merge( $installActiveExtensions, (array)$extraCommonSetting['settings']['ExtensionSettings']['ActiveExtensions'] );
        }

        // Two-step sign-in, required for Administrator users and Editors: its login handler and
        // settings/override/sevenxauthentication2fa.ini.append.php where the site package wrote neither
        // (expInstallDefaultExtensions::withTwoFactorSettings(); the maintained packages write both themselves)
        if ( class_exists( 'expInstallDefaultExtensions' ) )
            $extraCommonSettings = expInstallDefaultExtensions::withTwoFactorSettings( $extraCommonSettings, eZExtension::baseDirectory() );

        $resultArray['common_settings'] = $extraCommonSettings;

        foreach ( $extraSettings as $extraSetting )
        {
            if ( $extraSetting === false )
                continue;

            $iniName = $extraSetting['name'];
            $settings = $extraSetting['settings'];
            $resetArray = false;
            if ( isset( $extraSetting['reset_arrays'] ) )
                $resetArray = $extraSetting['reset_arrays'];

            $tmpINI = eZINI::create( $iniName );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $tmpINI->setReadOnlySettingsCheck( false );

            $tmpINI->setVariables( $settings );
            if ( $iniName == 'site.ini' )
            {
                $siteINIStored = true;
                $tmpINI->setVariables( $wizardSiteINIChanges( $settings ) );
                $tmpINI->setVariable( 'DesignSettings', 'SiteDesign', $userDesignName );
                $tmpINI->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'base' ) );
            }
            else if ( $iniName == 'design.ini' )
            {
                if ( $siteCSS )
                    $tmpINI->setVariable( 'StylesheetSettings', 'SiteCSS', $siteCSS );
                if ( $classesCSS )
                    $tmpINI->setVariable( 'StylesheetSettings', 'ClassesCSS', $classesCSS );
                $designINIStored = true;
            }
            $tmpINI->save( false, '.append.php', false, true, "settings/siteaccess/$userSiteaccessName", $resetArray );

            if ( $siteType['existing_database'] != eZStepInstaller::DB_DATA_KEEP )
            {
                // setting up appropriate data in look&feel object
                $templateLookClass = eZContentClass::fetchByIdentifier( 'template_look', true );
                if ( $templateLookClass )
                {
                    $objectList = $templateLookClass->objectList();
                    if ( $objectList and count( $objectList ) > 0 )
                    {
                        $templateLookObject = current( $objectList );
                        $dataMap = $templateLookObject->fetchDataMap();
                        if ( isset( $dataMap[ 'title' ] ) )
                        {
                            $dataMap[ 'title' ]->setAttribute( 'data_text', $siteINIChanges['SiteSettings']['SiteName'] );
                            $dataMap[ 'title' ]->store();
                        }
                        if ( isset( $dataMap[ 'siteurl' ] ) )
                        {
                            $dataMap[ 'siteurl' ]->setAttribute( 'data_text', $siteINIChanges['SiteSettings']['SiteURL'] );
                            $dataMap[ 'siteurl' ]->store();
                        }
                        if ( isset( $dataMap[ 'email' ] ) )
                        {
                            $dataMap[ 'email' ]->setAttribute( 'data_text', $siteINIChanges['MailSettings']['AdminEmail'] );
                            $dataMap[ 'email' ]->store();
                        }
                        $objectName = $templateLookClass->contentObjectName( $templateLookObject );
                        $templateLookObject->setName( $objectName );
                        $templateLookObject->store();
                    }
                }
            }
        }

        foreach ( $extraAdminSettings as $extraSetting )
        {
            if ( $extraSetting === false )
                continue;

            $iniName = $extraSetting['name'];
            $settings = $extraSetting['settings'];
            $resetArray = false;
            if ( isset( $extraSetting['reset_arrays'] ) )
                $resetArray = $extraSetting['reset_arrays'];

            $tmpINI = eZINI::create( $iniName );

            $tmpINI->setVariables( $settings );
            if ( $iniName == 'site.ini' )
            {
                $siteINIAdminStored = true;
                $tmpINI->setVariables( $wizardSiteINIChanges( $settings ) );
                $tmpINI->setVariable( 'SiteAccessSettings', 'RequireUserLogin', 'true' );
                $tmpINI->setVariable( 'DesignSettings', 'SiteDesign', 'admin2' );
                $tmpINI->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'admin' ) );
                $tmpINI->setVariable( 'SiteSettings', 'LoginPage', 'custom' );
                $tmpINI->setVariable( 'SiteSettings', 'DefaultPage', 'content/dashboard' );
            }
            $tmpINI->save( false, '.append.php', false, true, "settings/siteaccess/$adminSiteaccessName", $resetArray );
        }

        if ( !$siteINIAdminStored )
        {
            $siteINI = eZINI::create( 'site.ini' );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $siteINI->setReadOnlySettingsCheck( false );

            $siteINI->setVariables( $siteINIChanges );
            $siteINI->setVariable( 'SiteAccessSettings', 'RequireUserLogin', 'true' );
            $siteINI->setVariable( 'DesignSettings', 'SiteDesign', 'admin2' );
            $tmpINI->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'admin' ) );
            $siteINI->setVariable( 'SiteSettings', 'LoginPage', 'custom' );
            $siteINI->setVariable( 'SiteSettings', 'DefaultPage', 'content/dashboard' );
            $siteINI->save( false, '.append.php', false, false, "settings/siteaccess/$adminSiteaccessName", true );
        }
        if ( !$siteINIStored )
        {
            $siteINI = eZINI::create( 'site.ini' );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $siteINI->setReadOnlySettingsCheck( false );

            $siteINI->setVariables( $siteINIChanges );
            $siteINI->setVariable( 'DesignSettings', 'SiteDesign', $userDesignName );
            $siteINI->setVariable( 'DesignSettings', 'AdditionalSiteDesignList', array( 'base' ) );
            $siteINI->save( false, '.append.php', false, true, "settings/siteaccess/$userSiteaccessName", true );
        }
        if ( !$designINIStored )
        {
            $designINI = eZINI::create( 'design.ini' );
            // Set ReadOnlySettingsCheck to false: towards
            // Ignore site.ini[eZINISettings].ReadonlySettingList[] settings when saving ini variables.
            $designINI->setReadOnlySettingsCheck( false );

            if ( $siteCSS )
                $designINI->setVariable( 'StylesheetSettings', 'SiteCSS', $siteCSS );
            if ( $classesCSS )
                $designINI->setVariable( 'StylesheetSettings', 'ClassesCSS', $classesCSS );
            $designINI->save( false, '.append.php', false, true, "settings/siteaccess/$userSiteaccessName" );
        }

        eZDir::mkdir( "design/" . $userDesignName );
        eZDir::mkdir( "design/" . $userDesignName . "/templates" );
        eZDir::mkdir( "design/" . $userDesignName . "/stylesheets" );
        eZDir::mkdir( "design/" . $userDesignName . "/images" );
        eZDir::mkdir( "design/" . $userDesignName . "/override" );
        eZDir::mkdir( "design/" . $userDesignName . "/override/templates" );

        if ( $siteType['existing_database'] == eZStepInstaller::DB_DATA_KEEP )
        {
            return true;
        }

        // Try and remove user/login without limitation from the anonymous user
        $anonRole = eZRole::fetchByName( 'Anonymous' );
        if ( is_object( $anonRole ) )
        {
            $anonPolicies = $anonRole->policyList();
            foreach ( $anonPolicies as $anonPolicy )
            {
                if ( $anonPolicy->attribute( 'module_name' ) == 'user' and
                     $anonPolicy->attribute( 'function_name' ) == 'login' )
                {
                    $anonPolicy->removeThis();
                    break;
                }
            }
        }

        // Setup all roles according to site chosen and addons

        if ( function_exists( 'eZSiteRoles' ) )
        {
            $extraRoles = eZSiteRoles( $parameters );

            foreach ( $extraRoles as $extraRole )
            {
                if ( !$extraRole )
                    continue;
                $extraRoleName = $extraRole['name'];
                $role = eZRole::fetchByName( $extraRoleName );
                if ( !is_object( $role ) )
                {
                    $role = eZRole::create( $extraRoleName );
                    $role->store();
                }
                $roleID = $role->attribute( 'id' );
                if ( isset( $extraRole['policies'] ) )
                {
                    $extraPolicies = $extraRole['policies'];
                    foreach ( $extraPolicies as $extraPolicy )
                    {
                        if ( isset( $extraPolicy['limitation'] ) )
                        {
                            $role->appendPolicy( $extraPolicy['module'], $extraPolicy['function'], $extraPolicy['limitation'] );
                        }
                        else
                        {
                            $role->appendPolicy( $extraPolicy['module'], $extraPolicy['function'] );
                        }
                    }
                }

                if ( isset( $extraRole['assignments'] ) )
                {
                    $roleAssignments = $extraRole['assignments'];
                    foreach ( $roleAssignments as $roleAssignment )
                    {
                        $assignmentIdentifier = false;
                        $assignmentValue = false;
                        if ( isset( $roleAssignment['limitation'] ) )
                        {
                            $assignmentIdentifier = $roleAssignment['limitation']['identifier'];
                            $assignmentValue = $roleAssignment['limitation']['value'];
                        }
                        $role->assignToUser( $roleAssignment['user_id'], $assignmentIdentifier, $assignmentValue );
                    }
                }
            }
        }

        // A new installation takes user/register out of PolicyOmitList[] (PolicyOmitListExclude[], written above), so
        // visitors can register only with the policy user/register. The base data has it from 6.0.15 on; no site
        // package grants it itself, so it is checked here after the package's roles, whatever base data was loaded.
        // graphql/query as well: the session end point a site drawn by a GraphQL client asks for the sign-in form
        // (doc/eng-us/bc/6.0/anonymous-public-policies.md).
        if ( class_exists( 'expAnonymousPublicPolicies' ) )
        {
            eZDebug::writeNotice( expAnonymousPublicPolicies::ensure(), __METHOD__ );
        }

        // The site packages give the role Member ezjscore/call with no limitation, which passes the Functions[] check
        // of every ezjscore server function group (those meant for editors and administrators too) for every member,
        // and with open registration for every visitor who registers. Limited here to the front end's functions,
        // after the package's roles, whatever the package gave (doc/eng-us/bc/6.0/member-ezjscore-call.md).
        if ( class_exists( 'expMemberEzjscoreCall' ) )
        {
            eZDebug::writeNotice( expMemberEzjscoreCall::ensure(), __METHOD__ );
        }

        // The site packages replace the Editor role's content/* with single functions and leave out hiding, the trash,
        // the list of what uses an object and the multi-upload; plain_site gives the Editors group no role for the
        // own account and keeps the base data's content/*, which is replaced by the same single functions first.
        // Checked here after the package's roles, for every package and base data
        // (doc/eng-us/bc/6.0/editor-role-policies.md).
        if ( class_exists( 'expEditorPolicies' ) )
        {
            // an extension's policy only for an extension the new installation activates (ezie is installed everywhere,
            // activated only by the site packages that keep it)
            eZDebug::writeNotice( expEditorPolicies::ensure( eZExtension::baseDirectory(), $installActiveExtensions ), __METHOD__ );
        }

        // Member management (membermanagement.ini): by default the Editors group manages the accounts below Members
        // through the role "Member management", never those of Administrator users or Editors
        // (doc/eng-us/bc/6.0/member-management.md)
        if ( class_exists( 'expMemberManagement' ) )
        {
            eZDebug::writeNotice( expMemberManagement::ensure(), __METHOD__ );
        }
        // Approval of new editor accounts: an editor who creates an account in Editors waits for the Administrator
        // users (doc/eng-us/bc/6.0/user-account-approval.md). site.ini [UserSettings] AccountApprovalMode chooses how:
        // group (the default, the event "Approve user accounts"), section (opt-in: the section Staff and the plain
        // approval event, expUserApprovalSection) or none. Never both: an account would be asked for twice.
        $approvalMode = class_exists( 'expUserApprovalSection' ) ? expUserApprovalSection::mode() : 'group';
        if ( $approvalMode === 'section' )
        {
            eZDebug::writeNotice( expUserApprovalSection::ensure(), __METHOD__ );
        }
        else if ( $approvalMode === 'group' && class_exists( 'expUserApproval' ) )
        {
            eZDebug::writeNotice( expUserApproval::ensure(), __METHOD__ );
        }

        // Setup user preferences based on the site chosen and addons
        if ( function_exists( 'eZSitePreferences' ) )
        {
            $prefs = eZSitePreferences( $parameters );
            foreach ( $prefs as $prefEntry )
            {
                if ( !$prefEntry )
                    continue;
                $prefUserID = $prefEntry['user_id'];
                foreach ( $prefEntry['preferences'] as $pref )
                {
                    $prefName = $pref['name'];
                    $prefValue = $pref['value'];
                    if ( !eZPreferences::setValue( $prefName, $prefValue, $prefUserID ) )
                    {
                        $resultArray['errors'][] = array( 'code' => 'EZSW-070',
                                                          'text' => "Could not create ezpreference '$prefValue' for $prefUserID" );
                        return false;
                    }
                }
            }
        }

        $publishAdmin = false;
        $userAccount = eZUser::fetch( 14 );
        if ( !is_object( $userAccount ) )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-020',
                                              'text' => "Could not fetch administrator user object" );
            return false;
        }

        $userObject = $userAccount->attribute( 'contentobject' );
        if ( !is_object( $userObject ) )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-021',
                                              'text' => "Could not fetch administrator content object" );
            return false;
        }

        $newUserObject = $userObject->createNewVersion( false, false );
        if ( !is_object( $newUserObject ) )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-022',
                'text' => "Could not create new version of administrator content object" );
            return false;
        }
        $dataMap = $newUserObject->attribute( 'data_map' );
        $error = false;

        // The password is set even when no email was given: skipping the
        // account then left the site data's own administrator password -
        // the one printed in every guide - in place.
        if ( !trim( (string)$admin['email'] ) && is_string( $admin['password'] ) && $admin['password'] !== '' )
            $admin['email'] = $userAccount->attribute( 'email' );

        if ( trim( (string)$admin['email'] ) )
        {
            if ( !isset( $dataMap['user_account'] ) )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-023',
                    'text' => "Administrator content object does not have a 'user_account' attribute" );
                return false;
            }

            // demo mode (EXP_DEMO_MODE=1): the published demo password may be shorter than MinPasswordLength
            $setAdminPassword = function () use ( $userAccount, $admin ) {
                $userAccount->setInformation( 14, 'admin', $admin['email'], $admin['password'], $admin['password'] );
            };
            if ( class_exists( 'expDemoMode' ) )
                expDemoMode::settingInstallationAdministratorPassword( $setAdminPassword );
            else
                $setAdminPassword();
            $dataMap['user_account']->setContent( $userAccount );
            $dataMap['user_account']->store();
            $publishAdmin = true;
            $userAccount->store();
        }

        if ( trim( $admin['first_name'] ) or trim( $admin['last_name'] ) )
        {
            if ( !isset( $dataMap['first_name'] ) )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-023',
                                                  'text' => "Administrator content object does not have a 'first_name' field" );
                $error = true;
            }
            if ( !isset( $dataMap['last_name'] ) )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-024',
                                                  'text' => "Administrator content object does not have a 'last_name' field" );
                $error = true;
            }

            if ( $error )
                return false;

            $dataMap['first_name']->setAttribute( 'data_text', $admin['first_name'] );
            $dataMap['first_name']->store();
            $dataMap['last_name']->setAttribute( 'data_text', $admin['last_name'] );
            $dataMap['last_name']->store();
            $newUserObject->store();
            $publishAdmin = true;
        }

        if ( $publishAdmin )
        {
            $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $newUserObject->attribute( 'contentobject_id' ),
                                                                                         'version' => $newUserObject->attribute( 'version' ) ) );
            if ( $operationResult['status'] != eZModuleOperationInfo::STATUS_CONTINUE )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-025',
                                                  'text' => "Failed to properly publish the administrator object" );
                return false;
            }
        }

        // MongoDB: after admin user publish, ensure always-available bit (bit 0)
        // is set on all canonical URL alias entries so that breadcrumb resolution
        // works regardless of siteaccess language priority.
        if ( $db->databaseName() === 'mongo' )
        {
            $db->mongoUpdateMany( 'ezurlalias_ml',
                [ 'is_original' => 1, 'is_alias' => 0 ],
                [ '$bit' => [ 'lang_mask' => [ 'or' => 1 ] ] ]
            );
        }

        // Call user function for additional setup tasks.
        //
        // It works on the bundled content, which is in the clean data's
        // language, so that is the default language while it runs: in the
        // primary language every dataMap() of an eng-US object came back
        // empty, and the post-install aborted on the first attribute it set.
        if ( function_exists( 'eZSitePostInstall' ) )
        {
            $GLOBALS['eZContentObjectDefaultLanguage'] = $cleanDataLanguageCode;
            eZSiteInstaller::resetAbortedStep();
            eZSitePostInstall( $parameters );
            $GLOBALS['eZContentObjectDefaultLanguage'] = $primaryLanguageLocaleCode;

            // A post-install that stopped half way left a site without the
            // rest of its steps - roles, sections, settings, aliases - and
            // must not end in an installation reported as installed
            $abortedStep = eZSiteInstaller::abortedStep();
            if ( $abortedStep )
            {
                $resultArray['errors'][] = array( 'code' => 'EZSW-080',
                                                  'text' => sprintf( "The post-install of site package '%s' stopped at step %d of %d (%s): the steps after it did not run",
                                                                     $sitePackageName, $abortedStep['number'], $abortedStep['count'], $abortedStep['function'] ) );
                return false;
            }
        }


        // The default extensions where the site package did not set them up (expInstallDefaultExtensions): sqliimport,
        // with expui and expqueue when they are not global, in the admin siteaccess and its Imports tab; then their
        // tables, the user class's two-step sign-in field and the user2fa policies of the roles that sign in. After
        // the post-install, so a package's own settings and roles come first; the editor below is made from these files.
        if ( class_exists( 'expInstallDefaultExtensions' ) )
        {
            $adminDefaults = expInstallDefaultExtensions::activateInAdminSiteAccess( "settings/siteaccess/$adminSiteaccessName",
                                                                                   $installActiveExtensions, eZExtension::baseDirectory() );
            eZLog::write( "eZStepCreateSites: default extensions in $adminSiteaccessName: $adminDefaults", 'setup.log' );
            $adminSite = new eZINI( 'site.ini.append.php', "settings/siteaccess/$adminSiteaccessName", null, null, null, true, true );
            $adminAccess = $adminSite->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' )
                         ? (array)$adminSite->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) : array();
            foreach ( expInstallDefaultExtensions::ensureDatabase( array_merge( $installActiveExtensions, $adminAccess ),
                                                                   $primaryLanguageLocaleCode, eZExtension::baseDirectory() ) as $line )
                eZLog::write( "eZStepCreateSites: $line", 'setup.log' );
            // Every other active extension with a share/db_schema.dba gets the tables it lacks (none dropped or
            // changed): the legacy site packages (ezwebin_site, ezflow_site, ezdemo_site) switch on extensions such
            // as eztags and xrowextract without creating their tables.
            foreach ( array_unique( array_merge( $installActiveExtensions, $adminAccess, eZExtension::activeExtensions() ) ) as $extension )
            {
                if ( !is_string( $extension ) || $extension === '' || !file_exists( eZExtension::baseDirectory() . "/$extension/share/db_schema.dba" ) )
                    continue;
                $line = expInstallDefaultExtensions::ensureExtensionTables( $extension, eZExtension::baseDirectory() );
                if ( substr( $line, -15 ) !== 'tables present' )
                    eZLog::write( "eZStepCreateSites: $line", 'setup.log' );
            }
        }

        // exp_adminui in the admin siteaccess when the installation has it (activateAdminUIAccessExtension()): AdminUI
        // is then a choice of the UI switch's design menu. After the post-install, so a site package's settings
        // cannot drop it; the editor and adminui siteaccesses below are made from these files.
        if ( self::activateAdminUIAccessExtension( "settings/siteaccess/$adminSiteaccessName", eZExtension::baseDirectory() ) === false )
            eZLog::write( "eZStepCreateSites: " . self::ADMINUI_EXTENSION . " could not be added to settings/siteaccess/$adminSiteaccessName", 'setup.log' );
        if ( !$this->createEditorSiteAccess( $adminSiteaccessName, $editorSiteaccessName ) )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-081',
                                              'text' => "The editor siteaccess could not be made from settings/siteaccess/$adminSiteaccessName" );
        }

        // the Admin UI siteaccess, unless the site package's post-install has made it already (or there is no
        // exp_adminui, which is logged)
        if ( self::createAdminUISiteAccess( $adminSiteaccessName ) === false )
        {
            $resultArray['errors'][] = array( 'code' => 'EZSW-082',
                                              'text' => "The adminui siteaccess could not be made from settings/siteaccess/$adminSiteaccessName" );
        }

        // get all siteaccesses. do it via 'RelatedSiteAccessesList' settings.
        $adminSiteINI = eZINI::instance( 'site.ini' . '.append.php', "settings/siteaccess/$adminSiteaccessName" );
        $relatedSiteAccessList = $adminSiteINI->variable( 'SiteAccessSettings', 'RelatedSiteAccessList' );

        // Adding override for 'tiny_image' view for 'multi-option2' datatype
        foreach ( $relatedSiteAccessList as $siteAccess )
        {
            $tmpOverrideINI = new eZINI( 'override.ini' . '.append.php', "settings/siteaccess/$siteAccess", null, null, null, true, true );

            $tmpOverrideINI->setVariable( 'tiny_image', 'Source'    , 'content/view/tiny.tpl' );
            $tmpOverrideINI->setVariable( 'tiny_image', 'MatchFile' , 'tiny_image.tpl' );
            $tmpOverrideINI->setVariable( 'tiny_image', 'Subdir'    , 'templates');
            $tmpOverrideINI->setVariable( 'tiny_image', 'Match'     , array( 'class_identifier' => 'image' ) );

            $tmpOverrideINI->save();
        }


        $accessMap = $parameters['access_map'];

        // Call user function for some text which will be displayed at 'Finish' screen
        if ( function_exists( 'eZSiteFinalText' ) )
        {
            $text = eZSiteFinalText( $parameters );
            if ( !isset( $this->PersistenceList['final_text'] ) )
                $this->PersistenceList['final_text'] = array();

            $this->PersistenceList['final_text'][] = $text;
        }

        // ensure that evaluated policy wildcards in the user info cache
        // will be up to date with the currently activated modules
        eZCache::clearByID( 'user_info_cache' );

        return true;
    }

    /*!
     Whether the web server sends an address without index.php to the front
     controller. A command line install (the kickstarter, under Velocity or
     behind the shipped .htaccess) and a wizard reached without index.php in
     its address both say yes; otherwise the site's login page is asked for
     without index.php, and only an answer other than not found says yes.
    */
    private function serverRewritesUrls()
    {
        if ( PHP_SAPI === 'cli' )
            return true;

        $requestUri = isset( $_SERVER['REQUEST_URI'] ) ? (string)$_SERVER['REQUEST_URI'] : '';
        if ( $requestUri !== '' && strpos( $requestUri, 'index.php' ) === false )
            return true;

        $hostname = eZSys::hostname();
        if ( !$hostname )
            return false;

        return (bool)eZHTTPTool::getDataByURL( eZSys::serverProtocol() . '://' . $hostname . eZSys::wwwDir() . '/user/login', true );
    }

}

?>
