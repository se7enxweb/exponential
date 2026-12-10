<?php
/**
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package expworkflow
 */

/**
 * Enables the account of an instance of `register` that sits in a `published` stage and finishes its registration.
 *
 * The account gate only holds an account back; nothing enables it once the workflow approves, unless the applicant
 * clicks a confirmation link. The cron part `expworkflow` calls this port after the stage publisher. A site that
 * verifies the address by e-mail and still has an open account key waits for the click instead.
 * Used by expWorkflowSweep. D:add-workflow-registration-approval/4
 */
class expWorkflowAccountEnabler
{
    const ENABLED = 'enabled';
    const AWAITS_CONFIRMATION = 'awaits_confirmation';
    const SKIPPED = 'skipped';

    const NOTE_ENABLED = 'account_enabled';
    const NOTE_AWAITS_CONFIRMATION = 'awaits_confirmation';
    /** The account was enabled outside the enabler (link, administrator). D:add-workflow-registration-approval/4a */
    const NOTE_ENABLED_ELSEWHERE = 'account_enabled_elsewhere';
    /** Enabled by the enabler, registration not finished yet: the next run only finishes. D:add-workflow-registration-approval/4b */
    const NOTE_PENDING_FINISH = 'account_enabled_pending_finish';
    /** Disabled again before the finish: the registration is not resumed. D:add-workflow-registration-approval/4b */
    const NOTE_DISABLED_BEFORE_FINISH = 'account_disabled_before_finish';

    /** @var callable expWorkflowInstance => expWorkflowDefinition|null */
    protected $definitionOf;

    /** @var eZDBInterface|null */
    protected $db;

    /** @var callable int $userId => array( 'enabled' => bool, 'awaitsConfirmation' => bool )|null, null: the user is gone */
    protected $userState;

    /** @var callable int $userId => void: enables the account (with $finishSteps a no-op: both steps) */
    protected $enableSteps;

    /** @var callable int $userId => void: finishes the registration of the enabled account */
    protected $finishSteps;

    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var int|null */
    protected $systemUserId;

    /**
     * @param callable $definitionOf
     * @param eZDBInterface|null $db only used by candidates()
     * @param callable|null $userState kernel lookup when null
     * @param callable|null $enableSteps kernel user/activation( enable ) when null
     * @param expWorkflowInstanceRepository|null $repository history target, the database one when null
     * @param int|null $systemUserId author of the notes, `[Runtime] SystemUserID` when null
     * @param callable|null $finishSteps when null: expUserActivation::finish() with the kernel $enableSteps, nothing with
     *        injected ones (they do both)
     */
    public function __construct( callable $definitionOf, $db = null, ?callable $userState = null, ?callable $enableSteps = null,
                                 $repository = null, $systemUserId = null, ?callable $finishSteps = null )
    {
        $this->definitionOf = $definitionOf;
        $this->db = $db;
        $this->userState = $userState ?: array( $this, 'kernelUserState' );
        $this->enableSteps = $enableSteps ?: array( $this, 'kernelEnableSteps' );
        $this->finishSteps = $finishSteps ?: ( $enableSteps ? static function () {} : array( $this, 'kernelFinishSteps' ) );
        $this->repository = $repository;
        $this->systemUserId = $systemUserId;
    }

    /**
     * Instances of `register` in a `published` stage without an outcome yet, newest first: the user is disabled, or
     * enabled without the enabler's note (then enable() notes it once). Left out without using the budget: a gone or
     * trashed user, an instance the sweep gave up, an open key with `awaits_confirmation` noted.
     * D:add-workflow-registration-approval/4a
     *
     * @param int $limit
     * @return expWorkflowInstance[]
     */
    public function candidates( $limit )
    {
        $db = $this->db ?: eZDB::instance();
        $limit = max( 1, (int) $limit );
        $page = $limit * 5;
        $out = array();
        for ( $offset = 0; ; $offset += $page )
        {
            $rows = $db->arrayQuery( 'SELECT i.* FROM expwf_instance i, ezuser_setting s'
                . " WHERE s.user_id = i.object_id AND i.operation = 'register' AND i.status IN ( 'running', 'finished' )"
                . ' AND NOT EXISTS ( SELECT 1 FROM expwf_history h WHERE h.instance_id = i.id'
                . " AND h.fired_by = 'system' AND h.user_id = " . $this->systemUserId() . " AND h.transition = ''"
                . " AND h.note IN ( '" . self::NOTE_ENABLED . "', '" . self::NOTE_ENABLED_ELSEWHERE . "', '" . self::NOTE_DISABLED_BEFORE_FINISH . "' ) )"
                . ' ORDER BY i.modified DESC, i.id DESC', array( 'offset' => $offset, 'limit' => $page ) );
            foreach ( $rows ?: array() as $row )
            {
                // One broken row must not stall the others. D:add-workflow-registration-approval/4
                try
                {
                    $instance = expWorkflowInstance::fromRow( $row );
                    if ( $this->offers( $instance ) )
                        $out[] = $instance;
                }
                catch ( Throwable $e )
                {
                    $this->log( 'candidate ' . ( $row['id'] ?? '?' ) . ': ' . get_class( $e ) . ': ' . $e->getMessage() );
                }
                if ( count( $out ) >= $limit )
                    return $out;
            }
            if ( !$rows || count( $rows ) < $page )
                return $out;
        }
    }

