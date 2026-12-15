<?php
/**
 * File containing the ezpHttpCacheListener class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

/**
 * The kernel side of the role-aware HTTP cache: stores rendered content views
 * for the early exit and Velocity's parent to serve, and turns the kernel's
 * cache-clear events into tag purges.
 *
 * Attached by ezpEvent::registerEventListeners() only while httpcache.ini
 * [HttpCacheSettings] Enabled=enabled (registerListeners()), and for scripts
 * by eZScript (registerPurgeListeners()):
 *   request/input        requestInput()   a layout-editor write purges every page
 *   response/preoutput   preOutput()      attaches store() last
 *   content/cache        purgeNodes()     Smart View Cache Clear
 *   content/cache/all    purgeAll()       everything, roles, classes
 *   user/cache/all       purgeAll()
 * Called from kernel/content/view.php (noteContentView()), eZUser (noteLogin(),
 * forgetUser(), purgeAll()), eZCache (Setup > Caches) and the layout blocks
 * (addTags()).
 */
class ezpHttpCacheListener
{
    /** @var array|null the content view this request rendered */
    private static $view = null;

    /** @var ezpHttpCacheContract|false|null */
    private static $contract = null;

    /** @var bool this process keeps sessions elsewhere than the contract says */
    private static $sessionStorageDiffers = false;

    /** @var array tags added while the page rendered (layout blocks: addTags()) */
    private static $extraTags = array();

    /** @var int|null the response/output listener id of store() in this request */
    private static $storeListenerId = null;

    /** @var bool the listeners are attached for this web request (the cache is on) */
    private static $active = false;

    // ── Configuration ────────────────────────────────────────────────────

    /** The contract, writing its configuration file when needed; null when off. */
    public static function contract()
    {
        if ( self::$contract !== null )
            return self::$contract ?: null;
        self::$contract = false;
        $ini = eZINI::instance( 'httpcache.ini' );
        $dir = eZSys::rootDir() . '/' . eZSys::cacheDirectory() . '/exphttpcache';
        if ( $ini->variable( 'HttpCacheSettings', 'Enabled' ) !== 'enabled' )
        {
            // Hits never reach the kernel, so switching off has to reach the
            // early exit: it reads this file, not httpcache.ini.
            $current = ezpHttpCacheContract::fromDir( $dir );
            if ( $current )
            {
                $current->atomicWrite( $dir . '/contract.php', "<?php\n// Switched off in httpcache.ini.\nreturn array( 'enabled' => false );\n" );
                if ( function_exists( 'opcache_invalidate' ) )
                    @opcache_invalidate( $dir . '/contract.php', true );
            }
            return null;
        }
        $siteaccess = $GLOBALS['eZCurrentAccess']['name'] ?? '';
        if ( !eZExecution::isWebRequest()
            || !in_array( $siteaccess, (array)$ini->variable( 'HttpCacheSettings', 'CachedSiteAccesses' ), true ) )
        {
            // Only the web server of a cached siteaccess knows its session
            // storage, cookie and paths. Scripts and other siteaccesses (the
            // admin host may be another PHP pool with other session settings)
            // use the contract it wrote and never rewrite it.
            // No contract yet means nothing was stored, so nothing to purge.
            self::$contract = ezpHttpCacheContract::fromDir( $dir ) ?: false;
            return self::$contract ?: null;
        }
        // Worked out from the settings (and the session settings of this process): the siteaccess settings of every
        // cached siteaccess were loaded for it on every request, some 4 ms. A persistent worker keeps it while its
        // settings are kept (expKernelServiceScope::memo()); the secret file is read each time and must still match.
        $memoKey = 'httpcache-config|' . $siteaccess . '|' . $dir . '|' . ini_get( 'session.name' ) . '|'
                   . ini_get( 'session.save_handler' ) . '|' . ini_get( 'session.save_path' );
        $config = expKernelServiceScope::memo( $memoKey, function () use ( $ini, $dir ) { return self::buildConfig( $ini, $dir ); } );
        if ( $config !== null && @file_get_contents( $dir . '/secret' ) !== $config['secret'] )
            $config = self::buildConfig( $ini, $dir );
        // a configuration that could not be made (no secret) is tried again by the next request
        expKernelServiceScope::setMemo( $memoKey, $config );
        if ( $config === null )
            return null;
        $file = $dir . '/contract.php';
        // Every server of a cached siteaccess (Apache, Velocity, ...) must keep
        // sessions where the contract says. One that does not leaves the
        // contract alone and stores nothing for signed-in visitors: the early
        // exit could not find their sessions and would take them for anonymous.
        $existing = ezpHttpCacheContract::fromDir( $dir );
        if ( $existing && self::storageDiffers( $existing->config, $config ) )
        {
            self::$sessionStorageDiffers = true;
            // Scope is a setting of the installation, the same for every server, unlike the session storage: this
            // server still writes it into the contract it keeps. Otherwise a contract written before Scope=anonymous
            // (by a server with other session storage) kept the early exit and Velocity answering signed-in visitors.
            $kept = self::withScopeOf( $existing->config, $config );
            if ( $kept !== null )
            {
                self::writeContract( $dir, $file, $kept );
                $existing = new ezpHttpCacheContract( $kept );
            }
            return self::$contract = $existing;
        }
        $php = self::contractSource( $config );
        if ( @file_get_contents( $file ) !== $php )
        {
            // Switched back on: while it was off nothing listened for changes,
            // so nothing stored before can be trusted.
            $wasOff = is_file( $file ) && !$existing;
            $c = self::writeContract( $dir, $file, $config );
            if ( $wasOff )
                $c->bumpGeneration();
        }
        return self::$contract = new ezpHttpCacheContract( $config );
    }

    /**
     * The configuration a server with other session storage keeps (pure): the one on disk with the scope and the
     * client stale windows (ClientStaleWhileRevalidate, ClientStaleIfError) of this server's settings, or null when
     * they are the same already. Only those settings of the installation are taken over; the session storage, keys
     * and everything else stay those of the server that wrote it.
     *
     * @param array $existing the configuration of the contract on disk
     * @param array $config the configuration of this server (buildConfig())
     * @return array|null
     */
    public static function withScopeOf( array $existing, array $config )
    {
        $kept = $existing;
        $kept['scope'] = ezpHttpCacheContract::scopeOf( $config['scope'] ?? '' );
        $changed = ezpHttpCacheContract::scopeOf( $existing['scope'] ?? '' ) !== $kept['scope'];
        foreach ( array( 'clientSwr', 'clientSie' ) as $name )
        {
            $value = (int)( $config[$name] ?? 0 );
            if ( (int)( $existing[$name] ?? 0 ) !== $value )
            {
                $kept[$name] = $value;
                $changed = true;
            }
        }
        return $changed ? $kept : null;
    }

