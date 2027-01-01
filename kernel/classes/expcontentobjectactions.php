<?php
/**
 * File containing the expContentObjectActions class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The changes the administration makes to a content object outside its edit form, as shared functions, so the pages
 * and the set objects of the API (doc/eng-us/headless/objects.md) run the same code:
 *
 * - updateStates(): the states of an object (state/assign, also per object of a subtree);
 * - partitionSectionNodes() and assignSectionToSubtrees(): a section for items and their subtrees (section/assign);
 * - restoreFromTrash(): an object of the trash back below parents (content/restore);
 * - addRelations(), addRelation() and removeRelations(): the related objects of a draft (the edit form's relations).
 *
 * Purging from the trash is Exponential\Service\Trash (content/trash, bin/php/trashpurge.php, the cronjob).
 *
 * Each function does what the page did, with the page's checks; whoever calls it decides who may (the page by its
 * view's functions, the API by the operation's policy) and what to answer.
 */
class expContentObjectActions
{
    /**
     * Sets states on an object through the kernel's operation content/updateobjectstate when it is available, else
     * eZContentOperationCollection::updateObjectState(). Either leaves out the states the object has already and those
     * the current user may not assign.
     *
     * @param int $objectID
     * @param int[] $stateIDs one per state group
     * @param bool $useTriggers run the workflows of the operation's triggers (the page does not, as before)
     * @return array|null the operation's result, null without the operation
     */
    public static function updateStates( $objectID, array $stateIDs, $useTriggers = false )
    {
        if ( eZOperationHandler::operationIsAvailable( 'content_updateobjectstate' ) )
        {
            $parameters = array( 'object_id' => $objectID, 'state_id_list' => $stateIDs );
            return $useTriggers ? eZOperationHandler::execute( 'content', 'updateobjectstate', $parameters, null, true )
                                : eZOperationHandler::execute( 'content', 'updateobjectstate', $parameters );
        }
        eZContentOperationCollection::updateObjectState( $objectID, $stateIDs );
        return null;
    }

    /**
     * The items of a section assignment the user may give the section (eZUser::canAssignSectionToObject()) and those
     * the user may not.
     *
     * @param eZUser $user
     * @param int $sectionID
     * @param eZContentObjectTreeNode[] $nodes
     * @return array( int[] allowed node ids, int[] denied node ids )
     */
    public static function partitionSectionNodes( $user, $sectionID, array $nodes )
    {
        $allowed = array();
        $denied = array();
        foreach ( $nodes as $node )
        {
            $nodeID = $node->attribute( 'node_id' );
            if ( $user->canAssignSectionToObject( $sectionID, $node->attribute( 'object' ) ) )
                $allowed[] = $nodeID;
            else
                $denied[] = $nodeID;
        }
        return array( $allowed, $denied );
    }

