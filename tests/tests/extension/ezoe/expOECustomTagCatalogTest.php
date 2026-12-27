<?php
/**
 * The editors' custom tag catalog (expCustomTagEditorCatalog, expCustomTagServerFunctions, the shared catalog script
 * and the engine plugins of TinyMCE 3 and TinyMCE 8). No database.
 *
 *  CC-01 - a library tag comes with its translated label, description, family, nesting, aliases and typed attributes; select
 *          options carry translated labels (AttributeOptionLabel[] or the readable value); help is translated
 *  CC-02 - a tag that is not a library tag keeps the ezoe_attributes.ini types (int => number, checkbox => boolean,
 *          select with its selection, link => url); sub and sup are never offered; hidden tags are marked
 *  CC-03 - the stored XML of a preview is built with DOM: hostile values stay values, undeclared attributes are left
 *          out, an inline tag holds text, a block tag a paragraph, Contains=none nothing
 *  CC-04 - validation: required fields, and the library's typed validation (a javascript: address is refused)
 *  CC-05 - the scripts are valid JavaScript (node --check, skipped without node), and the catalog script never writes
 *          HTML from names or values (no innerHTML, outerHTML, insertAdjacentHTML, document.write)
 *  CC-06 - the TinyMCE 8 plugin escapes the tag name in the markup it inserts; the TinyMCE 3 plugin escapes too
 *  CC-07 - ezjscore registers expcustomtag; every server function checks the user first
 *  CC-08 - the catalog style sheet uses the admin4 tokens and system colors only (no hard-coded colors)
 *  CC-09 - both edit templates pass the catalog settings and the field (data-exp-customtag-field)
 *  CC-10 - a field of a library tag has the name the tag gives it, not the editor's general word for "title"
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezoe/expOECustomTagCatalogTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expOECustomTagCatalogTest extends PHPUnit\Framework\TestCase
{
    const CATALOG_JS = 'extension/ezoe/design/standard/javascript/customtags/exp-customtag-catalog.js';
    const TINYMCE3_JS = 'extension/ezoe/design/standard/javascript/plugins/exp_customtag_catalog/editor_plugin.js';
    const TINYMCE8_JS = 'extension/ezoe/design/standard/javascript/tinymce8_ez/plugins/ezcustomtag/plugin.js';
    const CATALOG_CSS = 'extension/ezoe/design/standard/stylesheets/customtags/exp-customtag-catalog.css';

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
    }

    private static function blocks()
    {
        return array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'box', 'factbox', 'sub' ), 'IsInline' => array() ),
            'box' => array(
                'Label' => 'Box',
                'Description' => 'A box.',
                'Family' => 'layout',
                'Since' => '6.0.15',
                'Icon' => 'square',
                'Aliases' => array( 'Kiste' ),
                'AttributeAliases' => array( 'Name' => 'title' ),
                'Contains' => 'block',
                'AllowedChildren' => array( 'factbox' ),
                'CustomAttributes' => array( 'title', 'variant', 'link', 'target' ),
                'AttributeType' => array( 'title' => 'text', 'variant' => 'select', 'link' => 'url', 'target' => 'node' ),
                'AttributeRequired' => array( 'title' => 'true' ),
                'AttributeMax' => array( 'title' => '20' ),
                'AttributeOptions' => array( 'variant' => 'info;left_side' ),
                'AttributeLabel' => array( 'title' => 'Title' ),
                'AttributeOptionLabel' => array( 'variant/info' => 'Information' ),
            ),
            'factbox' => array( 'CustomAttributes' => array( 'title' ) ),
        );
    }

    private static function legacy()
    {
        $attribute = function ( $id, $name, $type, array $extra = array() ) {
            return $extra + array( 'id' => $id, 'name' => $name, 'title' => '', 'type' => $type, 'default' => '', 'required' => false,
                                   'allowEmpty' => false, 'disabled' => false, 'selection' => (object)array(), 'minimum' => null,
                                   'maximum' => null, 'rows' => 0 );
        };
        return array(
            array( 'name' => 'box', 'title' => 'box', 'inline' => false, 'icon' => '', 'hidden' => false, 'preview' => '',
                   'attributes' => array( $attribute( 'title', 'Title', 'text' ), $attribute( 'variant', 'Variant', 'select' ),
                                          $attribute( 'link', 'Link', 'link' ), $attribute( 'target', 'Target', 'int' ) ) ),
            array( 'name' => 'factbox', 'title' => 'Fact box', 'inline' => false, 'icon' => '', 'hidden' => true, 'preview' => '/x.png',
                   'attributes' => array( $attribute( 'title', 'Title', 'text' ), $attribute( 'size', 'Size', 'int', array( 'minimum' => '1' ) ),
                                          $attribute( 'open', 'Open', 'checkbox' ),
                                          $attribute( 'kind', 'Kind', 'select', array( 'selection' => (object)array( '-0-' => 'None', 'a' => 'A' ) ) ) ) ),
            array( 'name' => 'sub', 'title' => 'sub', 'inline' => true, 'icon' => '', 'hidden' => false, 'preview' => '', 'attributes' => array() ),
        );
    }

    private static function catalog()
    {
        $extra = function ( $tag, $key ) {
            if ( $tag === 'box' && $key === 'AttributeHelp' )
                return array( 'title' => 'Shown above the box.' );
            return array();
        };
        return expCustomTagEditorCatalog::fromDefinitions( self::legacy(), expCustomTagRegistry::fromBlocks( self::blocks() ), $extra,
            function ( $text ) { return '[' . $text . ']'; } );
    }

    private static function byName( array $list, $key = 'name' )
    {
        $result = array();
        foreach ( $list as $item )
            $result[$item[$key]] = $item;
        return $result;
    }

    /** CC-01 */
    public function testLibraryTag()
    {
        $catalog = self::catalog();
        $tags = self::byName( $catalog['tags'] );
        $box = $tags['box'];
        $this->assertTrue( $box['library'] );
        $this->assertSame( '[Box]', $box['label'] );
        $this->assertSame( '[A box.]', $box['description'] );
        $this->assertSame( 'layout', $box['family'] );
        $this->assertSame( 'square', $box['icon'] );
        $this->assertSame( 'block', $box['contains'] );
        $this->assertSame( array( 'factbox' ), $box['allowed_children'] );
        $attributes = self::byName( $box['attributes'] );
        $this->assertSame( 'text', $attributes['title']['type'] );
        $this->assertTrue( $attributes['title']['required'] );
        $this->assertEquals( 20, $attributes['title']['max'] );
        $this->assertSame( '[Title]', $attributes['title']['label'] );
        $this->assertSame( '[Shown above the box.]', $attributes['title']['help'] );
        $this->assertSame( array( array( 'value' => 'info', 'label' => '[Information]' ), array( 'value' => 'left_side', 'label' => '[Left side]' ) ),
                           $attributes['variant']['options'] );
        $this->assertSame( 'url', $attributes['link']['type'] );
        $this->assertSame( 'node', $attributes['target']['type'] );
        $this->assertContains( array( 'id' => 'layout', 'label' => '[Layout]' ), $catalog['families'] );
        $this->assertEquals( (object)array( 'Kiste' => 'box' ), $catalog['aliases'] );
        $this->assertEquals( (object)array( 'Name' => 'title' ), $box['attribute_aliases'] );
    }

    /** CC-10 */
    public function testAFieldOfALibraryTagHasItsOwnName()
    {
        expCustomTagTranslations::$locale = 'ger-DE';
        expCustomTagTranslations::reset();
        try
        {
            $names = array();
            foreach ( eZOEXMLInput::getCustomTagDefinitions() as $definition )
            {
                foreach ( $definition['attributes'] as $attribute )
                    $names[$definition['name'] . '/' . $attribute['id']] = $attribute['name'];
            }
        }
        finally
        {
            expCustomTagTranslations::$locale = null;
            expCustomTagTranslations::reset();
        }
        $this->assertSame( 'Volle Form', $names['abbreviation/title'] );
        $this->assertSame( 'Überschrift', $names['callout/title'] );
    }

    /** CC-02 */
    public function testLegacyTagAndNativeTags()
    {
        $tags = self::byName( self::catalog()['tags'] );
        $this->assertArrayNotHasKey( 'sub', $tags );
        $factbox = $tags['factbox'];
        $this->assertFalse( $factbox['library'] );
        $this->assertTrue( $factbox['hidden'] );
        $this->assertSame( 'Fact box', $factbox['label'] );
        $this->assertSame( '/x.png', $factbox['example'] );
        $attributes = self::byName( $factbox['attributes'] );
        $this->assertSame( 'number', $attributes['size']['type'] );
        $this->assertSame( '1', $attributes['size']['min'] );
        $this->assertSame( 'boolean', $attributes['open']['type'] );
        $this->assertSame( array( array( 'value' => '', 'label' => 'None' ), array( 'value' => 'a', 'label' => 'A' ) ), $attributes['kind']['options'] );
    }

    /** CC-03 */
    public function testStoredXml()
    {
        $tags = self::byName( self::catalog()['tags'] );
        $hostile = '"><script>alert(1)</script>&';
        $xml = expCustomTagEditorCatalog::storedXml( $tags['box'], array( 'title' => $hostile, 'evil' => 'x', 'variant' => '' ), "</custom><b>\x01" );
        $doc = new DOMDocument();
        $this->assertTrue( $doc->loadXML( $xml ) );
        $custom = $doc->getElementsByTagName( 'custom' )->item( 0 );
        $this->assertSame( 'box', $custom->getAttribute( 'name' ) );
        $this->assertSame( $hostile, $custom->getAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'title' ) );
        $this->assertFalse( $custom->hasAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'evil' ) );
        $this->assertFalse( $custom->hasAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'variant' ) );
        $this->assertSame( 'paragraph', $custom->firstChild->nodeName );
        $this->assertSame( '</custom><b>', $custom->textContent );
        $this->assertSame( 0, $doc->getElementsByTagName( 'script' )->length );

        $inline = array( 'name' => 'mark', 'label' => 'Mark', 'inline' => true, 'contains' => 'any', 'attributes' => array() );
        $doc->loadXML( expCustomTagEditorCatalog::storedXml( $inline, array(), '' ) );
        $this->assertSame( 'Mark', $doc->getElementsByTagName( 'custom' )->item( 0 )->textContent );
        $empty = array( 'name' => 'line', 'label' => 'Line', 'inline' => false, 'contains' => 'none', 'attributes' => array() );
        $doc->loadXML( expCustomTagEditorCatalog::storedXml( $empty, array(), 'x' ) );
        $this->assertFalse( $doc->getElementsByTagName( 'custom' )->item( 0 )->hasChildNodes() );
    }

    /** CC-04 */
    public function testValidation()
    {
        $registry = expCustomTagRegistry::fromBlocks( self::blocks() );
        $tags = self::byName( self::catalog()['tags'] );
        $errors = expCustomTagEditorCatalog::validate( $tags['box'], array( 'link' => 'javascript:alert(1)' ), $registry );
        $this->assertArrayHasKey( 'title', $errors );
        $this->assertArrayHasKey( 'link', $errors );
        $this->assertSame( array(), expCustomTagEditorCatalog::validate( $tags['box'], array( 'title' => 'Fine', 'link' => 'https://example.com/' ), $registry ) );
        $this->assertSame( 'Left side', expCustomTagEditorCatalog::humanize( 'left_side' ) );
        $this->assertNull( expCustomTagEditorCatalog::validClassAttribute( '../x' ) );
        $this->assertSame( 'article/body', expCustomTagEditorCatalog::validClassAttribute( 'article/body' ) );
    }

    /** CC-05 */
    public function testScripts()
    {
        $source = file_get_contents( self::CATALOG_JS );
        $this->assertDoesNotMatchRegularExpression( '/\.(innerHTML|outerHTML)\b|insertAdjacentHTML|document\.write/', $source );
        $this->assertStringContainsString( "sandbox: ''", $source, 'the preview frame runs no script' );
        $this->assertStringNotContainsString( 'jQuery', $source );
        $node = trim( (string)shell_exec( 'command -v node 2>/dev/null' ) );
        if ( $node === '' )
            $this->markTestSkipped( 'node is not installed' );
        foreach ( array( self::CATALOG_JS, self::TINYMCE3_JS, self::TINYMCE8_JS ) as $file )
        {
            exec( escapeshellarg( $node ) . ' --check ' . escapeshellarg( $file ) . ' 2>&1', $output, $status );
            $this->assertSame( 0, $status, $file . ': ' . implode( "\n", $output ) );
        }
    }

    /** CC-06 */
    public function testPluginsEscape()
    {
        $tinymce8 = file_get_contents( self::TINYMCE8_JS );
        $this->assertStringContainsString( "class=\"ezoeItemCustomTag ' + escapeHtml( definition.name )", $tinymce8 );
        $this->assertDoesNotMatchRegularExpression( "/class=\"ezoeItemCustomTag ' \\+ definition\\.name/", $tinymce8 );
        $this->assertStringContainsString( 'ExpCustomTagCatalog.create', $tinymce8 );
        $tinymce3 = file_get_contents( self::TINYMCE3_JS );
        $this->assertDoesNotMatchRegularExpression( "/ezoeItemCustomTag ' \\+ tag\\.name/", $tinymce3 );
        $this->assertStringContainsString( "addCommand( 'mceCustom'", $tinymce3 );
    }

    /** CC-07 */
    public function testServerFunctions()
    {
        $ini = file_get_contents( 'extension/ezoe/settings/ezjscore.ini.append.php' );
        $this->assertStringContainsString( "FunctionList[]=expcustomtag", $ini );
        $this->assertMatchesRegularExpression( '/\[ezjscServer_expcustomtag\]\s*\nClass=expCustomTagServerFunctions/', $ini );
        $reflection = new ReflectionClass( 'expCustomTagServerFunctions' );
        foreach ( array( 'catalog', 'preview', 'node', 'nodes' ) as $function )
        {
            $method = $reflection->getMethod( $function );
            $lines = array_slice( file( $reflection->getFileName() ), $method->getStartLine(), $method->getEndLine() - $method->getStartLine() );
            $this->assertStringContainsString( 'self::requireEditor();', implode( '', array_slice( $lines, 0, 3 ) ), $function );
        }
    }

    /** CC-08 */
    public function testStyleSheet()
    {
        $css = file_get_contents( self::CATALOG_CSS );
        $this->assertDoesNotMatchRegularExpression( '/#[0-9a-f]{3,8}\b/i', $css );
        $this->assertStringContainsString( 'var( --a4-surface', $css );
        $this->assertStringContainsString( 'prefers-reduced-motion', $css );
        $this->assertSame( substr_count( $css, '{' ), substr_count( $css, '}' ) );
    }

    /** CC-09 */
    public function testTemplates()
    {
        foreach ( array( 'ezxmltext_ezoe.tpl', 'ezxmltext_ezoe_tinymce8.tpl' ) as $file )
        {
            $template = file_get_contents( 'extension/ezoe/design/standard/templates/content/datatype/edit/' . $file );
            $this->assertStringContainsString( 'javascript/customtags/exp-customtag-catalog.js', $template, $file );
            $this->assertStringContainsString( 'data-exp-customtag-field=', $template, $file );
            $this->assertStringContainsString( "'CustomTagSlashInsert'", $template, $file );
        }
        $ini = file_get_contents( 'extension/ezoe/settings/ezoe.ini' );
        $this->assertStringContainsString( "CustomTagCatalog=enabled", $ini );
        $this->assertStringContainsString( "CustomTagSlashInsert=enabled", $ini );
    }
}
