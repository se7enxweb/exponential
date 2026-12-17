<?php
/**
 * File containing the expEncryptionSSHDriver class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The SSH key driver of expEncryption: values encrypted to SSH public keys in the age format (age-encryption.org/v1),
 * and SSH signatures (the SSHSIG format of ssh-keygen -Y sign). Everything for Ed25519 keys is done in PHP with sodium
 * (no binary, the same on every platform):
 *
 *   age-ssh-ed25519   encrypted to an ssh-ed25519 key: the age "ssh-ed25519" recipient, read by age, rage and this driver
 *   age-ssh-rsa       encrypted to an ssh-rsa key (a user's): the age "ssh-rsa" recipient, RSA-OAEP with SHA-256 by the
 *                     openssl binary (the public key on descriptor 3; Windows: a file of the public key); decrypting
 *                     ssh-rsa is the key owner's job, the server's own SSH keys are Ed25519
 *   sshsig-ed25519    a detached SSH signature (namespace "exponential" or the one asked for), verified by
 *                     ssh-keygen -Y verify and by this driver
 *
 * Keys made here are Ed25519: the public part in the OpenSSH line format (ssh-ed25519 AAAA... comment), the secret
 * part as an unencrypted OpenSSH private key (-----BEGIN OPENSSH PRIVATE KEY-----), kept in the secret store only.
 * An envelope binds its header by sealing its SHA-256 in front of the text; a payload made without a header is a
 * plain age file (age -d -i key).
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionSSHDriver implements expEncryptionDriver
{
    const NAME = 'ssh';
    const ED25519 = 'age-ssh-ed25519';
    const RSA = 'age-ssh-rsa';
    const SIGN = 'sshsig-ed25519';
    const NAMESPACE_DEFAULT = 'exponential';
    const CHUNK = 65536;

    public function name()
    {
        return self::NAME;
    }

    public function label()
    {
        return 'SSH keys (age format to ssh-ed25519 and ssh-rsa keys, SSH signatures)';
    }

    public function availability()
    {
        $ok = function_exists( 'sodium_crypto_scalarmult' ) && function_exists( 'sodium_crypto_sign_ed25519_pk_to_curve25519' );
        $openssl = expEncryptionProcess::binary( 'SSHSettings', 'OpenSSLBinary', array( 'openssl' ) );
        return array( 'available' => $ok, 'native' => true, 'binary' => $openssl,
                      'version' => $ok && defined( 'SODIUM_LIBRARY_VERSION' ) ? (string)SODIUM_LIBRARY_VERSION : '',
                      'reason' => $ok ? ( $openssl === '' ? 'ssh-rsa recipients need the openssl binary' : '' ) : 'the PHP extension sodium is not loaded' );
    }

    public function capabilities()
    {
        return array( 'encrypt', 'decrypt', 'seal', 'sign', 'verify', 'generate' );
    }

    public function defaultAlgorithm( $purpose )
    {
        return $purpose === 'sign' ? self::SIGN : self::ED25519;
    }

    public function encrypt( $plain, expEncryptionKey $key, $algorithm, $aad )
    {
        $data = (string)$aad === '' ? (string)$plain : hash( 'sha256', (string)$aad, true ) . (string)$plain;
        $public = self::parsePublicKey( $key->publicKey );
        if ( $public === null )
            throw new RuntimeException( "expEncryptionSSHDriver: the key '{$key->id}' has no SSH public key" );
        $fileKey = random_bytes( 16 );
        if ( $public['type'] === 'ssh-ed25519' )
            $stanza = self::ed25519Stanza( $public, $fileKey );
        else if ( $public['type'] === 'ssh-rsa' )
            $stanza = $this->rsaStanza( $public, $fileKey );
        else
            throw new RuntimeException( "expEncryptionSSHDriver: '{$public['type']}' keys are not supported (ssh-ed25519, ssh-rsa)" );
        return self::ageFile( array( $stanza ), $fileKey, $data );
    }

    public function decrypt( $payload, expEncryptionKey $key, $algorithm, $aad )
    {
        try
        {
            $private = self::parsePrivateKey( (string)$key->secret() );
            if ( $private === null )
                return null;
            $file = self::readAgeFile( (string)$payload );
            if ( $file === null )
                return null;
            $fileKey = null;
            foreach ( $file['stanzas'] as $stanza )
            {
                if ( $stanza['args'][0] === 'ssh-ed25519' && count( $stanza['args'] ) === 3 )
                {
                    $fileKey = self::openEd25519Stanza( $stanza, $private );
                    if ( $fileKey !== null )
                        break;
                }
            }
            if ( $fileKey === null || !hash_equals( self::headerMac( $fileKey, $file['header'] ), $file['mac'] ) )
                return null;
            $plain = self::openPayload( $fileKey, $file['payload'] );
        }
        catch ( Throwable $e )
        {
            return null;
        }
        if ( $plain === null )
            return null;
        if ( (string)$aad === '' )
            return $plain;
        if ( strlen( $plain ) < 32 || !hash_equals( hash( 'sha256', (string)$aad, true ), substr( $plain, 0, 32 ) ) )
            return null;
        return (string)substr( $plain, 32 );
    }

    public function sign( $data, expEncryptionKey $key, $algorithm )
    {
        $private = self::parsePrivateKey( (string)$key->secret() );
        if ( $private === null )
            throw new RuntimeException( "expEncryptionSSHDriver: the secret part of '{$key->id}' is not here" );
        return self::sshsig( (string)$data, $private, self::NAMESPACE_DEFAULT );
    }

    public function verify( $data, $signature, expEncryptionKey $key, $algorithm )
    {
        $public = self::parsePublicKey( $key->publicKey );
        return $public !== null && $public['type'] === 'ssh-ed25519' && self::verifySshsig( (string)$data, (string)$signature, $public, self::NAMESPACE_DEFAULT );
    }

    public function generateKey( array $options )
    {
        $pair = sodium_crypto_sign_keypair();
        $pk = sodium_crypto_sign_publickey( $pair );
        $sk = sodium_crypto_sign_secretkey( $pair );
        $comment = isset( $options['label'] ) && trim( (string)$options['label'] ) !== '' ? preg_replace( '/\s+/', '-', trim( (string)$options['label'] ) )
                 : 'exponential-' . ( isset( $options['owner'] ) ? str_replace( ':', '-', (string)$options['owner'] ) : 'site' );
        $line = 'ssh-ed25519 ' . base64_encode( self::sshString( 'ssh-ed25519' ) . self::sshString( $pk ) ) . ' ' . $comment;
        $key = new expEncryptionKey( array( 'driver' => self::NAME, 'kind' => expEncryptionKey::KIND_BOX, 'algorithm' => self::ED25519,
                                            'owner' => isset( $options['owner'] ) ? (string)$options['owner'] : 'site',
                                            'label' => isset( $options['label'] ) ? (string)$options['label'] : $comment,
                                            'public_key' => $line, 'created' => time() ) );
        $key->setSecret( self::openSshPrivateKey( $pk, $sk, $comment ) );
        $key->fingerprint = $this->fingerprint( $key );
        $key->id = 'ssh-' . substr( bin2hex( base64_decode( substr( $key->fingerprint, 7 ) . '=' ) ), 0, 16 );
        return $key;
    }

    /**
     * A user's SSH public key (ssh-ed25519 or ssh-rsa line) as an expEncryptionKey.
     *
     * @param string $line
     * @param string $owner
     * @return expEncryptionKey
     */
    public function importPublicKey( $line, $owner = '' )
    {
        $public = self::parsePublicKey( trim( (string)$line ) );
        if ( $public === null || !in_array( $public['type'], array( 'ssh-ed25519', 'ssh-rsa' ), true ) )
            throw new RuntimeException( 'expEncryptionSSHDriver: not an ssh-ed25519 or ssh-rsa public key' );
        $key = new expEncryptionKey( array( 'driver' => self::NAME, 'kind' => expEncryptionKey::KIND_PUBLIC,
                                            'algorithm' => $public['type'] === 'ssh-rsa' ? self::RSA : self::ED25519, 'owner' => (string)$owner,
                                            'label' => $public['comment'], 'public_key' => trim( (string)$line ), 'created' => time() ) );
        $key->fingerprint = $this->fingerprint( $key );
        $key->id = 'ssh-' . substr( bin2hex( base64_decode( substr( $key->fingerprint, 7 ) . '=' ) ), 0, 16 );
        return $key;
    }

    /** The OpenSSH fingerprint: SHA256:<base64 without padding> of the key's wire form, as ssh-keygen -l shows it */
    public function fingerprint( expEncryptionKey $key )
    {
        $public = self::parsePublicKey( $key->publicKey );
        return $public === null ? '' : 'SHA256:' . rtrim( base64_encode( hash( 'sha256', $public['wire'], true ) ), '=' );
    }

    // ---- the age format ----

    /**
     * @param array $stanzas each array( args (string[]), body (binary) )
     * @param string $fileKey
     * @param string $data
     * @return string
     */
    public static function ageFile( array $stanzas, $fileKey, $data )
    {
        $header = "age-encryption.org/v1\n";
        foreach ( $stanzas as $stanza )
        {
            $header .= '-> ' . implode( ' ', $stanza['args'] ) . "\n";
            $body = self::b64( $stanza['body'] );
            $header .= ( $body === '' ? '' : implode( "\n", str_split( $body, 64 ) ) ) . "\n";
            if ( strlen( $body ) % 64 === 0 && $body !== '' )
                $header .= "\n";
        }
        $header .= '---';
        $nonce = random_bytes( 16 );
        return $header . ' ' . self::b64( self::headerMac( $fileKey, $header ) ) . "\n" . $nonce . self::sealPayload( $fileKey, $nonce, $data );
    }

    /**
     * Reads an age file (binary format).
     *
     * @param string $file
     * @return array|null header (up to and with ---), mac (binary), stanzas, payload (nonce and chunks)
     */
    public static function readAgeFile( $file )
    {
        if ( strncmp( $file, "age-encryption.org/v1\n", 22 ) !== 0 )
            return null;
        $end = strpos( $file, "\n--- " );
        if ( $end === false )
            return null;
        $macEnd = strpos( $file, "\n", $end + 5 );
        if ( $macEnd === false )
            return null;
        $header = substr( $file, 0, $end + 4 );
        $mac = self::unb64( substr( $file, $end + 5, $macEnd - $end - 5 ) );
        $stanzas = array();
        $lines = explode( "\n", substr( $file, 22, $end - 22 + 1 ) );
        $current = null;
        foreach ( $lines as $line )
        {
            if ( strncmp( $line, '-> ', 3 ) === 0 )
            {
                if ( $current !== null )
                    $stanzas[] = $current;
                $current = array( 'args' => explode( ' ', substr( $line, 3 ) ), 'body' => '' );
            }
            else if ( $current !== null && $line !== '' )
                $current['body'] .= $line;
        }
        if ( $current !== null )
            $stanzas[] = $current;
        foreach ( $stanzas as $i => $stanza )
            $stanzas[$i]['body'] = (string)self::unb64( $stanza['body'] );
        return $mac === null ? null : array( 'header' => $header, 'mac' => $mac, 'stanzas' => $stanzas, 'payload' => substr( $file, $macEnd + 1 ) );
    }

    /**
     * @param string $fileKey
     * @param string $header
     * @return string
     */
    public static function headerMac( $fileKey, $header )
    {
        return hash_hmac( 'sha256', $header, self::hkdf( $fileKey, '', 'header' ), true );
    }

    /**
     * @param string $fileKey
     * @param string $nonce
     * @param string $data
     * @return string
     */
    public static function sealPayload( $fileKey, $nonce, $data )
    {
        $key = self::hkdf( $fileKey, $nonce, 'payload' );
        $chunks = $data === '' ? array( '' ) : str_split( $data, self::CHUNK );
        $out = '';
        $last = count( $chunks ) - 1;
        foreach ( $chunks as $i => $chunk )
            $out .= sodium_crypto_aead_chacha20poly1305_ietf_encrypt( $chunk, '', self::streamNonce( $i, $i === $last ), $key );
        return $out;
    }

    /**
     * @param string $fileKey
     * @param string $payload nonce and chunks
     * @return string|null
     */
    public static function openPayload( $fileKey, $payload )
    {
        if ( strlen( $payload ) < 16 + 16 )
            return null;
        $key = self::hkdf( $fileKey, substr( $payload, 0, 16 ), 'payload' );
        $rest = substr( $payload, 16 );
        $size = self::CHUNK + 16;
        $out = '';
        for ( $i = 0; ; $i++ )
        {
            $chunk = (string)substr( $rest, $i * $size, $size );
            $isLast = strlen( $rest ) <= ( $i + 1 ) * $size;
            $plain = sodium_crypto_aead_chacha20poly1305_ietf_decrypt( $chunk, '', self::streamNonce( $i, $isLast ), $key );
            if ( $plain === false || ( $plain === '' && $i > 0 ) )
                return null;
            $out .= $plain;
            if ( $isLast )
                return $out;
        }
    }

    /**
     * @param int $counter
     * @param bool $last
     * @return string 12 bytes
     */
    protected static function streamNonce( $counter, $last )
    {
        return str_repeat( "\0", 3 ) . pack( 'J', $counter ) . ( $last ? "\x01" : "\x00" );
    }

    /**
     * The ssh-ed25519 stanza of age.
     *
     * @param array $public
     * @param string $fileKey
     * @return array
     */
    protected static function ed25519Stanza( array $public, $fileKey )
    {
        $recipient = sodium_crypto_sign_ed25519_pk_to_curve25519( $public['key'] );
        $tweak = self::hkdf( '', $public['wire'], 'age-encryption.org/v1/ssh-ed25519' );
        $ephemeral = random_bytes( 32 );
        $share = sodium_crypto_scalarmult_base( $ephemeral );
        $shared = sodium_crypto_scalarmult( $tweak, sodium_crypto_scalarmult( $ephemeral, $recipient ) );
        $wrap = self::hkdf( $shared, $share . $recipient, 'age-encryption.org/v1/ssh-ed25519' );
        $body = sodium_crypto_aead_chacha20poly1305_ietf_encrypt( $fileKey, '', str_repeat( "\0", 12 ), $wrap );
        return array( 'args' => array( 'ssh-ed25519', self::b64( substr( hash( 'sha256', $public['wire'], true ), 0, 4 ) ), self::b64( $share ) ),
                      'body' => $body );
    }

    /**
     * @param array $stanza
     * @param array $private
     * @return string|null the file key
     */
    protected static function openEd25519Stanza( array $stanza, array $private )
    {
        if ( !hash_equals( self::b64( substr( hash( 'sha256', $private['wire'], true ), 0, 4 ) ), $stanza['args'][1] ) )
            return null;
        $share = self::unb64( $stanza['args'][2] );
        if ( $share === null || strlen( $share ) !== 32 || strlen( $stanza['body'] ) !== 32 )
            return null;
        $secret = sodium_crypto_sign_ed25519_sk_to_curve25519( $private['secret'] );
        $recipient = sodium_crypto_sign_ed25519_pk_to_curve25519( $private['key'] );
        $tweak = self::hkdf( '', $private['wire'], 'age-encryption.org/v1/ssh-ed25519' );
        $shared = sodium_crypto_scalarmult( $tweak, sodium_crypto_scalarmult( $secret, $share ) );
        $wrap = self::hkdf( $shared, $share . $recipient, 'age-encryption.org/v1/ssh-ed25519' );
        $fileKey = sodium_crypto_aead_chacha20poly1305_ietf_decrypt( $stanza['body'], '', str_repeat( "\0", 12 ), $wrap );
        return $fileKey === false ? null : $fileKey;
    }

    /**
     * The ssh-rsa stanza of age: RSA-OAEP, SHA-256, label "age-encryption.org/v1/ssh-rsa", by the openssl binary.
     *
     * @param array $public
     * @param string $fileKey
     * @return array
     */
    protected function rsaStanza( array $public, $fileKey )
    {
        $openssl = expEncryptionProcess::binary( 'SSHSettings', 'OpenSSLBinary', array( 'openssl' ) );
        if ( $openssl === '' )
            throw new RuntimeException( 'expEncryptionSSHDriver: ssh-rsa recipients need the openssl binary' );
        $pem = self::rsaPem( $public['wire'] );
        $options = array( '-pkeyopt', 'rsa_padding_mode:oaep', '-pkeyopt', 'rsa_oaep_md:sha256', '-pkeyopt', 'rsa_mgf1_md:sha256',
                          '-pkeyopt', 'rsa_oaep_label:' . bin2hex( 'age-encryption.org/v1/ssh-rsa' ) );
        if ( expEncryptionProcess::isWindows() )
        {
            $file = expEncryptionKeyStore::keyringDirectory() . '/rsa-' . bin2hex( random_bytes( 8 ) ) . '.pem';
            @mkdir( dirname( $file ), eZDir::dirMode( 0700 ), true );
            file_put_contents( $file, $pem );
            try
            {
                $result = expEncryptionProcess::run( array_merge( array( $openssl, 'pkeyutl', '-encrypt', '-pubin', '-inkey', $file ), $options ), $fileKey );
            }
            finally
            {
                @unlink( $file );
            }
        }
        else
            $result = expEncryptionProcess::run( array_merge( array( $openssl, 'pkeyutl', '-encrypt', '-pubin', '-inkey', '/dev/fd/3' ), $options ),
                                                 $fileKey, array( 3 => $pem ) );
        if ( $result['code'] !== 0 || $result['stdout'] === '' )
            throw new RuntimeException( 'expEncryptionSSHDriver: openssl could not encrypt to the ssh-rsa key' );
        return array( 'args' => array( 'ssh-rsa', self::b64( substr( hash( 'sha256', $public['wire'], true ), 0, 4 ) ) ), 'body' => $result['stdout'] );
    }

    // ---- SSH signatures (SSHSIG) ----

    /**
     * An armored SSH signature of data (as ssh-keygen -Y sign -n <namespace> writes it).
     *
     * @param string $data
     * @param array $private
     * @param string $namespace
     * @return string
     */
    public static function sshsig( $data, array $private, $namespace )
    {
        $signed = 'SSHSIG' . self::sshString( $namespace ) . self::sshString( '' ) . self::sshString( 'sha512' ) . self::sshString( hash( 'sha512', $data, true ) );
        $signature = self::sshString( 'ssh-ed25519' ) . self::sshString( sodium_crypto_sign_detached( $signed, $private['secret'] ) );
        $blob = 'SSHSIG' . pack( 'N', 1 ) . self::sshString( $private['wire'] ) . self::sshString( $namespace ) . self::sshString( '' )
              . self::sshString( 'sha512' ) . self::sshString( $signature );
        return "-----BEGIN SSH SIGNATURE-----\n" . implode( "\n", str_split( base64_encode( $blob ), 70 ) ) . "\n-----END SSH SIGNATURE-----\n";
    }

    /**
     * @param string $data
     * @param string $armored
     * @param array $public
     * @param string $namespace
     * @return bool
     */
    public static function verifySshsig( $data, $armored, array $public, $namespace )
    {
        if ( !preg_match( '/-----BEGIN SSH SIGNATURE-----(.*?)-----END SSH SIGNATURE-----/s', $armored, $m ) )
            return false;
        $blob = base64_decode( preg_replace( '/\s+/', '', $m[1] ), true );
        if ( $blob === false || strncmp( $blob, 'SSHSIG', 6 ) !== 0 )
            return false;
        $offset = 6;
        $version = unpack( 'N', substr( $blob, $offset, 4 ) );
        $offset += 4;
        $fields = array();
        for ( $i = 0; $i < 5; $i++ )
        {
            $field = self::readString( $blob, $offset );
            if ( $field === null )
                return false;
            $fields[] = $field;
        }
        list( $wire, $ns, , $hashAlgorithm, $signature ) = $fields;
        if ( !$version || $version[1] !== 1 || !hash_equals( $public['wire'], $wire ) || $ns !== $namespace
             || !in_array( $hashAlgorithm, array( 'sha256', 'sha512' ), true ) )
            return false;
        $o = 0;
        $type = self::readString( $signature, $o );
        $raw = self::readString( $signature, $o );
        if ( $type !== 'ssh-ed25519' || $raw === null || strlen( $raw ) !== SODIUM_CRYPTO_SIGN_BYTES )
            return false;
        $signed = 'SSHSIG' . self::sshString( $namespace ) . self::sshString( '' ) . self::sshString( $hashAlgorithm ) . self::sshString( hash( $hashAlgorithm, $data, true ) );
        return sodium_crypto_sign_verify_detached( $raw, $signed, $public['key'] );
    }

    // ---- keys ----

    /**
     * An OpenSSH public key line.
     *
     * @param string $line
     * @return array|null type, wire, key (ed25519: 32 bytes; rsa: the wire form), comment
     */
    public static function parsePublicKey( $line )
    {
        if ( !preg_match( '/^(ssh-ed25519|ssh-rsa|ecdsa-sha2-nistp256)\s+([A-Za-z0-9+\/=]+)(?:\s+(.*))?$/', trim( (string)$line ), $m ) )
            return null;
        $wire = base64_decode( $m[2], true );
        if ( $wire === false )
            return null;
        $o = 0;
        if ( self::readString( $wire, $o ) !== $m[1] )
            return null;
        $key = $wire;
        if ( $m[1] === 'ssh-ed25519' )
        {
            $key = self::readString( $wire, $o );
            if ( $key === null || strlen( $key ) !== 32 )
                return null;
        }
        return array( 'type' => $m[1], 'wire' => $wire, 'key' => $key, 'comment' => isset( $m[3] ) ? trim( $m[3] ) : '' );
    }

    /**
     * An unencrypted OpenSSH ed25519 private key.
     *
     * @param string $text
     * @return array|null wire, key (32), secret (64), comment
     */
    public static function parsePrivateKey( $text )
    {
        if ( !preg_match( '/-----BEGIN OPENSSH PRIVATE KEY-----(.*?)-----END OPENSSH PRIVATE KEY-----/s', (string)$text, $m ) )
            return null;
        $blob = base64_decode( preg_replace( '/\s+/', '', $m[1] ), true );
        if ( $blob === false || strncmp( $blob, "openssh-key-v1\0", 15 ) !== 0 )
            return null;
        $o = 15;
        $cipher = self::readString( $blob, $o );
        $kdf = self::readString( $blob, $o );
        self::readString( $blob, $o );
        if ( $cipher !== 'none' || $kdf !== 'none' )
            return null;
        $o += 4;
        $wire = self::readString( $blob, $o );
        $section = self::readString( $blob, $o );
        if ( $section === null || $wire === null )
            return null;
        $p = 8;
        $type = self::readString( $section, $p );
        $pk = self::readString( $section, $p );
        $sk = self::readString( $section, $p );
        $comment = (string)self::readString( $section, $p );
        if ( $type !== 'ssh-ed25519' || $pk === null || strlen( $pk ) !== 32 || $sk === null || strlen( $sk ) !== 64 )
            return null;
        return array( 'wire' => $wire, 'key' => $pk, 'secret' => $sk, 'comment' => $comment );
    }

    /**
     * An unencrypted OpenSSH private key of an Ed25519 pair (what ssh-keygen -t ed25519 -N '' writes).
     *
     * @param string $pk
     * @param string $sk
     * @param string $comment
     * @return string
     */
    public static function openSshPrivateKey( $pk, $sk, $comment )
    {
        $wire = self::sshString( 'ssh-ed25519' ) . self::sshString( $pk );
        $check = random_bytes( 4 );
        $section = $check . $check . self::sshString( 'ssh-ed25519' ) . self::sshString( $pk ) . self::sshString( $sk ) . self::sshString( (string)$comment );
        for ( $i = 1; strlen( $section ) % 8 !== 0; $i++ )
            $section .= chr( $i );
        $blob = "openssh-key-v1\0" . self::sshString( 'none' ) . self::sshString( 'none' ) . self::sshString( '' ) . pack( 'N', 1 )
              . self::sshString( $wire ) . self::sshString( $section );
        return "-----BEGIN OPENSSH PRIVATE KEY-----\n" . implode( "\n", str_split( base64_encode( $blob ), 70 ) ) . "\n-----END OPENSSH PRIVATE KEY-----\n";
    }

    /**
     * The PEM public key of an ssh-rsa wire form.
     *
     * @param string $wire
     * @return string
     */
    protected static function rsaPem( $wire )
    {
        $o = 0;
        self::readString( $wire, $o );
        $e = self::readString( $wire, $o );
        $n = self::readString( $wire, $o );
        $int = function ( $bytes ) {
            $bytes = ltrim( (string)$bytes, "\0" );
            if ( $bytes === '' || ord( $bytes[0] ) & 0x80 )
                $bytes = "\0" . $bytes;
            return "\x02" . self::derLength( strlen( $bytes ) ) . $bytes;
        };
        $rsa = $int( $n ) . $int( $e );
        $rsa = "\x30" . self::derLength( strlen( $rsa ) ) . $rsa;
        $bits = "\x03" . self::derLength( strlen( $rsa ) + 1 ) . "\0" . $rsa;
        $algorithm = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
        $spki = "\x30" . self::derLength( strlen( $algorithm ) + strlen( $bits ) ) . $algorithm . $bits;
        return "-----BEGIN PUBLIC KEY-----\n" . implode( "\n", str_split( base64_encode( $spki ), 64 ) ) . "\n-----END PUBLIC KEY-----\n";
    }

    /**
     * @param int $length
     * @return string
     */
    protected static function derLength( $length )
    {
        if ( $length < 0x80 )
            return chr( $length );
        $bytes = ltrim( pack( 'N', $length ), "\0" );
        return chr( 0x80 | strlen( $bytes ) ) . $bytes;
    }

    // ---- helpers ----

    /**
     * HKDF-SHA256 (RFC 5869) with 32 bytes of output; hash_hkdf() refuses the empty key material age uses.
     *
     * @param string $ikm
     * @param string $salt
     * @param string $info
     * @return string
     */
    public static function hkdf( $ikm, $salt, $info )
    {
        $prk = hash_hmac( 'sha256', (string)$ikm, $salt === '' ? str_repeat( "\0", 32 ) : (string)$salt, true );
        return hash_hmac( 'sha256', (string)$info . "\x01", $prk, true );
    }

    /**
     * @param string $value
     * @return string
     */
    public static function sshString( $value )
    {
        return pack( 'N', strlen( (string)$value ) ) . (string)$value;
    }

    /**
     * @param string $data
     * @param int $offset
     * @return string|null
     */
    protected static function readString( $data, &$offset )
    {
        if ( strlen( (string)$data ) < $offset + 4 )
            return null;
        $length = unpack( 'N', substr( $data, $offset, 4 ) )[1];
        if ( strlen( $data ) < $offset + 4 + $length )
            return null;
        $value = (string)substr( $data, $offset + 4, $length );
        $offset += 4 + $length;
        return $value;
    }

    /** base64 without padding, as age writes it */
    protected static function b64( $bytes )
    {
        return rtrim( base64_encode( (string)$bytes ), '=' );
    }

    /**
     * @param string $text
     * @return string|null
     */
    protected static function unb64( $text )
    {
        if ( preg_match( '/^[A-Za-z0-9+\/]*$/', (string)$text ) !== 1 )
            return null;
        $decoded = base64_decode( $text . str_repeat( '=', ( 4 - strlen( $text ) % 4 ) % 4 ), true );
        return $decoded === false ? null : $decoded;
    }
}

?>
