<?php
/**
 * File containing the expCustomTagPresets class: presets of library custom tags.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Presets")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A preset is a named set of attribute values of one library tag ("Warning callout", "Student testimonial"): a
 * variant is a preset, never a new tag. Presets live in content.ini like the tags, one section each:
 *
 *   [CustomTagPreset_warning_callout]
 *   Tag=callout
 *   Label=Warning
 *   Description=A callout for things that can go wrong.
 *   AttributeValues[]
 *   AttributeValues[variant]=warning
 *
 * Editors offer the presets of a tag next to the tag; stored content keeps the tag and its values, never the preset
 * name, so removing a preset never changes a text. A preset of a tag that is not a library tag, or with a value
 * its attribute refuses, is reported and not offered (problems()).
 */
class expCustomTagPresets
{
    /** The prefix of a preset's section */
    const PREFIX = 'CustomTagPreset_';

    /** A preset id */
    const ID_PATTERN = '/^[a-z][a-z0-9_]{1,63}$/';

    /**
     * Every preset of the settings, by id.
     *
     * @param array $blocks content.ini sections (section => (name => value)), eZINI::groups()
     * @return array[] id => array( id, tag, label, description, values )
     */
    public static function fromBlocks( array $blocks )
    {
        $out = array();
        foreach ( $blocks as $section => $values )
        {
            if ( !is_string( $section ) || strpos( $section, self::PREFIX ) !== 0 || !is_array( $values ) )
                continue;
            $id = substr( $section, strlen( self::PREFIX ) );
            if ( !preg_match( self::ID_PATTERN, $id ) )
                continue;
            $attributeValues = array();
            if ( isset( $values['AttributeValues'] ) && is_array( $values['AttributeValues'] ) )
            {
                foreach ( $values['AttributeValues'] as $name => $value )
                {
                    if ( is_string( $name ) && $name !== '' )
                        $attributeValues[$name] = (string)$value;
                }
            }
            $out[$id] = array(
                'id' => $id,
                'tag' => isset( $values['Tag'] ) ? trim( (string)$values['Tag'] ) : '',
                'label' => isset( $values['Label'] ) && trim( (string)$values['Label'] ) !== '' ? trim( (string)$values['Label'] ) : $id,
                'description' => isset( $values['Description'] ) ? trim( (string)$values['Description'] ) : '',
                'values' => $attributeValues,
            );
        }
        ksort( $out );
        return $out;
    }

    /**
     * The presets of this request's content.ini.
     *
     * @param eZINI|null $ini
     * @return array[]
     */
    public static function all( $ini = null )
    {
        $ini = $ini instanceof eZINI ? $ini : eZINI::instance( 'content.ini' );
        return self::fromBlocks( $ini->groups() );
    }

    /**
     * The usable presets of one tag (no problems()), by id.
     *
     * @param string $tag
     * @param expCustomTagRegistry|null $registry
     * @param array[]|null $presets fromBlocks(); null for all()
     * @return array[]
     */
    public static function forTag( $tag, $registry = null, $presets = null )
    {
        $registry = $registry instanceof expCustomTagRegistry ? $registry : expCustomTagRegistry::instance();
        $out = array();
        foreach ( $presets === null ? self::all() : $presets as $id => $preset )
        {
            if ( $preset['tag'] === (string)$tag && !self::problems( $preset, $registry ) )
                $out[$id] = $preset;
        }
        return $out;
    }

    /**
     * What is wrong with a preset: an unknown tag, a tag that is not a library tag, an unknown attribute, a value
     * the attribute refuses.
     *
     * @param array $preset
     * @param expCustomTagRegistry $registry
     * @return string[] empty when the preset is usable
     */
    public static function problems( array $preset, expCustomTagRegistry $registry )
    {
        $definition = $preset['tag'] !== '' ? $registry->definition( $preset['tag'] ) : null;
        if ( !$definition )
            return array( 'The tag ' . ( $preset['tag'] !== '' ? $preset['tag'] : '(none)' ) . ' is not defined.' );
        if ( !$definition->isLibrary() )
            return array( 'The tag ' . $preset['tag'] . ' is not a library tag.' );
        $problems = array();
        foreach ( $preset['values'] as $name => $value )
        {
            $attribute = $definition->attribute( $name );
            if ( !$attribute )
            {
                $problems[] = 'The tag ' . $preset['tag'] . ' has no attribute ' . $name . '.';
                continue;
            }
            $error = $attribute->validate( $value );
            if ( $error !== null )
                $problems[] = $name . ': ' . $error;
        }
        return $problems;
    }

