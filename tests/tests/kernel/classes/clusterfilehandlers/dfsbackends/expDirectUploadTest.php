<?php
/**
 * Direct uploads to the bucket (expDirectUpload): tickets (signature, lifetime, session, staging path), refused names
 * and sizes, and, against an S3-compatible store (MinIO in CI), the whole way: presign, PUT from "the browser",
 * adoption into $_FILES, eZHTTPFile::fetch() and store(), the staging object removed, and the cleanup of abandoned
 * uploads. The store part is skipped without EXP_TEST_S3_ENDPOINT (see expDFSS3BackendIntegrationTest).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group cluster-live
 */

require_once __DIR__ . '/expDFSS3BackendIntegrationTest.php';

#[\PHPUnit\Framework\Attributes\Group('cluster-live')]
class expDirectUploadTest extends ezpTestCase
{
    private static $bucket = null;
    private $files;
    private $post;

    protected function setUp(): void
    {
        parent::setUp();
        $this->files = $_FILES;
        $this->post = $_POST;
        expDirectUpload::reset();
        expDirectUpload::$key = str_repeat( 'k', 32 );
        expDirectUpload::$backend = null;
    }

    protected function tearDown(): void
    {
        $_FILES = $this->files;
        $_POST = $this->post;
        expDirectUpload::reset();
        expDirectUpload::$key = null;
        expDirectUpload::$backend = null;
        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        expDFSS3BackendIntegrationTest::removeBucket( self::$bucket );
        self::$bucket = null;
        parent::tearDownAfterClass();
    }

    private function staging( $name = 'a.jpg' )
    {
        return eZSys::storageDirectory() . '/' . expDirectUpload::STAGING . '/abc/' . $name;
    }

    public function testTicketIsBoundToSessionLifetimeAndStaging()
    {
        $ticket = expDirectUpload::ticket( $this->staging(), 10, 'image/jpeg', 'sess-1', time() + 60 );
        $this->assertSame( $this->staging(), expDirectUpload::verify( $ticket, 'sess-1' )['p'] );
        $this->assertNull( expDirectUpload::verify( $ticket, 'sess-2' ), 'another session' );
        $this->assertNull( expDirectUpload::verify( $ticket . 'x', 'sess-1' ), 'changed signature' );
        $this->assertNull( expDirectUpload::verify( expDirectUpload::ticket( $this->staging(), 10, 'image/jpeg', 'sess-1', time() - 1 ), 'sess-1' ), 'expired' );
        $this->assertNull( expDirectUpload::verify( expDirectUpload::ticket( 'var/site/storage/images/x.jpg', 10, 'image/jpeg', 'sess-1', time() + 60 ), 'sess-1' ), 'outside the staging folder' );
    }

    public function testNamesAreCleaned()
    {
        $this->assertSame( 'passwd', expDirectUpload::cleanName( '../../etc/passwd' ) );
        $this->assertSame( 'htaccess', expDirectUpload::cleanName( '.htaccess' ) );
        $this->assertSame( 'a_b.png', expDirectUpload::cleanName( "a\nb.png" ) );
    }

    private function useStore()
    {
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() || expDFSS3BackendIntegrationTest::storeSettings( 'x' ) === null )
            $this->markTestSkipped( 'Needs an S3-compatible store (EXP_TEST_S3_ENDPOINT ...)' );
        if ( self::$bucket === null )
        {
            $bucket = 'exp-du-' . bin2hex( random_bytes( 5 ) );
            expDFSFileHandlerS3Backend::createClient( expDFSS3BackendIntegrationTest::storeSettings( $bucket ) )->createBucket( array( 'Bucket' => $bucket ) );
            self::$bucket = $bucket;
        }
        $settings = expDFSS3BackendIntegrationTest::storeSettings( self::$bucket );
        expDirectUpload::$backend = new expDFSFileHandlerS3Backend( expDFSFileHandlerS3Backend::createClient( $settings ), $settings );
        return expDirectUpload::$backend;
    }

    public function testRefusedFiles()
    {
        $this->useStore();
        $this->assertArrayHasKey( 'error', expDirectUpload::presign( 'shell.php', 10, 'text/plain', 's' ) );
        $this->assertArrayHasKey( 'error', expDirectUpload::presign( 'a.jpg', 0, 'image/jpeg', 's' ) );
        $this->assertArrayHasKey( 'error', expDirectUpload::presign( 'a.jpg', expDirectUpload::maxSize() + 1, 'image/jpeg', 's' ) );
    }

    public function testTheWholeWayFromBrowserToStorage()
    {
        $backend = $this->useStore();
        $content = "\xFF\xD8\xFF\xE0" . random_bytes( 2000 );
        $signed = expDirectUpload::presign( 'holiday photo.jpg', strlen( $content ), 'image/jpeg', expDirectUpload::sessionId() );
        $this->assertArrayNotHasKey( 'error', $signed );

        // the browser
        $response = ( new GuzzleHttp\Client() )->request( 'PUT', $signed['url'], array( 'headers' => $signed['headers'], 'body' => $content, 'http_errors' => false ) );
        $this->assertSame( 200, $response->getStatusCode() );

        // the form submit
        $_POST['ContentObjectAttribute_data_imagename_7__direct'] = $signed['ticket'];
        unset( $_FILES['ContentObjectAttribute_data_imagename_7'] );
        $this->assertTrue( eZHTTPFile::canFetch( 'ContentObjectAttribute_data_imagename_7' ) );
        $file = eZHTTPFile::fetch( 'ContentObjectAttribute_data_imagename_7' );
        $this->assertInstanceOf( 'eZHTTPFile', $file );
        $this->assertSame( 'holiday photo.jpg', $file->attribute( 'original_filename' ) );
        $this->assertSame( strlen( $content ), (int)$file->attribute( 'filesize' ) );
        $this->assertTrue( $file->store( 'directuploadtest' ), 'stored as an uploaded file would be' );
        $this->assertSame( $content, file_get_contents( $file->attribute( 'filename' ) ) );
        @unlink( $file->attribute( 'filename' ) );

        $staged = parse_url( $signed['url'], PHP_URL_PATH );
        $this->assertFalse( $backend->existsOnDFS( substr( $staged, strpos( $staged, eZSys::storageDirectory() ) ) ), 'the staging object is gone' );
        unset( $GLOBALS['eZHTTPFile-ContentObjectAttribute_data_imagename_7'] );
    }

    public function testATicketOfAnotherSessionIsNotAdopted()
    {
        $this->useStore();
        $signed = expDirectUpload::presign( 'x.pdf', 5, 'application/pdf', 'someone-else' );
        $_POST['f__direct'] = $signed['ticket'];
        unset( $_FILES['f'] );
        $previous = eZDebug::instance()->setHandleType( eZDebug::HANDLE_NONE );
        try
        {
            $this->assertSame( 0, expDirectUpload::adopt() );
        }
        finally
        {
            eZDebug::instance()->setHandleType( $previous );
        }
        $this->assertArrayNotHasKey( 'f', $_FILES );
    }

    public function testCleanupRemovesOnlyOldStagingObjects()
    {
        $backend = $this->useStore();
        $backend->createFileOnDFS( $this->staging( 'fresh.bin' ), 'x' );
        $this->assertSame( 0, expDirectUpload::cleanup( 3600 ), 'a fresh upload stays' );
        $this->assertSame( 1, expDirectUpload::cleanup( -10 ), 'everything older than now + 10 s' );
        $this->assertFalse( $backend->existsOnDFS( $this->staging( 'fresh.bin' ) ) );
    }
}
