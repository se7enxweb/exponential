<?php
/**
 * File containing the eZImageFile class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZImageFile ezimagefile.php
  \ingroup eZDatatype
  \brief The class eZImageFile handles registered images

*/

class eZImageFile extends eZPersistentObject
{
    static function definition()
    {
        static $definition = array( 'fields' => array( 'id' => array( 'name' => 'id',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         'contentobject_attribute_id' => array( 'name' => 'ContentObjectAttributeID',
                                                                                'datatype' => 'integer',
                                                                                'default' => 0,
                                                                                'required' => true,
                                                                                'foreign_class' => 'eZContentObjectAttribute',
                                                                                'foreign_attribute' => 'id',
                                                                                'multiplicity' => '1..*' ),
                                         'filepath' => array( 'name' => 'Filepath',
                                                              'datatype' => 'string',
                                                              'default' => '',
                                                              'required' => true ) ),
                      'keys' => array( 'id' ),
                      // ezimagefile.id is auto_increment in the schema. Without
                      // this the object never learns the id the database gave
                      // it, and on MongoDB nothing assigned one at all.
                      'increment_key' => 'id',
                      'class_name' => 'eZImageFile',
                      'name' => 'ezimagefile' );
        return $definition;
    }

    static function create( $contentObjectAttributeID, $filepath  )
    {
        $row = array( "contentobject_attribute_id" => $contentObjectAttributeID,
                      "filepath" => $filepath );
        return new eZImageFile( $row );
    }

    static function fetchForContentObjectAttribute( $contentObjectAttributeID, $asObject = false )
    {
        $rows = eZPersistentObject::fetchObjectList( eZImageFile::definition(),
                                                      null,
                                                      array( "contentobject_attribute_id" => $contentObjectAttributeID ),
                                                      null,
                                                      null,
                                                      $asObject );
        if ( !$asObject )
        {
            $files = array();
            foreach ( $rows as $row )
            {
                $files[] = $row['filepath'];
            }
            return array_unique( $files );
        }
        else
            return $rows;
    }

    /**
     * Looks up ezcontentobjectattribute entries matching an image filepath and
     * a contentobjectattribute ID
     *
     * @param string $filePath file path to look up as URL in the XML string
     * @param int $contentObjectAttributeID
     *
     * @return array An array with a series of ezcontentobject_attribute's id, version and language_code
     */
    static function fetchImageAttributesByFilepath( $filepath, $contentObjectAttributeID )
    {
        $db = eZDB::instance();
        $contentObjectAttributeID = (int) $contentObjectAttributeID;

        $cond = array( 'id' => $contentObjectAttributeID );
        $fields = array( 'contentobject_id', 'contentclassattribute_id' );
        $limit = array( 'offset' => 0, 'length' => 1 );
        $rows = eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(),
                                                     $fields,
                                                     $cond,
                                                     null,
                                                     $limit,
                                                     false );
        if ( count( $rows ) != 1 )
            return array();

        $contentObjectID = (int)( $rows[0]['contentobject_id'] );
        $contentClassAttributeID = (int)( $rows[0]['contentclassattribute_id'] );
        // Transform ", &, < and > to entities since they are being transformed in entities by DOM
        // See eZImageAliasHandler::initialize()
        // Ref https://jira.ez.no/browse/EZP-20090
        $filepath = $db->escapeString(
            htmlspecialchars(
                $filepath,
                // Forcing default flags to be able to specify encoding. See http://php.net/htmlspecialchars
                version_compare( PHP_VERSION, '5.4.0', '>=' ) ? ENT_COMPAT | ENT_HTML401 : ENT_COMPAT,
                'UTF-8'
            )
        );
        // Escape _ in like to avoid it to act as a wildcard !
        $filepath = addcslashes( $filepath, "_" );
        $query = "SELECT id, version, language_code
                  FROM   ezcontentobject_attribute
                  WHERE  contentobject_id = $contentObjectID AND
                         contentclassattribute_id = $contentClassAttributeID AND
                         data_text LIKE '%url=\"$filepath\"%'";
        // MySQL takes the backslash as its LIKE escape by default; Oracle and
        // SQLite only with ESCAPE (without it SQLite read "\_" literally and
        // never found a path with an underscore)
        if ( $db->databaseName() == 'oracle' || $db->databaseName() == 'sqlite' )
        {
            $query .= " ESCAPE '\'";
        }
        $rows = $db->arrayQuery( $query );
        return $rows;
    }

