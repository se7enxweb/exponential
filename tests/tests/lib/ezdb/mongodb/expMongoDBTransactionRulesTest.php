<?php
/**
 * The rules of the MongoDB driver's transactions, without a server: where they are used
 * (expMongoWireProfile::transactions()) and what a repeated write may do (expMongoDBTransaction).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb
 */

require_once __DIR__ . '/stubs.php';
require_once __DIR__ . '/../../../../../lib/ezdb/classes/expmongowireprofile.php';
require_once __DIR__ . '/../../../../../lib/ezdb/classes/expmongodbtransaction.php';

#[\PHPUnit\Framework\Attributes\Group('mongodb')]
class expMongoDBTransactionRulesTest extends PHPUnit\Framework\TestCase
{
    public function testWhereTransactionsAreUsed()
    {
        $mongo = expMongoWireProfile::get( 'mongodb' );
        $replicaSet = array( 'setName' => 'rs0', 'logicalSessionTimeoutMinutes' => 30, 'maxWireVersion' => 21 );
        $this->assertSame( array( 'active' => true, 'topology' => 'replicaset', 'reason' => '' ), expMongoWireProfile::transactions( $mongo, $replicaSet ) );
        $this->assertTrue( expMongoWireProfile::transactions( $mongo, array( 'msg' => 'isdbgrid', 'logicalSessionTimeoutMinutes' => 30, 'maxWireVersion' => 21 ) )['active'] );
        $this->assertSame( 'standalone', expMongoWireProfile::transactions( $mongo, array( 'logicalSessionTimeoutMinutes' => 30, 'maxWireVersion' => 21 ) )['reason'] );
        $this->assertSame( 'standalone', expMongoWireProfile::transactions( $mongo, array(), 'enabled' )['reason'], 'the setting cannot give a server what it lacks' );
        $this->assertSame( 'version', expMongoWireProfile::transactions( $mongo, array( 'maxWireVersion' => 8 ) + $replicaSet )['reason'] );
        $this->assertSame( 'setting', expMongoWireProfile::transactions( $mongo, $replicaSet, 'disabled' )['reason'] );
        foreach ( array( 'ferretdb', 'documentdb', 'cosmosdb', 'cosmosdbvcore' ) as $name )
        {
            $this->assertSame( 'profile', expMongoWireProfile::transactions( expMongoWireProfile::get( $name ), $replicaSet )['reason'], $name );
            $this->assertTrue( expMongoWireProfile::transactions( expMongoWireProfile::get( $name ), $replicaSet, 'enabled' )['active'], $name );
        }
    }

    public function testARepeatedWriteOnlyRaisesTheTimeOfTheParents()
    {
        $this->assertSame( array( '$max' => array( 'modified_subnode' => 5 ) ),
                           expMongoDBTransaction::updateForRepeat( 'ezcontentobject_tree', array( '$set' => array( 'modified_subnode' => 5 ) ) ) );
        $this->assertSame( array( '$set' => array( 'depth' => 2 ), '$max' => array( 'modified_subnode' => 5 ) ),
                           expMongoDBTransaction::updateForRepeat( 'ezcontentobject_tree', array( '$set' => array( 'modified_subnode' => 5, 'depth' => 2 ) ) ) );
        $other = array( '$set' => array( 'modified_subnode' => 5 ) );
        $this->assertSame( $other, expMongoDBTransaction::updateForRepeat( 'ezcontentobject', $other ) );
    }

    public function testWhichWritesNeedTheUnchangedDocument()
    {
        $this->assertFalse( expMongoDBTransaction::dependsOnDocument( 'ezcontentobject_tree', array( '$set' => array( 'modified_subnode' => 5 ) ) ) );
        $this->assertFalse( expMongoDBTransaction::dependsOnDocument( 'ezsearch_word', array( '$inc' => array( 'object_count' => 1 ) ) ) );
        $this->assertTrue( expMongoDBTransaction::dependsOnDocument( 'ezcontentobject', array( '$set' => array( 'name' => 'x' ) ) ) );
        $this->assertTrue( expMongoDBTransaction::dependsOnDocument( 'ezcontentobject', array( '$set' => array( 'name' => 'x' ), '$inc' => array( 'n' => 1 ) ) ) );
    }

    public function testTheChecksumLeavesOutOnlyTheVolatileFields()
    {
        $node = array( 'node_id' => 2, 'depth' => 1, 'modified_subnode' => 5 );
        $sum = expMongoDBTransaction::checksum( 'ezcontentobject_tree', array( $node ) );
        $this->assertSame( $sum, expMongoDBTransaction::checksum( 'ezcontentobject_tree', array( array( 'node_id' => 2, 'depth' => 1, 'modified_subnode' => 9 ) ) ) );
        $this->assertNotSame( $sum, expMongoDBTransaction::checksum( 'ezcontentobject_tree', array( array( 'node_id' => 2, 'depth' => 2, 'modified_subnode' => 5 ) ) ) );
        $this->assertNotSame( $sum, expMongoDBTransaction::checksum( 'ezcontentobject_tree', array() ) );
    }
}
