<?php
/**
 * Compiles the custom tag definitions of content.ini into the compiled tag cache (doc/eng-us/features/6.0/custom-tag-library.md).
 *
 * content.ini stays the only source: [CustomTagSettings] AvailableCustomTags[] names the tags, each tag's own section
 * holds its definition. The compiler reads them once, after content.ini changed, and writes:
 *
 *   index.php        settings, alias map, the library tags the site offers, counts, the shard count
 *   shard-<n>.php    the definitions of the tags whose name hashes to shard n (crc32 % shards)
 *
 * A request then reads the index and only the shards of the tags it renders or offers, never all definitions.
 *
 * A tag is a library tag when its section has a Label; a tag without one keeps working exactly as before (its
 * definition is compiled with library => false and nothing about its output changes).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagCompiler
{
    /** Bumped when the compiled structure changes, so an old cache is not read */
    const REVISION = 2;

    /** Attributes of the <custom> element itself (align, class): never typed attributes of a library tag */
    const RESERVED_ATTRIBUTES = array( 'align', 'class' );

    /** At most this many tags go to one shard; the shard count is a power of two up to MAX_SHARDS */
    const TAGS_PER_SHARD = 128;
    const MAX_SHARDS = 1024;

    /** What a tag may contain (Contains=) */
    const CONTAINS = array( 'any', 'block', 'inline', 'text', 'none' );

    /** The output contexts (Outputs[] lists those with a template of their own) */
    const CONTEXTS = array( 'web', 'email', 'print', 'feed', 'api' );

    /**
     * Compiles the settings into the cache structure.
     *
     * @param array $blocks the settings as section => (name => value), e.g. eZINI::groups() of content.ini
     * @return array array( 'index' => array, 'shards' => array( n => array( name => definition ) ) )
     */
    public static function compile( array $blocks )
    {
        $settings = isset( $blocks['CustomTagSettings'] ) && is_array( $blocks['CustomTagSettings'] ) ? $blocks['CustomTagSettings'] : array();
        $available = self::stringList( isset( $settings['AvailableCustomTags'] ) ? $settings['AvailableCustomTags'] : array() );
        $inline = isset( $settings['IsInline'] ) && is_array( $settings['IsInline'] ) ? $settings['IsInline'] : array();

        $definitions = array();
        $aliases = array();
        $library = array();
        $defaultSet = array();
        foreach ( $available as $name )
        {
            $section = isset( $blocks[$name] ) && is_array( $blocks[$name] ) ? $blocks[$name] : array();
            $definition = self::compileTag( $name, $section, isset( $inline[$name] ) ? $inline[$name] : null );
            $definitions[$name] = $definition;
            if ( !$definition['library'] )
                continue;
            $library[] = $name;
            if ( $definition['in_default_set'] )
                $defaultSet[] = $name;
            foreach ( $definition['aliases'] as $alias )
            {
                // an alias never hides a tag of that name the site defines itself
                if ( !isset( $aliases[$alias] ) && $alias !== $name )
                    $aliases[$alias] = $name;
            }
        }
        foreach ( array_keys( $aliases ) as $alias )
        {
            if ( isset( $definitions[$alias] ) )
                unset( $aliases[$alias] );
        }

        $mode = isset( $settings['LibraryTagSet'] ) ? expCustomTagEscaper::lower( trim( (string)$settings['LibraryTagSet'] ) ) : 'default';
        if ( !in_array( $mode, array( 'default', 'all', 'none' ), true ) )
            $mode = 'default';
        $enabled = self::stringList( isset( $settings['EnabledLibraryTags'] ) ? $settings['EnabledLibraryTags'] : array() );
        $disabled = self::stringList( isset( $settings['DisabledLibraryTags'] ) ? $settings['DisabledLibraryTags'] : array() );
        $classAttributes = array();
        if ( isset( $settings['ClassAttributeLibraryTags'] ) && is_array( $settings['ClassAttributeLibraryTags'] ) )
        {
            foreach ( $settings['ClassAttributeLibraryTags'] as $key => $list )
            {
                if ( is_string( $key ) && preg_match( '#^[A-Za-z0-9_]+/[A-Za-z0-9_]+$#', $key ) )
                    $classAttributes[$key] = self::stringList( explode( ';', (string)$list ) );
            }
        }

        $libraryIndex = array_flip( $library );
        switch ( $mode )
        {
            case 'all':
                $offered = $library;
                break;
            case 'none':
                $offered = array();
                break;
            default:
                $offered = $defaultSet;
        }
        if ( $mode !== 'none' )
        {
            foreach ( $enabled as $name )
            {
                if ( isset( $libraryIndex[$name] ) )
                    $offered[] = $name;
            }
        }
        $offered = array_values( array_diff( array_unique( $offered ), $disabled ) );

        $shardCount = 1;
        while ( $shardCount < self::MAX_SHARDS && count( $definitions ) > $shardCount * self::TAGS_PER_SHARD )
            $shardCount *= 2;
        $shards = array();
        foreach ( $definitions as $name => $definition )
            $shards[self::shardOf( $name, $shardCount )][$name] = $definition;

        $index = array(
            'rev' => self::REVISION,
            'shards' => $shardCount,
            'tag_count' => count( $definitions ),
            'library_count' => count( $library ),
            'aliases' => $aliases,
            'offered' => $offered,
            'settings' => array(
                'mode' => $mode,
                'enabled' => $enabled,
                'disabled' => $disabled,
                'class_attributes' => $classAttributes,
                'role_policy' => isset( $settings['LibraryRolePolicy'] ) && $settings['LibraryRolePolicy'] === 'enabled',
            ),
        );
        return array( 'index' => $index, 'shards' => $shards );
    }

    /**
     * The definition of one tag from its section.
     *
     * @param string $name
     * @param array $section the tag's settings
     * @param string|null $inline [CustomTagSettings] IsInline[<name>]
     * @return array
     */
    public static function compileTag( $name, array $section, $inline = null )
    {
        $get = function ( $key, $default = '' ) use ( $section ) {
            return isset( $section[$key] ) && !is_array( $section[$key] ) ? trim( (string)$section[$key] ) : $default;
        };
        $map = function ( $key ) use ( $section ) {
            if ( !isset( $section[$key] ) || !is_array( $section[$key] ) )
                return array();
            $out = array();
            foreach ( $section[$key] as $k => $v )
            {
                if ( is_string( $k ) && $k !== '' && !is_array( $v ) )
                    $out[$k] = trim( (string)$v );
            }
            return $out;
        };

        $customAttributes = self::stringList( isset( $section['CustomAttributes'] ) ? $section['CustomAttributes'] : array() );
        $library = $get( 'Label' ) !== '';
        $definition = array(
            'name' => (string)$name,
            'library' => $library,
            'inline' => $inline === null ? false : ( $inline === 'true' ? true : ( $inline === 'false' ? false : (string)$inline ) ),
            'custom_attributes' => $customAttributes,
        );
        if ( !$library )
            return $definition;

        $types = $map( 'AttributeType' );
        $required = $map( 'AttributeRequired' );
        $defaults = $map( 'AttributeDefault' ) + $map( 'CustomAttributesDefaults' );
        $mins = $map( 'AttributeMin' );
        $maxs = $map( 'AttributeMax' );
        $options = $map( 'AttributeOptions' );
        $patterns = $map( 'AttributeValidation' );
        $schemes = $map( 'AttributeSchemes' );
        $labels = $map( 'AttributeLabel' );
        $examples = $map( 'AttributeExample' );
        $optionLabels = array();
        foreach ( $map( 'AttributeOptionLabel' ) as $key => $label )
        {
            if ( strpos( (string)$key, '/' ) !== false )
            {
                list( $attributeName, $option ) = explode( '/', (string)$key, 2 );
                $optionLabels[$attributeName][$option] = (string)$label;
            }
        }

        $attributes = array();
        foreach ( array_unique( array_merge( $customAttributes, array_keys( $types ) ) ) as $attributeName )
        {
            // align and class are attributes of the <custom> element itself, never typed attributes of a tag
            if ( !preg_match( '/^[A-Za-z_][A-Za-z0-9_-]*$/', $attributeName ) || in_array( $attributeName, self::RESERVED_ATTRIBUTES, true ) )
                continue;
            $attribute = new expCustomTagAttribute( $attributeName, array(
                'type' => isset( $types[$attributeName] ) ? $types[$attributeName] : 'text',
                'required' => isset( $required[$attributeName] ) && $required[$attributeName] === 'true',
                'default' => isset( $defaults[$attributeName] ) ? $defaults[$attributeName] : null,
                'min' => isset( $mins[$attributeName] ) ? $mins[$attributeName] : null,
                'max' => isset( $maxs[$attributeName] ) ? $maxs[$attributeName] : null,
                'options' => isset( $options[$attributeName] ) ? self::stringList( explode( ';', $options[$attributeName] ) ) : array(),
                'pattern' => isset( $patterns[$attributeName] ) ? $patterns[$attributeName] : '',
                'schemes' => isset( $schemes[$attributeName] ) ? self::stringList( explode( ';', $schemes[$attributeName] ) ) : array(),
                'label' => isset( $labels[$attributeName] ) ? $labels[$attributeName] : '',
                'option_labels' => isset( $optionLabels[$attributeName] ) ? $optionLabels[$attributeName] : array(),
                'example' => isset( $examples[$attributeName] ) ? $examples[$attributeName] : null,
            ) );
            $attributes[$attributeName] = $attribute->toArray();
        }

        $contains = expCustomTagEscaper::lower( $get( 'Contains', 'any' ) );
        $outputs = array_values( array_intersect( self::stringList( isset( $section['Outputs'] ) ? $section['Outputs'] : array() ), self::CONTEXTS ) );
        $attributeAliases = array();
        foreach ( $map( 'AttributeAliases' ) as $stored => $attributeName )
        {
            if ( isset( $attributes[$attributeName] ) && $stored !== $attributeName )
                $attributeAliases[$stored] = $attributeName;
        }
        $schemaProperties = array();
        foreach ( $map( 'SchemaProperty' ) as $property => $source )
        {
            if ( preg_match( '/^[A-Za-z][A-Za-z0-9]*$/', $property ) && $source !== '' )
                $schemaProperties[$property] = $source;
        }

        return $definition + array(
            'label' => $get( 'Label' ),
            'description' => $get( 'Description' ),
            'family' => expCustomTagEscaper::lower( $get( 'Family', 'general' ) ),
            'since' => $get( 'Since' ),
            'icon' => $get( 'Icon' ),
            'in_default_set' => $get( 'InDefaultSet' ) === 'true',
            'aliases' => self::stringList( isset( $section['Aliases'] ) ? $section['Aliases'] : array() ),
            'attribute_aliases' => $attributeAliases,
            'attributes' => $attributes,
            'contains' => in_array( $contains, self::CONTAINS, true ) ? $contains : 'any',
            'allowed_children' => self::stringList( isset( $section['AllowedChildren'] ) ? $section['AllowedChildren'] : array() ),
            'trusted' => $get( 'Trusted' ) === 'true',
            'interactive' => $get( 'Interactive' ) === 'true',
            'javascript' => self::assetList( isset( $section['JavaScript'] ) ? $section['JavaScript'] : array(), 'js' ),
            'stylesheets' => self::assetList( isset( $section['StyleSheets'] ) ? $section['StyleSheets'] : array(), 'css' ),
            'consent' => preg_match( '/^[a-z0-9_]+$/', $get( 'Consent' ) ) ? $get( 'Consent' ) : '',
            'schema_type' => preg_match( '/^[A-Z][A-Za-z]+$/', $get( 'SchemaType' ) ) ? $get( 'SchemaType' ) : '',
            'schema_properties' => $schemaProperties,
            'search_text' => array_values( array_intersect( self::stringList( isset( $section['SearchText'] ) ? $section['SearchText'] : array() ), array_keys( $attributes ) ) ),
            'outputs' => $outputs,
            'data_provider' => preg_match( '/^[A-Za-z_][A-Za-z0-9_]*$/', $get( 'DataProvider' ) ) ? $get( 'DataProvider' ) : '',
        );
    }

    /**
     * The shard a tag name belongs to.
     *
     * @param string $name
     * @param int $shardCount
     * @return int
     */
    public static function shardOf( $name, $shardCount )
    {
        return $shardCount <= 1 ? 0 : (int)( sprintf( '%u', crc32( (string)$name ) ) % $shardCount );
    }

    /**
     * Non-empty unique strings of a setting, trimmed, in their order.
     *
     * @param mixed $list
     * @return string[]
     */
    public static function stringList( $list )
    {
        $out = array();
        foreach ( (array)$list as $value )
        {
            if ( is_array( $value ) )
                continue;
            $value = trim( (string)$value );
            if ( $value !== '' && !isset( $out[$value] ) )
                $out[$value] = $value;
        }
        return array_values( $out );
    }

    /**
     * Design-relative asset paths (javascript/ or stylesheets/ below a design), nothing that leaves the design.
     *
     * @param mixed $list
     * @param string $extension js or css
     * @return string[]
     */
    protected static function assetList( $list, $extension )
    {
        $out = array();
        foreach ( self::stringList( $list ) as $path )
        {
            if ( preg_match( '#^[A-Za-z0-9_][A-Za-z0-9_./-]*\.' . $extension . '$#', $path ) && strpos( $path, '..' ) === false )
                $out[] = $path;
        }
        return $out;
    }
}
