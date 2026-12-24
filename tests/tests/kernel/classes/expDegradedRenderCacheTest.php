<?php
/**
 * Output rendered while the database fails is never cached (expDegradedRender, expCacheStoreGuard).
 *
 *  DR-01 — The flag: a failed statement (eZDBInterface::reportError()), a database exception and a connection that
 *          could not be opened mark the request; a duplicate key (IgnoreErrorCodes[]) does not; the request reset
 *          hook 'degradedrender' clears it, so a persistent worker starts each request healthy
 *  DR-02 — allowStore(): nothing is stored while the request is degraded (StoreOnDatabaseError=enabled restores the
 *          old behavior); RefuseEmptyCacheBlock refuses a blank cache-block only, also one kept with a cache_until
 *  DR-03 — Stale-if-error window: a copy that expired (by its lifetime or by a cache clear) at most StaleIfError
 *          seconds ago is usable, an older one, a file marked expired and a missing file are not
 *  DR-04 — eZFSFileHandler::processCache(): a degraded render is not stored; the previous copy is returned while it is
 *          inside the window, the render otherwise; a healthy render is stored as before
 *  DR-05 — The reported bug: a {cache-block expiry=...} (interpreted and compiled) whose body hits a failing database
 *          is not stored with the empty menu; the page shows the previous copy, or, without one, the render once;
 *          the next healthy request stores the block again
 *  DR-06 — The shared view cache keeps no view rendered while the database failed
 *  DR-07 — eZFile::create( ..., true ) writes through a temporary file renamed into place and leaves none behind
 *
 * No database: the failing database is a driver whose statements fail through eZDBInterface::reportError().
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group degradedrender
 */

require_once __DIR__ . '/../../../../lib/ezdb/classes/expdegradedrender.php';
require_once __DIR__ . '/../../../../kernel/classes/expcachestoreguard.php';

/**
 * A database whose statements fail as a timed-out or lost MySQL connection does: reportError() with the error number.
 */
class expDegradedRenderTestFailingDB extends eZDBInterface
{
    public function __construct()
    {
        // no connection, no settings: only the error path of eZDBInterface is used
    }

    public function failStatement( $number = 2013, $message = 'Lost connection to server during query' )
    {
        $this->ErrorNumber = $number;
        $this->ErrorMessage = $message;
        $this->reportError();
        return false;
    }
}

/**
 * What a template reads as a menu: its items come from the database, and a failed fetch gives an empty list.
 */
class expDegradedRenderTestMenu
{
    /** @var expDegradedRenderTestFailingDB|null the database while it fails, null while it is healthy */
    public static $failingDB = null;

    public function attributes()
    {
        return array( 'items' );
    }

    public function hasAttribute( $name )
    {
        return $name === 'items';
    }

    public function attribute( $name )
    {
        if ( self::$failingDB !== null )
        {
            self::$failingDB->failStatement();
            return array();
        }
        return array( 'Home', 'Docs' );
    }
}

#[\PHPUnit\Framework\Attributes\Group('degradedrender')]
class expDegradedRenderCacheTest extends PHPUnit\Framework\TestCase
{
    private $token;

    /** @var string[] directories and files this test made, removed in tearDown() */
    private $paths = array();

    private $savedGlobals = array();

    private $handler;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        expDegradedRender::reset();
        expCacheStoreGuard::setSettings( null );
        expDegradedRenderTestMenu::$failingDB = null;
        foreach ( array( 'eZTemplateCompilerSettings', 'eZSiteBasics', 'eZCurrentAccess' ) as $name )
            $this->savedGlobals[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
        $this->handler = self::exceptionHandler();
        $this->token = 'dr' . getmypid() . substr( md5( uniqid( '', true ) ), 0, 8 );
    }

