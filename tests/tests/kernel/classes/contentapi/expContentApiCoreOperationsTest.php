<?php
/**
 * The core contract (share/api/exponential-core.openapi.json) carries the operations of the kernel's feature sets as
 * optional operations (API gap G1 of the Exponential App): the editor and administration operations of apps (drafts,
 * versions, publish, approvals, notifications, users, cache, health, access ...) are generated into every client. Each
 * names its set and the 404 of a site that has not switched it on; the operations answer OperationProblem, and the
 * core Problem is the one of the content API. No database.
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
        $operations = self::operations( expContentApiOpenApi::core()->document() );
        foreach ( array( 'accessCapabilities', 'accessCheck', 'accountMe', 'editorialDraftsCreate', 'editorialDraftsPublish',
                         'editorialDraftsDiscard', 'editorialVersions', 'editorialDiff', 'editorialInbox', 'editorialApprovalApprove',
                         'editorialApprovalReject', 'notificationsList', 'notificationsUnreadCount', 'notificationsMarkRead',
                         'usersList', 'usersGet', 'cacheStatus', 'cachePurge', 'healthStatus', 'mediaUploadSign',
                         'mediaUploadCommit', 'objectsTrash', 'objectsTrashRestore', 'analyticsPublishing' ) as $id )
        {
            $this->assertArrayHasKey( $id, $operations, $id );
            $this->assertArrayHasKey( 'x-exponential-feature-set', $operations[$id], $id );
            $this->assertStringContainsString( 'answers 404', $operations[$id]['description'], $id );
        }
        // the core operations of the content API stay as they were: no feature set
        $this->assertArrayNotHasKey( 'x-exponential-feature-set', $operations['resolvePath'] );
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
}
