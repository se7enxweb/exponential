<?php
/**
 * The DFS backend parity checks (expDFSBackendParityChecks) with the S3 file backend (expDFSFileHandlerS3Backend)
 * instead of the NFS mount: the metadata in a throwaway SQLite database (as expDFSSQLiteBackendIntegrationTest), the
 * files in a throwaway bucket of an S3-compatible store (MinIO in CI). Every check that passes with the mount passes
 * with the bucket.
 *
 * Skipped without a store or without pdo_sqlite:
 *   EXP_TEST_S3_ENDPOINT=http://127.0.0.1:9000 EXP_TEST_S3_ACCESS_KEY=... EXP_TEST_S3_SECRET_KEY=... \
 *   php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSS3SQLiteParityTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group cluster-live
 */

require_once __DIR__ . '/expDFSSQLiteBackendIntegrationTest.php';
require_once __DIR__ . '/expDFSS3BackendIntegrationTest.php';

#[\PHPUnit\Framework\Attributes\Group('cluster-live')]
class expDFSS3SQLiteParityTest extends expDFSSQLiteBackendIntegrationTest
{
    /** @var string|null the throwaway bucket of the class */
    private static $s3Bucket = null;

    /** @var expDFSFileHandlerS3Backend|null a backend on the bucket, outside the cluster handler */
    private $s3;

    /** @var string|null why there is no bucket */
    private static $s3Skip = null;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$s3Skip = null;
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() )
        {
            self::$s3Skip = expDFSFileHandlerS3Backend::sdkMissingMessage();
            return;
        }
        $settings = expDFSS3BackendIntegrationTest::storeSettings( 'unused' );
        if ( $settings === null )
        {
            self::$s3Skip = 'No S3-compatible store: set EXP_TEST_S3_ENDPOINT, EXP_TEST_S3_ACCESS_KEY and EXP_TEST_S3_SECRET_KEY';
            return;
        }
        $bucket = 'exp-s3parity-' . bin2hex( random_bytes( 5 ) );
        try
        {
            expDFSFileHandlerS3Backend::createClient( $settings )->createBucket( array( 'Bucket' => $bucket ) );
            self::$s3Bucket = $bucket;
        }
        catch ( Exception $e )
        {
            self::$s3Skip = 'Cannot create a bucket: ' . get_class( $e );
        }
    }

    protected static function engineSetUp()
    {
        if ( self::$s3Skip !== null )
            return self::$s3Skip;
        return parent::engineSetUp();
    }

    protected static function engineTearDown()
    {
        parent::engineTearDown();
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        expDFSS3BackendIntegrationTest::removeBucket( self::$s3Bucket );
        self::$s3Bucket = null;
    }

    protected function engineSettings()
    {
        return parent::engineSettings() + array( 'DFSBackend' => 'expDFSFileHandlerS3Backend' );
    }

    protected function setUp(): void
    {
        $settings = expDFSS3BackendIntegrationTest::storeSettings( (string)self::$s3Bucket );
        if ( $settings !== null && self::$s3Bucket !== null )
        {
            $settings['Prefix'] = 'parity-' . getmypid() . '/';
            foreach ( $settings as $name => $value )
                ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', $name, is_bool( $value ) ? ( $value ? 'true' : 'false' ) : (string)$value );
        }
        parent::setUp();
        $this->s3 = expDFSFileHandlerS3Backend::build();
    }

    /**
     * The gateway of index_cluster.php with the files in the bucket: the metadata from the SQLite gateway, the bytes
     * and ranges from the object store (ezpClusterGateway::passthroughObject(), what CLUSTER_S3_BUCKET switches on).
     */
    public function testGatewayServesMetadataAndRanges()
    {
        $path = $this->path( 'storage/original/application/file.bin' );
        $data = random_bytes( 150000 );
        $this->backend->_storeContents( $path, $data, 'binaryfile', 'application/octet-stream', 1700000000 );

        if ( !class_exists( 'ezpClusterGateway', false ) )
            require_once dirname( __DIR__, 6 ) . '/kernel/clustering/gateway.php';
        require_once dirname( __DIR__, 6 ) . '/kernel/clustering/dfssqlite.php';
        $gateway = new expDfsSQLiteClusterGateway( array( 'name' => $this->engineSettings()['DBName'], 'charset' => 'utf-8' ) );
        $gateway->connect();
        $this->assertSame( array( 'datatype' => 'application/octet-stream', 'size' => '150000', 'mtime' => '1700000000' ),
                           $gateway->fetchFileMetadata( $path ) );
        $gateway->close();

        $settings = $this->s3->getSettings();
        $store = array(
            'bucket' => $settings['Bucket'], 'region' => $settings['Region'], 'prefix' => $settings['Prefix'],
            'endpoint' => $settings['Endpoint'], 'path_style' => true,
            'credentials' => array( 'key' => getenv( 'EXP_TEST_S3_ACCESS_KEY' ), 'secret' => getenv( 'EXP_TEST_S3_SECRET_KEY' ) ),
        );
        ob_start();
        ezpClusterGateway::passthroughObject( $store, $path, 100, 70000 );
        $this->assertSame( substr( $data, 100, 70000 ), ob_get_clean() );
        ob_start();
        ezpClusterGateway::passthroughObject( $store, $path, false, 150000 );
        $this->assertSame( $data, ob_get_clean() );

        $this->expectException( RuntimeException::class );
        ezpClusterGateway::passthroughObject( $store, $this->path( 'storage/none.bin' ) );
    }

    /** The file is in the bucket */
    protected function onDFS( $path )
    {
        return $this->s3->existsOnDFS( $path );
    }
}
