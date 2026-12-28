<?php
/**
 * A typed attribute of a library custom tag, as content.ini declares it in the tag's section
 * (doc/eng-us/guides/custom-tags-developer.md):
 *
 *   AttributeType[<name>]=text|textarea|number|url|color|node|image|select|boolean|date|html, or a type of
 *                        [CustomTagSettings] AttributeTypeHandlers[<type>]=<class> (expCustomTagAttributeType)
 *   AttributeRequired[<name>]=true
 *   AttributeDefault[<name>]=<value>
 *   AttributeMin[<name>]=<number>        number: smallest value; text, textarea: shortest length; date: earliest
 *   AttributeMax[<name>]=<number>        number: largest value; text, textarea: longest length; date: latest
 *   AttributeOptions[<name>]=a;b;c       select: the allowed values
 *   AttributeValidation[<name>]=<regex>  text, textarea, url: a PCRE the value must match (without delimiters)
 *   AttributeSchemes[<name>]=https;http  url: the allowed schemes (the site's SafeUrlSchemes[] otherwise)
 *   AttributeLabel[<name>]=<label>       the English label (translated in the editors)
 *   AttributeOptionLabel[<name>/<value>]=<label>  select: the English label of an option (translated)
 *   AttributeExample[<name>]=<value>     the value a preview shows before one is entered; for a date also a distance
 *                        from today (+30 days); an empty one leaves an optional attribute out of the preview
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
    /** @var string one of TYPES, or a type of AttributeTypeHandlers[] */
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
    /** @var string|null the value of a preview, null for none */
    public $example = null;
    /** @var string the tag the attribute belongs to, '' for an attribute on its own */
    public $tag = '';

    /**
     * @param string $name
     * @param array $spec the compiled form (toArray())
     */
    public function __construct( $name, array $spec = array() )
    {
        $this->name = (string)$name;
        $type = isset( $spec['type'] ) ? expCustomTagEscaper::lower( trim( (string)$spec['type'] ) ) : 'text';
        $this->type = in_array( $type, self::TYPES, true ) || self::typeHandler( $type ) !== null ? $type : 'text';
        $this->required = !empty( $spec['required'] );
        $this->default = isset( $spec['default'] ) && $spec['default'] !== '' ? (string)$spec['default'] : null;
        $this->min = isset( $spec['min'] ) && is_numeric( $spec['min'] ) ? (float)$spec['min'] : null;
        $this->max = isset( $spec['max'] ) && is_numeric( $spec['max'] ) ? (float)$spec['max'] : null;
        $this->options = isset( $spec['options'] ) ? array_values( array_map( 'strval', (array)$spec['options'] ) ) : array();
        $this->pattern = isset( $spec['pattern'] ) ? (string)$spec['pattern'] : '';
        $this->schemes = isset( $spec['schemes'] ) ? array_values( array_map( array( 'expCustomTagEscaper', 'lower' ), (array)$spec['schemes'] ) ) : array();
        $this->label = isset( $spec['label'] ) && $spec['label'] !== '' ? (string)$spec['label'] : expCustomTagEscaper::upperFirst( str_replace( '_', ' ', $this->name ) );
        $this->example = isset( $spec['example'] ) ? (string)$spec['example'] : null;
        $this->optionLabels = isset( $spec['option_labels'] ) ? array_map( 'strval', (array)$spec['option_labels'] ) : array();
    }

    /**
     * The class of an attribute type that content.ini [CustomTagSettings] AttributeTypeHandlers[] adds, null for
     * a built-in type or one that is not registered.
     *
     * @param string $type
     * @return string|null
     */
    public static function typeHandler( $type )
    {
        if ( in_array( $type, self::TYPES, true ) || !preg_match( '/^[a-z][a-z0-9_]{0,31}$/', (string)$type ) || !class_exists( 'eZINI' ) )
            return null;
        $ini = eZINI::instance( 'content.ini' );
        $key = spl_object_id( $ini ) . ':' . (int)$ini->LoadedAt;
        if ( !isset( self::$handlers[$key] ) )
        {
            self::$handlers = array();
            $handlers = array();
            foreach ( $ini->hasVariable( 'CustomTagSettings', 'AttributeTypeHandlers' ) ? (array)$ini->variable( 'CustomTagSettings', 'AttributeTypeHandlers' ) : array() as $name => $class )
            {
                if ( is_string( $name ) && is_string( $class ) && class_exists( $class ) && is_subclass_of( $class, 'expCustomTagAttributeType' ) )
                    $handlers[$name] = $class;
            }
            self::$handlers[$key] = $handlers;
        }
        return isset( self::$handlers[$key][$type] ) ? self::$handlers[$key][$type] : null;
    }

    /** @var array ini key => (type => class) */
    protected static $handlers = array();

    /**
     * The label of a select option: AttributeOptionLabel[<name>/<value>], translated, else the value.
     *
     * @param string $option
     * @return string
     */
    public function optionLabel( $option )
    {
        if ( !isset( $this->optionLabels[$option] ) )
            return (string)$option;
        return expCustomTagTranslations::tr( $this->optionLabels[$option], $this->translationComment( $option ) );
    }

    /**
     * The English name of a select option, the source of its translation: AttributeOptionLabel[<name>/<value>], else the
     * value in words (left_aligned => Left aligned), as the editor's dialog shows it.
     *
     * @param string $option
     * @return string
     */
    public function optionSource( $option )
    {
        return isset( $this->optionLabels[$option] ) && $this->optionLabels[$option] !== '' ? $this->optionLabels[$option] : self::inWords( $option );
    }

    /**
     * A value or a color token in words: left_aligned => Left aligned (as expCustomTagEditorCatalog::humanize()).
     *
     * @param string $value
     * @return string
     */
    public static function inWords( $value )
    {
        return ucfirst( strtolower( trim( str_replace( array( '_', '-' ), ' ', (string)$value ) ) ) );
    }

    /** @return string the label in the current language (expCustomTagTranslations) */
    public function translatedLabel()
    {
        return expCustomTagTranslations::tr( $this->label, $this->translationComment() );
    }

    /**
     * The place of the attribute's label, or of one option's, as a translation's <comment> names it.
     *
     * @param string|null $option
     * @return string|null <tag>/<attribute>[/<option>], null for an attribute on its own
     */
    public function translationComment( $option = null )
    {
        return $this->tag === '' ? null : $this->tag . '/' . $this->name . ( $option === null ? '' : '/' . $option );
    }

    /** @var array option => English label */
    public $optionLabels = array();

    /**
     * The compiled form, as the compiled cache stores it.
     *
     * @return array
     */
    public function toArray()
    {
        return array( 'type' => $this->type, 'required' => $this->required, 'default' => $this->default,
                      'min' => $this->min, 'max' => $this->max, 'options' => $this->options, 'pattern' => $this->pattern,
                      'schemes' => $this->schemes, 'label' => $this->label, 'option_labels' => $this->optionLabels )
             + ( $this->example === null ? array() : array( 'example' => $this->example ) );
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

        $handler = self::typeHandler( $this->type );
        if ( $handler !== null )
            return call_user_func( array( $handler, 'validate' ), $this, $value );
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
                return in_array( expCustomTagEscaper::lower( trim( $value ) ), array( 'true', 'false', '1', '0', 'yes', 'no', 'on', 'off' ), true )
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
     * date: array( 'iso' => 'YYYY-MM-DD', 'timestamp' => int ), the timestamp being the start of that day in the site's
     * time zone, so the l10n and datetime operators of a template print the day that was entered.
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
        $handler = self::typeHandler( $this->type );
        if ( $handler !== null )
            return call_user_func( array( $handler, 'normalize' ), $this, $value );
        switch ( $this->type )
        {
            case 'number':
                $number = trim( $value );
                return preg_match( '/^-?[0-9]+$/', $number ) ? (int)$number : (float)$number;
            case 'boolean':
                return in_array( expCustomTagEscaper::lower( trim( $value ) ), array( 'true', '1', 'yes', 'on' ), true );
            case 'node':
            case 'image':
                return (int)trim( $value );
            case 'date':
                list( $year, $month, $day ) = array_map( 'intval', explode( '-', trim( $value ) ) );
                return array( 'iso' => trim( $value ), 'timestamp' => mktime( 0, 0, 0, $month, $day, $year ) );
            case 'url':
                return expCustomTagEscaper::safeUrl( $value, $this->schemes ? $this->schemes : null );
            default:
                return $value;
        }
    }

    /**
     * The canonical form a valid value is stored in: true/false, a plain number, YYYY-MM-DD; any other value, and
     * an invalid one, as given. Stored texts keep their form; every older form is still read (normalize()).
     *
     * @param string $value
     * @return string
     */
    public function canonical( $value )
    {
        $value = (string)$value;
        if ( trim( $value ) === '' || $this->validate( $value ) !== null )
            return $value;
        $handler = self::typeHandler( $this->type );
        if ( $handler !== null )
            return (string)call_user_func( array( $handler, 'canonical' ), $this, $value );
        switch ( $this->type )
        {
            case 'boolean':
                return $this->normalize( $value ) ? 'true' : 'false';
            case 'number':
                $number = $this->normalize( $value );
                return is_int( $number ) ? (string)$number : self::number( $number );
            case 'node':
            case 'image':
                return (string)(int)trim( $value );
            case 'date':
                return gmdate( 'Y-m-d', self::dateTimestamp( $value ) );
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
        $handler = self::typeHandler( $this->type );
        if ( $handler !== null )
            return (string)call_user_func( array( $handler, 'printable' ), $this, $typed );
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
        $handler = self::typeHandler( $this->type );
        if ( $handler !== null )
            return (string)call_user_func( array( $handler, 'editorType' ) );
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
     * @return int|null the UTC timestamp of midnight, for comparing with min and max; null when not a real date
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
