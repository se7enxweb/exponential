<?php
/**
 * The set bulk (expApiBulkOperations, doc/eng-us/headless/bulk-and-jobs.md) without a database, on a content job type
 * of its own and a store in var/tmp: the set is valid and off by default, the plan of a dry run writes nothing, a
 * start creates the job and starts its worker, who may see a job (owner, content/jobs; another user gets 404), the
 * list (own, everybody's only with content/jobs), cancel (409 once final), a held lock (planned as lockedBy, start
 * 409), a refusal of the type (422), a type not offered (404), and never a public request.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A job type that touches five nodes below node_id and refuses permission: false. */
class expApiBulkTestType implements expContentJobType
{
    public function validate( array $params, eZUser $user )
    {
        if ( empty( $params['node_id'] ) || (int)$params['node_id'] < 1 )
            throw new expContentJobException( 'node_id is missing.' );
        if ( isset( $params['permission'] ) && $params['permission'] === false )
            throw new expContentJobException( 'You do not have permission to do this.' );
        return array( 'node_id' => (int)$params['node_id'], 'path' => '/1/2/' . (int)$params['node_id'] . '/' );
    }
    public function countNodes( array $params ) { return 5; }
    public function locks( array $params ) { return array( array( 'path' => $params['path'], 'mode' => expContentJobLock::SUBTREE ) ); }
    public function describe( array $params ) { return 'Test the subtree of node ' . $params['node_id']; }
    public function prepare( expContentJob $job ) {}
    public function runBatch( expContentJob $job, $batchSize ) { return 0; }
    public function afterBatch( expContentJob $job ) {}
    public function finish( expContentJob $job ) {}
}

/** A user whose policies a test sets. */
class expApiBulkTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( $id, array $grants = array(), $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $id ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }
    public function hasAccessTo( $module, $function = false )
    {
        return array( 'accessWord' => isset( $this->grants[$module . '/' . $function] ) ? $this->grants[$module . '/' . $function] : 'no' );
    }
    public function isAnonymous() { return $this->anonymous; }
    public function isRegistered() { return !$this->anonymous; }
}

class expApiBulkOperationsTest extends PHPUnit\Framework\TestCase
{
    private $dir;
    private $types;
    private $spawned = array();
    private $exceptionHandler = null;

    protected function setUp(): void
    {
        $this->exceptionHandler = set_exception_handler( null );
        set_exception_handler( $this->exceptionHandler );
        $base = dirname( __DIR__, 5 ) . '/var/tmp/contentjobs/api';
        if ( !is_dir( $base ) )
            mkdir( $base, 0770, true );
        $this->dir = $base . '/unit-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0770 );
        expContentJobStore::setDirectory( $this->dir . '/jobs' );
        expContentJob::$settings = array( 'SynchronousLimit' => 3, 'NowLimit' => 10, 'BatchSize' => 3, 'BatchPause' => 0, 'QueuedGrace' => 60,
                                          'MaxAttempts' => 5, 'KeepDays' => 30, 'PhpBinary' => '',
                                          'JobTypes' => array( 'apitest' => 'expApiBulkTestType', 'other' => 'expApiBulkTestType' ) );
        $ini = eZINI::instance( 'rest.ini' );
        $this->types = $ini->variable( 'BulkApiSettings', 'ContentJobTypeList' );
        $ini->setVariable( 'BulkApiSettings', 'ContentJobTypeList', array( 'apitest', 'missing' ) );
        $test = $this;
        expApiBulkOperations::$spawner = function ( expContentJob $job ) use ( $test ) { $test->noteSpawn( $job->id() ); return true; };
    }

    public function noteSpawn( $id )
    {
        $this->spawned[] = $id;
    }

    protected function tearDown(): void
    {
        foreach ( array_merge( (array)glob( $this->dir . '/jobs/{,.}*', GLOB_BRACE ), (array)glob( $this->dir . '/*' ) ) as $f )
            if ( is_file( $f ) )
                unlink( $f );
        if ( is_dir( $this->dir . '/jobs' ) )
            rmdir( $this->dir . '/jobs' );
        rmdir( $this->dir );
        expContentJobStore::setDirectory( null );
        expContentJob::$settings = null;
        eZINI::instance( 'rest.ini' )->setVariable( 'BulkApiSettings', 'ContentJobTypeList', $this->types );
        expApiBulkOperations::$spawner = null;
        expApiOperationCatalogue::reset();
        // the cleanup handler the kernel adds on the way (eZExecution), not left to the next test
        for ( $i = 0; $i < 10; $i++ )
        {
            $current = set_exception_handler( null );
            restore_exception_handler();
            if ( $current === $this->exceptionHandler )
                break;
            restore_exception_handler();
        }
    }

