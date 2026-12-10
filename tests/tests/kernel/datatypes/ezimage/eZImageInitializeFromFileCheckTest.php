<?php
/**
 * initializeFromFile() checks the name and the content of a file like an upload does, before it
 * changes anything. No database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** An alias handler that stops at the first change to the stored aliases */
class eZImageInitializeFromFileCheckTestHandler extends eZImageAliasHandler
{
    /** @var bool */
    public $removed = false;

    public function __construct()
    {
        $this->ContentObjectAttributeData = array( 'id' => 0, 'contentobject_id' => 0, 'version' => 0 );
    }

    function aliasList( $checkValidity = true )
    {
        return array();
    }

    function removeAliases()
    {
        $this->removed = true;
        throw new RuntimeException( 'stored' );
    }
}

class eZImageInitializeFromFileCheckTest extends PHPUnit\Framework\TestCase
{
    const HTML = '<!doctype html><html><body>x</body></html>';

    /** @var string */
    private $dir;

    /** @var eZDebug */
    private $debug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/eZImageInitializeFromFileCheckTest-' . getmypid();
        mkdir( $this->dir, 0700, true );

        $this->debug = new eZDebug();
        $this->debug->ShowTypes = eZDebug::SHOW_ALL;
        $GLOBALS['eZDebugGlobalInstance'] = $this->debug;
        $GLOBALS['eZDebugEnabled'] = true;
        $GLOBALS['eZDebugLogOnly'] = false;
        eZDebug::setLogFileEnabled( false );
    }

    protected function tearDown(): void
    {
        unset( $GLOBALS['eZDebugGlobalInstance'] );
        if ( $this->dir && is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
        parent::tearDown();
    }

    private function png( $name )
    {
        $path = $this->dir . '/' . $name;
        copy( __DIR__ . '/ezimagetype_regression_issue14983.png', $path );
        return $path;
    }

    private function html( $name )
    {
        $path = $this->dir . '/' . $name;
        file_put_contents( $path, self::HTML );
        return $path;
    }

    private function assertRefused( $path, $nameInMessage, $originalFilename = false )
    {
        $handler = new eZImageInitializeFromFileCheckTestHandler();
        $serial = $handler->imageSerialNumber();
        $this->assertFalse( $handler->initializeFromFile( $path, false, $originalFilename ) );
        $this->assertFalse( $handler->removed );
        $this->assertSame( $serial, $handler->imageSerialNumber() );
        $errors = array();
        foreach ( $this->debug->DebugStrings as $entry )
        {
            if ( $entry['Level'] == eZDebug::LEVEL_ERROR )
                $errors[] = (string)$entry['String'];
        }
        $this->assertCount( 1, $errors );
        $this->assertStringContainsString( $nameInMessage, $errors[0] );
    }

    public function testHtmlNamedHtmlIsRefused()
    {
        $this->assertRefused( $this->html( 'page.html' ), 'page.html' );
    }

    public function testHtmlNamedPngIsRefused()
    {
        $this->assertRefused( $this->html( 'picture.png' ), 'picture.png' );
    }

    public function testPngNamedHtmlIsRefused()
    {
        $this->assertRefused( $this->png( 'page.html' ), 'page.html' );
    }

    public function testAnUnknownPathSuffixIsNamedByTheOriginalName()
    {
        $path = $this->png( 'upload123' );
        $handler = new eZImageInitializeFromFileCheckTestHandler();
        try
        {
            $handler->initializeFromFile( $path, false, 'photo.png' );
            $this->fail( 'The file should have reached the store' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertSame( 'stored', $e->getMessage() );
        }

        $this->assertRefused( $path, 'upload123', 'photo.html' );
    }

    public function testValidPngReachesTheStore()
    {
        $handler = new eZImageInitializeFromFileCheckTestHandler();
        $this->expectException( RuntimeException::class );
        $this->expectExceptionMessage( 'stored' );
        $handler->initializeFromFile( $this->png( 'photo.png' ) );
    }
}
