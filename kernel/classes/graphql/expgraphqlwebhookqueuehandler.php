<?php
/**
 * File containing the expGraphQLWebhookQueueHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The expqueue handler of the job type graphql.webhook (settings/expqueue.ini): one delivery of a GraphQL webhook
 * whose end point has Delivery=queue (expGraphQLWebhooks::queue()). It sends the request as the outbox does (the same
 * body, signature, headers and delivery log line) and leaves the retries to the queue: a failed try is retried no
 * sooner than the end point's backoff, and the last one goes to the dead letter of Setup > Job queue.
 *
 * Declared only when expqueue is active: without it this file defines nothing, and nothing asks for the class.
 *
 * @since 6.0.15
 * @package kernel
 */
if ( interface_exists( 'expQueueHandler' ) && class_exists( 'expQueueHandlerBase' ) )
{
    class expGraphQLWebhookQueueHandler extends expQueueHandlerBase
    {
        /** @var expGraphQLWebhooks|null the webhooks to send with (tests); null: expGraphQLWebhooks::fromSettings() */
        public static $webhooks = null;

        public function validate( array $payload )
        {
            if ( !isset( $payload['id'], $payload['endpoint'], $payload['event'] ) || !is_array( $payload['event'] )
                 || !is_string( $payload['endpoint'] ) || !preg_match( expGraphQLWebhooks::NAME_PATTERN, $payload['endpoint'] ) )
                return 'a GraphQL webhook delivery needs id, endpoint and event';
            return null;
        }

        public function describe( expQueueJob $job )
        {
            $payload = $job->payloadArray();
            return 'GraphQL webhook ' . ( isset( $payload['endpoint'] ) ? $payload['endpoint'] : '?' ) . ': '
                 . ( isset( $payload['event']['event'] ) ? $payload['event']['event'] : '?' )
                 . ( isset( $payload['event']['objectId'] ) ? ' of object ' . (int)$payload['event']['objectId'] : '' );
        }

        public function run( expQueueJob $job, expQueueContext $context )
        {
            $webhooks = self::$webhooks instanceof expGraphQLWebhooks ? self::$webhooks : expGraphQLWebhooks::fromSettings();
            $done = $webhooks->deliverQueued( $job->payloadArray(), (int)$job->attribute( 'attempts' ) );
            if ( $done['result'] === 'sent' )
                return array( 'delivery' => $job->payloadArray()['id'], 'result' => 'sent' );
            if ( $done['result'] === 'gaveUp' )
                throw new expQueuePermanentException( (string)$done['error'] );
            throw new expQueueRetryableException( (string)$done['error'], (int)$done['retryAfter'], 'graphql_webhook' );
        }
    }
}
?>
