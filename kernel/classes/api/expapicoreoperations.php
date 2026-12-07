<?php
/**
 * The set operations: the list of the operations of the contract a request may call, with their sets and the hash.
 * On wherever another set is switched on (rest.ini [ApiOperationSettings] EnabledSetList[]).
 *
 *   GET /api/content/v1/operations        operationsList    the sets and operations this request may call
 *   GET /api/content/v1/operations/{id}   operationsGet     one of them, with its input and output schema
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiCoreOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'operations';
    }

    public function description()
    {
        return 'The operations of the contract: what this request may call.';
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
        return array(
            'OperationsSet' => array( 'type' => 'object', 'description' => 'A feature set of the contract.',
                                      'required' => array( 'set', 'description', 'version', 'operations' ),
                                      'properties' => array( 'set' => $string, 'description' => $string, 'version' => $string,
                                                             'operations' => array( 'type' => 'integer', 'description' => 'How many of its operations this request may call.' ) ) ),
            'OperationsOperation' => array( 'type' => 'object', 'description' => 'An operation of the contract.',
                                            'required' => array( 'id', 'set', 'kind', 'method', 'path', 'graphqlField', 'summary', 'scope', 'deprecated', 'events' ),
                                            'properties' => array(
                                                'id' => $string, 'set' => $string,
                                                'kind' => array( 'type' => 'string', 'enum' => array( 'query', 'mutation' ) ),
                                                'method' => array( 'type' => 'string', 'enum' => array( 'GET', 'POST', 'PUT', 'PATCH', 'DELETE' ) ),
                                                'path' => array( 'type' => 'string', 'description' => 'Below /api/content/v1.' ),
                                                'graphqlField' => array( 'type' => 'string', 'description' => 'The root field of the GraphQL API: Query.<name> or Mutation.<name>.' ),
                                                'summary' => $string, 'scope' => array( 'type' => 'string', 'description' => 'The API key scope it needs.' ),
                                                'deprecated' => array( 'type' => array( 'string', 'null' ), 'description' => 'Why it is deprecated; null when it is not.' ),
                                                'events' => array( 'type' => 'array', 'items' => $string ) ) ),
            'OperationsList' => array( 'type' => 'object', 'required' => array( 'hash', 'sets', 'operations' ),
                                       'properties' => array( 'hash' => array( 'type' => 'string', 'description' => 'The hash of the operations this request sees.' ),
                                                              'sets' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/OperationsSet' ) ),
                                                              'operations' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/OperationsOperation' ) ) ) ),
            'OperationsDetail' => array( 'type' => 'object', 'required' => array( 'operation', 'inputSchema', 'outputSchema' ),
                                         'properties' => array( 'operation' => array( '$ref' => '#/components/schemas/OperationsOperation' ),
                                                                'inputSchema' => array( 'type' => 'string', 'description' => 'The JSON Schema of the input, as JSON.' ),
                                                                'outputSchema' => array( 'type' => 'string', 'description' => 'The JSON Schema of the answer, as JSON.' ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'operations.list', 'kind' => 'query', 'http' => array( 'GET', '' ),
                   'summary' => 'The sets and operations of the contract this request may call.',
                   'input' => array( 'type' => 'object', 'properties' => array(
                       'set' => array( 'type' => 'string', 'description' => 'Only the operations of this set.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/OperationsList' ),
                   'policy' => 'public', 'handler' => array( __CLASS__, 'listOperations' ) ),
            array( 'id' => 'operations.get', 'kind' => 'query', 'http' => array( 'GET', '/{id}' ),
                   'summary' => 'One operation this request may call, with its input and output schema.',
                   'input' => array( 'type' => 'object', 'required' => array( 'id' ), 'properties' => array(
                       'id' => array( 'type' => 'string', 'description' => 'The id of the operation (search.suggest).' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/OperationsDetail' ),
                   'policy' => 'public', 'handler' => array( __CLASS__, 'getOperation' ) ),
        );
    }

    /**
     * @param array $operation
     * @return array the listing of an operation (OperationsOperation)
     */
    public static function listing( array $operation )
    {
        return array( 'id' => $operation['id'], 'set' => $operation['set'], 'kind' => $operation['kind'], 'method' => $operation['method'],
                      'path' => $operation['path'], 'graphqlField' => ( $operation['kind'] === 'query' ? 'Query.' : 'Mutation.' ) . $operation['name'],
                      'summary' => $operation['summary'], 'scope' => $operation['scope'], 'deprecated' => $operation['deprecated'],
                      'events' => $operation['events'] );
    }

    /**
     * @param expApiOperationCall $call
     * @return expApiOperationCatalogue what the request may call
     */
    protected static function visible( expApiOperationCall $call )
    {
        return expApiOperationCatalogue::fromSettings()->visibleTo( $call->transport === expApiOperationCall::TRANSPORT_CONSOLE ? null : $call->user, $call->public );
    }

    public static function listOperations( array $input, expApiOperationCall $call )
    {
        $catalogue = self::visible( $call );
        $operations = array();
        $counts = array();
        foreach ( $catalogue->operations() as $operation )
        {
            if ( isset( $input['set'] ) && $operation['set'] !== $input['set'] )
                continue;
            $operations[] = self::listing( $operation );
            $counts[$operation['set']] = isset( $counts[$operation['set']] ) ? $counts[$operation['set']] + 1 : 1;
        }
        $sets = array();
        foreach ( $catalogue->sets() as $set => $info )
        {
            if ( isset( $counts[$set] ) )
                $sets[] = array( 'set' => $set, 'description' => $info['description'], 'version' => $info['version'], 'operations' => $counts[$set] );
        }
        $call->addTags( array( 'exp-schema' ) );
        return array( 'hash' => $catalogue->hash(), 'sets' => $sets, 'operations' => $operations );
    }

    public static function getOperation( array $input, expApiOperationCall $call )
    {
        $operation = self::visible( $call )->operation( $input['id'] );
        if ( $operation === null )
            throw new expApiProblem( 404, 'There is no operation ' . $input['id'] . ' this request may call.' );
        $call->addTags( array( 'exp-schema' ) );
        $json = function ( $schema ) {
            return json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        };
        return array( 'operation' => self::listing( $operation ), 'inputSchema' => $json( $operation['input'] ),
                      'outputSchema' => $json( $operation['output'] ) );
    }
}

?>
