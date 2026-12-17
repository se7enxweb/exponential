<?php
/**
 * expHelpContentRepository::stamp() is kept for a short time in a web process, so that every help page does not read
 * the stamp of the whole help subtree again (two queries over every help object). No database: the reading is
 * replaced by a counter.
 *
 *  SC-01  a web process reads the stamp once within StampCacheSeconds and again after it
 *  SC-02  a command (0 seconds) reads it every time
 *  SC-03  an unreadable stamp ('') is never kept
 *  SC-04  another help root (node or path) has its own entry; resetInstance() forgets every entry
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/help/expHelpContentStampCacheTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

if ( !class_exists( 'expHelpContentRepository' ) )
    require_once dirname( __DIR__, 5 ) . '/kernel/classes/help/content/exphelpcontentrepository.php';

class expHelpContentStampCacheTestRepository extends expHelpContentRepository
{
    /** @var int */
    public static $seconds = 30;
    /** @var int */
    public static $reads = 0;
    /** @var string */
    public static $value = 'stamp-a';

    protected static function stampCacheSeconds()
    {
        return self::$seconds;
    }

    protected static function readStamp( eZContentObjectTreeNode $root )
    {
        self::$reads++;
        return self::$value;
    }

    /**
     * Moves the expiry of every kept stamp into the past, as if the seconds had passed
     */
    public static function expireMemo()
    {
        foreach ( self::$stampMemo as $key => $entry )
            self::$stampMemo[$key][0] = 0;
    }
}

class expHelpContentStampCacheTest extends PHPUnit\Framework\TestCase
{
    protected function setUp(): void
    {
        expHelpContentStampCacheTestRepository::resetInstance();
        expHelpContentStampCacheTestRepository::$seconds = 30;
        expHelpContentStampCacheTestRepository::$reads = 0;
        expHelpContentStampCacheTestRepository::$value = 'stamp-a';
    }

    protected function tearDown(): void
    {
        expHelpContentStampCacheTestRepository::resetInstance();
    }

    private static function root( $nodeId = 77, $path = '/1/43/77/' )
    {
        return new eZContentObjectTreeNode( array( 'node_id' => $nodeId, 'path_string' => $path ) );
    }

    public function testWebProcessReadsOnceWithinTheSeconds()
    {
        $root = self::root();
        $this->assertSame( 'stamp-a', expHelpContentStampCacheTestRepository::stamp( $root ) );
        expHelpContentStampCacheTestRepository::$value = 'stamp-b';
        $this->assertSame( 'stamp-a', expHelpContentStampCacheTestRepository::stamp( $root ) );
        $this->assertSame( 1, expHelpContentStampCacheTestRepository::$reads );
        expHelpContentStampCacheTestRepository::expireMemo();
        $this->assertSame( 'stamp-b', expHelpContentStampCacheTestRepository::stamp( $root ) );
        $this->assertSame( 2, expHelpContentStampCacheTestRepository::$reads );
    }

    public function testCommandReadsEveryTime()
    {
        expHelpContentStampCacheTestRepository::$seconds = 0;
        $root = self::root();
        expHelpContentStampCacheTestRepository::stamp( $root );
        expHelpContentStampCacheTestRepository::$value = 'stamp-b';
        $this->assertSame( 'stamp-b', expHelpContentStampCacheTestRepository::stamp( $root ) );
        $this->assertSame( 2, expHelpContentStampCacheTestRepository::$reads );
    }

    public function testUnreadableStampIsNotKept()
    {
        expHelpContentStampCacheTestRepository::$value = '';
        $root = self::root();
        $this->assertSame( '', expHelpContentStampCacheTestRepository::stamp( $root ) );
        expHelpContentStampCacheTestRepository::$value = 'stamp-a';
        $this->assertSame( 'stamp-a', expHelpContentStampCacheTestRepository::stamp( $root ) );
        $this->assertSame( 2, expHelpContentStampCacheTestRepository::$reads );
    }

    public function testEachRootHasItsOwnEntryAndResetForgetsThem()
    {
        expHelpContentStampCacheTestRepository::stamp( self::root() );
        expHelpContentStampCacheTestRepository::stamp( self::root( 78, '/1/43/78/' ) );
        $this->assertSame( 2, expHelpContentStampCacheTestRepository::$reads );
        expHelpContentStampCacheTestRepository::stamp( self::root() );
        $this->assertSame( 2, expHelpContentStampCacheTestRepository::$reads );
        expHelpContentStampCacheTestRepository::resetInstance();
        expHelpContentStampCacheTestRepository::stamp( self::root() );
        $this->assertSame( 3, expHelpContentStampCacheTestRepository::$reads );
    }
}
