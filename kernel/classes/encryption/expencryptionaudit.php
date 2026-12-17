<?php
/**
 * File containing the expEncryptionAudit class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The audit of expEncryption, written twice: a line in var/log/encryption.log (rotated like every eZLog file) and a
 * row in exp_encryption_audit (when the table exists and [AuditSettings] Table=enabled).
 *
 * Never a value, a key, a passphrase or an envelope: record() keeps only scalar details under names that are not
 * on the refused list, and cuts every text to 255 characters.
 *
 * Decryption is recorded as a summary per request by default ([AuditSettings] Decrypt=summary): one line with the
 * number of values, the contexts and the objects, written when the request ends (or when the next one starts, on a
 * persistent worker). Decrypt=each writes a line per value; Decrypt=off none.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionAudit
{
    /** Details never recorded, whatever a caller hands in */
    const REFUSED = '/value|plain|secret|passphrase|password|private|envelope|cipher|payload|token/i';

    /** @var array|null the decryption summary of this request: count, refused, contexts, objects */
    protected static $summary = null;

    /** @var bool */
    protected static $shutdownRegistered = false;

    /** @var array[]|null for tests: the records, instead of the log and the table */
    public static $recordsForTest = null;

    /**
     * Records one operation.
     *
     * @param string $operation key.generate, key.status, attribute.settings, decrypt, decrypt.refused, encrypt, reencrypt, selftest ...
     * @param array $data result (ok, failed, refused), driver, key, context, object, count, details (array of scalars)
     */
    public static function record( $operation, array $data = array() )
    {
        try
        {
            $row = self::row( $operation, $data );
            if ( self::$recordsForTest !== null )
            {
                self::$recordsForTest[] = $row;
                return;
            }
            if ( self::enabled( 'LogFile' ) )
                eZLog::write( self::line( $row ), self::logFile() );
            if ( self::enabled( 'Table' ) && expKernelTableSchema::exists( expEncryptionAuditRecord::TABLE ) === true )
            {
                $record = new expEncryptionAuditRecord( $row );
                $record->store();
            }
        }
        catch ( Throwable $e )
        {
            if ( class_exists( 'eZDebug' ) )
                eZDebug::writeWarning( 'The encryption audit could not be written: ' . get_class( $e ), __METHOD__ );
        }
    }

    /**
     * A value was decrypted (or refused) in this request.
     *
     * @param string $context
     * @param int $objectID
     * @param bool $refused
     */
    public static function noteDecrypt( $context, $objectID, $refused = false )
    {
        $mode = expEncryption::setting( 'AuditSettings', 'Decrypt', 'summary' );
        if ( $mode === 'off' || $mode === 'disabled' )
            return;
        if ( $mode === 'each' )
        {
            self::record( $refused ? 'decrypt.refused' : 'decrypt', array( 'result' => $refused ? 'refused' : 'ok', 'context' => $context,
                                                                           'object' => $objectID, 'count' => 1 ) );
            return;
        }
        if ( self::$summary === null )
        {
            self::$summary = array( 'count' => 0, 'refused' => 0, 'contexts' => array(), 'objects' => array() );
            if ( !self::$shutdownRegistered && self::$recordsForTest === null )
            {
                self::$shutdownRegistered = true;
                register_shutdown_function( array( __CLASS__, 'flush' ) );
            }
        }
        self::$summary[$refused ? 'refused' : 'count']++;
        if ( count( self::$summary['contexts'] ) < 50 )
            self::$summary['contexts'][(string)$context] = true;
        if ( (int)$objectID > 0 && count( self::$summary['objects'] ) < 50 )
            self::$summary['objects'][(int)$objectID] = true;
    }

    /** Writes the decryption summary of the request, if any. */
    public static function flush()
    {
        $summary = self::$summary;
        self::$summary = null;
        if ( $summary === null )
            return;
        $objects = array_keys( $summary['objects'] );
        self::record( $summary['refused'] > 0 && $summary['count'] === 0 ? 'decrypt.refused' : 'decrypt', array(
            'result' => $summary['refused'] > 0 ? ( $summary['count'] > 0 ? 'partial' : 'refused' ) : 'ok',
            'context' => count( $summary['contexts'] ) === 1 ? (string)key( $summary['contexts'] ) : '*',
            'object' => count( $objects ) === 1 ? $objects[0] : 0,
            'count' => $summary['count'],
            'details' => array( 'refused' => $summary['refused'], 'contexts' => implode( ' ', array_keys( $summary['contexts'] ) ),
                                'objects' => implode( ' ', $objects ) ) ) );
    }

    /**
     * The row of a record (pure but for the user, siteaccess and address of the request).
     *
     * @param string $operation
     * @param array $data
     * @return array
     */
    public static function row( $operation, array $data )
    {
        $details = array();
        foreach ( (array)( $data['details'] ?? array() ) as $name => $value )
        {
            if ( !is_string( $name ) || preg_match( self::REFUSED, $name ) || !( is_scalar( $value ) || $value === null ) )
                continue;
            $details[$name] = is_string( $value ) ? mb_substr( $value, 0, 255 ) : $value;
        }
        $cut = function ( $value, $length ) {
            $value = preg_replace( '/[\x00-\x1F\x7F]/', ' ', (string)$value );
            return mb_substr( (string)$value, 0, $length );
        };
        $userID = 0;
        try
        {
            if ( class_exists( 'eZUser' ) )
                $userID = (int)eZUser::currentUserID();
        }
        catch ( Throwable $e )
        {
        }
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string)$_SERVER['REMOTE_ADDR'] : '';
        return array(
            'created' => time(),
            'user_id' => $userID,
            'siteaccess' => $cut( $GLOBALS['eZCurrentAccess']['name'] ?? ( PHP_SAPI === 'cli' ? 'cli' : '' ), 64 ),
            'operation' => $cut( $operation, 32 ),
            'result' => $cut( $data['result'] ?? 'ok', 16 ),
            'driver' => $cut( $data['driver'] ?? '', 32 ),
            'key_id' => $cut( $data['key'] ?? '', 64 ),
            'context' => $cut( $data['context'] ?? '', 64 ),
            'object_id' => (int)( $data['object'] ?? 0 ),
            'item_count' => (int)( $data['count'] ?? 0 ),
            'details' => $details ? json_encode( $details ) : '',
            'ip_hash' => $ip === '' ? '' : substr( hash( 'sha256', 'expEncryptionAudit|' . self::salt() . '|' . $ip ), 0, 32 ),
        );
    }

    /**
     * The log line of a row.
     *
     * @param array $row
     * @return string
     */
    public static function line( array $row )
    {
        $parts = array();
        foreach ( array( 'operation', 'result', 'user_id', 'siteaccess', 'driver', 'key_id', 'context', 'object_id', 'item_count', 'ip_hash' ) as $field )
        {
            if ( $row[$field] !== '' && $row[$field] !== 0 )
                $parts[] = $field . '=' . str_replace( ' ', '_', (string)$row[$field] );
        }
        if ( $row['details'] !== '' )
            $parts[] = 'details=' . $row['details'];
        return implode( ' ', $parts );
    }

    /** @return string the log file's name (in var/log) */
    public static function logFile()
    {
        $file = basename( expEncryption::setting( 'AuditSettings', 'LogFile', 'encryption.log' ) );
        return $file === '' ? 'encryption.log' : $file;
    }

    /**
     * @param string $setting LogFile or Table
     * @return bool
     */
    protected static function enabled( $setting )
    {
        if ( $setting === 'LogFile' )
            return expEncryption::setting( 'AuditSettings', 'Log', 'enabled' ) !== 'disabled';
        return expEncryption::setting( 'AuditSettings', 'Table', 'enabled' ) !== 'disabled';
    }

    /** @return string a value of this installation that addresses are hashed with (not secret, not guessable from outside) */
    protected static function salt()
    {
        static $salt = null;
        if ( $salt === null )
        {
            $salt = '';
            try
            {
                $key = class_exists( 'expSecretKey' ) && expSecretKey::supported() ? expSecretKey::current( false ) : null;
                if ( $key !== null )
                    $salt = hash_hmac( 'sha256', 'expEncryptionAudit address', $key );
            }
            catch ( Throwable $e )
            {
            }
        }
        return $salt;
    }

    /** Writes what the previous request left and forgets it (start of a request). */
    public static function resetRequest()
    {
        self::flush();
    }
}

?>
