<?php
/**
 * @description Import the tables of an ODBC platform (Snowflake, BigQuery, Databricks, Teradata, OpenEdge, FileMaker, Exasol, Ingres) into the site's database or a data table connection
 * @alias exp:odbc:import
 *
 * File containing the exp:odbc:import command (bin/php/expodbcimport.php); guide: doc/eng-us/features/6.0/odbc-platforms.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expodbcimport extends Expaccessimport
{
    /** The machine output (--format=json). */
    const SCHEMA = 'exp-odbc-import/1';

    public function run()
    {
        $this->script( array( 'description' => "Import the tables of an ODBC platform into a database of this installation\n" .
                                               "Reads a data table connection of the engines snowflake, bigquery, databricks, teradata, openedge,\n" .
                                               "filemaker, exasol or ingres (the vendor's ODBC driver through the generic ODBC driver), makes the tables\n" .
                                               "in the site's database or in another connection (--connection), and copies the rows. The tables come\n" .
                                               "without a primary key unless --keys names one. Without --apply it shows the plan and does nothing.\n" .
                                               "\n" .
                                               "./console exp:odbc:import --source=warehouse --list\n" .
                                               "./console exp:odbc:import --source=warehouse --tables=orders,customers --prefix=wh_\n" .
                                               "./console exp:odbc:import --source=warehouse --tables=orders --keys=orders:order_id --prefix=wh_ --apply\n" .
                                               "./console exp:odbc:import --source=warehouse --connection=archive --mode=replace --apply --format=json\n" .
                                               "\n" .
                                               "Exit code: 0 done (or planned); 1 a table or row failed; 2 wrong options or no connection.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[source:][list][apply][dry-run][connection:][tables:][keys:][prefix:][mode:][format:]', '', array(
            'source' => 'The data table connection to read (engine snowflake, bigquery, databricks, teradata, openedge, filemaker, exasol, ingres, or odbc with such a dialect)',
            'list' => 'List the tables of the source with their columns, and stop',
            'apply' => 'Make the tables and copy the rows (without it: show the plan only)',
            'dry-run' => 'Show the plan only (the default)',
            'connection' => 'The database to import into: site (the default) or the identifier of a data table connection',
            'tables' => 'Only these tables (a comma list; names as the source lists them)',
            'keys' => 'Primary keys of the new tables: table:column[+column],table:column ... (the source enforces none)',
            'prefix' => 'Put this in front of every table name (lower case letters, digits, _), e.g. wh_',
            'mode' => 'create (the default: new tables only), append (add rows), replace (delete the rows first)',
            'format' => 'text (the default) or json',
        ) );
        $format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( $format !== 'text' && $format !== 'json' )
            $this->fail( "--format must be text or json, not $format", self::EXIT_USAGE );
        $source = isset( $options['source'] ) ? trim( (string)$options['source'] ) : '';
        if ( $source === '' )
            $this->fail( 'Name the connection to read: --source=<identifier>', self::EXIT_USAGE );
        $apply = self::applyRequested( $options );
        if ( $apply === null )
            $this->fail( '--apply and --dry-run exclude each other', self::EXIT_USAGE );
        $mode = isset( $options['mode'] ) && $options['mode'] ? (string)$options['mode'] : 'create';
        if ( !in_array( $mode, array( 'create', 'append', 'replace' ), true ) )
            $this->fail( "--mode must be create, append or replace, not $mode", self::EXIT_USAGE );
        $prefix = isset( $options['prefix'] ) ? (string)$options['prefix'] : '';
        if ( $prefix !== '' && !preg_match( '/^[a-z][a-z0-9_]{0,30}$/', $prefix ) )
            $this->fail( "--prefix must be lower case letters, digits and _, starting with a letter: $prefix", self::EXIT_USAGE );
        $tables = isset( $options['tables'] ) && $options['tables'] ? array_values( array_filter( array_map( 'trim', explode( ',', (string)$options['tables'] ) ), 'strlen' ) ) : array();
        $keys = self::parseKeys( isset( $options['keys'] ) ? (string)$options['keys'] : '' );
        if ( $keys === null )
            $this->fail( '--keys must be table:column[+column],... ', self::EXIT_USAGE );
        try
        {
            $reader = new \expODBCPlatformReader( \expDataConnections::db( $source ), $source, $keys );
        }
        catch ( \Throwable $e )
        {
            $this->fail( "The connection $source cannot be read: " . $e->getMessage(), self::EXIT_USAGE );
            return;
        }

        if ( !empty( $options['list'] ) )
        {
            $list = array();
            foreach ( $reader->tables() as $table )
                if ( !$tables || in_array( $table, $tables, true ) )
                    $list[$table] = $reader->table( $table );
            if ( $format === 'json' )
                $this->cli()->output( json_encode( array( 'schema' => self::SCHEMA, 'source' => $source, 'reader' => $reader->name(), 'platform' => $reader->format(), 'tables' => $list ),
                                                   JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
            else
            {
                $this->cli()->output( "$source (" . $reader->format() . '): ' . count( $list ) . ' tables' );
                foreach ( $list as $table => $description )
                {
                    $this->cli()->output( "  $table" . ( $description['primary'] ? ' (key ' . implode( ', ', $description['primary'] ) . ')' : '' ) );
                    foreach ( $description['fields'] as $name => $field )
                        $this->cli()->output( sprintf( '    %-30s %s%s%s', $name, $field['type'], $field['length'] ? '(' . $field['length'] . ')' : '', $field['not_null'] ? ' not null' : '' ) );
                }
            }
            $this->shutdown( self::EXIT_OK );
            return;
        }

        $connection = isset( $options['connection'] ) && $options['connection'] ? (string)$options['connection'] : \expDataConnections::SITE;
        try
        {
            $db = $connection === \expDataConnections::SITE ? \eZDB::instance() : \expDataConnections::db( $connection );
        }
        catch ( \Throwable $e )
        {
            $this->fail( "The connection $connection cannot be opened: " . $e->getMessage(), self::EXIT_USAGE );
            return;
        }
        $importOptions = array( 'tables' => $tables, 'prefix' => $prefix, 'mode' => $mode );
        if ( !$apply )
        {
            $plan = \expAccessImport::plan( $reader, $db, $importOptions );
            $report = array( 'mode' => 'plan', 'file' => $source, 'reader' => $reader->name(), 'connection' => $connection, 'engine' => $plan['plan']['engine'],
                             'tables' => array(), 'notes' => $plan['notes'] );
            foreach ( $plan['map'] as $from => $map )
            {
                $step = isset( $plan['plan']['tables'][$map['table']] ) ? $plan['plan']['tables'][$map['table']] : array( 'action' => 'none', 'statements' => array() );
                $report['tables'][$from] = array( 'table' => $map['table'], 'action' => $step['action'], 'columns' => $map['columns'], 'statements' => $step['statements'] );
            }
            $this->report( $report, $format );
            $this->shutdown( self::EXIT_OK );
            return;
        }
        $result = \expAccessImport::run( $reader, $db, $importOptions );
        $report = array( 'mode' => 'import', 'file' => $source, 'reader' => $reader->name(), 'connection' => $connection ) + $result;
        $this->report( $report, $format );
        $this->shutdown( $result['ok'] ? self::EXIT_OK : self::EXIT_FAILED );
    }

    /**
     * --keys: table:column[+column],... as table => columns (pure); null when malformed.
     *
     * @param string $value
     * @return array|null
     */
    public static function parseKeys( $value )
    {
        $keys = array();
        foreach ( array_filter( array_map( 'trim', explode( ',', (string)$value ) ), 'strlen' ) as $pair )
        {
            $parts = explode( ':', $pair, 2 );
            if ( count( $parts ) !== 2 || trim( $parts[0] ) === '' || trim( $parts[1] ) === '' )
                return null;
            $keys[trim( $parts[0] )] = array_values( array_filter( array_map( 'trim', explode( '+', $parts[1] ) ), 'strlen' ) );
        }
        return $keys;
    }
}

}
?>
