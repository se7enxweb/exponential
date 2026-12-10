<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The command table of expWorkflowCommand and its kernel-free helpers. D:add-workflow-runtime/12
 */

use PHPUnit\Framework\TestCase;

class expWorkflowCommandTest extends TestCase
{
    /** command => option names of D12 */
    private const D12 = array(
        'install-schema' => array( 'install', 'check', 'print', 'write-files' ),
        'install-gate' => array( 'check', 'operations' ),
        'import-definition' => array( 'file', 'publish' ),
        'start' => array( 'object', 'version', 'user' ),
        'fire' => array( 'instance', 'transition', 'user', 'note' ),
        'show' => array( 'object', 'version' ),
        'migrate' => array( 'identifier', 'to', 'dry-run', 'user' ),
        'import' => array( 'from', 'dry-run' ),
        'cancel' => array( 'comment' ),
    );

    private static function optionNames( $spec ): array
    {
        preg_match_all( '/\[([a-z-]+):?\]/', $spec, $m );
        return $m[1];
    }

    public function testEveryD12CommandIsListedWithItsOptions(): void
    {
        foreach ( self::D12 as $name => $options )
        {
            self::assertArrayHasKey( $name, expWorkflowCommand::COMMANDS, $name );
            $entry = expWorkflowCommand::COMMANDS[$name];
            self::assertSame( $options, self::optionNames( $entry[1] ), "options of $name" );
            self::assertSame( $options, array_keys( $entry[2] ), "help of $name" );
            self::assertNotSame( '', $entry[0] );
        }
    }

    public function testValuedOptionsHaveOneColonNeverTwo(): void
    {
        foreach ( expWorkflowCommand::COMMANDS as $name => $entry )
            self::assertStringNotContainsString( '::', $entry[1], $name );
        self::assertSame( '[file:][publish]', expWorkflowCommand::COMMANDS['import-definition'][1] );
    }

    public function testEveryCommandFileOnlyCallsMain(): void
    {
        foreach ( array_keys( expWorkflowCommand::COMMANDS ) as $name )
        {
            $file = dirname( __DIR__, 3 ) . "/bin/php/$name.php";
            self::assertFileExists( $file );
            $code = file_get_contents( $file );
            self::assertSame( 1, preg_match_all( '/expWorkflowCommand::main\(/', $code ), $name );
            self::assertStringContainsString( "expWorkflowCommand::main( '$name' );", $code );
            self::assertMatchesRegularExpression( '/Copyright CJW Network (- Coolscreen\.de, JAC Systeme GmbH, Webmanufaktur )?and Exponential Foundation\. All rights reserved\./', $code );
        }
    }

    public function testImportSourcesAreTheD14Sources(): void
    {
        self::assertSame( array( 'ezapprove', 'ezwaituntildate', 'ezapprove2', 'oweditorial', 'xrowworkflow', 'hideuntildate' ),
                          expWorkflowCommand::importSources() );
        self::assertSame( '[from:][dry-run]', expWorkflowCommand::COMMANDS['import'][1] );
    }

    public function testResolveImporterRejectsMissingUnknownAndUnavailable(): void
    {
        foreach ( array( null, '', false ) as $from )
        {
            list( $class, $error ) = expWorkflowCommand::resolveImporter( $from );
            self::assertNull( $class );
            self::assertStringContainsString( 'missing option(s): --from', $error );
            self::assertStringContainsString( 'ezapprove, ezwaituntildate', $error );
        }
        list( $class, $error ) = expWorkflowCommand::resolveImporter( 'nonsense' );
        self::assertNull( $class );
        self::assertStringContainsString( 'unknown source nonsense', $error );
        self::assertStringContainsString( 'hideuntildate', $error );
        foreach ( expWorkflowCommand::importSources() as $from )
        {
            list( $class, $error ) = expWorkflowCommand::resolveImporter( $from );
            if ( class_exists( expWorkflowCommand::IMPORTERS[$from] ) )
                self::assertSame( expWorkflowCommand::IMPORTERS[$from], $class );
            else
                self::assertStringContainsString( "source $from is not available yet", $error );
        }
    }

    public function testImportExitCodesFollowD13(): void
    {
        $result = new expWorkflowImportResult();
        self::assertSame( 0, expWorkflowImportRunner::exitCode( $result ) );
        $result->note( 's', 'i', 'unsupported', expWorkflowImportResult::UNSUPPORTED );
        self::assertSame( 2, expWorkflowImportRunner::exitCode( $result ) );
        $result->addDefinition( 'x', array() );
        self::assertSame( 0, expWorkflowImportRunner::exitCode( $result ) );
        $result->note( 's', 'i', 'boom', expWorkflowImportResult::ERROR );
        self::assertSame( 1, expWorkflowImportRunner::exitCode( $result ) );
    }

