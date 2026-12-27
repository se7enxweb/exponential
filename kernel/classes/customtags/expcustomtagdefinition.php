<?php
/**
 * The definition of one custom tag, as the compiled tag cache holds it (expCustomTagCompiler::compileTag()).
 * A tag without a Label in its content.ini section is not a library tag: isLibrary() is false and only its
 * name, inline flag and custom attributes are known, exactly as before the library existed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagDefinition
{
    /** @var array the compiled definition */
    protected $data;

    /** @var expCustomTagAttribute[]|null */
    protected $attributes = null;

    /**
     * @param array $data the compiled definition
     */
    public function __construct( array $data )
    {
        $this->data = $data;
    }

    /** @return string the tag id as content.ini names it */
    public function name()
    {
        return $this->data['name'];
    }

    /** @return bool whether the tag is a library tag (its section has a Label) */
    public function isLibrary()
    {
        return !empty( $this->data['library'] );
    }

    /** @return bool|string true, false or the icon of an image-like inline tag */
    public function inline()
    {
        return $this->data['inline'];
    }

    /**
     * A setting of the compiled definition.
     *
     * @param string $key label, description, family, since, icon, contains, consent, schema_type, ...
     * @param mixed $default
     * @return mixed
     */
    public function get( $key, $default = null )
    {
        return array_key_exists( $key, $this->data ) ? $this->data[$key] : $default;
    }

    /** @return string the English label (the tag id for a tag that is not a library tag) */
    public function label()
    {
        return isset( $this->data['label'] ) ? $this->data['label'] : $this->data['name'];
    }

    /** @return string the label in the current language (expCustomTagTranslations) */
    public function translatedLabel()
    {
        return isset( $this->data['label'] ) ? expCustomTagTranslations::tr( $this->data['label'], $this->data['name'] ) : $this->data['name'];
    }

    /** @return string the description in the current language, '' without one */
    public function translatedDescription()
    {
        $description = (string)$this->get( 'description', '' );
        return $description !== '' ? expCustomTagTranslations::tr( $description ) : '';
    }

    /** @return bool whether the tag may write raw HTML from its html attributes */
    public function isTrusted()
    {
        return !empty( $this->data['trusted'] );
    }

    /** @return bool whether the tag needs JavaScript in the browser (e-mail and print then use a static fallback) */
    public function isInteractive()
    {
        return !empty( $this->data['interactive'] );
    }

    /**
     * The typed attributes, by name.
     *
     * @return expCustomTagAttribute[]
     */
    public function attributes()
    {
        if ( $this->attributes === null )
        {
            $this->attributes = array();
            if ( isset( $this->data['attributes'] ) )
            {
                foreach ( $this->data['attributes'] as $name => $spec )
                {
                    $this->attributes[$name] = new expCustomTagAttribute( $name, $spec );
                    $this->attributes[$name]->tag = (string)$this->data['name'];
                }
            }
        }
        return $this->attributes;
    }

    /**
     * @param string $name
     * @return expCustomTagAttribute|null
     */
    public function attribute( $name )
    {
        $attributes = $this->attributes();
        return isset( $attributes[$name] ) ? $attributes[$name] : null;
    }

    /**
     * The attribute names a stored tag may carry: the declared ones and the stored names of attribute aliases.
     *
     * @return string[]
     */
    public function storableAttributeNames()
    {
        $names = isset( $this->data['custom_attributes'] ) ? $this->data['custom_attributes'] : array();
        if ( isset( $this->data['attributes'] ) )
            $names = array_merge( $names, array_keys( $this->data['attributes'] ) );
        if ( isset( $this->data['attribute_aliases'] ) )
            $names = array_merge( $names, array_keys( $this->data['attribute_aliases'] ) );
        return array_values( array_unique( $names ) );
    }

    /**
     * The attribute values of a stored tag by attribute name, with attribute aliases applied (a value under its
     * declared name wins over one under an alias).
     *
     * @param array $stored stored attribute name => value
     * @return array attribute name => string value
     */
    public function storedValues( array $stored )
    {
        $values = array();
        $aliases = isset( $this->data['attribute_aliases'] ) ? $this->data['attribute_aliases'] : array();
        foreach ( $stored as $name => $value )
        {
            if ( isset( $aliases[$name] ) && !array_key_exists( $aliases[$name], $stored ) )
                $values[$aliases[$name]] = (string)$value;
            else if ( !isset( $aliases[$name] ) )
                $values[$name] = (string)$value;
        }
        return $values;
    }

    /**
     * Whether a child may be placed inside this tag (Contains= and AllowedChildren[]).
     *
     * @param string $childName element name, or custom:<tag> for a custom tag
     * @param bool $childIsInline
     * @return bool
     */
    public function mayContain( $childName, $childIsInline )
    {
        $contains = isset( $this->data['contains'] ) ? $this->data['contains'] : 'any';
        if ( $contains === 'none' )
            return false;
        if ( $contains === 'text' )
            return $childName === '#text';
        if ( $contains === 'inline' && !$childIsInline && $childName !== '#text' )
            return false;
        $allowed = isset( $this->data['allowed_children'] ) ? $this->data['allowed_children'] : array();
        if ( $allowed && strpos( $childName, 'custom:' ) === 0 )
            return in_array( substr( $childName, 7 ), $allowed, true );
        return true;
    }

    /** @return array the compiled definition */
    public function toArray()
    {
        return $this->data;
    }
}
