<?php
/**
 * The set cache (expApiCacheOperations, doc/eng-us/headless/cache.md) without a database: the set is valid, internal and
 * off by default, purging needs the key scope cache; a purge's plan (tags, all, ez-all, the HTTP cache switched off,
 * the response cache expired for any tag); a dry run purges nothing; a purge calls the caches it names.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiCacheTestUser extends eZUser
{
    public function __construct()
    {
        parent::__construct( array( 'contentobject_id' => 14 ) );
    }
    public function hasAccessTo( $module, $function = false )
    {
        return array( 'accessWord' => "$module/$function" === 'setup/managecache' ? 'yes' : 'no' );
    }
    public function isAnonymous() { return false; }
}

class expApiCacheOperationsTest extends PHPUnit\Framework\TestCase
{
    private $calls = array();

    protected function setUp(): void
    {
        $test = $this;
        $note = function ( $name ) use ( $test ) { return function () use ( $test, $name ) { $test->note( $name, func_get_args() ); }; };
        expApiCacheOperations::$caches = array( 'httpEnabled' => function () { return true; }, 'httpPurgeTags' => $note( 'httpPurgeTags' ),
                                               'httpPurgeAll' => $note( 'httpPurgeAll' ), 'responseExpire' => $note( 'responseExpire' ) );
    }

    public function note( $name, array $arguments )
    {
        $this->calls[] = array( $name, $arguments );
    }

    protected function tearDown(): void
    {
        expApiCacheOperations::$caches = null;
        expApiOperationCatalogue::reset();
    }

    private function catalogue()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiCacheOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        return $catalogue;
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'cache', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiCacheOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertSame( 'setup/managecache', eZINI::instance( 'rest.ini' )->variable( 'ApiKeySettings', 'Scopes' )['cache'] );
        foreach ( $this->catalogue()->operations() as $operation )
        {
            $this->assertTrue( $operation['internal'], $operation['id'] );
            $this->assertSame( array( 'setup', 'managecache' ), $operation['policy'], $operation['id'] );
        }
        $this->assertSame( 'cache', $this->catalogue()->operation( 'cache.purge' )['scope'] );
    }

    public function testThePlan()
    {
        $this->assertSame( array( 'http' => 'tags', 'responses' => 'expired', 'tags' => array( 'c12', 'l61' ), 'all' => false ),
                           expApiCacheOperations::plan( array( 'c12', 'l61', 'c12' ), false, true ) );
        $this->assertSame( array( 'http' => 'all', 'responses' => 'expired', 'tags' => array(), 'all' => true ),
                           expApiCacheOperations::plan( array( 'c12', 'ez-all' ), false, true ), 'ez-all is everything' );
        $this->assertSame( 'off', expApiCacheOperations::plan( array( 'c12' ), false, false )['http'] );
        $this->assertSame( array( 'http' => 'none', 'responses' => 'none', 'tags' => array(), 'all' => false ), expApiCacheOperations::plan( array(), false, true ) );
    }

    public function testAPurgeCallsTheCaches()
    {
        $call = new expApiOperationCall( array(), new expApiCacheTestUser(), null, false );
        $dry = $this->catalogue()->run( 'cache.purge', array( 'tags' => array( 'c12' ), 'dryRun' => true ), $call );
        $this->assertTrue( $dry['dryRun'] );
        $this->assertSame( array(), $this->calls, 'a dry run purges nothing' );
        $this->catalogue()->run( 'cache.purge', array( 'tags' => array( 'c12', 'pl60' ) ), $call );
        $this->assertSame( array( array( 'httpPurgeTags', array( array( 'c12', 'pl60' ) ) ), array( 'responseExpire', array() ) ), $this->calls );
        $this->calls = array();
        $this->catalogue()->run( 'cache.purge', array( 'all' => true ), $call );
        $this->assertSame( array( 'httpPurgeAll', 'responseExpire' ), array_column( $this->calls, 0 ) );
        try
        {
            $this->catalogue()->run( 'cache.purge', array(), $call );
            $this->fail( 'a purge of nothing' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 422, $problem->status );
        }
    }
}
