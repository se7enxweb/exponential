<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expWorkflowAccountEnabler against the throwaway database: after the approval the cron part enables the account and
 * finishes its registration. D:add-workflow-registration-approval/4
 *
 * @group database
 */
class expWorkflowAccountEnablerDatabaseTest extends expWorkflowDatabaseTestCase
{
    /** @var int node id of the user group a registration rule binds */
    private $boundGroup = 0;
    /** @var int node id of a user group no rule binds */
    private $otherGroup = 0;
    /** @var string VerifyUserType before the test */
    private $verifyUserType = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->verifyUserType = (string) eZINI::instance()->variable( 'UserSettings', 'VerifyUserType' );
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition', 'expwf_binding' ) as $table )
            eZDB::instance()->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        $this->boundGroup = $this->group();
        $this->otherGroup = $this->group();
        $this->install();
    }

    protected function tearDown(): void
    {
        eZINI::instance()->setVariable( 'UserSettings', 'VerifyUserType', $this->verifyUserType );
        parent::tearDown();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_register', 'name' => 'Register', 'start' => 'review',
            'stages' => array(
                array( 'id' => 'review', 'kind' => 'waiting' ),
                array( 'id' => 'live', 'kind' => 'published' ),
                array( 'id' => 'rejected', 'kind' => 'closed' ),
            ),
            'transitions' => array(
                array( 'id' => 'approve', 'from' => 'review', 'to' => 'live', 'by' => 'person' ),
                array( 'id' => 'reject', 'from' => 'review', 'to' => 'rejected', 'by' => 'person' ),
            ),
        ) );
    }

    /** Publishes the definition and binds it to accounts below the bound group. */
    private function install()
    {
        $definition = $this->definition();
        $db = eZDB::instance();
        expWorkflowStateSync::ensure( $definition );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_register', 1, 'published', 'Register', '"
            . $db->escapeString( $definition->toJson() ) . "', 14, 1000, 1000)" );
        ( new expWorkflowBindingStore() )->add( new expWorkflowBinding( array(
            'definition' => 'expwf_register', 'class' => 'user', 'operation' => 'register',
            'subtree' => eZContentObjectTreeNode::fetch( $this->boundGroup )->attribute( 'path_string' ) ) ) );
    }

    private function group(): int
    {
        $group = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user_group', 'parent_node_id' => 5, 'creator_id' => 14,
            'attributes' => array( 'name' => 'Group ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $group );
        return (int) $group->attribute( 'main_node_id' );
    }

    private function account( $groupNodeId ): int
    {
        $login = 'expwf-reg-' . bin2hex( random_bytes( 3 ) );
        $object = eZContentFunctions::createAndPublishObject( array(
            'class_identifier' => 'user', 'parent_node_id' => $groupNodeId, 'creator_id' => 14,
            'attributes' => array( 'first_name' => 'Register test', 'last_name' => $login,
                'user_account' => $login . '|' . $login . '@example.invalid|'
                    . eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) . '|'
                    . eZUser::passwordHashTypeName( eZUser::hashType() ) ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $userId = (int) $object->attribute( 'id' );
        self::assertTrue( $this->enabled( $userId ), 'a new account is enabled, as a site without e-mail confirmation leaves it' );
        return $userId;
    }

    /** Leaves the user object as the kernel registration does before the approval: not published yet. */
    private function unpublish( $userId )
    {
        $object = eZContentObject::fetch( $userId );
        $object->setAttribute( 'status', eZContentObject::STATUS_DRAFT );
        $object->store();
        $version = $object->currentVersion();
        $version->setAttribute( 'status', eZContentObjectVersion::STATUS_PENDING );
        $version->store();
        eZContentObject::clearCache( array( $userId ) );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( $userId )->attribute( 'status' ) );
    }

    private function enabled( $userId ): bool
    {
        $setting = eZUserSetting::fetch( $userId );
        return $setting instanceof eZUserSetting && (bool) $setting->attribute( 'is_enabled' );
    }

    private function process( $function, array $parameters )
    {
        $parameters += array( 'module_name' => 'user', 'module_function' => $function, 'user_id' => 0, 'workflow_id' => 0 );
        $process = eZWorkflowProcess::create( uniqid( 'account', true ), $parameters );
        $process->store();
        return $process;
    }

    private function register( $userId )
    {
        return $this->gate( $this->process( 'register', array( 'user_id' => $userId ) ) );
    }

    private function activate( $userId, $enable )
    {
        return $this->gate( $this->process( 'activation', array( 'user_id' => $userId, 'user_hash' => 'hash', 'is_enabled' => $enable ) ) );
    }

    private function gate( $process )
    {
        return ( new expWorkflowAccountGateType() )->execute( $process, null );
    }

    /** @return expWorkflowInstance[] */
    private function instances()
    {
        $out = array();
        foreach ( eZDB::instance()->arrayQuery( "SELECT * FROM expwf_instance WHERE operation = 'register' ORDER BY id ASC" ) as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    private function fire( expWorkflowInstance $instance, $transition )
    {
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $fired = $engine->fire( $repository->load( $instance->id ), $this->definition(), $transition, 'person', array( 'gate' => true, 'userId' => 14 ) );
        self::assertTrue( $fired->ok, $fired->reason );
    }

    /** @return string[] */
    private function notes( expWorkflowInstance $instance )
    {
        return array_map( static function ( $h ) { return $h->note; }, ( new expWorkflowDbInstanceRepository() )->history( $instance->id ) );
    }

    private function keyOf( $userId )
    {
        return eZDB::instance()->arrayQuery( 'SELECT hash_key FROM ezuser_accountkey WHERE user_id = ' . (int) $userId );
    }

    private function enabler(): expWorkflowAccountEnabler
    {
        $definition = $this->definition();
        return new expWorkflowAccountEnabler( static function () use ( $definition ) { return $definition; }, eZDB::instance(), null, null, null, 14 );
    }

    private function verifyUserType( $type )
    {
        eZINI::instance()->setVariable( 'UserSettings', 'VerifyUserType', $type );
    }

    /** @return string[] ids of the instances the enabler offers */
    private function offered(): array
    {
        return array_map( static function ( $i ) { return $i->objectId; }, $this->enabler()->candidates( 10 ) );
    }

    /** Scenario: Approved without e-mail confirmation */
    public function testAfterTheApprovalOneRunEnablesTheAccountAndPublishesTheUserObject(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->unpublish( $userId );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertSame( array(), $this->offered(), 'nothing is offered while the instance waits in review' );
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( array( $userId ), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::ENABLED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertTrue( $this->enabled( $userId ) );
        eZContentObject::clearCache( array( $userId ) );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( $userId )->attribute( 'status' ) );
        self::assertContains( 'account_enabled', $this->notes( $this->instances()[0] ) );
        self::assertSame( array(), $this->offered(), 'an enabled account is not offered again' );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
    }

    /** Scenario: Approved before the address is confirmed */
    public function testAnOpenAccountKeyKeepsTheAccountDisabledAndIsNotedOnce(): void
    {
        $this->verifyUserType( 'email' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( array( $userId ), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::AWAITS_CONFIRMATION, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertSame( expWorkflowAccountEnabler::AWAITS_CONFIRMATION, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->keyOf( $userId ) );
        self::assertSame( array( 'awaits_confirmation' ), array_values( array_filter( $this->notes( $this->instances()[0] ),
            static function ( $n ) { return $n === 'awaits_confirmation'; } ) ) );
        self::assertSame( array(), $this->offered(), 'a settled waiting account does not use up the budget' );
    }

    /** A refused registration is never enabled by the cron part */
    public function testAClosedStageIsNotOffered(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'reject' );
        self::assertSame( array(), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertFalse( $this->enabled( $userId ) );
    }

    /**
     * The applicant's click: the gate accepts and notes nothing (it runs before the kernel step); the next run reads the
     * account enabled and notes it, and an administrator's later disabling stands. D:add-workflow-registration-approval/4a
     */
    public function testClickEnabledThenDisabledAccountIsNotEnabledAgainByTheCronPart(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, true ) );
        self::assertNotContains( 'account_enabled', $this->notes( $this->instances()[0] ) );
        eZUserOperationCollection::activation( $userId, 'hash', true );
        self::assertSame( array( $userId ), $this->offered(), 'an enabled account without a note is offered once' );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertContains( 'account_enabled_elsewhere', $this->notes( $this->instances()[0] ) );
        eZUserOperationCollection::setSettings( $userId, 0, 0 );
        self::assertSame( array(), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertFalse( $this->enabled( $userId ) );
    }

    /**
     * An administrator enables through user/setsettings and disables again before the run: the key noted as open is
     * gone, so the account was enabled once and stays disabled. D:add-workflow-registration-approval/4a
     */
    public function testAdministratorEnabledAndDisabledBeforeTheRunStaysDisabled(): void
    {
        $this->verifyUserType( 'email' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( expWorkflowAccountEnabler::AWAITS_CONFIRMATION, $this->enabler()->enable( $this->instances()[0] ) );
        eZUserOperationCollection::setSettings( $userId, 1, 0 );
        self::assertSame( array(), $this->keyOf( $userId ) );
        eZUserOperationCollection::setSettings( $userId, 0, 0 );
        self::assertSame( array( $userId ), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertContains( 'account_enabled_elsewhere', $this->notes( $this->instances()[0] ) );
        self::assertSame( array(), $this->offered() );
    }

    /**
     * The gate accepted an activation in the published stage, but the kernel step did not enable the account (a later
     * event cancelled it): nothing is noted, and the cron part enables it. D:add-workflow-registration-approval/4a
     */
    public function testAnAcceptedActivationThatDidNotEnableIsEnabledByTheCronPart(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, true ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertSame( array( $userId ), $this->offered() );
        self::assertSame( expWorkflowAccountEnabler::ENABLED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertTrue( $this->enabled( $userId ) );
    }

    /**
     * The kernel steps finish the registration only when the account reads back enabled; otherwise the enabler throws
     * and notes nothing. D:add-workflow-registration-approval/4a
     */
    public function testRegistrationIsNotFinishedWhenTheAccountDoesNotReadBackEnabled(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->unpublish( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        $definition = $this->definition();
        $enabler = new class( static function () use ( $definition ) { return $definition; }, eZDB::instance(), null, null, null, 14 ) extends expWorkflowAccountEnabler
        {
            protected function kernelUserState( $userId )
            {
                $state = parent::kernelUserState( $userId );
                return is_array( $state ) ? array( 'enabled' => false ) + $state : $state;
            }
        };
        try
        {
            $enabler->enable( $this->instances()[0] );
            self::fail( 'an account that does not read back enabled is an error' );
        }
        catch ( RuntimeException $e )
        {
            self::assertStringContainsString( 'disabled', $e->getMessage() );
        }
        eZContentObject::clearCache( array( $userId ) );
        self::assertNotSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( $userId )->attribute( 'status' ) );
        self::assertNotContains( 'account_enabled', $this->notes( $this->instances()[0] ) );
    }

    /**
     * The activation enabled the account, finishing the registration failed: the next run finishes it without a second
     * activation and publishes the user object. D:add-workflow-registration-approval/4b
     */
    public function testAFailedFinishIsCompletedByTheNextRun(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->unpublish( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        $definition = $this->definition();
        $failing = new expWorkflowAccountEnabler( static function () use ( $definition ) { return $definition; }, eZDB::instance(),
            null, null, null, 14, static function () { throw new RuntimeException( 'register did not resume' ); } );
        try
        {
            $failing->enable( $this->instances()[0] );
            self::fail( 'a failing finish is an error the sweep counts' );
        }
        catch ( RuntimeException $e )
        {
            self::assertSame( 'register did not resume', $e->getMessage() );
        }
        self::assertTrue( $this->enabled( $userId ) );
        self::assertSame( array( 'account_enabled_pending_finish' ), array_values( array_intersect(
            $this->notes( $this->instances()[0] ), array( 'account_enabled_pending_finish', 'account_enabled', 'account_enabled_elsewhere' ) ) ) );
        self::assertSame( array( $userId ), $this->offered(), 'the pending finish is offered again' );
        $enabler = new class( static function () use ( $definition ) { return $definition; }, eZDB::instance(), null, null, null, 14 ) extends expWorkflowAccountEnabler
        {
            public $activations = 0;
            protected function kernelEnableSteps( $userId )
            {
                $this->activations++;
                parent::kernelEnableSteps( $userId );
            }
        };
        self::assertSame( expWorkflowAccountEnabler::ENABLED, $enabler->enable( $this->instances()[0] ) );
        self::assertSame( 0, $enabler->activations );
        eZContentObject::clearCache( array( $userId ) );
        self::assertSame( eZContentObject::STATUS_PUBLISHED, (int) eZContentObject::fetch( $userId )->attribute( 'status' ) );
        self::assertContains( 'account_enabled', $this->notes( $this->instances()[0] ) );
        self::assertNotContains( 'account_enabled_elsewhere', $this->notes( $this->instances()[0] ) );
        self::assertSame( array(), $this->offered() );
    }

    /** A refused activation (waiting stage) leaves no note */
    public function testRefusedActivationLeavesNoAccountEnabledNote(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertNotContains( 'account_enabled', $this->notes( $this->instances()[0] ) );
    }

    public function testATrashedUserObjectIsNotEnabled(): void
    {
        $this->verifyUserType( 'disabled' );
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        $object = eZContentObject::fetch( $userId );
        $object->setAttribute( 'status', eZContentObject::STATUS_ARCHIVED );
        $object->store();
        eZContentObject::clearCache( array( $userId ) );
        self::assertSame( array(), $this->offered(), 'a trashed user does not use up the budget' );
        self::assertSame( expWorkflowAccountEnabler::SKIPPED, $this->enabler()->enable( $this->instances()[0] ) );
        self::assertFalse( $this->enabled( $userId ) );
    }
}
