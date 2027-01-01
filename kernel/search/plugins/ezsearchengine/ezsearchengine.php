<?php
/**
 * File containing the eZSearchEngine class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 3774a54ead), Copyright (C) Mugo Web, GPL v2
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZSearchEngine ezsearch.php

*/

class eZSearchEngine implements ezpSearchEngine
{
    public $GeneralFilter;
    public function __construct()
    {
        $generalFilter = array( 'subTreeTable' => '',
                                'searchDateQuery' => '',
                                'sectionQuery' => '',
                                'classQuery' => '',
                                'classAttributeQuery' => '',
                                'searchPartText' => '',
                                'subTreeSQL' => '',
                                'sqlPermissionChecking' => array( 'from' => '',
                                                                  'where' => '' ) );
        $this->GeneralFilter = $generalFilter;
    }


    public function needCommit()
    {
        //commits are NA
        return false;
    }

    public function needRemoveWithUpdate()
    {
        return true;
    }

    /** @var bool[] the answers of storesLanguage(), by database */
    private static $storesLanguage = array();

    /**
     * Whether the words are stored with the language of their field: where ezsearch_object_word_link has the column
     * language_mask, as in a database shared with Exponential Platform, whose search limits the words to languages.
     * Exponential itself does not read it. Asked once per process and database. MongoDB has no columns: always.
     *
     * @param eZDBInterface $db
     * @return bool
     */
    public static function storesLanguage( $db )
    {
        if ( $db->databaseName() === 'mongo' )
            return true;
        $key = $db->databaseName() . ':' . ( $db->DB ?? '' );
        if ( !isset( self::$storesLanguage[$key] ) )
            self::$storesLanguage[$key] = expUpgradeCatalog::hasColumn( $db, 'ezsearch_object_word_link', 'language_mask' ) === true;
        return self::$storesLanguage[$key];
    }