    /** The source of contract.php for a configuration (pure). */
    public static function contractSource( array $config )
    {
        return "<?php\n// Written by ezpHttpCacheListener from httpcache.ini; do not edit.\nreturn " . var_export( $config, true ) . ";\n";
    }

    private static function writeContract( $dir, $file, array $config )
    {
        $c = new ezpHttpCacheContract( $config );
        $c->ensureDir( $dir );
        $c->atomicWrite( $file, self::contractSource( $config ) );
        @chmod( $file, eZFile::fileMode( 0640 ) );
        // The early exit includes it; OPcache would keep the old one for
        // up to opcache.revalidate_freq seconds.
        if ( function_exists( 'opcache_invalidate' ) )
            @opcache_invalidate( $file, true );
        return $c;
    }

    private static function buildConfig( eZINI $ini, $dir )
    {
        // The HMAC key: generated once, kept beside the entries, never sent.
        $secretFile = $dir . '/secret';
        $secret = @file_get_contents( $secretFile );
        if ( !is_string( $secret ) || strlen( $secret ) < 64 )
        {
            if ( !is_dir( $dir ) )
                @mkdir( $dir, eZDir::dirMode( 0770 ), true );
            $secret = bin2hex( random_bytes( 32 ) );
            if ( @file_put_contents( $secretFile, $secret ) === false )
                return null;
            @chmod( $secretFile, eZFile::fileMode( 0600 ) );
        }
        $site = eZINI::instance();
        // eZSiteAccess::match() decides before any siteaccess is loaded, on
        // the settings without siteaccess overrides; this one holds those
        // (as eZSiteAccess::getIni() starts), not the current siteaccess's.
        $global = new eZINI( 'site.ini', 'settings', null, null, true );
        $hosts = array();
        $cached = array_values( array_filter( (array)$ini->variable( 'HttpCacheSettings', 'CachedSiteAccesses' ), 'strlen' ) );
        foreach ( (array)$site->variable( 'SiteAccessSettings', 'HostMatchMapItems' ) as $item )
        {
            $parts = explode( ';', $item );
            if ( count( $parts ) === 2 && in_array( $parts[1], $cached, true ) )
                $hosts[strtolower( $parts[0] )] = $parts[1];
        }
        $cookies = array();
        foreach ( $cached as $sa )
        {
            // The same rules as eZSession::registerFunctions(), on the merged
            // settings of that siteaccess (getSiteAccessIni() reads one file only).
            $saIni = eZSiteAccess::getIni( $sa, 'site.ini' );
            if ( $saIni->variable( 'Session', 'SessionNameHandler' ) === 'custom' )
            {
                $name = (string)$saIni->variable( 'Session', 'SessionNamePrefix' );
                if ( $saIni->variable( 'Session', 'SessionNamePerSiteAccess' ) === 'enabled' )
                    $name .= md5( $sa );
            }
            else
            {
                $name = (string)ini_get( 'session.name' );
            }
            $cookies[$sa] = $name;
        }
        $handler = ini_get( 'session.save_handler' );
        $path = ini_get( 'session.save_path' );
        if ( strpos( (string)$path, ';' ) !== false )
            $path = substr( $path, strrpos( $path, ';' ) + 1 );
        return array(
            'enabled' => true,
            'secret' => $secret,
            'dir' => $dir,
            'hosts' => $hosts,
            'siteaccesses' => $cached,
            'match' => self::matchRules( $global ),
            'sslPort' => (string)$global->variable( 'SiteSettings', 'SSLPort' ),
            'sslProxyServerName' => $global->hasVariable( 'SiteSettings', 'SSLProxyServerName' )
                ? (string)$global->variable( 'SiteSettings', 'SSLProxyServerName' ) : '',
            // The proxies whose forwarded headers count, as eZSys::trustedProxies()
            // has them, so the lookup works out scheme and host as the kernel does.
            'trustedProxies' => eZSys::trustedProxies(),
            'sessionCookie' => $cookies,
            // Only a files handler can be read before the kernel boots.
            'sessionSavePath' => ( $handler === 'files' && $path !== '' ) ? rtrim( $path, '/' ) : '',
            // 6.0.15: the PHP redis handler (phpredis) can be read before the kernel boots as well
            'sessionRedis' => ezpHttpCacheContract::redisSessionTarget( $handler, (string)ini_get( 'session.save_path' ) ),
            'formTokenSecret' => (string)$site->variable( 'HTMLForms', 'Secret' ),
            'formTokenIntention' => 'legacy',
            'maxAge' => (int)$ini->variable( 'HttpCacheSettings', 'MaxAge' ),
            'swr' => (int)$ini->variable( 'HttpCacheSettings', 'StaleWhileRevalidate' ),
            'clientSwr' => $ini->hasVariable( 'HttpCacheSettings', 'ClientStaleWhileRevalidate' )
                ? (int)$ini->variable( 'HttpCacheSettings', 'ClientStaleWhileRevalidate' ) : 0,
            'clientSie' => $ini->hasVariable( 'HttpCacheSettings', 'ClientStaleIfError' )
                ? (int)$ini->variable( 'HttpCacheSettings', 'ClientStaleIfError' ) : 0,
            'tagHeader' => ezpHttpCacheContract::tagHeaderName(
                $ini->hasVariable( 'HttpCacheSettings', 'TagHeader' ) ? $ini->variable( 'HttpCacheSettings', 'TagHeader' ) : '',
                $ini->hasVariable( 'HttpCacheSettings', 'ProxyHeaders' ) ? $ini->variable( 'HttpCacheSettings', 'ProxyHeaders' ) : '' ),
            // LiteSpeed's headers on the answers of this cache too (ezpHttpCacheContract::liteSpeedAnswerHeaders())
            'liteSpeed' => class_exists( 'ezpLiteSpeedCache' ) ? ezpLiteSpeedCache::contractConfig( $ini ) : array(),
            'apcu' => $ini->variable( 'HttpCacheSettings', 'APCu' ) === 'enabled',
            'maxBodySize' => (int)$ini->variable( 'HttpCacheSettings', 'MaxBodySize' ),
            'queryParameters' => array_values( array_filter( (array)$ini->variable( 'HttpCacheSettings', 'QueryStringParameters' ), 'strlen' ) ),
            // Who sees the debug bar, as eZDebug decides it: answered from their own entries with the bar of the
            // render that stored the page (ezpHttpCacheContract::debugViewer(), lookupDebug())
            'debug' => array(
                'output' => $site->variable( 'DebugSettings', 'DebugOutput' ) === 'enabled',
                'byIP' => $site->variable( 'DebugSettings', 'DebugByIP' ) === 'enabled',
                'ipList' => array_values( array_filter( (array)$site->variable( 'DebugSettings', 'DebugIPList' ), 'strlen' ) ),
                'byUser' => $site->variable( 'DebugSettings', 'DebugByUser' ) === 'enabled',
                'userIDs' => array_values( array_map( 'intval', array_filter( (array)( $site->hasVariable( 'DebugSettings', 'DebugUserIDList' )
                                                                                         ? $site->variable( 'DebugSettings', 'DebugUserIDList' ) : array() ), 'strlen' ) ) ),
                'clientIpHeader' => $site->hasVariable( 'HTTPHeaderSettings', 'ClientIpByCustomHTTPHeader' )
                    ? (string)$site->variable( 'HTTPHeaderSettings', 'ClientIpByCustomHTTPHeader' ) : '',
            ),
            // A cluster: purges reach the pages of every server (ezpHttpCacheContract::sharedStatePath())
            'sharedDir' => self::sharedStateDir( $ini ),
            // ... read through APCu for this many seconds (ezpHttpCacheContract::sharedState())
            'sharedStateCacheTime' => $ini->hasVariable( 'HttpCacheSettings', 'SharedStateCacheTime' )
                ? max( 0, (int)$ini->variable( 'HttpCacheSettings', 'SharedStateCacheTime' ) ) : 2,
            // Who is stored and answered: every permission context ('all'), or visitors who are not signed in
            // ('anonymous'; storeBypassReason(), ezpHttpCacheContract::lookup())
            'scope' => ezpHttpCacheContract::scopeOf( $ini->hasVariable( 'HttpCacheSettings', 'Scope' )
                ? $ini->variable( 'HttpCacheSettings', 'Scope' ) : ezpHttpCacheContract::SCOPE_ALL ),
        );
    }

