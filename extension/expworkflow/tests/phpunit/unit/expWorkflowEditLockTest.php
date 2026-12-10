<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * Gathering of the facts for the stage edit lock, kernel-free.
 */
use PHPUnit\Framework\TestCase;

class expWorkflowEditLockTest extends TestCase
{
    /** @var expWorkflowArrayInstanceRepository */
    private $repo;
    /** @var array[] definition id => stages */
    private $stages = array();
    /** @var string[] */
    private $errors = array();
    /** @var int */
    private $authorCalls = 0;
    /** @var int[] group id => user ids */
    private $groups = array( 12 => array( 8, 9 ) );

    protected function setUp(): void
    {
        $this->repo = new expWorkflowArrayInstanceRepository();
        $this->stages = array();
        $this->errors = array();
        $this->authorCalls = 0;
    }

    private function lock(): expWorkflowEditLock
    {
        $definitionOf = function ( expWorkflowInstance $i )
        {
            if ( !isset( $this->stages[$i->definitionId] ) )
                return null;
            return new expWorkflowDefinition( array( 'identifier' => 'd' . $i->definitionId, 'name' => 'D', 'start' => 'a',
                'stages' => $this->stages[$i->definitionId] ) );
        };
        $authorOf = function ( $objectId, $version )
        {
            $this->authorCalls++;
            return $version === 3 ? 5 : 0;
        };
        $members = function ( array $groups )
        {
            $out = array();
            foreach ( $groups as $g )
                $out = array_merge( $out, $this->groups[$g] ?? array() );
            return $out;
        };
        return new expWorkflowEditLock( $this->repo, $definitionOf, $authorOf, $members, 0, function ( $m ) { $this->errors[] = $m; } );
    }

    private function running( int $definitionId, string $stage, int $version = 3, int $editVersion = 0, int $objectId = 100 ): expWorkflowInstance
    {
        $i = new expWorkflowInstance();
        $i->uuid = 'u-' . $definitionId . '-' . $version;
        $i->definitionId = $definitionId;
        $i->objectId = $objectId;
        $i->version = $version;
        $i->editVersion = $editVersion;
        $i->stage = $stage;
        $i->status = 'running';
        $i->operation = 'publish';
        return $this->repo->insert( $i );
    }

