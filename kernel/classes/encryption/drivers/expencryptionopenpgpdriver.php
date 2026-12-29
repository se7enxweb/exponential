<?php
/**
 * File containing the expEncryptionOpenPGPDriver class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The OpenPGP driver of expEncryption: GnuPG, run as gpg through pipes (expEncryptionProcess; never a file of plain
 * text), in its own home directory below the keyring directory (encryption.ini [KeySettings] KeyringDirectory,
 * outside the web root). Gpg4win's gpg.exe on Windows ([OpenPGPSettings] Binary[win32]).
 *
 *   openpgp   a value encrypted to an OpenPGP key (the site's key pair, or a user's public key); the key pair decrypts
 *   openpgp   also the signature algorithm: detached signatures of the key pair
 *
 * New keys: an Ed25519 primary key (sign, certify) with a Curve25519 subkey (encrypt), no expiry
 * ([OpenPGPSettings] KeyAlgorithm=ed25519, SubkeyAlgorithm=cv25519). A key's secret part is kept twice: in the
 * keyring of the node, protected by a random passphrase, and as the secret store's value (JSON of the passphrase, the
 * armored secret key and gpg-agent's own key files, all protected by the passphrase). A node whose keyring lacks the
 * key takes it from the secret store on first use, so every node of a cluster decrypts: it writes the agent's key
 * files and imports the public part. The armored secret key (any OpenPGP program, keys stored before 6.0.15) is
 * imported only when the agent's files are missing: an imported OpenPGP secret key is converted by gpg-agent on its
 * first use, and with libgcrypt 1.12.0 (Ubuntu 26.04) that conversion refused about one key in seventeen with "Bad
 * passphrase"; the agent's own files need no conversion.
 *
 * Envelopes bind their header by sealing its SHA-256 in front of the text; a payload made without a header (an
 * empty $aad: mail, files for other people) is a plain OpenPGP message any OpenPGP program reads.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionOpenPGPDriver implements expEncryptionDriver
{
    const NAME = 'openpgp';
    const ALGORITHM = 'openpgp';

    /** @var string|null the home directory (tests) */
    protected $home = null;

    /** @var string|null */
    protected $binary = null;

    /** @var array fingerprint => true: keys known to be in the keyring in this process */
    protected $present = array();

    /** @var string why the last decrypt() returned null ('' after one that succeeded) */
    protected $lastError = '';

    /**
     * @param string|null $home the GnuPG home directory (default: <keyring directory>/gnupg)
     * @param string|null $binary
     */
    public function __construct( $home = null, $binary = null )
    {
        $this->home = $home;
        $this->binary = $binary;
    }

    public function name()
    {
        return self::NAME;
    }

    public function label()
    {
        return 'OpenPGP (GnuPG: Curve25519 keys, encryption to users\' public keys, signatures)';
    }

    public function availability()
    {
        $binary = $this->binary();
        if ( $binary === '' )
            return array( 'available' => false, 'native' => false, 'binary' => '', 'version' => '',
                          'reason' => 'gpg was not found (encryption.ini [OpenPGPSettings] Binary[]' .
                                      ( expEncryptionProcess::isWindows() ? '; Gpg4win, not the gpg of Git for Windows)' : ')' ) );
        try
        {
            $result = expEncryptionProcess::run( array( $binary, '--version' ), '', array(), null, 15 );
        }
        catch ( Throwable $e )
        {
            return array( 'available' => false, 'native' => false, 'binary' => $binary, 'version' => '', 'reason' => $e->getMessage() );
        }
        $version = preg_match( '/^gpg \(GnuPG[^)]*\) ([0-9.]+)/m', $result['stdout'], $m ) ? $m[1] : '';
        $ok = $result['code'] === 0 && version_compare( $version, '2.1', '>=' );
        return array( 'available' => $ok, 'native' => false, 'binary' => $binary, 'version' => $version,
                      'reason' => $ok ? '' : 'GnuPG 2.1 or later is needed (found ' . ( $version ?: 'none' ) . ')' );
    }

    public function capabilities()
    {
        return array( 'encrypt', 'decrypt', 'seal', 'sign', 'verify', 'generate', 'mime' );
    }

    public function defaultAlgorithm( $purpose )
    {
        return self::ALGORITHM;
    }

    public function encrypt( $plain, expEncryptionKey $key, $algorithm, $aad )
    {
        $fingerprint = $this->ensurePublic( $key );
        $data = (string)$aad === '' ? (string)$plain : hash( 'sha256', (string)$aad, true ) . (string)$plain;
        $result = $this->gpg( array( '--trust-model', 'always', '--compress-algo', 'none', '--recipient', $fingerprint, '--encrypt' ), $data );
        if ( $result['code'] !== 0 || $result['stdout'] === '' )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not encrypt: ' . self::firstError( $result['stderr'] ) );
        return $result['stdout'];
    }

    /**
     * An armored OpenPGP message for several recipients (mail: PGP/MIME), any OpenPGP program decrypts it.
     *
     * @param string $plain
     * @param expEncryptionKey[] $keys
     * @return string -----BEGIN PGP MESSAGE-----
     */
    public function encryptMessage( $plain, array $keys )
    {
        $arguments = array( '--trust-model', 'always', '--armor' );
        foreach ( $keys as $key )
            array_push( $arguments, '--recipient', $this->ensurePublic( $key ) );
        if ( count( $arguments ) === 3 )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: no recipient' );
        $arguments[] = '--encrypt';
        $result = $this->gpg( $arguments, (string)$plain );
        if ( $result['code'] !== 0 || !self::isWholeArmor( $result['stdout'], 'MESSAGE' ) )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not encrypt the message: ' . self::firstError( $result['stderr'] ) );
        return $result['stdout'];
    }

    public function decrypt( $payload, expEncryptionKey $key, $algorithm, $aad )
    {
        $this->lastError = '';
        try
        {
            $passphrase = $this->ensureSecret( $key );
            if ( $passphrase === null )
            {
                $this->lastError = 'the key has no secret part';
                return null;
            }
            $result = $this->gpgWithPassphrase( array( '--status-fd', '2', '--decrypt' ), (string)$payload, $passphrase );
        }
        catch ( Throwable $e )
        {
            $this->lastError = $e->getMessage();
            return null;
        }
        if ( $result['code'] !== 0 )
        {
            $this->lastError = 'gpg --decrypt exited with ' . $result['code'] . ': ' . self::firstError( $result['stderr'] );
            return null;
        }
        if ( !self::isWholePlainText( $result ) )
        {
            $this->lastError = 'the output of gpg --decrypt is not complete (' . strlen( $result['stdout'] ) . ' bytes)';
            return null;
        }
        if ( (string)$aad === '' )
            return $result['stdout'];
        if ( strlen( $result['stdout'] ) < 32 || !hash_equals( hash( 'sha256', (string)$aad, true ), substr( $result['stdout'], 0, 32 ) ) )
        {
            $this->lastError = 'the header does not match';
            return null;
        }
        return (string)substr( $result['stdout'], 32 );
    }

    public function sign( $data, expEncryptionKey $key, $algorithm )
    {
        $passphrase = $this->ensureSecret( $key );
        if ( $passphrase === null )
            throw new RuntimeException( "expEncryptionOpenPGPDriver: the secret part of '{$key->id}' is not here" );
        $result = $this->gpgWithPassphrase( array( '--local-user', $this->fingerprintOf( $key ), '--detach-sign' ), (string)$data, $passphrase );
        if ( $result['code'] !== 0 || $result['stdout'] === '' )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not sign: ' . self::firstError( $result['stderr'] ) );
        return $result['stdout'];
    }

    public function verify( $data, $signature, expEncryptionKey $key, $algorithm )
    {
        try
        {
            $fingerprint = $this->ensurePublic( $key );
            if ( expEncryptionProcess::isWindows() )
            {
                // Windows has no descriptor 3: the signature (public, never the data) goes into a file of the keyring
                $file = $this->home() . '/verify-' . bin2hex( random_bytes( 8 ) ) . '.sig';
                file_put_contents( $file, (string)$signature );
                try
                {
                    $result = $this->gpg( array( '--status-fd', '2', '--verify', '--', $file, '-' ), (string)$data );
                }
                finally
                {
                    @unlink( $file );
                }
            }
            else
            {
                // the signature on descriptor 3, the data on stdin: nothing touches the disk
                $result = $this->gpg( array( '--status-fd', '2', '--enable-special-filenames', '--verify', '--', '-&3', '-' ), (string)$data,
                                      array( 3 => (string)$signature ) );
            }
        }
        catch ( Throwable $e )
        {
            return false;
        }
        // VALIDSIG <signing key> ... <primary key>: the key named either way
        return $result['code'] === 0 && preg_match( '/^\[GNUPG:\] VALIDSIG .*\b' . $fingerprint . '\b/m', $result['stderr'] ) === 1;
    }

    public function generateKey( array $options )
    {
        $passphrase = rtrim( strtr( base64_encode( random_bytes( 24 ) ), '+/', '-_' ), '=' );
        $uid = isset( $options['uid'] ) && trim( (string)$options['uid'] ) !== '' ? trim( (string)$options['uid'] )
             : 'Exponential ' . ( isset( $options['owner'] ) ? (string)$options['owner'] : 'site' ) . ' key <encryption@' . self::host() . '>';
        $primary = (string)expEncryption::setting( 'OpenPGPSettings', 'KeyAlgorithm', 'ed25519' );
        $sub = (string)expEncryption::setting( 'OpenPGPSettings', 'SubkeyAlgorithm', 'cv25519' );
        $parameters = self::keyParameters( $uid, $primary, $sub, $passphrase );
        if ( $parameters !== null )
        {
            // Primary key and encryption subkey in one run, both protected with the passphrase of the parameters.
            // A subkey added in a second run (--quick-add-key) is protected by the agent with what it holds from
            // the first run, so the stored passphrase was not guaranteed to unlock it on another node.
            $made = $this->gpgWithPassphrase( array( '--status-fd', '2', '--generate-key' ), $parameters, $passphrase );
            if ( $made['code'] !== 0 || !preg_match( '/^\[GNUPG:\] KEY_CREATED [BP] ([0-9A-F]{40})/m', $made['stderr'], $m ) )
                throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not make the key: ' . self::firstError( $made['stderr'] ) );
            $fingerprint = $m[1];
        }
        else
        {
            $made = $this->gpgWithPassphrase( array( '--status-fd', '2', '--yes', '--quick-generate-key', $uid, $primary, 'sign,cert', 'never' ), '', $passphrase );
            if ( $made['code'] !== 0 || !preg_match( '/^\[GNUPG:\] KEY_CREATED [BP] ([0-9A-F]{40})/m', $made['stderr'], $m ) )
                throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not make the key: ' . self::firstError( $made['stderr'] ) );
            $fingerprint = $m[1];
            $subkey = $this->gpgWithPassphrase( array( '--quick-add-key', $fingerprint, $sub, 'encr', 'never' ), '', $passphrase );
            if ( $subkey['code'] !== 0 )
                throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not add the encryption subkey: ' . self::firstError( $subkey['stderr'] ) );
        }
        $public = $this->gpg( array( '--armor', '--export', $fingerprint ) );
        $secret = $this->gpgWithPassphrase( array( '--armor', '--export-secret-keys', $fingerprint ), '', $passphrase );
        if ( !self::isWholeArmor( $public['stdout'], 'PUBLIC KEY BLOCK' ) || !self::isWholeArmor( $secret['stdout'], 'PRIVATE KEY BLOCK' ) )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: the new key could not be exported' );
        $agentKeys = $this->agentKeyFiles( $fingerprint );
        $this->present[$fingerprint] = true;
        $key = new expEncryptionKey( array( 'id' => 'openpgp-' . strtolower( substr( $fingerprint, -16 ) ), 'driver' => self::NAME,
                                            'kind' => expEncryptionKey::KIND_BOX, 'algorithm' => self::ALGORITHM,
                                            'owner' => isset( $options['owner'] ) ? (string)$options['owner'] : 'site',
                                            'label' => isset( $options['label'] ) ? (string)$options['label'] : $uid,
                                            'public_key' => $public['stdout'], 'fingerprint' => $fingerprint, 'created' => time() ) );
        $values = array( 'passphrase' => $passphrase, 'secret_key' => $secret['stdout'] );
        if ( $agentKeys )
            $values['agent_keys'] = $agentKeys;
        $json = json_encode( $values );
        if ( !is_string( $json ) )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: the secret part of the new key could not be stored: ' . json_last_error_msg() );
        $key->setSecret( $json );
        return $key;
    }

    /**
     * A key of somebody else (a user's public key) as an expEncryptionKey, from its armored text.
     *
     * @param string $armored
     * @param string $owner
     * @return expEncryptionKey
     */
    public function importPublicKey( $armored, $owner = '' )
    {
        $result = $this->gpg( array( '--status-fd', '2', '--import' ), (string)$armored );
        if ( !preg_match( '/^\[GNUPG:\] IMPORT_OK \d+ ([0-9A-F]{40})/m', $result['stderr'], $m ) )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: not an OpenPGP public key: ' . self::firstError( $result['stderr'] ) );
        $this->present[$m[1]] = true;
        $export = $this->gpg( array( '--armor', '--export', $m[1] ) );
        return new expEncryptionKey( array( 'id' => 'openpgp-' . strtolower( substr( $m[1], -16 ) ), 'driver' => self::NAME,
                                            'kind' => expEncryptionKey::KIND_PUBLIC, 'algorithm' => self::ALGORITHM, 'owner' => (string)$owner,
                                            'public_key' => self::isWholeArmor( $export['stdout'], 'PUBLIC KEY BLOCK' ) ? $export['stdout'] : (string)$armored,
                                            'fingerprint' => $m[1], 'created' => time() ) );
    }

    public function fingerprint( expEncryptionKey $key )
    {
        return $this->fingerprintOf( $key );
    }

    /** @return string the GnuPG home directory, made with mode 0700 when missing */
    public function home()
    {
        $home = $this->home !== null ? $this->home : expEncryptionKeyStore::keyringDirectory() . '/gnupg';
        if ( !is_dir( $home ) )
        {
            @mkdir( $home, eZDir::dirMode( 0700 ), true );
            @chmod( $home, eZDir::dirMode( 0700 ) );
            $deny = dirname( $home ) . '/.htaccess';
            if ( !is_file( $deny ) )
                @file_put_contents( $deny, "Require all denied\nDeny from all\n" );
        }
        return $home;
    }

    /** Stops the gpg-agent of the home directory (tests, a home directory that is removed). */
    public function stopAgent()
    {
        $gpgconf = expEncryptionProcess::onPath( 'gpgconf', true );
        if ( $gpgconf !== '' )
        {
            try
            {
                expEncryptionProcess::run( array( $gpgconf, '--homedir', $this->home(), '--kill', 'gpg-agent' ), '', array(), null, 15 );
            }
            catch ( Throwable $e )
            {
            }
        }
    }

    /** @return string */
    protected function binary()
    {
        if ( $this->binary === null )
        {
            $this->binary = expEncryptionProcess::binary( 'OpenPGPSettings', 'Binary', array( 'gpg', 'gpg2' ) );
            // the gpg of Git for Windows takes "C:\..." for a relative path and cannot use the home directory
            if ( $this->binary !== '' && expEncryptionProcess::isEmulated( $this->binary ) )
                $this->binary = expEncryptionProcess::onPath( 'gpg', true );
        }
        return $this->binary;
    }

    /**
     * @param string[] $arguments
     * @param string $stdin
     * @param array $inputs
     * @return array
     */
    protected function gpg( array $arguments, $stdin = '', array $inputs = array() )
    {
        $binary = $this->binary();
        if ( $binary === '' )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg was not found' );
        return expEncryptionProcess::run( array_merge( array( $binary, '--batch', '--no-tty', '--quiet', '--homedir', $this->home() ), $arguments ),
                                          $stdin, $inputs, null, 120 );
    }

    /**
     * gpg with the passphrase on descriptor 3 (Windows: the first line of stdin).
     *
     * @param string[] $arguments
     * @param string $stdin
     * @param string $passphrase
     * @return array
     */
    protected function gpgWithPassphrase( array $arguments, $stdin, $passphrase )
    {
        if ( expEncryptionProcess::isWindows() )
            return $this->gpg( array_merge( array( '--pinentry-mode', 'loopback', '--passphrase-fd', '0' ), $arguments ), $passphrase . "\n" . $stdin );
        return $this->gpg( array_merge( array( '--pinentry-mode', 'loopback', '--passphrase-fd', '3' ), $arguments ), $stdin, array( 3 => $passphrase . "\n" ) );
    }

    /**
     * The key's public part in the keyring (imported on first use).
     *
     * @param expEncryptionKey $key
     * @return string the fingerprint
     */
    protected function ensurePublic( expEncryptionKey $key )
    {
        $fingerprint = $this->fingerprintOf( $key );
        if ( isset( $this->present[$fingerprint] ) )
            return $fingerprint;
        $listed = $this->gpg( array( '--with-colons', '--list-keys', $fingerprint ) );
        if ( $listed['code'] !== 0 )
        {
            if ( $key->publicKey === '' )
                throw new RuntimeException( "expEncryptionOpenPGPDriver: the key '{$key->id}' has no public part" );
            $this->gpg( array( '--import' ), $key->publicKey );
        }
        $this->present[$fingerprint] = true;
        return $fingerprint;
    }

    /**
     * The key's secret part in the keyring (imported from the secret store on first use on this node).
     *
     * @param expEncryptionKey $key
     * @return string|null the passphrase
     */
    protected function ensureSecret( expEncryptionKey $key )
    {
        $secret = $key->secret();
        $values = $secret === null ? null : json_decode( $secret, true );
        if ( !is_array( $values ) || empty( $values['passphrase'] ) )
            return null;
        $fingerprint = $this->fingerprintOf( $key );
        $listed = $this->gpg( array( '--with-colons', '--list-secret-keys', $fingerprint ) );
        if ( $listed['code'] !== 0 && !empty( $values['agent_keys'] ) && is_array( $values['agent_keys'] ) )
        {
            // gpg-agent's own key files (protected with the passphrase) next to the public part: no conversion
            $this->ensurePublic( $key );
            $this->writeAgentKeyFiles( $values['agent_keys'] );
            $listed = $this->gpg( array( '--with-colons', '--list-secret-keys', $fingerprint ) );
        }
        if ( $listed['code'] !== 0 && !empty( $values['secret_key'] ) )
        {
            // An import that fails is reported with gpg's message here, instead of surfacing later as a decrypt()
            // that returns null with no reason.
            $imported = $this->gpgWithPassphrase( array( '--status-fd', '2', '--import' ), (string)$values['secret_key'], (string)$values['passphrase'] );
            if ( $imported['code'] !== 0 || strpos( $imported['stderr'], '[GNUPG:] IMPORT_OK' ) === false )
                throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg could not import the secret key (exit ' . $imported['code'] . '): ' . self::firstError( $imported['stderr'] ) );
        }
        $this->present[$fingerprint] = true;
        return (string)$values['passphrase'];
    }

    /**
     * gpg-agent's key files of a key and its subkeys (private-keys-v1.d/<keygrip>.key), as the agent stored them:
     * protected with the key's passphrase.
     *
     * @param string $fingerprint
     * @return array keygrip => the file, base64 (the agent writes binary bytes into some files); empty when a file
     *               cannot be read
     */
    protected function agentKeyFiles( $fingerprint )
    {
        $listed = $this->gpg( array( '--with-colons', '--with-keygrip', '--list-secret-keys', $fingerprint ) );
        // gpg before 2.1, without --with-keygrip, never gets here: it does not know --pinentry-mode (gpgWithPassphrase())
        // either and has made no key
        if ( !preg_match_all( '/^grp:+([0-9A-F]{40}):/m', $listed['stdout'], $m ) )
            throw new RuntimeException( 'expEncryptionOpenPGPDriver: gpg does not list the new key (exit ' . $listed['code'] . '): ' . self::firstError( $listed['stderr'] ) );
        $files = array();
        foreach ( array_unique( $m[1] ) as $grip )
        {
            $text = @file_get_contents( $this->home() . '/private-keys-v1.d/' . $grip . '.key' );
            if ( !is_string( $text ) || $text === '' || strpos( $text, 'protected' ) === false )
                return array();
            $files[$grip] = base64_encode( $text );
        }
        return $files;
    }

    /**
     * Writes gpg-agent's key files into the home directory (mode 0600 in a directory of mode 0700); a file that is
     * already there is kept.
     *
     * @param array $files keygrip => the file, base64
     */
    protected function writeAgentKeyFiles( array $files )
    {
        $dir = $this->home() . '/private-keys-v1.d';
        if ( !is_dir( $dir ) )
            @mkdir( $dir, eZDir::dirMode( 0700 ), true );
        foreach ( $files as $grip => $encoded )
        {
            $text = is_string( $encoded ) ? base64_decode( $encoded, true ) : false;
            if ( !preg_match( '/^[0-9A-F]{40}$/', (string)$grip ) || !is_string( $text ) || strpos( $text, 'protected' ) === false )
                continue;
            $file = $dir . '/' . $grip . '.key';
            if ( is_file( $file ) )
                continue;
            $temporary = $file . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
            if ( @file_put_contents( $temporary, $text ) === strlen( $text ) )
            {
                @chmod( $temporary, eZFile::fileMode( 0600 ) );
                @rename( $temporary, $file );
            }
            else
                @unlink( $temporary );
        }
    }

    /**
     * @param expEncryptionKey $key
     * @return string
     */
    protected function fingerprintOf( expEncryptionKey $key )
    {
        $fingerprint = strtoupper( preg_replace( '/[^0-9A-Fa-f]/', '', (string)$key->fingerprint ) );
        if ( strlen( $fingerprint ) !== 40 && strlen( $fingerprint ) !== 64 )
            throw new RuntimeException( "expEncryptionOpenPGPDriver: the key '{$key->id}' has no OpenPGP fingerprint" );
        return $fingerprint;
    }

    /**
     * The unattended key generation parameters of gpg for a primary key and an encryption subkey, or null when an
     * algorithm has no form there (then the key is made in two steps).
     *
     * @param string $uid
     * @param string $primary e.g. ed25519, rsa3072, nistp256
     * @param string $sub e.g. cv25519, rsa3072, nistp256
     * @param string $passphrase
     * @return string|null
     */
    protected static function keyParameters( $uid, $primary, $sub, $passphrase )
    {
        $primaryLines = self::algorithmParameters( 'Key', $primary, true );
        $subLines = self::algorithmParameters( 'Subkey', $sub, false );
        if ( $primaryLines === null || $subLines === null || preg_match( '/[\r\n]/', $uid . $passphrase ) )
            return null;
        if ( preg_match( '/^(.*?)\s*<([^<>\s]+@[^<>\s]+)>$/', $uid, $m ) )
            $name = 'Name-Real: ' . ( trim( $m[1] ) !== '' ? trim( $m[1] ) : $m[2] ) . "\nName-Email: " . $m[2];
        else
            $name = 'Name-Real: ' . $uid;
        return implode( "\n", array_merge( $primaryLines, array( 'Key-Usage: sign,cert' ), $subLines, array( 'Subkey-Usage: encrypt',
                        $name, 'Expire-Date: 0', 'Passphrase: ' . $passphrase, '%commit' ) ) ) . "\n";
    }

    /**
     * @param string $prefix Key or Subkey
     * @param string $algorithm
     * @param bool $signing
     * @return string[]|null
     */
    protected static function algorithmParameters( $prefix, $algorithm, $signing )
    {
        $algorithm = strtolower( trim( (string)$algorithm ) );
        if ( preg_match( '/^rsa(\d{4})$/', $algorithm, $m ) )
            return array( "$prefix-Type: RSA", "$prefix-Length: " . $m[1] );
        if ( in_array( $algorithm, array( 'ed25519', 'ed448' ), true ) && $signing )
            return array( "$prefix-Type: eddsa", "$prefix-Curve: $algorithm" );
        if ( in_array( $algorithm, array( 'cv25519', 'cv448' ), true ) && !$signing )
            return array( "$prefix-Type: ecdh", "$prefix-Curve: $algorithm" );
        if ( preg_match( '/^(nistp(256|384|521)|brainpoolp(256|384|512)r1)$/', $algorithm ) )
            return array( "$prefix-Type: " . ( $signing ? 'ecdsa' : 'ecdh' ), "$prefix-Curve: $algorithm" );
        return null;
    }

    /** @return string why the last decrypt() returned null, '' after one that succeeded */
    public function lastError()
    {
        return $this->lastError;
    }

    /**
     * Whether gpg --decrypt gave the whole text: never less than the length it reports, and an empty text only when it
     * reports length 0. gpg leaves the length out for a message in parts (a long one); then the text cannot be empty.
     *
     * @param array $result of gpg with --status-fd 2
     * @return bool
     */
    protected static function isWholePlainText( array $result )
    {
        if ( !preg_match( '/^\[GNUPG:\] PLAINTEXT_LENGTH ([0-9]+)/m', $result['stderr'], $m ) )
            return $result['stdout'] !== '';
        // text mode (74, 75): gpg may write other line ends than it counts
        $binary = preg_match( '/^\[GNUPG:\] PLAINTEXT 62 /m', $result['stderr'] ) === 1;
        return $binary ? strlen( $result['stdout'] ) >= (int)$m[1] : $result['stdout'] !== '' || (int)$m[1] === 0;
    }

    /**
     * Whether a text is an armored block from its first to its last line.
     *
     * @param string $text
     * @param string $what 'MESSAGE', 'PUBLIC KEY BLOCK' ...
     * @return bool
     */
    protected static function isWholeArmor( $text, $what )
    {
        $begin = strpos( $text, "-----BEGIN PGP $what-----" );
        return $begin !== false && strpos( $text, "-----END PGP $what-----", $begin ) !== false;
    }

    /**
     * @param string $stderr
     * @return string the first line of gpg's messages (never a value)
     */
    protected static function firstError( $stderr )
    {
        foreach ( preg_split( '/\R/', (string)$stderr ) as $line )
        {
            if ( $line !== '' && strpos( $line, '[GNUPG:]' ) !== 0 )
                return mb_substr( $line, 0, 200 );
        }
        return 'no message';
    }

    /** @return string */
    protected static function host()
    {
        $host = preg_replace( '/[^A-Za-z0-9.-]/', '', (string)php_uname( 'n' ) );
        return $host !== '' ? $host : 'localhost';
    }
}

?>
