<?php
/**
 * File containing the expUserNotificationBaseType class.
 *
 * Base of the notification types: the e-mail subject and text default to the title and the text.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

abstract class expUserNotificationBaseType implements expUserNotificationType
{
    public function mailSubject( $notification, expUserNotificationView $view )
    {
        return $this->title( $notification, $view );
    }

    public function mailText( $notification, expUserNotificationView $view )
    {
        return $this->text( $notification, $view );
    }
}
