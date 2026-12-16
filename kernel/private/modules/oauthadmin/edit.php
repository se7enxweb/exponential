<?php
/**
 * File containing the oauthadmin/edit view definition
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

$session = ezcPersistentSessionInstance::get();

$module = $Params['Module'];

$applicationId = (int)$Params['ApplicationID'];
$application = $applicationId ? $session->loadIfExists( 'ezpRestClient', $applicationId ) : null;
if ( !$application instanceof ezpRestClient )
    return $module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );

$errors = array();
$isNew = $application->version == ezpRestClient::STATUS_DRAFT;
$redirectUris = implode( "\n", $application->redirectUris() );
$clientType = 'confidential';
$clientIdentifier = '';

if ( $module->isCurrentAction( 'Store') )
{
    // a field posted as a list (Name[]=...) is no value: (string) of an array is the text "Array"
    $postedString = function ( $name ) use ( $module ) {
        $value = $module->hasActionParameter( $name ) ? $module->actionParameter( $name ) : '';
        return is_string( $value ) ? $value : '';
    };
    $name = trim( $postedString( 'Name' ) );
    $uris = expOAuthRedirectUri::parseList( $module->hasActionParameter( 'RedirectURIs' )
                                            ? $postedString( 'RedirectURIs' )
                                            // a form of an earlier design posts the single EndPointURI
                                            : $postedString( 'EndPointURI' ) );
    $redirectUris = implode( "\n", $uris );
    if ( $isNew )
    {
        $clientType = $postedString( 'ClientType' ) === 'public' ? 'public' : 'confidential';
        $clientIdentifier = trim( $postedString( 'ClientIdentifier' ) );
    }
    $public = $isNew ? $clientType === 'public' : $application->isPublic();

    if ( $name === '' )
        $errors[] = ezpI18n::tr( 'design/admin/oauthadmin', 'Give the application a name.' );
    foreach ( expOAuthRedirectUri::validateList( $uris, $public ) as $problem )
        $errors[] = $problem;
    if ( $isNew && $clientIdentifier !== '' )
    {
        $problem = expOAuthClientRegistration::checkClientId( $clientIdentifier );
        if ( $problem !== null )
            $errors[] = $problem;
    }

    $application->name = $name;
    $application->description = $postedString( 'Description' );

    if ( !$errors )
    {
        // A new application gets its identifier and secret when it is first stored. They come from random_bytes():
        // the md5 of the name and uniqid() they used to be could be guessed from the name and the time. A public
        // client gets no secret: it could not keep one.
        if ( $isNew )
        {
            $application->client_id = $clientIdentifier !== '' ? $clientIdentifier : expOAuthClientRegistration::randomClientId();
            $application->client_secret = $public ? '' : expOAuthClientRegistration::randomSecret();
        }
        $application->setRedirectUris( $uris );
        $application->version = ezpRestClient::STATUS_PUBLISHED;
        $application->updated = time();
        $session->update( $application );

        return $module->redirectTo( $module->functionURI( 'view' ) . '/' . $application->id );
    }
}

if ( $module->isCurrentAction( 'Discard' ) )
{
    // if there is a draft, ditch it
    if ( $application->version == ezpRestClient::STATUS_DRAFT )
        $session->delete( $application);
    return $module->redirectTo( $module->functionURI( 'list' ) );
}

$tpl = eZTemplate::factory();
$tpl->setVariable( 'module', $module );
$tpl->setVariable( 'application', $application );
$tpl->setVariable( 'errors', $errors );
$tpl->setVariable( 'is_new', $isNew );
$tpl->setVariable( 'redirect_uris', $redirectUris );
$tpl->setVariable( 'client_type', $clientType );
$tpl->setVariable( 'client_identifier', $clientIdentifier );
$Result['path'] = array( array( 'url' => 'oauthadmin/list',
                                'text' => ezpI18n::tr( 'kernel/oauthadmin', 'oAuth admin' ) ),
                         array( 'url' => false,
                                'text' => ezpI18n::tr( 'kernel/oauthadmin', 'Edit REST application' ) )
);

$Result['content'] = $tpl->fetch( 'design:oauthadmin/edit.tpl' );
return $Result;
?>
