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
 * plain value of every version, draft and translation is encrypted; with it off, every envelope is decrypted back.
 * Values already right are left alone, so a run that stopped half way is simply run again. Each changed object's view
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
    /**
     * @param int $classAttributeID
     * @param bool $apply false: count only
     * @param int $batch values per batch
     * @param callable|null $progress function ( $done, $total )
     * @return array target (encrypt, decrypt), apply, total, pending, changed, current, failed
     */
    public static function classAttribute( $classAttributeID, $apply, $batch = 200, $progress = null )
    {
        $classAttributeID = (int)$classAttributeID;
        $encrypt = expEncryptionAttributeSettings::isEnabled( $classAttributeID );
        $report = array( 'class_attribute' => $classAttributeID, 'target' => $encrypt ? 'encrypt' : 'decrypt', 'apply' => (bool)$apply,
                         'total' => 0, 'pending' => 0, 'changed' => 0, 'current' => 0, 'failed' => 0 );
        $conditions = array( 'contentclassattribute_id' => $classAttributeID );
        $report['total'] = (int)eZPersistentObject::count( eZContentObjectAttribute::definition(), $conditions );
        $context = expEncryptionContent::context( $classAttributeID );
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
                    if ( !is_string( $raw ) || $raw === '' || $isEnvelope === $encrypt )
                    {
                        $report['current']++;
                        continue;
                    }
                    $report['pending']++;
                    if ( !$apply )
                        continue;
                    $ok = expEncryptionAccess::asSystem( function () use ( $attribute, $raw, $isEnvelope, $context ) {
                        if ( $isEnvelope )
                        {
                            $plain = expEncryption::instance()->decrypt( $raw, array( 'context' => $context ) );
                            if ( $plain === null )
                                return false;
                            $attribute->setAttribute( 'data_text', $plain );
                            $attribute->ExpEncryptionStored = array();
                        }
                        $attribute->storeData();
                        return expEncryptionEnvelope::looksLike( $attribute->rawAttribute( 'data_text' ) ) !== $isEnvelope;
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
                                                                            'pending' => $report['pending'], 'failed' => $report['failed'] ) ) );
        return $report;
    }
}

?>
