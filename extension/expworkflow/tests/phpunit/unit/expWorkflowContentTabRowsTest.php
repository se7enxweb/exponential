<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The rows of the Workflow tab on the in-memory repository. D:add-workflow-admin-ui/7
 */

use PHPUnit\Framework\TestCase;

class expWorkflowContentTabRowsTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var expWorkflowContentTab */
    private $tab;
    /** @var expWorkflowDefinition */
    private $def;

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ),
                               array( 'id' => 'review', 'name' => 'Review', 'kind' => 'review' ) ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'ai', 'by' => 'person' ),
                array( 'id' => 'done', 'from' => 'ai', 'to' => 'review', 'by' => 'job' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'roles' => array( 4 ) ),
                array( 'id' => 'back', 'from' => 'review', 'to' => 'draft', 'by' => 'person', 'comment' => 'required' ),
            ),
        ) );
        $def = $this->def;
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        $this->tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 3, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return $identifier === 'news' ? array( 'id' => 1, 'definition' => $def ) : null; },
            static function () use ( $rules ) { return $rules; } );
    }

    private function instance( int $version, string $stage, string $waitJob = '' ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u' . $version;
        $i->definitionId = 1;
        $i->objectId = 7;
        $i->version = $version;
        $i->stage = $stage;
        $i->waitJob = $waitJob;
        $i->entered = $i->created = $i->modified = 1000;
        return $this->repo->insert( $i );
    }

    private function user( array $extra = array() ): array
    {
        return $extra + array( 'userId' => 9, 'access' => array( 'accessWord' => 'yes' ), 'startAccess' => array( 'accessWord' => 'yes' ),
                               'userRoleIds' => array(), 'canViewJobs' => true );
    }

    private function versions(): array
    {
        return array( array( 'version' => 1, 'status' => 3, 'creator' => 9 ), array( 'version' => 3, 'status' => 0, 'creator' => 9 ),
                      array( 'version' => 2, 'status' => 0, 'creator' => 5 ) );
    }

    /** @return array<int,bool> canCancel per version of the instance rows */
    private function cancelByVersion( array $user, array $versions, array $facts = array( 'class' => 'article' ) ): array
    {
        $byVersion = array();
        foreach ( $this->tab->rows( 7, $versions, $facts, $user )['instances'] as $row )
            $byVersion[$row['version']] = $row['canCancel'];
        return $byVersion;
    }

    /** Scenario: Author sees the button on their own submission; Editor without the design permission. D:fix-workflow-security-hardening/4 */
    public function testCancelIsOfferedPerRowToTheAuthorOfTheUnpublishedVersion(): void
    {
        $this->instance( 3, 'review' );
        $this->instance( 2, 'review' );
        $versions = array( array( 'version' => 3, 'status' => 2, 'creator' => 9 ), array( 'version' => 2, 'status' => 2, 'creator' => 5 ) );
        // User 9 holds neither cancel nor design: their own pending version yes, the other author's no.
        self::assertSame( array( 3 => true, 2 => false ), $this->cancelByVersion( $this->user(), $versions ) );
        self::assertSame( array( 3 => true, 2 => false ),
            $this->cancelByVersion( $this->user( array( 'designAccess' => array( 'accessWord' => 'yes' ) ) ), $versions ), 'design alone does not cancel' );
        self::assertArrayNotHasKey( 'canCancel', $this->tab->rows( 7, $versions, array( 'class' => 'article' ), $this->user() ), 'no page-level flag' );
    }

    public function testAPublishedVersionIsNoLongerTheAuthorsToCancel(): void
    {
        $this->instance( 3, 'review' );
        $versions = array( array( 'version' => 3, 'status' => 1, 'creator' => 9 ) );
        self::assertSame( array( 3 => false ), $this->cancelByVersion( $this->user(), $versions ) );
        $versions[0]['status'] = 3;
        self::assertSame( array( 3 => false ), $this->cancelByVersion( $this->user(), $versions ), 'archived counts as no longer unpublished' );
    }

    /** Scenario: Administrator cancels; the policy's limitations are checked against workflow and content. */
    public function testTheCancelPolicyOffersCancelOnEveryRowItCovers(): void
    {
        $this->instance( 3, 'review' );
        $this->instance( 2, 'review' );
        $versions = array( array( 'version' => 3, 'status' => 2, 'creator' => 5 ), array( 'version' => 2, 'status' => 1, 'creator' => 5 ) );
        self::assertSame( array( 3 => true, 2 => true ),
            $this->cancelByVersion( $this->user( array( 'cancelAccess' => array( 'accessWord' => 'yes' ) ) ), $versions ) );
        $news = array( 'accessWord' => 'limited', 'policies' => array( array( 'Workflow' => array( 'news' ), 'Section' => array( 3 ) ) ) );
        self::assertSame( array( 3 => true, 2 => true ),
            $this->cancelByVersion( $this->user( array( 'cancelAccess' => $news ) ), $versions, array( 'class' => 'article', 'section' => 3 ) ) );
        self::assertSame( array( 3 => false, 2 => false ),
            $this->cancelByVersion( $this->user( array( 'cancelAccess' => $news ) ), $versions, array( 'class' => 'article', 'section' => 1 ) ) );
        $other = array( 'accessWord' => 'limited', 'policies' => array( array( 'Workflow' => array( 'other' ) ) ) );
        self::assertSame( array( 3 => false, 2 => false ), $this->cancelByVersion( $this->user( array( 'cancelAccess' => $other ) ), $versions ) );
    }

    public function testWaitingForAJobShowsStageAndLink(): void
    {
        $this->instance( 3, 'ai', 'job-uuid-1' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertCount( 1, $rows['instances'] );
        self::assertSame( 'AI draft', $rows['instances'][0]['stageName'] );
        self::assertSame( 'expqueue/job/job-uuid-1', $rows['instances'][0]['jobUrl'] );
        self::assertSame( array(), $rows['instances'][0]['transitions'], 'a job transition is not offered to a person' );
        self::assertSame( 'News', $rows['instances'][0]['workflowName'] );
        self::assertSame( 3, $rows['instances'][0]['defVersion'] );
        self::assertSame( 'news', $rows['instances'][0]['definition']['identifier'], 'the mini graph gets the definition' );
        self::assertCount( 3, $rows['instances'][0]['definition']['stages'] );
    }

    public function testRowCarriesTheStageDescription(): void
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft', 'description' => 'Write it here' ), array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'submit', 'name' => 'Submit', 'from' => 'draft', 'to' => 'ai', 'by' => 'person' ) ),
        ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () use ( $rules ) { return $rules; } );
        $this->instance( 3, 'draft' );
        $rows = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'Write it here', $rows['instances'][0]['stageDescription'] );
        $this->instance( 2, 'ai' );
        $rows = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        $byStage = array();
        foreach ( $rows['instances'] as $row )
            $byStage[$row['stage']] = $row['stageDescription'];
        self::assertSame( array( 'draft' => 'Write it here', 'ai' => '' ), $byStage );
    }

    /** @return string editLine of the one instance sitting in a stage with the given edit value (null: key absent) */
    private function editLineFor( $edit ): string
    {
        $stage = array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' );
        if ( $edit !== null )
            $stage['edit'] = $edit;
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( $stage, array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'submit', 'name' => 'Submit', 'from' => 'draft', 'to' => 'ai', 'by' => 'person' ) ),
        ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () use ( $rules ) { return $rules; } );
        $this->instance( 3, 'draft' );
        return $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['editLine'];
    }

    /** Scenario: Tab text */
    public function testRowNamesTheEditRuleOfItsStage(): void
    {
        self::assertSame( 'Editing is locked in this stage.', $this->editLineFor( 'nobody' ) );
        self::assertSame( 'Only the author may edit in this stage.', $this->editLineFor( 'author' ) );
        self::assertSame( "Only the stage's assignees may edit in this stage.", $this->editLineFor( 'assignees' ) );
    }

    public function testRowEditLineIsEmptyForAnyoneMissingAndUnknownValues(): void
    {
        self::assertSame( '', $this->editLineFor( 'anyone' ) );
        self::assertSame( '', $this->editLineFor( null ) );
        self::assertSame( '', $this->editLineFor( 'everybody' ) );
    }

    public function testAnEmptyTransitionOrStageNameFallsBackToTheIdentifier(): void
    {
        // The editor stores a transition without a name as "", not as a missing key: the button had no text.
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => '', 'kind' => 'draft' ), array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'submit', 'name' => '', 'from' => 'draft', 'to' => 'ai', 'by' => 'person' ) ),
        ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () use ( $rules ) { return $rules; } );
        $this->instance( 3, 'draft' );
        $rows = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'submit', $rows['instances'][0]['transitions'][0]['name'] );
        self::assertSame( 'draft', $rows['instances'][0]['stageName'] );
    }

    public function testHistoryShowsNamesAWordForTheSystemAndANoteSentence(): void
    {
        $instance = $this->instance( 3, 'ai' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id; $e->fromStage = 'draft'; $e->toStage = 'draft'; $e->firedBy = 'system'; $e->note = 'submit_not_available'; $e->created = 1001;
        $this->repo->appendHistory( $e );
        $f = new expWorkflowHistoryEntry();
        $f->instanceId = $instance->id; $f->fromStage = 'draft'; $f->toStage = 'ai'; $f->transition = 'submit'; $f->firedBy = 'person'; $f->created = 1002;
        $this->repo->appendHistory( $f );
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( array( 'Draft', 'Draft', '', 'System' ), array( $history[0]['fromName'], $history[0]['toName'], $history[0]['transitionName'], $history[0]['byText'] ) );
        self::assertStringStartsWith( 'Not published: no transition of this stage sends the version on', $history[0]['noteText'] );
        self::assertSame( array( 'Draft', 'AI draft', 'submit', 'Person' ), array( $history[1]['fromName'], $history[1]['toName'], $history[1]['transitionName'], $history[1]['byText'] ) );
        self::assertSame( '', $history[1]['noteText'] );
    }

    public function testTheEditLockedNoteNamesTheStage(): void
    {
        $instance = $this->instance( 3, 'ai' );
        foreach ( array( 'edit_locked:ai', 'edit_locked:Bad Stage', 'edit_locked:', 'edit_locked:ai x' ) as $i => $note )
        {
            $e = new expWorkflowHistoryEntry();
            $e->instanceId = $instance->id; $e->fromStage = 'ai'; $e->toStage = 'ai'; $e->firedBy = 'system'; $e->note = $note; $e->created = 1001 + $i;
            $this->repo->appendHistory( $e );
        }
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( 'Not published: the stage "ai" does not allow this user to edit or publish the content.', $history[0]['noteText'] );
        // anything that is not a stage id stays as written
        self::assertSame( array( 'edit_locked:Bad Stage', 'edit_locked:', 'edit_locked:ai x' ),
            array( $history[1]['noteText'], $history[2]['noteText'], $history[3]['noteText'] ) );
    }

    /** Scenario: History after a mail decision. D:add-workflow-mail-approval-links/9 */
    public function testAMailDecisionReadsAsTheUserViaMailLinkWithTheComment(): void
    {
        $instance = $this->instance( 3, 'review' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id; $e->fromStage = 'review'; $e->toStage = 'draft'; $e->transition = 'approve'; $e->firedBy = 'mail';
        $e->userId = 9; $e->note = 'Fine by legal'; $e->created = 1001;
        $this->repo->appendHistory( $e );
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        // No kernel here, so no user name: the word for the link stands in.
        self::assertSame( array( 'approve', 'Mail link', 'Fine by legal' ), array( $history[0]['transitionName'], $history[0]['byText'], $history[0]['noteText'] ) );
        $probe = new class( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function () { return null; }, static function () { return null; }, static function () { return array(); } ) extends expWorkflowContentTab
        {
            public static function by( $firedBy, $name ) { return self::firedByText( $firedBy, $name ); }
        };
        self::assertSame( 'Anna Approver (via mail link)', $probe::by( 'mail', 'Anna Approver' ) );
        self::assertSame( 'Anna Approver', $probe::by( 'person', 'Anna Approver' ) );
    }

    /** Scenario: Start stage moved on by a job (the history sentence). D:fix-workflow-designer-followups/2 */
    public function testAutomaticStepNoteReadsAsAWaitNotAnError(): void
    {
        $instance = $this->instance( 3, 'ai' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id; $e->fromStage = 'ai'; $e->toStage = 'ai'; $e->firedBy = 'system'; $e->note = 'awaits_automatic_step'; $e->created = 1001;
        $this->repo->appendHistory( $e );
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( 'Saved, not published yet: an automatic step (job, timer, object state or condition) moves this stage on; the version is published when the workflow reaches its published stage.', $history[0]['noteText'] );
    }

    /** D:fix-workflow-editor-usability/11 */
    public function testUndeliveredOutwardNotesReadAsSentences(): void
    {
        $instance = $this->instance( 3, 'review' );
        foreach ( array( 'not delivered (outward delivery off)', 'suppressed by bulk', 'no recipients' ) as $n => $note )
        {
            $e = new expWorkflowHistoryEntry();
            $e->instanceId = $instance->id; $e->fromStage = 'review'; $e->toStage = 'review'; $e->firedBy = 'system'; $e->kind = 'delivery';
            $e->note = $note; $e->created = 1001 + $n;
            $this->repo->appendHistory( $e );
        }
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( array( 'Not sent: outward delivery is switched off.', 'Not sent: suppressed (bulk).', 'no recipients' ),
            array_column( $history, 'noteText' ) );
    }

    public function testPendingTimersShowTheTransitionNameAndMarkOnlyReminders(): void
    {
        $instance = $this->instance( 3, 'review' );
        $this->repo->addTimer( $instance->id, 'approve', 'pending', 2000, 'fire' );
        $this->repo->addTimer( $instance->id, 'back', 'pending', 3000, 'remind' );
        $timers = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['timers'];
        self::assertSame( array( 'approve', '' ), array( $timers[0]['transitionName'], $timers[0]['kindText'] ) );
        self::assertSame( 'back', $timers[1]['transitionName'] );
        self::assertSame( 'Reminder', $timers[1]['kindText'] );
    }

    public function testNoJobLinkWithoutQueuePolicy(): void
    {
        $this->instance( 3, 'ai', 'job-uuid-1' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user( array( 'canViewJobs' => false ) ) );
        self::assertSame( '', $rows['instances'][0]['jobUrl'] );
        self::assertSame( 'job-uuid-1', $rows['instances'][0]['waitJob'] );
    }

    public function testTransitionsLimitedToWhatTheUserMayFire(): void
    {
        $this->instance( 3, 'review' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user( array( 'userRoleIds' => array( 5 ) ) ) );
        self::assertSame( array( array( 'id' => 'back', 'name' => 'back', 'comment' => 'required', 'votes' => 0, 'needed' => 0, 'ownVote' => false ) ), $rows['instances'][0]['transitions'] );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user( array( 'access' => array( 'accessWord' => 'no' ) ) ) );
        self::assertSame( array(), $rows['instances'][0]['transitions'] );
    }

    public function testStartOnlyForOwnDraftWithoutInstanceAndWithPolicy(): void
    {
        $facts = array( 'class' => 'article' );
        $rows = $this->tab->rows( 7, $this->versions(), $facts, $this->user() );
        self::assertSame( array( array( 'version' => 3, 'canStart' => true, 'reviewerChoice' => null ) ), $rows['drafts'], 'version 2 belongs to another user' );
        $rows = $this->tab->rows( 7, $this->versions(), $facts, $this->user( array( 'startAccess' => array( 'accessWord' => 'no' ) ) ) );
        self::assertSame( array( array( 'version' => 3, 'canStart' => false, 'reviewerChoice' => null ) ), $rows['drafts'] );
        $this->instance( 3, 'draft' );
        $rows = $this->tab->rows( 7, $this->versions(), $facts, $this->user() );
        self::assertSame( array(), $rows['drafts'] );
    }

    public function testNewestVersionFirst(): void
    {
        $this->instance( 1, 'draft' );
        $this->instance( 3, 'draft' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( array( 3, 1 ), array_column( $rows['instances'], 'version' ) );
    }

    public function testHistoryAndTimersOfTheInstanceOnly(): void
    {
        $a = $this->instance( 3, 'review' );
        $b = $this->instance( 1, 'review' );
        $this->repo->addTimer( $a->id, 'back', 'pending', 5000, 'fire' );
        $this->repo->addTimer( $b->id, 'back', 'pending', 6000, 'fire' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $a->id;
        $e->fromStage = 'ai';
        $e->toStage = 'review';
        $e->transition = 'done';
        $e->firedBy = 'job';
        $this->repo->appendHistory( $e );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( array( array( 'transition' => 'back', 'due' => 5000, 'kind' => 'fire', 'transitionName' => 'back', 'kindText' => '' ) ), $rows['instances'][0]['timers'] );
        self::assertSame( 'done', $rows['instances'][0]['history'][0]['transition'] );
        self::assertSame( array(), $rows['instances'][1]['history'] );
    }

    private function ended( int $version, string $status, int $modified ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'e' . $version;
        $i->definitionId = 1;
        $i->objectId = 7;
        $i->version = $version;
        $i->stage = 'review';
        $i->status = $status;
        $i->entered = $i->created = $i->modified = $modified;
        return $this->repo->insert( $i );
    }

    /** Scenario: After publishing */
    public function testEndedInstancesCarryOutcomeFinalStageNameAndHistory(): void
    {
        $a = $this->ended( 1, 'finished', 2000 );
        $b = $this->ended( 2, 'cancelled', 3000 );
        $this->instance( 3, 'review' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $a->id;
        $e->fromStage = 'ai';
        $e->toStage = 'review';
        $e->transition = 'done';
        $e->firedBy = 'job';
        $this->repo->appendHistory( $e );
        $c = new expWorkflowHistoryEntry();
        $c->instanceId = $b->id;
        $c->fromStage = 'review';
        $c->toStage = 'review';
        $c->firedBy = 'person';
        $c->note = 'Not now';
        $c->kind = 'cancel';
        $this->repo->appendHistory( $c );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( array( 2, 1 ), array_column( $rows['ended'], 'version' ), 'the one that ended last first' );
        self::assertSame( array( 'cancelled', 'finished' ), array_column( $rows['ended'], 'outcome' ) );
        self::assertSame( 'Review', $rows['ended'][1]['stageName'] );
        self::assertSame( 'News', $rows['ended'][1]['workflowName'] );
        self::assertSame( 2000, $rows['ended'][1]['ended'] );
        self::assertSame( 'done', $rows['ended'][1]['history'][0]['transition'] );
        self::assertSame( 'cancel', $rows['ended'][0]['history'][0]['kind'] );
        self::assertSame( 'Not now', $rows['ended'][0]['history'][0]['note'] );
        self::assertCount( 1, $rows['instances'], 'the running one stays in instances' );
    }

    public function testEndedInstancesStayWithinTheLimit(): void
    {
        $def = $this->def;
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 3, 'definition' => $def ); },
            static function () { return null; }, static function () { return array(); }, null, 2 );
        foreach ( array( 1, 2, 3 ) as $v )
            $this->ended( $v, 'finished', 1000 * $v );
        $rows = $tab->rows( 7, array(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( array( 3, 2 ), array_column( $rows['ended'], 'version' ) );
    }

    /** A person's note is shown as written, even when it looks like a system code. D:fix-workflow-runtime-robustness/10a */
    public function testOnlySystemEntriesGetASentenceForTheirNoteCode(): void
    {
        $instance = $this->instance( 3, 'ai' );
        $c = new expWorkflowHistoryEntry();
        $c->instanceId = $instance->id; $c->fromStage = 'ai'; $c->toStage = 'ai'; $c->firedBy = 'person'; $c->kind = 'comment'; $c->note = 'gate_error'; $c->created = 1001;
        $this->repo->appendHistory( $c );
        $history = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( 'gate_error', $history[0]['noteText'] );
    }

    /** The notes of the change gate get a sentence. D:add-workflow-content-change-gates/4 */
    public function testTheChangeGateNotesAreWorded(): void
    {
        $method = new ReflectionMethod( 'expWorkflowContentTab', 'noteText' );
        foreach ( array( 'already_held', 'no_longer_applies', 'request_refused' ) as $note )
            self::assertNotSame( $note, $method->invoke( null, $note ), $note );
    }

    /** The notes of the account enabler and its sweep failures get a sentence. D:add-workflow-registration-approval/4a */
    public function testTheAccountEnablerNotesAreWorded(): void
    {
        $method = new ReflectionMethod( 'expWorkflowContentTab', 'noteText' );
        foreach ( array( 'account_enabled', 'account_enabled_elsewhere', 'account_enabled_pending_finish', 'account_disabled_before_finish', 'awaits_confirmation', 'sweep_gave_up account:12' ) as $note )
            self::assertNotSame( $note, $method->invoke( null, $note ), $note );
        $failed = $method->invoke( null, 'sweep_failed account:12 RuntimeException' );
        self::assertStringStartsWith( 'The cron part could not enable the approved account (RuntimeException)', $failed );
    }

    /** The event type is available in the workflow editor of the kernel. D:add-workflow-content-change-gates/4 */
    public function testTheChangeGateEventTypeIsRegistered(): void
    {
        $ini = (string) file_get_contents( dirname( __DIR__, 3 ) . '/settings/workflow.ini.append.php' );
        self::assertStringContainsString( 'AvailableEventTypes[]=event_expworkflowchangegate', $ini );
        self::assertFileExists( dirname( __DIR__, 3 ) . '/eventtypes/event/expworkflowchangegate/expworkflowchangegatetype.php' );
    }
    public function testAHeldMoveReadsAsASentenceWithTheParentName(): void
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'm1'; $i->definitionId = 1; $i->objectId = 7; $i->version = 0; $i->stage = 'ai';
        $i->operation = 'move'; $i->operationArgs = array( 'node_id' => 4, 'new_parent_node_id' => 12 );
        $i->entered = $i->created = $i->modified = 1000;
        $this->repo->insert( $i );
        $def = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'ai', 'name' => 'AI draft', 'kind' => 'waiting' ) ),
            'transitions' => array() ) );
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () { return array(); }, null, 10, static function ( $id ) { return $id === 12 ? 'Press' : ''; } );
        $rows = $tab->rows( 7, array(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'move', $rows['instances'][0]['operation'] );
        self::assertSame( 'Move to Press waits for approval', $rows['instances'][0]['operationText'] );
        self::assertSame( 'AI draft', $rows['instances'][0]['stageName'] );
    }

    /** D:add-workflow-registration-approval/6 */
    public function testARegistrationInstanceReadsAsAccountApproval(): void
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'r1'; $i->definitionId = 1; $i->objectId = 7; $i->version = 0; $i->stage = 'draft';
        $i->operation = 'register'; $i->operationArgs = array( 'user_id' => 7 );
        $i->entered = $i->created = $i->modified = 1000;
        $this->repo->insert( $i );
        $rows = $this->tab->rows( 7, array(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'register', $rows['instances'][0]['operation'] );
        self::assertSame( 'Account approval', $rows['instances'][0]['operationText'] );
    }

    private function stateTab( ?callable $names ): expWorkflowContentTab
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'rights', 'name' => 'Rights check', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'cleared', 'from' => 'rights', 'to' => 'done', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ),
                                    array( 'id' => 'submit', 'from' => 'draft', 'to' => 'rights', 'by' => 'person' ) ) ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        return new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () use ( $rules ) { return $rules; }, null, 10, null, $names );
    }

    /** Scenario: Waiting for rights. D:add-workflow-object-state-trigger/10 */
    public function testARunningStageListsTheStatesItWaitsForWithTranslatedNames(): void
    {
        $this->instance( 3, 'rights' );
        $tab = $this->stateTab( static function ( $group, $state ) { return array( 'Rights', 'Cleared' ); } );
        $row = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0];
        self::assertCount( 1, $row['waitsFor'] );
        self::assertSame( array( 'rights', 'cleared', 'Rights', 'Cleared', 'Rights: Cleared' ),
            array( $row['waitsFor'][0]['group'], $row['waitsFor'][0]['state'], $row['waitsFor'][0]['groupName'], $row['waitsFor'][0]['stateName'], $row['waitsFor'][0]['text'] ) );
    }

    public function testWaitsForFallsBackToIdentifiersAndIsEmptyWithoutStateTransitions(): void
    {
        $this->instance( 3, 'rights' );
        $row = $this->stateTab( null )->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0];
        self::assertSame( 'rights: cleared', $row['waitsFor'][0]['text'] );
        $partial = $this->stateTab( static function () { return array( '', 'Cleared' ); } )->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0];
        self::assertSame( 'rights: Cleared', $partial['waitsFor'][0]['text'] );
        $this->instance( 1, 'review' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'];
        self::assertSame( array( array(), array() ), array( $rows[0]['waitsFor'], $rows[1]['waitsFor'] ) );
    }

    /** Scenario: Fired by object state in the history. D:add-workflow-object-state-trigger/10 */
    public function testAStateStartReadsAsObjectStateWithTheStateName(): void
    {
        $instance = $this->instance( 3, 'rights' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id; $e->fromStage = 'draft'; $e->toStage = 'draft'; $e->firedBy = 'state'; $e->note = 'state_start:rights/cleared'; $e->created = 1001;
        $this->repo->appendHistory( $e );
        $c = new expWorkflowHistoryEntry();
        $c->instanceId = $instance->id; $c->fromStage = 'draft'; $c->toStage = 'draft'; $c->firedBy = 'state'; $c->note = 'free text'; $c->created = 1002;
        $this->repo->appendHistory( $c );
        $tab = $this->stateTab( static function ( $group, $state ) { return array( 'Rights', 'Cleared' ); } );
        $history = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'];
        self::assertSame( 'Object state', $history[0]['byText'] );
        self::assertSame( 'Started because the state Rights: Cleared was assigned.', $history[0]['noteText'] );
        self::assertSame( 'free text', $history[1]['noteText'] );
    }

    public function testAPublishingInstanceHasNoOperationText(): void
    {
        $this->instance( 3, 'draft' );
        $rows = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        self::assertSame( 'publish', $rows['instances'][0]['operation'] );
        self::assertSame( '', $rows['instances'][0]['operationText'] );
    }


    private function tabWithMembers( ?callable $members, int $limit = 50 ): expWorkflowContentTab
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'pick', 'name' => 'Pick', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'review', 'name' => 'Review', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'draft', 'by' => 'person',
                       'author_selects' => array( 'from_groups' => array( 12 ), 'min' => 2, 'max' => 3 ) ) ),
        ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'pick', 'class' => 'article' ) ) );
        return new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'pick', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return $identifier === 'pick' ? array( 'id' => 1, 'definition' => $def ) : null; },
            static function () use ( $rules ) { return $rules; }, null, 10, null, null, $members, $limit );
    }

    private function draftChoice( expWorkflowContentTab $tab ): ?array
    {
        $rows = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
        return $rows['drafts'][0]['reviewerChoice'];
    }

    public function testReviewerCandidatesAreSortedByNameAndKeepTheChosen(): void
    {
        $tab = $this->tabWithMembers( static function ( array $groups, $limit ) { return array( 31 => 'Test Reviewer C', 30 => 'test reviewer a', 32 => 'Test Reviewer B' ); } );
        $choice = $this->draftChoice( $tab );
        self::assertSame( array( array( 'id' => 30, 'name' => 'test reviewer a' ), array( 'id' => 32, 'name' => 'Test Reviewer B' ), array( 'id' => 31, 'name' => 'Test Reviewer C' ) ), $choice['candidates'] );
        self::assertSame( 2, $choice['min'] );
        self::assertSame( 3, $choice['max'] );
        self::assertSame( array(), $choice['chosen'], 'chosen ids stay a separate list, the candidates are never filtered by them' );
    }

    public function testNoCandidatesAboveTheLimitOrWithoutTheCallable(): void
    {
        $many = static function () { return array( 1 => 'Test A', 2 => 'Test B', 3 => 'Test C' ); };
        self::assertNull( $this->draftChoice( $this->tabWithMembers( $many, 2 ) )['candidates'] );
        self::assertCount( 3, $this->draftChoice( $this->tabWithMembers( $many, 3 ) )['candidates'] );
        self::assertNull( $this->draftChoice( $this->tabWithMembers( null ) )['candidates'] );
    }

    private function conditionTab( array $when, ?callable $versionFacts, ?callable $attributeName = null ): expWorkflowContentTab
    {
        $def = new expWorkflowDefinition( array( 'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'content', 'name' => 'Complete content', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'name' => 'Done', 'kind' => 'published' ) ),
            'transitions' => array( array( 'id' => 'complete', 'from' => 'content', 'to' => 'done', 'by' => 'condition', 'when' => $when ),
                                    array( 'id' => 'submit', 'from' => 'draft', 'to' => 'content', 'by' => 'person' ) ) ) );
        return new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () { return array(); }, null, 10, null, null, null, 50, $versionFacts, $attributeName );
    }

    /** @return string[] the texts of the condition rows of the version 3 instance */
    private function conditionTexts( expWorkflowContentTab $tab ): array
    {
        $row = $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0];
        $texts = array();
        foreach ( $row['waitsFor'] as $wait )
        {
            if ( $wait['kind'] === 'condition' )
                $texts[] = $wait['text'];
        }
        return $texts;
    }

    private static function facts( array $attributes, array $related = array() ): array
    {
        return array( 'attributes' => $attributes, 'related' => $related );
    }

    /** Scenario: Missing alternative text. D:add-workflow-condition-transitions/7 */
    public function testAMissingAltTextIsListedAndHoldingTestsAreNot(): void
    {
        $this->instance( 3, 'content' );
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ), array( 'test' => 'alt_text', 'attribute' => 'image' ) ) );
        $facts = self::facts( array( 'title' => array( 'filled' => true ), 'image' => array( 'filled' => true, 'alt_text' => false ) ) );
        $names = array( 'image' => 'Image', 'title' => 'Title' );
        $tab = $this->conditionTab( $when, static function () use ( $facts ) { return $facts; }, static function ( $class, $attribute ) use ( $names ) { return $names[$attribute] ?? ''; } );
        self::assertSame( array( 'Image: alternative text missing' ), $this->conditionTexts( $tab ) );
    }

    public function testEmptyAndRelationSentencesFallBackToTheIdentifier(): void
    {
        $this->instance( 3, 'content' );
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ), array( 'test' => 'relation', 'attribute' => 'author' ) ) );
        $tab = $this->conditionTab( $when, static function () { return self::facts( array() ); } );
        self::assertSame( array( 'title: empty', 'author: no related object' ), $this->conditionTexts( $tab ) );
    }

    public function testNoRelatedObjectWithAndWithoutClass(): void
    {
        $this->instance( 3, 'content' );
        $when = array( 'all' => array( array( 'test' => 'related' ), array( 'test' => 'related', 'class' => 'image' ) ) );
        $tab = $this->conditionTab( $when, static function () { return self::facts( array(), array( 'folder' ) ); } );
        self::assertSame( array( 'No related object of class image' ), $this->conditionTexts( $tab ) );
        $none = $this->conditionTab( $when, static function () { return self::facts( array() ); } );
        self::assertSame( array( 'No related object', 'No related object of class image' ), $this->conditionTexts( $none ) );
    }

    public function testNoConditionRowsWithoutReaderWithoutRunningInstanceOrOnFailure(): void
    {
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ) ) );
        $this->instance( 3, 'content' );
        self::assertSame( array(), $this->conditionTexts( $this->conditionTab( $when, null ) ) );
        self::assertSame( array(), $this->conditionTexts( $this->conditionTab( $when, static function () { throw new RuntimeException( 'gone' ); } ) ) );
        self::assertSame( array(), $this->conditionTexts( $this->conditionTab( $when, static function () { return self::facts( array( 'title' => array( 'filled' => true ) ) ); } ) ) );
    }

    public function testFactsAreReadOncePerInstanceAndOnlyForConditionStages(): void
    {
        $reads = 0;
        $reader = static function () use ( &$reads ) { $reads++; return self::facts( array() ); };
        $when = array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'a' ), array( 'test' => 'filled', 'attribute' => 'b' ) ) );
        $this->instance( 3, 'content' );
        self::assertCount( 2, $this->conditionTexts( $this->conditionTab( $when, $reader ) ) );
        self::assertSame( 1, $reads );
        $reads = 0;
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->instance( 3, 'draft' );
        self::assertSame( array(), $this->conditionTexts( $this->conditionTab( $when, $reader ) ) );
        self::assertSame( 0, $reads );
    }

    /** Scenario: Fired by condition in the history. D:add-workflow-condition-transitions/7 */
    public function testAConditionFiringReadsAsCondition(): void
    {
        $instance = $this->instance( 3, 'done' );
        $e = new expWorkflowHistoryEntry();
        $e->instanceId = $instance->id; $e->fromStage = 'content'; $e->toStage = 'done'; $e->firedBy = 'condition'; $e->created = 1001;
        $this->repo->appendHistory( $e );
        $tab = $this->conditionTab( array( 'all' => array( array( 'test' => 'related' ) ) ), null );
        self::assertSame( 'Condition', $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0]['history'][0]['byText'] );
    }

    private function callbackTab( array $transitions ): array
    {
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'draft',
            'stages' => array( array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ), array( 'id' => 'wait', 'name' => 'Waiting', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'name' => 'Done', 'kind' => 'review' ) ),
            'transitions' => array_merge( array( array( 'id' => 'submit', 'from' => 'draft', 'to' => 'wait', 'by' => 'person' ) ), $transitions ),
        ) );
        $tab = new expWorkflowContentTab( $this->repo, new expWorkflowEngine( $this->repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 3, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () { return array(); } );
        return $tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() );
    }

    /** Scenario: Tab of a waiting instance. D:add-workflow-inbound-callbacks/10 */
    public function testAWaitingInstanceListsItsCallbackWithHookAndExpiryAndNoToken(): void
    {
        $this->instance( 3, 'wait' );
        $rows = $this->callbackTab( array(
            array( 'id' => 'ok', 'name' => 'Report ready', 'from' => 'wait', 'to' => 'done', 'by' => 'callback', 'hook' => 'translator', 'expires' => 'P2D' ),
            array( 'id' => 'late', 'from' => 'wait', 'to' => 'done', 'by' => 'callback', 'hook' => 'other' ),
            array( 'id' => 'elsewhere', 'from' => 'draft', 'to' => 'done', 'by' => 'callback', 'hook' => 'x' ),
        ) );
        $callbacks = $rows['instances'][0]['callbacks'];
        self::assertCount( 2, $callbacks, 'only the transitions of the current stage' );
        self::assertSame( array( 'ok', 'Report ready', 'translator', 1000 + 2 * 86400 ),
            array( $callbacks[0]['transition'], $callbacks[0]['transitionName'], $callbacks[0]['hook'], $callbacks[0]['expiresAt'] ) );
        self::assertSame( 1000 + 7 * 86400, $callbacks[1]['expiresAt'], 'default P7D' );
        self::assertStringNotContainsString( 'token', strtolower( json_encode( $callbacks ) ) );
    }

    public function testAnEndedInstanceAndAnInvalidDurationListNoCallback(): void
    {
        $this->instance( 3, 'wait' );
        $rows = $this->callbackTab( array( array( 'id' => 'bad', 'from' => 'wait', 'to' => 'done', 'by' => 'callback', 'hook' => 'h', 'expires' => 'soon' ) ) );
        self::assertSame( array(), $rows['instances'][0]['callbacks'] );
    }

    /** Scenario: History after a callback. D:add-workflow-inbound-callbacks/10 */
    public function testTheHistoryNamesTheHookOfACallbackTransition(): void
    {
        $i = $this->instance( 3, 'done' );
        foreach ( array( 'ok' => 'translator', 'gone' => '' ) as $transition => $hook )
        {
            $h = new expWorkflowHistoryEntry();
            $h->instanceId = $i->id;
            $h->fromStage = 'wait';
            $h->toStage = 'done';
            $h->transition = $transition;
            $h->firedBy = 'callback';
            $h->created = 1500;
            $this->repo->appendHistory( $h );
        }
        $rows = $this->callbackTab( array( array( 'id' => 'ok', 'from' => 'wait', 'to' => 'done', 'by' => 'callback', 'hook' => 'translator' ) ) );
        $history = $rows['instances'][0]['history'];
        self::assertSame( 'External system "translator"', $history[0]['byText'] );
        self::assertSame( 'External system "?"', $history[1]['byText'], 'the transition is gone from the pinned definition' );
    }

    /** @return array{0: expWorkflowContentTab, 1: expWorkflowArrayInstanceRepository} a tab on a definition whose stage "tr" joins eng-GB and fre-FR */
    private function joinTab(): array
    {
        $repo = new expWorkflowArrayInstanceRepository();
        $def = new expWorkflowDefinition( array(
            'identifier' => 'news', 'name' => 'News', 'start' => 'tr',
            'stages' => array( array( 'id' => 'tr', 'name' => 'Translations', 'kind' => 'waiting' ), array( 'id' => 'review', 'name' => 'Review', 'kind' => 'review' ),
                               array( 'id' => 'live', 'name' => 'Live', 'kind' => 'waiting' ) ),
            'transitions' => array( array( 'id' => 'joined', 'from' => 'tr', 'to' => 'live', 'by' => 'join', 'languages' => array( 'eng-GB', 'fre-FR' ) ) ),
        ) );
        $rules = array( new expWorkflowBinding( array( 'definition' => 'news', 'class' => 'article' ) ) );
        $tab = new expWorkflowContentTab( $repo, new expWorkflowEngine( $repo, new expWorkflowRecordingStageEffects() ),
            static function ( $id ) use ( $def ) { return array( 'identifier' => 'news', 'version' => 1, 'definition' => $def ); },
            static function ( $identifier ) use ( $def ) { return array( 'id' => 1, 'definition' => $def ); },
            static function () use ( $rules ) { return $rules; } );
        return array( $tab, $repo );
    }

    private function joinInstance( expWorkflowArrayInstanceRepository $repo, int $version, string $stage, string $language, string $status = 'running', int $parentId = 0, int $parentEntered = 0 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'j' . $version . $language . $status;
        $i->definitionId = 1;
        $i->objectId = 7;
        $i->version = $version;
        $i->stage = $stage;
        $i->language = $language;
        $i->status = $status;
        $i->parentId = $parentId;
        $i->parentEntered = $parentEntered;
        $i->entered = $i->created = $i->modified = 1000;
        return $repo->insert( $i );
    }

    private function joinRows( expWorkflowContentTab $tab ): array
    {
        $versions = array( array( 'version' => 3, 'status' => 0, 'creator' => 9 ), array( 'version' => 4, 'status' => 0, 'creator' => 9 ), array( 'version' => 5, 'status' => 0, 'creator' => 9 ) );
        $out = array();
        foreach ( $tab->rows( 7, $versions, array( 'class' => 'article' ), $this->user() )['instances'] as $row )
            $out[$row['version']] = $row;
        return $out;
    }

    /** Scenario: Tab of the source. D:add-workflow-translation-join/8 */
    public function testTheSourceTabListsEachLanguageOfTheRound(): void
    {
        list( $tab, $repo ) = $this->joinTab();
        $source = $this->joinInstance( $repo, 3, 'tr', 'ger-DE' );
        $this->joinInstance( $repo, 4, 'review', 'fre-FR', 'running', $source->id, $source->entered );
        $this->joinInstance( $repo, 5, 'live', 'eng-GB', 'finished', $source->id, $source->entered );
        $rows = $this->joinRows( $tab );
        self::assertSame( array(
            array( 'language' => 'eng-GB', 'state' => 'finished', 'stageName' => '' ),
            array( 'language' => 'fre-FR', 'state' => 'running', 'stageName' => 'Review' ),
        ), $rows[3]['round'] );
        self::assertNull( $rows[3]['parent'] );
    }

    /** A language without a child is "none"; finished beats running; cancelled children and children of an earlier entry are ignored. */
    public function testTheRoundPicksFinishedOverRunningAndIgnoresCancelled(): void
    {
        list( $tab, $repo ) = $this->joinTab();
        $source = $this->joinInstance( $repo, 3, 'tr', 'ger-DE' );
        $this->joinInstance( $repo, 4, 'review', 'fre-FR', 'running', $source->id, $source->entered );
        $this->joinInstance( $repo, 5, 'live', 'fre-FR', 'finished', $source->id, $source->entered );
        $this->joinInstance( $repo, 6, 'review', 'eng-GB', 'cancelled', $source->id, $source->entered );
        $this->joinInstance( $repo, 8, 'review', 'eng-GB', 'running', $source->id, $source->entered + 1 );
        $versions = array( array( 'version' => 3, 'status' => 0, 'creator' => 9 ) );
        $round = $tab->rows( 7, $versions, array( 'class' => 'article' ), $this->user() )['instances'][0]['round'];
        self::assertSame( array( 'none', 'finished' ), array_column( $round, 'state' ) );
    }

    /** Scenario: Tab of a translation. D:add-workflow-translation-join/8 */
    public function testTheTranslationTabNamesTheRoundItBelongsTo(): void
    {
        list( $tab, $repo ) = $this->joinTab();
        $source = $this->joinInstance( $repo, 3, 'tr', 'ger-DE' );
        $this->joinInstance( $repo, 4, 'review', 'fre-FR', 'running', $source->id, $source->entered );
        $rows = $this->joinRows( $tab );
        self::assertSame( array( 'version' => 3, 'stageName' => 'Translations' ), $rows[4]['parent'] );
        self::assertNull( $rows[4]['round'], 'a stage without join has no round' );
    }

    public function testTheParentRowIsOmittedOnceTheSourceHasEnded(): void
    {
        list( $tab, $repo ) = $this->joinTab();
        $source = $this->joinInstance( $repo, 3, 'tr', 'ger-DE', 'finished' );
        $this->joinInstance( $repo, 4, 'review', 'fre-FR', 'running', $source->id, $source->entered );
        self::assertNull( $this->joinRows( $tab )[4]['parent'] );
    }

    public function testAnInstanceWithoutJoinOrParentHasNeitherRoundNorParent(): void
    {
        $this->instance( 3, 'review' );
        $row = $this->tab->rows( 7, $this->versions(), array( 'class' => 'article' ), $this->user() )['instances'][0];
        self::assertNull( $row['round'] );
        self::assertNull( $row['parent'] );
    }

    public function testAJoinFiringReadsAsAllTranslationsFinished(): void
    {
        $method = new ReflectionMethod( expWorkflowContentTab::class, 'firedByText' );
        self::assertSame( 'all translations finished', $method->invoke( null, 'join', '' ) );
    }
}