    private function catalogue()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiBulkOperations() ), expApiOperationCatalogue::reservedPaths(),
                                                   expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        return $catalogue;
    }

    private function call( $id, array $input, eZUser $user, $public = false )
    {
        $catalogue = $this->catalogue();
        return json_decode( json_encode( $catalogue->run( $id, $input, new expApiOperationCall( array(), $user, null, $public ) ) ), true );
    }

    private function refused( $id, array $input, eZUser $user, $status, $public = false )
    {
        try
        {
            $this->call( $id, $input, $user, $public );
            $this->fail( "$id: refused with $status" );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( $status, $problem->status, $id . ': ' . $problem->getMessage() );
            return $problem;
        }
    }

    public function testTheSetIsValidAndOffByDefault()
    {
        $this->assertNotContains( 'bulk', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiBulkOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertSame( array( 'remove', 'copy', 'move', 'hide', 'reveal', 'section', 'state', 'addlocation', 'removelocation', 'contentexport', 'contentimport' ), $this->types );
        $this->assertSame( array( 'apitest' ), expApiBulkOperations::allowedTypes(), 'only registered types of the list' );
        $names = array();
        foreach ( $this->catalogue()->operations() as $operation )
        {
            $names[] = $operation['name'];
            $this->assertTrue( $operation['internal'], $operation['id'] . ': never public' );
            $this->assertSame( 'user', $operation['policy'] );
        }
        $this->assertSame( array( 'bulkContentJobTypes', 'bulkContentJobsCancel', 'bulkContentJobsDownload', 'bulkContentJobsGet', 'bulkContentJobsList', 'bulkContentJobsStart' ), $names );
        $this->assertSame( array( 'items' => array( array( 'type' => 'apitest', 'parameters' => '' ) ) ),
                           $this->call( 'bulk.contentJobTypes', array(), new expApiBulkTestUser( 14 ) ) );
        $this->refused( 'bulk.contentJobTypes', array(), new expApiBulkTestUser( 10, array(), true ), 401 );
    }

    public function testADryRunPlansAndWritesNothing()
    {
        $owner = new expApiBulkTestUser( 14 );
        $answer = $this->call( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42 ), 'dryRun' => true ), $owner );
        $this->assertTrue( $answer['dryRun'] );
        $this->assertNull( $answer['job'] );
        $this->assertSame( array( 'type' => 'apitest', 'description' => 'Test the subtree of node 42', 'nodes' => 5, 'defaultMode' => 'job', 'nowAllowed' => true,
                                  'locks' => array( array( 'path' => '/1/2/42/', 'mode' => 'subtree' ) ), 'lockedBy' => null,
                                  'params' => array( 'node_id' => 42, 'path' => '/1/2/42/' ) ), $answer['plan'] );
        $this->assertSame( array(), expContentJob::listFor( null ), 'no job written' );
        $this->assertSame( array(), $this->spawned );
        $this->assertSame( 'refused', $this->refused( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42, 'permission' => false ),
                                                                                         'dryRun' => true ), $owner, 422 )->problemCode );
        $this->assertSame( 'unknown_type', $this->refused( 'bulk.contentJobs.start', array( 'type' => 'other', 'params' => array( 'node_id' => 1 ) ), $owner, 404 )->problemCode );
    }

    public function testStartFollowCancel()
    {
        $owner = new expApiBulkTestUser( 14 );
        $other = new expApiBulkTestUser( 15 );
        $admin = new expApiBulkTestUser( 16, array( 'content/jobs' => 'yes' ) );
        $answer = $this->call( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42 ) ), $owner );
        $this->assertFalse( $answer['dryRun'] );
        $this->assertTrue( $answer['spawned'] );
        $job = $answer['job'];
        $this->assertSame( array( $job['id'] ), $this->spawned, 'the worker was started' );
        $this->assertSame( 'queued', $job['state'] );
        $this->assertTrue( $job['mine'] );
        $this->assertSame( 5, $job['progress']['total'] );
        $this->assertArrayNotHasKey( 'log', $job );
        $this->assertArrayNotHasKey( 'server', $job );

        // a second job on the same subtree: planned with the holder, refused when started
        $plan = $this->call( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42 ), 'dryRun' => true ), $owner );
        $this->assertSame( $job['id'], $plan['plan']['lockedBy'] );
        $this->refused( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42 ) ), $owner, 409 );

        $this->assertSame( $job['id'], $this->call( 'bulk.contentJobs.get', array( 'id' => $job['id'] ), $owner )['id'] );
        $this->refused( 'bulk.contentJobs.get', array( 'id' => $job['id'] ), $other, 404 );
        $this->refused( 'bulk.contentJobs.get', array( 'id' => 'no-such-job' ), $owner, 404 );
        $seen = $this->call( 'bulk.contentJobs.get', array( 'id' => $job['id'] ), $admin );
        $this->assertFalse( $seen['mine'] );

        $this->assertSame( 1, $this->call( 'bulk.contentJobs.list', array(), $owner )['total'] );
        $this->assertSame( 0, $this->call( 'bulk.contentJobs.list', array(), $other )['total'] );
        $this->refused( 'bulk.contentJobs.list', array( 'all' => true ), $other, 403 );
        $this->assertSame( 1, $this->call( 'bulk.contentJobs.list', array( 'all' => true, 'state' => 'queued' ), $admin )['total'] );
        $this->assertSame( 0, $this->call( 'bulk.contentJobs.list', array( 'all' => true, 'state' => 'done' ), $admin )['total'] );

        $this->refused( 'bulk.contentJobs.cancel', array( 'id' => $job['id'] ), $other, 404 );
        $this->assertSame( 'cancelled', $this->call( 'bulk.contentJobs.cancel', array( 'id' => $job['id'] ), $owner )['state'] );
        $this->refused( 'bulk.contentJobs.cancel', array( 'id' => $job['id'] ), $owner, 409 );
        $this->assertNull( $this->call( 'bulk.contentJobs.start', array( 'type' => 'apitest', 'params' => array( 'node_id' => 42 ), 'dryRun' => true ), $owner )['plan']['lockedBy'],
                           'the lock is given back' );
    }
}

?>
