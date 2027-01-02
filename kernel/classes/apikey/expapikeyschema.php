<?php
/**
 * File containing the expApiKeySchema class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The expapikey table on any engine: whether it exists, and creating it from its definition in share/db_schema.dba
 * through the engine's schema handler (MySQL/MariaDB, PostgreSQL, SQLite, Oracle with ezoracle, MongoDB). Used by
 * update/common/scripts/6.0/createapikeytable.php, for installations made before the table existed; the SQL update
 * files of MySQL, PostgreSQL and SQLite create the same table.
 */
class expApiKeySchema
{
    const TABLE = 'expapikey';

    /**
     * The table's definition, from share/db_schema.dba.
     *
     * @return array table name => definition
     */
    public static function definition()
    {
        $schema = array();
        $file = eZSys::rootDir() . '/share/db_schema.dba';
        if ( is_readable( $file ) )
            $schema = eZDbSchema::read( $file, true );
        if ( isset( $schema['schema'] ) )
            $schema = $schema['schema'];
        return isset( $schema[self::TABLE] ) ? array( self::TABLE => $schema[self::TABLE] ) : array();
    }

    /**
     * Whether the table exists (expKernelTableSchema::has()).
     *
     * @param eZDBInterface|null $db
     * @param bool $fresh ask the database again
     * @return bool|null null when it cannot be told
     */
    public static function exists( $db = null, $fresh = false )
    {
        return expKernelTableSchema::has( self::TABLE, $db, $fresh );
    }

    /**
     * Creates the table when it is missing.
     *
     * @param eZDBInterface|null $db
     * @param string[] $messages what was done, for the command line
     * @return bool whether the table exists afterwards
     */
    public static function install( $db = null, &$messages = array() )
    {
        $db = $db ?: eZDB::instance();
        $exists = self::exists( $db, true );
        if ( $exists === true )
        {
            $messages[] = 'the table expapikey exists already';
            return true;
        }
        if ( $exists === null )
        {
            $messages[] = 'cannot tell whether the table expapikey exists on this database';
            return false;
        }
        $schema = self::definition();
        if ( !$schema )
        {
            $messages[] = 'share/db_schema.dba has no expapikey table';
            return false;
        }
        $type = expKernelTableSchema::type( $db );
        $handler = expKernelTableSchema::handler( $db, $schema );
        if ( !$handler )
        {
            $messages[] = "no schema handler for $type";
            return false;
        }
        $ok = $handler->insertSchema( array( 'schema' => true, 'data' => false, 'table_type' => $type === 'mysql' ? 'innodb' : '' ) );
        $messages[] = $ok ? 'created expapikey' : 'could not create expapikey';
        return $ok && self::exists( $db, true ) === true;
    }
}
?>
