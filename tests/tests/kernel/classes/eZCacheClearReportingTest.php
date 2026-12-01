<?php
/**
 * File containing the eZCacheClearReportingTest class.
 *
 * A cache clear counts a cache as cleared only when it is gone afterwards, and names the ones it could not clear.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZCacheClearReportingTest extends ezpTestCase
{
    /**
     * The first clear of several caches registers the kernel's shutdown and exception handlers (eZExecution);
     * done once here so no test is reported for adding them.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        eZCache::clearByID( array( 'none' ), array( array( 'id' => 'none', 'name' => 'None', 'tag' => array(), 'path' => 'none',
                                                             'function' => array( __CLASS__, 'returnNothing' ) ) ) );
    }

    private $refused;
    private $removable;
    private $iniGlobalBefore;
    private $iniGlobalWasSet;
    private $iniProbeRoot;

    public function setUp(): void
    {
        parent::setUp();
        $suffix = getmypid() . '-' . mt_rand();
        $this->refused = sys_get_temp_dir() . '/clear-reporting-' . $suffix;
        $this->removable = eZSys::rootDir() . '/var/tmp/clear-reporting-' . $suffix;
        foreach ( array( $this->refused, $this->removable ) as $dir )
        {
            mkdir( $dir, 0777, true );
            file_put_contents( $dir . '/file.txt', 'x' );
        }
        // A directory outside the allowed deletion directories is refused, whoever runs the test.
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'RenameBeforeDelete', 'disabled' );
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'AllowedDeletionDirs', array() );
        $this->iniGlobalWasSet = isset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] );
        $this->iniGlobalBefore = $this->iniGlobalWasSet ? $GLOBALS['eZINI_CONFIG_CACHE_DIR'] : null;
        $this->iniProbeRoot = eZSys::rootDir() . '/var/tmp/clear-reporting-ini-' . $suffix;
        // The site's cache directory is a private one, so no test touches the real <cache dir>/ini.
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'VarDir', 'var/tmp/clear-reporting-ini-' . $suffix . '/var' );
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'CacheVarDir', '' );
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        unset( $GLOBALS['eZSiteAccessINICacheDir'], $GLOBALS['eZSiteAccessINICacheDirBefore'] );
        if ( $this->iniGlobalWasSet )
            $GLOBALS['eZINI_CONFIG_CACHE_DIR'] = $this->iniGlobalBefore;
        else
            unset( $GLOBALS['eZINI_CONFIG_CACHE_DIR'] );
        if ( is_dir( $this->iniProbeRoot ) )
            eZDir::recursiveDelete( $this->iniProbeRoot );
        foreach ( array( $this->refused, $this->removable ) as $dir )
        {
            if ( is_dir( $dir ) )
            {
                @unlink( $dir . '/file.txt' );
                @rmdir( $dir );
            }
        }
        parent::tearDown();
    }

    public static function clearRefused( $item )
    {
        eZCache::removeDirectory( $item['test-dir'] );
    }

    public static function clearRemovable( $item )
    {
        eZCache::removeDirectory( $item['test-dir'] );
    }

    private function item( $id, $function, $dir )
    {
        return array( 'name' => 'Test ' . $id, 'id' => $id, 'tag' => array( 'test' ), 'path' => 'test-' . $id,
                      'function' => array( __CLASS__, $function ), 'test-dir' => $dir );
    }

    public function testRefusedDirectoryIsAFailure()
    {
        $this->assertFalse( eZCache::removeDirectory( $this->refused ) );
        $this->assertDirectoryExists( $this->refused );
    }

    public function testMissingDirectoryIsASuccess()
    {
        $this->assertTrue( eZCache::removeDirectory( $this->removable . '/missing' ) );
    }

    public function testRemovableDirectoryIsASuccess()
    {
        $this->assertTrue( eZCache::removeDirectory( $this->removable ) );
        $this->assertDirectoryDoesNotExist( $this->removable );
    }

    public function testClearItemReturnsFalseAndNamesThePath()
    {
        $this->assertFalse( eZCache::clearItem( $this->item( 'refused', 'clearRefused', $this->refused ) ) );
        $this->assertSame( array( $this->refused ), eZCache::lastFailedPaths() );
        $this->assertTrue( eZCache::clearItem( $this->item( 'removable', 'clearRemovable', $this->removable ) ) );
        $this->assertSame( array(), eZCache::lastFailedPaths() );
    }

    public function testClearByIDClearsTheOthers()
    {
        $list = array( $this->item( 'refused', 'clearRefused', $this->refused ),
                       $this->item( 'removable', 'clearRemovable', $this->removable ) );
        $this->assertFalse( eZCache::clearByID( array( 'refused', 'removable' ), $list ) );
        $this->assertDirectoryDoesNotExist( $this->removable );
        $this->assertDirectoryExists( $this->refused );
        $this->assertSame( array( $this->refused ), eZCache::lastRunFailedPaths() );
        $this->assertSame( array(), eZCache::lastFailedPaths() );
    }

    public function testFunctionReturningNullIsASuccess()
    {
        $item = array( 'name' => 'Null', 'id' => 'null', 'tag' => array( 'test' ), 'path' => 'test-null',
                       'function' => array( __CLASS__, 'returnNothing' ) );
        $this->assertTrue( eZCache::clearItem( $item ) );
    }

    private function probe( $dir )
    {
        mkdir( $dir, 0777, true );
        file_put_contents( $dir . '/probe.php', '<?php return 1;' );
        return $dir . '/probe.php';
    }

    public function testIniIdClearsTheGlobalINICache()
    {
        $GLOBALS['eZINI_CONFIG_CACHE_DIR'] = $this->iniProbeRoot . '/ini/';
        $file = $this->probe( $this->iniProbeRoot . '/ini' );
        $siteFile = $this->probe( eZSys::rootDir() . '/' . eZSys::cacheDirectory() . '/ini' );
        $this->assertTrue( eZCache::clearByID( 'ini' ) );
        $this->assertFileDoesNotExist( $file );
        $this->assertFileDoesNotExist( $siteFile );
    }

    public function testIniIdClearsOnlyTheSiteINICache()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'INICacheDir', 'site' );
        $this->assertNotFalse( eZSiteAccess::updateINICacheDirectory( eZINI::instance() ) );
        $siteFile = $this->probe( eZSys::rootDir() . '/' . eZSys::cacheDirectory() . '/ini' );
        $sharedFile = $this->probe( $this->iniProbeRoot . '/shared' );
        $this->assertTrue( eZCache::clearByID( 'ini' ) );
        $this->assertFileDoesNotExist( $siteFile );
        $this->assertFileExists( $sharedFile );
    }

    public static function returnNothing( $item )
    {
    }
}
