<?php
/**
 * usernotification/list: all notifications of the current user with the filters type, source, state, from and to
 * (YYYY-MM-DD) and paging. The forms of the page post to usernotification/action.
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
$filter = expUserNotificationFeed::filter( array( 'type' => $Params['Type'], 'source' => $Params['Source'], 'state' => $Params['State'],
                                                  'from' => $Params['From'], 'to' => $Params['To'], 'offset' => $Params['Offset'] ) );

// The page size of the other admin lists (the user's admin_list_limit preference)
$limits = array( 1 => 10, 2 => 25, 3 => 50 );
$preference = (int)eZPreferences::value( 'admin_list_limit' );
$limit = isset( $limits[$preference] ) ? $limits[$preference] : 25;

$tpl = eZTemplate::factory();
$tpl->setVariable( 'notifications', expUserNotificationFeed::rows( $userId, $filter, $filter['offset'], $limit ) );
$tpl->setVariable( 'notification_count', expUserNotificationService::count( $userId, expUserNotificationFeed::serviceFilter( $filter ) ) );
$tpl->setVariable( 'filter', $filter );
$tpl->setVariable( 'limit', $limit );
$tpl->setVariable( 'type_labels', expUserNotificationTypeRegistry::labels() );
$tpl->setVariable( 'page_uri', expUserNotificationFeed::listURI( array( 'offset' => 0 ) + $filter ) );
$tpl->setVariable( 'view_parameters', array( 'offset' => $filter['offset'] ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:usernotification/list.tpl' );
$Result['path'] = array( array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/usernotification', 'Notifications' ) ) );
return $Result;

?>
