<?php
/**
 * File containing the expOAuthSigningKeys class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * The keys the OpenID Connect provider signs ID tokens with, and the JWKS document that publishes their public halves.
 *
 * The key set is one secret of the kernel's secret store (expSecrets, name SECRET_NAME, scope oauth): a JSON object
 * with the private keys, encrypted like every other secret and never written anywhere else. The first ID token makes
 * the first key; `./console exp:oauth:keys --rotate --apply` (or rest.ini [OpenIDConnectSettings] KeyRotationDays) makes
 * a new one and retires the old one, which stays in the JWKS document for KeyGracePeriod seconds so tokens signed
 * before still verify; after that it is removed from the set.
 *
 * The store is given as two callables (read: () => string|null, write: (string) => bool), so the tests need no
 * database: tests/tests/kernel/private/oauth/expOAuthOpenIDConnectTest.php.
 *
 * @since 6.0.15
 */
class expOAuthSigningKeys
{
    /** The name of the secret that holds the key set */
    const SECRET_NAME = 'oauth.oidc.signing_keys';

    /** The scope of the secret in Setup > Secrets */
    const SECRET_SCOPE = 'oauth';

    /** Default seconds a retired key stays published */
    const DEFAULT_GRACE = 604800;

    /** @var callable */
    protected $read;

    /** @var callable */
    protected $write;

    /** @var int */
    protected $grace;

    /** @var int days after which the active key is rotated when it is used, 0 = only by command */
    protected $rotationDays;

    /**
     * @param callable $read () => string|null, the stored key set
     * @param callable $write (string $json) => bool
     * @param int $grace seconds a retired key stays published
     * @param int $rotationDays
     */
    public function __construct( $read, $write, $grace = self::DEFAULT_GRACE, $rotationDays = 0 )
    {
        $this->read = $read;
        $this->write = $write;
        $this->grace = max( 0, (int)$grace );
        $this->rotationDays = max( 0, (int)$rotationDays );
    }

    /**
     * The key set of the installation, kept in the secret store, with the settings of rest.ini [OpenIDConnectSettings].
     *
     * @param eZINI|object|null $restINI
     * @return expOAuthSigningKeys
     */
    public static function instance( $restINI = null )
    {
        if ( $restINI === null )
            $restINI = eZINI::instance( 'rest.ini' );
        $read = function () {
            // read from the table every time, not from expSecrets' cache of the request: a persistent worker must see
            // a key that the console rotated
            if ( !expSecrets::installed() )
                return null;
            $row = expSecret::fetchByName( self::SECRET_NAME );
            return $row instanceof expSecret ? expSecrets::decryptRow( $row ) : null;
        };
        $write = function ( $json ) {
            return expSecrets::set( self::SECRET_NAME, $json, self::SECRET_SCOPE,
                                    'OpenID Connect: the keys ID tokens are signed with (exp:oauth:keys)' );
        };
        return new self( $read, $write,
                         expOpenIDConnect::intSetting( $restINI, 'KeyGracePeriod', self::DEFAULT_GRACE ),
                         expOpenIDConnect::intSetting( $restINI, 'KeyRotationDays', 0 ) );
    }

    /**
     * The stored keys, oldest first: array( kid, alg, created, retired (0 while active), pem ).
     *
     * @return array[]
     */
    public function keys()
    {
        $json = call_user_func( $this->read );
        $set = is_string( $json ) ? json_decode( $json, true ) : null;
        $keys = array();
        if ( is_array( $set ) && isset( $set['keys'] ) && is_array( $set['keys'] ) )
        {
            foreach ( $set['keys'] as $key )
            {
                if ( is_array( $key ) && isset( $key['kid'], $key['alg'], $key['pem'] ) && in_array( $key['alg'], expOAuthJwt::algorithms(), true ) )
                    $keys[] = array( 'kid' => (string)$key['kid'], 'alg' => (string)$key['alg'],
                                     'created' => isset( $key['created'] ) ? (int)$key['created'] : 0,
                                     'retired' => isset( $key['retired'] ) ? (int)$key['retired'] : 0,
                                     'pem' => (string)$key['pem'] );
            }
        }
        return $keys;
    }

