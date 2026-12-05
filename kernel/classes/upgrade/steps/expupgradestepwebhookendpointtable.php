<?php
/**
 * File containing the expUpgradeStepWebhookEndpointTable class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Webhook end points kept in the database: one new table, nothing existing changes. The end points of graphql.ini
 * stay where they are; ./console exp:graphql:webhooks --import moves them into the table when wanted.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepWebhookEndpointTable extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-webhook-endpoint-table';
    }

    public function description()
    {
        return 'Webhook end points in the database: the table exp_webhook_endpoint (the end points of graphql.ini stay; exp:graphql:webhooks --import moves them)';
    }

    public function tables()
    {
        return array( 'exp_webhook_endpoint' );
    }
}

?>
