<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One row of expwf_instance as a plain object (kernel-free). Optional values are ''/0 like in the table.
 * D:add-workflow-runtime/1
 */
class expWorkflowInstance
{
    public $id = 0;
    public $uuid = '';
    public $definitionId = 0;
    public $objectId = 0;
    public $version = 0;
    public $language = '';
    public $stage = '';
    public $status = 'running';
    public $processId = 0;
    public $collabId = 0;
    public $waitJob = '';
    public $fireToken = '';
    public $driftState = '';
    public $votesReset = 0;
    public $editVersion = 0;
    /** The operation this instance gates; 'publish' unless a change gate started it. D:add-workflow-content-change-gates/3 */
    public $operation = 'publish';
    /** @var array kernel parameters of a change operation (stored as JSON in operation_args) */
    public $operationArgs = array();
    /** Instance of the parent round and its entered stamp; 0 = none. translation round link D:add-workflow-translation-join/3 */
    public $parentId = 0;
    public $parentEntered = 0;
    public $entered = 0;
    public $created = 0;
    public $modified = 0;

    /** Property => column of the values outside the stage machine (save(), saveFields()). */
    const SAVED_FIELDS = array(
        'processId' => 'process_id', 'collabId' => 'collab_id', 'waitJob' => 'wait_job', 'driftState' => 'drift_state',
        'definitionId' => 'definition_id', 'version' => 'obj_version', 'language' => 'language_code',
        'votesReset' => 'votes_reset', 'editVersion' => 'edit_version',
        'parentId' => 'parent_id', 'parentEntered' => 'parent_entered',
    );

    /** @return bool */
    public function isRunning()
    {
        return $this->status === 'running';
    }

    /** @return array column => value of expwf_instance (without id) */
    public function toRow()
    {
        return array(
            'uuid' => $this->uuid, 'definition_id' => (int) $this->definitionId, 'object_id' => (int) $this->objectId,
            'obj_version' => (int) $this->version, 'language_code' => $this->language, 'stage' => $this->stage,
            'status' => $this->status, 'process_id' => (int) $this->processId, 'collab_id' => (int) $this->collabId,
            'wait_job' => $this->waitJob, 'fire_token' => $this->fireToken, 'drift_state' => $this->driftState,
            'votes_reset' => (int) $this->votesReset, 'edit_version' => (int) $this->editVersion,
            'operation' => $this->operation, 'operation_args' => $this->operationArgs ? json_encode( $this->operationArgs ) : '',
            'parent_id' => (int) $this->parentId, 'parent_entered' => (int) $this->parentEntered,
            'entered' => (int) $this->entered, 'created' => (int) $this->created, 'modified' => (int) $this->modified,
        );
    }

    /** @return expWorkflowInstance */
    public static function fromRow( array $row )
    {
        $i = new self();
        $i->id = (int) $row['id'];
        $i->uuid = (string) $row['uuid'];
        $i->definitionId = (int) $row['definition_id'];
        $i->objectId = (int) $row['object_id'];
        $i->version = (int) $row['obj_version'];
        $i->language = (string) $row['language_code'];
        $i->stage = (string) $row['stage'];
        $i->status = (string) $row['status'];
        $i->processId = (int) $row['process_id'];
        $i->collabId = (int) $row['collab_id'];
        $i->waitJob = (string) $row['wait_job'];
        $i->fireToken = (string) $row['fire_token'];
        $i->driftState = (string) $row['drift_state'];
        $i->votesReset = isset( $row['votes_reset'] ) ? (int) $row['votes_reset'] : 0;
        $i->editVersion = isset( $row['edit_version'] ) ? (int) $row['edit_version'] : 0;
        $operation = (string) ( $row['operation'] ?? '' );
        $i->operation = $operation === '' ? 'publish' : $operation;
        // NULL or damaged JSON reads as no arguments, never as an error.
        $args = json_decode( (string) ( $row['operation_args'] ?? '' ), true );
        $i->operationArgs = is_array( $args ) ? $args : array();
        $i->parentId = isset( $row['parent_id'] ) ? (int) $row['parent_id'] : 0;
        $i->parentEntered = isset( $row['parent_entered'] ) ? (int) $row['parent_entered'] : 0;
        $i->entered = (int) $row['entered'];
        $i->created = (int) $row['created'];
        $i->modified = (int) $row['modified'];
        return $i;
    }
}
