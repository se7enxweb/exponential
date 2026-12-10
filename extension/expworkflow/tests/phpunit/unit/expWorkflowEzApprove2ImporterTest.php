<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

/** The ezapprove2 importer on fixtures in the recorded ezx_approve2_event columns. D:add-workflow-webhooks-and-importers/14 */
class expWorkflowEzApprove2ImporterTest extends TestCase
{
    private function event( array $data ): array
    {
        return array( 'workflow' => 5, 'type' => 'ezapprove2', 'data' => $data + array(
            'id' => 21, 'selected_sections' => '1', 'approve_users' => '14,15', 'approve_groups' => '12',
            'selected_usergroups' => '', 'approve_type' => 0, 'allow_add_approver' => 0,
            'num_approve_users' => 0, 'require_all_approve' => 0,
        ) );
    }

    private function import( array $data, array $ini = array() ): expWorkflowImportResult
    {
        return ( new expWorkflowEzApprove2Importer() )->import( new expWorkflowArrayImportSource( array( $this->event( $data ) ), array(), $ini ) );
    }

    private function approve( expWorkflowImportResult $r ): array
    {
        return array_column( $r->definitions[0]['definition']['transitions'], null, 'id' )['approve'];
    }

    private function bad( expWorkflowImportResult $r ): array
    {
        return array_values( array_filter( $r->report, static function ( $l ) { return $l['level'] === expWorkflowImportResult::UNSUPPORTED; } ) );
    }

    private function valid( expWorkflowImportResult $r ): void
    {
        $d = $r->definitions[0]['definition'];
        $findings = ( new expWorkflowValidator() )->validate( new expWorkflowDefinition( $d ), new expWorkflowArrayEnvironment( array( 'groups' => array( 12 ) ) ) );
        $this->assertSame( array(), $findings );
    }

    public function testBasicsLikeEzApprove(): void
    {
        $r = $this->import( array() );
        $this->assertSame( 'ezapprove2', ( new expWorkflowEzApprove2Importer() )->source() );
        $d = $r->definitions[0]['definition'];
        $this->assertSame( expWorkflowImportRunner::identifier( 'ezapprove2', '21' ), $d['identifier'] );
        $this->assertSame( array( 'users' => array( '14', '15' ), 'groups' => array( '12' ) ), $d['stages'][1]['assignee'] );
        $this->assertSame( array( array( 'definition' => '21', 'class' => '*', 'section' => 1, 'language' => '' ) ), $r->bindings );
        $this->assertTrue( $this->approve( $r )['reviewers_may_edit'] );
        $this->assertArrayNotHasKey( 'quorum', $this->approve( $r ) );
        $this->assertSame( array(), $this->bad( $r ) );
        $this->assertStringNotContainsString( 'unverified', json_encode( $r->report ) );
        $this->valid( $r );
    }

    public function testAllSectionsBindToNone(): void
    {
        $r = $this->import( array( 'selected_sections' => '-1' ) );
        $this->assertSame( 0, $r->bindings[0]['section'] );
    }

    public function testRequireAllGivesQuorumOfAllUsers(): void
    {
        $r = $this->import( array( 'require_all_approve' => 1 ) );
        $this->assertSame( array( 'min' => 2 ), $this->approve( $r )['quorum'] );
        $this->valid( $r );
    }

    public function testRequiredNumberGivesQuorumMin(): void
    {
        $r = $this->import( array( 'require_all_approve' => 2, 'num_approve_users' => 2 ) );
        $this->assertSame( array( 'min' => 2 ), $this->approve( $r )['quorum'] );
        $this->valid( $r );
        $r = $this->import( array( 'require_all_approve' => 2, 'num_approve_users' => -1 ) );
        $this->assertArrayNotHasKey( 'quorum', $this->approve( $r ) );
        $this->assertCount( 1, $this->bad( $r ) );
    }

    public function testAuthorSelects(): void
    {
        $r = $this->import( array( 'approve_type' => 1, 'approve_users' => '', 'approve_groups' => '12', 'num_approve_users' => 2 ) );
        $this->assertSame( array( 'from_groups' => array( 12 ), 'min' => 2, 'max' => 2 ), $this->approve( $r )['author_selects'] );
        $this->valid( $r );
    }

    public function testAuthorSelectsWithoutGroupsIsReported(): void
    {
        $r = $this->import( array( 'approve_type' => 1, 'approve_groups' => '' ) );
        $this->assertArrayNotHasKey( 'author_selects', $this->approve( $r ) );
        $this->assertStringContainsString( 'approve_type', $this->bad( $r )[0]['message'] );
    }

    public function testUnsupportedSettingNamesSettingAndEvent(): void
    {
        $r = $this->import( array( 'selected_usergroups' => '13', 'allow_add_approver' => 1 ) );
        $bad = $this->bad( $r );
        $this->assertCount( 2, $bad );
        $this->assertStringContainsString( 'selected_usergroups', $bad[0]['message'] );
        $this->assertStringContainsString( 'allow_add_approver', $bad[1]['message'] );
        $this->assertSame( 'event 21', $bad[0]['item'] );
    }

    public function testIniKeysAreReported(): void
    {
        $r = $this->import( array(), array( 'settings/ezapprove2.ini' => array( 'ApproveSettings' => array( 'ObjectLockOnEdit' => 'enabled', 'webdavEditors' => array() ) ) ) );
        $bad = $this->bad( $r );
        $this->assertCount( 1, $bad );
        $this->assertStringContainsString( 'ObjectLockOnEdit', $bad[0]['message'] );
    }
}
