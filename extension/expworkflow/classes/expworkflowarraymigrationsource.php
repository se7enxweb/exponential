<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * In-memory migration source for unit tests: definitions are seeded, instances come from the array repository.
 * D:add-workflow-runtime/10
 */
class expWorkflowArrayMigrationSource implements expWorkflowMigrationSource
{
    /** @var expWorkflowArrayInstanceRepository */
    protected $repository;

    /** @var array[] id => array( identifier, version, stages ) */
    protected $definitions = array();

    public function __construct( expWorkflowArrayInstanceRepository $repository )
    {
        $this->repository = $repository;
    }

    public function addDefinition( $id, $identifier, $version, array $stageIds, ?expWorkflowDefinition $definition = null )
    {
        $this->definitions[(int) $id] = array( 'identifier' => $identifier, 'version' => (int) $version, 'stages' => $stageIds,
                                               'definition' => $definition );
    }

    public function definitionById( $definitionId )
    {
        return $this->definitions[(int) $definitionId]['definition'] ?? null;
    }

    public function runningInstances( $identifier )
    {
        $ids = array();
        foreach ( $this->definitions as $id => $d )
        {
            if ( $d['identifier'] === $identifier )
                $ids[] = $id;
        }
        return $this->repository->runningForDefinitions( $ids );
    }

    public function definitionVersion( $definitionId )
    {
        return $this->definitions[(int) $definitionId]['version'] ?? 0;
    }

    public function definitionId( $identifier, $version )
    {
        foreach ( $this->definitions as $id => $d )
        {
            if ( $d['identifier'] === $identifier && $d['version'] === (int) $version )
                return $id;
        }
        return null;
    }

    /** Stands for a concurrent deleteDraft() in tests. */
    public function removeDefinition( $id )
    {
        unset( $this->definitions[(int) $id] );
    }

    public function lockDefinition( $definitionId )
    {
        return isset( $this->definitions[(int) $definitionId] );
    }

    public function stageIds( $identifier, $version )
    {
        $id = $this->definitionId( $identifier, $version );
        return $id === null ? array() : $this->definitions[$id]['stages'];
    }
}