    /**
     * Where the servers of a cluster share the purges of this cache: httpcache.ini [HttpCacheSettings] SharedStateDir
     * (a path, absolute or relative to the installation; "disabled": none), or by default, with the DFS cluster file
     * handler, the folder exphttpcache on its shared disk (file.ini [eZDFSClusteringSettings] MountPointPath). One
     * server (any other file handler): '' -- the state stays in the server's own cache folder, as before.
     *
     * @param eZINI|null $ini httpcache.ini
     * @return string
     */
    public static function sharedStateDir( $ini = null )
    {
        $ini = $ini instanceof eZINI ? $ini : eZINI::instance( 'httpcache.ini' );
        $setting = $ini->hasVariable( 'HttpCacheSettings', 'SharedStateDir' ) ? trim( (string)$ini->variable( 'HttpCacheSettings', 'SharedStateDir' ) ) : '';
        if ( $setting === 'disabled' )
            return '';
        $path = $setting;
        if ( $path === '' )
        {
            $file = eZINI::instance( 'file.ini' );
            if ( strcasecmp( (string)$file->variable( 'ClusteringSettings', 'FileHandler' ), 'eZDFSFileHandler' ) !== 0 )
                return '';
            $mount = $file->hasVariable( 'eZDFSClusteringSettings', 'MountPointPath' )
                ? trim( (string)$file->variable( 'eZDFSClusteringSettings', 'MountPointPath' ) ) : '';
            if ( $mount === '' )
                return '';
            $path = rtrim( $mount, '/' ) . '/exphttpcache';
        }
        if ( $path[0] !== '/' )
            $path = eZSys::rootDir() . '/' . $path;
        return rtrim( $path, '/' );
    }

    // ── Store ────────────────────────────────────────────────────────────

    /**
     * A module view keeps its page for the signed-in user who saw it (6.0.15): the page is stored for that user's
     * session alone (sessionContext()), never shared with another user or session, and the early exit and Velocity
     * answer that user's next request for the address from it. For views whose pages show the user's own data (their
     * work, notifications, form tokens of their session) and that purge their own tags when it changes.
     *
     * @param array $result the module result
     * @param string[] $tags purge tags of the page (lower-case letters and dashes, digits at the end: 'centre',
     *                       'centre-u14'); purgeTags() with one of them drops it on every server
     * @param int|null $maxAge seconds at most (never more than HttpCacheSettings MaxAge)
     * @return array the result, unchanged
     */
    public static function noteModuleView( array $result, array $tags = array(), $maxAge = null )
    {
        $user = class_exists( 'eZUser' ) ? eZUser::currentUser() : null;
        if ( !$user instanceof eZUser || !$user->isRegistered() )
            return $result;
        self::$view = array( 'result' => $result, 'viewMode' => 'module', 'private' => true,
                             'maxAge' => $maxAge !== null ? max( 1, (int)$maxAge ) : null );
        // forgetUser() purges this tag: a changed role or limitation drops every page kept for the user
        self::$extraTags[] = 'mu' . (int)$user->id();
        foreach ( $tags as $tag )
        {
            if ( is_string( $tag ) && preg_match( '/^[a-z-]+\d*$/', $tag ) )
                self::$extraTags[] = $tag;
        }
        return $result;
    }

    /**
     * The view noted for this request (noteContentView(), noteModuleView()), or null: for LiteSpeed's headers
     * (ezpLiteSpeedCache), which follow the same rules as this cache.
     *
     * @return array|null
     */
    public static function currentView()
    {
        return self::$view;
    }

    /** The purge tags of the page of this request: its view's and those the page added (addTags(), noteListing()). */
    public static function pageTags()
    {
        $tags = self::tags( self::$view['result'] ?? array() );
        return array_values( array_unique( array_merge( $tags, self::$extraTags ) ) );
    }

