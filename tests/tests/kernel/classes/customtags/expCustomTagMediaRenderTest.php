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
        'vidyard_video' => 'https://share.vidyard.com/watch/AbCdEfGhIjKlMnOp',
        'ted_talk' => 'https://www.ted.com/talks/example_speaker_the_example_talk',
        'rumble_video' => 'https://rumble.com/embed/v1abcd/',
        'bilibili_video' => 'https://www.bilibili.com/video/BV1ab4y1C7dE',
        'streamable_video' => 'https://streamable.com/abc12',
        'odysee_video' => 'https://odysee.com/@example:a/example-video:b',
        'youtube_playlist' => 'https://www.youtube.com/playlist?list=PLabcdefghijklmnop',
        'vimeo_showcase' => 'https://vimeo.com/showcase/1234567',
        'vimeo_live_event' => 'https://vimeo.com/event/1234567',
        'facebook_video' => 'https://www.facebook.com/examplepage/videos/1234567890123456',
        'tiktok_video' => 'https://www.tiktok.com/@example/video/7123456789012345678',
        'internet_archive_item' => 'https://archive.org/details/example_film_1925',
        'jwplayer_video' => 'https://cdn.jwplayer.com/players/AbCdEf12-GhIjKl34.html',
        'brightcove_video' => 'https://players.brightcove.net/1234567890/default_default/index.html?videoId=6123456789012',
        'mux_video' => 'https://player.mux.com/AbCdEfGhIjKlMnOpQrStUvWx',
        'cloudflare_stream_video' => 'https://watch.videodelivery.net/0123456789abcdef0123456789abcdef',
        'bunny_stream_video' => 'https://iframe.mediadelivery.net/play/12345/01234567-89ab-cdef-0123-456789abcdef',
        'niconico_video' => 'https://www.nicovideo.jp/watch/sm12345678',
        'google_drive_file' => 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz012345/view',
        'instagram_post' => 'https://www.instagram.com/p/AbCdEf12345/',
        'kaltura_video' => 'https://cdnapisec.kaltura.com/p/1234567/sp/123456700/embedIframeJs/uiconf_id/12345678/partner_id/1234567?iframeembed=true&entry_id=1_abcd1234',
        'vk_video' => 'https://vk.com/video_ext.php?oid=-12345678&id=456239017&hash=0123456789abcdef',
        'kick_channel' => 'https://kick.com/examplechannel',
        'sproutvideo_video' => 'https://videos.sproutvideo.com/embed/0123456789abcdef01/0123456789abcdef',
        'synthesia_video' => 'https://share.synthesia.io/01234567-89ab-cdef-0123-456789abcdef',
        'descript_video' => 'https://share.descript.com/view/AbCdEfGh123',
        'tella_video' => 'https://www.tella.tv/video/example-recording-1a2b',
        'api_video_video' => 'https://embed.api.video/vod/vi0123456789abcdef',
        'gumlet_video' => 'https://play.gumlet.io/embed/0123456789abcdef01234567',
        'edpuzzle_lesson' => 'https://edpuzzle.com/media/0123456789abcdef01234567',
        'ok_video' => 'https://ok.ru/video/1234567890123',
        'rutube_video' => 'https://rutube.ru/video/0123456789abcdef0123456789abcdef/',
        'videopress_video' => 'https://videopress.com/v/AbCd1234',
        'kinescope_video' => 'https://kinescope.io/AbCdEfGhIjKlMn',
        'streamyard_broadcast' => 'https://streamyard.com/watch/AbCdEfGh12',
        'wikimedia_commons_media' => 'https://commons.wikimedia.org/wiki/File:Example_video.webm',
        'spotify_embed' => 'https://open.spotify.com/track/0123456789AbCdEfGhIjKl',
        'soundcloud_track' => 'https://soundcloud.com/example-artist/example-track',
        'apple_podcasts_episode' => 'https://podcasts.apple.com/us/podcast/example-show/id1234567890',
        'apple_music_embed' => 'https://music.apple.com/us/album/example-album/1234567890',
        'mixcloud_show' => 'https://www.mixcloud.com/example/example-show/',
        'bandcamp_player' => 'https://bandcamp.com/EmbeddedPlayer/album=1234567890',
        'deezer_player' => 'https://www.deezer.com/en/album/123456789',
        'audiomack_player' => 'https://audiomack.com/example-artist/song/example-song',
        'buzzsprout_episode' => 'https://www.buzzsprout.com/123456/12345678',
        'transistor_episode' => 'https://share.transistor.fm/s/0a1b2c3d',
        'simplecast_episode' => 'https://player.simplecast.com/01234567-89ab-cdef-0123-456789abcdef',
        'libsyn_episode' => 'https://html5-player.libsyn.com/embed/episode/id/12345678',
        'audioboom_episode' => 'https://audioboom.com/posts/8123456-example-episode',
        'tunein_station' => 'https://tunein.com/radio/Example-Radio-s12345/',
        'podbean_episode' => 'https://www.podbean.com/player-v2/?i=abcde-123456',
        'spreaker_episode' => 'https://www.spreaker.com/episode/example-episode--12345678',
        'captivate_episode' => 'https://player.captivate.fm/episode/01234567-89ab-cdef-0123-456789abcdef',
        'acast_episode' => 'https://shows.acast.com/example-show/episodes/example-episode',
        'omny_episode' => 'https://omny.fm/shows/example-show/example-episode',
        'megaphone_episode' => 'https://playlist.megaphone.fm/?e=ABC1234567890',
        'audius_player' => 'https://audius.co/embed/track/AbCd1',
        'tidal_player' => 'https://tidal.com/browse/track/12345678',
        'freesound_sound' => 'https://freesound.org/people/example/sounds/123456/',
        'vocaroo_recording' => 'https://vocaroo.com/AbCdEfGh1234',
        'iheart_podcast' => 'https://www.iheart.com/podcast/example-show-12345678/',
        'redcircle_episode' => 'https://embed.redcircle.com/01234567-89ab-cdef-0123-456789abcdef',
        'ausha_podcast' => 'https://player.ausha.co/?podcastId=AbCd1234',
        'art19_episode' => 'https://art19.com/shows/example-show/episodes/01234567-89ab-cdef-0123-456789abcdef',
        'rss_com_episode' => 'https://rss.com/podcasts/example-show/1234567/',
        'x_post' => 'https://x.com/example/status/1234567890123456789',
        'mastodon_post' => 'https://mastodon.social/@example/112345678901234567',
        'bluesky_post' => 'https://bsky.app/profile/did:plc:abcdefghijklmnopqrstuvwx/post/3kabcdefghijk',
        'threads_post' => 'https://www.threads.net/@example/post/C1AbCdEfGhI',
        'facebook_post' => 'https://www.facebook.com/examplepage/posts/pfbid0AbCdEf123',
        'facebook_page' => 'https://www.facebook.com/examplepage',
        'linkedin_post' => 'https://www.linkedin.com/feed/update/urn:li:activity:7123456789012345678',
        'reddit_post' => 'https://www.reddit.com/r/example/comments/abc123/example_post/',
        'pinterest_pin' => 'https://www.pinterest.com/pin/123456789012345678/',
        'telegram_post' => 'https://t.me/examplechannel/123',
        'pixelfed_post' => 'https://pixelfed.social/p/example/123456789012345678',
        'flickr_photo' => 'https://www.flickr.com/photos/example/53123456789',
        'imgur_post' => 'https://imgur.com/a/AbCdE12',
        'giphy_gif' => 'https://giphy.com/gifs/example-cat-AbCdEfGh12',
        'tenor_gif' => 'https://tenor.com/view/example-cat-gif-12345678',
        'behance_project' => 'https://www.behance.net/gallery/123456789/Example-Project',
        'getty_image' => 'https://www.gettyimages.com/detail/photo/example-photo-royalty-free-image/1234567890',
        'google_slides' => 'https://docs.google.com/presentation/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789/edit',
        'google_doc' => 'https://docs.google.com/document/d/1AbCdEfGhIjKlMnOpQrStUvWxYz0123456789/edit',
        'google_drive_folder' => 'https://drive.google.com/drive/folders/1AbCdEfGhIjKlMnOpQrStUvWxYz012345',
        'slideshare_deck' => 'https://www.slideshare.net/slideshow/embed_code/key/AbCdEfGh1234',
        'speakerdeck_deck' => 'https://speakerdeck.com/player/0123456789abcdef0123456789abcdef',
        'prezi_presentation' => 'https://prezi.com/p/abcdefgh1234/example/',
        'canva_design' => 'https://www.canva.com/design/DAFabcdEfGh/AbCdEfGhIjKlMn/view',
        'issuu_publication' => 'https://issuu.com/example/docs/example_magazine',
        'calameo_publication' => 'https://www.calameo.com/read/0012345678abcdef01234',
        'scribd_document' => 'https://www.scribd.com/document/123456789/Example',
        'document_preview' => 'https://www.example.org/files/report.pptx',
        'pitch_presentation' => 'https://pitch.com/v/example-presentation-ab12cd',
        'gamma_presentation' => 'https://gamma.app/docs/Example-Deck-abc123',
        'heyzine_flipbook' => 'https://heyzine.com/flip-book/0123456789.html',
        'box_file' => 'https://app.box.com/s/abcdefghijklmnopqrstuvwxyz012345',
        'onedrive_file' => 'https://onedrive.live.com/embed?resid=ABCDEF1234567890%21123&authkey=%21AbCdEfGh',
        'coda_doc' => 'https://coda.io/d/Example-Doc_dAbCdEfGh12',
        'sway_presentation' => 'https://sway.cloud.microsoft/AbCdEfGh12345678',
        'visme_project' => 'https://my.visme.co/view/abcd1234-example',
        'piktochart_visual' => 'https://create.piktochart.com/output/12345678-example-report',
        'yumpu_publication' => 'https://www.yumpu.com/en/document/read/12345678/example',
        'documentcloud_document' => 'https://www.documentcloud.org/documents/1234567-example-report',
        'iiif_viewer' => 'https://iiif.example.org/objects/123/manifest',
        'codepen_pen' => 'https://codepen.io/example/pen/AbCdEf',
        'jsfiddle_fiddle' => 'https://jsfiddle.net/example/ab12cd34/',
        'codesandbox_sandbox' => 'https://codesandbox.io/s/example-app-ab1cd',
        'stackblitz_project' => 'https://stackblitz.com/edit/example-project',
        'replit_project' => 'https://replit.com/@example/Example-Project',
        'p5js_sketch' => 'https://editor.p5js.org/example/sketches/AbCdEf123',
        'scratch_project' => 'https://scratch.mit.edu/projects/123456789/',
        'asciinema_recording' => 'https://asciinema.org/a/123456',
        'jsbin_bin' => 'https://jsbin.com/abcdefg/1/edit',
        'trinket_project' => 'https://trinket.io/python3/0123456789ab',
        'tinkercad_design' => 'https://www.tinkercad.com/things/AbCdEfGh123',
        'shadertoy_shader' => 'https://www.shadertoy.com/view/AbCdEf',
        'figma_file' => 'https://www.figma.com/design/AbCdEfGhIjKlMnOpQrSt/Example',
        'miro_board' => 'https://miro.com/app/board/uXjVAbCdEfg=/',
        'whimsical_board' => 'https://whimsical.com/example-flow-AbCdEfGhIjKlMnOpQrStUv',
        'lucid_diagram' => 'https://lucid.app/lucidchart/01234567-89ab-cdef-0123-456789abcdef/view',
        'drawio_diagram' => 'https://www.example.org/diagrams/network.drawio',
        'sketchfab_model' => 'https://sketchfab.com/3d-models/example-chair-0123456789abcdef0123456789abcdef',
        'matterport_tour' => 'https://my.matterport.com/show/?m=AbCdEfGh123',
        'kuula_tour' => 'https://kuula.co/post/AbCd1',
        'polycam_capture' => 'https://poly.cam/capture/01234567-ABCD-ef01',
        'spline_scene' => 'https://my.spline.design/example-AbCdEf123/',
        'vectary_model' => 'https://app.vectary.com/p/AbCdEfGhIjKlMn',
        'thinglink_scene' => 'https://www.thinglink.com/scene/1234567890123456789',
        'genially_creation' => 'https://view.genially.com/0123456789abcdef01234567',
        'h5p_content' => 'https://h5p.org/node/123456',
        'geogebra_applet' => 'https://www.geogebra.org/m/abcd1234',
        'p3d_model' => 'https://p3d.in/AbCd1',
        'cloudpano_tour' => 'https://app.cloudpano.com/tours/AbCdEfGh12',
        'momento360_photo' => 'https://momento360.com/e/u/0123456789abcdef0123456789abcdef',
        'roundme_tour' => 'https://roundme.com/tour/123456',
        'luma_capture' => 'https://lumalabs.ai/capture/01234567-89ab-cdef-0123-456789abcdef',
        'phet_simulation' => 'https://phet.colorado.edu/en/simulations/projectile-motion',
        'learningapps_app' => 'https://learningapps.org/watch?app=abc123def',
        'google_my_map' => 'https://www.google.com/maps/d/viewer?mid=1AbCdEfGhIjKlMnOp',
        'umap_map' => 'https://umap.openstreetmap.fr/en/map/example-map_123456',
        'felt_map' => 'https://felt.com/map/Example-Map-AbCd1234',
        'arcgis_map' => 'https://www.arcgis.com/home/webmap/viewer.html?webmap=0123456789abcdef0123456789abcdef',
        'arcgis_storymap' => 'https://storymaps.arcgis.com/stories/0123456789abcdef0123456789abcdef',
        'komoot_tour' => 'https://www.komoot.com/tour/123456789',
        'mapillary_image' => 'https://www.mapillary.com/app/?lat=52.5&lng=13.4&z=17&pKey=123456789012345',
        'alltrails_trail' => 'https://www.alltrails.com/trail/us/california/example-trail',
        'wikiloc_trail' => 'https://www.wikiloc.com/hiking-trails/example-trail-12345678',
        'ridewithgps_route' => 'https://ridewithgps.com/routes/12345678',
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
            unset( $texts['Position'] ); // the German word is spelled the same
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
