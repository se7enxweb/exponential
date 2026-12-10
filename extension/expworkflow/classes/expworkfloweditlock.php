<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Gathers the facts for the stage edit rule of the running instances of an object and asks
 * expWorkflowEditLockRule. Kernel-free: the kernel is reached through the injected callables. It only narrows,
 * it never turns a refusal into an allowance.
 */
class expWorkflowEditLock
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;
    /** @var callable expWorkflowInstance => ?expWorkflowDefinition */
    protected $definitionOf;
    /** @var callable object id, version => user id of the version's creator (0 unknown) */
    protected $authorOf;
    /** @var callable group ids => user ids */
    protected $members;
    /** @var int kept for the caller; the filter itself never exempts the system user (the publish check does) */
    protected $systemUserId;
    /** @var callable|null string => void */
    protected $onError;

    public function __construct( expWorkflowInstanceRepository $repository, callable $definitionOf, callable $authorOf,
                                 callable $members, $systemUserId = 0, ?callable $onError = null )
    {
        $this->repository = $repository;
        $this->definitionOf = $definitionOf;
        $this->authorOf = $authorOf;
        $this->members = $members;
        $this->systemUserId = (int) $systemUserId;
        $this->onError = $onError;
    }

    /**
     * The first running instance whose stage refuses the user, or null.
     *
     * @param int $objectId
     * @param int $userId
     * @param int $exceptVersion instances following this version, or editing a copy of it, are skipped (0: none)
     * @return array|null array( 'instance' => expWorkflowInstance, 'stage' => string, 'edit' => string )
     */
    public function restrictedBy( $objectId, $userId, $exceptVersion = 0 )
    {
        foreach ( $this->repository->allRunningForObject( (int) $objectId ) as $instance )
        {
            if ( $exceptVersion && ( (int) $instance->version === (int) $exceptVersion || (int) $instance->editVersion === (int) $exceptVersion ) )
                continue;
            // One broken instance must not switch off the lock of the others.
            try
            {
                $definition = call_user_func( $this->definitionOf, $instance );
                $stage = $definition instanceof expWorkflowDefinition ? $definition->stage( $instance->stage ) : null;
                if ( !is_array( $stage ) )
                {
                    $this->report( 'the stage "' . $instance->stage . '" of workflow instance ' . (int) $instance->id . ' cannot be read' );
                    continue;
                }
                $rule = expWorkflowEditLockRule::ruleOf( $stage );
                $facts = array( 'userId' => (int) $userId );
                if ( $rule === 'author' )
                    $facts['authorId'] = (int) call_user_func( $this->authorOf, (int) $instance->objectId, (int) $instance->version );
                elseif ( $rule === 'assignees' )
                    $facts['approvers'] = expWorkflowEditLockRule::approverSet( $stage,
                        $this->repository->reviewers( $instance->id, $instance->stage ), $this->members );
                $allowed = expWorkflowEditLockRule::allows( $stage, $facts );
            }
            catch ( \Throwable $e )
            {
                $this->report( 'edit lock check of workflow instance ' . (int) $instance->id . ' failed: ' . $e->getMessage() );
                continue;
            }
            if ( !$allowed )
                return array( 'instance' => $instance, 'stage' => (string) $instance->stage, 'edit' => $rule );
        }
        return null;
    }

    /**
     * The filter step: $allowed unchanged unless it is exactly true and a stage refuses, then false. A failure
     * returns $allowed and is reported.
     *
     * @param mixed $allowed
     * @param int $objectId
     * @param int $userId
     * @param array|null $refusal set to the result of restrictedBy() when the answer was narrowed
     * @return mixed
     */
    public function filter( $allowed, $objectId, $userId, &$refusal = null )
    {
        $refusal = null;
        if ( $allowed !== true )
            return $allowed;
        try
        {
            $refusal = $this->restrictedBy( $objectId, $userId );
        }
        catch ( \Throwable $e )
        {
            $refusal = null;
            $this->report( 'edit lock check failed: ' . $e->getMessage() );
            return $allowed;
        }
        return $refusal === null ? $allowed : false;
    }

    protected function report( $message )
    {
        if ( $this->onError )
            call_user_func( $this->onError, $message );
    }
}
