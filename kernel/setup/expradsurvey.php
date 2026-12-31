<?php
/**
 * A live survey of what this installation can be extended at.
 *
 * The catalogue beside this is hand written: forty odd points, each explained,
 * each with a tool where there is one. It is the map somebody reads.
 *
 * This is the territory. It walks every ini file the installation has - the
 * kernel's, and every extension's - and reports every setting that names a
 * class, every directory a handler is looked for in, and every interface the
 * kernel declares for somebody else to implement. Nothing here is written
 * down in advance, so nothing here can go stale, and an extension installed
 * this morning appears in it this afternoon.
 *
 * It is deliberately generous about what counts: a setting naming a class that
 * does not exist is reported too, because a broken handler registration is
 * worth seeing. Whoever reads it can tell the difference.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */


if ( !class_exists( 'expRADSurvey', false ) ) {
class expRADSurvey
{
    /**
     * Variable names that mean "this names a class you could replace".
     *
     * Matched on the whole name with the array index taken off, case
     * insensitively. Deliberately a list rather than a pattern: a pattern wide
     * enough to catch all of these catches half the ini files as well.
     */
    const HANDLER_PATTERN = '/(handler|handlerclass|handleralias|implementation|implementationalias'
                          . '|engine|backend|transport|transportalias|provider|providerclass'
                          . '|renderer|rendererclass|listener|formatter|filterclass|filterclasses'
                          . '|routesettingimpl|authenticationstyle|switcherclass|queuereader'
                          . '|schemahandlerclasses|metadataextractor|outputformatter|purgeclass'
                          . '|extractor|factory|storageclass|cacheclass|controllerclass)$/i';

    /**
     * A value that could be a class name.
     *
     * Deliberately not restricted to names beginning eZ: a third party handler
     * is called whatever its author called it, and those are exactly the ones
     * worth seeing. What this cannot do is tell a class name from an alias -
     * several of these settings take one, some take either - so the page says
     * what the value is and whether a class of that name is declared, and does
     * not claim the two are the same thing.
     */
    const CLASS_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]{2,}$/';

    /**
     * Values that are plainly not a class or an alias for one.
     *
     * A handful of settings matched by the name pattern take a switch rather
     * than a name, and reporting "Handler=enabled" as a possible class is just
     * noise on the page.
     */
    const NOT_A_NAME = '/^(enabled|disabled|true|false|yes|no|on|off|none|default|auto|[0-9]+)$/i';

    /**
     * Everything, cached for the life of the request.
     *
     * @var array|null
     */
    protected static $Survey = null;

    /**
     * The request the cached survey, autoload maps and events belong to (see forRequest()).
     *
     * @var string|null
     */
    protected static $Request = null;

    /**
     * Forgets what this class keeps when a new request has started.
     *
     * The survey, the autoload maps behind fileOf() and the events are kept for the rest of the request, because
     * the page reads them several times. A long-running worker (Velocity, ForkPerRequest disabled) serves many
     * requests with the same statics, and without this it showed the numbers of the first request it served
     * until it was restarted, however many settings, classes or views were added in between. Keyed by the
     * request's start time, as eZStaticCache and eZExtension key theirs: Apache and the command line start a
     * process per request and never see a second key, so they pay nothing.
     *
     * @return void
     */
    public static function forRequest()
    {
        $request = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string) $_SERVER['REQUEST_TIME_FLOAT'] : '';
        if ( self::$Request === $request )
            return;
        self::$Request = $request;
        self::reset();
    }

    /**
     * Forgets the survey, the autoload maps and the events, so the next call reads everything again.
     *
     * @return void
     */
    public static function reset()
    {
        self::$Survey  = null;
        self::$Classes = null;
        self::$Events  = null;
        self::$Memo    = null;
        self::$MemoUsed = array();
        self::$MemoDirty = false;
        self::$Lists = array();
        self::$ActiveExtensions = null;
    }

    /**
     * What was learned from single files, as kept on disk: kind => path => array( mtime, size, value ).
     *
     * @var array|null
     */
    protected static $Memo = null;

    /**
     * The entries used during this request, which are the ones written back.
     *
     * @var array
     */
    protected static $MemoUsed = array();

    /**
     * Whether an entry was computed during this request.
     *
     * @var bool
     */
    protected static $MemoDirty = false;

    /**
     * Where the per-file results are kept.
     *
     * @return string
     */
    protected static function memoFile()
    {
        $dir = class_exists( 'eZSys', false ) ? eZSys::cacheDirectory() : 'var/cache';

        return $dir . '/rad_survey_files.cache';
    }

    /**
     * What $compute makes of one file, kept on disk for as long as the file has the modification time and size
     * it had. It is for functions of one file's contents and nothing else: parsing an ini file, reading the
     * declaration a class file starts with. Every use checks the file with stat(), so a file edited since is
     * computed again at once; nothing is trusted across requests without that check, and a result for a file
     * changed in the last two seconds is not kept (a second edit in the same second would carry the same time).
     *
     * @param string $kind what is being asked of the file (one per function)
     * @param string $path
     * @param callable $compute called with the path
     * @return mixed
     */
    protected static function fileMemo( $kind, $path, $compute )
    {
        if ( self::$Memo === null )
        {
            $raw  = @file_get_contents( self::memoFile() );
            $data = $raw === false ? false : @unserialize( $raw, array( 'allowed_classes' => false ) );
            self::$Memo = is_array( $data ) ? $data : array();
        }

        $stat = @stat( $path );
        if ( $stat === false )
            return call_user_func( $compute, $path );

        if ( isset( self::$Memo[$kind][$path] ) && self::$Memo[$kind][$path][0] === $stat['mtime'] && self::$Memo[$kind][$path][1] === $stat['size'] )
            $entry = self::$Memo[$kind][$path];
        else
        {
            $entry = array( $stat['mtime'], $stat['size'], call_user_func( $compute, $path ) );
            if ( $stat['mtime'] < time() - 2 )
            {
                self::$Memo[$kind][$path] = $entry;
                self::$MemoDirty = true;
            }
            else
                unset( self::$Memo[$kind][$path] );
        }

        self::$MemoUsed[$kind][$path] = true;

        return $entry[2];
    }

    /**
     * Writes the per-file results back when this request computed any (or no longer uses some): only the entries
     * used this request are kept, so the file does not grow with files that are gone. Written to a temporary
     * file and renamed, owned like its directory (see storeSourceSweep()).
     *
     * @return void
     */
    protected static function flushMemo()
    {
        if ( self::$Memo === null )
            return;

        $keep  = array();
        $count = 0;
        foreach ( self::$MemoUsed as $kind => $paths )
            foreach ( $paths as $path => $true )
                if ( isset( self::$Memo[$kind][$path] ) )
                {
                    $keep[$kind][$path] = self::$Memo[$kind][$path];
                    $count++;
                }

        $before = 0;
        foreach ( self::$Memo as $paths )
            $before += count( $paths );

        if ( !self::$MemoDirty && $before === $count )
            return;

        self::$MemoDirty = false;
        self::writeCacheFile( self::memoFile(), serialize( $keep ) );
    }

    /**
     * Writes a cache file the way caches are written: a temporary file beside it, renamed into place, given the
     * owner and group of its directory (Velocity runs as root and the web server as its own user, and each
     * replaces what the other wrote) and writable by both.
     *
     * @param string $target
     * @param string $data
     * @return void
     */
    protected static function writeCacheFile( $target, $data )
    {
        $dir = dirname( $target );
        if ( !is_dir( $dir ) || !is_writable( $dir ) )
            return;

        $temp = $target . '.' . getmypid() . '.tmp';
        if ( @file_put_contents( $temp, $data ) === false )
            return;

        @chmod( $temp, eZFile::fileMode( 0664 ) );
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 && ( $uid = @fileowner( $dir ) ) !== false )
        {
            @chown( $temp, $uid );
            if ( ( $gid = @filegroup( $dir ) ) !== false )
                @chgrp( $temp, $gid );
        }

        if ( !@rename( $temp, $target ) )
            @unlink( $temp );
    }

    /**
     * The whole survey.
     *
     * @return array with keys settings, repositories, contracts, files, counts
     */
    public static function survey()
    {
        self::forRequest();
        if ( self::$Survey !== null )
            return self::$Survey;

        $files = self::iniFiles();

        $settings     = array();
        $repositories = array();

        foreach ( $files as $file )
        {
            // rad.ini declares registries for this survey; what it names (Implements=, in:<class>::...) is read by
            // registries() and is not a setting of the installation
            if ( $file['ini'] === 'rad.ini' )
                continue;

            $parsed = self::fileMemo( 'ini', $file['path'], array( __CLASS__, 'parseIni' ) );

            foreach ( $parsed as $section => $variables )
                foreach ( $variables as $variable => $values )
                {
                    $bare = preg_replace( '/\[.*$/', '', $variable );

                    // Everything that names a place to look, or an extension to
                    // look in. The last four arrived with 6.0 and were missing
                    // here until the catalogue was written up: a survey that
                    // does not know about a root is a survey of the wrong tree.
                    if ( preg_match( '/^(RepositoryDirectories|ExtensionDirectories|ExtensionRepositories'
                                   . '|ExtensionAutoloadPath|ExtensionDirectory|AdditionalExtensionDirectories'
                                   . '|ActiveExtensions|ActiveAccessExtensions|DesignExtensions'
                                   . '|IconExtensions|TranslationExtensions|ModuleList|AdditionalThemeList'
                                   . '|DesignLocationCache|AutoloadPathList)$/i', $bare ) )
                    {
                        $repositories[] = array(
                            'ini'      => $file['ini'],
                            'origin'   => $file['origin'],
                            'section'  => $section,
                            'variable' => $bare,
                            'values'   => $values );

                        continue;
                    }

                    $named = preg_match( self::HANDLER_PATTERN, $bare ) === 1;

                    foreach ( $values as $index => $value )
                    {
                        if ( !is_string( $value ) || $value === '' )
                            continue;

                        if ( preg_match( self::NOT_A_NAME, $value ) )
                            continue;

                        $looksLikeClass = preg_match( self::CLASS_PATTERN, $value ) === 1;
                        $source         = $looksLikeClass ? self::fileOf( $value ) : '';

                        // Several of these settings take an alias rather than a
                        // class, and the two cannot be told apart by looking at
                        // the setting. They can be told apart by looking at the
                        // value: every class in this system has a capital in it
                        // somewhere and every alias is one lower case word. So a
                        // lower case value that names no class is an alias doing
                        // its job, and only a class shaped one is worth a second
                        // look. Saying otherwise would report a dozen perfectly
                        // healthy settings as broken.
                        $shape = $source !== ''       ? 'class'
                               : ( $looksLikeClass && preg_match( '/[A-Z]/', $value ) ? 'unknown' : 'alias' );

                        // Two ways in. Either the variable is named like one
                        // that takes a handler, or the value is a class this
                        // installation really has - which is the stronger
                        // signal of the two and catches every setting whose
                        // author named it something nobody would guess.
                        if ( !$named && $source === '' )
                            continue;

                        // A class of PHP itself (mysqli, Redis) is nothing a
                        // setting plugs in, and which of them there are says
                        // what the server's PHP was built with: counted, the
                        // total would differ between two servers running the
                        // same code.
                        if ( !$named && self::isPhpClass( $value ) )
                            continue;

                        $settings[] = array(
                            'ini'      => $file['ini'],
                            'origin'   => $file['origin'],
                            'section'  => $section,
                            'variable' => $variable,
                            'bare'     => $bare,
                            'value'    => $value,
                            'is_class' => $looksLikeClass,
                            'shape'    => $shape,
                            'exists'   => $source !== '',
                            'source'   => $source,
                            'by_name'  => $named );
                    }
                }
        }

        // Two settings can name the same class in the same place from two files,
        // because an extension appended to what the kernel said. The later one
        // is what is in force, and the earlier is noise.
        $settings = self::lastWins( $settings );

        usort( $settings, array( __CLASS__, 'compareSettings' ) );
        usort( $repositories, array( __CLASS__, 'compareRepositories' ) );

        // contracts() fills self::$Events as it walks, so it runs first.
        $contracts = self::contracts();
        $modules   = self::modules();
        $callables = self::templateCallables();
        $overrides = self::overrides();
        $replaced  = self::kernelOverrides();
        $runnables = self::runnables();
        $iniCommand = self::iniCommand();
        $registries = self::registries( $files, $settings );
        $contentJobs = self::contentJobTypes( $registries );

        // The runnables' own events: their names are built at run time
        // (Runnable::eventName()), so the source sweep cannot see them.
        foreach ( self::runnableEvents() as $event => $entry )
            if ( !isset( self::$Events[$event] ) )
                self::$Events[$event] = $entry;
        ksort( self::$Events );

        $events    = (array) self::$Events;

        $views    = 0;
        $policies = 0;
        $limitations = 0;
        $limitationsBroken = 0;
        foreach ( $modules as $module )
        {
            $views    += count( $module['views'] );
            $policies += count( $module['functions'] );
            $limitations += count( $module['limitations'] );
            $limitationsBroken += count( array_filter( $module['limitations'], function ( $l ) { return !$l['ok']; } ) );
        }

        self::$Survey = array(
            'settings'     => $settings,
            'repositories' => $repositories,
            'contracts'    => $contracts,
            'modules'      => $modules,
            'callables'    => $callables,
            'events'       => $events,
            'overrides'    => $overrides,
            'replaced'     => $replaced,
            'runnables'    => $runnables,
            'ini_command'  => $iniCommand,
            'registries'   => $registries,
            'content_jobs' => $contentJobs,
            'files'        => $files,
            'counts'       => array(
                'ini'          => count( $files ),
                'settings'     => count( $settings ),
                'live'         => count( array_filter( $settings, array( __CLASS__, 'isLive' ) ) ),
                'broken'       => count( array_filter( $settings, array( __CLASS__, 'isBroken' ) ) ),
                'aliases'      => count( array_filter( $settings, array( __CLASS__, 'isAlias' ) ) ),
                'repositories' => count( $repositories ),
                'contracts'    => count( $contracts ),
                'implemented'  => count( array_filter( $contracts, array( __CLASS__, 'isImplemented' ) ) ),
                'modules'      => count( $modules ),
                'views'        => $views,
                'policies'     => $policies,
                'limitations'  => $limitations,
                'limitations_broken' => $limitationsBroken,
                'callables'    => count( $callables ),
                'operators'    => count( array_filter( $callables, function ( $c ) { return $c['kind'] === 'operator'; } ) ),
                'functions'    => count( array_filter( $callables, function ( $c ) { return $c['kind'] === 'function'; } ) ),
                'events'       => count( $events ),
                'overrides'    => count( $overrides ),
                'replaced'     => count( $replaced ),
                'runnables'    => count( $runnables['list'] ),
                'runnable_commands'  => count( self::runnablesOf( $runnables['list'], 'kind', 'command' ) ),
                'runnable_cronjobs'  => count( self::runnablesOf( $runnables['list'], 'kind', 'cronjob' ) ),
                'runnable_views'     => count( self::runnablesOf( $runnables['list'], 'kind', 'view' ) ),
                'runnable_kernel'    => count( self::runnablesOf( $runnables['list'], 'owner', 'kernel' ) ),
                'runnable_extension' => count( self::runnablesOf( $runnables['list'], 'owner', 'extension' ) ),
                'reimplemented'      => count( array_filter( $runnables['list'], function ( $r ) { return $r['implementation'] !== ''; } ) ),
                'runnable_broken'    => count( $runnables['broken'] ),
                // already points of 'settings' (ini.ini [IniCommandSettings] names a class each), so not added
                // to the total again: counted here to say what they are
                'ini_actions'            => count( $iniCommand['actions'] ),
                'ini_actions_registered' => count( array_filter( $iniCommand['actions'], function ( $a ) { return !$a['builtin']; } ) ),
                'ini_scope_providers'    => count( $iniCommand['providers'] ),
                'ini_command_broken'     => count( $iniCommand['broken'] ),
                'inicommand'             => count( $iniCommand['actions'] ) + count( $iniCommand['providers'] ),
                'content_job_types'            => count( $contentJobs['types'] ),
                'content_job_types_registered' => count( array_filter( $contentJobs['types'], function ( $t ) { return !$t['builtin']; } ) ),
                'content_job_types_broken'     => count( $contentJobs['broken'] ) ) );

        // The registries, entry by entry. Most entries name a class and are points of 'settings' already; the
        // others (a template column, a Handler=<class>::<method> column) are added to the total here, once.
        // A registry declared with InTotal=disabled refers to points counted elsewhere: listed, checked, not added.
        $entries  = 0;
        $added    = 0;
        $broken   = 0;
        $waiting  = 0;
        $declared = 0;
        $declaredEntries = 0;
        $declaredBy = array();
        foreach ( $registries as $key => $registry )
        {
            $notCounted = count( array_filter( $registry['entries'], function ( $e ) { return !$e['counted']; } ) );
            $inTotal    = !isset( $registry['in_total'] ) || $registry['in_total'];
            self::$Survey['counts']['registry_' . $key]            = count( $registry['entries'] );
            self::$Survey['counts']['registry_' . $key . '_added'] = $inTotal ? $notCounted : 0;
            self::$Survey['counts']['registry_' . $key . '_settings'] = count( $registry['entries'] ) - $notCounted;
            self::$Survey['counts']['registry_' . $key . '_broken'] = count( $registry['broken'] );
            $entries += count( $registry['entries'] );
            $added   += $inTotal ? $notCounted : 0;
            $broken  += count( $registry['broken'] );
            self::$Survey['counts']['registry_' . $key . '_waiting'] = count( $registry['waiting'] );
            $waiting += count( $registry['waiting'] );
            if ( !empty( $registry['declared'] ) )
            {
                $declared++;
                $declaredEntries += count( $registry['entries'] );
                $declaredBy[$registry['origin']] = true;
            }
        }
        self::$Survey['counts']['registries']        = $entries;
        self::$Survey['counts']['registries_added']  = $added;
        self::$Survey['counts']['registries_broken'] = $broken;
        self::$Survey['counts']['registries_waiting'] = $waiting;
        self::$Survey['counts']['registries_declared']         = $declared;
        self::$Survey['counts']['registries_declared_entries'] = $declaredEntries;
        self::$Survey['counts']['registries_declared_by']      = count( $declaredBy );

        // The debug bar's own figures: what it shows (registered, discovered), its presets, the extensions that
        // register settings. They say what is inside the two registries above and are not added again.
        $debugBar = self::debugBar();
        self::$Survey['debug_bar'] = $debugBar;
        self::$Survey['counts']['debugbar_settings']             = $debugBar['settings'];
        self::$Survey['counts']['debugbar_registered']           = $debugBar['registered'];
        self::$Survey['counts']['debugbar_extension_registered'] = $debugBar['extension_registered'];
        self::$Survey['counts']['debugbar_discovered']           = $debugBar['discovered_blocks'] + $debugBar['discovered_extensions'];
        self::$Survey['counts']['debugbar_presets']              = $debugBar['presets'];
        self::$Survey['counts']['debugbar_problems']             = count( $debugBar['problems'] );

        $total = 0;
        foreach ( array_keys( self::totalGroups() ) as $group )
            $total += self::$Survey['counts'][$group];
        self::$Survey['counts']['total'] = $total;

        self::flushMemo();

        return self::$Survey;
    }

    /**
     * The groups the total is the sum of, each counting a point once, with what the page calls them and the
     * section of setup/radsurvey that lists them. The other counts (policies, modules, the exp:ini actions, the
     * content job types, the registries as a whole) say what is inside one of these and are not added again.
     *
     * @return array count key => array( label, section )
     */
    public static function totalGroups()
    {
        return array(
            'settings'         => array( 'label' => 'settings that name a class',                    'section' => 'settings' ),
            'repositories'     => array( 'label' => 'places the kernel looks',                       'section' => 'repositories' ),
            'contracts'        => array( 'label' => 'interfaces and abstract classes',               'section' => 'contracts' ),
            'views'            => array( 'label' => 'module views',                                  'section' => 'modules' ),
            'limitations'      => array( 'label' => 'policy limitations',                            'section' => 'modules' ),
            'callables'        => array( 'label' => 'template operators and functions',              'section' => 'callables' ),
            'events'           => array( 'label' => 'events',                                        'section' => 'events' ),
            'overrides'        => array( 'label' => 'template overrides',                            'section' => 'overrides' ),
            'replaced'         => array( 'label' => 'kernel classes replaced',                       'section' => 'replaced' ),
            'runnables'        => array( 'label' => 'commands, cronjob parts and views as classes',  'section' => 'runnables' ),
            'registries_added' => array( 'label' => 'registry entries that name no class',           'section' => 'registries' ) );
    }

    /**
     * The groups of the total with their counts, for the page: the total's groups, then the registries, each
     * saying how many of its entries are already counted as settings.
     *
     * @param array|null $survey survey(), when the caller has it
     * @return array of array( key, label, count, section, in_total, counted )
     */
    public static function groupCounts( $survey = null )
    {
        $survey = $survey === null ? self::survey() : $survey;
        $counts = $survey['counts'];
        $groups = array();
        // Every label is translated here, so the page shows it as it is: a group's in design/admin/setup/rad, a
        // registry's title as the survey page does (a declared registry's in its own context, the kernel's in
        // kernel/setup/rad). Translating a label a second time in the page found nothing and wrote a missing
        // translation to the debug output for each of them.
        $tr = class_exists( 'ezpI18n' );
        foreach ( self::totalGroups() as $key => $group )
            $groups[] = array( 'key' => $key, 'label' => $tr ? ezpI18n::tr( 'design/admin/setup/rad', $group['label'] ) : $group['label'],
                               'count' => $counts[$key], 'section' => $group['section'], 'in_total' => true, 'counted' => 0 );
        foreach ( $survey['registries'] as $key => $registry )
            $groups[] = array( 'key' => 'registry_' . $key,
                               'label' => self::registryTitle( $registry ),
                               'count' => $counts['registry_' . $key],
                               'section' => 'registries', 'in_total' => false,
                               'counted' => isset( $counts['registry_' . $key . '_settings'] ) ? $counts['registry_' . $key . '_settings']
                                            : $counts['registry_' . $key] - $counts['registry_' . $key . '_added'],
                               'declared' => !empty( $registry['declared'] ),
                               'origin' => isset( $registry['origin'] ) ? $registry['origin'] : 'kernel',
                               'broken' => isset( $counts['registry_' . $key . '_broken'] ) ? $counts['registry_' . $key . '_broken'] : 0,
                               'description' => !empty( $registry['declared'] ) && $registry['description'] !== '' && class_exists( 'ezpI18n' )
                                                ? ezpI18n::tr( $registry['context'], $registry['description'] ) : '' );
        return $groups;
    }

    // ── The exp:ini command: actions and scope providers ─────────────────────

    /**
     * The actions of the exp:ini command and the scope providers of its settings editor, as ini.ini
     * [IniCommandSettings] registers them (Actions[<name>]=<class>, ScopeProviders[]=<class>): the kernel's
     * built-ins and what extensions add by an ini.ini.append.php. A registration whose class is missing or does
     * not implement expIniAction / expIniScopeProvider is reported as broken.
     *
     * @return array with keys actions (name, class, builtin, description, ok), providers (class, builtin, ok)
     *               and broken (kind, name, class, why)
     */
    public static function iniCommand()
    {
        $result = array( 'actions' => array(), 'providers' => array(), 'broken' => array() );
        if ( !class_exists( 'expIniActionRegistry' ) )
            return $result;

        try
        {
            $registry = expIniActionRegistry::fromSettings();
        }
        catch ( Exception $e )
        {
            return $result;
        }

        foreach ( $registry->actions() as $name => $class )
        {
            $described = $registry->describe( $name );
            $result['actions'][] = array( 'name' => $name, 'class' => $class, 'builtin' => $described['builtin'],
                                          'description' => $described['description'], 'ok' => $described['ok'] );
        }

        $builtIn = array( 'expIniCoreScopeProvider', 'expIniExtensionScopeProvider' );
        foreach ( array_values( array_unique( array_merge( $builtIn, $registry->scopeProviders() ) ) ) as $class )
            $result['providers'][] = array( 'class' => $class, 'builtin' => in_array( $class, $builtIn, true ),
                                            'ok' => expIniActionRegistry::classProblem( $class, 'expIniScopeProvider' ) === null );

        $result['broken'] = $registry->problems();
        return $result;
    }

    // ── Registries: settings blocks that each register a class, a callable or a template ──

    /**
     * The registries the survey reads entry by entry: one INI section (or a family of sections) whose variables
     * each register an implementation. A registry that lands later is added here with one entry; until then its
     * settings that name a class are still counted, under "settings", because every ini file is walked.
     *
     * Keys of a descriptor:
     *   title      what the entries are
     *   ini        the ini file
     *   section    a section name, or a pattern (/.../) for a family; its first group is the entry's name
     *   variables  variable => what its value must be: a class or interface name the class must extend or
     *              implement, 'callable' (<class>::<method>) or 'template' (design:<path>)
     *   skip       a variable that, set to true, makes the section no point (a built-in subitems column, whose
     *              cell the list renders itself)
     *
     * @return array key => descriptor
     */
    public static function registryDescriptors()
    {
        return array(
            'subitemscolumns' => array(
                'title'     => 'Subitems table columns',
                'ini'       => 'subitemscolumns.ini',
                'section'   => '/^Column_(.+)$/',
                'variables' => array( 'Class' => 'expSubitemsColumn', 'Handler' => 'callable', 'Template' => 'template' ),
                'skip'      => 'Builtin' ),
            'contentjobtypes' => array(
                'title'     => 'Content job types',
                'ini'       => 'content.ini',
                'section'   => 'ContentJobSettings',
                'variables' => array( 'JobTypes' => 'expContentJobType' ) ),
            'inicommand'      => array(
                'title'     => 'exp:ini actions and scope providers',
                'ini'       => 'ini.ini',
                'section'   => 'IniCommandSettings',
                'variables' => array( 'Actions' => 'expIniAction', 'ScopeProviders' => 'expIniScopeProvider' ) ),
            // The Exp Debug bar's settings and presets (settings/debugbar.ini and every extension's
            // debugbar.ini.append.php). Their entries name no class, so they are added to the total once.
            'debugbar'        => array(
                'title'     => 'Debug bar settings',
                'ini'       => 'debugbar.ini',
                'section'   => '/^Setting_(.+)$/',
                'variables' => array( 'Type' => 'debugbar-type' ) ),
            'debugbarpresets' => array(
                'title'     => 'Debug bar presets',
                'ini'       => 'debugbar.ini',
                'section'   => '/^Preset_(.+)$/',
                'variables' => array( 'Name' => 'debugbar-preset' ) ),
            // The audit's registries (settings/audit.ini, doc/eng-us/bc/6.0/audit.md "Extension interfaces and their
            // registries"): taxonomy branches of extensions, sinks, alert rule classes, archive formats.
            'auditbranches'   => array(
                'title'     => 'Audit taxonomy branches',
                'ini'       => 'audit.ini',
                'section'   => 'AuditEventSettings',
                'variables' => array( 'Branches' => 'expAuditTaxonomyBranch' ) ),
            'auditsinks'      => array(
                'title'     => 'Audit sinks',
                'ini'       => 'audit.ini',
                'section'   => 'AuditSinkSettings',
                'variables' => array( 'SinkClasses' => 'expAuditSink' ) ),
            'auditalertrules' => array(
                'title'     => 'Audit alert rule classes',
                'ini'       => 'audit.ini',
                'section'   => 'AuditAlertSettings',
                'variables' => array( 'RuleClasses' => 'expAuditAlertRule' ) ),
            'auditformats'    => array(
                'title'     => 'Audit archive formats',
                'ini'       => 'audit.ini',
                'section'   => 'AuditArchiveSettings',
                'variables' => array( 'FormatHandlers' => 'expAuditFormatHandler' ) ),
        );
    }

    /**
     * The registries declared in rad.ini rather than here: [RegistrySettings] Registries[]=<key> and a block
     * [Registry_<key>] for each, in settings/rad.ini, settings/override/rad.ini.append.php and the
     * rad.ini.append.php of every active extension (settings/rad.ini says what a block holds). This is how a
     * registry the kernel does not know - an extension's providers, tools, job types - is counted and checked like
     * the kernel's own, without the kernel naming the extension.
     *
     * A later file replaces a single value of an earlier one and adds to an array; a line "Key[]" without a value
     * empties the array first, as eZINI reads it (iniResets()). A key listed without its block,
     * a block without a Title, or one that names neither Ini, Section and Entries[] nor List is kept with a
     * problem, so that the page shows it as broken instead of leaving it out.
     *
     * @param array|null $files iniFiles(), when the caller has them
     * @return array key => descriptor (as registryDescriptors(), plus declared, origin, sections, list,
     *               implements, in_total, description, doc, context, problems)
     */
    public static function declaredRegistryDescriptors( $files = null )
    {
        $files = $files === null ? self::iniFiles() : $files;

        $blocks  = array();
        $origins = array();
        foreach ( $files as $file )
        {
            if ( $file['ini'] !== 'rad.ini' || !self::isActiveOrigin( $file['origin'] ) )
                continue;
            $resets = self::fileMemo( 'iniresets', $file['path'], array( __CLASS__, 'iniResets' ) );
            foreach ( self::fileMemo( 'ini', $file['path'], array( __CLASS__, 'parseIni' ) ) as $section => $variables )
            {
                if ( !isset( $origins[$section] ) )
                    $origins[$section] = $file['origin'];
                foreach ( $variables as $variable => $values )
                {
                    if ( substr( $variable, -2 ) === '[]' )
                    {
                        $bare = substr( $variable, 0, -2 );
                        // "Registries[]" on its own empties the list, as eZINI does: what earlier files (and the
                        // lines above it in this one) gave is dropped, the values after it are kept
                        if ( isset( $resets[$section][$variable] ) )
                        {
                            $blocks[$section][$bare] = array();
                            $values = array_slice( $values, $resets[$section][$variable] );
                        }
                        foreach ( $values as $value )
                            if ( is_string( $value ) && $value !== '' )
                                $blocks[$section][$bare][] = $value;
                        if ( !isset( $blocks[$section][$bare] ) )
                            $blocks[$section][$bare] = array();
                    }
                    elseif ( preg_match( '/^([A-Za-z][A-Za-z0-9_]*)\[([^\]]+)\]$/', $variable, $m ) )
                        $blocks[$section][$m[1]][$m[2]] = (string) end( $values );
                    else
                        $blocks[$section][$variable] = (string) end( $values );
                }
            }
        }

        $keys = isset( $blocks['RegistrySettings']['Registries'] ) && is_array( $blocks['RegistrySettings']['Registries'] )
                ? array_values( array_unique( $blocks['RegistrySettings']['Registries'] ) ) : array();

        $descriptors = array();
        foreach ( $keys as $key )
        {
            if ( !preg_match( '/^[A-Za-z0-9_.-]+$/', $key ) )
                continue;
            $section = 'Registry_' . $key;
            $block   = isset( $blocks[$section] ) ? $blocks[$section] : array();
            $get     = function ( $name ) use ( $block ) {
                return isset( $block[$name] ) && is_string( $block[$name] ) ? trim( $block[$name] ) : '';
            };

            $sections = isset( $block['Sections'] ) && is_array( $block['Sections'] ) ? $block['Sections'] : array();
            if ( $get( 'Section' ) !== '' )
                array_unshift( $sections, $get( 'Section' ) );
            $variables = isset( $block['Entries'] ) && is_array( $block['Entries'] ) ? $block['Entries'] : array();

            $problems = array();
            if ( !isset( $blocks[$section] ) )
                $problems[] = 'the registry has no block of its own';
            elseif ( $get( 'Title' ) === '' )
                $problems[] = 'the registry has no Title';
            if ( isset( $blocks[$section] ) && $get( 'List' ) === '' && ( $get( 'Ini' ) === '' || !count( $sections ) || !count( $variables ) ) )
                $problems[] = 'the registry names neither Ini, Section and Entries[] nor List';

            $descriptors[$key] = array(
                'title'       => $get( 'Title' ) !== '' ? $get( 'Title' ) : $key,
                'ini'         => $get( 'Ini' ) !== '' ? $get( 'Ini' ) : 'rad.ini',
                'sections'    => array_values( array_unique( $sections ) ),
                'variables'   => $variables,
                'skip'        => $get( 'Skip' ) !== '' ? $get( 'Skip' ) : null,
                'list'        => $get( 'List' ),
                'implements'  => $get( 'Implements' ),
                'in_total'    => !preg_match( '/^(disabled|false|no|0)$/i', $get( 'InTotal' ) ),
                'description' => $get( 'Description' ),
                'doc'         => $get( 'Doc' ),
                'context'     => $get( 'TranslationContext' ) !== '' ? $get( 'TranslationContext' ) : 'kernel/setup/rad',
                'declared'    => true,
                'origin'      => isset( $origins[$section] ) ? $origins[$section] : 'rad.ini',
                'problems'    => $problems );
        }

        return $descriptors;
    }

    /**
     * The active extensions, for this request.
     *
     * @var string[]|null
     */
    protected static $ActiveExtensions = null;

    /**
     * Whether the settings of an ini file's origin are in force: the kernel's and the override's always, an
     * extension's when it is active. Without the kernel's extension class (a bare unit test) every origin is.
     *
     * @param string $origin kernel, override or an extension's name (iniFiles())
     * @return bool
     */
    public static function isActiveOrigin( $origin )
    {
        if ( $origin === 'kernel' || $origin === 'override' )
            return true;
        if ( self::$ActiveExtensions === null )
            self::$ActiveExtensions = class_exists( 'eZExtension' ) ? (array) eZExtension::activeExtensions() : false;

        return self::$ActiveExtensions === false || in_array( $origin, self::$ActiveExtensions, true );
    }

    /**
     * Whether an ini block belongs to a registry, and the name of the entry it holds.
     *
     * @param string $pattern a block name, <prefix>* or /<pattern>/
     * @param string $section
     * @param string|null $name set to the rest of the name, the pattern's first group, or the block name
     * @return bool
     */
    public static function sectionMatches( $pattern, $section, &$name = null )
    {
        if ( $pattern !== '' && $pattern[0] === '/' )
        {
            if ( !@preg_match( $pattern, $section, $m ) )
                return false;
            $name = isset( $m[1] ) ? $m[1] : $section;
            return true;
        }
        if ( substr( $pattern, -1 ) === '*' )
        {
            $prefix = substr( $pattern, 0, -1 );
            if ( $prefix === '' || strpos( $section, $prefix ) !== 0 || strlen( $section ) === strlen( $prefix ) )
                return false;
            $name = substr( $section, strlen( $prefix ) );
            return true;
        }
        $name = $section;

        return $section === $pattern;
    }

    /** Why an entry waits; %class is the class of the list it is checked against. */
    const NEEDS_CLASS = 'needs the class %class, which no active extension brings';

    /**
     * The class of the list that the check in:<class>::<NAME> reads, when no active extension (nor the kernel) brings it.
     * An extension can refer to what another one offers; while the other one is not active its entries wait.
     *
     * @param string $what the check of an entry
     * @return string the class, or '' when it is there or the check is another one
     */
    public static function missingListClass( $what )
    {
        if ( strpos( $what, 'in:' ) !== 0 )
            return '';
        $class = explode( '::', substr( $what, 3 ), 2 )[0];
        if ( !preg_match( self::CLASS_PATTERN, $class ) )
            return '';
        $file = self::fileOf( $class );
        if ( $file === '' )
            return class_exists( $class, false ) ? '' : $class;

        return preg_match( '#(?:^|/)extension/([^/]+)/#', $file, $m ) && !self::isActiveOrigin( $m[1] ) ? $class : '';
    }

    /**
     * Why an entry of a registry is not in order, in the language of the page.
     *
     * @param array $entry an entry of registries()
     * @return string
     */
    public static function entryReason( array $entry )
    {
        return !empty( $entry['needs'] ) ? ezpI18n::tr( 'kernel/setup/rad', self::NEEDS_CLASS, null, array( '%class' => $entry['needs'] ) )
                                         : ezpI18n::tr( 'kernel/setup/rad', $entry['why'] );
    }

    /**
     * The lists read for List= and in: during this request, by <class>::<NAME>.
     *
     * @var array
     */
    protected static $Lists = array();

    /**
     * The array a class constant or a public static method gives, for a registry that lives in code (List=) and
     * for the check in:<class>::<NAME>. Only a class that exists is loaded; the method is called once a request.
     *
     * @param string $spec <class>::<CONSTANT> or <class>::<method>
     * @return array|string the list, or why it cannot be read
     */
    public static function codeList( $spec )
    {
        if ( isset( self::$Lists[$spec] ) )
            return self::$Lists[$spec];

        $parts = explode( '::', (string) $spec, 2 );
        if ( count( $parts ) !== 2 || !preg_match( self::CLASS_PATTERN, $parts[0] ) || !preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $parts[1] ) )
            return self::$Lists[$spec] = 'not <class>::<constant or method>';
        list( $class, $name ) = $parts;
        if ( self::fileOf( $class ) === '' || !class_exists( $class ) )
            return self::$Lists[$spec] = 'the class does not exist';

        $list = null;
        try
        {
            if ( defined( $class . '::' . $name ) )
                $list = constant( $class . '::' . $name );
            elseif ( method_exists( $class, $name ) )
            {
                $method = new ReflectionMethod( $class, $name );
                if ( !$method->isPublic() || !$method->isStatic() || $method->getNumberOfRequiredParameters() > 0 )
                    return self::$Lists[$spec] = 'the method is not public, static and without arguments';
                $list = $method->invoke( null );
            }
            else
                return self::$Lists[$spec] = 'the class has no such constant or method';
        }
        catch ( Throwable $e )
        {
            return self::$Lists[$spec] = 'reading the list failed';
        }

        return self::$Lists[$spec] = is_array( $list ) ? $list : 'it gives no list';
    }

    /**
     * Every registry of registryDescriptors() and of declaredRegistryDescriptors(), read out of the ini files this
     * survey walks (kernel, override, extensions; a later file wins for a keyed entry, appended entries add up, as
     * in the settings group) or, for a registry declared with List=, out of the class that holds it. A declared
     * registry reads the files of active extensions only, since the settings of the others are not in force.
     *
     * Each entry is a re-implementation point: a column, a job type, an action, a server function. Most of them
     * name a class, so they are points of "settings" already; 'counted' says which, and only the others (a
     * template column, a Handler=<class>::<method> column, a provider type, a tool) are added to the total, so
     * nothing is counted twice. A registry declared with InTotal=disabled is listed and checked and adds nothing.
     *
     * @param array|null $files iniFiles(), when the caller has them
     * @param array $settings the settings group, to tell which entries it already counts
     * @return array key => array( key, title, ini, entries (name, section, variable, value, what, origin, ok, why,
     *               counted, needs), broken, waiting, problems, declared, origin, in_total, description, doc, context );
     *               waiting holds the entries that need a class of an extension that is not active: nothing is wrong
     *               with them, so they are not in broken
     */
    public static function registries( $files = null, array $settings = array() )
    {
        $files = $files === null ? self::iniFiles() : $files;

        $inSettings = array();
        foreach ( $settings as $setting )
            $inSettings[$setting['ini'] . '|' . $setting['section'] . '|' . $setting['variable'] . '|' . $setting['value']] = true;

        $byIni = array();
        foreach ( $files as $file )
            $byIni[$file['ini']][] = $file;

        $descriptors = static::registryDescriptors();
        foreach ( static::declaredRegistryDescriptors( $files ) as $key => $descriptor )
            if ( !isset( $descriptors[$key] ) )
                $descriptors[$key] = $descriptor;

        $registries = array();
        foreach ( $descriptors as $key => $descriptor )
        {
            $declared = !empty( $descriptor['declared'] );
            $patterns = isset( $descriptor['sections'] ) ? $descriptor['sections']
                      : ( isset( $descriptor['section'] ) ? array( $descriptor['section'] ) : array() );
            $variables = isset( $descriptor['variables'] ) ? $descriptor['variables'] : array();

            $sections = array();
            $known    = array();
            foreach ( isset( $byIni[$descriptor['ini']] ) && count( $patterns ) ? $byIni[$descriptor['ini']] : array() as $file )
            {
                if ( $declared && !self::isActiveOrigin( $file['origin'] ) )
                    continue;
                foreach ( self::fileMemo( 'ini', $file['path'], array( __CLASS__, 'parseIni' ) ) as $section => $sectionVariables )
                {
                    $known[$section] = true;
                    $name = null;
                    $matched = false;
                    foreach ( $patterns as $pattern )
                        if ( self::sectionMatches( $pattern, $section, $name ) )
                        {
                            $matched = true;
                            break;
                        }
                    if ( !$matched )
                        continue;
                    foreach ( $sectionVariables as $variable => $values )
                    {
                        $bare = preg_replace( '/\[.*$/', '', $variable );
                        if ( isset( $descriptor['skip'] ) && $bare === $descriptor['skip'] )
                        {
                            $sections[$section]['skip'] = preg_match( '/^(true|enabled|1)$/i', (string) end( $values ) ) === 1;
                            continue;
                        }
                        if ( !array_key_exists( $bare, $variables ) )
                            continue;
                        foreach ( $values as $value )
                        {
                            if ( !is_string( $value ) || $value === '' )
                                continue;
                            $entryName = preg_match( '/\[([^\]]+)\]$/', $variable, $index ) ? $index[1] : $name;
                            // a keyed entry ("Actions[get]", "Class") is replaced by a later file, an appended one ("[]") adds
                            $at = substr( $variable, -2 ) === '[]' ? $variable . '|' . $value : $variable;
                            $sections[$section]['entries'][$at] = array(
                                'name'     => $entryName,
                                'section'  => $section,
                                'variable' => $variable,
                                'value'    => $value,
                                'what'     => $variables[$bare],
                                'origin'   => $file['origin'] );
                        }
                    }
                }
            }

            $problems = array();
            foreach ( isset( $descriptor['problems'] ) ? $descriptor['problems'] : array() as $why )
                $problems[] = self::registryDeclarationProblem( $key, $descriptor, 'Registry_' . $key, $why );

            // a registry that lives in code: the list a class constant or static method gives
            if ( !empty( $descriptor['list'] ) )
            {
                $list = self::codeList( $descriptor['list'] );
                if ( is_string( $list ) )
                    $problems[] = self::registryDeclarationProblem( $key, $descriptor, $descriptor['list'], $list );
                else
                    foreach ( $list as $index => $item )
                    {
                        $class = is_string( $item ) && !is_int( $index ) ? $item
                               : ( is_array( $item ) && isset( $item['class'] ) && is_string( $item['class'] ) ? $item['class'] : '' );
                        $name  = is_int( $index ) && is_string( $item ) ? $item : (string) $index;
                        $sections['(list)']['entries'][] = array(
                            'name'     => $name,
                            'section'  => $descriptor['list'],
                            'variable' => $descriptor['list'],
                            'value'    => $class !== '' ? $class : $name,
                            'what'     => $class !== '' ? (string) $descriptor['implements'] : 'name',
                            'origin'   => $descriptor['origin'] );
                    }
            }

            $entries = array();
            $broken  = array();
            $waiting = array();
            foreach ( $sections as $section )
            {
                if ( !empty( $section['skip'] ) || empty( $section['entries'] ) )
                    continue;
                foreach ( $section['entries'] as $entry )
                {
                    // The kernel's own checks name classes of the kernel: one that is not there is a fault, never a wait
                    $entry['needs']   = isset( $descriptor['origin'] ) && $descriptor['origin'] !== 'kernel' ? self::missingListClass( $entry['what'] ) : '';
                    $entry['why']     = $entry['needs'] !== '' ? strtr( self::NEEDS_CLASS, array( '%class' => $entry['needs'] ) )
                                                               : self::registryProblem( $entry['value'], $entry['what'], $known );
                    $entry['ok']      = $entry['why'] === '';
                    $entry['counted'] = isset( $inSettings[$descriptor['ini'] . '|' . $entry['section'] . '|' . $entry['variable'] . '|' . $entry['value']] );
                    $entries[] = $entry;
                    if ( $entry['needs'] !== '' )
                        $waiting[] = $entry;
                    elseif ( !$entry['ok'] )
                        $broken[] = $entry;
                }
            }

            $registries[$key] = array( 'key' => $key, 'title' => $descriptor['title'], 'ini' => $descriptor['ini'],
                                       'entries' => $entries, 'broken' => array_merge( $problems, $broken ), 'waiting' => $waiting, 'problems' => $problems,
                                       'declared' => $declared,
                                       'origin' => isset( $descriptor['origin'] ) ? $descriptor['origin'] : 'kernel',
                                       'in_total' => !isset( $descriptor['in_total'] ) || $descriptor['in_total'],
                                       'description' => isset( $descriptor['description'] ) ? $descriptor['description'] : '',
                                       'doc' => isset( $descriptor['doc'] ) ? $descriptor['doc'] : '',
                                       'context' => isset( $descriptor['context'] ) ? $descriptor['context'] : 'kernel/setup/rad' );
        }

        if ( isset( $registries['ezjscserver'] ) )
            $registries['expservices'] = self::remoteServices( $registries['ezjscserver']['entries'] );

        return $registries;
    }

    /**
     * A problem of a registry's declaration, shaped like a broken entry so that the page lists it with the others.
     *
     * @param string $key
     * @param array $descriptor
     * @param string $where the block or the List= the problem is in
     * @param string $why
     * @return array
     */
    protected static function registryDeclarationProblem( $key, array $descriptor, $where, $why )
    {
        return array( 'name' => $key, 'section' => $where, 'variable' => 'rad.ini [Registry_' . $key . ']', 'value' => $where,
                      'what' => 'declaration', 'origin' => isset( $descriptor['origin'] ) ? $descriptor['origin'] : 'kernel',
                      'why' => $why, 'ok' => false, 'counted' => false );
    }

    /**
     * The title of a registry in the language of the page: a declared registry's in its own translation context.
     *
     * @param array $registry an entry of registries()
     * @return string
     */
    public static function registryTitle( array $registry )
    {
        if ( !class_exists( 'ezpI18n' ) )
            return $registry['title'];

        return ezpI18n::tr( isset( $registry['context'] ) ? $registry['context'] : 'kernel/setup/rad', $registry['title'] );
    }

    /**
     * The remote services (doc/eng-us/bc/6.0/backend_ezjscore_services.md): every service a server function class
     * extending expServiceBase declares in its static $services, called as ezjscore/call/<name>::<service>. The
     * ezjscore entry counts the class once; each service is a point of its own, so every one is added to the
     * total. A declared service whose method the class does not have is broken.
     *
     * @param array $serverFunctions the entries of the ezjscserver registry
     * @return array key, title, ini, entries, broken (as registries())
     */
    public static function remoteServices( array $serverFunctions )
    {
        $entries = array();
        $broken  = array();
        // a process whose autoloads predate expservices (a Velocity worker before its restart) has none
        $base = class_exists( 'expServiceBase' ) ? 'expServiceBase' : null;
        foreach ( $serverFunctions as $function )
        {
            $class = ltrim( $function['value'], '\\' );
            if ( $base === null || !$function['ok'] || !class_exists( $class ) || !is_subclass_of( $class, $base ) )
                continue;
            $services = isset( $class::$services ) && is_array( $class::$services ) ? $class::$services : array();
            foreach ( $services as $method => $declaration )
            {
                $entry = array( 'name'     => $function['name'] . '::' . $method,
                                'section'  => $function['section'],
                                'variable' => $class . '::$services',
                                'value'    => $class . '::' . $method,
                                'what'     => 'callable',
                                'origin'   => $function['origin'] );
                $entry['why']     = method_exists( $class, $method ) ? '' : 'the class has no such method';
                $entry['ok']      = $entry['why'] === '';
                $entry['counted'] = false;
                $entries[] = $entry;
                if ( !$entry['ok'] )
                    $broken[] = $entry;
            }
        }
        return array( 'key' => 'expservices', 'title' => 'Remote services (expservices)', 'ini' => 'ezjscore.ini',
                      'entries' => $entries, 'broken' => $broken, 'waiting' => array(), 'problems' => array(), 'declared' => false,
                      'origin' => 'kernel', 'in_total' => true, 'description' => '', 'doc' => '', 'context' => 'kernel/setup/rad' );
    }

    /**
     * The Exp Debug bar's registry as expDebugBarRegistry::survey() reads it (settings registered by the kernel and
     * by extensions, discovered debug switches, presets, problems), zeros when the class is not there.
     *
     * @return array settings, registered, kernel, extension_registered, discovered_blocks, discovered_extensions,
     *               presets, extensions, problems
     */
    public static function debugBar()
    {
        $empty = array( 'settings' => 0, 'registered' => 0, 'kernel' => 0, 'extension_registered' => 0,
                        'discovered_blocks' => 0, 'discovered_extensions' => 0, 'presets' => 0,
                        'extensions' => array(), 'problems' => array() );
        if ( !class_exists( 'expDebugBarRegistry' ) )
            return $empty;
        try
        {
            return ( new expDebugBarRegistry() )->survey() + $empty;
        }
        catch ( Exception $e )
        {
            return $empty;
        }
    }

    /**
     * Why a registry entry cannot work, or '' when it can.
     *
     * Existence is read out of the autoload maps (fileOf()), as everywhere in this survey; only a class that
     * exists is loaded, to tell whether it extends or implements what the registry asks for.
     *
     * @param string $value
     * @param string $what a class or interface name, '' or 'class' for any class, 'callable', 'template', and for a
     *                     registry declared in rad.ini also 'listener', 'section:<prefix>', 'in:<class>::<NAME>',
     *                     'one-of:<a>,<b>' and 'name' (settings/rad.ini)
     * @param array|null $sections block name => true of the registry's ini file, for 'section:' (null: not checked)
     * @return string
     */
    public static function registryProblem( $value, $what, ?array $sections = null )
    {
        if ( $what === 'debugbar-type' )
            return in_array( strtolower( trim( $value ) ), array( 'bool', 'enum', 'list', 'text', 'iplist', 'userlist' ), true )
                   ? '' : 'Type is not one of bool, enum, list, text, iplist, userlist';
        if ( $what === 'debugbar-preset' )
            return trim( $value ) === '' ? 'a preset needs a name' : '';

        // the checks a registry declared in rad.ini can ask for besides a class (settings/rad.ini)
        if ( $what === 'name' )
            return '';
        if ( $what === 'class' )
            $what = '';
        if ( strpos( $what, 'section:' ) === 0 )
            return $sections === null || isset( $sections[substr( $what, 8 ) . $value] ) ? '' : 'the ini file has no such block';
        if ( strpos( $what, 'one-of:' ) === 0 )
            return in_array( strtolower( trim( $value ) ), array_map( 'strtolower', array_map( 'trim', explode( ',', substr( $what, 7 ) ) ) ), true )
                   ? '' : 'the value is not one of the words allowed';
        if ( strpos( $what, 'in:' ) === 0 )
        {
            $list = self::codeList( substr( $what, 3 ) );
            if ( is_string( $list ) )
                return 'the list it is checked against cannot be read';
            return array_key_exists( $value, $list ) || in_array( $value, $list, true ) ? '' : 'the value is not in the list';
        }
        if ( $what === 'listener' )
        {
            $parts = explode( '@', trim( $value ), 2 );
            if ( count( $parts ) !== 2 || trim( $parts[0] ) === '' || trim( $parts[1] ) === '' )
                return 'not <event>@<callback>';
            $callback = trim( $parts[1] );
            if ( strpos( $callback, '::' ) === false )
                return function_exists( $callback ) ? '' : 'no such function';
            $value = $callback;
            $what  = 'callable';
        }

        if ( $what === 'template' )
        {
            $path = preg_replace( '/^design:/', '', $value );
            $found = array_merge( (array) glob( 'design/*/templates/' . $path ), (array) glob( 'extension/*/design/*/templates/' . $path ) );
            return count( $found ) ? '' : 'no design has the template';
        }

        $class = $what === 'callable' ? (string) strtok( $value, ':' ) : $value;
        if ( !preg_match( self::CLASS_PATTERN, ltrim( $class, '\\' ) ) && strpos( $class, '\\' ) === false )
            return 'names no class';
        if ( self::fileOf( ltrim( $class, '\\' ) ) === '' )
            return 'the class does not exist';

        if ( $what === 'callable' )
        {
            $method = substr( $value, strlen( $class ) + 2 );
            return $method !== '' && class_exists( $class ) && method_exists( $class, $method ) ? '' : 'the class has no such method';
        }

        if ( $what !== '' && class_exists( $class ) && strcasecmp( ltrim( $class, '\\' ), $what ) !== 0 && !is_subclass_of( $class, $what ) )
            return 'the class does not extend or implement ' . $what;

        return '';
    }

    /**
     * The content job types (content.ini [ContentJobSettings] JobTypes[<name>]=<class implementing
     * expContentJobType>), as the content job pages and exp:expcontentjob register them.
     *
     * @param array|null $registries registries(), when the caller has them
     * @return array with keys types (name, class, builtin, ok) and broken (name, class, why)
     */
    public static function contentJobTypes( $registries = null )
    {
        $registries = $registries === null ? self::registries() : $registries;
        $result = array( 'types' => array(), 'broken' => array() );
        foreach ( $registries['contentjobtypes']['entries'] as $entry )
        {
            $result['types'][] = array( 'name' => $entry['name'], 'class' => $entry['value'],
                                        'builtin' => $entry['origin'] === 'kernel', 'ok' => $entry['ok'] );
            if ( !$entry['ok'] )
                $result['broken'][] = array( 'name' => $entry['name'], 'class' => $entry['value'], 'why' => $entry['why'] );
        }
        return $result;
    }

    // ── Commands, cronjob parts and views as classes ─────────────────────────

    /**
     * Every runnable class: each command (bin/), cronjob part (cronjobs/) and module view whose code is a class
     * extending Exponential\Runnable\Command, CronjobPart or ModuleView, kernel and extensions alike, read out of
     * the autoload arrays. Each is a re-implementation point: site.ini [RunnableSettings] Implementation[<class>]
     * names a subclass that runs in its place. The entries of that setting are checked too: one naming a class
     * that is no runnable, or a replacement that is not its subclass, is reported as broken (Runnable::create()
     * ignores it).
     *
     * Only the replacements named in the setting are loaded, to tell whether they are subclasses; the runnables
     * themselves are read, not loaded.
     *
     * @return array with keys list (class, kind, owner, path, implementation) and broken (class, implementation, why)
     */
    public static function runnables()
    {
        $list = array();
        foreach ( array( 'autoload/ezp_kernel.php', 'var/autoload/ezp_extension.php' ) as $file )
        {
            $map = is_file( $file ) ? @include $file : false;
            if ( !is_array( $map ) )
                continue;

            foreach ( $map as $class => $path )
            {
                if ( !preg_match( '/^Exponential\\\\(Command|Cronjob|View)\\\\(Kernel|Extension)\\\\/', (string) $class, $m ) )
                    continue;
                // a class of one of these namespaces that is not a runnable (the built-in server's router) is no point
                if ( !is_file( $path ) || !self::fileMemo( 'runnable', $path, array( __CLASS__, 'isRunnableSource' ) ) )
                    continue;
                $list[$class] = array( 'class'          => (string) $class,
                                       'kind'           => strtolower( $m[1] ),
                                       'owner'          => strtolower( $m[2] ),
                                       'path'           => (string) $path,
                                       'implementation' => '' );
            }
        }

        $broken = array();
        foreach ( static::runnableImplementations() as $class => $implementation )
        {
            $class = ltrim( (string) $class, '\\' );
            $implementation = is_string( $implementation ) ? ltrim( $implementation, '\\' ) : '';
            if ( !isset( $list[$class] ) )
                $broken[] = array( 'class' => $class, 'implementation' => $implementation, 'why' => 'names no command, cronjob part or view class' );
            else if ( $implementation === '' || !class_exists( $implementation ) )
                $broken[] = array( 'class' => $class, 'implementation' => $implementation, 'why' => 'the replacement class does not exist' );
            else if ( !is_subclass_of( $implementation, $class ) )
                $broken[] = array( 'class' => $class, 'implementation' => $implementation, 'why' => 'the replacement does not extend the class it replaces' );
            else
                $list[$class]['implementation'] = $implementation;
        }

        ksort( $list );

        return array( 'list' => array_values( $list ), 'broken' => $broken );
    }

    /**
     * Whether a class file declares something extending a runnable base class.
     *
     * @param string $path
     * @return bool
     */
    public static function isRunnableSource( $path )
    {
        $code = @file_get_contents( $path );

        return $code !== false && preg_match( '/extends\s+\\\\?Exponential\\\\Runnable\\\\(Command|CronjobPart|ModuleView)\b/', $code ) === 1;
    }

    /**
     * site.ini [RunnableSettings] Implementation[], class => replacement, empty entries left out.
     *
     * @return array
     */
    public static function runnableImplementations()
    {
        if ( !class_exists( 'eZINI' ) )
            return array();
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'RunnableSettings', 'Implementation' ) )
            return array();
        $map = $ini->variable( 'RunnableSettings', 'Implementation' );
        if ( !is_array( $map ) )
            return array();
        $out = array();
        foreach ( $map as $class => $implementation )
            if ( is_string( $class ) && $class !== '' )
                $out[$class] = $implementation;
        return $out;
    }

    /**
     * The events every runnable announces around run() (see Exponential\Runnable\Runnable::runWithEvents()), and
     * the filter runcronjobs.php asks before a part, which the source sweep cannot see either because its name is a
     * class constant.
     *
     * @return array event => array( event, kind, where )
     */
    public static function runnableEvents()
    {
        $events = array();
        foreach ( array( 'command', 'cronjob', 'view' ) as $kind )
        {
            $events["runnable/$kind/before"] = array( 'event' => "runnable/$kind/before", 'kind' => 'notify',
                                                      'where' => array( 'kernel/private/classes/runnable/runnable.php' ) );
            $events["runnable/$kind/after"]  = array( 'event' => "runnable/$kind/after", 'kind' => 'filter',
                                                      'where' => array( 'kernel/private/classes/runnable/runnable.php' ) );
        }
        $events['cronjob/part/run'] = array( 'event' => 'cronjob/part/run', 'kind' => 'filter',
                                             'where' => array( 'kernel/private/classes/commands/runcronjobs.php' ) );
        return $events;
    }

    /**
     * @param array $list runnables()['list']
     * @param string $key kind or owner
     * @param string $value
     * @return array the runnables with that value
     */
    public static function runnablesOf( array $list, $key, $value )
    {
        return array_values( array_filter( $list, function ( $r ) use ( $key, $value ) { return $r[$key] === $value; } ) );
    }

    /**
     * Whether a setting names a class that is really there.
     *
     * @param array $setting
     * @return bool
     */
    public static function isLive( array $setting )
    {
        return $setting['exists'];
    }

    /**
     * Whether it names a class that is not.
     *
     * @param array $setting
     * @return bool
     */
    public static function isBroken( array $setting )
    {
        return $setting['shape'] === 'unknown';
    }

    /**
     * Whether a setting takes an alias that something else resolves.
     *
     * @param array $setting
     * @return bool
     */
    public static function isAlias( array $setting )
    {
        return $setting['shape'] === 'alias';
    }

    /**
     * Whether anything in this installation implements a contract.
     *
     * @param array $contract
     * @return bool
     */
    public static function isImplemented( array $contract )
    {
        return count( $contract['implementations'] ) > 0;
    }

    /**
     * Every ini file this installation has: the kernel's, then the extensions'.
     *
     * In that order deliberately. Later files override earlier ones, and the
     * survey says which file won.
     *
     * @return array of array( path, ini, origin )
     */
    public static function iniFiles()
    {
        $files = array();

        foreach ( (array) glob( 'settings/*.ini' ) as $path )
            $files[] = array( 'path' => $path, 'ini' => basename( $path ), 'origin' => 'kernel' );

        foreach ( (array) glob( 'settings/override/*.ini.append.php' ) as $path )
            $files[] = array( 'path'   => $path,
                              'ini'    => str_replace( '.append.php', '', basename( $path ) ),
                              'origin' => 'override' );

        // An extension may keep settings in settings/ or in a siteaccess
        // directory under it. Both are read; a glob two deep covers both
        // without walking the whole tree.
        foreach ( (array) glob( 'extension/*/settings/*.ini*' ) as $path )
            $files[] = self::extensionFile( $path );

        foreach ( (array) glob( 'extension/*/settings/*/*.ini*' ) as $path )
            $files[] = self::extensionFile( $path );

        return $files;
    }

    /**
     * One extension ini file, named by the extension it belongs to.
     *
     * @param string $path
     * @return array
     */
    protected static function extensionFile( $path )
    {
        $bits = explode( '/', $path );

        return array( 'path'   => $path,
                      'ini'    => preg_replace( '/\.append(\.php)?$/', '', basename( $path ) ),
                      'origin' => isset( $bits[1] ) ? $bits[1] : 'extension' );
    }

    /**
     * One ini file, as section to variable to list of values.
     *
     * eZINI is not used here on purpose: it merges every file that contributes
     * to a setting and this survey is about which file said what. It is also
     * asked for files that are not on its search path at all.
     *
     * @param string $path
     * @return array
     */
    public static function parseIni( $path )
    {
        if ( !is_file( $path ) || !is_readable( $path ) )
            return array();

        // A runaway file would be read into memory whole, and some sites keep
        // very large generated ini files.
        if ( filesize( $path ) > 2097152 )
            return array();

        $contents = file_get_contents( $path );

        if ( $contents === false )
            return array();

        $parsed  = array();
        $section = '';

        foreach ( preg_split( '/\r\n|\r|\n/', $contents ) as $line )
        {
            $line = trim( $line );

            if ( $line === '' || $line[0] === '#' || $line[0] === ';' )
                continue;

            // The php wrapper an .append.php file carries, and the comment that
            // opens it. Neither is a setting.
            if ( strpos( $line, '<?php' ) === 0 || strpos( $line, '*/' ) === 0 || strpos( $line, '?>' ) === 0 )
                continue;

            if ( $line[0] === '[' && substr( $line, -1 ) === ']' )
            {
                $section = substr( $line, 1, -1 );
                continue;
            }

            if ( $section === '' )
                continue;

            $equals = strpos( $line, '=' );

            // "Key[]" on its own is eZ for "forget what anything before said
            // about this array". It declares the setting without giving it a
            // value, and a survey that skipped it would miss every array
            // setting an installation has not filled in - which is most of
            // the directories a handler is looked for in.
            if ( $equals === false )
            {
                if ( !preg_match( '/^[A-Za-z][A-Za-z0-9_]*\[\]$/', $line ) )
                    continue;

                if ( !isset( $parsed[$section][$line] ) )
                    $parsed[$section][$line] = array();

                continue;
            }

            $variable = trim( substr( $line, 0, $equals ) );
            $value    = trim( substr( $line, $equals + 1 ) );

            if ( $variable === '' || !preg_match( '/^[A-Za-z][A-Za-z0-9_]*(\[[^\]]*\])?$/', $variable ) )
                continue;

            $parsed[$section][$variable][] = $value;
        }

        return $parsed;
    }

    /**
     * Where an ini file empties an array: a line "Key[]" without a value, which eZINI reads as "forget what
     * anything before said about this array". parseIni() keeps the values of a variable in order but not where
     * such a line stood, so this tells it: for each reset, how many values the file gave the variable above its
     * last reset line (the ones it drops along with the earlier files').
     *
     * @param string $path
     * @return array section => "Key[]" => number of the variable's values before its last reset line
     */
    public static function iniResets( $path )
    {
        if ( !is_file( $path ) || !is_readable( $path ) || filesize( $path ) > 2097152 )
            return array();
        $contents = file_get_contents( $path );
        if ( $contents === false )
            return array();

        $resets  = array();
        $counts  = array();
        $section = '';
        foreach ( preg_split( '/\r\n|\r|\n/', $contents ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' || $line[0] === '#' || $line[0] === ';' )
                continue;
            if ( $line[0] === '[' && substr( $line, -1 ) === ']' )
            {
                $section = substr( $line, 1, -1 );
                continue;
            }
            if ( $section === '' )
                continue;
            $equals = strpos( $line, '=' );
            if ( $equals === false )
            {
                // the same lines parseIni() takes for a reset
                if ( preg_match( '/^[A-Za-z][A-Za-z0-9_]*\[\]$/', $line ) )
                    $resets[$section][$line] = isset( $counts[$section][$line] ) ? $counts[$section][$line] : 0;
                continue;
            }
            $variable = trim( substr( $line, 0, $equals ) );
            if ( substr( $variable, -2 ) === '[]' && preg_match( '/^[A-Za-z][A-Za-z0-9_]*\[\]$/', $variable ) )
                $counts[$section][$variable] = ( isset( $counts[$section][$variable] ) ? $counts[$section][$variable] : 0 ) + 1;
        }

        return $resets;
    }

    /**
     * The autoload maps, as class name to path.
     *
     * @var array|null
     */
    protected static $Classes = null;

    /**
     * A source as fileOf() gives it, ready to show.
     *
     * fileOf() answers in English because its answer is kept in the survey,
     * which lives as long as the process does and may serve several
     * languages; the one marker that is words rather than a path is
     * translated here, when it is shown.
     *
     * @param string $source
     * @return string
     */
    public static function sourceLabel( $source )
    {
        return $source === '(declared at runtime)'
               ? ezpI18n::tr( 'kernel/setup/rad', '(declared at runtime)' )
               : (string) $source;
    }

    /**
     * Where a class is declared, relative to the installation.
     *
     * Read out of the autoload maps rather than by asking php. class_exists()
     * would load the file, and a survey must not be able to bring the site
     * down because one installed extension has a class php refuses - which is
     * exactly the sort of thing a survey ought to be able to report.
     *
     * @param string $class
     * @return string, empty when nothing declares it
     */
    public static function fileOf( $class )
    {
        self::forRequest();
        if ( self::$Classes === null )
        {
            self::$Classes = array();

            foreach ( array( 'autoload/ezp_kernel.php',
                             'var/autoload/ezp_extension.php',
                             'var/autoload/ezp_override.php' ) as $map )
            {
                if ( !is_file( $map ) )
                    continue;

                $loaded = include $map;

                if ( is_array( $loaded ) )
                    foreach ( $loaded as $name => $path )
                        self::$Classes[strtolower( $name )] = $path;
            }

            // Anything already in memory counts too, whether a map mentions it
            // or not: a class declared inline is still a class.
            foreach ( array_merge( get_declared_classes(), get_declared_interfaces() ) as $name )
                if ( !isset( self::$Classes[strtolower( $name )] ) )
                    self::$Classes[strtolower( $name )] = '';
        }

        $key = strtolower( (string) $class );

        if ( !isset( self::$Classes[$key] ) )
            return '';

        // Declared but not in a map: say so rather than say nothing, because
        // the caller reads an empty string as "there is no such class".
        return self::$Classes[$key] !== '' ? self::$Classes[$key] : '(declared at runtime)';
    }

    /**
     * Whether PHP itself or one of its extensions declares the class.
     *
     * @param string $class
     * @return bool
     */
    public static function isPhpClass( $class )
    {
        return ( class_exists( $class, false ) || interface_exists( $class, false ) ) && ( new ReflectionClass( $class ) )->isInternal();
    }

    /**
     * The last setting for each place wins, because that is what the kernel does.
     *
     * @param array $settings
     * @return array
     */
    protected static function lastWins( array $settings )
    {
        $byPlace = array();

        foreach ( $settings as $setting )
        {
            $place = $setting['ini'] . '|' . $setting['section'] . '|' . $setting['variable'] . '|' . $setting['value'];
            $byPlace[$place] = $setting;
        }

        return array_values( $byPlace );
    }

    /**
     * @param array $a
     * @param array $b
     * @return int
     */
    public static function compareSettings( $a, $b )
    {
        $order = strcmp( $a['ini'], $b['ini'] );
        if ( $order !== 0 )
            return $order;

        $order = strcmp( $a['section'], $b['section'] );
        if ( $order !== 0 )
            return $order;

        return strcmp( $a['variable'], $b['variable'] );
    }

    /**
     * @param array $a
     * @param array $b
     * @return int
     */
    public static function compareRepositories( $a, $b )
    {
        $order = strcmp( $a['ini'], $b['ini'] );

        return $order !== 0 ? $order : strcmp( $a['section'], $b['section'] );
    }

    // ── Contracts ────────────────────────────────────────────────────────────

    /**
     * Every interface and abstract class the kernel declares for somebody else.
     *
     * Read off disk rather than out of the autoload map, because the autoload
     * map says what exists and this wants to know where it was declared and
     * what declares that it implements it.
     *
     * @return array
     */
    public static function contracts()
    {
        // The two sweeps below read every php file of kernel/, lib/ and extension/ (about 27 MB) and are most of
        // what the survey costs. What they find is a function of those files alone, so it is kept in a file
        // that is trusted only while every directory and every file it was built from still has the modification
        // time (and size) it had then: nothing is parsed to check that, and an edit, an addition, a removal or
        // an extension installed since is seen on the very next request. Nothing is kept in memory across
        // requests, so a persistent worker cannot go stale.
        $cached = self::sourceSweepCache();
        if ( $cached !== null )
        {
            self::$Events = $cached['events'];
            return $cached['contracts'];
        }

        // The times are taken before the files are read: a file changed while it is being read is then recorded
        // with the older time, and the next request sees the difference and sweeps again.
        $stamps    = self::sourceStamps( self::sourceTree( true ) );
        $contracts = self::sweepContracts();

        if ( $stamps !== null )
            self::storeSourceSweep( $stamps, $contracts, self::$Events );

        return $contracts;
    }

    /**
     * The sweeps themselves: the contracts, their implementations, and (into self::$Events) the events.
     *
     * @return array of contract
     */
    protected static function sweepContracts()
    {
        $contracts = array();

        foreach ( self::sourceFiles() as $path )
        {
            $contents = @file_get_contents( $path );

            if ( $contents === false )
                continue;

            if ( !preg_match_all( '/^(abstract\s+class|interface)\s+([A-Za-z_][A-Za-z0-9_]*)/mi',
                                  $contents, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) )
                continue;

            foreach ( $found as $match )
            {
                $name = $match[2][0];

                // An exception hierarchy is not an extension point: nobody
                // implements one to change what the system does.
                if ( preg_match( '/exception$/i', $name ) )
                    continue;

                $contracts[$name] = array(
                    'name'    => $name,
                    'kind'    => strtolower( $match[1][0] ) === 'interface' ? 'interface' : 'abstract class',
                    'source'  => $path,
                    'methods' => self::methodCount( self::bodyAt( $contents, $match[0][1] ) ),
                    'implementations' => array() );
            }
        }

        // Who implements each of them, and every event the kernel announces.
        // Both want a walk of the same files, so they share one: separately
        // they would be two passes over several thousand files for no reason.
        $names = count( $contracts )
                 ? '(' . implode( '|', array_map( 'preg_quote', array_keys( $contracts ) ) ) . ')'
                 : false;

        self::$Events = array();

        foreach ( self::sourceFiles( true ) as $path )
        {
            $contents = @file_get_contents( $path );

            if ( $contents === false )
                continue;

            if ( $names !== false
                 && preg_match_all( '/^class\s+([A-Za-z_][A-Za-z0-9_]*)\s+(?:extends|implements)\s+[^{]*\b' . $names . '\b/mi',
                                    $contents, $found, PREG_SET_ORDER ) )
                foreach ( $found as $match )
                    if ( isset( $contracts[$match[2]] ) && !in_array( $match[1], $contracts[$match[2]]['implementations'], true ) )
                        $contracts[$match[2]]['implementations'][] = $match[1];

            // Cheap enough to check before running the expensive pattern, and
            // most files have nothing to do with events.
            if ( strpos( $contents, 'ezpEvent' ) === false )
                continue;

            // The event is announced on ezpEvent::getInstance() directly, or on a variable or property holding it
            // ($event->notify( 'content/pre_rendering' ), $this->eventHandler->filter( 'cluster/fileExists' )), and
            // its name is a literal or a variable given a literal in the same file ($name = 'package/install/drafts';
            // $event->notify( $name, ... )). Only names with a slash are events: $this->notify( 'x' ) of a class of
            // its own is something else, and so is any receiver that is plainly $this.
            $found = array();
            if ( preg_match_all( "/ezpEvent::getInstance\(\)\s*->\s*(notify|filter)\(\s*'([^']+)'/s", $contents, $direct, PREG_SET_ORDER ) )
                $found = $direct;
            if ( preg_match_all( "/(?:\\\$(?!this\b)[A-Za-z_][A-Za-z0-9_]*|\\\$this->[A-Za-z_][A-Za-z0-9_]*)\s*->\s*(notify|filter)\(\s*'([A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)+)'/s",
                                 $contents, $held, PREG_SET_ORDER ) )
                $found = array_merge( $found, $held );
            if ( preg_match_all( "/->\s*(notify|filter)\(\s*\\\$([A-Za-z_][A-Za-z0-9_]*)\s*[,)]/s", $contents, $named, PREG_SET_ORDER ) )
                foreach ( $named as $match )
                    if ( preg_match_all( "/\\\$" . $match[2] . "\s*=\s*'([A-Za-z0-9_.-]+(?:\/[A-Za-z0-9_.-]+)+)'\s*;/", $contents, $literals ) )
                        foreach ( array_unique( $literals[1] ) as $literal )
                            $found[] = array( $match[0], $match[1], $literal );

            if ( !count( $found ) )
                continue;

            foreach ( $found as $match )
            {
                $event = $match[2];

                if ( !isset( self::$Events[$event] ) )
                    self::$Events[$event] = array( 'event' => $event,
                                                   'kind'  => $match[1],
                                                   'where' => array() );

                // A filter and a notify of the same name is possible and worth
                // seeing: what a listener returns matters for one and not the
                // other, so the stricter of the two is what a listener has to
                // satisfy.
                if ( $match[1] === 'filter' )
                    self::$Events[$event]['kind'] = 'filter';

                if ( !in_array( $path, self::$Events[$event]['where'], true ) )
                    self::$Events[$event]['where'][] = $path;
            }
        }

        ksort( self::$Events );
        ksort( $contracts );

        return array_values( $contracts );
    }

    /**
     * How many methods a contract asks for.
     *
     * Counted by reading the declaration rather than by reflecting on it, for
     * the same reason as fileOf(): nothing here may load a file.
     *
     * @param string $body the source from the declaration onwards
     * @return int
     */
    protected static function methodCount( $body )
    {
        return preg_match_all( '/^\s*(?:abstract\s+|public\s+|protected\s+|static\s+|final\s+)*function\s+&?[A-Za-z_]/mi',
                               $body );
    }

    /**
     * One declaration, from its opening brace to the matching one.
     *
     * @param string $contents
     * @param int $from offset of the declaration
     * @return string
     */
    protected static function bodyAt( $contents, $from )
    {
        $open = strpos( $contents, '{', $from );

        if ( $open === false )
            return '';

        $depth  = 0;
        $length = strlen( $contents );

        for ( $i = $open; $i < $length; $i++ )
        {
            if ( $contents[$i] === '{' )
                $depth++;
            else if ( $contents[$i] === '}' && --$depth === 0 )
                return substr( $contents, $open, $i - $open );
        }

        return substr( $contents, $open );
    }

    /**
     * The php files worth reading.
     *
     * @param bool $withExtensions also the extensions', for finding who
     *        implements what
     * @return array of string
     */
    public static function sourceFiles( $withExtensions = false )
    {
        $tree = self::sourceTree( $withExtensions );

        return $tree['files'];
    }

    /**
     * Directories the source sweep never enters: tests, dependency trees and repository metadata.
     *
     * @var string[]
     */
    protected static $sourceTreeSkippedDirectories = array( 'tests', 'vendor', 'node_modules', '.git' );

    /**
     * The php files worth reading and the directories that were walked to find them.
     *
     * @param bool $withExtensions also the extensions'
     * @return array with keys files (in walk order), dirs (the directories walked, roots included), roots (the
     *         roots that exist)
     */
    protected static function sourceTree( $withExtensions = false )
    {
        $roots = array( 'kernel', 'lib' );

        if ( $withExtensions )
            $roots[] = 'extension';

        $files = array();
        $dirs  = array();
        $found = array();

        foreach ( $roots as $root )
        {
            if ( !is_dir( $root ) )
                continue;

            $found[] = $root;
            $dirs[]  = $root;

            $directory = new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS );
            // None of these is anybody's extension point, and between them they are a large part of the tree
            // (an extension's node_modules alone holds thousands of files): they are not entered at all, so
            // neither the walk nor the check of the kept sweep stats them.
            // A directory the web server user cannot read (a root-owned scratch directory in an extension, say)
            // is left out as well: entering it would throw UnexpectedValueException and fail the whole survey.
            $directory = new RecursiveCallbackFilterIterator( $directory, function ( $file ) {
                if ( !$file->isDir() )
                    return true;
                // Windows has no execute bit: is_executable() is false for every directory there
                return $file->isReadable() && ( DIRECTORY_SEPARATOR === '\\' || $file->isExecutable() )
                    && !in_array( $file->getFilename(), self::$sourceTreeSkippedDirectories, true );
            } );
            $iterator  = new RecursiveIteratorIterator( $directory, RecursiveIteratorIterator::SELF_FIRST,
                                                        RecursiveIteratorIterator::CATCH_GET_CHILD );

            foreach ( $iterator as $file )
            {
                $path = $file->getPathname();

                if ( $iterator->callHasChildren() )
                {
                    $dirs[] = $path;
                    continue;
                }

                if ( substr( $file->getFilename(), -4 ) !== '.php' )
                    continue;

                $files[] = $path;
            }
        }

        return array( 'files' => $files, 'dirs' => $dirs, 'roots' => $found );
    }

    /**
     * Where the source sweep is kept.
     *
     * @return string
     */
    protected static function sourceSweepCacheFile()
    {
        $dir = class_exists( 'eZSys', false ) ? eZSys::cacheDirectory() : 'var/cache';

        return $dir . '/rad_survey_sources.cache';
    }

    /**
     * The kept source sweep, if it is still true.
     *
     * Checked by stat() alone: the roots still exist, every directory walked has the modification time it had (a
     * file added, removed or renamed moves its directory's), every file read has its modification time and size.
     *
     * @return array|null with keys contracts, events, or null when it is missing, unreadable or out of date
     */
    protected static function sourceSweepCache()
    {
        $raw = @file_get_contents( self::sourceSweepCacheFile() );
        if ( $raw === false )
            return null;

        $data = @unserialize( $raw, array( 'allowed_classes' => false ) );
        if ( !is_array( $data ) || !isset( $data['dirs'], $data['files'], $data['roots'], $data['contracts'], $data['events'] ) )
            return null;

        foreach ( array( 'kernel', 'lib', 'extension' ) as $root )
            if ( is_dir( $root ) !== in_array( $root, $data['roots'], true ) )
                return null;

        clearstatcache();

        foreach ( $data['dirs'] as $path => $mtime )
            if ( @filemtime( $path ) !== $mtime )
                return null;

        foreach ( $data['files'] as $path => $stamp )
        {
            $stat = @stat( $path );
            if ( $stat === false || $stat['mtime'] !== $stamp[0] || $stat['size'] !== $stamp[1] )
                return null;
        }

        return $data;
    }

    /**
     * The modification times a sweep is to be trusted against.
     *
     * Nothing is returned (and so nothing is kept) when any of them is from the last two seconds: a second change
     * inside the same second would carry the same time and go unseen.
     *
     * @param array $tree from sourceTree()
     * @return array|null with keys roots, dirs, files, or null when the tree is still being changed
     */
    protected static function sourceStamps( array $tree )
    {
        $recent = time() - 2;
        $dirs   = array();
        $files  = array();

        clearstatcache();

        foreach ( $tree['dirs'] as $path )
        {
            $mtime = @filemtime( $path );
            if ( $mtime === false || $mtime >= $recent )
                return null;
            $dirs[$path] = $mtime;
        }

        foreach ( $tree['files'] as $path )
        {
            $stat = @stat( $path );
            if ( $stat === false || $stat['mtime'] >= $recent )
                return null;
            $files[$path] = array( $stat['mtime'], $stat['size'] );
        }

        return array( 'roots' => $tree['roots'], 'dirs' => $dirs, 'files' => $files );
    }

    /**
     * Keeps a source sweep (see writeCacheFile()).
     *
     * @param array $stamps from sourceStamps()
     * @param array $contracts
     * @param array $events
     * @return void
     */
    protected static function storeSourceSweep( array $stamps, array $contracts, $events )
    {
        self::writeCacheFile( self::sourceSweepCacheFile(),
                              serialize( $stamps + array( 'contracts' => $contracts, 'events' => (array) $events ) ) );
    }

    /**
     * Every event the kernel announces, collected during the contract walk.
     *
     * @var array|null
     */
    protected static $Events = null;

    /**
     * Every event something can listen to.
     *
     * Swept out of the source rather than listed, because a list of these goes
     * out of date the first time somebody adds one and nobody notices for a
     * year.
     *
     * @return array
     */
    public static function events()
    {
        self::forRequest();
        if ( self::$Events === null )
            self::survey();

        return (array) self::$Events;
    }

    // ── What a template can call ─────────────────────────────────────────────

    /**
     * Every operator and function the template engine has been taught.
     *
     * Read out of the autoload arrays, which is where they are really declared
     * - there is no ini listing them, and asking the engine would mean building
     * it. The array is read by including the file in a scope of its own, the
     * same way the engine reads it.
     *
     * @return array
     */
    public static function templateCallables()
    {
        $callables = array();

        foreach ( self::templateAutoloadFiles() as $path )
        {
            $declared = self::includeInScope( $path );

            foreach ( array( 'eZTemplateOperatorArray' => 'operator',
                             'eZTemplateFunctionArray' => 'function' ) as $variable => $kind )
            {
                if ( !isset( $declared[$variable] ) || !is_array( $declared[$variable] ) )
                    continue;

                foreach ( $declared[$variable] as $entry )
                {
                    if ( !is_array( $entry ) )
                        continue;

                    $names = $kind === 'operator'
                             ? ( isset( $entry['operator_names'] ) ? $entry['operator_names'] : array() )
                             : ( isset( $entry['function_names'] ) ? $entry['function_names'] : array() );

                    foreach ( (array) $names as $name )
                    {
                        if ( !is_string( $name ) || $name === '' )
                            continue;

                        $callables[] = array(
                            'name'   => $name,
                            'kind'   => $kind,
                            'class'  => isset( $entry['class'] ) && is_string( $entry['class'] )
                                        ? $entry['class']
                                        : ( isset( $entry['function'] ) && is_string( $entry['function'] )
                                            ? $entry['function'] : '' ),
                            // The engine prefers the function that builds the object when both are given
                            'builder' => isset( $entry['function'] ) && is_string( $entry['function'] ) ? $entry['function'] : '',
                            'script' => isset( $entry['script'] ) && is_string( $entry['script'] ) ? $entry['script'] : '',
                            'from'   => $path );
                    }
                }
            }
        }

        usort( $callables, function ( $a, $b ) {
            return $a['kind'] === $b['kind'] ? strcmp( $a['name'], $b['name'] ) : strcmp( $a['kind'], $b['kind'] );
        } );

        return $callables;
    }

    /**
     * Whether the code behind a template operator or function can be found.
     *
     * The engine registers the name first and looks for the class only when a
     * template uses it. A misspelled class name therefore costs no error: the
     * value goes through unchanged. The class is looked for the way the engine
     * does it (the autoload maps, then the script the entry names) but without
     * loading it, for the reason fileOf() gives.
     *
     * @param array $entry one of templateCallables()
     * @return bool
     */
    public static function callableFound( array $entry )
    {
        if ( $entry['builder'] !== '' )
            return function_exists( $entry['builder'] );

        if ( $entry['class'] === '' )
            return false;

        $file = self::fileOf( $entry['class'] );
        if ( $file === '(declared at runtime)' || ( $file !== '' && is_file( $file ) ) )
            return true;

        if ( $entry['script'] === '' || !is_file( $entry['script'] ) )
            return false;

        return preg_match( '/^\s*(?:(?:abstract|final|readonly)\s+)*class\s+' . preg_quote( $entry['class'], '/' ) . '\b/mi',
                           (string) file_get_contents( $entry['script'] ) ) === 1;
    }

    /**
     * Where template autoload files are.
     *
     * @return array of string
     */
    protected static function templateAutoloadFiles()
    {
        return array_merge(
            (array) glob( 'kernel/*/eztemplateautoload.php' ),
            (array) glob( 'lib/*/*/eztemplateautoload.php' ),
            (array) glob( 'extension/*/autoloads/eztemplateautoload.php' ) );
    }

    // ── Template overrides, and kernel classes replaced ──────────────────────

    /**
     * Every template override registered on this installation.
     *
     * An override is a point too: it is a place a template has already been
     * replaced, which is both a thing to learn from and a thing to collide
     * with.
     *
     * @return array
     */
    public static function overrides()
    {
        $overrides = array();

        $files = array_merge(
            (array) glob( 'settings/override.ini' ),
            (array) glob( 'settings/override/override.ini.append.php' ),
            (array) glob( 'settings/siteaccess/*/override.ini.append.php' ),
            (array) glob( 'extension/*/settings/override.ini*' ),
            (array) glob( 'extension/*/settings/*/override.ini*' ) );

        foreach ( $files as $path )
            foreach ( self::parseIni( $path ) as $section => $variables )
            {
                $first = function ( $name ) use ( $variables ) {
                    return isset( $variables[$name][0] ) ? $variables[$name][0] : '';
                };

                $overrides[] = array(
                    'name'   => $section,
                    'source' => $first( 'Source' ),
                    'match'  => $first( 'MatchFile' ),
                    'subdir' => $first( 'Subdir' ),
                    'from'   => $path );
            }

        usort( $overrides, function ( $a, $b ) { return strcmp( $a['name'], $b['name'] ); } );

        return $overrides;
    }

    /**
     * Kernel classes this installation has replaced outright.
     *
     * The heaviest mechanism there is, and the one worth knowing about before
     * anything else is diagnosed: a replaced kernel class is not in the kernel
     * any more, whatever the kernel source says.
     *
     * @return array
     */
    public static function kernelOverrides()
    {
        $map = is_file( 'var/autoload/ezp_override.php' ) ? @include 'var/autoload/ezp_override.php' : false;

        if ( !is_array( $map ) )
            return array();

        $overrides = array();

        foreach ( $map as $class => $path )
            $overrides[] = array( 'class'  => (string) $class,
                                  'path'   => (string) $path,
                                  'kernel' => self::kernelFileOf( (string) $class ) );

        usort( $overrides, function ( $a, $b ) { return strcmp( $a['class'], $b['class'] ); } );

        return $overrides;
    }

    /**
     * Where the kernel's own copy of a class is, for something that overrides it.
     *
     * @param string $class
     * @return string
     */
    protected static function kernelFileOf( $class )
    {
        $map = is_file( 'autoload/ezp_kernel.php' ) ? @include 'autoload/ezp_kernel.php' : false;

        if ( !is_array( $map ) )
            return '';

        foreach ( $map as $name => $path )
            if ( strcasecmp( (string) $name, $class ) === 0 )
                return (string) $path;

        return '';
    }

    // ── Modules and their views ──────────────────────────────────────────────

    /**
     * Every module, with the views and policies it declares.
     *
     * A module view is the largest extension surface there is: every one of
     * them can be replaced by an extension carrying a module of the same name,
     * and every one of them is a place a view of your own can be added. They
     * are counted here because forty seven curated points is not the size of
     * this, and neither is a hundred.
     *
     * Read by including each module.php in a scope of its own. That is what the
     * kernel does with them too; they are declarations, not code that runs.
     *
     * @return array
     */
    public static function modules()
    {
        $modules = array();

        foreach ( self::modulePaths() as $origin => $paths )
            foreach ( $paths as $path )
            {
                $module = self::readModule( $path );

                if ( $module === false )
                    continue;

                $module['origin'] = $origin;
                $modules[] = $module;
            }

        usort( $modules, function ( $a, $b ) { return strcmp( $a['name'], $b['name'] ); } );

        return $modules;
    }

    /**
     * Where module.php files are, by where they came from.
     *
     * @return array
     */
    protected static function modulePaths()
    {
        return array(
            // kernel/<module>/ is where most of them are, and
            // kernel/private/modules/<module>/ is where the rest are. Globbing
            // only the first missed oauth, oauthadmin and switchlanguage - and
            // the health check beside this then reported all three as modules
            // that are listed and not there, which they are not.
            'kernel'    => array_merge( (array) glob( 'kernel/*/module.php' ),
                                        (array) glob( 'kernel/private/modules/*/module.php' ) ),
            'extension' => array_merge( (array) glob( 'extension/*/modules/*/module.php' ),
                                        (array) glob( 'extension/*/module/*/module.php' ) ) );
    }

    /**
     * One module.php, read rather than run.
     *
     * @param string $path
     * @return array|false
     */
    protected static function readModule( $path )
    {
        if ( !is_file( $path ) || !is_readable( $path ) )
            return false;

        // In a function of its own so that the variables a module declares
        // cannot reach anything here, and so that two modules cannot see each
        // other's.
        $declared = self::includeInScope( $path );

        if ( !isset( $declared['Module'] ) || !is_array( $declared['Module'] ) )
            return false;

        // The directory is the identifier: it is what a url says and what
        // fetch() and module.ini name. The 'name' a module declares is often a
        // title for a person to read - "CJW Newsletter" - and using that would
        // make this list agree with nothing else in the system.
        $bits = explode( '/', $path );
        $name = $bits[count( $bits ) - 2];
        $title = isset( $declared['Module']['name'] ) && is_string( $declared['Module']['name'] )
                 ? $declared['Module']['name'] : $name;

        $views = array();
        if ( isset( $declared['ViewList'] ) && is_array( $declared['ViewList'] ) )
            foreach ( $declared['ViewList'] as $view => $definition )
            {
                if ( !is_string( $view ) )
                    continue;

                $views[] = array(
                    'name'       => $view,
                    'script'     => isset( $definition['script'] ) && is_string( $definition['script'] )
                                    ? $definition['script'] : '',
                    'functions'  => isset( $definition['functions'] ) && is_array( $definition['functions'] )
                                    ? array_values( array_filter( $definition['functions'], 'is_string' ) )
                                    : array(),
                    'parameters' => isset( $definition['params'] ) && is_array( $definition['params'] )
                                    ? count( $definition['params'] ) : 0,
                    'unordered'  => isset( $definition['unordered_params'] ) && is_array( $definition['unordered_params'] )
                                    ? count( $definition['unordered_params'] ) : 0 );
            }

        // A policy function's limitations: each gives its values through a class and a method of its own
        // ('class' => ..., 'function' => ...), or lists them ('values'); one whose class is not there offers
        // nothing to choose in the role editor.
        $functions   = array();
        $limitations = array();
        if ( isset( $declared['FunctionList'] ) && is_array( $declared['FunctionList'] ) )
            foreach ( $declared['FunctionList'] as $function => $definition )
            {
                if ( !is_string( $function ) )
                    continue;
                $functions[] = $function;
                foreach ( is_array( $definition ) ? $definition : array() as $limitation => $spec )
                {
                    if ( !is_string( $limitation ) || !is_array( $spec ) )
                        continue;
                    $class  = isset( $spec['class'] ) && is_string( $spec['class'] ) ? $spec['class'] : '';
                    $method = isset( $spec['function'] ) && is_string( $spec['function'] ) ? $spec['function'] : '';
                    $limitations[] = array(
                        'function'   => $function,
                        'limitation' => $limitation,
                        'class'      => $class,
                        'method'     => $method,
                        'ok'         => $class === '' || self::fileOf( $class ) !== '' );
                }
            }

        return array(
            'name'      => $name,
            'title'     => $title,
            'path'      => dirname( $path ),
            'views'     => $views,
            'functions' => $functions,
            'limitations' => $limitations,
            'fetches'   => self::fetchesOf( dirname( $path ) ) );
    }

    /**
     * The fetch functions a module offers, if it offers any.
     *
     * @param string $directory
     * @return array of string
     */
    protected static function fetchesOf( $directory )
    {
        $path = $directory . '/function_definition.php';

        if ( !is_file( $path ) )
            return array();

        $declared = self::includeInScope( $path );

        if ( !isset( $declared['FunctionList'] ) || !is_array( $declared['FunctionList'] ) )
            return array();

        return array_values( array_filter( array_keys( $declared['FunctionList'] ), 'is_string' ) );
    }

    /**
     * Include a declaration file and hand back only what it declared.
     *
     * @param string $path
     * @return array
     */
    protected static function includeInScope( $path )
    {
        $before = get_defined_vars();

        // A module.php sometimes reaches for these. Declaring them means a
        // module that expects them does not warn, and a module that does not
        // is unaffected.
        $Module = null;
        $ViewList = array();
        $FunctionList = array();

        try
        {
            include $path;
        }
        catch ( Exception $e )
        {
            return array();
        }
        catch ( Error $e )
        {
            return array();
        }

        $after = get_defined_vars();

        unset( $after['before'], $after['path'], $after['e'] );

        return $after;
    }

    // ── Grouping, for the page ───────────────────────────────────────────────

    /**
     * The settings, grouped by the ini file they are in.
     *
     * @return array
     */
    public static function settingsByFile()
    {
        $survey = self::survey();
        $byFile = array();

        foreach ( $survey['settings'] as $setting )
            $byFile[$setting['ini']][] = $setting;

        $groups = array();
        foreach ( $byFile as $ini => $settings )
            $groups[] = array( 'ini'      => $ini,
                               'count'    => count( $settings ),
                               'settings' => $settings );

        return $groups;
    }

    /**
     * The contracts, most demanding first.
     *
     * A contract with many methods and no implementations outside the kernel is
     * where the hard extension points are.
     *
     * @return array
     */
    public static function contractsByWeight()
    {
        $survey    = self::survey();
        $contracts = $survey['contracts'];

        usort( $contracts, function ( $a, $b ) {
            if ( $a['methods'] === $b['methods'] )
                return strcmp( $a['name'], $b['name'] );

            return $a['methods'] < $b['methods'] ? 1 : -1;
        } );

        return $contracts;
    }
}
}


?>
