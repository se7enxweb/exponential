<?php
/**
 * File containing the expEncryptionReencrypt class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Brings the stored values of a class attribute in line with its "Encrypt" setting, in batches: with Encrypt on, every
 * plain value of every version, draft and translation is encrypted, and every value of another key than the active
 * site key (after a rotation) is encrypted again with it; with Encrypt off, every envelope is decrypted back.
 * Values already right are left alone, so a run that stopped half way is simply run again. Plain values of a datatype that
 * was not made for encryption (expEncryptionContent::UNSUITED_DATATYPES) are refused and stay as they are. Each changed object's view
 * cache is cleared and it is indexed again (its page or index may still hold the value as it was).
 *
 * This is the synchronous path (./console exp:encryption:reencrypt); the background job of expqueue calls the same
 * method batch by batch.
 *
 * @since 6.0.15
 * @package kernel
 */
class expEncryptionReencrypt
{
    const JOB_TYPE = 'encryption.reencrypt';

    /**
     * Runs the re-encryption of a class attribute in the background when expqueue is there, else at once.
     *
     * @param int $classAttributeID
     * @return array queued (bool), job (its id, when queued), report (when run at once)
     */
    public static function schedule( $classAttributeID )
    {
        if ( class_exists( 'expQueue' ) && class_exists( 'expQueueConfig' ) && class_exists( 'expEncryptionReencryptQueueHandler' ) )
        {
            try
            {
                if ( expQueue::installed() && expQueueConfig::instance()->jobType( self::JOB_TYPE ) !== null )
                {
                    $job = expQueue::enqueue( self::JOB_TYPE, array( 'class_attribute' => (int)$classAttributeID ),
                                              array( 'idempotency_key' => 'encryption-reencrypt:' . (int)$classAttributeID . ':' . time(),
                                                     'resource' => 'encryption:' . (int)$classAttributeID ) );
                    return array( 'queued' => true, 'job' => is_object( $job ) && method_exists( $job, 'attribute' ) ? $job->attribute( 'id' ) : null, 'report' => null );
                }
            }
            catch ( Throwable $e )
            {
                eZDebug::writeWarning( 'The re-encryption could not be queued, it runs at once: ' . $e->getMessage(), __METHOD__ );
            }
        }
        // without the queue: at once, unless there are more values than a request should rewrite
        $limit = max( 0, (int)expEncryption::setting( 'PerformanceSettings', 'SyncLimit', 1000 ) );
        $count = (int)eZPersistentObject::count( eZContentObjectAttribute::definition(), array( 'contentclassattribute_id' => (int)$classAttributeID ) );
        if ( $count > $limit )
        {
            expEncryptionAudit::record( 'reencrypt', array( 'result' => 'pending', 'context' => expEncryptionContent::context( $classAttributeID ),
                                                            'count' => $count, 'details' => array( 'run' => './console exp:encryption:reencrypt --class-attribute=' . (int)$classAttributeID . ' --apply' ) ) );
            return array( 'queued' => false, 'job' => null, 'report' => null, 'pending' => $count );
        }
        return array( 'queued' => false, 'job' => null, 'report' => self::classAttribute( $classAttributeID, true ) );
    }

