<?php
/**
 * The set tron (doc/eng-us/headless/tron-tools.md): the tool catalogue of tron, the MCP server of an installation, on
 * the contract. Every tool the requester's policies let it run, with its input and output JSON Schemas, its flags and
 * a hash per tool and for the catalogue, so an agent framework or a generated client can tell exactly when a tool
 * changed.
 *
 *   GET /api/content/v1/tron/tools           tronTools           the tools the requester may run (filter: program, write)
 *   GET /api/content/v1/tron/tools/{name}    tronTool            one of them
 *   GET /api/content/v1/tron/hash            tronCatalogueHash   only the hash and the count (cheap polling)
 *
 * The set is there only where tron is installed: its classes tronRegistry, tronTool and tronFactory (classes/core/ of
 * the tron extension) and its kernel binding tronKernel. It reads tron's own registry (the programs tron loads, the
 * switches of Setup > tron); nothing about a tool is written twice. ./console exp:tron:catalogue:export writes the
 * whole catalogue (every tool) as tron-catalogue.json with a .sha file: @exponentialcms/ai-tools is generated from it.
 *
 * The hashes: a tool's hash is the first 16 hexadecimal digits of the SHA-256 of its entry (without the hash) as
 * canonical JSON (object keys sorted, no white space, slashes and Unicode unescaped); the catalogue hash is the SHA-256
 * of the lines "<name> <hash>" of its tools sorted by name, joined by a line feed, again 16 digits. A client recomputes
 * both from the JSON alone.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiTronOperations implements expApiOperationProvider
{
    /** The format name of the exported catalogue file. */
    const FORMAT = 'exponential-tron-catalogue';

    /** The version of the exported catalogue file. */
    const FORMAT_VERSION = 1;

    /**
     * @var callable|null tests: function(): array[] the tool entries (without hash) instead of tron's registry
     */
    public static $source = null;

    /**
     * @var array[]|null the entries of this request
     */
    protected static $entries = null;

    public function set()
    {
        return 'tron';
    }

    public function description()
    {
        return 'The tool catalogue of tron, the MCP server: the tools the requester may run, with JSON Schemas and hashes.';
    }

    public function version()
    {
        return '1';
    }

    /**
     * @return bool tron is installed: its core classes and the kernel binding are there
     */
    /**
     * The set needs the tron extension: it is not part of the kernel's own contract documents (share/api), which stay
     * the same whether or not tron is installed; a site with tron has it in its own document.
     *
     * @return bool
     */
    public function inKernelContract()
    {
        return false;
    }

    public function isAvailable()
    {
        foreach ( array( 'tronRegistry', 'tronTool', 'tronFactory', 'tronKernel' ) as $class )
        {
            if ( !class_exists( $class ) )
                return false;
        }
        $reflection = new ReflectionClass( 'tronRegistry' );
        return strpos( str_replace( '\\', '/', (string)$reflection->getFileName() ), '/classes/core/' ) !== false;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        $hash = array( 'type' => 'string', 'pattern' => '^[0-9a-f]{16}$' );
        return array(
            'TronToolPolicy' => array( 'type' => 'object', 'required' => array( 'module', 'function' ),
                                       'description' => 'The Exponential policy a caller needs to run the tool.',
                                       'properties' => array( 'module' => $string, 'function' => $string ) ),
            'TronTool' => array( 'type' => 'object',
                                 'required' => array( 'name', 'title', 'description', 'program', 'inputSchema', 'outputSchema', 'write',
                                                      'destructive', 'idempotent', 'limitedOk', 'dryRun', 'policy', 'hash' ),
                                 'properties' => array(
                                     'name' => array( 'type' => 'string', 'description' => 'The name an MCP client calls (tools/call).' ),
                                     'title' => $string,
                                     'description' => array( 'type' => 'string', 'description' => 'What the tool does, written for the model.' ),
                                     'program' => array( 'type' => 'string', 'description' => 'The tron program that registers the tool.' ),
                                     'inputSchema' => array( 'type' => 'object', 'description' => 'The JSON Schema of the arguments.' ),
                                     'outputSchema' => array( 'type' => array( 'object', 'null' ), 'description' => 'The JSON Schema of a successful answer; null when the tool declares none.' ),
                                     'write' => array( 'type' => 'boolean', 'description' => 'The tool changes something (audited before it runs).' ),
                                     'destructive' => $bool,
                                     'idempotent' => $bool,
                                     'limitedOk' => array( 'type' => 'boolean', 'description' => 'A policy with limitations is enough to run it.' ),
                                     'dryRun' => array( 'type' => 'boolean', 'description' => 'A write tool that can run as a dry run.' ),
                                     'policy' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/TronToolPolicy' ), array( 'type' => 'null' ) ) ),
                                     'hash' => $hash + array( 'description' => 'Changes when anything above changes.' ),
                                 ) ),
            'TronCatalogue' => array( 'type' => 'object', 'required' => array( 'hash', 'count', 'programs', 'tools' ),
                                      'properties' => array(
                                          'hash' => $hash + array( 'description' => 'The hash of the tools listed here.' ),
                                          'count' => array( 'type' => 'integer' ),
                                          'programs' => array( 'type' => 'array', 'items' => $string ),
                                          'tools' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/TronTool' ) ),
                                      ) ),
            'TronCatalogueHash' => array( 'type' => 'object', 'required' => array( 'hash', 'count' ),
                                          'properties' => array( 'hash' => $hash, 'count' => array( 'type' => 'integer' ) ) ),
        );
    }

    public function operations()
    {
        $filters = array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
            'program' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{0,63}$', 'description' => 'Only the tools of this program.' ),
            'write' => array( 'type' => 'boolean', 'description' => 'true: only the tools that change something; false: only the read tools.' ),
        ) );
        $policy = array( 'tron', 'use' );
        return array(
            array( 'id' => 'tron.tools', 'http' => array( 'GET', '/tools' ),
                   'summary' => 'The tools of tron the requester may run, with input and output JSON Schemas and hashes.',
                   'input' => $filters, 'output' => array( '$ref' => '#/components/schemas/TronCatalogue' ),
                   'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'tools' ) ),
            array( 'id' => 'tron.tool', 'http' => array( 'GET', '/tools/{name}' ),
                   'summary' => 'One tool of tron, if the requester may run it.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name' ),
                                     'properties' => array( 'name' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]{1,63}$' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/TronTool' ),
                   'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'tool' ) ),
            array( 'id' => 'tron.catalogueHash', 'http' => array( 'GET', '/hash' ),
                   'summary' => 'The hash and the size of the catalogue the requester sees, to poll for changes.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/TronCatalogueHash' ),
                   'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'catalogueHash' ) ),
        );
    }

    // ------------------------------------------------------------------ handlers

    public static function tools( array $input, expApiOperationCall $call )
    {
        $entries = self::visible( self::entries(), $call->user );
        if ( isset( $input['program'] ) )
            $entries = array_values( array_filter( $entries, function ( $entry ) use ( $input ) { return $entry['program'] === $input['program']; } ) );
        if ( isset( $input['write'] ) )
            $entries = array_values( array_filter( $entries, function ( $entry ) use ( $input ) { return $entry['write'] === (bool)$input['write']; } ) );
        $call->addTags( array( 'exp-tron-catalogue' ) );
        return self::catalogue( $entries );
    }

    public static function tool( array $input, expApiOperationCall $call )
    {
        foreach ( self::visible( self::entries(), $call->user ) as $entry )
        {
            if ( $entry['name'] === $input['name'] )
            {
                $call->addTags( array( 'exp-tron-catalogue' ) );
                return $entry;
            }
        }
        throw new expApiProblem( 404, 'There is no tool ' . $input['name'] . ' this request may run.' );
    }

    public static function catalogueHash( array $input, expApiOperationCall $call )
    {
        $catalogue = self::catalogue( self::visible( self::entries(), $call->user ) );
        $call->addTags( array( 'exp-tron-catalogue' ) );
        return array( 'hash' => $catalogue['hash'], 'count' => $catalogue['count'] );
    }

    // ------------------------------------------------------------------ the catalogue

    /**
     * @return array[] every tool of tron's registry, with its hash, sorted by name
     * @throws expApiProblem 503 when tron cannot start here
     */
    public static function entries()
    {
        if ( self::$source !== null )
            return self::withHashes( (array)call_user_func( self::$source ) );
        if ( self::$entries !== null )
            return self::$entries;
        try
        {
            $server = tronKernel::server();
            $entries = array();
            foreach ( $server->registry()->tools() as $tool )
                $entries[] = self::entry( $tool );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'tron could not start: ' . $e->getMessage(), __METHOD__ );
            throw new expApiProblem( 503, 'tron cannot start here; its log says why.', 'unavailable' );
        }
        return self::$entries = self::withHashes( $entries );
    }

    /**
     * Forgets the entries of this request (tests, a program installed).
     */
    public static function reset()
    {
        self::$entries = null;
    }

    /**
     * @param tronTool $tool
     * @return array the catalogue entry of a tool, without its hash
     */
    public static function entry( $tool )
    {
        $definition = $tool->definition( true );
        return array(
            'name' => (string)$tool->name,
            'title' => (string)$tool->title,
            'description' => (string)$tool->description,
            'program' => (string)$tool->program,
            'inputSchema' => $definition['inputSchema'],
            'outputSchema' => $tool->outputSchema,
            'write' => (bool)$tool->write,
            'destructive' => (bool)$tool->destructive,
            'idempotent' => (bool)$tool->idempotent,
            'limitedOk' => (bool)$tool->limitedOk,
            'dryRun' => (bool)$tool->hasDryRun(),
            'policy' => $tool->policy === null ? null : array( 'module' => (string)$tool->policy[0], 'function' => (string)$tool->policy[1] ),
        );
    }

    /**
     * @param array[] $entries entries without hashes
     * @return array[] the entries with their hashes, sorted by name
     */
    public static function withHashes( array $entries )
    {
        $out = array();
        foreach ( $entries as $entry )
        {
            unset( $entry['hash'] );
            $entry['hash'] = self::hashOf( $entry );
            $out[$entry['name']] = $entry;
        }
        ksort( $out, SORT_STRING );
        return array_values( $out );
    }

    /**
     * @param array[] $entries
     * @param eZUser $user
     * @return array[] the entries whose policy the user holds (limited is enough where the tool says limitedOk), as
     *                 tron itself decides for tools/list
     */
    public static function visible( array $entries, $user )
    {
        $words = array();
        return array_values( array_filter( $entries, function ( $entry ) use ( $user, &$words ) {
            if ( $entry['policy'] === null )
                return true;
            $key = $entry['policy']['module'] . '/' . $entry['policy']['function'];
            if ( !isset( $words[$key] ) )
            {
                $access = $user->hasAccessTo( $entry['policy']['module'], $entry['policy']['function'] );
                $words[$key] = isset( $access['accessWord'] ) ? (string)$access['accessWord'] : 'no';
            }
            return $words[$key] === 'yes' || ( $entry['limitedOk'] && $words[$key] === 'limited' );
        } ) );
    }

    /**
     * @param array[] $entries entries with hashes
     * @return array the catalogue answer: hash, count, programs, tools
     */
    public static function catalogue( array $entries )
    {
        $lines = array();
        $programs = array();
        foreach ( $entries as $entry )
        {
            $lines[$entry['name']] = $entry['name'] . ' ' . $entry['hash'];
            $programs[$entry['program']] = true;
        }
        ksort( $lines, SORT_STRING );
        ksort( $programs, SORT_STRING );
        return array( 'hash' => substr( hash( 'sha256', implode( "\n", $lines ) ), 0, 16 ), 'count' => count( $entries ),
                      'programs' => array_map( 'strval', array_keys( $programs ) ), 'tools' => array_values( $entries ) );
    }

    /**
     * @param array $entry an entry without its hash
     * @return string 16 hexadecimal digits
     */
    public static function hashOf( array $entry )
    {
        return substr( hash( 'sha256', self::canonicalJson( $entry ) ), 0, 16 );
    }

    /**
     * @param mixed $value
     * @return string the canonical JSON of a value: object keys sorted (by byte), no white space, slashes and Unicode
     *                unescaped; an empty PHP array is a JSON list, an empty stdClass an object (as tron sends them)
     */
    public static function canonicalJson( $value )
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS;
        return json_encode( self::sortKeys( json_decode( json_encode( $value, $flags | JSON_INVALID_UTF8_SUBSTITUTE ) ) ), $flags );
    }

    /**
     * @param mixed $value a decoded JSON value (objects as stdClass)
     * @return mixed the value with every object's keys sorted
     */
    public static function sortKeys( $value )
    {
        if ( $value instanceof stdClass )
        {
            $properties = get_object_vars( $value );
            ksort( $properties, SORT_STRING );
            $sorted = new stdClass();
            foreach ( $properties as $key => $property )
                $sorted->{$key} = self::sortKeys( $property );
            return $sorted;
        }
        if ( is_array( $value ) )
            return array_map( array( __CLASS__, 'sortKeys' ), $value );
        return $value;
    }

    /**
     * @param array[] $entries every tool, with hashes
     * @return array the exported catalogue file (format, version and the catalogue)
     */
    public static function export( array $entries )
    {
        return array( 'format' => self::FORMAT, 'version' => self::FORMAT_VERSION ) + self::catalogue( $entries );
    }
}

?>