    public function testEveryCommandHasAHandlerMethod(): void
    {
        foreach ( array_keys( expWorkflowCommand::COMMANDS ) as $name )
            self::assertTrue( method_exists( 'expWorkflowCommand', 'cmd' . str_replace( ' ', '', ucwords( str_replace( '-', ' ', $name ) ) ) ), $name );
    }

    public function testMissingOptionsAreNamedInOrder(): void
    {
        self::assertSame( array(), expWorkflowCommand::missingOptions( array( 'a' => '1', 'b' => 'x' ), array( 'a', 'b' ) ) );
        self::assertSame( array( 'b', 'c' ), expWorkflowCommand::missingOptions( array( 'a' => '1', 'c' => '' ), array( 'a', 'b', 'c' ) ) );
        self::assertSame( array( 'a' ), expWorkflowCommand::missingOptions( array( 'a' => false ), array( 'a' ) ) );
        self::assertSame( array( 'a' ), expWorkflowCommand::missingOptions( array( 'a' => null ), array( 'a' ) ) );
    }

    public function testPositiveIntParsing(): void
    {
        self::assertSame( 12, expWorkflowCommand::positiveInt( '12' ) );
        self::assertSame( 3, expWorkflowCommand::positiveInt( 3 ) );
        foreach ( array( '0', '-1', 'abc', '1.5', '', null, false, '12x', "5\n" ) as $bad )
            self::assertNull( expWorkflowCommand::positiveInt( $bad ), var_export( $bad, true ) );
    }

    public function testInstanceLine(): void
    {
        $i = new expWorkflowInstance();
        $i->id = 4;
        $i->uuid = 'abc';
        $i->objectId = 7;
        $i->version = 2;
        $i->stage = 'review';
        $i->status = 'running';
        self::assertSame( 'instance abc (id 4): object 7 version 2, stage review, status running', expWorkflowCommand::instanceLine( $i ) );
    }

    public function testHistoryLine(): void
    {
        $e = new expWorkflowHistoryEntry();
        $e->fromStage = 'draft';
        $e->toStage = 'review';
        $e->transition = 'submit';
        $e->firedBy = 'person';
        $e->userId = 14;
        $e->created = 0;
        $e->note = 'ok';
        self::assertSame( '1970-01-01 00:00:00 draft -> review via submit by person (user 14): ok', expWorkflowCommand::historyLine( $e, 'UTC' ) );
        $e->note = '';
        self::assertStringEndsWith( '(user 14)', expWorkflowCommand::historyLine( $e, 'UTC' ) );
    }

    public function testMigrationReportListsMovedAndRefused(): void
    {
        $lines = expWorkflowCommand::migrationLines( array( 'moved' => array( 1, 2 ), 'dryRun' => true,
            'refused' => array( array( 'id' => 3, 'stage' => 'gone', 'reason' => 'stage_removed' ) ) ) );
        self::assertSame( array( 'dry run: would move 2 instance(s): 1, 2', 'refused instance 3 (stage gone): stage_removed' ), $lines );
        $lines = expWorkflowCommand::migrationLines( array( 'moved' => array(), 'dryRun' => false, 'refused' => array() ) );
        self::assertSame( array( 'moved 0 instance(s)' ), $lines );
    }

