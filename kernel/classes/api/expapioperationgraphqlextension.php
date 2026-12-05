<?php
/**
 * The operations of the API contract in the GraphQL schema (graphql.ini [GraphQLSettings] SchemaExtensionList[]): a
 * query operation is the root field Query.<name>, a mutation Mutation.<name> (search.suggest: searchSuggest). Their
 * arguments are the properties of the input schema, their types are made from the JSON Schemas of the operation with
 * the names of the OpenAPI components, so both formats describe the same thing (expApiOperationTest checks it).
 * A call goes through expApiOperationCatalogue::run(), as a REST call does.
 *
 * Type mapping: string String (an enum of valid names an enum type), integer Int, number Float, boolean Boolean, array
 * a list, an object with properties an object type (an input object type, named <Name>Input, in arguments), any other
 * object, oneOf or anyOf the scalar JSONValue. A property is non-null when it is required and its type does not admit
 * null. Inline objects are named <Operation><Property> (searchSuggest.items: SearchSuggestItems). A component schema
 * with x-graphql-name is the GraphQL type of that name instead (a set that took over GraphQL fields an extension
 * defined before keeps their type names, an input type without the suffix Input); the catalogue checks the name.
 *
 * The schema shows only the operations the request may call (expApiOperationCatalogue::visibleTo()); the console
 * (exp:graphql:schema:export) shows all of them. The name of the extension carries the hash of what it shows, so the
 * schema hash follows.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use GraphQL\Type\Definition\CustomScalarType;
use GraphQL\Type\Definition\EnumType;
use GraphQL\Type\Definition\InputObjectType;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;

class expApiOperationGraphQLExtension implements expGraphQLSchemaExtension, expGraphQLMutationExtension, expGraphQLEventExtension
{
    /** @var expApiOperationCatalogue|null the full catalogue (null: the settings') */
    protected $catalogue;

    /** @var expApiOperationCatalogue|null what this schema shows */
    protected $visible = null;

    /**
     * @param expApiOperationCatalogue|null $catalogue the full catalogue (tests); null: the settings'
     * @param array|null $viewer array( eZUser|null, bool public ) whose view to show; null: the current request's
     */
    public function __construct( $catalogue = null, $viewer = null )
    {
        $this->catalogue = $catalogue;
        if ( $viewer !== null )
            $this->visible = $this->full()->visibleTo( $viewer[0], $viewer[1] );
    }

    /**
     * @return expApiOperationCatalogue
     */
    protected function full()
    {
        if ( $this->catalogue === null )
            $this->catalogue = expApiOperationCatalogue::fromSettings();
        return $this->catalogue;
    }

    /**
     * @return expApiOperationCatalogue the operations of this schema: the request's view, or all of them in the console
     */
    public function visible()
    {
        if ( $this->visible === null )
        {
            if ( eZSys::isShellExecution() )
                $this->visible = $this->full();
            else
            {
                $user = eZUser::currentUser();
                $key = class_exists( 'expApiKeyRest' ) ? expApiKeyRest::current() : null;
                $public = $user->isAnonymous() || ( $key !== null && $key->isPublic() );
                $this->visible = $this->full()->visibleTo( $user, $public );
            }
        }
        return $this->visible;
    }

    public function isAvailable()
    {
        return !$this->full()->isEmpty();
    }

    public function name()
    {
        return 'api-operations/1:' . $this->visible()->hash();
    }

    public function queryFields( expGraphQLTypes $types )
    {
        return $this->fields( $types, 'query' );
    }

    public function mutationFields( expGraphQLTypes $types )
    {
        return $this->fields( $types, 'mutation' );
    }

    /**
     * @return string[] the mutations open to anonymous callers: those whose policy is public
     */
    public function anonymousMutationFields()
    {
        $open = array();
        foreach ( $this->visible()->operations() as $operation )
        {
            if ( $operation['kind'] === 'mutation' && $operation['policy'] === 'public' )
                $open[] = $operation['name'];
        }
        return $open;
    }

    public function locationFields( expGraphQLTypes $types )
    {
        return array();
    }

    /**
     * The event kinds of the sets served (expApiOperationEventProvider), registered for the event journal while their
     * set is switched on.
     *
     * @return array
     */
    public function eventKinds()
    {
        return $this->full()->eventKinds();
    }

    public function datatypes()
    {
        return array();
    }

    public function fieldMapping( array $attribute, expGraphQLTypes $types )
    {
        return null;
    }

    /**
     * @param expGraphQLTypes $types
     * @param string $kind query or mutation
     * @return array field name => field config
     */
    protected function fields( expGraphQLTypes $types, $kind )
    {
        $catalogue = $this->visible();
        $fields = array();
        foreach ( $catalogue->operations() as $operation )
        {
            if ( $operation['kind'] !== $kind )
                continue;
            $args = array();
            $required = isset( $operation['input']['required'] ) ? (array)$operation['input']['required'] : array();
            $prefix = ucfirst( $operation['name'] );
            foreach ( $operation['input']['properties'] as $name => $schema )
            {
                $arg = array( 'type' => $this->type( $types, $catalogue, $schema, $prefix . ucfirst( $name ), true, in_array( $name, $required, true ) ) );
                if ( isset( $schema['description'] ) )
                    $arg['description'] = (string)$schema['description'];
                if ( array_key_exists( 'default', $schema ) && !in_array( $name, $required, true ) )
                    $arg['defaultValue'] = $schema['default'];
                $args[$name] = $arg;
            }
            $id = $operation['id'];
            $full = $this->full();
            $field = array(
                'type' => $this->type( $types, $catalogue, $operation['output'], $prefix . 'Result', false, true ),
                'description' => $operation['summary'] . ( $operation['description'] !== '' ? "\n\n" . $operation['description'] : '' ),
                'args' => $args,
                'resolve' => function ( $root, $args, $ctx ) use ( $id, $full ) {
                    return expApiOperationGraphQLExtension::resolve( $id, (array)$args, $ctx, $full );
                },
            );
            if ( $operation['deprecated'] !== null )
                $field['deprecationReason'] = $operation['deprecated'];
            $fields[$operation['name']] = $field;
        }
        return $fields;
    }

    /**
     * Runs an operation for a GraphQL field.
     *
     * @param string $id
     * @param array $args
     * @param expGraphQLContext|null $ctx
     * @param expApiOperationCatalogue|null $catalogue the catalogue of the schema (null: the settings')
     * @return mixed
     * @throws expGraphQLError
     */
    public static function resolve( $id, array $args, $ctx, $catalogue = null )
    {
        if ( $catalogue === null )
            $catalogue = expApiOperationCatalogue::fromSettings();
        $operation = $catalogue->operation( $id );
        if ( $operation === null )
            throw new expGraphQLError( "There is no operation $id here.", expGraphQLError::NOT_FOUND );
        $user = $ctx instanceof expGraphQLContext && $ctx->user instanceof eZUser ? $ctx->user : eZUser::currentUser();
        $console = $ctx instanceof expGraphQLContext && $ctx->authMode === expGraphQLContext::AUTH_CONSOLE;
        $key = class_exists( 'expApiKeyRest' ) ? expApiKeyRest::current() : null;
        $public = $ctx instanceof expGraphQLContext ? $ctx->isPublic() : $user->isAnonymous();
        $call = new expApiOperationCall( $operation, $user, $key, $public,
                                         $console ? expApiOperationCall::TRANSPORT_CONSOLE : expApiOperationCall::TRANSPORT_GRAPHQL,
                                         $ctx instanceof expGraphQLContext ? $ctx->baseUrl : '' );
        $call->bearer = $ctx instanceof expGraphQLContext && in_array( $ctx->authMode, array( expGraphQLContext::AUTH_API_KEY, expGraphQLContext::AUTH_TOKEN ), true );
        $call->context = $ctx instanceof expGraphQLContext ? $ctx : null;
        // GraphQL gives absent arguments as missing and explicit nulls as null: the schema check treats null as a value
        $args = self::plain( $args );
        try
        {
            $answer = $catalogue->run( $id, $args, $call );
        }
        catch ( expApiProblem $problem )
        {
            throw new expGraphQLError( $problem->getMessage(), $problem->graphqlCode() );
        }
        if ( $ctx instanceof expGraphQLContext && $call->cacheTags() )
            $ctx->noteCacheTags( $call->cacheTags() );
        return $answer;
    }

    /**
     * @param mixed $value arguments as webonyx gives them (arrays, maybe ArrayObject)
     * @return mixed plain PHP arrays and scalars
     */
    protected static function plain( $value )
    {
        if ( $value instanceof Traversable )
            $value = iterator_to_array( $value );
        if ( is_array( $value ) )
        {
            foreach ( $value as $key => $item )
                $value[$key] = self::plain( $item );
        }
        return $value;
    }

    // ------------------------------------------------------------------ types

    /**
     * @param array $schema
     * @return array array( the schema without null in its type, whether it admits null )
     */
    public static function nullable( array $schema )
    {
        if ( isset( $schema['type'] ) && is_array( $schema['type'] ) && in_array( 'null', $schema['type'], true ) )
        {
            $rest = array_values( array_diff( $schema['type'], array( 'null' ) ) );
            $schema['type'] = count( $rest ) === 1 ? $rest[0] : $rest;
            return array( $schema, true );
        }
        foreach ( array( 'oneOf', 'anyOf' ) as $keyword )
        {
            if ( isset( $schema[$keyword] ) && is_array( $schema[$keyword] ) && count( $schema[$keyword] ) === 2 )
            {
                $others = array();
                $null = false;
                foreach ( $schema[$keyword] as $one )
                {
                    if ( is_array( $one ) && isset( $one['type'] ) && $one['type'] === 'null' )
                        $null = true;
                    else
                        $others[] = $one;
                }
                if ( $null && count( $others ) === 1 )
                {
                    unset( $schema[$keyword] );
                    return array( $others[0] + $schema, true );
                }
            }
        }
        return array( $schema, false );
    }

    /**
     * The GraphQL type of a JSON Schema.
     *
     * @param expGraphQLTypes $types
     * @param expApiOperationCatalogue $catalogue for the component schemas
     * @param array $schema
     * @param string $hint the name of an inline object or enum type
     * @param bool $input an argument (input types) or an answer
     * @param bool $required non-null unless the schema admits null
     * @return Type
     */
    public function type( expGraphQLTypes $types, expApiOperationCatalogue $catalogue, array $schema, $hint, $input, $required )
    {
        list( $schema, $nullable ) = self::nullable( $schema );
        $type = $this->baseType( $types, $catalogue, $schema, $hint, $input );
        return $required && !$nullable ? Type::nonNull( $type ) : $type;
    }

    /**
     * @return Type
     */
    protected function baseType( expGraphQLTypes $types, expApiOperationCatalogue $catalogue, array $schema, $hint, $input )
    {
        if ( isset( $schema['$ref'] ) && is_string( $schema['$ref'] ) && strpos( $schema['$ref'], expApiOperationCatalogue::REF ) === 0 )
        {
            $name = substr( $schema['$ref'], strlen( expApiOperationCatalogue::REF ) );
            $all = $catalogue->schemas();
            if ( !isset( $all[$name] ) )
                return self::json( $types );
            return $this->baseType( $types, $catalogue, $all[$name] + array( 'x-name' => $name ), $name, $input );
        }
        $type = isset( $schema['type'] ) ? $schema['type'] : null;
        if ( is_array( $type ) || isset( $schema['oneOf'] ) || isset( $schema['anyOf'] ) )
            return self::json( $types );
        $name = isset( $schema['x-name'] ) ? (string)$schema['x-name'] : $hint;
        // a component may keep a GraphQL type name it had before the catalogue (an input type without the suffix Input)
        $graphqlName = isset( $schema['x-graphql-name'] ) && is_string( $schema['x-graphql-name'] ) ? $schema['x-graphql-name'] : null;
        switch ( $type )
        {
            case 'string':
                if ( isset( $schema['enum'] ) && is_array( $schema['enum'] ) && self::enumNames( $schema['enum'] ) )
                {
                    $values = array();
                    foreach ( $schema['enum'] as $value )
                        $values[(string)$value] = array( 'value' => (string)$value );
                    $description = isset( $schema['description'] ) ? (string)$schema['description'] : null;
                    $enumName = $graphqlName !== null ? $graphqlName : $name;
                    return $types->register( $enumName, function () use ( $enumName, $values, $description ) {
                        return new EnumType( array( 'name' => $enumName, 'description' => $description, 'values' => $values ) );
                    } );
                }
                return Type::string();
            case 'integer':
                return Type::int();
            case 'number':
                return Type::float();
            case 'boolean':
                return Type::boolean();
            case 'array':
                $items = isset( $schema['items'] ) && is_array( $schema['items'] ) ? $schema['items'] : array();
                $itemHint = preg_replace( '/s$/', '', $name ) === $name ? $name . 'Item' : preg_replace( '/s$/', '', $name );
                return Type::listOf( $items ? $this->type( $types, $catalogue, $items, $itemHint, $input, true ) : self::json( $types ) );
            case 'object':
                if ( !isset( $schema['properties'] ) || !is_array( $schema['properties'] ) || !$schema['properties'] )
                    return self::json( $types );
                $typeName = $graphqlName !== null ? $graphqlName : ( $input ? $name . 'Input' : $name );
                $description = isset( $schema['description'] ) ? (string)$schema['description'] : null;
                $extension = $this;
                $required = isset( $schema['required'] ) ? (array)$schema['required'] : array();
                $properties = $schema['properties'];
                return $types->register( $typeName, function () use ( $extension, $types, $catalogue, $typeName, $name, $description, $properties, $required, $input ) {
                    $fields = function () use ( $extension, $types, $catalogue, $name, $properties, $required, $input ) {
                        $config = array();
                        foreach ( $properties as $property => $propertySchema )
                        {
                            $field = array( 'type' => $extension->type( $types, $catalogue, (array)$propertySchema, $name . ucfirst( $property ), $input,
                                                                        in_array( $property, $required, true ) ) );
                            if ( isset( $propertySchema['description'] ) )
                                $field['description'] = (string)$propertySchema['description'];
                            if ( !empty( $propertySchema['deprecated'] ) && !$input )
                                $field['deprecationReason'] = 'Deprecated.';
                            if ( !$input )
                            {
                                $field['resolve'] = function ( $value ) use ( $property ) {
                                    if ( is_array( $value ) )
                                        return array_key_exists( $property, $value ) ? $value[$property] : null;
                                    return is_object( $value ) && isset( $value->$property ) ? $value->$property : null;
                                };
                            }
                            $config[$property] = $field;
                        }
                        return $config;
                    };
                    $config = array( 'name' => $typeName, 'description' => $description, 'fields' => $fields );
                    return $input ? new InputObjectType( $config ) : new ObjectType( $config );
                } );
        }
        return self::json( $types );
    }

    /**
     * @param array $values
     * @return bool every value is a valid GraphQL enum value name
     */
    public static function enumNames( array $values )
    {
        if ( !$values )
            return false;
        foreach ( $values as $value )
        {
            if ( !is_string( $value ) || !preg_match( '/^[_A-Za-z][_0-9A-Za-z]*$/', $value ) || in_array( $value, array( 'true', 'false', 'null' ), true ) )
                return false;
        }
        return true;
    }

    /**
     * @param expGraphQLTypes $types
     * @return Type the scalar JSONValue: any JSON value
     */
    public static function json( expGraphQLTypes $types )
    {
        return $types->register( 'JSONValue', function () {
            return new CustomScalarType( array(
                'name' => 'JSONValue',
                'description' => 'Any JSON value (an object of free form, or one of several shapes).',
                'serialize' => function ( $value ) { return $value; },
                'parseValue' => function ( $value ) { return $value; },
                'parseLiteral' => function ( $node ) { return expApiOperationGraphQLExtension::literal( $node ); },
            ) );
        } );
    }

    /**
     * @param mixed $node a value node of a query document
     * @return mixed its PHP value
     */
    public static function literal( $node )
    {
        $class = is_object( $node ) ? get_class( $node ) : '';
        switch ( substr( $class, strrpos( $class, '\\' ) + 1 ) )
        {
            case 'StringValueNode':
            case 'EnumValueNode':
                return $node->value;
            case 'IntValueNode':
                return (int)$node->value;
            case 'FloatValueNode':
                return (float)$node->value;
            case 'BooleanValueNode':
                return (bool)$node->value;
            case 'ListValueNode':
                $list = array();
                foreach ( $node->values as $item )
                    $list[] = self::literal( $item );
                return $list;
            case 'ObjectValueNode':
                $object = array();
                foreach ( $node->fields as $field )
                    $object[$field->name->value] = self::literal( $field->value );
                return $object;
        }
        return null;
    }
}

?>