    public function testNobodyRefusesUserAndAuthor(): void
    {
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'Legal', 'edit' => 'nobody' ) );
        $this->running( 1, 'legal' );
        foreach ( array( 5, 6 ) as $user )
        {
            $r = $this->lock()->restrictedBy( 100, $user );
            self::assertSame( 'legal', $r['stage'] );
            self::assertSame( 'nobody', $r['edit'] );
            self::assertInstanceOf( expWorkflowInstance::class, $r['instance'] );
        }
    }

    public function testAssigneesAdmitGroupMembersAndRefuseTheAuthorOutsideTheGroup(): void
    {
        $this->stages[1] = array( array( 'id' => 'review', 'name' => 'R', 'edit' => 'assignees', 'assignee' => array( 'groups' => array( 12 ) ) ) );
        $this->running( 1, 'review' );
        self::assertNull( $this->lock()->restrictedBy( 100, 8 ) );
        self::assertSame( 'assignees', $this->lock()->restrictedBy( 100, 5 )['edit'] );
    }

    public function testChosenReviewersReplaceTheAssignees(): void
    {
        $this->stages[1] = array( array( 'id' => 'review', 'name' => 'R', 'edit' => 'assignees', 'assignee' => array( 'users' => array( 3 ) ) ) );
        $i = $this->running( 1, 'review' );
        $this->repo->saveReviewers( $i->id, 'review', array( 7 ) );
        self::assertNull( $this->lock()->restrictedBy( 100, 7 ) );
        self::assertNotNull( $this->lock()->restrictedBy( 100, 3 ) );
    }

    public function testAuthorRuleReadsTheCreatorOfTheFollowedVersion(): void
    {
        $this->stages[1] = array( array( 'id' => 'draft', 'name' => 'D', 'edit' => 'author' ) );
        $this->running( 1, 'draft', 3 );
        self::assertNull( $this->lock()->restrictedBy( 100, 5 ) );
        self::assertSame( 'author', $this->lock()->restrictedBy( 100, 6 )['edit'] );
    }

    public function testAnyoneAndNoInstanceGiveNull(): void
    {
        self::assertNull( $this->lock()->restrictedBy( 100, 5 ) );
        $this->stages[1] = array( array( 'id' => 'a', 'name' => 'A' ), array( 'id' => 'b', 'name' => 'B', 'edit' => 'anyone' ) );
        $this->running( 1, 'a' );
        self::assertNull( $this->lock()->restrictedBy( 100, 5 ) );
        self::assertNull( $this->lock()->restrictedBy( 101, 5 ) );
        self::assertSame( 0, $this->authorCalls );
    }

    public function testTheFirstRefusingInstanceIsNamed(): void
    {
        $this->stages[1] = array( array( 'id' => 'open', 'name' => 'O' ) );
        $this->stages[2] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'open', 3 );
        $locked = $this->running( 2, 'legal', 4 );
        $r = $this->lock()->restrictedBy( 100, 5 );
        self::assertSame( $locked->id, $r['instance']->id );
        self::assertSame( 'legal', $r['stage'] );
    }

    public function testExceptVersionSkipsByVersionAndByEditVersion(): void
    {
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'legal', 3, 4 );
        self::assertNotNull( $this->lock()->restrictedBy( 100, 5 ) );
        self::assertNotNull( $this->lock()->restrictedBy( 100, 5, 9 ) );
        self::assertNull( $this->lock()->restrictedBy( 100, 5, 3 ) );
        self::assertNull( $this->lock()->restrictedBy( 100, 5, 4 ) );
    }

    public function testUnreadableDefinitionOrStageIsSkippedAndReportedOnce(): void
    {
        $this->running( 7, 'x', 3 );
        self::assertNull( $this->lock()->restrictedBy( 100, 5 ) );
        self::assertCount( 1, $this->errors );
        $this->errors = array();
        $this->stages[8] = array( array( 'id' => 'other', 'name' => 'O', 'edit' => 'nobody' ) );
        $this->running( 8, 'gone', 4 );
        $this->stages[9] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $locked = $this->running( 9, 'legal', 5 );
        $r = $this->lock()->restrictedBy( 100, 5 );
        self::assertSame( $locked->id, $r['instance']->id );
        self::assertCount( 2, $this->errors );
    }

    public function testFilterReturnsAFalseAnswerWithoutAnyLookup(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public $calls = 0;
            public function allRunningForObject( $objectId ) { $this->calls++; return parent::allRunningForObject( $objectId ); }
        };
        $this->repo = $repo;
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'legal' );
        self::assertFalse( $this->lock()->filter( false, 100, 5 ) );
        self::assertSame( 0, $repo->calls );
        self::assertFalse( $this->lock()->filter( true, 100, 5, $refusal ) );
        self::assertSame( 'nobody', $refusal['edit'] );
    }

    public function testFilterKeepsTrueAndNeverWidens(): void
    {
        self::assertTrue( $this->lock()->filter( true, 100, 5 ) );
        self::assertSame( 'yes', $this->lock()->filter( 'yes', 100, 5 ) );
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'legal' );
        self::assertSame( 1, $this->lock()->filter( 1, 100, 5 ) );
        self::assertSame( 0, $this->lock()->filter( 0, 100, 5 ) );
    }

    public function testFilterOnAThrowableReturnsTheAnswerAndReports(): void
    {
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'legal' );
        $lock = new expWorkflowEditLock( $this->repo, function () { throw new RuntimeException( 'boom' ); },
            function () { return 0; }, function () { return array(); }, 0, function ( $m ) { $this->errors[] = $m; } );
        self::assertTrue( $lock->filter( true, 100, 5 ) );
        self::assertCount( 1, $this->errors );
        self::assertStringContainsString( 'boom', $this->errors[0] );
    }

    private function brokenLock( ?callable $definitionOf, ?callable $authorOf, ?callable $members ): expWorkflowEditLock
    {
        $default = function ( expWorkflowInstance $i )
        {
            if ( !isset( $this->stages[$i->definitionId] ) )
                return null;
            return new expWorkflowDefinition( array( 'identifier' => 'd' . $i->definitionId, 'name' => 'D', 'start' => 'a',
                'stages' => $this->stages[$i->definitionId] ) );
        };
        return new expWorkflowEditLock( $this->repo, $definitionOf ?: $default, $authorOf ?: function () { return 5; },
            $members ?: function () { return array(); }, 0, function ( $m ) { $this->errors[] = $m; } );
    }

    public function testAThrowingDefinitionOfOneInstanceKeepsTheLockOfTheOther(): void
    {
        $this->stages[2] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->stages[1] = array( array( 'id' => 'open', 'name' => 'O' ) );
        $this->running( 1, 'open', 3 );
        $locked = $this->running( 2, 'legal', 4 );
        $lock = $this->brokenLock( function ( expWorkflowInstance $i )
        {
            if ( $i->definitionId === 1 )
                throw new InvalidArgumentException( 'corrupt' );
            return new expWorkflowDefinition( array( 'identifier' => 'd2', 'name' => 'D', 'start' => 'a', 'stages' => $this->stages[2] ) );
        }, null, null );
        $r = $lock->restrictedBy( 100, 5 );
        self::assertSame( $locked->id, $r['instance']->id );
        self::assertCount( 1, $this->errors );
        self::assertStringContainsString( 'corrupt', $this->errors[0] );
    }

    public function testAThrowingAuthorOfOneInstanceKeepsTheLockOfTheOther(): void
    {
        $this->stages[1] = array( array( 'id' => 'draft', 'name' => 'D', 'edit' => 'author' ) );
        $this->stages[2] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'draft', 3 );
        $locked = $this->running( 2, 'legal', 4 );
        $lock = $this->brokenLock( null, function () { throw new RuntimeException( 'no author' ); }, null );
        $r = $lock->restrictedBy( 100, 5 );
        self::assertSame( $locked->id, $r['instance']->id );
        self::assertCount( 1, $this->errors );
    }

    public function testAThrowingMembersOfOneInstanceKeepsTheLockOfTheOther(): void
    {
        $this->stages[1] = array( array( 'id' => 'review', 'name' => 'R', 'edit' => 'assignees', 'assignee' => array( 'groups' => array( 12 ) ) ) );
        $this->stages[2] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->running( 1, 'review', 3 );
        $locked = $this->running( 2, 'legal', 4 );
        $lock = $this->brokenLock( null, null, function () { throw new RuntimeException( 'no members' ); } );
        $r = $lock->restrictedBy( 100, 5 );
        self::assertSame( $locked->id, $r['instance']->id );
        self::assertCount( 1, $this->errors );
    }

    public function testNobodyAndAuthorReadNeitherReviewersNorMembers(): void
    {
        $repo = new class extends expWorkflowArrayInstanceRepository {
            public $calls = 0;
            public function reviewers( $instanceId, $stage ) { $this->calls++; return parent::reviewers( $instanceId, $stage ); }
        };
        $this->repo = $repo;
        $memberCalls = 0;
        $this->stages[1] = array( array( 'id' => 'legal', 'name' => 'L', 'edit' => 'nobody' ) );
        $this->stages[2] = array( array( 'id' => 'draft', 'name' => 'D', 'edit' => 'author' ) );
        $this->running( 1, 'legal', 3 );
        $this->running( 2, 'draft', 4 );
        $lock = $this->brokenLock( null, null, function () use ( &$memberCalls ) { $memberCalls++; return array(); } );
        $lock->restrictedBy( 100, 5 );
        $lock->restrictedBy( 100, 6 );
        self::assertSame( 0, $repo->calls );
        self::assertSame( 0, $memberCalls );
    }

    /** @return expWorkflowArrayInstanceRepository counts the lookups of the filter */
    private function countingRepo()
    {
        return new class extends expWorkflowArrayInstanceRepository {
            public $running = 0;
            public $other = 0;
            public function allRunningForObject( $objectId ) { $this->running++; return parent::allRunningForObject( $objectId ); }
            public function reviewers( $instanceId, $stage ) { $this->other++; return parent::reviewers( $instanceId, $stage ); }
            public function runningForObject( $objectId ) { $this->other++; return parent::runningForObject( $objectId ); }
            public function runningForVersion( $objectId, $version ) { $this->other++; return parent::runningForVersion( $objectId, $version ); }
            public function runningForEditVersion( $objectId, $version ) { $this->other++; return parent::runningForEditVersion( $objectId, $version ); }
        };
    }

    /** One indexed lookup per check, nothing else, and no state kept between checks. */
    public function testWithoutAnInstanceTenChecksMakeTenLookupsAndNothingElse(): void
    {
        $repo = $this->countingRepo();
        $this->repo = $repo;
        $calls = array( 'definition' => 0, 'author' => 0, 'members' => 0 );
        $lock = new expWorkflowEditLock( $repo,
            function () use ( &$calls ) { $calls['definition']++; return null; },
            function () use ( &$calls ) { $calls['author']++; return 0; },
            function () use ( &$calls ) { $calls['members']++; return array(); } );
        for ( $n = 0; $n < 10; $n++ )
            self::assertNull( $lock->restrictedBy( 100, 5 ) );
        self::assertSame( 10, $repo->running );
        self::assertSame( 0, $repo->other );
        self::assertSame( array( 'definition' => 0, 'author' => 0, 'members' => 0 ), $calls );
    }

    public function testAnAnyoneStageReadsNeitherAuthorNorMembers(): void
    {
        $repo = $this->countingRepo();
        $this->repo = $repo;
        $this->stages[1] = array( array( 'id' => 'open', 'name' => 'Open', 'edit' => 'anyone' ) );
        $this->running( 1, 'open' );
        $repo->other = 0; // the fixture insert looks for a rival itself
        $calls = array( 'author' => 0, 'members' => 0 );
        $lock = new expWorkflowEditLock( $repo,
            function ( expWorkflowInstance $i ) {
                return new expWorkflowDefinition( array( 'identifier' => 'd1', 'name' => 'D', 'start' => 'a', 'stages' => $this->stages[1] ) );
            },
            function () use ( &$calls ) { $calls['author']++; return 0; },
            function () use ( &$calls ) { $calls['members']++; return array(); } );
        for ( $n = 0; $n < 10; $n++ )
            self::assertNull( $lock->restrictedBy( 100, 5 ) );
        self::assertSame( 10, $repo->running );
        self::assertSame( 0, $repo->other );
        self::assertSame( array( 'author' => 0, 'members' => 0 ), $calls );
    }
}
