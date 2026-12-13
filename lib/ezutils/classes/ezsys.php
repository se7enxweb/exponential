<?php
/**
 * File containing the eZSys class.
 *
 * Portions are modifications of patches by Andreas Böckler and Francis Nart
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package lib
 */

/**
 * Easy access to various system settings
 *
 * The system is checked to see whether a virtualhost-less setup is used and
 * sets the appropriate variables which can be fetched with siteDir(), wwwDir()
 * and indexFile().
 * It also detects file and environment separators, fetch them with
 * fileSeparator() and envSeparator().
 *
 * <code>
 * // Run the init in the index file
 * eZSys::init( 'index.php', $ini->variable( 'SiteAccessSettings', 'ForceVirtualHost' ) === 'true' );
 * echo eZSys::indexFile();
 * echo eZSys::wwwDir();
 * </code>
 *
 * @package lib
 * @subpackage ezutils
 */
class eZSys
{
    /**
     * The line separator used in files, "\n" / "\n\r" / "\r"
     *
     * @var string
     */
    public $LineSeparator;

    /**
     * The directory separator used for files, '/' or '\'
     *
     * @var string
     */
    public $FileSeparator;

    /**
     * The list separator used for env variables (':' or ';')
     *
     * @var string
     */
    public $EnvSeparator;

    /**
     * The absolute path to the root directory.
     *
     * @var string
     */
    public $RootDir;

    /**
     * The system path to where all the code resides
     *
     * @var string
     */
    public $SiteDir;

    /**
     * The access path of the current site view, associated array of associated arrays.
     *
     * On first level key is 'siteaccess' and 'path' to distinguish between siteaccess
     * and general path. On second level you have (string)'name' and (array)'url',
     * where url is the path and name is the name of the source (used to match siteaccess
     * in {@link eZSys::indexFile()} for RemoveSiteAccessIfDefaultAccess matching) .
     *
     * @var array
     */
    protected $AccessPath;

    /**
     * The relative directory path of the vhless setup
     *
     * @var string
     */
    public $WWWDir;

    /**
     * The index file name (eg: 'index.php')
     *
     * @var string
     */
    public $IndexFile;

    /**
     * The uri which is used for parsing module/view information from, may differ from $_SERVER['REQUEST_URI']
     *
     * @var string
     */
    public $RequestURI;

    /**
     * The type of filesystem, is either win32 or unix. This often used to determine OS specific paths.
     *
     * @var string
     */
    public $FileSystemType;

    /**
     * The character to be used in shell escaping, this character is OS specific
     *
     * @var stringt
     */
    public $ShellEscapeCharacter;

    /**
     * The type of OS, is either win32, mac or unix.
     *
     * @var string
     */
    public $OSType;

    public $Attributes;
    public $OS;
    public $BackupFilename;

    /**
     * Holds server variables as read automatically or provided by unit tests
     * Only used by init functionality as other calls will need to use live data direclty from globals.
     *
     * @var array
     */
    protected $Params;

    /**
     * Holds eZSys instance
     *
     * @var eZSys|null
     */
    protected static $instance = null;

    /**
     * Query string for the current request
     * In the form of "?param1=value1&param2=value2
     *
     * @var string
     */
    protected $QueryString;

    /**
     * Initialize the object with settings taken from the current script run.
     *
     * @param array $serverParams For unit testing use, see first few lines for content
     */
    public function __construct( array $serverParams = array() )
    {
        $this->Params = $serverParams + array(
            'PHP_OS' => PHP_OS,
            'DIRECTORY_SEPARATOR' => DIRECTORY_SEPARATOR,
            'PATH_SEPARATOR' => PATH_SEPARATOR,
            '_SERVER' => $_SERVER,
        );

        if ( isset( $this->Params['_SERVER']['REQUEST_TIME'] ) )
        {
            // REQUEST_TIME is a float and includes microseconds in PHP > 5.4.0
            // It should be casted to int in order to keep BC
            $this->Params['_SERVER']['REQUEST_TIME'] = (int)$this->Params['_SERVER']['REQUEST_TIME'];
        }

        $this->Attributes = array( 'hostname' => true );
        $this->FileSeparator = $this->Params['DIRECTORY_SEPARATOR'];
        $this->EnvSeparator  = $this->Params['PATH_SEPARATOR'];

        // Determine OS specific settings
        if ( $this->Params['PHP_OS'] === 'WINNT' )
        {
            $this->OSType = "win32";
            $this->OS = "windows";
            $this->FileSystemType = "win32";
            $this->LineSeparator = "\r\n";
            $this->ShellEscapeCharacter = '"';
            $this->BackupFilename = '.bak';
        }
        else
        {
            $this->OSType = 'unix';
            if ( $this->Params['PHP_OS'] === 'Linux' )
            {
                $this->OS = 'linux';
            }
            else if ( $this->Params['PHP_OS'] === 'FreeBSD' )
            {
                $this->OS = 'freebsd';
            }
            else if ( $this->Params['PHP_OS'] === 'Darwin' )
            {
                $this->OS = 'darwin';
            }
            else
            {
                $this->OS = false;
            }
            $this->FileSystemType = "unix";
            $this->LineSeparator = "\n";
            $this->ShellEscapeCharacter = "'";
            $this->BackupFilename = '~';
        }

        $this->AccessPath = array( 'siteaccess' => array( 'name' => '', 'url' => array() ),
                                   'path'       => array( 'name' => '', 'url' => array() ) );
    }

    /**
     * Returns the OS type
     *
     * Possible values: win32, unix
     *
     * @return string
     */
    public static function osType()
    {
        return self::instance()->OSType;
    }

    /**
     * Returns the current OS name or false if it can not be determined.
     *
     * Possible values: windows, linux, freebsd, darwin
     *
     * @return string|bool
     */
    public static function osName()
    {
        return self::instance()->OS;
    }

    /**
     * Returns the filesystem type
     *
     * Possible values: win32, unix
     *
     * @return string
     */
    public static function filesystemType()
    {
        return self::instance()->FileSystemType;
    }

    /**
     * Returns the string used as the file separator on the current system
     *
     * @return string
     */
    public static function fileSeparator()
    {
        return self::instance()->FileSeparator;
    }

