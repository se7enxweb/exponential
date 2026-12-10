<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestnotifyaction.php';

class expWorkflowValidatorTest extends TestCase
{
    private function minimal(): array
    {
        return array(
            'identifier' => 'news_article',
            'name' => 'News article',
            'start' => 'draft',
            'stages' => array(
                array( 'id' => 'draft', 'name' => 'Draft', 'kind' => 'draft' ),
                array( 'id' => 'published', 'name' => 'Published', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
            ),
        );
    }

    /** @return string[] "<target type>:<target id>:<key>" */
    private function keys( array $data ): array
    {
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment() );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    public function testMinimalDefinitionIsAccepted(): void
    {
        self::assertSame( array(), $this->keys( $this->minimal() ) );
    }

    public function testNonBooleanShareNotesIsReported(): void
    {
        foreach ( array( 'yes', 1, null ) as $value )
        {
            $d = $this->minimal();
            $d['share_notes'] = $value;
            self::assertSame( array( 'definition::share_notes_invalid' ), $this->keys( $d ) );
        }
        $d = $this->minimal();
        $d['share_notes'] = true;
        self::assertSame( array(), $this->keys( $d ) );
    }

    public function testLayoutDoesNotAffectValidity(): void
    {
        $a = $this->minimal();
        $b = $this->minimal();
        $a['layout'] = array( 'draft' => array( 1, 2 ) );
        $b['layout'] = array( 'published' => array( 9, 9 ), 'x' => 'y' );
        self::assertSame( $this->keys( $a ), $this->keys( $b ) );
        $a['start'] = 'nowhere';
        $b['start'] = 'nowhere';
        self::assertSame( $this->keys( $a ), $this->keys( $b ) );
        self::assertNotSame( array(), $this->keys( $a ) );
    }

    public function testInvalidDefinitionIdentifier(): void
    {
        $d = $this->minimal();
        $d['identifier'] = 'News-Article';
        self::assertSame( array( 'definition::invalid_identifier' ), $this->keys( $d ) );
    }

    public function testDuplicateStageId(): void
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'review', 'kind' => 'waiting' );
        $d['stages'][] = array( 'id' => 'review', 'kind' => 'waiting' );
        $d['transitions'][] = array( 'id' => 'to_review', 'from' => 'draft', 'to' => 'review', 'by' => 'person' );
        $d['transitions'][] = array( 'id' => 'back', 'from' => 'review', 'to' => 'draft', 'by' => 'person' );
        self::assertSame( array( 'stage:review:duplicate_stage_id' ), $this->keys( $d ) );
    }

    public function testInvalidTransitionId(): void
    {
        $d = $this->minimal();
        $d['transitions'][0]['id'] = 'Send-Back';
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment() );
        self::assertCount( 1, $findings );
        self::assertSame( 'invalid_transition_id', $findings[0]->key );
        self::assertSame( 'Send-Back', $findings[0]->targetId );
        self::assertSame( expWorkflowValidator::ID_PATTERN, $findings[0]->params['pattern'] );
    }

    public function testDuplicateTransitionId(): void
    {
        $d = $this->minimal();
        $d['transitions'][] = array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person' );
        self::assertSame( array( 'transition:submit:duplicate_transition_id' ), $this->keys( $d ) );
    }

    public function testUnknownKind(): void
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'wait', 'kind' => 'pending' );
        $d['transitions'][] = array( 'id' => 'go', 'from' => 'draft', 'to' => 'wait', 'by' => 'person' );
        self::assertSame( array( 'stage:wait:unknown_kind' ), $this->keys( $d ) );
    }

    public function testStartNamesMissingStage(): void
    {
        $d = $this->minimal();
        $d['start'] = 'intake';
        self::assertSame( array( 'definition::start_missing' ), $this->keys( $d ) );
    }

    public function testEmptyStartIsUnsetNotMissing(): void
    {
        $d = $this->minimal();
        $d['start'] = '';
        self::assertSame( array( 'definition::start_unset' ), $this->keys( $d ) );
    }

    public function testStartIsPublishedStage(): void
    {
        $d = $this->minimal();
        $d['start'] = 'published';
        self::assertContains( 'stage:published:start_kind', $this->keys( $d ) );
    }

    public function testStartIsClosedStage(): void
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'gone', 'kind' => 'closed' );
        $d['start'] = 'gone';
        self::assertContains( 'stage:gone:start_kind', $this->keys( $d ) );
    }

    public function testOrphanStage(): void
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'legal', 'kind' => 'closed' );
        self::assertSame( array( 'stage:legal:orphan_stage' ), $this->keys( $d ) );
    }

    public function testStageDescriptionLimit(): void
    {
        $d = $this->minimal();
        $d['stages'][0]['description'] = str_repeat( 'ä', 200 );
        self::assertSame( array(), $this->keys( $d ), '200 characters, counted as characters not bytes' );
        $d['stages'][0]['description'] = str_repeat( 'ä', 201 );
        self::assertSame( array( 'stage:draft:stage_description_invalid' ), $this->keys( $d ) );
        $d['stages'][0]['description'] = 5;
        self::assertSame( array( 'stage:draft:stage_description_invalid' ), $this->keys( $d ) );
        unset( $d['stages'][0]['description'] );
        self::assertSame( array(), $this->keys( $d ), 'missing is valid' );
    }

    public function testNoPublishedStageReachable(): void
    {
        $d = $this->minimal();
        $d['transitions'] = array();
        self::assertSame( array( 'stage:published:orphan_stage', 'definition::no_published_reachable' ), $this->keys( $d ) );
    }

    public function testNoPublishedStageAtAll(): void
    {
        $d = $this->minimal();
        $d['stages'] = array( array( 'id' => 'draft', 'kind' => 'draft' ) );
        $d['transitions'] = array();
        self::assertSame( array( 'definition::no_published_reachable' ), $this->keys( $d ) );
    }

    private function withReview(): array
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'review', 'kind' => 'waiting' );
        $d['transitions'] = array(
            array( 'id' => 'submit', 'from' => 'draft', 'to' => 'review', 'by' => 'person', 'submit' => true ),
            array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'person', 'roles' => array( 4 ) ),
        );
        return $d;
    }

    private function keysWithRoles( array $data ): array
    {
        $env = new expWorkflowArrayEnvironment( array( 'roles' => array( 4 ) ) );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), $env );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    public function testWorkflowWithReviewIsAccepted(): void
    {
        self::assertSame( array(), $this->keysWithRoles( $this->withReview() ) );
    }

    public function testTransitionToMissingStage(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['to'] = 'approvd';
        self::assertContains( 'transition:approve:unknown_to_stage', $this->keysWithRoles( $d ) );
    }

    public function testUnconnectedTransitionIsToUnset(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['to'] = '';
        $keys = $this->keysWithRoles( $d );
        self::assertContains( 'transition:approve:to_unset', $keys );
        self::assertNotContains( 'transition:approve:unknown_to_stage', $keys );
    }

    public function testTransitionFromMissingStage(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['from'] = 'revue';
        self::assertContains( 'transition:approve:unknown_from_stage', $this->keysWithRoles( $d ) );
    }

    public function testUnknownTrigger(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['by'] = 'cron';
        self::assertContains( 'transition:approve:unknown_trigger', $this->keysWithRoles( $d ) );
    }

    public function testMalformedTransitionFieldsDoNotThrow(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['from'] = array( 1 );
        $d['transitions'][1]['to'] = 5;
        $d['transitions'][1]['by'] = null;
        $keys = $this->keysWithRoles( $d );
        self::assertContains( 'transition:approve:unknown_from_stage', $keys );
        self::assertContains( 'transition:approve:unknown_to_stage', $keys );
        self::assertContains( 'transition:approve:unknown_trigger', $keys );
        $d = $this->withReview();
        $d['transitions'][1]['roles'] = 'admin';
        $d['transitions'][1]['comment'] = array();
        self::assertContains( 'transition:approve:invalid_comment_mode', $this->keysWithRoles( $d ) );
    }

    public function testWaitingStageWithoutOutgoingTransition(): void
    {
        $d = $this->withReview();
        array_pop( $d['transitions'] );
        $d['stages'][1]['kind'] = 'closed';
        $d['stages'][] = array( 'id' => 'extra', 'kind' => 'published' );
        $d['transitions'][] = array( 'id' => 'finish', 'from' => 'draft', 'to' => 'extra', 'by' => 'person' );
        self::assertContains( 'stage:review:waiting_dead_end', $this->keysWithRoles( $d ) );
    }

    public function testTwoSubmitTransitionsFromOneDraftStage(): void
    {
        $d = $this->withReview();
        $d['transitions'][] = array( 'id' => 'submit_again', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true );
        $keys = $this->keysWithRoles( $d );
        self::assertContains( 'transition:submit_again:duplicate_submit', $keys );
        self::assertNotContains( 'transition:submit:duplicate_submit', $keys );
    }

    public function testSubmitLeavingWaitingStage(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['submit'] = true;
        self::assertSame( array( 'transition:approve:submit_not_from_draft' ), $this->keysWithRoles( $d ) );
    }

    public function testUnknownRole(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['roles'] = array( 4, 9999 );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array( 'roles' => array( 4 ) ) ) );
        self::assertCount( 1, $findings );
        self::assertSame( 'unknown_role', $findings[0]->key );
        self::assertSame( 'approve', $findings[0]->targetId );
        self::assertSame( '9999', (string) $findings[0]->params['role'] );
    }

    public function testInvalidCommentMode(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['comment'] = 'always';
        self::assertSame( array( 'transition:approve:invalid_comment_mode' ), $this->keysWithRoles( $d ) );
        $d['transitions'][1]['comment'] = 'required';
        self::assertSame( array(), $this->keysWithRoles( $d ) );
    }

    public function testRolesAndCommentAreCheckedForPersonTransitionsOnly(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['by'] = 'timer';
        $d['transitions'][1]['at'] = array( 'after' => 'P1D' );
        $d['transitions'][1]['roles'] = array( 9999 );
        $d['transitions'][1]['comment'] = 'always';
        self::assertSame( array(), $this->keysWithRoles( $d ) );
    }

    private function keysWith( array $data, array $env ): array
    {
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $data ), new expWorkflowArrayEnvironment( $env ) );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    public function testQuorumOnTransitionLeavingDraftStage(): void
    {
        $d = $this->minimal();
        $d['transitions'][0]['quorum'] = array( 'min' => 2 );
        self::assertSame( array( 'transition:submit:review_option_not_from_waiting' ), $this->keys( $d ) );
    }

    public function testWellFormedReviewOptionsAreAccepted(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['quorum'] = array( 'min' => 2 );
        $d['transitions'][1]['veto'] = false;
        $d['transitions'][1]['reviewers_may_edit'] = true;
        $d['transitions'][1]['author_selects'] = array( 'from_groups' => array( 12 ), 'min' => 1, 'max' => 3 );
        self::assertSame( array(), $this->keysWith( $d, array( 'roles' => array( 4 ), 'groups' => array( 12 ) ) ) );
    }

    public function testMalformedQuorumAndFlags(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['quorum'] = array( 'min' => 0 );
        $d['transitions'][1]['veto'] = 'yes';
        $d['transitions'][1]['reviewers_may_edit'] = 1;
        self::assertSame(
            array( 'transition:approve:invalid_quorum', 'transition:approve:invalid_veto', 'transition:approve:invalid_reviewers_may_edit' ),
            $this->keysWithRoles( $d )
        );
    }

    public function testAuthorSelectionWithMinAboveMax(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['author_selects'] = array( 'from_groups' => array( 12 ), 'min' => 3, 'max' => 2 );
        self::assertSame( array( 'transition:approve:invalid_author_selects' ), $this->keysWith( $d, array( 'roles' => array( 4 ), 'groups' => array( 12 ) ) ) );
    }

    public function testAuthorSelectionGroupsAndShape(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['author_selects'] = array( 'from_groups' => array( 12, 99 ), 'min' => 1, 'max' => 2 );
        self::assertSame( array( 'transition:approve:unknown_group' ), $this->keysWith( $d, array( 'roles' => array( 4 ), 'groups' => array( 12 ) ) ) );
        $d['transitions'][1]['author_selects'] = array( 'from_groups' => array(), 'min' => 1, 'max' => 2 );
        self::assertSame( array( 'transition:approve:invalid_author_selects' ), $this->keysWithRoles( $d ) );
        $d['transitions'][1]['author_selects'] = 'all';
        self::assertSame( array( 'transition:approve:invalid_author_selects' ), $this->keysWithRoles( $d ) );
    }

    private function withJob(): array
    {
        $d = $this->minimal();
        $d['start'] = 'ai_draft';
        $d['stages'][] = array( 'id' => 'ai_draft', 'kind' => 'draft', 'on_enter' => array( array( 'action' => 'expai.draft' ) ) );
        $d['transitions'] = array(
            array( 'id' => 'ai_ok', 'from' => 'ai_draft', 'to' => 'draft', 'by' => 'job', 'on' => 'done' ),
            array( 'id' => 'ai_failed', 'from' => 'ai_draft', 'to' => 'draft', 'by' => 'job', 'on' => 'failed' ),
            array( 'id' => 'submit', 'from' => 'draft', 'to' => 'published', 'by' => 'person', 'submit' => true ),
        );
        return $d;
    }

    private const JOB_ENV = array( 'actions' => array( 'expai.draft', 'hide' ), 'jobActions' => array( 'expai.draft' ) );

    public function testJobStageIsAccepted(): void
    {
        self::assertSame( array(), $this->keysWith( $this->withJob(), self::JOB_ENV ) );
    }

    public function testJobTransitionWithoutJobAction(): void
    {
        $d = $this->withJob();
        $d['stages'][2]['on_enter'] = array( array( 'action' => 'hide' ) );
        $d['transitions'][0]['from'] = 'draft';
        $d['transitions'][1]['from'] = 'draft';
        $keys = $this->keysWith( $d, self::JOB_ENV );
        self::assertContains( 'transition:ai_ok:job_without_job_action', $keys );
        self::assertContains( 'transition:ai_failed:job_without_job_action', $keys );
    }

    public function testMissingFailurePath(): void
    {
        $d = $this->withJob();
        array_splice( $d['transitions'], 1, 1 );
        self::assertSame( array( 'stage:ai_draft:missing_job_path' ), $this->keysWith( $d, self::JOB_ENV ) );
    }

    public function testInvalidJobOutcomeAndTwoJobActions(): void
    {
        $d = $this->withJob();
        $d['transitions'][0]['on'] = 'success';
        $keys = $this->keysWith( $d, self::JOB_ENV );
        self::assertContains( 'transition:ai_ok:invalid_job_on', $keys );
        $d = $this->withJob();
        $d['stages'][2]['on_enter'][] = array( 'action' => 'expai.draft' );
        $keys = $this->keysWith( $d, self::JOB_ENV );
        self::assertContains( 'stage:ai_draft:multiple_job_actions', $keys );
        self::assertNotContains( 'transition:ai_ok:job_without_job_action', $keys );
    }

    private function withTimer( array $at, array $extra = array() ): array
    {
        $d = $this->withReview();
        $d['transitions'][1] = array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'timer', 'at' => $at ) + $extra;
        return $d;
    }

    public function testValidTimersAreAccepted(): void
    {
        $env = array( 'roles' => array( 4 ) );
        self::assertSame( array(), $this->keysWith( $this->withTimer( array( 'attribute' => 'publish_date', 'fallback' => 'now' ) ), $env ) );
        self::assertSame( array(), $this->keysWith( $this->withTimer( array( 'after' => 'P2D' ) ), $env ) );
        self::assertSame( array(), $this->keysWith( $this->withTimer( array( 'after' => 'PT36H' ), array( 'remind' => array( 'before' => 'P1W', 'to' => 'owner' ) ) ), $env ) );
    }

    public function testInvalidDuration(): void
    {
        foreach ( array( '2 days', 'P', 'PT', 'P2', '', 5 ) as $after )
        {
            self::assertSame( array( 'transition:approve:invalid_duration' ), $this->keys( $this->withTimer( array( 'after' => $after ) ) ), var_export( $after, true ) );
        }
    }

    public function testBothAttributeAndDuration(): void
    {
        self::assertSame( array( 'transition:approve:invalid_timer_at' ), $this->keys( $this->withTimer( array( 'attribute' => 'publish_date', 'after' => 'P1D' ) ) ) );
    }

    public function testTimerAtShape(): void
    {
        self::assertSame( array( 'transition:approve:invalid_timer_at' ), $this->keys( $this->withTimer( array() ) ) );
        $d = $this->withTimer( array( 'attribute' => 'Publish Date' ) );
        self::assertSame( array( 'transition:approve:invalid_timer_at' ), $this->keys( $d ) );
        $d = $this->withTimer( array( 'attribute' => 'publish_date', 'fallback' => 'later' ) );
        self::assertSame( array( 'transition:approve:invalid_fallback' ), $this->keys( $d ) );
        $d = $this->withReview();
        $d['transitions'][1] = array( 'id' => 'approve', 'from' => 'review', 'to' => 'published', 'by' => 'timer' );
        self::assertSame( array( 'transition:approve:invalid_timer_at' ), $this->keys( $d ) );
    }

    public function testRemindShape(): void
    {
        $at = array( 'after' => 'P2D' );
        self::assertSame( array( 'transition:approve:invalid_remind' ), $this->keys( $this->withTimer( $at, array( 'remind' => array( 'before' => '2 days', 'to' => 'owner' ) ) ) ) );
        self::assertSame( array( 'transition:approve:invalid_remind' ), $this->keys( $this->withTimer( $at, array( 'remind' => array( 'before' => 'P1D' ) ) ) ) );
        self::assertSame( array( 'transition:approve:invalid_remind' ), $this->keys( $this->withTimer( $at, array( 'remind' => 'P1D' ) ) ) );
        self::assertSame( array( 'transition:approve:invalid_remind' ), $this->keys( $this->withTimer( $at, array( 'remind' => array( 'before' => 'P1D', 'to' => 'bogus' ) ) ) ) );
    }

    public function testReviewOptionOnNonPersonTransitionIsReported(): void
    {
        $d = $this->withTimer( array( 'after' => 'P1D' ), array( 'veto' => true ) );
        self::assertSame( array( 'transition:approve:review_option_not_person' ), $this->keys( $d ) );
    }

    public function testDurationWithTrailingNewlineIsInvalid(): void
    {
        self::assertSame( array( 'transition:approve:invalid_duration' ), $this->keys( $this->withTimer( array( 'after' => "P1D\n" ) ) ) );
    }

    public function testUnknownAction(): void
    {
        $d = $this->minimal();
        $d['stages'][0]['on_enter'] = array( array( 'action' => 'tweet' ), array( 'action' => 'hide' ) );
        $d['transitions'][0]['actions'] = array( array( 'action' => 'untweet' ) );
        self::assertSame( array( 'stage:draft:unknown_action', 'transition:submit:unknown_action' ), $this->keysWith( $d, array( 'actions' => array( 'hide' ) ) ) );
        $f = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array( 'actions' => array( 'hide' ) ) ) );
        self::assertSame( 'tweet', $f[0]->params['action'] );
    }

    public function testNotifyWithoutRecipientIsReportedAtTheTransition(): void
    {
        $d = $this->minimal();
        $d['transitions'][0]['actions'] = array( array( 'action' => 'notify' ), array( 'action' => 'notify', 'to' => 'owner' ) );
        $env = array( 'actions' => array( 'notify' ), 'actionObjects' => array( 'notify' => new expWorkflowTestNotifyAction() ) );
        self::assertSame( array( 'transition:submit:action_param_missing' ), $this->keysWith( $d, $env ) );
        $d['stages'][0]['on_enter'] = array( array( 'action' => 'notify' ) );
        self::assertSame( array( 'stage:draft:action_param_missing', 'transition:submit:action_param_missing' ), $this->keysWith( $d, $env ) );
    }

    public function testActionParametersUnderParamsAreRead(): void
    {
        // The editor writes { action, params: { to } }; the validator must see `to`, not a key `params`.
        $d = $this->minimal();
        $d['transitions'][0]['actions'] = array( array( 'action' => 'notify', 'params' => array( 'to' => array( 'author' ) ) ) );
        $env = array( 'actions' => array( 'notify' ), 'actionObjects' => array( 'notify' => new expWorkflowTestNotifyAction() ) );
        self::assertSame( array(), $this->keysWith( $d, $env ) );
        $d['transitions'][0]['actions'] = array( array( 'action' => 'notify', 'params' => array() ) );
        self::assertSame( array( 'transition:submit:action_param_missing' ), $this->keysWith( $d, $env ) );
    }

    public function testQueueMissingAtStageAndTransitionOncePerTarget(): void
    {
        $d = $this->minimal();
        $d['stages'][0]['on_enter'] = array( array( 'action' => 'hide' ), array( 'action' => 'hide' ) );
        $d['transitions'][0]['actions'] = array( array( 'action' => 'hide' ) );
        self::assertSame( array( 'stage:draft:queue_missing', 'transition:submit:queue_missing' ), $this->keysWith( $d, array( 'actions' => array( 'hide' ), 'queue' => false ) ) );
        self::assertSame( array(), $this->keysWith( $d, array( 'actions' => array( 'hide' ) ) ) );
    }

    public function testQueueMissingAtTimerTransition(): void
    {
        $d = $this->withTimer( array( 'after' => 'P1D' ) );
        self::assertSame( array( 'transition:approve:queue_missing' ), $this->keysWith( $d, array( 'queue' => false ) ) );
    }

    public function testNoQueueMissingForPersonTransitionsOnly(): void
    {
        self::assertSame( array(), $this->keysWith( $this->minimal(), array( 'queue' => false ) ) );
    }

    public function testUnknownAssigneeGroup(): void
    {
        $d = $this->minimal();
        $d['stages'][0]['assignee'] = array( 'groups' => array( 123, 5 ) );
        self::assertSame( array( 'stage:draft:unknown_group' ), $this->keysWith( $d, array( 'groups' => array( 5 ) ) ) );
        $d['stages'][0]['assignee'] = array( 'groups' => 'x' );
        self::assertSame( array( 'stage:draft:unknown_group' ), $this->keysWith( $d, array( 'groups' => array( 5 ) ) ) );
    }

    public function testSeveralErrorsAtOnce(): void
    {
        $d = $this->minimal();
        $d['start'] = 'nowhere';
        $d['transitions'][] = array( 'id' => 'bad', 'from' => 'draft', 'to' => 'missing', 'by' => 'person' );
        $keys = $this->keys( $d );
        self::assertContains( 'definition::start_missing', $keys );
        self::assertContains( 'transition:bad:unknown_to_stage', $keys );
    }

    public function testMalformedActionsAndAssigneeDoNotThrow(): void
    {
        $d = $this->minimal();
        $d['stages'][0]['on_enter'] = array( 'x', array( 'foo' => 1 ) );
        $d['stages'][0]['assignee'] = array( 'groups' => array( array( 1 ) ) );
        $d['transitions'][0]['actions'] = 'nope';
        self::assertSame( array( 'stage:draft:unknown_action', 'stage:draft:unknown_action', 'stage:draft:unknown_group' ), $this->keysWith( $d, array() ) );
    }

    public function testBoundClassLacksTimerAttribute(): void
    {
        $d = $this->withTimer( array( 'attribute' => 'expiry_date' ) );
        $env = array( 'bound' => array( 'news_article' => array( 'article' ) ), 'attributes' => array( 'article' => array( 'title' => 'ezstring' ) ) );
        self::assertSame( array( 'transition:approve:timer_attribute_missing' ), $this->keysWith( $d, $env ) );
        $f = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( $env ) );
        self::assertSame( 'article', $f[0]->params['class'] );
    }

    public function testTimerAttributeOfWrongTypeAndRightTypes(): void
    {
        $d = $this->withTimer( array( 'attribute' => 'expiry_date' ) );
        $bound = array( 'news_article' => array( 'article', 'page' ) );
        $wrong = array( 'bound' => $bound, 'attributes' => array( 'article' => array( 'expiry_date' => 'ezstring' ), 'page' => array( 'expiry_date' => 'ezdate' ) ) );
        self::assertSame( array( 'transition:approve:timer_attribute_type' ), $this->keysWith( $d, $wrong ) );
        $right = array( 'bound' => $bound, 'attributes' => array( 'article' => array( 'expiry_date' => 'ezdatetime' ), 'page' => array( 'expiry_date' => 'ezdate' ) ) );
        self::assertSame( array(), $this->keysWith( $d, $right ) );
    }

    public function testDurationTimerAndUnboundDefinitionNeedNoAttribute(): void
    {
        self::assertSame( array(), $this->keysWith( $this->withTimer( array( 'after' => 'P1D' ) ), array( 'bound' => array( 'news_article' => array( 'article' ) ) ) ) );
        self::assertSame( array(), $this->keysWith( $this->withTimer( array( 'attribute' => 'expiry_date' ) ), array() ) );
    }

    public function testTrailingNewlineInIdsIsRefused(): void
    {
        $d = $this->minimal();
        $d['identifier'] = "news\n";
        self::assertContains( 'definition::invalid_identifier', $this->keys( $d ) );
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => "review\n", 'kind' => 'waiting' );
        self::assertContains( "stage:review\n:invalid_stage_id", $this->keys( $d ) );
        $d = $this->minimal();
        $d['transitions'][0]['id'] = "approve\n";
        self::assertContains( "transition:approve\n:invalid_transition_id", $this->keys( $d ) );
    }

    /** @return string[] keys with a given state environment, own group wf_news_article */
    private function stateKeys( array $transition ): array
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'check', 'kind' => 'waiting' );
        $d['transitions'][0]['to'] = 'check';
        $d['transitions'][] = array_merge( array( 'id' => 'cleared', 'from' => 'check', 'to' => 'published', 'by' => 'state' ), $transition );
        $env = new expWorkflowArrayEnvironment( array( 'queue' => true, 'stateGroups' => array( 'rights' => array( 'cleared', 'denied' ), 'wf_news_article' => array( 'draft', 'check' ) ) ) );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), $env );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    /** D:add-workflow-object-state-trigger/9 */
    public function testStateTriggerIsAcceptedWithAKnownState(): void
    {
        self::assertSame( array(), $this->stateKeys( array( 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) ) ) );
    }

    public function testStateTriggerWithoutStateIsReported(): void
    {
        foreach ( array( array(), array( 'state' => 'cleared' ), array( 'state' => array( 'group' => 'rights' ) ), array( 'state' => array( 'group' => '', 'state' => 'x' ) ) ) as $t )
            self::assertSame( array( 'transition:cleared:state_trigger_missing' ), $this->stateKeys( $t ) );
    }

    /** Scenario: Unknown state. */
    public function testUnknownStateGroupAndStateAreReported(): void
    {
        self::assertSame( array( 'transition:cleared:unknown_state_group' ), $this->stateKeys( array( 'state' => array( 'group' => 'nope', 'state' => 'x' ) ) ) );
        self::assertSame( array( 'transition:cleared:unknown_state' ), $this->stateKeys( array( 'state' => array( 'group' => 'rights', 'state' => 'nope' ) ) ) );
    }

    /** Scenario: Own stage group refused. */
    public function testOwnStageGroupIsRefused(): void
    {
        self::assertSame( array( 'transition:cleared:state_trigger_own_group' ), $this->stateKeys( array( 'state' => array( 'group' => 'wf_news_article', 'state' => 'draft' ) ) ) );
    }

    public function testStateTriggerNeedsAQueue(): void
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'check', 'kind' => 'waiting' );
        $d['transitions'][0]['to'] = 'check';
        $d['transitions'][] = array( 'id' => 'cleared', 'from' => 'check', 'to' => 'published', 'by' => 'state', 'state' => array( 'group' => 'rights', 'state' => 'cleared' ) );
        $env = new expWorkflowArrayEnvironment( array( 'queue' => false, 'stateGroups' => array( 'rights' => array( 'cleared' ) ) ) );
        $keys = array_map( static function ( $f ) { return $f->key; }, ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), $env ) );
        self::assertSame( array( 'queue_missing' ), $keys );
    }

    /** @return string[] keys of a minimal definition whose second stage is left by a condition transition */
    private function conditionKeys( array $transition, array $env = array( 'queue' => true ) ): array
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'check', 'kind' => 'waiting' );
        $d['transitions'][0]['to'] = 'check';
        $d['transitions'][] = array_merge( array( 'id' => 'ready', 'from' => 'check', 'to' => 'published', 'by' => 'condition' ), $transition );
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( $env ) );
        return array_map( static function ( $f ) { return $f->targetType . ':' . $f->targetId . ':' . $f->key; }, $findings );
    }

    /** D:add-workflow-condition-transitions/4 */
    public function testConditionTriggerIsKnownAndWellFormedConditionHasNoFindings(): void
    {
        self::assertSame( array(), $this->conditionKeys( array( 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ) ) ) ) ) );
    }

    public function testConditionStructureFindingsReachTheTransition(): void
    {
        self::assertSame( array( 'transition:ready:condition_missing' ), $this->conditionKeys( array() ) );
        self::assertSame( array( 'transition:ready:condition_missing' ), $this->conditionKeys( array( 'when' => array( 'all' => array() ) ) ) );
        $many = array_fill( 0, 21, array( 'test' => 'filled', 'attribute' => 'title' ) );
        self::assertSame( array( 'transition:ready:condition_too_many' ), $this->conditionKeys( array( 'when' => array( 'all' => $many ) ) ) );
        self::assertSame( array( 'transition:ready:condition_unknown_test' ), $this->conditionKeys( array( 'when' => array( 'all' => array( array( 'test' => 'nope' ) ) ) ) ) );
        self::assertSame( array( 'transition:ready:condition_test_invalid' ), $this->conditionKeys( array( 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title', 'extra' => 1 ) ) ) ) ) );
    }

    public function testConditionTriggerNeedsAQueue(): void
    {
        self::assertSame( array( 'transition:ready:queue_missing' ), $this->conditionKeys( array( 'when' => array( 'all' => array( array( 'test' => 'filled', 'attribute' => 'title' ) ) ) ), array( 'queue' => false ) ) );
    }

    /** @return array definition whose `ready` transition is a condition with the given tests */
    private function conditionDefinition( array $tests ): array
    {
        $d = $this->minimal();
        $d['stages'][] = array( 'id' => 'check', 'kind' => 'waiting' );
        $d['transitions'][0]['to'] = 'check';
        $d['transitions'][] = array( 'id' => 'ready', 'from' => 'check', 'to' => 'published', 'by' => 'condition', 'when' => array( 'all' => $tests ) );
        return $d;
    }

    /** @return string[] */
    private function conditionClassKeys( array $tests, array $env, ?string $class = null ): array
    {
        $d = new expWorkflowDefinition( $this->conditionDefinition( $tests ) );
        $e = new expWorkflowArrayEnvironment( $env + array( 'queue' => true ) );
        $v = new expWorkflowValidator();
        $findings = $class === null ? $v->validate( $d, $e ) : $v->validateConditionAttributesForClass( $d, $class, $e );
        return array_map( static function ( $f ) { return $f->key . ':' . implode( ',', $f->params ); }, $findings );
    }

    /** D:add-workflow-condition-transitions/6 */
    public function testConditionAttributeMissingOnOneBoundClass(): void
    {
        $env = array( 'bound' => array( 'news_article' => array( 'article', 'blog_post' ) ),
            'attributes' => array( 'article' => array( 'lead' => 'ezstring' ), 'blog_post' => array( 'title' => 'ezstring' ) ) );
        self::assertSame( array( 'condition_attribute_missing:blog_post,lead' ), $this->conditionClassKeys( array( array( 'test' => 'filled', 'attribute' => 'lead' ) ), $env ) );
        self::assertSame( array(), $this->conditionClassKeys( array( array( 'test' => 'filled', 'attribute' => 'lead' ) ), $env, 'article' ) );
        self::assertSame( array( 'condition_attribute_missing:blog_post,lead' ), $this->conditionClassKeys( array( array( 'test' => 'filled', 'attribute' => 'lead' ) ), $env, 'blog_post' ) );
    }

    public function testConditionAttributeTypeMustFitTheTest(): void
    {
        $env = array( 'attributes' => array( 'article' => array( 'photo' => 'ezstring', 'rel' => 'ezobjectrelationlist' ) ) );
        self::assertSame( array( 'condition_attribute_type:alt_text,photo,article,ezstring' ), $this->conditionClassKeys( array( array( 'test' => 'alt_text', 'attribute' => 'photo' ) ), $env, 'article' ) );
        self::assertSame( array(), $this->conditionClassKeys( array( array( 'test' => 'relation', 'attribute' => 'rel' ), array( 'test' => 'filled', 'attribute' => 'photo' ) ), $env, 'article' ) );
    }

    public function testConditionRelatedClassMustExistAndAnyClassChecksNothing(): void
    {
        $env = array( 'classes' => array( 'article' ), 'attributes' => array( 'article' => array( 'rel' => 'ezobjectrelation' ) ) );
        $tests = array( array( 'test' => 'related', 'class' => 'person' ) );
        self::assertSame( array( 'condition_unknown_class:person' ), $this->conditionClassKeys( $tests, $env, 'article' ) );
        self::assertSame( array(), $this->conditionClassKeys( array( array( 'test' => 'related', 'class' => 'article' ) ), $env, 'article' ) );
        self::assertSame( array(), $this->conditionClassKeys( $tests, $env, '*' ) );
    }

    public function testConditionWithStructureFindingsGetsNoAttributeFindings(): void
    {
        self::assertSame( array(), $this->conditionClassKeys( array( array( 'test' => 'filled', 'attribute' => 'x', 'extra' => 1 ) ), array(), 'article' ) );
    }

    public function testEveryEditValueIsAccepted(): void
    {
        foreach ( array( 'anyone', 'author', 'nobody' ) as $value )
        {
            $d = $this->minimal();
            $d['stages'][0]['edit'] = $value;
            self::assertSame( array(), $this->keys( $d ), $value );
        }
        $d = $this->withReview();
        $d['stages'][2]['assignee'] = array( 'users' => array( 7 ) );
        $d['stages'][2]['edit'] = 'assignees';
        self::assertSame( array(), $this->keysWithRoles( $d ) );
    }

    public function testUnknownEditValueIsReportedAtTheStage(): void
    {
        foreach ( array( 'editors', '', 1, true, null, array( 'nobody' ) ) as $value )
        {
            $d = $this->minimal();
            $d['stages'][0]['edit'] = $value;
            self::assertSame( array( 'stage:draft:invalid_edit' ), $this->keys( $d ), var_export( $value, true ) );
        }
    }

    public function testAssigneesWithoutAssigneesIsReported(): void
    {
        $d = $this->withReview();
        $d['stages'][2]['edit'] = 'assignees';
        self::assertSame( array( 'stage:review:edit_assignees_empty' ), $this->keysWithRoles( $d ) );

        $selects = $d;
        $selects['transitions'][1]['author_selects'] = array( 'from_groups' => array( 12 ), 'min' => 1, 'max' => 3 );
        self::assertSame( array(), $this->keysWith( $selects, array( 'roles' => array( 4 ), 'groups' => array( 12 ) ) ) );

        $groups = $d;
        $groups['stages'][2]['assignee'] = array( 'groups' => array( 12 ) );
        self::assertSame( array(), $this->keysWith( $groups, array( 'roles' => array( 4 ), 'groups' => array( 12 ) ) ) );
    }

    public function testEditThatForbidsReviewerEditsIsReported(): void
    {
        $d = $this->withReview();
        $d['transitions'][1]['reviewers_may_edit'] = true;
        foreach ( array( 'nobody', 'author' ) as $value )
        {
            $d['stages'][2]['edit'] = $value;
            self::assertSame( array( 'transition:approve:edit_conflicts_reviewer_edit' ), $this->keysWithRoles( $d ), $value );
        }
        $d['stages'][2]['edit'] = 'assignees';
        $d['stages'][2]['assignee'] = array( 'users' => array( 7 ) );
        self::assertSame( array(), $this->keysWithRoles( $d ) );
        $d['stages'][2]['edit'] = 'anyone';
        self::assertSame( array(), $this->keysWithRoles( $d ) );
        $d['stages'][2]['edit'] = 'nobody';
        $d['transitions'][1]['reviewers_may_edit'] = false;
        self::assertSame( array(), $this->keysWithRoles( $d ) );
    }

    public function testDefinitionsWithoutEditStayValid(): void
    {
        $definition = new expWorkflowDefinition( $this->withReview() );
        foreach ( $definition->toArray()['stages'] as $stage )
        {
            self::assertArrayNotHasKey( 'edit', $stage );
        }
        self::assertSame( array(), $this->keysWithRoles( $this->withReview() ) );
        self::assertSame( 'anyone', expWorkflowEditLockRule::ruleOf( array( 'id' => 'draft' ) ) );
        self::assertSame( 'anyone', expWorkflowEditLockRule::ruleOf( array( 'edit' => 'editors' ) ) );
        self::assertSame( 'nobody', expWorkflowEditLockRule::ruleOf( array( 'edit' => 'nobody' ) ) );
    }
}
