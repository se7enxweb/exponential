<?php
/**
 * Library custom tags in the XML text output and input (expCustomTagRenderer, eZXHTMLXMLOutput::initHandlerCustom(),
 * eZXMLSchema aliases, eZXMLInputParser::processCustomTagLibraryRules()), with the real templates. No database.
 *
 *  CT-01  the existing tags render byte for byte as before the library (golden output of main, real templates)
 *  CT-02  a tag that is not a library tag gets no $customtag and its own template
 *  CT-03  a library tag: typed values, escaped by default, an invalid value shown as the default, a unique id
 *  CT-04  the template of each output: web, email (Outputs[]), the shared fallback for an interactive tag in email
 *         and print, the PDF fallback
 *  CT-05  scripts and style sheets only on the web, once per text; JSON-LD only on the web, safe inside <script>
 *  CT-06  the consent facade: YouTube and Vimeo addresses, the frame host allowlist, javascript: refused
 *  CT-07  a stored alias renders through its tag with its old attribute names; the schema accepts it on input
 *  CT-08  input: a nesting rule broken is reported; tags that are not library tags pass unchanged
 *  CT-09  the output context: siteaccess setting, push/pop, run()
 *  CT-11  the values input validation sees in every input form (custom:, simplified, the online editor's)
 *  CT-10  45,000 listed tags: Schema['custom']['customAttributes'] is the same full array as before, from the cache
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagRendererTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    /**
     * The output of main (before the library) for the existing tags with the standard templates, sha256 of the HTML.
     * Captured 2026-12-26 from origin/main de82f71f37 with the same fixtures and real templates.
     */
    const GOLDEN = array(
        'factbox' => array( '<paragraph><custom name="factbox" custom:title="Facts &amp; &lt;b&gt;"><paragraph>Inside <strong>bold</strong></paragraph></custom></paragraph>',
                            "\n<div>\n<table bgcolor=\"#eeeeee\">\n<tr>\n    <td>\n    <p>Inside <b>bold</b></p>\n    </td>\n</tr>\n</table>\n</div>" ),
        'factbox_align' => array( '<paragraph><custom name="factbox" align="right"><paragraph>R</paragraph></custom></paragraph>',
                                  "\n<div class=\"object-right\">\n<table bgcolor=\"#eeeeee\">\n<tr>\n    <td>\n    <p>R</p>\n    </td>\n</tr>\n</table>\n</div>" ),
        'quote' => array( '<paragraph><custom name="quote" custom:author="Ada"><paragraph>Q &quot;x&quot;</paragraph></custom></paragraph>',
                          "<blockquote><span class=\"hide\">\"</span><p>Q &quot;x&quot;</p><span class=\"hide\">\"</span></blockquote>\n" ),
        'strike' => array( '<paragraph>a <custom name="strike">gone</custom> b</paragraph>', '<p>a <strike>gone</strike> b</p>' ),
        'sup' => array( '<paragraph>x<custom name="sup">2</custom></paragraph>', '<p>x<sup>2</sup></p>' ),
    );

    private static $savedContext;

    protected function setUp(): void
    {
        parent::setUp();
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        $schema->Schema['custom']['tagList'] = array_merge( $schema->Schema['custom']['tagList'], array( 'collapsible_section', 'callout', 'video_player' ) );
        $schema->Schema['custom']['customAttributes'] += array( 'collapsible_section' => array( 'title', 'open' ), 'callout' => array( 'variant', 'title' ),
                                                               'video_player' => array( 'url', 'title', 'start' ) );
        expCustomTagRegistry::resetInstances();
    }

    private function html( $body, $handlerClass = 'eZXHTMLXMLOutput' )
    {
        $handler = new $handlerClass( self::ROOT . $body . '</section>', false );
        return (string)$handler->outputText();
    }

    private static function prepare( $body, $context = 'web', array &$state = array() )
    {
        $dom = new DOMDocument();
        $dom->loadXML( self::ROOT . $body . '</section>' );
        $element = $dom->getElementsByTagName( 'custom' )->item( 0 );
        $attributes = array();
        foreach ( $element->attributes as $attribute )
            $attributes[$attribute->prefix === 'custom' ? 'custom:' . $attribute->localName : $attribute->nodeName] = $attribute->value;
        return expCustomTagRenderer::prepare( $element->getAttribute( 'name' ), $attributes, $element, $state, null, $context );
    }

    /** CT-01 */
    public function testExistingTagsRenderAsBefore()
    {
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        $schema->Schema['custom']['customAttributes'] += array( 'quote' => array( 'author' ) );
        foreach ( self::GOLDEN as $name => $case )
            $this->assertSame( $case[1], $this->html( $case[0] ), $name );
    }

    /** CT-02 */
    public function testOtherTagsAreLeftAlone()
    {
        $state = array();
        foreach ( array( 'factbox', 'quote', 'strike', 'sub', 'sup', 'underline', 'pagebreak', 'no_such_tag' ) as $name )
            $this->assertNull( self::prepare( '<paragraph><custom name="' . $name . '">x</custom></paragraph>', 'web', $state ), $name );
        $this->assertSame( array(), $state );
    }

    /** CT-03 */
    public function testTypedAndEscaped()
    {
        $state = array();
        $result = self::prepare( '<paragraph><custom name="callout" custom:variant="&quot;&gt;x" custom:title="&lt;i&gt;Hi&lt;/i&gt;"><paragraph>c</paragraph></custom></paragraph>', 'web', $state );
        $tag = $result['tpl_vars']['customtag'];
        $this->assertSame( 'callout', $result['template_name'] );
        $this->assertSame( 'info', $tag['attr']['variant'], 'an invalid select value shows as the default' );
        $this->assertSame( '&lt;i&gt;Hi&lt;/i&gt;', $tag['attr']['title'] );
        $this->assertSame( '<i>Hi</i>', $tag['value']['title'] );
        $this->assertNotEmpty( $tag['errors'] );
        $this->assertSame( 'exp-tag-callout-1', $tag['id'] );
        $second = self::prepare( '<paragraph><custom name="callout"><paragraph>c</paragraph></custom></paragraph>', 'web', $state );
        $this->assertSame( 'exp-tag-callout-2', $second['tpl_vars']['customtag']['id'] );
        $html = $this->html( '<paragraph><custom name="callout" custom:variant="warning" custom:title="&lt;script&gt;"><paragraph>c</paragraph></custom></paragraph>' );
        $this->assertStringContainsString( 'exp-tag-callout--warning', $html );
        $this->assertStringContainsString( '&lt;script&gt;', $html );
        $this->assertStringNotContainsString( '<script>', $html );
    }

    /** CT-04 */
    public function testTemplatePerOutput()
    {
        $collapsible = '<paragraph><custom name="collapsible_section" custom:title="T"><paragraph>c</paragraph></custom></paragraph>';
        $video = '<paragraph><custom name="video_player" custom:url="https://youtu.be/dQw4w9WgXcQ" custom:title="V"><paragraph>c</paragraph></custom></paragraph>';
        $this->assertSame( 'collapsible_section', self::prepare( $collapsible, 'web' )['template_name'] );
        $this->assertSame( 'email/collapsible_section', self::prepare( $collapsible, 'email' )['template_name'] );
        $this->assertSame( 'collapsible_section', self::prepare( $collapsible, 'print' )['template_name'], 'not interactive: its web template, static' );
        $this->assertSame( 'video_player', self::prepare( $video, 'web' )['template_name'] );
        $this->assertSame( 'customtag/fallback', self::prepare( $video, 'email' )['template_name'] );
        $this->assertSame( 'customtag/fallback', self::prepare( $video, 'print' )['template_name'] );
        $this->assertSame( 'video_player', self::prepare( $video, 'feed' )['template_name'] );

        $web = $this->html( $collapsible );
        $this->assertStringContainsString( '<details class="exp-tag exp-tag-collapsible"', $web );
        $email = expCustomTagContext::run( 'email', function () use ( $collapsible ) { return $this->html( $collapsible ); } );
        $this->assertStringNotContainsString( '<details', $email );
        $this->assertStringContainsString( '<strong>T</strong>', $email );
        $videoMail = expCustomTagContext::run( 'email', function () use ( $video ) { return $this->html( $video ); } );
        $this->assertStringContainsString( 'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"', $videoMail );
        $this->assertStringNotContainsString( '<script', $videoMail );
        $this->assertStringNotContainsString( 'iframe', $videoMail );
        $pdfHandler = new eZPDFXMLOutput( self::ROOT . $video . '</section>', false );
        $this->assertSame( 'print', $pdfHandler->customTagContext() );
    }

    /** CT-05 */
    public function testAssetsAndJsonLd()
    {
        $video = '<paragraph><custom name="video_player" custom:url="https://vimeo.com/76979871" custom:title="&lt;/script&gt;V"><paragraph>cap</paragraph></custom></paragraph>';
        $state = array();
        $first = self::prepare( $video, 'web', $state )['tpl_vars']['customtag'];
        // the style sheet by name, or packed by ezjscore into one file below var/cache/public
        $this->assertMatchesRegularExpression( '#<link rel="stylesheet" href="[^"]*(customtags\.css|/stylesheets/[0-9a-f]{32}_all\.css)"#', $first['assets'] );
        $this->assertStringContainsString( '<script type="module"', $first['assets'] );
        $this->assertSame( '', self::prepare( $video, 'web', $state )['tpl_vars']['customtag']['assets'], 'once per text' );
        $this->assertSame( '', self::prepare( $video, 'email' )['tpl_vars']['customtag']['assets'] );
        $this->assertSame( '', self::prepare( $video, 'api' )['tpl_vars']['customtag']['assets'] );
        $this->assertStringStartsWith( '<script type="application/ld+json">', $first['jsonld'] );
        $this->assertSame( 1, substr_count( $first['jsonld'], '</script>' ), 'the title cannot close the element' );
        $data = json_decode( substr( $first['jsonld'], strlen( '<script type="application/ld+json">' ), -strlen( '</script>' ) ), true );
        $this->assertSame( 'VideoObject', $data['@type'] );
        $this->assertSame( 'V', $data['name'], 'plain text: markup in a title is dropped' );
        $this->assertSame( 'cap', $data['description'] );
        $this->assertSame( 'https://player.vimeo.com/video/76979871?autoplay=1&dnt=1', $data['embedUrl'] );
        $this->assertSame( '', self::prepare( $video, 'email' )['tpl_vars']['customtag']['jsonld'] );
    }

    /** CT-06 */
    public function testConsentFacade()
    {
        $this->assertSame( 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&start=90',
                           expCustomTagConsent::video( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&list=x', 90 )['frame'] );
        foreach ( array( 'https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/shorts/dQw4w9WgXcQ', 'https://m.youtube.com/embed/dQw4w9WgXcQ',
                         'https://www.youtube.com/live/dQw4w9WgXcQ' ) as $url )
            $this->assertSame( 'dQw4w9WgXcQ', expCustomTagConsent::video( $url )['id'], $url );
        $this->assertSame( 'vimeo', expCustomTagConsent::video( 'https://player.vimeo.com/video/123' )['provider'] );
        foreach ( array( 'javascript:alert(1)', 'https://evil.invalid/watch?v=dQw4w9WgXcQ', 'https://youtu.be/short', 'ftp://youtu.be/dQw4w9WgXcQ' ) as $url )
            $this->assertNull( expCustomTagConsent::video( $url ), $url );
        $this->assertNull( expCustomTagConsent::facade( 'nothing', array( 'url' => 'https://youtu.be/dQw4w9WgXcQ' ) ) );
        $facade = expCustomTagConsent::facade( 'video', array( 'url' => 'https://youtu.be/dQw4w9WgXcQ' ) );
        $this->assertSame( array( 'kind', 'provider', 'provider_name', 'frame', 'link' ), array_keys( $facade ) );
        $this->assertSame( 'expCustomTagConsentVideo', expCustomTagConsent::handlerClass( 'video' ) );

        $ini = eZINI::instance( 'content.ini' );
        $saved = $ini->variable( 'CustomTagSettings', 'ConsentFrameHosts' );
        $ini->setVariable( 'CustomTagSettings', 'ConsentFrameHosts', array( 'player.vimeo.com' ) );
        try
        {
            $this->assertNull( expCustomTagConsent::facade( 'video', array( 'url' => 'https://youtu.be/dQw4w9WgXcQ' ) ), 'host not allowed' );
            $html = $this->html( '<paragraph><custom name="video_player" custom:url="https://youtu.be/dQw4w9WgXcQ" custom:title="V"><paragraph>c</paragraph></custom></paragraph>' );
            $this->assertStringNotContainsString( 'youtube', $html );
            $this->assertStringContainsString( 'exp-tag-consent__unavailable', $html );
        }
        finally
        {
            $ini->setVariable( 'CustomTagSettings', 'ConsentFrameHosts', $saved );
        }
        $html = $this->html( '<paragraph><custom name="video_player" custom:url="https://youtu.be/dQw4w9WgXcQ" custom:title="V"><paragraph>c</paragraph></custom></paragraph>' );
        $this->assertStringNotContainsString( '<iframe', $html, 'nothing loads before the reader chooses to' );
        $this->assertStringContainsString( 'data-exp-consent-frame="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1"', $html );
    }

    /** CT-07 */
    public function testAlias()
    {
        $alias = '<paragraph><custom name="Ausklappbarer_Textabschnitt" custom:Name="Mehr &amp; mehr"><paragraph>t</paragraph></custom></paragraph>';
        $result = self::prepare( $alias );
        $this->assertSame( 'collapsible_section', $result['template_name'] );
        $this->assertTrue( $result['tpl_vars']['customtag']['alias'] );
        $this->assertSame( 'Mehr &amp; mehr', $result['tpl_vars']['customtag']['attr']['title'] );
        $this->assertStringContainsString( '<summary class="exp-tag-collapsible__summary">Mehr &amp; mehr</summary>', $this->html( $alias ) );

        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        $dom = new DOMDocument();
        $element = $dom->createElement( 'custom' );
        $element->setAttribute( 'name', 'Ausklappbarer_Textabschnitt' );
        $this->assertTrue( $schema->exists( $element ) );
        $this->assertContains( 'Name', $schema->customAttributes( $element ) );
        $this->assertContains( 'title', $schema->customAttributes( $element ) );
        $this->assertFalse( $schema->isInline( $element ) );
        $element->setAttribute( 'name', 'Not_An_Alias' );
        $this->assertFalse( $schema->exists( $element ) );
        // a site that defines the old id itself keeps its tag (CustomTagRegistry aliases drop it, see the registry test)
        list( $xml, , $valid ) = $this->parse( '<custom name="Ausklappbarer_Textabschnitt" custom:Name="M">x</custom>' );
        $this->assertStringContainsString( 'custom:Name="M"', $xml, 're-saved stored content keeps its attribute' );
    }

    /** CT-08 */
    public function testInputRules()
    {
        list( $xml, $messages ) = $this->parse( '<custom name="collapsible_section" custom:title="T"><custom name="strike">s</custom></custom>' );
        $this->assertSame( array(), $messages );
        $definition = expCustomTagRegistry::instance()->definition( 'callout' );
        $this->assertTrue( $definition->mayContain( 'custom:strike', true ) );
        list( , $messages ) = $this->parse( '<custom name="factbox" custom:title="F">x</custom>' );
        $this->assertSame( array(), $messages );

        // typed values: reported in words, the content is not valid until fixed
        list( , $messages, $valid ) = $this->parse( '<custom name="callout" custom:variant="purple">x</custom>' );
        $this->assertSame( array( "Custom tag 'callout' at /section/paragraph[1]/custom[1]: The attribute 'variant' must be one of: info, tip, warning, danger, success." ), $messages );
        $this->assertFalse( $valid );
        list( , $messages ) = $this->parse( '<custom name="video_player" custom:url="javascript:alert(1)" custom:start="99999">x</custom>' );
        $this->assertSame( array( "Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'url' is not an allowed address.",
                                  "Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'title' is required.",
                                  "Custom tag 'video_player' at /section/paragraph[1]/custom[1]: The attribute 'start' must be at most 86400." ), $messages );
        list( , $messages, $valid ) = $this->parse( '<custom name="Ausklappbarer_Textabschnitt" custom:Name="Old title">x</custom>' );
        $this->assertSame( array(), $messages, 'a stored alias with its old attribute name is valid' );
        $this->assertTrue( $valid );

        // a tag that may hold only text, and one with a list of the custom tags it may hold
        expCustomTagRegistry::replaceInstance( expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'factbox', 'quote', 'strike', 'sup' ), 'LibraryTagSet' => 'all' ),
            'factbox' => array( 'Label' => 'Box', 'CustomAttributes' => array( 'title' ), 'Contains' => 'block', 'AllowedChildren' => array( 'sup' ) ),
            'quote' => array( 'Label' => 'Quote', 'CustomAttributes' => array( 'author' ), 'Contains' => 'text' ),
        ) ) );
        $GLOBALS['eZXMLSchemaGlobalInstance']->CustomTagRegistry = false;
        try
        {
            list( , $messages ) = $this->parse( '<custom name="factbox"><custom name="strike">s</custom></custom>' );
            $this->assertSame( array( "Custom tag 'factbox' at /section/paragraph[1]/custom[1] may not contain 'custom:strike'." ), $messages );
            list( , $messages ) = $this->parse( '<custom name="factbox"><custom name="sup">s</custom></custom>' );
            $this->assertSame( array(), $messages );
            list( , $messages ) = $this->parse( '<custom name="quote">only <strong>text</strong></custom>' );
            $this->assertSame( array( "Custom tag 'quote' at /section/paragraph[1]/custom[1] may not contain 'strong'." ), $messages );
        }
        finally
        {
            expCustomTagRegistry::replaceInstance( null );
            $GLOBALS['eZXMLSchemaGlobalInstance']->CustomTagRegistry = false;
        }
    }

    /** CT-09 */
    public function testContext()
    {
        $this->assertSame( 'web', expCustomTagContext::current() );
        $this->assertTrue( expCustomTagContext::push( 'email' ) );
        $this->assertSame( 'email', expCustomTagContext::current() );
        $this->assertSame( 'print', expCustomTagContext::run( 'print', function () { return expCustomTagContext::current(); } ) );
        $this->assertSame( 'email', expCustomTagContext::current() );
        expCustomTagContext::pop();
        $this->assertFalse( expCustomTagContext::push( 'nonsense' ) );
        $this->assertSame( 'web', expCustomTagContext::current() );
        $this->assertTrue( expCustomTagContext::isStatic( 'email' ) );
        $this->assertFalse( expCustomTagContext::linksAssets( 'feed' ) );
    }

    /** CT-10: with 45,000 listed tags the public Schema['custom']['customAttributes'] is the same plain array as
     *  the content.ini loop of earlier releases gives (read directly, isset, foreach, count), from the compiled cache */
    public function testLargeLibrarySchemaPropertyIsUnchanged()
    {
        $ini = eZINI::instance( 'content.ini' );
        $saved = $ini->variable( 'CustomTagSettings', 'AvailableCustomTags' );
        $tags = $saved;
        for ( $i = 0; $i < 45000; $i++ )
            $tags[] = 'bulk_tag_' . $i;
        $ini->setVariable( 'bulk_tag_7', 'CustomAttributes', array( 'colour', 'size' ) );
        $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', $tags );
        try
        {
            $expected = array();
            foreach ( $tags as $tag )
            {
                $avail = $ini->hasVariable( $tag, 'CustomAttributes' ) ? $ini->variable( $tag, 'CustomAttributes' ) : array();
                $expected[$tag] = is_array( $avail ) && count( $avail ) ? $avail : array();
            }
            foreach ( array( 'first, compiles', 'second, from the cache' ) as $round )
            {
                $schema = new eZXMLSchema();
                $property = $schema->Schema['custom']['customAttributes'];
                $this->assertIsArray( $property, $round );
                $this->assertSame( $expected, $property, $round );
                $this->assertCount( count( $expected ), $property, $round );
                $this->assertTrue( isset( $schema->Schema['custom']['customAttributes']['bulk_tag_44999'] ), $round );
                $this->assertSame( array( 'colour', 'size' ), $schema->Schema['custom']['customAttributes']['bulk_tag_7'], $round );
                $this->assertSame( $ini->variable( 'factbox', 'CustomAttributes' ), $schema->Schema['custom']['customAttributes']['factbox'], $round );
                $seen = 0;
                foreach ( $schema->Schema['custom']['customAttributes'] as $name => $attributes )
                    $seen++;
                $this->assertSame( count( $expected ), $seen, $round );
            }
            $dom = new DOMDocument();
            $element = $dom->createElement( 'custom' );
            $element->setAttribute( 'name', 'factbox' );
            $schema->addCustomAttribute( $element, 'extra' );
            $this->assertSame( array_merge( (array)$ini->variable( 'factbox', 'CustomAttributes' ), array( 'extra' ) ), $schema->customAttributes( $element ) );
            $element->setAttribute( 'name', 'not_listed' );
            $this->assertSame( array(), $schema->customAttributes( $element ) );
        }
        finally
        {
            $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', $saved );
        }
    }

    /** CT-11: the values validation sees: custom:x, x of the simplified input, the online editor's customattributes */
    public function testGivenValuesOfEveryInputForm()
    {
        $dom = new DOMDocument();
        $element = $dom->createElement( 'custom' );
        $element->setAttribute( 'name', 'video_player' );
        $element->setAttribute( 'customattributes', 'url|https://youtu.be/xattribute_separationtitle|A|Battribute_separationstart|5' );
        $element->setAttribute( 'title', 'plain' );
        $element->setAttribute( 'children_required', '1' );
        $parser = new eZSimplifiedXMLInputParser( 0 );
        $this->assertSame( array( 'title' => 'plain', 'url' => 'https://youtu.be/x', 'start' => '5' ), $parser->customTagGivenValues( $element ) );
        $element->setAttributeNS( 'http://ez.no/namespaces/ezpublish3/custom/', 'custom:title', 'namespaced' );
        $this->assertSame( 'namespaced', $parser->customTagGivenValues( $element )['title'] );
    }
}
