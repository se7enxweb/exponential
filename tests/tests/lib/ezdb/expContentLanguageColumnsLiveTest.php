<?php
/**
 * More than 30 content languages on a PostgreSQL database with language columns of 32 bits, as the SQL files of 6.0.0 to
 * 6.0.14 made it, on a real server.
 *
 *  LC-01 - the 31st language is refused, the message names the command, and no row is written
 *  LC-02 - the dry run names every table with its rows and changes nothing
 *  LC-03 - applied: every column is bigint; rows, keys, indexes, defaults and NOT NULL stay, and the 31st language is added
 *  LC-04 - a table another connection uses: an error that names it, the tables before stay done, the next run goes on
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class expContentLanguageColumnsLiveTest extends ezpDatabaseTestCase
{
    private $columns;
    private $last;
    private $exceptionHandler;

    protected function setUp(): void
    {
        $this->exceptionHandler = eZExecution::currentExceptionHandler();
        if ( ezpTestRunner::dsn()->dbsyntax !== 'postgresql' )
            self::markTestSkipped( 'No PostgreSQL server: start tests/runtests.php with the --dsn of one' );
        parent::setUp();
        $db = $this->sharedFixture;
        $this->columns = expContentLanguageColumns::columns();
        foreach ( array( 'ezcontentclass_attribute_ml', 'eztags', 'eztags_keyword' ) as $table )
            unset( $this->columns[$table] );
        foreach ( $this->columns as $table => $columns )
            foreach ( $columns as $column )
                $db->query( "ALTER TABLE $table ALTER COLUMN $column TYPE integer" );
        $db->query( 'DELETE FROM ezcontent_language' );
        $locales = array_slice( array_map( function ( $file ) { return basename( $file, '.ini' ); }, glob( 'share/locale/???-??.ini' ) ), 0, 31 );
        $this->assertCount( 31, $locales );
        $this->last = array_pop( $locales );
        foreach ( $locales as $i => $locale )
            $db->query( 'INSERT INTO ezcontent_language ( id, locale, name, disabled ) VALUES ( ' . ( 2 << $i ) . ", '$locale', '$locale', 0 )" );
        $db->query( "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, language_id, name, real_translation ) VALUES ( 999001, 1, 'x', 1073741825, 'kept', 'x' )" );
        eZContentLanguage::expireCache();
    }

    protected function tearDown(): void
    {
        // adding a language clears the content cache, and with it the kernel registers its handlers once for the process
        while ( eZExecution::currentExceptionHandler() !== null && eZExecution::currentExceptionHandler() !== $this->exceptionHandler )
            restore_exception_handler();
        parent::tearDown();
    }

    private function context( $apply )
    {
        return new expUpgradeContext( $this->sharedFixture, $apply );
    }

    private function catalog()
    {
        return array( $this->sharedFixture->arrayQuery( "SELECT indexname, indexdef FROM pg_indexes WHERE schemaname = current_schema() ORDER BY 1" ),
                      $this->sharedFixture->arrayQuery( "SELECT table_name, column_name, is_nullable, regexp_replace( column_default, '::[a-z]+', '' ) AS d FROM information_schema.columns
                                                         WHERE table_schema = current_schema() AND table_name IN ( '" . implode( "', '", array_keys( $this->columns ) ) . "' ) ORDER BY 1, 2" ) );
    }

    /** LC-01, LC-02, LC-03 */
    public function testFromThirtyToThirtyOneLanguages()
    {
        $db = $this->sharedFixture;
        $this->assertEquals( $this->columns, expContentLanguageColumns::narrow( $db ) );
        $this->assertFalse( eZContentLanguage::addLanguage( $this->last ) );
        $this->assertStringContainsString( expContentLanguageColumns::COMMAND, eZContentLanguage::addLanguageError() );
        $this->assertSame( '30', (string)$db->arrayQuery( 'SELECT COUNT(*) AS n FROM ezcontent_language' )[0]['n'] );

        $step = new expUpgradeStepLanguageColumns();
        $plan = implode( "\n", $step->plan( $this->context( false ) ) );
        foreach ( $this->columns as $table => $columns )
            $this->assertMatchesRegularExpression( "/^$table: \\d+ rows \\([\\d.]+ MB with indexes\\), " . implode( ', ', $columns ) . ' to bigint$/m', $plan );
        $this->assertStringContainsString( 'ezcontent_language: 30 rows', $plan );
        $this->assertStringContainsString( 'ACCESS EXCLUSIVE', $plan );
        $this->assertEquals( $this->columns, expContentLanguageColumns::narrow( $db ), 'the dry run changes nothing' );

        $before = $this->catalog();
        $this->assertCount( count( $this->columns ), $step->apply( $this->context( true ) ) );
        $this->assertSame( array(), expContentLanguageColumns::narrow( $db ) );
        $this->assertSame( expUpgradeStep::PRESENT, $step->detect( $this->context( true ) )['effect'] );
        $this->assertSame( $before, $this->catalog() );
        $this->assertSame( 'kept', $db->arrayQuery( 'SELECT name FROM ezcontentobject_name WHERE language_id = 1073741825' )[0]['name'] );

        $language = eZContentLanguage::addLanguage( $this->last );
        $this->assertInstanceOf( 'eZContentLanguage', $language, eZContentLanguage::addLanguageError() );
        $this->assertSame( 2147483648, (int)$language->attribute( 'id' ) );
    }

    /** LC-04 */
    public function testATableInUseStopsTheRunAndTheNextOneGoesOn()
    {
        $dsn = ezpTestRunner::dsn();
        $other = pg_connect( 'host=' . $dsn->hostspec . ( $dsn->port ? ' port=' . $dsn->port : '' ) . ' user=' . $dsn->username . ( $dsn->password ? ' password=' . $dsn->password : '' ) .
                             ' dbname=' . $this->sharedFixture->DB, PGSQL_CONNECT_FORCE_NEW );
        $this->assertNotFalse( $other );
        pg_query( $other, 'BEGIN' );
        pg_query( $other, 'SELECT 1 FROM ezcontentobject_version' );
        $step = new expUpgradeStepLanguageColumns();
        try
        {
            $step->apply( $this->context( true ) );
            $this->fail( 'a table in use was changed' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'ezcontentobject_version was not changed', $e->getMessage() );
        }
        $left = expContentLanguageColumns::narrow( $this->sharedFixture );
        $this->assertArrayHasKey( 'ezcontentobject_version', $left );
        $this->assertArrayNotHasKey( 'ezcontentobject', $left );
        pg_query( $other, 'COMMIT' );
        pg_close( $other );
        $step->apply( $this->context( true ) );
        $this->assertSame( array(), expContentLanguageColumns::narrow( $this->sharedFixture ) );
    }
}
?>
