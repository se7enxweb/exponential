<?php
/**
 * File containing the expClassTranslation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The names of classes in extra languages (expExtraLanguage), table exp_class_translation.
 *
 * A class has its names in all languages in serialized_name_list. This table is for them what ezcontentclass_name is for
 * the other languages: for lists the database sorts by name, and to know where a language is in use.
 *
 * @package kernel
 */
class expClassTranslation
{
    const TABLE = 'exp_class_translation';

    /**
     * Makes the rows of a version of a class these names. Belongs into the transaction of the caller.
     *
     * @param int $classID
     * @param int $version
     * @param string[] $names id of the language => name
     * @throws RuntimeException when the table cannot be read or written
     */
    public static function store( $classID, $version, array $names )
    {
        eZContentLanguage::requireCompleteList();
        if ( !eZContentLanguage::extraIDs() )
            return;
        $classID = (int)$classID;
        $version = (int)$version;
        $db = eZDB::instance();
        $rows = array();
        foreach ( expExtraLanguage::rows( self::TABLE, 'SELECT language_id, name FROM ' . self::TABLE . " WHERE contentclass_id = $classID AND contentclass_version = $version",
                                          array( array( '$match' => array( 'contentclass_id' => $classID, 'contentclass_version' => $version ) ),
                                                 array( '$project' => array( '_id' => 0, 'language_id' => 1, 'name' => 1 ) ) ) ) as $row )
            $rows[(int)$row['language_id']] = (string)$row['name'];
        foreach ( array_keys( array_diff_key( $rows, $names ) ) as $languageID )
            self::remove( array( 'contentclass_id' => $classID, 'contentclass_version' => $version, 'language_id' => $languageID ) );
        foreach ( $names as $languageID => $name )
        {
            $languageID = (int)$languageID;
            $name = (string)$name;
            if ( isset( $rows[$languageID] ) && $rows[$languageID] === $name )
                continue;
            if ( $db->databaseName() === 'mongo' )
            {
                $key = array( 'contentclass_id' => $classID, 'contentclass_version' => $version, 'language_id' => $languageID );
                $done = $db->upsert( self::TABLE, $key, $key + array( 'name' => $name ) );
            }
            else
            {
                $text = "'" . $db->escapeString( $name ) . "'";
                $done = $db->query( isset( $rows[$languageID] )
                    ? 'UPDATE ' . self::TABLE . " SET name = $text WHERE contentclass_id = $classID AND contentclass_version = $version AND language_id = $languageID"
                    : 'INSERT INTO ' . self::TABLE . " ( contentclass_id, contentclass_version, language_id, name ) VALUES ( $classID, $version, $languageID, $text )" );
            }
            if ( $done === false )
                throw new RuntimeException( "the name of class $classID could not be saved in the language $languageID" );
        }
    }

    public static function removeVersion( $classID, $version )
    {
        self::removeIfUsed( array( 'contentclass_id' => (int)$classID, 'contentclass_version' => (int)$version ) );
    }

    /** All versions of a class lose the language. */
    public static function removeLanguage( $classID, $languageID )
    {
        self::removeIfUsed( array( 'contentclass_id' => (int)$classID, 'language_id' => (int)$languageID ) );
    }

    private static function removeIfUsed( array $where )
    {
        eZContentLanguage::requireCompleteList();
        if ( eZContentLanguage::extraIDs() )
            self::remove( $where );
    }

    private static function remove( array $where )
    {
        $db = eZDB::instance();
        $terms = array();
        foreach ( $where as $column => $value )
            $terms[] = "$column = $value";
        $done = $db->databaseName() === 'mongo' ? $db->deleteWhere( self::TABLE, $where )
                                                : $db->query( 'DELETE FROM ' . self::TABLE . ' WHERE ' . implode( ' AND ', $terms ) );
        if ( $done === false )
            throw new RuntimeException( 'names in ' . self::TABLE . ' could not be removed' );
    }
}
