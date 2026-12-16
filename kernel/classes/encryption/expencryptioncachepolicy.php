<?php
/**
 * File containing the expEncryptionCachePolicy class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * What happens to the caches when a request shows a decrypted value (encryption.ini [EncryptionSettings] CacheMode,
 * or a class attribute's own cache setting):
 *
 *   never    (default) the page is kept by no cache: cache_ttl 0 for the view cache, Cache-Control: private, no-store,
 *            and the request rule flag that the role-aware HTTP cache (exphttpcache), LiteSpeed's headers and
 *            Velocity's response cache honor (ezpRequestRuleKernel::keepOutOfSharedCaches()); Varnish and other proxies
 *            honor the header
 *   private  no shared cache and no view cache; the browser may keep it (Cache-Control: private)
 *   normal   nothing changes (an owner's explicit choice for an attribute)
 *
 * The strictest mode of the request wins. Nothing happens on the command line (cli without a request method; a Velocity worker has one).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionCachePolicy
{
    const ORDER = array( 'normal' => 0, 'private' => 1, 'never' => 2 );

    /** @var string|null the strictest mode applied in this request */
    protected static $applied = null;

    /** @var bool for tests: apply even on the command line, without headers */
    public static $recordOnlyForTest = false;

    /**
     * A decrypted value was shown in this request.
     *
     * @param string $mode never, private, normal, '' (the site's mode)
     * @return string the mode applied
     */
    public static function decryptedShown( $mode = '' )
    {
        $mode = (string)$mode;
        if ( !isset( self::ORDER[$mode] ) )
            $mode = self::siteMode();
        if ( self::$applied !== null && self::ORDER[self::$applied] >= self::ORDER[$mode] )
            return self::$applied;
        self::$applied = $mode;
        // the command line has no page; a persistent worker (Velocity) runs as cli too, but with a request
        if ( $mode === 'normal' || self::$recordOnlyForTest || ( PHP_SAPI === 'cli' && empty( $_SERVER['REQUEST_METHOD'] ) ) )
            return $mode;
        // the view cache and the template-block caches of this page
        if ( class_exists( 'eZTemplate' ) )
        {
            try
            {
                eZTemplate::factory()->setVariable( 'cache_ttl', 0 );
            }
            catch ( Throwable $e )
            {
            }
        }
        if ( $mode === 'never' && class_exists( 'ezpRequestRuleKernel' ) )
        {
            ezpRequestRuleKernel::keepOutOfSharedCaches();
        }
        else
        {
            $GLOBALS['ezpRequestRuleNoStore'] = true;
            if ( !headers_sent() )
                header( 'Cache-Control: private, max-age=0' );
        }
        return $mode;
    }

    /** @return string|null the mode applied in this request */
    public static function applied()
    {
        return self::$applied;
    }

    /** @return string encryption.ini [EncryptionSettings] CacheMode (never when not valid) */
    public static function siteMode()
    {
        $mode = expEncryption::setting( 'EncryptionSettings', 'CacheMode', 'never' );
        return isset( self::ORDER[$mode] ) ? $mode : 'never';
    }

    /** Forgets the request's mode (start of a request). */
    public static function reset()
    {
        self::$applied = null;
    }
}

?>
