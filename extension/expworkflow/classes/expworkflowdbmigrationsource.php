<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Database implementation of the migrator's read port: definition rows of expwf_definition, instances from the
 * instance repository. D:add-workflow-runtime/10
 */
class expWorkflowDbMigrationSource implements expWorkflowMigrationSource
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var eZDBInterface */
    protected $db;

    public function __construct( expWorkflowInstanceRepository $repository, $db = null )
    {
        $this->repository = $repository;
        $this->db = $db ?: eZDB::instance();
    }

    public function runningInstances( $identifier )
    {
        $rows = $this->db->arrayQuery( "SELECT id FROM expwf_definition WHERE identifier = '" . $this->db->escapeString( $identifier ) . "'" );
        $ids = array();
        foreach ( $rows ?: array() as $row )
            $ids[] = (int) $row['id'];
        return $this->repository->runningForDefinitions( $ids );
    }

    public function definitionVersion( $definitionId )
    {
        $rows = $this->db->arrayQuery( 'SELECT def_version FROM expwf_definition WHERE id = ' . (int) $definitionId );
        return $rows ? (int) $rows[0]['def_version'] : 0;
    }

    public function definitionId( $identifier, $version )
    {
        $rows = $this->db->arrayQuery( "SELECT id FROM expwf_definition WHERE identifier = '" . $this->db->escapeString( $identifier )
            . "' AND def_version = " . (int) $version );
        return $rows ? (int) $rows[0]['id'] : null;
    }

    /** @return expWorkflowDefinition|null the definition of this version */
    public function definition( $identifier, $version )
    {
        $rows = $this->db->arrayQuery( "SELECT body FROM expwf_definition WHERE identifier = '" . $this->db->escapeString( $identifier )
            . "' AND def_version = " . (int) $version );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    public function definitionById( $definitionId )
    {
        $rows = $this->db->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $definitionId );
        return $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
    }

    public function lockDefinition( $definitionId )
    {
        // Same lock as deleteDraft(); SQLite has no FOR UPDATE and serialises writers itself.
        $lock = expWorkflowSchema::engineOf( $this->db ) === 'mysql' ? ' FOR UPDATE' : '';
        $rows = $this->db->arrayQuery( 'SELECT id FROM expwf_definition WHERE id = ' . (int) $definitionId . $lock );
        if ( $rows === false )
            throw new RuntimeException( 'expwf_definition statement failed: ' . $this->db->errorMessage() );
        return count( $rows ) > 0;
    }

    public function stageIds( $identifier, $version )
    {
        $rows = $this->db->arrayQuery( "SELECT body FROM expwf_definition WHERE identifier = '" . $this->db->escapeString( $identifier )
            . "' AND def_version = " . (int) $version );
        if ( !$rows )
            return array();
        $ids = array();
        foreach ( expWorkflowDefinition::fromJson( $rows[0]['body'] )->stages() as $stage )
            $ids[] = $stage['id'] ?? '';
        return $ids;
    }
}