    /**
     * Determines if the current process has been started from the web or the shell
     *
     * @return bool
     */
    public static function isShellExecution()
    {
        $sapiType = php_sapi_name();

        if ( $sapiType == 'cli' )
            return true;

        // For CGI we have to check, if the script has been executed over shell.
        // Currently it looks like the HTTP_HOST variable is the most reasonable to check.
        if ( substr( $sapiType, 0, 3 ) == 'cgi' )
        {
            if ( !self::serverVariable( 'HTTP_HOST', true ) )
                return true;
            else
                return false;
        }
        return false;
    }

    /**
     * Returns an escaped string to be used as a shell argument
     *
     * @param string $argument
     * @return string
     */
    public static function escapeShellArgument( $argument )
    {
        $escapeChar = self::instance()->ShellEscapeCharacter;
        if ( $escapeChar == "'" )
        {
            $argument = str_replace( "'", "'\\''", $argument );
        }
        else
        {
            $argument = str_replace( $escapeChar, "\\" . $escapeChar, addcslashes( $argument, '\\' ) );
        }
        return $escapeChar . $argument . $escapeChar;
    }

    /**
     * Replaces % elements in $argumentText using $replaceList, and also
     * properly escape the argument
     *
     * @param string $argumentText
     * @param array $replaceList
     * @return string
     */
    public static function createShellArgument( $argumentText, array $replaceList )
    {
        $instance = self::instance();
        $elements = $instance->splitArgumentIntoElements( $argumentText );
        $replacedElements = array();
        foreach ( $elements as $element )
        {
            if ( is_string( $element ) )
            {
                $replacedElements[] = strtr( $element, $replaceList );
                continue;
            }
            $replacedElements[] = $element;
        }
        $text = $instance->mergeArgumentElements( $replacedElements );
        return $text;
    }

    /**
     * Splits $argumentText on boundaries formed by one or more spaces and save
     * them into an array of separate arguments.
     *
     * The number of spaces between to arguments is inserted as an integer value
     * between two argument values.
     *
     * Example:
     * <code>
     * $list = splitArgumentIntoElements( "-geometry 100x100" );
     * var_dump( $list ); // Output: array( "-geometry", 1, "100x100" );
     * </code>
     *
     * You can then easily modify the elements separately and create the argument
     * text with eZSys::mergeArgumentElements()
     *
     * @param string $argumentText
     * @return array
     */
    public static function splitArgumentIntoElements( $argumentText )
    {
        $argumentElements = array();
        $pos = 0;

        while ( $pos < strlen( $argumentText ) )
        {
            if ( $argumentText[$pos] == '"' || $argumentText[$pos] == "'" )
            {
                $quoteStartPos = $pos + 1;
                $quoteEndPos = $pos + 1;

                while ( $quoteEndPos < strlen( $argumentText ) )
                {
                    $tmpPos = strpos( $argumentText, $argumentText[$pos], $quoteEndPos );

                    if ( $tmpPos !== false && $argumentText[$tmpPos - 1] != "\\" )
                    {
                        $quoteEndPos = $tmpPos;
                        break;
                    }

                    if ( $tmpPos === false )
                    {
                        $quoteEndPos = strlen( $argumentText );
                        break;
                    }
                    $quoteEndPos = $tmpPos + 1;
                }

                $argumentElements[] = substr( $argumentText, $quoteStartPos, $quoteEndPos - $quoteStartPos );
                $pos = $quoteEndPos + 1;
            }
            else if ( $argumentText[$pos] == ' ' )
            {
                $spacePos = $pos;
                $spaceEndPos = $pos;
                while ( $spaceEndPos < strlen( $argumentText ) )
                {
                    if ( $argumentText[$spaceEndPos] != ' ' )
                    {
                        break;
                    }
                    ++$spaceEndPos;
                }
                $spaceText = substr( $argumentText, $spacePos, $spaceEndPos - $spacePos );
                $spaceCount = strlen( $spaceText );
                if ( $spaceCount > 0 )
                {
                    $argumentElements[] = $spaceCount;
                }

                $pos = $spaceEndPos;
            }
            else
            {
                $spacePos = strpos( $argumentText, ' ', $pos );

                if ( $spacePos !== false )
                {
                    $argumentElements[] = substr( $argumentText, $pos, $spacePos - $pos );
                    $spaceEndPos = $spacePos + 1;

                    while ( $spaceEndPos < strlen( $argumentText ) )
                    {
                        if ( $argumentText[$spaceEndPos] != ' ' )
                        {
                            break;
                        }
                        ++$spaceEndPos;
                    }

                    $spaceText = substr( $argumentText, $spacePos, $spaceEndPos - $spacePos );
                    $spaceCount = strlen( $spaceText );

                    if ( $spaceCount > 0 )
                    {
                        $argumentElements[] = $spaceCount;
                    }
                    $pos = $spaceEndPos;
                }
                else
                {
                    $argumentElements[] = substr( $argumentText, $pos );
                    $pos = strlen( $argumentText );
                }
            }
        }

        return $argumentElements;
    }

    /**
     * Merges an argument list created by eZSys::splitArgumentIntoElements()
     * back into a text string
     *
     * @param array $argumentElements
     * @return string
     */
    public static function mergeArgumentElements( array $argumentElements )
    {
        $instance = self::instance();
        $argumentText = '';
        foreach ( $argumentElements as $element )
        {
            if ( is_int( $element ) )
            {
                $argumentText .= str_repeat( ' ', $element );
            }
            else if ( is_string( $element ) )
            {
                $argumentText .= $instance->escapeShellArgument( $element );
            }
        }
        return $argumentText;
    }

    /**
     * Returns the backup filename for this platform
     *
     * Possible values: .bak (win32), ~ (unix, mac)
     *
     * @return string
     */
    public static function backupFilename()
    {
        return self::instance()->BackupFilename;
    }

    /**
     * Returns the string used as line separator on the current system
     *
     * @return string
     */
    public static function lineSeparator()
    {
        return self::instance()->LineSeparator;
    }

    /**
     * Returns the string used as environment separator on the current system
     *
     * @return string
     */
    public static function envSeparator()
    {
        return self::instance()->EnvSeparator;
    }

    /**
     * Returns the path of the current var directory
     *
     * @return string
     */
    public static function varDirectory()
    {
        $ini = eZINI::instance();
        return eZDir::path( array( $ini->variable( 'FileSettings', 'VarDir' ) ) );
    }