    /** @return bool the instance needs a step of enable() */
    protected function offers( expWorkflowInstance $instance )
    {
        if ( !expWorkflowStagePublisher::isPublishedStage( call_user_func( $this->definitionOf, $instance ), $instance->stage )
            || $this->settled( $instance ) )
            return false;
        $state = call_user_func( $this->userState, (int) $instance->objectId );
        if ( !is_array( $state ) )
            return false;
        if ( $this->historyHas( $instance, array( self::NOTE_PENDING_FINISH ) ) )
            return true;
        return empty( $state['awaitsConfirmation'] ) || !empty( $state['enabled'] )
            || !$this->historyHas( $instance, array( self::NOTE_AWAITS_CONFIRMATION ) );
    }

    /**
     * @return string `enabled`, `awaits_confirmation` (nothing done, the applicant's click enables) or `skipped`
     *         (the user is gone, the stage is not published, or the account was enabled once already)
     * @throws RuntimeException the kernel steps left the account disabled; the sweep counts it and gives up after
     *         `SweepMaxAttempts`
     */
    public function enable( expWorkflowInstance $instance )
    {
        // The list may be stale: look at the instance as it is now.
        $current = $this->repository()->load( $instance->id );
        if ( $current === null || $current->operation !== 'register' || !in_array( $current->status, array( 'running', 'finished' ), true )
            || !expWorkflowStagePublisher::isPublishedStage( call_user_func( $this->definitionOf, $current ), $current->stage ) )
            return self::SKIPPED;
        $instance = $current;
        // Once per instance: an administrator who disables the account later must not see it enabled again.
        if ( $this->settled( $instance ) )
            return self::SKIPPED;
        $userId = (int) $instance->objectId;
        $state = call_user_func( $this->userState, $userId );
        if ( !is_array( $state ) )
            return self::SKIPPED;
        // Enabled by an earlier run whose finish failed: only finish, never activate again. Disabled meanwhile by an
        // administrator: that stands, the registration is not resumed. D:add-workflow-registration-approval/4b
        if ( $this->historyHas( $instance, array( self::NOTE_PENDING_FINISH ) ) )
        {
            if ( empty( $state['enabled'] ) )
            {
                $this->note( $instance, self::NOTE_DISABLED_BEFORE_FINISH );
                return self::SKIPPED;
            }
            return $this->finish( $instance, $userId );
        }
        // Enabled by the link or an administrator; or the key noted as open is gone (every kernel enabling removes it)
        // and the account is disabled again. Either way it was enabled once. D:add-workflow-registration-approval/4a
        if ( !empty( $state['enabled'] )
            || ( empty( $state['awaitsConfirmation'] ) && $this->historyHas( $instance, array( self::NOTE_AWAITS_CONFIRMATION ) ) ) )
        {
            $this->note( $instance, self::NOTE_ENABLED_ELSEWHERE );
            return self::SKIPPED;
        }
        if ( !empty( $state['awaitsConfirmation'] ) )
        {
            $this->note( $instance, self::NOTE_AWAITS_CONFIRMATION );
            return self::AWAITS_CONFIRMATION;
        }
        call_user_func( $this->enableSteps, $userId );
        // A refused or cancelled activation: no note; the sweep counts the error and the next run tries again.
        $after = call_user_func( $this->userState, $userId );
        if ( !is_array( $after ) || empty( $after['enabled'] ) )
            throw new RuntimeException( "the activation left the account $userId disabled" );
        // Noted before the finish, so a failing finish is retried alone. D:add-workflow-registration-approval/4b
        $this->note( $instance, self::NOTE_PENDING_FINISH );
        return $this->finish( $instance, $userId );
    }

