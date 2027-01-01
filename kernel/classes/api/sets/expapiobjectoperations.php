<?php
/**
 * The set objects (doc/eng-us/headless/objects.md): what a front end or an editor tool reads around a content object
 * beside its fields: its relations both ways, its states, the sections, and the trash.
 *
 *   GET /api/content/v1/objects/relations/{objectId}   objectsRelations   related objects, outgoing and reverse, with the kind of relation
 *   GET /api/content/v1/objects/states/{objectId}      objectsStates      the object's state in each state group
 *   GET /api/content/v1/objects/sections               objectsSections    the sections (section/view)
 *   GET /api/content/v1/objects/trash                  objectsTrash       the trash (content/restore), newest first
 *
 * And the changes the administration makes outside the edit form, each running the page's own code
 * (expContentObjectActions, Exponential\Service\Trash), so a fix in one is a fix in both:
 *
 *   PUT  /api/content/v1/objects/states/{objectId}             objectsStatesSet        states, as state/assign (state/assign)
 *   POST /api/content/v1/objects/sections/{sectionId}/assign   objectsSectionsAssign   a section for an item and below, as section/assign
 *   POST /api/content/v1/objects/trash/{objectId}/restore      objectsTrashRestore     back from the trash, as content/restore
 *   POST /api/content/v1/objects/trash/purge                   objectsTrashPurge       purge trashed objects, as the trash's Remove (content/cleantrash)
 *   POST /api/content/v1/objects/relations/{objectId}/drafts/{version}/add      objectsRelationsAdd     related objects on the requester's own draft, as the edit form
 *   POST /api/content/v1/objects/relations/{objectId}/drafts/{version}/remove   objectsRelationsRemove  and taken off it again
 *
 * The GraphQL API keeps its own mutations (restoreContent, assignSection, setObjectStates), which belong to the content
 * API and its class rules. A relation is answered only when the requester may read the object at its other end, and
 * the relations and states of an object only to readers of the object.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiObjectOperations implements expApiOperationProvider
{
    /** The kinds of a relation by its bit in ezcontentobject_link.relation_type */
    const KINDS = array( 1 => 'common', 2 => 'embed', 4 => 'link', 8 => 'attribute' );

    /** The scopes of a section assignment (eZSection::SCOPE_*) */
    const SECTION_SCOPES = array( 'subtree', 'inherited', 'object' );

    /** The most objects one objects.trash.purge takes */
    const PURGE_MAX = 100;

    /** The most objects one objects.relations.add or .remove takes */
    const RELATIONS_MAX = 50;

    /** ezcontentobject_version.status of a draft and of an internal draft */
    const DRAFT_STATUSES = array( 0, 5 );

    public function set()
    {
        return 'objects';
    }

    public function description()
    {
        return 'Around a content object: relations both ways, states, sections and the trash.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $object = array( 'objectId' => $int, 'mainNodeId' => $nullableInt, 'name' => $string, 'classIdentifier' => $string );
        $status = array( 'type' => 'string', 'enum' => array( 'done', 'waiting', 'cancelled' ),
                         'description' => 'done; waiting: a workflow of the operation holds it (approval, a later time); cancelled: a workflow refused it.' );
        return array(
            'ObjectsRelation' => array( 'type' => 'object', 'required' => array_merge( array_keys( $object ), array( 'direction', 'kinds', 'attribute' ) ),
                                        'properties' => $object + array(
                                            'direction' => array( 'type' => 'string', 'enum' => array( 'out', 'in' ),
                                                                  'description' => 'out: this object relates to it; in: it relates to this object.' ),
                                            'kinds' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => array_values( self::KINDS ) ) ),
                                            'attribute' => array( 'type' => array( 'string', 'null' ), 'description' => 'The attribute of an attribute relation (on the relating object).' ) ) ),
            'ObjectsRelations' => array( 'type' => 'object', 'required' => array( 'objectId', 'items' ),
                                         'properties' => array( 'objectId' => $int, 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsRelation' ) ) ) ),
            'ObjectsState' => array( 'type' => 'object', 'required' => array( 'group', 'state', 'name' ),
                                     'properties' => array( 'group' => $string, 'state' => $string, 'name' => $string ) ),
            'ObjectsStates' => array( 'type' => 'object', 'required' => array( 'objectId', 'items' ),
                                      'properties' => array( 'objectId' => $int, 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsState' ) ) ) ),
            'ObjectsSection' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'identifier' ),
                                       'properties' => array( 'id' => $int, 'name' => $string, 'identifier' => $string ) ),
            'ObjectsSections' => array( 'type' => 'object', 'required' => array( 'items' ),
                                        'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsSection' ) ) ) ),
            'ObjectsTrashItem' => array( 'type' => 'object', 'required' => array_merge( array_keys( $object ), array( 'nodeId', 'trashed', 'originalParentNodeId', 'originalPath' ) ),
                                         'properties' => $object + array( 'nodeId' => $int, 'trashed' => array( 'type' => array( 'string', 'null' ) ),
                                                                          'originalParentNodeId' => $nullableInt,
                                                                          'originalPath' => array( 'type' => 'string', 'description' => 'Where it was: the path of its parent then.' ) ) ),
            'ObjectsStatesSet' => array( 'type' => 'object', 'required' => array( 'objectId', 'status', 'items' ),
                                         'properties' => array( 'objectId' => $int, 'status' => $status,
                                                                'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsState' ),
                                                                                  'description' => 'The states after the change.' ) ) ),
            'ObjectsSectionAssigned' => array( 'type' => 'object', 'required' => array( 'sectionId', 'nodeId', 'objectId', 'scope' ),
                                               'properties' => array( 'sectionId' => $int, 'nodeId' => $int, 'objectId' => $int,
                                                                      'scope' => array( 'type' => 'string', 'enum' => self::SECTION_SCOPES ) ) ),
            'ObjectsRestored' => array( 'type' => 'object', 'required' => array( 'objectId', 'status', 'mainNodeId' ),
                                        'properties' => array( 'objectId' => $int, 'status' => $status, 'mainNodeId' => $nullableInt ) ),
            'ObjectsPurged' => array( 'type' => 'object', 'required' => array( 'purged', 'skipped' ),
                                      'properties' => array( 'purged' => array( 'type' => 'integer', 'description' => 'Objects purged for good.' ),
                                                             'skipped' => array( 'type' => 'array', 'items' => $int, 'description' => 'Ids that are not in the trash: untouched.' ) ) ),
            'ObjectsDraftRelations' => array( 'type' => 'object', 'required' => array( 'objectId', 'version', 'changed', 'skipped', 'items' ),
                                              'properties' => array( 'objectId' => $int, 'version' => $int,
                                                                     'changed' => array( 'type' => 'array', 'items' => $int, 'description' => 'The ids added or removed.' ),
                                                                     'skipped' => array( 'type' => 'array', 'items' => $int,
                                                                                         'description' => 'Ids left as they were: the object itself, a relation the draft has already (add), or one it does not have (remove).' ),
                                                                     'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsRelation' ),
                                                                                       'description' => 'The draft\'s relations after the change (out), those the requester may read.' ) ) ),
            'ObjectsTrash' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                     'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                            'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsTrashItem' ) ) ) ),
        );
    }

    public function operations()
    {
        $objectId = array( 'type' => 'integer', 'minimum' => 1 );
        $draftRelations = array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId', 'version', 'objectIds' ), 'properties' => array(
            'objectId' => $objectId, 'version' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'A draft of the requester (editorial.drafts.create).' ),
            'objectIds' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => self::RELATIONS_MAX, 'uniqueItems' => true, 'items' => $objectId ) ) );
        return array(
            array( 'id' => 'objects.relations', 'http' => array( 'GET', '/relations/{objectId}' ),
                   'summary' => 'The objects related to an object, outgoing and reverse, with the kind of relation (common, embed, link, attribute).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId' ), 'properties' => array(
                       'objectId' => $objectId,
                       'direction' => array( 'type' => 'string', 'enum' => array( 'out', 'in', 'both' ), 'default' => 'both' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsRelations' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'relations' ) ),
            array( 'id' => 'objects.states', 'http' => array( 'GET', '/states/{objectId}' ), 'summary' => 'The object\'s state in each state group.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId' ), 'properties' => array( 'objectId' => $objectId ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsStates' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'states' ) ),
            array( 'id' => 'objects.sections', 'http' => array( 'GET', '/sections' ), 'summary' => 'The sections of the installation.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsSections' ), 'policy' => array( 'section', 'view' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'sections' ) ),
            array( 'id' => 'objects.trash', 'http' => array( 'GET', '/trash' ), 'summary' => 'The trash, newest first, by words in the name.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'q' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 100 ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsTrash' ), 'policy' => array( 'content', 'restore' ), 'internal' => true,
                   'handler' => array( __CLASS__, 'trash' ) ),
            array( 'id' => 'objects.states.set', 'kind' => 'mutation', 'http' => array( 'PUT', '/states/{objectId}' ),
                   'summary' => 'Sets states of an object as the page state/assign does: group/state identifiers, one per group, each one the requester may assign.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId', 'states' ), 'properties' => array(
                       'objectId' => $objectId,
                       'states' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 20, 'uniqueItems' => true,
                                          'items' => array( 'type' => 'string', 'pattern' => '^[a-zA-Z0-9_-]+/[a-zA-Z0-9_-]+$' ), 'description' => 'group/state, as objects.states answers them.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsStatesSet' ), 'policy' => array( 'state', 'assign' ), 'internal' => true, 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 422 => array( 'invalid' ) ), 'handler' => array( __CLASS__, 'setStates' ) ),
            array( 'id' => 'objects.sections.assign', 'kind' => 'mutation', 'http' => array( 'POST', '/sections/{sectionId}/assign' ),
                   'summary' => 'Gives a section to the object of a node and, by scope, the objects below it, as the page section/assign does.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'sectionId', 'nodeId' ), 'properties' => array(
                       'sectionId' => array( 'type' => 'integer', 'minimum' => 1 ), 'nodeId' => array( 'type' => 'integer', 'minimum' => 1 ),
                       'scope' => array( 'type' => 'string', 'enum' => self::SECTION_SCOPES, 'default' => 'subtree',
                                         'description' => 'subtree: everything below; inherited: below, where it has the section of the node; object: the node\'s object only.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsSectionAssigned' ), 'policy' => array( 'section', 'assign' ), 'internal' => true, 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'use_content_job' ) ),
                   'handler' => array( __CLASS__, 'assignSection' ) ),
            array( 'id' => 'objects.trash.restore', 'kind' => 'mutation', 'http' => array( 'POST', '/trash/{objectId}/restore' ),
                   'summary' => 'Restores an object of the trash below its original parent, or below parentNodeId, as the page content/restore does.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectId' ), 'properties' => array(
                       'objectId' => $objectId,
                       'parentNodeId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Below this node instead of the original parent (needed when that is gone).' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsRestored' ), 'policy' => array( 'content', 'restore' ), 'internal' => true, 'scope' => 'publish',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'original_location_gone' ) ),
                   'handler' => array( __CLASS__, 'restore' ) ),
            array( 'id' => 'objects.trash.purge', 'kind' => 'mutation', 'http' => array( 'POST', '/trash/purge' ),
                   'summary' => 'Purges objects of the trash for good, as Remove on the trash page does; an id not in the trash is skipped, never touched.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'objectIds' ), 'properties' => array(
                       'objectIds' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => self::PURGE_MAX, 'uniqueItems' => true, 'items' => $objectId ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ObjectsPurged' ), 'policy' => array( 'content', 'cleantrash' ), 'internal' => true, 'scope' => 'remove',
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'purge' ) ),
            array( 'id' => 'objects.relations.add', 'kind' => 'mutation', 'http' => array( 'POST', '/relations/{objectId}/drafts/{version}/add' ),
                   'summary' => 'Relates objects to the requester\'s own draft (common relations), as Add related objects of the edit form; the object itself and relations it has already are skipped.',
                   'input' => $draftRelations, 'output' => array( '$ref' => '#/components/schemas/ObjectsDraftRelations' ), 'policy' => array( 'content', 'edit' ),
                   'internal' => true, 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_a_draft' ) ),
                   'handler' => array( __CLASS__, 'addRelations' ) ),
            array( 'id' => 'objects.relations.remove', 'kind' => 'mutation', 'http' => array( 'POST', '/relations/{objectId}/drafts/{version}/remove' ),
                   'summary' => 'Takes common relations off the requester\'s own draft, as Remove of the edit form\'s related objects; relations from the fields (embed, link, attribute) stay.',
                   'input' => $draftRelations, 'output' => array( '$ref' => '#/components/schemas/ObjectsDraftRelations' ), 'policy' => array( 'content', 'edit' ),
                   'internal' => true, 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_a_draft' ) ),
                   'handler' => array( __CLASS__, 'removeRelations' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The kinds of a relation type bit field (pure).
     *
     * @return string[]
     */
    public static function kinds( $relationType )
    {
        $kinds = array();
        foreach ( self::KINDS as $bit => $name )
            if ( (int)$relationType & $bit )
                $kinds[] = $name;
        return $kinds;
    }

    /**
     * Merges link rows into one relation per object and direction (pure).
     *
     * @param array[] $rows other (object id), type (bits), attribute (identifier or null)
     * @return array other => array( kinds, attribute )
     */
    public static function merge( array $rows )
    {
        $out = array();
        foreach ( $rows as $row )
        {
            $other = (int)$row['other'];
            if ( !isset( $out[$other] ) )
                $out[$other] = array( 'kinds' => array(), 'attribute' => null );
            $out[$other]['kinds'] = array_values( array_unique( array_merge( $out[$other]['kinds'], self::kinds( $row['type'] ) ) ) );
            if ( $row['attribute'] !== null && $row['attribute'] !== '' && $out[$other]['attribute'] === null )
                $out[$other]['attribute'] = (string)$row['attribute'];
        }
        return $out;
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @return eZContentObject a published object the requester may read, 404 otherwise
     */
    protected static function readable( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( !$object instanceof eZContentObject || (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no object ' . (int)$objectId . '.' );
        return $object;
    }

    protected static function objectFields( eZContentObject $object )
    {
        $main = (int)$object->attribute( 'main_node_id' );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'mainNodeId' => $main > 0 ? $main : null, 'name' => (string)$object->attribute( 'name' ),
                      'classIdentifier' => (string)$object->attribute( 'class_identifier' ) );
    }

    /**
     * @return array[] the link rows of one direction: other, type, attribute
     */
    protected static function links( eZContentObject $object, $direction, $version = null )
    {
        $db = eZDB::instance();
        $id = (int)$object->attribute( 'id' );
        if ( $direction === 'out' )
            $sql = 'SELECT l.to_contentobject_id AS other, l.relation_type AS type, l.contentclassattribute_id AS attribute_id
                    FROM ezcontentobject_link l WHERE l.from_contentobject_id=' . $id . ' AND l.from_contentobject_version='
                 . (int)( $version !== null ? $version : $object->attribute( 'current_version' ) );
        else
            $sql = 'SELECT l.from_contentobject_id AS other, l.relation_type AS type, l.contentclassattribute_id AS attribute_id
                    FROM ezcontentobject_link l, ezcontentobject o
                    WHERE l.to_contentobject_id=' . $id . ' AND o.id=l.from_contentobject_id AND l.from_contentobject_version=o.current_version';
        $rows = array();
        foreach ( (array)$db->arrayQuery( $sql ) as $row )
        {
            $attribute = null;
            if ( (int)$row['attribute_id'] > 0 )
            {
                $classAttribute = eZContentClassAttribute::fetch( (int)$row['attribute_id'] );
                $attribute = $classAttribute ? (string)$classAttribute->attribute( 'identifier' ) : null;
            }
            $rows[] = array( 'other' => (int)$row['other'], 'type' => (int)$row['type'], 'attribute' => $attribute );
        }
        return $rows;
    }

    public static function relations( array $input, expApiOperationCall $call )
    {
        $object = self::readable( $input['objectId'] );
        $direction = isset( $input['direction'] ) ? (string)$input['direction'] : 'both';
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $call->addTags( array( 'c' . (int)$object->attribute( 'id' ) ) );
        $items = array();
        foreach ( $direction === 'both' ? array( 'out', 'in' ) : array( $direction ) as $way )
        {
            foreach ( self::merge( self::links( $object, $way ) ) as $otherId => $relation )
            {
                if ( count( $items ) >= $limit )
                    break 2;
                $other = eZContentObject::fetch( $otherId );
                if ( !$other instanceof eZContentObject || (int)$other->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$other->canRead() )
                    continue;
                $items[] = self::objectFields( $other ) + array( 'direction' => $way, 'kinds' => $relation['kinds'], 'attribute' => $relation['attribute'] );
                $call->addTags( array( 'c' . $otherId ) );
            }
        }
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'items' => $items );
    }

    public static function states( array $input, expApiOperationCall $call )
    {
        $object = self::readable( $input['objectId'] );
        $call->addTags( array( 'c' . (int)$object->attribute( 'id' ) ) );
        $items = array();
        foreach ( (array)$object->attribute( 'state_id_array' ) as $stateId )
        {
            $state = eZContentObjectState::fetchById( (int)$stateId );
            if ( !$state instanceof eZContentObjectState )
                continue;
            $group = $state->group();
            $translation = $state->currentTranslation();
            $items[] = array( 'group' => $group ? (string)$group->attribute( 'identifier' ) : '', 'state' => (string)$state->attribute( 'identifier' ),
                              'name' => $translation ? (string)$translation->attribute( 'name' ) : (string)$state->attribute( 'identifier' ) );
        }
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'items' => $items );
    }

    public static function sections( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)eZSection::fetchList() as $section )
            $items[] = array( 'id' => (int)$section->attribute( 'id' ), 'name' => (string)$section->attribute( 'name' ), 'identifier' => (string)$section->attribute( 'identifier' ) );
        return array( 'items' => $items );
    }

    public static function trash( array $input, expApiOperationCall $call )
    {
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $params = array( 'Offset' => $offset, 'Limit' => $limit, 'SortBy' => array( array( 'trashed', false ) ), 'AsObject' => true );
        if ( isset( $input['q'] ) )
            $params['ObjectNameFilter'] = (string)$input['q'];
        $items = array();
        foreach ( (array)eZContentObjectTrashNode::trashList( $params ) as $node )
        {
            $object = $node->attribute( 'object' );
            if ( !$object instanceof eZContentObject )
                continue;
            $parent = $node->originalParent();
            $trashed = (int)$node->attribute( 'trashed' );
            $items[] = self::objectFields( $object ) + array( 'nodeId' => (int)$node->attribute( 'node_id' ), 'trashed' => $trashed > 0 ? gmdate( 'c', $trashed ) : null,
                                                              'originalParentNodeId' => $parent ? (int)$parent->attribute( 'node_id' ) : null,
                                                              'originalPath' => (string)$node->originalParentPathIdentificationString() );
        }
        $countParams = isset( $params['ObjectNameFilter'] ) ? array( 'ObjectNameFilter' => $params['ObjectNameFilter'] ) : false;
        return array( 'total' => (int)eZContentObjectTrashNode::trashListCount( $countParams ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    // ------------------------------------------------------------------ changes (the pages' code)

    /**
     * The status of a change from the result of a kernel operation (pure).
     *
     * @param array|null $result
     * @return string done, waiting or cancelled
     */
    public static function operationStatus( $result )
    {
        if ( !is_array( $result ) || !isset( $result['status'] ) )
            return 'done';
        switch ( (int)$result['status'] )
        {
            case eZModuleOperationInfo::STATUS_CANCELLED:
                return 'cancelled';
            case eZModuleOperationInfo::STATUS_HALTED:
            case eZModuleOperationInfo::STATUS_REPEAT:
            case eZModuleOperationInfo::STATUS_QUEUED:
                return 'waiting';
        }
        return 'done';
    }

    protected static function actions()
    {
        if ( !class_exists( 'expContentObjectActions' ) )
            require_once 'kernel/classes/expcontentobjectactions.php';
    }

    public static function setStates( array $input, expApiOperationCall $call )
    {
        $object = self::readable( $input['objectId'] );
        $ids = array();
        foreach ( $input['states'] as $name )
        {
            list( $groupName, $stateName ) = explode( '/', (string)$name, 2 );
            $group = eZContentObjectStateGroup::fetchByIdentifier( $groupName );
            $state = $group instanceof eZContentObjectStateGroup ? $group->stateByIdentifier( $stateName ) : null;
            if ( !$state instanceof eZContentObjectState )
                throw new expApiProblem( 422, 'There is no object state ' . $name . '.' );
            $groupId = (int)$group->attribute( 'id' );
            if ( isset( $ids[$groupId] ) )
                throw new expApiProblem( 422, 'One state per group: ' . $groupName . ' is named twice.' );
            $ids[$groupId] = (int)$state->attribute( 'id' );
        }
        // the states the requester may give this object (state/assign with its limitations), as the page offers them
        $allowed = array_map( 'intval', (array)$object->attribute( 'allowed_assign_state_id_list' ) );
        if ( array_diff( array_values( $ids ), $allowed ) )
            throw new expApiProblem( 403, 'You may not give this object every one of these states.' );
        self::actions();
        $objectId = (int)$object->attribute( 'id' );
        $status = self::operationStatus( expContentObjectActions::updateStates( $objectId, array_values( $ids ), true ) );
        eZContentObject::clearCache( array( $objectId ) );
        $after = self::states( array( 'objectId' => $objectId ), $call );
        return array( 'objectId' => $objectId, 'status' => $status, 'items' => $after['items'] );
    }

    public static function assignSection( array $input, expApiOperationCall $call )
    {
        $section = eZSection::fetch( (int)$input['sectionId'] );
        if ( !$section instanceof eZSection )
            throw new expApiProblem( 404, 'There is no section ' . (int)$input['sectionId'] . '.' );
        $node = eZContentObjectTreeNode::fetch( (int)$input['nodeId'] );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, 'There is no node ' . (int)$input['nodeId'] . '.' );
        $scope = isset( $input['scope'] ) ? (string)$input['scope'] : eZSection::SCOPE_SUBTREE;
        $sectionId = (int)$section->attribute( 'id' );
        self::actions();
        if ( !$call->user->canAssignSection( $sectionId ) )
            throw new expApiProblem( 403, 'You may not assign the section ' . $section->attribute( 'name' ) . '.' );
        list( $allowed, $denied ) = expContentObjectActions::partitionSectionNodes( $call->user, $sectionId, array( $node ) );
        if ( !$allowed )
            throw new expApiProblem( 403, 'You may not give the section ' . $section->attribute( 'name' ) . ' to this object.' );
        // what the page confirms and offers as a background job is a content job here (set bulk)
        if ( $scope !== eZSection::SCOPE_OBJECT )
        {
            $ini = eZINI::instance( 'content.ini' );
            $nowLimit = $ini->hasVariable( 'ContentJobSettings', 'NowLimit' ) ? (int)$ini->variable( 'ContentJobSettings', 'NowLimit' ) : 0;
            if ( $nowLimit > 0 && (int)$node->subTreeCount( array( 'Limitation' => array() ) ) + 1 > $nowLimit )
                throw new expApiProblem( 409, 'The subtree has more objects than [ContentJobSettings] NowLimit: start a content job of the type section (bulk.contentJobs.start).',
                                         'use_content_job' );
        }
        try
        {
            expContentObjectActions::assignSectionToSubtrees( $allowed, $sectionId, $scope );
        }
        catch ( RuntimeException $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            throw new expApiProblem( 503, 'The section was not assigned: the objects below this one could not be read from the database.', 'unavailable' );
        }
        return array( 'sectionId' => $sectionId, 'nodeId' => (int)$node->attribute( 'node_id' ),
                      'objectId' => (int)$node->attribute( 'contentobject_id' ), 'scope' => $scope );
    }

    public static function restore( array $input, expApiOperationCall $call )
    {
        $object = eZContentObject::fetch( (int)$input['objectId'] );
        if ( !$object instanceof eZContentObject || (int)$object->attribute( 'status' ) !== eZContentObject::STATUS_ARCHIVED )
            throw new expApiProblem( 404, 'There is no object ' . (int)$input['objectId'] . ' in the trash.' );
        if ( isset( $input['parentNodeId'] ) )
        {
            $parent = eZContentObjectTreeNode::fetch( (int)$input['parentNodeId'] );
            if ( !$parent instanceof eZContentObjectTreeNode || !$parent->canRead() )
                throw new expApiProblem( 404, 'There is no node ' . (int)$input['parentNodeId'] . '.' );
        }
        else
        {
            $trashNode = eZContentObjectTrashNode::fetchByContentObjectID( (int)$object->attribute( 'id' ) );
            $parent = $trashNode instanceof eZContentObjectTrashNode ? $trashNode->attribute( 'original_parent' ) : null;
            if ( !$parent instanceof eZContentObjectTreeNode )
                throw new expApiProblem( 409, 'The original location is gone: name a parentNodeId to restore it below.', 'original_location_gone' );
        }
        self::actions();
        $restored = expContentObjectActions::restoreFromTrash( $object, array( (int)$parent->attribute( 'node_id' ) ) );
        if ( $restored['status'] === 'denied' )
            throw new expApiProblem( 403, 'You may not create this object below node ' . (int)$parent->attribute( 'node_id' ) . '.' );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'status' => self::operationStatus( array( 'status' => $restored['status'] ) ),
                      'mainNodeId' => $restored['main_node_id'] );
    }

    public static function purge( array $input, expApiOperationCall $call )
    {
        $ids = array_values( array_unique( array_map( 'intval', (array)$input['objectIds'] ) ) );
        if ( !class_exists( '\\Exponential\\Service\\Trash' ) )
            require_once 'kernel/private/classes/services/trash.php';
        // only what is in the trash (the kernel's own rule, which the trash page's Remove follows too); the rest is skipped
        $archived = \Exponential\Service\Trash::trashedIDs( $ids );
        $purged = $archived ? (int)\Exponential\Service\Trash::purgeObjects( $archived ) : 0;
        return array( 'purged' => $purged, 'skipped' => array_values( array_diff( $ids, $archived ) ) );
    }

    /**
     * A draft of the requester of an object they may edit in the draft's language, as the edit form opens only the
     * user's own drafts.
     *
     * @return array( eZContentObject, eZContentObjectVersion )
     */
    protected static function ownDraft( array $input, expApiOperationCall $call )
    {
        $object = eZContentObject::fetch( (int)$input['objectId'] );
        if ( !$object instanceof eZContentObject || !$object->canRead() )
            throw new expApiProblem( 404, 'There is no object ' . (int)$input['objectId'] . '.' );
        $version = $object->version( (int)$input['version'] );
        if ( !$version instanceof eZContentObjectVersion || !$version->canVersionRead() )
            throw new expApiProblem( 404, 'There is no version ' . (int)$input['version'] . ' of object ' . (int)$object->attribute( 'id' ) . '.' );
        if ( !in_array( (int)$version->attribute( 'status' ), self::DRAFT_STATUSES, true ) )
            throw new expApiProblem( 409, 'Version ' . (int)$input['version'] . ' is not a draft.', 'not_a_draft' );
        if ( (int)$version->attribute( 'creator_id' ) !== (int)$call->user->attribute( 'contentobject_id' )
             || !$object->canEdit( false, false, false, (string)$version->initialLanguageCode() ) )
            throw new expApiProblem( 403, 'Only the author of the draft who may edit the object changes its relations.' );
        return array( $object, $version );
    }

    /**
     * The draft's outgoing relations the requester may read.
     */
    protected static function draftRelations( eZContentObject $object, $version, expApiOperationCall $call )
    {
        $items = array();
        foreach ( self::merge( self::links( $object, 'out', $version ) ) as $otherId => $relation )
        {
            $other = eZContentObject::fetch( $otherId );
            if ( !$other instanceof eZContentObject || (int)$other->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$other->canRead() )
                continue;
            $items[] = self::objectFields( $other ) + array( 'direction' => 'out', 'kinds' => $relation['kinds'], 'attribute' => $relation['attribute'] );
        }
        return $items;
    }

    public static function addRelations( array $input, expApiOperationCall $call )
    {
        list( $object, $version ) = self::ownDraft( $input, $call );
        $ids = array_values( array_unique( array_map( 'intval', (array)$input['objectIds'] ) ) );
        // only objects the requester may read: the edit form offers them through the browse page
        foreach ( $ids as $id )
        {
            $other = eZContentObject::fetch( $id );
            if ( !$other instanceof eZContentObject || (int)$other->attribute( 'status' ) !== eZContentObject::STATUS_PUBLISHED || !$other->canRead() )
                throw new expApiProblem( 404, 'There is no object ' . $id . ' to relate to.' );
        }
        self::actions();
        $versionNo = (int)$version->attribute( 'version' );
        $added = expContentObjectActions::addRelations( $object, $versionNo, $ids );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'version' => $versionNo, 'changed' => $added,
                      'skipped' => array_values( array_diff( $ids, $added ) ), 'items' => self::draftRelations( $object, $versionNo, $call ) );
    }

    public static function removeRelations( array $input, expApiOperationCall $call )
    {
        list( $object, $version ) = self::ownDraft( $input, $call );
        $ids = array_values( array_unique( array_map( 'intval', (array)$input['objectIds'] ) ) );
        $versionNo = (int)$version->attribute( 'version' );
        // the common relations the draft has: the others are skipped, never touched
        $common = array();
        foreach ( self::links( $object, 'out', $versionNo ) as $row )
            if ( (int)$row['type'] & eZContentObject::RELATION_COMMON )
                $common[] = (int)$row['other'];
        $remove = array_values( array_intersect( $ids, $common ) );
        self::actions();
        if ( $remove )
            expContentObjectActions::removeRelations( $object, $versionNo, $remove );
        return array( 'objectId' => (int)$object->attribute( 'id' ), 'version' => $versionNo, 'changed' => $remove,
                      'skipped' => array_values( array_diff( $ids, $remove ) ), 'items' => self::draftRelations( $object, $versionNo, $call ) );
    }
}

?>
