<?php
/**
 * File containing the expOutlineImageHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * An image (ezimage): "Name: <its alternative text, or its file name>" linking to the image in the alias
 * layout.ini [OutlineDatatypes] ImageAlias (default reference).
 *
 * @package kernel
 */
class expOutlineImageHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $alias = (string)$outline->setting( 'image_alias' );
        $image = $outline->image( $attribute, $alias !== '' ? $alias : 'reference' );
        if ( $image === null )
            return null;
        $label = $image['alt'] !== '' ? $image['alt'] : preg_replace( '/^Image: /', '', expPageOutline::imageLabel( $image['url'] ) );
        return $outline->valueItem( $attribute, $label, $image['url'] );
    }
}

?>
