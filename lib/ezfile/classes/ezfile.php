<?php
/**
 * File containing the eZFile class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/*!
 \class eZFile ezfile.php
 \ingroup eZUtils
 \brief Tool class which has convencience functions for files and directories

*/
class eZFile
{
    /**
     * Number of bytes read per fread() operation.
     *
     * @see downloadContent()
     */
    const READ_PACKET_SIZE = 16384;

    /**
     * Flags for file manipulation
     *
     * @see rename()
     */
    const CLEAN_ON_FAILURE = 1,
          APPEND_DEBUG_ON_FAILURE = 2;

    /**
     * The upper limit for the mode of the files the installation creates: the constant EZP_FILE_MODE_MAX (config.php);
     * with only EZP_DIR_MODE_MAX set, that limit without the search bits (0750 gives 0640); null without either (no
     * limit, the modes asked for are used as before). A constant that is no usable limit counts as not set (see
     * limitFromConstant()). See doc/eng-us/bc/6.0/file-modes.md.
     *
     * @return int|null
     */
    static function fileModeLimit()
    {
        $limit = self::limitFromConstant( 'EZP_FILE_MODE_MAX', 0600 );
        if ( $limit !== null )
        {
            return $limit;
        }
        $dirLimit = self::limitFromConstant( 'EZP_DIR_MODE_MAX', 0700 );
        return $dirLimit === null ? null : ( $dirLimit & 0666 );
    }

    /**
     * The mode $mode limited to EZP_FILE_MODE_MAX: never wider than the limit, a narrower mode stays as it is.
     *
     * @param int $mode
     * @return int
     */
    static function fileMode( $mode )
    {
        $limit = self::fileModeLimit();
        return $limit === null ? (int)$mode : ( (int)$mode & $limit );
    }

    /**
     * The mode $mode of a file that has to stay executable (a downloaded binary, a script), limited to
     * EZP_DIR_MODE_MAX: that limit keeps the execute bits where it allows them (0755 with 0750 gives 0750), where the
     * file limit would take them away.
     *
     * @param int $mode
     * @return int
     */
    static function executableMode( $mode )
    {
        return eZDir::dirMode( $mode );
    }

    /**
     * The umask to create files and directories with in place of umask( 0 ): 0 without limits (the mode asked for is
     * the mode the file gets, as before); with them, every bit except those both a file (read, write) and a directory
     * (read, write, search) may have under the limits, so a file fopen() makes (0666) stays inside the file limit and a
     * directory mkdir() makes (0777) inside the directory limit. For a matching pair (0750/0640, 0770/0660) that is
     * the bits the directory limit forbids (0027); for another pair what both allow (0750/0600 gives 0067: files 0600,
     * directories 0710).
     *
     * @param int $keep A umask whose bits stay set (the umask of the process, see applyCreationUmask())
     * @return int
     */
    static function creationUmask( $keep = 0 )
    {
        $fileLimit = self::fileModeLimit();
        $dirLimit = eZDir::dirModeLimit();
        if ( $fileLimit === null && $dirLimit === null )
        {
            return (int)$keep & 0777;
        }
        // a file gets the read and write bits both limits allow, a directory also the search bits of its own limit
        $allowed = ( $fileLimit & $dirLimit ) | ( $dirLimit & 0111 );
        return ( (int)$keep | ~$allowed ) & 0777;
    }

    /**
     * Sets the umask of the process to creationUmask() when a limit is set, keeping what the server umask already
     * forbids, so files written without a mode of their own (fopen(), file_put_contents(), touch()) stay inside the
     * limits too. Called by autoload.php after config.php; without the limits the umask is left alone.
     *
     * @return void
     */
    static function applyCreationUmask()
    {
        if ( self::fileModeLimit() !== null )
        {
            umask( self::creationUmask( umask() ) );
        }
    }

    /**
     * A mode from a constant or setting: an integer (0640) or a string of octal digits ("0640", "640"). An integer
     * above 0777 written without the leading 0 (750) is read as its octal digits; a smaller one cannot be told from
     * an octal number (440 is 0670), so write the 0 or use a string. Anything else (another type, a float, a
     * negative number, more than three octal digits, "rwxr-x---") gives null.
     *
     * @param mixed $value
     * @return int|null
     */
    static function modeFromSetting( $value )
    {
        if ( is_int( $value ) )
        {
            if ( $value >= 0 && $value <= 0777 )
            {
                return $value;
            }
            return preg_match( '/^[0-7]{3}$/', (string)$value ) ? octdec( (string)$value ) : null;
        }
        if ( !is_string( $value ) )
        {
            return null;
        }
        return preg_match( '/^0*([0-7]{1,3})$/', trim( $value ), $match ) ? octdec( $match[1] ) : null;
    }

