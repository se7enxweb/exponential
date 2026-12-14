<?php
/**
 * The saved searches of the set search (expApiSearchOperations, doc/eng-us/headless/search.md, "Saved searches")
 * without a database: the address a saved search is kept as (content/search with view parameters, the form the
 * search page takes) and read back, also in the query string form kept before 6.0.15; an address of another view
 * is no saved search.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiSearchSavedTest extends PHPUnit\Framework\TestCase
{
    public function testTheAddressAndBack()
    {
        // the form the search page takes since 6.0.15: view parameters
        $uri = expApiSearchOperations::savedUri( 'cookie policy', 1, 2 );
        $this->assertSame( 'content/search/(text)/cookie%20policy/(section)/1/(subtree)/2', $uri );
        $this->assertSame( array( 'id' => 7, 'name' => 'Cookies', 'q' => 'cookie policy', 'sectionId' => 1, 'subtreeId' => 2, 'folderId' => 3 ),
                           expApiSearchOperations::savedShape( 7, 'Cookies', $uri, 3 ) );
        $this->assertSame( 'content/search/(text)/x', expApiSearchOperations::savedUri( 'x' ) );
        $this->assertNull( expApiSearchOperations::savedShape( 8, 'Upgrade', 'setup/systemupgrade', 0 ), 'another view' );
        $this->assertNull( expApiSearchOperations::savedShape( 8, 'Other', 'content/searchless/(text)/x', 0 ), 'another view' );
        $shape = expApiSearchOperations::savedShape( 9, 'Odd', 'content/search?SearchText=y&SectionID=abc', 0 );
        $this->assertNull( $shape['sectionId'] );

        // a text with the characters the address escapes, and back
        $text = 'a/b (c) 50% & d';
        $this->assertSame( $text, expApiSearchOperations::savedShape( 1, 'n', expApiSearchOperations::savedUri( $text ), 0 )['q'] );
    }

    public function testSavedSearchesKeptBefore615AreStillRead()
    {
        $this->assertSame( array( 'id' => 7, 'name' => 'Cookies', 'q' => 'cookie policy', 'sectionId' => 1, 'subtreeId' => 2, 'folderId' => 3 ),
                           expApiSearchOperations::savedShape( 7, 'Cookies', 'content/search?SearchText=cookie%20policy&SectionID=1&SubTreeArray=2', 3 ) );
        // a bookmark of the search page with a list of sections: the first one
        $shape = expApiSearchOperations::savedShape( 4, 'Page', 'content/search/(text)/news/(section)/3,4', 0 );
        $this->assertSame( array( 'news', 3, null ), array( $shape['q'], $shape['sectionId'], $shape['subtreeId'] ) );
    }
}

?>
