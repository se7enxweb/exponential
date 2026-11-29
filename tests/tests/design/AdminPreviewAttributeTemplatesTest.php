<?php
/**
 * content.ini [AdminPreviewSettings] AttributeTemplates[]: the templates an extension shows after the label of every
 * field in the default full view of the admin4 design (node/view/admin_preview.tpl). Checked on the files alone:
 *
 *  AP-01 - settings/content.ini declares the list, empty by default
 *  AP-02 - admin_preview.tpl of admin4 and of admin reads it once, includes it after the label in both branches (a
 *          field with its own fieldset and a plain one) with the field as $attribute and the node as $node, and
 *          undefines it
 *  AP-03 - the two admin designs keep the same default preview, so the hook works in both
 *
 * Run: php vendor/bin/phpunit tests/tests/design/AdminPreviewAttributeTemplatesTest.php
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * @package tests
 */

require_once __DIR__ . '/AdminFiles.php';

class AdminPreviewAttributeTemplatesTest extends PHPUnit\Framework\TestCase
{
    private static function read( $path )
    {
        return AdminFiles::read( dirname( __DIR__, 3 ) . '/' . $path );
    }

    public function testTheListIsDeclaredEmpty()
    {
        $ini = self::read( 'settings/content.ini' );
        $this->assertMatchesRegularExpression( '/^\[AdminPreviewSettings\]$(?:\n(?!\[).*)*\n^AttributeTemplates\[\]$/m', $ini );
        $this->assertDoesNotMatchRegularExpression( '/^AttributeTemplates\[\]=/m', $ini, 'no template by default' );
    }

    public static function designs()
    {
        return array( 'admin4' => array( 'admin4' ), 'admin' => array( 'admin' ) );
    }

    /**
     * @dataProvider designs
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'designs' )]
    public function testThePreviewIncludesTheListAfterEachLabel( $design )
    {
        $tpl = self::read( 'design/' . $design . '/templates/node/view/admin_preview.tpl' );
        $this->assertSame( 1, substr_count( $tpl, "ezini( 'AdminPreviewSettings', 'AttributeTemplates', 'content.ini' )" ), 'the list is read once' );
        $this->assertStringContainsString( "ezini_hasvariable( 'AdminPreviewSettings', 'AttributeTemplates', 'content.ini' )", $tpl, 'a settings tree without it' );
        $include = '{foreach $exp_preview_templates as $exp_preview_template}{include uri=concat( \'design:\', $exp_preview_template ) attribute=$Attributes.item node=$node}{/foreach}';
        $this->assertSame( 2, substr_count( $tpl, $include ), 'one include per branch' );
        $this->assertMatchesRegularExpression( '#</legend>\n\s*' . preg_quote( $include, '#' ) . '#', $tpl, 'after the legend' );
        $this->assertMatchesRegularExpression( '#:</label>\n\s*' . preg_quote( $include, '#' ) . '#', $tpl, 'after the label' );
        $this->assertStringContainsString( '{undef $exp_preview_templates}', $tpl );
    }

    public function testBothAdminDesignsShareTheDefaultPreview()
    {
        $this->assertSame(
            self::read( 'design/admin4/templates/node/view/admin_preview.tpl' ),
            self::read( 'design/admin/templates/node/view/admin_preview.tpl' ),
            'design/admin and design/admin4 ship the same node/view/admin_preview.tpl'
        );
    }
}
