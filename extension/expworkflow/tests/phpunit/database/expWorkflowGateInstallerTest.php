<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowGateInstaller against the throwaway database. D:add-workflow-runtime/7
 * Not run yet: needs an exp_test account.
 *
 * @group database
 */
class expWorkflowGateInstallerTest extends expWorkflowDatabaseTestCase
{
    const GATE = 'event_expworkflowgate';

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        eZDB::instance()->query( 'DELETE FROM ezworkflow_event' );
        eZDB::instance()->query( 'DELETE FROM ezworkflow' );
        eZDB::instance()->query( 'DELETE FROM eztrigger' );
    }

    /** @return int workflow id of a trigger workflow holding the given event types */
    private function triggerWith( array $types, $function = 'publish', $module = 'content' )
    {
        $workflow = eZWorkflow::create( 14 );
        $workflow->setAttribute( 'name', 'Approval' );
        $workflow->setAttribute( 'version', 0 );
        $workflow->store();
        $id = (int) $workflow->attribute( 'id' );
        foreach ( array_values( $types ) as $i => $type )
        {
            $event = eZWorkflowEvent::create( $id, $type );
            $event->setAttribute( 'version', 0 );
            $event->setAttribute( 'placement', $i + 1 );
            $event->store();
        }
        eZTrigger::createNew( $module, $function, 'b', $id );
        return $id;
    }

    private function types( $workflowId )
    {
        $types = array();
        foreach ( eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $workflowId, 'version' => 0 ), false ) as $row )
            $types[(int) $row['placement']] = $row['workflow_type_string'];
        ksort( $types );
        return array_values( $types );
    }

    public function testGateIsAppendedAfterTheApprovalAndASecondRunChangesNothing(): void
    {
        $id = $this->triggerWith( array( 'event_ezapprove' ) );
        self::assertSame( 'append', expWorkflowGateInstaller::install() );
        self::assertSame( array( 'event_ezapprove', self::GATE ), $this->types( $id ) );
        $rows = eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $id, 'version' => 0 ), false );
        $placements = array();
        foreach ( $rows as $row )
            $placements[$row['workflow_type_string']] = (int) $row['placement'];
        self::assertSame( 2, $placements[self::GATE] );
        self::assertSame( 'none', expWorkflowGateInstaller::install() );
        self::assertSame( array( 'event_ezapprove', self::GATE ), $this->types( $id ) );
    }

    public function testFreshTriggerWhenNoneExists(): void
    {
        self::assertSame( 'create', expWorkflowGateInstaller::install() );
        $triggers = eZTrigger::fetchList( array( 'module' => 'content', 'function' => 'publish', 'connectType' => 'b' ) );
        self::assertCount( 1, $triggers );
        self::assertSame( array( self::GATE ), $this->types( (int) $triggers[0]->attribute( 'workflow_id' ) ) );
        self::assertSame( 'none', expWorkflowGateInstaller::install() );
        self::assertCount( 1, eZWorkflow::fetchList() ?: array() );
    }

    public function testCheckReportsMissingGateAndChangesNothing(): void
    {
        $id = $this->triggerWith( array( 'event_ezapprove' ) );
        self::assertArrayHasKey( 'gate-missing', expWorkflowGateInstaller::check() );
        self::assertSame( array( 'event_ezapprove' ), $this->types( $id ) );
    }

    public function testCheckReportsADoubledGate(): void
    {
        $id = $this->triggerWith( array( self::GATE, self::GATE ) );
        self::assertArrayHasKey( 'gate-twice', expWorkflowGateInstaller::check() );
        self::assertSame( array( self::GATE, self::GATE ), $this->types( $id ) );
    }

    public function testCheckReportsAMissingSystemUser(): void
    {
        $this->triggerWith( array( self::GATE ) );
        $ini = eZINI::instance( 'expworkflow.ini' );
        $old = $ini->variable( 'Runtime', 'SystemUserID' );
        // the ini instance outlives the class: every later test would act as a user that does not exist
        $ini->setVariable( 'Runtime', 'SystemUserID', '99999999' );
        try
        {
            self::assertArrayHasKey( 'system-user-missing', expWorkflowGateInstaller::check() );
        }
        finally
        {
            $ini->setVariable( 'Runtime', 'SystemUserID', $old );
        }
    }

    const CHANGE = 'event_expworkflowchangegate';

    private function triggerWorkflow( $function )
    {
        $found = eZTrigger::fetchList( array( 'module' => 'content', 'function' => $function, 'connectType' => 'b' ) );
        return $found ? (int) $found[0]->attribute( 'workflow_id' ) : 0;
    }

    public function testChangeGateIsInstalledPerOperationAndASecondRunChangesNothing(): void
    {
        $first = expWorkflowGateInstaller::installOperations( array( 'delete', 'move' ) );
        self::assertSame( array( 'delete' => 'create', 'move' => 'create' ), $first );
        foreach ( array( 'delete', 'move' ) as $function )
            self::assertSame( array( self::CHANGE ), $this->types( $this->triggerWorkflow( $function ) ) );
        self::assertSame( 0, $this->triggerWorkflow( 'hide' ) );
        self::assertSame( 0, $this->triggerWorkflow( 'publish' ) );
        self::assertSame( array( 'delete' => 'none', 'move' => 'none' ), expWorkflowGateInstaller::installOperations( array( 'delete', 'move' ) ) );
        self::assertCount( 2, eZWorkflow::fetchList() ?: array() );
    }

    public function testChangeGateIsAppendedToTheWorkflowOfAnExistingTrigger(): void
    {
        $id = $this->triggerWith( array( 'event_ezapprove' ), 'removelocation' );
        self::assertSame( array( 'removelocation' => 'append' ), expWorkflowGateInstaller::installOperations( array( 'removelocation' ) ) );
        self::assertSame( array( 'event_ezapprove', self::CHANGE ), $this->types( $id ) );
        self::assertSame( array( 'removelocation' => 'none' ), expWorkflowGateInstaller::installOperations( array( 'removelocation' ) ) );
        self::assertSame( array( 'event_ezapprove', self::CHANGE ), $this->types( $id ) );
    }

    public function testOnlyDeleteInstalledReportsTheMoveGateMissingWhenAMoveRuleExists(): void
    {
        expWorkflowGateInstaller::installOperations( array( 'delete' ) );
        eZDB::instance()->query( 'DELETE FROM expwf_binding' );
        eZDB::instance()->query( "INSERT INTO expwf_binding ( wf_identifier, class_identifier, subtree_path, section_id, language_code, operation, priority, enabled )"
            . " VALUES ( 'review', '', '', 0, '', 'move', 0, 1 )" );
        $this->withOperationList( array( 'content_publish', 'content_delete', 'content_move' ), function () {
            self::assertSame( array( 'gate-missing:move' ), array_keys( expWorkflowGateInstaller::check( array(), false ) ) );
            self::assertSame( array( 'gate-missing:move' ), array_keys( expWorkflowGateInstaller::check( array( 'delete' ), false ) ) );
        } );
        eZDB::instance()->query( 'DELETE FROM expwf_binding' );
    }

    public function testCheckReportsADoubledChangeGate(): void
    {
        $this->triggerWith( array( self::CHANGE, self::CHANGE ), 'hide' );
        self::assertArrayHasKey( 'gate-twice:hide', expWorkflowGateInstaller::check( array(), false ) );
    }

    /** Runs fn with the AvailableOperationList[] of workflow.ini replaced, then restores it (the instance outlives the class). */
    private function withOperationList( array $list, callable $fn )
    {
        $ini = eZINI::instance( 'workflow.ini' );
        $old = $ini->variable( 'OperationSettings', 'AvailableOperationList' );
        $ini->setVariable( 'OperationSettings', 'AvailableOperationList', $list );
        try
        {
            return $fn();
        }
        finally
        {
            $ini->setVariable( 'OperationSettings', 'AvailableOperationList', $old );
        }
    }

    public function testCheckReportsAnInstalledChangeGateThatTheKernelDoesNotRun(): void
    {
        expWorkflowGateInstaller::installOperations( array( 'delete' ) );
        $this->withOperationList( array( 'content_publish' ), function () {
            self::assertSame( array( 'operation-unavailable:delete' ), array_keys( expWorkflowGateInstaller::check( array( 'delete' ), false ) ) );
        } );
        $this->withOperationList( array( 'content_publish', 'content_delete' ), function () {
            self::assertSame( array(), expWorkflowGateInstaller::check( array( 'delete' ), false ) );
        } );
    }

    public function testInstallOperationsReportsAFailingOperationAndStillRunsTheOthers(): void
    {
        $errors = array();
        $actions = expWorkflowGateInstaller::installOperations( array( 'nonsense', 'hide' ), 0, $errors );
        self::assertSame( array( 'nonsense' ), array_keys( $errors ) );
        self::assertSame( array( 'hide' => 'create' ), $actions );
    }

    /** @return array exit code and output lines of the install-gate command with these options */
    private function runCommand( array $options ): array
    {
        $lines = array();
        $cli = new class( $lines ) {
            public $lines;
            public function __construct( array &$lines ) { $this->lines = &$lines; }
            public function output( $text ) { $this->lines[] = $text; }
            public function error( $text ) { $this->lines[] = $text; }
        };
        $script = new class { public function usedSiteAccess() { return 'test'; } };
        $command = new expWorkflowCommand();
        foreach ( array( 'cli' => $cli, 'script' => $script, 'options' => $options ) as $name => $value )
            ( new ReflectionProperty( expWorkflowCommand::class, $name ) )->setValue( $command, $value );
        $code = ( new ReflectionMethod( expWorkflowCommand::class, 'cmdInstallGate' ) )->invoke( $command );
        return array( $code, implode( "\n", $lines ) );
    }

    public function testCommandWithOperationsInstallsOnlyThoseAndLeavesThePublishGateOut(): void
    {
        $this->withOperationList( array( 'content_publish', 'content_move' ), function () {
            list( $code, $out ) = $this->runCommand( array( 'operations' => 'move' ) );
            self::assertStringContainsString( 'done: create (move)', $out );
            self::assertStringNotContainsString( 'content/publish', $out );
            self::assertSame( 0, $code, $out );
            self::assertSame( 0, $this->triggerWorkflow( 'publish' ) );
            list( $code, $out ) = $this->runCommand( array( 'operations' => 'move', 'check' => true ) );
            self::assertSame( 0, $code, $out );
            self::assertStringNotContainsString( 'publish', $out );
        } );
    }

    public function testCommandNamesTheMissingOperationListLine(): void
    {
        $this->withOperationList( array( 'content_publish' ), function () {
            list( $code, $out ) = $this->runCommand( array( 'operations' => 'hide' ) );
            self::assertSame( 1, $code );
            self::assertStringContainsString( 'AvailableOperationList[]=content_hide', $out );
        } );
    }

    const ACCOUNT = 'event_expworkflowaccountgate';

    private function userTriggerWorkflow( $function )
    {
        $found = eZTrigger::fetchList( array( 'module' => 'user', 'function' => $function, 'connectType' => 'b' ) );
        return $found ? (int) $found[0]->attribute( 'workflow_id' ) : 0;
    }

    /** D:add-workflow-registration-approval/5 */
    public function testRegisterInstallsBothTriggersAndASecondRunChangesNothing(): void
    {
        $first = expWorkflowGateInstaller::installOperations( array( 'register' ) );
        self::assertSame( array( 'register' => 'create', 'activation' => 'create' ), $first );
        foreach ( array( 'register', 'activation' ) as $function )
            self::assertSame( array( self::ACCOUNT ), $this->types( $this->userTriggerWorkflow( $function ) ) );
        self::assertSame( 0, $this->triggerWorkflow( 'publish' ) );
        self::assertSame( array( 'register' => 'none', 'activation' => 'none' ), expWorkflowGateInstaller::installOperations( array( 'register' ) ) );
        self::assertCount( 2, eZWorkflow::fetchList() ?: array() );
    }

    public function testRegisterCombinesWithChangeOperationsAndAppendsToAnExistingTrigger(): void
    {
        $id = $this->triggerWith( array( 'event_ezapprove' ), 'register', 'user' );
        $actions = expWorkflowGateInstaller::installOperations( array( 'register', 'move' ) );
        self::assertSame( array( 'register' => 'append', 'activation' => 'create', 'move' => 'create' ), $actions );
        self::assertSame( array( 'event_ezapprove', self::ACCOUNT ), $this->types( $id ) );
    }

    public function testCheckReportsMissingAndDoubledAccountGates(): void
    {
        $this->withOperationList( array( 'user_activation' ), function () {
            $problems = expWorkflowGateInstaller::check( array( 'register' ), false );
            self::assertArrayHasKey( 'gate-missing:register', $problems );
            self::assertArrayHasKey( 'gate-missing:activation', $problems );
            expWorkflowGateInstaller::installOperations( array( 'register' ) );
            self::assertSame( array(), expWorkflowGateInstaller::check( array( 'register' ), false ) );
            $workflow = $this->userTriggerWorkflow( 'activation' );
            $event = eZWorkflowEvent::create( $workflow, self::ACCOUNT );
            $event->setAttribute( 'version', 0 );
            $event->setAttribute( 'placement', 2 );
            $event->store();
            self::assertSame( array( 'gate-twice:activation' ), array_keys( expWorkflowGateInstaller::check( array( 'register' ), false ) ) );
        } );
    }

    public function testCheckReportsTheActivationTriggerTheKernelDoesNotRun(): void
    {
        expWorkflowGateInstaller::installOperations( array( 'register' ) );
        $this->withOperationList( array( 'content_publish' ), function () {
            self::assertSame( array( 'operation-unavailable:activation' ), array_keys( expWorkflowGateInstaller::check( array( 'register' ), false ) ) );
        } );
    }

    public function testCommandWithRegisterInstallsBothTriggers(): void
    {
        $this->withOperationList( array( 'user_activation' ), function () {
            list( $code, $out ) = $this->runCommand( array( 'operations' => 'register' ) );
            self::assertStringContainsString( 'done: create (register)', $out );
            self::assertStringContainsString( 'done: create (activation)', $out );
            self::assertSame( 0, $code, $out );
            list( $code, $out ) = $this->runCommand( array( 'operations' => 'register' ) );
            self::assertStringContainsString( 'nothing to do', $out );
            self::assertSame( 0, $code, $out );
        } );
    }

    /** @return int workflow ids of the content/hide/before triggers */
    private function releaseWorkflows()
    {
        return array_map( static function ( $t ) { return (int) $t->attribute( 'workflow_id' ); },
            eZTrigger::fetchList( array( 'module' => 'content', 'function' => 'hide', 'connectType' => 'b' ) ) ?: array() );
    }

    private function withReviewRelease( $value, callable $call )
    {
        $ini = eZINI::instance( 'expworkflow.ini' );
        $old = $ini->hasVariable( 'PublishGate', 'ReviewRelease' ) ? $ini->variable( 'PublishGate', 'ReviewRelease' ) : null;
        $ini->setVariable( 'PublishGate', 'ReviewRelease', $value );
        try
        {
            return $call();
        }
        finally
        {
            if ( $old === null )
                $ini->removeSetting( 'PublishGate', 'ReviewRelease' );
            else
                $ini->setVariable( 'PublishGate', 'ReviewRelease', $old );
        }
    }

    /** The release gets its own workflow in the content/hide/before trigger; a second run changes nothing. */
    public function testReleaseTriggerIsCreatedOnceWithItsOwnWorkflow(): void
    {
        $this->withReviewRelease( 'enabled', function () {
            $publish = $this->triggerWith( array( 'event_ezapprove' ) );
            self::assertSame( 'create', expWorkflowGateInstaller::installRelease() );
            $release = $this->releaseWorkflows();
            self::assertCount( 1, $release );
            self::assertNotSame( $publish, $release[0], 'not the publish workflow: its approval expects a publication' );
            self::assertSame( array( self::GATE ), $this->types( $release[0] ) );
            self::assertSame( expWorkflowGateInstaller::RELEASE_NAME, eZWorkflow::fetch( $release[0] )->attribute( 'name' ) );
            self::assertSame( array( 'event_ezapprove' ), $this->types( $publish ) );
            self::assertSame( 'none', expWorkflowGateInstaller::installRelease() );
            self::assertCount( 1, $this->releaseWorkflows() );
            self::assertSame( array( self::GATE ), $this->types( $release[0] ) );
        } );
    }

    public function testGateIsAppendedToAnExistingHideWorkflow(): void
    {
        $this->withReviewRelease( 'enabled', function () {
            $workflow = eZWorkflow::create( 14 );
            $workflow->setAttribute( 'name', 'Site hide workflow' );
            $workflow->setAttribute( 'version', 0 );
            $workflow->store();
            $id = (int) $workflow->attribute( 'id' );
            eZTrigger::createNew( 'content', 'hide', 'b', $id );
            self::assertSame( 'append', expWorkflowGateInstaller::installRelease() );
            self::assertSame( array( self::GATE ), $this->types( $id ) );
            self::assertSame( 'none', expWorkflowGateInstaller::installRelease() );
        } );
    }

    public function testCheckReportsAMissingReleaseGate(): void
    {
        $this->withReviewRelease( 'enabled', function () {
            $this->triggerWith( array( self::GATE ) );
            self::assertArrayHasKey( 'release-gate-missing', expWorkflowGateInstaller::check() );
            expWorkflowGateInstaller::installRelease();
            self::assertArrayNotHasKey( 'release-gate-missing', expWorkflowGateInstaller::check() );
            self::assertArrayNotHasKey( 'release-operation-unavailable', expWorkflowGateInstaller::check(),
                'expworkflow\'s workflow.ini makes content_hide an operation' );
        } );
    }

    public function testNothingForTheReleaseWhileReviewReleaseIsDisabled(): void
    {
        $this->withReviewRelease( 'disabled', function () {
            $this->triggerWith( array( self::GATE ) );
            self::assertSame( 'none', expWorkflowGateInstaller::installRelease() );
            self::assertSame( array(), $this->releaseWorkflows() );
            self::assertArrayNotHasKey( 'release-gate-missing', expWorkflowGateInstaller::check() );
        } );
    }
}
