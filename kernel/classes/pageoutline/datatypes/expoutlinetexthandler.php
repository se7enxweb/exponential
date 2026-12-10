<?php
/**
 * File containing the expOutlineTextHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Text (ezstring, eztext, ezisbn, ezidentifier): "Name: text"; a text of several paragraphs is a node named after
 * the attribute with one item per paragraph.
 *
 * @package kernel
 */
class expOutlineTextHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $text = (string)$attribute->toString();
        $paragraphs = array();
        foreach ( preg_split( '/\R\s*\R/u', trim( $text ) ) as $paragraph )
        {
            $paragraph = expNodeContentOutline::normalize( $paragraph );
            if ( $paragraph !== '' )
                $paragraphs[] = $paragraph;
        }
        if ( count( $paragraphs ) <= 1 )
            return $outline->valueItem( $attribute, $text );
        $items = array();
        foreach ( $paragraphs as $paragraph )
            $items[] = $outline->element( $paragraph );
        return $outline->listItem( $attribute, $items );
    }
}

?>
