<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * expWorkflowAccountGateType against the throwaway database: the event is executed directly with a stored workflow
 * process for user/register and user/activation. D:add-workflow-registration-approval/3
 *
 * @group database
 */
class expWorkflowAccountGateTypeTest extends expWorkflowDatabaseTestCase
{
    /** @var int node id of the user group a registration rule binds */
    private $boundGroup = 0;
    /** @var int node id of a user group no rule binds */
    private $otherGroup = 0;

    protected function setUp(): void
    {
        parent::setUp();
        list( $created, $errors ) = expWorkflowSchema::ensure( eZDB::instance() );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_instance', 'expwf_history', 'expwf_definition', 'expwf_binding' ) as $table )
            eZDB::instance()->query( "DELETE FROM $table" );
        expWorkflowStateSync::resetCache();
        $this->boundGroup = $this->group();
        $this->otherGroup = $this->group();
        $this->install();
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

    /** Scenario: Site without e-mail confirmation (the account is enabled at once) */
    public function testRegisterDisablesTheBoundAccountWithoutAKey(): void
    {
        $userId = $this->account( $this->boundGroup );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->register( $userId ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertSame( array(), $this->keyOf( $userId ) );
        $instances = $this->instances();
        self::assertCount( 1, $instances );
        self::assertSame( $userId, $instances[0]->objectId );
        self::assertSame( array( 'user_id' => $userId ), $instances[0]->operationArgs );
        self::assertTrue( $instances[0]->isRunning() );
    }

    /** Scenario: Site with e-mail confirmation (the account is disabled already) */
    public function testRegisterOfAnAlreadyDisabledAccountKeepsItsKey(): void
    {
        $userId = $this->account( $this->boundGroup );
        $setting = eZUserSetting::fetch( $userId );
        $setting->setAttribute( 'is_enabled', 0 );
        $setting->store();
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->register( $userId ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->keyOf( $userId ) );
        self::assertCount( 1, $this->instances() );
    }

    /** Scenario: Confirmation link before approval; Administrator activates too early */
    public function testActivationIsRefusedWhileTheWorkflowWaits(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->keyOf( $userId ), 'the account key stays after a refusal' );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        $instances = $this->instances();
        self::assertCount( 1, $instances, 'no second instance' );
        self::assertSame( array( 'awaits_approval' ), array_values( array_filter( $this->notes( $instances[0] ), static function ( $n ) { return $n === 'awaits_approval'; } ) ), 'the note is not repeated' );
    }

    /** Scenario: approved */
    public function testActivationIsAcceptedAfterTheApprovalReachesPublished(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, true ) );
    }

    /** Scenario: Registration refused */
    public function testActivationIsRefusedAfterTheWorkflowClosed(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        $this->fire( $this->instances()[0], 'reject' );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->keyOf( $userId ) );
        self::assertContains( 'registration_refused', $this->notes( $this->instances()[0] ) );
        self::assertCount( 1, $this->instances(), 'a refused registration gets no second instance' );
    }

    /** Disabling is never refused */
    public function testDisablingIsNeverRefused(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, false ) );
        $this->fire( $this->instances()[0], 'reject' );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, false ) );
    }

    /** Scenario: Unbound registration */
    public function testAnUnboundAccountIsNeverTouched(): void
    {
        $userId = $this->account( $this->otherGroup );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->register( $userId ) );
        self::assertTrue( $this->enabled( $userId ) );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, true ) );
        self::assertTrue( $this->enabled( $userId ) );
        self::assertSame( array(), $this->instances() );
    }

    /** A request that names no account fails closed for enabling */
    public function testAnUnresolvableAccountIsRefusedForEnablingButNotForDisabling(): void
    {
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( 99999999, true ) );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->register( 99999999 ) );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( 99999999, false ) );
    }

    /** Realistic sequence: register sees the enabled account, the kernel then adds the key, the link is refused */
    public function testRegisterThenKernelKeyThenEarlyConfirmationLink(): void
    {
        $userId = $this->account( $this->boundGroup );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->register( $userId ) );
        self::assertFalse( $this->enabled( $userId ) );
        eZUserAccountKey::createNew( $userId, 'mailkey', time() )->store();
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->keyOf( $userId ) );
    }

    /** A cancelled row of a failed start next to the running published one does not refuse the account */
    public function testACancelledStartFailureRowDoesNotRefuseAnApprovedAccount(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $this->fire( $this->instances()[0], 'approve' );
        $row = eZDB::instance()->arrayQuery( 'SELECT * FROM expwf_instance WHERE object_id = ' . $userId )[0];
        unset( $row['id'] );
        $row['status'] = 'cancelled';
        $row['uuid'] = bin2hex( random_bytes( 16 ) );
        $db = eZDB::instance();
        $db->query( 'INSERT INTO expwf_instance (' . implode( ',', array_keys( $row ) ) . ') VALUES ('
            . implode( ',', array_map( static function ( $v ) use ( $db ) { return $v === null ? 'NULL' : "'" . $db->escapeString( (string) $v ) . "'"; }, $row ) ) . ')' );
        self::assertCount( 2, $this->instances() );
        self::assertSame( eZWorkflowType::STATUS_ACCEPTED, $this->activate( $userId, true ) );
        $notes = array();
        foreach ( $this->instances() as $instance )
            $notes = array_merge( $notes, $this->notes( $instance ) );
        self::assertNotContains( 'registration_refused', $notes );
    }

    /** An instance cancelled through the engine is a refusal even while the rule still matches */
    public function testAnInstanceCancelledByTheEngineRefusesEnabling(): void
    {
        $userId = $this->account( $this->boundGroup );
        $this->register( $userId );
        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        self::assertTrue( $engine->cancel( $repository->load( $this->instances()[0]->id ), $this->definition(), 14, 'stop' )->ok );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertCount( 1, $this->instances(), 'no second instance for a refused registration' );
        self::assertContains( 'registration_refused', $this->notes( $this->instances()[0] ) );
    }

    /** An error on register leaves the account disabled, without a key, and cancels */
    public function testAnErrorOnRegisterDisablesTheAccount(): void
    {
        $userId = $this->account( $this->boundGroup );
        $gate = new class extends expWorkflowAccountGateType {
            protected function facts( eZContentObject $object )
            {
                throw new RuntimeException( 'boom' );
            }
        };
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $this->process( 'register', array( 'user_id' => $userId ) ), null ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertSame( array(), $this->keyOf( $userId ) );
    }

    /** A failed start disables the account and cancels; a later activation starts the instance again */
    public function testAFailedStartDisablesTheAccountAndALaterActivationStartsAgain(): void
    {
        $userId = $this->account( $this->boundGroup );
        $gate = new class extends expWorkflowAccountGateType {
            protected function start( expWorkflowEngine $engine, array $facts, $userId, $systemUser )
            {
                return false;
            }
        };
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $gate->execute( $this->process( 'register', array( 'user_id' => $userId ) ), null ) );
        self::assertFalse( $this->enabled( $userId ) );
        self::assertSame( array(), $this->instances() );
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->activate( $userId, true ) );
        self::assertCount( 1, $this->instances() );
        self::assertFalse( $this->enabled( $userId ) );
    }

    /** An unknown trigger is refused by the decision table */
    public function testAnUnknownTriggerIsRefused(): void
    {
        self::assertSame( eZWorkflowType::STATUS_WORKFLOW_CANCELLED, $this->gate( $this->process( 'bogus', array( 'user_id' => $this->account( $this->otherGroup ) ) ) ) );
    }
}
