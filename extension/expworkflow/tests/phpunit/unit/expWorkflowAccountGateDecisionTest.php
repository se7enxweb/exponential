<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class expWorkflowAccountGateDecisionTest extends TestCase
{
    private static function inst( string $kind, string $status = 'running' ): array
    {
        return array( 'status' => $status, 'stageKind' => $kind );
    }

    public static function situations(): array
    {
        $a = 'accept';
        return array(
            'activation disable while waiting' => array( array( 'trigger' => 'activation', 'enable' => false, 'bound' => true, 'instance' => self::inst( 'waiting' ), 'accountEnabled' => false ), $a, '' ),
            'activation disable after refusal' => array( array( 'trigger' => 'activation', 'enable' => false, 'bound' => true, 'instance' => self::inst( 'waiting', 'cancelled' ), 'accountEnabled' => true ), $a, '' ),
            'register unbound' => array( array( 'trigger' => 'register', 'enable' => false, 'bound' => false, 'instance' => null, 'accountEnabled' => true ), $a, '' ),
            'activation unbound' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => false, 'instance' => null, 'accountEnabled' => false ), $a, '' ),
            'register bound no instance' => array( array( 'trigger' => 'register', 'enable' => false, 'bound' => true, 'instance' => null, 'accountEnabled' => true ), 'start', '' ),
            'activation bound no instance' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => null, 'accountEnabled' => false ), 'start', '' ),
            'register waiting enabled' => array( array( 'trigger' => 'register', 'enable' => false, 'bound' => true, 'instance' => self::inst( 'waiting' ), 'accountEnabled' => true ), 'disable_and_accept', '' ),
            'register waiting already disabled' => array( array( 'trigger' => 'register', 'enable' => false, 'bound' => true, 'instance' => self::inst( 'waiting' ), 'accountEnabled' => false ), $a, '' ),
            'activation draft' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'draft' ), 'accountEnabled' => false ), 'refuse', 'awaits_approval' ),
            'activation waiting' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'waiting' ), 'accountEnabled' => false ), 'refuse', 'awaits_approval' ),
            'activation job' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'job' ), 'accountEnabled' => false ), 'refuse', 'awaits_approval' ),
            'activation published finished' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'published', 'finished' ), 'accountEnabled' => false ), $a, '' ),
            'activation published running' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'published' ), 'accountEnabled' => false ), $a, '' ),
            'activation closed' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'closed', 'finished' ), 'accountEnabled' => false ), 'refuse', 'registration_refused' ),
            'activation cancelled still bound' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'waiting', 'cancelled' ), 'accountEnabled' => false ), 'refuse', 'registration_refused' ),
            'activation unknown kind' => array( array( 'trigger' => 'activation', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'other' ), 'accountEnabled' => false ), 'refuse', 'unexpected_situation' ),
            'register unknown kind enabled' => array( array( 'trigger' => 'register', 'enable' => false, 'bound' => true, 'instance' => self::inst( 'other' ), 'accountEnabled' => false ), $a, '' ),
            'unknown trigger' => array( array( 'trigger' => 'bogus', 'enable' => true, 'bound' => true, 'instance' => self::inst( 'waiting' ), 'accountEnabled' => false ), 'refuse', 'unexpected_situation' ),
        );
    }

    #[DataProvider( 'situations' )]
    public function testDecisionTable( array $situation, string $outcome, string $note ): void
    {
        $this->assertSame( array( 'outcome' => $outcome, 'note' => $note ), expWorkflowAccountGateDecision::decide( $situation ) );
    }

    public function testStatusNames(): void
    {
        $this->assertSame( 'accepted', expWorkflowAccountGateDecision::statusName( 'accept' ) );
        $this->assertSame( 'accepted', expWorkflowAccountGateDecision::statusName( 'disable_and_accept' ) );
        $this->assertSame( 'cancelled', expWorkflowAccountGateDecision::statusName( 'refuse' ) );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowAccountGateDecision::statusName( 'start' );
    }
}
