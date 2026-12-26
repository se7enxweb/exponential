<?php
/**
 * The usage report of Setup > Custom tags (customtag/usage): the last scan of exp:customtag:scan --save, or a scan
 * started here (ScanButton): uses and objects per tag, tags content.ini does not define (they render as plain text),
 * aliases, and library tags that are used but switched off. Read only for the content. Policy customtag/manage.
 *
 * Guide: doc/eng-us/features/6.0/custom-tag-admin.md ("Usage report")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\View\Kernel\Customtag
{

class Usage extends Page
{
    public function run( array $scope )
    {
        $Params = $scope['Params'];
        if ( \expViewParameters::isPost() && isset( $_POST['ScanButton'] ) )
        {
            $report = \expCustomTagUsage::scan();
            if ( \expCustomTagUsage::save( $report ) )
                self::remember( 'ok', \ezpI18n::tr( 'kernel/customtag', 'The content was scanned: %attributes rich text attributes, %uses uses of custom tags.', null,
                                                    array( '%attributes' => $report['attributes'], '%uses' => $report['uses'] ) ) );
            else
                self::remember( 'bad', \ezpI18n::tr( 'kernel/customtag', 'The report could not be kept in %file.', null, array( '%file' => \expCustomTagUsage::reportFile() ) ) );
            \expViewParameters::redirect( 'customtag/usage' );
            return null;
        }
        $report = \expCustomTagUsage::load();
        $tpl = \eZTemplate::factory();
        $tpl->setVariable( 'report', $report );
        $tpl->setVariable( 'rows', $report ? array_values( $report['rows'] ) : array() );
        return self::page( 'usage', $tpl, array( array( 'url' => false, 'text' => \ezpI18n::tr( 'kernel/customtag', 'Usage' ) ) ) );
    }
}

}