    protected function tearDown(): void
    {
        expDegradedRender::reset();
        expCacheStoreGuard::setSettings( null );
        expDegradedRenderTestMenu::$failingDB = null;
        // the template engine sets one of its own
        while ( self::exceptionHandler() !== $this->handler && self::exceptionHandler() !== null )
            restore_exception_handler();
        foreach ( $this->savedGlobals as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
        foreach ( $this->blockFiles() as $file )
            unlink( $file );
        foreach ( $this->paths as $path )
            self::removeTree( $path );
    }

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    private static function removeTree( $path )
    {
        if ( !$path || !file_exists( $path ) )
            return;
        if ( is_dir( $path ) && !is_link( $path ) )
        {
            foreach ( scandir( $path ) as $entry )
            {
                if ( $entry !== '.' && $entry !== '..' )
                    self::removeTree( $path . '/' . $entry );
            }
            rmdir( $path );
        }
        else
            unlink( $path );
    }

    private function scratchDir()
    {
        $dir = dirname( __DIR__, 4 ) . '/var/tmp/phpunit-degradedrender-' . $this->token;
        if ( !is_dir( $dir ) )
            mkdir( $dir, 0777, true );
        if ( !in_array( $dir, $this->paths, true ) )
            $this->paths[] = $dir;
        return $dir;
    }

    /** DR-01 */
    public function testTheFlag()
    {
        $this->assertFalse( expDegradedRender::isDegraded() );
        $this->assertSame( '', expDegradedRender::summary() );

        $db = new expDegradedRenderTestFailingDB();
        $db->failStatement( 1062, 'Duplicate entry' );
        $this->assertFalse( expDegradedRender::isDegraded(), 'a duplicate key is expected and handled: it does not count' );

        $db->failStatement( 2013 );
        $this->assertTrue( expDegradedRender::isDegraded(), 'a failed statement marks the request' );
        $this->assertSame( 1, expDegradedRender::count() );
        $this->assertStringContainsString( '2013', expDegradedRender::summary() );

        expDegradedRender::reset();
        new eZDBException( 'Lock wait timeout exceeded', 1205 );
        $this->assertTrue( expDegradedRender::isDegraded(), 'a database exception marks the request' );

        expDegradedRender::reset();
        new eZDBNoConnectionException( 'db.example', 'Too many connections', 1040 );
        $this->assertTrue( expDegradedRender::isDegraded(), 'a connection that could not be opened marks the request' );

        expDegradedRender::reset();
        new eZDBException( 'duplicate key value violates unique constraint', '23505' );
        $this->assertFalse( expDegradedRender::isDegraded(), 'PostgreSQL\'s duplicate key does not count' );

        eZDBInterface::noteDegraded( 'the connection was lost during the request' );
        $this->assertTrue( expDegradedRender::isDegraded() );
        for ( $i = 0; $i < 20; ++$i )
            expDegradedRender::mark( 'again' );
        $this->assertCount( expDegradedRender::MAX_REASONS, expDegradedRender::reasons(), 'the reasons kept are bounded' );
        $this->assertSame( 21, expDegradedRender::count() );

        // the request reset of a persistent worker clears it
        $this->assertSame( array( 'expCacheStoreGuard', 'resetRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['degradedrender'] );
        call_user_func( expKernelServiceScope::DEFAULT_RESET_HOOKS['degradedrender'] );
        $this->assertFalse( expDegradedRender::isDegraded() );
    }

    /** DR-02 */
    public function testAllowStore()
    {
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', 'text' ) );
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', '   ' ), 'blank blocks are stored by default (BC)' );

        expDegradedRender::mark( 'test' );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', 'text' ) );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'b.cache', 'viewcache', array( 'content' => 'x' ) ) );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'c.cache', false, 'anything' ), 'every scope' );

        expCacheStoreGuard::setSettings( array( 'StoreOnDatabaseError' => 'enabled' ) );
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', 'text' ), 'the behavior before 6.0.15' );

        expDegradedRender::reset();
        expCacheStoreGuard::setSettings( array( 'RefuseEmptyCacheBlock' => 'enabled' ) );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', " \n\t " ) );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', '' ) );
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', ' <ul></ul> ' ) );
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'viewcache', '' ), 'only cache-blocks' );
        $wrapped = expCacheUntil::wrapBlock( "  \n", time() + 600 );
        $this->assertFalse( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', $wrapped ), 'a blank block with a cache_until' );
        $this->assertTrue( expCacheStoreGuard::allowStore( 'a.cache', 'template-block', expCacheUntil::wrapBlock( 'x', time() + 600 ) ) );

        // the shipped settings
        expCacheStoreGuard::setSettings( null );
        $ini = eZINI::instance();
        $this->assertSame( 'disabled', $ini->variable( 'DegradedRenderSettings', 'StoreOnDatabaseError' ) );
        $this->assertSame( 'disabled', $ini->variable( 'DegradedRenderSettings', 'RefuseEmptyCacheBlock' ) );
        $this->assertSame( 86400, expCacheStoreGuard::staleIfErrorTime() );
        $this->assertSame( array( '1062', '23505' ), expDegradedRender::ignoredCodes() );
    }

