<?php
/**
 * File containing the eZContentObjectTreeNodeLikeFilterLiveTest class
 *
 * The like and not_like attribute filter of eZContentObjectTreeNode on the database of the test installation:
 * articles below a throwaway folder carry the fixture texts as titles, and the filters on article/title and on the
 * built-in name field are read by the names they return, never by a count. The cases that need MySQL or MariaDB
 * (a value that would end the SQL string literal, the session mode NO_BACKSLASH_ESCAPES) are skipped on other
 * drivers.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expContentModelLiveTestCase.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZContentObjectTreeNodeLikeFilterLiveTest extends expContentModelLiveTestCase
{
    private static $titles = array( 'sale 100% sure', 'sale 1000 sure', "d\\'arc", "d'arc", 'darc', 'ends with \\', 'ends with x',
                                    'a*bcd', 'axbcd', '50%_off', '50%xoff', '50abcoff', 'c:\\temp one', 'c:temp one' );

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        foreach ( self::$titles as $title )
            static::createObject( 'article', static::$root['node'], array( 'title' => $title ) );
    }

    private function names( $field, $type, $value )
    {
        $rows = eZContentObjectTreeNode::subTreeByNodeID( array( 'AttributeFilter' => array( array( $field, $type, $value ) ),
                                                                 'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'article' ),
                                                                 'SortBy' => array( 'name', true ) ), static::$root['node'] );
        $names = static::namesOf( is_array( $rows ) ? $rows : array() );
        sort( $names, SORT_STRING );
        return $names;
    }

    private function requireMySQL()
    {
        if ( strpos( strtolower( eZDB::instance()->databaseName() ), 'mysql' ) === false )
            $this->markTestSkipped( 'needs a MySQL or MariaDB database' );
    }

    public static function fieldProvider()
    {
        return array( 'article title' => array( 'article/title' ), 'object name' => array( 'name' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testLiteralPercent( $field )
    {
        $this->assertSame( array( 'sale 100% sure' ), $this->names( $field, 'like', '*100%*' ) );
        $others = $this->names( $field, 'not_like', '*100%*' );
        $this->assertNotContains( 'sale 100% sure', $others );
        $this->assertContains( 'sale 1000 sure', $others );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testEscapedAsterisk( $field )
    {
        $this->assertSame( array( 'a*bcd' ), $this->names( $field, 'like', 'a\*b*' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testPercentAndUnderscore( $field )
    {
        $this->assertSame( array( '50%_off', '50%xoff' ), $this->names( $field, 'like', '50%_off' ) );
        $this->assertSame( array( '50%_off' ), $this->names( $field, 'like', '50\%\_off' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testBackslashBeforeOtherCharacter( $field )
    {
        $this->assertSame( array( 'c:\\temp one' ), $this->names( $field, 'like', 'c:\\temp*' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testBackslashBeforeQuote( $field )
    {
        $this->requireMySQL();
        $this->assertSame( array( "d\\'arc" ), $this->names( $field, 'like', "d\\'arc" ) );
        $others = $this->names( $field, 'not_like', "d\\'arc" );
        $this->assertNotContains( "d\\'arc", $others );
        $this->assertContains( "d'arc", $others );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testTrailingBackslash( $field )
    {
        $this->requireMySQL();
        $this->assertSame( array( 'ends with \\' ), $this->names( $field, 'like', 'ends with \\' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('fieldProvider')]
    public function testWithoutBackslashEscapes( $field )
    {
        $this->requireMySQL();
        $db = eZDB::instance();
        $rows = $db->arrayQuery( 'SELECT @@SESSION.sql_mode AS mode' );
        $original = $rows[0]['mode'];
        try
        {
            $db->query( "SET SESSION sql_mode = CONCAT_WS( ',', NULLIF( @@SESSION.sql_mode, '' ), 'NO_BACKSLASH_ESCAPES' )" );
            $this->assertSame( '\\', $db->escapeString( '\\' ), 'precondition: the session does not escape a backslash' );
            $this->assertSame( array( 'sale 100% sure' ), $this->names( $field, 'like', '*100%*' ) );
            $this->assertSame( array( "d\\'arc" ), $this->names( $field, 'like', "d\\'arc" ) );
            $this->assertSame( array( 'ends with \\' ), $this->names( $field, 'like', 'ends with \\' ) );
            $this->assertSame( array( '50%_off' ), $this->names( $field, 'like', '50\%\_off' ) );
            $notLike = $this->names( $field, 'not_like', "d\\'arc" );
            $this->assertNotContains( "d\\'arc", $notLike );
            $this->assertContains( "d'arc", $notLike );
        }
        finally
        {
            $db->query( "SET SESSION sql_mode = '" . $db->escapeString( $original ) . "'" );
        }
    }
}
