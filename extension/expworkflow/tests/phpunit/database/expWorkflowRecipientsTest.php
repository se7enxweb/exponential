<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * expWorkflowRecipients against the throwaway database (cleandata: user group 12 "Administrator users" holds
 * user 14). D:add-workflow-integrations/2
 *
 * @group database
 */
class expWorkflowRecipientsTest extends expWorkflowDatabaseTestCase
{
    const ADMIN = 14;
    const ADMIN_GROUP = 12;
    const ANONYMOUS = 10;

    /** Object created by ANONYMOUS, version created by ADMIN, so author and owner differ. */
    private function instance()
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::ADMIN,
            'attributes' => array( 'name' => 'Recipients' ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $object->setAttribute( 'owner_id', self::ANONYMOUS );
        $object->store();
        $instance = new expWorkflowInstance();
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        return $instance;
    }

    public function testAuthorIsVersionCreator(): void
    {
        $r = expWorkflowRecipients::resolve( $this->instance(), array(), array( 'author' ) );
        self::assertSame( array( self::ADMIN ), $r['users'] );
        self::assertSame( array(), $r['unknown'] );
    }

    public function testOwnerIsObjectOwner(): void
    {
        $r = expWorkflowRecipients::resolve( $this->instance(), array(), array( 'owner' ) );
        self::assertSame( array( self::ANONYMOUS ), $r['users'] );
    }

    public function testAssigneesOfTheStage(): void
    {
        $stage = array( 'id' => 'review', 'assignee' => array( 'users' => array( self::ANONYMOUS ), 'groups' => array( self::ADMIN_GROUP ) ) );
        $r = expWorkflowRecipients::resolve( $this->instance(), $stage, array( 'assignees' ) );
        self::assertEqualsCanonicalizing( array( self::ANONYMOUS, self::ADMIN ), $r['users'] );
    }

    public function testUserAndGroupTokens(): void
    {
        $i = $this->instance();
        self::assertSame( array( self::ANONYMOUS ), expWorkflowRecipients::resolve( $i, array(), array( 'user:' . self::ANONYMOUS ) )['users'] );
        self::assertSame( array( self::ADMIN ), expWorkflowRecipients::resolve( $i, array(), array( 'group:' . self::ADMIN_GROUP ) )['users'] );
    }

    public function testGroupMemberAndOtherTokensGiveEachUserOnce(): void
    {
        $r = expWorkflowRecipients::resolve( $this->instance(), array(),
            array( 'group:' . self::ADMIN_GROUP, 'user:' . self::ADMIN, 'author', 'group:' . self::ADMIN_GROUP ) );
        self::assertSame( array( self::ADMIN ), $r['users'] );
    }

    public function testUnknownTokensAreReportedAndKnownOnesStillResolve(): void
    {
        $r = expWorkflowRecipients::resolve( $this->instance(), array(), array( 'owner', 'nobody', 'user:x' ) );
        self::assertSame( array( self::ANONYMOUS ), $r['users'] );
        self::assertSame( array( 'nobody', 'user:x' ), $r['unknown'] );
    }
}
