<?php
/**
 * @description List the custom tags stored content uses: occurrences, objects, attributes with sample values and a guessed type, and whether the site defines each tag (listed, library, alias, unknown)
 * @alias exp:customtag:scan
 *
 * File containing the exp:customtag:scan command (bin/php/expcustomtagscan.php); guides:
 * doc/eng-us/guides/custom-tags-developer.md and, for the usage report, doc/eng-us/features/6.0/custom-tag-admin.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcustomtagscan extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "List the custom tags the published content uses (reads only)\n" .
                                               "For each tag: occurrences, objects, the attributes seen with sample values and a guessed type, and\n" .
                                               "whether the siteaccess defines it: listed, library, alias or unknown.\n" .
                                               "\n" .
                                               "./console exp:customtag:scan --siteaccess=site\n" .
                                               "./console exp:customtag:scan --siteaccess=site --unknown      # only tags the site does not define\n" .
                                               "./console exp:customtag:scan --siteaccess=site --json\n" .
                                               "./console exp:customtag:scan --siteaccess=site --usage        # the usage report of Setup > Custom tags\n" .
                                               "./console exp:customtag:scan --siteaccess=site --save         # and keep it for the admin page\n" .
                                               "\n" .
                                               "Exit code: 0; 1 with --unknown or --fail-on-unknown when there are unknown tags.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[json][unknown][usage][save][fail-on-unknown]', '',
                                   array( 'json' => 'print JSON',
                                          'unknown' => 'only the tags the site does not define',
                                          'usage' => 'the usage report: uses and objects per tag, aliases, unknown tags, library tags used but switched off',
                                          'save' => 'keep the usage report for the usage page of Setup > Custom tags (implies --usage)',
                                          'fail-on-unknown' => 'exit with 1 when the usage report has unknown tags (implies --usage)' ) );
        if ( !empty( $options['usage'] ) || !empty( $options['save'] ) || !empty( $options['fail-on-unknown'] ) )
        {
            $this->usage( $options );
            return;
        }
        $scanner = new \expCustomTagScanner();
        $scanner->scanDatabase();
        $report = $scanner->report();
        if ( !empty( $options['unknown'] ) )
            $report['tags'] = array_values( array_filter( $report['tags'], function ( $tag ) { return $tag['status'] === 'unknown'; } ) );
        $cli = $this->cli();
        if ( !empty( $options['json'] ) )
            $cli->output( json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
        {
            $cli->output( sprintf( '%d rich texts with custom tags read, %d unreadable', $report['texts'], $report['unreadable'] ) );
            foreach ( $report['tags'] as $tag )
            {
                $cli->output( sprintf( '%-40s %-8s %7d occurrences in %d objects%s', $tag['name'], $tag['status'], $tag['occurrences'], $tag['objects'],
                                       $tag['status'] === 'alias' ? ' -> ' . $tag['canonical'] : '' ) );
                foreach ( $tag['attributes'] as $attribute )
                    $cli->output( sprintf( '    %-32s %-8s %6d%s  %s', $attribute['name'], $attribute['type'], $attribute['count'],
                                           $attribute['declared'] ? '' : ' (not declared)', implode( ' | ', $attribute['samples'] ) ) );
            }
        }
        $this->shutdown( !empty( $options['unknown'] ) && $report['tags'] ? 1 : 0 );
    }

    /**
     * The usage report (expCustomTagUsage), the one the admin page customtag/usage shows.
     *
     * @param array $options
     */
    protected function usage( $options )
    {
        $cli = $this->cli();
        $report = \expCustomTagUsage::scan();
        if ( !empty( $options['save'] ) && !\expCustomTagUsage::save( $report ) )
            $this->warning( 'The report could not be kept in ' . \expCustomTagUsage::reportFile() );
        if ( !empty( $options['unknown'] ) )
            $report['rows'] = array_filter( $report['rows'], function ( $row ) { return !$row['defined']; } );
        if ( !empty( $options['json'] ) )
            $cli->output( json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
        else
        {
            $cli->output( sprintf( '%d rich text attributes, %d with custom tags, %d uses of %d tags', $report['attributes'],
                                   $report['attributes_with_tags'], $report['uses'], count( $report['tags'] ) ) );
            foreach ( $report['rows'] as $row )
            {
                $state = array();
                if ( !$row['defined'] )
                    $state[] = 'unknown';
                if ( $row['alias_of'] !== '' )
                    $state[] = 'alias of ' . $row['alias_of'];
                if ( $row['library'] )
                    $state[] = $row['off'] ? 'library, switched off' : 'library';
                $cli->output( sprintf( '%-40s %7d uses in %d objects  %s', $row['name'], $row['count'], $row['objects'],
                                       $state ? implode( ', ', $state ) : '-' ) );
            }
            if ( $report['unknown'] )
                $cli->output( 'Unknown (not in content.ini, rendered as plain text): ' . implode( ' ', $report['unknown'] ) );
            if ( $report['off'] )
                $cli->output( 'Used but switched off (still rendered, not offered for new content): ' . implode( ' ', $report['off'] ) );
        }
        $failOnUnknown = !empty( $options['unknown'] ) || !empty( $options['fail-on-unknown'] );
        $this->shutdown( $failOnUnknown && $report['unknown'] ? 1 : 0 );
    }
}

}
