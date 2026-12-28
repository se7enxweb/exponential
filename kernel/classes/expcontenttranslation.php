<?php
/**
 * File containing the expContentTranslation class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The extra languages (expExtraLanguage) of the versions of objects, table exp_content_translation.
 *
 * What the bits of ezcontentobject_version.language_mask are for the other languages: a row for each extra language a
 * version has values in. An object has the ones of its current version. The row with is_edited names the language a draft
 * was made for, which initial_language_id cannot hold; a version without such a row was made for that main language.
 *
 * An installation without extra languages never asks the table: every function looks at eZContentLanguage::extraIDs()
 * first. Reading and writing throw a RuntimeException when the database does not answer, so that a translation is not
 * lost unnoticed. The writing functions belong into the transaction of the caller.
 *
 * @package kernel
 */
class expContentTranslation
{
    const TABLE = 'exp_content_translation';

    /**
     * The extra languages of a version.
     *
     * @param int $objectID
     * @param int $version
     * @return int[] their ids, the lowest first
     */
    public static function ids( $objectID, $version )
    {
        $ids = array_keys( self::rows( $objectID, $version ) );
        sort( $ids );
        return $ids;
    }

    /**
     * The extra language a version was made for.
     *
     * @param int $objectID
     * @param int $version
     * @return int 0: the version was made for the language of its initial_language_id
     */
    public static function editedID( $objectID, $version )
    {
        return (int)array_search( true, self::rows( $objectID, $version ), true );
    }

    /**
     * Makes the rows of a version these languages.
     *
     * @param int $objectID
     * @param int $version
     * @param int[] $ids
     * @param int|null $editedID the language the version is made for, 0 for none of them; null: as it is
     */
    public static function store( $objectID, $version, array $ids, $editedID = null )
    {
        eZContentLanguage::requireCompleteList();
        if ( !eZContentLanguage::extraIDs() )
            return;
        foreach ( $ids as $id )
            if ( !expExtraLanguage::isExtraID( $id ) )
                throw new InvalidArgumentException( "$id is not the id of an extra language" );
        $rows = self::rows( $objectID, $version, eZDBInterface::SERVER_MASTER );
        $wanted = array();
        foreach ( $ids as $id )
            $wanted[(int)$id] = $editedID === null ? !empty( $rows[(int)$id] ) : (int)$id === (int)$editedID;
        foreach ( array_keys( array_diff_key( $rows, $wanted ) ) as $id )
            self::remove( array( 'contentobject_id' => (int)$objectID, 'version' => (int)$version, 'language_id' => $id ) );
        foreach ( $wanted as $id => $edited )
            if ( !isset( $rows[$id] ) || $rows[$id] !== $edited )
                self::write( (int)$objectID, (int)$version, $id, $edited, isset( $rows[$id] ) );
    }

    /** A version got values in one more extra language. */
    public static function add( $objectID, $version, $languageID )
    {
        self::store( $objectID, $version, array_merge( self::ids( $objectID, $version ), array( (int)$languageID ) ) );
    }

    /** A copy of a version has the languages of the version. */
    public static function copy( $fromObjectID, $fromVersion, $toObjectID, $toVersion )
    {
        self::store( $toObjectID, $toVersion, self::ids( $fromObjectID, $fromVersion ), self::editedID( $fromObjectID, $fromVersion ) );
    }

    public static function removeVersion( $objectID, $version )
    {
        self::removeIfUsed( array( 'contentobject_id' => (int)$objectID, 'version' => (int)$version ) );
    }

    public static function removeObject( $objectID )
    {
        self::removeIfUsed( array( 'contentobject_id' => (int)$objectID ) );
    }

    /** All versions of an object lose the language. */
    public static function removeLanguage( $objectID, $languageID )
    {
        self::removeIfUsed( array( 'contentobject_id' => (int)$objectID, 'language_id' => (int)$languageID ) );
    }

