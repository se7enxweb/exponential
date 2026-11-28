<?php
/**
 * File containing the expODBCPlatformReader class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Reads the tables of a platform reached through the generic ODBC driver (Snowflake, BigQuery, Databricks, Teradata,
 * OpenEdge, FileMaker, Exasol, Ingres: expODBCPlatforms) for expAccessImport, which makes the tables in the site's
 * database or another data table connection and copies the rows (exp:odbc:import).
 *
 * Tables and columns come from the platform's catalogue, else from SQLTables and SQLColumns (PHP's odbc extension);
 * keys are not read (the warehouses do not enforce them): the import makes tables without a primary key, unless the
 * caller names key columns.
 *
 * @since 6.0.15
 * @package kernel
 */
class expODBCPlatformReader extends expAccessReader
{
    /** @var expODBCDB */
    protected $db;

    /** @var string the source's name for the reports (the connection's identifier) */
    protected $source = '';

    /** @var array table => key columns, as the caller names them */
    protected $keys = array();

    /** @var array table => description, read once */
    protected $described = array();

    /**
     * @param expODBCDB $db a connection to a platform
     * @param string $source the connection's identifier
     * @param array $keys table => key columns (optional)
     * @throws RuntimeException when $db reaches no platform of expODBCPlatforms
     */
    public function __construct( $db, $source = '', array $keys = array() )
    {
        if ( !$db instanceof expODBCDB || $db->platform() === '' )
            throw new RuntimeException( 'The source is no connection to an ODBC platform (' . implode( ', ', expODBCPlatforms::names() ) . ')' );
        $this->db = $db;
        $this->source = (string)$source;
        $this->file = $this->source;
        $this->keys = $keys;
        $this->db->setErrorHandling( eZDB::ERROR_HANDLING_EXCEPTIONS );
    }

    public function name()
    {
        return 'odbc:' . $this->db->platform();
    }

    public function format()
    {
        return expODBCPlatforms::profile( $this->db->platform() )['label'];
    }

    /** @return expODBCDB */
    public function db()
    {
        return $this->db;
    }

    public function tables()
    {
        return array_keys( $this->db->eZTableList() );
    }

    public function table( $table )
    {
        if ( isset( $this->described[$table] ) )
            return $this->described[$table];
        $description = array( 'fields' => array(), 'primary' => array(), 'indexes' => array() );
        foreach ( (array)$this->db->platformColumns( $table ) as $name => $column )
        {
            $length = (int)$column['size'];
            $scale = (int)$column['scale'];
            if ( preg_match( '/\(\s*(\d+)\s*(?:,\s*(\d+)\s*)?\)/', (string)$column['type'], $m ) )
            {
                $length = $length ?: (int)$m[1];
                $scale = $scale ?: ( isset( $m[2] ) ? (int)$m[2] : 0 );
            }
            $type = expODBCPlatforms::readerType( $column['type'], $scale );
            $description['fields'][$name] = array( 'type' => $type, 'length' => $length, 'scale' => $scale,
                                                   'not_null' => !$column['nullable'], 'auto' => $type === 'counter' );
        }
        if ( isset( $this->keys[$table] ) )
            $description['primary'] = array_values( array_intersect( (array)$this->keys[$table], array_keys( $description['fields'] ) ) );
        return $this->described[$table] = $description;
    }

    public function rows( $table, callable $each )
    {
        $fields = $this->table( $table )['fields'];
        $pdo = $this->db->pdo();
        $statement = $pdo->query( 'SELECT * FROM ' . $this->db->sqlQuoteIdentifier( $table ) );
        $count = 0;
        while ( ( $data = $statement->fetch( PDO::FETCH_ASSOC ) ) !== false )
        {
            // the catalogue's names in the kernel's case, the result's as the platform stores them
            $data = array_change_key_case( $data, CASE_LOWER );
            $row = array();
            foreach ( $fields as $name => $field )
            {
                $key = strtolower( $name );
                $value = array_key_exists( $key, $data ) ? $data[$key] : null;
                if ( is_resource( $value ) )
                    $value = stream_get_contents( $value );
                if ( $value !== null )
                {
                    if ( $field['type'] === 'binary' )
                        $value = new expAccessBinary( $value );
                    elseif ( $field['type'] === 'datetime' )
                        $value = self::date( $value );
                    elseif ( $field['type'] === 'boolean' )
                        $value = $value && $value !== '0' && strtolower( (string)$value ) !== 'false' ? 1 : 0;
                }
                $row[$name] = $value;
            }
            $each( $row );
            $count++;
        }
        $statement->closeCursor();
        return $count;
    }
}
?>
