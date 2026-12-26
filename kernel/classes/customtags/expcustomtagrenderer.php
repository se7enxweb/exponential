<?php
/**
 * Prepares a library custom tag for its template (called by eZXHTMLXMLOutput::initHandlerCustom()).
 *
 * A tag that is not a library tag is left alone: prepare() returns null and the output handler renders it exactly
 * as before. For a library tag (or a stored alias of one) prepare() chooses the template for the output context and
 * gives the template one variable, $customtag:
 *
 *   name, tag         the stored name and the tag it stands for (they differ for an alias)
 *   alias             whether the stored name is an alias
 *   label, family     from the definition
 *   context           web, email, print, feed or api
 *   attr.<name>       each attribute escaped for HTML (escaped by default; raw only for an html attribute of a
 *                     trusted tag)
 *   value.<name>      each attribute's typed value (bool, int, ...) for conditions, never to be printed raw
 *   errors            what is wrong with the stored values (shown as the defaults, never rewritten)
 *   id                an id unique in the text, for aria-controls and the like
 *   assets            the <link>/<script> elements of the tag (web only, once per text)
 *   jsonld            a schema.org JSON-LD <script> element when the tag declares SchemaType (web only)
 *   consent           the consent facade (expCustomTagConsent::facade()) of a third-party tag, or false
 *
 * Templates: content/datatype/view/ezxmltags/<tag>.tpl; for a context the tag lists in Outputs[],
 * ezxmltags/<context>/<tag>.tpl; for an interactive tag in email or print without one, the shared
 * ezxmltags/customtag/fallback.tpl.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagRenderer
{
    /**
     * The init handler result for a custom element, null when the tag is not a library tag.
     *
     * @param string $name the stored tag name
     * @param array $attributes the element's attributes as the output handler read them (custom:<name> => value)
     * @param DOMElement|null $element
     * @param array $state per text: 'emitted' (assets linked), 'count' (ids handed out); updated
     * @param expCustomTagRegistry|null $registry
     * @param string|null $context
     * @return array|null
     */
    public static function prepare( $name, array $attributes, $element, array &$state, $registry = null, $context = null )
    {
        $registry = $registry instanceof expCustomTagRegistry ? $registry : expCustomTagRegistry::instance();
        $definition = $registry->definition( $name );
        $alias = false;
        if ( !$definition )
        {
            $canonical = $registry->aliasTarget( $name );
            $definition = $canonical === null ? null : $registry->definition( $canonical );
            $alias = (bool)$definition;
        }
        if ( !$definition || !$definition->isLibrary() )
            return null;

        $context = $context === null ? expCustomTagContext::current() : $context;
        $tag = $definition->name();

        $stored = array();
        foreach ( $attributes as $attributeName => $value )
        {
            if ( strpos( $attributeName, 'custom:' ) === 0 )
                $stored[substr( $attributeName, 7 )] = $value;
        }
        $values = $definition->storedValues( $stored );
        $printable = array();
        $typedValues = array();
        $errors = array();
        foreach ( $definition->attributes() as $attributeName => $attribute )
        {
            $value = isset( $values[$attributeName] ) ? $values[$attributeName] : null;
            $error = $attribute->validate( $value );
            if ( $error !== null )
                $errors[] = $error;
            $typed = $attribute->normalize( $value );
            $typedValues[$attributeName] = $typed;
            $printable[$attributeName] = $attribute->printable( $typed, $definition->isTrusted() );
        }
        if ( $errors && class_exists( 'eZDebug' ) )
            eZDebug::writeNotice( "Custom tag '$name': " . implode( ' ', $errors ), __METHOD__ );

        if ( !isset( $state['count'] ) )
            $state['count'] = 0;
        if ( !isset( $state['emitted'] ) )
            $state['emitted'] = array();
        $state['count']++;

        $consent = false;
        $facade = null;
        if ( $definition->get( 'consent' ) !== '' )
        {
            $facade = expCustomTagConsent::facade( $definition->get( 'consent' ), $typedValues );
            if ( $facade )
            {
                $consent = array();
                foreach ( $facade as $key => $value )
                    $consent[$key] = expCustomTagEscaper::html( $value );
            }
            // the facade's texts, translated here so the shared template carries none of its own
            $consent = expCustomTagConsent::texts( $consent, $facade ? (string)$facade['provider_name'] : '' );
        }

        $customtag = array(
            'name' => expCustomTagEscaper::html( $name ),
            'tag' => $tag,
            'alias' => $alias,
            'label' => expCustomTagEscaper::html( $definition->translatedLabel() ),
            'family' => $definition->get( 'family', '' ),
            'context' => $context,
            'attr' => $printable,
            'value' => $typedValues,
            'errors' => $errors,
            'id' => 'exp-tag-' . $tag . '-' . $state['count'],
            'assets' => expCustomTagAssets::html( $definition, $context, $state['emitted'] ),
            'jsonld' => $context === 'web' ? self::jsonLd( $definition, $typedValues, $element, $consent ? $facade : null ) : '',
            'consent' => $consent,
            'consent_unavailable' => $definition->get( 'consent' ) !== '' ? expCustomTagConsent::text( 'This content cannot be shown.' ) : '',
            'interactive' => $definition->isInteractive(),
            'data' => self::withCurrent( $element, $state, function () use ( $definition, $typedValues, $context ) { return self::providedData( $definition, $typedValues, $context ); } ),
        );

        if ( $context !== 'web' && in_array( $context, $definition->get( 'outputs', array() ), true ) )
            $template = $context . '/' . $tag;
        else if ( expCustomTagContext::isStatic( $context ) && $definition->isInteractive() )
            $template = 'customtag/fallback';
        else
            $template = $tag;

        return array( 'template_name' => $template, 'tpl_vars' => array( 'customtag' => $customtag ) );
    }

    /** @var array|null the element and attribute id of the tag a data provider is called for */
    protected static $current = null;

    /**
     * Runs a data provider with the tag's element and the id of its content object attribute available through
     * currentElement() and currentAttributeID() (expCustomTagHeadings reads the text's headings that way).
     *
     * @param DOMElement|null $element
     * @param array $state the render state (attribute_id set by eZXHTMLXMLOutput)
     * @param callable $call
     * @return mixed
     */
    protected static function withCurrent( $element, array $state, $call )
    {
        $previous = self::$current;
        self::$current = array( 'element' => $element, 'attribute_id' => isset( $state['attribute_id'] ) ? (int)$state['attribute_id'] : 0 );
        try
        {
            return $call();
        }
        finally
        {
            self::$current = $previous;
        }
    }

    /** @return DOMElement|null the <custom> element a data provider is called for */
    public static function currentElement()
    {
        return self::$current !== null ? self::$current['element'] : null;
    }

    /** @return int the id of the content object attribute of the text being rendered, 0 when not known */
    public static function currentAttributeID()
    {
        return self::$current !== null ? self::$current['attribute_id'] : 0;
    }

    /**
     * The data of the tag's DataProvider= class (expCustomTagDataProvider), an empty array without one.
     *
     * @param expCustomTagDefinition $definition
     * @param array $values
     * @param string $context
     * @return array
     */
    public static function providedData( expCustomTagDefinition $definition, array $values, $context )
    {
        $class = (string)$definition->get( 'data_provider', '' );
        if ( $class === '' )
            return array();
        if ( !class_exists( $class ) || !is_subclass_of( $class, 'expCustomTagDataProvider' ) )
        {
            if ( class_exists( 'eZDebug' ) )
                eZDebug::writeWarning( "Custom tag '" . $definition->name() . "': DataProvider $class is not an expCustomTagDataProvider", __METHOD__ );
            return array();
        }
        $data = call_user_func( array( $class, 'provide' ), $definition, $values, $context );
        return is_array( $data ) ? $data : array();
    }

    /**
     * The schema.org JSON-LD element of a tag: SchemaType= and SchemaProperty[<property>]=<source>, where a source
     * is an attribute name, @content (the tag's text), or @link / @frame of a consent facade.
     *
     * @param expCustomTagDefinition $definition
     * @param array $values typed attribute values
     * @param DOMElement|null $element
     * @param array|null $facade
     * @return string '' when the tag declares no type or no property has a value
     */
    public static function jsonLd( expCustomTagDefinition $definition, array $values, $element = null, $facade = null )
    {
        $type = $definition->get( 'schema_type', '' );
        if ( $type === '' )
            return '';
        $data = array( '@context' => 'https://schema.org', '@type' => $type );
        foreach ( $definition->get( 'schema_properties', array() ) as $property => $source )
        {
            $value = null;
            if ( $source === '@content' )
                $value = $element instanceof DOMElement ? expCustomTagEscaper::text( $element->textContent ) : null;
            else if ( $source === '@link' || $source === '@frame' )
                $value = $facade ? $facade[substr( $source, 1 )] : null;
            else if ( array_key_exists( $source, $values ) )
            {
                $value = $values[$source];
                if ( is_array( $value ) && isset( $value['iso'] ) )
                    $value = $value['iso'];
                else if ( is_string( $value ) )
                    $value = expCustomTagEscaper::text( $value );
            }
            if ( $value !== null && $value !== '' && $value !== false )
                $data[$property] = $value;
        }
        if ( count( $data ) === 2 )
            return '';
        return '<script type="application/ld+json">' . expCustomTagEscaper::json( $data ) . '</script>';
    }
}
