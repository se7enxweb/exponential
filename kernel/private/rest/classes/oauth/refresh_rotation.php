<?php
/**
 * File containing the expOAuthRefreshRotation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * Refresh token rotation with reuse detection (OAuth 2.0 Security BCP, RFC 9700 section 4.14.2).
 *
 * Every refresh issues a new refresh token and removes the old one (as before 6.0.15). A public client keeps its
 * refresh token on a device, so a stolen one is the main risk: the server cannot tell the thief from the application.
 * Rotation makes the theft visible. The token that was rotated is remembered by its SHA-256 hash in
 * ezprest_token_rotated until it would have expired; when it is presented again, either the application or the thief
 * is using a token the other one already used. The server cannot tell which, so it revokes every token of that client
 * and user (the whole sign-in on every device of that application) and refuses the request with invalid_grant. The
 * user signs in again; whoever stole the token is locked out.
 *
 * Remembering the rotated token happens before the new token is issued and uses the hash as the primary key, so two
 * requests that refresh the same token at the same time cannot both succeed: the second insert fails and is treated as
 * reuse. That makes a refresh token single use on every engine without row locks.
 *
 * rest.ini [OAuthSettings] RefreshTokenReuseDetection:
 * - public (the default): for public clients (stored without a client secret);
 * - all: for every client;
 * - disabled: no detection; the old token is still removed, as before 6.0.15.
 *
 * The decisions are tested without a database in tests/tests/kernel/private/oauth/expOAuthRefreshRotationTest.php.
 *
 * @since 6.0.15
 */
class expOAuthRefreshRotation
{
    const MODE_PUBLIC = 'public';
    const MODE_ALL = 'all';
    const MODE_DISABLED = 'disabled';

    /** How long a revocation marker is kept (markRevoked()), in seconds: longer than any refresh takes */
    const MARKER_TTL = 300;

    /** How long a rotated token is remembered when refresh tokens do not expire (RefreshTokenTTL=0), in seconds */
    const DEFAULT_MEMORY = 7776000;

    /**
     * The mode of rest.ini [OAuthSettings] RefreshTokenReuseDetection; public when it is not set or not known.
     *
     * @param eZINI|object|null $restINI
     * @return string
     */
    public static function mode( $restINI )
    {
        if ( !is_object( $restINI ) || !$restINI->hasVariable( 'OAuthSettings', 'RefreshTokenReuseDetection' ) )
            return self::MODE_PUBLIC;
        $value = strtolower( trim( (string)$restINI->variable( 'OAuthSettings', 'RefreshTokenReuseDetection' ) ) );
        if ( $value === self::MODE_ALL || $value === self::MODE_DISABLED )
            return $value;
        return self::MODE_PUBLIC;
    }

    /**
     * Whether reuse of a rotated refresh token is detected for this client.
     *
     * @param ezpRestClient|object $client
     * @param eZINI|object|null $restINI
     * @return bool
     */
    public static function appliesTo( $client, $restINI )
    {
        $mode = self::mode( $restINI );
        if ( $mode === self::MODE_DISABLED )
            return false;
        if ( $mode === self::MODE_ALL )
            return true;
        return expOAuthPkce::isPublicClient( $client );
    }

    /**
     * The key a rotated refresh token is remembered by: never the token itself, so the table is no use to whoever
     * reads it.
     *
     * @param string $refreshToken
     * @return string 64 hexadecimal characters
     */
    public static function hash( $refreshToken )
    {
        return hash( 'sha256', 'exp-oauth-refresh:' . (string)$refreshToken );
    }

    /**
     * Until when a rotated token is remembered: as long as it could still have been used.
     *
     * @param int $now
     * @param int $refreshTokenTTL rest.ini [OAuthSettings] RefreshTokenTTL, 0 when refresh tokens do not expire
     * @return int
     */
    public static function memoryUntil( $now, $refreshTokenTTL )
    {
        return (int)$now + ( (int)$refreshTokenTTL > 0 ? (int)$refreshTokenTTL : self::DEFAULT_MEMORY );
    }

    /**
     * Remembers a refresh token that is being rotated. Fails when it was rotated before (reuse, also by a concurrent
     * request): the caller then revokes the sign-in. Any other database error is thrown: a failing database must
     * not look like a stolen token and sign the user out everywhere.
     *
     * @param string $refreshToken
     * @param string $clientId
     * @param int $userId
     * @param int $refreshTokenTTL
     * @return bool true when it was remembered now, false when it had been rotated already
     * @throws Exception a database error other than the existing key
     */
    public static function remember( $refreshToken, $clientId, $userId, $refreshTokenTTL )
    {
        $session = ezcPersistentSessionInstance::get();
        self::forgetExpired( $session, time() );
        $row = new expOAuthRotatedToken();
        $row->id = self::hash( $refreshToken );
        $row->client_id = (string)$clientId;
        $row->user_id = (int)$userId;
        $row->expirytime = self::memoryUntil( time(), $refreshTokenTTL );
        try
        {
            $session->save( $row );
        }
        catch ( Exception $e )
        {
            // the primary key exists: the token was rotated by another request
            if ( self::isDuplicateKey( $e ) )
                return false;
            throw $e;
        }
        return true;
    }

