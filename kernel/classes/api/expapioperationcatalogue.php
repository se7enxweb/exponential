<?php
/**
 * The operation half of the API contract (doc/eng-us/headless/feature-sets.md): the operations of the providers of
 * rest.ini [ApiOperationSettings] ProviderList[] whose set EnabledSetList[] switches on. The content classes are the
 * other half (expGraphQLClassCatalogue). From this one list come the paths and component schemas of the OpenAPI
 * document (addToDocument()), the root fields of the GraphQL schema (expApiOperationGraphQLExtension), the REST
 * routes (expApiOperationRestController::routes()) and the calls themselves (run()), so REST and GraphQL take the same
 * input and give the same answer.
 *
 * What a request sees: visibleTo() keeps the operations whose policy the user has (and never an internal one for a
 * public request), and only the schemas those operations name. The hash covers what is visible, so it is part of the
 * schema hash of the request (X-Exponential-Schema).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiOperationCatalogue
{
    /** The version of the catalogue format: a new one changes every hash. */
    const VERSION = 1;

    /** The problem codes the catalogue answers itself for any operation (scope, input check, the answer check, statuses) */
    const OWN_PROBLEM_CODES = array( 'bad_request', 'conflict', 'contract_violation', 'insufficient_scope', 'invalid', 'unavailable' );

    /**
     * The codes the catalogue (run()) and the operation route answer for any operation, by status: the body is not
     * JSON, sign in, the user may not, the API key lacks the scope, no such operation, the input check, the handler
     * failed or answered outside its contract. An operation that names one of these statuses gets these codes added to
     * its own, so the document never leaves out an answer the API really gives.
     */
    const OWN_STATUS_PROBLEM_CODES = array(
        400 => array( 'bad_request' ),
        401 => array( 'unauthorized' ),
        403 => array( 'forbidden', 'insufficient_scope' ),
        404 => array( 'not_found' ),
        422 => array( 'invalid' ),
        500 => array( 'internal', 'contract_violation' ),
    );

    /** The prefix of a component schema reference. */
    const REF = '#/components/schemas/';

    /** @var array id => normalised descriptor */
    protected $operations = array();

    /** @var array component name => JSON Schema */
    protected $schemas = array();

    /** @var array set => array( description, version ) */
    protected $sets = array();

    /** @var string[] what was wrong with the providers (left out) */
    protected $errors = array();

    /** @var self[] siteaccess => catalogue of the settings (per request) */
    protected static $instances = array();

    /** @var array the x-graphql-name of the components => the component */
    protected $graphqlNames = array();

    /** @var array the event kinds of the sets served (expApiOperationEventProvider): kind => definition */
    protected $eventKinds = array();

    /**
     * @param expApiOperationProvider[] $providers
     * @param string[] $reservedPaths paths the operations may not take (the content API's own)
     * @param string[] $reservedSchemas component names the operations' schemas may not take (the core ones)
     */
    public function __construct( array $providers, array $reservedPaths = array(), array $reservedSchemas = array() )
    {
        $taken = array();
        foreach ( $reservedPaths as $path )
            $taken['GET ' . $path] = $taken['POST ' . $path] = $taken['PUT ' . $path] = $taken['PATCH ' . $path] = $taken['DELETE ' . $path] = '(the content API)';
        $reservedLower = array_change_key_case( array_fill_keys( $reservedSchemas, true ) );
        foreach ( $providers as $provider )
        {
            $set = (string)$provider->set();
            if ( !expApiOperation::validSet( $set ) || isset( $this->sets[$set] ) )
            {
                $this->errors[] = get_class( $provider ) . ": the set '$set' is not a valid name or is served by another provider";
                continue;
            }
            $prefix = expApiOperation::pascalSet( $set );
            $schemas = array();
            $problems = array();
            foreach ( (array)$provider->schemas() as $name => $schema )
            {
                if ( !is_string( $name ) || strpos( $name, $prefix ) !== 0 || !preg_match( '/^[A-Z][A-Za-z0-9]*$/', $name ) )
                    $problems[] = "$set: the schema $name must be PascalCase and start with $prefix";
                else if ( isset( $reservedLower[strtolower( $name )] ) || isset( $this->schemas[$name] ) )
                    $problems[] = "$set: the schema $name is taken";
                else if ( !is_array( $schema ) )
                    $problems[] = "$set: the schema $name is not a JSON Schema";
                else
                    $schemas[$name] = $schema;
            }
            // x-graphql-name: the GraphQL type name of a component, which takes it like a component name
            $graphqlNames = array();
            foreach ( $schemas as $name => $schema )
            {
                if ( !isset( $schema['x-graphql-name'] ) )
                    continue;
                $graphqlName = $schema['x-graphql-name'];
                if ( !is_string( $graphqlName ) || strpos( $graphqlName, $prefix ) !== 0 || !preg_match( '/^[A-Z][A-Za-z0-9]*$/', $graphqlName ) )
                    $problems[] = "$set: the x-graphql-name of the schema $name must be PascalCase and start with $prefix";
                else if ( ( $graphqlName !== $name && ( isset( $schemas[$graphqlName] ) || isset( $this->schemas[$graphqlName] ) ) )
                          || isset( $reservedLower[strtolower( $graphqlName )] ) || isset( $this->graphqlNames[$graphqlName] ) || isset( $graphqlNames[$graphqlName] ) )
                    $problems[] = "$set: the x-graphql-name $graphqlName of the schema $name is taken";
                else
                    $graphqlNames[$graphqlName] = $name;
            }
            $known = array_merge( array_keys( $schemas ), $reservedSchemas );
            $operations = array();
            foreach ( (array)$provider->operations() as $descriptor )
            {
                list( $operation, $errors ) = expApiOperation::normalise( (array)$descriptor, $set, $known );
                $problems = array_merge( $problems, $errors );
                if ( $operation === null )
                    continue;
                $route = $operation['method'] . ' ' . preg_replace( '/\{[^}]+\}/', '{}', $operation['path'] );
                if ( isset( $operations[$operation['id']] ) || isset( $this->operations[$operation['id']] ) )
                    $problems[] = $operation['id'] . ': the id is taken';
                else if ( in_array( $operation['name'], array_merge( array_column( $operations, 'name' ), array_column( $this->operations, 'name' ) ), true ) )
                    $problems[] = $operation['id'] . ': the name ' . $operation['name'] . ' is taken';
                else if ( isset( $taken[$route] ) )
                    $problems[] = $operation['id'] . ': ' . $route . ' is taken by ' . $taken[$route];
                else
                {
                    $operations[$operation['id']] = $operation;
                    $taken[$route] = $operation['id'];
                }
            }
            // schemas named by a schema must be there too
            foreach ( $schemas as $name => $schema )
            {
                foreach ( expApiOperation::references( $schema ) as $ref )
                {
                    if ( !in_array( $ref, $known, true ) )
                        $problems[] = "$set: the schema $name names #/components/schemas/$ref, which is not there";
                }
            }
            if ( $problems )
            {
                // a provider with a fault is left out whole: half a set would be a contract nobody meant
                foreach ( $problems as $problem )
                    $this->errors[] = get_class( $provider ) . ': ' . $problem;
                continue;
            }
            $this->sets[$set] = array( 'description' => (string)$provider->description(), 'version' => (string)$provider->version() );
            $this->schemas += $schemas;
            $this->operations += $operations;
            $this->graphqlNames += $graphqlNames;
            if ( $provider instanceof expApiOperationEventProvider )
                $this->eventKinds += (array)$provider->eventKinds();
        }
        ksort( $this->operations );
        ksort( $this->schemas );
        ksort( $this->sets );
    }

    /**
     * The catalogue of the current siteaccess: the providers of ProviderList[] whose set EnabledSetList[] names and
     * that are available. Empty unless a set is switched on; the set operations (the list of operations) comes with the
     * first one.
     *
     * @return self
     */
    public static function fromSettings()
    {
        $siteAccess = class_exists( 'expGraphQL' ) ? expGraphQL::currentSiteAccess() : '';
        if ( isset( self::$instances[$siteAccess] ) )
            return self::$instances[$siteAccess];
        $enabled = self::listSetting( 'EnabledSetList' );
        $providers = array();
        if ( $enabled )
        {
            $classes = array_merge( array( 'expApiCoreOperations' ), self::listSetting( 'ProviderList' ) );
            foreach ( array_unique( $classes ) as $class )
            {
                if ( !class_exists( $class ) || !is_subclass_of( $class, 'expApiOperationProvider' ) )
                {
                    eZDebug::writeWarning( "rest.ini [ApiOperationSettings] ProviderList[]: $class is not a class implementing expApiOperationProvider", __METHOD__ );
                    continue;
                }
                $provider = new $class();
                if ( ( $provider->set() === 'operations' || in_array( $provider->set(), $enabled, true ) ) && $provider->isAvailable() )
                    $providers[] = $provider;
            }
            // the list of operations only beside a set that is there (or where it is switched on itself): a set an
            // extension switches on, whose own switch is still off, adds nothing to the contract
            if ( count( $providers ) === 1 && $providers[0]->set() === 'operations' && !in_array( 'operations', $enabled, true ) )
                $providers = array();
        }
        $catalogue = new self( $providers, self::reservedPaths(), self::reservedSchemas() );
        foreach ( $catalogue->errors() as $error )
            eZDebug::writeError( $error, __METHOD__ );
        return self::$instances[$siteAccess] = $catalogue;
    }

    /**
     * Forgets the catalogues of this request (tests, a settings change).
     */
    public static function reset()
    {
        self::$instances = array();
    }

    /**
     * The reference catalogue: every available provider of ProviderList[], whatever EnabledSetList[] says. What the
     * generated SDK (@exponentialcms/api) is made from: exp:api:operations:export.
     *
     * @return self
     */
    public static function reference()
    {
        $providers = array();
        foreach ( array_unique( array_merge( array( 'expApiCoreOperations' ), self::listSetting( 'ProviderList' ) ) ) as $class )
        {
            if ( class_exists( $class ) && is_subclass_of( $class, 'expApiOperationProvider' ) )
            {
                $provider = new $class();
                if ( $provider->isAvailable() )
                    $providers[] = $provider;
            }
        }
        return new self( $providers, self::reservedPaths(), self::reservedSchemas() );
    }

    /**
     * The catalogue of the kernel's own contract (the core and extended documents of share/api): the providers the
     * kernel's settings/rest.ini lists, without the ones extensions add, and without a provider whose inKernelContract()
     * says no (tron needs its extension; the services bridge offers what each site allowlists). Every operation a
     * provider offers only under a condition (a setting, a table) is in it: providers list them while
     * buildingReference() is true. The same on every installation and in CI, whatever is installed or switched on;
     * expApiKernelReferenceTest checks that.
     *
     * @return self
     */
    public static function kernelReference()
    {
        $providers = array();
        foreach ( array_unique( array_merge( array( 'expApiCoreOperations' ), self::kernelProviderList() ) ) as $class )
        {
            if ( !class_exists( $class ) || !is_subclass_of( $class, 'expApiOperationProvider' ) )
                continue;
            $provider = new $class();
            if ( method_exists( $provider, 'inKernelContract' ) && !$provider->inKernelContract() )
                continue;
            if ( $provider->isAvailable() )
                $providers[] = $provider;
        }
        // operations a site offers only where a setting or a table allows them (sessions, deletion requests, edit locks)
        // are part of the contract: a client is generated once for every site
        self::$buildingReference = true;
        try
        {
            return new self( $providers, self::reservedPaths(), self::reservedSchemas() );
        }
        finally
        {
            self::$buildingReference = false;
        }
    }

    /** @var bool kernelReference() is collecting the operations */
    protected static $buildingReference = false;

    /**
     * Whether the operations are collected for the kernel's contract documents: a provider then lists the operations
     * it offers only on some sites (a setting, a table), so the documents are the same wherever they are made.
     *
     * @return bool
     */
    public static function buildingReference()
    {
        return self::$buildingReference;
    }

    /**
     * @return string[] ProviderList[] of [ApiOperationSettings] in the kernel's own settings/rest.ini (no override, no
     *         extension)
     */
    public static function kernelProviderList()
    {
        $file = dirname( __DIR__, 3 ) . '/settings/rest.ini';
        $section = '';
        $list = array();
        foreach ( is_file( $file ) ? (array)file( $file, FILE_IGNORE_NEW_LINES ) : array() as $line )
        {
            $line = trim( $line );
            if ( preg_match( '/^\[([^\]]+)\]$/', $line, $m ) )
                $section = $m[1];
            else if ( $section === 'ApiOperationSettings' && preg_match( '/^ProviderList\[\]=(\S+)$/', $line, $m ) )
                $list[] = $m[1];
        }
        return $list;
    }

    /**
     * @param string $name
     * @return string[] a list setting of rest.ini [ApiOperationSettings]
     */
    public static function listSetting( $name )
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( !$ini->hasVariable( 'ApiOperationSettings', $name ) )
            return array();
        return array_values( array_unique( array_filter( array_map( 'trim', (array)$ini->variable( 'ApiOperationSettings', $name ) ), 'strlen' ) ) );
    }

    /**
     * @return string[] the paths of the content API itself (no operation may take one)
     */
    public static function reservedPaths()
    {
        return array( '/version', '/openapi.json', '/classes', '/classes/{}', '/classes/{}/items', '/content/{}', '/content/remote/{}',
                      '/locations/{}', '/locations/{}/children', '/resolve', '/search' );
    }

    /**
     * @return string[] the component names of the core document
     */
    public static function reservedSchemas()
    {
        return class_exists( 'expContentApiOpenApi' ) ? array_keys( expContentApiOpenApi::coreSchemas() ) : array();
    }

    /**
     * @return array id => normalised descriptor
     */
    public function operations()
    {
        return $this->operations;
    }

    /**
     * @param string $id
     * @return array|null
     */
    public function operation( $id )
    {
        return isset( $this->operations[$id] ) ? $this->operations[$id] : null;
    }

    /**
     * @return array component name => JSON Schema
     */
    public function schemas()
    {
        return $this->schemas;
    }

    /**
     * @return array set => array( description, version ) of the sets that have operations here
     */
    public function sets()
    {
        $sets = array();
        foreach ( $this->operations as $operation )
            $sets[$operation['set']] = $this->sets[$operation['set']];
        return $sets;
    }

    /**
     * @return array the event kinds the sets served here emit: kind => definition (expGraphQLEventExtension), checked
     *         by expGraphQLEventKinds as a package's kinds are
     */
    public function eventKinds()
    {
        return $this->eventKinds;
    }

    /**
     * @return string[]
     */
    public function errors()
    {
        return $this->errors;
    }

    /**
     * @return bool there are no operations
     */
    public function isEmpty()
    {
        return !$this->operations;
    }

    /**
     * @return string 12 hexadecimal digits: changes when an operation, a schema or a provider version changes
     */
    public function hash()
    {
        $operations = array();
        foreach ( $this->operations as $id => $operation )
            $operations[$id] = expApiOperation::describe( $operation );
        return substr( sha1( self::VERSION . '|' . json_encode( array( $operations, $this->schemas, $this->sets() ),
                                                               JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) ), 0, 12 );
    }

    /**
     * @param array $operation
     * @param eZUser|null $user null: the console (every operation)
     * @param bool $public a public request: never an internal operation
     * @return bool the user may see and call the operation
     */
    public static function allows( array $operation, $user, $public = false )
    {
        if ( $public && $operation['internal'] )
            return false;
        if ( $user === null )
            return true;
        $policy = $operation['policy'];
        if ( $policy === 'user' && !$user->isRegistered() )
            return false;
        if ( is_array( $policy ) )
        {
            $access = $user->hasAccessTo( $policy[0], $policy[1] );
            if ( !isset( $access['accessWord'] ) || $access['accessWord'] === 'no' )
                return false;
        }
        return !isset( $operation['access'] ) || $operation['access'] === null || (bool)call_user_func( $operation['access'], $user );
    }

    /**
     * @param eZUser|null $user null: the console (everything)
     * @param bool $public
     * @return self the operations the user may call, with the schemas they name
     */
    public function visibleTo( $user, $public = false )
    {
        return $this->filter( function ( array $operation ) use ( $user, $public ) {
            return expApiOperationCatalogue::allows( $operation, $user, $public );
        } );
    }

    /**
     * @param string[] $sets
     * @return self only the operations of these sets, with the schemas they name
     */
    public function onlySets( array $sets )
    {
        return $this->filter( function ( array $operation ) use ( $sets ) {
            return in_array( $operation['set'], $sets, true );
        } );
    }

    /**
     * @param callable $keep function( array $operation ): bool
     * @return self the operations kept, with only the schemas they name (and what those name in turn)
     */
    public function filter( callable $keep )
    {
        $kept = clone $this;
        $kept->operations = array();
        foreach ( $this->operations as $id => $operation )
        {
            if ( $keep( $operation ) )
                $kept->operations[$id] = $operation;
        }
        $needed = array();
        $queue = array();
        foreach ( $kept->operations as $operation )
            $queue = array_merge( $queue, expApiOperation::references( array( $operation['input'], $operation['output'] ) ) );
        while ( $queue )
        {
            $name = array_shift( $queue );
            if ( isset( $needed[$name] ) || !isset( $this->schemas[$name] ) )
                continue;
            $needed[$name] = true;
            $queue = array_merge( $queue, expApiOperation::references( $this->schemas[$name] ) );
        }
        $kept->schemas = array_intersect_key( $this->schemas, $needed );
        return $kept;
    }

    // ------------------------------------------------------------------ OpenAPI

    /**
     * Adds the operations to an OpenAPI document of the content API: a path item per path, a tag per set, the
     * component schemas.
     *
     * @param array $document
     * @return array the document
     */
    public function addToDocument( array $document )
    {
        if ( !$this->operations )
            return $document;
        foreach ( $this->schemas as $name => $schema )
            $document['components']['schemas'][$name] = $schema;
        ksort( $document['components']['schemas'] );
        $codes = array();
        foreach ( $this->operations as $operation )
        {
            $document['paths'][$operation['path']][strtolower( $operation['method'] )] = $this->openApiOperation( $operation );
            foreach ( isset( $operation['problems'] ) ? $operation['problems'] : array() as $named )
                $codes = array_merge( $codes, $named );
        }
        ksort( $document['paths'] );
        // the codes of Problem: those of the core and every code an operation names, plus the catalogue's own
        if ( isset( $document['components']['schemas']['Problem']['properties']['code']['enum'] ) )
        {
            $enum = array_values( array_unique( array_merge( $document['components']['schemas']['Problem']['properties']['code']['enum'],
                                                             self::OWN_PROBLEM_CODES, call_user_func_array( 'array_merge', array_values( self::OWN_STATUS_PROBLEM_CODES ) ), $codes ) ) );
            sort( $enum );
            $document['components']['schemas']['Problem']['properties']['code']['enum'] = $enum;
            // invalid answers the failed checks: the input check as sentences, a form or a profile as field and message
            $document['components']['schemas']['Problem']['properties']['errors'] = array(
                'type' => 'array', 'description' => 'With code invalid (and some others): what failed, as sentences or as field and message.',
                'items' => array( 'oneOf' => array( array( 'type' => 'string' ),
                                                    array( 'type' => 'object', 'required' => array( 'field', 'message' ),
                                                           'properties' => array( 'field' => array( 'type' => 'string' ), 'message' => array( 'type' => 'string' ) ) ) ) ) );
            $document['components']['schemas']['Problem']['properties']['currentVersion'] = array(
                'type' => 'integer', 'description' => 'With code conflict of a publish with expectedVersion: the version published now.' );
        }
        foreach ( $this->sets() as $set => $info )
            $document['tags'][] = array( 'name' => $set, 'description' => $info['description'] );
        $document['x-exponential-operations-hash'] = $this->hash();
        return $document;
    }

    /**
     * @param array $operation
     * @return array the OpenAPI operation object
     */
    public function openApiOperation( array $operation )
    {
        $object = array( 'operationId' => $operation['name'], 'tags' => array( $operation['set'] ), 'summary' => $operation['summary'] );
        if ( $operation['description'] !== '' )
            $object['description'] = $operation['description'];
        $properties = $operation['input']['properties'];
        $required = isset( $operation['input']['required'] ) ? (array)$operation['input']['required'] : array();
        $parameters = array();
        foreach ( $operation['pathParams'] as $name )
            $parameters[] = array( 'name' => $name, 'in' => 'path', 'required' => true, 'schema' => $properties[$name] );
        $body = array_diff_key( $properties, array_flip( $operation['pathParams'] ) );
        if ( $operation['method'] === 'GET' )
        {
            foreach ( $body as $name => $schema )
            {
                $parameter = array( 'name' => $name, 'in' => 'query', 'required' => in_array( $name, $required, true ), 'schema' => $schema );
                if ( isset( $schema['type'] ) && $schema['type'] === 'array' )
                {
                    $parameter['style'] = 'form';
                    $parameter['explode'] = false;
                }
                if ( isset( $schema['description'] ) )
                    $parameter['description'] = $schema['description'];
                $parameters[] = $parameter;
            }
        }
        else if ( $body )
        {
            $bodySchema = $operation['input'];
            $bodySchema['properties'] = $body;
            $bodyRequired = array_values( array_diff( $required, $operation['pathParams'] ) );
            if ( $bodyRequired )
                $bodySchema['required'] = $bodyRequired;
            else
                unset( $bodySchema['required'] );
            $object['requestBody'] = array( 'required' => (bool)$bodyRequired,
                                            'content' => array( 'application/json' => array( 'schema' => $bodySchema ) ) );
        }
        // a change of something with an ETag takes it as If-Match
        if ( !empty( $operation['conditional'] ) && $operation['method'] !== 'GET' )
            $parameters[] = array( '$ref' => '#/components/parameters/IfMatch' );
        if ( $parameters )
            $object['parameters'] = $parameters;
        $headers = array( 'X-Exponential-Schema' => array( '$ref' => '#/components/headers/X-Exponential-Schema' ) );
        if ( !empty( $operation['conditional'] ) )
            $headers = array( 'ETag' => array( '$ref' => '#/components/headers/ETag' ) ) + $headers;
        $responses = array( '200' => array( 'description' => $operation['summary'],
                                            'headers' => $headers,
                                            'content' => array( 'application/json' => array( 'schema' => $operation['output'] ) ) ) );
        if ( $operation['method'] === 'GET' )
            $responses['304'] = array( '$ref' => '#/components/responses/NotModified' );
        $responses['400'] = array( '$ref' => '#/components/responses/BadRequest' );
        $responses['401'] = array( '$ref' => '#/components/responses/Unauthorized' );
        $responses['403'] = array( '$ref' => '#/components/responses/Forbidden' );
        $responses['404'] = array( '$ref' => '#/components/responses/NotFound' );
        $responses['429'] = array( '$ref' => '#/components/responses/TooManyRequests' );
        // the problems the operation names: each status with its codes (code is one of them), plus the codes the
        // catalogue answers itself at that status for every operation (a key without the scope: 403 insufficient_scope)
        foreach ( self::problemsOf( $operation ) as $status => $codes )
            $responses[(string)$status] = array( 'description' => 'A problem: ' . implode( ', ', $codes ) . '.',
                                                 'content' => array( 'application/problem+json' => array( 'schema' => array(
                                                     'allOf' => array( array( '$ref' => '#/components/schemas/Problem' ),
                                                                       array( 'type' => 'object', 'properties' => array( 'code' => array( 'type' => 'string', 'enum' => $codes ) ) ) ) ) ) ) );
        ksort( $responses, SORT_STRING );
        $object['responses'] = $responses;
        if ( $operation['deprecated'] !== null )
        {
            $object['deprecated'] = true;
            $object['description'] = trim( ( isset( $object['description'] ) ? $object['description'] . ' ' : '' ) . 'Deprecated: ' . $operation['deprecated'] );
        }
        $object['x-exponential-operation'] = $operation['id'];
        $object['x-graphql-field'] = ( $operation['kind'] === 'query' ? 'Query.' : 'Mutation.' ) . $operation['name'];
        $object['x-exponential-scope'] = $operation['scope'];
        return $object;
    }

    /**
     * @param array $operation
     * @return array status => the problem codes of the operation at that status: the ones it names, then the
     *         catalogue's own codes of that status (OWN_STATUS_PROBLEM_CODES) it does not name
     */
    public static function problemsOf( array $operation )
    {
        $problems = array();
        foreach ( isset( $operation['problems'] ) ? $operation['problems'] : array() as $status => $codes )
        {
            $own = isset( self::OWN_STATUS_PROBLEM_CODES[(int)$status] ) ? self::OWN_STATUS_PROBLEM_CODES[(int)$status] : array();
            $problems[$status] = array_values( array_unique( array_merge( array_values( (array)$codes ), $own ) ) );
        }
        return $problems;
    }

    // ------------------------------------------------------------------ calls

    /**
     * @param mixed $schema
     * @return array the schema with its component references made local ($defs), for expJsonSchemaValidator
     */
    public function resolvable( $schema )
    {
        $local = function ( $value ) use ( &$local ) {
            if ( !is_array( $value ) )
                return $value;
            foreach ( $value as $key => $item )
            {
                if ( $key === '$ref' && is_string( $item ) && strpos( $item, self::REF ) === 0 )
                    $value[$key] = '#/$defs/' . substr( $item, strlen( self::REF ) );
                else if ( is_array( $item ) )
                    $value[$key] = $local( $item );
            }
            return $value;
        };
        $schema = $local( (array)$schema );
        if ( $this->schemas )
        {
            $defs = array();
            foreach ( $this->schemas as $name => $component )
                $defs[$name] = $local( $component );
            $schema['$defs'] = $defs;
        }
        return $schema;
    }

    /**
     * Turns query parameters (strings) into the types of the input schema of a GET operation. A value that does not
     * fit is kept as it is, for the schema check to refuse.
     *
     * @param array $operation
     * @param array $query parameter => string (or array)
     * @return array
     */
    public static function coerceQuery( array $operation, array $query )
    {
        $input = array();
        foreach ( $operation['input']['properties'] as $name => $schema )
        {
            if ( !array_key_exists( $name, $query ) )
                continue;
            $input[$name] = self::coerce( $query[$name], $schema );
        }
        return $input;
    }

    /**
     * @param mixed $value
     * @param array $schema
     * @return mixed
     */
    protected static function coerce( $value, array $schema )
    {
        $types = isset( $schema['type'] ) ? array_values( array_diff( (array)$schema['type'], array( 'null' ) ) ) : array();
        $type = $types ? $types[0] : null;
        if ( $type === 'array' )
        {
            $items = is_array( $value ) ? $value : ( (string)$value === '' ? array() : explode( ',', (string)$value ) );
            $itemSchema = isset( $schema['items'] ) && is_array( $schema['items'] ) ? $schema['items'] : array();
            return array_values( array_map( function ( $item ) use ( $itemSchema ) { return expApiOperationCatalogue::coerceScalar( $item, $itemSchema ); }, $items ) );
        }
        return self::coerceScalar( $value, $schema );
    }

    /**
     * @param mixed $value
     * @param array $schema
     * @return mixed
     */
    public static function coerceScalar( $value, array $schema )
    {
        if ( !is_string( $value ) )
            return $value;
        $types = isset( $schema['type'] ) ? array_values( array_diff( (array)$schema['type'], array( 'null' ) ) ) : array();
        $type = $types ? $types[0] : null;
        if ( $type === 'integer' && preg_match( '/^-?\d{1,18}$/', $value ) )
            return (int)$value;
        if ( $type === 'number' && is_numeric( $value ) )
            return $value + 0;
        if ( $type === 'boolean' && in_array( strtolower( $value ), array( 'true', '1', 'false', '0' ), true ) )
            return in_array( strtolower( $value ), array( 'true', '1' ), true );
        return $value;
    }

    /**
     * Calls an operation: checks that the user may, that the API key (if any) has the scope, and the input; then runs
     * the handler. Both transports go through here.
     *
     * @param string $id
     * @param array $input
     * @param expApiOperationCall|null $call null: built for the current user (the console: every operation)
     * @return mixed the answer of the handler
     * @throws expApiProblem
     */
    public function run( $id, array $input, $call = null )
    {
        $operation = $this->operation( $id );
        if ( $operation === null )
            throw new expApiProblem( 404, "There is no operation $id here." );
        if ( $call === null )
            $call = new expApiOperationCall( $operation, eZUser::currentUser(), null, false, expApiOperationCall::TRANSPORT_CONSOLE );
        $call->operation = $operation;
        if ( $call->transport !== expApiOperationCall::TRANSPORT_CONSOLE && !self::allows( $operation, $call->user, $call->public ) )
        {
            if ( $call->user->isAnonymous() )
                throw new expApiProblem( 401, 'Sign in to call ' . $id . '.', 'unauthorized' );
            throw new expApiProblem( 403, 'This user may not call ' . $id . '.', 'forbidden' );
        }
        if ( $call->key !== null && !self::keyAllows( $operation, $call->key ) )
            throw new expApiProblem( 403, 'The API key does not have the scope ' . $operation['scope'] . ' this operation needs.', 'insufficient_scope' );
        $errors = expJsonSchemaValidator::validate( $input, $this->resolvable( $operation['input'] ) );
        if ( $errors )
            throw new expApiProblem( 422, 'The input is not valid: ' . implode( '; ', array_slice( $errors, 0, 5 ) ), 'invalid', array( 'errors' => $errors ) );
        try
        {
            $answer = call_user_func( $operation['handler'], $input, $call );
        }
        catch ( expApiProblem $problem )
        {
            throw $problem;
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( $id . ': ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            throw new expApiProblem( 500, 'The operation failed. The error log of the site has the reason.' );
        }
        if ( in_array( 'enabled', self::listSetting( 'ValidateAnswers' ), true ) || self::stringSetting( 'ValidateAnswers' ) === 'enabled' )
        {
            // checked as a client reads it: the JSON of the answer (an empty object is {} there, not a PHP object)
            $wrong = expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $this->resolvable( $operation['output'] ) );
            if ( $wrong )
            {
                eZDebug::writeError( $id . ' answered outside its output schema: ' . implode( '; ', array_slice( $wrong, 0, 5 ) ), __METHOD__ );
                throw new expApiProblem( 500, 'The operation answered outside its contract.', 'contract_violation' );
            }
        }
        return $answer;
    }

    /**
     * @param string $name
     * @return string a setting of rest.ini [ApiOperationSettings]
     */
    public static function stringSetting( $name )
    {
        $ini = eZINI::instance( 'rest.ini' );
        return $ini->hasVariable( 'ApiOperationSettings', $name ) && !is_array( $ini->variable( 'ApiOperationSettings', $name ) )
               ? trim( (string)$ini->variable( 'ApiOperationSettings', $name ) ) : '';
    }

    /**
     * @param array $operation
     * @param expApiKey $key
     * @return bool the key has the scope of the operation (graphql:read counts as read, graphql:write as edit)
     */
    public static function keyAllows( array $operation, $key )
    {
        $scopes = $key->scopeList();
        if ( in_array( $operation['scope'], $scopes, true ) )
            return true;
        if ( $operation['scope'] === 'read' && in_array( 'graphql:read', $scopes, true ) )
            return true;
        if ( $operation['scope'] === 'edit' && in_array( 'graphql:write', $scopes, true ) )
            return true;
        return false;
    }
}

?>
