<?php
/**
 * eZExpiryHandler with site.ini [FileSettings] ExpiryStorage: the timestamps go to the configured expExpiryStorage
 * instead of expiry.php; stores raise values and never lower them; increment() counts in the store; without the
 * setting expiry.php is used as before. The store here is a static array shared by "instances" (new handler
 * objects), as Valkey is shared by servers. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expExpiryTestMemoryStorage implements expExpiryStorage
{
    public static $data = array();
    public static $raised = array();
    private $scope;

    public function __construct( $scope )
    {
        $this->scope = $scope;
    }

    public function load()
    {
        return isset( self::$data[$this->scope] ) ? self::$data[$this->scope] : array();
    }

    public function raise( array $values )
    {
        self::$raised[] = $values;
        foreach ( $values as $name => $value )
        {
            if ( !isset( self::$data[$this->scope][$name] ) || self::$data[$this->scope][$name] < $value )
                self::$data[$this->scope][$name] = $value;
        }
    }

    public function increment( $name )
    {
        $value = ( isset( self::$data[$this->scope][$name] ) ? (int)self::$data[$this->scope][$name] : 0 ) + 1;
        self::$data[$this->scope][$name] = $value;
        return $value;
    }

    public function values( array $names )
    {
        $values = array();
        foreach ( $names as $name )
            $values[$name] = isset( self::$data[$this->scope][$name] ) ? self::$data[$this->scope][$name] : null;
        return $values;
    }

    public function name()
    {
        return $this->scope;
    }
}

class expExpiryStorageTest extends ezpTestCase
{
    private $previous;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previous = isset( $GLOBALS['eZExpiryHandlerInstance'] ) ? $GLOBALS['eZExpiryHandlerInstance'] : null;
        unset( $GLOBALS['eZExpiryHandlerInstance'] );
        expExpiryTestMemoryStorage::$data = array();
        expExpiryTestMemoryStorage::$raised = array();
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'ExpiryStorage', 'expExpiryTestMemoryStorage' );
    }

    protected function tearDown(): void
    {
        unset( $GLOBALS['eZExpiryHandlerInstance'] );
        ezpINIHelper::restoreINISettings();
        if ( $this->previous !== null )
            $GLOBALS['eZExpiryHandlerInstance'] = $this->previous;
        parent::tearDown();
    }

    public function testTimestampsGoToTheStoreAndNeverDown()
    {
        $scope = eZExpiryHandler::filePath();
        expExpiryTestMemoryStorage::$data[$scope] = array( 'content-view-cache' => 200, 'image-alias' => 50 );

        $handler = eZExpiryHandler::instance();
        $this->assertInstanceOf( 'expExpiryTestMemoryStorage', $handler->Storage );
        $this->assertSame( 200, eZExpiryHandler::getTimestamp( 'content-view-cache' ) );

        $handler->setTimestamp( 'content-view-cache', 100 );
        $handler->setTimestamp( 'user-info-cache', 300 );
        $handler->store();
        $this->assertSame( array( 'content-view-cache' => 200, 'image-alias' => 50, 'user-info-cache' => 300 ),
                           expExpiryTestMemoryStorage::$data[$scope], 'a smaller value never replaces a larger one' );
        $this->assertFalse( $handler->IsModified );
    }

    public function testTwoInstancesKeepBothValues()
    {
        $scope = eZExpiryHandler::filePath();
        $a = new eZExpiryHandler();
        $b = new eZExpiryHandler();
        $a->setTimestamp( 'template-block-cache', 1000 );
        $b->setTimestamp( 'class-identifier-cache', 2000 );
        $a->store();
        $b->store();
        $this->assertSame( 1000, expExpiryTestMemoryStorage::$data[$scope]['template-block-cache'] );
        $this->assertSame( 2000, expExpiryTestMemoryStorage::$data[$scope]['class-identifier-cache'] );
    }

    public function testIncrementCountsInTheStoreAndStoresPendingValues()
    {
        $scope = eZExpiryHandler::filePath();
        eZExpiryHandler::instance()->setTimestamp( 'pending', 7 );
        $this->assertSame( 1, eZExpiryHandler::increment( 'counter' ) );
        $this->assertSame( 2, eZExpiryHandler::increment( 'counter' ) );
        $this->assertSame( 7, expExpiryTestMemoryStorage::$data[$scope]['pending'] );
        $this->assertSame( 2, eZExpiryHandler::getTimestamp( 'counter' ) );
        $this->assertSame( array( 'counter' => 2, 'none' => null ), eZExpiryHandler::currentValues( array( 'counter', 'none' ) ) );
    }

    public function testAWrongClassFallsBackToTheFile()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'ExpiryStorage', 'stdClass' );
        $previous = eZDebug::instance()->setHandleType( eZDebug::HANDLE_NONE );
        try
        {
            $this->assertNull( eZExpiryHandler::createStorage( 'var/x/cache/expiry.php' ) );
        }
        finally
        {
            eZDebug::instance()->setHandleType( $previous );
        }
    }

    public function testWithoutTheSettingThereIsNoStore()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'ExpiryStorage', '' );
        $this->assertNull( eZExpiryHandler::createStorage( 'var/x/cache/expiry.php' ) );
    }
}
