<?php
/**
 * File containing the eZContentOperationCollection class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 9c931192e0), Copyright (C) Mugo Web, GPL v2
 * (the audit records of added and removed locations and of main location changes).
 */

/*!
  \class eZContentOperationCollection ezcontentoperationcollection.php
  \brief The class eZContentOperationCollection does

*/


if ( !class_exists( 'eZContentOperationCollection', false ) ) {
class eZContentOperationCollection
{
    /**
     * Use by {@see beginTransaction()} and {@see commitTransaction()} to handle nested publish operations
     */
    private static $operationsStack = 0;

    /**
     * Object versions whose publication moved a node of the object (publishNode(), a parent changed in the edit
     * form), keyed "<object id>/<version>"; registerSearchObject() hands them to the search engine as a move, as
     * content/move does, and removes the entry. Request-local; a persistent worker drops it at the next publication
     * of the same version at the latest.
     *
     * @var array
     */
    private static $movedByPublication = array();

    static public function readNode( $nodeID )
    {

    }

    static public function readObject( $nodeID, $userID, $languageCode )
    {
        if ( $languageCode != '' )
        {
            $node = eZContentObjectTreeNode::fetch( $nodeID, $languageCode );
        }
        else
        {
            $node = eZContentObjectTreeNode::fetch( $nodeID );
        }

        if ( !$node instanceof eZContentObjectTreeNode )
//            return $Module->handleError( eZError::KERNEL_NOT_AVAILABLE, 'kernel' );
        {
            return false;
        }


        $object = $node->attribute( 'object' );

        if ( $object === null )
//            return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
        {
            return false;
        }
/*
        if ( !$object->attribute( 'can_read' ) )
        {
//            return $Module->handleError( eZError::KERNEL_ACCESS_DENIED, 'kernel' );
            return false;
        }
*/

        return array( 'status' => true, 'object' => $object, 'node' => $node );
    }

    static public function loopNodes( $nodeID )
    {
        return array( 'parameters' => array( array( 'parent_node_id' => 3 ),
                                             array( 'parent_node_id' => 5 ),
                                             array( 'parent_node_id' => 12 ) ) );
    }

    static public function loopNodeAssignment( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );

        $version = $object->version( $versionNum );
        $nodeAssignmentList = $version->attribute( 'node_assignments' );

        $parameters = array();
        foreach ( $nodeAssignmentList as $nodeAssignment )
        {
            if ( $nodeAssignment->attribute( 'parent_node' ) > 0 )
            {
                if ( $nodeAssignment->attribute( 'is_main' ) == 1 )
                {
                    $mainNodeID = self::publishNode( $nodeAssignment->attribute( 'parent_node' ), $objectID, $versionNum, false );
                }
                else
                {
                    $parameters[] = array( 'parent_node_id' => $nodeAssignment->attribute( 'parent_node' ) );
                }
            }
        }
        for ( $i = 0; $i < count( $parameters ); $i++ )
        {
            $parameters[$i]['main_node_id'] = $mainNodeID;
        }

        return array( 'parameters' => $parameters );
    }

    function publishObjectExtensionHandler( $contentObjectID, $contentObjectVersion )
    {
        eZContentObjectEditHandler::executePublish( $contentObjectID, $contentObjectVersion );
    }

    /**
     * Starts a database transaction.
     */
    static public function beginTransaction()
    {
        // We only start a transaction if another content publish operation hasn't been started
        if ( ++self::$operationsStack === 1 )
        {
            eZDB::instance()->begin();
        }
    }

    /**
     * Commit a previously started database transaction.
     */
    static public function commitTransaction()
    {
        if ( --self::$operationsStack === 0 )
        {
            eZDB::instance()->commit();
        }
    }

    /**
     * The steps check-review-hold and check-review-hold-after-workflow of the publish operation: a held object
     * (expReviewHold, doc/eng-us/features/6.0/review-hold.md) is published only by a user whose content/publish
     * allows the held state; otherwise the publication is cancelled and the version stays a draft.
     *
     * @param int $objectID
     * @param int $versionNum
     * @return array|null
     */
    static public function checkReviewHold( $objectID, $versionNum )
    {
        return class_exists( 'expReviewHold' ) ? expReviewHold::checkPublish( $objectID, $versionNum ) : null;
    }

    /**
     * The step auto-review-hold of the publish operation: the first publication of an object of a class in
     * content.ini [ReviewHoldSettings] AutoHoldClassList[] by a user who is not exempt is held for review and hidden
     * (expReviewHoldAuto, doc/eng-us/features/6.0/review-hold.md, "Auto-hold").
     *
     * @param int $objectID
     * @param int $versionNum
     * @return null
     */
    static public function autoReviewHold( $objectID, $versionNum )
    {
        if ( class_exists( 'expReviewHoldAuto' ) && class_exists( 'expReviewHold' ) )
            expReviewHoldAuto::published( (int)$objectID, (int)$versionNum );
        return null;
    }

    static public function setVersionStatus( $objectID, $versionNum, $status )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                if ( !$versionNum )
                {
                    $objectRows = $db->arrayQuery( $db->sqlForUpdate( "SELECT * FROM ezcontentobject WHERE id = $objectID" ) );

                    if ( empty( $objectRows ) )
                    {
                        $db->commit(); // We haven't made any changes, but commit here to avoid affecting any outer transactions.
                        return;
                    }

                    $versionNum = $objectRows[0]['current_version'];
                }

                $versionRows = $db->arrayQuery( $db->sqlForUpdate( "SELECT * FROM ezcontentobject_version WHERE version = $versionNum AND contentobject_id = $objectID" ) );

                if ( empty( $versionRows ) )
                {
                    $db->commit(); // We haven't made any changes, but commit here to avoid affecting any outer transactions.
                    return;
                }

                $version = eZContentObjectVersion::fetch( $versionRows[0]['id'] );
                if ( !$version )
                {
                    $db->commit(); // We haven't made any changes, but commit here to avoid affecting any outer transactions.
                    return;
                }

                $version->setAttribute( 'status', $status );
                $version->store();

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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
    }

    static public function setObjectStatusPublished( $objectID, $versionNum )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $object = eZContentObject::fetch( $objectID );
        $version = $object->version( $versionNum );
        // the GraphQL event journal tells a new object (publish) from a new version (update)
        $wasPublished = (int)$object->attribute( 'published' ) > 0 && (int)$object->attribute( 'status' ) == eZContentObject::STATUS_PUBLISHED;

        // Audit (doc/eng-us/bc/6.0/audit.md): the state before this version is published, for content.object.create,
        // content.object.publish and content.object.translate
        $auditBefore = null;
        if ( class_exists( 'expAuditHook' )
             && ( expAuditHook::on( 'content.object.create' ) || expAuditHook::on( 'content.object.publish' ) || expAuditHook::on( 'content.object.translate' )
                  || expAuditHook::on( 'access.user.change' ) ) )
        {
            $auditBefore = expAuditHook::safe( function () use ( $object ) {
                return array( 'published' => (int)$object->attribute( 'published' ) > 0 && (int)$object->attribute( 'status' ) == eZContentObject::STATUS_PUBLISHED,
                              'version' => (int)$object->attribute( 'current_version' ),
                              'language_mask' => (int)$object->attribute( 'language_mask' ),
                              'extra_languages' => $object->languageSet()->extraIDs(),
                              'modified' => (int)$object->attribute( 'modified' ) );
            } );
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                $object->setAttribute( 'status', eZContentObject::STATUS_PUBLISHED );
                $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PUBLISHED );
                $object->setAttribute( 'current_version', $versionNum );

                $objectIsAlwaysAvailable = $object->isAlwaysAvailable();
                $object->setAttribute( 'language_mask', eZContentLanguage::maskByLocale( $version->translationList( false, false ), $objectIsAlwaysAvailable ) );

                if ( $object->attribute( 'published' ) == 0 )
                {
                    $object->setAttribute( 'published', time() );
                }
                $object->setAttribute( 'modified', time() );
                $classID = $object->attribute( 'contentclass_id' );

                $class = eZContentClass::fetch( $classID );
                $objectName = $class->contentObjectName( $object );
                $object->setName( $objectName, $versionNum );
                $existingTranslations = $version->translations( false );
                foreach( $existingTranslations as $translation )
                {
                    $translatedName = $class->contentObjectName( $object, $versionNum, $translation );
                    $object->setName( $translatedName, $versionNum, $translation );
                }

                if ( $objectIsAlwaysAvailable )
                {
                    $initialLanguageID = $object->attribute( 'initial_language_id' );
                    $object->setAlwaysAvailableLanguageID( $initialLanguageID );
                }

                $version->store();
                $object->store();

                eZContentObjectTreeNode::setVersionByObjectID( $objectID, $versionNum );

                $nodes = $object->assignedNodes();
                foreach ( $nodes as $node )
                {
                    $node->setName( $object->attribute( 'name' ) );
                    $node->updateSubTreePath();
                }

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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

        /* Check if current class is the user class, and if so, clean up the user-policy cache */
        if ( in_array( $classID, eZUser::contentClassIDs() ) )
        {
            eZUser::purgeUserCacheByUserId( $object->attribute( 'id' ) );
        }

        if ( $auditBefore !== null )
            self::auditPublished( $object, $version, $auditBefore );

        // content/publish ( object id, version ) for listeners (site.ini [Event] Listeners[]), and the live mirror of
        // the data tables, in every process (a web request, a command, a queue worker); it acts at the end of the request
        ezpEvent::getInstance()->notify( 'content/publish', array( (int)$objectID, (int)$versionNum ) );
        if ( class_exists( 'expDataSyncListener' ) )
            expDataSyncListener::published( (int)$objectID, (int)$versionNum );
        // the GraphQL event journal (webhooks, subscriptions), written at the end of the request
        if ( class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::published( (int)$objectID, (int)$versionNum, $wasPublished );
        // image aliases made in the background (image.ini [AliasSettings] PreGenerate, on-demand mode): queued, never
        // converted here
        if ( class_exists( 'expImageAliasPublish' ) )
            expImageAliasPublish::published( (int)$objectID, (int)$versionNum );
    }

    /**
     * Records the publication of a version (doc/eng-us/bc/6.0/audit.md): content.object.create for the first published
     * version, content.object.publish for a later one (with the identifiers of the attributes that changed, never
     * their values), and content.object.translate when it adds languages.
     *
     * @param eZContentObject $object
     * @param eZContentObjectVersion $version
     * @param array $before published, version, language_mask, modified
     */
    static protected function auditPublished( $object, $version, array $before )
    {
        $languagesBefore = $before['published'] ? expAuditHook::languages( $before['language_mask'], isset( $before['extra_languages'] ) ? $before['extra_languages'] : array() ) : array();
        $languagesAfter = expAuditHook::languages( $object->attribute( 'language_mask' ), $object->languageSet()->extraIDs() );
        $mainNodeID = (int)$object->attribute( 'main_node_id' );
        $target = $mainNodeID ? array( 'type' => 'node', 'id' => $mainNodeID ) : null;
        $objectDesc = expAuditHook::object( $object ) + array( 'version' => (int)$version->attribute( 'version' ) );
        if ( !$before['published'] )
        {
            expAuditHook::emit( 'content.object.create', function () use ( $object, $objectDesc, $target, $languagesAfter ) {
                return array( 'object' => $objectDesc, 'target' => $target,
                              'after' => array( 'class' => (string)$object->attribute( 'class_identifier' ), 'languages' => $languagesAfter,
                                                'section' => (int)$object->attribute( 'section_id' ), 'owner' => (int)$object->attribute( 'owner_id' ) ) );
            } );
            return;
        }
        self::auditUserChanged( $object, $version, $before );
        expAuditHook::emit( 'content.object.publish', function () use ( $object, $version, $objectDesc, $target, $before, $languagesBefore, $languagesAfter ) {
            $changed = array();
            $previous = eZContentObjectVersion::fetchVersion( $before['version'], $object->attribute( 'id' ) );
            if ( $previous )
            {
                $old = array();
                foreach ( (array)$previous->contentObjectAttributes() as $a )
                    $old[$a->attribute( 'contentclass_attribute_identifier' )] = array( $a->attribute( 'data_text' ), $a->attribute( 'data_int' ),
                                                                                    $a->attribute( 'data_float' ), $a->attribute( 'sort_key_string' ) );
                foreach ( (array)$version->contentObjectAttributes() as $a )
                {
                    $id = $a->attribute( 'contentclass_attribute_identifier' );
                    $now = array( $a->attribute( 'data_text' ), $a->attribute( 'data_int' ), $a->attribute( 'data_float' ), $a->attribute( 'sort_key_string' ) );
                    if ( !isset( $old[$id] ) || $old[$id] != $now )
                        $changed[] = (string)$id;
                }
                sort( $changed );
            }
            return array( 'object' => $objectDesc, 'target' => $target,
                          'before' => array( 'version' => $before['version'], 'languages' => $languagesBefore, 'modified' => $before['modified'] ),
                          'after' => array( 'version' => (int)$version->attribute( 'version' ), 'languages' => $languagesAfter,
                                            'modified' => (int)$object->attribute( 'modified' ), 'changed_attributes' => array_values( array_unique( $changed ) ) ) );
        } );
        $added = array_values( array_diff( $languagesAfter, $languagesBefore ) );
        if ( $added )
        {
            expAuditHook::emit( 'content.object.translate', function () use ( $objectDesc, $added, $languagesBefore, $languagesAfter ) {
                return array( 'object' => $objectDesc, 'target' => array( 'type' => 'language', 'id' => implode( ',', $added ) ),
                              'before' => array( 'languages' => $languagesBefore ), 'after' => array( 'languages' => $languagesAfter ) );
            } );
        }
    }

    /**
     * Records the edit of a user account (doc/eng-us/bc/6.0/member-management.md, access.user.change): each attribute
     * that changed with its value before and after, as text. The account attribute itself (login, e-mail, password) is
     * left out: access.user.email.change, access.user.login.change and access.user.password.change record it, the
     * password never. [AuditPrivacySettings] NeverRecord[] drops further attributes by identifier, and
     * [AuditRecordSettings] MaxValueLength cuts long values.
     *
     * @param eZContentObject $object
     * @param eZContentObjectVersion $version
     * @param array $before published, version, language_mask, modified
     */
    static protected function auditUserChanged( $object, $version, array $before )
    {
        if ( !expAuditHook::on( 'access.user.change' ) || !in_array( (int)$object->attribute( 'contentclass_id' ), array_map( 'intval', eZUser::contentClassIDs() ), true ) )
            return;
        expAuditHook::emit( 'access.user.change', function () use ( $object, $version, $before ) {
            $previous = eZContentObjectVersion::fetchVersion( $before['version'], $object->attribute( 'id' ) );
            if ( !$previous )
                return null;
            $text = function ( $attribute ) {
                $value = $attribute->hasContent() ? $attribute->toString() : '';
                return is_scalar( $value ) ? (string)$value : json_encode( $value );
            };
            $old = array();
            foreach ( (array)$previous->contentObjectAttributes() as $a )
            {
                if ( $a->attribute( 'data_type_string' ) !== 'ezuser' )
                    $old[$a->attribute( 'contentclass_attribute_identifier' ) . '|' . $a->attribute( 'language_code' )] = $text( $a );
            }
            $fieldsBefore = array();
            $fieldsAfter = array();
            foreach ( (array)$version->contentObjectAttributes() as $a )
            {
                if ( $a->attribute( 'data_type_string' ) === 'ezuser' )
                    continue;
                $identifier = (string)$a->attribute( 'contentclass_attribute_identifier' );
                $now = $text( $a );
                $key = $identifier . '|' . $a->attribute( 'language_code' );
                if ( !array_key_exists( $key, $old ) || $old[$key] !== $now )
                {
                    $fieldsBefore[$identifier] = array_key_exists( $key, $old ) ? $old[$key] : null;
                    $fieldsAfter[$identifier] = $now;
                }
            }
            if ( !$fieldsAfter )
                return null;
            ksort( $fieldsBefore );
            ksort( $fieldsAfter );
            $user = eZUser::fetch( (int)$object->attribute( 'id' ) );
            return array( 'object' => $user instanceof eZUser ? expAuditHook::user( $user ) : expAuditHook::object( $object ),
                          'before' => array( 'version' => (int)$before['version'], 'fields' => $fieldsBefore ),
                          'after' => array( 'version' => (int)$version->attribute( 'version' ), 'fields' => $fieldsAfter ) );
        } );
    }

    static public function attributePublishAction( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        $nodes = $object->assignedNodes();
        $version = $object->version( $versionNum );
        $contentObjectAttributes = $object->contentObjectAttributes( true, $versionNum, $version->initialLanguageCode(), false );
        foreach ( $contentObjectAttributes as $contentObjectAttribute )
        {
            $contentObjectAttribute->onPublish( $object, $nodes );
        }
    }

    /*!
     \static
     Generates the related viewcaches (PreGeneration) for the content object.
     It will only do this if [ContentSettings]/PreViewCache in site.ini is enabled.

     \param $objectID The ID of the content object to generate caches for.
    */
    static public function generateObjectViewCache( $objectID )
    {
        eZContentCacheManager::generateObjectViewCache( $objectID );
    }

    /*!
     \static
     Clears the related viewcaches for the content object using the smart viewcache system.

     \param $objectID The ID of the content object to clear caches for
     \param $versionNum The version of the object to use or \c true for current version
     \param $additionalNodeList An array with node IDs to add to clear list,
                                or \c false for no additional nodes.
    */
    static public function clearObjectViewCache( $objectID, $versionNum = true, $additionalNodeList = false )
    {
        eZContentCacheManager::clearContentCacheIfNeeded( $objectID, $versionNum, $additionalNodeList );
    }


    static public function publishNode( $parentNodeID, $objectID, $versionNum, $mainNodeID )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $object         = eZContentObject::fetch( $objectID );
        $nodeAssignment = eZNodeAssignment::fetch( $objectID, $versionNum, $parentNodeID );
        $version = $object->version( $versionNum );

        $fromNodeID       = $nodeAssignment->attribute( 'from_node_id' );
        $originalObjectID = $nodeAssignment->attribute( 'contentobject_id' );

        $nodeID           =  $nodeAssignment->attribute( 'parent_node' );
        $opCode           =  $nodeAssignment->attribute( 'op_code' );
        // The tree, not a translation: found whatever the prioritized languages
        $parentNode       = eZContentObjectTreeNode::fetchStructural( $nodeID );

        // if parent doesn't exist, return. See issue #18320
        if ( !$parentNode instanceof eZContentObjectTreeNode )
        {
            eZDebug::writeError( "Parent node doesn't exist. object id: $objectID, node_assignment id: " . $nodeAssignment->attribute( 'id' ), __METHOD__ );
            return;
        }
        $parentNodeID     =  $parentNode->attribute( 'node_id' );
        $existingNode     =  null;

        $db = eZDB::instance();
        $db->begin();
        if ( strlen( $nodeAssignment->attribute( 'parent_remote_id' ) ) > 0 )
        {
            $existingNode = eZContentObjectTreeNode::fetchByRemoteID( $nodeAssignment->attribute( 'parent_remote_id' ) );
        }
        // The node found by the assignment's remote ID is taken only when it is this object's node below this parent;
        // a remote ID that names another object's node (a package import, a copy) must not have that node changed.
        // This was "if ( !$existingNode );" with an empty statement, so the lookup below always ran.
        if ( !$existingNode instanceof eZContentObjectTreeNode
             || (int)$existingNode->attribute( 'contentobject_id' ) !== (int)$object->attribute( 'id' )
             || (int)$existingNode->attribute( 'parent_node_id' ) !== (int)$nodeID )
        {
            $existingNode = eZContentObjectTreeNode::findNode( $nodeID , $object->attribute( 'id' ), true );
        }
        $updateSectionID = false;
        // now we check the op_code to see what to do
        if ( ( $opCode & 1 ) == eZNodeAssignment::OP_CODE_NOP )
        {
            // There is nothing to do so just return
            $db->commit();
            if ( $mainNodeID == false )
            {
                return $object->attribute( 'main_node_id' );
            }

            return;
        }

        $updateFields = false;

        if ( $opCode == eZNodeAssignment::OP_CODE_MOVE ||
             $opCode == eZNodeAssignment::OP_CODE_CREATE )
        {
//            if ( $fromNodeID == 0 || $fromNodeID == -1)
            if ( $opCode == eZNodeAssignment::OP_CODE_CREATE ||
                 $opCode == eZNodeAssignment::OP_CODE_SET )
            {
                // If the node already exists it means we have a conflict (for 'CREATE').
                // We resolve this by leaving node-assignment data be.
                if ( $existingNode == null )
                {
                    $parentNode = eZContentObjectTreeNode::fetchStructural( $nodeID );

                    $user = eZUser::currentUser();
                    if ( !eZSys::isShellExecution() and !$user->isAnonymous() )
                    {
                        eZContentBrowseRecent::createNew( $user->id(), $parentNode->attribute( 'node_id' ), $parentNode->attribute( 'name' ) );
                    }
                    $updateFields = true;

                    $existingNode = $parentNode->addChild( $object->attribute( 'id' ), true );

                    if ( $fromNodeID == -1 )
                    {
                        $updateSectionID = true;
                    }
                }
                elseif ( $opCode == eZNodeAssignment::OP_CODE_SET )
                {
                    $updateFields = true;
                }
            }
            elseif ( $opCode == eZNodeAssignment::OP_CODE_MOVE )
            {
                if ( $fromNodeID == 0 || $fromNodeID == -1 )
                {
                    eZDebug::writeError( "NodeAssignment '" . $nodeAssignment->attribute( 'id' ) . "' is marked with op_code='$opCode' but has no data in from_node_id. Cannot use it for moving node.", __METHOD__ );
                }
                else
                {
                    // clear cache for old placement.
                    $additionalNodeIDList = array( $fromNodeID );

                    eZContentCacheManager::clearContentCacheIfNeeded( $objectID, $versionNum, $additionalNodeIDList );

                    $originalNode = eZContentObjectTreeNode::fetchNode( $originalObjectID, $fromNodeID );
                    if ( $originalNode->attribute( 'main_node_id' ) == $originalNode->attribute( 'node_id' ) )
                    {
                        $updateSectionID = true;
                    }
                    $originalNode->move( $parentNodeID );
                    $existingNode = eZContentObjectTreeNode::fetchNode( $originalObjectID, $parentNodeID );
                    $updateFields = true;
                    // the node and its subtree have a new path: the search engine hears of a move once the
                    // version is published (registerSearchObject())
                    self::$movedByPublication[(int)$objectID . '/' . (int)$versionNum] = true;
                }
            }
        }
        elseif ( $opCode == eZNodeAssignment::OP_CODE_REMOVE )
        {
            $db->commit();
            return;
        }

        if ( $updateFields )
        {
            if ( strlen( $nodeAssignment->attribute( 'parent_remote_id' ) ) > 0 )
            {
                $existingNode->setAttribute( 'remote_id', $nodeAssignment->attribute( 'parent_remote_id' ) );
            }
            if ( $nodeAssignment->attribute( 'is_hidden' ) )
            {
                $existingNode->setAttribute( 'is_hidden', 1 );
                $existingNode->setAttribute( 'is_invisible', 1 );
            }
            $existingNode->setAttribute( 'priority', $nodeAssignment->attribute( 'priority' ) );
            $existingNode->setAttribute( 'sort_field', $nodeAssignment->attribute( 'sort_field' ) );
            $existingNode->setAttribute( 'sort_order', $nodeAssignment->attribute( 'sort_order' ) );
        }
        $existingNode->setAttribute( 'contentobject_is_published', 1 );

        eZDebug::createAccumulatorGroup( 'nice_urls_total', 'Nice urls' );

        if ( $mainNodeID > 0 )
        {
            $existingNodeID = $existingNode->attribute( 'node_id' );
            if ( $existingNodeID != $mainNodeID )
            {
                eZContentBrowseRecent::updateNodeID( $existingNodeID, $mainNodeID );
            }
            $existingNode->setAttribute( 'main_node_id', $mainNodeID );
        }
        else
        {
            $existingNode->setAttribute( 'main_node_id', $existingNode->attribute( 'node_id' ) );
        }

        $existingNode->store();

        if ( $updateSectionID )
        {
            eZContentOperationCollection::updateSectionID( $objectID, $versionNum );
        }
        $db->commit();
        if ( $mainNodeID == false )
        {
            return $existingNode->attribute( 'node_id' );
        }
    }

    static public function updateSectionID( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );

        $version = $object->version( $versionNum );

        if ( $versionNum == 1 or
             $object->attribute( 'current_version' ) == $versionNum )
        {
            $newMainAssignment = null;
            $newMainAssignments = eZNodeAssignment::fetchForObject( $objectID, $versionNum, 1 );
            if ( isset( $newMainAssignments[0] ) )
            {
                $newMainAssignment = $newMainAssignments[0];
            }
            // we should not update section id for toplevel nodes
            if ( $newMainAssignment && $newMainAssignment->attribute( 'parent_node' ) != 1 )
            {
                // We should check if current object already has been updated for section_id
                // If yes we should not update object section_id by $parentNodeSectionID
                $sectionID = $object->attribute( 'section_id' );
                if ( $sectionID > 0 )
                    return;

                $newParentObject = $newMainAssignment->getParentObject();
                if ( !$newParentObject )
                {
                    return array( 'status' => eZModuleOperationInfo::STATUS_CANCELLED );
                }
                $parentNodeSectionID = $newParentObject->attribute( 'section_id' );
                $object->setAttribute( 'section_id', $parentNodeSectionID );
                $object->store();
            }

            return;
        }

        $newMainAssignmentList = eZNodeAssignment::fetchForObject( $objectID, $versionNum, 1 );
        $newMainAssignment = ( count( $newMainAssignmentList ) ) ? array_pop( $newMainAssignmentList ) : null;

        $currentVersion = $object->attribute( 'current' );
        // Here we need to fetch published nodes and not old node assignments.
        $oldMainNode = $object->mainNode();

        if ( $newMainAssignment && $oldMainNode
             &&  $newMainAssignment->attribute( 'parent_node' ) != $oldMainNode->attribute( 'parent_node_id' ) )
        {
            $oldMainParentNode = $oldMainNode->attribute( 'parent' );
            if ( $oldMainParentNode )
            {
                $oldParentObject = $oldMainParentNode->attribute( 'object' );
                $oldParentObjectSectionID = $oldParentObject->attribute( 'section_id' );
                if ( $oldParentObjectSectionID == $object->attribute( 'section_id' ) )
                {
                    $newParentNode = $newMainAssignment->attribute( 'parent_node_obj' );
                    if ( !$newParentNode )
                        return;
                    $newParentObject = $newParentNode->attribute( 'object' );
                    if ( !$newParentObject )
                        return;

                    $newSectionID = $newParentObject->attribute( 'section_id' );

                    if ( $newSectionID != $object->attribute( 'section_id' ) )
                    {
                        $oldSectionID = $object->attribute( 'section_id' );
                        $object->setAttribute( 'section_id', $newSectionID );

                        $db = eZDB::instance();
                        $db->begin();
                        try
                        {
                            try
                            {
                                $object->store();
                                $mainNodeID = $object->attribute( 'main_node_id' );
                                if ( $mainNodeID > 0 )
                                {
                                    eZContentObjectTreeNode::assignSectionToSubTree( $mainNodeID,
                                                                                     $newSectionID,
                                                                                     $oldSectionID );
                                }
                            }
                            catch ( Throwable $e )
                            {
                                // nothing of a transaction that failed half way is committed by a later commit()
                                if ( $db->transactionCounter() > 0 )
                                    $db->rollback();
                                throw $e;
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
                    }
                }
            }
        }
    }

    static public function removeOldNodes( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object instanceof eZContentObject )
        {
            eZDebug::writeError( 'Unable to find object #' . $objectID, __METHOD__ );
            return;
        }

        $version = $object->version( $versionNum );
        if ( !$version instanceof eZContentObjectVersion )
        {
            eZDebug::writeError( 'Unable to find version #' . $versionNum . ' for object #' . $objectID, __METHOD__ );
            return;
        }

        $moveToTrash = true;

        $assignedExistingNodes = $object->attribute( 'assigned_nodes' );

        $curentVersionNodeAssignments = $version->attribute( 'node_assignments' );
        $removeParentNodeList = array();
        $removeAssignmentsList = array();
        foreach ( $curentVersionNodeAssignments as $nodeAssignment )
        {
            $nodeAssignmentOpcode = $nodeAssignment->attribute( 'op_code' );
            if ( $nodeAssignmentOpcode == eZNodeAssignment::OP_CODE_REMOVE ||
                 $nodeAssignmentOpcode == eZNodeAssignment::OP_CODE_REMOVE_NOP )
            {
                $removeAssignmentsList[] = $nodeAssignment->attribute( 'id' );
                if ( $nodeAssignmentOpcode == eZNodeAssignment::OP_CODE_REMOVE )
                {
                    $removeParentNodeList[] = $nodeAssignment->attribute( 'parent_node' );
                }
            }
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {
                foreach ( $assignedExistingNodes as $node )
                {
                    if ( in_array( $node->attribute( 'parent_node_id' ), $removeParentNodeList ) )
                    {
                        eZContentObjectTreeNode::removeSubtrees( array( $node->attribute( 'node_id' ) ), $moveToTrash );
                    }
                }

                if ( count( $removeAssignmentsList ) > 0 )
                {
                    eZNodeAssignment::purgeByID( $removeAssignmentsList );
                }

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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
    }

    // New function which resets the op_code field when the object is published.
    static public function resetNodeassignmentOpcodes( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        $version = $object->version( $versionNum );
        $nodeAssignments = $version->attribute( 'node_assignments' );
        foreach ( $nodeAssignments as $nodeAssignment )
        {
            if ( ( $nodeAssignment->attribute( 'op_code' ) & 1 ) == eZNodeAssignment::OP_CODE_EXECUTE )
            {
                $nodeAssignment->setAttribute( 'op_code', ( $nodeAssignment->attribute( 'op_code' ) & ~1 ) );
                $nodeAssignment->store();
            }
        }
    }

    /**
     * Removes the queued search index entries of objects that leave the tree (deleteObject()): index_object and
     * index_moved_node, as a moved object in the trash has no subtree left to reindex either.
     *
     * @param int[] $objectIDList
     */
    private static function removePendingIndexActions( array $objectIDList )
    {
        if ( empty( $objectIDList ) )
            return;
        $filterConds = array( 'param' => array( array_values( $objectIDList ) ) );
        eZPendingActions::removeByAction( 'index_object', $filterConds );
        eZPendingActions::removeByAction( 'index_moved_node', $filterConds );
    }

    /**
     * Whether the publication of $version moved a node of the object; removes the mark.
     *
     * @param int $objectID
     * @param int $version
     * @return bool
     */
    private static function takeMovedByPublication( $objectID, $version )
    {
        $key = (int)$objectID . '/' . (int)$version;
        if ( !isset( self::$movedByPublication[$key] ) )
            return false;
        unset( self::$movedByPublication[$key] );
        return true;
    }

    /**
     * Registers the object in search engine.
     *
     * @note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     *       the calls within a db transaction; thus within db->begin and db->commit.
     *
     * @param int $objectID Id of the object.
     * @param int $version The version the publish operation published (its step register-search-object passes
     *                     object_id and version); a version whose publication moved a node of the object
     *                     is handed to the search engine as a move ({@see eZSearch::addNodeAssignment()})
     * @param bool $isMoved true if node is being moved: with delayed indexing the entry is index_moved_node
     *                      (the cronjob reindexes the subtree) instead of index_object
     */
    static public function registerSearchObject( $objectID, $version = null, $isMoved = false )
    {
        $objectID = (int)$objectID;
        eZDebug::createAccumulatorGroup( 'search_total', 'Search Total' );

        if ( $version !== null && self::takeMovedByPublication( $objectID, $version ) && !$isMoved )
        {
            // A parent changed in the edit form moves the node like content/move: an engine that implements
            // addNodeAssignment() registers the object as moved itself (ezfind: index_moved_node with delayed
            // indexing, so the subtree's paths are reindexed); for any other engine nothing changes
            $object = eZContentObject::fetch( $objectID );
            $engine = eZSearch::getEngine();
            if ( $object instanceof eZContentObject && $engine instanceof ezpSearchEngine &&
                 method_exists( $engine, 'addNodeAssignment' ) && !eZSearch::isDisabled() )
            {
                $nodeIDList = array();
                $rows = $object->assignedNodes( false );
                foreach ( is_array( $rows ) ? $rows : array() as $row )
                    $nodeIDList[] = (int)$row['node_id'];
                eZSearch::addNodeAssignment( (int)$object->attribute( 'main_node_id' ), $objectID, $nodeIDList, true );
                return;
            }
        }

        $ini = eZINI::instance( 'site.ini' );
        $insertPendingAction = false;
        $object = null;

        $delayedIndexing = $ini->variable( 'SearchSettings', 'DelayedIndexing' );
        if ( $delayedIndexing !== 'enabled' )
        {
            // The object may be gone by now (removed after the request that registered it).
            $object = eZContentObject::fetch( $objectID );
            if ( !$object instanceof eZContentObject )
            {
                eZDebug::writeWarning( "Object ID $objectID does not exist; it is not indexed", __METHOD__ );
                return;
            }
        }

        switch ( $delayedIndexing )
        {
            case 'enabled':
                $insertPendingAction = true;
                break;
            case 'classbased':
                $classList = $ini->variable( 'SearchSettings', 'DelayedIndexingClassList' );
                if ( is_array( $classList ) && in_array( $object->attribute( 'class_identifier' ), $classList ) )
                {
                    $insertPendingAction = true;
                }
        }

        if ( $insertPendingAction )
        {
            $action = $isMoved ? 'index_moved_node' : 'index_object';
            // the time the entry was queued: the cronjob takes the oldest first, and the row tells when it came
            $created = time();

            $pendingDB = eZDB::instance();
            if ( $pendingDB->databaseName() === 'mongo' )
            {
                $pendingDB->insert( 'ezpending_actions', [ 'action' => $action, 'created' => $created, 'param' => (string)$objectID ] );
            }
            else
            {
                $pendingDB->query( "INSERT INTO ezpending_actions( action, created, param ) VALUES ( '$action', $created, '$objectID' )" );
            }
            return;
        }

        if ( $object === null )
            $object = eZContentObject::fetch( $objectID );

        // The engine is switched off on purpose during the bulk import. That
        // is not a failure, and reporting it as one buried the real errors
        // under one line per object.
        if ( eZSearch::isDisabled() )
            return;

        // Register the object in the search engine.
        $needCommit = eZSearch::needCommit();
        if ( eZSearch::needRemoveWithUpdate() )
        {
            eZDebug::accumulatorStart( 'remove_object', 'search_total', 'remove object' );
            eZSearch::removeObjectById( $objectID );
            eZDebug::accumulatorStop( 'remove_object' );
        }

        eZDebug::accumulatorStart( 'add_object', 'search_total', 'add object' );
        if ( !eZSearch::addObject( $object, $needCommit ) )
        {
            // Saying only that it failed leaves nothing to act on: the engine
            // returns false both when it could not be loaded at all and when
            // it loaded and refused the object. Name which it was.
            $engine = eZSearch::getEngine();
            $why = is_object( $engine )
                ? get_class( $engine ) . ' refused the object'
                : 'no engine could be loaded for SearchSettings.SearchEngine='
                  . $ini->variable( 'SearchSettings', 'SearchEngine' );
            eZDebug::writeError( "Failed adding object ID {$object->attribute( 'id' )} in the search engine: $why",
                                 __METHOD__ );
        }
        eZDebug::accumulatorStop( 'add_object' );
    }

    /**
     * Whether notification.ini [NotificationSettings] PublishWithoutNotification is enabled (disabled by default).
     *
     * @return bool
     */
    static public function publishWithoutNotificationEnabled()
    {
        $ini = eZINI::instance( 'notification.ini' );
        return $ini->hasVariable( 'NotificationSettings', 'PublishWithoutNotification' )
               && $ini->variable( 'NotificationSettings', 'PublishWithoutNotification' ) === 'enabled';
    }

    /**
     * Whether $user (the current user by default) may publish without notification: the setting is enabled and the
     * user has the policy function content/publish_without_notification. The templates show the button on the same
     * two conditions (ezini() and fetch( 'user', 'has_access_to' ), which counts a limited policy as access too).
     *
     * @param eZUser|null $user
     * @return bool
     */
    static public function canPublishWithoutNotification( $user = null )
    {
        if ( !self::publishWithoutNotificationEnabled() )
        {
            return false;
        }
        if ( !$user instanceof eZUser )
        {
            $user = eZUser::currentUser();
        }
        if ( !$user instanceof eZUser )
        {
            return false;
        }
        $access = $user->hasAccessTo( 'content', 'publish_without_notification' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * Whether the publication asked for is to go without notification: the button $buttonName ("Publish without
     * notification" of content/edit or content/versionview) was posted, notification.ini [NotificationSettings]
     * PublishWithoutNotification is enabled and the user may (canPublishWithoutNotification()). Otherwise the button
     * counts as the ordinary publish: the version is published with notification. Nothing is kept between calls,
     * so a persistent worker answers each request on its own.
     *
     * @param string $buttonName PublishNotNotifyButton or PreviewPublishNotNotifyButton
     * @param eZUser|null $user the current user by default
     * @return bool
     */
    static public function publishWithoutNotification( $buttonName, $user = null )
    {
        if ( !self::publishWithoutNotificationEnabled() || !eZHTTPTool::instance()->hasPostVariable( $buttonName ) )
        {
            return false;
        }
        if ( !self::canPublishWithoutNotification( $user ) )
        {
            eZDebug::writeWarning( "$buttonName was posted by a user without content/publish_without_notification: publishing with notification", __METHOD__ );
            return false;
        }
        return true;
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.

     Creates the notification event (type ezpublish) of a published version, which the subtree handler turns into
     mails and digest items for the subscribers of its locations. $notify is the publish operation's parameter
     notify (false for "Publish without notification"); with notification.ini [NotificationSettings]
     NotificationFilterByClassIdentifier=enabled, a publication of a class missing from IncludeClasses[] counts as
     without notification too (notificationIncludesClass()). The filter content/notification/create gets the result
     and has the last word. Only the ezpublish event is concerned: collaboration notifications (an approval) are made
     elsewhere.
     */
    static public function createNotificationEvent( $objectID, $versionNum, $notify = true )
    {
        // An extension may leave out a publication nobody is to be told about (a class, a publish without
        // notification): the filter content/notification/create gets whether the publish operation asked for the
        // notification (its parameter notify, false for "Publish without notification") and the ids; only true
        // creates the event. false, 0 and "0" (a caller's or a stored memento's spelling of no) mean no.
        $notify = self::notifyRequested( $notify );
        // The class is looked up only when the class filter is on and lists classes
        $classOf = function () use ( $objectID )
        {
            $object = eZContentObject::fetch( (int)$objectID );
            return $object instanceof eZContentObject ? (string)$object->attribute( 'class_identifier' ) : null;
        };
        $classLeftOut = $notify && !self::notificationIncludesClass( $classOf );
        if ( $classLeftOut )
        {
            $notify = false;
        }
        $create = ezpEvent::getInstance()->filter( 'content/notification/create', $notify, (int)$objectID, (int)$versionNum );
        if ( $create !== true )
        {
            eZDebug::writeDebug( "No notification event for object $objectID version $versionNum: " .
                                 ( $notify === false ? ( $classLeftOut ? 'its class is not in notification.ini [NotificationSettings] IncludeClasses'
                                                                       : 'published without notification' )
                                                     : 'a listener of content/notification/create left it out' ), __METHOD__ );
            return;
        }
        $event = eZNotificationEvent::create( 'ezpublish', array( 'object' => $objectID,
                                                                   'version' => $versionNum ) );
        $event->store();
    }

    /**
     * Whether a publication of the class $classIdentifier makes a notification event: always, unless
     * notification.ini [NotificationSettings] NotificationFilterByClassIdentifier is enabled; then only for the class
     * identifiers (or class IDs) in IncludeClasses[] (none when the list is empty). $classIdentifier may be a closure
     * that gives the identifier, called only when the list has to be read; a publication whose class is not known
     * (null) is let through, as before the filter.
     *
     * @param string|Closure|null $classIdentifier
     * @return bool
     */
    static public function notificationIncludesClass( $classIdentifier )
    {
        $ini = eZINI::instance( 'notification.ini' );
        if ( !$ini->hasVariable( 'NotificationSettings', 'NotificationFilterByClassIdentifier' ) ||
             !in_array( strtolower( trim( (string)$ini->variable( 'NotificationSettings', 'NotificationFilterByClassIdentifier' ) ) ),
                        array( 'enabled', 'true' ), true ) )
        {
            return true;
        }
        $included = $ini->hasVariable( 'NotificationSettings', 'IncludeClasses' ) ? $ini->variable( 'NotificationSettings', 'IncludeClasses' ) : array();
        $included = array_values( array_filter( array_map( 'trim', is_array( $included ) ? $included : array() ), 'strlen' ) );
        if ( !$included )
        {
            return false;
        }
        // only a closure or an invokable object: a class identifier such as "file" names a PHP function too
        if ( is_object( $classIdentifier ) && is_callable( $classIdentifier ) )
        {
            $classIdentifier = $classIdentifier();
        }
        if ( $classIdentifier === null )
        {
            return true;
        }
        $classIdentifier = (string)$classIdentifier;
        if ( in_array( $classIdentifier, $included, true ) )
        {
            return true;
        }
        // A class ID in the list (IncludeClasses[]=16) names its class, as the ID and the identifier do elsewhere in
        // the settings; without this it would match nothing and quietly stop every notification
        foreach ( $included as $entry )
        {
            if ( ctype_digit( $entry ) && eZContentClass::classIdentifierByID( (int)$entry ) === $classIdentifier )
            {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the publish operation's parameter notify asks for the notification: false, 0 and "0" (a caller's or a
     * stored memento's spelling of no) mean no; anything else, null and a missing parameter included, means yes.
     *
     * @param mixed $notify
     * @return bool
     */
    static public function notifyRequested( $notify )
    {
        return !( $notify === false || $notify === 0 || $notify === '0' );
    }

    /*!
     Copies missing translations from published version to the draft.
     */
    static public function copyTranslations( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object instanceof eZContentObject )
        {
            return array( 'status' => eZModuleOperationInfo::STATUS_CANCELLED );
        }
        $publishedVersionNum = $object->attribute( 'current_version' );
        if ( !$publishedVersionNum )
        {
            return;
        }
        $publishedVersion = $object->version( $publishedVersionNum );
        $publishedVersionTranslations = $publishedVersion->translations();
        $publishedLanguageCodes = $object->languageSet()->codes();

        $version = $object->version( $versionNum );
        $versionTranslationList = $version->languageSet()->codes();

        // An object with languages without a bit can have hundreds of translations: one transaction for all of their
        // fields instead of one for each field
        $db = $object->languageSet()->extraIDs() ? eZDB::instance() : null;
        if ( $db )
            $db->begin();
        try
        {
            foreach ( $publishedVersionTranslations as $translation )
            {
                $translationLanguageCode = $translation->attribute( 'language_code' );
                if ( in_array( $translationLanguageCode, $versionTranslationList )
                    || !in_array( $translationLanguageCode, $publishedLanguageCodes ) )
                {
                    continue;
                }

                foreach ( $translation->objectAttributes() as $attribute )
                {
                    $clonedAttribute = $attribute->cloneContentObjectAttribute( $versionNum, $publishedVersionNum, $objectID );
                    $clonedAttribute->sync();
                }
            }

            $version->updateLanguageMask();
        }
        catch ( Throwable $e )
        {
            if ( $db && $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        if ( $db )
            $db->commit();
    }

    /*!
     Updates non-translatable attributes.
     */
    static public function updateNontranslatableAttributes( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        $version = $object->version( $versionNum );

        $nonTranslatableAttributes = $version->nonTranslatableAttributesToUpdate();
        if ( $nonTranslatableAttributes )
        {
            $attributes = $version->contentObjectAttributes( $version->initialLanguageCode() );
            $attributeByClassAttrID = array();
            foreach ( $attributes as $attribute )
            {
                $attributeByClassAttrID[$attribute->attribute( 'contentclassattribute_id' )] = $attribute;
            }

            foreach ( $nonTranslatableAttributes as $attributeToUpdate )
            {
                $originalAttribute =& $attributeByClassAttrID[$attributeToUpdate->attribute( 'contentclassattribute_id' )];
                if ( $originalAttribute )
                {
                    unset( $tmp );
                    $tmp = $attributeToUpdate;
                    $tmp->initialize( $attributeToUpdate->attribute( 'version' ), $originalAttribute );
                    $tmp->setAttribute( 'id', $attributeToUpdate->attribute( 'id' ) );
                    $tmp->setAttribute( 'language_code', $attributeToUpdate->attribute( 'language_code' ) );
                    $tmp->setAttribute( 'language_id', $attributeToUpdate->attribute( 'language_id' ) );
                    $tmp->setAttribute( 'attribute_original_id', $originalAttribute->attribute( 'id' ) );
                    $tmp->store();
                    $tmp->postInitialize( $attributeToUpdate->attribute( 'version' ), $originalAttribute );
                }
            }
        }
    }

    static public function removeTemporaryDrafts( $objectID, $versionNum )
    {
        $object = eZContentObject::fetch( $objectID );
        $object->cleanupInternalDrafts( eZUser::currentUserID() );
    }

    /**
     * Moves a node
     *
     * @param int $nodeID
     * @param int $objectID
     * @param int $newParentNodeID
     *
     * @return array An array with operation status, always true
     */
    static public function moveNode( $nodeID, $objectID, $newParentNodeID )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
       if( !eZContentObjectTreeNodeOperations::move( $nodeID, $newParentNodeID ) )
       {
           eZDebug::writeError( "Failed to move node $nodeID as child of parent node $newParentNodeID",
                                __METHOD__ );

           return array( 'status' => false );
       }

       eZContentObject::fixReverseRelations( $objectID, 'move' );

        if ( !eZSearch::getEngine() instanceof eZSearchEngine )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );
        }

       return array( 'status' => true );
    }

    /**
     * Copys a node
     *
     * @param int $nodeID
     * @param int $objectID
     * @param int $newParentNodeID
     *
     * @return array An array with operation notifications like result status true or false
     */
    static public function copyNode( $nodeID, $objectID, $newParentNodeID )
    {
       $result = eZContentObjectTreeNodeOperations::copy( $nodeID, $newParentNodeID );

       if( !$result )
       {
           eZDebug::writeError( "Failed to copy node $nodeID as child of parent node $newParentNodeID",
                                __METHOD__ );

           return $result;
       }

       eZContentObject::fixReverseRelations( $objectID, 'copy' );

        if ( !eZSearch::getEngine() instanceof eZSearchEngine )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );
        }

        // Audit: eZContentObjectTreeNodeOperations::copySubtree() records content.node.copy

       return $result;
    }

    /**
     * Adds a new nodeAssignment
     *
     * @param int $nodeID
     * @param int $objectId
     * @param array $selectedNodeIDArray
     *
     * @return array An array with operation status, always true
     */
    static public function addAssignment( $nodeID, $objectID, $selectedNodeIDArray )
    {
        $userClassIDArray = eZUser::contentClassIDs();

        $object = eZContentObject::fetch( $objectID );
        $class = $object->contentClass();

        $nodeAssignmentList = eZNodeAssignment::fetchForObject( $objectID, $object->attribute( 'current_version' ), 0, false );
        $assignedNodes = $object->assignedNodes();

        $parentNodeIDArray = array();

        foreach ( $assignedNodes as $assignedNode )
        {
            $append = false;
            foreach ( $nodeAssignmentList as $nodeAssignment )
            {
                if ( $nodeAssignment['parent_node'] == $assignedNode->attribute( 'parent_node_id' ) )
                {
                    $append = true;
                    break;
                }
            }
            if ( $append )
            {
                $parentNodeIDArray[] = $assignedNode->attribute( 'parent_node_id' );
            }
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {
                $locationAdded = false;
                $auditInserted = array();
                $node = eZContentObjectTreeNode::fetch( $nodeID );
                foreach ( $selectedNodeIDArray as $selectedNodeID )
                {
                    if ( !in_array( $selectedNodeID, $parentNodeIDArray ) )
                    {
                        $parentNode = eZContentObjectTreeNode::fetch( $selectedNodeID );
                        $parentNodeObject = $parentNode->attribute( 'object' );

                        $canCreate = ( ( $parentNode->checkAccess( 'create', $class->attribute( 'id' ), $parentNodeObject->attribute( 'contentclass_id' ) ) == 1 ) ||
                                        ( $parentNode->canAddLocation() && $node->canRead() ) );
                        // A location of a user account (or group) in a group whose new accounts need approval: only for
                        // someone who would not wait for that approval (doc/eng-us/bc/6.0/user-account-approval.md)
                        if ( $canCreate && class_exists( 'expUserApproval' ) && !expUserApproval::placementAllowed( $object, $parentNode ) )
                            $canCreate = false;
                        // Listeners of the filter content/relocate may refuse the placement (a page in preparation keeps its content until its release)
                        if ( $canCreate && !ezpEvent::getInstance()->filter( 'content/relocate', true, $node, $parentNode ) )
                            $canCreate = false;

                        if ( $canCreate )
                        {
                            $insertedNode = $object->addLocation( $selectedNodeID, true );

                            // Now set is as published and fix main_node_id
                            $insertedNode->setAttribute( 'contentobject_is_published', 1 );
                            $insertedNode->setAttribute( 'main_node_id', $node->attribute( 'main_node_id' ) );
                            $insertedNode->setAttribute( 'contentobject_version', $node->attribute( 'contentobject_version' ) );
                            // Make sure the url alias is set updated.
                            $insertedNode->updateSubTreePath();
                            $insertedNode->sync();

                            $locationAdded = true;
                            $auditInserted[] = (int)$insertedNode->attribute( 'node_id' );
                        }
                    }
                }
                if ( $locationAdded )
                {

                    //call appropriate method from search engine
                    eZSearch::addNodeAssignment( $nodeID, $objectID, $selectedNodeIDArray );

                    // clear user policy cache if this was a user object
                    if ( in_array( $object->attribute( 'contentclass_id' ), $userClassIDArray ) )
                    {
                        eZUser::groupsChanged( $object->attribute( 'id' ) );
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
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );

        if ( !eZSearch::getEngine() instanceof eZSearchEngine )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, content.node.add; 4.x name location-assign): one record per added location,
        // about the object, with the new node as the target (its id, parent and path)
        if ( $auditInserted && class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.node.add' ) )
            self::auditLocationsAdded( $objectID, $assignedNodes, $auditInserted );

        return array( 'status' => true );
    }

    /**
     * Records content.node.add (4.x: location-assign) once per new location of an object: the object, the new node
     * as the target (id, parent, path), the object's locations before and after, and its main node.
     *
     * @param int $objectID
     * @param eZContentObjectTreeNode[] $nodesBefore the object's locations before the new ones were added
     * @param int[] $newNodeIDs the new nodes
     * @return string[] the event ids
     */
    static public function auditLocationsAdded( $objectID, array $nodesBefore, array $newNodeIDs )
    {
        $ids = array();
        if ( !class_exists( 'expAuditHook' ) || !expAuditHook::on( 'content.node.add' ) )
            return $ids;
        $before = array();
        foreach ( $nodesBefore as $n )
            $before[] = (int)( is_object( $n ) ? $n->attribute( 'node_id' ) : $n );
        foreach ( $newNodeIDs as $newNodeID )
        {
            $id = expAuditHook::emit( 'content.node.add', function () use ( $objectID, $before, $newNodeID ) {
                $object = eZContentObject::fetch( (int)$objectID );
                $after = array();
                foreach ( $object ? (array)$object->assignedNodes( false ) : array() as $n )
                    $after[] = (int)( is_array( $n ) ? $n['node_id'] : $n->attribute( 'node_id' ) );
                $target = expAuditHook::node( (int)$newNodeID );
                return array( 'object' => $object ? expAuditHook::object( $object ) : array( 'type' => 'object', 'id' => (int)$objectID ),
                              'target' => $target,
                              'before' => array( 'locations' => $before ),
                              'after' => array( 'locations' => $after, 'node' => (int)$newNodeID,
                                                'parent' => isset( $target['parent'] ) ? (int)$target['parent'] : null,
                                                'main_node' => $object ? (int)$object->attribute( 'main_node_id' ) : null ) );
            } );
            if ( $id !== null )
                $ids[] = $id;
        }
        return $ids;
    }

    /**
     * Records content.node.main (4.x: main-node-update): the object's main location changed from $oldMainNodeID to
     * $newMainNodeID, with the new main node's parent. $cause says why when it was not the editor's choice
     * ("location-remove": the main location was removed and the next one took its place).
     *
     * @param int $objectID
     * @param int $oldMainNodeID
     * @param int $newMainNodeID
     * @param int|null $newParentNodeID
     * @param string|null $cause
     * @return string|null the event id
     */
    static public function auditMainLocationChanged( $objectID, $oldMainNodeID, $newMainNodeID, $newParentNodeID = null, $cause = null )
    {
        if ( !class_exists( 'expAuditHook' ) || (int)$oldMainNodeID === (int)$newMainNodeID )
            return null;
        return expAuditHook::emit( 'content.node.main', function () use ( $objectID, $oldMainNodeID, $newMainNodeID, $newParentNodeID, $cause ) {
            $target = expAuditHook::node( (int)$newMainNodeID );
            $parent = $newParentNodeID !== null ? (int)$newParentNodeID : ( isset( $target['parent'] ) ? (int)$target['parent'] : null );
            $after = array( 'main_node' => (int)$newMainNodeID, 'parent' => $parent );
            if ( $cause !== null )
                $after['cause'] = (string)$cause;
            return array( 'object' => expAuditHook::object( (int)$objectID ), 'target' => $target,
                          'before' => array( 'main_node' => (int)$oldMainNodeID ), 'after' => $after );
        } );
    }

    /**
     * @param array $rows The locked location rows of one object, in path order
     * @return int The location the rows name as main, 0 when it is not among the rows
     */
    private static function namedMainLocation( array $rows )
    {
        $first = reset( $rows );
        $named = $first ? (int)$first['main_node_id'] : 0;
        return isset( $rows[$named] ) ? $named : 0;
    }

    /**
     * Removes nodes
     *
     * This function does not check about permissions, this is the responsibility of the caller!
     *
     * Ids are cast to integers and de-duplicated. An id without a node, a node that still has nodes below it and a
     * node that another request removed in the meantime are skipped. The location rows of all listed objects are
     * read with a lock, and what is removed is decided from those rows: when the list names every location of an
     * object, its main location (or the first one in path order when the main location is not among the rows) is
     * kept, so that no object is left published without a location. Remove the object to move it to the trash.
     *
     * @param array $removeNodeIdList Array of Node ID to remove
     *
     * @return array An array with the operation status (always true), the ids of the nodes that were removed
     *               ('removed') and the ids that were skipped ('skipped')
     */
    static public function removeNodes( array $removeNodeIdList )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $mainNodeChanged      = array();
        $nodeAssignmentIdList = array();
        $objectIdList         = array();
        $auditRemoved         = array();
        $auditOldMain         = array();
        $auditMainChanged     = array();
        $removed              = array();
        $skipped              = array();

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {
                // Integers, first occurrence kept
                $requested = array();
                foreach ( $removeNodeIdList as $nodeId )
                {
                    $nodeId = (int)$nodeId;
                    if ( !isset( $requested[$nodeId] ) )
                        $requested[$nodeId] = true;
                }

                // Nodes that exist
                $fetched = array();
                foreach ( array_keys( $requested ) as $nodeId )
                {
                    $node = eZContentObjectTreeNode::fetch( $nodeId );
                    if ( !$node instanceof eZContentObjectTreeNode )
                    {
                        $skipped[] = $nodeId;
                        continue;
                    }
                    $fetched[$nodeId] = $node;
                }

                // The location rows of all listed objects, locked in ascending object id order and before any row
                // below a node, as eZContentObject::removeThis() does: the decisions below are made from these rows
                $objectIds = array();
                foreach ( $fetched as $node )
                    $objectIds[(int)$node->attribute( 'contentobject_id' )] = true;
                $objectIds = array_keys( $objectIds );
                sort( $objectIds );
                $lockedRows = array();
                foreach ( eZContentObjectTreeNode::lockObjectLocations( $objectIds ) as $row )
                    $lockedRows[(int)$row['contentobject_id']][(int)$row['node_id']] = $row;

                // Nodes with nothing below them
                $nodes = array();
                foreach ( $fetched as $nodeId => $node )
                {
                    if ( eZContentObjectTreeNode::lockRowsBelow( $node ) )
                    {
                        eZDebug::writeError( "Node $nodeId still has nodes below it and is not removed", __METHOD__ );
                        $skipped[] = $nodeId;
                        continue;
                    }
                    $nodes[$nodeId] = $node;
                }

                // Per object: the listed locations that are still there
                $listed = array();
                foreach ( $nodes as $nodeId => $node )
                {
                    $objectId = (int)$node->attribute( 'contentobject_id' );
                    if ( isset( $lockedRows[$objectId][$nodeId] ) )
                        $listed[$objectId][$nodeId] = $node;
                    else
                        $skipped[] = $nodeId;
                }

                foreach ( $listed as $objectId => $objectNodes )
                {
                    $rows = $lockedRows[$objectId];
                    // The main location is the one the rows name; without one, the first row in path order
                    $mainId = self::namedMainLocation( $rows ) ?: (int)key( $rows );
                    if ( count( array_diff_key( $rows, $objectNodes ) ) === 0 )
                    {
                        eZDebug::writeError( "The last location of object $objectId is not removed; remove the object to move it to the trash", __METHOD__ );
                        unset( $objectNodes[$mainId] );
                        $skipped[] = $mainId;
                        $listed[$objectId] = $objectNodes;
                    }
                }

                foreach ( $listed as $objectId => $objectNodes )
                {
                    if ( !$objectNodes )
                        continue;
                    $object = eZContentObject::fetch( $objectId );
                    $oldMainId = self::namedMainLocation( $lockedRows[$objectId] );
                    foreach ( $objectNodes as $nodeId => $node )
                    {
                        foreach ( eZNodeAssignment::fetchForObject( $objectId, $object->attribute( 'current_version' ), 0, false ) as $nodeAssignment )
                        {
                            if ( $nodeAssignment['parent_node'] == $node->attribute( 'parent_node_id' ) )
                            {
                                $nodeAssignmentIdList[$nodeAssignment['id']] = 1;
                            }
                        }

                        if ( $nodeId == $oldMainId )
                        {
                            $mainNodeChanged[$objectId] = 1;
                            $auditOldMain[$objectId] = (int)$nodeId;
                        }
                        // Audit (doc/eng-us/bc/6.0/audit.md, content.node.remove): described before it goes, recorded after the commit
                        // (4.x name location-remove; "main" says whether the removed location was the object's main one)
                        if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.node.remove' ) )
                        {
                            $auditData = eZContentObjectTreeNode::auditRemovalData( $node, $object, 'content.node.remove', array() );
                            $auditData['before']['main'] = ( $nodeId == $oldMainId );
                            $auditRemoved[] = $auditData;
                        }
                        $node->removeThis();
                        $removed[] = $nodeId;
                    }
                    $objectIdList[$objectId] = $object;

                    // A main location that is not among the rows is repaired as well
                    if ( !isset( $mainNodeChanged[$objectId] ) && !isset( $lockedRows[$objectId][$oldMainId] ) )
                    {
                        $mainNodeChanged[$objectId] = 1;
                        $auditOldMain[$objectId] = $oldMainId;
                    }
                }

                eZNodeAssignment::purgeByID( array_keys( $nodeAssignmentIdList ) );

                foreach ( array_keys( $mainNodeChanged ) as $objectId )
                {
                    // Registering the first remaining location that will be promoted as 'main'
                    foreach ( $lockedRows[$objectId] as $nodeId => $row )
                    {
                        if ( in_array( $nodeId, $removed, true ) )
                            continue;
                        eZContentObjectTreeNode::updateMainNodeID( $nodeId, $objectId, false, (int)$row['parent_node_id'] );
                        // Audit (content.node.main, 4.x main-node-update): recorded after the commit
                        $auditMainChanged[$objectId] = array( $auditOldMain[$objectId], $nodeId, (int)$row['parent_node_id'] );
                        break;
                    }
                }

                // Give other search engines that the default one a chance to reindex
                // when removing locations.
                if ( !eZSearch::getEngine() instanceof eZSearchEngine )
                {
                    foreach ( array_keys( $objectIdList ) as $objectId )
                        eZContentOperationCollection::registerSearchObject( $objectId );
                }

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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

        //call appropriate method from search engine
        if ( $removed )
            eZSearch::removeNodes( $removed );

        $userClassIdList = eZUser::contentClassIDs();
        foreach ( $objectIdList as $objectId => $object )
        {
            eZContentCacheManager::clearObjectViewCacheIfNeeded( $objectId );

            // clear user policy cache if this was a user object
            if ( in_array( $object->attribute( 'contentclass_id' ), $userClassIdList ) )
            {
                eZUser::groupsChanged( $object->attribute( 'id' ) );
            }

            // Give other search engines that the default one a chance to reindex
            // when removing locations.
            if ( !eZSearch::getEngine() instanceof eZSearchEngine )
            {
                eZContentOperationCollection::registerSearchObject( $objectId );
            }
        }

        // Triggering content/cache filter for Http cache purge
        if ( $removed )
            ezpEvent::getInstance()->filter( 'content/cache', $removed, array_keys( $objectIdList ) );
        // we don't clear template block cache here since it's cleared in eZContentObjectTreeNode::removeNode()

        foreach ( $auditRemoved as $auditData )
            expAuditHook::emit( 'content.node.remove', $auditData );

        // content/remove ( object ids, node ids ) for listeners, and the live mirror of the data tables; an object that
        // keeps another location is still there
        $removedObjectIDs = array_map( 'intval', array_keys( $objectIdList ) );
        if ( $removed )
            ezpEvent::getInstance()->notify( 'content/remove', array( $removedObjectIDs, $removed ) );
        if ( $removed && class_exists( 'expDataSyncListener' ) )
            expDataSyncListener::removed( $removedObjectIDs, $removed );
        foreach ( $auditMainChanged as $objectId => $change )
            self::auditMainLocationChanged( $objectId, $change[0], $change[1], $change[2], 'location-remove' );

        return array( 'status' => true, 'removed' => $removed, 'skipped' => $skipped );
    }

    /**
     * Deletes a content object, or a list of content objects
     *
     * @param array $deleteIDArray
     * @param bool $moveToTrash
     *
     * @return array An array with operation status, always true
     */
    static public function deleteObject( $deleteIDArray, $moveToTrash = false )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $ini = eZINI::instance();
        $aNodes = eZContentObjectTreeNode::fetch( $deleteIDArray );
        if( !is_array( $aNodes ) )
        {
            $aNodes = array( $aNodes );
        }

        $delayedIndexingValue = $ini->variable( 'SearchSettings', 'DelayedIndexing' );
        if ( $delayedIndexingValue === 'enabled' || $delayedIndexingValue === 'classbased' )
        {
            $pendingActionsToDelete = array();
            $classList = $ini->variable( 'SearchSettings', 'DelayedIndexingClassList' ); // Will be used below if DelayedIndexing is classbased
            $assignedNodesByObject = array();
            $nodesToDeleteByObject = array();

            foreach ( $aNodes as $node )
            {
                $object = $node->object();
                $objectID = $object->attribute( 'id' );
                $assignedNodes = $object->attribute( 'assigned_nodes' );
                // Only delete pending action if this is the last object's node that is requested for deletion
                // But $deleteIDArray can also contain all the object's node (mainly if this method is called programmatically)
                // So if this is not the last node, then store its id in a temp array
                // This temp array will then be compared to the whole object's assigned nodes array
                if ( count( $assignedNodes ) > 1 )
                {
                    // $assignedNodesByObject will be used as a referent to check if we want to delete all lasting nodes
                    if ( !isset( $assignedNodesByObject[$objectID] ) )
                    {
                        $assignedNodesByObject[$objectID] = array();

                        foreach ( $assignedNodes as $assignedNode )
                        {
                            $assignedNodesByObject[$objectID][] = $assignedNode->attribute( 'node_id' );
                        }
                    }

                    // Store the node assignment we want to delete
                    // Then compare the array to the referent node assignment array
                    $nodesToDeleteByObject[$objectID][] = $node->attribute( 'node_id' );
                    $diff = array_diff( $assignedNodesByObject[$objectID], $nodesToDeleteByObject[$objectID] );
                    if ( !empty( $diff ) ) // We still have more node assignments for object, pending action is not to be deleted considering this iteration
                    {
                        continue;
                    }
                }

                if ( $delayedIndexingValue !== 'classbased' ||
                     ( is_array( $classList ) && in_array( $object->attribute( 'class_identifier' ), $classList ) ) )
                {
                    $pendingActionsToDelete[] = $objectID;
                }
            }

            self::removePendingIndexActions( $pendingActionsToDelete );
        }

        // Add assigned nodes to the clear cache list
        // This allows to clear assigned nodes separately (e.g. in reverse proxies)
        // as once content is removed, there is no more assigned nodes, and http cache clear is not possible any more.
        // See https://jira.ez.no/browse/EZP-22447
        foreach ( $aNodes as $node )
        {
            if ( is_object( $node ) )
                eZContentCacheManager::addAdditionalNodeIDPerObject( $node->attribute( 'contentobject_id' ), $node->attribute( 'node_id' ) );
        }
        eZContentObjectTreeNode::removeSubtrees( $deleteIDArray, $moveToTrash );
        return array( 'status' => true );
    }

    /**
     * Changes an contentobject's status
     *
     * Raises the event content/hide with ( int node id, bool hidden ) when the node exists.
     *
     * @param int $nodeID
     *
     * @return array An array with operation status, always true
     */
    static public function changeHideStatus( $nodeID )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $action = 'hide';

        $curNode = eZContentObjectTreeNode::fetch( $nodeID );
        if ( is_object( $curNode ) )
        {
            if ( $curNode->attribute( 'is_hidden' ) )
            {
                eZContentObjectTreeNode::unhideSubTree( $curNode );
                $action = 'show';
            }
            else
            {
                eZContentObjectTreeNode::hideSubTree( $curNode );
            }

            // Notify cache system about visibility change
            ezpEvent::getInstance()->notify('content/cache', [
                [(int)$nodeID],
                [(int)$curNode->attribute('contentobject_id')]
            ]);
        }

        //call appropriate method from search engine
        eZSearch::updateNodeVisibility( $nodeID, $action );

        // Listeners learn the node's new state (true: hidden), after the subtree and the search index changed
        if ( is_object( $curNode ) )
            ezpEvent::getInstance()->notify( 'content/hide', array( (int)$nodeID, $action === 'hide' ) );

        return array( 'status' => true );
    }

    /**
     * Swap a node with another one
     *
     * @param int $nodeID
     * @param int $selectedNodeID
     * @param array $nodeIdList
     *
     * @return array An array with operation status, always true
     */
    static public function swapNode( $nodeID, $selectedNodeID, $nodeIdList = array() )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $userClassIDArray = eZUser::contentClassIDs();

        $node             = eZContentObjectTreeNode::fetch( $nodeID );
        $selectedNode     = eZContentObjectTreeNode::fetch( $selectedNodeID );
        $object           = $node->object();
        $nodeParentNodeID = $node->attribute( 'parent_node_id' );
        $nodeParent       = $node->attribute( 'parent' );

        $objectID      = $object->attribute( 'id' );
        $objectVersion = $object->attribute( 'current_version' );

        $selectedObject           = $selectedNode->object();
        $selectedObjectID         = $selectedObject->attribute( 'id' );
        $selectedObjectVersion    = $selectedObject->attribute( 'current_version' );
        $selectedNodeParentNodeID = $selectedNode->attribute( 'parent_node_id' );
        $selectedNodeParent       = $selectedNode->attribute( 'parent' );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                $node->setAttribute( 'contentobject_id', $selectedObjectID );
                $node->setAttribute( 'contentobject_version', $selectedObjectVersion );

                $selectedNode->setAttribute( 'contentobject_id', $objectID );
                $selectedNode->setAttribute( 'contentobject_version', $objectVersion );

                // fix main node id
                if ( $node->isMain() && !$selectedNode->isMain() )
                {
                    $node->setAttribute( 'main_node_id', $selectedNode->attribute( 'main_node_id' ) );
                    $selectedNode->setAttribute( 'main_node_id', $selectedNode->attribute( 'node_id' ) );
                }
                else if ( $selectedNode->isMain() && !$node->isMain() )
                {
                    $selectedNode->setAttribute( 'main_node_id', $node->attribute( 'main_node_id' ) );
                    $node->setAttribute( 'main_node_id', $node->attribute( 'node_id' ) );
                }

                $node->store();
                $selectedNode->store();

                // clear user policy cache if this was a user object
                if ( in_array( $object->attribute( 'contentclass_id' ), $userClassIDArray ) )
                {
                    eZUser::groupsChanged( $object->attribute( 'id' ) );
                }

                if ( in_array( $selectedObject->attribute( 'contentclass_id' ), $userClassIDArray ) )
                {
                    eZUser::groupsChanged( $selectedObject->attribute( 'id' ) );
                }

                // modify path string
                $changedOriginalNode = eZContentObjectTreeNode::fetch( $nodeID );
                $changedOriginalNode->updateSubTreePath();
                $changedTargetNode = eZContentObjectTreeNode::fetch( $selectedNodeID );
                $changedTargetNode->updateSubTreePath();

                // modify section
                if ( $changedOriginalNode->isMain() )
                {
                    $changedOriginalObject = $changedOriginalNode->object();
                    $parentObject = $nodeParent->object();
                    if ( $changedOriginalObject->attribute( 'section_id' ) != $parentObject->attribute( 'section_id' ) )
                    {

                        self::assignSectionUnaudited( $changedOriginalNode->attribute( 'main_node_id' ),
                                                                        $parentObject->attribute( 'section_id' ),
                                                                        $changedOriginalObject->attribute( 'section_id' ) );
                    }
                }
                if ( $changedTargetNode->isMain() )
                {
                    $changedTargetObject = $changedTargetNode->object();
                    $selectedParentObject = $selectedNodeParent->object();
                    if ( $changedTargetObject->attribute( 'section_id' ) != $selectedParentObject->attribute( 'section_id' ) )
                    {

                        self::assignSectionUnaudited( $changedTargetNode->attribute( 'main_node_id' ),
                                                                        $selectedParentObject->attribute( 'section_id' ),
                                                                        $changedTargetObject->attribute( 'section_id' ) );
                    }
                }

                eZContentObject::fixReverseRelations( $objectID, 'swap' );
                eZContentObject::fixReverseRelations( $selectedObjectID, 'swap' );

            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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

        // clear cache for new placement.
        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
        if ( !eZSearch::getEngine() instanceof eZSearchEngine )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );
        }

        eZSearch::swapNode( $nodeID, $selectedNodeID, $nodeIdList = array() );

        // Audit (doc/eng-us/bc/6.0/audit.md, content.node.swap)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'content.node.swap', function () use ( $nodeID, $selectedNodeID, $objectID, $selectedObjectID ) {
                return array( 'object' => expAuditHook::node( $nodeID ), 'target' => expAuditHook::node( $selectedNodeID ),
                              'before' => array( 'object_ids' => array( (int)$objectID, (int)$selectedObjectID ) ),
                              'after' => array( 'object_ids' => array( (int)$selectedObjectID, (int)$objectID ) ) );
            } );

        return array( 'status' => true );
    }

    /**
     * eZContentObjectTreeNode::assignSectionToSubTree() as part of another operation (a swap): the section follows
     * the objects and is not recorded as an assignment of its own.
     */
    static protected function assignSectionUnaudited( $nodeID, $sectionID, $oldSectionID = false )
    {
        if ( !class_exists( 'expAuditHook' ) )
            return eZContentObjectTreeNode::assignSectionToSubTree( $nodeID, $sectionID, $oldSectionID );
        return expAuditHook::muted( 'content.node.section', function () use ( $nodeID, $sectionID, $oldSectionID ) {
            return eZContentObjectTreeNode::assignSectionToSubTree( $nodeID, $sectionID, $oldSectionID );
        } );
    }

    /**
     * Assigns a node to a section
     *
     * @param int $nodeID
     * @param int $selectedSectionID
     * @param bool $updateSearchIndexes
     * @param string $scope eZSection::SCOPE_*: which objects below the node get the section
     * @param int|false $oldSectionID only objects in this section change (SCOPE_INHERITED: also the section it follows)
     * @param bool $checkAccess true: the objects below the node the current user may not assign the section to keep
     *                          theirs (eZSection::applyTo() passes it)
     *
     * @return void
     */
    static public function updateSection( $nodeID, $selectedSectionID, $updateSearchIndexes = true, $scope = eZSection::SCOPE_SUBTREE, $oldSectionID = false, $checkAccess = false )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        eZContentObjectTreeNode::assignSectionToSubTree( $nodeID, $selectedSectionID, $oldSectionID, $updateSearchIndexes, $scope, (bool)$checkAccess );
    }

    /**
     * Changes the status of a translation
     *
     * @param int $objectID
     * @param int $status
     *
     * @return array An array with operation status, always true
     */
    static public function changeTranslationAvailableStatus( $objectID, $status = false )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object->canEdit() )
        {
            return array( 'status' => false );
        }
        if ( $object->isAlwaysAvailable() & $status == false )
        {
            $object->setAlwaysAvailableLanguageID( false );
            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            self::updateLanguageOfWords( $object );
        }
        else if ( !$object->isAlwaysAvailable() & $status == true )
        {
            $object->setAlwaysAvailableLanguageID( $object->attribute( 'initial_language_id' ) );
            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            self::updateLanguageOfWords( $object );
        }
        return array( 'status' => true );
    }

    /**
     * The words of the built-in search engine are stored with the language of their field where the database has the
     * column for it, and the always available language is a part of that value. Registers the object for indexing, at
     * once or delayed as set for a publish, after that language changed. Other engines and databases: nothing.
     *
     * @param eZContentObject $object
     */
    private static function updateLanguageOfWords( eZContentObject $object )
    {
        if ( (int)$object->attribute( 'status' ) === eZContentObject::STATUS_PUBLISHED &&
             eZSearch::getEngine() instanceof eZSearchEngine && eZSearchEngine::storesLanguage( eZDB::instance() ) )
            self::registerSearchObject( $object->attribute( 'id' ) );
    }

    /**
     * Changes the sort order for a node
     *
     * @param int $nodeID
     * @param string $sortingField
     * @param bool $sortingOrder
     *
     * @return array An array with operation status, always true
     */
    static public function changeSortOrder( $nodeID, $sortingField, $sortingOrder = false )
    {
        $curNode = eZContentObjectTreeNode::fetch( $nodeID );
        if ( is_object( $curNode ) )
        {
             // Audit (doc/eng-us/bc/6.0/audit.md, content.node.sort)
             if ( class_exists( 'expAuditHook' ) )
                 expAuditHook::emit( 'content.node.sort', function () use ( $curNode, $sortingField, $sortingOrder ) {
                     if ( $curNode->attribute( 'sort_field' ) == $sortingField && $curNode->attribute( 'sort_order' ) == $sortingOrder )
                         return false;
                     return array( 'object' => expAuditHook::node( $curNode ),
                                   'before' => array( 'field' => (int)$curNode->attribute( 'sort_field' ), 'order' => (int)$curNode->attribute( 'sort_order' ) ),
                                   'after' => array( 'field' => (int)$sortingField, 'order' => (int)$sortingOrder ) );
                 } );
             $db = eZDB::instance();
             $db->begin();
             try
             {
                 try
                 {
                     $curNode->setAttribute( 'sort_field', $sortingField );
                     // false (descending, the default here) is stored as 0: an empty value
                     // in this column was stored as its default, 1 (ascending)
                     $curNode->setAttribute( 'sort_order', $sortingOrder ? eZContentObjectTreeNode::SORT_ORDER_ASC : eZContentObjectTreeNode::SORT_ORDER_DESC );
                     $curNode->store();
                 }
                 catch ( Throwable $e )
                 {
                     // nothing of a transaction that failed half way is committed by a later commit()
                     if ( $db->transactionCounter() > 0 )
                         $db->rollback();
                     throw $e;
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
             $object = $curNode->object();
             eZContentCacheManager::clearContentCacheIfNeeded( $object->attribute( 'id' ) );
        }
        return array( 'status' => true );
    }

    /**
     * Updates the priority of a node
     *
     * @param int $parentNodeID
     * @param array $priorityArray
     * @param array $priorityIDArray
     *
     * @return array An array with operation status, always true
     */
    static public function updatePriority( $parentNodeID, $priorityArray = array(), $priorityIDArray = array() )
    {
        $curNode = eZContentObjectTreeNode::fetch( $parentNodeID );
        if ( $curNode instanceof eZContentObjectTreeNode )
        {
             // Audit (doc/eng-us/bc/6.0/audit.md, content.node.priority): the priorities that change
             $auditBefore = null;
             if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.node.priority' ) )
             {
                 $auditBefore = array();
                 for ( $i = 0, $l = count( $priorityArray ); $i < $l; $i++ )
                 {
                     $n = isset( $priorityIDArray[$i] ) ? eZContentObjectTreeNode::fetch( (int)$priorityIDArray[$i] ) : null;
                     if ( $n instanceof eZContentObjectTreeNode && (int)$n->attribute( 'priority' ) !== (int)$priorityArray[$i] )
                         $auditBefore[(int)$priorityIDArray[$i]] = array( (int)$n->attribute( 'priority' ), (int)$priorityArray[$i] );
                 }
             }
             $objectIDs = array();
             $db = eZDB::instance();
             $db->begin();
             try
             {
                 try
                 {
                     for ( $i = 0, $l = count( $priorityArray ); $i < $l; $i++ )
                     {
                         $priority = (int) $priorityArray[$i];
                         $nodeID = (int) $priorityIDArray[$i];
                         $node = eZContentObjectTreeNode::fetch( $nodeID );
                         if ( !$node instanceof eZContentObjectTreeNode )
                         {
                             continue;
                         }

                         $objectIDs[] = $node->attribute( 'contentobject_id' );
                         $db->query( "UPDATE
                                  ezcontentobject_tree
                              SET
                                  priority={$priority}
                              WHERE
                                  node_id={$nodeID} AND parent_node_id={$parentNodeID}" );
                     }
                     $curNode->updateAndStoreModified();
                 }
                 catch ( Throwable $e )
                 {
                     // nothing of a transaction that failed half way is committed by a later commit()
                     if ( $db->transactionCounter() > 0 )
                         $db->rollback();
                     throw $e;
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
             if ( !eZSearch::getEngine() instanceof eZSearchEngine )
             {
                 eZContentCacheManager::clearContentCacheIfNeeded( $objectIDs );
                 foreach ( $objectIDs as $objectID )
                 {
                     eZContentOperationCollection::registerSearchObject( $objectID );
                 }
             }
             if ( $auditBefore )
             {
                 expAuditHook::emit( 'content.node.priority', function () use ( $curNode, $auditBefore ) {
                     $before = array();
                     $after = array();
                     foreach ( $auditBefore as $id => $p )
                     {
                         $before[(string)$id] = $p[0];
                         $after[(string)$id] = $p[1];
                     }
                     return array( 'object' => expAuditHook::node( $curNode ),
                                   'before' => array( 'priorities' => $before ), 'after' => array( 'priorities' => $after ) );
                 } );
             }
        }
        return array( 'status' => true );
    }

    /**
     * Update a node's main assignment
     *
     * @param int $mainAssignmentID
     * @param int $objectID
     * @param int $mainAssignmentParentID
     *
     * @return array An array with operation status, always true
     */
    static public function updateMainAssignment( $mainAssignmentID, $objectID, $mainAssignmentParentID )
    {
        // Audit (doc/eng-us/bc/6.0/audit.md, content.node.main; 4.x name main-node-update)
        $auditOldMain = null;
        if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.node.main' ) )
        {
            $o = eZContentObject::fetch( $objectID );
            $auditOldMain = $o ? (int)$o->attribute( 'main_node_id' ) : 0;
        }
        eZContentObjectTreeNode::updateMainNodeID( $mainAssignmentID, $objectID, false, $mainAssignmentParentID );
        if ( $auditOldMain !== null )
            self::auditMainLocationChanged( $objectID, $auditOldMain, $mainAssignmentID, $mainAssignmentParentID ? (int)$mainAssignmentParentID : null );
        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
        if ( !eZSearch::getEngine() instanceof eZSearchEngine )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );
        }

        return array( 'status' => true );
    }

    /**
     * Updates an contentobject's initial language
     *
     * @param int $objectID
     * @param int $newInitialLanguageID
     *
     * @return array An array with operation status, always true
     */
    static public function updateInitialLanguage( $objectID, $newInitialLanguageID )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object )
        {
            return array( 'status' => true );
        }
        $language = eZContentLanguage::fetch( $newInitialLanguageID );
        // The main language must be a translation the object has; otherwise its name would be emptied.
        if ( $language and !$language->attribute( 'disabled' )
             and !$language->isExtra() and $object->languageSet()->has( $language ) )
        {
            // Audit (doc/eng-us/bc/6.0/audit.md, content.object.initial_language)
            if ( class_exists( 'expAuditHook' ) && $object->attribute( 'initial_language_id' ) != $newInitialLanguageID )
                expAuditHook::emit( 'content.object.initial_language', function () use ( $object, $language ) {
                    $old = eZContentLanguage::fetch( $object->attribute( 'initial_language_id' ) );
                    return array( 'object' => expAuditHook::object( $object ),
                                  'target' => array( 'type' => 'language', 'id' => (string)$language->attribute( 'locale' ) ),
                                  'before' => array( 'language' => $old ? (string)$old->attribute( 'locale' ) : null ),
                                  'after' => array( 'language' => (string)$language->attribute( 'locale' ) ) );
                } );
            $object->setAttribute( 'initial_language_id', $newInitialLanguageID );
            $objectName = $object->name( false, $language->attribute( 'locale' ) );
            $object->setAttribute( 'name', $objectName );
            $object->store();

            if ( $object->isAlwaysAvailable() )
            {
                $object->setAlwaysAvailableLanguageID( $newInitialLanguageID );
            }

            $nodes = $object->assignedNodes();
            foreach ( $nodes as $node )
            {
                $node->updateSubTreePath();
            }

            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            if ( $object->isAlwaysAvailable() )
                self::updateLanguageOfWords( $object );
        }

        return array( 'status' => true );
    }

    /**
     * Set the always available flag for a content object
     *
     * @param int $objectID
     * @param int $newAlwaysAvailable
     * @return array An array with operation status, always true
     */
    static public function updateAlwaysAvailable( $objectID, $newAlwaysAvailable )
    {
        $object = eZContentObject::fetch( $objectID );
        $change = false;

        if ( $object->isAlwaysAvailable() & $newAlwaysAvailable == false )
        {
            $object->setAlwaysAvailableLanguageID( false );
            $change = true;
        }
        else if ( !$object->isAlwaysAvailable() & $newAlwaysAvailable == true )
        {
            $object->setAlwaysAvailableLanguageID( $object->attribute( 'initial_language_id' ) );
            $change = true;
        }
        if ( $change )
        {
            // Audit (doc/eng-us/bc/6.0/audit.md, content.object.always_available)
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::emit( 'content.object.always_available', function () use ( $object, $newAlwaysAvailable ) {
                    return array( 'object' => expAuditHook::object( $object ),
                                  'before' => array( 'always_available' => !$newAlwaysAvailable ),
                                  'after' => array( 'always_available' => (bool)$newAlwaysAvailable ) );
                } );
            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
            if ( !eZSearch::getEngine() instanceof eZSearchEngine )
            {
                eZContentOperationCollection::registerSearchObject( $objectID );
            }
            else
                self::updateLanguageOfWords( $object );
        }

        return array( 'status' => true );
    }

    /**
     * Removes a translation for a contentobject
     *
     * @param int $objectID
     * @param array
     * @return array An array with operation status, always true
     */
    static public function removeTranslation( $objectID, $languageIDArray )
    {
        $object = eZContentObject::fetch( $objectID );
        if ( !$object )
        {
            return array( 'status' => true );
        }
        $auditLanguagesBefore = class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.object.translation.remove' )
                                ? expAuditHook::languages( $object->attribute( 'language_mask' ), $object->languageSet()->extraIDs() ) : null;

        $auditRemoved = array();
        foreach( $languageIDArray as $languageID )
        {
            if ( !$object->removeTranslation( $languageID ) )
            {
                eZDebug::writeError( "Object with id $objectID: cannot remove the translation with language id $languageID!",
                                     __METHOD__ );
            }
            else
                $auditRemoved[] = $languageID;
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, content.object.translation.remove)
        if ( $auditLanguagesBefore !== null && $auditRemoved )
            expAuditHook::emit( 'content.object.translation.remove', function () use ( $objectID, $auditRemoved, $auditLanguagesBefore ) {
                $object = eZContentObject::fetch( $objectID );
                $locales = array();
                foreach ( $auditRemoved as $id )
                {
                    $l = eZContentLanguage::fetch( $id );
                    $locales[] = $l ? (string)$l->attribute( 'locale' ) : (string)$id;
                }
                return array( 'object' => expAuditHook::object( $object ),
                              'target' => array( 'type' => 'language', 'id' => implode( ',', $locales ) ),
                              'before' => array( 'languages' => $auditLanguagesBefore ),
                              'after' => array( 'languages' => $object ? expAuditHook::languages( $object->attribute( 'language_mask' ), $object->languageSet()->extraIDs() ) : array() ) );
            } );

        // Nothing removed, nothing to re-index or to clear.
        if ( $auditRemoved )
        {
            eZContentOperationCollection::registerSearchObject( $objectID );

            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
        }

        return array( 'status' => true );
    }

    /**
     * Update a contentobject's state
     *
     * @param int $objectID
     * @param int $selectedStateIDList
     *
     * @return array An array with operation status, always true
     */
    static public function updateObjectState( $objectID, $selectedStateIDList )
    {
        $object = eZContentObject::fetch( $objectID );
        $auditStatesBefore = class_exists( 'expAuditHook' ) && expAuditHook::on( 'content.object.state' )
                             ? expAuditHook::states( $object ) : null;

        // we don't need to re-assign states the object currently already has assigned
        $currentStateIDArray = $object->attribute( 'state_id_array' );
        $selectedStateIDList = array_diff( $selectedStateIDList, $currentStateIDArray );

        // filter out any states the current user is not allowed to assign
        $canAssignStateIDList = $object->attribute( 'allowed_assign_state_id_list' );
        $selectedStateIDList = array_intersect( $selectedStateIDList, $canAssignStateIDList );

        // Help maintained as content: the person who wrote a help topic does not release it
        // (doc/eng-us/features/6.0/help-content.md, "The review workflow"; exphelp.ini [ContentSettings] ReleaseByAuthor)
        if ( $selectedStateIDList && class_exists( 'expHelpContentWorkflow' ) )
            $selectedStateIDList = array_diff( $selectedStateIDList, expHelpContentWorkflow::refusedStates( $object, array_values( $selectedStateIDList ) ) );

        foreach ( $selectedStateIDList as $selectedStateID )
        {
            $state = eZContentObjectState::fetchById( $selectedStateID );
            $object->assignState( $state );
        }
        // Who assigns which states (doc/eng-us/bc/6.0/audit.md, content.object.state)
        if ( $auditStatesBefore !== null && $selectedStateIDList )
            expAuditHook::emit( 'content.object.state', function () use ( $objectID, $selectedStateIDList, $auditStatesBefore ) {
                $object = eZContentObject::fetch( $objectID );
                eZContentObject::clearCache( array( $objectID ) );
                $object = eZContentObject::fetch( $objectID );
                return array( 'object' => expAuditHook::object( $object ),
                              'target' => array( 'type' => 'state', 'id' => implode( ',', expAuditHook::ids( array_values( $selectedStateIDList ) ) ) ),
                              'before' => array( 'states' => $auditStatesBefore ), 'after' => array( 'states' => expAuditHook::states( $object ) ) );
            } );
        //call appropriate method from search engine
        eZSearch::updateObjectState($objectID, $selectedStateIDList);

        // Triggering content/state/assign event for persistence cache purge
        ezpEvent::getInstance()->notify( 'content/state/assign', array( $objectID, $selectedStateIDList ) );

        // Help maintained as content: a release builds the stored e-books of the manuals again
        // (doc/eng-us/features/6.0/help-content.md, "Stored e-books"; exphelp.ini [ContentSettings] EbooksOnRelease)
        if ( $selectedStateIDList && class_exists( 'expHelpContentWorkflow' ) )
            expHelpContentWorkflow::afterStateAssign( $objectID, array_values( $selectedStateIDList ) );
        if ( $selectedStateIDList && class_exists( 'expHelpContentEbooks' ) )
            expHelpContentEbooks::onStateAssign( $objectID, $selectedStateIDList );

        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );

        return array( 'status' => true );
    }

    /**
     * Executes the pre-publish trigger for this object, and handles
     * specific return statuses from the workflow
     *
     * @param int $objectID Object ID
     * @param int $version Version number
     *
     * @since 4.2
     */
    static public function executePrePublishTrigger( $objectID, $version )
    {

    }

    /**
     * Creates a RSS/ATOM Feed export for a node
     *
     * @param int $nodeID Node ID
     *
     * @since 4.3
     */
    static public function createFeedForNode( $nodeID )
    {
        $hasExport = eZRSSFunctionCollection::hasExportByNode( $nodeID );
        if ( isset( $hasExport['result'] ) && $hasExport['result'] )
        {
            eZDebug::writeError( 'There is already a rss/atom export feed for this node: ' . $nodeID, __METHOD__ );
            return array( 'status' => false );
        }

        $node = eZContentObjectTreeNode::fetch( $nodeID );
        $currentClassIdentifier = $node->attribute( 'class_identifier' );

        $config = eZINI::instance( 'site.ini' );
        $feedItemClasses = $config->variable( 'RSSSettings', 'DefaultFeedItemClasses' );

        if ( !$feedItemClasses || !isset( $feedItemClasses[ $currentClassIdentifier ] ) )
        {
            eZDebug::writeError( "EnableRSS: content class $currentClassIdentifier is not defined in site.ini[RSSSettings]DefaultFeedItemClasses[<class_id>].", __METHOD__ );
            return array( 'status' => false );
        }

        $object = $node->object();
        $objectID = $object->attribute('id');
        $currentUserID = eZUser::currentUserID();
        $rssExportItems = array();

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                $rssExport = eZRSSExport::create( $currentUserID );
                $rssExport->setAttribute( 'access_url', 'rss_feed_' . $nodeID );
                $rssExport->setAttribute( 'node_id', $nodeID );
                $rssExport->setAttribute( 'main_node_only', '1' );
                $rssExport->setAttribute( 'number_of_objects', $config->variable( 'RSSSettings', 'NumberOfObjectsDefault' ) );
                $rssExport->setAttribute( 'rss_version', $config->variable( 'RSSSettings', 'DefaultVersion' ) );
                $rssExport->setAttribute( 'status', eZRSSExport::STATUS_VALID );
                $rssExport->setAttribute( 'title', $object->name() );
                $rssExport->store();

                $rssExportID = $rssExport->attribute( 'id' );

                foreach( explode( ';', $feedItemClasses[$currentClassIdentifier] ) as $classIdentifier )
                {
                    $iniSection = 'RSSSettings_' . $classIdentifier;
                    if ( $config->hasVariable( $iniSection, 'FeedObjectAttributeMap' ) )
                    {
                        $feedObjectAttributeMap = $config->variable( $iniSection, 'FeedObjectAttributeMap' );
                        $subNodesMap = $config->hasVariable( $iniSection, 'Subnodes' ) ? $config->variable( $iniSection, 'Subnodes' ) : array();

                        $rssExportItem = eZRSSExportItem::create( $rssExportID );
                        $rssExportItem->setAttribute( 'class_id', eZContentObjectTreeNode::classIDByIdentifier( $classIdentifier ) );
                        $rssExportItem->setAttribute( 'title', $feedObjectAttributeMap['title'] );
                        if ( isset( $feedObjectAttributeMap['description'] ) )
                            $rssExportItem->setAttribute( 'description', $feedObjectAttributeMap['description'] );

                        if ( isset( $feedObjectAttributeMap['category'] ) )
                            $rssExportItem->setAttribute( 'category', $feedObjectAttributeMap['category'] );

                        if ( isset( $feedObjectAttributeMap['enclosure'] ) )
                            $rssExportItem->setAttribute( 'enclosure', $feedObjectAttributeMap['enclosure'] );

                        $rssExportItem->setAttribute( 'source_node_id', $nodeID );
                        $rssExportItem->setAttribute( 'status', eZRSSExport::STATUS_VALID );
                        $rssExportItem->setAttribute( 'subnodes', isset( $subNodesMap[$currentClassIdentifier] ) && $subNodesMap[$currentClassIdentifier] === 'true' );
                        $rssExportItem->store();
                    }
                    else
                    {
                        eZDebug::writeError( "site.ini[$iniSection]Source[] setting is not defined.", __METHOD__ );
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
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );

        return array( 'status' => true );
    }

    /**
     * Removes a RSS/ATOM Feed export for a node
     *
     * @param int $nodeID Node ID
     *
     * @since 4.3
     */
    static public function removeFeedForNode( $nodeID )
    {
        $rssExport = eZPersistentObject::fetchObject( eZRSSExport::definition(),
                                                null,
                                                array( 'node_id' => $nodeID,
                                                       'status' => eZRSSExport::STATUS_VALID ),
                                                true );
        if ( !$rssExport instanceof eZRSSExport )
        {
            eZDebug::writeError( 'DisableRSS: There is no rss/atom feeds left to delete for this node: '. $nodeID, __METHOD__ );
            return array( 'status' => false );
        }

        $node = eZContentObjectTreeNode::fetch( $nodeID );
        if ( !$node instanceof eZContentObjectTreeNode )
        {
            eZDebug::writeError( 'DisableRSS: Could not fetch node: '. $nodeID, __METHOD__ );
            return array( 'status' => false );
        }

        $objectID = $node->attribute('contentobject_id');
        $rssExport->removeThis();

        eZContentCacheManager::clearContentCacheIfNeeded( $objectID );

        return array( 'status' => true );
    }

    /**
     * Sends the published object/version for publishing to the queue
     * Used by the content/publish operation
     * @param int $objectId
     * @param int $version
     * @param bool $notify the publish operation's parameter notify. A publication without notification is never
     *        queued: the asynchronous publisher runs the operation again with the object and the version only, so
     *        notify would be lost there; it is published at once instead.
     *
     * @return array( status => int )
     * @since 4.5
     */
    public static function sendToPublishingQueue( $objectId, $version, $notify = true )
    {
        $behaviour = ezpContentPublishingBehaviour::getBehaviour();
        if ( $behaviour->disableAsynchronousPublishing )
            $asyncEnabled = false;
        else if ( $notify === false || $notify === 0 || $notify === '0' )
            $asyncEnabled = false;
        else
            $asyncEnabled = ( eZINI::instance( 'content.ini' )->variable( 'PublishingSettings', 'AsynchronousPublishing' ) == 'enabled' );

        $accepted = true;

        if ( $asyncEnabled === true )
        {
            // Filter handlers
            $ini = eZINI::instance( 'content.ini' );
            $filterHandlerClasses = $ini->variable( 'PublishingSettings', 'AsynchronousPublishingFilters' );

            if ( count( $filterHandlerClasses ) )
            {
                $versionObject = eZContentObjectVersion::fetchVersion( $version, $objectId );
                foreach( $filterHandlerClasses as $filterHandlerClass )
                {
                    if ( !class_exists( $filterHandlerClass ) )
                    {
                        eZDebug::writeError( "Unknown asynchronous publishing filter handler class '$filterHandlerClass'", __METHOD__  );
                        continue;
                    }

                    $handler = new $filterHandlerClass( $versionObject );
                    if ( !( $handler instanceof ezpAsynchronousPublishingFilterInterface ) )
                    {
                        eZDebug::writeError( "Asynchronous publishing filter handler class '$filterHandlerClass' does not implement ezpAsynchronousPublishingFilterInterface", __METHOD__  );
                        continue;
                    }

                    $accepted = $handler->accept();

                    if ( !$accepted )
                    {
                        eZDebugSetting::writeDebug( "Object #{$objectId}/{$version} was excluded from asynchronous publishing by $filterHandlerClass", __METHOD__ );
                        break;
                    }
                }
            }
            unset( $filterHandlerClasses, $handler );
        }

        if ( $asyncEnabled && $accepted )
        {
            // if the object is already in the process queue, we move ahead
            // this test should NOT be necessary since http://issues.ez.no/17840 was fixed
            if ( ezpContentPublishingQueue::isQueued( $objectId, $version ) )
            {
                return array( 'status' => eZModuleOperationInfo::STATUS_CONTINUE );
            }
            // the object isn't in the process queue, this means this is the first time we execute this method
            // the object must be queued
            else
            {
                ezpContentPublishingQueue::add( $objectId, $version );
                return array( 'status' => eZModuleOperationInfo::STATUS_HALTED, 'redirect_url' => "content/queued/{$objectId}/{$version}" );
            }
        }
        else
        {
            return array( 'status' => eZModuleOperationInfo::STATUS_CONTINUE );
        }
    }
}
}

?>
