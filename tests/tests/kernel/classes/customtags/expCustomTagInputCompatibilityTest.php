<?php
/**
 * The custom tags that existed before the library are taken in, stored and rendered exactly as before. No database.
 *
 *  CI-01  the simplified XML input parser: the kernel tags (factbox, quote, strike, sub, sup), the tags of
 *         extensions (video, separator, children_menu, taglink, syndication, newsletter_condition, video_facade,
 *         underline, pagebreak) and the German ids of the Jumper extension, with declared and undeclared attributes,
 *         a broken nesting rule, an unknown tag and a tag without a name: the same stored XML, the same messages,
 *         the same validity and the same rendered HTML as main before the library
 *  CI-02  the online editor's input parser (customattributes of the editor's HTML): the same stored XML,
 *         messages and validity as main
 *
 * The expected values are fixtures/input-compatibility-main.json, written by main (before the library) from the
 * same input and settings. Typed validation applies only to library tags (a section with a Label); none of these
 * tags is one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
class expCustomTagInputCompatibilityTest extends PHPUnit\Framework\TestCase
{
    /** the tags extensions add with their content.ini.append.php (no Label: not library tags) */
    const EXTENSION_TAGS = array(
        'video' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'url', 'width', 'height' ) ),
        'separator' => array( 'IsInline' => 'false' ),
        'children_menu' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'class_filter', 'limit' ) ),
        'taglink' => array( 'IsInline' => 'true', 'CustomAttributes' => array( 'tag_id' ) ),
        'syndication' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'url' ) ),
        'newsletter_condition' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'condition' ) ),
        'video_facade' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'url', 'title' ) ),
        'Zeilenumbruch_erzwingen' => array( 'IsInline' => 'true' ),
        'Ausklappbarer_Textabschnitt' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'Name' ) ),
        'Ausklappbarer_Abschnitt_mobil' => array( 'IsInline' => 'false', 'CustomAttributes' => array( 'Name' ) ),
    );

    const SIMPLIFIED = array(
        'factbox_declared' => '<custom name="factbox" title="Facts" align="left"><paragraph>x</paragraph></custom>',
        'factbox_undeclared_attribute' => '<custom name="factbox" colour="red" title="T"><paragraph>x</paragraph></custom>',
        'quote_author' => '<custom name="quote" author="Ada &amp; Bob"><paragraph>q</paragraph></custom>',
        'quote_undeclared' => '<custom name="quote" source="book" author="A"><paragraph>q</paragraph></custom>',
        'strike_inline' => '<paragraph>a <custom name="strike">gone</custom> b</paragraph>',
        'sub_sup' => '<paragraph>H<custom name="sub">2</custom>O x<custom name="sup">2</custom></paragraph>',
        'underline_attr' => '<paragraph><custom name="underline" foo="bar">u</custom></paragraph>',
        'pagebreak' => '<custom name="pagebreak"></custom>',
        'nested_existing' => '<custom name="factbox"><paragraph>x<custom name="sup">1</custom></paragraph><custom name="quote"><paragraph>q</paragraph></custom></custom>',
        'block_in_inline' => '<paragraph><custom name="strike"><custom name="factbox"><paragraph>x</paragraph></custom></custom></paragraph>',
        'unknown_tag' => '<custom name="no_such_tag_k1" a="b">z</custom>',
        'empty_name' => '<custom>z</custom>',
        'video' => '<custom name="video" url="https://example.org/v.mp4" width="640" height="360" extra="1"></custom>',
        'separator' => '<custom name="separator"></custom>',
        'children_menu' => '<custom name="children_menu" class_filter="article" limit="5"></custom>',
        'taglink' => '<paragraph>see <custom name="taglink" tag_id="12">tag</custom></paragraph>',
        'syndication' => '<custom name="syndication" url="https://example.org/feed"></custom>',
        'newsletter_condition' => '<custom name="newsletter_condition" condition="subscriber"><paragraph>x</paragraph></custom>',
        'video_facade' => '<custom name="video_facade" url="https://youtu.be/x" title="T" undeclared="u"><paragraph>c</paragraph></custom>',
        'jumper_break' => '<paragraph>a<custom name="Zeilenumbruch_erzwingen"></custom>b</paragraph>',
        'jumper_collapsible' => '<custom name="Ausklappbarer_Textabschnitt" Name="Mehr"><paragraph>Text</paragraph></custom>',
        'jumper_collapsible_mobile' => '<custom name="Ausklappbarer_Abschnitt_mobil" Name="Mehr" other="x"><paragraph>Text</paragraph></custom>',
    );

    const ONLINE_EDITOR = array(
        'factbox' => '<div type="custom" class="ezoeItemCustomTag factbox" customattributes="title|Factsattribute_separationundeclared|x"><p>x</p></div>',
        'strike' => '<p>a <span type="custom" class="ezoeItemCustomTag strike">gone</span></p>',
        'video_facade' => '<div type="custom" class="ezoeItemCustomTag video_facade" customattributes="url|https://youtu.be/xattribute_separationtitle|T"><p>c</p></div>',
        'jumper' => '<div type="custom" class="ezoeItemCustomTag Ausklappbarer_Textabschnitt" customattributes="Name|Mehr"><p>Text</p></div>',
        'pagebreak' => '<p><img type="custom" class="ezoeItemCustomTag pagebreak" src="x" /></p>',
    );

    private function main()
    {
        return json_decode( (string)file_get_contents( __DIR__ . '/fixtures/input-compatibility-main.json' ), true );
    }

    /** The settings of a site with ezoe, ezjscore and the extension tags, as main's run had them. */
    private function site()
    {
        $GLOBALS['eZCurrentAccess'] = array( 'name' => 'k1-compare', 'type' => 1 );
        eZINI::instance()->setVariable( 'ExtensionSettings', 'ActiveExtensions', array( 'ezjscore', 'ezoe' ) );
        eZExtension::activateExtensions( 'default' );
        eZINI::resetInstance( 'content.ini' );
        eZTemplateDesignResource::clearInMemoryCache();
        $ini = eZINI::instance( 'content.ini' );
        $available = (array)$ini->variable( 'CustomTagSettings', 'AvailableCustomTags' );
        $inline = (array)$ini->variable( 'CustomTagSettings', 'IsInline' );
        foreach ( self::EXTENSION_TAGS as $tag => $vars )
        {
            $available[] = $tag;
            foreach ( $vars as $name => $value )
                $ini->setVariable( $tag, $name, $value );
            $inline[$tag] = $vars['IsInline'];
        }
        $ini->setVariable( 'CustomTagSettings', 'AvailableCustomTags', array_values( array_unique( $available ) ) );
        $ini->setVariable( 'CustomTagSettings', 'IsInline', $inline );
        $blocks = array( 'CustomTagSettings' => $ini->group( 'CustomTagSettings' ) );
        foreach ( $ini->variable( 'CustomTagSettings', 'AvailableCustomTags' ) as $tag )
            if ( $ini->hasGroup( $tag ) )
                $blocks[$tag] = $ini->group( $tag );
        expCustomTagRegistry::replaceInstance( expCustomTagRegistry::fromBlocks( $blocks ) );
        require_once dirname( __DIR__, 5 ) . '/extension/ezoe/ezxmltext/handlers/input/ezoeinputparser.php';
    }

    private static function parsed( $parser, $document )
    {
        return array( 'messages' => $parser->getMessages(), 'valid' => $parser->isValid(),
                      'xml' => $document instanceof DOMDocument ? $document->saveXML() : false );
    }

    /** CI-01 */
    public function testSimplifiedInputIsTakenAsBefore()
    {
        $this->site();
        $main = $this->main()['simplified'];
        foreach ( self::SIMPLIFIED as $key => $input )
        {
            $GLOBALS['eZXMLSchemaGlobalInstance'] = null;
            $parser = new eZSimplifiedXMLInputParser( 0, eZXMLInputParser::ERROR_ALL, eZXMLInputParser::ERROR_ALL );
            $result = self::parsed( $parser, $parser->process( $input ) );
            if ( $result['xml'] )
            {
                $GLOBALS['eZXMLSchemaGlobalInstance'] = null;
                $handler = new eZXHTMLXMLOutput( $result['xml'], false );
                ob_start();
                $result['render'] = (string)$handler->outputText();
                ob_end_clean();
            }
            ksort( $result );
            $expected = $main[$key];
            ksort( $expected );
            $this->assertSame( $expected, $result, $key );
        }
    }

    /** CI-02 */
    public function testOnlineEditorInputIsTakenAsBefore()
    {
        $this->site();
        $main = $this->main()['oe'];
        foreach ( self::ONLINE_EDITOR as $key => $html )
        {
            $GLOBALS['eZXMLSchemaGlobalInstance'] = null;
            $parser = new eZOEInputParser( eZXMLInputParser::ERROR_ALL, eZXMLInputParser::ERROR_ALL, true );
            $result = self::parsed( $parser, $parser->process( $html ) );
            ksort( $result );
            $expected = $main[$key];
            ksort( $expected );
            $this->assertSame( $expected, $result, $key );
        }
    }
}
