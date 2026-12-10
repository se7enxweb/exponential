<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Publish gate: trigger content/publish/before. The stage kind of the instance decides whether publishing goes on,
 * waits for the workflow cron run or is cancelled. D:add-workflow-runtime/2
 */
class expWorkflowGateType extends eZWorkflowEventType
{
    const WORKFLOW_TYPE_STRING = 'expworkflowgate';

    /** start and submit each end in a state the decision handles; more rounds than that is a loop. */
    const MAX_ROUNDS = 4;

    public function __construct()
    {
        parent::__construct( self::WORKFLOW_TYPE_STRING, ezpI18n::tr( 'extension/expworkflow', 'Workflow publish gate' ) );
        // content/hide/before: the release of a page in preparation.
        $this->setTriggerTypes( array( 'content' => array( 'publish' => array( 'before' ), 'hide' => array( 'before' ) ) ) );
    }

    public function execute( $process, $event )
    {
        $parameters = $process->attribute( 'parameter_list' );
        if ( ( $parameters['module_function'] ?? '' ) === 'hide' || ( isset( $parameters['node_id'] ) && !isset( $parameters['object_id'] ) ) )
            return $this->executeRelease( $process, (int) ( $parameters['node_id'] ?? 0 ) );

        $objectId = (int) ( $parameters['object_id'] ?? 0 );
        $versionNo = (int) ( $parameters['version'] ?? 0 );
        $object = eZContentObject::fetch( $objectId );
        $version = $object ? $object->version( $versionNo ) : false;
        if ( !$object || !$version )
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;

        // Into a hidden page in preparation: its release is reviewed instead.
        $repository = new expWorkflowDbInstanceRepository();
        if ( !$repository->runningForVersion( $objectId, $versionNo ) && expWorkflowPreparation::passes( $object, $version ) )
            return eZWorkflowType::STATUS_ACCEPTED;

        list( $outcome, $instance ) = $this->decideLoop( $process, $object, $version, false );
        $processId = (int) $process->attribute( 'id' );

        switch ( expWorkflowGateDecision::statusName( $outcome ) )
        {
            case 'deferred':
                // The cron re-run finds the instance through the process. D:add-workflow-runtime/2
                if ( isset( $instance ) && $instance && $instance->processId !== $processId )
                {
                    $instance->processId = $processId;
                    $repository->saveFields( $instance, array( 'processId' ) ); // D:fix-workflow-runtime-robustness/7
                }
                return eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT;
            case 'cancelled':
                if ( $outcome === expWorkflowGateDecision::OUTCOME_CANCEL_SUPERSEDED )
                {
                    // The old pending version was replaced by the reviewer's copy; no stray draft stays. D:add-workflow-review-options/6
                    $version->setAttribute( 'status', eZContentObjectVersion::STATUS_ARCHIVED );
                    $version->sync();
                    return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
                }
                // As eZApproveType::checkApproveCollaboration() does on a denial.
                $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
                $version->sync();
                return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
        return eZWorkflowType::STATUS_ACCEPTED;
    }

    /**
     * Showing a hidden page in preparation (content/hide/before): the workflow bound to the page decides on its
     * published version. Hiding, and showing any other node, pass. A cancelled release leaves the node hidden and the
     * version as it is.
     */
    protected function executeRelease( $process, $nodeId )
    {
        $node = $nodeId > 0 ? eZContentObjectTreeNode::fetch( $nodeId ) : null;
        if ( !$node instanceof eZContentObjectTreeNode || !expWorkflowPreparation::isHeldRelease( $node ) )
            return eZWorkflowType::STATUS_ACCEPTED;
        $object = $node->object();
        $version = $object ? $object->currentVersion() : false;
        if ( !$object || !$version )
            return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;

        list( $outcome, $instance ) = $this->decideLoop( $process, $object, $version, true );
        switch ( expWorkflowGateDecision::statusName( $outcome ) )
        {
            case 'deferred':
                $processId = (int) $process->attribute( 'id' );
                if ( $instance && $instance->processId !== $processId )
                {
                    $instance->processId = $processId;
                    ( new expWorkflowDbInstanceRepository() )->saveFields( $instance, array( 'processId' ) );
                }
                return eZWorkflowType::STATUS_DEFERRED_TO_CRON_REPEAT;
            case 'cancelled':
                return eZWorkflowType::STATUS_WORKFLOW_CANCELLED;
        }
        return eZWorkflowType::STATUS_ACCEPTED;
    }

    /**
     * The decision rounds of the gate for one version: start and submit are performed, then decided again.
     *
     * @param bool $release the show operation of a page in preparation: no reviewer-copy handling, and a finished
     *                      instance counts only when it is this process's, so an earlier accepted release does not
     *                      show the page again unreviewed.
     * @return array the final outcome and the instance it was decided on (or null)
     */
    protected function decideLoop( $process, eZContentObject $object, $version, $release )
    {
        $objectId = (int) $object->attribute( 'id' );
        $versionNo = (int) $version->attribute( 'version' );
        // First run: the publishing user. Later runs come from cron, where nobody is logged in. D:add-workflow-runtime/2b
        if ( (int) $process->attribute( 'user_id' ) === 0 )
            $process->setAttribute( 'user_id', eZUser::currentUser()->id() );
        $userId = (int) $process->attribute( 'user_id' );
        $processId = (int) $process->attribute( 'id' );

        $repository = new expWorkflowDbInstanceRepository();
        $engine = new expWorkflowEngine( $repository, new expWorkflowKernelStageEffects() );
        $outcome = expWorkflowGateDecision::OUTCOME_ACCEPT;
        // Once, for the first round: who the stages of other running instances of the object keep from publishing. The
        // workflow system user (approved publish by the cron part) is exempt; so are the instance's own versions, which
        // restrictedBy() skips. Showing a page in preparation is no publish: no lock there.
        $lock = $release ? null : $this->editLock( $objectId, $userId, $versionNo );
        $submittedHere = false; // only this run's start/submit earns a notice, never the cron re-run. D:fix-workflow-browser-findings/5
        $instance = null;
        $own = array();
        for ( $round = 0; $round < self::MAX_ROUNDS; $round++ )
        {
            $instance = $repository->runningForVersion( $objectId, $versionNo );
            if ( $instance )
                $own[] = $instance->id;
            else
            {
                $finished = $repository->newestFinishedForVersion( $objectId, $versionNo );
                if ( $finished && ( !$release || $finished->processId === $processId || in_array( $finished->id, $own, true ) ) )
                    $instance = $finished;
            }
            $definition = $instance ? $this->definition( $instance ) : null;
            $stage = $definition ? $definition->stage( $instance->stage ) : null;
            $kind = (string) ( $stage['kind'] ?? '' );
            $submit = $definition && $stage ? $this->submitTransition( $definition, $instance->stage ) : null;

            $result = expWorkflowGateDecision::decide( array(
                'instance' => $instance ? array( 'stage' => $instance->stage, 'status' => $instance->status, 'processId' => $instance->processId ) : null,
                'stageKind' => $kind,
                'hasSubmit' => $submit !== null,
                'movedOnAutomatically' => $definition && $stage && expWorkflowGateDecision::movedOnAutomatically( $definition, $instance->stage ),
                'reviewersMissing' => $instance && $definition && $submit !== null && $this->reviewersMissing( $repository, $instance, $definition, $submit ),
                'bound' => $instance ? false : $this->boundDefinition( $repository, $engine, $object, $version ) !== null,
                'processId' => $processId,
                'cancelledProcess' => $this->isCancelledProcess( $processId, $objectId, $versionNo, (int) $process->attribute( 'created' ) ),
                'rebaseOf' => !$release && !$instance && $repository->runningForEditVersion( $objectId, $versionNo ) !== null,
                'superseded' => !$release && !$instance && $repository->supersededVersion( $objectId, $versionNo ),
                'editLocked' => $round === 0 && $lock ? $lock['stage'] : '',
            ) );
            $outcome = $result['outcome'];
            // The version may have no instance, so a refusal by the lock is noted on the instance that holds it.
            $noteOn = $round === 0 && $lock && strpos( $result['note'], 'edit_locked:' ) === 0 ? $lock['instance'] : $instance;
            if ( $result['note'] !== '' && $noteOn )
            {
                $entry = new expWorkflowHistoryEntry();
                $entry->instanceId = $noteOn->id;
                $entry->fromStage = $noteOn->stage;
                $entry->toStage = $noteOn->stage;
                $entry->firedBy = 'system';
                $entry->userId = (int) $userId;
                $entry->note = $result['note'];
                $entry->created = time();
                $repository->appendHistory( $entry );
            }

            if ( $outcome === expWorkflowGateDecision::OUTCOME_REBASE )
            {
                // The reviewer's copy takes the place of the pending version. D:add-workflow-review-options/6
                $running = $repository->runningForEditVersion( $objectId, $versionNo );
                // Still allowed now: the stage lets reviewers edit, the publisher is one of its approvers and made the copy.
                if ( !$running || (int) $version->attribute( 'creator_id' ) !== $userId
                    || !expWorkflowKernelReviewerEdit::logic()->mayEdit( $running, $userId ) )
                    break;
                if ( !expWorkflowReviewerEdit::rebase( $repository, $running, $versionNo, $userId ) )
                    break; // changed meanwhile: fail closed to draft
                // The copy may already be complete; the transaction has committed. D:add-workflow-condition-transitions/5
                $rebased = $repository->loadByUuid( $running->uuid ); // rebase moved entered
                if ( $rebased )
                    expWorkflowConditionSaveListener::enqueueCheck( $rebased,
                        'expwf:check:' . $rebased->uuid . ':' . $rebased->stage . ':v' . (int) $versionNo );
                $this->followCollaborationItem( $running );
                continue;
            }
            if ( $outcome === expWorkflowGateDecision::OUTCOME_START )
            {
                $resolved = $this->boundDefinition( $repository, $engine, $object, $version );
                try
                {
                    $started = $engine->start( $resolved['rules'], $resolved['facts'], $resolved['lookup'],
                        array( 'objectId' => $objectId, 'version' => $versionNo, 'language' => $resolved['facts']['language'],
                               'userId' => $userId, 'access' => array( 'accessWord' => 'yes' ),
                               'definitionById' => static function ( $id ) { return self::definitionById( $id ); } ) );
                }
                catch ( Throwable $e )
                {
                    // An error must not abort the publish: the version stays a draft. D:fix-workflow-runtime-robustness/13
                    $this->gateError( $repository, null, $userId, $e );
                    $outcome = expWorkflowGateDecision::OUTCOME_CANCEL_TO_DRAFT;
                    break;
                }
                if ( !$started->ok && $started->reason !== 'already_running' )
                {
                    // Fail closed like the submit path: no workflow, no silent publish.
                    $outcome = expWorkflowGateDecision::OUTCOME_CANCEL_TO_DRAFT;
                    break;
                }
                $submittedHere = true;
                continue;
            }
            if ( $outcome === expWorkflowGateDecision::OUTCOME_SUBMIT )
            {
                try
                {
                    $fired = $engine->fire( $instance, $definition, $submit['id'], 'person', array( 'userId' => $userId, 'gate' => true ) );
                }
                catch ( Throwable $e )
                {
                    $this->gateError( $repository, $instance, $userId, $e ); // D:fix-workflow-runtime-robustness/13
                    $outcome = expWorkflowGateDecision::OUTCOME_CANCEL_TO_DRAFT;
                    break;
                }
                if ( !$fired->ok )
                {
                    $outcome = expWorkflowGateDecision::OUTCOME_CANCEL_TO_DRAFT;
                    break;
                }
                $submittedHere = true;
                continue;
            }
            break;
        }
        if ( in_array( $outcome, array( expWorkflowGateDecision::OUTCOME_START, expWorkflowGateDecision::OUTCOME_SUBMIT, expWorkflowGateDecision::OUTCOME_REBASE ), true ) )
            $outcome = expWorkflowGateDecision::OUTCOME_CANCEL_TO_DRAFT;

        // The cron re-run finds the instance through the process (the callers store it); a start or submit made by this run is announced.
        if ( $submittedHere && $instance && $definition && expWorkflowGateDecision::statusName( $outcome ) === 'deferred' )
            expWorkflowNotifications::instance()->submitted( $instance, $definition, $version, $userId );
        return array( $outcome, $instance );
    }

    /**
     * @return array|null the lock of expWorkflowEditLock::restrictedBy() that refuses this publisher, or null; a failing
     *                    check leaves the publish alone (a broken definition must not lock content out)
     */
    protected function editLock( $objectId, $userId, $versionNo )
    {
        try
        {
            if ( (int) $userId === (int) eZINI::instance( 'expworkflow.ini' )->variable( 'Runtime', 'SystemUserID' ) )
                return null;
            return expWorkflowKernelEditLock::lock()->restrictedBy( $objectId, $userId, $versionNo );
        }
        catch ( Throwable $e )
        {
            eZDebug::writeError( 'expworkflow gate: edit lock check failed: ' . $e->getMessage(), __METHOD__ );
            return null;
        }
    }

    /** The collaboration item of the stage shows the version the instance follows now. D:add-workflow-review-options/6 */
    protected function followCollaborationItem( expWorkflowInstance $instance )
    {
        $item = $instance->collabId > 0 ? eZCollaborationItem::fetch( (int) $instance->collabId ) : null;
        if ( $item )
        {
            $item->setAttribute( 'data_int2', (int) $instance->version );
            $item->store();
        }
    }

    /** @return expWorkflowDefinition|null the definition the instance is pinned to */
    protected function definition( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    /** @return array|null the transition flagged `submit` leaving the stage, by person */
    protected function submitTransition( expWorkflowDefinition $definition, $stageId )
    {
        return expWorkflowGateDecision::submitTransition( $definition, $stageId );
    }

    /** @return bool the submit enters a stage with author_selects and fewer than `min` reviewers are stored for it. D:add-workflow-review-options/5 */
    protected function reviewersMissing( expWorkflowDbInstanceRepository $repository, expWorkflowInstance $instance, expWorkflowDefinition $definition, array $submit )
    {
        $selects = ( new expWorkflowReviewOptions( $definition ) )->authorSelects( (string) $submit['to'] );
        return $selects !== null && count( $repository->reviewers( $instance->id, (string) $submit['to'] ) ) < (int) ( $selects['min'] ?? 1 );
    }

    /**
     * @return bool whether the process belongs to a cancelled instance: by its process id, or a cancelled instance of the
     *              same version whose cancel is not older than the process (the process waited when it was cancelled; a
     *              process created after the cancel starts anew). D:fix-workflow-runtime-robustness/7
     */
    protected function isCancelledProcess( $processId, $objectId = 0, $versionNo = 0, $processCreated = 0 )
    {
        if ( $processId <= 0 )
            return false;
        $where = 'process_id = ' . (int) $processId;
        if ( (int) $objectId > 0 && (int) $processCreated > 0 )
            $where = '( ' . $where . ' OR ( object_id = ' . (int) $objectId . ' AND obj_version = ' . (int) $versionNo
                . ' AND modified >= ' . (int) $processCreated . ' ) )';
        $rows = eZDB::instance()->arrayQuery( "SELECT id FROM expwf_instance WHERE " . $where . " AND status = 'cancelled'", array( 'limit' => 1 ) );
        return (bool) $rows;
    }

    /** Logs an engine error of the gate and notes it on the instance, if there is one. D:fix-workflow-runtime-robustness/13 */
    protected function gateError( expWorkflowInstanceRepository $repository, $instance, $userId, Throwable $e )
    {
        eZDebug::writeError( 'expworkflow gate: ' . get_class( $e ) . ': ' . $e->getMessage(), __METHOD__ );
        if ( !$instance instanceof expWorkflowInstance || (int) $instance->id <= 0 )
            return;
        try
        {
            $entry = new expWorkflowHistoryEntry();
            $entry->instanceId = $instance->id;
            $entry->fromStage = $instance->stage;
            $entry->toStage = $instance->stage;
            $entry->firedBy = 'system';
            $entry->userId = (int) $userId;
            $entry->note = 'gate_error';
            $entry->created = time();
            $repository->appendHistory( $entry );
        }
        catch ( Throwable $ignored )
        {
            // the logged error above is the one to report
        }
    }

    /** @return expWorkflowDefinition|null the definition version with this row id. D:add-workflow-translation-join/4 */
    protected static function definitionById( $id )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $id );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    /**
     * @return array|null rules, facts and lookup for engine->start(), or null when no rule binds a published workflow
     */
    protected function boundDefinition( expWorkflowDbInstanceRepository $repository, expWorkflowEngine $engine, eZContentObject $object, $version )
    {
        $store = new expWorkflowDefinitionStore();
        // The gate is the publish start (startState ''). D:add-workflow-object-state-trigger/2, /5
        $facts = expWorkflowKernelBindingFacts::forVersion( $object, $version, '' );
        $rules = ( new expWorkflowBindingStore() )->listRules();
        $lookup = static function ( $identifier ) use ( $store ) {
            $row = $store->fetch( $identifier );
            return $row ? array( 'id' => (int) $row['id'], 'definition' => expWorkflowDefinition::fromJson( $row['body'] ) ) : null;
        };
        $resolver = new expWorkflowBindingResolver();
        $rule = $resolver->resolve( $rules, $facts, static function ( $identifier ) use ( $lookup ) {
            return $lookup( $identifier ) !== null;
        } );
        return $rule === null ? null : array( 'rules' => $rules, 'facts' => $facts, 'lookup' => $lookup );
    }
}

eZWorkflowEventType::registerEventType( expWorkflowGateType::WORKFLOW_TYPE_STRING, 'expWorkflowGateType' );
