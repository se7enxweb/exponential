<?php
/**
 * The set users (doc/eng-us/headless/users.md): the directory of user accounts for administrators, read only, as the
 * page user/hygiene ("Check user accounts") lists them: list with its filters, search, order and paging; one account;
 * the user groups.
 *
 *   GET /api/content/v1/users            usersList     accounts with state, last sign-in, groups and roles
 *   GET /api/content/v1/users/groups     usersGroups   the user groups with their members and roles
 *   GET /api/content/v1/users/{id}       usersGet      one account with its role assignments and profile fields
 *
 * The list is the page's own (expUserHygiene: the same SQL, filters, orders and states), so the page and the API never
 * disagree. Like the page, it is for the function user/hygiene only, never a public request, and it is not narrowed by
 * content/read: whoever holds user/hygiene sees the login and name of every account. E-mail addresses are answered,
 * searched, ordered and compared only for a requester who may assign roles (role/assign), as on the page.
 *
 * Never answered: a password or its hash, the hash type, an account key, a session or a passkey. The profile fields of
 * users.get go through the field rule of the API (expApiOperationCall::showsField(), never ezuser or ezpassword), and
 * only when the requester may read the account's object (content/read).
 *
 * Nothing changes an account here: disable, enable and unlock stay on the page, after its confirmation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiUserOperations implements expApiOperationProvider
{
    /** The orders of usersList => the order of expUserHygiene::SORTS */
    const SORTS = array( 'name' => 'name', 'login' => 'login', 'email' => 'email', 'lastLogin' => 'last_visit', 'loginCount' => 'login_count', 'id' => 'id' );

    /** The filters of usersList: those of the page and the console's enabled and unactivated */
    const FILTERS = array( 'all', 'enabled', 'disabled', 'unactivated', 'locked', 'never', 'inactive', 'orphaned', 'duplicate_login', 'duplicate_email' );

    /** The states an account can have (expUserHygiene::states()) */
    const STATES = array( 'active', 'disabled', 'unactivated', 'locked', 'no_object', 'draft_only', 'no_location', 'never' );

    /** Datatypes never answered, whatever graphql.ini says: the account, a password, the two-factor setup */
    const NEVER_DATATYPES = array( 'ezuser', 'ezpassword', 'sevenxauthentication2fa' );

    public function set()
    {
        return 'users';
    }

    public function description()
    {
        return 'The directory of user accounts for administrators, read only: state, last sign-in, groups and roles, as the page Check user accounts lists them.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expUserHygiene' ) && class_exists( 'eZUser' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $nullableTime = array( 'type' => array( 'string', 'null' ), 'format' => 'date-time' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $summary = array(
            'id' => array( 'type' => 'integer', 'description' => 'The content object id of the account.' ),
            'login' => $string,
            'email' => array( 'type' => array( 'string', 'null' ), 'description' => 'Only for a requester who may assign roles (role/assign); null otherwise.' ),
            'name' => $string,
            'states' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'enum' => self::STATES ),
                               'description' => 'The most pressing first; active when none applies.' ),
            'enabled' => $bool,
            'unactivated' => array( 'type' => 'boolean', 'description' => 'Disabled and still waiting for its activation.' ),
            'locked' => array( 'type' => 'boolean', 'description' => 'More failed sign-ins than [UserSettings] MaxNumberOfFailedLogin allows.' ),
            'failedLoginAttempts' => $int,
            'loginCount' => $int,
            'lastLogin' => array( 'type' => array( 'string', 'null' ), 'format' => 'date-time', 'description' => 'The last sign-in or the last request after a longer pause; null: never.' ),
            'idleDays' => array( 'type' => array( 'integer', 'null' ), 'description' => 'Whole days since lastLogin; null: never.' ),
            'object' => array( 'type' => 'string', 'enum' => array( 'published', 'draft', 'none' ), 'description' => 'The state of the account\'s content object.' ),
            'mainNodeId' => $nullableInt,
            'groups' => array( 'type' => 'array', 'items' => $ref( 'UsersGroupRef' ), 'description' => 'The parents of its locations.' ),
            'roles' => array( 'type' => 'array', 'items' => $string, 'description' => 'The names of the roles assigned to it or to a group above it.' ),
            'sharedLogin' => array( 'type' => 'integer', 'description' => 'How many listed accounts have this login, in any case (1: only this one).' ),
            'sharedEmail' => array( 'type' => array( 'integer', 'null' ), 'description' => 'How many listed accounts have this address (1: only this one); null without role/assign.' ),
        );
        $summaryRequired = array_keys( $summary );
        $limitation = array( 'oneOf' => array( $ref( 'UsersLimitation' ), array( 'type' => 'null' ) ) );
        return array(
            'UsersGroupRef' => array( 'type' => 'object', 'required' => array( 'nodeId', 'name' ), 'properties' => array( 'nodeId' => $int, 'name' => $string ) ),
            'UsersSummary' => array( 'type' => 'object', 'required' => $summaryRequired, 'properties' => $summary ),
            'UsersList' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'emailShown', 'items' ),
                                  'properties' => array( 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                         'emailShown' => array( 'type' => 'boolean', 'description' => 'The requester sees e-mail addresses (role/assign).' ),
                                                         'items' => array( 'type' => 'array', 'items' => $ref( 'UsersSummary' ) ) ) ),
            'UsersLimitation' => array( 'type' => 'object', 'required' => array( 'identifier', 'value' ),
                                        'properties' => array( 'identifier' => array( 'type' => 'string', 'description' => 'Subtree or Section.' ), 'value' => $string ) ),
            'UsersRoleAssignment' => array( 'type' => 'object', 'required' => array( 'roleId', 'name', 'via', 'groupId', 'groupName', 'limitation' ),
                'properties' => array( 'roleId' => $int, 'name' => $string,
                                       'via' => array( 'type' => 'string', 'enum' => array( 'user', 'group' ), 'description' => 'Assigned to the account itself or to a group above it.' ),
                                       'groupId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The content object id of that group.' ),
                                       'groupName' => $nullableString, 'limitation' => $limitation ) ),
            'UsersField' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'datatype', 'value' ),
                                   'properties' => array( 'identifier' => $string, 'name' => $string, 'datatype' => $string, 'value' => $nullableString ) ),
            'UsersUser' => array( 'type' => 'object',
                'required' => array_merge( $summaryRequired, array( 'maxLogin', 'created', 'modified', 'roleAssignments', 'fields' ) ),
                'properties' => $summary + array(
                    'maxLogin' => array( 'type' => array( 'integer', 'null' ), 'description' => 'Simultaneous sign-ins allowed; null: no limit.' ),
                    'created' => $nullableTime, 'modified' => $nullableTime,
                    'roleAssignments' => array( 'type' => 'array', 'items' => $ref( 'UsersRoleAssignment' ) ),
                    'fields' => array( 'oneOf' => array( array( 'type' => 'array', 'items' => $ref( 'UsersField' ) ), array( 'type' => 'null' ) ),
                                       'description' => 'The profile fields the field rule of the API lets through; null when the requester may not read the object.' ) ) ),
            'UsersGroupRole' => array( 'type' => 'object', 'required' => array( 'roleId', 'name', 'limitation' ),
                                       'properties' => array( 'roleId' => $int, 'name' => $string, 'limitation' => $limitation ) ),
            'UsersGroup' => array( 'type' => 'object', 'required' => array( 'nodeId', 'objectId', 'name', 'parentNodeId', 'depth', 'memberCount', 'subgroupCount', 'roles' ),
                'properties' => array( 'nodeId' => $int, 'objectId' => $int, 'name' => $string, 'parentNodeId' => $int,
                                       'depth' => array( 'type' => 'integer', 'description' => 'Below the users root: 1 for its direct groups.' ),
                                       'memberCount' => array( 'type' => 'integer', 'description' => 'Accounts placed directly in the group.' ),
                                       'subgroupCount' => $int,
                                       'roles' => array( 'type' => 'array', 'items' => $ref( 'UsersGroupRole' ), 'description' => 'Roles assigned to the group itself.' ) ) ),
            'UsersGroups' => array( 'type' => 'object', 'required' => array( 'rootNodeId', 'items' ),
                                    'properties' => array( 'rootNodeId' => $int, 'items' => array( 'type' => 'array', 'items' => $ref( 'UsersGroup' ) ) ) ),
        );
    }

    public function operations()
    {
        $common = array( 'policy' => array( 'user', 'hygiene' ), 'internal' => true );
        return array(
            array( 'id' => 'users.list', 'http' => array( 'GET', '' ),
                   'summary' => 'The user accounts as the page Check user accounts lists them: filter, search, order and paging; state, last sign-in, groups and roles.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'filter' => array( 'type' => 'string', 'enum' => self::FILTERS, 'default' => 'all',
                                          'description' => 'duplicate_email only with role/assign; inactive uses days.' ),
                       'days' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => expUserHygiene::MAX_DAYS, 'default' => expUserHygiene::DEFAULT_DAYS,
                                        'description' => 'inactive: not seen for this many days.' ),
                       'groupNodeId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Only accounts placed below this group node.' ),
                       'q' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Text the login or name contains (also the address with role/assign).' ),
                       'sort' => array( 'type' => 'string', 'enum' => array_keys( self::SORTS ), 'default' => 'name', 'description' => 'email only with role/assign.' ),
                       'order' => array( 'type' => 'string', 'enum' => array( 'asc', 'desc' ), 'default' => 'asc' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UsersList' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 503 => array( 'unavailable' ) ),
                   'handler' => array( __CLASS__, 'listUsers' ) ) + $common,
            array( 'id' => 'users.groups', 'http' => array( 'GET', '/groups' ),
                   'summary' => 'The user groups below the users root, in tree order, with their members, subgroups and the roles assigned to each.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/UsersGroups' ),
                   'problems' => array( 403 => array( 'forbidden' ), 503 => array( 'unavailable' ) ), 'handler' => array( __CLASS__, 'groups' ) ) + $common,
            array( 'id' => 'users.get', 'http' => array( 'GET', '/{id}' ),
                   'summary' => 'One account: its state, sign-ins, groups, every role assignment with its limitation, and the profile fields the field rule lets through.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The content object id of the account.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/UsersUser' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 503 => array( 'unavailable' ) ),
                   'handler' => array( __CLASS__, 'get' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param int|false|null $timestamp
     * @return string|null ISO 8601 in UTC; null for none
     */
    public static function time( $timestamp )
    {
        return $timestamp === false || $timestamp === null || (int)$timestamp <= 0 ? null : gmdate( 'Y-m-d\TH:i:s\Z', (int)$timestamp );
    }

    /**
     * The filters of expUserHygiene for an input of usersList.
     *
     * @param array $input
     * @param bool $canSeeEmail
     * @return array the filters (with limit), or null when the input asks for what the requester may not use
     */
    public static function filters( array $input, $canSeeEmail )
    {
        $filter = isset( $input['filter'] ) ? (string)$input['filter'] : 'all';
        $sort = isset( $input['sort'] ) && isset( self::SORTS[$input['sort']] ) ? self::SORTS[$input['sort']] : 'name';
        if ( !$canSeeEmail && ( $filter === 'duplicate_email' || $sort === 'email' ) )
            return null;
        $filters = expUserHygiene::normaliseFilters( array( 'days' => isset( $input['days'] ) ? (string)(int)$input['days'] : '',
                                                            'group' => isset( $input['groupNodeId'] ) ? (string)(int)$input['groupNodeId'] : '',
                                                            'q' => isset( $input['q'] ) ? (string)$input['q'] : '', 'sort' => $sort,
                                                            'order' => isset( $input['order'] ) ? (string)$input['order'] : 'asc' ), $canSeeEmail );
        // the console's filters (enabled, unactivated) are not offered on the page, so set after the page's normalising
        $filters['filter'] = in_array( $filter, self::FILTERS, true ) ? $filter : 'all';
        $filters['limit'] = isset( $input['limit'] ) ? min( 100, max( 1, (int)$input['limit'] ) ) : 25;
        return $filters;
    }

    /**
     * An account of expUserHygiene::enrich() as UsersSummary.
     *
     * @param array $account
     * @param bool $canSeeEmail
     * @return array
     */
    public static function summary( array $account, $canSeeEmail )
    {
        $groups = array();
        foreach ( $account['groups'] as $group )
            $groups[] = array( 'nodeId' => (int)$group['node_id'], 'name' => (string)$group['name'] );
        return array(
            'id' => (int)$account['id'], 'login' => (string)$account['login'],
            'email' => $canSeeEmail && (string)$account['email'] !== '' ? (string)$account['email'] : null,
            'name' => (string)$account['name'], 'states' => array_values( (array)$account['states'] ),
            'enabled' => (bool)$account['enabled'], 'unactivated' => !empty( $account['unactivated'] ), 'locked' => !empty( $account['locked'] ),
            'failedLoginAttempts' => (int)$account['failed_attempts'], 'loginCount' => (int)$account['login_count'],
            'lastLogin' => self::time( $account['last_visit'] ),
            'idleDays' => $account['idle_days'] === false ? null : (int)$account['idle_days'],
            'object' => (string)$account['object'], 'mainNodeId' => (int)$account['node_id'] > 0 ? (int)$account['node_id'] : null,
            'groups' => $groups, 'roles' => array_values( array_map( 'strval', (array)$account['roles'] ) ),
            'sharedLogin' => (int)$account['shared_login'],
            'sharedEmail' => $canSeeEmail ? (int)$account['shared_email'] : null,
        );
    }

    /**
     * @param string $identifier the stored limit_identifier
     * @param string $value the stored limit_value
     * @return array|null UsersLimitation, null for none
     */
    public static function limitation( $identifier, $value )
    {
        $identifier = trim( (string)$identifier );
        return $identifier === '' ? null : array( 'identifier' => $identifier, 'value' => (string)$value );
    }

    /**
     * @param eZUser $user
     * @return bool the user may see, search, order and compare e-mail addresses (role/assign, as the page)
     */
    public static function canSeeEmail( $user )
    {
        $access = $user->hasAccessTo( 'role', 'assign' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    // ------------------------------------------------------------------ handlers

    public static function listUsers( array $input, expApiOperationCall $call )
    {
        $canSeeEmail = self::canSeeEmail( $call->user );
        $filters = self::filters( $input, $canSeeEmail );
        if ( $filters === null )
            throw new expApiProblem( 403, 'E-mail addresses are compared and ordered only for a requester who may assign roles (role/assign).' );
        $groupPath = null;
        if ( $filters['group'] > 0 )
        {
            $node = eZContentObjectTreeNode::fetch( $filters['group'] );
            $groupPath = $node instanceof eZContentObjectTreeNode ? expUserHygiene::normalisePath( $node->attribute( 'path_string' ) ) : null;
            if ( $groupPath === null )
                throw new expApiProblem( 404, 'There is no node ' . (int)$filters['group'] . '.' );
        }
        $hygiene = self::hygiene();
        $offset = isset( $input['offset'] ) ? max( 0, (int)$input['offset'] ) : 0;
        $items = array();
        foreach ( $hygiene->page( $filters, $canSeeEmail, $groupPath, $offset ) as $account )
            $items[] = self::summary( $account, $canSeeEmail );
        return array( 'total' => $hygiene->count( $filters, $canSeeEmail, $groupPath ), 'offset' => $offset, 'limit' => $filters['limit'],
                      'emailShown' => $canSeeEmail, 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $id = (int)$input['id'];
        $canSeeEmail = self::canSeeEmail( $call->user );
        $filters = self::filters( array( 'limit' => 1 ), $canSeeEmail );
        $filters['ids'] = array( $id );
        $accounts = self::hygiene()->page( $filters, $canSeeEmail, null, 0 );
        if ( !$accounts )
            throw new expApiProblem( 404, 'There is no account ' . $id . '.' );
        $account = self::summary( $accounts[0], $canSeeEmail );

        $db = eZDB::instance();
        $setting = $db->arrayQuery( 'SELECT max_login FROM ezuser_setting WHERE user_id = ' . $id );
        $maxLogin = isset( $setting[0]['max_login'] ) && (int)$setting[0]['max_login'] > 0 ? (int)$setting[0]['max_login'] : null;

        $object = eZContentObject::fetch( $id );
        $fields = null;
        if ( $object instanceof eZContentObject && $object->canRead() )
        {
            $class = (string)$object->attribute( 'class_identifier' );
            $fields = array();
            foreach ( (array)$object->attribute( 'data_map' ) as $identifier => $attribute )
            {
                $datatype = (string)$attribute->attribute( 'data_type_string' );
                // the field rule of the API (graphql.ini), and never the account, a password or the two-factor setup
                if ( in_array( $datatype, self::NEVER_DATATYPES, true ) || !$call->showsField( $attribute, $class ) )
                    continue;
                $fields[] = array( 'identifier' => (string)$identifier, 'name' => (string)$attribute->contentClassAttributeName(), 'datatype' => $datatype,
                                   'value' => $attribute->attribute( 'has_content' ) ? (string)$attribute->toString() : null );
            }
            $call->addTags( array( 'exp-content-' . $id ) );
        }

        return $account + array(
            'maxLogin' => $maxLogin,
            'created' => $object instanceof eZContentObject ? self::time( $object->attribute( 'published' ) ) : null,
            'modified' => $object instanceof eZContentObject ? self::time( $object->attribute( 'modified' ) ) : null,
            'roleAssignments' => self::roleAssignments( $id ),
            'fields' => $fields,
        );
    }

    public static function groups( array $input, expApiOperationCall $call )
    {
        if ( self::hygieneOrNull() === null )
            throw new expApiProblem( 503, 'The user groups are read with SQL, which this database does not offer.' );
        $db = eZDB::instance();
        $rootId = (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'UserRootNode' );
        $root = eZContentObjectTreeNode::fetch( $rootId );
        $rootPath = $root instanceof eZContentObjectTreeNode ? expUserHygiene::normalisePath( $root->attribute( 'path_string' ) ) : null;
        if ( $rootPath === null )
            return array( 'rootNodeId' => $rootId, 'items' => array() );
        $classIds = array_values( array_unique( array_filter( array_map( 'intval', self::groupClassIds() ) ) ) );
        $rows = $db->arrayQuery( 'SELECT t.node_id, t.parent_node_id, t.depth, t.contentobject_id, o.name FROM ezcontentobject_tree t'
                                 . ' INNER JOIN ezcontentobject o ON o.id = t.contentobject_id'
                                 . " WHERE t.path_string LIKE '" . $db->escapeString( $rootPath ) . "%' AND t.node_id <> " . $rootId
                                 . ' AND o.status = ' . (int)eZContentObject::STATUS_PUBLISHED
                                 . ' AND o.contentclass_id IN ( ' . ( $classIds ? implode( ', ', $classIds ) : '0' ) . ' )'
                                 . ' ORDER BY t.path_string' );
        if ( !$rows )
            return array( 'rootNodeId' => $rootId, 'items' => array() );
        $nodeIds = array();
        $objectIds = array();
        foreach ( $rows as $row )
        {
            $nodeIds[] = (int)$row['node_id'];
            $objectIds[] = (int)$row['contentobject_id'];
        }
        $members = array();
        foreach ( $db->arrayQuery( 'SELECT t.parent_node_id, COUNT( * ) AS c FROM ezcontentobject_tree t INNER JOIN ezuser u ON u.contentobject_id = t.contentobject_id'
                                   . ' WHERE t.parent_node_id IN ( ' . implode( ', ', $nodeIds ) . ' ) GROUP BY t.parent_node_id' ) as $row )
            $members[(int)$row['parent_node_id']] = (int)$row['c'];
        $subgroups = array();
        foreach ( $rows as $row )
            $subgroups[(int)$row['parent_node_id']] = isset( $subgroups[(int)$row['parent_node_id']] ) ? $subgroups[(int)$row['parent_node_id']] + 1 : 1;
        $roles = array();
        foreach ( $db->arrayQuery( 'SELECT ur.contentobject_id, ur.limit_identifier, ur.limit_value, r.id, r.name FROM ezuser_role ur'
                                   . ' INNER JOIN ezrole r ON r.id = ur.role_id WHERE r.version = 0 AND ur.contentobject_id IN ( ' . implode( ', ', $objectIds ) . ' )'
                                   . ' ORDER BY r.name, ur.id' ) as $row )
            $roles[(int)$row['contentobject_id']][] = array( 'roleId' => (int)$row['id'], 'name' => (string)$row['name'],
                                                             'limitation' => self::limitation( $row['limit_identifier'], $row['limit_value'] ) );
        $rootDepth = (int)$root->attribute( 'depth' );
        $items = array();
        foreach ( $rows as $row )
        {
            $nodeId = (int)$row['node_id'];
            $items[] = array( 'nodeId' => $nodeId, 'objectId' => (int)$row['contentobject_id'], 'name' => (string)$row['name'],
                              'parentNodeId' => (int)$row['parent_node_id'], 'depth' => (int)$row['depth'] - $rootDepth,
                              'memberCount' => isset( $members[$nodeId] ) ? $members[$nodeId] : 0,
                              'subgroupCount' => isset( $subgroups[$nodeId] ) ? $subgroups[$nodeId] : 0,
                              'roles' => isset( $roles[(int)$row['contentobject_id']] ) ? $roles[(int)$row['contentobject_id']] : array() );
        }
        return array( 'rootNodeId' => $rootId, 'items' => $items );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * Every role assignment that reaches an account: to the account itself and to each group object above one of its
     * locations, with the limitation of the assignment.
     *
     * @param int $id the content object id of the account
     * @return array[] UsersRoleAssignment, by role name
     */
    protected static function roleAssignments( $id )
    {
        $db = eZDB::instance();
        $holders = array( $id => null );
        $ancestors = array();
        foreach ( $db->arrayQuery( 'SELECT path_string, node_id FROM ezcontentobject_tree WHERE contentobject_id = ' . (int)$id ) as $node )
        {
            foreach ( explode( '/', trim( (string)$node['path_string'], '/' ) ) as $ancestor )
            {
                if ( ctype_digit( $ancestor ) && (int)$ancestor > 1 && (int)$ancestor !== (int)$node['node_id'] )
                    $ancestors[(int)$ancestor] = true;
            }
        }
        if ( $ancestors )
        {
            foreach ( $db->arrayQuery( 'SELECT t.contentobject_id, o.name FROM ezcontentobject_tree t INNER JOIN ezcontentobject o ON o.id = t.contentobject_id'
                                       . ' WHERE t.node_id IN ( ' . implode( ', ', array_keys( $ancestors ) ) . ' )' ) as $row )
                $holders[(int)$row['contentobject_id']] = (string)$row['name'];
        }
        $out = array();
        foreach ( $db->arrayQuery( 'SELECT ur.contentobject_id, ur.limit_identifier, ur.limit_value, r.id, r.name FROM ezuser_role ur'
                                   . ' INNER JOIN ezrole r ON r.id = ur.role_id WHERE r.version = 0 AND ur.contentobject_id IN ( '
                                   . implode( ', ', array_map( 'intval', array_keys( $holders ) ) ) . ' ) ORDER BY r.name, ur.id' ) as $row )
        {
            $holder = (int)$row['contentobject_id'];
            $self = $holder === (int)$id;
            $out[] = array( 'roleId' => (int)$row['id'], 'name' => (string)$row['name'], 'via' => $self ? 'user' : 'group',
                            'groupId' => $self ? null : $holder, 'groupName' => $self ? null : $holders[$holder],
                            'limitation' => self::limitation( $row['limit_identifier'], $row['limit_value'] ) );
        }
        return $out;
    }

    /**
     * @return int[] the class ids of user groups (site.ini [UserSettings] UserGroupClassID, 3 by default, and the class user_group)
     */
    protected static function groupClassIds()
    {
        $ini = eZINI::instance( 'site.ini' );
        $ids = $ini->hasVariable( 'UserSettings', 'UserGroupClassID' ) ? (array)$ini->variable( 'UserSettings', 'UserGroupClassID' ) : array( 3 );
        $class = eZContentClass::fetchByIdentifier( 'user_group', false );
        if ( is_array( $class ) && isset( $class['id'] ) )
            $ids[] = (int)$class['id'];
        return $ids;
    }

    /**
     * @return expUserHygiene|null
     */
    protected static function hygieneOrNull()
    {
        return expUserHygiene::fromDatabase();
    }

    /**
     * @return expUserHygiene
     * @throws expApiProblem 503 on a database without SQL
     */
    protected static function hygiene()
    {
        $hygiene = self::hygieneOrNull();
        if ( $hygiene === null )
            throw new expApiProblem( 503, 'The user accounts are read with SQL, which this database does not offer.' );
        return $hygiene;
    }
}

?>