    /** Why the page of this request may not be kept by any shared cache, or null (uncacheableReason()). */
    public static function uncacheableReasonOf( $html )
    {
        return self::uncacheableReason( $html );
    }

    /** Whether a policy of the user depends on who they are (their pages are theirs alone). */
    public static function hasPerUserLimitationOf( eZUser $user )
    {
        return self::hasPerUserLimitation( $user );
    }

    /** Called from kernel/content/view.php with the view's $Result. */
    public static function noteContentView( $result, $viewMode )
    {
        if ( is_array( $result ) && isset( $result['node_id'] ) )
            self::$view = array( 'result' => $result, 'viewMode' => (string)$viewMode );
        return $result;
    }

    /**
     * response/preoutput: attach store() to response/output now, so it runs
     * after every listener registered at boot (ezformtoken above all), on the
     * page exactly as it is sent.
     */
    public static function preOutput( $templateResult )
    {
        if ( self::$view !== null && self::contract() )
            self::$storeListenerId = ezpEvent::getInstance()->attach( 'response/output', array( __CLASS__, 'store' ) );
        return $templateResult;
    }

    /** response/output: store the page if it may be stored. */
    public static function store( $html )
    {
        try
        {
            self::storeOrSay( $html );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            self::header( 'X-Exp-Cache', 'BYPASS (error)' );
        }
        return $html;
    }

    /**
     * The site.ini values eZSiteAccess::match() decides with, for
     * ezpHttpCacheContract::resolveSiteAccess(): the early exit and the web
     * server's process find the siteaccess from these before the kernel runs.
     * $site is to hold the settings without siteaccess overrides, as match()
     * reads them.
     *
     * @return array
     */
    private static function matchRules( eZINI $site )
    {
        $var = function ( $group, $name, $default = '' ) use ( $site ) {
            return $site->hasVariable( $group, $name ) ? $site->variable( $group, $name ) : $default;
        };
        $items = function ( $name ) use ( $site ) {
            if ( !$site->hasVariable( 'SiteAccessSettings', $name ) )
                return array();
            return array_values( array_filter( (array)$site->variableArray( 'SiteAccessSettings', $name ),
                                               function ( $item ) { return is_array( $item ) && count( $item ) >= 2; } ) );
        };
        $order = (string)$var( 'SiteAccessSettings', 'MatchOrder', 'none' );
        return array(
            'static' => (string)$var( 'SiteAccessSettings', 'StaticMatch' ),
            'default' => (string)$var( 'SiteSettings', 'DefaultAccess' ),
            'order' => $order === 'none' ? array( 'none' ) : (array)$site->variableArray( 'SiteAccessSettings', 'MatchOrder' ),
            'list' => array_values( (array)$var( 'SiteAccessSettings', 'AvailableSiteAccessList', array() ) ),
            'uriType' => (string)$var( 'SiteAccessSettings', 'URIMatchType' ),
            'uriElement' => (int)$var( 'SiteAccessSettings', 'URIMatchElement', 1 ),
            'uriMap' => $items( 'URIMatchMapItems' ),
            'hostType' => (string)$var( 'SiteAccessSettings', 'HostMatchType' ),
            'hostMap' => $items( 'HostMatchMapItems' ),
            'hostMethod' => (string)$var( 'SiteAccessSettings', 'HostMatchMethod', 'strict' ),
            'hostUri' => $items( 'HostUriMatchMapItems' ),
            // Where one of these applies, the browser's language may choose the siteaccess (or redirect), which
            // the early exit cannot know
            'defaultHostUri' => array_values( array_filter( $items( 'DefaultHostUriMatchMapItems' ),
                                                            function ( $item ) { return isset( $item[2] ) && trim( $item[2] ) !== ''; } ) ),
            'hostUriMethod' => (string)$var( 'SiteAccessSettings', 'HostUriMatchMethodDefault', 'strict' ),
        );
    }

    /** Stands for the debug bar in a page while it is prepared for the cache (debugBarOf()) */
    const DEBUG_BAR_MARK = "\0exp-debug-bar\0";

    /**
     * The debug bar of this response, when the page may be kept for a debug viewer with the bar beside it:
     * array( offset, bar html, served block of the bar ), or null. Only the Exp Debug bar (it marks how the page came
     * about), only for a visitor the contract knows as a debug viewer, and only once in the page, between the marks
     * eZDisplayResult() puts around it (expDebugBarReport::BAR_START, BAR_END).
     *
     * @param string $html
     * @param ezpHttpCacheContract $contract
     * @return array|null
     */
    private static function debugBarOf( $html, ezpHttpCacheContract $contract )
    {
        if ( !eZDebug::isDebugEnabled() || empty( $contract->config['debug']['output'] ) || !class_exists( 'expDebugBarReport' ) )
            return null;
        $html = (string)$html;
        $start = strpos( $html, expDebugBarReport::BAR_START );
        $end = $start === false ? false : strpos( $html, expDebugBarReport::BAR_END, $start );
        if ( $start === false || $end === false || strpos( $html, expDebugBarReport::BAR_START, $start + 1 ) !== false )
            return null;
        $bar = substr( $html, $start, $end + strlen( expDebugBarReport::BAR_END ) - $start );
        if ( strpos( $bar, expDebugBarReport::SERVED_START ) === false )
            return null;
        if ( !preg_match( '#<script type="application/json" id="exp-debug-data">(.*?)</script>#s', $bar, $m ) )
            return null;
        $data = json_decode( $m[1], true );
        if ( !is_array( $data ) || !isset( $data['served'] ) || !is_array( $data['served'] ) )
            return null;
        $served = $data['served'];
        $served['render_ms'] = isset( $data['summary']['time'] ) ? round( (float)$data['summary']['time'] * 1000, 1 ) : null;
        // the bar's forms (Cache tab) carry the form token of this session: put back as the visitor's when served
        if ( class_exists( 'ezxFormToken' ) && ezxFormToken::isEnabled() && session_id() !== '' )
            $served['form_token'] = ezxFormToken::getToken();
        return array( $start, $bar, $served );
    }

