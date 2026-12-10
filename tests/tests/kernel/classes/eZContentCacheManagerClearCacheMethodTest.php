<?php
/**
 * How eZContentCacheManager::dependencyInfo() reads viewcache.ini ClearCacheMethod.
 *
 * A single value (ClearCacheMethod=object) acts like a list with that one method, and a value that is not one of
 * the known method names is reported once per class and value list. No database is needed: the groups
 * ccmtest_<n> are set in the loaded viewcache.ini and removed again in tearDown(), the debug messages go to a
 * debug instance of the test.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZContentCacheManagerClearCacheMethodTest extends PHPUnit\Framework\TestCase
{
    const GLOBAL_KEYS = array( 'eZDebugGlobalInstance', 'eZDebugEnabled', 'eZDebugLogOnly', 'eZDebugAlwaysLog',
                               'eZDebugLogFileEnabled' );

    private static $counter = 0;
    private $groups = array();
    private $savedGlobals = array();
    private $debug;
    private $dir;

    protected function setUp(): void
    {
        foreach ( self::GLOBAL_KEYS as $key )
            $this->savedGlobals[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
        $this->dir = sys_get_temp_dir() . '/phpunit-ccmethod-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        mkdir( $this->dir, 0777, true );

        unset( $GLOBALS['eZDebugAlwaysLog'], $GLOBALS['eZDebugLogFileEnabled'] );
        $this->debug = new eZDebug();
        foreach ( $this->debug->LogFiles as $level => $file )
            $this->debug->LogFiles[$level] = array( $this->dir . '/', $file[1] );
        $GLOBALS['eZDebugGlobalInstance'] = $this->debug;
        $GLOBALS['eZDebugEnabled'] = true;
        $GLOBALS['eZDebugLogOnly'] = false;
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance( 'viewcache.ini' );
        foreach ( $this->groups as $group )
            $ini->removeGroup( $group );
        foreach ( $this->savedGlobals as $key => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$key] );
            else
                $GLOBALS[$key] = $saved[0];
        }
        foreach ( (array) glob( $this->dir . '/*' ) as $file )
            unlink( $file );
        rmdir( $this->dir );
    }

    /**
     * Creates a class group in viewcache.ini; $method null leaves ClearCacheMethod out.
     */
    private function group( $method )
    {
        $name = 'ccmtest_' . ++self::$counter;
        $ini = eZINI::instance( 'viewcache.ini' );
        $ini->setVariable( $name, 'MaxParents', '0' );
        if ( $method !== null )
            $ini->setVariable( $name, 'ClearCacheMethod', $method );
        $this->groups[] = $name;
        return $name;
    }

    private function type( $group )
    {
        $info = eZContentCacheManager::dependencyInfo( $group, true );
        return $info['clear_cache_type'];
    }

    private function warnings()
    {
        $warnings = array();
        foreach ( $this->debug->DebugStrings as $message )
        {
            if ( $message['Level'] == eZDebug::LEVEL_WARNING && strpos( $message['String'], 'ClearCacheMethod' ) !== false )
                $warnings[] = $message['String'];
        }
        return $warnings;
    }

    /**
     * @testdox a single ClearCacheMethod value acts like a list with that one method
     */
    #[\PHPUnit\Framework\Attributes\TestDox('a single ClearCacheMethod value acts like a list with that one method')]
    public function testAScalarMethodActsLikeAListOfOne(): void
    {
        $this->assertSame( eZContentCacheManager::CLEAR_NODE_CACHE, $this->type( $this->group( 'object' ) ) );
        $this->assertSame( $this->type( $this->group( array( 'object' ) ) ), $this->type( $this->group( 'object' ) ) );
        $this->assertSame( eZContentCacheManager::CLEAR_PARENT_CACHE, $this->type( $this->group( 'parent' ) ) );
        $this->assertSame( eZContentCacheManager::CLEAR_ALL_CACHE, $this->type( $this->group( 'all' ) ) );
        $this->assertSame( eZContentCacheManager::CLEAR_NO_CACHE, $this->type( $this->group( 'none' ) ) );
        $this->assertSame( array(), $this->warnings() );
    }

    /**
     * @testdox the list form keeps its meaning
     */
    #[\PHPUnit\Framework\Attributes\TestDox('the list form keeps its meaning')]
    public function testTheListFormKeepsItsMeaning(): void
    {
        $this->assertSame( 0, $this->type( $this->group( array( 'none', 'object' ) ) ) );
        $this->assertSame( 63, $this->type( $this->group( array( 'all', 'object' ) ) ) );
        $this->assertSame( 7, $this->type( $this->group( array( 'object', 'parent', 'relating' ) ) ) );
        $this->assertSame( eZContentCacheManager::CLEAR_DEFAULT, $this->type( $this->group( null ) ) );
        $this->assertSame( 0, $this->type( $this->group( array() ) ) );
        $this->assertSame( 0, $this->type( $this->group( '' ) ) );
        $this->assertSame( array(), $this->warnings() );
    }

    /**
     * @testdox an unknown method name is logged once per class and clears nothing when no known name is left
     */
    #[\PHPUnit\Framework\Attributes\TestDox('an unknown method name is logged once per class and clears nothing when no known name is left')]
    public function testAnUnknownMethodIsReportedOncePerClass(): void
    {
        $group = $this->group( 'objekt' );
        $this->assertSame( 0, $this->type( $group ) );
        $warnings = $this->warnings();
        $this->assertCount( 1, $warnings );
        $this->assertStringContainsString( $group, $warnings[0] );
        $this->assertStringContainsString( 'objekt', $warnings[0] );
        $this->assertStringContainsString( 'clears no view cache', $warnings[0] );

        $this->type( $group );
        $this->assertCount( 1, $this->warnings() );

        $other = $this->group( array( 'object', 'objekt' ) );
        $this->assertSame( eZContentCacheManager::CLEAR_NODE_CACHE, $this->type( $other ) );
        $warnings = $this->warnings();
        $this->assertCount( 2, $warnings );
        $this->assertStringContainsString( $other, $warnings[1] );
        $this->assertStringNotContainsString( 'clears no view cache', $warnings[1] );
    }
}
