<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The kernel side of expWorkflowReviewerEdit: copies the pending version with createNewVersion() and reads the
 * edit right. D:add-workflow-review-options/6
 */
class expWorkflowKernelReviewerEdit
{
    /** @return expWorkflowReviewerEdit */
    public static function logic()
    {
        $definitionOf = static function ( expWorkflowInstance $instance )
        {
            $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
            return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        };
        $members = static function ( array $groups )
        {
            eZCollaborationItemHandler::instantiate( 'expworkflow' );
            return expWorkflowCollaborationHandler::expandGroups( $groups );
        };
        $copy = static function ( $objectId, $pendingVersion, $userId )
        {
            $object = eZContentObject::fetch( (int) $objectId );
            $pending = $object ? $object->version( (int) $pendingVersion ) : false;
            if ( !$pending || (int) $pending->attribute( 'status' ) !== eZContentObjectVersion::STATUS_PENDING )
                return 0;
            $new = $object->createNewVersion( (int) $pendingVersion, true, $pending->attribute( 'initial_language_code' ) );
            return $new ? (int) $new->attribute( 'version' ) : 0;
        };
        $own = static function ( $objectId, $version, $userId )
        {
            $object = eZContentObject::fetch( (int) $objectId );
            $v = $object ? $object->version( (int) $version ) : false;
            return $v && (int) $v->attribute( 'status' ) === eZContentObjectVersion::STATUS_DRAFT && (int) $v->attribute( 'creator_id' ) === (int) $userId;
        };
        return new expWorkflowReviewerEdit( new expWorkflowDbInstanceRepository(), $definitionOf, $members, $copy, $own,
            array( __CLASS__, 'copyGone' ) );
    }

    /**
     * @return bool the reviewer copy no longer exists or is archived; draft and pending (a publish under way) keep
     *              blocking. D:fix-workflow-runtime-robustness/8a
     */
    public static function copyGone( $objectId, $version )
    {
        $v = eZContentObjectVersion::fetchVersion( (int) $version, (int) $objectId );
        return !$v || (int) $v->attribute( 'status' ) === eZContentObjectVersion::STATUS_ARCHIVED;
    }

    /** @return bool the logic offers the edit to the user and the object's edit right allows it */
    public static function offered( expWorkflowReviewerEdit $logic, expWorkflowInstance $instance, $userId )
    {
        $object = eZContentObject::fetch( (int) $instance->objectId );
        return $object && $object->canEdit() && $logic->mayEdit( $instance, (int) $userId );
    }
}
