<?php
/**
 * @description Which custom tags the published content uses: counts, objects, unknown tags, tags used but switched off
 * @alias exp:customtag:scan
 *
 * File containing the exp:customtag:scan command (bin/php/expcustomtagscan.php); guide:
 * doc/eng-us/features/6.0/custom-tag-admin.md ("Usage report")
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcustomtagscan extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    /** --fail-on-unknown and a tag content.ini does not define is used */
    const EXIT_UNKNOWN = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Show which custom tags the published content uses\n" .
                                               "Reads the current version of every rich text attribute (read only) and counts its custom tags\n" .
                                               "against the content.ini of the siteaccess: uses and objects per tag, tags content.ini does not\n" .
                                               "define (they render as plain text), aliases and library tags that are used but switched off.\n" .
                                               "\n" .
                                               "./console exp:customtag:scan --siteaccess=site\n" .
                                               "./console exp:customtag:scan --format=json\n" .
                                               "./console exp:customtag:scan --save        (the report of Setup > Custom tags > Usage)\n" .
                                               "\n" .
                                               "Exit code: 0 done; 1 --fail-on-unknown and an unknown tag is used; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[format:][save][fail-on-unknown]', '',
                                   array( 'format' => 'text (the default) or json',
                                          'save' => 'keep the report for the usage page of Setup > Custom tags',
                                          'fail-on-unknown' => 'exit with 1 when a tag content.ini does not define is used' ) );
        $format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( $format !== 'text' && $format !== 'json' )
        {
            $this->error( "FAIL --format must be text or json: $format" );
            $this->shutdown( self::EXIT_USAGE );
        }
        $report = \expCustomTagUsage::scan();
        if ( !empty( $options['save'] ) && !\expCustomTagUsage::save( $report ) )
            $this->warning( 'The report could not be kept in ' . \expCustomTagUsage::reportFile() );
        if ( $format === 'json' )
            $this->cli()->output( json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
            $this->text( $report );
        $this->shutdown( !empty( $options['fail-on-unknown'] ) && $report['unknown'] ? self::EXIT_UNKNOWN : self::EXIT_OK );
    }

    /**
     * @param array $report
     */
    protected function text( array $report )
    {
        $this->output( sprintf( '%d rich text attributes, %d with custom tags, %d uses of %d tags', $report['attributes'],
                                $report['attributes_with_tags'], $report['uses'], count( $report['rows'] ) ) );
        if ( !$report['rows'] )
            return;
        $this->output( sprintf( '%-40s %7s %7s  %s', 'tag', 'uses', 'objects', 'state' ) );
        foreach ( $report['rows'] as $row )
        {
            $state = array();
            if ( !$row['defined'] )
                $state[] = 'unknown';
            if ( $row['alias_of'] !== '' )
                $state[] = 'alias of ' . $row['alias_of'];
            if ( $row['library'] )
                $state[] = $row['off'] ? 'library, switched off' : 'library';
            $this->output( sprintf( '%-40s %7d %7d  %s', $row['name'], $row['count'], $row['objects'], $state ? implode( ', ', $state ) : '-' ) );
        }
        if ( $report['unknown'] )
            $this->output( 'Unknown (not in content.ini, rendered as plain text): ' . implode( ' ', $report['unknown'] ) );
        if ( $report['off'] )
            $this->output( 'Used but switched off (still rendered, not offered for new content): ' . implode( ' ', $report['off'] ) );
    }
}

}
