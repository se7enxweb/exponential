<?php
/**
 * The set bulk (doc/eng-us/headless/bulk-and-jobs.md): the kernel's content jobs on the API contract, the large
 * subtree operations that run in batches in the background (kernel/classes/contentjob/):
 *
 *   GET  /api/content/v1/bulk/content-job-types          bulkContentJobTypes   the types the API may start
 *   GET  /api/content/v1/bulk/content-jobs               bulkContentJobsList   own jobs, or everybody's with content/jobs
 *   GET  /api/content/v1/bulk/content-jobs/{id}          bulkContentJobsGet    one job with its progress and result
 *   POST /api/content/v1/bulk/content-jobs               bulkContentJobsStart  dryRun: the plan (nodes, locks, now or job), no write;
 *                                                                              else the job is created and its worker started
 *   POST /api/content/v1/bulk/content-jobs/{id}/cancel   bulkContentJobsCancel a running job stops after its current batch
 *   GET  /api/content/v1/bulk/content-jobs/{id}/download bulkContentJobsDownload a signed address of an export's file
 *   GET  /api/content/v1/bulk/content-jobs/{id}/file     (no operation) the file itself, for a valid signed address
 *
 * The types contentexport (a subtree as JSON lines or CSV) and contentimport (objects of a class from JSON lines or
 * CSV, created or updated by remote id; the dry run answers the rows, creates, updates and the first errors) are the
 * imports and exports of this set.
 *
 * For signed-in users, never a public request. Who may see a job is the rule of the job pages (content/job): its
 * owner, content/jobs (everybody's jobs), or unlimited content/remove (content/create for a copy). Starting checks the
 * type's own rules as the requesting user, as the admin does (the job type's validate(): content/remove, move, create,
 * section/assign ...), and the locks; only the types of rest.ini [BulkApiSettings] ContentJobTypeList[] are offered.
 * Creating and cancelling are audited by the engine (content.job.create, content.job.cancel). A job's worker
 * information, batches and log stay on the job pages. The worker notes the progress of every content job as events
 * (job.started, job.progress, job.finished, job.failed; expContentJobEvents), registered while this set is on.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiBulkOperations implements expApiOperationEventProvider
{
    const STATES = array( 'queued', 'running', 'done', 'failed', 'cancelled' );

    /** What the parameters of the kernel's types are (the admin's job services name the same). */
    const PARAMETERS = array(
        'remove' => 'node_ids (int[]), move_to_trash (bool, default true)',
        'copy' => 'source_node_id, destination_node_id, all_versions, keep_creator, keep_time (bool, default false)',
        'move' => 'node_id, new_parent_node_id',
        'hide' => 'node_id',
        'reveal' => 'node_id',
        'section' => 'node_id, section_id',
        'state' => 'node_id, state_id',
        'addlocation' => 'node_ids (int[]), target_node_id',
        'removelocation' => 'node_ids (int[])',
        'contentexport' => 'node_id, class (optional), format (jsonl or csv), fields (string[], optional), language (optional); the file: bulkContentJobsDownload',
        'contentimport' => 'format (jsonl or csv), data (the text), class, parent_node_id, update (bool: by remote id), language (optional); dryRun answers the rows, creates, updates and errors',
    );

    /** Parameters a job keeps that are not answered (the rows of an import: their number instead) */
    const HIDDEN_PARAMS = array( 'rows', 'data' );

    /** The job types whose finished job has a file to download: type => its class (static file(), FORMATS) */
    const FILE_TYPES = array( 'contentexport' => 'expContentJobContentExport', 'pdfexport' => 'expContentJobPdfExport' );

    /** The secret that signs the download addresses of exports */
    const SIGNING_SECRET = 'api_bulk_export_signing';

    /** @var callable|null function( expContentJob $job ): bool, starts the worker instead of the kernel (tests) */
    public static $spawner = null;

    public function set()
    {
        return 'bulk';
    }

    public function description()
    {
        return 'Bulk content operations as background jobs: plan, start, follow and cancel.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expContentJob' ) && count( self::allowedTypes() ) > 0;
    }

    /**
     * The progress of the content jobs as events (expContentJobEvents): job.started, job.progress, job.finished,
     * job.failed, registered while this set is switched on.
     */
    public function eventKinds()
    {
        return expContentJobEvents::kinds();
    }

    /**
     * @return string[] the registered job types the API may start ([BulkApiSettings] ContentJobTypeList[])
     */
    public static function allowedTypes()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $listed = $ini->hasVariable( 'BulkApiSettings', 'ContentJobTypeList' ) ? (array)$ini->variable( 'BulkApiSettings', 'ContentJobTypeList' ) : array();
        $registered = class_exists( 'expContentJob' ) ? expContentJob::types() : array();
        $types = array();
        foreach ( $listed as $type )
        {
            if ( is_string( $type ) && isset( $registered[$type] ) )
                $types[] = $type;
        }
        return array_values( array_unique( $types ) );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $int = array( 'type' => 'integer' );
        $bool = array( 'type' => 'boolean' );
        $free = array( 'type' => 'object', 'description' => 'Free form: the parameters or result of the job type.' );
        return array(
            'BulkContentJobType' => array( 'type' => 'object', 'required' => array( 'type', 'parameters' ),
                                           'properties' => array( 'type' => $string,
                                                                  'parameters' => array( 'type' => 'string', 'description' => 'The parameters the type takes.' ) ) ),
            'BulkContentJobTypes' => array( 'type' => 'object', 'required' => array( 'items' ),
                                            'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/BulkContentJobType' ) ) ) ),
            'BulkContentJobProgress' => array( 'type' => 'object', 'required' => array( 'done', 'total', 'percent', 'phase', 'message' ),
                                               'properties' => array( 'done' => $int, 'total' => $int, 'percent' => $int, 'phase' => $string, 'message' => $string ) ),
            'BulkContentJob' => array(
                'type' => 'object',
                'required' => array( 'id', 'type', 'state', 'description', 'mine', 'userId', 'created', 'started', 'finished', 'progress', 'error', 'params',
                                     'result', 'cancelRequested', 'canCancel', 'canResume' ),
                'properties' => array(
                    'id' => $string, 'type' => $string,
                    'state' => array( 'type' => 'string', 'enum' => self::STATES ),
                    'description' => $string,
                    'mine' => $bool, 'userId' => $int,
                    'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                    'started' => $nullableString, 'finished' => $nullableString,
                    'progress' => array( '$ref' => '#/components/schemas/BulkContentJobProgress' ),
                    'error' => $nullableString,
                    'params' => $free, 'result' => $free,
                    'cancelRequested' => $bool, 'canCancel' => $bool, 'canResume' => $bool,
                ),
            ),
            'BulkContentJobPage' => array( 'type' => 'object', 'required' => array( 'items', 'total', 'offset', 'limit' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/BulkContentJob' ) ),
                                                                  'total' => $int, 'offset' => $int, 'limit' => $int ) ),
            'BulkContentJobLock' => array( 'type' => 'object', 'required' => array( 'path', 'mode' ),
                                           'properties' => array( 'path' => $string, 'mode' => array( 'type' => 'string', 'enum' => array( 'subtree', 'node' ) ) ) ),
            'BulkContentJobPlan' => array(
                'type' => 'object',
                'required' => array( 'type', 'description', 'nodes', 'defaultMode', 'nowAllowed', 'locks', 'lockedBy', 'params' ),
                'properties' => array(
                    'type' => $string, 'description' => $string,
                    'nodes' => array( 'type' => 'integer', 'description' => 'The nodes the operation touches.' ),
                    'defaultMode' => array( 'type' => 'string', 'enum' => array( 'now', 'job' ), 'description' => 'What the admin would do ([ContentJobSettings] SynchronousLimit); the API always runs a job.' ),
                    'nowAllowed' => $bool,
                    'locks' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/BulkContentJobLock' ) ),
                    'lockedBy' => array( 'type' => array( 'string', 'null' ), 'description' => 'The job that holds one of the locks now: the job would be refused.' ),
                    'params' => $free,
                ),
            ),
            'BulkContentJobDownload' => array(
                'type' => 'object', 'required' => array( 'url', 'expires', 'name', 'format', 'bytes', 'sha256' ),
                'properties' => array(
                    'url' => array( 'type' => 'string', 'description' => 'The file, without signing in, until expires: a capability, do not share it.' ),
                    'expires' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                    'name' => $string, 'format' => $string, 'bytes' => $int, 'sha256' => $string,
                ),
            ),
            'BulkContentJobStart' => array(
                'type' => 'object', 'required' => array( 'dryRun', 'plan', 'job', 'spawned' ),
                'properties' => array(
                    'dryRun' => $bool,
                    'plan' => array( '$ref' => '#/components/schemas/BulkContentJobPlan' ),
                    'job' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/BulkContentJob' ), array( 'type' => 'null' ) ) ),
                    'spawned' => array( 'type' => 'boolean', 'description' => 'The worker was started; otherwise the cronjob starts it.' ),
                ),
            ),
        );
    }

    public function operations()
    {
        $id = array( 'id' => array( 'type' => 'string', 'pattern' => '^[0-9a-z][0-9a-z-]{5,63}$' ) );
        $job = array( '$ref' => '#/components/schemas/BulkContentJob' );
        return array(
            array( 'id' => 'bulk.contentJobTypes', 'http' => array( 'GET', '/content-job-types' ),
                   'summary' => 'The content job types the API may start, with their parameters.',
                   'output' => array( '$ref' => '#/components/schemas/BulkContentJobTypes' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'types' ) ),
            array( 'id' => 'bulk.contentJobs.list', 'http' => array( 'GET', '/content-jobs' ),
                   'summary' => 'Content jobs, newest first: the requester\'s own, or everybody\'s with content/jobs.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'state' => array( 'type' => 'string', 'enum' => array_merge( array( 'all' ), self::STATES ), 'default' => 'all' ),
                       'all' => array( 'type' => 'boolean', 'default' => false, 'description' => 'Everybody\'s jobs (content/jobs).' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20 ),
                       'offset' => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0 ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/BulkContentJobPage' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'listJobs' ) ),
            array( 'id' => 'bulk.contentJobs.get', 'http' => array( 'GET', '/content-jobs/{id}' ), 'summary' => 'One content job with its progress and result.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => $id ),
                   'output' => $job, 'policy' => 'user', 'internal' => true, 'handler' => array( __CLASS__, 'get' ) ),
            array( 'id' => 'bulk.contentJobs.start', 'kind' => 'mutation', 'http' => array( 'POST', '/content-jobs' ),
                   'summary' => 'Plans a content job (dryRun: nodes, locks, nothing written) or creates it and starts its worker.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'type', 'params' ), 'properties' => array(
                       'type' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_]*$', 'description' => 'A type of bulkContentJobTypes.' ),
                       'params' => array( 'type' => 'object', 'description' => 'The parameters of the type (bulkContentJobTypes).' ),
                       'dryRun' => array( 'type' => 'boolean', 'default' => false ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/BulkContentJobStart' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'start' ) ),
            array( 'id' => 'bulk.contentJobs.cancel', 'kind' => 'mutation', 'http' => array( 'POST', '/content-jobs/{id}/cancel' ),
                   'summary' => 'Cancels a content job: a queued or failed one at once, a running one after its current batch.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => $id ),
                   'output' => $job, 'policy' => 'user', 'internal' => true, 'handler' => array( __CLASS__, 'cancel' ) ),
            array( 'id' => 'bulk.contentJobs.download', 'http' => array( 'GET', '/content-jobs/{id}/download' ),
                   'summary' => 'A short-lived signed address of the file of a finished export (contentexport), for its owner or content/jobs.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ), 'properties' => $id ),
                   'output' => array( '$ref' => '#/components/schemas/BulkContentJobDownload' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'download' ) ),
        );
    }

    // ------------------------------------------------------------------ handlers

    public static function types( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( self::allowedTypes() as $type )
            $items[] = array( 'type' => $type, 'parameters' => isset( self::PARAMETERS[$type] ) ? self::PARAMETERS[$type] : '' );
        return array( 'items' => $items );
    }

    public static function listJobs( array $input, expApiOperationCall $call )
    {
        $all = !empty( $input['all'] );
        if ( $all && !self::seesAll( $call->user ) )
            throw new expApiProblem( 403, 'Everybody\'s content jobs need the policy content/jobs.' );
        $state = isset( $input['state'] ) ? (string)$input['state'] : 'all';
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 20;
        $offset = isset( $input['offset'] ) ? (int)$input['offset'] : 0;
        $jobs = expContentJob::listFor( $all ? null : $call->user, $state === 'all' ? null : array( $state ) );
        usort( $jobs, function ( $a, $b ) { return $b->created() <=> $a->created() ?: strcmp( $b->id(), $a->id() ); } );
        $items = array();
        foreach ( array_slice( $jobs, $offset, $limit ) as $job )
            $items[] = self::answer( $job, $call->user );
        return array( 'items' => $items, 'total' => count( $jobs ), 'offset' => $offset, 'limit' => $limit );
    }

    public static function get( array $input, expApiOperationCall $call )
    {
        return self::answer( self::visibleJob( (string)$input['id'], $call->user ), $call->user );
    }

    public static function start( array $input, expApiOperationCall $call )
    {
        $type = (string)$input['type'];
        if ( !in_array( $type, self::allowedTypes(), true ) )
            throw new expApiProblem( 404, "The content job type $type is not offered here (bulkContentJobTypes).", 'unknown_type' );
        $params = (array)$input['params'];
        unset( $params['mode'] );
        try
        {
            $handler = expContentJob::handler( $type );
            $normalized = $handler->validate( $params, $call->user );
            $plan = self::plan( $type, $handler, $params, $normalized );
            if ( !empty( $input['dryRun'] ) )
                return array( 'dryRun' => true, 'plan' => $plan, 'job' => null, 'spawned' => false );
            $params['mode'] = 'job';
            $job = expContentJob::create( $type, $params, $call->user );
        }
        catch ( expContentJobException $e )
        {
            if ( (int)$e->getCode() === 409 )
                throw new expApiProblem( 409, $e->getMessage(), 'locked' );
            throw new expApiProblem( 422, $e->getMessage(), 'refused' );
        }
        $spawned = self::spawn( $job );
        $fresh = expContentJob::fetch( $job->id() );
        return array( 'dryRun' => false, 'plan' => $plan, 'job' => self::answer( $fresh ? $fresh : $job, $call->user ), 'spawned' => $spawned );
    }

    /**
     * Starts the worker of a new job as the job pages do (without the request's session).
     *
     * @param expContentJob $job
     * @return bool it was started; otherwise the cronjob part starts it
     */
    public static function spawn( expContentJob $job )
    {
        $class = 'Exponential\\View\\Kernel\\Content\\Job';
        if ( self::$spawner !== null )
            return (bool)call_user_func( self::$spawner, $job );
        return class_exists( $class ) ? (bool)$class::spawnWithoutSession( $job ) : (bool)$job->spawn();
    }

    public static function cancel( array $input, expApiOperationCall $call )
    {
        $job = self::visibleJob( (string)$input['id'], $call->user );
        if ( !$job->canCancel() )
            throw new expApiProblem( 409, 'The job is ' . $job->state() . ' and cannot be cancelled.' );
        $job->cancel();
        $fresh = expContentJob::fetch( $job->id() );
        return self::answer( $fresh ? $fresh : $job, $call->user );
    }

    public static function download( array $input, expApiOperationCall $call )
    {
        return self::signedDownload( self::visibleJob( (string)$input['id'], $call->user ), $call, '/bulk/content-jobs/' );
    }

    /**
     * A short-lived signed address of the file of a finished job with a file (FILE_TYPES), for its owner or
     * content/jobs.
     *
     * @param expContentJob $job a job the user may see
     * @param expApiOperationCall $call
     * @param string $route the path below the API version where the file is served, before the job id
     * @return array url, expires, name, format, bytes, sha256
     */
    public static function signedDownload( expContentJob $job, expApiOperationCall $call, $route )
    {
        if ( !isset( self::FILE_TYPES[$job->type()] ) )
            throw new expApiProblem( 404, 'The job ' . $job->id() . ' is not an export.' );
        if ( $job->userID() !== (int)$call->user->attribute( 'contentobject_id' ) && !self::seesAll( $call->user ) )
            throw new expApiProblem( 403, 'The file of an export is for the user who asked for it, or content/jobs.' );
        $class = self::FILE_TYPES[$job->type()];
        $file = $class::file( $job );
        if ( $job->state() !== 'done' || !is_file( $file ) )
            throw new expApiProblem( 409, 'The export is ' . $job->state() . '; its file is there once it is done.', 'not_ready' );
        $expires = time() + self::linkTtl();
        $prefix = rtrim( (string)eZINI::instance( 'rest.ini' )->variable( 'System', 'ApiPrefix' ), '/' );
        $result = $job->result();
        return array( 'url' => $call->baseUrl . $prefix . expContentApi::PATH . $route . rawurlencode( $job->id() ) . '/file?expires=' . $expires
                                 . '&signature=' . self::signature( $job->id(), $expires ),
                      'expires' => gmdate( 'Y-m-d\TH:i:s\Z', $expires ), 'name' => (string)( $result['name'] ?? basename( $file ) ),
                      'format' => (string)( $result['format'] ?? '' ), 'bytes' => (int)filesize( $file ), 'sha256' => (string)( $result['sha256'] ?? '' ) );
    }

    /** @return int seconds a download address works (rest.ini [BulkApiSettings] ExportLinkTTL) */
    public static function linkTtl()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $ttl = $ini->hasVariable( 'BulkApiSettings', 'ExportLinkTTL' ) ? (int)$ini->variable( 'BulkApiSettings', 'ExportLinkTTL' ) : 600;
        return min( 86400, max( 30, $ttl > 0 ? $ttl : 600 ) );
    }

    /** @var string|null tests: the signing key instead of the secret store */
    public static $signingKey = null;

    /**
     * @param bool $create make the key when there is none
     * @return string|null
     */
    protected static function signingKey( $create )
    {
        if ( self::$signingKey !== null )
            return self::$signingKey;
        $key = class_exists( 'expSecrets' ) ? expSecrets::get( self::SIGNING_SECRET ) : null;
        if ( ( $key === null || $key === '' ) && $create && class_exists( 'expSecrets' ) )
        {
            $key = bin2hex( random_bytes( 32 ) );
            expSecrets::set( self::SIGNING_SECRET, $key, 'api', 'Signs the download addresses of content exports (API set bulk)' );
        }
        return $key === null || $key === '' ? null : (string)$key;
    }

    /**
     * @return string the signature of a download address (hex, 32 characters)
     */
    public static function signature( $jobId, $expires )
    {
        $key = self::signingKey( true );
        if ( $key === null )
            throw new expApiProblem( 503, 'There is no secret store to sign the download address.' );
        return substr( hash_hmac( 'sha256', (string)$jobId . '|' . (int)$expires, $key ), 0, 32 );
    }

    /**
     * Whether a download address is valid now (pure apart from the key).
     *
     * @return bool
     */
    public static function verify( $jobId, $expires, $signature, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        if ( !is_string( $signature ) || !preg_match( '/^[0-9a-f]{32}$/', $signature ) || !ctype_digit( (string)$expires ) || (int)$expires < $now
             || (int)$expires > $now + 86400 )
            return false;
        $key = self::signingKey( false );
        return $key !== null && hash_equals( substr( hash_hmac( 'sha256', (string)$jobId . '|' . (int)$expires, $key ), 0, 32 ), $signature );
    }

    // ------------------------------------------------------------------ helpers

    /**
     * @return array the plan of a validated operation: nodes, the locks it takes and whether one is held now
     */
    protected static function plan( $type, expContentJobType $handler, array $params, array $normalized )
    {
        $locks = array();
        $lockedBy = null;
        foreach ( (array)$handler->locks( $normalized ) as $lock )
        {
            $locks[] = array( 'path' => (string)$lock['path'], 'mode' => $lock['mode'] === expContentJobLock::NODE ? 'node' : 'subtree' );
            if ( $lockedBy === null && ( $holder = expContentJobLock::check( (string)$lock['path'] ) ) )
                $lockedBy = is_object( $holder ) ? (string)$holder->id() : (string)$holder;
        }
        $nodes = (int)$handler->countNodes( $normalized );
        $limit = (int)expContentJob::setting( 'SynchronousLimit' );
        $ceiling = (int)expContentJob::setting( 'NowLimit' );
        return array( 'type' => $type, 'description' => (string)$handler->describe( $normalized ), 'nodes' => $nodes,
                      'defaultMode' => $limit <= 0 || $nodes >= $limit ? 'job' : 'now',
                      'nowAllowed' => $ceiling <= 0 || $nodes <= $ceiling,
                      'locks' => $locks, 'lockedBy' => $lockedBy, 'params' => self::object( self::shown( $normalized ) ) );
    }

    /**
     * @return expContentJob a job the user may see; 404 for one they may not, as for an unknown one
     */
    public static function visibleJob( $id, eZUser $user )
    {
        $job = expContentJobStore::validID( $id ) ? expContentJob::fetch( $id ) : null;
        if ( !$job || !self::canAccess( $job, $user ) )
            throw new expApiProblem( 404, "There is no content job $id you may see." );
        return $job;
    }

    /**
     * @return bool the rule of the job pages: the owner, content/jobs, or unlimited content/remove (create for a copy)
     */
    public static function canAccess( expContentJob $job, eZUser $user )
    {
        $class = 'Exponential\\View\\Kernel\\Content\\Job';
        if ( class_exists( $class ) )
            return (bool)$class::canAccess( $job, $user );
        return $job->userID() === (int)$user->attribute( 'contentobject_id' ) && !$user->isAnonymous() || self::seesAll( $user );
    }

    /**
     * @return bool the user holds content/jobs (everybody's jobs)
     */
    public static function seesAll( eZUser $user )
    {
        $access = $user->hasAccessTo( 'content', 'jobs' );
        return isset( $access['accessWord'] ) && $access['accessWord'] === 'yes';
    }

    /**
     * @return array a job as the contract shows it (no worker, batches or log)
     */
    public static function answer( expContentJob $job, eZUser $user )
    {
        $iso = function ( $time ) { return $time > 0 ? gmdate( 'Y-m-d\TH:i:s\Z', (int)$time ) : null; };
        $progress = $job->progress();
        return array(
            'id' => $job->id(), 'type' => $job->type(), 'state' => $job->state(), 'description' => $job->description(),
            'mine' => $job->userID() === (int)$user->attribute( 'contentobject_id' ), 'userId' => $job->userID(),
            'created' => (string)$iso( $job->created() ), 'started' => $iso( $job->started() ), 'finished' => $iso( $job->finished() ),
            'progress' => array( 'done' => (int)$progress['done'], 'total' => (int)$progress['total'], 'percent' => (int)$progress['percent'],
                                 'phase' => (string)$progress['phase'], 'message' => (string)$progress['message'] ),
            'error' => $job->error() !== '' ? $job->error() : null,
            'params' => self::object( self::shown( $job->params() ) ), 'result' => self::object( $job->result() ),
            'cancelRequested' => $job->cancelRequested(), 'canCancel' => $job->canCancel(), 'canResume' => $job->canResume(),
        );
    }

    /**
     * The parameters as answered (pure): the rows of an import (and an import's text) as their number.
     *
     * @param array $params
     * @return array
     */
    public static function shown( array $params )
    {
        foreach ( self::HIDDEN_PARAMS as $key )
            if ( array_key_exists( $key, $params ) )
                $params[$key] = is_array( $params[$key] ) ? count( $params[$key] ) : strlen( (string)$params[$key] );
        return $params;
    }

    /**
     * @param array $value
     * @return array|stdClass a JSON object also when empty
     */
    public static function object( array $value )
    {
        return $value ? $value : new stdClass();
    }
}

?>
