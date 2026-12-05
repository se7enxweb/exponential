<?php
/**
 * The set roles (doc/eng-us/headless/roles.md): the roles of the installation, read only, for an access review or an
 * administration front end: each role with its policies (module, function, limitations) and to whom it is assigned.
 *
 *   GET /api/content/v1/roles                    rolesList          roles with their counts of policies and assignments
 *   GET /api/content/v1/roles/{id}               rolesGet           one role with its policies and limitations
 *   GET /api/content/v1/roles/{id}/assignments   rolesAssignments   the users and groups it is assigned to, paged
 *
 * Only for the policy role/* (the role module of the administration), never a public request. Nothing changes a role:
 * creating, editing and assigning stay in the administration, with its form tokens and its audit.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiRoleOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'roles';
    }

    public function description()
    {
        return 'The roles of the installation, read only: policies with their limitations, and to whom each role is assigned.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZRole' ) && class_exists( 'eZPolicy' );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        return array(
            'RolesRole' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'policyCount', 'assignmentCount' ),
                                  'properties' => array( 'id' => $int, 'name' => $string, 'policyCount' => $int, 'assignmentCount' => $int ) ),
            'RolesList' => array( 'type' => 'object', 'required' => array( 'items' ),
                                  'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/RolesRole' ) ) ) ),
            'RolesLimitation' => array( 'type' => 'object', 'required' => array( 'identifier', 'values' ),
                                        'properties' => array( 'identifier' => array( 'type' => 'string', 'description' => 'Class, Section, Subtree, Node, Owner, Language ...' ),
                                                               'values' => array( 'type' => 'array', 'items' => $string ) ) ),
            'RolesPolicy' => array( 'type' => 'object', 'required' => array( 'id', 'module', 'function', 'limitations' ),
                                    'properties' => array( 'id' => $int,
                                                           'module' => array( 'type' => 'string', 'description' => '* for every module.' ),
                                                           'function' => array( 'type' => 'string', 'description' => '* for every function.' ),
                                                           'limitations' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/RolesLimitation' ),
                                                                                   'description' => 'Empty: no limitation.' ) ) ),
            'RolesDetail' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'policies', 'assignmentCount' ),
                                    'properties' => array( 'id' => $int, 'name' => $string, 'assignmentCount' => $int,
                                                           'policies' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/RolesPolicy' ) ) ) ),
            'RolesAssignment' => array( 'type' => 'object', 'required' => array( 'id', 'contentId', 'name', 'limitation', 'limitationValue' ),
                                        'properties' => array( 'id' => $int,
                                                               'contentId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The user or user group; null when it is gone.' ),
                                                               'name' => $nullableString,
                                                               'limitation' => array( 'type' => array( 'string', 'null' ), 'description' => 'Subtree or Section; null: the whole site.' ),
                                                               'limitationValue' => $nullableString ) ),
            'RolesAssignments' => array( 'type' => 'object', 'required' => array( 'roleId', 'total', 'offset', 'limit', 'items' ),
                                         'properties' => array( 'roleId' => $int, 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                                'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/RolesAssignment' ) ) ) ),
        );
    }

    public function operations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $common = array( 'policy' => array( 'role', '*' ), 'internal' => true );
        return array(
            array( 'id' => 'roles.list', 'http' => array( 'GET', '' ), 'summary' => 'The roles, by name, with how many policies and assignments each has.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/RolesList' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'listRoles' ) ) + $common,
            array( 'id' => 'roles.get', 'http' => array( 'GET', '/{id}' ), 'summary' => 'One role with its policies and their limitations.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $id ) ),
                   'output' => array( '$ref' => '#/components/schemas/RolesDetail' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'get' ) ) + $common,
            array( 'id' => 'roles.assignments', 'http' => array( 'GET', '/{id}/assignments' ),
                   'summary' => 'The users and user groups a role is assigned to, with the limitation of each assignment, by name.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array(
                       'id' => $id,
                       'q' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Text the name of the user or group contains.' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/RolesAssignments' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'assignments' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param array $row an assignment row of eZRole::assignmentRows()
     * @return array a RolesAssignment
     */
    public static function assignmentShape( array $row )
    {
        $limitation = isset( $row['limit_identifier'] ) ? (string)$row['limit_identifier'] : '';
        return array( 'id' => (int)$row['id'],
                      'contentId' => isset( $row['object_id'] ) && $row['object_id'] !== null ? (int)$row['object_id'] : null,
                      'name' => isset( $row['name'] ) && $row['name'] !== null ? (string)$row['name'] : null,
                      'limitation' => $limitation !== '' ? $limitation : null,
                      'limitationValue' => $limitation !== '' ? (string)$row['limit_value'] : null );
    }

    /**
     * @param string $identifier
     * @param array $values
     * @return array a RolesLimitation (pure): the values as strings, in their order, without duplicates
     */
    public static function limitationShape( $identifier, array $values )
    {
        return array( 'identifier' => (string)$identifier, 'values' => array_values( array_unique( array_map( 'strval', $values ) ) ) );
    }

    // ------------------------------------------------------------------ handlers

    public static function listRoles( array $input, expApiOperationCall $call )
    {
        $roles = array();
        foreach ( (array)eZRole::fetchList() as $role )
        {
            if ( $role instanceof eZRole )
                $roles[(int)$role->attribute( 'id' )] = $role;
        }
        $counts = $roles ? eZRole::assignmentCounts( array_keys( $roles ) ) : array();
        $items = array();
        foreach ( $roles as $id => $role )
            $items[] = array( 'id' => $id, 'name' => (string)$role->attribute( 'name' ), 'policyCount' => count( (array)$role->attribute( 'policies' ) ),
                              'assignmentCount' => isset( $counts[$id] ) ? (int)$counts[$id] : 0 );
        usort( $items, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        return array( 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $role = self::fetch( $input['id'] );
        $policies = array();
        foreach ( (array)$role->attribute( 'policies' ) as $policy )
        {
            if ( !$policy instanceof eZPolicy )
                continue;
            $limitations = array();
            foreach ( (array)$policy->limitationList( false ) as $limitation )
            {
                if ( $limitation instanceof eZPolicyLimitation )
                    $limitations[] = self::limitationShape( $limitation->attribute( 'identifier' ), (array)$limitation->attribute( 'values_as_array' ) );
            }
            $policies[] = array( 'id' => (int)$policy->attribute( 'id' ), 'module' => (string)$policy->attribute( 'module_name' ),
                                 'function' => (string)$policy->attribute( 'function_name' ), 'limitations' => $limitations );
        }
        return array( 'id' => (int)$role->attribute( 'id' ), 'name' => (string)$role->attribute( 'name' ),
                      'assignmentCount' => (int)$role->assignmentCount(), 'policies' => $policies );
    }

    public static function assignments( array $input, expApiOperationCall $call )
    {
        $role = self::fetch( $input['id'] );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $filter = isset( $input['q'] ) ? trim( (string)$input['q'] ) : '';
        $items = array();
        foreach ( (array)$role->assignmentRows( $offset, $limit, $filter ) as $row )
            $items[] = self::assignmentShape( (array)$row );
        return array( 'roleId' => (int)$input['id'], 'total' => (int)$role->assignmentCount( $filter ), 'offset' => $offset, 'limit' => $limit, 'items' => $items );
    }

    /**
     * @return eZRole the published role
     * @throws expApiProblem 404
     */
    protected static function fetch( $id )
    {
        $role = eZRole::fetch( (int)$id );
        if ( !$role instanceof eZRole || (int)$role->attribute( 'version' ) !== 0 )
            throw new expApiProblem( 404, 'There is no role ' . (int)$id . '.' );
        return $role;
    }
}

?>
