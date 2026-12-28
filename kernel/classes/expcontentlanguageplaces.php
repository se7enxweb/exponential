<?php
/**
 * File containing the expContentLanguagePlaces class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The places of the content languages: the bits 1 to eZContentLanguage::maxCount() of the language masks.
 *
 * A language can be removed when no object and no class has it any more. Old versions and drafts, their attributes and
 * names, URL aliases, states, tags and the approval and multiplexer events of workflows may still carry its bit. A new
 * language on that bit would take them over: a draft written in German would be shown as French, and an approval for
 * German would hold back French. So a place is given to a new language only when no row carries its bit
 * (free()), whoever removed the language, Exponential or an Exponential Platform on the same database, and
 * expContentLanguageLeftovers removes what is left over.
 *
 * Read with one "SELECT column, COUNT(*) ... GROUP BY column" for each column: no table is locked.
 *
 * @package kernel
 */
class expContentLanguagePlaces
{
    /** The command that shows and removes the leftovers */
    const COMMAND = './console exp:language:purge-leftovers';

    /**
     * Every column that holds a language id or mask: table => columns. Exponential Platform uses the same list. A table
     * that is not installed is left out (tags; ezcontentclass_attribute_ml is made by Exponential Platform).
     */
    const COLUMNS = array(
        'ezcontentobject' => array( 'language_mask', 'initial_language_id' ),
        'ezcontentobject_version' => array( 'language_mask', 'initial_language_id' ),
        'ezcontentobject_attribute' => array( 'language_id' ),
        'ezcontentobject_name' => array( 'language_id' ),
        'ezcontentclass' => array( 'language_mask', 'initial_language_id' ),
        'ezcontentclass_name' => array( 'language_id' ),
        'ezcontentclass_attribute_ml' => array( 'language_id' ),
        'ezurlalias_ml' => array( 'lang_mask' ),
        'ezcobj_state' => array( 'language_mask', 'default_language_id' ),
        'ezcobj_state_language' => array( 'language_id' ),
        'ezcobj_state_group' => array( 'language_mask', 'default_language_id' ),
        'ezcobj_state_group_language' => array( 'language_id', 'real_language_id' ),
        'eztags' => array( 'language_mask', 'main_language_id' ),
        'eztags_keyword' => array( 'language_id' ),
        'ezworkflow_event' => array( 'data_int2' ),
    );

    /** Tables above of which only some rows hold languages: table => column => values. Other events have other data there. */
    const ROWS = array(
        'ezworkflow_event' => array( 'workflow_type_string' => array( 'event_ezapprove', 'event_ezmultiplexer' ) ),
    );

    /** The tables above that an installation may not have */
    const OPTIONAL_TABLES = array( 'ezcontentclass_attribute_ml', 'eztags', 'eztags_keyword' );

    /** @var eZDBInterface */
    private $db;

    /** @var array|null see usage() */
    private $usage = null;

    public function __construct( $db )
    {
        $this->db = $db;
    }

    /** @return int[] every place, the lowest first */
    public static function all()
    {
        $places = array();
        for ( $i = 1; $i <= eZContentLanguage::maxCount(); $i++ )
            $places[] = 1 << $i;
        return $places;
    }

    /**
     * @throws RuntimeException when the tables cannot be listed
     * @return string[] the tables of COLUMNS this database has
     */
    public function tables()
    {
        // MongoDB answers for a collection that does not exist as for an empty one
        if ( $this->db->databaseName() === 'mongo' )
            return array_keys( self::COLUMNS );
        $found = $this->db->eZTableList( eZDBInterface::SERVER_MASTER );
        // a failed read: the optional tables would be left out, and what they still use would look free
        if ( !$found )
            throw new RuntimeException( 'the list of the tables could not be read' );
        $tables = array();
        foreach ( array_keys( self::COLUMNS ) as $table )
            if ( isset( $found[$table] ) || !in_array( $table, self::OPTIONAL_TABLES, true ) )
                $tables[] = $table;
        return $tables;
    }

