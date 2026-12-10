<?php
/**
 * File containing the expOutlineUrlHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A link (ezurl): "Name: <its text, else its address>" linking to the address.
 *
 * @package kernel
 */
class expOutlineUrlHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $url = trim( (string)$attribute->content() );
        if ( $url === '' )
            return null;
        $text = expNodeContentOutline::normalize( $attribute->attribute( 'data_text' ) );
        return $outline->valueItem( $attribute, $text !== '' ? $text : $url, $outline->url( $url ) );
    }
}

?>
