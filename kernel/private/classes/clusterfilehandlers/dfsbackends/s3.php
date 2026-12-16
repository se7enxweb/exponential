<?php
/**
 * File containing the expDFSFileHandlerS3Backend class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A DFS file backend that keeps the cluster's files in an object store speaking the S3 API: Amazon S3, or any
 * S3-compatible store (MinIO, STACKIT Object Storage, Open Telekom Cloud OBS, Google Cloud Storage's XML API) with
 * Endpoint and UsePathStyleEndpoint. The metadata backend (MySQLi, PostgreSQL, SQLite, Oracle, MongoDB ...) and the
 * DFS file handler stay as they are: only file.ini [eZDFSClusteringSettings] DFSBackend changes.
 *
 *   [eZDFSClusteringSettings]
 *   DFSBackend=expDFSFileHandlerS3Backend
 *   [eZDFSS3Settings]
 *   Bucket=my-bucket
 *   Region=eu-central-1
 *
 * Credentials: without settings, the AWS SDK's default provider chain (environment variables, web identity, shared
 * profile, ECS task role, EC2 instance profile; on AWS Lambda the execution role). Outside AWS the INI names two
 * secrets of the kernel's secret store (AccessKeyIdSecret, SecretAccessKeySecret, e.g. "env:S3_ACCESS_KEY_ID"); a key
 * value is never written into an INI file and never reaches a log line.
 *
 * Object key = Prefix + the DFS path (var/site/storage/images/a/b.png). A path with a "." or ".." segment is refused
 * without a request. Large files go up in parts (MultipartThreshold, PartSize); partial reads are ranged requests; a
 * rename is a server-side copy followed by a delete of the old key, so a process stopped in between leaves the file
 * readable under the new name and the old key as an orphan, which exp:cluster:s3:check --orphans lists. That is the
 * same order the MongoDB metadata backend keeps for its multi-document writes: the metadata row moves only after
 * renameOnDFS() returned.
 *
 * Guide: doc/eng-us/features/6.0/dfs-s3-backend.md. Redmine #16915.
 *
 * @since 6.0.15
 * @package kernel
 */
class expDFSFileHandlerS3Backend implements eZDFSFileHandlerDFSBackendInterface, eZDFSFileHandlerDFSBackendFactoryInterface
{
    /** The client class of the AWS SDK for PHP */
    const SDK_CLIENT_CLASS = 'Aws\S3\S3Client';

    /** The Composer package of the SDK */
    const SDK_PACKAGE = 'aws/aws-sdk-php';

    /** Keys per DeleteObjects request (the S3 limit) */
    const DELETE_BATCH = 1000;

    /** Bytes per chunk when a body is copied to the output */
    const OUTPUT_CHUNK = 1048576;

    /** S3 copies one object with CopyObject up to 5 GB; above, in parts */
    const SINGLE_COPY_LIMIT = 5368709120;

    /** @var \Aws\S3\S3Client */
    protected $client;

    /** @var array the settings of settings() */
    protected $settings;

    /** @var string|null the last logged failure of this backend */
    protected $lastError = null;

    /** @var int permission mask of local copies (site.ini [FileSettings] StorageFilePermissions) */
    protected $filePermissionMask = 0666;

    /**
     * @param \Aws\S3\S3Client $client
     * @param array $settings of settings()
     */
    public function __construct( $client, array $settings )
    {
        $this->client = $client;
        $this->settings = $settings + self::defaults();
        if ( class_exists( 'eZINI' ) )
        {
            $permissions = eZINI::instance()->variable( 'FileSettings', 'StorageFilePermissions' );
            if ( $permissions )
                $this->filePermissionMask = octdec( $permissions );
        }
    }

