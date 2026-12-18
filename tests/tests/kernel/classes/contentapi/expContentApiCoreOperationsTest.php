<?php
/**
 * The contracts the clients are generated from (API gap G1 of the Exponential App): the core document
 * (share/api/exponential-core.openapi.json) carries the operations of the feature sets an app edits with (drafts,
 * publish, versions, approvals, uploads, access), the extended document (exponential-extended.openapi.json) every other
 * set besides (notifications, users, cache, health ...), with the same schemas. Each operation names its set and the
 * 404 of a site that has not switched it on; the operations answer OperationProblem, and the core Problem is the one of
 * the content API. Both committed documents are current. No database.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/contentapi/expContentApiCoreOperationsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expContentApiCoreOperationsTest extends PHPUnit\Framework\TestCase
{
    private static function operations( array $document )
    {
        $result = array();
        foreach ( $document['paths'] as $path => $item )
            foreach ( $item as $method => $operation )
                if ( is_array( $operation ) && isset( $operation['operationId'] ) )
                    $result[$operation['operationId']] = $operation + array( 'path' => $path, 'method' => $method );
        return $result;
    }

    public function testTheAppOperationsAreInTheCoreContract()
    {
        $core = self::operations( expContentApiOpenApi::core()->document() );
        $extended = self::operations( expContentApiOpenApi::extended()->document() );
        $coreIds = array( 'accessCapabilities', 'accessCheck', 'editorialDraftsCreate', 'editorialDraftsUpdate', 'editorialDraftsPublish', 'editorialDraftsDiscard',
                          'editorialVersions', 'editorialDiff', 'editorialInbox', 'editorialApprovalApprove', 'editorialApprovalReject',
                          'mediaUploadSign', 'mediaUploadCommit' );
        $extendedIds = array( 'accountMe', 'notificationsList', 'notificationsUnreadCount', 'notificationsMarkRead', 'usersList', 'usersGet',
                              'cacheStatus', 'cachePurge', 'healthStatus', 'objectsTrash', 'objectsTrashRestore', 'analyticsPublishing' );
        foreach ( $extendedIds as $id )
            $this->assertArrayNotHasKey( $id, $core, $id . ' is in the extended document only' );
        foreach ( $core as $id => $operation )
            $this->assertArrayHasKey( $id, $extended, $id . ': the extended document is a superset of the core' );
        $operations = $extended;
        foreach ( array_merge( $coreIds, $extendedIds ) as $id )
        {
            $this->assertArrayHasKey( $id, $operations, $id );
            $this->assertArrayHasKey( 'x-exponential-feature-set', $operations[$id], $id );
            $this->assertStringContainsString( 'answers 404', $operations[$id]['description'], $id );
        }
        // the core operations of the content API stay as they were: no feature set
        $this->assertArrayNotHasKey( 'x-exponential-feature-set', $operations['resolvePath'] );
        foreach ( $coreIds as $id )
            $this->assertArrayHasKey( $id, $core, $id );
    }

    public function testTheCommittedDocumentsAreCurrent()
    {
        $root = dirname( __DIR__, 5 ) . '/share/api/';
        $this->assertSame( expContentApiOpenApi::extended()->json(), file_get_contents( $root . 'exponential-extended.openapi.json' ),
                           'run ./console exp:api:openapi:export --extended --output=share/api/exponential-extended.openapi.json' );
        // about 255 KB with the editorial, media and access sets; a limit that makes growth a decision
        $this->assertLessThan( 393216, filesize( $root . 'exponential-core.openapi.json' ), 'the core document stays small enough for small platforms (384 KB)' );
        $this->assertStringNotContainsString( '"allOf"', file_get_contents( $root . 'exponential-extended.openapi.json' ) );
    }

    public function testOperationsAnswerOperationProblemAndTheCoreProblemIsUnchanged()
    {
        $document = expContentApiOpenApi::core()->document();
        $plain = ( new expContentApiOpenApi( new expGraphQLClassCatalogue( array() ), new expGraphQLNaming() ) )->document();
        $this->assertSame( $plain['components']['schemas']['Problem'], $document['components']['schemas']['Problem'] );
        $this->assertArrayHasKey( 'OperationProblem', $document['components']['schemas'] );
        $publish = self::operations( $document )['editorialDraftsPublish'];
        foreach ( $publish['responses'] as $status => $response )
            if ( isset( $response['content']['application/problem+json'] ) )
                $this->assertSame( '#/components/schemas/OperationProblem', $response['content']['application/problem+json']['schema']['$ref'], (string)$status );
    }

    public function testTheDraftWritesTakeIfMatchAndThePublishAnExpectedVersion()
    {
        foreach ( array( expContentApiOpenApi::core()->document(), expContentApiOpenApi::extended()->document() ) as $document )
        {
            $operations = self::operations( $document );
            $this->assertSame( 'If-Match', $document['components']['parameters']['IfMatch']['name'] );
            $update = $operations['editorialDraftsUpdate'];
            $this->assertSame( array( 'patch', '/editorial/objects/{objectId}/versions/{version}' ), array( $update['method'], $update['path'] ) );
            $this->assertContains( array( '$ref' => '#/components/parameters/IfMatch' ), $update['parameters'] );
            $this->assertSame( '#/components/schemas/EditorialField', $update['requestBody']['content']['application/json']['schema']['properties']['fields']['items']['$ref'],
                               'the field encoding of editorialContentCreate' );
            $this->assertSame( array( 'fields' ), $update['requestBody']['content']['application/json']['schema']['required'] );
            foreach ( array( '400', '403', '404', '409', '412', '422' ) as $status )
                $this->assertArrayHasKey( $status, $update['responses'], $status );
            $this->assertArrayHasKey( 'ETag', $update['responses']['200']['headers'] );
            $publish = $operations['editorialDraftsPublish'];
            $this->assertContains( array( '$ref' => '#/components/parameters/IfMatch' ), $publish['parameters'] );
            $this->assertSame( 'integer', $publish['requestBody']['content']['application/json']['schema']['properties']['expectedVersion']['type'] );
            $this->assertStringContainsString( 'conflict', $publish['responses']['409']['content']['application/problem+json']['schema']['description'] );
            $this->assertArrayHasKey( '412', $publish['responses'] );
            $this->assertArrayHasKey( 'ETag', $operations['editorialVersion']['responses']['200']['headers'] );
            $this->assertArrayHasKey( 'currentVersion', $document['components']['schemas']['OperationProblem']['properties'] );
            $this->assertContains( 'precondition_failed', $document['components']['schemas']['OperationProblem']['properties']['code']['enum'] );
        }
    }

    public function testTheAnswersOfTheAccessSetAreInBothContracts()
    {
        foreach ( array( 'core' => expContentApiOpenApi::core()->document(), 'extended' => expContentApiOpenApi::extended()->document() ) as $name => $document )
        {
            $operations = self::operations( $document );
            $schemas = $document['components']['schemas'];
            $this->assertSame( '#/components/schemas/AccessCapabilities', $operations['accessCapabilities']['responses']['200']['content']['application/json']['schema']['$ref'], $name );
            $this->assertSame( '#/components/schemas/AccessChecks', $operations['accessCheck']['responses']['200']['content']['application/json']['schema']['$ref'], $name );
            $this->assertSame( array( 'signedIn', 'nodes' ), $schemas['AccessCapabilities']['required'], $name );
            $this->assertSame( '#/components/schemas/AccessNode', $schemas['AccessCapabilities']['properties']['nodes']['items']['$ref'], $name );
            $this->assertSame( array( 'nodeId', 'read', 'edit', 'remove', 'hide', 'move', 'addLocation', 'removeLocation', 'create', 'createClasses',
                                      'editLanguages', 'createLanguages', 'diff' ), $schemas['AccessNode']['required'], $name );
            $this->assertSame( '#/components/schemas/AccessResult', $schemas['AccessChecks']['properties']['items']['items']['$ref'], $name );
            $this->assertSame( array( 'yes', 'limited', 'no' ), $schemas['AccessResult']['properties']['access']['enum'], $name );
            foreach ( array( 'AccessCapabilities', 'AccessNode', 'AccessChecks', 'AccessResult' ) as $schema )
                $this->assertFalse( $schemas[$schema]['additionalProperties'], "$name: $schema" );
        }
    }

    public function testTheContractsDoNotDependOnWhatIsInstalled()
    {
        $kernel = expApiOperationCatalogue::kernelProviderList();
        $this->assertContains( 'expApiEditorialOperations', $kernel );
        $this->assertNotContains( 'xrowMetaDataApiOperations', $kernel, 'a provider an extension adds is not in the kernel contract' );
        $this->assertFalse( ( new expApiTronOperations() )->inKernelContract() );
        $sets = array_keys( expApiOperationCatalogue::kernelReference()->sets() );
        $this->assertNotContains( 'tron', $sets, 'tron needs its extension' );
        $this->assertNotContains( 'meta', $sets );
        $this->assertContains( 'editorial', $sets );
    }
}