    /**
     * Returns the current storage directory
     *
     * @return string
     */
    public static function storageDirectory()
    {
        $ini = eZINI::instance();
        $varDir = self::varDirectory();
        $storageDir = $ini->variable( 'FileSettings', 'StorageDir' );
        return eZDir::path( array( $varDir, $storageDir ) );
    }

    /**
     * Returns the current cache directory: site.ini [FileSettings] CacheDir inside VarDir (or inside the tree
     * CacheVarDir names, see relocatedVarDirectory()), or CacheDir itself when it is an absolute path.
     *
     * @return string
     */
    public static function cacheDirectory()
    {
        $ini = eZINI::instance();
        return self::siteDirectory( $ini->variable( 'FileSettings', 'VarDir' ), $ini->variable( 'FileSettings', 'CacheDir' ),
                                    self::fileSetting( $ini, 'CacheVarDir' ) );
    }

    /**
     * Returns the cache directory of another siteaccess, from its own site.ini.append(.php) as
     * eZINI::instance( 'site.ini.append', <its settings directory> ) reads it: its VarDir, CacheDir and CacheVarDir
     * where it sets them, those of the current site.ini otherwise. It is derived as cacheDirectory() derives the
     * current one, so code that clears a cache of another siteaccess clears the directory that siteaccess writes to
     * (also below CacheVarDir).
     *
     * @param eZINI $siteINI
     * @return string
     */
    public static function cacheDirectoryOf( eZINI $siteINI )
    {
        $ini = eZINI::instance();
        $setting = function ( $name ) use ( $siteINI, $ini )
        {
            return self::fileSetting( $siteINI->hasVariable( 'FileSettings', $name ) ? $siteINI : $ini, $name );
        };
        return self::siteDirectory( $setting( 'VarDir' ), $setting( 'CacheDir' ), $setting( 'CacheVarDir' ) );
    }

    /**
     * VarDir, or VarDir with its first directory replaced by site.ini [FileSettings] $setting when that is set:
     * with LogVarDir=var_log the logs of a site with VarDir=var/example go to var_log/example/log, with
     * CacheVarDir=var_cache its cache to var_cache/example/cache. One setting moves the logs or caches of every site
     * of a multi-site installation into a tree of their own, for instance on a memory file system.
     *
     * A VarDir that is an absolute path or starts with ".." is not relocated.
     *
     * @param string $setting 'LogVarDir' or 'CacheVarDir'
     * @return string
     */
    public static function relocatedVarDirectory( $setting )
    {
        return self::relocateVarDirectory( self::varDirectory(), self::fileSetting( eZINI::instance(), $setting ) );
    }

    /**
     * Returns the log directory of the site: site.ini [FileSettings] LogDir inside VarDir (or inside the tree
     * LogVarDir names, see relocatedVarDirectory()), or LogDir itself when it is an absolute path, as CacheDir.
     * An empty LogDir is "log".
     *
     * @return string
     */
    public static function logDirectory()
    {
        $ini = eZINI::instance();
        $logDir = self::fileSetting( $ini, 'LogDir' );
        return self::siteDirectory( $ini->variable( 'FileSettings', 'VarDir' ), $logDir !== '' ? $logDir : 'log',
                                    self::fileSetting( $ini, 'LogVarDir' ) );
    }

    /**
     * The one derivation behind cacheDirectory(), cacheDirectoryOf() and logDirectory(): $dir itself when it is an
     * absolute path, else $dir inside $varDir, relocated into the tree $varRoot names when that is not empty.
     *
     * @param string $varDir VarDir
     * @param string $dir CacheDir or LogDir
     * @param string $varRoot CacheVarDir or LogVarDir, '' for none
     * @return string
     */
    protected static function siteDirectory( $varDir, $dir, $varRoot )
    {
        $dir = (string)$dir;
        // substr(), not $dir[0]: an empty setting raised a warning on PHP 8
        if ( eZDir::isAbsolutePath( $dir ) )
        {
            return eZDir::path( array( $dir ) );
        }
        return eZDir::path( array( self::relocateVarDirectory( $varDir, $varRoot ), $dir ) );
    }

    /**
     * $varDir with its first directory replaced by $varRoot. $varDir itself when $varRoot is empty, or when $varDir
     * is empty, an absolute path or starts with ".." (it has no directory of the installation to replace).
     *
     * @param string $varDir
     * @param string $varRoot
     * @return string
     */
    protected static function relocateVarDirectory( $varDir, $varRoot )
    {
        $varDir = eZDir::path( array( (string)$varDir ) );
        $varRoot = rtrim( (string)$varRoot, '/' );
        if ( $varRoot === '' || $varDir === '' || eZDir::isAbsolutePath( $varDir ) )
        {
            return $varDir;
        }
        $parts = explode( '/', $varDir );
        if ( $parts[0] === '..' )
        {
            return $varDir;
        }
        $parts[0] = $varRoot;
        return eZDir::path( $parts );
    }

    /**
     * A [FileSettings] value of $ini as a trimmed string, '' when it is not set.
     *
     * @param eZINI $ini
     * @param string $name
     * @return string
     */
    protected static function fileSetting( eZINI $ini, $name )
    {
        return $ini->hasVariable( 'FileSettings', $name ) ? trim( (string)$ini->variable( 'FileSettings', $name ) ) : '';
    }

    /**
     * Returns the absolute path to the eZ Publish root directory
     *
     * @return string|null
     */
    public static function rootDir()
    {
        $instance = self::instance();
        if ( !$instance->RootDir )
        {
            $cwd  = getcwd();
            $self  = $instance->serverVariable( 'PHP_SELF' );
            if ( file_exists( $cwd . $instance->FileSeparator . $self ) or
                 file_exists( $cwd . $instance->FileSeparator . $instance->IndexFile ) )
            {
                $instance->RootDir = $cwd;
            }
            else
            {
                $instance->RootDir = null;
            }
        }
        return $instance->RootDir;
    }

    /**
     * Returns the path to where all the code resides.
     *
     * @return string
     */
    public static function siteDir()
    {
        return self::instance()->SiteDir;
    }

    /**
     * Returns the relative directory path of the vhless setup.
     *
     * @return string
     */
    public static function wwwDir()
    {
        return self::instance()->WWWDir;
    }

