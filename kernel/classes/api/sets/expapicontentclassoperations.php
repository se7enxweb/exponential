<?php
/**
 * The set contentclasses (doc/eng-us/headless/content-classes.md): the content class definitions as the class pages of
 * the administration show them, read only, for a modelling tool, a migration or an administration front end.
 *
 *   GET /api/content/v1/contentclasses             contentclassesList        classes with ids, groups, object counts
 *   GET /api/content/v1/contentclasses/groups      contentclassesGroups      the class groups with their class counts
 *   GET /api/content/v1/contentclasses/datatypes   contentclassesDatatypes   the datatypes a class attribute can have
 *   GET /api/content/v1/contentclasses/{id}        contentclassesGet         one class with every attribute definition
 *
 * What the contract's own /api/content/v1/classes does not answer, and this set does: every defined class (also those
 * graphql.ini leaves out of the content API), by id, with its remote id, groups, name and URL alias patterns, the
 * default sort of its children, always available, the names and descriptions in every language, object counts, the
 * draft someone is editing, and per attribute the placement, category, information collector and whether the content
 * API serves it (inApi). It never answers a field value: no default values or datatype settings of an attribute (an
 * ezstring default or a selection's options are content an editor wrote; the contract's own class answer carries a
 * selection's options where the content API serves the field).
 *
 * Only for the policy class/* (the class module of the administration), never a public request. Nothing changes a
 * class: editing stays in the administration's class editor, with its drafts and form tokens. The functions of the
 * services bridge doing the same reads are deprecated in favour of this set ([EzjscoreBridgeSettings]
 * SupersededFunctionList[]).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiContentClassOperations implements expApiOperationProvider
{
    /** The default sort of a class's children, by the number stored (eZContentObjectTreeNode::sortFieldName()) */
    const SORT_FIELDS = array( 1 => 'path', 2 => 'published', 3 => 'modified', 4 => 'section', 5 => 'depth', 6 => 'class_identifier',
                               7 => 'class_name', 8 => 'priority', 9 => 'name', 10 => 'modified_subnode', 11 => 'node_id', 12 => 'contentobject_id',
                               13 => 'is_invisible' );

    public function set()
    {
        return 'contentclasses';
    }

    public function description()
    {
        return 'The content class definitions, read only: groups, patterns, default sort, translations, object counts and every attribute definition.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZContentClass' ) && class_exists( 'eZContentClassGroup' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $translations = array( 'type' => 'object', 'additionalProperties' => $string, 'description' => 'Language code => text; only the languages that have one.' );
        $time = array( 'type' => 'string', 'format' => 'date-time' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        return array(
            'ContentclassesGroupRef' => array( 'type' => 'object', 'required' => array( 'id', 'name' ), 'properties' => array( 'id' => $int, 'name' => $string ) ),
            'ContentclassesGroup' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'classCount', 'created', 'modified' ),
                                            'properties' => array( 'id' => $int, 'name' => $string, 'classCount' => $int, 'created' => $time, 'modified' => $time ) ),
            'ContentclassesGroups' => array( 'type' => 'object', 'required' => array( 'items' ),
                                             'properties' => array( 'items' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesGroup' ) ) ) ),
            'ContentclassesSummary' => array( 'type' => 'object',
                'required' => array( 'id', 'identifier', 'remoteId', 'name', 'groups', 'container', 'alwaysAvailable', 'attributeCount', 'objectCount', 'inApi', 'modified' ),
                'properties' => array( 'id' => $int, 'identifier' => $string, 'remoteId' => $nullableString, 'name' => $string,
                                       'groups' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesGroupRef' ) ),
                                       'container' => $bool, 'alwaysAvailable' => $bool, 'attributeCount' => $int,
                                       'objectCount' => array( 'type' => 'integer', 'description' => 'Published objects of the class.' ),
                                       'inApi' => array( 'type' => 'boolean', 'description' => 'The content API (/api/content/v1/classes, GraphQL) serves the class.' ),
                                       'modified' => $time ) ),
            'ContentclassesList' => array( 'type' => 'object', 'required' => array( 'total', 'items' ),
                                           'properties' => array( 'total' => $int, 'items' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesSummary' ) ) ) ),
            'ContentclassesAttribute' => array( 'type' => 'object',
                'required' => array( 'id', 'identifier', 'datatype', 'name', 'names', 'description', 'descriptions', 'placement', 'category', 'required', 'searchable',
                                     'translatable', 'informationCollector', 'inApi' ),
                'properties' => array( 'id' => $int, 'identifier' => $string, 'datatype' => $string, 'name' => $string, 'names' => $translations,
                                       'description' => $nullableString, 'descriptions' => $translations,
                                       'placement' => array( 'type' => 'integer', 'description' => 'The order in the edit form.' ),
                                       'category' => array( 'type' => array( 'string', 'null' ), 'description' => 'The edit form tab (content.ini [ClassAttributeSettings]); null: the default.' ),
                                       'required' => $bool, 'searchable' => $bool, 'translatable' => $bool, 'informationCollector' => $bool,
                                       'inApi' => array( 'type' => 'boolean', 'description' => 'The content API serves the field (not in HiddenFieldList[] or HiddenDatatypeList[], the class in the API).' ) ) ),
            'ContentclassesDraft' => array( 'type' => 'object', 'required' => array( 'modifierId', 'modified' ),
                                            'description' => 'A class draft someone is editing in the class editor.',
                                            'properties' => array( 'modifierId' => $nullableInt, 'modified' => $time ) ),
            'ContentclassesClass' => array( 'type' => 'object',
                'required' => array( 'id', 'identifier', 'remoteId', 'name', 'names', 'description', 'descriptions', 'groups', 'container', 'alwaysAvailable',
                                     'initialLanguage', 'objectNamePattern', 'urlAliasPattern', 'sortField', 'sortOrder', 'objectCount', 'inApi', 'creatorId',
                                     'modifierId', 'created', 'modified', 'draft', 'attributes' ),
                'properties' => array( 'id' => $int, 'identifier' => $string, 'remoteId' => $nullableString, 'name' => $string, 'names' => $translations,
                                       'description' => $nullableString, 'descriptions' => $translations,
                                       'groups' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesGroupRef' ) ),
                                       'container' => $bool, 'alwaysAvailable' => $bool, 'initialLanguage' => $nullableString,
                                       'objectNamePattern' => array( 'type' => 'string', 'description' => 'As stored, e.g. <short_title|title>.' ),
                                       'urlAliasPattern' => array( 'type' => 'string', 'description' => 'As stored; empty: the object name pattern.' ),
                                       'sortField' => array( 'type' => array( 'string', 'null' ), 'enum' => array_merge( array_values( self::SORT_FIELDS ), array( null ) ),
                                                             'description' => 'The default sort of the children of a new node; null: a number this installation does not know.' ),
                                       'sortOrder' => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ) ),
                                       'objectCount' => $int, 'inApi' => $bool, 'creatorId' => $nullableInt, 'modifierId' => $nullableInt,
                                       'created' => $time, 'modified' => $time,
                                       'draft' => array( 'oneOf' => array( $ref( 'ContentclassesDraft' ), array( 'type' => 'null' ) ) ),
                                       'attributes' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesAttribute' ) ) ) ),
            'ContentclassesDatatype' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'translatable', 'searchable', 'informationCollector', 'inUse' ),
                'properties' => array( 'identifier' => $string, 'name' => $string, 'translatable' => $bool,
                                       'searchable' => array( 'type' => 'boolean', 'description' => 'The datatype can be indexed by the search engine.' ),
                                       'informationCollector' => $bool,
                                       'inUse' => array( 'type' => 'integer', 'description' => 'Attributes of defined classes that have the datatype.' ) ) ),
            'ContentclassesDatatypes' => array( 'type' => 'object', 'required' => array( 'items' ),
                                                'properties' => array( 'items' => array( 'type' => 'array', 'items' => $ref( 'ContentclassesDatatype' ) ) ) ),
        );
    }

    public function operations()
    {
        $common = array( 'policy' => array( 'class', '*' ), 'internal' => true );
        $none = array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() );
        return array(
            array( 'id' => 'contentclasses.list', 'http' => array( 'GET', '' ),
                   'summary' => 'The defined content classes by name: ids, groups, object counts, whether the content API serves them.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'groupId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Only the classes of this group.' ),
                       'q' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Text the name or identifier contains.' ),
                       'remoteId' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Only the class with this remote id.' ),
                       'container' => array( 'type' => 'boolean', 'description' => 'Only containers (true) or only the others (false).' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ContentclassesList' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'listClasses' ) ) + $common,
            array( 'id' => 'contentclasses.groups', 'http' => array( 'GET', '/groups' ), 'summary' => 'The class groups by name, with how many classes each has.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/ContentclassesGroups' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'groups' ) ) + $common,
            array( 'id' => 'contentclasses.datatypes', 'http' => array( 'GET', '/datatypes' ),
                   'summary' => 'The datatypes a class attribute can have here (content.ini AvailableDataTypes[]), with what each supports and how often it is used.',
                   'input' => $none, 'output' => array( '$ref' => '#/components/schemas/ContentclassesDatatypes' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'datatypes' ) ) + $common,
            array( 'id' => 'contentclasses.get', 'http' => array( 'GET', '/{id}' ),
                   'summary' => 'One class with its patterns, default sort, translations, groups, a draft in the class editor and every attribute definition.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/ContentclassesClass' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'get' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param int $value the stored sort_field
     * @return string|null
     */
    public static function sortFieldName( $value )
    {
        return isset( self::SORT_FIELDS[(int)$value] ) ? self::SORT_FIELDS[(int)$value] : null;
    }

    /**
     * @param int|string $timestamp
     * @return string ISO 8601 in UTC
     */
    public static function time( $timestamp )
    {
        return gmdate( 'Y-m-d\TH:i:s\Z', (int)$timestamp );
    }

    /**
     * @param array $list nameList()/descriptionList() of a class or attribute (language code => text, plus
     *                    'always-available' => language code)
     * @return array|stdClass language code => text, without the always-available marker and without empty texts; an
     *                        empty object (never a JSON list) when there is none
     */
    public static function translations( array $list )
    {
        $out = array();
        foreach ( $list as $language => $text )
        {
            if ( $language === 'always-available' || !is_string( $text ) || $text === '' )
                continue;
            $out[(string)$language] = $text;
        }
        ksort( $out );
        return $out ? $out : new stdClass();
    }

    /**
     * @param string $category the stored category; '' is the default tab
     * @return string|null
     */
    public static function category( $category )
    {
        $category = trim( (string)$category );
        return $category === '' ? null : $category;
    }

    /**
     * @param int|string $id
     * @return int|null a user id, null for 0 or nothing
     */
    public static function userId( $id )
    {
        return (int)$id > 0 ? (int)$id : null;
    }

    // ------------------------------------------------------------------ handlers

    public static function listClasses( array $input, expApiOperationCall $call )
    {
        if ( isset( $input['groupId'] ) )
        {
            if ( !eZContentClassGroup::fetch( (int)$input['groupId'] ) instanceof eZContentClassGroup )
                throw new expApiProblem( 404, 'There is no class group ' . (int)$input['groupId'] . '.' );
            $classes = eZContentClassClassGroup::fetchClassList( eZContentClass::VERSION_STATUS_DEFINED, (int)$input['groupId'] );
        }
        else
            $classes = eZContentClass::fetchList( eZContentClass::VERSION_STATUS_DEFINED, true );
        $q = isset( $input['q'] ) ? trim( (string)$input['q'] ) : '';
        $catalogue = self::catalogue();
        $items = array();
        foreach ( (array)$classes as $class )
        {
            if ( !$class instanceof eZContentClass )
                continue;
            if ( $q !== '' && stripos( (string)$class->attribute( 'identifier' ), $q ) === false && stripos( (string)$class->attribute( 'name' ), $q ) === false )
                continue;
            if ( isset( $input['remoteId'] ) && self::remoteId( $class ) !== (string)$input['remoteId'] )
                continue;
            if ( isset( $input['container'] ) && (bool)$class->attribute( 'is_container' ) !== (bool)$input['container'] )
                continue;
            $items[] = array( 'id' => (int)$class->attribute( 'id' ), 'identifier' => (string)$class->attribute( 'identifier' ),
                              'remoteId' => self::remoteId( $class ), 'name' => (string)$class->attribute( 'name' ),
                              'groups' => self::groupsOf( $class ), 'container' => (bool)$class->attribute( 'is_container' ),
                              'alwaysAvailable' => (bool)$class->attribute( 'always_available' ),
                              'attributeCount' => count( (array)$class->fetchAttributes() ), 'objectCount' => (int)$class->objectCount(),
                              'inApi' => $catalogue !== null && $catalogue->classByIdentifier( (string)$class->attribute( 'identifier' ) ) !== null,
                              'modified' => self::time( $class->attribute( 'modified' ) ) );
        }
        usort( $items, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        return array( 'total' => count( $items ), 'items' => $items );
    }

    public static function groups( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)eZContentClassGroup::fetchList( false, true ) as $group )
        {
            if ( !$group instanceof eZContentClassGroup )
                continue;
            $id = (int)$group->attribute( 'id' );
            $items[] = array( 'id' => $id, 'name' => (string)$group->attribute( 'name' ),
                              'classCount' => count( (array)eZContentClassClassGroup::fetchClassList( eZContentClass::VERSION_STATUS_DEFINED, $id, false ) ),
                              'created' => self::time( $group->attribute( 'created' ) ), 'modified' => self::time( $group->attribute( 'modified' ) ) );
        }
        usort( $items, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        return array( 'items' => $items );
    }

    public static function datatypes( array $input, expApiOperationCall $call )
    {
        $used = array();
        foreach ( (array)eZContentClassAttribute::fetchFilteredList( array( 'version' => eZContentClass::VERSION_STATUS_DEFINED ), false ) as $row )
        {
            $datatype = (string)$row['data_type_string'];
            $used[$datatype] = isset( $used[$datatype] ) ? $used[$datatype] + 1 : 1;
        }
        $items = array();
        foreach ( (array)eZDataType::allowedTypes() as $identifier )
        {
            $datatype = eZDataType::create( $identifier );
            if ( !$datatype instanceof eZDataType )
                continue;
            $information = (array)$datatype->attribute( 'information' );
            $items[] = array( 'identifier' => (string)$identifier, 'name' => isset( $information['name'] ) ? (string)$information['name'] : (string)$identifier,
                              'translatable' => (bool)$datatype->isTranslatable(), 'searchable' => (bool)$datatype->isIndexable(),
                              'informationCollector' => (bool)$datatype->isInformationCollector(),
                              'inUse' => isset( $used[$identifier] ) ? $used[$identifier] : 0 );
        }
        usort( $items, function ( $a, $b ) { return strcmp( $a['identifier'], $b['identifier'] ); } );
        return array( 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $class = eZContentClass::fetch( (int)$input['id'], true, eZContentClass::VERSION_STATUS_DEFINED );
        if ( !$class instanceof eZContentClass )
            throw new expApiProblem( 404, 'There is no class ' . (int)$input['id'] . '.' );
        $identifier = (string)$class->attribute( 'identifier' );
        $catalogue = self::catalogue();
        $inApi = $catalogue !== null ? $catalogue->classByIdentifier( $identifier ) : null;
        $served = array();
        if ( is_array( $inApi ) )
        {
            foreach ( $inApi['attributes'] as $attribute )
                $served[(string)$attribute['identifier']] = true;
        }
        $attributes = array();
        foreach ( (array)$class->fetchAttributes() as $attribute )
        {
            if ( !$attribute instanceof eZContentClassAttribute )
                continue;
            $description = (string)$attribute->attribute( 'description' );
            $attributes[] = array( 'id' => (int)$attribute->attribute( 'id' ), 'identifier' => (string)$attribute->attribute( 'identifier' ),
                                   'datatype' => (string)$attribute->attribute( 'data_type_string' ), 'name' => (string)$attribute->attribute( 'name' ),
                                   'names' => self::translations( (array)$attribute->nameList() ),
                                   'description' => $description !== '' ? $description : null,
                                   'descriptions' => self::translations( (array)$attribute->descriptionList() ),
                                   'placement' => (int)$attribute->attribute( 'placement' ), 'category' => self::category( $attribute->attribute( 'category' ) ),
                                   'required' => (bool)$attribute->attribute( 'is_required' ), 'searchable' => (bool)$attribute->attribute( 'is_searchable' ),
                                   'translatable' => (bool)$attribute->attribute( 'can_translate' ),
                                   'informationCollector' => (bool)$attribute->attribute( 'is_information_collector' ),
                                   'inApi' => isset( $served[(string)$attribute->attribute( 'identifier' )] ) );
        }
        $draft = null;
        $temporary = eZContentClass::fetch( (int)$class->attribute( 'id' ), true, eZContentClass::VERSION_STATUS_TEMPORARY );
        if ( $temporary instanceof eZContentClass )
            $draft = array( 'modifierId' => self::userId( $temporary->attribute( 'modifier_id' ) ), 'modified' => self::time( $temporary->attribute( 'modified' ) ) );
        $language = eZContentLanguage::fetch( (int)$class->attribute( 'initial_language_id' ) );
        $description = (string)$class->attribute( 'description' );
        return array( 'id' => (int)$class->attribute( 'id' ), 'identifier' => $identifier, 'remoteId' => self::remoteId( $class ),
                      'name' => (string)$class->attribute( 'name' ), 'names' => self::translations( (array)$class->nameList() ),
                      'description' => $description !== '' ? $description : null, 'descriptions' => self::translations( (array)$class->descriptionList() ),
                      'groups' => self::groupsOf( $class ), 'container' => (bool)$class->attribute( 'is_container' ),
                      'alwaysAvailable' => (bool)$class->attribute( 'always_available' ),
                      'initialLanguage' => $language instanceof eZContentLanguage ? (string)$language->attribute( 'locale' ) : null,
                      'objectNamePattern' => (string)$class->attribute( 'contentobject_name' ), 'urlAliasPattern' => (string)$class->attribute( 'url_alias_name' ),
                      'sortField' => self::sortFieldName( $class->attribute( 'sort_field' ) ),
                      'sortOrder' => (int)$class->attribute( 'sort_order' ) === 1 ? 'asc' : 'desc',
                      'objectCount' => (int)$class->objectCount(), 'inApi' => is_array( $inApi ),
                      'creatorId' => self::userId( $class->attribute( 'creator_id' ) ), 'modifierId' => self::userId( $class->attribute( 'modifier_id' ) ),
                      'created' => self::time( $class->attribute( 'created' ) ), 'modified' => self::time( $class->attribute( 'modified' ) ),
                      'draft' => $draft, 'attributes' => $attributes );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * The stored remote id. Never remoteID(): it writes a new remote id when there is none, and a read never writes.
     *
     * @return string|null
     */
    protected static function remoteId( eZContentClass $class )
    {
        $remoteId = (string)$class->attribute( 'remote_id', true );
        return $remoteId !== '' ? $remoteId : null;
    }

    /**
     * @return array[] the groups of a class, as ContentclassesGroupRef, by name
     */
    protected static function groupsOf( eZContentClass $class )
    {
        $groups = array();
        foreach ( (array)$class->fetchGroupList() as $link )
            $groups[] = array( 'id' => (int)$link->attribute( 'group_id' ), 'name' => (string)$link->attribute( 'group_name' ) );
        usort( $groups, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        return $groups;
    }

    /**
     * @return expGraphQLClassCatalogue|null the classes the content API serves (graphql.ini applied), null without it
     */
    protected static function catalogue()
    {
        return class_exists( 'expGraphQLClassCatalogue' ) ? expGraphQLClassCatalogue::cached() : null;
    }
}

?>