    /**
     * The limit the constant $name sets, or null when it is not defined. A value that is no mode, or a limit that
     * would take rights from the owner ($ownerBits: 0600 for files, 0700 for directories; 0 would leave every new
     * file 0000), fails safe: it counts as not set, so the modes asked for are used as without the limits, and it is
     * reported once per process to the PHP error log. Never a narrower limit than the owner's own rights, which could
     * lock the site out of its own files.
     *
     * @param string $name EZP_FILE_MODE_MAX or EZP_DIR_MODE_MAX
     * @param int $ownerBits The rights the owner must keep
     * @return int|null
     */
    static function limitFromConstant( $name, $ownerBits )
    {
        if ( !defined( $name ) )
        {
            return null;
        }
        $value = constant( $name );
        $mode = self::modeFromSetting( $value );
        if ( $mode !== null && ( $mode & $ownerBits ) === $ownerBits )
        {
            return $mode;
        }
        // error_log(), not eZDebug: eZDebug writes its log through these limits
        if ( !isset( $GLOBALS['eZFileModeLimitReported'][$name] ) )
        {
            $GLOBALS['eZFileModeLimitReported'][$name] = true;
            error_log( "Exponential: $name in config.php is ignored, " .
                       ( $mode === null ? 'it is no file mode (' . var_export( $value, true ) . ')' :
                                          sprintf( '%04o takes rights from the owner (it needs at least %04o)', $mode, $ownerBits ) ) .
                       '. Write it as an octal number such as ' . ( $ownerBits === 0700 ? '0750' : '0640' ) . '.' );
        }
        return null;
    }

    /*!
     Creates a file called \a $filename.
     If \a $directory is specified the file is placed there, the directory will also be created if missing.
     if \a $data is specified the file will created with the content of this variable.

     \param $atomic If true the file contents will be written to a temporary file and renamed to the correct file.
    */
    static function create( $filename, $directory = false, $data = false, $atomic = false )
    {
        $filepath = $filename;
        if ( $directory )
        {
            if ( !file_exists( $directory ) )
            {
                eZDir::mkdir( $directory, false, true );
//                 eZDebugSetting::writeNotice( 'ezfile-create', "Created directory $directory", 'eZFile::create' );
            }
            $filepath = $directory . '/' . $filename;
        }
        // If atomic creation is needed we will use a temporary
        // file when writing the data, then rename it to the correct path.
        if ( $atomic )
        {
            $realpath = $filepath;
            $dirname  = dirname( $filepath );
            if ( strlen( $dirname ) != 0 )
                $dirname .= "/";
            $filepath = $dirname . "ezfile-tmp." . md5( $filepath . getmypid() . mt_rand() );
        }

        $file = fopen( $filepath, 'wb' );
        if ( $file )
        {
//             eZDebugSetting::writeNotice( 'ezfile-create', "Created file $filepath", 'eZFile::create' );
            // A write that stops short (a full disk, a quota) leaves an incomplete file: it is never renamed into
            // place, so a reader sees the previous file or none, never a part of the new one
            $complete = true;
            if ( $data )
            {
                if ( is_resource( $data ) )
                {
                    // block-copy source $data to new $file in 1MB chunks
                    while ( !feof( $data ) )
                    {
                        $chunk = fread( $data, 1048576 );
                        if ( $chunk === false )
                        {
                            $complete = false;
                            break;
                        }
                        if ( $chunk !== '' && fwrite( $file, $chunk ) !== strlen( $chunk ) )
                        {
                            $complete = false;
                            break;
                        }
                    }
                    fclose( $data );
                }
                else
                {
                    $data = (string)$data;
                    $complete = fwrite( $file, $data ) === strlen( $data );
                }
            }
            // what fclose() returns is not checked: a stream wrapper without stream_flush() makes it false on PHP 8.6
            fclose( $file );

            if ( !$complete )
            {
                eZDebug::writeError( "Writing $filepath stopped short, the file is not created", __METHOD__ );
                if ( $atomic && file_exists( $filepath ) )
                    unlink( $filepath );
                return false;
            }

            if ( $atomic )
            {
                // If the renaming process fails, delete the temporary file; the file was not created then
                return eZFile::rename( $filepath, $realpath, false, eZFile::CLEAN_ON_FAILURE );
            }
            return true;
        }
//         eZDebugSetting::writeNotice( 'ezfile-create', "Failed creating file $filepath", 'eZFile::create' );
        return false;
    }

