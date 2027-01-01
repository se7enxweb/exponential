<?php
/**
 * The checks of expPlatformChanges that run on every engine the same way: SQLite in process
 * (expPlatformChangesSqliteTest), MySQL/MariaDB and PostgreSQL in the database job (expPlatformChangesDatabaseTest),
 * MongoDB in the live MongoDB suite (expPlatformChangesMongoDBTest). The test writes the row the Platform would write.
 *
 *  PC-1 a new text in the row expires every cache, also what was stored within the same second and what is being built;
 *       the same text again expires nothing; no row is an empty text; nothing is written to the database
 *  PC-2 the cron part's reader notices a change a page has noticed before; interrupted before its end, it does all again
 *  PC-3 the row is read past the SQL query cache, and a change makes the stored results stale
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/migration/expMigrationRunnerEngineChecks.php';

trait expPlatformChangesEngineChecks
{
    use expMigrationRunnerEngineChecks;

    private static $keys = array( 'content-view-cache', 'template-block-cache', 'global-template-block-cache', 'content-tree-menu',
                                  'class-identifier-cache', 'sort-key-cache', 'user-info-cache', 'state-limitations' );

    /** @param callable|null $load gives the database its schema and data, when it has none yet */
    private function changesBegin( $db, $load = null )
    {
        $this->runnerBegin( $db );
        // loads what sets the kernel's exception handler now, so that runnerEnd() takes it away again
        eZContentClass::expireCache();
        if ( $load )
            $load();
        unset( $GLOBALS['eZExpiryHandlerInstance'] );
        eZINI::instance()->setVariable( 'ContentSettings', 'SharedWithPlatform', 'enabled' );
        $this->assertNotFalse( $db->query( "DELETE FROM ezsite_data WHERE name = 'exp-platform-changes'" ) );
    }

    private function changesEnd()
    {
        eZINI::instance()->setVariable( 'ContentSettings', 'SharedWithPlatform', 'disabled' );
        unset( $GLOBALS['eZExpiryHandlerInstance'] );
        $this->runnerEnd();
    }

    /** What the Platform writes after a change */
    private function platformChanges()
    {
        $value = bin2hex( random_bytes( 16 ) );
        $db = eZDB::instance();
        $db->query( "DELETE FROM ezsite_data WHERE name = 'exp-platform-changes'" );
        $this->assertNotFalse( $db->query( "INSERT INTO ezsite_data ( name, value ) VALUES ( 'exp-platform-changes', '$value' )" ) );
        return $value;
    }

    /** As if the time of the next look had come */
    private function timePasses( $reader = '' )
    {
        $file = expPlatformChanges::filePath( $reader );
        file_put_contents( $file, preg_replace( '/^\d{11}/', '00000000001', file_get_contents( $file ) ) );
    }

    /** Seconds until the next look */
    private function nextLook( $reader = '' )
    {
        return (float)file_get_contents( expPlatformChanges::filePath( $reader ) ) - microtime( true );
    }

    /** PC-1 */
    public function testANewTextExpiresTheCaches()
    {
        $this->assertTrue( expPlatformChanges::check(), 'nothing was ever seen: expired once' );
        $this->timePasses();
        $this->assertFalse( expPlatformChanges::check(), 'no row, as before' );

        $value = $this->platformChanges();
        $this->assertFalse( expPlatformChanges::check(), 'not within two seconds' );
        $handler = eZExpiryHandler::instance();
        foreach ( self::$keys as $key )
            $handler->Timestamps[$key] = 5;
        // as on disk: store() keeps the larger time
        file_put_contents( eZExpiryHandler::filePath(), "<?php\n\$Timestamps = " . var_export( $handler->Timestamps, true ) . ";\n?>" );
        $building = eZExpiryHandler::currentValues( array( 'content-view-cache', 'content-view-cache-sequence' ) );
        $user = eZExpiryHandler::currentValues( array( 'user-info-cache-sequence' ) );
        $languages = eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php';
        unset( $GLOBALS['eZContentLanguageList'] );
        eZContentLanguage::fetchList();
        $this->assertFileExists( $languages );

        $this->timePasses();
        $now = time();
        $this->assertTrue( expPlatformChanges::check() );
        foreach ( eZExpiryHandler::currentValues( self::$keys ) as $key => $time )
            $this->assertGreaterThan( $now, $time, "$key: also what was stored within this second is expired" );
        $this->assertTrue( eZContentObject::isCacheExpired( $now ) );
        $this->assertTrue( eZExpiryHandler::changedSince( $building ), 'a page that is being built is not stored' );
        $this->assertTrue( eZExpiryHandler::changedSince( $user ) );
        clearstatcache();
        $this->assertFileDoesNotExist( $languages );
        $this->assertEqualsWithDelta( 2, $this->nextLook(), 1 );

        $this->timePasses();
        $this->assertFalse( expPlatformChanges::check(), 'the same text again' );
        $this->assertSame( array( array( 'value' => $value ) ), $this->row() );
    }

    private function row()
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT value FROM ezsite_data WHERE name = 'exp-platform-changes'" );
        return array_map( function ( $row ) { return array( 'value' => (string)$row['value'] ); }, $rows );
    }

    /** PC-2 */
    public function testTheCronPartRemembersForItself()
    {
        expPlatformChanges::check();
        expPlatformChanges::check( 'cron' );
        $this->platformChanges();
        $this->timePasses();
        $this->timePasses( 'cron' );
        $this->assertTrue( expPlatformChanges::check() );

        $calls = 0;
        $this->assertTrue( expPlatformChanges::check( 'cron', function () use ( &$calls ) { $calls++; throw new RuntimeException( 'interrupted' ); } ) );
        $this->assertEqualsWithDelta( 10, $this->nextLook( 'cron' ), 1 );
        $this->timePasses( 'cron' );
        $this->assertTrue( expPlatformChanges::check( 'cron', function () use ( &$calls ) { $calls++; } ) );
        $this->timePasses( 'cron' );
        $this->assertFalse( expPlatformChanges::check( 'cron', function () use ( &$calls ) { $calls++; } ) );
        $this->assertSame( 2, $calls );
    }

    /** PC-3 */
    public function testPastTheQueryCache()
    {
        $settings = eZDBQueryCache::settings();
        eZDBQueryCache::setSettings( array( 'mode' => 'request' ) + $settings );
        try
        {
            $this->assertTrue( eZDBQueryCache::enabled() );
            expPlatformChanges::check();
            $this->platformChanges();
            $this->timePasses();
            $this->assertTrue( expPlatformChanges::check() );
            // another connection writes: this process does not see the statement
            $before = $this->row();
            $value = $this->anotherConnectionWrites();
            if ( eZDB::instance()->databaseName() !== 'mongo' ) // which has no query cache
                $this->assertSame( $before, $this->row(), 'the stored result' );
            $this->timePasses();
            $this->assertTrue( expPlatformChanges::check() );
            $this->assertSame( array( array( 'value' => $value ) ), $this->row() );
        }
        finally
        {
            eZDBQueryCache::setSettings( $settings );
        }
    }

    /** A write the query cache of this process is not told of */
    private function anotherConnectionWrites()
    {
        $settings = eZDBQueryCache::settings();
        eZDBQueryCache::setSettings( array( 'mode' => 'off' ) + $settings );
        $value = $this->platformChanges();
        eZDBQueryCache::setSettings( $settings );
        return $value;
    }
}
