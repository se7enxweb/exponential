<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The decisions of expWorkflowGateInstaller, from a description of the installation and without the kernel.
 * D:add-workflow-runtime/7
 *
 * One facts array per trigger function (content/<function>/before): array(
 *   'trigger'    => null | array( 'workflow_id' => int, 'events' => string[] ),
 *   'available'  => bool,   // workflow.ini AvailableEventTypes[] contains the gate event type of the function
 *   'operationAvailable' => bool,   // change functions only: workflow.ini AvailableOperationList[] has content_<function>
 *   'systemUser' => array( 'id' => int, 'exists' => bool, 'missing' => string[] ),   // publish only; missing: "group/state"
 *   'releaseTrigger' => null | array( 'workflow_id' => int, 'events' => string[] ),   // publish only: content/hide/before
 *   'reviewRelease'  => bool,   // publish only: [PublishGate] ReviewRelease (absent: false)
 *   'hideOperation'  => bool,   // publish only: workflow.ini AvailableOperationList[] makes content_hide an operation with triggers
 * )
 * A change gate runs only with the trigger AND the AvailableOperationList[] entry: without it the kernel views never
 * call the operation through the handler. D:add-workflow-content-change-gates/8a
 * The function defaults to publish; delete, move, hide and removelocation take the change gate.
 * D:add-workflow-content-change-gates/8
 */
class expWorkflowGateInstallerLogic
{
    const EVENT_TYPE = 'event_expworkflowgate';

    const CHANGE_EVENT_TYPE = 'event_expworkflowchangegate';

    const ACCOUNT_EVENT_TYPE = 'event_expworkflowaccountgate';

    /** The trigger functions of the change gate, in the order the check reports them */
    const CHANGE_FUNCTIONS = array( 'delete', 'move', 'hide', 'removelocation' );

    /** The user/<function>/before triggers of the account gate; the operation `register` installs both. D:add-workflow-registration-approval/5 */
    const ACCOUNT_FUNCTIONS = array( 'register', 'activation' );

    const ACTION_CREATE = 'create';
    const ACTION_APPEND = 'append';
    const ACTION_NONE = 'none';

    /** @return string The gate event type of a trigger function. @throws InvalidArgumentException for an unknown function */
    public static function eventType( $function = 'publish' )
    {
        if ( $function === 'publish' )
            return self::EVENT_TYPE;
        if ( in_array( $function, self::CHANGE_FUNCTIONS, true ) )
            return self::CHANGE_EVENT_TYPE;
        if ( in_array( $function, self::ACCOUNT_FUNCTIONS, true ) )
            return self::ACCOUNT_EVENT_TYPE;
        throw new InvalidArgumentException( "unknown trigger function '$function'" );
    }

    /** @return string The kernel module of a trigger function: user for the account gate, else content */
    public static function module( $function )
    {
        return in_array( $function, self::ACCOUNT_FUNCTIONS, true ) ? 'user' : 'content';
    }

    /** @return string[] The trigger functions an operation installs: register gives register and activation, the others themselves */
    public static function triggerFunctions( $operation )
    {
        return $operation === 'register' ? self::ACCOUNT_FUNCTIONS : array( $operation );
    }

    /**
     * @param string $list e.g. "delete,move,register"
     * @return string[] The operations, each once, in the order given
     * @throws InvalidArgumentException for an empty list or a name that is neither a change operation nor register
     */
    public static function parseOperations( $list )
    {
        $operations = array();
        foreach ( explode( ',', (string) $list ) as $name )
        {
            $name = trim( $name );
            if ( !in_array( $name, self::CHANGE_FUNCTIONS, true ) && $name !== 'register' )
                throw new InvalidArgumentException( "--operations takes " . implode( ', ', self::CHANGE_FUNCTIONS ) . ", register, not '$name'" );
            $operations[$name] = $name;
        }
        return array_values( $operations );
    }

    /** @return int How many gate events a list of event type strings holds. */
    public static function gateCount( array $events, $function = 'publish' )
    {
        return count( array_keys( $events, self::eventType( $function ), true ) );
    }

    /** @return string What install() has to do: create the trigger, append the gate at the end, or nothing. */
    public static function action( array $facts, $function = 'publish' )
    {
        if ( empty( $facts['trigger'] ) )
            return self::ACTION_CREATE;
        return self::gateCount( (array) $facts['trigger']['events'], $function ) === 0 ? self::ACTION_APPEND : self::ACTION_NONE;
    }

    /** @return string What installRelease() has to do; nothing while ReviewRelease is disabled. */
    public static function releaseAction( array $facts )
    {
        if ( empty( $facts['reviewRelease'] ) )
            return self::ACTION_NONE;
        if ( empty( $facts['releaseTrigger'] ) )
            return self::ACTION_CREATE;
        return self::gateCount( (array) $facts['releaseTrigger']['events'] ) === 0 ? self::ACTION_APPEND : self::ACTION_NONE;
    }

