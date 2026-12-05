<?php
/**
 * The fetch functions of the usernotification module, for the current user and empty without usernotification/use:
 *
 * - fetch( 'usernotification', 'notices', hash( 'limit', 10, 'offset', 0, 'state', 'unread', 'type', ..., 'source', ... ) ):
 *   rows with id, type, source, reference, created, read, title, text, url and label, newest first. state is unread,
 *   read or all (default); limit defaults to 10, at most 100. A source's own page shows its notifications with it.
 * - fetch( 'usernotification', 'unread_count' ): the number of unread notifications.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$FunctionList = array();

$FunctionList['notices'] = array( 'name' => 'notices',
    'call_method' => array( 'class' => 'expUserNotificationFunctionCollection', 'method' => 'fetchNotices' ),
    'parameter_type' => 'standard',
    'parameters' => array(
        array( 'name' => 'limit', 'type' => 'integer', 'required' => false, 'default' => 10 ),
        array( 'name' => 'offset', 'type' => 'integer', 'required' => false, 'default' => 0 ),
        array( 'name' => 'state', 'type' => 'string', 'required' => false, 'default' => 'all' ),
        array( 'name' => 'type', 'type' => 'string', 'required' => false, 'default' => '' ),
        array( 'name' => 'source', 'type' => 'string', 'required' => false, 'default' => '' ) ) );

$FunctionList['unread_count'] = array( 'name' => 'unread_count',
    'call_method' => array( 'class' => 'expUserNotificationFunctionCollection', 'method' => 'fetchUnreadCount' ),
    'parameter_type' => 'standard',
    'parameters' => array() );

?>
