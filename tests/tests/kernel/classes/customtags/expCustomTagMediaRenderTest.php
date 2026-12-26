<?php
/**
 * The media family of the custom tag library: every third-party tag turns the example address of its provider into a
 * consent facade whose frame host is allowed, refuses addresses of other providers and unsafe ones, and every
 * first-party tag renders its media (test fixtures instead of the database) in each of its outputs. Generated with
 * the family; the examples are the ones in the tag documentation.
 *
 *  CM-01  each provider tag: the example address is valid for the tag and gives a facade with an allowed frame host
 *  CM-02  each provider tag: a YouTube address, a javascript: address and an address with a quote give no facade
 *  CM-03  the map kinds: a point gives an OpenStreetMap or Google frame; a point out of range gives none
 *  CM-04  each first-party tag: with media fixtures the web output shows the media, without styles or hostile values;
 *         e-mail and print outputs carry no script, frame or style sheet
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__ ) . '/xmltext/eZXMLTextTestFixtures.php';

class expCustomTagMediaRenderTest extends eZXMLTextTestCase
{
    const ROOT = '<?xml version="1.0" encoding="utf-8"?><section xmlns:image="http://ez.no/namespaces/ezpublish3/image/" xmlns:xhtml="http://ez.no/namespaces/ezpublish3/xhtml/" xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">';

    const EXAMPLES = array(
        'dailymotion_video' => 'https://www.dailymotion.com/video/x8abcd1',
        'twitch_video' => 'https://www.twitch.tv/videos/1234567890',
        'twitch_clip' => 'https://clips.twitch.tv/BrightClipName-AbCdEf123',
        'twitch_channel' => 'https://www.twitch.tv/examplechannel',
        'wistia_video' => 'https://example.wistia.com/medias/abc123def4',
        'loom_video' => 'https://www.loom.com/share/0123456789abcdef0123456789abcdef',
    );

    /** @var array|null the module path list before the test */
    private $pathList = null;

    public static function providerTags()
    {
        $data = array();
        foreach ( self::EXAMPLES as $tag => $url )
            $data[$tag] = array( $tag, $url );
        return $data;
    }

    public static function firstPartyTags()
    {
        $data = array();
        foreach ( expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() )->libraryDefinitions() as $definition )
        {
            if ( $definition->get( 'family' ) === 'media' && $definition->get( 'consent' ) === '' )
                $data[$definition->name()] = array( $definition->name() );
        }
        ksort( $data );
        return $data;
    }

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
        // The module repositories, as index.php sets them, so that fetch( 'customtag', ... ) finds its definitions.
        $this->pathList = eZModule::globalPathList();
        eZModule::setGlobalPathList( eZModule::activeModuleRepositories() );
        unset( $GLOBALS['eZGlobalModuleFunctionList']['customtag'] );
        expCustomTagMediaFetch::$fixtures = array(
            'image' => array( 'url' => '/var/storage/images/fixture/photo_large.jpg', 'width' => 800, 'height' => 600,
                              'full_url' => '/var/storage/images/fixture/photo.jpg', 'alt' => 'Fixture photo', 'name' => 'Fixture photo',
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

    private function render( $tag, array $values, $context = 'web' )
    {
        $definition = expCustomTagRegistry::instance()->definition( $tag );
        $attributes = '';
        foreach ( $values as $name => $value )
            $attributes .= ' custom:' . $name . '="' . htmlspecialchars( (string)$value, ENT_QUOTES ) . '"';
        $inside = $definition->inline() || in_array( $definition->get( 'contains' ), array( 'text', 'inline' ), true ) ? 'Inside' : '<paragraph>Inside</paragraph>';
        if ( $definition->get( 'contains' ) === 'none' )
            $inside = '';
        $xml = '<custom name="' . $tag . '"' . $attributes . '>' . $inside . '</custom>';
        $body = $definition->inline() ? '<paragraph>a ' . $xml . ' b</paragraph>' : '<paragraph>' . $xml . '</paragraph>';
        return expCustomTagContext::run( $context, function () use ( $body ) {
            $handler = new eZXHTMLXMLOutput( self::ROOT . $body . '</section>', false );
            return (string)$handler->outputText();
        } );
    }

    /** A valid value for every attribute of a tag, the image and file attributes pointing at the fixtures. */
    private static function values( $tag )
    {
        $values = array();
        foreach ( expCustomTagRegistry::instance()->definition( $tag )->attributes() as $name => $attribute )
        {
            $value = $attribute->default;
            if ( in_array( $attribute->type, array( 'node', 'image' ), true ) )
                $value = '42';
            else if ( $value === null || $value === '' )
            {
                switch ( $attribute->type )
                {
                    case 'number': $value = $attribute->min !== null ? (string)max( 1, $attribute->min ) : '1'; break;
                    case 'url': $value = 'https://www.example.org/'; break;
                    case 'select': $value = $attribute->options ? $attribute->options[0] : ''; break;
                    case 'boolean': $value = 'true'; break;
                    case 'date': $value = '2026-12-26'; break;
                    default: $value = 'Value';
                }
                if ( $attribute->validate( $value ) !== null )
                    $value = $attribute->default;
            }
            if ( $value !== null )
                $values[$name] = $value;
        }
        return $values;
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'providerTags' )]
    public function testProviderExample( $tag, $url )
    {
        $definition = expCustomTagRegistry::instance()->definition( $tag );
        $attributes = $definition->attributes();
        $this->assertNull( $attributes['url']->validate( $url ), "$tag: the example address is valid" );
        $html = $this->render( $tag, array( 'provider' => $attributes['provider']->default, 'url' => $url, 'title' => 'Example' ) );
        $this->assertStringContainsString( 'data-exp-consent-frame="https://', $html, "$tag: facade with an allowed frame" );
        $this->assertStringNotContainsString( '<iframe', $html, "$tag: nothing loaded before consent" );
        $this->assertStringContainsString( 'class="exp-tag-consent__link" href="https://', $html, "$tag: link" );
        $email = $this->render( $tag, array( 'provider' => $attributes['provider']->default, 'url' => $url, 'title' => 'Example', 'poster' => '42' ), 'email' );
        $this->assertStringNotContainsString( '<script', $email, "$tag: e-mail" );
        $this->assertStringContainsString( 'href="https://', $email, "$tag: e-mail link" );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'providerTags' )]
    public function testProviderRefusesOtherAddresses( $tag, $url )
    {
        $provider = expCustomTagRegistry::instance()->definition( $tag )->attributes()['provider']->default;
        foreach ( array( 'javascript:alert(1)', $url . '"onload="x', 'https://evil.example/' . $url ) as $bad )
            $this->assertNull( expCustomTagMediaProviders::resolve( $provider, $bad ), "$tag: $bad" );
        if ( strpos( $url, 'youtube' ) === false && strpos( $url, 'youtu.be' ) === false )
            $this->assertNull( expCustomTagMediaProviders::resolve( $provider, 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ), "$tag: another provider" );
    }

    public function testTextsHaveGerman()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        expCustomTagTranslations::$locale = 'ger-DE';
        expCustomTagTranslations::reset();
        expCustomTagMediaTexts::reset();
        try
        {
            $texts = expCustomTagMediaTexts::all();
            $this->assertSame( expCustomTagMediaTexts::SOURCES, array_keys( $texts ) );
            foreach ( $texts as $source => $text )
                $this->assertNotSame( expCustomTagEscaper::html( $source ), $text, "German of: $source" );
        }
        finally
        {
            expCustomTagTranslations::$locale = null;
            expCustomTagTranslations::reset();
            expCustomTagMediaTexts::reset();
            chdir( $previous );
        }
    }

    public function testMapKinds()
    {
        $osm = expCustomTagConsent::facade( 'map', array( 'latitude' => 52.52, 'longitude' => 13.405, 'zoom' => 12, 'provider' => 'openstreetmap' ) );
        $this->assertNotNull( $osm );
        $this->assertStringStartsWith( 'https://www.openstreetmap.org/export/embed.html?bbox=', $osm['frame'] );
        $google = expCustomTagConsent::facade( 'map', array( 'latitude' => 52.52, 'longitude' => 13.405, 'zoom' => 12, 'provider' => 'google_maps' ) );
        $this->assertNotNull( $google );
        $this->assertStringStartsWith( 'https://maps.google.com/maps?', $google['frame'] );
        $this->assertEmpty( expCustomTagConsent::facade( 'map', array( 'latitude' => 120, 'longitude' => 13.405, 'zoom' => 12, 'provider' => 'openstreetmap' ) ) );
        $this->assertNotEmpty( expCustomTagConsent::facade( 'weather', array( 'latitude' => 52.52, 'longitude' => 13.405, 'zoom' => 5, 'layer' => 'wind' ) ) );
        $this->assertNotEmpty( expCustomTagConsent::facade( 'street_view', array( 'latitude' => 52.52, 'longitude' => 13.405, 'heading' => 90 ) ) );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'firstPartyTags' )]
    public function testFirstPartyWithMedia( $tag )
    {
        $definition = expCustomTagRegistry::instance()->definition( $tag );
        $values = self::values( $tag );
        $mime = array( 'pdf_viewer' => 'application/pdf', 'svg_image' => 'image/svg+xml' );
        if ( isset( $mime[$tag] ) )
            expCustomTagMediaFetch::$fixtures['file']['mime'] = $mime[$tag];
        $html = $this->render( $tag, $values );
        $this->assertStringContainsString( 'data-exp-tag="' . $tag . '"', $html, "$tag: root element" );
        $this->assertStringNotContainsString( 'style="', $html, "$tag: inline style" );
        $this->assertStringNotContainsString( '<iframe', $html, "$tag: no frame" );
        $this->assertDoesNotMatchRegularExpression( '/%[a-z]{1,8}\\b/', strip_tags( $html ), "$tag: a text placeholder left" );
        $media = false;
        foreach ( $definition->attributes() as $attribute )
            $media = $media || in_array( $attribute->type, array( 'node', 'image' ), true );
        if ( $media )
            $this->assertMatchesRegularExpression( '#/var/storage/images/fixture/|/content/download/9/99/file/fixture\.mp4#', $html, "$tag: shows the media" );
        foreach ( array_unique( array_merge( array( 'email', 'print' ), $definition->get( 'outputs' ) ) ) as $context )
        {
            $out = $this->render( $tag, $values, $context );
            foreach ( array( '<script', '<iframe', '<link' ) as $needle )
                $this->assertStringNotContainsString( $needle, $out, "$tag: $context" );
        }
    }
}
