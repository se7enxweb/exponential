<?php
/**
 * File containing the expKernelTransferRunSchema class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The table exp_transfer_run on any engine: whether it exists, and creating it from its definition in
 * share/db_schema.dba through the engine's schema handler (MySQL/MariaDB, PostgreSQL, SQLite, Oracle with ezoracle,
 * MongoDB). Used by update/common/scripts/6.0/createtransferruntable.php for installations made before the table
 * existed; the SQL update files of MySQL, PostgreSQL and SQLite create the same table. The history
 * (expKernelTransferHistory) asks exists() once per process and writes nothing while the table is missing, so no
 * tool breaks on an installation that has not been updated yet.
 *
 * @since 6.0.15
 * @package kernel
 */
class expKernelTransferRunSchema
{
    const TABLE = 'exp_transfer_run';

    /**
     * The table's definition, from share/db_schema.dba.
     *
     * @param string|null $file
     * @return array table name => definition
     */
    public static function definition( $file = null )
    {
        $schema = array();
        $file = $file ?: eZSys::rootDir() . '/share/db_schema.dba';
        if ( is_readable( $file ) )
            $schema = eZDbSchema::read( $file, true );
        if ( isset( $schema['schema'] ) )
            $schema = $schema['schema'];
        return isset( $schema[self::TABLE] ) ? array( self::TABLE => $schema[self::TABLE] ) : array();
    }

    /**
     * Whether the table exists (asked once per database connection and process).
     *
     * @param eZDBInterface|null $db
     * @param bool $fresh ask the database again
     * @return bool|null null when it cannot be told
     */
    public static function exists( $db = null, $fresh = false )
    {
        return expKernelTableSchema::has( self::TABLE, $db, $fresh );
    }

    /** Forgets what exists() found (tests, after install()). */
    public static function reset()
    {
        expKernelTableSchema::forget( self::TABLE );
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
            $messages[] = 'the table exp_transfer_run exists already';
            return true;
        }
        if ( $exists === null )
        {
            $messages[] = 'cannot tell whether the table exp_transfer_run exists on this database';
            return false;
        }
        $schema = self::definition();
        if ( !$schema )
        {
            $messages[] = 'share/db_schema.dba has no exp_transfer_run table';
            return false;
        }
        $type = expAuditIndexSchema::type( $db );
        $handler = expKernelTableSchema::handler( $db, $schema );
        if ( !$handler )
        {
            $messages[] = "no schema handler for $type";
            return false;
        }
        $ok = $handler->insertSchema( array( 'schema' => true, 'data' => false, 'table_type' => $type === 'mysql' ? 'innodb' : '' ) );
        $messages[] = $ok ? 'created exp_transfer_run' : 'could not create exp_transfer_run';
        return $ok && self::exists( $db, true ) === true;
    }
}
