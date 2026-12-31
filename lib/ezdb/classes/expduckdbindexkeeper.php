<?php
/**
 * File containing the expDuckDBIndexKeeper class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Changes a DuckDB table that has indexes. DuckDB (1.5 and 2.0) refuses to change or drop any column of such a table and
 * to set NOT NULL, also in a transaction that dropped the indexes before. So each statement is stored by itself: the
 * indexes are dropped, the change is made, the indexes are made again as the catalogue had them.
 *
 * The indexes are written down in the table exp_duckdb_indexes before the first one is dropped. After an error they are
 * made again at once. After a killed process the table is still there: unfinished() tells, finish() makes them again. An
 * index on a column that was dropped, also inside an expression, or on a table that was dropped is left out, as
 * PostgreSQL does, and named in warning.log. The columns are written down with the index, so that it shows.
 *
 * Used by expDuckDBDB for a statement DuckDB refused for this reason; the kernel's upgrade and migration steps finish
 * what a killed process left.
 */
class expDuckDBIndexKeeper
{
    /** The table that exists only during a change, or after a killed one */
    const TABLE = 'exp_duckdb_indexes';

    /** @var string the error of the last call that returned false */
    public $Error = '';

    /** @var int its type, as expDuckDBFFI::$ErrorType */
    public $ErrorType = 0;

    /** @var expDuckDBFFI|object the open database */
    protected $Engine;

    /** @param expDuckDBFFI|object $engine */
    public function __construct( $engine )
    {
        $this->Engine = $engine;
    }

    /**
     * The table of a statement DuckDB refused because of the table's indexes, or null for any other statement or error.
     *
     * @param string $sql
     * @param string $error
     * @return string|null
     */
    public static function refusedTable( $sql, $error )
    {
        if ( !preg_match( '/Cannot alter entry .* depend on it|an index depends on/s', (string)$error ) )
            return null;
        // RENAME is not among them: the statements of the indexes would name what is no longer there
        return preg_match( '/^\s*ALTER\s+TABLE\s+(?:IF\s+EXISTS\s+)?(?:"([^"]+)"|(\w+))\s+(?:ADD|ALTER|DROP)\s/i', (string)$sql, $m )
               ? ( $m[1] !== '' ? $m[1] : $m[2] ) : null;
    }