    /*!
     \static
     Get suffix from filename

     \param filename
     \return suffix, extends: file/to/readme.txt return txt
    */
    static function suffix( $filename )
    {
        $parts = explode( '.', $filename);
        return array_pop( $parts );
    }

    /*!
    \static
    Check if a given file is writeable

    \return TRUE/FALSE
    */
    static function isWriteable( $filename )
    {
        if ( eZSys::osType() != 'win32' )
            return is_writable( $filename );

        /* PHP function is_writable() doesn't work correctly on Windows NT descendants.
         * So we have to use the following hack on those OSes.
         */
        if ( !( $fd = @fopen( $filename, 'a' ) ) )
            return FALSE;

        fclose( $fd );

        return TRUE;
    }

    /**
     * How many times rename() tries again on Windows when another process holds the destination (a sharing violation),
     * and the pause before the first new try in microseconds; each later pause is twice the one before (10, 20, 40, 80
     * and 160 ms: a little over 0.3 seconds in all).
     *
     * @see rename()
     */
    const RENAME_RETRIES = 5,
          RENAME_RETRY_PAUSE = 10000;

    /**
     * The Windows system errors of a rename that another process blocks for a moment: access denied (5, also what a
     * file gives while a reader holds it open without delete sharing, or while its deletion is pending), sharing
     * violation (32) and lock violation (33).
     *
     * @see rename()
     */
    const RENAME_RETRY_WINDOWS_ERRORS = array( 5, 32, 33 );

    /**
     * Renames $srcFile to $destFile, replacing a destination that exists.
     *
     * On POSIX systems this is one rename(), which replaces the destination atomically: a reader sees the old file or
     * the new one, never none.
     *
     * On Windows the destination used to be deleted first and the source renamed after it. While another process held
     * the destination open (a request reading a cache file or a stamp) the deletion failed or was left pending, the
     * rename failed, and the new file was lost, with the old one too when the deletion had worked. PHP 7.3 and later
     * rename over an existing file on Windows (MoveFileEx with MOVEFILE_REPLACE_EXISTING), so the destination is no
     * longer deleted: it stays in place until the new file replaces it. When another process holds it at that moment
     * (access denied, a sharing or a lock violation), the rename is tried again up to RENAME_RETRIES times, after a
     * short pause that doubles each time. A read-only destination is still made writable first, since Windows does not
     * replace one.
     *
     * Usage example:
     * <code>
     * $srcFile = '/path/to/src/file';
     * $destFile = '/path/to/dest/file';
     * eZFile::rename( $srcFile, $destFile );
     *
     * // Using flags
     * // In following example, if rename operation fails, $srcFile will be deleted and a message will be appended in eZDebug
     * eZFile::rename( $srcFile, $destFile, false, eZFile::APPEND_DEBUG_ON_FAILURE | eZFile::CLEAN_ON_FAILURE );
     * </code>
     *
     * @param string $srcFile Source file path
     * @param string $destFile Destination file path
     * @param bool $mkdir Make directory for destination file if needed
     * @param int $flags Supported flags are :
     *                     - APPEND_DEBUG_ON_FAILURE (will append a message to the debug if operation fails
     *                     - CLEAN_ON_FAILURE (Will remove $srcFile if operation fails)
     * @return bool rename() status (true if successful, false if not)
     */
    static function rename( $srcFile, $destFile, $mkdir = false, $flags = 0 )
    {
        if( $mkdir )
        {
            eZDir::mkdir( dirname( $destFile ), false, true );
        }

        if ( static::isWindows() )
        {
            /* A read-only file cannot be replaced there: it is made writable first. Only an existing one: a failed
               call raises a warning that an error handler sees in spite of the @. */
            if ( is_file( $destFile ) && !is_writable( $destFile ) )
                @chmod( $destFile, self::fileMode( 0666 ) );

            $status = false;
            for ( $attempt = 0; $attempt <= self::RENAME_RETRIES; ++$attempt )
            {
                // the tries before the last are quiet, the last one warns as a plain rename() does
                $isLast = $attempt === self::RENAME_RETRIES;
                $errorCode = null;
                $status = static::renameFile( $srcFile, $destFile, !$isLast, $errorCode );
                if ( $status || $isLast || !in_array( $errorCode, self::RENAME_RETRY_WINDOWS_ERRORS, true ) )
                    break;
                static::renamePause( self::RENAME_RETRY_PAUSE << $attempt );
            }
        }
        else
        {
            $status = rename( $srcFile, $destFile );
        }

        // Rename operation failed, check $flags to know what to do then
        if ( $status === false )
        {
            if ( $flags & self::APPEND_DEBUG_ON_FAILURE )
        	    eZDebug::writeWarning( "$srcFile could not be renamed to $destFile", __METHOD__ );

            if ( $flags & self::CLEAN_ON_FAILURE )
        	    unlink( $srcFile );
        }

        return $status;
    }

