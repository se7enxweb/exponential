<?php
/**
 * File containing the expOutlineFileHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A file (ezbinaryfile, ezmedia): "Name: <file name>" linking to its download (content/download).
 *
 * @package kernel
 */
class expOutlineFileHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $content = $attribute->content();
        if ( !is_object( $content ) || !$content->hasAttribute( 'original_filename' ) )
            return null;
        $name = (string)$content->attribute( 'original_filename' );
        if ( $name === '' )
            return null;
        $path = 'content/download/' . (int)$attribute->attribute( 'contentobject_id' ) . '/' . (int)$attribute->attribute( 'id' ) . '/file/' . rawurlencode( $name );
        return $outline->valueItem( $attribute, $name, $outline->url( $path ) );
    }
}

?>