    /** @return string[] The problems --check reports, code => message. Empty: all well. */
    public static function problems( array $facts, $function = 'publish' )
    {
        $problems = array();
        $type = self::eventType( $function );
        $module = self::module( $function );
        $count = empty( $facts['trigger'] ) ? 0 : self::gateCount( (array) $facts['trigger']['events'], $function );
        if ( $count === 0 )
            $problems['gate-missing'] = "the gate event is not in the workflow of the $module/$function/before trigger";
        else if ( $count > 1 )
            $problems['gate-twice'] = "the gate event is in the workflow of the $module/$function/before trigger $count times";
        if ( empty( $facts['available'] ) )
            $problems['event-type-unavailable'] = 'workflow.ini [EventSettings] AvailableEventTypes[] does not contain ' . $type;
        if ( $function === 'register' )
            return $problems;
        if ( $function === 'activation' )
        {
            // The activation view runs the trigger only when the operation is available; without it the emailed link would enable the account unchecked.
            if ( empty( $facts['operationAvailable'] ) )
                $problems['operation-unavailable'] = 'workflow.ini [OperationSettings] AvailableOperationList[] does not contain user_activation'
                    . ': the kernel does not run the activation trigger, the activation link would enable an account the workflow still holds';
            return $problems;
        }
        if ( $function !== 'publish' )
        {
            if ( empty( $facts['operationAvailable'] ) )
                $problems['operation-unavailable'] = 'workflow.ini [OperationSettings] AvailableOperationList[] does not contain content_' . $function
                    . ': the kernel does not run the trigger, the gate has no effect';
            return $problems;
        }
        if ( !empty( $facts['reviewRelease'] ) )
        {
            // The publish gate in the content/hide/before trigger reviews the release of a page in preparation.
            $release = empty( $facts['releaseTrigger'] ) ? 0 : self::gateCount( (array) $facts['releaseTrigger']['events'] );
            if ( $release === 0 )
                $problems['release-gate-missing'] = 'the gate event is not in the workflow of the content/hide/before trigger ([PublishGate] ReviewRelease=enabled)';
            else if ( $release > 1 )
                $problems['release-gate-twice'] = "the gate event is in the workflow of the content/hide/before trigger $release times";
            if ( isset( $facts['hideOperation'] ) && !$facts['hideOperation'] )
                $problems['release-operation-unavailable'] = 'workflow.ini [OperationSettings] AvailableOperationList[] does not contain content_hide';
        }
        return $problems + self::systemUserProblems( isset( $facts['systemUser'] ) ? $facts['systemUser'] : null );
    }

    /** @return string The line for workflow.ini that makes the kernel run the trigger of a change operation */
    public static function operationListLine( $function )
    {
        return 'AvailableOperationList[]=' . self::module( $function ) . '_' . $function;
    }

    /** @return string[] code => message; the user that sets object states for the runtime must exist and may assign the states */
    public static function systemUserProblems( $user )
    {
        $problems = array();
        $user = $user ?: array( 'id' => 0, 'exists' => false, 'missing' => array() );
        if ( empty( $user['exists'] ) )
            $problems['system-user-missing'] = 'the workflow system user ' . (int) $user['id'] . ' does not exist ([Runtime] SystemUserID)';
        else if ( !empty( $user['missing'] ) )
            $problems['system-user-states'] = 'the workflow system user ' . (int) $user['id'] . ' may not assign: ' . implode( ', ', $user['missing'] );
        return $problems;
    }

    /**
     * Which trigger functions --check looks at: publish (unless left out), the requested operations, and every change
     * operation that has a binding rule or an installed gate, so a rule without a gate does not go unnoticed.
     *
     * @param string[] $requested operations named with --operations
     * @param string[] $ruleOperations the operation of every binding rule ('' reads as publish)
     * @param array $factsByFunction function => facts, for the change functions
     * @return string[] trigger functions, publish first, then in CHANGE_FUNCTIONS order
     */
    public static function checkedFunctions( array $requested, array $ruleOperations, array $factsByFunction, $includePublish = true )
    {
        $functions = $includePublish ? array( 'publish' ) : array();
        foreach ( array_merge( self::CHANGE_FUNCTIONS, self::ACCOUNT_FUNCTIONS ) as $function )
        {
            // A rule or the request for register covers both account triggers.
            $operation = in_array( $function, self::ACCOUNT_FUNCTIONS, true ) ? 'register' : $function;
            $facts = isset( $factsByFunction[$function] ) ? $factsByFunction[$function] : array();
            $installed = false;
            // One installed account trigger puts the other under check too, so a half installation does not go unnoticed.
            foreach ( self::triggerFunctions( $operation ) as $own )
            {
                $ownFacts = isset( $factsByFunction[$own] ) ? $factsByFunction[$own] : array();
                $installed = $installed || ( !empty( $ownFacts['trigger'] ) && self::gateCount( (array) $ownFacts['trigger']['events'], $own ) > 0 );
            }
            if ( in_array( $operation, $requested, true ) || in_array( $operation, $ruleOperations, true ) || $installed )
                $functions[] = $function;
        }
        return $functions;
    }
}
