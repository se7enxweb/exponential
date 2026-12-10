<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Read port of the migrator: which definitions of an identifier exist and which instances run on them.
 * Kernel-free; a database implementation is still to be written. D:add-workflow-runtime/10
 */
interface expWorkflowMigrationSource
{
    /** @return expWorkflowInstance[] running instances pinned to any version of the identifier */
    public function runningInstances( $identifier );

    /** @return int version of the definition row, 0 when unknown */
    public function definitionVersion( $definitionId );

    /** @return int|null id of the definition row of this version, null when there is none */
    public function definitionId( $identifier, $version );

    /** @return expWorkflowDefinition|null the definition body of the row, null when unknown. D:fix-workflow-runtime-robustness/2 */
    public function definitionById( $definitionId );

    /** @return string[] stage ids of this version (empty when it does not exist) */
    public function stageIds( $identifier, $version );

    /**
     * Locks the definition row for the rest of the caller's transaction, so expWorkflowDefinitionStore::deleteDraft()
     * cannot remove it under a move.
     *
     * @return bool false when the row is gone
     */
    public function lockDefinition( $definitionId );
}
