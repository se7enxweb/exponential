<?php
/**
 * The contents lists written by hand on the documentation's pages agree with the pages' headings
 * (expHelpLinkCheck::contents(), "./console exp:help check" kind "contents"), without a database.
 *
 *  HC-01  a list that names every section in order, at the right depth, passes; "Related pages" may be left out
 *  HC-02  an anchor that names no heading, an item out of order, an item at the wrong depth and a section left out
 *         are each reported, with the line of the list
 *  HC-03  headings inside fenced code are no headings, and a page without a contents list has nothing to check
 *  HC-04  every Markdown page below doc/ passes: an outline written by hand never drifts from the page
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expHelpLinkCheckTest extends PHPUnit\Framework\TestCase
{
    /**
     * @param array $problems
     * @return array list of "target message"
     */
    protected static function messages( array $problems )
    {
        return array_map( function ( $p ) { return $p['line'] . ' ' . $p['target'] . ' ' . $p['resolved']; }, $problems );
    }

    /** HC-01 */
    public function testListThatAgreesPasses()
    {
        $page = "# Title\n\n## Contents\n\n1. [First](#1-first)\n   - [A detail](#a-detail)\n2. [Second](#2-second)\n\n"
              . "## 1. First\n\n### A detail\n\n#### Deeper, not listed\n\n## 2. Second\n\n## Related pages\n";
        $this->assertSame( array(), expHelpLinkCheck::contents( $page ) );
        $this->assertTrue( expHelpLinkCheck::isContentsAppendix( 'Related pages' ) );
        $this->assertTrue( expHelpLinkCheck::isContentsAppendix( 'Verwandte Seiten' ) );
        $this->assertFalse( expHelpLinkCheck::isContentsAppendix( 'Odoo' ) );
    }

    /** HC-02 */
    public function testDisagreementsAreReported()
    {
        $page = "# Title\n\n## Contents\n\n1. [Second](#second)\n2. [First](#first)\n3. [Nested](#nested)\n4. [Gone](#gone)\n\n"
              . "## First\n\n### Nested\n\n## Second\n\n## Third\n";
        $messages = self::messages( expHelpLinkCheck::contents( $page ) );
        $this->assertContains( '6 #first out of order: "First" comes before "Second" on the page', $messages );
        $this->assertContains( '7 #nested listed at depth 0, but "Nested" is a level 3 heading (depth 1)', $messages );
        $this->assertContains( '8 #gone names no heading of the section the contents list covers', $messages );
        $this->assertContains( '5 #third not listed: the section "Third"', $messages );
        $this->assertContains( '7 #nested out of order: "Nested" comes before "Second" on the page', $messages );
        $this->assertCount( 5, $messages );
        foreach ( expHelpLinkCheck::contents( $page ) as $problem )
        {
            $this->assertSame( 'contents', $problem['problem'] );
            $this->assertSame( 'warning', $problem['severity'] );
        }

        // the database support page's old mistake: a level 3 section listed as a top-level item
        $page = "## Contents\n\n1. [SQL Server](#7-sql-server)\n2. [PostgreSQL protocol](#postgresql-protocol)\n\n"
              . "## 7. SQL Server\n\n### PostgreSQL protocol\n";
        $this->assertSame( array( '4 #postgresql-protocol listed at depth 0, but "PostgreSQL protocol" is a level 3 heading (depth 1)' ),
                           self::messages( expHelpLinkCheck::contents( $page ) ) );
    }

    /** HC-03 */
    public function testCodeAndPagesWithoutAList()
    {
        $page = "## Contents\n\n- [One](#one)\n\n```ini\n# a comment, not a heading\n```\n\n## One\n";
        $this->assertSame( array(), expHelpLinkCheck::contents( $page ) );
        $this->assertSame( array(), expHelpLinkCheck::contents( "# Title\n\n## One\n\n## Two\n" ) );
        $this->assertSame( array(), expHelpLinkCheck::contents( "## Contents\n\nSee the outline.\n\n## One\n" ), 'no list of anchors: nothing to check' );
    }

    /** HC-04 */
    public function testEveryDocumentationPageAgreesWithItsHeadings()
    {
        $root = dirname( __DIR__, 5 ) . '/doc';
        $this->assertDirectoryExists( $root );
        $problems = array();
        $iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
        foreach ( $iterator as $file )
        {
            if ( substr( $file->getFilename(), -3 ) !== '.md' )
                continue;
            $text = (string)file_get_contents( $file->getPathname() );
            list( , $body ) = expHelpFrontMatter::split( $text );
            foreach ( expHelpLinkCheck::contents( $body ) as $problem )
                $problems[] = substr( $file->getPathname(), strlen( $root ) + 1 ) . ': ' . $problem['target'] . ' ' . $problem['resolved'];
        }
        sort( $problems );
        $this->assertSame( array(), $problems, 'a contents list written by hand disagrees with its page\'s headings; '
                                               . 'rewrite the list from the headings, or let the viewer\'s outline replace it' );
    }
}
