<?php
/**
 * The functions of the pages with keywords: content/keyword, content/keyword_count, content/same_classattribute_node and
 * the objects related by a keyword. The check runs on every engine the same way: SQLite in process
 * (eZKeywordPagesSqliteTest), MongoDB (eZKeywordPagesMongoDBTest), MySQL and PostgreSQL (eZKeywordPagesDatabaseTest). Each gives a connection with the kernel schema and
 * the clean data. On MongoDB the SQL fallback may copy fewer rows of a table than the attribute table has here.
 *
 *  KP-1 the number of keywords with a beginning: in any case (not on PostgreSQL), with and without duplicates, strict, by owner, by parent,
 *       with a wildcard. What is invisible, not published or only in an older version does not count
 *  KP-2 the list gives the same ones in the order of the keyword, and a part of it
 *  KP-3 the list by name, by an attribute of the objects and by date
 *  KP-4 the nodes with a value in an attribute
 *  KP-5 the objects with a keyword in common
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 2 ) . '/classes/migration/expMigrationRunnerEngineChecks.php';

trait eZKeywordPagesEngineChecks
{
    use expMigrationRunnerEngineChecks;

    /** @var eZUser|null */
    private $previousUser = null;

    /**
     * Objects of the class 85000: number => name, sort key, keywords, and what is different about it
     */
    private static function objects()
    {
        return array( 1 => array( 'Alpha', 'z', array( 1 ), array() ),
                      2 => array( 'Bravo', 'y', array( 1, 2 ), array() ),
                      3 => array( 'Charlie', 'x', array( 3 ), array() ),
                      4 => array( 'Delta', 'w', array( 4 ), array() ),
                      5 => array( 'Echo', 'v', array( 1 ), array( 'current' => 2 ) ),
                      6 => array( 'Foxtrot', 'u', array( 1 ), array( 'invisible' => 1 ) ),
                      7 => array( 'Golf', 't', array( 1 ), array( 'status' => 0 ) ),
                      8 => array( 'Hotel', 's', array( 1 ), array( 'owner' => 10, 'path' => '/1/2/85001/' ) ) );
    }

    private function fillKeywords()
    {
        $db = eZDB::instance();
        $rows = array( "INSERT INTO ezcontentclass ( id, version, identifier, contentobject_name, serialized_name_list ) VALUES ( 85000, 0, 'kp', '', '' )",
                       "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, serialized_name_list ) VALUES ( 85000, 0, 85000, 'words', 'ezkeyword', '' )",
                       "INSERT INTO ezcontentclass_attribute ( id, version, contentclass_id, identifier, data_type_string, serialized_name_list ) VALUES ( 85001, 0, 85000, 'title', 'ezstring', '' )" );
        foreach ( array( 1 => 'Skien', 2 => 'Skien forests', 3 => 'Skibotn', 4 => 'Oslo' ) as $id => $word )
            $rows[] = "INSERT INTO ezkeyword ( id, class_id, keyword ) VALUES ( 8500$id, 85000, '$word' )";
        $rows[] = "INSERT INTO ezkeyword ( id, class_id, keyword ) VALUES ( 85009, 85999, 'Skien' )";
        $link = 85000;
        foreach ( self::objects() as $i => $object )
        {
            list( $name, $sortKey, $words, $more ) = $object;
            $id = 85000 + $i;
            $more += array( 'current' => 1, 'invisible' => 0, 'status' => 1, 'owner' => 14, 'path' => '/1/2/' );
            $path = $more['path'] . "$id/";
            $parent = (int)basename( $more['path'] );
            $depth = substr_count( $path, '/' ) - 1;
            $published = 2000 - $i;
            $rows[] = "INSERT INTO ezcontentobject ( id, contentclass_id, current_version, status, name, remote_id, owner_id, section_id, published, language_mask, initial_language_id )
                       VALUES ( $id, 85000, $more[current], $more[status], '$name', 'kp_$id', $more[owner], 1, $published, 3, 2 )";
            $rows[] = "INSERT INTO ezcontentobject_name ( contentobject_id, content_version, content_translation, real_translation, language_id, name ) VALUES ( $id, $more[current], 'eng-US', 'eng-US', 3, '$name' )";
            $rows[] = "INSERT INTO ezcontentobject_tree ( node_id, main_node_id, parent_node_id, contentobject_id, contentobject_version, contentobject_is_published, depth, path_string, path_identification_string, is_hidden, is_invisible, remote_id )
                       VALUES ( $id, $id, $parent, $id, $more[current], 1, $depth, '$path', 'kp_$i', 0, $more[invisible], 'kpn_$id' )";
            $attribute = 85100 + $i;
            $title = 85200 + $i;
            // the words of object 5 are only in version 1, which is not the published one
            $rows[] = "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, language_code, language_id ) VALUES ( $attribute, 1, $id, 85000, 'ezkeyword', 'eng-US', 3 )";
            $rows[] = "INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, sort_key_string, language_code, language_id )
                       VALUES ( $title, $more[current], $id, 85001, 'ezstring', 'Title " . ( $i % 2 ) . "', '$sortKey', 'eng-US', 3 )";
            foreach ( $words as $word )
                $rows[] = 'INSERT INTO ezkeyword_attribute_link ( id, keyword_id, objectattribute_id ) VALUES ( ' . ++$link . ", 8500$word, $attribute )";
        }
        // a second location of object 2, and rows of other objects
        $rows[] = "INSERT INTO ezcontentobject_tree ( node_id, main_node_id, parent_node_id, contentobject_id, contentobject_version, contentobject_is_published, depth, path_string, path_identification_string, is_hidden, is_invisible, remote_id )
                   VALUES ( 85050, 85002, 85001, 85002, 1, 1, 3, '/1/2/85001/85050/', 'kp_2b', 0, 0, 'kpn_85050' )";
        for ( $i = 0; $i < 300; $i++ )
            $rows[] = 'INSERT INTO ezcontentobject_attribute ( id, version, contentobject_id, contentclassattribute_id, data_type_string, data_text, language_code ) VALUES ( ' . ( 86000 + $i ) . ", 1, 86000, 86000, 'eztext', 'other', 'eng-US' )";
        foreach ( $rows as $sql )
            $this->assertNotFalse( $db->query( $sql ), $sql );
    }

    private function beAdministrator()
    {
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
    }

    private function beWhoItWas()
    {
        if ( $this->previousUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        $this->previousUser = null;
    }

    /** The list of content/keyword as "<keyword> <number of the object>"; a repeated keyword is empty there */
    private function words( ...$arguments )
    {
        $result = eZContentFunctionCollection::fetchKeyword( ...$arguments );
        $list = array();
        foreach ( $result['result'] as $row )
            $list[] = trim( $row['keyword'] . ' ' . ( $row['link_object']->attribute( 'contentobject_id' ) - 85000 ) );
        return $list;
    }

    private function number( ...$arguments )
    {
        return (int)eZContentFunctionCollection::fetchKeywordCount( ...$arguments )['result'];
    }

    /** LIKE tells capital letters from small ones on PostgreSQL, and not on the other databases */
    private static function inAnyCase()
    {
        return eZDB::instance()->databaseName() !== 'postgresql';
    }

    /** KP-1 */
    public function testTheNumberOfKeywords()
    {
        $this->assertSame( 5, $this->number( 'Ski', 85000 ) );
        $this->assertSame( self::inAnyCase() ? 5 : 0, $this->number( 'ski', 85000 ), 'in any case' );
        $this->assertSame( 4, $this->number( 'Ski', 85000, false, false, false ), 'each object once' );
        $this->assertSame( 3, $this->number( 'Skien', 85000, false, false, true, true ), 'strict' );
        $this->assertSame( 1, $this->number( 'Ski', 85000, 10 ), 'of one owner' );
        $this->assertSame( 1, $this->number( 'Ski', 85000, false, 85001 ), 'below one page' );
        $this->assertSame( 5, $this->number( '%ki', 85000 ), 'a wildcard' );
        $this->assertSame( 5, $this->number( 'S_i', array( 85000, 85999 ) ), 'a wildcard, two classes' );
        $this->assertSame( 6, $this->number( '', false ), 'all' );
        $this->assertSame( 0, $this->number( 'Bergen', 85000 ) );
    }

    /** KP-2 */
    public function testTheListOfKeywords()
    {
        $all = $this->words( 'Ski', 85000, false, false );
        $this->assertCount( 5, $all );
        $this->assertSame( 'Skibotn 3', $all[0] );
        $this->assertSame( 'Skien forests 2', $all[4] );
        $same = array_map( function ( $line ) { return (int)preg_replace( '/^\D+/', '', $line ); }, array_slice( $all, 1, 3 ) );
        sort( $same );
        $this->assertSame( array( 1, 2, 8 ), $same );
        $this->assertSame( array( 'Skibotn 3' ), $this->words( 'Ski', 85000, 0, 1 ) );
        $this->assertSame( array( 'Skien forests 2' ), $this->words( 'Ski', 85000, 4, 10 ) );
        $this->assertSame( array( 'Oslo 4' ), $this->words( 'Oslo', false, false, false ) );
        $this->assertSame( self::inAnyCase() ? array( 'Oslo 4' ) : array(), $this->words( 'oslo', false, false, false ) );
        $this->assertSame( array(), $this->words( 'Bergen', 85000, false, false ) );
    }

    /** KP-3 */
    public function testTheOrderOfTheList()
    {
        $this->assertSame( array( 'Skien 1', '2', '8' ), $this->words( 'Skien', 85000, false, false, false, array( 'name', true ), false, true, true ) );
        $this->assertSame( array( 'Skien 8', '2', '1' ), $this->words( 'Skien', 85000, false, false, false, array( 'name', false ), false, true, true ) );
        $this->assertSame( array( 'Skien 8', '2', '1' ), $this->words( 'Skien', 85000, false, false, false, array( 'attribute', true, 85001 ), false, true, true ) );
        $this->assertSame( array( 'Skien 8', '2', '1' ), $this->words( 'Skien', 85000, false, false, false, array( 'published', true ), false, true, true ) );
        $this->assertSame( array( 'Ski 8', '3', '2', '1' ), $this->words( 'Ski', 85000, false, false, false, array( 'published', true ), false, false ), 'each object once' );
    }

    /** KP-4 */
    public function testTheNodesWithAValue()
    {
        $result = eZContentFunctionCollection::fetchSameClassAttributeNodeList( 85001, 'Title 1', 'text' );
        $nodes = array_map( function ( $node ) { return (int)$node->attribute( 'node_id' ) - 85000; }, $result['result'] );
        $this->assertSame( array( 1, 3, 5, 7 ), $nodes );
        $this->assertSame( array( 'result' => array() ), eZContentFunctionCollection::fetchSameClassAttributeNodeList( 85001, "It's none", 'text' ) );
    }

    /** KP-5 */
    public function testTheObjectsWithAKeywordInCommon()
    {
        $keyword = new eZKeyword();
        $attribute = eZContentObjectAttribute::fetch( 85102, 1 );
        $keyword->fetch( $attribute );
        $nodes = array_map( function ( $node ) { return (int)$node->attribute( 'node_id' ) - 85000; }, $keyword->relatedObjects() );
        sort( $nodes );
        $this->assertContains( 1, $nodes );
        $this->assertContains( 8, $nodes );
        $this->assertNotContains( 2, $nodes );
        $this->assertNotContains( 4, $nodes );
    }
}
