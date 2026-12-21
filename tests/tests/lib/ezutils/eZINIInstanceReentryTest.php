<?php
/**
 * eZINI::instance() asked again for the file it is still building: the re-entered call gets a copy of its own,
 * without the text codec and not shared, instead of building the shared instance again inside itself. The cycle
 * as it happens: building site.ini cannot write its INI cache, eZDebug logs the error into a log file that does not
 * exist yet, and its first write asks eZINI::instance() (site.ini) for the file permissions. kracker.org kept a
 * patched copy of ezini.php for it. No database; the INI cache and the debug log go to a directory of the test's
 * own below var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZINIInstanceReentryTest extends PHPUnit\Framework\TestCase
{
    const DEBUG_KEYS = array( 'eZDebugGlobalInstance', 'eZDebugEnabled', 'eZDebugLogOnly', 'eZDebugAlwaysLog', 'eZDebugLogFileEnabled' );

    private $base;
    private $savedCacheDir;
    private $savedCache;
    private $savedDebug = array();

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        $this->base = 'var/tmp/ezini_reentry_' . uniqid( '', true );
        mkdir( $this->base . '/log', 0700, true );
        // the INI cache "directory" is a file: the cache cannot be written, which eZDebug logs as an error
        file_put_contents( $this->base . '/not-a-directory', '' );
        $this->savedCacheDir = array_key_exists( 'eZINI_CONFIG_CACHE_DIR', $GLOBALS ) ? array( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] ) : null;
        $GLOBALS['eZINI_CONFIG_CACHE_DIR'] = getcwd() . '/' . $this->base . '/not-a-directory/ini/';
        $this->savedCache = eZINI::isCacheEnabled();
        eZINI::setIsCacheEnabled( true );
        foreach ( self::DEBUG_KEYS as $key )
            $this->savedDebug[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        unset( $GLOBALS['eZDebugAlwaysLog'], $GLOBALS['eZDebugLogFileEnabled'] );
        $debug = new eZDebug();
        foreach ( $debug->LogFiles as $level => $file )
            $debug->LogFiles[$level] = array( $this->base . '/log/', $file[1] );
        $GLOBALS['eZDebugGlobalInstance'] = $debug;
        $GLOBALS['eZDebugEnabled'] = true;
        $GLOBALS['eZDebugLogOnly'] = false;
        eZINI::resetInstance( 'site.ini' );
    }

    protected function tearDown(): void
    {
        eZINI::resetInstance( 'site.ini' );
        eZINI::setIsCacheEnabled( $this->savedCache );
        if ( $this->savedCacheDir === null )
            unset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] );
        else
            $GLOBALS['eZINI_CONFIG_CACHE_DIR'] = $this->savedCacheDir[0];
        foreach ( $this->savedDebug as $key => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $saved[0];
        }
        foreach ( (array) glob( $this->base . '/log/*' ) as $f )
            unlink( (string) $f );
        rmdir( $this->base . '/log' );
        unlink( $this->base . '/not-a-directory' );
        rmdir( $this->base );
    }

    public function testBuildingSiteIniWhileItsErrorIsLoggedEndsAndSharesTheOuterInstance()
    {
        $ini = eZINI::instance( 'site.ini' );
        $this->assertNotEmpty( $ini->variable( 'FileSettings', 'LogFilePermissions' ) );
        $this->assertSame( $ini, eZINI::instance( 'site.ini' ), 'the shared instance is the one built by the outer call' );
        $log = implode( '', array_map( 'file_get_contents', (array) glob( $this->base . '/log/*' ) ) );
        $this->assertStringContainsString( "Couldn't create cache", $log, 'the cycle was started: the error was logged into a new log file' );
    }
}
