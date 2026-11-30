<?php
/**
 * File containing the eZCacheHelperFailureReportTest class.
 *
 * The cache helper of the command line names every cache it could not clear and does not count it as cleared.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZCacheHelperFailureReportTest extends ezpTestCase
{
    private $refused;
    private $removable;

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
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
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

    public function testFailedItemIsReportedAndNotCountedAsCleared()
    {
        $cli = new eZCacheHelperRecordingCLIForTest();
        $helper = new eZCacheHelper( $cli, eZScript::instance( array( 'use-session' => false ) ) );
        $refused = $this->item( 'refused', 'clearRefused', $this->refused );
        $removable = $this->item( 'removable', 'clearRemovable', $this->removable );
        ob_start();
        $helper->clearItems( array( $refused, $removable ), 'test' );
        ob_end_clean();

        $failed = $helper->failedItems();
        $this->assertCount( 1, $failed );
        $this->assertSame( 'refused', $failed[0]['id'] );
        $this->assertSame( array( $this->refused ), $failed[0]['paths'] );
        $cleared = array_map( function ( $i ) { return $i['id']; }, $helper->clearedItems() );
        $this->assertSame( array( 'removable' ), $cleared );

        $this->assertSame( array(), $cli->errors );
        $this->assertSame( 1, $helper->reportFailures() );
        $this->assertCount( 1, $cli->errors );
        $this->assertStringContainsString( 'Could not clear', $cli->errors[0] );
        $this->assertStringContainsString( $this->refused, $cli->errors[0] );
    }
}

/**
 * An eZCLI that keeps its error lines instead of writing them to the standard error stream.
 */
class eZCacheHelperRecordingCLIForTest extends eZCLI
{
    public $errors = array();

    function error( $string = false, $addEOL = true )
    {
        $this->errors[] = (string)$string;
    }
}
