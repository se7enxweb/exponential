<?php
/**
 * Signed uploads of the set media (doc/eng-us/headless/media.md): a client asks for an upload address for one file
 * field of a draft of its own (media.upload.sign), sends the bytes to that address with PUT, without a key (the
 * signature is the permission, it lives [MediaApiSettings] UploadLinkTTL seconds and takes one file of at most the
 * size it was signed for), and attaches the file to the field (media.upload.commit). Between the two the file waits in
 * a quarantine directory outside the storage (var/<site>/api/uploads) and has passed graphql.ini UploadCheckList[] (a
 * virus scanner, a type filter) and MaxUploadSize; nothing reaches the content before the commit, which writes it
 * into the draft as the GraphQL API writes an upload (eZContentObjectAttribute::fromString()).
 *
 * An upload is a JSON record next to its file: who signed it, the draft and field, the name, type and size it was
 * signed for, its state (signed, received, refused, committed) and when it expires. Expired uploads are swept when a
 * new one is signed. The pure helpers are tested without a database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiMediaUploads
{
    const SIGNED = 'signed';
    const RECEIVED = 'received';
    const REFUSED = 'refused';
    const COMMITTED = 'committed';

    /** @var string|null tests: the directory instead of var/<site>/api/uploads */
    public static $directory = null;

    /**
     * @return string the quarantine directory
     */
    public static function directory()
    {
        return self::$directory !== null ? self::$directory : eZSys::varDirectory() . '/api/uploads';
    }

    /**
     * @return int seconds an upload address and its upload live (rest.ini [MediaApiSettings] UploadLinkTTL, 60 to 86400)
     */
    public static function ttl()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $ttl = $ini->hasVariable( 'MediaApiSettings', 'UploadLinkTTL' ) ? (int)$ini->variable( 'MediaApiSettings', 'UploadLinkTTL' ) : 900;
        return min( 86400, max( 60, $ttl > 0 ? $ttl : 900 ) );
    }

    /**
     * @return bool an upload id: 32 hex characters
     */
    public static function validId( $id )
    {
        return is_string( $id ) && preg_match( '/^[0-9a-f]{32}$/', $id ) === 1;
    }

    /**
     * @return string a new upload id
     */
    public static function newId()
    {
        return bin2hex( random_bytes( 16 ) );
    }

    /**
     * A file name as it is kept and written (pure): no path, only letters, digits, dot, dash and underscore, at most 100.
     *
     * @param string $name
     * @return string
     */
    public static function safeName( $name )
    {
        $name = basename( str_replace( '\\', '/', (string)$name ) );
        $name = preg_replace( '/[^A-Za-z0-9._-]+/', '_', $name );
        $name = trim( (string)$name, '._' );
        if ( $name === '' )
            $name = 'upload';
        return substr( $name, -100 );
    }

    /**
     * The signature of an upload address (the API's signing key, as the export downloads).
     *
     * @return string
     */
    public static function signature( $id, $expires )
    {
        return expApiBulkOperations::signature( 'upload:' . $id, $expires );
    }

    /**
     * @return bool the upload address is valid now
     */
    public static function verify( $id, $expires, $signature )
    {
        return self::validId( $id ) && expApiBulkOperations::verify( 'upload:' . $id, $expires, $signature );
    }

    /**
     * What is wrong with the bytes sent for an upload (pure), or null.
     *
     * @param array $record the upload
     * @param int $bytes the size of the body
     * @param int $now
     * @return array|null array( HTTP status, code, detail )
     */
    public static function receiveProblem( array $record, $bytes, $now )
    {
        if ( (int)$record['expires'] < (int)$now )
            return array( 410, 'expired', 'The upload has expired: sign a new one.' );
        if ( $record['state'] !== self::SIGNED )
            return array( 409, 'conflict', 'The upload has received its file already (' . $record['state'] . ').' );
        if ( (int)$bytes <= 0 )
            return array( 400, 'bad_request', 'The body is empty: send the file as the body of the PUT request.' );
        if ( (int)$bytes > (int)$record['size'] )
            return array( 413, 'too_large', 'The file is larger than the ' . (int)$record['size'] . ' bytes the upload was signed for.' );
        return null;
    }

    /**
     * The answer of an upload (pure): never the path of its file.
     *
     * @param array $record
     * @return array
     */
    public static function answer( array $record )
    {
        return array( 'uploadId' => (string)$record['id'], 'state' => (string)$record['state'], 'contentId' => (int)$record['objectId'],
                      'version' => (int)$record['version'], 'attribute' => (string)$record['attribute'], 'language' => (string)$record['language'],
                      'name' => (string)$record['name'], 'type' => (string)$record['type'], 'size' => (int)$record['size'],
                      'bytes' => isset( $record['bytes'] ) ? (int)$record['bytes'] : null,
                      'sha256' => isset( $record['sha256'] ) && $record['sha256'] !== '' ? (string)$record['sha256'] : null,
                      'reason' => isset( $record['reason'] ) && $record['reason'] !== '' ? (string)$record['reason'] : null,
                      'expires' => gmdate( 'Y-m-d\TH:i:s\Z', (int)$record['expires'] ) );
    }

    // ------------------------------------------------------------------ the store

    /**
     * @return string
     */
    protected static function recordPath( $id )
    {
        return self::directory() . '/' . $id . '.json';
    }

    /**
     * @return string the quarantined file of an upload
     */
    public static function filePath( $id )
    {
        return self::directory() . '/' . $id . '.bin';
    }

    /**
     * @return array|null the upload
     */
    public static function fetch( $id )
    {
        if ( !self::validId( $id ) || !is_file( self::recordPath( $id ) ) )
            return null;
        $record = json_decode( (string)file_get_contents( self::recordPath( $id ) ), true );
        return is_array( $record ) && isset( $record['id'] ) && $record['id'] === $id ? $record : null;
    }

    /**
     * @param array $record
     * @return bool
     */
    public static function store( array $record )
    {
        $dir = self::directory();
        if ( !is_dir( $dir ) && !@mkdir( $dir, eZDir::dirMode( 0770 ), true ) && !is_dir( $dir ) )
            return false;
        if ( !is_file( $dir . '/.htaccess' ) )
            @file_put_contents( $dir . '/.htaccess', "Require all denied\n" );
        $tmp = self::recordPath( $record['id'] ) . '.' . getmypid() . '.tmp';
        if ( @file_put_contents( $tmp, json_encode( $record ) ) === false )
            return false;
        return @rename( $tmp, self::recordPath( $record['id'] ) );
    }

    /**
     * Forgets an upload: its record and its file.
     */
    public static function forget( $id )
    {
        if ( !self::validId( $id ) )
            return;
        @unlink( self::filePath( $id ) );
        @unlink( self::recordPath( $id ) );
    }

    /**
     * Forgets the uploads that expired (and committed or refused ones after their time).
     *
     * @param int|null $now
     * @return int how many
     */
    public static function sweep( $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $count = 0;
        foreach ( (array)glob( self::directory() . '/*.json' ) as $path )
        {
            $id = basename( (string)$path, '.json' );
            $record = self::fetch( $id );
            if ( $record === null || (int)$record['expires'] < $now )
            {
                self::forget( $id );
                $count++;
            }
        }
        return $count;
    }

    /**
     * Takes the bytes of an upload into quarantine and runs the checks of graphql.ini (MaxUploadSize, UploadCheckList[]).
     *
     * @param array $record
     * @param string $body
     * @return array the record after: received, or refused with a reason
     */
    public static function receive( array $record, $body )
    {
        $path = self::filePath( $record['id'] );
        if ( @file_put_contents( $path, (string)$body ) === false )
            throw new expApiProblem( 500, 'The upload could not be kept.' );
        @chmod( $path, eZFile::fileMode( 0660 ) );
        $upload = new expGraphQLUpload( $record['name'], $record['type'], $path, (int)filesize( $path ) );
        $upload->fetched = true;
        $problem = $upload->problem( false );
        $record['bytes'] = (int)filesize( $path );
        $record['sha256'] = (string)hash_file( 'sha256', $path );
        if ( $problem !== null )
        {
            @unlink( $path );
            $record['state'] = self::REFUSED;
            $record['reason'] = (string)$problem;
        }
        else
            $record['state'] = self::RECEIVED;
        $record['received'] = time();
        self::store( $record );
        return $record;
    }
}

?>
