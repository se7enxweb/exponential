<?php
/**
 * The checks of what a relation list (ezobjectrelationlist) removes together with its items. They run on every engine
 * the same way: SQLite in process (expRelationListRemovalSqliteTest), MySQL and PostgreSQL in a step of
 * its own of the database job (expRelationListRemovalDatabaseTest).
 *
 *  RL-1 related content that is published, in the trash, or published without a location keeps every version, for items
 *       with and without a version, when the item is removed, the draft of the host is discarded, and the host is
 *       deleted without the trash
 *  RL-2 content that went to the trash while it was related is still there after the relation was removed, and is
 *       restored from the trash with every version
 *  RL-3 an unfinished draft made in the list goes with its item in the same three cases
 *  RL-4 an unfinished draft that another version of the host relates to stays
 *  RL-5 an item marked as modified that names no version changes nothing of the related content on store and publish
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 2 ) . '/classes/migration/expMigrationRunnerEngineChecks.php';

trait expRelationListRemovalChecks
{
    use expMigrationRunnerEngineChecks;

    /** @var string[] the ways an item goes */
    private static $ways = array( 'item removed', 'draft discarded', 'host deleted' );

    /** @var eZUser|null */
    private $previousUser;

    /** After runnerBegin(), with the kernel schema and the clean data in the database. */
    protected function relationBegin()
    {
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14, eZUser::NO_SESSION_REGENERATE );
        $class = new ezpClass( 'Relation host', 'relation_host', '<title>' );
        $class->add( 'Title', 'title', 'ezstring' );
        $class->add( 'Related', 'related', 'ezobjectrelationlist' );
        $class->store();
    }

    protected function relationEnd()
    {
        if ( $this->previousUser instanceof eZUser )
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        $this->previousUser = null;
        $this->runnerEnd();
    }

    /** @return eZContentObject a host with one version, published or a draft */
    private function relationHost( $published )
    {
        $host = new ezpObject( 'relation_host', 2 );
        $host->title = 'Host';
        if ( $published )
            $host->publish();
        return self::freshObject( $host->object->attribute( 'id' ) );
    }

    /** @return int the id of a published folder with two versions, the second one current */
    private function relatedFolder()
    {
        $folder = new ezpObject( 'folder', 2 );
        $folder->name = 'Related';
        $id = (int)$folder->publish();
        $object = self::freshObject( $id );
        ezpObject::publishContentObject( $object, $object->createNewVersion() );
        $object = self::freshObject( $id );
        $this->assertSame( 2, (int)$object->attribute( 'current_version' ) );
        $this->assertSame( array( 1, 2 ), $this->storedVersions( $id ) );
        return $id;
    }

    private static function freshObject( $id )
    {
        eZContentObject::clearCache();
        return eZContentObject::fetch( (int)$id );
    }

    /** @return int[] the versions of an object in the database; none when the object is gone */
    private function storedVersions( $id )
    {
        $versions = array();
        foreach ( eZDB::instance()->arrayQuery( 'SELECT v.version FROM ezcontentobject o, ezcontentobject_version v WHERE v.contentobject_id = o.id AND o.id = ' . (int)$id . ' ORDER BY v.version' ) as $row )
            $versions[] = (int)$row['version'];
        return $versions;
    }

    /** @return eZContentObjectAttribute the relation list of a version, fresh from the database */
    private static function relationAttribute( $object, $version )
    {
        foreach ( self::freshObject( $object->attribute( 'id' ) )->version( $version )->contentObjectAttributes() as $attribute )
        {
            if ( $attribute->attribute( 'data_type_string' ) === 'ezobjectrelationlist' )
                return eZContentObjectAttribute::fetch( $attribute->attribute( 'id' ), $version );
        }
        return null;
    }

    /** Writes a stored list as another system does: the XML alone. */
    private static function storeRelationXML( $object, $version, $itemAttributes )
    {
        $attribute = self::relationAttribute( $object, $version );
        $db = eZDB::instance();
        $xml = '<?xml version="1.0" encoding="utf-8"?><related-objects><relation-list><relation-item ' . $itemAttributes . '/></relation-list></related-objects>';
        $db->query( "UPDATE ezcontentobject_attribute SET data_text = '" . $db->escapeString( $xml ) . "' WHERE id = " .
                    (int)$attribute->attribute( 'id' ) . ' AND version = ' . (int)$version );
        $attribute = self::relationAttribute( $object, $version );
        self::assertCount( 1, $attribute->content()['relation_list'] );
        return $attribute;
    }

    /** Lets the item of a host with one version go in one of the $ways. */
    private function letItemGo( $way, $host, $relatedID )
    {
        if ( $way === 'item removed' )
        {
            $attribute = self::relationAttribute( $host, 1 );
            $http = eZHTTPTool::instance();
            $http->setPostVariable( 'RelationTest_selection', array( $attribute->attribute( 'id' ) => array( (string)$relatedID ) ) );
            $attribute->dataType()->customObjectAttributeHTTPAction( $http, 'remove_objects', $attribute, array( 'base_name' => 'RelationTest' ) );
            unset( $_POST['RelationTest_selection'] );
            $this->assertSame( array(), self::relationAttribute( $host, 1 )->content()['relation_list'], "$way: the item is gone" );
            return;
        }
        if ( $way === 'draft discarded' )
            self::freshObject( $host->attribute( 'id' ) )->version( 1 )->removeThis();
        else
            eZContentObjectTreeNode::fetch( self::freshObject( $host->attribute( 'id' ) )->attribute( 'main_node_id' ) )->removeNodeFromTree( false );
        $this->assertSame( array(), $this->storedVersions( $host->attribute( 'id' ) ), "$way: the host is gone" );
    }

    /** RL-1 */
    protected function checkPublishedContentStays()
    {
        $items = array(
            'version, no location' => 'priority="1" contentobject-id="%d" contentobject-version="2" contentclass-id="1" contentclass-identifier="folder" contentobject-remote-id="abc"',
            'no version, no location' => 'priority="1" contentobject-id="%d" contentclass-id="1" contentclass-identifier="folder" contentobject-remote-id="abc"',
            'id and priority' => 'priority="1" contentobject-id="%d"',
            'version 0' => 'priority="1" contentobject-id="%d" contentobject-version="0"',
        );
        $failed = array();
        foreach ( array( 'published', 'in the trash', 'published without a location' ) as $state )
        {
            foreach ( $items as $form => $item )
            {
                foreach ( self::$ways as $way )
                {
                    $id = $this->relatedFolder();
                    if ( $state === 'in the trash' )
                        self::freshObject( $id )->removeThis();
                    else if ( $state === 'published without a location' )
                        eZDB::instance()->query( "DELETE FROM ezcontentobject_tree WHERE contentobject_id = $id" );
                    $host = $this->relationHost( $way === 'host deleted' );
                    self::storeRelationXML( $host, 1, sprintf( $item, $id ) );
                    $this->letItemGo( $way, $host, $id );
                    if ( $this->storedVersions( $id ) !== array( 1, 2 ) )
                        $failed[] = "$state / $form / $way";
                }
            }
        }
        $this->assertSame( array(), $failed, 'related content that lost a version' );
    }

    /** RL-2 */
    protected function checkTrashedContentIsRestored()
    {
        $id = $this->relatedFolder();
        $host = $this->relationHost( false );
        $attribute = self::relationAttribute( $host, 1 );
        $attribute->fromString( (string)$id );
        $attribute->store();
        $item = self::relationAttribute( $host, 1 )->content()['relation_list'][0];
        $this->assertGreaterThan( 0, (int)$item['node_id'] );

        self::freshObject( $id )->removeThis();
        $item = self::relationAttribute( $host, 1 )->content()['relation_list'][0];
        $this->assertSame( 0, (int)$item['node_id'], 'the trash takes the location out of the item' );
        $this->assertSame( 2, (int)$item['contentobject_version'], 'the version stays in it' );

        $this->letItemGo( 'item removed', $host, $id );
        $this->assertSame( array( 1, 2 ), $this->storedVersions( $id ) );

        expContentObjectActions::restoreFromTrash( self::freshObject( $id ), array( 2 ) );
        $object = self::freshObject( $id );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, (int)$object->attribute( 'status' ) );
        $this->assertGreaterThan( 0, (int)$object->attribute( 'main_node_id' ) );
        $this->assertSame( array( 1, 2 ), $this->storedVersions( $id ) );
    }

    /** Makes a draft in the list of version 1 of the host, as "Create new object" does. @return int its id */
    private function draftInList( $host )
    {
        $attribute = self::relationAttribute( $host, 1 );
        $content = $attribute->content();
        $item = $attribute->dataType()->createInstance( eZContentClass::fetchByIdentifier( 'folder' ), 1, $attribute );
        $content['relation_list'][] = $item;
        $attribute->setContent( $content );
        $attribute->store();
        $id = (int)$item['contentobject_id'];
        $this->assertSame( array( 1 ), $this->storedVersions( $id ) );
        return $id;
    }

    /** RL-3 */
    protected function checkUnfinishedDraftGoes()
    {
        foreach ( self::$ways as $way )
        {
            $host = $this->relationHost( $way === 'host deleted' );
            $id = $this->draftInList( $host );
            $this->letItemGo( $way, $host, $id );
            $this->assertSame( array(), $this->storedVersions( $id ), "$way: the unfinished draft goes too" );
        }
    }

    /** RL-4 */
    protected function checkSharedDraftStays()
    {
        $host = $this->relationHost( true );
        $id = $this->draftInList( $host );
        $second = (int)self::freshObject( $host->attribute( 'id' ) )->createNewVersion()->attribute( 'version' );
        $this->assertSame( 2, $second );
        $this->assertCount( 1, self::relationAttribute( $host, 2 )->content()['relation_list'] );
        self::storeRelationXML( $host, 1, 'priority="1" contentobject-id="' . $id . '"' );

        self::freshObject( $host->attribute( 'id' ) )->version( 2 )->removeThis();
        $this->assertSame( array( 1 ), $this->storedVersions( $host->attribute( 'id' ) ) );
        $this->assertSame( array( 1 ), $this->storedVersions( $id ), 'version 1 of the host still relates to it' );
    }

    /** RL-5 */
    protected function checkModifiedItemWithoutVersion()
    {
        $id = $this->relatedFolder();
        $host = $this->relationHost( true );
        $attribute = self::storeRelationXML( $host, 1, 'priority="1" contentobject-id="' . $id . '" is-modified="1"' );

        $content = $attribute->content();
        $content['temp'][$id] = array( 'object' => self::freshObject( $id ), 'attributes' => array(), 'attribute-input-map' => array() );
        $attribute->setContent( $content );
        $attribute->store();
        $this->assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int)self::freshObject( $id )->version( 2 )->attribute( 'status' ), 'stored' );

        $attribute = self::relationAttribute( $host, 1 );
        $this->assertNotEmpty( $attribute->content()['relation_list'][0]['is_modified'] );
        $attribute->dataType()->onPublish( $attribute, self::freshObject( $host->attribute( 'id' ) ), array() );
        $object = self::freshObject( $id );
        $this->assertSame( 2, (int)$object->attribute( 'current_version' ), 'published' );
        $this->assertSame( eZContentObjectVersion::STATUS_PUBLISHED, (int)$object->version( 2 )->attribute( 'status' ) );
    }
}
