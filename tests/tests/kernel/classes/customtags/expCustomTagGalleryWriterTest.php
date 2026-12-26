<?php
/**
 * Writes the gallery pages the accessibility check of the custom tag library reads: one HTML page per family with
 * every library tag of that family rendered for the web with its defaults (the same values as
 * expCustomTagLibraryRenderTest), each under its own heading. tests/customtags/axe-gallery.mjs then checks each page
 * with axe-core against WCAG 2.2 AA, in light and in dark mode.
 *
 * Not a check of its own: it writes files, and only when CUSTOMTAG_GALLERY_DIR names a directory (below the
 * installation, so a web server started at its root serves the pages and the style sheets they link). The class is
 * in the group customtag-gallery, which phpunit.xml leaves out of the usual run. CUSTOMTAG_FAMILY chooses families as
 * for the render test.
 *
 *   CUSTOMTAG_GALLERY_DIR=var/tmp/customtag-gallery php vendor/bin/phpunit --group customtag-gallery \
 *     tests/tests/kernel/classes/customtags/expCustomTagGalleryWriterTest.php
 *
 *  CG-01  writes <dir>/<family>.html for every chosen family and <dir>/index.json listing them with their tags;
 *         a tag with item tags (AllowedChildren[]) is shown with two of them, an item tag inside its container
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group customtag-gallery
 */

require_once __DIR__ . '/expCustomTagLibraryRenderTest.php';

#[PHPUnit\Framework\Attributes\Group( 'customtag-gallery' )]
class expCustomTagGalleryWriterTest extends eZXMLTextTestCase
{
    /** @var array|null the module path list before the test */
    private $pathList = null;

    protected function setUp(): void
    {
        parent::setUp();
        expCustomTagRegistry::resetInstances();
        $schema = $GLOBALS['eZXMLSchemaGlobalInstance'];
        foreach ( expCustomTagRegistry::instance()->libraryDefinitions() as $definition )
        {
            if ( !in_array( $definition->name(), $schema->Schema['custom']['tagList'], true ) )
                $schema->Schema['custom']['tagList'][] = $definition->name();
            $schema->Schema['custom']['customAttributes'][$definition->name()] = $definition->storableAttributeNames();
        }
        // The module repositories, as index.php sets them, so that fetch( 'customtag', ... ) finds its definitions, and
        // media from a fixture: the pages show the tags with their texts and pictures, as on a site
        $this->pathList = eZModule::globalPathList();
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        unset( $GLOBALS['eZGlobalModuleFunctionList']['customtag'] );
        expCustomTagMediaFetch::$fixtures = array(
            'image' => array( 'url' => '/design/standard/images/class_1.png', 'width' => 128, 'height' => 128,
                              'full_url' => '/design/standard/images/class_1.png', 'alt' => 'Fixture photo', 'name' => 'Fixture photo',
                              'node_url' => '/media/fixture-photo' ),
            'file' => array( 'url' => '/content/download/9/99/file/fixture.mp4', 'name' => 'Fixture file', 'filename' => 'fixture.mp4',
                             'mime' => 'video/mp4', 'size' => 1048576, 'node_url' => '/media/fixture-file', 'poster' => false ),
        );
    }

    protected function tearDown(): void
    {
        expCustomTagMediaFetch::$fixtures = null;
        if ( $this->pathList === null )
            unset( $GLOBALS['eZModuleGlobalPathList'] );
        else
            eZModule::setGlobalPathList( $this->pathList );
        unset( $GLOBALS['eZGlobalModuleFunctionList']['customtag'] );
        parent::tearDown();
    }

