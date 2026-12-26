<?php
/**
 * File containing the expVelocityDeployVccInstancesTest class.
 *
 * Which vcc instances exp:velocity deploy restarts (expVelocityDeploy::vccInstances(), vccPlan() and the helpers
 * they read with): the enabled instances with a site whose document root is this installation, or a directory of
 * links whose index.php is the installation's, each once; never an instance of another installation, whatever its
 * name. And how vcc's Velocity site files, vcc.ini and vcc's answers are read. No server, no vcc and no database:
 * the site files and document roots are scratch files under var/tmp.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class expVelocityDeployVccInstancesTest extends ezpTestCase
{
    /** @var string */
    protected $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = eZSys::rootDir() . '/var/tmp/velocity-deploy-vcc-test-' . getmypid();
        // the installation, a second host of it (a directory of links into it), and another installation
        @mkdir( $this->dir . '/install', 0775, true );
        file_put_contents( $this->dir . '/install/index.php', "<?php\n" );
        @mkdir( $this->dir . '/edit', 0775, true );
        symlink( '../install/index.php', $this->dir . '/edit/index.php' );
        @mkdir( $this->dir . '/other', 0775, true );
        file_put_contents( $this->dir . '/other/index.php', "<?php\n" );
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

    /** A Velocity site file as vcc writes it: its Plesk sites and host => root (or the host it is an alias of) */
    private function siteFile( $instance, array $sites, array $hosts )
    {
        @mkdir( $this->dir . '/vc/sites-enabled', 0775, true );
        $value = array();
        foreach ( $hosts as $host => $root )
            $value[$host] = strpos( $root, '/' ) === false ? $root : array( 'root' => $root, 'rewrite' => array() );
        file_put_contents( $this->dir . '/vc/sites-enabled/vcc-' . $instance . '.conf', json_encode(
            array( '_generated' => 'vcc', '_sites' => $sites, 'Q' => array( 'webserver' => array( 'hosts' => $value ) ) ),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
    }

    public function testServesRootByDirectoryOrIndexLink()
    {
        $root = $this->dir . '/install';
        self::assertTrue( expVelocityDeploy::vccServesRoot( $root, $root ) );
        self::assertTrue( expVelocityDeploy::vccServesRoot( $this->dir . '/install-link', $root ), 'a link to the installation' );
        self::assertTrue( expVelocityDeploy::vccServesRoot( $this->dir . '/edit', $root ), 'a directory of links into it' );
        self::assertFalse( expVelocityDeploy::vccServesRoot( $this->dir . '/other', $root ), 'another installation' );
        self::assertFalse( expVelocityDeploy::vccServesRoot( $this->dir . '/missing', $root ) );
        self::assertFalse( expVelocityDeploy::vccServesRoot( '', $root ) );
    }

    public function testInstancesOfThisInstallationOnlyEachOnce()
    {
        $root = $this->dir . '/install';
        $this->siteFile( 'alpha-php85-exp1', array( 'alpha.example' ),
                         array( 'admin.alpha.example' => 'alpha.example', 'alpha.example' => $root ) );
        $this->siteFile( 'alpha-php85-exp2', array( 'edit.alpha.example' ),
                         array( 'edit.alpha.example' => $this->dir . '/edit', 'www.edit.alpha.example' => 'edit.alpha.example' ) );
        // same user and a name that looks like it, other document roots: never restarted
        $this->siteFile( 'alpha-php85', array( 'other.alpha.example', 'e7.alpha.example' ),
                         array( 'other.alpha.example' => $this->dir . '/other', 'e7.alpha.example' => $this->dir . '/missing' ) );
        // a host of the installation that is not one of the instance's sites: not a reason to restart it
        $this->siteFile( 'stray-php85', array( 'stray.example' ),
                         array( 'stray.example' => $this->dir . '/other', 'alias.example' => $root ) );
        // not a vcc file, and a file that is not JSON
        file_put_contents( $this->dir . '/vc/sites-enabled/alpha.example.conf', '{"Q":{}}' );
        file_put_contents( $this->dir . '/vc/sites-enabled/vcc-broken.conf', 'not json' );
        file_put_contents( $this->dir . '/vcc.ini', 'vc_conf_dir = ' . $this->dir . "/vc\n" );

        $files = expVelocityDeploy::vccSiteFiles( $this->dir . '/vc/sites-enabled' );
        self::assertSame( array( 'alpha-php85', 'alpha-php85-exp1', 'alpha-php85-exp2', 'broken', 'stray-php85' ), array_keys( $files ) );
        self::assertSame( array( 'sites' => array(), 'roots' => array() ), $files['broken'] );

        list( $plan, $note ) = expVelocityDeploy::vccInstances( $root, $this->dir . '/vcc.ini' );
        self::assertSame( '', $note );
        self::assertSame( array(
            'alpha-php85-exp1' => array( 'site' => 'alpha.example', 'sites' => array( 'alpha.example' ) ),
            'alpha-php85-exp2' => array( 'site' => 'edit.alpha.example', 'sites' => array( 'edit.alpha.example' ) ),
        ), $plan );

        list( $plan, $note ) = expVelocityDeploy::vccInstances( $this->dir . '/other-install', $this->dir . '/vcc.ini' );
        self::assertSame( array(), $plan );
        self::assertStringContainsString( 'no vcc instance serves this installation (5 enabled', $note );
    }

    public function testNoVccInstancesEnabled()
    {
        file_put_contents( $this->dir . '/vcc.ini', 'vc_conf_dir = ' . $this->dir . "/novc\n" );
        list( $plan, $note ) = expVelocityDeploy::vccInstances( $this->dir . '/install', $this->dir . '/vcc.ini' );
        self::assertSame( array(), $plan );
        self::assertStringContainsString( 'no vcc instance enabled on this node', $note );
    }

    public function testRestartAnswerIsReadFromVccJson()
    {
        $json = json_encode( array( 'ok' => true, 'result' => 'PASS', 'command' => 'restart',
                                    'data' => array( 'instance' => 'alpha-php85-exp1', 'message' => 'alpha-php85-exp1 restarted: answers (4.2s)' ) ),
                             JSON_PRETTY_PRINT );
        $data = expVelocityDeploy::vccJson( array_merge( array( 'a warning first' ), explode( "\n", $json ) ) );
        self::assertSame( 'alpha-php85-exp1 restarted: answers (4.2s)', $data['data']['message'] );
        self::assertNull( expVelocityDeploy::vccJson( array( 'vcc: command not found' ) ) );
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
        ), expVelocityDeploy::vccHostRoots( $conf ) );
        self::assertSame( array(), expVelocityDeploy::vccHostRoots( 'not json' ) );
    }

    public function testConfDirFromVccIni()
    {
        self::assertSame( '/etc/vc', expVelocityDeploy::vccConfDir( $this->dir . '/missing.ini' ) );
        file_put_contents( $this->dir . '/vcc.ini', "mode = pools\nvc_conf_dir = /srv/vc/\n" );
        self::assertSame( '/srv/vc', expVelocityDeploy::vccConfDir( $this->dir . '/vcc.ini' ) );
    }
}
