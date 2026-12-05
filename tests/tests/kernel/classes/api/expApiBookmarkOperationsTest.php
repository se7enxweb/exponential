<?php
/**
 * The set bookmarks (expApiBookmarkOperations, doc/eng-us/headless/bookmarks.md) without a database: the set is valid,
 * internal and off by default, for signed-in users only, and its changes need only the key scope read (the user's own
 * bookmarks).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiBookmarkOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidInternalAndOff()
    {
        $this->assertNotContains( 'bookmarks', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiBookmarkOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiBookmarkOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        $ids = array();
        foreach ( $catalogue->operations() as $operation )
        {
            $ids[] = $operation['id'];
            $this->assertSame( 'user', $operation['policy'], $operation['id'] );
            $this->assertTrue( $operation['internal'], $operation['id'] );
            $this->assertSame( 'read', $operation['scope'], $operation['id'] );
        }
        sort( $ids );
        $this->assertSame( array( 'bookmarks.add', 'bookmarks.folders', 'bookmarks.list', 'bookmarks.remove' ), $ids );
    }
}
