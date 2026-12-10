<?php
/**
 * The code of kernel/layout/set.php, moved into a class (#207 stage 1). The file kernel/layout/set.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/layout/set.php:
 *
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Layout
{

class Set extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $LayoutStyle = $Params['LayoutStyle'];
        $Module = $Params['Module'];

        $userParamString = '';
        foreach ( $Params['UserParameters'] as $key => $param )
        {
            $userParamString .= "/($key)/$param";
        }

        $Result = array();
        $Result['content'] = '';

        $layoutINI = \eZINI::instance( 'layout.ini' );
        $i18nINI = \eZINI::instance( 'i18n.ini' );
        if ( $layoutINI->hasGroup( $LayoutStyle ) )
        {
            if ( $layoutINI->hasVariable( $LayoutStyle, 'PageLayout' ) )
                $Result['pagelayout'] = $layoutINI->variable( $LayoutStyle, 'PageLayout' );

            if ( $layoutINI->hasVariable( $LayoutStyle, 'ContentType' ) )
                header( 'Content-Type: ' . $layoutINI->variable( $LayoutStyle, 'ContentType' ) . '; charset=' . $i18nINI->variable( 'CharacterSettings', 'Charset' ) );

            // A siteaccess whose pages a script draws in the browser draws this layout with the design of its classic
            // siteaccess (layout.ini [LayoutSetSettings] ClassicSiteAccess), before any template of the page
            if ( class_exists( 'expLayoutSetClassic' ) )
                \expLayoutSetClassic::applyRequest( $LayoutStyle );

            $res = \eZTemplateDesignResource::instance();
            $res->setKeys( array( array( 'layout', $LayoutStyle ) ) );

            if ( $layoutINI->hasVariable( $LayoutStyle, 'UseAccessPass' ) && $layoutINI->variable( $LayoutStyle, 'UseAccessPass' ) == 'false' )
            {
            }
            else
            {
                \eZSys::addAccessPath( array( 'layout', 'set', $LayoutStyle ), 'layout', false );
            }



            $useFullUrl = false;
            $http = \eZHTTPTool::instance();
            $http->UseFullUrl = false;
            if ( $layoutINI->hasVariable( $LayoutStyle, 'UseFullUrl' ) )
            {
                if ( $layoutINI->variable( $LayoutStyle, 'UseFullUrl' ) == 'true' )
                {
                    $http->UseFullUrl = true;
                }
            }

            $Result['rerun_uri'] = '/' . implode( '/', array_splice( $Params['Parameters'], 1 ) ) . $userParamString;
            $Module->setExitStatus( \eZModule::STATUS_RERUN );
        }
        else
        {
            \eZDebug::writeError( 'No such layout style: ' . $LayoutStyle, 'layout/set' );
        }

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
