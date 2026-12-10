<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The order of D:add-workflow-outward-action-safeguards/2 and the switch of /3.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowOutwardGateTest extends TestCase
{
    private const REF = 's1:0:webhook';
    private const WHO = 'hook:7';

    private function gate( bool $on, ?expWorkflowOutwardLedger $ledger = null ): expWorkflowOutwardGate
    {
        return new expWorkflowOutwardGate( $ledger ?: new expWorkflowArrayOutwardLedger(), function () use ( $on ) { return $on; } );
    }

    public function testSwitchOffAnswersOff(): void
    {
        self::assertSame( 'off', $this->gate( false )->decide( 1, self::REF, self::WHO ) );
    }

    public function testSwitchOnAnswersDeliver(): void
    {
        self::assertSame( 'deliver', $this->gate( true )->decide( 1, self::REF, self::WHO ) );
    }

    public function testTestModeWinsOverSwitchOffAndSuppression(): void
    {
        $ctx = array( 'mode' => expWorkflowDeliveryMode::test(), 'suppressed' => 'import' );
        self::assertSame( 'test', $this->gate( false )->decide( 1, self::REF, self::WHO, $ctx ) );
    }

    public function testCapturedSuppressionWinsOverSwitchOn(): void
    {
        self::assertSame( 'suppressed:import',
            $this->gate( true )->decide( 1, self::REF, self::WHO, array( 'suppressed' => 'import' ) ) );
    }

    public function testSuppressionWinsOverSwitchOff(): void
    {
        self::assertSame( 'suppressed:restore',
            $this->gate( false )->decide( 1, self::REF, self::WHO, array( 'suppressed' => 'restore' ) ) );
    }

    public function testAlreadyDeliveredRecipientIsSkipped(): void
    {
        $l = new expWorkflowArrayOutwardLedger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        $l->markDelivered( 1, self::REF, self::WHO );
        self::assertSame( 'skip', $this->gate( true, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j1' ) ) );
        self::assertSame( 'skip', $this->gate( true, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j2' ) ) );
    }

    public function testOtherJobsClaimedRowIsSkippedSameJobsFailedRowDelivers(): void
    {
        $l = new expWorkflowArrayOutwardLedger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        self::assertSame( 'skip', $this->gate( true, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j2' ) ) );
        $l->markFailed( 1, self::REF, self::WHO, 'refused' );
        self::assertSame( 'deliver', $this->gate( true, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j1' ) ) );
    }

    public function testOffWinsOverAnExistingDeliveredRow(): void
    {
        $l = new expWorkflowArrayOutwardLedger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        $l->markDelivered( 1, self::REF, self::WHO );
        self::assertSame( 'off', $this->gate( false, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j1' ) ) );
    }

    public function testSameJobClaimedRowDeliversAtTheGate(): void
    {
        $l = new expWorkflowArrayOutwardLedger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        self::assertSame( 'deliver', $this->gate( true, $l )->decide( 1, self::REF, self::WHO, array( 'jobUuid' => 'j1' ) ) );
    }

    public function testSuppressionBeatsDeliveredRowAndLiveModeIsNormal(): void
    {
        $l = new expWorkflowArrayOutwardLedger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        $l->markDelivered( 1, self::REF, self::WHO );
        self::assertSame( 'suppressed:import', $this->gate( true, $l )->decide( 1, self::REF, self::WHO,
            array( 'suppressed' => 'import', 'jobUuid' => 'j1' ) ) );
        self::assertSame( 'deliver', $this->gate( true )->decide( 1, self::REF, self::WHO,
            array( 'mode' => expWorkflowDeliveryMode::live(), 'suppressed' => '' ) ) );
    }

    public function testWrongModeTypeIsRefused(): void
    {
        $this->expectException( InvalidArgumentException::class );
        $this->gate( true )->decide( 1, self::REF, self::WHO, array( 'mode' => 'test' ) );
    }

    public function testNoKernelMeansOff(): void
    {
        if ( class_exists( 'eZINI', false ) )
            self::markTestSkipped( 'kernel loaded' );
        self::assertFalse( expWorkflowOutwardGate::switchFromIni() );
    }

    public function testIniDefaultIsDisabled(): void
    {
        $ini = file_get_contents( __DIR__ . '/../../../settings/expworkflow.ini.append.php' );
        self::assertMatchesRegularExpression( '/\[Outward\]\R(?:#.*\R)*Delivery=disabled/', $ini );
        self::assertStringContainsString( "BulkScripts[]=ezpm.php", $ini );
    }
}
