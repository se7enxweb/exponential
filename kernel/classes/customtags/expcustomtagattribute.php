<?php
/**
 * A typed attribute of a library custom tag, as content.ini declares it in the tag's section
 * (doc/eng-us/guides/custom-tags-developer.md):
 *
 *   AttributeType[<name>]=text|textarea|number|url|color|node|image|select|boolean|date|html
 *   AttributeRequired[<name>]=true
 *   AttributeDefault[<name>]=<value>
 *   AttributeMin[<name>]=<number>        number: smallest value; text, textarea: shortest length; date: earliest
 *   AttributeMax[<name>]=<number>        number: largest value; text, textarea: longest length; date: latest
 *   AttributeOptions[<name>]=a;b;c       select: the allowed values
 *   AttributeValidation[<name>]=<regex>  text, textarea, url: a PCRE the value must match (without delimiters)
 *   AttributeSchemes[<name>]=https;http  url: the allowed schemes (the site's SafeUrlSchemes[] otherwise)
 *   AttributeLabel[<name>]=<label>       the English label (translated in the editors)
 *
 * validate() says what is wrong with a stored value, normalize() turns it into the typed value the templates get.
 * A stored value is never changed: an invalid value is shown as the attribute's default.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagAttribute
{
    /** The attribute types */
    const TYPES = array( 'text', 'textarea', 'number', 'url', 'color', 'node', 'image', 'select', 'boolean', 'date', 'html' );

    /** The color tokens when content.ini [CustomTagSettings] ColorTokens[] is empty */
    const DEFAULT_COLOR_TOKENS = array( 'accent', 'neutral', 'info', 'success', 'warning', 'danger' );

    /** @var string */
    public $name;
    /** @var string one of TYPES */
    public $type = 'text';
    /** @var bool */
    public $required = false;
    /** @var string|null the stored form of the default, null for none */
    public $default = null;
    /** @var float|null */
    public $min = null;
    /** @var float|null */
    public $max = null;
    /** @var string[] select options */
    public $options = array();
    /** @var string a PCRE without delimiters, '' for none */
    public $pattern = '';
    /** @var string[] url schemes, empty for the site's */
    public $schemes = array();
    /** @var string */
    public $label = '';

    /**
     * @param string $name
     * @param array $spec the compiled form (toArray())
     */
    public function __construct( $name, array $spec = array() )
    {
        $this->name = (string)$name;
        $type = isset( $spec['type'] ) ? strtolower( trim( (string)$spec['type'] ) ) : 'text';
        $this->type = in_array( $type, self::TYPES, true ) ? $type : 'text';
        $this->required = !empty( $spec['required'] );
        $this->default = isset( $spec['default'] ) && $spec['default'] !== '' ? (string)$spec['default'] : null;
        $this->min = isset( $spec['min'] ) && is_numeric( $spec['min'] ) ? (float)$spec['min'] : null;
        $this->max = isset( $spec['max'] ) && is_numeric( $spec['max'] ) ? (float)$spec['max'] : null;
        $this->options = isset( $spec['options'] ) ? array_values( array_map( 'strval', (array)$spec['options'] ) ) : array();
        $this->pattern = isset( $spec['pattern'] ) ? (string)$spec['pattern'] : '';
        $this->schemes = isset( $spec['schemes'] ) ? array_values( array_map( 'strtolower', (array)$spec['schemes'] ) ) : array();
        $this->label = isset( $spec['label'] ) && $spec['label'] !== '' ? (string)$spec['label'] : ucfirst( str_replace( '_', ' ', $this->name ) );
    }

    /**
     * The compiled form, as the compiled cache stores it.
     *
     * @return array
     */
    public function toArray()
    {
        return array( 'type' => $this->type, 'required' => $this->required, 'default' => $this->default,
                      'min' => $this->min, 'max' => $this->max, 'options' => $this->options, 'pattern' => $this->pattern,
                      'schemes' => $this->schemes, 'label' => $this->label );
    }

    /**
     * What is wrong with a stored value, or null when it is fine. An empty value is fine unless required.
     *
     * @param string|null $value the stored value, null when the attribute is missing
     * @return string|null an English message
     */
    /**
     * A problem in words, translated (context kernel/classes/customtags).
     *
     * @param string $text with %name, and %value when given
     * @param array $values
     * @return string
     */
    protected function message( $text, array $values = array() )
    {
        $values['%name'] = $this->name;
        return class_exists( 'ezpI18n' ) ? ezpI18n::tr( 'kernel/classes/customtags', $text, null, $values ) : strtr( $text, $values );
    }

    public function validate( $value )
    {
        $value = $value === null ? '' : (string)$value;
        if ( trim( $value ) === '' )
            return $this->required && $this->default === null ? $this->message( "The attribute '%name' is required." ) : null;

        switch ( $this->type )
        {
            case 'number':
                if ( !is_numeric( trim( $value ) ) )
                    return $this->message( "The attribute '%name' must be a number." );
                $number = (float)trim( $value );
                if ( $this->min !== null && $number < $this->min )
                    return $this->message( "The attribute '%name' must be at least %value.", array( '%value' => self::number( $this->min ) ) );
                if ( $this->max !== null && $number > $this->max )
                    return $this->message( "The attribute '%name' must be at most %value.", array( '%value' => self::number( $this->max ) ) );
                return null;
            case 'boolean':
                return in_array( strtolower( trim( $value ) ), array( 'true', 'false', '1', '0', 'yes', 'no', 'on', 'off' ), true )
                    ? null : $this->message( "The attribute '%name' must be true or false." );
            case 'select':
                return in_array( $value, $this->options, true ) ? null
                    : $this->message( "The attribute '%name' must be one of: %value.", array( '%value' => implode( ', ', $this->options ) ) );
            case 'color':
                return in_array( $value, self::colorTokens(), true ) ? null
                    : $this->message( "The attribute '%name' must be a color token: %value.", array( '%value' => implode( ', ', self::colorTokens() ) ) );
            case 'node':
            case 'image':
                return preg_match( '/^[1-9][0-9]{0,18}$/', trim( $value ) ) ? null
                    : $this->message( "The attribute '%name' must be a node id." );
            case 'date':
                $time = self::dateTimestamp( $value );
                if ( $time === null )
                    return $this->message( "The attribute '%name' must be a date (YYYY-MM-DD)." );
                if ( $this->min !== null && $time < $this->min )
                    return $this->message( "The attribute '%name' is earlier than allowed." );
                if ( $this->max !== null && $time > $this->max )
                    return $this->message( "The attribute '%name' is later than allowed." );
                return null;
            case 'url':
                if ( expCustomTagEscaper::safeUrl( $value, $this->schemes ? $this->schemes : null ) === '' )
                    return $this->message( "The attribute '%name' is not an allowed address." );
                return $this->patternMessage( $value );
            case 'html':
                return null;
            case 'text':
            case 'textarea':
            default:
                $length = function_exists( 'mb_strlen' ) ? mb_strlen( $value, 'UTF-8' ) : strlen( $value );
                if ( $this->min !== null && $length < $this->min )
                    return $this->message( "The attribute '%name' must be at least %value characters long.", array( '%value' => self::number( $this->min ) ) );
                if ( $this->max !== null && $length > $this->max )
                    return $this->message( "The attribute '%name' must be at most %value characters long.", array( '%value' => self::number( $this->max ) ) );
                return $this->patternMessage( $value );
        }
    }

    /**
     * The typed value of a stored value: the default when it is empty or invalid, null when there is none.
     * text, textarea, url, html, select, color: string; number: int or float; boolean: bool; node, image: int;
     * date: array( 'iso' => 'YYYY-MM-DD', 'timestamp' => int ).
     *
     * @param string|null $value
     * @return mixed
     */
    public function normalize( $value )
    {
        $value = $value === null ? '' : (string)$value;
        if ( trim( $value ) === '' || $this->validate( $value ) !== null )
        {
            if ( $this->default === null || $this->validate( $this->default ) !== null )
                return $this->type === 'boolean' ? false : null;
            $value = $this->default;
        }
        switch ( $this->type )
        {
            case 'number':
                $number = trim( $value );
                return preg_match( '/^-?[0-9]+$/', $number ) ? (int)$number : (float)$number;
            case 'boolean':
                return in_array( strtolower( trim( $value ) ), array( 'true', '1', 'yes', 'on' ), true );
            case 'node':
            case 'image':
                return (int)trim( $value );
            case 'date':
                $time = self::dateTimestamp( $value );
                return array( 'iso' => gmdate( 'Y-m-d', $time ), 'timestamp' => $time );
            case 'url':
                return expCustomTagEscaper::safeUrl( $value, $this->schemes ? $this->schemes : null );
            default:
                return $value;
        }
    }

    /**
     * The value as the templates print it, escaped for HTML: '' for null, 1 or '' for a boolean, the ISO date.
     *
     * @param mixed $typed normalize()'s result
     * @param bool $trusted whether the tag is trusted (an html attribute is then given raw)
     * @return string
     */
    public function printable( $typed, $trusted = false )
    {
        if ( $typed === null )
            return '';
        if ( $this->type === 'html' )
            return $trusted ? (string)$typed : expCustomTagEscaper::html( $typed );
        if ( $this->type === 'date' )
            return expCustomTagEscaper::html( $typed['iso'] );
        if ( $this->type === 'color' )
            return expCustomTagEscaper::cssIdentifier( $typed );
        return expCustomTagEscaper::html( $typed );
    }

    /**
     * The type an editor dialog uses (ezoe_attributes.ini Type) for this attribute.
     *
     * @return string
     */
    public function editorType()
    {
        $map = array( 'text' => 'text', 'textarea' => 'text', 'number' => 'number', 'url' => 'link', 'color' => 'select',
                      'node' => 'int', 'image' => 'int', 'select' => 'select', 'boolean' => 'checkbox', 'date' => 'text',
                      'html' => 'text' );
        return $map[$this->type];
    }

    /**
     * The design color tokens a color attribute may name: content.ini [CustomTagSettings] ColorTokens[].
     *
     * @return string[]
     */
    public static function colorTokens()
    {
        $tokens = array();
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'content.ini' );
            if ( $ini->hasVariable( 'CustomTagSettings', 'ColorTokens' ) )
                $tokens = (array)$ini->variable( 'CustomTagSettings', 'ColorTokens' );
        }
        $tokens = array_values( array_filter( array_map( 'expCustomTagEscaper::cssIdentifier', $tokens ), 'strlen' ) );
        return $tokens ? $tokens : self::DEFAULT_COLOR_TOKENS;
    }

    /**
     * @param string $value YYYY-MM-DD
     * @return int|null the UTC timestamp of midnight, null when not a real date
     */
    public static function dateTimestamp( $value )
    {
        if ( !preg_match( '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', trim( (string)$value ), $m ) )
            return null;
        if ( !checkdate( (int)$m[2], (int)$m[3], (int)$m[1] ) )
            return null;
        return gmmktime( 0, 0, 0, (int)$m[2], (int)$m[3], (int)$m[1] );
    }

    /**
     * @param string $value
     * @return string|null
     */
    protected function patternMessage( $value )
    {
        if ( $this->pattern === '' )
            return null;
        $regex = '~' . str_replace( '~', '\~', $this->pattern ) . '~u';
        $result = @preg_match( $regex, $value );
        if ( $result === false )
            return $this->message( "The attribute '%name' has a validation pattern that is not valid." );
        return $result ? null : $this->message( "The attribute '%name' has the wrong format." );
    }

    /**
     * @param float $number
     * @return string
     */
    protected static function number( $number )
    {
        return floor( $number ) == $number ? (string)(int)$number : (string)$number;
    }
}