    /**
     * The class attribute's Encrypt setting changed in its defined version: its stored values follow (eZContentClassAttribute::storeVersioned()).
     *
     * @param int $classAttributeID
     * @param array $change before, after
     */
    public static function settingsChanged( $classAttributeID, array $change )
    {
        if ( empty( $change['before']['enabled'] ) === empty( $change['after']['enabled'] ) )
            return;
        try
        {
            self::schedule( $classAttributeID );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'The stored values of class attribute ' . (int)$classAttributeID . ' were not rewritten: ' . $e->getMessage()
                                 . ' (./console exp:encryption:reencrypt --class-attribute=' . (int)$classAttributeID . ' --apply)', __METHOD__ );
        }
    }

    /**
     * @param int $classAttributeID
     * @param bool $apply false: count only
     * @param int $batch values per batch
     * @param callable|null $progress function ( $done, $total )
     * @return array target (encrypt, decrypt), apply, total, pending, changed, current, failed, refused
     */
    public static function classAttribute( $classAttributeID, $apply, $batch = 200, $progress = null )
    {
        $classAttributeID = (int)$classAttributeID;
        $encrypt = expEncryptionAttributeSettings::isEnabled( $classAttributeID );
        $report = array( 'class_attribute' => $classAttributeID, 'target' => $encrypt ? 'encrypt' : 'decrypt', 'apply' => (bool)$apply,
                         'total' => 0, 'pending' => 0, 'changed' => 0, 'current' => 0, 'failed' => 0, 'refused' => 0 );
        $classAttribute = $encrypt ? eZContentClassAttribute::fetch( $classAttributeID ) : null;
        $refuses = $classAttribute instanceof eZContentClassAttribute && expEncryptionContent::refusesNewEncryption( $classAttribute->attribute( 'data_type_string' ) );
        $conditions = array( 'contentclassattribute_id' => $classAttributeID );
        $report['total'] = (int)eZPersistentObject::count( eZContentObjectAttribute::definition(), $conditions );
        $context = expEncryptionContent::context( $classAttributeID );
        // after a key rotation: values of another key than the active site key are encrypted again with it
        $site = $encrypt ? expEncryption::instance()->siteKey( expEncryptionKey::KIND_SECRET, false ) : null;
        $activeKey = $site !== null ? $site->id : null;
        $objects = array();
        $done = 0;
        for ( $offset = 0; $offset < $report['total']; $offset += $batch )
        {
            $rows = eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(), null, $conditions,
                                                         array( 'id' => 'asc', 'version' => 'asc' ), array( 'offset' => $offset, 'limit' => $batch ) );
            if ( !is_array( $rows ) || !$rows )
                break;
            $db = eZDB::instance();
            if ( $apply )
                $db->begin();
            try
            {
                foreach ( $rows as $attribute )
                {
                    $done++;
                    $raw = $attribute->rawAttribute( 'data_text' );
                    $isEnvelope = expEncryptionEnvelope::looksLike( $raw );
                    $stale = $isEnvelope && $encrypt && $activeKey !== null && ( expEncryptionEnvelope::describe( $raw )['key'] ?? '' ) !== $activeKey;
                    if ( !is_string( $raw ) || $raw === '' || ( $isEnvelope === $encrypt && !$stale ) )
                    {
                        $report['current']++;
                        continue;
                    }
                    if ( $refuses && !$isEnvelope )
                    {
                        $report['refused']++;
                        continue;
                    }
                    $report['pending']++;
                    if ( !$apply )
                        continue;
                    $ok = expEncryptionAccess::asSystem( function () use ( $attribute, $raw, $isEnvelope, $context, $stale, $encrypt ) {
                        if ( $isEnvelope )
                        {
                            $plain = expEncryption::instance()->decrypt( $raw, array( 'context' => $context ) );
                            if ( $plain === null )
                                return false;
                            $attribute->setAttribute( 'data_text', $plain );
                            // decrypted on purpose; with Encrypt on the stored envelope says that it is encrypted again
                            if ( !$encrypt )
                                $attribute->ExpEncryptionStored = array();
                        }
                        $attribute->storeData();
                        $after = $attribute->rawAttribute( 'data_text' );
                        if ( $stale )
                            return expEncryptionEnvelope::looksLike( $after ) && $after !== $raw;
                        return expEncryptionEnvelope::looksLike( $after ) !== $isEnvelope;
                    } );
                    if ( $ok )
                    {
                        $report['changed']++;
                        $objects[(int)$attribute->attribute( 'contentobject_id' )] = true;
                    }
                    else
                        $report['failed']++;
                }
            }
            catch ( Throwable $e )
            {
                if ( $apply && $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
            }
            if ( $apply )
                $db->commit();
            if ( $progress !== null )
                $progress( $done, $report['total'] );
        }
        if ( $apply )
        {
            foreach ( array_keys( $objects ) as $objectID )
            {
                try
                {
                    if ( !eZContentObject::fetch( $objectID ) instanceof eZContentObject )
                        continue;
                    eZContentCacheManager::clearContentCache( $objectID );
                    if ( class_exists( 'eZContentOperationCollection' ) )
                        eZContentOperationCollection::registerSearchObject( $objectID );
                }
                catch ( Throwable $e )
                {
                    // the values are rewritten; a cache or index that could not be refreshed is reported, not fatal
                    eZDebug::writeWarning( "Object $objectID: the view cache or search index was not refreshed: " . $e->getMessage(), __METHOD__ );
                }
            }
        }
        expEncryptionAudit::record( 'reencrypt', array( 'result' => $report['failed'] ? 'failed' : 'ok', 'context' => $context, 'count' => $report['changed'],
                                                        'details' => array( 'target' => $report['target'], 'apply' => (bool)$apply,
                                                                            'pending' => $report['pending'], 'failed' => $report['failed'], 'refused' => $report['refused'] ) ) );
        return $report;
    }

    /**
     * Rotates the site key of a kind: a new key becomes active, the active ones are retired (they still decrypt what
     * they encrypted), and the values of every encrypted class attribute are encrypted again with the new key (in the
     * background with expqueue, else at once up to SyncLimit).
     *
     * @param string $kind
     * @return array key (the new key's description), retired (ids), attributes (class attribute id => schedule())
     */
    public static function rotateSiteKey( $kind = expEncryptionKey::KIND_SECRET )
    {
        $encryption = expEncryption::instance();
        $driver = (string)expEncryption::setting( 'EncryptionSettings', 'DefaultDriver', 'sodium' );
        $old = array();
        foreach ( $encryption->keyStore()->all() as $key )
        {
            if ( $key->driver === $driver && $key->kind === $kind && $key->owner === 'site' && $key->isActive() )
                $old[] = $key->id;
        }
        $new = $encryption->generateKey( $driver, $kind, array( 'owner' => 'site', 'label' => 'Site key (rotated ' . date( 'Y-m-d' ) . ')' ) );
        foreach ( $old as $id )
        {
            $encryption->keyStore()->setStatus( $id, expEncryptionKey::STATUS_RETIRED );
            expEncryptionAudit::record( 'key.status', array( 'key' => $id, 'details' => array( 'status' => 'retired', 'by' => $new->id ) ) );
        }
        $attributes = array();
        if ( $kind === expEncryptionKey::KIND_SECRET )
        {
            foreach ( expEncryptionAttributeSettings::defined() as $id => $settings )
            {
                if ( $settings['enabled'] )
                    $attributes[$id] = self::schedule( $id );
            }
        }
        expEncryptionAudit::record( 'key.rotate', array( 'driver' => $driver, 'key' => $new->id,
                                                         'details' => array( 'retired' => implode( ' ', $old ), 'attributes' => count( $attributes ) ) ) );
        return array( 'key' => $new->describe(), 'retired' => $old, 'attributes' => $attributes );
    }
}

?>
