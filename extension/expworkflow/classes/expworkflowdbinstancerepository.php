<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Database repository (expwf_instance, expwf_history). Behaves like expWorkflowArrayInstanceRepository.
 * D:add-workflow-runtime/1
 */
class expWorkflowDbInstanceRepository implements expWorkflowInstanceRepository
{
    /** @var eZDBInterface */
    protected $db;

    /** @var int seconds insert() waits for the start lock of its version (MySQL) */
    public $startLockTimeout = 10;

    public function __construct( $db = null )
    {
        $this->db = $db ?: eZDB::instance();
    }

    public function load( $id )
    {
        return $this->one( 'id = ' . (int) $id );
    }

    public function loadByUuid( $uuid )
    {
        return $this->one( "uuid = '" . $this->db->escapeString( $uuid ) . "'" );
    }

    public function runningForVersion( $objectId, $version )
    {
        return $this->one( $this->versionWhere( $objectId, $version, 'running' ) . ' ORDER BY id ASC' );
    }

    public function runningForOperation( $objectId, $operation )
    {
        return $this->one( 'object_id = ' . (int) $objectId . " AND operation = '" . $this->db->escapeString( (string) $operation )
            . "' AND status = 'running' ORDER BY id ASC" );
    }

    public function runningForDefinitions( array $definitionIds )
    {
        $ids = array_map( 'intval', $definitionIds );
        if ( !$ids )
            return array();
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_instance WHERE definition_id IN ( ' . implode( ', ', $ids )
            . " ) AND status = 'running' ORDER BY id ASC" );
        $out = array();
        foreach ( $rows ?: array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function runningForObject( $objectId )
    {
        return $this->one( 'object_id = ' . (int) $objectId . " AND status = 'running' ORDER BY entered DESC, id DESC" );
    }

    public function allRunningForObject( $objectId )
    {
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_instance WHERE object_id = ' . (int) $objectId . " AND status = 'running' ORDER BY id ASC" );
        $out = array();
        foreach ( $rows ?: array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function childrenOf( $parentId, $parentEntered )
    {
        // Uses the index expwf_instance_parent( parent_id, parent_entered ). D:add-workflow-translation-join/5
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_instance WHERE parent_id = ' . (int) $parentId
            . ' AND parent_entered = ' . (int) $parentEntered . ' ORDER BY id ASC' );
        $out = array();
        foreach ( $rows ?: array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function joinCandidates( $limit )
    {
        // One statement; the children are found by expwf_instance_parent. D:add-workflow-translation-join/5
        $rows = $this->db->arrayQuery( "SELECT * FROM expwf_instance p WHERE p.status = 'running' AND EXISTS ( SELECT 1 FROM expwf_instance c"
            . " WHERE c.parent_id = p.id AND c.parent_entered = p.entered AND c.status = 'finished' ) ORDER BY p.id ASC",
            array( 'limit' => max( 1, (int) $limit ) ) );
        $out = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function runningForEditVersion( $objectId, $version )
    {
        return (int) $version > 0 ? $this->one( 'object_id = ' . (int) $objectId . ' AND edit_version = ' . (int) $version . " AND operation = 'publish' AND status = 'running' ORDER BY id ASC" ) : null;
    }

    // Untested against a database (no test account). The kind marks the row, the note names the version. D:add-workflow-review-options/6
    public function supersededVersion( $objectId, $version )
    {
        $note = $this->db->escapeString( 'reviewer_edit v' . (int) $version . '→' );
        $rows = $this->db->arrayQuery( "SELECT h.id FROM expwf_history h INNER JOIN expwf_instance i ON i.id = h.instance_id WHERE i.operation = 'publish' AND i.object_id = "
            . (int) $objectId . " AND h.kind = 'rebase' AND h.note LIKE '" . $note . "%'", array( 'limit' => 1 ) );
        return (bool) $rows;
    }

    public function newestFinishedForVersion( $objectId, $version )
    {
        return $this->one( $this->versionWhere( $objectId, $version, 'finished' ) . ' ORDER BY id DESC' );
    }

    public function endedForObject( $objectId, $limit )
    {
        if ( (int) $limit < 1 )
            return array();
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_instance WHERE object_id = ' . (int) $objectId
            . " AND status IN ( 'finished', 'cancelled' ) ORDER BY modified DESC, id DESC", array( 'limit' => (int) $limit ) );
        $out = array();
        foreach ( $rows ?: array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    /** @return string name of the MySQL lock that serialises starts of one content version */
    public static function startLockName( $objectId, $version )
    {
        return 'expwf_start_' . (int) $objectId . '_' . (int) $version;
    }

    public function insert( expWorkflowInstance $instance )
    {
        // Insert and race check under one named lock per version: a rival always sees the committed row before any
        // stage effect runs. D:fix-workflow-runtime-robustness/11
        $lock = $instance->status === 'running' && expWorkflowSchema::engineOf( $this->db ) === 'mysql'
            ? self::startLockName( $instance->objectId, $instance->version ) : '';
        if ( $lock !== '' )
        {
            $got = $this->db->arrayQuery( "SELECT GET_LOCK( '" . $lock . "', " . max( 0, (int) $this->startLockTimeout ) . ' ) AS l' );
            if ( !$got || (int) $got[0]['l'] !== 1 )
                throw new RuntimeException( "expwf_instance: the start lock $lock was not granted" );
        }
        try
        {
            return $this->insertChecked( $instance );
        }
        finally
        {
            if ( $lock !== '' )
                $this->db->arrayQuery( "SELECT RELEASE_LOCK( '" . $lock . "' )" );
        }
    }

    protected function insertChecked( expWorkflowInstance $instance )
    {
        $row = $instance->toRow();
        $cols = array();
        $vals = array();
        foreach ( $row as $col => $value )
        {
            $cols[] = $col;
            $vals[] = is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'";
        }
        $this->run( 'INSERT INTO expwf_instance (' . implode( ', ', $cols ) . ') VALUES (' . implode( ', ', $vals ) . ')' );
        $id = (int) $this->db->lastSerialID( 'expwf_instance', 'id' );
        $instance->id = $id;

        // Autocommit on purpose: our row is committed before we look, so of two concurrent inserts at least one
        // sees the other; the lowest id stays running, every other one cancels itself. D:add-workflow-runtime/13
        if ( $instance->status === 'running' )
        {
            $rows = $this->db->arrayQuery( 'SELECT id FROM expwf_instance WHERE ' . $this->rivalWhere( $instance ) . ' ORDER BY id ASC LIMIT 1' );
            if ( $rows && (int) $rows[0]['id'] !== $id )
            {
                $this->run( "UPDATE expwf_instance SET status = 'cancelled' WHERE id = " . $id );
                $instance->status = 'cancelled';
            }
            elseif ( $rows )
            {
                // Ids are allocated at INSERT, not at commit: a higher id may have committed first and seen no
                // lower rival, so the lowest one also cancels every higher running row of the version.
                $this->run( "UPDATE expwf_instance SET status = 'cancelled' WHERE " . $this->rivalWhere( $instance ) . ' AND id > ' . $id );
            }
        }
        return $this->load( $id );
    }

    public function compareAndSet( expWorkflowInstance $instance, $toStage, $token, $now = null, $newStatus = '', $keepEntered = false )
    {
        $now = $now === null ? time() : (int) $now;
        $modified = max( $now, (int) $instance->modified + 1 );
        $set = "stage = '" . $this->db->escapeString( $toStage ) . "', entered = " . ( $keepEntered ? 'entered' : $now )
            . ', modified = ' . $modified . ", fire_token = '" . $this->db->escapeString( $token ) . "'";
        if ( !$keepEntered )
            $set .= ", drift_state = ''"; // D:add-workflow-runtime/8
        if ( $newStatus !== '' )
            $set .= ", status = '" . $this->db->escapeString( $newStatus ) . "'";
        // The token read-back tells which of several writers to the same target won. D:add-workflow-runtime/3
        $this->run( 'UPDATE expwf_instance SET ' . $set . ' WHERE id = ' . (int) $instance->id
            . " AND stage = '" . $this->db->escapeString( $instance->stage ) . "' AND modified = " . (int) $instance->modified
            . " AND status = 'running'" );
        $stored = $this->load( $instance->id );
        if ( !$stored || $stored->fireToken !== (string) $token || $stored->modified !== $modified )
            return false;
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
        if ( !in_array( $status, array( 'finished', 'cancelled' ), true ) )
            return false;
        $modified = max( time(), (int) $instance->modified + 1 );
        $this->run( "UPDATE expwf_instance SET status = '" . $status . "', modified = " . $modified
            . ' WHERE id = ' . (int) $instance->id . ' AND modified = ' . (int) $instance->modified . " AND status = 'running'" );
        $stored = $this->load( $instance->id );
        if ( !$stored || $stored->status !== $status || $stored->modified !== $modified )
            return false;
        $instance->status = $status;
        $instance->modified = $modified;
        return true;
    }

    public function save( expWorkflowInstance $instance )
    {
        $row = $instance->toRow();
        $set = array();
        foreach ( array( 'process_id', 'collab_id', 'wait_job', 'drift_state', 'definition_id', 'obj_version', 'language_code', 'votes_reset', 'edit_version' ) as $col )
            $set[] = $col . ' = ' . ( is_int( $row[$col] ) ? $row[$col] : "'" . $this->db->escapeString( $row[$col] ) . "'" );
        $this->run( 'UPDATE expwf_instance SET ' . implode( ', ', $set ) . ' WHERE id = ' . (int) $instance->id );
    }

    public function saveFields( expWorkflowInstance $instance, array $fields )
    {
        $row = $instance->toRow();
        $set = array();
        foreach ( $fields as $f )
        {
            if ( !isset( expWorkflowInstance::SAVED_FIELDS[$f] ) )
                throw new InvalidArgumentException( "saveFields(): '$f' is not a saved field" );
            $col = expWorkflowInstance::SAVED_FIELDS[$f];
            $set[] = $col . ' = ' . ( is_int( $row[$col] ) ? $row[$col] : "'" . $this->db->escapeString( $row[$col] ) . "'" );
        }
        if ( $set )
            $this->run( 'UPDATE expwf_instance SET ' . implode( ', ', $set ) . ' WHERE id = ' . (int) $instance->id );
    }

    public function clearWaitJob( $instanceId, $jobUuid )
    {
        if ( (string) $jobUuid === '' )
            return false;
        $before = $this->load( $instanceId );
        if ( !$before || $before->waitJob !== (string) $jobUuid )
            return false;
        $this->run( "UPDATE expwf_instance SET wait_job = '' WHERE id = " . (int) $instanceId
            . " AND wait_job = '" . $this->db->escapeString( (string) $jobUuid ) . "'" );
        $after = $this->load( $instanceId );
        return $after !== null && $after->waitJob === '';
    }

    public function clearEditVersion( $instanceId, $version )
    {
        if ( (int) $version <= 0 )
            return false;
        $before = $this->load( $instanceId );
        if ( !$before || (int) $before->editVersion !== (int) $version )
            return false;
        $this->run( 'UPDATE expwf_instance SET edit_version = 0 WHERE id = ' . (int) $instanceId . ' AND edit_version = ' . (int) $version );
        $after = $this->load( $instanceId );
        return $after !== null && (int) $after->editVersion === 0;
    }

    public function lockInstance( $instanceId )
    {
        // SQLite has no FOR UPDATE and serialises writers itself. D:fix-workflow-runtime-robustness/12
        if ( expWorkflowSchema::engineOf( $this->db ) !== 'mysql' )
            return;
        if ( $this->db->arrayQuery( 'SELECT id FROM expwf_instance WHERE id = ' . (int) $instanceId . ' FOR UPDATE' ) === false )
            throw new RuntimeException( 'expwf_instance statement failed: ' . $this->db->errorMessage() );
    }

    public function transaction( callable $work )
    {
        $this->db->begin();
        try
        {
            $result = $work();
        }
        catch ( Throwable $e )
        {
            $this->db->rollback();
            throw $e;
        }
        $this->db->commit();
        return $result;
    }

    public function saveDriftState( expWorkflowInstance $instance )
    {
        $this->run( "UPDATE expwf_instance SET drift_state = '" . $this->db->escapeString( $instance->driftState )
            . "' WHERE id = " . (int) $instance->id );
    }

    public function appendHistory( expWorkflowHistoryEntry $entry )
    {
        $row = $entry->toRow();
        $vals = array();
        foreach ( $row as $value )
            $vals[] = is_int( $value ) ? $value : "'" . $this->db->escapeString( $value ) . "'";
        $this->run( 'INSERT INTO expwf_history (' . implode( ', ', array_keys( $row ) ) . ') VALUES (' . implode( ', ', $vals ) . ')' );
        $entry->id = (int) $this->db->lastSerialID( 'expwf_history', 'id' );
        $out = clone $entry;
        return $out;
    }

    public function history( $instanceId )
    {
        $out = array();
        foreach ( $this->db->arrayQuery( 'SELECT * FROM expwf_history WHERE instance_id = ' . (int) $instanceId . ' ORDER BY id ASC' ) as $row )
            $out[] = expWorkflowHistoryEntry::fromRow( $row );
        return $out;
    }

    public function pendingTimer( $instanceId, $transition )
    {
        $rows = $this->db->arrayQuery( 'SELECT id FROM expwf_timer WHERE instance_id = ' . (int) $instanceId
            . " AND transition = '" . $this->db->escapeString( $transition ) . "' AND state = 'pending' LIMIT 1" );
        return !empty( $rows );
    }

    public function timerRow( $rowId )
    {
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_timer WHERE id = ' . (int) $rowId . ' LIMIT 1' );
        return $rows ? $rows[0] : null;
    }

    public function setTimerState( $rowId, $state )
    {
        $this->run( "UPDATE expwf_timer SET state = '" . $this->db->escapeString( $state ) . "' WHERE id = " . (int) $rowId );
    }

    public function detachTimerJob( $rowId )
    {
        $this->run( "UPDATE expwf_timer SET job_uuid = '' WHERE id = " . (int) $rowId );
    }

    public function fireTimerDue( $instanceId, $transition )
    {
        $rows = $this->db->arrayQuery( 'SELECT due FROM expwf_timer WHERE instance_id = ' . (int) $instanceId
            . " AND transition = '" . $this->db->escapeString( $transition ) . "' AND kind = 'fire' ORDER BY id DESC",
            array( 'offset' => 0, 'limit' => 1 ) );
        return $rows ? (int) $rows[0]['due'] : null;
    }

    // Untested against a database (no test account); the statements mirror the neighbours above.
    public function pendingTimers( $dueBefore = null )
    {
        $rows = $this->db->arrayQuery( "SELECT * FROM expwf_timer WHERE state = 'pending'"
            . ( $dueBefore === null ? '' : ' AND due < ' . (int) $dueBefore ) . ' ORDER BY id ASC' );
        return is_array( $rows ) ? $rows : array();
    }

    public function waitingInstances()
    {
        $out = array();
        $rows = $this->db->arrayQuery( "SELECT * FROM expwf_instance WHERE status = 'running' AND wait_job <> '' ORDER BY id ASC" );
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function runningDefinitionIds()
    {
        $rows = $this->db->arrayQuery( "SELECT DISTINCT definition_id FROM expwf_instance WHERE status = 'running'" );
        $out = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $out[] = (int) $row['definition_id'];
        return $out;
    }

    public function runningInStages( array $stagesByDefinition, $afterId, $limit )
    {
        $clauses = array();
        foreach ( $stagesByDefinition as $definitionId => $stages )
        {
            $quoted = array();
            foreach ( $stages as $stage )
                $quoted[] = "'" . $this->db->escapeString( (string) $stage ) . "'";
            if ( $quoted !== array() )
                $clauses[] = '( definition_id = ' . (int) $definitionId . ' AND stage IN ( ' . implode( ', ', $quoted ) . ' ) )';
        }
        if ( $clauses === array() )
            return array();
        $rows = $this->db->arrayQuery( "SELECT * FROM expwf_instance WHERE status = 'running' AND id > " . (int) $afterId
            . ' AND ( ' . implode( ' OR ', $clauses ) . ' ) ORDER BY id ASC', array( 'limit' => max( 1, (int) $limit ) ) );
        $out = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
            $out[] = expWorkflowInstance::fromRow( $row );
        return $out;
    }

    public function insertTimer( $instanceId, $transition, $due, $kind )
    {
        $this->run( 'INSERT INTO expwf_timer ( instance_id, transition, due, job_uuid, state, kind ) VALUES ( ' . (int) $instanceId
            . ", '" . $this->db->escapeString( $transition ) . "', " . (int) $due . ", '', 'pending', '" . $this->db->escapeString( $kind ) . "' )" );
        return (int) $this->db->lastSerialID( 'expwf_timer', 'id' );
    }

    public function setTimerJob( $rowId, $jobUuid )
    {
        $this->run( "UPDATE expwf_timer SET job_uuid = '" . $this->db->escapeString( $jobUuid ) . "' WHERE id = " . (int) $rowId );
    }

    // Untested against a database (no test account); the statements mirror the neighbours above.
    public function saveVote( $instanceId, $stage, $transition, $userId, $note, $created )
    {
        $where = ' WHERE instance_id = ' . (int) $instanceId . " AND stage = '" . $this->db->escapeString( $stage ) . "' AND user_id = " . (int) $userId;
        $esc = $this->db->escapeString( $transition );
        $existing = $this->db->arrayQuery( 'SELECT id FROM expwf_vote' . $where . ' LIMIT 1' );
        if ( $existing )
        {
            $this->run( "UPDATE expwf_vote SET transition = '" . $esc . "', note = '" . $this->db->escapeString( $note )
                . "', created = " . (int) $created . $where );
            return;
        }
        $this->run( 'INSERT INTO expwf_vote ( instance_id, stage, transition, user_id, note, created ) VALUES ( ' . (int) $instanceId
            . ", '" . $this->db->escapeString( $stage ) . "', '" . $esc . "', " . (int) $userId . ", '" . $this->db->escapeString( $note ) . "', " . (int) $created . ' )' );
    }

    public function countVotes( $instanceId, $stage, $transition )
    {
        $rows = $this->db->arrayQuery( 'SELECT COUNT(*) AS n FROM expwf_vote WHERE instance_id = ' . (int) $instanceId
            . " AND stage = '" . $this->db->escapeString( $stage ) . "' AND transition = '" . $this->db->escapeString( $transition ) . "'" );
        return $rows ? (int) $rows[0]['n'] : 0;
    }

    public function voteOf( $instanceId, $stage, $userId )
    {
        $rows = $this->db->arrayQuery( 'SELECT transition FROM expwf_vote WHERE instance_id = ' . (int) $instanceId
            . " AND stage = '" . $this->db->escapeString( $stage ) . "' AND user_id = " . (int) $userId . ' LIMIT 1' );
        return $rows ? (string) $rows[0]['transition'] : '';
    }

    public function deleteVotes( $instanceId, $stage )
    {
        $this->run( 'DELETE FROM expwf_vote WHERE instance_id = ' . (int) $instanceId . " AND stage = '" . $this->db->escapeString( $stage ) . "'" );
    }

    // Untested against a database (no test account); the statements mirror the neighbours above.
    public function saveReviewers( $instanceId, $stage, array $userIds )
    {
        $key = ' WHERE instance_id = ' . (int) $instanceId . " AND stage = '" . $this->db->escapeString( $stage ) . "'";
        $this->run( 'DELETE FROM expwf_reviewer' . $key );
        foreach ( $userIds as $userId )
        {
            $this->run( 'INSERT INTO expwf_reviewer ( instance_id, stage, user_id ) VALUES ( ' . (int) $instanceId
                . ", '" . $this->db->escapeString( $stage ) . "', " . (int) $userId . ' )' );
        }
    }

    public function reviewers( $instanceId, $stage )
    {
        $rows = $this->db->arrayQuery( 'SELECT user_id FROM expwf_reviewer WHERE instance_id = ' . (int) $instanceId
            . " AND stage = '" . $this->db->escapeString( $stage ) . "' ORDER BY id" );
        return array_map( static function ( $r ) { return (int) $r['user_id']; }, (array) $rows );
    }

    /**
     * A failed statement invalidates the whole eZDB transaction, so a duplicate is never provoked as an error: the
     * insert skips it and the engine's row count tells. Concurrent claims wait on the unique index. On engines without
     * such an insert a duplicate fails the statement, and with it the decision. D:add-workflow-mail-approval-links/9
     */
    public function claimMailLink( $instanceId, $entered, $userId, $transition, $now, $historyId = 0 )
    {
        $values = ' ( instance_id, entered, user_id, transition, history_id, created ) VALUES ( ' . (int) $instanceId . ', ' . (int) $entered
            . ', ' . (int) $userId . ", '" . $this->db->escapeString( (string) $transition ) . "', " . (int) $historyId . ', ' . (int) $now . ' )';
        return $this->insertOnce( 'expwf_mail_link', $values, 'instance_id, entered, user_id' );
    }

    /** Same insert that skips duplicates as claimMailLink(), on the unique index `expwf_callback_once`. D:add-workflow-inbound-callbacks/7 */
    public function claimCallback( $instanceId, $transition, $entered, $requestId, $now )
    {
        $values = ' ( instance_id, transition, entered, request_id, created ) VALUES ( ' . (int) $instanceId . ", '"
            . $this->db->escapeString( (string) $transition ) . "', " . (int) $entered . ", '" . $this->db->escapeString( (string) $requestId ) . "', " . (int) $now . ' )';
        return $this->insertOnce( 'expwf_callback', $values, 'instance_id, transition, entered' );
    }

    /**
     * @param string $values ' ( columns ) VALUES ( … )'
     * @param string $conflict the columns of the table's unique index
     * @return bool true when this call inserted the row
     */
    protected function insertOnce( $table, $values, $conflict )
    {
        $engine = expWorkflowSchema::engineOf( $this->db );
        // A transaction of its own (nested in the engine's) keeps the count off the query cache and on the write server.
        $outermost = (int) $this->db->transactionCounter() === 0;
        $this->db->begin();
        try
        {
            if ( $engine === 'mysql' )
            {
                $this->run( 'INSERT IGNORE INTO ' . $table . $values );
                $rows = $this->db->arrayQuery( 'SELECT ROW_COUNT() AS n', array(), eZDBInterface::SERVER_MASTER );
                $claimed = $rows && (int) $rows[0]['n'] === 1;
            }
            elseif ( $engine === 'sqlite' )
            {
                $this->run( 'INSERT OR IGNORE INTO ' . $table . $values );
                $rows = $this->db->arrayQuery( 'SELECT changes() AS n' );
                $claimed = $rows && (int) $rows[0]['n'] === 1;
            }
            elseif ( $engine === 'postgresql' )
            {
                $rows = $this->db->arrayQuery( 'INSERT INTO ' . $table . $values
                    . ' ON CONFLICT ( ' . $conflict . ' ) DO NOTHING RETURNING id' );
                if ( $rows === false )
                    throw new RuntimeException( $table . ' statement failed: ' . $this->db->errorMessage() );
                $claimed = count( $rows ) === 1;
            }
            else
            {
                $this->run( 'INSERT INTO ' . $table . $values );
                $claimed = true;
            }
        }
        catch ( Throwable $e )
        {
            // Nested: the caller's transaction rolls everything back.
            if ( $outermost )
                $this->db->rollback();
            throw $e;
        }
        $this->db->commit();
        return $claimed;
    }

    protected function versionWhere( $objectId, $version, $status )
    {
        // Publish lookups see publish instances only; change gates use runningForOperation(). D:add-workflow-content-change-gates/3
        return "operation = 'publish' AND object_id = " . (int) $objectId . ' AND obj_version = ' . (int) $version . " AND status = '" . $status . "'";
    }

    /** The rows a running insert competes with: the publish ones of its version, or those of its operation on the object. */
    protected function rivalWhere( expWorkflowInstance $instance )
    {
        return $instance->operation === 'publish' ? $this->versionWhere( $instance->objectId, $instance->version, 'running' )
            : 'object_id = ' . (int) $instance->objectId . " AND operation = '" . $this->db->escapeString( $instance->operation ) . "' AND status = 'running'";
    }

    /** @return expWorkflowInstance|null */
    protected function one( $where )
    {
        $rows = $this->db->arrayQuery( 'SELECT * FROM expwf_instance WHERE ' . $where . ' LIMIT 1' );
        return $rows ? expWorkflowInstance::fromRow( $rows[0] ) : null;
    }

    protected function run( $sql )
    {
        if ( $this->db->query( $sql ) === false )
            throw new RuntimeException( 'expwf_instance statement failed: ' . $this->db->errorMessage() );
    }
}
