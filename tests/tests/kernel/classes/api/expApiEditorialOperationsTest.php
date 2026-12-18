<?php
/**
 * The set editorial (expApiEditorialOperations, doc/eng-us/headless/versions-and-editorial.md) without a database: the
 * set is valid, internal and off by default, with the policy of each operation; the difference of two versions hides
 * user and password fields; an inbox row is answered without the item object; the operations that change content as
 * the GraphQL mutations do (names, paths, scopes, policies, the errors of the writer as problems, the pure helpers).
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
        $this->assertSame( array( 'content', 'edit' ), $policies['editorial.drafts.update'] );
        $this->assertCount( 26, $policies );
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
        $this->assertSame( '6', ( new expApiEditorialOperations() )->version() );
        $this->assertContains( 'categories', $schemas['EditorialForm']['required'] );
        $categories = expApiEditorialOperations::formCategories();
        $this->assertSame( (string)eZINI::instance( 'content.ini' )->variable( 'ClassAttributeSettings', 'DefaultCategory' ), $categories['default'] );
        $this->assertContains( $categories['default'], array_column( $categories['names'], 'identifier' ) );
    }

    public function testTheContentOperations()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiEditorialOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $expected = array(
            'editorial.content.create' => array( 'editorialContentCreate', 'POST', '/editorial/content', 'edit', array( 'content', 'create' ) ),
            'editorial.translation.add' => array( 'editorialTranslationAdd', 'POST', '/editorial/objects/{objectId}/translations/{language}', 'edit', array( 'content', 'edit' ) ),
            'editorial.translation.remove' => array( 'editorialTranslationRemove', 'DELETE', '/editorial/objects/{objectId}/translations/{language}', 'edit', array( 'content', 'edit' ) ),
            'editorial.location.add' => array( 'editorialLocationAdd', 'POST', '/editorial/objects/{objectId}/locations', 'edit', array( 'content', 'edit' ) ),
            'editorial.location.move' => array( 'editorialLocationMove', 'POST', '/editorial/locations/{nodeId}/move', 'edit', array( 'content', 'edit' ) ),
            'editorial.location.hide' => array( 'editorialLocationHide', 'POST', '/editorial/locations/{nodeId}/hide', 'edit', array( 'content', 'hide' ) ),
            'editorial.location.reveal' => array( 'editorialLocationReveal', 'POST', '/editorial/locations/{nodeId}/reveal', 'edit', array( 'content', 'hide' ) ),
            'editorial.location.remove' => array( 'editorialLocationRemove', 'DELETE', '/editorial/locations/{nodeId}', 'edit', array( 'content', 'remove' ) ),
            'editorial.myDrafts' => array( 'editorialMyDrafts', 'GET', '/editorial/my-drafts', 'read', 'user' ),
            'editorial.previewToken' => array( 'editorialPreviewToken', 'POST', '/editorial/objects/{objectId}/versions/{version}/preview-token', 'edit', 'user' ),
            'editorial.capabilities' => array( 'editorialCapabilities', 'GET', '/editorial/capabilities', 'read', 'user' ),
        );
        foreach ( $expected as $id => $want )
        {
            $operation = $catalogue->operation( $id );
            $this->assertNotNull( $operation, $id );
            $this->assertSame( $want, array( $operation['name'], $operation['method'], $operation['path'], $operation['scope'], $operation['policy'] ), $id );
            $this->assertSame( $want[1] === 'GET' ? 'query' : 'mutation', $operation['kind'], $id );
            $this->assertTrue( $operation['internal'], $id );
        }
        $create = $catalogue->operation( 'editorial.content.create' );
        $this->assertSame( array( 'parentNodeId', 'classIdentifier', 'fields' ), $create['input']['required'] );
        $this->assertFalse( $create['input']['properties']['publish']['default'], 'a draft unless asked' );
        $this->assertSame( expApiOperationCatalogue::REF . 'EditorialField', $create['input']['properties']['fields']['items']['$ref'] );
        $this->assertTrue( $catalogue->operation( 'editorial.translation.add' )['input']['properties']['publish']['default'], 'as translateContent' );
        $this->assertTrue( $catalogue->operation( 'editorial.location.remove' )['input']['properties']['moveToTrash']['default'], 'to the trash by default' );
        $this->assertSame( array( 'last_language', 'main_language' ), $catalogue->operation( 'editorial.translation.remove' )['problems'][409] );
        // 400, 403 and 404 of the writer are the shared answers of every operation
        $this->assertSame( array(), $catalogue->operation( 'editorial.content.create' )['problems'] );
    }

    public function testTheDraftWritesAndThePublishPreconditions()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiEditorialOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $update = $catalogue->operation( 'editorial.drafts.update' );
        $this->assertSame( array( 'editorialDraftsUpdate', 'PATCH', '/editorial/objects/{objectId}/versions/{version}', 'edit', 'mutation' ),
                           array( $update['name'], $update['method'], $update['path'], $update['scope'], $update['kind'] ) );
        $this->assertSame( array( 'objectId', 'version', 'fields' ), $update['input']['required'] );
        $this->assertSame( 1, $update['input']['properties']['fields']['minItems'] );
        $this->assertSame( expApiOperationCatalogue::REF . 'EditorialField', $update['input']['properties']['fields']['items']['$ref'] );
        $this->assertSame( expApiOperationCatalogue::REF . 'EditorialVersion', $update['output']['$ref'] );
        $this->assertSame( array( 400 => array( 'bad_request' ), 403 => array( 'forbidden' ), 404 => array( 'not_found' ), 409 => array( 'not_a_draft' ),
                                  412 => array( 'precondition_failed' ), 422 => array( 'invalid' ) ), $update['problems'] );
        $this->assertTrue( $update['conditional'] );
        $publish = $catalogue->operation( 'editorial.drafts.publish' );
        $this->assertSame( array( 'type' => 'integer', 'minimum' => 1 ), array_intersect_key( $publish['input']['properties']['expectedVersion'], array( 'type' => 1, 'minimum' => 1 ) ) );
        $this->assertSame( array( 'objectId', 'version' ), $publish['input']['required'], 'expectedVersion stays optional' );
        $this->assertFalse( $catalogue->operation( 'editorial.drafts.discard' )['conditional'] );
        $this->assertSame( array( 412, 'precondition_failed' ), array( ( new expApiProblem( 412, 'x' ) )->status, ( new expApiProblem( 412, 'x' ) )->problemCode ) );
    }

    public function testTheETagOfAVersionAndIfMatch()
    {
        $values = array( array( '1', 'eng-GB', '0', '0', 'Name', '0', 'name' ) );
        $tag = expApiEditorialOperations::tagOf( 57, 2, 0, 1796000000, $values );
        $this->assertMatchesRegularExpression( '/^"[0-9a-f]{32}"$/', $tag );
        $this->assertSame( $tag, expApiEditorialOperations::tagOf( '57', '2', '0', '1796000000', $values ), 'the same version, the same ETag' );
        $this->assertNotSame( $tag, expApiEditorialOperations::tagOf( 57, 2, 0, 1796000001, $values ), 'a later change' );
        $this->assertNotSame( $tag, expApiEditorialOperations::tagOf( 57, 2, 1, 1796000000, $values ), 'published since' );
        $this->assertNotSame( $tag, expApiEditorialOperations::tagOf( 57, 2, 0, 1796000000, array( array( '1', 'eng-GB', '0', '0', 'Other', '0', 'other' ) ) ),
                              'another value in the same second' );
        $this->assertTrue( expApiEditorialOperations::ifMatchHolds( null, $tag ), 'no If-Match: not checked' );
        $this->assertTrue( expApiEditorialOperations::ifMatchHolds( '', $tag ) );
        $this->assertTrue( expApiEditorialOperations::ifMatchHolds( '*', $tag ) );
        $this->assertTrue( expApiEditorialOperations::ifMatchHolds( $tag, $tag ) );
        $this->assertTrue( expApiEditorialOperations::ifMatchHolds( '"aaaa", ' . $tag, $tag ), 'one of a list' );
        $this->assertFalse( expApiEditorialOperations::ifMatchHolds( '"aaaa"', $tag ) );
        $this->assertFalse( expApiEditorialOperations::ifMatchHolds( 'W/' . $tag, $tag ), 'If-Match compares strong' );
        $this->assertNull( expApiEditorialOperations::publishConflict( 3, 3 ) );
        $this->assertStringContainsString( 'Version 4 is published now, not 3', (string)expApiEditorialOperations::publishConflict( 4, 3 ) );
    }

    public function testTheSchemasFollowTheGraphqlTypes()
    {
        $schemas = ( new expApiEditorialOperations() )->schemas();
        $this->assertSame( array( expGraphQLWriter::PUBLISHED, expGraphQLWriter::DRAFT, expGraphQLWriter::PENDING, expGraphQLWriter::CANCELLED, expGraphQLWriter::DONE,
                                  expGraphQLWriter::TRASHED, expGraphQLWriter::DELETED ), $schemas['EditorialContentResult']['properties']['status']['enum'] );
        $this->assertSame( array( 'status', 'contentId', 'nodeId', 'version' ), $schemas['EditorialContentResult']['required'] );
        $this->assertSame( array( 'RAW', 'TEXT', 'HTML' ), $schemas['EditorialField']['properties']['format']['enum'] );
        $this->assertSame( array( 'identifier' ), $schemas['EditorialField']['required'] );
        // a draft of my-drafts is a version with its language, name and class
        $this->assertSame( array_merge( $schemas['EditorialVersion']['required'], array( 'language', 'name', 'classIdentifier' ) ), $schemas['EditorialMyDraft']['required'] );
        foreach ( $schemas['EditorialVersion']['properties'] as $name => $schema )
            $this->assertSame( $schema, $schemas['EditorialMyDraft']['properties'][$name], $name );
        $this->assertSame( array( 'token', 'expires', 'contentId', 'version', 'language' ), $schemas['EditorialPreviewToken']['required'] );
        $this->assertSame( array( 'mutationsEnabled', 'draftEditing', 'editLocks', 'maxUploadSize', 'languages' ), $schemas['EditorialCapabilities']['required'] );
    }

    public function testWriterErrorsBecomeProblems()
    {
        $cases = array( expGraphQLError::FORBIDDEN => array( 403, 'forbidden' ), expGraphQLError::NOT_FOUND => array( 404, 'not_found' ),
                        expGraphQLError::BAD_USER_INPUT => array( 400, 'bad_request' ), expGraphQLError::CONFLICT => array( 409, 'conflict' ),
                        expGraphQLError::VALIDATION => array( 422, 'invalid' ), expGraphQLError::INTERNAL => array( 500, 'internal' ) );
        foreach ( $cases as $code => $want )
        {
            $problem = expApiEditorialOperations::problemOf( new expGraphQLError( 'Message ' . $code, $code ) );
            $this->assertSame( $want, array( $problem->status, $problem->problemCode ), $code );
            $this->assertSame( 'Message ' . $code, $problem->getMessage() );
            $this->assertSame( $code, $problem->graphqlCode(), 'GraphQL callers keep the code of the mutation' );
        }
    }

    public function testTheResultOfAChange()
    {
        $this->assertSame( array( 'status' => 'PUBLISHED', 'contentId' => 57, 'nodeId' => 59, 'version' => 1 ),
                           expApiEditorialOperations::mutationResult( array( 'status' => 'PUBLISHED', 'contentId' => '57', 'nodeId' => 59, 'version' => 1, 'content' => new stdClass() ) ) );
        $this->assertSame( array( 'status' => 'DRAFT', 'contentId' => 57, 'nodeId' => null, 'version' => 2 ),
                           expApiEditorialOperations::mutationResult( array( 'status' => 'DRAFT', 'contentId' => 57, 'nodeId' => null, 'version' => 2 ) ) );
        $this->assertSame( array( 'status' => 'DONE', 'contentId' => null, 'nodeId' => null, 'version' => null ), expApiEditorialOperations::mutationResult( array() ) );
    }

    public function testWhichTranslationMayBeRemoved()
    {
        $languages = array( 'eng-GB', 'ger-DE', 'fre-FR' );
        $this->assertNull( expApiEditorialOperations::translationRemovalRefusal( 'ger-DE', $languages, 'eng-GB' ) );
        $this->assertSame( 'main_language', expApiEditorialOperations::translationRemovalRefusal( 'eng-GB', $languages, 'eng-GB' ) );
        $this->assertSame( 'not_found', expApiEditorialOperations::translationRemovalRefusal( 'nor-NO', $languages, 'eng-GB' ) );
        $this->assertSame( 'last_language', expApiEditorialOperations::translationRemovalRefusal( 'eng-GB', array( 'eng-GB' ), 'eng-GB' ) );
    }

    public function testThePageOfMyDrafts()
    {
        $draft = function ( $objectId, $version, $modified ) {
            return array( 'objectId' => $objectId, 'version' => $version, 'modified' => gmdate( 'Y-m-d\TH:i:s\Z', $modified ) );
        };
        $page = expApiEditorialOperations::draftPage( array( $draft( 10, 2, 1796000000 ), $draft( 11, 3, 1796000600 ), $draft( 12, 1, 1796000600 ), $draft( 13, 4, 1795000000 ) ), 1, 2 );
        $this->assertSame( 4, $page['total'] );
        $this->assertSame( 1, $page['offset'] );
        $this->assertSame( 2, $page['limit'] );
        $this->assertSame( array( 11, 10 ), array_column( $page['items'], 'objectId' ), 'newest change first, then the higher object id' );
        $this->assertSame( array(), expApiEditorialOperations::draftPage( array(), 0, 20 )['items'] );
    }

    public function testTheGraphqlFieldsOfTheContentOperations()
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        $catalogue = new expApiOperationCatalogue( array( new expApiEditorialOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $extension = new expApiOperationGraphQLExtension( $catalogue, array( null, false ) );
        $schema = ( new expGraphQLSchemaBuilder( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming(), array( $extension ) ) )->schema();
        $schema->assertValid();
        $mutation = $schema->getMutationType();
        if ( $mutation === null )
            $this->markTestSkipped( 'mutations are switched off in this siteaccess' );
        $create = $mutation->getField( 'editorialContentCreate' );
        $args = array();
        foreach ( $create->args as $arg )
            $args[$arg->name] = (string)$arg->getType();
        $this->assertSame( 'Int!', $args['parentNodeId'] );
        $this->assertSame( '[EditorialFieldInput!]!', $args['fields'] );
        $this->assertSame( 'EditorialContentResult!', (string)$create->getType() );
        foreach ( array( 'editorialTranslationAdd', 'editorialTranslationRemove', 'editorialLocationAdd', 'editorialLocationMove', 'editorialLocationHide',
                         'editorialLocationReveal', 'editorialLocationRemove', 'editorialPreviewToken', 'editorialDraftsUpdate' ) as $name )
            $this->assertNotNull( $mutation->getField( $name ), $name );
        $this->assertSame( 'EditorialCapabilities!', (string)$schema->getQueryType()->getField( 'editorialCapabilities' )->getType() );
    }
}


?>
