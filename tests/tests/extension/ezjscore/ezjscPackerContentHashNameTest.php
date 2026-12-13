<?php
/**
 * Packed files are named by the content of their sources, not by their newest modification time, so two nodes that
 * serve the same files (a cluster and its web node) give a page the same file names.
 *
 *  CH-01 - cacheFileName(): <md5 of list and pack level>_<16 hex digits><suffix>, pure
 *  CH-02 - fileContentHash(): the md5 of the content; the same content with another modification time hashes alike
 *  CH-03 - a changed file is read again (new modification time or size), so its hash follows the content
 *  CH-04 - a missing file gives false
 *  CH-05 - generatorHash(): a cache time that is the modification time of the class file becomes that file's content
 *          hash; any other cache time is kept as it is
 *  CH-06 - the name changes with the content and with the pack level, never with the time alone
 *
 * No database; the files written under var/tmp are removed.
 *
 * Run: php vendor/bin/phpunit tests/tests/extension/ezjscore/ezjscPackerContentHashNameTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** Opens the protected router constructor for the test */
class ezjscPackerContentHashTestRouter extends ezjscServerRouter
{
    public static function make( $className, $functionName )
    {
        return new self( $className, $functionName );
    }
}

class ezjscPackerContentHashNameTest extends ezpTestCase
{
    /** @var string */
    private $dir;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = eZSys::rootDir() . '/var/tmp/ezjsc-content-hash-test-' . getmypid();
        @mkdir( $this->dir, 0775, true );
    }

    public function tearDown(): void
    {
        foreach ( (array)glob( $this->dir . '/*' ) as $file )
            @unlink( $file );
        @rmdir( $this->dir );
        parent::tearDown();
    }

    public function testCacheFileNameFormat()
    {
        $name = ezjscPacker::cacheFileName( 'a.css_b.css_', 3, 'h1_h2_', '_all.css' );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}_[0-9a-f]{16}_all\.css$/', $name );
        $this->assertSame( md5( 'a.css_b.css_3' ) . '_' . substr( md5( 'h1_h2_' ), 0, 16 ) . '_all.css', $name );
        $this->assertSame( $name, ezjscPacker::cacheFileName( 'a.css_b.css_', 3, 'h1_h2_', '_all.css' ) );
    }

    public function testSameContentOtherTimeHashesAlike()
    {
        $a = $this->dir . '/a.css';
        $b = $this->dir . '/b.css';
        file_put_contents( $a, 'body{color:red}' );
        file_put_contents( $b, 'body{color:red}' );
        touch( $a, 1700000000 );
        touch( $b, 1800000000 );
        $this->assertSame( md5( 'body{color:red}' ), ezjscPacker::fileContentHash( $a ) );
        $this->assertSame( ezjscPacker::fileContentHash( $a ), ezjscPacker::fileContentHash( $b ) );
    }

    public function testChangedFileIsReadAgain()
    {
        $a = $this->dir . '/c.js';
        file_put_contents( $a, 'var a=1;' );
        touch( $a, 1700000000 );
        $first = ezjscPacker::fileContentHash( $a );
        file_put_contents( $a, 'var a=22;' );
        touch( $a, 1700000100 );
        clearstatcache();
        $second = ezjscPacker::fileContentHash( $a );
        $this->assertNotSame( $first, $second );
        $this->assertSame( md5( 'var a=22;' ), $second );
    }

    public function testMissingFile()
    {
        $this->assertFalse( ezjscPacker::fileContentHash( $this->dir . '/missing.js' ) );
    }

    public function testGeneratorHash()
    {
        $server = ezjscPackerContentHashTestRouter::make( 'ezjscServerFunctionsJs', 'jquery' );
        $classFile = ( new ReflectionClass( 'ezjscServerFunctionsJs' ) )->getFileName();
        $this->assertSame( 'c' . md5_file( $classFile ), ezjscPacker::generatorHash( $server, filemtime( $classFile ) ) );
        $this->assertSame( 't12345', ezjscPacker::generatorHash( $server, 12345 ) );
        $unknown = ezjscPackerContentHashTestRouter::make( 'NoSuchClassForTheContentHashTest', 'x' );
        $this->assertSame( 't7', ezjscPacker::generatorHash( $unknown, 7 ) );
    }

    public function testNameFollowsContentNotTime()
    {
        $a = $this->dir . '/d.css';
        file_put_contents( $a, 'p{margin:0}' );
        touch( $a, 1700000000 );
        $one = ezjscPacker::cacheFileName( $a . '_', 3, ezjscPacker::fileContentHash( $a ) . '_', '_all.css' );
        touch( $a, 1700000500 );
        clearstatcache();
        $this->assertSame( $one, ezjscPacker::cacheFileName( $a . '_', 3, ezjscPacker::fileContentHash( $a ) . '_', '_all.css' ) );
        file_put_contents( $a, 'p{margin:1px}' );
        clearstatcache();
        $this->assertNotSame( $one, ezjscPacker::cacheFileName( $a . '_', 3, ezjscPacker::fileContentHash( $a ) . '_', '_all.css' ) );
        $this->assertNotSame( $one, ezjscPacker::cacheFileName( $a . '_', 2, md5( 'p{margin:0}' ) . '_', '_all.css' ) );
    }
}
