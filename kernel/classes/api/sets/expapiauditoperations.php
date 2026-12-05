<?php
/**
 * The set audit (doc/eng-us/headless/analytics-and-audit.md): the audit log of the installation, read through the
 * contract with the same filters, channel limitation and privacy as the audit console.
 *
 *   GET /api/content/v1/audit/events          auditEvents   events, newest first, filtered and paged
 *   GET /api/content/v1/audit/events/{id}     auditEvent    one event
 *   GET /api/content/v1/audit/chains          auditChains   the hash chain state of each channel the requester may read
 *
 * For audit/read (its Channel limitation narrows the channels), never for a public request. Reading is itself
 * recorded (system.audit.read), as the console records it. Events are answered as the console shows them: after the
 * privacy rules of audit.ini applied when they were written (addresses truncated, secrets never recorded).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiAuditOperations implements expApiOperationProvider
{
    /** The filters of auditEvents, as the console's URL parameters. */
    const FILTERS = array( 'channel', 'name', 'user', 'login', 'object', 'target', 'result', 'severity', 'request', 'from', 'to', 'q' );

    public function set()
    {
        return 'audit';
    }

    public function description()
    {
        return 'The audit log: events filtered as in the console, one event, and the state of the hash chains.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expAuditConsole' ) && class_exists( 'expAuditQuery' );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        return array(
            'AuditEvent' => array( 'type' => 'object',
                                   'required' => array( 'id', 'time', 'name', 'label', 'channel', 'severity', 'login', 'userId', 'ip', 'objectType', 'objectId',
                                                        'targetType', 'targetId', 'result', 'reason', 'request', 'siteaccess' ),
                                   'properties' => array(
                                       'id' => $string, 'time' => array( 'type' => 'string', 'description' => 'ISO 8601 UTC with milliseconds.' ),
                                       'name' => $string, 'label' => $string, 'channel' => $string, 'severity' => $string,
                                       'login' => $string, 'userId' => array( 'type' => 'integer' ),
                                       'ip' => array( 'type' => 'string', 'description' => 'As recorded under the privacy rules (often truncated).' ),
                                       'objectType' => $string, 'objectId' => $string, 'targetType' => $string, 'targetId' => $string,
                                       'result' => $string, 'reason' => $string, 'request' => $string, 'siteaccess' => $string,
                                   ) ),
            'AuditEvents' => array( 'type' => 'object', 'required' => array( 'total', 'offset', 'limit', 'source', 'items' ),
                                    'properties' => array( 'total' => array( 'type' => array( 'integer', 'null' ) ), 'offset' => array( 'type' => 'integer' ),
                                                           'limit' => array( 'type' => 'integer' ),
                                                           'source' => array( 'type' => 'string', 'enum' => array( 'index', 'files' ) ),
                                                           'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AuditEvent' ) ) ) ),
            'AuditChain' => array( 'type' => 'object', 'required' => array( 'channel', 'result', 'files', 'firstBreak', 'verifiedAt', 'partial' ),
                                   'properties' => array( 'channel' => $string,
                                                          'result' => array( 'type' => 'string', 'description' => 'ok, broken or unchecked (from the last exp:audit verify).' ),
                                                          'files' => array( 'type' => 'integer' ), 'firstBreak' => $string, 'verifiedAt' => $string,
                                                          'partial' => array( 'type' => 'boolean' ) ) ),
            'AuditChains' => array( 'type' => 'object', 'required' => array( 'items' ),
                                    'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AuditChain' ) ) ) ),
        );
    }

    public function operations()
    {
        $policy = array( 'audit', 'read' );
        $filters = array();
        foreach ( self::FILTERS as $name )
            $filters[$name] = array( 'type' => 'string', 'maxLength' => 200 );
        $filters['limit'] = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 500, 'default' => 50 );
        $filters['offset'] = array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 );
        return array(
            array( 'id' => 'audit.events', 'http' => array( 'GET', '/events' ), 'summary' => 'Audit events, newest first, with the filters of the audit console.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => $filters ),
                   'output' => array( '$ref' => '#/components/schemas/AuditEvents' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'events' ) ),
            array( 'id' => 'audit.event', 'http' => array( 'GET', '/events/{id}' ), 'summary' => 'One audit event.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_.:\-]{1,100}$' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AuditEvent' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'event' ) ),
            array( 'id' => 'audit.chains', 'http' => array( 'GET', '/chains' ), 'summary' => 'The state of the hash chain of each channel the requester may read.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/AuditChains' ), 'policy' => $policy, 'internal' => true, 'handler' => array( __CLASS__, 'chains' ) ),
        );
    }

    /**
     * @param array $view expAuditConsole::view()
     * @return array AuditEvent
     */
    public static function eventAnswer( array $view )
    {
        return array( 'id' => (string)$view['id'], 'time' => (string)$view['time_utc'], 'name' => (string)$view['name'], 'label' => (string)$view['label'],
                      'channel' => (string)$view['channel'], 'severity' => (string)$view['severity'], 'login' => (string)$view['login'],
                      'userId' => (int)$view['user_id'], 'ip' => (string)$view['ip'], 'objectType' => (string)$view['object_type'],
                      'objectId' => (string)$view['object_id'], 'targetType' => (string)$view['target_type'], 'targetId' => (string)$view['target_id'],
                      'result' => (string)$view['result'], 'reason' => (string)$view['reason'], 'request' => (string)$view['request'],
                      'siteaccess' => (string)$view['siteaccess'] );
    }

    public static function events( array $input, expApiOperationCall $call )
    {
        $allowed = expAuditConsole::allowedChannels( $call->user );
        $raw = array();
        foreach ( self::FILTERS as $name )
        {
            if ( isset( $input[$name] ) && $input[$name] !== '' )
                $raw[$name] = (string)$input[$name];
        }
        if ( isset( $raw['channel'] ) && !expAuditConsole::channelAllowed( $raw['channel'], $allowed ) )
            throw new expApiProblem( 403, 'This user may not read the channel ' . $raw['channel'] . '.', 'forbidden' );
        $filters = expAuditQuery::normalise( $raw, expAuditConfig::get() );
        if ( !empty( $filters['invalid'] ) )
            throw new expApiProblem( 400, 'A filter is not valid: ' . implode( ', ', array_keys( (array)$filters['invalid'] ) ) . '.', 'bad_request' );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        expAuditConsole::refreshIndex();
        $page = expAuditConsole::page( $filters, $allowed, $offset, $limit );
        $items = array();
        foreach ( (array)$page['rows'] as $row )
            $items[] = self::eventAnswer( expAuditConsole::view( $row ) );
        expAuditConsole::recordRead( 'api/audit.events', $raw, $page['total'], array( 'offset' => $offset ?: null ) );
        return array( 'total' => $page['total'] === null ? null : (int)$page['total'], 'offset' => $offset, 'limit' => $limit,
                      'source' => $page['source'] === 'files' ? 'files' : 'index', 'items' => $items );
    }

    public static function event( array $input, expApiOperationCall $call )
    {
        $allowed = expAuditConsole::allowedChannels( $call->user );
        // the row of the index, else the record found in the live files (as the event view of the console)
        expAuditConsole::refreshIndex();
        $row = expAuditConsole::indexUsable() ? ( new expAuditQuery() )->byId( (string)$input['id'] ) : null;
        if ( !$row )
        {
            $config = expAuditConfig::get();
            $found = ( new expAuditReader( $config['logDir'] ) )->find( (string)$input['id'] );
            $record = $found ? json_decode( $found['raw'], true ) : null;
            $row = is_array( $record ) ? expAuditIndexRow::fromRecord( $record, $found['raw'], $found['file'] ) : null;
        }
        // an event of a channel the user may not read is not found, like an unknown one
        if ( !$row || !expAuditConsole::channelAllowed( (string)$row['channel'], $allowed ) )
            throw new expApiProblem( 404, 'There is no event ' . $input['id'] . ' this user may read.' );
        expAuditConsole::recordRead( 'api/audit.event', array( 'id' => (string)$input['id'] ), 1 );
        return self::eventAnswer( expAuditConsole::view( $row ) );
    }

    public static function chains( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( (array)expAuditConsole::chainStates( expAuditConsole::allowedChannels( $call->user ) ) as $state )
            $items[] = array( 'channel' => (string)$state['channel'], 'result' => (string)$state['result'], 'files' => (int)$state['files'],
                              'firstBreak' => (string)$state['first_break'], 'verifiedAt' => (string)$state['verified_at'], 'partial' => (bool)$state['partial'] );
        return array( 'items' => $items );
    }
}

?>