    /**
     * Gives a section to items and the objects below them, in one transaction, then clears the content caches. As
     * the content job: objects below an item that the user may not assign the section to keep theirs.
     *
     * @param int[] $nodeIDs items the user may give the section (partitionSectionNodes())
     * @param int $sectionID
     * @param string $scope eZSection::SCOPE_*
     * @throws RuntimeException SCOPE_INHERITED only: when the database could not be read, before anything changed
     */
    public static function assignSectionToSubtrees( array $nodeIDs, $sectionID, $scope )
    {
        if ( !$nodeIDs )
            return;
        // read for every item before the first one changes: not every database takes a change back
        if ( $scope === eZSection::SCOPE_INHERITED )
            foreach ( $nodeIDs as $nodeID )
            {
                $node = eZContentObjectTreeNode::fetch( $nodeID );
                if ( $node instanceof eZContentObjectTreeNode )
                    eZContentObjectTreeNode::sectionAssignmentObjectIDs( $node, $scope );
            }
        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $nodeIDs as $nodeID )
                eZContentObjectTreeNode::assignSectionToSubTree( $nodeID, $sectionID, false, true, $scope, true );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        eZContentCacheManager::clearAllContentCache();
    }

    /**
     * Restores an object of the trash below the given parents (the first one its main location), as the restore page
     * does: content/create below every parent is checked first (nothing changes when one fails), the object's
     * locations become these, it is published through content/publish (audited as a restore, not as a publish), taken
     * out of the trash, its reverse relations fixed, the user cache purged for a user, then the content cache cleared.
     *
     * @param eZContentObject $object an archived object (status STATUS_ARCHIVED)
     * @param int[] $parentNodeIDs
     * @return array( 'status' => 'denied' | the publish operation's status (eZModuleOperationInfo::STATUS_*) or null,
     *                'main_node_id' => int|null, 'version' => int )
     */
    public static function restoreFromTrash( eZContentObject $object, array $parentNodeIDs )
    {
        $objectID = (int)$object->attribute( 'id' );
        $class = $object->contentClass();
        $version = $object->attribute( 'current' );

        $newLocationList = array();
        foreach ( $parentNodeIDs as $parentNodeID )
        {
            $parentNode = eZContentObjectTreeNode::fetch( $parentNodeID );
            if ( !$parentNode instanceof eZContentObjectTreeNode )
                return array( 'status' => 'denied', 'main_node_id' => null, 'version' => (int)$version->attribute( 'version' ) );
            $parentNodeObject = $parentNode->attribute( 'object' );
            if ( $parentNode->checkAccess( 'create', $class->attribute( 'id' ), $parentNodeObject->attribute( 'contentclass_id' ) ) != 1 )
                return array( 'status' => 'denied', 'main_node_id' => null, 'version' => (int)$version->attribute( 'version' ) );
            $newLocationList[] = array( 'parent_node_id' => $parentNodeID, 'is_main' => !$newLocationList );
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            // only the new locations are present
            foreach ( $version->attribute( 'node_assignments' ) as $assignment )
                $assignment->purge();
            foreach ( $newLocationList as $newLocation )
                $version->assignToNode( $newLocation['parent_node_id'], $newLocation['is_main'] );

            $object->setAttribute( 'status', eZContentObject::STATUS_DRAFT );
            $object->store();
            $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
            $version->store();
            $object->restoreObjectAttributes();

            // the publish of a restore is the restore (audit: content.object.restore below), not a create or publish
            $publish = function () use ( $objectID, $version ) {
                return eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $objectID,
                                                                                  'version' => $version->attribute( 'version' ) ) );
            };
            $operationResult = class_exists( 'expAuditHook' )
                ? expAuditHook::muted( array( 'content.object.create', 'content.object.publish', 'content.object.translate' ), $publish )
                : $publish();

            $object = eZContentObject::fetch( $objectID );
            $mainNodeID = $object->attribute( 'main_node_id' );
            eZContentObjectTrashNode::purgeForObject( $objectID );
            if ( $newLocationList && $object->attribute( 'contentclass_id' ) == eZINI::instance()->variable( 'UserSettings', 'UserClassID' ) )
                eZUser::groupsChanged( $object->attribute( 'id' ) );
            eZContentObject::fixReverseRelations( $objectID, 'restore', false );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        // Audit (doc/eng-us/bc/6.0/audit.md, content.object.restore)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'content.object.restore', function () use ( $object, $mainNodeID ) {
                $main = eZContentObjectTreeNode::fetch( $mainNodeID );
                return array( 'object' => expAuditHook::object( $object ),
                              'target' => $main ? array( 'type' => 'node', 'id' => (int)$main->attribute( 'parent_node_id' ) ) : null,
                              'after' => array( 'node' => (int)$mainNodeID, 'parent' => $main ? (int)$main->attribute( 'parent_node_id' ) : null ) );
            } );
        // the cache again, after the transaction is committed
        eZContentCacheManager::clearContentCacheIfNeeded( $objectID, $version->attribute( 'version' ) );

        return array( 'status' => is_array( $operationResult ) && array_key_exists( 'status', $operationResult ) ? $operationResult['status'] : null,
                      'main_node_id' => $mainNodeID ? (int)$mainNodeID : null, 'version' => (int)$version->attribute( 'version' ) );
    }

    /**
     * Adds object relations (common) to a version of an object, as Add related objects of the edit form does: the
     * object itself and objects it already relates to in that version are left out; one transaction.
     *
     * @param eZContentObject $object
     * @param int $editVersion the version (a draft) the relations belong to
     * @param int[] $objectIDs the objects to relate to
     * @return int[] the ids that were added
     */
    public static function addRelations( eZContentObject $object, $editVersion, array $objectIDs )
    {
        $objectID = $object->attribute( 'id' );
        $relatedObjectIDArray = array();
        foreach ( $object->relatedContentObjectArray( $editVersion, false, 0, array( 'AllRelations' => eZContentObject::RELATION_COMMON ) ) as $relatedObject )
            $relatedObjectIDArray[] = $relatedObject->attribute( 'id' );

        $added = array();
        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $objectIDs as $selectedObjectID )
            {
                if ( $selectedObjectID != $objectID && !in_array( $selectedObjectID, $relatedObjectIDArray ) )
                {
                    $object->addContentObjectRelation( $selectedObjectID, $editVersion );
                    $relatedObjectIDArray[] = $selectedObjectID;
                    $added[] = (int)$selectedObjectID;
                }
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        return $added;
    }

    /**
     * Adds one object relation (common) to a version, as the edit form does for an object it has just uploaded; one
     * transaction.
     *
     * @param eZContentObject $object
     * @param int $editVersion
     * @param int $relatedObjectID
     */
    public static function addRelation( eZContentObject $object, $editVersion, $relatedObjectID )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $object->addContentObjectRelation( $relatedObjectID, $editVersion );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     * Removes object relations (common) from a version, as Remove selected of the edit form's related objects does;
     * one transaction. Embed, link and attribute relations stay: they come from the fields.
     *
     * @param eZContentObject $object
     * @param int $editVersion
     * @param int[] $objectIDs
     */
    public static function removeRelations( eZContentObject $object, $editVersion, array $objectIDs )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $objectIDs as $relationObjectID )
                $object->removeContentObjectRelation( $relationObjectID, $editVersion );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }
}

?>
