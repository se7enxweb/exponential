<?php
/**
 * usernotification/preferences: the channels the signed in user gets each notification type on. The site decides
 * where a type goes (usernotification.ini [Subscriptions]); the user can switch off the optional channels of that list
 * for their own account, never add one, and never switch off the list itself (system). The same data as the API's
 * notifications.preferences and notifications.preferences.set (expUserNotificationPreferences).
 *
 * GET shows the page. POST (form token required) reads On[<type>][<channel>] for the checked boxes among the switches
 * the form carried (Shown[<type>][<channel>]), stores what differs from the stored state and redirects back with
 * (saved)/1, or (saved)/0 when a change was refused.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/** @var array $Params */
$module = $Params['Module'];

$user = eZUser::currentUser();
if ( !expUserNotificationFeed::mayUse( $user ) || $user->isAnonymous() )
    return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$userId = (int)$user->attribute( 'contentobject_id' );

if ( isset( $_SERVER['REQUEST_METHOD'] ) && $_SERVER['REQUEST_METHOD'] === 'POST' )
{
    $http = eZHTTPTool::instance();
    // Checked here as well as by ezformtoken: a changing request never runs without the user's form token.
    $field = defined( 'ezxFormToken::FORM_FIELD' ) ? ezxFormToken::FORM_FIELD : 'ezxform_token';
    $token = $http->hasPostVariable( $field ) ? $http->postVariable( $field ) : '';
    if ( !class_exists( 'ezxFormToken' ) || !is_string( $token ) || $token === '' || !hash_equals( (string)ezxFormToken::getToken(), $token ) )
        return $module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

    $posted = $http->hasPostVariable( 'On' ) ? $http->postVariable( 'On' ) : array();
    $shown = $http->hasPostVariable( 'Shown' ) ? $http->postVariable( 'Shown' ) : array();
    $saved = 1;
    foreach ( expUserNotificationPreferences::changes( expUserNotificationPreferences::overview( $userId ), is_array( $posted ) ? $posted : array(),
                                                       is_array( $shown ) ? $shown : array() ) as $change )
    {
        $refusal = expUserNotificationPreferences::set( $userId, $change['type'], $change['channel'], $change['enabled'] );
        if ( $refusal !== null )
        {
            eZDebug::writeWarning( "Channel {$change['channel']} of {$change['type']} not changed for user $userId: $refusal", __FILE__ );
            $saved = 0;
        }
    }
    return $module->redirectTo( 'usernotification/preferences/(saved)/' . $saved );
}

$saved = isset( $Params['Saved'] ) ? (string)$Params['Saved'] : '';

$tpl = eZTemplate::factory();
$tpl->setVariable( 'items', expUserNotificationPreferences::overview( $userId ) );
$tpl->setVariable( 'saved', $saved === '1' ? 'saved' : ( $saved === '0' ? 'refused' : '' ) );

$Result = array();
$Result['content'] = $tpl->fetch( 'design:usernotification/preferences.tpl' );
$Result['path'] = array( array( 'url' => 'usernotification/list', 'text' => ezpI18n::tr( 'kernel/usernotification', 'Notifications' ) ),
                         array( 'url' => false, 'text' => ezpI18n::tr( 'kernel/usernotification', 'Channels' ) ) );
return $Result;

?>
