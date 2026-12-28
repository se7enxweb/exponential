<?php
/**
 * File containing the expExtraLanguage class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * A content language beyond the 62 that have a bit in the language masks (table exp_language).
 *
 * Its id is an odd number from FIRST_ID upwards. An odd number above 1 is never the bit of a language, so the id alone
 * says which kind it is. The id must never get into a mask: where a mask is made, use mask(), which is 0 here. What
 * exists in the language is listed in the tables of TABLES; values and names of content keep their tables, with the
 * language code and language_id 0.
 *
 * It cannot be the main language of an object, a class or a state.
 *
 * @package kernel
 */
class expExtraLanguage extends eZContentLanguage
{
    const FIRST_ID = 1000000001;

    /** The tables that list what exists in extra languages */
    const TABLES = array( 'exp_content_translation', 'exp_class_translation', 'exp_state_translation', 'exp_urlalias' );

    static function definition()
    {
        static $definition = null;
        if ( $definition === null )
        {
            $definition = eZContentLanguage::definition();
            $definition['class_name'] = 'expExtraLanguage';
            $definition['name'] = 'exp_language';
        }
        return $definition;
    }

    /** @return bool whether $id is the id of an extra language */
    public static function isExtraID( $id )
    {
        return (int)$id >= self::FIRST_ID && ( (int)$id & 1 ) === 1;
    }

    /**
     * The id after the ones there are.
     *
     * @param int[] $ids
     * @return int
     */
    public static function nextID( array $ids )
    {
        return $ids ? max( self::FIRST_ID, max( array_map( 'intval', $ids ) ) + 2 ) : self::FIRST_ID;
    }

    function mask()
    {
        return 0;
    }

    function isExtra()
    {
        return true;
    }

    /** The objects whose current version has this language */
    function objectCount()
    {
        $db = eZDB::instance();
        $id = (int)$this->ID;
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'exp_content_translation', array(
                array( '$match' => array( 'language_id' => $id ) ),
                array( '$lookup' => array( 'from' => 'ezcontentobject', 'localField' => 'contentobject_id', 'foreignField' => 'id', 'as' => '_obj' ) ),
                array( '$unwind' => '$_obj' ),
                array( '$match' => array( '$expr' => array( '$eq' => array( '$version', '$_obj.current_version' ) ) ) ),
                array( '$count' => 'count' ) ) );
            return $rows ? (int)$rows[0]['count'] : 0;
        }
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS count FROM exp_content_translation, ezcontentobject
                                  WHERE exp_content_translation.language_id = $id AND
                                        ezcontentobject.id = exp_content_translation.contentobject_id AND
                                        ezcontentobject.current_version = exp_content_translation.version" );
        return $rows ? (int)$rows[0]['count'] : 0;
    }

    function classCount()
    {
        return $this->rowCount( 'exp_class_translation', array( 'contentclass_version' => 0 ) );
    }

    /** An extra language is never the main one */
    function objectInitialCount()
    {
        return 0;
    }

    /** Also drafts and old versions keep it: their rows have the id, and nothing could show them without the language */
    protected function isInUse()
    {
        try
        {
            foreach ( self::TABLES as $table )
                if ( $this->rowCount( $table ) > 0 )
                    return true;
        }
        catch ( RuntimeException $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            return true;
        }
        return false;
    }

    /** @throws RuntimeException when the table cannot be read */
    private function rowCount( $table, array $conditions = array() )
    {
        $db = eZDB::instance();
        $conditions['language_id'] = (int)$this->ID;
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( $table, array( array( '$match' => $conditions ), array( '$count' => 'count' ) ) );
            return $rows ? (int)$rows[0]['count'] : 0;
        }
        $where = array();
        foreach ( $conditions as $column => $value )
            $where[] = "$column = $value";
        $rows = $db->arrayQuery( "SELECT COUNT(*) AS count FROM $table WHERE " . implode( ' AND ', $where ) );
        if ( !$rows )
            throw new RuntimeException( "$table could not be read" );
        return (int)$rows[0]['count'];
    }
}
