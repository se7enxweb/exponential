<?php
/**
 * The template fetch functions of the module: the kernel instantiates their class with "new $className()" and no
 * arguments (eZModuleFunctionInfo::objectForClass()) and then calls the method on that object.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 */

use PHPUnit\Framework\TestCase;

class expWorkflowFetchFunctionsTest extends TestCase
{
    /** @return array<string, array> */
    private function functionList(): array
    {
        $FunctionList = array();
        include dirname( __DIR__, 3 ) . '/modules/expworkflow/function_definition.php';
        return $FunctionList;
    }

    public function testEveryFetchClassIsCreatedWithoutArgumentsAndHasItsMethod(): void
    {
        $list = $this->functionList();
        self::assertNotEmpty( $list );
        foreach ( $list as $name => $function )
        {
            $class = $function['call_method']['class'];
            $method = $function['call_method']['method'];
            $constructor = ( new ReflectionClass( $class ) )->getConstructor();
            self::assertTrue( $constructor === null || $constructor->getNumberOfRequiredParameters() === 0,
                "fetch( 'expworkflow', '$name' ): $class needs constructor arguments, the kernel passes none" );
            self::assertTrue( method_exists( new $class(), $method ), "$class::$method" );
        }
    }

    public function testTheContentTabFetchGoesThroughTheFunctionCollection(): void
    {
        self::assertSame( 'expWorkflowFunctionCollection', $this->functionList()['content_tab']['call_method']['class'] );
    }
}
