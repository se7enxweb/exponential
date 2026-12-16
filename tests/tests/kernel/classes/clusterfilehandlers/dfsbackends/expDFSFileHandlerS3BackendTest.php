<?php
/**
 * The S3 DFS file backend (expDFSFileHandlerS3Backend) without a store: key mapping and the refusal of dot segments,
 * range headers, public URLs, settings checks, the client configuration (provider chain, secret names, endpoint),
 * the message when the SDK is missing, and log lines that never carry a credential. The round trips against a real
 * store are in expDFSS3BackendIntegrationTest (MinIO).
 *
 *   php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSFileHandlerS3BackendTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expDFSFileHandlerS3BackendTest extends ezpTestCase
{
    /** @return expDFSFileHandlerS3Backend on a client that must not be called */
    private function backend( array $settings = array(), $client = null )
    {
        $client = $client ?: new class {
            public function __call( $name, $arguments )
            {
                throw new LogicException( "No request expected, got $name" );
            }
        };
        return new expDFSFileHandlerS3Backend( $client, $settings + array( 'Bucket' => 'test-bucket', 'Region' => 'eu-central-1' ) );
    }

    public function testKeyIsPrefixPlusPathWithoutLeadingSlash()
    {
        $backend = $this->backend( array( 'Prefix' => expDFSFileHandlerS3Backend::normalizePrefix( '/site-a/' ) ) );
        $this->assertSame( 'site-a/var/site/storage/images/a/b.png', $backend->key( 'var/site/storage/images/a/b.png' ) );
        $this->assertSame( 'site-a/var/x.txt', $backend->key( '/var/x.txt' ) );
        $this->assertSame( 'var/site/storage/images/a/b.png', $backend->pathOfKey( 'site-a/var/site/storage/images/a/b.png' ) );
        $this->assertFalse( $backend->pathOfKey( 'site-b/var/x.txt' ) );

        $plain = $this->backend();
        $this->assertSame( 'var/site/Some File (1).PNG', $plain->key( 'var/site/Some File (1).PNG' ), 'case and characters are kept' );
    }

    public function testNormalizePrefix()
    {
        $this->assertSame( '', expDFSFileHandlerS3Backend::normalizePrefix( '' ) );
        $this->assertSame( '', expDFSFileHandlerS3Backend::normalizePrefix( '/' ) );
        $this->assertSame( 'a/b/', expDFSFileHandlerS3Backend::normalizePrefix( '/a/b' ) );
    }

    public static function dotPaths()
    {
        return array( array( 'var/../etc/passwd' ), array( './var/x' ), array( 'var/site/.' ), array( '..' ), array( '' ) );
    }

    /**
     * @dataProvider dotPaths
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('dotPaths')]
    public function testDotSegmentsAreRefusedWithoutARequest( $path )
    {
        $backend = $this->backend();
        $this->expectException( InvalidArgumentException::class );
        $backend->key( $path );
    }

    public function testOperationsOnARefusedPathFailWithoutARequest()
    {
        $backend = $this->backend();
        $this->assertFalse( $backend->getContents( 'var/../x' ) );
        $this->assertFalse( $backend->createFileOnDFS( 'var/../x', 'data' ) );
        $this->assertFalse( $backend->existsOnDFS( 'var/../x' ) );
        $this->assertFalse( $backend->getDfsFileSize( 'var/../x' ) );
        $this->assertFalse( $backend->copyFromDFSToDFS( 'var/a', 'var/../b' ) );
        $this->assertFalse( $backend->renameOnDFS( 'var/../a', 'var/b' ) );
        $this->assertFalse( $backend->delete( array( 'var/a', 'var/../b' ) ) );
    }

    public function testRangeHeader()
    {
        $this->assertSame( '', expDFSFileHandlerS3Backend::rangeHeader( 0, false ) );
        $this->assertSame( 'bytes=1000-', expDFSFileHandlerS3Backend::rangeHeader( 1000, false ) );
        $this->assertSame( 'bytes=1000-1999', expDFSFileHandlerS3Backend::rangeHeader( 1000, 1000 ) );
        $this->assertSame( 'bytes=0-9', expDFSFileHandlerS3Backend::rangeHeader( false, 10 ) );
        $this->assertSame( '', expDFSFileHandlerS3Backend::rangeHeader( 5, 0 ) );
    }

    public function testApplyServerUri()
    {
        $this->assertSame( 'var/site/storage/images/a/b.png', $this->backend()->applyServerUri( 'var/site/storage/images/a/b.png' ),
                           'no public base URL: the path unchanged' );
        $cdn = $this->backend( array( 'PublicBaseUrl' => 'https://cdn.example.com/' ) );
        $this->assertSame( 'https://cdn.example.com/var/site/storage/images/a/b.png', $cdn->applyServerUri( 'var/site/storage/images/a/b.png' ) );
        $this->assertSame( 'https://cdn.example.com/var/site/storage/images/a/b.png', $cdn->applyServerUri( '/var/site/storage/images/a/b.png' ) );
    }

    public function testSettingsProblems()
    {
        $problems = expDFSFileHandlerS3Backend::settingsProblems( array() );
        $this->assertNotEmpty( preg_grep( '/Bucket is empty/', $problems ) );
        $this->assertNotEmpty( preg_grep( '/Region is empty/', $problems ) );

        $problems = expDFSFileHandlerS3Backend::settingsProblems( array( 'Bucket' => 'b-1', 'Region' => 'eu-central-1', 'PartSize' => 4,
                                                                          'AccessKeyIdSecret' => 'env:A', 'Endpoint' => 'minio:9000' ) );
        $this->assertNotEmpty( preg_grep( '/PartSize/', $problems ) );
        $this->assertNotEmpty( preg_grep( '/set together/', $problems ) );
        $this->assertNotEmpty( preg_grep( '/Endpoint must be/', $problems ) );

        if ( expDFSFileHandlerS3Backend::sdkAvailable() )
            $this->assertSame( array(), expDFSFileHandlerS3Backend::settingsProblems( array( 'Bucket' => 'b-1', 'Region' => 'eu-central-1' ) ) );
    }

    public function testSettingsAreReadAndTypedFromTheIni()
    {
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', 'Bucket', 'my-bucket' );
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', 'Prefix', 'site-a' );
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', 'UsePathStyleEndpoint', 'true' );
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', 'PresignedUploads', 'disabled' );
        ezpINIHelper::setINISetting( 'file.ini', 'eZDFSS3Settings', 'PartSize', '32' );
        try
        {
            $settings = expDFSFileHandlerS3Backend::settings();
        }
        finally
        {
            ezpINIHelper::restoreINISettings();
        }
        $this->assertSame( 'my-bucket', $settings['Bucket'] );
        $this->assertSame( 'site-a/', $settings['Prefix'] );
        $this->assertTrue( $settings['UsePathStyleEndpoint'] );
        $this->assertFalse( $settings['PresignedUploads'] );
        $this->assertSame( 32, $settings['PartSize'] );
    }

    public function testClientConfigUsesTheProviderChainWithoutSecrets()
    {
        $config = expDFSFileHandlerS3Backend::clientConfig( array( 'Bucket' => 'b', 'Region' => 'eu-central-1' ) );
        $this->assertSame( 'eu-central-1', $config['region'] );
        $this->assertArrayNotHasKey( 'credentials', $config, 'no credentials: the SDK default provider chain' );
        $this->assertArrayNotHasKey( 'endpoint', $config );
        $this->assertArrayNotHasKey( 'use_path_style_endpoint', $config );

        $config = expDFSFileHandlerS3Backend::clientConfig( array( 'Region' => 'eu01', 'Profile' => 'deploy' ) );
        $this->assertSame( 'deploy', $config['profile'] );
    }

    public function testClientConfigResolvesSecretNamesAndEndpoint()
    {
        $asked = array();
        $resolver = function ( $name ) use ( &$asked ) {
            $asked[] = $name;
            return $name === 'env:S3_KEY' ? 'AKIDEXAMPLE' : 'value-of-' . $name;
        };
        $config = expDFSFileHandlerS3Backend::clientConfig( array(
            'Region' => 'us-east-1', 'Endpoint' => 'http://127.0.0.1:9000', 'UsePathStyleEndpoint' => true,
            'AccessKeyIdSecret' => 'env:S3_KEY', 'SecretAccessKeySecret' => 's3_secret',
        ), $resolver );
        $this->assertSame( array( 'env:S3_KEY', 's3_secret' ), $asked );
        $this->assertSame( array( 'key' => 'AKIDEXAMPLE', 'secret' => 'value-of-s3_secret' ), $config['credentials'] );
        $this->assertSame( 'http://127.0.0.1:9000', $config['endpoint'] );
        $this->assertTrue( $config['use_path_style_endpoint'] );
    }

    public function testSecretNamesWithoutValueAreAnErrorThatNamesTheSecrets()
    {
        try
        {
            expDFSFileHandlerS3Backend::clientConfig( array( 'Region' => 'r', 'AccessKeyIdSecret' => 'env:NOT_SET_ANYWHERE',
                                                             'SecretAccessKeySecret' => 'env:NOT_SET_EITHER' ), function () { return null; } );
            $this->fail( 'Expected an exception' );
        }
        catch ( eZDFSFileHandlerBackendException $e )
        {
            $this->assertStringContainsString( 'env:NOT_SET_ANYWHERE', $e->getMessage() );
        }
    }

    public function testMissingSdkMessageNamesThePackageAndTheCommand()
    {
        $message = expDFSFileHandlerS3Backend::sdkMissingMessage();
        $this->assertStringContainsString( 'aws/aws-sdk-php', $message );
        $this->assertStringContainsString( 'composer require aws/aws-sdk-php', $message );
    }

    public function testAccessDeniedIsLoggedWithBucketOperationAndCodeButNoCredential()
    {
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() )
            $this->markTestSkipped( 'The AWS SDK for PHP is not installed' );
        $secret = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';
        $client = new class( $secret ) {
            private $secret;
            public function __construct( $secret )
            {
                $this->secret = $secret;
            }
            public function __call( $name, $arguments )
            {
                throw new Aws\S3\Exception\S3Exception(
                    "Error executing \"$name\"; credentials AKIDEXAMPLE {$this->secret}",
                    new Aws\Command( ucfirst( $name ) ),
                    array( 'code' => 'AccessDenied', 'response' => new GuzzleHttp\Psr7\Response( 403 ) )
                );
            }
        };
        $backend = $this->backend( array(), $client );
        $previous = eZDebug::instance()->setHandleType( eZDebug::HANDLE_NONE );
        try
        {
            $this->assertFalse( $backend->createFileOnDFS( 'var/site/storage/x.txt', 'data' ) );
        }
        finally
        {
            eZDebug::instance()->setHandleType( $previous );
        }
        $log = (string)$backend->lastError();
        $this->assertStringContainsString( "bucket 'test-bucket'", $log );
        $this->assertStringContainsString( 'createFileOnDFS', $log );
        $this->assertStringContainsString( 'AccessDenied', $log );
        $this->assertStringContainsString( 'HTTP 403', $log );
        $this->assertStringNotContainsString( $secret, $log );
        $this->assertStringNotContainsString( 'AKIDEXAMPLE', $log );
    }

    public function testExistsThrowsWhenTheStoreCannotBeAsked()
    {
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() )
            $this->markTestSkipped( 'The AWS SDK for PHP is not installed' );
        $client = new class {
            public function headObject( $args )
            {
                throw new Aws\S3\Exception\S3Exception( 'denied', new Aws\Command( 'HeadObject' ),
                    array( 'code' => 'AccessDenied', 'response' => new GuzzleHttp\Psr7\Response( 403 ) ) );
            }
        };
        $backend = $this->backend( array(), $client );
        $previous = eZDebug::instance()->setHandleType( eZDebug::HANDLE_NONE );
        try
        {
            $this->expectException( eZDFSFileHandlerBackendException::class );
            $backend->existsOnDFS( 'var/x' );
        }
        finally
        {
            eZDebug::instance()->setHandleType( $previous );
        }
    }

    public function testNotFoundIsNoErrorForExistsAndSize()
    {
        if ( !expDFSFileHandlerS3Backend::sdkAvailable() )
            $this->markTestSkipped( 'The AWS SDK for PHP is not installed' );
        $client = new class {
            public function headObject( $args )
            {
                throw new Aws\S3\Exception\S3Exception( 'not found', new Aws\Command( 'HeadObject' ),
                    array( 'code' => 'NotFound', 'response' => new GuzzleHttp\Psr7\Response( 404 ) ) );
            }
        };
        $backend = $this->backend( array(), $client );
        $this->assertFalse( $backend->existsOnDFS( 'var/x' ) );
        $this->assertFalse( $backend->getDfsFileSize( 'var/x' ) );
    }
}
