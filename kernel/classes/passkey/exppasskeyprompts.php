<?php
/**
 * File containing the expPasskeyPrompts class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Accounts that are never prompted to use a passkey (doc/eng-us/guides/passkeys.md, "Accounts without passkey
 * prompts"): site.ini [PasskeySettings]
 *
 *   PromptExcludeUserIDs[]=<user object id or login>
 *   PromptExcludeGroupIDs[]=<user group object id>
 *
 * Only the settings decide it; the user cannot change it. For a listed account:
 *  - "Verify it's you" offers the combinations without a passkey first (the password, or the password and the
 *    authenticator app's code); a combination with a passkey of the same strength stays beside it as "Or:", so a
 *    stored passkey can still be used on purpose. An account that can confirm only with a passkey keeps it.
 *  - the policy "preferred" counts as "optional": the user is not sent to add a passkey. "required" stays required:
 *    it is a rule, not a suggestion (set UserPolicy[<id>]=optional too to lift it).
 *  - the browser's passkey autofill of the sign-in form is not started on a browser the account signed in with: the
 *    sign-in form runs before anyone is known, so a cookie (COOKIE, HttpOnly, no user id in it) marks the browser
 *    when a listed account is signed in, and is cleared when an account that is not listed is signed in there. It is
 *    read only while a list is set. The "Sign in with a passkey" button stays.
 * The stored passkeys stay, and signing in with one still works.
 *
 * matches() is pure and tested without an installation. Nothing is kept in a static: Velocity's persistent workers
 * serve many users.
 *
 * @since 6.0.15
 */
class expPasskeyPrompts
{
    /** The browser a listed account signed in with: no passkey autofill on its sign-in form */
    const COOKIE = 'ExpPasskeyQuiet';
    /** About 400 days, the longest a browser keeps a cookie */
    const COOKIE_LIFETIME = 34560000;

    /**
     * The settings as plain values. Pure.
     *
     * @param array $raw PromptExcludeUserIDs, PromptExcludeGroupIDs
     * @return array user_ids (int[]), logins (lower case), group_ids (int[])
     */
    public static function parse( array $raw )
    {
        $userIDs = array();
        $logins = array();
        foreach ( (array)( isset( $raw['PromptExcludeUserIDs'] ) ? $raw['PromptExcludeUserIDs'] : array() ) as $entry )
        {
            $entry = trim( (string)$entry );
            if ( $entry === '' )
                continue;
            if ( ctype_digit( $entry ) )
            {
                if ( (int)$entry > 0 )
                    $userIDs[] = (int)$entry;
            }
            else
                $logins[] = mb_strtolower( $entry, 'UTF-8' );
        }
        $groupIDs = array();
        foreach ( (array)( isset( $raw['PromptExcludeGroupIDs'] ) ? $raw['PromptExcludeGroupIDs'] : array() ) as $entry )
        {
            $entry = trim( (string)$entry );
            if ( ctype_digit( $entry ) && (int)$entry > 0 )
                $groupIDs[] = (int)$entry;
        }
        return array( 'user_ids' => array_values( array_unique( $userIDs ) ),
                      'logins' => array_values( array_unique( $logins ) ),
                      'group_ids' => array_values( array_unique( $groupIDs ) ) );
    }

    /** @return array parse() of this request's site.ini */
    public static function settings()
    {
        $ini = eZINI::instance();
        $raw = array();
        foreach ( array( 'PromptExcludeUserIDs', 'PromptExcludeGroupIDs' ) as $name )
            if ( $ini->hasVariable( 'PasskeySettings', $name ) )
                $raw[$name] = $ini->variable( 'PasskeySettings', $name );
        return self::parse( $raw );
    }

    /**
     * Whether any account is listed. Pure.
     *
     * @param array $settings parse()
     * @return bool
     */
    public static function anyListed( array $settings )
    {
        return (bool)( $settings['user_ids'] || $settings['logins'] || $settings['group_ids'] );
    }

