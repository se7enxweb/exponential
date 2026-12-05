<?php
/**
 * The set notifications (expApiNotificationOperations, doc/eng-us/headless/notifications.md) without a database: the
 * set is valid, internal, needs usernotification/use and is off by default; a row of the feed is answered with its
 * date in ISO 8601 and the type's label.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiNotificationOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'notifications', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiNotificationOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiNotificationOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'notifications.dismiss', 'notifications.get', 'notifications.list', 'notifications.markAllRead', 'notifications.markRead',
                                  'notifications.types', 'notifications.unreadCount' ), array_keys( $catalogue->operations() ) );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            $this->assertSame( array( 'usernotification', 'use' ), $operation['policy'], $id );
            $this->assertTrue( $operation['internal'], $id );
        }
        $this->assertSame( 'DELETE', $catalogue->operation( 'notifications.dismiss' )['method'] );
        $this->assertSame( 'read', $catalogue->operation( 'notifications.markRead' )['scope'], 'a read key may mark its own notifications read' );
    }

    public function testARow()
    {
        $row = array( 'id' => 3, 'type' => 'workflow.stage_entered', 'source' => 'expworkflow', 'reference' => 'r2', 'created' => 1796400000, 'read' => false,
                      'title' => 'Stage entered', 'text' => 'Article "News" entered review.', 'url' => '/content/view/full/2', 'label' => '' );
        $shape = expApiNotificationOperations::shape( $row, array( 'workflow.stage_entered' => 'Workflow stage' ) );
        $this->assertSame( 'Workflow stage', $shape['label'] );
        $this->assertSame( gmdate( 'Y-m-d\TH:i:s\Z', 1796400000 ), $shape['created'] );
        $this->assertFalse( $shape['read'] );
        $this->assertSame( array( 'id', 'type', 'label', 'source', 'reference', 'created', 'read', 'title', 'text', 'url' ), array_keys( $shape ) );
    }
}

?>
