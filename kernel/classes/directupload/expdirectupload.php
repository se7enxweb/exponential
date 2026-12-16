<?php
/**
 * File containing the expDirectUpload class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Direct uploads from the browser to the bucket of the S3 DFS backend (OpenSpec add-dfs-s3-backend, D13; Redmine
 * #16915). The bytes of an upload never pass through the web server, so the 6 MB request limit of AWS Lambda no longer
 * limits uploads.
 *
 * 1. The page's script asks /directupload/presign (POST: name, size, type, the form token) and gets a presigned PUT
 *    address for a key below <VarDir>/storage/upload-staging/<random>/ and a signed ticket.
 * 2. The browser puts the file there and submits the form with the ticket in the field "<file field>__direct" instead
 *    of the file.
 * 3. On the server, eZHTTPFile asks adopt() before it reads $_FILES: the ticket is checked (signature, lifetime, the
 *    same user session), the object is copied to a temporary file, checked against the announced size, and handed to
 *    the datatype as if it had been uploaded; store() moves it as it moves an uploaded file. So every upload that goes
 *    through eZHTTPFile takes this path: the admin's file, image and media datatypes, front-end forms, and the API
 *    endpoints that take multipart uploads.
 * 4. Staging objects not adopted within a day are removed by the cronjob directuploadcleanup.php (and a bucket
 *    lifecycle rule).
 *
 * Off unless file.ini [eZDFSS3Settings] PresignedUploads=enabled and the S3 DFS backend is active. The policy
 * directupload/presign decides who may ask (Anonymous only for front-end forms that take files); the request shield
 * limits how often (a budget on /directupload/presign).
 *
 * @since 6.0.15
 * @package kernel
 */
class expDirectUpload
{
    /** The suffix of the form field that carries a ticket */
    const FIELD_SUFFIX = '__direct';

    /** The staging folder below the storage directory */
    const STAGING = 'upload-staging';

    /** File name endings never accepted */
    const REFUSED_EXTENSIONS = '/\.(php\d?|phtml|phar|pht|phps|cgi|pl|py|sh|htaccess|exe|bat|cmd|com)$/i';

    /** @var array tmp_name => true: the files adopt() made, which store() moves with rename() */
    private static $adopted = array();

    /** @var bool whether adopt() ran in this request */
    private static $adoptedRequest = false;

    /** @var expDFSFileHandlerS3Backend|null test seam */
    public static $backend = null;

    /** @var string|null test seam: the signing key */
    public static $key = null;

    /** Forgets the state of the request (tests, a persistent worker) */
    public static function reset()
    {
        self::$adopted = array();
        self::$adoptedRequest = false;
    }

    /** @return expDFSFileHandlerS3Backend|null the S3 backend, when direct uploads are enabled */
    public static function backend()
    {
        if ( self::$backend !== null )
            return self::$backend;
        $ini = eZINI::instance( 'file.ini' );
        if ( !$ini->hasVariable( 'eZDFSS3Settings', 'PresignedUploads' )
             || $ini->variable( 'eZDFSS3Settings', 'PresignedUploads' ) !== 'enabled' )
            return null;
        if ( $ini->variable( 'eZDFSClusteringSettings', 'DFSBackend' ) !== 'expDFSFileHandlerS3Backend' )
            return null;
        $backend = eZDFSFileHandlerBackendFactory::build();
        return $backend instanceof expDFSFileHandlerS3Backend ? $backend : null;
    }

    /** @return bool */
    public static function enabled()
    {
        return self::backend() !== null;
    }

    /** @return int the largest file in bytes (file.ini [eZDFSS3Settings] PresignedUploadMaxSize, MB; default 1024) */
    public static function maxSize()
    {
        $ini = eZINI::instance( 'file.ini' );
        $mb = $ini->hasVariable( 'eZDFSS3Settings', 'PresignedUploadMaxSize' ) ? (int)$ini->variable( 'eZDFSS3Settings', 'PresignedUploadMaxSize' ) : 1024;
        return max( 1, $mb ) * 1048576;
    }

