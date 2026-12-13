<?php
/**
 * exp:solr picks its mode from [SolrSettings] and the ezfind extension's bundled Solr. No database: the pure
 * functions of kernel/private/classes/commands/solr.php are called with throwaway directories.
 *
 *  SM-01 - Url set: remote, whatever BinaryPath says
 *  SM-02 - BinaryPath naming bin/solr, or a Solr directory holding it: local (the control script)
 *  SM-03 - BinaryPath naming start.jar, or a directory holding one: bundled (Jetty start.jar)
 *  SM-04 - both empty, ezfind's java/start.jar present: bundled, from the ezfind directory
 *  SM-05 - nothing to talk to or start: none, never configured; Enabled=false is never configured
 *  SM-06 - the Jetty command lines carry port, stop port and key, Solr home, pid and log file
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/solr.php';

class expSolrCommandModeTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/exp-solr-mode-' . getmypid() . '-' . mt_rand();
        mkdir( $this->dir . '/solr9/bin', 0777, true );
        touch( $this->dir . '/solr9/bin/solr' );
        mkdir( $this->dir . '/ezfind/java/solr', 0777, true );
        touch( $this->dir . '/ezfind/java/start.jar' );
        mkdir( $this->dir . '/empty', 0777, true );
    }

    protected function tearDown(): void
    {
        foreach ( array( 'solr9/bin/solr', 'ezfind/java/start.jar' ) as $f )
            @unlink( $this->dir . '/' . $f );
        foreach ( array( 'solr9/bin', 'solr9', 'ezfind/java/solr', 'ezfind/java', 'ezfind', 'empty', '' ) as $d )
            @rmdir( $this->dir . '/' . $d );
    }

    public function testUrlMeansRemote()
    {
        $r = solrResolveMode( true, 'http://solr.example:8983', $this->dir . '/solr9/bin/solr', $this->dir . '/ezfind/java' );
        $this->assertSame( 'remote', $r['mode'] );
        $this->assertTrue( $r['configured'] );
    }

    public function testBinSolrMeansLocal()
    {
        $r = solrResolveMode( true, '', $this->dir . '/solr9/bin/solr', $this->dir . '/ezfind/java' );
        $this->assertSame( 'local', $r['mode'] );
        $this->assertSame( $this->dir . '/solr9/bin/solr', $r['launcher']['path'] );

        $r = solrResolveMode( true, '', $this->dir . '/solr9/', '' );
        $this->assertSame( 'local', $r['mode'] );
        $this->assertSame( $this->dir . '/solr9/bin/solr', $r['launcher']['path'] );
    }

    public function testStartJarMeansBundled()
    {
        $r = solrResolveMode( true, '', $this->dir . '/ezfind/java/start.jar', '' );
        $this->assertSame( 'bundled', $r['mode'] );
        $this->assertSame( $this->dir . '/ezfind/java', $r['launcher']['home'] );
        $this->assertSame( 'BinaryPath', $r['launcher']['source'] );

        $r = solrResolveMode( true, '', $this->dir . '/ezfind/java', '' );
        $this->assertSame( 'bundled', $r['mode'] );
        $this->assertSame( $this->dir . '/ezfind/java/start.jar', $r['launcher']['path'] );
    }

    public function testEmptySettingsUseTheEzfindBundledSolr()
    {
        $r = solrResolveMode( true, '', '', $this->dir . '/ezfind/java' );
        $this->assertSame( 'bundled', $r['mode'] );
        $this->assertSame( 'ezfind', $r['launcher']['source'] );
        $this->assertSame( $this->dir . '/ezfind/java/start.jar', $r['launcher']['path'] );
    }

    public function testNothingToRunIsNotConfigured()
    {
        $r = solrResolveMode( true, '', '', $this->dir . '/empty' );
        $this->assertSame( 'none', $r['mode'] );
        $this->assertFalse( $r['configured'] );

        $r = solrResolveMode( true, '', $this->dir . '/empty', '' );
        $this->assertSame( 'none', $r['mode'] );

        $r = solrResolveMode( false, 'http://solr.example:8983', '', '' );
        $this->assertSame( 'remote', $r['mode'] );
        $this->assertFalse( $r['configured'], 'Enabled=false is never configured' );
    }

    public function testJettyCommandLines()
    {
        $launcher = solrLauncher( '', $this->dir . '/ezfind/java' );
        $c = solrJettyCommands( $launcher, array(
            'java' => '/usr/bin/java', 'host' => '127.0.0.1', 'port' => 8983, 'stopPort' => 8079, 'stopKey' => 'k1',
            'solrHome' => $this->dir . '/ezfind/java/solr', 'pidFile' => '/run/solr.pid', 'logFile' => '/log/solr.log' ) );
        $this->assertStringStartsWith( "cd '" . $this->dir . "/ezfind/java' && nohup '/usr/bin/java'", $c['start'] );
        foreach ( array( '-Djetty.port=8983', '-DSTOP.PORT=8079', "-DSTOP.KEY='k1'",
                         "-Dsolr.solr.home='" . $this->dir . "/ezfind/java/solr'", "-jar 'start.jar'",
                         ">> '/log/solr.log' 2>&1", "echo $! > '/run/solr.pid'" ) as $part )
            $this->assertStringContainsString( $part, $c['start'] );
        $this->assertStringEndsWith( "-DSTOP.PORT=8079 -DSTOP.KEY='k1' -jar 'start.jar' --stop", $c['stop'] );
    }
}
