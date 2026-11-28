<?php
/**
 * File containing the expInterBaseSchema class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * The schema handler of InterBase (the Firebird driver's InterBase profile): Firebird's schema handler with
 * InterBase's DDL.
 *
 *  - Types: NUMERIC(18,0) for bigint (InterBase has no BIGINT keyword; NUMERIC(18,0) is a 64-bit integer in SQL
 *    dialect 3), BLOB SUB_TYPE 1 for text and BLOB SUB_TYPE 0 for binary.
 *  - auto_increment: the generator S_<table> (CREATE GENERATOR) and the trigger T_<table>_BI with GEN_ID(); no
 *    context variables (InterBase has none), so lastSerialID() reads the generator. The trigger's description names
 *    the column (InterBase's generators have no description).
 *  - Descriptions (the .dba name of a renamed index, the mark of a text column kept as VARCHAR): InterBase has no
 *    COMMENT ON, so they are written into the description columns of the system tables (RDB$INDICES,
 *    RDB$RELATION_FIELDS, RDB$TRIGGERS), which InterBase lets the owner of the database update.
 *  - The page size is not read from the database (InterBase has no MON$ tables): 16 KB, as the database should be
 *    made (CREATE DATABASE ... PAGE_SIZE 16384), unless setPageSize() says otherwise.
 *  - Global temporary tables are not told apart in the read back.
 *
 * Written from Embarcadero's InterBase 2020 Language Reference; not tested against a server.
 *
 * @since 6.0.15
 * @package lib
 */
class expInterBaseSchema extends expFirebirdSchema
{
    function schemaName()
    {
        return 'InterBase';
    }

    function convertFromStandardType( $type, $length = null )
    {
        if ( $type === 'bigint' )
            return 'NUMERIC(18,0)';
        return self::interBaseType( parent::convertFromStandardType( $type, $length ) );
    }

    /**
     * Firebird's name of a type as InterBase's.
     *
     * @param string $type
     * @return string
     */
    public static function interBaseType( $type )
    {
        return strtr( $type, array( 'BLOB SUB_TYPE TEXT' => 'BLOB SUB_TYPE 1', 'BLOB SUB_TYPE BINARY' => 'BLOB SUB_TYPE 0' ) );
    }

    function pageSize()
    {
        if ( $this->PageSize === null )
            $this->PageSize = self::DEFAULT_PAGE_SIZE;
        return $this->PageSize;
    }

    function autoIncrementSQLList( $table, $field )
    {
        $generator = $this->sequenceName( $table );
        $trigger = $this->triggerName( $table );
        $column = 'NEW.' . $this->quoteSchemaIdentifier( $field );
        return array(
            "CREATE GENERATOR $generator",
            'CREATE TRIGGER ' . $trigger . ' FOR ' . $this->quoteSchemaIdentifier( $table ) . " ACTIVE BEFORE INSERT POSITION 0 AS\n"
          . "DECLARE VARIABLE moved NUMERIC(18,0);\n"
          . "BEGIN\n"
          . "  IF ($column IS NULL OR $column = 0) THEN\n"
          . "    $column = GEN_ID($generator, 1);\n"
          . "  ELSE IF ($column > GEN_ID($generator, 0)) THEN\n"
          . "    moved = GEN_ID($generator, $column - GEN_ID($generator, 0));\n"
          . 'END',
            self::describeStatement( 'trigger', $trigger, '', $field ),
        );
    }

    /**
     * The statement that sets a description in the system tables (InterBase has no COMMENT ON).
     *
     * @param string $kind trigger, index or column
     * @param string $name the object's name as stored (the table's for a column)
     * @param string $column the column (kind column)
     * @param string $text
     * @return string
     */
    public static function describeStatement( $kind, $name, $column, $text )
    {
        $value = expFirebirdDialect::stringLiteral( $text );
        $name = expFirebirdDialect::stringLiteral( expFirebirdDialect::upper( trim( $name, '"' ) ) );
        switch ( $kind )
        {
            case 'trigger':
                return "UPDATE RDB\$TRIGGERS SET RDB\$DESCRIPTION = $value WHERE RDB\$TRIGGER_NAME = $name";
            case 'index':
                return "UPDATE RDB\$INDICES SET RDB\$DESCRIPTION = $value WHERE RDB\$INDEX_NAME = $name";
            default:
                return "UPDATE RDB\$RELATION_FIELDS SET RDB\$DESCRIPTION = $value WHERE RDB\$RELATION_NAME = $name"
                     . ' AND RDB$FIELD_NAME = ' . expFirebirdDialect::stringLiteral( expFirebirdDialect::upper( trim( $column, '"' ) ) );
        }
    }

