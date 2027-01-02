<?php
/**
 * File containing the expContentLanguageColumns class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The columns that hold language ids and masks, on a PostgreSQL database made from the SQL files of 6.0.0 to 6.0.14:
 * those files made them integer (32 bits), which has room for 30 languages. The id of the 31st is 2147483648, one more
 * than such a column takes. eZContentLanguage::addLanguage() refuses it here, and the upgrade step
 * expUpgradeStepLanguageColumns makes the columns bigint when an administrator starts it. A database made by the
 * installer, and every other engine, has the wide columns.
 *
 * @since 6.0.15
 * @package kernel
 */
class expContentLanguageColumns
{
    /** The highest language id that fits into 32 bits */
    const HIGHEST_NARROW_ID = 1073741824;

    const STEP = '6.0.15-language-columns-64-bit';

    /** Shows what would be done; with --apply it does it */
    const COMMAND = './console exp:upgrade --only=6.0.15-language-columns-64-bit';

    /** @return array table => columns with a language id or mask */
    public static function columns()
    {
        // ezworkflow_event.data_int2 is a number of general use: a language beyond its 32 bits is stored by its code
        return array( 'ezcontent_language' => array( 'id' ) )
             + array_diff_key( expContentLanguagePlaces::COLUMNS, expContentLanguagePlaces::ROWS );
    }

    /**
     * The columns of this database that are too small for the 31st language.
     *
     * @param eZDBInterface $db
     * @throws RuntimeException when the columns cannot be read
     * @return array table => columns; empty on every engine but PostgreSQL
     */
    public static function narrow( $db )
    {
        if ( $db->databaseName() !== 'postgresql' )
            return array();
        $columns = self::columns();
        $rows = expKernelTableSchema::tryArrayQuery( $db, "SELECT table_name AS tname, column_name AS cname FROM information_schema.columns
            WHERE table_schema = current_schema() AND data_type IN ( 'integer', 'smallint' ) AND table_name IN ( '" . implode( "', '", array_keys( $columns ) ) . "' )" );
        if ( !is_array( $rows ) )
            throw new RuntimeException( 'the types of the language columns could not be read' );
        $found = array();
        foreach ( $rows as $row )
            $found[$row['tname']][] = $row['cname'];
        $narrow = array();
        foreach ( $columns as $table => $names )
            if ( isset( $found[$table] ) && array_intersect( $names, $found[$table] ) )
                $narrow[$table] = array_values( array_intersect( $names, $found[$table] ) );
        return $narrow;
    }

    /**
     * Why a language is not added. Pure.
     *
     * @param array $narrow see narrow()
     * @return string
     */
    public static function refusal( array $narrow )
    {
        return sprintf( 'This database has room for 30 content languages: %d columns of %d tables are 32 bits wide (%s ...). Make a backup, then look at what %s would do; with --apply it makes them 64 bits wide.',
                        array_sum( array_map( 'count', $narrow ) ), count( $narrow ), key( $narrow ) . '.' . current( $narrow )[0], self::COMMAND );
    }

    /**
     * One statement for all columns of a table, so that PostgreSQL writes the table once. Keys, indexes, defaults and NOT
     * NULL stay. Pure.
     *
     * @param string $table
     * @param string[] $columns
     * @return string
     */
    public static function statement( $table, array $columns )
    {
        return "ALTER TABLE $table " . implode( ', ', array_map( function ( $column ) { return "ALTER COLUMN $column TYPE bigint"; }, $columns ) );
    }
}
?>
