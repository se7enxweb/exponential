<?php
/**
 * The access denied page's reason: View::accessDeniedDebugText() lists the required function and the policies that
 * did not match (also for incomplete policies), View::accessDeniedReason() hands the module and function to the
 * template only when the reason is enabled. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/error/ErrorAccessDeniedReasonTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Error\View;

class ErrorAccessDeniedReasonTest extends PHPUnit\Framework\TestCase
{
    private function accessList()
    {
        return array(
            'FunctionRequired' => array( 'Module' => 'content', 'Function' => 'read', 'ClassID' => 0, 'MainNodeID' => 12 ),
            'PolicyList' => array(
                array( 'PolicyID' => 7, 'LimitationList' => array( 'Limitation' => 'Subtree', 'Required' => array( '/1/2/' ) ) ),
            ),
        );
    }

    public function testDebugTextListsFunctionAndPolicies()
    {
        $text = View::accessDeniedDebugText( $this->accessList() );

        $this->assertStringContainsString( 'Module : content', $text );
        $this->assertStringContainsString( 'Function : read', $text );
        $this->assertStringContainsString( 'PolicyID : 7', $text );
        $this->assertStringContainsString( 'Limitation : Subtree', $text );
        $this->assertStringContainsString( 'Required : /1/2/', $text );
    }

    public function testDebugTextSurvivesIncompletePolicies()
    {
        $list = $this->accessList();
        $list['PolicyList'] = array(
            array( 'Limitation' => 'Owner' ),
            array( 'PolicyID' => 3, 'LimitationList' => array( 'Limitation' => 'Section', 'Required' => '1' ) ),
            array( 'PolicyID' => 4 ),
        );

        $warnings = array();
        set_error_handler( function ( $no, $str ) use ( &$warnings ) { $warnings[] = $str; return true; } );
        try
        {
            $text = View::accessDeniedDebugText( $list );
        }
        finally
        {
            restore_error_handler();
        }

        $this->assertSame( array(), $warnings );
        $this->assertIsString( $text );
        $this->assertStringContainsString( 'Limitation : Section', $text );
        $this->assertStringContainsString( 'Required : 1', $text );
    }

    public function testDebugTextNamesAnOwnerLimitation()
    {
        $list = $this->accessList();
        $list['PolicyList'] = array( array( 'PolicyID' => 9, 'LimitationList' => array( 'Limitation' => 'Owner' ) ) );

        $text = View::accessDeniedDebugText( $list );

        $this->assertStringContainsString( 'Limitation : Owner', $text );
        $this->assertStringContainsString( "Required : \n", $text );
    }

    public function testListWithoutFunctionRequired()
    {
        $text = View::accessDeniedDebugText( array() );

        $this->assertStringContainsString( 'Function required:', $text );
        $this->assertStringContainsString( "Policies that didn't match:", $text );
        $this->assertSame( array(), View::accessDeniedReason( array(), true ) );
    }

    public function testDebugTextOfANonListIsNull()
    {
        $this->assertNull( View::accessDeniedDebugText( 0 ) );
    }

    public function testReasonOnlyWhenEnabled()
    {
        $this->assertSame(
            array( 'module_required' => 'content', 'function_required' => 'read' ),
            View::accessDeniedReason( $this->accessList(), true )
        );
        $this->assertSame( array(), View::accessDeniedReason( $this->accessList(), false ) );
        $this->assertSame( array(), View::accessDeniedReason( 0, true ) );
    }
}