    /**
     * A COMMENT ON statement of Firebird's schema handler as InterBase's UPDATE of the system tables; any other
     * statement as it is (a CREATE SEQUENCE as CREATE GENERATOR).
     *
     * @param string $sql
     * @return string
     */
    public static function interBaseStatement( $sql )
    {
        $end = substr( rtrim( $sql ), -1 ) === ';' ? ';' : '';
        $body = $end ? substr( rtrim( $sql ), 0, -1 ) : $sql;
        if ( preg_match( '/^COMMENT ON COLUMN ("[^"]+"|\w+)\.("[^"]+"|\w+) IS (\'.*\')$/s', $body, $m ) )
            return "UPDATE RDB\$RELATION_FIELDS SET RDB\$DESCRIPTION = {$m[3]} WHERE RDB\$RELATION_NAME = "
                 . expFirebirdDialect::stringLiteral( expFirebirdDialect::upper( trim( $m[1], '"' ) ) ) . ' AND RDB$FIELD_NAME = '
                 . expFirebirdDialect::stringLiteral( expFirebirdDialect::upper( trim( $m[2], '"' ) ) ) . $end;
        if ( preg_match( '/^COMMENT ON INDEX ("[^"]+"|\w+) IS (\'.*\')$/s', $body, $m ) )
            return "UPDATE RDB\$INDICES SET RDB\$DESCRIPTION = {$m[2]} WHERE RDB\$INDEX_NAME = "
                 . expFirebirdDialect::stringLiteral( expFirebirdDialect::upper( trim( $m[1], '"' ) ) ) . $end;
        if ( preg_match( '/^CREATE SEQUENCE (\S+)$/', $body, $m ) )
            return 'CREATE GENERATOR ' . $m[1] . $end;
        return $sql;
    }

    function indexComment( $table, $index )
    {
        $comment = parent::indexComment( $table, $index );
        return $comment === null ? null : self::interBaseStatement( $comment );
    }

    function generateTableArrays( $table, $tableDef, $params, $withClosure = true )
    {
        $arrays = parent::generateTableArrays( $table, $tableDef, $params, $withClosure );
        foreach ( $arrays as $key => $list )
            $arrays[$key] = array_map( array( __CLASS__, 'interBaseStatement' ), $list );
        return $arrays;
    }

    function generateAlterFieldSql( $table, $field, $def, $params )
    {
        // InterBase's ALTER COLUMN takes TYPE but not SET/DROP DEFAULT or SET/DROP NOT NULL: the type only
        $t = $this->quoteSchemaIdentifier( $table );
        $f = $this->quoteSchemaIdentifier( $field );
        return "ALTER TABLE $t ALTER COLUMN $f TYPE " . $this->convertFromStandardType( $def['type'], isset( $def['length'] ) ? $def['length'] : null ) . ";\n";
    }

    function isTemporaryTable( $table )
    {
        return false;
    }

    /**
     * The column the trigger of the schema handler numbers (the trigger's description), or null.
     *
     * @param string $table
     * @return string|null
     */
    function autoIncrementColumn( $table )
    {
        $rows = $this->DBInstance->arrayQuery( 'SELECT CAST(RDB$DESCRIPTION AS VARCHAR(255)) AS description FROM RDB$TRIGGERS WHERE RDB$TRIGGER_NAME = '
                                             . expFirebirdDialect::stringLiteral( $this->triggerName( $table ) ) );
        if ( !is_array( $rows ) || !isset( $rows[0]['description'] ) || $rows[0]['description'] === null )
            return null;
        return strtolower( trim( $rows[0]['description'] ) );
    }
}
