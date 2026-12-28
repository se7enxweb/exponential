<?php
/**
 * A site moved from MySQL to MongoDB with the scripts of bin/mongodb/, against real servers:
 *
 *  IM-L1 export_mysql.sh, validate_ndjson.sh, fixup_ndjson.py, import_all.sh and create_indexes.js (twice), on a database
 *        with the kernel schema and the clean data, plus a second language of an address, a second version of a field, two objects without a remote id, texts
 *        that look like numbers, prices, umlauts and an emoji: every row of every table arrives, each value with its type
 *  IM-L2 the driver works on the result: both addresses are found, a new row gets an id that is not in use
 *
 * Needs EXP_TEST_MONGO_URI, EXP_TEST_MONGOSH (see expMongoDBStoredDataLiveTest) and EXP_TEST_IMPORT_MYSQL
 * (mysql://user:password@host:port, an account that may create databases and users), mongoimport in the PATH, and python3
 * with mysql.connector. Everything is written to databases named exp_test_import_<pid> on both servers and read by an
 * account of the same name; all are removed afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBImportFromMySQLLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var mysqli|null */
    private $mysql = null;

    /** @var expMongoDB|null */
    private $db = null;

    /** @var string */
    private $name = '';

    /** @var array */
    private $source = array();

    protected function setUp(): void
    {
        $mongo = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        $mysql = trim( (string)getenv( 'EXP_TEST_IMPORT_MYSQL' ) );
        if ( !extension_loaded( 'mongodb' ) || !extension_loaded( 'mysqli' ) || $mongo === '' || $mysql === '' || !getenv( 'EXP_TEST_MONGOSH' ) )
            $this->markTestSkipped( 'needs the PHP extensions mongodb and mysqli, EXP_TEST_MONGO_URI, EXP_TEST_MONGOSH and EXP_TEST_IMPORT_MYSQL' );
        foreach ( array( 'mongoimport --version', 'python3 -c "import mysql.connector"' ) as $command )
        {
            exec( $command . ' 2>&1', $output, $status );
            if ( $status !== 0 )
                $this->markTestSkipped( "needs $command" );
        }
        $this->name = 'exp_test_import_' . getmypid();
        $this->source = parse_url( $mysql ) + array( 'port' => 3306, 'user' => 'root', 'pass' => '' );
        mysqli_report( MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT );
        $this->mysql = new mysqli( $this->source['host'], rawurldecode( $this->source['user'] ), rawurldecode( $this->source['pass'] ), '', $this->source['port'] );
        $this->mysql->set_charset( 'utf8mb4' );
        $this->mysql->query( "SET SESSION sql_mode = ''" );
        $this->mysql->query( "CREATE DATABASE {$this->name} CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci" );
        $this->mysql->select_db( $this->name );

        $parts = parse_url( $mongo );
        $this->db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017, 'user' => '', 'password' => '',
                                           'database' => $this->name, 'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false,
                                           'slave_user' => '', 'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                           'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                           'use_persistent_connection' => false, 'show_errors' => false ) );
        $this->assertTrue( (bool)$this->db->IsConnected );
        $this->db->getClient()->dropDatabase( $this->name );
    }

    protected function tearDown(): void
    {
        if ( $this->mysql )
        {
            $this->mysql->query( "DROP DATABASE IF EXISTS {$this->name}" );
            $this->mysql->query( "DROP USER IF EXISTS '{$this->name}'@'%'" );
            $this->mysql->close();
        }
        if ( $this->db && $this->db->IsConnected )
        {
            $this->db->fallbackInvalidate();
            $this->db->getClient()->dropDatabase( $this->name );
        }
        mysqli_report( MYSQLI_REPORT_OFF );
    }

    private function load( $file )
    {
        $this->mysql->multi_query( file_get_contents( $file ) );
        do
        {
            if ( $result = $this->mysql->store_result() )
                $result->free();
        }
        while ( $this->mysql->more_results() && $this->mysql->next_result() );
    }

    private function insert( $table, array $row )
    {
        $values = array();
        foreach ( $row as $value )
            $values[] = $value === null ? 'NULL' : "'" . $this->mysql->real_escape_string( (string)$value ) . "'";
        $this->mysql->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' );
    }

    private function rows( $sql )
    {
        return $this->mysql->query( $sql )->fetch_all( MYSQLI_ASSOC );
    }

    /** Runs a command with an environment of its own; the output is in the message when it fails */
    private function command( $command, array $environment = array() )
    {
        $set = '';
        foreach ( $environment as $name => $value )
            $set .= $name . '=' . escapeshellarg( $value ) . ' ';
        exec( $set . $command . ' 2>&1', $output, $status );
        $this->assertSame( 0, $status, "$command\n" . implode( "\n", array_slice( $output, -30 ) ) );
        return implode( "\n", $output );
    }

    /** IM-L1, IM-L2 */
    public function testASiteIsImportedWhole()
    {
        $this->load( 'kernel/sql/mysql/kernel_schema.sql' );
        $this->load( 'kernel/sql/common/cleandata.sql' );
        $address = $this->rows( "SELECT * FROM ezurlalias_ml WHERE action LIKE 'eznode:%' AND parent = 0 ORDER BY id DESC LIMIT 1" )[0];
        $this->insert( 'ezurlalias_ml', array( 'text' => 'Gestaltung', 'text_md5' => md5( 'gestaltung' ), 'lang_mask' => 4 ) + $address );
        $field = $this->rows( 'SELECT * FROM ezcontentobject_attribute ORDER BY id LIMIT 1' )[0];
        $this->insert( 'ezcontentobject_attribute', array( 'version' => $field['version'] + 1, 'data_text' => '007' ) + $field );
        foreach ( array( 498 => '2024', 499 => "Gr\u{f6}\u{df}e \u{1f600}", 500 => '1.50', 497 => 'NULL' ) as $id => $keyword )
            $this->insert( 'ezkeyword', array( 'id' => $id, 'keyword' => $keyword, 'class_id' => 2 ) );
        // two objects without a remote id, which a unique index of SQL allows
        $object = $this->rows( 'SELECT * FROM ezcontentobject ORDER BY id LIMIT 1' )[0];
        foreach ( array( 9001, 9002 ) as $id )
            $this->insert( 'ezcontentobject', array( 'id' => $id, 'remote_id' => null ) + $object );
        $this->insert( 'ezpackage', array( 'id' => 900, 'name' => 'import', 'version' => '1.10', 'install_date' => 5 ) );
        $this->insert( 'ezmultipricedata', array( 'id' => 900, 'contentobject_attr_id' => 1, 'contentobject_attr_version' => 1, 'currency_code' => 'EUR', 'type' => 1, 'value' => '12.50' ) );

        // export_mysql.sh asks for a password, so the export reads with an account of its own
        $password = bin2hex( random_bytes( 12 ) );
        $this->mysql->query( "CREATE USER '{$this->name}'@'%' IDENTIFIED BY '$password'" );
        $this->mysql->query( "GRANT SELECT ON {$this->name}.* TO '{$this->name}'@'%'" );

        $directory = getcwd() . '/var/tmp/' . $this->name;
        $exported = escapeshellarg( "$directory/export" );
        $fixed = escapeshellarg( "$directory/fixed" );
        $this->command( "bash bin/mongodb/export_mysql.sh $exported", array( 'MYSQL_HOST' => $this->source['host'], 'MYSQL_PORT' => (string)$this->source['port'],
                                                                        'MYSQL_USER' => $this->name,
                                                                        'MYSQL_DB' => $this->name, 'MYSQL_PASSWORD' => $password ) );
        $this->command( "bash bin/mongodb/validate_ndjson.sh $exported" );
        $this->command( "python3 bin/mongodb/fixup_ndjson.py $exported $fixed" );
        $uri = rtrim( trim( getenv( 'EXP_TEST_MONGO_URI' ) ), '/' ) . '/' . $this->name;
        $this->command( "bash bin/mongodb/import_all.sh $fixed", array( 'MONGO_URI' => $uri, 'MONGO_DB' => $this->name ) );
        for ( $i = 0; $i < 2; $i++ )
            $this->assertStringContainsString( ', 0 failed.',
                                               $this->command( getenv( 'EXP_TEST_MONGOSH' ) . ' ' . escapeshellarg( $uri ) . ' --quiet --eval '
                                                             . escapeshellarg( file_get_contents( 'bin/mongodb/create_indexes.js' ) ) ) );

        $this->compare();

        $names = array_column( $this->db->arrayQuery( "SELECT text FROM ezurlalias_ml WHERE id = {$address['id']}" ), 'text' );
        sort( $names );
        $expected = array_column( $this->rows( "SELECT text FROM ezurlalias_ml WHERE id = {$address['id']}" ), 'text' );
        sort( $expected );
        $this->assertGreaterThan( 1, count( $expected ) );
        $this->assertSame( $expected, $names, 'the address in both languages' );
        $this->assertCount( 1, $this->db->arrayQuery( "SELECT id FROM ezkeyword WHERE keyword = '2024'" ) );
        $this->db->query( "INSERT INTO ezkeyword ( keyword, class_id ) VALUES ( 'new', 2 )" );
        $this->assertSame( 501, (int)$this->db->arrayQuery( "SELECT id FROM ezkeyword WHERE keyword = 'new'" )[0]['id'] );
    }

    /** Every row of every table, value by value, against the documents */
    private function compare()
    {
        $columns = array();
        foreach ( $this->rows( "SELECT TABLE_NAME t, COLUMN_NAME c, DATA_TYPE d, COLUMN_KEY k FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$this->name}'" ) as $column )
            $columns[$column['t']][$column['c']] = $column;
        $this->assertGreaterThan( 100, count( $columns ) );
        $compared = 0;
        foreach ( $columns as $table => $declared )
        {
            $key = array_keys( array_filter( $declared, function ( $column ) { return $column['k'] === 'PRI'; } ) );
            if ( !$key )
                $key = array_keys( $declared );
            $keyOf = function ( $row ) use ( $key )
            {
                return implode( '|', array_map( function ( $name ) use ( $row ) { return isset( $row[$name] ) ? (string)$row[$name] : ''; }, $key ) );
            };
            $documents = array();
            $total = 0;
            foreach ( $this->db->getClient()->selectCollection( $this->name, $table )->find() as $document )
            {
                $document = $document->getArrayCopy();
                $documents[$keyOf( $document )] = $document;
                $total++;
            }
            $rows = $this->rows( "SELECT * FROM `$table`" );
            $this->assertSame( count( $rows ), $total, "$table: rows and documents" );
            foreach ( $rows as $row )
            {
                $where = "$table " . $keyOf( $row );
                $this->assertArrayHasKey( $keyOf( $row ), $documents, $where );
                $document = $documents[$keyOf( $row )];
                foreach ( $row as $name => $value )
                {
                    if ( $value === null )
                        $expected = null;
                    else if ( preg_match( '/int$/', $declared[$name]['d'] ) )
                        $expected = (int)$value;
                    else if ( in_array( $declared[$name]['d'], array( 'float', 'double', 'decimal' ), true ) )
                        $expected = (float)$value;
                    else
                        $expected = (string)$value;
                    $stored = isset( $document[$name] ) ? $document[$name] : null;
                    if ( is_float( $expected ) )
                        $this->assertEqualsWithDelta( $expected, $stored, 1e-6 * max( 1, abs( $expected ) ), "$where.$name" );
                    else
                        $this->assertSame( $expected, $stored, "$where.$name" );
                    $compared++;
                }
            }
        }
        $this->assertGreaterThan( 10000, $compared );
        fwrite( STDERR, "\ncompared: " . count( $columns ) . " tables, $compared values\n" );
    }
}