    /**
     * Fetches the eZImageFile objects matching $filepath, optionally filtered by content object attribute id
     *
     * @param int $contentObjectAttributeId Optional content object attribute id to filter on. Set to false to disable.
     * @param string $filepath
     * @param bool $asObject
     *
     * @return eZImageFile
     *
     * @todo This method is actually wrong: the method could return multiple objects (EZP-21324)
     */
    static function fetchByFilepath( $contentObjectAttributeID, $filepath, $asObject = true )
    {
        // Fetch by file path without $contentObjectAttributeID
        if ( $contentObjectAttributeID === false )

            return eZPersistentObject::fetchObject( eZImageFile::definition(),
                                                    null,
                                                    array( 'filepath' => $filepath ),
                                                    $asObject );

        return eZPersistentObject::fetchObject( eZImageFile::definition(),
                                                null,
                                                array( 'contentobject_attribute_id' => $contentObjectAttributeID,
                                                       'filepath' => $filepath ),
                                                $asObject );
    }

    /**
     * Fetches unique eZImageFile data (as an array) for $filePath
     *
     * @param string $filePath
     *
     * @return array array of hash. Keys: contentobject_attribute_id, filepath
     */
    static function fetchListByFilePath( $filePath )
    {
        return eZPersistentObject::fetchObjectList(
            eZImageFile::definition(),
            array( 'contentobject_attribute_id', 'filepath' ),
            array( 'filepath' => $filePath ),
            null,
            null,
            false
        );
    }

    /**
     * Moves the ezimagefile row of $contentObjectAttributeID from $oldFilepath to $newFilepath.
     *
     * $followSharedRows: the file itself was moved (the caller owns it), so the rows of the
     * translations of the same content object that share it move too. A caller that only
     * linked or copied the file passes false: the old file still exists, and whoever names it
     * keeps its row.
     */
    static function moveFilepath( $contentObjectAttributeID, $oldFilepath, $newFilepath, $followSharedRows = true )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {

            eZImageFile::removeFilepath( $contentObjectAttributeID, $oldFilepath );
            $result = eZImageFile::appendFilepath( $contentObjectAttributeID, $newFilepath );

            // Translations share one image: the owning attribute holds the file
            // and the others reference the same path. Only the owner's row was
            // followed when the file moved, so every sibling was left naming a
            // path that no longer exists - four dangling rows after an install.
            // The file really has moved, so the references have to move with it.
            //
            // Only rows of the same content object are siblings. A row of another
            // object naming the path is that object's own (an object copied before
            // copies owned their files): re-pointing it at this object's new path
            // took the source's row away from the source's file, so removing the
            // copy later left the row behind and could delete the source's file.
            $objectID = $followSharedRows ? eZImageFile::contentObjectIDOfAttribute( $contentObjectAttributeID ) : false;
            foreach ( $objectID ? eZImageFile::fetchListByFilePath( $oldFilepath ) : array() as $sharedRow )
            {
                $sharedAttributeID = (int) $sharedRow['contentobject_attribute_id'];
                if ( $sharedAttributeID === (int) $contentObjectAttributeID )
                    continue;
                if ( eZImageFile::contentObjectIDOfAttribute( $sharedAttributeID ) !== $objectID )
                    continue;

                eZImageFile::removeFilepath( $sharedAttributeID, $oldFilepath );
                eZImageFile::appendFilepath( $sharedAttributeID, $newFilepath, true );
            }

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
        return $result;
    }

