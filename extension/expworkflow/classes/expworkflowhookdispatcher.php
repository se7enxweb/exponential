<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Queues one `expworkflow.webhook` job per hook and history entry. The key makes a second dispatch for the same entry
 * (action and subscription) a no-op. D:add-workflow-integrations/4
 */
class expWorkflowHookDispatcher
{
    const JOB_TYPE = 'expworkflow.webhook';

    /** @var expWorkflowQueue|null */
    protected $queue;

    /** @var expWorkflowHookSource|null */
    protected $hooks;

    /** @var callable|null expWorkflowInstance => definition identifier */
    protected $identifierOf;

    /** Without arguments queue, hooks and definition lookup come from expqueue and the database. */
    public function __construct( ?expWorkflowQueue $queue = null, ?expWorkflowHookSource $hooks = null, ?callable $identifierOf = null )
    {
        $this->queue = $queue;
        $this->hooks = $hooks;
        $this->identifierOf = $identifierOf;
    }

    /**
     * @param string|null $hookName One named hook (if it exists and is enabled), else every enabled matching hook.
     * @return string[] job uuids, hook id => uuid order of the hooks
     */
    public function dispatch( expWorkflowInstance $instance, expWorkflowHistoryEntry $entry, $hookName = null )
    {
        $hooks = $this->hooks ?? new expWorkflowDbHookSource();
        if ( $hookName !== null && $hookName !== '' )
        {
            $hook = $hooks->fetchByName( $hookName );
            $selected = $hook !== null && $hook->enabled ? array( $hook ) : array();
        }
        else
        {
            $identifier = $this->identifierOf !== null ? call_user_func( $this->identifierOf, $instance ) : $this->identifier( $instance );
            $selected = $hooks->enabledMatching( (string) $identifier, $entry->transition, $entry->toStage );
        }
        $queue = $this->queue ?? new expWorkflowExpQueue();
        $uuids = array();
        // Hook deliveries are outward: a bulk path enqueues them suppressed. D:add-workflow-outward-action-safeguards/6
        $bulk = $selected ? expWorkflowBulk::reason() : null;
        // The handler reads the event from the payload (it carries no database lookup of its own). D:add-workflow-integrations/4
        $snapshot = $selected ? $this->snapshot( $instance, $entry ) : array();
        foreach ( $selected as $hook )
        {
            $host = parse_url( $hook->url, PHP_URL_HOST );
            $uuids[] = $queue->enqueue( self::JOB_TYPE,
                array( 'instance' => $instance->uuid, 'history' => (int) $entry->id, 'hook' => (int) $hook->id )
                    + ( $snapshot ? array( 'snapshot' => $snapshot ) : array() )
                    + ( $bulk !== null ? array( 'suppressed' => $bulk ) : array() ),
                array( 'idempotency_key' => 'expwf:' . $instance->uuid . ':' . (int) $entry->id . ':hook:' . (int) $hook->id,
                       'resource' => 'webhook:' . ( is_string( $host ) && $host !== '' ? strtolower( $host ) : 'unknown' ) ) );
        }
        return $uuids;
    }

    /** @return array the webhook snapshot, empty when the definition row is gone or no database is at hand */
    protected function snapshot( expWorkflowInstance $instance, expWorkflowHistoryEntry $entry )
    {
        if ( $this->identifierOf !== null )
            return array();
        $rows = eZDB::instance()->arrayQuery( 'SELECT def_version, body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        $definition = $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        return $definition ? expWorkflowWebhookPayload::snapshot( $instance, $definition, (int) $rows[0]['def_version'], $entry ) : array();
    }

    protected function identifier( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        $definition = $rows ? expWorkflowDefinition::fromJson( $rows[0]['body'] ) : null;
        return $definition ? $definition->identifier() : '';
    }
}
