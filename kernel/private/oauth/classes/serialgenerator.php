<?php
/**
 * File containing the expPersistentSerialGenerator class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Identifier generator for the integer keys of the REST and OAuth tables (ezprest_clients,
 * ezprest_authorized_clients): the database fills the key as it does for every other kernel table, and the generator
 * reads back the value it chose.
 *
 * - MySQL, SQLite, PostgreSQL: the key is left out of the INSERT; the column's auto_increment or its DEFAULT
 *   nextval(...) fills it, and PDO::lastInsertId() returns it (on PostgreSQL that is lastval(), so the name of the
 *   sequence does not matter: ezprest_clients_id_seq on a new installation, ezprest_clients_s on a site upgraded
 *   from 4.x that has not run the 6.0.15 sequence renames yet).
 * - Oracle: the key is taken from the table's sequence (s_prest_clients, named as the ezoracle schema handler names
 *   it), as PDO_OCI has no lastInsertId().
 *
 * ezcPersistentSequenceGenerator, used before, names one sequence for PostgreSQL and Oracle alike: the name it
 * carried (ezprest_clients_s) is not the one the 6.0 PostgreSQL schema creates, so registering a client failed with
 * "relation ezprest_clients_s does not exist", and on Oracle it wrote PostgreSQL's nextval() syntax.
 */
class expPersistentSerialGenerator extends ezcPersistentIdentifierGenerator
{
    public function preSave( ezcPersistentObjectDefinition $def, ezcDbHandler $db, ezcQueryInsert $q )
    {
        if ( $db->getName() === 'oracle' )
        {
            $q->set( $db->quoteIdentifier( $def->idProperty->columnName ), self::oracleSequenceName( $def->table ) . '.NEXTVAL' );
        }
    }

    public function postSave( ezcPersistentObjectDefinition $def, ezcDbHandler $db )
    {
        if ( $db->getName() === 'oracle' )
        {
            $row = $db->query( 'SELECT ' . self::oracleSequenceName( $def->table ) . '.CURRVAL AS id FROM dual' )->fetch( PDO::FETCH_NUM );
            return $row ? (int)$row[0] : null;
        }
        $id = (int)$db->lastInsertId();
        return ( $db->errorCode() != 0 || $id === 0 ) ? null : $id;
    }

    /**
     * The sequence of $table on Oracle, as eZOracleSchema::sequenceName() names it: 'ez' becomes 's_', other tables
     * get 'se_' in front, cut to 30 characters.
     *
     * @param string $table
     * @return string
     */
    public static function oracleSequenceName( $table )
    {
        if ( class_exists( 'eZOracleSchema' ) && method_exists( 'eZOracleSchema', 'sequenceName' ) )
        {
            return eZOracleSchema::sequenceName( $table );
        }
        $name = preg_replace( '/^ez/', 's_', $table );
        return $name === $table ? substr( 'se_' . $table, 0, 30 ) : $name;
    }
}