    /** @return int seconds a presigned address and its ticket stay valid */
    public static function ttl()
    {
        $ini = eZINI::instance( 'file.ini' );
        $ttl = $ini->hasVariable( 'eZDFSS3Settings', 'PresignedUploadTTL' ) ? (int)$ini->variable( 'eZDFSS3Settings', 'PresignedUploadTTL' ) : 900;
        return max( 60, min( 86400, $ttl ) );
    }

    /**
     * A presigned upload for a file the browser announced.
     *
     * @param string $name the file's name
     * @param int $size bytes
     * @param string $type MIME type the browser gave
     * @param string $session the session the ticket belongs to
     * @return array url, method, headers, ticket, expires; or error (a reason in plain words)
     */
    public static function presign( $name, $size, $type, $session )
    {
        $backend = self::backend();
        if ( $backend === null )
            return array( 'error' => 'Direct uploads are not enabled.' );
        $name = self::cleanName( $name );
        if ( $name === '' || preg_match( self::REFUSED_EXTENSIONS, $name ) )
            return array( 'error' => 'This kind of file cannot be uploaded.' );
        $size = (int)$size;
        if ( $size <= 0 )
            return array( 'error' => 'The file is empty.' );
        if ( $size > self::maxSize() )
            return array( 'error' => sprintf( 'The file is larger than %d MB.', self::maxSize() / 1048576 ) );
        $type = preg_match( '#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', (string)$type ) ? strtolower( (string)$type ) : 'application/octet-stream';
        $path = eZSys::storageDirectory() . '/' . self::STAGING . '/' . bin2hex( random_bytes( 12 ) ) . '/' . $name;
        $ttl = self::ttl();
        $signed = $backend->presignUpload( $path, $type, $ttl );
        $expires = time() + $ttl;
        return $signed + array( 'ticket' => self::ticket( $path, $size, $type, $session, $expires ), 'expires' => $expires );
    }

    /** @return string a file name without path, control characters or a leading dot */
    public static function cleanName( $name )
    {
        $name = basename( str_replace( '\\', '/', (string)$name ) );
        $name = preg_replace( '/[\x00-\x1f\x7f\/:*?"<>|]+/', '_', $name );
        $name = ltrim( $name, '.' );
        return substr( $name, -200 );
    }

    /** @return string the signed ticket of a staging path */
    public static function ticket( $path, $size, $type, $session, $expires )
    {
        $payload = rtrim( strtr( base64_encode( json_encode( array( 'p' => $path, 's' => (int)$size, 't' => $type, 'e' => (int)$expires ) ) ), '+/', '-_' ), '=' );
        return $payload . '.' . self::sign( $payload . '|' . $session );
    }

    /**
     * The contents of a ticket, when its signature, lifetime and session match.
     *
     * @return array|null p (path), s (size), t (type), e (expiry)
     */
    public static function verify( $ticket, $session )
    {
        $parts = explode( '.', (string)$ticket );
        if ( count( $parts ) !== 2 || !hash_equals( self::sign( $parts[0] . '|' . $session ), $parts[1] ) )
            return null;
        $data = json_decode( base64_decode( strtr( $parts[0], '-_', '+/' ) ), true );
        if ( !is_array( $data ) || !isset( $data['p'], $data['s'], $data['t'], $data['e'] ) || (int)$data['e'] < time() )
            return null;
        $staging = eZSys::storageDirectory() . '/' . self::STAGING . '/';
        if ( strpos( $data['p'], $staging ) !== 0 || strpos( $data['p'], '..' ) !== false )
            return null;
        return $data;
    }

    private static function sign( $text )
    {
        $key = self::$key !== null ? self::$key : expSecretKey::current();
        return rtrim( strtr( base64_encode( hash_hmac( 'sha256', 'directupload|' . $text, $key, true ) ), '+/', '-_' ), '=' );
    }

