<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowPermissionTest extends TestCase
{
    private function facts( array $over = array() ): array
    {
        return $over + array( 'workflow' => 'news_article', 'transition' => 'approve', 'class' => 5, 'section' => 1,
            'paths' => array( '/1/2/55/60/' ) );
    }

    private function limited( array ...$policies ): array
    {
        return array( 'accessWord' => 'limited', 'policies' => $policies );
    }

    private function fire( array $access, ?array $facts = null, array $tr = array(), array $roles = array() ): bool
    {
        return expWorkflowPermission::canFire( $access, $facts ?? $this->facts(), $tr, $roles );
    }

    public function testYesAndNoAndOdd(): void
    {
        $this->assertTrue( $this->fire( array( 'accessWord' => 'yes' ) ) );
        $this->assertFalse( $this->fire( array( 'accessWord' => 'no' ) ) );
        $this->assertFalse( $this->fire( array() ) );
        $this->assertFalse( $this->fire( array( 'accessWord' => 'maybe' ) ) );
        $this->assertFalse( expWorkflowPermission::canStart( array(), $this->facts() ) );
    }

    public function testPoliciesAreOrLimitationsAreAnd(): void
    {
        $a = array( 'Workflow' => array( 'other' ), 'Class' => array( 5 ) );
        $b = array( 'Workflow' => array( 'news_article' ), 'Class' => array( 5 ) );
        $this->assertFalse( $this->fire( $this->limited( $a ) ) );
        $this->assertTrue( $this->fire( $this->limited( $a, $b ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Workflow' => array( 'news_article' ), 'Class' => array( 9 ) ) ) ) );
        $this->assertTrue( $this->fire( $this->limited( array() ) ) );
    }

    public function testLimitedToOneWorkflow(): void
    {
        $access = $this->limited( array( 'Workflow' => array( 'translation_review' ) ) );
        $this->assertFalse( $this->fire( $access ) );
        $this->assertTrue( $this->fire( $access, $this->facts( array( 'workflow' => 'translation_review' ) ) ) );
    }

    public function testTransitionClassSectionLimitations(): void
    {
        $this->assertTrue( $this->fire( $this->limited( array( 'Transition' => array( 'news_article/approve' ) ) ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Transition' => array( 'news_article/reject' ) ) ) ) );
        $this->assertTrue( $this->fire( $this->limited( array( 'Class' => array( '5', '6' ) ) ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Class' => array( 6 ) ) ) ) );
        $this->assertTrue( $this->fire( $this->limited( array( 'Section' => array( 1 ) ) ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Section' => array( 2 ) ) ) ) );
    }

    public function testSubtreePathPrefix(): void
    {
        $this->assertTrue( $this->fire( $this->limited( array( 'Subtree' => array( '/1/2/55/' ) ) ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Subtree' => array( '/1/2/56/' ) ) ) ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Subtree' => array( '/1/2/5/' ) ) ) ) );
        $two = $this->facts( array( 'paths' => array( '/1/9/', '/1/2/56/70/' ) ) );
        $this->assertTrue( $this->fire( $this->limited( array( 'Subtree' => array( '/1/2/56/' ) ) ), $two ) );
        $this->assertFalse( $this->fire( $this->limited( array( 'Subtree' => array( '/1/2/56/' ) ) ), $this->facts( array( 'paths' => array() ) ) ) );
    }

    public function testRoles(): void
    {
        $yes = array( 'accessWord' => 'yes' );
        $this->assertTrue( $this->fire( $yes, null, array( 'roles' => array() ), array() ) );
        $this->assertTrue( $this->fire( $yes, null, array(), array( 3 ) ) );
        $tr = array( 'roles' => array( 10, 11 ) );
        $this->assertFalse( $this->fire( $yes, null, $tr, array( 3 ) ) );
        $this->assertFalse( $this->fire( $yes, null, $tr, array() ) );
        $this->assertTrue( $this->fire( $yes, null, $tr, array( 3, 11 ) ) );
        $this->assertFalse( $this->fire( array( 'accessWord' => 'no' ), null, $tr, array( 11 ) ) );
    }

    public function testCanStart(): void
    {
        $f = $this->facts();
        $this->assertTrue( expWorkflowPermission::canStart( array( 'accessWord' => 'yes' ), $f ) );
        $this->assertFalse( expWorkflowPermission::canStart( array( 'accessWord' => 'no' ), $f ) );
        $this->assertTrue( expWorkflowPermission::canStart( $this->limited( array( 'Workflow' => array( 'news_article' ) ) ), $f ) );
        $this->assertFalse( expWorkflowPermission::canStart( $this->limited( array( 'Workflow' => array( 'x' ) ) ), $f ) );
        $this->assertFalse( expWorkflowPermission::canStart( $this->limited( array( 'Class' => array( 9 ) ) ), $f ) );
        $this->assertFalse( expWorkflowPermission::canStart( $this->limited( array( 'Section' => array( 9 ) ) ), $f ) );
        $this->assertTrue( expWorkflowPermission::canStart( $this->limited( array( 'Subtree' => array( '/1/2/' ) ) ), $f ) );
        $this->assertFalse( expWorkflowPermission::canStart( $this->limited( array( 'Subtree' => array( '/1/3/' ) ) ), $f ) );
        // A Transition limitation does not exist for start and is ignored.
        $this->assertTrue( expWorkflowPermission::canStart( $this->limited( array( 'Transition' => array( 'x/y' ) ) ), $f ) );
    }

    public function testRoleAssignmentLimitationsAreChecked(): void
    {
        $facts = array( 'workflow' => 'w', 'transition' => 't', 'key' => 'w/t', 'class' => '1', 'section' => '2', 'paths' => array( '/1/2/9/' ) );
        $limited = static fn( array $policy ) => array( 'accessWord' => 'limited', 'policies' => array( 'p_1' => $policy ) );
        self::assertTrue( expWorkflowPermission::canStart( $limited( array( 'User_Subtree' => array( '/1/2/' ) ) ), $facts ) );
        self::assertFalse( expWorkflowPermission::canStart( $limited( array( 'User_Subtree' => array( '/1/5/' ) ) ), $facts ) );
        self::assertFalse( expWorkflowPermission::canStart( $limited( array( 'User_Section' => array( '3' ) ) ), $facts ) );
        self::assertTrue( expWorkflowPermission::canStart( $limited( array( 'User_Section' => array( '2' ) ) ), $facts ) );
    }

    private function cancel( array $access, int $userId = 7, int $creatorId = 9, bool $published = false, ?array $facts = null ): bool
    {
        return expWorkflowPermission::canCancel( $access, $facts ?? $this->facts(), $userId, $creatorId, $published );
    }

    public function testCanCancelByPolicy(): void
    {
        $this->assertTrue( $this->cancel( array( 'accessWord' => 'yes' ) ) );
        $this->assertTrue( $this->cancel( array( 'accessWord' => 'yes' ), 7, 9, true ), 'the policy also cancels a published version' );
        $this->assertFalse( $this->cancel( array( 'accessWord' => 'no' ) ) );
        $this->assertFalse( $this->cancel( array() ) );
        $this->assertTrue( $this->cancel( $this->limited( array( 'Workflow' => array( 'news_article' ) ) ) ) );
        $this->assertFalse( $this->cancel( $this->limited( array( 'Workflow' => array( 'other' ) ) ) ) );
        $this->assertTrue( $this->cancel( $this->limited( array( 'Class' => array( 5 ) ) ) ) );
        $this->assertFalse( $this->cancel( $this->limited( array( 'Class' => array( 6 ) ) ) ) );
        $this->assertTrue( $this->cancel( $this->limited( array( 'Subtree' => array( '/1/2/55/' ) ) ) ) );
        $this->assertFalse( $this->cancel( $this->limited( array( 'Subtree' => array( '/1/2/56/' ) ) ) ) );
        // A Transition limitation does not exist for cancel and is ignored.
        $this->assertTrue( $this->cancel( $this->limited( array( 'Transition' => array( 'x/y' ) ) ) ) );
    }

    public function testCancelPermissionLimitedToASection(): void
    {
        $news = $this->limited( array( 'Section' => array( 3 ) ) );
        $this->assertTrue( $this->cancel( $news, 7, 9, false, $this->facts( array( 'section' => 3 ) ) ) );
        $this->assertFalse( $this->cancel( $news, 7, 9, false, $this->facts( array( 'section' => 1 ) ) ) );
    }

    public function testAuthorWithdrawsAnUnpublishedSubmission(): void
    {
        $none = array( 'accessWord' => 'no' );
        $this->assertTrue( $this->cancel( $none, 9, 9, false ) );
        $this->assertFalse( $this->cancel( $none, 9, 9, true ), 'a published version is no longer the author\'s to withdraw' );
        $this->assertFalse( $this->cancel( $none, 7, 9, false ), 'another user is not the author' );
        $this->assertFalse( $this->cancel( $none, 0, 0, false ), 'user id 0 never matches a creator 0' );
        $this->assertFalse( $this->cancel( $this->limited( array( 'Section' => array( 3 ) ) ), 7, 9, false ) );
    }
}
