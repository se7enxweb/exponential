<?php
/**
 * site.ini [ContentSettings] NodeListDistinct on a real database server: MySQL/MariaDB, PostgreSQL and Oracle in the
 * database job (tests/runtests.php --dsn ... --db-per-test), or a throwaway MySQL database of ezpThrowawayDatabase.
 * The database has the kernel schema and the clean data; the fixture of eZContentObjectTreeNodeDistinctEngineChecks
 * is added and removed again. Skipped without one.
 *
 *  NB-1 ND-1, ND-2 the matrix: the same nodes, order and counts in both modes
 *  NB-2 ND-3 subTreeMultiPaths()
 *  NB-3 ND-4 a name in a language that is not prioritized, through the always available flag
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group database
 */

require_once __DIR__ . '/eZContentObjectTreeNodeDistinctEngineChecks.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectTreeNodeDistinctDatabaseTest extends ezpDatabaseTestCase
{
    use eZContentObjectTreeNodeDistinctEngineChecks;

    /** @var array the error and exception handlers before the test: the first test of a run makes the database */
    private $handlers = array();

    protected function setUp(): void
    {
        $error = set_error_handler( null );
        restore_error_handler();
        $exception = set_exception_handler( null );
        restore_exception_handler();
        $this->handlers = array( 'error' => $error, 'exception' => $exception );

        parent::setUp();
        $engine = expKernelTableSchema::type( eZDB::instance() );
        if ( !in_array( $engine, array( 'mysql', 'postgresql', 'oracle' ), true ) )
            $this->markTestSkipped( "not a MySQL, PostgreSQL or Oracle database: $engine" );
        chdir( dirname( __DIR__, 4 ) );
        $this->distinctBegin( eZDB::instance() );
    }

    protected function tearDown(): void
    {
        if ( $this->handlers )
            $this->distinctEnd( eZDB::instance() );
        parent::tearDown();
        // the handlers the database setup of the run installed or removed, as they were before the test
        for ( $i = 0; $i < 5; $i++ )
        {
            $now = set_exception_handler( null );
            restore_exception_handler();
            if ( $now === $this->handlers['exception'] )
                break;
            restore_exception_handler();
        }
        $now = set_error_handler( null );
        restore_error_handler();
        if ( $now !== $this->handlers['error'] && $this->handlers['error'] !== null )
            set_error_handler( $this->handlers['error'] );
    }

    /** NB-1 */
    public function testMatrix()
    {
        $this->checkDistinctMatrix();
    }

    /** NB-2 */
    public function testMultiPaths()
    {
        $this->checkDistinctMultiPaths();
    }

    /** NB-3 */
    public function testLanguageFallback()
    {
        $this->checkDistinctLanguageFallback();
    }
}
