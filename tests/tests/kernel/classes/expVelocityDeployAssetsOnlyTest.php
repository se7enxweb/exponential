<?php
/**
 * exp:velocity deploy --assets-only (expVelocityDeploy::assetsOnlySteps()): the packed files without the caches that
 * follow them, the template-block cache, and an edge purge of the changed design files by address -- no autoloads,
 * no INI or template caches, no PHP-FPM or Velocity restart, no content, exphttpcache or response cache clear, never
 * a purge of the whole site.
 *
 *  AO-01 - the steps are the three of --assets-only, in order, and nothing else
 *  AO-02 - the packer step asks ezcache.php for --no-following
 *  AO-03 - assetPurgeURIs(): design files of the asset types only, as /<path>, each once; packed files, templates
 *          and anything outside a design directory are never listed
 *  AO-04 - the edge step is a SKIP without a record of an earlier deploy (what changed is not known)
 *  AO-05 - a dry run does nothing and reports the reduced list; a pass writes the last-assets record, not last
 *  AO-06 - eZCache::withFollowingIDs() still brings the followers for a plain --clear-id
 *
 * No server and no database: the deploy runs in a scratch root under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A deploy whose root is a scratch directory */
class expVelocityDeployAssetsOnlyTestDeploy extends expVelocityDeploy
{
    public function setRoot( $root )
    {
        $this->root = $root;
    }
}

class expVelocityDeployAssetsOnlyTest extends ezpTestCase
{
    /** @var string */
    private $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = eZSys::rootDir() . '/var/tmp/velocity-deploy-assets-only-test-' . getmypid();
        @mkdir( $this->dir, 0775, true );
    }

    public function tearDown(): void
    {
        $remove = function ( $path ) use ( &$remove ) {
            if ( is_dir( $path ) && !is_link( $path ) )
            {
                foreach ( (array)scandir( $path ) as $entry )
                    if ( $entry !== '.' && $entry !== '..' )
                        $remove( $path . '/' . $entry );
                @rmdir( $path );
            }
            else
                @unlink( $path );
        };
        $remove( $this->dir );
        parent::tearDown();
    }

    private function deploy( array $options = array() )
    {
        $velocity = ( new ReflectionClass( 'expVelocity' ) )->newInstanceWithoutConstructor();
        $deploy = new expVelocityDeployAssetsOnlyTestDeploy( $velocity, $options + array( 'assets-only' => true, 'purge-host' => 'example.test' ) );
        $deploy->setRoot( $this->dir );
        return $deploy;
    }

    public function testOnlyTheAssetSteps()
    {
        $ids = array_column( $this->deploy()->steps(), 'id' );
        $this->assertSame( array( 'cache-ezjscore-packer', 'cache-template-block', 'edge-purge' ), $ids );
        foreach ( array( 'autoload-extensions', 'ini', 'cache-content', 'cache-exphttpcache', 'velocity-cache', 'fpm', 'velocity' ) as $absent )
            $this->assertNotContains( $absent, $ids );
    }

    public function testPackerStepKeepsTheFollowers()
    {
        $steps = $this->deploy()->steps();
        $this->assertStringContainsString( '--clear-id=ezjscore-packer', $steps[0]['command'] );
        $this->assertStringContainsString( '--no-following', $steps[0]['command'] );
        $this->assertStringContainsString( '--clear-id=template-block', $steps[1]['command'] );
    }

    public function testAssetPurgeURIs()
    {
        $this->assertSame(
            array( '/design/site/stylesheets/a.css', '/extension/theme/design/x/images/logo%20big.png', '/design/site/fonts/f.woff2' ),
            expVelocityDeploy::assetPurgeURIs( array(
                'design/site/stylesheets/a.css',
                'extension/theme/design/x/images/logo big.png',
                'design/site/templates/pagelayout.tpl',
                'design/site/fonts/f.woff2',
                '/design/site/stylesheets/a.css',
                'var/site/cache/public/stylesheets/0123_abcd_all.css',
                'settings/site.ini',
                'extension/theme/settings/design.ini.append.php',
                'design/site/javascript/run.php',
            ) ) );
        $this->assertSame( array(), expVelocityDeploy::assetPurgeURIs( array() ) );
    }

    public function testEdgeStepNeedsARecord()
    {
        $steps = $this->deploy()->steps();
        // without xsh on the server it is a SKIP too; either way nothing is purged
        $this->assertNotSame( '', $steps[2]['skip'] );
        if ( $this->deploy()->xshBinary() !== '' )
            $this->assertStringContainsString( 'no record of an earlier deploy', $steps[2]['skip'] );
    }

    public function testNothingChangedIsASkip()
    {
        $deploy = $this->deploy();
        if ( $deploy->xshBinary() === '' )
            $this->markTestSkipped( 'no xsh on this server' );
        $deploy->markers()->write( 'last', array( 'started' => time() + 60 ) );
        @mkdir( $this->dir . '/design/site/stylesheets', 0775, true );
        file_put_contents( $this->dir . '/design/site/stylesheets/a.css', 'a{}' );
        $steps = $deploy->steps();
        $this->assertStringStartsWith( 'nothing to purge', $steps[2]['skip'] );
    }

    public function testDryRunWritesNoRecord()
    {
        $deploy = $this->deploy( array( 'dry-run' => true ) );
        $result = $deploy->run();
        $this->assertTrue( $result['ok'] );
        $this->assertCount( 3, $result['steps'] );
        $this->assertSame( 'DRY', $result['steps'][0]['status'] );
        $this->assertNull( $deploy->markers()->read( 'last' ) );
        $this->assertNull( $deploy->markers()->read( 'last-assets' ) );
    }

    public function testAssetsSinceTakesTheLaterRecord()
    {
        $deploy = $this->deploy();
        $this->assertNull( $deploy->assetsSince() );
        $deploy->markers()->write( 'last', array( 'started' => 1700000000 ) );
        $this->assertSame( 1700000000, $deploy->assetsSince() );
        $deploy->markers()->write( 'last-assets', array( 'started' => 1700000500 ) );
        $this->assertSame( 1700000500, $deploy->assetsSince() );
    }

    public function testPlainClearIdStillBringsTheFollowers()
    {
        $this->assertSame( array( 'ezjscore-packer', 'content', 'exphttpcache', 'template-block' ),
                           eZCache::withFollowingIDs( 'ezjscore-packer' ) );
    }
}
