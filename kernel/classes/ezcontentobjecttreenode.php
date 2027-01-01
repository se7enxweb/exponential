<?php
/**
 * File containing the eZContentObjectTreeNode class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Encapsulates data about and methods to work with content objects inside the content object tree
 *
 * @package kernel
 */
class eZContentObjectTreeNode extends eZPersistentObject
{
    const SORT_FIELD_PATH = 1;
    const SORT_FIELD_PUBLISHED = 2;
    const SORT_FIELD_MODIFIED = 3;
    const SORT_FIELD_SECTION = 4;
    const SORT_FIELD_DEPTH = 5;
    const SORT_FIELD_CLASS_IDENTIFIER = 6;
    const SORT_FIELD_CLASS_NAME = 7;
    const SORT_FIELD_PRIORITY = 8;
    const SORT_FIELD_NAME = 9;
    const SORT_FIELD_MODIFIED_SUBNODE = 10;
    const SORT_FIELD_NODE_ID = 11;
    const SORT_FIELD_CONTENTOBJECT_ID = 12;
    const SORT_FIELD_VISIBILITY = 13;

    const SORT_ORDER_DESC = 0;
    const SORT_ORDER_ASC = 1;

    /**
     * From how many Subtree and User_Subtree values on a fetch of children looks up the path of the parent node,
     * so that the values outside it stay out of the permission condition (permissionFetchScope()).
     */
    const PERMISSION_PATH_LOOKUP_MIN_VALUES = 20;

    /**
     * The longest OR chain permissionSQLOr() writes into a permission condition; longer ones are grouped.
     */
    const PERMISSION_SQL_OR_GROUP_SIZE = 100;

    /**
     * The values of site.ini [ContentSettings] NodeListDistinct, see nodeListNeedsDistinct(): auto leaves DISTINCT
     * out of a node list query that cannot repeat a node, always keeps it in every one.
     */
    const NODE_LIST_DISTINCT_AUTO = 'auto';
    const NODE_LIST_DISTINCT_ALWAYS = 'always';

    public function __construct( $row = array() )
    {
        parent::__construct( $row );
    }

    /**
     * @deprecated Use eZContentObjectTreeNode::__construct() instead
     * @param int|array $row
     */
    function eZContentObjectTreeNode( $row = array() )
    {
        self::__construct( $row );
    }

    /**
     * @inheritdoc
     */
    static function definition()
    {
        static $definition = array( "fields" => array( "node_id" => array( 'name' => "NodeID",
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         "parent_node_id" => array( 'name' => "ParentNodeID",
                                                                    'datatype' => 'integer',
                                                                    'default' => 0,
                                                                    'required' => true,
                                                                    'foreign_class' => 'eZContentObjectTreeNode',
                                                                    'foreign_attribute' => 'node_id',
                                                                    'multiplicity' => '1..*' ),
                                         "main_node_id" => array( 'name' => "MainNodeID",
                                                                  'datatype' => 'integer',
                                                                  'default' => 0,
                                                                  'required' => true,
                                                                  'foreign_class' => 'eZContentObjectTreeNode',
                                                                  'foreign_attribute' => 'node_id',
                                                                  'multiplicity' => '1..*' ),
                                         "contentobject_id" => array( 'name' => "ContentObjectID",
                                                                      'datatype' => 'integer',
                                                                      'default' => 0,
                                                                      'required' => true,
                                                                      'foreign_class' => 'eZContentObject',
                                                                      'foreign_attribute' => 'id',
                                                                      'multiplicity' => '1..*' ),
                                         'contentobject_version' => array( 'name' => 'ContentObjectVersion',
                                                                           'datatype' => 'integer',
                                                                           'default' => 0,
                                                                           'required' => true ),
                                         'contentobject_is_published' => array( 'name' => 'ContentObjectIsPublished',
                                                                                'datatype' => 'integer',
                                                                                'default' => 0,
                                                                                'required' => true ),
                                         "depth" => array( 'name' => "Depth",
                                                           'datatype' => 'integer',
                                                           'default' => 0,
                                                           'required' => true ),
                                         'sort_field' => array( 'name' => 'SortField',
                                                                'datatype' => 'integer',
                                                                'default' => self::SORT_FIELD_PATH,
                                                                'required' => true ),
                                         'sort_order' => array( 'name' => 'SortOrder',
                                                                'datatype' => 'integer',
                                                                'default' => self::SORT_ORDER_ASC,
                                                                'required' => true ),
                                         'priority' => array( 'name' => 'Priority',
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => true ),
                                         'modified_subnode' => array( 'name' => 'ModifiedSubNode',
                                                                      'datatype' => 'integer',
                                                                      'default' => 0,
                                                                      'required' => true ),
                                         "path_string" => array( 'name' => "PathString",
                                                                 'datatype' => 'string',
                                                                 'default' => '',
                                                                 'required' => true ),
                                         "path_identification_string" => array( 'name' => "PathIdentificationString",
                                                                                'datatype' => 'text',
                                                                                'default' => '',
                                                                                'required' => true ),
                                         'remote_id' => array( 'name' => 'RemoteID',
                                                               'datatype' => 'string',
                                                               'default' => '',
                                                               'required' => true ),
                                         "is_hidden" => array( 'name' => "IsHidden",
                                                               'datatype' => 'integer',
                                                               'default' => 0,
                                                               'required' => true ),
                                         "is_invisible" => array( 'name' => "IsInvisible",
                                                                  'datatype' => 'integer',
                                                                  'default' => 0,
                                                                  'required' => true ) ),
                      "keys" => array( "node_id" ),
                      "function_attributes" => array( "name" => "getName",
                                                      'data_map' => 'dataMap',
                                                      'remote_id' => 'remoteID', // Note: This overrides remote_id field
                                                      "object" => "object",
                                                      "subtree" => "subTree",
                                                      "children" => "children",
                                                      "children_count" => "childrenCount",
                                                      'view_count' => 'viewCount',
                                                      'contentobject_version_object' => 'contentObjectVersionObject',
                                                      'sort_array' => 'sortArray',
                                                      'can_read' => 'canRead',
                                                      'can_pdf' =>  'canPdf',
                                                      'can_create' => 'canCreate',
                                                      'can_edit' => 'canEdit',
                                                      'can_hide' => 'canHide',
                                                      'can_remove' => 'canRemove',
                                                      'can_move' => 'canMoveFrom',
                                                      'can_move_from' => 'canMoveFrom',
                                                      'can_add_location' => 'canAddLocation',
                                                      'can_remove_location' => 'canRemoveLocation',
                                                      'can_view_embed' => 'canViewEmbed',
                                                      'is_main' => 'isMain',
                                                      'creator' => 'creator',
                                                      "path_with_names" => "pathWithNames",
                                                      "path" => "fetchPath",
                                                      'path_array' => 'pathArray',
                                                      "parent" => "fetchParent",
                                                      'url' => 'url',
                                                      'url_alias' => 'urlAlias',
                                                      'class_identifier' => 'classIdentifier',
                                                      'class_name' => 'className',
                                                      'hidden_invisible_string' => 'hiddenInvisibleString',
                                                      'hidden_status_string' => 'hiddenStatusString',
                                                      'classes_js_array' => 'availableClassesJsArray',
                                                      'is_container' => 'classIsContainer' ),
                      "increment_key" => "node_id",
                      "class_name" => "eZContentObjectTreeNode",
                      "name" => "ezcontentobject_tree" );
        return $definition;
    }

    /**
     * Creates a new tree node and returns it.
     *
     * The attribute remote_id will get an automatic and unique value.
     *
     * @param int $parentNodeID The ID of the parent or null if the node is not known yet.
     * @param int $contentObjectID The ID of the object it points to or null if it is not known yet.
     * @param int $contentObjectVersion The version of the object or 0 if not known yet.
     * @param int $sortField Number describing the field to sort by, or 0 if not known yet.
     * @param bool $sortOrder Which way to sort, true means ascending while false is descending.
     *
     * @return eZContentObjectTreeNode
     */
    static function create( $parentNodeID = null, $contentObjectID = null, $contentObjectVersion = 0,
                      $sortField = 0, $sortOrder = true )
    {
        $row = array( 'node_id' => null,
                      'main_node_id' => null,
                      'parent_node_id' => $parentNodeID,
                      'contentobject_id' => $contentObjectID,
                      'contentobject_version' => $contentObjectVersion,
                      'contentobject_is_published' => false,
                      'depth' => 1,
                      'path_string' => null,
                      'path_identification_string' => null,
                      'is_hidden' => false,
                      'is_invisible' => false,
                      'sort_field' => $sortField,
                      // the column holds 0 or 1; false stored as is became the default 1
                      'sort_order' => $sortOrder ? self::SORT_ORDER_ASC : self::SORT_ORDER_DESC,
                      'modified_subnode' => 0,
                      'remote_id' => eZRemoteIdUtility::generate( 'node' ),
                      'priority' => 0 );
        $node = new eZContentObjectTreeNode( $row );
        return $node;
    }

    /**
     * @since 4.7
     * @var bool
     */
    static protected $useCurrentUserDraft = false;

    /**
     * Enables / disables Use current user draft mode for data map
     *
     * When this mode is enabled (disabled by default), current user draft is used _if_ available
     * on all dataMap calls.
     *
     * @since 4.7
     * @param bool $enable
     */
    static public function setUseCurrentUserDraft( $enable )
    {
        self::$useCurrentUserDraft = (bool) $enable;
    }

    /**
     * Returns an array with all the content object attributes where the keys are the attribute identifiers.
     *
     * @see eZContentObject::fetchDataMap()
     * @return eZContentObjectAttribute[]
     */
    function dataMap()
    {
        $object = $this->object();
        if ( self::$useCurrentUserDraft )
        {
             $draft = eZContentObjectVersion::fetchLatestUserDraft(
                 $object->attribute( 'id' ),
                 eZUser::currentUserID(),
                 $object->currentLanguageObject()->attribute( 'id' ),
                 $object->attribute( 'modified' )
             );

             if ( $draft instanceof eZContentObjectVersion )
                 return $object->fetchDataMap( $draft->attribute( 'version' ) );
        }
        return $object->fetchDataMap( $this->attribute( 'contentobject_version' ) );
    }

    /**
     * Get the remote id of content node
     *
     * If there is no remote ID a new unique one will be generated.
     *
     * The remote ID is often used to synchronise imports and exports.
     *
     * @return string
     */
    function remoteID()
    {
        $remoteID = $this->attribute( 'remote_id', true );
        if ( !$remoteID )
        {
            $this->setAttribute( 'remote_id', eZRemoteIdUtility::generate( 'node' ) );
            $this->sync( array( 'remote_id' ) );
            $remoteID = $this->attribute( 'remote_id', true );
        }

        return $remoteID;
    }

    /**
     * Returns true if this node is the main node.
     *
     * @return bool
     */
    function isMain()
    {
        return $this->NodeID == $this->MainNodeID;
    }

    /**
     * Returns the ID of the class attribute with the given ID or false if no class/attribute by that identifier
     * is found. If multiple classes have the same identifier, the first found is returned.
     *
     * @param string $identifier
     * @return int|bool
     */
    static function classAttributeIDByIdentifier( $identifier )
    {
        return eZContentClassAttribute::classAttributeIDByIdentifier( $identifier );
    }

    /**
     * Return the ID of the class with the given ID or false if no class by that identifier is found.
     * If multiple classes have the same identifier, the first found is returned.
     *
     * @param string $identifier
     * @return int|bool
     */
    static function classIDByIdentifier( $identifier )
    {
        return eZContentClass::classIDByIdentifier( $identifier );
    }

    /**
     * Returns true if the node can be read by the current user.
     *
     * @return bool
     */
    function canRead( )
    {
        if ( !isset( $this->Permissions["can_read"] ) )
        {
            $this->Permissions["can_read"] = $this->checkAccess( 'read' );
        }
        return ( $this->Permissions["can_read"] == 1 );
    }

    /**
     * Returns true if the current user can create a pdf of this content object.
     *
     * @return bool
     */
    function canPdf( )
    {
        if ( !isset( $this->Permissions["can_pdf"] ) )
        {
            $this->Permissions["can_pdf"] = $this->checkAccess( 'pdf' );
        }
        return ( $this->Permissions["can_pdf"] == 1 );
    }

    /**
     * Returns true if the node can be viewed as embeded object by the current user.
     *
     * @return bool
     */
    function canViewEmbed( )
    {
        if ( !isset( $this->Permissions["can_view_embed"] ) )
        {
            $this->Permissions["can_view_embed"] = $this->checkAccess( 'view_embed' );
        }
        return ( $this->Permissions["can_view_embed"] == 1 );
    }

    /**
     * Returns true if the node can be edited by the current user.
     *
     * @return bool
     */
    function canEdit( )
    {
        if ( !isset( $this->Permissions["can_edit"] ) )
        {
            $this->Permissions["can_edit"] = $this->checkAccess( 'edit' );
            if ( $this->Permissions["can_edit"] != 1 )
            {
                 $user = eZUser::currentUser();
                 if ( $user->id() == $this->ContentObject->attribute( 'id' ) )
                 {
                     $access = $user->hasAccessTo( 'user', 'selfedit' );
                     if ( $access['accessWord'] == 'yes' )
                     {
                         $this->Permissions["can_edit"] = 1;
                     }
                 }
            }
        }
        return ( $this->Permissions["can_edit"] == 1 );
    }

    /**
     * Returns true if the node can be hidden by the current user.
     *
     * @return bool
     */
    function canHide( )
    {
        if ( !isset( $this->Permissions["can_hide"] ) )
        {
            $this->Permissions["can_hide"] = $this->checkAccess( 'hide' );
        }
        return ( $this->Permissions["can_hide"] == 1 );
    }

    /**
     * Returns true if the current user can create a new node as child of this node.
     *
     * @return bool
     */
    function canCreate( )
    {
        if ( !isset( $this->Permissions["can_create"] ) )
        {
            $this->Permissions["can_create"] = $this->checkAccess( 'create' );
        }
        return ( $this->Permissions["can_create"] == 1 );
    }

    /**
     * Returns true if the node can be removed by the current user.
     *
     * @return bool
     */
    function canRemove( )
    {
        if ( !isset( $this->Permissions["can_remove"] ) )
        {
            $this->Permissions["can_remove"] = $this->checkAccess( 'remove' );
        }
        return ( $this->Permissions["can_remove"] == 1 );
    }

    /**
     * Returns true if the node can be moved by the current user.
     *
     * @return bool
     */
    function canMoveFrom( )
    {
        if ( !isset( $this->Permissions['can_move_from'] ) )
        {
            $this->Permissions['can_move_from'] = $this->checkAccess( 'edit' ) && $this->checkAccess( 'remove' );
        }
        return ( $this->Permissions['can_move_from'] == 1 );
    }

    /**
     * Returns true if a node of class $classID can be moved to the current node by the current user.
     *
     * @param bool $classID
     * @return bool
     */
    function canMoveTo( $classID = false )
    {
        if ( !isset( $this->Permissions['can_move_to'] ) )
        {
            $this->Permissions['can_move_to'] = $this->checkAccess( 'create', $classID );
        }
        return ( $this->Permissions['can_move_to'] == 1 );
    }

    /**
     * Returns true if a node can be swaped by the current user.
     *
     * @return bool
     */
    function canSwap()
    {
        if ( !isset( $this->Permissions['can_swap'] ) )
        {
            $this->Permissions['can_swap'] = $this->checkAccess( 'edit' );
        }
        return ( $this->Permissions['can_swap'] == 1 );
    }

    /**
     * Returns true if current user can add object locations to current node.
     *
     * @return bool
     */
    function canAddLocation()
    {
        if ( !isset( $this->Permissions['can_add_location'] ) )
        {
            $this->Permissions['can_add_location'] = $this->checkAccess( 'can_add_location' );
        }
        return ( $this->Permissions['can_add_location'] == 1 );
    }

    /**
     * Returns true if current user can add object locations to current node.
     *
     * @return bool
     */
    function canRemoveLocation()
    {
        if ( !isset( $this->Permissions['can_remove_location'] ) )
        {
            $this->Permissions['can_remove_location'] = $this->checkAccess( 'can_remove_location' );
        }
        return ( $this->Permissions['can_remove_location'] == 1 );
    }

    /**
     * Returns the sort key for the given classAttributeID or false if it can't be retrieved
     *
     * @param int $classAttributeID
     * @return int|string|bool
     */
    static function sortKeyByClassAttributeID( $classAttributeID )
    {
        return eZContentClassAttribute::sortKeyTypeByID( $classAttributeID );
    }

    /**
     * Returns the datatype of a class attribute
     *
     * @param int $classAttributeID
     * @return string
     */
    static function dataTypeByClassAttributeID( $classAttributeID )
    {
        return eZContentClassAttribute::dataTypeByID( $classAttributeID );
    }

    /**
     * Fetches the number of nodes which exists in the system.
     *
     * @return int
     */
    static function fetchListCount()
    {
        $sql = "SELECT count( node_id ) as count FROM ezcontentobject_tree";
        $db = eZDB::instance();
        $rows = $db->arrayQuery( $sql );
        return $rows[0]['count'];
    }

    /**
     * Fetches a list of nodes and returns it. Offset and limitation can be set if needed.
     *
     * @param bool $asObject
     * @param int|bool $offset
     * @param int|bool $limit
     * @return eZContentObjectTreeNode[]
     */
    static function fetchList( $asObject = true, $offset = false, $limit = false )
    {
        $sql = "SELECT * FROM ezcontentobject_tree";
        $parameters = array();
        if ( $offset !== false )
            $parameters['offset'] = $offset;
        if ( $limit !== false )
            $parameters['limit'] = $limit;
        $db = eZDB::instance();
        $rows = $db->arrayQuery( $sql, $parameters );
        $nodes = array();
        if ( $asObject )
        {
            foreach ( $rows as $row )
            {
                $nodes[] = new eZContentObjectTreeNode( $row );
            }
            return $nodes;
        }
        else
            return $rows;
    }

    /**
     * Creates an array with sorting SQL strings to be appended to a query
     *
     * @param array|bool $sortList
     * @param string $treeTableName
     * @param bool $allowCustomColumns
     * @return array
     */
    static function createSortingSQLStrings( $sortList, $treeTableName = 'ezcontentobject_tree', $allowCustomColumns = false )
    {
        $sortingInfo = array( 'sortCount'           => 0,
                              'sortingFields'       => " path_string ASC",
                              'attributeJoinCount'  => 0,
                              'attributeFromSQL'    => "",
                              'attributeTargetSQL'  => "",
                              'attributeWhereSQL'   => "" );

        if ( $sortList and is_array( $sortList ) and count( $sortList ) > 0 )
        {
            if ( count( $sortList ) > 1 and !is_array( $sortList[0] ) )
            {
                $sortList = array( $sortList );
            }

            $sortingFields      = '';
            $sortCount          = 0;
            $attributeJoinCount = 0;
            $stateJoinCount     = 0;
            $attributeFromSQL   = "";
            $attributeWhereSQL  = "";
            $datatypeSortingTargetSQL = "";

            foreach ( $sortList as $sortBy )
            {
                if ( is_array( $sortBy ) and count( $sortBy ) > 0 )
                {
                    if ( $sortCount > 0 )
                    {
                        $sortingFields .= ', ';
                    }

                    $sortField = $sortBy[0];
                    switch ( $sortField )
                    {
                        case 'path':
                        {
                            $sortingFields .= 'path_string';
                        } break;
                        case 'path_string':
                        {
                            $sortingFields .= 'path_identification_string';
                        } break;
                        case 'published':
                        {
                            $sortingFields .= 'ezcontentobject.published';
                        } break;
                        case 'modified':
                        {
                            $sortingFields .= 'ezcontentobject.modified';
                        } break;
                        case 'modified_subnode':
                        {
                            $sortingFields .= 'modified_subnode';
                        } break;
                        case 'section':
                        {
                            $sortingFields .= 'ezcontentobject.section_id';
                        } break;
                        case 'node_id':
                        {
                            $sortingFields .= $treeTableName . '.node_id';
                        } break;
                        case 'contentobject_id':
                        {
                            $sortingFields .= 'ezcontentobject.id';
                        } break;
                        case 'depth':
                        {
                            $sortingFields .= 'depth';
                        } break;
                        case 'class_identifier':
                        {
                            $sortingFields .= 'ezcontentclass.identifier';
                        } break;
                        case 'class_name':
                        {
                            $classNameFilter = eZContentClassName::sqlFilter();
                            $sortingFields .= 'contentclass_name';
                            $datatypeSortingTargetSQL .= ", $classNameFilter[nameField] AS contentclass_name";
                            $attributeFromSQL .= " INNER JOIN $classNameFilter[from] ON ($classNameFilter[where])";
                        } break;
                        case 'priority':
                        {
                            $sortingFields .= $treeTableName . '.priority';
                        } break;
                        case 'visibility':
                        {
                            $sortingFields .= $treeTableName . '.is_invisible';
                        } break;
                        case 'name':
                        {
                            $sortingFields .= 'ezcontentobject_name.name';
                        } break;
                        case 'trashed':
                        {
                            $sortingFields .= $treeTableName . '.trashed';
                        } break;
                        case 'attribute':
                        {
                            $classAttributeID = $sortBy[2];
                            if ( !is_numeric( $classAttributeID ) )
                                $classAttributeID = eZContentObjectTreeNode::classAttributeIDByIdentifier( $classAttributeID );
                            // an id, never text of its own; an unknown attribute sorts nothing
                            $classAttributeID = (int)$classAttributeID;
                            if ( $classAttributeID <= 0 )
                            {
                                eZDebug::writeWarning( 'Unknown sort attribute: ' . var_export( $sortBy[2], true ), __METHOD__ );
                                continue 2;
                            }


                            $contentAttributeTableAlias = "a$attributeJoinCount";
                            $datatypeFromSQL = "ezcontentobject_attribute $contentAttributeTableAlias";
                            $datatypeWhereSQL = "
                                   $contentAttributeTableAlias.contentobject_id = ezcontentobject.id AND
                                   $contentAttributeTableAlias.contentclassattribute_id = $classAttributeID AND
                                   $contentAttributeTableAlias.version = ezcontentobject.current_version AND";
                            $datatypeWhereSQL .= eZContentLanguage::sqlFilter( $contentAttributeTableAlias, 'ezcontentobject', 'language_id', 'language_mask', false, expExtraLanguageFilter::ATTRIBUTE );

                            $dataType = eZDataType::create( eZContentObjectTreeNode::dataTypeByClassAttributeID( $classAttributeID ) );
                            if( is_object( $dataType ) && $dataType->customSorting() )
                            {
                                $params = array();
                                $params['contentobject_attr_id'] = "$contentAttributeTableAlias.id";
                                $params['contentobject_attr_version'] = "$contentAttributeTableAlias.version";
                                $params['table_alias_suffix'] = "$attributeJoinCount";

                                $sql = $dataType->customSortingSQL( $params );

                                $datatypeFromSQL .= " INNER JOIN $sql[from] ON ($sql[where])";
                                $datatypeSortingFieldSQL = $sql['sorting_field'];
                                $datatypeSortingTargetSQL .= ', ' . $sql['sorting_field'];
                            }
                            else
                            {
                                // Look up datatype for standard sorting
                                $sortKeyType = eZContentObjectTreeNode::sortKeyByClassAttributeID( $classAttributeID );
                                switch ( $sortKeyType )
                                {
                                    case 'string':
                                        {
                                            $sortKey = 'sort_key_string';
                                        } break;

                                    case 'int':
                                    default:
                                        {
                                            $sortKey = 'sort_key_int';
                                        } break;
                                }

                                $datatypeSortingFieldSQL = "a$attributeJoinCount.$sortKey";
                                $datatypeSortingTargetSQL .= ', ' . $datatypeSortingFieldSQL;
                            }

                            $sortingFields .= "$datatypeSortingFieldSQL";
                            $attributeFromSQL .= " INNER JOIN $datatypeFromSQL ON ($datatypeWhereSQL)";

                            $attributeJoinCount++;
                        }break;

                        case 'state':
                        {
                            $stateGroupID = $sortBy[2];
                            if ( !is_numeric( $stateGroupID ) )
                            {
                                $stateGroup = eZContentObjectStateGroup::fetchByIdentifier( $stateGroupID );
                                if ( $stateGroup )
                                {
                                    $stateGroupID = $stateGroup->attribute( 'id' );
                                }
                                else
                                {
                                    eZDebug::writeError( "Unknown content object state group '$stateGroupID'" );
                                    continue 2;
                                }
                            }
                            $stateGroupID = (int)$stateGroupID;

                            $stateAlias = "s$stateJoinCount";
                            $stateLinkAlias = "sl$stateJoinCount";
                            $sortingFields .= "$stateAlias.priority";
                            $datatypeSortingTargetSQL .= ", $stateAlias.priority";
                            $attributeFromSQL .=
                                " INNER JOIN ezcobj_state $stateAlias ON ($stateAlias.group_id = $stateGroupID)" .
                                " INNER JOIN ezcobj_state_link $stateLinkAlias" .
                                "     ON ($stateLinkAlias.contentobject_id = ezcontentobject.id AND $stateLinkAlias.contentobject_state_id = $stateAlias.id)";
                        } break;

                        default:
                        {
                            if ( $allowCustomColumns )
                            {
                                // SEC: validate column name to prevent SQL injection (only allow word chars and dot)
                                if ( preg_match( '/^[a-zA-Z0-9_.]+$/', $sortField ) )
                                {
                                    $sortingFields .= $sortField;
                                }
                                else
                                {
                                    eZDebug::writeWarning( 'Invalid custom sort field: ' . $sortField, __METHOD__ );
                                    continue 2;
                                }
                            }
                            else
                            {
                                eZDebug::writeWarning( 'Unknown sort field: ' . $sortField, __METHOD__ );
                                continue 2;
                            }
                        }
                    }
                    $sortOrder = true; // true is ascending
                    if ( isset( $sortBy[1] ) )
                        $sortOrder = $sortBy[1];
                    $sortingFields .= $sortOrder ? " ASC" : " DESC";
                    ++$sortCount;
                }
            }

            $sortingInfo['sortCount']           = $sortCount;
            $sortingInfo['sortingFields']       = $sortingFields;
            $sortingInfo['attributeTargetSQL'] = $datatypeSortingTargetSQL;
            $sortingInfo['attributeJoinCount']  = $attributeJoinCount;
            $sortingInfo['attributeFromSQL']    = $attributeFromSQL;
            $sortingInfo['attributeWhereSQL']   = $attributeWhereSQL;
        }
        else if ( $sortList === array() )
        {
            $sortingInfo['sortingFields'] = '';
        }

        return $sortingInfo;
    }

    /**
     * Returns an SQL string to filter query results by classes
     *
     * @param string|bool $classFilterType
     * @param array $classFilterArray
     * @return string|bool
     */
    static function createClassFilteringSQLString( $classFilterType, &$classFilterArray )
    {
        // Check for class filtering
        $classCondition = '';

        if ( isset( $classFilterType ) && is_array( $classFilterArray ) &&
             ( $classFilterType == 'include' || $classFilterType == 'exclude' ) &&
             count( $classFilterArray ) > 0 )
        {
            $classCondition = '  ';
            $i = 0;
            $classCount = count( $classFilterArray );
            $classIDArray = array();
            foreach ( $classFilterArray as $classID )
            {
                $originalClassID = $classID;
                // Check if classes are recerenced by identifier
                if ( is_string( $classID ) && !is_numeric( $classID ) )
                {
                    $classID = eZContentClass::classIDByIdentifier( $classID );
                }
                if ( is_numeric( $classID ) )
                {
                    $classIDArray[] = (int)$classID;
                }
                else
                {
                    eZDebugSetting::writeWarning( 'kernel-content-class', "Invalid class identifier in subTree() classfilterarray, classID : " . $originalClassID );
                }
            }

            if ( count( $classIDArray ) > 0  )
            {
                $classCondition .= " ezcontentobject.contentclass_id ";
                if ( $classFilterType == 'include' )
                    $classCondition .= " IN ";
                else
                    $classCondition .= " NOT IN ";

                $classIDString =  implode( ', ', $classIDArray );
                $classCondition .= ' ( ' . $classIDString . ' ) AND';
            }
            else
            {
                if ( count( $classIDArray ) == 0 and count( $classFilterArray ) > 0 and $classFilterType == 'include' )
                {
                    $classCondition = false;
                }
            }
        }

        return $classCondition;
    }

    /**
     * Creates a filter array from extended attribute filters
     *
     * The filter array includes tables, joins, columns and grouping information
     *
     * @param array $extendedAttributeFilter
     * @return array
     */
    /**
     * The MongoDB pipeline stage for an extended attribute filter (createExtendedAttributeFilterSQLStrings()):
     * the filter's SQL - its tables joined to the tree and the object, its conditions - is run as a SELECT of the
     * node ids it lets through (the adapter answers it with its SQL fallback), and the stage keeps those nodes.
     * The subtree fetch and count on MongoDB used to leave the filter out, so a tag's page listed every node of
     * the subtree instead of the tagged ones.
     *
     * @param array $extendedAttributeFilter the result of createExtendedAttributeFilterSQLStrings()
     * @return array no stage when there is no filter, else one $match on node_id
     */
    static function mongoExtendedAttributeFilterStages( $extendedAttributeFilter )
    {
        if ( !is_array( $extendedAttributeFilter )
             || ( trim( (string)$extendedAttributeFilter['tables'] ) === '' && trim( (string)$extendedAttributeFilter['joins'] ) === '' ) )
            return array();

        $tables = trim( (string)$extendedAttributeFilter['tables'] );
        // a filter that lists its tables after a comma ("FROM a, b") instead of joining them
        if ( $tables !== '' && $tables[0] === ',' )
            $tables = ' ' . $tables;
        $joins = trim( (string)$extendedAttributeFilter['joins'] );
        $sql = "SELECT DISTINCT ezcontentobject_tree.node_id FROM ezcontentobject_tree " .
               "INNER JOIN ezcontentobject ON ( ezcontentobject_tree.contentobject_id = ezcontentobject.id ) " .
               "$tables WHERE " . ( $joins !== '' ? $joins . ' ' : '' ) .
               ( preg_match( '/\bAND\s*$/i', $joins ) || $joins === '' ? '1 = 1' : '' );
        $rows = eZDB::instance()->arrayQuery( $sql );
        $nodeIDs = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $nodeIDs[] = (int)$row['node_id'];
        return array( array( '$match' => array( 'node_id' => array( '$in' => $nodeIDs ) ) ) );
    }

    static function createExtendedAttributeFilterSQLStrings( &$extendedAttributeFilter )
    {
        $filter = array( 'tables'   => '',
                         'joins'    => '',
                         'columns'  => '',
                         'group_by' => '' );

        if ( $extendedAttributeFilter and count( $extendedAttributeFilter ) > 1 )
        {
            $extendedAttributeFilterID      = $extendedAttributeFilter['id'];
            $extendedAttributeFilterParams  = $extendedAttributeFilter['params'];
            $filterINI                      = eZINI::instance( 'extendedattributefilter.ini' );

            if ( !$filterINI->hasGroup( $extendedAttributeFilterID ) )
            {
                eZDebug::writeError( "Unable to find configuration for the extended attribute filter '$extendedAttributeFilterID', the filter will be ignored", __METHOD__ );
                return $filter;
            }

            $filterClassName    = $filterINI->variable( $extendedAttributeFilterID, 'ClassName' );
            $filterMethodName   = $filterINI->variable( $extendedAttributeFilterID, 'MethodName' );

            if ( $filterINI->hasVariable( $extendedAttributeFilterID, 'FileName' ) )
            {
                $filterFile = $filterINI->variable( $extendedAttributeFilterID, 'FileName' );

                if ( $filterINI->hasVariable( $extendedAttributeFilterID, 'ExtensionName' ) )
                {
                    $extensionName = $filterINI->variable( $extendedAttributeFilterID, 'ExtensionName' );
                    $extensionPath = eZExtension::extensionPath( $extensionName );
                    if ( $extensionPath !== false )
                    {
                        include_once( $extensionPath . "/$filterFile" );
                    }
                }
                else
                {
                    include_once( $filterFile );
                }
            }

            if ( !class_exists( $filterClassName, true ) )
            {
                eZDebug::writeError( "Unable to find the PHP class '$filterClassName' associated with the extended attribute filter '$extendedAttributeFilterID', the filter will be ignored", __METHOD__ );
                return $filter;
            }

            $classObject        = new $filterClassName();
            $parameterArray     = array( $extendedAttributeFilterParams );

            $sqlResult          = call_user_func_array( array( $classObject, $filterMethodName ), $parameterArray );

            $filter['tables']   = $sqlResult['tables'];
            $filter['joins']    = $sqlResult['joins'];
            $filter['columns']  = isset( $sqlResult['columns'] ) ? $sqlResult['columns'] : '';

            if( isset( $sqlResult['group_by'] ) )
                $filter['group_by'] =  $sqlResult['group_by'];
        }

        return $filter;
    }

    /**
     * If $mainNodeOnly is set to true, creates an SQL part which makes sure the fetched node(s) are main nodes
     *
     * @param bool $mainNodeOnly
     * @return string
     */
    static function createMainNodeConditionSQLString( $mainNodeOnly )
    {
        // Main node check
        $mainNodeCondition = '';
        if ( isset( $mainNodeOnly ) && $mainNodeOnly === true )
        {
            $mainNodeCondition = 'ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id AND';
        }

        return $mainNodeCondition;
    }

    /**
     * Creates an SQL part to match objects with a name starting with $filter
     *
     * If $filter is "others", the SQL part will match only names which do NOT start with a letter from the
     * alphabet.
     *
     * @see eZAlphabetOperator::fetchAlphabet()
     *
     * @param string $filter
     * @return string
     */
    static function createObjectNameFilterConditionSQLString( $filter )
    {
        if ( !$filter )
            return '';

        $db = eZDB::instance();
        if ( $filter == 'others' )
        {
            $alphabet = eZAlphabetOperator::fetchAlphabet();
            $sql = '';
            foreach ( $alphabet as $letter )
            {
                $sql .= " AND ezcontentobject_name.name NOT LIKE '". $db->escapeString( $letter ) . "%' ";
            }
            return $sql;
        }
        $objectNameFilterSQL =  " AND ezcontentobject_name.name LIKE '" . $db->escapeString( $filter ) ."%'";
        return $objectNameFilterSQL;
    }

    /**
     * Reads the wildcard language of a "like" filter value and returns the LIKE pattern.
     *
     * Language: "*" matches any sequence; a plain "_" matches any one character;
     * a backslash before "*", "\", "%" or "_" makes that character literal; every other
     * byte, including a lone or trailing backslash and a plain "%" or "!", is literal.
     * Literal "!", "%" and "_" are written with "!" as escape character.
     *
     * The result is NOT escaped for SQL: pass it through escapeString() with nothing
     * applied afterwards, and put it in the query with ESCAPE '!'.
     *
     * @param string $value
     * @return string
     */
    public static function likeFilterPattern( $value )
    {
        $value = (string)$value;
        $length = strlen( $value );
        $pattern = '';
        for ( $i = 0; $i < $length; ++$i )
        {
            $char = $value[$i];
            if ( $char === '*' )
            {
                $pattern .= '%';
                continue;
            }
            if ( $char === '_' )
            {
                $pattern .= '_';
                continue;
            }
            if ( $char === '\\' && $i + 1 < $length && strpos( '*\\%_', $value[$i + 1] ) !== false )
            {
                $char = $value[++$i];
            }
            $pattern .= ( $char === '!' || $char === '%' || $char === '_' ) ? '!' . $char : $char;
        }
        return $pattern;
    }

    /**
     * Returns an array to filter a query by the given attributes in $attributeFilter
     *
     * @param array|bool $attributeFilter
     * @param array $sortingInfo
     * @param array|bool $language
     * @return array|bool
     */
    static function createAttributeFilterSQLStrings( &$attributeFilter, &$sortingInfo = array( 'sortCount' => 0, 'attributeJoinCount' => 0 ), $language = false )
    {
        // Check for attribute filtering

        $filterSQL = array( 'from'    => '',
                            'where'   => '' );

        if ( $language !== false && !is_array( $language ) )
        {
            $language = array( $language );
        }

        $totalAttributesFiltersCount = 0;
        $invalidAttributesFiltersCount = 0;

        if ( isset( $attributeFilter ) && $attributeFilter !== false )
        {
            if ( !is_array( $attributeFilter ) )
            {
                eZDebug::writeError( "\$attributeFilter needs to be an array", __METHOD__  );
                return $filterSQL;
            }

            $filterArray = $attributeFilter;

            // Check if first value of array is a string.
            // To check for and/or filtering
            $filterJoinType = 'AND';
            if ( is_string( $filterArray[0] ) )
            {
                if ( strtolower( $filterArray[0] ) == 'or' )
                {
                    $filterJoinType = 'OR';
                }
                else if ( strtolower( $filterArray[0] ) == 'and' )
                {
                    $filterJoinType = 'AND';
                }
                unset( $filterArray[0] );
            }

            $attibuteFilterJoinSQL = "";
            $filterCount = $sortingInfo['sortCount'];
            $justFilterCount = 0;

            $db = eZDB::instance();
            if ( is_array( $filterArray ) )
            {
                // Handle attribute filters and generate SQL
                $totalAttributesFiltersCount = count( $filterArray );

                foreach ( $filterArray as $filter )
                {
                    $isFilterValid = true; // by default assumes that filter is valid

                    $filterAttributeID = $filter[0];
                    $filterType = $filter[1];
                    $filterValue = is_array( $filter[2] ) ? '' : $db->escapeString( $filter[2] );

                    $useAttributeFilter = false;
                    $filterFieldType = 'integer';
                    switch ( $filterAttributeID )
                    {
                        case 'path':
                        {
                            $filterField = 'ezcontentobject_tree.path_string';
                            $filterFieldType = 'string';
                        } break;
                        case 'published':
                        {
                            $filterField = 'ezcontentobject.published';
                        } break;
                        case 'modified':
                        {
                            $filterField = 'ezcontentobject.modified';
                        } break;
                        case 'modified_subnode':
                        {
                            $filterField = 'ezcontentobject_tree.modified_subnode';
                        } break;
                        case 'node_id':
                        {
                            $filterField = 'ezcontentobject_tree.node_id';
                        } break;
                        case 'contentobject_id':
                        {
                            $filterField = 'ezcontentobject_tree.contentobject_id';
                        } break;
                        case 'section':
                        {
                            $filterField = 'ezcontentobject.section_id';
                        } break;
                        case 'state':
                        {
                            // state only supports =, !=, in, and not_in
                            // other operators do not make any sense in this context
                            $hasFilterOperator = true;

                            switch ( $filterType )
                            {
                                case '=' :
                                case '!=':
                                {
                                    $subQueryCondition = 'contentobject_state_id = ' . (int) $filter[2];
                                    $filterOperator = ( $filterType == '=' ? 'IN' : 'NOT IN' );
                                } break;

                                case 'in':
                                case 'not_in' :
                                {
                                    if ( is_array( $filter[2] ) )
                                    {
                                        $subQueryCondition = $db->generateSQLINStatement( $filter[2], 'contentobject_state_id', false, false, 'int' );
                                        $filterOperator = ( $filterType == 'in' ? 'IN' : 'NOT IN' );
                                    }
                                    else
                                    {
                                        $hasFilterOperator = false;
                                    }
                                } break;

                                default :
                                {
                                    $hasFilterOperator = false;
                                    eZDebug::writeError( "Unknown attribute filter type for state: $filterType", __METHOD__ );
                                } break;
                            }

                            if ( $hasFilterOperator )
                            {
                                if ( ( $filterCount - $sortingInfo['sortCount'] ) > 0 )
                                    $attibuteFilterJoinSQL .= " $filterJoinType ";

                                $attibuteFilterJoinSQL .= "ezcontentobject.id $filterOperator (SELECT contentobject_id FROM ezcobj_state_link WHERE $subQueryCondition)";

                                $filterCount++;
                                $justFilterCount++;
                            }

                            continue 2;
                        } break;
                        case 'depth':
                        {
                            $filterField = 'ezcontentobject_tree.depth';
                        } break;
                        case 'class_identifier':
                        {
                            $filterField = 'ezcontentclass.identifier';
                            $filterFieldType = 'string';
                        } break;
                        case 'class_name':
                        {
                            $classNameFilter = eZContentClassName::sqlFilter();
                            $filterField = $classNameFilter['nameField'];
                            $filterFieldType = 'string';
                            $filterSQL['from'] .= " INNER JOIN $classNameFilter[from] ON ($classNameFilter[where])";
                        } break;
                        case 'priority':
                        {
                            $filterField = 'ezcontentobject_tree.priority';
                        } break;
                        case 'name':
                        {
                            $filterField = 'ezcontentobject_name.name';
                            $filterFieldType = 'string';
                        } break;
                        case 'owner':
                        {
                            $filterField = 'ezcontentobject.owner_id';
                        } break;
                        case 'visibility':
                        {
                            $filterValue = ( $filterValue == '1' ) ? 0 : 1;
                            $filterField = 'ezcontentobject_tree.is_invisible';
                        } break;
                        default:
                        {
                            $useAttributeFilter = true;
                        } break;
                    }

                    if ( $useAttributeFilter )
                    {
                        if ( !is_numeric( $filterAttributeID ) )
                            $filterAttributeID = eZContentObjectTreeNode::classAttributeIDByIdentifier( $filterAttributeID );

                        if ( $filterAttributeID === false )
                        {
                            $isFilterValid = false;
                            if( $filterJoinType === 'AND' )
                            {
                                // go out
                                $invalidAttributesFiltersCount = $totalAttributesFiltersCount;
                                break;
                            }

                            ++$invalidAttributesFiltersCount;
                        }
                        else
                        {
                            // Check datatype for filtering
                            $filterDataType = eZContentObjectTreeNode::sortKeyByClassAttributeID( $filterAttributeID );
                            if ( $filterDataType === false )
                            {
                                $isFilterValid = false;
                                if( $filterJoinType === 'AND' )
                                {
                                    // go out
                                    $invalidAttributesFiltersCount = $totalAttributesFiltersCount;
                                    break;
                                }

                                // check next filter
                                ++$invalidAttributesFiltersCount;
                            }
                            else
                            {
                                $sortKey = false;
                                if ( $filterDataType == 'string' )
                                {
                                    $sortKey = 'sort_key_string';
                                    $filterFieldType = 'string';
                                }
                                else
                                {
                                    $sortKey = 'sort_key_int';
                                }

                                $filterField = "a$filterCount.$sortKey";

                                // Use the same joins as we do when sorting,
                                // if more attributes are filtered by we will append them
                                if ( $filterCount >= $sortingInfo['attributeJoinCount'] )
                                {
                                    $filterSQL['from']  .= " INNER JOIN ezcontentobject_attribute a$filterCount ON (a$filterCount.contentobject_id = ezcontentobject.id) ";
                                }

                                // Ref http://issues.ez.no/19190
                                // If language param is set, we must take it into account.
                                if ( $language )
                                {
                                    eZContentLanguage::setPrioritizedLanguages( $language );
                                }
                                $filterSQL['where'] .= "
                                  a$filterCount.contentobject_id = ezcontentobject.id AND
                                  a$filterCount.contentclassattribute_id = $filterAttributeID AND
                                  a$filterCount.version = ezcontentobject_name.content_version AND ";
                                $filterSQL['where'] .= eZContentLanguage::sqlFilter( "a$filterCount", 'ezcontentobject', 'language_id', 'language_mask', false, expExtraLanguageFilter::ATTRIBUTE ). ' AND ';
                                if ( $language )
                                {
                                    eZContentLanguage::clearPrioritizedLanguages();
                                }
                            }
                        }
                    }

                    if ( $isFilterValid )
                    {
                        $hasFilterOperator = true;
                        // Controls quotes around filter value, some filters do this manually
                        $noQuotes = false;

                        switch ( $filterType )
                        {
                            case '=' :
                            {
                                $filterOperator = '=';
                            }break;

                            case '!=' :
                            {
                                $filterOperator = '<>';
                            }break;

                            case '>' :
                            {
                                $filterOperator = '>';
                            }break;

                            case '<' :
                            {
                                $filterOperator = '<';
                            }break;

                            case '<=' :
                            {
                                $filterOperator = '<=';
                            }break;

                            case '>=' :
                            {
                                $filterOperator = '>=';
                            }break;

                            case 'like':
                            case 'not_like':
                            {
                                $filterOperator = ( $filterType == 'like' ? 'LIKE' : 'NOT LIKE' );
                                // The wildcard language is read from the raw value before SQL escaping;
                                // no rule may run on the escaped string.
                                $noQuotes = true;
                                $likeValue = $filter[2];
                                if ( is_array( $likeValue ) || is_object( $likeValue ) )
                                {
                                    eZDebug::writeError( 'like/not_like filter value must be a string', __METHOD__ );
                                    $likeValue = '';
                                }
                                $filterValue = "'" . $db->escapeString( self::likeFilterPattern( $likeValue ) ) . "' ESCAPE '!'";
                            } break;

                            case 'in':
                            case 'not_in' :
                            {
                                $filterOperator = ( $filterType == 'in' ? 'IN' : 'NOT IN' );
                                // Turn off quotes for value, we do this ourselves
                                $noQuotes = true;
                                if ( is_array( $filter[2] ) )
                                {
                                    reset( $filter[2] );
                                    foreach ( $filter[2] as $key => $value )
                                    {
                                        // Non-numerics must be escaped to avoid SQL injection
                                        switch ( $filterFieldType )
                                        {
                                            case 'string':
                                                $filter[2][$key] = "'" . $db->escapeString( $value ) . "'";
                                                break;
                                            case 'integer':
                                            default:
                                                $filter[2][$key] = (int) $value;
                                        }
                                    }
                                    $filterValue = '(' .  implode( ",", $filter[2] ) . ')';
                                }
                                else
                                {
                                    $hasFilterOperator = false;
                                }
                            } break;

                            case 'between':
                            case 'not_between' :
                            {
                                $filterOperator = ( $filterType == 'between' ? 'BETWEEN' : 'NOT BETWEEN' );
                                // Turn off quotes for value, we do this ourselves
                                $noQuotes = true;
                                if ( is_array( $filter[2] ) )
                                {
                                    // Check for non-numerics to avoid SQL injection
                                    if ( !is_numeric( $filter[2][0] ) )
                                        $filter[2][0] = "'" . $db->escapeString( $filter[2][0] ) . "'";
                                    if ( !is_numeric( $filter[2][1] ) )
                                        $filter[2][1] = "'" . $db->escapeString( $filter[2][1] ) . "'";

                                    $filterValue = $filter[2][0] . ' AND ' . $filter[2][1];
                                }
                            } break;

                            default :
                            {
                                $hasFilterOperator = false;
                                eZDebug::writeError( "Unknown attribute filter type: $filterType", __METHOD__ );
                            }break;

                        }
                        if ( $hasFilterOperator )
                        {
                            if ( ( $filterCount - $sortingInfo['sortCount'] ) > 0 )
                                $attibuteFilterJoinSQL .= " $filterJoinType ";

                            $attibuteFilterJoinSQL .= "$filterField $filterOperator ";
                            $attibuteFilterJoinSQL .= $noQuotes ? "$filterValue " : "'$filterValue' ";

                            $filterCount++;
                            $justFilterCount++;
                        }
                    }
                } // end of 'foreach ( $filterArray as $filter )'

                if ( $totalAttributesFiltersCount == $invalidAttributesFiltersCount )
                {
                    eZDebug::writeNotice( "Attribute filter returned false" );
                    $filterSQL = false;
                }
                else
                {
                    if ( $justFilterCount > 0 )
                        $filterSQL['where'] .= "                            ( " . $attibuteFilterJoinSQL . " ) AND ";
                }
            } // end of 'if ( is_array( $filterArray ) )'
        }

        return $filterSQL;
    }

    /**
     * Creates an SQL part to exclude the parent node from a query to fetch children of the node $nodeID, if needed
     *
     * @param int $nodeID
     * @param int|bool $depth
     * @param string $depthOperator
     * @return string
     */
    static function createNotEqParentSQLString( $nodeID, $depth = false, $depthOperator = 'le' )
    {
        $notEqParentString  = '';
        if( !$depth || $depthOperator == 'le' || $depthOperator == 'lt' )
        {
            $notEqParentString  = "ezcontentobject_tree.node_id != " . (int)$nodeID . " AND";
        }

        return $notEqParentString;
    }

    /**
     * Returns an SQL part which makes sure that fetched nodes are (not) part of the given node path
     *
     * @param string $nodePath
     * @param int $nodeDepth
     * @param bool $depth
     * @param string $depthOperator
     * @return string
     */
    static function createPathConditionSQLString( $nodePath, $nodeDepth, $depth = false, $depthOperator = 'le' )
    {
        $pathCondition  = '';
        $depthCondition = '';

        if ( $depth )
        {
            $sqlDepthOperator = '<=';
            if ( $depthOperator )
            {
                if ( $depthOperator == 'lt' )
                {
                    $sqlDepthOperator = '<';
                }
                else if ( $depthOperator == 'gt' )
                {
                    $sqlDepthOperator = '>';
                }
                else if ( $depthOperator == 'le' )
                {
                    $sqlDepthOperator = '<=';
                }
                else if ( $depthOperator == 'ge' )
                {
                    $sqlDepthOperator = '>=';
                }
                else if ( $depthOperator == 'eq' )
                {
                    $sqlDepthOperator = '=';
                }
            }

            $nodeDepth += $depth;
            $depthCondition = ' ezcontentobject_tree.depth '. $sqlDepthOperator . ' ' . $nodeDepth . '  and ';
        }

        $pathCondition = " ezcontentobject_tree.path_string like '$nodePath%' and $depthCondition ";
        return $pathCondition;
    }

    /**
     * Returns an SQL part which makes sure that fetched nodes are (not) part of the given node path
     * and not the parent node
     *
     * @param string $outPathConditionStr
     * @param string $outNotEqParentStr
     * @param int $nodeID
     * @param bool $depth
     * @param string $depthOperator
     * @param string[]|null $outNodePaths The path strings of the given nodes when they were loaded for the condition,
     *        null when a parent_node_id condition sufficed (children only) and they were not
     * @return bool
     */
    static function createPathConditionAndNotEqParentSQLStrings( &$outPathConditionStr, &$outNotEqParentStr, $nodeID, $depth = false, $depthOperator = 'le', &$outNodePaths = null )
    {
        $outNodePaths = null;
        if ( !$depthOperator )
        {
            $depthOperator = 'le';
        }

        // check if we are only fetching children
        // - depth (lower than or) eqaul to 1
        // - depth lower than 2 = depth equal to 1
        $onlyChildren = ( $depth === 1 && ( $depthOperator === 'le' || $depthOperator === 'eq'  ) ) ||
                        ( $depth === 2 && $depthOperator === 'lt' );

        if ( is_array( $nodeID ) && count( $nodeID ) == 1 )
        {
            $nodeID = $nodeID[0];
        }

        if ( is_array( $nodeID ) )
        {
            $outNotEqParentStr = '';

            // a parent_node_id condition suffits when only fetching children
            if ( $onlyChildren )
            {
                $db = eZDB::instance();
                $outPathConditionStr = $db->generateSQLINStatement( $nodeID, 'ezcontentobject_tree.parent_node_id', false, true, 'int' ) . ' and';
            }
            else
            {
                $nodeIDList             = $nodeID;
                $sqlPartForOneNodeList  = array();
                $nodePaths              = array();

                foreach ( $nodeIDList as $nodeID )
                {
                    $nodeID         = (int)$nodeID;
                    $node           = eZContentObjectTreeNode::fetch( $nodeID, false, false );
                    if ( !is_array( $node ) )
                        return false;

                    $nodePath       = $node['path_string'];
                    $nodePaths[]    = $nodePath;
                    $nodeDepth      = $node['depth'];
                    $depthCond      = '';
                    if ( $depth )
                    {
                        $sqlDepthOperator = '<=';
                        if ( $depthOperator )
                        {
                            if ( $depthOperator == 'lt' )
                            {
                                $sqlDepthOperator = '<';
                            }
                            else if ( $depthOperator == 'gt' )
                            {
                                $sqlDepthOperator = '>';
                            }
                            else if ( $depthOperator == 'le' )
                            {
                                $sqlDepthOperator = '<=';
                            }
                            else if ( $depthOperator == 'ge' )
                            {
                                $sqlDepthOperator = '>=';
                            }
                            else if ( $depthOperator == 'eq' )
                            {
                                $sqlDepthOperator = '=';
                            }
                        }
                        $nodeDepth += $depth;
                        $depthCond = ' and ezcontentobject_tree.depth '. $sqlDepthOperator . ' ' . $nodeDepth . ' ';
                    }

                    $requireNotEqParentStr      = !$depth || $depthOperator == 'le' || $depthOperator == 'lt';
                    $notEqParentStr             = $requireNotEqParentStr ? " and ezcontentobject_tree.node_id != $nodeID " : '';
                    $sqlPartForOneNodeList[]    = " ( ezcontentobject_tree.path_string like '$nodePath%'   $depthCond $notEqParentStr ) ";
                }
                $outPathConditionStr = implode( ' or ', $sqlPartForOneNodeList );
                $outPathConditionStr = ' (' . $outPathConditionStr . ') and';
                $outNodePaths = $nodePaths;
            }
        }
        else
        {
            if ( $nodeID == 0 )
            {
                return false;
            }

            // a parent_node_id condition suffits when only fetching children
            if ( $onlyChildren )
            {
                $outNotEqParentStr = '';
                $outPathConditionStr = 'ezcontentobject_tree.parent_node_id = ' . (int) $nodeID . ' and';
            }
            else
            {
                $node = eZContentObjectTreeNode::fetch( $nodeID, false, false );
                if ( !is_array( $node ) )
                    return false;

                $nodePath   = $node['path_string'];
                $nodeDepth  = $node['depth'];

                $outNotEqParentStr   = eZContentObjectTreeNode::createNotEqParentSQLString( $nodeID, $depth, $depthOperator );
                $outPathConditionStr = eZContentObjectTreeNode::createPathConditionSQLString( $nodePath, $nodeDepth, $depth, $depthOperator );
                $outNodePaths        = array( $nodePath );
            }
        }

        return true;
    }

    /*!
        \a static
    */
    static function createGroupBySQLStrings( &$outGroupBySelectText, &$outGroupByText, $groupBy )
    {
        if ( $groupBy )
        {
            if ( isset( $groupBy['field'] ) and isset( $groupBy['type'] ) )
            {
                $groupByField       = $groupBy['field'];
                $groupByFieldType   = $groupBy['type'];

                switch ( $groupByField )
                {
                    case 'published':
                    {
                        $groupBySelect = eZContentObjectTreeNode::subTreeGroupByDateField( "ezcontentobject." . $groupByField, $groupByFieldType );
                        $groupBySelect['field'] = "ezcontentobject." . $groupByField;
                    } break;
                    case 'modified':
                    {
                        $groupBySelect = eZContentObjectTreeNode::subTreeGroupByDateField( "ezcontentobject." . $groupByField, $groupByFieldType );
                        $groupBySelect['field'] = "ezcontentobject." . $groupByField;
                    } break;
                }

                $outGroupBySelectText = ", " . $groupBySelect['select'];
                $outGroupByText = "GROUP BY " . $groupBySelect['group_field'];
            }
        }
    }

    /**
     * @deprecated Since 5.0
     */
    static function createVersionNameTablesSQLString( $useVersionName )
    {
        eZDebug::writeStrict( 'Method ' . __METHOD__ . ' has been deprecated in 5.0', 'Deprecation' );

        $versionNameTables = '';

        if ( $useVersionName )
        {
            $versionNameTables = ' INNER JOIN ezcontentobject_name ';
        }

        return $versionNameTables;
    }

    /**
     * @deprecated Since 5.0
     */
    static function createVersionNameTargetsSQLString( $useVersionName )
    {
        eZDebug::writeStrict( 'Method ' . __METHOD__ . ' has been deprecated in 5.0', 'Deprecation' );

        $versionNameTargets = '';

        if ( $useVersionName )
        {
            $versionNameTargets = ', ezcontentobject_name.name as name,  ezcontentobject_name.real_translation ';
        }

        return $versionNameTargets;
    }

    /**
     * @deprecated Since 5.0
     */
    static function createVersionNameJoinsSQLString( $useVersionName, $includeAnd = true, $onlyTranslated = false, $lang = false, $treeTableName = 'ezcontentobject_tree' )
    {
        eZDebug::writeStrict( 'Method ' . __METHOD__ . ' has been deprecated in 5.0', 'Deprecation' );

        $versionNameJoins = '';
        if ( $useVersionName )
        {
            if ( $includeAnd )
            {
                $versionNameJoins .= ' AND ';
            }
            $versionNameJoins .= " $treeTableName.contentobject_id = ezcontentobject_name.contentobject_id and
                                   $treeTableName.contentobject_version = ezcontentobject_name.content_version and ";
            $versionNameJoins .= eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );
        }
        return $versionNameJoins;
    }

    /**
     * Whether the permission condition of a fetch is built from the shortened limitation list
     * (site.ini [RoleSettings] PermissionSQLOptimization, enabled unless set to disabled).
     *
     * @return bool
     */
    static function permissionSQLOptimization()
    {
        $ini = eZINI::instance();
        return !$ini->hasVariable( 'RoleSettings', 'PermissionSQLOptimization' ) ||
               $ini->variable( 'RoleSettings', 'PermissionSQLOptimization' ) !== 'disabled';
    }

    /**
     * site.ini [ContentSettings] NodeListDistinct: 'auto' (the default, also when the setting is missing) or 'always'.
     * Any other value counts as 'always', the behaviour every release before had.
     *
     * @return string 'auto' or 'always'
     */
    static function nodeListDistinctMode()
    {
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'ContentSettings', 'NodeListDistinct' ) )
        {
            return self::NODE_LIST_DISTINCT_AUTO;
        }
        $mode = strtolower( trim( (string)$ini->variable( 'ContentSettings', 'NodeListDistinct' ) ) );
        return $mode === self::NODE_LIST_DISTINCT_AUTO ? self::NODE_LIST_DISTINCT_AUTO : self::NODE_LIST_DISTINCT_ALWAYS;
    }

    /**
     * Whether a node list query (subTreeByNodeID(), subTreeCountByNodeID(), subTreeMultiPaths()) needs DISTINCT.
     *
     * The query always joins ezcontentobject_tree to ezcontentobject (its primary key id), to ezcontentclass (its
     * primary key id and version, version 0) and to ezcontentobject_name (the object's version, with the language
     * condition of eZContentLanguage::sqlFilter()). Each node row then meets one object row and one class row. The
     * language condition lets through one name row of the version at most: the rows of two prioritized languages
     * cannot both pass, as the weight of the higher one is more than the sum of all lower weights and the always
     * available bit; a row of a language that is not prioritized passes only with the always available bit and when
     * the object has no prioritized language at all, and one name row of a version carries that bit, the row of the
     * object's initial language. So every node gives one row, and DISTINCT has nothing to remove: it only makes the
     * database collect every matching row in a temporary table before it can sort and apply the limit.
     *
     * Anything else that adds a table can give a node more rows, and keeps DISTINCT: a sort that joins a table (an
     * attribute, the class name, an object state), an attribute filter that joins one (an attribute, the class
     * name), an extended attribute filter (its tables, joins, columns or GROUP BY), a permission condition that joins
     * (a Group limitation's temporary table, StateGroup limitations) and a GROUP BY. StateGroup limitations no longer
     * join (EXISTS conditions, permissionStateIDList()) but keep DISTINCT ('distinct' of the permission part): with
     * the joins of before, DISTINCT decided the order of nodes with the same sort value, and pages of a list keep it.
     * Conditions in the WHERE clause (node and object columns, path, depth, class, section, owner, visibility, main
     * node only, name filter, the Subtree, Node, Class, Section and Owner limitations) never add a row and do not
     * count.
     *
     * @param array $parts the parts of the query as the builders return them, all optional:
     *                     'sorting' (createSortingSQLStrings()), 'attribute_filter' (createAttributeFilterSQLStrings()),
     *                     'extended_attribute_filter' (createExtendedAttributeFilterSQLStrings()),
     *                     'permission' (createPermissionCheckingSQL()), 'group_by' (the GROUP BY text)
     * @param string|null $mode 'auto' or 'always'; null reads site.ini [ContentSettings] NodeListDistinct
     * @return bool true when the query keeps DISTINCT
     */
    static function nodeListNeedsDistinct( array $parts, $mode = null )
    {
        if ( $mode === null )
        {
            $mode = self::nodeListDistinctMode();
        }
        if ( $mode !== self::NODE_LIST_DISTINCT_AUTO )
        {
            return true;
        }

        $joining = array(
            'sorting'                   => array( 'attributeFromSQL', 'attributeTargetSQL', 'attributeWhereSQL' ),
            'attribute_filter'          => array( 'from' ),
            'extended_attribute_filter' => array( 'tables', 'joins', 'columns', 'group_by' ),
            'permission'                => array( 'from', 'temp_tables', 'distinct' ),
        );
        foreach ( $joining as $part => $keys )
        {
            if ( !isset( $parts[$part] ) )
            {
                continue;
            }
            // a builder that did not return its array: nothing is known about it
            if ( !is_array( $parts[$part] ) )
            {
                return true;
            }
            foreach ( $keys as $key )
            {
                if ( !isset( $parts[$part][$key] ) )
                {
                    continue;
                }
                $value = $parts[$part][$key];
                if ( is_array( $value ) ? count( $value ) > 0 : trim( (string)$value ) !== '' )
                {
                    return true;
                }
            }
        }
        if ( isset( $parts['group_by'] ) && trim( (string)$parts['group_by'] ) !== '' )
        {
            return true;
        }
        return false;
    }

    /**
     * ORs the parts of a permission condition. Up to PERMISSION_SQL_OR_GROUP_SIZE parts this is the plain OR the
     * condition always had; beyond, the parts are put into parenthesised groups of that size (and the groups into
     * groups again), so that no OR chain is longer than that. The database reads a chain of n ORs as an expression
     * n levels deep, and SQLite refuses one deeper than 1000 levels ("Expression tree is too large"); the groups
     * keep a condition of a million parts below 400 levels. The parts and their meaning do not change.
     *
     * @param string[] $parts
     * @return string
     */
    static function permissionSQLOr( array $parts )
    {
        if ( count( $parts ) <= self::PERMISSION_SQL_OR_GROUP_SIZE )
        {
            return implode( ' OR ', $parts );
        }
        $groups = array();
        foreach ( array_chunk( $parts, self::PERMISSION_SQL_OR_GROUP_SIZE ) as $chunk )
        {
            $groups[] = '( ' . implode( ' OR ', $chunk ) . ' )';
        }

        return self::permissionSQLOr( $groups );
    }

    /**
     * The ids of the states of the object state group with the identifier given, for the condition of a StateGroup_
     * limitation (createPermissionCheckingSQL()).
     *
     * The condition joined three tables for a state group: ezcobj_state_link, ezcobj_state_group (by its identifier)
     * and ezcobj_state (the state of the link, of that group), and asked for the id of the joined state. With the ids
     * of the group's states known, no table is joined: the whole condition asks that the object has a state link of
     * the group (EXISTS, what the inner join asked of every policy) and a policy that it has a link to one of its
     * states (EXISTS; a value that is no state of the group matched no joined state, and is left out). The nodes are
     * the same, and so is their order: the list keeps DISTINCT, which decides the order of nodes with the same sort
     * value (nodeListNeedsDistinct()).
     *
     * PostgreSQL searches the order of every joined table at each statement: the node list of an anonymous visitor
     * with a state limitation and 15 subtrees (seven tables) took 45 to 110 ms to plan and 1 to 19 ms to run; without
     * the three tables it takes 6 to 18 ms to plan (a count 2 to 3 ms instead of 6 to 16) and 1 to 9 ms to run.
     *
     * The ids are read once per request (expRequestObjectCache, forgotten at every write to a state table).
     *
     * @param string $groupIdentifier
     * @return int[]|bool The ids, sorted; an empty array when there is no such group or it has no state; false when
     *         they could not be read (the caller then joins the three tables)
     */
    static function permissionStateIDList( $groupIdentifier )
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            return false;
        }
        return expRequestObjectCache::remember( 'permission_state_ids', (string)$groupIdentifier, function() use ( $db, $groupIdentifier )
        {
            $rows = $db->arrayQuery( 'SELECT ezcobj_state.id FROM ezcobj_state, ezcobj_state_group ' .
                                     'WHERE ezcobj_state.group_id = ezcobj_state_group.id ' .
                                     "AND ezcobj_state_group.identifier = '" . $db->escapeString( (string)$groupIdentifier ) . "'" );
            if ( !is_array( $rows ) )
            {
                return false;
            }
            $ids = array();
            foreach ( $rows as $row )
            {
                $ids[] = (int)( isset( $row['id'] ) ? $row['id'] : reset( $row ) );
            }
            $ids = array_values( array_unique( $ids ) );
            sort( $ids );
            return $ids;
        } );
    }

    /**
     * Merges the policies of a limitation list that differ only in their User_Subtree limitation.
     *
     * A role assigned for a subtree adds a User_Subtree limitation to each of its policies, so a role assigned
     * for 120 subtrees brings every policy 120 times. The policies of a list are ORed and the values of one
     * limitation are ORed as well, so these policies are the same as one policy with all their subtrees. The
     * permission condition shrinks accordingly; SQLite refused a condition of 1000 policies and more.
     *
     * The last lists merged are remembered: a list of the current user arrives for every fetch, and comparing it
     * with the same array costs nothing.
     *
     * @param array|bool $limitationList The list of getLimitationList()
     * @return array|bool The merged list, a policy keeping the key of its first occurrence
     */
    static function mergeLimitationList( $limitationList )
    {
        if ( !is_array( $limitationList ) || count( $limitationList ) < 2 )
        {
            return $limitationList;
        }
        foreach ( self::$mergedLimitationLists as $merged )
        {
            if ( $merged[0] === $limitationList )
            {
                return $merged[1];
            }
        }

        $mergedList = array();
        $keyByRest = array();
        foreach ( $limitationList as $policyKey => $limitationArray )
        {
            if ( !is_array( $limitationArray ) || !isset( $limitationArray['User_Subtree'] ) || !is_array( $limitationArray['User_Subtree'] ) )
            {
                $mergedList[$policyKey] = $limitationArray;
                continue;
            }
            $rest = $limitationArray;
            unset( $rest['User_Subtree'] );
            $restKey = serialize( $rest );
            if ( isset( $keyByRest[$restKey] ) )
            {
                foreach ( $limitationArray['User_Subtree'] as $pathString )
                {
                    $mergedList[$keyByRest[$restKey]]['User_Subtree'][] = $pathString;
                }
                continue;
            }
            $keyByRest[$restKey] = $policyKey;
            $mergedList[$policyKey] = $limitationArray;
        }
        foreach ( $keyByRest as $policyKey )
        {
            $mergedList[$policyKey]['User_Subtree'] = array_values( array_unique( $mergedList[$policyKey]['User_Subtree'] ) );
        }

        array_unshift( self::$mergedLimitationLists, array( $limitationList, $mergedList ) );
        array_splice( self::$mergedLimitationLists, 4 );

        return $mergedList;
    }

    /**
     * Leaves out of a limitation list what cannot give access to a node of a fetch.
     *
     * Every node a subtree fetch returns lies under one of the paths given. A Subtree or User_Subtree value is
     * compared with the path of a node as its start, so a value that neither starts with one of these paths nor
     * begins one of them matches no node of the fetch; a policy whose values of such a limitation are all left out
     * gives no access there and is left out. Subtree is ORed with Node, so a policy with a Node limitation keeps
     * it. With a class filter that includes classes, a policy for other classes only is left out, with one that
     * excludes classes a policy for these classes only; a Class limitation without values adds no condition and
     * leaves nothing out, and class ids are compared as numbers, as the database compares them. Values other than a
     * path of node ids are kept as they are.
     *
     * createPermissionCheckingSQL() writes "0 = 1" when no policy is left, and also when the policies left add no
     * condition (only limitations a read ignores): such policies were left out of the OR before as well.
     *
     * @param array $limitationList A list of policies
     * @param string[]|null $nodePaths The paths the fetched nodes lie under; null when they are not known
     * @param string|bool $classFilterType 'include', 'exclude' or false
     * @param array $classIDList The ids of the classes of the class filter
     * @return array The policies that can give access; an empty array when none can
     */
    static function pruneLimitationList( array $limitationList, $nodePaths, $classFilterType = false, array $classIDList = array() )
    {
        $prunedList = array();
        foreach ( $limitationList as $policyKey => $limitationArray )
        {
            if ( !is_array( $limitationArray ) )
            {
                $prunedList[$policyKey] = $limitationArray;
                continue;
            }
            if ( is_array( $nodePaths ) && count( $nodePaths ) > 0 )
            {
                if ( isset( $limitationArray['User_Subtree'] ) && is_array( $limitationArray['User_Subtree'] ) )
                {
                    $limitationArray['User_Subtree'] = self::pathValuesUnderPaths( $limitationArray['User_Subtree'], $nodePaths );
                    if ( count( $limitationArray['User_Subtree'] ) == 0 )
                    {
                        continue;
                    }
                }
                if ( isset( $limitationArray['Subtree'] ) && is_array( $limitationArray['Subtree'] ) )
                {
                    $limitationArray['Subtree'] = self::pathValuesUnderPaths( $limitationArray['Subtree'], $nodePaths );
                    if ( count( $limitationArray['Subtree'] ) == 0 )
                    {
                        if ( !isset( $limitationArray['Node'] ) )
                        {
                            continue;
                        }
                        unset( $limitationArray['Subtree'] );
                    }
                }
            }
            // A Class limitation without values adds no condition (createPermissionCheckingSQL() skips it), so it
            // narrows nothing here either. The values are compared as the database compares them: the policy's as
            // integers (intval() in the condition), those of the filter as the numbers the filter puts into the query.
            if ( isset( $limitationArray['Class'] ) && is_array( $limitationArray['Class'] ) && count( $limitationArray['Class'] ) > 0 &&
                 count( $classIDList ) > 0 && ( $classFilterType === 'include' || $classFilterType === 'exclude' ) )
            {
                $filterClassIDs = array();
                foreach ( $classIDList as $classID )
                {
                    if ( is_numeric( $classID ) && (float)$classID == (int)$classID )
                    {
                        $filterClassIDs[(int)$classID] = true;
                    }
                }
                $matching = 0;
                foreach ( $limitationArray['Class'] as $policyClassID )
                {
                    if ( isset( $filterClassIDs[intval( $policyClassID )] ) )
                    {
                        $matching++;
                    }
                }
                if ( $classFilterType === 'include' && $matching == 0 )
                {
                    continue;
                }
                if ( $classFilterType === 'exclude' && $matching == count( $limitationArray['Class'] ) )
                {
                    continue;
                }
            }
            $prunedList[$policyKey] = $limitationArray;
        }

        return $prunedList;
    }

    /**
     * The values of a Subtree or User_Subtree limitation that can match a node under one of the paths.
     *
     * @param array $pathValues The values of the limitation
     * @param string[] $nodePaths
     * @return array
     */
    protected static function pathValuesUnderPaths( array $pathValues, array $nodePaths )
    {
        $kept = array();
        foreach ( $pathValues as $pathValue )
        {
            if ( !is_string( $pathValue ) || !preg_match( '#^[0-9/]+$#', $pathValue ) )
            {
                $kept[] = $pathValue;
                continue;
            }
            foreach ( $nodePaths as $nodePath )
            {
                if ( strncmp( $pathValue, $nodePath, strlen( $nodePath ) ) === 0 ||
                     strncmp( $nodePath, $pathValue, strlen( $pathValue ) ) === 0 )
                {
                    $kept[] = $pathValue;
                    break;
                }
            }
        }

        return $kept;
    }

    /**
     * What a subtree fetch tells the permission condition about the nodes it returns, for pruneLimitationList().
     *
     * The paths come from createPathConditionAndNotEqParentSQLStrings(). A fetch of children only does not load
     * them; they are looked up when the list has so many subtree values that a smaller condition is worth a query.
     *
     * @param array|bool $limitationList The list of getLimitationList()
     * @param int|int[] $nodeID The node or nodes the fetch starts from
     * @param string[]|null $nodePaths Their paths when known
     * @param array $params The fetch parameters, for ClassFilterType and ClassFilterArray
     * @return array For createPermissionCheckingSQL(): 'paths', 'class_filter_type' and 'class_ids'
     */
    static function permissionFetchScope( $limitationList, $nodeID, $nodePaths, $params )
    {
        if ( !is_array( $limitationList ) || count( $limitationList ) == 0 || !self::permissionSQLOptimization() )
        {
            return array();
        }

        if ( $nodePaths === null )
        {
            $pathValueCount = 0;
            foreach ( self::mergeLimitationList( $limitationList ) as $limitationArray )
            {
                foreach ( array( 'Subtree', 'User_Subtree' ) as $identifier )
                {
                    if ( isset( $limitationArray[$identifier] ) && is_array( $limitationArray[$identifier] ) )
                    {
                        $pathValueCount += count( $limitationArray[$identifier] );
                    }
                }
            }
            if ( $pathValueCount >= self::PERMISSION_PATH_LOOKUP_MIN_VALUES )
            {
                $nodeIDList = array_map( 'intval', (array)$nodeID );
                $rows = eZDB::instance()->arrayQuery( 'SELECT path_string FROM ezcontentobject_tree WHERE ' .
                                                      eZDB::instance()->generateSQLINStatement( $nodeIDList, 'node_id', false, true, 'int' ) );
                if ( is_array( $rows ) && count( $rows ) == count( array_unique( $nodeIDList ) ) )
                {
                    $nodePaths = array_column( $rows, 'path_string' );
                }
            }
        }

        // Read as the fetches read it: a loose comparison, 'include' first (true counts as 'include')
        $classFilterType = isset( $params['ClassFilterType'] ) ? $params['ClassFilterType'] : false;
        if ( $classFilterType == 'include' )
        {
            $classFilterType = 'include';
        }
        else if ( $classFilterType == 'exclude' )
        {
            $classFilterType = 'exclude';
        }
        else
        {
            $classFilterType = false;
        }
        $classIDList = array();
        if ( $classFilterType &&
             isset( $params['ClassFilterArray'] ) && is_array( $params['ClassFilterArray'] ) )
        {
            // The ids of the class filter as createClassFilteringSQLString() puts them into the query.
            foreach ( $params['ClassFilterArray'] as $classID )
            {
                if ( is_string( $classID ) && !is_numeric( $classID ) )
                {
                    $classID = eZContentClass::classIDByIdentifier( $classID );
                }
                if ( is_numeric( $classID ) )
                {
                    $classIDList[] = $classID;
                }
            }
        }

        return array( 'paths' => $nodePaths, 'class_filter_type' => $classFilterType, 'class_ids' => $classIDList );
    }

    /**
     * Returns the permission condition of a fetch: the joins, the WHERE part and the temporary tables it needs.
     *
     * The policies are merged first (mergeLimitationList()); with a fetch scope (permissionFetchScope()) the
     * policies that cannot give access to a fetched node are left out (pruneLimitationList()). When none is left,
     * the condition matches no node.
     *
     * false, the list of a user without any content/read policy (accessWord 'no', also when every read of the
     * access array failed), gives a condition no node meets. An empty array (accessWord 'yes', or a fetch given an
     * empty Limitation) gives no condition: every node.
     *
     * @param array|bool $limitationList The list of getLimitationList(): false for no read access, an empty array
     *        for full access
     * @param string $treeTableName
     * @param string $tableAliasName
     * @param array $fetchScope What the fetch tells about its nodes, from permissionFetchScope()
     * @return array 'from', 'where' and 'temp_tables'; 'distinct' (true) when the list keeps DISTINCT without a join
     *         (StateGroup limitations, see nodeListNeedsDistinct())
     */
    static function createPermissionCheckingSQL( $limitationList, $treeTableName = 'ezcontentobject_tree', $tableAliasName = 'ezcontentobject_tree', $fetchScope = array() )
    {
        if ( $limitationList === false )
        {
            // No read access at all: not one node. The empty condition this returned before listed every node.
            return array( 'from' => '', 'where' => ' AND 0 = 1 ', 'temp_tables' => array() );
        }

        $db = eZDB::instance();

        $sqlPermissionCheckingFrom = '';
        $sqlPermissionCheckingWhere = '';
        $sqlPermissionTempTables = array();
        $groupPermTempTable = false;
        $createdStateAliases = array();
        $stateGroupStates = array();
        $stateExistsConditions = array();

        $optimized = false;
        $prunedPolicies = false;
        if ( is_array( $limitationList ) && count( $limitationList ) > 0 && self::permissionSQLOptimization() )
        {
            $optimized = true;
            $givenCount = count( $limitationList );
            $limitationList = self::mergeLimitationList( $limitationList );
            $mergedCount = count( $limitationList );
            if ( isset( $fetchScope['paths'] ) || !empty( $fetchScope['class_ids'] ) )
            {
                $limitationList = self::pruneLimitationList( $limitationList,
                                                             isset( $fetchScope['paths'] ) ? $fetchScope['paths'] : null,
                                                             isset( $fetchScope['class_filter_type'] ) ? $fetchScope['class_filter_type'] : false,
                                                             isset( $fetchScope['class_ids'] ) ? $fetchScope['class_ids'] : array() );
                $prunedPolicies = count( $limitationList ) < $mergedCount;
            }
            // debug.ini [GeneralCondition] kernel-content-treenode=enabled shows what each fetch used
            eZDebugSetting::writeDebug( 'kernel-content-treenode', "$givenCount policies given, $mergedCount merged, " .
                                        count( $limitationList ) . ' in the condition' . ( isset( $fetchScope['paths'] ) ? ' (paths ' . implode( ' ', (array)$fetchScope['paths'] ) . ')' : '' ),
                                        __METHOD__ );
            if ( count( $limitationList ) == 0 )
            {
                return array( 'from' => '', 'where' => ' AND 0 = 1 ', 'temp_tables' => array() );
            }
        }

        if ( is_array( $limitationList ) && count( $limitationList ) > 0 )
        {
            $sqlParts = array();
            foreach( $limitationList as $limitationArray )
            {
                $sqlPartPart = array();
                $sqlPartPartPart = array();
                $sqlPlacementPart = array();

                foreach ( array_keys( $limitationArray ) as $ident )
                {
                    switch( $ident )
                    {
                        case 'Class':
                        {
                            if ( is_array( $limitationArray[$ident] ) && count( $limitationArray[$ident] ) > 0 )
                                $sqlPartPart[] = 'ezcontentobject.contentclass_id in (' . implode( ', ', array_map( 'intval', $limitationArray[$ident] ) ) . ')';
                        } break;

                        case 'Section':
                        case 'User_Section':
                        {
                            if ( is_array( $limitationArray[$ident] ) && count( $limitationArray[$ident] ) > 0 )
                                $sqlPartPart[] = 'ezcontentobject.section_id in (' . implode( ', ', array_map( 'intval', $limitationArray[$ident] ) ) . ')';
                        } break;

                        case 'Owner':
                        {
                            $user = eZUser::currentUser();
                            $userID = $user->attribute( 'contentobject_id' );
                            $sqlPartPart[] = "ezcontentobject.owner_id = '" . $db->escapeString( $userID ) . "'";
                        } break;

                        case 'Group':
                        {
                            if ( !$groupPermTempTable )
                            {
                                $user = eZUser::currentUser();
                                $userContentObject = $user->attribute( 'contentobject' );
                                $parentList = $userContentObject->attribute( 'parent_nodes' );

                                $groupPermTempTable = $db->generateUniqueTempTableName( 'ezgroup_perm_tmp_%' );
                                $sqlPermissionTempTables[] = $groupPermTempTable;

                                $db->createTempTable( "CREATE TEMPORARY TABLE $groupPermTempTable ( user_id int NOT NULL PRIMARY KEY )" );
                                $db->query( "INSERT INTO $groupPermTempTable
                                                    SELECT DISTINCT contentobject_id AS user_id
                                                    FROM     ezcontentobject_tree
                                                    WHERE    parent_node_id IN ("  . implode( ', ', $parentList ) . ')',
                                            eZDBInterface::SERVER_SLAVE );

                                $sqlPermissionCheckingFrom .= " LEFT JOIN $groupPermTempTable ON $groupPermTempTable.user_id = ezcontentobject.owner_id";
                            }
                            $sqlPartPart[] = "ezcontentobject.owner_id = $groupPermTempTable.user_id";
                        } break;

                        case 'Node':
                        {
                            $sqlPlacementPart[] = $tableAliasName . '.node_id in (' . implode( ', ', array_map( 'intval', $limitationArray[$ident] ) ) . ')';
                        } break;

                        case 'Subtree':
                        {
                            $sqlSubtreePart = array();
                            foreach ( $limitationArray[$ident] as $limitationPathString )
                            {
                                $safePathString = $db->escapeString( $limitationPathString );
                                $sqlSubtreePart[] = "$tableAliasName.path_string like '$safePathString%'";
                            }
                            $sqlPlacementPart[] = $optimized ? self::permissionSQLOr( $sqlSubtreePart ) : implode( ' OR ', $sqlSubtreePart );
                        } break;

                        case 'User_Subtree':
                        {
                            $sqlPartUserSubtree = array();
                            foreach ( $limitationArray[$ident] as $limitationPathString )
                            {
                                $safePathString = $db->escapeString( $limitationPathString );
                                $sqlPartUserSubtree[] = "$tableAliasName.path_string like '$safePathString%'";
                            }
                            // ANDed with the other limitations of the policy: more than one value (a merged policy)
                            // needs the parentheses, or "Class AND a OR b" would give b to every class
                            if ( count( $sqlPartUserSubtree ) > 1 )
                            {
                                $sqlPartPart[] = '( ' . ( $optimized ? self::permissionSQLOr( $sqlPartUserSubtree ) : implode( ' OR ', $sqlPartUserSubtree ) ) . ' )';
                            }
                            else
                            {
                                $sqlPartPart[] = implode( ' OR ', $sqlPartUserSubtree );
                            }
                        } break;

                        default:
                        {
                            if ( strncmp( $ident, 'StateGroup_', 11 ) === 0 )
                            {
                                $stateIdentifier = substr( $ident, 11 );

                                if ( !isset( $createdStateAliases[$stateIdentifier] ) )
                                {
                                    $stateIndex = count( $createdStateAliases );
                                }
                                else
                                {
                                    $stateIndex = $createdStateAliases[$stateIdentifier];
                                }
                                $stateTable = "ezcobj_state_{$stateIndex}_perm";

                                if ( !isset( $createdStateAliases[$stateIdentifier] ) )
                                {
                                    $createdStateAliases[$stateIdentifier] = $stateIndex;
                                    $stateLinkTable =  "ezcobj_state_lnk_{$stateIndex}_perm";
                                    $stateGroupTable = "ezcobj_state_grp_{$stateIndex}_perm";

                                    // The states of the group as numbers: no joined table at all (permissionStateIDList());
                                    // the three tables are joined as before when they cannot be read
                                    $stateIDList = $optimized ? self::permissionStateIDList( $stateIdentifier ) : false;
                                    $stateGroupStates[$stateIdentifier] = $stateIDList;
                                    if ( is_array( $stateIDList ) )
                                    {
                                        // the object has a state of the group: what the inner join asked of every node
                                        $stateExistsConditions[] = count( $stateIDList ) > 0
                                            ? "EXISTS (SELECT 1 FROM ezcobj_state_link $stateLinkTable WHERE $stateLinkTable.contentobject_id = ezcontentobject.id AND " .
                                              $db->generateSQLINStatement( $stateIDList, "$stateLinkTable.contentobject_state_id", false, true, 'int' ) . ')'
                                            : '0 = 1';
                                    }
                                    else
                                    {
                                        $sqlPermissionCheckingFrom .=
                                            " INNER JOIN ezcobj_state_link $stateLinkTable ON ($stateLinkTable.contentobject_id = ezcontentobject.id) " .
                                            " INNER JOIN ezcobj_state_group $stateGroupTable ON ($stateGroupTable.identifier = '" . $db->escapeString( $stateIdentifier ) . "') " .
                                            " INNER JOIN ezcobj_state $stateTable ON ($stateTable.id = $stateLinkTable.contentobject_state_id AND $stateTable.group_id = $stateGroupTable.id) ";
                                    }
                                }

                                $stateValues = array_map( 'intval', $limitationArray[$ident] );
                                if ( is_array( $stateGroupStates[$stateIdentifier] ) )
                                {
                                    // a state of the object in the group that is one of the values; a value of another
                                    // group never matched the joined state, and is left out
                                    $stateValues = array_values( array_intersect( array_unique( $stateValues ), $stateGroupStates[$stateIdentifier] ) );
                                    if ( count( $stateValues ) == 0 )
                                    {
                                        $sqlPartPart[] = '1 = 0';
                                    }
                                    else
                                    {
                                        $sqlPartPart[] = "EXISTS (SELECT 1 FROM ezcobj_state_link $stateTable WHERE $stateTable.contentobject_id = ezcontentobject.id AND " .
                                                         ( count( $stateValues ) > 1
                                                             ? $db->generateSQLINStatement( $stateValues, "$stateTable.contentobject_state_id" )
                                                             : "$stateTable.contentobject_state_id = " . $stateValues[0] ) . ')';
                                    }
                                }
                                else if ( count( $stateValues ) > 1 )
                                {
                                    $sqlPartPart[] = $db->generateSQLINStatement( $stateValues, "$stateTable.id" );
                                }
                                else
                                {
                                    $sqlPartPart[] = "$stateTable.id = " . ( count( $stateValues ) > 0 ? $stateValues[0] : 0 );
                                }
                            }
                            // A limitation of an extension: the condition of its handler. Without one the policy
                            // gives no access here, as in checkAccess(); ignoring the limitation listed objects
                            // that checkAccess() then refused. Kernel limitations of other functions (Language,
                            // ParentClass, ...) do not narrow a read and stay out.
                            else if ( !ezpContentLimitation::isKernelLimitation( $ident ) )
                            {
                                $sqlPartPart[] = ezpContentLimitation::permissionSQL( $ident, $limitationArray[$ident], $tableAliasName );
                            }
                        }
                    }
                }
                if ( $sqlPlacementPart )
                {
                    $sqlPartPart[] = '( ( ' . implode( ' ) OR ( ', $sqlPlacementPart ) . ' ) )';
                }
                if ( $sqlPartPartPart )
                {
                    $sqlPartPart[] = '( ' . implode( ' ) OR ( ', $sqlPartPartPart ) . ' )';
                }
                if ( count( $sqlPartPart ) > 0 )
                    $sqlParts[] = implode( ' AND ', $sqlPartPart );
            }
            if ( count( $sqlParts ) > 0 )
            {
                if ( $optimized )
                {
                    $wrappedParts = array();
                    foreach ( $sqlParts as $sqlPart )
                    {
                        $wrappedParts[] = '(' . $sqlPart . ')';
                    }
                    $sqlPermissionCheckingWhere .= ' AND (' . self::permissionSQLOr( $wrappedParts ) . ') ';
                }
                else
                {
                    $sqlPermissionCheckingWhere .= ' AND ((' . implode( ") OR (", $sqlParts ) . ')) ';
                }
                // ANDed with the whole condition, as the inner joins of before limited every policy
                if ( $stateExistsConditions )
                {
                    $sqlPermissionCheckingWhere = ' AND ' . implode( ' AND ', $stateExistsConditions ) . $sqlPermissionCheckingWhere;
                }
            }
            else if ( $prunedPolicies )
            {
                // A policy that adds no condition (only limitations a read ignores) is left out of the OR, and
                // the condition is empty only when no policy adds one. The policies that did were all left out as
                // matching no node of the fetch: none matches, not every one.
                $sqlPermissionCheckingWhere = ' AND 0 = 1 ';
            }
        }

        $sqlPermissionChecking = array( 'from' => $sqlPermissionCheckingFrom,
                                        'where' => $sqlPermissionCheckingWhere,
                                        'temp_tables' => $sqlPermissionTempTables );
        if ( $stateExistsConditions && $sqlPermissionCheckingWhere !== '' )
        {
            // The EXISTS conditions add no row, but the joins they replace made the lists DISTINCT, and DISTINCT
            // decides the order of nodes with the same sort value: it stays, so a list and its pages stay as they were
            $sqlPermissionChecking['distinct'] = true;
        }

        return $sqlPermissionChecking;
    }


    /*!
        \a static

        \param $limit maximum number of nodes in the path to use, starting from last node
    */
    static function createNodesConditionSQLStringFromPath( $nodePath, $includingLastNodeInThePath, $limit = false )
    {
        $pathString = false;
        $pathArray  = explode( '/', trim( $nodePath, '/' ) );

        $pathArrayCount = count( $pathArray );

        if ( $limit && $includingLastNodeInThePath == false )
        {
            $limit++;
        }

        $sliceOffset = $limit && $pathArrayCount > $limit ? $pathArrayCount - $limit : 0;
        $sliceLength = $includingLastNodeInThePath ? $pathArrayCount - $sliceOffset : $pathArrayCount - ( $sliceOffset + 1 );

        // only take a slice when necessary: when nodes are left out at the start (a limit) or at the end (the last node)
        if ( $sliceOffset > 0 || ( $sliceOffset + $sliceLength ) < $pathArrayCount )
        {
            $pathArray = array_slice( $pathArray, $sliceOffset, $sliceLength );
        }

        if ( $sliceLength == 1 )
        {
            $pathString = ' node_id = ' . implode( '', $pathArray ) . ' and ';
        }
        else if ( $sliceLength > 0 )
        {
            $db = eZDB::instance();
            $pathString = ' ' . $db->generateSQLINStatement( $pathArray, 'node_id' ) . ' and ';
        }

        return $pathString;
    }

    /*!
        \a static
        If \a $useSettings is true \a $fetchHidden will be ignored.
        If \a $useSettings is false \a $fetchHidden will be used.
    */
    static function createShowInvisibleSQLString( $useSettings, $fetchHidden = true )
    {
        $showInvisibleNodesCond = '';
        $showInvisible          = $fetchHidden;

        if ( $useSettings )
            $showInvisible = eZContentObjectTreeNode::showInvisibleNodes();

        if ( !$showInvisible )
            $showInvisibleNodesCond = 'AND ezcontentobject_tree.is_invisible = 0';

        return $showInvisibleNodesCond;
    }

    /*!
     \a static
     \returns true if we should show invisible nodes (determined by ini setting), false otherwise.
    */
    static function showInvisibleNodes()
    {
        // Cached in a static property, not a function static: under a
        // persistent worker the property is reset between requests, so each
        // request (and siteaccess) reads its own ShowHiddenNodes setting.
        if ( self::$showInvisibleNodesCache === null )
        {
            $ini = eZINI::instance( 'site.ini' );
            self::$showInvisibleNodesCache = $ini->hasVariable( 'SiteAccessSettings', 'ShowHiddenNodes' ) ?
                                             $ini->variable( 'SiteAccessSettings', 'ShowHiddenNodes' ) == 'true' :
                                             true;
        }

        return self::$showInvisibleNodesCache;
    }

    /**
     * Forgets the ShowHiddenNodes value showInvisibleNodes() read, so the next call reads site.ini again. For code
     * that changes [SiteAccessSettings] ShowHiddenNodes while it runs (the hide cronjob): without it, fetches in the
     * same process keep the value read before the change.
     */
    public static function resetShowInvisibleNodesCache()
    {
        self::$showInvisibleNodesCache = null;
    }

    /**
     * Per-request cache for showInvisibleNodes(); null means "not computed".
     *
     * @var bool|null
     */
    protected static $showInvisibleNodesCache = null;

    /**
     * The last limitation lists mergeLimitationList() merged, each as array( list, merged list ).
     *
     * @var array[]
     */
    protected static $mergedLimitationLists = array();

    /*!
        \a static
    */
    static function getLimitationList( &$limitation )
    {
        // do not check currentUser if limitation is disabled
        if ( empty( $limitation ) && is_array( $limitation ) )
        {
            return $limitation;
        }

        $currentUser = eZUser::currentUser();
        $currentUserID = $currentUser->attribute( 'contentobject_id' );
        $limitationList = array();

        if ( $limitation !== false )
        {
            $limitationList = $limitation;
        }
        else if ( isset( $GLOBALS['ezpolicylimitation_list'][$currentUserID]['content']['read'] ) )
        {
            $limitationList =& $GLOBALS['ezpolicylimitation_list'][$currentUserID]['content']['read'];
            eZDebugSetting::writeDebug( 'kernel-content-treenode', $limitationList, "limitation list"  );
        }
        else
        {
            $accessResult = $currentUser->hasAccessTo( 'content', 'read' );

            if ( $accessResult['accessWord'] == 'no' )
            {
                $limitationList = false;
                $GLOBALS['ezpolicylimitation_list'][$currentUserID]['content']['read'] = false;
            }
            else if ( $accessResult['accessWord'] == 'limited' )
            {
                $limitationList = $accessResult['policies'];
                $GLOBALS['ezpolicylimitation_list'][$currentUserID]['content']['read'] = $accessResult['policies'];
            }
        }

        return $limitationList;
    }

    /**
     * @param array|bool $params
     * @param int $nodeID
     * @return array|null
     */
    /**
     * The MongoDB sort direction for one entry of a SortBy array.
     *
     * eZ spells the direction three ways depending on the caller: a boolean
     * where false means descending, or the strings 'asc' and 'desc'.
     */
    static function mongoSortDirection( $direction )
    {
        if ( is_bool( $direction ) )
            return $direction ? 1 : -1;

        return strtolower( (string)$direction ) === 'desc' ? -1 : 1;
    }

    /**
     * The aggregate stages that apply an AttributeFilter on MongoDB, as createAttributeFilterSQLStrings() does on
     * the SQL engines. They run on tree documents with the object's and class's fields flattened in (id,
     * current_version, published, modified, section_id, owner_id, class_identifier, name; see subTreeByNodeID());
     * $withJoins puts the stages that flatten them in front, for a pipeline that has not joined yet (true, or the
     * languages of mongoLanguageInfo() for the name lookup).
     *
     * The filters: path, published, modified, modified_subnode, node_id, contentobject_id, section, state, depth,
     * class_identifier, priority, name, owner, visibility, and class attributes (identifier or id, by their sort
     * key); the operators =, !=, <, >, <=, >=, like, not_like, in, not_in, between, not_between; "and" or "or" as
     * the first entry. Before this the MongoDB path left the filter out and every fetch with one returned the whole
     * subtree.
     *
     * @param array|false $attributeFilter
     * @param bool|array $withJoins
     * @return array|false the stages (none for no filter); false when the filter cannot be applied: an unknown
     *                     class attribute in an "and" filter (null on the SQL engines), class_name or an unknown
     *                     operator. The caller returns an empty result then, never the unfiltered subtree.
     */
    static function mongoAttributeFilterStages( $attributeFilter, $withJoins = false )
    {
        if ( !is_array( $attributeFilter ) || !$attributeFilter )
            return array();
        $filterArray = $attributeFilter;
        $joinType = '$and';
        if ( isset( $filterArray[0] ) && is_string( $filterArray[0] ) )
        {
            $joinType = strtolower( $filterArray[0] ) === 'or' ? '$or' : '$and';
            unset( $filterArray[0] );
        }
        $fields = array( 'path' => array( 'path_string', 'string' ), 'published' => array( 'published', 'int' ),
                         'modified' => array( 'modified', 'int' ), 'modified_subnode' => array( 'modified_subnode', 'int' ),
                         'node_id' => array( 'node_id', 'int' ), 'contentobject_id' => array( 'contentobject_id', 'int' ),
                         'section' => array( 'section_id', 'int' ), 'depth' => array( 'depth', 'int' ),
                         'class_identifier' => array( 'class_identifier', 'string' ), 'priority' => array( 'priority', 'int' ),
                         'name' => array( 'name', 'string' ), 'owner' => array( 'owner_id', 'int' ),
                         'visibility' => array( 'is_invisible', 'int' ) );
        $stages = array();
        $conditions = array();
        $n = 0;
        foreach ( $filterArray as $filter )
        {
            if ( !is_array( $filter ) || count( $filter ) < 3 )
                continue;
            list( $attribute, $operator, $value ) = array_values( $filter );
            if ( $attribute === 'class_name' )
            {
                eZDebug::writeWarning( 'The attribute filter class_name is not available on MongoDB', __METHOD__ );
                return false;
            }
            if ( $attribute === 'visibility' )
                $value = ( $value == '1' ) ? 0 : 1;
            if ( $attribute === 'state' )
            {
                $as = '_afstate' . $n++;
                $stages[] = array( '$lookup' => array( 'from' => 'ezcobj_state_link', 'localField' => 'id',
                                                       'foreignField' => 'contentobject_id', 'as' => $as ) );
                $field = "$as.contentobject_state_id";
                $type = 'int';
                if ( $operator === '=' )
                    $operator = 'in';
                else if ( $operator === '!=' )
                    $operator = 'not_in';
                if ( !is_array( $value ) )
                    $value = array( $value );
            }
            else if ( isset( $fields[$attribute] ) )
            {
                list( $field, $type ) = $fields[$attribute];
            }
            else
            {
                $id = is_numeric( $attribute ) ? (int)$attribute : eZContentObjectTreeNode::classAttributeIDByIdentifier( $attribute );
                $sortKey = $id ? eZContentObjectTreeNode::sortKeyByClassAttributeID( $id ) : false;
                if ( !$id || $sortKey === false )
                {
                    if ( $joinType === '$and' )
                        return false;
                    continue;
                }
                $as = '_af' . $n++;
                $stages[] = array( '$lookup' => array(
                    'from' => 'ezcontentobject_attribute',
                    'let' => array( 'oid' => '$contentobject_id', 'ver' => '$contentobject_version' ),
                    'pipeline' => array(
                        array( '$match' => array( '$expr' => array( '$and' => array( array( '$eq' => array( '$contentobject_id', '$$oid' ) ),
                                                                                     array( '$eq' => array( '$version', '$$ver' ) ) ) ) ) ),
                        array( '$match' => array( 'contentclassattribute_id' => $id ) ),
                        array( '$project' => array( '_id' => 0, 'sort_key_int' => 1, 'sort_key_string' => 1 ) ),
                    ),
                    'as' => $as ) );
                // the SQL engines join the attribute (INNER JOIN, also in an "or" filter): an object without it
                // is never in the result, whatever the comparison
                $stages[] = array( '$match' => array( "$as.0" => array( '$exists' => true ) ) );
                $type = $sortKey === 'string' ? 'string' : 'int';
                $field = $as . '.' . ( $type === 'string' ? 'sort_key_string' : 'sort_key_int' );
            }
            $condition = self::mongoAttributeFilterCondition( $field, $type, $operator, $value );
            if ( $condition === false )
            {
                eZDebug::writeWarning( "Unknown attribute filter type on MongoDB: $operator", __METHOD__ );
                return false;
            }
            $conditions[] = $condition;
        }
        if ( !$conditions )
            return count( $filterArray ) ? false : array();
        $stages[] = array( '$match' => count( $conditions ) === 1 ? $conditions[0] : array( $joinType => $conditions ) );
        $joined = array();
        foreach ( $stages as $stage )
        {
            if ( isset( $stage['$lookup']['as'] ) )
                $joined[$stage['$lookup']['as']] = 0;
        }
        if ( $joined )
            $stages[] = array( '$project' => $joined );
        if ( $withJoins )
            $stages = array_merge( self::mongoFlattenStages( is_array( $withJoins ) ? $withJoins : null ), $stages );
        return $stages;
    }

    /**
     * One AttributeFilter comparison as a MongoDB condition, or false for an unknown operator.
     *
     * @param string $field
     * @param string $type int or string
     * @param string $operator
     * @param mixed $value
     * @return array|false
     */
    static function mongoAttributeFilterCondition( $field, $type, $operator, $value )
    {
        $cast = function ( $v ) use ( $type ) {
            return $type === 'int' && is_numeric( $v ) ? (int)$v : (string)$v;
        };
        $map = array( '=' => '$eq', '!=' => '$ne', '>' => '$gt', '<' => '$lt', '>=' => '$gte', '<=' => '$lte' );
        if ( isset( $map[$operator] ) )
            return array( $field => array( $map[$operator] => $cast( $value ) ) );
        switch ( $operator )
        {
            case 'in':
            case 'not_in':
                if ( !is_array( $value ) )
                    return false;
                return array( $field => array( $operator === 'in' ? '$in' : '$nin' => array_values( array_map( $cast, $value ) ) ) );
            case 'between':
            case 'not_between':
                if ( !is_array( $value ) || count( $value ) < 2 )
                    return false;
                $value = array_values( $value );
                $range = array( '$gte' => $cast( $value[0] ), '$lte' => $cast( $value[1] ) );
                return $operator === 'between' ? array( $field => $range ) : array( $field => array( '$not' => $range ) );
            case 'like':
            case 'not_like':
                // * is the wildcard, \* a literal star (as on the SQL engines)
                $parts = preg_split( '/(?<!\\\\)\*/', (string)$value );
                $regex = '^' . implode( '.*', array_map( function ( $p ) { return preg_quote( str_replace( '\\*', '*', $p ) ); }, $parts ) ) . '$';
                return $operator === 'like'
                    ? array( $field => array( '$regex' => $regex ) )
                    : array( $field => array( '$not' => array( '$regex' => $regex ) ) );
        }
        return false;
    }

    /**
     * The stages that join a tree document with its object, class and name and flatten the fields the
     * attribute filter reads (the same names subTreeByNodeID() gives them).
     *
     * @return array
     */
    static function mongoFlattenStages( $languageInfo = null )
    {
        if ( $languageInfo === null )
            $languageInfo = self::mongoLanguageInfo();
        return array(
            array( '$lookup' => array( 'from' => 'ezcontentobject', 'localField' => 'contentobject_id', 'foreignField' => 'id', 'as' => '_obj' ) ),
            array( '$unwind' => '$_obj' ),
            array( '$lookup' => array( 'from' => 'ezcontentclass', 'localField' => '_obj.contentclass_id', 'foreignField' => 'id', 'as' => '_cls' ) ),
            array( '$unwind' => '$_cls' ),
            array( '$match' => array( '_cls.version' => 0 ) ),
            array( '$lookup' => array(
                'from' => 'ezcontentobject_name',
                'let' => array( 'oid' => '$contentobject_id', 'ver' => '$contentobject_version' ),
                'pipeline' => self::mongoNameLookupPipeline( $languageInfo ),
                'as' => '_name' ) ),
            array( '$unwind' => '$_name' ),
            array( '$addFields' => array(
                'id' => '$_obj.id', 'current_version' => '$_obj.current_version', 'modified' => '$_obj.modified',
                'owner_id' => '$_obj.owner_id', 'published' => '$_obj.published', 'section_id' => '$_obj.section_id',
                'contentclass_id' => '$_obj.contentclass_id', 'language_mask' => '$_obj.language_mask',
                'class_identifier' => '$_cls.identifier', 'name' => '$_name.name' ) ),
        );
    }

    /**
     * The prioritized languages as the MongoDB stages need them, read where the SQL engines read
     * eZContentLanguage::languagesSQLFilter() and sqlFilter(): while a fetch's Language is set.
     *
     * @return array 'mask' (1, always available, plus the id of every prioritized language) and 'ids' (the ids, the
     *               most prioritized first); with an extra language (expExtraLanguage) also 'extra' (their ids) and
     *               'codes' (the codes of all, the most prioritized first), and an extra language is not in 'ids'
     */
    static function mongoLanguageInfo()
    {
        $mask = 1;
        $ids = array();
        $extra = array();
        $codes = array();
        foreach ( eZContentLanguage::prioritizedLanguages() as $language )
        {
            $id = (int)$language->attribute( 'id' );
            $codes[] = (string)$language->attribute( 'locale' );
            if ( $language->isExtra() )
            {
                $extra[] = $id;
                continue;
            }
            $mask += $id;
            $ids[] = $id;
        }
        $info = array( 'mask' => $mask, 'ids' => $ids );
        return $extra ? $info + array( 'extra' => $extra, 'codes' => $codes ) : $info;
    }

    /**
     * The language filter of a subtree fetch on MongoDB: only objects in a prioritized language or always
     * available, as languagesSQLFilter() ( language_mask & mask > 0 ).
     *
     * @param array $languageInfo from mongoLanguageInfo()
     * @param string $object where the row of the object is, with a dot at the end; '' for a flattened one
     * @return array one $match stage, on the flattened language_mask; with extra languages the lookup of
     *               exp_content_translation before it, on the flattened id and current_version
     */
    static function mongoLanguageStages( array $languageInfo, $object = '' )
    {
        $bits = array( $object . 'language_mask' => array( '$bitsAnySet' => (int)$languageInfo['mask'] ) );
        if ( empty( $languageInfo['extra'] ) )
            return array( array( '$match' => $bits ) );
        return array(
            array( '$lookup' => array(
                'from' => 'exp_content_translation',
                'let' => array( 'oid' => '$' . $object . 'id', 'ver' => '$' . $object . 'current_version' ),
                'pipeline' => array(
                    array( '$match' => array( '$expr' => array( '$and' => array( array( '$eq' => array( '$contentobject_id', '$$oid' ) ),
                                                                                 array( '$eq' => array( '$version', '$$ver' ) ),
                                                                                 array( '$in' => array( '$language_id', $languageInfo['extra'] ) ) ) ) ) ),
                    array( '$limit' => 1 ),
                    array( '$project' => array( '_id' => 0, 'language_id' => 1 ) ) ),
                'as' => '_extra' ) ),
            array( '$match' => array( '$or' => array( $bits, array( '_extra.0' => array( '$exists' => true ) ) ) ) ),
            array( '$project' => array( '_extra' => 0 ) ),
        );
    }

    /**
     * The $lookup pipeline of an object's name on MongoDB, as eZContentLanguage::sqlFilter() picks it on the SQL
     * engines: the name in the most prioritized language the version has, else the always available one; a
     * version with neither has no name, and the fetch leaves it out (the SQL engines' join finds no row).
     *
     * @param array $languageInfo from mongoLanguageInfo()
     * @return array
     */
    static function mongoNameLookupPipeline( array $languageInfo )
    {
        $branches = array();
        if ( !empty( $languageInfo['extra'] ) )
        {
            // an extra language has language_id 0: all are ranked by code, the always available row after the last
            $rank = array( '$indexOfArray' => array( array( '$literal' => $languageInfo['codes'] ), '$content_translation' ) );
            $always = array( '$eq' => array( array( '$mod' => array( '$language_id', 2 ) ), 1 ) );
            $count = count( $languageInfo['codes'] );
            return array(
                array( '$match' => array( '$expr' => array( '$and' => array( array( '$eq' => array( '$contentobject_id', '$$oid' ) ),
                                                                             array( '$eq' => array( '$content_version', '$$ver' ) ) ) ) ) ),
                array( '$addFields' => array( '_rank' => $rank ) ),
                array( '$addFields' => array( '_rank' => array( '$cond' => array( array( '$gte' => array( '$_rank', 0 ) ), '$_rank',
                                                                                  array( '$cond' => array( $always, $count, $count + 1 ) ) ) ) ) ),
                array( '$match' => array( '_rank' => array( '$lte' => $count ) ) ),
                array( '$sort' => array( '_rank' => 1 ) ),
                array( '$limit' => 1 ),
            );
        }
        foreach ( array_values( $languageInfo['ids'] ) as $rank => $id )
        {
            // a name row's language_id is the language's id, plus 1 when it is the always available one
            $branches[] = array( 'case' => array( '$in' => array( '$language_id', array( $id, $id + 1 ) ) ), 'then' => $rank );
        }
        $fallback = array( '$cond' => array( array( '$eq' => array( array( '$mod' => array( '$language_id', 2 ) ), 1 ) ), 500, 1000 ) );
        return array(
            array( '$match' => array( '$expr' => array( '$and' => array( array( '$eq' => array( '$contentobject_id', '$$oid' ) ),
                                                                         array( '$eq' => array( '$content_version', '$$ver' ) ) ) ) ) ),
            array( '$addFields' => array( '_rank' => $branches ? array( '$switch' => array( 'branches' => $branches, 'default' => $fallback ) ) : $fallback ) ),
            array( '$match' => array( '_rank' => array( '$lt' => 1000 ) ) ),
            array( '$sort' => array( '_rank' => 1 ) ),
            array( '$limit' => 1 ),
        );
    }

    /**
     * The read permission of a subtree fetch on MongoDB, as createPermissionCheckingSQL() gives it to the SQL
     * engines: one condition per policy (its limitations ANDed, its Node and Subtree placements ORed), the policies
     * ORed. The stages run on tree documents with the object's fields flattened in (contentclass_id, section_id,
     * owner_id, id). Before this the MongoDB path checked no permission at all, and a fetch listed every node of the
     * subtree, restricted sections included, to anybody.
     *
     * @param array|bool $limitationList from getLimitationList(): false for no read access, an empty array for all
     * @param array $fetchScope from permissionFetchScope()
     * @return array the stages: none for full access; a $match no document meets for no access
     */
    static function mongoPermissionStages( $limitationList, $fetchScope = array() )
    {
        $none = array( array( '$match' => array( '$expr' => false ) ) );
        if ( $limitationList === false )
            return $none;
        if ( !is_array( $limitationList ) || count( $limitationList ) == 0 )
            return array();

        $prunedPolicies = false;
        if ( self::permissionSQLOptimization() )
        {
            $limitationList = self::mergeLimitationList( $limitationList );
            $mergedCount = count( $limitationList );
            if ( isset( $fetchScope['paths'] ) || !empty( $fetchScope['class_ids'] ) )
            {
                $limitationList = self::pruneLimitationList( $limitationList,
                                                             isset( $fetchScope['paths'] ) ? $fetchScope['paths'] : null,
                                                             isset( $fetchScope['class_filter_type'] ) ? $fetchScope['class_filter_type'] : false,
                                                             isset( $fetchScope['class_ids'] ) ? $fetchScope['class_ids'] : array() );
                $prunedPolicies = count( $limitationList ) < $mergedCount;
            }
            if ( count( $limitationList ) == 0 )
                return $none;
        }

        $stages = array();
        $groupOwners = null;
        $statesJoined = false;
        $policies = array();
        foreach ( $limitationList as $limitationArray )
        {
            $parts = array();
            $placements = array();
            foreach ( $limitationArray as $ident => $values )
            {
                $values = (array)$values;
                switch ( $ident )
                {
                    case 'Class':
                        if ( count( $values ) > 0 )
                            $parts[] = array( 'contentclass_id' => array( '$in' => array_map( 'intval', $values ) ) );
                        break;

                    case 'Section':
                    case 'User_Section':
                        if ( count( $values ) > 0 )
                            $parts[] = array( 'section_id' => array( '$in' => array_map( 'intval', $values ) ) );
                        break;

                    case 'Owner':
                        $parts[] = array( 'owner_id' => (int)eZUser::currentUser()->attribute( 'contentobject_id' ) );
                        break;

                    case 'Group':
                        if ( $groupOwners === null )
                        {
                            // the owners that share a user group with the current user, as the SQL engines' temporary table
                            $groupOwners = array();
                            $userObject = eZUser::currentUser()->attribute( 'contentobject' );
                            $parentList = $userObject ? array_map( 'intval', (array)$userObject->attribute( 'parent_nodes' ) ) : array();
                            if ( $parentList )
                            {
                                foreach ( (array)eZDB::instance()->aggregate( 'ezcontentobject_tree', array(
                                    array( '$match' => array( 'parent_node_id' => array( '$in' => $parentList ) ) ),
                                    array( '$group' => array( '_id' => '$contentobject_id' ) ) ) ) as $row )
                                    $groupOwners[] = (int)$row['_id'];
                            }
                        }
                        $parts[] = array( 'owner_id' => array( '$in' => $groupOwners ) );
                        break;

                    case 'Node':
                        $placements[] = array( 'node_id' => array( '$in' => array_map( 'intval', $values ) ) );
                        break;

                    case 'Subtree':
                        foreach ( $values as $pathString )
                            $placements[] = array( 'path_string' => array( '$regex' => '^' . preg_quote( (string)$pathString ) ) );
                        break;

                    case 'User_Subtree':
                        $subtrees = array();
                        foreach ( $values as $pathString )
                            $subtrees[] = array( 'path_string' => array( '$regex' => '^' . preg_quote( (string)$pathString ) ) );
                        if ( $subtrees )
                            $parts[] = count( $subtrees ) > 1 ? array( '$or' => $subtrees ) : $subtrees[0];
                        break;

                    default:
                        if ( strncmp( $ident, 'StateGroup_', 11 ) === 0 )
                        {
                            // the state ids of a StateGroup limitation belong to that group: the object has one of them
                            if ( !$statesJoined )
                            {
                                $stages[] = array( '$lookup' => array( 'from' => 'ezcobj_state_link', 'localField' => 'id',
                                                                       'foreignField' => 'contentobject_id', 'as' => '_perm_states' ) );
                                $statesJoined = true;
                            }
                            $parts[] = array( '_perm_states.contentobject_state_id' => array( '$in' => array_map( 'intval', $values ) ) );
                        }
                        // a limitation of an extension: its handler writes SQL, which MongoDB cannot run, so the
                        // policy gives no access here (the SQL engines without a handler do the same)
                        else if ( !ezpContentLimitation::isKernelLimitation( $ident ) )
                        {
                            $parts[] = array( '$expr' => false );
                        }
                }
            }
            if ( $placements )
                $parts[] = count( $placements ) > 1 ? array( '$or' => $placements ) : $placements[0];
            if ( $parts )
                $policies[] = count( $parts ) > 1 ? array( '$and' => $parts ) : $parts[0];
        }
        if ( $policies )
            $stages[] = array( '$match' => count( $policies ) > 1 ? array( '$or' => $policies ) : $policies[0] );
        else if ( $prunedPolicies )
            return $none;
        else
            return array();
        if ( $statesJoined )
            $stages[] = array( '$project' => array( '_perm_states' => 0 ) );
        return $stages;
    }

    static function subTreeByNodeID( $params = false, $nodeID = 0 )
    {
        if ( !is_numeric( $nodeID ) and !is_array( $nodeID ) )
        {
            return null;
        }
        // node ids are numbers, never text of their own
        if ( is_array( $nodeID ) )
        {
            $nodeID = array_map( 'intval', $nodeID );
        }

        if ( $params === false )
        {
            $params = array( 'Depth'                    => false,
                             'Offset'                   => false,
                             //'OnlyTranslated'           => false,
                             'Language'                 => false,
                             'Limit'                    => false,
                             'SortBy'                   => false,
                             'AttributeFilter'          => false,
                             'ExtendedAttributeFilter'  => false,
                             'ClassFilterType'          => false,
                             'ClassFilterArray'         => false,
                             'GroupBy'                  => false );
        }

        $offset           = ( isset( $params['Offset'] ) && is_numeric( $params['Offset'] ) ) ? $params['Offset']             : false;
        //$onlyTranslated   = ( isset( $params['OnlyTranslated']      ) )                       ? $params['OnlyTranslated']     : false;
        $language         = ( isset( $params['Language']      ) )                             ? $params['Language']           : false;
        $limit            = ( isset( $params['Limit']  ) && is_numeric( $params['Limit']  ) ) ? $params['Limit']              : false;
        $depth            = ( isset( $params['Depth']  ) && is_numeric( $params['Depth']  ) ) ? $params['Depth']              : false;
        $depthOperator    = ( isset( $params['DepthOperator']     ) )                         ? $params['DepthOperator']      : false;
        $asObject         = ( isset( $params['AsObject']          ) )                         ? $params['AsObject']           : true;
        $loadDataMap      = ( isset( $params['LoadDataMap'] ) )                               ? $params['LoadDataMap']        : false;
        $groupBy          = ( isset( $params['GroupBy']           ) )                         ? $params['GroupBy']            : false;
        $mainNodeOnly     = ( isset( $params['MainNodeOnly']      ) )                         ? $params['MainNodeOnly']       : false;
        $ignoreVisibility = ( isset( $params['IgnoreVisibility']  ) )                         ? $params['IgnoreVisibility']   : false;
        $objectNameFilter = ( isset( $params['ObjectNameFilter']  ) )                         ? $params['ObjectNameFilter']   : false;

        if ( $offset < 0 )
        {
            $offset = abs( $offset );
        }

        if ( !isset( $params['SortBy'] ) )
            $params['SortBy'] = false;
        if ( !isset( $params['ClassFilterType'] ) )
            $params['ClassFilterType'] = false;

        $allowCustomSorting = false;
        if ( isset( $params['ExtendedAttributeFilter'] ) && is_array ( $params['ExtendedAttributeFilter'] ) )
        {
            $allowCustomSorting = true;
        }

        $sortingInfo             = eZContentObjectTreeNode::createSortingSQLStrings( $params['SortBy'], 'ezcontentobject_tree', $allowCustomSorting );
        $classCondition          = eZContentObjectTreeNode::createClassFilteringSQLString( $params['ClassFilterType'], $params['ClassFilterArray'] );
        if ( $classCondition === false )
        {
            eZDebug::writeNotice( "Class filter returned false" );
            return null;
        }

        $attributeFilter         = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $params['AttributeFilter'], $sortingInfo, $language );
        if ( $attributeFilter === false )
        {
            return null;
        }
        $extendedAttributeFilter = eZContentObjectTreeNode::createExtendedAttributeFilterSQLStrings( $params['ExtendedAttributeFilter'] );
        $mainNodeOnlyCond        = eZContentObjectTreeNode::createMainNodeConditionSQLString( $mainNodeOnly );

        $pathStringCond     = '';
        $notEqParentString  = '';
        // If the node(s) doesn't exist we return null.
        if ( !eZContentObjectTreeNode::createPathConditionAndNotEqParentSQLStrings( $pathStringCond, $notEqParentString, $nodeID, $depth, $depthOperator, $nodePaths ) )
        {
            return null;
        }

        if ( $language )
        {
            if ( !is_array( $language ) )
            {
                $language = array( $language );
            }
            // This call must occur after eZContentObjectTreeNode::createPathConditionAndNotEqParentSQLStrings,
            // because the parent node may not exist in Language
            eZContentLanguage::setPrioritizedLanguages( $language );
        }

        $groupBySelectText  = '';
        $groupBySQL         = $extendedAttributeFilter['group_by'];
        if ( !$groupBySQL )
        {
            eZContentObjectTreeNode::createGroupBySQLStrings( $groupBySelectText, $groupBySQL, $groupBy );
        }
        else if ( $groupBy )
        {
            eZDebug::writeError( "Cannot use group_by parameter together with extended attribute filter which sets group_by!", __METHOD__ );
        }

        $languageFilter = eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );
        $objectNameLanguageFilter = eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );
        $mongoLanguage = self::mongoLanguageInfo();

        if ( $language )
        {
            eZContentLanguage::clearPrioritizedLanguages();
        }
        $objectNameFilterSQL = eZContentObjectTreeNode::createObjectNameFilterConditionSQLString( $objectNameFilter );

        $limitation = ( isset( $params['Limitation']  ) && is_array( $params['Limitation']  ) ) ? $params['Limitation']: false;
        $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
        $permissionScope = eZContentObjectTreeNode::permissionFetchScope( $limitationList, $nodeID, $nodePaths, $params );
        $mongoPermissionStages = array();
        if ( eZDB::instance()->databaseName() === 'mongo' )
        {
            $mongoPermissionStages = self::mongoPermissionStages( $limitationList, $permissionScope );
            $sqlPermissionChecking = array( 'from' => '', 'where' => '', 'temp_tables' => array() );
        }
        else
        {
            $sqlPermissionChecking = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList, 'ezcontentobject_tree', 'ezcontentobject_tree',
                $permissionScope );
        }

        // Determine whether we should show invisible nodes.
        $showInvisibleNodesCond = eZContentObjectTreeNode::createShowInvisibleSQLString( !$ignoreVisibility );

        // DISTINCT only where a join can repeat a node (site.ini [ContentSettings] NodeListDistinct)
        $distinct = eZContentObjectTreeNode::nodeListNeedsDistinct( array( 'sorting' => $sortingInfo, 'attribute_filter' => $attributeFilter,
                                                                           'extended_attribute_filter' => $extendedAttributeFilter,
                                                                           'permission' => $sqlPermissionChecking, 'group_by' => $groupBySQL ) ) ? 'DISTINCT ' : '';
        $query = "SELECT $distinct" .
            "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
            "ezcontentobject.modified, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, ezcontentobject.section_id, ezcontentobject.status, " .
            "ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, ezcontentobject_tree.depth, " .
            "ezcontentobject_tree.is_hidden, ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, ezcontentobject_tree.node_id, " .
            "ezcontentobject_tree.parent_node_id, ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, " .
            "ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, " .
            "ezcontentclass.identifier as class_identifier, ezcontentclass.is_container as is_container $groupBySelectText, ezcontentobject_name.name, ezcontentobject_name.real_translation " .
            $sortingInfo["attributeTargetSQL"] . " " . $extendedAttributeFilter["columns"] . " " .
            "FROM " .
            "ezcontentobject_tree " .
            "INNER JOIN ezcontentobject ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id) " .
            "INNER JOIN ezcontentclass ON (ezcontentclass.version = 0 AND ezcontentclass.id = ezcontentobject.contentclass_id) " .
            "INNER JOIN ezcontentobject_name ON ( " .
            "    ezcontentobject_tree.contentobject_id = ezcontentobject_name.contentobject_id AND " .
            "    ezcontentobject_tree.contentobject_version = ezcontentobject_name.content_version " .
            ") " .
            "$sortingInfo[attributeFromSQL] $attributeFilter[from] $extendedAttributeFilter[tables] $sqlPermissionChecking[from] " .
            "WHERE " .
            "$pathStringCond " .
            "$extendedAttributeFilter[joins] " .
            "$sortingInfo[attributeWhereSQL] " .
            "$attributeFilter[where] " .
            "$notEqParentString " .
            "$mainNodeOnlyCond " .
            "$classCondition " .
            "$objectNameLanguageFilter " .
            "$showInvisibleNodesCond " .
            "$sqlPermissionChecking[where] " .
            "$objectNameFilterSQL AND " .
            "$languageFilter " .
            $groupBySQL;

        if ( $sortingInfo['sortingFields'] )
            $query .= " ORDER BY $sortingInfo[sortingFields]";

        $db = eZDB::instance();

        $server = count( $sqlPermissionChecking['temp_tables'] ) > 0 ? eZDBInterface::SERVER_SLAVE : false;

        if ( $db->databaseName() === 'mongo' )
        {
            $parentMatch = is_array( $nodeID )
                ? [ 'node_id' => [ '$in' => array_map( 'intval', (array)$nodeID ) ] ]
                : [ 'node_id' => (int)$nodeID ];
            $parentRows = $db->aggregate( 'ezcontentobject_tree', [
                [ '$match'   => $parentMatch ],
                [ '$project' => [ '_id' => 0, 'path_string' => 1, 'depth' => 1, 'node_id' => 1 ] ],
            ] );
            if ( empty( $parentRows ) )
            {
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
                return [];
            }
            $pathOrs = [];
            foreach ( $parentRows as $pRow )
            {
                $ps = $pRow['path_string'];
                $pd = (int)( $pRow['depth'] ?? 0 );
                $cond = [
                    'path_string' => [ '$regex' => '^' . preg_quote( $ps ) . '.+' ],
                    'node_id'     => [ '$ne'    => (int)$pRow['node_id'] ],
                ];
                if ( $depth !== false && is_numeric( $depth ) )
                {
                    $targetDepth = $pd + (int)$depth;
                    $cond['depth'] = ( $depthOperator === 'eq' )
                        ? $targetDepth
                        : [ '$lte' => $targetDepth ];
                }
                $pathOrs[] = $cond;
            }
            $matchStage = count( $pathOrs ) === 1 ? $pathOrs[0] : [ '$or' => $pathOrs ];
            if ( !$ignoreVisibility )
                $matchStage['is_invisible'] = 0;
            if ( $mainNodeOnly )
                $matchStage['$expr'] = [ '$eq' => [ '$node_id', '$main_node_id' ] ];
            $mPipeline = [
                [ '$match' => $matchStage ],
                [ '$lookup' => [
                    'from'         => 'ezcontentobject',
                    'localField'   => 'contentobject_id',
                    'foreignField' => 'id',
                    'as'           => '_obj',
                ] ],
                [ '$unwind' => '$_obj' ],
                [ '$lookup' => [
                    'from'         => 'ezcontentclass',
                    'localField'   => '_obj.contentclass_id',
                    'foreignField' => 'id',
                    'as'           => '_cls',
                ] ],
                [ '$unwind' => '$_cls' ],
                [ '$match'  => [ '_cls.version' => 0 ] ],
            ];
            // Class filter
            if ( $params['ClassFilterType'] && $params['ClassFilterArray'] && is_array( $params['ClassFilterArray'] ) )
            {
                $filterClassIDs = [];
                foreach ( $params['ClassFilterArray'] as $fcid )
                {
                    if ( is_string( $fcid ) && !is_numeric( $fcid ) )
                        $fcid = eZContentClass::classIDByIdentifier( $fcid );
                    if ( is_numeric( $fcid ) )
                        $filterClassIDs[] = (int)$fcid;
                }
                if ( !empty( $filterClassIDs ) )
                {
                    $fop = ( $params['ClassFilterType'] === 'include' ) ? '$in' : '$nin';
                    $mPipeline[] = [ '$match' => [ '_obj.contentclass_id' => [ $fop => $filterClassIDs ] ] ];
                }
            }
            // the extended attribute filter (eztags and the like): the nodes it lets through, read with its SQL
            $mPipeline = array_merge( $mPipeline, self::mongoExtendedAttributeFilterStages( $extendedAttributeFilter ) );
            // Name lookup: the name in the most prioritized language, as the SQL engines' join picks it; a version
            // without a name in such a language is left out, as there
            $mPipeline[] = [ '$lookup' => [
                'from'     => 'ezcontentobject_name',
                'let'      => [ 'oid' => '$contentobject_id', 'ver' => '$contentobject_version' ],
                'pipeline' => self::mongoNameLookupPipeline( $mongoLanguage ),
                'as' => '_name',
            ] ];
            $mPipeline[] = [ '$unwind' => '$_name' ];
            // Flatten joined fields
            $mPipeline[] = [ '$addFields' => [
                'contentclass_id'            => '$_obj.contentclass_id',
                'current_version'            => '$_obj.current_version',
                'id'                         => '$_obj.id',
                'initial_language_id'        => '$_obj.initial_language_id',
                'language_mask'              => '$_obj.language_mask',
                'modified'                   => '$_obj.modified',
                'owner_id'                   => '$_obj.owner_id',
                'published'                  => '$_obj.published',
                'object_remote_id'           => '$_obj.remote_id',
                'section_id'                 => '$_obj.section_id',
                'status'                     => '$_obj.status',
                'class_serialized_name_list' => '$_cls.serialized_name_list',
                'class_identifier'           => '$_cls.identifier',
                'is_container'               => '$_cls.is_container',
                'name'                       => '$_name.name',
                'real_translation'           => '$_name.real_translation',
            ] ];
            // the languages and the read permission (languagesSQLFilter(), createPermissionCheckingSQL())
            $mPipeline = array_merge( $mPipeline, self::mongoLanguageStages( $mongoLanguage ), $mongoPermissionStages );
            $filterStages = self::mongoAttributeFilterStages( $params['AttributeFilter'] );
            if ( $filterStages === false )
            {
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
                return [];
            }
            $mPipeline = array_merge( $mPipeline, $filterStages );
            $mPipeline[] = [ '$project' => [ '_id' => 0, '_obj' => 0, '_cls' => 0, '_name' => 0 ] ];
            // Sort
            $sortBy    = isset( $params['SortBy'] ) ? $params['SortBy'] : false;
            $sortMap   = [
                'published'  => 'published', 'modified'   => 'modified',  'name'    => 'name',
                'priority'   => 'priority',  'node_id'    => 'node_id',   'depth'   => 'depth',
                'path'       => 'path_string', 'section'  => 'section_id',
            ];
            $sortStage = [];
            if ( $sortBy )
            {
                $sortItems = ( is_array( $sortBy ) && isset( $sortBy[0] ) && is_array( $sortBy[0] ) ) ? $sortBy : [ $sortBy ];
                foreach ( $sortItems as $si )
                {
                    $sField = strtolower( $si[0] ?? '' );
                    // eZ writes the direction as a boolean - array( 'published',
                    // false ) means descending - and only sometimes as a string.
                    // Comparing it to 'desc' alone matched neither, so every
                    // list came back oldest-first however it was asked for.
                    $sDir   = self::mongoSortDirection( $si[1] ?? true );
                    if ( isset( $sortMap[$sField] ) )
                        $sortStage[ $sortMap[$sField] ] = $sDir;
                }
            }
            if ( empty( $sortStage ) )
                $sortStage = [ 'priority' => -1, 'node_id' => 1 ];
            $mPipeline[] = [ '$sort' => $sortStage ];
            if ( $offset > 0 ) $mPipeline[] = [ '$skip'  => (int)$offset ];
            if ( $limit  > 0 ) $mPipeline[] = [ '$limit' => (int)$limit  ];
            $nodeListArray = $db->aggregate( 'ezcontentobject_tree', $mPipeline );
            if ( $nodeListArray === false ) $nodeListArray = [];
            if ( $asObject )
            {
                $retNodeList = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, true, null, $language );
                if ( $loadDataMap === true )
                    eZContentObject::fillNodeListAttributes( $retNodeList );
                else if ( $loadDataMap && is_numeric( $loadDataMap ) && $loadDataMap >= count( $retNodeList ) )
                    eZContentObject::fillNodeListAttributes( $retNodeList );
            }
            else
            {
                $retNodeList = $nodeListArray;
            }
            $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
            return $retNodeList;
        }

        $nodeListArray = $db->arrayQuery( $query, array( 'offset' => $offset,
                                                         'limit'  => $limit ),
                                                  $server );

        if ( $asObject )
        {
            $retNodeList = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, true, null, $language );
            if ( $loadDataMap === true )
                eZContentObject::fillNodeListAttributes( $retNodeList );
            else if ( $loadDataMap && is_numeric( $loadDataMap ) && $loadDataMap >= count( $retNodeList ) )
                eZContentObject::fillNodeListAttributes( $retNodeList );
        }
        else
        {
            $retNodeList = $nodeListArray;
        }

        // cleanup temp tables
        $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

        return $retNodeList;
    }

    /**
     * @param array|bool $params
     * @return array|null
     */
    function subTree( $params = false )
    {
        return eZContentObjectTreeNode::subTreeByNodeID( $params, $this->attribute( 'node_id' ) );
    }

    /*!
    Retrieve subtrees from multiple paths.

    This method composes a list of objects retrieved from various node paths,
    sorted by criteria that are globally applied to the whole list.

    It is for example useful for an RSS feed that serves content from
    several node paths. The respective subtrees need to be amalgated and
    the resulting object listed sorted by publishing date to show the latest
    entries in chronological order.

    The first parameter is a multi-dimensional array containing the
    node IDs and filter criteria assigned to each of the nodes:

    array(
        [node_1] => array(
                        'ClassFilterType' =>    [filter_type],
                        'ClassFilterArray'  =>  [filter_array]
                        ),
         [node_2] => array(
                        'ClassFilterType' =>    [filter_type],
                        'ClassFilterArray'  =>  [filter_array]
                        )
         )

    The second parameter is a single-dimensional array with criteria
    applied to the list of objects retrieved from the various subtrees:

    array(
        'SortBy' => [sorting-criteria]
        )
    */
    static function subTreeMultiPaths( $nodesParams, $listParams = NULL )
    {
        if( !is_array( $nodesParams ) || !count( $nodesParams ) )
        {
            eZDebug::writeWarning( __METHOD__.': Nodes parameter must be an array with at least one key.' );
            return null;
        }

        if( $listParams === null )
        {
            $listParams = array(
                             'SortBy'                   => false,
                             'Offset'                   => false,
                             'Limit'                    => false,
                             'GroupBy'                  => false );
        }

        $offset           = ( isset( $listParams['Offset'] ) && is_numeric( $listParams['Offset'] ) ) ? $listParams['Offset']             : false;
        $limit            = ( isset( $listParams['Limit']  ) && is_numeric( $listParams['Limit']  ) ) ? $listParams['Limit']              : false;
        $groupBy          = ( isset( $listParams['GroupBy']                                       ) ) ? $listParams['GroupBy']            : false;
        if ( !isset( $listParams['SortBy'] ) )
        {
            $listParams['SortBy'] = false;
        }
        $sortBy = $listParams['SortBy'];

        $queryNodes = '';
        // the parts of every path: the query keeps DISTINCT when one of them can repeat a node
        $distinctParts = array();

        foreach( $nodesParams as $nodeParams )
        {
            $nodeID = $nodeParams['ParentNodeID'];

            if ( !is_numeric( $nodeID ) && !is_array( $nodeID ) )
            {
                eZDebug::writeWarning( __METHOD__.': Nodes parameter must be numeric or an array with numeric values.' );
                $retValue = null;
                return $retValue;
            }

            if ( $nodeParams === null )
            {
                $nodeParams = array(
                                 'Depth'                    => false,
                                 //'OnlyTranslated'           => false,
                                 'Language'                 => false,
                                 'AttributeFilter'          => false,
                                 'ExtendedAttributeFilter'  => false,
                                 'ClassFilterType'          => false,
                                 'ClassFilterArray'         => false );
            }

            //$onlyTranslated   = ( isset( $nodeParams['OnlyTranslated']    ) )                       ? $nodeParams['OnlyTranslated']     : false;
            $language         = ( isset( $nodeParams['Language']          ) )                             ? $nodeParams['Language']           : false;
            $depth            = ( isset( $nodeParams['Depth']  ) && is_numeric( $nodeParams['Depth']  ) ) ? $nodeParams['Depth']              : false;
            $depthOperator    = ( isset( $nodeParams['DepthOperator']     ) )                         ? $nodeParams['DepthOperator']      : false;
            $asObject         = ( isset( $nodeParams['AsObject']          ) )                         ? $nodeParams['AsObject']           : true;
            $mainNodeOnly     = ( isset( $nodeParams['MainNodeOnly']      ) )                         ? $nodeParams['MainNodeOnly']       : false;
            $ignoreVisibility = ( isset( $nodeParams['IgnoreVisibility']  ) )                         ? $nodeParams['IgnoreVisibility']   : false;
            if ( !isset( $nodeParams['ClassFilterType'] ) )
            {
                $nodeParams['ClassFilterType'] = false;
            }
            // Only the parent node is required; the filters are optional as in
            // subTreeByNodeID(), and the result id goes into the SQL as a number
            $nodeParams += array( 'ClassFilterArray' => false, 'AttributeFilter' => false, 'ExtendedAttributeFilter' => false );
            $resultID = isset( $nodeParams['ResultID'] ) ? (int)$nodeParams['ResultID'] : 0;

            $sortingInfo             = eZContentObjectTreeNode::createSortingSQLStrings( $sortBy );
            $attributeFilter         = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $nodeParams['AttributeFilter'], $sortingInfo, $language );

            $classCondition          = eZContentObjectTreeNode::createClassFilteringSQLString( $nodeParams['ClassFilterType'], $nodeParams['ClassFilterArray'] );
            $extendedAttributeFilter = eZContentObjectTreeNode::createExtendedAttributeFilterSQLStrings( $nodeParams['ExtendedAttributeFilter'] );
            $mainNodeOnlyCond        = eZContentObjectTreeNode::createMainNodeConditionSQLString( $mainNodeOnly );

            $pathStringCond     = '';
            $notEqParentString  = '';
            // If the node(s) doesn't exist we return null.

            if ( !eZContentObjectTreeNode::createPathConditionAndNotEqParentSQLStrings( $pathStringCond, $notEqParentString, $nodeID, $depth, $depthOperator ) )
            {
                $retValue = null;
                return $retValue;
            }

            // Only now, as in subTreeByNodeID(): the start nodes are looked up in the site's languages
            if ( $language )
            {
                if ( !is_array( $language ) )
                {
                    $language = array( $language );
                }
                eZContentLanguage::setPrioritizedLanguages( $language );
            }


            $languageFilter = ' AND ' . eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );

            if ( $language )
            {
                eZContentLanguage::clearPrioritizedLanguages();
            }

            $limitation = ( isset( $nodeParams['Limitation']  ) && is_array( $nodeParams['Limitation']  ) ) ? $nodeParams['Limitation']: false;
            $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
            $sqlPermissionChecking = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList );
            $distinctParts[] = array( 'sorting' => $sortingInfo, 'attribute_filter' => $attributeFilter,
                                      'extended_attribute_filter' => $extendedAttributeFilter, 'permission' => $sqlPermissionChecking );

            // Determine whether we should show invisible nodes.
            $showInvisibleNodesCond = eZContentObjectTreeNode::createShowInvisibleSQLString( !$ignoreVisibility );

            $queryNodes .= " (
                          $pathStringCond
                          $extendedAttributeFilter[joins]
                          $sortingInfo[attributeWhereSQL]
                          $attributeFilter[where]
                          ezcontentclass.version=0 AND
                          $notEqParentString
                          $mainNodeOnlyCond
                          $classCondition
                          " . eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' ) . "
                          $showInvisibleNodesCond
                          $sqlPermissionChecking[where]
                          $languageFilter
                      )
                      OR";
        }

        $groupBySelectText  = '';
        $groupBySQL         = $extendedAttributeFilter['group_by'];
        if ( !$groupBySQL )
        {
            eZContentObjectTreeNode::createGroupBySQLStrings( $groupBySelectText, $groupBySQL, $groupBy );
        }
        else if ( $groupBy )
        {
            eZDebug::writeError( "Cannot use group_by parameter together with extended attribute filter which sets group_by!", __METHOD__ );
        }

        // DISTINCT only where a join of one of the paths can repeat a node (site.ini [ContentSettings] NodeListDistinct)
        $distinct = '';
        $distinctParts[] = array( 'group_by' => $groupBySQL );
        foreach ( $distinctParts as $parts )
        {
            if ( eZContentObjectTreeNode::nodeListNeedsDistinct( $parts ) )
            {
                $distinct = 'DISTINCT ';
                break;
            }
        }
        $query = "SELECT $distinct" .
            "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
            "ezcontentobject.modified, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, " .
            "ezcontentobject.section_id, ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, " .
            "ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, " .
            "ezcontentobject_tree.node_id, ezcontentobject_tree.parent_node_id, ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, " .
            "ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, " .
            "ezcontentclass.identifier as class_identifier, ezcontentclass.is_container $groupBySelectText, ezcontentobject_name.name, ezcontentobject_name.real_translation " .
            "$sortingInfo[attributeTargetSQL], $resultID AS resultid " .
            "FROM ezcontentobject_tree " .
            "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
            "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id) " .
            "INNER JOIN ezcontentobject_name ON ( " .
            "    ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND " .
            "    ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version " .
            ") " .
            "$sortingInfo[attributeFromSQL] " .
            "$attributeFilter[from] " .
            "$extendedAttributeFilter[tables] " .
            "$sqlPermissionChecking[from] " .
            "WHERE " .
            substr( $queryNodes, 0, -2 ) . " " .
            $groupBySQL;

        if ( $sortingInfo['sortingFields'] )
        {
            $query .= " ORDER BY $sortingInfo[sortingFields]";
        }

        $db = eZDB::instance();

        $server = count( $sqlPermissionChecking['temp_tables'] ) > 0 ? eZDBInterface::SERVER_SLAVE : false;

        if ( !$offset && !$limit )
        {
            $nodeListArray = $db->arrayQuery( $query, array(), $server );
        }
        else
        {
            $nodeListArray = $db->arrayQuery( $query, array( 'offset' => $offset,
                                                              'limit'  => $limit ),
                                                      $server );
        }

        if ( $asObject )
        {
            $retNodeList = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, true, null, $language );
        }
        else
        {
            $retNodeList = $nodeListArray;
        }

        // cleanup temp tables
        $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

        return $retNodeList;
    }

    static function subTreeGroupByDateField( $field, $type )
    {
        $divisor = 0;
        switch ( $type )
        {
            case 'year':
            {
                $divisor = 60*60*24*365;
            } break;
            case 'week':
            {
                $divisor = 60*60*24*7;
            } break;
            case 'day':
            {
                $divisor = 60*60*24;
            } break;
            case 'hour':
            {
                $divisor = 60*60;
            } break;
            case 'minute':
            {
                $divisor = 60;
            } break;
            case 'second':
            {
                $divisor = 0;
            } break;
            default:
            {
                eZDebug::writeError( "Unknown field type $type", __METHOD__ );
            }
        }
        if ( $divisor > 0 )
            $text = "( $field / $divisor ) AS groupbyfield";
        else
            $text = "$field AS groupbyfield";
        return array( 'select' => $text,
                      'group_field' => "( $field / $divisor )" );
    }


    /*!
     \sa subTreeCount

     With $params['GroupByParent'] = true, Depth 1 and DepthOperator 'eq' (the children of each node of $nodeID):
     an array parent node id => number of its children, every node counted on its own in one query; null when the
     database cannot (MongoDB) or the parameters are others.
    */
    static function subTreeCountByNodeID( $params, $nodeID )
    {
        if ( !is_numeric( $nodeID ) and !is_array( $nodeID ) )
        {
            return null;
        }
        // node ids are numbers, never text of their own
        if ( is_array( $nodeID ) )
        {
            $nodeID = array_map( 'intval', $nodeID );
        }

        $language = ( isset( $params['Language'] ) ) ? $params['Language'] : false;

        $depth         = isset( $params['Depth'] ) && is_numeric( $params['Depth'] ) ? $params['Depth']              : false;
        $depthOperator = isset( $params['DepthOperator'] )                           ? $params['DepthOperator']      : false;

        $groupByParent = !empty( $params['GroupByParent'] );
        if ( $groupByParent && ( (int)$depth !== 1 || $depthOperator !== 'eq' || eZDB::instance()->databaseName() === 'mongo' ) )
        {
            return null;
        }

        $pathStringCond     = '';
        $notEqParentString  = '';
        // If the node(s) doesn't exist we return null.
        if ( !eZContentObjectTreeNode::createPathConditionAndNotEqParentSQLStrings( $pathStringCond, $notEqParentString, $nodeID, $depth, $depthOperator, $nodePaths ) )
        {
            return null;
        }

        // Only now, as in subTreeByNodeID(): the start node is looked up in the site's languages, not in
        // the one counted (a site root without that translation would not be found)
        if ( $language )
        {
            if ( !is_array( $language ) )
            {
                $language = array( $language );
            }
            eZContentLanguage::setPrioritizedLanguages( $language );
        }

        $db = eZDB::instance();
        $ini = eZINI::instance();

        // Check for class filtering
        $classCondition = '';

        if ( isset( $params['ClassFilterType'] ) and isset( $params['ClassFilterArray'] ) and is_array( $params['ClassFilterArray'] ) and
             ( $params['ClassFilterType'] == 'include' or $params['ClassFilterType'] == 'exclude' )
             and count( $params['ClassFilterArray'] ) > 0 )
        {
            $classCondition = '  ';
            $i = 0;
            $classCount = count( $params['ClassFilterArray'] );
            $classIDArray = array();
            foreach ( $params['ClassFilterArray'] as $classID )
            {
                $originalClassID = $classID;
                // Check if classes are recerenced by identifier
                if ( is_string( $classID ) && !is_numeric( $classID ) )
                {
                    $classID = eZContentClass::classIDByIdentifier( $classID );
                }
                if ( is_numeric( $classID ) )
                {
                    $classIDArray[] = (int)$classID;
                }
                else
                {
                    eZDebugSetting::writeWarning( 'kernel-content-class', "Invalid class identifier in subTree() classfilterarray, classID : " . $originalClassID );
                }
            }
            if ( count( $classIDArray ) > 0  )
            {
                $classCondition .= " ezcontentobject.contentclass_id ";
                if ( $params['ClassFilterType'] == 'include' )
                    $classCondition .= " IN ";
                else
                    $classCondition .= " NOT IN ";

                $classIDString =  implode( ', ', $classIDArray );
                $classCondition .= ' ( ' . $classIDString . ' ) AND';
            }
        }


        // Main node check
        $mainNodeOnlyCond = '';
        if ( isset( $params['MainNodeOnly'] ) && $params['MainNodeOnly'] === true )
        {
            $mainNodeOnlyCond = 'ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id AND';
        }

        $languageFilter = ' AND '.eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );
        $objectNameLanguageFilter = eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );
        $mongoLanguage = self::mongoLanguageInfo();

        if ( $language )
        {
            eZContentLanguage::clearPrioritizedLanguages();
        }
        $objectNameFilter = ( isset( $params['ObjectNameFilter']  ) ) ? $params['ObjectNameFilter']   : false;

        $attributeFilterParam = isset( $params['AttributeFilter'] ) ? $params['AttributeFilter'] : false;
        $sortingInfo = array( 'sortCount' => 0, 'attributeJoinCount' => 0 );
        $attributeFilter = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $attributeFilterParam, $sortingInfo, $language );
        if ( $attributeFilter === false )
        {
            return null;
        }
        $objectNameFilterSQL = eZContentObjectTreeNode::createObjectNameFilterConditionSQLString( $objectNameFilter );

        $extendedAttributeFilter = eZContentObjectTreeNode::createExtendedAttributeFilterSQLStrings( $params['ExtendedAttributeFilter'] );

        // Determine whether we should show invisible nodes.
        $ignoreVisibility = isset( $params['IgnoreVisibility'] ) ? $params['IgnoreVisibility'] : false;
        $showInvisibleNodesCond = eZContentObjectTreeNode::createShowInvisibleSQLString( !$ignoreVisibility );

        $limitation = ( isset( $params['Limitation']  ) && is_array( $params['Limitation']  ) ) ? $params['Limitation']: false;
        $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
        $permissionScope = eZContentObjectTreeNode::permissionFetchScope( $limitationList, $nodeID, $nodePaths, $params );
        $mongoPermissionStages = array();
        if ( eZDB::instance()->databaseName() === 'mongo' )
        {
            $mongoPermissionStages = self::mongoPermissionStages( $limitationList, $permissionScope );
            $sqlPermissionChecking = array( 'from' => '', 'where' => '', 'temp_tables' => array() );
        }
        else
        {
            $sqlPermissionChecking = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList, 'ezcontentobject_tree', 'ezcontentobject_tree',
                $permissionScope );
        }

        $groupSelect = $groupByParent ? 'ezcontentobject_tree.parent_node_id AS parent_node_id,' : '';
        // the nodes counted once each: COUNT(*) where no join can repeat a node, as for the list
        // (site.ini [ContentSettings] NodeListDistinct); the GROUP BY of GroupByParent groups nodes, it repeats none
        $countExpression = eZContentObjectTreeNode::nodeListNeedsDistinct( array( 'attribute_filter' => $attributeFilter,
                                                                                  'extended_attribute_filter' => $extendedAttributeFilter,
                                                                                  'permission' => $sqlPermissionChecking ) )
            ? 'count( DISTINCT ezcontentobject_tree.node_id )' : 'count( * )';
        $query = "SELECT $groupSelect
                        $countExpression as count
                  FROM
                       ezcontentobject_tree
                       INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id)
                       INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                       INNER JOIN ezcontentobject_name ON (
                           ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND
                           ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version
                       )
                       $attributeFilter[from]
                       $extendedAttributeFilter[tables]
                       $sqlPermissionChecking[from]
                  WHERE $pathStringCond
                        $extendedAttributeFilter[joins]
                        $mainNodeOnlyCond
                        $classCondition
                        $attributeFilter[where]
                        ezcontentclass.version=0 AND
                        $notEqParentString
                        $objectNameLanguageFilter
                        $showInvisibleNodesCond
                        $sqlPermissionChecking[where]
                        $objectNameFilterSQL
                        $languageFilter ";
        if ( $groupByParent )
        {
            $query .= ' GROUP BY ezcontentobject_tree.parent_node_id';
        }

        $server = count( $sqlPermissionChecking['temp_tables'] ) > 0 ? eZDBInterface::SERVER_SLAVE : false;

        if ( $db->databaseName() === 'mongo' )
        {
            $parentMatch = is_array( $nodeID )
                ? [ 'node_id' => [ '$in' => array_map( 'intval', (array)$nodeID ) ] ]
                : [ 'node_id' => (int)$nodeID ];
            $parentRows = $db->aggregate( 'ezcontentobject_tree', [
                [ '$match'   => $parentMatch ],
                [ '$project' => [ '_id' => 0, 'path_string' => 1, 'depth' => 1, 'node_id' => 1 ] ],
            ] );
            if ( empty( $parentRows ) )
            {
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
                return 0;
            }
            $pathOrs = [];
            foreach ( $parentRows as $pRow )
            {
                $ps = $pRow['path_string'];
                $pd = (int)( $pRow['depth'] ?? 0 );
                $cond = [
                    'path_string' => [ '$regex' => '^' . preg_quote( $ps ) . '.+' ],
                    'node_id'     => [ '$ne'    => (int)$pRow['node_id'] ],
                ];
                if ( $depth !== false && is_numeric( $depth ) )
                {
                    $targetDepth = $pd + (int)$depth;
                    $cond['depth'] = ( $depthOperator === 'eq' )
                        ? $targetDepth
                        : [ '$lte' => $targetDepth ];
                }
                $pathOrs[] = $cond;
            }
            $matchStage = count( $pathOrs ) === 1 ? $pathOrs[0] : [ '$or' => $pathOrs ];
            if ( !$ignoreVisibility )
                $matchStage['is_invisible'] = 0;
            if ( isset( $params['MainNodeOnly'] ) && $params['MainNodeOnly'] === true )
                $matchStage['$expr'] = [ '$eq' => [ '$node_id', '$main_node_id' ] ];
            // joined and flattened as the fetch does: the name in a prioritized language (none, no count), the
            // object's class, section, owner and languages for the filters and the read permission
            $countPipeline = array_merge( [ [ '$match' => $matchStage ] ], self::mongoFlattenStages( $mongoLanguage ) );
            if ( isset( $classIDArray ) && !empty( $classIDArray ) )
            {
                $filterOp = ( isset( $params['ClassFilterType'] ) && $params['ClassFilterType'] === 'include' ) ? '$in' : '$nin';
                $countPipeline[] = [ '$match' => [ 'contentclass_id' => [ $filterOp => array_map( 'intval', $classIDArray ) ] ] ];
            }
            $countPipeline = array_merge( $countPipeline, self::mongoLanguageStages( $mongoLanguage ), $mongoPermissionStages );
            $countPipeline = array_merge( $countPipeline, self::mongoExtendedAttributeFilterStages( $extendedAttributeFilter ) );
            $filterStages = self::mongoAttributeFilterStages( $attributeFilterParam );
            if ( $filterStages === false )
            {
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
                return 0;
            }
            $countPipeline = array_merge( $countPipeline, $filterStages );
            $countPipeline[] = [ '$count' => 'count' ];
            $countRows = $db->aggregate( 'ezcontentobject_tree', $countPipeline );
            $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
            return !empty( $countRows ) ? (int)$countRows[0]['count'] : 0;
        }

        $nodeListArray = $db->arrayQuery( $query, array(), $server );

        // cleanup temp tables
        $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

        if ( $groupByParent )
        {
            if ( !is_array( $nodeListArray ) )
                return null;
            $counts = array();
            foreach ( $nodeListArray as $row )
                $counts[(int)$row['parent_node_id']] = (int)$row['count'];
            return $counts;
        }

        // an int whatever the driver gives (MySQL without native types returns the count as a string)
        return isset( $nodeListArray[0]['count'] ) ? (int)$nodeListArray[0]['count'] : 0;
    }

    /*!
     Count number of subnodes

     \param params array
    */
    function subTreeCount( $params = array() )
    {
        return eZContentObjectTreeNode::subTreeCountByNodeID( $params, $this->attribute( 'node_id' ) );
    }

    /*!
     \return The number of nodes below this node, whatever the current user may read,
             whether they are hidden, and in which languages they exist. These are
             the nodes that removing this node removes.
    */
    public function subtreeTotalNodeCount(): int
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS count FROM ezcontentobject_tree " .
                                 "WHERE path_string LIKE '" . $db->escapeString( $this->attribute( 'path_string' ) ) . "%' " .
                                 "AND node_id <> " . (int)$this->attribute( 'node_id' ) );
        return isset( $rows[0]['count'] ) ? (int)$rows[0]['count'] : 0;
    }

    /*!
      \return The date/time list when object were published
    */
    static function calendar( $params = false, $nodeID = 0 )
    {
        if ( !is_numeric( $nodeID ) and !is_array( $nodeID ) )
        {
            return array();
        }

        if ( $params === false )
        {
            $params = array( 'Depth'                    => false,
                             'Offset'                   => false,
                             'Limit'                    => false,
                             'AttributeFilter'          => false,
                             'ExtendedAttributeFilter'  => false,
                             'ClassFilterType'          => false,
                             'ClassFilterArray'         => false,
                             'GroupBy'                  => false );
        }

        $offset           = ( isset( $params['Offset'] ) && is_numeric( $params['Offset'] ) ) ? $params['Offset']             : false;
        $limit            = ( isset( $params['Limit']  ) && is_numeric( $params['Limit']  ) ) ? $params['Limit']              : false;
        $depth            = ( isset( $params['Depth']  ) && is_numeric( $params['Depth']  ) ) ? $params['Depth']              : false;
        $depthOperator    = ( isset( $params['DepthOperator']     ) )                         ? $params['DepthOperator']      : false;
        $groupBy          = ( isset( $params['GroupBy']           ) )                         ? $params['GroupBy']            : false;
        $mainNodeOnly     = ( isset( $params['MainNodeOnly']      ) )                         ? $params['MainNodeOnly']       : false;
        $ignoreVisibility = ( isset( $params['IgnoreVisibility']  ) )                         ? $params['IgnoreVisibility']   : false;
        if ( !isset( $params['ClassFilterType'] ) )
            $params['ClassFilterType'] = false;

        $classCondition          = eZContentObjectTreeNode::createClassFilteringSQLString( $params['ClassFilterType'], $params['ClassFilterArray'] );
        $attributeFilter         = eZContentObjectTreeNode::createAttributeFilterSQLStrings( $params['AttributeFilter'], $sortingInfo );
        $extendedAttributeFilter = eZContentObjectTreeNode::createExtendedAttributeFilterSQLStrings( $params['ExtendedAttributeFilter'] );
        $mainNodeOnlyCond        = eZContentObjectTreeNode::createMainNodeConditionSQLString( $mainNodeOnly );

        $pathStringCond     = '';
        $notEqParentString  = '';
        eZContentObjectTreeNode::createPathConditionAndNotEqParentSQLStrings( $pathStringCond, $notEqParentString, $nodeID, $depth, $depthOperator, $nodePaths );

        $groupBySelectText  = '';
        $groupBySQL         = $extendedAttributeFilter['group_by'];
        if ( !$groupBySQL )
        {
            eZContentObjectTreeNode::createGroupBySQLStrings( $groupBySelectText, $groupBySQL, $groupBy );
        }
        else if ( $groupBy )
        {
            eZDebug::writeError( "Cannot use group_by parameter together with extended attribute filter which sets group_by!", __METHOD__ );
        }

        $limitation = ( isset( $params['Limitation']  ) && is_array( $params['Limitation']  ) ) ? $params['Limitation']: false;
        $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
        $sqlPermissionChecking = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList, 'ezcontentobject_tree', 'ezcontentobject_tree',
            eZContentObjectTreeNode::permissionFetchScope( $limitationList, $nodeID, $nodePaths, $params ) );

        // Determine whether we should show invisible nodes.
        $showInvisibleNodesCond = eZContentObjectTreeNode::createShowInvisibleSQLString( !$ignoreVisibility );

        $query = "SELECT DISTINCT
                         ezcontentobject.published as published
                         $groupBySelectText
                   FROM
                      ezcontentobject_tree
                      INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id)
                      INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                      INNER JOIN ezcontentobject_name ON (
                          ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND
                          ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version
                      )

                      $attributeFilter[from]
                      $extendedAttributeFilter[tables]
                      $sqlPermissionChecking[from]
                   WHERE
                      $pathStringCond
                      $extendedAttributeFilter[joins]
                      $attributeFilter[where]
                      ezcontentclass.version = 0 AND
                      $notEqParentString
                      $mainNodeOnlyCond
                      $classCondition
                      " . eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' ) . "
                      $showInvisibleNodesCond
                      $sqlPermissionChecking[where]
                $groupBySQL";


        $db = eZDB::instance();

        $server = count( $sqlPermissionChecking['temp_tables'] ) > 0 ? eZDBInterface::SERVER_SLAVE : false;

        if ( !$offset && !$limit )
        {
            $nodeListArray = $db->arrayQuery( $query, array(), $server );
        }
        else
        {
            $nodeListArray = $db->arrayQuery( $query, array( 'offset' => $offset,
                                                              'limit'  => $limit ),
                                                      $server );
        }

        // cleanup temp tables
        $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

        return $nodeListArray;
    }
    /*!
     \return the children(s) of the current node as an array of eZContentObjectTreeNode objects
    */
    function childrenByName( $name )
    {
        $db = eZDB::instance();

        return eZContentObjectTreeNode::makeObjectsArray(
            $db->arrayQuery(
                "SELECT " .
                "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
                "ezcontentobject.modified, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, " .
                "ezcontentobject.section_id, ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, " .
                "ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, " .
                "ezcontentobject_tree.node_id, ezcontentobject_tree.parent_node_id, ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, " .
                "ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, ezcontentobject_tree.sort_order, " .
                "ezcontentclass.serialized_name_list as class_serialized_name_list,ezcontentclass.identifier as class_identifier, ezcontentclass.is_container as is_container " .
                "FROM ezcontentobject_tree " .
                "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
                "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id) " .
                "WHERE path_string LIKE '" . $this->attribute( "path_string" ) . "%' AND " .
                "depth <= " . ( $this->Depth + 1 ) . " AND " .
                "ezcontentobject.name = '" . $db->escapeString( $name ) . "' AND " .
                "ezcontentclass.version = 0 AND " .
                "node_id != " . $this->attribute( "node_id" )
            ), true, array( "name" => $name )
        );
    }

    /**
     * Returns the first level children in sorted order.
     *
     * @return array|null
     */
    function children()
    {
        return $this->subTree( array( 'Depth' => 1,
                                      'DepthOperator' => 'eq',
                                      'SortBy' => $this->sortArray() ) );
    }

    /*!
     Returns the number of children for the current node.
     \params $checkPolicies If \c true it will only include nodes which can be read using the current policies,
                            if \c false all nodes are included in count.
    */
    function childrenCount( $checkPolicies = true )
    {
        $batched = $this->batchedChildrenCount( $checkPolicies );
        if ( $batched !== null )
            return $batched;
        $params = array( 'Depth' => 1,
                         'DepthOperator' => 'eq' );
        if ( !$checkPolicies )
            $params['Limitation'] = array();
        return $this->subTreeCount( $params );
    }

    /*!
     Get amount views of content node.
    */
    function viewCount()
    {
        // No row in ezview_counter: never counted, so 0 (and no "array offset on null" warning)
        $count = eZViewCounter::fetch( $this->attribute( 'node_id' ), false );
        return is_array( $count ) && isset( $count['count'] ) ? (int) $count['count'] : 0;
    }

    /*!
     \return the sort field name for the numeric sort field ID \a $sortFieldID.
             Gives a warning if the ID is unknown and returns \c 'path'.
    */
    static function sortFieldName( $sortFieldID )
    {
        switch ( $sortFieldID )
        {
            default:
                eZDebug::writeWarning( 'Unknown sort field ID: ' . $sortFieldID, __METHOD__ );
            case self::SORT_FIELD_PATH:
                return 'path';
            case self::SORT_FIELD_PUBLISHED:
                return 'published';
            case self::SORT_FIELD_MODIFIED:
                return 'modified';
            case self::SORT_FIELD_SECTION:
                return 'section';
            case self::SORT_FIELD_DEPTH:
                return 'depth';
            case self::SORT_FIELD_CLASS_IDENTIFIER:
                return 'class_identifier';
            case self::SORT_FIELD_CLASS_NAME:
                return 'class_name';
            case self::SORT_FIELD_PRIORITY:
                return 'priority';
            case self::SORT_FIELD_NAME:
                return 'name';
            case self::SORT_FIELD_MODIFIED_SUBNODE:
                return 'modified_subnode';
            case self::SORT_FIELD_NODE_ID:
                return 'node_id';
            case self::SORT_FIELD_CONTENTOBJECT_ID:
                return 'contentobject_id';
            case self::SORT_FIELD_VISIBILITY:
                return 'is_invisible';
        }
    }

    /*!
     \return the numeric sort field ID for the sort field name \a $sortFieldName.
             Gives a warning if the name is unknown and returns self::SORT_FIELD_PATH.
    */
    static function sortFieldID( $sortFieldName )
    {
        switch ( $sortFieldName )
        {
            default:
                eZDebug::writeWarning( 'Unknown sort field name: ' . $sortFieldName, __METHOD__ );
            case 'path':
                return self::SORT_FIELD_PATH;
            case 'published':
                return self::SORT_FIELD_PUBLISHED;
            case 'modified':
                return self::SORT_FIELD_MODIFIED;
            case 'section':
                return self::SORT_FIELD_SECTION;
            case 'depth':
                return self::SORT_FIELD_DEPTH;
            case 'class_identifier':
                return self::SORT_FIELD_CLASS_IDENTIFIER;
            case 'class_name':
                return self::SORT_FIELD_CLASS_NAME;
            case 'priority':
                return self::SORT_FIELD_PRIORITY;
            case 'name':
                return self::SORT_FIELD_NAME;
            case 'modified_subnode':
                return self::SORT_FIELD_MODIFIED_SUBNODE;
            case 'node_id':
                return self::SORT_FIELD_NODE_ID;
            case 'contentobject_id':
                return self::SORT_FIELD_CONTENTOBJECT_ID;
            case 'is_invisible':
                return self::SORT_FIELD_VISIBILITY;
        }
    }

    /*!
     \return an array which defines the sorting method for this node.
     The array will contain one element which is an array with sort field
     and sort order.
    */
    function sortArray()
    {
        return eZContentObjectTreeNode::sortArrayBySortFieldAndSortOrder( $this->attribute( 'sort_field' ),
                                                                          $this->attribute( 'sort_order' ) );
    }

    /*!
     \static
     \return an array which defines the sorting method for this node.
     The array will contain one element which is an array with sort field
     and sort order.
    */
    static function sortArrayBySortFieldAndSortOrder( $sortField, $sortOrder )
    {
        return array( array( eZContentObjectTreeNode::sortFieldName( $sortField ),
                              $sortOrder ) );
    }

    /*!
     Will assign a section to the current node and all child objects.
     Only main node assignments will be updated.
     $oldSectionID: only objects in that section change. $scope (eZSection::SCOPE_*): which objects below the node
     change at all, see sectionAssignmentObjectIDs(); with SCOPE_INHERITED, $oldSectionID is also the section it
     follows (false: the section the node's object has).
     $checkAccess: true leaves out the objects below the node the current user may not assign the section to
     (section/assign with its Class, Section, Owner and Subtree limitations), as the content job does; false (the
     default, for the kernel's own calls such as a new main location) changes them all.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function assignSectionToSubTree( $nodeID, $sectionID, $oldSectionID = false, $updateSearchIndexes = true, $scope = eZSection::SCOPE_SUBTREE, $checkAccess = false )
    {
        $db = eZDB::instance();
        $node = eZContentObjectTreeNode::fetch( $nodeID );
        if ( !$node instanceof eZContentObjectTreeNode )
            return;

        $objectSimpleIDArray = eZContentObjectTreeNode::sectionAssignmentObjectIDs( $node, $scope, $oldSectionID );
        if ( $objectSimpleIDArray && $checkAccess )
            $objectSimpleIDArray = eZContentObjectTreeNode::sectionAssignableObjectIDs( $objectSimpleIDArray, $sectionID );
        if ( !$objectSimpleIDArray )
            return;

        $sectionID =(int) $sectionID;

        // Who assigns which section at which node (doc/eng-us/bc/6.0/audit.md, content.node.section)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'content.node.section', function () use ( $node, $sectionID, $oldSectionID, $objectSimpleIDArray, $scope ) {
                $object = $node->object();
                return array( 'object' => expAuditHook::node( $node ),
                              'target' => expAuditHook::section( $sectionID ),
                              'before' => array( 'section' => $object ? (int)$object->attribute( 'section_id' ) : null,
                                                 'only_section' => $oldSectionID !== false ? (int)$oldSectionID : null ),
                              'after' => array( 'section' => (int)$sectionID, 'objects' => count( $objectSimpleIDArray ), 'scope' => $scope ) );
            } );

        $filterPart = '';
        if ( $oldSectionID !== false )
        {
            $oldSectionID =(int) $oldSectionID;
            $filterPart = " section_id = '$oldSectionID' and ";
        }

        $db->begin();
        try
        {
            try
            {
                foreach ( array_chunk( $objectSimpleIDArray, 100 ) as $pagedObjectIDs )
                {
                    $db->query( "UPDATE ezcontentobject SET section_id='$sectionID' WHERE $filterPart " . $db->generateSQLINStatement( $pagedObjectIDs, 'id', false, true, 'int' ) );
                    if ( $updateSearchIndexes )
                    {
                        eZSearch::updateObjectsSection( $pagedObjectIDs, $sectionID );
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

        // clear caches for updated objects
        eZContentObject::clearCache( $objectSimpleIDArray );
    }

    /**
     * The objects of $objectIDs the user may assign the section $sectionID to (eZUser::canAssignSectionToObject()).
     * A user whose section/assign is unlimited gets them all without fetching one; otherwise the objects are read
     * in pages of 100.
     *
     * @param int[] $objectIDs
     * @param int $sectionID
     * @param eZUser|null $user null: the current user
     * @return int[]
     */
    static function sectionAssignableObjectIDs( array $objectIDs, $sectionID, $user = null )
    {
        if ( !$user instanceof eZUser )
            $user = eZUser::currentUser();
        $access = $user->hasAccessTo( 'section', 'assign' );
        if ( $access['accessWord'] === 'yes' )
            return array_values( array_map( 'intval', $objectIDs ) );
        if ( $access['accessWord'] !== 'limited' )
            return array();

        $allowed = array();
        foreach ( array_chunk( array_values( $objectIDs ), 100 ) as $pagedObjectIDs )
        {
            $objects = eZContentObject::fetchIDArray( $pagedObjectIDs );
            foreach ( $pagedObjectIDs as $objectID )
            {
                $objectID = (int)$objectID;
                if ( isset( $objects[$objectID] ) && $objects[$objectID]->mainNode() &&
                     $user->canAssignSectionToObject( $sectionID, $objects[$objectID] ) )
                    $allowed[] = $objectID;
            }
            eZContentObject::clearCache( $pagedObjectIDs );
        }
        return $allowed;
    }

    /*!
     \static
     Updates the main node selection for the content object \a $objectID.

     \param $mainNodeID The ID of the node that should be that main node
     \param $objectID The ID of the object that all nodes belong to
     \param $version The version of the object to update node assignments, use \c false for currently published version.
     \param $parentMainNodeID The ID of the parent node of the new main placement

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function updateMainNodeID( $mainNodeID, $objectID, $version, $parentMainNodeID, $updateSection = true )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        $mainNodeID = (int)$mainNodeID;
        $parentMainNodeID = (int)$parentMainNodeID;
        $objectID = (int)$objectID;
        $version = (int)$version;

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {
                $db->query( "UPDATE ezcontentobject_tree SET main_node_id=$mainNodeID WHERE contentobject_id=$objectID" );
                if ( !$version )
                {
                    $rows = $db->arrayQuery( "SELECT current_version FROM ezcontentobject WHERE id=$objectID" );
                    $version = $rows[0]['current_version'];
                }
                $db->query( "UPDATE eznode_assignment SET is_main=1 WHERE contentobject_id=$objectID AND contentobject_version=$version AND parent_node=$parentMainNodeID" );
                $db->query( "UPDATE eznode_assignment SET is_main=0 WHERE contentobject_id=$objectID AND contentobject_version=$version AND parent_node!=$parentMainNodeID" );

                $contentObject = eZContentObject::fetch( $objectID );
                // The parent's object by id: fetchByNodeID() filters by language, and while
                // an installation runs the base data is not yet in the site's language
                $parentNode = eZContentObjectTreeNode::fetchStructural( $parentMainNodeID );
                $parentContentObject = $parentNode ? eZContentObject::fetch( $parentNode->attribute( 'contentobject_id' ) ) : null;
                if ( $updateSection && $contentObject && $parentContentObject && $contentObject->attribute( 'section_id' ) != $parentContentObject->attribute( 'section_id' ) )
                {
                    $newSectionID = $parentContentObject->attribute( 'section_id' );
                    // the section follows the main location: part of that change, not an assignment of its own (audit)
                    if ( class_exists( 'expAuditHook' ) )
                        expAuditHook::muted( 'content.node.section', function () use ( $mainNodeID, $newSectionID ) {
                            eZContentObjectTreeNode::assignSectionToSubTree( $mainNodeID, $newSectionID );
                        } );
                    else
                        eZContentObjectTreeNode::assignSectionToSubTree( $mainNodeID, $newSectionID );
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

    function fetchByCRC( $pathStr )
    {
        eZDebug::writeWarning( "Obsolete: use eZURLAlias instead", __METHOD__ );
        return null;
    }

    static function fetchByContentObjectID( $contentObjectID, $asObject = true, $contentObjectVersion = false )
    {
        $conds = array( 'contentobject_id' => $contentObjectID );
        if ( $contentObjectVersion !== false )
        {
            $conds['contentobject_version'] = $contentObjectVersion;
        }
        return eZPersistentObject::fetchObjectList( eZContentObjectTreeNode::definition(),
                                                    null,
                                                    $conds,
                                                    null,
                                                    null,
                                                    $asObject );
    }

    static function fetchByRemoteID( $remoteID, $asObject = true )
    {
        return eZContentObjectTreeNode::fetch( false, false, $asObject, array( "remote_id" => $remoteID ) );
    }

    static function fetchByPath( $pathString, $asObject = true )
    {
        return eZContentObjectTreeNode::fetch( false, false, $asObject, array( "path_string" => $pathString ) );
    }

    static function fetchByURLPath( $pathString, $asObject = true )
    {
        if ( $pathString == "" )
        {
            eZDebug::writeWarning( 'Can not fetch, given URLPath is empty', __METHOD__ );
            return null;
        }

        return eZContentObjectTreeNode::fetch( false, false, $asObject, array( "path_identification_string" => $pathString ) );
    }

    /**
     * Fetches path_identification_string for a list of nodes
     *
     * @param array(int) $nodeList
     *
     * @return array Associative array
     */
    static function fetchAliasesFromNodeList( $nodeList )
    {
        if ( !is_array( $nodeList ) || count( $nodeList ) < 1 )
            return array();

        // any number of nodes: asked in IN lists of expDBInList::chunkSize(); false when a list fails, as before
        return expDBInList::rows( eZDB::instance(), 'SELECT node_id, path_identification_string FROM ezcontentobject_tree WHERE', $nodeList, 'node_id' );
    }

    /**
     * Get Main Node Id ( or Main Node if $asObject = true ) by Content Object Id.
     *
     * @param int $objectID
     * @param boolean $asObject
     *
     * @return int|null
     */
    static function findMainNode( $objectID, $asObject = false )
    {
        $objectID = (int)$objectID;
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezcontentobject_tree', [
                [ '$match' => [ 'contentobject_id' => $objectID, '$expr' => [ '$eq' => [ '$node_id', '$main_node_id' ] ] ] ],
                [ '$project' => [ '_id' => 0, 'node_id' => 1 ] ],
            ] );
            $nodeListArray = $rows ?: [];
        }
        else
        {
        $query = "SELECT node_id
                  FROM ezcontentobject_tree
                  WHERE contentobject_id=$objectID AND
                  main_node_id = node_id";
        // kept for the request: the owner of every story line asks for the same main node
        $nodeListArray = expRequestObjectCache::remember( 'mainnode', $objectID, function() use ( $db, $query ) {
            return $db->arrayQuery( $query );
        } );
        }
        if ( is_array( $nodeListArray ) && count( $nodeListArray ) == 1 )
        {
            if ( $asObject )
            {
                 return eZContentObjectTreeNode::fetch( $nodeListArray[0]['node_id'] );
            }
            else
            {
                return $nodeListArray[0]['node_id'];
            }

        }
        else if ( count( $nodeListArray ) > 1 )
        {
            eZDebug::writeError( $nodeListArray , "There are more then one main_node for objectID: $objectID" );
        }

        return null;
    }

    /**
     * Fetches the main nodes for an array of object id's
     * @param array(int) $objectIDArray an array of object IDs
     * @param bool $asObject
     *        Wether to return the result as an array of eZContentObjectTreeNode
     *        (true) or as an array of associative arrays (false)
     * @return array(array|eZContentObjectTreeNode)
     */
    static function findMainNodeArray( $objectIDArray, $asObject = true )
    {
        if ( empty( $objectIDArray ) )
            return null;

        $db = eZDB::instance();
        // any number of ids: asked in IN lists of expDBInList::chunkSize(); false when a list fails, as before
        $nodeListArray = expDBInList::rows( $db,
            "SELECT " .
            "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
            "ezcontentobject.modified, ezcontentobject.name, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, ezcontentobject.section_id, " .
            "ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, " .
            "ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, ezcontentobject_tree.node_id, ezcontentobject_tree.parent_node_id, " .
            "ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, " .
            "ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, ezcontentclass.identifier as class_identifier, ezcontentclass.is_container " .
            "FROM ezcontentobject_tree " .
            "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
            "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id) " .
            "WHERE", (array)$objectIDArray, 'ezcontentobject_tree.contentobject_id', 'int',
            "AND ezcontentobject_tree.main_node_id = ezcontentobject_tree.node_id AND " .
            "ezcontentclass.version = 0"
        );

        if ( $asObject )
        {
            return eZContentObjectTreeNode::makeObjectsArray( $nodeListArray );
        }

        return $nodeListArray;
    }

    /**
     * Fetches a node by ID
     *
     * @param int|array|bool $nodeID Either a node ID or array of node IDs
     * @param string|bool $lang language code to fetch the node in. If not provided, the prioritized language list is used
     * @param bool $asObject True to fetch the node as an eZContentObjectTreeNode, false to fetch its attributes as an array
     * @param array|bool $conditions An associative array (field => value) of fetch conditions. Will be applied as is to the SQL query
     *
     * @return eZContentObjectTreeNode
    */
    static function fetch( $nodeID = false, $lang = false, $asObject = true, $conditions = false )
    {
        $returnValue = null;
        $db = eZDB::instance();

        // MongoDB path — bypass SQL JOIN and use aggregate pipeline instead
        if ( $db->databaseName() === 'mongo' )
        {
            return self::fetchMongo( $nodeID, $lang, $asObject, $conditions );
        }

        if ( $db->databaseName() !== 'mongo' )
        {
            if ( ( is_numeric( $nodeID ) && $nodeID == 1 ) ||
                 ( is_array( $nodeID ) && count( $nodeID ) === 1 && $nodeID[0] == 1 ) )
            {
                $query = "SELECT *
                    FROM ezcontentobject_tree
                    WHERE node_id = 1";
            }
            else
            {
                $versionNameJoins = " AND ";
                if ( $lang )
                {
                    $lang = $db->escapeString( $lang );
                    $versionNameJoins .= " ezcontentobject_name.content_translation = '$lang' ";
                }
                else
                {
                    $versionNameJoins .= eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );
                }

                $languageFilter = ' AND '.eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );

                $sqlCondition = '';

                if ( $nodeID !== false )
                {
                    if ( is_array( $nodeID ) )
                    {
                        if( count( $nodeID ) === 1 )
                        {
                            $sqlCondition = 'node_id = ' . (int) $nodeID[0] . ' AND ';
                        }
                        else
                        {
                            $sqlCondition = $db->generateSQLINStatement( $nodeID, 'node_id', false, true, 'int' ) . ' AND ';
                        }
                    }
                    else
                    {
                        $sqlCondition = 'node_id = ' . (int) $nodeID . ' AND ';
                    }
                }

                if ( is_array( $conditions ) )
                {
                    foreach ( $conditions as $key => $condition )
                    {
                        if ( is_string( $condition ) )
                        {
                            $condition = $db->escapeString( $condition );
                            $condition = "'$condition'";
                        }

                        $sqlCondition .= "ezcontentobject_tree." . $db->escapeString( $key ) . "=$condition AND ";
                    }
                }

                if ( $sqlCondition == '' )
                {
                    eZDebug::writeWarning( 'Cannot fetch node, emtpy ID or no conditions given', __METHOD__ );
                    return $returnValue;
                }

                $query = "SELECT " .
                    "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
                    "ezcontentobject.modified, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, ezcontentobject.section_id, " .
                    "ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, " .
                    "ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, " .
                    "ezcontentobject_tree.node_id, ezcontentobject_tree.parent_node_id, ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, " .
                    "ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, " .
                    "ezcontentclass.identifier as class_identifier, ezcontentclass.is_container, ezcontentobject_name.name, ezcontentobject_name.real_translation " .
                    "FROM ezcontentobject_tree " .
                    "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
                    "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id) " .
                    "INNER JOIN ezcontentobject_name ON ( " .
                    "    ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND " .
                    "    ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version " .
                    ") " .
                    "WHERE $sqlCondition " .
                    "ezcontentclass.version = 0 " .
                    "$languageFilter " .
                    $versionNameJoins;
            }
            // One node by id: its rows are kept for the request (expRequestObjectCache), keyed by the statement
            // itself, so every language and condition variant is its own entry.
            if ( is_numeric( $nodeID ) || ( is_array( $nodeID ) && count( $nodeID ) === 1 ) )
                $nodeListArray = expRequestObjectCache::remember( 'node', md5( $query ), function() use ( $db, $query ) {
                    return $db->arrayQuery( $query );
                } );
            else
                $nodeListArray = $db->arrayQuery( $query );
            if ( is_array( $nodeListArray ) )
                $nodeListArray = self::onePerNodeID( $nodeListArray, $lang );

            if ( is_array( $nodeListArray ) && !empty( $nodeListArray ) )
            {
                if ( $asObject )
                {
                    $returnValue = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, true, null, $lang );
                    if ( count( $returnValue ) === 1 )
                        $returnValue = $returnValue[0];
                }
                else
                {
                    if ( count( $nodeListArray ) === 1 )
                        $returnValue = $nodeListArray[0];
                    else
                        $returnValue = $nodeListArray;
                }
            }
        } // end mysql block

        return $returnValue;
    }

    /**
     * Reduces fetch() rows to one per node id. Several name rows can match for one node (for example when
     * every translation is marked always available); a node must not be returned twice. The first occurrence
     * keeps its place. Of the rows of one node the kept one is the one in the requested language, else the
     * one earliest in the prioritized languages, else the one in the object's initial language, else the first.
     *
     * @param array $rows
     * @param string|bool $lang the language code asked for, if any
     * @return array
     */
    private static function onePerNodeID( array $rows, $lang )
    {
        $byNode = array();
        foreach ( $rows as $row )
        {
            $byNode[$row['node_id']][] = $row;
        }
        if ( count( $byNode ) === count( $rows ) )
            return $rows;

        $prioritized = array_flip( eZContentLanguage::prioritizedLanguageCodes() );
        $pick = function ( array $candidates ) use ( $lang, $prioritized )
        {
            if ( $lang )
            {
                foreach ( $candidates as $row )
                {
                    if ( isset( $row['real_translation'] ) && $row['real_translation'] == $lang )
                        return $row;
                }
            }
            $best = null;
            $bestRank = null;
            foreach ( $candidates as $row )
            {
                if ( isset( $row['real_translation'], $prioritized[$row['real_translation']] ) &&
                     ( $bestRank === null || $prioritized[$row['real_translation']] < $bestRank ) )
                {
                    $best = $row;
                    $bestRank = $prioritized[$row['real_translation']];
                }
            }
            if ( $best !== null )
                return $best;
            foreach ( $candidates as $row )
            {
                $initial = isset( $row['initial_language_id'] ) ? eZContentLanguage::fetch( $row['initial_language_id'] ) : false;
                if ( $initial && isset( $row['real_translation'] ) && $row['real_translation'] == $initial->attribute( 'locale' ) )
                    return $row;
            }
            return $candidates[0];
        };

        $result = array();
        foreach ( $byNode as $candidates )
        {
            $result[] = count( $candidates ) === 1 ? $candidates[0] : $pick( $candidates );
        }
        return $result;
    }

    /**
     * MongoDB-native implementation of fetch() using aggregate pipelines.
     * Joins ezcontentobject_tree, ezcontentobject, ezcontentclass and
     * ezcontentobject_name in-process and returns the same flat row structure
     * that makeObjectsArray() expects.
     *
     * @param int|array|bool $nodeID
     * @param string|bool    $lang
     * @param bool           $asObject
     * @param array|bool     $conditions  field => value pairs matched on ezcontentobject_tree
     *
     * @return eZContentObjectTreeNode|array|null
     */
    static function fetchMongo( $nodeID = false, $lang = false, $asObject = true, $conditions = false )
    {
        $db = eZDB::instance();

        // --- Build the match filter for ezcontentobject_tree -----------------
        $treeMatch = [];

        if ( $nodeID !== false )
        {
            if ( is_array( $nodeID ) )
                $treeMatch['node_id'] = [ '$in' => array_map( 'intval', $nodeID ) ];
            else
                $treeMatch['node_id'] = (int) $nodeID;
        }

        if ( is_array( $conditions ) )
        {
            foreach ( $conditions as $key => $value )
            {
                // Strip table prefix if caller passed "ezcontentobject_tree.field"
                $field = str_replace( 'ezcontentobject_tree.', '', $key );
                $treeMatch[$field] = is_numeric( $value ) ? (int) $value : $value;
            }
        }

        if ( empty( $treeMatch ) )
        {
            eZDebug::writeWarning( 'fetchMongo: empty match — no nodeID or conditions given', __METHOD__ );
            return null;
        }

        // --- Aggregate pipeline: tree → object → class → name ---------------
        $pipeline = [
            [ '$match' => $treeMatch ],
            [
                '$lookup' => [
                    'from'         => 'ezcontentobject',
                    'localField'   => 'contentobject_id',
                    'foreignField' => 'id',
                    'as'           => '_obj',
                ],
            ],
            [ '$unwind' => [ 'path' => '$_obj', 'preserveNullAndEmptyArrays' => true ] ],
            [
                '$lookup' => [
                    'from' => 'ezcontentclass',
                    'let'  => [ 'cid' => '$_obj.contentclass_id' ],
                    'pipeline' => [
                        [ '$match' => [ '$expr' => [ '$and' => [
                            [ '$eq' => [ '$id', '$$cid' ] ],
                            [ '$eq' => [ '$version', 0 ] ],
                        ] ] ] ],
                    ],
                    'as' => '_cls',
                ],
            ],
            [ '$unwind' => [ 'path' => '$_cls', 'preserveNullAndEmptyArrays' => true ] ],
            [
                '$lookup' => [
                    'from' => 'ezcontentobject_name',
                    'let'  => [
                        'oid' => '$contentobject_id',
                        'ver' => '$contentobject_version',
                    ],
                    'pipeline' => [
                        [ '$match' => [ '$expr' => [ '$and' => [
                            [ '$eq' => [ '$contentobject_id', '$$oid' ] ],
                            [ '$eq' => [ '$content_version',  '$$ver' ] ],
                        ] ] ] ],
                        [ '$project' => [ '_id' => 0, 'name' => 1, 'real_translation' => 1 ] ],
                    ],
                    'as' => '_names',
                ],
            ],
        ];

        $rows = $db->aggregate( 'ezcontentobject_tree', $pipeline );

        if ( empty( $rows ) )
            return null;

        // --- Flatten each aggregate result into the SQL-style row format -----
        $nodeListArray = [];
        foreach ( $rows as $r )
        {
            // the name row of the language the SQL filter picks (every translation of the version is read)
            $names = array();
            foreach ( isset( $r['_names'] ) ? $r['_names'] : array() as $nameRow )
                $names[] = is_array( $nameRow ) ? $nameRow : iterator_to_array( $nameRow );
            $name = eZContentObject::mongoPickNameRow( $names, $lang, isset( $r['_obj']['initial_language_id'] ) ? (int)$r['_obj']['initial_language_id'] : 0 );
            $row = [
                // from ezcontentobject
                'contentclass_id'              => $r['_obj']['contentclass_id']  ?? null,
                'current_version'              => $r['_obj']['current_version']  ?? null,
                'id'                           => $r['_obj']['id']               ?? null,
                'initial_language_id'          => $r['_obj']['initial_language_id'] ?? null,
                'language_mask'                => $r['_obj']['language_mask']    ?? null,
                'modified'                     => $r['_obj']['modified']         ?? null,
                'owner_id'                     => $r['_obj']['owner_id']         ?? null,
                'published'                    => $r['_obj']['published']        ?? null,
                'object_remote_id'             => $r['_obj']['remote_id']        ?? null,
                'section_id'                   => $r['_obj']['section_id']       ?? null,
                'status'                       => $r['_obj']['status']           ?? null,
                // from ezcontentobject_tree
                'contentobject_id'             => $r['contentobject_id']              ?? null,
                'contentobject_is_published'   => $r['contentobject_is_published']    ?? null,
                'contentobject_version'        => $r['contentobject_version']         ?? null,
                'depth'                        => $r['depth']                         ?? null,
                'is_hidden'                    => $r['is_hidden']                     ?? null,
                'is_invisible'                 => $r['is_invisible']                  ?? null,
                'main_node_id'                 => $r['main_node_id']                  ?? null,
                'modified_subnode'             => $r['modified_subnode']              ?? null,
                'node_id'                      => $r['node_id']                       ?? null,
                'parent_node_id'               => $r['parent_node_id']               ?? null,
                'path_identification_string'   => $r['path_identification_string']    ?? null,
                'path_string'                  => $r['path_string']                   ?? null,
                'priority'                     => $r['priority']                      ?? null,
                'remote_id'                    => $r['remote_id']                     ?? null,
                'sort_field'                   => $r['sort_field']                    ?? null,
                'sort_order'                   => $r['sort_order']                    ?? null,
                // from ezcontentclass
                'class_serialized_name_list'   => $r['_cls']['serialized_name_list']  ?? null,
                'class_identifier'             => $r['_cls']['identifier']            ?? null,
                'is_container'                 => $r['_cls']['is_container']          ?? null,
                // from ezcontentobject_name
                'name'                         => $name['name'] ?? ( $r['_obj']['name'] ?? '' ),
                'real_translation'             => $name['real_translation'] ?? null,
            ];
            $nodeListArray[] = $row;
        }

        if ( empty( $nodeListArray ) )
            return null;

        if ( $asObject )
        {
            $returnValue = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, true, null, $lang );
            return ( count( $returnValue ) === 1 ) ? $returnValue[0] : $returnValue;
        }
        else
        {
            return ( count( $nodeListArray ) === 1 ) ? $nodeListArray[0] : $nodeListArray;
        }
    }

    /*!
     \static
     Finds the node for the object \a $contentObjectID which placed as child of node \a $parentNodeID.
     \return An eZContentObjectTreeNode object or \c null if no node was found.
    */
    static function fetchNode( $contentObjectID, $parentNodeID )
    {
        $returnValue = null;
        $ini = eZINI::instance();
        $db = eZDB::instance();
        $contentObjectID =(int) $contentObjectID;
        $parentNodeID =(int) $parentNodeID;
        $query = "SELECT ezcontentobject_tree.*,
                         ezcontentclass.serialized_name_list as class_serialized_name_list,
                         ezcontentclass.identifier as class_identifier,
                         ezcontentclass.is_container as is_container
                  FROM ezcontentobject_tree,
                       ezcontentobject,
                       ezcontentclass
                  WHERE ezcontentobject_tree.contentobject_id = '$contentObjectID' AND
                        ezcontentobject.id = '$contentObjectID' AND
                        ezcontentobject_tree.parent_node_id = '$parentNodeID' AND
                        ezcontentclass.version=0 AND
                        ezcontentclass.id = ezcontentobject.contentclass_id AND ".
                        eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );

        $nodeListArray = $db->arrayQuery( $query );
        if ( is_array( $nodeListArray ) && count( $nodeListArray ) == 1 )
        {
            $retNodeArray = eZContentObjectTreeNode::makeObjectsArray( $nodeListArray, false );
            $returnValue = $retNodeArray[0];
        }
        return $returnValue;
    }

    function fetchParent()
    {
        // The virtual node of a draft that has no placement yet (content/versionview of a new object) has no
        // parent: null, without fetch()'s warning about an empty node id.
        $parentNodeID = $this->attribute( 'parent_node_id' );
        if ( !$parentNodeID )
            return null;
        // A template reads $node.parent.<attribute> many times: the parent is fetched once for this node and given
        // again, as long as its parent node id is the same and nothing was written since (expRequestObjectCache).
        $parent = expRequestObjectCache::objectMemo( $this, 'parent', (int)$parentNodeID, $found );
        if ( $found )
            return $parent;
        $parent = $this->fetch( $parentNodeID );
        expRequestObjectCache::setObjectMemo( $this, 'parent', (int)$parentNodeID, $parent );
        return $parent;
    }

    /**
     * A node by id whatever the prioritized languages, for operations on the
     * tree itself - placing a node, building its path - rather than on what a
     * visitor sees. fetch() filters by language, so while an installation runs
     * (the base data not yet in the site's language) it did not find parents
     * that were there.
     *
     * @param int $nodeID
     * @return eZContentObjectTreeNode|null
     */
    static function fetchStructural( $nodeID )
    {
        $node = eZContentObjectTreeNode::fetch( $nodeID );
        if ( $node instanceof eZContentObjectTreeNode )
            return $node;
        $db = eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT * FROM ezcontentobject_tree WHERE node_id = ' . (int)$nodeID );
        return $rows ? new eZContentObjectTreeNode( $rows[0] ) : null;
    }

    function pathArray()
    {
        $pathString = $this->attribute( 'path_string' );
        $pathItems = explode( '/', (string)$pathString );
        $pathArray = array();
        foreach ( $pathItems as $pathItem )
        {
            if ( $pathItem != '' )
                $pathArray[] = (int) $pathItem;
        }
        return $pathArray;
    }


    /**
     * Returns the nodes above this node, from the root down (the "path" attribute).
     *
     * The last element of the path string is the node's own and is left out. A node without node ID (the preview node
     * of an object that was never published, built by content/versionview) has the parent's path string with an empty
     * last element (/1/2/58//): its last element is the parent, which is part of the path.
     *
     * @return eZContentObjectTreeNode[]
     */
    function fetchPath()
    {
        $nodePath = $this->attribute( 'path_string' );

        return static::fetchNodesByPathString( $nodePath, $this->pathStringEndsWithParent(), true );
    }

    /**
     * Returns true when the last element of the path string is the parent node rather than the node itself: the node
     * has no node ID yet (a preview node of an object that was never published) and the path string is not empty.
     *
     * @return bool
     */
    function pathStringEndsWithParent()
    {
        return !$this->attribute( 'node_id' ) && trim( (string)$this->attribute( 'path_string' ), '/' ) !== '';
    }

    /*!
     \static
     \return An array with content node objects that is present in the node path \a $nodePath.
     \param $withLastNode If \c true the last node in the path is included in the list.
                          The last node is the node which the path was fetched from.
     \param $asObjects If \c true then return PHP objects, if not return raw row data.
     \param $limit maximum number of nodes in the path to use, starting from last node
    */
    static function fetchNodesByPathString( $nodePath, $withLastNode = false, $asObjects = true, $limit = false )
    {
        $nodesListArray = array();
        $pathString = eZContentObjectTreeNode::createNodesConditionSQLStringFromPath( $nodePath, $withLastNode, $limit );

        if ( $pathString  )
        {
            $db = eZDB::instance();
            if ( $db->databaseName() === 'mongo' )
            {
                // $pathString is SQL like "node_id IN (2,67) AND" or "node_id = 2 AND"
                // parse the node IDs out of it and use fetchMongo
                $nodeIDs = array();
                if ( preg_match( '/node_id\s+IN\s*\(([0-9,\s]+)\)/i', $pathString, $m ) )
                    $nodeIDs = array_map( 'intval', explode( ',', $m[1] ) );
                elseif ( preg_match( '/node_id\s*=\s*([0-9]+)/i', $pathString, $m ) )
                    $nodeIDs = [ (int)$m[1] ];

                if ( !empty( $nodeIDs ) )
                {
                    $result = eZContentObjectTreeNode::fetchMongo( $nodeIDs, false, $asObjects );
                    if ( $result === null )
                        return array();
                    // fetchMongo returns single object when count=1 — normalise to array
                    if ( !is_array( $result ) || ( !empty($result) && !is_array( reset($result) ) && !( reset($result) instanceof eZContentObjectTreeNode ) ) )
                        $nodesListArray = [ $result ];
                    else
                        $nodesListArray = $result;
                }
                // the SQL engines join each node with its object: the root node 1 has none (object 0) and is never
                // in a path. Kept here, it put an unnamed node before every page's path, so a front page's title
                // read "Home / Content" instead of "Home"
                $nodesListArray = array_values( array_filter( $nodesListArray, function ( $node ) {
                    $objectID = $node instanceof eZContentObjectTreeNode ? $node->attribute( 'contentobject_id' )
                              : ( is_array( $node ) && isset( $node['contentobject_id'] ) ? $node['contentobject_id'] : 0 );
                    return (int)$objectID > 0;
                } ) );
                return $nodesListArray;
            }

            $nodesListArray = $db->arrayQuery(
                "SELECT " .
                "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
                "ezcontentobject.modified, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, ezcontentobject.section_id, " .
                "ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, ezcontentobject_tree.depth, " .
                "ezcontentobject_tree.is_hidden, ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, ezcontentobject_tree.node_id, " .
                "ezcontentobject_tree.parent_node_id, ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, " .
                "ezcontentobject_tree.sort_field, ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, ezcontentclass.identifier as class_identifier, " .
                "ezcontentclass.is_container as is_container, ezcontentobject_name.name, ezcontentobject_name.real_translation " .
                "FROM ezcontentobject_tree " .
                "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
                "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id) " .
                "INNER JOIN ezcontentobject_name ON ( " .
                "    ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND " .
                "    ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version " .
                ") " .
                "WHERE $pathString ezcontentclass.version = 0 AND " .  eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' ) . " " .
                "ORDER BY path_string"
            );
        }

        if ( $asObjects )
        {
            return eZContentObjectTreeNode::makeObjectsArray( $nodesListArray );
        }
        return $nodesListArray;
    }

    /*!
     \static
     Extracts each node that in the path from db and returns an array of class identifiers
     \param $nodePath A string containing the path of the node, it consists of
                      node IDs starting from the root and delimited by / (slash).
     \param $withLastNode If \c true the last node in the path is included in the list.
                          The last node is the node which the path was fetched from.
     \param $limit maximum number of nodes in the path to use, starting from last node
     \return An array with class identifier and node ID.

     Example
     \code
     $list = fetchClassIdentifierListByPathString( '/2/10/', false );
     \endcode
    */
    static function fetchClassIdentifierListByPathString( $nodePath, $withLastNode, $limit = false )
    {
        $itemList = array();
        $nodes = eZContentObjectTreeNode::fetchNodesByPathString( $nodePath, $withLastNode, false, $limit );

        foreach ( $nodes as $node )
        {
            $itemList[]  = array( 'node_id'          => $node['node_id'],
                                  'class_identifier' => $node['class_identifier'] );
        }

        return $itemList;
    }

    /*!
     Add a child for this node to the object tree.
     \param $contentobjectID      The ID of the contentobject the child-node should point to.
     \param $asObject             If true it will return the new child-node as an object, if not it returns the ID.
     \param $contentObjectVersion The version to use on the newly created child-node, if
                                  false it uses the current_version of the specified object.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function addChild( $contentobjectID, $asObject = false, $contentObjectVersion = false )
    {
        return self::addChildTo( $contentobjectID, $this->attribute( 'node_id' ), $asObject, $contentObjectVersion );
    }

    /*!
     Add a child to the object tree.
     \param $contentobjectID      The ID of the contentobject the child-node should point to.
     \param $nodeID               The ID of the parent-node to add child-node to.
     \param $asObject             If true it will return the new child-node as an object, if not it returns the ID.
     \param $contentObjectVersion The version to use on the newly created child-node, if
                                  false it uses the current_version of the specified object.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function addChildTo( $contentobjectID, $nodeID, $asObject = false, $contentObjectVersion = false )
    {
        self::$FetchBatchEpoch++;
        // The tree, not a translation: the parent whatever the prioritized languages
        $node = eZContentObjectTreeNode::fetchStructural( $nodeID );
        if ( !$node )
            return false;
        $contentObject = eZContentObject::fetch( $contentobjectID );
        if ( !$contentObject )
        {
            return false;
        }

        if ( !$contentObjectVersion )
        {
            $contentObjectVersion = $contentObject->attribute( 'current_version' );
        }

        $db = eZDB::instance();
        $parentMainNodeID = $node->attribute( 'node_id' ); //$parent->attribute( 'main_node_id' );
        $parentPath = $node->attribute( 'path_string' );
        $parentDepth = $node->attribute( 'depth' );
        $isInvinsible = $node->attribute( 'is_invisible' );

        $nodeDepth = $parentDepth + 1 ;

        $insertedNode = eZContentObjectTreeNode::create( $parentMainNodeID, $contentobjectID );

        // set default sorting from content class
        $contentClass = $contentObject->attribute( 'content_class' );
        $insertedNode->setAttribute( 'sort_field', $contentClass->attribute( 'sort_field' ) );
        $insertedNode->setAttribute( 'sort_order', $contentClass->attribute( 'sort_order' ) );

        $insertedNode->setAttribute( 'depth', $nodeDepth );
        $insertedNode->setAttribute( 'path_string', '/TEMPPATH' );

        $insertedNode->setAttribute( 'contentobject_version', $contentObjectVersion );

        // If the parent node is invisible, the new created node should be invisible as well.
        $insertedNode->setAttribute( 'is_invisible', $isInvinsible );

        $db->begin();
        try
        {
            try
            {
                $insertedNode->store();
                $insertedID = $insertedNode->attribute( 'node_id' );
                $newNodePath = $parentPath . $insertedID . '/';
                $insertedNode->setAttribute( 'path_string', $newNodePath );
                $insertedNode->store();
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

        if ( $asObject )
        {
            return $insertedNode;
        }
        else
        {
            return $insertedID;
        }
    }

    /**
     * pathWithNames() could not build the node's URL path in the languages of this siteaccess and falls back to
     * content/view/full/<id>. When every node of the path has a URL alias, only in other languages (content of a
     * site in another language, asked for from a siteaccess that does not show that language, as a sitemap cronjob
     * does), that is the designed fallback and only debug output. When an element has no alias at all, the URL
     * aliases are missing and updateniceurls.php rebuilds them: that is an error, as before.
     *
     * @param array $pathArray the node ids of the path asked for
     */
    protected function reportMissingPath( array $pathArray )
    {
        $nodeID = $this->attribute( 'node_id' );
        $missing = array();
        foreach ( $pathArray as $pathNodeID )
        {
            if ( !$this->hasURLAlias( $pathNodeID ) )
                $missing[] = $pathNodeID;
        }
        if ( $missing )
            eZDebug::writeError( __CLASS__ . "::pathWithNames() failed to fetch path of node $nodeID: no URL alias for node(s) " . implode( ', ', $missing ) . ", falling back to generated url entries. Run updateniceurls.php to fix the problem.", __METHOD__ );
        else
            eZDebug::writeDebug( "Node $nodeID has no URL alias path in the languages of this siteaccess, only in others; content/view/full/$nodeID is used", __METHOD__ );
    }

    /**
     * Whether a node has a URL alias in any language.
     *
     * @param int $nodeID
     * @return bool
     */
    protected function hasURLAlias( $nodeID )
    {
        return (bool)eZURLAliasML::fetchByAction( 'eznode', $nodeID );
    }

    /*!
     \return an url alias for the current node. It will generate a unique alias.
    */
    function pathWithNames( $regenerateCurrent = false )
    {
        // Only set name if current node is not the content root
        $ini = eZINI::instance( 'content.ini' );
        $contentRootID = $ini->variable( 'NodeSettings', 'RootNode' );
        if ( $this->attribute( 'node_id' ) != $contentRootID )
        {
            $pathArray = $this->pathArray();
            // Get rid of node with ID 1 (a special node)
            array_shift( $pathArray );
            if ( $regenerateCurrent )
            {
                // Get rid of current node, path element for this will be calculated
                array_pop( $pathArray );
            }
            if ( count( $pathArray ) == 0 )
            {
                $path = '';
            }
            else
            {
                if ( !$regenerateCurrent && $this->FetchBatch !== null )
                    $this->primeURLAliasBatch();
                $path = eZURLAliasML::fetchPathByActionList( "eznode", $pathArray, $this->CurrentLanguage );
            }

            // Fallback in case fetchPathByActionList() fails,
            // then we ask for the path from the parent and generate the current
            // entry ourselves.
            if ( $path === null )
            {
                if ( $this->attribute( 'depth' ) == 0 ) // Top node should just return empty string
                {
                    return '';
                }

                $this->reportMissingPath( $pathArray );

                // Return a perma-link when the path lookup failed, this link will always work
                $path = 'content/view/full/' . $this->attribute( 'node_id' );
                return $path;
            }

            if ( $regenerateCurrent )
            {
                $nodeName = $this->attribute( 'name' );
                $nodeName = eZURLAliasML::convertToAlias( $nodeName, 'node_' . $this->attribute( 'node_id' ) );

                if ( $path != '' )
                {
                    $path .= '/' . $nodeName ;
                }
                else
                {
                    $path  = $nodeName ;
                }
            }
        }
        else
        {
            $path = '';
        }

        if ( $regenerateCurrent )
        {
            $path = $this->checkPath( $path );
        }
        return $path;
    }

    /*!
     Check if a node with the same name already exists. If so create a $name + __x value.
    */
    function checkPath( $path )
    {
        $path = eZURLAliasML::cleanURL( $path );
        $elements = explode( "/", $path );
        $element = array_pop( $elements );
        return $this->adjustPathElement( $element );
    }

    /*!
     Checks the path element $element against reserved words and existing elements.
     If the path element is already used, it will append a number and try again.

     The adjusted path element is returned.

     \param $element The desired url element name
     \param $useParentFromNodeObject Use the parent from node object as a base
                                     for checking name collisions. This is needed
                                     when moving nodes, and the url entries are
                                     not updated yet.

     \code
     echo $node->adjustPathElement( 'Content' ); // outputs Content1
     \endcode
     */
    function adjustPathElement( $element, $useParentFromNodeObject = false )
    {
        $nodeID       = (int)$this->attribute( 'node_id' );
        $parentNodeID = (int)$this->attribute( 'parent_node_id' );
        $action       = "eznode:" . $nodeID;

        $elements = eZURLAliasML::fetchByAction( 'eznode', $nodeID );
        if ( count( $elements ) > 0 and !$useParentFromNodeObject )
        {
            $parentElementID = (int)$elements[0]->attribute( 'parent' );
            return eZURLAliasML::findUniqueText( $parentElementID, $element, $action );
        }
        else
        {
            $parentElements = eZURLAliasML::fetchByAction( 'eznode', $parentNodeID );
            if ( count( $parentElements ) > 0 && $parentElements[0]->attribute( 'text' ) != '' )
            {
                // Pick one of the parents and get the ID
                $parentElementID = (int)$parentElements[0]->attribute( 'id' );
                return eZURLAliasML::findUniqueText( $parentElementID, $element, $action );
            }
        }
        return eZURLAliasML::findUniqueText( 0, $element, $action );
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     */
    function updateSubTreePath( $updateParent = true, $nodeMove = false )
    {
        $changeCount = 0;

        $nodeID       = $this->attribute( 'node_id' );
        $parentNodeID = $this->attribute( 'parent_node_id' );

        // Avoid recursion due to database inconsistencies
        if ( $nodeID === $parentNodeID )
        {
            eZDebug::writeError( "Parent node ID equals node ID for node: $nodeID. The node cannot be a parent of itself!", __METHOD__ );
            return false;
        }

        // Only set name if current node is not the content root
        $ini = eZINI::instance( 'content.ini' );
        $contentRootID = $ini->variable( 'NodeSettings', 'RootNode' );
        $obj           = $this->object();
        $alwaysMask    = ( $obj->attribute( 'language_mask' ) & 1 );
        $languages     = $obj->allLanguages();
        $nameList      = array();

        $initialLanguageID      = $obj->attribute( 'initial_language_id' );
        $pathIdentificationName = false;
        // The main language is not an extra one: they use the element its address has
        usort( $languages, function ( $a, $b ) { return (int)$a->isExtra() - (int)$b->isExtra(); } );
        foreach ( $languages as $language )
        {
            $nodeName = '';
            if ( $nodeID != $contentRootID )
            {
                $objClass = $obj->attribute( 'content_class' );
                $nodeName = $objClass->urlAliasName( $obj, false, $language->attribute( 'locale' ) );
                $nodeName = eZURLAliasFilter::processFilters( $nodeName, $language, $this );
                $nodeName = eZURLAliasML::convertToAlias( $nodeName, 'node_' . $nodeID );
                $nodeName = $this->adjustPathElement( $nodeName, $nodeMove );

                // Compatibility mode:
                // Store name for the 'path_identification_string' column.
                if ( $initialLanguageID == $language->attribute( 'id' ) )
                {
                    $pathIdentificationName = eZURLAliasML::convertToAliasCompat( $nodeName, 'node_' . $nodeID );
                }
            }
            $nameList[] = array( 'text'     => $nodeName,
                                 'language' => $language );
        }

        $parentActionName  = "eznode";
        $parentActionValue = $parentNodeID;

        $parentElementID = false;
        $existingElements = eZURLAliasML::fetchByAction( "eznode", $nodeID );
        $existingElementID = null;
        if ( count( $existingElements ) > 0 )
        {
            $existingElementID = $existingElements[0]->attribute( 'id' );
            $parentElementID = $existingElements[0]->attribute( 'parent' );
        }

        // If we have parent element it means the node is already published
        // and we have to see if it has been moved
        if ( $parentNodeID != 1 and $updateParent )
        {
            $parents = eZURLAliasML::fetchByAction( "eznode", $parentNodeID );
            if ( count( $parents ) == 0 )
            {
                $parentNode = $this->fetchParent();

                if ( !$parentNode )
                {
                    return false;
                }

                $result = $parentNode->updateSubTreePath();
                if ( !$result )
                {
                    return false;
                }
                $parents = eZURLAliasML::fetchByAction( $parentActionName, $parentActionValue );
                if ( count( $parents ) == 0 )
                {
                    return false;
                }
                $oldParentElementID = $parentElementID;
                foreach ( $parents as $paren )
                {
                    $parentElementID = 0;
                    if ( $paren->attribute( 'text' ) != '' )
                    {
                        $parentElementID = (int)$paren->attribute( 'link' );
                        break;
                    }
                }
            }
            else
            {
                $oldParentElementID = $parentElementID;
                $parentElementID = 0;
                foreach ( $parents as $paren )
                {
                    if ( $paren->attribute( 'text' ) != '' )
                    {
                        $parentElementID = (int)$paren->attribute( 'link' );
                        break;
                    }
                }
            }
        }
        else // Parent is ID 1, ie. this node is top-level
        {
        }

        $this->updatePathIdentificationString( $pathIdentificationName );

        $languageID = $obj->attribute( 'initial_language_id' );
        $cleanup    = false;
        foreach ( $nameList as $nameEntry )
        {
            $text     = $nameEntry['text'];
            $language = $nameEntry['language'];
            $result = eZURLAliasML::storePath( $text, 'eznode:' . $nodeID, $language, false, $alwaysMask, $parentElementID, $cleanup );
            if ( $result['status'] === true )
                $changeCount++;
        }
        return $changeCount;
    }

    /*!
     \private
     Updates the path_identification_string field in ezcontentobject_tree by
     fetching the value from the parent and appending $pathIdentificationName.

     \note This stores the current object to the database
     */
    function updatePathIdentificationString( $pathIdentificationName )
    {
        // Update the path_identification_string column for the node
        $pathIdentificationString = '';
        if ( $this->attribute( 'parent_node_id' ) != 1 )
        {
            if ( !isset( $parentNode ) )
                $parentNode = self::fetchStructural( $this->attribute( 'parent_node_id' ) );
            // Avoid crashes due to database inconsistencies
            if ( $parentNode instanceof eZContentObjectTreeNode )
            {
                // NULL where the database keeps an empty string as NULL (Oracle: the top level node's)
                $pathIdentificationString = (string)$parentNode->attribute( 'path_identification_string' );
            }
            else
            {
                eZDebug::writeError( 'Failed to fetch parent node for pathIdentificationName "' . $pathIdentificationName .
                                     '" and parent_node_id ' . $this->attribute( 'parent_node_id' ), __METHOD__ );
            }
        }
        if ( strlen( $pathIdentificationString ) > 0 )
            $pathIdentificationString .= '/' . $pathIdentificationName;
        else
            $pathIdentificationString = $pathIdentificationName;
        // The subtree below is rewritten by cutting the old string's length off the front of each
        // descendant's string, so that length has to be the one stored now. A node object can be older
        // than its row (built from a row read before an ancestor was renamed, as the package installer's
        // alias regeneration does); its own copy then has the wrong length and every path below came out
        // shifted ('fit_healthyhy/...').
        $db = eZDB::instance();
        $storedRows = $db->arrayQuery( "SELECT path_identification_string FROM ezcontentobject_tree WHERE node_id = " . (int)$this->attribute( 'node_id' ) );
        if ( $storedRows )
            $this->setAttribute( 'path_identification_string', (string)$storedRows[0]['path_identification_string'] );
        if ( $this->attribute( 'path_identification_string' ) != $pathIdentificationString )
        {
            $db->query(
                "UPDATE ezcontentobject_tree " .
                "SET path_identification_string = " .
                    $db->concatString(
                        array(
                            "'" . $db->escapeString( $pathIdentificationString ) . "'",
                            $db->subString(
                                "path_identification_string",
                                mb_strlen( $this->attribute( 'path_identification_string' ) ) + 1
                            )
                        )
                    ) . " " .
                "WHERE path_string LIKE '{$this->attribute( 'path_string' )}_%'"
            );

            $this->setAttribute( 'path_identification_string', $pathIdentificationString );
            $this->sync();
        }
    }

    /*!
     \static
     \sa removeThis
    */
    static function removeNode( $nodeID = 0 )
    {
        $node = eZContentObjectTreeNode::fetch( $nodeID );
        if ( !is_object( $node ) )
        {
            return;
        }

        return $node->removeThis();
    }

    /*!
      Removes the current node.
      Use ->removeNodeFromTree() if you need to handle main node change + remove object if needed

      \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removeThis()
    {
        $ini = eZINI::instance();

        $object = $this->object();
        $nodeID = $this->attribute( 'node_id' );
        $objectID = $object->attribute( 'id' );
        // the GraphQL event journal: the location as it is now, for the trash or delete event that follows its removal
        if ( class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::locationRemoving( $this );
        // ezpEvent content/location/remove (node ID, object ID): the location is still there with its URL aliases, which
        // are removed with it below; a listener that needs the page's own URLs (exp_proxy_purge: a CDN in front purges
        // by URL) collects them here
        if ( class_exists( 'ezpEvent' ) )
            ezpEvent::getInstance()->notify( 'content/location/remove', array( (int)$nodeID, (int)$objectID ) );
        // Audit: the callers record the removal as a whole (removeNodeFromTree(), removeSubtrees(),
        // eZContentOperationCollection::removeNodes(); doc/eng-us/bc/6.0/audit.md, content.node.remove*)

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                $nodePath = $this->attribute( 'path_string' );
                $childrensPath = $nodePath ;

                $pathString = " path_string like '$childrensPath%' ";

                // A node with rows below it is not removed on its own: the rows below would be deleted with it
                // and their objects would be left without a location. The locking read also keeps a child from
                // being published below the node until the transaction ends.
                $rowsBelow = self::lockRowsBelow( $this );
                if ( $rowsBelow )
                {
                    eZDebug::writeError( "Refusing to remove node $nodeID: " . count( $rowsBelow ) .
                                         " node(s) are below it, remove it with its subtree",
                                         __METHOD__ );
                    throw new RuntimeException( "Node $nodeID has nodes below it and cannot be removed on its own" );
                }

                $urlAlias = $this->attribute( 'url_alias' );

                // Remove static cache
                if ( $ini->variable( 'ContentSettings', 'StaticCache' ) == 'enabled' )
                {
                    $optionArray = array( 'iniFile'      => 'site.ini',
                                          'iniSection'   => 'ContentSettings',
                                          'iniVariable'  => 'StaticCacheHandler' );

                    $options = new ezpExtensionOptions( $optionArray );

                    $staticCacheHandler = eZExtension::getHandlerClass( $options );

                    $staticCacheHandler->removeURL( "/" . $urlAlias );
                    $staticCacheHandler->generateAlwaysUpdatedCache();

                    $parent = $this->fetchParent();
                }

                $db->query( "DELETE FROM ezcontentobject_tree
                            WHERE $pathString OR
                            path_string = '$nodePath'" );

                // Re-cache parent node
                if ( $ini->variable( 'ContentSettings', 'StaticCache' ) == 'enabled' )
                {
                    if ( $parent )
                    {
                        $staticCacheHandler->cacheURL( "/" . $parent->urlAlias() );
                    }
                }

                // Clean up URL alias entries
                eZURLAliasML::removeByAction( 'eznode', $nodeID );

                // Clean up content cache
                eZContentCacheManager::clearContentCacheIfNeeded( $this->attribute( 'contentobject_id' ) );

                // clean up user cache
                if ( in_array( $object->attribute( 'contentclass_id' ), eZUser::contentClassIDs() ) )
                {
                    eZUser::removeSessionData( $objectID );
                    eZUser::groupsChanged( $objectID );
                }

                $parentNode = $this->attribute( 'parent' );
                if ( is_object( $parentNode ) )
                {
                    eZContentCacheManager::clearContentCacheIfNeeded( $parentNode->attribute( 'contentobject_id' ) );
                    $parentNode->updateAndStoreModified();
                    eZNodeAssignment::purgeByParentAndContentObjectID( $parentNode->attribute( 'node_id' ), $objectID );
                }

                // Clean up policies and limitations
                eZRole::cleanupByNode( $this );

                // Clean up recent items
                eZContentBrowseRecent::removeRecentByNodeID( $nodeID );

                // Clean up bookmarks
                eZContentBrowseBookmark::removeByNodeID( $nodeID );

                // Clean up tip-a-friend counter
                eZTipafriendCounter::removeForNode( $nodeID );

                // Clean up view counter
                eZViewCounter::removeCounter( $nodeID );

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

    /*!
     \static
     Returns information on what will happen if all subtrees in \a $deleteIDArray
     is removed. The returned structure is:
     - move_to_trash     - \c true if removed objects can be moved to trash,
                           some objects are not allowed to be in trash (e.g user).
     - total_child_count - The total number of children for all delete items, whatever the user may read
     - can_remove_all    - Will be set to \c true if all selected items can be removed, \c false otherwise
     - delete_list - A list of all subtrees that should be removed, structure:
     -- node               - The content node
     -- object             - The content object
     -- class              - The content class
     -- node_name          - The name of the node
     -- child_count        - Total number of child items below the node, whatever the user may read
     -- can_remove         - Boolean which tells if the user has permission to remove the node
     -- can_remove_subtree - Boolean which tells if the user has permission to remove items in the subtree
     -- new_main_node_id   - The new main node ID for the node if it needs to be moved, or \c false if not
     -- object_node_count  - The number of nodes the object has (before removal)
     -- sole_node_count    - The number of nodes in the subtree (excluding current) that does
                             not have multiple locations.

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function subtreeRemovalInformation( $deleteIDArray )
    {
        return eZContentObjectTreeNode::removeSubtrees( $deleteIDArray, true, true );
    }

    /*!
     \static
     Will remove the nodes in the subtrees defined in \a $deleteIDArray,
     it will only remove the nodes unless there are no more nodes for
     an object in which case the object is removed too.

     \param $moveToTrash If \c true it will move the object to trash, if \c false
                         the object will be purged from the system.
     \param $infoOnly If set to \c true then it will not remove the subtree
                      but instead return information on what will happen
                      if it is removed. See subtreeRemovalInformation() for the
                      returned structure.

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function removeSubtrees( $deleteIDArray, $moveToTrash = true, $infoOnly = false )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        // A removal must find every child, whatever languages the siteaccess shows.
        $previousCronjobMode = !empty( $GLOBALS['eZContentLanguageCronjobMode'] );
        eZContentLanguage::setCronjobMode( true );
        try
        {
            $moveToTrashAllowed = true;
            $deleteResult = array();
            $totalChildCount = 0;
            $totalLoneNodeCount = 0;
            $canRemoveAll = true;
            $hasPendingObject = false;
            $selectedLocations = array();

            $db = eZDB::instance();
            $db->begin();
            try
            {
                try
                {

                    foreach ( $deleteIDArray as $deleteID )
                    {
                        $node = eZContentObjectTreeNode::fetch( $deleteID );
                        if ( $node === null )
                            continue;

                        $object = $node->attribute( 'object' );
                        if ( $object === null )
                            continue;

                        $class = $object->attribute( 'content_class' );
                        $canRemove = $node->attribute( 'can_remove' );
                        $canRemoveSubtree = true;

                        $nodeID = $node->attribute( 'node_id' );
                        $nodeName = $object->attribute( 'name' );

                        $childCount = 0;
                        $newMainNodeID = false;
                        $objectNodeCount = 0;
                        $visibleChildCount = 0;

                        if ( $canRemove )
                        {
                            $moveToTrashAllowed = $node->isNodeTrashAllowed();

                            $visibleChildCount = $node->subTreeCount( array( 'Limitation' => array() ) );
                            $childCount = $node->subtreeTotalNodeCount();
                            $totalChildCount += $childCount;

                            $allAssignedNodes = $object->attribute( 'assigned_nodes' );
                            $objectNodeCount = count( $allAssignedNodes );
                            // We need to find a new main node ID if we are trying
                            // to remove the current main node.
                            if ( $node->attribute( 'main_node_id' ) == $nodeID )
                            {
                                if ( count( $allAssignedNodes ) > 1 )
                                {
                                    foreach( $allAssignedNodes as $assignedNode )
                                    {
                                        $assignedNodeID = $assignedNode->attribute( 'node_id' );
                                        if ( $assignedNodeID == $nodeID )
                                            continue;
                                        $newMainNodeID = $assignedNodeID;
                                        break;
                                    }
                                }
                            }

                            // Find the number of items in the subtree we are allowed to remove
                            // if this differs from the total count it means we have items we cannot remove.
                            // We do this by fetching the limitation list for content/remove
                            // and passing it to the subtree count function. A confirmed removal
                            // applies the same check, so it never removes more than was offered.
                            $currentUser = eZUser::currentUser();
                            $accessResult = $currentUser->hasAccessTo( 'content', 'remove' );
                            if ( $accessResult['accessWord'] == 'limited' )
                            {
                                $limitationList = $accessResult['policies'];
                                $removeableChildCount = $node->subTreeCount( array( 'Limitation' => $limitationList, 'IgnoreVisibility' => true ) );
                                $canRemoveSubtree = ( $removeableChildCount == $childCount );
                                $canRemove = $canRemoveSubtree;
                                if ( !$canRemove and !$infoOnly )
                                {
                                    eZDebug::writeWarning( "Node $nodeID is not removed: the current user may not remove every item below it", __METHOD__ );
                                }
                            }

                            if ( $infoOnly )
                            {
                                //check if there is sub object in pending status
                                $limitCount = 100;
                                $offset = 0;
                                while( 1 )
                                {
                                    $children = $node->subTree( array( 'Limitation' => array(),
                                                                        'SortBy' => array( 'path' , false ),
                                                                        'Offset' => $offset,
                                                                        'Limit' => $limitCount,
                                                                        'IgnoreVisibility' => true,
                                                                        'AsObject' => false ) );
                                    // fetch pending node assignment(pending object)
                                    $idList = array();
                                    //add node itself into idList
                                    if( $offset === 0 )
                                    {
                                        $idList[] = $nodeID;
                                    }
                                    foreach( $children as $child )
                                    {
                                        $idList[] = $child['node_id'];
                                    }

                                    if( count( $idList ) === 0 )
                                    {
                                        break;
                                    }
                                    $pendingChildCount = eZNodeAssignment::fetchChildCountByVersionStatus( $idList,
                                                                                                   eZContentObjectVersion::STATUS_PENDING );
                                    if( $pendingChildCount !== 0 )
                                    {
                                        // there is pending object
                                        $hasPendingObject = true;
                                        break;
                                    }
                                    $offset += $limitCount;
                                }
                            }

                            // We will only remove the subtree if are allowed
                            // and are told to do so.
                            if ( $canRemove and !$infoOnly )
                            {
                                $moveToTrashTemp = $moveToTrash;
                                if ( !$moveToTrashAllowed )
                                    $moveToTrashTemp = false;

                                // Audit (doc/eng-us/bc/6.0/audit.md, F2): the subtree's root is the parent event, every node removed
                                // below it a child event of the same kind
                                $auditParent = null;
                                if ( class_exists( 'expAuditHook' ) )
                                {
                                    $rootLast = $node->attribute( 'main_node_id' ) == $nodeID && $objectNodeCount <= 1;
                                    $auditName = !$rootLast ? 'content.node.remove' : ( $moveToTrashTemp ? 'content.node.remove.trash' : 'content.object.remove' );
                                    if ( expAuditHook::on( $auditName ) )
                                    {
                                        $auditParent = expAuditHook::begin( $auditName, self::auditRemovalData( $node, $object, $auditName, $allAssignedNodes ) );
                                        if ( $auditParent !== null )
                                            expAuditHook::subtreeRoot( $nodeID );
                                    }
                                }

                                $removeSubtree = function () use ( $node, $moveToTrashTemp )
                                {
                                    // Remove children, fetching them by 100 to avoid memory overflow.
                                    // removeNodeFromTree -> removeThis handles cache clearing
                                    while ( 1 )
                                    {
                                        // We should remove the latest subitems first,
                                        // so we should fetch subitems sorted by 'path_string' DESC
                                        $children = $node->subTree( array( 'Limitation' => array(),
                                                                           'SortBy' => array( 'path' , false ),
                                                                           'Limit' => 100,
                                                                           'IgnoreVisibility' => true ) );
                                        if ( !$children )
                                            break;

                                        foreach ( $children as $child )
                                        {
                                            $child->removeNodeFromTree( $moveToTrashTemp );
                                            eZContentObject::clearCache();
                                        }
                                    }

                                    $node->removeNodeFromTree( $moveToTrashTemp );
                                };
                                if ( $auditParent !== null )
                                {
                                    try
                                    {
                                        expAuditHook::withParent( $auditParent, $removeSubtree );
                                    }
                                    catch ( Throwable $e )
                                    {
                                        expAuditHook::subtreeRoot( $nodeID, false );
                                        expAuditHook::end( $auditParent, array( 'result' => 'failed', 'reason' => 'error',
                                                                                'error' => array( 'message' => get_class( $e ) ) ) );
                                        throw $e;
                                    }
                                    expAuditHook::subtreeRoot( $nodeID, false );
                                    expAuditHook::end( $auditParent, array( 'after' => array( 'subtree_nodes' => (int)$childCount ) ) );
                                }
                                else
                                    $removeSubtree();
                            }
                        }
                        if ( !$canRemove )
                            $canRemoveAll = false;

                        // Do not create info list if we are removing subtrees
                        if ( !$infoOnly )
                            continue;

                        $soleNodeCount = $node->subtreeSoleNodeCount();
                        $totalLoneNodeCount += $soleNodeCount;
                        if ( $objectNodeCount <= 1 )
                            ++$totalLoneNodeCount;
                        else
                        {
                            // Remembered per object: it goes to the trash when every location is selected.
                            $selectedLocations[(int)$object->attribute( 'id' )]['count'] = $objectNodeCount;
                            $selectedLocations[(int)$object->attribute( 'id' )]['nodes'][(int)$nodeID] = true;
                        }

                        $item = array( "nodeName" => $nodeName, // Backwards compatibility
                                       "childCount" => $childCount, // Backwards compatibility
                                       "additionalWarning" => '', // Backwards compatibility, this will always be empty
                                       'node' => $node,
                                       'object' => $object,
                                       'class' => $class,
                                       'node_name' => $nodeName,
                                       'child_count' => $childCount,
                                       'object_node_count' => $objectNodeCount,
                                       'sole_node_count' => $soleNodeCount,
                                       'can_remove' => $canRemove,
                                       'can_remove_subtree' => $canRemoveSubtree,
                                       'real_child_count' => $visibleChildCount,
                                       'new_main_node_id' => $newMainNodeID );
                        $deleteResult[] = $item;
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

            if ( !$infoOnly )
                return true;

            foreach ( $selectedLocations as $selected )
            {
                if ( count( $selected['nodes'] ) >= $selected['count'] )
                    ++$totalLoneNodeCount;
            }

            if ( $moveToTrashAllowed and $totalLoneNodeCount == 0 )
                $moveToTrashAllowed = false;

            return array( 'move_to_trash' => $moveToTrashAllowed,
                          'total_child_count' => $totalChildCount,
                          'can_remove_all' => $canRemoveAll,
                          'delete_list' => $deleteResult,
                          'has_pending_object' => $hasPendingObject,
                          'reverse_related_count' => eZContentObjectTreeNode::reverseRelatedCount( $deleteIDArray ) );

        }
        finally
        {
            eZContentLanguage::setCronjobMode( $previousCronjobMode );
        }
    }

    /*!
     \private
     \static
     Return reverse related count for specified node

     \param $nodeIDArray, array of node id's

     \return reverse related count.
    */
    static function reverseRelatedCount( $nodeIDArray )
    {
        // Select count of all elements having reverse relations. And ignore those items that don't relate to objects other than being removed.
        if ( $nodeIDArray === array() )
        {
            return 0;
        }

        $db = eZDB::instance();
        $pathStringArray = array();
        $path2StringArray = array();
        foreach( $nodeIDArray as $nodeID )
        {
            $contentObjectTreeNode = eZContentObjectTreeNode::fetch( $nodeID, false, false );
            // A location removed in the meantime has nothing to count
            if ( !$contentObjectTreeNode || empty( $contentObjectTreeNode['path_string'] ) )
            {
                continue;
            }
            $tempPathString = $db->escapeString( $contentObjectTreeNode['path_string'] );

            // Create WHERE section
            $pathStringArray[] = "tree.path_string like '$tempPathString%'";
            $path2StringArray[] = "tree2.path_string like '$tempPathString%'";
        }
        if ( $pathStringArray === array() )
        {
            return 0;
        }
        $path_strings = '( ' . implode( ' OR ', $pathStringArray ) . ' ) ';
        $path_strings_where = '( ' . implode( ' OR ', $path2StringArray ) . ' ) ';

        // Total count of sub items
        $countOfItems = $db->arrayQuery( "SELECT COUNT( DISTINCT( tree.node_id ) ) as count
                                                  FROM  ezcontentobject_tree tree,  ezcontentobject obj,
                                                        ezcontentobject_link link LEFT JOIN ezcontentobject_tree tree2
                                                        ON link.from_contentobject_id = tree2.contentobject_id
                                                  WHERE $path_strings
                                                        and link.to_contentobject_id = tree.contentobject_id
                                                        and obj.id = link.from_contentobject_id
                                                        and obj.current_version = link.from_contentobject_version
                                                        and not $path_strings_where" );

        if ( $countOfItems )
        {
            return (int)$countOfItems[0]['count'];
        }

        return 0;
    }

    /*!
     Will check if you are  removing the main node in which case it relocates
     the main node before removing it. It will also remove the object if there
     no more node assignments for it.
     \param $moveToTrash If \c true it will move the object to trash, if \c false
                         the object will be purged from the system.

     \note This uses remove() to do the actual node removal but has some extra logic
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function removeNodeFromTree( $moveToTrash = true )
    {
        $nodeID = $this->attribute( 'node_id' );
        $this->refreshMainNodeID();
        $object = $this->object();
        $assignedNodes = $object->attribute( 'assigned_nodes' );

        // The name and the location count below come from a read before the removal locks the object's rows; a
        // removal committed meanwhile by another transaction is not seen here, only by the removal itself.
        // Audit (doc/eng-us/bc/6.0/audit.md): a location only (content.node.remove), the object to the trash
        // (content.node.remove.trash) or removed for good (content.object.remove); described before it goes. The
        // root of a subtree removal is recorded by removeSubtrees() as the parent of these.
        $auditName = null;
        $auditData = null;
        if ( class_exists( 'expAuditHook' ) && !expAuditHook::isSubtreeRoot( $nodeID ) )
        {
            $last = count( $assignedNodes ) <= 1;
            $auditName = !$last ? 'content.node.remove' : ( $moveToTrash ? 'content.node.remove.trash' : 'content.object.remove' );
            if ( expAuditHook::on( $auditName ) )
                $auditData = self::auditRemovalData( $this, $object, $auditName, $assignedNodes );
            else
                $auditName = null;
        }
        $auditMute = array( 'content.object.purge', 'content.node.section', 'content.node.remove.trash' );
        if ( class_exists( 'expAuditHook' ) )
        {
            $self = $this;
            expAuditHook::muted( $auditMute, function () use ( $self, $moveToTrash ) {
                $self->removeNodeFromTreeUnaudited( $moveToTrash );
            } );
            if ( $auditName !== null )
                expAuditHook::emit( $auditName, $auditData );
            return;
        }
        $this->removeNodeFromTreeUnaudited( $moveToTrash );
    }

    /**
     * The audit record of a removal (removeNodeFromTree(), removeSubtrees()): the node and object as they were.
     *
     * @param eZContentObjectTreeNode $node
     * @param eZContentObject $object
     * @param string $name content.node.remove, content.node.remove.trash or content.object.remove
     * @param array $assignedNodes
     * @return array
     */
    static function auditRemovalData( $node, $object, $name, $assignedNodes )
    {
        $nodeDesc = expAuditHook::node( $node );
        $before = array( 'parent' => (int)$node->attribute( 'parent_node_id' ), 'path' => (string)$node->attribute( 'path_string' ),
                         'object_id' => (int)$object->attribute( 'id' ), 'name' => (string)$object->attribute( 'name' ),
                         'class' => (string)$object->attribute( 'class_identifier' ) );
        if ( $name === 'content.object.remove' )
        {
            $locations = array();
            foreach ( (array)$assignedNodes as $n )
                $locations[] = (int)$n->attribute( 'node_id' );
            $before['owner'] = (int)$object->attribute( 'owner_id' );
            $before['locations'] = $locations;
            return array( 'object' => expAuditHook::object( $object ) + array( 'node' => (int)$node->attribute( 'node_id' ) ),
                          'before' => $before );
        }
        return array( 'object' => $nodeDesc,
                      'target' => $name === 'content.node.remove.trash' ? array( 'type' => 'trash' ) : null,
                      'before' => $before );
    }

    /**
     * removeNodeFromTree() without its audit record.
     *
     * @param bool $moveToTrash
     */
    function removeNodeFromTreeUnaudited( $moveToTrash = true )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        self::$FetchBatchEpoch++;
        $nodeID = (int)$this->attribute( 'node_id' );
        $object = $this->object();
        $db = eZDB::instance();
        // The locations are read under lock inside the transaction: a plain read could return a snapshot that
        // misses a location another transaction removed or made the main location meanwhile.
        $db->begin();
        try
        {
            $rows = self::lockObjectLocations( array( (int)$object->attribute( 'id' ) ) );
            $found = false;
            $newMainRow = false;
            foreach ( $rows as $row )
            {
                if ( (int)$row['node_id'] === $nodeID )
                {
                    $found = true;
                    $this->setAttribute( 'main_node_id', (int)$row['main_node_id'] );
                    // the path as locked: the node may have been moved since it was fetched, and removeThis()
                    // looks for rows below it by this path
                    $this->setAttribute( 'path_string', $row['path_string'] );
                }
                elseif ( $newMainRow === false )
                {
                    $newMainRow = $row;
                }
            }
            if ( !$found )
            {
                eZDebug::writeWarning( "Node $nodeID is already removed, nothing to do", __METHOD__ );
                $db->commit();
                return;
            }

            // the last location takes the object with it, whatever its (possibly dangling) main-node flag says
            if ( $newMainRow === false )
            {
                // This is the last assignment so we remove the object too
                $this->removeThis();

                if ( $moveToTrash )
                {
                    // saving information about this node in ..trash_node table
                    $trashNode = eZContentObjectTrashNode::createFromNode( $this );
                    $trashNode->storeToTrash();
                    $object->removeThis();
                }
                else
                {
                    $object->purge();
                }
            }
            elseif ( $nodeID == (int)$this->attribute( 'main_node_id' ) )
            {
                // We need to change the main node ID before we remove the current node
                eZContentObjectTreeNode::updateMainNodeID( (int)$newMainRow['node_id'],
                                                           $object->attribute( 'id' ),
                                                           $object->attribute( 'current_version' ),
                                                           (int)$newMainRow['parent_node_id'] );
                $this->removeThis();
                eZSearch::addObject( $object );
            }
            else
            {
                $this->removeThis();
                eZSearch::addObject( $object );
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

    /**
     * Reads the node's main_node_id again from the database.
     *
     * A node fetched in a batch (removeSubtrees() fetches a subtree's children 100 at a time) keeps the main-node
     * flag it had then. Once another location of the same object was removed before it, and the main location
     * moved to this one, the flag in the batch is stale: the node looks like a secondary location, and removing it
     * as one left the object published with no location at all.
     *
     * @return int|null the current main_node_id, null when the node is gone
     */
    function refreshMainNodeID()
    {
        $nodeID = (int)$this->attribute( 'node_id' );
        if ( !$nodeID )
            return null;
        $rows = eZDB::instance()->arrayQuery( "SELECT main_node_id FROM ezcontentobject_tree WHERE node_id=$nodeID" );
        if ( !$rows )
            return null;
        $this->setAttribute( 'main_node_id', (int)$rows[0]['main_node_id'] );
        return (int)$rows[0]['main_node_id'];
    }

    /**
     * Reads every location of the given objects and locks the rows until the transaction ends.
     *
     * A plain read inside a transaction sees the snapshot taken at its first read (REPEATABLE READ), so a location
     * another transaction removed or made the main location in the meantime would go unnoticed. The locking read
     * is a current read: it waits for such a transaction and returns what it committed. The objects are locked in
     * ascending id order in one statement, so two callers with overlapping objects wait instead of deadlocking.
     * Call it inside a transaction; outside one the lock is released at once.
     *
     * @param int[] $objectIDs
     * @throws RuntimeException when the query fails; a failed read must not look like "no locations"
     * @return array rows with the keys node_id, parent_node_id, contentobject_id, main_node_id, path_string,
     *               ordered by contentobject_id, path_string
     */
    public static function lockObjectLocations( array $objectIDs )
    {
        if ( !$objectIDs )
            return array();

        $db = eZDB::instance();
        $in = $db->generateSQLINStatement( $objectIDs, 'contentobject_id', false, true, 'int' );
        $sql = "SELECT node_id, parent_node_id, contentobject_id, main_node_id, path_string " .
               "FROM ezcontentobject_tree WHERE $in";
        $rows = $db->arrayQuery( $db->sqlForUpdateOrdered( $sql, 'contentobject_id, path_string' ) );
        if ( $rows === false )
            throw new RuntimeException( 'Could not read the locations of the objects ' . implode( ', ', array_map( 'intval', $objectIDs ) ) );
        // Informix and Adaptive Server refuse an ORDER BY in a locking read: the rows are sorted here
        if ( !$db->sqlForUpdateTakesOrderBy() )
            $rows = self::sortLocationRows( $rows );
        return $rows;
    }

    /**
     * Location rows in the order of lockObjectLocations(): by object id, then by path string.
     *
     * @param array $rows rows with contentobject_id and path_string
     * @return array
     */
    public static function sortLocationRows( array $rows )
    {
        usort( $rows, function ( $a, $b )
        {
            $byObject = (int)$a['contentobject_id'] <=> (int)$b['contentobject_id'];
            return $byObject !== 0 ? $byObject : strcmp( (string)$a['path_string'], (string)$b['path_string'] );
        } );
        return $rows;
    }

    /**
     * Returns the ids of the nodes below a node and locks their rows until the transaction ends.
     *
     * The locking read is a current read, not the transaction snapshot, and its next-key locks on the path_string
     * index keep a node from being inserted below the node until the commit. The node itself is not listed.
     * Call it inside a transaction; outside one the lock is released at once.
     *
     * @param eZContentObjectTreeNode $node
     * @throws RuntimeException when the query fails; a failed read must not look like "no rows below"
     * @return int[]
     */
    public static function lockRowsBelow( eZContentObjectTreeNode $node )
    {
        $db = eZDB::instance();
        $nodeID = (int)$node->attribute( 'node_id' );
        $path = $db->escapeString( (string)$node->attribute( 'path_string' ) );
        $sql = "SELECT node_id FROM ezcontentobject_tree WHERE path_string LIKE '$path%' AND node_id <> $nodeID";
        $rows = $db->arrayQuery( $db->sqlForUpdate( $sql ) );
        if ( $rows === false )
            throw new RuntimeException( "Could not read the nodes below node $nodeID" );
        return array_map( 'intval', array_column( $rows, 'node_id' ) );
    }

    /**
     * Returns the number of nodes in the current subtree that have no other placements.
     *
     * @param array $params
     * @return int
     */
    function subtreeSoleNodeCount( $params = array() )
    {
        $nodeID = (int)$this->attribute( 'node_id' );
        $nodePath = (string)$this->attribute( 'path_string' );
        $nodeDepth = (int)$this->attribute( 'depth' );

        $depth = false;
        if ( isset( $params['Depth'] ) && is_numeric( $params['Depth'] ) )
        {
            $depth = $params['Depth'];
        }

        $db = eZDB::instance();
        $pathString = " ezcot.path_string like '" . $db->escapeString( $nodePath ) . "%' and ";

        $notEqParentString = "ezcot.node_id != $nodeID";
        $depthCond = '';
        if ( $depth )
        {
            $nodeDepth += (int)$depth;
            if ( isset( $params[ 'DepthOperator' ] ) && $params[ 'DepthOperator' ] == 'eq' )
            {
                $depthCond = ' ezcot.depth = ' . $nodeDepth . '';
                $notEqParentString = '';
            }
            else
                $depthCond = ' ezcot.depth <= ' . $nodeDepth . ' and ';
        }

        // A derived table instead of a temporary table: no table to create and drop, and the
        // statement also runs where temporary tables are not available.
        $query = "SELECT count( * ) AS count
                  FROM ( SELECT ezcot_all.main_node_id
                         FROM ezcontentobject_tree ezcot,
                              ezcontentobject_tree ezcot_all
                         WHERE $pathString
                               $depthCond
                               $notEqParentString
                               and ezcot.contentobject_id = ezcot_all.contentobject_id
                         GROUP BY ezcot_all.main_node_id
                         HAVING count( ezcot.main_node_id ) <= 1 ) sole_nodes";

        $rows = $db->arrayQuery( $query, array(), eZDBInterface::SERVER_SLAVE );
        return isset( $rows[0]['count'] ) ? (int)$rows[0]['count'] : 0;
    }

    /*!
      Moves the node to the given node.
      \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function move( $newParentNodeID, $nodeID = 0 )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        self::$FetchBatchEpoch++;
        if ( $nodeID == 0 )
        {
            $node = $this;
            $nodeID = $node->attribute( 'node_id' );
        }
        else
        {
            $node = eZContentObjectTreeNode::fetch( $nodeID );
        }

        $oldPath = $node->attribute( 'path_string' );
        $oldParentNodeID = $node->attribute( 'parent_node_id' );
        $newParentNodeID =(int) $newParentNodeID;
        if ( $oldParentNodeID != $newParentNodeID )
        {
            $node->updateAndStoreModified();
            // Who moves which content (doc/eng-us/bc/6.0/audit.md, content.node.move)
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::emit( 'content.node.move', function () use ( $node, $oldParentNodeID, $newParentNodeID, $oldPath, $nodeID ) {
                    $newParent = eZContentObjectTreeNode::fetch( $newParentNodeID );
                    return array( 'object' => expAuditHook::node( $node ),
                                  'target' => expAuditHook::node( $newParent ) ?: array( 'type' => 'node', 'id' => $newParentNodeID ),
                                  'before' => array( 'parent' => (int)$oldParentNodeID, 'path' => (string)$oldPath ),
                                  'after' => array( 'parent' => (int)$newParentNodeID,
                                                    'path' => $newParent ? $newParent->attribute( 'path_string' ) . $nodeID . '/' : null ) );
                } );
            // A user account moved to another group (doc/eng-us/bc/6.0/member-management.md, access.user.move)
            if ( class_exists( 'expAuditHook' ) && expAuditHook::on( 'access.user.move' )
                 && ( $movedUser = eZUser::fetch( (int)$node->attribute( 'contentobject_id' ) ) ) instanceof eZUser )
                expAuditHook::emit( 'access.user.move', function () use ( $movedUser, $oldParentNodeID, $newParentNodeID ) {
                    $oldParent = eZContentObjectTreeNode::fetch( $oldParentNodeID );
                    $newParent = eZContentObjectTreeNode::fetch( $newParentNodeID );
                    return array( 'object' => expAuditHook::user( $movedUser ),
                                  'target' => expAuditHook::node( $newParent ) ?: array( 'type' => 'node', 'id' => (int)$newParentNodeID ),
                                  'before' => array( 'group' => (int)$oldParentNodeID, 'group_name' => $oldParent ? (string)$oldParent->attribute( 'name' ) : null ),
                                  'after' => array( 'group' => (int)$newParentNodeID, 'group_name' => $newParent ? (string)$newParent->attribute( 'name' ) : null ) );
                } );

            // content/move ( node id, object id, old parent, new parent ) for listeners (site.ini [Event] Listeners[]),
            // and the live mirror of the data tables in every process; both act at the end of the request
            ezpEvent::getInstance()->notify( 'content/move', array( (int)$nodeID, (int)$node->attribute( 'contentobject_id' ), (int)$oldParentNodeID, (int)$newParentNodeID ) );
            if ( class_exists( 'expDataSyncListener' ) )
                expDataSyncListener::moved( (int)$nodeID, (int)$node->attribute( 'contentobject_id' ) );
            if ( class_exists( 'expGraphQLEventListener' ) )
                expGraphQLEventListener::moved( (int)$nodeID, (int)$node->attribute( 'contentobject_id' ), (int)$oldParentNodeID, (int)$newParentNodeID );

            $newParentNode = eZContentObjectTreeNode::fetch( $newParentNodeID );
            $newParentPath = $newParentNode->attribute( 'path_string' );
            $newParentDepth = $newParentNode->attribute( 'depth' );
            $newPath = $newParentPath . $nodeID;
            $oldDepth = $node->attribute( 'depth' );

            $oldPathLength = strlen( $oldPath );
            $moveQuery = "UPDATE
                                 ezcontentobject_tree
                          SET
                                 parent_node_id = $newParentNodeID
                          WHERE
                                 node_id = $nodeID";
            $db = eZDB::instance();
            $subStringString = $db->subString( 'path_string', $oldPathLength );
            $newPathString   = $db->concatString( array( "'$newPath'", $subStringString ) );
            $moveQuery1 = "UPDATE
                                 ezcontentobject_tree
                           SET
                                 path_identification_string = " .
                                 $db->concatString(
                                     array(
                                         "'" . $db->escapeString( $newParentNode->PathIdentificationString ) . "'",
                                         $db->subString(
                                             "path_identification_string",
                                             mb_strlen( $node->PathIdentificationString ) + 1
                                         )
                                     )
                                 ) . ",
                                 path_string = $newPathString,
                                 depth = depth + $newParentDepth - $oldDepth + 1
                           WHERE
                                 path_string LIKE '$oldPath%'";
            $db->begin();
            $db->query( $moveQuery );
            $db->query( $moveQuery1 );

            /// role system clean up
            // Clean up policies and limitations

            $expireRoleCache = false;

            $limitationsToFix = eZPolicyLimitation::findByType( 'SubTree', $node->attribute( 'path_string' ), false );
            if ( count( $limitationsToFix ) > 0 )
            {
                $limitationIDString = $db->generateSQLINStatement( $limitationsToFix, 'limitation_id' );
                $subStringString =  $db->subString( 'value', $oldPathLength );
                $newValue = $db->concatString( array( "'$newPath'", $subStringString ) );

                $query = "UPDATE
                                ezpolicy_limitation_value
                          SET
                                value = $newValue
                          WHERE
                                value LIKE '$oldPath%' AND $limitationIDString";

                $db->query( $query );

                $expireRoleCache = true;
            }

            // clean up limitations on role assignment level
            $countRows = $db->arrayQuery( "SELECT COUNT(*) AS row_count FROM ezuser_role WHERE limit_identifier='Subtree' AND limit_value LIKE '$oldPath%'" );
            $assignmentsToFixCount = $countRows[0]['row_count'];

            if ( $assignmentsToFixCount > 0 )
            {
                $subStringString =  $db->subString( 'limit_value', $oldPathLength );
                $newValue = $db->concatString( array( "'$newPath'", $subStringString ) );

                $db->query( "UPDATE
                                ezuser_role
                             SET
                                limit_value = $newValue
                             WHERE
                                limit_identifier='Subtree' AND limit_value LIKE '$oldPath%'"
                          );

               $expireRoleCache = true;
           }

            if ( $expireRoleCache )
            {
                eZRole::expireCache();
            }

            // Update "is_invisible" node attribute.
            $newNode = eZContentObjectTreeNode::fetch( $nodeID );
            eZContentObjectTreeNode::updateNodeVisibility( $newNode, $newParentNode );
            $db->commit();
        }
    }

    /**
     * Check access for the node
     *
     * @param string $functionName Function name ( edit, read, remove, etc. )
     * @param int|bool $originalClassID Used to check access for object creation
     * @param int|bool $parentClassID Used to check access for object creation
     * @param bool $returnAccessList If true, a denied check returns the access list (what was required and the
     *        policies that did not match, where there are any) instead of 0, as eZContentObject::checkAccess() does; the early denials for a missing user or a remove/move check still return 0
     * @param string|bool $language
     * @param int|bool $userID The user to check the access for; false for the current user
     * @return array|int 1 if has access, 0 if not, the access list if not and $returnAccessList is true
     */
    function checkAccess( $functionName, $originalClassID = false, $parentClassID = false, $returnAccessList = false, $language = false, $userID = false )
    {
        $result = $this->checkAccessWithoutMemberGuard( $functionName, $originalClassID, $parentClassID, $returnAccessList, $language, $userID );
        // An account with a location below a protected user group (membermanagement.ini) keeps an allowed function only
        // when each such location allows it on its own (doc/eng-us/bc/6.0/member-management.md)
        if ( !is_array( $result ) && $result == 1 && class_exists( 'expMemberManagement' ) && expMemberManagement::guards( $functionName )
             && !expMemberManagement::guardAllows( $this->object(), $functionName, $userID ) )
            return 0;
        return $result;
    }

    /**
     * checkAccess() without the member management guard; same parameters and result.
     */
    protected function checkAccessWithoutMemberGuard( $functionName, $originalClassID = false, $parentClassID = false, $returnAccessList = false, $language = false, $userID = false )
    {
        $classID = $originalClassID;
        $user = eZUser::accessUser( $userID );
        if ( !$user instanceof eZUser )
        {
            return 0;
        }
        $userID = $user->attribute( 'contentobject_id' );

        // Fetch the ID of the language if we get a string with a language code
        // e.g. 'eng-GB'
        $originalLanguage = $language;
        if ( is_string( $language ) && strlen( $language ) > 0 )
        {
            $language = eZContentLanguage::idByLocale( $language );
            // An unknown language matches no Language limitation, instead of all of them.
            if ( $language === false )
            {
                $language = 0;
            }
        }
        else
        {
            $language = false;
        }

        // This will be filled in with the available languages of the object
        // if a Language check is performed.
        $languageList = false;

        // This will be filled if parent object is needed.
        $parentObject = false;

        $origFunctionName = $functionName;
        // The 'move' function simply reuses 'edit' for generic access
        // but adds another top-level check below
        // The original function is still available in $origFunctionName
        if ( $functionName == 'move' )
            $functionName = 'edit';

        // Manage locations depends if it's removal or not.
        if ( $functionName == 'can_add_location' ||
             $functionName == 'can_remove_location' )
        {
            $functionName = 'manage_locations';
        }

        $accessResult = $user->hasAccessTo( 'content' , $functionName );
        $accessWord = $accessResult['accessWord'];
        if ( $origFunctionName == 'can_remove_location' )
        {
            if ( $this->ParentNodeID <= 1 )
            {
                return 0;
            }
            $currentNode = eZContentObjectTreeNode::fetch( $this->ParentNodeID );
            if ( !$currentNode instanceof eZContentObjectTreeNode )
            {
                return 0;
            }
            $contentObject = $currentNode->attribute( 'object' );
        }
        else
        {
            $currentNode = $this;
            $contentObject = $this->attribute( 'object' );
        }

        /*
        // Uncomment this part if 'create' permissions should become implied 'edit'.
        // Merges in 'create' policies with 'edit'
        if ( $functionName == 'edit' &&
             !in_array( $accessWord, array( 'yes', 'no' ) ) )
        {
            // Add in create policies.
            $accessExtraResult = $user->hasAccessTo( 'content', 'create' );
            if ( $accessExtraResult['accessWord'] != 'no' )
            {
                $accessWord = $accessExtraResult['accessWord'];
                if ( isset( $accessExtraResult['policies'] ) )
                {
                    $accessResult['policies'] = array_merge( $accessResult['policies'],
                                                             $accessExtraResult['policies'] );
                }
                if ( isset( $accessExtraResult['accessList'] ) )
                {
                    $accessResult['accessList'] = array_merge( $accessResult['accessList'],
                                                               $accessExtraResult['accessList'] );
                }
            }
        }
        */

        if ( $origFunctionName == 'remove' or
             $origFunctionName == 'move' or
             $origFunctionName == 'can_remove_location' )
        {
            // We do not allow these actions on top-level nodes
            // - remove
            // - move
            if ( $this->ParentNodeID <= 1 )
            {
                return 0;
            }
        }

        if ( $classID === false )
        {
            $classID = $contentObject->attribute( 'contentclass_id' );
        }
        if ( $accessWord == 'yes' )
        {
            return 1;
        }
        else if ( $accessWord == 'no' )
        {
            if ( $functionName == 'edit' )
            {
                // Check if we have 'create' access under the main parent of an object that was never published,
                // whatever version it is at (the same rule as eZContentObject::checkAccess())
                $object = $currentNode->object();
                if ( $object instanceof eZContentObject )
                {
                    // When it is denied and the access list was asked for, the list is returned like for any
                    // other function: the access denied page reads it as an array.
                    $draftCreateAccess = (int)$object->draftCreateAccess( $originalLanguage, $userID );
                    if ( $draftCreateAccess || $returnAccessList === false )
                    {
                        return $draftCreateAccess;
                    }
                }
            }

            return $returnAccessList === false ? 0 : $accessResult['accessList'];
        }
        else
        {
            $policies = $accessResult['policies'];
            $access = 'denied';

            foreach ( $policies as $pkey => $limitationArray )
            {
                if ( $access == 'allowed' )
                {
                    break;
                }

                $limitationList = array();
                if ( isset( $limitationArray['Subtree' ] ) )
                {
                    $checkedSubtree = false;
                }
                else
                {
                    $checkedSubtree = true;
                    $accessSubtree = false;
                }
                if ( isset( $limitationArray['Node'] ) )
                {
                    $checkedNode = false;
                }
                else
                {
                    $checkedNode = true;
                    $accessNode = false;
                }
                foreach ( $limitationArray as $key => $valueList  )
                {
                    $access = 'denied';
                    switch( $key )
                    {
                        case 'Class':
                        {
                            if ( $functionName == 'create' and
                                 !$originalClassID )
                            {
                                $access = 'allowed';
                            }
                            else if ( $functionName == 'create' and
                                      in_array( $classID, $valueList ) )
                            {
                                $access = 'allowed';
                            }
                            else if ( $functionName != 'create' and
                                      in_array( $contentObject->attribute( 'contentclass_id' ), $valueList ) )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        case 'ParentClass':
                        {
                            if (  in_array( $contentObject->attribute( 'contentclass_id' ), $valueList ) )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        case 'Section':
                        case 'User_Section':
                        {
                            if ( in_array( $contentObject->attribute( 'section_id' ), $valueList ) )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        case 'Language':
                        {
                            $languageMask = 0;
                            // If we don't have a language list yet we need to fetch it
                            // and optionally filter out based on $language.
                            if ( $functionName == 'create' )
                            {
                                // If the function is 'create' we do not use the language_mask for matching.
                                if ( $language !== false )
                                {
                                    $languageMask = $language;
                                }
                                else
                                {
                                    // If the create is used and no language specified then
                                    // we need to match against all possible languages (which
                                    // is all bits set, ie. -1).
                                    $languageMask = -1;
                                }
                            }
                            else
                            {
                                if ( $language !== false )
                                {
                                    if ( $languageList === false )
                                    {
                                        $languageMask = $contentObject->attribute( 'language_mask' );
                                        // We are restricting language check to just one language
                                        $languageMask &= $language;
                                        // If the resulting mask is 0 it means that the user is trying to
                                        // edit a language which does not exist, ie. translating.
                                        // The mask will then become the language trying to edit.
                                        if ( $languageMask == 0 )
                                        {
                                            $languageMask = $language;
                                        }
                                    }
                                }
                                else
                                {
                                    $languageMask = -1;
                                }
                            }
                            // Fetch limit mask for limitation list
                            $limitMask = eZContentLanguage::maskByLocale( $valueList );
                            $extraAccess = eZContentLanguage::extraIDs() ? expExtraLanguage::isAllowedBy( $language, $valueList ) : null;
                            if ( $extraAccess !== null ? $extraAccess : ( $languageMask & $limitMask ) != 0 )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        case 'Owner':
                        case 'ParentOwner':
                        {
                            // if limitation value == 2, anonymous limited to current session (only the current
                            // user has a session to look at)
                            if ( in_array( 2, $valueList ) &&
                                 $user->isAnonymous() )
                            {
                                $createdObjectIDList = $userID == eZUser::currentUserID() ? eZPreferences::value( 'ObjectCreationIDList' ) : false;
                                if ( $createdObjectIDList &&
                                     in_array( $contentObject->attribute( 'id' ), unserialize( $createdObjectIDList ) ) )
                                {
                                    $access = 'allowed';
                                }
                            }
                            else if ( $contentObject->attribute( 'owner_id' ) == $userID || $contentObject->attribute( 'id' ) == $userID )
                            {
                                $access = 'allowed';
                            }
                            if ( $access != 'allowed' )
                            {
                                $access = 'denied';
                                $limitationList = array ( 'Limitation' => $key,
                                                          'Required' => $valueList );
                            }
                        } break;

                        case 'Group':
                        case 'ParentGroup':
                        {
                            $access = $contentObject->checkGroupLimitationAccess( $valueList, $userID );

                            if ( $access != 'allowed' )
                            {
                                $access = 'denied';
                                $limitationList = array ( 'Limitation' => $key,
                                                          'Required' => $valueList );
                            }
                        } break;

                        case 'State':
                        {
                            if ( count( array_intersect( $valueList, $contentObject->attribute( 'state_id_array' ) ) ) == 0 )
                            {
                                $access = 'denied';
                                $limitationList = array ( 'Limitation' => $key,
                                                          'Required' => $valueList );
                            }
                            else
                            {
                                $access = 'allowed';
                            }
                        } break;

                        case 'ParentDepth':
                        {
                            if ( in_array( $currentNode->attribute( 'depth' ), $valueList ) )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        case 'Node':
                        {
                            $accessNode = false;
                            $mainNodeID = $currentNode->attribute( 'main_node_id' );
                            foreach ( $valueList as $nodeID )
                            {
                                $node = eZContentObjectTreeNode::fetch( $nodeID, false, false );
                                $limitationNodeID = $node['main_node_id'];
                                if ( $mainNodeID == $limitationNodeID )
                                {
                                    $access = 'allowed';
                                    $accessNode = true;
                                    break;
                                }
                            }
                            if ( $access != 'allowed' && $checkedSubtree && !$accessSubtree )
                            {
                                $access = 'denied';
                                // ??? TODO: if there is a limitation on Subtree, return two limitations?
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                            else
                            {
                                $access = 'allowed';
                            }
                            $checkedNode = true;
                        } break;

                        case 'Subtree':
                        {
                            $accessSubtree = false;
                            $path = $currentNode->attribute( 'path_string' );
                            $subtreeArray = $valueList;
                            foreach ( $subtreeArray as $subtreeString )
                            {
                                if ( strstr( $path, $subtreeString ) )
                                {
                                    $access = 'allowed';
                                    $accessSubtree = true;
                                    break;
                                }
                            }
                            if ( $access != 'allowed' && $checkedNode && !$accessNode )
                            {
                                $access = 'denied';
                                // ??? TODO: if there is a limitation on Node, return two limitations?
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                            else
                            {
                                $access = 'allowed';
                            }
                            $checkedSubtree = true;
                        } break;

                        case 'User_Subtree':
                        {
                            $path = $currentNode->attribute( 'path_string' );
                            $subtreeArray = $valueList;
                            foreach ( $subtreeArray as $subtreeString )
                            {
                                if ( strstr( $path, $subtreeString ) )
                                {
                                    $access = 'allowed';
                                }
                            }
                            if ( $access != 'allowed' )
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        } break;

                        default:
                        {
                            if ( strncmp( $key, 'StateGroup_', 11 ) === 0 )
                            {
                                if ( count( array_intersect( $valueList, $contentObject->attribute( 'state_id_array' ) ) ) == 0 )
                                {
                                    $access = 'denied';
                                    $limitationList = array ( 'Limitation' => $key,
                                                              'Required' => $valueList );
                                }
                                else
                                {
                                    $access = 'allowed';
                                }
                            }
                            // A limitation of an extension: its handler decides, without one it denies
                            else if ( ezpContentLimitation::checkAccess( $key, $valueList, $functionName, $currentNode, $userID ) )
                            {
                                $access = 'allowed';
                            }
                            else
                            {
                                $access = 'denied';
                                $limitationList = array( 'Limitation' => $key,
                                                         'Required' => $valueList );
                            }
                        }
                    }

                    if ( $access == 'denied' )
                    {
                        break;
                    }
                }

                $policyList[] = array( 'PolicyID' => $pkey,
                                       'LimitationList' => $limitationList );
            }
            if ( $access == 'denied' )
            {
                $accessList = array( 'FunctionRequired' => array ( 'Module' => 'content',
                                                                   'Function' => $origFunctionName,
                                                                   'ClassID' => $classID,
                                                                   'MainNodeID' => $currentNode->attribute( 'main_node_id' ) ),
                                     'PolicyList' => $policyList );
                return $returnAccessList === false ? 0 : $accessList;
            }
            else
            {
                return 1;
            }
        }
    }

    // code-template::create-block: class-list-from-policy, is-node
    // code-template::auto-generated:START class-list-from-policy
    // This code is automatically generated from templates/classlistfrompolicy.ctpl
    // DO NOT EDIT THIS CODE DIRECTLY, CHANGE THE TEMPLATE FILE INSTEAD

    function classListFromPolicy( $policy, $allowedLanguageCodes = false, &$assignedNodes = null )
    {
        $canCreateClassIDListPart = array();
        $hasClassIDLimitation = false;
        $user = eZUser::currentUser();
        $userID = $user->attribute( 'contentobject_id' );

        $object = false;
        if ( isset( $policy['ParentOwner'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            // if limitation value == 2, anonymous limited to current session.
            if ( in_array( 2, $policy['ParentOwner'] ) && $user->isAnonymous() )
            {
                $createdObjectIDList = eZPreferences::value( 'ObjectCreationIDList' );
                if ( !$createdObjectIDList ||
                     !in_array( $object->ID, unserialize( $createdObjectIDList ) ) )
                {
                    return array();
                }
            }
            else if ( $object->attribute( 'owner_id' ) != $userID &&
                      $object->ID != $userID )
            {
                return array();
            }
        }

        if ( isset( $policy['ParentGroup'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            $access = $object->checkGroupLimitationAccess( $policy['ParentGroup'], $userID );
            if ( $access !== 'allowed' )
            {
                return array();
            }
        }

        if ( isset( $policy['Class'] ) )
        {
            $canCreateClassIDListPart = $policy['Class'];
            $hasClassIDLimitation = true;
        }

        if ( isset( $policy['User_Section'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            if ( !in_array( $object->attribute( 'section_id' ), $policy['User_Section']  ) )
            {
                return array();
            }
        }

        if ( isset( $policy['User_Subtree'] ) )
        {
            $allowed = false;
            if ( $object === false )
                $object = $this->attribute( 'object' );

            $assignedNodes = $assignedNodes ?? $object->attribute( 'assigned_nodes' );
            foreach ( $assignedNodes as $assignedNode )
            {
                $path = $assignedNode->attribute( 'path_string' );
                foreach ( $policy['User_Subtree'] as $subtreeString )
                {
                    if ( strstr( $path, $subtreeString ) )
                    {
                        $allowed = true;
                        break;
                    }
                }
            }
            if( !$allowed )
            {
                return array();
            }
        }

        if ( isset( $policy['Section'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            if ( !in_array( $object->attribute( 'section_id' ), $policy['Section']  ) )
            {
                return array();
            }
        }

        if ( isset( $policy['ParentClass'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            if ( !in_array( $object->attribute( 'contentclass_id' ), $policy['ParentClass']  ) )
            {
                return array();
            }
        }

        if ( isset( $policy['ParentDepth'] ) && is_array( $policy['ParentDepth'] ) )
        {
            $NodeDepth = $this->attribute( 'depth' );
            if ( !in_array( '*', $policy['ParentDepth'] ) && !in_array( $NodeDepth, $policy['ParentDepth'] ) )
            {
                return array();
            }
        }

        if ( isset( $policy['Assigned'] ) )
        {
            if ( $object === false )
                $object = $this->attribute( 'object' );

            if ( $object->attribute( 'owner_id' ) != $userID )
            {
                return array();
            }
        }

        $allowedNode = false;
        if ( isset( $policy['Node'] ) )
        {
            $allowed = false;
            foreach( $policy['Node'] as $nodeID )
            {
                $mainNodeID = $this->attribute( 'main_node_id' );
                $node = eZContentObjectTreeNode::fetch( $nodeID, false, false );
                if ( $mainNodeID == $node['main_node_id'] )
                {
                    $allowed = true;
                    $allowedNode = true;
                    break;
                }
            }
            if ( !$allowed && !isset( $policy['Subtree'] ) )
            {
                return array();
            }
        }

        if ( isset( $policy['Subtree'] ) )
        {
            $allowed = false;
            if ( $object === false )
                $object = $this->attribute( 'object' );
            $assignedNodes = $assignedNodes ?? $object->attribute( 'assigned_nodes' );
            foreach ( $assignedNodes as $assignedNode )
            {
                $path = $assignedNode->attribute( 'path_string' );
                foreach ( $policy['Subtree'] as $subtreeString )
                {
                    if ( strstr( $path, $subtreeString ) )
                    {
                        $allowed = true;
                        break;
                    }
                }
            }
            if ( !$allowed && !$allowedNode )
            {
                return array();
            }
        }

        if ( isset( $policy['Language'] ) )
        {
            if ( $allowedLanguageCodes )
            {
                $allowedLanguageCodes = array_intersect( $allowedLanguageCodes, $policy['Language'] );
            }
            else
            {
                $allowedLanguageCodes = $policy['Language'];
            }
        }

        if ( $hasClassIDLimitation )
        {
            return array( 'classes' => $canCreateClassIDListPart, 'language_codes' => $allowedLanguageCodes );
        }
        return array( 'classes' => '*', 'language_codes' => $allowedLanguageCodes );
    }

    // This code is automatically generated from templates/classlistfrompolicy.ctpl
    // code-template::auto-generated:END class-list-from-policy

    // code-template::create-block: can-instantiate-class-list, group-filter, object-policy-list, name-create, object-creation, object-sql-creation, current-subtree-limitation
    // code-template::auto-generated:START can-instantiate-class-list
    // This code is automatically generated from templates/classcreatelist.ctpl
    // DO NOT EDIT THIS CODE DIRECTLY, CHANGE THE TEMPLATE FILE INSTEAD

    /**
     * Checks if provided policy array has a limitation on current subtree
     * @param array $policy
     * @return bool
     */
    protected function hasCurrentSubtreeLimitation( array $policy )
    {
        // No Subtree nor Node limitation, so we consider that it is potentially OK to create content under current subtree
        if ( !isset( $policy['Subtree'] ) && !isset( $policy['Node'] ) )
        {
            return true;
        }

        // First check subtree limitations
        if ( isset( $policy['Subtree'] ) )
        {
            foreach ( $policy['Subtree'] as $subtreeString )
            {
                if ( strpos( $this->attribute( 'path_string' ), $subtreeString ) !== false )
                {
                    return true;
                }
            }
        }

        // Then check node limitations
        if ( isset( $policy['Node'] ) )
        {
            foreach ( $policy['Node'] as $subtreeString )
            {
                if ( strpos( $this->attribute( 'path_string' ), $subtreeString ) !== false )
                {
                    return true;
                }
            }
        }

        return false;
    }

    /*!
     Finds all classes that the current user can create objects from and returns.
     It is also possible to filter the list event more with \a $includeFilter and \a $groupList.

     \param $asObject If \c true then it return eZContentClass objects, if not it will
                      be an associative array with \c name and \c id keys.
     \param $includeFilter If \c true then it will include only from class groups defined in
                           \a $groupList, if not it will exclude those groups.
     \param $groupList An array with class group IDs that should be used in filtering, use
                       \c false if you do not wish to filter at all.
     \param $fetchID A unique name for the current fetch, this must be supplied when filtering is
                     used if you want caching to work.
    */
    function canCreateClassList( $asObject = false, $includeFilter = true, $groupList = false, $fetchID = false )
    {
        $ini = eZINI::instance();
        $groupArray = array();
        $languageCodeList = eZContentLanguage::fetchLocaleList();
        $allowedLanguages = array( '*' => array() );

        $user = eZUser::currentUser();
        $accessResult = $user->hasAccessTo( 'content' , 'create' );
        $accessWord = $accessResult['accessWord'];

        $classIDArray = array();
        $classList = array();
        $fetchAll = false;
        if ( $accessWord == 'yes' )
        {
            $fetchAll = true;
            $allowedLanguages['*'] = $languageCodeList;
        }
        else if ( $accessWord == 'no' )
        {
            // Cannot create any objects, return empty list.
            return $classList;
        }
        else
        {
            // The locations of the object are loaded by the first policy that needs them and handed to the
            // next: a role assigned for many subtrees brings each of its policies once per subtree.
            $assignedNodes = null;
            foreach ( $accessResult['policies'] as $policy )
            {
                $policyArray = $this->classListFromPolicy( $policy, $languageCodeList, $assignedNodes );
                if ( empty( $policyArray ) )
                    continue;

                // Wildcard on all classes
                if ( $policyArray['classes'] == '*' )
                {
                    $fetchAll = true;
                    $allowedLanguages['*'] = array_unique( array_merge( $allowedLanguages['*'], $policyArray['language_codes'] ) );

                    // we remove individual class ids that are overriden in all languages by the wildcard (#EZP-20933)
                    foreach ( $allowedLanguages as $classId => $classLanguageCodes )
                    {
                        if ( $classId == '*' )
                            continue;

                        if ( !count( array_diff( $classLanguageCodes, $allowedLanguages['*'] ) ) )
                        {
                            unset( $allowedLanguages[$classId] );
                        }
                    }
                }
                else if ( is_array( $policyArray['classes'] ) && $this->hasCurrentSubtreeLimitation( $policy ) )
                {
                    foreach( $policyArray['classes'] as $class )
                    {
                        if ( isset( $allowedLanguages[$class] ) )
                        {
                            $allowedLanguages[$class] = array_unique( array_merge( $allowedLanguages[$class], $policyArray['language_codes'] ) );
                        }
                        else
                        {
                            // we don't add class identifiers that are already covered by the 'all classes' in a language
                            if ( !empty( $allowedLanguages['*'] ) )
                            {
                                if ( !count( array_diff( $policyArray['language_codes'], $allowedLanguages['*'] ) ) )
                                {
                                    continue;
                                }
                            }
                            $allowedLanguages[$class] = $policyArray['language_codes'];
                        }
                    }
                    $classIDArray = array_merge( $classIDArray, array_diff( $policyArray['classes'], $classIDArray ) );
                }
            }
        }

        $db = eZDB::instance();

        $filterTableSQL = '';
        $filterSQL = '';
        // Create extra SQL statements for the class group filters.
        if ( is_array( $groupList ) )
        {
            if ( count( $groupList ) == 0 )
            {
                return $classList;
            }

            $filterTableSQL = ', ezcontentclass_classgroup ccg';
            $filterSQL = ( " AND" .
                           "      cc.id = ccg.contentclass_id AND" .
                           "      " );
            $filterSQL .= $db->generateSQLINStatement( $groupList, 'ccg.group_id', !$includeFilter, true, 'int' );
        }

        $classNameFilter = eZContentClassName::sqlFilter( 'cc' );

        if ( $db->databaseName() === 'mongo' ) {
            // Build group filter if needed
            $classMatch = [ 'version' => eZContentClass::VERSION_STATUS_DEFINED ];
            if ( is_array( $groupList ) ) {
                $cgRows = $db->aggregate( 'ezcontentclass_classgroup', [
                    [ '$match' => [ 'group_id' => [ '$in' => array_map( 'intval', $groupList ) ] ] ],
                    [ '$group' => [ '_id' => '$contentclass_id' ] ],
                ] );
                $cgIDs = array_column( $cgRows, '_id' );
                if ( $includeFilter ) {
                    if ( empty( $cgIDs ) ) return $classList;
                    $classMatch['id'] = [ '$in' => $cgIDs ];
                } elseif ( !empty( $cgIDs ) ) {
                    $classMatch['id'] = [ '$nin' => $cgIDs ];
                }
            }
            if ( $fetchAll ) {
                $rows = $db->aggregate( 'ezcontentclass', [
                    [ '$match' => $classMatch ],
                    [ '$sort' => [ 'identifier' => 1 ] ],
                ] );
                $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
            } else {
                if ( count( $classIDArray ) == 0 ) {
                    return $classList;
                }
                $classMatch['id'] = isset( $classMatch['id'] )
                    ? [ '$in' => array_values( array_intersect( $classMatch['id']['$in'] ?? array_map( 'intval', $classIDArray ), array_map( 'intval', $classIDArray ) ) ) ]
                    : [ '$in' => array_map( 'intval', $classIDArray ) ];
                $rows = $db->aggregate( 'ezcontentclass', [
                    [ '$match' => $classMatch ],
                    [ '$sort' => [ 'identifier' => 1 ] ],
                ] );
                $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
            }
        } elseif ( $fetchAll )
        {
            // If $asObject is true we fetch all fields in class
            $fields = $asObject ? "cc.*, $classNameFilter[selectField]" : "cc.id, $classNameFilter[selectField]";
            $rows = $db->arrayQuery( "SELECT DISTINCT $fields " .
                                     "FROM ezcontentclass cc$filterTableSQL, $classNameFilter[from] " .
                                     "WHERE cc.version = " . eZContentClass::VERSION_STATUS_DEFINED . " $filterSQL AND $classNameFilter[where] " .
                                     "ORDER BY $classNameFilter[orderBy] ASC" );
            $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
        }
        else
        {
            // If the constrained class list is empty we are not allowed to create any class
            if ( count( $classIDArray ) == 0 )
            {
                return $classList;
            }

            $classIDCondition = $db->generateSQLINStatement( $classIDArray, 'cc.id' );
            // If $asObject is true we fetch all fields in class
            $fields = $asObject ? "cc.*, $classNameFilter[selectField]" : "cc.id, $classNameFilter[selectField]";
            $rows = $db->arrayQuery( "SELECT DISTINCT $fields " .
                                     "FROM ezcontentclass cc$filterTableSQL, $classNameFilter[from] " .
                                     "WHERE $classIDCondition AND" .
                                     "      cc.version = " . eZContentClass::VERSION_STATUS_DEFINED . " $filterSQL AND $classNameFilter[where] " .
                                     "ORDER BY $classNameFilter[orderBy] ASC" );
            $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
        }

        if ( $asObject )
        {
            foreach ( $classList as $key => $class )
            {
                $id = $class->attribute( 'id' );
                if ( isset( $allowedLanguages[$id] ) )
                {
                    $languageCodes = array_unique( array_merge( $allowedLanguages['*'], $allowedLanguages[$id] ) );
                }
                else
                {
                    $languageCodes = $allowedLanguages['*'];
                }
                $classList[$key]->setCanInstantiateLanguages( $languageCodes );
            }
        }

        eZDebugSetting::writeDebug( 'kernel-content-class', $classList, "class list fetched from db" );
        return $classList;
    }

    // This code is automatically generated from templates/classcreatelist.ctpl
    // code-template::auto-generated:END can-instantiate-class-list

    static public function makeObjectsArray( $array , $with_contentobject = true, ?array $propertiesOverride = null, $lang = null )
    {
        $retNodes = array();
        if ( !is_array( $array ) )
            return $retNodes;

        foreach ( $array as $node )
        {
            if ( $propertiesOverride !== null )
            {
                $node = $propertiesOverride + $node;
            }

            if ( $node['node_id'] == 1 && (!array_key_exists( 'name', $node ) || !$node['name'] ) )
            {
                $node['name'] = ezpI18n::tr( 'kernel/content', 'Top Level Nodes' );
            }

            $object = new eZContentObjectTreeNode(
                array(
                    "node_id" => $node["node_id"],
                    "parent_node_id" => $node["parent_node_id"],
                    "main_node_id" => $node["main_node_id"],
                    "contentobject_id" => isset( $node["id"] ) ? $node["id"] : $node["contentobject_id"],
                    "contentobject_version" => $node["contentobject_version"],
                    "contentobject_is_published" => $node["contentobject_is_published"],
                    "depth" => $node["depth"],
                    "sort_field" => $node["sort_field"],
                    "sort_order" => $node["sort_order"],
                    "priority" => $node["priority"],
                    "modified_subnode" => $node["modified_subnode"],
                    "path_string" => $node["path_string"],
                    "path_identification_string" => $node["path_identification_string"],
                    "remote_id" => $node["remote_id"],
                    "is_hidden" => $node["is_hidden"],
                    "is_invisible" => $node["is_invisible"],
                )
            );
            // If the name is not set it will be fetched later on when
            // getName()/attribute( 'name' ) is accessed.
            if ( isset( $node['name'] ) )
            {
                $object->setName( $node['name'] );
            }

            if ( isset( $node['class_serialized_name_list'] ) )
            {
                $node['class_name'] = eZContentClass::nameFromSerializedString( $node['class_serialized_name_list'] );
                $object->ClassName = $node['class_name'];
            }
            if ( isset( $node['class_identifier'] ) )
                $object->ClassIdentifier = $node['class_identifier'];

            if ( isset( $node['is_container'] ) )
                $object->ClassIsContainer = $node['is_container'];

            if ( $with_contentobject )
            {
                if ( isset( $node['class_name'] ) )
                {
                    $row = array(
                        "id" => $node["id"],
                        "section_id" => $node["section_id"],
                        "owner_id" => $node["owner_id"],
                        "contentclass_id" => $node["contentclass_id"],
                        "name" => $node["name"],
                        "published" => $node["published"],
                        "modified" => $node["modified"],
                        "current_version" => $node["current_version"],
                        "status" => $node["status"],
                        "remote_id" => $node["object_remote_id"],
                        "language_mask" => $node["language_mask"],
                        "initial_language_id" => $node["initial_language_id"],
                        "class_name" => $node["class_name"],
                    );

                    if ( isset( $node['class_identifier'] ) )
                        $row['class_identifier'] = $node['class_identifier'];

                    $contentObject = new eZContentObject( $row );
                }
                else
                {
                    $contentObject = new eZContentObject( array() );
                    if ( isset( $node['name'] ) )
                         $contentObject->setCachedName( $node['name'] );
                }
                if ( isset( $node['real_translation'] ) && $node['real_translation'] != '' )
                {
                    if ( $node['real_translation'] == $lang )
                    {
                        $object->CurrentLanguage = $node['real_translation'];
                    }

                    $contentObject->CurrentLanguage = $node['real_translation'];
                }
                if ( $node['node_id'] == 1 )
                {
                    $contentObject->ClassName = 'Folder';
                    $contentObject->ClassIdentifier = 'folder';
                    $contentObject->ClassID = 1;
                    $contentObject->SectionID = 1;
                }

                $object->setContentObject( $contentObject );
            }
            $retNodes[] = $object;
        }
        // a list of nodes (a menu level, a page of children) usually has the url_alias and the children_count of
        // each one asked for: the first such question reads them for all of them (primeURLAliasBatch(),
        // childrenCount())
        if ( count( $retNodes ) > 1 )
        {
            $contentRootID = (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'RootNode' );
            $batch = new stdClass();
            $batch->primed = false;
            $batch->lists = array();
            $batch->nodeIDs = array();
            $batch->childCounts = array();
            $batch->epoch = self::$FetchBatchEpoch;
            foreach ( $retNodes as $retNode )
            {
                $batch->nodeIDs[] = (int)$retNode->attribute( 'node_id' );
                if ( (int)$retNode->attribute( 'node_id' ) === $contentRootID )
                    continue;
                $pathArray = $retNode->pathArray();
                array_shift( $pathArray );
                if ( $pathArray )
                    $batch->lists[] = array( $pathArray, $retNode->CurrentLanguage );
            }
            foreach ( $retNodes as $retNode )
                $retNode->FetchBatch = $batch;
        }
        return $retNodes;
    }

    /*!
     Get parent node id by node id
     \param $nodeID the node id you want parent node id for.
     */
    static function getParentNodeId( $nodeID )
    {
        if ( !isset( $nodeID ) )
            return null;
        $db = eZDB::instance();
        $nodeID =(int) $nodeID;
        $parentArr = $db->arrayQuery( "SELECT
                                              parent_node_id
                                       FROM
                                              ezcontentobject_tree
                                       WHERE
                                              node_id = $nodeID");
        return $parentArr[0]['parent_node_id'];
    }

    /**
     * Get parent node id's by content object id's.
     *
     * @static
     * @since Version 4.1
     * @param int|array $objectIDs
     * @param bool $groupByObjectId groups parent node ids by object id they belong to.
     * @param bool $onlyMainNode limits result to parent node id of main node.
     *
     * @return array Returns array of parent node id's
     */
    static function getParentNodeIdListByContentObjectID( $objectIDs, $groupByObjectId = false, $onlyMainNode = false )
    {
        if ( !$objectIDs )
            return null;
        if ( !is_array( $objectIDs ) )
            $objectIDs = array( $objectIDs );

        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            $matchCond = [ 'contentobject_id' => [ '$in' => array_map( 'intval', $objectIDs ) ] ];
            if ( $onlyMainNode )
                $matchCond['$expr'] = [ '$eq' => [ '$node_id', '$main_node_id' ] ];

            $list = $db->aggregate( 'ezcontentobject_tree', [
                [ '$match'   => $matchCond ],
                [ '$project' => [ '_id' => 0, 'parent_node_id' => 1, 'contentobject_id' => 1 ] ],
            ] );
        }
        else
        {
        // any number of objects: asked in IN lists of expDBInList::chunkSize(); a failed list gives no parents
        // instead of a foreach over false
        $list = expDBInList::rows( $db, 'SELECT parent_node_id, contentobject_id FROM ezcontentobject_tree WHERE', $objectIDs,
                                   'contentobject_id', 'int', $onlyMainNode ? 'AND node_id = main_node_id' : '' );
        } // end SQL path
        if ( !is_array( $list ) )
            $list = array();

        $parentNodeIDs = array();
        if ( $groupByObjectId )
        {
            foreach( $list as $item )
            {
                $objectID = $item['contentobject_id'];
                if ( !isset( $parentNodeIDs[$objectID] ) )
                {
                    $parentNodeIDs[$objectID] = array();
                }
                $parentNodeIDs[$objectID][] = $item['parent_node_id'];
            }
        }
        else
        {
            foreach( $list as $item )
            {
                $parentNodeIDs[] = $item['parent_node_id'];
            }
        }
        return $parentNodeIDs;
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     */
    static function deleteNodeWhereParent( $node, $id )
    {
        eZContentObjectTreeNode::removeNode( eZContentObjectTreeNode::findNode( $node, $id ) );

    }

    static function findNode( $parentNode, $id, $asObject = false, $remoteID = false )
    {
        if ( !isset( $parentNode) || $parentNode == NULL  )
        {
            $parentNode = 2;
        }
        $propertiesOverride = array( "parent_node_id" => $parentNode = (int) $parentNode );
        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            if ( $asObject )
            {
                // Build match filter for the tree collection
                $treeMatch = [ 'parent_node_id' => $parentNode ];
                if ( $remoteID )
                {
                    $propertiesOverride["object_remote_id"] = $id;
                    // Match on ezcontentobject.remote_id via $lookup + $match
                    $pipeline = [
                        [ '$match' => $treeMatch ],
                        [ '$lookup' => [
                            'from'         => 'ezcontentobject',
                            'localField'   => 'contentobject_id',
                            'foreignField' => 'id',
                            'as'           => '_obj',
                        ]],
                        [ '$unwind' => '$_obj' ],
                        [ '$match' => [ '_obj.remote_id' => $id ] ],
                        [ '$lookup' => [
                            'from'         => 'ezcontentclass',
                            'let'          => [ 'class_id' => '$_obj.contentclass_id' ],
                            'pipeline'     => [
                                [ '$match' => [ '$expr' => [ '$eq' => [ '$id', '$$class_id' ] ], 'version' => 0 ] ],
                            ],
                            'as'           => '_class',
                        ]],
                        [ '$unwind' => '$_class' ],
                        [ '$project' => [
                            // tree fields
                            'contentobject_id'          => 1,
                            'contentobject_is_published' => 1,
                            'contentobject_version'     => 1,
                            'depth'                     => 1,
                            'is_hidden'                 => 1,
                            'is_invisible'              => 1,
                            'main_node_id'              => 1,
                            'modified_subnode'          => 1,
                            'node_id'                   => 1,
                            'parent_node_id'            => 1,
                            'path_identification_string' => 1,
                            'path_string'               => 1,
                            'priority'                  => 1,
                            'remote_id'                 => 1,
                            'sort_field'                => 1,
                            'sort_order'                => 1,
                            // object fields (flattened)
                            'id'                         => '$_obj.id',
                            'contentclass_id'            => '$_obj.contentclass_id',
                            'current_version'            => '$_obj.current_version',
                            'initial_language_id'        => '$_obj.initial_language_id',
                            'language_mask'              => '$_obj.language_mask',
                            'modified'                   => '$_obj.modified',
                            'name'                       => '$_obj.name',
                            'owner_id'                   => '$_obj.owner_id',
                            'published'                  => '$_obj.published',
                            'object_remote_id'           => '$_obj.remote_id',
                            'section_id'                 => '$_obj.section_id',
                            'status'                     => '$_obj.status',
                            // class fields
                            'class_serialized_name_list' => '$_class.serialized_name_list',
                            'class_identifier'           => '$_class.identifier',
                            'is_container'               => '$_class.is_container',
                        ]],
                    ];
                }
                else
                {
                    $treeMatch['contentobject_id'] = (int) $id;
                    $propertiesOverride["id"] = $id;
                    $pipeline = [
                        [ '$match' => $treeMatch ],
                        [ '$lookup' => [
                            'from'         => 'ezcontentobject',
                            'localField'   => 'contentobject_id',
                            'foreignField' => 'id',
                            'as'           => '_obj',
                        ]],
                        [ '$unwind' => '$_obj' ],
                        [ '$lookup' => [
                            'from'         => 'ezcontentclass',
                            'let'          => [ 'class_id' => '$_obj.contentclass_id' ],
                            'pipeline'     => [
                                [ '$match' => [ '$expr' => [ '$eq' => [ '$id', '$$class_id' ] ], 'version' => 0 ] ],
                            ],
                            'as'           => '_class',
                        ]],
                        [ '$unwind' => '$_class' ],
                        [ '$project' => [
                            'contentobject_id'          => 1,
                            'contentobject_is_published' => 1,
                            'contentobject_version'     => 1,
                            'depth'                     => 1,
                            'is_hidden'                 => 1,
                            'is_invisible'              => 1,
                            'main_node_id'              => 1,
                            'modified_subnode'          => 1,
                            'node_id'                   => 1,
                            'parent_node_id'            => 1,
                            'path_identification_string' => 1,
                            'path_string'               => 1,
                            'priority'                  => 1,
                            'remote_id'                 => 1,
                            'sort_field'                => 1,
                            'sort_order'                => 1,
                            'id'                         => '$_obj.id',
                            'contentclass_id'            => '$_obj.contentclass_id',
                            'current_version'            => '$_obj.current_version',
                            'initial_language_id'        => '$_obj.initial_language_id',
                            'language_mask'              => '$_obj.language_mask',
                            'modified'                   => '$_obj.modified',
                            'name'                       => '$_obj.name',
                            'owner_id'                   => '$_obj.owner_id',
                            'published'                  => '$_obj.published',
                            'object_remote_id'           => '$_obj.remote_id',
                            'section_id'                 => '$_obj.section_id',
                            'status'                     => '$_obj.status',
                            'class_serialized_name_list' => '$_class.serialized_name_list',
                            'class_identifier'           => '$_class.identifier',
                            'is_container'               => '$_class.is_container',
                        ]],
                    ];
                }

                $rows = $db->aggregate( 'ezcontentobject_tree', $pipeline );
                $retNodeArray = eZContentObjectTreeNode::makeObjectsArray( $rows, true, $propertiesOverride );
                return !empty( $retNodeArray ) ? $retNodeArray[0] : null;
            }
            else
            {
                $rows = $db->aggregate( 'ezcontentobject_tree', [
                    [ '$match'   => [ 'parent_node_id' => $parentNode, 'contentobject_id' => (int) $id ] ],
                    [ '$project' => [ 'node_id' => 1, '_id' => 0 ] ],
                ] );
                return isset( $rows[0]['node_id'] ) ? $rows[0]['node_id'] : false;
            }
        }

        if ( $asObject )
        {
            if ( $remoteID )
            {
                $objectIDFilter = "ezcontentobject.remote_id = '" . $db->escapeString( $id ) . "'";
                $propertiesOverride["object_remote_id"] = $id;
            }
            else
            {
                $objectIDFilter = 'contentobject_id = ' . (int) $id;
                $propertiesOverride["id"] = $id;
            }

            $retNodeArray = eZContentObjectTreeNode::makeObjectsArray(
                $db->arrayQuery(
                    "SELECT " .
                    "ezcontentobject.contentclass_id, ezcontentobject.current_version, " .
                    ( !isset( $propertiesOverride["id"] ) ? "ezcontentobject.id, " : "" ) .
                    "ezcontentobject.initial_language_id, ezcontentobject.language_mask, ezcontentobject.modified, " .
                    "ezcontentobject.name, ezcontentobject.owner_id, ezcontentobject.published, " .
                    ( !isset( $propertiesOverride["object_remote_id"] ) ? "ezcontentobject.remote_id AS object_remote_id, " : "" ) .
                    "ezcontentobject.section_id, ezcontentobject.status, " .
                    "ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, " .
                    "ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, ezcontentobject_tree.node_id, " .
                    "ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, " .
                    "ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, ezcontentclass.identifier as class_identifier, ezcontentclass.is_container " .
                    "FROM ezcontentobject_tree " .
                    "INNER JOIN ezcontentobject ON (ezcontentobject.id = ezcontentobject_tree.contentobject_id) " .
                    "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id AND ezcontentclass.version = 0) " .
                    "WHERE parent_node_id = $parentNode AND " .
                    $objectIDFilter
                ),
                true,
                $propertiesOverride
            );

            if ( !empty( $retNodeArray ) )
            {
                return $retNodeArray[0];
            }
            else
            {
                return null;
            }
        }
        else
        {
            $id = (int) $id;
            $getNodeQuery = "SELECT node_id
                           FROM ezcontentobject_tree
                           WHERE
                                parent_node_id=$parentNode AND
                                contentobject_id = $id ";
            $nodeArr = $db->arrayQuery( $getNodeQuery );
            if ( isset( $nodeArr[0] ) )
            {
                return $nodeArr[0]['node_id'];
            }
            else
            {
                return false;
            }
        }
    }

    function getName( $language = false )
    {
        // If the name is not set yet we fetch it from the object table
        if ( $this->Name === null || $language !== false )
        {
            $db = eZDB::instance();
            if ( $this->CurrentLanguage || $language !== false )
            {
                $sql = "SELECT name FROM ezcontentobject_name WHERE"
                    . " contentobject_id=" . (int)$this->ContentObjectID
                    . " AND content_version=" . (int)$this->attribute( 'contentobject_version' )
                    . " AND real_translation='" . $db->escapeString( $language ?: $this->CurrentLanguage ) . "'";
            }
            else
            {
                $sql = "SELECT name FROM ezcontentobject WHERE id=" . (int) $this->ContentObjectID;
            }
            $rows = $db->arrayQuery( $sql );
            if ( count( $rows ) > 0 )
            {
                if ( $language !== false )
                {
                    return $rows[0]['name'];
                }
                $this->Name = $rows[0]['name'];
            }
            else
            {
                if ( $language !== false )
                {
                    return false;
                }
                $this->Name = false;
            }
        }
        return $this->Name;
    }

    function setName( $name )
    {
        $this->Name = $name;
    }

    /*!
     \static
     Creates propper nodeassigment from contentNodeDOMNode specification

     \param contentobjecttreenode DOMNode
     \param contentobject.
     \param version
     \param isMain
     \param options

     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    static function unserialize( $contentNodeDOMNode, $contentObject, $version, $isMain, &$nodeList, &$options, $handlerType = 'ezcontentobject' )
    {
        $parentNodeID = -1;

        $remoteID = $contentNodeDOMNode->getAttribute( 'remote-id' );
        $parentNodeRemoteID = $contentNodeDOMNode->getAttribute( 'parent-node-remote-id' );
        $node = eZContentObjectTreeNode::fetchByRemoteID( $remoteID );
        // Installed as drafts: an existing node is left as it is (the draft of its object keeps the node
        // assignments of the published version)
        if ( is_object( $node ) && !empty( $options['as_drafts'] ) )
            return true;
        if ( is_object( $node ) )
        {
            $description = "Node with remote ID $remoteID already exists.";

            $choosenAction = eZPackageHandler::errorChoosenAction( eZContentObject::PACKAGE_ERROR_EXISTS,
                                                                   $options, $description, $handlerType, false );

            switch( $choosenAction )
            {
                // In case user have choosen "Keep existing object and create new"
                case eZContentObject::PACKAGE_NEW:
                {
                    $newRemoteID = eZRemoteIdUtility::generate( 'node' );
                    $node->setAttribute( 'remote_id', $newRemoteID );
                    $node->store();
                    $nodeInfo = array( 'contentobject_id' =>  $node->attribute( 'contentobject_id' ),
                                       'contentobject_version' => $node->attribute( 'contentobject_version' ),
                                       'parent_remote_id' => $remoteID );
                    $nodeAssignment = eZPersistentObject::fetchObject( eZNodeAssignment::definition(),
                                                                       null,
                                                                       $nodeInfo );
                    if ( is_object( $nodeAssignment ) )
                    {
                        $nodeAssignment->setAttribute( 'parent_remote_id', $newRemoteID );
                        $nodeAssignment->store();
                    }
                } break;

                // When running non-interactively with ezpm.php
                case eZPackage::NON_INTERACTIVE:
                case eZContentObject::PACKAGE_UPDATE:
                {
                    // Update existing node settigns.
                    if ( !$parentNodeRemoteID )
                    {
                        // when top node of subtree export, only update node sort field and sort order
                        $node->setAttribute( 'sort_field', eZContentObjectTreeNode::sortFieldID( $contentNodeDOMNode->getAttribute( 'sort-field' ) ) );
                        $node->setAttribute( 'sort_order', $contentNodeDOMNode->getAttribute( 'sort-order' ) );
                        $node->store();
                        return true;
                    }
                } break;

                default:
                {
                    // This error may occur only if data integrity is broken
                    $options['error'] = array( 'error_code' => eZContentObject::PACKAGE_ERROR_NODE_EXISTS,
                                               'element_id' => $remoteID,
                                               'description' => $description );
                    return false;
                } break;
            }
        }

        if ( $parentNodeRemoteID )
        {
            $parentNode = eZContentObjectTreeNode::fetchByRemoteID( $parentNodeRemoteID );
            if ( $parentNode !== null )
            {
                $parentNodeID = $parentNode->attribute( 'node_id' );
            }
        }
        else
        {
            if ( isset( $options['top_nodes_map'][$contentNodeDOMNode->getAttribute( 'node-id' )]['new_node_id'] ) )
            {
                $parentNodeID = $options['top_nodes_map'][$contentNodeDOMNode->getAttribute( 'node-id' )]['new_node_id'];
            }
            else if ( isset( $options['top_nodes_map']['*'] ) )
            {
                $parentNodeID = $options['top_nodes_map']['*'];
            }
            else
            {
                eZDebug::writeError( 'New parent node not set ' . $contentNodeDOMNode->getAttribute( 'name' ), __METHOD__ );
            }
        }

        $isMain = ( $isMain && $contentNodeDOMNode->getAttribute( 'is-main-node' ) );

        $nodeInfo = array( 'contentobject_id' => $contentObject->attribute( 'id' ),
                           'contentobject_version' => $version,
                           'is_main' => $isMain,
                           'parent_node' => $parentNodeID,
                           'parent_remote_id' => $remoteID,     // meaning processed node remoteID (not parent)
                           'sort_field' => eZContentObjectTreeNode::sortFieldID( $contentNodeDOMNode->getAttribute( 'sort-field' ) ),
                           'sort_order' => $contentNodeDOMNode->getAttribute( 'sort-order' ) );

        if ( $parentNodeID == -1 && $parentNodeRemoteID )
        {
            if ( !isset( $options['suspended-nodes'] ) )
            {
                $options['suspended-nodes'] = array();
            }

            // A list per parent: several children can wait for the same one
            $options['suspended-nodes'][$parentNodeRemoteID][] = array( 'nodeinfo' => $nodeInfo,
                                                                        'priority' => $contentNodeDOMNode->getAttribute( 'priority' ) );
            return true;
        }

        $existNodeAssignment = eZPersistentObject::fetchObject( eZNodeAssignment::definition(),
                                                   null,
                                                   $nodeInfo );
        $nodeInfo['priority'] = $contentNodeDOMNode->getAttribute( 'priority' );
        if( !is_object( $existNodeAssignment ) )
        {
            $nodeAssignment = eZNodeAssignment::create( $nodeInfo );
            $nodeList[] = $nodeInfo;
            $nodeAssignment->store();
        }

        return true;
    }

    /*!
     Serialize ContentObjectTreeNode

     \params $options
     \params contentNodeIDArray
     \params topNodeIDArray
    */
    function serialize( $options, $contentNodeIDArray, $topNodeIDArray )
    {
        if ( $options['node_assignment'] == 'main' &&
             $this->attribute( 'main_node_id' ) != $this->attribute( 'node_id' ) )
        {
            return false;
        }
        if ( ! in_array( $this->attribute( 'node_id' ), array_keys( $contentNodeIDArray ) ) )
        {
            return false;
        }

        $dom = new DOMDocument( '1.0', 'utf-8' );

        $nodeAssignmentNode = $dom->createElement( 'node-assignment' );
        if ( $this->attribute( 'main_node_id' ) == $this->attribute( 'node_id' ) )
        {
            $nodeAssignmentNode->setAttribute( 'is-main-node', 1 );
        }
        if( !in_array( $this->attribute( 'node_id'), $topNodeIDArray ) )
        {
            $parentNode = $this->attribute( 'parent' );
            $nodeAssignmentNode->setAttribute( 'parent-node-remote-id', $parentNode->attribute( 'remote_id' ) );
        }
        $nodeAssignmentNode->setAttribute( 'name', $this->attribute( 'name' ) );
        $nodeAssignmentNode->setAttribute( 'node-id', $this->attribute( 'node_id' ) );
        $nodeAssignmentNode->setAttribute( 'remote-id', $this->attribute( 'remote_id' ) );
        $nodeAssignmentNode->setAttribute( 'sort-field', eZContentObjectTreeNode::sortFieldName( $this->attribute( 'sort_field' ) ) );
        $nodeAssignmentNode->setAttribute( 'sort-order', $this->attribute( 'sort_order' ) );
        $nodeAssignmentNode->setAttribute( 'priority', $this->attribute( 'priority' ) );
        return $nodeAssignmentNode;
    }

    /*!
     Update and store modified_subnode value for this node and all super nodes.
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function updateAndStoreModified()
    {
        $pathString = trim( $this->attribute( 'path_string' ), '/' );

        // during publishing, a temporary path is generated. The update query shouldn't be executed as it doesn't affect anything
        if ( $pathString == 'TEMPPATH' )
            return;
        $pathArray = explode( '/', $pathString );

        if ( count( $pathArray ) > 0 )
        {
            $db = eZDB::instance();
            $db->query( 'UPDATE ezcontentobject_tree SET modified_subnode=' . time() .
                        ' WHERE ' . $db->generateSQLINStatement( $pathArray, 'node_id', false, true, 'int' ) );
        }
    }

    /*!
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
     */
    function store( $fieldFilters = null )
    {
        self::$FetchBatchEpoch++;
        $db = eZDB::instance();

        $db->begin();
        try
        {
            try
            {
                parent::store( $fieldFilters );
                $this->updateAndStoreModified();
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

    /**
     * Returns the eZContentObject associated to this node
     *
     * @return eZContentObject
     */
    function object()
    {
        if ( $this->hasContentObject() )
        {
            return $this->ContentObject;
        }
        $contentobject_id = $this->attribute( 'contentobject_id' );
        $obj = eZContentObject::fetch( $contentobject_id );
        if ( $this->CurrentLanguage )
        {
            $obj->setCurrentLanguage( $this->CurrentLanguage );
        }
        $this->ContentObject = $obj;
        return $obj;
    }

    /**
     * Checks if the node's contentobject has already loaded
     *
     * @return bool
     */
    function hasContentObject()
    {
        if ( isset( $this->ContentObject ) && $this->ContentObject instanceof eZContentObject )
            return true;
        else
            return false;
    }

    /**
     * Sets the current content object for this node.
     *
     * @param eZContentObject $object
     */
    function setContentObject( $object )
    {
        $this->ContentObject = $object;
    }

    /**
     * Returns the creator of the version published in the node.
     *
     * @return eZContentObject
     */
    function creator()
    {
        $db = eZDB::instance();
        $query = "SELECT creator_id
                  FROM ezcontentobject_version
                  WHERE
                        contentobject_id = '$this->ContentObjectID' AND
                        version = '$this->ContentObjectVersion' ";

        $creatorArray = $db->arrayQuery( $query );
        return eZContentObject::fetch( $creatorArray[0]['creator_id'] );
    }

    /**
     * Returns the eZContentObjectVersionObject of the current node
     *
     * @param bool $asObject
     * @return eZContentObjectVersion|array|bool
     */
    function contentObjectVersionObject( $asObject = true )
    {
        $version = eZContentObjectVersion::fetchVersion( $this->ContentObjectVersion, $this->ContentObjectID, $asObject );
        if ( $this->CurrentLanguage != false )
        {
            $version->CurrentLanguage = $this->CurrentLanguage;
        }
        return $version;
    }

    /**
     * Returns the node's url alias
     *
     * @return string
     */
    function urlAlias()
    {
        $useURLAlias =& $GLOBALS['eZContentObjectTreeNodeUseURLAlias'];
        $ini = eZINI::instance();
        $cleanURL = '';
        if ( !isset( $useURLAlias ) )
        {
            $useURLAlias = $ini->variable( 'URLTranslator', 'Translation' ) == 'enabled';
        }
        if ( $useURLAlias )
        {
            $path = $this->pathWithNames();
            if ( $ini->hasVariable( 'SiteAccessSettings', 'PathPrefix' ) &&
                 $ini->variable( 'SiteAccessSettings', 'PathPrefix' ) != '' )
            {
                $prepend = $ini->variable( 'SiteAccessSettings', 'PathPrefix' );
                $pathIdenStr = substr( $prepend, strlen( $prepend ) -1 ) == '/'
                                ? $path . '/'
                                : $path;
                if ( strncasecmp( $pathIdenStr, $prepend, strlen( $prepend ) ) == 0 )
                    $cleanURL = eZURLAliasML::cleanURL( substr( $path, strlen( $prepend ) ) );
                else
                    $cleanURL = eZURLAliasML::cleanURL( $path );
            }
            else
            {
                $cleanURL = eZURLAliasML::cleanURL( $path );
            }
        }
        else
        {
            $cleanURL = eZURLAliasML::cleanURL( 'content/view/full/' . $this->NodeID );
        }

        return $cleanURL;
    }

    /**
     * Returns the node's full url (/content/view/full/...)
     *
     * @return string
     */
    function url()
    {
        $ini = eZINI::instance();
        if ( $ini->variable( 'URLTranslator', 'Translation' ) == 'enabled' )
        {
            return $this->urlAlias();
        }
        return 'content/view/full/' . $this->NodeID;
    }

    /**
     * Returns the node's class identifier
     *
     * @return string|bool|string|null
     */
    public function classIdentifier()
    {
        if ( $this->ClassIdentifier === null )
        {
            $object = $this->object();
            $this->ClassIdentifier = $object->contentClassIdentifier();
        }

        return $this->ClassIdentifier;
    }

    /**
     * Returns the node's class name
     *
     * @return string|null
     */
    public function className()
    {
        if ( $this->ClassName === null )
        {
            $object = $this->object();
            $class = $object->contentClass();
            $this->ClassName = $class->attribute( 'name' );
        }

        return $this->ClassName;
    }

    /**
     * Returns 1 if the node's class is a container class, 0 otherwise
     *
     * @return int|null
     */
    public function classIsContainer()
    {
        if ( $this->ClassIsContainer === null )
        {
            $object = $this->object();
            $class = $object->contentClass();
            $this->ClassIsContainer = $class->attribute( 'is_container' );
        }
        return $this->ClassIsContainer;
    }

    /**
     * Returns combined string representation of both "is_hidden" and "is_invisible" attributes
     *
     * @todo This method probably should be removed in the future.
     * @return string
     */
    function hiddenInvisibleString()
    {
        return ( $this->IsHidden ? 'H' : '-' ) . '/' . ( $this->IsInvisible ? 'X' : '-' );
    }

    /**
     * Returns combined string representation of both "is_hidden" and "is_invisible" attributes
     * Used in the limitation handling templates.
     *
     * @return string
     */
    function hiddenStatusString()
    {
        if( $this->IsHidden )
        {
            return ezpI18n::tr( 'kernel/content', 'Hidden' );
        }
        else if( $this->IsInvisible )
        {
            return ezpI18n::tr( 'kernel/content', 'Hidden by superior' );
        }
        return ezpI18n::tr( 'kernel/content', 'Visible' );
    }

    /**
     * Hide a subtree
     *
     * Hide algorithm:
     * if ( root node of the subtree is visible )
     * {
     *     1) Mark root node as hidden and invisible
     *     2) Recursively mark child nodes as invisible except for ones which have been previously marked as invisible
     * }
     * else
     * {
     *     Mark root node as hidden
     * }
     *
     * In some cases we don't want to touch the root node when (un)hiding a subtree, for example
     * after content/move or content/copy.
     * That's why $modifyRootNode argument is used.
     *
     * Transaction unsafe. If you call several transaction unsafe methods you must enclose the calls within
     * a db transaction; thus within db->begin and db->commit.
     *
     * @param eZContentObjectTreeNode $node Root node of the subtree
     * @param bool $modifyRootNode Whether to modify the root node (true/false)
     */
    static function hideSubTree( eZContentObjectTreeNode $node, $modifyRootNode = true )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        self::$FetchBatchEpoch++;
        $nodeID = $node->attribute( 'node_id' );
        $time = time();
        $db = eZDB::instance();

        // Who hides which subtree (doc/eng-us/bc/6.0/audit.md, content.node.hide)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'content.node.hide', function () use ( $node, $modifyRootNode ) {
                return array( 'object' => expAuditHook::node( $node ),
                              'before' => array( 'hidden' => (bool)$node->attribute( 'is_hidden' ), 'invisible' => (bool)$node->attribute( 'is_invisible' ) ),
                              'after' => array( 'hidden' => $modifyRootNode ? true : (bool)$node->attribute( 'is_hidden' ), 'invisible' => true ) );
            } );
        // the GraphQL event journal (webhooks, subscriptions): the node hidden itself, not a subtree's update
        if ( $modifyRootNode && class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::hidden( $node, true );

        $db->begin();
        try
        {
            try
            {

                if ( !$node->attribute( 'is_invisible' ) ) // if root node is visible
                {
                    // 1) Mark root node as hidden and invisible.
                    if ( $modifyRootNode )
                        $db->query( "UPDATE ezcontentobject_tree SET is_hidden=1, is_invisible=1, modified_subnode=$time WHERE node_id=$nodeID" );

                    // 2) Recursively mark child nodes as invisible, except for ones which have been previously marked as invisible.
                    $nodePath = $node->attribute( 'path_string' );
                    $db->query( "UPDATE ezcontentobject_tree SET is_invisible=1, modified_subnode=$time WHERE is_invisible=0 AND path_string LIKE '$nodePath%'" );
                }
                else
                {
                    // Mark root node as hidden
                    if ( $modifyRootNode )
                        $db->query( "UPDATE ezcontentobject_tree SET is_hidden=1, modified_subnode=$time WHERE node_id=$nodeID" );
                }

                $node->updateAndStoreModified();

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

        eZContentObjectTreeNode::clearViewCacheForSubtree( $node, $modifyRootNode );
    }

    /**
     * Unhide a subtree
     *
     * Unhide algorithm:
     * if ( parent node is visible )
     * {
     *     1) Mark root node as not hidden and visible.
     *     2) Recursively mark child nodes as visible (except for nodes previosly marked as hidden, and all their children).
     * }
     * else
     * {
     *     Mark root node as not hidden.
     * }
     *
     * Transaction unsafe. If you call several transaction unsafe methods you must enclose
     * the calls within a db transaction; thus within db->begin and db->commit.
     *
     * @param eZContentObjectTreeNode $node Root node of the subtree
     * @param bool $modifyRootNode Whether to modify the root node (true/false)
     */
    static function unhideSubTree( eZContentObjectTreeNode $node, $modifyRootNode = true )
    {
        // a write path: the rows kept for the request are read again (expRequestObjectCache)
        expRequestObjectCache::clear();
        self::$FetchBatchEpoch++;
        $nodeID = $node->attribute( 'node_id' );
        $nodePath = $node->attribute( 'path_string' );
        $nodeInvisible = $node->attribute( 'is_invisible' );
        $parentNode = $node->attribute( 'parent' );
        if ( !$parentNode instanceof eZContentObjectTreeNode )
        {
            eZDebug::writeError( "Parent of Node #$nodeID doesn't exist or inaccesible.", __METHOD__ );
            return;
        }

        $time = time();

        // Who reveals which subtree (doc/eng-us/bc/6.0/audit.md, content.node.reveal)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'content.node.reveal', function () use ( $node, $parentNode, $modifyRootNode ) {
                return array( 'object' => expAuditHook::node( $node ),
                              'before' => array( 'hidden' => (bool)$node->attribute( 'is_hidden' ), 'invisible' => (bool)$node->attribute( 'is_invisible' ) ),
                              'after' => array( 'hidden' => $modifyRootNode ? false : (bool)$node->attribute( 'is_hidden' ),
                                                'invisible' => (bool)$parentNode->attribute( 'is_invisible' ) ) );
            } );
        if ( $modifyRootNode && class_exists( 'expGraphQLEventListener' ) )
            expGraphQLEventListener::hidden( $node, false );

        $db = eZDB::instance();

        $db->begin();
        try
        {
            try
            {

                if ( ! $parentNode->attribute( 'is_invisible' ) ) // if parent node is visible
                {
                    // 1) Mark root node as not hidden and visible.
                    if ( $modifyRootNode )
                        $db->query( "UPDATE ezcontentobject_tree SET is_invisible=0, is_hidden=0, modified_subnode=$time WHERE node_id=$nodeID" );

                    // 2) Recursively mark child nodes as visible (except for nodes previosly marked as hidden, and all their children).

                    // 2.1) $hiddenChildren = Fetch all hidden children for the root node
                    $hiddenChildren = $db->arrayQuery( "SELECT path_string FROM ezcontentobject_tree " .
                                                        "WHERE node_id <> $nodeID AND is_hidden=1 AND path_string LIKE '$nodePath%'" );
                    $skipSubtreesString = '';
                    foreach ( $hiddenChildren as $i )
                        $skipSubtreesString .= " AND path_string NOT LIKE '" . $i['path_string'] . "%'";

                    // 2.2) Mark those children as visible which are not under nodes in $hiddenChildren
                    $db->query( "UPDATE ezcontentobject_tree SET is_invisible=0, modified_subnode=$time WHERE path_string LIKE '$nodePath%' $skipSubtreesString" );
                }
                else
                {
                    // Mark root node as not hidden.
                    if ( $modifyRootNode )
                        $db->query( "UPDATE ezcontentobject_tree SET is_hidden=0, modified_subnode=$time WHERE node_id=$nodeID" );
                }

                $node->updateAndStoreModified();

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

        eZContentObjectTreeNode::clearViewCacheForSubtree( $node, $modifyRootNode );
    }

    /**
     * Depending on the new parent node visibility, recompute "is_invisible" attribute for the given node and
     * its children. (used after content/move or content/copy)
     *
     * @param eZContentObjectTreeNode $node
     * @param eZContentObjectTreeNode $parentNode
     * @param bool $recursive
     */
    static function updateNodeVisibility( $node, $parentNode, $recursive = true )
    {
        self::$FetchBatchEpoch++;
        if ( !$node )
        {
            eZDebug::writeWarning( 'No such node to update visibility for.' );
            return;
        }

        if ( !$parentNode )
        {
            eZDebug::writeWarning( 'No parent node found when updating node visibility' );
            return;
        }

        if ( $node->attribute( 'is_hidden' ) == 0 &&
             $parentNode->attribute( 'is_invisible' ) != $node->attribute( 'is_invisible' ) )
        {
            $parentNodeIsVisible = $parentNode->attribute( 'is_invisible' );
            $nodeID                 = $node->attribute( 'node_id' );
            $db                     = eZDB::instance();
            $db->begin();
            try
            {
                try
                {
                    $db->query( "UPDATE ezcontentobject_tree SET is_invisible=$parentNodeIsVisible WHERE node_id=$nodeID" );

                    if ( $recursive )
                    {
                        // update visibility for children of the node
                        if( $parentNodeIsVisible )
                            eZContentObjectTreeNode::hideSubTree( $node, $modifyRootNode = false );
                        else
                            eZContentObjectTreeNode::unhideSubTree( $node, $modifyRootNode = false );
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

    /**
     * Clears the view cache for a subtree
     *
     * @param eZContentObjectTreeNode $node
     * @param bool $clearForRootNode
     * @return bool
     */
    static function clearViewCacheForSubtree( eZContentObjectTreeNode $node, $clearForRootNode = true )
    {
        // Max nodes to fetch at a time
        static $limit = 200;

        if ( $clearForRootNode )
        {
            $objectID = $node->attribute( 'contentobject_id' );
            eZContentCacheManager::clearContentCacheIfNeeded( $objectID );
        }

        $offset = 0;
        $params = array( 'AsObject' => false,
                         'Depth' => false,
                         'Limitation' => array() ); // Empty array means no permission checking
        $subtreeCount = $node->subTreeCount( $params );
        while ( $offset < $subtreeCount )
        {
            $params['Offset'] = $offset;
            $params['Limit'] = $limit;

            $subtreeChunk = $node->subTree( $params );
            $nNodesInChunk = count( $subtreeChunk );
            $offset += $nNodesInChunk;
            if ( $nNodesInChunk == 0 )
                break;

            $objectIDList = array();
            foreach ( $subtreeChunk as $curNode )
                $objectIDList[] = $curNode['id'];
            unset( $subtreeChunk );

            eZContentCacheManager::clearContentCacheIfNeeded( array_unique( $objectIDList ) );
        }

        return true;
    }

    /**
     * Given an $objectID, sets the node's object to the version specified by $newVersion
     *
     * @param int $objectID
     * @param int $newVersion
     */
    static function setVersionByObjectID( $objectID, $newVersion )
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            // An UPDATE that matches no row is a no-op, so this must not
            // upsert: upserting invented a node_id-less document for every
            // object whose tree row did not exist yet, and one remote id then
            // matched three documents. The SQL below also updates every node
            // of the object, not just one of them.
            $db->mongoUpdateMany( 'ezcontentobject_tree',
                array( 'contentobject_id' => (int)$objectID ),
                array( '$set' => array( 'contentobject_version' => (int)$newVersion ) ) );
            return;
        }
        $db->query( "UPDATE ezcontentobject_tree SET contentobject_version='$newVersion' WHERE contentobject_id='$objectID'" );
    }

    /**
     * Returns the node's current language
     *
     * @return string
     */
    function currentLanguage()
    {
        return $this->CurrentLanguage;
    }

    /**
     * Sets the current node's language to $languageCode
     *
     * @param string $languageCode
     */
    function setCurrentLanguage( $languageCode )
    {
        $this->CurrentLanguage = $languageCode;
        if ( $this->hasContentObject() )
        {
            $this->ContentObject->setCurrentLanguage( $languageCode );
        }
        $this->Name = null;
    }

    /**
     * @return array
     */
    static function parentDepthLimitationList()
    {
        $maxLevel = 0;
        $ini = eZINI::instance();
        if ( $ini->hasVariable( 'RoleSettings', 'MaxParentDepthLimitation' ) )
            $maxLevel = $ini->variable( 'RoleSettings', 'MaxParentDepthLimitation' );

        $depthArray = array();
        for ( $i = 1; $i <= $maxLevel; $i++ )
        {
            $depthArray[] = array( 'name' => $i, 'id' => $i );
        }

        return $depthArray;
    }

    /**
     * Returns available classes as Js array.
     * Checks if the node is container, if yes emptyStr will be returned.
     *
     * @return string
     */
    function availableClassesJsArray()
    {
        return eZContentObjectTreeNode::availableClassListJsArray( array( 'node' => $this ) );
    }

    /**
     * Returns available classes as Js array.
     * Checks for ini settings.
     *
     * @param array|bool $parameters
     * @return string
     */
    static function availableClassListJsArray( $parameters = false )
    {
        $iniMenu = eZINI::instance( 'contentstructuremenu.ini' );
        $falseValue = "''";

        if ( $iniMenu->hasVariable( 'TreeMenu', 'CreateHereMenu' ) )
        {
            $createHereMenu = $iniMenu->variable( 'TreeMenu', 'CreateHereMenu' );
        }
        else
        {
            $createHereMenu = 'simplified';
        }

        if ( $createHereMenu != 'simplified' and $createHereMenu != 'full' )
            return $falseValue;

        $ini = eZINI::instance( 'content.ini' );
        list( $usersClassGroupID, $setupClassGroupID ) = $ini->variableMulti( 'ClassGroupIDs', array( 'Users', 'Setup' ) );
        $userRootNode = $ini->variable( 'NodeSettings', 'UserRootNode' );
        $groupIDs = false;
        $filterType = 'include';

        if ( !is_array( $parameters ) )
            return $falseValue;

        $node = isset( $parameters['node'] ) ? $parameters['node'] : false;
        if ( is_object( $node ) )
        {
            if ( $createHereMenu == 'full' and !$node->canCreate() )
                return $falseValue;

            $obj = $node->object();
            $contentClass = $obj->attribute( 'content_class' );
            if ( !$contentClass->attribute( 'is_container' ) )
            {
                return $falseValue;
            }

            $pathArray = $node->pathArray();
        }
        else
        {
            // If current object is not container we should not return class list, should not display "create here" menu.
            if ( isset( $parameters['is_container'] ) and !$parameters['is_container'] )
                return $falseValue;

            // Check if current user can create under this node
            if ( $createHereMenu == 'full' and isset( $parameters['node_id'] ) )
            {
                $node = eZContentObjectTreeNode::fetch( $parameters['node_id'] );
                if ( is_object( $node ) and !$node->canCreate() )
                    return $falseValue;
            }
            $pathString = isset( $parameters['path_string'] ) ? $parameters['path_string'] : false;
            if ( !$pathString )
                return $falseValue;

            $pathItems = explode( '/', (string)$pathString );
            $pathArray = array();
            foreach ( $pathItems as $pathItem )
            {
                if ( $pathItem != '' )
                    $pathArray[] = (int) $pathItem;
            }
        }

        if ( in_array( $userRootNode, $pathArray ) )
        {
            $groupIDs = array( $usersClassGroupID );
        }
        else
        {
            $groupIDs = array( $usersClassGroupID, $setupClassGroupID );
            $filterType = 'exclude';
        }

        if ( $createHereMenu == 'simplified' )
        {
            $classes = eZContentClass::fetchAllClasses( false, $filterType == 'include', $groupIDs );
            return eZContentObjectTreeNode::getClassesJsArray( false, $filterType == 'include', $groupIDs, false, $classes );
        }

        return eZContentObjectTreeNode::getClassesJsArray( $node, $filterType == 'include', $groupIDs );
    }

    /**
     * Returns available classes as a JSON string
     *
     * @param eZContentObjectTreeNode|bool $node
     * @param array|bool $includeFilter
     * @param array|bool $groupList
     * @param int|bool $fetchID
     * @param array|bool $classes
     * @return string
     */
    static function getClassesJsArray( $node = false, $includeFilter = true, $groupList = false, $fetchID = false, $classes = false )
    {
        $falseValue = "''";
        // If $classes is false we should check $node and fetch class list
        if ( $classes === false )
        {
            // If $node is object we should fetch available classes from node, from ezcontentclass otherwise
            $classes = ( $node instanceOf eZContentObjectTreeNode )
                        ? $node->canCreateClassList( false, $includeFilter, $groupList, $fetchID )
                        : eZContentClass::canInstantiateClassList( false, $includeFilter, $groupList, $fetchID );
        }
        if ( !is_array( $classes ) )
            return $falseValue;

        // Create javascript array
        $classList = array();
        foreach ( $classes as $class )
        {
            if ( $class instanceOf eZContentClass )
            {
                $classID = $class->attribute( 'id' );
                $className = $class->attribute( 'name' );
            }
            elseif ( is_array( $class ) )
            {
                $classID = $class['id'];
                $className = $class['name'] ?? '';
            }
            $classList[] = array(
                'classID' => (int) $classID,
                'name'    => $className
            );
        }

        if ( $classList )
            return json_encode( $classList );

        return $falseValue;
    }


    /**
     * Figure out if a node can be sent to trash or if it should be directly deleted as objects
     * containing ezuser attributes can not be sent to trash.
     *
     * @return bool true if it can go to trash, false if it should be deleted
     */
    public function isNodeTrashAllowed()
    {
        $userClassIDArray = eZUser::contentClassIDs();

        $class = $this->attribute( 'object' )->attribute( 'content_class' );

        // If current object has ezuser attributes, it can't be sent to trash
        if ( in_array( $class->attribute( 'id' ), $userClassIDArray ) )
        {
            return false;
        }

        // Checking for children using classes with ezuser attribute. Using == because subTreecount returns strings
        return $this->subTreeCount(
                    array(
                        'Limitation' => array(),
                        'SortBy' => array( 'path' , false ),
                        'IgnoreVisibility' => true,
                        'ClassFilterType' => 'include',
                        'ClassFilterArray' => $userClassIDArray,
                        'AsObject' => false
                    )
                ) == 0 ;
    }

    /**
     * Returns an array of Object IDs inside node subtree or null when empty.
     * @param $node
     * @return array|null
     */
    static function getObjectIdsInNodeSubTree($node)
    {
        $db = eZDB::instance();
        $nodePath =  $node->attribute( 'path_string' );
        $pathString = " path_string like '$nodePath%' AND ";

        $objectIDArray = $db->arrayQuery( "SELECT
                                           ezcontentobject.id
                                    FROM
                                           ezcontentobject_tree, ezcontentobject
                                    WHERE
                                          $pathString
                                          ezcontentobject_tree.contentobject_id=ezcontentobject.id AND
                                          ezcontentobject_tree.main_node_id=ezcontentobject_tree.node_id" );

        if ( !$objectIDArray )
            return null;

        $objectSimpleIDArray = array();

        foreach ( $objectIDArray as $objectID )
        {
            $objectSimpleIDArray[] = $objectID['id'];
        }

        return $objectSimpleIDArray;
    }

    /**
     * The objects a section assignment at $node changes, by scope (eZSection::SCOPE_*):
     *  - SCOPE_SUBTREE: the objects whose main location is in the subtree of $node (getObjectIdsInNodeSubTree());
     *  - SCOPE_OBJECT: the object of $node;
     *  - SCOPE_INHERITED: as SCOPE_SUBTREE, without the locations below $node whose object is not in $oldSectionID
     *    (false: the section of the object of $node) and without everything below them.
     *
     * @param eZContentObjectTreeNode $node
     * @param string $scope
     * @param int|false $oldSectionID
     * @return int[]|null the object IDs, null when there is none or $scope is not known
     * @throws RuntimeException SCOPE_INHERITED only: when the database could not be read
     */
    static function sectionAssignmentObjectIDs( $node, $scope = eZSection::SCOPE_SUBTREE, $oldSectionID = false )
    {
        switch ( $scope )
        {
            case eZSection::SCOPE_SUBTREE:
                return eZContentObjectTreeNode::getObjectIdsInNodeSubTree( $node );

            case eZSection::SCOPE_OBJECT:
                return array( (int)$node->attribute( 'contentobject_id' ) );

            case eZSection::SCOPE_INHERITED:
                $db = eZDB::instance();
                $nodePath = $db->escapeString( $node->attribute( 'path_string' ) );
                $boundaries = eZContentObjectTreeNode::sectionBoundaryPaths( $node, $oldSectionID );
                $objectIDArray = array();
                $rows = $db->arrayQuery( "SELECT ezcontentobject_tree.path_string, ezcontentobject.id
                                            FROM ezcontentobject_tree, ezcontentobject
                                            WHERE ezcontentobject_tree.path_string LIKE '$nodePath%' AND
                                                  ezcontentobject_tree.contentobject_id=ezcontentobject.id AND
                                                  ezcontentobject_tree.main_node_id=ezcontentobject_tree.node_id" );
                if ( !is_array( $rows ) )
                    throw new RuntimeException( 'Could not read which objects are below node ' . (int)$node->attribute( 'node_id' ) );
                foreach ( $rows as $row )
                {
                    if ( !eZContentObjectTreeNode::pathIsInAny( $row['path_string'], $boundaries ) )
                        $objectIDArray[] = (int)$row['id'];
                }
                return $objectIDArray ? $objectIDArray : null;
        }

        eZDebug::writeError( "Unknown section assignment scope <" . ( is_scalar( $scope ) ? $scope : gettype( $scope ) ) . ">.", __METHOD__ );
        return null;
    }

    /**
     * The top-most locations below $node whose object is not in $sectionID: where a section assignment with
     * eZSection::SCOPE_INHERITED stops.
     *
     * @param eZContentObjectTreeNode $node
     * @param int|false $sectionID false: the section of the object of $node
     * @return array path strings as keys (values true), for pathIsInAny()
     * @throws RuntimeException when they could not be read: without them every location below $node would change
     */
    static function sectionBoundaryPaths( $node, $sectionID = false )
    {
        if ( $sectionID === false )
        {
            $object = $node->object();
            $sectionID = $object ? $object->attribute( 'section_id' ) : 0;
        }
        $sectionID = (int)$sectionID;
        $nodeID = (int)$node->attribute( 'node_id' );
        $db = eZDB::instance();
        $nodePath = $db->escapeString( $node->attribute( 'path_string' ) );

        // by depth: a location's parents come before it, so only the top-most of each branch is kept
        $boundaries = array();
        $rows = $db->arrayQuery( "SELECT ezcontentobject_tree.path_string
                                    FROM ezcontentobject_tree, ezcontentobject
                                    WHERE ezcontentobject_tree.path_string LIKE '$nodePath%' AND
                                          ezcontentobject_tree.node_id <> $nodeID AND
                                          ezcontentobject_tree.contentobject_id=ezcontentobject.id AND
                                          ezcontentobject.section_id <> $sectionID
                                    ORDER BY ezcontentobject_tree.depth" );
        if ( !is_array( $rows ) )
            throw new RuntimeException( "Could not read which locations below node $nodeID are in another section" );
        foreach ( $rows as $row )
        {
            if ( !eZContentObjectTreeNode::pathIsInAny( $row['path_string'], $boundaries ) )
                $boundaries[$row['path_string']] = true;
        }
        return $boundaries;
    }

    /**
     * @param string $pathString a location's path string, e.g. "/1/2/42/"
     * @param array $pathStrings path strings as keys
     * @return bool true when the location is one of $pathStrings or below one of them
     */
    static function pathIsInAny( $pathString, array $pathStrings )
    {
        if ( !$pathStrings )
            return false;
        $prefix = '/';
        foreach ( explode( '/', trim( $pathString, '/' ) ) as $id )
        {
            $prefix .= $id . '/';
            if ( isset( $pathStrings[$prefix] ) )
                return true;
        }
        return false;
    }

    /**
     * @var string|bool The current language for the node
     */
    public $CurrentLanguage = false;

    /**
     * @var string The name of the curent node
     */
    public $Name;

    /**
     * @var string|null The class identifier of the current node
     */
    public $ClassIdentifier = null;

    /**
     * @var string|null The class name of the current node
     */
    public $ClassName = null;

    public $ContentObject;
    public $Permissions;

    /**
     * @var int|null Whether the node's class is a container (1) or not (0)
     */
    protected $ClassIsContainer = null;

    /**
     * @var stdClass|null The nodes fetched together with this one (makeObjectsArray()): their ids, paths and
     *      languages, so that the first url_alias or children_count asked of any of them is read for all of them in
     *      one go (eZURLAliasML::primePathLists(), one grouped count) instead of one or two queries per node. Plain
     *      data, no node references.
     */
    protected $FetchBatch = null;

    /**
     * @var int Raised by every change to the tree made through this class (store, move, removal, visibility): the
     *      children counts a fetch batch read before it are not used any more.
     */
    public static $FetchBatchEpoch = 0;

    /**
     * Reads the URL aliases of the nodes fetched together with this one at once, the first time one of them is asked
     * for its path; once per batch. The paths land in eZURLAliasML's per-request memo, so pathWithNames() then finds
     * them there; a node whose language changed in between simply misses the memo and is read as before.
     */
    protected function primeURLAliasBatch()
    {
        $batch = $this->FetchBatch;
        if ( $batch === null || $batch->primed )
            return;
        $batch->primed = true;
        if ( count( $batch->lists ) > 1 )
            eZURLAliasML::primePathLists( $batch->lists );
    }

    /**
     * The number of children of this node, read for every node of its fetch batch in one grouped query the first time
     * one of them is asked (the same conditions as subTreeCount() with Depth 1, each node counted on its own); null
     * when that is not possible here (no batch, a change to the tree since, a database without the grouped count).
     *
     * @param bool $checkPolicies
     * @return int|string|null
     */
    protected function batchedChildrenCount( $checkPolicies )
    {
        $batch = $this->FetchBatch;
        if ( $batch === null || count( $batch->nodeIDs ) < 2 || $batch->epoch !== self::$FetchBatchEpoch )
            return null;
        $key = $checkPolicies ? 'policies' : 'all';
        if ( !array_key_exists( $key, $batch->childCounts ) )
        {
            $params = array( 'Depth' => 1, 'DepthOperator' => 'eq', 'GroupByParent' => true );
            if ( !$checkPolicies )
                $params['Limitation'] = array();
            $counts = self::subTreeCountByNodeID( $params, $batch->nodeIDs );
            $batch->childCounts[$key] = is_array( $counts ) ? $counts : false;
        }
        if ( $batch->childCounts[$key] === false )
            return null;
        $nodeID = (int)$this->attribute( 'node_id' );
        return isset( $batch->childCounts[$key][$nodeID] ) ? $batch->childCounts[$key][$nodeID] : 0;
    }
}

?>
