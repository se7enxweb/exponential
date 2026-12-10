<?php
/**
 * File containing the expOutlineKeywordHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Keywords (ezkeyword): a node named after the attribute with one item per keyword.
 *
 * @package kernel
 */
class expOutlineKeywordHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $items = array();
        $seen = array();
        foreach ( explode( ',', (string)$attribute->toString() ) as $keyword )
        {
            $keyword = expNodeContentOutline::normalize( $keyword );
            if ( $keyword === '' || isset( $seen[$keyword] ) )
                continue;
            $seen[$keyword] = true;
            $items[] = $outline->element( $keyword );
        }
        return $outline->listItem( $attribute, $items );
    }
}

?>
