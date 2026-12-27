<?php
/**
 * The consent facade of third-party custom tags (decision: consent facade by default). A tag with Consent=<kind>
 * in its content.ini section loads nothing from another site when the page loads: it shows a placeholder with the
 * provider's name, a button that loads the content after the reader chose to, and a plain link that works without
 * JavaScript. The frame address is worked out here, on the server, and only for hosts the site allows
 * (content.ini [CustomTagSettings] ConsentFrameHosts[]).
 *
 * Kinds: video (expCustomTagConsentVideo: YouTube, loaded from youtube-nocookie.com, and Vimeo, with dnt=1); an
 * extension adds its own with [CustomTagSettings] ConsentHandlers[<kind>]=<class> (expCustomTagConsentHandler).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagConsent
{
    /** The frame hosts when content.ini [CustomTagSettings] ConsentFrameHosts[] is empty */
    const DEFAULT_FRAME_HOSTS = array( 'www.youtube-nocookie.com', 'player.vimeo.com' );

    /** The provider names a placeholder shows */
    const PROVIDERS = array( 'youtube' => 'YouTube', 'vimeo' => 'Vimeo' );

    /**
     * The consent facade of a tag: what the placeholder shows and what the button loads.
     *
     * @param string $kind the tag's Consent setting
     * @param array $values the tag's typed attribute values
     * @return array|null array( kind, provider, provider_name, frame, link, privacy ), null when the content
     *                    cannot be shown (unknown address or host not allowed)
     */
    public static function facade( $kind, array $values )
    {
        $class = self::handlerClass( $kind );
        if ( $class === null )
            return null;
        $facade = call_user_func( array( $class, 'facade' ), $values );
        if ( !is_array( $facade ) || empty( $facade['frame'] ) || empty( $facade['provider'] ) )
            return null;
        $frame = (string)$facade['frame'];
        $host = parse_url( $frame, PHP_URL_HOST );
        if ( expCustomTagEscaper::lower( (string)parse_url( $frame, PHP_URL_SCHEME ) ) !== 'https' || !in_array( expCustomTagEscaper::lower( (string)$host ), self::frameHosts(), true ) )
            return null;
        $link = isset( $facade['link'] ) ? expCustomTagEscaper::safeUrl( $facade['link'], array( 'https' ) ) : '';
        return array( 'kind' => (string)$kind, 'provider' => (string)$facade['provider'],
                      'provider_name' => isset( $facade['provider_name'] ) ? (string)$facade['provider_name'] : (string)$facade['provider'],
                      'frame' => $frame, 'link' => $link );
    }

    /**
     * Adds the translated, escaped texts notice and load to an escaped facade (the shared template carries none).
     *
     * @param array|false $consent the escaped facade, false when the content cannot be shown
     * @param string $providerName
     * @return array|false
     */
    public static function texts( $consent, $providerName )
    {
        if ( !is_array( $consent ) )
            return false;
        $values = array( '%provider' => $providerName );
        $consent['notice'] = self::text( 'This content is hosted by %provider. When you load it, %provider receives data about your visit.', $values );
        $consent['load'] = self::text( 'Load from %provider', $values );
        return $consent;
    }

    /**
     * A text of the facade, translated (context design/standard/content/datatype/customtag) and escaped.
     *
     * @param string $text
     * @param array $values
     * @return string
     */
    public static function text( $text, array $values = array() )
    {
        return expCustomTagEscaper::html( class_exists( 'ezpI18n' ) ? ezpI18n::tr( 'design/standard/content/datatype/customtag', $text, null, $values )
                                                                   : strtr( $text, $values ) );
    }

    /**
     * The handler class of a consent kind: content.ini [CustomTagSettings] ConsentHandlers[<kind>], video built in.
     *
     * @param string $kind
     * @return string|null a class implementing expCustomTagConsentHandler
     */
    public static function handlerClass( $kind )
    {
        $handlers = array( 'video' => 'expCustomTagConsentVideo' );
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            if ( $ini->hasVariable( 'CustomTagSettings', 'ConsentHandlers' ) )
                $handlers = array_merge( $handlers, array_filter( (array)$ini->variable( 'CustomTagSettings', 'ConsentHandlers' ), 'is_string' ) );
        }
        if ( !isset( $handlers[$kind] ) )
            return null;
        $class = trim( $handlers[$kind] );
        return $class !== '' && class_exists( $class ) && is_subclass_of( $class, 'expCustomTagConsentHandler' ) ? $class : null;
    }

    /**
     * A YouTube or Vimeo address as the frame to load and the link to the provider's page.
     *
     * @param string $url watch, youtu.be, shorts, live, embed, vimeo.com/<id>, player.vimeo.com/video/<id>
     * @param int $start seconds to start at
     * @return array|null array( provider, id, frame, link ), null for another address
     */
    public static function video( $url, $start = 0 )
    {
        $url = trim( (string)$url );
        $parts = parse_url( $url );
        if ( !$parts || empty( $parts['host'] ) || !in_array( expCustomTagEscaper::lower( $parts['scheme'] ?? '' ), array( 'https', 'http' ), true ) )
            return null;
        $host = expCustomTagEscaper::lower( $parts['host'] );
        $path = isset( $parts['path'] ) ? $parts['path'] : '';
        $start = max( 0, (int)$start );

        $youtubeHosts = array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtube-nocookie.com', 'www.youtube-nocookie.com' );
        $id = null;
        if ( $host === 'youtu.be' && preg_match( '#^/([A-Za-z0-9_-]{11})$#', $path, $m ) )
            $id = $m[1];
        else if ( in_array( $host, $youtubeHosts, true ) )
        {
            if ( $path === '/watch' && isset( $parts['query'] ) )
            {
                parse_str( $parts['query'], $query );
                if ( isset( $query['v'] ) && is_string( $query['v'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $query['v'] ) )
                    $id = $query['v'];
            }
            else if ( preg_match( '#^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})/?$#', $path, $m ) )
                $id = $m[1];
        }
        if ( $id !== null )
        {
            return array( 'provider' => 'youtube', 'id' => $id,
                          'frame' => 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1' . ( $start ? '&start=' . $start : '' ),
                          'link' => 'https://www.youtube.com/watch?' . http_build_query( $start ? array( 'v' => $id, 't' => $start . 's' ) : array( 'v' => $id ) ) );
        }
        if ( ( $host === 'vimeo.com' || $host === 'www.vimeo.com' ) && preg_match( '#^/([0-9]{1,12})/?$#', $path, $m ) )
            $id = $m[1];
        else if ( $host === 'player.vimeo.com' && preg_match( '#^/video/([0-9]{1,12})/?$#', $path, $m ) )
            $id = $m[1];
        if ( $id !== null )
        {
            return array( 'provider' => 'vimeo', 'id' => $id,
                          'frame' => 'https://player.vimeo.com/video/' . $id . '?autoplay=1&dnt=1' . ( $start ? '#t=' . $start . 's' : '' ),
                          'link' => 'https://vimeo.com/' . $id . ( $start ? '#t=' . $start . 's' : '' ) );
        }
        return null;
    }

    /**
     * @return string[] the hosts a consent facade may load a frame from
     */
    public static function frameHosts()
    {
        $hosts = array();
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            if ( $ini->hasVariable( 'CustomTagSettings', 'ConsentFrameHosts' ) )
                $hosts = (array)$ini->variable( 'CustomTagSettings', 'ConsentFrameHosts' );
        }
        $hosts = array_values( array_filter( array_map( array( 'expCustomTagEscaper', 'lower' ), expCustomTagCompiler::stringList( $hosts ) ) ) );
        $hosts = $hosts ? $hosts : self::DEFAULT_FRAME_HOSTS;
        // the sample address of a service anyone can run has a host no list names; a preview loads no frame
        if ( expCustomTagSample::active() )
            $hosts[] = expCustomTagSample::FRAME_HOST;
        return $hosts;
    }
}