    /**
     * Why a page may not be stored, by the first checks storeOrSay() makes (pure), or null when these allow it; the
     * checks after it (host, scheme, query string, session) still apply. On a siteaccess that is not cached it
     * decides nothing: the later check says so, as before.
     *
     * Under Scope=anonymous a page rendered for a signed-in user, or for a request that carries the is_logged_in
     * cookie, is never stored, whatever else the page says (a cache_ttl that asks to keep it included): that is
     * checked first.
     *
     * @param array $in scope (ezpHttpCacheContract::SCOPE_*), cached (the siteaccess is cached), registered (the page
     *                  was rendered for a signed-in user), cookies (the request's), method, post (the request had a
     *                  POST body), result (the view's module result: cache_ttl, no_cache)
     * @return string|null the reason
     */
    public static function storeBypassReason( array $in )
    {
        if ( empty( $in['cached'] ) )
            return null;
        if ( ezpHttpCacheContract::scopeOf( $in['scope'] ?? '' ) === ezpHttpCacheContract::SCOPE_ANONYMOUS
             && ( !empty( $in['registered'] ) || ezpHttpCacheContract::signedInCookie( (array)( $in['cookies'] ?? array() ) ) ) )
            return ezpHttpCacheContract::SIGNED_IN_REASON;
        $method = $in['method'] ?? 'GET';
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return 'method';
        if ( !empty( $in['post'] ) )
            return 'post';
        // A template that keeps its page out of the view cache ({set-block
        // scope=global variable=cache_ttl}0{/set-block}) keeps it out of this one.
        $result = (array)( $in['result'] ?? array() );
        if ( !empty( $result['no_cache'] ) || ( isset( $result['cache_ttl'] ) && (int)$result['cache_ttl'] === 0 ) )
            return 'cache_ttl=0';
        return null;
    }

