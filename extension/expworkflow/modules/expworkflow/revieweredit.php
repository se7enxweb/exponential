<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expworkflow/revieweredit/<instance uuid>: a reviewer's edit of the version under review. Creates a draft copied from
 * it (creator: the reviewer), stores it as edit_version of the instance and sends the reviewer to the editor.
 * POST only; ezformtoken guards the form. D:add-workflow-review-options/6
 */

$Module = $Params['Module'];
$http = eZHTTPTool::instance();
$user = eZUser::currentUser();

if ( !$user->isRegistered() )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
if ( strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) !== 'POST' || !$http->hasPostVariable( 'ReviewerEditButton' ) )
    return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );

$uuid = (string) $Params['InstanceUuid'];
$instance = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $uuid );
$object = $instance ? eZContentObject::fetch( (int) $instance->objectId ) : false;
if ( !$object )
    return $Module->handleError( eZError::KERNEL_NOT_FOUND, 'kernel' );

try
{
    $answer = expWorkflowKernelReviewerEdit::logic()->start( $uuid, (int) $user->attribute( 'contentobject_id' ), $object->canEdit() );
}
catch ( Throwable $e )
{
    eZDebug::writeError( $e->getMessage(), 'expworkflow/revieweredit' );
    $answer = array( 'ok' => false, 'version' => 0, 'error' => 'copy_failed' );
}

if ( !$answer['ok'] )
{
    // Not allowed and cannot edit look alike from outside: no hint which of the checks failed.
    $denied = in_array( $answer['error'], array( 'not_allowed', 'cannot_edit', 'unknown' ), true );
    return $Module->handleError( $denied ? eZError::KERNEL_ACCESS_DENIED : eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
}

return $Module->redirect( 'content', 'edit', array( (int) $object->attribute( 'id' ), (int) $answer['version'] ) );
