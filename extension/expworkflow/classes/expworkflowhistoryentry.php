<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * One row of expwf_history: a fired transition (or a note such as a migration) of an instance.
 * D:add-workflow-runtime/1
 */
class expWorkflowHistoryEntry
{
    public $id = 0;
    public $instanceId = 0;
    public $fromStage = '';
    public $toStage = '';
    public $transition = '';
    /** person, timer, job, system, migration ... */
    public $firedBy = '';
    public $userId = 0;
    public $note = '';
    public $jobUuid = '';
    public $created = 0;
    /** fire, vote or comment */
    public $kind = 'fire';

    /** @return array column => value of expwf_history (without id) */
    public function toRow()
    {
        return array(
            'instance_id' => (int) $this->instanceId, 'from_stage' => $this->fromStage, 'to_stage' => $this->toStage,
            'transition' => $this->transition, 'fired_by' => $this->firedBy, 'user_id' => (int) $this->userId,
            'note' => $this->note, 'job_uuid' => $this->jobUuid, 'created' => (int) $this->created,
            'kind' => $this->kind,
        );
    }

    /** @return expWorkflowHistoryEntry */
    public static function fromRow( array $row )
    {
        $e = new self();
        $e->id = (int) $row['id'];
        $e->instanceId = (int) $row['instance_id'];
        $e->fromStage = (string) $row['from_stage'];
        $e->toStage = (string) $row['to_stage'];
        $e->transition = (string) $row['transition'];
        $e->firedBy = (string) $row['fired_by'];
        $e->userId = (int) $row['user_id'];
        $e->note = (string) $row['note'];
        $e->jobUuid = (string) $row['job_uuid'];
        $e->created = (int) $row['created'];
        $e->kind = isset( $row['kind'] ) && $row['kind'] !== '' ? (string) $row['kind'] : 'fire';
        return $e;
    }
}
