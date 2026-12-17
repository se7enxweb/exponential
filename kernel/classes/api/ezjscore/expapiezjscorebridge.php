<?php
/**
 * The services bridge (doc/eng-us/headless/services-bridge.md): the ezjscore server functions a site opts in to, as
 * typed operations of the API contract (the set services). Nothing is exposed by default and there is no generic
 * "call any function" operation: a function is an operation only when
 *
 *   1. rest.ini [EzjscoreBridgeSettings] ExposedFunctionList[] names it (<section>::<method>),
 *   2. the inventory (expApiEzjscoreInventory) classifies it headless-useful (never ui-only, unsafe or dead), and
 *   3. its input is known: an expservices declaration (args, post) or #[expApiFunction] / @api-input.
 *
 * Each becomes services.<section>.<method> (GET /api/content/v1/services/<section>/<method> for a read, POST for a
 * write; GraphQL services<Section><Method>). Its answer is typed by the declaration's output, by
 * expApiEzjscoreSchemas, or by #[expApiFunction]; an expservices answer keeps its envelope's data and meta.
 *
 * A function whose job a feature set does with its own typed operation is deprecated, never removed at once:
 * [EzjscoreBridgeSettings] SupersededFunctionList[<section>::<method>]=<operation id> marks its operation deprecated with
 * the operation to use instead, so the contract check lets a later release drop it.
 *
 * A call runs under ezjscore's own permission model (ezjscServerRouter: the block's Functions[] against ezjscore/call
 * with the FunctionList limitation), the expservices access declaration (guard()), the operation's policy and the
 * scope of the API key. A write needs POST and either a form token (a session) or a bearer key or token: a request
 * signed in by a header has no cookie a browser could send on its own.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEzjscoreBridge implements expApiOperationProvider
{
    /** @var expApiEzjscoreInventory|null */
    protected $inventory;

    /** @var string[]|null <section>::<method> */
    protected $allowlist;

    /** @var array|null <section>::<method> => the operation id that replaces it */
    protected $superseded;

    /** @var array|null the descriptors, made once */
    protected $operations = null;

    /** @var string[] why an allowlisted function is not exposed */
    protected $skipped = array();

    /**
     * @param expApiEzjscoreInventory|null $inventory null: the siteaccess'
     * @param string[]|null $allowlist null: [EzjscoreBridgeSettings] ExposedFunctionList[]
     * @param array|null $superseded null: [EzjscoreBridgeSettings] SupersededFunctionList[]
     */
    public function __construct( $inventory = null, $allowlist = null, $superseded = null )
    {
        $this->inventory = $inventory;
        $this->allowlist = $allowlist;
        $this->superseded = $superseded;
    }

    /**
     * @return array <section>::<method> => the operation id of a feature set that does its job
     */
    public function superseded()
    {
        if ( $this->superseded === null )
        {
            $ini = eZINI::instance( 'rest.ini' );
            $list = $ini->hasVariable( 'EzjscoreBridgeSettings', 'SupersededFunctionList' ) ? (array)$ini->variable( 'EzjscoreBridgeSettings', 'SupersededFunctionList' ) : array();
            $this->superseded = array();
            foreach ( $list as $function => $operation )
            {
                if ( is_string( $function ) && trim( (string)$operation ) !== '' )
                    $this->superseded[trim( $function )] = trim( (string)$operation );
            }
        }
        return $this->superseded;
    }

    public function set()
    {
        return 'services';
    }

    public function description()
    {
        return 'The ezjscore server functions this site opted in to (expservices and others), typed.';
    }

    public function version()
    {
        return '1';
    }

    /**
     * The operations are the ezjscore functions each site allowlists ([EzjscoreBridgeSettings] ExposedFunctionList[]):
     * they are in a site's own document, not in the kernel's contract documents (share/api).
     *
     * @return bool
     */
    public function inKernelContract()
    {
        return false;
    }

    public function isAvailable()
    {
        return class_exists( 'ezjscServerRouter' ) && (bool)$this->allowlist();
    }

    /**
     * @return string[] <section>::<method>
     */
    public function allowlist()
    {
        if ( $this->allowlist === null )
        {
            $ini = eZINI::instance( 'rest.ini' );
            $list = $ini->hasVariable( 'EzjscoreBridgeSettings', 'ExposedFunctionList' ) ? (array)$ini->variable( 'EzjscoreBridgeSettings', 'ExposedFunctionList' ) : array();
            $this->allowlist = array_values( array_unique( array_filter( array_map( 'trim', $list ), 'strlen' ) ) );
        }
        return $this->allowlist;
    }

    /**
     * @return expApiEzjscoreInventory
     */
    public function inventory()
    {
        if ( $this->inventory === null )
            $this->inventory = new expApiEzjscoreInventory();
        return $this->inventory;
    }

    public function schemas()
    {
        return expApiEzjscoreSchemas::components();
    }

    /**
     * @return string[] the allowlisted functions left out, with the reason
     */
    public function skipped()
    {
        $this->operations();
        return $this->skipped;
    }

    public function operations()
    {
        if ( $this->operations !== null )
            return $this->operations;
        $this->operations = array();
        $this->skipped = array();
        foreach ( $this->allowlist() as $entry )
        {
            $parts = explode( '::', $entry );
            if ( count( $parts ) !== 2 )
            {
                $this->skipped[] = "$entry: not <section>::<method>";
                continue;
            }
            $row = $this->inventory()->row( $parts[0], $parts[1] );
            if ( $row === null )
            {
                $this->skipped[] = "$entry: there is no such ezjscore server function here";
                continue;
            }
            if ( $row['category'] !== expApiEzjscoreInventory::USEFUL )
            {
                $this->skipped[] = "$entry: " . $row['category'] . ' (' . implode( '; ', $row['reasons'] ) . '), never exposed';
                continue;
            }
            $descriptor = $this->descriptor( $row );
            if ( is_string( $descriptor ) )
            {
                $this->skipped[] = "$entry: $descriptor";
                continue;
            }
            $this->operations[] = $descriptor;
        }
        foreach ( $this->skipped as $reason )
            eZDebug::writeWarning( 'rest.ini [EzjscoreBridgeSettings] ExposedFunctionList[]: ' . $reason, __METHOD__ );
        return $this->operations;
    }

    /**
     * @param string $name snake_case or camelCase
     * @return string camelCase
     */
    public static function camel( $name )
    {
        $parts = preg_split( '/[^a-zA-Z0-9]+/', (string)$name, -1, PREG_SPLIT_NO_EMPTY );
        $camel = '';
        foreach ( $parts as $i => $part )
            $camel .= $i === 0 ? lcfirst( $part ) : ucfirst( $part );
        if ( $camel === '' || !ctype_alpha( $camel[0] ) )
            $camel = 'x' . ucfirst( $camel );
        return $camel;
    }

    /**
     * @param string $camel
     * @return string kebab-case (childrenCount: children-count)
     */
    public static function kebab( $camel )
    {
        return strtolower( preg_replace( '/(?<=[a-z0-9])([A-Z])/', '-$1', (string)$camel ) );
    }

    /**
     * @param string $type an expservices argument type
     * @param bool $query a query parameter (GET): JSON is passed as text
     * @return array JSON Schema
     */
    public static function argumentSchema( $type, $query )
    {
        switch ( $type )
        {
            case 'int':
                return array( 'type' => 'integer' );
            case 'bool':
                return array( 'type' => 'boolean' );
            case 'list':
                return array( 'type' => 'array', 'items' => array( 'type' => 'string' ) );
            case 'json':
                return $query ? array( 'type' => 'string', 'description' => 'JSON text.' )
                              : array( 'description' => 'Any JSON value.' );
        }
        return array( 'type' => 'string' );
    }

    /**
     * @param array $row an inventory row (headless-useful)
     * @return array|string the descriptor, or why there is none
     */
    public function descriptor( array $row )
    {
        $section = preg_replace( '/[^a-z0-9]/', '', strtolower( $row['section'] ) );
        if ( $section === '' || !ctype_alpha( $section[0] ) )
            return 'the section name cannot be an operation name';
        $method = self::camel( $row['method'] );
        $write = (bool)$row['write'];
        $map = array();
        if ( $row['origin'] === 'expservices' )
        {
            $properties = array();
            $required = array();
            $index = 0;
            foreach ( $row['args'] as $name => $type )
            {
                $property = self::camel( $name );
                $properties[$property] = self::argumentSchema( (string)$type, !$write );
                $map[$property] = array( 'arg', $index );
                if ( in_array( $index, $row['required'], true ) )
                    $required[] = $property;
                $index++;
            }
            if ( $write )
            {
                foreach ( $row['post'] as $name => $info )
                {
                    $property = self::camel( $name );
                    if ( isset( $properties[$property] ) )
                        continue;
                    $properties[$property] = self::argumentSchema( $info[0], false );
                    $map[$property] = array( 'post', $name );
                    if ( $info[1] )
                        $required[] = $property;
                }
                if ( !$row['post'] && stripos( $row['summary'], 'POST' ) !== false )
                    return 'a write whose POST fields are neither declared (post) nor read off its code';
            }
            $input = array( 'type' => 'object', 'additionalProperties' => false, 'properties' => $properties );
            if ( $required )
                $input['required'] = $required;
            $data = $row['output'] !== null ? $row['output'] : expApiEzjscoreSchemas::output( $row['section'], $row['method'] );
            if ( $data === null )
                $data = array( 'description' => 'Not typed yet: ' . ( $row['returns'] !== '' ? $row['returns'] : 'the answer of the function' ) . '.' );
            $output = array( 'type' => 'object', 'required' => array( 'data', 'meta' ),
                             'properties' => array( 'data' => $data, 'meta' => array( '$ref' => '#/components/schemas/ServicesMeta' ) ) );
            $access = $row['access'];
            $policy = $access === 'public' || $access === 'user' ? $access : ( is_array( $access ) && count( $access ) >= 2 ? array( (string)$access[0], (string)$access[1] ) : 'user' );
        }
        else
        {
            if ( !is_array( $row['input'] ) || !is_array( $row['output'] ) )
                return 'no declared input and output (#[expApiFunction] or @api-input/@api-output)';
            $input = $row['input'];
            $index = 0;
            foreach ( array_keys( isset( $input['properties'] ) ? (array)$input['properties'] : array() ) as $property )
                $map[$property] = array( 'arg', $index++ );
            $output = $row['output'];
            $policy = $row['functions'] && $row['requirePolicy'] !== 'disabled' ? array( 'ezjscore', 'call' ) : 'public';
        }
        if ( !$write )
        {
            foreach ( $input['properties'] as $property => $schema )
            {
                if ( !expApiOperation::queryParameterSchema( $schema ) )
                    return "the argument $property is not a query parameter (a read takes scalars and lists)";
            }
        }
        $summary = trim( (string)$row['summary'] );
        $summary = $summary !== '' ? rtrim( $summary, '.' ) . '.' : 'The ezjscore server function ' . $row['section'] . '::' . $row['method'] . '.';
        $functions = $row['functions'];
        $perFunction = $row['perFunction'] ? $row['method'] : null;
        $checked = $functions && $row['requirePolicy'] !== 'disabled';
        $bridge = $this;
        $descriptor = array(
            'id' => 'services.' . $section . '.' . $method,
            'kind' => $write ? 'mutation' : 'query',
            'http' => array( $write ? 'POST' : 'GET', '/' . $section . '/' . self::kebab( $method ) ),
            'summary' => $summary,
            'description' => 'The ezjscore server function ' . $row['section'] . '::' . $row['method'] . ' (' . $row['class'] . ').',
            'input' => $input,
            'output' => $output,
            'policy' => $policy,
            'scope' => $write ? 'edit' : 'read',
            'handler' => function ( array $input, expApiOperationCall $call ) use ( $bridge, $row, $map ) {
                return $bridge->call( $row, $map, $input, $call );
            },
        );
        $superseded = $this->superseded();
        if ( isset( $superseded[$row['section'] . '::' . $row['method']] ) )
            $descriptor['deprecated'] = 'Use the operation ' . $superseded[$row['section'] . '::' . $row['method']] . ' instead.';
        if ( $checked )
        {
            // ezjscore's own permission: the block's Functions[] as limitation of ezjscore/call (the current user)
            $descriptor['access'] = function ( $user ) use ( $functions, $perFunction ) {
                return ezjscServerRouter::hasAccess( $functions, $perFunction );
            };
        }
        return $descriptor;
    }

    /**
     * Calls a function of the bridge.
     *
     * @param array $row the inventory row
     * @param array $map input property => array( 'arg', position ) | array( 'post', field )
     * @param array $input checked against the input schema
     * @param expApiOperationCall $call
     * @return mixed
     * @throws expApiProblem
     */
    public function call( array $row, array $map, array $input, expApiOperationCall $call )
    {
        $positional = array();
        $post = array();
        foreach ( $map as $property => $target )
        {
            if ( !array_key_exists( $property, $input ) || $input[$property] === null )
                continue;
            $value = $input[$property];
            if ( $target[0] === 'arg' )
            {
                if ( is_bool( $value ) )
                    $value = $value ? 'true' : 'false';
                $positional[$target[1]] = $value;
            }
            else
                $post[$target[1]] = $value;
        }
        $arguments = array();
        if ( $positional )
        {
            for ( $i = 0, $last = max( array_keys( $positional ) ); $i <= $last; $i++ )
                $arguments[] = isset( $positional[$i] ) ? $positional[$i] : '';
        }
        $refusal = null;
        $router = ezjscServerRouter::getInstance( array_merge( array( $row['section'], $row['method'] ), $arguments ), true, true, $refusal );
        if ( $router === null )
        {
            if ( $refusal === 'access' || $refusal === 'policy-required' )
                throw new expApiProblem( $call->user->isAnonymous() ? 401 : 403, 'ezjscore/call does not allow ' . $row['section'] . '::' . $row['method'] . ' for this user.',
                                         $call->user->isAnonymous() ? 'unauthorized' : 'forbidden' );
            throw new expApiProblem( 404, 'The function ' . $row['section'] . '::' . $row['method'] . ' is not there.' );
        }
        if ( $row['origin'] !== 'expservices' )
        {
            $environment = array();
            return $router->call( $environment );
        }
        return self::callService( $row['class'], $row['method'], $arguments, $post, $call );
    }

    /**
     * Calls an expservices function the way expServiceBase::invoke() does (switch, declaration, audit of writes,
     * envelope), but signed in by the API (a key or token of the contract, not an expservices token) and with the
     * POST fields of the input.
     *
     * @return array array( data, meta )
     * @throws expApiProblem
     */
    public static function callService( $class, $method, array $arguments, array $post, expApiOperationCall $call )
    {
        $ini = eZINI::instance( 'expservices.ini' );
        if ( $ini->hasVariable( 'Services', 'Enabled' ) && $ini->variable( 'Services', 'Enabled' ) !== 'enabled' )
            throw new expApiProblem( 404, 'The services are switched off (expservices.ini [Services] Enabled).', 'services_disabled' );
        $savedPost = expServiceBase::$postData;
        $savedToken = expServiceBase::$viaToken;
        expServiceBase::$postData = $post;
        // signed in by a header (an API key or an OAuth token): no cookie, so no cross-site request and no form token
        expServiceBase::$viaToken = $call->bearer;
        try
        {
            $result = call_user_func( array( $class, $method ), $arguments );
            $declaration = $class::$services[$method];
            if ( !empty( $declaration['write'] ) )
                $class::auditWrite( $class, $method );
        }
        catch ( expServiceException $e )
        {
            $status = (int)$e->getCode();
            throw new expApiProblem( isset( expApiProblem::STATUSES[$status] ) ? $status : 400, $e->getMessage(),
                                     $e->reason !== null && $e->reason !== '' ? (string)$e->reason : null );
        }
        finally
        {
            expServiceBase::$postData = $savedPost;
            expServiceBase::$viaToken = $savedToken;
        }
        if ( is_array( $result ) && array_key_exists( 'ok', $result ) )
        {
            if ( !$result['ok'] )
            {
                $error = isset( $result['error'] ) ? (array)$result['error'] : array();
                $status = isset( $error['code'] ) ? (int)$error['code'] : 400;
                throw new expApiProblem( isset( expApiProblem::STATUSES[$status] ) ? $status : 400, isset( $error['message'] ) ? (string)$error['message'] : 'The function refused.',
                                         isset( $error['reason'] ) ? (string)$error['reason'] : null );
            }
            $data = isset( $result['data'] ) ? $result['data'] : null;
            $meta = isset( $result['meta'] ) ? (array)$result['meta'] : array();
        }
        else
        {
            $data = $result;
            $meta = array();
        }
        return array( 'data' => $data, 'meta' => $meta ? $meta : new stdClass() );
    }
}

?>
