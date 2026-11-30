<?php
/**
 * The fetch and fetch_alias template operators (eZTemplateExecuteOperator, eZFunctionHandler), interpreted and
 * compiled, on a module function definition of their own:
 *   - fetch with literal parameters, with a hash holding variables, with the whole parameter hash in a variable,
 *     an optional parameter left out (its default), a required parameter left out, an unknown module or function
 *   - fetch_alias with parameter names translated by fetchalias.ini, constants (also list constants with an
 *     escaped semicolon), a constant overridden by a parameter, an alias that is not defined
 *
 * The aliases are injected settings of fetchalias.ini; the module path list, the module function cache and the
 * injected settings are restored in tearDown(). Files go to a private directory under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group eztemplate
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('eztemplate')]
class eZTemplateFetchOperatorTestFunctions
{
    function greet( $name, $greeting )
    {
        return array( 'result' => "$greeting, $name" );
    }

    function join( $items, $glue )
    {
        return array( 'result' => implode( $glue, (array)$items ) );
    }
}

class eZTemplateFetchOperatorTest extends PHPUnit\Framework\TestCase
{
    private static $dir;
    private $saved = array();

    public static function setUpBeforeClass(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        self::$dir = 'var/tmp/phpunit-eztemplate-fetch-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        mkdir( self::$dir . '/compiled', 0777, true );
        mkdir( self::$dir . '/modules/x3fetch', 0777, true );
        file_put_contents( self::$dir . '/modules/x3fetch/function_definition.php', '<?php
$class = array( "class" => "eZTemplateFetchOperatorTestFunctions" );
$FunctionList = array();
$FunctionList["greet"] = array( "call_method" => $class + array( "method" => "greet" ),
    "parameters" => array( array( "name" => "name", "type" => "string", "required" => true ),
                           array( "name" => "greeting", "type" => "string", "required" => false, "default" => "Hello" ) ) );
$FunctionList["join"] = array( "call_method" => $class + array( "method" => "join" ),
    "parameters" => array( array( "name" => "items", "type" => "array", "required" => true ),
                           array( "name" => "glue", "type" => "string", "required" => false, "default" => "," ) ) );
$FunctionList["no_class"] = array( "call_method" => array( "class" => "eZTemplateFetchOperatorTestNoSuchClass", "method" => "greet" ),
    "parameters" => array() );
$FunctionList["no_method"] = array( "call_method" => $class + array( "method" => "noSuchMethod" ),
    "parameters" => array() );
' );
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTree( self::$dir );
    }

    private static function removeTree( $path )
    {
        if ( !$path || !file_exists( $path ) )
            return;
        if ( is_dir( $path ) )
        {
            foreach ( scandir( $path ) as $entry )
            {
                if ( $entry !== '.' && $entry !== '..' )
                    self::removeTree( $path . '/' . $entry );
            }
            rmdir( $path );
        }
        else
            unlink( $path );
    }

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        foreach ( array( 'eZTemplateCompilerSettings', 'eZSiteBasics', 'eZModuleGlobalPathList', 'eZGlobalModuleFunctionList' ) as $name )
            $this->saved[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
        unset( $GLOBALS['eZGlobalModuleFunctionList'] );
        eZModule::setGlobalPathList( array( self::$dir . '/modules' ) );
        eZINI::injectSettings( array( 'fetchalias.ini' => array(
            'x3_hello' => array( 'Module' => 'x3fetch', 'FunctionName' => 'greet', 'Parameter' => array( 'name' => 'who' ),
                                 'Constant' => array( 'greeting' => 'Hey' ) ),
            'x3_join' => array( 'Module' => 'x3fetch', 'FunctionName' => 'join', 'Constant' => array( 'items' => 'a;b\;c;;d', 'glue' => '|' ) ),
            // a parameter that is translated and has a constant: the constant is found by the untranslated name
            'x3_both' => array( 'Module' => 'x3fetch', 'FunctionName' => 'greet', 'Parameter' => array( 'name' => 'who', 'greeting' => 'salutation' ),
                                'Constant' => array( 'greeting' => 'Hey' ) ),
        ) ) );
    }

    protected function tearDown(): void
    {
        eZINI::injectSettings( array() );
        foreach ( $this->saved as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
    }

    private function render( $source, $variables, $compiled )
    {
        if ( $compiled )
        {
            unset( $GLOBALS['eZSiteBasics'] );
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = true;
            $GLOBALS['eZTemplateCompilerSettings']['compilation-directory'] = self::$dir . '/compiled';
        }
        else
        {
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = false;
            $GLOBALS['eZSiteBasics']['no-cache-adviced'] = true;
        }
        $file = self::$dir . '/' . md5( $source ) . '.tpl';
        if ( !file_exists( $file ) )
            file_put_contents( $file, $source );
        $tpl = new eZTemplate();
        $tpl->autoload();
        foreach ( $variables as $name => $value )
            $tpl->setVariable( $name, $value );
        $output = $tpl->fetch( $file );
        return array( $output, $tpl->errorLog(), $tpl->warningLog() );
    }

    public static function caseTable()
    {
        return array(
            'literal parameters'      => array( '{fetch("x3fetch","greet",hash("name","Ada","greeting","Hi"))}', array(), 'Hi, Ada' ),
            'default parameter'       => array( '{fetch("x3fetch","greet",hash("name","Ada"))}', array(), 'Hello, Ada' ),
            'variables in the hash'   => array( '{fetch("x3fetch","greet",hash("name",$n,"greeting",$g))}', array( 'n' => 'Bo', 'g' => 'Yo' ), 'Yo, Bo' ),
            'the hash in a variable'  => array( '{fetch("x3fetch","greet",$p)}', array( 'p' => array( 'name' => 'Cy' ) ), 'Hello, Cy' ),
            'array parameter'         => array( '{fetch("x3fetch","join",hash("items",array("x","y"),"glue","+"))}', array(), 'x+y' ),
            'result in a variable'    => array( '{def $r=fetch("x3fetch","greet",hash("name","Di"))}[{$r}]{undef $r}', array(), '[Hello, Di]' ),
            'alias with translation'  => array( '{fetch_alias("x3_hello",hash("who","Ed"))}', array(), 'Hey, Ed' ),
            'alias with a variable'   => array( '{fetch_alias("x3_hello",hash("who",$w))}', array( 'w' => 'Flo' ), 'Hey, Flo' ),
            'alias list constant'     => array( '{fetch_alias("x3_join")}', array(), 'a|b;c|d' ),
            'alias constant overridden' => array( '{fetch_alias("x3_join",hash("glue","/"))}', array(), 'a/b;c/d' ),
            // a translated parameter with a constant (eZFunctionHandler::executeAlias()): the constant wins over the
            // translated name, only the untranslated name overrides it
            'alias translated constant'            => array( '{fetch_alias("x3_both",hash("who","Lu"))}', array(), 'Hey, Lu' ),
            'alias translated constant, translated name' => array( '{fetch_alias("x3_both",hash("who","Lu","salutation","Yo"))}', array(), 'Hey, Lu' ),
            'alias translated constant, untranslated name' => array( '{fetch_alias("x3_both",hash("who","Lu","greeting","Ok"))}', array(), 'Ok, Lu' ),
            'alias translated constant, variable value' => array( '{fetch_alias("x3_both",hash("who",$w,"greeting",$g))}', array( 'w' => 'Mo', 'g' => 'Hi' ), 'Hi, Mo' ),
            // the whole parameter hash in a variable: the constants apply as with a literal hash
            'alias hash variable, constant applied' => array( '{fetch_alias("x3_hello",$p)}', array( 'p' => array( 'who' => 'Gil' ) ), 'Hey, Gil' ),
            'alias hash variable, constant overridden' => array( '{fetch_alias("x3_hello",$p)}', array( 'p' => array( 'who' => 'Hal', 'greeting' => 'Yo' ) ), 'Yo, Hal' ),
            'alias hash variable, null overrides the constant' => array( '{fetch_alias("x3_hello",$p)}', array( 'p' => array( 'who' => 'Ivy', 'greeting' => null ) ), 'Hello, Ivy' ),
            'alias hash variable, untranslated name ignored' => array( '{fetch_alias("x3_hello",$p)}', array( 'p' => array( 'who' => 'Jo', 'name' => 'Kai' ) ), 'Hey, Jo' ),
            'alias list hash variable, empty hash' => array( '{fetch_alias("x3_join",$p)}', array( 'p' => array() ), 'a|b;c|d' ),
            'alias list hash variable, glue given' => array( '{fetch_alias("x3_join",$p)}', array( 'p' => array( 'glue' => '-' ) ), 'a-b;c-d' ),
            'alias list hash variable, glue null' => array( '{fetch_alias("x3_join",$p)}', array( 'p' => array( 'glue' => null ) ), 'a,b;c,d' ),
        );
    }

    public static function renderProvider()
    {
        $rows = array();
        foreach ( self::caseTable() as $name => $case )
        {
            $rows["$name, interpreted"] = array( $case[0], $case[1], false, $case[2] );
            $rows["$name, compiled"] = array( $case[0], $case[1], true, $case[2] );
        }
        return $rows;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('renderProvider')]
    public function testFetch( $source, $variables, $compiled, $expected )
    {
        list( $output, $errors ) = $this->render( $source, $variables, $compiled );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( $expected, $output );
    }

    public static function modeProvider()
    {
        return array( 'interpreted' => array( false ), 'compiled' => array( true ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('modeProvider')]
    public function testFailedFetchesRenderNothing( $compiled )
    {
        $mode = $compiled ? 'c' : 'i';
        foreach ( array(
            '[{fetch("x3fetch","greet",hash())}]',
            '[{fetch("x3fetch","no_such_function",hash())}]',
            '[{fetch("no_such_module_x3","greet",hash())}]',
            // a defined function whose class or method cannot be loaded when the template is compiled
            '[{fetch("x3fetch","no_class",hash())}]',
            '[{fetch("x3fetch","no_method",hash())}]',
        ) as $source )
        {
            list( $output ) = @$this->render( $source . '{* ' . $mode . ' *}', array(), $compiled );
            $this->assertSame( '[]', $output, $source );
        }
    }

    /**
     * A compiled template can run in another process than the one that compiled it: a running PHP-FPM or Velocity
     * worker whose autoload does not know a new kernel class yet. The compiled call checks the class and the method
     * first, so such a worker renders no result instead of a fatal "Class not found" on the page.
     */
    public function testCompiledFetchChecksTheClassAndMethodBeforeTheCall()
    {
        list( $output ) = $this->render( '{fetch("x3fetch","greet",hash("name","Gus"))}{* guard *}', array(), true );
        $this->assertSame( 'Hello, Gus', $output );
        $code = '';
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( self::$dir . '/compiled', FilesystemIterator::SKIP_DOTS ) ) as $file )
        {
            $source = file_get_contents( (string)$file );
            if ( strpos( $source, "'greet'" ) !== false && strpos( $source, 'Gus' ) !== false )
                $code = $source;
        }
        $this->assertNotSame( '', $code, 'the compiled template' );
        $this->assertStringContainsString( "if ( class_exists( 'eZTemplateFetchOperatorTestFunctions' ) && method_exists( 'eZTemplateFetchOperatorTestFunctions', 'greet' ) )", $code );
        $this->assertMatchesRegularExpression( '/else\s*\{\s*eZDebug::writeError\(/', $code );
    }

    /**
     * A variable that holds null instead of a hash is not an error in compiled code: it is a hash without keys, so
     * every constant applies.
     */
    public function testCompiledAliasWithANullHashVariableAppliesTheConstants()
    {
        list( $output, $errors ) = $this->render( '{fetch_alias("x3_hello",$p)}', array( 'p' => null ), true );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( 'Hey, ', $output );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('modeProvider')]
    public function testUndefinedAliasRendersNothing( $compiled )
    {
        list( $output, $errors, $warnings ) = @$this->render( '[{fetch_alias("x3_no_such_alias")}]{* ' . ( $compiled ? 'c' : 'i' ) . ' *}', array(), $compiled );
        $this->assertSame( '[]', $output );
    }
}
