<?php
/**
 * File containing the expUpgradeStepUserNotificationTables class.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Stored user notifications and their queued deliveries: two new tables, nothing existing changes.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepUserNotificationTables extends expUpgradeSchemaStep
{
    public function id()
    {
        return '6.0.15-user-notification-tables';
    }

    public function description()
    {
        return 'User notifications: the tables expusernotif (one row per user and event) and expusernotif_delivery (queued deliveries)';
    }

    public function tables()
    {
        return array( 'expusernotif', 'expusernotif_delivery' );
    }
}
