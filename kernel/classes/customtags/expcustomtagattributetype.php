<?php
/**
 * An attribute type a site or an extension adds to the custom tag library (content.ini [CustomTagSettings]
 * AttributeTypeHandlers[<type>]=<class>; a tag uses it with AttributeType[<name>]=<type>). The eleven built-in types
 * (expCustomTagAttribute::TYPES) cannot be replaced; a type name is lower case letters, digits and _.
 *
 * Every method gets the attribute (its name, required, default, min, max, options, pattern, schemes, label), so a
 * type reads the same keys as the built-in types do.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

interface expCustomTagAttributeType
{
    /**
     * What is wrong with a non-empty stored value, or null when it is fine (an empty value is checked by the kernel).
     *
     * @param expCustomTagAttribute $attribute
     * @param string $value
     * @return string|null a message, translated
     */
    public static function validate( expCustomTagAttribute $attribute, $value );

    /**
     * The typed value the templates get from a valid stored value.
     *
     * @param expCustomTagAttribute $attribute
     * @param string $value
     * @return mixed
     */
    public static function normalize( expCustomTagAttribute $attribute, $value );

    /**
     * The canonical form a valid value is stored in when it is saved.
     *
     * @param expCustomTagAttribute $attribute
     * @param string $value
     * @return string
     */
    public static function canonical( expCustomTagAttribute $attribute, $value );

    /**
     * The typed value as the templates print it, escaped for HTML.
     *
     * @param expCustomTagAttribute $attribute
     * @param mixed $typed
     * @return string
     */
    public static function printable( expCustomTagAttribute $attribute, $typed );

    /**
     * The field type of the online editor's dialog: text, number, link, select, int or checkbox.
     *
     * @return string
     */
    public static function editorType();
}
