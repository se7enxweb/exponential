<?php
/**
 * The checks of site.ini [ContentSettings] NodeListDistinct that run on every engine the same way: SQLite in process
 * (eZContentObjectTreeNodeDistinctSqliteTest), MySQL/MariaDB, PostgreSQL and Oracle in the database job
 * (eZContentObjectTreeNodeDistinctDatabaseTest). Each gives a connection with the kernel schema and the clean data.
 *
 * The fixture is a folder under node 2 with objects in one, two and three languages (eng-US, ger-DE, fre-FR), the
 * always available flag on the initial language or not at all, a second location for two of the objects, a hidden
 * node and an invisible one below a subfolder, two owners, two sections and an object whose current version is its
 * second (the names of version 1 must never show). Every fetch of the matrix runs with NodeListDistinct=auto and with
 * NodeListDistinct=always and must give the same node ids in the same order and the same counts.
 *
 *  ND-1 the matrix of subTreeByNodeID() and subTreeCountByNodeID(): plain lists, depth and depth operator, limit and
 *       offset, sorting by published, modified_subnode, name, priority and an attribute, attribute filters with and
 *       without an attribute join, main node only, ignore visibility, a class filter, a name filter and the
 *       limitations Subtree, Owner, Section, Class and two policies ORed, in six language settings
 *  ND-2 the same lists hold no node twice, and the count is the length of the list without limit (but with an
 *       attribute sort, whose join can leave out a node in another language than the site's)
 *  ND-3 subTreeMultiPaths() gives the same rows in both modes
 *  ND-4 a name in a language that is not prioritized shows only through the always available flag, once
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

trait eZContentObjectTreeNodeDistinctEngineChecks
{
    /** @var int the first id of the fixture's objects and nodes, far above those of the clean data */
    private static $base = 91000;

    /** @var array|null the user signed in before the checks */
    private $distinctPreviousUser = null;

    /** The languages and rows of the fixture; signs the administrator in (the Owner limitation needs a user). */
    protected function distinctBegin( eZDBInterface $db )
    {
        foreach ( array( 4 => array( 'ger-DE', 'German' ), 8 => array( 'fre-FR', 'French' ) ) as $id => $language )
        {
            $rows = $db->arrayQuery( "SELECT id FROM ezcontent_language WHERE id = $id" );
            if ( count( $rows ) == 0 )
                $this->assertNotFalse( $db->query( "INSERT INTO ezcontent_language ( disabled, id, locale, name ) VALUES ( 0, $id, '$language[0]', '$language[1]' )" ) );
        }
        eZContentLanguage::expireCache();
        $this->distinctFixture( $db );
        eZContentObject::clearCache();

        $this->distinctPreviousUser = eZUser::currentUser();
        $admin = eZUser::fetch( 14 );
        $this->assertInstanceOf( 'eZUser', $admin, 'the clean data has the administrator' );
        eZUser::setCurrentlyLoggedInUser( $admin, 14, eZUser::NO_SESSION_REGENERATE );
    }

    protected function distinctEnd( eZDBInterface $db )
    {
        $low = self::$base;
        $high = self::$base + 999;
        foreach ( array( 'ezcontentobject_tree' => 'node_id', 'ezcontentobject' => 'id', 'ezcontentobject_name' => 'contentobject_id',
                         'ezcontentobject_attribute' => 'contentobject_id' ) as $table => $column )
        {
            $db->query( "DELETE FROM $table WHERE $column >= $low AND $column <= $high" );
        }
        if ( $this->distinctPreviousUser instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $this->distinctPreviousUser, $this->distinctPreviousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        ezpINIHelper::restoreINISettings();
        eZContentLanguage::expireCache();
        eZContentObject::clearCache();
    }

    /**
     * The objects: key => array( languages (locale => name), always available locale or null, owner, section,
     * published, modified, priority, locations (array( key, parent key or null for the fixture folder, hidden,
     * invisible )), current version )
     */
    private static function distinctObjects()
    {
        return array(
            // the fixture folder itself is location 0
            1  => array( array( 'eng-US' => 'Alpha' ), 'eng-US', 14, 1, 1000, 5000, 3, array( array( 1, 0, 0, 0 ), array( 12, 8, 0, 0 ) ), 1 ),
            2  => array( array( 'eng-US' => 'Bravo', 'ger-DE' => 'Bravo DE' ), 'eng-US', 10, 1, 1000, 5100, 3, array( array( 2, 0, 0, 0 ), array( 11, 8, 0, 0 ) ), 1 ),
            3  => array( array( 'ger-DE' => 'Charlie DE' ), 'ger-DE', 14, 1, 1200, 5200, 1, array( array( 3, 0, 0, 0 ) ), 1 ),
            4  => array( array( 'ger-DE' => 'Delta DE' ), null, 14, 1, 1300, 5300, 2, array( array( 4, 0, 0, 0 ) ), 1 ),
            5  => array( array( 'fre-FR' => 'Echo FR', 'ger-DE' => 'Echo DE' ), 'fre-FR', 14, 1, 1400, 5400, 2, array( array( 5, 0, 0, 0 ) ), 1 ),
            6  => array( array( 'eng-US' => 'Foxtrot', 'ger-DE' => 'Foxtrot DE' ), 'ger-DE', 10, 2, 1400, 5500, 5, array( array( 6, 0, 0, 0 ) ), 1 ),
            7  => array( array( 'eng-US' => 'Golf' ), 'eng-US', 14, 1, 1500, 5600, 0, array( array( 7, 0, 1, 1 ) ), 1 ),
            8  => array( array( 'eng-US' => 'Hotel' ), 'eng-US', 14, 1, 1600, 5700, 0, array( array( 8, 0, 0, 0 ) ), 1 ),
            9  => array( array( 'eng-US' => 'India' ), 'eng-US', 14, 1, 1700, 5800, 0, array( array( 9, 8, 0, 1 ) ), 1 ),
            10 => array( array( 'eng-US' => 'Juliett', 'ger-DE' => 'Juliett DE', 'fre-FR' => 'Juliett FR' ), 'eng-US', 10, 2, 1700, 5900, 4, array( array( 10, 8, 0, 0 ) ), 1 ),
            13 => array( array( 'eng-US' => 'Kilo' ), 'eng-US', 10, 2, 1800, 6000, 1, array( array( 13, 0, 0, 0 ) ), 1 ),
            14 => array( array( 'eng-US' => 'Lima' ), 'eng-US', 14, 1, 1900, 6100, 1, array( array( 14, 0, 0, 0 ) ), 2 ),
        );
    }

    private function distinctFixture( eZDBInterface $db )
    {
        $base = self::$base;
        $languageIDs = array( 'eng-US' => 2, 'ger-DE' => 4, 'fre-FR' => 8 );
        $nameAttributeID = (int)eZContentObjectTreeNode::classAttributeIDByIdentifier( 'folder/name' );
        $this->assertGreaterThan( 0, $nameAttributeID, 'the clean data has folder/name' );

        $objects = array( 0 => array( array( 'eng-US' => 'Fixture' ), 'eng-US', 14, 1, 900, 900, 0, array( array( 0, null, 0, 0 ) ), 1 ) ) + self::distinctObjects();
        $paths = array();
        $attributeID = $base;   // one attribute id for each object and language, the same in every version
        foreach ( $objects as $key => $object )
        {
            list( $names, $alwaysAvailable, $owner, $section, $published, $modified, $priority, $locations, $current ) = $object;
            $objectID = $base + $key;
            $mask = 0;
            foreach ( array_keys( $names ) as $locale )
                $mask |= $languageIDs[$locale];
            if ( $alwaysAvailable !== null )
                $mask |= 1;
            $initial = $languageIDs[$alwaysAvailable !== null ? $alwaysAvailable : key( $names )];
            $this->distinctInsert( $db, 'ezcontentobject', array(
                'contentclass_id' => 1, 'current_version' => $current, 'id' => $objectID, 'initial_language_id' => $initial,
                'language_mask' => $mask, 'modified' => $modified, 'name' => reset( $names ), 'owner_id' => $owner,
                'published' => $published, 'remote_id' => "distinct-fixture-$objectID", 'section_id' => $section, 'status' => 1 ) );
            $attributeIDs = array();
            foreach ( array_keys( $names ) as $locale )
                $attributeIDs[$locale] = $attributeID++;
            for ( $version = 1; $version <= $current; $version++ )
            {
                foreach ( $names as $locale => $name )
                {
                    $languageID = $languageIDs[$locale] | ( $locale === $alwaysAvailable ? 1 : 0 );
                    // an older version has other names: they must never be listed
                    $versionName = $version < $current ? "Old $name" : $name;
                    $this->distinctInsert( $db, 'ezcontentobject_name', array(
                        'content_translation' => $locale, 'content_version' => $version, 'contentobject_id' => $objectID,
                        'language_id' => $languageID, 'name' => $versionName, 'real_translation' => $locale ) );
                    $this->distinctInsert( $db, 'ezcontentobject_attribute', array(
                        'attribute_original_id' => 0, 'contentclassattribute_id' => $nameAttributeID, 'contentobject_id' => $objectID,
                        'data_text' => $versionName, 'data_type_string' => 'ezstring', 'id' => $attributeIDs[$locale], 'language_code' => $locale,
                        'language_id' => $languageID, 'sort_key_int' => 0, 'sort_key_string' => strtolower( $versionName ), 'version' => $version ) );
                }
            }
            $mainNodeID = $base + $locations[0][0];
            foreach ( $locations as $location )
            {
                list( $nodeKey, $parentKey, $hidden, $invisible ) = $location;
                $nodeID = $base + $nodeKey;
                // the fixture folder (0) is below node 2, every other parent below the fixture folder
                $parentPath = $parentKey === null ? '/1/2/' : ( $parentKey === 0 ? "/1/2/$base/" : "/1/2/$base/" . ( $base + $parentKey ) . '/' );
                $paths[$nodeKey] = $parentPath . $nodeID . '/';
                $this->distinctInsert( $db, 'ezcontentobject_tree', array(
                    'contentobject_id' => $objectID, 'contentobject_is_published' => 1, 'contentobject_version' => $current,
                    'depth' => substr_count( $paths[$nodeKey], '/' ) - 1, 'is_hidden' => $hidden, 'is_invisible' => $invisible,
                    'main_node_id' => $mainNodeID, 'modified_subnode' => $modified, 'node_id' => $nodeID,
                    'parent_node_id' => $parentKey === null ? 2 : $base + $parentKey, 'path_identification_string' => "fixture/n$nodeID",
                    'path_string' => $paths[$nodeKey], 'priority' => $priority, 'remote_id' => "distinct-node-$nodeID",
                    'sort_field' => 1, 'sort_order' => 1 ) );
            }
        }
    }

    private function distinctInsert( eZDBInterface $db, $table, array $row )
    {
        $values = array();
        foreach ( $row as $value )
            $values[] = is_int( $value ) ? (string)$value : "'" . $db->escapeString( (string)$value ) . "'";
        $this->assertNotFalse( $db->query( "INSERT INTO $table ( " . implode( ', ', array_keys( $row ) ) . ' ) VALUES ( ' . implode( ', ', $values ) . ' )' ),
                               "a fixture row of $table" );
    }

    /** The cases of the matrix: name => parameters of subTreeByNodeID() (without Language and AsObject). */
    private static function distinctCases()
    {
        $base = self::$base;
        $byID = array( array( 'node_id', true ) );
        return array(
            'plain, path'               => array(),
            'depth 1'                   => array( 'Depth' => 1 ),
            'depth 2 eq'                => array( 'Depth' => 2, 'DepthOperator' => 'eq' ),
            'limit and offset'          => array( 'Limit' => 3, 'Offset' => 2 ),
            'offset past the end'       => array( 'Limit' => 5, 'Offset' => 50 ),
            'published desc'            => array( 'SortBy' => array( array( 'published', false ), array( 'node_id', true ) ) ),
            'published desc, page'      => array( 'SortBy' => array( array( 'published', false ), array( 'node_id', true ) ), 'Limit' => 4, 'Offset' => 3 ),
            'modified_subnode filter'   => array( 'AttributeFilter' => array( array( 'modified_subnode', '<', 5650 ) ),
                                                  'SortBy' => array( array( 'modified_subnode', false ), array( 'node_id', false ) ), 'Limit' => 1 ),
            'modified_subnode next'     => array( 'AttributeFilter' => array( array( 'modified_subnode', '>', 5150 ) ),
                                                  'SortBy' => array( array( 'modified_subnode', true ), array( 'node_id', true ) ), 'Limit' => 1 ),
            'name'                      => array( 'SortBy' => array( array( 'name', true ), array( 'node_id', true ) ) ),
            'priority desc'             => array( 'SortBy' => array( array( 'priority', false ), array( 'node_id', true ) ) ),
            'class identifier'          => array( 'SortBy' => array( array( 'class_identifier', true ), array( 'node_id', true ) ) ),
            'attribute sort'            => array( 'SortBy' => array( array( 'attribute', true, 'folder/name' ), array( 'node_id', true ) ) ),
            'attribute filter'          => array( 'AttributeFilter' => array( array( 'folder/name', 'like', '*o*' ) ), 'SortBy' => $byID ),
            'attribute filter or'       => array( 'AttributeFilter' => array( 'or', array( 'folder/name', '=', 'Alpha' ), array( 'priority', '>', 2 ) ), 'SortBy' => $byID ),
            'owner filter'              => array( 'AttributeFilter' => array( array( 'owner', '=', 10 ) ), 'SortBy' => $byID ),
            'main node only'            => array( 'MainNodeOnly' => true, 'SortBy' => $byID ),
            'ignore visibility'         => array( 'IgnoreVisibility' => true ),
            'class filter'              => array( 'ClassFilterType' => 'include', 'ClassFilterArray' => array( 'folder' ) ),
            'class exclude'             => array( 'ClassFilterType' => 'exclude', 'ClassFilterArray' => array( 'article' ), 'Depth' => 1 ),
            'name filter'               => array( 'ObjectNameFilter' => 'j' ),
            'limitation subtree'        => array( 'Limitation' => array( array( 'Subtree' => array( "/1/2/$base/" . ( $base + 8 ) . '/' ) ) ) ),
            'limitation owner'          => array( 'Limitation' => array( array( 'Owner' => array( 1 ) ) ), 'IgnoreVisibility' => true ),
            'limitation section'        => array( 'Limitation' => array( array( 'Section' => array( 2 ) ) ) ),
            'limitation class'          => array( 'Limitation' => array( array( 'Class' => array( 1 ) ) ), 'Depth' => 1 ),
            'limitation two policies'   => array( 'Limitation' => array( array( 'Section' => array( 2 ) ),
                                                                         array( 'Owner' => array( 1 ), 'Subtree' => array( "/1/2/$base/" . ( $base + 8 ) . '/' ) ) ),
                                                  'SortBy' => array( array( 'published', false ), array( 'node_id', true ) ), 'Limit' => 3 ),
            'limitation none'           => array( 'Limitation' => array() ),
        );
    }

    /** The language settings of the matrix: false is the site's own list. */
    private static function distinctLanguages()
    {
        return array( false, array( 'eng-US' ), array( 'ger-DE' ), array( 'ger-DE', 'eng-US' ), array( 'eng-US', 'ger-DE' ),
                      array( 'fre-FR', 'ger-DE', 'eng-US' ) );
    }

    private function distinctFetch( $mode, array $params, $count = false )
    {
        ezpINIHelper::setINISetting( 'site.ini', 'ContentSettings', 'NodeListDistinct', $mode );
        $params['AsObject'] = false;
        if ( $count )
        {
            unset( $params['Limit'], $params['Offset'], $params['SortBy'] );
            $result = eZContentObjectTreeNode::subTreeCountByNodeID( $params, self::$base );
        }
        else
        {
            $rows = eZContentObjectTreeNode::subTreeByNodeID( $params, self::$base );
            $this->assertIsArray( $rows, 'the fetch returns rows' );
            $result = array();
            foreach ( $rows as $row )
                $result[] = (int)$row['node_id'] . ':' . $row['name'];
        }
        ezpINIHelper::restoreINISettings();
        return $result;
    }

    /** ND-1, ND-2 */
    protected function checkDistinctMatrix()
    {
        $checked = 0;
        foreach ( self::distinctLanguages() as $language )
        {
            foreach ( self::distinctCases() as $case => $params )
            {
                $params['Language'] = $language;
                $label = $case . ' / ' . ( $language ? implode( ',', $language ) : 'site languages' );

                $always = $this->distinctFetch( 'always', $params );
                $auto = $this->distinctFetch( 'auto', $params );
                $this->assertSame( $always, $auto, "the same nodes in the same order: $label" );

                $nodeIDs = array();
                foreach ( $auto as $entry )
                    $nodeIDs[] = (int)$entry;
                $this->assertSame( count( $nodeIDs ), count( array_unique( $nodeIDs ) ), "no node twice: $label" );

                $countAlways = $this->distinctFetch( 'always', $params, true );
                $countAuto = $this->distinctFetch( 'auto', $params, true );
                $this->assertSame( (int)$countAlways, (int)$countAuto, "the same count: $label" );

                // the count has no sort: an attribute sort joins the attribute in the site's languages (its language
                // condition is built before Language applies), which can leave out a node the count finds
                if ( !isset( $params['Limit'] ) && !isset( $params['Offset'] ) && $case !== 'attribute sort' )
                    $this->assertSame( count( $auto ), (int)$countAuto, "the count is the length of the list: $label" );
                ++$checked;
            }
        }
        $this->assertSame( count( self::distinctLanguages() ) * count( self::distinctCases() ), $checked );
    }

    /** ND-3 */
    protected function checkDistinctMultiPaths()
    {
        $base = self::$base;
        $nodes = array( array( 'ParentNodeID' => $base, 'Depth' => 1, 'ResultID' => 1 ),
                        array( 'ParentNodeID' => $base + 8, 'ResultID' => 2 ) );
        $list = array( 'SortBy' => array( array( 'published', false ), array( 'node_id', true ) ) );
        $results = array();
        foreach ( array( 'always', 'auto' ) as $mode )
        {
            ezpINIHelper::setINISetting( 'site.ini', 'ContentSettings', 'NodeListDistinct', $mode );
            $rows = eZContentObjectTreeNode::subTreeMultiPaths( array_map( function ( $node ) { return $node + array( 'AsObject' => false ); }, $nodes ),
                                                                $list + array( 'AsObject' => false ) );
            ezpINIHelper::restoreINISettings();
            $this->assertIsArray( $rows );
            $results[$mode] = array();
            foreach ( $rows as $row )
                $results[$mode][] = (int)( $row instanceof eZContentObjectTreeNode ? $row->attribute( 'node_id' ) : $row['node_id'] );
        }
        $this->assertNotEmpty( $results['auto'] );
        $this->assertSame( $results['always'], $results['auto'] );
        $this->assertSame( count( $results['auto'] ), count( array_unique( $results['auto'] ) ) );
    }

    /** ND-4 */
    protected function checkDistinctLanguageFallback()
    {
        $base = self::$base;
        foreach ( array( 'always', 'auto' ) as $mode )
        {
            $rows = $this->distinctFetch( $mode, array( 'Depth' => 1, 'Language' => array( 'eng-US' ), 'SortBy' => array( array( 'node_id', true ) ) ) );
            // Charlie (German, always available) shows in German; Delta (German only) does not; Echo shows in
            // French, its always available language, not in German; Foxtrot in English; Lima's second version
            $this->assertSame( array( ( $base + 1 ) . ':Alpha', ( $base + 2 ) . ':Bravo', ( $base + 3 ) . ':Charlie DE', ( $base + 5 ) . ':Echo FR',
                                      ( $base + 6 ) . ':Foxtrot', ( $base + 8 ) . ':Hotel', ( $base + 13 ) . ':Kilo', ( $base + 14 ) . ':Lima' ),
                               $rows, "mode $mode" );
        }
    }
}
