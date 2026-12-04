<?php
/**
 * The queue delivery of GraphQL webhooks (Delivery=queue) end to end, against the installation's own job queue
 * (expqueue) and a receiving end point on this machine: an event of the journal is dispatched, the delivery becomes a
 * job of the type graphql.webhook in the queue's tables, an expqueue worker claims and runs it, and the end point gets
 * one signed request that verifies with the end point's secret.
 *
 * Everything is the installation's own except three throwaway things, removed again also when a step fails: the end
 * point (name qlive<run id>, its URL a PHP built-in server on 127.0.0.1 and a free port), its signing secret (random,
 * never stored) and the journal and outbox directories (below var/tmp). The job runs only through this test's
 * worker: its resource (graphql-webhook:<end point>) is paused while the job is queued, and the worker claims only that
 * resource, so the installation's own worker (the cronjob part expqueue) neither takes it nor is kept from other jobs.
 * The job, its events and the resource row are deleted at the end.
 *
 * Not part of the normal run (group network-live): it needs the installation's database with expqueue installed. On
 * a database that is not a test database ("test" not in its name) it runs only with EXP_TEST_QUEUE_ON_SITE_DATABASE=1.
 *   EXP_TEST_QUEUE_ON_SITE_DATABASE=1 php vendor/bin/phpunit --group network-live tests/tests/kernel/classes/graphql/expGraphQLWebhookQueueLiveTest.php
 *
 *  WQ-01 a dispatched event of an end point with Delivery=queue is one job in the queue, its payload without the secret
 *  WQ-02 a worker runs it: one POST to the end point, signed (X-Exponential-Signature verifies), the job done after one
 *        attempt, the delivery log says sent
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group network-live
 */

