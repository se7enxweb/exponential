<?php
/**
 * What DuckDB does with the statements the schema handler writes for a table that has indexes. Prints one line per
 * case; a measurement, not a test.
 */
error_reporting( E_ALL );
$root = dirname( __DIR__ );
foreach ( array( 'lib/ezdb/classes/expduckdbffi.php', 'lib/ezdbschema/classes/ezdbschemainterface.php',
                 'lib/ezdbschema/classes/ezpgsqlschema.php', 'lib/ezdbschema/classes/expduckdbschema.php' ) as $file )
    require_once $root . '/' . $file;

$h = new expDuckDBSchema( array( 'instance' => null, 'schema' => array() ) );
$p = array( 'schema' => true, 'data' => false, 'format' => 'local', 'diff_friendly' => false );
$int = array( 'type' => 'int', 'length' => 11, 'not_null' => '1', 'default' => '0' );
$big = array( 'type' => 'bigint', 'length' => 20, 'not_null' => '1', 'default' => '0' );
$vc = array( 'type' => 'varchar', 'length' => 200, 'not_null' => '1', 'default' => '' );
$null = array( 'type' => 'int', 'length' => 11, 'not_null' => 0, 'default' => null );
$list = function ( $sql ) { return array_values( array_filter( array_map( 'trim', preg_split( '/;\s*\n/', $sql . "\n" ) ), 'strlen' ) ); };

$drop = array( 'DROP INDEX t_a', 'DROP INDEX t_c' );
$make = array( 'CREATE INDEX t_a ON t(a)', 'CREATE UNIQUE INDEX t_c ON t(c, id)' );
$changes = array(
    'add int not null default 0' => $list( $h->generateAddFieldSql( 't', 'n', $int, $p ) ),
    'add varchar not null default empty' => $list( $h->generateAddFieldSql( 't', 'n', $vc, $p ) ),
    'add int null' => $list( $h->generateAddFieldSql( 't', 'n', $null, $p ) ),
    'change a (indexed) to bigint' => $list( $h->generateAlterFieldSql( 't', 'a', $big, $p ) ),
    'change b (no index, before an indexed one)' => $list( $h->generateAlterFieldSql( 't', 'b', $vc, $p ) ),
    'change d (no index, last)' => $list( $h->generateAlterFieldSql( 't', 'd', $big, $p ) ),
    'drop a (indexed)' => $list( $h->generateDropFieldSql( 't', 'a', $p ) ),
    'drop b (no index, before an indexed one)' => $list( $h->generateDropFieldSql( 't', 'b', $p ) ),
    'drop d (no index, last)' => $list( $h->generateDropFieldSql( 't', 'd', $p ) ),
    'type of a' => array( 'ALTER TABLE t ALTER a TYPE bigint' ),
    'type of d' => array( 'ALTER TABLE t ALTER d TYPE bigint' ),
    'add with default in one' => array( 'ALTER TABLE t ADD COLUMN n integer DEFAULT 0' ),
    'set default' => array( 'ALTER TABLE t ALTER d SET DEFAULT 5' ),
    'drop default' => array( 'ALTER TABLE t ALTER d DROP DEFAULT' ),
    'set not null' => array( 'ALTER TABLE t ALTER d SET NOT NULL' ),
    'drop not null' => array( 'ALTER TABLE t ALTER a DROP NOT NULL' ),
    'type of a, default taken off before' => array( 'ALTER TABLE t ALTER a DROP DEFAULT', 'ALTER TABLE t ALTER a TYPE bigint', 'ALTER TABLE t ALTER a SET DEFAULT 0' ),
);
$tables = array( 'primary key and indexes' => array( ', PRIMARY KEY ( id )', $make ), 'primary key only' => array( ', PRIMARY KEY ( id )', array() ),
                 'nothing' => array( '', array() ) );

$run = function ( array $setup, array $statements, $transaction ) use ( $argv )
{
    $file = sys_get_temp_dir() . '/probe-' . bin2hex( random_bytes( 5 ) ) . '.duckdb';
    $db = new expDuckDBFFI( $argv[1] );
    if ( !$db->open( $file, array( 'threads' => '1' ) ) )
        return 'OPEN ' . $db->Error;
    foreach ( $setup as $sql )
        if ( $db->query( $sql ) === false )
            return "SETUP $sql: " . $db->Error;
    $out = 'ok';
    if ( $transaction )
        $db->query( 'BEGIN TRANSACTION' );
    foreach ( $statements as $i => $sql )
        if ( $db->query( $sql ) === false )
        {
            $out = 'FAIL at ' . ( $i + 1 ) . '/' . count( $statements ) . " [$sql] " . strtok( $db->Error, "\n" );
            break;
        }
    if ( $transaction )
    {
        $end = $out === 'ok' ? 'COMMIT' : 'ROLLBACK';
        if ( $db->query( $end ) === false )
            $out .= " | $end: " . strtok( $db->Error, "\n" );
    }
    $db->close();
    // what the next process finds in the file
    $db = new expDuckDBFFI( $argv[1] );
    if ( !$db->open( $file, array( 'threads' => '1' ) ) )
        return $out . ' | OPENED AGAIN: ' . $db->Error;
    $columns = $db->query( "SELECT string_agg(column_name || ' ' || data_type || CASE WHEN is_nullable THEN '' ELSE ' NN' END || coalesce(' =' || column_default, ''), ', ' ORDER BY column_index) AS c FROM duckdb_columns() WHERE table_name = 't'" );
    $indexes = $db->query( "SELECT string_agg(index_name, ',' ORDER BY index_name) AS c FROM duckdb_indexes()" );
    $rows = $db->query( "SELECT count(*) AS c FROM t" );
    $db->close();
    return $out . "\n        " . ( $columns ? $columns['rows'][0]['c'] : '?' ) . ' | indexes: ' . ( $indexes ? $indexes['rows'][0]['c'] : '?' ) . ' | rows: ' . ( $rows ? $rows['rows'][0]['c'] : $db->Error );
};

$first = new expDuckDBFFI( $argv[1] );
echo 'DuckDB ', $first->libraryVersion(), "\n";
foreach ( $tables as $kind => $table )
    foreach ( array( 0, 3 ) as $rows )
        foreach ( array( false, true ) as $transaction )
        {
            echo "\n== $kind, $rows rows, ", $transaction ? 'one transaction' : 'each statement by itself', "\n";
            $setup = array_merge( array( 'CREATE SEQUENCE t_id_seq',
                "CREATE TABLE t ( id integer DEFAULT nextval('t_id_seq'::text) NOT NULL, a integer DEFAULT 0 NOT NULL, b varchar DEFAULT '' NOT NULL, c integer DEFAULT 0 NOT NULL, d integer DEFAULT 7{$table[0]} )" ), $table[1] );
            for ( $i = 1; $i <= $rows; $i++ )
                $setup[] = "INSERT INTO t (a, b, c, d) VALUES ($i, 'row $i', $i, $i)";
            foreach ( $changes as $name => $statements )
            {
                echo "  $name: ", $run( $setup, $statements, $transaction ), "\n";
                if ( $table[1] )
                {
                    $without = strpos( $name, 'drop a' ) === 0 ? array( $make[1] ) : $make;
                    echo "    + indexes dropped and made again: ", $run( $setup, array_merge( $drop, $statements, $without ), $transaction ), "\n";
                }
            }
        }
