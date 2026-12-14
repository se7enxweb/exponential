<?php
/**
 * A persistent worker (Velocity) serves one request after the other in one process, and the statics of a class
 * outlive each request. Centre's per-session page cache once answered a member with a page naming another member
 * (2026-11-29, on Velocity only). The request reset (expKernelServiceScope::resetRequest(), at the start of every web
 * request) now clears the HTTP page cache's request state and the user state, so two requests of different users in
 * one worker never share a cache context.
 *
 *  RR-01 — The listener's state of a request (its private view, the user's "mu<id>" tag, the contract, the active
 *          flag, the store() listener) is gone after the request reset
 *  RR-02 — Two requests of different users in one worker: the second never carries the first's view, tags or user,
 *          and their session contexts differ
 *  RR-03 — The user state of a request (the current user in $GLOBALS, a logout, the logout recording flag, the users
 *          accessUser() kept) is gone after the request reset
 *
 * No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group httpcache
 */

require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachecontract.php';
require_once __DIR__ . '/../../../../../kernel/private/classes/httpcache/ezphttpcachelistener.php';
require_once __DIR__ . '/../../../../../kernel/classes/expkernelservicescope.php';

class ezpHttpCacheRequestResetTest extends PHPUnit\Framework\TestCase
{
    /** Sets a private static of $class. */
    private static function set( $class, $name, $value )
    {
        $p = new ReflectionProperty( $class, $name );
        if ( PHP_VERSION_ID < 80100 ) $p->setAccessible( true );
        $p->setValue( null, $value );
    }

    /** Reads a private static of $class. */
    private static function get( $class, $name )
    {
        $p = new ReflectionProperty( $class, $name );
        if ( PHP_VERSION_ID < 80100 ) $p->setAccessible( true );
        return $p->getValue();
    }

    /** What request A of user 14 leaves in the worker: a private module page with the user's tag. */
    private function requestOfUser14()
    {
        self::set( 'ezpHttpCacheListener', 'view', array( 'result' => array( 'content' => 'page of member14' ), 'viewMode' => 'module', 'private' => true, 'maxAge' => null ) );
        self::set( 'ezpHttpCacheListener', 'extraTags', array( 'mu14', 'centre' ) );
        self::set( 'ezpHttpCacheListener', 'active', true );
        self::set( 'ezpHttpCacheListener', 'sessionStorageDiffers', true );
    }

    /** RR-01 */
    public function testTheListenerForgetsTheRequestBefore()
    {
        $this->assertSame( array( 'ezpHttpCacheListener', 'resetRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['httpcache'] );
        $this->requestOfUser14();
        expKernelServiceScope::resetRequest();
        $this->assertNull( self::get( 'ezpHttpCacheListener', 'view' ) );
        $this->assertSame( array(), self::get( 'ezpHttpCacheListener', 'extraTags' ) );
        $this->assertFalse( self::get( 'ezpHttpCacheListener', 'active' ) );
        $this->assertFalse( self::get( 'ezpHttpCacheListener', 'sessionStorageDiffers' ) );
        $this->assertNull( self::get( 'ezpHttpCacheListener', 'contract' ) );
        $this->assertNull( self::get( 'ezpHttpCacheListener', 'storeListenerId' ) );
    }

    /** RR-02 */
    public function testTwoUsersInOneWorkerNeverShareACacheContext()
    {
        $this->requestOfUser14();
        expKernelServiceScope::resetRequest();
        // request B, user 15: a content view of its own
        ezpHttpCacheListener::noteContentView( array( 'node_id' => 2 ), 'full' );
        $view = self::get( 'ezpHttpCacheListener', 'view' );
        $this->assertSame( array( 'result' => array( 'node_id' => 2 ), 'viewMode' => 'full' ), $view, 'not the private page of user 14' );
        $this->assertNotContains( 'mu14', self::get( 'ezpHttpCacheListener', 'extraTags' ), 'never the tag of user 14' );

        $contract = new ezpHttpCacheContract( array( 'enabled' => true, 'secret' => str_repeat( 'k', 64 ), 'dir' => sys_get_temp_dir(),
                                                     'hosts' => array( 'example.org' => 'site' ), 'sessionCookie' => array( 'site' => 'eZSESSID' ),
                                                     'apcu' => false ) );
        $a = $contract->sessionContext( 14, 'sessionofmember14aaaaaaaaaa', 'site' );
        $b = $contract->sessionContext( 15, 'sessionofmember15bbbbbbbbbb', 'site' );
        $this->assertNotSame( $a, $b );
        $this->assertNotSame( $a, $contract->sessionContext( 15, 'sessionofmember14aaaaaaaaaa', 'site' ), 'the user is part of the context' );
        $this->assertNotSame( $a, $contract->sessionContext( 14, 'sessionofmember15bbbbbbbbbb', 'site' ), 'the session is part of the context' );
        expKernelServiceScope::resetRequest();
    }

    /** RR-03 */
    public function testTheUserStateIsForgotten()
    {
        if ( !class_exists( 'eZUser' ) )
            $this->markTestSkipped( 'eZUser is not autoloadable here' );
        $this->assertSame( array( 'eZUser', 'resetRequest' ), expKernelServiceScope::DEFAULT_RESET_HOOKS['user'] );
        $GLOBALS['eZUserGlobalInstance_'] = new stdClass();
        $GLOBALS['eZUserGlobalInstance_14'] = new stdClass();
        self::set( 'eZUser', 'userHasLoggedOut', true );
        self::set( 'eZUser', 'recordingLogout', true );
        self::set( 'eZUser', 'accessUsers', array( 14 => null ) );
        self::set( 'eZUser', 'accessUsersRequest', '1795000000.1' );
        expKernelServiceScope::resetRequest();
        $this->assertArrayNotHasKey( 'eZUserGlobalInstance_', $GLOBALS );
        $this->assertArrayNotHasKey( 'eZUserGlobalInstance_14', $GLOBALS );
        $this->assertFalse( self::get( 'eZUser', 'userHasLoggedOut' ) );
        $this->assertFalse( self::get( 'eZUser', 'recordingLogout' ) );
        $this->assertSame( array(), self::get( 'eZUser', 'accessUsers' ) );
        $this->assertNull( self::get( 'eZUser', 'accessUsersRequest' ) );
    }
}
