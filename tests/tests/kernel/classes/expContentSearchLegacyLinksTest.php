<?php
/**
 * Links to the search in the form before 6.0.15 (content/search?SearchText=...) and the links of saved searches
 * and their alerts, without a database. The search page of 6.0.15 takes its search as view parameters only
 * (/(text)/easter/(section)/1); such a link showed an empty search form.
 *
 *  SL-01 - legacyQuerySuffix(): the query string names of the search as view parameters, lists joined by commas,
 *          other names left out, '' for none
 *  SL-02 - viewAddress(): a content/search address with a query string as view parameters; any other address as is
 *  SL-03 - the search view answers such a GET with a 303 to the view parameters (never a POST, never an address
 *          that has view parameters, never the browse window), before it reads the view parameters
 *  SL-04 - the alert notification links its saved search through viewAddress(); the search statistics link
 *          their "Search now" as view parameters
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expContentSearchLegacyLinksTest extends PHPUnit\Framework\TestCase
{
    /** SL-01 */
    public function testQueryNamesBecomeViewParameters()
    {
        $this->assertSame( '/(text)/cookie%20policy/(section)/1/(subtree)/2',
                           expContentSearchFilters::legacyQuerySuffix( array( 'SearchText' => 'cookie policy', 'SectionID' => '1', 'SubTreeArray' => '2' ) ) );
        $this->assertSame( '/(text)/x/(class)/2,16/(subtree)/43',
                           expContentSearchFilters::legacyQuerySuffix( array( 'SearchText' => 'x', 'ClassID' => array( '2', '', '16' ), 'SubTreeArray' => array( 43 ), 'Other' => 'y' ) ) );
        $this->assertSame( '/(text)/a~2Fb', expContentSearchFilters::legacyQuerySuffix( array( 'SearchText' => 'a/b' ) ), 'escaped as the page writes it' );
        $this->assertSame( '', expContentSearchFilters::legacyQuerySuffix( array( 'Other' => 'y', 'SearchText' => '  ' ) ) );
        $this->assertSame( '', expContentSearchFilters::legacyQuerySuffix( array() ) );
    }

    /** SL-02 */
    public function testSavedSearchAddresses()
    {
        $this->assertSame( 'content/search/(text)/news/(section)/1', expContentSearchFilters::viewAddress( 'content/search?SearchText=news&SectionID=1' ) );
        $this->assertSame( '/content/search/(text)/a%20%26%20b', expContentSearchFilters::viewAddress( '/content/search?SearchText=a%20%26%20b' ) );
        $this->assertSame( 'content/search/(text)/news', expContentSearchFilters::viewAddress( 'content/search/(text)/news' ) );
        $this->assertSame( 'setup/info?SearchText=x', expContentSearchFilters::viewAddress( 'setup/info?SearchText=x' ) );
        $this->assertSame( 'content/search', expContentSearchFilters::viewAddress( 'content/search?Other=1' ) );
    }

    /** SL-03 */
    public function testTheSearchViewRedirectsTheOldForm()
    {
        $code = file_get_contents( dirname( __DIR__, 4 ) . '/kernel/private/classes/views/content/search.php' );
        $redirect = strpos( $code, "\\expContentSearchFilters::legacyQuerySuffix( \$_GET )" );
        $this->assertNotFalse( $redirect );
        $this->assertStringContainsString( "if ( !\\expViewParameters::isPost() && empty( \$scope['Params']['UserParameters'] ) && !isset( \$_GET['Mode'] ) )", $code );
        $this->assertStringContainsString( "\\expViewParameters::redirect( 'content/search' . \$legacySuffix );", $code );
        $this->assertLessThan( strpos( $code, "\\expContentSearchFilters::useViewParameters( \$scope['Params'] );" ), $redirect );
        // a 303 sent directly, which never carries the query string over (a module redirect would, and loop)
        $helper = file_get_contents( dirname( __DIR__, 4 ) . '/kernel/classes/expviewparameters.php' );
        $this->assertMatchesRegularExpression( "/eZHTTPTool::redirect\\( \\\$target, array\\(\\), '303 See Other', false \\);/", $helper );
    }

    /** SL-04 */
    public function testAlertAndStatisticsLinks()
    {
        $root = dirname( __DIR__, 4 );
        $type = file_get_contents( $root . '/kernel/classes/usernotification/expsearchalertnotificationtype.php' );
        $this->assertStringContainsString( 'expContentSearchFilters::viewAddress( $uris[$id] )', $type );
        $stats = file_get_contents( $root . '/kernel/private/classes/views/search/stats.php' );
        $this->assertStringContainsString( "\\expViewParameters::suffix( array( 'text' => (string)\$row['phrase'] ) )", $stats );
        $this->assertStringNotContainsString( "'?SearchText='", $stats );
    }
}

?>
