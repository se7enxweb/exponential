<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtesthideaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestjobaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestmailoutwardaction.php';
require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestchanneloutwardaction.php';

#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * A test run writes nothing: row counts of the workflow tables, object states, collaboration items and the object's
 * versions are equal before and after a run over a definition with every kind of stage. D:add-workflow-outward-action-safeguards/7
 *
 * @group database
 */

class expWorkflowTestRunIsolationTest extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;

    private static $tables = array( 'expwf_instance', 'expwf_history', 'expwf_timer', 'expwf_outward', 'ezcobj_state_link', 'ezcollab_item' );

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        foreach ( self::$tables as $table )
            self::assertNotEmpty( $db->arrayQuery( "SELECT COUNT(*) AS n FROM $table" ), "table $table must exist in the test database" );
        $db->query( 'DELETE FROM expwf_hook' );
        ( new expWorkflowHook( array( 'name' => 'iso-hook', 'url' => 'https://hooks.example/in', 'secret_ref' => 'main',
            'enabled' => true, 'payload_tpl' => '', 'events' => array( array( 'definition' => '*' ) ) ) ) )->save();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
    }

    private function scalar( $sql ): int
    {
        $rows = eZDB::instance()->arrayQuery( $sql );
        return (int) $rows[0]['n'];
    }

    /** Row counts of every table that must stay untouched, plus the object's version count. */
    private function counts( $objectId ): array
    {
        $counts = array();
        foreach ( self::$tables as $table )
            $counts[$table] = $this->scalar( "SELECT COUNT(*) AS n FROM $table" );
        $counts['versions'] = $this->scalar( 'SELECT COUNT(*) AS n FROM ezcontentobject_version WHERE contentobject_id = ' . (int) $objectId );
        return $counts;
    }

    public function testRunOverEveryKindOfStageWritesNothing(): void
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Isolation ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $objectId = (int) $object->attribute( 'id' );

        $registry = new expWorkflowActionRegistry( array( 'hide', 'mail', 'channel', 'job', 'webhook' ), array(
            'hide' => 'expWorkflowHideAction', 'mail' => 'expWorkflowTestMailOutwardAction',
            'channel' => 'expWorkflowTestChannelOutwardAction', 'job' => 'expWorkflowTestJobAction',
            'webhook' => 'expWorkflowWebhookAction' ) );
        $definition = new expWorkflowDefinition( array(
            'identifier' => 'expwf_iso', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft' ),
                array( 'id' => 'expiry', 'on_enter' => array( array( 'action' => 'hide' ) ) ),
                array( 'id' => 'series', 'on_enter' => array( array( 'action' => 'mail', 'users' => array( 3, 4 ) ) ) ),
                array( 'id' => 'posted', 'on_enter' => array(
                    array( 'action' => 'channel', 'channels' => array( 'a' ) ),
                    array( 'action' => 'webhook', 'params' => array( 'hook' => 'iso-hook' ) ) ) ),
                array( 'id' => 'working', 'on_enter' => array( array( 'action' => 'job' ) ) ),
                array( 'id' => 'ok' ), array( 'id' => 'late' ),
            ),
            'transitions' => array(
                array( 'id' => 'expire', 'from' => 'draft', 'to' => 'expiry', 'by' => 'person' ),
                array( 'id' => 'start_series', 'from' => 'expiry', 'to' => 'series', 'by' => 'person' ),
                array( 'id' => 'post', 'from' => 'series', 'to' => 'posted', 'by' => 'person' ),
                array( 'id' => 'work', 'from' => 'posted', 'to' => 'working', 'by' => 'person' ),
                array( 'id' => 'finished', 'from' => 'working', 'to' => 'ok', 'by' => 'job', 'on' => 'done' ),
                array( 'id' => 'later', 'from' => 'ok', 'to' => 'late', 'by' => 'timer', 'at' => array( 'after' => 'PT1H' ) ),
            ),
        ) );

        $before = $this->counts( $objectId );
        $queue = new expWorkflowArrayQueue();
        $result = ( new expWorkflowTestRun( $registry, $queue ) )->run( $definition, $objectId,
            array( 'expire', 'start_series', 'post', 'work', 'done', 'later' ), eZUser::fetch( self::SYSTEM_USER ) );
        $after = $this->counts( $objectId );

        // Not vacuous: the whole path ran, and every kind of action was listed.
        self::assertArrayNotHasKey( 'error', $result );
        self::assertSame( 'late', $result['stage'] );
        self::assertCount( 6, $result['steps'] );
        $actions = array();
        foreach ( $result['steps'] as $step )
        {
            foreach ( $step['actions'] as $row )
                $actions[] = $row['action'];
        }
        sort( $actions );
        self::assertSame( array( 'channel', 'hide', 'job', 'mail', 'webhook' ), $actions );
        self::assertSame( 1, count( $queue->jobs ), 'only the mail to the tester is enqueued' );

        self::assertSame( $before, $after, 'a test run must not write to the database' );
    }
}
