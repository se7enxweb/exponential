<?php
/**
 * The saved searches of the set search (expApiSearchOperations, doc/eng-us/headless/search.md, "Saved searches")
 * without a database: the address a saved search is kept as (the keys of bookmark.ini for content/search) and read
 * back; an address of another view is no saved search.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiSearchSavedTest extends PHPUnit\Framework\TestCase
{
    public function testTheAddressAndBack()
    {
        $uri = expApiSearchOperations::savedUri( 'cookie policy', 1, 2 );
        $this->assertSame( 'content/search?SearchText=cookie%20policy&SectionID=1&SubTreeArray=2', $uri );
        $this->assertSame( array( 'id' => 7, 'name' => 'Cookies', 'q' => 'cookie policy', 'sectionId' => 1, 'subtreeId' => 2, 'folderId' => 3 ),
                           expApiSearchOperations::savedShape( 7, 'Cookies', $uri, 3 ) );
        $this->assertSame( 'content/search?SearchText=x', expApiSearchOperations::savedUri( 'x' ) );
        $this->assertNull( expApiSearchOperations::savedShape( 8, 'Upgrade', 'setup/systemupgrade', 0 ), 'another view' );
        $shape = expApiSearchOperations::savedShape( 9, 'Odd', 'content/search?SearchText=y&SectionID=abc', 0 );
        $this->assertNull( $shape['sectionId'] );
    }
}

?>
