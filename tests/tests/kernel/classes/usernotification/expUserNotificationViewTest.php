<?php
/**
 * The view of a notification for one viewer: a name is only ever loaded for content that exists and that the viewer may
 * read, and the answer is injectable so no database is needed.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */
class expUserNotificationViewTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        $dir = dirname( __DIR__, 5 ) . '/kernel/classes/usernotification/';
        require_once $dir . 'expusernotificationview.php';
    }

    private function view( $state, array &$nameCalls )
    {
        return new expUserNotificationView( 7,
            function ( $objectId, $viewerId ) use ( $state ) { return $state; },
            function ( $objectId ) use ( &$nameCalls ) { $nameCalls[] = $objectId; return 'Article ' . $objectId; } );
    }

    public function testReadableContentGivesItsName()
    {
        $calls = array();
        $view = $this->view( 'readable', $calls );
        $this->assertSame( 'readable', $view->state( 55 ) );
        $this->assertSame( 'Article 55', $view->objectName( 55 ) );
        $this->assertTrue( $view->mayLink( 55 ) );
        $this->assertSame( 7, $view->viewerId() );
    }

    public function testGoneContentHasNoNameAndNoLink()
    {
        $calls = array();
        $view = $this->view( 'gone', $calls );
        $this->assertSame( 'gone', $view->state( 55 ) );
        $this->assertNull( $view->objectName( 55 ) );
        $this->assertFalse( $view->mayLink( 55 ) );
        $this->assertStringContainsString( 'no longer exists', $view->stateNote( 55 ) );
        $this->assertSame( array(), $calls, 'no name may be loaded for a gone object' );
    }

    public function testUnreadableContentHasNoNameAndNoLink()
    {
        $calls = array();
        $view = $this->view( 'hidden', $calls );
        $this->assertSame( 'hidden', $view->state( 55 ) );
        $this->assertNull( $view->objectName( 55 ) );
        $this->assertFalse( $view->mayLink( 55 ) );
        $this->assertSame( array(), $calls, 'no name may be loaded for an unreadable object' );
    }

    public function testNotificationWithoutContentIsNone()
    {
        $calls = array();
        $view = $this->view( 'readable', $calls );
        $this->assertSame( 'none', $view->state( 0 ) );
        $this->assertNull( $view->objectName( 0 ) );
        $this->assertFalse( $view->mayLink( 0 ) );
        $this->assertSame( '', $view->stateNote( 0 ) );
    }

    public function testResolverAnswerOutsideTheKnownStatesFailsClosed()
    {
        $calls = array();
        $view = $this->view( 'whatever', $calls );
        $this->assertSame( 'hidden', $view->state( 55 ) );
        $this->assertNull( $view->objectName( 55 ) );
    }

    public function testAThrowingResolverFailsClosed()
    {
        $view = new expUserNotificationView( 7, function () { throw new RuntimeException( 'x' ); }, function () { return 'n'; } );
        $this->assertSame( 'hidden', $view->state( 55 ) );
        $this->assertNull( $view->objectName( 55 ) );
    }
}
