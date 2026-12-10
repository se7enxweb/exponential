<?php
require_once __DIR__ . '/expWorkflowDatabaseTestCase.php';
#[\PHPUnit\Framework\Attributes\Group('database')]
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * A signed callback through the service with the kernel ports, against the throwaway database.
 * D:add-workflow-inbound-callbacks/6, /7
 *
 * @group database
 */
class expWorkflowCallbackEndToEndTest extends expWorkflowDatabaseTestCase
{
    const KEY = 'callback-test-key-0123456789abcdef-0123456789';
    const SECRET = 'hook-test-secret-0123456789abcdef-abcdef';
    const NOW = 1800000000;

    private $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $db = eZDB::instance();
        list( $created, $errors ) = expWorkflowSchema::ensure( $db );
        self::assertSame( array(), $errors );
        foreach ( array( 'expwf_callback', 'expwf_history', 'expwf_instance', 'expwf_definition', 'expwf_hook' ) as $table )
            $db->query( "DELETE FROM $table" );
        $this->dir = sys_get_temp_dir() . '/expwf-cb-' . bin2hex( random_bytes( 4 ) );
    }

    protected function tearDown(): void
    {
        // Limiter counters (<dir>/xx/<sha1>), failure counters (<dir>/fail/xx/<sha1>) and their directories.
        foreach ( array_merge( (array) glob( $this->dir . '/*/*' ), (array) glob( $this->dir . '/fail/*/*' ) ) as $file )
            is_file( $file ) && @unlink( $file );
        foreach ( array_merge( (array) glob( $this->dir . '/fail/*' ), array( $this->dir . '/fail' ), (array) glob( $this->dir . '/*' ) ) as $sub )
            is_dir( $sub ) && @rmdir( $sub );
        @rmdir( $this->dir );
        parent::tearDown();
    }

    private function definition(): expWorkflowDefinition
    {
        return new expWorkflowDefinition( array(
            'identifier' => 'expwf_cb', 'name' => 'Callback', 'start' => 'start',
            'stages' => array( array( 'id' => 'start', 'kind' => 'draft' ), array( 'id' => 'waiting', 'kind' => 'waiting' ),
                               array( 'id' => 'done', 'kind' => 'draft' ) ),
            'transitions' => array(
                array( 'id' => 'agency_ok', 'from' => 'waiting', 'to' => 'done', 'by' => 'callback', 'hook' => 'agency', 'expires' => 'P7D' ),
                // A way on from `done`, so the instance keeps running there (a final stage would end it: 401).
                array( 'id' => 'again', 'from' => 'done', 'to' => 'start', 'by' => 'person' ),
            ),
        ) );
    }

    /** @return array instance, token, expires_at */
    private function fixture(): array
    {
        $db = eZDB::instance();
        expWorkflowStateSync::ensure( $this->definition() );
        $db->query( "INSERT INTO expwf_definition (identifier, def_version, status, name, body, creator_id, created, modified) VALUES ('expwf_cb', 1, 'published', 'Callback', '"
            . $db->escapeString( $this->definition()->toJson() ) . "', 14, 1000, 1000)" );
        $definitionId = (int) $db->lastSerialID( 'expwf_definition', 'id' );
        $db->query( "INSERT INTO expwf_hook (name, url, secret_ref, events, payload_tpl, enabled, created, modified) VALUES ('agency', 'https://example.org/h', 'agency-secret', '[]', '', 1, 0, 0)" );

        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14 );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => 2, 'class_identifier' => 'folder',
            'creator_id' => 14, 'attributes' => array( 'name' => 'Callback ' . uniqid() ) ) );
        self::assertInstanceOf( eZContentObject::class, $object );
        $instance = new expWorkflowInstance();
        $instance->uuid = bin2hex( random_bytes( 16 ) );
        $instance->definitionId = $definitionId;
        $instance->objectId = (int) $object->attribute( 'id' );
        $instance->version = (int) $object->attribute( 'current_version' );
        $instance->stage = 'waiting';
        $instance->entered = self::NOW - 100;
        $instance->created = $instance->modified = self::NOW - 100;
        $instance = ( new expWorkflowDbInstanceRepository() )->insert( $instance );
        $expiresAt = expWorkflowCallbackOffer::expiresAt( (int) $instance->entered, 'P7D' );
        $token = expWorkflowCallbackToken::make( self::KEY, (string) $instance->uuid, 'agency_ok', (int) $instance->entered, $expiresAt );
        return array( $instance, $token, $expiresAt );
    }

    private function request( $instance, $token, $expiresAt ): array
    {
        $ports = new expWorkflowKernelCallbackPorts( array( 'enabled' => 'enabled', 'key' => self::KEY,
            'secrets' => new expWorkflowWebhookSecret( array( 'agency-secret' => self::SECRET ) ), 'rateDirectory' => $this->dir ) );
        $body = json_encode( array( 'transition' => 'agency_ok', 'token' => $token, 'expires_at' => $expiresAt, 'note' => 'Checked' ) );
        $headers = array( 'X-Expworkflow-Timestamp' => (string) self::NOW,
            'X-Expworkflow-Signature' => 'sha256=' . hash_hmac( 'sha256', self::NOW . '.' . $body, self::SECRET ),
            'X-Expworkflow-Request-Id' => 'req-1' );
        return ( new expWorkflowCallbackService( $ports ) )->handle( 'POST', '203.0.113.7', $headers, $body, (string) $instance->uuid, self::NOW );
    }

    private function historyRows( $instanceId ): array
    {
        return eZDB::instance()->arrayQuery( 'SELECT fired_by, user_id, note, job_uuid FROM expwf_history WHERE instance_id = ' . (int) $instanceId );
    }

    /** Scenarios: Agency delivers; History after a callback. */
    public function testSignedCallbackMovesTheStageAndRecordsIt(): void
    {
        list( $instance, $token, $expiresAt ) = $this->fixture();
        $answer = $this->request( $instance, $token, $expiresAt );
        self::assertSame( 200, $answer['status'], $answer['reason'] );
        self::assertSame( json_encode( array( 'result' => 'fired', 'instance' => $instance->uuid, 'stage' => 'done' ) ), $answer['body'] );
        $current = ( new expWorkflowDbInstanceRepository() )->loadByUuid( $instance->uuid );
        self::assertSame( 'done', $current->stage );
        $rows = $this->historyRows( $instance->id );
        $callbacks = array_values( array_filter( $rows, static function ( $r ) { return $r['fired_by'] === 'callback'; } ) );
        self::assertCount( 1, $callbacks );
        self::assertSame( 'Checked', $callbacks[0]['note'] );
        self::assertSame( 'req-1', $callbacks[0]['job_uuid'] );
        self::assertSame( 0, (int) $callbacks[0]['user_id'] );
    }

    /** The same request again: the stage was left, 409, and no second history row. */
    public function testTheSameRequestAgainIsRefused(): void
    {
        list( $instance, $token, $expiresAt ) = $this->fixture();
        self::assertSame( 200, $this->request( $instance, $token, $expiresAt )['status'] );
        $before = count( $this->historyRows( $instance->id ) );
        $answer = $this->request( $instance, $token, $expiresAt );
        self::assertSame( 409, $answer['status'] );
        self::assertSame( expWorkflowCallbackService::NOT_VALID, $answer['body'] );
        self::assertCount( $before, $this->historyRows( $instance->id ), 'no second row' );
    }
}
