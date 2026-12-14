<?php
/**
 * The set migration (doc/eng-us/headless/bulk-and-jobs.md, "Migrations"): the state of the migrations on the API
 * contract. It takes over the read-only GraphQL fields of expMigrationGraphQLExtension under the same names, with the
 * same arguments, types and descriptions (expApiMigrationOperationsTest compares both schemas field by field), and adds
 * them to REST:
 *
 *   GET /api/content/v1/migration/status      migrationStatus   counts, environment, engine, lock, warnings, errors
 *   GET /api/content/v1/migration             migrations        every migration found, with its state
 *   GET /api/content/v1/migration/runs        migrationRuns     the latest runs, newest first
 *   GET /api/content/v1/migration/runs/{id}   migrationRun      one run and the migrations it wrote
 *
 * Policy migration/read, never for a public request. While the set is switched on the hand-written fields step aside
 * (expMigrationGraphQLExtension::isAvailable()), so nothing is defined twice; a requester without migration/read then
 * does not see the fields at all, where they answered null or an empty list before. No mutation: a migration runs from
 * the console or Setup > Migrations, where the administration asks "Verify it's you".
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiMigrationOperations implements expApiOperationProvider
{
    /** @var expMigrationService|null the service (tests); null: the kernel's */
    public static $service = null;

    /** @var array the status of the request asked last: request => status (one report per request) */
    protected static $status = array();

    public function set()
    {
        return 'migration';
    }

    public function description()
    {
        return 'The state of the migrations of the installation: status, migrations and runs (read only).';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expMigrationService' );
    }

    /**
     * @return expMigrationService
     */
    public static function service()
    {
        return self::$service instanceof expMigrationService ? self::$service : new expMigrationService();
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullable = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        $texts = array( 'type' => 'array', 'items' => $string );
        $described = function ( array $schema, $description ) { return $schema + array( 'description' => $description ); };
        return array(
            'MigrationStatus' => array(
                'type' => 'object',
                'description' => 'The state of the migrations of the installation, as ./console exp:migration:status tells it.',
                'required' => array( 'pending', 'failed', 'orphans', 'total', 'ready', 'environment', 'engine', 'lock', 'warnings', 'errors' ),
                'properties' => array(
                    'pending' => $described( $int, 'Migrations that wait to be applied.' ),
                    'failed' => $int,
                    'orphans' => $described( $int, 'Records whose migration file is gone.' ),
                    'total' => $int,
                    'ready' => $described( array( 'type' => 'boolean' ), 'The tables of the migrations exist.' ),
                    'environment' => $nullable,
                    'engine' => $described( $nullable, 'The database engine: mysql, postgresql, sqlite, oracle, mongodb.' ),
                    'lock' => $described( $nullable, 'Who holds the lock of the installation (empty: nobody).' ),
                    'warnings' => $texts,
                    'errors' => $texts,
                ),
            ),
            'Migration' => array(
                'type' => 'object',
                'description' => 'A migration (or an upgrade step of the kernel) and its state.',
                'required' => array( 'id', 'source', 'description', 'stage', 'file', 'state', 'detail', 'changed', 'runId', 'finishedAt' ),
                'properties' => array(
                    'id' => $string,
                    'source' => $described( $string, 'kernel, site, or the extension it comes from.' ),
                    'description' => $nullable,
                    'stage' => $nullable,
                    'file' => $described( $nullable, 'The file, relative to the root of the installation.' ),
                    'state' => $described( $string, 'done, pending, not-needed, failed or unknown.' ),
                    'detail' => $nullable,
                    'changed' => $described( array( 'type' => 'boolean' ), 'The file changed after it was applied.' ),
                    'runId' => $described( $nullable, 'The run that recorded it last.' ),
                    'finishedAt' => $described( $nullable, 'When that run finished it (ISO 8601).' ),
                ),
            ),
            'MigrationRun' => array(
                'type' => 'object',
                'description' => 'A run of migrations (or a rollback).',
                'required' => array( 'id', 'state', 'startedAt', 'finishedAt', 'runBy', 'environment', 'captionBefore', 'captionAfter', 'commitId', 'tagName',
                                     'pushState', 'message', 'migrations' ),
                'properties' => array(
                    'id' => $string,
                    'state' => $string,
                    'startedAt' => $nullable,
                    'finishedAt' => $nullable,
                    'runBy' => $described( $nullable, 'Who ran it: cli or web, and the system user.' ),
                    'environment' => $nullable,
                    'captionBefore' => $described( $nullable, 'The caption taken before the run.' ),
                    'captionAfter' => $nullable,
                    'commitId' => $nullable,
                    'tagName' => $nullable,
                    'pushState' => $nullable,
                    'message' => $nullable,
                    'migrations' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/MigrationRunEntry' ),
                                           'description' => 'The migrations the run wrote (only when one run is asked for: migrationRun).' ),
                ),
            ),
            'MigrationRunEntry' => array(
                'type' => 'object',
                'description' => 'A migration as a run recorded it.',
                'required' => array( 'id', 'source', 'state', 'file', 'startedAt', 'finishedAt', 'durationMs', 'runBy', 'engine', 'message' ),
                'properties' => array(
                    'id' => $string,
                    'source' => $string,
                    'state' => $string,
                    'file' => $nullable,
                    'startedAt' => $nullable,
                    'finishedAt' => $nullable,
                    'durationMs' => array( 'type' => array( 'integer', 'null' ) ),
                    'runBy' => $nullable,
                    'engine' => $nullable,
                    'message' => $nullable,
                ),
            ),
        );
    }

    public function operations()
    {
        $ref = function ( $name ) { return array( '$ref' => '#/components/schemas/' . $name ); };
        $nullable = function ( $name ) use ( $ref ) { return array( 'oneOf' => array( $ref( $name ), array( 'type' => 'null' ) ) ); };
        $common = array( 'policy' => array( 'migration', 'read' ), 'internal' => true );
        return array(
            array( 'id' => 'migration.status', 'http' => array( 'GET', '/status' ),
                   'summary' => 'The state of the migrations of the installation (policy migration/read; null without it).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => $nullable( 'MigrationStatus' ), 'handler' => array( __CLASS__, 'status' ) ) + $common,
            array( 'id' => 'migration.list', 'name' => 'migrations', 'http' => array( 'GET', '' ),
                   'summary' => 'The migrations found for the environment, the upgrade steps of the kernel first, with their state (policy migration/read).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'state' => array( 'type' => array( 'string', 'null' ), 'description' => 'Only those in this state: done, pending, not-needed, failed, unknown.' ),
                       'source' => array( 'type' => array( 'string', 'null' ), 'description' => 'Only those of this source: kernel, site, or an extension.' ),
                   ) ),
                   'output' => array( 'type' => 'array', 'items' => $ref( 'Migration' ) ), 'handler' => array( __CLASS__, 'migrations' ) ) + $common,
            array( 'id' => 'migration.runs', 'http' => array( 'GET', '/runs' ),
                   'summary' => 'The latest runs of migrations, newest first (policy migration/read).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'limit' => array( 'type' => array( 'integer', 'null' ), 'default' => 20, 'description' => 'At most this many (1 to 100).' ),
                       'offset' => array( 'type' => array( 'integer', 'null' ), 'default' => 0 ),
                   ) ),
                   'output' => array( 'type' => 'array', 'items' => $ref( 'MigrationRun' ) ), 'handler' => array( __CLASS__, 'runs' ) ) + $common,
            array( 'id' => 'migration.run', 'http' => array( 'GET', '/runs/{id}' ),
                   'summary' => 'One run of migrations and the migrations it wrote (policy migration/read; null without it or when there is no such run).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => array(
                       'id' => array( 'type' => 'string', 'description' => 'The id of the run.' ),
                   ) ),
                   'output' => $nullable( 'MigrationRun' ), 'handler' => array( __CLASS__, 'run' ) ) + $common,
        );
    }

    // ------------------------------------------------------------------ pure: the service's arrays as the contract shows them

    /**
     * @param mixed $value
     * @return string|null
     */
    protected static function text( $value )
    {
        return $value === null ? null : (string)$value;
    }

    /**
     * @param array $status of expMigrationService::status()
     * @return array MigrationStatus
     */
    public static function statusShape( array $status )
    {
        $summary = isset( $status['summary'] ) ? (array)$status['summary'] : array();
        return array( 'pending' => (int)( $summary['pending'] ?? 0 ), 'failed' => (int)( $summary['failed'] ?? 0 ), 'orphans' => (int)( $summary['orphans'] ?? 0 ),
                      'total' => (int)( $summary['total'] ?? 0 ), 'ready' => (bool)( $summary['ready'] ?? false ),
                      'environment' => self::text( $status['environment'] ?? null ), 'engine' => self::text( $status['engine'] ?? null ),
                      'lock' => self::text( $status['lock'] ?? null ),
                      'warnings' => array_values( array_map( 'strval', (array)( $status['warnings'] ?? array() ) ) ),
                      'errors' => array_values( array_map( 'strval', (array)( $status['errors'] ?? array() ) ) ) );
    }

    /**
     * @param array $m of expMigrationService::migration()
     * @return array Migration
     */
    public static function migrationShape( array $m )
    {
        $record = isset( $m['record'] ) && is_array( $m['record'] ) ? $m['record'] : array();
        return array( 'id' => (string)( $m['id'] ?? '' ), 'source' => (string)( $m['source'] ?? '' ), 'description' => self::text( $m['description'] ?? null ),
                      'stage' => self::text( $m['stage'] ?? null ), 'file' => self::text( $m['file'] ?? null ), 'state' => (string)( $m['state'] ?? 'unknown' ),
                      'detail' => self::text( $m['detail'] ?? null ), 'changed' => (bool)( $m['changed'] ?? false ),
                      'runId' => self::text( $record['run_id'] ?? null ), 'finishedAt' => self::text( $record['finished_at'] ?? null ) );
    }

    /**
     * @param array $run of expMigrationStatus::runSummary(), maybe with migrations (expMigrationService::record())
     * @return array MigrationRun
     */
    public static function runShape( array $run )
    {
        $entries = array();
        foreach ( isset( $run['migrations'] ) ? (array)$run['migrations'] : array() as $e )
            $entries[] = array( 'id' => (string)( $e['id'] ?? '' ), 'source' => (string)( $e['source'] ?? '' ), 'state' => (string)( $e['state'] ?? '' ),
                                'file' => self::text( $e['file'] ?? null ), 'startedAt' => self::text( $e['started_at'] ?? null ),
                                'finishedAt' => self::text( $e['finished_at'] ?? null ),
                                'durationMs' => isset( $e['duration_ms'] ) && $e['duration_ms'] !== '' ? (int)$e['duration_ms'] : null,
                                'runBy' => self::text( $e['run_by'] ?? null ), 'engine' => self::text( $e['engine'] ?? null ), 'message' => self::text( $e['message'] ?? null ) );
        return array( 'id' => (string)( $run['run_id'] ?? '' ), 'state' => (string)( $run['state'] ?? '' ), 'startedAt' => self::text( $run['started_at'] ?? null ),
                      'finishedAt' => self::text( $run['finished_at'] ?? null ), 'runBy' => self::text( $run['run_by'] ?? null ),
                      'environment' => self::text( $run['environment'] ?? null ), 'captionBefore' => self::text( $run['caption_pre'] ?? null ),
                      'captionAfter' => self::text( $run['caption_post'] ?? null ), 'commitId' => self::text( $run['commit_id'] ?? null ),
                      'tagName' => self::text( $run['tag_name'] ?? null ), 'pushState' => self::text( $run['push_state'] ?? null ),
                      'message' => self::text( $run['message'] ?? null ), 'migrations' => $entries );
    }

    // ------------------------------------------------------------------ handlers

    /**
     * @return array|null the status of this request (one report per request: migrationStatus and migrations together
     *         read the migrations once); null without migration/read
     */
    protected static function statusOf( expApiOperationCall $call )
    {
        $service = self::service();
        if ( !$service->mayRead( $call->user ) )
            return null;
        $request = $call->context instanceof expGraphQLContext ? (string)$call->context->requestId : 'call-' . spl_object_id( $call );
        if ( !isset( self::$status[$request] ) )
            self::$status = array( $request => $service->status() );
        return self::$status[$request];
    }

    public static function status( array $input, expApiOperationCall $call )
    {
        $status = self::statusOf( $call );
        return $status === null ? null : self::statusShape( $status );
    }

    public static function migrations( array $input, expApiOperationCall $call )
    {
        $status = self::statusOf( $call );
        if ( $status === null )
            return array();
        $items = array();
        foreach ( (array)$status['migrations'] as $m )
        {
            if ( ( !isset( $input['state'] ) || $m['state'] === $input['state'] ) && ( !isset( $input['source'] ) || $m['source'] === $input['source'] ) )
                $items[] = self::migrationShape( $m );
        }
        return $items;
    }

    public static function runs( array $input, expApiOperationCall $call )
    {
        $service = self::service();
        if ( !$service->mayRead( $call->user ) )
            return array();
        return array_map( array( __CLASS__, 'runShape' ), $service->runs( isset( $input['limit'] ) ? $input['limit'] : 20, isset( $input['offset'] ) ? $input['offset'] : 0 ) );
    }

    public static function run( array $input, expApiOperationCall $call )
    {
        $service = self::service();
        $run = $service->mayRead( $call->user ) ? $service->run( (string)$input['id'] ) : null;
        // REST answers a missing run as a missing resource; GraphQL keeps the null of the field it took over
        if ( $run === null && $call->transport === expApiOperationCall::TRANSPORT_REST )
            throw new expApiProblem( 404, 'There is no run ' . $input['id'] . '.' );
        return $run === null ? null : self::runShape( $run );
    }
}

?>
