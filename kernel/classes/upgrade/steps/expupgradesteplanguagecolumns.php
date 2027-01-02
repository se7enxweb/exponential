<?php
/**
 * File containing the expUpgradeStepLanguageColumns class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * PostgreSQL: the language columns of a database made from the SQL files of 6.0.0 to 6.0.14 become bigint, so that there
 * is room for more than 30 content languages (expContentLanguageColumns). PostgreSQL writes each of these tables anew and
 * nobody can read or write it meanwhile, so this is no part of an upgrade: it runs only when it is named,
 * ./console exp:upgrade --only=6.0.15-language-columns-64-bit, and without --apply shows tables, rows and lock.
 *
 * Each table is a transaction of its own: after an error the tables done before stay done, and the next run goes on.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeStepLanguageColumns extends expUpgradeBaseStep
{
    /** Seconds to wait for a table another connection uses: while this waits, every later reader waits behind it */
    const LOCK_WAIT = 10;

    public function id()
    {
        return expContentLanguageColumns::STEP;
    }

    public function stage()
    {
        return 'database';
    }

    public function description()
    {
        return 'Room for more than 30 content languages: the language columns 64 bits wide (only when named with --only; each table is locked while it is written)';
    }

    public function engines()
    {
        return array( 'postgresql' );
    }

    public function optional()
    {
        return true;
    }

    public function detect( expUpgradeContext $context )
    {
        $narrow = expContentLanguageColumns::narrow( $context->db() );
        if ( !$narrow )
            return self::effect( self::PRESENT, 'every language column is 64 bits wide' );
        return self::effect( self::MISSING, sprintf( '%d language columns of %d tables are 32 bits wide', array_sum( array_map( 'count', $narrow ) ), count( $narrow ) ) );
    }

    public function plan( expUpgradeContext $context )
    {
        $db = $context->db();
        $lines = array();
        foreach ( expContentLanguageColumns::narrow( $db ) as $table => $columns )
        {
            $rows = expKernelTableSchema::tryArrayQuery( $db, "SELECT COUNT(*) AS amount FROM $table" );
            $size = expKernelTableSchema::tryArrayQuery( $db, "SELECT pg_total_relation_size( '$table' ) AS bytes" );
            $lines[] = sprintf( '%s: %s rows%s, %s to bigint', $table, $rows ? $rows[0]['amount'] : 'unknown number of',
                                $size ? sprintf( ' (%.1f MB with indexes)', $size[0]['bytes'] / 1048576 ) : '', implode( ', ', $columns ) );
        }
        if ( $lines )
        {
            $lines[] = 'lock: PostgreSQL writes each table and its indexes anew, one table after the other; until a table is done nobody can read or write it (ACCESS EXCLUSIVE), so pages wait. Run it while nobody works on the site';
            $lines[] = 'disk: free space for a second copy of the largest table is needed while it runs';
            $lines[] = sprintf( 'a table that other connections use for more than %d seconds ends the run; the tables done before stay done, run it again', self::LOCK_WAIT );
        }
        return $lines;
    }

    public function apply( expUpgradeContext $context )
    {
        $db = $context->db();
        $done = array();
        foreach ( expContentLanguageColumns::narrow( $db ) as $table => $columns )
        {
            $db->begin();
            try
            {
                expUpgradeCatalog::execute( $db, "SET LOCAL lock_timeout = '" . self::LOCK_WAIT . "s';\n" . expContentLanguageColumns::statement( $table, $columns ) . ";\n" );
            }
            catch ( Exception $e )
            {
                $db->rollback();
                throw new RuntimeException( "$table was not changed: " . $e->getMessage() . ( $done ? '. Done before: ' . implode( '; ', $done ) : '' ) . '. Run the command again to go on.' );
            }
            $db->commit();
            // the statistics of a changed column are gone
            expKernelTableSchema::tryArrayQuery( $db, "ANALYZE $table" );
            $done[] = "$table: " . implode( ', ', $columns ) . ' to bigint';
        }
        return $done;
    }
}
?>
