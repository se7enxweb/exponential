<?php
/**
 * File containing the expEncryptionReencryptQueueHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The expqueue handler of the job type encryption.reencrypt (settings/expqueue.ini): the stored values of a class
 * attribute brought in line with its "Encrypt" setting in the background, batch by batch, with progress in Setup >
 * Job queue (expEncryptionReencrypt::classAttribute()). A cancelled or interrupted job is simply run again: values
 * already right are left alone. Without expqueue, ./console exp:encryption:reencrypt does the same at once.
 *
 * Declared only when expqueue is active: without it this file defines nothing, and nothing asks for the class.
 *
 * @since 6.0.15
 * @package kernel
 */
if ( interface_exists( 'expQueueHandler' ) && class_exists( 'expQueueHandlerBase' ) )
{
    class expEncryptionReencryptQueueHandler extends expQueueHandlerBase
    {
        public function validate( array $payload )
        {
            if ( isset( $payload['shop'] ) && preg_match( '/^[A-Za-z0-9_.-]{1,64}$/', (string)$payload['shop'] ) )
                return null;
            if ( !isset( $payload['class_attribute'] ) || (int)$payload['class_attribute'] <= 0 )
                return 'an encryption.reencrypt job needs class_attribute or shop';
            return null;
        }

        public function describe( expQueueJob $job )
        {
            $payload = $job->payloadArray();
            if ( isset( $payload['shop'] ) )
                return 'Orders of the shop siteaccess ' . $payload['shop'] . ' brought in line with its shop encryption';
            return 'Encrypted values of class attribute ' . (int)( $payload['class_attribute'] ?? 0 ) . ' brought in line with its Encrypt setting';
        }

        public function run( expQueueJob $job, expQueueContext $context )
        {
            $payload = $job->payloadArray();
            $batch = max( 1, (int)( $payload['batch'] ?? expEncryption::setting( 'PerformanceSettings', 'BatchSize', 200 ) ) );
            if ( isset( $payload['shop'] ) )
            {
                $context->progress( 0, null, 'orders of ' . $payload['shop'] );
                $report = expEncryptionShop::reencryptOrders( (string)$payload['shop'], true, $batch );
                $context->progress( $report['total'], $report['total'] );
                if ( $report['failed'] > 0 )
                    throw new expQueueRetryableException( $report['failed'] . ' orders could not be rewritten', 300, 'encryption' );
                return $report;
            }
            $report = expEncryptionReencrypt::classAttribute( (int)$payload['class_attribute'], true, $batch, function ( $done, $total ) use ( $context ) {
                $context->throwIfCancelled();
                $context->progress( $done, $total );
                $context->heartbeat();
            } );
            if ( $report['failed'] > 0 )
                throw new expQueueRetryableException( $report['failed'] . ' values could not be rewritten (their key is not here?)', 300, 'encryption' );
            return $report;
        }
    }
}
?>
