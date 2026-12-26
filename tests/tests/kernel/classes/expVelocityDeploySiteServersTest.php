<?php
/**
 * File containing the expVelocityDeploySiteServersTest class.
 *
 * Which other Velocity servers exp:velocity deploy restarts (expVelocityDeploy::velocitySites(), sitePlan() and the
 * helpers they read with): the running servers whose enabled site file (Debian-style sites-enabled) has a host with
 * this installation as its document root, or a directory of links whose index.php is the installation's, or whose
 * --root is the installation; each systemd service once; never a server of another installation, whatever its name,
 * and never the installation's own server. No server, no systemd and no database: the site files, document roots
 * and the proc entries are scratch files under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class expVelocityDeploySiteServersTest extends ezpTestCase
{
    /** @var string */
    protected $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = eZSys::rootDir() . '/var/tmp/velocity-deploy-sites-test-' . getmypid();
        // the installation, a second host of it (a directory of links into it), and another installation
        @mkdir( $this->dir . '/install', 0775, true );
        file_put_contents( $this->dir . '/install/index.php', "<?php\n" );
        @mkdir( $this->dir . '/other', 0775, true );
        file_put_contents( $this->dir . '/other/index.php', "<?php\n" );
        if ( PHP_OS_FAMILY === 'Windows' )
            return;
        @mkdir( $this->dir . '/edit', 0775, true );
        symlink( '../install/index.php', $this->dir . '/edit/index.php' );
        symlink( 'install', $this->dir . '/install-link' );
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

    /** A Velocity site file: host => root (or the host it is an alias of) */
    private function siteFile( $dir, $site, array $hosts )
    {
        @mkdir( $this->dir . '/' . $dir . '/sites-enabled', 0775, true );
        $value = array();
        foreach ( $hosts as $host => $root )
            $value[$host] = strpos( $root, '/' ) === false ? $root : array( 'root' => $root, 'rewrite' => array() );
        $file = $this->dir . '/' . $dir . '/sites-enabled/' . $site . '.conf';
        file_put_contents( $file, json_encode( array( 'Q' => array( 'webserver' => array( 'hosts' => $value ) ) ),
                                               JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        return $file;
    }

    /** A proc entry of a process: its command line, its parent and the cgroup that names its systemd service */
    private function process( $pid, $ppid, array $args, $service = '' )
    {
        $dir = $this->dir . '/proc/' . $pid;
        @mkdir( $dir, 0775, true );
        file_put_contents( $dir . '/cmdline', implode( "\0", $args ) . "\0" );
        file_put_contents( $dir . '/stat', $pid . ' (php) S ' . $ppid . " 1 1 0\n" );
        file_put_contents( $dir . '/cgroup', '0::/system.slice/' . ( $service !== '' ? $service : 'session-1.scope' ) . "\n" );
    }

    private function server( $pid, $ppid, $config, $root, $pidFile, $port, $service = '' )
    {
        $this->process( $pid, $ppid, array( '/usr/bin/php', '-d', 'memory_limit=1G', '/opt/velocity/sbin/qbixserver.php',
                                            '--distribution=vc', '--config=' . $config, '--root=' . $root,
                                            '--host=127.0.0.1', '--port=' . $port, '--pid=' . $pidFile ), $service );
    }

    public function testServesRootByDirectoryOrIndexLink()
    {
        if ( PHP_OS_FAMILY === 'Windows' )
            self::markTestSkipped( 'needs symbolic links; the step is skipped on Windows' );
        $root = $this->dir . '/install';
        self::assertTrue( expVelocityDeploy::servesRoot( $root, $root ) );
        self::assertTrue( expVelocityDeploy::servesRoot( $this->dir . '/install-link', $root ), 'a link to the installation' );
        self::assertTrue( expVelocityDeploy::servesRoot( $this->dir . '/edit', $root ), 'a directory of links into it' );
        self::assertFalse( expVelocityDeploy::servesRoot( $this->dir . '/other', $root ), 'another installation' );
        self::assertFalse( expVelocityDeploy::servesRoot( $this->dir . '/missing', $root ) );
        self::assertFalse( expVelocityDeploy::servesRoot( '', $root ) );
    }

    public function testServersOfThisInstallationOnlyEachServiceOnce()
    {
        if ( PHP_OS_FAMILY === 'Windows' )
            self::markTestSkipped( 'needs symbolic links; the step is skipped on Windows' );
        $root = $this->dir . '/install';
        $own = $root . '/var/vc/run/server.pid';
        $alpha = $this->siteFile( 'vc', 'alpha-exp1', array( 'admin.alpha.example' => 'alpha.example', 'alpha.example' => $root ) );
        // a second host of the installation, on a root of links: found by its site file, not by its --root's name
        $edit = $this->siteFile( 'vc', 'alpha-exp2', array( 'edit.alpha.example' => $this->dir . '/edit' ) );
        // a name that looks like it, other document roots: never restarted
        $lookalike = $this->siteFile( 'vc', 'alpha-exp1-other', array( 'other.alpha.example' => $this->dir . '/other' ) );
        // the engine's base tree is read too
        $base = $this->siteFile( 'qbix', 'base-site', array( 'base.example' => $root ) );
        file_put_contents( $this->dir . '/vc/sites-enabled/broken.conf', 'not json' );

        $this->server( 100, 1, $alpha, $root, '/run/site1/vc.pid', 7244, 'site@alpha-exp1.service' );
        $this->server( 101, 100, $alpha, $root, '/run/site1/vc.pid', 7244, 'site@alpha-exp1.service' ); // a worker
        $this->server( 200, 1, $edit, $this->dir . '/edit', '/run/site2/vc.pid', 7243, 'site@alpha-exp2.service' );
        $this->server( 300, 1, $lookalike, $this->dir . '/other', '/run/site3/vc.pid', 7250, 'site@alpha-exp1-other.service' );
        // the installation's own server and its further instance: restarted by the step before
        $this->server( 400, 1, $alpha, $root, $own, 8088 );
        $this->server( 401, 1, $alpha, $root, $root . '/var/vc/run/server.1.pid', 8088 );
        // started by hand: named, not restarted
        $this->server( 500, 1, $base, $this->dir . '/install-link', '/run/hand.pid', 7300 );
        // not a Velocity server
        $this->process( 600, 1, array( '/usr/bin/php', '/srv/other.php', '--root=' . $root ), 'other.service' );

        $dirs = array( $this->dir . '/vc/sites-enabled', $this->dir . '/qbix/sites-enabled' );
        list( $plan, $note ) = expVelocityDeploy::velocitySites( $root, $own, $dirs, $this->dir . '/proc' );
        self::assertSame( array(
            'site@alpha-exp1.service' => array( 'sites' => array( 'alpha-exp1' ), 'pids' => array( 100 ), 'host' => '127.0.0.1', 'port' => 7244,
                                                'hosts' => array( 'alpha.example', 'admin.alpha.example' ) ),
            'site@alpha-exp2.service' => array( 'sites' => array( 'alpha-exp2' ), 'pids' => array( 200 ), 'host' => '127.0.0.1', 'port' => 7243,
                                                'hosts' => array( 'edit.alpha.example' ) ),
        ), $plan['services'] );
        self::assertSame( array( array( 'pid' => 500, 'site' => 'base-site' ) ), $plan['manual'] );
        self::assertStringContainsString( 'pid 500 (base-site) serves this installation but is not run by a systemd service', $note );

        list( $plan, $note ) = expVelocityDeploy::velocitySites( $this->dir . '/other-install', $own, $dirs, $this->dir . '/proc' );
        self::assertSame( array( 'services' => array(), 'manual' => array() ), $plan );
        self::assertStringContainsString( 'no other Velocity server serves this installation (5 enabled sites)', $note );
    }

    public function testSiteRestartHookIsTheFirstExecutable()
    {
        $vc = $this->dir . '/vc/hooks/site-restart';
        $qbix = $this->dir . '/qbix/hooks/site-restart';
        @mkdir( dirname( $vc ), 0775, true );
        @mkdir( dirname( $qbix ), 0775, true );
        self::assertSame( '', expVelocityDeploy::siteRestartHook( array( $vc, $qbix ) ), 'no hook: systemctl restart' );
        file_put_contents( $qbix, "#!/bin/sh\n" );
        chmod( $qbix, 0755 );
        if ( PHP_OS_FAMILY !== 'Windows' )
        {
            file_put_contents( $vc, "#!/bin/sh\n" );
            chmod( $vc, 0644 );
            self::assertSame( $qbix, expVelocityDeploy::siteRestartHook( array( $vc, $qbix ) ), 'a file that is not executable is no hook' );
            chmod( $vc, 0755 );
            self::assertSame( $vc, expVelocityDeploy::siteRestartHook( array( $vc, $qbix ) ), "the distribution's tree first" );
        }
        self::assertSame( array( '/etc/vc/hooks/site-restart', '/etc/qbix/hooks/site-restart' ), expVelocityDeploy::siteRestartHookPaths() );
    }

    public function testRestartSiteServicesThroughTheHook()
    {
        $services = array(
            'site@a.service' => array( 'sites' => array( 'a' ), 'pids' => array( 1 ), 'host' => '127.0.0.1', 'port' => 7001,
                                       'hosts' => array( 'a.example', 'www.a.example' ) ),
            'site@b.service' => array( 'sites' => array( 'b' ), 'pids' => array( 2 ), 'host' => '127.0.0.1', 'port' => 7002, 'hosts' => array() ),
        );
        $ran = array();
        $asked = array();
        $run = function ( array $command ) use ( &$ran ) { $ran[] = $command; return array( 0, array( 'restarted, warmed', '' ) ); };
        $answers = function ( $host, $port ) use ( &$asked ) { $asked[] = $port; return true; };

        list( $ok, $message ) = expVelocityDeploy::restartSiteServices( $services, '/etc/vc/hooks/site-restart', '/usr/bin/systemctl', $run, $answers );
        self::assertTrue( $ok );
        self::assertSame( array(
            array( '/etc/vc/hooks/site-restart', 'a', 'site@a.service', 'a.example', 'www.a.example' ),
            array( '/etc/vc/hooks/site-restart', 'b', 'site@b.service' ),
        ), $ran, 'the hook instead of systemctl, once per service, with the site, the service and its hosts' );
        self::assertSame( array(), $asked, "the hook's exit code decides: a server it left stopped is not waited for" );
        self::assertStringContainsString( 'site@a.service via /etc/vc/hooks/site-restart', $message );
        self::assertStringContainsString( 'restarted, warmed', $message );

        $ran = array();
        $refuse = function ( array $command ) use ( &$ran ) { $ran[] = $command; return array( 1, array( 'refused: the last server up' ) ); };
        list( $ok, $message ) = expVelocityDeploy::restartSiteServices( $services, '/etc/vc/hooks/site-restart', '/usr/bin/systemctl', $refuse, $answers );
        self::assertFalse( $ok );
        self::assertCount( 1, $ran, 'stops at the first failure' );
        self::assertSame( 'site-restart a failed (exit 1): refused: the last server up', $message );
    }

    public function testRestartSiteServicesWithSystemctl()
    {
        $services = array(
            'site@a.service' => array( 'sites' => array( 'a' ), 'pids' => array( 1 ), 'host' => '127.0.0.1', 'port' => 7001, 'hosts' => array( 'a.example' ) ),
            'site@b.service' => array( 'sites' => array( 'b' ), 'pids' => array( 2 ), 'host' => '127.0.0.1', 'port' => 7002, 'hosts' => array() ),
        );
        $ran = array();
        $run = function ( array $command ) use ( &$ran ) { $ran[] = $command; return array( 0, array() ); };
        $asked = array();
        $answers = function ( $host, $port ) use ( &$asked ) { $asked[] = $port; return $port !== 7002; };

        list( $ok, $message ) = expVelocityDeploy::restartSiteServices( $services, '', '/usr/bin/systemctl', $run, $answers );
        self::assertFalse( $ok );
        self::assertSame( array( array( '/usr/bin/systemctl', 'restart', 'site@a.service' ),
                                 array( '/usr/bin/systemctl', 'restart', 'site@b.service' ) ), $ran );
        self::assertSame( array( 7001, 7002 ), $asked, 'each restarted server is waited for' );
        self::assertStringContainsString( 'site@b.service restarted but does not answer on 127.0.0.1:7002', $message );
        self::assertStringContainsString( 'restarted before it: site@a.service restarted (answers', $message );
    }

    public function testRunningServersReadsBothOptionForms()
    {
        $this->process( 700, 1, array( '/usr/sbin/qbixserver', '--config', '/etc/vc/sites-enabled/a.conf', '--port', '9000',
                                       '--root=/srv/a' ), 'velocity.service' );
        $servers = expVelocityDeploy::runningServers( $this->dir . '/proc' );
        self::assertCount( 1, $servers );
        self::assertSame( '/etc/vc/sites-enabled/a.conf', $servers[0]['config'] );
        self::assertSame( 9000, $servers[0]['port'] );
        self::assertSame( '/srv/a', $servers[0]['root'] );
        self::assertSame( 'velocity.service', $servers[0]['service'] );
        self::assertSame( 700, $servers[0]['process'] );
    }

    public function testHostRootsFollowAliases()
    {
        $conf = json_encode( array( 'Q' => array( 'webserver' => array( 'hosts' => array(
            'admin.alpha.example' => 'alpha.example',
            'alpha.example' => array( 'root' => '/var/www/vhosts/alpha/doc/alpha', 'rewrite' => array() ),
            'edit.alpha.example' => array( 'root' => '/var/www/vhosts/alpha/doc/edit' ),
            'dangling.example' => 'missing.example',
        ) ) ) ) );
        self::assertSame( array(
            'alpha.example' => '/var/www/vhosts/alpha/doc/alpha',
            'edit.alpha.example' => '/var/www/vhosts/alpha/doc/edit',
            'admin.alpha.example' => '/var/www/vhosts/alpha/doc/alpha',
        ), expVelocityDeploy::hostRoots( $conf ) );
        self::assertSame( array(), expVelocityDeploy::hostRoots( 'not json' ) );
    }

    public function testWaitForAnswerWithoutPortDoesNotWait()
    {
        self::assertTrue( expVelocityDeploy::waitForAnswer( '127.0.0.1', 0, 5 ) );
    }
}
