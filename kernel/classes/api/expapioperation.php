<?php
/**
 * Checks and completes the operation descriptors of an expApiOperationProvider, and names them the same way for both
 * formats of the contract: the OpenAPI operationId and the GraphQL root field are both <set><Name> (search.suggest:
 * searchSuggest), the REST path is /<set><path>. A set that took over GraphQL fields defined before the catalogue
 * keeps a field name that does not follow the rule with 'name' (migration.list: migrations); it starts with the set.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiOperation
{
    /** The methods of each kind. */
    const METHODS = array( 'query' => array( 'GET' ), 'mutation' => array( 'POST', 'PUT', 'PATCH', 'DELETE' ) );

    /** The JSON Schema types an argument of a GET operation may have (a query parameter). */
    const QUERY_TYPES = array( 'string', 'integer', 'number', 'boolean' );

    /** The keys a descriptor may have. */
    const KEYS = array( 'id', 'kind', 'http', 'summary', 'description', 'input', 'output', 'policy', 'scope', 'handler', 'deprecated',
                        'internal', 'events', 'access', 'name', 'problems', 'conditional' );

    /**
     * @param string $set
     * @return bool a valid set name
     */
    public static function validSet( $set )
    {
        return is_string( $set ) && preg_match( '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/', $set ) === 1;
    }

    /**
     * @param string $set
     * @return string the set in PascalCase (media-library: MediaLibrary): the prefix of its schema names
     */
    public static function pascalSet( $set )
    {
        return str_replace( ' ', '', ucwords( str_replace( '-', ' ', (string)$set ) ) );
    }

    /**
     * @param string $id <set>.<name>[.<name>...]
     * @return string the name of both the GraphQL field and the OpenAPI operationId (search.saved.list: searchSavedList)
     */
    public static function fieldName( $id )
    {
        $parts = preg_split( '/[.\-]/', (string)$id );
        $name = array_shift( $parts );
        foreach ( $parts as $part )
            $name .= ucfirst( $part );
        return $name;
    }

    /**
     * Checks a descriptor and fills in the defaults.
     *
     * @param array $descriptor
     * @param string $set the set of its provider
     * @param string[] $schemaNames the component schemas the operation may name (the provider's and the core ones)
     * @return array array( descriptor or null, errors )
     */
    public static function normalise( array $descriptor, $set, array $schemaNames )
    {
        $errors = array();
        $id = isset( $descriptor['id'] ) ? (string)$descriptor['id'] : '';
        $label = $id !== '' ? $id : '(an operation without id)';
        if ( !preg_match( '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*(?:\.[a-z][a-zA-Z0-9]*)+$/', $id ) || strpos( $id, $set . '.' ) !== 0 )
            $errors[] = "$label: the id must be $set.<name> (lower camel case parts)";
        foreach ( array_diff( array_keys( $descriptor ), self::KEYS ) as $unknown )
            $errors[] = "$label: unknown key $unknown";
        $kind = isset( $descriptor['kind'] ) ? (string)$descriptor['kind'] : 'query';
        if ( !isset( self::METHODS[$kind] ) )
            $errors[] = "$label: kind must be query or mutation";
        $http = isset( $descriptor['http'] ) && is_array( $descriptor['http'] ) ? array_values( $descriptor['http'] ) : array();
        $method = isset( $http[0] ) ? strtoupper( (string)$http[0] ) : '';
        $path = isset( $http[1] ) ? (string)$http[1] : '';
        if ( isset( self::METHODS[$kind] ) && !in_array( $method, self::METHODS[$kind], true ) )
            $errors[] = "$label: a $kind is served by " . implode( ' or ', self::METHODS[$kind] );
        if ( !preg_match( '#^(?:/(?:[a-z0-9][a-z0-9\-]*|\{[a-zA-Z][a-zA-Z0-9]*\}))*$#', $path ) )
            $errors[] = "$label: the path must be '' or /segment/{param}... below the set";
        if ( !isset( $descriptor['summary'] ) || trim( (string)$descriptor['summary'] ) === '' )
            $errors[] = "$label: summary is missing";
        if ( !isset( $descriptor['handler'] ) || !is_callable( $descriptor['handler'] ) )
            $errors[] = "$label: handler is not callable";
        if ( isset( $descriptor['access'] ) && !is_callable( $descriptor['access'] ) )
            $errors[] = "$label: access is not callable";
        // the name a set keeps from GraphQL fields defined before the catalogue (migrations): it starts with the set
        $fieldName = self::fieldName( $id );
        if ( isset( $descriptor['name'] ) )
        {
            $setName = lcfirst( self::pascalSet( $set ) );
            if ( !is_string( $descriptor['name'] ) || !preg_match( '/^[a-z][A-Za-z0-9]*$/', $descriptor['name'] ) || strpos( $descriptor['name'], $setName ) !== 0 )
                $errors[] = "$label: name must be lower camel case and start with $setName";
            else
                $fieldName = $descriptor['name'];
        }

        $input = isset( $descriptor['input'] ) ? $descriptor['input'] : array( 'type' => 'object', 'properties' => array() );
        if ( !is_array( $input ) || !isset( $input['type'] ) || $input['type'] !== 'object' )
            $errors[] = "$label: input must be a JSON Schema of type object";
        $properties = is_array( $input ) && isset( $input['properties'] ) && is_array( $input['properties'] ) ? $input['properties'] : array();
        foreach ( array_keys( $properties ) as $name )
        {
            if ( !preg_match( '/^[a-zA-Z][a-zA-Z0-9]*$/', (string)$name ) )
                $errors[] = "$label: the input property $name must be camel case letters and digits";
        }
        preg_match_all( '/\{([a-zA-Z0-9]+)\}/', $path, $found );
        $pathParams = $found[1];
        $required = is_array( $input ) && isset( $input['required'] ) ? (array)$input['required'] : array();
        foreach ( $pathParams as $param )
        {
            if ( !isset( $properties[$param] ) )
                $errors[] = "$label: the path names {{$param}}, which is not an input property";
            else if ( !in_array( $param, $required, true ) )
                $errors[] = "$label: the path parameter $param must be a required input property";
        }
        if ( $method === 'GET' )
        {
            foreach ( $properties as $name => $schema )
            {
                if ( !self::queryParameterSchema( $schema ) )
                    $errors[] = "$label: the GET argument $name must be a string, number, integer, boolean or a list of them";
            }
        }
        if ( !isset( $descriptor['output'] ) || !is_array( $descriptor['output'] ) )
            $errors[] = "$label: output is missing";
        foreach ( self::references( array( $input, isset( $descriptor['output'] ) ? $descriptor['output'] : array() ) ) as $ref )
        {
            if ( !in_array( $ref, $schemaNames, true ) )
                $errors[] = "$label: #/components/schemas/$ref is not a schema of the provider or of the core";
        }

        $policy = isset( $descriptor['policy'] ) ? $descriptor['policy'] : null;
        if ( !( $policy === 'public' || $policy === 'user' || ( is_array( $policy ) && count( $policy ) === 2
                && preg_match( '/^[a-z0-9_]+$/i', (string)$policy[0] ) && preg_match( '/^([a-z0-9_]+|\*)$/i', (string)$policy[1] ) ) ) )
            $errors[] = "$label: policy must be 'public', 'user' or array( module, function )";
        $scope = isset( $descriptor['scope'] ) ? (string)$descriptor['scope'] : ( $kind === 'query' ? 'read' : 'edit' );
        if ( !preg_match( '/^[a-z][a-z0-9_]*(?::[a-z][a-z0-9_]*)?$/', $scope ) )
            $errors[] = "$label: scope must be a scope id of rest.ini [ApiKeySettings] Scopes[]";
        // the answers of an operation beside 200 and the shared ones: status => the problem codes it answers with
        $problems = array();
        foreach ( isset( $descriptor['problems'] ) ? (array)$descriptor['problems'] : array() as $status => $codes )
        {
            if ( !isset( expApiProblem::STATUSES[(int)$status] ) || (string)(int)$status !== (string)$status )
            {
                $errors[] = "$label: problems names the status $status, which is not one of expApiProblem::STATUSES";
                continue;
            }
            foreach ( (array)$codes as $code )
            {
                if ( !preg_match( '/^[a-z][a-z0-9_]*$/', (string)$code ) )
                    $errors[] = "$label: the problem code $code must be lower snake case";
                else
                    $problems[(int)$status][] = (string)$code;
            }
        }
        ksort( $problems );
        foreach ( $problems as $status => $codes )
        {
            $codes = array_values( array_unique( $codes ) );
            sort( $codes );
            $problems[$status] = $codes;
        }
        $deprecated = isset( $descriptor['deprecated'] ) && $descriptor['deprecated'] !== null && $descriptor['deprecated'] !== false
                      ? trim( (string)$descriptor['deprecated'] ) : null;

        if ( $errors )
            return array( null, $errors );
        return array( array(
            'id' => $id,
            'set' => $set,
            'name' => $fieldName,
            'kind' => $kind,
            'method' => $method,
            'path' => '/' . $set . $path,
            'pathParams' => $pathParams,
            'summary' => trim( (string)$descriptor['summary'] ),
            'description' => isset( $descriptor['description'] ) ? trim( (string)$descriptor['description'] ) : '',
            'input' => $input + array( 'properties' => array() ),
            'output' => $descriptor['output'],
            'policy' => $policy,
            'scope' => $scope,
            'handler' => $descriptor['handler'],
            'deprecated' => $deprecated === '' ? 'deprecated' : $deprecated,
            'internal' => !empty( $descriptor['internal'] ),
            'events' => isset( $descriptor['events'] ) ? array_values( array_map( 'strval', (array)$descriptor['events'] ) ) : array(),
            'access' => isset( $descriptor['access'] ) ? $descriptor['access'] : null,
            'problems' => $problems,
            // the answer carries an ETag of what it is about; a change takes it as If-Match (412 precondition_failed)
            'conditional' => !empty( $descriptor['conditional'] ),
        ), array() );
    }

    /**
     * @param mixed $schema
     * @return bool the schema fits a query parameter: a scalar, or a list of scalars (comma separated)
     */
    public static function queryParameterSchema( $schema )
    {
        if ( !is_array( $schema ) )
            return false;
        $types = isset( $schema['type'] ) ? (array)$schema['type'] : array();
        $types = array_values( array_diff( $types, array( 'null' ) ) );
        if ( count( $types ) !== 1 )
            return isset( $schema['enum'] ) && !isset( $schema['type'] );
        if ( $types[0] === 'array' )
            return isset( $schema['items'] ) && self::queryParameterSchema( $schema['items'] ) && ( !isset( $schema['items']['type'] ) || $schema['items']['type'] !== 'array' );
        return in_array( $types[0], self::QUERY_TYPES, true );
    }

    /**
     * @param mixed $schema
     * @return string[] the component schemas it names ($ref #/components/schemas/<Name>)
     */
    public static function references( $schema )
    {
        $refs = array();
        if ( !is_array( $schema ) )
            return $refs;
        foreach ( $schema as $key => $value )
        {
            if ( $key === '$ref' && is_string( $value ) && strpos( $value, '#/components/schemas/' ) === 0 )
                $refs[] = substr( $value, strlen( '#/components/schemas/' ) );
            else if ( is_array( $value ) )
                $refs = array_merge( $refs, self::references( $value ) );
        }
        return array_values( array_unique( $refs ) );
    }

    /**
     * @param array $operation a normalised descriptor
     * @return array the descriptor without the handler, for hashes and listings
     */
    public static function describe( array $operation )
    {
        unset( $operation['handler'], $operation['access'] );
        return $operation;
    }
}

?>
