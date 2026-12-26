<?php
/**
 * Template data of a library custom tag (content.ini DataProvider=<class> in the tag's section): what a tag shows
 * beyond its own attributes, such as the name of the node a node attribute names. The kernel calls it when the tag
 * is rendered; the result is $customtag.data in the tag's templates (printed with |wash, as any template data).
 *
 * A provider fetches only what the current user may read (eZContentObjectTreeNode::fetch() with its access check,
 * fetch functions with their limitations) and returns plain data, never markup. Its result is part of the rendered
 * text and so cached with it by the view cache.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expCustomTagDataProvider
{
    /**
     * @param expCustomTagDefinition $definition
     * @param array $values attribute name => typed value
     * @param string $context the output: web, email, print, feed or api
     * @return array name => value
     */
    public static function provide( expCustomTagDefinition $definition, array $values, $context );
}