    /**
     * Adds object $contentObject to the search database.
     *
     * @param eZContentObject $contentObject Object to add to search engine
     * @param bool $commit Whether to commit after adding the object
     * @return bool True if the operation succeed.
     */
    public function addObject( $contentObject, $commit = true )
    {
        $contentObjectID = $contentObject->attribute( 'id' );
        $currentVersion = $contentObject->currentVersion();

        if ( !$currentVersion )
        {
            $errCurrentVersion = $contentObject->attribute( 'current_version');
            eZDebug::writeError( "Failed to fetch \"current version\" ({$errCurrentVersion})" .
                                 " of content object (ID: {$contentObjectID})", 'eZSearchEngine' );
            return false;
        }

        $indexArray = array();
        $indexArrayOnlyWords = array();

        $wordCount = 0;
        $placement = 0;
        $previousWord = '';

        // Every attribute's translations live in the same table, for the same
        // object and version, and differ only by which class attribute they
        // belong to. fetchAttributeTranslations() asks for them one class
        // attribute at a time, so indexing an object cost a query per
        // searchable field. They are read once here and handed out below.
        $translationsByClassAttribute = array();
        foreach ( eZPersistentObject::fetchObjectList(
                      eZContentObjectAttribute::definition(),
                      null,
                      array( 'contentobject_id' => $contentObjectID,
                             'version' => $currentVersion->attribute( 'version' ) ) ) as $attributeRow )
        {
            $translationsByClassAttribute[(int) $attributeRow->attribute( 'contentclassattribute_id' )][] = $attributeRow;
        }

        // The integer of a numeric word is kept within the range of the integer_value column (clampInteger())
        $db = eZDB::instance();
        // asked here, before the transaction
        self::storesLanguage( $db );
        eZContentObject::recursionProtectionStart();
        foreach ( $currentVersion->contentObjectAttributes() as $attribute )
        {
            $metaData = array();
            $classAttribute = $attribute->contentClassAttribute();
            if ( $classAttribute->attribute( "is_searchable" ) == 1 )
            {
                $classAttributeID = (int) $attribute->attribute( 'contentclassattribute_id' );
                $attributeTranslations = isset( $translationsByClassAttribute[$classAttributeID] )
                    ? $translationsByClassAttribute[$classAttributeID]
                    : $attribute->fetchAttributeTranslations();

                foreach ( $attributeTranslations as $translation )
                {
                    $tmpMetaData = $translation->metaData();
                    if( ! is_array( $tmpMetaData ) )
                    {
                        $tmpMetaData = array( array( 'id' => $attribute->attribute( 'contentclass_attribute_identifier' ),
                                                     'text' => $tmpMetaData ) );
                    }
                    // the bit of the language, and 1 for the main language of an always available object; a language
                    // without a bit has 0
                    $languageID = (int)$translation->attribute( 'language_id' );
                    foreach ( array_keys( $tmpMetaData ) as $key )
                        $tmpMetaData[$key]['language_mask'] = expExtraLanguage::isExtraID( $languageID ) ? 0 : $languageID;
                    $metaData = array_merge( $metaData, $tmpMetaData );
                }

                foreach( $metaData as $metaDataPart )
                {
                    $text = eZSearchEngine::normalizeText( htmlspecialchars ($metaDataPart['text'], ENT_NOQUOTES, 'UTF-8' ) , true );

                    // Split text on whitespace
                    if ( is_numeric( trim( $text ) ) )
                    {
                        $integerValue = $db->clampInteger( $text );
                    }
                    else
                    {
                        $integerValue = 0;
                    }
                    $wordArray = explode( ' ', $text );

                    foreach ( $wordArray as $word )
                    {
                        if ( trim( $word ) != "" )
                        {
                            // words stored in search index are limited to 150 characters
                            if ( strlen( $word ) > 150 )
                            {
                                $word = substr( $word, 0, 150 );
                            }
                            $indexArray[] = array( 'Word' => $word,
                                                   'ContentClassAttributeID' => $attribute->attribute( 'contentclassattribute_id' ),
                                                   'identifier' => $metaDataPart['id'],
                                                   'integer_value' => $integerValue,
                                                   'language_mask' => $metaDataPart['language_mask'] );
                            $indexArrayOnlyWords[$word] = 1;
                            $wordCount++;
                            //if we have "www." before word than
                            //treat it as url and add additional entry to the index
                            if ( substr( strtolower($word), 0, 4 ) == 'www.' )
                            {
                                $additionalUrlWord = substr( $word, 4 );
                                $indexArray[] = array( 'Word' => $additionalUrlWord,
                                                       'ContentClassAttributeID' => $attribute->attribute( 'contentclassattribute_id' ),
                                                       'identifier' => $metaDataPart['id'],
                                                       'integer_value' => $integerValue,
                                                       'language_mask' => $metaDataPart['language_mask'] );
                                $indexArrayOnlyWords[$additionalUrlWord] = 1;
                                $wordCount++;
                            }
                        }
                    }
                }
            }
        }
        eZContentObject::recursionProtectionEnd();

        $wordIDArray = $this->buildWordIDArray( array_keys( $indexArrayOnlyWords ) );

        $db = eZDB::instance();
        $db->begin();
        try
        {
            for( $arrayCount = 0; $arrayCount < $wordCount; $arrayCount += 1000 )
            {
                $placement = $this->indexWords( $contentObject, array_slice( $indexArray, $arrayCount, 1000 ), $wordIDArray, $placement );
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

        return true;
    }

    /*!
      \private

      Build WordIDArray and update ezsearch_word table

      \params words for object to add

      \return wordIDArray
    */
    /**
     * One INSERT of several rows, each row a parenthesised list of literals: VALUES ( ... ), ( ... ) on
     * the engines that accept it, and on Oracle (19c has no multi-row VALUES) the same rows as
     * SELECT ... FROM DUAL UNION ALL ..., which fires the id trigger for every row as well.
     *
     * @param eZDBInterface $db
     * @param string $table
     * @param string $columns comma separated column list
     * @param string[] $rows "( 'a', 'b' )" each
     * @return string
     */
    static function multiRowInsertSQL( $db, $table, $columns, array $rows )
    {
        if ( $db->databaseName() !== 'oracle' )
            return "INSERT INTO $table ( $columns ) VALUES " . implode( ', ', $rows );
        $selects = array();
        foreach ( $rows as $row )
            $selects[] = 'SELECT ' . substr( trim( $row ), 1, -1 ) . ' FROM DUAL';
        return "INSERT INTO $table ( $columns ) " . implode( ' UNION ALL ', $selects );
    }

    /**
     * Whether the words of an object are looked up, counted and written with a few statements instead of one a word.
     *
     * @param string $dbName what databaseName() of the driver says
     * @return bool
     */
    static function writesInBlocks( $dbName )
    {
        return in_array( $dbName, array( 'mysql', 'mongo', 'sqlite', 'postgresql', 'oracle', expSQLServerDB::NAME ), true );
    }

    /**
     * The rows of ezsearch_object_word_link in portions for one INSERT each.
     *
     * @param string $dbName
     * @param string[] $rows
     * @param bool $withLanguage whether a row has the thirteenth value, language_mask
     * @return array
     */
    static function insertChunks( $dbName, array $rows, $withLanguage = false )
    {
        $sizes = array( 'oracle' => 250,      // its SELECT ... UNION ALL form grows with every row
                        expSQLServerDB::NAME => $withLanguage ? 150 : 160 ); // twelve or thirteen values a row, and the driver binds up to 2,000 of them
        return array_chunk( $rows, $sizes[$dbName] ?? max( 1, count( $rows ) ) );
    }

    function buildWordIDArray( $indexArrayOnlyWords )
    {
        $db = eZDB::instance();

        // Initialize transformation system
        $trans = eZCharTransform::instance();

        $wordCount = count( $indexArrayOnlyWords );
        $wordArray = array();
        // store the words in the index and remember the ID
        $dbName = $db->databaseName();

        // The batched path costs four statements per five hundred words; the
        // per-word path below costs two per word.
        //
        // It was reserved for MySQL, from when a multi-row INSERT was a MySQL
        // extension. It has not been one for a long time: SQLite has accepted
        // the form since 3.7.11 and PostgreSQL since 8.2, and everything else
        // the path needs - an IN list and an arithmetic UPDATE - is ordinary
        // SQL. The MongoDB driver handles all three as well. Every engine
        // that can run these statements should, because the per-word path is
        // slow everywhere and merely unusable on MongoDB.
        if ( self::writesInBlocks( $dbName ) )
        {
            $db->begin();
            try
            {
                for( $arrayCount = 0; $arrayCount < $wordCount; $arrayCount += 500 )
                {
                    // Fetch already indexed words from database
                    $wordArrayChuck = array_slice( $indexArrayOnlyWords, $arrayCount, 500 );
                    $wordsString = implode( '\',\'',  $wordArrayChuck );
                    $wordRes = $db->arrayQuery( "SELECT * FROM ezsearch_word WHERE word IN ( '$wordsString' ) " );

                    // Build a has of the existing words
                    $wordResCount = count( $wordRes );
                    $existingWordArray = array();
                    $wordIDArray = array();
                    for ( $i = 0; $i < $wordResCount; $i++ )
                    {
                        $wordIDArray[] = $wordRes[$i]['id'];
                        $existingWordArray[] = $wordRes[$i]['word'];
                        $wordArray[$wordRes[$i]['word']] = $wordRes[$i]['id'];
                    }

                    // Update the object count of existing words by one
                    $wordIDString = implode( ',', $wordIDArray );
                    if ( count( $wordIDArray ) > 0 )
                        $db->query( "UPDATE ezsearch_word SET object_count=( object_count + 1 ) WHERE id IN ( $wordIDString )" );

                    // Insert if there is any news words
                    $newWordArray = array_diff( $wordArrayChuck, $existingWordArray );
                    if ( count ($newWordArray) > 0 )
                    {
                        $newWordRows = array();
                        foreach ( $newWordArray as $newWord )
                            $newWordRows[] = "( '$newWord', '1' )";
                        $db->query( self::multiRowInsertSQL( $db, 'ezsearch_word', 'word, object_count', $newWordRows ) );
                        $newWordString = implode( "','", $newWordArray );
                        $newWordRes = $db->arrayQuery( "select id,word from ezsearch_word where word in ( '$newWordString' ) " );
                        $newWordCount = count( $newWordRes );
                        for ( $i=0;$i<$newWordCount;++$i )
                        {
                            $wordLowercase = $trans->transformByGroup( $newWordRes[$i]['word'], 'lowercase' );
                            $wordArray[$newWordRes[$i]['word']] = $newWordRes[$i]['id'];
                        }
                    }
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
        }
        else
        {
            $db->begin();
            try
            {
                foreach ( $indexArrayOnlyWords as $indexWord )
                {
                    $indexWord = $trans->transformByGroup( $indexWord, 'lowercase' );
                    $indexWord = $db->escapeString( $indexWord );

                    // Store word if it does not exist.
                    $wordRes = array();

                    $wordRes = $db->arrayQuery( "SELECT * FROM ezsearch_word WHERE word='$indexWord'" );

                    if ( count( $wordRes ) == 1 )
                    {
                        $wordID = $wordRes[0]["id"];
                        $db->query( "UPDATE ezsearch_word SET object_count=( object_count + 1 ) WHERE id='$wordID'" );
                    }
                    else
                    {
                        $db->query( "INSERT INTO
                               ezsearch_word ( word, object_count )
                             VALUES ( '$indexWord', '1' )" );
                        $wordID = $db->lastSerialID( "ezsearch_word", "id" );
                    }

                    $wordArray[$indexWord] = $wordID;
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
        }

        return $wordArray;
    }

    /*!
      \private

      \param contentObject
      \param indexArray
      \param wordIDArray
      \param placement

      \return last placement
      Index wordIndex
    */
    function indexWords( $contentObject, $indexArray, $wordIDArray, $placement = 0 )
    {
        $db = eZDB::instance();

        $contentObjectID = $contentObject->attribute( 'id' );

        // Count the total words in index text
        $totalWordCount = count( $indexArray );

        /* // Needs to be rewritten

        // Count the number of instances of each word
        $wordCountArray = array_count_values( $indexArray );

        // Strip double words
        $uniqueIndexArray = array_unique( $indexArray );

        // Count unique words
        $uniqueWordCount = count( $uniqueIndexArray );
        */

        // Initialize transformation system
        $trans = eZCharTransform::instance();

        $prevWordID = 0;
        $nextWordID = 0;
        $classID = $contentObject->attribute( 'contentclass_id' );
        $sectionID = $contentObject->attribute( 'section_id' );
        $published = $contentObject->attribute( 'published' );
        $valuesStringList = array();
        $withLanguage = self::storesLanguage( $db );
        $languageColumn = $withLanguage ? ', language_mask' : '';
        $languageValue = '';
        for ( $i = 0; $i < count( $indexArray ); $i++ )
        {
            $indexWord = $indexArray[$i]['Word'];
            $contentClassAttributeID = $indexArray[$i]['ContentClassAttributeID'];
            $identifier = $indexArray[$i]['identifier'];
            $integerValue = $db->clampInteger( $indexArray[$i]['integer_value'] );
            $wordID = $wordIDArray[$indexWord];

            if ( isset( $indexArray[$i+1] ) )
            {
                $nextIndexWord = $indexArray[$i+1]['Word'];
                $nextWordID = $wordIDArray[$nextIndexWord];
            }
            else
                $nextWordID = 0;
//            print( "indexing word : $indexWord <br> " );

            // Calculate the relevans ranking for this word
//            $frequency = ( $wordCountArray[$indexWord] / $totalWordCount );
            $frequency = 0;
            if ( $withLanguage )
                $languageValue = ", '" . (int)( $indexArray[$i]['language_mask'] ?? 0 ) . "'";
            $valuesStringList[] = " ( '$wordID', '$contentObjectID', '$frequency', '$placement', '$nextWordID', '$prevWordID', '$classID', '$contentClassAttributeID', '$published', '$sectionID', '$identifier', '$integerValue'$languageValue ) ";

            $prevWordID = $wordID;
            $placement++;
        }
        $dbName = $db->databaseName();

        // One statement for the whole object rather than one per word. The
        // per-row branch below is a statement for every word of every object,
        // which is what made indexing on MongoDB too slow to use and is
        // wasteful on the SQL engines too. Every engine here accepts a
        // multi-row INSERT; the MongoDB driver turns it into one insertMany.
        if ( self::writesInBlocks( $dbName ) )
        {
            foreach ( self::insertChunks( $dbName, $valuesStringList, $withLanguage ) as $chunk )
            {
                $db->query( self::multiRowInsertSQL( $db, 'ezsearch_object_word_link',
                    'word_id, contentobject_id, frequency, placement, next_word_id, prev_word_id, contentclass_id, '
                    . 'contentclass_attribute_id, published, section_id, identifier, integer_value' . $languageColumn, $chunk ) );
            }
        }
        else
        {
            $db->begin();
            try
            {
                foreach ( array_keys( $valuesStringList ) as $key )
                {
                    $valuesString = $valuesStringList[$key];
                    $db->query("INSERT INTO
                           ezsearch_object_word_link
                           ( word_id,
                             contentobject_id,
                             frequency,
                             placement,
                             next_word_id,
                             prev_word_id,
                             contentclass_id,
                             contentclass_attribute_id,
                             published,
                             section_id,
                             identifier,
                             integer_value$languageColumn )
                             VALUES $valuesString"  );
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
        }

        return $placement;
    }

    /**
     * Removes object $contentObject from the search database.
     *
     * @deprecated Since 5.0, use removeObjectById()
     * @param eZContentObject $contentObject the content object to remove
     * @param bool $commit Whether to commit after removing the object
     * @return bool True if the operation succeed.
     */
    public function removeObject( $contentObject, $commit = null )
    {
        return $this->removeObjectById( $contentObject->attribute( "id" ), $commit );
    }

    /**
     *  Removes a content object by Id from the search database.
     *
     * @since 5.0
     * @param int $contentObjectId The content object to remove by id
     * @param bool $commit Whether to commit after removing the object
     * @return bool True if the operation succeed.
     */
    public function removeObjectById( $contentObjectId, $commit = null )
    {
        $db = eZDB::instance();
        $doDelete = false;

        $db->begin();
        try
        {
            if ( $db->databaseName() === 'mysql' )
            {
                // fetch all the words and decrease the object count on all the words
                $wordArray = $db->arrayQuery( "SELECT word_id FROM ezsearch_object_word_link WHERE contentobject_id='$contentObjectId'" );
                $wordIDList = array();
                foreach ( $wordArray as $word )
                    $wordIDList[] = $word["word_id"];
                if ( count( $wordIDList ) > 0 )
                {
                    $wordIDString = implode( ',', $wordIDList );
                    $db->query( "UPDATE ezsearch_word SET object_count=( object_count - 1 ) WHERE id in ( $wordIDString )" );
                    $doDelete = true;
                }
            }
            else
            {
                $cnt = $db->arrayQuery( "SELECT COUNT( word_id ) AS cnt FROM ezsearch_object_word_link WHERE contentobject_id='$contentObjectId'" );
                if ( $cnt[0]['cnt'] > 0 )
                {
                    $db->query( "UPDATE ezsearch_word SET object_count=( object_count - 1 ) WHERE id in ( SELECT word_id FROM ezsearch_object_word_link WHERE contentobject_id='$contentObjectId' )" );
                    $doDelete = true;
                }
            }

            if ( $doDelete )
            {
                $db->query( "DELETE FROM ezsearch_word WHERE object_count='0'" );
                $db->query( "DELETE FROM ezsearch_object_word_link WHERE contentobject_id='$contentObjectId'" );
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

        return true;
    }

    /*!
     Saves name of a temporary that has just been created,
     for us to know its name when it's time to drop the table.
    */
    function saveCreatedTempTableName( $index, $tableName )
    {
        if ( isset( $this->CreatedTempTablesNames[$index] ) )
        {
            eZDebug::writeWarning( "CreatedTempTablesNames[\$index] already exists " .
                                   "and contains '" . $this->CreatedTempTablesNames[$index] . "'" );
        }
        $this->CreatedTempTablesNames[$index] = $tableName;
    }

    /*!
     \return Given table name from the list of saved temporary tables names by its index.
     \see saveCreatedTempTableName()
    */
    function getSavedTempTableName( $index )
    {
        return $this->CreatedTempTablesNames[$index];
    }

    /*!
    \return List of saved temporary tables names.
    \see saveCreatedTempTableName()
    */
    function getSavedTempTablesList()
    {
        return $this->CreatedTempTablesNames;
    }

    /**
     * The subtrees of a search as node ids for its SQL: each value cast to an integer, those above 0, no doubles.
     *
     * @param mixed $subTreeArray
     * @return int[]
     */
    public static function subTreeNodeIDList( $subTreeArray )
    {
        $nodeIDList = array();
        foreach ( is_array( $subTreeArray ) ? $subTreeArray : array( $subTreeArray ) as $nodeID )
        {
            if ( !is_numeric( $nodeID ) )
                continue;
            $nodeID = (int)$nodeID;
            if ( $nodeID > 0 )
                $nodeIDList[$nodeID] = $nodeID;
        }
        return array_values( $nodeIDList );
    }

    /**
     * The path strings of the subtrees the site keeps out of search: site.ini [SearchSettings]
     * ExcludedSubtreeNodeIDs[], node ids whose node and everything under it are never found (an object is left out
     * when its main node lies in such a subtree). Ids that are not positive integers, and nodes that do not exist,
     * are ignored.
     *
     * @return string[] path strings such as "/1/2/710/18892/"
     */
    public static function excludedSubTreePathStrings()
    {
        $ini = eZINI::instance();
        if ( !$ini->hasVariable( 'SearchSettings', 'ExcludedSubtreeNodeIDs' ) )
            return array();
        $nodeIDList = self::subTreeNodeIDList( (array)$ini->variable( 'SearchSettings', 'ExcludedSubtreeNodeIDs' ) );
        if ( !$nodeIDList )
            return array();
        $db = eZDB::instance();
        $paths = array();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezcontentobject_tree', [
                [ '$match'   => [ 'node_id' => [ '$in' => $nodeIDList ] ] ],
                [ '$project' => [ '_id' => 0, 'path_string' => 1 ] ],
            ] );
        }
        else
        {
            $rows = $db->arrayQuery( 'SELECT path_string FROM ezcontentobject_tree WHERE node_id IN ( ' . implode( ', ', $nodeIDList ) . ' )' );
        }
        foreach ( (array)$rows as $row )
        {
            // a path string is digits between slashes; anything else is not used in a query
            if ( isset( $row['path_string'] ) && preg_match( '#^(/\d+)+/$#', $row['path_string'] ) )
                $paths[] = $row['path_string'];
        }
        return $paths;
    }

    /**
     * The SQL condition that leaves the excluded subtrees out (see {@link excludedSubTreePathStrings()}), one
     * "ezcontentobject_tree.path_string NOT LIKE '<path>%' AND " per subtree, or an empty string.
     *
     * @return string
     */
    public static function excludedSubTreeSQL()
    {
        $sql = '';
        foreach ( self::excludedSubTreePathStrings() as $pathString )
            $sql .= " ezcontentobject_tree.path_string NOT LIKE '$pathString%' AND ";
        return $sql;
    }

    /*!
     Runs a query to the search engine.
    */
    public function search( $searchText, $params = array(), $searchTypes = array() )
    {
        if ( count( $searchTypes ) == 0 )
        {
            $searchTypes['general'] = array();
            $searchTypes['subtype'] = array();
            $searchTypes['and'] = array();
        }
        else if ( !isset( $searchTypes['general'] ) )
        {
            $searchTypes['general'] = array();
        }
        $allowSearch = true;
        if ( trim( $searchText ) == '' )
        {
            $ini = eZINI::instance();
            if ( $ini->variable( 'SearchSettings', 'AllowEmptySearch' ) != 'enabled' )
                $allowSearch = false;
            if ( isset( $params['AllowEmptySearch'] ) )
                $allowSearch = $params['AllowEmptySearch'];
        }
        if ( $allowSearch )
        {
            $searchText = $this->normalizeText( $searchText, false );
            $db = eZDB::instance();

            if ( $db->databaseName() === 'mongo' )
            {
                // MongoDB full-text search: match object names + attribute data_text
                // Also honours advanced-search filters: class, section, attribute, date, subtree
                $searchTerm = trim( $searchText );

                $searchOffset          = isset( $params['SearchOffset']               ) ? (int)$params['SearchOffset']               : 0;
                $searchLimit           = isset( $params['SearchLimit']                ) ? (int)$params['SearchLimit']                : 10;
                $searchContentClassID  = isset( $params['SearchContentClassID']       ) ? $params['SearchContentClassID']            : -1;
                $searchSectionID       = isset( $params['SearchSectionID']            ) ? $params['SearchSectionID']                 : -1;
                $searchClassAttrID     = isset( $params['SearchContentClassAttributeID'] ) ? $params['SearchContentClassAttributeID'] : -1;
                $subTreeArray          = ( isset( $params['SearchSubTreeArray']       ) && is_array( $params['SearchSubTreeArray'] ) ) ? $params['SearchSubTreeArray'] : array();
                $searchDate            = isset( $params['SearchDate']                 ) ? (int)$params['SearchDate']                 : -1;
                $searchTimestamp       = isset( $params['SearchTimestamp']            ) ? (int)$params['SearchTimestamp']            : 0;

                // Build object-level $match condition
                $objMatch = [ 'status' => 1 ];

                // --- Content class filter ---
                if ( $searchContentClassID != -1 )
                {
                    if ( is_array( $searchContentClassID ) )
                        $objMatch['contentclass_id'] = [ '$in' => array_map( 'intval', $searchContentClassID ) ];
                    else
                        $objMatch['contentclass_id'] = (int)$searchContentClassID;
                }

                // --- Section filter ---
                if ( $searchSectionID != -1 )
                {
                    if ( is_array( $searchSectionID ) )
                        $objMatch['section_id'] = [ '$in' => array_map( 'intval', $searchSectionID ) ];
                    else
                        $objMatch['section_id'] = (int)$searchSectionID;
                }

                // --- Date filter ---
                if ( $searchDate > 0 && $searchTimestamp > 0 )
                {
                    $objMatch['published'] = [ '$gte' => $searchTimestamp ];
                }

                if ( $searchTerm !== '' )
                {
                    // Every word, as a whole word, as the search index of the SQL engines matches: an object
                    // matches when each word is in its name or in one of its attributes. Any word anywhere
                    // inside another word made "O'Brien's" (the words o, brien and s) find every object.
                    $words = array_values( array_unique( array_filter( preg_split( '/\s+/u', $searchTerm ), 'strlen' ) ) );
                    $objectIDs = null;
                    $titleIDs = null;
                    foreach ( $words as $word )
                    {
                        $regex = '(?<![\p{L}\p{N}])' . preg_quote( $word, '/' ) . '(?![\p{L}\p{N}])';
                        $wordIDs = array();

                        // Objects matching by name
                        $nameMatch = $objMatch;
                        $nameMatch['name'] = [ '$regex' => $regex, '$options' => 'i' ];
                        foreach ( $db->aggregate( 'ezcontentobject', [
                            [ '$match'   => $nameMatch ],
                            [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
                        ] ) as $r )
                            $wordIDs[(int)$r['id']] = true;
                        $titleIDs = $titleIDs === null ? $wordIDs : array_intersect_key( $titleIDs, $wordIDs );

                        // Objects matching by attribute text (optionally filtered by class attribute)
                        $attrMatch = [ 'data_text' => [ '$regex' => $regex, '$options' => 'i' ] ];
                        if ( $searchClassAttrID != -1 )
                        {
                            if ( is_array( $searchClassAttrID ) )
                                $attrMatch['contentclassattribute_id'] = [ '$in' => array_map( 'intval', $searchClassAttrID ) ];
                            else
                                $attrMatch['contentclassattribute_id'] = (int)$searchClassAttrID;
                        }
                        $attrRows = $db->aggregate( 'ezcontentobject_attribute', [
                            [ '$match' => $attrMatch ],
                            [ '$group' => [ '_id' => '$contentobject_id' ] ],
                        ] );

                        // For attrRows hits, still apply the object-level filters
                        if ( !empty( $attrRows ) )
                        {
                            $attrObjMatch = $objMatch;
                            $attrObjMatch['id'] = [ '$in' => array_map( function( $r ) { return (int)$r['_id']; }, $attrRows ) ];
                            foreach ( $db->aggregate( 'ezcontentobject', [
                                [ '$match'   => $attrObjMatch ],
                                [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
                            ] ) as $r )
                                $wordIDs[(int)$r['id']] = true;
                        }

                        $objectIDs = $objectIDs === null ? $wordIDs : array_intersect_key( $objectIDs, $wordIDs );
                        if ( !$objectIDs )
                            break;
                    }
                    $objectIDs = $objectIDs ?: array();
                }
                else
                {
                    // Empty search text but filters supplied — return all matching the filters
                    if ( $objMatch === [ 'status' => 1 ] )
                        return array( 'SearchResult' => array(), 'SearchCount' => 0, 'StopWordArray' => array() );

                    $allRows = $db->aggregate( 'ezcontentobject', [
                        [ '$match'   => $objMatch ],
                        [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
                    ] );
                    $objectIDs = array();
                    foreach ( $allRows as $r ) $objectIDs[(int)$r['id']] = true;
                }

                if ( empty( $objectIDs ) )
                    return array( 'SearchResult' => array(), 'SearchCount' => 0, 'StopWordArray' => array() );

                $idList     = array_keys( $objectIDs );
                $totalCount = count( $idList );

                // Fetch published main tree nodes for matching objects
                $treeMatch = [
                    'contentobject_id'           => [ '$in' => $idList ],
                    'contentobject_is_published' => 1,
                    '$expr'                      => [ '$eq' => [ '$node_id', '$main_node_id' ] ],
                ];

                // Subtree filter: all listed nodes must be ancestors (path_string prefix match)
                $subTreeNodeIDs = self::subTreeNodeIDList( $subTreeArray );
                if ( !empty( $subTreeNodeIDs ) )
                {
                    // Collect path_strings for anchor nodes
                    $anchorPaths = array();
                    foreach ( $subTreeNodeIDs as $anchorNodeID )
                    {
                        $anchorRows = $db->aggregate( 'ezcontentobject_tree', [
                            [ '$match'   => [ 'node_id' => $anchorNodeID ] ],
                            [ '$project' => [ '_id' => 0, 'path_string' => 1 ] ],
                            [ '$limit'   => 1 ],
                        ] );
                        if ( !empty( $anchorRows ) )
                            $anchorPaths[] = $anchorRows[0]['path_string'];
                    }
                    // Subtree nodes were asked for and none exists: nothing can be inside them
                    if ( empty( $anchorPaths ) )
                        return array( "SearchResult" => array(), "SearchCount" => 0, "StopWordArray" => array() );
                    $regexParts = array_map( function( $p ) {
                        return '^' . preg_quote( $p, '/' );
                    }, $anchorPaths );
                    $treeMatch['path_string'] = [ '$regex' => implode( '|', $regexParts ) ];
                }

                // Subtrees the site keeps out of search (site.ini [SearchSettings] ExcludedSubtreeNodeIDs[])
                $excludedPaths = self::excludedSubTreePathStrings();
                if ( $excludedPaths )
                {
                    $treeMatch['$nor'] = array_map( function( $p ) {
                        return [ 'path_string' => [ '$regex' => '^' . preg_quote( $p, '/' ) ] ];
                    }, $excludedPaths );
                }

                $sortArray = isset( $params['SortArray'] ) ? $params['SortArray'] : array();
                if ( self::sortsByRelevance( $sortArray ) || ( !$sortArray && $searchTerm !== '' && self::defaultSortOrder() === 'relevance' ) )
                {
                    $nodeRows = $this->bestFirstOnMongoDB( $treeMatch, $objectIDs, isset( $titleIDs ) ? $titleIDs : array(), $searchTerm, (int)$searchOffset, (int)$searchLimit );
                }
                else
                {
                    $nodeRows = $db->aggregate( 'ezcontentobject_tree', [
                        [ '$match'  => $treeMatch ],
                        [ '$skip'   => $searchOffset ],
                        [ '$limit'  => $searchLimit  ],
                        [ '$project' => [ 'node_id' => 1, '_id' => 0 ] ],
                    ] );
                }

                $searchResult = array();
                foreach ( $nodeRows as $row )
                {
                    $node = eZContentObjectTreeNode::fetch( (int)$row['node_id'] );
                    if ( $node )
                        $searchResult[] = $node;
                }

                return array( 'SearchResult' => $searchResult,
                              'SearchCount'  => $totalCount,
                              'StopWordArray' => array() );
            }

            $nonExistingWordArray = array();
            $searchTypeMap = array( 'class' => 'SearchContentClassID',
                                    'publishdate' => 'SearchDate',
                                    'subtree' => 'SearchSubTreeArray' );

            foreach ( $searchTypes['general'] as $searchType )
            {
                $params[$searchTypeMap[$searchType['subtype']]] = $searchType['value'];
            }

            if ( isset( $params['SearchOffset'] ) )
                $searchOffset = $params['SearchOffset'];
            else
                $searchOffset = 0;

            if ( isset( $params['SearchLimit'] ) )
                $searchLimit = $params['SearchLimit'];
            else
                $searchLimit = 10;

            if ( isset( $params['SearchContentClassID'] ) )
                $searchContentClassID = $params['SearchContentClassID'];
            else
                $searchContentClassID = -1;

            if ( isset( $params['SearchSectionID'] ) )
                $searchSectionID = $params['SearchSectionID'];
            else
                $searchSectionID = -1;

            if ( isset( $params['SearchDate'] ) )
                $searchDate = $params['SearchDate'];
            else
                $searchDate = -1;

            if ( isset( $params['SearchTimestamp'] ) )
                $searchTimestamp = $params['SearchTimestamp'];
            else
                $searchTimestamp = false;

            if ( isset( $params['SearchContentClassAttributeID'] ) )
                $searchContentClassAttributeID = $params['SearchContentClassAttributeID'];
            else
                $searchContentClassAttributeID = -1;

            if ( isset( $params['SearchSubTreeArray'] ) )
                $subTreeArray = $params['SearchSubTreeArray'];
            else
                $subTreeArray = array();

            if ( isset( $params['SortArray'] ) )
                $sortArray = $params['SortArray'];
            else
                $sortArray = array();
            // no order asked for: the best matches first (site.ini [SearchSettings] DefaultSortOrder)
            if ( !$sortArray && trim( $searchText ) !== '' && self::defaultSortOrder() === 'relevance' )
                $sortArray = array( array( 'score', false ) );

            $ignoreVisibility = isset( $params['IgnoreVisibility'] ) ? $params['IgnoreVisibility'] : false;

            // strip multiple spaces
            $searchText = preg_replace( "(\s+)", " ", $searchText );

            // find the phrases
/*            $numQuotes = substr_count( $searchText, "\"" );

            $phraseTextArray = array();
            $fullText = $searchText;
            $nonPhraseText ='';
//            $fullText = '';
            $postPhraseText = $fullText;
            $pos = 0;
            if ( ( $numQuotes > 0 ) and ( ( $numQuotes % 2 ) == 0 ) )
            {
                for ( $i = 0; $i < ( $numQuotes / 2 ); $i ++ )
                {
                    $quotePosStart = strpos( $searchText, '"',  $pos );
                    $quotePosEnd = strpos( $searchText, '"',  $quotePosStart + 1 );

                    $prePhraseText = substr( $searchText, $pos, $quotePosStart - $pos );
                    $postPhraseText = substr( $searchText, $quotePosEnd +1 );
                    $phraseText = substr( $searchText, $quotePosStart + 1, $quotePosEnd - $quotePosStart - 1 );

                    $phraseTextArray[] = $phraseText;
//                    $fullText .= $prePhraseText;
                    $nonPhraseText .= $prePhraseText;
                    $pos = $quotePosEnd + 1;
                }
            }
            $nonPhraseText .= $postPhraseText;
*/
            $phrasesResult = $this->getPhrases( $searchText );
            $phraseTextArray = $phrasesResult['phrases'];
            $nonPhraseText = $phrasesResult['nonPhraseText'];
            $fullText = $phrasesResult['fullText'];

            $sectionQuery = '';
            if ( is_numeric( $searchSectionID ) and  $searchSectionID > 0 )
            {
                $sectionQuery = "ezsearch_object_word_link.section_id = '" . (int)$searchSectionID . "' AND ";
            }
            else if ( is_array( $searchSectionID ) )
            {
                // Build query for searching in an array of sections
                $sectionQuery = $db->generateSQLINStatement( array_map( 'intval', $searchSectionID ), 'ezsearch_object_word_link.section_id', false, false, 'int' ) . " AND ";
            }

            $searchDateQuery = '';
            if ( ( is_numeric( $searchDate ) and  $searchDate > 0 ) or
                 $searchTimestamp )
            {
                $date = new eZDateTime();
                $timestamp = $date->timeStamp();
                $day = $date->attribute('day');
                $month = $date->attribute('month');
                $year = $date->attribute('year');
                $publishedDateStop = false;
                if ( $searchTimestamp )
                {
                    if ( is_array( $searchTimestamp ) )
                    {
                        $publishedDate = (int) $searchTimestamp[0];
                        $publishedDateStop = (int) $searchTimestamp[1];
                    }
                    else
                        $publishedDate = (int) $searchTimestamp;
                }
                else
                {
                    switch ( $searchDate )
                    {
                        case 1:
                        {
                            $adjustment = 24*60*60; //seconds for one day
                            $publishedDate = $timestamp - $adjustment;
                        } break;
                        case 2:
                        {
                            $adjustment = 7*24*60*60; //seconds for one week
                            $publishedDate = $timestamp - $adjustment;
                        } break;
                        case 3:
                        {
                            $adjustment = 31*24*60*60; //seconds for one month
                            $publishedDate = $timestamp - $adjustment;
                        } break;
                        case 4:
                        {
                            $adjustment = 3*31*24*60*60; //seconds for three months
                            $publishedDate = $timestamp - $adjustment;
                        } break;
                        case 5:
                        {
                            $adjustment = 365*24*60*60; //seconds for one year
                            $publishedDate = $timestamp - $adjustment;
                        } break;
                        default:
                        {
                            $publishedDate = $date->timeStamp();
                        }
                    }
                }
                $searchDateQuery = "ezsearch_object_word_link.published >= '$publishedDate' AND ";
                if ( $publishedDateStop )
                    $searchDateQuery .= "ezsearch_object_word_link.published <= '$publishedDateStop' AND ";
                $this->GeneralFilter['searchDateQuery'] = $searchDateQuery;
            }

            $classQuery = "";
            if ( is_numeric( $searchContentClassID ) and $searchContentClassID > 0 )
            {
                // Build query for searching in one class
                $classQuery = "ezsearch_object_word_link.contentclass_id = '" . (int)$searchContentClassID . "' AND ";
                $this->GeneralFilter['classAttributeQuery'] = $classQuery;
            }
            else if ( is_array( $searchContentClassID ) )
            {
                // Build query for searching in a number of classes
                $classString = $db->generateSQLINStatement( array_map( 'intval', $searchContentClassID ), 'ezsearch_object_word_link.contentclass_id', false, false, 'int' );
                $classQuery = "$classString AND ";
                $this->GeneralFilter['classAttributeQuery'] = $classQuery;
            }

            $classAttributeQuery = "";
            if ( is_numeric( $searchContentClassAttributeID ) and  $searchContentClassAttributeID > 0 )
            {
                $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '" . (int)$searchContentClassAttributeID . "' AND ";
            }
            else if ( is_array( $searchContentClassAttributeID ) )
            {
                // Build query for searching in a number of attributes
                $classAttributeQuery = $db->generateSQLINStatement( array_map( 'intval', $searchContentClassAttributeID ), 'ezsearch_object_word_link.contentclass_attribute_id', false, false, 'int' ) . ' AND ';
            }

            // Get the total number of objects
            $totalObjectCount = $this->fetchTotalObjectCount();

            $searchPartsArray = array();
            $wordIDHash = array();
            $wildIDArray = array();
            $wildCardCount = 0;
            if ( trim( $searchText ) != '' )
            {
                $wordIDArrays = $this->prepareWordIDArrays( $searchText );
                $wordIDArray = $wordIDArrays['wordIDArray'];
                $wordIDHash = $wordIDArrays['wordIDHash'];
                $wildIDArray = $wordIDArrays['wildIDArray'];
                $wildCardCount = $wordIDArrays['wildCardCount'];
                $searchPartsArray = $this->buildSearchPartArray( $phraseTextArray, $nonPhraseText, $wordIDHash, $wildIDArray );
            }

            /// OR search, not used in this version
            $doOrSearch = false;

            if ( $doOrSearch == true )
            {
                // build fulltext search SQL part
                $searchWordArray = $this->splitString( $fullText );
                $fullTextSQL = "";
                if ( count( $searchWordArray ) > 0 )
                {
                    $i = 0;
                    // Build the word query string
                    foreach ( $searchWordArray as $searchWord )
                    {
                        $wordID = null;
                        if ( isset( $wordIDHash[$searchWord] ) )
                            $wordID = $wordIDHash[$searchWord]['id'];

                        if ( is_numeric( $wordID ) and ( $wordID > 0 ) )
                        {
                            if ( $i == 0 )
                                $fullTextSQL .= "ezsearch_object_word_link.word_id='$wordID' ";
                            else
                                $fullTextSQL .= " OR ezsearch_object_word_link.word_id='$wordID' ";
                        }
                        else
                        {
                            $nonExistingWordArray[] = $searchWord;
                        }
                        $i++;
                    }
                    $fullTextSQL = " ( $fullTextSQL ) AND ";
                }
            }

            // Search only in specific sub trees
            $subTreeSQL = "";
            $subTreeTable = "";
            if ( !empty( $subTreeArray ) )
            {
                // Fetch path_string value to use when searching subtrees; the node ids go into the SQL as
                // integers ("1e3" or " 5" passed is_numeric() and went in as they were, and a following id that
                // was numeric but not above 0 left a trailing comma)
                $subTreeNodeIDList = self::subTreeNodeIDList( $subTreeArray );
                $doSubTreeSearch = count( $subTreeNodeIDList ) > 0;
                $subTreeNodeSQL = ' ' . implode( ', ', $subTreeNodeIDList );

                if ( $doSubTreeSearch == true )
                {

                    $subTreeNodeSQL = "( " . $subTreeNodeSQL;
//                    $subTreeTable = ", ezcontentobject_tree ";
                    $subTreeTable = '';
                    $subTreeNodeSQL .= " ) ";
                    $nodeQuery = "SELECT node_id, path_string FROM ezcontentobject_tree WHERE node_id IN $subTreeNodeSQL";

                    // Build SQL subtre search query
                    $subTreeSQL = " ( ";

                    $nodeArray = $db->arrayQuery( $nodeQuery );
                    // Valid subtree nodes were asked for and none exists: nothing can be inside them
                    if ( empty( $nodeArray ) )
                        return array( "SearchResult" => array(), "SearchCount" => 0, "StopWordArray" => array() );
                    $i = 0;
                    foreach ( $nodeArray as $node )
                    {
                        $pathString = $node['path_string'];
                        $subTreeSQL .= " ezcontentobject_tree.path_string like '$pathString%' ";

                        if ( $i < ( count( $nodeArray ) -1 ) )
                            $subTreeSQL .= " OR ";
                        $i++;
                    }
                    $subTreeSQL .= " ) AND ";
                    $this->GeneralFilter['subTreeTable'] = $subTreeTable;
                    $this->GeneralFilter['subTreeSQL'] = $subTreeSQL;

                }
            }

            // Subtrees the site keeps out of search (site.ini [SearchSettings] ExcludedSubtreeNodeIDs[]). Kept apart
            // from $subTreeSQL until the empty search check below, so that a configured exclusion alone does not
            // turn an empty search without conditions into a search of everything.
            $excludedSubTreeSQL = self::excludedSubTreeSQL();
            if ( $excludedSubTreeSQL !== '' )
            {
                $this->GeneralFilter['subTreeTable'] = $subTreeTable;
                $this->GeneralFilter['subTreeSQL'] = $subTreeSQL . $excludedSubTreeSQL;
            }

            $limitation = false;
            if ( isset( $params['Limitation'] ) )
            {
                $limitation = $params['Limitation'];
            }

            $limitationList = eZContentObjectTreeNode::getLimitationList( $limitation );
            $sqlPermissionChecking = eZContentObjectTreeNode::createPermissionCheckingSQL( $limitationList );
            $this->GeneralFilter['sqlPermissionChecking'] = $sqlPermissionChecking;

            $versionNameJoins = " AND " . eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' );

            /// Only support AND search at this time
            // build fulltext search SQL part
            $searchWordArray = $this->splitString( $fullText );
            $searchWordCount = count( $searchWordArray );
            $fullTextSQL = "";
            $stopWordArray = array( );
            $ini = eZINI::instance();

            $tmpTableCount = 0;
            $i = 0;
            foreach ( $searchTypes['and'] as $searchType )
            {
                $methodName = $this->constructMethodName( $searchType );
                $intermediateResult = $this->callMethod( $methodName, array( $searchType ) );
                if ( $intermediateResult == false )
                {
                    // cleanup temp tables
                    $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

                    return array( "SearchResult" => array(),
                                  "SearchCount" => 0,
                                  "StopWordArray" => array() );
                }
            }

            // Do not execute search if site.ini:[SearchSettings]->AllowEmptySearch is enabled, but no conditions are set.
            if ( !$searchDateQuery &&
                 !$sectionQuery &&
                 !$classQuery &&
                 !$classAttributeQuery &&
                 !$searchPartsArray &&
                 !$subTreeSQL )
            {
                // cleanup temp tables
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );

                return array( "SearchResult" => array(),
                              "SearchCount" => 0,
                              "StopWordArray" => array() );
            }

            $subTreeSQL .= $excludedSubTreeSQL;

            $i = $this->TempTablesCount;

            // Loop every word and insert result in temporary table

            // Determine whether we should search invisible nodes.
            $showInvisibleNodesCond = eZContentObjectTreeNode::createShowInvisibleSQLString( !$ignoreVisibility );

            foreach ( $searchPartsArray as $searchPart )
            {
                $stopWordThresholdValue = 100;
                if ( $ini->hasVariable( 'SearchSettings', 'StopWordThresholdValue' ) )
                    $stopWordThresholdValue = $ini->variable( 'SearchSettings', 'StopWordThresholdValue' );

                $stopWordThresholdPercent = 60;
                if ( $ini->hasVariable( 'SearchSettings', 'StopWordThresholdPercent' ) )
                    $stopWordThresholdPercent = $ini->variable( 'SearchSettings', 'StopWordThresholdPercent' );

                $searchThresholdValue = $totalObjectCount;
                if ( $totalObjectCount > $stopWordThresholdValue )
                {
                    $searchThresholdValue = (int)( $totalObjectCount * ( $stopWordThresholdPercent / 100 ) );
                }

                // do not search words that are too frequent
                if ( $searchPart['object_count'] < $searchThresholdValue )
                {
                    $tmpTableCount++;
                    $searchPartText = $searchPart['sql_part'];
                    if ( $i == 0 )
                    {
                        $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', 0 );
                        $this->saveCreatedTempTableName( 0, $table );
                        $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
                        $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                                         FROM ezcontentobject
                                              INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                                              $subTreeTable
                                              INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                                              INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                                              $sqlPermissionChecking[from]
                                         WHERE
                                               $searchDateQuery
                                               $sectionQuery
                                               $classQuery
                                               $classAttributeQuery
                                               $searchPartText
                                               $subTreeSQL
                                         ezcontentclass.version = '0' AND
                                         ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                         $showInvisibleNodesCond
                                         $sqlPermissionChecking[where]",
                                    eZDBInterface::SERVER_SLAVE );
                    }
                    else
                    {
                        $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', $i );
                        $this->saveCreatedTempTableName( $i, $table );

                        $tmpTable0 = $this->getSavedTempTableName( 0 );
                        $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
                        $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                                         FROM
                                             ezcontentobject
                                             INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                                             $subTreeTable
                                             INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                                             INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                                             INNER JOIN $tmpTable0 ON ($tmpTable0.contentobject_id = ezsearch_object_word_link.contentobject_id)
                                             $sqlPermissionChecking[from]
                                          WHERE
                                          $searchDateQuery
                                          $sectionQuery
                                          $classQuery
                                          $classAttributeQuery
                                          $searchPartText
                                          $subTreeSQL
                                          ezcontentclass.version = '0' AND
                                          ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                          $showInvisibleNodesCond
                                          $sqlPermissionChecking[where]",
                                    eZDBInterface::SERVER_SLAVE );
                    }
                    $i++;
                }
                else
                {
                    $stopWordArray[] = array( 'word' => isset( $searchPart['text'] ) ? $searchPart['text'] : null );
                }
            }

            if ( count( $searchPartsArray ) === 0 && $this->TempTablesCount == 0 )
            {
                 $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', 0 );
                 $this->saveCreatedTempTableName( 0, $table );
                 $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
                 $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                                     FROM ezcontentobject
                                          INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                                          $subTreeTable
                                          INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                                          INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                                          $sqlPermissionChecking[from]
                                     WHERE
                                          $searchDateQuery
                                          $sectionQuery
                                          $classQuery
                                          $classAttributeQuery
                                          $subTreeSQL
                                          ezcontentclass.version = '0' AND
                                          ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                                          $showInvisibleNodesCond
                                          $sqlPermissionChecking[where]",
                             eZDBInterface::SERVER_SLAVE );
                 $this->TempTablesCount = 1;
                 $i = $this->TempTablesCount;
            }

            $nonExistingWordCount = count( array_unique( $searchWordArray ) ) - count( $wordIDHash ) - $wildCardCount;
            $excludeWordCount = $searchWordCount - count( $stopWordArray );

            if ( ( count( $stopWordArray ) + $nonExistingWordCount ) == $searchWordCount && $this->TempTablesCount == 0 )
            {
                // No words to search for, return empty result

                // cleanup temp tables
                $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
                $db->dropTempTableList( $this->getSavedTempTablesList() );

                return array( "SearchResult" => array(),
                          "SearchCount" => 0,
                          "StopWordArray" => $stopWordArray );
            }
            $tmpTablesFrom = "";
            $tmpTablesWhere = "";
            /// tmp tables
            $tmpTableCount = $i;
            for ( $i = 0; $i < $tmpTableCount; $i++ )
            {
                $tmpTablesFrom .= $this->getSavedTempTableName( $i );
                if ( $i < ( $tmpTableCount - 1 ) )
                    $tmpTablesFrom .= ", ";

            }
            $tmpTablesSeparator = '';
            if ( $tmpTableCount > 0 )
            {
                $tmpTablesSeparator = ', ';
            }

            $tmpTable0 = $this->getSavedTempTableName( 0 );
            for ( $i = 1; $i < $tmpTableCount; $i++ )
            {
                $tmpTableI = $this->getSavedTempTableName( $i );
                $tmpTablesWhere .= " $tmpTable0.contentobject_id=$tmpTableI.contentobject_id  ";
                if ( $i < ( $tmpTableCount - 1 ) )
                    $tmpTablesWhere .= " AND ";
            }
            $tmpTablesWhereExtra = '';
            if ( $tmpTableCount > 0 )
            {
                $tmpTablesWhereExtra = "ezcontentobject.id=$tmpTable0.contentobject_id AND";
            }

            $and = "";
            if ( $tmpTableCount > 1 )
                $and = " AND ";

            // The best matches first: their rank is worked out once, for the objects found
            $rankTable = '';
            if ( $tmpTableCount > 0 && $nonExistingWordCount <= 0 && ( $wordIDHash || $wildIDArray ) && self::sortsByRelevance( $sortArray ) )
            {
                $stopWords = array();
                $rankedWildIDArray = $wildIDArray;
                foreach ( $stopWordArray as $stopWord )
                {
                    if ( $stopWord['word'] === null )
                        $rankedWildIDArray = array(); // the words of the wildcards are too frequent
                    else
                        $stopWords[$stopWord['word']] = true;
                }
                // the last table holds the objects with its word that the first one holds too: the fewest
                $rankTable = $this->createRankTable( $this->getSavedTempTableName( $tmpTableCount - 1 ), $tmpTableCount, $searchWordArray, $wordIDHash, $rankedWildIDArray, $stopWords );
            }

            // Generate ORDER BY SQL
            $orderBySQLArray = $this->buildSortSQL( $sortArray, $rankTable );
            $orderByFieldsSQL = $orderBySQLArray['sortingFields'];
            $sortWhereSQL = $orderBySQLArray['whereSQL'];
            $sortFromSQL = $orderBySQLArray['fromSQL'];
            $sortSelectSQL = $orderBySQLArray['selectSQL'];

            // Fetch data from table
            $searchQuery = "SELECT DISTINCT " .
            "ezcontentobject.contentclass_id, ezcontentobject.current_version, ezcontentobject.id, ezcontentobject.initial_language_id, ezcontentobject.language_mask, " .
            "ezcontentobject.modified, ezcontentobject.name, ezcontentobject.owner_id, ezcontentobject.published, ezcontentobject.remote_id AS object_remote_id, ezcontentobject.section_id, " .
            "ezcontentobject.status, ezcontentobject_tree.contentobject_is_published, ezcontentobject_tree.contentobject_version, ezcontentobject_tree.depth, ezcontentobject_tree.is_hidden, " .
            "ezcontentobject_tree.is_invisible, ezcontentobject_tree.main_node_id, ezcontentobject_tree.modified_subnode, ezcontentobject_tree.node_id, ezcontentobject_tree.parent_node_id, " .
            "ezcontentobject_tree.path_identification_string, ezcontentobject_tree.path_string, ezcontentobject_tree.priority, ezcontentobject_tree.remote_id, ezcontentobject_tree.sort_field, " .
            "ezcontentobject_tree.sort_order, ezcontentclass.serialized_name_list as class_serialized_name_list, ezcontentobject_name.name as name, " .
            "ezcontentobject_name.real_translation $sortSelectSQL " .
            "FROM " .
            "$tmpTablesFrom $tmpTablesSeparator " .
            "ezcontentobject " .
            "INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id ) " .
            "INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id) " .
            "INNER JOIN ezcontentobject_name ON ( " .
            "    ezcontentobject_name.contentobject_id = ezcontentobject_tree.contentobject_id AND " .
            "    ezcontentobject_name.content_version = ezcontentobject_tree.contentobject_version " .
            ") " .
            $sortFromSQL . " " .
            "WHERE " .
            "$tmpTablesWhere $and " .
            $tmpTablesWhereExtra . " " .
            "ezcontentclass.version = '0' AND " .
            "ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id AND " .
            "" . eZContentLanguage::sqlFilter( 'ezcontentobject_name', 'ezcontentobject' ) . " " .
            $showInvisibleNodesCond . " " .
            $sortWhereSQL . " " .
            "ORDER BY $orderByFieldsSQL";

            // Count query
            $languageCond = eZContentLanguage::languagesSQLFilter( 'ezcontentobject' );
            if ( $tmpTableCount == 0 )
            {
                $searchCountQuery = "SELECT count( DISTINCT ezcontentobject.id ) AS count
                        FROM
                           ezcontentobject,
                           ezcontentobject_tree
                        WHERE
                        ezcontentobject.id = ezcontentobject_tree.contentobject_id and
                        ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                        AND $languageCond
                        $showInvisibleNodesCond";
            }
            else
            {
                $searchCountQuery = "SELECT count( DISTINCT ezcontentobject.id ) AS count
                        FROM $tmpTablesFrom $tmpTablesSeparator
                             ezcontentobject
                        WHERE $tmpTablesWhere $and
                            $tmpTablesWhereExtra
                            $languageCond";
            }

            $objectRes = array();
            $searchCount = 0;

            if ( $nonExistingWordCount <= 0 )
            {
                // execute search query
                $objectResArray = $db->arrayQuery( $searchQuery, array( "limit" => $searchLimit, "offset" => $searchOffset ), eZDBInterface::SERVER_SLAVE );
                // execute search count query
                $objectCountRes = $db->arrayQuery( $searchCountQuery, array(), eZDBInterface::SERVER_SLAVE );
                $objectRes = eZContentObjectTreeNode::makeObjectsArray( $objectResArray );
                $searchCount = $objectCountRes[0]['count'];
            }
            else
                $objectRes = array();

            // Drop tmp tables
            $db->dropTempTableList( $sqlPermissionChecking['temp_tables'] );
            $db->dropTempTableList( $this->getSavedTempTablesList() );
            if ( $rankTable !== '' )
                $db->dropTempTableList( array( $rankTable ) );

            return array( "SearchResult" => $objectRes,
                          "SearchCount" => $searchCount,
                          "StopWordArray" => $stopWordArray );
        }
        else
        {
            return array( "SearchResult" => array(),
                          "SearchCount" => 0,
                          "StopWordArray" => array() );
        }
    }

    /**
     * The order of createRankTable() on MongoDB: all words in the name, then the search text word after word, then the
     * rest; the newest change first within each. The database sorts, and only what the page asked for needs is read:
     * the phrase is not looked for when the names alone fill it.
     *
     * @param array $treeMatch the nodes searched for, with the filters of the search
     * @param array $objectIDs object id => true for the objects found
     * @param array $titleIDs object id => true for those with every word in the name
     * @param string $searchText the normalized search text, '' for a search without words
     * @param int $offset
     * @param int $limit
     * @return array the rows of the page, each with its node_id
     */
    protected function bestFirstOnMongoDB( array $treeMatch, array $objectIDs, array $titleIDs, $searchText, $offset, $limit )
    {
        $db = eZDB::instance();
        $rows = array();
        $needed = $offset + $limit;
        foreach ( array( 'title', 'phrase', 'rest' ) as $group )
        {
            if ( count( $rows ) >= $needed )
                break;
            if ( $group === 'title' )
                $ids = array_keys( array_intersect_key( $objectIDs, $titleIDs ) );
            else if ( $group === 'phrase' )
                $ids = $this->phraseObjectIDsOnMongoDB( array_keys( $objectIDs ), $searchText );
            else
                $ids = array_keys( $objectIDs );
            $objectIDs = array_diff_key( $objectIDs, array_flip( $ids ) );

            // a filter may leave out some of them: on to the next ones then
            $size = max( 100, $needed );
            for ( $skip = 0; $skip < count( $ids ) && count( $rows ) < $needed; $skip += $size, $size *= 2 )
            {
                $sortedIDs = array_map( 'intval', array_column( $db->aggregate( 'ezcontentobject', [
                    [ '$match'   => [ 'id' => [ '$in' => $ids ] ] ],
                    [ '$sort'    => [ 'modified' => -1, 'id' => -1 ] ],
                    [ '$skip'    => $skip ],
                    [ '$limit'   => $size ],
                    [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
                ] ), 'id' ) );
                $treeMatch['contentobject_id'] = [ '$in' => $sortedIDs ];
                $nodeIDs = array_column( $db->aggregate( 'ezcontentobject_tree', [
                    [ '$match'   => $treeMatch ],
                    [ '$project' => [ '_id' => 0, 'node_id' => 1, 'contentobject_id' => 1 ] ],
                ] ), 'node_id', 'contentobject_id' );
                foreach ( $sortedIDs as $id )
                {
                    if ( isset( $nodeIDs[$id] ) )
                        $rows[] = array( 'node_id' => $nodeIDs[$id] );
                }
            }
        }
        return array_slice( $rows, $offset, $limit );
    }

    /**
     * The objects with the search text word after word in one of their texts, on MongoDB.
     *
     * @param int[] $objectIDs the objects to look at
     * @param string $searchText the normalized search text
     * @return int[] none for a text of fewer than two words
     */
    private function phraseObjectIDsOnMongoDB( array $objectIDs, $searchText )
    {
        $words = $this->splitString( $searchText );
        if ( count( $words ) < 2 || !$objectIDs )
            return array();
        $regex = '(?<![\p{L}\p{N}])' . implode( '[^\p{L}\p{N}]+', array_map( function( $word ) { return preg_quote( $word, '/' ); }, $words ) ) . '(?![\p{L}\p{N}])';
        return array_map( 'intval', array_column( eZDB::instance()->aggregate( 'ezcontentobject_attribute', [
            [ '$match' => [ 'contentobject_id' => [ '$in' => $objectIDs ], 'data_text' => [ '$regex' => $regex, '$options' => 'i' ] ] ],
            [ '$group' => [ '_id' => '$contentobject_id' ] ],
        ] ), '_id' ) );
    }

    /** @return string site.ini [SearchSettings] DefaultSortOrder: relevance, or date for the order before 6.0.15 */
    public static function defaultSortOrder()
    {
        $ini = eZINI::instance();
        return $ini->hasVariable( 'SearchSettings', 'DefaultSortOrder' ) && $ini->variable( 'SearchSettings', 'DefaultSortOrder' ) === 'date' ? 'date' : 'relevance';
    }

    /**
     * Whether a SortArray, array( field, ascending ) or a list of them, asks for the best matches first.
     *
     * @param mixed $sortArray
     * @return bool
     */
    public static function sortsByRelevance( $sortArray )
    {
        if ( !is_array( $sortArray ) || !$sortArray )
            return false;
        foreach ( is_array( reset( $sortArray ) ) ? $sortArray : array( $sortArray ) as $sortBy )
        {
            if ( is_array( $sortBy ) && in_array( reset( $sortBy ), array( 'score', 'relevance' ), true ) )
                return true;
        }
        return false;
    }

    /**
     * The attributes an object's name is made of, for all content classes: the title of a page, whatever its class
     * calls it. An attribute that is not searchable has no words in the index and is never a title here.
     *
     * @return int[] class attribute ids
     */
    protected function titleAttributeIDs()
    {
        $ids = array();
        foreach ( (array)eZDB::instance()->arrayQuery(
            'SELECT ezcontentclass_attribute.id, ezcontentclass_attribute.identifier, ezcontentclass.contentobject_name
               FROM ezcontentclass, ezcontentclass_attribute
              WHERE ezcontentclass_attribute.contentclass_id = ezcontentclass.id
                AND ezcontentclass_attribute.version = 0 AND ezcontentclass.version = 0', array(), eZDBInterface::SERVER_SLAVE ) as $row )
        {
            if ( in_array( (string)$row['identifier'], self::namePatternIdentifiers( $row['contentobject_name'] ), true ) )
                $ids[] = (int)$row['id'];
        }
        return $ids;
    }

    /**
     * The attribute identifiers in an object name pattern: "<short_name|name> (<number>)" has short_name, name, number.
     *
     * @param string $pattern
     * @return string[]
     */
    public static function namePatternIdentifiers( $pattern )
    {
        $identifiers = array();
        $depth = 0;
        foreach ( preg_split( '/([<>])/', (string)$pattern, -1, PREG_SPLIT_DELIM_CAPTURE ) as $part )
        {
            if ( $part === '<' )
                ++$depth;
            else if ( $part === '>' )
                $depth = max( 0, $depth - 1 );
            else if ( $depth > 0 && preg_match_all( '/[a-zA-Z0-9_]+/', $part, $found ) )
                $identifiers = array_merge( $identifiers, $found[0] );
        }
        return array_values( array_unique( $identifiers ) );
    }

    /**
     * Ranks the objects found: 2 for one with all search words in its title, 1 for one with the search text as it was
     * typed, word after word. The others have no row. Words that are too frequent to be searched for are not looked for
     * in the title either; of the phrase, two of them side by side are taken as given, their place is still checked
     * by the words around them.
     *
     * The words and their places come from the search index. For a few objects their own words are read, otherwise the
     * rows of the search words, as the search itself reads them.
     *
     * @param string $foundTable the temporary table with the objects found (contentobject_id)
     * @param int $tableNumber the first free number for a temporary table of the search
     * @param string[] $searchWords the words of the search text in their order
     * @param array $wordIDHash word => array( 'id' => ... )
     * @param array $wildIDArray the words a wildcard stands for, each array( 'id' => ... )
     * @param array $stopWords word => true
     * @return string the name of the temporary table (contentobject_id, search_rank), '' when there is nothing to rank by
     */
    protected function createRankTable( $foundTable, $tableNumber, array $searchWords, array $wordIDHash, array $wildIDArray, array $stopWords )
    {
        $db = eZDB::instance();
        $ranks = array();

        $few = 500;
        $found = array_column( (array)$db->arrayQuery( "SELECT contentobject_id FROM $foundTable", array( 'limit' => $few + 1 ), eZDBInterface::SERVER_SLAVE ), 'contentobject_id' );
        if ( !$found )
            return '';
        $foundSQL = count( $found ) <= $few ? ' AND ' . $db->generateSQLINStatement( $found, 'contentobject_id', false, false, 'int' ) : '';

        $wordIDs = array();
        foreach ( $wordIDHash as $word => $wordInfo )
        {
            if ( !isset( $stopWords[$word] ) )
                $wordIDs[(int)$wordInfo['id']] = (int)$wordInfo['id'];
        }
        $wildIDs = array();
        foreach ( $wildIDArray as $wordInfo )
        {
            if ( !isset( $wordIDs[(int)$wordInfo['id']] ) )
                $wildIDs[(int)$wordInfo['id']] = (int)$wordInfo['id'];
        }
        $titleAttributeIDs = $this->titleAttributeIDs();
        if ( $titleAttributeIDs && ( $wordIDs || $wildIDs ) )
        {
            // the words a wildcard stands for count as one word
            $word = 'word_id';
            if ( $wildIDs )
                $word = 'CASE WHEN ' . $db->generateSQLINStatement( array_values( $wildIDs ), 'word_id', false, false, 'int' ) . ' THEN 0 ELSE word_id END';
            $ranks[] = 'SELECT contentobject_id, 2 AS search_rank FROM ezsearch_object_word_link WHERE '
                     . $db->generateSQLINStatement( array_values( $wordIDs + $wildIDs ), 'word_id', false, false, 'int' ) . ' AND '
                     . $db->generateSQLINStatement( $titleAttributeIDs, 'contentclass_attribute_id', false, false, 'int' ) . $foundSQL
                     . " GROUP BY contentobject_id HAVING COUNT( DISTINCT $word ) = " . ( count( $wordIDs ) + ( $wildIDs ? 1 : 0 ) );
        }

        // Word n of the phrase stands at the phrase's place + n; each pair of neighbours is one row of the index
        $pairs = array();
        $searchWords = array_values( $searchWords );
        for ( $i = 0; $i + 1 < count( $searchWords ); ++$i )
        {
            if ( !isset( $wordIDHash[$searchWords[$i]], $wordIDHash[$searchWords[$i + 1]] ) )
            {
                $pairs = array(); // a wildcard: no phrase
                break;
            }
            $id = (int)$wordIDHash[$searchWords[$i]]['id'];
            $nextID = (int)$wordIDHash[$searchWords[$i + 1]]['id'];
            if ( !isset( $stopWords[$searchWords[$i]] ) )
                $pairs[] = "SELECT contentobject_id, placement - $i AS phrase_start FROM ezsearch_object_word_link WHERE word_id = $id AND next_word_id = $nextID$foundSQL";
            else if ( !isset( $stopWords[$searchWords[$i + 1]] ) )
                $pairs[] = 'SELECT contentobject_id, placement - ' . ( $i + 1 ) . " AS phrase_start FROM ezsearch_object_word_link WHERE word_id = $nextID AND prev_word_id = $id$foundSQL";
        }
        if ( $pairs )
            $ranks[] = 'SELECT contentobject_id, 1 AS search_rank FROM ( ' . implode( ' UNION ALL ', $pairs ) . ' ) phrase_pair'
                     . ' GROUP BY contentobject_id, phrase_start HAVING COUNT(*) = ' . count( $pairs );
        if ( !$ranks )
            return '';

        $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', $tableNumber );
        $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, search_rank int )" );
        $db->query( "INSERT INTO $table SELECT ranked.contentobject_id, MAX( ranked.search_rank ) FROM ( " . implode( ' UNION ALL ', $ranks )
                    . " ) ranked INNER JOIN $foundTable ON ( $foundTable.contentobject_id = ranked.contentobject_id ) GROUP BY ranked.contentobject_id",
                    eZDBInterface::SERVER_SLAVE );
        return $table;
    }

    /*!
     \private
     \param $rankTable the table of createRankTable() for the sort field "score" ("relevance"), or ''
     \return an array of ORDER BY SQL
    */
    function buildSortSQL( $sortArray, $rankTable = '' )
    {
        $sortCount = 0;
        $sortList = false;
        if ( isset( $sortArray ) and
             is_array( $sortArray ) and
             count( $sortArray ) > 0 )
        {
            $sortList = $sortArray;
            if ( count( $sortList ) > 1 and
                 !is_array( $sortList[0] ) )
            {
                $sortList = array( $sortList );
            }
        }
        $attributeJoinCount = 0;
        $attributeFromSQL = "";
        $attributeWereSQL = "";
        $selectSQL = '';
        if ( $sortList !== false )
        {
            $sortingFields = '';
            foreach ( $sortList as $sortBy )
            {
                if ( is_array( $sortBy ) and count( $sortBy ) > 0 )
                {
                    if ( $sortCount > 0 )
                        $sortingFields .= ', ';
                    $sortField = $sortBy[0];
                    switch ( $sortField )
                    {
                        case 'score':
                        case 'relevance':
                        {
                            // best first, then the newest change first (the id keeps the pages apart); always so,
                            // whatever direction was asked for
                            if ( $rankTable !== '' && strpos( $selectSQL, 'search_rank' ) === false )
                            {
                                $selectSQL .= ", COALESCE( $rankTable.search_rank, 0 ) AS search_rank";
                                $attributeFromSQL .= " LEFT JOIN $rankTable ON ($rankTable.contentobject_id = ezcontentobject.id)";
                                $sortingFields .= 'search_rank DESC, ';
                            }
                            $sortingFields .= 'ezcontentobject.modified DESC, ezcontentobject.id';
                            $sortBy[1] = false;
                        } break;
                        case 'path':
                        {
                            $sortingFields .= 'path_string';
                        } break;
                        case 'published':
                        {
                            $sortingFields .= 'ezcontentobject.published';
                        } break;
                        case 'modified':
                        {
                            $sortingFields .= 'ezcontentobject.modified';
                        } break;
                        case 'section':
                        {
                            $sortingFields .= 'ezcontentobject.section_id';
                        } break;
                        case 'depth':
                        {
                            $sortingFields .= 'depth';
                        } break;
                        case 'class_identifier':
                        {
                            $sortingFields .= 'ezcontentclass.identifier';
                            $selectSQL .= ', ezcontentclass.identifier';
                        } break;
                        case 'class_name':
                        {
                            $classNameFilter = eZContentClassName::sqlFilter();
                            $selectSQL .= ", " . $classNameFilter['nameField'] . " AS class_name";
                            $sortingFields .= "class_name";
                            $attributeFromSQL .= " INNER JOIN $classNameFilter[from] ON ($classNameFilter[where])";
                        } break;
                        case 'priority':
                        {
                            $sortingFields .= 'ezcontentobject_tree.priority';
                        } break;
                        case 'name':
                        {
                            $sortingFields .= 'ezcontentobject_name.name';
                        } break;
                        case 'attribute':
                        {
                            $sortClassID = $sortBy[2];
                            // Look up datatype for sorting
                            if ( !is_numeric( $sortClassID ) )
                            {
                                $sortClassID = eZContentObjectTreeNode::classAttributeIDByIdentifier( $sortClassID );
                            }

                            // an id, never text of its own; an unknown attribute sorts nothing
                            $sortClassID = (int)$sortClassID;
                            if ( $sortClassID <= 0 )
                            {
                                eZDebug::writeWarning( 'Unknown sort attribute: ' . var_export( $sortBy[2], true ), __METHOD__ );
                                continue 2;
                            }
                            $sortDataType = eZContentObjectTreeNode::sortKeyByClassAttributeID( $sortClassID );

                            $sortKey = false;
                            if ( $sortDataType == 'string' )
                            {
                                $sortKey = 'sort_key_string';
                            }
                            else
                            {
                                $sortKey = 'sort_key_int';
                            }

                            $sortingFields .= "a$attributeJoinCount.$sortKey";
                            $attributeFromSQL .= " INNER JOIN ezcontentobject_attribute a$attributeJoinCount ON (a$attributeJoinCount.contentobject_id = ezcontentobject.id AND a$attributeJoinCount.version = ezcontentobject_name.content_version)";
                            $attributeWereSQL .= " AND a$attributeJoinCount.contentclassattribute_id = $sortClassID";
                            $selectSQL .= ", a$attributeJoinCount.$sortKey";

                            $attributeJoinCount++;
                        }break;

                        default:
                        {
                            eZDebug::writeWarning( 'Unknown sort field: ' . $sortField, __METHOD__ );
                            continue 2;
                        }
                    }
                    $sortOrder = true; // true is ascending
                    if ( isset( $sortBy[1] ) )
                        $sortOrder = $sortBy[1];
                    $sortingFields .= $sortOrder ? " ASC" : " DESC";
                    ++$sortCount;
                }
            }
        }

        // Should we sort?
        if ( $sortCount == 0 )
        {
            $sortingFields = " ezcontentobject.published ASC";
        }

        return array( 'sortingFields' => $sortingFields,
                      'selectSQL' => $selectSQL,
                      'fromSQL' => $attributeFromSQL,
                      'whereSQL' => $attributeWereSQL );
    }

    /*!
     \private
     \return Returns an sql query part for one word
    */
    function buildSqlPartForWord( $wordID, $identifier = false )
    {
        $fullTextSQL = "ezsearch_object_word_link.word_id='$wordID' AND ";
        if ( $identifier )
        {
            $fullTextSQL .= "ezsearch_object_word_link.identifier='$identifier' AND ";
        }

        return $fullTextSQL;
    }

    /*!
     \private
     \return Returns an sql query part for a phrase
    */

    function buildPhraseSqlQueryPart( $phraseIDArray, $identifier = false )
    {
        $phraseSearchSQLArray = array();
        $wordCount = count( $phraseIDArray );
        for ( $i = 0; $i < $wordCount; $i++ )
        {
            $wordID = $phraseIDArray[$i];
            $phraseSearchSQL = "";
            if ( is_numeric( $wordID ) and ( $wordID > 0 ) )
            {
                $phraseSearchSQL = " ( ezsearch_object_word_link.word_id='$wordID' ";
                if ( $i < ( $wordCount - 1 ) )
                {
                    $nextWordID = $phraseIDArray[$i+1];
                    $phraseSearchSQL .= " AND ezsearch_object_word_link.next_word_id='$nextWordID' ";
                }
                if ( $i > 0 )
                {
                    $prevWordID = $phraseIDArray[$i-1];
                    $phraseSearchSQL .= " AND ezsearch_object_word_link.prev_word_id='$prevWordID' ";
                }
                if ( $identifier )
                {
                    $phraseSearchSQL .= " AND ezsearch_object_word_link.identifier='$identifier' ";
                }
                $phraseSearchSQL .= "  ) ";
            }
            else
            {
                $nonExistingWordArray[] = $searchWord;
            }
            $prevWord = $wordID;
            $phraseSearchSQLArray[] = $phraseSearchSQL;
        }

        return $phraseSearchSQLArray;
    }

    /*!
     \private
     \return Returns an array of words created from the input string.
    */
    function splitString( $text )
    {
        $text = self::removeDuplicatedSpaces( trim( self::removeAllQuotes( $text ) ) );

        return empty( $text ) ? array() : explode( " ", $text );
    }

    /**
     * Remove duplicated spaces
     *
     * @param string $text
     *
     * @return string
     */
    static protected function removeDuplicatedSpaces( $text )
    {
        return preg_replace( "/\s{2,}/", " ", $text );
    }

    /**
     * Remove single and double quotes, including UTF-8 variations
     *
     * @param string $text
     *
     * @return string
     */
    static protected function removeAllQuotes( $text )
    {
        return preg_replace( "/([\x{2018}-\x{201f}]|'|\")/u", " ", $text );
    }

    /*!
     Normalizes the text \a $text so that it is easily parsable
     \param $isMetaData If \c true then it expects the text to be meta data from objects,
                        if not it is the search text and needs special handling.
    */
    function normalizeText( $text, $isMetaData = false )
    {
        $text = eZCharTransform::instance()->transformByGroup( $text, 'search' );
        if ( $isMetaData )
        {
            $text = self::removeAllQuotes( $text );
        }
        else
        {
            // A phrase in double quotes is what getPhrases() looks for in a search:
            // removing every quote here (as for indexed text) left no phrase to
            // find, and "b a" found every object with both words in any order.
            // Typographic double quotes count as straight ones, other quotes go.
            $text = preg_replace( "/[\x{201c}-\x{201f}]/u", '"', $text );
            $text = preg_replace( "/([\x{2018}-\x{201b}]|')/u", ' ', $text );
        }
        $text = self::removeDuplicatedSpaces( trim( $text ) );

        // Remove quotes and asterix when not handling search text by end-user
        if ( $isMetaData )
        {
            $text = str_replace( "*", " ", $text );
        }

        return $text;
    }

    /*!
     \static
     \return Returns an array describing the supported search types in thie search engine.
     \note It has been renamed. In eZ Publish 3.4 and older it was (wrongly) named suportedSearchTypes().
    */
    public function supportedSearchTypes()
    {
        $searchTypes = array( array( 'type' => 'attribute',
                                     'subtype' => 'fulltext',
                                     'params' => array( 'classattribute_id', 'value' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'patterntext',
                                     'params' => array( 'classattribute_id', 'value' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'integer',
                                     'params' => array( 'classattribute_id', 'value' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'integers',
                                     'params' => array( 'classattribute_id', 'values' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'byrange',
                                     'params' => array( 'classattribute_id', 'from' , 'to' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'byidentifier',
                                     'params' => array( 'classattribute_id', 'identifier', 'value' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'byidentifierrange',
                                     'params' => array( 'classattribute_id', 'identifier', 'from', 'to' ) ),
                              array( 'type' => 'attribute',
                                     'subtype' => 'integersbyidentifier',
                                     'params' => array( 'classattribute_id', 'identifier', 'values' ) ),
                              array( 'type' => 'fulltext',
                                     'subtype' => 'text',
                                     'params' => array( 'value' ) ) );
        $generalSearchFilter = array( array( 'type' => 'general',
                                             'subtype' => 'class',
                                             'params' => array( array( 'type' => 'array',
                                                                       'value' => 'value'),
                                                                'operator' ) ),
                                      array( 'type' => 'general',
                                             'subtype' => 'publishdate',
                                             'params'  => array( 'value', 'operator' ) ),
                                      array( 'type' => 'general',
                                             'subtype' => 'subtree',
                                             'params'  => array( array( 'type' => 'array',
                                                                        'value' => 'value'),
                                                                 'operator' ) ) );
        return array( 'types' => $searchTypes,
                      'general_filter' => $generalSearchFilter );
    }

    function searchAttributeInteger( $searchParams )
    {
        $db = eZDB::instance();
        $classAttributeID = $db->escapeString( $searchParams['classattribute_id'] );
        $value = (int)$db->escapeString( $searchParams['value'] );

        $classAttributeQuery = "";
        if ( is_numeric( $classAttributeID ) and  $classAttributeID > 0 )
        {
            $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '$classAttributeID' AND ";
        }

        $searchPartSql = " ezsearch_object_word_link.integer_value = '$value' AND";

        $searchPartText =  $classAttributeQuery . $searchPartSql;
        $tableResult = $this->createTemporaryTable( $searchPartText );

        if ( $tableResult === false )
        {
            return false;
        }
        else
        {
            return true;
        }
    }

    function searchAttributeIntegers( $searchParams )
    {
        $db = eZDB::instance();
        $classAttributeID = $db->escapeString( $searchParams['classattribute_id'] );
        $values = array();
        foreach ( $searchParams['values'] as $value )
        {
            $values[] = (int)$db->escapeString( $value );
        }

        $classAttributeQuery = "";
        if ( is_numeric( $classAttributeID ) and  $classAttributeID > 0 )
        {
            $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '$classAttributeID' AND ";
        }

        $integerValuesSql = implode( "', '", $values );
        $searchPartSql = " ezsearch_object_word_link.integer_value IN ( '$integerValuesSql' ) AND";

        $searchPartText =  $classAttributeQuery . $searchPartSql;
        $tableResult = $this->createTemporaryTable( $searchPartText );

        if ( $tableResult === false )
        {
            return false;
        }
        else
        {
            return true;
        }
    }

    function searchAttributeByRange( $searchParams )
    {
        $db = eZDB::instance();
        $classAttributeID = $db->escapeString( $searchParams['classattribute_id'] );
        $fromValue = (int)$db->escapeString( $searchParams['from'] );
        $toValue = (int)$db->escapeString( $searchParams['to'] );

        $classAttributeQuery = "";
        if ( is_numeric( $classAttributeID ) and  $classAttributeID > 0 )
        {
            $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '$classAttributeID' AND ";
        }

        $searchPartSql = " ezsearch_object_word_link.integer_value BETWEEN '$fromValue' AND '$toValue' AND";
        $searchPartText =  $classAttributeQuery . $searchPartSql;
        $tableResult = $this->createTemporaryTable( $searchPartText );

        if ( $tableResult === false )
        {
            return false;
        }
        else
        {
            return true;
        }

    }

    function searchAttributeByIdentifier( $searchParams )
    {
        $db = eZDB::instance();
        $identifier = $db->escapeString( $searchParams['identifier'] );
        $textValue = $searchParams['value'];

        $searchText = $this->normalizeText( $textValue, false );

        $phrasesResult = $this->getPhrases( $searchText );
        $phraseTextArray = $phrasesResult['phrases'];
        $nonPhraseText = $phrasesResult['nonPhraseText'];
        $fullText = $phrasesResult['fullText'];

        $totalObjectCount = $this->fetchTotalObjectCount();

        $wordIDArrays = $this->prepareWordIDArrays( $searchText );
        $wordIDArray = $wordIDArrays['wordIDArray'];
        $wordIDHash = $wordIDArrays['wordIDHash'];
        $wildIDArray = $wordIDArrays['wildIDArray'];

        $searchWordArray = $this->splitString( $searchText );

        $nonExistingWordCount = count( $searchWordArray ) - count( $wordIDHash );
        if ( $nonExistingWordCount > 0 )
            return false;

        $searchPartsArray = $this->buildSearchPartArray( $phraseTextArray, $nonPhraseText, $wordIDHash,
                                                         $wildIDArray, $identifier );
        $this->buildTempTablesForFullTextSearch( $searchPartsArray, array() );
        $this->GeneralFilter['classAttributeQuery'] = '';
        return true;
    }

    function searchAttributeByIdentifierRange( $searchParams )
    {
        $db = eZDB::instance();
        $identifier = $db->escapeString( $searchParams['identifier'] );
        $fromValue = (int)$db->escapeString( $searchParams['from'] );
        $toValue = (int)$db->escapeString( $searchParams['to'] );

        $searchPartSql = " ezsearch_object_word_link.integer_value BETWEEN '$fromValue' AND '$toValue' AND ezsearch_object_word_link.identifier = '$identifier' AND";
        $tableResult = $this->createTemporaryTable( $searchPartSql );

        if ( $tableResult === false )
        {
            return false;
        }
        else
        {
            return true;
        }
    }

    function searchAttributeIntegersByIdentifier( $searchParams )
    {
        $db = eZDB::instance();
        $identifier = $db->escapeString( $searchParams['identifier'] );
        $values = array();
        foreach ( $searchParams['values'] as $value )
        {
            $values[] = (int)$db->escapeString( $value );
        }

        $integerValuesSql = implode( "', '", $values );
        $searchPartSql = " ezsearch_object_word_link.integer_value IN ( '$integerValuesSql' ) AND ezsearch_object_word_link.identifier = '$identifier' AND";
        $tableResult = $this->createTemporaryTable( $searchPartSql );

        if ( $tableResult === false )
        {
            return false;
        }
        else
        {
            return true;
        }
    }

    function searchAttributePatternText( $searchParams )
    {
        $db = eZDB::instance();
        $classAttributeID = $db->escapeString( $searchParams['classattribute_id'] );
        $textValue = $searchParams['value'];

//        $searchText = $this->normalizeText( $textValue );
        $searchText = $textValue;

        $classAttributeQuery = "";
        if ( is_numeric( $classAttributeID ) and  $classAttributeID > 0 )
        {
            $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '$classAttributeID' AND ";
            $this->GeneralFilter['classAttributeQuery'] = $classAttributeQuery;
        }

        $wordIDArrays = $this->prepareWordIDArraysForPattern( $searchText );
        $wordIDArray = $wordIDArrays['wordIDArray'];
        $wordIDHash = $wordIDArrays['wordIDHash'];
        $wildIDArray = array();
        $patternWordIDHash = $wordIDArrays['patternWordIDHash'];

        $searchWordArray = $this->splitString( $searchText );

        $nonExistingWordCount = count( $searchWordArray ) - count( $wordIDHash ) - count( $patternWordIDHash );
        if ( $nonExistingWordCount > 0 )
            return false;

        preg_replace( "/(\w+\*\s)/", " ", $searchText );
        $nonPhraseText = $this->normalizeText( $searchText, false );

        $searchPartsArray = $this->buildSearchPartArrayForWords( $nonPhraseText, $wordIDHash, $wildIDArray );

        foreach ( $patternWordIDHash as $patternWord )
        {
            $searchPart = '( ';
            $i = 0;
            foreach ( $patternWord as $word )
            {
                if ( $i > 0 )
                    $searchPart .= ' or ';
                $wordID = $word['id'];
                $searchPart .= "ezsearch_object_word_link.word_id='$wordID' ";

                $i++;
            }
            $searchPart .= ' ) AND ';
            $this->createTemporaryTable( $searchPart );
        }

        $this->buildTempTablesForFullTextSearch( $searchPartsArray, array() );
        $this->GeneralFilter['classAttributeQuery'] = '';
        return true;
    }

    function searchAttributeFulltext( $searchParams )
    {
        $db = eZDB::instance();
        $classAttributeID = $db->escapeString( $searchParams['classattribute_id'] );
        $textValue = $searchParams['value'];

        $searchText = $this->normalizeText( $textValue, false );

        $phrasesResult = $this->getPhrases( $searchText );
        $phraseTextArray = $phrasesResult['phrases'];
        $nonPhraseText = $phrasesResult['nonPhraseText'];
        $fullText = $phrasesResult['fullText'];


        $classAttributeQuery = "";
        if ( is_numeric( $classAttributeID ) and  $classAttributeID > 0 )
        {
            $classAttributeQuery = "ezsearch_object_word_link.contentclass_attribute_id = '$classAttributeID' AND ";
            $this->GeneralFilter['classAttributeQuery'] = $classAttributeQuery;
        }

        $totalObjectCount = $this->fetchTotalObjectCount();

        $wordIDArrays = $this->prepareWordIDArrays( $searchText );
        $wordIDArray = $wordIDArrays['wordIDArray'];
        $wordIDHash = $wordIDArrays['wordIDHash'];
        $wildIDArray = $wordIDArrays['wildIDArray'];

        $searchWordArray = $this->splitString( $searchText );

        $nonExistingWordCount = count( $searchWordArray ) - count( $wordIDHash );
        if ( $nonExistingWordCount > 0 )
            return false;
        $searchPartsArray = $this->buildSearchPartArray( $phraseTextArray, $nonPhraseText,
                                                         $wordIDHash, $wildIDArray );

        $this->buildTempTablesForFullTextSearch( $searchPartsArray, array() );
        $this->GeneralFilter['classAttributeQuery'] = '';
        return true;
    }

    function createTemporaryTable( $searchPartText  )
    {

        $subTreeTable = $this->GeneralFilter['subTreeTable'];
        $searchDateQuery = $this->GeneralFilter['searchDateQuery'];
        $sectionQuery = $this->GeneralFilter['sectionQuery'];
        $classQuery = $this->GeneralFilter['classQuery'];
        $classAttributeQuery = $this->GeneralFilter['classAttributeQuery'];
//        $searchPartText = $this->GeneralFilter['searchPartText'];
        $subTreeSQL = $this->GeneralFilter['subTreeSQL'];
        $sqlPermissionChecking = $this->GeneralFilter['sqlPermissionChecking'];
        $db = eZDB::instance();
        $i = $this->TempTablesCount;
        if ( $i == 0 )
        {
            $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', 0 );
            $this->saveCreatedTempTableName( 0, $table );
            $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
            $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                    FROM
                       ezcontentobject
                       INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                       $subTreeTable
                       INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                       INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                       $sqlPermissionChecking[from]
                    WHERE
                    $searchDateQuery
                    $sectionQuery
                    $classQuery
                    $classAttributeQuery
                    $searchPartText
                    $subTreeSQL
                    ezcontentclass.version = '0' AND
                    ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                    $sqlPermissionChecking[where]",
                    eZDBInterface::SERVER_SLAVE );
        }
        else
        {
            $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%_0', $i );
            $this->saveCreatedTempTableName( $i, $table );
            $tmpTable0 = $this->getSavedTempTableName( 0 );
            $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
            $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                    FROM
                       ezcontentobject
                       INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                       $subTreeTable
                       INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                       INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                       INNER JOIN $tmpTable0 ON ($tmpTable0.contentobject_id = ezsearch_object_word_link.contentobject_id)
                       $sqlPermissionChecking[from]
                    WHERE
                    $searchDateQuery
                    $sectionQuery
                    $classQuery
                    $classAttributeQuery
                    $searchPartText
                    $subTreeSQL
                    ezcontentclass.version = '0' AND
                    ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                    $sqlPermissionChecking[where]",
                    eZDBInterface::SERVER_SLAVE );
        }

        $tmpTableI = $this->getSavedTempTableName( $i );
        $insertedCountArray = $db->arrayQuery( "SELECT count(*) as count from $tmpTableI " );
        $i++;
        $this->TempTablesCount++;
        if ( $insertedCountArray[0]['count'] == 0 )
        {
            return false;
        }
        else
        {
            return $insertedCountArray[0]['count'];
        }
    }

    function buildTempTablesForFullTextSearch( $searchPartsArray, $generalFilterList = array() )
    {
        $ini = eZINI::instance();
        $db = eZDB::instance();

        $i = $this->TempTablesCount;
        $generalFilterList = $this->GeneralFilter;

        if ( isset( $generalFilterList['searchDateQuery'] ) and
             isset( $generalFilterList['publish_date'] ) )
            $searchDateQuery = $generalFilterList['publish_date'];
        else
            $searchDateQuery = '';

        if ( isset( $generalFilterList['sectionQuery'] ) )
            $sectionQuery = $generalFilterList['sectionQuery'];
        else
            $sectionQuery = '';

        if ( isset( $generalFilterList['classQuery'] ) )
            $classQuery = $generalFilterList['classQuery'];
        else
            $classQuery = '';

        if ( isset( $generalFilterList['classAttributeQuery'] ) )
            $classAttributeQuery = $generalFilterList[ 'classAttributeQuery'];
        else
            $classAttributeQuery = '';

        if ( isset( $generalFilterList['sqlPermissionChecking'] ) )
            $sqlPermissionChecking = $generalFilterList['sqlPermissionChecking'];
        else
            $sqlPermissionChecking = array( 'from' => '',
                                            'where' => '' );

        if ( isset( $generalFilterList['subTreeSQL'] ) )
        {
            $subTreeTable = $generalFilterList['subTreeTable'];
            $subTreeSQL = $generalFilterList['subTreeSQL'];
        }
        else
        {
            $subTreeTable = '';
            $subTreeSQL = '';
        }

        $totalObjectCount = $this->fetchTotalObjectCount();

        $stopWordThresholdValue = 100;
        if ( $ini->hasVariable( 'SearchSettings', 'StopWordThresholdValue' ) )
            $stopWordThresholdValue = $ini->variable( 'SearchSettings', 'StopWordThresholdValue' );

        $stopWordThresholdPercent = 60;
        if ( $ini->hasVariable( 'SearchSettings', 'StopWordThresholdPercent' ) )
            $stopWordThresholdPercent = $ini->variable( 'SearchSettings', 'StopWordThresholdPercent' );

        $searchThresholdValue = $totalObjectCount;
        if ( $totalObjectCount > $stopWordThresholdValue )
        {
            $searchThresholdValue = (int)( $totalObjectCount * ( $stopWordThresholdPercent / 100 ) );
        }

        foreach ( $searchPartsArray as $searchPart )
        {
//                $wordID = $searchWord['id'];


            // do not search words that are too frequent
            if ( $searchPart['object_count'] < $searchThresholdValue )
            {
//                $tmpTableCount++;
                $searchPartText = $searchPart['sql_part'];
                if ( $i == 0 )
                {
                    $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', 0 );
                    $this->saveCreatedTempTableName( 0, $table );
                    $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
                    $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                    FROM
                       ezcontentobject
                       INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                       $subTreeTable
                       INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                       INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                       $sqlPermissionChecking[from]
                    WHERE
                    $searchDateQuery
                    $sectionQuery
                    $classQuery
                    $classAttributeQuery
                    $searchPartText
                    $subTreeSQL
                    ezcontentclass.version = '0' AND
                    ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                    $sqlPermissionChecking[where]",
                    eZDBInterface::SERVER_SLAVE );
                }
                else
                {
                    $table = $db->generateUniqueTempTableName( 'ezsearch_tmp_%', $i );
                    $this->saveCreatedTempTableName( $i, $table );
                    $tmpTable0 = $this->getSavedTempTableName( 0 );
                    $db->createTempTable( "CREATE TEMPORARY TABLE $table ( contentobject_id int primary key not null, published int )" );
                    $db->query( "INSERT INTO $table SELECT DISTINCT ezsearch_object_word_link.contentobject_id, ezsearch_object_word_link.published
                    FROM
                       ezcontentobject
                       INNER JOIN ezsearch_object_word_link ON (ezsearch_object_word_link.contentobject_id = ezcontentobject.id)
                       $subTreeTable
                       INNER JOIN ezcontentclass ON (ezcontentclass.id = ezcontentobject.contentclass_id)
                       INNER JOIN ezcontentobject_tree ON (ezcontentobject_tree.contentobject_id = ezcontentobject.id)
                       INNER JOIN $tmpTable0 ON ($tmpTable0.contentobject_id = ezsearch_object_word_link.contentobject_id)
                       $sqlPermissionChecking[from]
                    WHERE
                    $searchDateQuery
                    $sectionQuery
                    $classQuery
                    $classAttributeQuery
                    $searchPartText
                    $subTreeSQL
                    ezcontentclass.version = '0' AND
                    ezcontentobject_tree.node_id = ezcontentobject_tree.main_node_id
                    $sqlPermissionChecking[where]",
                    eZDBInterface::SERVER_SLAVE );
                }
                $i++;
            }
            else
            {
                $stopWordArray[] = array( 'word' => $searchPart['word'] );
            }
        }
        $this->TempTablesCount = $i;
    }


    function getPhrases( $searchText )
    {
        $numQuotes = substr_count( $searchText, "\"" );

        $phraseTextArray = array();
        $fullText = $searchText;
        $nonPhraseText ='';

        $postPhraseText = $fullText;
        $pos = 0;
        if ( ( $numQuotes > 0 ) and ( ( $numQuotes % 2 ) == 0 ) )
        {
            for ( $i = 0; $i < ( $numQuotes / 2 ); $i ++ )
            {
                $quotePosStart = strpos( $searchText, '"',  $pos );
                $quotePosEnd = strpos( $searchText, '"',  $quotePosStart + 1 );

                $prePhraseText = substr( $searchText, $pos, $quotePosStart - $pos );
                $postPhraseText = substr( $searchText, $quotePosEnd +1 );
                $phraseText = substr( $searchText, $quotePosStart + 1, $quotePosEnd - $quotePosStart - 1 );

                $phraseTextArray[] = $phraseText;
                $nonPhraseText .= $prePhraseText;
                $pos = $quotePosEnd + 1;
            }
        }
        $nonPhraseText .= $postPhraseText;
        return array( 'phrases' => $phraseTextArray,
                      'nonPhraseText' => $nonPhraseText,
                      'fullText' => $fullText );
    }

    function buildSearchPartArray( $phraseTextArray, $nonPhraseText, $wordIDHash, $wildIDArray,
                                   $identifier = false )
    {
        $searchPartsArrayForPhrases = $this->buildSearchPartArrayForPhrases( $phraseTextArray, $wordIDHash,
                                                                             $identifier );
        $searchPartsArrayForWords = $this->buildSearchPartArrayForWords( $nonPhraseText, $wordIDHash,
                                                                         $wildIDArray, $identifier );
        $searchPartsArray = array_merge( $searchPartsArrayForPhrases, $searchPartsArrayForWords );
        return $searchPartsArray;
    }

    function buildSearchPartArrayForWords( $nonPhraseText, $wordIDHash, $wildIDArray, $identifier = false )
    {
        $searchPartsArray = array();
        $nonPhraseWordArray = $this->splitString( $nonPhraseText );
        $uniqueWordArray = array();

        $searchPart = array();
        if ( isset( $wildIDArray ) && count( $wildIDArray ) > 0 )
        {
            $searchPart['sql_part'] = '( ';
            $i = 0;
            $objectCount = -1;

            foreach( $wildIDArray as $wordInfo )
            {

                if ( $i > 0 )
                    $searchPart['sql_part'] .= ' or ';
                $searchPart['sql_part'] .= "ezsearch_object_word_link.word_id='". $wordInfo['id'] ."'";
                if ( $objectCount < intval($wordInfo['object_count']) )
                    $objectCount = intval($wordInfo['object_count']);
                $i++;
            }
            $searchPart['sql_part'] .= ' ) AND ';
            $searchPart['object_count'] = $objectCount;
            $searchPart['is_phrase'] = 0;
            $searchPartsArray[] = $searchPart;
            unset ( $searchPart );
        }

        foreach( array_keys( $wordIDHash ) as $word )
        {
            $searchPart = array();
            $searchPart['text'] = $word;
            $wordID = $wordIDHash[$word]['id'];
            $searchPart['sql_part'] = $this->buildSqlPartForWord( $wordID, $identifier );
            $searchPart['is_phrase'] = 0;
            $searchPart['object_count'] = $wordIDHash[$word]['object_count'];
            $searchPartsArray[] = $searchPart;
            unset ( $searchPart );
        }
        return $searchPartsArray;
    }

    function buildSearchPartArrayForPhrases( $phraseTextArray, $wordIDHash, $identifier = false )
    {
        // build an array of the word id's for each phrase
        $phraseIDArrayArray = array();
        foreach ( $phraseTextArray as $phraseText )
        {
            $wordArray = $this->splitString( $phraseText );
            $wordIDArray = array();
            foreach ( $wordArray as $word )
            {
                if ( !isset( $wordIDHash[$word] ) ) return array();
                $wordIDArray[] = $wordIDHash[$word]['id'];
            }
            $phraseIDArrayArray[] = $wordIDArray;
        }

        // build phrase SQL query part(s)
        $phraseSearchSQLArray = array();
        foreach ( $phraseIDArrayArray as $phraseIDArray )
        {
            $phraseSearchSQL = $this->buildPhraseSqlQueryPart( $phraseIDArray, $identifier );
            $phraseSearchSQLArray[] = $phraseSearchSQL;
        }

        ///Build search parts array for phrases and normal words
        $searchPartsArray = array();
        $i = 0;
        foreach ( $phraseTextArray as $phraseText )
        {
            foreach ( $phraseSearchSQLArray[$i] as $phraseSearchSubSQL )
            {
                $searchPart = array();
                $searchPart['text'] = $phraseText;
                $searchPart['sql_part'] = ' ( ' . $phraseSearchSubSQL . ' ) AND';
                $searchPart['is_phrase'] = 1;
                $searchPart['object_count'] = 0;
                $searchPartsArray[] = $searchPart;
            }
            unset( $searchPart );
            $i++;
        }

        return $searchPartsArray;
    }

    function prepareWordIDArraysForPattern( $searchText )
    {
        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            return array( 'wordIDArray' => array(),
                          'wordIDHash' => array(),
                          'patternWordIDHash' => array() );
        }

        $searchWordArray = $this->splitString( $searchText );


        // fetch the word id
        $wordQueryString = '';
        $patternWordsCount = 0;
        $patternWordArray = array();
        $wordsCount = 0;
        $patternWordQueryString = '';
        foreach ( $searchWordArray as $searchWord )
        {
            if ( preg_match ( "/(\w+)(\*)/", $searchWord, $matches ) )
            {
                if ( $patternWordsCount > 0 )
                    $patternWordQueryString .= " or ";
                $patternWordArray[] = $matches[1];
                $patternWordsCount++;
            }
            else
            {
                if ( $wordsCount > 0 )
                    $wordQueryString .= " or ";
                $wordQueryString .= " word='" . $db->escapeString( $searchWord ) . "' ";
                $wordsCount++;
            }
        }

        // create the word hash
        $wordIDArray = array();
        $wordIDHash = array();
        if ( $wordsCount > 0 )
        {
            $wordIDArrayRes = $db->arrayQuery( "SELECT id, word, object_count FROM ezsearch_word where $wordQueryString ORDER BY object_count" );

            foreach ( $wordIDArrayRes as $wordRes )
            {
                $wordIDArray[] = $wordRes['id'];
                $wordIDHash[$wordRes['word']] = array( 'id' => $wordRes['id'], 'word' => $wordRes['word'], 'object_count' => $wordRes['object_count'] );
            }
        }

        $patternWordIDHash = array();
        foreach ( $patternWordArray as $word )
        {
            $patternWordIDRes = $db->arrayQuery( "SELECT id, word, object_count FROM ezsearch_word where  word like '" . $db->escapeString( $word ) . "%'  order by object_count" );
            $matchedWords = array();
            foreach ( $patternWordIDRes as $wordRes )
            {
                $matchedWords[] = array( 'id' => $wordRes['id'], 'word' => $wordRes['word'], 'object_count' => $wordRes['object_count'] );
            }
            $patternWordIDHash[$word] = $matchedWords;
        }


        return array( 'wordIDArray' => $wordIDArray,
                      'wordIDHash' => $wordIDHash,
                      'patternWordIDHash' => $patternWordIDHash );
    }

    function prepareWordIDArrays( $searchText )
    {
        if ( trim( $searchText ) == "" )
        {
            $ini = eZINI::instance();
            if ( $ini->hasVariable( 'SearchSettings', 'AllowEmptySearch' ) and
                 $ini->variable( 'SearchSettings', 'AllowEmptySearch' ) != 'enabled' )
                return array();
        }

        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' )
        {
            return array( 'wordIDArray' => array(),
                          'wordIDHash' => array(),
                          'wildIDArray' => array(),
                          'wildCardCount' => 0 );
        }

        //extend search words for urls, by extracting parts without www. and add to the end of search text
        $matches = array();
        if ( preg_match_all("/www\.([^\.]+\.[^\s]+)\s?/i", $searchText, $matches ) )
        {
            if (isset($matches[1]) )
            {
                $searchText.= ' '.join(' ', $matches[1] );
            }
        }

        $searchWordArray = $this->splitString( $searchText );

        $wildCardWordArray = array();
        $i = 0;
        $wildCardQueryString = array();
        $wordQueryString = '';

        $ini = eZINI::instance();
        $wildSearchEnabled = ( $ini->variable( 'SearchSettings', 'EnableWildcard' ) == 'true' );
        if ( $wildSearchEnabled )
        {
            $minCharacters = $ini->variable( 'SearchSettings', 'MinCharacterWildcard' );
        }

        foreach ( $searchWordArray as $searchWord )
        {
            $wordLength = strlen( $searchWord ) - 1;

            if ( $wildSearchEnabled && ( $wordLength >= $minCharacters ) )
            {
                if ( $searchWord[$wordLength] == '*' )
                {
                    $baseWord = substr( $searchWord, 0, $wordLength );
                    $wildCardQueryString[] = " word LIKE '". $db->escapeString( $baseWord ) ."%' ";
                    continue;
                }
                else if ( $searchWord[0] == '*' ) /* Change this to allow searching for shorter/longer words using wildcard */
                {
                    $baseWord = substr( $searchWord, 1, $wordLength );
                    $wildCardQueryString[] = " word LIKE '%". $db->escapeString( $baseWord ) ."' ";
                    continue;
                }
            }
            if ( $i > 0 )
                $wordQueryString .= " or ";

            $wordQueryString .= " word='" . $db->escapeString( $searchWord ) . "' ";
            $i++;
        }

        if ( strlen( $wordQueryString ) > 0 )
            $wordIDArrayRes = $db->arrayQuery( "SELECT id, word, object_count FROM ezsearch_word where $wordQueryString ORDER BY object_count" );
        foreach ( $wildCardQueryString as $wildCardQuery )
        {
            $wildCardWordArray[] = $db->arrayQuery( "SELECT id, word, object_count FROM ezsearch_word where $wildCardQuery order by object_count" );
        }

        // create the word hash
        $wordIDArray = array();
        $wordIDHash = array();
        if ( isset( $wordIDArrayRes ) && is_array( $wordIDArrayRes ) )
        {
            foreach ( $wordIDArrayRes as $wordRes )
            {
                $wordIDArray[] = $wordRes['id'];
                $wordIDHash[$wordRes['word']] = array( 'id' => $wordRes['id'], 'word' => $wordRes['word'], 'object_count' => $wordRes['object_count'] );
            }
        }

        $wildIDArray = array();
        $wildCardCount = 0;
        foreach ( array_keys( $wildCardWordArray ) as $key )
        {
            if ( is_array( $wildCardWordArray[$key] ) && count( $wildCardWordArray[$key] ) > 0 )
            {
                $wildCardCount++;
                foreach ( $wildCardWordArray[$key] as $wordRes )
                {
                    $wildIDArray[] = array( 'id' => $wordRes['id'], 'object_count' => $wordRes['object_count'] );
                }
            }
        }
        return array( 'wordIDArray' => $wordIDArray,
                      'wordIDHash' => $wordIDHash,
                      'wildIDArray' => $wildIDArray,
                      'wildCardCount' => $wildCardCount );
    }

    function fetchTotalObjectCount()
    {
        // Get the total number of objects
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezcontentobject', [ [ '$count' => 'count' ] ] );
            return !empty( $rows ) ? (int)$rows[0]['count'] : 0;
        }
        $objectCount = array();
        $objectCount = $db->arrayQuery( "SELECT COUNT(*) AS count FROM ezcontentobject" );
        $totalObjectCount = $objectCount[0]["count"];
        return $totalObjectCount;
    }

    function constructMethodName( $searchTypeData )
    {
        $type = $searchTypeData['type'];
        $subtype = $searchTypeData['subtype'];
        $methodName = 'search' . $type . $subtype;
        return $methodName;

    }

    function callMethod( $methodName, $parameterArray )
    {
        if ( !method_exists( $this, $methodName ) )
        {
            eZDebug::writeError( $methodName, "Method does not exist in ez search engine" );
            return false;
        }

        return call_user_func_array( array( $this, $methodName ), $parameterArray );
    }

    /*!
     Will remove all search words and object/word relations.
    */
    function cleanup()
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $db->query( "DELETE FROM ezsearch_word" );
            $db->query( "DELETE FROM ezsearch_object_word_link" );
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /*!
     \return true if the search part is incomplete.
    */
    function isSearchPartIncomplete( $part )
    {
        switch ( $part['subtype'] )
        {
            case 'fulltext':
            {
                if ( !isset( $part['value'] ) || $part['value'] == '' )
                    return true;
            }
            break;

            case 'patterntext':
            {
                if ( !isset( $part['value'] ) || $part['value'] == '' )
                    return true;
            }
            break;

            case 'integer':
            {
                if ( !isset( $part['value'] ) || $part['value'] == '' )
                    return true;
            }
            break;

            case 'integers':
            {
                if ( !isset( $part['values'] ) || count( $part['values'] ) == 0 )
                    return true;
            }
            break;

            case 'byrange':
            {
                if ( !isset( $part['from'] ) || $part['from'] == '' ||
                     !isset( $part['to'] ) || $part['to'] == '' )
                    return true;
            }
            break;

            case 'byidentifier':
            {
                if ( !isset( $part['value'] ) || $part['value'] == '' )
                    return true;
            }
            break;

            case 'byidentifierrange':
            {
                if ( !isset( $part['from'] ) || $part['from'] == '' ||
                     !isset( $part['to'] ) || $part['to'] == '' )
                    return true;
            }
            break;

            case 'integersbyidentifier':
            {
                if ( !isset( $part['values'] ) || count( $part['values'] ) == 0 )
                    return true;
            }
            break;

            case 'byarea':
            {
                if ( !isset( $part['from'] ) || $part['from'] == '' ||
                     !isset( $part['to'] ) || $part['to'] == '' ||
                     !isset( $part['minvalue'] ) || $part['minvalue'] == '' ||
                     !isset( $part['maxvalue'] ) || $part['maxvalue'] == '' )
                {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Commit the changes to the search engine
     */
    public function commit()
    {
    }

    /**
     * Update the section in the search engine
     *
     * @param array $objectID
     * @param int $sectionID
     * @return void
     * @see eZSearch::updateObjectsSection()
     */
    public function updateObjectsSection( array $objectIDs, $sectionID )
    {
        // any number of objects (a migration, a subtree): one UPDATE per IN list of expDBInList::chunkSize()
        expDBInList::query( eZDB::instance(), "UPDATE ezsearch_object_word_link SET section_id='" . (int)$sectionID . "' WHERE",
                            $objectIDs, 'contentobject_id' );
    }


    public $TempTablesCount = 0;
    public $CreatedTempTablesNames = array();
}

?>
