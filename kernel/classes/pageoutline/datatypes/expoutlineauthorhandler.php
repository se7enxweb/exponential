<?php
/**
 * File containing the expOutlineAuthorHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Authors (ezauthor): their names, never their e-mail addresses. One author: "Name: <author>"; more: a node named
 * after the attribute with one item per author.
 *
 * @package kernel
 */
class expOutlineAuthorHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $content = $attribute->content();
        if ( !is_object( $content ) || !$content->hasAttribute( 'author_list' ) )
            return null;
        $names = array();
        foreach ( (array)$content->attribute( 'author_list' ) as $author )
        {
            $name = expNodeContentOutline::normalize( is_array( $author ) && isset( $author['name'] ) ? $author['name'] : '' );
            if ( $name !== '' )
                $names[] = $name;
        }
        if ( count( $names ) === 1 )
            return $outline->valueItem( $attribute, $names[0] );
        $items = array();
        foreach ( $names as $name )
            $items[] = $outline->element( $name );
        return $outline->listItem( $attribute, $items );
    }
}

?>
