<?php
/**
 * The processes a test starts open no database of the installation (expTestRunDatabase), whatever environment they
 * get; and a web request cannot switch the check on.
 *
 * The live database is made up: a listener of this test on a free port. A refused process never connects to it. The
 * check of the check: with the server handed over, the same process does connect.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expTestRunDatabaseChildTest extends PHPUnit\Framework\TestCase
{
    private $listener;
    private $port;
    private $server = null;

    protected function setUp(): void
    {
        $this->listener = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $error );
        $this->assertNotFalse( $this->listener, (string)$error );
        $this->port = (int)substr( strrchr( stream_socket_get_name( $this->listener, false ), ':' ), 1 );
    }

    protected function tearDown(): void
    {
        fclose( $this->listener );
        if ( $this->server )
            proc_terminate( $this->server );
    }

    public static function engines(): array
    {
        return array( 'MySQL' => array( 'mysqli', 'mysqli' ), 'PostgreSQL' => array( 'postgresql', 'pgsql' ) );
    }

    /**
     * Runs the fixture; every connection to the made-up server is counted and closed at once.
     *
     * @return array output and number of connections
     */
    private function child( $engine, $database, $environment )
    {
        $process = proc_open( array( PHP_BINARY, '-d', 'default_socket_timeout=5', __DIR__ . '/fixtures/test_run_database_child.php', $engine, '127.0.0.1', (string)$this->port, $database ),
                              array( 1 => array( 'pipe', 'w' ), 2 => array( 'redirect', 1 ) ), $pipes, null, $environment );
        $this->assertIsResource( $process );
        stream_set_blocking( $pipes[1], false );
        $output = '';
        $connections = 0;
        for ( $end = microtime( true ) + 60; microtime( true ) < $end; )
        {
            $read = array( $this->listener, $pipes[1] );
            $write = $except = null;
            if ( stream_select( $read, $write, $except, 1 ) && in_array( $this->listener, $read, true ) )
            {
                ++$connections;
                fclose( stream_socket_accept( $this->listener ) );
            }
            $output .= stream_get_contents( $pipes[1] );
            if ( feof( $pipes[1] ) )
                break;
        }
        fclose( $pipes[1] );
        proc_close( $process );
        return array( $output, $connections );
    }

    private function assertRefused( array $result, $engine )
    {
        list( $output, $connections ) = $result;
        $this->assertStringContainsString( 'eZDBNoConnectionException', $output );
        $this->assertStringContainsString( expTestRunDatabase::VARIABLE . ' is set', $output );
        $this->assertStringContainsString( $engine, $output );
        $this->assertStringNotContainsString( 'siteuser', $output );
        $this->assertStringNotContainsString( 'site-secret', $output );
        $this->assertSame( 0, $connections, 'the server was not asked' );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testAChildWithTheInheritedEnvironmentIsRefused( $engine, $extension )
    {
        // a test name on the server of a site is refused as well
        foreach ( array( 'site_live', 'test' ) as $database )
            $this->assertRefused( $this->child( $engine, $database, null ), $engine );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testAChildWithAnEnvironmentOfTheTestIsRefused( $engine, $extension )
    {
        $environment = expTestChildEnvironment::with( array( 'LC_ALL' => 'C' ) + getenv() );
        $this->assertRefused( $this->child( $engine, 'site_live', $environment ), $engine );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testAChildWithABareListIsRefused( $engine, $extension )
    {
        $environment = expTestChildEnvironment::with( array( 'PATH' => (string)getenv( 'PATH' ) ) );
        $this->assertRefused( $this->child( $engine, 'site_live', $environment ), $engine );
    }

    #[PHPUnit\Framework\Attributes\DataProvider('engines')]
    public function testAServerThatWasHandedOverIsReached( $engine, $extension )
    {
        if ( !extension_loaded( $extension ) )
            $this->markTestSkipped( "The extension $extension is not loaded" );
        $environment = array( expTestRunDatabase::SERVERS => "127.0.0.1:$this->port" ) + expTestChildEnvironment::with( getenv() );
        list( $output, $connections ) = $this->child( $engine, 'exp_test_1', $environment );
        $this->assertGreaterThan( 0, $connections, $output );
        // the server alone is not enough
        $this->assertRefused( $this->child( $engine, 'site_live', $environment ), $engine );
    }

    /**
     * No test starts a process with a list of variables of its own that leaves out the ones of the test run.
     */
    public function testEveryEnvironmentOfATestCarriesTheVariablesOfTheRun()
    {
        $root = dirname( __DIR__, 4 );
        $found = array();
        $files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( "$root/tests", FilesystemIterator::SKIP_DOTS ) );
        foreach ( $files as $file )
        {
            if ( $file->getExtension() !== 'php' || $file->getRealPath() === __FILE__ )
                continue;
            $code = (string)file_get_contents( $file->getPathname() );
            if ( strpos( $code, 'proc_open' ) === false && strpos( $code, 'env -i' ) === false )
                continue;
            if ( preg_match( '/[\'"`\s]env -i\b/', $code ) )
                $found[] = $file->getPathname() . ': env -i';
            foreach ( self::calls( $code ) as $arguments )
                if ( count( $arguments ) > 4 && $arguments[4] !== '' && strtolower( $arguments[4] ) !== 'null' && strpos( $arguments[4], 'expTestChildEnvironment::with(' ) === false
                     && strpos( $arguments[4], 'getenv()' ) === false
                     && $arguments[4] !== '$env' )
                    $found[] = $file->getPathname() . ': ' . $arguments[4];
        }
        $this->assertSame( array(), $found, 'use expTestChildEnvironment::with()' );
    }

    /**
     * The arguments of every proc_open() call.
     *
     * @return string[][]
     */
    private static function calls( $code )
    {
        $calls = array();
        $arguments = null;
        $depth = 0;
        $name = false;
        foreach ( token_get_all( $code ) as $token )
        {
            $text = is_array( $token ) ? $token[1] : $token;
            if ( is_array( $token ) && in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT, T_WHITESPACE ), true ) )
            {
                if ( $arguments !== null && $token[0] === T_WHITESPACE )
                    $arguments[count( $arguments ) - 1] .= ' ';
                continue;
            }
            if ( $arguments === null )
            {
                if ( $name && $text === '(' )
                {
                    $arguments = array( '' );
                    $depth = 1;
                }
                $name = is_array( $token ) && $token[0] !== T_CONSTANT_ENCAPSED_STRING && strtolower( ltrim( $text, '\\' ) ) === 'proc_open';
                continue;
            }
            if ( $text === '(' || $text === '[' || $text === '{' )
                ++$depth;
            elseif ( ( $text === ')' || $text === ']' || $text === '}' ) && --$depth === 0 )
            {
                $calls[] = array_map( 'trim', $arguments );
                $arguments = null;
                continue;
            }
            if ( $text === ',' && $depth === 1 )
                $arguments[] = '';
            else
                $arguments[count( $arguments ) - 1] .= $text;
        }
        return $calls;
    }

    /**
     * A site is no test run because a request says so: headers become HTTP_*, and nothing else of a request is a
     * variable of the process.
     */
    public function testARequestCannotSetTheVariable()
    {
        $socket = stream_socket_server( 'tcp://127.0.0.1:0' );
        $port = (int)substr( strrchr( stream_socket_get_name( $socket, false ), ':' ), 1 );
        fclose( $socket );
        // without the variables of this run, as the web server of a site
        $environment = array_diff_key( getenv(), array_flip( expTestChildEnvironment::TEST_RUN ) );
        $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        $command = array( PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/fixtures/test_run_database_request.php' );
        $this->server = proc_open( $command, array( 0 => array( 'file', $null, 'r' ), 1 => array( 'file', $null, 'w' ), 2 => array( 'file', $null, 'w' ) ), $pipes, null, $environment );
        $answer = false;
        $context = stream_context_create( array( 'http' => array( 'method' => 'POST', 'timeout' => 5, 'content' => 'EXP_TEST_RUN=1',
            'header' => "EXP_TEST_RUN: 1\r\nEXP-TEST-RUN: 1\r\nCookie: EXP_TEST_RUN=1\r\nContent-Type: application/x-www-form-urlencoded" ) ) );
        for ( $end = microtime( true ) + 15; $answer === false && microtime( true ) < $end; usleep( 100000 ) )
            $answer = @file_get_contents( "http://127.0.0.1:$port/?EXP_TEST_RUN=1", false, $context );
        $answer = json_decode( (string)$answer, true );
        $this->assertIsArray( $answer );
        $this->assertContains( 'HTTP_EXP_TEST_RUN', $answer['sent'], 'the header arrived' );
        $this->assertNotContains( 'EXP_TEST_RUN', $answer['sent'] );
        $this->assertFalse( $answer['active'] );
        $this->assertNull( $answer['reason'], 'the site opens its database' );
    }
}