#[\PHPUnit\Framework\Attributes\Group('network-live')]
class expGraphQLWebhookQueueLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    private $dir;
    /** @var resource|null the built-in server */
    private $server;
    /** @var string */
    private $name;
    /** @var int[] the jobs this test made */
    private $jobs = array();
    /** @var callable|null the exception handler before the test (the worker's job run sets one of the kernel) */
    private $handler;

    protected function setUp(): void
    {
        if ( !class_exists( 'expQueue' ) || !class_exists( 'expQueueWorker' ) || !class_exists( 'expGraphQLWebhookQueueHandler' ) )
            $this->markTestSkipped( 'needs the extension expqueue active' );
        if ( !expQueue::installed() || expQueueConfig::instance()->jobType( expGraphQLWebhooks::JOB_TYPE ) === null )
            $this->markTestSkipped( 'needs the expqueue tables and the job type graphql.webhook (settings/expqueue.ini)' );
        if ( !function_exists( 'proc_open' ) || !function_exists( 'curl_init' ) )
            $this->markTestSkipped( 'needs proc_open and curl' );
        // the database of a site ("test" not in its name) is written to only when asked for by name: one job and one
        // resource row, deleted again
        $database = (string)eZINI::instance()->variable( 'DatabaseSettings', 'Database' );
        if ( !ezpLiveInstallation::isTestDatabaseName( $database ) && getenv( 'EXP_TEST_QUEUE_ON_SITE_DATABASE' ) !== '1' )
            $this->markTestSkipped( "the database '$database' is not a test database; EXP_TEST_QUEUE_ON_SITE_DATABASE=1 lets this test add one job to its queue and delete it again" );
        $this->handler = set_exception_handler( null );
        restore_exception_handler();
        $run = gmdate( 'ymdHis' ) . bin2hex( random_bytes( 2 ) );
        $this->name = 'qlive' . $run;
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/graphql-webhook-queue-live-' . $run;
        mkdir( $this->dir, 0700, true );
    }

    protected function tearDown(): void
    {
        if ( class_exists( 'expGraphQLWebhookQueueHandler' ) )
            expGraphQLWebhookQueueHandler::$webhooks = null;
        // back to the handler of before the test: what the job run pushed is taken off again
        for ( $i = 0; $i < 5 && $this->name !== null; $i++ )
        {
            $now = set_exception_handler( null );
            restore_exception_handler();
            if ( $now === $this->handler )
                break;
            restore_exception_handler();
        }
        if ( is_resource( $this->server ) )
        {
            proc_terminate( $this->server );
            proc_close( $this->server );
        }
        if ( $this->name !== null && class_exists( 'expQueue' ) )
        {
            $db = expQueue::db();
            $resource = $db->escapeString( 'graphql-webhook:' . $this->name );
            $ids = array_map( 'intval', $this->jobs );
            foreach ( $db->arrayQuery( "SELECT id FROM expqueue_job WHERE resource_key = '$resource'" ) ?: array() as $row )
                $ids[] = (int)$row['id'];
            $ids = array_unique( array_filter( $ids ) );
            if ( $ids )
            {
                $db->query( 'DELETE FROM expqueue_event WHERE job_id IN ( ' . implode( ', ', $ids ) . ' )' );
                $db->query( 'DELETE FROM expqueue_job WHERE id IN ( ' . implode( ', ', $ids ) . ' )' );
            }
            $db->query( "DELETE FROM expqueue_resource WHERE resource_key = '$resource'" );
        }
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            $files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
            foreach ( $files as $file )
                $file->isDir() ? @rmdir( $file->getPathname() ) : @unlink( $file->getPathname() );
            @rmdir( $this->dir );
        }
    }

    /**
     * Starts the receiving end point: a PHP built-in server that writes each request (headers and body) as one JSON
     * line to requests.jsonl and answers 204.
     *
     * @return string its URL
     */
    private function startReceiver()
    {
        file_put_contents( $this->dir . '/receiver.php', '<?php
$line = json_encode( array( "method" => $_SERVER["REQUEST_METHOD"], "path" => $_SERVER["REQUEST_URI"],
                            "headers" => function_exists( "getallheaders" ) ? getallheaders() : array(),
                            "body" => file_get_contents( "php://input" ) ) );
file_put_contents( __DIR__ . "/requests.jsonl", $line . "\n", FILE_APPEND | LOCK_EX );
http_response_code( 204 );
' );
        $probe = stream_socket_server( 'tcp://127.0.0.1:0', $errno, $error );
        $this->assertNotFalse( $probe, "a free port: $error" );
        $port = (int)substr( strrchr( stream_socket_get_name( $probe, false ), ':' ), 1 );
        fclose( $probe );
        $this->server = proc_open( array( PHP_BINARY, '-S', '127.0.0.1:' . $port, $this->dir . '/receiver.php' ),
                                   array( 0 => array( 'file', '/dev/null', 'r' ), 1 => array( 'file', $this->dir . '/server.log', 'a' ),
                                          2 => array( 'file', $this->dir . '/server.log', 'a' ) ), $pipes );
        $this->assertTrue( is_resource( $this->server ), 'the receiving end point starts' );
        for ( $i = 0; $i < 50; $i++ )
        {
            $socket = @fsockopen( '127.0.0.1', $port, $errno, $error, 0.2 );
            if ( $socket )
            {
                fclose( $socket );
                return 'http://127.0.0.1:' . $port . '/hook';
            }
            usleep( 100000 );
        }
        $this->fail( 'the receiving end point does not answer: ' . @file_get_contents( $this->dir . '/server.log' ) );
    }

    /** WQ-01, WQ-02 */
    public function testAQueuedDeliveryIsRunByAWorkerAndArrivesSigned()
    {
        $url = $this->startReceiver();
        $secret = bin2hex( random_bytes( 24 ) );
        $endpoint = expGraphQLWebhooks::endpoint( $this->name, array( 'URL' => $url, 'Delivery' => 'queue', 'Events' => array( 'publish' ) ) );
        $this->assertSame( '', $endpoint['problem'] );
        $webhooks = new expGraphQLWebhooks( $this->dir . '/webhooks', new expGraphQLEvents( $this->dir . '/events', 1048576, 3 ),
                                            array( $this->name => $endpoint ), array( 'MaxAttempts' => 3, 'Timeout' => 10 ) );
        $name = $this->name;
        $webhooks->secretReader = function ( $secretName ) use ( $secret, $name ) {
            return $secretName === expGraphQLWebhooks::defaultSecretName( $name ) ? $secret : null;
        };
        $this->assertTrue( $webhooks->queueAvailable(), 'expqueue takes deliveries here' );

        // the resource is paused while the job is queued: no other worker of the installation can claim it
        $resource = 'graphql-webhook:' . $this->name;
        $this->assertTrue( expQueue::pause( 'resource', $resource ) );
        $webhooks->dispatch();
        $journal = new expGraphQLEvents( $this->dir . '/events', 1048576, 3 );
        $journal->append( array( array( 'event' => 'publish', 'objectId' => 4242, 'classIdentifier' => 'article', 'classId' => 2,
                                        'sectionId' => 1, 'ownerId' => 14, 'nodeIds' => array( 4342 ), 'parentNodeIds' => array( 2 ),
                                        'pathStrings' => array( '/1/2/4342/' ), 'language' => 'eng-GB', 'languages' => array( 'eng-GB' ),
                                        'name' => 'Queue live test' ) ) );
        $this->assertSame( 1, $webhooks->dispatch()['queued'], 'WQ-01: one delivery' );
        $this->assertSame( array(), $webhooks->outbox(), 'WQ-01: nothing in the outbox' );

        $rows = expQueue::db()->arrayQuery( "SELECT id, type, state, payload FROM expqueue_job WHERE resource_key = '"
                                            . expQueue::db()->escapeString( $resource ) . "'" );
        $this->assertCount( 1, $rows, 'WQ-01: one job' );
        $this->jobs[] = (int)$rows[0]['id'];
        $this->assertSame( expGraphQLWebhooks::JOB_TYPE, $rows[0]['type'] );
        $payload = json_decode( $rows[0]['payload'], true );
        $this->assertSame( $this->name, $payload['endpoint'] );
        $this->assertSame( 4242, $payload['event']['objectId'] );
        $this->assertStringNotContainsString( $secret, $rows[0]['payload'], 'WQ-01: never the secret' );

        // the worker: only this resource, one job; it runs the job with these webhooks (their secret reader)
        expGraphQLWebhookQueueHandler::$webhooks = $webhooks;
        $this->assertTrue( expQueue::resume( 'resource', $resource ) );
        $worker = new expQueueWorker( array( 'resources' => array( $resource ), 'once' => true, 'max_seconds' => 60, 'origin' => 'cli' ) );
        $stats = $worker->run();
        $this->assertSame( 1, (int)$stats['jobs'], 'WQ-02: the worker ran one job: ' . json_encode( $stats ) );

        $job = expQueue::fetch( (int)$rows[0]['id'] );
        $this->assertInstanceOf( 'expQueueJob', $job );
        $this->assertSame( expQueueJob::STATE_DONE, $job->attribute( 'state' ), 'WQ-02: done' );
        $this->assertSame( 1, (int)$job->attribute( 'attempts' ), 'WQ-02: one attempt' );

        $lines = file_exists( $this->dir . '/requests.jsonl' ) ? file( $this->dir . '/requests.jsonl', FILE_IGNORE_NEW_LINES ) : array();
        $this->assertCount( 1, $lines, 'WQ-02: one request reached the end point' );
        $request = json_decode( $lines[0], true );
        $headers = array_change_key_case( $request['headers'], CASE_LOWER );
        $this->assertSame( 'POST', $request['method'] );
        $this->assertSame( '/hook', $request['path'] );
        $this->assertSame( $payload['id'], $headers['x-exponential-delivery'] );
        $this->assertSame( '', expGraphQLWebhooks::verify( $secret, $headers['x-exponential-timestamp'], $request['body'], $headers['x-exponential-signature'] ),
                           'WQ-02: the signature verifies with the end point\'s secret' );
        $this->assertNotSame( '', expGraphQLWebhooks::verify( 'another secret', $headers['x-exponential-timestamp'], $request['body'], $headers['x-exponential-signature'] ) );
        $body = json_decode( $request['body'], true );
        $this->assertSame( 4242, $body['data']['contentEvent']['objectId'] );
        $this->assertSame( 'sent', array_column( $webhooks->recent( 5 ), 'result' )[0] ?? null, 'WQ-02: the delivery log' );
    }
}