    /**
     * Whether rename() takes its Windows path. A seam for the tests, which run that path on any system.
     *
     * @return bool
     */
    protected static function isWindows()
    {
        return strtolower( substr( PHP_OS, 0, 3 ) ) === 'win';
    }

    /**
     * One try of the Windows path of rename(). A seam for the tests.
     *
     * @param string $srcFile
     * @param string $destFile
     * @param bool $quiet Suppress the warning of a failed rename
     * @param int|null $errorCode Set to the Windows error of a failed rename when its warning names one, else null
     * @return bool
     */
    protected static function renameFile( $srcFile, $destFile, $quiet, &$errorCode )
    {
        $errorCode = null;
        error_clear_last();
        $status = $quiet ? @rename( $srcFile, $destFile ) : rename( $srcFile, $destFile );
        if ( !$status )
        {
            // PHP on Windows ends the warning with the system error: "rename(a,b): Access is denied (code: 5)"
            $error = error_get_last();
            if ( $error !== null && preg_match( '/\(code: (\d+)\)\s*$/', $error['message'], $match ) )
                $errorCode = (int)$match[1];
        }
        return $status;
    }

    /**
     * The pause between two tries of rename() on Windows. A seam for the tests.
     *
     * @param int $microseconds
     */
    protected static function renamePause( $microseconds )
    {
        usleep( $microseconds );
    }

    /**
     * Prepares a file for Download and terminates the execution.
     * This method will:
     * - empty the output buffer
     * - stop buffering
     * - stop the active session (in order to allow concurrent browsing while downloading)
     *
     * @param string $file Path to the local file
     * @param bool $isAttachedDownload Determines weather to download the file as an attachment ( download popup box ) or not.
     * @param string $overrideFilename
     * @param int $startOffset Offset to start transfer from, in bytes
     * @param int $length Data size to transfer
     *
     * @return bool false if error
     */
    static function download( $file, $isAttachedDownload = true, $overrideFilename = false, $startOffset = 0, $length = false )
    {
        if ( !file_exists( $file ) )
        {
            return false;
        }

        ob_end_clean();
        eZSession::stop();
        self::downloadHeaders( $file, $isAttachedDownload, $overrideFilename, $startOffset, $length );
        self::downloadContent( $file, $startOffset, $length );

        eZExecution::cleanExit();
    }

    /**
     * Handles the header part of a file transfer to the client
     *
     * @see download()
     *
     * @param string $file Path to the local file
     * @param bool $isAttachedDownload Determines weather to download the file as an attachment ( download popup box ) or not.
     * @param string $overrideFilename Filename to send in headers instead of the actual file's name
     * @param int $startOffset Offset to start transfer from, in bytes
     * @param int $length Data size to transfer
     * @param string $fileSize The file's size. If not given, actual filesize will be queried. Required to work with clusterized files...
     */
    public static function downloadHeaders( $file, $isAttachedDownload = true, $overrideFilename = false, $startOffset = 0, $length = false, $fileSize = false )
    {
        if ( $fileSize === false )
        {
            if ( !file_exists( $file ) )
            {
                eZDebug::writeError( "\$fileSize not given, and file not found", __METHOD__ );
                return false;
            }

            $fileSize = filesize( $file );
        }

        header( 'X-Powered-By: Exponential' );
        $mimeinfo = eZMimeType::findByURL( $file );
        header( "Content-Type: {$mimeinfo['name']}" );
        // An SVG opened from the download view runs nothing and loads nothing
        if ( $mimeinfo['name'] === 'image/svg+xml' )
        {
            header( "Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'" );
            header( 'X-Content-Type-Options: nosniff' );
        }

        // Fixes problems with IE when opening a file directly
        header( "Pragma: " );
        header( "Cache-Control: " );
        // Last-Modified header cannot be set, otherwise browser like FF will fail while resuming a paused download
        // because it compares the value of Last-Modified headers between requests.
        header( "Last-Modified: " );
        /* Set cache time out to 10 minutes, this should be good enough to work
           around an IE bug */
        header( "Expires: ". gmdate( 'D, d M Y H:i:s', time() + 600 ) . ' GMT' );
        header( self::contentDispositionHeader( $isAttachedDownload ? 'attachment' : 'inline', $overrideFilename ) );

        // partial download (HTTP 'Range' header)
        if ( $startOffset !== 0 )
        {
            $endOffset = ( $length !== false ) ? ( $length + $startOffset - 1 ) : $fileSize - 1;
            header( "Content-Length: " . ( $endOffset - $startOffset + 1 ) );
            header( "Content-Range: bytes {$startOffset}-{$endOffset}/{$fileSize}" );
            header( "HTTP/1.1 206 Partial Content" );
        }
        else
        {
            header( "Content-Length: $fileSize" );
        }
        header( 'Content-Transfer-Encoding: binary' );
        header( 'Accept-Ranges: bytes' );
    }