    /** DR-03 */
    public function testStaleWindow()
    {
        $now = 1800000000;
        $day = 86400;
        // expired by its lifetime (ttl 3600) an hour ago, two days ago
        $this->assertTrue( expCacheStoreGuard::usableStaleTime( $now - 7200, 3600, null, $day, $now ) );
        $this->assertFalse( expCacheStoreGuard::usableStaleTime( $now - 3600 - 2 * $day, 3600, null, $day, $now ) );
        // expired by a cache clear an hour after it was stored, and a copy from two days before the clear
        $this->assertTrue( expCacheStoreGuard::usableStaleTime( $now - 7200, null, $now - 3600, $day, $now ) );
        $this->assertFalse( expCacheStoreGuard::usableStaleTime( $now - 3 * $day, null, $now - 3600, $day, $now ) );
        // no limit at all
        $this->assertTrue( expCacheStoreGuard::usableStaleTime( $now - 10 * $day, null, null, $day, $now ) );
        $this->assertTrue( expCacheStoreGuard::usableStaleTime( $now - 10 * $day, -1, -1, $day, $now ) );
        // no file, a file marked expired
        $this->assertFalse( expCacheStoreGuard::usableStaleTime( false, null, null, $day, $now ) );
        $this->assertFalse( expCacheStoreGuard::usableStaleTime( eZFSFileHandler::EXPIRY_TIMESTAMP, null, null, $day, $now ) );
    }

    public static function retrieveEntry( $file, $mtime )
    {
        return file_get_contents( $file );
    }

    public static function generateEntry( $file )
    {
        return array( 'scope' => 'template-block', 'binarydata' => 'new' );
    }

    /** DR-04 */
    public function testFileHandlerProcessCache()
    {
        $path = $this->scratchDir() . '/entry.cache';
        $retrieve = array( __CLASS__, 'retrieveEntry' );
        $generate = array( __CLASS__, 'generateEntry' );

        // healthy, no file: generated and stored
        $handler = new eZFSFileHandler( $path );
        $this->assertSame( 'new', $handler->processCache( $retrieve, $generate, 60, null ) );
        $this->assertSame( 'new', file_get_contents( $path ) );

        // the copy expired an hour ago; the database fails while it is rendered again
        file_put_contents( $path, 'old' );
        touch( $path, time() - 3600 );
        expDegradedRender::mark( 'test' );
        $handler = new eZFSFileHandler( $path );
        $this->assertSame( 'old', $handler->processCache( $retrieve, $generate, 60, null ), 'stale-if-error: the previous copy' );
        clearstatcache();
        $this->assertSame( 'old', file_get_contents( $path ), 'the degraded render is not stored' );
        $this->assertLessThan( time() - 3000, filemtime( $path ), 'the copy stays expired' );

        // stale-if-error off: the render is returned, still not stored
        expCacheStoreGuard::setSettings( array( 'StaleIfError' => 0 ) );
        $handler = new eZFSFileHandler( $path );
        $this->assertSame( 'new', $handler->processCache( $retrieve, $generate, 60, null ) );
        clearstatcache();
        $this->assertSame( 'old', file_get_contents( $path ) );

        // a copy older than the window: the render
        expCacheStoreGuard::setSettings( array( 'StaleIfError' => 600 ) );
        $handler = new eZFSFileHandler( $path );
        $this->assertSame( 'new', $handler->processCache( $retrieve, $generate, 60, null ) );

        // healthy again: stored
        expDegradedRender::reset();
        $handler = new eZFSFileHandler( $path );
        $this->assertSame( 'new', $handler->processCache( $retrieve, $generate, 60, null ) );
        clearstatcache();
        $this->assertSame( 'new', file_get_contents( $path ) );
    }

