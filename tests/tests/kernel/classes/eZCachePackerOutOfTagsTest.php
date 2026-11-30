<?php
/**
 * The packed scripts and style sheets (cache id ezjscore-packer) are never cleared by a tag.
 *
 * On a DFS cluster the packed files are on the storage every node shares while each node caches its own pages, which
 * name them. A clear by the tag template on one node removed them for every node, and the pages the other nodes had
 * cached linked to style sheets that answered 404 (2026-11-30). The packer is cleared only by its id or with every
 * cache, and a clear by its id clears the caches whose pages name its files right after it.
 *
 *  PT-01 - fetchByTag() leaves the packer out, even when its item still carries the tags content and template
 *  PT-02 - fetchTagList() does not take the packer's tags
 *  PT-03 - clearByTag() does not clear the packer; the other caches of the tag are cleared
 *  PT-04 - clearByID( ezjscore-packer ) clears content, exphttpcache and template-block right after it
 *  PT-05 - withFollowingIDs(): order, a follower asked before the packer is moved behind it, other ids unchanged
 *  PT-06 - the cache list read from the settings gives the packer no tags, and a tag clear never selects it
 *  PT-07 - expCacheManager: by tag the packer is left out, by id it brings its followers
 *  PT-08 - Setup > Cache: the Templates group's button leaves the packer out; its own clear names its followers
 *
 * No database. The caches are stand-ins that record their clear.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/eZCachePackerOutOfTagsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZCachePackerOutOfTagsTest extends ezpTestCase
{
    /** @var array ids in the order their stand-in was cleared */
    public static $cleared = array();

    public static function recordClear( array $cacheItem )
    {
        self::$cleared[] = $cacheItem['id'];
    }

    /** The first clear registers the kernel's shutdown and exception handlers (eZExecution): once, here */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        eZCache::clearByTag( 'no-such-tag-packer-test', array() );
    }

    public function setUp(): void
    {
        parent::setUp();
        self::$cleared = array();
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        self::resetCacheList();
        parent::tearDown();
    }

    private static function resetCacheList()
    {
        $property = new ReflectionProperty( 'eZCache', 'cacheList' );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        $property->setValue( null, null );
    }

    /** A cache list of stand-ins: the packer still with its old tags, as an older settings override could give it */
    private static function standIns()
    {
        $list = array();
        foreach ( array( 'content' => array( 'content' ), 'exphttpcache' => array( 'content' ),
                         'template' => array( 'template' ), 'template-block' => array( 'template', 'content' ),
                         'ezjscore-packer' => array( 'content', 'template' ), 'ini' => array( 'ini' ) ) as $id => $tags )
        {
            $list[] = array( 'name' => $id, 'id' => $id, 'tag' => $tags, 'enabled' => true, 'path' => false,
                             'is-clustered' => false, 'function' => array( __CLASS__, 'recordClear' ) );
        }
        return $list;
    }

    private static function ids( array $items )
    {
        $ids = array();
        foreach ( $items as $item )
            $ids[] = $item['id'];
        return $ids;
    }

    /** PT-01 */
    public function testFetchByTagLeavesThePackerOut()
    {
        $list = self::standIns();
        $this->assertSame( array( 'template', 'template-block' ), self::ids( eZCache::fetchByTag( 'template', $list ) ) );
        $this->assertSame( array( 'content', 'exphttpcache', 'template-block' ), self::ids( eZCache::fetchByTag( 'content', $list ) ) );
        $this->assertNotContains( 'ezjscore-packer', self::ids( eZCache::fetchByTag( 'template,content', $list ) ) );
        $this->assertTrue( eZCache::isExplicitOnly( 'ezjscore-packer' ) );
        $this->assertTrue( eZCache::isExplicitOnly( array( 'id' => 'ezjscore-packer' ) ) );
        $this->assertFalse( eZCache::isExplicitOnly( 'template' ) );
    }

    /** PT-02 */
    public function testFetchTagListIgnoresThePackersTags()
    {
        $list = array( array( 'id' => 'ezjscore-packer', 'tag' => array( 'packer-only' ) ),
                       array( 'id' => 'template', 'tag' => array( 'template' ) ) );
        $this->assertSame( array( 'template' ), array_values( eZCache::fetchTagList( $list ) ) );
    }

    /** PT-03 */
    public function testClearByTagDoesNotClearThePacker()
    {
        eZCache::clearByTag( 'template', self::standIns() );
        $this->assertSame( array( 'template', 'template-block' ), self::$cleared );
        self::$cleared = array();
        eZCache::clearByTag( 'content', self::standIns() );
        $this->assertNotContains( 'ezjscore-packer', self::$cleared );
        $this->assertContains( 'content', self::$cleared );
    }

    /** PT-04 */
    public function testClearByIDOfThePackerClearsThePageCachesRightAfterIt()
    {
        eZCache::clearByID( 'ezjscore-packer', self::standIns() );
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ), self::$cleared );
        self::$cleared = array();
        eZCache::clearByID( array( 'content', 'ezjscore-packer', 'ini' ), self::standIns() );
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block', 'ini' ), self::$cleared,
                           'content asked before the packer is cleared after it, once' );
        self::$cleared = array();
        eZCache::clearByID( array( 'template' ), self::standIns() );
        $this->assertSame( array( 'template' ), self::$cleared, 'another id brings nothing with it' );
    }

    /** PT-05 */
    public function testWithFollowingIDs()
    {
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ), eZCache::withFollowingIDs( 'ezjscore-packer' ) );
        $this->assertSame( array( 'ini', 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ),
                           eZCache::withFollowingIDs( 'ini,template-block, ezjscore-packer' ) );
        $this->assertSame( array( 'template', 'content' ), eZCache::withFollowingIDs( array( 'template', 'content', 'template' ) ) );
        $this->assertSame( array(), eZCache::withFollowingIDs( '' ) );
    }

    /** PT-06 */
    public function testTheCacheListGivesThePackerNoTags()
    {
        // the settings of extension/ezjscore/settings/site.ini.append.php before 2026-11-30, as an override may
        // still give them
        $ini = eZINI::instance();
        $items = $ini->hasVariable( 'Cache', 'CacheItems' ) ? (array)$ini->variable( 'Cache', 'CacheItems' ) : array();
        if ( !in_array( 'ezjscore', $items, true ) )
            $items[] = 'ezjscore';
        ezpINIHelper::setINISetting( 'site.ini', 'Cache', 'CacheItems', $items );
        foreach ( array( 'name' => 'eZJSCore Public Packer cache', 'id' => 'ezjscore-packer', 'tags' => array( 'content', 'template' ),
                         'path' => 'public', 'isClustered' => 'true', 'class' => 'ezjscCacheManager' ) as $name => $value )
            ezpINIHelper::setINISetting( 'site.ini', 'Cache_ezjscore', $name, $value );
        self::resetCacheList();

        $list = eZCache::fetchList();
        $packer = eZCache::fetchByID( 'ezjscore-packer', $list );
        $this->assertNotFalse( $packer );
        $this->assertSame( array(), $packer['tag'] );
        foreach ( array( 'template', 'content', 'template,content' ) as $tag )
            $this->assertNotContains( 'ezjscore-packer', self::ids( eZCache::fetchByTag( $tag, $list ) ), $tag );
        $this->assertSame( 'ezjscore-packer', eZCache::fetchByID( 'ezjscore-packer', $list )['id'], 'still cleared by its id' );
    }

    /** PT-07 */
    public function testCacheManagerSelections()
    {
        $manager = new expCacheManager();
        $property = new ReflectionProperty( 'expCacheManager', 'cacheList' );
        if ( PHP_VERSION_ID < 80100 )
            $property->setAccessible( true );
        $property->setValue( $manager, self::standIns() );

        list( $items, $unknown ) = $manager->selectItems( 'tag', array( 'template' ) );
        $this->assertSame( array(), $unknown );
        $this->assertSame( array( 'template', 'template-block' ), self::ids( $items ) );

        list( $items, $unknown ) = $manager->selectItems( 'id', array( 'ezjscore-packer' ) );
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ), self::ids( $items ) );

        $this->assertNotContains( 'ezjscore-packer', $manager->tagMap()['template'] );
        $this->assertNotContains( 'ezjscore-packer', $manager->tagMap()['content'] );

        $r = $manager->clear( 'tag', array( 'template', 'content' ) );
        $this->assertTrue( $r['ok'] );
        $this->assertNotContains( 'ezjscore-packer', self::$cleared );
        self::$cleared = array();
        $r = $manager->clear( 'id', array( 'ezjscore-packer' ) );
        $this->assertTrue( $r['ok'] );
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ), self::$cleared );
    }

    /** PT-08 */
    public function testCatalogueGroupLeavesThePackerOut()
    {
        $described = array();
        foreach ( array( 'template' => array( 'template' ), 'template-block' => array( 'template' ), 'ezjscore-packer' => array(),
                         'content' => array( 'content' ), 'exphttpcache' => array( 'content' ) ) as $id => $tags )
            $described[] = array( 'id' => $id, 'name' => $id, 'tags' => $tags, 'enabled' => true, 'how' => '', 'path' => null, 'exists' => false );
        $catalogue = new expCacheCatalogue( $described );

        $this->assertSame( array( 'template', 'template-block' ), $catalogue->ids( 'templates' ) );
        $this->assertContains( 'ezjscore-packer', $catalogue->ids( 'all' ) );
        $groups = $catalogue->groups();
        $this->assertSame( array( 'template', 'template-block' ), $groups['templates']['ids'] );
        $this->assertSame( 3, $groups['templates']['count'], 'the packer is still listed in its group' );

        $consequences = $catalogue->consequences( array( 'ezjscore-packer' ) );
        $this->assertSame( array( 'template-block', 'ezjscore-packer', 'content', 'exphttpcache' ), $consequences['ids'],
                           'the caches cleared with it are named, in the catalogue order' );
        $this->assertStringContainsString( '--clear-id=ezjscore-packer ', $consequences['command'] );
    }
}
