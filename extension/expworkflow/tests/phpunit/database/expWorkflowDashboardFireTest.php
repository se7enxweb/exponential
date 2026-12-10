<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Approve from the board. A card's transition fired through the ezjscore server function (the one the
 * Workflow tab calls) moves the instance, writes the history and leaves the card out of its old column.
 * D:add-workflow-review-options/8
 *
 * @group database
 */
class expWorkflowDashboardFireTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_timer', 'expwf_vote', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN ), self::ADMIN, eZUser::NO_SESSION_REGENERATE );
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {
        $_POST = array();
        unset( $_SERVER['REQUEST_METHOD'] );
        parent::tearDown();
    }

    private function board( expWorkflowDashboardQuery $query ): array
    {
        $definitions = array( array( 'identifier' => 'board', 'name' => 'Board', 'stages' => array(
            array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ), array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ) ) );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $user = eZUser::currentUser();
        $transitions = static function ( $card ) use ( $repository, $engine, $user )
        {
            $instance = $repository->loadByUuid( $card['uuid'] );
            $store = new expWorkflowDefinitionStore();
            $row = $store->fetch( 'board', 1 );
            return $engine->availableTransitions( $instance, expWorkflowDefinition::fromJson( $row['body'] ),
                array( 'access' => $user->hasAccessTo( 'expworkflow', 'transition' ), 'userRoleIds' => $user->roleIDList(), 'facts' => array(), 'userId' => self::ADMIN ) );
        };
        return expWorkflowDashboardBoard::build( $definitions, expWorkflowDashboardBoard::filters( array() ), array(),
            static function ( array $request ) use ( $query ) { return $query->page( $request ); }, $transitions,
            static function ( array $ids ) { return array(); }, self::ADMIN, time() );
    }

    public function testApproveFromTheBoardMovesTheInstanceAsTheTabDoes(): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'board', 'name' => 'Board', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ), array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'approve', 'from' => 'review', 'to' => 'done', 'by' => 'person' ) ),
        ) ) ) );
        $definition = $store->fetch( 'board', 1 );
        // the instance row is written by hand, not by start(), which would make the state group
        expWorkflowStateSync::ensure( expWorkflowDefinition::fromJson( $definition['body'] ) );
        $class = eZContentClass::fetchByIdentifier( 'folder' );
        $object = eZContentObject::createWithNodeAssignment( eZContentObjectTreeNode::fetch( 2 ), (int) $class->attribute( 'id' ), 'eng-GB' );
        $object->setAttribute( 'section_id', 1 );
        $object->store();
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, entered ) VALUES ( \'board-1\', '
            . (int) $definition['id'] . ', ' . (int) $object->attribute( 'id' ) . ', ' . (int) $object->attribute( 'current_version' ) . ', \'review\', \'running\', ' . time() . ' )' );

        $query = new expWorkflowDashboardQuery();
        $boards = $this->board( $query );
        $card = $boards[0]['columns'][0]['cards'][0] ?? null;
        self::assertNotNull( $card, 'the card is in the review column' );
        self::assertSame( 'approve', $card['transitions'][0]['id'] );

        // The board's button posts what the tab posts: instance, transition, stage.
        $_POST = array( 'instance' => $card['uuid'], 'transition' => $card['transitions'][0]['id'], 'comment' => '', 'stage' => $card['stage'], 'seen' => '0' );
        $answer = expWorkflowServerFunctions::fire( array() );
        self::assertTrue( $answer['ok'], (string) $answer['error'] );
        self::assertSame( 'done', $answer['stage'] );
        self::assertSame( 'done', ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'board-1' )->stage );

        // "done" is final: the instance is finished, and the board shows running instances only (spec dashboard,
        // "Board per definition"; D:add-workflow-review-options/8), so it leaves the board
        self::assertSame( 'finished', ( new expWorkflowDbInstanceRepository() )->loadByUuid( 'board-1' )->status );
        $after = $this->board( $query );
        self::assertSame( 0, $after[0]['columns'][0]['total'] );
        self::assertSame( 0, $after[0]['columns'][1]['total'] );
        $history = $db->arrayQuery( 'SELECT transition FROM expwf_history' );
        self::assertSame( 'approve', $history[0]['transition'] );
    }
}
