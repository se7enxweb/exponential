<?php
/**
 * The inventory of the ezjscore server functions of an installation (exp:api:ezjscore:inventory,
 * doc/eng-us/headless/services-bridge.md): every function of every [ezjscServer_*] block of ezjscore.ini in effect,
 * classified for the services bridge (expApiEzjscoreBridge):
 *
 *   headless-useful  a data read or an action with clear inputs and outputs: may be put on the contract
 *   ui-only          answers HTML, a template, JavaScript or CSS, or helps an admin widget
 *   unsafe           debug or configuration internals, file system or shell access, or a write without a
 *                    permission or form token check
 *   dead             the class or the method is not there
 *
 * expservices functions (classes extending expServiceBase) are read from their declarations (summary, access,
 * write, args, returns, and the optional post and output); the others from their code. The required positional
 * arguments and the POST fields of a function are read off its code (self::arg( $args, n, type ) without a default
 * is required, self::post( name, type ) likewise), one helper deep.
 *
 * Classification reads code, so it is a strong hint, not a proof: the bridge exposes only what the allowlist names
 * AND the inventory calls headless-useful, so a function that the scan gets wrong is at worst left out.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEzjscoreInventory
{
    const USEFUL = 'headless-useful';
    const UI = 'ui-only';
    const UNSAFE = 'unsafe';
    const DEAD = 'dead';

    const CATEGORIES = array( self::USEFUL, self::UI, self::UNSAFE, self::DEAD );

    /** Sections whose functions are debug or configuration internals, whatever their code says. */
    const INTERNAL_SECTIONS = array( 'expdebug' => 'debug internals', 'expdebugbar' => 'debug internals', 'expini' => 'configuration internals (INI values may hold secrets)',
                                     'exprad' => 'code generation (writes files)', 'expvelocity' => 'application server internals' );

    /** Classes that serve JavaScript, CSS or templates to the browser. */
    const UI_CLASSES = array( 'ezjscServerFunctionsJs', 'expUiServerFunctions' );

    /** Calls that touch the file system or run programs. */
    const FILE_PATTERN = '/(?<![\w>:$])(file_put_contents|unlink|rmdir|mkdir|rename|copy|fopen|tempnam|exec|shell_exec|system|passthru|proc_open|popen|move_uploaded_file)\s*\(|eZFile::(create|rename)|eZDir::(recursiveDelete|mkdir|cleanupEmptyDirectories)|eZFileHandler::|`[^`]+`/';

    /** Calls that change stored data. */
    const WRITE_PATTERN = '/->(store|storeObjectAttributes|remove|removeThis|purge|publish|setAttribute|sync)\s*\(|eZContentFunctions::|eZOperationHandler::execute|eZContentObjectTreeNode::(removeSubtrees|hideSubTree|unhideSubTree|move)|->query\s*\(\s*["\'](INSERT|UPDATE|DELETE)/i';

    /** Checks that make a write safe: a policy, a node permission, a form token. */
    const GUARD_PATTERN = '/hasAccessTo|canEdit|canRead|canCreate|canRemove|canMoveFrom|canHide|::can\s*\(|ezxFormToken|guard\s*\(|requireWrite|hasAccessToLimitation|checkAccess|currentUserHasAccess/';

    /** Answers made for a browser. */
    const UI_PATTERN = '/eZTemplate::factory|templateInit\s*\(|->fetch\s*\(\s*["\']design:|["\']<(div|span|li|ul|table|tr|td|a |p>|option|script|style)|ezjscPacker::|text\/javascript|text\/css|ezjscAjaxContent::nodeToHTML/i';

    /** @var array|null the rows of the last scan */
    protected $rows = null;

    /** @var eZINI */
    protected $ini;

    /**
     * @param eZINI|null $ini ezjscore.ini (null: the siteaccess')
     */
    public function __construct( $ini = null )
    {
        $this->ini = $ini !== null ? $ini : eZINI::instance( 'ezjscore.ini' );
    }

    /**
     * @return array section => block settings (Class, File, TemplateFunction, Functions, RequirePolicy, PermissionPrFunction)
     */
    public function sections()
    {
        $sections = array();
        foreach ( array_keys( (array)$this->ini->groups() ) as $group )
        {
            if ( strpos( $group, 'ezjscServer_' ) !== 0 )
                continue;
            $section = substr( $group, strlen( 'ezjscServer_' ) );
            $block = (array)$this->ini->group( $group );
            $sections[$section] = array(
                'class' => isset( $block['Class'] ) && $block['Class'] !== '' ? (string)$block['Class'] : $section,
                'file' => isset( $block['File'] ) ? (string)$block['File'] : '',
                'template' => isset( $block['TemplateFunction'] ) && $block['TemplateFunction'] === 'true',
                'functions' => isset( $block['Functions'] ) ? array_values( array_filter( (array)$block['Functions'], 'strlen' ) ) : array(),
                'requirePolicy' => isset( $block['RequirePolicy'] ) ? (string)$block['RequirePolicy'] : '',
                'perFunction' => isset( $block['PermissionPrFunction'] ) && $block['PermissionPrFunction'] === 'enabled',
            );
        }
        ksort( $sections );
        return $sections;
    }

    /**
     * Scans every function of every section.
     *
     * @return array[] rows: section, class, method, origin (expservices|ezjscore|template), category, reasons, summary,
     *                 access, write, args (name => type), required (argument positions), post (name => array( type,
     *                 required )), output (a JSON Schema, null when unknown), returns
     */
    public function scan()
    {
        if ( $this->rows !== null )
            return $this->rows;
        $rows = array();
        foreach ( $this->sections() as $section => $block )
        {
            if ( $block['file'] !== '' && is_file( $block['file'] ) )
                include_once $block['file'];
            $base = array( 'section' => $section, 'class' => $block['class'], 'summary' => '', 'access' => null, 'write' => null,
                           'args' => array(), 'required' => array(), 'post' => array(), 'output' => null, 'returns' => '', 'input' => null,
                           'functions' => $block['functions'], 'requirePolicy' => $block['requirePolicy'], 'perFunction' => $block['perFunction'] );
            if ( $block['template'] )
            {
                $rows[] = array( 'method' => '*', 'origin' => 'template', 'category' => self::UI, 'reasons' => array( 'a template function (TemplateFunction=true)' ) ) + $base;
                continue;
            }
            if ( !class_exists( $block['class'] ) )
            {
                $rows[] = array( 'method' => '*', 'origin' => 'ezjscore', 'category' => self::DEAD, 'reasons' => array( 'the class ' . $block['class'] . ' is not there' ) ) + $base;
                continue;
            }
            if ( class_exists( 'expServiceBase' ) && is_subclass_of( $block['class'], 'expServiceBase' ) )
            {
                $class = $block['class'];
                foreach ( (array)$class::$services as $method => $declaration )
                    $rows[] = $this->expServicesRow( $base, (string)$method, (array)$declaration );
                continue;
            }
            foreach ( $this->methodsOf( $block['class'] ) as $method )
                $rows[] = $this->ezjscoreRow( $base, $method );
        }
        return $this->rows = $rows;
    }

    /**
     * @param string $class
     * @return string[] the public static methods a request may call: those the class declares itself, as
     *                  ezjscServerRouter::staticHasFunction() decides (an inherited one is not callable)
     */
    public function methodsOf( $class )
    {
        $methods = array();
        $reflection = new ReflectionClass( $class );
        foreach ( $reflection->getMethods( ReflectionMethod::IS_PUBLIC ) as $method )
        {
            if ( !$method->isStatic() || $method->getDeclaringClass()->getName() !== $reflection->getName() || strpos( $method->getName(), '__' ) === 0 )
                continue;
            if ( in_array( $method->getName(), array( 'getCacheTime' ), true ) )
                continue;
            $methods[] = $method->getName();
        }
        sort( $methods );
        return $methods;
    }

    /**
     * @param array $base
     * @param string $method
     * @param array $declaration
     * @return array a row of an expservices function
     */
    protected function expServicesRow( array $base, $method, array $declaration )
    {
        $row = array( 'method' => $method, 'origin' => 'expservices', 'reasons' => array() ) + $base;
        $row['summary'] = isset( $declaration['summary'] ) ? (string)$declaration['summary'] : '';
        $row['access'] = isset( $declaration['access'] ) ? $declaration['access'] : 'user';
        $row['write'] = !empty( $declaration['write'] );
        $row['args'] = isset( $declaration['args'] ) ? (array)$declaration['args'] : array();
        $row['returns'] = isset( $declaration['returns'] ) ? (string)$declaration['returns'] : '';
        if ( !is_callable( array( $base['class'], $method ) ) )
        {
            $row['category'] = self::DEAD;
            $row['reasons'][] = 'declared, but ' . $base['class'] . '::' . $method . '() is not there';
            return $row;
        }
        $source = self::source( $base['class'], $method );
        list( $row['required'], $row['post'] ) = self::argumentsOf( $source, $base['class'] );
        if ( isset( $declaration['post'] ) && is_array( $declaration['post'] ) )
        {
            foreach ( $declaration['post'] as $name => $type )
                $row['post'][$name] = array( is_array( $type ) ? (string)$type[0] : (string)$type, is_array( $type ) && !empty( $type[1] ) );
        }
        $row['output'] = isset( $declaration['output'] ) && is_array( $declaration['output'] ) ? $declaration['output'] : null;
        if ( isset( self::INTERNAL_SECTIONS[$base['section']] ) )
            $row['reasons'][] = self::INTERNAL_SECTIONS[$base['section']];
        if ( $row['write'] && $row['access'] === 'public' )
            $row['reasons'][] = 'a write open to anonymous users';
        if ( preg_match( self::FILE_PATTERN, $source, $m ) )
            $row['reasons'][] = 'file system or program access (' . trim( $m[0], " (\t" ) . ')';
        if ( $row['reasons'] )
        {
            $row['category'] = self::UNSAFE;
            return $row;
        }
        if ( stripos( $row['returns'], 'html' ) !== false || preg_match( self::UI_PATTERN, $source ) )
        {
            $row['category'] = self::UI;
            $row['reasons'][] = 'answers HTML or a template';
            return $row;
        }
        $row['category'] = self::USEFUL;
        $row['reasons'][] = $row['write'] ? 'declared write with access ' . self::accessText( $row['access'] ) : 'declared read with access ' . self::accessText( $row['access'] );
        return $row;
    }

    /**
     * @param array $base
     * @param string $method
     * @return array a row of another ezjscore function
     */
    protected function ezjscoreRow( array $base, $method )
    {
        $row = array( 'method' => $method, 'origin' => 'ezjscore', 'reasons' => array() ) + $base;
        $source = self::source( $base['class'], $method );
        $declared = self::declaredSchema( $base['class'], $method );
        if ( $declared !== null )
        {
            $row['summary'] = $declared['summary'];
            $row['input'] = $declared['input'];
            $row['output'] = $declared['output'];
            $row['write'] = $declared['write'];
        }
        if ( isset( self::INTERNAL_SECTIONS[$base['section']] ) )
            $row['reasons'][] = self::INTERNAL_SECTIONS[$base['section']];
        if ( preg_match( self::FILE_PATTERN, $source, $m ) )
            $row['reasons'][] = 'file system or program access (' . trim( $m[0], " (\t" ) . ')';
        $writes = preg_match( self::WRITE_PATTERN, $source ) === 1;
        if ( $row['write'] === null )
            $row['write'] = $writes;
        if ( $writes && !preg_match( self::GUARD_PATTERN, $source ) && !$base['functions'] )
            $row['reasons'][] = 'writes without a permission or form token check';
        if ( $row['reasons'] )
        {
            $row['category'] = self::UNSAFE;
            return $row;
        }
        if ( in_array( strtolower( $base['class'] ), array_map( 'strtolower', self::UI_CLASSES ), true ) || preg_match( self::UI_PATTERN, $source ) )
        {
            $row['category'] = self::UI;
            $row['reasons'][] = 'answers HTML, a template, JavaScript or CSS';
            return $row;
        }
        $row['category'] = self::USEFUL;
        $row['reasons'][] = $declared !== null ? 'declares its input and output' : 'answers data (no schema declared: needs #[expApiFunction] or @api-input/@api-output to be exposed)';
        return $row;
    }

    /**
     * The schema a function declares: the attribute #[expApiFunction( ... )] or the docblock tags @api-summary,
     * @api-input <JSON Schema>, @api-output <JSON Schema>, @api-write.
     *
     * @param string $class
     * @param string $method
     * @return array|null array( summary, input, output, write ) or null when it declares none
     */
    public static function declaredSchema( $class, $method )
    {
        try
        {
            $reflection = new ReflectionMethod( $class, $method );
        }
        catch ( ReflectionException $e )
        {
            return null;
        }
        if ( method_exists( $reflection, 'getAttributes' ) )
        {
            foreach ( $reflection->getAttributes( 'expApiFunction' ) as $attribute )
            {
                $instance = $attribute->newInstance();
                return array( 'summary' => $instance->summary, 'input' => $instance->input, 'output' => $instance->output, 'write' => $instance->write );
            }
        }
        $doc = (string)$reflection->getDocComment();
        if ( $doc === '' || strpos( $doc, '@api-output' ) === false )
            return null;
        $tag = function ( $name ) use ( $doc ) {
            // a tag runs to the next tag or the end of the comment; the leading asterisks of its lines are dropped
            if ( !preg_match( '/@' . preg_quote( $name, '/' ) . '\b(.*?)(?=\n\s*\*\s*@|\*\/)/s', $doc, $m ) )
                return null;
            return trim( preg_replace( '/\n\s*\*\s?/', "\n", $m[1] ) );
        };
        $input = $tag( 'api-input' );
        $output = json_decode( (string)$tag( 'api-output' ), true );
        $decodedInput = $input !== null ? json_decode( $input, true ) : array( 'type' => 'object', 'properties' => array() );
        if ( !is_array( $output ) || !is_array( $decodedInput ) )
            return null;
        $summary = $tag( 'api-summary' );
        return array( 'summary' => $summary !== null ? $summary : '', 'input' => $decodedInput, 'output' => $output,
                      'write' => $tag( 'api-write' ) !== null );
    }

    /**
     * @param string $class
     * @param string $method
     * @return string the code of the method ('' when it cannot be read)
     */
    public static function source( $class, $method )
    {
        try
        {
            $reflection = new ReflectionMethod( $class, $method );
        }
        catch ( ReflectionException $e )
        {
            return '';
        }
        $file = $reflection->getFileName();
        if ( !$file || !is_readable( $file ) )
            return '';
        $lines = file( $file );
        $source = implode( '', array_slice( $lines, $reflection->getStartLine() - 1, $reflection->getEndLine() - $reflection->getStartLine() + 1 ) );
        // a method named like a file function (rename, copy) is not a call of that function
        return preg_replace( '/\bfunction\s+&?(\w+)\s*\(/', 'function $1 /* declaration */ (', $source );
    }

    /**
     * The positional arguments a function requires and the POST fields it reads, from its code and the code of the
     * helpers of its class it passes $args to (one level).
     *
     * @param string $source
     * @param string $class
     * @return array array( required positions, name => array( type, required ) )
     */
    public static function argumentsOf( $source, $class )
    {
        $bodies = array( $source );
        if ( preg_match_all( '/(?:self|static)::(\w+)\s*\(\s*\$args\b/', $source, $calls ) )
        {
            foreach ( array_unique( $calls[1] ) as $helper )
            {
                if ( !in_array( $helper, array( 'arg', 'paging', 'pageOf', 'guard' ), true ) && method_exists( $class, $helper ) )
                    $bodies[] = self::source( $class, $helper );
            }
        }
        $required = array();
        $post = array();
        foreach ( $bodies as $body )
        {
            if ( preg_match_all( '/\barg\(\s*\$args\s*,\s*(\d+)\s*,\s*[\'"](\w+)[\'"]\s*(\)|,)/', $body, $found, PREG_SET_ORDER ) )
            {
                foreach ( $found as $one )
                {
                    if ( $one[3] === ')' )
                        $required[(int)$one[1]] = true;
                }
            }
            if ( preg_match_all( '/\bpost\(\s*[\'"](\w+)[\'"]\s*,\s*[\'"](\w+)[\'"]\s*(\)|,)/', $body, $found, PREG_SET_ORDER ) )
            {
                foreach ( $found as $one )
                {
                    $isRequired = $one[3] === ')';
                    $post[$one[1]] = array( $one[2], $isRequired || ( isset( $post[$one[1]] ) && $post[$one[1]][1] ) );
                }
            }
        }
        ksort( $required );
        return array( array_keys( $required ), $post );
    }

    /**
     * @param mixed $access
     * @return string
     */
    public static function accessText( $access )
    {
        return is_array( $access ) ? implode( '/', array_slice( $access, 0, 2 ) ) : (string)$access;
    }

    /**
     * @return array class => category => count, and the totals under '*'
     */
    public function counts()
    {
        $counts = array( '*' => array_fill_keys( self::CATEGORIES, 0 ) );
        foreach ( $this->scan() as $row )
        {
            $key = $row['section'] . ' (' . $row['class'] . ')';
            if ( !isset( $counts[$key] ) )
                $counts[$key] = array_fill_keys( self::CATEGORIES, 0 );
            $counts[$key][$row['category']]++;
            $counts['*'][$row['category']]++;
        }
        return $counts;
    }

    /**
     * @param string $section
     * @param string $method
     * @return array|null the row of one function
     */
    public function row( $section, $method )
    {
        foreach ( $this->scan() as $row )
        {
            if ( $row['section'] === $section && $row['method'] === $method )
                return $row;
        }
        return null;
    }
}

?>
