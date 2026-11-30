<?php
/**
 * The removal page of the standard design states a refusal: when the removal information says the user may not
 * remove everything, the page says so and the Confirm button is disabled; otherwise the page is unchanged.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';
require_once __DIR__ . '/AdminReverseRelationCheckTest.php';

class StandardRemoveObjectRefusalTest extends PHPUnit\Framework\TestCase
{
    const TEMPLATE = 'design/standard/templates/node/removeobject.tpl';

    private static function variables()
    {
        $variables = AdminReverseRelationCheckTest::removeVariables( null );
        $variables['DeleteResult'] = array( array( 'nodeName' => 'Press photos', 'childCount' => 2, 'additionalWarning' => '' ),
                                            array( 'nodeName' => 'Logos', 'childCount' => 0, 'additionalWarning' => '' ) );
        return $variables;
    }

    private static function html( $canRemoveAll )
    {
        $variables = self::variables();
        $variables['remove_info']['can_remove_all'] = $canRemoveAll;
        return AdminReverseRelationCheckTest::render( self::TEMPLATE, $variables );
    }

    private static function confirmButton( $html )
    {
        PHPUnit\Framework\Assert::assertSame( 1, preg_match( '#<input[^>]*name="ConfirmButton"[^>]*/>#', $html, $m ), 'one Confirm button' );
        return $m[0];
    }

    public function testRefusalIsStatedAndConfirmIsDisabled()
    {
        $html = self::html( false );
        $this->assertStringContainsString( 'Insufficient permissions', $html );
        $this->assertStringContainsString( 'try removing only the locations that you are allowed to remove', $html );
        $this->assertStringContainsString( 'disabled', self::confirmButton( $html ) );
    }

    public function testPageIsUnchangedWhenEverythingMayBeRemoved()
    {
        $html = self::html( true );
        $this->assertStringNotContainsString( 'Insufficient permissions', $html );
        $this->assertStringContainsString( 'Are you sure you want to remove these items?', $html );
        $this->assertStringNotContainsString( 'disabled', self::confirmButton( $html ) );
    }

    public function testOverridesWithoutRemoveInfoStillRender()
    {
        $variables = self::variables();
        unset( $variables['remove_info'] );
        $html = AdminReverseRelationCheckTest::render( self::TEMPLATE, $variables );
        $this->assertStringNotContainsString( 'Insufficient permissions', $html );
        $this->assertStringNotContainsString( 'disabled', self::confirmButton( $html ) );
    }
}
