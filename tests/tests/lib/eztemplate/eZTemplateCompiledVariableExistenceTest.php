<?php
/**
 * {let} and {default} treat a variable holding null as existing, compiled as well as interpreted.
 *
 * The compiled code tested existence with isset(), which is false for null, so a variable passed as null was
 * overwritten by {default} and removed at its end tag. The interpreter asks eZTemplate::hasVariable(), which is
 * true for null. Each case is rendered both ways; output and the variable's state after the fetch must agree.
 *
 * No kernel bootstrap, no database and no siteaccess: a bare eZTemplate with the lib/eztemplate autoloads.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group eztemplate
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('eztemplate')]
class eZTemplateCompiledVariableExistenceTest extends PHPUnit\Framework\TestCase
{
    /** @var string directory of this class's template files and compiled templates */
    private static $dir;

    private $savedGlobals = array();

    public static function setUpBeforeClass(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        self::$dir = 'var/tmp/phpunit-eztemplate-exist-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        mkdir( self::$dir . '/compiled', 0777, true );
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTree( self::$dir );
    }

    protected function setUp(): void
    {
        foreach ( array( 'eZTemplateCompilerSettings', 'eZSiteBasics' ) as $name )
            $this->savedGlobals[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
    }

    protected function tearDown(): void
    {
        foreach ( $this->savedGlobals as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
    }

    private static function removeTree( $path )
    {
        if ( !$path || !file_exists( $path ) )
            return;
        if ( is_dir( $path ) && !is_link( $path ) )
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

    private function render( $source, $variables, $namespace, $compiled )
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
            $tpl->setVariable( $name, $value, $namespace );
        $output = $tpl->fetch( $file );
        return array( $output, $tpl->errorLog(), $tpl );
    }

    public static function existenceTable()
    {
        $body = '[{if is_null($x)}null{else}{$x}{/if}]';
        return array(
            'default keeps null'                =>
                array( "{default x='fallback'}$body{/default}", array( 'x' => null ), '', '[null]', true, null ),
            'default defines a missing variable' =>
                array( "{default x='fallback'}$body{/default}", array(), '', '[fallback]', false, null ),
            'default keeps a given value'       =>
                array( "{default x='fallback'}$body{/default}", array( 'x' => 'given' ), '', '[given]', true, 'given' ),
            'let keeps null'                    =>
                array( "{let x='other'}$body{/let}", array( 'x' => null ), '', '[null]', true, null ),
            'default keeps null in a namespace' =>
                array( "{default name=ns x='fallback'}" . str_replace( '$x', '$ns:x', $body ) . '{/default}', array( 'x' => null ), 'ns', '[null]', true, null ),
        );
    }

    public static function existenceProvider()
    {
        $rows = array();
        foreach ( self::existenceTable() as $name => $case )
        {
            foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
                $rows["$name, $mode"] = array_merge( array( $case[0], $case[1], $case[2], $compiled ), array_slice( $case, 3 ) );
        }
        return $rows;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('existenceProvider')]
    public function testExistence( $source, $variables, $namespace, $compiled, $expectedOutput, $existsAfter, $valueAfter )
    {
        list( $output, $errors, $tpl ) = $this->render( $source, $variables, $namespace, $compiled );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( $expectedOutput, $output );
        $this->assertSame( $existsAfter, $tpl->hasVariable( 'x', $namespace ), 'variable exists after the fetch' );
        if ( $existsAfter )
            $this->assertSame( $valueAfter, $tpl->variable( 'x', $namespace ) );
    }
}
