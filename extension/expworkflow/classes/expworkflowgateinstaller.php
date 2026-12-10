<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Puts the gate event into the <module>/<function>/before workflow (publish, a change operation, or the account gate). D:add-workflow-runtime/7
 * The decisions are in expWorkflowGateInstallerLogic; this class reads and writes the kernel's workflow tables.
 */
class expWorkflowGateInstaller
{
    const NAME = 'Editorial workflows';

    /** The workflow of the content/hide/before trigger the installer creates. */
    const RELEASE_NAME = 'Editorial workflows: release';

    /** @return array The facts of expWorkflowGateInstallerLogic for one trigger function, read from the installation. */
    public static function facts( $function = 'publish' )
    {
        $trigger = null;
        // Only the first content/<function>/before trigger is used (the kernel allows one per module, function and type).
        $module = expWorkflowGateInstallerLogic::module( $function );
        $found = eZTrigger::fetchList( array( 'module' => $module, 'function' => $function, 'connectType' => 'b' ) );
        if ( $found )
        {
            $workflowId = (int) $found[0]->attribute( 'workflow_id' );
            $events = array();
            foreach ( eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $workflowId, 'version' => 0 ), false ) as $row )
                $events[] = $row['workflow_type_string'];
            $trigger = array( 'workflow_id' => $workflowId, 'events' => $events );
        }
        $facts = array(
            'trigger' => $trigger,
            'available' => in_array( expWorkflowGateInstallerLogic::eventType( $function ), eZINI::instance( 'workflow.ini' )->variable( 'EventSettings', 'AvailableEventTypes' ), true ),
        );
        if ( $function === 'publish' )
        {
            $facts['systemUser'] = self::systemUserFacts();
            $facts['releaseTrigger'] = self::releaseTrigger();
            $facts['reviewRelease'] = expWorkflowPreparation::reviewRelease();
            $facts['hideOperation'] = eZOperationHandler::operationIsAvailable( 'content_hide' );
        }
        else if ( $function === 'activation' )
            $facts['operationAvailable'] = eZOperationHandler::operationIsAvailable( 'user_activation' );
        else if ( $function !== 'register' ) // the kernel runs user/register without a list entry
            $facts['operationAvailable'] = eZOperationHandler::operationIsAvailable( 'content_' . $function );
        return $facts;
    }

    /** @return array|null workflow_id and events of the first content/hide/before trigger, null without one */
    protected static function releaseTrigger()
    {
        $found = eZTrigger::fetchList( array( 'module' => 'content', 'function' => 'hide', 'connectType' => 'b' ) );
        if ( !$found )
            return null;
        $workflowId = (int) $found[0]->attribute( 'workflow_id' );
        $events = array();
        foreach ( eZWorkflowEvent::fetchFilteredList( array( 'workflow_id' => $workflowId, 'version' => 0 ), false ) as $row )
            $events[] = $row['workflow_type_string'];
        return array( 'workflow_id' => $workflowId, 'events' => $events );
    }

    /** @return string[] event types of the content/hide/before workflow (empty without the trigger) */
    public static function releaseEvents()
    {
        $trigger = self::releaseTrigger();
        return $trigger ? $trigger['events'] : array();
    }

    /** @return array id, exists, missing ("group/state" of published definitions the system user may not assign). D:add-workflow-runtime/5 */
    protected static function systemUserFacts()
    {
        $id = expWorkflowStateSync::systemUserId();
        $facts = array( 'id' => $id, 'exists' => false, 'missing' => array() );
        $user = eZUser::fetch( $id );
        $object = $user instanceof eZUser ? eZContentObject::fetch( $id ) : null;
        if ( !$object instanceof eZContentObject )
            return $facts;
        $facts['exists'] = true;
        $allowed = array_map( 'intval', $object->allowedAssignStateIDList( $user ) );
        $store = new expWorkflowDefinitionStore();
        $seen = array();
        foreach ( $store->listVersions() as $row )
        {
            if ( $row['status'] !== expWorkflowDefinitionStore::PUBLISHED || isset( $seen[$row['identifier']] ) )
                continue;
            $seen[$row['identifier']] = true;
            $definition = expWorkflowDefinition::fromJson( $store->fetch( $row['identifier'] )['body'] );
            $groupIdentifier = expWorkflowStateSync::groupIdentifier( $definition );
            $group = eZContentObjectStateGroup::fetchByIdentifier( $groupIdentifier );
            if ( !$group instanceof eZContentObjectStateGroup )
                continue;
            foreach ( $group->states() as $state )
            {
                if ( !in_array( (int) $state->attribute( 'id' ), $allowed, true ) )
                    $facts['missing'][] = $groupIdentifier . '/' . $state->attribute( 'identifier' );
            }
        }
        return $facts;
    }

    /**
     * Changes nothing. D:add-workflow-content-change-gates/8
     *
     * @param string[] $operations change operations to check even without a rule or a gate
     * @param bool $includePublish false: leave the publish gate and the system user out
     * @return array code => message of every problem; empty when every checked gate is installed once, its trigger is
     *         run by the kernel (change gates) and the setup is complete; the system user is checked whenever a gate is. Codes of a change operation carry its name: "gate-missing:move".
     */
    public static function check( array $operations = array(), $includePublish = true )
    {
        $problems = array();
        $byFunction = array();
        foreach ( array_merge( expWorkflowGateInstallerLogic::CHANGE_FUNCTIONS, expWorkflowGateInstallerLogic::ACCOUNT_FUNCTIONS ) as $function )
            $byFunction[$function] = self::facts( $function );
        $ruleOperations = array();
        foreach ( ( new expWorkflowBindingStore() )->listRules() as $rule )
            $ruleOperations[] = $rule->operation;
        $functions = expWorkflowGateInstallerLogic::checkedFunctions( $operations, $ruleOperations, $byFunction, $includePublish );
        // The change gate starts instances as the requesting user but the runtime sets states as the system user.
        if ( $functions && !in_array( 'publish', $functions, true ) )
            $problems += expWorkflowGateInstallerLogic::systemUserProblems( self::systemUserFacts() );
        foreach ( $functions as $function )
        {
            $facts = $function === 'publish' ? self::facts( 'publish' ) : $byFunction[$function];
            foreach ( expWorkflowGateInstallerLogic::problems( $facts, $function ) as $code => $message )
                $problems[$function === 'publish' ? $code : "$code:$function"] = $message;
        }
        return $problems;
    }

    /**
     * Idempotent: a second run changes nothing.
     *
     * @param int $userId Creator of a new group and workflow
     * @param string $function publish or a change operation
     * @return string expWorkflowGateInstallerLogic::ACTION_* that was carried out
     */
    public static function install( $userId = 0, $function = 'publish' )
    {
        $userId = $userId > 0 ? (int) $userId : expWorkflowStateSync::systemUserId();
        $action = expWorkflowGateInstallerLogic::action( self::facts( $function ), $function );
        if ( $action === expWorkflowGateInstallerLogic::ACTION_NONE )
            return $action;
        $db = eZDB::instance();
        $db->begin();
        try
        {
            if ( $action === expWorkflowGateInstallerLogic::ACTION_CREATE )
            {
                $workflowId = self::createWorkflow( (int) $userId, $function );
                eZTrigger::createNew( expWorkflowGateInstallerLogic::module( $function ), $function, 'b', $workflowId );
            }
            else
            {
                $trigger = eZTrigger::fetchList( array( 'module' => expWorkflowGateInstallerLogic::module( $function ), 'function' => $function, 'connectType' => 'b' ) );
                $workflowId = (int) $trigger[0]->attribute( 'workflow_id' );
                self::addGateEvent( $workflowId, $function );
            }
        }
        catch ( Exception $e )
        {
            $db->rollback();
            throw $e;
        }
        $db->commit();
        return $action;
    }

    /**
     * Installs the change gate on content/<operation>/before for each operation. The kernel views then call these
     * operations through the operation handler, so this is an explicit step. D:add-workflow-content-change-gates/8
     *
     * Installing the event is not enough: workflow.ini needs AvailableOperationList[]=content_<operation>, which this
     * method does not write (opt-in); check() reports it. D:add-workflow-content-change-gates/8a
     *
     * `register` installs the account gate on user/register/before and user/activation/before and reports both under
     * their trigger function. D:add-workflow-registration-approval/5
     *
     * @param string[] $operations change operations and register
     * @param array|null $errors set to function => message for every trigger function that failed; the others still run
     * @return string[] trigger function => ACTION_* carried out
     */
    public static function installOperations( array $operations, $userId = 0, ?array &$errors = null )
    {
        $actions = array();
        $errors = array();
        foreach ( $operations as $operation )
        {
            foreach ( expWorkflowGateInstallerLogic::triggerFunctions( $operation ) as $function )
            {
                try
                {
                    $actions[$function] = self::install( $userId, $function );
                }
                catch ( Exception $e )
                {
                    $errors[$function] = $e->getMessage();
                }
            }
        }
        return $actions;
    }

    /**
     * Puts the gate into the content/hide/before workflow, so showing a hidden page in preparation is reviewed.
     * Idempotent; does nothing while `[PublishGate] ReviewRelease` is disabled.
     *
     * @param int $userId Creator of a new group and workflow
     * @return string expWorkflowGateInstallerLogic::ACTION_* that was carried out
     */
    public static function installRelease( $userId = 0 )
    {
        $userId = $userId > 0 ? (int) $userId : expWorkflowStateSync::systemUserId();
        $action = expWorkflowGateInstallerLogic::releaseAction( self::facts() );
        if ( $action === expWorkflowGateInstallerLogic::ACTION_NONE )
            return $action;
        $db = eZDB::instance();
        $db->begin();
        if ( $action === expWorkflowGateInstallerLogic::ACTION_CREATE )
            eZTrigger::createNew( 'content', 'hide', 'b', self::createWorkflow( (int) $userId, 'publish', self::RELEASE_NAME ) );
        else
            self::addGateEvent( (int) self::releaseTrigger()['workflow_id'] );
        $db->commit();
        return $action;
    }

    /**
     * Its own workflow, not the publish workflow: other events of that one (an approval) expect a publication.
     * @return int Id of the new, enabled and published workflow in the group "Editorial workflows" (created if missing)
     */
    protected static function createWorkflow( $userId, $function = 'publish', $name = self::NAME )
    {
        $group = null;
        foreach ( eZWorkflowGroup::fetchList() as $candidate )
        {
            if ( $candidate->attribute( 'name' ) === self::NAME )
                $group = $candidate;
        }
        if ( !$group instanceof eZWorkflowGroup )
        {
            $group = eZWorkflowGroup::create( $userId );
            $group->setAttribute( 'name', self::NAME );
            $group->store();
        }
        $workflow = eZWorkflow::create( $userId );
        $workflow->setAttribute( 'name', $name );
        $workflow->setAttribute( 'version', 0 );
        $workflow->store();
        $workflowId = (int) $workflow->attribute( 'id' );
        $link = eZWorkflowGroupLink::create( $workflowId, 0, $group->attribute( 'id' ), $group->attribute( 'name' ) );
        $link->store();
        self::addGateEvent( $workflowId, $function );
        return $workflowId;
    }

    /** create() computes the placement for version 1; the event is stored as version 0, so place it after the last one there. */
    protected static function addGateEvent( $workflowId, $function = 'publish' )
    {
        $event = eZWorkflowEvent::create( $workflowId, expWorkflowGateInstallerLogic::eventType( $function ) );
        $event->setAttribute( 'version', 0 );
        $event->setAttribute( 'placement', eZPersistentObject::newObjectOrder( eZWorkflowEvent::definition(), 'placement',
            array( 'version' => 0, 'workflow_id' => $workflowId ) ) );
        $event->store();
    }
}
