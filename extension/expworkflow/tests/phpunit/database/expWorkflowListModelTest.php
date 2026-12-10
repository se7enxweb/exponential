<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Running instances shown. expWorkflowListModel::rows() gives the published version, the bindings and
 * the number of running instances per stage.
 *
 * @group database
 */
class expWorkflowListModelTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_binding', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
    }

    private function definition( $identifier ): expWorkflowDefinition
    {
        return expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => $identifier, 'name' => 'News article', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'name' => 'Live', 'kind' => 'published' ),
            ),
            // valid, or publish() refuses it: review must lead on and live be reachable
            'transitions' => array( array( 'id' => 'go', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                                    array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ) ),
        ) ) );
    }

    private function instance( $definitionId, $objectId, $stage ): void
    {
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, entered ) VALUES ( \''
            . $db->escapeString( 'list-' . $objectId ) . '\', ' . (int) $definitionId . ', ' . (int) $objectId . ', 1, \''
            . $db->escapeString( $stage ) . '\', \'running\', ' . time() . ' )' );
    }

    public function testRunningInstancesShown(): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( $this->definition( 'list_news' ) );
        $store->publish( 'list_news', 1 );
        $store->save( $this->definition( 'list_news' ) );
        $id = (int) $store->fetch( 'list_news', 1 )['id'];
        $this->instance( $id, 901, 'review' );
        $this->instance( $id, 902, 'review' );
        $this->instance( $id, 903, 'draft' );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'list_news', 'class' => 'article' ) ) );

        $rows = ( new expWorkflowListModel() )->rows();

        self::assertCount( 1, $rows );
        self::assertSame( 1, $rows[0]['published'] );
        self::assertSame( 2, $rows[0]['newest'] );
        self::assertSame( array( 'article' ), $rows[0]['bindings'] );
        $counts = array();
        $names = array();
        foreach ( $rows[0]['stages'] as $s )
        {
            $counts[$s['stage']] = $s['count'];
            $names[$s['stage']] = $s['name'];
        }
        self::assertSame( array( 'draft' => 1, 'review' => 2 ), $counts );
        self::assertSame( array( 'draft' => 'Draft', 'review' => 'Review' ), $names );
        self::assertSame( 0, $rows[0]['older'] );
    }
}
