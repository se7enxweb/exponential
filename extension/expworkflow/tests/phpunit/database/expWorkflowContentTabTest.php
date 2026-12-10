<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Scenario: Waiting for a job. The tab rows on the database repository: the current stage "AI draft" and the link
 * expqueue/job/<uuid>; "Start workflow" only with expworkflow/start; transitions limited to availableTransitions().
 * D:add-workflow-admin-ui/7
 *
 * @group database
 */
class expWorkflowContentTabTest extends expWorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_binding', 'expwf_definition' ) as $table )
            eZDB::instance()->query( 'DELETE FROM ' . $table );
    }

    private function definition(): expWorkflowDefinition
    {
        return expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'tab_news', 'name' => 'News', 'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ),
                array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ),
                array( 'id' => 'rights', 'name' => 'Rights check', 'kind' => 'waiting' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'ai', 'by' => 'person' ),
                array( 'id' => 'done', 'from' => 'ai', 'to' => 'review', 'by' => 'job' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'roles' => array( 4 ) ),
                array( 'id' => 'back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
                array( 'id' => 'cleared', 'from' => 'rights', 'to' => 'review', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
            ),
        ) ) );
    }

    private function tab( ?callable $nodeName = null, ?callable $stateName = null, ?callable $versionFacts = null, ?callable $attributeName = null ): expWorkflowContentTab
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( $this->definition() );
        // published by hand: the job stage "ai" has no job action, so publish() would refuse the fixture, and the tab
        // reads only the published version
        eZDB::instance()->query( "UPDATE expwf_definition SET status = 'published' WHERE identifier = 'tab_news' AND def_version = 1" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array( 'definition' => 'tab_news', 'class' => 'article' ) ) );
        $db = eZDB::instance();
        $repository = new expWorkflowDbInstanceRepository();
        return new expWorkflowContentTab( $repository, new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() ),
            static function ( $id ) use ( $db ) {
                $r = $db->arrayQuery( 'SELECT identifier, def_version, body FROM expwf_definition WHERE id = ' . (int) $id );
                return $r ? array( 'identifier' => $r[0]['identifier'], 'version' => (int) $r[0]['def_version'], 'definition' => expWorkflowDefinition::fromJson( $r[0]['body'] ) ) : null;
            },
            static function ( $identifier ) use ( $store ) {
                $row = $store->fetch( $identifier );
                return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
            },
            static function () { return ( new expWorkflowBindingStore() )->listRules(); }, null, 10, $nodeName, $stateName, null, 50, $versionFacts, $attributeName );
    }

    private function instance( int $version, string $stage, string $waitJob = '' ): void
    {
        $db = eZDB::instance();
        $id = (int) ( new expWorkflowDefinitionStore() )->fetch( 'tab_news', 1 )['id'];
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, wait_job, entered ) VALUES ( \'tab-' . $version . '\', '
            . $id . ', 801, ' . $version . ', \'' . $db->escapeString( $stage ) . '\', \'running\', \'' . $db->escapeString( $waitJob ) . '\', ' . time() . ' )' );
    }

    private function user( array $extra = array() ): array
    {
        return $extra + array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ), 'startAccess' => array( 'accessWord' => 'yes' ),
                               'userRoleIds' => array(), 'canViewJobs' => true );
    }

    public function testWaitingForAJob(): void
    {
        $tab = $this->tab();
        $this->instance( 2, 'ai', 'job-abc' );
        $rows = $tab->rows( 801, array( array( 'version' => 2, 'status' => 0, 'creator' => 9 ) ), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'AI draft', $rows['instances'][0]['stageName'] );
        self::assertSame( 'expqueue/job/job-abc', $rows['instances'][0]['jobUrl'] );
    }

    /** Scenario: Waiting for rights. D:add-workflow-object-state-trigger/10 */
    public function testWaitingForRights(): void
    {
        $tab = $this->tab( null, static function ( $group, $state ) { return array( 'Rights', 'Cleared' ); } );
        $this->instance( 2, 'rights' );
        $rows = $tab->rows( 801, array( array( 'version' => 2, 'status' => 0, 'creator' => 9 ) ), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'Rights check', $rows['instances'][0]['stageName'] );
        self::assertSame( 'Rights: Cleared', $rows['instances'][0]['waitsFor'][0]['text'] );
    }

    /** Scenario: Missing alternative text. D:add-workflow-condition-transitions/7 */
    public function testWaitingForAltText(): void
    {
        // a definition of its own: the condition transition needs a bound class, which would make tab_news unstartable
        $store = new expWorkflowDefinitionStore();
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'tab_cond', 'name' => 'Cond', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'content', 'name' => 'Complete content', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'complete', 'from' => 'content', 'to' => 'done', 'by' => 'condition',
                                           'when' => array( 'all' => array( array( 'test' => 'alt_text', 'attribute' => 'image' ) ) ) ) ),
        ) ) ) );
        $db = eZDB::instance();
        $db->query( "UPDATE expwf_definition SET status = 'published' WHERE identifier = 'tab_cond' AND def_version = 1" );
        $id = (int) $store->fetch( 'tab_cond', 1 )['id'];
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, wait_job, entered ) VALUES ( \'cond-2\', '
            . $id . ', 801, 2, \'content\', \'running\', \'\', ' . time() . ' )' );
        $tab = $this->tab( null, null, static function () { return array( 'attributes' => array( 'image' => array( 'filled' => true, 'alt_text' => false ) ), 'related' => array() ); },
            static function ( $class, $attribute ) { return 'Image'; } );
        $rows = $tab->rows( 801, array( array( 'version' => 2, 'status' => 0, 'creator' => 9 ) ), array( 'class' => 'article' ), $this->user() );
        $waits = array_values( array_filter( $rows['instances'][0]['waitsFor'], static function ( $w ) { return $w['kind'] === 'condition'; } ) );
        // worded in the kernel's locale
        self::assertCount( 1, $waits );
        self::assertStringStartsWith( 'Image: ', $waits[0]['text'] );
    }

    /** Scenario: Tab of a waiting instance. D:add-workflow-inbound-callbacks/10 */
    public function testWaitingForAnExternalSystem(): void
    {
        $store = new expWorkflowDefinitionStore();
        $store->save( expWorkflowDefinition::fromJson( json_encode( array(
            'identifier' => 'tab_cb', 'name' => 'Callback', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'wait', 'name' => 'Translating', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'ready', 'name' => 'Translation ready', 'from' => 'wait', 'to' => 'done', 'by' => 'callback', 'hook' => 'translator', 'expires' => 'P2D' ) ),
        ) ) ) );
        $db = eZDB::instance();
        $db->query( "UPDATE expwf_definition SET status = 'published' WHERE identifier = 'tab_cb' AND def_version = 1" );
        $id = (int) $store->fetch( 'tab_cb', 1 )['id'];
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, wait_job, entered ) VALUES ( \'cb-2\', '
            . $id . ', 801, 2, \'wait\', \'running\', \'\', 5000 )' );
        $rows = $this->tab()->rows( 801, array( array( 'version' => 2, 'status' => 0, 'creator' => 9 ) ), array( 'class' => 'article' ), $this->user() );
        $callbacks = $rows['instances'][0]['callbacks'];
        self::assertCount( 1, $callbacks );
        self::assertSame( array( 'translator', 'Translation ready', 5000 + 2 * 86400 ), array( $callbacks[0]['hook'], $callbacks[0]['transitionName'], $callbacks[0]['expiresAt'] ) );
    }

    /** Scenario: Tab of a held move. D:add-workflow-content-change-gates/9 */
    public function testTabOfAHeldMove(): void
    {
        $tab = $this->tab( static function ( $id ) { return $id === 12 ? 'Press' : ''; } );
        $this->instance( 2, 'review' );
        eZDB::instance()->query( "UPDATE expwf_instance SET operation = 'move', operation_args = '" . eZDB::instance()->escapeString( json_encode( array( 'node_id' => 4, 'new_parent_node_id' => 12 ) ) ) . "' WHERE uuid = 'tab-2'" );
        $rows = $tab->rows( 801, array(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'move', $rows['instances'][0]['operation'] );
        // worded in the kernel's locale; the parent name is resolved through the lookup
        self::assertStringContainsString( 'Press', $rows['instances'][0]['operationText'] );
        self::assertSame( 'Review', $rows['instances'][0]['stageName'] );
    }

    public function testStartOfferedOnlyWithStartPolicy(): void
    {
        $tab = $this->tab();
        $versions = array( array( 'version' => 5, 'status' => 0, 'creator' => 9 ) );
        $facts = array( 'class' => 'article' );
        self::assertTrue( $tab->rows( 801, $versions, $facts, $this->user() )['drafts'][0]['canStart'] );
        self::assertFalse( $tab->rows( 801, $versions, $facts, $this->user( array( 'startAccess' => array( 'accessWord' => 'no' ) ) ) )['drafts'][0]['canStart'] );
    }

    public function testTransitionsLimitedToAvailableTransitions(): void
    {
        $tab = $this->tab();
        $this->instance( 2, 'review' );
        $versions = array( array( 'version' => 2, 'status' => 0, 'creator' => 9 ) );
        $rows = $tab->rows( 801, $versions, array( 'class' => 'article' ), $this->user( array( 'userRoleIds' => array( 5 ) ) ) );
        self::assertSame( array( 'back' ), array_column( $rows['instances'][0]['transitions'], 'id' ), 'approve needs role 4' );
    }

    /** Scenario: Tab of a translation (parent link read from the table). D:add-workflow-translation-join/8 */
    public function testATranslationInstanceNamesItsSourceRound(): void
    {
        $tab = $this->tab();
        $db = eZDB::instance();
        $id = (int) ( new expWorkflowDefinitionStore() )->fetch( 'tab_news', 1 )['id'];
        $this->instance( 2, 'review' );
        $parent = $db->arrayQuery( 'SELECT id, entered FROM expwf_instance WHERE obj_version = 2 AND object_id = 801' )[0];
        $db->query( 'INSERT INTO expwf_instance ( uuid, definition_id, object_id, obj_version, stage, status, language_code, parent_id, parent_entered, entered ) VALUES ( \'tab-3\', '
            . $id . ', 801, 3, \'ai\', \'running\', \'fre-FR\', ' . (int) $parent['id'] . ', ' . (int) $parent['entered'] . ', ' . time() . ' )' );
        $rows = $tab->rows( 801, array( array( 'version' => 3, 'status' => 0, 'creator' => 9 ), array( 'version' => 2, 'status' => 0, 'creator' => 9 ) ), array( 'class' => 'article' ), $this->user() );
        $byVersion = array();
        foreach ( $rows['instances'] as $row )
            $byVersion[$row['version']] = $row;
        self::assertSame( array( 'version' => 2, 'stageName' => 'Review' ), $byVersion[3]['parent'] );
        self::assertNull( $byVersion[2]['parent'] );
        self::assertNull( $byVersion[2]['round'], 'no join in this definition' );
    }
}