    /**
     * What the links of a page depend on besides the siteaccess and its access path, for the keys of every cache
     * that keeps rendered links (content view cache, cache-blocks, compiled templates):
     *   - the directory the index file was reached through (wwwDir), when there is one: ezurl, ezroot, ezdesign and
     *     ezimage write it in front of every link;
     *   - the host, when it is not the one [SiteSettings] SiteURL names: ezurl and ezroot with 'full' write it into
     *     every absolute link.
     *
     * Empty for a request at the root of the siteaccess's own host, so no existing key changes there.
     *
     * Why: one installation is often reachable through more than one directory and host. A second site whose
     * document root is a directory inside the first one's (Plesk: clone.example.com in example.com/clone.example.com)
     * also answers as https://example.com/clone.example.com/..., with the siteaccess of example.com and wwwDir
     * "/clone.example.com"; a wildcard host (*.example.com) answers on any name. Keyed on the siteaccess and the
     * access path only, the page rendered first through such an address gave its directory and host to every
     * visitor of the real one, and crawlers that followed those links kept rendering more of them.
     *
     * @return string '' or e.g. 'dir=/clone.example.com;host=other.example.com'
     */
    public static function linkScopeKey()
    {
        $parts = array();
        $wwwDir = (string)self::wwwDir();
        if ( $wwwDir !== '' && $wwwDir !== '/' )
            $parts[] = 'dir=' . $wwwDir;
        $host = self::linkScopeHost();
        if ( $host !== '' )
            $parts[] = 'host=' . $host;
        return implode( ';', $parts );
    }

    /**
     * The host of the current request when it is not the one [SiteSettings] SiteURL names (lower case, with its
     * port when it has one), '' when it is that host or there is no request host (command line).
     *
     * @return string
     */
    public static function linkScopeHost()
    {
        if ( !self::serverVariable( 'HTTP_HOST', true ) && !self::serverVariable( 'HTTP_X_FORWARDED_HOST', true ) )
            return '';
        $host = strtolower( trim( (string)self::hostname() ) );
        if ( $host === '' )
            return '';
        $siteURL = class_exists( 'eZINI' ) ? (string)eZINI::instance()->variable( 'SiteSettings', 'SiteURL' ) : '';
        $siteHost = '';
        if ( $siteURL !== '' )
        {
            $parsed = parse_url( preg_match( '#^[a-z][a-z0-9+.-]*://#i', $siteURL ) ? $siteURL : 'http://' . $siteURL );
            if ( isset( $parsed['host'] ) )
                $siteHost = strtolower( $parsed['host'] ) . ( isset( $parsed['port'] ) ? ':' . $parsed['port'] : '' );
        }
        // the default ports name the same host
        $plain = preg_replace( '/:(80|443)$/', '', $host );
        if ( $siteHost !== '' && ( $plain === $siteHost || $host === $siteHost ) )
            return '';
        return $plain;
    }

    /**
     * Returns the filepath for the index file.
     *
     * @param bool $withAccessList
     * @return string
     */
    public static function indexDir( $withAccessList = true )
    {
        return self::wwwDir() . self::indexFile( $withAccessList );
    }

    /**
     * Returns the query string for the current request.
     *
     * <code>
     * ?param1=value1&param2=value2
     * </code>
     *
     * @return string
     */
    public static function queryString()
    {
        return self::instance()->QueryString;
    }

    /**
     * Returns the filepath for the index file with the access path appended
     *
     * @param bool $withAccessPath
     * @return string
     */
    public static function indexFile( $withAccessPath = true )
    {
        $sys  = self::instance();
        $text = $sys->IndexFile;

        if ( $withAccessPath && ( isset( $sys->AccessPath['siteaccess']['url'][0] ) || isset( $sys->AccessPath['path']['url'][0] ) ) )
        {
            $ini = eZINI::instance();
            if ( isset( $sys->AccessPath['siteaccess']['url'][0] ) &&
                 $ini->variable( 'SiteAccessSettings', 'RemoveSiteAccessIfDefaultAccess' ) === 'enabled' )
            {
                $defaultAccess = $ini->variable( 'SiteSettings', 'DefaultAccess' );
                // 1st is proper match where code has used updated api as of 4.4, do not use siteaccess
                if ( $sys->AccessPath['siteaccess']['name'] === $defaultAccess )
                    $accessPath = implode( '/', $sys->AccessPath['path']['url'] );
                // 2nd is for compatability with older code that used eZSys api withouth defining scopes, shift default siteaccess path
                elseif ( $sys->AccessPath['siteaccess']['name'] === 'undefined' && $sys->AccessPath['siteaccess']['url'][0] === $defaultAccess )
                {
                    $accessPathArray = $sys->AccessPath;
                    array_shift( $accessPathArray['siteaccess']['url'] ); //remove default siteaccess
                    $accessPath = implode( '/', array_merge( $accessPathArray['siteaccess']['url'], $accessPathArray['path']['url'] ) );
                }
                // In case there is no default siteaccess match use full url
                else
                    $accessPath = implode( '/', array_merge( $sys->AccessPath['siteaccess']['url'], $sys->AccessPath['path']['url'] ) );
            }
            else
            {
                $accessPath = implode( '/', array_merge( $sys->AccessPath['siteaccess']['url'], $sys->AccessPath['path']['url'] ) );
            }

            $text .= '/' . $accessPath;

            // Make sure we never return just a single '/' in case where siteaccess was shifted
            if ( $text === '/' )
                $text = '';
        }
        return $text;
    }

    /**
     * Returns the filepath for the index file
     *
     * @return string
     */
    public static function indexFileName()
    {
        return self::instance()->IndexFile;
    }

    /**
     * Returns the current hostname.
     *
     * First tries to use X-Forwarded-Host before it goes on to use host in header, if none of them
     * exists fallback to use host part of site.ini\[SiteSettings]|SiteURL setting.
     *
     * X-Forwarded-Host is used only when the request comes from a trusted proxy
     * (site.ini [HTTPHeaderSettings] TrustedProxies[]); from anyone else it is a
     * header the visitor chose, see doc/eng-us/bc/6.0/trusted-proxies.md.
     *
     * @return string
    */
    public static function hostname()
    {
        $hostName = null;
        $forwardedHostsString = self::serverVariable( 'HTTP_X_FORWARDED_HOST', true );
        if ( $forwardedHostsString )
        {
            $hostName = eZTrustedProxy::forwardedValue( $forwardedHostsString, self::trustedProxyHops() );
        }

        if ( !$hostName && self::serverVariable( 'HTTP_HOST', true ) )
        {
            $hostName = self::serverVariable( 'HTTP_HOST' );
        }

        if ( !$hostName )
        {
            $siteUrl = eZINI::instance()->variable( 'SiteSettings', 'SiteURL' );
            $hostName = parse_url( "http://{$siteUrl}", PHP_URL_HOST );
        }

        return $hostName;
    }

