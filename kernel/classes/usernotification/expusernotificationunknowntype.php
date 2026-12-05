<?php
/**
 * File containing the expUserNotificationUnknownType class.
 *
 * Stands in for a type that is not registered any more (for example the extension that emitted it is not active): the
 * notification stays listed with its date, can be marked and deleted, and has no link.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationUnknownType extends expUserNotificationBaseType
{
    public function label()
    {
        return ezpI18n::tr( 'kernel/usernotification', 'Unknown notification' );
    }

    public function title( $notification, expUserNotificationView $view )
    {
        return $this->label();
    }

    public function text( $notification, expUserNotificationView $view )
    {
        return ezpI18n::tr( 'kernel/usernotification', 'Notification of an unknown type' );
    }

    public function url( $notification, expUserNotificationView $view )
    {
        return null;
    }

    public function outwardText( array $event )
    {
        return $this->text( null, new expUserNotificationView( 0 ) );
    }
}