    public function testWritePages()
    {
        $directory = (string)getenv( 'CUSTOMTAG_GALLERY_DIR' );
        if ( $directory === '' )
            $this->markTestSkipped( 'CUSTOMTAG_GALLERY_DIR is not set' );
        if ( !is_dir( $directory ) )
            mkdir( $directory, 0777, true );
        $this->assertDirectoryIsWritable( $directory );

        $byFamily = array();
        foreach ( expCustomTagLibraryRenderTest::libraryTags() as $name => $row )
        {
            $definition = expCustomTagRegistry::instance()->definition( $name );
            $byFamily[(string)$definition->get( 'family' )][] = $definition;
        }
        ksort( $byFamily );

        $index = array();
        foreach ( $byFamily as $family => $definitions )
        {
            $file = $directory . '/' . $family . '.html';
            $this->assertNotFalse( file_put_contents( $file, self::page( $family, $definitions ) ), $file );
            $index[$family] = array( 'page' => $family . '.html', 'tags' => array_map( function ( $definition ) { return $definition->name(); }, $definitions ) );
        }
        file_put_contents( $directory . '/index.json', json_encode( $index, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
        $this->assertNotEmpty( $index, 'no library tag in the chosen families' );
    }

    /**
     * The stored XML of a tag's example. A tag with item tags (AllowedChildren[]) holds two of its first item tag
     * instead of a paragraph, and an item tag is shown inside its container: a list item outside its list, or a
     * tab outside its tab set, is not how the tag is ever used, and the check would report the harness, not the tag.
     *
     * @param expCustomTagDefinition $definition
     * @return string
     */
    private static function exampleBody( expCustomTagDefinition $definition )
    {
        $registry = expCustomTagRegistry::instance();
        foreach ( (array)$definition->get( 'allowed_children', array() ) as $child )
        {
            $childDefinition = $registry->definition( $child );
            if ( $childDefinition && $childDefinition->isLibrary() && !$childDefinition->inline() )
                return self::withItems( $definition, $childDefinition );
        }
        foreach ( $registry->libraryDefinitions() as $container )
        {
            if ( $container->name() !== $definition->name() && !$definition->inline()
                 && in_array( $definition->name(), (array)$container->get( 'allowed_children', array() ), true ) )
                return self::withItems( $container, $definition );
        }
        return expCustomTagLibraryRenderTest::tagBody( $definition, false );
    }

    /** The container's example with two of the item tag's examples as its content */
    private static function withItems( expCustomTagDefinition $container, expCustomTagDefinition $item )
    {
        $outer = expCustomTagLibraryRenderTest::tagBody( $container, false );
        $inner = expCustomTagLibraryRenderTest::tagBody( $item, false );
        $items = str_repeat( $inner, 2 );
        if ( strpos( $outer, '<paragraph>Inside</paragraph>' ) !== false )
            return str_replace( '<paragraph>Inside</paragraph>', $items, $outer );
        return preg_replace( '#(<custom name="' . preg_quote( $container->name(), '#' ) . '"[^>]*>).*?(</custom></paragraph>)$#s', '$1' . $items . '$2', $outer );
    }

    /**
     * @param string $family
     * @param expCustomTagDefinition[] $definitions
     * @return string
     */
    private static function page( $family, array $definitions )
    {
        $sheets = array();
        foreach ( array_merge( array( 'customtags.css' ), expCustomTagAssets::sharedStyleSheets(), array( 'customtags/' . $family . '.css' ) ) as $path )
        {
            $url = expCustomTagAssets::url( $path, 'css' );
            if ( $url !== '' && !in_array( $url, $sheets, true ) )
                $sheets[] = $url;
        }
        $title = 'Custom tags: ' . $family;
        $html = "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n"
              . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
              . '<title>' . htmlspecialchars( $title ) . "</title>\n";
        // the page frame (background and text in light and dark mode), served from the installation's root
        $sheets[] = '/tests/customtags/gallery.css';
        foreach ( $sheets as $url )
            $html .= '<link rel="stylesheet" href="' . htmlspecialchars( $url ) . "\">\n";
        $html .= "</head>\n<body>\n<main>\n<h1>" . htmlspecialchars( $title ) . "</h1>\n";
        foreach ( $definitions as $definition )
        {
            $body = self::exampleBody( $definition );
            $rendered = expCustomTagContext::run( 'web', function () use ( $body ) {
                $handler = new eZXHTMLXMLOutput( expCustomTagLibraryRenderTest::ROOT . $body . '</section>', false );
                return (string)$handler->outputText();
            } );
            $html .= '<section class="exp-gallery-item" data-gallery-tag="' . htmlspecialchars( $definition->name() ) . '" aria-labelledby="g-' . htmlspecialchars( $definition->name() ) . "\">\n"
                   . '<h2 id="g-' . htmlspecialchars( $definition->name() ) . '">' . htmlspecialchars( $definition->label() ) . "</h2>\n"
                   . $rendered . "\n</section>\n";
        }
        return $html . "</main>\n</body>\n</html>\n";
    }
}
