<?php
/**
 * File containing the eZKeyword class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZKeyword ezkeyword.php
  \ingroup eZDatatype
  \brief A content datatype which handles keyword index instances

*/

class eZKeyword
{
    function attributes()
    {
        return array( 'keywords',
                      'keyword_string',
                      'related_objects',
                      'related_nodes' );
    }

    function hasAttribute( $name )
    {
        return in_array( $name, $this->attributes() );
    }

    function attribute( $name )
    {
        switch ( $name )
        {
            case 'keywords' :
            {
                return $this->KeywordArray;
            }break;

            case 'keyword_string' :
            {
                return $this->keywordString();
            }break;

            case 'related_objects' :
            case 'related_nodes' :
            {
                return $this->relatedObjects();
            }break;
            default:
            {
                eZDebug::writeError( "Attribute '$name' does not exist", __METHOD__ );
                return null;
            }break;
        }
    }

    /*!
     Initialze the keyword index
    */
    function initializeKeyword( $keywordString )
    {
        // A list is taken as the keywords themselves (it left $keywordArray
        // undefined before); anything else that is not a string is no keyword
        if ( is_array( $keywordString ) )
            $keywordArray = $keywordString;
        else
            $keywordArray = is_scalar( $keywordString ) ? explode( ',', (string)$keywordString ) : array();

        // Duplicates are removed after trimming: "a, a" gave "a" twice, and
        // store() then inserted the same keyword twice
        $seen = array();
        foreach ( array_keys( $keywordArray ) as $key )
        {
            if ( !is_scalar( $keywordArray[$key] ) )
                continue;
            $keyword = self::limitLength( trim( (string)$keywordArray[$key] ) );
            if ( $keyword != '' && !isset( $seen[$keyword] ) )
            {
                $seen[$keyword] = true;
                $this->KeywordArray[$key] = $keyword;
            }
        }
    }

    /**
     * $keyword cut to the MAX_LENGTH characters the ezkeyword.keyword column
     * holds, so a longer one from an import is stored the same on every
     * database instead of failing or being cut differently.
     */
    static function limitLength( $keyword )
    {
        if ( mb_strlen( $keyword, 'UTF-8' ) > self::MAX_LENGTH )
            $keyword = rtrim( mb_substr( $keyword, 0, self::MAX_LENGTH, 'UTF-8' ) );
        return $keyword;
    }

    /// The most characters one keyword has (the ezkeyword.keyword column)
    const MAX_LENGTH = 255;

