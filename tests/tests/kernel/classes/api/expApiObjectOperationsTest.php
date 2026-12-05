<?php
/**
 * The set objects (expApiObjectOperations, doc/eng-us/headless/objects.md) without a database: the set is valid and off
 * by default with its policies (relations and states public, sections section/view, the trash content/restore), the
 * kinds of a relation from its bits, and link rows merged into one relation per object.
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
        foreach ( $catalogue->operations() as $operation )
        {
            $seen[$operation['id']] = $operation['policy'];
            $this->assertSame( 'query', $operation['kind'], 'reads only: the writes are GraphQL mutations already' );
        }
        ksort( $seen );
        $this->assertSame( array( 'objects.relations' => 'public', 'objects.sections' => array( 'section', 'view' ), 'objects.states' => 'public',
                                  'objects.trash' => array( 'content', 'restore' ) ), $seen );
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
