<?php
/**
 * One library tag (customtag/tag/<name>): its definition, a live preview in the design of a siteaccess in light and
 * dark mode, switching it on and off for a scope and for one class attribute, the roles that grant it with
 * LibraryRolePolicy=enabled, and its presets. Writing asks "Verify it's you" (the system group). Policy
 * customtag/manage.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

class Tag extends Page
{
    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $Module = $Params['Module'];
        $scopes = \expCustomTagAdmin::scopes();
        $current = self::scopeOf( $Params, $scopes );
        $name = isset( $Params['Name'] ) ? (string)$Params['Name'] : '';
        $registry = \expCustomTagAdmin::registryFor( $current );
        $definition = \expCustomTagAdmin::isName( $name ) ? $registry->definition( $name ) : null;
        if ( !$definition || !$definition->isLibrary() )
            return $Module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' );

        $self = 'customtag/tag/' . $name . \expViewParameters::suffix( array( 'scope' => $current ) );
        if ( \expViewParameters::redirectsPost( $_POST, array( 'Scope' ) ) )
        {
            $posted = (string)\expViewParameters::posted( $_POST, 'Scope' );
            \expViewParameters::redirect( 'customtag/tag/' . $name . \expViewParameters::suffix( array( 'scope' => isset( $scopes[$posted] ) ? $posted : '' ) ) );
            return null;
        }
        if ( \expViewParameters::isPost() && ( isset( $_POST['SwitchButton'] ) || isset( $_POST['ClassAttributeButton'] ) ) )
        {
            if ( ( $result = \expReauth::requireFresh( $Module, 'tag', 'system' ) ) !== null )
                return $result;
            $this->act( $registry, $current, $definition );
            \expViewParameters::redirect( $self );
            return null;
        }

        $attributes = array();
        foreach ( $definition->attributes() as $attributeName => $attribute )
        {
            $attributes[] = array( 'name' => (string)$attributeName, 'label' => $attribute->label !== '' ? $attribute->label : (string)$attributeName,
                                   'type' => $attribute->type, 'required' => $attribute->required,
                                   'default' => $attribute->default === null ? '' : (string)$attribute->default,
                                   'min' => $attribute->min === null ? '' : (string)$attribute->min,
                                   'max' => $attribute->max === null ? '' : (string)$attribute->max, 'options' => $attribute->options,
                                   'sample' => \expCustomTagAdmin::sampleOf( $attribute ) );
        }
        $settings = $registry->settings();
        $classAttributes = array();
        foreach ( \expCustomTagAdmin::richTextAttributes() as $key => $info )
        {
            $limited = isset( $settings['class_attributes'][$key] );
            $classAttributes[] = $info + array( 'limited' => $limited,
                                                'allowed' => !$limited || in_array( $name, $settings['class_attributes'][$key], true ) );
        }
        $aliases = array();
        foreach ( $registry->aliases() as $alias => $target )
        {
            if ( $target === $name )
                $aliases[] = (string)$alias;
        }
        $report = \expCustomTagUsage::load();
        $siteAccess = self::siteAccessOf( $current );
        if ( $siteAccess === '' )
            $siteAccess = self::siteAccessOf( self::defaultScope( $scopes ) );

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'tag', array(
            'name' => $name, 'label' => $definition->label(), 'description' => (string)$definition->get( 'description', '' ),
            'family' => (string)$definition->get( 'family', '' ), 'since' => (string)$definition->get( 'since', '' ),
            'default_set' => (bool)$definition->get( 'in_default_set', false ), 'inline' => $definition->inline(),
            'contains' => (string)$definition->get( 'contains', '' ), 'allowed_children' => (array)$definition->get( 'allowed_children', array() ),
            'trusted' => $definition->isTrusted(), 'interactive' => $definition->isInteractive(),
            'consent' => (string)$definition->get( 'consent', '' ), 'schema_type' => (string)$definition->get( 'schema_type', '' ),
            'outputs' => array_values( array_unique( array_merge( array( 'web', 'email', 'print' ), (array)$definition->get( 'outputs', array() ) ) ) ),
            'aliases' => $aliases, 'on' => in_array( $name, $registry->offeredLibraryTags(), true ) ) );
        $tpl->setVariable( 'attributes', $attributes );
        $tpl->setVariable( 'scopes', $scopes );
        $tpl->setVariable( 'scope', $current );
        $tpl->setVariable( 'settings', $settings );
        $tpl->setVariable( 'class_attributes', $classAttributes );
        $tpl->setVariable( 'roles', \expCustomTagAdmin::rolesFor( $name ) );
        $tpl->setVariable( 'presets', \expCustomTagPresets::forTag( $name, $registry, \expCustomTagPresets::all( self::iniOf( $current ) ) ) );
        $tpl->setVariable( 'usage', $report && isset( $report['rows'][$name] ) ? $report['rows'][$name] : null );
        $tpl->setVariable( 'objects', self::objects( $report && isset( $report['rows'][$name] ) ? $report['rows'][$name]['object_ids'] : array() ) );
        $tpl->setVariable( 'scanned_at', $report ? (int)$report['scanned_at'] : 0 );
        $tpl->setVariable( 'preview_siteaccess', $siteAccess );
        $tpl->setVariable( 'preview_siteaccesses', array_values( array_filter( array_map( array( __CLASS__, 'siteAccessOf' ), array_keys( $scopes ) ), 'strlen' ) ) );
        return self::page( 'tag', $tpl, array( array( 'url' => false, 'text' => $definition->label() ) ) );
    }

    /**
     * content.ini of a scope's siteaccess (this request's for settings/override).
     *
     * @param string $scope
     * @return \eZINI
     */
    public static function iniOf( $scope )
    {
        $siteAccess = self::siteAccessOf( $scope );
        return $siteAccess !== '' ? \eZSiteAccess::getIni( $siteAccess, 'content.ini' ) : \eZINI::instance( 'content.ini' );
    }

    /**
     * SwitchButton=on|off, or ClassAttributeButton=on|off with ClassAttribute=<class>/<attribute>.
     *
     * @param \expCustomTagRegistry $registry
     * @param string $scopeName
     * @param \expCustomTagDefinition $definition
     */
    protected function act( \expCustomTagRegistry $registry, $scopeName, \expCustomTagDefinition $definition )
    {
        try
        {
            $scope = \expIniEditor::scope( $scopeName );
        }
        catch ( \Exception $e )
        {
            self::remember( 'bad', $e->getMessage() );
            return;
        }
        if ( isset( $_POST['SwitchButton'] ) )
        {
            Catalog::switchTag( $registry, $scope, $definition, $_POST['SwitchButton'] === 'on' );
            return;
        }
        $key = isset( $_POST['ClassAttribute'] ) ? (string)$_POST['ClassAttribute'] : '';
        if ( !\expCustomTagAdmin::isClassAttributeKey( $key ) )
        {
            self::remember( 'bad', \ezpI18n::tr( 'kernel/customtag', 'Choose a class attribute.' ) );
            return;
        }
        $on = $_POST['ClassAttributeButton'] === 'on';
        $settings = $registry->settings();
        $list = \expCustomTagAdmin::classAttributeList( $settings['class_attributes'], $key, $definition->name(), $on, $registry->offeredLibraryTags() );
        $result = \expCustomTagAdmin::write( $scope, array( 'class_attribute' => $key, 'list' => $list ) );
        self::rememberWrite( $result, $on
            ? \ezpI18n::tr( 'kernel/customtag', '%tag is allowed in %attribute.', null, array( '%tag' => $definition->label(), '%attribute' => $key ) )
            : \ezpI18n::tr( 'kernel/customtag', '%tag is no longer offered in %attribute.', null, array( '%tag' => $definition->label(), '%attribute' => $key ) ) );
    }
}

}
