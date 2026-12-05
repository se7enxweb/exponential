<?php
/**
 * The set events (expApiEventOperations, doc/eng-us/headless/events-feed.md) without a database, on a journal in
 * var/tmp: the set is valid, public and off by default; the kinds a requester may receive (a package kind by its
 * policy or object); a feed without a cursor answers the end; a page stops at the limit with the cursor after its last
 * event and goes on from there; events the requester may not read and kinds not asked for are skipped but passed; a
 * clear only when named; the fields are the public ones (no class id, section, owner, states, paths or user).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expApiEventOperationsTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    protected function setUp(): void
    {
        $base = dirname( __DIR__, 5 ) . '/var/tmp/api-events';
        if ( !is_dir( $base ) )
            mkdir( $base, 0770, true );
        $this->dir = $base . '/unit-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        $dir = $this->dir;
        expApiEventOperations::$factory = function () use ( $dir ) { return new expGraphQLEvents( $dir ); };
        // readable: every object but 13
        expApiEventOperations::$reader = function ( array $event, $call ) { return !isset( $event['objectId'] ) || (int)$event['objectId'] !== 13; };
    }

    protected function tearDown(): void
    {
        foreach ( (array)glob( $this->dir . '/*' ) as $f )
            if ( is_file( $f ) )
                unlink( $f );
        if ( is_dir( $this->dir ) )
            rmdir( $this->dir );
        expApiEventOperations::$factory = null;
        expApiEventOperations::$reader = null;
        expApiOperationCatalogue::reset();
    }

    private function catalogue()
    {
        $catalogue = new expApiOperationCatalogue( array( new expApiEventOperations() ), expApiOperationCatalogue::reservedPaths(),
                                                   expApiOperationCatalogue::reservedSchemas() );
        $this->assertSame( array(), $catalogue->errors() );
        return $catalogue;
    }

    private function feed( array $input )
    {
        $user = new eZUser( array( 'contentobject_id' => 10 ) );
        return json_decode( json_encode( $this->catalogue()->run( 'events.feed', $input, new expApiOperationCall( array(), $user, null, true ) ) ), true );
    }

    private function journal( array $events )
    {
        $journal = new expGraphQLEvents( $this->dir );
        $start = $journal->end();
        $journal->append( array_map( array( 'expGraphQLEvents', 'record' ), $events ) );
        return $start;
    }

    public function testTheSetIsValidPublicAndOff()
    {
        $this->assertNotContains( 'events', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertContains( 'expApiEventOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertSame( 'disabled', eZINI::instance( 'rest.ini' )->variable( 'EventsApiSettings', 'WriteJournal' ) );
        foreach ( $this->catalogue()->operations() as $operation )
        {
            $this->assertSame( 'public', $operation['policy'], $operation['id'] );
            $this->assertSame( 'query', $operation['kind'], $operation['id'] );
        }
    }

    public function testKindsByPolicyOrObject()
    {
        $grants = array( 'newsletter/admin' => 'yes' );
        $access = function ( $module, $function ) use ( $grants ) { return array( 'accessWord' => isset( $grants["$module/$function"] ) ? $grants["$module/$function"] : 'no' ); };
        $items = expApiEventOperations::kindList( array(
            'shop.order.paid' => array( 'description' => 'An order was paid', 'policy' => array( 'shop', 'administrate' ) ),
            'newsletter.sent' => array( 'description' => 'An edition was sent', 'policy' => array( 'newsletter', 'admin' ) ),
            'forum.reply' => array( 'description' => 'A reply', 'object' => true ),
            'broken.kind' => array( 'description' => 'neither object nor policy' ) ), $access );
        $kinds = array_column( $items, 'origin', 'kind' );
        $this->assertSame( 'content', $kinds['publish'] );
        $this->assertSame( 'explicit', $kinds['clear'] );
        $this->assertSame( 'package', $kinds['newsletter.sent'] );
        $this->assertSame( 'package', $kinds['forum.reply'], 'an object kind: each event is checked against its content' );
        $this->assertArrayNotHasKey( 'shop.order.paid', $kinds, 'a policy the requester lacks' );
        $this->assertArrayNotHasKey( 'broken.kind', $kinds );
        $this->assertArrayNotHasKey( 'ping', $kinds, 'a test ping is never in the journal' );
    }

    public function testFeedPagesAfterACursor()
    {
        $empty = $this->feed( array() );
        $this->assertSame( array(), $empty['events'] );
        $this->assertFalse( $empty['more'] );
        $start = $this->journal( array(
            array( 'event' => 'publish', 'objectId' => 11, 'classIdentifier' => 'article', 'nodeIds' => array( 61 ), 'pathStrings' => array( '/1/2/60/61/' ),
                   'classId' => 16, 'sectionId' => 1, 'ownerId' => 14, 'userId' => 14, 'stateIds' => array( 1 ) ),
            array( 'event' => 'publish', 'objectId' => 13, 'classIdentifier' => 'article', 'nodeIds' => array( 63 ), 'pathStrings' => array( '/1/2/60/63/' ) ),
            array( 'event' => 'clear', 'data' => array( 'scope' => 'content' ) ),
            array( 'event' => 'update', 'objectId' => 12, 'classIdentifier' => 'folder', 'nodeIds' => array( 62 ), 'pathStrings' => array( '/1/2/62/' ) ),
            array( 'event' => 'move', 'objectId' => 11, 'classIdentifier' => 'article', 'nodeIds' => array( 61 ), 'pathStrings' => array( '/1/2/62/61/' ) ),
        ) );
        $this->assertNotSame( $start, $this->feed( array() )['position'], 'a feed without a cursor answers the new end' );

        $first = $this->feed( array( 'after' => $start, 'limit' => 2 ) );
        $this->assertSame( array( 'publish', 'update' ), array_column( $first['events'], 'event' ), 'object 13 is not readable, the clear was not asked for' );
        $this->assertTrue( $first['more'] );
        $this->assertSame( end( $first['events'] )['position'], $first['position'] );
        foreach ( array( 'classId', 'sectionId', 'ownerId', 'userId', 'stateIds', 'pathStrings' ) as $internal )
            $this->assertArrayNotHasKey( $internal, $first['events'][0], $internal );
        $this->assertContains( 'c11', $first['events'][0]['purgeTags'] );

        $rest = $this->feed( array( 'after' => $first['position'] ) );
        $this->assertSame( array( 'move' ), array_column( $rest['events'], 'event' ) );
        $this->assertFalse( $rest['more'] );
        $this->assertSame( array(), $this->feed( array( 'after' => $rest['position'] ) )['events'], 'nothing new' );

        $clear = $this->feed( array( 'after' => $start, 'events' => array( 'clear' ) ) );
        $this->assertSame( array( 'clear' ), array_column( $clear['events'], 'event' ) );
        $this->assertSame( array( 'scope' => 'content' ), $clear['events'][0]['data'] );
        $this->assertFalse( $clear['more'], 'the events passed count as read' );

        $folder = $this->feed( array( 'after' => $start, 'classes' => array( 'folder' ) ) );
        $this->assertSame( array( 12 ), array_column( $folder['events'], 'objectId' ) );
        $below = $this->feed( array( 'after' => $start, 'subtreeId' => 62 ) );
        $this->assertSame( array( 'update', 'move' ), array_column( $below['events'], 'event' ) );
    }
}
