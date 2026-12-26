<?php
/**
 * The one generator of library custom tags (expCustomTagScaffold), shared by the RAD content extension wizard and the
 * console scaffold. No database.
 *
 *  CS-01  a tag line: typed attributes (required, options, range, default), flags and keys; plain words stay text
 *  CS-02  the section it writes compiles to the same library definition (typed attributes, aliases, nesting,
 *         consent, schema.org, search text, outputs)
 *  CS-03  files: the web template on $customtag, a template per output, the shared consent base, a script module
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagScaffoldTest extends PHPUnit\Framework\TestCase
{
    const LINE = 'promo_box: title:text!=Hello, tone:select=calm|loud, size:number=1..5, open:boolean, family=commerce, label=Promo box, alias=Alte_Box|old_promo, contains=block, search=title, outputs=email|feed, schema=Offer, default=true';

    /** Reads generated ini text as sections of values (enough for the generated form). */
    private static function parseIni( $text )
    {
        $blocks = array();
        $section = null;
        foreach ( preg_split( '/\R/', $text ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' || $line[0] === '#' )
                continue;
            if ( preg_match( '/^\[(.+)\]$/', $line, $m ) )
            {
                $section = $m[1];
                continue;
            }
            if ( $section === null || !preg_match( '/^([A-Za-z]+)(\[([^\]]*)\])?=?(.*)$/', $line, $m ) )
                continue;
            if ( !isset( $m[2] ) || $m[2] === '' )
                $blocks[$section][$m[1]] = $m[4];
            else if ( $m[3] === '' )
            {
                if ( strpos( $line, '=' ) === false )
                    $blocks[$section][$m[1]] = array();
                else
                    $blocks[$section][$m[1]][] = $m[4];
            }
            else
                $blocks[$section][$m[1]][$m[3]] = $m[4];
        }
        return $blocks;
    }

    /** CS-01 */
    public function testParseLine()
    {
        $tag = expCustomTagScaffold::parseLine( self::LINE );
        $this->assertSame( 'promo_box', $tag['name'] );
        $this->assertSame( array( 'title', 'tone', 'size', 'open' ), $tag['attributes'] );
        $this->assertSame( array( 'name' => 'title', 'type' => 'text', 'required' => true, 'options' => array(), 'min' => null, 'max' => null, 'default' => 'Hello' ), $tag['types']['title'] );
        $this->assertSame( array( 'calm', 'loud' ), $tag['types']['tone']['options'] );
        $this->assertSame( 'calm', $tag['types']['tone']['default'] );
        $this->assertSame( array( 1, 5 ), array( $tag['types']['size']['min'], $tag['types']['size']['max'] ) );
        $this->assertSame( 'boolean', $tag['types']['open']['type'] );
        $this->assertSame( array( 'Alte_Box', 'old_promo' ), $tag['aliases'] );
        $this->assertSame( array( 'commerce', 'Promo box', 'block', 'Offer', array( 'title' ), array( 'email', 'feed' ), true ),
                           array( $tag['family'], $tag['label'], $tag['contains'], $tag['schema'], $tag['search'], $tag['outputs'], $tag['default'] ) );
        $video = expCustomTagScaffold::parseLine( 'clip: url:url!, consent=video' );
        $this->assertTrue( $video['interactive'], 'a consent tag needs the facade script' );
        $this->assertSame( 'text', expCustomTagScaffold::parseLine( 'x: weird:nosuchtype' )['types']['weird']['type'] );
        $this->assertNull( expCustomTagScaffold::parseLine( ': nothing' ) );
        $this->assertCount( 2, expCustomTagScaffold::parseLines( "a\n\nb: c", 30 ) );
    }

    /** CS-02 */
    public function testSectionCompiles()
    {
        $tag = expCustomTagScaffold::parseLine( self::LINE . ', interactive' );
        $blocks = self::parseIni( expCustomTagScaffold::settingsLines( array( $tag ) ) . expCustomTagScaffold::section( $tag ) );
        $this->assertSame( array( 'promo_box' ), $blocks['CustomTagSettings']['AvailableCustomTags'] );
        $registry = expCustomTagRegistry::fromBlocks( $blocks );
        $definition = $registry->definition( 'promo_box' );
        $this->assertTrue( $definition->isLibrary() );
        $this->assertSame( 'Promo box', $definition->label() );
        $this->assertSame( expCustomTagScaffold::SINCE, $definition->get( 'since' ) );
        $this->assertTrue( $definition->attribute( 'title' )->required );
        $this->assertSame( 'Hello', $definition->attribute( 'title' )->default );
        $this->assertSame( array( 'calm', 'loud' ), $definition->attribute( 'tone' )->options );
        $this->assertSame( 5.0, $definition->attribute( 'size' )->max );
        $this->assertSame( 'block', $definition->get( 'contains' ) );
        $this->assertSame( 'promo_box', $registry->aliasTarget( 'old_promo' ) );
        $this->assertSame( 'Offer', $definition->get( 'schema_type' ) );
        $this->assertSame( array( 'title' ), $definition->get( 'search_text' ) );
        $this->assertSame( array( 'email', 'feed', 'print' ), $definition->get( 'outputs' ) );
        $this->assertTrue( $definition->isInteractive() );
        $this->assertSame( array( 'customtags/promo_box.js' ), $definition->get( 'javascript' ) );
        $this->assertContains( 'promo_box', $registry->offeredLibraryTags() );
    }

    /** CS-03 */
    public function testFiles()
    {
        $tags = expCustomTagScaffold::parseLines( "promo_box: title:text, outputs=email\nclip: url:url!, title:text, consent=video\nmark: inline, interactive" );
        $files = expCustomTagScaffold::files( $tags, 'k1e' );
        $base = 'design/k1e/templates/content/datatype/view/ezxmltags/';
        foreach ( array( 'promo_box.tpl', 'email/promo_box.tpl', 'clip.tpl', 'email/clip.tpl', 'print/clip.tpl', 'mark.tpl', 'email/mark.tpl', 'print/mark.tpl' ) as $path )
            $this->assertArrayHasKey( $base . $path, $files, $path );
        $this->assertArrayHasKey( 'design/k1e/javascript/customtags/mark.js', $files );
        $this->assertArrayNotHasKey( 'design/k1e/javascript/customtags/clip.js', $files, 'consent tags use the shared facade script' );
        $this->assertStringContainsString( '{$customtag.attr.title}', $files[$base . 'promo_box.tpl'] );
        $this->assertStringNotContainsString( 'custom_parameters', $files[$base . 'promo_box.tpl'] );
        $this->assertStringContainsString( 'customtag/consent.tpl', $files[$base . 'clip.tpl'] );
        $this->assertStringContainsString( 'customtag/fallback.tpl', $files[$base . 'email/clip.tpl'] );
        $this->assertStringContainsString( '<span class="exp-tag exp-tag-mark"', $files[$base . 'mark.tpl'] );
        foreach ( $files as $path => $contents )
            $this->assertStringNotContainsString( '<style', $contents, $path );
        // the doc page: stored ezxml form, hand-typed input with its message, the online editor's dialog
        $doc = $files['doc/customtags/clip.md'];
        $this->assertStringContainsString( '<custom name="clip" custom:url="https://example.org/" custom:title="Example">', $doc );
        $this->assertStringContainsString( '<custom name="clip" url="https://example.org/" title="Example">', $doc );
        $this->assertStringContainsString( "Custom tag 'clip': The attribute 'url' is required.", $doc );
        $this->assertStringContainsString( '| `url` | url | link field | yes |', $doc );
        $this->assertStringContainsString( '](images/clip-dialog.png)', $doc );
        $this->assertStringContainsString( '<paragraph>Before <custom name="mark">text</custom> after.</paragraph>', $files['doc/customtags/mark.md'] );
    }
}
