<?php
/**
 * The search index writes the words of an object in portions every database takes.
 *
 *  IC-01 - SQL Server: every portion is small enough for the driver to bind its values (2,000 at most)
 *  IC-02 - Oracle: 250 rows a statement; the others: one statement
 *  IC-03 - No row is lost and the order stays
 *  IC-04 - The name the SQL Server driver gives itself is the one the search engine looks for
 *
 * No database. Run: php vendor/bin/phpunit tests/tests/kernel/search/eZSearchEngineInsertChunksTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZSearchEngineInsertChunksTest extends PHPUnit\Framework\TestCase
{
    /** IC-01 */
    public function testSQLServerBindsEveryPortion()
    {
        $chunks = eZSearchEngine::insertChunks( $this->sqlServer(), $this->rows( 400 ) );
        $this->assertCount( 3, $chunks );
        foreach ( $chunks as $chunk )
        {
            $sql = 'INSERT INTO ezsearch_object_word_link ( word_id ) VALUES ' . implode( ', ', $chunk );
            $bound = expSQLServerDialect::parameterize( $sql );
            $this->assertNotNull( $bound );
            $this->assertCount( 12 * count( $chunk ), $bound[1] );
        }
    }

    /** IC-01 */
    public function testSQLServerBindsEveryPortionWithTheLanguage()
    {
        $chunks = eZSearchEngine::insertChunks( $this->sqlServer(), $this->rows( 400, 13 ), true );
        $this->assertSame( array( 150, 150, 100 ), array_map( 'count', $chunks ) );
        foreach ( $chunks as $chunk )
        {
            $bound = expSQLServerDialect::parameterize( 'INSERT INTO ezsearch_object_word_link ( word_id ) VALUES ' . implode( ', ', $chunk ) );
            $this->assertNotNull( $bound );
            $this->assertCount( 13 * count( $chunk ), $bound[1] );
        }
    }

    /** IC-02 */
    public function testTheOtherDatabases()
    {
        $this->assertSame( array( 250, 150 ), array_map( 'count', eZSearchEngine::insertChunks( 'oracle', $this->rows( 400 ) ) ) );
        $this->assertSame( array( 400 ), array_map( 'count', eZSearchEngine::insertChunks( 'postgresql', $this->rows( 400 ) ) ) );
        $this->assertSame( array(), eZSearchEngine::insertChunks( 'mysql', array() ) );
    }

    /** IC-03 */
    public function testEveryRowInItsOrder()
    {
        $rows = $this->rows( 400 );
        $this->assertSame( $rows, array_merge( ...eZSearchEngine::insertChunks( $this->sqlServer(), $rows ) ) );
    }

    /** IC-04 */
    public function testTheSearchEngineKnowsTheDriver()
    {
        $this->assertTrue( eZSearchEngine::writesInBlocks( $this->sqlServer() ) );
        $this->assertFalse( eZSearchEngine::writesInBlocks( 'another database' ) );
    }

    /** What databaseName() of the driver says, without a connection */
    private function sqlServer()
    {
        return ( new ReflectionClass( 'expSQLServerDB' ) )->newInstanceWithoutConstructor()->databaseName();
    }

    private function rows( $count, $values = 12 )
    {
        $rows = array();
        for ( $i = 0; $i < $count; $i++ )
            $rows[] = "( '$i'" . str_repeat( ", '0'", $values - 1 ) . ' )';
        return $rows;
    }
}
