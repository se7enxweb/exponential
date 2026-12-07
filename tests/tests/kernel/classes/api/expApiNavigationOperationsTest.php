<?php
/**
 * The set navigation (expApiNavigationOperations, doc/eng-us/headless/navigation.md) without a database: the set is
 * valid, public and off by default; the trail of a breadcrumb starts at the site's root; addresses from the root.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiNavigationOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidPublicAndOff()
    {
        $this->assertNotContains( 'navigation', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiNavigationOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiNavigationOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        foreach ( $catalogue->operations() as $operation )
            $this->assertSame( array( 'public', 'query' ), array( $operation['policy'], $operation['kind'] ), $operation['id'] );
    }

    public function testTrailsAndAddresses()
    {
        $this->assertSame( array( 2, 60, 61 ), expApiNavigationOperations::trail( '/1/2/60/61/', 2 ) );
        $this->assertSame( array( 60, 61 ), expApiNavigationOperations::trail( '/1/2/60/61/', 60 ), 'a siteaccess rooted deeper' );
        $this->assertSame( array(), expApiNavigationOperations::trail( '/1/5/14/', 2 ), 'outside the site\'s tree' );
        $this->assertSame( '/Shop/Lamp', expApiNavigationOperations::url( 'Shop/Lamp' ) );
        $this->assertSame( '/', expApiNavigationOperations::url( '' ) );
    }
}