    /**
     * The numbers of the versions of an object that were made for a language, for both kinds of languages: the column
     * initial_language_id alone would give the drafts of all extra languages for the main language.
     *
     * @param int $objectID
     * @param int $languageID
     * @return int[]|null null: there are no extra languages, the column says it
     */
    public static function versionsMadeFor( $objectID, $languageID )
    {
        if ( !eZContentLanguage::extraIDs() )
            return null;
        $objectID = (int)$objectID;
        $edited = array();
        foreach ( expExtraLanguage::rows( self::TABLE, 'SELECT version, language_id FROM ' . self::TABLE . " WHERE contentobject_id = $objectID AND is_edited = 1",
                                          array( array( '$match' => array( 'contentobject_id' => $objectID, 'is_edited' => 1 ) ),
                                                 array( '$project' => array( '_id' => 0, 'version' => 1, 'language_id' => 1 ) ) ), false ) as $row )
            $edited[(int)$row['version']] = (int)$row['language_id'];
        if ( expExtraLanguage::isExtraID( $languageID ) )
            return array_keys( $edited, (int)$languageID, true );
        $versions = array();
        foreach ( expExtraLanguage::rows( 'ezcontentobject_version', "SELECT version FROM ezcontentobject_version WHERE contentobject_id = $objectID AND initial_language_id = " . (int)$languageID,
                                          array( array( '$match' => array( 'contentobject_id' => $objectID, 'initial_language_id' => (int)$languageID ) ),
                                                 array( '$project' => array( '_id' => 0, 'version' => 1 ) ) ), false ) as $row )
            if ( !isset( $edited[(int)$row['version']] ) )
                $versions[] = (int)$row['version'];
        return $versions;
    }

    /**
     * The extra languages the versions of objects were made for.
     *
     * @param int[] $objectIDs
     * @return array id of the object => version => id of the language
     */
    public static function editedVersions( array $objectIDs )
    {
        $edited = array();
        if ( !eZContentLanguage::extraIDs() )
            return $edited;
        foreach ( array_chunk( array_map( 'intval', $objectIDs ), expExtraLanguageFilter::LIST_SIZE ) as $ids )
            foreach ( expExtraLanguage::rows( self::TABLE, 'SELECT contentobject_id, version, language_id FROM ' . self::TABLE . ' WHERE is_edited = 1 AND contentobject_id IN ( ' . implode( ', ', $ids ) . ' )',
                                              array( array( '$match' => array( 'contentobject_id' => array( '$in' => $ids ), 'is_edited' => 1 ) ),
                                                     array( '$project' => array( '_id' => 0, 'contentobject_id' => 1, 'version' => 1, 'language_id' => 1 ) ) ), false ) as $row )
                $edited[(int)$row['contentobject_id']][(int)$row['version']] = (int)$row['language_id'];
        return $edited;
    }

    /**
     * @param int $objectID
     * @param int $version
     * @param int|false $server
     * @return bool[] id of the language => whether the version was made for it
     */
    private static function rows( $objectID, $version, $server = false )
    {
        if ( !eZContentLanguage::extraIDs() )
            return array();
        $objectID = (int)$objectID;
        $version = (int)$version;
        $languages = array();
        foreach ( expExtraLanguage::rows( self::TABLE, 'SELECT language_id, is_edited FROM ' . self::TABLE . " WHERE contentobject_id = $objectID AND version = $version",
                                          array( array( '$match' => array( 'contentobject_id' => $objectID, 'version' => $version ) ),
                                                 array( '$project' => array( '_id' => 0, 'language_id' => 1, 'is_edited' => 1 ) ) ), $server ) as $row )
            $languages[(int)$row['language_id']] = (int)$row['is_edited'] === 1;
        return $languages;
    }

    private static function write( $objectID, $version, $languageID, $edited, $exists )
    {
        $db = eZDB::instance();
        $edited = $edited ? 1 : 0;
        if ( $db->databaseName() === 'mongo' )
        {
            $key = array( 'contentobject_id' => $objectID, 'version' => $version, 'language_id' => $languageID );
            $done = $db->upsert( self::TABLE, $key, $key + array( 'is_edited' => $edited ) );
        }
        else
            $done = $db->query( $exists ? 'UPDATE ' . self::TABLE . " SET is_edited = $edited WHERE contentobject_id = $objectID AND version = $version AND language_id = $languageID"
                                        : 'INSERT INTO ' . self::TABLE . " ( contentobject_id, version, language_id, is_edited ) VALUES ( $objectID, $version, $languageID, $edited )" );
        if ( $done === false )
            throw new RuntimeException( "version $version of object $objectID could not be saved in the language $languageID" );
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
            throw new RuntimeException( 'translations in ' . self::TABLE . ' could not be removed' );
    }
}
