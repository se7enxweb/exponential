<?php
/**
 * File containing the expOutlineDateHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A date (ezdate, ezdatetime): "Name: <the date in the locale's format>" with the date as created="..." (RFC 822).
 *
 * @package kernel
 */
class expOutlineDateHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $time = (int)$attribute->attribute( 'data_int' );
        if ( $time <= 0 )
            return null;
        $item = $outline->valueItem( $attribute, $outline->formatDate( $time, (string)$attribute->attribute( 'data_type_string' ) !== 'ezdate' ) );
        if ( $item !== null )
            $item->setAttribute( 'created', expPageOutline::rfc822( $time ) );
        return $item;
    }
}

?>
