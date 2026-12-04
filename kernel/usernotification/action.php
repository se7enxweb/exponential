<?php
/**
 * usernotification/action: the POST handler of the list page. Action is read, unread, delete (each with ID) or readall
 * (within the list's type and source filter, not its date range or state); the list's filters (type, source, state, from, to, offset) are posted along and
 * the answer is a redirect back to the list with them. Only the current user's own notifications change.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/** @var array $Params */
$module = $Params['Module'];

if ( !expUserNotificationFeed::mayUse() )
    return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$http = eZHTTPTool::instance();
$posted = function ( $name ) use ( $http ) {
    $value = $http->hasPostVariable( $name ) ? $http->postVariable( $name ) : '';
    return is_scalar( $value ) ? (string)$value : '';
};

$filter = array();
foreach ( array( 'type', 'source', 'state', 'from', 'to', 'offset' ) as $key )
    $filter[$key] = $posted( $key );
$back = expUserNotificationFeed::listURI( $filter );

if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' )
    return $module->redirectTo( $back );

// Checked here as well as by ezformtoken: a changing request never runs without the user's form token.
$field = defined( 'ezxFormToken::FORM_FIELD' ) ? ezxFormToken::FORM_FIELD : 'ezxform_token';
$token = $posted( $field );
if ( !class_exists( 'ezxFormToken' ) || $token === '' || !hash_equals( (string)ezxFormToken::getToken(), $token ) )
    return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$userId = (int)eZUser::currentUserID();
$id = $posted( 'ID' );
$id = ctype_digit( $id ) ? (int)$id : 0;
switch ( $posted( 'Action' ) )
{
    case 'read':
        expUserNotificationService::markRead( $userId, $id );
        break;
    case 'unread':
        expUserNotificationService::markUnread( $userId, $id );
        break;
    case 'delete':
        expUserNotificationService::delete( $userId, $id );
        break;
    case 'readall':
        $all = expUserNotificationFeed::filter( $filter );
        expUserNotificationService::markAllRead( $userId, array_filter( array( 'type' => $all['type'], 'source' => $all['source'] ) ) );
        break;
}

return $module->redirectTo( $back );

?>
