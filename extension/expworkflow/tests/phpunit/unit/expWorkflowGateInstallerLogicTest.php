<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Pure decisions of expWorkflowGateInstaller. D:add-workflow-runtime/7
 */

use PHPUnit\Framework\TestCase;

class expWorkflowGateInstallerLogicTest extends TestCase
{
    const GATE = 'event_expworkflowgate';

    private function facts( $events, array $extra = array() )
    {
        return $extra + array(
            'trigger' => $events === null ? null : array( 'workflow_id' => 5, 'events' => $events ),
            'available' => true,
            'systemUser' => array( 'id' => 14, 'exists' => true, 'missing' => array() ),
        );
    }

    public function testNoTriggerCreatesIt(): void
    {
        $facts = $this->facts( null );
        self::assertSame( 'create', expWorkflowGateInstallerLogic::action( $facts ) );
        self::assertArrayHasKey( 'gate-missing', expWorkflowGateInstallerLogic::problems( $facts ) );
    }

    public function testExistingApprovalWorkflowGetsTheGateAppended(): void
    {
        self::assertSame( 'append', expWorkflowGateInstallerLogic::action( $this->facts( array( 'event_ezapprove' ) ) ) );
    }

    public function testWorkflowWithTheGateNeedsNothing(): void
    {
        $facts = $this->facts( array( 'event_ezapprove', self::GATE ) );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::action( $facts ) );
        self::assertSame( array(), expWorkflowGateInstallerLogic::problems( $facts ) );
    }

    public function testDoubledGateIsReportedAndNotInstalledAgain(): void
    {
        $facts = $this->facts( array( self::GATE, self::GATE ) );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::action( $facts ) );
        self::assertSame( array( 'gate-twice' ), array_keys( expWorkflowGateInstallerLogic::problems( $facts ) ) );
    }

    public function testSystemUserProblems(): void
    {
        $missing = $this->facts( array( self::GATE ), array( 'systemUser' => array( 'id' => 99, 'exists' => false, 'missing' => array() ) ) );
        self::assertSame( array( 'system-user-missing' ), array_keys( expWorkflowGateInstallerLogic::problems( $missing ) ) );
        $states = $this->facts( array( self::GATE ), array( 'systemUser' => array( 'id' => 14, 'exists' => true, 'missing' => array( 'wf_a/draft' ) ) ) );
        $problems = expWorkflowGateInstallerLogic::problems( $states );
        self::assertSame( array( 'system-user-states' ), array_keys( $problems ) );
        self::assertStringContainsString( 'wf_a/draft', $problems['system-user-states'] );
    }

    public function testUnavailableEventTypeIsReported(): void
    {
        $problems = expWorkflowGateInstallerLogic::problems( $this->facts( array( self::GATE ), array( 'available' => false ) ) );
        self::assertSame( array( 'event-type-unavailable' ), array_keys( $problems ) );
    }

    public function testCommandIsRegistered(): void
    {
        self::assertArrayHasKey( 'install-gate', expWorkflowCommand::COMMANDS );
        self::assertSame( '[check][operations:]', expWorkflowCommand::COMMANDS['install-gate'][1] );
        self::assertArrayHasKey( 'operations', expWorkflowCommand::COMMANDS['install-gate'][2] );
        self::assertArrayHasKey( 'check', expWorkflowCommand::COMMANDS['install-gate'][2] );
        self::assertFileExists( dirname( __DIR__, 3 ) . '/bin/php/install-gate.php' );
    }

    public function testEventTypePerFunction(): void
    {
        self::assertSame( self::GATE, expWorkflowGateInstallerLogic::eventType() );
        self::assertSame( self::GATE, expWorkflowGateInstallerLogic::eventType( 'publish' ) );
        foreach ( array( 'delete', 'move', 'hide', 'removelocation' ) as $function )
            self::assertSame( 'event_expworkflowchangegate', expWorkflowGateInstallerLogic::eventType( $function ) );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowGateInstallerLogic::eventType( 'nonsense' );
    }

    public function testChangeGateIsCountedOnlyForChangeFunctions(): void
    {
        $events = array( self::GATE, 'event_expworkflowchangegate' );
        self::assertSame( 1, expWorkflowGateInstallerLogic::gateCount( $events ) );
        self::assertSame( 1, expWorkflowGateInstallerLogic::gateCount( $events, 'move' ) );
        self::assertSame( 'append', expWorkflowGateInstallerLogic::action( $this->facts( array( self::GATE ) ), 'delete' ) );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::action( $this->facts( $events ), 'delete' ) );
        self::assertSame( 'create', expWorkflowGateInstallerLogic::action( $this->facts( null ), 'hide' ) );
    }

    public function testChangeFunctionProblemsNameTheFunctionAndSkipTheSystemUser(): void
    {
        $facts = $this->facts( array( 'event_ezapprove' ), array( 'available' => false, 'operationAvailable' => true, 'systemUser' => array( 'id' => 9, 'exists' => false, 'missing' => array() ) ) );
        $problems = expWorkflowGateInstallerLogic::problems( $facts, 'move' );
        self::assertSame( array( 'gate-missing', 'event-type-unavailable' ), array_keys( $problems ) );
        self::assertStringContainsString( 'content/move/before', $problems['gate-missing'] );
        self::assertStringContainsString( 'event_expworkflowchangegate', $problems['event-type-unavailable'] );
        $twice = expWorkflowGateInstallerLogic::problems( $this->facts( array( 'event_expworkflowchangegate', 'event_expworkflowchangegate' ), array( 'operationAvailable' => true ) ), 'removelocation' );
        self::assertSame( array( 'gate-twice' ), array_keys( $twice ) );
    }

    public function testParseOperations(): void
    {
        self::assertSame( array( 'delete', 'move' ), expWorkflowGateInstallerLogic::parseOperations( 'delete, move,delete' ) );
        foreach ( array( '', 'publish', 'delete,copy' ) as $bad )
        {
            try
            {
                expWorkflowGateInstallerLogic::parseOperations( $bad );
                self::fail( "'$bad' must be refused" );
            }
            catch ( InvalidArgumentException $e )
            {
                self::assertStringContainsString( '--operations', $e->getMessage() );
            }
        }
    }

    public function testCheckedFunctionsAreRequestedOrWithARuleOrInstalled(): void
    {
        $installed = array( 'delete' => $this->facts( array( 'event_expworkflowchangegate' ) ), 'move' => $this->facts( null ) );
        self::assertSame( array( 'publish' ), expWorkflowGateInstallerLogic::checkedFunctions( array(), array( '', 'publish' ), array() ) );
        self::assertSame( array( 'publish', 'delete', 'move' ), expWorkflowGateInstallerLogic::checkedFunctions( array(), array( 'move' ), $installed ) );
        self::assertSame( array( 'hide' ), expWorkflowGateInstallerLogic::checkedFunctions( array( 'hide' ), array(), array(), false ) );
    }

    public function testChangeGateNeedsTheOperationListEntry(): void
    {
        $events = array( 'event_expworkflowchangegate' );
        self::assertSame( array(), expWorkflowGateInstallerLogic::problems( $this->facts( $events, array( 'operationAvailable' => true ) ), 'delete' ) );
        $problems = expWorkflowGateInstallerLogic::problems( $this->facts( $events, array( 'operationAvailable' => false ) ), 'delete' );
        self::assertSame( array( 'operation-unavailable' ), array_keys( $problems ) );
        self::assertStringContainsString( 'content_delete', $problems['operation-unavailable'] );
        self::assertArrayHasKey( 'operation-unavailable', expWorkflowGateInstallerLogic::problems( $this->facts( $events ), 'delete' ) );
        self::assertArrayNotHasKey( 'operation-unavailable', expWorkflowGateInstallerLogic::problems( $this->facts( array( self::GATE ) ) ) );
        self::assertSame( 'AvailableOperationList[]=content_move', expWorkflowGateInstallerLogic::operationListLine( 'move' ) );
    }

    public function testSystemUserProblemsStandAlone(): void
    {
        self::assertSame( array(), expWorkflowGateInstallerLogic::systemUserProblems( array( 'id' => 14, 'exists' => true, 'missing' => array() ) ) );
        self::assertSame( array( 'system-user-missing' ), array_keys( expWorkflowGateInstallerLogic::systemUserProblems( null ) ) );
    }

    const ACCOUNT = 'event_expworkflowaccountgate';

    /** D:add-workflow-registration-approval/5 */
    public function testRegisterInstallsTheAccountGateOnTwoUserTriggers(): void
    {
        self::assertSame( array( 'register', 'activation' ), expWorkflowGateInstallerLogic::triggerFunctions( 'register' ) );
        self::assertSame( array( 'move' ), expWorkflowGateInstallerLogic::triggerFunctions( 'move' ) );
        foreach ( array( 'register', 'activation' ) as $function )
        {
            self::assertSame( self::ACCOUNT, expWorkflowGateInstallerLogic::eventType( $function ) );
            self::assertSame( 'user', expWorkflowGateInstallerLogic::module( $function ) );
            self::assertSame( 'create', expWorkflowGateInstallerLogic::action( $this->facts( null ), $function ) );
            self::assertSame( 'append', expWorkflowGateInstallerLogic::action( $this->facts( array( 'event_ezapprove' ) ), $function ) );
            self::assertSame( 'none', expWorkflowGateInstallerLogic::action( $this->facts( array( self::ACCOUNT ) ), $function ) );
        }
        self::assertSame( 'content', expWorkflowGateInstallerLogic::module( 'move' ) );
        self::assertSame( array( 'register', 'move' ), expWorkflowGateInstallerLogic::parseOperations( 'register,move,register' ) );
    }

    public function testAccountProblemsNameTheUserTrigger(): void
    {
        $missing = expWorkflowGateInstallerLogic::problems( $this->facts( null, array( 'available' => false ) ), 'register' );
        self::assertSame( array( 'gate-missing', 'event-type-unavailable' ), array_keys( $missing ) );
        self::assertStringContainsString( 'user/register/before', $missing['gate-missing'] );
        self::assertStringContainsString( self::ACCOUNT, $missing['event-type-unavailable'] );
        $twice = expWorkflowGateInstallerLogic::problems( $this->facts( array( self::ACCOUNT, self::ACCOUNT ), array( 'operationAvailable' => true ) ), 'activation' );
        self::assertSame( array( 'gate-twice' ), array_keys( $twice ) );
        self::assertStringContainsString( 'user/activation/before', $twice['gate-twice'] );
    }

    /** The kernel runs user/register without a list entry, the activation view only with user_activation. */
    public function testOnlyTheActivationTriggerNeedsTheOperationListEntry(): void
    {
        self::assertSame( array(), expWorkflowGateInstallerLogic::problems( $this->facts( array( self::ACCOUNT ) ), 'register' ) );
        $problems = expWorkflowGateInstallerLogic::problems( $this->facts( array( self::ACCOUNT ), array( 'operationAvailable' => false ) ), 'activation' );
        self::assertSame( array( 'operation-unavailable' ), array_keys( $problems ) );
        self::assertStringContainsString( 'user_activation', $problems['operation-unavailable'] );
        self::assertSame( array(), expWorkflowGateInstallerLogic::problems( $this->facts( array( self::ACCOUNT ), array( 'operationAvailable' => true ) ), 'activation' ) );
        self::assertSame( 'AvailableOperationList[]=user_activation', expWorkflowGateInstallerLogic::operationListLine( 'activation' ) );
    }

    public function testCheckedFunctionsCoverBothAccountTriggers(): void
    {
        self::assertSame( array( 'register', 'activation' ), expWorkflowGateInstallerLogic::checkedFunctions( array( 'register' ), array(), array(), false ) );
        self::assertSame( array( 'publish', 'register', 'activation' ), expWorkflowGateInstallerLogic::checkedFunctions( array(), array( 'register' ), array() ) );
        $installed = array( 'activation' => $this->facts( array( self::ACCOUNT ) ) );
        self::assertSame( array( 'register', 'activation' ), expWorkflowGateInstallerLogic::checkedFunctions( array(), array(), $installed, false ) );
    }

    /** installRelease() acts only while ReviewRelease is enabled. */
    public function testReleaseActionFollowsReviewRelease(): void
    {
        $gate = array( self::GATE );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::releaseAction( $this->facts( $gate ) ), 'absent counts as disabled' );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::releaseAction( $this->facts( $gate, array( 'reviewRelease' => false ) ) ) );
        self::assertSame( 'create', expWorkflowGateInstallerLogic::releaseAction( $this->facts( $gate, array( 'reviewRelease' => true, 'releaseTrigger' => null ) ) ) );
        self::assertSame( 'append', expWorkflowGateInstallerLogic::releaseAction( $this->facts( $gate, array( 'reviewRelease' => true,
            'releaseTrigger' => array( 'workflow_id' => 7, 'events' => array( 'event_other' ) ) ) ) ) );
        self::assertSame( 'none', expWorkflowGateInstallerLogic::releaseAction( $this->facts( $gate, array( 'reviewRelease' => true,
            'releaseTrigger' => array( 'workflow_id' => 7, 'events' => $gate ) ) ) ) );
    }

    public function testReleaseProblems(): void
    {
        $gate = array( self::GATE );
        self::assertSame( array( 'release-gate-missing' ), array_keys( expWorkflowGateInstallerLogic::problems(
            $this->facts( $gate, array( 'reviewRelease' => true, 'releaseTrigger' => null, 'hideOperation' => true ) ) ) ) );
        self::assertSame( array( 'release-gate-twice' ), array_keys( expWorkflowGateInstallerLogic::problems(
            $this->facts( $gate, array( 'reviewRelease' => true, 'hideOperation' => true,
                'releaseTrigger' => array( 'workflow_id' => 7, 'events' => array( self::GATE, self::GATE ) ) ) ) ) ) );
        self::assertSame( array( 'release-operation-unavailable' ), array_keys( expWorkflowGateInstallerLogic::problems(
            $this->facts( $gate, array( 'reviewRelease' => true, 'hideOperation' => false,
                'releaseTrigger' => array( 'workflow_id' => 7, 'events' => $gate ) ) ) ) ) );
        self::assertSame( array(), expWorkflowGateInstallerLogic::problems(
            $this->facts( $gate, array( 'reviewRelease' => false, 'releaseTrigger' => null, 'hideOperation' => false ) ) ) );
    }
}

