<?php
/**
 * File containing the eZObjectRelationListType class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZObjectRelationListType ezobjectrelationlisttype.php
  \ingroup eZDatatype
  \brief A content datatype which handles object relations

Bugs/missing/deprecated features:
- No identifier support yet
- Validation and fixup for "Add new object" functionality
- Proper embed views for admin classes
- No translation page support yet (maybe?)
- is_modified is deprecated and is used for BC only.

*/

class eZObjectRelationListType extends eZDataType
{
    const DATA_TYPE_STRING = "ezobjectrelationlist";

    /**
     * Per-request map of sub-objects already copied by initializeObjectAttribute(),
     * [source object id][new object id] => array( 'to' => copy id, ... ). A static
     * property, not a function static, so a persistent worker resets it per request.
     *
     * @var array
     */
    protected static $copiedRelatedAccordance = array();

    public function __construct()
    {
        parent::__construct( self::DATA_TYPE_STRING, ezpI18n::tr( 'kernel/classes/datatypes', "Object relations", 'Datatype name' ),
                           array( 'serialize_supported' => true ) );
    }

    public function isRelationType()
    {
        return true;
    }

    /*!
     Validates the input and returns true if the input was
     valid for this datatype.
    */
    function validateObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $postVariableName = $base . "_data_object_relation_list_" . $contentObjectAttribute->attribute( "id" );
        if ( $http->hasPostVariable( $postVariableName ) && !$contentObjectAttribute->validateIsRequired() && $http->postVariable( $postVariableName ) == array( "no_relation" ) )
        {
            return eZInputValidator::STATE_ACCEPTED;
        }

