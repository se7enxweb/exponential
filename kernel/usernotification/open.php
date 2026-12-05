<?php
/**
 * usernotification/open/<id>: marks the current user's notification read and redirects to its link, or to the list
 * when it has none (content gone or not readable, unknown type, a link outside this site).
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/** @var array $Params */
$module = $Params['Module'];

if ( !expUserNotificationFeed::mayUse() )
    return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$userId = (int)eZUser::currentUserID();
$id = isset( $Params['ID'] ) && is_scalar( $Params['ID'] ) ? (string)$Params['ID'] : '';
// Only the owner's own row: another user's id answers exactly like an unknown one.
$notification = ctype_digit( $id ) ? expUserNotificationService::get( $userId, (int)$id ) : null;
if ( !$notification instanceof expUserNotification )
    return $module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );

expUserNotificationService::markRead( $userId, (int)$id );
$row = expUserNotificationFeed::row( $notification, new expUserNotificationView( $userId ) );
return $module->redirectTo( $row['url'] !== '' ? $row['url'] : expUserNotificationFeed::LIST_URI );

?>
