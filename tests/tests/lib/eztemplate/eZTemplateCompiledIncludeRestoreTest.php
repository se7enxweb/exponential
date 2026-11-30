<?php
/**
 * {include} gives a caller's variable back as it was, a variable holding null included, compiled as well as
 * interpreted.
 *
 * The compiled {include} saved a caller variable it was about to overwrite only when isset() was true, so a variable
 * holding null counted as missing and was removed after the include, where the interpreter (eZTemplate::hasVariable())
 * restores it. Each case is rendered both ways; output and the variable's state after the fetch must agree.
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
class eZTemplateCompiledIncludeRestoreTest extends PHPUnit\Framework\TestCase
{
    /** @var string directory of this class's template files and compiled templates */
    private static $dir;

    private $savedGlobals = array();

    public static function setUpBeforeClass(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        self::$dir = 'var/tmp/phpunit-eztemplate-increst-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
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

    public static function restoreTable()
    {
        // is_set() is false for null in both modes, so the state is read from the template object after the fetch
        $after = '[done]';
        return array(
            'a null variable is restored'  => array( array( 'x' => null ), $after, '(inner)[done]', true, null ),
            'a value is restored'          => array( array( 'x' => 'outer' ), $after, '(inner)[done]', true, 'outer' ),
            'a missing variable stays out' => array( array(), $after, '(inner)[done]', false, null ),
        );
    }

    public static function restoreProvider()
    {
        $rows = array();
        foreach ( self::restoreTable() as $name => $case )
        {
            foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
                $rows["$name, $mode"] = array_merge( array( $case[0], $case[1], $compiled ), array_slice( $case, 2 ) );
        }
        return $rows;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('restoreProvider')]
    public function testIncludeRestoresTheCallerVariable( $variables, $after, $compiled, $expectedOutput, $existsAfter, $valueAfter )
    {
        $included = self::$dir . '/included.tpl';
        if ( !file_exists( $included ) )
            file_put_contents( $included, '({$x})' );
        $source = "{include uri='file:$included' x='inner'}" . $after;
        list( $output, $errors, $tpl ) = $this->render( $source, $variables, '', $compiled );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( $expectedOutput, $output );
        $this->assertSame( $existsAfter, $tpl->hasVariable( 'x', '' ), 'variable exists after the fetch' );
        if ( $existsAfter )
            $this->assertSame( $valueAfter, $tpl->variable( 'x', '' ) );
    }
}
