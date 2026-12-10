<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * In-memory repository for unit tests. Rows are copied in and out, so a caller's object never aliases the stored one.
 * D:add-workflow-runtime/1
 */
class expWorkflowArrayInstanceRepository implements expWorkflowInstanceRepository
{
    /** @var expWorkflowInstance[] by id */
    protected $instances = array();

    /** @var expWorkflowHistoryEntry[] by id */
    protected $history = array();

    /** @var array[] seeded timer rows: instance_id, transition, state */
    protected $timers = array();

    /** @var array[] votes keyed instance:stage:user */
    protected $votes = array();

    /** @var int[][] chosen reviewers keyed instance:stage */
    protected $reviewers = array();

    /** @var array[] claimed mail links keyed instance:entered:user. D:add-workflow-mail-approval-links/9 */
    protected $mailLinks = array();

    /** @var array[] claimed callbacks keyed instance:transition:entered. D:add-workflow-inbound-callbacks/7 */
    protected $callbacks = array();

    protected $nextInstance = 1;
    protected $nextHistory = 1;

    public function load( $id )
    {
        return isset( $this->instances[(int) $id] ) ? clone $this->instances[(int) $id] : null;
    }

    public function loadByUuid( $uuid )
    {
        foreach ( $this->instances as $i )
        {
            if ( $i->uuid === $uuid )
                return clone $i;
        }
        return null;
    }

    public function runningForVersion( $objectId, $version )
    {
        foreach ( $this->instances as $i )
        {
            // Publish lookups see publish instances only; change gates use runningForOperation(). D:add-workflow-content-change-gates/3
            if ( $i->operation === 'publish' && $i->objectId === (int) $objectId && $i->version === (int) $version && $i->status === 'running' )
                return clone $i;
        }
        return null;
    }

    public function runningForOperation( $objectId, $operation )
    {
        foreach ( $this->instances as $i )
        {
            if ( $i->operation === (string) $operation && $i->objectId === (int) $objectId && $i->status === 'running' )
                return clone $i;
        }
        return null;
    }

