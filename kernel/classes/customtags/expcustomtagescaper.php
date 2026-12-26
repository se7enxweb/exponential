<?php
/**
 * Escaping of custom tag values for the place they are written to (doc/eng-us/features/6.0/custom-tag-library.md):
 * HTML text and attribute values, URLs (only safe schemes), JSON inside a <script> element, CSS identifiers
 * (design token names) and plain text. Every value a library tag hands to its templates passes through here, so a
 * template that prints $customtag.attr.<name> is escaped by default; only a trusted tag sees raw HTML.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagEscaper
{
    /** The URL schemes allowed when content.ini [CustomTagSettings] SafeUrlSchemes[] is empty */
    const DEFAULT_SCHEMES = array( 'https', 'http', 'mailto', 'tel' );

    /**
     * Escapes $value for $context.
     *
     * @param mixed $value
     * @param string $context html, attr, url, json, css, text
     * @param string[]|null $schemes the allowed URL schemes for url, the site's when null
     * @return string
     */
    public static function escape( $value, $context = 'html', $schemes = null )
    {
        switch ( $context )
        {
            case 'url':
                return self::html( self::safeUrl( $value, $schemes ) );
            case 'json':
                return self::json( $value );
            case 'css':
                return self::cssIdentifier( $value );
            case 'text':
                return self::text( $value );
            case 'attr':
            case 'html':
            default:
                return self::html( $value );
        }
    }

    /**
     * HTML text or a quoted attribute value.
     *
     * @param mixed $value
     * @return string
     */
    public static function html( $value )
    {
        if ( is_bool( $value ) )
            $value = $value ? '1' : '';
        if ( is_array( $value ) || is_object( $value ) )
            return '';
        return htmlspecialchars( (string)$value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML401, 'UTF-8' );
    }

    /**
     * Plain text: no markup, no control characters, white space collapsed.
     *
     * @param mixed $value
     * @return string
     */
    public static function text( $value )
    {
        if ( is_array( $value ) || is_object( $value ) )
            return '';
        $value = strip_tags( (string)$value );
        $value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value );
        return trim( (string)preg_replace( '/\s+/u', ' ', (string)$value ) );
    }

    /**
     * JSON safe to put inside a <script> element (no </script>, no HTML comment, no ampersand).
     *
     * @param mixed $value
     * @return string
     */
    public static function json( $value )
    {
        $json = json_encode( $value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
                                     | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR );
        return $json === false ? 'null' : $json;
    }

    /**
     * A CSS identifier such as a design token name: lower case letters, digits and hyphens, nothing else.
     *
     * @param mixed $value
     * @return string '' when the value is not one
     */
    public static function cssIdentifier( $value )
    {
        if ( !is_scalar( $value ) )
            return '';
        $value = expCustomTagEscaper::lower( trim( (string)$value ) );
        return preg_match( '/^[a-z][a-z0-9-]{0,63}$/', $value ) ? $value : '';
    }

    /**
     * Lower case of the ASCII letters only. strtolower() of PHP 8.1 and older follows LC_CTYPE and, under a single-byte
     * locale, changes the bytes of UTF-8 text; this never does.
     *
     * @param mixed $value
     * @return string
     */
    public static function lower( $value )
    {
        return strtr( (string)$value, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz' );
    }

    /**
     * The first character in upper case when it is an ASCII letter (see lower()).
     *
     * @param mixed $value
     * @return string
     */
    public static function upperFirst( $value )
    {
        $value = (string)$value;
        return $value !== '' && $value[0] >= 'a' && $value[0] <= 'z' ? strtr( $value[0], 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' ) . substr( $value, 1 ) : $value;
    }

    /**
     * The URL when its scheme is allowed, or a relative URL (path, query or fragment); '' for anything else, a
     * protocol-relative //host among them. Control characters and white space inside the scheme are not accepted,
     * so "java\tscript:" is refused as browsers would read it as javascript:.
     *
     * @param mixed $value
     * @param string[]|null $schemes allowed schemes, lower case; the site's when null
     * @return string
     */
    public static function safeUrl( $value, $schemes = null )
    {
        if ( !is_scalar( $value ) )
            return '';
        $url = trim( (string)$value );
        if ( $url === '' || preg_match( '/[\x00-\x1F\x7F]/', $url ) )
            return '';
        if ( strpos( $url, '//' ) === 0 || strpos( $url, '\\\\' ) === 0 || strpos( $url, '/\\' ) === 0 )
            return '';
        $schemes = $schemes === null ? self::siteSchemes() : array_map( array( 'expCustomTagEscaper', 'lower' ), (array)$schemes );
        if ( preg_match( '/^([a-zA-Z][a-zA-Z0-9+.-]*):/', $url, $matches ) )
        {
            return in_array( expCustomTagEscaper::lower( $matches[1] ), $schemes, true ) ? $url : '';
        }
        // no scheme: a path, a query or a fragment, as long as no colon comes before the first / ? #
        $head = preg_split( '/[\/?#]/', $url, 2 );
        if ( strpos( (string)$head[0], ':' ) !== false )
            return '';
        return $url;
    }

    /**
     * The URL schemes the site allows: content.ini [CustomTagSettings] SafeUrlSchemes[], or DEFAULT_SCHEMES.
     *
     * @return string[]
     */
    public static function siteSchemes()
    {
        $schemes = array();
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            if ( $ini->hasVariable( 'CustomTagSettings', 'SafeUrlSchemes' ) )
                $schemes = (array)$ini->variable( 'CustomTagSettings', 'SafeUrlSchemes' );
        }
        $schemes = array_values( array_filter( array_map( array( 'expCustomTagEscaper', 'lower' ), array_map( 'trim', $schemes ) ), 'strlen' ) );
        return $schemes ? $schemes : self::DEFAULT_SCHEMES;
    }
}
