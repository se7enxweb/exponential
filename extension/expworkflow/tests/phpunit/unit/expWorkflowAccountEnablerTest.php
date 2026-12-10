<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/**
 * expWorkflowAccountEnabler without the kernel: user state and kernel steps are callables, history is in memory.
 * D:add-workflow-registration-approval/4
 */
class expWorkflowAccountEnablerTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var array user id => array( enabled, awaitsConfirmation )|null */
    private $users = array();
    /** @var int[] user ids the kernel steps ran for */
    private $steps = array();

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->users = array( 42 => array( 'enabled' => false, 'awaitsConfirmation' => false ) );
        $this->steps = array();
    }

    private function enabler( string $stageKind = 'published' ): expWorkflowAccountEnabler
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'reg', 'name' => 'Reg', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => $stageKind ) ),
            'transitions' => array( array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ) ) ) );
        return new expWorkflowAccountEnabler(
            static function () use ( $def ) { return $def; }, null,
            function ( $userId ) { return $this->users[$userId] ?? null; },
            function ( $userId ) { $this->steps[] = $userId; $this->users[$userId]['enabled'] = true; },
            $this->repo, 14 );
    }

    private function instance( string $stage = 'live', string $operation = 'register' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'r1';
        $i->objectId = 42;
        $i->stage = $stage;
        $i->operation = $operation;
        return $this->repo->insert( $i );
    }

    private function notes( expWorkflowInstance $i ): array
    {
        return array_map( static function ( $h ) { return $h->note; }, $this->repo->history( $i->id ) );
    }

    public function testApprovedAccountIsEnabledOnceAndNoted(): void
    {
        $i = $this->instance();
        self::assertSame( 'enabled', $this->enabler()->enable( $i ) );
        self::assertSame( array( 42 ), $this->steps );
        self::assertSame( array( 'account_enabled_pending_finish', 'account_enabled' ), $this->notes( $i ) );
        $entry = $this->repo->history( $i->id )[1];
        self::assertSame( 'system', $entry->firedBy );
        self::assertSame( 14, $entry->userId );
    }

    public function testSecondCallFindsTheAccountEnabledAndSkips(): void
    {
        $i = $this->instance();
        $enabler = $this->enabler();
        $enabler->enable( $i );
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 42 ), $this->steps );
        self::assertSame( array( 'account_enabled_pending_finish', 'account_enabled' ), $this->notes( $i ) );
    }

    public function testOpenAccountKeyWaitsAndNotesOnce(): void
    {
        $this->users[42]['awaitsConfirmation'] = true;
        $i = $this->instance();
        $enabler = $this->enabler();
        self::assertSame( 'awaits_confirmation', $enabler->enable( $i ) );
        self::assertSame( 'awaits_confirmation', $enabler->enable( $i ) );
        self::assertSame( array(), $this->steps );
        self::assertFalse( $this->users[42]['enabled'] );
        self::assertSame( array( 'awaits_confirmation' ), $this->notes( $i ) );
    }

    public function testGoneUserIsSkipped(): void
    {
        $this->users = array();
        $i = $this->instance();
        self::assertSame( 'skipped', $this->enabler()->enable( $i ) );
        self::assertSame( array(), $this->steps );
        self::assertSame( array(), $this->notes( $i ) );
    }

    public function testStageThatIsNotPublishedIsNotEnabled(): void
    {
        $i = $this->instance();
        self::assertSame( 'skipped', $this->enabler( 'waiting' )->enable( $i ) );
        self::assertSame( 'skipped', $this->enabler( 'closed' )->enable( $i ) );
        self::assertSame( array(), $this->steps );
        self::assertFalse( $this->users[42]['enabled'] );
    }

    public function testInstanceOfAnotherOperationIsNotEnabled(): void
    {
        self::assertSame( 'skipped', $this->enabler()->enable( $this->instance( 'live', 'publish' ) ) );
        self::assertSame( array(), $this->steps );
    }

    /** An administrator who disables the account after the approval is not overruled. */
    public function testAccountDisabledAgainAfterTheEnablingIsNotEnabledAgain(): void
    {
        $i = $this->instance();
        $enabler = $this->enabler();
        $enabler->enable( $i );
        $this->users[42]['enabled'] = false;
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 42 ), $this->steps );
    }

    /**
     * A refused or cancelled activation: no note, not enabled, and an error the sweep counts (it gives up after
     * SweepMaxAttempts) instead of a silent skip on every run. D:add-workflow-registration-approval/4a
     */
    public function testRefusedActivationThrowsAndDoesNotNote(): void
    {
        $i = $this->instance();
        $steps = 0;
        $enabler = new expWorkflowAccountEnabler( static function () { return self::definition(); }, null,
            function ( $userId ) { return $this->users[$userId] ?? null; },
            function ( $userId ) use ( &$steps ) { $steps++; }, $this->repo, 14 );
        try
        {
            $enabler->enable( $i );
            self::fail( 'a disabled account after the kernel steps is an error' );
        }
        catch ( RuntimeException $e )
        {
            self::assertStringContainsString( 'disabled', $e->getMessage() );
        }
        self::assertSame( 1, $steps );
        self::assertSame( array(), $this->notes( $i ) );
        self::assertFalse( $this->users[42]['enabled'] );
    }

    /** The instance moved on between candidates() and enable(). */
    public function testInstanceMovedToClosedAfterTheCandidateListIsNotEnabled(): void
    {
        $i = $this->instance();
        $stale = clone $i;
        self::assertTrue( $this->repo->compareAndSet( $i, 'review', 't' ) );
        self::assertSame( 'skipped', $this->enabler()->enable( $stale ) );
        $this->users[43] = $this->users[42];
        $j = new expWorkflowInstance();
        $j->uuid = 'r2';
        $j->objectId = 43;
        $j->stage = 'live';
        $j->operation = 'register';
        $j = $this->repo->insert( $j );
        $stale = clone $j;
        self::assertTrue( $this->repo->setStatus( $j, 'cancelled' ) );
        self::assertSame( 'skipped', $this->enabler()->enable( $stale ) );
        self::assertSame( array(), $this->steps );
    }

    public function testAwaitsConfirmationIsNotedOncePerInstanceEvenAfterOtherNotes(): void
    {
        $this->users[42]['awaitsConfirmation'] = true;
        $i = $this->instance();
        $enabler = $this->enabler();
        $enabler->enable( $i );
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $i->id;
        $entry->fromStage = $entry->toStage = 'live';
        $entry->firedBy = 'system';
        $entry->note = 'something_else';
        $this->repo->appendHistory( $entry );
        $enabler->enable( $i );
        self::assertSame( array( 'awaits_confirmation', 'something_else' ), $this->notes( $i ) );
    }

    private static function definition( string $stageKind = 'published' ): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array( 'identifier' => 'reg', 'name' => 'Reg', 'start' => 'review',
            'stages' => array( array( 'id' => 'review', 'kind' => 'waiting' ), array( 'id' => 'live', 'kind' => $stageKind ) ),
            'transitions' => array( array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ) ) ) );
    }

    private function addNote( expWorkflowInstance $i, string $note, string $firedBy = 'system', int $userId = 14 ): void
    {
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $i->id;
        $entry->fromStage = $entry->toStage = 'live';
        $entry->firedBy = $firedBy;
        $entry->userId = $userId;
        $entry->note = $note;
        $this->repo->appendHistory( $entry );
    }

    /** The enabler's own note stops it. */
    public function testOwnEnabledNoteStopsTheEnabler(): void
    {
        $i = $this->instance();
        $this->addNote( $i, 'account_enabled' );
        self::assertSame( 'skipped', $this->enabler()->enable( $i ) );
        self::assertSame( array(), $this->steps );
    }

    /** A comment or a note of another author with the same text is no evidence. D:add-workflow-registration-approval/4a */
    public function testNoteOfAnotherAuthorDoesNotStopTheEnabler(): void
    {
        $i = $this->instance();
        $this->addNote( $i, 'account_enabled', 'person', 14 );
        $this->addNote( $i, 'account_enabled', 'system', 99 );
        $this->addNote( $i, 'sweep_gave_up account:' . $i->id, 'person', 14 );
        self::assertSame( 'enabled', $this->enabler()->enable( $i ) );
        self::assertSame( array( 42 ), $this->steps );
    }

    /**
     * An account enabled elsewhere (link, administrator) is noted once; a later disabling stands.
     * D:add-workflow-registration-approval/4a
     */
    public function testAccountEnabledElsewhereIsNotedAndADisablingLaterStands(): void
    {
        $this->users[42]['enabled'] = true;
        $i = $this->instance();
        $enabler = $this->enabler();
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 'account_enabled_elsewhere' ), $this->notes( $i ) );
        $this->users[42]['enabled'] = false;
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array(), $this->steps );
        self::assertFalse( $this->users[42]['enabled'] );
        self::assertSame( array( 'account_enabled_elsewhere' ), $this->notes( $i ) );
    }

    /**
     * Awaits noted, then the key went away while the account is disabled: someone enabled it (every kernel enabling
     * removes the key) and disabled it again before the run; the enabler leaves it disabled. D:add-workflow-registration-approval/4a
     */
    public function testKeyGoneAfterAwaitsNoteMeansEnabledElsewhere(): void
    {
        $this->users[42]['awaitsConfirmation'] = true;
        $i = $this->instance();
        $enabler = $this->enabler();
        self::assertSame( 'awaits_confirmation', $enabler->enable( $i ) );
        $this->users[42] = array( 'enabled' => false, 'awaitsConfirmation' => false );
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array(), $this->steps );
        self::assertSame( array( 'awaits_confirmation', 'account_enabled_elsewhere' ), $this->notes( $i ) );
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array(), $this->steps );
    }

    /** A database stand-in: returns the rows of the instances, paged; the SQL filter is the database test's part. */
    private function db( array $instances ): object
    {
        $rows = array();
        foreach ( $instances as $i )
            $rows[] = array( 'id' => $i->id ) + $i->toRow();
        return new class( $rows )
        {
            private $rows;
            public function __construct( array $rows ) { $this->rows = $rows; }
            public function arrayQuery( $sql, $params = array() )
            {
                return array_slice( $this->rows, (int) ( $params['offset'] ?? 0 ), (int) ( $params['limit'] ?? 1000 ) );
            }
        };
    }

    private function instanceFor( int $userId, string $uuid ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = $uuid;
        $i->objectId = $userId;
        $i->stage = 'live';
        $i->operation = 'register';
        return $this->repo->insert( $i );
    }

    private function candidateEnabler( array $instances, ?callable $definitionOf = null ): expWorkflowAccountEnabler
    {
        return new expWorkflowAccountEnabler( $definitionOf ?: static function () { return self::definition(); },
            $this->db( $instances ),
            function ( $userId ) { return $this->users[$userId] ?? null; },
            function ( $userId ) { $this->steps[] = $userId; $this->users[$userId]['enabled'] = true; },
            $this->repo, 14 );
    }

    private static function objectIds( array $instances ): array
    {
        return array_map( static function ( $i ) { return $i->objectId; }, $instances );
    }

    /** A trashed or gone user is left out and does not use the budget. D:add-workflow-registration-approval/4a */
    public function testCandidatesLeaveOutAGoneUser(): void
    {
        $this->users = array( 43 => array( 'enabled' => false, 'awaitsConfirmation' => false ) );
        $gone = $this->instanceFor( 42, 'g' );
        $live = $this->instanceFor( 43, 'l' );
        self::assertSame( array( 43 ), self::objectIds( $this->candidateEnabler( array( $gone, $live ) )->candidates( 1 ) ) );
    }

    /** An instance the sweep gave up is left out. D:add-workflow-registration-approval/4 */
    public function testCandidatesLeaveOutAnInstanceTheSweepGaveUp(): void
    {
        $this->users[43] = $this->users[42];
        $given = $this->instanceFor( 42, 'g' );
        $other = $this->instanceFor( 43, 'o' );
        $this->addNote( $given, 'sweep_gave_up account:' . $given->id );
        self::assertSame( array( 43 ), self::objectIds( $this->candidateEnabler( array( $given, $other ) )->candidates( 5 ) ) );
    }

    /** Settled instances are left out; an enabled account without a note is offered once to be noted. */
    public function testCandidatesOfferAnEnabledAccountUntilItIsNoted(): void
    {
        $this->users = array( 42 => array( 'enabled' => true, 'awaitsConfirmation' => false ),
                              43 => array( 'enabled' => false, 'awaitsConfirmation' => true ) );
        $enabled = $this->instanceFor( 42, 'e' );
        $waiting = $this->instanceFor( 43, 'w' );
        $enabler = $this->candidateEnabler( array( $enabled, $waiting ) );
        self::assertSame( array( 42, 43 ), self::objectIds( $enabler->candidates( 5 ) ) );
        foreach ( $enabler->candidates( 5 ) as $i )
            $enabler->enable( $i );
        self::assertSame( array(), $enabler->candidates( 5 ) );
        self::assertSame( array(), $this->steps );
    }

    /** One broken row does not stop the others. D:add-workflow-registration-approval/4 */
    public function testCandidatesSkipABrokenRow(): void
    {
        $this->users[43] = $this->users[42];
        $broken = $this->instanceFor( 42, 'b' );
        $fine = $this->instanceFor( 43, 'f' );
        $enabler = $this->candidateEnabler( array( $broken, $fine ), static function ( $instance ) {
            if ( $instance->uuid === 'b' )
                throw new RuntimeException( 'damaged definition' );
            return self::definition();
        } );
        self::assertSame( array( 43 ), self::objectIds( $enabler->candidates( 5 ) ) );
    }

    /**
     * An enabler whose activation enables the account and whose finish step throws while $finishFails is true.
     *
     * @param int[] $activations user ids the activation ran for
     * @param int[] $finishes user ids the finish step ran for
     */
    private function splitEnabler( array &$activations, array &$finishes, bool &$finishFails, array $instances = array() ): expWorkflowAccountEnabler
    {
        return new expWorkflowAccountEnabler( static function () { return self::definition(); },
            $instances ? $this->db( $instances ) : null,
            function ( $userId ) { return $this->users[$userId] ?? null; },
            function ( $userId ) use ( &$activations ) { $activations[] = $userId; $this->users[$userId]['enabled'] = true; },
            $this->repo, 14,
            static function ( $userId ) use ( &$finishes, &$finishFails ) {
                $finishes[] = $userId;
                if ( $finishFails )
                    throw new RuntimeException( 'register did not resume' );
            } );
    }

    /**
     * The account is enabled but finishing the registration fails: the next run only finishes it (no second
     * activation) and notes `account_enabled`. D:add-workflow-registration-approval/4b
     */
    public function testAFailedFinishIsResumedByTheNextRunWithoutASecondActivation(): void
    {
        $activations = $finishes = array();
        $finishFails = true;
        $i = $this->instanceFor( 42, 'p' );
        $enabler = $this->splitEnabler( $activations, $finishes, $finishFails, array( $i ) );
        try
        {
            $enabler->enable( $i );
            self::fail( 'a failing finish step is an error the sweep counts' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'register did not resume', $e->getMessage() );
        }
        self::assertSame( array( 'account_enabled_pending_finish' ), $this->notes( $i ) );
        self::assertSame( array( 42 ), self::objectIds( $enabler->candidates( 5 ) ), 'the pending finish is offered again' );
        $finishFails = false;
        self::assertSame( 'enabled', $enabler->enable( $i ) );
        self::assertSame( array( 42 ), $activations );
        self::assertSame( array( 42, 42 ), $finishes );
        self::assertSame( array( 'account_enabled_pending_finish', 'account_enabled' ), $this->notes( $i ) );
        self::assertSame( array(), $enabler->candidates( 5 ) );
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 42, 42 ), $finishes );
    }

    /**
     * An administrator disabled the account between the activation and the retried finish: the registration is not
     * resumed and the instance is settled. D:add-workflow-registration-approval/4b
     */
    public function testAnAccountDisabledBeforeTheFinishIsNotFinished(): void
    {
        $activations = $finishes = array();
        $finishFails = true;
        $i = $this->instanceFor( 42, 'd' );
        $enabler = $this->splitEnabler( $activations, $finishes, $finishFails, array( $i ) );
        try
        {
            $enabler->enable( $i );
            self::fail( 'a failing finish step is an error' );
        }
        catch ( RuntimeException $e )
        {
        }
        $this->users[42]['enabled'] = false;
        $finishFails = false;
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 42 ), $activations );
        self::assertSame( array( 42 ), $finishes );
        self::assertFalse( $this->users[42]['enabled'] );
        self::assertSame( array( 'account_enabled_pending_finish', 'account_disabled_before_finish' ), $this->notes( $i ) );
        self::assertSame( array(), $enabler->candidates( 5 ) );
        self::assertSame( 'skipped', $enabler->enable( $i ) );
        self::assertSame( array( 42 ), $activations );
    }

    /** The pending note of another author is no evidence of an activation. D:add-workflow-registration-approval/4b */
    public function testAPendingNoteOfAnotherAuthorDoesNotSkipTheActivation(): void
    {
        $activations = $finishes = array();
        $finishFails = false;
        $i = $this->instanceFor( 42, 'o' );
        $this->addNote( $i, 'account_enabled_pending_finish', 'person', 14 );
        self::assertSame( 'enabled', $this->splitEnabler( $activations, $finishes, $finishFails )->enable( $i ) );
        self::assertSame( array( 42 ), $activations );
        self::assertSame( array( 42 ), $finishes );
    }

    /** A stage that is not published is not offered. */
    public function testCandidatesLeaveOutAStageThatIsNotPublished(): void
    {
        $i = $this->instanceFor( 42, 'w' );
        $enabler = $this->candidateEnabler( array( $i ), static function () { return self::definition( 'closed' ); } );
        self::assertSame( array(), $enabler->candidates( 5 ) );
    }
}
