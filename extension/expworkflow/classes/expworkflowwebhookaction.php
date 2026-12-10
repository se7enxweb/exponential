<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * The `webhook` action: queues the delivery to a named hook or to every matching hook; sending is the job's business.
 * D:add-workflow-integrations/4
 */
class expWorkflowWebhookAction implements expWorkflowAction, expWorkflowOutwardAction, expWorkflowActionParameters
{
    /** @var expWorkflowHookSource|null */
    protected $hooks;

    /** @var expWorkflowHookDispatcher|null */
    protected $dispatcher;

    /** @var expWorkflowInstanceRepository|null */
    protected $repository;

    /** @var callable|null fn( expWorkflowInstance ): string, test seam for the definition identifier */
    protected $identifierOf;

    /** @var callable|null fn( expWorkflowInstance, expWorkflowHistoryEntry ): array, test seam for the snapshot */
    protected $snapshotOf;

    public function __construct( ?expWorkflowHookSource $hooks = null, ?expWorkflowHookDispatcher $dispatcher = null,
                                 ?expWorkflowInstanceRepository $repository = null, ?callable $identifierOf = null,
                                 ?callable $snapshotOf = null )
    {
        $this->identifierOf = $identifierOf;
        $this->snapshotOf = $snapshotOf;
        $this->hooks = $hooks;
        $this->dispatcher = $dispatcher;
        $this->repository = $repository;
    }

    public function validate( array $params, array $definition )
    {
        $hook = $params['hook'] ?? null;
        if ( $hook === null )
            return null;
        if ( !is_string( $hook ) || $hook === '' )
            return 'webhook_unknown_hook';
        $source = $this->hooks ?? new expWorkflowDbHookSource();
        return $source->fetchByName( $hook ) === null ? 'webhook_unknown_hook' : null;
    }

    /** Params `_history`: id of the entry of the triggering fire (planner); without it the newest entry. D:add-workflow-integrations/4 */
    public function run( expWorkflowInstance $instance, array $params )
    {
        $entry = $this->entry( $instance, $params );
        if ( $entry === null )
            return;
        $dispatcher = $this->dispatcher ?? new expWorkflowHookDispatcher( null, $this->hooks );
        $hook = isset( $params['hook'] ) && is_string( $params['hook'] ) ? $params['hook'] : null;
        $dispatcher->dispatch( $instance, $entry, $hook );
    }

    public function parameterFields()
    {
        return array(
            array( 'name' => 'hook', 'type' => 'radio', 'options' => '@hooks' ),
        );
    }

    public function isOutward()
    {
        return true;
    }

    /** @return string[] `hook:<id>` of the named hook (if enabled) or of every enabled matching hook. D:add-workflow-outward-action-safeguards/1 */
    public function recipients( expWorkflowInstance $instance, array $params )
    {
        $entry = $this->entry( $instance, $params );
        if ( $entry === null )
            return array();
        if ( ( $params['_preview']['definition'] ?? null ) instanceof expWorkflowDefinition && $this->identifierOf === null )
            $identifier = $params['_preview']['definition']->identifier();
        $source = $this->hooks ?? new expWorkflowDbHookSource();
        $name = isset( $params['hook'] ) && is_string( $params['hook'] ) ? $params['hook'] : '';
        if ( $name !== '' )
        {
            $hook = $source->fetchByName( $name );
            $selected = $hook !== null && $hook->enabled ? array( $hook ) : array();
        }
        else
            $selected = $source->enabledMatching( $identifier ?? $this->identifierOf( $instance ), $entry->transition, $entry->toStage );
        return array_map( function ( $hook ) { return 'hook:' . (int) $hook->id; }, $selected );
    }

