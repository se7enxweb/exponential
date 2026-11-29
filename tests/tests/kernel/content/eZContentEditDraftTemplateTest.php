<?php
/**
 * File containing the eZContentEditDraftTemplateTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * The draft page of the standard design posts to the address form that carries the version slot,
 * so the edit and source languages stay in their own slots.
 */
class eZContentEditDraftTemplateTest extends PHPUnit\Framework\TestCase
{
    public function testStandardDraftPageFormPostsTheVersionSlot()
    {
        $file = dirname( __DIR__, 4 ) . '/design/standard/templates/content/edit_draft.tpl';
        $this->assertFileExists( $file );
        $source = file_get_contents( $file );

        $this->assertSame( 1, preg_match( '/<form[^>]*action=\{concat\(([^}]*)\)\|ezurl\}/', $source, $m ), 'form action not found' );
        $this->assertStringContainsString( "'/f/'", $m[1] );
        $this->assertLessThan( strpos( $m[1], "'/f/'" ), strpos( $m[1], '$object.id' ), 'id before the version slot' );
        $this->assertLessThan( strpos( $m[1], '$edit_language' ), strpos( $m[1], "'/f/'" ), 'version slot before the edit language' );
        $this->assertLessThan( strpos( $m[1], '$from_language' ), strpos( $m[1], '$edit_language' ), 'edit before the source language' );
    }
}
