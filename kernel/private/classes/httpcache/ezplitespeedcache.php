<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package kernel
 */

/**
 * LiteSpeed Cache (LSCache) in front of Exponential: OpenLiteSpeed and LiteSpeed Enterprise.
 *
 * LSCache keeps a page only when the application says so, in response headers the server reads and removes
 * before the answer leaves it (https://docs.litespeedtech.com/lscache/devguide/controls/):
 *
 *   X-LiteSpeed-Cache-Control  public,max-age=<n> | private,max-age=<n> | no-cache
 *   X-LiteSpeed-Tag            the page's purge tags, comma-separated, with the installation's prefix
 *   X-LiteSpeed-Vary           cookie=<name> (role-based vary for signed-in users, SignedIn=vary)
 *   X-LiteSpeed-Purge          private,* (a signed-in user's own private pages, after their own POST)
 *
 * This class decides those headers with the same rules as the kernel's own HTTP cache (ezpHttpCacheListener): a
 * content view that the kernel would keep for every anonymous visitor goes out public for 300 seconds (the
 * kernel's own HIT max-age, ezpHttpCacheContract::HIT_MAX_AGE), never longer than the page's own expiry
 * ({cache_until()}); anything else -- POST, an error, a page that sets a cookie, the debug report, a siteaccess
 * that is not cached (the admin), an edit view -- goes out no-cache. A page of a signed-in user is, by
 * [LiteSpeedSettings] SignedIn: kept for that user alone in LSCache's private cache (private, the default, two
 * minutes), shared between users of the same roles (vary), or never kept (bypass).
 *
 * The headers are the same under every runtime that answers through LiteSpeed: LSAPI PHP, PHP-FPM or Exponential
 * Velocity behind LiteSpeed as a proxy. The answers of the kernel's own cache (early exit, Velocity's parent) carry
 * them too (ezpHttpCacheContract::liteSpeedAnswerHeaders()), so LSCache keeps those as it keeps a rendered page.
 *
 * Purges on a content change are sent by the extension exp_proxy_purge (its LiteSpeed driver), with the same tags
 * and prefix (tagPrefix()).
 *
 * Off by default (Enabled=auto switches it on only when PHP runs under LiteSpeed). A kill switch
 * (kill()/killed(), a file in var/) stops every cache header at once on every runtime: each answer then says
 * no-cache.
 */
class ezpLiteSpeedCache
{
    /**
     * The cookie LSCache keys its public copies on by itself (OpenLiteSpeed 1.9.6 and Enterprise, without any server
     * rule): a signed-in visitor carries it from the sign-in on, so a page kept for anonymous visitors is never
     * their answer. Its value is "signed-in" (SignedIn=private, bypass) or the role value (SignedIn=vary).
     * X-LiteSpeed-Vary: cookie=<name> did not vary the cache on OpenLiteSpeed 1.9.6 (tested), so no other name is used.
     */
    const VARY_COOKIE = '_lscache_vary';

    /** Tracking parameters that never make a page uncacheable (LiteSpeed drops them from its cache key). */
    const TRACKING_PARAMETERS = '/^(utm_[a-z_]+|gclid|fbclid|msclkid|mc_[a-z_]+|_ga|_gl)$/i';

    /** @var bool headers decided for this request (a persistent worker resets it per request) */
    private static $decided = false;

    // ── Settings ─────────────────────────────────────────────────────────

