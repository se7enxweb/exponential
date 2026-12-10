<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

/**
 * Read-only answer for other extensions: has the workflow approved this content version? Five states: none, running,
 * approved, closed, cancelled. The rule for approved mirrors expWorkflowEngine::isFinal(); change both together.
 * D:add-newsletter-workflow-approval/3
 */
class expWorkflowVersionApproval
{
    /** @var expWorkflowInstanceRepository */
    protected $repository;

    /** @var callable callable( int definitionId ): array( 'definition' => expWorkflowDefinition, ... ) or null */
    protected $definitionById;

    public function __construct( expWorkflowInstanceRepository $repository, callable $definitionById )
    {
        $this->repository = $repository;
        $this->definitionById = $definitionById;
    }

    /**
     * @return array state (none|running|approved|closed|cancelled), workflow, stage (names), instance (uuid); '' without instance
     */
    public function state( $objectId, $version )
    {
        $objectId = (int) $objectId;
        $version = (int) $version;

        $running = $this->repository->runningForVersion( $objectId, $version );
        if ( $running )
            return $this->answer( $running, true );

        $finished = $this->repository->newestFinishedForVersion( $objectId, $version );
        if ( $finished )
            return $this->answer( $finished, false );

        foreach ( $this->repository->endedForObject( $objectId, 50 ) as $ended )
        {
            if ( $ended->status === 'cancelled' && $ended->operation === 'publish' && $ended->version === $version )
                return $this->described( $ended, 'cancelled' );
        }
        return array( 'state' => 'none', 'workflow' => '', 'stage' => '', 'instance' => '' );
    }

    /** @return array state() on the database repository and the definition table; kernel only */
    public static function forVersion( $objectId, $version )
    {
        $db = eZDB::instance();
        $definitionById = static function ( $id ) use ( $db )
        {
            $r = $db->arrayQuery( 'SELECT identifier, def_version, body FROM expwf_definition WHERE id = ' . (int) $id );
            return $r ? array( 'identifier' => $r[0]['identifier'], 'version' => (int) $r[0]['def_version'], 'definition' => expWorkflowDefinition::fromJson( $r[0]['body'] ) ) : null;
        };
        return ( new self( new expWorkflowDbInstanceRepository(), $definitionById ) )->state( $objectId, $version );
    }

    /** @return array the answer for a running or finished instance */
    protected function answer( expWorkflowInstance $instance, $isRunning )
    {
        $found = call_user_func( $this->definitionById, $instance->definitionId );
        if ( !$found )
            // An unreadable definition holds the send: fail closed. D:add-newsletter-workflow-approval/3
            return array( 'state' => 'running', 'workflow' => '', 'stage' => '', 'instance' => (string) $instance->uuid );

        $definition = $found['definition'];
        $stage = $definition->stage( (string) $instance->stage );
        $kind = $stage['kind'] ?? null;
        $approved = $kind === 'published';
        if ( !$approved && !$isRunning && $kind === 'closed' )
        {
            $stages = array( (string) $instance->stage );
            foreach ( $this->repository->history( $instance->id ) as $entry )
                $stages[] = $entry->toStage;
            foreach ( $stages as $id )
            {
                $s = $definition->stage( $id );
                if ( ( $s['kind'] ?? null ) === 'published' )
                    $approved = true;
            }
        }
        return $this->described( $instance, $approved ? 'approved' : ( $isRunning ? 'running' : 'closed' ), $found );
    }

    /** @return array the answer with the names of the instance's definition and stage */
    protected function described( expWorkflowInstance $instance, $state, ?array $found = null )
    {
        $found = $found ?: call_user_func( $this->definitionById, $instance->definitionId );
        $definition = $found ? $found['definition'] : null;
        $stage = $definition ? $definition->stage( (string) $instance->stage ) : null;
        return array( 'state' => $state, 'workflow' => $definition ? (string) $definition->name() : '',
                      'stage' => (string) ( $stage['name'] ?? $instance->stage ), 'instance' => (string) $instance->uuid );
    }
}
