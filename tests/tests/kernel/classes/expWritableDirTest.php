<?php
/**
 * expWritableDir: the setting and the environment, ensure() (making the directory, the seed copied once, var/ that
 * must lead into it, a directory that cannot be made), isInside() and the read-only guard of Setup views. No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expWritableDirTest extends ezpTestCase
{
    private $base;

    protected function setUp(): void
    {
        parent::setUp();
        $this->base = sys_get_temp_dir() . '/expwd-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->base . '/root', 0770, true );
        expWritableDir::reset();
        expWritableDir::$root = $this->base . '/root';
    }

    protected function tearDown(): void
    {
        putenv( 'EXP_WRITABLE_DIR' );
        expWritableDir::reset();
        expWritableDir::$root = null;
        ezpINIHelper::restoreINISettings();
        if ( is_link( $this->base . '/root/var' ) )
            unlink( $this->base . '/root/var' );
        eZDir::recursiveDelete( $this->base );
        parent::tearDown();
    }

    public function testOffWithoutTheSetting()
    {
        $this->assertSame( '', expWritableDir::path() );
        $this->assertFalse( expWritableDir::isReadOnlyMode() );
        expWritableDir::ensure();
        $this->assertNull( expWritableDir::guardView( 'setup/extensions' ) );
    }

    public function testEnvironmentWinsOverTheSetting()
    {
        ezpINIHelper::setINISetting( 'site.ini', 'FileSettings', 'WritableDir', '/from/ini' );
        $this->assertSame( '/from/ini', expWritableDir::path() );
        putenv( 'EXP_WRITABLE_DIR=/from/env/' );
        $this->assertSame( '/from/env', expWritableDir::path() );
        $this->assertTrue( expWritableDir::isReadOnlyMode() );
    }

    public function testEnsureMakesTheDirectoryAndCopiesTheSeedOnce()
    {
        if ( PHP_OS_FAMILY === 'Windows' )
            $this->markTestSkipped( 'var/ as a link into the writable directory is a Linux deployment (AWS Lambda, containers)' );
        $root = $this->base . '/root';
        mkdir( "$root/var-seed/site/cache/template/compiled", 0770, true );
        file_put_contents( "$root/var-seed/site/cache/template/compiled/a.php", '<?php return 1;' );
        $writable = $this->base . '/tmp';
        symlink( "$writable/var", "$root/var" );
        putenv( "EXP_WRITABLE_DIR=$writable" );

        expWritableDir::ensure();
        $this->assertFileExists( "$writable/var/site/cache/template/compiled/a.php" );
        $this->assertFileExists( "$writable/var/" . expWritableDir::SEEDED );
        $this->assertSame( '<?php return 1;', file_get_contents( "$root/var/site/cache/template/compiled/a.php" ), 'var/ leads into it' );

        // a later change of the copy is not overwritten by a second start
        file_put_contents( "$writable/var/site/cache/template/compiled/a.php", 'changed' );
        expWritableDir::reset();
        expWritableDir::ensure();
        $this->assertSame( 'changed', file_get_contents( "$writable/var/site/cache/template/compiled/a.php" ) );
    }

    public function testVarThatDoesNotLeadThereIsAnErrorNamingTheFix()
    {
        mkdir( $this->base . '/root/var' );
        putenv( 'EXP_WRITABLE_DIR=' . $this->base . '/tmp' );
        try
        {
            expWritableDir::ensure();
            $this->fail( 'expected an exception' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( 'exp:build --writable-dir=', $e->getMessage() );
        }
    }

    public function testADirectoryThatCannotBeMadeNamesItsPath()
    {
        file_put_contents( $this->base . '/file', 'x' );
        putenv( 'EXP_WRITABLE_DIR=' . $this->base . '/file/sub' );
        try
        {
            expWritableDir::ensure();
            $this->fail( 'expected an exception' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( $this->base . '/file/sub/var', $e->getMessage() );
        }
    }

    public function testARelativePathIsRefused()
    {
        putenv( 'EXP_WRITABLE_DIR=tmp/exp' );
        $this->expectException( RuntimeException::class );
        expWritableDir::ensure();
    }

    public function testIsInside()
    {
        $this->assertTrue( expWritableDir::isInside( 'var/site/cache', '/srv/app', '/tmp/exp' ) );
        $this->assertTrue( expWritableDir::isInside( './var/log', '/srv/app', '/tmp/exp' ) );
        $this->assertTrue( expWritableDir::isInside( '/srv/app/var/site/log', '/srv/app', '/tmp/exp' ) );
        $this->assertTrue( expWritableDir::isInside( '/tmp/exp/logs', '/srv/app', '/tmp/exp' ) );
        $this->assertFalse( expWritableDir::isInside( '/var/log/exponential', '/srv/app', '/tmp/exp' ) );
        $this->assertFalse( expWritableDir::isInside( 'var_cache/site/cache', '/srv/app', '/tmp/exp' ) );
        $this->assertFalse( expWritableDir::isInside( 'var/../settings', '/srv/app', '/tmp/exp' ) );
    }
}
