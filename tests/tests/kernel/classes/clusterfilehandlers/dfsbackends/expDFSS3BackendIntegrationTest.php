<?php
/**
 * The S3 DFS file backend (expDFSFileHandlerS3Backend) against a real S3-compatible store (MinIO in CI): round trips
 * between two instances, binary safety, multipart uploads without holding the file in memory, ranged reads, the
 * crash-safe rename order, batch deletes, listing, credentials from secret names, presigned uploads, the check
 * (missing bucket, access, orphans) and the resumable migration.
 *
 * Needs a store; skipped without it:
 *   EXP_TEST_S3_ENDPOINT=http://127.0.0.1:9000 EXP_TEST_S3_ACCESS_KEY=... EXP_TEST_S3_SECRET_KEY=... \
 *   php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSS3BackendIntegrationTest.php
 *
 * Every test class run makes a throwaway bucket (exp-s3test-<random>) and removes it with its objects at the end. The
 * local files live under var/tmp/dfss3-<pid>/.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group cluster-live
 */

#[\PHPUnit\Framework\Attributes\Group('cluster-live')]
class expDFSS3BackendIntegrationTest extends ezpTestCase
{
    /** @var string|null the throwaway bucket of the class */
    protected static $bucket = null;

    /** @var string|null why the class is skipped */
    protected static $skip = null;

    /** @var expDFSFileHandlerS3Backend */
    protected $backend;

    /** @var string local folder of the test */
    protected $dir;

    /** @return array|null the store's settings from the environment, null without them */
    public static function storeSettings( $bucket = null )
    {
        $endpoint = getenv( 'EXP_TEST_S3_ENDPOINT' );
        if ( !$endpoint || !getenv( 'EXP_TEST_S3_ACCESS_KEY' ) || !getenv( 'EXP_TEST_S3_SECRET_KEY' ) )
            return null;
        return array(
            'Bucket' => $bucket ?: (string)self::$bucket,
            'Region' => getenv( 'EXP_TEST_S3_REGION' ) ?: 'us-east-1',
            'Endpoint' => $endpoint,
            'UsePathStyleEndpoint' => true,
            'AccessKeyIdSecret' => 'env:EXP_TEST_S3_ACCESS_KEY',
            'SecretAccessKeySecret' => 'env:EXP_TEST_S3_SECRET_KEY',
            'MultipartThreshold' => 5,
            'PartSize' => 5,
        );
    }

