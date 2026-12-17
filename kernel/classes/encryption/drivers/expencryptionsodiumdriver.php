<?php
/**
 * File containing the expEncryptionSodiumDriver class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The libsodium driver of expEncryption (PHP's sodium extension, bundled since PHP 7.2; nothing to run):
 *
 *   xchacha20poly1305   a secret key (kind secret): payload = 24-byte nonce . ciphertext . tag, the header as
 *                       associated data. The default for content attributes (the site key).
 *   sealedbox-x25519    to the public part of a box key pair (kind box or public): anyone with the public part
 *                       encrypts, only the secret part decrypts (encrypt-only mode, browser encryption). Sealed boxes
 *                       take no associated data, so the BLAKE2b hash of the header is sealed in front of the text
 *                       and compared on opening.
 *   ed25519             detached signatures (kind sign).
 *
 * Secret parts as stored by the key store: the raw key (secret), secret key . public key (box: 64 bytes) and
 * the 64-byte Ed25519 secret key (sign).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionSodiumDriver implements expEncryptionDriver
{
    const NAME = 'sodium';
    const AEAD = 'xchacha20poly1305';
    const SEAL = 'sealedbox-x25519';
    const SIGN = 'ed25519';

    public function name()
    {
        return self::NAME;
    }

    public function label()
    {
        return 'libsodium (XChaCha20-Poly1305, X25519 sealed boxes, Ed25519)';
    }

    public function availability()
    {
        $ok = function_exists( 'sodium_crypto_aead_xchacha20poly1305_ietf_encrypt' ) && function_exists( 'sodium_crypto_box_seal' );
        return array( 'available' => $ok, 'native' => true, 'binary' => '',
                      'version' => $ok && defined( 'SODIUM_LIBRARY_VERSION' ) ? (string)SODIUM_LIBRARY_VERSION : '',
                      'reason' => $ok ? '' : 'the PHP extension sodium is not loaded' );
    }

    public function capabilities()
    {
        return array( 'encrypt', 'decrypt', 'seal', 'sign', 'verify', 'generate', 'browser' );
    }

    public function defaultAlgorithm( $purpose )
    {
        switch ( $purpose )
        {
            case 'seal':
                return self::SEAL;
            case 'sign':
                return self::SIGN;
            default:
                return self::AEAD;
        }
    }

    public function encrypt( $plain, expEncryptionKey $key, $algorithm, $aad )
    {
        $this->requireAvailable();
        if ( $algorithm === self::AEAD )
        {
            $secret = $this->secretKey( $key );
            $nonce = random_bytes( SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES );
            return $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt( (string)$plain, (string)$aad, $nonce, $secret );
        }
        if ( $algorithm === self::SEAL )
        {
            $public = $this->boxPublicKey( $key );
            return sodium_crypto_box_seal( sodium_crypto_generichash( (string)$aad, '', 32 ) . (string)$plain, $public );
        }
        throw new RuntimeException( "expEncryptionSodiumDriver: the algorithm '$algorithm' does not encrypt" );
    }

    public function decrypt( $payload, expEncryptionKey $key, $algorithm, $aad )
    {
        if ( !$this->availability()['available'] )
            return null;
        $payload = (string)$payload;
        try
        {
            if ( $algorithm === self::AEAD )
            {
                $secret = $key->secret();
                $nonceBytes = SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_NPUBBYTES;
                if ( $secret === null || strlen( $secret ) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES
                     || strlen( $payload ) < $nonceBytes + SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_ABYTES )
                    return null;
                $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt( substr( $payload, $nonceBytes ), (string)$aad,
                                                                            substr( $payload, 0, $nonceBytes ), $secret );
                return $plain === false ? null : $plain;
            }
            if ( $algorithm === self::SEAL )
            {
                $secret = $key->secret();
                if ( $secret === null || strlen( $secret ) !== SODIUM_CRYPTO_BOX_KEYPAIRBYTES )
                    return null;
                $opened = sodium_crypto_box_seal_open( $payload, $secret );
                if ( $opened === false || strlen( $opened ) < 32 )
                    return null;
                if ( !hash_equals( sodium_crypto_generichash( (string)$aad, '', 32 ), substr( $opened, 0, 32 ) ) )
                    return null;
                return (string)substr( $opened, 32 );
            }
        }
        catch ( Throwable $e )
        {
            return null;
        }
        return null;
    }

    public function sign( $data, expEncryptionKey $key, $algorithm )
    {
        $this->requireAvailable();
        $secret = $key->secret();
        if ( $algorithm !== self::SIGN || $secret === null || strlen( $secret ) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES )
            throw new RuntimeException( 'expEncryptionSodiumDriver: the key cannot sign' );
        return sodium_crypto_sign_detached( (string)$data, $secret );
    }

    public function verify( $data, $signature, expEncryptionKey $key, $algorithm )
    {
        if ( !$this->availability()['available'] || $algorithm !== self::SIGN || strlen( $key->publicKey ) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
             || strlen( (string)$signature ) !== SODIUM_CRYPTO_SIGN_BYTES )
            return false;
        try
        {
            return sodium_crypto_sign_verify_detached( (string)$signature, (string)$data, $key->publicKey );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    public function generateKey( array $options )
    {
        $this->requireAvailable();
        $kind = isset( $options['kind'] ) ? (string)$options['kind'] : expEncryptionKey::KIND_SECRET;
        $key = new expEncryptionKey( array( 'driver' => self::NAME, 'kind' => $kind, 'created' => time(),
                                            'label' => isset( $options['label'] ) ? (string)$options['label'] : '',
                                            'owner' => isset( $options['owner'] ) ? (string)$options['owner'] : 'site' ) );
        switch ( $kind )
        {
            case expEncryptionKey::KIND_SECRET:
                $key->algorithm = self::AEAD;
                $key->setSecret( sodium_crypto_aead_xchacha20poly1305_ietf_keygen() );
                break;
            case expEncryptionKey::KIND_BOX:
                $pair = sodium_crypto_box_keypair();
                $key->algorithm = self::SEAL;
                $key->publicKey = sodium_crypto_box_publickey( $pair );
                $key->setSecret( $pair );
                break;
            case expEncryptionKey::KIND_SIGN:
                $pair = sodium_crypto_sign_keypair();
                $key->algorithm = self::SIGN;
                $key->publicKey = sodium_crypto_sign_publickey( $pair );
                $key->setSecret( sodium_crypto_sign_secretkey( $pair ) );
                break;
            default:
                throw new RuntimeException( "expEncryptionSodiumDriver: unknown key kind '$kind'" );
        }
        $key->fingerprint = $this->fingerprint( $key );
        $key->id = 'sodium-' . substr( $key->fingerprint, 0, 16 );
        return $key;
    }

    public function fingerprint( expEncryptionKey $key )
    {
        if ( $key->publicKey !== '' )
            return bin2hex( sodium_crypto_generichash( $key->publicKey, '', 16 ) );
        $secret = $key->secret();
        if ( $secret === null )
            return '';
        // a keyed hash of a fixed label: identifies the key, tells nothing about it
        return bin2hex( sodium_crypto_generichash( 'expEncryption key fingerprint', $secret, 16 ) );
    }

    /**
     * @param expEncryptionKey $key
     * @return string
     */
    private function secretKey( expEncryptionKey $key )
    {
        $secret = $key->secret();
        if ( $secret === null || strlen( $secret ) !== SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES )
            throw new RuntimeException( "expEncryptionSodiumDriver: the secret part of the key '{$key->id}' is not here" );
        return $secret;
    }

    /**
     * @param expEncryptionKey $key
     * @return string
     */
    private function boxPublicKey( expEncryptionKey $key )
    {
        if ( strlen( $key->publicKey ) === SODIUM_CRYPTO_BOX_PUBLICKEYBYTES )
            return $key->publicKey;
        $secret = $key->secret();
        if ( $secret !== null && strlen( $secret ) === SODIUM_CRYPTO_BOX_KEYPAIRBYTES )
            return sodium_crypto_box_publickey( $secret );
        throw new RuntimeException( "expEncryptionSodiumDriver: the key '{$key->id}' has no X25519 public part" );
    }

    private function requireAvailable()
    {
        $availability = $this->availability();
        if ( !$availability['available'] )
            throw new RuntimeException( 'expEncryptionSodiumDriver: ' . $availability['reason'] );
    }
}

?>