    /** Finishes the registration of the enabled account; an error propagates to the sweep, which counts it. */
    protected function finish( expWorkflowInstance $instance, $userId )
    {
        call_user_func( $this->finishSteps, $userId );
        $this->note( $instance, self::NOTE_ENABLED );
        return self::ENABLED;
    }

    /** @return bool an own note says the account was enabled once, or the sweep gave this instance up */
    protected function settled( expWorkflowInstance $instance )
    {
        return $this->historyHas( $instance, array( self::NOTE_ENABLED, self::NOTE_ENABLED_ELSEWHERE, self::NOTE_DISABLED_BEFORE_FINISH,
                                                    'sweep_gave_up account:' . $instance->id ) );
    }

    /**
     * @return bool one of the notes is in the instance's history, written by the system user without a transition
     *         (as the sweep counts its own entries); a comment with the same text is no evidence.
     *         D:add-workflow-registration-approval/4a
     */
    protected function historyHas( expWorkflowInstance $instance, array $notes )
    {
        $systemUserId = $this->systemUserId();
        foreach ( $this->repository()->history( $instance->id ) as $entry )
        {
            if ( $entry->firedBy === 'system' && (int) $entry->userId === $systemUserId && (string) $entry->transition === ''
                && in_array( $entry->note, $notes, true ) )
                return true;
        }
        return false;
    }

    /** Appends a history note, once per instance. */
    protected function note( expWorkflowInstance $instance, $note )
    {
        $repository = $this->repository();
        if ( $this->historyHas( $instance, array( $note ) ) )
            return;
        $entry = new expWorkflowHistoryEntry();
        $entry->instanceId = $instance->id;
        $entry->fromStage = $instance->stage;
        $entry->toStage = $instance->stage;
        $entry->firedBy = 'system';
        $entry->userId = $this->systemUserId();
        $entry->note = $note;
        $entry->created = time();
        $repository->appendHistory( $entry );
    }

    protected function systemUserId()
    {
        if ( $this->systemUserId === null )
            $this->systemUserId = (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' );
        return (int) $this->systemUserId;
    }

    protected function log( $message )
    {
        if ( class_exists( 'eZDebug', false ) )
            eZDebug::writeError( $message, 'expworkflow account enabler' );
    }

    protected function repository()
    {
        if ( $this->repository === null )
            $this->repository = new expWorkflowDbInstanceRepository( $this->db );
        return $this->repository;
    }

    /** @return array|null null: no user object (or a trashed one) or no setting */
    protected function kernelUserState( $userId )
    {
        $setting = eZUserSetting::fetch( (int) $userId );
        $object = eZContentObject::fetch( (int) $userId );
        if ( !$object instanceof eZContentObject || (int) $object->attribute( 'status' ) === eZContentObject::STATUS_ARCHIVED
            || !$setting instanceof eZUserSetting )
            return null;
        $email = eZINI::instance()->variable( 'UserSettings', 'VerifyUserType' ) === 'email';
        return array( 'enabled' => (bool) $setting->attribute( 'is_enabled' ),
                      'awaitsConfirmation' => $email && eZUserAccountKey::fetchByUserID( (int) $userId ) instanceof eZUserAccountKey );
    }

    /** The first kernel step of a click on the confirmation link; the gate accepts the activation: the stage is published. */
    protected function kernelEnableSteps( $userId )
    {
        $key = eZUserAccountKey::fetchByUserID( (int) $userId );
        $parameters = array( 'user_id' => (int) $userId, 'user_hash' => $key instanceof eZUserAccountKey ? (string) $key->attribute( 'hash_key' ) : '-',
                             'is_enabled' => true );
        if ( eZOperationHandler::operationIsAvailable( 'user_activation' ) )
            eZOperationHandler::execute( 'user', 'activation', $parameters );
        else
            eZUserOperationCollection::activation( $parameters['user_id'], $parameters['user_hash'], true );
    }

    /** The second kernel step; enable() runs it only when the account reads back enabled. */
    protected function kernelFinishSteps( $userId )
    {
        // Resumes user/register once (publish, approval mail, post_register), as the unactivated-users list does.
        expUserActivation::finish( (int) $userId, true );
        eZContentObject::clearCache( array( (int) $userId ) );
    }
}
