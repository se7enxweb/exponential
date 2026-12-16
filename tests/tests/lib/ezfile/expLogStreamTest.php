<?php
/**
 * expLogStream: one line per entry, JSON and text, escaped line breaks, masked secrets, the request id from the
 * request's headers, the output selection, and that eZLog::write() writes no file with LogOutput=stderr. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expLogStreamTest extends ezpTestCase
{
    private $lines = array();
    private $server;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server = $_SERVER;
        expLogStream::reset();
        $this->lines = array();
        expLogStream::$writer = function ( $line ) {
            $this->lines[] = $line;
        };
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        expLogStream::$writer = null;
        putenv( 'EXP_LOG_OUTPUT' );
        putenv( 'EXP_LOG_FORMAT' );
        putenv( 'EXP_DB_PASSWORD' );
        ezpINIHelper::restoreINISettings();
        expLogStream::reset();
        parent::tearDown();
    }

    public function testJsonLineWithEscapedLineBreaks()
    {
        $line = expLogStream::line( 'json', 'warning', 'warning.log', "first\nsecond", 'site', 'req-1', 1765843200, array() );
        $this->assertSame( 1, substr_count( $line, "\n" ), 'one line' );
        $entry = json_decode( $line, true );
        $this->assertSame( array( 'time' => '2025-12-16T00:00:00Z', 'level' => 'warning', 'log' => 'warning.log',
                                  'message' => "first\nsecond", 'siteaccess' => 'site', 'request_id' => 'req-1' ), $entry );
    }

    public function testTextLine()
    {
        $line = expLogStream::line( 'text', 'error', 'error.log', "a\nb", 'site', 'r', 0, array() );
        $this->assertSame( "1970-01-01T00:00:00Z [error] [error.log] [site] [r] a\\nb\n", $line );
    }

    public function testSecretsAreMasked()
    {
        $line = expLogStream::line( 'json', 'error', 'error.log', 'connect failed: password=Hunter22pw', '-', 'r', 0, array( 'Hunter22pw' ) );
        $this->assertStringNotContainsString( 'Hunter22pw', $line );
        $this->assertStringContainsString( '********', $line );

        putenv( 'EXP_DB_PASSWORD=env-secret-123' );
        $this->assertContains( 'env-secret-123', expLogStream::secrets() );
        putenv( 'EXP_INI__site__DatabaseSettings__Password=ini-env-secret-9' );
        $this->assertContains( 'ini-env-secret-9', expLogStream::secrets() );
        putenv( 'EXP_INI__site__DatabaseSettings__Password' );
    }

    public function testRequestIdFromHeaderOrMadeOnce()
    {
        $_SERVER['HTTP_X_REQUEST_ID'] = 'abc-123';
        $this->assertSame( 'abc-123', expLogStream::requestId() );
        expLogStream::reset();
        unset( $_SERVER['HTTP_X_REQUEST_ID'] );
        $_SERVER['HTTP_X_AMZN_TRACE_ID'] = 'Root=1-67891233-abcdef012345678912345678';
        $this->assertSame( 'Root=1-67891233-abcdef012345678912345678', expLogStream::requestId() );
        expLogStream::reset();
        unset( $_SERVER['HTTP_X_AMZN_TRACE_ID'] );
        $made = expLogStream::requestId();
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{16}$/', $made );
        $this->assertSame( $made, expLogStream::requestId(), 'the same for the whole request' );
    }

    public function testOutputSelection()
    {
        $this->assertSame( 'file', expLogStream::output() );
        expLogStream::write( 'error', 'error.log', 'not streamed' );
        $this->assertSame( array(), $this->lines );

        putenv( 'EXP_LOG_OUTPUT=both' );
        expLogStream::reset();
        $this->assertSame( 'both', expLogStream::output() );
        $this->assertTrue( expLogStream::writesFiles() );
        expLogStream::write( 'warning', 'warning.log', 'streamed' );
        $this->assertCount( 1, $this->lines );
        $entry = json_decode( $this->lines[0], true );
        $this->assertSame( 'warning', $entry['level'] );
    }

    public function testStreamOnlyWritesNoLogFile()
    {
        putenv( 'EXP_LOG_OUTPUT=stderr' );
        expLogStream::reset();
        $dir = 'var/tmp/logstream-' . getmypid();
        eZLog::write( "one\ntwo", 'stream-test.log', $dir );
        $this->assertFileDoesNotExist( "$dir/stream-test.log" );
        $this->assertCount( 1, $this->lines );
        $this->assertSame( "one\ntwo", json_decode( $this->lines[0], true )['message'] );
        $this->assertSame( 'stream-test.log', json_decode( $this->lines[0], true )['log'] );
    }
}
