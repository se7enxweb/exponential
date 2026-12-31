<?php
/**
 * The code of kernel/setup/rad.php, moved into a class (#207 stage 1). The file kernel/setup/rad.php is one call to it.
 * Guide: doc/eng-us/bc/6.0/cli_cronjob_view_abstractions.md
 */
/*
 * The original header of kernel/setup/rad.php:
 *
 *
 * The RAD tools page: every point this system can be extended at, and the tool
 * for it where there is one.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 *
 */

namespace Exponential\View\Kernel\Setup
{

class Rad extends \Exponential\Runnable\ModuleView
{
    public function run( array $scope )
    {
        // the including function's variables ($Params, $Module, $cli, ...)
        foreach ( array_keys( $scope ) as $__name )
            if ( $__name !== 'this' && $__name !== 'scope' )
                ${$__name} = &$scope[$__name];
        unset( $__name );

        $module = $Params['Module'];

        require_once 'kernel/setup/expradcatalogue.php';
        require_once 'kernel/setup/expradsurvey.php';
        require_once 'kernel/setup/expradnumbers.php';

        $tpl = \eZTemplate::factory();

        $filter = \expRADCatalogue::filter( isset( $Params['Show'] ) ? $Params['Show'] : false );

        // The groups, each carrying the points the filter leaves, so the template walks
        // one list. A group with nothing left in it is left out rather than shown empty.
        $groups = array();
        $shown  = 0;

        foreach ( \expRADCatalogue::groups() as $key => $group )
        {
            $points = array();
            foreach ( \expRADCatalogue::pointsOf( $key ) as $pointKey => $point )
            {
                if ( !\expRADCatalogue::matches( $point, $filter ) )
                    continue;

                $points[] = array_merge( $point, array( 'key' => $pointKey ) );
            }

            if ( !count( $points ) )
                continue;

            $shown += count( $points );
            $groups[] = array_merge( $group, array( 'key' => $key, 'points' => $points ) );
        }

        // The filter controls, each knowing how many it would show.
        $counts  = \expRADCatalogue::filterCounts();
        $filters = array();
        foreach ( \expRADCatalogue::filters() as $key => $label )
            $filters[] = array( 'key'     => $key,
                                'label'   => $label,
                                'count'   => isset( $counts[$key] ) ? $counts[$key] : 0,
                                'current' => $key === $filter,
                                'url'     => $key === 'all' ? '/setup/rad' : '/setup/rad/(show)/' . $key );

        // The curated list is what somebody reads; the survey is what is actually here. The page starts with the
        // survey's total and the groups it is the sum of, the same figures as setup/radsurvey, exp:rad:survey and
        // the documentation, so that nobody takes the number of explained points for the size of this system.
        $survey = \expRADSurvey::survey();
        $tpl->setVariable( 'rad_numbers', \expRADNumbers::page( $survey ) );
        // Not used by the shipped templates any more; kept for a site's own copy of rad.tpl
        $tpl->setVariable( 'rad_survey', $survey );
        $tpl->setVariable( 'rad_survey_groups', \expRADSurvey::groupCounts( $survey ) );
        $tpl->setVariable( 'rad_groups', $groups );
        $tpl->setVariable( 'rad_mechanisms', \expRADCatalogue::mechanisms() );
        $tpl->setVariable( 'rad_coverage', \expRADCatalogue::coverage() );
        $tpl->setVariable( 'rad_filters', $filters );
        $tpl->setVariable( 'rad_filter', $filter );
        $tpl->setVariable( 'rad_shown', $shown );

        $Result = array();
        $Result['content'] = $tpl->fetch( 'design:setup/rad.tpl' );
        $Result['path'] = array( array( 'url' => false,
                                        'text' => \ezpI18n::tr( 'kernel/setup', 'Rapid Application Development' ) ) );

        return $this->viewResult( isset( $Result ) ? $Result : null, null );
    }
}

}
