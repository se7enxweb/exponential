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

    /** The row of ezsite_data with the highest id ever given: the id of a removed language is not used again */
    const LAST_ID_NAME = 'exp-extra-languages-last-id';

    /** The tables that adding a language reads and writes */
    const LOCKED_TABLES = array( 'ezcontent_language', 'exp_language', 'ezsite_data' );

    /** The tables that list what exists in extra languages */
    const TABLES = array( 'exp_content_translation', 'exp_class_translation', 'exp_state_translation', 'exp_urlalias' );

    /** The columns of their keys that hold a text, the others hold a number */
    const TEXT_COLUMNS = array( 'action', 'action_type', 'text_md5' );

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
     * Every extra language, read from the database.
     *
     * @throws RuntimeException when the table cannot be read
     * @return expExtraLanguage[]
     */
    public static function fetchAll()
    {
        $languages = array();
        foreach ( self::rows( 'exp_language', 'SELECT id, name, locale, disabled FROM exp_language ORDER BY name', array( array( '$sort' => array( 'name' => 1 ) ) ) ) as $row )
            $languages[] = new expExtraLanguage( array( 'id' => (int)$row['id'], 'name' => $row['name'], 'locale' => $row['locale'], 'disabled' => (int)$row['disabled'] ) );
        return $languages;
    }

    /**
     * The highest id that rows of the tables of TABLES have. A save at the moment its language is removed can leave some,
     * and they must not turn up in the next language.
     *
     * @throws RuntimeException when a table cannot be read
     * @return int 0 without a row
     */
    public static function highestUsedID()
    {
        $highest = 0;
        foreach ( self::TABLES as $table )
        {
            $rows = self::rows( $table, "SELECT MAX( language_id ) AS highest FROM $table",
                                array( array( '$group' => array( '_id' => null, 'highest' => array( '$max' => '$language_id' ) ) ) ) );
            if ( $rows )
                $highest = max( $highest, (int)$rows[0]['highest'] );
        }
        return $highest;
    }

    /**
     * An id that no extra language ever had, and notes it in ezsite_data. Called under the lock on LOCKED_TABLES.
     *
     * @param int[] $usedIDs the ids in exp_language and highestUsedID()
     * @throws RuntimeException when the highest id cannot be read or noted
     * @return int
     */
    public static function takeID( array $usedIDs )
    {
        $noted = expExtraLanguageState::value( self::LAST_ID_NAME );
        $highest = max( array_merge( array( 0, (int)$noted ), array_map( 'intval', $usedIDs ) ) );
        $id = max( self::FIRST_ID, $highest + 2 );
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            $done = $db->upsert( 'ezsite_data', array( 'name' => self::LAST_ID_NAME ), array( 'name' => self::LAST_ID_NAME, 'value' => (string)$id ) );
        else
            $done = $db->query( $noted === '' ? "INSERT INTO ezsite_data ( name, value ) VALUES ( '" . self::LAST_ID_NAME . "', '$id' )"
                                              : "UPDATE ezsite_data SET value = '$id' WHERE name = '" . self::LAST_ID_NAME . "'" );
        if ( $done === false )
            throw new RuntimeException( 'the id of the new language could not be noted' );
        return $id;
    }

    /**
     * Whether a policy limited to languages allows one, where the bits cannot tell.
     *
     * @param int|false $languageID false: any language
     * @param string[] $codes the languages of the limitation
     * @return bool|null null: compare the bits
     */
    public static function isAllowedBy( $languageID, array $codes )
    {
        if ( $languageID === false )
        {
            foreach ( $codes as $code )
            {
                $language = eZContentLanguage::fetchByLocale( $code );
                if ( $language && $language->isExtra() )
                    return true;
            }
            return null;
        }
        if ( !self::isExtraID( $languageID ) )
            return null;
        $language = eZContentLanguage::fetch( $languageID );
        return $language && in_array( $language->attribute( 'locale' ), $codes, true );
    }

    function mask()
    {
        return 0;
    }

    function isExtra()
    {
        return true;
    }

    /** Not correlated, so that MongoDB can read it too */
    function objectSQL( $objectTable )
    {
        return "$objectTable.id IN ( SELECT exp_ct.contentobject_id FROM exp_content_translation exp_ct, ezcontentobject exp_co
                WHERE exp_co.id = exp_ct.contentobject_id AND exp_co.current_version = exp_ct.version AND exp_ct.language_id = " . (int)$this->ID . ' )';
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
            return in_array( $this->attribute( 'locale' ), self::codesInTags(), true );
        }
        catch ( RuntimeException $e )
        {
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
            return true;
        }
    }

    /**
     * The codes of the extra languages that a tag of the extension eztags has a keyword in: it has the code, and 0 as
     * language_id.
     *
     * @throws RuntimeException when the table is there and cannot be read
     * @return string[]
     */
    private static function codesInTags()
    {
        $places = new expContentLanguagePlaces( eZDB::instance() );
        if ( !in_array( 'eztags_keyword', $places->tables(), true ) )
            return array();
        return array_column( self::rows( 'eztags_keyword', 'SELECT DISTINCT locale FROM eztags_keyword WHERE language_id = 0',
                                         array( array( '$match' => array( 'language_id' => 0 ) ), array( '$group' => array( '_id' => '$locale' ) ),
                                                array( '$project' => array( '_id' => 0, 'locale' => '$_id' ) ) ) ), 'locale' );
    }

    /**
     * What uses each extra language, for a list of all of them: one statement per table and not some per language.
     *
     * @throws RuntimeException when a table cannot be read
     * @return array id => array( 'objects' => with a current version in it, 'classes' => int, 'in_use' => bool )
     */
    public static function usage()
    {
        $usage = array();
        $ids = array();
        foreach ( eZContentLanguage::fetchList() as $language )
        {
            if ( !$language->isExtra() )
                continue;
            $id = (int)$language->attribute( 'id' );
            $ids[$language->attribute( 'locale' )] = $id;
            $usage[$id] = array( 'objects' => 0, 'classes' => 0, 'in_use' => false );
        }
        if ( !$usage )
            return $usage;

        $group = array( '$group' => array( '_id' => '$language_id', 'count' => array( '$sum' => 1 ) ) );
        $project = array( '$project' => array( '_id' => 0, 'language_id' => '$_id', 'count' => 1 ) );
        $counts = array(
            'objects' => array( 'exp_content_translation',
                'SELECT t.language_id AS language_id, COUNT(*) AS count FROM exp_content_translation t, ezcontentobject o
                 WHERE o.id = t.contentobject_id AND o.current_version = t.version GROUP BY t.language_id',
                array( array( '$lookup' => array( 'from' => 'ezcontentobject', 'localField' => 'contentobject_id', 'foreignField' => 'id', 'as' => '_obj' ) ),
                       array( '$unwind' => '$_obj' ),
                       array( '$match' => array( '$expr' => array( '$eq' => array( '$version', '$_obj.current_version' ) ) ) ),
                       $group, $project ) ),
            'classes' => array( 'exp_class_translation',
                'SELECT language_id, COUNT(*) AS count FROM exp_class_translation WHERE contentclass_version = 0 GROUP BY language_id',
                array( array( '$match' => array( 'contentclass_version' => 0 ) ), $group, $project ) ) );
        foreach ( $counts as $key => list( $table, $sql, $pipeline ) )
            foreach ( self::rows( $table, $sql, $pipeline ) as $row )
                if ( isset( $usage[(int)$row['language_id']] ) )
                    $usage[(int)$row['language_id']][$key] = (int)$row['count'];

        // drafts, old versions, states and addresses too
        foreach ( self::TABLES as $table )
            foreach ( self::rows( $table, "SELECT language_id, COUNT(*) AS count FROM $table GROUP BY language_id", array( $group, $project ) ) as $row )
                if ( isset( $usage[(int)$row['language_id']] ) )
                    $usage[(int)$row['language_id']]['in_use'] = true;
        foreach ( self::codesInTags() as $code )
            if ( isset( $ids[$code] ) )
                $usage[$ids[$code]]['in_use'] = true;
        return $usage;
    }

    /** @throws RuntimeException when the table cannot be read */
    private function rowCount( $table, array $conditions = array() )
    {
        $conditions['language_id'] = (int)$this->ID;
        $where = array();
        foreach ( $conditions as $column => $value )
            $where[] = "$column = $value";
        $rows = self::rows( $table, "SELECT COUNT(*) AS count FROM $table WHERE " . implode( ' AND ', $where ),
                            array( array( '$match' => $conditions ), array( '$count' => 'count' ) ) );
        return $rows ? (int)$rows[0]['count'] : 0;
    }

    /**
     * The rows of a statement, on MongoDB of a pipeline. A failed read is never an empty result.
     *
     * @param string $table
     * @param string $sql
     * @param array $pipeline
     * @param int|false $server
     * @throws RuntimeException when the table cannot be read
     * @return array
     */
    public static function rows( $table, $sql, array $pipeline, $server = eZDBInterface::SERVER_MASTER )
    {
        $db = eZDB::instance();
        $error = '';
        try
        {
            if ( $db->databaseName() === 'mongo' )
            {
                // aggregate() gives an empty array for an error, and leaves its message
                $db->setError();
                $rows = $db->aggregate( $table, $pipeline );
                if ( $db->ErrorMessage !== '' )
                {
                    $error = ': ' . $db->ErrorMessage;
                    $rows = false;
                }
            }
            else
                $rows = $db->arrayQuery( $sql, array(), $server );
        }
        catch ( eZDBException $e )
        {
            $rows = false;
            $error = ': ' . $e->getMessage();
        }
        if ( !is_array( $rows ) )
            throw new RuntimeException( "$table could not be read$error" );
        return $rows;
    }

    /**
     * Makes these the rows of one thing in its table of translations; only what differs is written. Belongs into the
     * transaction of the caller.
     *
     * @param string $table one of TABLES
     * @param int[] $where column => value, the key without the language
     * @param array $rows id of the language => column => text, each row with the same columns
     * @throws RuntimeException when the table cannot be read or written
     */
    public static function replaceRows( $table, array $where, array $rows )
    {
        eZContentLanguage::requireCompleteList();
        if ( !eZContentLanguage::extraIDs() )
            return;
        $db = eZDB::instance();
        $old = array();
        foreach ( self::rows( $table, "SELECT * FROM $table WHERE " . self::whereSQL( $where ),
                              array( array( '$match' => $where ), array( '$project' => array( '_id' => 0 ) ) ) ) as $row )
            $old[(int)$row['language_id']] = $row;
        foreach ( array_keys( array_diff_key( $old, $rows ) ) as $languageID )
            self::deleteRows( $table, $where + array( 'language_id' => $languageID ) );
        foreach ( $rows as $languageID => $row )
        {
            $row = array_map( 'strval', $row );
            if ( isset( $old[$languageID] ) && !array_diff_assoc( $row, array_map( 'strval', $old[$languageID] ) ) )
                continue;
            $key = $where + array( 'language_id' => (int)$languageID );
            if ( $db->databaseName() === 'mongo' )
                $done = $db->upsert( $table, $key, $key + $row );
            else
            {
                $values = array();
                foreach ( $row as $column => $text )
                    // a long text is a parameter where a statement cannot hold it (Oracle)
                    $values[$column] = $db->bindingType() != eZDBInterface::BINDING_NO && strlen( $text ) > 2000
                        ? $db->bindVariable( $text, array( 'name' => $column, 'datatype' => 'text' ) ) : "'" . $db->escapeString( $text ) . "'";
                if ( isset( $old[$languageID] ) )
                {
                    $set = array();
                    foreach ( $values as $column => $value )
                        $set[] = "$column = $value";
                    $done = $db->query( "UPDATE $table SET " . implode( ', ', $set ) . ' WHERE ' . self::whereSQL( $key ) );
                }
                else
                    $done = $db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $key + $values ) ) . ' ) VALUES ( ' . implode( ', ', $key + $values ) . ' )' );
            }
            if ( $done === false )
                throw new RuntimeException( "$table: the language $languageID of " . self::whereSQL( $where ) . ' could not be saved' );
        }
    }

    /**
     * Removes the rows of one thing from its table of translations.
     *
     * @param string $table one of TABLES
     * @param array $where column => value
     * @throws RuntimeException when they cannot be removed
     */
    public static function removeRows( $table, array $where )
    {
        eZContentLanguage::requireCompleteList();
        if ( eZContentLanguage::extraIDs() )
            self::deleteRows( $table, $where );
    }

    private static function deleteRows( $table, array $where )
    {
        $db = eZDB::instance();
        $done = $db->databaseName() === 'mongo' ? $db->deleteWhere( $table, $where ) : $db->query( "DELETE FROM $table WHERE " . self::whereSQL( $where ) );
        if ( $done === false )
            throw new RuntimeException( "$table: " . self::whereSQL( $where ) . ' could not be removed' );
    }

    private static function whereSQL( array $where )
    {
        $terms = array();
        foreach ( $where as $column => $value )
            $terms[] = "$column = " . ( in_array( $column, self::TEXT_COLUMNS, true ) ? "'" . eZDB::instance()->escapeString( $value ) . "'" : (int)$value );
        return implode( ' AND ', $terms );
    }
}