    /**
     * Makes the throwaway bucket once per class.
     *
     * @return string|null why the class is skipped
     */
    public static function prepareBucket()
    {
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() )
            return expDFSFileHandlerS3Backend::sdkMissingMessage();
        $settings = self::storeSettings( 'unused' );
        if ( $settings === null )
            return 'No S3-compatible store: set EXP_TEST_S3_ENDPOINT, EXP_TEST_S3_ACCESS_KEY and EXP_TEST_S3_SECRET_KEY';
        $bucket = 'exp-s3test-' . bin2hex( random_bytes( 5 ) );
        try
        {
            expDFSFileHandlerS3Backend::createClient( $settings )->createBucket( array( 'Bucket' => $bucket ) );
        }
        catch ( Exception $e )
        {
            return 'Cannot create a bucket on ' . $settings['Endpoint'] . ': ' . get_class( $e ) . ' ' . expDFSFileHandlerS3Backend::errorCode( $e );
        }
        self::$bucket = $bucket;
        return null;
    }

    /** Empties and removes the throwaway bucket */
    public static function removeBucket( $bucket )
    {
        $settings = self::storeSettings( $bucket );
        if ( $settings === null || !$bucket )
            return;
        try
        {
            $client = expDFSFileHandlerS3Backend::createClient( $settings );
            Aws\S3\BatchDelete::fromListObjects( $client, array( 'Bucket' => $bucket ) )->delete();
            $client->deleteBucket( array( 'Bucket' => $bucket ) );
        }
        catch ( Exception $e )
        {
            fwrite( STDERR, "Cannot remove the test bucket $bucket: " . get_class( $e ) . "\n" );
        }
    }

    public static function tearDownAfterClass(): void
    {
        self::removeBucket( self::$bucket );
        self::$bucket = null;
        self::$skip = null;
        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();
        if ( self::$bucket === null && self::$skip === null )
            self::$skip = self::prepareBucket();
        if ( self::$skip !== null )
            $this->markTestSkipped( self::$skip );
        $this->backend = $this->newBackend();
        $this->dir = 'var/tmp/dfss3-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        eZDir::mkdir( $this->dir, false, true );
    }

    protected function tearDown(): void
    {
        if ( $this->dir && strpos( $this->dir, 'var/tmp/dfss3-' ) === 0 && is_dir( $this->dir ) )
            eZDir::recursiveDelete( $this->dir );
        parent::tearDown();
    }

    /** @return expDFSFileHandlerS3Backend a backend of its own, as a second instance of the installation would have */
    protected function newBackend( array $settings = array(), $class = 'expDFSFileHandlerS3Backend' )
    {
        $settings = $settings + self::storeSettings();
        return new $class( expDFSFileHandlerS3Backend::createClient( $settings ), $settings );
    }

    protected function localFile( $name, $content )
    {
        $path = $this->dir . '/' . $name;
        eZFile::create( basename( $path ), dirname( $path ), $content );
        return $path;
    }

    public function testUploadOnOneInstanceReadOnAnotherWithAnEmptyDisk()
    {
        $content = random_bytes( 4096 );
        $this->assertTrue( $this->backend->copyToDFS( $this->localFile( 'a.png', $content ), 'var/site/storage/images/a/a.png' ) );

        $second = $this->newBackend();
        $target = $this->dir . '/other-instance/var/site/storage/images/a/a.png';
        $this->assertFalse( file_exists( $target ) );
        $this->assertTrue( $second->copyFromDFS( 'var/site/storage/images/a/a.png', $target ), 'the missing directories are made' );
        $this->assertSame( $content, file_get_contents( $target ) );
        $this->assertSame( array(), glob( dirname( $target ) . '/.*s3tmp*' ), 'no temporary file is left' );
        $this->assertEqualsWithDelta( time(), filemtime( $target ), 120, 'the local copy has the object time' );
        $this->assertSame( 'image/png', $second->head( 'var/site/storage/images/a/a.png' )['ContentType'] );
    }

    public function testBinarySafeContentAndSize()
    {
        $content = "\0\xff\xfe invalid UTF-8 \xc3\x28 \0\0 end";
        $this->assertTrue( $this->backend->createFileOnDFS( 'var/cache/bin.dat', $content ) );
        $this->assertSame( $content, $this->backend->getContents( 'var/cache/bin.dat' ) );
        $this->assertSame( strlen( $content ), $this->backend->getDfsFileSize( 'var/cache/bin.dat' ) );
        $this->assertTrue( $this->backend->existsOnDFS( 'var/cache/bin.dat' ) );
        $this->assertFalse( $this->backend->existsOnDFS( 'var/cache/none.dat' ) );
        $this->assertFalse( $this->backend->getContents( 'var/cache/none.dat' ) );
        $this->assertFalse( $this->backend->getDfsFileSize( 'var/cache/none.dat' ) );
        $this->assertTrue( $this->backend->createFileOnDFS( 'var/cache/empty.dat', '' ) );
        $this->assertSame( '', $this->backend->getContents( 'var/cache/empty.dat' ) );
        $this->assertSame( 0, $this->backend->getDfsFileSize( 'var/cache/empty.dat' ) );
    }

    public function testUploadAboveThePartSizeGoesInPartsWithoutTheFileInMemory()
    {
        $size = 24 * 1048576;
        $path = $this->dir . '/big.bin';
        $fp = fopen( $path, 'wb' );
        $block = random_bytes( 1048576 );
        for ( $i = 0; $i < 24; $i++ )
            fwrite( $fp, $block );
        fclose( $fp );
        $hash = md5_file( $path );

        if ( function_exists( 'memory_reset_peak_usage' ) )
            memory_reset_peak_usage();
        $before = memory_get_peak_usage();
        $this->assertTrue( $this->backend->copyToDFS( $path, 'var/site/storage/original/video/big.bin' ) );
        $peak = memory_get_peak_usage() - $before;

        $head = $this->backend->head( 'var/site/storage/original/video/big.bin' );
        $this->assertSame( $size, (int)$head['ContentLength'] );
        $this->assertStringContainsString( '-', trim( (string)$head['ETag'], '"' ), 'a multipart ETag ends in -<parts>' );
        $this->assertLessThan( 5 * 1048576 + 16 * 1048576, $peak, 'memory stays below the part size plus a fixed overhead' );

        $copy = $this->dir . '/big.copy';
        $this->assertTrue( $this->backend->copyFromDFS( 'var/site/storage/original/video/big.bin', $copy ) );
        $this->assertSame( $hash, md5_file( $copy ) );
    }

    public function testRangeRequestDeliversExactlyTheRange()
    {
        $content = '';
        for ( $i = 0; $i < 3000; $i++ )
            $content .= chr( $i % 251 );
        $this->backend->createFileOnDFS( 'var/site/storage/original/video/v.mp4', $content );

        ob_start();
        $this->assertTrue( $this->backend->passthrough( 'var/site/storage/original/video/v.mp4', 1000, 1000 ) );
        $out = ob_get_clean();
        $this->assertSame( substr( $content, 1000, 1000 ), $out );

        $sent = array();
        $client = $this->backend->client();
        $client->getHandlerList()->appendSign( Aws\Middleware::mapRequest( function ( $request ) use ( &$sent ) {
            $sent[] = $request->getHeaderLine( 'Range' );
            return $request;
        } ), 'exp-range-spy' );
        ob_start();
        $this->backend->passthrough( 'var/site/storage/original/video/v.mp4', 2500 );
        $tail = ob_get_clean();
        $client->getHandlerList()->remove( 'exp-range-spy' );
        $this->assertSame( substr( $content, 2500 ), $tail );
        $this->assertSame( array( 'bytes=2500-' ), $sent, 'only the range is fetched' );

        ob_start();
        $this->backend->passthrough( 'var/site/storage/original/video/v.mp4' );
        $this->assertSame( $content, ob_get_clean() );
    }

    public function testCopyRenameAndDelete()
    {
        $this->backend->createFileOnDFS( 'var/a/one.txt', 'one' );
        $this->assertTrue( $this->backend->copyFromDFSToDFS( 'var/a/one.txt', 'var/b/one copy.txt' ) );
        $this->assertSame( 'one', $this->backend->getContents( 'var/b/one copy.txt' ) );
        $this->assertSame( 'one', $this->backend->getContents( 'var/a/one.txt' ) );

        $this->assertTrue( $this->backend->renameOnDFS( 'var/b/one copy.txt', 'var/c/renamed.txt' ) );
        $this->assertFalse( $this->backend->existsOnDFS( 'var/b/one copy.txt' ) );
        $this->assertSame( 'one', $this->backend->getContents( 'var/c/renamed.txt' ) );
        $this->assertFalse( $this->backend->renameOnDFS( 'var/none.txt', 'var/none2.txt' ) );

        $this->assertTrue( $this->backend->delete( 'var/c/renamed.txt' ) );
        $this->assertFalse( $this->backend->existsOnDFS( 'var/c/renamed.txt' ) );
        $this->assertTrue( $this->backend->delete( 'var/c/renamed.txt' ), 'a missing key counts as deleted' );
    }

    public function testRenameInterruptedAfterTheCopyLeavesTheNewNameAndAnOrphan()
    {
        $this->backend->createFileOnDFS( 'var/r/old.txt', 'payload' );
        $crashing = new class( $this->backend->client(), $this->backend->getSettings() ) extends expDFSFileHandlerS3Backend {
            protected function afterRenameCopy( $oldPath, $newPath )
            {
                throw new RuntimeException( 'process stopped' );
            }
        };
        $crashing->renameOnDFS( 'var/r/old.txt', 'var/r/new.txt' );
        $this->assertSame( 'payload', $this->backend->getContents( 'var/r/new.txt' ), 'readable under the new name' );
        $this->assertTrue( $this->backend->existsOnDFS( 'var/r/old.txt' ), 'the old key is left' );

        $known = function ( $path ) {
            return $path !== 'var/r/old.txt';
        };
        $tools = new expClusterS3Tools( $this->backend );
        $this->assertSame( array( 'var/r/old.txt' ), $tools->orphans( $known ), 'the orphan report lists the old name' );
        $this->assertTrue( $tools->deleteOrphans( array( 'var/r/old.txt' ) ) );
        $this->assertFalse( $this->backend->existsOnDFS( 'var/r/old.txt' ) );
        $this->assertTrue( $this->backend->existsOnDFS( 'var/r/new.txt' ) );
    }

    public function testDeleteOfAListAboveTheBatchSizeAndListing()
    {
        $paths = array();
        for ( $i = 0; $i < 1005; $i++ )
        {
            $paths[] = sprintf( 'var/many/%04d.txt', $i );
        }
        $client = $this->backend->client();
        $commands = array();
        foreach ( $paths as $path )
            $commands[] = $client->getCommand( 'PutObject', array( 'Bucket' => self::$bucket, 'Key' => $this->backend->key( $path ), 'Body' => 'x' ) );
        Aws\CommandPool::batch( $client, $commands, array( 'concurrency' => 25 ) );

        $listed = iterator_to_array( $this->backend->getFilesList( 'var/many' ), false );
        sort( $listed );
        $this->assertSame( $paths, $listed, 'the listing pages through more than 1000 keys' );

        $this->assertTrue( $this->backend->delete( array_merge( $paths, array( 'var/many/missing.txt' ) ) ) );
        $this->assertSame( array(), iterator_to_array( $this->backend->getFilesList( 'var/many' ), false ) );
    }

    public function testPrefixKeepsInstallationsApart()
    {
        $a = $this->newBackend( array( 'Prefix' => 'site-a/' ) );
        $b = $this->newBackend( array( 'Prefix' => 'site-b/' ) );
        $a->createFileOnDFS( 'var/x.txt', 'a' );
        $b->createFileOnDFS( 'var/x.txt', 'b' );
        $this->assertSame( 'a', $a->getContents( 'var/x.txt' ) );
        $this->assertSame( 'b', $b->getContents( 'var/x.txt' ) );
        $this->assertSame( array( 'var/x.txt' ), iterator_to_array( $a->getFilesList( 'var' ), false ) );
    }

    public function testWrongCredentialsAreLoggedWithoutTheKey()
    {
        if ( getenv( 'EXP_TEST_S3_NO_AUTH' ) )
            $this->markTestSkipped( 'The store accepts any credentials (EXP_TEST_S3_NO_AUTH, e.g. LocalStack)' );
        putenv( 'EXP_TEST_S3_WRONG_SECRET=not-the-secret-0123456789' );
        $backend = $this->newBackend( array( 'SecretAccessKeySecret' => 'env:EXP_TEST_S3_WRONG_SECRET' ) );
        $previous = eZDebug::instance()->setHandleType( eZDebug::HANDLE_NONE );
        try
        {
            $this->assertFalse( $backend->createFileOnDFS( 'var/denied.txt', 'x' ) );
        }
        finally
        {
            eZDebug::instance()->setHandleType( $previous );
            putenv( 'EXP_TEST_S3_WRONG_SECRET' );
        }
        $log = (string)$backend->lastError();
        $this->assertStringContainsString( "bucket '" . self::$bucket . "'", $log );
        $this->assertStringContainsString( 'createFileOnDFS', $log );
        $this->assertMatchesRegularExpression( '/error (SignatureDoesNotMatch|InvalidAccessKeyId|AccessDenied)/', $log );
        $this->assertStringNotContainsString( 'not-the-secret-0123456789', $log );
        $this->assertStringNotContainsString( (string)getenv( 'EXP_TEST_S3_ACCESS_KEY' ), $log );
    }

    public function testPresignedUploadPutsStraightIntoTheBucket()
    {
        $presigned = $this->backend->presignUpload( 'var/site/storage/upload-staging/abc/photo.jpg', 'image/jpeg', 120 );
        $this->assertSame( 'PUT', $presigned['method'] );
        $this->assertStringContainsString( 'X-Amz-Signature=', $presigned['url'] );
        if ( strlen( (string)getenv( 'EXP_TEST_S3_SECRET_KEY' ) ) >= 8 )
            $this->assertStringNotContainsString( (string)getenv( 'EXP_TEST_S3_SECRET_KEY' ), $presigned['url'] );

        $http = new GuzzleHttp\Client();
        $response = $http->request( 'PUT', $presigned['url'], array( 'headers' => $presigned['headers'], 'body' => 'jpeg-bytes', 'http_errors' => false ) );
        $this->assertSame( 200, $response->getStatusCode() );
        $this->assertSame( 'jpeg-bytes', $this->backend->getContents( 'var/site/storage/upload-staging/abc/photo.jpg' ) );

        if ( getenv( 'EXP_TEST_S3_NO_AUTH' ) )
            return; // the store checks no signatures (LocalStack): an expired address cannot be refused there
        $client = $this->backend->client();
        $command = $client->getCommand( 'PutObject', array( 'Bucket' => self::$bucket, 'Key' => $this->backend->key( 'var/site/storage/upload-staging/abc/late.jpg' ) ) );
        $expired = (string)$client->createPresignedRequest( $command, time() - 5 )->getUri();
        $response = $http->request( 'PUT', $expired, array( 'body' => 'late', 'http_errors' => false ) );
        $this->assertContains( $response->getStatusCode(), array( 400, 403 ), 'an expired address is refused' );
        $this->assertFalse( $this->backend->existsOnDFS( 'var/site/storage/upload-staging/abc/late.jpg' ), 'nothing is stored' );
    }

    public function testGatewayStreamsTheObject()
    {
        $this->backend->createFileOnDFS( 'var/g/file.bin', 'gateway-content' );
        ob_start();
        expDFSFileHandlerS3Backend::streamObject( $this->backend->client(), self::$bucket, $this->backend->key( 'var/g/file.bin' ), 8, 7 );
        $this->assertSame( 'content', ob_get_clean() );
    }

    public function testCheckReportsAMissingBucketWithItsRegion()
    {
        $backend = $this->newBackend( array( 'Bucket' => 'exp-s3test-does-not-exist-' . bin2hex( random_bytes( 3 ) ) ) );
        $lines = array();
        $tools = new expClusterS3Tools( $backend, function ( $status, $text ) use ( &$lines ) {
            $lines[] = "$status $text";
        } );
        $this->assertFalse( $tools->checkAccess() );
        $this->assertMatchesRegularExpression( '/^FAIL The bucket .* does not exist in region us-east-1/', $lines[0] );
    }

    public function testCheckPassesAndRemovesItsTestObject()
    {
        $lines = array();
        $tools = new expClusterS3Tools( $this->backend, function ( $status, $text ) use ( &$lines ) {
            $lines[] = "$status $text";
        } );
        $this->assertTrue( $tools->checkAccess(), implode( "\n", $lines ) );
        $this->assertCount( 6, preg_grep( '/^PASS /', $lines ) );
        $this->assertSame( array(), iterator_to_array( $this->backend->getFilesList( expClusterS3Tools::CHECK_FOLDER ), false ) );
    }

    public function testMigrationDryRunResumeAndMissingFiles()
    {
        $mount = $this->dir . '/share';
        $names = array();
        for ( $i = 0; $i < 7; $i++ )
        {
            $name = "var/site/storage/original/application/file$i.pdf";
            eZFile::create( basename( $name ), dirname( "$mount/$name" ), "content $i" );
            $names[] = $name;
        }
        $names[] = 'var/site/storage/original/application/gone.pdf';
        $page = function ( $offset, $limit ) use ( $names ) {
            return array_slice( $names, $offset, $limit );
        };
        $migrator = $this->newBackend( array( 'Prefix' => 'migration/' ) );
        $tools = new expClusterS3Tools( $migrator );

        $dry = $tools->migrate( $mount, $page, true );
        $this->assertSame( array( 'copied' => 7, 'skipped' => 0, 'failed' => 0, 'missing' => 1, 'total' => 8 ), $dry );
        $this->assertSame( array(), iterator_to_array( $migrator->getFilesList( '' ), false ), 'a dry run writes nothing' );

        // a run stopped after three files
        foreach ( array_slice( $names, 0, 3 ) as $name )
            $migrator->copyToDFS( "$mount/$name", $name );
        $resumed = $tools->migrate( $mount, $page );
        $this->assertSame( 3, $resumed['skipped'], 'files already in the bucket with the same size are skipped' );
        $this->assertSame( 4, $resumed['copied'] );
        $this->assertSame( 1, $resumed['missing'] );
        $this->assertSame( 'content 6', $migrator->getContents( 'var/site/storage/original/application/file6.pdf' ) );
    }
}