    /**
     * Forgets the rotation of a refresh token again, when issuing its successor failed: a retry with the same token is
     * then a refresh, not a reuse.
     *
     * @param string $refreshToken
     */
    public static function forget( $refreshToken )
    {
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( self::hash( $refreshToken ) ) ) );
        foreach ( $session->find( $q, 'expOAuthRotatedToken' ) as $row )
            $session->delete( $row );
    }

    /**
     * Whether a failed insert failed on an existing key: the persistent object layer's own check, or the database's
     * unique violation (SQLSTATE 23000 or 23505, "UNIQUE constraint", "Duplicate entry", "duplicate key").
     *
     * @param Throwable $e
     * @return bool
     */
    public static function isDuplicateKey( $e )
    {
        for ( $current = $e; $current !== null; $current = $current->getPrevious() )
        {
            if ( class_exists( 'ezcPersistentObjectAlreadyPersistentException', false ) && $current instanceof ezcPersistentObjectAlreadyPersistentException )
                return true;
            if ( $current instanceof PDOException && isset( $current->errorInfo[0] ) && in_array( (string)$current->errorInfo[0], array( '23000', '23505' ), true ) )
                return true;
            if ( preg_match( '/SQLSTATE\[(23000|23505)\]|UNIQUE constraint failed|Duplicate entry|duplicate key|ORA-00001|E11000/i', (string)$current->getMessage() ) )
                return true;
        }
        return false;
    }

    /**
     * Marks the sign-in of a client and user as revoked right now, before revoke() removes its tokens: a request that
     * won the race for the same refresh token checks it after issuing its successor (wasRevokedSince()) and withdraws
     * it, so a concurrent reuse leaves no valid token behind (RFC 9700, section 4.14.2).
     *
     * @param string $clientId
     * @param int $userId
     */
    public static function markRevoked( $clientId, $userId )
    {
        $session = ezcPersistentSessionInstance::get();
        $id = self::revocationKey( $clientId, $userId );
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( $id ) ) );
        foreach ( $session->find( $q, 'expOAuthRotatedToken' ) as $row )
            $session->delete( $row );
        $marker = new expOAuthRotatedToken();
        $marker->id = $id;
        $marker->client_id = (string)$clientId;
        $marker->user_id = (int)$userId;
        // expirytime is the time of the revocation plus MARKER_TTL; forgetExpired() removes the marker after that
        $marker->expirytime = time() + self::MARKER_TTL;
        try
        {
            $session->save( $marker );
        }
        catch ( Exception $e )
        {
            // two losers at once: one marker is enough
            if ( !self::isDuplicateKey( $e ) )
                throw $e;
        }
    }

    /**
     * Whether the sign-in of a client and user was revoked at or after $since (markRevoked()).
     *
     * @param string $clientId
     * @param int $userId
     * @param int $since
     * @return bool
     */
    public static function wasRevokedSince( $clientId, $userId, $since )
    {
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( self::revocationKey( $clientId, $userId ) ) ) );
        foreach ( $session->find( $q, 'expOAuthRotatedToken' ) as $row )
        {
            if ( (int)$row->expirytime - self::MARKER_TTL >= (int)$since )
                return true;
        }
        return false;
    }

    /** @return string the key of the revocation marker of a client and user */
    protected static function revocationKey( $clientId, $userId )
    {
        return hash( 'sha256', 'exp-oauth-revoked:' . (string)$clientId . ':' . (int)$userId );
    }

    /**
     * Removes every rotation remembered for a client (its removal in the administration): a client identifier given by
     * hand can be registered again, and an old row must not count as reuse there.
     *
     * @param string $clientId
     */
    public static function forgetClient( $clientId )
    {
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->eq( 'client_id', $q->bindValue( (string)$clientId ) ) );
        foreach ( $session->find( $q, 'expOAuthRotatedToken' ) as $row )
            $session->delete( $row );
    }

    /**
     * The remembered rotation of a refresh token that is no longer stored, or null.
     *
     * @param string $refreshToken
     * @return expOAuthRotatedToken|null
     */
    public static function find( $refreshToken )
    {
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( self::hash( $refreshToken ) ) ) );
        $rows = $session->find( $q, 'expOAuthRotatedToken' );
        if ( !$rows )
            return null;
        $row = array_shift( $rows );
        return (int)$row->expirytime >= time() ? $row : null;
    }

    /**
     * Revokes the sign-in a reused refresh token belonged to: every access and refresh token of the client and user.
     * The user's authorization of the client stays; the user signs in again.
     *
     * @param string $clientId
     * @param int $userId
     * @return int the number of tokens removed
     */
    public static function revoke( $clientId, $userId )
    {
        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'ezpRestToken' );
        $q->where( $q->expr->lAnd( $q->expr->eq( 'client_id', $q->bindValue( (string)$clientId ) ),
                                   $q->expr->eq( 'user_id', $q->bindValue( (int)$userId ) ) ) );
        $removed = 0;
        foreach ( $session->find( $q, 'ezpRestToken' ) as $token )
        {
            $session->delete( $token );
            $removed++;
        }
        eZDebug::writeWarning( "A rotated refresh token of OAuth client '$clientId' was used again: the $removed token(s) of user $userId for that client were revoked", __METHOD__ );
        if ( class_exists( 'eZLog' ) )
            eZLog::write( "oauth: reuse of a rotated refresh token, client '$clientId', user $userId, $removed token(s) revoked", 'security.log' );
        return $removed;
    }

    /**
     * Removes the remembered rotations that have expired.
     *
     * @param ezcPersistentSession $session
     * @param int $now
     */
    protected static function forgetExpired( $session, $now )
    {
        $q = $session->createFindQuery( 'expOAuthRotatedToken' );
        $q->where( $q->expr->lt( 'expirytime', $q->bindValue( (int)$now ) ) );
        $q->limit( 100 );
        foreach ( $session->find( $q, 'expOAuthRotatedToken' ) as $row )
            $session->delete( $row );
    }
}
