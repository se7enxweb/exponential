<?php
/**
 * Setup > System information lists PHP's autoload functions. Pure helper of the view; no database.
 *
 * PHP accepts five kinds of them: the name of a function, a static method, a method of an object, a closure and an
 * object that can be called itself. The template prints each as text.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Setup\Info;

class SetupInfoAutoloadFunctionsTest extends PHPUnit\Framework\TestCase
{
    public function testEveryKindIsShownByItsName()
    {
        $callable = new class { public function __invoke( $class ) {} public function load( $class ) {} };
        $closure = static function ( $class ) {};
        $line = __LINE__ - 1;

        $names = Info::autoloadFunctionNames(
            array( 'strlen', array( 'DateTime', 'createFromFormat' ), array( $callable, 'load' ), $closure, $callable ),
            __DIR__ );

        $this->assertCount( 5, $names );
        foreach ( $names as $name )
            $this->assertIsString( $name );
        $this->assertSame( 'strlen', $names[0] );
        $this->assertSame( 'DateTime::createFromFormat', $names[1] );
        $this->assertSame( 'class@anonymous::load', $names[2] );
        $this->assertStringStartsWith( '{closure} ', $names[3] );
        $this->assertStringEndsWith( basename( __FILE__ ) . ':' . $line, $names[3] );
        $this->assertSame( 'class@anonymous', $names[4], 'without the path PHP adds to the name' );
    }

    public function testARegisteredObjectReachesTheTemplateAsText()
    {
        $callable = new class { public function __invoke( $class ) {} };
        spl_autoload_register( $callable );
        try
        {
            $names = Info::autoloadFunctionNames( spl_autoload_functions(), __DIR__ );
        }
        finally
        {
            spl_autoload_unregister( $callable );
        }

        $this->assertContains( 'class@anonymous', $names );
        $this->assertSame( array(), array_filter( $names, 'is_object' ) );
    }
}
