<?php
/**
 * The set feeds (expApiFeedOperations, doc/eng-us/headless/feeds.md) without a database: the set is valid, public and
 * off by default; an Atom document read into JSON Feed 1.1 (title, links, entries with content, summary, dates and
 * authors); something that is not Atom is refused.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiFeedOperationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expApiOperationCatalogue::reset();
    }

    public function testTheSetIsValidPublicAndOff()
    {
        $this->assertNotContains( 'feeds', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiFeedOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $catalogue = new expApiOperationCatalogue( array( new expApiFeedOperations() ), expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        foreach ( $catalogue->operations() as $operation )
            $this->assertSame( 'public', $operation['policy'], $operation['id'] );
    }

    public function testAtomBecomesJsonFeed()
    {
        $atom = '<?xml version="1.0" encoding="utf-8"?><feed xmlns="http://www.w3.org/2005/Atom"><title>News</title><subtitle>What is new</subtitle>'
              . '<link href="https://www.example.com/"/><link rel="self" href="https://www.example.com/rss/feed/news"/>'
              . '<entry><id>https://www.example.com/news/one</id><title>One &amp; two</title><link href="https://www.example.com/news/one"/>'
              . '<published>2026-12-01T10:00:00Z</published><updated>2026-12-02T10:00:00Z</updated><summary>Short</summary>'
              . '<content type="html">&lt;p&gt;Long&lt;/p&gt;</content><author><name>Ann</name></author></entry>'
              . '<entry><id>x2</id><title>Three</title><summary>Only a summary</summary></entry></feed>';
        $feed = expApiFeedOperations::fromAtom( $atom, 'https://www.example.com/rss/feed/news' );
        $this->assertSame( 'https://jsonfeed.org/version/1.1', $feed['version'] );
        $this->assertSame( 'News', $feed['title'] );
        $this->assertSame( 'https://www.example.com/', $feed['home_page_url'], 'the alternate link, not self' );
        $this->assertSame( 'What is new', $feed['description'] );
        $this->assertSame( 'One & two', $feed['items'][0]['title'] );
        $this->assertSame( '<p>Long</p>', $feed['items'][0]['content_html'] );
        $this->assertSame( gmdate( 'c', strtotime( '2026-12-01T10:00:00Z' ) ), $feed['items'][0]['date_published'] );
        $this->assertSame( array( array( 'name' => 'Ann' ) ), $feed['items'][0]['authors'] );
        $this->assertSame( 'Only a summary', $feed['items'][1]['content_html'], 'no content: the summary' );
        $this->assertNull( $feed['items'][1]['url'] );
        $provider = new expApiFeedOperations();
        $this->assertSame( $provider->schemas()['FeedsItem']['required'], array_keys( $feed['items'][0] ) );
        $this->assertNull( expApiFeedOperations::fromAtom( '<rss version="2.0"/>' ) );
        $this->assertNull( expApiFeedOperations::fromAtom( 'not xml' ) );
    }
}
