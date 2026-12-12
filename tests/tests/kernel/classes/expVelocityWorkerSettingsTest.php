<?php
/**
 * Settings and translations kept in the memory of a persistent worker (Exponential Velocity), without a database.
 * Files are written below var/tmp of the installation root and removed again.
 *
 *  VW-01 eZINI::storedFilesChanged(): a kept INI object counts as changed when one of its files was modified at or
 *        after it was loaded, or is gone; unchanged files keep it
 *  VW-02 expKernelServices::checkWorkerStore(), WorkerScope=checked: looks at most once per interval, empties the
 *        store (INI objects and memo) when a file changed, keeps it otherwise; other modes never look
 *  VW-03 WorkerScope=auto: enabled with EZP_INI_FILEMTIME_CHECK false, checked only in a persistent worker, else off;
 *        the shipped settings
 *  VW-05 a settings file read directly (ezini() with a path) is kept in an attached worker store and handed out as a
 *        copy; without a store every call builds its own object, as before
 *  VW-04 eZTranslationCache: a context read from a cache file is kept for the process and handed out again while
 *        the file is the same; a rebuilt file is read again; expireCache() forgets the store; with
 *        TranslationWorkerCache=disabled nothing is kept
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expVelocityWorkerSettingsTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $tmp;

    public function setUp(): void
    {
        parent::setUp();
        $this->tmp = dirname( __DIR__, 4 ) . '/var/tmp/vw-test-' . getmypid() . '-' . substr( md5( uniqid() ), 0, 6 );
        mkdir( $this->tmp, 0777, true );
        eZTranslationCache::clearWorkerStore();
    }

    public function tearDown(): void
    {
        $this->setKernelServiceSettings( null );
        eZTranslationCache::clearWorkerStore();
        eZTranslationCache::resetGlobals();
        if ( eZINI::instance()->hasVariable( 'RegionalSettings', 'TranslationWorkerCache' ) )
            eZINI::instance()->setVariable( 'RegionalSettings', 'TranslationWorkerCache', 'enabled' );
        $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->tmp, FilesystemIterator::SKIP_DOTS ),
                                                RecursiveIteratorIterator::CHILD_FIRST );
        foreach ( $items as $item )
            $item->isDir() ? rmdir( $item->getPathname() ) : unlink( $item->getPathname() );
        rmdir( $this->tmp );
        parent::tearDown();
    }

    private function setKernelServiceSettings( $settings )
    {
        $property = new ReflectionProperty( 'expKernelServices', 'settings' );
        $property->setValue( null, $settings === null ? null : $settings + expKernelServices::DEFAULT_SETTINGS );
    }

    /** An INI object as the worker store keeps it, read from $files at $loadedAt. */
    private function keptINI( array $files, $loadedAt )
    {
        $ini = ( new ReflectionClass( 'eZINI' ) )->newInstanceWithoutConstructor();
        $ini->InputFiles = $files;
        $ini->LoadedAt = $loadedAt;
        return $ini;
    }

    private function worker( array $ini )
    {
        $worker = ( new ReflectionClass( 'expKernelServiceScope' ) )->newInstanceWithoutConstructor();
        $worker->ini = array( 'sa:test' => $ini );
        $worker->memo = array( 'ts-roots|x' => array( 1 ) );
        $worker->iniCheckedAt = 0;
        return $worker;
    }

    // ---- VW-01 ----------------------------------------------------------------------------------

    public function testStoredFilesChanged()
    {
        $file = $this->tmp . '/site.ini.append.php';
        file_put_contents( $file, "[Test]\nA=1\n" );
        touch( $file, time() - 100 );

        $this->assertFalse( eZINI::storedFilesChanged( $this->worker( array( 'k' => $this->keptINI( array( $file ), time() - 50 ) ) ) ) );

        touch( $file, time() - 10 );
        $this->assertTrue( eZINI::storedFilesChanged( $this->worker( array( 'k' => $this->keptINI( array( $file ), time() - 50 ) ) ) ),
                           'modified after the load' );
        $this->assertTrue( eZINI::storedFilesChanged( $this->worker( array( 'k' => $this->keptINI( array( $this->tmp . '/gone.ini' ), time() ) ) ) ),
                           'a file that is gone' );
        $this->assertFalse( eZINI::storedFilesChanged( $this->worker( array() ) ), 'nothing kept' );
    }

    // ---- VW-02 ----------------------------------------------------------------------------------

    public function testCheckWorkerStore()
    {
        $file = $this->tmp . '/site.ini.append.php';
        file_put_contents( $file, "[Test]\nA=1\n" );
        touch( $file, time() - 100 );
        $this->setKernelServiceSettings( array( 'WorkerScope' => 'checked', 'WorkerScopeCheckInterval' => '2' ) );
        $this->assertSame( 'checked', expKernelServices::workerScopeMode() );

        $ini = $this->keptINI( array( $file ), time() - 50 );
        $worker = $this->worker( array( 'k' => $ini ) );
        $now = time();
        $this->assertFalse( expKernelServices::checkWorkerStore( $worker, $now ), 'unchanged: kept' );
        $this->assertSame( $now, $worker->iniCheckedAt );

        touch( $file, time() );
        $this->assertFalse( expKernelServices::checkWorkerStore( $worker, $now + 1 ), 'within the interval nothing is looked at' );
        $this->assertNotEmpty( $worker->ini );
        $this->assertTrue( expKernelServices::checkWorkerStore( $worker, $now + 2 ), 'after the interval the change is seen' );
        $this->assertSame( array(), $worker->ini );
        $this->assertSame( array(), $worker->memo, 'what was worked out from the settings goes too' );

        $this->setKernelServiceSettings( array( 'WorkerScope' => 'enabled' ) );
        $worker = $this->worker( array( 'k' => $ini ) );
        $this->assertFalse( expKernelServices::checkWorkerStore( $worker, $now + 10 ), 'enabled: never looked at' );
        $this->assertNotEmpty( $worker->ini );
    }

    // ---- VW-03 ----------------------------------------------------------------------------------

    public function testAutoMode()
    {
        $this->setKernelServiceSettings( array( 'WorkerScope' => 'auto' ) );
        $expected = defined( 'EZP_INI_FILEMTIME_CHECK' ) && EZP_INI_FILEMTIME_CHECK === false
            ? 'enabled' : ( expKernelServices::persistentWorker() ? 'checked' : 'disabled' );
        $this->assertSame( $expected, expKernelServices::workerScopeMode() );
        $this->assertFalse( expKernelServices::persistentWorker(), 'PHPUnit is no Velocity worker' );

        $this->setKernelServiceSettings( array( 'WorkerScope' => 'disabled' ) );
        $this->assertSame( 'disabled', expKernelServices::workerScopeMode() );
        $this->assertFalse( expKernelServices::workerScopeEnabled() );
        $this->setKernelServiceSettings( array( 'WorkerScope' => 'nonsense' ) );
        $this->assertSame( 'disabled', expKernelServices::workerScopeMode() );

        $root = dirname( __DIR__, 4 );
        $this->assertStringContainsString( "\nWorkerScope=auto\n", file_get_contents( $root . '/settings/kernelservices.ini' ) );
        $this->assertStringContainsString( "\nWorkerScopeCheckInterval=2\n", file_get_contents( $root . '/settings/kernelservices.ini' ) );
        $this->assertStringContainsString( "\nTranslationWorkerCache=enabled\n", file_get_contents( $root . '/settings/site.ini' ) );
    }

    // ---- VW-04 ----------------------------------------------------------------------------------

    /** Points the translation cache of $locale at the test directory, as cacheDirectory() keeps it. */
    private function cacheDirFor( $locale )
    {
        $GLOBALS['eZTranslationCacheDirectory'][eZSys::cacheDirectory()][$locale] = $this->tmp . '/ts/' . $locale;
    }

    private function writeContext( $locale, $context, array $messages )
    {
        unset( $GLOBALS['eZTranslationCacheTable'] );
        $this->cacheDirFor( $locale );
        eZTranslationCache::setContextCache( $context, $messages, $locale );
        eZTranslationCache::storeCache( $context, $locale );
        unset( $GLOBALS['eZTranslationCacheTable'] );
    }

    private function readContext( $locale, $context )
    {
        unset( $GLOBALS['eZTranslationCacheTable'] );
        $this->cacheDirFor( $locale );
        $this->assertTrue( eZTranslationCache::restoreCache( $context, $locale ) );
        return eZTranslationCache::contextCache( $context, $locale );
    }

    public function testTranslationsKeptWhileTheFileIsTheSame()
    {
        $locale = 'xx-XX';
        $this->writeContext( $locale, 'design/test', array( 'a' => 'one' ) );

        $this->assertSame( array( 'a' => 'one' ), $this->readContext( $locale, 'design/test' ) );
        $this->assertSame( array( 'hits' => 0, 'reads' => 1 ), eZTranslationCache::$workerStats );
        $this->assertSame( array( 'a' => 'one' ), $this->readContext( $locale, 'design/test' ) );
        $this->assertSame( array( 'hits' => 1, 'reads' => 1 ), eZTranslationCache::$workerStats, 'the second request reads no file' );
        // kept in the worker store, the one place Exponential Velocity does not reset between requests (it puts every
        // class static back to its warm-up value)
        $this->assertSame( 1, count( expKernelServiceScope::worker()->translations ) );
        $kept = expKernelServiceScope::worker()->translations;
        $this->assertSame( array( 'a' => 'one' ), reset( $kept )[1] );

        // rebuilt (a cache clear and a new build, another process): read again at once
        $this->writeContext( $locale, 'design/test', array( 'a' => 'one', 'b' => 'two, rebuilt' ) );
        $this->assertSame( array( 'a' => 'one', 'b' => 'two, rebuilt' ), $this->readContext( $locale, 'design/test' ) );
        $this->assertSame( 2, eZTranslationCache::$workerStats['reads'] );

        // another locale is another file
        $this->writeContext( 'yy-YY', 'design/test', array( 'a' => 'eins' ) );
        $this->assertSame( array( 'a' => 'eins' ), $this->readContext( 'yy-YY', 'design/test' ) );
        $this->assertSame( array( 'a' => 'one', 'b' => 'two, rebuilt' ), $this->readContext( $locale, 'design/test' ) );

        $this->assertSame( 2, eZTranslationCache::workerStoreCount() );
        eZTranslationCache::clearWorkerStore();
        $this->assertSame( 0, eZTranslationCache::workerStoreCount() );
        $method = new ReflectionMethod( 'eZTSTranslator', 'expireCache' );
        $source = implode( '', array_slice( file( $method->getFileName() ), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1 ) );
        $this->assertStringContainsString( 'eZTranslationCache::clearWorkerStore()', $source, 'expireCache() forgets the store' );
    }

    // ---- VW-05 ----------------------------------------------------------------------------------

    public function testDirectAccessKeptInAttachedStore()
    {
        $dir = 'var/tmp/' . basename( $this->tmp ) . '/sa';
        mkdir( dirname( __DIR__, 4 ) . '/' . $dir, 0777, true );
        file_put_contents( dirname( __DIR__, 4 ) . '/' . $dir . '/site.ini.append.php', "<?php /*\n[Test]\nA=1\n*/ ?>\n" );
        $cwd = getcwd();
        chdir( dirname( __DIR__, 4 ) );
        $store = ( new ReflectionClass( 'expKernelServiceScope' ) )->newInstanceWithoutConstructor();
        $store->ini = array();
        $store->generation = 'g1';
        try
        {
            $free = eZINI::instance( 'site.ini.append.php', $dir, null, null, null, true );
            $this->assertSame( '1', $free->variable( 'Test', 'A' ) );
            $this->assertSame( array(), $store->ini, 'no store attached: nothing kept' );

            eZINI::attachSharedStore( $store, 'sa:test|g1' );
            $first = eZINI::instance( 'site.ini.append.php', $dir, null, null, null, true );
            $this->assertArrayHasKey( 'direct|g1', $store->ini );
            $this->assertCount( 1, $store->ini['direct|g1'] );
            $second = eZINI::instance( 'site.ini.append.php', $dir, null, null, null, true );
            $this->assertNotSame( $first, $second, 'every caller gets a copy' );
            $this->assertSame( '1', $second->variable( 'Test', 'A' ) );
            $second->setVariable( 'Test', 'A', '2' );
            $this->assertSame( '1', eZINI::instance( 'site.ini.append.php', $dir, null, null, null, true )->variable( 'Test', 'A' ),
                               'a change to one copy stays in it' );
            $this->assertCount( 1, $store->ini['direct|g1'] );
        }
        finally
        {
            eZINI::releaseSharedStore();
            chdir( $cwd );
        }
    }

    public function testTranslationWorkerCacheDisabled()
    {
        eZINI::instance()->setVariable( 'RegionalSettings', 'TranslationWorkerCache', 'disabled' );
        $this->assertFalse( eZTranslationCache::workerStoreEnabled() );
        $this->writeContext( 'xx-XX', 'design/test', array( 'a' => 'one' ) );
        $this->readContext( 'xx-XX', 'design/test' );
        $this->readContext( 'xx-XX', 'design/test' );
        $this->assertSame( 0, eZTranslationCache::workerStoreCount() );
        $this->assertSame( array( 'hits' => 0, 'reads' => 0 ), eZTranslationCache::$workerStats );
    }
}
