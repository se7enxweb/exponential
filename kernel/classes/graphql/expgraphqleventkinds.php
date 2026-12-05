<?php
/**
 * The event kinds packages register for the event journal of the GraphQL API (doc/eng-us/features/6.0/graphql.md,
 * "Event kinds of packages"): the declarations of the schema extensions that implement expGraphQLEventExtension,
 * checked. A kind is known in a siteaccess while the extension that declares it is available there.
 *
 * Each declaration is checked on its own: a name that is not a package kind (expGraphQLEvents::isPackageKind()), a
 * kind an earlier extension of SchemaExtensionList[] declared already, a kind with neither object nor policy, more than
 * MAX_FIELDS fields, a field name or a field type that is not allowed: that kind is refused with its reason (refused(),
 * exp:graphql:status), and the other kinds of the extension are registered.
 *
 * filterFields() keeps of an event's fields only the declared ones, of the declared type, within the limits; its
 * warnings and errors name the kind and the field, never a value.
 *
 * @since 6.0.15
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expGraphQLEventKinds
{
    /** Fields a kind declares at most. */
    const MAX_FIELDS = 20;

    /** Characters of a string field at most (longer: cut, with a warning). */
    const MAX_STRING = 1000;

    /** Entries of a list field at most (more: cut, with a warning). */
    const MAX_LIST = 100;

    /** Bytes of an event's data as JSON at most (more: the event is written without data, with an error). */
    const MAX_DATA_BYTES = 8192;

    /** Characters of a kind at most. */
    const MAX_KIND_LENGTH = 64;

    /** The name of a field. */
    const FIELD_PATTERN = '/^[a-z][A-Za-z0-9]*$/';

    /** The types a field may have. */
    const FIELD_TYPES = array( 'int', 'string', 'bool', 'int[]', 'string[]' );

    /** @var array[] kind => kind, description, object, policy, fields, extension */
    protected $kinds = array();

    /** @var array[] kind, extension, reason */
    protected $refused = array();

    /** @var self|null the registry of this request (setCurrent()) */
    protected static $current = null;

    /** @var string the request $current belongs to (a Velocity worker serves many) */
    protected static $request = '';

    /** @var bool $current was set from outside (tests) and is kept */
    protected static $fixed = false;

    /**
     * The kinds of the schema extensions given, in their order.
     *
     * @param expGraphQLSchemaExtension[] $extensions
     * @return self
     */
    public static function fromExtensions( array $extensions )
    {
        $registry = new self();
        foreach ( $extensions as $extension )
        {
            if ( !$extension instanceof expGraphQLEventExtension || !$extension instanceof expGraphQLSchemaExtension )
                continue;
            try
            {
                if ( !$extension->isAvailable() )
                    continue;
                $name = (string)$extension->name();
            }
            catch ( Throwable $e )
            {
                continue;
            }
            try
            {
                $declared = $extension->eventKinds();
            }
            catch ( Throwable $e )
            {
                $registry->refused[] = array( 'kind' => '', 'extension' => $name, 'reason' => 'its declaration failed: ' . $e->getMessage() );
                continue;
            }
            foreach ( is_array( $declared ) ? $declared : array() as $kind => $definition )
                $registry->add( (string)$kind, $definition, $name );
        }
        return $registry;
    }

    /**
     * The kinds of the current siteaccess: of its schema extensions (graphql.ini SchemaExtensionList[]), once per
     * request.
     *
     * @return self
     */
    public static function forSiteAccess()
    {
        if ( self::$fixed && self::$current !== null )
            return self::$current;
        $request = getmypid() . ':' . ( isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '' )
                   . ':' . ( class_exists( 'expGraphQL', false ) ? (string)expGraphQL::currentSiteAccess() : '' );
        if ( self::$current === null || $request !== self::$request )
        {
            self::$request = $request;
            try
            {
                self::$current = self::fromExtensions( expGraphQLSchemaExtensions::fromSettings() );
            }
            catch ( Throwable $e )
            {
                eZDebug::writeError( 'The event kinds of the schema extensions could not be read: ' . $e->getMessage(), __METHOD__ );
                self::$current = new self();
            }
        }
        return self::$current;
    }

    /**
     * Sets the registry forSiteAccess() answers (tests); null: read it from the settings again.
     *
     * @param self|null $kinds
     */
    public static function setCurrent( ?self $kinds = null )
    {
        self::$current = $kinds;
        self::$fixed = $kinds !== null;
        self::$request = '';
    }

    /**
     * @param string $kind
     * @param mixed $definition
     * @param string $extension
     */
    protected function add( $kind, $definition, $extension )
    {
        $reason = self::problem( $kind, $definition );
        if ( $reason === '' && isset( $this->kinds[$kind] ) )
            $reason = 'declared already by ' . $this->kinds[$kind]['extension'];
        if ( $reason !== '' )
        {
            $this->refused[] = array( 'kind' => $kind, 'extension' => $extension, 'reason' => $reason );
            return;
        }
        $this->kinds[$kind] = array( 'kind' => $kind,
                                     'description' => isset( $definition['description'] ) ? (string)$definition['description'] : '',
                                     'object' => !empty( $definition['object'] ),
                                     'recipient' => !empty( $definition['recipient'] ),
                                     'policy' => isset( $definition['policy'] ) ? array_values( array_map( 'strval', (array)$definition['policy'] ) ) : null,
                                     'fields' => isset( $definition['fields'] ) ? (array)$definition['fields'] : array(),
                                     'extension' => $extension );
    }

    /**
     * @param string $kind
     * @param mixed $definition
     * @return string why the declaration cannot be registered ('' when it can)
     */
    public static function problem( $kind, $definition )
    {
        if ( !expGraphQLEvents::isPackageKind( $kind ) )
            return 'the name must be at least two dot-separated segments of lower-case letters and digits, each starting with a letter, at most '
                   . self::MAX_KIND_LENGTH . ' characters';
        if ( !is_array( $definition ) )
            return 'the declaration is not an array';
        $policy = isset( $definition['policy'] ) ? $definition['policy'] : null;
        if ( $policy !== null && !( is_array( $policy ) && count( $policy ) === 2 && is_string( reset( $policy ) ) && reset( $policy ) !== ''
                                    && is_string( end( $policy ) ) && end( $policy ) !== '' ) )
            return 'the policy must be array( module, function )';
        if ( empty( $definition['object'] ) && $policy === null && empty( $definition['recipient'] ) )
            return 'it needs a content object or a policy (who may hear it), or a recipient';
        $fields = isset( $definition['fields'] ) ? $definition['fields'] : array();
        if ( !is_array( $fields ) )
            return 'the fields must be an array of name => type';
        if ( count( $fields ) > self::MAX_FIELDS )
            return 'more than ' . self::MAX_FIELDS . ' fields';
        foreach ( $fields as $name => $type )
        {
            if ( !is_string( $name ) || !preg_match( self::FIELD_PATTERN, $name ) )
                return "the field name $name is not allowed (lower-case letter first, then letters and digits)";
            if ( !in_array( $type, self::FIELD_TYPES, true ) )
                return "the field $name has a type that is not allowed (" . implode( ', ', self::FIELD_TYPES ) . ')';
        }
        return '';
    }

    /**
     * @return array[] kind => kind, description, object, policy, fields, extension: the kinds registered
     */
    public function known()
    {
        return $this->kinds;
    }

    /** @return bool no kind is registered */
    public function isEmpty()
    {
        return !$this->kinds;
    }

    /**
     * @param string $kind
     * @return array|null the definition of a registered kind
     */
    public function definition( $kind )
    {
        return isset( $this->kinds[(string)$kind] ) ? $this->kinds[(string)$kind] : null;
    }

    /**
     * @return array[] kind, extension, reason: the declarations that were refused
     */
    public function refused()
    {
        return $this->refused;
    }

    /**
     * @return string[] the namespace of each package that registers kinds (newsletter.*), in order
     */
    public function namespaces()
    {
        $namespaces = array();
        foreach ( array_keys( $this->kinds ) as $kind )
            $namespaces[] = substr( $kind, 0, strpos( $kind, '.' ) ) . '.*';
        return array_values( array_unique( $namespaces ) );
    }

    /**
     * @param string $kind
     * @return string the name of a kind in the GraphQL enum ContentEventKind: every dot an underscore
     */
    public static function enumName( $kind )
    {
        return str_replace( '.', '_', (string)$kind );
    }

    /**
     * @param string $name
     * @return string|null the kind of an enum name (null: no kind has it)
     */
    public static function kindOfEnumName( $name )
    {
        $name = (string)$name;
        if ( expGraphQLEvents::isCoreKind( $name ) )
            return $name;
        $kind = str_replace( '_', '.', $name );
        return expGraphQLEvents::isPackageKind( $kind ) ? $kind : null;
    }

    /**
     * The fields of an event of a kind as they go into the journal: the declared ones, of the declared type, strings
     * and lists cut to their limits; nothing when they pass MAX_DATA_BYTES together.
     *
     * @param string $kind
     * @param array $fields name => value
     * @return array data (name => value), warnings (texts), error (a text, or null)
     */
    public function filterFields( $kind, array $fields )
    {
        $definition = $this->definition( $kind );
        $declared = $definition ? $definition['fields'] : array();
        $data = array();
        $warnings = array();
        foreach ( $fields as $name => $value )
        {
            $name = (string)$name;
            if ( !isset( $declared[$name] ) )
            {
                $warnings[] = "event $kind: the field $name is not declared and was dropped";
                continue;
            }
            $type = $declared[$name];
            $kept = self::typed( $value, $type );
            if ( $kept === null )
            {
                $warnings[] = "event $kind: the field $name is not of the type $type and was dropped";
                continue;
            }
            if ( $type === 'string' && mb_strlen( $kept, 'UTF-8' ) > self::MAX_STRING )
            {
                $kept = mb_substr( $kept, 0, self::MAX_STRING, 'UTF-8' );
                $warnings[] = "event $kind: the field $name was cut to " . self::MAX_STRING . ' characters';
            }
            if ( is_array( $kept ) && count( $kept ) > self::MAX_LIST )
            {
                $kept = array_slice( $kept, 0, self::MAX_LIST );
                $warnings[] = "event $kind: the field $name was cut to " . self::MAX_LIST . ' entries';
            }
            if ( $type === 'string[]' )
            {
                foreach ( $kept as $i => $string )
                {
                    if ( mb_strlen( $string, 'UTF-8' ) > self::MAX_STRING )
                    {
                        $kept[$i] = mb_substr( $string, 0, self::MAX_STRING, 'UTF-8' );
                        $warnings[] = "event $kind: an entry of the field $name was cut to " . self::MAX_STRING . ' characters';
                    }
                }
            }
            $data[$name] = $kept;
        }
        $error = null;
        $json = json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        if ( $json === false || strlen( $json ) > self::MAX_DATA_BYTES )
        {
            $error = "event $kind: its fields take more than " . self::MAX_DATA_BYTES . ' bytes; it is written without them';
            $data = array();
        }
        return array( 'data' => $data, 'warnings' => $warnings, 'error' => $error );
    }

    /**
     * @param mixed $value
     * @param string $type
     * @return mixed the value of that type, null when it is not one (never converted from another kind of value)
     */
    protected static function typed( $value, $type )
    {
        $int = function ( $v ) {
            if ( is_int( $v ) )
                return $v;
            return is_string( $v ) && preg_match( '/^-?\d{1,18}$/', $v ) ? (int)$v : null;
        };
        switch ( $type )
        {
            case 'int':
                return $int( $value );
            case 'string':
                return is_string( $value ) || is_int( $value ) ? (string)$value : null;
            case 'bool':
                return is_bool( $value ) ? $value : null;
            case 'int[]':
            case 'string[]':
                if ( !is_array( $value ) )
                    return null;
                $list = array();
                foreach ( $value as $entry )
                {
                    $entry = $type === 'int[]' ? $int( $entry ) : ( is_string( $entry ) || is_int( $entry ) ? (string)$entry : null );
                    if ( $entry === null )
                        return null;
                    $list[] = $entry;
                }
                return $list;
        }
        return null;
    }

    /**
     * @return string the kinds and their field names, sorted: a part of the schema hash ('' without kinds)
     */
    public function hashPart()
    {
        $parts = array();
        foreach ( $this->kinds as $kind => $definition )
        {
            $fields = array_keys( $definition['fields'] );
            sort( $fields );
            $parts[] = $kind . '(' . implode( ',', $fields ) . ')';
        }
        sort( $parts );
        return implode( ';', $parts );
    }

    /**
     * @return string[] the kinds and the refused declarations as lines of text (exp:graphql:status)
     */
    public function statusLines()
    {
        $lines = array();
        foreach ( $this->kinds as $kind => $definition )
        {
            $who = array();
            if ( $definition['object'] )
                $who[] = 'object';
            if ( !empty( $definition['recipient'] ) )
                $who[] = 'recipient';
            if ( $definition['policy'] !== null )
                $who[] = 'policy ' . implode( '/', $definition['policy'] );
            $fields = array();
            foreach ( $definition['fields'] as $name => $type )
                $fields[] = $name . ':' . $type;
            $lines[] = sprintf( '%s (%s) %s; fields %s', $kind, $definition['extension'], implode( ' and ', $who ), $fields ? implode( ' ', $fields ) : '-' );
        }
        foreach ( $this->refused as $refusal )
            $lines[] = sprintf( 'refused %s (%s): %s', $refusal['kind'] !== '' ? $refusal['kind'] : '-', $refusal['extension'], $refusal['reason'] );
        return $lines;
    }
}

?>
