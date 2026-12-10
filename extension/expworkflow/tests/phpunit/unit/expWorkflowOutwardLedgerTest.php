<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Every row rule of D:add-workflow-outward-action-safeguards/4 against the in-memory ledger.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowOutwardLedgerTest extends TestCase
{
    private const REF = 's1:0:webhook';
    private const WHO = 'https://example.org/hook';

    private function ledger(): expWorkflowOutwardLedger
    {
        return new expWorkflowArrayOutwardLedger();
    }

    public function testFirstClaimDelivers(): void
    {
        $l = $this->ledger();
        self::assertSame( 'deliver', $l->claim( 1, self::REF, self::WHO, 'j1', false ) );
        $row = $l->row( 1, self::REF, self::WHO );
        self::assertSame( 'claimed', $row['state'] );
        self::assertSame( 'j1', $row['job_uuid'] );
        self::assertSame( sha1( self::WHO ), $row['recipient_hash'] );
    }

    public function testDeliveredIsSkippedForTheSameAndForAnotherJob(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        $l->markDelivered( 1, self::REF, self::WHO, 'remote-42' );
        self::assertSame( 'skip', $l->claim( 1, self::REF, self::WHO, 'j1', true ) );
        self::assertSame( 'skip', $l->claim( 1, self::REF, self::WHO, 'j2', true ) );
        self::assertSame( 'remote-42', $l->row( 1, self::REF, self::WHO )['detail'] );
    }

    public function testFailedSameJobDeliversAgainAndReclaims(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        $l->markFailed( 1, self::REF, self::WHO, 'HTTP 500' );
        self::assertSame( 'deliver', $l->claim( 1, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'claimed', $l->row( 1, self::REF, self::WHO )['state'] );
    }

    public function testFailedOtherJobIsSkipped(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        $l->markFailed( 1, self::REF, self::WHO );
        self::assertSame( 'skip', $l->claim( 1, self::REF, self::WHO, 'j2', true ) );
        self::assertSame( 'failed', $l->row( 1, self::REF, self::WHO )['state'] );
    }

    public function testClaimedSameJobRepeatSafeDeliversAgain(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        self::assertSame( 'deliver', $l->claim( 1, self::REF, self::WHO, 'j1', true ) );
        self::assertSame( 'claimed', $l->row( 1, self::REF, self::WHO )['state'] );
    }

    public function testClaimedSameJobNotRepeatSafeIsUnknown(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        self::assertSame( 'unknown', $l->claim( 1, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'unknown', $l->row( 1, self::REF, self::WHO )['state'] );
        // An unknown row is never delivered again.
        self::assertSame( 'skip', $l->claim( 1, self::REF, self::WHO, 'j1', false ) );
    }

    public function testClaimedOtherJobIsSkipped(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', true );
        self::assertSame( 'skip', $l->claim( 1, self::REF, self::WHO, 'j2', true ) );
        self::assertSame( 'claimed', $l->row( 1, self::REF, self::WHO )['state'] );
    }

    public function testRowsAreKeyedByInstanceActionAndRecipient(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        self::assertSame( 'deliver', $l->claim( 2, self::REF, self::WHO, 'j1', false ) );
        self::assertSame( 'deliver', $l->claim( 1, 's1:1:webhook', self::WHO, 'j1', false ) );
        self::assertSame( 'deliver', $l->claim( 1, self::REF, 'https://example.org/other', 'j1', false ) );
    }

    public function testDetailCutKeepsValidUtf8(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        $l->markFailed( 1, self::REF, self::WHO, str_repeat( 'x', 2047 ) . str_repeat( 'ä', 10 ) );
        $d = $l->row( 1, self::REF, self::WHO )['detail'];
        self::assertTrue( mb_check_encoding( $d, 'UTF-8' ) );
        self::assertLessThanOrEqual( 2048, strlen( $d ) );
    }

    public function testDetailIsCutToTwoKilobytes(): void
    {
        $l = $this->ledger();
        $l->claim( 1, self::REF, self::WHO, 'j1', false );
        $l->markFailed( 1, self::REF, self::WHO, str_repeat( 'x', 5000 ) );
        self::assertSame( 2048, strlen( $l->row( 1, self::REF, self::WHO )['detail'] ) );
    }

    public function testFinishWithoutClaimThrows(): void
    {
        $this->expectException( RuntimeException::class );
        $this->ledger()->markDelivered( 1, self::REF, self::WHO );
    }
}
