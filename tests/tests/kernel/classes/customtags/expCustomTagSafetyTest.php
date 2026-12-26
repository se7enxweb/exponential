<?php
/**
 * Safety and compatibility rules of library custom tags. No database.
 *
 *  CS-S01  an occurrence the stored text holds is kept as it is when the text is saved again: a trusted tag by an
 *          editor without customtag/trusted, a tag no longer offered, an attribute the definition no longer lists;
 *          a new or changed trusted occurrence is refused
 *  CS-S02  new values are stored in their canonical form (true/false, plain numbers, YYYY-MM-DD); older forms
 *          (yes, on, 1) are read as before and never rewritten on reading
 *  CS-S03  node and image attributes relate their objects to the content, as embeds do
 *  CS-S04  aliases resolve exactly (case-sensitive)
 *  CS-S05  url attributes: schemes are compared without case, javascript: in any spelling is refused, a relative
 *          address is allowed
 *  CS-S06  the online editor's plugin escapes tag names and keeps values out of styles
 *  CS-S07  no DTD, entity or network access when stored or typed rich text is read
 *  CS-S08  attribute types an extension registers (AttributeTypeHandlers[]), option labels, reserved names
 *  CS-S09  DataProvider= gives $customtag.data
 *  CS-S10  edge cases: a tag in itself, in a table cell, inline inside a link, with no content
 *  CS-S11  the Tag, Section and Subtree limitations of customtag/use and customtag/trusted
 *  CS-S12  the usage scan (exp:customtag:scan): counts, objects, attributes, unknown tags and aliases
 *  CS-S13  case changes touch ASCII letters only, whatever LC_CTYPE says
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagTestHexColorType implements expCustomTagAttributeType
{
    public static function validate( expCustomTagAttribute $attribute, $value )
    {
        return preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? null : "The attribute '" . $attribute->name . "' must be a hex color.";
    }
    public static function normalize( expCustomTagAttribute $attribute, $value ) { return strtolower( $value ); }
    public static function canonical( expCustomTagAttribute $attribute, $value ) { return strtolower( $value ); }
    public static function printable( expCustomTagAttribute $attribute, $typed ) { return expCustomTagEscaper::html( $typed ); }
    public static function editorType() { return 'text'; }
}

class expCustomTagTestProvider implements expCustomTagDataProvider
{
    public static function provide( expCustomTagDefinition $definition, array $values, $context )
    {
        return array( 'tag' => $definition->name(), 'context' => $context, 'title' => $values['title'] );
    }
}

class expCustomTagTestRelationParser extends eZXMLTextTestInputParser
{
    function customTagNodeObjectID( $nodeID ) { return $nodeID + 1000; }
}

class expCustomTagTestNoTrustRegistry extends expCustomTagRegistry
{
    public function userMay( $function, $name, $user = null, $context = null ) { return false; }
}

class expCustomTagSafetyTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    protected function setUp(): void
    {
        parent::setUp();
        $this->listTags( array( 'collapsible_section' => array( 'title', 'open' ), 'callout' => array( 'variant', 'title' ),
                                'video_player' => array( 'url', 'title', 'start' ) ) );
        expCustomTagRegistry::resetInstances();
    }

    protected function tearDown(): void
    {
        expCustomTagRegistry::replaceInstance( null );
        parent::tearDown();
    }

    private function listTags( array $tags )
    {
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        $schema->Schema['custom']['tagList'] = array_values( array_unique( array_merge( $schema->Schema['custom']['tagList'], array_keys( $tags ) ) ) );
        foreach ( $tags as $tag => $attributes )
            $schema->Schema['custom']['customAttributes'][$tag] = $attributes;
        $schema->CustomTagRegistry = false;
    }

    private function useBlocks( array $blocks )
    {
        $blocks['CustomTagSettings'] = ( $blocks['CustomTagSettings'] ?? array() ) + array( 'LibraryTagSet' => 'all' );
        // a user without customtag/trusted
        expCustomTagRegistry::replaceInstance( expCustomTagTestNoTrustRegistry::fromBlocks( $blocks ) );
        $GLOBALS['eZXMLSchemaGlobalInstance']->CustomTagRegistry = false;
    }

    private function html( $stored )
    {
        $handler = new eZXHTMLXMLOutput( self::ROOT . $stored . '</section>', false );
        return (string)$handler->outputText();
    }

    /** CS-S01 */
    public function testStoredOccurrencesAreKept()
    {
        $this->listTags( array( 'raw_box' => array( 'markup' ) ) );
        $this->useBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'raw_box', 'callout' ) ),
            'raw_box' => array( 'Label' => 'Raw', 'Trusted' => 'true', 'CustomAttributes' => array( 'markup' ), 'AttributeType' => array( 'markup' => 'html' ) ),
            'callout' => array( 'Label' => 'Callout', 'CustomAttributes' => array( 'variant' ), 'AttributeType' => array( 'variant' => 'select' ),
                                'AttributeOptions' => array( 'variant' => 'info;tip' ) ),
        ) );
        $stored = self::ROOT . '<paragraph><custom name="raw_box" custom:markup="&lt;b&gt;x&lt;/b&gt;">a</custom></paragraph></section>';
        $this->assertFalse( expCustomTagRegistry::instance()->mayStore( 'raw_box' ), 'the test user has no customtag/trusted' );

        $parser = $this->parser();
        $parser->setStoredCustomTagText( $stored );
        list( $xml ) = $this->parse( '<custom name="raw_box" markup="&lt;b&gt;x&lt;/b&gt;">a</custom>', $parser );
        $this->assertStringContainsString( '<custom name="raw_box"', $xml, 'an unchanged trusted tag stays' );

        $parser = $this->parser();
        $parser->setStoredCustomTagText( $stored );
        list( $xml, $messages ) = $this->parse( '<custom name="raw_box" markup="&lt;script&gt;">a</custom>', $parser );
        $this->assertStringNotContainsString( 'raw_box', (string)$xml, 'a changed trusted tag needs the permission' );
        $this->assertStringContainsString( 'may only be used with the permission for trusted custom tags', implode( ' ', $messages ) );

        list( $xml ) = $this->parse( '<custom name="raw_box" markup="x">a</custom>' );
        $this->assertStringNotContainsString( 'raw_box', (string)$xml, 'a new trusted tag needs the permission' );

        // an attribute the definition no longer lists stays on a stored occurrence, and only there
        $parser = $this->parser();
        $parser->setStoredCustomTagText( self::ROOT . '<paragraph><custom name="callout" custom:variant="tip" custom:colour="red">x</custom></paragraph></section>' );
        list( $xml ) = $this->parse( '<custom name="callout" custom:variant="tip" custom:colour="red">x</custom>', $parser );
        $this->assertStringContainsString( 'custom:colour="red"', $xml );
        list( $xml, $messages ) = $this->parse( '<custom name="callout" custom:variant="tip" custom:colour="red">x</custom>' );
        $this->assertStringNotContainsString( 'colour', (string)$xml );
        $this->assertContains( "Attribute 'custom:colour' is not allowed in <custom> element.", $messages );

        // a tag no longer offered stays where it is, and is refused as a new occurrence
        $this->useBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'callout' ), 'LibraryTagSet' => 'none' ),
            'callout' => array( 'Label' => 'Callout', 'CustomAttributes' => array( 'variant' ) ),
        ) );
        $parser = $this->parser();
        $parser->setStoredCustomTagText( self::ROOT . '<paragraph><custom name="callout" custom:variant="a">x</custom></paragraph></section>' );
        list( $xml ) = $this->parse( '<custom name="callout" variant="b">x</custom>', $parser );
        $this->assertStringContainsString( 'custom:variant="b"', $xml, 'an edited occurrence of a stored tag stays editable' );
        list( $xml, $messages ) = $this->parse( '<custom name="callout" variant="b">x</custom>' );
        $this->assertStringNotContainsString( 'callout', (string)$xml );
        $this->assertStringContainsString( "Custom tag 'callout' at /section/paragraph[1]/custom[1] is not offered here.", implode( ' ', $messages ) );
    }

    /** CS-S02 */
    public function testCanonicalValuesOnSaveOldFormsOnRead()
    {
        list( $xml ) = $this->parse( '<custom name="collapsible_section" title="T" open="Yes">x</custom>' );
        $this->assertStringContainsString( 'custom:open="true"', $xml );
        list( $xml ) = $this->parse( '<custom name="video_player" url="https://youtu.be/dQw4w9WgXcQ" title="T" start="030">x</custom>' );
        $this->assertStringContainsString( 'custom:start="30"', $xml );
        $date = new expCustomTagAttribute( 'd', array( 'type' => 'date' ) );
        $this->assertSame( '2026-01-31', $date->canonical( '2026-01-31' ) );
        $this->assertSame( 'not a date', $date->canonical( 'not a date' ), 'an invalid value is kept for the message' );
        $boolean = new expCustomTagAttribute( 'b', array( 'type' => 'boolean' ) );
        foreach ( array( 'on', '1', 'yes', 'TRUE' ) as $old )
            $this->assertTrue( $boolean->normalize( $old ), $old );
        $stored = '<paragraph><custom name="collapsible_section" custom:title="T" custom:open="on"><paragraph>x</paragraph></custom></paragraph>';
        $this->assertStringContainsString( ' open>', $this->html( $stored ), 'an old form is read' );
    }

    /** CS-S03 */
    public function testNodeAttributesRelateTheirObjects()
    {
        $this->listTags( array( 'teaser' => array( 'node', 'image' ) ) );
        $this->useBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'teaser' ) ),
            'teaser' => array( 'Label' => 'Teaser', 'CustomAttributes' => array( 'node', 'image' ), 'AttributeType' => array( 'node' => 'node', 'image' => 'image' ) ),
        ) );
        $parser = new expCustomTagTestRelationParser( 5, eZXMLInputParser::ERROR_NONE, eZXMLInputParser::ERROR_ALL );
        $this->parse( '<custom name="teaser" node="42" image="7">x</custom><custom name="teaser" node="42" image="bad">y</custom>', $parser );
        $this->assertSame( array( 1042, 1007 ), $parser->getCustomTagRelatedObjectIDArray() );
    }

    /** CS-S04 */
    public function testAliasesAreExact()
    {
        $registry = expCustomTagRegistry::instance();
        $this->assertSame( 'collapsible_section', $registry->aliasTarget( 'Ausklappbarer_Textabschnitt' ) );
        $this->assertNull( $registry->aliasTarget( 'ausklappbarer_textabschnitt' ) );
        $this->assertNull( $registry->aliasTarget( 'Ausklappbarer_Textabschnitt ' ) );
    }

    /** CS-S05 */
    public function testUrlSchemes()
    {
        foreach ( array( 'javascript:alert(1)', 'JavaScript:alert(1)', " java\tscript:x", 'vbscript:x', 'data:text/html,x', '//evil.example/x', '/\\evil' ) as $bad )
            $this->assertSame( '', expCustomTagEscaper::safeUrl( $bad, array( 'https', 'http' ) ), $bad );
        $this->assertSame( 'HTTPS://example.org/', expCustomTagEscaper::safeUrl( 'HTTPS://example.org/', array( 'https' ) ) );
        $this->assertSame( '/about/team', expCustomTagEscaper::safeUrl( '/about/team', array( 'https' ) ) );
        $this->assertSame( '', expCustomTagEscaper::safeUrl( 'http://example.org/', array( 'https' ) ) );
    }

    /** CS-S06 */
    public function testEditorPluginEscapes()
    {
        $js = (string)file_get_contents( dirname( __DIR__, 5 ) . '/extension/ezoe/design/standard/javascript/tinymce8_ez/plugins/ezcustomtag/plugin.js' );
        $this->assertDoesNotMatchRegularExpression( "/ezoeItemCustomTag ' \\+ definition\\.name/", $js );
        $this->assertDoesNotMatchRegularExpression( '/\|\| definition\.name \)/', $js );
        $this->assertStringContainsString( '/^[0-9A-Za-z.%# -]{1,40}$/.test( String( values[key] ) )', $js );
    }

    /** CS-S07 */
    public function testNoEntitiesOrDtd()
    {
        $secret = tempnam( sys_get_temp_dir(), 'k1x' );
        file_put_contents( $secret, 'SECRET-K1' );
        $doctype = '<?xml version="1.0" encoding="utf-8"?><!DOCTYPE section [<!ENTITY x SYSTEM "file://' . $secret . '">]>';
        $stored = $doctype . '<section xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/"><paragraph><custom name="callout" custom:title="&x;" custom:variant="tip"><paragraph>&x;</paragraph></custom></paragraph></section>';
        try
        {
            $handler = new eZXHTMLXMLOutput( $stored, false );
            $this->assertStringNotContainsString( 'SECRET-K1', (string)$handler->outputText() );
            $parser = $this->parser();
            $parser->setStoredCustomTagText( $stored );
            $this->assertSame( array(), $parser->StoredCustomTagSignatures, 'a stored text with a DTD is not read' );
            list( $xml ) = $this->parse( '<!DOCTYPE p [<!ENTITY x SYSTEM "file://' . $secret . '">]><custom name="callout" variant="tip" title="&x;">&x;</custom>' );
            $this->assertStringNotContainsString( 'SECRET-K1', (string)$xml );
            $this->assertStringNotContainsString( 'SECRET-K1', json_encode( expCustomTagRegistry::instance()->structure( $stored ) ) );
        }
        finally
        {
            unlink( $secret );
        }
    }

    /** CS-S08 */
    public function testOpenTypesOptionLabelsReservedNames()
    {
        $ini = eZINI::instance( 'content.ini' );
        $saved = $ini->hasVariable( 'CustomTagSettings', 'AttributeTypeHandlers' ) ? $ini->variable( 'CustomTagSettings', 'AttributeTypeHandlers' ) : array();
        $ini->setVariable( 'CustomTagSettings', 'AttributeTypeHandlers', array( 'hexcolor' => 'expCustomTagTestHexColorType', 'text' => 'expCustomTagTestHexColorType' ) );
        $reset = new ReflectionProperty( 'expCustomTagAttribute', 'handlers' );
        $reset->setValue( null, array() );
        try
        {
            $color = new expCustomTagAttribute( 'c', array( 'type' => 'hexcolor' ) );
            $this->assertSame( 'hexcolor', $color->type );
            $this->assertSame( "The attribute 'c' must be a hex color.", $color->validate( 'red' ) );
            $this->assertSame( '#a0b0c0', $color->normalize( '#A0B0C0' ) );
            $this->assertSame( '#a0b0c0', $color->canonical( '#A0B0C0' ) );
            $this->assertSame( 'text', $color->editorType() );
            $text = new expCustomTagAttribute( 't', array( 'type' => 'text' ) );
            $this->assertNull( $text->validate( 'red' ), 'a built-in type cannot be replaced' );
            $unknown = new expCustomTagAttribute( 'u', array( 'type' => 'nosuchtype' ) );
            $this->assertSame( 'text', $unknown->type );
        }
        finally
        {
            $ini->setVariable( 'CustomTagSettings', 'AttributeTypeHandlers', $saved );
            $reset->setValue( null, array() );
        }

        $registry = expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'box' ) ),
            'box' => array( 'Label' => 'Box', 'CustomAttributes' => array( 'variant', 'align', 'class' ), 'AttributeType' => array( 'variant' => 'select', 'align' => 'select' ),
                            'AttributeOptions' => array( 'variant' => 'info;tip' ), 'AttributeOptionLabel' => array( 'variant/tip' => 'A tip' ) ),
        ) );
        $definition = $registry->definition( 'box' );
        $this->assertSame( array( 'variant' ), array_keys( $definition->attributes() ), 'align and class belong to <custom> itself' );
        $this->assertSame( 'A tip', $definition->attribute( 'variant' )->optionLabel( 'tip' ) );
        $this->assertSame( 'info', $definition->attribute( 'variant' )->optionLabel( 'info' ) );
    }

    /** CS-S09 */
    public function testDataProvider()
    {
        $registry = expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'box' ) ),
            'box' => array( 'Label' => 'Box', 'CustomAttributes' => array( 'title' ), 'DataProvider' => 'expCustomTagTestProvider' ),
        ) );
        $dom = new DOMDocument();
        $element = $dom->createElement( 'custom' );
        $state = array();
        $result = expCustomTagRenderer::prepare( 'box', array( 'custom:title' => 'Hi' ), $element, $state, $registry, 'email' );
        $this->assertSame( array( 'tag' => 'box', 'context' => 'email', 'title' => 'Hi' ), $result['tpl_vars']['customtag']['data'] );
        $result = expCustomTagRenderer::prepare( 'callout', array(), $element, $state, null, 'web' );
        $this->assertSame( array(), $result['tpl_vars']['customtag']['data'] );
    }

    /** CS-S10 */
    public function testEdgeCases()
    {
        $cases = array(
            'itself' => '<custom name="collapsible_section" title="A"><custom name="collapsible_section" title="B"><paragraph>x</paragraph></custom></custom>',
            'table cell' => '<table><tr><td><custom name="callout" variant="tip"><paragraph>c</paragraph></custom></td></tr></table>',
            'inline in link' => '<paragraph><link anchor_name="top">a <custom name="strike">b</custom></link></paragraph>',
            'empty' => '<custom name="callout" variant="tip"></custom>',
        );
        foreach ( $cases as $case => $input )
        {
            list( $xml, $messages ) = $this->parse( $input );
            $this->assertIsString( $xml, $case . ': ' . implode( ' ', $messages ) );
            $this->assertNotSame( '', trim( $this->html( $xml ) ), $case );
        }
        $this->assertSame( 2, substr_count( $this->html( $this->parse( $cases['itself'] )[0] ), '<details' ) );
        $this->assertStringContainsString( 'exp-tag-callout', $this->html( $this->parse( $cases['table cell'] )[0] ) );
    }

    /** CS-S11 */
    public function testPolicyLimitations()
    {
        $context = array( 'section' => 3, 'paths' => array( '/1/2/60/61/' ) );
        $this->assertTrue( expCustomTagRegistry::limitationsGrant( array(), 'callout', null ) );
        $this->assertTrue( expCustomTagRegistry::limitationsGrant( array( 'Tag' => array( 'callout' ) ), 'callout', null ) );
        $this->assertFalse( expCustomTagRegistry::limitationsGrant( array( 'Tag' => array( 'callout' ) ), 'video_player', $context ) );
        $this->assertTrue( expCustomTagRegistry::limitationsGrant( array( 'Section' => array( '3' ) ), 'callout', $context ) );
        $this->assertFalse( expCustomTagRegistry::limitationsGrant( array( 'Section' => array( '1' ) ), 'callout', $context ) );
        $this->assertTrue( expCustomTagRegistry::limitationsGrant( array( 'Subtree' => array( '/1/2/60/' ) ), 'callout', $context ) );
        $this->assertFalse( expCustomTagRegistry::limitationsGrant( array( 'Subtree' => array( '/1/2/70/' ) ), 'callout', $context ) );
        $this->assertFalse( expCustomTagRegistry::limitationsGrant( array( 'Subtree' => array( '/1/2/' ) ), 'callout', null ), 'unknown content: no grant' );
        $this->assertTrue( expCustomTagRegistry::limitationsGrant( array( 'Tag' => array( 'callout' ), 'Section' => array( 3 ), 'Subtree' => array( '/1/2/60/' ) ), 'callout', $context ) );
    }

    /** CS-S12 */
    public function testUsageScan()
    {
        $scanner = new expCustomTagScanner();
        $ns = self::ROOT;
        $scanner->add( $ns . '<paragraph><custom name="factbox" custom:title="A"><paragraph>x</paragraph></custom><custom name="Ausklappbarer_Textabschnitt" custom:Name="M">y</custom></paragraph></section>', 10 );
        $scanner->add( $ns . '<paragraph><custom name="factbox" custom:title="B" custom:width="300"><paragraph>x</paragraph></custom><custom name="gone_tag" custom:on="yes">z</custom></paragraph></section>', 11 );
        $scanner->add( '<?xml version="1.0"?><!DOCTYPE section><section><custom name="x"/></section>', 12 );
        $scanner->add( $ns . '<paragraph>no tags</paragraph></section>', 13 );
        $report = $scanner->report( null, array( 'factbox', 'quote', 'collapsible_section' ) );
        $this->assertSame( 4, $report['texts'] );
        $this->assertSame( 1, $report['unreadable'] );
        $byName = array_column( $report['tags'], null, 'name' );
        $this->assertSame( 'factbox', $report['tags'][0]['name'] );
        $this->assertSame( array( 2, 2, 'listed' ), array( $byName['factbox']['occurrences'], $byName['factbox']['objects'], $byName['factbox']['status'] ) );
        $attributes = array_column( $byName['factbox']['attributes'], null, 'name' );
        $this->assertSame( array( 'A', 'B' ), $attributes['title']['samples'] );
        $this->assertTrue( $attributes['title']['declared'] );
        $this->assertSame( 'number', $attributes['width']['type'] );
        $this->assertFalse( $attributes['width']['declared'] );
        $this->assertSame( array( 'alias', 'collapsible_section' ), array( $byName['Ausklappbarer_Textabschnitt']['status'], $byName['Ausklappbarer_Textabschnitt']['canonical'] ) );
        $this->assertSame( 'unknown', $byName['gone_tag']['status'] );
        $this->assertSame( 'boolean', $byName['gone_tag']['attributes'][0]['type'] );
    }

    /** CS-S13 */
    public function testCaseChangesAreLocaleIndependent()
    {
        $previous = setlocale( LC_CTYPE, '0' );
        setlocale( LC_CTYPE, 'de_DE.ISO-8859-1', 'en_US.ISO-8859-1', 'en_US.iso885915', 'en_GB.iso885915', 'C' );
        try
        {
            $this->assertSame( 'über media', expCustomTagEscaper::lower( 'über MEDIA' ) );
            $this->assertSame( "\xC3\x9Cber", expCustomTagEscaper::lower( "\xC3\x9Cber" ), 'UTF-8 bytes are left alone' );
            $this->assertSame( 'Title', expCustomTagEscaper::upperFirst( 'title' ) );
            $this->assertSame( 'über', expCustomTagEscaper::upperFirst( 'über' ) );
            $this->assertSame( 'https', expCustomTagEscaper::lower( 'HTTPS' ) );
        }
        finally
        {
            setlocale( LC_CTYPE, $previous );
        }
    }
}
