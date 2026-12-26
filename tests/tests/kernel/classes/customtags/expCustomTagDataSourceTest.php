<?php
/**
 * External data of the data family of the custom tag library (expCustomTagDataSource). No database, no network:
 * the HTTP read is replaced by a stand-in.
 *
 *  CD-01  only https addresses of hosts on the allow list pass; credentials, javascript:, //host refused;
 *         *.example.org allows the subdomains, not the bare host
 *  CD-02  JSON: a dotted path to a list, an object (a row per key) or a scalar value; invalid JSON and a missing
 *         path give an error, never an exception
 *  CD-03  CSV: header row, separator found from it, quotes, missing cells; feeds: RSS 2.0 and Atom items, a
 *         document type (external entities) refused
 *  CD-04  load(): nothing is read without an allowed host (a new installation reads nothing); rows are capped
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagDataSourceTest extends PHPUnit\Framework\TestCase
{
    private static function settings( array $hosts )
    {
        return array( 'hosts' => $hosts, 'allow_http' => false, 'allow_private' => false, 'timeout' => 5, 'ttl' => 900,
                      'max_bytes' => 1048576, 'max_rows' => 200 );
    }

    protected function tearDown(): void
    {
        expCustomTagDataSource::$reader = null;
        parent::tearDown();
    }

    /** CD-01 */
    public function testUrlChecks()
    {
        $settings = self::settings( array( 'data.example.org', '*.stats.example.net' ) );
        $this->assertNull( expCustomTagDataSource::checkUrl( 'https://data.example.org/a.json', $settings ) );
        $this->assertNull( expCustomTagDataSource::checkUrl( 'https://api.stats.example.net/a.csv', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'https://stats.example.net/a.csv', $settings ), 'the bare host of a wildcard' );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'http://data.example.org/a.json', $settings ), 'http without AllowHttp' );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'https://user:pw@data.example.org/a.json', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'https://evil.example.com/a.json', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( '//data.example.org/a.json', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'javascript:alert(1)', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( 'https://data.example.org.evil.com/a.json', $settings ) );
        $this->assertNotNull( expCustomTagDataSource::checkUrl( '', $settings ) );
    }

    /** CD-02 */
    public function testJson()
    {
        $list = expCustomTagDataSource::parse( '{"data":{"items":[{"name":"A","n":3,"tags":["x"]},{"name":"B","n":5}]}}', 'json', 'data.items' );
        $this->assertSame( '', $list['error'] );
        $this->assertSame( array( 'name', 'n', 'tags' ), $list['columns'] );
        $this->assertSame( 'B', $list['rows'][1]['name'] );
        $this->assertSame( '["x"]', $list['rows'][0]['tags'] );

        $record = expCustomTagDataSource::parse( '{"users":120,"active":true}', 'json' );
        $this->assertSame( array( array( 'key' => 'users', 'value' => '120' ), array( 'key' => 'active', 'value' => 'true' ) ), $record['rows'] );

        $value = expCustomTagDataSource::parse( '{"stats":{"total":42}}', 'json', 'stats.total' );
        $this->assertSame( '42', $value['value'] );
        $this->assertSame( array(), $value['rows'] );

        $this->assertNotSame( '', expCustomTagDataSource::parse( '{broken', 'json' )['error'] );
        $this->assertNotSame( '', expCustomTagDataSource::parse( '{"a":1}', 'json', 'b.c' )['error'] );
        $this->assertCount( 1, expCustomTagDataSource::parse( '[1,2,3]', 'json', '', 1 )['rows'] );
    }

    /** CD-03 */
    public function testCsvAndFeeds()
    {
        $rows = expCustomTagDataSource::parseCsv( "\xEF\xBB\xBFCity;Population\nBerlin;3850809\n\"Hamburg; Hansestadt\";1892122\nBremen\n" );
        $this->assertSame( array( 'City' => 'Hamburg; Hansestadt', 'Population' => '1892122' ), $rows[1] );
        $this->assertSame( '', $rows[2]['Population'] );
        $this->assertNull( expCustomTagDataSource::parseCsv( '' ) );

        $rss = expCustomTagDataSource::parseFeed( '<rss version="2.0"><channel><item><title>One</title><link>https://example.org/1</link>'
            . '<pubDate>Sat, 26 Dec 2026 10:00:00 GMT</pubDate><description>&lt;p&gt;Hello  world&lt;/p&gt;</description></item></channel></rss>' );
        $this->assertSame( array( 'title' => 'One', 'link' => 'https://example.org/1', 'date' => '2026-12-26T10:00:00Z', 'summary' => 'Hello world' ), $rss[0] );

        $atom = expCustomTagDataSource::parseFeed( '<feed xmlns="http://www.w3.org/2005/Atom"><entry><title>Two</title>'
            . '<link rel="alternate" href="https://example.org/2"/><updated>2026-12-25T08:00:00Z</updated><summary>Text</summary></entry></feed>' );
        $this->assertSame( 'https://example.org/2', $atom[0]['link'] );
        $this->assertSame( 'Two', $atom[0]['title'] );
        $this->assertSame( 'Text', $atom[0]['summary'] );
        $this->assertSame( '2026-12-25T08:00:00Z', $atom[0]['date'] );

        $this->assertNull( expCustomTagDataSource::parseFeed( '<?xml version="1.0"?><!DOCTYPE r [<!ENTITY x SYSTEM "file:///etc/passwd">]><rss><channel><item><title>&x;</title></item></channel></rss>' ) );
        $this->assertNull( expCustomTagDataSource::parseFeed( 'not xml' ) );
    }

    /** CD-04 */
    public function testNothingIsReadWithoutAnAllowedHost()
    {
        $calls = 0;
        expCustomTagDataSource::$reader = function () use ( &$calls ) {
            $calls++;
            return '[]';
        };
        $result = expCustomTagDataSource::load( 'https://data.example.org/a.json' );
        $this->assertSame( 0, $calls, 'a new installation allows no host' );
        $this->assertNotSame( '', $result['error'] );
        $this->assertSame( array(), $result['rows'] );
        $this->assertNotSame( '', expCustomTagDataSource::load( 'https://data.example.org/a.json', 'xml' )['error'], 'unknown format' );
        $this->assertSame( array( 'result' => expCustomTagDataSource::load( 'javascript:x' ) ), expCustomTagDataSource::fetchData( 'javascript:x' ) );
    }

    public function testContentAvailableFollowsTheDatabase()
    {
        $saved = $GLOBALS['eZDBGlobalInstance'] ?? null;
        try
        {
            $db = $this->createStub( 'eZDBInterface' );
            $db->method( 'isConnected' )->willReturnOnConsecutiveCalls( false, true );
            eZDB::setInstance( $db );
            $this->assertSame( array( 'result' => false ), expCustomTagDataSource::fetchContentAvailable(), 'no connection: the tags show their empty state' );
            $this->assertSame( array( 'result' => true ), expCustomTagDataSource::fetchContentAvailable() );
            unset( $GLOBALS['eZDBGlobalInstance'] );
            $this->assertSame( array( 'result' => false ), expCustomTagDataSource::fetchContentAvailable(), 'no database object at all' );
        }
        finally
        {
            if ( $saved === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                eZDB::setInstance( $saved );
        }
    }
}
