<?php
/**
 * File containing the expOAuthClientPolicy class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * The rules for public clients (RFC 8252, OAuth for native apps; RFC 9700), decided from the settings and the client.
 *
 * A public client has no secret (a mobile, desktop or browser application). Anyone can send its client_id, and on a
 * device another application can claim its redirect URI, so:
 *
 * - PKCE uses S256 only: "plain" sends the verifier in the authorization request itself (AllowPlainPkce applies to
 *   confidential clients only);
 * - response_type=token (the implicit grant) is refused while RequirePkceForPublicClients is enabled: a token in the
 *   redirect would bypass PKCE altogether;
 * - the user is asked to authorize the application on every sign-in (rest.ini [OAuthSettings] PublicClientConsent,
 *   "always" by default; "remembered" keeps the earlier behaviour of asking once): RFC 8252 section 8.6, an
 *   impersonating application must not get a code without the user seeing the request.
 *
 * No database: tested in tests/tests/kernel/private/oauth/expOAuthClientPolicyTest.php.
 *
 * @since 6.0.15
 */
class expOAuthClientPolicy
{
    /**
     * Whether the challenge method plain may be used by this client.
     *
     * @param ezpRestClient|object $client
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function plainPkceAllowed( $client, $restINI )
    {
        return !expOAuthPkce::isPublicClient( $client ) && expOAuthPkce::plainAllowed( $restINI );
    }

    /**
     * Whether a response type may be asked for by this client at oauth/authorize.
     *
     * @param ezpRestClient|object $client
     * @param mixed $responseType
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function responseTypeAllowed( $client, $responseType, $restINI )
    {
        if ( $responseType === 'code' )
            return true;
        if ( $responseType !== 'token' || !expOAuthServerMetadata::implicitAllowed( $restINI ) )
            return false;
        return !( expOAuthPkce::isPublicClient( $client ) && expOAuthPkce::isRequiredFor( $client, $restINI ) );
    }

    /**
     * Whether the user must confirm the authorization of this client on every sign-in, not only the first.
     *
     * @param ezpRestClient|object $client
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function consentEveryTime( $client, $restINI )
    {
        if ( !expOAuthPkce::isPublicClient( $client ) )
            return false;
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OAuthSettings', 'PublicClientConsent' ) )
            return true;
        return strtolower( trim( (string)$restINI->variable( 'OAuthSettings', 'PublicClientConsent' ) ) ) !== 'remembered';
    }

    /**
     * Whether the redirect_uri of a token request may redeem a code: the one the code was issued for (RFC 6749,
     * section 4.1.3), or, for a code issued before the redirect URI was stored with it, any of the client's.
     *
     * @param ezpRestClient|object $client
     * @param ezpRestAuthcode|object $code
     * @param mixed $redirectUri
     * @return bool
     */
    public static function redemptionRedirectMatches( $client, $code, $redirectUri )
    {
        if ( !is_string( $redirectUri ) || $redirectUri === '' )
            return false;
        $stored = isset( $code->redirect_uri ) && is_string( $code->redirect_uri ) ? $code->redirect_uri : '';
        if ( $stored !== '' )
            return hash_equals( $stored, $redirectUri );
        return $client->isEndPointValid( $redirectUri );
    }
}