    /*!
     Stores the keyword index to database
    */
    function store( $attribute )
    {
        $db = eZDB::instance();

        $object = $attribute->attribute( 'object' );
        $classID = (int)$object->attribute( 'contentclass_id' );
        $attributeID = $attribute->attribute( 'id' );
        if ( $attributeID !== null )
            $attributeID = (int)$attributeID;

        // A list set with setKeywordArray() may repeat a keyword; stored twice
        // it became two ezkeyword rows
        $this->KeywordArray = array_unique( (array)$this->KeywordArray );

        if ( $db->databaseName() === 'mongo' )
        {
            // --- 1. Resolve existing keyword records for the current keyword texts ---
            $existingWords = array();
            if ( count( $this->KeywordArray ) > 0 )
            {
                $rows = $db->aggregate( 'ezkeyword', [
                    [ '$match'   => [ 'keyword' => [ '$in' => array_values( $this->KeywordArray ) ],
                                      'class_id' => $classID ] ],
                    [ '$project' => [ '_id' => 0, 'id' => 1, 'keyword' => 1 ] ],
                ] );
                foreach ( $rows as $r )
                    $existingWords[] = $r;
            }

            // Split into truly-new keywords vs already-existing ones
            $newWordArray      = array();
            $existingWordArray = array();
            foreach ( $this->KeywordArray as $keyword )
            {
                $found = false;
                foreach ( $existingWords as $ew )
                {
                    if ( (string)$ew['keyword'] === (string)$keyword )
                    {
                        $existingWordArray[] = [ 'keyword' => $keyword, 'id' => (int)$ew['id'] ];
                        $found = true;
                        break;
                    }
                }
                if ( !$found )
                    $newWordArray[] = $keyword;
            }

            // --- 2. Insert new keywords, collect their IDs ---
            $addRelationWordArray = array();
            foreach ( $newWordArray as $keyword )
            {
                $keyword   = trim( $keyword );
                $keywordID = $db->nextAtomicID( 'ezkeyword', 'ezkeyword', 'id' );
                $db->insert( 'ezkeyword', [ 'id' => $keywordID, 'keyword' => $keyword, 'class_id' => $classID ] );
                $addRelationWordArray[] = [ 'keyword' => $keyword, 'id' => $keywordID ];
            }

            // --- 3. Get current keyword links for this attribute ---
            $links = $attributeID !== null ? self::separateVersions( $attribute, self::links( $attributeID ) ) : array();
            $hasVersions = self::hasVersions( $links ) || ( !$links && $this->KeywordArray && self::tableHasVersions() );
            $currentWordArray = self::words( $links );

            // Determine which existing words are new for this attribute
            foreach ( $existingWordArray as $existingWord )
            {
                $alreadyLinked = false;
                foreach ( $currentWordArray as $cw )
                {
                    if ( (string)$existingWord['keyword'] === (string)$cw['keyword'] )
                    {
                        $alreadyLinked = true;
                        break;
                    }
                }
                if ( !$alreadyLinked )
                    $addRelationWordArray[] = $existingWord;
            }

            // --- 4. Remove links for keywords no longer used by this attribute ---
            $removeIDs = array();
            foreach ( $currentWordArray as $cw )
            {
                $stillUsed = false;
                foreach ( $this->KeywordArray as $keyword )
                {
                    if ( (string)$keyword === (string)$cw['keyword'] )
                    {
                        $stillUsed = true;
                        break;
                    }
                }
                if ( !$stillUsed )
                    $removeIDs[] = (int)$cw['id'];
            }
            if ( !empty( $removeIDs ) )
            {
                $db->deleteWhere( 'ezkeyword_attribute_link', [
                    'keyword_id'          => [ '$in' => $removeIDs ],
                    'objectattribute_id'  => (int)$attributeID,
                ] + ( $hasVersions ? [ 'version' => (int)$attribute->attribute( 'version' ) ] : [] ) );
            }

            // --- 5. Insert new attribute-keyword links ---
            foreach ( $addRelationWordArray as $kw )
            {
                $db->insert( 'ezkeyword_attribute_link', [
                    'keyword_id'         => (int)$kw['id'],
                    'objectattribute_id' => (int)$attribute->attribute( 'id' ),
                ] + ( $hasVersions ? [ 'version' => (int)$attribute->attribute( 'version' ) ] : [] ) );
            }

            self::linkVersion( $attribute, $links, $this->KeywordArray );

            // --- 6. Remove orphan keywords (keywords with no links) ---
            $allKwRows = $db->aggregate( 'ezkeyword', [
                [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
            ] );
            foreach ( $allKwRows as $kw )
            {
                $kwID = (int)$kw['id'];
                $linkCount = eZPersistentObject::rowsOrFalse( function () use ( $db, $kwID )
                {
                    return $db->aggregate( 'ezkeyword_attribute_link', [
                        [ '$match' => [ 'keyword_id' => $kwID ] ],
                        [ '$count' => 'n' ],
                    ] );
                } );
                // not read is not "no links"
                if ( $linkCount === false )
                    break;
                if ( empty( $linkCount ) || $linkCount[0]['n'] == 0 )
                    $db->deleteWhere( 'ezkeyword', [ 'id' => $kwID ] );
            }
            return;
        }

        // --- SQL path ---

        // Get already existing keywords
        if ( count( $this->KeywordArray ) > 0 )
        {
            $escapedKeywordArray = array();
            foreach( $this->KeywordArray as $keyword )
            {
                $keyword = $db->escapeString( $keyword );
                $escapedKeywordArray[] = $keyword;
            }
            $wordsString = implode( '\',\'', $escapedKeywordArray );
            $existingWords = $db->arrayQuery( "SELECT * FROM ezkeyword WHERE keyword IN ( '$wordsString' ) AND class_id='$classID' " );
        }
        else
        {
            $existingWords = array();
        }

        $newWordArray = array();
        $existingWordArray = array();
        // Find out which words to store
        foreach ( $this->KeywordArray as $keyword )
        {
            $wordExists = false;
            $wordID = false;
            foreach ( $existingWords as $existingKeyword )
            {
                // Compared as strings: "1.0" == "1" is true in PHP and linked the wrong keyword
                if ( (string)$keyword === (string)$existingKeyword['keyword'] )
                {
                     $wordExists = true;
                     $wordID = $existingKeyword['id'];
                     break;
                }
            }

            if ( $wordExists == false )
            {
                $newWordArray[] = $keyword;
            }
            else
            {
                $existingWordArray[] = array( 'keyword' => $keyword, 'id' => $wordID );
            }
        }

        // Store every new keyword
        $addRelationWordArray = array();
        foreach ( $newWordArray as $keyword )
        {
            $keyword = trim( $keyword );
            $keyword = $db->databaseName() === 'mongo' ? $keyword : $db->escapeString( $keyword );
            $db->query( "INSERT INTO ezkeyword ( keyword, class_id ) VALUES ( '$keyword', '$classID' )" );

            $keywordID = $db->lastSerialID( 'ezkeyword', 'id' );
            $addRelationWordArray[] = array( 'keyword' => $keywordID, 'id' => $keywordID );
        }

        // Find the words which is new for this attribute
        $links = $attributeID !== null ? self::separateVersions( $attribute, self::links( $attributeID ) ) : array();
        $hasVersions = self::hasVersions( $links ) || ( !$links && $this->KeywordArray && self::tableHasVersions() );
        $currentWordArray = self::words( $links );

        foreach ( $existingWordArray as $existingWord )
        {
            $newWord = true;
            foreach ( $currentWordArray as $currentWord )
            {
                if ( (string)$existingWord['keyword'] === (string)$currentWord['keyword'] )
                {
                    $newWord = false;
                }
            }

            if ( $newWord == true )
            {
                $addRelationWordArray[] = $existingWord;
            }
        }

        // Find the current words no longer used
        $removeWordRelationIDArray = array();
        foreach ( $currentWordArray as $currentWord )
        {
            $stillUsed = false;
            foreach ( $this->KeywordArray as $keyword )
            {
                if ( (string)$keyword === (string)$currentWord['keyword'] )
                    $stillUsed = true;
            }
            if ( !$stillUsed )
            {
                $removeWordRelationIDArray[] = $currentWord['id'];
            }
        }

        if ( count( $removeWordRelationIDArray ) > 0 )
        {
            $removeIDString = implode( ', ', $removeWordRelationIDArray );
            $db->query( "DELETE FROM ezkeyword_attribute_link WHERE keyword_id IN ( $removeIDString ) AND  ezkeyword_attribute_link.objectattribute_id='$attributeID'"
                        . ( $hasVersions ? " AND version='" . (int)$attribute->attribute( 'version' ) . "'" : '' ) );
        }

        // Only store relation to new keywords
        // Store relations to keyword for this content object
        foreach ( $addRelationWordArray as $keywordArray )
        {
            $db->query( "INSERT INTO ezkeyword_attribute_link ( keyword_id, objectattribute_id" . ( $hasVersions ? ', version' : '' )
                        . " ) VALUES ( '" . $keywordArray['id'] . "', '" . $attribute->attribute( 'id' ) . "'"
                        . ( $hasVersions ? ", '" . (int)$attribute->attribute( 'version' ) . "'" : '' ) . " )" );
        }

        self::linkVersion( $attribute, $links, $this->KeywordArray );

        /* Clean up no longer used words:
         * 1. Select words having no links.
         * 2. Delete them.
         * We cannot do this in one cross-table DELETE since older MySQL versions do not support this.
         */
        if ( $db->databaseName() == 'oracle' )
        {
            $query =
                'SELECT ezkeyword.id FROM ezkeyword, ezkeyword_attribute_link ' .
                'WHERE ezkeyword.id=ezkeyword_attribute_link.keyword_id(+) AND ' .
                'ezkeyword_attribute_link.keyword_id IS NULL';
        }
        else
        {
            $query =
                'SELECT ezkeyword.id FROM ezkeyword LEFT JOIN ezkeyword_attribute_link ' .
                ' ON ezkeyword.id=ezkeyword_attribute_link.keyword_id' .
                ' WHERE ezkeyword_attribute_link.keyword_id IS NULL';
        }
        $unusedWordsIDs = $db->arrayQuery( $query );
        foreach ( $unusedWordsIDs as $wordID )
            $db->query( 'DELETE FROM ezkeyword WHERE id=' . $wordID['id'] );
    }

    /*!
     Fetches the keywords for the given attribute.
    */
    function fetch( &$attribute )
    {
        if ( $attribute->attribute( 'id' ) === null )
            return;

        $this->ObjectAttributeID = $attribute->attribute( 'id' );
        foreach ( self::linksOfVersion( $attribute, self::links( (int)$attribute->attribute( 'id' ) ) ) as $link )
            $this->KeywordArray[] = $link['keyword'];
        $this->KeywordArray = array_unique ( $this->KeywordArray );
    }

    /**
     * The links of a field with their keywords. Exponential links the keywords of a field to all its versions. Another
     * system that shares the database can add the column version and link each version on its own; 0 stands for all.
     *
     * @param int $attributeID
     * @return array of array( 'id' => the id of the keyword, 'keyword' =>, 'version' => null without that column )
     */
    private static function links( $attributeID )
    {
        $db = eZDB::instance();
        $links = array();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezkeyword_attribute_link', [
                [ '$match'   => [ 'objectattribute_id' => (int)$attributeID ] ],
                [ '$project' => [ '_id' => 0, 'keyword_id' => 1, 'version' => 1 ] ],
            ] );
            if ( empty( $rows ) )
                return array();
            $words = array();
            foreach ( $db->aggregate( 'ezkeyword', [
                [ '$match'   => [ 'id' => [ '$in' => array_map( function( $row ) { return (int)$row['keyword_id']; }, $rows ) ] ] ],
                [ '$project' => [ '_id' => 0, 'id' => 1, 'keyword' => 1 ] ],
            ] ) as $word )
                $words[(int)$word['id']] = $word['keyword'];
            foreach ( $rows as $row )
                if ( isset( $words[(int)$row['keyword_id']] ) )
                    $links[] = array( 'id' => (int)$row['keyword_id'], 'keyword' => $words[(int)$row['keyword_id']],
                                      'version' => isset( $row['version'] ) ? (int)$row['version'] : null );
            return $links;
        }

        foreach ( $db->arrayQuery( "SELECT ezkeyword.keyword, ezkeyword_attribute_link.* FROM ezkeyword_attribute_link, ezkeyword
                                    WHERE ezkeyword_attribute_link.keyword_id=ezkeyword.id AND
                                    ezkeyword_attribute_link.objectattribute_id='" . (int)$attributeID . "'" ) as $row )
            $links[] = array( 'id' => $row['keyword_id'], 'keyword' => $row['keyword'],
                              'version' => isset( $row['version'] ) ? (int)$row['version'] : null );
        return $links;
    }

    /**
     * @param array $links see links()
     * @return array of array( 'id' =>, 'keyword' => ), every keyword once
     */
    private static function words( $links )
    {
        $words = array();
        foreach ( $links as $link )
            $words[$link['id']] = array( 'id' => $link['id'], 'keyword' => $link['keyword'] );
        return array_values( $words );
    }

    /**
     * Whether another system linked single versions of a field.
     */
    private static function hasVersions( $links )
    {
        return (bool)array_filter( array_column( $links, 'version' ) );
    }

    /**
     * Whether another system links single versions in this database. It counts for a field that has no links yet: its
     * first keywords then belong to the version they are typed in. An empty table says nothing, and the keywords are
     * linked to all versions.
     */
    private static function tableHasVersions()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            return (bool)$db->aggregate( 'ezkeyword_attribute_link', [ [ '$match' => [ 'version' => [ '$exists' => true ] ] ], [ '$limit' => 1 ] ] );
        $rows = $db->arrayQuery( 'SELECT * FROM ezkeyword_attribute_link', array( 'limit' => 1 ) );
        return $rows && array_key_exists( 'version', $rows[0] );
    }

    /**
     * The links that count for the version of $attribute: its own, or all of them where none is for a single version or
     * some are for all versions.
     *
     * @param eZContentObjectAttribute $attribute
     * @param array $links see links()
     * @return array
     */
    private static function linksOfVersion( $attribute, $links )
    {
        $version = (int)$attribute->attribute( 'version' );
        $own = array_filter( $links, function( $link ) use ( $version ) { return $link['version'] === $version; } );
        $shared = array_filter( $links, function( $link ) { return !$link['version']; } );
        return !$own && $shared ? $links : array_values( $own );
    }

    /**
     * Where some links are for single versions and some for all, gives every other version without links of its own those
     * for all versions. The version of $attribute can then be left without keywords.
     *
     * @param eZContentObjectAttribute $attribute
     * @param array $links see links()
     * @return array the links after that
     */
    private static function separateVersions( $attribute, $links )
    {
        $linked = array_unique( array_column( $links, 'version' ) );
        if ( !self::hasVersions( $links ) || !in_array( 0, $linked, true ) )
            return $links;

        $db = eZDB::instance();
        $attributeID = (int)$attribute->attribute( 'id' );
        $mongo = $db->databaseName() === 'mongo';
        $rows = eZPersistentObject::fetchObjectList( eZContentObjectAttribute::definition(), array( 'version' ),
                                                     array( 'id' => $attributeID ), null, null, false );
        foreach ( array_unique( array_map( 'intval', array_column( $rows, 'version' ) ) ) as $version )
        {
            if ( $version === (int)$attribute->attribute( 'version' ) || in_array( $version, $linked, true ) )
                continue;
            foreach ( self::words( $links ) as $word )
            {
                if ( $mongo )
                    $db->insert( 'ezkeyword_attribute_link', [ 'keyword_id' => (int)$word['id'], 'objectattribute_id' => $attributeID, 'version' => $version ] );
                else
                    $db->query( 'INSERT INTO ezkeyword_attribute_link ( keyword_id, objectattribute_id, version ) VALUES ( ' . (int)$word['id'] . ", $attributeID, $version )" );
            }
        }
        if ( $mongo )
            $db->deleteWhere( 'ezkeyword_attribute_link', [ 'objectattribute_id' => $attributeID, 'version' => 0 ] );
        else
            $db->query( "DELETE FROM ezkeyword_attribute_link WHERE objectattribute_id=$attributeID AND version=0" );
        return self::links( $attributeID );
    }

    /**
     * Links the keywords to the version of $attribute, where another system links single versions of this field.
     *
     * @param eZContentObjectAttribute $attribute
     * @param array $links the links before the change, see links()
     * @param array $keywords
     */
    private static function linkVersion( $attribute, $links, $keywords )
    {
        if ( !$keywords || !self::hasVersions( $links ) )
            return;

        $db = eZDB::instance();
        $version = (int)$attribute->attribute( 'version' );
        $attributeID = (int)$attribute->attribute( 'id' );
        $ids = $linked = array();
        foreach ( self::links( $attributeID ) as $link )
        {
            $ids[(string)$link['keyword']] = (int)$link['id'];
            if ( $link['version'] === $version )
                $linked[(string)$link['keyword']] = true;
        }
        foreach ( $keywords as $keyword )
        {
            $keyword = (string)$keyword;
            if ( isset( $linked[$keyword] ) || !isset( $ids[$keyword] ) )
                continue;
            if ( $db->databaseName() === 'mongo' )
                $db->insert( 'ezkeyword_attribute_link', [ 'keyword_id' => $ids[$keyword], 'objectattribute_id' => $attributeID, 'version' => $version ] );
            else
                $db->query( "INSERT INTO ezkeyword_attribute_link ( keyword_id, objectattribute_id, version ) VALUES ( '{$ids[$keyword]}', '$attributeID', '$version' )" );
        }
    }

    /**
     * Removes the links of a single version of a field, and the keywords nothing else uses.
     *
     * @param int $attributeID
     * @param int $version
     */
    public static function removeVersion( $attributeID, $version )
    {
        $links = self::links( $attributeID );
        $ids = array();
        foreach ( $links as $link )
            if ( $link['version'] === (int)$version )
                $ids[(int)$link['id']] = (int)$link['id'];
        if ( !$ids || (int)$version === 0 )
            return;

        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            $db->deleteWhere( 'ezkeyword_attribute_link', [ 'objectattribute_id' => (int)$attributeID, 'version' => (int)$version ] );
        else
            $db->query( 'DELETE FROM ezkeyword_attribute_link WHERE objectattribute_id=' . (int)$attributeID . ' AND version=' . (int)$version );
        foreach ( $ids as $id )
        {
            $links = eZPersistentObject::rowsOrFalse( function () use ( $db, $id )
            {
                return $db->databaseName() === 'mongo'
                     ? $db->aggregate( 'ezkeyword_attribute_link', [ [ '$match' => [ 'keyword_id' => $id ] ], [ '$limit' => 1 ] ] )
                     : $db->arrayQuery( "SELECT keyword_id FROM ezkeyword_attribute_link WHERE keyword_id=$id", array( 'limit' => 1 ) );
            } );
            // false: not read, it may be in use
            if ( $links !== array() )
                continue;
            if ( $db->databaseName() === 'mongo' )
                $db->deleteWhere( 'ezkeyword', [ 'id' => $id ] );
            else
                $db->query( "DELETE FROM ezkeyword WHERE id=$id" );
        }
    }

    /**
     * Gives a new version of a field the keywords of the version it is made from.
     *
     * @param eZContentObjectAttribute $attribute the field in the new version
     * @param eZContentObjectAttribute $original
     */
    public static function copyToVersion( $attribute, $original )
    {
        $links = self::separateVersions( $attribute, self::links( (int)$original->attribute( 'id' ) ) );
        if ( self::hasVersions( $links ) )
            self::linkVersion( $attribute, $links, array_column( self::linksOfVersion( $original, $links ), 'keyword' ) );
    }

    /*!
     Sets the keyword index
    */
    function setKeywordArray( $keywords )
    {
        $this->KeywordArray = $keywords;
    }

    /*!
     Returns the keyword index
    */
    function keywordArray( )
    {
        return $this->KeywordArray;
    }

    /*!
     Returns the keywords as a string
    */
    function keywordString()
    {
        return implode( ', ', $this->KeywordArray );
    }

    /*!
     Returns the objects which have at least one keyword in common

     \return an array of eZContentObjectTreeNode instances, or null if the attribute is not stored yet
    */
    function relatedObjects()
    {
        $return = false;
        if ( $this->ObjectAttributeID )
        {
            $return = array();

            $db = eZDB::instance();

            if ( $db->databaseName() === 'mongo' )
            {
                // Get keyword IDs linked to this attribute
                $links = $db->aggregate( 'ezkeyword_attribute_link', [
                    [ '$match'   => [ 'objectattribute_id' => (int)$this->ObjectAttributeID ] ],
                    [ '$project' => [ '_id' => 0, 'keyword_id' => 1 ] ],
                ] );
                $keywordIDArray = array_map( function( $l ) { return (int)$l['keyword_id']; }, $links );

                if ( !empty( $keywordIDArray ) )
                {
                    // Get other attributes sharing any of those keywords
                    $otherLinks = $db->aggregate( 'ezkeyword_attribute_link', [
                        [ '$match'   => [
                            'keyword_id'         => [ '$in' => $keywordIDArray ],
                            'objectattribute_id' => [ '$ne' => (int)$this->ObjectAttributeID ],
                        ] ],
                        [ '$project' => [ '_id' => 0, 'objectattribute_id' => 1 ] ],
                    ] );
                    $otherAttrIDs = array_values( array_unique(
                        array_map( function( $l ) { return (int)$l['objectattribute_id']; }, $otherLinks )
                    ) );

                    if ( !empty( $otherAttrIDs ) )
                    {
                        // Get object IDs for those attributes
                        $objRows = $db->aggregate( 'ezcontentobject_attribute', [
                            [ '$match'   => [ 'id' => [ '$in' => $otherAttrIDs ] ] ],
                            [ '$group'   => [ '_id' => '$contentobject_id' ] ],
                            [ '$project' => [ '_id' => 0, 'contentobject_id' => '$_id' ] ],
                        ] );
                        $objectIDArray = array_map( function( $r ) { return (int)$r['contentobject_id']; }, $objRows );

                        if ( !empty( $objectIDArray ) )
                        {
                            $aNodes = eZContentObjectTreeNode::findMainNodeArray( $objectIDArray );
                            foreach ( $aNodes as $node )
                            {
                                $theObject = $node->object();
                                if ( $theObject && $theObject->canRead() )
                                    $return[] = $node;
                            }
                        }
                    }
                }
                return $return;
            }

            // --- SQL path ---
            $wordArray = $db->arrayQuery( "SELECT * FROM ezkeyword_attribute_link
                                           WHERE objectattribute_id='" . $this->ObjectAttributeID ."' " );

            $keywordIDArray = array();
            // Fetch the objects which have one of these words
            foreach ( $wordArray as $word )
            {
                $keywordIDArray[] = $word['keyword_id'];
            }

            $keywordCondition = $db->generateSQLINStatement( $keywordIDArray, 'keyword_id' );

            if ( count( $keywordIDArray ) > 0 )
            {
                $objectArray = $db->arrayQuery( "SELECT DISTINCT ezcontentobject_attribute.contentobject_id FROM ezkeyword_attribute_link, ezcontentobject_attribute
                                                  WHERE $keywordCondition AND
                                                        ezcontentobject_attribute.id = ezkeyword_attribute_link.objectattribute_id
                                                        AND  objectattribute_id <> '" . $this->ObjectAttributeID ."' " );

                $objectIDArray = array();
                foreach ( $objectArray as $object )
                {
                    $objectIDArray[] = $object['contentobject_id'];
                }

                if ( count( $objectIDArray ) > 0 )
                {
                    $aNodes = eZContentObjectTreeNode::findMainNodeArray( $objectIDArray );

                    foreach ( $aNodes as $key => $node )
                    {
                        $theObject = $node->object();
                        if ( $theObject && $theObject->canRead() )
                        {
                            $return[] = $node;
                        }
                    }
                }
            }
        }
        return $return;
    }

    /**
     * The rows that a statement over keywords and the published objects that have them reads, for the parameter 'rows'
     * of arrayQuery(). MongoDB reads only those then, so that the pages with keywords also work on a large site; the
     * SQL databases do not use it.
     *
     * @param string|null $beginning only keywords that begin with this text, as with LIKE '<text>%'; null or '': all
     * @param int[] $classIDs only keywords of these classes; none: of all
     * @param string $sortingFromSQL the joins that sort the result, see eZContentObjectTreeNode::createSortingSQLStrings()
     * @return array
     */
    static function neededRows( $beginning = null, array $classIDs = array(), $sortingFromSQL = '' )
    {
        $keywords = array( 'table' => 'ezkeyword' );
        // what follows a wildcard says nothing about how the keyword begins
        $beginning = substr( (string)$beginning, 0, strcspn( (string)$beginning, '%_\\' ) );
        if ( $beginning !== '' )
            $keywords['begins'] = array( 'keyword' => $beginning );
        if ( $classIDs )
            $keywords['match'] = array( 'class_id' => $classIDs );
        $rows = array( $keywords,
                       array( 'table' => 'ezkeyword_attribute_link', 'in' => array( 'keyword_id', 'ezkeyword', 'id' ) ),
                       array( 'table' => 'ezcontentobject_attribute', 'in' => array( 'id', 'ezkeyword_attribute_link', 'objectattribute_id' ) ),
                       array( 'table' => 'ezcontentobject', 'in' => array( 'id', 'ezcontentobject_attribute', 'contentobject_id' ) ) );
        foreach ( array( 'ezcontentobject_tree', 'ezcontentobject_name', 'ezcobj_state_link' ) as $table )
            $rows[] = array( 'table' => $table, 'in' => array( 'contentobject_id', 'ezcontentobject', 'id' ) );
        // sorted by an attribute: its rows of the same objects
        if ( preg_match_all( '/\.contentclassattribute_id = (\d+)/', $sortingFromSQL, $m ) )
            $rows[] = array( 'table' => 'ezcontentobject_attribute', 'match' => array( 'contentclassattribute_id' => $m[1] ),
                             'in' => array( 'contentobject_id', 'ezcontentobject', 'id' ) );
        return $rows;
    }

    /// Contains the keywords
    public $KeywordArray = array();

    /// Contains the ID attribute if fetched
    public $ObjectAttributeID = false;
}

?>
