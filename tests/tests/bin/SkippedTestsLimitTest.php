<?php
/**
 * .github/scripts/skipped_tests.php: a CI job fails when more tests are skipped than its file in .github/skipped-tests
 * knows, and every file there is one the script can read and a workflow uses.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class SkippedTestsLimitTest extends PHPUnit\Framework\TestCase
{
    const SITE = 'Kernel not available: needs the database of an installed site (the test works on its content), and there is none';

    private $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/exp-skipped-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
        mkdir( $this->directory );
    }

    protected function tearDown(): void
    {
        foreach ( glob( "$this->directory/*" ) as $file )
            unlink( $file );
        rmdir( $this->directory );
    }

    private static function root()
    {
        return dirname( __DIR__, 3 );
    }

    /** @return array exit code and output */
    private function check( $known, array $events, $end = "Test Runner Finished\n" )
    {
        file_put_contents( "$this->directory/job.txt", $known );
        file_put_contents( "$this->directory/events.txt", implode( "\n", $events ) . "\n" . $end );
        return $this->start( "$this->directory/job.txt", "$this->directory/events.txt" );
    }

    private function start( $known, $log, array $options = array() )
    {
        $command = array_map( 'escapeshellarg', array_merge( array( PHP_BINARY ), $options, array( self::root() . '/.github/scripts/skipped_tests.php', $known, $log ) ) );
        exec( implode( ' ', $command ) . ' 2>&1', $output, $code );
        return array( $code, implode( "\n", $output ) );
    }

    private static function events( $sites, $servers = 0 )
    {
        $events = array( 'Test Finished (aTest::testOne)' );
        // PHPUnit writes the reason of a skipped class into the same line, that of a skipped test into the next one
        for ( $i = 0; $i < $sites; ++$i )
            array_push( $events, $i % 2 ? "Test Suite Skipped (Site$i, " . self::SITE . ')' : "Test Skipped (SiteTest::test$i)\n" . self::SITE );
        for ( $i = 0; $i < $servers; ++$i )
            array_push( $events, "Test Skipped (ServerTest::test$i)", 'EXP_TEST_SQLSERVER_HOST is not set' );
        return $events;
    }

    public function testAKnownNumberPasses()
    {
        list( $code, $output ) = $this->check( "# why\n\n3 an installed site\n1 a server or a service\n", self::events( 3, 1 ) );
        $this->assertSame( 0, $code, $output );
        $this->assertStringNotContainsString( '::', $output );
    }

    public function testMoreThanTheKnownNumberFailsAndNamesTheTests()
    {
        list( $code, $output ) = $this->check( "2 an installed site\n5 a server or a service\n", self::events( 3 ) );
        $this->assertSame( 1, $code, $output );
        $this->assertStringContainsString( '::error::3 tests are skipped for the reason "an installed site", 2 are known', $output );
        $this->assertStringContainsString( 'SiteTest::test2', $output );
        $this->assertStringContainsString( 'Site1: Kernel not available', $output );
    }

    public function testAReasonThatIsNotInTheFileFails()
    {
        list( $code, $output ) = $this->check( "3 an installed site\n", array( 'Test Skipped (aTest::testOne)', 'on a whim' ) );
        $this->assertSame( 1, $code, $output );
        $this->assertStringContainsString( '1 tests are skipped for the reason "other", 0 are known', $output );
    }

    public function testFewerPrintAHint()
    {
        list( $code, $output ) = $this->check( "3 an installed site\n", self::events( 1 ) );
        $this->assertSame( 0, $code, $output );
        $this->assertStringContainsString( '::notice::Only 1 tests', $output );
    }

    public function testALogWithoutAnEndFails()
    {
        list( $code, $output ) = $this->check( "3 an installed site\n", self::events( 1 ), '' );
        $this->assertSame( 1, $code, $output );
        list( $code, $output ) = $this->start( "$this->directory/job.txt", "$this->directory/none.txt" );
        $this->assertSame( 1, $code, $output );
    }

    /** The events of a skipped class and of a skipped test as the PHPUnit in use writes them */
    public function testTheFormatIsTheOneOfPHPUnit()
    {
        $classes = array(
            'expSkipProbeTest' => 'public function testSkips(): void { $this->markTestSkipped( "EXP_TEST_SQLSERVER_HOST is not set" ); }',
            'expSkipProbeClassTest' => 'public static function setUpBeforeClass(): void { self::markTestSkipped( "needs an installed site, and there (really) is none" ); } public function testNever(): void {}',
        );
        $files = array();
        foreach ( $classes as $class => $body )
        {
            $log = "$this->directory/$class.log";
            file_put_contents( "$this->directory/$class.php", "<?php\nclass $class extends PHPUnit\\Framework\\TestCase { $body }\n" );
            $command = array( PHP_BINARY, self::root() . '/vendor/bin/phpunit', '--no-configuration', '--do-not-cache-result', '--log-events-text', $log, "$this->directory/$class.php" );
            exec( implode( ' ', array_map( 'escapeshellarg', $command ) ) . ' 2>&1', $output );
            $this->assertFileExists( $log, implode( "\n", $output ) );
            $files[] = file_get_contents( $log );
        }
        list( $code, $output ) = $this->check( "1 an installed site\n1 a server or a service\n", $files, '' );
        $this->assertSame( 0, $code, $output );
        $this->assertStringNotContainsString( '::', $output );
    }

    public function testALongLogNeedsNoMemory()
    {
        // an assertion of PHPUnit 10 with its value, longer than the memory of the process
        $log = "$this->directory/events.txt";
        $file = fopen( $log, 'wb' );
        fwrite( $file, implode( "\n", self::events( 2 ) ) . "\nAssertion Succeeded (Constraint: is identical to '" );
        for ( $i = 0; $i < 24; ++$i )
            fwrite( $file, str_repeat( 'Test Skipped (x)', 65536 ) );
        fwrite( $file, "')\nTest Runner Finished\n" );
        fclose( $file );
        file_put_contents( "$this->directory/job.txt", "2 an installed site\n" );
        list( $code, $output ) = $this->start( "$this->directory/job.txt", $log, array( '-d', 'memory_limit=8M' ) );
        $this->assertSame( 0, $code, $output );
        $this->assertStringNotContainsString( '::', $output );
    }

    public function testEveryFileIsReadableAndUsed()
    {
        $workflows = '';
        foreach ( glob( self::root() . '/.github/workflows/*.yml' ) as $file )
            $workflows .= file_get_contents( $file );
        $files = glob( self::root() . '/.github/skipped-tests/*.txt' );
        $this->assertNotEmpty( $files );
        file_put_contents( "$this->directory/events.txt", "Test Runner Finished\n" );
        foreach ( $files as $file )
        {
            list( $code, $output ) = $this->start( $file, "$this->directory/events.txt" );
            $this->assertSame( 0, $code, $output );
            // phpunit-${{ matrix.shard }}.txt names three of them
            $name = basename( $file );
            $used = strpos( $workflows, "skipped-tests/$name" ) !== false
                 || ( preg_match( '/^phpunit-(kernel-classes|lib|other)\.txt$/', $name ) && strpos( $workflows, 'skipped-tests/phpunit-${{ matrix.shard }}.txt' ) !== false );
            $this->assertTrue( $used, "$name is used by no workflow" );
        }
    }
}
