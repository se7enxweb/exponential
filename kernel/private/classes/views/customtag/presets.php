<?php
/**
 * The presets of Setup > Custom tags (customtag/presets): named attribute values of a library tag, one section
 * [CustomTagPreset_<id>] of content.ini each (expCustomTagPresets), listed for a scope with what is wrong with
 * them, added or replaced (SaveButton) and removed (RemoveButton) through the INI editor. Writing asks "Verify
 * it's you" (the system group). Policy customtag/manage.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Presets")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

class Presets extends Page
{
    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $Module = $Params['Module'];
        $scopes = \expCustomTagAdmin::scopes();
        $current = self::scopeOf( $Params, $scopes );
        $registry = \expCustomTagAdmin::registryFor( $current );
        $tag = (string)\expViewParameters::get( $Params, 'tag', 'Tag' );
        $tagDefinition = \expCustomTagAdmin::isName( $tag ) ? $registry->definition( $tag ) : null;
        if ( !$tagDefinition || !$tagDefinition->isLibrary() )
            $tag = '';

        if ( \expViewParameters::redirectsPost( $_POST, array( 'Scope' ) ) && !isset( $_POST['SaveButton'] ) && !isset( $_POST['RemoveButton'] ) )
        {
            $posted = (string)\expViewParameters::posted( $_POST, 'Scope' );
            \expViewParameters::redirect( 'customtag/presets' . \expViewParameters::suffix( array( 'scope' => isset( $scopes[$posted] ) ? $posted : '', 'tag' => $tag ) ) );
            return null;
        }
        $self = 'customtag/presets' . \expViewParameters::suffix( array( 'scope' => $current, 'tag' => $tag ) );
        $form = array( 'id' => '', 'tag' => $tag, 'label' => '', 'description' => '', 'values' => '' );
        $errors = array();
        if ( \expViewParameters::isPost() && ( isset( $_POST['SaveButton'] ) || isset( $_POST['RemoveButton'] ) ) )
        {
            if ( ( $result = \expReauth::requireFresh( $Module, 'presets', 'system' ) ) !== null )
                return $result;
            try
            {
                $iniScope = \expIniEditor::scope( $current );
            }
            catch ( \Exception $e )
            {
                self::remember( 'bad', $e->getMessage() );
                \expViewParameters::redirect( $self );
                return null;
            }
            if ( isset( $_POST['RemoveButton'] ) )
            {
                $id = (string)$_POST['RemoveButton'];
                if ( preg_match( \expCustomTagPresets::ID_PATTERN, $id ) )
                    self::rememberWrite( \expCustomTagPresets::write( $iniScope, $id, null ),
                                         \ezpI18n::tr( 'kernel/customtag', 'The preset %id was removed.', null, array( '%id' => $id ) ) );
                \expViewParameters::redirect( $self );
                return null;
            }
            foreach ( array( 'id', 'tag', 'label', 'description', 'values' ) as $field )
                $form[$field] = (string)\expViewParameters::posted( $_POST, 'Preset' . ucfirst( $field ) );
            $checked = \expCustomTagPresets::fromForm( array( 'id' => $form['id'], 'tag' => $form['tag'], 'label' => $form['label'],
                                                              'description' => $form['description'], 'values' => self::parseValues( $form['values'] ) ), $registry );
            if ( $checked['preset'] !== null )
            {
                self::rememberWrite( \expCustomTagPresets::write( $iniScope, $checked['preset']['id'], $checked['preset'] ),
                                     \ezpI18n::tr( 'kernel/customtag', 'The preset %id was saved.', null, array( '%id' => $checked['preset']['id'] ) ) );
                \expViewParameters::redirect( $self );
                return null;
            }
            $errors = $checked['errors'];
        }

        $presets = array();
        foreach ( \expCustomTagPresets::all( Tag::iniOf( $current ) ) as $id => $preset )
        {
            if ( $tag !== '' && $preset['tag'] !== $tag )
                continue;
            $definition = $preset['tag'] !== '' ? $registry->definition( $preset['tag'] ) : null;
            $values = array();
            foreach ( $preset['values'] as $k => $v )
                $values[] = $k . '=' . $v;
            $presets[] = $preset + array( 'tag_label' => $definition ? $definition->label() : $preset['tag'],
                                          'value_text' => implode( ', ', $values ),
                                          'problems' => \expCustomTagPresets::problems( $preset, $registry ) );
        }
        $tags = array();
        foreach ( $registry->libraryDefinitions() as $name => $definition )
            $tags[] = array( 'name' => (string)$name, 'label' => $definition->label() );

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'presets', $presets );
        $tpl->setVariable( 'tags', $tags );
        $tpl->setVariable( 'tag', $tag );
        $tpl->setVariable( 'form', $form );
        $tpl->setVariable( 'errors', $errors );
        $tpl->setVariable( 'scopes', $scopes );
        $tpl->setVariable( 'scope', $current );
        return self::page( 'presets', $tpl, array( array( 'url' => false, 'text' => \ezpI18n::tr( 'kernel/customtag', 'Presets' ) ) ) );
    }

    /**
     * The values of the form's text area: one name=value per line.
     *
     * @param string $text
     * @return array name => value
     */
    public static function parseValues( $text )
    {
        $out = array();
        foreach ( preg_split( '/\R/', (string)$text ) as $line )
        {
            $pos = strpos( $line, '=' );
            if ( $pos === false )
                continue;
            $name = trim( substr( $line, 0, $pos ) );
            if ( $name !== '' )
                $out[$name] = trim( substr( $line, $pos + 1 ) );
        }
        return $out;
    }
}

}