    /**
     * A preset from the form of the presets page, checked: the id format, an existing library tag, every value
     * valid for its attribute; empty values are left out.
     *
     * @param array $form id, tag, label, description, values (name => value)
     * @param expCustomTagRegistry $registry
     * @return array array( 'preset' => array|null, 'errors' => string[] )
     */
    public static function fromForm( array $form, expCustomTagRegistry $registry )
    {
        $id = isset( $form['id'] ) ? strtolower( trim( (string)$form['id'] ) ) : '';
        $errors = array();
        if ( !preg_match( self::ID_PATTERN, $id ) )
            $errors[] = 'The id must start with a letter and have 2 to 64 lowercase letters, digits and underscores.';
        $values = array();
        foreach ( isset( $form['values'] ) && is_array( $form['values'] ) ? $form['values'] : array() as $name => $value )
        {
            if ( is_string( $name ) && preg_match( '/^[A-Za-z0-9_]{1,64}$/', $name ) && is_string( $value ) && trim( $value ) !== '' )
                $values[$name] = trim( $value );
        }
        $preset = array(
            'id' => $id,
            'tag' => isset( $form['tag'] ) ? trim( (string)$form['tag'] ) : '',
            'label' => isset( $form['label'] ) ? self::line( $form['label'] ) : '',
            'description' => isset( $form['description'] ) ? self::line( $form['description'] ) : '',
            'values' => $values,
        );
        if ( $preset['label'] === '' )
            $errors[] = 'A preset needs a label.';
        $errors = array_merge( $errors, self::problems( $preset, $registry ) );
        return array( 'preset' => $errors ? null : $preset, 'errors' => $errors );
    }

    /**
     * One line of text for an INI value: no line breaks, no control characters, at most 200 characters.
     *
     * @param string $text
     * @return string
     */
    protected static function line( $text )
    {
        $text = trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$text ) );
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200, 'UTF-8' ) : substr( $text, 0, 200 );
    }

    /**
     * Writes (or replaces) a preset's section in an editor of content.ini.
     *
     * @param expIniEditor $editor
     * @param array $preset fromForm()['preset']
     */
    public static function apply( expIniEditor $editor, array $preset )
    {
        $section = self::PREFIX . $preset['id'];
        if ( in_array( $section, $editor->blocks(), true ) )
            $editor->removeBlock( $section );
        $editor->set( $section, 'Tag', $preset['tag'] );
        $editor->set( $section, 'Label', $preset['label'] );
        if ( $preset['description'] !== '' )
            $editor->set( $section, 'Description', $preset['description'] );
        $editor->clearArray( $section, 'AttributeValues' );
        foreach ( $preset['values'] as $name => $value )
            $editor->set( $section, 'AttributeValues', (string)$value, (string)$name );
    }

    /**
     * Saves or removes a preset in one scope.
     *
     * @param expIniScope $scope
     * @param string $id
     * @param array|null $preset null to remove the preset's section
     * @return array array( 'ok' => bool, 'file' => string, 'error' => string )
     */
    public static function write( expIniScope $scope, $id, $preset )
    {
        $result = array( 'ok' => false, 'file' => '', 'error' => '' );
        try
        {
            $editor = new expIniEditor( $scope, 'content' );
            $result['file'] = $editor->relativePath();
            if ( $preset === null )
            {
                if ( in_array( self::PREFIX . $id, $editor->blocks(), true ) )
                    $editor->removeBlock( self::PREFIX . $id );
            }
            else
                self::apply( $editor, $preset );
            if ( $editor->hasChanges() )
            {
                $editor->save( array( 'create' => true, 'backupRoot' => rtrim( (string)$scope->root(), '/' ) . '/var/backup/ini' ) );
                expCustomTagAdmin::settingsChanged( $editor->path(), $scope );
            }
            $result['ok'] = true;
        }
        catch ( Exception $e )
        {
            $result['error'] = $e->getMessage();
        }
        return $result;
    }
}