    /**
     * Whether an account is listed: its id, its login (any case) or one of its groups. Pure.
     *
     * @param array $settings parse()
     * @param int $userID
     * @param string $login
     * @param int[]|callable $groupIDs the user's groups, or a callable giving them (asked only when groups are listed)
     * @return bool
     */
    public static function matches( array $settings, $userID, $login, $groupIDs )
    {
        if ( in_array( (int)$userID, $settings['user_ids'], true ) )
            return true;
        if ( (string)$login !== '' && in_array( mb_strtolower( (string)$login, 'UTF-8' ), $settings['logins'], true ) )
            return true;
        if ( !$settings['group_ids'] )
            return false;
        if ( is_callable( $groupIDs ) )
            $groupIDs = call_user_func( $groupIDs );
        return (bool)array_intersect( $settings['group_ids'], array_map( 'intval', (array)$groupIDs ) );
    }

    /**
     * Whether an account gets no passkey prompts. Anonymous: false.
     *
     * @param eZUser|null $user null: the current user
     * @param array|null $settings parse()
     * @return bool
     */
    public static function isExcluded( $user = null, $settings = null )
    {
        $settings = $settings ?: self::settings();
        if ( !self::anyListed( $settings ) )
            return false;
        $user = $user ?: eZUser::currentUser();
        if ( !$user instanceof eZUser || !$user->isRegistered() )
            return false;
        return self::matches( $settings, (int)$user->attribute( 'contentobject_id' ), (string)$user->attribute( 'login' ),
                              function () use ( $user ) {
                                  return (array)$user->groups();
                              } );
    }

    /**
     * Whether the sign-in form of this browser starts no passkey autofill: a listed account signed in with it, and a
     * list is set. Pure apart from the arguments' defaults.
     *
     * @param array|null $settings parse()
     * @param array|null $cookies $_COOKIE
     * @return bool
     */
    public static function browserQuiet( $settings = null, $cookies = null )
    {
        $settings = $settings ?: self::settings();
        $cookies = $cookies === null ? $_COOKIE : $cookies;
        return self::anyListed( $settings ) && isset( $cookies[self::COOKIE] ) && $cookies[self::COOKIE] === '1';
    }

    /**
     * What the browser's cookie should become for the signed-in user. Pure.
     *
     * @param bool $excluded isExcluded()
     * @param bool $hasCookie the request carries the cookie
     * @return string|null '1' to set it, '' to clear it, null to leave it
     */
    public static function cookieChange( $excluded, $hasCookie )
    {
        if ( $excluded && !$hasCookie )
            return '1';
        if ( !$excluded && $hasCookie )
            return '';
        return null;
    }

    /**
     * On the web pages, for a signed-in user while a list is set: marks or unmarks the browser (COOKIE). Signing out
     * keeps the mark, so the next sign-in form of that browser starts no autofill.
     */
    public static function syncBrowser()
    {
        if ( PHP_SAPI === 'cli' || headers_sent() || !class_exists( 'eZUser' ) || !eZUser::isCurrentUserRegistered() )
            return;
        $settings = self::settings();
        if ( !self::anyListed( $settings ) )
            return;
        $change = self::cookieChange( self::isExcluded( null, $settings ), isset( $_COOKIE[self::COOKIE] ) );
        if ( $change === null )
            return;
        $path = class_exists( 'eZSys' ) ? rtrim( eZSys::wwwDir(), '/' ) . '/' : '/';
        $secure = class_exists( 'eZSys' ) && eZSys::isSSLNow();
        setcookie( self::COOKIE, $change, array( 'expires' => $change === '' ? 1 : time() + self::COOKIE_LIFETIME,
                                                 'path' => $path, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax' ) );
        if ( $change === '' )
            unset( $_COOKIE[self::COOKIE] );
        else
            $_COOKIE[self::COOKIE] = $change;
    }
}