    /**
     * Builds a Content-Disposition header line that is safe for any file name.
     *
     * The file name used to be appended unquoted, so a name containing a
     * semicolon, a quote or a space changed or broke the header parameters,
     * and a line break made PHP refuse the header altogether (the download
     * then went out without one). Now:
     * - control characters are removed from the name;
     * - filename= always carries a quoted ASCII fallback in which quotes,
     *   backslashes, and every byte outside printable ASCII become '_';
     * - when that fallback differs from the real name (non-ASCII, quotes...),
     *   filename*= (RFC 5987/6266) carries the exact UTF-8 name, which every
     *   current browser prefers over filename=.
     * A plain ASCII name produces just the quoted filename= parameter.
     *
     * @param string $type 'attachment' or 'inline' (anything else is sent as 'attachment')
     * @param string|false|null $fileName Name to offer, false/null/'' for none
     * @return string The complete header line, ready for header()
     */
    public static function contentDispositionHeader( $type, $fileName = false )
    {
        $type = ( $type === 'inline' ) ? 'inline' : 'attachment';
        $header = "Content-Disposition: $type";
        if ( $fileName === false || $fileName === null || !is_scalar( $fileName ) )
            return $header;

        $fileName = preg_replace( '/[\x00-\x1F\x7F]/', '', (string)$fileName );
        if ( $fileName === '' )
            return $header;

        $isUtf8 = preg_match( '//u', $fileName ) === 1;
        $fallback = preg_replace( $isUtf8 ? '/[^\x20-\x7E]|["\\\\]/u' : '/[^\x20-\x7E]|["\\\\]/', '_', $fileName );
        $header .= '; filename="' . $fallback . '"';
        if ( $fallback !== $fileName && $isUtf8 )
            $header .= "; filename*=UTF-8''" . rawurlencode( $fileName );
        return $header;
    }

    /**
     * Handles the data part of a file transfer to the client
     *
     * @see download()
     *
     * @param string $file Path to the local file
     * @param int $startOffset Offset to start transfer from, in bytes
     * @param int $length Data size to transfer
     */
    public static function downloadContent( $file, $startOffset = 0, $length = false )
    {
        if ( !file_exists( $file ) )
        {
            eZDebug::writeError( "'$file' does not exist", __METHOD__ );
            return false;
        }
        if ( ( $fp = fopen( $file, 'rb' ) ) === false )
        {
            eZDebug::writeError( "An error occured opening '$file' for reading", __METHOD__ );
            return false;
        }

        $fileSize = filesize( $file );

        // an offset has been given: move the pointer to that offset if it seems valid
        if ( $startOffset !== false && $startOffset <= $fileSize && fseek( $fp, $startOffset ) === -1 )
        {
            eZDebug::writeError( "Error while setting offset on '{$file}'", __METHOD__ );
            return false;
        }

        $transferred = $startOffset;
        $packetSize = self::READ_PACKET_SIZE;
        $endOffset = ( $length === false ) ? $fileSize - 1 : $length + $startOffset - 1;

        // Count the bytes fread() actually returned, not the bytes asked for: a stream may return
        // less than requested (a userland stream wrapper returns one 8 KB buffer per call, network
        // and cluster streams return what has arrived), and counting the request ended the
        // transfer early with a truncated body.
        while ( !feof( $fp ) && $transferred < $endOffset + 1 )
        {
            if ( $transferred + $packetSize > $endOffset + 1 )
            {
                $packetSize = $endOffset + 1 - $transferred;
            }
            $data = fread( $fp, $packetSize );
            if ( $data === false || $data === '' )
            {
                break;
            }
            echo $data;
            $transferred += strlen( $data );
        }
        fclose( $fp );

        return true;
    }
}

?>