    /**
     * Renders $source as a template file compiled or interpreted; the output without white space.
     */
    private function render( $name, $source, $compiled )
    {
        $dir = 'var/tmp/phpunit-degradedrender-' . $this->token;
        $this->scratchDir();
        if ( !is_dir( $dir . '/compiled' ) )
            mkdir( $dir . '/compiled', 0777, true );
        if ( !isset( $GLOBALS['eZCurrentAccess']['name'] ) )
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'phpunit' );
        if ( $compiled )
        {
            unset( $GLOBALS['eZSiteBasics'] );
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = true;
            $GLOBALS['eZTemplateCompilerSettings']['compilation-directory'] = $dir . '/compiled';
        }
        else
        {
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = false;
            $GLOBALS['eZSiteBasics']['no-cache-adviced'] = true;
        }
        $file = $dir . '/' . $name . '.tpl';
        file_put_contents( $file, $source );
        $tpl = new eZTemplate();
        $tpl->setAutoloadPathList( array( 'lib/eztemplate/classes/', 'kernel/common/' ) );
        $tpl->autoload();
        $tpl->setVariable( 'token', $this->token );
        $tpl->setVariable( 'menu', new expDegradedRenderTestMenu() );
        $output = $tpl->fetch( $file );
        $this->assertSame( array(), $tpl->errorLog() );
        return preg_replace( '/\s+/', '', (string)$output );
    }

    /** The cache-block files of this test. */
    private function blockFiles()
    {
        $files = array();
        if ( !class_exists( 'eZTemplateCacheBlock' ) || !is_dir( $blocks = eZTemplateCacheBlock::templateBlockCacheDir() ) )
            return $files;
        foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $blocks, FilesystemIterator::SKIP_DOTS ) ) as $file )
        {
            if ( $file->isFile() && strpos( (string)file_get_contents( $file->getPathname() ), $this->token ) !== false )
                $files[] = $file->getPathname();
        }
        return $files;
    }

    /** DR-05 */
    public function testCacheBlockRenderedWhileTheDatabaseFails()
    {
        $source = '{cache-block keys=array( $token ) expiry=60}[{$token}]<ul>{foreach $menu.items as $item}<li>{$item}</li>{/foreach}</ul>{/cache-block}';
        foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
        {
            $this->token .= $mode[0];
            $full = '[' . $this->token . ']<ul><li>Home</li><li>Docs</li></ul>';
            $empty = '[' . $this->token . ']<ul></ul>';

            // healthy: rendered and stored
            $this->assertSame( $full, $this->render( 'menu_' . $mode, $source, $compiled ), $mode );
            $files = $this->blockFiles();
            $this->assertCount( 1, $files, "$mode: stored" );
            $file = $files[0];

            // the block expired (an hour old, expiry=60), and the database fails while it is rendered again
            touch( $file, time() - 3600 );
            clearstatcache();
            expDegradedRenderTestMenu::$failingDB = new expDegradedRenderTestFailingDB();
            $this->assertSame( $full, $this->render( 'menu_' . $mode, $source, $compiled ), "$mode: the previous copy is shown" );
            $this->assertTrue( expDegradedRender::isDegraded() );
            clearstatcache();
            $this->assertStringContainsString( '<li>Home</li>', preg_replace( '/\s+/', '', file_get_contents( $file ) ), "$mode: the empty menu is not stored" );
            $this->assertLessThan( time() - 3000, filemtime( $file ), "$mode: the copy stays expired" );

            // without stale-if-error: the degraded render is shown once and still not stored
            expDegradedRender::reset();
            expCacheStoreGuard::setSettings( array( 'StaleIfError' => 0 ) );
            $this->assertSame( $empty, $this->render( 'menu_' . $mode, $source, $compiled ), "$mode: rendered while failing" );
            clearstatcache();
            $this->assertStringContainsString( '<li>Home</li>', preg_replace( '/\s+/', '', file_get_contents( $file ) ), "$mode: still not stored" );

            // the database is healthy again: the next request renders and stores the block
            expDegradedRender::reset();
            expCacheStoreGuard::setSettings( null );
            expDegradedRenderTestMenu::$failingDB = null;
            $this->assertSame( $full, $this->render( 'menu_' . $mode, $source, $compiled ), $mode );
            clearstatcache();
            $this->assertGreaterThan( time() - 60, filemtime( $file ), "$mode: stored again" );

            // without a previous copy the degraded render is shown, and nothing is stored
            unlink( $file );
            expDegradedRenderTestMenu::$failingDB = new expDegradedRenderTestFailingDB();
            $this->assertSame( $empty, $this->render( 'menu_' . $mode, $source, $compiled ), $mode );
            $this->assertSame( array(), $this->blockFiles(), "$mode: no file with the empty menu" );
            expDegradedRender::reset();
            expDegradedRenderTestMenu::$failingDB = null;
        }
    }

    /** DR-06 */
    public function testSharedViewCacheKeepsNoDegradedView()
    {
        $data = array( 'store' => true, 'content' => array( 'content' => 'page', 'cache_ttl' => 600 ) );
        $this->assertSame( 600, eZNodeviewfunctions::sharedViewCacheLifetime( $data, time() ) );
        expDegradedRender::mark( 'test' );
        $this->assertFalse( eZNodeviewfunctions::sharedViewCacheLifetime( $data, time() ) );
    }

    /** DR-07 */
    public function testAtomicCreate()
    {
        $dir = $this->scratchDir() . '/atomic';
        $this->assertTrue( eZFile::create( 'file.txt', $dir, str_repeat( 'x', 100000 ), true ) );
        $this->assertSame( 100000, filesize( $dir . '/file.txt' ) );
        $this->assertSame( array( 'file.txt' ), array_values( array_diff( scandir( $dir ), array( '.', '..' ) ) ), 'no temporary file is left' );

        $source = fopen( 'php://memory', 'w+b' );
        fwrite( $source, str_repeat( 'y', 3000000 ) );
        rewind( $source );
        $this->assertTrue( eZFile::create( 'stream.txt', $dir, $source, true ) );
        $this->assertSame( 3000000, filesize( $dir . '/stream.txt' ) );
        $this->assertCount( 2, array_diff( scandir( $dir ), array( '.', '..' ) ) );
    }
}