    /** @return array repository, runtime actions over a one-stage review definition */
    private function cancelSetup(): array
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $def = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ) ) ) );
        $actions = new expWorkflowRuntimeActions( new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() ), $repo,
            static function () use ( $def ) { return $def; }, static function ( $key ) { return $key; } );
        return array( $repo, $actions );
    }

    public function testCancelPrintsTheCancelledInstance(): void
    {
        list( $repo, $actions ) = $this->cancelSetup();
        $i = new expWorkflowInstance();
        $i->uuid = 'abc';
        $i->objectId = 7;
        $i->version = 2;
        $i->stage = 'review';
        $i = $repo->insert( $i );
        list( $code, $lines ) = expWorkflowCommand::cancelReport( $actions, $repo, array( 'abc' ), 'obsolete', 9 );
        self::assertSame( 0, $code );
        self::assertSame( array( "PASS cancelled: instance abc (id {$i->id}): object 7 version 2, stage review, status cancelled" ), $lines );
        $history = $repo->history( $i->id );
        self::assertSame( array( 'cancel', 'obsolete', 9 ), array( end( $history )->kind, end( $history )->note, end( $history )->userId ) );

        list( $code, $lines ) = expWorkflowCommand::cancelReport( $actions, $repo, array( 'abc' ), '', 9 );
        self::assertSame( 1, $code, 'a second cancel is refused' );
        self::assertSame( array( 'FAIL cancel refused: ' . expWorkflowRuntimeActions::errorKey( 'not_running' ) ), $lines );
    }

    public function testCancelFailsWithoutOneKnownUuid(): void
    {
        list( $repo, $actions ) = $this->cancelSetup();
        self::assertSame( array( 1, array( 'FAIL missing argument: the instance uuid (cancel <uuid>)' ) ),
                          expWorkflowCommand::cancelReport( $actions, $repo, array(), '', 9 ) );
        self::assertSame( array( 1, array( 'FAIL expected one instance uuid, got 2' ) ),
                          expWorkflowCommand::cancelReport( $actions, $repo, array( 'a', 'b' ), '', 9 ) );
        self::assertSame( array( 1, array( 'FAIL cancel refused: The workflow instance was not found.' ) ),
                          expWorkflowCommand::cancelReport( $actions, $repo, array( 'nope' ), '', 9 ) );
        self::assertStringContainsString( '<uuid>', expWorkflowCommand::COMMANDS['cancel'][0] );
    }

    public function testMigrationSourceOverRepositoryIsConstructibleWithoutKernel(): void
    {
        self::assertTrue( ( new ReflectionClass( 'expWorkflowDbMigrationSource' ) )->implementsInterface( 'expWorkflowMigrationSource' ) );
    }

    private static function stored( expWorkflowArrayInstanceRepository $repo, int $version, string $status, int $modified ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u' . $version . $status . $modified;
        $i->objectId = 9;
        $i->version = $version;
        $i->stage = 's';
        $i->modified = $modified;
        $stored = $repo->insert( $i );
        if ( $status !== 'running' )
            $repo->setStatus( $stored, $status );
        return $stored;
    }

    public function testShowListsEndedInstancesWhenNoneRuns(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $finished = self::stored( $repo, 1, 'finished', 100 );
        $cancelled = self::stored( $repo, 2, 'cancelled', 200 );
        $shown = expWorkflowCommand::instancesToShow( $repo, 9 );
        self::assertSame( array( $cancelled->id, $finished->id ), array_map( static function ( $i ) { return $i->id; }, $shown ) );
        self::assertSame( 'cancelled', $shown[0]->status );
    }

    public function testShowPutsTheRunningInstanceFirstAndFiltersByVersion(): void
    {
        $repo = new expWorkflowArrayInstanceRepository();
        self::stored( $repo, 1, 'finished', 100 );
        $running = self::stored( $repo, 2, 'running', 50 );
        $ended2 = self::stored( $repo, 2, 'cancelled', 300 );
        self::assertSame( $running->id, expWorkflowCommand::instancesToShow( $repo, 9 )[0]->id );
        self::assertSame( array( $running->id, $ended2->id ),
            array_map( static function ( $i ) { return $i->id; }, expWorkflowCommand::instancesToShow( $repo, 9, 2 ) ) );
        self::assertSame( array(), expWorkflowCommand::instancesToShow( $repo, 10 ) );
    }

    /** @return array exit code and the lines the command wrote, for install-gate with the given options */
    private function runInstallGate( array $options ): array
    {
        $lines = array();
        $cli = new class( $lines ) {
            public $lines;
            public function __construct( array &$lines ) { $this->lines = &$lines; }
            public function output( $text ) { $this->lines[] = $text; }
            public function error( $text ) { $this->lines[] = $text; }
        };
        $script = new class {
            public function usedSiteAccess() { return 'test'; }
        };
        $command = new expWorkflowCommand();
        foreach ( array( 'cli' => $cli, 'script' => $script, 'options' => $options ) as $name => $value )
        {
            $property = new ReflectionProperty( expWorkflowCommand::class, $name );
            $property->setValue( $command, $value );
        }
        $method = new ReflectionMethod( expWorkflowCommand::class, 'cmdInstallGate' );
        return array( $method->invoke( $command ), $lines );
    }

    public function testInstallGateRefusesABadOperationsListBeforeTouchingAnything(): void
    {
        foreach ( array( 'publish', 'delete,copy', '' ) as $bad )
        {
            list( $code, $lines ) = $this->runInstallGate( array( 'operations' => $bad ) );
            self::assertSame( 1, $code, $bad );
            self::assertStringContainsString( '--operations', implode( "\n", $lines ) );
            self::assertStringNotContainsString( 'done', implode( "\n", $lines ) );
        }
    }

    /** D:add-workflow-registration-approval/5 */
    public function testInstallGateHelpNamesRegister(): void
    {
        $help = expWorkflowCommand::COMMANDS['install-gate'];
        self::assertStringContainsString( 'register', $help[0] );
        self::assertStringContainsString( 'register', $help[2]['operations'] );
        self::assertStringContainsString( 'user_activation', $help[2]['check'] );
    }

    public function testInstallGateAcceptsRegisterInTheList(): void
    {
        self::assertSame( array( 'register', 'delete' ), expWorkflowGateInstallerLogic::parseOperations( 'register,delete' ) );
    }
}