    /** @return string the id the tickets of this visitor are bound to */
    public static function sessionId()
    {
        $id = session_id();
        return $id !== '' ? $id : 'no-session';
    }

    /**
     * Turns every ticket of the request into an uploaded file of $_FILES, once per request. Called by eZHTTPFile
     * before it reads $_FILES.
     *
     * @return int the number of files adopted
     */
    public static function adopt()
    {
        if ( self::$adoptedRequest )
            return 0;
        self::$adoptedRequest = true;
        $count = 0;
        foreach ( $_POST as $field => $ticket )
        {
            if ( !is_string( $ticket ) || substr( $field, -strlen( self::FIELD_SUFFIX ) ) !== self::FIELD_SUFFIX || $ticket === '' )
                continue;
            $httpName = substr( $field, 0, -strlen( self::FIELD_SUFFIX ) );
            if ( isset( $_FILES[$httpName] ) && isset( $_FILES[$httpName]['error'] ) && $_FILES[$httpName]['error'] === UPLOAD_ERR_OK )
                continue;
            if ( self::adoptOne( $httpName, $ticket ) )
                $count++;
        }
        return $count;
    }

    /** Adopts one ticket into $_FILES[$httpName] */
    public static function adoptOne( $httpName, $ticket )
    {
        $data = self::verify( $ticket, self::sessionId() );
        $backend = self::backend();
        if ( $data === null || $backend === null )
        {
            eZDebug::writeWarning( "A direct upload ticket for '$httpName' was refused (signature, lifetime or session)", __METHOD__ );
            return false;
        }
        $size = $backend->getDfsFileSize( $data['p'] );
        if ( $size === false || (int)$size !== (int)$data['s'] || $size > self::maxSize() )
        {
            eZDebug::writeWarning( "The direct upload of '$httpName' is missing or not the announced size", __METHOD__ );
            $backend->delete( $data['p'] );
            return false;
        }
        $tmp = tempnam( sys_get_temp_dir(), 'expdu' );
        if ( $tmp === false || !$backend->copyFromDFS( $data['p'], $tmp ) )
        {
            eZDebug::writeError( "The direct upload of '$httpName' cannot be read from the bucket", __METHOD__ );
            return false;
        }
        $backend->delete( $data['p'] );
        $name = basename( $data['p'] );
        $mime = eZMimeType::findByFileContents( $tmp );
        $type = $mime && !empty( $mime['name'] ) && $mime['name'] !== 'application/octet-stream' ? $mime['name'] : $data['t'];
        $_FILES[$httpName] = array( 'name' => $name, 'type' => $type, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => (int)$size );
        self::$adopted[$tmp] = true;
        return true;
    }

    /** @return bool whether $file is a file adopt() made (moved with rename() instead of move_uploaded_file()) */
    public static function isAdopted( $file )
    {
        return isset( self::$adopted[$file] );
    }

    /**
     * Removes staging objects older than $age seconds (abandoned uploads).
     *
     * @return int the number removed
     */
    public static function cleanup( $age = 86400 )
    {
        $backend = self::backend();
        if ( $backend === null )
            return 0;
        $prefix = $backend->prefix() . eZSys::storageDirectory() . '/' . self::STAGING . '/';
        $old = array();
        $limit = time() - (int)$age;
        foreach ( $backend->client()->getPaginator( 'ListObjectsV2', array( 'Bucket' => $backend->bucket(), 'Prefix' => $prefix ) ) as $page )
        {
            foreach ( (array)$page['Contents'] as $object )
            {
                $modified = $object['LastModified'] instanceof DateTimeInterface ? $object['LastModified']->getTimestamp() : strtotime( (string)$object['LastModified'] );
                $path = $backend->pathOfKey( $object['Key'] );
                if ( $modified < $limit && $path !== false )
                    $old[] = $path;
            }
        }
        if ( $old )
            $backend->delete( $old );
        return count( $old );
    }
}
