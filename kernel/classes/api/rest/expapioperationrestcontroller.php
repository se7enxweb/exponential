<?php
/**
 * The REST side of the operations of the API contract: every operation of expApiOperationCatalogue is a route of the
 * content API, /api/content/v1/<set><path> (expContentApiRestProvider adds routes()). A GET operation reads its input
 * from the path and the query string (a list comma separated), the others from the path and a JSON body. The answer
 * is the JSON the handler gives; errors are application/problem+json with the code of expApiProblem (422 invalid
 * carries the failed checks in errors[]).
 *
 * The content API's checks come first (switched on, rate limit, the key's route scope); then the operation's own:
 * the policy of the user and the scope of the key (expApiOperationCatalogue::run()).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiOperationRestController extends expContentApiRestController
{
    /**
     * @param expApiOperationCatalogue|null $catalogue null: the settings'
     * @return array route name => route: one per path, its methods mapped to doOperation()
     */
    public static function routes( $catalogue = null )
    {
        if ( $catalogue === null )
            $catalogue = expApiOperationCatalogue::fromSettings();
        $paths = array();
        foreach ( $catalogue->operations() as $operation )
            $paths[$operation['path']][$operation['method']] = $operation['id'];
        $routes = array();
        foreach ( $paths as $path => $methods )
        {
            $pattern = preg_replace( '/\{([a-zA-Z0-9]+)\}/', ':$1', $path );
            $map = array();
            foreach ( array_keys( $methods ) as $method )
                $map['http-' . strtolower( $method )] = 'operation';
            $name = 'expApiOperation_' . trim( preg_replace( '/[^a-zA-Z0-9]+/', '_', $path ), '_' );
            $routes[$name] = new ezpRestVersionedRoute( new ezpMvcRailsRoute( $pattern, __CLASS__, $map, array( 'operationMap' => json_encode( $methods ) ) ),
                                                        expContentApi::VERSIONS );
        }
        return $routes;
    }

    /**
     * Any method of an operation path: finds the operation of the method, gathers its input, runs it.
     */
    public function doOperation()
    {
        if ( ( $refusal = $this->begin() ) !== null )
            return $refusal;
        $map = json_decode( (string)$this->request->variables['operationMap'], true );
        $method = strtoupper( substr( (string)$this->request->protocol, 5 ) );
        $catalogue = expApiOperationCatalogue::fromSettings();
        $operation = is_array( $map ) && isset( $map[$method] ) ? $catalogue->operation( $map[$method] ) : null;
        if ( $operation === null )
            return $this->problem( 404, 'not_found', 'There is no such operation here.' );

        $input = array();
        if ( $method === 'GET' )
            $input = expApiOperationCatalogue::coerceQuery( $operation, (array)$this->request->get );
        else
        {
            $body = $this->request->getParsedBody();
            if ( $body === null && trim( (string)$this->request->body ) !== '' )
                return $this->problem( 400, 'bad_request', 'The body must be JSON (Content-Type: application/json).' );
            if ( $body !== null && !is_array( $body ) )
                return $this->problem( 400, 'bad_request', 'The body must be a JSON object.' );
            $input = (array)$body;
        }
        foreach ( $operation['pathParams'] as $param )
        {
            $value = isset( $this->request->variables[$param] ) ? rawurldecode( (string)$this->request->variables[$param] ) : '';
            $input[$param] = expApiOperationCatalogue::coerceScalar( $value, (array)$operation['input']['properties'][$param] );
        }

        $user = eZUser::currentUser();
        $key = class_exists( 'expApiKeyRest' ) ? expApiKeyRest::current() : null;
        $call = new expApiOperationCall( $operation, $user, $key, $this->public, expApiOperationCall::TRANSPORT_REST, $this->context->baseUrl );
        // the REST layer signs in by a header only (a key or an OAuth token), never by a session cookie
        $call->bearer = $this->signedIn;
        try
        {
            $answer = $catalogue->run( $operation['id'], $input, $call );
        }
        catch ( expApiProblem $problem )
        {
            return $this->problemOf( $problem );
        }
        $body = self::encode( $answer );
        if ( $operation['kind'] === 'query' )
            return $this->answer( $body, 'application/json; charset=UTF-8', $call->cacheTags() );
        $result = new ezpRestMvcResult();
        $result->status = new expContentApiRestResponse( 200, $body, array( 'Content-Type' => 'application/json; charset=UTF-8',
                                                                            'Cache-Control' => 'private, no-store',
                                                                            'X-Exponential-Schema' => $this->schemaHash() ) + $this->rateHeaders );
        return $result;
    }

    /**
     * @param expApiProblem $problem
     * @return ezpRestMvcResult
     */
    protected function problemOf( expApiProblem $problem )
    {
        $result = new ezpRestMvcResult();
        $result->status = new expContentApiRestResponse( $problem->status, self::encode( $problem->document() ),
                                                         array( 'Content-Type' => 'application/problem+json; charset=UTF-8',
                                                                'Cache-Control' => 'private, no-store' ) + $this->rateHeaders );
        return $result;
    }
}

?>
