<?php
/**
 * File containing the expOAuthConsent class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The key that binds an OAuth consent form (oauth/authorize) to its request: a hash of the request's parameters,
 * so the one-time value of one request does not authorize another (another client, redirect URI, challenge or state).
 *
 * The key is computed twice: when the form is shown (the GET of the app) and when Authorize is posted (the form's
 * hidden fields). Both must give the same value for the same request, so every parameter is taken in the form the
 * consent form posts it back: a missing scope is posted as an empty one, a missing code_challenge_method as the
 * method it stands for. Before, an app that sent no scope (the Exponential App) got a key that the POST never
 * matched: Authorize showed the consent page again, for ever.
 *
 * @since 6.0.15
 */
class expOAuthConsent
{
    /**
     * @param mixed $clientId
     * @param mixed $redirectUri
     * @param mixed $responseType
     * @param mixed $scope false when the request has none
     * @param mixed $state false when the request has none
     * @param mixed $codeChallenge false when the request has none
     * @param mixed $codeChallengeMethod false when the request has none
     * @param mixed $nonce the OpenID Connect nonce; false when the request has none
     * @return string 32 hexadecimal characters
     */
    public static function key( $clientId, $redirectUri, $responseType, $scope, $state, $codeChallenge, $codeChallengeMethod, $nonce = false )
    {
        $parameters = array(
            self::text( $clientId ),
            self::text( $redirectUri ),
            self::text( $responseType ),
            self::text( $scope ),
            // the form carries state only when there is one: absent on both sides, or the same text
            $state === false || $state === null ? false : (string)$state,
            $codeChallenge === false || $codeChallenge === null ? false : (string)$codeChallenge,
            // the form carries the method only with a challenge, normalized (no method = plain)
            $codeChallenge === false || $codeChallenge === null ? false : expOAuthPkce::normalizeMethod( $codeChallengeMethod ),
        );
        // the nonce only when there is one, so the key of a request without it is the one it had before 6.0.15
        if ( $nonce !== false && $nonce !== null && $nonce !== '' )
            $parameters[] = (string)$nonce;
        return substr( hash( 'sha256', json_encode( $parameters ) ), 0, 32 );
    }

    /** A parameter as the form posts it back: absent as empty text */
    private static function text( $value )
    {
        return $value === false || $value === null ? '' : (string)$value;
    }
}