        // The posted ids: a list of object ids, or "no_relation". A bounded
        // count, and each new one an object that exists and may be read; the
        // relations already stored are kept as they are
        if ( $http->hasPostVariable( $postVariableName ) )
        {
            $posted = $http->postVariable( $postVariableName );
            if ( !is_array( $posted ) )
                $posted = array( $posted );
            if ( count( $posted ) > self::MAX_RELATIONS )
            {
                $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                     'An object relation list can have at most %1 objects.' ), self::MAX_RELATIONS );
                return eZInputValidator::STATE_INVALID;
            }
            $storedContent = $contentObjectAttribute->content();
            foreach ( $posted as $objectID )
            {
                if ( $objectID === 'no_relation' )
                    continue;
                $objectID = self::objectIDValue( $objectID );
                if ( $objectID === false || !self::isRelatableObject( $objectID, $storedContent ) )
                {
                    $contentObjectAttribute->setValidationError( ezpI18n::tr( 'kernel/classes/datatypes',
                                                                         'A related object does not exist or you are not allowed to read it.' ) );
                    return eZInputValidator::STATE_INVALID;
                }
            }
        }

        $contentClassAttribute = $contentObjectAttribute->contentClassAttribute();

        // Check if selection type is not browse
        $classContent = $contentClassAttribute->content();

        if ( $classContent['selection_type'] != 0 )
        {
            if (
                $contentObjectAttribute->validateIsRequired()
                && ( !$http->hasPostVariable( $postVariableName ) || $http->postVariable( $postVariableName ) == array( "no_relation" ) )
            )
            {
                $contentObjectAttribute->setValidationError(
                    ezpI18n::tr(
                        'kernel/classes/datatypes',
                        'Missing objectrelation list input.'
                    )
                );
                return eZInputValidator::STATE_INVALID;
            }
            return eZInputValidator::STATE_ACCEPTED;
        }
        else if ( eZINI::instance()->variable( 'BackwardCompatibilitySettings', 'AdvancedObjectRelationList' ) == "disabled" )
        {
            // If in browse mode and relations have been added using the search field
            // items are stored in the post variable
            if (
                $http->hasPostVariable( $postVariableName )
                && $http->postVariable( $postVariableName ) != array( "no_relation" )
                && count( (array)$http->postVariable( $postVariableName ) ) > 0
            )
            {
                return eZInputValidator::STATE_ACCEPTED;
            }
        }

        // The following code is only there for the support of [BackwardCompatibilitySettings]/AdvancedObjectRelationList
        // which happens only when $classContent['selection_type'] == 0
        $content = $contentObjectAttribute->content();
        if ( $contentObjectAttribute->validateIsRequired() && empty( $content['relation_list'] ) )
        {
            $contentObjectAttribute->setValidationError(
                ezpI18n::tr(
                    'kernel/classes/datatypes',
                    'Missing objectrelation list input.'
                )
            );
            return eZInputValidator::STATE_INVALID;
        }

        $status = eZInputValidator::STATE_ACCEPTED;
        $inputParameters = $contentObjectAttribute->inputParameters();
        $parameters = $contentObjectAttribute->validationParameters();
        if ( isset( $parameters['prefix-name'] ) && $parameters['prefix-name'] )
            $parameters['prefix-name'][] = $contentClassAttribute->attribute( 'name' );
        else
            $parameters['prefix-name'] = array( $contentClassAttribute->attribute( 'name' ) );

        foreach ( self::relationItems( $content ) as $relationItem )
        {
            if ( empty( $relationItem['is_modified'] ) )
            {
                continue;
            }

            // Without a version there is no draft the input belongs to
            if ( self::itemVersion( $relationItem ) === 0 )
            {
                continue;
            }

            $subObjectID = $relationItem['contentobject_id'];
            $object = eZContentObject::fetch( $subObjectID );

            if ( !$object )
            {
                continue;
            }

            $attributes = $object->contentObjectAttributes(
                true,
                $relationItem['contentobject_version'],
                $contentObjectAttribute->attribute( 'language_code' )
            );

            $validationResult = $object->validateInput(
                $attributes,
                $base . '_ezorl_edit_object_' . $subObjectID,
                $inputParameters,
                $parameters
            );
            $content['temp'][$subObjectID] = array(
                'require-fixup' => $validationResult['require-fixup'],
                'attributes' => $attributes,
                'object' => $object,
            );
            foreach ( $validationResult['status-map'] as $statusItem )
            {
                $statusValue = $statusItem['value'];
                if ( $statusValue == eZInputValidator::STATE_INTERMEDIATE && $status == eZInputValidator::STATE_ACCEPTED )
                {
                    $status = eZInputValidator::STATE_INTERMEDIATE;
                }
                else if ( $statusValue == eZInputValidator::STATE_INVALID )
                {
                    $contentObjectAttribute->setHasValidationError( false );
                    $status = eZInputValidator::STATE_INVALID;
                }
            }
        }

        $contentObjectAttribute->setContent( $content );
        return $status;
    }

    /*!
     Validates the input and returns true if the input was
     valid for this datatype.
    */
    function fixupObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->content();
        foreach ( self::relationItems( $content ) as $relationItem )
        {
            // Only sub-objects validation looked at have a temp entry
            if ( !empty( $relationItem['is_modified'] ) && isset( $content['temp'][$relationItem['contentobject_id']] ) )
            {
                $subObjectID = $relationItem['contentobject_id'];
                $attributeBase = $base . '_ezorl_edit_object_' . $subObjectID;
                $object = $content['temp'][$subObjectID]['object'];
                $requireFixup = $content['temp'][$subObjectID]['require-fixup'];
                if ( $object and
                     $requireFixup )
                {
                    $attributes = $content['temp'][$subObjectID]['attributes'];
                    $object->fixupInput( $attributes, $attributeBase );
                }
            }
        }
    }

    /*!
     Fetches the http post var string input and stores it in the data instance.
    */
    function fetchObjectAttributeHTTPInput( $http, $base, $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->content();
        // new object creation
        $newObjectPostVariableName = "attribute_" . $contentObjectAttribute->attribute( "id" ) . "_new_object_name";
        if ( $http->hasPostVariable( $newObjectPostVariableName ) )
        {
            $name = $http->postVariable( $newObjectPostVariableName );
            // The name of the object to create is text (rename() of an array is a TypeError)
            if ( is_string( $name ) && trim( $name ) !== '' )
            {
                $content['new_object'] = $name;
            }
        }
        $singleSelectPostVariableName = "single_select_" . $contentObjectAttribute->attribute( "id" );
        if ( $http->hasPostVariable( $singleSelectPostVariableName ) )
            $content['singleselect'] = true;

        $postVariableName = $base . "_data_object_relation_list_" . $contentObjectAttribute->attribute( "id" );
        $contentClassAttribute = $contentObjectAttribute->contentClassAttribute();
        $classContent = $contentClassAttribute->content();

        $selectedObjectIDArray = $http->hasPostVariable( $postVariableName ) ? $http->postVariable( $postVariableName ) : false;
        // A single value is a list of one; the list is bounded (validation
        // refuses a longer one, this keeps the redisplay bounded as well)
        if ( $selectedObjectIDArray !== false && !is_array( $selectedObjectIDArray ) )
            $selectedObjectIDArray = array( $selectedObjectIDArray );
        if ( is_array( $selectedObjectIDArray ) && count( $selectedObjectIDArray ) > self::MAX_RELATIONS )
            $selectedObjectIDArray = array_slice( $selectedObjectIDArray, 0, self::MAX_RELATIONS, true );
        if ( !isset( $content['relation_list'] ) || !is_array( $content['relation_list'] ) )
            $content['relation_list'] = array();
        $storedContent = $content;

        // If we got an empty object id list
        if ( ( $selectedObjectIDArray === false && $classContent['selection_type'] != 0 ) || ( isset( $selectedObjectIDArray[0] ) && $selectedObjectIDArray[0] === 'no_relation' ) )
        {
            $content['relation_list'] = array();
            $contentObjectAttribute->setContent( $content );
            return true;
        }
        // Type is browse and we have no http input
        else if ( $selectedObjectIDArray === false )
        {
            return false;
        }

        // Check if selection type is not browse
        if ( $classContent['selection_type'] != 0 )
        {
            $priority = 0;
            $content['relation_list'] = array();
            $added = array();
            foreach ( $selectedObjectIDArray as $objectID )
            {
                // Check if the given object ID has a numeric value, if not go to the next object.
                $objectID = self::objectIDValue( $objectID );
                if ( $objectID === false )
                {
                    eZDebug::writeError( "A related object ID is not a positive integer, skipped.", __METHOD__ );

                    continue;
                }
                // Once each, and only objects that exist and may be read (or
                // were related already)
                if ( isset( $added[$objectID] ) || !self::isRelatableObject( $objectID, $storedContent ) )
                    continue;
                $item = $this->appendObject( $objectID, $priority + 1, $contentObjectAttribute );
                if ( !$item )
                    continue;
                $added[$objectID] = true;
                ++$priority;
                $content['relation_list'][] = $item;
            }

            $contentObjectAttribute->setContent( $content );
            return true;
        }

        $priorities               = array();
        $priorityBase             = $base . '_priority';
        $contentObjectAttributeID = $contentObjectAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $priorityBase ) )
            $priorities = $http->postVariable( $priorityBase );
        // The order fields of this attribute, one per posted id; a missing or
        // malformed one is 0, as the undefined offset used to give
        $attributePriorities = ( is_array( $priorities ) && isset( $priorities[$contentObjectAttributeID] ) && is_array( $priorities[$contentObjectAttributeID] ) ) ?
                               $priorities[$contentObjectAttributeID] : array();
        $priorityOf = function ( $key ) use ( $attributePriorities ) {
            return isset( $attributePriorities[$key] ) && is_scalar( $attributePriorities[$key] ) ? (int)$attributePriorities[$key] : 0;
        };

        // Add new relations
        if ( $selectedObjectIDArray )
        {
            foreach ( $selectedObjectIDArray as $x => $objectID )
            {
                // Check if the given object ID has a numeric value, if not go to the next object.
                $objectID = self::objectIDValue( $objectID );
                if ( $objectID === false )
                {
                    if ( $selectedObjectIDArray[$x] !== 'no_relation' )
                        eZDebug::writeError( "A related object ID is not a positive integer, skipped.", __METHOD__ );

                    continue;
                }
                if ( self::hasRelatedObject( $content, $objectID ) )
                {
                    continue;
                }
                // A new relation only to an object that exists and may be read
                if ( !self::isRelatableObject( $objectID ) )
                {
                    continue;
                }
                $item = $this->appendObject( $objectID, $priorityOf( $x ), $contentObjectAttribute );
                if ( $item )
                    $content['relation_list'][] = $item;
            }
        }

        // Indexing priorities by object id
        // and make sure each priority is unique
        $existingPriorities = array();
        $prioritiesByContentObjectId = array();
        foreach ( $selectedObjectIDArray as $k => $id )
        {
            $id = self::objectIDValue( $id );
            if ( $id === false )
                continue;
            $priority = $priorityOf( $k );
            while ( isset( $existingPriorities[$priority] ) )
            {
                $priority++;
            }
            $prioritiesByContentObjectId[$id] = $priority;
            $existingPriorities[$priority] = $priority;
        }

        foreach ( $content['relation_list'] as &$relationItem )
        {
            if ( !is_array( $relationItem ) )
                continue;
            // A relation that was not posted sorts first, as it did before
            $relationItemPriority = isset( $prioritiesByContentObjectId[(int)$relationItem['contentobject_id']] ) ?
                                    $prioritiesByContentObjectId[(int)$relationItem['contentobject_id']] : 0;
            if ( !empty( $relationItem['is_modified'] ) && isset( $content['temp'][$relationItem['contentobject_id']]['object'] ) )
            {
                $subObjectID = $relationItem['contentobject_id'];
                $attributeBase = $base . '_ezorl_edit_object_' . $subObjectID;
                $object = $content['temp'][$subObjectID]['object'];
                if ( $object )
                {
                    $attributes = $content['temp'][$subObjectID]['attributes'];

                    $customActionAttributeArray = array();
                    $fetchResult = $object->fetchInput( $attributes, $attributeBase,
                                                        $customActionAttributeArray,
                                                        $contentObjectAttribute->inputParameters() );
                    $content['temp'][$subObjectID]['attribute-input-map'] = $fetchResult['attribute-input-map'];
                    $content['temp'][$subObjectID]['attributes'] = $attributes;
                    $content['temp'][$subObjectID]['object'] = $object;
                }
            }
            $relationItem['priority'] = $relationItemPriority;
        }
        unset( $relationItem );
        $content['relation_list'] = array_values( array_filter( $content['relation_list'], 'is_array' ) );

        usort(
            $content['relation_list'],
            function ( $a, $b )
            {
                return $a['priority'] <=> $b['priority'];
            }
        );
        $p = 1;
        foreach ( $content['relation_list'] as &$relationItem )
        {
            $relationItem['priority'] = $p;
            $p++;
        }

        $contentObjectAttribute->setContent( $content );
        return true;
    }

    function createNewObject( $contentObjectAttribute, $name )
    {
        $classAttribute = $contentObjectAttribute->attribute( 'contentclass_attribute' );
        $classContent = $classAttribute->content();
        $classID = $classContent['object_class'];
        if ( !isset( $classID ) or !is_numeric( $classID ) )
            return false;

        $defaultPlacementNode = ( is_array( $classContent['default_placement'] ) and isset( $classContent['default_placement']['node_id'] ) ) ? $classContent['default_placement']['node_id'] : false;
        if ( !$defaultPlacementNode )
        {
            eZDebug::writeError( 'Default placement is missing', __METHOD__ );
            return false;
        }

        $node = eZContentObjectTreeNode::fetch( $defaultPlacementNode );
        // Check if current user can create a new node as child of this node.
        if ( !$node or !$node->canCreate() )
        {
            eZDebug::writeError( 'Default placement is wrong or the current user can\'t create a new node as child of this node.', __METHOD__ );
            return false;
        }

        $classList = $node->canCreateClassList( false );
        $canCreate = false;
        // Check if current user can create object of class (with $classID)
        foreach ( $classList as $class )
        {
            if ( $class['id'] == $classID )
            {
                $canCreate = true;
                break;
            }
        }
        if ( !$canCreate )
        {
            eZDebug::writeError( 'The current user is not allowed to create objects of class (ID=' . $classID . ')', __METHOD__ );
            return false;
        }

        $class = eZContentClass::fetch( $classID );
        if ( !$class )
            return false;

        $currentObject = $contentObjectAttribute->attribute( 'object' );
        $sectionID = $currentObject->attribute( 'section_id' );
        //instantiate object, same section, currentuser as owner (i.e. provide false as param)
        $newObjectInstance = $class->instantiate( false, $sectionID );
        $nodeassignment = $newObjectInstance->createNodeAssignment( $defaultPlacementNode, true );
        $nodeassignment->store();
        $newObjectInstance->sync();
        $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $newObjectInstance->attribute( 'id' ), 'version' => 1 ) );
        // so it updates the attributes
        $newObjectInstance->rename( $name );

        return $newObjectInstance->attribute( 'id' );
    }

    function storeObjectAttribute( $contentObjectAttribute )
    {
        // A user who may not see an encrypted list changes nothing: the stored list stays (expEncryptionContent), and so do
        // the relations of the version that belong to it
        if ( class_exists( 'expEncryptionContent' ) && expEncryptionContent::isHidden( $contentObjectAttribute ) )
            return true;

        $content = $contentObjectAttribute->content();
        if ( isset( $content['new_object'] ) )
        {
            $newID = $this->createNewObject( $contentObjectAttribute, $content['new_object'] );
            // if this is a single element selection mode (radio or dropdown), then the newly created item is the only one selected
            if ( $newID )
            {
                if ( isset( $content['singleselect'] ) )
                    $content['relation_list'] = array();
                $item = $this->appendObject( $newID, 0, $contentObjectAttribute );
                if ( $item )
                    $content['relation_list'][] = $item;
            }
            unset( $content['new_object'] );
            $contentObjectAttribute->setContent( $content );
        }

        $contentClassAttributeID = $contentObjectAttribute->ContentClassAttributeID;
        $contentObjectID = $contentObjectAttribute->ContentObjectID;
        $contentObjectVersion = $contentObjectAttribute->Version;
        $languageCode = $contentObjectAttribute->attribute( 'language_code' );

        /** @var eZContentObject */
        $contentObject = $contentObjectAttribute->object();

        if ( $contentObjectAttribute->ID !== null && $contentObject )
        {
            // cleanup previous relations
            $contentObject->removeContentObjectRelation( false, $contentObjectVersion, $contentClassAttributeID, eZContentObject::RELATION_ATTRIBUTE );

            // if translatable, we need to re-add the relations for other languages of (previously) published version.
            $publishedVersionNo = $contentObject->publishedVersion();
            if ( $contentObjectAttribute->contentClassAttributeCanTranslate() && $publishedVersionNo > 0 )
            {
                $existingRelations = array();

                // get published translations of this attribute
                $pubAttribute = eZContentObjectAttribute::fetch($contentObjectAttribute->ID, $publishedVersionNo);
                if ( $pubAttribute )
                {
                    foreach( $pubAttribute->fetchAttributeTranslations() as $attributeTranslation )
                    {
                        // skip if language is the one being saved
                        if ( $attributeTranslation->LanguageCode === $languageCode )
                            continue;

                        foreach ( $this->storedRelationItems( $attributeTranslation ) as $relationItem ) {
                            $existingRelations[] = $relationItem['contentobject_id'];
                        }
                    }
                }

                // fetch existing attribute translations for current editing version
                foreach( $contentObjectAttribute->fetchAttributeTranslations() as $attributeTranslation )
                {
                    if ( $attributeTranslation->LanguageCode === $languageCode )
                        continue;

                    foreach ( $this->storedRelationItems( $attributeTranslation ) as $relationItem ) {
                        $existingRelations[] = $relationItem['contentobject_id'];
                    }
                }

                // An item without an object id yet (a package installing) is not a relation
                foreach( array_unique( array_filter( $existingRelations ) ) as $existingObjectId )
                {
                    $contentObject->addContentObjectRelation( $existingObjectId, $contentObjectVersion, $contentClassAttributeID, eZContentObject::RELATION_ATTRIBUTE );
                }
            }
        }

        $hostObject = eZContentObject::fetch( $contentObjectID );
        foreach( self::relationItems( $content ) as $relationItem )
        {
            // Installing content object, postUnserialize is not called yet,
            // so object's ID is unknown.
            if ( empty( $relationItem['contentobject_id'] ) || !$hostObject )
                continue;

            $subObjectID = $relationItem['contentobject_id'];
            $subObjectVersion = self::itemVersion( $relationItem );

            $hostObject->addContentObjectRelation( $subObjectID, $contentObjectVersion, $contentClassAttributeID, eZContentObject::RELATION_ATTRIBUTE );

            if ( $subObjectVersion > 0 && !empty( $relationItem['is_modified'] ) && isset( $content['temp'][$subObjectID]['object'], $content['temp'][$subObjectID]['attribute-input-map'] ) )
            {
                // handling sub-objects
                $object = $content['temp'][$subObjectID]['object'];
                if ( $object )
                {
                    $attributes = $content['temp'][$subObjectID]['attributes'];
                    $attributeInputMap = $content['temp'][$subObjectID]['attribute-input-map'];
                    $object->storeInput( $attributes,
                                         $attributeInputMap );
                    $version = eZContentObjectVersion::fetchVersion( $subObjectVersion, $subObjectID );
                    if ( $version )
                    {
                        $version->setAttribute( 'modified', time() );
                        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
                        $version->store();
                    }

                    $object->store();
                }
            }
        }
        return $this->storeObjectAttributeContent( $contentObjectAttribute, $content );
    }

    function onPublish( $contentObjectAttribute, $contentObject, $publishedNodes )
    {
        $content = $contentObjectAttribute->content();
        foreach( self::relationItems( $content ) as $key => $relationItem )
        {
            if ( !empty( $relationItem['is_modified'] ) )
            {
                $subObjectID = $relationItem['contentobject_id'];
                $subObjectVersion = self::itemVersion( $relationItem );
                // An item without a version names no draft to publish
                if ( $subObjectVersion === 0 )
                    continue;
                $object = eZContentObject::fetch( $subObjectID );

                $time = time();

                // A sub-object or its version removed meanwhile is nothing to publish
                $version = $object ? eZContentObjectVersion::fetchVersion( $subObjectVersion, $subObjectID ) : null;
                if ( !$version )
                    continue;
                $version->setAttribute( 'modified', $time );
                $version->store();

                if ( $relationItem['parent_node_id'] > 0 )
                {
                    // action 1: edit a normal object
                    if ( !eZNodeAssignment::fetch( $object->attribute( 'id' ), $object->attribute( 'current_version' ), $relationItem['parent_node_id'], false ) )
                    {
                        $nodeAssignment = eZNodeAssignment::create( array( 'contentobject_id' => $object->attribute( 'id' ),
                                                                           'contentobject_version' => $object->attribute( 'current_version' ),
                                                                           'parent_node' => $relationItem['parent_node_id'],
                                                                           'sort_field' => eZContentObjectTreeNode::SORT_FIELD_PUBLISHED,
                                                                           'sort_order' => eZContentObjectTreeNode::SORT_ORDER_DESC,
                                                                           'is_main' => 1 ) );
                        $nodeAssignment->store();
                    }
                    $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $object->attribute( 'id' ),
                                                                                                 'version' => $subObjectVersion ) );
                    $objectNodeID = $object->attribute( 'main_node_id' );
                    $content['relation_list'][$key]['node_id'] = $objectNodeID;
                }
                else
                {
                    // action 2: edit a nodeless object (or creating a new node
                    // Make the previous version archived
                    $currentVersion = $object->currentVersion();
                    if ( $currentVersion )
                    {
                        $currentVersion->setAttribute( 'status', eZContentObjectVersion::STATUS_ARCHIVED );
                        $currentVersion->setAttribute( 'modified', $time );
                        $currentVersion->store();
                    }

                    $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PUBLISHED );
                    $version->store();

                    $object->setAttribute( 'status', eZContentObject::STATUS_PUBLISHED );
                    if ( !$object->attribute( 'published' ) )
                        $object->setAttribute( 'published', $time );
                    $object->setAttribute( 'modified', $time );
                    $object->setAttribute( 'current_version', $subObjectVersion );
                    $class = $object->contentClass();
                    $objectName = $class->contentObjectName( $object, $version->attribute( 'version' ) );
                    $object->setName( $objectName, $version->attribute( 'version' ) );
                    $object->store();

                    if ( !eZNodeAssignment::fetch( $object->attribute( 'id' ), $object->attribute( 'current_version' ), $contentObject->attribute( 'main_node_id' ), false ) )
                    {
                        $nodeAssignment = eZNodeAssignment::create( array( 'contentobject_id' => $object->attribute( 'id' ),
                                                                           'contentobject_version' => $object->attribute( 'current_version' ),
                                                                           'parent_node' => $contentObject->attribute( 'main_node_id' ),
                                                                           'sort_field' => eZContentObjectTreeNode::SORT_FIELD_PUBLISHED,
                                                                           'sort_order' => eZContentObjectTreeNode::SORT_ORDER_DESC,
                                                                           'is_main' => 1 ) );
                        $nodeAssignment->store();
                    }
                }
                $content['relation_list'][$key]['is_modified'] = false;
            }
        }
        $this->storeObjectAttributeContent( $contentObjectAttribute, $content );
        $contentObjectAttribute->setContent( $content );
        $contentObjectAttribute->store();
    }

    function initializeObjectAttribute( $contentObjectAttribute, $currentVersion, $originalContentObjectAttribute )
    {

        $copiedRelatedAccordance =& self::$copiedRelatedAccordance;

        if ( $currentVersion != false )
        {
            $dataText = $originalContentObjectAttribute->attribute( 'data_text' );
            $contentObjectAttribute->setAttribute( 'data_text', $dataText );
            $contentObjectID = $contentObjectAttribute->attribute( 'contentobject_id' );
            $originalContentObjectID = $originalContentObjectAttribute->attribute( 'contentobject_id' );

            if ( $contentObjectID != $originalContentObjectID )
            {
                $classContent = $this->defaultClassAttributeContent();
                if ( !$classContent['default_placement'] )
                {
                    $content = $originalContentObjectAttribute->content();
                    $contentModified = false;

                    foreach ( $content['relation_list'] as $key => $relationItem )
                    {
                        // create related object copies only if they are subobjects
                        $object = eZContentObject::fetch( $relationItem['contentobject_id'] );
                        if ( !$object instanceof eZContentObject )
                        {
                            unset( $content['relation_list'][$key] );
                            $contentModified = true;
                            continue;
                        }

                        $mainNode = $object->attribute( 'main_node' );
                        if ( $mainNode instanceof eZContentObjectTreeNode )
                        {
                            $node = ( is_numeric( $relationItem['node_id'] ) and $relationItem['node_id'] ) ?
                                      eZContentObjectTreeNode::fetch( $relationItem['node_id'] ) : null;

                            if ( !$node or $node->attribute( 'contentobject_id' ) != $relationItem['contentobject_id'] )
                            {
                                $content['relation_list'][$key]['node_id'] = $mainNode->attribute( 'node_id' );
                                $node = $mainNode;
                                $contentModified = true;
                            }

                            if ( $node instanceof eZContentObjectTreeNode )
                                $parentNodeID =  $node->attribute( 'parent_node_id' );
                            else
                                $parentNodeID = -1;

                            if ( $relationItem['parent_node_id'] != $parentNodeID )
                            {
                                $content['relation_list'][$key]['parent_node_id'] = $parentNodeID;
                                $contentModified = true;
                            }
                        }
                        else if ( $object->attribute( 'status' ) != eZContentObject::STATUS_ARCHIVED )
                        {
                            if ( !isset( $copiedRelatedAccordance[ $relationItem['contentobject_id'] ] ) )
                                $copiedRelatedAccordance[ $relationItem['contentobject_id'] ] = array();

                            if ( isset( $copiedRelatedAccordance[ $relationItem['contentobject_id'] ] ) and
                                 isset( $copiedRelatedAccordance[ $relationItem['contentobject_id'] ][ $contentObjectID ] ) )
                            {
                                $newObjectID = $copiedRelatedAccordance[ $relationItem['contentobject_id'] ][ $contentObjectID ][ 'to' ];
                            }
                            else
                            {
                                $newObject = $object->copy( true );
                                $newObjectID = $newObject->attribute( 'id' );
                                $copiedRelatedAccordance[ $relationItem['contentobject_id'] ][ $contentObjectID ] = array( 'to' => $newObjectID,
                                                                                                                           'from' => $originalContentObjectID );
                            }
                            $content['relation_list'][$key]['contentobject_id'] = $newObjectID;
                            $contentModified = true;
                        }
                    }

                    if ( $contentModified )
                    {
                        $contentObjectAttribute->setContent( $content );
                        $contentObjectAttribute->store();
                    }
                }
            }
        }
    }

    function validateClassAttributeHTTPInput( $http, $base, $classAttribute )
    {
        return eZInputValidator::STATE_ACCEPTED;
    }

    function fixupClassAttributeHTTPInput( $http, $base, $classAttribute )
    {
    }

    function fetchClassAttributeHTTPInput( $http, $base, $classAttribute )
    {
        $content = $classAttribute->content();
        $postVariable = 'ContentClass_ezobjectrelationlist_class_list_' . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $postVariable ) )
        {
            $constrainedList = $http->postVariable( $postVariable );
            $constrainedClassList = array();
            foreach ( (array)$constrainedList as $constraint )
            {
                if ( is_string( $constraint ) && trim( $constraint ) != '' )
                    $constrainedClassList[] = $constraint;
            }
            $content['class_constraint_list'] = $constrainedClassList;
        }
        $typeVariable = 'ContentClass_ezobjectrelationlist_type_' . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $typeVariable ) )
        {
            // The numbers the class edit form posts; anything else is 0
            $type = $http->postVariable( $typeVariable );
            $content['type'] = is_scalar( $type ) ? (int)$type : 0;
        }
        $selectionTypeVariable = 'ContentClass_ezobjectrelationlist_selection_type_' . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $selectionTypeVariable ) )
        {
            $selectionType = $http->postVariable( $selectionTypeVariable );
            $content['selection_type'] = is_scalar( $selectionType ) ? (int)$selectionType : 0;
        }
        $objectClassVariable = 'ContentClass_ezobjectrelation_object_class_' . $classAttribute->attribute( 'id' );
        if ( $http->hasPostVariable( $objectClassVariable ) )
        {
            $objectClass = $http->postVariable( $objectClassVariable );
            $content['object_class'] = ( is_string( $objectClass ) && ctype_digit( $objectClass ) ) ? $objectClass : '';
        }

        $classAttribute->setContent( $content );
        $classAttribute->store();
        return true;
    }

    function initializeClassAttribute( $classAttribute )
    {
        $xmlText = $classAttribute->attribute( 'data_text5' );
        if ( !is_string( $xmlText ) || trim( $xmlText ) == '' )
        {
            $content = $this->defaultClassAttributeContent();
            return $this->storeClassAttributeContent( $classAttribute, $content );
        }
    }

    function preStoreClassAttribute( $classAttribute, $version )
    {
        $content = $classAttribute->content();
        return $this->storeClassAttributeContent( $classAttribute, $content );
    }

    function storeClassAttributeContent( $classAttribute, $content )
    {
        if ( is_array( $content ) )
        {
            $doc = $this->createClassDOMDocument( $content );
            $this->storeClassDOMDocument( $doc, $classAttribute );
            return true;
        }
        return false;
    }

    function storeObjectAttributeContent( $objectAttribute, $content )
    {
        if ( is_array( $content ) )
        {
            $doc = $this->createObjectDOMDocument( $content );
            $this->storeObjectDOMDocument( $doc, $objectAttribute );
            return true;
        }
        return false;
    }

    static function storeClassDOMDocument( $doc, $classAttribute )
    {
        $docText = self::domString( $doc );
        $classAttribute->setAttribute( 'data_text5', $docText );
    }

    static function storeObjectDOMDocument( $doc, $objectAttribute )
    {
        $docText = self::domString( $doc );
        $objectAttribute->setAttribute( 'data_text', $docText );
    }

    /*!
     \static
     \return the XML structure in \a $domDocument as text.
             It will take of care of the necessary charset conversions
             for content storage.
    */
    static function domString( $domDocument )
    {
        $ini = eZINI::instance();
        $xmlCharset = $ini->variable( 'RegionalSettings', 'ContentXMLCharset' );
        if ( $xmlCharset == 'enabled' )
        {
            $charset = eZTextCodec::internalCharset();
        }
        else if ( $xmlCharset == 'disabled' )
            $charset = true;
        else
            $charset = $xmlCharset;
        if ( $charset !== true )
        {
            $charset = eZCharsetInfo::realCharsetCode( $charset );
        }
        $domString = $domDocument->saveXML();
        return $domString;
    }

    static function createClassDOMDocument( $content )
    {
        // Content from a package or an extension may miss keys: the defaults fill them
        $content = array_merge( array( 'object_class' => '', 'selection_type' => 0, 'type' => 0, 'class_constraint_list' => array(), 'default_placement' => false ),
                                is_array( $content ) ? $content : array() );
        if ( !is_array( $content['class_constraint_list'] ) )
            $content['class_constraint_list'] = array();
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $root = $doc->createElement( 'related-objects' );
        $constraints = $doc->createElement( 'constraints' );
        foreach ( $content['class_constraint_list'] as $constraintClassIdentifier )
        {
            unset( $constraintElement );
            $constraintElement = $doc->createElement( 'allowed-class' );
            $constraintElement->setAttribute( 'contentclass-identifier', $constraintClassIdentifier );
            $constraints->appendChild( $constraintElement );
        }
        $root->appendChild( $constraints );
        $constraintType = $doc->createElement( 'type' );
        $constraintType->setAttribute( 'value', $content['type'] );
        $root->appendChild( $constraintType );
        $selectionType = $doc->createElement( 'selection_type' );
        $selectionType->setAttribute( 'value', $content['selection_type'] );
        $root->appendChild( $selectionType );
        $objectClass = $doc->createElement( 'object_class' );
        $objectClass->setAttribute( 'value', $content['object_class'] );
        $root->appendChild( $objectClass );

        $placementNode = $doc->createElement( 'contentobject-placement' );
        if ( $content['default_placement'] )
        {
            $placementNode->setAttribute( 'node-id',  $content['default_placement']['node_id'] );
        }
        $root->appendChild( $placementNode );
        $doc->appendChild( $root );
        return $doc;
    }

    static function createObjectDOMDocument( $content )
    {
        $doc = new DOMDocument( '1.0', 'utf-8' );
        $root = $doc->createElement( 'related-objects' );
        $relationList = $doc->createElement( 'relation-list' );
        $attributeDefinitions = self::contentObjectArrayXMLMap();

        foreach ( self::relationItems( $content ) as $relationItem )
        {
            unset( $relationElement );
            $relationElement = $doc->createElement( 'relation-item' );

            foreach ( $attributeDefinitions as $attributeXMLName => $attributeKey )
            {
                if ( isset( $relationItem[$attributeKey] ) && $relationItem[$attributeKey] !== false )
                {
                    $value = $relationItem[$attributeKey];
                    $relationElement->setAttribute( $attributeXMLName, $value );
                }
            }

            $relationList->appendChild( $relationElement );
        }
        $root->appendChild( $relationList );
        $doc->appendChild( $root );
        return $doc;
    }

    /**
     * Returns xml identifier to attribute map
     *
     * Key is xml identifier as used in attribute data_string format, and value is the name exposed in attribute.
     *
     * Warning: Besides contentobject_id most attributes are not updated on changes and hence represent the values when
     *          the relation was first created. These should ideally have been prefixed with "original" (see inline).
     *          You can see this in affect all over this datatype that for instance version number from attribute
     *          source is newer used for basis to generate things like title, metadata or toString value.
     *
     * @return array
     */
    static function contentObjectArrayXMLMap()
    {
        return array( 'identifier' => 'identifier',
                      'priority' => 'priority',
                      'in-trash' => 'in_trash',
                      'contentobject-id' => 'contentobject_id',
                      'is-modified' => 'is_modified',

                      // The following attributes should in retrospective have been prefixed with "original"
                      // If you are interested in current published meta data of relation, fetch content object.
                      'contentobject-version' => 'contentobject_version',
                      'node-id' => 'node_id',
                      'parent-node-id' => 'parent_node_id',
                      'contentclass-id' => 'contentclass_id',
                      'contentclass-identifier' => 'contentclass_identifier',
                      'contentobject-remote-id' => 'contentobject_remote_id' );
    }

    function deleteStoredObjectAttribute( $objectAttribute, $version = null )
    {
        $content = $objectAttribute->content();
        if ( is_array( $content ) and
             is_array( $content['relation_list'] ) )
        {
            $db = eZDB::instance();
            $db->begin();
            try
            {
                foreach ( $content['relation_list'] as $deletionItem )
                {
                    $this->removeRelationObject( $objectAttribute, $deletionItem );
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

    function deleteNotVersionedStoredClassAttribute( eZContentClassAttribute $classAttribute )
    {
        eZContentObjectAttribute::removeRelationsByContentClassAttributeId( $classAttribute->attribute( 'id' ) );
    }

    function customObjectAttributeHTTPAction( $http, $action, $contentObjectAttribute, $parameters )
    {
        $contentobjectID = false;
        if ( eZDataType::fetchActionValue( $action, 'new_class', $classID ) or
             $action == 'new_class' )
        {
            if ( $action == 'new_class' )
            {
                $base = $parameters['base_name'];
                $classVariableName = $base . '_new_class';
                if ( $http->hasPostVariable( $classVariableName ) )
                {
                    $classVariable = $http->postVariable( $classVariableName );
                    $classID = is_array( $classVariable ) && isset( $classVariable[$contentObjectAttribute->attribute( 'id' )] ) ? $classVariable[$contentObjectAttribute->attribute( 'id' )] : false;
                    $class = self::objectIDValue( $classID ) ? eZContentClass::fetch( (int)$classID ) : null;
                }
                else
                    return false;
            }
            else
                $class = eZContentClass::fetch( $classID );
            if ( $class )
            {
                $classAttribute = $contentObjectAttribute->attribute( 'contentclass_attribute' );
                $class_content = $classAttribute->content();
                $content = $contentObjectAttribute->content();
                $priority = 0;
                foreach ( self::relationItems( $content ) as $item )
                {
                    if ( isset( $item['priority'] ) && $item['priority'] > $priority )
                        $priority = (int)$item['priority'];
                }

                $base = $parameters['base_name'];
                $nodePlacement = false;
                $nodePlacementName = $base . '_object_initial_node_placement';
                if ( $http->hasPostVariable( $nodePlacementName ) )
                {
                    $nodePlacementMap = $http->postVariable( $nodePlacementName );
                    if ( is_array( $nodePlacementMap ) && isset( $nodePlacementMap[$contentObjectAttribute->attribute( 'id' )] ) )
                        $nodePlacement = $nodePlacementMap[$contentObjectAttribute->attribute( 'id' )];
                }
                $relationItem = $this->createInstance( $class,
                                                       $priority + 1,
                                                       $contentObjectAttribute,
                                                       $nodePlacement );
                if ( $class_content['default_placement'] )
                {
                    $relationItem['parent_node_id'] = $class_content['default_placement']['node_id'];
                }

                $content['relation_list'][] = $relationItem;

                $hasAttributeInput = false;
                $attributeInputVariable = $base . '_has_attribute_input';
                if ( $http->hasPostVariable( $attributeInputVariable ) )
                {
                    $attributeInputMap = $http->postVariable( $attributeInputVariable );
                    if ( is_array( $attributeInputMap ) && isset( $attributeInputMap[$contentObjectAttribute->attribute( 'id' )] ) )
                        $hasAttributeInput = $attributeInputMap[$contentObjectAttribute->attribute( 'id' )];
                }

                if ( $hasAttributeInput )
                {
                    $object = $relationItem['object'];
                    $attributes = $object->contentObjectAttributes();
                    foreach ( $attributes as $attribute )
                    {
                        $attributeBase = $base . '_ezorl_init_class_' . $object->attribute( 'contentclass_id' ) . '_attr_' . $attribute->attribute( 'contentclassattribute_id' );
                        $oldAttributeID = $attribute->attribute( 'id' );
                        $attribute->setAttribute( 'id', false );
                        if ( $attribute->fetchInput( $http, $attributeBase ) )
                        {
                            $attribute->setAttribute( 'id', $oldAttributeID );
                            $attribute->store();
                        }
                    }
                }

                $contentObjectAttribute->setContent( $content );
                $contentObjectAttribute->store();
            }
            else

                eZDebug::writeError( "Unknown class ID $classID, cannot instantiate object", __METHOD__ );
        }
        else if ( eZDataType::fetchActionValue( $action, 'edit_objects', $contentobjectID ) or
                  $action == 'edit_objects' or
                  $action == 'remove_objects' )
        {
            $base = $parameters['base_name'];
            $selectionBase = $base . '_selection';
            $selections = array();
            $http = eZHTTPTool::instance();
            if ( $http->hasPostVariable( $selectionBase ) )
            {
                $selectionMap = $http->postVariable( $selectionBase );
                // The ticked rows: a list of object ids (in_array() of null was a TypeError)
                $selections = is_array( $selectionMap ) && isset( $selectionMap[$contentObjectAttribute->attribute( 'id' )] ) ? $selectionMap[$contentObjectAttribute->attribute( 'id' )] : array();
                $selections = is_array( $selections ) ? array_filter( $selections, 'is_scalar' ) : array( $selections );
            }
            if ( $contentobjectID !== false )
                $selections[] = $contentobjectID;
            if ( $action == 'edit_objects' or
                 eZDataType::fetchActionValue( $action, 'edit_objects', $contentobjectID ) )
            {
                $content = $contentObjectAttribute->content();
                foreach ( $content['relation_list'] as $key => $relationItem )
                {
                    if ( !$relationItem['is_modified'] and
                         in_array( $relationItem['contentobject_id'], $selections ) )
                    {
                        $object = eZContentObject::fetch( $relationItem['contentobject_id'] );
                        if ( $object && $object->attribute( 'can_edit' ) )
                        {
                            $content['relation_list'][$key]['is_modified'] = true;

                            $translationSourceBase = $base . '_translation_source_' .
                                                     $contentObjectAttribute->attribute( 'id' ) . '_' .
                                                     $relationItem['contentobject_id'];
                            $languageFrom = false;
                            if( $http->hasPostVariable( $translationSourceBase ) &&
                                    $http->postVariable( $translationSourceBase ) !== '' )
                            {
                                $languageFrom = $http->postVariable( $translationSourceBase );
                            }

                            $version = $object->createNewVersionIn( $contentObjectAttribute->attribute( 'language_code' ), is_string( $languageFrom ) ? $languageFrom : false );
                            if ( $version )
                                $content['relation_list'][$key]['contentobject_version'] = $version->attribute( 'version' );
                        }
                    }
                }
                $contentObjectAttribute->setContent( $content );
                $contentObjectAttribute->store();
            }
            else if ( $action == 'remove_objects' )
            {
                $content = $contentObjectAttribute->content();
                $relationList = $content['relation_list'];
                $newRelationList = array();
                foreach( $relationList as $relationItem )
                {
                    if ( in_array( $relationItem['contentobject_id'], $selections ) )
                    {
                        $this->removeRelationObject( $contentObjectAttribute, $relationItem );
                    }
                    else
                    {
                        $newRelationList[] = $relationItem;
                    }
                }
                $content['relation_list'] = $newRelationList;
                $contentObjectAttribute->setContent( $content );
                $contentObjectAttribute->store();
            }
        }
        else if ( $action == 'browse_objects' )
        {
            $module = $parameters['module'];
            $redirectionURI = $parameters['current-redirection-uri'];

            $ini = eZINI::instance( 'content.ini' );
            $browseType = 'AddRelatedObjectListToDataType';
            $browseTypeINIVariable = $ini->variable( 'ObjectRelationDataTypeSettings', 'ClassAttributeStartNode' );
            foreach ( (array)$browseTypeINIVariable as $value )
            {
                // An entry without ";type" is skipped, not an undefined offset
                $parts = explode( ';', (string)$value, 2 );
                if ( count( $parts ) < 2 )
                    continue;
                list( $classAttributeID, $type ) = $parts;
                if ( is_numeric( $classAttributeID ) and
                     $classAttributeID == $contentObjectAttribute->attribute( 'contentclassattribute_id' ) and
                     strlen( $type ) > 0 )
                {
                    $browseType = $type;
                    break;
                }
            }

            // Fetch the list of "allowed" classes .
            // A user can select objects of only those allowed classes when browsing.
            $classAttribute = $contentObjectAttribute->attribute( 'contentclass_attribute' );
            $classContent   = $classAttribute->content();
            if ( isset( $classContent['class_constraint_list'] ) )
            {
                $classConstraintList = $classContent['class_constraint_list'];
            }
            else
            {
                $classConstraintList = array();
            }

            $browseParameters = array( 'action_name' => 'AddRelatedObject_' . $contentObjectAttribute->attribute( 'id' ),
                                       'type' =>  $browseType,
                                       'browse_custom_action' => array( 'name' => 'CustomActionButton[' . $contentObjectAttribute->attribute( 'id' ) . '_set_object_relation_list]',
                                                                        'value' => $contentObjectAttribute->attribute( 'id' ) ),
                                       'persistent_data' => array( 'HasObjectInput' => 0 ),
                                       'from_page' => $redirectionURI );
            $base = $parameters['base_name'];
            $nodePlacementName = $base . '_browse_for_object_start_node';
            if ( $http->hasPostVariable( $nodePlacementName ) )
            {
                $nodePlacement = $http->postVariable( $nodePlacementName );
                if ( is_array( $nodePlacement ) && isset( $nodePlacement[$contentObjectAttribute->attribute( 'id' )] ) && is_scalar( $nodePlacement[$contentObjectAttribute->attribute( 'id' )] ) )
                    $browseParameters['start_node'] = eZContentBrowse::nodeAliasID( $nodePlacement[$contentObjectAttribute->attribute( 'id' )] );
            }
            if ( count($classConstraintList) > 0 )
                $browseParameters['class_array'] = $classConstraintList;

            eZContentBrowse::browse( $browseParameters,
                                     $module );
        }
        else if ( $action == 'set_object_relation_list' )
        {
            if ( !$http->hasPostVariable( 'BrowseCancelButton' ) )
            {
                $selectedObjectIDArray = $http->postVariable( "SelectedObjectIDArray" );
                $content = $contentObjectAttribute->content();
                $priority = 0;
                foreach ( self::relationItems( $content ) as $item )
                {
                    if ( isset( $item['priority'] ) && $item['priority'] > $priority )
                        $priority = (int)$item['priority'];
                }
                if( $selectedObjectIDArray !== null )
                {
                    // The browse result is form input: a list of ids, bounded
                    if ( !is_array( $selectedObjectIDArray ) )
                        $selectedObjectIDArray = array( $selectedObjectIDArray );
                    if ( count( $selectedObjectIDArray ) > self::MAX_RELATIONS )
                        $selectedObjectIDArray = array_slice( $selectedObjectIDArray, 0, self::MAX_RELATIONS );
                    if ( !isset( $content['relation_list'] ) || !is_array( $content['relation_list'] ) )
                        $content['relation_list'] = array();
                    $changed = false;
                    foreach ( $selectedObjectIDArray as $objectID )
                    {
                        // Check if the given object ID has a numeric value, if not go to the next object.
                        $objectID = self::objectIDValue( $objectID );
                        if ( $objectID === false )
                        {
                            eZDebug::writeError( "A related object ID is not a positive integer, skipped.", __METHOD__ );

                            continue;
                        }

                        // Here we check if current object is already in the related objects list.
                        // If so, we don't add it again. An object that does not exist or
                        // the editor may not read is not added either.
                        if ( self::hasRelatedObject( $content, $objectID ) || !self::isRelatableObject( $objectID ) )
                            continue;

                        $item = $this->appendObject( $objectID, $priority + 1, $contentObjectAttribute );
                        if ( !$item )
                            continue;
                        ++$priority;
                        $content['relation_list'][] = $item;
                        $changed = true;
                    }
                    // Stored once, not once per added object
                    if ( $changed )
                    {
                        $contentObjectAttribute->setContent( $content );
                        $contentObjectAttribute->store();
                    }
                }
            }
        }
        else
        {
            eZDebug::writeError( "Unknown custom HTTP action: " . $action,
                                 'eZObjectRelationListType' );
        }
    }

    function handleCustomObjectHTTPActions( $http, $attributeDataBaseName,
                                            $customActionAttributeArray, $customActionParameters )
    {
        $contentObjectAttribute = $customActionParameters['contentobject_attribute'];
        $content = $contentObjectAttribute->content();
        foreach( $content['relation_list'] as $relationItem )
        {
            $subObjectVersion = self::itemVersion( $relationItem );
            if ( $relationItem['is_modified'] && $subObjectVersion > 0 )
            {
                $subObjectID = $relationItem['contentobject_id'];

                $attributeBase = $attributeDataBaseName . '_ezorl_edit_object_' . $subObjectID;
                if ( eZContentObject::recursionProtect( $subObjectID ) )
                {
                    if ( isset ( $content['temp'] ) )
                        $object = $content['temp'][$subObjectID]['object'];
                    else
                        $object = eZContentObject::fetch( $subObjectID );
                    if ( $object )
                        $object->handleAllCustomHTTPActions( $attributeBase,
                                                             $customActionAttributeArray,
                                                             $customActionParameters,
                                                             $subObjectVersion );
                }
            }
        }
    }

    /*!
     \static
     \return \c true if the relation item \a $relationItem exist in the content tree.
    */
    static function isItemPublished( $relationItem )
    {
        return isset( $relationItem['node_id'] ) and is_numeric( $relationItem['node_id'] ) and $relationItem['node_id'] > 0;
    }

    /**
     * The version a relation item names, 0 if it names none. Lists written by other systems may hold only the
     * object id and the priority; 0 must not reach eZContentObjectVersion::fetchVersion(), which reads it as
     * the current version.
     *
     * @param array $relationItem
     * @return int
     */
    static function itemVersion( $relationItem )
    {
        $version = isset( $relationItem['contentobject_version'] ) ? $relationItem['contentobject_version'] : 0;
        return is_numeric( $version ) && (int)$version > 0 ? (int)$version : 0;
    }

    /**
     * True if the object is a draft that was never published: its status in the database is draft, it has no
     * location and it is not in the trash. Asks the database, not the relation item, whose values are those of
     * the time the relation was made.
     *
     * @param int $objectID
     * @return bool
     */
    static function isUnfinishedDraft( $objectID )
    {
        $condition = array( 'contentobject_id' => (int)$objectID );
        $row = eZPersistentObject::fetchObject( eZContentObject::definition(), array( 'id', 'status' ), array( 'id' => (int)$objectID ), false );
        return is_array( $row )
            && (int)$row['status'] === eZContentObject::STATUS_DRAFT
            && self::hasNoRow( eZContentObjectTreeNode::definition(), $condition )
            && self::hasNoRow( eZContentObjectTrashNode::definition(), $condition );
    }

    /**
     * Whether the database says that no row fits: false also when it could not be read.
     *
     * @param array $definition of a table with node_id
     * @param array $condition
     * @return bool
     */
    private static function hasNoRow( array $definition, array $condition )
    {
        return array() === eZPersistentObject::rowsOrFalse( function () use ( $definition, $condition )
        {
            return eZPersistentObject::fetchObjectList( $definition, array( 'node_id' ), $condition, null, array( 'offset' => 0, 'length' => 1 ), false );
        } );
    }

    /*!
     \private
     Removes the relation object \a $deletionItem if it is an unfinished draft made in
     the list and owned solely by this version. Content that is or was published, also
     content in the trash, is never removed, nor is anything for an item without a version.
    */
    static function removeRelationObject( $contentObjectAttribute, $deletionItem )
    {
        if ( self::isItemPublished( $deletionItem ) )
        {
            return;
        }

        $hostObject = $contentObjectAttribute->attribute( 'object' );
        if ( !$hostObject || !is_array( $deletionItem ) || empty( $deletionItem['contentobject_id'] ) )
            return;
        $hostObjectID = $hostObject->attribute( 'id' );

        $deletionVersion = self::itemVersion( $deletionItem );
        if ( $deletionVersion === 0 || !self::isUnfinishedDraft( $deletionItem['contentobject_id'] ) )
            return;

        // Do not try removing the object if present in trash
        // Only objects being really orphaned (not even being in trash) should be removed by this method.
        // See issue #019457
        if ( !self::hasNoRow( eZContentObjectTrashNode::definition(), array( "contentobject_id" => $hostObjectID ) ) )
        {
            return;
        }

        $hostObjectVersions = eZPersistentObject::rowsOrFalse( function () use ( $hostObject ) { return $hostObject->versions(); } );
        // not read: another version may have the item
        if ( $hostObjectVersions === false )
            return;
        $isDeletionAllowed = true;

        // check if the relation item to be deleted is unique in the domain of all host-object versions
        foreach ( $hostObjectVersions as $version )
        {
            if ( $isDeletionAllowed and
                 $version->attribute( 'version' ) != $contentObjectAttribute->attribute( 'version' ) )
            {
                $relationAttribute = eZPersistentObject::rowsOrFalse( function () use ( $version, $hostObjectID, $contentObjectAttribute )
                {
                    return eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(),
                                                                null,
                                                                array( 'version' => $version->attribute( 'version' ),
                                                                       'contentobject_id' => $hostObjectID,
                                                                       'contentclassattribute_id' => $contentObjectAttribute->attribute( 'contentclassattribute_id' ) ) );
                } );
                if ( $relationAttribute === false )
                    return;

                if ( count( $relationAttribute ) > 0 )
                {
                    $relationContent = $relationAttribute[0]->content();
                    if ( is_array( $relationContent ) and
                         is_array( $relationContent['relation_list'] ) )
                    {
                        foreach( $relationContent['relation_list'] as $relationItem )
                        {
                            if ( $deletionItem['contentobject_id'] == $relationItem['contentobject_id'] &&
                                 in_array( self::itemVersion( $relationItem ), array( 0, $deletionVersion ), true ) )
                            {
                                $isDeletionAllowed = false;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if ( $isDeletionAllowed )
        {
            $subObjectVersion = eZContentObjectVersion::fetchVersion( $deletionVersion,
                                                                      $deletionItem['contentobject_id'] );
            if ( $subObjectVersion instanceof eZContentObjectVersion )
            {
                $subObjectVersion->removeThis();
            }
            else
            {
                eZDebug::writeError( 'Cleanup of subobject-version failed. Could not fetch object from relation list.\n' .
                                     'Requested subobject id: ' . $deletionItem['contentobject_id'] . '\n' .
                                     'Requested Subobject version: ' . $deletionVersion,
                                     __METHOD__ );
            }
        }
    }


    function createInstance( $class, $priority, $contentObjectAttribute, $nodePlacement = false )
    {
        $currentObject = $contentObjectAttribute->attribute( 'object' );
        $sectionID = $currentObject->attribute( 'section_id' );
        $object = $class->instantiate( false, $sectionID, false, $contentObjectAttribute->attribute( 'language_code' ) );
        if ( !is_numeric( $nodePlacement ) or $nodePlacement <= 0 )
            $nodePlacement = false;
        $object->sync();
        $relationItem = array( 'identifier' => false,
                               'priority' => $priority,
                               'in_trash' => false,
                               'contentobject_id' => $object->attribute( 'id' ),
                               'contentobject_version' => $object->attribute( 'current_version' ),
                               'contentobject_remote_id' => $object->attribute( 'remote_id' ),
                               'node_id' => false,
                               'parent_node_id' => $nodePlacement,
                               'contentclass_id' => $class->attribute( 'id' ),
                               'contentclass_identifier' => $class->attribute( 'identifier' ),
                               'is_modified' => true );
        $relationItem['object'] = $object;
        return $relationItem;
    }

    /**
     * $objectID as an int if it is written like an object id (digits only,
     * positive), else false. is_numeric() let "1.5", "1e3" and "-4" through,
     * and an array reached a string interpolation.
     *
     * @return int|false
     */
    static function objectIDValue( $objectID )
    {
        if ( is_int( $objectID ) )
            $objectID = (string)$objectID;
        if ( !is_string( $objectID ) || !ctype_digit( $objectID ) || strlen( $objectID ) > 10 || (int)$objectID <= 0 )
            return false;
        return (int)$objectID;
    }

    /**
     * True if the relation list of $content already has $objectID.
     */
    static function hasRelatedObject( $content, $objectID )
    {
        foreach ( self::relationItems( $content ) as $item )
        {
            if ( isset( $item['contentobject_id'] ) && (string)$item['contentobject_id'] === (string)$objectID )
                return true;
        }
        return false;
    }

    /**
     * The relation items of another translation, for the relations it has: also of an encrypted list that the current user
     * may not see.
     *
     * @param eZContentObjectAttribute $contentObjectAttribute
     * @return array
     */
    private function storedRelationItems( $contentObjectAttribute )
    {
        if ( class_exists( 'expEncryptionContent' ) && expEncryptionContent::isHidden( $contentObjectAttribute ) )
            return self::relationItems( $this->createObjectContentStructure( self::parseXML( expEncryptionContent::textForKernel( $contentObjectAttribute ) ) ) );
        return self::relationItems( $contentObjectAttribute->value() );
    }

    /**
     * The relation items of $content, a list even when the content is broken.
     */
    static function relationItems( $content )
    {
        if ( !is_array( $content ) || !isset( $content['relation_list'] ) || !is_array( $content['relation_list'] ) )
            return array();
        return array_filter( $content['relation_list'], 'is_array' );
    }

    /**
     * True if an object the editor picked may be added to the relation list:
     * it exists and the current user may read it. A relation already in the
     * list ($content) is kept as it is, readable or not, so the rest of the
     * object can still be edited.
     */
    static function isRelatableObject( $objectID, $content = null )
    {
        if ( $content !== null && self::hasRelatedObject( $content, $objectID ) )
            return true;
        $object = eZContentObject::fetch( $objectID );
        return $object instanceof eZContentObject && $object->canRead();
    }

    /// The most related objects one attribute takes from one form or browse
    const MAX_RELATIONS = 1000;

    /**
     * Generate array with object relation info
     *
     * @param integer $objectID The id of the object to add as relation
     * @param integer $priority The priortity of the relation
     * @param eZContentObjectAttribute $contentObjectAttribute Not used
     * @return array|null A array containing relation information or null if object does not exist
     */
    public function appendObject( $objectID, $priority, $contentObjectAttribute )
    {
        $object = eZContentObject::fetch( $objectID );

        if ( null === $object )
        {
            return;
        }

        $class = $object->attribute( 'content_class' );
        $sectionID = $object->attribute( 'section_id' );
        $relationItem = array( 'identifier' => false,
                               'priority' => $priority,
                               'in_trash' => false,
                               'contentobject_id' => $object->attribute( 'id' ),
                               'contentobject_version' => $object->attribute( 'current_version' ),
                               'contentobject_remote_id' => $object->attribute( 'remote_id' ),
                               'node_id' => $object->attribute( 'main_node_id' ),
                               'parent_node_id' => $object->attribute( 'main_parent_node_id' ),
                               'contentclass_id' => $class->attribute( 'id' ),
                               'contentclass_identifier' => $class->attribute( 'identifier' ),
                               'is_modified' => false );
        $relationItem['object'] = $object;
        return $relationItem;
    }


    function fixRelatedObjectItem ( $contentObjectAttribute, $objectID, $mode )
    {
        switch ( $mode )
        {
            case 'move':
            {
                $this->fixRelationsMove( $objectID, $contentObjectAttribute );
            } break;

            case 'trash':
            {
                $this->fixRelationsTrash( $objectID, $contentObjectAttribute );
            } break;

            case 'restore':
            {
                $this->fixRelationsRestore( $objectID, $contentObjectAttribute );
            } break;

            case 'remove':
            {
                $this->fixRelationsRemove( $objectID, $contentObjectAttribute );
            } break;

            case 'swap':
            {
                $this->fixRelationsSwap( $objectID, $contentObjectAttribute );
            } break;

            default:
            {
                eZDebug::writeWarning( 'Unknown mode: ' . $mode, __METHOD__ );
            } break;
        }
    }

    function fixRelationsMove ( $objectID, $contentObjectAttribute )
    {
        $this->fixRelationsSwap( $objectID, $contentObjectAttribute );
    }

    function fixRelationsTrash ( $objectID, $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->attribute( 'content' );
        foreach ( array_keys( self::relationItems( $content ) ) as $key )
        {
            if ( isset( $content['relation_list'][$key]['contentobject_id'] ) && $content['relation_list'][$key]['contentobject_id'] == $objectID )
            {
                $content['relation_list'][$key]['in_trash'] = true;
                $content['relation_list'][$key]['node_id'] = null;
                $content['relation_list'][$key]['parent_node_id']= null;
            }
        }
        $this->storeObjectAttributeContent( $contentObjectAttribute, $content );
        $contentObjectAttribute->setContent( $content );
        $contentObjectAttribute->storeData();
    }

    function fixRelationsRestore ( $objectID, $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->content();

        foreach ( array_keys( $content['relation_list'] ) as $key )
        {
            if ( $content['relation_list'][$key]['contentobject_id'] == $objectID )
            {
                $priority = $content['relation_list'][$key]['priority'];
                // An object gone meanwhile keeps its item instead of an empty one
                $item = $this->appendObject( $objectID, $priority, $contentObjectAttribute);
                if ( $item )
                    $content['relation_list'][$key] = $item;
            }
        }
        $this->storeObjectAttributeContent( $contentObjectAttribute, $content );
        $contentObjectAttribute->setContent( $content );
        $contentObjectAttribute->storeData();
    }

    function fixRelationsRemove ( $objectID, $contentObjectAttribute )
    {
        $this->removeRelatedObjectItem( $contentObjectAttribute, $objectID );
        $contentObjectAttribute->storeData();
    }

    function fixRelationsSwap ( $objectID, $contentObjectAttribute )
    {
        // content() does not return a reference: =& gave "Only variables should be assigned by reference"
        $content = $contentObjectAttribute->content();

        foreach ( array_keys( $content['relation_list'] ) as $key )
        {
            if ( isset( $content['relation_list'][$key]['contentobject_id'] ) && $content['relation_list'][$key]['contentobject_id'] == $objectID )
            {
                $priority = $content['relation_list'][$key]['priority'];
                // An object gone meanwhile keeps its item instead of an empty one
                $item = $this->appendObject( $objectID, $priority, $contentObjectAttribute );
                if ( $item )
                    $content['relation_list'][$key] = $item;
            }
        }

        $this->storeObjectAttributeContent( $contentObjectAttribute, $content );
        $contentObjectAttribute->setContent( $content );
        $contentObjectAttribute->storeData();
    }


    /*!
     Returns the content.
    */
    function objectAttributeContent( $contentObjectAttribute )
    {
        $xmlText = $contentObjectAttribute->attribute( 'data_text' );
        if ( trim( (string)$xmlText ) == '' )
        {
            $objectAttributeContent = $this->defaultObjectAttributeContent();
            return $objectAttributeContent;
        }
        $doc = $this->parseXML( $xmlText );
        $content = $this->createObjectContentStructure( $doc );

        return $content;
    }

    function classAttributeContent( $classAttribute )
    {
        $xmlText = $classAttribute->attribute( 'data_text5' );
        if ( !is_string( $xmlText ) || trim( $xmlText ) == '' )
        {
            return $this->defaultClassAttributeContent();
        }
        $doc = $this->parseXML( $xmlText );
        return $this->createClassContentStructure( $doc );
    }

    static function parseXML( $xmlText )
    {
        // Broken or empty stored XML gives a document without a root, which
        // the callers read as the default content, and no warnings
        $dom = new DOMDocument( '1.0', 'utf-8' );
        if ( !is_string( $xmlText ) || trim( $xmlText ) === '' )
            return $dom;
        $useErrors = libxml_use_internal_errors( true );
        $dom->loadXML( $xmlText );
        libxml_clear_errors();
        libxml_use_internal_errors( $useErrors );
        return $dom;
    }

    function defaultClassAttributeContent()
    {
        return array( 'object_class' => '',
                      'selection_type' => 0,
                      'type' => 0,
                      'class_constraint_list' => array(),
                      'default_placement' => false );
    }

    function defaultObjectAttributeContent()
    {
        return array( 'relation_list' => array() );
    }

    function createClassContentStructure( $doc )
    {
        $content = $this->defaultClassAttributeContent();
        $root = $doc->documentElement;
        if( $root !== null )
        {
             $objectPlacement = $root->getElementsByTagName( 'contentobject-placement' )->item( 0 );

        if ( $objectPlacement and $objectPlacement->hasAttributes() )
        {
            $nodeID = $objectPlacement->getAttribute( 'node-id' );
            $content['default_placement'] = array( 'node_id' => $nodeID );
        }
        $constraints = $root->getElementsByTagName( 'constraints' )->item( 0 );
        if ( $constraints )
        {
            $allowedClassList = $constraints->getElementsByTagName( 'allowed-class' );
            foreach( $allowedClassList as $allowedClass )
            {
                $content['class_constraint_list'][] = $allowedClass->getAttribute( 'contentclass-identifier' );
            }
        }
        $type = $root->getElementsByTagName( 'type' )->item( 0 );
        if ( $type )
        {
            $content['type'] = $type->getAttribute( 'value' );
        }
        $selectionType = $root->getElementsByTagName( 'selection_type' )->item( 0 );
        if ( $selectionType )
        {
            $content['selection_type'] = $selectionType->getAttribute( 'value' );
        }
        $objectClass = $root->getElementsByTagName( 'object_class' )->item( 0 );
        if ( $objectClass )
        {
            $content['object_class'] = $objectClass->getAttribute( 'value' );
        }
        }
        return $content;
    }

    function createObjectContentStructure( $doc )
    {
        $content = $this->defaultObjectAttributeContent();
        $root = $doc->documentElement;
        if ( !$root )
            return $content;
        $relationList = $root->getElementsByTagName( 'relation-list' )->item( 0 );
        if ( $relationList )
        {
            $contentObjectArrayXMLMap = $this->contentObjectArrayXMLMap();
            $relationItems = $relationList->getElementsByTagName( 'relation-item' );
            foreach ( $relationItems as $relationItem )
            {
                $hash = array();

                foreach ( $contentObjectArrayXMLMap as $attributeXMLName => $attributeKey )
                {
                    $attributeValue = $relationItem->hasAttribute( $attributeXMLName ) ? $relationItem->getAttribute( $attributeXMLName ) : false;
                    $hash[$attributeKey] = $attributeValue;
                }
                $content['relation_list'][] = $hash;
            }
        }
        return $content;
    }

    function customClassAttributeHTTPAction( $http, $action, $classAttribute )
    {
        switch ( $action )
        {
            case 'browse_for_placement':
            {
                $module = $classAttribute->currentModule();
                $customActionName = 'CustomActionButton[' . $classAttribute->attribute( 'id' ) . '_browsed_for_placement]';
                eZContentBrowse::browse( array( 'action_name' => 'SelectObjectRelationListNode',
                                                'content' => array( 'contentclass_id' => $classAttribute->attribute( 'contentclass_id' ),
                                                                    'contentclass_attribute_id' => $classAttribute->attribute( 'id' ),
                                                                    'contentclass_version' => $classAttribute->attribute( 'version' ),
                                                                    'contentclass_attribute_identifier' => $classAttribute->attribute( 'identifier' ) ),
                                                'persistent_data' => array( $customActionName => '',
                                                                            'ContentClassHasInput' => false ),
                                                'description_template' => 'design:class/datatype/browse_objectrelationlist_placement.tpl',
                                                'from_page' => $module->currentRedirectionURI() ),
                                         $module );
            } break;
            case 'browsed_for_placement':
            {
                $nodeSelection = eZContentBrowse::result( 'SelectObjectRelationListNode' );
                if ( $nodeSelection and count( $nodeSelection ) > 0 )
                {
                    $nodeID = $nodeSelection[0];
                    $content = $classAttribute->content();
                    $content['default_placement'] = array( 'node_id' => $nodeID );
                    $classAttribute->setContent( $content );
                }
            } break;
            case 'disable_placement':
            {
                $content = $classAttribute->content();
                $content['default_placement'] = false;
                $classAttribute->setContent( $content );
            } break;
            default:
            {
                eZDebug::writeError( "Unknown objectrelationlist action '$action'", __METHOD__ );
            } break;
        }
    }

    /*!
     Returns the meta data used for storing search indexes.
    */
    function metaData( $contentObjectAttribute )
    {
        $metaDataArray = $attributes = array();
        $content = $contentObjectAttribute->content();
        $language = $contentObjectAttribute->attribute( 'language_code' );
        foreach( $content['relation_list'] as $relationItem )
        {
            $subObjectID = $relationItem['contentobject_id'];
            if ( !$subObjectID )
                continue;

            if ( isset( $content['temp'][$subObjectID]['attributes'] ) )
                $attributes = $content['temp'][$subObjectID]['attributes'];
            else
            {
                $subObjectVersionNum = $relationItem['contentobject_version'];
                $subObject = eZContentObject::fetch( $subObjectID );

                if ( !$subObject )
                {
                    continue;
                }

                // Using last version of object (version inside xml data is the original version)
                $subCurrentVersionObject = $subObject->currentVersion();
                if( $subCurrentVersionObject instanceof eZContentObjectVersion )
                {
                    $subObjectVersionNum = $subCurrentVersionObject->attribute( 'version' );
                }
                $attributes = $subObject->contentObjectAttributes( true, $subObjectVersionNum, $language );
            }

            $attributeMetaDataArray = eZContentObjectAttribute::metaDataArray( $attributes, true );
            $metaDataArray = array_merge( $metaDataArray, $attributeMetaDataArray );
        }

        return $metaDataArray;
    }

    /*!
     \return string representation of an contentobjectattribute data for simplified export

    */
    function toString( $contentObjectAttribute )
    {
        $objectAttributeContent = $contentObjectAttribute->attribute( 'content' );
        $objectIDList = array();
        foreach( $objectAttributeContent['relation_list'] as $objectInfo )
        {
            $objectIDList[] = $objectInfo['contentobject_id'];
        }
        return implode( '-', $objectIDList );
    }

    function fromString( $contentObjectAttribute, $string )
    {
        $objectIDList = $string === '' || !is_scalar( $string ) ? array() : explode( '-', (string)$string );

        $content = $this->defaultObjectAttributeContent();
        $priority = 0;
        foreach( $objectIDList as $objectID )
        {
            // Digits only, each object once (fetch() of "1.5" or "abc" is no relation)
            $objectID = self::objectIDValue( trim( $objectID ) );
            $item = $objectID !== false && !self::hasRelatedObject( $content, $objectID ) ? $this->appendObject( $objectID, $priority + 1, $contentObjectAttribute ) : null;
            if ( $item )
            {
                ++$priority;
                $content['relation_list'][] = $item;
            }
            else if ( $objectID === false || !self::hasRelatedObject( $content, $objectID ) )
            {
                eZDebug::writeWarning( "Can not create relation because object is missing or the id is not valid", __METHOD__ );
            }
        }
        $contentObjectAttribute->setContent( $content );
        return true;
    }

    function hasObjectAttributeContent( $contentObjectAttribute )
    {
        $content = $contentObjectAttribute->content();
        return count( $content['relation_list'] ) > 0;
    }

    function isIndexable()
    {
        return true;
    }

    /*!
     Returns the content of the string for use as a title,
     for simplicity this is the name of the first object referenced or false.
    */
    function title( $contentObjectAttribute, $name = null )
    {
        $objectAttributeContent = $this->objectAttributeContent( $contentObjectAttribute );

        if ( count( $objectAttributeContent['relation_list'] ) > 0 )
        {
            $target = $objectAttributeContent['relation_list'][0];
            // The first related object may have been removed meanwhile
            $targetObject = !empty( $target['contentobject_id'] ) ? eZContentObject::fetch( $target['contentobject_id'] ) : null;
            if ( !$targetObject )
                return false;
            $attributeLanguage = $contentObjectAttribute->attribute( 'language_code' );
            $targetObjectName = $targetObject->name( false, $attributeLanguage );
            return $targetObjectName;
        }
        else
        {
            return false;
        }
    }

    function serializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        $dom = $attributeParametersNode->ownerDocument;
        $content = $classAttribute->content();
        if ( $content['default_placement'] )
        {
            $defaultPlacementNode = $dom->createElement( 'default-placement' );
            $defaultPlacementNode->setAttribute( 'node-id', $content['default_placement']['node_id'] );
            $attributeParametersNode->appendChild( $defaultPlacementNode );
        }

        $type = is_numeric( $content['type'] ) ? $content['type'] : '0';
        $typeNode = $dom->createElement( 'type' );
        $typeNode->appendChild( $dom->createTextNode( $type ) );
        $attributeParametersNode->appendChild( $typeNode );

        $classConstraintsNode = $dom->createElement( 'class-constraints' );
        $attributeParametersNode->appendChild( $classConstraintsNode );
        foreach ( $content['class_constraint_list'] as $classConstraint )
        {
            $classConstraintIdentifier = $classConstraint;
            $classConstraintNode = $dom->createElement( 'class-constraint' );
            $classConstraintNode->setAttribute( 'class-identifier', $classConstraintIdentifier );
            $classConstraintsNode->appendChild( $classConstraintNode );
        }

        if ( isset( $content['selection_type'] ) && is_numeric( $content['selection_type'] ) )
        {
            $selectionTypeNode = $dom->createElement( 'selection-type' );
            $selectionTypeNode->appendChild( $dom->createTextNode( $content['selection_type'] ) );
            $attributeParametersNode->appendChild( $selectionTypeNode );
        }

        if ( isset( $content['object_class'] ) && is_numeric( $content['object_class'] ) )
        {
            $objectClassNode = $dom->createElement( 'object-class' );
            $objectClassNode->appendChild( $dom->createTextNode( $content['object_class'] ) );
            $attributeParametersNode->appendChild( $objectClassNode );
        }
    }

    function unserializeContentClassAttribute( $classAttribute, $attributeNode, $attributeParametersNode )
    {
        $content = $classAttribute->content();
        $defaultPlacementNode = $attributeParametersNode->getElementsByTagName( 'default-placement' )->item( 0 );
        $content['default_placement'] = false;

        if ( $defaultPlacementNode )
        {
            $content['default_placement'] = array( 'node_id' => $defaultPlacementNode->getAttribute( 'node-id' ) );
        }
        // A package without <type> or <class-constraints> gets the defaults
        $typeNode = $attributeParametersNode->getElementsByTagName( 'type' )->item( 0 );
        $content['type'] = $typeNode ? $typeNode->textContent : 0;
        $classConstraintsNode = $attributeParametersNode->getElementsByTagName( 'class-constraints' )->item( 0 );
        $classConstraintList = $classConstraintsNode ? $classConstraintsNode->getElementsByTagName( 'class-constraint' ) : array();
        $content['class_constraint_list'] = array();
        foreach ( $classConstraintList as $classConstraintNode )
        {
            $classIdentifier = $classConstraintNode->getAttribute( 'class-identifier' );
            $content['class_constraint_list'][] = $classIdentifier;
        }

        $objectClassNode = $attributeParametersNode->getElementsByTagName( 'object-class' )->item( 0 );
        if ( $objectClassNode )
        {
            $content['object_class'] = $objectClassNode->textContent;
        }

        $selectionTypeNode = $attributeParametersNode->getElementsByTagName( 'selection-type' )->item( 0 );
        if ( $selectionTypeNode )
        {
            $content['selection_type'] = $selectionTypeNode->textContent;
        }

        $classAttribute->setContent( $content );
        $this->storeClassAttributeContent( $classAttribute, $content );
    }

    /*!
     For each relation export its priority and content object remote_id, like this:
      <related-objects>
        <relation-list>
          <relation-item priority="1"
                         contentobject-remote-id="faaeb9be3bd98ed09f606fc16d144eca" />
          <relation-item priority="2"
                         contentobject-remote-id="1bb4fe25487f05527efa8bfd394cecc7" />
        </relation-list>
     To do this we fetch content XML and strip all the relation attributes except of "priority" from there,
     and add "contentobject-remote-id" attribute.
    */
    function serializeContentObjectAttribute( $package, $objectAttribute )
    {
        $node = $this->createContentObjectAttributeDOMNode( $objectAttribute );

        eZDebug::writeDebug( $objectAttribute->attribute( 'data_text' ), 'xml string from data_text field' );
        // Empty (not only null) or broken data_text is exported as an empty list:
        // loadXML( '' ) throws in PHP 8 and a failed parse has no root to import
        $dom = $this->parseXML( $objectAttribute->attribute( 'data_text' ) );
        if ( !$dom->documentElement )
        {
            $content = array( 'relation_list' => array() );
            $dom = $this->createObjectDOMDocument( $content );
        }
        $rootNode = $dom->documentElement;
        $relationList = $rootNode->getElementsByTagName( 'relation-list' )->item( 0 );
        if ( $relationList )
        {
            $relationItems = $relationList->getElementsByTagName( 'relation-item' );
            for ( $i = 0; $i < $relationItems->length; $i++ )
            {
                $relationItem = $relationItems->item( $i );
                // Add related object remote id as attribute to the relation item.
                $relatedObjectID = $relationItem->getAttribute( 'contentobject-id' );
                $relatedObject = $relatedObjectID ? eZContentObject::fetch( $relatedObjectID ) : null;
                if ( !$relatedObject )
                    continue;
                $relatedObjectRemoteID = $relatedObject->attribute( 'remote_id' );
                $relationItem->setAttribute( 'contentobject-remote-id', $relatedObjectRemoteID );

                $attributes = $relationItem->attributes;
                // Remove all other relation item attributes except of "priority".
                // This loop intentionally starts with the last attribute, otherwise you will get unexpected results
                for ( $j = $attributes->length - 1; $j >= 0; $j-- )
                {
                    $attribute = $attributes->item( $j );
                    $attrName = $attribute->localName;

                    eZDebug::writeDebug( $attrName );
                    if ( $attrName != 'priority' && $attrName != 'contentobject-remote-id' )
                    {
                        $success = $relationItem->removeAttribute( $attribute->localName );
                        if ( !$success )
                        {
                            eZDebug::writeError( 'failed removing attribute ' . $attrName . ' from relation-item element' );
                        }
                    }
                }
            }
        }

        eZDebug::writeDebug( $dom->saveXML(), 'old xml doc' );

        $importedRootNode = $node->ownerDocument->importNode( $rootNode, true );
        $node->appendChild( $importedRootNode );

        return $node;
    }

    function unserializeContentObjectAttribute( $package, $objectAttribute, $attributeNode )
    {
        $rootNode = $attributeNode->getElementsByTagName( 'related-objects' )->item( 0 );
        $xmlString = $rootNode ? $rootNode->ownerDocument->saveXML( $rootNode ) : '';
        $objectAttribute->setAttribute( 'data_text', $xmlString );
    }

    function postUnserializeContentObjectAttribute( $package, $objectAttribute )
    {
        $xmlString = $objectAttribute->attribute( 'data_text' );
        $doc = $this->parseXML( $xmlString );
        $rootNode = $doc->documentElement;
        if ( !$rootNode )
            return false;

        $relationList = $rootNode->getElementsByTagName( 'relation-list' )->item( 0 );
        if ( !$relationList )
            return false;

        $relationItems = $relationList->getElementsByTagName( 'relation-item' );
        for ( $i = $relationItems->length - 1; $i >= 0; $i-- )
        {
            $relationItem = $relationItems->item( $i );
            $relatedObjectRemoteID = $relationItem->getAttribute( 'contentobject-remote-id' );
            $object = eZContentObject::fetchByRemoteID( $relatedObjectRemoteID );

            if ( $object === null )
            {
                eZDebug::writeWarning( "Object with remote id '$relatedObjectRemoteID' not found: removing the link.", __METHOD__ );
                $relationItem->parentNode->removeChild( $relationItem );
                continue;
            }

            $relationItem->setAttribute( 'contentobject-id',        $object->attribute( 'id' ) );
            $relationItem->setAttribute( 'contentobject-version',   $object->attribute( 'current_version' ) );
            $relationItem->setAttribute( 'node-id',                 $object->attribute( 'main_node_id' ) );
            $relationItem->setAttribute( 'parent-node-id',          $object->attribute( 'main_parent_node_id' ) );
            $relationItem->setAttribute( 'contentclass-id',         $object->attribute( 'contentclass_id' ) );
            $relationItem->setAttribute( 'contentclass-identifier', $object->attribute( 'class_identifier' ) );
        }

        $newXmlString = $doc->saveXML( $rootNode );

        $objectAttribute->setAttribute( 'data_text', $newXmlString );
        return true;
    }

    /*!
     Removes objects with given ID from the relations list
    */
    function removeRelatedObjectItem( $contentObjectAttribute, $objectID )
    {
        $xmlText = $contentObjectAttribute->attribute( 'data_text' );
        if ( trim( (string)$xmlText ) == '' ) return;

        $doc = $this->parseXML( $xmlText );

        $return = false;
        $root = $doc->documentElement;
        // Broken stored XML: nothing to remove, and nothing is written back
        if ( !$root )
            return false;
        $relationList = $root->getElementsByTagName( 'relation-list' )->item( 0 );
        if ( $relationList )
        {
            // Collected first: removing from the live node list while iterating
            // it skipped the item after a removed one, so a second relation to
            // the same object stayed
            $remove = array();
            foreach( $relationList->getElementsByTagName( 'relation-item' ) as $relationItem )
            {
                if ( $relationItem->getAttribute( 'contentobject-id' ) == $objectID )
                    $remove[] = $relationItem;
            }
            foreach ( $remove as $relationItem )
            {
                $relationItem->parentNode->removeChild( $relationItem );
                $return = true;
            }
        }
        $this->storeObjectDOMDocument( $doc, $contentObjectAttribute );
        return $return;
    }

    function supportsBatchInitializeObjectAttribute()
    {
        return true;
    }

    /// \privatesection
}

eZDataType::register( eZObjectRelationListType::DATA_TYPE_STRING, "eZObjectRelationListType" );

?>
