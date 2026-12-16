<?php
/**
 * The set workflows (doc/eng-us/headless/workflows.md) without a database: valid descriptors that name their problems,
 * the set registered and off, only workflow/* (triggers: trigger/*) and never a public request, and the shapes of a
 * process and the overview, built from what the process list of the administration builds.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Workflow\Processlist;

/** A user whose policies a test sets. */
class expApiWorkflowTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

/** A process the process list reads through attribute() only, so it is never looked up. */
class expApiWorkflowTestProcess
{
    private $attributes;

    public function __construct( array $attributes )
    {
        $this->attributes = $attributes;
    }

    public function attribute( $name )
    {
        return isset( $this->attributes[$name] ) ? $this->attributes[$name] : null;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiWorkflowOperationsTest extends PHPUnit\Framework\TestCase
{
    const ALL = array( 'workflows.get', 'workflows.list', 'workflows.process', 'workflows.processes', 'workflows.processes.cancel', 'workflows.triggers' );

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiWorkflowOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        $ids = array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'workflows.' ) === 0; } ) );
        sort( $ids );
        return $ids;
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( self::ALL, self::ids( $catalogue ) );
        $this->assertContains( 'expApiWorkflowOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'workflows', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        foreach ( $catalogue->operations() as $id => $operation )
        {
            if ( strpos( $id, 'workflows.' ) !== 0 )
                continue;
            $this->assertNotEmpty( $operation['problems'], "$id names its problems" );
            $this->assertSame( $id === 'workflows.processes.cancel' ? 'mutation' : 'query', $operation['kind'], "$id" );
        }
        $this->assertSame( 'edit', $catalogue->operation( 'workflows.processes.cancel' )['scope'] );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'workflowsProcessesCancel', $document['paths']['/workflows/processes/{id}/cancel']['post']['operationId'] );
        $this->assertSame( array( 'waiting', 'stopped', 'all' ), $catalogue->operation( 'workflows.processes' )['input']['properties']['status']['enum'],
                           'the filters of the process list' );
    }

    public function testOnlyTheWorkflowModulesAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiWorkflowTestUser( array(), true ), true ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiWorkflowTestUser( array( 'content/read' => 'yes', 'role/*' => 'yes' ) ), false ) ) );
        $this->assertSame( array( 'workflows.triggers' ), self::ids( $catalogue->visibleTo( new expApiWorkflowTestUser( array( 'trigger/*' => 'yes' ) ), false ) ) );
        $workflow = new expApiWorkflowTestUser( array( 'workflow/*' => 'yes' ) );
        $this->assertSame( array_values( array_diff( self::ALL, array( 'workflows.triggers' ) ) ), self::ids( $catalogue->visibleTo( $workflow, false ) ) );
        $admin = new expApiWorkflowTestUser( array( 'workflow/*' => 'yes', 'trigger/*' => 'yes' ) );
        $this->assertSame( self::ALL, self::ids( $catalogue->visibleTo( $admin, false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( $admin, true ) ), 'a public read key never' );
    }

    public function testProcessShapeFromTheProcessList()
    {
        $catalogue = self::catalogue();
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/WorkflowsProcess' ) );
        $now = 1000 + 2 * 86400;
        $process = new expApiWorkflowTestProcess( array( 'id' => 12, 'status' => eZWorkflow::STATUS_DEFERRED_TO_CRON, 'created' => 1000, 'modified' => 1000,
                                                         'workflow_id' => 7, 'event_position' => 1, 'event_status' => eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT,
                                                         'memento_key' => 'secret-key', 'parameter_list' => array( 'object_id' => 77, 'version' => 3, 'user_id' => 14 ) ) );
        $view = Processlist::processView( $process, $now, array( 12 => 40 ) );
        $shape = expApiWorkflowOperations::processShape( $view, true );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $shape, $schema ) );
        $this->assertSame( array( 12, 77, 3, 14, 7, 40, 'cron', true ),
                           array( $shape['id'], $shape['contentId'], $shape['version'], $shape['userId'], $shape['workflowId'], $shape['approvalItemId'],
                                  $shape['status']['key'], $shape['stuck'] ) );
        $this->assertNull( $shape['contentName'], 'a content that is not there has no name' );
        $this->assertStringContainsString( 'collaboration inbox', $shape['waitingFor'] );
        $this->assertStringNotContainsString( 'secret-key', json_encode( $shape ), 'the memento key is never shown' );
        $this->assertSame( '1970-01-01T00:16:40+00:00', $shape['created'] );

        $read = expApiWorkflowOperations::processShape( array( 'object' => array( 'exists' => true, 'name' => 'Draft' ) + $view['object'] ) + $view, true );
        $this->assertSame( 'Draft', $read['contentName'] );
        $hidden = expApiWorkflowOperations::processShape( array( 'object' => array( 'exists' => true, 'name' => 'Draft' ) + $view['object'] ) + $view, false );
        $this->assertNull( $hidden['contentName'], 'only a name the requester may read' );
        $this->assertTrue( $hidden['contentExists'] );
    }

    public function testSummaryShapeAndConnect()
    {
        $catalogue = self::catalogue();
        $schema = $catalogue->resolvable( array( '$ref' => '#/components/schemas/WorkflowsSummary' ) );
        $summary = expApiWorkflowOperations::summaryShape( Processlist::summary( array( eZWorkflow::STATUS_DEFERRED_TO_CRON => 2, eZWorkflow::STATUS_FAILED => 1 ), 500, 500 + 90000 ) );
        $this->assertSame( array(), expJsonSchemaValidator::validate( $summary, $schema ) );
        $this->assertSame( array( 3, 2, 2, 1, 1, true ), array( $summary['total'], $summary['waiting'], $summary['cron'], $summary['stopped'], $summary['failed'], $summary['stuck'] ) );
        $this->assertSame( gmdate( 'c', 500 ), $summary['oldestWaiting'] );
        $none = expApiWorkflowOperations::summaryShape( Processlist::summary( array(), false, 500 ) );
        $this->assertNull( $none['oldestWaiting'] );
        $this->assertSame( 'before', expApiWorkflowOperations::connect( 'pre_publish' ) );
        $this->assertSame( 'after', expApiWorkflowOperations::connect( 'post_publish' ) );
    }
}

?>
