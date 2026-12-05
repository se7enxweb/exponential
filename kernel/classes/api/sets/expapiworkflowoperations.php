<?php
/**
 * The set workflows (doc/eng-us/headless/workflows.md): the workflows of the installation with their events, the
 * triggers that start them, and the workflow processes with what each waits for; a waiting process can be cancelled
 * as the process list of the administration cancels it.
 *
 *   GET  /api/content/v1/workflows/definitions              workflowsList             workflows with their groups
 *   GET  /api/content/v1/workflows/definitions/{id}         workflowsGet              one workflow with its events and triggers
 *   GET  /api/content/v1/workflows/triggers                 workflowsTriggers         every trigger, in words
 *   GET  /api/content/v1/workflows/processes                workflowsProcesses        processes by status, with the overview
 *   GET  /api/content/v1/workflows/processes/{id}           workflowsProcess          one process
 *   POST /api/content/v1/workflows/processes/{id}/cancel    workflowsProcessesCancel  cancels a process
 *
 * Every answer is built by the code of the process list (Exponential\View\Kernel\Workflow\Processlist): the same
 * status words, the same overview, the same cancel (the version waiting goes back to a draft, the approval leaves the
 * inbox). Only for the policy workflow/* (triggers: trigger/*), never a public request. The settings of an event
 * (approvers, groups, the data_* columns) are never shown: they may name users and are the workflow editor's matter.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Exponential\View\Kernel\Workflow\Processlist;

class expApiWorkflowOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'workflows';
    }

    public function description()
    {
        return 'Workflows with their events and triggers, and the workflow processes with what each waits for; cancel a waiting process.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'eZWorkflow' ) && class_exists( 'eZWorkflowProcess' ) && class_exists( Processlist::class );
    }

    public function schemas()
    {
        $int = array( 'type' => 'integer' );
        $string = array( 'type' => 'string' );
        $bool = array( 'type' => 'boolean' );
        $time = array( 'type' => 'string', 'format' => 'date-time' );
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $list = function ( $name ) use ( $ref ) { return array( 'type' => 'array', 'items' => $ref( $name ) ); };
        return array(
            'WorkflowsGroup' => array( 'type' => 'object', 'required' => array( 'id', 'name' ), 'properties' => array( 'id' => $int, 'name' => $string ) ),
            'WorkflowsWorkflow' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'enabled', 'eventCount', 'groups', 'modified' ),
                                          'properties' => array( 'id' => $int, 'name' => $string, 'enabled' => $bool, 'eventCount' => $int,
                                                                 'groups' => $list( 'WorkflowsGroup' ), 'modified' => $time ) ),
            'WorkflowsList' => array( 'type' => 'object', 'required' => array( 'groups', 'items' ),
                                      'properties' => array( 'groups' => $list( 'WorkflowsGroup' ), 'items' => $list( 'WorkflowsWorkflow' ) ) ),
            'WorkflowsEvent' => array( 'type' => 'object', 'required' => array( 'id', 'position', 'type', 'typeName', 'description' ),
                                       'properties' => array( 'id' => $int, 'position' => $int,
                                                              'type' => array( 'type' => 'string', 'description' => 'The event type, e.g. event_ezapprove.' ),
                                                              'typeName' => $string, 'description' => $string ) ),
            'WorkflowsTrigger' => array( 'type' => 'object', 'required' => array( 'id', 'module', 'function', 'connect', 'name', 'label', 'workflowId', 'workflowName' ),
                                         'properties' => array( 'id' => $int, 'module' => $string, 'function' => $string,
                                                                'connect' => array( 'type' => 'string', 'enum' => array( 'before', 'after' ) ),
                                                                'name' => $string, 'label' => $string, 'workflowId' => $int,
                                                                'workflowName' => array( 'type' => array( 'string', 'null' ), 'description' => 'null: the workflow is gone.' ) ) ),
            'WorkflowsTriggers' => array( 'type' => 'object', 'required' => array( 'items' ), 'properties' => array( 'items' => $list( 'WorkflowsTrigger' ) ) ),
            'WorkflowsDetail' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'enabled', 'eventCount', 'groups', 'modified', 'events', 'triggers' ),
                                        'properties' => array( 'id' => $int, 'name' => $string, 'enabled' => $bool, 'eventCount' => $int, 'groups' => $list( 'WorkflowsGroup' ),
                                                               'modified' => $time, 'events' => $list( 'WorkflowsEvent' ), 'triggers' => $list( 'WorkflowsTrigger' ) ) ),
            'WorkflowsStatus' => array( 'type' => 'object', 'required' => array( 'key', 'code', 'name', 'label' ),
                                        'properties' => array( 'key' => array( 'type' => 'string', 'enum' => array( 'cron', 'person', 'parent', 'failed', 'running', 'ended' ) ),
                                                               'code' => $int, 'name' => $string, 'label' => $string ) ),
            'WorkflowsStep' => array( 'type' => 'object', 'required' => array( 'position', 'type', 'typeName', 'description', 'status' ),
                                      'properties' => array( 'position' => $int, 'type' => $string, 'typeName' => $string, 'description' => $string,
                                                             'status' => array( 'type' => 'string', 'description' => 'The event status name, empty when unknown.' ) ) ),
            'WorkflowsProcess' => array( 'type' => 'object',
                                         'required' => array( 'id', 'status', 'contentId', 'version', 'contentName', 'contentExists', 'userId', 'userName',
                                                              'workflowId', 'workflowName', 'step', 'created', 'modified', 'stuck', 'approvalItemId', 'waitingFor' ),
                                         'properties' => array(
                                             'id' => $int, 'status' => $ref( 'WorkflowsStatus' ),
                                             'contentId' => array( 'type' => array( 'integer', 'null' ) ), 'version' => array( 'type' => array( 'integer', 'null' ) ),
                                             'contentName' => array( 'type' => array( 'string', 'null' ), 'description' => 'null: the content is gone or the requester may not read it.' ),
                                             'contentExists' => $bool,
                                             'userId' => array( 'type' => array( 'integer', 'null' ) ), 'userName' => array( 'type' => array( 'string', 'null' ) ),
                                             'workflowId' => $int, 'workflowName' => $string, 'step' => $ref( 'WorkflowsStep' ),
                                             'created' => $time, 'modified' => $time,
                                             'stuck' => array( 'type' => 'boolean', 'description' => 'Not ended and idle for more than a day.' ),
                                             'approvalItemId' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The collaboration item of an approval it waits in.' ),
                                             'waitingFor' => $string ) ),
            'WorkflowsSummary' => array( 'type' => 'object', 'required' => array( 'total', 'waiting', 'cron', 'person', 'parent', 'stopped', 'failed', 'oldestWaiting', 'stuck' ),
                                         'properties' => array( 'total' => $int, 'waiting' => $int, 'cron' => $int, 'person' => $int, 'parent' => $int,
                                                                'stopped' => $int, 'failed' => $int,
                                                                'oldestWaiting' => array( 'type' => array( 'string', 'null' ), 'format' => 'date-time' ),
                                                                'stuck' => array( 'type' => 'boolean', 'description' => 'The oldest waiting process waits longer than a day.' ) ) ),
            'WorkflowsProcesses' => array( 'type' => 'object', 'required' => array( 'status', 'total', 'offset', 'limit', 'summary', 'items' ),
                                           'properties' => array( 'status' => $string, 'total' => $int, 'offset' => $int, 'limit' => $int,
                                                                  'summary' => $ref( 'WorkflowsSummary' ), 'items' => $list( 'WorkflowsProcess' ) ) ),
            'WorkflowsCancelled' => array( 'type' => 'object', 'required' => array( 'id', 'cancelled', 'versionToDraft', 'approvalClosed', 'message' ),
                                           'properties' => array( 'id' => $int, 'cancelled' => $bool,
                                                                  'versionToDraft' => array( 'type' => 'boolean', 'description' => 'The pending version is a draft again.' ),
                                                                  'approvalClosed' => array( 'type' => array( 'integer', 'null' ), 'description' => 'The collaboration item taken out of the inbox.' ),
                                                                  'message' => $string ) ),
        );
    }

    public function operations()
    {
        $id = array( 'type' => 'integer', 'minimum' => 1 );
        $byId = array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array( 'id' => $id ) );
        $common = array( 'policy' => array( 'workflow', '*' ), 'internal' => true );
        return array(
            array( 'id' => 'workflows.list', 'http' => array( 'GET', '/definitions' ), 'summary' => 'The workflows, by name, with their groups and how many events each has.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'groupId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Only the workflows of this group.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/WorkflowsList' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'listWorkflows' ) ) + $common,
            array( 'id' => 'workflows.get', 'http' => array( 'GET', '/definitions/{id}' ), 'summary' => 'One workflow with its events in order and the triggers that start it.',
                   'input' => $byId, 'output' => array( '$ref' => '#/components/schemas/WorkflowsDetail' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'get' ) ) + $common,
            array( 'id' => 'workflows.triggers', 'http' => array( 'GET', '/triggers' ), 'summary' => 'Every trigger: the operation, before or after it, in words, and the workflow it starts.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/WorkflowsTriggers' ), 'policy' => array( 'trigger', '*' ), 'internal' => true,
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'triggers' ) ),
            array( 'id' => 'workflows.processes', 'http' => array( 'GET', '/processes' ),
                   'summary' => 'The workflow processes of a status (waiting, stopped or all), oldest first, with the overview of the process list.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'status' => array( 'type' => 'string', 'enum' => array_keys( Processlist::statusFilters() ), 'default' => 'waiting' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/WorkflowsProcesses' ),
                   'problems' => array( 403 => array( 'forbidden' ) ), 'handler' => array( __CLASS__, 'processes' ) ) + $common,
            array( 'id' => 'workflows.process', 'http' => array( 'GET', '/processes/{id}' ), 'summary' => 'One workflow process and what it waits for.',
                   'input' => $byId, 'output' => array( '$ref' => '#/components/schemas/WorkflowsProcess' ),
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ) ), 'handler' => array( __CLASS__, 'process' ) ) + $common,
            array( 'id' => 'workflows.processes.cancel', 'kind' => 'mutation', 'http' => array( 'POST', '/processes/{id}/cancel' ),
                   'summary' => 'Cancels a process as the process list does: a pending version becomes a draft again, its approval leaves the inbox, nothing is published.',
                   'input' => $byId, 'output' => array( '$ref' => '#/components/schemas/WorkflowsCancelled' ), 'scope' => 'edit',
                   'problems' => array( 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_cancelled' ) ),
                   'handler' => array( __CLASS__, 'cancel' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ shapes (pure)

    /**
     * @param array $view a process as Processlist::processView() gives it
     * @param bool $canRead the requester may read the content (its name is shown only then)
     * @return array a WorkflowsProcess
     */
    public static function processShape( array $view, $canRead )
    {
        $object = $view['object'];
        $event = $view['current_event'];
        return array(
            'id' => (int)$view['id'],
            'status' => array( 'key' => (string)$view['status']['key'], 'code' => (int)$view['status']['code'],
                               'name' => (string)$view['status']['name'], 'label' => (string)$view['status']['label'] ),
            'contentId' => (int)$object['id'] > 0 ? (int)$object['id'] : null,
            'version' => (int)$object['version'] > 0 ? (int)$object['version'] : null,
            'contentName' => $object['exists'] && $canRead ? (string)$object['name'] : null,
            'contentExists' => (bool)$object['exists'],
            'userId' => (int)$view['user']['id'] > 0 ? (int)$view['user']['id'] : null,
            'userName' => (string)$view['user']['name'] !== '' ? (string)$view['user']['name'] : null,
            'workflowId' => (int)$view['workflow']['id'], 'workflowName' => (string)$view['workflow']['name'],
            'step' => array( 'position' => (int)$event['position'], 'type' => (string)$event['type'], 'typeName' => (string)$event['type_name'],
                             'description' => (string)$event['description'], 'status' => (string)$event['status']['name'] ),
            'created' => gmdate( 'c', (int)$view['created'] ), 'modified' => gmdate( 'c', (int)$view['modified'] ),
            'stuck' => (bool)$view['stuck'],
            'approvalItemId' => (int)$view['collaboration_id'] > 0 ? (int)$view['collaboration_id'] : null,
            'waitingFor' => (string)$view['waiting_for'],
        );
    }

    /**
     * @param array $summary Processlist::summary()
     * @return array a WorkflowsSummary
     */
    public static function summaryShape( array $summary )
    {
        $out = array();
        foreach ( array( 'total', 'waiting', 'cron', 'person', 'parent', 'stopped', 'failed' ) as $key )
            $out[$key] = (int)$summary[$key];
        $out['oldestWaiting'] = (int)$summary['oldest'] > 0 ? gmdate( 'c', (int)$summary['oldest'] ) : null;
        $out['stuck'] = (bool)$summary['stuck'];
        return $out;
    }

    /**
     * @param string $name pre_<function> or post_<function>
     * @return string before or after, as the process list reads a trigger
     */
    public static function connect( $name )
    {
        return strpos( (string)$name, 'post_' ) === 0 ? 'after' : 'before';
    }

    // ------------------------------------------------------------------ handlers

    public static function listWorkflows( array $input, expApiOperationCall $call )
    {
        $groups = array();
        foreach ( (array)eZWorkflowGroup::fetchList() as $group )
        {
            if ( $group instanceof eZWorkflowGroup )
                $groups[] = array( 'id' => (int)$group->attribute( 'id' ), 'name' => (string)$group->attribute( 'name' ) );
        }
        usort( $groups, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        $items = array();
        foreach ( (array)eZWorkflow::fetchList( 0, null ) as $workflow )
        {
            if ( !$workflow instanceof eZWorkflow )
                continue;
            $shape = self::workflowShape( $workflow );
            if ( isset( $input['groupId'] ) && !in_array( (int)$input['groupId'], array_column( $shape['groups'], 'id' ), true ) )
                continue;
            $shape['eventCount'] = (int)$workflow->attribute( 'event_count' );
            $items[] = $shape;
        }
        usort( $items, function ( $a, $b ) { return strcasecmp( $a['name'], $b['name'] ) ?: $a['id'] - $b['id']; } );
        return array( 'groups' => $groups, 'items' => $items );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        $workflow = eZWorkflow::fetch( (int)$input['id'] );
        if ( !$workflow instanceof eZWorkflow )
            throw new expApiProblem( 404, 'There is no workflow ' . (int)$input['id'] . '.' );
        $shape = self::workflowShape( $workflow );
        $events = array();
        foreach ( (array)$workflow->fetchEvents() as $event )
        {
            if ( !$event instanceof eZWorkflowEvent )
                continue;
            $type = $event->attribute( 'workflow_type' );
            $events[] = array( 'id' => (int)$event->attribute( 'id' ), 'position' => (int)$event->attribute( 'placement' ),
                               'type' => (string)$event->attribute( 'workflow_type_string' ),
                               'typeName' => is_object( $type ) ? (string)$type->attribute( 'name' ) : '',
                               'description' => (string)$event->attribute( 'description' ) );
        }
        usort( $events, function ( $a, $b ) { return $a['position'] - $b['position'] ?: $a['id'] - $b['id']; } );
        $shape['events'] = $events;
        $shape['eventCount'] = count( $events );
        $shape['triggers'] = self::triggerList( array( 'workflow_id' => (int)$input['id'] ) );
        return $shape;
    }

    public static function triggers( array $input, expApiOperationCall $call )
    {
        return array( 'items' => self::triggerList( array() ) );
    }

    public static function processes( array $input, expApiOperationCall $call )
    {
        $status = Processlist::statusFilter( isset( $input['status'] ) ? $input['status'] : null );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 25;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $db = eZDB::instance();
        $conds = Processlist::statusConditions( $status, $db->databaseName() );
        $list = eZWorkflowProcess::fetchList( $conds, true, $offset, $limit );
        $list = is_array( $list ) ? $list : array();
        $now = time();
        $ids = array();
        foreach ( $list as $process )
            $ids[] = (int)$process->attribute( 'id' );
        $approvals = Processlist::approvalItems( $ids );
        $items = array();
        foreach ( $list as $process )
        {
            if ( $process instanceof eZWorkflowProcess )
                $items[] = self::shapeOf( $process, $now, $approvals );
        }
        $counts = Processlist::statusCounts();
        return array( 'status' => $status, 'total' => (int)eZWorkflowProcess::count( eZWorkflowProcess::definition(), $conds ),
                      'offset' => $offset, 'limit' => $limit,
                      'summary' => self::summaryShape( Processlist::summary( $counts['by_status'], $counts['oldest_waiting'], $now ) ),
                      'items' => $items );
    }

    public static function process( array $input, expApiOperationCall $call )
    {
        $process = self::fetchProcess( $input['id'] );
        return self::shapeOf( $process, time(), Processlist::approvalItems( array( (int)$input['id'] ) ) );
    }

    public static function cancel( array $input, expApiOperationCall $call )
    {
        $process = self::fetchProcess( $input['id'] );
        $result = Processlist::cancelProcess( $process );
        if ( empty( $result['ok'] ) )
            throw new expApiProblem( 409, (string)$result['message'], 'not_cancelled' );
        return array( 'id' => (int)$input['id'], 'cancelled' => true, 'versionToDraft' => (bool)$result['version_to_draft'],
                      'approvalClosed' => (int)$result['approval_closed'] > 0 ? (int)$result['approval_closed'] : null,
                      'message' => (string)$result['message'] );
    }

    // ------------------------------------------------------------------ helpers

    protected static function workflowShape( eZWorkflow $workflow )
    {
        $groups = array();
        foreach ( (array)$workflow->attribute( 'ingroup_list' ) as $link )
        {
            if ( is_object( $link ) )
                $groups[] = array( 'id' => (int)$link->attribute( 'group_id' ), 'name' => (string)$link->attribute( 'group_name' ) );
        }
        return array( 'id' => (int)$workflow->attribute( 'id' ), 'name' => (string)$workflow->attribute( 'name' ),
                      'enabled' => (bool)$workflow->attribute( 'is_enabled' ), 'eventCount' => 0, 'groups' => $groups,
                      'modified' => gmdate( 'c', (int)$workflow->attribute( 'modified' ) ) );
    }

    protected static function triggerList( array $conditions )
    {
        $names = array();
        $items = array();
        foreach ( (array)eZTrigger::fetchList( $conditions ) as $trigger )
        {
            if ( !$trigger instanceof eZTrigger )
                continue;
            $workflowId = (int)$trigger->attribute( 'workflow_id' );
            if ( !array_key_exists( $workflowId, $names ) )
            {
                $workflow = eZWorkflow::fetch( $workflowId );
                $names[$workflowId] = $workflow instanceof eZWorkflow ? (string)$workflow->attribute( 'name' ) : null;
            }
            $module = (string)$trigger->attribute( 'module_name' );
            $function = (string)$trigger->attribute( 'function_name' );
            $name = (string)$trigger->attribute( 'name' );
            $items[] = array( 'id' => (int)$trigger->attribute( 'id' ), 'module' => $module, 'function' => $function,
                              'connect' => self::connect( $name ), 'name' => $name, 'label' => Processlist::triggerLabel( $module, $function, $name ),
                              'workflowId' => $workflowId, 'workflowName' => $names[$workflowId] );
        }
        usort( $items, function ( $a, $b ) { return strcmp( $a['module'] . '/' . $a['function'] . '/' . $a['name'], $b['module'] . '/' . $b['function'] . '/' . $b['name'] ) ?: $a['id'] - $b['id']; } );
        return $items;
    }

    protected static function shapeOf( eZWorkflowProcess $process, $now, array $approvals )
    {
        $view = Processlist::processView( $process, $now, $approvals );
        $canRead = false;
        if ( $view['object']['exists'] )
        {
            $object = eZContentObject::fetch( (int)$view['object']['id'] );
            $canRead = $object instanceof eZContentObject && $object->canRead();
        }
        return self::processShape( $view, $canRead );
    }

    /**
     * @return eZWorkflowProcess
     * @throws expApiProblem 404
     */
    protected static function fetchProcess( $id )
    {
        $process = eZWorkflowProcess::fetch( (int)$id );
        if ( !$process instanceof eZWorkflowProcess )
            throw new expApiProblem( 404, 'There is no workflow process ' . (int)$id . '; it may have finished in the meantime.' );
        return $process;
    }
}

?>
