<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Kernel-free decision of the stage edit lock.
 */
use PHPUnit\Framework\TestCase;

class expWorkflowEditLockRuleTest extends TestCase
{
    private function facts( int $userId, int $authorId = 0, array $approvers = array() ): array
    {
        return array( 'userId' => $userId, 'authorId' => $authorId, 'approvers' => $approvers );
    }

    public function testAnyoneAndAMissingOrUnknownKeyAllow(): void
    {
        foreach ( array( array(), array( 'edit' => 'anyone' ), array( 'edit' => 'editors' ), array( 'edit' => null ) ) as $stage )
            self::assertTrue( expWorkflowEditLockRule::allows( $stage, $this->facts( 5 ) ) );
    }

    public function testAuthorAllowsOnlyTheAuthor(): void
    {
        $stage = array( 'edit' => 'author' );
        self::assertTrue( expWorkflowEditLockRule::allows( $stage, $this->facts( 5, 5 ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 6, 5 ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 5, 0 ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 0, 0 ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 0, 5 ) ) );
    }

    public function testAssigneesAllowsMembersAndChosenReviewers(): void
    {
        $stage = array( 'edit' => 'assignees', 'assignee' => array( 'groups' => array( 12 ), 'users' => array( 3 ) ) );
        $expand = function ( array $groups ) { return $groups === array( 12 ) ? array( 8, 9 ) : array(); };

        $set = expWorkflowEditLockRule::approverSet( $stage, array(), $expand );
        foreach ( array( 3, 8, 9 ) as $id )
            self::assertTrue( expWorkflowEditLockRule::allows( $stage, $this->facts( $id, 0, $set ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 5, 0, $set ) ) );

        $chosen = expWorkflowEditLockRule::approverSet( $stage, array( 5 ), $expand );
        self::assertSame( array( 5 ), $chosen );
        self::assertTrue( expWorkflowEditLockRule::allows( $stage, $this->facts( 5, 0, $chosen ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 3, 0, $chosen ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 8, 0, $chosen ) ) );

        $none = expWorkflowEditLockRule::approverSet( array( 'edit' => 'assignees' ), array(), $expand );
        self::assertSame( array(), $none );
        foreach ( array( 0, 3, 5 ) as $id )
            self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( $id, 0, $none ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, array( 'userId' => 3 ) ) );
        self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( 0, 0, array( 0, 3 ) ) ) );
    }

    public function testNobodyRefusesEveryone(): void
    {
        $stage = array( 'edit' => 'nobody' );
        foreach ( array( 0, 3, 5 ) as $id )
            self::assertFalse( expWorkflowEditLockRule::allows( $stage, $this->facts( $id, 5, array( 3 ) ) ) );
    }

    public static function ruleValuesAndUsers(): array
    {
        $out = array();
        foreach ( expWorkflowEditLockRule::VALUES as $value )
        {
            foreach ( array( 0, 5, 9 ) as $user )
                $out[$value . ' ' . $user] = array( $value, $user );
        }
        return $out;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'ruleValuesAndUsers' )]
    public function testTheRuleNeverGrants( string $value, int $user ): void
    {
        $stage = array( 'edit' => $value, 'assignee' => array( 'users' => array( 9 ) ) );
        $expand = function ( array $groups ) { return array(); };
        self::assertIsBool( expWorkflowEditLockRule::allows( $stage, $this->facts( $user, 5, array( 9 ) ) ) );

        $method = new ReflectionMethod( 'expWorkflowEditLockRule', 'allows' );
        self::assertSame( 2, $method->getNumberOfParameters() );

        self::assertSame(
            expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), array( 4 ), $expand ),
            expWorkflowEditLockRule::approverSet( $stage, array( 4 ), $expand )
        );
        self::assertSame(
            expWorkflowTaskLogic::approversFor( expWorkflowTaskLogic::assignees( $stage ), array(), $expand ),
            expWorkflowEditLockRule::approverSet( $stage, array(), $expand )
        );
    }

    public function testMalformedApproverEntriesAdmitNobody()
    {
        $stage = array( 'edit' => 'assignees' );
        $this->assertFalse( expWorkflowEditLockRule::allows( $stage, array( 'userId' => 1, 'approvers' => array( true, array( 2 ), null ) ) ) );
        $this->assertFalse( expWorkflowEditLockRule::allows( $stage, array( 'userId' => 5, 'approvers' => 'x' ) ) );
        $this->assertTrue( expWorkflowEditLockRule::allows( $stage, array( 'userId' => 5, 'approvers' => array( '5' ) ) ) );
    }
}
