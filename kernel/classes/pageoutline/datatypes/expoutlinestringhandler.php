<?php
/**
 * File containing the expOutlineStringHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Any other datatype: "Name: <its string>", the datatype's toString() (or metaData()) when that is plain words. A
 * string that is an XML document of fields (<MetaData><title>...</title>...</MetaData>) is a node named after the
 * attribute with "field: value" for each field that has a value. Left out: other markup, serialized data, a list in
 * the export format (|#), a string longer than a few lines, and a document whose fields are all empty.
 *
 * @package kernel
 */
class expOutlineStringHandler extends expOutlineDatatypeHandler
{
    /** The longest string shown */
    const MAX_LENGTH = 1000;

    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $text = $attribute->toString();
        if ( is_string( $text ) && strpos( ltrim( $text ), '<' ) === 0 )
            return $outline->listItem( $attribute, self::fields( $text, $outline ) );
        if ( !is_scalar( $text ) || !self::isPlain( (string)$text ) )
        {
            $text = $attribute->metaData();
            if ( !is_scalar( $text ) || !self::isPlain( (string)$text ) )
                return null;
        }
        return $outline->valueItem( $attribute, (string)$text );
    }

    /**
     * The fields of an XML document of fields: one "name: value" node for each element without element children
     * whose text is plain words.
     *
     * @param string                $xml
     * @param expNodeContentOutline $outline
     * @return DOMElement[]
     */
    public static function fields( $xml, expNodeContentOutline $outline )
    {
        $document = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $loaded = $document->loadXML( $xml, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( !$loaded || !$document->documentElement )
            return array();
        $items = array();
        foreach ( $document->documentElement->getElementsByTagName( '*' ) as $element )
        {
            foreach ( $element->childNodes as $child )
            {
                if ( $child instanceof DOMElement )
                    continue 2;
            }
            $value = expNodeContentOutline::normalize( $element->textContent );
            if ( $value !== '' && self::isPlain( $value ) )
                $items[] = $outline->element( str_replace( '_', ' ', $element->localName ) . ': ' . $value );
        }
        return $items;
    }

    /**
     * Whether a string is words a reader can read as they are.
     *
     * @param string $text
     * @return bool
     */
    public static function isPlain( $text )
    {
        $text = trim( $text );
        if ( $text === '' || strlen( $text ) > self::MAX_LENGTH )
            return false;
        if ( $text[0] === '<' || strpos( $text, '|#' ) !== false || strpos( $text, '&' . '#' ) !== false )
            return false;
        if ( preg_match( '/^(a|O|s|i|b|d):\d*[:;]/', $text ) || preg_match( '/<\/?[a-z][^>]*>/i', $text ) )
            return false;
        return !preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text );
    }
}

?>