    private static function storeOrSay( $html )
    {
        $contract = self::contract();
        $siteaccess = $GLOBALS['eZCurrentAccess']['name'] ?? '';
        $user = eZUser::currentUser();
        $reason = self::storeBypassReason( array(
            'scope' => $contract ? $contract->scope() : ezpHttpCacheContract::SCOPE_ALL,
            'cached' => $contract && $contract->cachesSiteAccess( $siteaccess ),
            'registered' => $user instanceof eZUser && $user->isRegistered(),
            'cookies' => $_COOKIE,
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'post' => !empty( $_POST ),
            'result' => self::$view['result'] ?? array(),
        ) );
        if ( $reason !== null )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (' . $reason . ')' );
            // Scope=anonymous: the page of a signed-in visitor is theirs alone; no proxy or browser cache in front
            // may keep it either
            if ( $reason === ezpHttpCacheContract::SIGNED_IN_REASON )
                self::header( 'Cache-Control', 'private, no-store' );
            return;
        }
        // A page with the debug bar of a debug viewer: kept without the bar, the bar beside it (debugBarOf())
        $debugBar = $contract ? self::debugBarOf( $html, $contract ) : null;
        if ( $debugBar !== null )
            $html = substr_replace( $html, self::DEBUG_BAR_MARK, $debugBar[0], strlen( $debugBar[1] ) );
        $reason = self::uncacheableReason( $html );
        if ( $reason !== null )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (' . $reason . ')' );
            return;
        }
        if ( !$contract->cachesSiteAccess( $siteaccess ) )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (siteaccess not cached)' );
            return;
        }
        // The early exit and the web server find a page by the scheme, host
        // and siteaccess they work out before the kernel starts. Stored only
        // when those are the ones the kernel used for this page, so a lookup
        // can never hand out a page rendered for another host, scheme or
        // siteaccess -- at worst a page is not served early.
        list( $scheme, $originHost ) = $contract->requestOrigin( $_SERVER );
        if ( $originHost !== (string)eZSys::hostname() || $scheme !== ( eZSys::isSSLNow() ? 'https' : 'http' ) )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (scheme or host not known before the kernel)' );
            return;
        }
        $host = strtolower( preg_replace( '/:\d+$/', '', $originHost ) );
        if ( $contract->resolveSiteAccess( $originHost, eZSys::serverVariable( 'REQUEST_URI' ) ) !== $siteaccess )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (siteaccess not known before the kernel)' );
            return;
        }
        if ( !$contract->queryAllowed( eZSys::serverVariable( 'REQUEST_URI' ) ) )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (query string)' );
            return;
        }
        // (cache_ttl=0 and no_cache were checked first, storeBypassReason())
        // The expiry of the page (expCacheUntil): every {cache_until()} of this request -- the view, the pagelayout,
        // its layout blocks and cache-blocks -- and the view cache's expiry when the view was replayed from it, as
        // an absolute time. The time that is left is the page's lifetime here, never the view's original cache_ttl.
        $expires = class_exists( 'expCacheUntil' ) ? expCacheUntil::expires() : null;
        if ( $expires !== null && $expires <= time() )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (cache_until)' );
            return;
        }
        // The early exit finds the visitor by this cookie; if it names another,
        // signed-in visitors would be taken for anonymous ones.
        if ( session_name() !== ( $contract->config['sessionCookie'][$siteaccess] ?? null ) )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (session cookie name differs from contract)' );
            return;
        }

        if ( self::$sessionStorageDiffers && session_id() !== '' )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (session storage differs from contract)' );
            return;
        }
        $placeholders = array();
        $sessionID = session_id();
        $context = self::userContext( $contract, $user, $siteaccess );
        // a module view's page of a signed-in user is kept for that session alone (noteModuleView())
        $private = !empty( self::$view['private'] );
        if ( $private && ( !$user->isRegistered() || $sessionID === '' ) )
        {
            self::header( 'X-Exp-Cache', 'BYPASS (no session)' );
            return;
        }
        $pageContext = $private ? $contract->sessionContext( $user->id(), $sessionID, $siteaccess ) : $context;
        if ( $sessionID !== '' && class_exists( 'ezxFormToken' ) && ezxFormToken::isEnabled() )
            $placeholders['form_token'] = ezxFormToken::getToken();

        list( $body, $offsets ) = ezpHttpCacheContract::extractPlaceholders( $html, $placeholders );
        $entryContext = $pageContext;
        $barOffset = null;
        if ( $debugBar !== null )
        {
            // the bar comes out of the body; the viewer's entries are their own
            $barOffset = strpos( $body, self::DEBUG_BAR_MARK );
            if ( $barOffset === false )
            {
                self::header( 'X-Exp-Cache', 'BYPASS (debug bar not found)' );
                return;
            }
            $body = substr_replace( $body, '', $barOffset, strlen( self::DEBUG_BAR_MARK ) );
            // a placeholder right before the bar and one right after it end up at the same offset: the report says
            // how many come before it
            $before = 0;
            foreach ( $offsets as $i => $o )
            {
                if ( $o[0] > $barOffset )
                    $offsets[$i][0] -= strlen( self::DEBUG_BAR_MARK );
                else
                    $before++;
            }
            $entryContext = $contract->debugContext( $pageContext, $user->id() );
        }
        $tags = array_values( array_unique( array_merge( self::tags( self::$view['result'] ), self::$extraTags ) ) );
        $key = $contract->entryKey( $scheme, $host, $siteaccess, eZSys::serverVariable( 'REQUEST_URI' ), $entryContext );
        // The security headers go with the page: an answer from this cache is
        // assembled without the kernel (Velocity asks the contract directly),
        // so a page kept with Content-Type alone was served without them. The
        // key carries the scheme, so an HTTPS-only header never reaches HTTP.
        $headers = array( 'Content-Type' => 'text/html; charset=utf-8' );
        if ( method_exists( 'ezpKernelWeb', 'securityHeaders' ) )
            $headers += ezpKernelWeb::securityHeaders();
        // Headers an extension decides per page (a content licence, for
        // example) are kept with the page as well, so an answer from this
        // cache carries them like the page the kernel rendered.
        $filtered = ezpEvent::getInstance()->filter( 'httpcache/store/headers', $headers );
        if ( is_array( $filtered ) )
            $headers = $filtered;
        // An answer from this cache names the expiry as the rendered page did (without the template, which only the
        // debug output shows)
        if ( $expires !== null )
            $headers[expCacheUntil::HEADER] = expCacheUntil::headerValue( $expires );
        $meta = $contract->storeEntry( $key, 200, $headers, $body, $tags, $offsets, $private ? self::$view['maxAge'] : null, $expires );
        if ( $debugBar !== null && is_array( $meta ) )
            $contract->storeDebugReport( $key, $meta, $barOffset, $debugBar[1], $debugBar[2], $user->id(), $before );
        if ( $user->isRegistered() )
            $contract->storeRecord( $user->id(), $context );

        // The page just stored for every anonymous visitor is sent as the next answer from the cache will be (public,
        // max-age, ETag), not with the kernel's no-cache: a proxy or browser in front kept the first copy of each page
        // with no-cache, and repeated it as such for as long as it kept it
        if ( is_array( $meta ) && !$private && !$user->isRegistered() && $sessionID === '' && $debugBar === null
             && !$placeholders )
        {
            foreach ( self::sharedAnswerHeaders( $meta, null, $contract->clientStale() ) as $name => $value )
                self::header( $name, $value );
            if ( !headers_sent() )
            {
                header_remove( 'Expires' );
                header_remove( 'Pragma' );
            }
        }

        $lookup = $GLOBALS['EXP_HTTPCACHE_LOOKUP'] ?? '';
        self::header( 'X-Exp-Cache', 'MISS' . ( $lookup !== '' ? ' (' . $lookup . ')' : '' ) );
        // The purge tags, in one header and only when TagHeader names one: the
        // same method the answer from the cache (HIT) uses.
        foreach ( $contract->tagHeaders( $tags ) as $name => $value )
            self::header( $name, $value );
    }

    /**
     * The caching headers of a page stored for the anonymous context, the same as ezpHttpCacheContract::lookup()
     * sends with an answer from it to a visitor without a session: the ETag of the entry (no user record, no
     * placeholder values) and a public max-age (HIT_MAX_AGE, or less when the page expires sooner), with the
     * stale-while-revalidate and stale-if-error windows the installation asks for (ezpHttpCacheContract::publicCacheControl()).
     *
     * @param array $meta the entry ezpHttpCacheContract::storeEntry() returned
     * @param int|null $now
     * @param int[] $stale [stale-while-revalidate, stale-if-error] (ezpHttpCacheContract::clientStale())
     * @return array header name => value
     */
    public static function sharedAnswerHeaders( array $meta, $now = null, array $stale = array( 0, 0 ) )
    {
        return array(
            'Cache-Control' => ezpHttpCacheContract::publicCacheControl( $meta, $now, $stale ),
            'ETag' => '"' . sha1( (string)$meta['etag'] ) . '"',
            'Vary' => 'Accept-Encoding, Cookie',
        );
    }

    /**
     * Whether a server's session storage differs from the one the contract was written with: a files path, or a
     * redis target (host, port, prefix, database). A contract written for redis sessions has an empty path, so
     * comparing the paths alone let a server with files sessions write its own over it, and the next one with redis
     * write it back: the early exit then looked for the sessions of signed-in visitors in the wrong place and took
     * them for anonymous ones. A contract with neither (no session storage known) is never kept against a server.
     *
     * @param array $existing the configuration of the contract on disk
     * @param array $config the configuration of this server
     * @return bool
     */
    public static function storageDiffers( array $existing, array $config )
    {
        $storage = function ( array $c )
        {
            return array( (string)( $c['sessionSavePath'] ?? '' ), $c['sessionRedis'] ?? null );
        };
        $known = $storage( $existing );
        if ( $known === array( '', null ) )
            return false;
        return $known !== $storage( $config );
    }

    /** Why this response may not be stored, or null when it may. */
    private static function uncacheableReason( $html )
    {
        // HEAD renders the same page as GET (the web server leaves the body out) and the early exit already answers
        // a HEAD from a page a GET stored. Not storing it meant that a load balancer's "HEAD /" health check, every
        // few seconds, rendered the whole front page again each time once its entry had expired.
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ( $method !== 'GET' && $method !== 'HEAD' )
            return 'method';
        if ( !empty( $_POST ) )
            return 'post';
        $code = http_response_code();
        if ( $code !== false && $code !== 200 )
            return 'status ' . $code;
        if ( !is_string( $html ) || $html === '' )
            return 'empty';
        // In maintenance, a page is rendered only for a visitor let through (the setup wizard's browser, an
        // allowed address or path), from a database that may be half built: kept, it went to everybody after
        if ( class_exists( 'expMaintenance' ) && expMaintenance::state( eZSys::rootDir() ) !== false )
            return 'maintenance';
        // The page carries the debug report of this request (the Exp Debug bar or the classic report): its
        // timings, queries and messages, and the viewer's own settings such as the panel height, belong to this
        // request and this viewer. Stored, every later request of the same context got the old report and the
        // old panel height, and a report shown by IP went to everybody sharing the anonymous context.
        if ( preg_match( '/<div id=["\']debug["\'][\s>]/', $html ) )
            return 'debug report';
        // request-shield in front marked the request as not for a cache (a made-up parameter or path,
        // a method): answered, never stored -- random addresses cannot fill the cache.
        if ( ( $_SERVER['REQUEST_SHIELD'] ?? '' ) === 'allow-uncached' )
            return 'request-shield: not for a cache';
        // A request rule decided, or could decide another request for this
        // page otherwise (ezpRequestRuleKernel::keepOutOfSharedCaches())
        // A page kept for one session alone (noteModuleView()) is not shared, so a rule that only could decide
        // otherwise for another request (a condition on the address, the user, a header) does not keep it out; a rule
        // that decided this request still does
        if ( !empty( $GLOBALS['ezpRequestRuleNoStore'] )
             && !( !empty( self::$view['private'] ) && empty( $GLOBALS['ezpRequestRuleDecision'] ) ) )
            return 'request rule';
        // The siteaccess was chosen by the browser's languages (DefaultHostUriMatchMapItems); the cache keys an
        // address, not a language
        if ( !empty( $GLOBALS['eZCurrentAccess']['vary'] ) )
            return 'varies by ' . $GLOBALS['eZCurrentAccess']['vary'];
        // The page was rendered with the user's own interface choices (expUISwitch: another interface language,
        // ...); the role context it would be kept for is shared with users who did not choose them
        if ( !empty( $GLOBALS['expUISwitchVariantKey'] ) )
            return 'ui switch';
        foreach ( headers_list() as $h )
        {
            // A cookie set for this response belongs to this visitor alone,
            // except the session and login-state cookies every page carries.
            if ( stripos( $h, 'Set-Cookie:' ) === 0
                && !preg_match( '/^Set-Cookie:\s*(eZSESSID[0-9a-f]*|is_logged_in)=/i', $h ) )
                return 'sets a cookie';
        }
        return null;
    }

    /**
     * The permission context of a user: shared by everyone with the same
     * roles and assignment limitations, private to the user when a policy
     * depends on who they are, the anonymous one for the anonymous user.
     */
    private static function userContext( ezpHttpCacheContract $contract, eZUser $user, $siteaccess )
    {
        if ( !$user->isRegistered() )
            return $contract->anonymousContext( $siteaccess );
        if ( self::hasPerUserLimitation( $user ) )
            return $contract->privateContext( $user->id(), $siteaccess );
        return $contract->roleContext( $user->roleIDList(), $user->limitValueList(), $siteaccess );
    }

    /**
     * Called when a user signs in (eZUser::setCurrentlyLoggedInUser()): writes
     * the record that tells the early exit and Velocity which pages are theirs,
     * so the first cached page after signing in is served, not rendered.
     */
    public static function noteLogin( $user )
    {
        if ( class_exists( 'ezpLiteSpeedCache' ) )
            ezpLiteSpeedCache::noteLogin( $user );
        try
        {
            if ( !( $user instanceof eZUser ) || !$user->isRegistered() )
                return;
            $contract = self::contract();
            $siteaccess = $GLOBALS['eZCurrentAccess']['name'] ?? '';
            if ( !$contract || self::$sessionStorageDiffers || !$contract->cachesSiteAccess( $siteaccess )
                 || $contract->scope() === ezpHttpCacheContract::SCOPE_ANONYMOUS )
                return;
            $contract->storeRecord( $user->id(), self::userContext( $contract, $user, $siteaccess ) );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
    }

    private static function hasPerUserLimitation( eZUser $user )
    {
        $access = $user->hasAccessTo( 'content', 'read' );
        if ( ( $access['accessWord'] ?? '' ) !== 'limited' )
            return false;
        foreach ( (array)( $access['policies'] ?? array() ) as $limitations )
        {
            foreach ( array_keys( (array)$limitations ) as $identifier )
            {
                if ( in_array( $identifier, ezpHttpCacheContract::PER_USER_LIMITATIONS, true ) )
                    return true;
            }
        }
        return false;
    }

    /** Ibexa-style tags for a content view result. */
    public static function tags( array $result )
    {
        $info = $result['content_info'] ?? array();
        $tags = array( 'ez-all' );
        if ( isset( $info['object_id'] ) ) $tags[] = 'c' . (int)$info['object_id'];
        if ( isset( $info['class_id'] ) ) $tags[] = 'ct' . (int)$info['class_id'];
        if ( isset( $result['node_id'] ) ) $tags[] = 'l' . (int)$result['node_id'];
        if ( isset( $info['main_node_id'] ) ) $tags[] = 'l' . (int)$info['main_node_id'];
        if ( isset( $info['parent_node_id'] ) ) $tags[] = 'pl' . (int)$info['parent_node_id'];
        if ( isset( $result['section_id'] ) ) $tags[] = 's' . (int)$result['section_id'];
        foreach ( (array)( $result['path'] ?? array() ) as $step )
        {
            if ( !empty( $step['node_id'] ) )
                $tags[] = 'p' . (int)$step['node_id'];
        }
        return array_values( array_unique( $tags ) );
    }

    private static function header( $name, $value )
    {
        if ( !headers_sent() )
            header( $name . ': ' . $value );
    }

    // ── Purge ────────────────────────────────────────────────────────────

    /**
     * content/cache: the node list Smart View Cache Clear computed (and the
     * objects). Purges the location and parent-location tags of each node and
     * the content tag of each object, so exactly the pages the view cache
     * clears are refetched.
     */
    /**
     * Forgets everything of the request before (expKernelServiceScope's request reset 'httpcache', at the start of
     * every web request): the view and its private flag, the tags its page added (the signed-in user's "mu<id>"
     * among them), the contract read then, the session storage verdict and the store() listener. A persistent
     * worker (Velocity) keeps the statics of a class from one request to the next; registerListeners() cleared them
     * only when the cache's listeners were registered for the request, so a request that did not register them
     * could store or key a page with the state of the request before, another user's or another session's.
     */
    public static function resetRequest()
    {
        self::$view = null;
        self::$contract = null;
        self::$sessionStorageDiffers = false;
        self::$extraTags = array();
        self::$active = false;
        if ( class_exists( 'ezpLiteSpeedCache' ) )
            ezpLiteSpeedCache::resetRequest();
        if ( self::$storeListenerId !== null && class_exists( 'ezpEvent', false ) )
            ezpEvent::getInstance()->detach( 'response/output', self::$storeListenerId );
        self::$storeListenerId = null;
    }

    /**
     * Attaches every listener of a web request; called by
     * ezpEvent::registerEventListeners() only while the cache is enabled.
     */
    public static function registerListeners( ezpEvent $events )
    {
        // A new request. Under a persistent worker (Velocity) the statics
        // outlive the last one: a kept contract would key pages with the state
        // it read then (an old generation, which nothing looks up), and a kept
        // view could have this request store the previous page.
        self::$view = null;
        self::$contract = null;
        self::$sessionStorageDiffers = false;
        self::$extraTags = array();
        self::$active = true;
        // store() is attached per request (preOutput()); a persistent worker
        // would otherwise keep every earlier one and store each page again.
        if ( self::$storeListenerId !== null )
            $events->detach( 'response/output', self::$storeListenerId );
        self::$storeListenerId = null;
        $events->attach( 'request/input', array( __CLASS__, 'requestInput' ) );
        $events->attach( 'response/preoutput', array( __CLASS__, 'preOutput' ) );
        self::registerPurgeListeners( $events );
    }

    /**
     * Attaches the purge listeners at runtime, for scripts (eZScript), where the
     * site.ini [Event] listeners are not registered.
     */
    public static function registerPurgeListeners( ?ezpEvent $events = null )
    {
        if ( eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'Enabled' ) !== 'enabled' )
            return;
        $events = $events ?: ezpEvent::getInstance();
        $events->attach( 'content/cache', 'ezpHttpCacheListener::purgeNodes' );
        $events->attach( 'content/cache/all', 'ezpHttpCacheListener::purgeAll' );
        $events->attach( 'user/cache/all', 'ezpHttpCacheListener::purgeAll' );
    }

    /**
     * request/input: a change made in the layout editor (any module named
     * explayouts*, its JSON API included) changes pages without a content
     * event, so a successful write request there purges every page.
     */
    public static function requestInput( $uri )
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ( $method === 'GET' || $method === 'HEAD' || !( $uri instanceof eZURI ) )
            return;
        if ( strncmp( (string)$uri->element( 0 ), 'explayouts', 10 ) !== 0 )
            return;
        register_shutdown_function( function () {
            $code = http_response_code();
            if ( $code === false || $code < 400 )
                self::purgeTags( array( 'ez-all' ) );
        } );
    }

    /**
     * Whole pages include what the view cache never held (the pagelayout's
     * menus, layout blocks with queries), which the tags of a change cannot
     * name yet. So by default any content change purges every page
     * (httpcache.ini ContentChangePurges=all); "tags" purges only pages
     * tagged with the changed objects, nodes and parents.
     */
    public static function purgeNodes( $nodeList = array(), $objectList = array() )
    {
        $contract = self::contract();
        if ( !$contract )
            return;
        if ( eZINI::instance( 'httpcache.ini' )->variable( 'HttpCacheSettings', 'ContentChangePurges' ) !== 'tags' )
        {
            $contract->purgeTags( array( 'ez-all' ) );
            return;
        }
        // The tags Ibexa's HTTP cache purges (AbstractSubscriber: getLocationTags(), getContentTags()):
        // each node's location, its children's lists and the pages relating to it; each object's content
        // and the pages relating to it. Only this cache's own entries are purged (nothing is sent to a
        // proxy); no page of the kernel carries r or rl, an extension may (addTags()).
        $tags = array();
        foreach ( (array)$nodeList as $n )
        {
            $tags[] = 'l' . (int)$n;
            $tags[] = 'pl' . (int)$n;
            $tags[] = 'rl' . (int)$n;
        }
        foreach ( (array)$objectList as $o )
        {
            $tags[] = 'c' . (int)$o;
            $tags[] = 'r' . (int)$o;
        }
        // Blocks that run queries may show anything that changed.
        $tags[] = 'dq';
        $contract->purgeTags( array_values( array_unique( $tags ) ) );
    }

    /**
     * A user's cached permissions were dropped (roles or group membership
     * changed): drop their context record too, or their next hit would be
     * served from the context they no longer have.
     */
    public static function forgetUser( $userID )
    {
        $contract = self::contract();
        if ( $contract )
        {
            $contract->deleteRecord( $userID );
            // the module view pages kept for the user's sessions (noteModuleView())
            $contract->purgeTags( array( 'mu' . (int)$userID ) );
        }
    }

    /** content/cache/all, user/cache/all: everything, and every context. */
    /**
     * Tags for what the page being rendered shows beyond its own content --
     * layout blocks listing other objects call this -- so a change to those
     * purges the page too (httpcache.ini ContentChangePurges=tags).
     */
    public static function addTags( array $tags )
    {
        if ( !self::$active )
            return;
        foreach ( $tags as $tag )
        {
            if ( is_string( $tag ) && preg_match( '/^[a-z-]+\d*$/', $tag ) )
                self::$extraTags[] = $tag;
        }
    }

    /**
     * A template listed nodes (fetch content list, tree, list_count,
     * tree_count -- the pagelayout's menus among them). A one-level list of a
     * parent's children is purged by pl<parent>, which every change to one of
     * them purges; anything deeper can change with any content ("dq").
     */
    public static function noteListing( $parentNodeID, $depth, $depthOperator )
    {
        if ( !self::$active )
            return;
        $oneLevel = ( $depth === false || $depth === null || (int)$depth === 1 )
                 && in_array( $depthOperator, array( false, null, 'eq', 'le' ), true );
        if ( $oneLevel && is_numeric( $parentNodeID ) )
            self::$extraTags[] = 'pl' . (int)$parentNodeID;
        else
            self::$extraTags[] = 'dq';
    }

    public static function purgeTags( array $tags )
    {
        $contract = self::contract();
        if ( $contract )
            $contract->purgeTags( $tags );
    }

    public static function purgeAll()
    {
        $contract = self::contract();
        if ( $contract )
            $contract->bumpGeneration();
    }
}