    /** Test mode sends nothing: the gate records it, and a hook is never a mail. */
    public function deliver( expWorkflowInstance $instance, array $params, $recipient, expWorkflowDeliveryMode $mode )
    {
        if ( $mode->isTest() )
            return expWorkflowDeliveryResult::delivered();
        $hook = $this->hookOf( $recipient );
        unset( $params['_preview'] ); // only preview() may use the in-memory test-run entry
        $entry = $this->entry( $instance, $params );
        if ( $hook === null || $entry === null || !$hook->enabled )
            return expWorkflowDeliveryResult::failed( 'webhook recipient or history entry is gone or the hook is disabled' );
        $dispatcher = $this->dispatcher ?? new expWorkflowHookDispatcher( null, $this->hooks );
        if ( !$dispatcher->dispatch( $instance, $entry, $hook->name ) )
            return expWorkflowDeliveryResult::failed( 'webhook delivery was not queued' );
        return expWorkflowDeliveryResult::delivered();
    }

    /** @return array The request body the handler would send (`body`), the hook's `url` (scheme and host only) and `hook` name. */
    public function preview( expWorkflowInstance $instance, array $params, $recipient )
    {
        $hook = $this->hookOf( $recipient );
        $entry = $this->entry( $instance, $params );
        if ( $hook === null || $entry === null )
            return array();
        $preview = $params['_preview']['definition'] ?? null;
        if ( $preview instanceof expWorkflowDefinition && $this->snapshotOf === null )
            $snapshot = expWorkflowWebhookPayload::snapshot( $instance, $preview, 0, $entry );
        else
            $snapshot = $this->snapshotOf !== null ? call_user_func( $this->snapshotOf, $instance, $entry ) : $this->snapshot( $instance, $entry );
        $uuid = 'preview';
        $body = $hook->payloadTpl !== ''
            ? expWorkflowWebhookPayload::render( $hook->payloadTpl, $snapshot, $uuid )
            : expWorkflowWebhookPayload::body( $snapshot, $uuid );
        // Scheme and host only: userinfo, path and query of a hook URL may hold a secret.
        $parts = parse_url( $hook->url );
        $target = is_array( $parts ) && isset( $parts['host'] ) ? ( $parts['scheme'] ?? 'https' ) . '://' . $parts['host'] : '';
        return array( 'hook' => $hook->name, 'url' => $target, 'body' => $body );
    }

    public function sendsMail()
    {
        return false;
    }

    public function repeatSafe()
    {
        return true;
    }

    protected function entry( expWorkflowInstance $instance, array $params )
    {
        // Test run: in-memory entry, nothing is read from the database. D:add-workflow-outward-action-safeguards/9
        if ( isset( $params['_preview']['entry'] ) && $params['_preview']['entry'] instanceof expWorkflowHistoryEntry )
            return $params['_preview']['entry'];
        $repository = $this->repository ?? new expWorkflowDbInstanceRepository();
        $history = $repository->history( $instance->id );
        if ( !$history )
            return null;
        $entry = end( $history );
        $wanted = (int) ( $params['_history'] ?? 0 );
        foreach ( $history as $candidate )
        {
            if ( $wanted > 0 && (int) $candidate->id === $wanted )
                $entry = $candidate;
        }
        return $entry;
    }

    protected function hookOf( $recipient )
    {
        if ( !is_string( $recipient ) || strpos( $recipient, 'hook:' ) !== 0 )
            return null;
        return ( $this->hooks ?? new expWorkflowDbHookSource() )->fetchById( (int) substr( $recipient, 5 ) );
    }

    protected function definitionRow( expWorkflowInstance $instance )
    {
        $rows = eZDB::instance()->arrayQuery( 'SELECT identifier, def_version, body FROM expwf_definition WHERE id = ' . (int) $instance->definitionId );
        return $rows ? $rows[0] : null;
    }

    protected function identifierOf( expWorkflowInstance $instance )
    {
        if ( $this->identifierOf !== null )
            return (string) call_user_func( $this->identifierOf, $instance );
        $row = $this->definitionRow( $instance );
        return $row ? (string) $row['identifier'] : '';
    }

    protected function snapshot( expWorkflowInstance $instance, expWorkflowHistoryEntry $entry )
    {
        $row = $this->definitionRow( $instance );
        $definition = $row ? expWorkflowDefinition::fromJson( $row['body'] ) : null;
        if ( !$definition )
            return array();
        return expWorkflowWebhookPayload::snapshot( $instance, $definition, (int) $row['def_version'], $entry );
    }

    public function isJob()
    {
        return false;
    }

    public function label()
    {
        return 'Webhook';
    }
}
