<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Account gate: trigger user/register and user/activation (before). A bound account is disabled without an account key
 * at registration and its enabling is refused until the workflow reaches a published stage; the kernel keeps the
 * account key and the halted registration on a refusal. D:add-workflow-registration-approval/3
 */
class expWorkflowAccountGateType extends eZWorkflowEventType
{
    const WORKFLOW_TYPE_STRING = 'expworkflowaccountgate';

    const OPERATION = 'register';

    /** start enters a stage the decision handles; more rounds than that is a loop. */
    const MAX_ROUNDS = 3;

    public function __construct()
    {
        parent::__construct( self::WORKFLOW_TYPE_STRING, ezpI18n::tr( 'extension/expworkflow', 'Workflow account gate' ) );
        $this->setTriggerTypes( array( 'user' => array( 'register' => array( 'before' ), 'activation' => array( 'before' ) ) ) );
    }

    public function execute( $process, $event )
    {
        $parameters = (array) $process->attribute( 'parameter_list' );
        $trigger = (string) ( $parameters['module_function'] ?? '' );
        try
        {
            return $this->gate( $trigger, $parameters );
        }
        catch ( Throwable $e )
        {
            // An error must not enable an account: fail closed, but never block a disabling. D:add-workflow-registration-approval/3
            eZDebug::writeError( 'expworkflow account gate: ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
            if ( $trigger === expWorkflowAccountGateDecision::TRIGGER_ACTIVATION && empty( $parameters['is_enabled'] ) )
                return eZWorkflowType::STATUS_ACCEPTED;
            if ( $trigger === expWorkflowAccountGateDecision::TRIGGER_REGISTER )
                $this->disableQuietly( (int) ( $parameters['user_id'] ?? 0 ) );
            $this->errorNote( (int) ( $parameters['user_id'] ?? 0 ) );
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
    }

    protected function gate( $trigger, array $parameters )
    {
        // An unknown trigger reaches decide(), which refuses it; disabling is never refused.
        $enable = $trigger !== expWorkflowAccountGateDecision::TRIGGER_ACTIVATION || !empty( $parameters['is_enabled'] );
        if ( !$enable )
            return eZWorkflowType::STATUS_ACCEPTED;

        $userId = (int) ( $parameters['user_id'] ?? 0 );
        $object = $userId > 0 ? eZContentObject::fetch( $userId ) : null;
        if ( !$object instanceof eZContentObject )
            throw new RuntimeException( "the account $userId has no user object" );

        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $facts = $this->facts( $object );
        $systemUser = $this->systemUser();

        $round = 0;
        while ( true )
        {
            $instance = $this->newestInstance( $userId );
            $decision = expWorkflowAccountGateDecision::decide( array(
                'trigger' => $trigger,
                'enable' => $enable,
                'bound' => $instance === null && $this->boundDefinition( $facts ) !== null,
                'instance' => $instance ? array( 'status' => $instance->status, 'stageKind' => $this->stageKind( $instance ) ) : null,
                'accountEnabled' => $this->accountEnabled( $userId ),
            ) );
            if ( $decision['outcome'] !== expWorkflowAccountGateDecision::OUTCOME_START )
                break;
            if ( $round++ >= self::MAX_ROUNDS || !$this->start( $engine, $facts, $userId, $systemUser ) )
            {
                // A bound account that cannot get its workflow stays disabled. D:add-workflow-registration-approval/3
                $this->disable( $userId );
                return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
            }
        }

        if ( $decision['outcome'] === expWorkflowAccountGateDecision::OUTCOME_DISABLE_AND_ACCEPT )
            $this->disable( $userId ); // no account key: the kernel's check then reads "waits for an administrator"
        if ( $decision['note'] !== '' && $instance )
            $this->note( $repository, $instance, $systemUser, $decision['note'] );
        // No note on an accepted enabling: this runs before the kernel step, which may still fail; the cron part notes
        // what it reads back. D:add-workflow-registration-approval/4a

        return expWorkflowAccountGateDecision::statusName( $decision['outcome'] ) === 'cancelled'
            ? eZWorkflowType::STATUS_WORKFLOW_CANCELLED : eZWorkflowType::STATUS_ACCEPTED;
    }

    /** @return bool whether an instance of `register` was started for the account */
    protected function start( expWorkflowEngine $engine, array $facts, $userId, $systemUser )
    {
        $resolved = $this->boundDefinition( $facts );
        if ( $resolved === null )
            return false;
        // An anonymous applicant has no expworkflow/start: the rule is the permission. D:add-workflow-registration-approval/7
        $started = $engine->start( $resolved['rules'], $facts, $resolved['lookup'],
            array( 'objectId' => $facts['objectId'], 'version' => $facts['version'], 'language' => $facts['language'],
                   'userId' => $systemUser, 'access' => array( 'accessWord' => 'yes' ),
                   'operation' => self::OPERATION, 'operationArgs' => array( 'user_id' => (int) $userId ) ) );
        return (bool) $started->ok;
    }

    /** @return array facts of the account's user object. D:add-workflow-registration-approval/2 */
    protected function facts( eZContentObject $object )
    {
        $paths = array();
        foreach ( $object->assignedNodes() as $node )
            $paths[] = $node->attribute( 'path_string' );
        $version = $object->currentVersion();
        $language = '';
        if ( $version )
        {
            // Unpublished: the locations are the version's assignments (parent paths).
            foreach ( $version->attribute( 'node_assignments' ) as $assignment )
            {
                $parent = eZContentObjectTreeNode::fetch( (int) $assignment->attribute( 'parent_node' ) );
                if ( $parent )
                    $paths[] = $parent->attribute( 'path_string' );
            }
            $initial = $version->attribute( 'initial_language' );
            $language = is_object( $initial ) ? (string) $initial->attribute( 'locale' ) : '';
        }
        return array( 'class' => $object->attribute( 'class_identifier' ), 'paths' => $paths,
                      'section' => (int) $object->attribute( 'section_id' ), 'language' => $language,
                      'objectId' => (int) $object->attribute( 'id' ), 'version' => (int) $object->attribute( 'current_version' ),
                      'operation' => self::OPERATION );
    }

    /**
     * @return expWorkflowInstance|null the running instance of `register` for the account, else the newest one that
     *         counts: a cancelled row without a cancel entry is a failed start, not a refusal.
     *         D:add-workflow-registration-approval/3
     */
    protected function newestInstance( $userId )
    {
        $repository = new expWorkflowDbInstanceRepository();
        $running = $repository->runningForOperation( (int) $userId, self::OPERATION );
        if ( $running )
            return $running;
        $rows = eZDB::instance()->arrayQuery( 'SELECT * FROM expwf_instance WHERE object_id = ' . (int) $userId
            . " AND operation = '" . self::OPERATION . "' ORDER BY id DESC" );
        foreach ( (array) $rows as $row )
        {
            $instance = expWorkflowInstance::fromRow( $row );
            if ( $instance->status !== 'cancelled' )
                return $instance;
            foreach ( $repository->history( $instance->id ) as $entry )
            {
                if ( $entry->kind === 'cancel' )
                    return $instance;
            }
        }
        return null;
    }

    protected function stageKind( expWorkflowInstance $instance )
    {
        $definition = $this->definition( $instance );
        $stage = $definition ? $definition->stage( $instance->stage ) : null;
        return (string) ( $stage['kind'] ?? '' );
    }

    protected function accountEnabled( $userId )
    {
        $setting = eZUserSetting::fetch( (int) $userId );
        return $setting instanceof eZUserSetting && (bool) $setting->attribute( 'is_enabled' );
    }

    /** Disables the account through its setting, never through an account key. */
    protected function disable( $userId )
    {
        $setting = eZUserSetting::fetch( (int) $userId );
        if ( $setting instanceof eZUserSetting && $setting->attribute( 'is_enabled' ) )
        {
            $setting->setAttribute( 'is_enabled', 0 );
            $setting->store();
        }
    }

    protected function systemUser()
    {
        return (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
    }

    /** Best-effort disable for the error path; never throws. */
    protected function disableQuietly( $userId )
    {
        try
        {
            if ( $userId > 0 )
                $this->disable( $userId );
        }
        catch ( Throwable $ignored )
        {
            // the logged error is the one to report
        }
    }

    /** Notes the error on the newest instance of the account, if any; never throws. */
    protected function errorNote( $userId )
    {
        try
        {
            $instance = $userId > 0 ? $this->newestInstance( $userId ) : null;
            if ( $instance )
                $this->note( new expWorkflowDbInstanceRepository(), $instance, $this->systemUser(), 'gate_error' );
        }
        catch ( Throwable $ignored )
        {
            // the logged error is the one to report
        }
    }

    /** Appends a history note unless it is already the newest one (the activation link may be clicked often). */
    protected function note( expWorkflowDbInstanceRepository $repository, expWorkflowInstance $instance, $userId, $note )
    {
        $history = $repository->history( $instance->id );
        if ( $history && end( $history )->note === $note )
            return;
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->fromStage = $instance->stage;
        $entry->toStage = $instance->stage;
        $entry->firedBy = 'system';
        $entry->userId = (int) $userId;
        $entry->note = $note;
        $entry->created = time();
        $repository->appendHistory( $entry );
    }

    /** @return expWorkflowDefinition|null the definition the instance is pinned to */
    protected function definition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    /** @return array|null rules and lookup for engine->start(), or null when no rule binds a published workflow */
    protected function boundDefinition( array $facts )
    {
        $store = new expWorkflowDefinitionStore();
        $rules = ( new expWorkflowBindingStore() )->listRules();
        $lookup = static function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $rule = ( new expWorkflowBindingResolver() )->resolve( $rules, $facts, static function ( $identifier ) use ( $lookup ) {
            return $lookup( $identifier ) !== null;
        } );
        return $rule === null ? null : array( 'rules' => $rules, 'lookup' => $lookup );
    }
}

eZWorkflowEventType::registerEventType( expWorkflowAccountGateType::WORKFLOW_TYPE_STRING, 'expWorkflowAccountGateType' );
