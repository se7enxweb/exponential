<?php
/**
 * eZPostgreSQLDB::md5() against a real server: the result is that of PHP's md5(), also in a database without the
 * extension pgcrypto.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZPostgreSQLDBMd5LiveTest extends ezpDatabaseTestCase
{
    protected $insertDefaultData = false;

    protected function setUp(): void
    {
        if ( ezpTestRunner::dsn()->dbsyntax !== 'postgresql' )
            self::markTestSkipped( 'No PostgreSQL server: start tests/runtests.php with the --dsn of one' );
        parent::setUp();
    }

    public function testTheResultIsThatOfPhp()
    {
        $this->assertSameResultAsPhp();
    }

    public function testTheResultIsThatOfPhpWithoutTheExtension()
    {
        $db = $this->sharedFixture;
        $db->query( 'BEGIN' );
        try
        {
            // the rollback brings the extension back for the other tests
            $db->query( 'DROP EXTENSION IF EXISTS pgcrypto CASCADE' );
            $rows = $db->arrayQuery( "SELECT COUNT(*) AS count FROM pg_proc WHERE proname = 'digest'" );
            $this->assertSame( 0, (int)$rows[0]['count'], 'the function of the extension is gone' );

            $this->assertSameResultAsPhp();
        }
        finally
        {
            $db->query( 'ROLLBACK' );
        }
    }

    private function assertSameResultAsPhp()
    {
        $db = $this->sharedFixture;
        foreach ( array( 'news', "gr\u{fc}\u{df}e-\u{65e5}\u{672c}", "it's", '' ) as $text )
        {
            $rows = $db->arrayQuery( 'SELECT ' . $db->md5( "'" . $db->escapeString( $text ) . "'" ) . ' AS hash' );
            $this->assertIsArray( $rows, 'the statement ran' );
            $this->assertSame( md5( $text ), $rows[0]['hash'] );
        }
    }
}
