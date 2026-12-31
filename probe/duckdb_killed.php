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

/** Opens a database in memory and attaches the file to it: then a default database is set while the log is read */
function repair( $library, $file, $sequences, $kill = null )
{
    $db = new expDuckDBFFI( $library );
    if ( !$db->open( ':memory:', array( 'threads' => '1' ) ) )
        return 'memory: ' . $db->Error;
    if ( $sequences )
        $db->query( 'CREATE SEQUENCE s' );
    foreach ( array( "ATTACH '$file' AS broken", 'CHECKPOINT broken', 'DETACH broken' ) as $sql )
        if ( $db->query( $sql ) === false )
            return "$sql: " . strtok( $db->Error, "\n" );
    $db->close();
    return '';
}
function state( $library, $file )
{
    $db = openFile( $library, $file );
    if ( is_string( $db ) )
        return "BROKEN: $db";
    $out = array();
    foreach ( array( 'SELECT count(*) AS c FROM t', "INSERT INTO t ( id ) VALUES ( nextval( 's' ) + 90000 )", 'INSERT INTO t ( a ) SELECT 7 WHERE false',
                     'SELECT max( id ) AS c FROM t',
                     "SELECT string_agg( column_name || ' ' || data_type || ' ' || coalesce( column_default, '-' ) || ' ' || is_nullable, ', ' ORDER BY column_index ) AS c FROM duckdb_columns() WHERE table_name = 't'" ) as $sql )
    {
        $r = $db->query( $sql );
        $out[] = $r === false ? "refused: $sql: " . strtok( $db->Error, "\n" ) : ( isset( $r['rows'][0]['c'] ) ? $r['rows'][0]['c'] : 'ok' );
    }
    $db->close();
    return implode( ' | ', $out );
}
$cases = array(
    'type' => 'ALTER TABLE t ALTER a TYPE bigint',
    'set default' => 'ALTER TABLE t ALTER a SET DEFAULT 5',
    'drop default' => 'ALTER TABLE t ALTER a DROP DEFAULT',
    'set not null' => 'ALTER TABLE t ALTER b SET NOT NULL',
    'drop not null' => 'ALTER TABLE t ALTER a DROP NOT NULL',
    'add column' => 'ALTER TABLE t ADD COLUMN n integer DEFAULT 0',
    'drop column' => 'ALTER TABLE t DROP COLUMN b',
    'rename column' => 'ALTER TABLE t RENAME COLUMN a TO z',
    'rename table' => 'ALTER TABLE t RENAME TO t2',
);
foreach ( array( false, true ) as $sequences )
{
    echo "\n== killed after it, then attached to a database in memory ", $sequences ? 'that has the sequence' : 'that is empty', "\n";
    foreach ( $cases as $name => $sql )
    {
        $file = fresh( $library, true );
        killed( $library, $file, array( $sql ) );
        $before = openFile( $library, $file );
        $broken = is_string( $before );
        if ( !$broken )
            $before->close();
        unset( $before );
        $wal = is_file( "$file.wal" ) ? filesize( "$file.wal" ) : 0;
        $r = repair( $library, $file, $sequences );
        echo "  $name: ", $broken ? "could not be opened (wal $wal)" : 'opened', '; repair: ', $r === '' ? 'ok' : $r, "\n      ", state( $library, $file ), "\n";
    }
}
echo "\n== the change itself on the attached file, killed after it, opened directly\n";
$file = fresh( $library, true );
$pid = pcntl_fork();
if ( $pid === 0 )
{
    $db = new expDuckDBFFI( $library );
    $db->open( ':memory:', array( 'threads' => '1' ) );
    foreach ( array( "ATTACH '$file' AS x", 'USE x', $cases['type'] ) as $sql )
        if ( $db->query( $sql ) === false )
            fwrite( STDOUT, "  refused: $sql: " . strtok( $db->Error, "\n" ) . "\n" );
    posix_kill( getmypid(), 9 );
}
pcntl_waitpid( $pid, $status );
echo '  ', state( $library, $file ), "\n";
echo "\n== a default with the full name of the sequence\n";
foreach ( array( 'main.s', 'CATALOG.main.s' ) as $name )
{
    $file = fresh( $library, false );
    $db = openFile( $library, $file );
    $full = str_replace( 'CATALOG', '"' . basename( $file, '.duckdb' ) . '"', $name );
    if ( $db->query( "ALTER TABLE t ALTER id SET DEFAULT nextval('$full')" ) === false )
        echo '  refused: ', strtok( $db->Error, "\n" ), "\n";
    $db->query( 'CHECKPOINT' );
    $db->close();
    unset( $db );
    killed( $library, $file, array( $cases['type'] ) );
    echo "  $name: ", state( $library, $file ), "\n";
}
foreach ( array( false, true ) as $killRepair )
{
    $broken = $repaired = $changed = 0;
    $errors = array();
    for ( $i = 0; $i < 400; $i++ )
    {
        $file = fresh( $library, true );
        killed( $library, $file, array( $cases['type'], 'SELECT sum( a ) FROM t, range( 100000 )' ), random_int( 0, 12000 ) );
        $db = openFile( $library, $file );
        if ( is_string( $db ) )
        {
            unset( $db );
            $broken++;
            if ( $killRepair )
            {
                $pid = pcntl_fork();
                if ( $pid === 0 )
                {
                    touch( "$file.rep" );
                    repair( $library, $file, true );
                    posix_kill( getmypid(), 9 );
                }
                while ( !file_exists( "$file.rep" ) )
                {
                    usleep( 50 );
                    clearstatcache();
                }
                usleep( random_int( 0, 15000 ) );
                posix_kill( $pid, 9 );
                pcntl_waitpid( $pid, $status );
            }
            $r = repair( $library, $file, true );
            if ( $r !== '' )
                $errors[$r] = 1;
            $db = openFile( $library, $file );
            if ( !is_string( $db ) )
                $repaired++;
        }
        if ( !is_string( $db ) )
        {
            $type = $db->query( "SELECT data_type FROM duckdb_columns() WHERE table_name = 't' AND column_name = 'a'" );
            $sum = $db->query( 'SELECT sum( a ) AS s, count( * ) AS c FROM t' );
            $changed += $type['rows'][0]['data_type'] === 'BIGINT' ? 1 : 0;
            if ( (string)$sum['rows'][0]['s'] !== '12502500' || (string)$sum['rows'][0]['c'] !== '5000' )
                echo "  WRONG VALUES: {$sum['rows'][0]['s']}\n";
            $db->close();
        }
        unset( $db );
        foreach ( glob( "$file*" ) as $f )
            unlink( $f );
    }
    echo "\nkilled at a random moment", $killRepair ? ', the repair killed too' : '', ": of 400, $broken could not be opened, $repaired of them opened after the repair, $changed had the new type ", implode( ' / ', array_slice( array_keys( $errors ), 0, 3 ) ), "\n";
}
