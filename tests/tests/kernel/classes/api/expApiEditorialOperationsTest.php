<?php
/**
 * The set editorial (expApiEditorialOperations, doc/eng-us/headless/versions-and-editorial.md) without a database: the
 * set is valid, internal and off by default, with the policy of each operation; the difference of two versions hides
 * user and password fields; an inbox row is answered without the item object.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiEditorialOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'editorial', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiEditorialOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiEditorialOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $policies = array();
        foreach ( $catalogue->operations() as $id => $operation )
        {
            $this->assertTrue( $operation['internal'], $id );
            $policies[$id] = $operation['policy'];
        }
        $this->assertSame( array( 'content', 'versionread' ), $policies['editorial.versions'] );
        $this->assertSame( array( 'content', 'diff' ), $policies['editorial.diff'] );
        $this->assertSame( array( 'content', 'edit' ), $policies['editorial.drafts.create'] );
        $this->assertSame( 'user', $policies['editorial.inbox'] );
        $this->assertSame( 'user', $policies['editorial.approval.approve'] );
        $this->assertSame( array( 'content', 'edit' ), $policies['editorial.schedule.set'] );
        $this->assertSame( array( 'content', 'edit' ), $policies['editorial.drafts.publish'] );
        $this->assertSame( array( 'content', 'versionread' ), $policies['editorial.editing'] );
        $this->assertSame( array( 'content', 'edit' ), $policies['editorial.drafts.form'] );
        $this->assertCount( 14, $policies );
        $this->assertSame( 'editorialScheduleSet', $catalogue->operation( 'editorial.schedule.set' )['name'] );
        $this->assertSame( 'editorialApprovalApprove', $catalogue->operation( 'editorial.approval.approve' )['name'] );
        $form = $catalogue->operation( 'editorial.drafts.form' );
        $this->assertSame( 'editorialDraftsForm', $form['name'] );
        $this->assertNotSame( 'mutation', isset( $form['kind'] ) ? $form['kind'] : 'query', 'a read: the form posts to content/edit' );
    }

    public function testTheEventKinds()
    {
        $provider = new expApiEditorialOperations();
        $this->assertInstanceOf( 'expApiOperationEventProvider', $provider );
        $kinds = $provider->eventKinds();
        $this->assertSame( array( 'version.created', 'version.scheduled', 'approval.requested', 'approval.decided', 'content.lock.acquired', 'content.lock.released' ),
                           array_keys( $kinds ) );
        foreach ( $kinds as $kind => $definition )
        {
            $this->assertTrue( $definition['object'], "$kind is bound to the object" );
            $this->assertSame( array( 'content', 'versionread' ), $definition['policy'], $kind );
            foreach ( $definition['fields'] as $type )
                $this->assertContains( $type, array( 'int', 'string', 'bool' ), $kind );
        }
        // noting where the set is not served is a no-op, never an error
        $this->assertFalse( expApiEditorialEvents::note( 'version.created', array( 'version' => 2 ), 0 ) );
    }

    public function testTimestampsAndEditing()
    {
        $this->assertSame( 1796000000, expApiEditorialOperations::timestamp( gmdate( 'Y-m-d\TH:i:s\Z', 1796000000 ) ) );
        $this->assertSame( 1796000000, expApiEditorialOperations::timestamp( gmdate( 'Y-m-d\TH:i:s', 1796000000 + 7200 ) . '+02:00' ) );
        $this->assertNull( expApiEditorialOperations::timestamp( 'tomorrow' ) );
        $this->assertNull( expApiEditorialOperations::timestamp( '2026-12-05' ), 'a date-time, not a date' );
        $now = 1796000000;
        $items = expApiEditorialOperations::editingItems( array(
            array( 'version' => 3, 'language' => 'eng-US', 'creatorId' => 14, 'modified' => $now - 120 ),
            array( 'version' => 4, 'language' => 'ger-DE', 'creatorId' => 10, 'modified' => $now - 60 ),
            array( 'version' => 2, 'language' => 'eng-US', 'creatorId' => 10, 'modified' => $now - 7200 ),
        ), 14, $now, 60 );
        $this->assertSame( array( 4, 3 ), array_column( $items, 'version' ), 'newest first, an old draft left out' );
        $this->assertSame( array( false, true ), array_column( $items, 'mine' ) );
    }

    public function testTheDifferenceHidesSecrets()
    {
        $d = expApiEditorialOperations::difference(
            array( 'title' => array( 'ezstring', 'Old' ), 'login' => array( 'ezuser', 'admin|a@b|hash' ), 'gone' => array( 'eztext', 'x' ) ),
            array( 'title' => array( 'ezstring', 'New' ), 'login' => array( 'ezuser', 'admin|c@d|hash' ), 'intro' => array( 'eztext', 'y' ) ) );
        $this->assertSame( 3, $d['changed'] );
        $byId = array_column( $d['fields'], null, 'identifier' );
        $this->assertSame( array( 'identifier' => 'title', 'datatype' => 'ezstring', 'from' => 'Old', 'to' => 'New', 'changed' => true ), $byId['title'] );
        $this->assertSame( array( 'identifier' => 'login', 'datatype' => 'ezuser', 'from' => null, 'to' => null, 'changed' => false ), $byId['login'] );
        $this->assertNull( $byId['gone']['to'] );
        $this->assertNull( $byId['intro']['from'] );
    }

    public function testAnInboxRow()
    {
        $row = array( 'id' => 7, 'item' => new stdClass(), 'type' => 'ezapprove', 'type_name' => 'Approval', 'state' => 'waiting', 'is_creator' => false,
                      'is_approver' => true, 'created' => 1796400000, 'modified' => 1796400060, 'unread_messages' => 1, 'is_unread' => true, 'group_id' => 3,
                      'group_title' => 'Inbox', 'title' => 'Article "News"', 'object_id' => 57, 'version' => 4, 'author_id' => 14, 'author_name' => 'A',
                      'message_count' => 2, 'last_message' => false, 'url' => 'collaboration/item/full/7' );
        $item = expApiEditorialOperations::inboxItem( $row );
        $this->assertSame( array( 'id', 'type', 'typeName', 'state', 'title', 'objectId', 'version', 'authorId', 'isCreator', 'isApprover', 'unread',
                                  'unreadMessages', 'messageCount', 'groupId', 'created', 'modified' ), array_keys( $item ) );
        $this->assertSame( gmdate( 'Y-m-d\TH:i:s\Z', 1796400000 ), $item['created'] );
        $this->assertTrue( $item['isApprover'] );
    }

    public function testAFieldGraphqlIniHidesIsNoDifference()
    {
        $d = expApiEditorialOperations::difference( array( 'recipient' => array( 'ezemail', null, true ) ), array( 'recipient' => array( 'ezemail', null, true ) ) );
        $this->assertSame( 0, $d['changed'] );
        $this->assertNull( $d['fields'][0]['from'] );
    }

    public function testTheFormAnswersSettingsStateAndAdditionalTemplates()
    {
        $this->assertTrue( interface_exists( 'expApiFormFieldState' ) );
        $this->assertTrue( in_array( 'expApiFormFieldState', class_implements( 'eZImageType' ), true ) );
        $schemas = ( new expApiEditorialOperations() )->schemas();
        foreach ( array( 'settings', 'state' ) as $key )
            $this->assertContains( $key, $schemas['EditorialFormField']['required'], $key );
        $this->assertContains( 'additionalTemplates', $schemas['EditorialForm']['required'] );
        $this->assertSame( array( 'object', 'null' ), $schemas['EditorialFormField']['properties']['state']['type'] );
        $settings = expApiEditorialOperations::classSettings( null );
        $this->assertSame( 0, $settings['dataInt1'] );
        $this->assertSame( '', $settings['dataText5'] );
        $this->assertCount( 13, $settings );
    }

    public function testTheFormAnswersThePageAroundTheFields()
    {
        $schemas = ( new expApiEditorialOperations() )->schemas();
        $this->assertContains( 'page', $schemas['EditorialForm']['required'] );
        $this->assertSame( expApiOperationCatalogue::REF . 'EditorialFormPage', $schemas['EditorialForm']['properties']['page']['$ref'] );
        $page = $schemas['EditorialFormPage'];
        $this->assertSame( array( 'locked', 'blocks', 'stylesheetFiles', 'scriptFiles', 'stylesheets', 'scripts' ), $page['required'] );
        $this->assertSame( array( 'template', 'html' ), $page['properties']['blocks']['items']['required'] );
        foreach ( array( 'stylesheetFiles', 'scriptFiles', 'stylesheets', 'scripts' ) as $key )
            $this->assertSame( array( 'type' => 'string' ), $page['properties'][$key]['items'], $key );
        $this->assertTrue( method_exists( 'expApiEditorialOperations', 'formPage' ) );
        $this->assertSame( '5', ( new expApiEditorialOperations() )->version() );
        $this->assertContains( 'categories', $schemas['EditorialForm']['required'] );
        $categories = expApiEditorialOperations::formCategories();
        $this->assertSame( (string)eZINI::instance( 'content.ini' )->variable( 'ClassAttributeSettings', 'DefaultCategory' ), $categories['default'] );
        $this->assertContains( $categories['default'], array_column( $categories['names'], 'identifier' ) );
    }
}


?>