    /**
     * Builds the backend from file.ini [eZDFSS3Settings] (eZDFSFileHandlerBackendFactory calls it).
     *
     * @return expDFSFileHandlerS3Backend
     * @throws eZDFSFileHandlerBackendException when the SDK is missing or the settings are incomplete
     */
    public static function build()
    {
        $settings = self::settings();
        $problems = self::settingsProblems( $settings );
        if ( $problems )
            throw new eZDFSFileHandlerBackendException( 'The S3 DFS backend is not configured: ' . implode( ' ', $problems ) );
        return new self( self::createClient( $settings ), $settings );
    }

    /** @return array the default of every setting */
    public static function defaults()
    {
        return array(
            'Bucket' => '',
            'Region' => '',
            'Prefix' => '',
            'PublicBaseUrl' => '',
            'MultipartThreshold' => 16,
            'PartSize' => 16,
            'Profile' => '',
            'AccessKeyIdSecret' => '',
            'SecretAccessKeySecret' => '',
            'Endpoint' => '',
            'UsePathStyleEndpoint' => false,
            'ConnectTimeout' => 5,
            'Timeout' => 0,
            'PresignedUploads' => false,
            'PresignedUploadTTL' => 900,
        );
    }

    /**
     * The settings of file.ini [eZDFSS3Settings], typed.
     *
     * @param eZINI|null $ini
     * @return array
     */
    public static function settings( $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'file.ini' );
        $settings = self::defaults();
        foreach ( array_keys( $settings ) as $name )
        {
            if ( !$ini->hasVariable( 'eZDFSS3Settings', $name ) )
                continue;
            $value = $ini->variable( 'eZDFSS3Settings', $name );
            if ( is_bool( $settings[$name] ) )
                $value = in_array( strtolower( trim( (string)$value ) ), array( 'enabled', 'true', '1', 'yes' ), true );
            elseif ( is_int( $settings[$name] ) )
                $value = (int)$value;
            else
                $value = trim( (string)$value );
            $settings[$name] = $value;
        }
        $settings['Prefix'] = self::normalizePrefix( $settings['Prefix'] );
        return $settings;
    }

    /**
     * What is wrong with $settings, in plain words; empty when they can be used.
     *
     * @param array $settings
     * @return string[]
     */
    public static function settingsProblems( array $settings )
    {
        $settings += self::defaults();
        $problems = array();
        if ( !self::sdkAvailable() )
            $problems[] = self::sdkMissingMessage();
        if ( $settings['Bucket'] === '' )
            $problems[] = 'file.ini [eZDFSS3Settings] Bucket is empty.';
        elseif ( !preg_match( '/^[a-z0-9][a-z0-9.\-_]{1,254}$/i', $settings['Bucket'] ) )
            $problems[] = "file.ini [eZDFSS3Settings] Bucket '{$settings['Bucket']}' is not a bucket name.";
        if ( $settings['Region'] === '' )
            $problems[] = 'file.ini [eZDFSS3Settings] Region is empty (an S3-compatible store takes any region, e.g. us-east-1).';
        if ( (int)$settings['PartSize'] < 5 )
            $problems[] = 'file.ini [eZDFSS3Settings] PartSize must be at least 5 (MB).';
        if ( (int)$settings['MultipartThreshold'] < 1 )
            $problems[] = 'file.ini [eZDFSS3Settings] MultipartThreshold must be at least 1 (MB).';
        if ( ( $settings['AccessKeyIdSecret'] === '' ) !== ( $settings['SecretAccessKeySecret'] === '' ) )
            $problems[] = 'file.ini [eZDFSS3Settings] AccessKeyIdSecret and SecretAccessKeySecret are set together or not at all.';
        if ( $settings['Endpoint'] !== '' && !preg_match( '#^https?://[^/\s]+#i', $settings['Endpoint'] ) )
            $problems[] = "file.ini [eZDFSS3Settings] Endpoint must be an http:// or https:// address.";
        if ( $settings['PublicBaseUrl'] !== '' && !preg_match( '#^(https?:)?//[^/\s]+#i', $settings['PublicBaseUrl'] ) )
            $problems[] = "file.ini [eZDFSS3Settings] PublicBaseUrl must be an http:// or https:// address.";
        return $problems;
    }

    /** @return bool whether the AWS SDK for PHP is installed */
    public static function sdkAvailable()
    {
        return class_exists( self::SDK_CLIENT_CLASS );
    }

    /** @return string the message when the SDK is missing, with the package and the command that installs it */
    public static function sdkMissingMessage()
    {
        return 'The S3 DFS backend needs the AWS SDK for PHP (Composer package ' . self::SDK_PACKAGE . '), which is not installed: '
             . 'composer require ' . self::SDK_PACKAGE;
    }

    /**
     * The client configuration of $settings: region, endpoint, addressing, timeouts and credentials. Without secret
     * names or profile, no credentials are given, so the SDK's default provider chain applies.
     *
     * @param array $settings
     * @param callable|null $secret resolves a secret name to its value (expSecrets::get by default)
     * @return array
     */
    public static function clientConfig( array $settings, $secret = null )
    {
        $settings += self::defaults();
        $config = array(
            'version' => '2006-03-01',
            'region' => $settings['Region'],
            'http' => array( 'connect_timeout' => (float)$settings['ConnectTimeout'] ),
            // checksums only where S3 requires them: S3-compatible stores (MinIO, LocalStack, OBS) differ in the
            // newer default checksums, and a ranged read has no checksum of its own
            'request_checksum_calculation' => 'when_required',
            'response_checksum_validation' => 'when_required',
        );
        if ( (float)$settings['Timeout'] > 0 )
            $config['http']['timeout'] = (float)$settings['Timeout'];
        if ( $settings['Endpoint'] !== '' )
            $config['endpoint'] = $settings['Endpoint'];
        if ( $settings['UsePathStyleEndpoint'] )
            $config['use_path_style_endpoint'] = true;

        if ( $settings['AccessKeyIdSecret'] !== '' && $settings['SecretAccessKeySecret'] !== '' )
        {
            $secret = $secret ?: array( 'expSecrets', 'get' );
            $key = call_user_func( $secret, $settings['AccessKeyIdSecret'] );
            $value = call_user_func( $secret, $settings['SecretAccessKeySecret'] );
            if ( $key === null || $key === '' || $value === null || $value === '' )
                throw new eZDFSFileHandlerBackendException(
                    "The S3 DFS backend's secrets '{$settings['AccessKeyIdSecret']}' and '{$settings['SecretAccessKeySecret']}' do not both have a value." );
            $config['credentials'] = array( 'key' => $key, 'secret' => $value );
        }
        elseif ( $settings['Profile'] !== '' )
        {
            $config['profile'] = $settings['Profile'];
        }
        return $config;
    }

    /**
     * A client for $settings.
     *
     * @param array $settings
     * @return \Aws\S3\S3Client
     * @throws eZDFSFileHandlerBackendException when the SDK is missing
     */
    public static function createClient( array $settings )
    {
        if ( !self::sdkAvailable() )
            throw new eZDFSFileHandlerBackendException( self::sdkMissingMessage() );
        $class = self::SDK_CLIENT_CLASS;
        return new $class( self::clientConfig( $settings ) );
    }

    /**
     * "", or the prefix without a leading slash and with one trailing slash.
     *
     * @param string $prefix
     * @return string
     */
    public static function normalizePrefix( $prefix )
    {
        $prefix = trim( (string)$prefix, " \t/" );
        return $prefix === '' ? '' : $prefix . '/';
    }

    /** @return \Aws\S3\S3Client */
    public function client()
    {
        return $this->client;
    }

    /** @return string */
    public function bucket()
    {
        return $this->settings['Bucket'];
    }

    /** @return string the key prefix, "" or ending in "/" */
    public function prefix()
    {
        return $this->settings['Prefix'];
    }

    /** @return string|null the last failure this backend logged (bucket, operation, path, error code; never a credential) */
    public function lastError()
    {
        return $this->lastError;
    }

    /** @return array */
    public function getSettings()
    {
        return $this->settings;
    }

    /**
     * The object key of a DFS path.
     *
     * @param string $filePath
     * @return string
     * @throws InvalidArgumentException for an empty path or one with a "." or ".." segment
     */
    public function key( $filePath )
    {
        $path = ltrim( str_replace( '\\', '/', (string)$filePath ), '/' );
        if ( $path === '' )
            throw new InvalidArgumentException( 'An empty path has no object key.' );
        foreach ( explode( '/', $path ) as $segment )
        {
            if ( $segment === '.' || $segment === '..' )
                throw new InvalidArgumentException( "The path '$filePath' has a '$segment' segment." );
        }
        return $this->settings['Prefix'] . $path;
    }

    /**
     * The DFS path of an object key, or false when the key is not below the prefix.
     *
     * @param string $key
     * @return string|false
     */
    public function pathOfKey( $key )
    {
        $prefix = $this->settings['Prefix'];
        if ( $prefix !== '' && strpos( $key, $prefix ) !== 0 )
            return false;
        return (string)substr( $key, strlen( $prefix ) );
    }

    public function copyFromDFSToDFS( $srcFilePath, $dstFilePath )
    {
        $this->accumulatorStart();
        $ret = $this->copyObject( $srcFilePath, $dstFilePath, 'copyFromDFSToDFS' );
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Downloads the object into a temporary file next to the target, then renames it into place, so a reader on this
     * host never sees half a file. The local copy gets the object's modification time.
     */
    public function copyFromDFS( $srcFilePath, $dstFilePath = false )
    {
        if ( $dstFilePath === false )
            $dstFilePath = $srcFilePath;
        $this->accumulatorStart();
        $ret = false;
        $tmpFilePath = null;
        try
        {
            $key = $this->key( $srcFilePath );
            $dir = dirname( $dstFilePath );
            if ( !is_dir( $dir ) && !eZDir::mkdir( $dir, false, true ) && !is_dir( $dir ) )
            {
                eZDebug::writeError( "Cannot create the directory '$dir' for the local copy of '$srcFilePath'.", __METHOD__ );
            }
            else
            {
                $tmpFilePath = $dir . '/.' . basename( $dstFilePath ) . '.s3tmp-' . bin2hex( random_bytes( 6 ) );
                $result = $this->client->getObject( array( 'Bucket' => $this->bucket(), 'Key' => $key, 'SaveAs' => $tmpFilePath ) );
                $mtime = isset( $result['LastModified'] ) ? self::timestamp( $result['LastModified'] ) : false;
                if ( $mtime )
                    @touch( $tmpFilePath, $mtime );
                @chmod( $tmpFilePath, eZFile::fileMode( $this->filePermissionMask ) );
                $ret = eZFile::rename( $tmpFilePath, $dstFilePath, false, eZFile::CLEAN_ON_FAILURE | eZFile::APPEND_DEBUG_ON_FAILURE );
                if ( $ret )
                    $tmpFilePath = null;
            }
        }
        catch ( Exception $e )
        {
            $this->logFailure( 'copyFromDFS', $srcFilePath, $e );
        }
        if ( $tmpFilePath !== null && file_exists( $tmpFilePath ) )
            @unlink( $tmpFilePath );
        if ( !$ret && file_exists( $dstFilePath ) )
            @unlink( $dstFilePath );
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Uploads a local file: one PutObject up to MultipartThreshold MB, above in parts of PartSize MB. Both stream from
     * the disk, so a large file is never held in memory.
     */
    public function copyToDFS( $srcFilePath, $dstFilePath = false )
    {
        if ( $dstFilePath === false )
            $dstFilePath = $srcFilePath;
        $this->accumulatorStart();
        $ret = false;
        try
        {
            $key = $this->key( $dstFilePath );
            clearstatcache( true, $srcFilePath );
            $size = @filesize( $srcFilePath );
            if ( $size === false || !is_readable( $srcFilePath ) )
            {
                eZDebug::writeError( "Error getting contents of file 'FS://$srcFilePath'.", __METHOD__ );
            }
            elseif ( $size > (int)$this->settings['MultipartThreshold'] * 1048576 )
            {
                $class = 'Aws\S3\MultipartUploader';
                $uploader = new $class( $this->client, $srcFilePath, array(
                    'bucket' => $this->bucket(),
                    'key' => $key,
                    'part_size' => max( 5, (int)$this->settings['PartSize'] ) * 1048576,
                    'before_initiate' => function ( $command ) use ( $srcFilePath, $dstFilePath ) {
                        $command['ContentType'] = self::contentType( $dstFilePath, $srcFilePath );
                    },
                ) );
                $uploader->upload();
                $ret = true;
            }
            else
            {
                $this->client->putObject( array(
                    'Bucket' => $this->bucket(),
                    'Key' => $key,
                    'SourceFile' => $srcFilePath,
                    'ContentType' => self::contentType( $dstFilePath, $srcFilePath ),
                ) );
                $ret = true;
            }
        }
        catch ( Exception $e )
        {
            $this->logFailure( 'copyToDFS', $dstFilePath, $e );
        }
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Deletes one key, or a list in batches of DELETE_BATCH. A key that does not exist counts as deleted.
     */
    public function delete( $filePath )
    {
        $this->accumulatorStart();
        $ret = true;
        try
        {
            if ( !is_array( $filePath ) )
            {
                $this->client->deleteObject( array( 'Bucket' => $this->bucket(), 'Key' => $this->key( $filePath ) ) );
            }
            else
            {
                $keys = array();
                foreach ( $filePath as $path )
                    $keys[] = array( 'Key' => $this->key( $path ) );
                foreach ( array_chunk( $keys, self::DELETE_BATCH ) as $batch )
                {
                    $result = $this->client->deleteObjects( array(
                        'Bucket' => $this->bucket(),
                        'Delete' => array( 'Objects' => $batch, 'Quiet' => true ),
                    ) );
                    if ( !empty( $result['Errors'] ) )
                    {
                        foreach ( $result['Errors'] as $error )
                        {
                            if ( isset( $error['Code'] ) && $error['Code'] === 'NoSuchKey' )
                                continue;
                            $ret = false;
                            $this->logError( 'delete', isset( $error['Key'] ) ? $error['Key'] : '', isset( $error['Code'] ) ? $error['Code'] : 'unknown' );
                        }
                    }
                }
            }
        }
        catch ( Exception $e )
        {
            $this->logFailure( 'delete', is_array( $filePath ) ? count( $filePath ) . ' files' : $filePath, $e );
            $ret = false;
        }
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Sends the file, or the range from $startOffset of $length bytes, to the output. Only the requested range is
     * fetched from the store, and the body is copied in chunks of OUTPUT_CHUNK bytes.
     */
    public function passthrough( $filePath, $startOffset = 0, $length = false )
    {
        try
        {
            return self::streamObject( $this->client, $this->bucket(), $this->key( $filePath ), $startOffset, $length );
        }
        catch ( Exception $e )
        {
            $this->logFailure( 'passthrough', $filePath, $e );
            return false;
        }
    }

    /**
     * Copies an object, or a range of it, to the output. Has no dependency on the kernel, so the cluster gateway
     * (index_cluster.php) can call it without the kernel's autoloads.
     *
     * @param \Aws\S3\S3Client $client
     * @param string $bucket
     * @param string $key
     * @param int|false $startOffset
     * @param int|false $length
     * @return bool
     */
    public static function streamObject( $client, $bucket, $key, $startOffset = 0, $length = false )
    {
        $params = array( 'Bucket' => $bucket, 'Key' => $key, '@http' => array( 'stream' => true ) );
        $range = self::rangeHeader( $startOffset, $length );
        if ( $range === '' && $length !== false && (int)$length <= 0 )
            return true;
        if ( $range !== '' )
            $params['Range'] = $range;
        $body = $client->getObject( $params )['Body'];
        while ( !$body->eof() )
        {
            $chunk = $body->read( self::OUTPUT_CHUNK );
            if ( $chunk === '' )
                break;
            echo $chunk;
            if ( ob_get_level() === 0 )
                flush();
        }
        $body->close();
        return true;
    }

    /**
     * The Range header for an offset and a length: "" for the whole file.
     *
     * @param int|false $startOffset
     * @param int|false $length false: to the end
     * @return string
     */
    public static function rangeHeader( $startOffset, $length )
    {
        $start = max( 0, (int)$startOffset );
        if ( $length === false || $length === null )
            return $start > 0 ? "bytes=$start-" : '';
        $length = (int)$length;
        if ( $length <= 0 )
            return '';
        return 'bytes=' . $start . '-' . ( $start + $length - 1 );
    }

    public function getContents( $filePath )
    {
        $this->accumulatorStart();
        $ret = false;
        try
        {
            $result = $this->client->getObject( array( 'Bucket' => $this->bucket(), 'Key' => $this->key( $filePath ) ) );
            $ret = (string)$result['Body'];
        }
        catch ( Exception $e )
        {
            if ( !self::isNotFound( $e ) )
                $this->logFailure( 'getContents', $filePath, $e );
        }
        $this->accumulatorStop();
        return $ret;
    }

    public function createFileOnDFS( $filePath, $contents )
    {
        if ( $contents === false )
            return false;
        $this->accumulatorStart();
        $ret = false;
        try
        {
            $this->client->putObject( array(
                'Bucket' => $this->bucket(),
                'Key' => $this->key( $filePath ),
                'Body' => (string)$contents,
                'ContentType' => self::contentType( $filePath ),
            ) );
            $ret = true;
        }
        catch ( Exception $e )
        {
            $this->logFailure( 'createFileOnDFS', $filePath, $e );
        }
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Copy to the new key, then delete the old one. A stop between the two leaves the file under both names; the old
     * one is an orphan the check command reports. A failed delete of the old key is logged and the rename counts as
     * done, because the file is readable under the new name.
     */
    public function renameOnDFS( $oldPath, $newPath )
    {
        $this->accumulatorStart();
        $ret = $this->copyObject( $oldPath, $newPath, 'renameOnDFS' );
        if ( $ret )
        {
            try
            {
                $this->afterRenameCopy( $oldPath, $newPath );
                $this->client->deleteObject( array( 'Bucket' => $this->bucket(), 'Key' => $this->key( $oldPath ) ) );
            }
            catch ( Exception $e )
            {
                $this->logFailure( 'renameOnDFS (delete of the old key)', $oldPath, $e );
            }
        }
        $this->accumulatorStop();
        return $ret;
    }

    /**
     * Called between the copy and the delete of a rename; nothing here. A test double stops the process at this
     * point to prove the order.
     */
    protected function afterRenameCopy( $oldPath, $newPath )
    {
    }

    /**
     * @throws eZDFSFileHandlerBackendException when the store cannot be asked (access denied, no connection), as the
     *         NFS backend does when its mount is missing
     */
    public function existsOnDFS( $filePath )
    {
        return $this->head( $filePath, 'existsOnDFS' ) !== false;
    }

    public function getDfsFileSize( $filePath )
    {
        $head = $this->head( $filePath, 'getDfsFileSize', false );
        return $head === false ? false : (int)$head['ContentLength'];
    }

    /**
     * The files below $basePath, as DFS paths, page by page from ListObjectsV2.
     */
    public function getFilesList( $basePath )
    {
        $prefix = $this->settings['Prefix'];
        $base = trim( str_replace( '\\', '/', (string)$basePath ), '/' );
        if ( $base !== '' )
            $prefix .= $base . '/';
        return $this->listKeys( $prefix );
    }

    /**
     * Every DFS path below the key prefix $keyPrefix.
     *
     * @param string $keyPrefix
     * @return Generator
     */
    public function listKeys( $keyPrefix )
    {
        $paginator = $this->client->getPaginator( 'ListObjectsV2', array( 'Bucket' => $this->bucket(), 'Prefix' => $keyPrefix ) );
        foreach ( $paginator as $page )
        {
            if ( empty( $page['Contents'] ) )
                continue;
            foreach ( $page['Contents'] as $object )
            {
                $path = $this->pathOfKey( $object['Key'] );
                if ( $path !== false && $path !== '' )
                    yield $path;
            }
        }
    }

    /**
     * PublicBaseUrl + "/" + the path when PublicBaseUrl is set, otherwise the path unchanged (as the NFS backend).
     */
    public function applyServerUri( $filePath )
    {
        $base = rtrim( (string)$this->settings['PublicBaseUrl'], '/' );
        if ( $base === '' )
            return $filePath;
        return $base . '/' . ltrim( $filePath, '/' );
    }

    /**
     * A presigned PUT for a key below the staging area of direct uploads (design D13 of add-dfs-s3-backend).
     *
     * @param string $filePath the DFS path the client uploads to
     * @param string $contentType
     * @param int|null $ttl seconds; PresignedUploadTTL by default
     * @return array url, method, headers, expires (timestamp)
     */
    public function presignUpload( $filePath, $contentType, $ttl = null )
    {
        $ttl = $ttl === null ? (int)$this->settings['PresignedUploadTTL'] : (int)$ttl;
        $ttl = max( 60, min( 604800, $ttl ) );
        $command = $this->client->getCommand( 'PutObject', array(
            'Bucket' => $this->bucket(),
            'Key' => $this->key( $filePath ),
            'ContentType' => (string)$contentType,
        ) );
        $request = $this->client->createPresignedRequest( $command, '+' . $ttl . ' seconds' );
        return array(
            'url' => (string)$request->getUri(),
            'method' => 'PUT',
            'headers' => array( 'Content-Type' => (string)$contentType ),
            'expires' => time() + $ttl,
        );
    }

    /**
     * HeadObject of a path: the result, or false when the object does not exist.
     *
     * @param string $filePath
     * @param string $operation for the log
     * @param bool $throw whether an error other than "not found" throws (else it is logged and gives false)
     * @return \Aws\Result|array|false
     * @throws eZDFSFileHandlerBackendException
     */
    public function head( $filePath, $operation = 'head', $throw = true )
    {
        $this->accumulatorStart();
        try
        {
            $result = $this->client->headObject( array( 'Bucket' => $this->bucket(), 'Key' => $this->key( $filePath ) ) );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->accumulatorStop();
            $this->logFailure( $operation, $filePath, $e );
            return false;
        }
        catch ( Exception $e )
        {
            $this->accumulatorStop();
            if ( self::isNotFound( $e ) )
                return false;
            $message = $this->logFailure( $operation, $filePath, $e );
            if ( $throw )
                throw new eZDFSFileHandlerBackendException( $message );
            return false;
        }
        $this->accumulatorStop();
        return $result;
    }

    /**
     * Server-side copy; CopyObject up to 5 GB, MultipartCopy above.
     */
    protected function copyObject( $srcFilePath, $dstFilePath, $operation )
    {
        try
        {
            $srcKey = $this->key( $srcFilePath );
            $dstKey = $this->key( $dstFilePath );
            $source = $this->bucket() . '/' . str_replace( '%2F', '/', rawurlencode( $srcKey ) );
            try
            {
                $this->client->copyObject( array( 'Bucket' => $this->bucket(), 'Key' => $dstKey, 'CopySource' => $source, 'MetadataDirective' => 'COPY' ) );
            }
            catch ( Exception $e )
            {
                $code = self::errorCode( $e );
                if ( $code !== 'EntityTooLarge' && $code !== 'InvalidRequest' )
                    throw $e;
                $head = $this->client->headObject( array( 'Bucket' => $this->bucket(), 'Key' => $srcKey ) );
                if ( (int)$head['ContentLength'] <= self::SINGLE_COPY_LIMIT )
                    throw $e;
                $class = 'Aws\S3\MultipartCopy';
                $copy = new $class( $this->client, '/' . $source, array(
                    'bucket' => $this->bucket(),
                    'key' => $dstKey,
                    'source_metadata' => $head,
                    'part_size' => max( 5, (int)$this->settings['PartSize'] ) * 1048576,
                ) );
                $copy->copy();
            }
            return true;
        }
        catch ( Exception $e )
        {
            $this->logFailure( $operation, $srcFilePath . ' -> ' . $dstFilePath, $e );
            return false;
        }
    }

    /**
     * The MIME type of a file for its Content-Type.
     *
     * @param string $name the DFS path
     * @param string|null $localFile a local file with the content
     * @return string
     */
    public static function contentType( $name, $localFile = null )
    {
        if ( class_exists( 'eZMimeType' ) )
        {
            $mime = $localFile !== null ? eZMimeType::findByFileContents( $localFile ) : eZMimeType::findByURL( $name );
            if ( ( !$mime || empty( $mime['name'] ) || $mime['name'] === 'application/octet-stream' ) && $localFile !== null )
                $mime = eZMimeType::findByURL( $name );
            if ( $mime && !empty( $mime['name'] ) )
                return $mime['name'];
        }
        return 'application/octet-stream';
    }

    /** @return bool whether $e says the object (or bucket) does not exist */
    public static function isNotFound( $e )
    {
        $code = self::errorCode( $e );
        return in_array( $code, array( 'NoSuchKey', 'NotFound', '404' ), true ) || self::statusCode( $e ) === 404 && $code !== 'NoSuchBucket';
    }

    /** @return string|null the S3 error code of an exception */
    public static function errorCode( $e )
    {
        if ( is_object( $e ) && method_exists( $e, 'getAwsErrorCode' ) )
        {
            $code = $e->getAwsErrorCode();
            if ( $code !== null && $code !== '' )
                return (string)$code;
            $status = self::statusCode( $e );
            return $status ? (string)$status : null;
        }
        return null;
    }

    /** @return int|null the HTTP status of an exception */
    public static function statusCode( $e )
    {
        if ( is_object( $e ) && method_exists( $e, 'getStatusCode' ) )
        {
            $status = $e->getStatusCode();
            return $status ? (int)$status : null;
        }
        return null;
    }

    /**
     * Logs a failed operation with the bucket, the operation, the path and the error code, never the message of the
     * SDK (which can name the endpoint's request in full) and never a credential.
     *
     * @param string $operation
     * @param string $path
     * @param Exception $e
     * @return string the logged message
     */
    protected function logFailure( $operation, $path, $e )
    {
        if ( $e instanceof InvalidArgumentException )
            return $this->logError( $operation, $path, 'refused path: ' . $e->getMessage() );
        $code = self::errorCode( $e );
        if ( $code === null )
            $code = 'connection error (' . get_class( $e ) . ')';
        $status = self::statusCode( $e );
        return $this->logError( $operation, $path, $code . ( $status ? " (HTTP $status)" : '' ) );
    }

    /** @return string the logged message */
    protected function logError( $operation, $path, $code )
    {
        $message = "S3 $operation failed: bucket '" . $this->bucket() . "', region '" . $this->settings['Region'] . "', path '$path', error $code";
        $this->lastError = $message;
        if ( class_exists( 'eZDebug' ) )
            eZDebug::writeError( $message, __CLASS__ );
        return $message;
    }

    /** @return int|false a Unix timestamp of a date the SDK returned */
    protected static function timestamp( $value )
    {
        if ( $value instanceof DateTimeInterface )
            return $value->getTimestamp();
        $time = strtotime( (string)$value );
        return $time === false ? false : $time;
    }

    protected function accumulatorStart()
    {
        eZDebug::accumulatorStart( 's3_cluster_dfs_operations', 'S3 Cluster', 'DFS operations' );
    }

    protected function accumulatorStop()
    {
        eZDebug::accumulatorStop( 's3_cluster_dfs_operations' );
    }
}
