<?php
/**
 * File containing the expEncryption class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The kernel's encryption system: one service in front of many encryption systems (drivers: sodium in the kernel,
 * OpenPGP, SSH keys, X.509 and an extension's own), with self-describing stored values (expEncryptionEnvelope), keys
 * whose secret parts live in the secret store (expEncryptionKeyStore), an audit (expEncryptionAudit) and the content
 * integration of the datatypes (expEncryptionContent).
 *
 *   $e = expEncryption::instance();
 *   $stored = $e->encrypt( 'text', array( 'context' => 'cca:123' ) );      // the site key, XChaCha20-Poly1305
 *   $text = $e->decrypt( $stored, array( 'context' => 'cca:123' ) );       // null: wrong context, key or text
 *   $sealed = $e->encrypt( 'text', array( 'key' => $publicKey, 'purpose' => 'seal' ) );   // encrypt-only
 *   $signature = $e->sign( $data, array( 'key' => 'sodium-...' ) );   $e->verify( $data, $signature );
 *   $token = $e->blindIndex( 'Alice@Example.com', 'cca:123' );             // exact-match search token
 *
 * Settings: settings/encryption.ini. The first encryption without any key makes the site key (a sodium key in the
 * secret store, [EncryptionSettings] AutoCreateSiteKey) and records a notice to back the secret store's key up.
 *
 * Decrypted values are kept in memory for the request (keyed by the stored text), never on disk; resetRequest()
 * empties them at the start of each request, also on a persistent worker.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryption
{
    const SIGNATURE_PREFIX = '$expsig$';
    const SIGNATURE_PATTERN = '/^\$expsig\$1\$([a-z0-9_]{1,32})\$([a-z0-9_.-]{1,48})\$([A-Za-z0-9_.:-]{1,64})\$([A-Za-z0-9_-]+)$/';
    const HMAC_SECRET = 'encryption.hmac';

    /** @var expEncryption|null */
    protected static $instance = null;

    /** @var array|null group => name => value, for tests */
    public static $settingsForTest = null;

    /** @var expEncryptionDriverRegistry */
    protected $registry;

    /** @var expEncryptionKeyStore */
    protected $keys;

    /** @var array sha256 of a stored text => plain text, of this request */
    protected $decrypted = array();

    /** @var array sha256 of a stored text => true: values this request encrypted itself (their writer knows them) */
    protected $own = array();

    /** @var string|null the HMAC root key of this process (tests, a memory store) */
    protected $hmacRoot = null;

    /**
     * @param expEncryptionDriverRegistry|null $registry
     * @param expEncryptionKeyStore|null $keys
     */
    public function __construct( ?expEncryptionDriverRegistry $registry = null, ?expEncryptionKeyStore $keys = null )
    {
        $this->registry = $registry ?: new expEncryptionDriverRegistry();
        $this->keys = $keys ?: new expEncryptionKeyStore();
    }

    /** @return expEncryption the service of this process */
    public static function instance()
    {
        if ( self::$instance === null )
            self::$instance = new self();
        return self::$instance;
    }

    /**
     * Replaces the service (tests; null makes a new one on the next instance()).
     *
     * @param expEncryption|null $instance
     */
    public static function setInstance( ?expEncryption $instance = null )
    {
        self::$instance = $instance;
    }

    /** Start of a request: nothing decrypted, decided or read in the request before is kept. */
    public static function resetRequest()
    {
        if ( self::$instance !== null )
        {
            self::$instance->decrypted = array();
            self::$instance->own = array();
            self::$instance->keys->reset();
        }
        expEncryptionAudit::resetRequest();
        expEncryptionAccess::reset();
        expEncryptionAttributeSettings::reset();
        expEncryptionCachePolicy::reset();
        if ( class_exists( 'expEncryptionShop', false ) )
            expEncryptionShop::reset();
    }

    /** @return expEncryptionDriverRegistry */
    public function registry()
    {
        return $this->registry;
    }

    /** @return expEncryptionKeyStore */
    public function keyStore()
    {
        return $this->keys;
    }

    /**
     * A setting of encryption.ini.
     *
     * @param string $group
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function setting( $group, $name, $default = null )
    {
        if ( self::$settingsForTest !== null )
            return isset( self::$settingsForTest[$group][$name] ) ? self::$settingsForTest[$group][$name] : $default;
        try
        {
            $ini = eZINI::instance( 'encryption.ini' );
            return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
        }
        catch ( Throwable $e )
        {
            return $default;
        }
    }

    /** @return bool [EncryptionSettings] Enabled */
    public static function enabled()
    {
        return self::setting( 'EncryptionSettings', 'Enabled', 'enabled' ) !== 'disabled';
    }

    /**
     * Encrypts a text into an envelope.
     *
     * @param string $plain
     * @param array $options context, driver, key (id or expEncryptionKey), purpose (encrypt, seal), compress (bool)
     * @return string the envelope
     * @throws RuntimeException when there is no key or the driver cannot encrypt
     */
    public function encrypt( $plain, array $options = array() )
    {
        $purpose = isset( $options['purpose'] ) ? (string)$options['purpose'] : 'encrypt';
        $key = $this->keyFor( $options, $purpose );
        $driver = $this->driverFor( $key->driver );
        // the key's own algorithm (an RSA certificate, an ssh-rsa key ...), else the driver's for the purpose
        if ( isset( $options['algorithm'] ) )
            $algorithm = (string)$options['algorithm'];
        else if ( $key->algorithm !== '' && $key->kind !== expEncryptionKey::KIND_SIGN )
            $algorithm = $key->algorithm;
        else
            $algorithm = $driver->defaultAlgorithm( $purpose );
        $context = isset( $options['context'] ) ? (string)$options['context'] : '';
        $plain = (string)$plain;
        $flags = array();
        if ( !empty( $options['compress'] ) && function_exists( 'gzdeflate' ) )
        {
            $plain = gzdeflate( $plain, 6 );
            $flags[] = 'z';
        }
        $envelope = new expEncryptionEnvelope( $driver->name(), $algorithm, $key->id, $context, $flags );
        $envelope->payload = $driver->encrypt( $plain, $key, $algorithm, $envelope->header() );
        $text = $envelope->toString();
        if ( empty( $options['compress'] ) )
            $this->remember( $text, (string)$plain, true );
        return $text;
    }

    /**
     * Decrypts an envelope.
     *
     * @param string $text
     * @param array $options context (the context it must have; null: any), key (an expEncryptionKey to use)
     * @return string|null the plain text; null when it is not an envelope, the context differs, the key is not here or
     *                     the text was changed
     */
    public function decrypt( $text, array $options = array() )
    {
        if ( !expEncryptionEnvelope::looksLike( $text ) )
            return null;
        $hash = hash( 'sha256', $text );
        $envelope = null;
        if ( array_key_exists( 'context', $options ) && $options['context'] !== null )
        {
            $described = expEncryptionEnvelope::describe( $text );
            if ( $described === null || $described['context'] !== (string)$options['context'] )
                return null;
        }
        if ( isset( $this->decrypted[$hash] ) )
            return $this->decrypted[$hash];
        $envelope = expEncryptionEnvelope::parse( $text );
        if ( $envelope === null )
            return null;
        $driver = $this->registry->get( $envelope->driver );
        $key = isset( $options['key'] ) && $options['key'] instanceof expEncryptionKey ? $options['key'] : $this->keys->get( $envelope->keyID );
        if ( $driver === null || $key === null || !$key->canDecrypt() )
            return null;
        $plain = $driver->decrypt( $envelope->payload, $key, $envelope->algorithm, $envelope->header() );
        if ( $plain !== null && $envelope->hasFlag( 'z' ) )
        {
            $inflated = @gzinflate( $plain );
            $plain = $inflated === false ? null : $inflated;
        }
        if ( $plain !== null )
            $this->remember( $text, $plain, false );
        return $plain;
    }

    /**
     * Whether this request encrypted the stored text itself (its writer knows the value; no policy needed to show it
     * back).
     *
     * @param string $text
     * @return bool
     */
    public function isOwn( $text )
    {
        return is_string( $text ) && isset( $this->own[hash( 'sha256', $text )] );
    }

    /**
     * The decrypted value of a stored text if this request has it already, else null (no decryption).
     *
     * @param string $text
     * @return string|null
     */
    public function cached( $text )
    {
        $hash = is_string( $text ) ? hash( 'sha256', $text ) : '';
        return isset( $this->decrypted[$hash] ) ? $this->decrypted[$hash] : null;
    }

    /**
     * Signs data: a signature text $expsig$1$<driver>$<algorithm>$<key id>$<signature>.
     *
     * @param string $data
     * @param array $options key (id or expEncryptionKey; else the site's signing key, made on first use)
     * @return string
     */
    public function sign( $data, array $options = array() )
    {
        $key = $this->keyFor( $options, 'sign' );
        $driver = $this->driverFor( $key->driver );
        $algorithm = $driver->defaultAlgorithm( 'sign' );
        $signature = $driver->sign( (string)$data, $key, $algorithm );
        return self::SIGNATURE_PREFIX . '1$' . $driver->name() . '$' . $algorithm . '$' . $key->id . '$' . expEncryptionEnvelope::base64UrlEncode( $signature );
    }

    /**
     * Verifies a signature text of sign().
     *
     * @param string $data
     * @param string $signature
     * @param array $options key (an expEncryptionKey with the public part, else the key the signature names)
     * @return bool
     */
    public function verify( $data, $signature, array $options = array() )
    {
        if ( !is_string( $signature ) || preg_match( self::SIGNATURE_PATTERN, $signature, $m ) !== 1 )
            return false;
        $driver = $this->registry->get( $m[1] );
        $key = isset( $options['key'] ) && $options['key'] instanceof expEncryptionKey ? $options['key'] : $this->keys->get( $m[3] );
        $raw = expEncryptionEnvelope::base64UrlDecode( $m[4] );
        if ( $driver === null || $key === null || $raw === null || $key->status === expEncryptionKey::STATUS_REVOKED )
            return false;
        return $driver->verify( (string)$data, $raw, $key, $m[2] );
    }

    /**
     * A hash of data (hex).
     *
     * @param string $data
     * @param string $algorithm sha256, sha512, sha3-256, blake2b (sodium generichash)
     * @return string
     */
    public static function hash( $data, $algorithm = 'sha256' )
    {
        if ( $algorithm === 'blake2b' && function_exists( 'sodium_crypto_generichash' ) )
            return bin2hex( sodium_crypto_generichash( (string)$data, '', 32 ) );
        if ( !in_array( $algorithm, hash_algos(), true ) )
            throw new InvalidArgumentException( "expEncryption::hash(): unknown algorithm '$algorithm'" );
        return hash( $algorithm, (string)$data );
    }

    /**
     * An HMAC-SHA256 of data (hex) under a key of this installation for a purpose (the HMAC root key in the secret
     * store, made on first use; one key per purpose is derived from it).
     *
     * @param string $data
     * @param string $purpose
     * @return string
     */
    public function hmac( $data, $purpose )
    {
        return hash_hmac( 'sha256', (string)$data, hash_hmac( 'sha256', 'expEncryption hmac|' . (string)$purpose, $this->hmacRoot(), true ) );
    }

    /**
     * The exact-match search token of a value (search mode blind): the HMAC of the value trimmed and in lower case,
     * cut to [SearchSettings] BlindIndexLength hex characters (8 to 64, default 32).
     *
     * @param string $value
     * @param string $context
     * @return string
     */
    public function blindIndex( $value, $context )
    {
        $length = max( 8, min( 64, (int)self::setting( 'SearchSettings', 'BlindIndexLength', 32 ) ) );
        $normalized = mb_strtolower( trim( preg_replace( '/\s+/u', ' ', (string)$value ) ) );
        return 'b' . substr( $this->hmac( $normalized, 'blind:' . (string)$context ), 0, $length );
    }

    /**
     * Sets the HMAC root key of this process (tests, a store in memory).
     *
     * @param string|null $key 32 bytes
     */
    public function setHmacRoot( $key )
    {
        $this->hmacRoot = $key === null ? null : (string)$key;
    }

    /**
     * Makes a key with a driver and keeps it.
     *
     * @param string $driverName
     * @param string $kind secret, box, sign
     * @param array $options label, owner
     * @return expEncryptionKey
     */
    public function generateKey( $driverName, $kind = expEncryptionKey::KIND_SECRET, array $options = array() )
    {
        $driver = $this->driverFor( (string)$driverName );
        $key = $driver->generateKey( array( 'kind' => $kind ) + $options );
        if ( !$this->keys->add( $key ) )
        {
            expEncryptionAudit::record( 'key.generate', array( 'result' => 'failed', 'driver' => $driver->name(), 'key' => $key->id ) );
            throw new RuntimeException( 'expEncryption: the key could not be kept (the tables and the secret store: ./console exp:upgrade --apply)' );
        }
        expEncryptionAudit::record( 'key.generate', array( 'driver' => $driver->name(), 'key' => $key->id,
                                                           'details' => array( 'kind' => $key->kind, 'owner' => $key->owner,
                                                                               'automatic' => !empty( $options['automatic'] ) ) ) );
        return $key;
    }

    /**
     * The site's active key of a kind (sodium), made on first use when [EncryptionSettings] AutoCreateSiteKey allows.
     *
     * @param string $kind secret, box, sign
     * @param bool $create
     * @return expEncryptionKey|null
     */
    public function siteKey( $kind = expEncryptionKey::KIND_SECRET, $create = true )
    {
        $driverName = (string)self::setting( 'EncryptionSettings', 'DefaultDriver', expEncryptionSodiumDriver::NAME );
        $key = $this->keys->active( $driverName, $kind, 'site' );
        if ( $key !== null || !$create || self::setting( 'EncryptionSettings', 'AutoCreateSiteKey', 'enabled' ) === 'disabled'
             || !$this->keys->installed() )
            return $key;
        $key = $this->generateKey( $driverName, $kind, array( 'owner' => 'site', 'label' => 'Site key (made on first use)', 'automatic' => true ) );
        self::noteBackup( $key );
        return $key;
    }

    /**
     * The state of the system, for exp:encryption:status and Setup > Encryption.
     *
     * @return array
     */
    public function status()
    {
        $keys = array();
        if ( $this->keys->installed() )
        {
            foreach ( $this->keys->all() as $key )
                $keys[] = $key->describe();
        }
        $secretSource = '';
        try
        {
            $secretSource = class_exists( 'expSecretKey' ) ? (string)expSecretKey::source() : '';
        }
        catch ( Throwable $e )
        {
        }
        return array(
            'enabled' => self::enabled(),
            'tables' => array( expEncryptionKeyRecord::TABLE => self::tableExists( expEncryptionKeyRecord::TABLE ),
                               expEncryptionSetting::TABLE => self::tableExists( expEncryptionSetting::TABLE ),
                               expEncryptionAuditRecord::TABLE => self::tableExists( expEncryptionAuditRecord::TABLE ) ),
            'secret_store' => array( 'installed' => self::secretsInstalled(), 'key_source' => $secretSource ),
            'drivers' => $this->registry->report(),
            'default_driver' => (string)self::setting( 'EncryptionSettings', 'DefaultDriver', expEncryptionSodiumDriver::NAME ),
            'keys' => $keys,
            'site_key' => ( $site = $this->keys->installed() ? $this->keys->active( (string)self::setting( 'EncryptionSettings', 'DefaultDriver', 'sodium' ), expEncryptionKey::KIND_SECRET, 'site' ) : null ) ? $site->id : '',
            'backup_notice' => self::backupNotice(),
            'encrypted_attributes' => array_keys( array_filter( expEncryptionAttributeSettings::defined(), function ( $s ) { return $s['enabled']; } ) ),
            'cache_mode' => expEncryptionCachePolicy::siteMode(),
            'audit_log' => 'var/log/' . expEncryptionAudit::logFile(),
        );
    }

    /**
     * Checks that encryption works here: every available driver round trips with a key made for the test (in memory),
     * a changed header or another context fails, the sodium path stays within 5 ms per value, the tables exist, and the
     * site key (if there is one) decrypts what it encrypts.
     *
     * @return array[] name, ok (bool), detail, ms
     */
    public function selfTest()
    {
        $checks = array();
        $check = function ( $name, $callable ) use ( &$checks ) {
            $start = microtime( true );
            try
            {
                $result = $callable();
                $ok = $result === true || ( is_array( $result ) && $result[0] === true );
                $detail = is_array( $result ) ? (string)$result[1] : '';
            }
            catch ( Throwable $e )
            {
                $ok = false;
                $detail = get_class( $e ) . ': ' . $e->getMessage();
            }
            $checks[] = array( 'name' => $name, 'ok' => $ok, 'detail' => $detail, 'ms' => round( ( microtime( true ) - $start ) * 1000, 2 ) );
        };
        foreach ( $this->registry->report() as $name => $availability )
        {
            $check( "driver $name available", function () use ( $availability ) {
                return array( (bool)$availability['available'], $availability['available'] ? trim( $availability['version'] . ' ' . $availability['binary'] ) : $availability['reason'] );
            } );
        }
        $sodium = $this->registry->get( expEncryptionSodiumDriver::NAME );
        if ( $sodium !== null && $sodium->availability()['available'] )
        {
            $memory = new self( $this->registry, expEncryptionKeyStore::memory() );
            $secret = $sodium->generateKey( array( 'kind' => expEncryptionKey::KIND_SECRET ) );
            $box = $sodium->generateKey( array( 'kind' => expEncryptionKey::KIND_BOX ) );
            $sign = $sodium->generateKey( array( 'kind' => expEncryptionKey::KIND_SIGN ) );
            foreach ( array( $secret, $box, $sign ) as $key )
                $memory->keys->add( $key );
            $check( 'sodium XChaCha20-Poly1305 round trip', function () use ( $memory, $secret ) {
                $text = "Selbsttest \u{00fc}\u{00df} " . bin2hex( random_bytes( 8 ) );
                $stored = $memory->encrypt( $text, array( 'key' => $secret, 'context' => 'selftest:1' ) );
                $memory->decrypted = array();
                return array( $memory->decrypt( $stored, array( 'context' => 'selftest:1' ) ) === $text, strlen( $stored ) . ' bytes stored' );
            } );
            $check( 'sodium sealed box round trip (encrypt-only key)', function () use ( $memory, $box ) {
                $public = new expEncryptionKey( array( 'id' => $box->id, 'driver' => 'sodium', 'kind' => 'public', 'public_key' => $box->publicKey ) );
                $stored = $memory->encrypt( 'sealed', array( 'key' => $public, 'purpose' => 'seal', 'context' => 'selftest:2' ) );
                $memory->decrypted = array();
                return $memory->decrypt( $stored, array( 'context' => 'selftest:2' ) ) === 'sealed';
            } );
            $check( 'a changed header, another context or another key does not decrypt', function () use ( $memory, $secret, $sodium ) {
                $stored = $memory->encrypt( 'x', array( 'key' => $secret, 'context' => 'selftest:3' ) );
                $memory->decrypted = array();
                $other = $sodium->generateKey( array( 'kind' => expEncryptionKey::KIND_SECRET ) );
                $tampered = str_replace( '$selftest:3$', '$selftest:4$', $stored );
                return $memory->decrypt( $tampered ) === null && $memory->decrypt( $stored, array( 'context' => 'selftest:4' ) ) === null
                       && $memory->decrypt( $stored, array( 'key' => $other ) ) === null;
            } );
            $check( 'sodium Ed25519 sign and verify', function () use ( $memory, $sign ) {
                $signature = $memory->sign( 'data', array( 'key' => $sign ) );
                return $memory->verify( 'data', $signature ) && !$memory->verify( 'datA', $signature );
            } );
            $check( 'sodium within 5 ms per value', function () use ( $memory, $secret ) {
                $start = microtime( true );
                for ( $i = 0; $i < 200; $i++ )
                {
                    $stored = $memory->encrypt( str_repeat( 'v', 200 ) . $i, array( 'key' => $secret, 'context' => 'selftest:5' ) );
                    $memory->decrypted = array();
                    $memory->decrypt( $stored );
                }
                $ms = ( microtime( true ) - $start ) * 1000 / 200;
                return array( $ms <= 5, sprintf( '%.3f ms per value (encrypt + decrypt)', $ms ) );
            } );
        }
        foreach ( array( expEncryptionKeyRecord::TABLE, expEncryptionSetting::TABLE, expEncryptionAuditRecord::TABLE ) as $table )
        {
            $check( "table $table", function () use ( $table ) {
                return array( self::tableExists( $table ), self::tableExists( $table ) ? '' : 'missing: ./console exp:upgrade --apply' );
            } );
        }
        $check( 'secret store', function () {
            return array( self::secretsInstalled(), self::secretsInstalled() ? '' : 'the table exp_secret is missing: ./console exp:upgrade --apply' );
        } );
        $site = $this->keys->installed() ? $this->siteKey( expEncryptionKey::KIND_SECRET, false ) : null;
        if ( $site !== null )
        {
            $check( 'site key ' . $site->id . ' round trip', function () use ( $site ) {
                $stored = $this->encrypt( 'site key check', array( 'key' => $site, 'context' => 'selftest:site' ) );
                $this->decrypted = array();
                return array( $this->decrypt( $stored, array( 'context' => 'selftest:site' ) ) === 'site key check',
                              $site->hasSecret() ? '' : 'the secret part is not in the secret store here' );
            } );
        }
        $failed = count( array_filter( $checks, function ( $c ) { return !$c['ok']; } ) );
        expEncryptionAudit::record( 'selftest', array( 'result' => $failed === 0 ? 'ok' : 'failed', 'count' => count( $checks ),
                                                       'details' => array( 'failed' => $failed ) ) );
        return $checks;
    }

    /**
     * @param string $table
     * @return bool
     */
    public static function tableExists( $table )
    {
        try
        {
            return expKernelTableSchema::exists( $table ) === true;
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /** @return bool */
    protected static function secretsInstalled()
    {
        try
        {
            return class_exists( 'expSecrets' ) && expSecrets::installed();
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * The notice to back up the secret store's key after a key was made automatically, or null.
     *
     * @return array|null key, created
     */
    public static function backupNotice()
    {
        if ( !self::tableExists( expEncryptionSetting::TABLE ) )
            return null;
        $row = expEncryptionSetting::fetchFor( 'site', 0, 0 );
        $values = $row instanceof expEncryptionSetting ? $row->values() : array();
        return isset( $values['backup_notice'] ) && is_array( $values['backup_notice'] ) ? $values['backup_notice'] : null;
    }

    /**
     * Records (or with null clears) the notice to back up the secret store's key.
     *
     * @param expEncryptionKey|null $key
     */
    public static function noteBackup( ?expEncryptionKey $key = null )
    {
        if ( !self::tableExists( expEncryptionSetting::TABLE ) )
            return;
        $row = expEncryptionSetting::fetchFor( 'site', 0, 0 );
        if ( !$row instanceof expEncryptionSetting )
            $row = new expEncryptionSetting( array( 'scope' => 'site', 'ref_id' => 0, 'version' => 0 ) );
        $values = $row->values();
        if ( $key === null )
            unset( $values['backup_notice'] );
        else
            $values['backup_notice'] = array( 'key' => $key->id, 'created' => time() );
        $row->setAttribute( 'settings', json_encode( $values ) );
        $row->setAttribute( 'modified', time() );
        $row->store();
    }

    /**
     * The key an operation uses.
     *
     * @param array $options
     * @param string $purpose encrypt, seal, sign
     * @return expEncryptionKey
     */
    protected function keyFor( array $options, $purpose )
    {
        $key = isset( $options['key'] ) ? $options['key'] : null;
        if ( is_string( $key ) && $key !== '' )
            $key = $this->keys->get( $key );
        if ( $key === null && !isset( $options['key'] ) )
        {
            $kinds = array( 'encrypt' => expEncryptionKey::KIND_SECRET, 'seal' => expEncryptionKey::KIND_BOX, 'sign' => expEncryptionKey::KIND_SIGN );
            $key = $this->siteKey( isset( $kinds[$purpose] ) ? $kinds[$purpose] : expEncryptionKey::KIND_SECRET );
        }
        if ( !$key instanceof expEncryptionKey )
            throw new RuntimeException( 'expEncryption: no key (Setup > Encryption, ./console exp:encryption:keys:generate)' );
        if ( !$key->isActive() && $purpose !== 'decrypt' )
            throw new RuntimeException( "expEncryption: the key '{$key->id}' is {$key->status}" );
        return $key;
    }

    /**
     * @param string $name
     * @return expEncryptionDriver
     */
    protected function driverFor( $name )
    {
        $driver = $this->registry->get( (string)$name );
        if ( $driver === null )
            throw new RuntimeException( "expEncryption: the driver '$name' is not configured (encryption.ini [DriverSettings])" );
        return $driver;
    }

    /** @return string the HMAC root key (32 bytes) */
    protected function hmacRoot()
    {
        if ( $this->hmacRoot !== null )
            return $this->hmacRoot;
        $value = class_exists( 'expSecrets' ) ? expSecrets::get( self::HMAC_SECRET ) : null;
        $decoded = $value === null ? false : base64_decode( $value, true );
        if ( $decoded === false || strlen( $decoded ) !== 32 )
        {
            if ( $this->keys->isMemory() || !self::secretsInstalled() )
                throw new RuntimeException( 'expEncryption: no HMAC key (the secret store: ./console exp:upgrade --apply)' );
            $decoded = random_bytes( 32 );
            if ( !expSecrets::set( self::HMAC_SECRET, base64_encode( $decoded ), expEncryptionKeyStore::SECRET_SCOPE,
                                   'expEncryption HMAC root key (blind indexes, keyed hashes)' ) )
                throw new RuntimeException( 'expEncryption: the HMAC key could not be stored in the secret store' );
            expEncryptionAudit::record( 'key.generate', array( 'key' => self::HMAC_SECRET, 'details' => array( 'kind' => 'hmac', 'automatic' => true ) ) );
        }
        return $this->hmacRoot = $decoded;
    }

    /**
     * @param string $text
     * @param string $plain
     * @param bool $own
     */
    protected function remember( $text, $plain, $own )
    {
        if ( self::setting( 'PerformanceSettings', 'RequestCache', 'enabled' ) === 'disabled' )
            return;
        $max = max( 1, (int)self::setting( 'PerformanceSettings', 'MaxCachedValues', 2000 ) );
        if ( count( $this->decrypted ) >= $max )
        {
            $this->decrypted = array();
            $this->own = array();
        }
        $hash = hash( 'sha256', $text );
        $this->decrypted[$hash] = $plain;
        if ( $own )
            $this->own[$hash] = true;
    }
}

?>
