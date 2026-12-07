<?php
/**
 * The set migration (expApiMigrationOperations) against the hand-written GraphQL fields it takes over
 * (expMigrationGraphQLExtension): the same root fields with the same arguments, defaults, descriptions and types, the
 * same Migration* types printed byte for byte, the same answers to the same queries, answers inside the output schemas,
 * one definition only while the set is switched on, and off by default. Also the name a descriptor may keep, and the
 * job events the set bulk declares (expContentJobEvents). No database: a service of fixture data.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

class expApiMigrationFixtureService extends expMigrationService
{
    /** @var int how often status() was asked */
    public $reports = 0;

    public function mayRead( $user = null ) { return true; }

    public function status()
    {
        $this->reports++;
        return expMigrationService::statusOf( array(
            'environment' => 'staging', 'engine' => 'postgresql', 'table' => true, 'lock' => null, 'warnings' => array( 'w1' ), 'errors' => array(),
            'migrations' => array(
                array( 'id' => '6.0.15-migration-tables', 'source' => 'kernel', 'description' => 'The tables', 'stage' => 'database', 'file' => 'kernel/x.php',
                       'state' => 'done', 'detail' => '', 'changed' => false, 'record' => array( 'state' => 'done', 'run_id' => 'r1', 'finished_at' => '2026-11-01T10:00:00+00:00' ) ),
                array( 'id' => '20261108100000_news', 'source' => 'site', 'description' => 'News', 'stage' => 'migration', 'file' => 'migrations/20261108100000_news.yml',
                       'state' => 'pending', 'detail' => '', 'changed' => true, 'record' => null ),
            ),
            'orphans' => array(), 'runs' => array(),
        ) );
    }

    public function runs( $limit = 20, $offset = 0 )
    {
        return array( self::fixtureRun() );
    }

    public function run( $runId )
    {
        return $runId === 'r1' ? self::fixtureRun() + array( 'migrations' => array( expMigrationService::record( expMigrationRecord::normalize(
            array( 'source' => 'kernel', 'migration_id' => '6.0.15-migration-tables', 'state' => 'done', 'duration_ms' => 12, 'engine' => 'postgresql' ), expMigrationRecord::COLUMNS ) ) ) )
            : null;
    }

    public static function fixtureRun()
    {
        return array( 'run_id' => 'r1', 'state' => 'done', 'started_at' => '2026-11-01T09:59:00+00:00', 'finished_at' => '2026-11-01T10:00:00+00:00',
                      'run_by' => 'cli www-data', 'environment' => 'staging', 'caption_pre' => 'c1', 'caption_post' => '', 'commit_id' => '', 'tag_name' => '',
                      'push_state' => '', 'message' => '' );
    }
}

class expApiMigrationOperationsTest extends PHPUnit\Framework\TestCase
{
    const FIELDS = array( 'migrationStatus', 'migrations', 'migrationRuns', 'migrationRun' );

