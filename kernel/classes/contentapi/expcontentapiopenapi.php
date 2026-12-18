<?php
/**
 * The OpenAPI 3.1 document of the content REST API, generated from the content classes (the class catalogue the
 * GraphQL schema is generated from, with the same exposure settings of graphql.ini). Every class has its own
 * component schemas: <Name> (the content, with classIdentifier as discriminator), <Name>Fields (a property per
 * attribute, typed by its datatype through expContentApiFieldMapper), <Name>Page, and its own typed list operation
 * (list<Name>Items). Content is the union of all class schemas.
 *
 * Component names are the GraphQL type names in PascalCase (x-graphql-type keeps the GraphQL name), so generated
 * clients in PHP, Dart, Swift and TypeScript get the same names; a name that clashes with a core component, ignoring
 * case, gets "Content" appended.
 *
 * The schema hash (12 hexadecimal digits) is the hash of the document without its server address: it changes when a
 * class, an attribute, the naming or this generator changes, and only then. It is in info.version
 * (1.0.0+<hash>), x-exponential-schema-hash and the X-Exponential-Schema header of every answer of the API.
 *
 * The document of an empty catalogue is the core: the value types, ContentBase, Location, pages, errors
 * (exp:api:openapi:export --core; committed as share/api/exponential-core.openapi.json).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expContentApiOpenApi
{
    /** The version of this generator: a new one changes every hash. */
    const GENERATOR = 1;

    /** @var expGraphQLClassCatalogue */
    protected $catalogue;

    /** @var expGraphQLNaming */
    protected $naming;

    /** @var array component name => class identifier */
    protected $names = array();

    /** @var array|null the document without servers */
    protected $document = null;

    /** @var expApiOperationCatalogue|null the operations of the feature sets (expApiOperationCatalogue::addToDocument()) */
    protected $operations = null;

    /** @var bool the operations are those of every set, switched on or not (the core document) */
    protected $optionalOperations = false;

    /**
     * @param expGraphQLClassCatalogue $catalogue
     * @param expGraphQLNaming $naming
     */
    public function __construct( expGraphQLClassCatalogue $catalogue, expGraphQLNaming $naming )
    {
        $this->catalogue = $catalogue;
        $this->naming = $naming;
        $taken = array();
        foreach ( array_keys( self::coreSchemas() ) as $core )
            $taken[strtolower( $core )] = true;
        $graphql = array();
        foreach ( $catalogue->identifiers() as $identifier )
        {
            // the GraphQL type name of the class (unique as the schema builder makes it)
            $type = $naming->typeName( $identifier );
            $uniqueType = $type;
            for ( $n = 2; isset( $graphql[$uniqueType] ); $n++ )
                $uniqueType = $type . '_' . $n;
            $graphql[$uniqueType] = $identifier;

            $name = expGraphQLNaming::pascal( $uniqueType );
            if ( $name === '' || ctype_digit( $name[0] ) )
                $name = 'Class' . $name;
            foreach ( array( '', 'Fields', 'Page' ) as $suffix )
            {
                if ( isset( $taken[strtolower( $name . $suffix )] ) )
                {
                    $name .= 'Content';
                    break;
                }
            }
            $unique = $name;
            for ( $n = 2; isset( $taken[strtolower( $unique )] ) || isset( $taken[strtolower( $unique . 'Fields' )] ) || isset( $taken[strtolower( $unique . 'Page' )] ); $n++ )
                $unique = $name . $n;
            foreach ( array( '', 'Fields', 'Page' ) as $suffix )
                $taken[strtolower( $unique . $suffix )] = true;
            $this->names[$unique] = array( 'identifier' => $identifier, 'graphql' => $uniqueType );
        }
    }

    /**
     * The document of the current siteaccess (classes from the catalogue cache, naming of graphql.ini).
     *
     * @return self
     */
    public static function fromSettings()
    {
        $generator = new self( expGraphQLClassCatalogue::cached(), expGraphQLNaming::fromSettings() );
        return class_exists( 'expApiOperationCatalogue' ) ? $generator->withOperations( expApiOperationCatalogue::fromSettings() ) : $generator;
    }

    /**
     * The content API alone: no classes and no operations of feature sets (what core() was before 6.0.15). The base a
     * catalogue of operations is added to (exp:api:operations:export, the tests of the sets).
     *
     * @return self
     */
    public static function contentApi()
    {
        return new self( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming() );
    }

    /**
     * The feature sets whose operations the core document carries: what the editor mode of an app needs besides the
     * reads (drafts, publish and discard, versions and approvals; uploads; what the user may do). Every other set is in
     * the extended document only.
     */
    const CORE_SETS = array( 'access', 'editorial', 'media' );

    /**
     * The core document, the one every generated client is made from (share/api/exponential-core.openapi.json): no
     * classes, the content API, and the operations of the feature sets in CORE_SETS as optional operations. A set a
     * site has not switched on (rest.ini [ApiOperationSettings] EnabledSetList[]) answers its operations with 404;
     * each operation names its set (x-exponential-feature-set). Kept small, so a client on a small platform can carry
     * it; the other sets are in extended().
     *
     * @return self
     */
    public static function core()
    {
        $generator = new self( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming() );
        if ( class_exists( 'expApiOperationCatalogue' ) )
            $generator->withOperations( expApiOperationCatalogue::kernelReference()->onlySets( self::CORE_SETS ), true );
        return $generator;
    }

    /**
     * The extended document (share/api/exponential-extended.openapi.json): the core document plus the operations of
     * every other feature set of the kernel (notifications, users, cache, health, account, analytics ...), with the
     * same schemas. Clients that can carry it generate from it; the others from core().
     *
     * @return self
     */
    public static function extended()
    {
        $generator = new self( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming() );
        if ( class_exists( 'expApiOperationCatalogue' ) )
            $generator->withOperations( expApiOperationCatalogue::kernelReference(), true );
        return $generator;
    }

    /**
     * Adds the operations of the feature sets to the document (the paths, tags and schemas of the operations, which
     * count in the hash). The core document has none.
     *
     * @param expApiOperationCatalogue $operations
     * @return self
     */
    public function withOperations( expApiOperationCatalogue $operations, $optional = false )
    {
        $this->operations = $operations;
        $this->optionalOperations = (bool)$optional;
        $this->document = null;
        return $this;
    }

    /**
     * @return array component name => array( identifier, graphql )
     */
    public function classNames()
    {
        return $this->names;
    }

    /**
     * @param string $serverUrl the address of the API (https://www.example.com/api/content/v1); '' for none
     * @param string $title
     * @return array the OpenAPI document
     */
    public function document( $serverUrl = '', $title = '' )
    {
        $document = $this->build();
        $hash = $this->hash();
        $document['info']['version'] = expContentApi::VERSION . '.0.0+' . $hash;
        $document['info']['x-exponential-schema-hash'] = $hash;
        if ( $title !== '' )
            $document['info']['title'] = $title;
        if ( $serverUrl !== '' )
            $document = array_slice( $document, 0, 2, true ) + array( 'servers' => array( array( 'url' => rtrim( $serverUrl, '/' ) ) ) ) + array_slice( $document, 2, null, true );
        return $document;
    }

    /**
     * @param string $serverUrl
     * @param string $title
     * @return string the document as JSON (pretty, stable key order)
     */
    public function json( $serverUrl = '', $title = '' )
    {
        return json_encode( $this->document( $serverUrl, $title ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n";
    }

    /**
     * @return string 12 hexadecimal digits: the hash of the document without servers and version
     */
    public function hash()
    {
        return substr( sha1( self::GENERATOR . '|' . json_encode( $this->build(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) ), 0, 12 );
    }

    /**
     * @return array the document without servers, hash and version
     */
    protected function build()
    {
        if ( $this->document !== null )
            return $this->document;
        $mapper = new expContentApiFieldMapper();
        $schemas = self::coreSchemas();
        $paths = self::corePaths();
        $union = array();
        $mapping = array();
        foreach ( $this->names as $name => $info )
        {
            $class = $this->catalogue->classByIdentifier( $info['identifier'] );
            $properties = array();
            $identifiers = array();
            foreach ( $class['attributes'] as $attribute )
                $identifiers[] = (string)$attribute['identifier'];
            foreach ( $class['attributes'] as $attribute )
            {
                $property = $mapper->schema( $attribute );
                // graphql.ini DeprecatedFieldList[]: deprecated here, @deprecated in the GraphQL schema
                if ( isset( $attribute['deprecated'] ) && $attribute['deprecated'] !== '' )
                {
                    $property['deprecated'] = true;
                    $property['description'] .= ' Deprecated: ' . $attribute['deprecated'];
                }
                // graphql.ini AnonymousHiddenDatatypeList[] (an e-mail address): null for an anonymous request, as in GraphQL
                if ( !expGraphQLClassCatalogue::isAnonymousReadable( $attribute ) )
                {
                    $description = isset( $property['description'] ) ? (string)$property['description'] : '';
                    unset( $property['description'] );
                    if ( !( isset( $property['type'] ) && is_array( $property['type'] ) && in_array( 'null', $property['type'], true ) ) )
                        $property = expContentApiFieldMapper::nullable( $property );
                    $property = array( 'description' => trim( $description . ' Read by signed-in requests only (null for an anonymous request).' ) ) + $property;
                }
                $properties[(string)$attribute['identifier']] = $property;
                // a structured form beside the old one (eztags: the list of tags; the string stays, deprecated)
                $companions = expContentApiFieldMapper::companions( $attribute, $identifiers );
                if ( $companions )
                {
                    $properties[(string)$attribute['identifier']]['deprecated'] = true;
                    $properties[(string)$attribute['identifier']]['description'] .= ' Deprecated since 6.0.15: the serialized form; read '
                                                                                   . implode( ', ', array_keys( $companions ) ) . ' instead.';
                    $properties += $companions;
                }
            }
            $schemas[$name . 'Fields'] = array( 'type' => 'object',
                                                'description' => 'The fields of ' . $class['name'] . ' (' . $info['identifier'] . '), by attribute identifier.',
                                                'required' => array_keys( $properties ),
                                                'properties' => $properties ? $properties : new stdClass() );
            $base = self::contentBaseProperties();
            $base['classIdentifier'] = array( 'type' => 'string', 'enum' => array( $info['identifier'] ) );
            $base['fields'] = expContentApiFieldMapper::ref( $name . 'Fields' );
            $description = (string)$class['name'] . ( isset( $class['description'] ) && $class['description'] !== '' ? ': ' . $class['description'] : '' );
            $schemas[$name] = array( 'type' => 'object',
                                     'description' => trim( $description . ' (class ' . $info['identifier'] . ( !empty( $class['container'] ) ? ', a container' : '' ) . ')' ),
                                     'required' => array_keys( $base ),
                                     'properties' => $base,
                                     'x-exponential-class' => $info['identifier'],
                                     'x-graphql-type' => $info['graphql'] );
            $schemas[$name . 'Page'] = self::pageSchema( expContentApiFieldMapper::ref( $name ), 'A page of ' . $class['name'] . ' items.' );
            $union[] = expContentApiFieldMapper::ref( $name );
            $mapping[$info['identifier']] = expContentApiFieldMapper::REF . $name;

            $paths['/classes/' . $info['identifier'] . '/items'] = array( 'get' => array(
                'operationId' => 'list' . $name . 'Items',
                'tags' => array( 'classes' ),
                'summary' => 'The ' . $class['name'] . ' items the user may read.',
                'parameters' => array( self::parameterRef( 'Language' ), self::parameterRef( 'ImageAliases' ), self::parameterRef( 'Limit' ),
                                       self::parameterRef( 'Offset' ), self::parameterRef( 'Cursor' ), self::parameterRef( 'Sort' ),
                                       self::parameterRef( 'Order' ), self::parameterRef( 'Parent' ) ),
                'responses' => self::responses( $name . 'Page', true ) ) );
        }
        // Content: one of the classes, told apart by classIdentifier (ContentBase when there are none)
        $schemas['Content'] = $union
            ? array( 'description' => 'Content of any class, told apart by classIdentifier.', 'oneOf' => $union,
                     'discriminator' => array( 'propertyName' => 'classIdentifier', 'mapping' => $mapping ) )
            // without classes: the properties of ContentBase themselves, not allOf. OpenAPI Generator dropped the 3.1
            // nullable types ("type": ["string", "null"]) when it copied a property out of allOf, so the generated
            // Content said published, location ... are never null, and real answers failed to decode
            : array( 'description' => 'Content of any class.' ) + array_diff_key( $schemas['ContentBase'], array( 'description' => true ) );
        ksort( $schemas );
        ksort( $paths );
        $this->document = array(
            'openapi' => expContentApi::OPENAPI_VERSION,
            'info' => array( 'title' => 'Exponential content API',
                             'description' => 'The content REST API of an Exponential site, generated from its content classes. Version ' . expContentApi::VERSION
                                              . ' of the API; the build metadata of info.version is the schema hash.',
                             'version' => '',
                             'license' => array( 'name' => 'GPL-2.0-or-later', 'identifier' => 'GPL-2.0-or-later' ) ),
            'security' => array( new stdClass(), array( 'bearer' => array() ) ),
            'tags' => array( array( 'name' => 'contract', 'description' => 'The contract: versions, hashes, this document.' ),
                             array( 'name' => 'content', 'description' => 'Content and locations.' ),
                             array( 'name' => 'classes', 'description' => 'The content classes and their items.' ) ),
            'paths' => $paths,
            'components' => array( 'schemas' => $schemas,
                                   'parameters' => self::parameters(),
                                   'responses' => self::sharedResponses(),
                                   'headers' => self::headers(),
                                   'securitySchemes' => array( 'bearer' => array( 'type' => 'http', 'scheme' => 'bearer',
                                                                                  'description' => 'A personal API key (expk_...) with the scope read or graphql:read, or an OAuth2 access token. Without it the request runs as the anonymous user.' ) ) ),
            'x-exponential-api-version' => expContentApi::VERSION,
        );
        if ( $this->operations !== null )
        {
            $coreProblem = $this->document['components']['schemas']['Problem'];
            $this->document = $this->operations->addToDocument( $this->document );
            if ( $this->optionalOperations )
                $this->document = self::markOptional( $this->document, $coreProblem );
        }
        $this->document = self::withConditionalGets( $this->document );
        return $this->document;
    }

    /**
     * Every GET that can answer 304 takes If-None-Match: the server compares the ETag of each 200 answer (lists too), and
     * a generated client needs the header as a parameter to send it.
     *
     * @param array $document
     * @return array
     */
    protected static function withConditionalGets( array $document )
    {
        foreach ( $document['paths'] as $path => $item )
        {
            if ( !isset( $item['get']['responses']['304'] ) )
                continue;
            $parameters = isset( $item['get']['parameters'] ) ? $item['get']['parameters'] : array();
            $has = false;
            foreach ( $parameters as $parameter )
            {
                if ( ( isset( $parameter['$ref'] ) && $parameter['$ref'] === '#/components/parameters/IfNoneMatch' )
                     || ( isset( $parameter['name'], $parameter['in'] ) && strcasecmp( $parameter['name'], 'If-None-Match' ) === 0 && $parameter['in'] === 'header' ) )
                    $has = true;
            }
            if ( !$has )
            {
                $parameters[] = self::parameterRef( 'IfNoneMatch' );
                $document['paths'][$path]['get']['parameters'] = $parameters;
            }
        }
        return $document;
    }

    /**
     * Marks the feature-set operations of a document as optional: their set, and the 404 a site answers while the set
     * is off.
     *
     * @param array $document
     * @return array
     */
    protected static function markOptional( array $document, array $coreProblem )
    {
        // The core Problem stays as it was (its code enum is part of the contract of the content API); the operations
        // answer OperationProblem, the Problem with every code the operations name. Their responses name the codes in
        // the description instead of allOf [Problem, {code: enum}], which generators could not take apart.
        $document['components']['schemas']['OperationProblem'] = array( 'description' => 'A problem answered by an operation of a feature set (RFC 9457); code is one of the codes the operation names.' )
                                                                 + array_diff_key( $document['components']['schemas']['Problem'], array( 'description' => true ) );
        $document['components']['schemas']['Problem'] = $coreProblem;
        ksort( $document['components']['schemas'] );
        foreach ( $document['paths'] as $path => $item )
        {
            foreach ( $item as $method => $operation )
            {
                if ( !is_array( $operation ) || !isset( $operation['x-exponential-operation'], $operation['tags'][0] ) )
                    continue;
                $set = (string)$operation['tags'][0];
                $note = 'Optional: part of the feature set ' . $set . '; a site that has not switched it on (rest.ini '
                      . '[ApiOperationSettings] EnabledSetList[]) answers 404.';
                $operation['description'] = trim( ( isset( $operation['description'] ) ? $operation['description'] . ' ' : '' ) . $note );
                $operation['x-exponential-feature-set'] = $set;
                $responses = isset( $operation['responses'] ) && is_array( $operation['responses'] ) ? $operation['responses'] : array();
                foreach ( $responses as $status => $response )
                {
                    if ( !isset( $response['content']['application/problem+json']['schema']['allOf'] ) )
                        continue;
                    $codes = array();
                    foreach ( $response['content']['application/problem+json']['schema']['allOf'] as $part )
                        if ( isset( $part['properties']['code']['enum'] ) )
                            $codes = $part['properties']['code']['enum'];
                    $operation['responses'][$status]['content']['application/problem+json']['schema']
                        = array( '$ref' => '#/components/schemas/OperationProblem' ) + ( $codes ? array( 'description' => 'code: ' . implode( ', ', $codes ) . '.' ) : array() );
                }
                $document['paths'][$path][$method] = $operation;
            }
        }
        return $document;
    }

    /**
     * @return array the properties every content has
     */
    public static function contentBaseProperties()
    {
        $nInt = array( 'type' => array( 'integer', 'null' ) );
        $nString = array( 'type' => array( 'string', 'null' ) );
        return array( 'id' => array( 'type' => 'integer', 'description' => 'The content object id.' ),
                      'remoteId' => array( 'type' => 'string' ),
                      'classIdentifier' => array( 'type' => 'string' ),
                      'className' => array( 'type' => 'string' ),
                      'name' => array( 'type' => 'string', 'description' => 'The name, in the translation read.' ),
                      'language' => array( 'type' => 'string', 'description' => 'The translation the fields are read in (eng-GB).' ),
                      'languages' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ) ),
                      'mainLanguage' => array( 'type' => 'string' ),
                      'published' => $nString + array( 'format' => 'date-time' ),
                      'modified' => $nString + array( 'format' => 'date-time' ),
                      'ownerId' => $nInt,
                      'sectionId' => $nInt,
                      'mainLocationId' => $nInt,
                      'url' => $nString + array( 'description' => 'The address on the site, in this siteaccess.' ),
                      'location' => expContentApiFieldMapper::nullable( expContentApiFieldMapper::ref( 'Location' ) ),
                      'href' => array( 'type' => 'string', 'description' => 'This content in the API.' ),
                      'fields' => array( 'type' => 'object', 'additionalProperties' => true ) );
    }

    /**
     * @param array $item
     * @param string $description
     * @return array
     */
    protected static function pageSchema( array $item, $description )
    {
        return array( 'type' => 'object', 'description' => $description,
                      'required' => array( 'items', 'total', 'limit', 'offset', 'nextCursor', 'links' ),
                      'properties' => array( 'items' => array( 'type' => 'array', 'items' => $item ),
                                             'total' => array( 'type' => 'integer' ),
                                             'limit' => array( 'type' => 'integer' ),
                                             'offset' => array( 'type' => 'integer' ),
                                             'nextCursor' => array( 'type' => array( 'string', 'null' ), 'description' => 'Pass as cursor for the next page; null on the last.' ),
                                             'links' => expContentApiFieldMapper::ref( 'PageLinks' ) ) );
    }

    /**
     * @return array the schemas that do not depend on the classes
     */
    public static function coreSchemas()
    {
        $nString = array( 'type' => array( 'string', 'null' ) );
        $string = array( 'type' => 'string' );
        $base = self::contentBaseProperties();
        $schemas = expContentApiFieldMapper::valueSchemas() + array(
            'ContentBase' => array( 'type' => 'object', 'description' => 'What every content has; the fields depend on its class.',
                                    'required' => array_keys( $base ), 'properties' => $base ),
            'Content' => array(),
            'Location' => array( 'type' => 'object', 'description' => 'A location of the content tree (a node).',
                                 'required' => array( 'id', 'remoteId', 'parentId', 'contentId', 'depth', 'pathString', 'priority', 'hidden', 'invisible', 'urlAlias', 'href', 'childrenHref' ),
                                 'properties' => array( 'id' => array( 'type' => 'integer' ), 'remoteId' => $nString,
                                                        'parentId' => array( 'type' => array( 'integer', 'null' ) ),
                                                        'contentId' => array( 'type' => 'integer' ), 'depth' => array( 'type' => 'integer' ),
                                                        'pathString' => $string, 'priority' => array( 'type' => 'integer' ),
                                                        'hidden' => array( 'type' => 'boolean' ), 'invisible' => array( 'type' => 'boolean' ),
                                                        'urlAlias' => $nString, 'href' => $string, 'childrenHref' => $string ) ),
            'PageLinks' => array( 'type' => 'object', 'required' => array( 'self', 'next', 'prev' ),
                                  'properties' => array( 'self' => $string, 'next' => $nString, 'prev' => $nString ) ),
            'ContentPage' => self::pageSchema( expContentApiFieldMapper::ref( 'Content' ), 'A page of content of any class.' ),
            'Problem' => array( 'type' => 'object', 'description' => 'An error (RFC 9457, application/problem+json).',
                                'required' => array( 'type', 'title', 'status', 'code' ),
                                'properties' => array( 'type' => $string, 'title' => $string, 'status' => array( 'type' => 'integer' ),
                                                       'detail' => $nString, 'code' => array( 'type' => 'string',
                                                           'enum' => array( 'bad_request', 'unauthorized', 'forbidden', 'not_found', 'not_acceptable', 'rate_limited', 'disabled', 'internal' ) ),
                                                       'requestId' => $nString ) ),
            'Version' => array( 'type' => 'object', 'description' => 'The contract: versions and hashes, to detect drift.',
                                'required' => array( 'api', 'apiVersions', 'openapi', 'schemaHash', 'graphql', 'kernel', 'siteaccess', 'classes' ),
                                'properties' => array(
                                    'api' => array( 'type' => 'integer', 'description' => 'The major version of this API.' ),
                                    'apiVersions' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ),
                                    'openapi' => array( 'type' => 'object', 'required' => array( 'version', 'url', 'hash' ),
                                                        'properties' => array( 'version' => $string, 'url' => $string, 'hash' => $string ) ),
                                    'schemaHash' => array( 'type' => 'string', 'description' => 'The hash of the OpenAPI document (X-Exponential-Schema).' ),
                                    'graphql' => array( 'type' => 'object', 'required' => array( 'enabled', 'url', 'sdlUrl', 'schemaHash' ),
                                                        'properties' => array( 'enabled' => array( 'type' => 'boolean' ), 'url' => $string, 'sdlUrl' => $string,
                                                                               'schemaHash' => $nString ) ),
                                    'kernel' => $string, 'siteaccess' => $string, 'classes' => array( 'type' => 'integer' ) ) ),
            'ContentClassField' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'datatype', 'required', 'translatable', 'searchable' ),
                                          'properties' => array( 'identifier' => $string, 'name' => $string, 'description' => $nString, 'datatype' => $string,
                                                                 'required' => array( 'type' => 'boolean' ), 'translatable' => array( 'type' => 'boolean' ),
                                                                 'searchable' => array( 'type' => 'boolean' ),
                                                                 'options' => array( 'type' => 'array', 'items' => expContentApiFieldMapper::ref( 'SelectionOption' ) ) ) ),
            'ContentClass' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'schema', 'graphqlType', 'container', 'fields', 'itemsHref' ),
                                     'properties' => array( 'identifier' => $string, 'name' => $string, 'description' => $nString,
                                                            'schema' => array( 'type' => 'string', 'description' => 'Its component schema in this document.' ),
                                                            'graphqlType' => $string, 'container' => array( 'type' => 'boolean' ),
                                                            'fields' => array( 'type' => 'array', 'items' => expContentApiFieldMapper::ref( 'ContentClassField' ) ),
                                                            'itemsHref' => $string ) ),
            'ContentClassList' => array( 'type' => 'object', 'required' => array( 'items', 'schemaHash' ),
                                         'properties' => array( 'items' => array( 'type' => 'array', 'items' => expContentApiFieldMapper::ref( 'ContentClass' ) ),
                                                                'schemaHash' => $string ) ),
        );
        return $schemas;
    }

    /**
     * @param string $name
     * @return array
     */
    protected static function parameterRef( $name )
    {
        return array( '$ref' => '#/components/parameters/' . $name );
    }

    /**
     * @return array the shared parameters
     */
    protected static function parameters()
    {
        $query = function ( $name, $description, array $schema ) {
            return array( 'name' => $name, 'in' => 'query', 'required' => false, 'description' => $description, 'schema' => $schema );
        };
        return array(
            'Language' => $query( 'lang', 'The translation to read (eng-GB); default: the siteaccess languages in order.', array( 'type' => 'string' ) ),
            'ImageAliases' => $query( 'imageAliases', 'Comma separated image aliases each image field lists (default rest.ini ImageAliases[]).', array( 'type' => 'string' ) ),
            'Limit' => $query( 'limit', 'Items per page (rest.ini DefaultLimit, at most MaxLimit).', array( 'type' => 'integer', 'minimum' => 1 ) ),
            'Offset' => $query( 'offset', 'Items to skip.', array( 'type' => 'integer', 'minimum' => 0 ) ),
            'Cursor' => $query( 'cursor', 'The nextCursor of the page before (instead of offset).', array( 'type' => 'string' ) ),
            'Sort' => $query( 'sort', 'What the list is sorted by; default: the sorting of the parent location.',
                              array( 'type' => 'string', 'enum' => array_keys( expGraphQLRepository::SORT_FIELDS ) ) ),
            'Order' => $query( 'order', 'ASC or DESC (with sort).', array( 'type' => 'string', 'enum' => array( 'ASC', 'DESC' ) ) ),
            'Parent' => $query( 'parentLocationId', 'Only items below this location (default: the root of the siteaccess).', array( 'type' => 'integer' ) ),
            'IfNoneMatch' => array( 'name' => 'If-None-Match', 'in' => 'header', 'required' => false,
                                    'description' => 'The ETag of an answer the client has: 304 when it is still current.', 'schema' => array( 'type' => 'string' ) ),
            'IfMatch' => array( 'name' => 'If-Match', 'in' => 'header', 'required' => false,
                                'description' => 'The ETag of what the change is about, as the client read it: 412 precondition_failed when it changed since. Without it the change is not checked.',
                                'schema' => array( 'type' => 'string' ) ),
        );
    }

    /**
     * @return array the shared headers
     */
    protected static function headers()
    {
        $string = array( 'schema' => array( 'type' => 'string' ) );
        return array( 'ETag' => array( 'description' => 'The version of this answer, for If-None-Match (and, where an operation takes it, If-Match).' ) + $string,
                      'X-Exponential-Schema' => array( 'description' => 'The schema hash of the OpenAPI document the answer follows.' ) + $string,
                      'X-Exponential-Cache-Tags' => array( 'description' => 'The cache tags of the answer, for purging.' ) + $string );
    }

    /**
     * @return array the shared responses
     */
    protected static function sharedResponses()
    {
        $problem = function ( $description ) {
            return array( 'description' => $description,
                          'content' => array( 'application/problem+json' => array( 'schema' => expContentApiFieldMapper::ref( 'Problem' ) ) ) );
        };
        return array( 'NotModified' => array( 'description' => 'Not modified: the ETag of If-None-Match is current.' ),
                      'BadRequest' => $problem( 'A parameter is not valid.' ),
                      'Unauthorized' => $problem( 'The key or token is not valid.' ),
                      'Forbidden' => $problem( 'Not allowed for this user.' ),
                      'NotFound' => $problem( 'Not there, or not readable by this user.' ),
                      'TooManyRequests' => $problem( 'Over the rate limit; see Retry-After.' ) );
    }

    /**
     * @param string $schema the component of a 200 answer
     * @param bool $notFound whether a 404 is possible
     * @return array
     */
    protected static function responses( $schema, $notFound )
    {
        $responses = array( '200' => array( 'description' => 'OK',
                                            'headers' => array( 'ETag' => array( '$ref' => '#/components/headers/ETag' ),
                                                                'X-Exponential-Schema' => array( '$ref' => '#/components/headers/X-Exponential-Schema' ),
                                                                'X-Exponential-Cache-Tags' => array( '$ref' => '#/components/headers/X-Exponential-Cache-Tags' ) ),
                                            'content' => array( 'application/json' => array( 'schema' => expContentApiFieldMapper::ref( $schema ) ) ) ),
                            '304' => array( '$ref' => '#/components/responses/NotModified' ),
                            '400' => array( '$ref' => '#/components/responses/BadRequest' ),
                            '401' => array( '$ref' => '#/components/responses/Unauthorized' ),
                            '429' => array( '$ref' => '#/components/responses/TooManyRequests' ) );
        if ( $notFound )
            $responses['404'] = array( '$ref' => '#/components/responses/NotFound' );
        return $responses;
    }

    /**
     * @return array the paths that do not depend on the classes
     */
    protected static function corePaths()
    {
        $content = array( self::parameterRef( 'Language' ), self::parameterRef( 'ImageAliases' ), self::parameterRef( 'IfNoneMatch' ) );
        $list = array( self::parameterRef( 'Language' ), self::parameterRef( 'ImageAliases' ), self::parameterRef( 'Limit' ),
                       self::parameterRef( 'Offset' ), self::parameterRef( 'Cursor' ) );
        $path = function ( $name, $description, $schema = array( 'type' => 'integer' ) ) {
            return array( 'name' => $name, 'in' => 'path', 'required' => true, 'description' => $description, 'schema' => $schema );
        };
        return array(
            '/version' => array( 'get' => array( 'operationId' => 'getVersion', 'tags' => array( 'contract' ),
                                                 'summary' => 'The API version, the kernel version and the schema hashes.',
                                                 'responses' => self::responses( 'Version', false ) ) ),
            '/openapi.json' => array( 'get' => array( 'operationId' => 'getOpenApiDocument', 'tags' => array( 'contract' ),
                                                      'summary' => 'This document (also at /api/openapi.json).',
                                                      'responses' => array( '200' => array( 'description' => 'The OpenAPI document.',
                                                                                            'content' => array( 'application/json' => array( 'schema' => array( 'type' => 'object' ) ) ) ),
                                                                            '304' => array( '$ref' => '#/components/responses/NotModified' ),
                                                                            '403' => array( '$ref' => '#/components/responses/Forbidden' ) ) ) ),
            '/classes' => array( 'get' => array( 'operationId' => 'listClasses', 'tags' => array( 'classes' ),
                                                 'summary' => 'The content classes of the API and their fields.',
                                                 'responses' => self::responses( 'ContentClassList', false ) + array( '403' => array( '$ref' => '#/components/responses/Forbidden' ) ) ) ),
            '/classes/{identifier}' => array( 'get' => array( 'operationId' => 'getClass', 'tags' => array( 'classes' ), 'summary' => 'One content class.',
                                                              'parameters' => array( $path( 'identifier', 'The class identifier.', array( 'type' => 'string' ) ) ),
                                                              'responses' => self::responses( 'ContentClass', true ) + array( '403' => array( '$ref' => '#/components/responses/Forbidden' ) ) ) ),
            '/content/{contentId}' => array( 'get' => array( 'operationId' => 'getContent', 'tags' => array( 'content' ), 'summary' => 'Content by its id.',
                                                             'parameters' => array_merge( array( $path( 'contentId', 'The content object id.' ) ), $content ),
                                                             'responses' => self::responses( 'Content', true ) ) ),
            '/content/remote/{remoteId}' => array( 'get' => array( 'operationId' => 'getContentByRemoteId', 'tags' => array( 'content' ), 'summary' => 'Content by its remote id.',
                                                                   'parameters' => array_merge( array( $path( 'remoteId', 'The remote id of the content object.', array( 'type' => 'string' ) ) ), $content ),
                                                                   'responses' => self::responses( 'Content', true ) ) ),
            '/locations/{locationId}' => array( 'get' => array( 'operationId' => 'getLocation', 'tags' => array( 'content' ), 'summary' => 'The content at a location.',
                                                                'parameters' => array_merge( array( $path( 'locationId', 'The location (node) id.' ) ), $content ),
                                                                'responses' => self::responses( 'Content', true ) ) ),
            '/locations/{locationId}/children' => array( 'get' => array( 'operationId' => 'listChildren', 'tags' => array( 'content' ), 'summary' => 'The content below a location.',
                                                                         'parameters' => array_merge( array( $path( 'locationId', 'The location (node) id.' ) ), $list,
                                                                             array( self::parameterRef( 'Sort' ), self::parameterRef( 'Order' ),
                                                                                    array( 'name' => 'class', 'in' => 'query', 'required' => false,
                                                                                           'description' => 'Comma separated class identifiers: only these.', 'schema' => array( 'type' => 'string' ) ),
                                                                                    array( 'name' => 'depth', 'in' => 'query', 'required' => false,
                                                                                           'description' => 'How deep (default 1: the children).', 'schema' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 10 ) ) ) ),
                                                                         'responses' => self::responses( 'ContentPage', true ) ) ),
            '/resolve' => array( 'get' => array( 'operationId' => 'resolvePath', 'tags' => array( 'content' ), 'summary' => 'The content at a URL alias of the site (/about/company).',
                                                 // urlAlias since 6.0.15: a parameter named path collided with the local variable of the
                                                 // request path in generated clients (the Dart client sent path=/resolve); path stays,
                                                 // deprecated, for one release, and urlAlias wins when both are sent
                                                 'description' => 'Send urlAlias; path is the same parameter under its old name, deprecated. One of them is required (400 without).',
                                                 'parameters' => array_merge( array( array( 'name' => 'urlAlias', 'in' => 'query', 'required' => false,
                                                                                            'description' => 'The URL alias; / is the root of the siteaccess.', 'schema' => array( 'type' => 'string' ) ),
                                                                                     array( 'name' => 'path', 'in' => 'query', 'required' => false, 'deprecated' => true,
                                                                                            'description' => 'Deprecated since 6.0.15, use urlAlias: the URL alias; urlAlias wins when both are sent.',
                                                                                            'schema' => array( 'type' => 'string' ) ) ), $content ),
                                                 'responses' => self::responses( 'Content', true ) ) ),
            '/search' => array( 'get' => array( 'operationId' => 'search', 'tags' => array( 'content' ), 'summary' => 'Search with the search engine of the site.',
                                                'parameters' => array_merge( array( array( 'name' => 'q', 'in' => 'query', 'required' => true, 'description' => 'The words to search for.',
                                                                                           'schema' => array( 'type' => 'string' ) ),
                                                                                    array( 'name' => 'class', 'in' => 'query', 'required' => false,
                                                                                           'description' => 'Comma separated class identifiers: only these.', 'schema' => array( 'type' => 'string' ) ),
                                                                                    self::parameterRef( 'Parent' ) ), $list ),
                                                'responses' => self::responses( 'ContentPage', false ) ) ),
        );
    }

    /**
     * The document of the current siteaccess as a user may read it, as JSON without servers, from a cache file when the
     * classes and the settings are those it was made from (keyed by the catalogue, which every class store renews, the
     * classes the user may read and the version of this generator).
     *
     * @param eZUser|null $user null: every class of the API (the console)
     * @param bool $public a public request: never the internal classes (expGraphQLClassCatalogue::readableBy())
     * @return array array( JSON, hash )
     */
    public static function cachedJson( $user = null, $public = false )
    {
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $user, $public );
        $naming = expGraphQLNaming::fromSettings();
        $operations = class_exists( 'expApiOperationCatalogue' ) ? expApiOperationCatalogue::fromSettings()->visibleTo( $user, $public ) : null;
        $key = substr( sha1( json_encode( array( self::GENERATOR, $catalogue->hash(), $catalogue->identifiers(), $naming->style(), expGraphQL::currentSiteAccess(),
                                                 $operations !== null ? $operations->hash() : '' ) ) ), 0, 20 );
        $dir = expGraphQLClassCatalogue::cacheDirectory();
        $file = $dir . '/openapi-' . $key . '.php';
        if ( is_file( $file ) )
        {
            $cached = include $file;
            if ( is_array( $cached ) && isset( $cached['hash'], $cached['json'] ) )
                return array( $cached['json'], $cached['hash'] );
        }
        $generator = new self( $catalogue, $naming );
        if ( $operations !== null )
            $generator->withOperations( $operations );
        $json = $generator->json();
        $hash = $generator->hash();
        eZFile::create( basename( $file ), $dir, "<?php\n// OpenAPI document of the content API, generated; removed by ezcache --clear-id=graphql\nreturn "
                                                 . var_export( array( 'hash' => $hash, 'json' => $json ), true ) . ";\n", true );
        return array( $json, $hash );
    }

    /**
     * @param string $json a document without servers (cachedJson())
     * @param string $serverUrl the address of the API
     * @param string $title the title, '' to keep it
     * @return string the document with its server
     */
    public static function withServer( $json, $serverUrl, $title = '' )
    {
        $document = json_decode( (string)$json );
        if ( !$document instanceof stdClass )
            return (string)$json;
        if ( $title !== '' )
            $document->info->title = (string)$title;
        $answer = new stdClass();
        foreach ( get_object_vars( $document ) as $name => $value )
        {
            $answer->$name = $value;
            if ( $name === 'info' && $serverUrl !== '' )
                $answer->servers = array( array( 'url' => rtrim( (string)$serverUrl, '/' ) ) );
        }
        return json_encode( $answer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n";
    }

    /**
     * Compares two OpenAPI documents of the content API (the last exported one and the current one) for clients
     * generated from the first: a removed class, path or field, or a field whose type or nullability changed, breaks
     * them; a field marked deprecated in the first may be removed (deprecate first, remove later); new classes, fields
     * and paths are additive. Descriptions and x- extensions do not count.
     *
     * @param array $old a document (decoded JSON)
     * @param array $new a document (decoded JSON)
     * @return array breaking, additive, deprecated: lists of sentences
     */
    public static function compare( array $old, array $new )
    {
        $result = array( 'breaking' => array(), 'additive' => array(), 'deprecated' => array() );
        $schemas = function ( array $document ) {
            return isset( $document['components']['schemas'] ) && is_array( $document['components']['schemas'] ) ? $document['components']['schemas'] : array();
        };
        $oldSchemas = $schemas( $old );
        $newSchemas = $schemas( $new );
        $classesOf = function ( array $all ) {
            $classes = array();
            foreach ( $all as $name => $schema )
            {
                if ( isset( $schema['x-exponential-class'] ) )
                    $classes[(string)$schema['x-exponential-class']] = (string)$name;
            }
            return $classes;
        };
        $oldClasses = $classesOf( $oldSchemas );
        $newClasses = $classesOf( $newSchemas );
        $strip = function ( $schema ) use ( &$strip ) {
            if ( !is_array( $schema ) )
                return $schema;
            $out = array();
            foreach ( $schema as $key => $value )
            {
                if ( $key === 'description' || $key === 'deprecated' || ( is_string( $key ) && strncmp( $key, 'x-', 2 ) === 0 ) )
                    continue;
                $out[$key] = $strip( $value );
            }
            if ( isset( $out['$ref'] ) )
                $out['$ref'] = preg_replace( '#^.*/#', '', (string)$out['$ref'] );
            ksort( $out );
            return $out;
        };
        $properties = function ( $schema ) {
            return isset( $schema['properties'] ) && is_array( $schema['properties'] ) ? $schema['properties'] : array();
        };
        $compareProperties = function ( $label, $oldSchema, $newSchema ) use ( &$result, $properties, $strip ) {
            $oldProps = $properties( $oldSchema );
            $newProps = $properties( $newSchema );
            foreach ( $oldProps as $field => $oldProp )
            {
                if ( !array_key_exists( $field, $newProps ) )
                {
                    if ( !empty( $oldProp['deprecated'] ) )
                        $result['additive'][] = "$label.$field removed after it was deprecated";
                    else
                        $result['breaking'][] = "$label.$field removed without being deprecated first";
                    continue;
                }
                if ( json_encode( $strip( $oldProp ) ) !== json_encode( $strip( $newProps[$field] ) ) )
                    $result['breaking'][] = "$label.$field changed its type or nullability";
                if ( empty( $oldProp['deprecated'] ) && !empty( $newProps[$field]['deprecated'] ) )
                    $result['deprecated'][] = "$label.$field is deprecated now";
            }
            foreach ( array_diff_key( $newProps, $oldProps ) as $field => $prop )
                $result['additive'][] = "$label.$field added";
        };
        foreach ( $oldClasses as $identifier => $name )
        {
            if ( !isset( $newClasses[$identifier] ) )
            {
                $result['breaking'][] = "class $identifier removed";
                continue;
            }
            $newName = $newClasses[$identifier];
            if ( $newName !== $name )
                $result['breaking'][] = "class $identifier renamed its schema $name to $newName";
            $compareProperties( "class $identifier", isset( $oldSchemas[$name . 'Fields'] ) ? $oldSchemas[$name . 'Fields'] : array(),
                                isset( $newSchemas[$newName . 'Fields'] ) ? $newSchemas[$newName . 'Fields'] : array() );
        }
        foreach ( array_diff_key( $newClasses, $oldClasses ) as $identifier => $name )
            $result['additive'][] = "class $identifier added";
        // the core schemas (value types, ContentBase, Location, pages, errors)
        $generated = array();
        foreach ( array( $oldClasses, $newClasses ) as $classes )
        {
            foreach ( $classes as $name )
                $generated[$name] = $generated[$name . 'Fields'] = $generated[$name . 'Page'] = true;
        }
        foreach ( $oldSchemas as $name => $schema )
        {
            if ( isset( $generated[$name] ) || $name === 'Content' )
                continue;
            if ( !isset( $newSchemas[$name] ) )
                $result['breaking'][] = "schema $name removed";
            else
                $compareProperties( "schema $name", $schema, $newSchemas[$name] );
        }
        $oldPaths = isset( $old['paths'] ) && is_array( $old['paths'] ) ? $old['paths'] : array();
        $newPaths = isset( $new['paths'] ) && is_array( $new['paths'] ) ? $new['paths'] : array();
        foreach ( $oldPaths as $path => $operations )
        {
            // an operation of a feature set marked deprecated may go (deprecate first, remove later)
            foreach ( array( 'get', 'post', 'put', 'patch', 'delete' ) as $method )
            {
                if ( !isset( $operations[$method] ) )
                    continue;
                $label = strtoupper( $method ) . " $path";
                if ( !isset( $newPaths[$path][$method] ) )
                {
                    if ( !empty( $operations[$method]['deprecated'] ) )
                        $result['additive'][] = "$label removed after it was deprecated";
                    else
                        $result['breaking'][] = isset( $newPaths[$path] ) ? "$label removed" : "path $path removed";
                }
                else if ( isset( $operations[$method]['operationId'], $newPaths[$path][$method]['operationId'] ) && $operations[$method]['operationId'] !== $newPaths[$path][$method]['operationId'] )
                    $result['breaking'][] = ( $method === 'get' ? "path $path" : $label ) . ' renamed its operation ' . $operations[$method]['operationId'];
                else if ( empty( $operations[$method]['deprecated'] ) && !empty( $newPaths[$path][$method]['deprecated'] ) )
                    $result['deprecated'][] = "$label is deprecated now";
            }
        }
        foreach ( array_diff_key( $newPaths, $oldPaths ) as $path => $operations )
            $result['additive'][] = "path $path added";
        return $result;
    }
}

?>
