<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel side of expWorkflowEditLock: the listener of the filter content/edit/access.
 */
class expWorkflowKernelEditLock
{
    /** @return expWorkflowEditLock */
    public static function lock()
    {
        $definitionOf = static function ( expWorkflowInstance $instance )
        {
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        };
        $authorOf = static function ( $objectId, $version )
        {
            $v = eZContentObjectVersion::fetchVersion( (int) $version, (int) $objectId );
            return $v ? (int) $v->attribute( 'creator_id' ) : 0;
        };
        $members = static function ( array $groups )
        {
            eZCollaborationItemHandler::instantiate( 'expworkflow' );
            return expWorkflowCollaborationHandler::expandGroups( $groups );
        };
        $systemUserId = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
        $onError = static function ( $message )
        {
            eZDebug::writeError( $message, __CLASS__ );
        };
        return new expWorkflowEditLock( new expWorkflowDbInstanceRepository(), $definitionOf, $authorOf, $members, $systemUserId, $onError );
    }

    /**
     * Narrows the edit answer of the kernel for content with a running workflow instance: false when the stage's
     * edit rule excludes the user, otherwise the answer unchanged. The user is the argument, not the current user.
     *
     * @param mixed $allowed
     * @param eZContentObject $object
     * @param eZContentObjectVersion|null $version
     * @param int $userId
     * @param string|bool $language
     * @return mixed
     */
    public static function editAccess( $allowed, $object, $version, $userId, $language )
    {
        if ( $allowed !== true || !$object instanceof eZContentObject )
            return $allowed;
        try
        {
            $answer = self::lock()->filter( $allowed, (int) $object->attribute( 'id' ), (int) $userId, $refusal );
        }
        catch ( \Throwable $e )
        {
            eZDebug::writeError( 'edit lock listener failed: ' . $e->getMessage(), __METHOD__ );
            return $allowed;
        }
        if ( $refusal )
        {
            eZDebug::writeNotice( 'Editing object ' . (int) $object->attribute( 'id' ) . ' is refused for user ' . (int) $userId
                . ': workflow stage "' . $refusal['stage'] . '" has the edit rule "' . $refusal['edit'] . '"', __METHOD__ );
        }
        return $answer;
    }
}