    const QUERY = '{ migrationStatus { pending failed orphans total ready environment engine lock warnings errors }
                     all: migrations { id source description stage file state detail changed runId finishedAt }
                     pending: migrations(state: "pending") { id } site: migrations(source: "site", state: null) { id }
                     migrationRuns(limit: 5) { id state startedAt finishedAt runBy environment captionBefore captionAfter commitId tagName pushState message migrations { id } }
                     migrationRun(id: "r1") { id migrations { id source state file startedAt finishedAt durationMs runBy engine message } }
                     none: migrationRun(id: "r9") { id } }';

    protected function setUp(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        expApiMigrationOperations::$service = new expApiMigrationFixtureService();
    }

    protected function tearDown(): void
    {
        expApiMigrationOperations::$service = null;
        expMigrationGraphQLExtension::$handWritten = null;
        expApiOperationCatalogue::reset();
    }

    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiMigrationOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    /** @return expGraphQLSchemaBuilder of the hand-written fields, or of the set */
    protected static function builder( $handWritten )
    {
        $extension = $handWritten ? new expMigrationGraphQLExtension( expApiMigrationOperations::$service )
                                  : new expApiOperationGraphQLExtension( self::catalogue(), array( null, false ) );
        return new expGraphQLSchemaBuilder( expGraphQLClassCatalogue::filtered( array(), array() ), new expGraphQLNaming( 'identifier' ), array( $extension ) );
    }

    protected static function signature( $field )
    {
        $lines = array( $field->name . ': ' . $field->getType() . ' | ' . $field->description . ' | ' . ( $field->deprecationReason ?? '' ) );
        foreach ( $field->args as $arg )
            $lines[] = '  ' . $arg->name . ': ' . $arg->getType() . ' | ' . $arg->description . ' | ' . ( $arg->defaultValueExists() ? json_encode( $arg->defaultValue ) : '-' );
        return implode( "\n", $lines );
    }

    protected static function migrationTypes( $schema )
    {
        $types = array();
        foreach ( $schema->getTypeMap() as $name => $type )
            if ( strpos( $name, 'Migration' ) === 0 )
                $types[$name] = GraphQL\Utils\SchemaPrinter::printType( $type );
        ksort( $types );
        return $types;
    }

    protected static function execute( $handWritten )
    {
        $builder = self::builder( $handWritten );
        $context = new expGraphQLContext( new eZUser( array( 'contentobject_id' => 14, 'login' => 'admin' ) ), expGraphQLContext::AUTH_CONSOLE,
                                          new expGraphQLRepository( $builder->catalogue() ) );
        $context->requestId = 'req-' . ( $handWritten ? 'a' : 'b' );
        return ( new expGraphQLServer( $builder ) )->execute( self::QUERY, null, null, $context );
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'migration', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiMigrationOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $names = array();
        foreach ( $catalogue->operations() as $operation )
        {
            $names[] = $operation['name'];
            $this->assertSame( array( 'migration', 'read' ), $operation['policy'], $operation['id'] );
            $this->assertTrue( $operation['internal'], $operation['id'] );
            $this->assertSame( 'query', $operation['kind'], $operation['id'] . ': no mutation' );
        }
        sort( $names );
        $expected = self::FIELDS;
        sort( $expected );
        $this->assertSame( $expected, $names );
        $this->assertSame( '/migration', $catalogue->operation( 'migration.list' )['path'] );
        $this->assertFalse( expMigrationGraphQLExtension::servedByTheContract(), 'the hand-written fields serve while the set is off' );
        $this->assertTrue( ( new expMigrationGraphQLExtension( expApiMigrationOperations::$service ) )->isAvailable() );
        expMigrationGraphQLExtension::$handWritten = false;
        $this->assertFalse( ( new expMigrationGraphQLExtension( expApiMigrationOperations::$service ) )->isAvailable(), 'steps aside while the set serves' );
    }

    public function testTheFieldsAndTypesAreThoseOfTheHandWrittenExtension()
    {
        $before = self::builder( true )->schema();
        $after = self::builder( false )->schema();
        foreach ( self::FIELDS as $name )
            $this->assertSame( self::signature( $before->getQueryType()->getField( $name ) ), self::signature( $after->getQueryType()->getField( $name ) ), $name );
        $typesBefore = self::migrationTypes( $before );
        $this->assertSame( array( 'Migration', 'MigrationRun', 'MigrationRunEntry', 'MigrationStatus' ), array_keys( $typesBefore ) );
        $this->assertSame( $typesBefore, self::migrationTypes( $after ), 'every Migration* type, printed' );
    }

    public function testTheSameQueryGetsTheSameAnswerInsideTheContract()
    {
        $before = self::execute( true );
        $this->assertArrayNotHasKey( 'errors', $before, json_encode( $before ) );
        $after = self::execute( false );
        $this->assertSame( $before['data'], $after['data'] );
        $this->assertSame( 'r1', $after['data']['migrationRun']['id'] );
        $this->assertNull( $after['data']['none'] );
        $this->assertSame( array( array( 'id' => '20261108100000_news' ) ), $after['data']['site'] );

        // REST shows the same shapes; every answer is inside its output schema
        $catalogue = self::catalogue();
        foreach ( array( 'migration.status' => array(), 'migration.list' => array( 'state' => 'done' ), 'migration.runs' => array( 'limit' => 2 ),
                         'migration.run' => array( 'id' => 'r1' ) ) as $id => $input )
        {
            $call = new expApiOperationCall( $catalogue->operation( $id ), new eZUser( array( 'contentobject_id' => 14 ) ), null, false, expApiOperationCall::TRANSPORT_CONSOLE );
            $answer = $catalogue->run( $id, $input, $call );
            $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $answer ), true ), $catalogue->resolvable( $catalogue->operation( $id )['output'] ) ), $id );
        }
        $rest = new expApiOperationCall( $catalogue->operation( 'migration.run' ), new eZUser( array( 'contentobject_id' => 14 ) ), null, false, expApiOperationCall::TRANSPORT_REST );
        try
        {
            expApiMigrationOperations::run( array( 'id' => 'r9' ), $rest );
            $this->fail( 'REST answers a missing run with 404' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 404, $problem->status );
        }
    }

    public function testANameMustStartWithTheSetAndBeFree()
    {
        $this->assertSame( 'migrations', self::catalogue()->operation( 'migration.list' )['name'] );
        list( $operation, $errors ) = expApiOperation::normalise( array( 'id' => 'migration.list', 'name' => 'listMigrations', 'http' => array( 'GET', '' ),
                                                                         'summary' => 'x', 'output' => array( 'type' => 'string' ), 'policy' => 'public',
                                                                         'handler' => 'strlen' ), 'migration', array() );
        $this->assertNull( $operation );
        $this->assertStringContainsString( 'name must be lower camel case and start with migration', implode( "\n", $errors ) );
        $twice = new expApiMigrationTwiceProvider();
        $catalogue = new expApiOperationCatalogue( array( $twice ) );
        $this->assertStringContainsString( 'the name migrationStatus is taken', implode( "\n", $catalogue->errors() ) );
        $this->assertTrue( $catalogue->isEmpty() );
    }

    public function testTheBulkSetDeclaresTheJobEvents()
    {
        $kinds = ( new expApiBulkOperations() )->eventKinds();
        $this->assertSame( array( 'job.started', 'job.progress', 'job.finished', 'job.failed' ), array_keys( $kinds ) );
        foreach ( $kinds as $kind => $definition )
        {
            $this->assertSame( '', (string)expGraphQLEventKinds::problem( $kind, $definition ), $kind );
            $this->assertSame( array( 'content', 'jobs' ), $definition['policy'] );
            $this->assertFalse( $definition['object'] );
        }
        $this->assertSame( array( 'jobId' => 'j1', 'type' => 'contentexport', 'state' => 'running', 'done' => 3, 'total' => 10, 'percent' => 30, 'source' => 'content' ),
                           expContentJobEvents::fields( 'j1', 'contentexport', 'running', array( 'done' => 3, 'total' => 10, 'percent' => 30, 'batch' => 1 ) ) );
        $this->assertTrue( expContentJobEvents::progressDue( null, 1 ) );
        $this->assertFalse( expContentJobEvents::progressDue( null, 0 ) );
        $this->assertFalse( expContentJobEvents::progressDue( 10, 14 ) );
        $this->assertTrue( expContentJobEvents::progressDue( 10, 15 ) );
        $this->assertFalse( expContentJobEvents::progressDue( 90, 100 ), 'job.finished says 100' );
        $graphql = new expApiOperationGraphQLExtension( new expApiOperationCatalogue( array( new expApiMigrationOperations(), new expApiBulkTestProvider() ) ), array( null, false ) );
        $this->assertSame( array_keys( $kinds ), array_keys( $graphql->eventKinds() ), 'registered through the GraphQL extension of the catalogue' );
        $registry = expGraphQLEventKinds::fromExtensions( array( $graphql ) );
        $this->assertNotNull( $registry->definition( 'job.progress' ) );
        $this->assertSame( array(), $registry->refused() );
    }
}

/** Two operations with one name. */
class expApiMigrationTwiceProvider extends expApiMigrationOperations
{
    public function operations()
    {
        $operations = parent::operations();
        $operations[1]['name'] = 'migrationStatus';
        return $operations;
    }
}

/** The set bulk, available without job types configured. */
class expApiBulkTestProvider extends expApiBulkOperations
{
    public function isAvailable()
    {
        return true;
    }
}

?>
