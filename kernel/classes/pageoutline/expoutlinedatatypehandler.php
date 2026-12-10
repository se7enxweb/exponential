<?php
/**
 * File containing the expOutlineDatatypeHandler class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * What an attribute of a datatype becomes in a node's outline (expNodeContentOutline): one outline node, named after
 * the attribute, with its value ("Price: 12.50"), or with items under it (the tags, the related pages, the headings
 * and paragraphs of a rich text). Return null to leave the attribute out.
 *
 * A handler per datatype is set in layout.ini:
 *
 *   [OutlineDatatypes]
 *   Handler[mydatatype]=myOutlineHandler
 *
 * and is a class with a public constructor without arguments:
 *
 *   class myOutlineHandler extends expOutlineDatatypeHandler
 *   {
 *       public function outline( $attribute, expNodeContentOutline $outline )
 *       {
 *           return $outline->valueItem( $attribute, $attribute->attribute( 'data_text' ) );
 *       }
 *   }
 *
 * The outline is written for the current user: a handler that shows other content (a related object) asks
 * $outline->readableObjectNode() and the like, which leave out what the user may not read. Empty attributes never
 * reach a handler (hasContent()).
 *
 * Guide: doc/eng-us/guides/layout-sets.md, "The content of a node"
 *
 * @package kernel
 */
abstract class expOutlineDatatypeHandler
{
    /**
     * @param eZContentObjectAttribute $attribute
     * @param expNodeContentOutline    $outline what the node is written with (element(), valueItem(), url() ...)
     * @return DOMElement|null
     */
    abstract public function outline( $attribute, expNodeContentOutline $outline );
}

?>