    /**
     * The content object id of the attribute $contentObjectAttributeID (any version), or false when there is no
     * such attribute.
     *
     * @param int $contentObjectAttributeID
     * @return int|false|null null: the database could not be read
     */
    static function contentObjectIDOfAttribute( $contentObjectAttributeID )
    {
        $rows = eZPersistentObject::rowsOrFalse( function () use ( $contentObjectAttributeID )
        {
            return eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(),
                                                        array( 'contentobject_id' ),
                                                        array( 'id' => (int) $contentObjectAttributeID ),
                                                        null,
                                                        array( 'offset' => 0, 'length' => 1 ),
                                                        false );
        } );
        if ( $rows === false )
            return null;
        return $rows ? (int) $rows[0]['contentobject_id'] : false;
    }

    /**
     * Whether an image attribute of another content object has a row for $filepath.
     *
     * @param string $filepath
     * @param int $contentObjectAttributeID an attribute of the object that asks
     * @return bool also true when the database could not be read: the file then stays at its address for the others
     */
    static function isNamedByOtherObject( $filepath, $contentObjectAttributeID )
    {
        $objectIDs = eZPersistentObject::rowsOrFalse( function () use ( $filepath )
        {
            return eZImageFile::objectIDsNaming( $filepath );
        } );
        if ( $objectIDs === false )
            return true;
        unset( $objectIDs[(int)eZImageFile::contentObjectIDOfAttribute( $contentObjectAttributeID )] );
        return count( $objectIDs ) > 0;
    }

    /**
     * Whether an image attribute of the object that $contentObjectAttributeID belongs to has a row for $filepath: the
     * attribute itself or one of another translation or field.
     *
     * @param string $filepath
     * @param int $contentObjectAttributeID an attribute of the object that asks
     * @return bool
     */
    static function isNamedByObject( $filepath, $contentObjectAttributeID )
    {
        $objectIDs = eZImageFile::objectIDsNaming( $filepath );
        return isset( $objectIDs[(int)eZImageFile::contentObjectIDOfAttribute( $contentObjectAttributeID )] );
    }

    /** @return bool[]|false the ids of the content objects with a row for $filepath, as keys; false: not read */
    private static function objectIDsNaming( $filepath )
    {
        $objectIDs = array();
        $rows = eZImageFile::fetchListByFilePath( $filepath );
        if ( !is_array( $rows ) )
            return false;
        foreach ( $rows as $row )
        {
            $objectID = eZImageFile::contentObjectIDOfAttribute( $row['contentobject_attribute_id'] );
            if ( $objectID === null )
                return false;
            if ( $objectID !== false )
                $objectIDs[$objectID] = true;
        }
        return $objectIDs;
    }

    static function appendFilepath( $contentObjectAttributeID, $filepath, $ignoreUnique = false )
    {
        if ( empty( $filepath ) )
            return false;

        if ( !$ignoreUnique )
        {
            // Fetch ezimagefile objects having the $filepath
            $imageFiles = eZImageFile::fetchByFilepath( false, $filepath, false );
            // Checking If the filePath already exists in ezimagefile table
            if ( isset( $imageFiles[ 'contentobject_attribute_id' ] ) )
                return false;
        }
        $fileObject = eZImageFile::fetchByFilepath( $contentObjectAttributeID, $filepath );
        if ( $fileObject )
            return false;
        $fileObject = eZImageFile::create( $contentObjectAttributeID, $filepath );
        $fileObject->store();
        return true;
    }

    static function removeFilepath( $contentObjectAttributeID, $filepath )
    {
        if ( empty( $filepath ) )
            return false;
        $fileObject = eZImageFile::fetchByFilepath( $contentObjectAttributeID, $filepath );
        if ( !$fileObject )
            return false;
        $fileObject->remove();
        return true;
    }

    static function removeForContentObjectAttribute( $contentObjectAttributeID )
    {
        eZPersistentObject::removeObject( eZImageFile::definition(), array( 'contentobject_attribute_id' => $contentObjectAttributeID ) );
    }

    /**
     * How many attributes other than the caller's own still point at $filepath.
     *
     * The join the SQL path uses is between ezimagefile and
     * ezcontentobject_attribute; here the image rows are read first and the
     * attributes they name are then filtered, which gives the same answer
     * without a join.
     *
     * $conditions takes either 'id' with 'exclude_version' and
     * 'exclude_language' - other versions or translations of one attribute -
     * or 'other_than_id', for any attribute but that one.
     *
     * When the database cannot be read the answer is 1: the caller deletes a file nobody names, and not known is
     * not "nobody".
     */
    protected static function mongoReferenceCount( $filepath, array $conditions )
    {
        $db = eZDB::instance();

        // aggregate() passes the pipeline through untouched; count() and find()
        // route conditions through translateConditions(), which rewrites a
        // top-level $or into something else entirely.
        $attributeIDs = array();
        $imageRows = eZPersistentObject::rowsOrFalse( function () use ( $db, $filepath )
        {
            return $db->aggregate( 'ezimagefile', array( array( '$match' => array( 'filepath' => (string) $filepath ) ) ) );
        } );
        if ( $imageRows === false )
            return 1;
        foreach ( $imageRows as $imageRow )
        {
            $imageRow = (array) $imageRow;
            if ( isset( $imageRow['contentobject_attribute_id'] ) )
                $attributeIDs[] = (int) $imageRow['contentobject_attribute_id'];
        }
        if ( !$attributeIDs )
            return 0;

        $filter = array( 'id' => array( '$in' => array_values( array_unique( $attributeIDs ) ) ) );

        if ( isset( $conditions['other_than_id'] ) )
        {
            $filter['id'] = array(
                '$in' => array_values( array_unique( $attributeIDs ) ),
                '$ne' => (int) $conditions['other_than_id'],
            );
        }
        elseif ( isset( $conditions['id'] ) )
        {
            // The SQL also requires the attribute to name the file in its own
            // data_text, so a stale ezimagefile row does not keep a file alive.
            $quoted = htmlspecialchars( $filepath, ENT_XML1 | ENT_COMPAT );
            $filter['id'] = (int) $conditions['id'];
            $filter['data_text'] = new MongoDB\BSON\Regex(
                preg_quote( 'url="' . $quoted . '"', '' ), '' );
            $filter['$or'] = array(
                array( 'version' => array( '$ne' => (int) $conditions['exclude_version'] ) ),
                array( 'language_code' => array( '$ne' => (string) $conditions['exclude_language'] ) ),
            );
        }

        $counted = eZPersistentObject::rowsOrFalse( function () use ( $db, $filter )
        {
            return $db->aggregate( 'ezcontentobject_attribute', array(
                array( '$match' => $filter ),
                array( '$count' => 'n' ),
            ) );
        } );
        if ( $counted === false )
            return 1;

        if ( !$counted )
            return 0;

        $first = (array) $counted[0];

        return isset( $first['n'] ) ? (int) $first['n'] : 0;
    }

    /**
     * Tests if $filepath is referenced by content attributes of the same $attributeId in different $attributeVersion or $languageCode
     *
     * @param string $filepath
     * @param int $attributeId Content object attribute ID
     * @param int $attributeVersion Content object attribute version
     * @param string $languageCode Attribute language code
     * @return bool true if $filepath is referenced by other attributes, false otherwise
     */
    public static function isReferencedByOtherAttributes( $filepath, $attributeId, $attributeVersion, $languageCode )
    {
        $db = eZDB::instance();

        // MongoDB has no join, and the driver refuses SQL it cannot translate,
        // so arrayQuery() below hands back an empty array and the count reads
        // as zero. The caller takes that to mean nothing else references the
        // file and deletes it - which is why an install left 59 image files
        // missing while their rows still pointed at them.
        if ( $db->databaseName() === 'mongo' )
        {
            return self::mongoReferenceCount( $filepath, array(
                'id' => (int) $attributeId,
                'exclude_version' => (int) $attributeVersion,
                'exclude_language' => (string) $languageCode,
            ) ) > 0;
        }

        $filepath = $db->escapeString( $filepath );

        // Check eZImageFile and eZContentobjectAttribute for references to the alias file, in another version/language
        $rows = $db->arrayQuery(
            sprintf(
                "
                SELECT count(*) as count FROM ezcontentobject_attribute
                INNER JOIN ezimagefile ON ezcontentobject_attribute.id=ezimagefile.contentobject_attribute_id
                WHERE ezimagefile.filepath='%s'
                AND ezcontentobject_attribute.data_text LIKE '%%url=\"%s\"%%'
                AND ezcontentobject_attribute.id = %d
                AND ( ezcontentobject_attribute.version != %d OR ezcontentobject_attribute.language_code != '%s' )
                ",
                $filepath, htmlspecialchars($filepath, ENT_XML1 | ENT_COMPAT),
                (int)$attributeId,
                (int)$attributeVersion,
                $db->escapeString( (string)$languageCode )
            )
        );

        // not read is not "not used"
        return !isset( $rows[0]['count'] ) || (int)$rows[0]['count'] > 0;
    }

    /**
     * Tests if there are ezimagefile rows with a different $attributeId that reference $filepath
     *
     * @param string $filepath
     * @param int $attributeId
     * @return bool
     */
    public static function isReferencedByOtherImageFiles( $filepath, $attributeId )
    {
        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            return self::mongoReferenceCount( $filepath, array(
                'other_than_id' => (int) $attributeId,
            ) ) > 0;
        }

        $filepath = $db->escapeString( $filepath );

        $rows = $db->arrayQuery(
            sprintf(
                "
                SELECT count(*) as count FROM ezcontentobject_attribute
                INNER JOIN ezimagefile ON ezcontentobject_attribute.id=ezimagefile.contentobject_attribute_id
                WHERE ezimagefile.filepath='%s'
                AND ezcontentobject_attribute.id != %d
                ",
                $filepath,
                $attributeId
            )
        );

        // not read is not "not used"
        return !isset( $rows[0]['count'] ) || (int)$rows[0]['count'] > 0;
    }


    /// \privatesection
    public $ContentObjectAttributeID;
    public $Filepath;
    public $id;
}

?>
