<?php
/**
 * Whether DuckDB opens its file again when the process was killed right after a change of a table. A measurement.
 */
require dirname( __DIR__ ) . '/lib/ezdb/classes/expduckdbffi.php';
$library = $argv[1];
function openFile( $library, $file )
{
    $db = new expDuckDBFFI( $library );
    return $db->open( $file, array( 'threads' => '1' ) ) ? $db : strtok( $db->Error, "\n" );
}
/** Runs the statements in a process of its own that is killed after them, or after $delay microseconds */
function killed( $library, $file, array $statements, $delay = null )
{
    $pid = pcntl_fork();
    if ( $pid === 0 )
    {
        $db = openFile( $library, $file );
        if ( is_string( $db ) )
            exit( 3 );
        if ( $delay !== null )
            touch( "$file.go" );
        foreach ( $statements as $sql )
            if ( $db->query( $sql ) === false )
            {
                fwrite( STDOUT, "    refused: $sql: " . strtok( $db->Error, "\n" ) . "\n" );
                posix_kill( getmypid(), 9 );
            }
        posix_kill( getmypid(), 9 );
    }
    if ( $delay !== null )
    {
        while ( !file_exists( "$file.go" ) )
        {
            usleep( 50 );
            clearstatcache();
        }
        usleep( $delay );
        posix_kill( $pid, 9 );
    }
    pcntl_waitpid( $pid, $status );
    clearstatcache();
    return is_file( "$file.wal" ) ? filesize( "$file.wal" ) : 0;
}
function fresh( $library, $serial )
{
    $file = sys_get_temp_dir() . '/killed-' . bin2hex( random_bytes( 5 ) ) . '.duckdb';
    $db = openFile( $library, $file );
    $db->query( 'CREATE SEQUENCE s' );
    $db->query( 'CREATE TABLE t ( id integer ' . ( $serial ? "DEFAULT nextval('s') " : '' ) . 'NOT NULL, a integer DEFAULT 0 NOT NULL, b integer, PRIMARY KEY ( id ) )' );
    $db->query( 'INSERT INTO t SELECT range, range, range FROM range( 1, 5001 )' );
    $db->close();
    return $file;
}
$v = new expDuckDBFFI( $library );
echo "\nDuckDB ", $v->libraryVersion(), "\n";
$cases = array(
    'type' => array( 'ALTER TABLE t ALTER a TYPE bigint' ),
    'type of another column' => array( 'ALTER TABLE t ALTER b TYPE bigint' ),
    'set default' => array( 'ALTER TABLE t ALTER a SET DEFAULT 5' ),
    'drop default' => array( 'ALTER TABLE t ALTER a DROP DEFAULT' ),
    'set not null' => array( 'ALTER TABLE t ALTER b SET NOT NULL' ),
    'drop not null' => array( 'ALTER TABLE t ALTER a DROP NOT NULL' ),
    'add column' => array( 'ALTER TABLE t ADD COLUMN n integer DEFAULT 0' ),
    'drop column' => array( 'ALTER TABLE t DROP COLUMN b' ),
    'rename column' => array( 'ALTER TABLE t RENAME COLUMN a TO z' ),
    'index' => array( 'CREATE INDEX i ON t ( a )' ),
);
$ways = array( 'as it is' => array( array(), array() ),
               'CHECKPOINT after it' => array( array(), array( 'CHECKPOINT' ) ),
               'wal_autocheckpoint 0' => array( array( "SET wal_autocheckpoint = '0KB'" ), array() ) );
foreach ( array( true, false ) as $serial )
    foreach ( $ways as $way => $around )
    {
        echo "\n== ", $serial ? 'id from a sequence' : 'no sequence', ", $way\n";
        foreach ( $cases as $name => $statements )
        {
            $file = fresh( $library, $serial );
            $wal = killed( $library, $file, array_merge( $around[0], $statements, $around[1] ) );
            $db = openFile( $library, $file );
            if ( is_string( $db ) )
                echo "  $name: BROKEN (wal $wal): $db\n";
            else
            {
                $rows = $db->query( 'SELECT count(*) AS c FROM t' );
                echo "  $name: opens (wal $wal), ", $rows ? $rows['rows'][0]['c'] : $db->Error, " rows\n";
                $db->close();
            }
        }
    }
// killed at a random moment
foreach ( array( 'as it is', 'CHECKPOINT after it', 'wal_autocheckpoint 0' ) as $way )
{
    $broken = $changed = 0;
    $error = '';
    for ( $i = 0; $i < 400; $i++ )
    {
        $file = fresh( $library, true );
        killed( $library, $file, array_merge( $ways[$way][0], $cases['type'], $ways[$way][1], array( 'SELECT sum( a ) FROM t, range( 100000 )' ) ), random_int( 0, 12000 ) );
        $db = openFile( $library, $file );
        if ( is_string( $db ) )
        {
            $broken++;
            $error = $db;
        }
        else
        {
            $type = $db->query( "SELECT data_type FROM duckdb_columns() WHERE table_name = 't' AND column_name = 'a'" );
            $sum = $db->query( 'SELECT sum( a ) AS s FROM t' );
            $changed += $type['rows'][0]['data_type'] === 'BIGINT' ? 1 : 0;
            if ( (string)$sum['rows'][0]['s'] !== '12502500' )
                echo "  WRONG VALUES: {$sum['rows'][0]['s']}\n";
            $db->close();
        }
        foreach ( glob( "$file*" ) as $f )
            unlink( $f );
    }
    echo "\nkilled at a random moment, $way: of 400, $broken cannot be opened, $changed had the new type", $error !== '' ? " ($error)" : '', "\n";
}
