<?php
/**
 * File containing the expEncryptionX509Driver class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The X.509 driver of expEncryption: values encrypted to the key of an X.509 certificate, and signatures, with PHP's
 * openssl extension in memory (no binary, no file):
 *
 *   x509-ecdh-aes256gcm   an EC certificate (P-256, the default for new keys): an ephemeral key agreement (ECDH),
 *                         HKDF-SHA256, AES-256-GCM with the envelope header as associated data
 *   x509-rsa-aes256gcm    an RSA certificate (3072 bits for new keys): a random content key wrapped with RSA-OAEP,
 *                         AES-256-GCM
 *   x509-sha256           signatures: ECDSA or RSA with SHA-256 (openssl dgst -sha256 -verify reads them)
 *
 * New keys come with a self-signed certificate (the public part, PEM) and the private key (PEM) as the secret part in
 * the secret store; a certificate of a CA is imported as somebody's public key (importPublicKey()). S/MIME mail
 * (CMS) is made from the same keys by the mail part of the encryption system.
 *
 * Settings: encryption.ini [X509Settings] KeyType (ec, rsa), Curve (prime256v1), RSABits (3072), ValidDays.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionX509Driver implements expEncryptionDriver
{
    const NAME = 'x509';
    const ECDH = 'x509-ecdh-aes256gcm';
    const RSA = 'x509-rsa-aes256gcm';
    const SIGN = 'x509-sha256';

    public function name()
    {
        return self::NAME;
    }

    public function label()
    {
        return 'X.509 certificates (EC P-256 or RSA-3072, AES-256-GCM, signatures; S/MIME for mail)';
    }

    public function availability()
    {
        $ok = function_exists( 'openssl_pkey_new' ) && function_exists( 'openssl_pkey_derive' ) && in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true );
        return array( 'available' => $ok, 'native' => true, 'binary' => expEncryptionProcess::binary( 'X509Settings', 'OpenSSLBinary', array( 'openssl' ) ), 'version' => $ok && defined( 'OPENSSL_VERSION_TEXT' ) ? OPENSSL_VERSION_TEXT : '',
                      'reason' => $ok ? '' : 'the PHP extension openssl (with ECDH and AES-256-GCM) is not loaded' );
    }

    public function capabilities()
    {
        return array( 'encrypt', 'decrypt', 'seal', 'sign', 'verify', 'generate', 'mime' );
    }

    public function defaultAlgorithm( $purpose )
    {
        return $purpose === 'sign' ? self::SIGN : self::ECDH;
    }

    public function encrypt( $plain, expEncryptionKey $key, $algorithm, $aad )
    {
        $public = openssl_pkey_get_public( $key->publicKey );
        if ( $public === false )
            throw new RuntimeException( "expEncryptionX509Driver: the key '{$key->id}' has no certificate or public key" );
        $details = openssl_pkey_get_details( $public );
        $cek = null;
        if ( $details['type'] === OPENSSL_KEYTYPE_EC )
        {
            $ephemeral = openssl_pkey_new( array( 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => $details['ec']['curve_name'] ) );
            $shared = openssl_pkey_derive( $public, $ephemeral );
            $ephemeralPublic = self::der( openssl_pkey_get_details( $ephemeral )['key'] );
            if ( $shared === false || $ephemeralPublic === '' )
                throw new RuntimeException( 'expEncryptionX509Driver: the key agreement failed' );
            $cek = hash_hkdf( 'sha256', $shared, 32, 'expEncryption x509 ecdh', $ephemeralPublic );
            $head = pack( 'n', strlen( $ephemeralPublic ) ) . $ephemeralPublic;
        }
        else if ( $details['type'] === OPENSSL_KEYTYPE_RSA )
        {
            $cek = random_bytes( 32 );
            if ( !openssl_public_encrypt( $cek, $wrapped, $public, OPENSSL_PKCS1_OAEP_PADDING ) )
                throw new RuntimeException( 'expEncryptionX509Driver: RSA-OAEP failed' );
            $head = pack( 'n', strlen( $wrapped ) ) . $wrapped;
        }
        else
            throw new RuntimeException( 'expEncryptionX509Driver: only EC and RSA keys are supported' );
        $nonce = random_bytes( 12 );
        $tag = '';
        $cipher = openssl_encrypt( (string)$plain, 'aes-256-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, (string)$aad, 16 );
        if ( $cipher === false )
            throw new RuntimeException( 'expEncryptionX509Driver: AES-256-GCM failed' );
        return $head . $nonce . $tag . $cipher;
    }

    public function decrypt( $payload, expEncryptionKey $key, $algorithm, $aad )
    {
        try
        {
            $private = openssl_pkey_get_private( (string)$key->secret() );
            if ( $private === false || strlen( (string)$payload ) < 2 + 12 + 16 )
                return null;
            $length = unpack( 'n', substr( $payload, 0, 2 ) )[1];
            $head = substr( $payload, 2, $length );
            $rest = (string)substr( $payload, 2 + $length );
            if ( strlen( $head ) !== $length || strlen( $rest ) < 28 )
                return null;
            if ( $algorithm === self::ECDH )
            {
                $peer = openssl_pkey_get_public( self::pem( $head ) );
                $shared = $peer === false ? false : openssl_pkey_derive( $peer, $private );
                if ( $shared === false )
                    return null;
                $cek = hash_hkdf( 'sha256', $shared, 32, 'expEncryption x509 ecdh', $head );
            }
            else if ( $algorithm === self::RSA )
            {
                if ( !openssl_private_decrypt( $head, $cek, $private, OPENSSL_PKCS1_OAEP_PADDING ) )
                    return null;
            }
            else
                return null;
            $plain = openssl_decrypt( substr( $rest, 28 ), 'aes-256-gcm', $cek, OPENSSL_RAW_DATA, substr( $rest, 0, 12 ), substr( $rest, 12, 16 ), (string)$aad );
            return $plain === false ? null : $plain;
        }
        catch ( Throwable $e )
        {
            return null;
        }
    }

    /**
     * An S/MIME enveloped message (CMS, AES-256) of a MIME entity for several certificates, by the openssl binary: the
     * entity on stdin, the certificates on descriptors 3, 4 ... (Windows: files of the certificates, which are public).
     *
     * @param string $entity the MIME entity to protect (its headers and body)
     * @param expEncryptionKey[] $keys
     * @return array headers (name => value), body (base64 lines)
     */
    public function smimeEncrypt( $entity, array $keys )
    {
        $openssl = expEncryptionProcess::binary( 'X509Settings', 'OpenSSLBinary', array( 'openssl' ) );
        if ( $openssl === '' )
            throw new RuntimeException( 'expEncryptionX509Driver: S/MIME needs the openssl binary' );
        if ( !$keys )
            throw new RuntimeException( 'expEncryptionX509Driver: no recipient' );
        $command = array( $openssl, 'cms', '-encrypt', '-binary', '-aes256', '-outform', 'SMIME' );
        $inputs = array();
        $files = array();
        try
        {
            foreach ( array_values( $keys ) as $i => $key )
            {
                if ( @openssl_x509_read( $key->publicKey ) === false )
                    throw new RuntimeException( "expEncryptionX509Driver: the key '{$key->id}' has no certificate" );
                if ( expEncryptionProcess::isWindows() )
                {
                    $file = expEncryptionKeyStore::keyringDirectory() . '/smime-' . bin2hex( random_bytes( 8 ) ) . '.pem';
                    @mkdir( dirname( $file ), eZDir::dirMode( 0700 ), true );
                    file_put_contents( $file, $key->publicKey );
                    $files[] = $command[] = $file;
                }
                else
                {
                    $inputs[3 + $i] = $key->publicKey;
                    $command[] = '/dev/fd/' . ( 3 + $i );
                }
            }
            $result = expEncryptionProcess::run( $command, (string)$entity, $inputs );
        }
        finally
        {
            foreach ( $files as $file )
                @unlink( $file );
        }
        $parts = preg_split( '/\r?\n\r?\n/', (string)$result['stdout'], 2 );
        if ( $result['code'] !== 0 || count( $parts ) !== 2 )
            throw new RuntimeException( 'expEncryptionX509Driver: openssl could not make the S/MIME message' );
        $headers = array();
        foreach ( preg_split( '/\r?\n(?![ \t])/', $parts[0] ) as $line )
        {
            if ( strpos( $line, ':' ) !== false )
            {
                list( $name, $value ) = explode( ':', $line, 2 );
                $headers[trim( $name )] = trim( preg_replace( '/\s+/', ' ', $value ) );
            }
        }
        return array( 'headers' => $headers, 'body' => trim( $parts[1] ) . "\n" );
    }

    public function sign( $data, expEncryptionKey $key, $algorithm )
    {
        $private = openssl_pkey_get_private( (string)$key->secret() );
        if ( $private === false || !openssl_sign( (string)$data, $signature, $private, OPENSSL_ALGO_SHA256 ) )
            throw new RuntimeException( "expEncryptionX509Driver: the key '{$key->id}' cannot sign here" );
        return $signature;
    }

    public function verify( $data, $signature, expEncryptionKey $key, $algorithm )
    {
        $public = openssl_pkey_get_public( $key->publicKey );
        return $public !== false && openssl_verify( (string)$data, (string)$signature, $public, OPENSSL_ALGO_SHA256 ) === 1;
    }

    public function generateKey( array $options )
    {
        $type = isset( $options['type'] ) ? (string)$options['type'] : (string)expEncryption::setting( 'X509Settings', 'KeyType', 'ec' );
        $config = self::opensslConfig();
        if ( $type === 'rsa' )
            $settings = array( 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => max( 2048, (int)expEncryption::setting( 'X509Settings', 'RSABits', 3072 ) ) );
        else
            $settings = array( 'private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => (string)expEncryption::setting( 'X509Settings', 'Curve', 'prime256v1' ) );
        $private = openssl_pkey_new( $settings + $config );
        if ( $private === false )
            throw new RuntimeException( 'expEncryptionX509Driver: openssl could not make the key' );
        $name = isset( $options['label'] ) && trim( (string)$options['label'] ) !== '' ? trim( (string)$options['label'] ) : 'Exponential ' . ( $options['owner'] ?? 'site' ) . ' key';
        $csr = openssl_csr_new( array( 'commonName' => mb_substr( $name, 0, 64 ), 'organizationName' => 'Exponential' ), $private, array( 'digest_alg' => 'sha256' ) + $config );
        $certificate = $csr === false ? false : openssl_csr_sign( $csr, null, $private, max( 1, (int)expEncryption::setting( 'X509Settings', 'ValidDays', 3650 ) ),
                                                                   array( 'digest_alg' => 'sha256' ) + $config, random_int( 1, PHP_INT_MAX ) );
        if ( $certificate === false || !openssl_x509_export( $certificate, $pem ) || !openssl_pkey_export( $private, $privatePem, null, $config ) )
            throw new RuntimeException( 'expEncryptionX509Driver: openssl could not make the certificate' );
        $key = new expEncryptionKey( array( 'driver' => self::NAME, 'kind' => expEncryptionKey::KIND_BOX,
                                            'algorithm' => $type === 'rsa' ? self::RSA : self::ECDH, 'owner' => isset( $options['owner'] ) ? (string)$options['owner'] : 'site',
                                            'label' => $name, 'public_key' => $pem, 'created' => time() ) );
        $key->setSecret( $privatePem );
        $key->fingerprint = $this->fingerprint( $key );
        $key->id = 'x509-' . substr( $key->fingerprint, 0, 16 );
        return $key;
    }

    /**
     * A certificate of somebody (PEM) as an expEncryptionKey.
     *
     * @param string $pem
     * @param string $owner
     * @return expEncryptionKey
     */
    public function importPublicKey( $pem, $owner = '' )
    {
        $certificate = @openssl_x509_read( (string)$pem );
        if ( $certificate === false || !openssl_x509_export( $certificate, $clean ) )
            throw new RuntimeException( 'expEncryptionX509Driver: not an X.509 certificate (PEM)' );
        $details = openssl_pkey_get_details( openssl_pkey_get_public( $certificate ) );
        $parsed = openssl_x509_parse( $certificate );
        $key = new expEncryptionKey( array( 'driver' => self::NAME, 'kind' => expEncryptionKey::KIND_PUBLIC,
                                            'algorithm' => $details['type'] === OPENSSL_KEYTYPE_RSA ? self::RSA : self::ECDH, 'owner' => (string)$owner,
                                            'label' => (string)( $parsed['subject']['CN'] ?? $parsed['name'] ?? '' ), 'public_key' => $clean, 'created' => time() ) );
        $key->fingerprint = $this->fingerprint( $key );
        $key->id = 'x509-' . substr( $key->fingerprint, 0, 16 );
        return $key;
    }

    /** The SHA-256 fingerprint of the certificate (hex, as openssl x509 -fingerprint -sha256 shows it without colons) */
    public function fingerprint( expEncryptionKey $key )
    {
        $certificate = @openssl_x509_read( $key->publicKey );
        return $certificate === false ? '' : (string)openssl_x509_fingerprint( $certificate, 'sha256' );
    }

    /**
     * @param string $pem
     * @return string
     */
    protected static function der( $pem )
    {
        return preg_match( '/-----BEGIN PUBLIC KEY-----(.*?)-----END PUBLIC KEY-----/s', (string)$pem, $m ) ? (string)base64_decode( preg_replace( '/\s+/', '', $m[1] ) ) : '';
    }

    /**
     * @param string $der
     * @return string
     */
    protected static function pem( $der )
    {
        return "-----BEGIN PUBLIC KEY-----\n" . implode( "\n", str_split( base64_encode( $der ), 64 ) ) . "\n-----END PUBLIC KEY-----\n";
    }

    /** @return array the openssl.cnf to use where PHP has none (Windows: [X509Settings] OpenSSLConfig) */
    protected static function opensslConfig()
    {
        $file = (string)expEncryption::setting( 'X509Settings', 'OpenSSLConfig', '' );
        return $file !== '' && is_file( $file ) ? array( 'config' => $file ) : array();
    }
}

?>
