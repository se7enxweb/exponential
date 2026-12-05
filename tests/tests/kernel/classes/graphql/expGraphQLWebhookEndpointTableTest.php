<?php
/**
 * Webhook end points kept in the database (exp_webhook_endpoint, expGraphQLWebhookEndpoint) beside those of
 * graphql.ini, without a database: a row's settings round trip, the source of an end point, the API refusing to
 * change an end point of graphql.ini (409 ini_endpoint) and answering source and readOnly, nothing read while the
 * table does not exist, and the table in the kernel schema of every engine, the update files and the upgrade step.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLWebhookEndpointTableTest extends PHPUnit\Framework\TestCase
{
    const COLUMNS = array( 'created', 'creator_id', 'enabled', 'id', 'modified', 'modifier_id', 'name', 'secret', 'settings', 'url' );

    private static function root()
    {
        return dirname( __DIR__, 5 );
    }

    private static function read( $file )
    {
        return (string)file_get_contents( self::root() . '/' . $file );
    }

    protected function tearDown(): void
    {
        expGraphQLWebhookEndpoint::$tableForTest = null;
        expApiWebhookOperations::$factory = null;
    }

    public function testARowKeepsTheSettingsOfAnEndPointButNeverASecret()
    {
        $settings = array( 'URL' => 'https://shop.example.com/in', 'Events' => array( 'publish', 'trash' ), 'ClassList' => array( 'article' ),
                           'SubtreeList' => array( '2', '43' ), 'SiteAccessList' => array( 'eng' ), 'Secret' => 'graphql.webhook.shop',
                           'Delivery' => 'queue', 'Enabled' => 'disabled', 'Source' => 'table' );
        $endpoint = expGraphQLWebhooks::endpoint( 'shop', $settings );
        $row = new expGraphQLWebhookEndpoint( array() );
        $row->fromEndpoint( $settings, $endpoint );
        $this->assertSame( 'shop', $row->attribute( 'name' ) );
        $this->assertSame( 'graphql.webhook.shop', $row->attribute( 'secret' ), 'the NAME of the secret in the store' );
        $this->assertSame( 0, $row->attribute( 'enabled' ) );
        $again = expGraphQLWebhooks::endpoint( 'shop', $row->toSettings() );
        foreach ( array( 'url', 'events', 'siteAccesses', 'classes', 'subtrees', 'secret', 'payload', 'delivery', 'enabled', 'problem' ) as $key )
            $this->assertSame( $endpoint[$key], $again[$key], $key );
        $this->assertSame( 'table', $again['source'] );
        $this->assertSame( array( 'Events', 'SiteAccessList', 'ClassList', 'SubtreeList', 'Payload', 'Delivery' ),
                           array_keys( json_decode( $row->attribute( 'settings' ), true ) ), 'filters only: no secret value, no URL twice' );
        $query = expGraphQLWebhooks::endpoint( 'search', array( 'URL' => 'https://s.example.com/', 'Payload' => 'query', 'Query' => 'q1', 'QueryUser' => 'reader' ) );
        $row = new expGraphQLWebhookEndpoint( array() );
        $row->fromEndpoint( array(), $query );
        $this->assertSame( array( 'q1', 'reader', 1 ), array( $row->toSettings()['Query'], $row->toSettings()['QueryUser'], $row->attribute( 'enabled' ) ) );
    }

    public function testAnEndPointOfTheSettingsIsIniAndNothingIsReadWithoutTheTable()
    {
        $this->assertSame( 'ini', expGraphQLWebhooks::endpoint( 'front', array( 'URL' => 'https://a.example.com/' ) )['source'] );
        $this->assertSame( 'ini', expGraphQLWebhooks::endpoint( 'front', array( 'URL' => 'https://a.example.com/', 'Source' => 'other' ) )['source'] );
        expGraphQLWebhookEndpoint::$tableForTest = false;
        $this->assertSame( array(), expGraphQLWebhookEndpoint::fetchList() );
        $this->assertNull( expGraphQLWebhookEndpoint::fetchByName( 'front' ) );
        $this->assertSame( array(), expGraphQLWebhooks::tableEndpoints() );
        $this->assertSame( array(), expGraphQLWebhooks::shadowed() );
        $report = expGraphQLWebhooks::importIni( array( 'front' ), false );
        $this->assertSame( 'not_written', $report['front']['state'], 'no import without the table' );
        $this->assertStringContainsString( 'exp:upgrade', $report['front']['error'] );
    }

    public function testTheApiNeverChangesAnEndPointOfTheSettings()
    {
        $endpoints = array( 'front' => expGraphQLWebhooks::endpoint( 'front', array( 'URL' => 'https://a.example.com/' ) ),
                            'shop' => expGraphQLWebhooks::endpoint( 'shop', array( 'URL' => 'https://b.example.com/', 'Source' => 'table' ) ) );
        expApiWebhookOperations::$factory = function () use ( $endpoints ) {
            return new expGraphQLWebhooks( self::root() . '/var/tmp/webhook-endpoint-table-test', new expGraphQLEvents( self::root() . '/var/tmp/webhook-endpoint-table-test/journal' ), $endpoints );
        };
        $call = new expApiOperationCall( array(), new eZUser( array( 'contentobject_id' => 14 ) ), null, false );
        foreach ( array( 'update' => array( 'name' => 'front', 'enabled' => false ), 'delete' => array( 'name' => 'front' ) ) as $handler => $input )
        {
            try
            {
                expApiWebhookOperations::$handler( $input, $call );
                $this->fail( "$handler changed an end point of graphql.ini" );
            }
            catch ( expApiProblem $p )
            {
                $this->assertSame( 409, $p->status, $handler );
                $this->assertSame( 'ini_endpoint', $p->problemCode, $handler );
                $this->assertStringContainsString( '--import=front', $p->getMessage() );
            }
        }
        $ini = expApiWebhookOperations::endpointAnswer( $endpoints['front'], array(), false );
        $table = expApiWebhookOperations::endpointAnswer( $endpoints['shop'], array(), false );
        $this->assertSame( array( 'ini', true ), array( $ini['source'], $ini['readOnly'] ) );
        $this->assertSame( array( 'table', false ), array( $table['source'], $table['readOnly'] ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiWebhookOperations() ),
                                                   expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        foreach ( array( 'webhooks.update', 'webhooks.delete' ) as $id )
            $this->assertContains( 'ini_endpoint', $catalogue->operation( $id )['problems'][409], "$id names the problem" );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( $table ), true ),
                                                                       $catalogue->resolvable( $catalogue->operation( 'webhooks.get' )['output'] ) ) );
    }

    public function testTheTableInTheKernelSchema()
    {
        $schema = expKernelTableSchema::read( self::root() . '/share/db_schema.dba' );
        $this->assertArrayHasKey( 'exp_webhook_endpoint', $schema );
        $fields = array_keys( $schema['exp_webhook_endpoint']['fields'] );
        sort( $fields );
        $this->assertSame( self::COLUMNS, $fields );
        $this->assertSame( array( 'type' => 'unique', 'fields' => array( 'name' ) ), $schema['exp_webhook_endpoint']['indexes']['exp_webhook_endpoint_name'] );
        $this->assertSame( array( 'id' ), $schema['exp_webhook_endpoint']['indexes']['PRIMARY']['fields'] );
        foreach ( array_keys( $schema['exp_webhook_endpoint']['indexes'] ) as $index )
            $this->assertLessThanOrEqual( 30, strlen( $index ), 'Oracle names' );
        $definition = array_keys( expGraphQLWebhookEndpoint::definition()['fields'] );
        sort( $definition );
        $this->assertSame( self::COLUMNS, $definition, 'the persistent object has the columns of the schema' );
    }

    public function testEveryEngineFileAndTheUpgradeStep()
    {
        $files = array( 'kernel/sql/mysql/kernel_schema.sql', 'kernel/sql/postgresql/kernel_schema.sql', 'kernel/sql/sqlite/schema.sql',
                        'kernel/sql/duckdb/kernel_schema.sql', 'kernel/sql/monetdb/kernel_schema.sql', 'kernel/sql/db2/kernel_schema.sql',
                        'kernel/sql/informix/kernel_schema.sql', 'update/database/mysql/6.0/dbupdate-6.0.0-6.0.15.sql',
                        'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql', 'update/database/sqlite/6.0/dbupdate-6.0.0-6.0.15.sql' );
        foreach ( $files as $file )
        {
            $sql = self::read( $file );
            $this->assertSame( 1, preg_match( '/CREATE (?:COLUMN )?TABLE (?:IF NOT EXISTS )?`?exp_webhook_endpoint`? \((.*?)\n\s*\)/s', $sql, $m ), $file );
            foreach ( self::COLUMNS as $column )
                $this->assertMatchesRegularExpression( '/^\s*,?\s*`?' . $column . '`? /m', $m[1], "$file $column" );
            $this->assertMatchesRegularExpression( '/exp_webhook_endpoint_name/i', $sql, "$file the unique name" );
        }
        $this->assertStringContainsString( "table_name = 'exp_webhook_endpoint'", self::read( 'update/database/postgresql/6.0/dbupdate-6.0.0-6.0.15.sql' ), 'guarded' );
        $this->assertStringContainsString( "SELECT setval('exp_webhook_endpoint_id_seq',max(id)+1) FROM exp_webhook_endpoint;", self::read( 'kernel/sql/postgresql/setval.sql' ) );
        $this->assertStringContainsString( "SELECT setval('exp_webhook_endpoint_id_seq', max(id)) , 'exp_webhook_endpoint' as tablename FROM exp_webhook_endpoint;",
                                           self::read( 'kernel/sql/postgresql/sequence.sql.template' ) );

        $step = new expUpgradeStepWebhookEndpointTable();
        $this->assertSame( '6.0.15-webhook-endpoint-table', $step->id() );
        $this->assertSame( array( 'exp_webhook_endpoint' ), $step->tables() );
        $this->assertSame( 'database', $step->stage() );
        preg_match_all( '/^StepList\[\]=(\w+)/m', self::read( 'settings/upgrade.ini' ), $list );
        $mine = array_search( 'expUpgradeStepWebhookEndpointTable', $list[1], true );
        $this->assertNotFalse( $mine );
        $this->assertLessThan( array_search( 'expUpgradeStepKernelTables', $list[1], true ), $mine );
    }

    public function testTheCronjobAndTheJournalAskForAnyEndPoint()
    {
        $this->assertStringContainsString( '\\expGraphQLWebhooks::hasEndpoints()', self::read( 'kernel/private/classes/cronjobs/graphqlwebhooks.php' ) );
        $this->assertStringContainsString( 'expGraphQLWebhooks::hasEndpoints()', self::read( 'kernel/classes/graphql/expgraphqleventlistener.php' ) );
        $console = self::read( 'kernel/private/classes/commands/expgraphqlwebhooks.php' );
        $this->assertStringContainsString( '[import;]', $console );
        $this->assertStringContainsString( '\\expGraphQLWebhooks::importIni( $name === null ? null : array( $name ), !$apply )', $console, 'a dry run unless --apply' );
    }
}

?>
