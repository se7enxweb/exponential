<?php
/**
 * File containing the eZTopMenuOperator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZTopMenuOperator eztopmenuoperator.php
  \brief The class eZTopMenuOperator does

*/


class eZTopMenuOperator
{
    /**
     * Constructor
     *
     * @param string $name
     */
    public function __construct( $name = 'topmenu' )
    {
        $this->Operators = array( $name );
        $this->DefaultNames = array(
            'content' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                  'Content structure' ),
                                'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                    'Manage the main content structure of the site.' ) ),
            'media' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                'Media library' ),
                              'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                  'Manage images, files, documents, etc.' ) ),
            'users' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                'User accounts' ),
                              'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                  'Manage users, user groups and permission settings.' ) ),
            'shop' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                               'Webshop' ),
                             'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                 'Manage customers, orders, discounts and VAT types; view sales statistics.' ) ),
            'design' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                 'Design' ),
                               'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                   'Manage templates, menus, toolbars and other things related to appearence.' ) ),
            'setup' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                'Setup' ),
                              'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                  'Configure settings and manage advanced functionality.' ) ),
            'dashboard' => array( 'name' => ezpI18n::tr( 'design/admin/pagelayout',
                                                     'Dashboard' ),
                                   'tooltip'=> ezpI18n::tr( 'design/admin/pagelayout',
                                                       'Manage items and settings that belong to your account.' ) ) );
    }

    /*!
     Returns the operators in this class.
    */
    function operatorList()
    {
        return $this->Operators;
    }

    /*!
     See eZTemplateOperator::namedParameterList()
    */
    function namedParameterList()
    {
        return array( 'context' => array( 'type' => 'string',
                                          'required' => true,
                                          'default' => 'content' ),
                      'filter_on_access' => array( 'type' => 'bool',
                                          'required' => false,
                                          'default' => false ) );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement )
    {

        $ini = eZINI::instance( 'menu.ini' );

        if ( !$ini->hasVariable( 'TopAdminMenu', 'Tabs' ) )
        {
            eZDebug::writeError( 'Top Admin menu is not configured. Ini  setting [TopAdminMenu] Tabs[] is missing' );
            $operatorValue = array();
            return;
        }

        $menu = array();
        $context = $namedParameters['context'];
        // A tab is shown once, at its first place in the list. Extensions append their own tab to Tabs[], and their
        // settings are read after a siteaccess's, so a siteaccess that restates the whole list to order the tabs gets
        // the extension tabs appended a second time.
        $tabIDs = array_values( array_unique( (array)$ini->variable( 'TopAdminMenu', 'Tabs' ) ) );
        // HiddenTabs[] leaves tabs out however the list came about: a siteaccess
        // cannot take an extension's tab out of Tabs[], which the extension's
        // settings, read after the siteaccess's, append again.
        if ( $ini->hasVariable( 'TopAdminMenu', 'HiddenTabs' ) )
            $tabIDs = array_values( array_diff( $tabIDs, (array)$ini->variable( 'TopAdminMenu', 'HiddenTabs' ) ) );
        // SetupTabs[]: tabs whose functions a user who may open the Setup overview finds there (a group of
        // [Leftmenu_setup] GroupTabs[]); such a user has no tab for them, every other user keeps it
        if ( $ini->hasVariable( 'TopAdminMenu', 'SetupTabs' ) && array_intersect( $tabIDs, (array)$ini->variable( 'TopAdminMenu', 'SetupTabs' ) )
             && $this->canOpenSetupOverview() )
            $tabIDs = array_values( array_diff( $tabIDs, (array)$ini->variable( 'TopAdminMenu', 'SetupTabs' ) ) );
        $tabIDs = self::placeTabs( $tabIDs, $ini );
        foreach ( $tabIDs as $tabID )
        {
            // A tab listed without its [Topmenu_<tab>] group (a siteaccess naming the tab of an extension that is
            // not active there) has no address, name or access rules: it is left out, with one warning, instead
            // of a half-built tab and a PHP warning for each of its settings
            if ( !$ini->hasGroup( 'Topmenu_' . $tabID ) )
            {
                eZDebug::writeWarning( "Tab '$tabID' is listed in [TopAdminMenu] Tabs[] but menu.ini has no [Topmenu_$tabID] group", __METHOD__ );
                continue;
            }

            $shownList = $ini->variable( 'Topmenu_' . $tabID , 'Shown' );
            if ( isset( $shownList[$context] ) && $shownList[$context] === 'false' )
            {
                continue;
            }

            $menuItem = array();
            $menuItem['access'] = true;
            if ( $ini->hasVariable( 'Topmenu_' . $tabID , 'PolicyList' ) )
            {
                $policyList = $ini->variable( 'Topmenu_' . $tabID , 'PolicyList' );
                foreach( $policyList as $policy )
                {
                    // Value is either "<node_id>" or "<module>/<function>"
                    if ( strpos( $policy, '/' ) !== false )
                    {
                        if ( !isset( $user ) )
                            $user = eZUser::currentUser();

                        list( $module, $function ) = explode( '/', $policy );
                        $result = $user->hasAccessTo( $module, $function );

                        if ( $result['accessWord'] === 'no' )
                        {
                            $menuItem['access'] = false;
                            break;
                        }
                    }
                    else
                    {
                        $node = eZContentObjectTreeNode::fetch( $policy );
                        if ( !$node instanceof eZContentObjectTreeNode || !$node->attribute('can_read') )
                        {
                            $menuItem['access'] = false;
                            break;
                        }
                    }
                }
            }

            $urlList = $ini->variable( 'Topmenu_' . $tabID , 'URL' );
            if ( isset( $urlList[$context] ) )
            {
                $menuItem['url'] = $urlList[$context];
            }
            else
            {
                $menuItem['url'] = $urlList['default'];
            }

            // menu.ini [MenuAccessSettings] CheckViewAccess: the tab's address must open for the user,
            // checked as the kernel checks the request (the view's policies, siteaccess, node)
            if ( $menuItem['access'] && $this->checkViewAccess( $ini ) && class_exists( 'expViewAccess' ) && !expViewAccess::canOpen( $menuItem['url'] ) )
            {
                $menuItem['access'] = false;
            }

            if ( $namedParameters['filter_on_access'] && !$menuItem['access'] )
            {
                continue;
            }

            $enabledList = $ini->variable( 'Topmenu_' . $tabID , 'Enabled' );
            if ( isset( $enabledList[$context] ) )
            {
                if ( $enabledList[$context] == 'true' )
                    $menuItem['enabled'] = true;
                else
                    $menuItem['enabled'] = false;
            }
            else
            {
                if ( $enabledList['default'] == true )
                    $menuItem['enabled'] = true;
                else
                    $menuItem['enabled'] = false;
            }

            // A Name or Tooltip set in menu.ini is English text like any other
            // interface string: it is looked up in the translation context the
            // tab names (TranslationContext, design/admin/pagelayout unless the
            // tab sets another one), and shown as it is when there is none.
            $translationContext = 'design/admin/pagelayout';
            if ( $ini->hasVariable( 'Topmenu_' . $tabID , 'TranslationContext' ) && $ini->variable( 'Topmenu_' . $tabID , 'TranslationContext' ) != '' )
            {
                $translationContext = $ini->variable( 'Topmenu_' . $tabID , 'TranslationContext' );
            }

            if ( $ini->hasVariable( 'Topmenu_' . $tabID , 'Name' ) &&  $ini->variable( 'Topmenu_' . $tabID , 'Name' ) != '' )
            {
                $menuItem['name'] = ezpI18n::tr( $translationContext, $ini->variable( 'Topmenu_' . $tabID , 'Name' ) );
            }
            else
            {
                $menuItem['name'] = $this->DefaultNames[$tabID]['name'];
            }

            if ( $ini->hasVariable( 'Topmenu_' . $tabID , 'Tooltip' ) &&  $ini->variable( 'Topmenu_' . $tabID , 'Tooltip' ) != '' )
            {
                $menuItem['tooltip'] = ezpI18n::tr( $translationContext, $ini->variable( 'Topmenu_' . $tabID , 'Tooltip' ) );
            }
            else
            {
                $menuItem['tooltip'] = isset( $this->DefaultNames[$tabID]['tooltip'] ) ? $this->DefaultNames[$tabID]['tooltip'] : '';
            }

            // [Topmenu_<tab>] Icon: the name of an icon the design may show before the tab's name (admin4 draws it
            // when design.ini [AdminDesignSettings] IconList[] has the name); '' for a tab without one
            $menuItem['icon'] = $ini->hasVariable( 'Topmenu_' . $tabID , 'Icon' ) ? trim( (string)$ini->variable( 'Topmenu_' . $tabID , 'Icon' ) ) : '';

            $menuItem['navigationpart_identifier'] =  $ini->variable( 'Topmenu_' . $tabID , 'NavigationPartIdentifier' );
            $menuItem['position'] = 'middle';
            $menu[] = $menuItem;

        }
        // a user without a tab (every tab hidden or moved into Setup) gets an empty menu, not a phantom entry
        if ( count( $menu ) )
        {
            $menu[0]['position'] = 'first';
            $menu[count($menu) - 1]['position'] = 'last';
        }

        $operatorValue = $menu;
    }

    /**
     * Whether the current user may open the Setup overview (setup/menu), checked as the kernel checks the request.
     * menu.ini [TopAdminMenu] SetupTabs[] are left out for such a user only.
     *
     * @return bool
     */
    /**
     * Moves a tab whose [Topmenu_<tab>] group sets After=<tab> or Before=<tab> next to that tab, so an extension
     * places its own tab from its own menu.ini (its settings are read after the siteaccess's, which only appends
     * it at the end). A tab named there that is not in the list leaves the tab where it is; After wins over Before.
     *
     * @param string[] $tabIDs
     * @return string[]
     */
    public static function placeTabs( array $tabIDs, eZINI $ini )
    {
        foreach ( $tabIDs as $tabID )
        {
            $group = 'Topmenu_' . $tabID;
            if ( !$ini->hasGroup( $group ) )
                continue;
            foreach ( array( 'After' => 1, 'Before' => 0 ) as $setting => $offset )
            {
                if ( !$ini->hasVariable( $group, $setting ) )
                    continue;
                $anchor = trim( (string)$ini->variable( $group, $setting ) );
                if ( $anchor === '' || $anchor === $tabID || !in_array( $anchor, $tabIDs, true ) )
                    continue;
                $rest = array_values( array_diff( $tabIDs, array( $tabID ) ) );
                $at = array_search( $anchor, $rest, true ) + $offset;
                array_splice( $rest, $at, 0, array( $tabID ) );
                $tabIDs = $rest;
                break;
            }
        }
        return $tabIDs;
    }

    protected function canOpenSetupOverview()
    {
        return class_exists( 'expViewAccess' ) && expViewAccess::canOpen( 'setup/menu' );
    }

    /**
     * menu.ini [MenuAccessSettings] CheckViewAccess (enabled when not set).
     */
    protected function checkViewAccess( eZINI $ini )
    {
        return !$ini->hasVariable( 'MenuAccessSettings', 'CheckViewAccess' )
            || $ini->variable( 'MenuAccessSettings', 'CheckViewAccess' ) !== 'disabled';
    }

    /// \privatesection
    public $Operators;
    public $DefaultNames;
}


?>
