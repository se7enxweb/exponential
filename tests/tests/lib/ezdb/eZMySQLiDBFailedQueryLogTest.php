<?php
/**
 * File containing the eZMySQLiDBFailedQueryLogTest class.
 *
 * A failed statement on MySQL logs and throws the database's reason without the values it repeats: the duplicate
 * entry of a unique key shows as "Duplicate entry ? for key ...", with the standard error handling as well as with
 * exceptions.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 * @group database
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZMySQLiDBFailedQueryLogTest extends ezpDatabaseTestCase
{
    const ADDRESS = 'jane@example.invalid';

    /** @var int */
    protected $reportMode;
    /** @var array */
    protected $debugStrings;
    /** @var array */
    protected $debugEnabled;
    /** @var bool */
    protected $prepared = false;

    protected function setUp(): void
    {
        if ( !in_array( ezpTestRunner::dsn()->dbsyntax, array( 'mysql', 'mysqli' ) ) )
            self::markTestSkipped( "Not running MySQL nor MysQLi, skipping" );

        parent::setUp();

        $db = eZDB::instance();
        $this->reportMode = ( new mysqli_driver() )->report_mode;
        $this->debugStrings = eZDebug::instance()->DebugStrings;
        $this->debugEnabled = array_key_exists( 'eZDebugEnabled', $GLOBALS ) ? array( $GLOBALS['eZDebugEnabled'] ) : null;

        $this->prepared = true;
        $db->query( 'DROP TABLE IF EXISTS ezt_failed_query' );
        $db->query( 'CREATE TABLE ezt_failed_query ( id INT PRIMARY KEY, email VARCHAR(100) UNIQUE )' );
        $db->query( "INSERT INTO ezt_failed_query ( id, email ) VALUES ( 1, '" . self::ADDRESS . "' )" );
    }

    protected function tearDown(): void
    {
        if ( $this->prepared )
        {
            $db = eZDB::instance();
            $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
            mysqli_report( $this->reportMode );
            eZDebug::instance()->DebugStrings = $this->debugStrings;
            if ( $this->debugEnabled === null )
                unset( $GLOBALS['eZDebugEnabled'] );
            else
                $GLOBALS['eZDebugEnabled'] = $this->debugEnabled[0];
            $db->query( 'DROP TABLE IF EXISTS ezt_failed_query' );
        }
        parent::tearDown();
    }

    public function testExceptionModeLogsAndThrowsWithoutTheValue()
    {
        $db = eZDB::instance();
        $db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
        eZDebug::instance()->DebugStrings = array();
        $GLOBALS['eZDebugEnabled'] = true;

        try
        {
            $db->query( "INSERT INTO ezt_failed_query ( id, email ) VALUES ( 2, '" . self::ADDRESS . "' )" );
            self::fail( 'The duplicate entry was accepted' );
        }
        catch ( eZDBException $e )
        {
            self::assertStringContainsString( 'Duplicate entry ?', $e->getMessage() );
            self::assertStringContainsString( 'for key', $e->getMessage() );
            self::assertStringNotContainsString( self::ADDRESS, $e->getMessage() );
        }

        $logged = '';
        foreach ( eZDebug::instance()->DebugStrings as $entry )
            $logged .= $entry['String'] . "\n";
        self::assertStringContainsString( 'Query failed:', $logged );
        self::assertStringContainsString( 'VALUES ( ?, ? )', $logged );
        self::assertStringNotContainsString( self::ADDRESS, $logged );
    }

    public function testStandardModeRethrowsTheMaskedServerException()
    {
        $db = eZDB::instance();
        $db->setErrorHandling( eZDB::ERROR_HANDLING_STANDARD );
        mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );

        try
        {
            $db->query( "INSERT INTO ezt_failed_query ( id, email ) VALUES ( 2, '" . self::ADDRESS . "' )" );
            self::fail( 'The duplicate entry was accepted' );
        }
        catch ( mysqli_sql_exception $e )
        {
            self::assertSame( 1062, $e->getCode() );
            self::assertStringContainsString( 'Duplicate entry ?', $e->getMessage() );
            self::assertStringNotContainsString( self::ADDRESS, $e->getMessage() );
        }

        self::assertSame( 1062, $db->errorNumber() );
        self::assertStringNotContainsString( self::ADDRESS, $db->errorMessage() );
    }
}
