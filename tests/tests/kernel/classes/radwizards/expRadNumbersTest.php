<?php
/**
 * The extension points in numbers (expRADNumbers, exp:rad:survey): the admin pages, the command, the documentation and
 * share/extension-points.json say the same, and the total can be followed.
 *
 *  RN-01 — The sum of the groups is the total, in the committed numbers and in a report made here
 *  RN-02 — The committed curated numbers are the ones of kernel/setup/expradcatalogue.php
 *  RN-03 — The block "Extension points in numbers" of each of the four pages is the one the committed numbers give
 *  RN-04 — compare(): a wrong sum and a changed curated list fail, a large move is a drift, a small one a note
 *  RN-05 — setup/rad and setup/radsurvey (admin, admin4) show the labelled total before anything else, and the groups
 *  RN-06 — page(): the groups shown add up to the total shown, and what is not added is kept apart
 *  RN-07 — No other page of the documentation repeats a number of extension points, which would go stale
 *  RN-08 — The committed numbers name no extension that is not part of the default installation
 *
 * When RN-02 or RN-03 fails after a change of the catalogue: ./console exp:rad:survey --write-docs --curated-only
 *
 * No database: reads files of the checkout.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expRadWizardTestHelper.php';
require_once __DIR__ . '/../../../../../kernel/setup/expradcatalogue.php';
require_once __DIR__ . '/../../../../../kernel/setup/expradsurvey.php';
require_once __DIR__ . '/../../../../../kernel/setup/expradnumbers.php';
require_once __DIR__ . '/../../../../../kernel/setup/expradsurveymarkdown.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expRadNumbersTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 5 ) . '/';
    }

    private static function committed()
    {
        $numbers = expRADNumbers::committed( self::root() );
        self::assertIsArray( $numbers, expRADNumbers::DATA_FILE . ' is there and is JSON' );

        return $numbers;
    }

    private static function sum( array $groups )
    {
        return array_sum( array_column( $groups, 'count' ) );
    }

    /** A survey with a number for every count, each one different. */
    private static function survey()
    {
        $counts = array();
        $n = 1000;
        foreach ( array_merge( array_keys( expRADSurvey::totalGroups() ), array_keys( expRADNumbers::additional() ) ) as $key )
            $counts[$key] = $n += 7;
        $counts['total'] = 0;
        foreach ( array_keys( expRADSurvey::totalGroups() ) as $key )
            $counts['total'] += $counts[$key];
        $counts += array( 'registry_demo' => 12, 'registry_demo_settings' => 9, 'registry_demo_added' => 3, 'registry_demo_waiting' => 0, 'registry_demo_broken' => 0 );

        return array( 'counts'     => $counts,
                      'registries' => array( 'demo' => array( 'key' => 'demo', 'title' => 'Demo', 'ini' => 'demo.ini', 'description' => '',
                                                              'in_total' => true, 'entries' => array(), 'waiting' => array(), 'broken' => array() ) ) );
    }

    /** RN-01 */
    public function testTheGroupsAddUpToTheTotal()
    {
        $committed = self::committed();
        $this->assertSame( 'total', key( $committed ), 'the total is the first entry' );
        $this->assertSame( self::sum( $committed['groups'] ), $committed['total'] );
        $this->assertSame( array_keys( expRADSurvey::totalGroups() ), array_column( $committed['groups'], 'key' ) );
        $this->assertSame( array_keys( expRADNumbers::additional() ), array_keys( $committed['not_added_to_total'] ) );

        $report = expRADNumbers::report( self::survey() );
        $this->assertSame( self::sum( $report['groups'] ), $report['total'] );
        $this->assertSame( array_keys( $committed ), array_keys( $report ) );
    }

    /** RN-02 */
    public function testTheCuratedNumbersAreTheOnesOfTheCatalogue()
    {
        $coverage = expRADCatalogue::coverage();
        $this->assertSame( array( 'total' => $coverage['total'], 'with_tool' => $coverage['covered'], 'without_tool' => $coverage['total'] - $coverage['covered'] ),
                           self::committed()['curated'], 'refresh with ' . expRADNumbers::REFRESH_CURATED_COMMAND );
    }

    /** RN-03 */
    public function testThePagesSayWhatTheCommittedNumbersSay()
    {
        $committed = self::committed();
        foreach ( expRADSurveyMarkdown::PAGES as $language => $pages )
            foreach ( $pages as $page => $what )
            {
                $text = (string) file_get_contents( self::root() . $page );
                $this->assertSame( trim( expRADSurveyMarkdown::numbers( $committed, $language ) ), expRADSurveyMarkdown::readPart( $text, 'numbers' ),
                                   "$page, refresh with " . expRADNumbers::REFRESH_CURATED_COMMAND );
                foreach ( $what === 'all' ? expRADSurveyMarkdown::PARTS : array() as $part )
                    $this->assertNotEmpty( expRADSurveyMarkdown::readPart( $text, $part ), "$page has the part $part" );
            }
    }

    /** RN-04 */
    public function testCompare()
    {
        $committed = expRADNumbers::report( self::survey() );
        $this->assertSame( array(), expRADNumbers::compare( $committed, $committed ) );

        $move = function ( $by ) use ( $committed ) {
            $current = $committed;
            $current['groups'][0]['count'] += $by;
            $current['total'] += $by;
            return array_unique( array_column( expRADNumbers::compare( $committed, $current ), 'level' ) );
        };
        $this->assertSame( array( 'note' ), $move( 1 ) );
        $this->assertSame( array( 'note' ), $move( -20 ) );
        $this->assertContains( 'drift', $move( (int) ( $committed['groups'][0]['count'] * expRADNumbers::TOLERANCE_GROUP / 100 ) + 2 ) );
        $this->assertSame( array( 'drift' ), $move( $committed['total'] ) );

        $wrongSum = $committed;
        $wrongSum['total']++;
        $this->assertContains( 'fail', array_column( expRADNumbers::compare( $committed, $wrongSum ), 'level' ) );

        $curated = $committed;
        $curated['curated']['with_tool']++;
        $found = expRADNumbers::compare( $committed, $curated );
        $this->assertSame( array( 'fail' ), array_column( $found, 'level' ) );
        $this->assertStringContainsString( expRADNumbers::REFRESH_CURATED_COMMAND, $found[0]['text'] );
    }

    /** RN-05 */
    public function testTheAdminPagesShowTheLabelledTotalFirst()
    {
        foreach ( array( 'admin', 'admin4' ) as $design )
        {
            $part = (string) file_get_contents( self::root() . "design/$design/templates/setup/rad_total.tpl" );
            $this->assertStringContainsString( "{\$rad_numbers.total|wash}</b> {'extension points in this installation'|i18n( 'design/admin/setup/rad' )}", $part );
            $places = array();
            foreach ( array( '$rad_numbers.total', '$rad_numbers.explained', '$rad_numbers.with_tool', '$rad_numbers.groups', 'not added to the total', '$rad_numbers.registries' ) as $needle )
                $places[] = strpos( $part, $needle );
            $this->assertNotContains( false, $places );
            $sorted = $places;
            sort( $sorted );
            $this->assertSame( $sorted, $places, 'total, explained, with a tool, groups, then what is not added' );

            foreach ( array( 'rad', 'radsurvey' ) as $page )
                $this->assertStringContainsString( "{include uri='design:setup/rad_total.tpl' rad_numbers=\$rad_numbers}",
                                                   (string) file_get_contents( self::root() . "design/$design/templates/setup/$page.tpl" ) );
        }
        foreach ( array( 'rad', 'radsurvey' ) as $view )
            $this->assertStringContainsString( "'rad_numbers', \\expRADNumbers::page(", (string) file_get_contents( self::root() . "kernel/private/classes/views/setup/$view.php" ) );
    }

    /** RN-06 */
    public function testTheNumbersOfThePage()
    {
        $survey = self::survey();
        $page   = expRADNumbers::page( $survey );
        $number = function ( $text ) { return (int) preg_replace( '/\D/', '', $text ); };
        $this->assertSame( $survey['counts']['total'], $number( $page['total'] ) );
        $this->assertSame( $survey['counts']['total'], array_sum( array_map( $number, array_column( $page['groups'], 'text' ) ) ) );
        $this->assertSame( array( 'Demo' ), array_column( $page['registries'], 'label' ) );
        $this->assertSame( '7,440', expRADNumbers::format( 7440, ',' ) );
        $this->assertSame( '7.440', expRADNumbers::format( 7440, '.' ) );
        $this->assertSame( '81', expRADNumbers::format( 81, ',' ) );
    }

    /** RN-07 */
    public function testNoOtherPageRepeatsANumber()
    {
        $pages = array();
        foreach ( expRADSurveyMarkdown::PAGES as $list )
            $pages = array_merge( $pages, array_keys( $list ) );

        $found = array();
        foreach ( array( 'doc/eng-us', 'doc/ger-de' ) as $directory )
            foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( self::root() . $directory, FilesystemIterator::SKIP_DOTS ) ) as $file )
            {
                $path = substr( str_replace( '\\', '/', (string) $file ), strlen( self::root() ) );
                // the history says what was true on its day
                if ( substr( $path, -3 ) !== '.md' || in_array( $path, $pages, true ) || preg_match( '#^doc/(eng-us/history|ger-de/geschichte)/#', $path ) )
                    continue;
                // a number of two digits or more; "5. Erweiterungspunkte" is a numbered heading
                if ( preg_match( '/\b[0-9][0-9.,]*[0-9] (extension points|Erweiterungspunkte)\b/', (string) file_get_contents( (string) $file ), $m ) )
                    $found[] = "$path: $m[0]";
            }
        $this->assertSame( array(), $found, 'link to the block "Extension points in numbers" instead of repeating its numbers' );
    }

    /** RN-08 */
    public function testTheCommittedNumbersAreOfADefaultInstallation()
    {
        $installation = self::committed()['installation'];
        $this->assertSame( 'fresh default installation', $installation['kind'] );
        $this->assertNotEmpty( $installation['siteaccess'] );
        $this->assertGreaterThan( 0, $installation['active_extensions'] );
        $this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+/', self::committed()['version'] );
        $this->assertMatchesRegularExpression( '/^\d{4}-\d\d-\d\d$/', self::committed()['counted'] );
    }
}
