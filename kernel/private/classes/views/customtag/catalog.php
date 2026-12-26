<?php
/**
 * Setup > Custom tags (customtag/catalog): every library tag of the kernel and the extensions, by family, with a
 * search and a state filter, and its state for one scope (a siteaccess or settings/override). From here a tag is
 * switched on or off for the scope, and the site-wide choices are made: LibraryTagSet (the curated default set,
 * all, none) and LibraryRolePolicy. Writing asks "Verify it's you" (the system group). Policy customtag/manage.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

class Catalog extends Page
{
    /** rows per page */
    const LIMIT = 100;

    public function run( array $scope )
    {
        $Params = $scope['Params'];
        $Module = $Params['Module'];
        $scopes = \expCustomTagAdmin::scopes();
        $current = self::scopeOf( $Params, $scopes );

        // the filter form without scripts: POST, answered with the canonical address of its view parameters
        if ( \expViewParameters::redirectsPost( $_POST, array( 'Search', 'Family', 'State', 'Scope' ) ) )
        {
            $postedScope = (string)\expViewParameters::posted( $_POST, 'Scope' );
            \expViewParameters::redirect( 'customtag/catalog' . \expViewParameters::suffix( array(
                'family' => \expViewParameters::clean( (string)\expViewParameters::posted( $_POST, 'Family' ), 64 ),
                'search' => \expCustomTagAdmin::cleanSearch( (string)\expViewParameters::posted( $_POST, 'Search' ) ),
                'state' => \expCustomTagAdmin::oneOf( (string)\expViewParameters::posted( $_POST, 'State' ), \expCustomTagAdmin::STATES ) === 'all' ? '' : (string)\expViewParameters::posted( $_POST, 'State' ),
                'scope' => isset( $scopes[$postedScope] ) ? $postedScope : '' ) ) );
        }

        if ( \expViewParameters::isPost() && ( isset( $_POST['SwitchButton'] ) || isset( $_POST['SaveSiteButton'] ) ) )
        {
            if ( ( $result = \expReauth::requireFresh( $Module, 'catalog', 'system' ) ) !== null )
                return $result;
            $back = 'customtag/catalog' . self::suffixOf( $Params, $current );
            $this->act( $current );
            \expViewParameters::redirect( $back );
            return null;
        }

        $registry = \expCustomTagAdmin::registryFor( $current );
        $report = \expCustomTagUsage::load();
        $rows = \expCustomTagAdmin::rows( $registry, $report ? $report['tags'] : array() );
        $families = \expCustomTagAdmin::families( $rows );
        $family = (string)\expViewParameters::get( $Params, 'family', 'Family' );
        if ( !isset( $families[$family] ) )
            $family = '';
        $search = \expCustomTagAdmin::cleanSearch( (string)\expViewParameters::get( $Params, 'search', 'Search' ) );
        $state = \expCustomTagAdmin::oneOf( (string)\expViewParameters::get( $Params, 'state', 'State' ), \expCustomTagAdmin::STATES );
        $matching = \expCustomTagAdmin::filter( $rows, $family, $search, $state );

        $count = count( $matching );
        $offset = isset( $Params['Offset'] ) ? max( 0, (int)$Params['Offset'] ) : 0;
        if ( $offset >= $count && $count > 0 )
            $offset = (int)( floor( ( $count - 1 ) / self::LIMIT ) * self::LIMIT );

        $viewParameters = array( 'offset' => $offset );
        foreach ( array( 'family' => $family, 'search' => $search, 'state' => $state === 'all' ? '' : $state, 'scope' => $current ) as $k => $v )
        {
            if ( $v !== '' )
                $viewParameters[$k] = $v;
        }

        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'rows', array_values( array_slice( $matching, $offset, self::LIMIT ) ) );
        $tpl->setVariable( 'count', $count );
        $tpl->setVariable( 'total', count( $rows ) );
        $tpl->setVariable( 'on_count', count( array_filter( $rows, function ( $r ) { return $r['on']; } ) ) );
        $tpl->setVariable( 'limit', self::LIMIT );
        $tpl->setVariable( 'families', $families );
        $tpl->setVariable( 'family', $family );
        $tpl->setVariable( 'search', $search );
        $tpl->setVariable( 'state', $state );
        $tpl->setVariable( 'states', \expCustomTagAdmin::STATES );
        $tpl->setVariable( 'scopes', $scopes );
        $tpl->setVariable( 'scope', $current );
        $tpl->setVariable( 'settings', $registry->settings() );
        $tpl->setVariable( 'modes', \expCustomTagAdmin::MODES );
        $tpl->setVariable( 'scanned_at', $report ? (int)$report['scanned_at'] : 0 );
        $tpl->setVariable( 'view_parameters', $viewParameters );
        $tpl->setVariable( 'page_uri', '/customtag/catalog' . self::suffixOf( $Params, $current, false ) );
        return self::page( 'catalog', $tpl );
    }

    /**
     * The view parameters of the page to come back to after a switch.
     *
     * @param array $Params
     * @param string $scope
     * @param bool $withOffset
     * @return string
     */
    protected static function suffixOf( array $Params, $scope, $withOffset = true )
    {
        $options = array( 'family' => (string)\expViewParameters::get( $Params, 'family', 'Family' ),
                          'search' => \expCustomTagAdmin::cleanSearch( (string)\expViewParameters::get( $Params, 'search', 'Search' ) ),
                          'state' => (string)\expViewParameters::get( $Params, 'state', 'State' ),
                          'scope' => $scope );
        if ( $withOffset && !empty( $Params['Offset'] ) )
            $options['offset'] = (string)(int)$Params['Offset'];
        return \expViewParameters::suffix( array_filter( $options, 'strlen' ) );
    }

    /**
     * Switches one tag (SwitchButton=<tag>:on|off) or saves the site-wide choices (SaveSiteButton).
     *
     * @param string $scopeName
     */
    protected function act( $scopeName )
    {
        $registry = \expCustomTagAdmin::registryFor( $scopeName );
        try
        {
            $scope = \expIniEditor::scope( $scopeName );
        }
        catch ( \Exception $e )
        {
            self::remember( 'bad', $e->getMessage() );
            return;
        }
        if ( isset( $_POST['SaveSiteButton'] ) )
        {
            $mode = \expCustomTagAdmin::oneOf( isset( $_POST['LibraryTagSet'] ) ? (string)$_POST['LibraryTagSet'] : '', \expCustomTagAdmin::MODES );
            $result = \expCustomTagAdmin::write( $scope, array( 'mode' => $mode, 'role_policy' => !empty( $_POST['LibraryRolePolicy'] ) ) );
            self::rememberWrite( $result, \ezpI18n::tr( 'kernel/customtag', 'The choices for the site were saved.' ) );
            return;
        }
        $parts = explode( ':', isset( $_POST['SwitchButton'] ) ? (string)$_POST['SwitchButton'] : '' );
        $name = $parts[0];
        $definition = \expCustomTagAdmin::isName( $name ) ? $registry->definition( $name ) : null;
        if ( !$definition || !$definition->isLibrary() || count( $parts ) !== 2 )
        {
            self::remember( 'bad', \ezpI18n::tr( 'kernel/customtag', 'Unknown library tag.' ) );
            return;
        }
        self::switchTag( $registry, $scope, $definition, $parts[1] === 'on' );
    }

    /**
     * Switches a tag on or off in a scope and remembers the message.
     *
     * @param \expCustomTagRegistry $registry
     * @param \expIniScope $scope
     * @param \expCustomTagDefinition $definition
     * @param bool $on
     */
    public static function switchTag( \expCustomTagRegistry $registry, \expIniScope $scope, \expCustomTagDefinition $definition, $on )
    {
        $lists = \expCustomTagAdmin::switchLists( $registry->settings(), $definition->name(), (bool)$definition->get( 'in_default_set', false ), $on );
        if ( $lists['blocked'] )
        {
            self::remember( 'warn', \ezpI18n::tr( 'kernel/customtag', 'With "No library tag" for the site no tag can be switched on alone. Choose the default set or every tag first.' ) );
            return;
        }
        $result = \expCustomTagAdmin::write( $scope, array( 'lists' => $lists ) );
        self::rememberWrite( $result, $on
            ? \ezpI18n::tr( 'kernel/customtag', '%tag is switched on.', null, array( '%tag' => $definition->label() ) )
            : \ezpI18n::tr( 'kernel/customtag', '%tag is switched off.', null, array( '%tag' => $definition->label() ) ) );
    }
}

}
