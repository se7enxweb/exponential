<?php
/**
 * ezoe::browse takes only plain node sort fields from the request's SortBy, without a database:
 *
 *  BS-01 - a field, a pair and a list of pairs become the sort array of subTree(); the direction is a boolean
 *  BS-02 - anything else (an unknown field, an attribute sort, SQL text, a non-string, too many pairs) gives the
 *          parent node's own sort order
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ezoeBrowseSortByTest extends PHPUnit\Framework\TestCase
{
    private static $default = array( array( 'priority', true ) );

    public static function setUpBeforeClass(): void
    {
        $root = dirname( __DIR__, 4 );
        if ( !class_exists( 'ezjscServerFunctions' ) )
            require_once $root . '/extension/ezjscore/classes/ezjscserverfunctions.php';
        if ( !class_exists( 'ezoeServerFunctions' ) )
            require_once $root . '/extension/ezoe/classes/ezoeserverfunctions.php';
    }

    private function sortBy( $value )
    {
        $method = new ReflectionMethod( 'ezoeServerFunctions', 'browseSortBy' );
        if ( PHP_VERSION_ID < 80100 )
            $method->setAccessible( true );
        return $method->invoke( null, $value, self::$default );
    }

    /** BS-01 */
    public function testPlainSortFields()
    {
        $this->assertSame( array( 'published', true ), $this->sortBy( 'published' ) );
        $this->assertSame( array( 'name', false ), $this->sortBy( array( 'name', '0' ) ) );
        $this->assertSame( array( 'modified', false ), $this->sortBy( array( 'modified', 'desc' ) ) );
        $this->assertSame( array( 'modified', true ), $this->sortBy( array( 'modified', '1' ) ) );
        $this->assertSame( array( array( 'class_identifier', true ), array( 'name', false ) ),
                           $this->sortBy( array( array( 'class_identifier', '1' ), array( 'name', 'false' ) ) ) );
    }

    public static function refused()
    {
        return array(
            'unknown field' => array( 'nope' ),
            'sql text' => array( 'path_string; DROP TABLE ezuser' ),
            'sql in a pair' => array( array( 'published DESC, (SELECT 1)', '1' ) ),
            'attribute sort' => array( array( 'attribute', true, '1 OR 1=1' ) ),
            'state sort' => array( array( 'state', true, '1' ) ),
            'not a string' => array( array( array( 1, true ) ) ),
            'empty list' => array( array() ),
            'too many pairs' => array( array_fill( 0, 6, array( 'name', true ) ) ),
            'number' => array( 5 ),
        );
    }

    /**
     * BS-02
     * @dataProvider refused
     */
    #[PHPUnit\Framework\Attributes\DataProvider( 'refused' )]
    public function testAnythingElseGivesTheNodesOwnOrder( $value )
    {
        $this->assertSame( self::$default, $this->sortBy( $value ) );
    }
}
