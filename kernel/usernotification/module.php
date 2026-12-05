<?php
/**
 * The usernotification module: the stored notifications of the signed in user (kernel/classes/usernotification).
 *
 * - list: the page of all notifications, with the filters type, source, state, from and to (YYYY-MM-DD) and offset.
 * - open/<id>: marks the user's notification read and goes to its link, or to the list when it has none; a
 *   notification of another user or an unknown id is not found. The links of the header panel point here.
 * - action: the POST handler of the list page (Action read, unread, delete or readall, ID, the list's filters); needs
 *   the form token and goes back to the list with its filters.
 *
 * Every view needs usernotification/use, and checks it itself as well.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

$Module = array( 'name' => 'UserNotification',
                 'variable_params' => false );

$ViewList = array();

$ViewList['list'] = array(
    'functions' => array( 'use' ),
    'script' => 'list.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array(),
    'unordered_params' => array( 'type' => 'Type', 'source' => 'Source', 'state' => 'State',
                                 'from' => 'From', 'to' => 'To', 'offset' => 'Offset' ) );

$ViewList['open'] = array(
    'functions' => array( 'use' ),
    'script' => 'open.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array( 'ID' ) );

$ViewList['action'] = array(
    'functions' => array( 'use' ),
    'script' => 'action.php',
    'default_navigation_part' => 'ezmynavigationpart',
    'params' => array() );

$FunctionList = array();
// See and manage one's own notifications (the header bell, the list page, the fetch functions)
$FunctionList['use'] = array();

?>
