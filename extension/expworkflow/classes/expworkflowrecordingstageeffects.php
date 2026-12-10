<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Fake for tests: records "<call>:<stage id>" in the order the engine made the calls. D:add-workflow-runtime/1
 */
class expWorkflowRecordingStageEffects implements expWorkflowStageEffects
{
    /** @var string[] */
    public $calls = array();

    /** @var array[] the context of every runActions() call */
    public $contexts = array();

    public function prepare( expWorkflowDefinition $definition )
    {
        $this->calls[] = 'prepare:' . $definition->identifier();
    }

    public function setState( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $this->record( 'setState', $stage );
    }

    public function openTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $this->record( 'openTask', $stage );
    }

    public function closeTask( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $this->record( 'closeTask', $stage );
    }

    /** Clears the wait job like the kernel effects, so tests see the order the engine depends on. */
    public function cancelTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $instance->waitJob = '';
        $this->record( 'cancelTimers', $stage );
    }

    public function scheduleTimers( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $this->record( 'scheduleTimers', $stage );
    }

    public function scheduleChecks( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage )
    {
        $this->record( 'scheduleChecks', $stage );
    }

    public function runActions( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, array $context = array() )
    {
        $this->contexts[] = $context;
        $this->record( 'runActions', $stage );
    }

    /** @var array[] event, stage id and context of every raiseEvent() call */
    public $events = array();

    public function raiseEvent( expWorkflowInstance $instance, expWorkflowDefinition $definition, array $stage, $event, array $context )
    {
        $this->events[] = array( 'event' => $event, 'stage' => $stage['id'] ?? '', 'context' => $context );
    }

    public function cancelJob( expWorkflowInstance $instance, $uuid )
    {
        $this->calls[] = 'cancelJob:' . $uuid;
    }

    /** Recorded as "childFinished:<child id>". D:add-workflow-translation-join/5 */
    public function childFinished( expWorkflowInstance $child )
    {
        $this->calls[] = 'childFinished:' . (int) $child->id;
    }

    /** Recorded as "versionToDraft:<version number>". */
    public function versionToDraft( expWorkflowInstance $instance )
    {
        $this->calls[] = 'versionToDraft:' . (int) $instance->version;
    }

    protected function record( $call, array $stage )
    {
        $this->calls[] = $call . ':' . ( $stage['id'] ?? '' );
    }
}
