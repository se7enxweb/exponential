<?php
/**
 * eZExpiryHandler::fetchData() reads expiry.php without include, so no copy kept by an opcode cache is used and a
 * damaged file no longer raises a parse error.
 *
 * Plain test case: no kernel bootstrap beyond the autoloader, no database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

use PHPUnit\Framework\Attributes\DataProvider;

class eZExpiryHandlerFreshReadDebug extends eZDebug
{
    public $Captured = array();

    function write( $string, $verbosityLevel = self::LEVEL_NOTICE, $label = "", $backgroundClass = "", $alwaysLog = false )
    {
        if ( $verbosityLevel === self::LEVEL_ERROR )
            $this->Captured[] = $string;
    }
}

class eZExpiryHandlerFreshReadTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    private $savedGlobals = array();

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/expiry-fresh-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir );
        foreach ( array( 'eZDebugGlobalInstance', 'eZDebugEnabled', 'eZDebugAlwaysLog' ) as $key )
            $this->savedGlobals[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
    }

    protected function tearDown(): void
    {
        foreach ( $this->savedGlobals as $key => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $saved[0];
        }
        foreach ( glob( $this->dir . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->dir );
    }

    private function write( $content )
    {
        $file = $this->dir . '/expiry.php';
        file_put_contents( $file, $content );
        return $file;
    }

    private function writerFormat( array $t )
    {
        return "<?php\n\$Timestamps = " . var_export( $t, true ) . ";\n?>";
    }

    public static function writerArrays()
    {
        return array(
            'empty' => array( array() ),
            'ordinary' => array( array( 'content-view-cache' => 1795770454, 'user-info-cache' => 1795770455 ) ),
            'quoted and backslashed' => array( array( "a'b" => 1, 'c\\d' => 2 ) ),
            'integer key' => array( array( 7 => 3 ) ),
            'float and negative' => array( array( 'f' => 1.5, 'n' => -4, 'e' => 1.0E+20 ) ),
        );
    }

    #[DataProvider( 'writerArrays' )]
    public function testParsesWhatTheWriterWrites( array $t )
    {
        $f = $this->write( $this->writerFormat( $t ) );
        $this->assertSame( $t, eZExpiryHandler::fetchData( $f ) );
        // what an older release reads
        $this->assertSame( $t, ( function ( $f ) { include $f; return $Timestamps; } )( $f ) );
    }

    public function testShortArraySyntax()
    {
        $f = $this->write( "<?php\n\$Timestamps = array();\n?>" );
        $this->assertSame( array(), eZExpiryHandler::fetchData( $f ) );
    }

    public function testForeignFormatFallsBackToInclude()
    {
        $f = $this->write( "<?php \$Timestamps = array( 'a' => 1 + 1 );" );
        $this->assertSame( array( 'a' => 2 ), eZExpiryHandler::fetchData( $f ) );
    }

    public static function damagedContents()
    {
        return array(
            'empty' => array( '' ),
            'truncated' => array( "<?php\n\$Timestamps = array (\n  'a' => 1," ),
            'not an array' => array( "<?php \$Timestamps = 5;" ),
            'syntax error' => array( "<?php {" ),
        );
    }

    #[DataProvider( 'damagedContents' )]
    public function testDamagedFile( $content )
    {
        $debug = new eZExpiryHandlerFreshReadDebug();
        $debug->HandleType = eZDebug::HANDLE_NONE;
        unset( $GLOBALS['eZDebugAlwaysLog'] );
        $GLOBALS['eZDebugGlobalInstance'] = $debug;
        $GLOBALS['eZDebugEnabled'] = true;

        $f = $this->write( $content );
        $phpErrors = array();
        set_error_handler( function ( $no, $str ) use ( &$phpErrors ) { $phpErrors[] = $str; return true; } );
        try
        {
            $result = eZExpiryHandler::fetchData( $f );
        }
        finally
        {
            restore_error_handler();
        }
        $this->assertSame( array(), $result );
        $this->assertSame( array(), $phpErrors );
        $this->assertCount( 1, $debug->Captured );
        $this->assertStringContainsString( 'expiry.php', $debug->Captured[0] );
    }

    public function testFreshUnderOpcache()
    {
        $root = realpath( __DIR__ . '/../../../..' );
        $f = $this->dir . '/expiry.php';
        $script = $this->dir . '/child.php';
        file_put_contents( $script, "<?php\nrequire " . var_export( $root . '/autoload.php', true ) . ";\n"
            . "\$f = " . var_export( $f, true ) . ";\n"
            . "file_put_contents( \$f, \"<?php\\n\\\$Timestamps = \" . var_export( array( 'k' => 1 ), true ) . \";\\n?>\" );\n"
            . "touch( \$f, time() - 10 );\n"
            . "eZExpiryHandler::fetchData( \$f );\n"
            . "file_put_contents( \$f . '.tmp', \"<?php\\n\\\$Timestamps = \" . var_export( array( 'k' => 2 ), true ) . \";\\n?>\" );\n"
            . "rename( \$f . '.tmp', \$f );\n"
            . "\$t = eZExpiryHandler::fetchData( \$f );\n"
            . "echo \$t['k'];\n" );
        $cmd = escapeshellarg( PHP_BINARY ) . ' -d opcache.enable_cli=1 -d opcache.revalidate_freq=60'
            . ' -d opcache.file_update_protection=0 ' . escapeshellarg( $script ) . ' 2>&1';
        $probe = shell_exec( escapeshellarg( PHP_BINARY ) . ' -d opcache.enable_cli=1 -r "echo ini_get( \'opcache.enable_cli\' );" 2>&1' );
        if ( trim( (string)$probe ) !== '1' )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'OPcache cannot be enabled in a child process' );
            $this->markTestSkipped( 'OPcache cannot be enabled in a child process' );
        }
        $this->assertSame( '2', trim( (string)shell_exec( $cmd ) ) );
    }
}