    /**
     * The values of the language columns with their number of rows.
     *
     * @throws RuntimeException when a column cannot be read
     * @return array table => column => value => number of rows
     */
    public function usage()
    {
        if ( $this->usage !== null )
            return $this->usage;
        $usage = array();
        foreach ( $this->tables() as $table )
        {
            $match = array();
            $where = array();
            foreach ( isset( self::ROWS[$table] ) ? self::ROWS[$table] : array() as $name => $values )
            {
                $match[$name] = array( '$in' => $values );
                $where[] = "$name IN ( '" . implode( "', '", $values ) . "' )";
            }
            foreach ( self::COLUMNS[$table] as $column )
            {
                if ( $this->db->databaseName() === 'mongo' )
                {
                    // aggregate() gives an empty array for an error too, which would make every place look free
                    $this->db->setError();
                    $rows = $this->db->aggregate( $table, array_merge( $match ? array( array( '$match' => $match ) ) : array(), array(
                        array( '$group' => array( '_id' => '$' . $column, 'row_count' => array( '$sum' => 1 ) ) ),
                        array( '$project' => array( '_id' => 0, $column => '$_id', 'row_count' => 1 ) ) ) ) );
                    if ( $this->db->ErrorMessage !== '' )
                        throw new RuntimeException( "$table.$column could not be read: " . $this->db->ErrorMessage );
                }
                else
                    $rows = $this->db->arrayQuery( "SELECT $column, COUNT(*) AS row_count FROM $table" . ( $where ? ' WHERE ' . implode( ' AND ', $where ) : '' ) . " GROUP BY $column", array(), eZDBInterface::SERVER_MASTER );
                if ( !is_array( $rows ) )
                    throw new RuntimeException( "$table.$column could not be read" );
                $usage[$table][$column] = array();
                foreach ( $rows as $row )
                    $usage[$table][$column][(int)$row[$column]] = (int)$row['row_count'];
            }
        }
        return $this->usage = $usage;
    }

    /**
     * Where the bits without a language are still in use.
     *
     * @param int[] $languageIDs the ids of the content languages there are
     * @return array bit => table => number of rows (of the column with the most)
     */
    public function leftovers( array $languageIDs )
    {
        $leftovers = array();
        $gone = array_diff( self::all(), array_map( 'intval', $languageIDs ) );
        foreach ( $this->usage() as $table => $columns )
        {
            $perBit = array();
            foreach ( $columns as $column => $values )
                foreach ( $values as $value => $rows )
                    // a negative number is no set of languages
                    if ( $value > 1 )
                        foreach ( $gone as $bit )
                            if ( $value & $bit )
                                $perBit[$bit][$column] = ( isset( $perBit[$bit][$column] ) ? $perBit[$bit][$column] : 0 ) + $rows;
            foreach ( $perBit as $bit => $counts )
                $leftovers[$bit][$table] = max( $counts );
        }
        ksort( $leftovers );
        return $leftovers;
    }

    /**
     * The places a new language can have, the lowest first: no language has them and no row carries their bit.
     *
     * @param int[] $languageIDs the ids of the content languages there are
     * @return int[]
     */
    public function free( array $languageIDs )
    {
        $free = array_diff( self::all(), array_map( 'intval', $languageIDs ) );
        // the first language of an installation takes over the base data, which is loaded before it on some ways
        if ( $languageIDs )
        {
            try
            {
                $free = array_diff( $free, array_keys( $this->leftovers( $languageIDs ) ) );
            }
            catch ( expDBUnsupportedException $e )
            {
                // a database that cannot group rows cannot hold content either (Cassandra, ScyllaDB)
                eZDebug::writeWarning( 'The free places of the content languages are not checked: ' . $e->getMessage(), __METHOD__ );
            }
        }
        return array_values( $free );
    }

    /**
     * Why no language can be added although fewer than eZContentLanguage::maxCount() exist.
     *
     * @param int[] $languageIDs
     * @return string
     */
    public function refusal( array $languageIDs )
    {
        return sprintf( 'No place for another content language: %d of %d places have a language, and content of removed languages is left in the other %d: %s. Show it with %s; with --apply the command removes it.',
                        count( $languageIDs ), eZContentLanguage::maxCount(), eZContentLanguage::maxCount() - count( $languageIDs ),
                        self::describe( $this->leftovers( $languageIDs ) ), self::COMMAND );
    }

    /**
     * The leftovers as text, by table: "ezcontentobject_version (3 rows), ...". Pure.
     *
     * @param array $leftovers see leftovers()
     * @return string
     */
    public static function describe( array $leftovers )
    {
        $tables = array();
        foreach ( $leftovers as $counts )
            foreach ( $counts as $table => $rows )
                $tables[$table] = ( isset( $tables[$table] ) ? $tables[$table] : 0 ) + $rows;
        $text = array();
        foreach ( $tables as $table => $rows )
            $text[] = $table . ' (' . $rows . ( $rows === 1 ? ' row)' : ' rows)' );
        return implode( ', ', $text );
    }
}