    /**
     * Runs the statement without the indexes of the table.
     *
     * @param string $sql
     * @param string $table
     * @return array|bool the result of the statement; false with $Error
     */
    public function change( $sql, $table )
    {
        $existing = $this->indexes( $table );
        $recorded = $this->recorded();
        if ( $existing === false || $recorded === false )
            return false;
        $columns = $this->columnsOfTable( $table );
        if ( $columns === false )
            return false;
        $rows = array();
        foreach ( $existing as $name => $definition )
            if ( !isset( $recorded[$table][$name] ) )
                $rows[] = '( ' . implode( ', ', array_map( array( __CLASS__, 'text' ),
                                                           array( $table, $name, $definition, json_encode( array_values( array_intersect( self::names( $definition ), $columns ) ) ) ) ) ) . ' )';
        if ( $rows && ( !$this->run( 'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' ( table_name VARCHAR NOT NULL, index_name VARCHAR NOT NULL, definition VARCHAR NOT NULL, column_names VARCHAR NOT NULL )' )
                        || !$this->run( 'INSERT INTO ' . self::TABLE . ' VALUES ' . implode( ', ', $rows ) ) ) )
            return false;
        $result = true;
        foreach ( array_keys( $existing ) as $name )
            if ( $result !== false )
                $result = $this->run( 'DROP INDEX ' . self::name( $name ) );
        if ( $result !== false )
            $result = $this->run( $sql );
        $error = array( $this->Error, $this->ErrorType );
        if ( !$this->finish() )
        {
            $this->Error = ( $result === false ? $error[0] . '; ' : '' ) . 'not all indexes could be made again, they are kept in the table '
                         . self::TABLE . ': ' . $this->Error;
            return false;
        }
        list( $this->Error, $this->ErrorType ) = $error;
        return $result;
    }

    /**
     * The indexes a killed process left out.
     *
     * @return array[]|bool table => names; false with $Error when the catalogue cannot be read
     */
    public function unfinished()
    {
        $recorded = $this->recorded();
        return is_array( $recorded ) ? array_map( 'array_keys', $recorded ) : $recorded;
    }

    /**
     * Makes the indexes again that are written down and not there, then drops the table that holds them. Those whose
     * table or column is gone are left out: DuckDB would refuse them each time, and with them every later change.
     *
     * @return bool false with $Error; what is written down stays then
     */
    public function finish()
    {
        $recorded = $this->recorded();
        if ( $recorded === false )
            return false;
        $leftOut = array();
        foreach ( $recorded as $table => $indexes )
        {
            $columns = $this->columnsOfTable( $table );
            $existing = $this->indexes( $table );
            if ( $columns === false || $existing === false )
                return false;
            foreach ( array_diff_key( $indexes, $existing ) as $name => $index )
            {
                $gone = array_diff( $index['columns'], $columns );
                if ( !$columns )
                    $leftOut[] = "$name (the table $table is gone)";
                else if ( $gone )
                    $leftOut[] = "$name of $table (gone: " . implode( ', ', $gone ) . ')';
                else if ( $this->run( $index['definition'] ) === false )
                    return false;
            }
        }
        if ( $this->run( 'DROP TABLE IF EXISTS ' . self::TABLE ) === false )
            return false;
        if ( $leftOut && class_exists( 'eZLog' ) )
            eZLog::write( 'DuckDB: indexes not made again, because their table or column was dropped: ' . implode( '; ', $leftOut ), 'warning.log' );
        return true;
    }

    /**
     * The names in the brackets of a CREATE INDEX statement, in lower case: its columns, also those inside an expression,
     * and other words of an expression. Texts and the names of functions are not among them.
     *
     * @param string $definition
     * @return string[]
     */
    public static function names( $definition )
    {
        $names = array();
        if ( preg_match( '/\sON\s+(?:"(?:[^"]|"")+"|[^\s("]+)(?:\.(?:"(?:[^"]|"")+"|[^\s("]+))*[^(]*\((.*)\)/is', $definition, $m )
             && preg_match_all( '/\'(?:[^\']|\'\')*\'|"((?:[^"]|"")+)"|\b([a-z_]\w*)\b(?!\s*\()/i', $m[1], $found, PREG_SET_ORDER ) )
            foreach ( $found as $name )
                if ( isset( $name[1] ) )
                    $names[] = strtolower( $name[1] !== '' ? str_replace( '""', '"', $name[1] ) : $name[2] );
        return array_values( array_unique( $names ) );
    }

    /** @return string[]|bool the columns of a table in lower case, none when it is not there; false with $Error */
    protected function columnsOfTable( $table )
    {
        $rows = $this->rows( 'SELECT lower( column_name ) AS name FROM duckdb_columns() WHERE database_name = current_database() AND schema_name = current_schema() AND table_name = ' . self::text( $table ) );
        return $rows === false ? false : array_column( $rows, 'name' );
    }

    /** @return string[]|bool name => the statement that makes it; a primary key is part of the table and not among them */
    protected function indexes( $table )
    {
        $rows = $this->rows( 'SELECT index_name, sql FROM duckdb_indexes() WHERE database_name = current_database() AND schema_name = current_schema() AND table_name = '
                             . self::text( $table ) . ' ORDER BY index_name' );
        if ( $rows === false )
            return false;
        $indexes = array();
        foreach ( $rows as $row )
        {
            $indexes[$row['index_name']] = rtrim( (string)$row['sql'], "; \r\n" );
            if ( $indexes[$row['index_name']] === '' )
            {
                $this->Error = "DuckDB does not tell how the index $row[index_name] of $table was made";
                return false;
            }
        }
        return $indexes;
    }

    /** @return array[]|bool table => name => array( definition, columns ) */
    protected function recorded()
    {
        $there = $this->rows( 'SELECT table_name FROM duckdb_tables() WHERE database_name = current_database() AND schema_name = current_schema() AND table_name = ' . self::text( self::TABLE ) );
        if ( !$there )
            return $there;
        $rows = $this->rows( 'SELECT table_name, index_name, definition, column_names FROM ' . self::TABLE . ' ORDER BY table_name, index_name' );
        if ( $rows === false )
            return false;
        $recorded = array();
        foreach ( $rows as $row )
            $recorded[$row['table_name']][$row['index_name']] = array( 'definition' => $row['definition'], 'columns' => (array)json_decode( $row['column_names'], true ) );
        return $recorded;
    }

    private function rows( $sql )
    {
        $result = $this->run( $sql, true );
        return $result === false ? false : $result['rows'];
    }

    private function run( $sql, $wantRows = false )
    {
        $result = $this->Engine->query( $sql, $wantRows );
        $this->Error = $result === false ? (string)$this->Engine->Error : '';
        $this->ErrorType = $result === false ? (int)$this->Engine->ErrorType : 0;
        return $result;
    }

    private static function text( $value )
    {
        return "'" . str_replace( "'", "''", (string)$value ) . "'";
    }

    private static function name( $name )
    {
        return '"' . str_replace( '"', '""', (string)$name ) . '"';
    }
}
