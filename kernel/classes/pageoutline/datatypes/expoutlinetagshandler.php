<?php
/**
 * File containing the expOutlineTagsHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Tags (eztags): a node named after the attribute with each tag as a link to its page (/tags/view/...), in the
 * language shown.
 *
 * @package kernel
 */
class expOutlineTagsHandler extends expOutlineDatatypeHandler
{
    public function outline( $attribute, expNodeContentOutline $outline )
    {
        $content = $attribute->content();
        if ( !is_object( $content ) || !method_exists( $content, 'tags' ) )
            return null;
        $items = array();
        $seen = array();
        foreach ( $content->tags() as $tag )
        {
            $keyword = expNodeContentOutline::normalize( method_exists( $tag, 'getKeyword' ) ? $tag->getKeyword() : $tag->attribute( 'keyword' ) );
            if ( $keyword === '' || isset( $seen[$keyword] ) )
                continue;
            $seen[$keyword] = true;
            $url = method_exists( $tag, 'getUrl' ) ? (string)$tag->getUrl() : '';
            $items[] = $outline->element( $keyword, $url !== '' ? $outline->url( $url ) : '' );
        }
        return $outline->listItem( $attribute, $items );
    }
}

?>
