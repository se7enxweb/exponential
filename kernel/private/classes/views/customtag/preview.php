<?php
/**
 * The live preview of a library tag (customtag/preview/<name>/(siteaccess)/<siteaccess>/(theme)/light|dark): a page
 * of its own, shown in the frames of customtag/tag, that renders a sample text with the tag through the templates and
 * style sheets of the siteaccess's design (as content/versionview previews a version), with the site's color scheme
 * light or dark. The attribute values and the text come from the preview form (POST Attributes[<name>], Text); a
 * value its attribute refuses is replaced by a valid sample and named. Nothing is stored. Policy customtag/manage.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Live preview")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

class Preview extends \Exponential\Runnable\ModuleView
{
    /** The most characters of the sample text */
    const TEXT_MAX = 2000;

    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $Module = $Params['Module'];
        $name = isset( $Params['Name'] ) ? (string)$Params['Name'] : '';
        $theme = (string)\expViewParameters::get( $Params, 'theme', 'Theme' ) === 'dark' ? 'dark' : 'light';
        $siteAccess = (string)\expViewParameters::get( $Params, 'siteaccess', 'SiteAccess' );
        if ( !\expCustomTagAdmin::isName( $name ) )
            return $Module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' );
        if ( $siteAccess !== '' && ( !\expCustomTagAdmin::isName( $siteAccess ) || !in_array( $siteAccess, \expIniEditor::knownSiteAccesses(), true ) ) )
            $siteAccess = '';

        $given = isset( $_POST['Attributes'] ) && is_array( $_POST['Attributes'] ) ? array_filter( $_POST['Attributes'], 'is_string' ) : array();
        $text = isset( $_POST['Text'] ) && is_string( $_POST['Text'] ) ? $_POST['Text'] : '';
        $text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, self::TEXT_MAX, 'UTF-8' ) : substr( $text, 0, self::TEXT_MAX );

        if ( $siteAccess !== '' )
            self::loadSiteAccess( $siteAccess );
        \expCustomTagRegistry::resetInstances();
        $definition = \expCustomTagRegistry::instance()->definition( $name );
        if ( !$definition || !$definition->isLibrary() )
            return $Module->handleError( \eZError::KERNEL_NOT_FOUND, 'kernel' );

        $sample = \expCustomTagAdmin::sampleValues( $definition, $given );
        $xml = \expCustomTagAdmin::sampleXml( $definition, $sample['values'], $text );
        self::allowTag( $definition );
        $html = \expCustomTagAdmin::render( $xml, 'web' );

        $designIni = \eZINI::instance( 'design.ini' );
        $stylesheets = array();
        foreach ( array( 'CSSFileList', 'FrontendCSSFileList' ) as $list )
        {
            if ( $designIni->hasVariable( 'StylesheetSettings', $list ) )
                $stylesheets = array_merge( $stylesheets, (array)$designIni->variable( 'StylesheetSettings', $list ) );
        }
        $stylesheets[] = 'customtags-preview.css';

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'tag_label', $definition->label() );
        $tpl->setVariable( 'html', $html );
        $tpl->setVariable( 'theme', $theme );
        $tpl->setVariable( 'lang', (string)\eZLocale::instance()->httpLocaleCode() );
        $tpl->setVariable( 'errors', $sample['errors'] );
        // a list of design.ini can name files of another design: only those this siteaccess's design has
        $tpl->setVariable( 'stylesheets', \expCustomTagAdmin::existingStyleSheets( $stylesheets, \eZTemplateDesignResource::allDesignBases() ) );
        header( 'X-Robots-Tag: noindex' );
        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:customtag/preview.tpl' );
        $Result['pagelayout'] = false;
        return $Result;
    }

    /**
     * Switches this request to the settings and design of a siteaccess, as content/versionview does for a preview.
     *
     * @param string $siteAccess
     */
    protected static function loadSiteAccess( $siteAccess )
    {
        $access = $GLOBALS['eZCurrentAccess'];
        $access['name'] = $siteAccess;
        if ( $access['type'] === \eZSiteAccess::TYPE_URI )
            $access['uri_part'] = array( $siteAccess );
        \eZSiteAccess::load( $access );
        $res = \eZTemplateDesignResource::instance();
        $res->setDesignSetting( \eZINI::instance()->variable( 'DesignSettings', 'SiteDesign' ), 'site' );
        $res->setOverrideAccess( $siteAccess );
    }

    /**
     * Makes the rich text schema know the tag and its attributes for this request (the siteaccess may not offer it:
     * a tag that is switched off is previewed too).
     *
     * @param \expCustomTagDefinition $definition
     */
    protected static function allowTag( \expCustomTagDefinition $definition )
    {
        if ( !class_exists( 'eZXMLSchema' ) )
            return;
        $schema = \eZXMLSchema::instance();
        if ( isset( $schema->Schema['custom'] ) )
        {
            if ( !in_array( $definition->name(), $schema->Schema['custom']['tagList'], true ) )
                $schema->Schema['custom']['tagList'][] = $definition->name();
            $schema->Schema['custom']['customAttributes'][$definition->name()] = $definition->storableAttributeNames();
        }
    }
}

}
