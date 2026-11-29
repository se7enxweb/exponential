<?php
/**
 * The ODBC platforms of the generic ODBC driver (lib/ezdb/classes/expodbcplatforms.php): Snowflake, BigQuery,
 * Databricks, Teradata, OpenEdge, FileMaker, Exasol and Ingres, without a database:
 *
 *  OP-01 - every platform is a dialect of expODBCDB, with its engine name, its aliases and its vendor driver
 *  OP-02 - connectionString(): the platform's keywords for server, port and database, its defaults unless the
 *          ConnectionString sets them, Exasol's host:port
 *  OP-03 - quoting: " or `, names folded upper case on Snowflake and Exasol
 *  OP-04 - escaping: backslash escapes on Snowflake, BigQuery and Databricks, doubled quotes elsewhere, NUL dropped
 *  OP-05 - paging: LIMIT/OFFSET (with each platform's "no limit"), OFFSET/FETCH, Ingres' FETCH FIRST, Teradata's TOP
 *  OP-06 - the helpers: MERGE upserts, group concat, unix time; unsupported ones throw expDBUnsupportedException
 *  OP-07 - CREATE TABLE of a .dba definition: types, identity, key (NOT ENFORCED on BigQuery, none on Databricks),
 *          indexes where they exist (FileMaker's CREATE INDEX ON t.c); ADD COLUMN
 *  OP-08 - catalogue statements: placeholders filled, BigQuery's dataset required and checked
 *  OP-09 - readerType(): the catalogues' type names in the import's vocabulary
 *  OP-10 - exp:odbc:import --keys parsing
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expODBCTestKit.php';

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('ezdb')]
#[\PHPUnit\Framework\Attributes\Group('odbc')]
class expODBCPlatformsTest extends PHPUnit\Framework\TestCase
{
    const PLATFORMS = array( 'snowflake', 'bigquery', 'databricks', 'teradata', 'openedge', 'filemaker', 'exasol', 'ingres' );

    private $saved;

    protected function setUp(): void
    {
        $this->saved = expODBCTestKit::quietDebug();
    }

    protected function tearDown(): void
    {
        expODBCTestKit::restoreDebug( $this->saved );
    }

    /** OP-01 */
    public function testPlatformsAreDialects()
    {
        $this->assertSame( self::PLATFORMS, expODBCPlatforms::names() );
        foreach ( self::PLATFORMS as $platform )
        {
            $this->assertContains( $platform, expODBCDB::ODBC_DIALECTS );
            $this->assertSame( $platform, expODBCDB::engineName( $platform ) );
            $this->assertSame( $platform, expODBCTestKit::unconnected( $platform )->databaseName() );
            $this->assertSame( $platform, expODBCTestKit::unconnected( $platform )->platform() );
            $this->assertNotSame( '', expODBCDB::defaultDriver( $platform, false ), $platform );
            $this->assertNull( expODBCDB::nativeImplementation( $platform ) );
        }
        $this->assertSame( '', expODBCTestKit::unconnected( 'postgresql' )->platform() );
        $this->assertSame( 'databricks', expODBCDB::normalizeDialect( 'Spark' ) );
        $this->assertSame( 'teradata', expODBCDB::normalizeDialect( 'vantage' ) );
        $this->assertSame( 'SnowflakeDSIIDriver', expODBCDB::defaultDriver( 'snowflake', false ) );
        $this->assertSame( 'EXAODBC', expODBCDB::defaultDriver( 'exasol', false ) );
        $this->assertSame( 'EXASolution Driver', expODBCDB::defaultDriver( 'exasol', true ) );
        $this->assertFalse( expODBCPlatforms::has( 'mysql' ) );
        $this->expectException( InvalidArgumentException::class );
        expODBCPlatforms::profile( 'nosuch' );
    }

    /** OP-02 */
    public function testConnectionString()
    {
        $this->assertSame( 'Driver={SnowflakeDSIIDriver};Server=acme-xy12345.snowflakecomputing.com;Database=SALES;Warehouse=WH;Schema=PUBLIC',
                           expODBCDB::connectionString( 'snowflake', array( 'ConnectionString' => 'Warehouse=WH;Schema=PUBLIC' ), 'acme-xy12345.snowflakecomputing.com', 0, 'SALES' ) );
        $this->assertSame( 'Driver={Simba ODBC Driver for Google BigQuery};Catalog=my-project;DefaultDataset=shop;SQLDialect=1;OAuthMechanism=0;Email=sa@p.iam.gserviceaccount.com;KeyFilePath=/etc/exp/bq.json',
                           expODBCDB::connectionString( 'bigquery', array( 'ConnectionString' => 'OAuthMechanism=0;Email=sa@p.iam.gserviceaccount.com;KeyFilePath=/etc/exp/bq.json' ), 'my-project', 0, 'shop' ) );
        // the platform's defaults give way to the same keyword in ConnectionString
        $this->assertSame( 'Driver={Simba Spark ODBC Driver};Host=dbc-1.cloud.databricks.com;Port=443;Schema=default;ThriftTransport=2;AuthMech=3;SparkServerType=3;SSL=0;HTTPPath=/sql/1.0/warehouses/abc',
                           expODBCDB::connectionString( 'databricks', array( 'ConnectionString' => 'SSL=0;HTTPPath=/sql/1.0/warehouses/abc' ), 'dbc-1.cloud.databricks.com', 443, 'default' ) );
        // Exasol's driver has another name on Windows (EXASolution Driver) than on Linux (EXAODBC): this system's
        $this->assertSame( 'Driver={' . ( DIRECTORY_SEPARATOR === '\\' ? 'EXASolution Driver' : 'EXAODBC' ) . '};EXAHOST=exa1:8563;EXASCHEMA=RETAIL',
                           expODBCDB::connectionString( 'exasol', array(), 'exa1', 8563, 'RETAIL' ) );
        $this->assertSame( 'Driver={Teradata Database ODBC Driver 20.00};DBCName=td1;TDMSTPortNumber=1025;Database=dbc;CharacterSet=UTF8;SessionMode=ANSI',
                           expODBCDB::connectionString( 'teradata', array(), 'td1', 1025, 'dbc' ) );
        $this->assertSame( 'Driver={Progress OpenEdge 12.8 Driver};HostName=oe1;PortNumber=20931;DatabaseName=sports2020;DefaultSchema=PUB',
                           expODBCDB::connectionString( 'openedge', array(), 'oe1', 20931, 'sports2020' ) );
        $this->assertSame( 'Driver={FileMaker ODBC};Server=fms1;Database=Contacts',
                           expODBCDB::connectionString( 'filemaker', array(), 'fms1', 0, 'Contacts' ) );
        $this->assertSame( 'Driver={Ingres};Server=@ing1,tcp_ip,II;Database=demodb',
                           expODBCDB::connectionString( 'ingres', array(), '@ing1,tcp_ip,II', 0, 'demodb' ) );
        $this->assertSame( 'Driver={Simba Spark ODBC Driver};Schema=x;ThriftTransport=2;AuthMech=3;SparkServerType=3;Host=h;Port=10000;SSL=0',
                           expODBCDB::connectionString( 'databricks', array( 'ConnectionString' => 'Host=h;Port=10000;SSL=0' ), '', 443, 'x' ) );
        $this->assertSame( 'DSN=snow;Database=SALES', expODBCDB::connectionString( 'snowflake', array( 'DataSourceName' => 'snow' ), '', 0, 'SALES' ) );
    }

    /** OP-03 */
    public function testQuoting()
    {
        $this->assertSame( '"ORDERS"."ID"', expODBCTestKit::unconnected( 'snowflake' )->sqlQuoteIdentifier( 'orders.id' ) );
        $this->assertSame( '"MixedCase"', expODBCTestKit::unconnected( 'snowflake' )->sqlQuoteIdentifier( 'MixedCase' ) );
        $this->assertSame( '"ORDERS"', expODBCTestKit::unconnected( 'exasol' )->sqlQuoteIdentifier( 'orders' ) );
        $this->assertSame( '`shop`.`orders`', expODBCTestKit::unconnected( 'bigquery' )->sqlQuoteIdentifier( 'shop.orders' ) );
        $this->assertSame( '`a``b`', expODBCTestKit::unconnected( 'databricks' )->sqlQuoteIdentifier( 'a`b' ) );
        foreach ( array( 'teradata', 'openedge', 'filemaker', 'ingres' ) as $platform )
            $this->assertSame( '"orders"', expODBCTestKit::unconnected( $platform )->sqlQuoteIdentifier( 'orders' ), $platform );
        $this->assertSame( 'ORDERS', expODBCPlatforms::catalogueName( 'snowflake', 'orders' ) );
        $this->assertSame( 'orders', expODBCPlatforms::catalogueName( 'teradata', 'orders' ) );
    }

    /** OP-04 */
    public function testEscaping()
    {
        $text = "a'b\\c\0d";
        foreach ( array( 'snowflake', 'bigquery', 'databricks' ) as $platform )
            $this->assertSame( "a\\'b\\\\cd", expODBCTestKit::unconnected( $platform )->escapeString( $text ), $platform );
        foreach ( array( 'teradata', 'openedge', 'filemaker', 'exasol', 'ingres' ) as $platform )
            $this->assertSame( "a''b\\cd", expODBCTestKit::unconnected( $platform )->escapeString( $text ), $platform );
        $this->assertSame( "'it\\'s'", expODBCTestKit::unconnected( 'bigquery' )->sqlLiteral( "it's" ) );
    }

    /** OP-05 */
    public function testPaging()
    {
        $sql = 'SELECT a FROM t ORDER BY a';
        $this->assertSame( "$sql\nLIMIT 10 OFFSET 20", expODBCPlatforms::limit( 'snowflake', $sql, 10, 20 ) );
        $this->assertSame( "$sql\nLIMIT NULL OFFSET 5", expODBCPlatforms::limit( 'snowflake', $sql, false, 5 ) );
        $this->assertSame( "$sql\nLIMIT 9223372036854775807 OFFSET 5", expODBCPlatforms::limit( 'bigquery', $sql, false, 5 ) );
        $this->assertSame( "$sql\nLIMIT ALL OFFSET 5", expODBCPlatforms::limit( 'databricks', $sql, false, 5 ) );
        $this->assertSame( "$sql\nLIMIT 3", expODBCPlatforms::limit( 'exasol', $sql, 3, 0 ) );
        $this->assertSame( "$sql\nOFFSET 20 ROWS FETCH NEXT 10 ROWS ONLY", expODBCPlatforms::limit( 'openedge', $sql, 10, 20 ) );
        $this->assertSame( "$sql\nOFFSET 20 ROWS FETCH NEXT 10 ROWS ONLY", expODBCPlatforms::limit( 'filemaker', $sql, 10, 20 ) );
        $this->assertSame( "$sql\nOFFSET 20\nFETCH FIRST 10 ROWS ONLY", expODBCPlatforms::limit( 'ingres', $sql, 10, 20 ) );
        $this->assertSame( "$sql\nFETCH FIRST 10 ROWS ONLY", expODBCPlatforms::limit( 'ingres', $sql, 10, 0 ) );
        $this->assertSame( 'SELECT TOP 30 a FROM t ORDER BY a', expODBCPlatforms::limit( 'teradata', $sql, 10, 20 ) );
        $this->assertSame( 'SELECT DISTINCT TOP 5 a FROM t', expODBCPlatforms::limit( 'teradata', 'SELECT DISTINCT a FROM t', 5, 0 ) );
        $this->assertTrue( expODBCPlatforms::dropsOffset( 'teradata' ) );
        $this->assertFalse( expODBCPlatforms::dropsOffset( 'snowflake' ) );
        $this->assertNull( expODBCPlatforms::limit( 'snowflake', $sql, 0, 0 ) );
        $this->assertSame( $sql, expODBCPlatforms::limit( 'ingres', $sql, false, 0 ) );
        $this->assertSame( "$sql\nLIMIT 10 OFFSET 20", expODBCTestKit::unconnected( 'snowflake' )->pageStatement( $sql, 10, 20 ) );
        $this->assertSame( "$sql\nLIMIT 10 OFFSET 20", expODBCTestKit::unconnected( 'snowflake' )->sqlLimit( $sql, 10, 20 ) );
    }

    /** OP-06 */
    public function testHelpers()
    {
        $db = expODBCTestKit::unconnected( 'snowflake' );
        $this->assertSame( 'MERGE INTO "KV" AS t USING (SELECT \'a\' AS "K", 1 AS "V") AS s ON (t."K" = s."K") WHEN MATCHED THEN UPDATE SET "V" = s."V" WHEN NOT MATCHED THEN INSERT ("K", "V") VALUES (s."K", s."V")',
                           $db->sqlUpsert( 'kv', array( 'k' => 'a', 'v' => 1 ), array( 'k' ) ) );
        $this->assertSame( 'MERGE INTO `kv` AS t USING (SELECT \'a\' AS `k`, 1 AS `v`) AS s ON (t.`k` = s.`k`) WHEN NOT MATCHED THEN INSERT (`k`, `v`) VALUES (s.`k`, s.`v`)',
                           expODBCTestKit::unconnected( 'bigquery' )->sqlUpsert( 'kv', array( 'k' => 'a', 'v' => 1 ), array( 'k' ), array() ) );
        $this->assertSame( "LISTAGG(name, ', ') WITHIN GROUP (ORDER BY name)", $db->sqlGroupConcat( 'name', ', ', 'name' ) );
        $this->assertSame( "STRING_AGG(CAST(name AS STRING), ',')", expODBCTestKit::unconnected( 'bigquery' )->sqlGroupConcat( 'name' ) );
        $this->assertSame( "GROUP_CONCAT(name ORDER BY id SEPARATOR '|')", expODBCTestKit::unconnected( 'exasol' )->sqlGroupConcat( 'name', '|', 'id' ) );
        $this->assertSame( 'DATE_PART(EPOCH_SECOND, CURRENT_TIMESTAMP())', $db->sqlUnixTimestamp() );
        $this->assertSame( 'TIMESTAMP_SECONDS(created)', expODBCTestKit::unconnected( 'bigquery' )->sqlFromUnixTimestamp( 'created' ) );
        $this->assertSame( 'POSIX_TIME(modified)', expODBCTestKit::unconnected( 'exasol' )->sqlUnixTimestamp( 'modified' ) );
        $this->assertSame( 'SELECT 1 FROM t', $db->sqlForUpdate( 'SELECT 1 FROM t' ) );
        foreach ( array( 'openedge', 'filemaker' ) as $platform )
        {
            try
            {
                expODBCTestKit::unconnected( $platform )->sqlUpsert( 't', array( 'k' => 1 ), array( 'k' ) );
                $this->fail( "$platform: no upsert expected" );
            }
            catch ( expDBUnsupportedException $e )
            {
                $this->assertStringContainsString( 'upsert', $e->getMessage() );
            }
        }
        $this->expectException( expDBUnsupportedException::class );
        expODBCTestKit::unconnected( 'teradata' )->sqlGroupConcat( 'name' );
    }

    /** OP-07 */
    public function testCreateTable()
    {
        $definition = array(
            'fields' => array(
                'id' => array( 'type' => 'auto_increment', 'default' => false ),
                'name' => array( 'type' => 'varchar', 'length' => 100, 'not_null' => '1', 'default' => '' ),
                'price' => array( 'type' => 'decimal', 'length' => 10, 'scale' => 2, 'not_null' => '0', 'default' => null ),
                'body' => array( 'type' => 'longtext', 'not_null' => '0', 'default' => null ),
                'qty' => array( 'type' => 'int', 'length' => 11, 'not_null' => '1', 'default' => 0 ),
            ),
            'indexes' => array( 'PRIMARY' => array( 'type' => 'primary', 'fields' => array( 'id' ) ),
                                'items_name' => array( 'type' => 'non-unique', 'fields' => array( 'name' ) ) ),
        );
        $this->assertSame( array( "CREATE TABLE \"ITEMS\" (\n  \"ID\" NUMBER(19,0) AUTOINCREMENT,\n  \"NAME\" VARCHAR(100) DEFAULT '' NOT NULL,\n  \"PRICE\" NUMBER(10,2),\n"
                                  . "  \"BODY\" VARCHAR,\n  \"QTY\" NUMBER(10,0) DEFAULT 0 NOT NULL,\n  PRIMARY KEY (\"ID\")\n)" ),
                           expODBCPlatforms::createTable( 'snowflake', 'items', $definition ) );
        $bq = expODBCPlatforms::createTable( 'bigquery', 'items', $definition );
        $this->assertCount( 1, $bq );
        $this->assertStringContainsString( '`id` INT64 NOT NULL', $bq[0] );
        $this->assertStringContainsString( 'PRIMARY KEY (`id`) NOT ENFORCED', $bq[0] );
        $databricks = expODBCPlatforms::createTable( 'databricks', 'items', $definition );
        $this->assertStringContainsString( '`id` BIGINT GENERATED BY DEFAULT AS IDENTITY', $databricks[0] );
        $this->assertStringNotContainsString( 'PRIMARY KEY', $databricks[0] );
        $teradata = expODBCPlatforms::createTable( 'teradata', 'items', $definition );
        $this->assertCount( 2, $teradata );
        $this->assertStringContainsString( '"name" VARCHAR(100) CHARACTER SET UNICODE DEFAULT \'\' NOT NULL', $teradata[0] );
        $this->assertSame( 'CREATE INDEX "items_name" ON "items" ("name")', $teradata[1] );
        $this->assertSame( 'CREATE INDEX ON "items"."name"', expODBCPlatforms::createTable( 'filemaker', 'items', $definition )[1] );
        $this->assertStringNotContainsString( 'DEFAULT', expODBCPlatforms::createTable( 'filemaker', 'items', $definition )[0] );
        $this->assertStringContainsString( '"ID" DECIMAL(18,0) IDENTITY', expODBCPlatforms::createTable( 'exasol', 'items', $definition )[0] );
        $this->assertCount( 1, expODBCPlatforms::createTable( 'exasol', 'items', $definition ) );
        $this->assertStringContainsString( '"body" LONG NVARCHAR', expODBCPlatforms::createTable( 'ingres', 'items', $definition )[0] );
        $this->assertStringContainsString( '"id" BIGINT NOT NULL,', expODBCPlatforms::createTable( 'openedge', 'items', $definition )[0] );
        $this->assertSame( expODBCPlatforms::createTable( 'snowflake', 'items', $definition ), expDataTableSchemaStub::create( 'snowflake', 'items', $definition ) );
        $this->assertSame( 'ALTER TABLE "ITEMS" ADD COLUMN "NOTE" VARCHAR(20)', expODBCPlatforms::addColumn( 'snowflake', 'items', 'note', array( 'type' => 'varchar', 'length' => 20, 'not_null' => '1' ) ) );
        $this->assertSame( 'ALTER TABLE `items` ADD COLUMNS (`note` STRING)', expODBCPlatforms::addColumn( 'databricks', 'items', 'note', array( 'type' => 'varchar', 'length' => 20 ) ) );
        $this->assertSame( 'ALTER TABLE "items" ADD "note" NVARCHAR(20)', expODBCPlatforms::addColumn( 'ingres', 'items', 'note', array( 'type' => 'varchar', 'length' => 20 ) ) );
    }

    /** OP-08 */
    public function testCatalogueStatements()
    {
        $profile = expODBCPlatforms::profile( 'bigquery' );
        $this->assertNull( expODBCPlatforms::catalogueStatement( 'bigquery', $profile['tables'][0], '', '' ) );
        $this->assertNull( expODBCPlatforms::catalogueStatement( 'bigquery', $profile['tables'][0], '', 'x`; DROP' ) );
        $this->assertStringContainsString( '`proj.shop`.INFORMATION_SCHEMA.TABLES', expODBCPlatforms::catalogueStatement( 'bigquery', $profile['tables'][0], '', 'proj.shop' ) );
        $this->assertStringContainsString( "table_name = 'ORDERS'", expODBCPlatforms::catalogueStatement( 'snowflake', expODBCPlatforms::profile( 'snowflake' )['columns'], 'orders' ) );
        $this->assertStringContainsString( "TableName = 'o''brien'", expODBCPlatforms::catalogueStatement( 'teradata', expODBCPlatforms::profile( 'teradata' )['columns'], "o'brien" ) );
        foreach ( self::PLATFORMS as $platform )
        {
            $p = expODBCPlatforms::profile( $platform );
            $this->assertNotEmpty( $p['tables'], $platform );
            $this->assertStringContainsString( '{table}', $p['columns'], $platform );
        }
    }

    /** OP-09 */
    public function testReaderType()
    {
        $this->assertSame( 'integer', expODBCPlatforms::readerType( 'NUMBER(9,0)' ) );
        $this->assertSame( 'bigint', expODBCPlatforms::readerType( 'NUMBER(18,0)' ) );
        $this->assertSame( 'decimal', expODBCPlatforms::readerType( 'NUMBER(38,0)' ) );
        $this->assertSame( 'decimal', expODBCPlatforms::readerType( 'NUMERIC(10,2)', 2 ) );
        $this->assertSame( 'bigint', expODBCPlatforms::readerType( 'INT64' ) );
        $this->assertSame( 'double', expODBCPlatforms::readerType( 'FLOAT64' ) );
        $this->assertSame( 'memo', expODBCPlatforms::readerType( 'STRING' ) );
        $this->assertSame( 'text', expODBCPlatforms::readerType( 'VARCHAR(100) UTF8' ) );
        $this->assertSame( 'text', expODBCPlatforms::readerType( 'CV' ) );
        $this->assertSame( 'integer', expODBCPlatforms::readerType( 'I' ) );
        $this->assertSame( 'datetime', expODBCPlatforms::readerType( 'TIMESTAMP_NTZ' ) );
        $this->assertSame( 'datetime', expODBCPlatforms::readerType( 'ingresdate' ) );
        $this->assertSame( 'boolean', expODBCPlatforms::readerType( 'BOOLEAN' ) );
        $this->assertSame( 'binary', expODBCPlatforms::readerType( 'BYTES' ) );
        $this->assertSame( 'counter', expODBCPlatforms::readerType( 'DECIMAL(18,0) IDENTITY' ) );
    }

    /** OP-10 */
    public function testImportKeys()
    {
        $command = dirname( __DIR__, 5 ) . '/kernel/private/classes/commands/expodbcimport.php';
        $source = (string)file_get_contents( $command );
        $this->assertStringContainsString( '@alias exp:odbc:import', $source );
        if ( !class_exists( '\Exponential\Command\Kernel\Expodbcimport' ) )
            $this->markTestSkipped( 'the command classes are not loaded here' );
        $this->assertSame( array( 'orders' => array( 'order_id' ), 'lines' => array( 'order_id', 'line' ) ),
                           \Exponential\Command\Kernel\Expodbcimport::parseKeys( 'orders:order_id, lines:order_id+line' ) );
        $this->assertSame( array(), \Exponential\Command\Kernel\Expodbcimport::parseKeys( '' ) );
        $this->assertNull( \Exponential\Command\Kernel\Expodbcimport::parseKeys( 'orders' ) );
    }
}

/** expDataTableSchema::createStatements() for a platform, when the kernel class is loaded (else the platform's own) */
class expDataTableSchemaStub
{
    public static function create( $engine, $table, array $definition )
    {
        if ( class_exists( 'expDataTableSchema' ) )
            return expDataTableSchema::createStatements( $engine, $table, $definition );
        return expODBCPlatforms::createTable( $engine, $table, $definition );
    }
}
?>
