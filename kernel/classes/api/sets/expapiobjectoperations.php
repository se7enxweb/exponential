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
 * Reads only. Restoring from the trash, assigning a section and setting states are GraphQL mutations already
 * (restoreContent, assignSection, setObjectStates); this set does not repeat them in another shape. A relation is
 * answered only when the requester may read the object at its other end, and the relations and states of an object
 * only to readers of the object.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiObjectOperations implements expApiOperationProvider
{
    /** The kinds of a relation by its bit in ezcontentobject_link.relation_type */
    const KINDS = array( 1 => 'common', 2 => 'embed', 4 => 'link', 8 => 'attribute' );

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
            'ObjectsTrash' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'items' ),
                                     'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                            'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/ObjectsTrashItem' ) ) ) ),
        );
    }

    public function operations()
    {
        $objectId = array( 'type' => 'integer', 'minimum' => 1 );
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
    protected static function links( eZContentObject $object, $direction )
    {
        $db = eZDB::instance();
        $id = (int)$object->attribute( 'id' );
        if ( $direction === 'out' )
            $sql = 'SELECT l.to_contentobject_id AS other, l.relation_type AS type, l.contentclassattribute_id AS attribute_id
                    FROM ezcontentobject_link l WHERE l.from_contentobject_id=' . $id . ' AND l.from_contentobject_version=' . (int)$object->attribute( 'current_version' );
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
}

?>
