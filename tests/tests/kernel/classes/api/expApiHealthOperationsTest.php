<?php
/**
 * The set health (doc/eng-us/headless/health-and-status.md): valid descriptors, who sees which operation, the answers
 * fitting their schemas, and ready answering 503 with the checks only for users with setup/system_info.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose policies a test sets. */
class expApiHealthTestUser extends eZUser
{
    public $grants;
    public $anonymous;

    public function __construct( array $grants, $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14 ) );
        $this->grants = $grants;
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        $key = $module . '/' . $function;
        return array( 'accessWord' => isset( $this->grants[$key] ) ? $this->grants[$key] : 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiHealthOperationsTest extends PHPUnit\Framework\TestCase
{
    /**
     * @return expApiOperationCatalogue
     */
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiHealthOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    /**
     * @param expApiOperationCatalogue $catalogue
     * @param string $id
     * @param mixed $answer
     * @return string[] the failed checks of the answer against the output schema
     */
    protected static function check( expApiOperationCatalogue $catalogue, $id, $answer )
    {
        $operation = $catalogue->operation( $id );
        return expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $operation['output'] ) );
    }

    public function testTheSetIsValidAndRegistered()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'health.live', 'health.ready', 'health.status' ), array_values( array_filter( array_keys( $catalogue->operations() ),
            function ( $id ) { return strpos( $id, 'health.' ) === 0; } ) ) );
        $this->assertContains( 'expApiHealthOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'health', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'healthReady', $document['paths']['/health/ready']['get']['operationId'] );
    }

    public function testStatusIsForSystemInfoAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $anonymous = new expApiHealthTestUser( array(), true );
        $admin = new expApiHealthTestUser( array( 'setup/system_info' => 'yes' ) );
        $this->assertSame( array( 'health.live', 'health.ready' ), array_values( array_filter( array_keys( $catalogue->visibleTo( $anonymous, true )->operations() ),
            function ( $id ) { return strpos( $id, 'health.' ) === 0; } ) ) );
        $this->assertNotNull( $catalogue->visibleTo( $admin, false )->operation( 'health.status' ) );
        $this->assertNull( $catalogue->visibleTo( $admin, true )->operation( 'health.status' ), 'internal: not for a public read key' );
    }

    /** Skips without a database to read (the DB-less run of CI): the status builds the OpenAPI document of the content classes it holds. */
    private static function requireDatabase()
    {
        try
        {
            if ( eZDB::instance()->isConnected() )
                return;
            $reason = 'needs a database';
        }
        catch ( Throwable $e )
        {
            $reason = 'needs a database: ' . $e->getMessage();
        }
        self::markTestSkipped( $reason );
    }

    public function testLiveAndStatusAnswerTheirSchemas()
    {
        self::requireDatabase();
        $catalogue = self::catalogue();
        $admin = new expApiHealthTestUser( array( 'setup/system_info' => 'yes' ) );
        $call = new expApiOperationCall( array(), $admin, null, false );
        $live = expApiHealthOperations::live( array(), $call );
        $this->assertSame( 'ok', $live['status'] );
        $this->assertSame( array(), self::check( $catalogue, 'health.live', $live ) );
        $status = expApiHealthOperations::status( array(), $call );
        $this->assertSame( array(), self::check( $catalogue, 'health.status', $status ) );
        $this->assertSame( PHP_VERSION, $status['php'] );
        $this->assertSame( array( 'database', 'var', 'cache', 'storage' ), array_column( $status['checks'], 'name' ) );
        $this->assertNotEmpty( $status['extensions'] );
    }

    public function testReadyGivesTheChecksOnlyToSystemInfo()
    {
        $catalogue = self::catalogue();
        foreach ( array( array( new expApiHealthTestUser( array(), true ), true, false ),
                         array( new expApiHealthTestUser( array( 'setup/system_info' => 'yes' ) ), false, true ) ) as $case )
        {
            list( $user, $public, $detailed ) = $case;
            $call = new expApiOperationCall( array(), $user, null, $public );
            try
            {
                $ready = expApiHealthOperations::ready( array(), $call );
                $this->assertSame( array(), self::check( $catalogue, 'health.ready', $ready ) );
                $this->assertSame( $detailed, $ready['checks'] !== array() );
            }
            catch ( expApiProblem $problem )
            {
                // no database in this run: 503, with the checks only for the detailed view
                $this->assertSame( array( 503, 'unavailable' ), array( $problem->status, $problem->problemCode ) );
                $this->assertSame( $detailed, isset( $problem->document()['checks'] ) );
            }
        }
    }
}

?>
