<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The approval mail through real expqueue jobs, the real gate and the database ledger, with the kernel's users, rights
 * and mail object and a recording mail transport: a stage entry with two approvers sends two mails and writes two
 * ledger rows; the same job again sends nothing; with delivery off nothing is sent and the history says so; a re-entry
 * of the stage mails again. D:add-workflow-mail-approval-links/3
 *
 * @group database
 */
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
class expWorkflowApprovalMailDeliveryTest extends expWorkflowDatabaseTestCase
{
    const SYSTEM_USER = 14;

    /** @var expWorkflowActionRegistry */
    private $registry;
    /** @var bool */
    private $deliveryOn = true;
    /** @var int[] */
    private $approvers = array();
    /** @var int[] */
    private $roleIds = array();

    protected function setUp(): void
    {
        parent::setUp();
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) )
            self::markTestSkipped( 'expqueue is not active' );
        require_once dirname( __DIR__ ) . '/fixtures/expworkflowtestapprovalmailaction.php';
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        expQueueSchema::ensure( $db );
        foreach ( array( 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_binding', 'expqueue_job', 'expwf_outward' ) as $table )
            $db->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        expWorkflowTestApprovalMailAction::$mails = array();
        $this->deliveryOn = true;

        $this->registry = new expWorkflowActionRegistry( array( 'approval_mail' ), array( 'approval_mail' => 'expWorkflowTestApprovalMailAction' ) );
        $ledger = new expWorkflowDbOutwardLedger( $db );
        $gate = new expWorkflowOutwardGate( $ledger, function () { return $this->deliveryOn; } );
        expQueue::setHandler( 'expworkflow.action', new expWorkflowActionHandler( null, $this->registry, $ledger, $gate ) );
        expQueue::setHandler( 'expworkflow.watch', new expWorkflowWatchHandler() );
        $this->approvers = array( $this->approver( 'a' ), $this->approver( 'b' ) );
    }

    protected function tearDown(): void
    {
        expQueue::setHandler( 'expworkflow.action', null );
        expQueue::setHandler( 'expworkflow.watch', null );
        foreach ( $this->roleIds as $roleId )
        {
            $role = eZRole::fetch( $roleId );
            if ( $role )
                $role->removeThis();
        }
        parent::tearDown();
    }

    /** A user with a mail address and the right to fire transitions and read content. */
    private function approver( $tag, ?array $policies = null ): int
    {
        $old = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $login = 'expwf-mail-' . $tag . '-' . bin2hex( random_bytes( 3 ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => 12, 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'first_name' => 'Mail test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        eZUser::setCurrentlyLoggedInUser( $old, $old->id() );
        self::assertInstanceOf( eZContentObject::class, $object );
        $userId = (int) $object->attribute( 'id' );
        $role = eZRole::create( 'expwf mail test ' . $login );
        $role->store();
        foreach ( $policies ?? array( array( 'expworkflow', 'transition' ), array( 'content', 'read' ) ) as $policy )
            $role->appendPolicy( $policy[0], $policy[1], $policy[2] ?? array() );
        $role->assignToUser( $userId );
        $this->roleIds[] = (int) $role->attribute( 'id' );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userId );
        eZContentObject::clearCache();
        return $userId;
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_mail', 'name' => 'Mail approval', 'start' => 'start',
            'stages' => array(
                array( 'id' => 'start', 'kind' => 'draft' ),
                array( 'id' => 'review', 'kind' => 'waiting', 'assignee' => array( 'users' => $this->approvers ),
                       'on_enter' => array( array( 'action' => 'approval_mail' ) ) ),
                array( 'id' => 'live', 'kind' => 'published' ),
            ),
            'transitions' => array(
                array( 'id' => 'request', 'from' => 'start', 'to' => 'review', 'by' => 'person' ),
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'start', 'by' => 'person' ),
            ),
        ) );
    }

    /** @return array repository, instance uuid, engine, definition */
    private function start(): array
    {
        $definition = $this->definition();
        expWorkflowStateSync::ensure( $definition );
        $db = eZDB::instance();
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_mail', 1, 'published', 'Mail approval', '"
            . $db->escapeString( $definition->toJson() ) . "', " . self::SYSTEM_USER . ', 1000, 1000)' );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::SYSTEM_USER ), self::SYSTEM_USER );
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => 2, 'class_identifier' => 'folder', 'creator_id' => self::SYSTEM_USER,
            'attributes' => array( 'name' => 'Mail approval ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );

        $repository = new expWorkflowDbInstanceRepository();
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'start';
        $instance->entered = $instance->created = $instance->modified = 1000;
        $repository->insert( $instance );
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects( null, $this->registry ) );
        return array( $repository, $instance->uuid, $engine, $definition );
    }

    private function fire( expWorkflowDbInstanceRepository $repository, $uuid, expWorkflowEngine $engine, expWorkflowDefinition $definition, $transition, $now ): void
    {
        $instance = $repository->loadByUuid( $uuid );
        $result = $engine->fire( $instance, $definition, $transition, 'system', array( 'userId' => self::SYSTEM_USER, 'now' => $now ) );
        self::assertTrue( $result->ok, $result->reason );
    }

    private function work(): void
    {
        for ( $i = 0; $i < 10; $i++ )
        {
            eZDB::instance()->query( "UPDATE expqueue_job SET run_after = 0 WHERE state = 'retry'" );
            ( new expQueueWorker( array( 'once' => true ) ) )->run();
            $open = eZDB::instance()->arrayQuery( "SELECT COUNT(*) AS n FROM expqueue_job WHERE state NOT IN ( 'done', 'dead', 'cancelled' )" );
            if ( (int) $open[0]['n'] === 0 )
                return;
        }
    }

    private function ledgerRows( $instanceId ): int
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT COUNT(*) AS n FROM expwf_outward WHERE instance_id = ' . (int) $instanceId );
        return (int) $rows[0]['n'];
    }

    private function recipients(): array
    {
        $to = array_map( function ( $mail ) { return $mail[0]; }, expWorkflowTestApprovalMailAction::$mails );
        sort( $to );
        return $to;
    }

    /** Scenario: Two approvers */
    public function testTwoApproversGetOneMailEach(): void
    {
        list( $repository, $uuid, $engine, $definition ) = $this->start();
        $this->fire( $repository, $uuid, $engine, $definition, 'request', 2000 );
        $this->work();

        $mails = expWorkflowTestApprovalMailAction::$mails;
        self::assertCount( 2, $mails );
        self::assertCount( 2, array_unique( $this->recipients() ), 'one mail per approver' );
        foreach ( $mails as $mail )
        {
            self::assertSame( 2, preg_match_all( '#https://cms\.example\.org/expworkflow/approve/\S+#', $mail[2] ), 'a link for approve and one for reject' );
            // the test installation may speak either language
            self::assertMatchesRegularExpression( '/acts for you|handelt in Ihrem Namen/', $mail[2] );
        }
        self::assertSame( 2, $this->ledgerRows( $repository->loadByUuid( $uuid )->id ) );

        // The same job again: the ledger holds both rows delivered.
        $job = eZDB::instance()->arrayQuery( "SELECT uuid FROM expqueue_job WHERE type = 'expworkflow.action'" );
        self::assertCount( 1, $job );
        $this->work();
        self::assertCount( 2, expWorkflowTestApprovalMailAction::$mails );
        $handler = new expWorkflowActionHandler( null, $this->registry, new expWorkflowDbOutwardLedger( eZDB::instance() ),
            new expWorkflowOutwardGate( new expWorkflowDbOutwardLedger( eZDB::instance() ), function () { return true; } ) );
        $instance = $repository->loadByUuid( $uuid );
        $handler->execute( array( 'instance' => $uuid, 'action' => 'approval_mail', 'params' => array(), 'ref' => 'review:0:approval_mail',
            'stage' => 'review', 'entered' => 2000 ), 0, array( 'uuid' => $job[0]['uuid'], 'user' => self::SYSTEM_USER ) );
        self::assertCount( 2, expWorkflowTestApprovalMailAction::$mails, 'a repeated run sends nothing' );
        self::assertSame( 2, $this->ledgerRows( $instance->id ) );
    }

    /** Scenario: Delivery switched off */
    public function testDeliveryOffSendsNothingAndNotesIt(): void
    {
        $this->deliveryOn = false;
        list( $repository, $uuid, $engine, $definition ) = $this->start();
        $this->fire( $repository, $uuid, $engine, $definition, 'request', 2000 );
        $this->work();

        self::assertSame( array(), expWorkflowTestApprovalMailAction::$mails );
        $notes = array_map( function ( $e ) { return $e->note; }, $repository->history( $repository->loadByUuid( $uuid )->id ) );
        self::assertContains( 'not delivered (outward delivery off)', $notes );
        self::assertSame( 0, $this->ledgerRows( $repository->loadByUuid( $uuid )->id ) );
    }

    /** Scenario: Stage entered again */
    public function testReEntryMailsAgain(): void
    {
        list( $repository, $uuid, $engine, $definition ) = $this->start();
        $this->fire( $repository, $uuid, $engine, $definition, 'request', 2000 );
        $this->work();
        self::assertCount( 2, expWorkflowTestApprovalMailAction::$mails );

        $this->fire( $repository, $uuid, $engine, $definition, 'reject', 3000 );
        $this->fire( $repository, $uuid, $engine, $definition, 'request', 4000 );
        $this->work();

        self::assertCount( 4, expWorkflowTestApprovalMailAction::$mails, 'two new mails for the new entry' );
        self::assertSame( 4, $this->ledgerRows( $repository->loadByUuid( $uuid )->id ) );
        // The first mails' links carry the old entry; the new ones the new.
        $claims = array();
        foreach ( expWorkflowTestApprovalMailAction::$mails as $mail )
        {
            preg_match( '#/expworkflow/approve/(\S+)#', $mail[2], $m );
            $claims[] = expWorkflowMailLinkToken::parse( expWorkflowTestApprovalMailAction::KEY, $m[1] )['e'];
        }
        self::assertSame( array( 2000, 2000, 4000, 4000 ), $claims );
    }

    /** Scenario: Approver without the right for one transition; an approver who may not read the content */
    public function testRightsOfEachApproverDecideTheMail(): void
    {
        $full = $this->approvers[0];
        $limited = $this->approver( 'lim', array( array( 'expworkflow', 'transition', array( 'Transition' => array( 'expwf_mail/approve' ) ) ), array( 'content', 'read' ) ) );
        $noRead = $this->approver( 'nr', array( array( 'expworkflow', 'transition' ) ) );
        $this->approvers = array( $full, $limited, $noRead );
        list( $repository, $uuid, $engine, $definition ) = $this->start();
        $before = eZUser::currentUserID();
        // Members read section 1 through their group's role: move the content out, so read access is the approver's own policy.
        $object = eZContentObject::fetch( $repository->loadByUuid( $uuid )->objectId );
        $object->setAttribute( 'section_id', 3 );
        $object->store();
        eZContentObject::clearCache();
        $this->fire( $repository, $uuid, $engine, $definition, 'request', 2000 );
        $this->work();
        self::assertSame( $before, eZUser::currentUserID(), 'the worker is not left acting as an approver' );

        $links = array_map( function ( $mail ) { return preg_match_all( '#/expworkflow/approve/#', $mail[2] ); }, expWorkflowTestApprovalMailAction::$mails );
        sort( $links );
        self::assertSame( array( 1, 2 ), $links, 'the limited approver gets fewer links, the one without read access none' );
        foreach ( expWorkflowTestApprovalMailAction::$mails as $mail )
        {
            if ( preg_match_all( '#/expworkflow/approve/#', $mail[2] ) === 1 )
            {
                self::assertStringContainsString( 'approve', $mail[2] );
                preg_match( '#/expworkflow/approve/(\S+)#', $mail[2], $m );
                self::assertSame( 'approve', expWorkflowMailLinkToken::parse( expWorkflowTestApprovalMailAction::KEY, $m[1] )['t'] );
                self::assertSame( $limited, expWorkflowMailLinkToken::parse( expWorkflowTestApprovalMailAction::KEY, $m[1] )['u'] );
            }
        }
        $instanceId = $repository->loadByUuid( $uuid )->id;
        self::assertSame( 3, $this->ledgerRows( $instanceId ), 'the approver without read access is delivered with nothing to offer' );
        $rows = eZDB::instance()->arrayQuery( "SELECT state, detail FROM expwf_outward WHERE instance_id = " . (int) $instanceId . " AND recipient = 'user:" . $noRead . ":e2000'" );
        self::assertCount( 1, $rows );
        self::assertSame( 'delivered', $rows[0]['state'] );
        self::assertSame( 'nothing to offer', $rows[0]['detail'] );
    }
}
