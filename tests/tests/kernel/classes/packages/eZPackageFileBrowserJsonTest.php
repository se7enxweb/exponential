<?php
/**
 * Tests of the package contents browser for the JSON format and for files that are not text: the kinds of JSON
 * documents (by the element their "root" mirrors), a document shown in either format (XML and JSON are 1:1), what
 * a file is by its content (an image only when its bytes say so; SVG and binaries never inline), the checksum state
 * of a file against package.json, and the in-place conversion of a stored package (the package wizard's format
 * choice).
 *
 * The package directories are made under var/tmp and removed in tearDown().
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZPackageFileBrowserJsonTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $outside;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        $this->dir = 'var/tmp/phpunit-packagebrowserjson-' . getmypid() . '-' . mt_rand();
        $xml = array(
            'package.xml' => '<?xml version="1.0"?><package version="1"><name>k379_json</name><install><item type="ezcontentobject" name="contentobjects" filename="contentobjects" sub-directory="ezcontentobject"/></install></package>',
            'ezcontentobject/contentobjects.xml' => '<?xml version="1.0"?><content-object><object-list><object name="One" remote_id="r1"/></object-list></content-object>',
        );
        foreach ( $xml as $path => $content )
        {
            $full = "$this->dir/xml/k379_json/$path";
            if ( !is_dir( dirname( $full ) ) )
                mkdir( dirname( $full ), 0775, true );
            file_put_contents( $full, $content );
        }
        $png = "$this->dir/xml/k379_json/simplefiles/a.png";
        mkdir( dirname( $png ), 0775, true );
        $im = imagecreatetruecolor( 4, 3 );
        imagepng( $im, $png );
        file_put_contents( "$this->dir/xml/k379_json/simplefiles/fake.png", "not an image\n" );
        file_put_contents( "$this->dir/xml/k379_json/simplefiles/x.svg", '<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );
        file_put_contents( "$this->dir/xml/k379_json/simplefiles/data.bin", "\x00\x01\x02\xff binary" );
        file_put_contents( "$this->dir/xml/k379_json/simplefiles/notes.txt", "Ünïcode notes\n" );
        $report = expPackageJson::convertDirectory( "$this->dir/xml/k379_json", "$this->dir/json/k379_json", 'json' );
        $this->assertTrue( $report['ok'], implode( '; ', $report['errors'] ) );
    }

    protected function tearDown(): void
    {
        expPackageJsonFailingRename::$fails = array();
        expPackageJsonFailingRename::$throws = expPackageJsonFailingRename::$calls = 0;
        expPackageJsonFailingRename::$before = null;
        foreach ( $this->dir ? glob( "$this->dir/xml/*/simplefiles" ) : array() as $directory )
            chmod( $directory, 0775 );
        if ( $this->dir && is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
        if ( $this->outside && is_dir( $this->outside ) )
            eZDir::recursiveDelete( $this->outside, false );
    }

    public function testJsonDocumentsHaveTheKindOfTheElementTheyMirror()
    {
        $package = eZPackage::create( 'k379_json', array(), "$this->dir/json" );
        $kinds = array();
        foreach ( eZPackageFileBrowser::allFiles( $package ) as $row )
            $kinds[$row['path']] = eZPackageFileBrowser::resolvedKind( $package, $row );
        $this->assertSame( 'package', $kinds['package.json'] );
        $this->assertSame( 'object', $kinds['ezcontentobject/contentobjects.json'] );
        $this->assertSame( 'simplefile', $kinds['simplefiles/a.png'] );
        $this->assertNotContains( 'unknown-json', $kinds );
    }

    public function testADocumentIsShownInEitherFormat()
    {
        $json = (string)file_get_contents( "$this->dir/json/k379_json/ezcontentobject/contentobjects.json" );
        $native = eZPackageFileBrowser::documentText( $json, 'ezcontentobject/contentobjects.json', '' );
        $this->assertSame( 'json', $native['format'] );
        $this->assertSame( $json, $native['text'] );
        $asXML = eZPackageFileBrowser::documentText( $json, 'ezcontentobject/contentobjects.json', 'xml' );
        $this->assertSame( 'xml', $asXML['format'] );
        $this->assertStringContainsString( '<object name="One" remote_id="r1"', $asXML['text'] );
        $xml = (string)file_get_contents( "$this->dir/xml/k379_json/ezcontentobject/contentobjects.xml" );
        $asJSON = eZPackageFileBrowser::documentText( $xml, 'ezcontentobject/contentobjects.xml', 'json' );
        $this->assertSame( 'json', $asJSON['format'] );
        $this->assertStringContainsString( '"source": "ezcontentobject/contentobjects.xml"', $asJSON['text'] );
        $broken = eZPackageFileBrowser::documentText( '{not json', 'x.json', 'xml' );
        $this->assertNotSame( '', $broken['error'] );
        $this->assertStringContainsString( '<object', eZPackageFileBrowser::documentXML( $json, 'ezcontentobject/contentobjects.json' ) );
    }

    public function testWhatAFileIsComesFromItsContent()
    {
        $base = "$this->dir/json/k379_json/simplefiles";
        $png = eZPackageFileBrowser::sniff( "$base/a.png" );
        $this->assertSame( array( 'image', 'image/png', true ), array( $png['media'], $png['mime'], $png['inline'] ) );
        $this->assertSame( 'text', eZPackageFileBrowser::sniff( "$base/fake.png" )['media'], 'a .png name alone is no image' );
        $svg = eZPackageFileBrowser::sniff( "$base/x.svg" );
        $this->assertSame( array( 'svg', false ), array( $svg['media'], $svg['inline'] ) );
        $this->assertSame( 'binary', eZPackageFileBrowser::sniff( "$base/data.bin" )['media'] );
        $this->assertSame( 'text', eZPackageFileBrowser::sniff( "$base/notes.txt" )['media'] );
    }

    public function testChecksumState()
    {
        $package = eZPackage::create( 'k379_json', array(), "$this->dir/json" );
        $path = "$this->dir/json/k379_json/simplefiles/notes.txt";
        $this->assertSame( 'match', eZPackageFileBrowser::checksumState( $package, 'simplefiles/notes.txt', hash_file( 'sha256', $path ) ) );
        $this->assertSame( 'mismatch', eZPackageFileBrowser::checksumState( $package, 'simplefiles/notes.txt', hash( 'sha256', 'changed' ) ) );
        $this->assertSame( 'none', eZPackageFileBrowser::checksumState( $package, 'simplefiles/unlisted', 'x' ) );
        $classic = eZPackage::create( 'k379_json', array(), "$this->dir/xml" );
        $this->assertSame( 'none', eZPackageFileBrowser::checksumState( $classic, 'simplefiles/notes.txt', hash_file( 'sha256', $path ) ) );
    }

    public function testConvertInPlace()
    {
        $dir = "$this->dir/xml/k379_json";
        $report = expPackageJson::convertInPlace( $dir, 'json' );
        $this->assertTrue( $report['ok'], implode( '; ', $report['errors'] ) );
        $this->assertFileExists( "$dir/package.json" );
        $this->assertFileDoesNotExist( "$dir/package.xml" );
        $this->assertSame( 'json', expPackageJson::directoryFormat( $dir ) );
        $this->assertTrue( expPackageJson::validateDirectory( $dir )['valid'] );
        $this->assertSame( array(), glob( "$dir.converting-*" ) );
        $this->assertTrue( expPackageJson::convertInPlace( $dir, 'json' )['ok'], 'already in the format: nothing to do' );
    }

    /** The work directory is on another file system than the package: the converted copy cannot be renamed there */
    public function testConvertInPlaceBetweenTwoFileSystems()
    {
        $dir = "$this->dir/xml/k379_json";
        file_put_contents( "$dir/simplefiles/.hidden", "a hidden file\n" );
        $expected = "$this->dir/expected";
        $this->assertTrue( expPackageJson::convertDirectory( $dir, $expected, 'json' )['ok'] );
        expPackageJsonFailingRename::$fails = array( 1 );
        $report = expPackageJsonFailingRename::convertInPlace( $dir, 'json' );
        $this->assertTrue( $report['ok'], implode( '; ', $report['errors'] ) );
        $this->assertSame( self::content( $expected ), self::content( $dir ) );
        $this->assertSame( array( 'k379_json' ), self::names( dirname( $dir ) ), 'nothing else is left in the packages directory' );
    }

    /** The storage directory may lie outside the installation, where eZDir::recursiveDelete() deletes nothing by default */
    public function testNothingIsLeftOfAPackageOutsideTheInstallation()
    {
        $dir = $this->packageOutside();
        $report = expPackageJson::convertInPlace( $dir, 'json' );
        $this->assertTrue( $report['ok'], implode( '; ', $report['errors'] ) );
        $this->assertSame( 'json', expPackageJson::directoryFormat( $dir ) );
        $this->assertSame( array( 'k379_json' ), self::names( dirname( $dir ) ) );
    }

    /** The old package is deleted without following a link: what it points to belongs to somebody else */
    public function testALinkInAPackageIsNotFollowed()
    {
        $dir = $this->packageOutside();
        mkdir( "$this->outside/shared" );
        file_put_contents( "$this->outside/shared/file.txt", "shared\n" );
        if ( !@symlink( "$this->outside/shared", "$dir/simplefiles/shared" ) )
            $this->markTestSkipped( 'symbolic links cannot be made here' );
        expPackageJson::convertInPlace( $dir, 'json' );
        $this->assertSame( "shared\n", (string)@file_get_contents( "$this->outside/shared/file.txt" ) );
        $this->assertSame( array( 'k379_json' ), self::names( dirname( $dir ) ) );
    }

    /** The conversion worked, and only the old package cannot be removed: the report says so and names it */
    public function testAnOldPackageThatCannotBeReadIsNamedInTheReport()
    {
        $dir = "$this->dir/xml/k379_json";
        $this->makeUnreadable( 3, "$dir.converting-*" );
        $report = expPackageJsonFailingRename::convertInPlace( $dir, 'json' );
        $this->assertTrue( $report['ok'], implode( '; ', $report['errors'] ) );
        $this->assertSame( 'json', expPackageJson::directoryFormat( $dir ) );
        $this->assertSame( glob( "$dir.converting-*" ), array( $report['left'] ?? null ) );
    }

    /** What stopped the conversion is reported, not that its unfinished copy cannot be read */
    public function testAnUnfinishedCopyThatCannotBeReadDoesNotHideTheError()
    {
        $dir = "$this->dir/xml/k379_json";
        $before = self::content( $dir );
        $this->makeUnreadable( 3, "$dir.converted-*" );
        expPackageJsonFailingRename::$fails = array( 3 );
        $report = expPackageJsonFailingRename::convertInPlace( $dir, 'json' );
        $this->assertFalse( $report['ok'] );
        $this->assertStringContainsString( 'in place', implode( '; ', $report['errors'] ) );
        $this->assertSame( $before, self::content( $dir ) );
    }

    /** Takes the right to read a directory of the package that matches $pattern, before the rename number $call */
    private function makeUnreadable( $call, $pattern )
    {
        if ( DIRECTORY_SEPARATOR === '\\' )
            $this->markTestSkipped( 'Windows has no Unix file modes' );
        if ( function_exists( 'posix_geteuid' ) && posix_geteuid() === 0 )
            $this->markTestSkipped( 'root reads every directory' );
        expPackageJsonFailingRename::$before = function ( $number ) use ( $call, $pattern ) {
            if ( $number === $call )
                foreach ( glob( "$pattern/simplefiles" ) as $directory )
                    chmod( $directory, 0 );
        };
    }

    /** @return string the package as XML, in a directory outside the installation */
    private function packageOutside()
    {
        $this->outside = sys_get_temp_dir() . '/exp-package-' . getmypid() . '-' . mt_rand();
        $root = realpath( '.' ) . DIRECTORY_SEPARATOR;
        $this->assertStringStartsNotWith( $root, realpath( sys_get_temp_dir() ) . DIRECTORY_SEPARATOR );
        $dir = "$this->outside/packages/k379_json";
        mkdir( $dir, 0775, true );
        eZDir::copy( "$this->dir/xml/k379_json", $dir, false, true );
        return "$this->outside/packages/k379_json";
    }

    public static function failingRenames()
    {
        return array(
            'the package cannot be moved aside' => array( array( 2 ), 'aside' ),
            'the converted package cannot take its name' => array( array( 3 ), 'in place' ),
            'the same between two file systems' => array( array( 1, 3 ), 'in place' ),
        );
    }

    /** @dataProvider failingRenames */
    #[\PHPUnit\Framework\Attributes\DataProvider('failingRenames')]
    public function testThePackageStaysAsItWasWhenARenameFails( $fails, $message )
    {
        $dir = "$this->dir/xml/k379_json";
        $before = self::content( $dir );
        expPackageJsonFailingRename::$fails = $fails;
        $report = expPackageJsonFailingRename::convertInPlace( $dir, 'json' );
        $this->assertFalse( $report['ok'] );
        $this->assertStringContainsString( $message, implode( '; ', $report['errors'] ) );
        $this->assertSame( $before, self::content( $dir ) );
        $this->assertSame( array( 'k379_json' ), self::names( dirname( $dir ) ) );
    }

    /** An exception after the package was moved aside does not leave it there */
    public function testThePackageGetsItsNameBackAfterAnException()
    {
        $dir = "$this->dir/xml/k379_json";
        $before = self::content( $dir );
        expPackageJsonFailingRename::$fails = array();
        expPackageJsonFailingRename::$throws = 3;
        try
        {
            expPackageJsonFailingRename::convertInPlace( $dir, 'json' );
            $this->fail( 'the exception was swallowed' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertSame( 'rename 3', $e->getMessage() );
        }
        $this->assertSame( $before, self::content( $dir ) );
        $this->assertSame( array( 'k379_json' ), self::names( dirname( $dir ) ) );
    }

    /** @return string[] the names in a directory */
    private static function names( $dir )
    {
        return array_values( array_diff( scandir( $dir ), array( '.', '..' ) ) );
    }

    /** @return array path => checksum of every file below $dir */
    private static function content( $dir )
    {
        $content = array();
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file )
            $content[strtr( substr( $file->getPathname(), strlen( $dir ) + 1 ), '\\', '/' )] = hash_file( 'sha256', $file->getPathname() );
        ksort( $content );
        return $content;
    }
}

/** expPackageJson with renames that fail, as between two file systems or without the right to write */
class expPackageJsonFailingRename extends expPackageJson
{
    /** @var int[] the renames that fail: 1 the converted copy next to the package, 2 the package aside, 3 the copy to the package's name */
    public static $fails = array();

    /** @var int the rename that throws */
    public static $throws = 0;

    public static $calls = 0;

    /** @var callable|null called with the number of each rename before it */
    public static $before;

    protected static function moveDirectory( $from, $to )
    {
        self::$calls++;
        if ( self::$before )
            call_user_func( self::$before, self::$calls );
        if ( self::$calls === self::$throws )
            throw new RuntimeException( 'rename ' . self::$calls );
        return !in_array( self::$calls, self::$fails, true ) && parent::moveDirectory( $from, $to );
    }
}
