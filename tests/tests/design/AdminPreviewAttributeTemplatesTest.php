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
 *  AP-04 - every class preview override (override/templates/admin_preview/*.tpl) includes the list through
 *          parts/admin_preview_marks.tpl after each field it shows, with that field as $attribute and the node as $node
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

    /** @return string[] the class preview overrides of both admin designs */
    private static function overrides()
    {
        $root = dirname( __DIR__, 3 ) . '/';
        $files = array_merge( glob( $root . 'design/admin4/override/templates/admin_preview/*.tpl' ), glob( $root . 'design/admin/override/templates/admin_preview/*.tpl' ) );
        sort( $files );
        return array_map( function ( $f ) use ( $root ) { return substr( $f, strlen( $root ) ); }, $files );
    }

    public function testThePartIncludesTheListForOneField()
    {
        foreach ( array( 'admin4', 'admin' ) as $design )
        {
            $part = self::read( 'design/' . $design . '/templates/parts/admin_preview_marks.tpl' );
            $this->assertStringContainsString( "ezini_hasvariable( 'AdminPreviewSettings', 'AttributeTemplates', 'content.ini' )", $part );
            $this->assertStringContainsString( "{include uri=concat( 'design:', \$exp_mark_template ) attribute=\$attribute node=\$node}", $part );
        }
        $this->assertSame( self::read( 'design/admin4/templates/parts/admin_preview_marks.tpl' ), self::read( 'design/admin/templates/parts/admin_preview_marks.tpl' ) );
    }

    /** A class-specific preview shows the marks of the fields it shows, as the default preview does for every field. */
    public function testEveryClassPreviewMarksTheFieldsItShows()
    {
        $this->assertCount( 44, self::overrides(), 'the 22 class previews of each admin design' );
        foreach ( self::overrides() as $path )
        {
            $tpl = self::read( $path );
            preg_match_all( '/\{attribute_view_gui attribute=(\$node\.data_map\.\$?[a-z_]+)[ }]/', $tpl, $shown );
            preg_match_all( '/\{\$node\.data_map\.([a-z_]+)\.content\|wash/', $tpl, $text );
            $fields = array_merge( $shown[1], array_map( function ( $n ) { return '$node.data_map.' . $n; }, $text[1] ) );
            foreach ( $fields as $field )
                $this->assertStringContainsString( "{include uri='design:parts/admin_preview_marks.tpl' attribute=" . $field . ' node=$node}', $tpl, "$path: $field" );
        }
    }
}
