<?php
/**
 * File containing the expEncryptionKeyRecord class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * One key of expEncryption in the table exp_encryption_key: what it is and its public part. Never its secret part:
 * that is in expSecrets, under the name secret_name (encrypted with the secret store's key, which the nodes hold and
 * the database does not). See expEncryptionKeyStore.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionKeyRecord extends eZPersistentObject
{
    const TABLE = 'exp_encryption_key';

    public static function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $user = array( 'foreign_class' => 'eZUser', 'foreign_attribute' => 'contentobject_id', 'multiplicity' => '1..*' );
            $definition = array(
                'fields' => array(
                    'id' => array( 'name' => 'ID', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'key_id' => array( 'name' => 'KeyID', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'driver' => array( 'name' => 'Driver', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'kind' => array( 'name' => 'Kind', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'algorithm' => array( 'name' => 'Algorithm', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'owner' => array( 'name' => 'Owner', 'datatype' => 'string', 'default' => 'site', 'required' => true ),
                    'status' => array( 'name' => 'Status', 'datatype' => 'string', 'default' => 'active', 'required' => true ),
                    'label' => array( 'name' => 'Label', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'fingerprint' => array( 'name' => 'Fingerprint', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'public_key' => array( 'name' => 'PublicKey', 'datatype' => 'text', 'default' => '', 'required' => true ),
                    'secret_name' => array( 'name' => 'SecretName', 'datatype' => 'string', 'default' => '', 'required' => true ),
                    'created' => array( 'name' => 'Created', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'modified' => array( 'name' => 'Modified', 'datatype' => 'integer', 'default' => 0, 'required' => true ),
                    'creator_id' => array( 'name' => 'CreatorID', 'datatype' => 'integer', 'default' => 0, 'required' => true ) + $user,
                ),
                'keys' => array( 'id' ),
                'increment_key' => 'id',
                'sort' => array( 'created' => 'asc' ),
                'class_name' => 'expEncryptionKeyRecord',
                'name' => self::TABLE,
            );
        }
        return $definition;
    }

    /**
     * @param string $keyID
     * @return expEncryptionKeyRecord|null
     */
    public static function fetchByKeyID( $keyID )
    {
        return self::fetchObject( self::definition(), null, array( 'key_id' => (string)$keyID ) );
    }

    /**
     * @param array|null $conditions
     * @return expEncryptionKeyRecord[]
     */
    public static function fetchList( ?array $conditions = null )
    {
        $list = self::fetchObjectList( self::definition(), null, $conditions, array( 'created' => 'asc', 'id' => 'asc' ) );
        return is_array( $list ) ? $list : array();
    }

    /** @return expEncryptionKey the key as a value (public part decoded; the secret part is loaded on use) */
    public function toKey()
    {
        $public = (string)$this->attribute( 'public_key' );
        $decoded = $public === '' ? '' : base64_decode( $public, true );
        return new expEncryptionKey( array(
            'id' => $this->attribute( 'key_id' ), 'driver' => $this->attribute( 'driver' ), 'kind' => $this->attribute( 'kind' ),
            'algorithm' => $this->attribute( 'algorithm' ), 'owner' => $this->attribute( 'owner' ), 'status' => $this->attribute( 'status' ),
            'label' => $this->attribute( 'label' ), 'fingerprint' => $this->attribute( 'fingerprint' ),
            'public_key' => $decoded === false ? $public : $decoded, 'secret_name' => $this->attribute( 'secret_name' ),
            'created' => $this->attribute( 'created' ) ) );
    }

    /**
     * @param expEncryptionKey $key
     * @param expEncryptionKeyRecord|null $row an existing row to update
     * @return expEncryptionKeyRecord
     */
    public static function fromKey( expEncryptionKey $key, ?expEncryptionKeyRecord $row = null )
    {
        $now = time();
        if ( $row === null )
            $row = new self( array( 'created' => $key->created ?: $now,
                                    'creator_id' => class_exists( 'eZUser' ) ? (int)eZUser::currentUserID() : 0 ) );
        foreach ( array( 'key_id' => $key->id, 'driver' => $key->driver, 'kind' => $key->kind, 'algorithm' => $key->algorithm,
                         'owner' => $key->owner, 'status' => $key->status, 'label' => mb_substr( $key->label, 0, 255 ),
                         'fingerprint' => $key->fingerprint, 'public_key' => $key->publicKey === '' ? '' : base64_encode( $key->publicKey ),
                         'secret_name' => $key->secretName ) as $field => $value )
            $row->setAttribute( $field, $value );
        $row->setAttribute( 'modified', $now );
        return $row;
    }
}

?>
