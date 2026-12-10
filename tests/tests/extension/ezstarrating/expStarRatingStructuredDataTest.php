<?php
/**
 * The star rating's structured data (ezstarrating 6.0.24, sevenx_themes_simple 1.0.35): no rating view writes the
 * hReview aggregate microformat any more, which Google Search Console reported as the critical review snippet issues
 * "Item does not support reviews", "Missing field rating" and "Value in property votes must be positive". A rating is
 * described only as a schema.org AggregateRating in JSON-LD, when ezstarrating.ini [StructuredData] maps the class to
 * a type Google supports reviews for and the rating has votes; off as shipped. No database or siteaccess; skipped for
 * an extension that is not installed or a release before the change.
 *
 *  SD-01  the rating views of ezstarrating and of the simple theme carry no microformat class and use
 *         ezsr_structured_data
 *  SD-02  the shipped settings are off and map no class
 *  SD-03  the rules: only a mapped class with a supported type, nothing without votes, every required field, JSON
 *         that cannot close its script element
 *
 * Run: php vendor/bin/phpunit --testsuite ezstarrating
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expStarRatingStructuredDataTest extends PHPUnit\Framework\TestCase
{
    private static function root()
    {
        return dirname( __DIR__, 4 );
    }

    private function requireRelease()
    {
        $class = self::root() . '/extension/ezstarrating/classes/ezsrstructureddata.php';
        if ( !is_file( self::root() . '/extension/ezstarrating/extension.xml' ) )
            $this->markTestSkipped( 'extension/ezstarrating is not installed' );
        if ( !is_file( $class ) )
            $this->markTestSkipped( 'extension/ezstarrating is a release before 6.0.24 (no structured data)' );
        require_once $class;
    }

    /** SD-01 */
    public function testNoRatingViewWritesTheMicroformat()
    {
        $this->requireRelease();
        $views = array( 'extension/ezstarrating/design/standard/templates/content/datatype/view/ezsrrating.tpl' );
        $theme = 'extension/sevenx_themes_simple/design/simple/templates/content/datatype/view/ezsrrating.tpl';
        if ( is_file( self::root() . '/' . $theme ) && strpos( file_get_contents( self::root() . '/' . $theme ), 'ezsr_structured_data' ) !== false )
            $views[] = $theme;
        foreach ( $views as $view )
        {
            $source = file_get_contents( self::root() . '/' . $view );
            foreach ( array( 'hreview', 'class="item', 'class="fn', 'class="rating', 'class="votes', 'class="average', 'data-vocabulary', 'itemprop' ) as $marker )
                $this->assertStringNotContainsString( $marker, $source, "$view: $marker" );
            $this->assertStringContainsString( 'ezsr_structured_data( $attribute )', $source, $view );
            $this->assertStringContainsString( '<script type="application/ld+json">', $source, $view );
        }
    }

    /** SD-02 */
    public function testTheShippedSettingsAreOff()
    {
        $this->requireRelease();
        $ini = file_get_contents( self::root() . '/extension/ezstarrating/settings/ezstarrating.ini' );
        $this->assertMatchesRegularExpression( '/^Enabled=false$/m', $ini );
        $this->assertDoesNotMatchRegularExpression( '/^ItemTypes\[[a-z_0-9]+\]=/m', $ini );
    }

    /** SD-03 */
    public function testTheRules()
    {
        $this->requireRelease();
        $settings = array( 'Enabled' => 'true', 'ItemTypes' => array( 'product' => 'Product', 'article' => 'Article' ), 'SupportedTypes' => array() );
        $this->assertSame( 'Product', ezsrStructuredData::itemType( 'product', $settings ) );
        $this->assertNull( ezsrStructuredData::itemType( 'article', $settings ), 'Article does not support reviews' );
        $this->assertNull( ezsrStructuredData::itemType( 'folder', $settings ) );
        $this->assertNull( ezsrStructuredData::itemType( 'product', array( 'Enabled' => 'false' ) + $settings ) );

        $this->assertNull( ezsrStructuredData::build( 'Product', 'Lamp', 0, 0 ), 'no votes, no rating' );
        $item = ezsrStructuredData::build( 'Product', 'Lamp </script>', 4.25, 3 );
        $rating = $item['aggregateRating'];
        $this->assertSame( 'AggregateRating', $rating['@type'] );
        $this->assertSame( 3, $rating['ratingCount'] );
        $this->assertSame( 5, $rating['bestRating'] );
        $this->assertSame( 1, $rating['worstRating'] );
        $this->assertGreaterThanOrEqual( 1, $rating['ratingValue'] );
        $this->assertStringNotContainsString( '<', ezsrStructuredData::encode( $item ) );
    }
}
