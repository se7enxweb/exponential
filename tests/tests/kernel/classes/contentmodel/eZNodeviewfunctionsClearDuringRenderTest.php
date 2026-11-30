<?php
/**
 * A node view that was rendered while the view cache was cleared is returned but not stored: a clear of the node,
 * a clear of the whole view cache (both raise content-view-cache-sequence) and nothing at all, plus a stamp that
 * has nothing to do with views. The clear is made by a content/pre_rendering listener, after the generator has
 * started and before the template runs.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expContentModelLiveTestCase.php';

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZNodeviewfunctionsClearDuringRenderTest extends expContentModelLiveTestCase
{
    private $listenerID;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // The throwaway run directory is the cache directory now; the shared instance may still read the site's file
        eZExpiryHandler::resetForCurrentCacheDirectory();
    }

    protected function tearDown(): void
    {
        if ( $this->listenerID !== null )
        {
            ezpEvent::getInstance()->detach( 'content/pre_rendering', $this->listenerID );
            $this->listenerID = null;
        }
        parent::tearDown();
    }

    private function listen( callable $clear )
    {
        $this->listenerID = ezpEvent::getInstance()->attach( 'content/pre_rendering', $clear );
    }

    private function args( $nodeID )
    {
        $module = eZModule::exists( 'content' );
        $this->assertInstanceOf( 'eZModule', $module );
        return array( 'NodeID' => $nodeID, 'Module' => $module, 'tpl' => eZTemplate::factory(), 'LanguageCode' => false,
                      'ViewMode' => 'line', 'Offset' => 0,
                      'viewParameters' => array( 'offset' => 0, 'year' => false, 'month' => false, 'day' => false ),
                      'collectionAttributes' => false, 'validation' => false );
    }

    private function generate( $nodeID )
    {
        return eZNodeviewfunctions::contentViewGenerate( 'not-written.cache', $this->args( $nodeID ) );
    }

    public function testTheNodeIsClearedWhileItRenders()
    {
        $item = static::folder( static::$root['node'], 'Cleared node' );
        $nodeID = $item['node'];
        $this->listen( function() use ( $nodeID ) { eZContentCache::cleanup( array( $nodeID ) ); } );

        $result = $this->generate( $nodeID );
        $this->assertNotEmpty( $result['content']['content'], 'the rendered view is returned' );
        $this->assertFalse( $result['store'], 'a view rendered across a clear is not stored' );
        $this->assertArrayNotHasKey( 'binarydata', $result );

        $path = eZSys::cacheDirectory() . '/content/clear-during-render-' . uniqid() . '.cache';
        $handler = eZClusterFileHandler::instance( $path );
        $content = $handler->processCache( null, array( 'eZNodeviewfunctions', 'contentViewGenerate' ), null, null, $this->args( $nodeID ) );
        $this->assertNotEmpty( $content['content'] );
        $this->assertFalse( eZClusterFileHandler::instance( $path )->exists(), 'no view cache file afterwards' );
    }

    public function testTheWholeViewCacheIsClearedWhileItRenders()
    {
        $item = static::folder( static::$root['node'], 'Cleared all' );
        $this->listen( function() { eZContentObject::expireAllViewCache(); } );

        $result = $this->generate( $item['node'] );
        $this->assertNotEmpty( $result['content']['content'] );
        $this->assertFalse( $result['store'] );
        $this->assertArrayNotHasKey( 'binarydata', $result );
    }

    public function testAStampOfAnotherCacheDoesNotMatter()
    {
        $item = static::folder( static::$root['node'], 'Other stamp' );
        $this->listen( function() { eZExpiryHandler::increment( 'image-manager-alias-sequence' ); } );

        $result = $this->generate( $item['node'] );
        $this->assertTrue( $result['store'] );
        $this->assertIsString( $result['binarydata'] );
    }

    public function testNoClearStoresTheView()
    {
        $item = static::folder( static::$root['node'], 'No clear' );
        $result = $this->generate( $item['node'] );
        $this->assertTrue( $result['store'] );
        $this->assertIsString( $result['binarydata'] );
    }
}