    /**
     * httpcache.ini [LiteSpeedSettings], with defaults (pure apart from reading the INI).
     *
     * @return array
     */
    public static function settings( $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'httpcache.ini' );
        $get = function ( $name, $default ) use ( $ini ) {
            return $ini->hasVariable( 'LiteSpeedSettings', $name ) ? $ini->variable( 'LiteSpeedSettings', $name ) : $default;
        };
        $cached = array_values( array_filter( (array)$get( 'CachedSiteAccesses', array() ), 'strlen' ) );
        if ( !$cached && $ini->hasVariable( 'HttpCacheSettings', 'CachedSiteAccesses' ) )
            $cached = array_values( array_filter( (array)$ini->variable( 'HttpCacheSettings', 'CachedSiteAccesses' ), 'strlen' ) );
        $signedIn = strtolower( (string)$get( 'SignedIn', 'private' ) );
        return array(
            'enabled' => strtolower( (string)$get( 'Enabled', 'disabled' ) ),
            'signedIn' => in_array( $signedIn, array( 'private', 'bypass', 'vary' ), true ) ? $signedIn : 'private',
            'publicMaxAge' => max( 0, (int)$get( 'PublicMaxAge', ezpHttpCacheContract::HIT_MAX_AGE ) ),
            'privateMaxAge' => max( 0, (int)$get( 'PrivateMaxAge', 120 ) ),
            'tagPrefix' => (string)$get( 'TagPrefix', 'auto' ),
            'siteaccesses' => $cached,
            'purgeOwnPrivate' => strtolower( (string)$get( 'PurgeOwnPrivate', 'enabled' ) ) !== 'disabled',
            // LSCache does not key on X-Forwarded-Proto (tested): behind a front proxy that ends TLS, an HTTP and an
            // HTTPS answer would share one copy. Public copies are made for these schemes only.
            'schemes' => array_values( array_filter( array_map( 'strtolower', (array)$get( 'PublicSchemes', array( 'https' ) ) ), 'strlen' ) ),
            'queryParameters' => $ini->hasVariable( 'HttpCacheSettings', 'QueryStringParameters' )
                ? array_values( array_filter( (array)$ini->variable( 'HttpCacheSettings', 'QueryStringParameters' ), 'strlen' ) ) : array(),
        );
    }

    /**
     * Whether PHP answers through LiteSpeed (pure): LSAPI (PHP_SAPI litespeed), LiteSpeed's SERVER_SOFTWARE, or
     * the LSWS environment of LiteSpeed's PHP. A runtime behind LiteSpeed as a proxy (PHP-FPM, Velocity) cannot
     * tell and needs Enabled=enabled.
     */
    public static function detected( array $server, $sapi = PHP_SAPI )
    {
        if ( $sapi === 'litespeed' )
            return true;
        if ( stripos( (string)( $server['SERVER_SOFTWARE'] ?? '' ), 'litespeed' ) !== false )
            return true;
        return !empty( $server['LSWS_EDITION'] ) || !empty( $server['LSAPI_CHILDREN'] );
    }

    /** Whether this request gets LiteSpeed's headers: Enabled=enabled, or auto under LiteSpeed. */
    public static function active( ?array $settings = null, ?array $server = null )
    {
        $settings = $settings ?: self::settings();
        if ( $settings['enabled'] === 'enabled' )
            return true;
        return $settings['enabled'] === 'auto' && self::detected( $server ?? $_SERVER );
    }

    // ── A new installation ───────────────────────────────────────────────

    /**
     * Whether a new installation is made under LiteSpeed: the setup wizard's own request (detected()), or, for the
     * kickstarter and exp:install on the command line, the environment variable EXP_INSTALL_LITESPEED=1.
     */
    public static function installDetected( array $server, array $env, $sapi = PHP_SAPI )
    {
        if ( self::detected( $server, $sapi ) )
            return true;
        return in_array( strtolower( (string)( $env['EXP_INSTALL_LITESPEED'] ?? '' ) ), array( '1', 'yes', 'true', 'enabled' ), true );
    }

    /**
     * The settings a new installation under LiteSpeed gets (pure), as file => group => name => value for
     * settings/override: the kernel's LiteSpeed headers (Enabled=auto, so they stop by themselves on any other server)
     * with the tag header LiteSpeed reads, and exp_proxy_purge switched on with its LiteSpeed driver, which purges with
     * the header of the publish's own response (nothing else to configure) and over HTTP from cron parts with the
     * token in $tokenFile.
     *
     * @param string $siteURL the public site's address, with or without scheme
     * @param string $siteaccess the public siteaccess
     * @param string $tokenFile path of the purge token file (mode 0600)
     * @return array
     */
    public static function installSettings( $siteURL, $siteaccess, $tokenFile )
    {
        $url = rtrim( trim( (string)$siteURL ), '/' );
        if ( $url !== '' && !preg_match( '#^https?://#i', $url ) )
            $url = 'https://' . $url;
        // only the host: the site's URLs are purged from its root
        $host = $url !== '' ? parse_url( $url, PHP_URL_HOST ) : '';
        return array(
            'httpcache.ini' => array(
                'HttpCacheSettings' => array( 'TagHeader' => 'X-LiteSpeed-Tag' ),
                'LiteSpeedSettings' => array( 'Enabled' => 'auto', 'CachedSiteAccesses' => array( (string)$siteaccess ) ),
            ),
            'exp_proxy_purge.ini' => array(
                'GeneralSettings' => array( 'Enabled' => 'enabled', 'Drivers' => array( 'litespeed' ),
                                            'SiteUrls' => $host ? array( ( parse_url( $url, PHP_URL_SCHEME ) ?: 'https' ) . '://' . $host ) : array() ),
                'Driver_litespeed' => array( 'Type' => 'litespeed', 'Delivery' => 'header', 'TokenFile' => (string)$tokenFile ),
            ),
        );
    }

    /**
     * Writes installSettings() to settings/override and the token file (a new random token, mode 0600), when the
     * installation is made under LiteSpeed (installDetected()). Nothing is written otherwise, so an installation
     * anywhere else is unchanged. Called by the setup wizard's site creation (and with it the kickstarter).
     *
     * @return bool whether LiteSpeed was set up
     */
    public static function setUpNewInstallation( $siteURL, $siteaccess, $root = '.' )
    {
        if ( !self::installDetected( $_SERVER, getenv() ?: array() ) )
            return false;
        $root = rtrim( (string)$root, '/' );
        // in settings/override, which the web server never serves, never in var/
        $tokenFile = $root . '/settings/override/litespeed-purge.token';
        if ( !is_file( $tokenFile ) )
        {
            if ( @file_put_contents( $tokenFile, bin2hex( random_bytes( 32 ) ) . "\n" ) === false )
                return false;
            @chmod( $tokenFile, eZFile::fileMode( 0600 ) );
        }
        foreach ( self::installSettings( $siteURL, $siteaccess, realpath( $tokenFile ) ?: $tokenFile ) as $file => $groups )
        {
            $ini = eZINI::instance( $file, $root . '/settings/override', null, null, false, true );
            foreach ( $groups as $group => $values )
            {
                foreach ( $values as $name => $value )
                    $ini->setVariable( $group, $name, $value );
            }
            $ini->save( false, '.append.php', false, true, $root . '/settings/override' );
        }
        eZDebug::writeNotice( 'LiteSpeed detected: LSCache headers (auto) and the exp_proxy_purge LiteSpeed driver set up', __METHOD__ );
        return true;
    }

    // ── Kill switch ──────────────────────────────────────────────────────

    /**
     * The kill switch file: var/<site>/litespeed.off (outside the cache, which a cache clear empties), as an absolute
     * path, since the early exit reads it before the kernel has a working directory of its own.
     */
    public static function killFile()
    {
        $var = rtrim( (string)eZSys::varDirectory(), '/' );
        if ( $var === '' || $var[0] !== '/' )
            $var = rtrim( (string)eZSys::rootDir(), '/' ) . '/' . $var;
        return $var . '/litespeed.off';
    }

    /**
     * What the contract of the kernel's HTTP cache keeps of these settings, for the answers it gives before the
     * kernel runs (ezpHttpCacheContract::liteSpeedAnswerHeaders()).
     *
     * @return array
     */
    public static function contractConfig( $ini = null )
    {
        $settings = self::settings( $ini );
        return array(
            'enabled' => $settings['enabled'],
            'publicMaxAge' => $settings['publicMaxAge'],
            'signedIn' => $settings['signedIn'],
            'prefix' => self::tagPrefix( $settings ),
            'killFile' => self::killFile(),
        );
    }

    public static function killed( $file = null )
    {
        return is_file( $file ?? self::killFile() );
    }

    /**
     * Switches the kill switch on (every answer no-cache from now on, on every runtime) or off. The caller purges
     * what LSCache holds (exp_proxy_purge: X-LiteSpeed-Purge: *).
     *
     * @param bool $on
     * @param string $reason kept in the file, shown by the status page
     * @return bool
     */
    public static function kill( $on, $reason = '' )
    {
        $file = self::killFile();
        if ( !$on )
            return !is_file( $file ) || @unlink( $file );
        $line = date( 'c' ) . ' ' . preg_replace( '/[\r\n]+/', ' ', (string)$reason ) . "\n";
        return @file_put_contents( $file, $line ) !== false;
    }

    /** Why the kill switch is on ('' when off). */
    public static function killReason()
    {
        $file = self::killFile();
        return is_file( $file ) ? trim( (string)@file_get_contents( $file ) ) : '';
    }

    // ── Tags ─────────────────────────────────────────────────────────────

    /**
     * The prefix of every tag of this installation (TagPrefix): auto is "e" and six hexadecimal digits of the
     * installation's root path, then "_", so installations sharing one LiteSpeed vhost never purge each other's
     * pages; none for no prefix; or a value of its own (letters, digits, "_", "-", ".").
     */
    public static function tagPrefix( ?array $settings = null )
    {
        $settings = $settings ?: self::settings();
        $value = trim( (string)$settings['tagPrefix'] );
        if ( strtolower( $value ) === 'none' )
            return '';
        if ( $value === '' || strtolower( $value ) === 'auto' )
            return 'e' . substr( md5( rtrim( (string)eZSys::rootDir(), '/' ) ), 0, 6 ) . '_';
        return preg_match( '/^[A-Za-z0-9_.-]{1,16}$/', $value ) ? $value : '';
    }

    /**
     * The value of X-LiteSpeed-Tag (pure): the tags with the prefix, comma-separated (LiteSpeed's separator; a tag
     * holds no space, comma or quote), ez-all always among them.
     *
     * @param string[] $tags
     * @param string $prefix
     * @return string
     */
    public static function tagValue( array $tags, $prefix )
    {
        $out = array();
        foreach ( array_merge( array( 'ez-all' ), $tags ) as $tag )
        {
            if ( is_string( $tag ) && preg_match( '/^[A-Za-z0-9_.-]+$/', $tag ) )
                $out[$prefix . $tag] = true;
        }
        return implode( ',', array_keys( $out ) );
    }

    // ── The decision ─────────────────────────────────────────────────────

    /**
     * The LiteSpeed headers of an answer (pure).
     *
     * @param array $in killed, method, status, cachedSiteAccess, view (a content or module view was noted), private
     *                  (a module view kept for one user), bypass (a reason the kernel's cache would not keep the page,
     *                  or null), setCookie, registered, session (an anonymous visitor with a session), query (the
     *                  request has a query parameter the cache does not allow), maxAge (seconds left of the page's
     *                  own expiry, or null), tags, prefix, vary (the role value of a signed-in user, SignedIn=vary)
     * @param array $settings settings()
     * @return array header name => value
     */
    public static function decide( array $in, array $settings )
    {
        $noCache = array( 'X-LiteSpeed-Cache-Control' => 'no-cache' );
        $method = strtoupper( (string)( $in['method'] ?? 'GET' ) );
        $registered = !empty( $in['registered'] );
        if ( !empty( $in['killed'] ) )
            return $noCache;
        if ( $method !== 'GET' && $method !== 'HEAD' )
        {
            // A signed-in user's own action: the pages kept for them alone may show what it changed
            if ( ( $registered || !empty( $in['session'] ) ) && $settings['purgeOwnPrivate'] )
                $noCache['X-LiteSpeed-Purge'] = 'private,*';
            return $noCache;
        }
        if ( isset( $in['scheme'], $settings['schemes'] ) && $settings['schemes'] && !in_array( $in['scheme'], $settings['schemes'], true ) )
            return $noCache;
        if ( (int)( $in['status'] ?? 200 ) !== 200 || empty( $in['cachedSiteAccess'] ) || empty( $in['view'] )
             || !empty( $in['setCookie'] ) || ( $in['bypass'] ?? null ) !== null || !empty( $in['query'] ) )
            return $noCache;
        $maxAge = $in['maxAge'] ?? null;
        $tags = self::tagValue( (array)( $in['tags'] ?? array() ), (string)( $in['prefix'] ?? '' ) );

        if ( $registered || !empty( $in['session'] ) || !empty( $in['private'] ) )
        {
            $mode = $settings['signedIn'];
            // a page kept for one session (noteModuleView()) or a visitor with a session: never shared
            if ( $mode === 'vary' && ( !$registered || !empty( $in['private'] ) || (string)( $in['vary'] ?? '' ) === '' ) )
                $mode = 'private';
            if ( $mode === 'bypass' )
                return $noCache;
            if ( $mode === 'private' )
            {
                $age = self::limit( $settings['privateMaxAge'], $maxAge );
                return $age > 0 ? array( 'X-LiteSpeed-Cache-Control' => 'private,max-age=' . $age, 'X-LiteSpeed-Tag' => $tags ) : $noCache;
            }
            $age = self::limit( $settings['publicMaxAge'], $maxAge );
            return $age > 0 ? array( 'X-LiteSpeed-Cache-Control' => 'public,max-age=' . $age, 'X-LiteSpeed-Tag' => $tags,
                                     'X-LiteSpeed-Vary' => 'cookie=' . self::VARY_COOKIE ) : $noCache;
        }
        $age = self::limit( $settings['publicMaxAge'], $maxAge );
        if ( $age <= 0 )
            return $noCache;
        $out = array( 'X-LiteSpeed-Cache-Control' => 'public,max-age=' . $age, 'X-LiteSpeed-Tag' => $tags );
        // with role-based vary every public page varies on the cookie, so anonymous visitors (no cookie) share one copy
        if ( $settings['signedIn'] === 'vary' )
            $out['X-LiteSpeed-Vary'] = 'cookie=' . self::VARY_COOKIE;
        return $out;
    }

    private static function limit( $max, $left )
    {
        $max = (int)$max;
        return $left === null ? $max : max( 0, min( $max, (int)$left ) );
    }

    /**
     * Whether a query string keeps a page out of the cache (pure): any parameter that is not in
     * QueryStringParameters[] or a tracking parameter (utm_*, gclid, fbclid, msclkid, mc_* ...).
     */
    public static function queryUncacheable( $uri, array $allowed )
    {
        $query = parse_url( (string)$uri, PHP_URL_QUERY );
        if ( !is_string( $query ) || $query === '' )
            return false;
        foreach ( explode( '&', $query ) as $pair )
        {
            if ( $pair === '' )
                continue;
            $name = urldecode( explode( '=', $pair, 2 )[0] );
            if ( !in_array( $name, $allowed, true ) && !preg_match( self::TRACKING_PARAMETERS, $name ) )
                return true;
        }
        return false;
    }

    // ── The request ──────────────────────────────────────────────────────

    /**
     * Attaches the listeners of a web request when LiteSpeed's headers are active (ezpEvent::registerEventListeners()).
     */
    public static function registerListeners( ezpEvent $events )
    {
        self::$decided = false;
        if ( PHP_SAPI === 'cli' && empty( $_SERVER['REQUEST_METHOD'] ) )
            return;
        $settings = self::settings();
        if ( !self::active( $settings ) )
            return;
        $events->attach( 'request/input', array( __CLASS__, 'requestInput' ) );
        $events->attach( 'response/output', array( __CLASS__, 'output' ) );
    }

    /**
     * request/input: every answer starts as no-cache, so whatever ends the request early (a redirect, a download,
     * an error, a module that exits) is never kept; output() replaces it for a page that may be kept. A POST of a
     * signed-in user purges their private pages here, since a POST usually ends in a redirect.
     */
    public static function requestInput( $uri )
    {
        if ( headers_sent() )
            return;
        $method = strtoupper( (string)( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) );
        $signedInCookie = ezpHttpCacheContract::signedInCookie( $_COOKIE );
        $headers = self::decide( array( 'killed' => self::killed(), 'method' => $method, 'registered' => $signedInCookie,
                                        'session' => self::hasSessionCookie( $_COOKIE ),
                                        'status' => 0 ), self::settings() );
        foreach ( $headers as $name => $value )
            header( $name . ': ' . $value, true );
        // signed out (no login cookie, no session cookie): the vary cookie goes
        if ( isset( $_COOKIE[self::VARY_COOKIE] ) && !$signedInCookie && !self::hasSessionCookie( $_COOKIE ) )
            setcookie( self::VARY_COOKIE, '', array( 'expires' => 1, 'path' => '/' ) );
    }

    /** Whether the request carries a session cookie of the kernel (eZSESSID...). */
    public static function hasSessionCookie( array $cookies )
    {
        foreach ( array_keys( $cookies ) as $name )
        {
            if ( stripos( (string)$name, 'eZSESSID' ) === 0 || $name === session_name() )
                return true;
        }
        return false;
    }

    /** response/output: the headers of a page, decided on the page as it is sent. */
    public static function output( $html )
    {
        if ( self::$decided || headers_sent() )
            return $html;
        self::$decided = true;
        try
        {
            foreach ( self::pageHeaders( $html ) as $name => $value )
                header( $name . ': ' . $value, true );
            self::syncVaryCookie();
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            header( 'X-LiteSpeed-Cache-Control: no-cache', true );
        }
        return $html;
    }

    /** The headers of the page of this request. */
    public static function pageHeaders( $html )
    {
        $settings = self::settings();
        $view = ezpHttpCacheListener::currentView();
        $user = eZUser::currentUser();
        $registered = $user instanceof eZUser && $user->isRegistered();
        $siteaccess = $GLOBALS['eZCurrentAccess']['name'] ?? '';
        $bypass = ezpHttpCacheListener::storeBypassReason( array(
            'scope' => ezpHttpCacheContract::SCOPE_ALL, 'cached' => true, 'registered' => $registered, 'cookies' => $_COOKIE,
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET', 'post' => !empty( $_POST ), 'result' => $view['result'] ?? array() ) );
        if ( $bypass === null )
            $bypass = ezpHttpCacheListener::uncacheableReasonOf( $html );
        $setCookie = false;
        foreach ( headers_list() as $h )
        {
            if ( stripos( $h, 'Set-Cookie:' ) === 0 )
                $setCookie = true;
        }
        $expires = class_exists( 'expCacheUntil' ) ? expCacheUntil::expires() : null;
        $code = http_response_code();
        return self::decide( array(
            'killed' => self::killed(),
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
            'scheme' => eZSys::isSSLNow() ? 'https' : 'http',
            'status' => $code === false ? 200 : $code,
            'cachedSiteAccess' => in_array( $siteaccess, $settings['siteaccesses'], true ),
            'view' => $view !== null,
            'private' => !empty( $view['private'] ),
            'bypass' => $bypass,
            'setCookie' => $setCookie,
            'registered' => $registered,
            'session' => !$registered && session_id() !== '',
            'query' => self::queryUncacheable( (string)eZSys::serverVariable( 'REQUEST_URI' ), $settings['queryParameters'] ),
            'maxAge' => $expires !== null ? $expires - time() : null,
            'tags' => $view !== null ? ezpHttpCacheListener::pageTags() : array(),
            'prefix' => self::tagPrefix( $settings ),
            'vary' => $registered ? self::varyValue( $user ) : '',
        ), $settings );
    }

    /**
     * The role value of a signed-in user for SignedIn=vary: an HMAC of their roles and assignment limitations, ''
     * when a policy depends on who they are (their pages are then kept privately).
     */
    public static function varyValue( eZUser $user )
    {
        if ( self::settings()['signedIn'] !== 'vary' || ezpHttpCacheListener::hasPerUserLimitationOf( $user ) )
            return '';
        $roles = $user->roleIDList();
        sort( $roles );
        $limits = $user->limitValueList();
        sort( $limits );
        $secret = (string)eZINI::instance()->variable( 'HTMLForms', 'Secret' ) . '|' . eZSys::rootDir();
        return substr( hash_hmac( 'sha256', implode( ',', $roles ) . '|' . implode( ',', $limits ), $secret ), 0, 32 );
    }

    /**
     * The value of the vary cookie this visitor is to carry (VARY_COOKIE): '' for an anonymous visitor without a
     * session, "session" for one with a session, the role value of a signed-in user under SignedIn=vary, "signed-in"
     * otherwise.
     */
    public static function varyCookieValue( $user )
    {
        if ( $user instanceof eZUser && $user->isRegistered() )
        {
            $role = self::varyValue( $user );
            return $role !== '' ? $role : 'signed-in';
        }
        return session_id() !== '' ? 'session' : '';
    }

    /**
     * Sets the vary cookie to what this visitor is to carry, or removes it. The answer that sets it is never kept
     * (no-cache): it carries Set-Cookie.
     */
    public static function syncVaryCookie( $user = null )
    {
        if ( headers_sent() )
            return;
        $user = $user ?: eZUser::currentUser();
        $value = self::varyCookieValue( $user );
        $have = (string)( $_COOKIE[self::VARY_COOKIE] ?? '' );
        if ( $value === $have )
            return;
        setcookie( self::VARY_COOKIE, $value, array( 'expires' => $value === '' ? 1 : 0, 'path' => '/', 'secure' => eZSys::isSSLNow(),
                                                    'httponly' => true, 'samesite' => 'Lax' ) );
        $_COOKIE[self::VARY_COOKIE] = $value;
        header( 'X-LiteSpeed-Cache-Control: no-cache', true );
    }

    /**
     * A user signed in (eZUser::setCurrentlyLoggedInUser(), through ezpHttpCacheListener::noteLogin()): the vary
     * cookie goes out with the sign-in's own answer, so the very next page is never the anonymous copy.
     */
    public static function noteLogin( $user )
    {
        try
        {
            if ( ( PHP_SAPI !== 'cli' || !empty( $_SERVER['REQUEST_METHOD'] ) ) && self::active() )
                self::syncVaryCookie( $user );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
    }

    /** Forgets the request before (a persistent worker). */
    public static function resetRequest()
    {
        self::$decided = false;
    }
}
