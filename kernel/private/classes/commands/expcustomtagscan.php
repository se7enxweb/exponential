<?php
/**
 * @description List the custom tags stored content uses: occurrences, objects, attributes with sample values and a guessed type, and whether the site defines each tag (listed, library, alias, unknown)
 * @alias exp:customtag:scan
 *
 * File containing the exp:customtag:scan command (bin/php/expcustomtagscan.php); guide: doc/eng-us/guides/custom-tags-developer.md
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
                                               "\n" .
                                               "Exit code: 0; 1 with --unknown when there are unknown tags.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[json][unknown]', '', array( 'json' => 'print JSON', 'unknown' => 'only the tags the site does not define' ) );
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
}

}
