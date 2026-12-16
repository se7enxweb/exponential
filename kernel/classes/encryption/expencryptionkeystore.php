<?php
/**
 * File containing the expEncryptionKeyStore class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The keys of expEncryption:
 *
 *   - what a key is and its public part: the table exp_encryption_key (expEncryptionKeyRecord);
 *   - its secret part: the kernel's secret store (expSecrets, scope "encryption", name encryption.key.<key id>),
 *     encrypted there with the store's key, which every node holds (EXP_SECRET_KEY or the key file, synced like every
 *     other secret) and the database does not: a database dump alone decrypts nothing;
 *   - the keyring directory outside the web root for the drivers that need one (GnuPG's home), encryption.ini
 *     [KeySettings] KeyringDirectory;
 *   - an external KMS/HSM through expEncryptionKmsProvider (later drivers).
 *
 * A store in memory (memory()) holds keys and their secret parts in this process only: for tests and for tools that
 * bring their own keys.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionKeyStore
{
    const SECRET_SCOPE = 'encryption';
    const SECRET_PREFIX = 'encryption.key.';

    /** @var bool */
    protected $inMemory = false;

    /** @var expEncryptionKey[] id => key, for a store in memory and as the request's cache of a database store */
    protected $keys = array();

    /** @var bool whether $keys holds every key of the table */
    protected $loaded = false;

    /**
     * A store kept in this process only.
     *
     * @param expEncryptionKey[] $keys
     * @return expEncryptionKeyStore
     */
    public static function memory( array $keys = array() )
    {
        $store = new self();
        $store->inMemory = true;
        $store->loaded = true;
        foreach ( $keys as $key )
            $store->keys[$key->id] = $key;
        return $store;
    }

    /** @return bool whether this store lives in memory only */
    public function isMemory()
    {
        return $this->inMemory;
    }

    /**
     * Whether keys can be kept: the table exists and the secret store works (or the store is in memory).
     *
     * @param bool $fresh
     * @return bool
     */
    public function installed( $fresh = false )
    {
        if ( $this->inMemory )
            return true;
        try
        {
            return expKernelTableSchema::exists( expEncryptionKeyRecord::TABLE, null, $fresh ) === true && expSecrets::installed( $fresh );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    /**
     * Every key, oldest first.
     *
     * @return expEncryptionKey[] id => key
     */
    public function all()
    {
        if ( !$this->loaded )
        {
            $this->loaded = true;
            if ( $this->installed() )
            {
                foreach ( expEncryptionKeyRecord::fetchList() as $row )
                {
                    $key = $row->toKey();
                    if ( !isset( $this->keys[$key->id] ) )
                        $this->keys[$key->id] = $this->withLoader( $key );
                }
            }
        }
        return $this->keys;
    }

    /**
     * @param string $id
     * @return expEncryptionKey|null
     */
    public function get( $id )
    {
        $id = (string)$id;
        if ( isset( $this->keys[$id] ) )
            return $this->keys[$id];
        if ( $this->inMemory || $this->loaded || !$this->installed() )
            return null;
        $row = expEncryptionKeyRecord::fetchByKeyID( $id );
        if ( !$row instanceof expEncryptionKeyRecord )
            return null;
        return $this->keys[$id] = $this->withLoader( $row->toKey() );
    }

    /**
     * The newest active key of a driver, kind and owner.
     *
     * @param string $driver
     * @param string $kind
     * @param string $owner
     * @return expEncryptionKey|null
     */
    public function active( $driver, $kind = expEncryptionKey::KIND_SECRET, $owner = 'site' )
    {
        $found = null;
        foreach ( $this->all() as $key )
        {
            if ( $key->driver === $driver && $key->kind === $kind && $key->owner === $owner && $key->isActive() )
            {
                if ( $found === null || $key->created >= $found->created )
                    $found = $key;
            }
        }
        return $found;
    }

    /**
     * Keeps a key: its secret part into the secret store (when it has one in memory), the rest into the table.
     *
     * @param expEncryptionKey $key
     * @return bool
     */
    public function add( expEncryptionKey $key )
    {
        if ( !expEncryptionEnvelope::validField( 'key', $key->id ) || strpos( $key->id, '*' ) !== false )
            return false;
        if ( $this->inMemory )
        {
            $this->keys[$key->id] = $key;
            return true;
        }
        if ( !$this->installed() )
            return false;
        $secret = $key->secret();
        if ( $secret !== null )
        {
            $name = self::SECRET_PREFIX . $key->id;
            $description = 'expEncryption ' . $key->driver . ' ' . $key->kind . ' key ' . $key->id . ( $key->label !== '' ? ' (' . $key->label . ')' : '' );
            if ( !expSecrets::set( $name, base64_encode( $secret ), self::SECRET_SCOPE, $description ) )
                return false;
            $key->secretName = $name;
        }
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $row = expEncryptionKeyRecord::fromKey( $key, expEncryptionKeyRecord::fetchByKeyID( $key->id ) );
            $row->store();
        }
        catch ( Throwable $e )
        {
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        $this->keys[$key->id] = $this->withLoader( $key );
        return true;
    }

    /**
     * Changes the status of a key (active, retired, revoked).
     *
     * @param string $id
     * @param string $status
     * @return bool
     */
    public function setStatus( $id, $status )
    {
        if ( !in_array( $status, array( expEncryptionKey::STATUS_ACTIVE, expEncryptionKey::STATUS_RETIRED, expEncryptionKey::STATUS_REVOKED ), true ) )
            return false;
        $key = $this->get( $id );
        if ( $key === null )
            return false;
        $key->status = $status;
        if ( $this->inMemory )
            return true;
        $row = expEncryptionKeyRecord::fetchByKeyID( $key->id );
        if ( !$row instanceof expEncryptionKeyRecord )
            return false;
        $row->setAttribute( 'status', $status );
        $row->setAttribute( 'modified', time() );
        $row->store();
        return true;
    }

    /** Forgets the keys read in this request (and wipes their secret parts from memory). */
    public function reset()
    {
        if ( $this->inMemory )
            return;
        foreach ( $this->keys as $key )
            $key->forgetSecret();
        $this->keys = array();
        $this->loaded = false;
    }

    /**
     * The keyring directory of the drivers that keep files (GnuPG), absolute, outside the web root.
     *
     * @return string
     */
    public static function keyringDirectory()
    {
        $dir = 'var/encryption/keyring';
        try
        {
            $ini = eZINI::instance( 'encryption.ini' );
            if ( $ini->hasVariable( 'KeySettings', 'KeyringDirectory' ) && trim( (string)$ini->variable( 'KeySettings', 'KeyringDirectory' ) ) !== '' )
                $dir = trim( (string)$ini->variable( 'KeySettings', 'KeyringDirectory' ) );
        }
        catch ( Throwable $e )
        {
        }
        if ( !eZDir::isAbsolutePath( $dir ) )
            $dir = rtrim( eZSys::rootDir(), '/' ) . '/' . $dir;
        return $dir;
    }

    /**
     * @param expEncryptionKey $key
     * @return expEncryptionKey
     */
    protected function withLoader( expEncryptionKey $key )
    {
        if ( $key->secretName !== '' )
        {
            $key->setSecretLoader( function ( expEncryptionKey $key ) {
                $value = expSecrets::get( $key->secretName );
                if ( $value === null )
                    return null;
                $decoded = base64_decode( $value, true );
                return $decoded === false ? null : $decoded;
            } );
        }
        return $key;
    }
}

?>