    public function runningForDefinitions( array $definitionIds )
    {
        $ids = array_map( 'intval', $definitionIds );
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->status === 'running' && in_array( (int) $i->definitionId, $ids, true ) )
                $out[] = clone $i;
        }
        return $out;
    }

    public function runningForObject( $objectId )
    {
        $found = null;
        foreach ( $this->instances as $i )
        {
            if ( $i->objectId == $objectId && $i->status === 'running'
                && ( !$found || $i->entered > $found->entered || ( $i->entered == $found->entered && $i->id > $found->id ) ) )
                $found = $i;
        }
        return $found ? clone $found : null;
    }

    public function allRunningForObject( $objectId )
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->objectId == $objectId && $i->status === 'running' )
                $out[] = clone $i;
        }
        return $out;
    }

    public function childrenOf( $parentId, $parentEntered )
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( (int) $i->parentId === (int) $parentId && (int) $i->parentEntered === (int) $parentEntered )
                $out[] = clone $i;
        }
        return $out;
    }

    public function joinCandidates( $limit )
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( !$i->isRunning() )
                continue;
            foreach ( $this->instances as $c )
            {
                if ( $c->status === 'finished' && (int) $c->parentId === (int) $i->id && (int) $c->parentEntered === (int) $i->entered )
                {
                    $out[(int) $i->id] = clone $i;
                    break;
                }
            }
        }
        ksort( $out );
        return array_slice( array_values( $out ), 0, max( 1, (int) $limit ) );
    }

    public function runningForEditVersion( $objectId, $version )
    {
        foreach ( $this->instances as $i )
        {
            if ( (int) $version > 0 && $i->operation === 'publish' && $i->objectId == $objectId && $i->editVersion == $version && $i->status === 'running' )
                return clone $i;
        }
        return null;
    }

    public function supersededVersion( $objectId, $version )
    {
        foreach ( $this->history as $e )
        {
            $i = $this->instances[$e->instanceId] ?? null;
            if ( $i && $i->operation === 'publish' && $i->objectId == $objectId && $e->kind === 'rebase' && strpos( $e->note, 'reviewer_edit v' . (int) $version . '→' ) === 0 )
                return true;
        }
        return false;
    }

    public function newestFinishedForVersion( $objectId, $version )
    {
        $found = null;
        foreach ( $this->instances as $i )
        {
            if ( $i->operation === 'publish' && $i->objectId === (int) $objectId && $i->version === (int) $version && $i->status === 'finished'
                && ( $found === null || $i->id > $found->id ) )
            {
                $found = $i;
            }
        }
        return $found ? clone $found : null;
    }

    public function endedForObject( $objectId, $limit )
    {
        $ended = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->objectId === (int) $objectId && ( $i->status === 'finished' || $i->status === 'cancelled' ) )
                $ended[] = clone $i;
        }
        usort( $ended, static function ( $a, $b ) { return array( $b->modified, $b->id ) <=> array( $a->modified, $a->id ); } );
        return array_slice( $ended, 0, max( 0, (int) $limit ) );
    }

    public function insert( expWorkflowInstance $instance )
    {
        $copy = clone $instance;
        $rival = $copy->operation === 'publish' ? $this->runningForVersion( $copy->objectId, $copy->version )
            : $this->runningForOperation( $copy->objectId, $copy->operation );
        if ( $copy->status === 'running' && $rival )
            $copy->status = 'cancelled';
        $copy->id = $this->nextInstance++;
        $this->instances[$copy->id] = $copy;
        $instance->id = $copy->id;
        $instance->status = $copy->status;
        return clone $copy;
    }

    public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
    {
        $stored = $this->instances[$instance->id] ?? null;
        if ( !$stored || $stored->status !== 'running' || $stored->stage !== $instance->stage
            || (int) $stored->modified !== (int) $instance->modified )
        {
            return false;
        }
        $now = $now === null ? time() : (int) $now;
        $stored->stage = $toStage;
        if ( !$keepEntered )
            $stored->entered = $now;
        $stored->modified = max( $now, $instance->modified + 1 );
        $stored->fireToken = (string) $token;
        if ( !$keepEntered )
            $stored->driftState = ''; // D:add-workflow-runtime/8
        if ( $newStatus !== '' )
            $stored->status = $newStatus;
        $instance->status = $stored->status;
        $instance->stage = $stored->stage;
        $instance->entered = $stored->entered;
        $instance->modified = $stored->modified;
        $instance->fireToken = $stored->fireToken;
        $instance->driftState = $stored->driftState;
        return true;
    }

    public function setStatus( expWorkflowInstance $instance, $status )
    {
        $stored = $this->instances[$instance->id] ?? null;
        if ( !in_array( $status, array( 'finished', 'cancelled' ), true ) || !$stored || $stored->status !== 'running'
            || (int) $stored->modified !== (int) $instance->modified )
        {
            return false;
        }
        $stored->status = $status;
        $stored->modified = max( time(), $instance->modified + 1 );
        $instance->status = $status;
        $instance->modified = $stored->modified;
        return true;
    }

    public function save( expWorkflowInstance $instance )
    {
        $stored = $this->instances[$instance->id] ?? null;
        if ( !$stored )
            return;
        foreach ( array( 'processId', 'collabId', 'waitJob', 'driftState', 'definitionId', 'version', 'language', 'votesReset', 'editVersion' ) as $f )
            $stored->$f = $instance->$f;
    }

    public function saveFields( expWorkflowInstance $instance, array $fields )
    {
        foreach ( $fields as $f )
        {
            if ( !isset( expWorkflowInstance::SAVED_FIELDS[$f] ) )
                throw new InvalidArgumentException( "saveFields(): '$f' is not a saved field" );
        }
        $stored = $this->instances[$instance->id] ?? null;
        if ( !$stored )
            return;
        foreach ( $fields as $f )
            $stored->$f = $instance->$f;
    }

    public function clearWaitJob( $instanceId, $jobUuid )
    {
        $stored = $this->instances[(int) $instanceId] ?? null;
        if ( !$stored || (string) $jobUuid === '' || $stored->waitJob !== (string) $jobUuid )
            return false;
        $stored->waitJob = '';
        return true;
    }

    public function clearEditVersion( $instanceId, $version )
    {
        $stored = $this->instances[(int) $instanceId] ?? null;
        if ( !$stored || (int) $version <= 0 || (int) $stored->editVersion !== (int) $version )
            return false;
        $stored->editVersion = 0;
        return true;
    }

    /** @var int[] instance ids in the order lockInstance() was called (tests read it) */
    public $locked = array();

    public function lockInstance( $instanceId )
    {
        $this->locked[] = (int) $instanceId;
    }

    /** Rolls the stored rows back when $work throws, like the database. D:add-workflow-mail-approval-links/9 */
    public function transaction( callable $work )
    {
        $saved = array();
        foreach ( array( 'instances', 'history', 'timers', 'votes', 'reviewers', 'mailLinks', 'callbacks', 'nextInstance', 'nextHistory' ) as $name )
            $saved[$name] = is_array( $this->$name ) ? array_map( static function ( $v ) { return is_object( $v ) ? clone $v : $v; }, $this->$name ) : $this->$name;
        try
        {
            return $work();
        }
        catch ( Throwable $e )
        {
            foreach ( $saved as $name => $value )
                $this->$name = $value;
            throw $e;
        }
    }

    public function saveDriftState( expWorkflowInstance $instance )
    {
        if ( isset( $this->instances[$instance->id] ) )
            $this->instances[$instance->id]->driftState = $instance->driftState;
    }

    public function appendHistory( expWorkflowHistoryEntry $entry )
    {
        $copy = clone $entry;
        $copy->id = $this->nextHistory++;
        $this->history[$copy->id] = $copy;
        $entry->id = $copy->id;
        return clone $copy;
    }

    public function history( $instanceId )
    {
        $out = array();
        foreach ( $this->history as $e )
        {
            if ( $e->instanceId == $instanceId )
                $out[] = clone $e;
        }
        return $out;
    }

    /** Test seed for expwf_timer rows. @return int row id */
    public function addTimer( $instanceId, $transition, $state = 'pending', $due = 0, $kind = 'fire' )
    {
        $id = count( $this->timers ) + 1;
        $this->timers[$id] = array( 'id' => $id, 'instance_id' => (int) $instanceId, 'transition' => $transition,
                                    'due' => (int) $due, 'job_uuid' => '', 'state' => $state, 'kind' => $kind );
        return $id;
    }

    public function timerRow( $rowId )
    {
        return $this->timers[(int) $rowId] ?? null;
    }

    public function setTimerState( $rowId, $state )
    {
        if ( isset( $this->timers[(int) $rowId] ) )
            $this->timers[(int) $rowId]['state'] = $state;
    }

    public function detachTimerJob( $rowId )
    {
        if ( isset( $this->timers[(int) $rowId] ) )
            $this->timers[(int) $rowId]['job_uuid'] = '';
    }

    public function fireTimerDue( $instanceId, $transition )
    {
        $due = null;
        foreach ( $this->timers as $t )
        {
            if ( $t['instance_id'] === (int) $instanceId && $t['transition'] === $transition && $t['kind'] === 'fire' )
                $due = $t['due'];
        }
        return $due;
    }

    public function pendingTimer( $instanceId, $transition )
    {
        foreach ( $this->timers as $t )
        {
            if ( $t['instance_id'] === (int) $instanceId && $t['transition'] === $transition && $t['state'] === 'pending' )
                return true;
        }
        return false;
    }

    public function pendingTimers( $dueBefore = null )
    {
        $out = array();
        foreach ( $this->timers as $t )
        {
            if ( $t['state'] === 'pending' && ( $dueBefore === null || $t['due'] < $dueBefore ) )
                $out[] = $t;
        }
        return $out;
    }

    public function waitingInstances()
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->isRunning() && $i->waitJob !== '' )
                $out[] = clone $i;
        }
        return $out;
    }

    public function runningDefinitionIds()
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->isRunning() )
                $out[(int) $i->definitionId] = (int) $i->definitionId;
        }
        return array_values( $out );
    }

    public function runningInStages( array $stagesByDefinition, $afterId, $limit )
    {
        $out = array();
        foreach ( $this->instances as $i )
        {
            if ( $i->isRunning() && (int) $i->id > (int) $afterId && isset( $stagesByDefinition[(int) $i->definitionId] )
                && in_array( $i->stage, $stagesByDefinition[(int) $i->definitionId], true ) )
                $out[(int) $i->id] = clone $i;
        }
        ksort( $out );
        return array_slice( array_values( $out ), 0, max( 1, (int) $limit ) );
    }

    public function insertTimer( $instanceId, $transition, $due, $kind )
    {
        return $this->addTimer( $instanceId, $transition, 'pending', $due, $kind );
    }

    public function setTimerJob( $rowId, $jobUuid )
    {
        if ( isset( $this->timers[(int) $rowId] ) )
            $this->timers[(int) $rowId]['job_uuid'] = (string) $jobUuid;
    }

    public function saveVote( $instanceId, $stage, $transition, $userId, $note, $created )
    {
        $this->votes[(int) $instanceId . ':' . $stage . ':' . (int) $userId] = array( 'transition' => (string) $transition,
            'note' => (string) $note, 'created' => (int) $created );
    }

    public function countVotes( $instanceId, $stage, $transition )
    {
        $n = 0;
        foreach ( $this->votes as $key => $v )
        {
            if ( strpos( $key, (int) $instanceId . ':' . $stage . ':' ) === 0 && $v['transition'] === $transition )
                $n++;
        }
        return $n;
    }

    public function voteOf( $instanceId, $stage, $userId )
    {
        $key = (int) $instanceId . ':' . $stage . ':' . (int) $userId;
        return isset( $this->votes[$key] ) ? $this->votes[$key]['transition'] : '';
    }

    public function deleteVotes( $instanceId, $stage )
    {
        foreach ( array_keys( $this->votes ) as $key )
        {
            if ( strpos( $key, (int) $instanceId . ':' . $stage . ':' ) === 0 )
                unset( $this->votes[$key] );
        }
    }

    public function saveReviewers( $instanceId, $stage, array $userIds )
    {
        $this->reviewers[(int) $instanceId . ':' . $stage] = array_values( array_map( 'intval', $userIds ) );
    }

    public function reviewers( $instanceId, $stage )
    {
        return $this->reviewers[(int) $instanceId . ':' . $stage] ?? array();
    }

    public function claimMailLink( $instanceId, $entered, $userId, $transition, $now, $historyId = 0 )
    {
        $key = (int) $instanceId . ':' . (int) $entered . ':' . (int) $userId;
        if ( isset( $this->mailLinks[$key] ) )
            return false;
        $this->mailLinks[$key] = array( 'transition' => (string) $transition, 'history_id' => (int) $historyId, 'created' => (int) $now );
        return true;
    }

    public function claimCallback( $instanceId, $transition, $entered, $requestId, $now )
    {
        $key = (int) $instanceId . ':' . (string) $transition . ':' . (int) $entered;
        if ( isset( $this->callbacks[$key] ) )
            return false;
        $this->callbacks[$key] = array( 'request_id' => (string) $requestId, 'created' => (int) $now );
        return true;
    }
}
