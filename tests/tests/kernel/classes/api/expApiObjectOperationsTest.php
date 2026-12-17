<?php
/**
 * The set objects (expApiObjectOperations, doc/eng-us/headless/objects.md) without a database: the set is valid and off
 * by default with its policies (relations and states public, sections section/view, the trash content/restore; the
 * changes state/assign, section/assign, content/restore, content/cleantrash, never public), the kinds of a relation
 * from its bits, link rows merged into one relation per object, and the pages state/assign, section/assign and
 * content/restore and the relations of the edit form running the same code as the API (expContentObjectActions).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiObjectOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidAndOff()
    {
        $this->assertNotContains( 'objects', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiObjectOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiObjectOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $seen = array();
        $kinds = array();
        foreach ( $catalogue->operations() as $operation )
        {
            $seen[$operation['id']] = $operation['policy'];
            $kinds[$operation['id']] = $operation['kind'];
            if ( $operation['kind'] === 'mutation' )
            {
                $this->assertNotEmpty( $operation['problems'], $operation['id'] . ' names its problems' );
                $this->assertNotSame( 'read', $operation['scope'], $operation['id'] . ' needs a key that may write' );
            }
        }
        ksort( $seen );
        $this->assertSame( array( 'objects.relations' => 'public',
                                  'objects.relations.add' => array( 'content', 'edit' ), 'objects.relations.remove' => array( 'content', 'edit' ),
                                  'objects.sections' => array( 'section', 'view' ), 'objects.sections.assign' => array( 'section', 'assign' ), 'objects.states' => 'public',
                                  'objects.states.set' => array( 'state', 'assign' ), 'objects.trash' => array( 'content', 'restore' ),
                                  'objects.trash.purge' => array( 'content', 'cleantrash' ), 'objects.trash.restore' => array( 'content', 'restore' ) ), $seen );
        $this->assertSame( 'query', $kinds['objects.states'] );
        $this->assertSame( 'mutation', $kinds['objects.trash.purge'] );
        $document = expContentApiOpenApi::contentApi()->withOperations( $catalogue )->document();
        $this->assertSame( 'objectsTrashPurge', $document['paths']['/objects/trash/purge']['post']['operationId'] );
        $this->assertSame( 'objectsStatesSet', $document['paths']['/objects/states/{objectId}']['put']['operationId'] );
        $this->assertSame( 'objectsStates', $document['paths']['/objects/states/{objectId}']['get']['operationId'] );
        $this->assertSame( 'objectsRelationsAdd', $document['paths']['/objects/relations/{objectId}/drafts/{version}/add']['post']['operationId'] );
        $this->assertSame( 'objectsRelationsRemove', $document['paths']['/objects/relations/{objectId}/drafts/{version}/remove']['post']['operationId'] );
    }

    /** Skips without a database to read (the DB-less run of CI): the visibility is checked for the anonymous user it holds. */
    private static function requireDatabase()
    {
        try
        {
            if ( eZDB::instance()->isConnected() )
                return;
            $reason = 'needs a database';
        }
        catch ( Throwable $e )
        {
            $reason = 'needs a database: ' . $e->getMessage();
        }
        self::markTestSkipped( $reason );
    }

    public function testTheChangesAreNeverPublic()
    {
        self::requireDatabase();
        $catalogue = new expApiOperationCatalogue( array( new expApiObjectOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $anonymous = eZUser::fetch( 10 ) ?: new eZUser( array( 'contentobject_id' => 10 ) );
        foreach ( array( 'objects.states.set', 'objects.sections.assign', 'objects.trash.restore', 'objects.trash.purge', 'objects.relations.add',
                         'objects.relations.remove' ) as $id )
            $this->assertArrayNotHasKey( $id, $catalogue->visibleTo( $anonymous, true )->operations(), "$id is never public" );
    }

    public function testTheStatusOfAnOperation()
    {
        $this->assertSame( 'done', expApiObjectOperations::operationStatus( null ) );
        $this->assertSame( 'done', expApiObjectOperations::operationStatus( array( 'status' => eZModuleOperationInfo::STATUS_CONTINUE ) ) );
        $this->assertSame( 'waiting', expApiObjectOperations::operationStatus( array( 'status' => eZModuleOperationInfo::STATUS_HALTED ) ) );
        $this->assertSame( 'cancelled', expApiObjectOperations::operationStatus( array( 'status' => eZModuleOperationInfo::STATUS_CANCELLED ) ) );
    }

    public function testThePagesAndTheApiRunTheSameCode()
    {
        $root = __DIR__ . '/../../../../../';
        $state = file_get_contents( $root . 'kernel/private/classes/views/state/assign.php' );
        $this->assertSame( 2, substr_count( $state, 'expContentObjectActions::updateStates(' ), 'one object and every object of a subtree' );
        $this->assertStringNotContainsString( "execute( 'content', 'updateobjectstate'", $state );
        $section = file_get_contents( $root . 'kernel/private/classes/views/section/assign.php' );
        $this->assertStringContainsString( 'expContentObjectActions::partitionSectionNodes(', $section );
        $this->assertStringContainsString( 'expContentObjectActions::assignSectionToSubtrees(', $section );
        $this->assertStringNotContainsString( 'assignSectionToSubTree(', $section );
        $restore = file_get_contents( $root . 'kernel/private/classes/views/content/restore.php' );
        $this->assertStringContainsString( 'expContentObjectActions::restoreFromTrash(', $restore );
        $this->assertStringNotContainsString( 'restoreObjectAttributes', $restore );
        $relations = file_get_contents( $root . 'kernel/content/relation_edit.php' );
        $this->assertStringContainsString( 'expContentObjectActions::addRelations(', $relations );
        $this->assertSame( 2, substr_count( $relations, 'expContentObjectActions::addRelation(' ), 'both uploads' );
        $this->assertStringContainsString( 'expContentObjectActions::removeRelations(', $relations );
        $this->assertStringNotContainsString( 'ContentObjectRelation(', $relations );
        $api = file_get_contents( $root . 'kernel/classes/api/sets/expapiobjectoperations.php' );
        foreach ( array( 'updateStates(', 'partitionSectionNodes(', 'assignSectionToSubtrees(', 'restoreFromTrash(', 'Trash::purgeObjects(',
                         'expContentObjectActions::addRelations(', 'expContentObjectActions::removeRelations(' ) as $call )
            $this->assertStringContainsString( $call, $api );
        $this->assertStringContainsString( 'Trash::trashedIDs( $ids )', $api, 'purges only what is in the trash, by the kernel\'s own rule' );
    }

    public function testKindsAndMerging()
    {
        $this->assertSame( array( 'common' ), expApiObjectOperations::kinds( 1 ) );
        $this->assertSame( array( 'embed', 'link' ), expApiObjectOperations::kinds( 6 ) );
        $this->assertSame( array(), expApiObjectOperations::kinds( 0 ) );
        $merged = expApiObjectOperations::merge( array(
            array( 'other' => 5, 'type' => 4, 'attribute' => null ),
            array( 'other' => 5, 'type' => 8, 'attribute' => 'image' ),
            array( 'other' => 6, 'type' => 1, 'attribute' => null ) ) );
        $this->assertSame( array( 'link', 'attribute' ), $merged[5]['kinds'] );
        $this->assertSame( 'image', $merged[5]['attribute'] );
        $this->assertSame( array( 'kinds' => array( 'common' ), 'attribute' => null ), $merged[6] );
    }
}
