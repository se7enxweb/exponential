<?php
/**
 * exp_direct_upload.js sends a form with a file in every case but two: the kernel refuses this file, or the bucket does
 * not take it. A guard in front of the site that answered 405 to directupload/presign stopped every upload (2026-12-28).
 * And while direct uploads are off, the packer leaves the script out of the page.
 *
 * Run: php vendor/bin/phpunit tests/tests/design/DirectUploadScriptTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/AdminNodeBinary.php';

class DirectUploadScriptTest extends PHPUnit\Framework\TestCase
{
    const SCRIPT = 'design/standard/javascript/exp_direct_upload.js';
    const FIELDS = array( 'file' => 'ContentObjectAttribute_data_binaryfilename_1', 'image' => 'ContentObjectAttribute_data_imagename_2',
                          'media' => 'ContentObjectAttribute_data_mediafilename_3' );

    private static $results = null;
    private $cwd;

    protected function setUp(): void
    {
        $this->cwd = getcwd();
        chdir( dirname( __DIR__, 3 ) );
    }

    protected function tearDown(): void
    {
        expDirectUpload::$backend = null;
        eZINI::resetInstance( 'ezjscore.ini' );
        eZINI::resetInstance( 'file.ini' );
        chdir( $this->cwd );
    }

    private function scriptResult( $scenario )
    {
        if ( self::$results === null )
        {
            $out = shell_exec( escapeshellarg( AdminNodeBinary::require() ) . ' ' . escapeshellarg( __DIR__ . '/js/direct_upload.js' ) . ' ' . escapeshellarg( self::SCRIPT ) );
            self::$results = json_decode( (string)$out, true );
        }
        $this->assertIsArray( self::$results, 'node gave no result' );
        $this->assertArrayHasKey( $scenario, self::$results );
        return self::$results[$scenario];
    }

    public static function answersWithoutAnAddress()
    {
        $cases = array();
        foreach ( array( 'off', 'guard 405 json', 'guard 405 page', 'guard 403 json', 'guard 400 json', 'sign-in page', 'json without address', 'json null', 'no answer' ) as $answer )
            foreach ( array_keys( self::FIELDS ) as $kind )
                $cases["$answer / $kind"] = array( "$answer / $kind" );
        return $cases;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('answersWithoutAnAddress')]
    public function testTheFormIsSentWithItsFileWhenNoAddressComesBack( $scenario )
    {
        $r = $this->scriptResult( $scenario );
        $this->assertSame( 1, $r['sent'] );
        $this->assertSame( array(), $r['alerts'] );
        $this->assertSame( array( true ), $r['fileSent'] );
        $this->assertSame( array( 'PublishButton' => 'Publish' ), $r['added'], 'the pressed button is sent, no ticket' );
        $this->assertSame( array( 'POST /directupload/presign' ), $r['requests'] );
    }

    public static function kinds()
    {
        return array( 'file' => array( 'file' ), 'image' => array( 'image' ), 'media' => array( 'media' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kinds')]
    public function testTheKernelsRefusalOfTheFileIsShownAndTheFormStays( $kind )
    {
        $r = $this->scriptResult( "refused / $kind" );
        $this->assertSame( 0, $r['sent'] );
        $this->assertSame( array( 'The file is larger than 5 MB.' ), $r['alerts'] );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('kinds')]
    public function testASignedUploadGoesToTheBucketAndTheFormCarriesTheTicket( $kind )
    {
        $r = $this->scriptResult( "signed / $kind" );
        $this->assertSame( array( 'POST /directupload/presign', 'PUT https://bucket.example.com/staging/a' ), $r['requests'] );
        $this->assertSame( array( false ), $r['fileSent'] );
        $this->assertSame( 'T', $r['added'][self::FIELDS[$kind] . '__direct'] );
        $this->assertSame( 1, $r['sent'] );

        $r = $this->scriptResult( "bucket refuses / $kind" );
        $this->assertSame( 0, $r['sent'] );
        $this->assertSame( array( 'The file could not be stored (403).' ), $r['alerts'] );
    }

    public function testOneOfTwoFilesMayGoTheUsualWay()
    {
        $r = $this->scriptResult( 'one of two' );
        $this->assertSame( 1, $r['sent'] );
        $this->assertSame( array( false, true ), $r['fileSent'] );
        $this->assertArrayHasKey( self::FIELDS['file'] . '__direct', $r['added'] );
        $this->assertArrayNotHasKey( self::FIELDS['image'] . '__direct', $r['added'] );
    }

    public function testAFieldThatOptsOutIsLeftAlone()
    {
        $r = $this->scriptResult( 'opted out' );
        $this->assertFalse( $r['prevented'], 'the browser sends the form itself' );
        $this->assertSame( array(), $r['requests'] );

        $r = $this->scriptResult( 'one of two opted out' );
        $this->assertSame( array( true, false ), $r['fileSent'] );
        $this->assertSame( 1, $r['sent'] );
        $this->assertArrayNotHasKey( self::FIELDS['file'] . '__direct', $r['added'] );
        $this->assertArrayHasKey( self::FIELDS['image'] . '__direct', $r['added'] );
    }

    public function testAFormWithoutAChosenFileIsLeftAlone()
    {
        $r = $this->scriptResult( 'no file chosen' );
        $this->assertFalse( $r['prevented'] );
        $this->assertSame( array(), $r['requests'] );
    }

    public function testThePackerLoadsTheScriptOnlyWithDirectUploadsOn()
    {
        $ini = eZINI::instance( 'ezjscore.ini' );
        $ini->setReadOnlySettingsCheck( false );
        $ini->setVariable( 'eZJSCore', 'Packer', 'disabled' );
        $list = array( 'expdebugbar.js', array( 'exp_direct_upload.js' ) );

        $this->assertFalse( expDirectUpload::enabled(), 'direct uploads are off by default' );
        $this->assertCount( 1, ezjscPacker::buildJavascriptFiles( $list ) );
        $this->assertStringNotContainsString( 'exp_direct_upload.js', ezjscPacker::buildJavascriptTag( $list ) );

        expDirectUpload::$backend = ( new ReflectionClass( 'expDFSFileHandlerS3Backend' ) )->newInstanceWithoutConstructor();
        $this->assertStringContainsString( self::SCRIPT, ezjscPacker::buildJavascriptTag( $list ) );
    }

    public function testThePresignViewMarksOnlyItsRefusalOfAFile()
    {
        $source = file_get_contents( 'kernel/directupload/presign.php' );
        $this->assertSame( 1, substr_count( $source, "\$result['refused'] = true;" ) );
        $this->assertMatchesRegularExpression( '/expDirectUpload::presign\(.*isset\( \$result\[\'error\'\] \).*\$result\[\'refused\'\] = true;/s', $source );
    }
}
