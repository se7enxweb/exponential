<?php
/**
 * The MySQL-wire databases that hold data tables, not a site (StarRocks, Apache Doris, Manticore Search), against
 * running servers. Each server is named as in expMySQLWireLiveTest: EXP_TEST_<PROFILE>_HOST (and _PORT, _USER,
 * _PASSWORD or _PASSWORD_FILE, _DATABASE); a profile without one is skipped. The table of the test is expmw_data,
 * created in the database's own dialect and dropped at the end.
 *
 *  MWD-01 - The driver reaches the server of its profile, and recognises it
 *  MWD-02 - A table in the database's dialect: insert, select in order, aggregate, a SELECT ... FOR UPDATE (the
 *           profile leaves the clause out), begin/commit (the profile sends no transaction), drop
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group ezdb
 * @group mysqlwire
 * @group mysqlwire-live
 */

require_once dirname( __DIR__ ) . '/expMySQLWireTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('mysqlwire')]
#[\PHPUnit\Framework\Attributes\Group('mysqlwire-live')]
class expMySQLWireDataTableLiveTest extends PHPUnit\Framework\TestCase
{
    /** The CREATE TABLE of each database ({T}: the table) */
    const CREATE = array(
        'starrocks' => 'CREATE TABLE {T} ( id int NOT NULL, name varchar(100) NOT NULL DEFAULT \'\', n int NOT NULL DEFAULT "0" )
                        PRIMARY KEY (id) DISTRIBUTED BY HASH (id) BUCKETS 1 PROPERTIES ("replication_num" = "1")',
        'doris' => 'CREATE TABLE {T} ( id int NOT NULL, name varchar(100) NOT NULL DEFAULT \'\', n int NOT NULL DEFAULT "0" )
                    UNIQUE KEY (id) DISTRIBUTED BY HASH (id) BUCKETS 1 PROPERTIES ("replication_num" = "1")',
        'manticore' => 'CREATE TABLE {T} ( name string, n int )',
    );

    /** @var expMySQLWireDB|null */
    private $db;

    private $saved;

    public static function profiles()
    {
        $profiles = array();
        foreach ( array_keys( expMySQLWireTestKit::LIVE ) as $profile )
            if ( expMySQLWireProfile::get( $profile )['level'] === 'datatable' )
                $profiles[$profile] = array( $profile );
        return $profiles;
    }

    protected function tearDown(): void
    {
        if ( $this->db )
        {
            $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
            try { $this->db->query( 'DROP TABLE IF EXISTS expmw_data' ); } catch ( Exception $e ) {}
            $this->db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
            $this->db->close();
            $this->db = null;
        }
        if ( $this->saved !== null )
            expMySQLWireTestKit::restoreDebug( $this->saved );
        $this->saved = null;
    }

    private function connect( $profile )
    {
        $this->saved = expMySQLWireTestKit::quietDebug();
        // Manticore has no databases: the tables are global, the name is ignored
        $db = expMySQLWireTestKit::liveDriver( $profile );
        if ( !$db instanceof expMySQLWireDB )
            $this->markTestSkipped( $db );
        $this->db = $db;
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        $db->query( 'DROP TABLE IF EXISTS expmw_data' );
        return $db;
    }

    /** MWD-01 */
    #[\PHPUnit\Framework\Attributes\DataProvider('profiles')]
    public function testReachesAndRecognisesItsServer( $profile )
    {
        $db = $this->connect( $profile );
        $this->assertTrue( $db->isConnected() );
        $this->assertSame( $profile, $db->detectServerProfile() );
    }

    /** MWD-02 */
    #[\PHPUnit\Framework\Attributes\DataProvider('profiles')]
    public function testDataTable( $profile )
    {
        $db = $this->connect( $profile );
        $db->query( str_replace( '{T}', 'expmw_data', self::CREATE[$profile] ) );
        $db->query( "INSERT INTO expmw_data (id, name, n) VALUES (1, 'Grüße', 10), (2, 'two', 20), (3, 'three', 30)" );

        $rows = $db->arrayQuery( 'SELECT id, name, n FROM expmw_data ORDER BY id' );
        $this->assertCount( 3, $rows );
        $this->assertSame( 'Grüße', $rows[0]['name'] );
        $this->assertSame( '3', (string)$rows[2]['id'] );
        $rows = $db->arrayQuery( 'SELECT id FROM expmw_data ORDER BY n DESC, id', array( 'limit' => 1, 'offset' => 1 ) );
        // the rows of a page are keyed from the offset on, as with MySQL
        $this->assertCount( 1, $rows );
        $this->assertSame( '2', (string)reset( $rows )['id'] );
        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS c, SUM(n) AS s FROM expmw_data' );
        $this->assertSame( 3, (int)$rows[0]['c'] );
        $this->assertSame( 60, (int)$rows[0]['s'] );
        $this->assertCount( 1, $db->arrayQuery( 'SELECT id FROM expmw_data WHERE id = 2 FOR UPDATE' ) );

        $db->begin();
        $db->query( "INSERT INTO expmw_data (id, name, n) VALUES (4, 'four', 40)" );
        $db->commit();
        $rows = $db->arrayQuery( 'SELECT COUNT(*) AS c FROM expmw_data' );
        $this->assertSame( 4, (int)$rows[0]['c'] );

        $db->query( 'DROP TABLE expmw_data' );
        $names = array();
        foreach ( $db->arrayQuery( 'SHOW TABLES' ) as $row )
            $names[] = (string)reset( $row );
        $this->assertNotContains( 'expmw_data', $names );
    }
}