    /**
     * Returns the client IP whether he's behind a proxy or not
     *
     * Use [HTTPHeaderSettings].ClientIpByCustomHTTPHeader in site.ini if you want
     * to use a custom http header such as X-Forwarded-For
     *
     * The header is read only when REMOTE_ADDR is a trusted proxy
     * ([HTTPHeaderSettings] TrustedProxies[]), and then from the right: trusted
     * proxies are skipped and the first address that is not one is the client.
     * The left-most entries are whatever the client sent and are never used.
     * In every other case the answer is REMOTE_ADDR.
     * See doc/eng-us/bc/6.0/trusted-proxies.md.
     *
     * Note: X-Forwarded-For is transformed by PHP
     *       into $_SERVER['HTTP_X_FORWARDED_FOR]
     *
     * eZDebug calls in this method should be avoided as there is a risk of infinite recurstion
     * due to IP check (http://issues.ez.no/19045
     *
     * @return string
     */
    public static function clientIP()
    {
        $remoteAddr = self::serverVariable( 'REMOTE_ADDR', true );
        $customHTTPHeader = eZINI::instance()->variable( 'HTTPHeaderSettings', 'ClientIpByCustomHTTPHeader' );
        if( $customHTTPHeader && $customHTTPHeader != 'false' )
        {
            // Transforms for instance, X-Forwarded-For into X_FORWARDED_FOR
            $phpHeader = 'HTTP_' . str_replace( '-', '_', strtoupper( $customHTTPHeader ) );
            $forwardedClientsString = eZSys::serverVariable( $phpHeader, true );

            if ( $forwardedClientsString )
            {
                return eZTrustedProxy::clientAddress( $remoteAddr, $forwardedClientsString, self::trustedProxies() );
            }
        }

        return $remoteAddr;
    }