    /**
     * The active key of $alg, made when there is none (and rotated when KeyRotationDays is over).
     *
     * @param string $alg
     * @param int|null $now
     * @return array the key, as keys() lists it
     * @throws RuntimeException when no key can be made or stored
     */
    public function signingKey( $alg, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $active = $this->activeKey( $this->keys(), $alg );
        if ( $active !== null && ( $this->rotationDays === 0 || $active['created'] + $this->rotationDays * 86400 > $now ) )
            return $active;
        $this->rotate( $alg, $now );
        // read back what is stored: of two processes that made a key at the same moment, both sign with the one kept
        $active = $this->activeKey( $this->keys(), $alg );
        if ( $active === null )
            throw new RuntimeException( 'OpenID Connect: no signing key could be stored (is the secret store installed? Setup > Secrets)' );
        return $active;
    }

    /**
     * Makes a new key of $alg and retires the active one of the same algorithm; keys retired longer than the grace
     * period ago are removed.
     *
     * @param string $alg
     * @param int|null $now
     * @return array the new key
     * @throws RuntimeException
     */
    public function rotate( $alg, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $pem = expOAuthJwt::generatePrivateKey( $alg );
        $jwk = expOAuthJwt::publicJwk( $pem, $alg, '' );
        if ( $jwk === null )
            throw new RuntimeException( 'OpenID Connect: the new key cannot be read' );
        $new = array( 'kid' => expOAuthJwt::thumbprint( $jwk ), 'alg' => $alg, 'created' => $now, 'retired' => 0, 'pem' => $pem );
        $keys = array();
        foreach ( $this->keys() as $key )
        {
            if ( $key['alg'] === $alg && $key['retired'] === 0 )
                $key['retired'] = $now;
            $keys[] = $key;
        }
        $keys[] = $new;
        if ( !$this->store( $this->withoutExpired( $keys, $now ) ) )
            throw new RuntimeException( 'OpenID Connect: the signing keys cannot be stored (is the secret store installed? Setup > Secrets)' );
        return $new;
    }

    /**
     * Removes the keys whose grace period is over.
     *
     * @param int|null $now
     * @return int the keys removed
     */
    public function purge( $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $keys = $this->keys();
        $kept = $this->withoutExpired( $keys, $now );
        if ( count( $kept ) !== count( $keys ) )
            $this->store( $kept );
        return count( $keys ) - count( $kept );
    }

    /**
     * The JWKS document (RFC 7517, section 5): the public keys that are active or still in their grace period.
     *
     * @param int|null $now
     * @return array array( 'keys' => array( jwk, ... ) )
     */
    public function jwks( $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $jwks = array();
        foreach ( $this->withoutExpired( $this->keys(), $now ) as $key )
        {
            $jwk = expOAuthJwt::publicJwk( $key['pem'], $key['alg'], $key['kid'] );
            if ( $jwk !== null )
                $jwks[] = $jwk;
        }
        return array( 'keys' => $jwks );
    }

    /** @return int seconds a retired key stays published */
    public function grace()
    {
        return $this->grace;
    }

    protected function activeKey( array $keys, $alg )
    {
        $active = null;
        foreach ( $keys as $key )
        {
            if ( $key['alg'] === $alg && $key['retired'] === 0 && ( $active === null || $key['created'] >= $active['created'] ) )
                $active = $key;
        }
        return $active;
    }

    protected function withoutExpired( array $keys, $now )
    {
        $kept = array();
        foreach ( $keys as $key )
        {
            if ( $key['retired'] === 0 || $key['retired'] + $this->grace > $now )
                $kept[] = $key;
        }
        return $kept;
    }

    protected function store( array $keys )
    {
        return (bool)call_user_func( $this->write, expOAuthJwt::json( array( 'version' => 1, 'keys' => array_values( $keys ) ) ) );
    }
}
