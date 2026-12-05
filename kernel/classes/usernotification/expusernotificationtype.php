<?php
/**
 * File containing the expUserNotificationType interface.
 *
 * One class per notification type. A type turns the stored data of a notification into text for one viewer; it never
 * stores anything itself. Types are registered in usernotification.ini, see expUserNotificationTypeRegistry.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expUserNotificationType
{
    /** @return string the translated name of the type, used in the filter of the list page */
    public function label();

    /** @return string the one-line title of the notification for the viewer */
    public function title( $notification, expUserNotificationView $view );

    /** @return string the text of the notification for the viewer */
    public function text( $notification, expUserNotificationView $view );

    /** @return string|null an admin path the notification links to, or null for no link */
    public function url( $notification, expUserNotificationView $view );

    /**
     * The text of an outward message (chat, SMS, push) for an event. It is sent once per event, never per recipient, and
     * may only contain the type label, counts, ids and links: no names, logins, addresses or content text.
     *
     * @param array $event the event data
     * @return string
     */
    public function outwardText( array $event );

    /** @return string the subject of the e-mail form */
    public function mailSubject( $notification, expUserNotificationView $view );

    /** @return string the body text of the e-mail form */
    public function mailText( $notification, expUserNotificationView $view );
}