    /**
     * The trusted proxies: site.ini [HTTPHeaderSettings] TrustedProxies[],
     * addresses and address/prefix ranges, IPv4 and IPv6. Invalid entries are
     * left out. When the setting does not exist at all, the loopback addresses
     * (eZTrustedProxy::defaultList()).
     *
     * @return array
     */
    public static function trustedProxies()
    {
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'HTTPHeaderSettings', 'TrustedProxies' ) )
            return eZTrustedProxy::defaultList();
        return eZTrustedProxy::normaliseList( $ini->variable( 'HTTPHeaderSettings', 'TrustedProxies' ) );
    }

    /**
     * Whether the peer of this request (REMOTE_ADDR) is a trusted proxy, so
     * that its forwarded headers can be believed.
     *
     * @return bool
     */
    public static function isFromTrustedProxy()
    {
        return self::trustedProxyHops() > 0;
    }

    /**
     * 0 when REMOTE_ADDR is not a trusted proxy, otherwise how many trusted
     * proxies the request passed (see eZTrustedProxy::trustedHops()).
     *
     * @return int
     */
    private static function trustedProxyHops()
    {
        $remoteAddr = self::serverVariable( 'REMOTE_ADDR', true );
        if ( $remoteAddr === null || $remoteAddr === '' )
            return 0;
        return eZTrustedProxy::trustedHops(
            $remoteAddr,
            self::serverVariable( 'HTTP_X_FORWARDED_FOR', true ),
            self::trustedProxies()
        );
    }

    /**
     * Determines if SSL is enabled and protocol HTTPS is used.
     *
     * @return bool
     */
    public static function isSSLNow()
    {
        // The SAPI says so directly.
        //
        // Everything below infers TLS from the port number or from proxy
        // headers, which cannot recognise TLS served on any port other than
        // the configured SSLPort. A server listening on, say, 8080 with a
        // certificate is then treated as plain HTTP, and every absolute URL
        // built from here comes out as http:// -- including the redirect
        // after a login or a publish. The browser follows that into a TLS
        // listener with a plain request and the connection is reset, which
        // presents as a certificate failure rather than as a wrong URL.
        //
        // HTTPS is the CGI variable for exactly this question and Apache,
        // nginx and FPM all set it, so checking it first changes nothing for
        // them and makes the answer right everywhere else.
        if ( isset( $_SERVER['HTTPS'] )
             && $_SERVER['HTTPS'] !== ''
             && strtolower( $_SERVER['HTTPS'] ) !== 'off' )
        {
            return true;
        }

        $ini = eZINI::instance();
        $sslPort = $ini->variable( 'SiteSettings', 'SSLPort' );
        if ( !$sslPort )
            $sslPort = eZSSLZone::DEFAULT_SSL_PORT;
        // $nowSSl is true if current access mode is HTTPS.
        $nowSSL = ( self::serverPort() == $sslPort );

        // Check if this request might be driven through a ssl proxy.
        //
        // Only a trusted proxy ([HTTPHeaderSettings] TrustedProxies[]) is
        // asked. These are request headers, and from anyone else they say
        // whatever the visitor wants: a plain HTTP request carrying
        // X-Forwarded-Proto: https made the kernel believe it was secure.
        if ( !$nowSSL
             && ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] )
                  || isset( $_SERVER['HTTP_X_FORWARDED_PORT'] )
                  || isset( $_SERVER['HTTP_X_FORWARDED_SERVER'] ) ) )
        {
            $hops = self::trustedProxyHops();
            if ( $hops > 0 )
            {
                if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) )
                {
                    $proto = eZTrustedProxy::forwardedValue( (string)$_SERVER['HTTP_X_FORWARDED_PROTO'], $hops );
                    $nowSSL = ( $proto !== null && strtolower( $proto ) === 'https' );
                }
                else if ( isset( $_SERVER['HTTP_X_FORWARDED_PORT'] ) )
                {
                    $sslPort = $ini->variable( 'SiteSettings', 'SSLPort' );
                    $forwardedPort = eZTrustedProxy::forwardedValue( (string)$_SERVER['HTTP_X_FORWARDED_PORT'], $hops );
                    $nowSSL = ( $forwardedPort !== null && $forwardedPort == $sslPort );
                }
                else if ( isset( $_SERVER['HTTP_X_FORWARDED_SERVER'] ) )
                {
                    $sslProxyServerName = $ini->variable( 'SiteSettings', 'SSLProxyServerName' );
                    $forwardedServer = eZTrustedProxy::forwardedValue( (string)$_SERVER['HTTP_X_FORWARDED_SERVER'], $hops );
                    $nowSSL = ( $forwardedServer !== null && $sslProxyServerName == $forwardedServer );
                }
            }
        }
        return $nowSSL;
    }

    /**
     * Returns the current server protocol depending on if SSL is enabled or not.
     *
     * @return string
     */
    public static function serverProtocol()
    {
        if ( self::isSSLNow() )
            return 'https';
        else
            return 'http';
    }

    /**
     * Returns the server URL (protocol and hostname and port)
     *
     * @return string
     */
    public static function serverURL()
    {
        $host = self::hostname();
        $url = '';
        if ( $host )
        {
            if ( self::isSSLNow() )
            {
                // https case
                //
                // A port the request actually arrived on is kept. Only when the
                // request carries none is SSLPort consulted.
                //
                // This used to discard the real port unconditionally and
                // substitute the configured one, so an installation reachable
                // on more than one port could only ever be right about one of
                // them. Serving the same site through a front-end web server on
                // 443 and directly on 8080, every absolute URL built while
                // browsing 8080 -- a canonical link, an Open Graph url, the
                // redirect a language switch performs -- pointed at 443, and
                // switching language moved the visitor to the other deployment.
                //
                // SSLPort remains the answer when the request does not say,
                // which is the case this was written for and is unchanged.
                $requestPort = '';
                if ( preg_match( '/:(\d+)$/', $host, $matches ) )
                    $requestPort = $matches[1];

                $host = preg_replace( '/:\d+$/', '', $host );

                if ( $requestPort !== '' )
                {
                    $portString = ( (int)$requestPort == eZSSLZone::DEFAULT_SSL_PORT )
                                ? '' : ":$requestPort";
                }
                else
                {
                    $ini = eZINI::instance();
                    $sslPort = $ini->variable( 'SiteSettings', 'SSLPort' );
                    $portString = ( $sslPort == eZSSLZone::DEFAULT_SSL_PORT ) ? '' : ":$sslPort";
                }

                $url = "https://" . $host  . $portString;
            }
            else
            {
                $url = "http://" . $host;
            }
        }
        return $url;
    }

    /**
     * Returns the server port or 80 as default if the server port can not
     * be retrieved from the hostname or the server variable 'SERVER_PORT'
     *
     * @return int
     */
    public static function serverPort()
    {
        if ( empty( $GLOBALS['eZSysServerPort'] ) )
        {
            $hostname = self::hostname();
            if ( preg_match( "/.*:([0-9]+)/", $hostname, $regs ) )
            {
                $port = (int) $regs[1];
            }
            else
            {
                $port = (int) self::serverVariable( 'SERVER_PORT', true );
            }

            if ( !$port )
            {
                $port = 80;
            }

            $GLOBALS['eZSysServerPort'] = $port;
        }
        return $GLOBALS['eZSysServerPort'];
    }

    /**
     * Returns the value of $_SERVER[$variableName] if it is set.
     *
     * If it isn't set, trigger an error message if $quiet is false
     *
     * @param string $variableName
     * @param bool $quiet
     * @return mixed|null
     */
    public static function serverVariable( $variableName, $quiet = false )
    {
        if ( !isset( $_SERVER[$variableName] ) )
        {
            if ( !$quiet )
            {
                eZDebug::writeError( "Server variable '$variableName' does not exist", __METHOD__ );
            }

            return null;
        }
        return $_SERVER[$variableName];
    }

    /**
     * Sets a server variable in the global array $_SERVER
     *
     * Note: Variables are only set for the current process/page view
     * @param string $variableName
     * @param mixed $variableValue
     * @return void
     */
    public static function setServerVariable( $variableName, $variableValue )
    {
        $_SERVER[$variableName] = $variableValue;
    }

    /**
     * Returns the server's path string
     *
     * @param bool $quiet
     * @return mixed|null
     */
    public static function path( $quiet = false )
    {
        return self::serverVariable( 'PATH', $quiet );
    }

    /**
     * Returns an environment variable or null if it is not available
     *
     * If the variable is not available, trigger an error message
     *
     * @param string $variableName
     * @param bool $quiet
     * @return null|string
     */
    public static function environmentVariable( $variableName, $quiet = false )
    {
        if ( getenv($variableName) === false )
        {
            if ( !$quiet )
            {
                eZDebug::writeError( "Environment variable '$variableName' does not exist", __METHOD__ );
            }
            return null;
        }
        return getenv($variableName);
    }

    /**
     * Checks if an environment variable is available
     *
     * @param string $variableName
     * @return bool
     */
    public static function hasEnvironmentVariable( $variableName )
    {
        return getenv($variableName) !== false;
    }

    /**
     * Sets an environment variable for the current process/page view
     *
     * @param string $variableName
     * @param mixed $variableValue
     * @return void
     */
    public static function setEnvironmentVariable( $variableName, $variableValue )
    {
        putenv( "$variableName=$variableValue" );
    }

    /**
     * Make sure that certain attribute keys are available in $this->Attributes
     *
     * @return array
     */
    function attributes()
    {
        return array_merge( array( 'wwwdir',
                                   'sitedir',
                                   'indexfile',
                                   'indexdir',
                                   'querystring' ),
                            array_keys( $this->Attributes ) );

    }

    /**
     * Checks if the attribute $attr is set.
     *
     * @param string $attr
     * @return bool
     */
    function hasAttribute( $attr )
    {
        return in_array( $attr, $this->attributes() );
    }

    /**
     * Returns the attribute value for $attr or null if the attribute does not exist
     *
     * @param string $attr
     * @return null|string
     */
    function attribute( $attr )
    {
        if ( isset( $this->Attributes[$attr] ) )
        {
            return $this->$attr();
        }
        else if ( $attr == 'wwwdir' )
        {
            return $this->wwwDir();
        }
        else if ( $attr == 'sitedir' )
        {
            return $this->siteDir();
        }
        else if ( $attr == 'indexfile' )
        {
            return $this->indexFile();
        }
        else if ( $attr == 'indexdir' )
        {
            return $this->indexDir();
        }
        else if ( $attr = 'querystring' )
        {
            return $this->queryString();
        }

        eZDebug::writeError( "Attribute '$attr' does not exist", __METHOD__ );
        return null;
    }

    /**
     * Appends the access path (parts of url that identifies siteaccess), used by {@link eZSys::indexFile()}
     * NOTE: Does not make sense to use for siteaccess, as you would want to clear current path and set new one
     *       normally, so preferably use {@link eZSys::setAccessPath()} in this case.
     *
     * @param array|string $path
     * @param string $name An identifer of the name of the path provided {@link $AccessPath}
     * @param bool $siteaccess Hints if path is siteaccess related or not, needed in case subsequesnt code suddenly
     *                         changes siteaccess and needs to clear siteaccess scope
     */
    static function addAccessPath( $path, $name = 'undefined', $siteaccess = true )
    {
        $instance = self::instance();
        if ( !is_array( $path ) )
            $path = array( $path );

        if ( $siteaccess )
        {
            $instance->AccessPath['siteaccess']['name'] = $name;
            if ( isset($instance->AccessPath['siteaccess']['url'][0]) )
                $instance->AccessPath['siteaccess']['url'] = array_merge( $instance->AccessPath['siteaccess']['url'], $path );
            else
                $instance->AccessPath['siteaccess']['url'] = $path;
        }
        else
        {
            $instance->AccessPath['path']['name'] = $name;
            if ( isset($instance->AccessPath['path']['url'][0]) )
                $instance->AccessPath['path']['url'] = array_merge( $instance->AccessPath['path']['url'], $path );
            else
                $instance->AccessPath['path']['url'] = $path;
        }
    }

    /**
     * Set access path (parts of url that identifies siteaccess), used by {@link eZSys::indexFile()}
     *
     * @param array $path
     * @param string $name An identifer of the name of the path provided {@link $AccessPath}
     * @param bool $siteaccess Hints if path is siteaccess related or not, needed in case subsequesnt code suddenly
     *                         changes siteaccess and needs to clear siteaccess scope
     */
    static function setAccessPath( array $path = array(), $name = 'undefined', $siteaccess = true  )
    {
        if ( $siteaccess )
            self::instance()->AccessPath['siteaccess'] = array( 'name' => $name, 'url' => $path );
        else
            self::instance()->AccessPath['path'] = array( 'name' => $name, 'url' => $path );
    }

    /**
     * Clears the access path, used by {@link eZSys::indexFile()}
     *
     * @param bool $siteaccess
     * @return void
     */
    static function clearAccessPath( $siteaccess = true )
    {
        if ( $siteaccess )
            self::instance()->AccessPath['siteaccess'] = array( 'name' => '', 'url' => array() );
        else
            self::instance()->AccessPath['path'] = array( 'name' => '', 'url' => array() );
    }

    /**
     * Magic function to get access readonly properties (protected)
     *
     * @param string $propertyName
     * @return mixed
     * @throws ezcBasePropertyNotFoundException
     */
    public function __get( $propertyName )
    {
        if ( $propertyName === 'AccessPath' )
            return $this->AccessPath;

        throw new ezcBasePropertyNotFoundException( $propertyName );
    }

    /**
     * Magic function to see if readonly properties (protected) exists
     *
     * @param string $propertyName Option name to check for.
     * @return bool Whether the option exists.
     * @ignore
     */
    public function __isset( $propertyName )
    {
        return $propertyName === 'AccessPath';
    }

    /**
     * Initializes some variables according to some global PHP values.
     * This function should be called once in the index file with the parameters
     * stated in the parameter list.
     *
     * @param string $index The current index file, needed for virtual host mode detection.
     * @param bool $forceVirtualHost Virtual host mode is normally autodetected, but if not this can be forced
     *                               by setting this to true.
     */
    public static function init( $index = 'index.php', $forceVirtualHost = null )
    {
        $instance       = self::instance();
        $server         = $instance->Params['_SERVER'];
        $phpSelf        = $server['PHP_SELF'];
        $requestUri     = isset( $server['REQUEST_URI'] ) ? $server['REQUEST_URI'] : '';
        $scriptFileName = $server['SCRIPT_FILENAME'];
        $siteDir        = rtrim( str_replace( $index, '', $scriptFileName ), '\/' ) . '/';
        $wwwDir         = '';
        $IndexFile      = '';
        $queryString    = '';

        // see if we can use phpSelf to determin wwwdir
        $tempwwwDir = self::getValidwwwDir( $phpSelf, $scriptFileName, $index );
        if ( $tempwwwDir !== null && $tempwwwDir !== false )
        {
            // Force virual host or Auto detect IIS vh mode & Apache .htaccess mode
            if ( $forceVirtualHost
              || ( isset( $server['IIS_WasUrlRewritten'] ) && $server['IIS_WasUrlRewritten'] )
              || ( isset( $server['REDIRECT_URL'] ) && isset( $server['REDIRECT_STATUS'] ) && $server['REDIRECT_STATUS'] == '200' ) )
            {
                if ( $tempwwwDir )
                {
                    $wwwDir = '/' . $tempwwwDir;
                    $wwwDirPos = strpos( $requestUri, $wwwDir );
                    if ( $wwwDirPos !== false )
                    {
                        $requestUri = substr( $requestUri, $wwwDirPos + strlen($wwwDir) );
                    }
                }
            }
            else // Non virtual host mode, use $tempwwwDir to figgure out paths
            {
                $indexDir = $index;
                if ( $tempwwwDir )
                {
                    $wwwDir  = '/' . $tempwwwDir;
                    $indexDir = $wwwDir . '/' . $indexDir;
                }
                $IndexFile = '/' . $index;

                // remove sub path from requestUri
                $indexDirPos = strpos( $requestUri, $indexDir );
                if ( $indexDirPos !== false )
                {
                    $requestUri = substr( $requestUri, $indexDirPos + strlen($indexDir) );
                }
                elseif ( $wwwDir )
                {
                    $wwwDirPos = strpos( $requestUri, $wwwDir );
                    if ( $wwwDirPos !== false )
                    {
                        $requestUri = substr( $requestUri, $wwwDirPos + strlen($wwwDir) );
                    }
                }
            }
        }

        // remove url and hash parameters
        if ( isset( $requestUri[1] ) && $requestUri !== '/'  )
        {
            $uriGetPos = strpos( $requestUri, '?' );
            if ( $uriGetPos !== false )
            {
                $queryString = substr( $requestUri, $uriGetPos );
                if ( $uriGetPos === 0 )
                    $requestUri = '';
                else
                    $requestUri = substr( $requestUri, 0, $uriGetPos );
            }

            $uriHashPos = strpos( $requestUri, '#' );
            if ( $uriHashPos === 0 )
                $requestUri = '';
            elseif ( $uriHashPos !== false )
                $requestUri = substr( $requestUri, 0, $uriHashPos );
        }

        // normalize slash use and url decode url if needed
        if ( $requestUri === '/' || $requestUri === '' )
        {
            $requestUri = '';
        }
        else
        {
            $requestUri = '/' . urldecode( trim( $requestUri, '/ ' ) );
        }

        $instance->AccessPath = array( 'siteaccess' => array( 'name' => '', 'url' => array() ),
                                       'path'       => array( 'name' => '', 'url' => array() ) );

        $instance->SiteDir    = $siteDir;
        $instance->WWWDir     = $wwwDir;
        $instance->IndexFile  = $IndexFile;
        $instance->RequestURI = $requestUri;
        $instance->QueryString = $queryString;
    }

    /**
     * Generate wwwdir from phpSelf if valid accoring to scriptFileName
     * and return null if invalid and false if there is no index in phpSelf
     *
     * @param string $phpSelf
     * @param string $scriptFileName
     * @param string $index
     * @return string|null|false String in form 'path/path2' if valid, null if not
     *                           and false if $index is not  part of phpself
     */
    protected static function getValidwwwDir( $phpSelf, $scriptFileName, $index )
    {
        if ( !isset( $phpSelf[1] ) || empty($index) || strpos( $phpSelf, $index ) === false )
            return false;

        // validate $index straight away
        if ( strpos( $scriptFileName, $index ) === false )
            return null;

        // optimize '/index.php' pattern
        if ( $phpSelf === "/{$index}" )
            return '';

        $phpSelfParts = explode( $index, $phpSelf );
        $validateDir = $phpSelfParts[0];
        // remove first path if home dir
        if ( $phpSelf[1] === '~' )
        {
            $uri = explode( '/', ltrim( $validateDir, '/' ) );
            $userName = ltrim( array_shift( $uri ), "~" );

            // validating that we have user/ in path
            if ( !strpos( $scriptFileName, $userName ."/" ) )
            {
                return null;
            }

            $validateDir = '/' . implode( '/', $uri );
        }

        if ( !empty( $validateDir ) )
        {
            // validate directly with phpself part
            if ( strpos( $scriptFileName, $validateDir ) !== false )
                return trim( $phpSelfParts[0], '/' );

            // validate with windows path
            if ( strpos( $scriptFileName, str_replace( '/', '\\', $validateDir ) ) !== false )
                return trim( $phpSelfParts[0], '/' );
        }

        return null;
    }

    /**
     * Returns the URI used for parsing modules, views and parameters
     *
     * May differ from $_SERVER['REQUEST_URI'].
     *
     * @return string
     */
    public static function requestURI()
    {
        return self::instance()->RequestURI;
    }

    /**
     * Returns a shared instance of the eZSys class
     *
     * @return eZSys
     */
    public static function instance()
    {
        if ( !self::$instance instanceof eZSys )
        {
            self::$instance = new eZSys();
        }
        return self::$instance;
    }

    /**
     * Sets eZSys instance or clears it if left undefined.
     *
     * @param eZSys $instance
     */
    public static function setInstance( ?eZSys $instance = null )
    {
        self::$instance = $instance;
    }

    /**
     * A wrapper for PHP's crc32 function. Returns the crc32 polynomial as unsigned int
     *
     * @param $string
     * @return int|string
     */
    public static function ezcrc32( $string )
    {
        $ini = eZINI::instance();

        if ( $ini->variable( 'SiteSettings', '64bitCompatibilityMode' ) === 'enabled' )
            $checksum = sprintf( '%u', crc32( $string ) );
        else
            $checksum = crc32( $string );

        return $checksum;
    }

    /**
     * Returns the schema of the request.
     *
     * @return string
     */
    public static function protocolSchema()
    {
        $schema = '';
        if( preg_match( "#^([a-zA-Z]+)/.*$#", self::serverVariable( 'SERVER_PROTOCOL' ), $schemaMatches ) )
        {
            $schema = strtolower( $schemaMatches[1] ) . '://';
        }

        return $schema;
    }

    /**
     * Wraps around the built-in glob() function to provide same functionality
     * for systems (e.g Solaris) that does not support GLOB_BRACE.
     *
     * @param string $pattern
     * @param int $flags
     * @return array
     */
    public static function globBrace( $pattern, $flags = 0 )
    {
        if ( defined( 'GLOB_BRACE' ) )
        {
            $flags = $flags | GLOB_BRACE;
            return glob( $pattern, $flags );
        }
        else
        {
            $result = array();
            $files = self::simulateGlobBrace( array( $pattern ) );
            foreach( $files as $file )
            {
                $globList = glob( $file, $flags );
                if ( is_array( $globList ) )
                {
                    $result = array_merge( $result, $globList );
                }
            }
            return $result;
        }
    }

    /**
     * Expands a list of filenames like GLOB_BRACE does.
     *
     * GLOB_BRACE is non POSIX and only available in GNU glibc. This is needed to
     * support operating systems like Solars.
     *
     * @param $filenames
     * @return array
     */
    protected static function simulateGlobBrace( $filenames )
    {
       $result = array();

       foreach ( $filenames as $filename )
       {
           if ( strpos( $filename, '{' ) === false )
           {
               $result[] = $filename;
               continue;
           }

           if ( preg_match( '/^(.*)\{(.*?)(?<!\\\\)\}(.*)$/', $filename, $match ) )
           {
               $variants = preg_split( '/(?<!\\\\),/', $match[2] );

               $newFilenames = array();
               foreach ( $variants as $variant )
               {
                   $newFilenames[] = $match[1] . $variant . $match[3];
               }

               $newFilenames = self::simulateGlobBrace( $newFilenames );
               $result = array_merge( $result, $newFilenames );
           }
           else
           {
               $result[] = $filename;
           }
       }

       return $result;
    }
}

?>
