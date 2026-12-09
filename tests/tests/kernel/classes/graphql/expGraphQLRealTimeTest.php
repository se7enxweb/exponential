<?php
/**
 * The real time of the GraphQL API without a database (doc/eng-us/features/6.0/graphql.md, "Real time: webhooks and
 * subscriptions"): the event journal (append, read from a position, a half-written line, a new generation, a reader
 * behind the files kept), the filters of webhooks and subscriptions, the webhooks (their settings, the signature and
 * its check, the body, the outbox with retries, back-off and giving up, the delivery log, the cursor), and the
 * subscriptions (the limits, the SSE messages, the stream loop on a fake clock, which opens no database connection
 * while it waits, the policies against a removed object's record, and with the library the type Subscription and the
 * checking of a subscription document).
 *
 * Files under var/tmp/graphql-realtime-tests/, removed after each test.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLRealTimeTest extends PHPUnit\Framework\TestCase
{
    /** @var string */
    protected $dir;

    /** @var callable|null the exception handler before the test */
    protected $handler;

    private static function exceptionHandler()
    {
        $handler = set_exception_handler( null );
        restore_exception_handler();
        return $handler;
    }

    protected function setUp(): void
    {
        $this->handler = self::exceptionHandler();
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/graphql-realtime-tests/' . $this->name() . '-' . getmypid();
        if ( !is_dir( $this->dir ) )
            mkdir( $this->dir, 0770, true );
        expGraphQLEventListener::reset();
    }

    protected function tearDown(): void
    {
        self::removeTree( $this->dir );
        @rmdir( dirname( $this->dir ) ); // when it is empty
        expGraphQLEventListener::$journal = null;
        expGraphQLEventListener::$forceActive = null;
        expGraphQLEventListener::reset();
        expGraphQLEventKinds::setCurrent( null );
        // eZExecution registers its handlers when the listener asks for its cleanup handler
        while ( self::exceptionHandler() !== $this->handler && self::exceptionHandler() !== null )
            restore_exception_handler();
    }

    protected static function removeTree( $dir )
    {
        if ( !is_dir( $dir ) )
            return;
        foreach ( (array)scandir( $dir ) as $name )
        {
            if ( $name === '.' || $name === '..' )
                continue;
            $path = $dir . '/' . $name;
            is_dir( $path ) && !is_link( $path ) ? self::removeTree( $path ) : unlink( $path );
        }
        rmdir( $dir );
    }

    protected function journal( $maxBytes = 1048576, $keep = 3 )
    {
        return new expGraphQLEvents( $this->dir . '/events', $maxBytes, $keep );
    }

    protected static function event( $event, $objectId, array $more = array() )
    {
        return $more + array( 'event' => $event, 'objectId' => $objectId, 'classIdentifier' => 'article', 'classId' => 2, 'sectionId' => 1, 'ownerId' => 14,
                      'nodeIds' => array( 100 + $objectId ), 'parentNodeIds' => array( 2 ), 'pathStrings' => array( '/1/2/' . ( 100 + $objectId ) . '/' ),
                      'language' => 'eng-GB', 'languages' => array( 'eng-GB' ), 'name' => 'Article ' . $objectId );
    }

    // ---- the journal ------------------------------------------------------------------------------------------------

    public function testTheJournalIsReadFromAPosition()
    {
        $journal = $this->journal();
        $start = $journal->end();
        $this->assertSame( '1.0', $start, 'an empty journal starts at generation 1' );
        $after = $journal->append( array( self::event( 'publish', 1 ), self::event( 'update', 2 ) ) );
        $this->assertTrue( expGraphQLEvents::isPosition( $after ) );
        $this->assertSame( $after, $journal->end() );

        $read = $journal->read( $start );
        $this->assertSame( array( 'publish', 'update' ), array_column( $read['events'], 'event' ) );
        $this->assertSame( $after, $read['position'] );
        $this->assertSame( $read['events'][1]['_position'], $after, 'each event says where the read after it starts' );
        $this->assertFalse( $read['lost'] );
        $this->assertSame( 1, $read['events'][0]['v'] );
        $this->assertMatchesRegularExpression( '/^\d{16}-[0-9a-f]{8}$/', $read['events'][0]['id'] );

        // from the first event's position only the second is read; from the end nothing
        $this->assertSame( array( 'update' ), array_column( $journal->read( $read['events'][0]['_position'] )['events'], 'event' ) );
        $this->assertSame( array(), $journal->read( $after )['events'] );
        $this->assertSame( array(), $journal->read( null )['events'], 'no position: from the end' );
        $this->assertSame( array( 'publish' ), array_column( $journal->read( $start, 1 )['events'], 'event' ), 'at most the limit' );

        // a line still being written is left for the next read
        file_put_contents( $journal->file( 1 ), '{"v":1,"event":"mo', FILE_APPEND );
        $this->assertSame( array(), $journal->read( $after )['events'] );
        $this->assertSame( $after, $journal->read( $after )['position'] );
    }

    public function testTheJournalStartsANewFileAndKeepsTheNewest()
    {
        $journal = $this->journal( 1024, 2 );
        $start = $journal->end();
        for ( $i = 1; $i <= 30; $i++ )
            $journal->append( array( self::event( 'publish', $i ) ) );
        $generations = $journal->generations();
        $this->assertGreaterThan( 2, $journal->currentGeneration() );
        $this->assertCount( 2, $generations, 'only the newest JournalKeep files stay' );

        // a reader behind the files kept goes on from the oldest one, and says so
        $read = $journal->read( $start, 1000 );
        $this->assertTrue( $read['lost'] );
        $this->assertNotEmpty( $read['events'] );
        $this->assertSame( 30, (int)end( $read['events'] )['objectId'], 'and reads on across the files to the newest event' );
        $this->assertSame( $journal->end(), $read['position'] );

        // a reader within the files kept loses nothing across a new file
        $position = $journal->end();
        for ( $i = 31; $i <= 33; $i++ )
            $journal->append( array( self::event( 'update', $i ) ) );
        $read = $journal->read( $position, 1000 );
        $this->assertFalse( $read['lost'] );
        $this->assertSame( range( 31, 33 ), array_map( 'intval', array_column( $read['events'], 'objectId' ) ) );
    }

    public function testARecordHasTheTypesOfItsFields()
    {
        $record = expGraphQLEvents::record( array( 'event' => 'move', 'objectId' => '7', 'nodeIds' => array( '9', 9 ), 'languages' => 'eng-GB',
                                                   'name' => 'A', 'unknown' => 'x', 'time' => 1767225600.12345 ) );
        $this->assertSame( 7, $record['objectId'] );
        $this->assertSame( array( 9 ), $record['nodeIds'] );
        $this->assertSame( array( 'eng-GB' ), $record['languages'] );
        $this->assertArrayNotHasKey( 'unknown', $record );
        $this->assertSame( 1767225600.123, $record['time'] );
        $public = expGraphQLEvents::publicFields( $record );
        $this->assertSame( '2026-01-01T00:00:00.123Z', $public['time'] );
        $this->assertSame( array(), $public['parentNodeIds'] );
        $this->assertArrayNotHasKey( 'classId', $public, 'the internal fields stay out' );
        $this->assertArrayNotHasKey( 'pathStrings', $public );
    }

    /**
     * The purge tags of an event: c, l, the parents' pl, l and p, p of every node of the paths (lists deeper than the
     * children), dq (search answers) and exp-routing (the answers about addresses); a move both parents; a clear ez-all; a ping or a package event nothing.
     * They are in the public fields (webhooks) as purgeTags.
     */
    public function testThePurgeTagsOfAnEvent()
    {
        $publish = expGraphQLEvents::record( self::event( 'publish', 5, array( 'nodeIds' => array( 105 ), 'mainNodeId' => 105,
                                                                             'parentNodeIds' => array( 60 ), 'pathStrings' => array( '/1/2/60/105/' ) ) ) );
        $tags = expGraphQLEvents::purgeTags( $publish );
        sort( $tags );
        $this->assertSame( array( 'c5', 'dq', 'exp-routing', 'l105', 'l60', 'p105', 'p2', 'p60', 'pl60' ), $tags );
        $this->assertSame( expGraphQLEvents::purgeTags( $publish ), expGraphQLEvents::publicFields( $publish )['purgeTags'], 'sent with the event' );

        $move = expGraphQLEvents::purgeTags( array( 'event' => 'move', 'objectId' => 312, 'nodeIds' => array( 868 ), 'parentNodeIds' => array( 557 ),
                                                    'oldParentNodeId' => 556, 'newParentNodeId' => 557, 'pathStrings' => array( '/1/2/557/868/' ) ) );
        foreach ( array( 'c312', 'l868', 'pl556', 'l556', 'p556', 'pl557', 'l557', 'p557', 'p2', 'dq' ) as $tag )
            $this->assertContains( $tag, $move, 'a move purges both parents and the path' );

        $trash = expGraphQLEvents::purgeTags( array( 'event' => 'trash', 'objectId' => 7, 'nodeIds' => array( 107 ), 'parentNodeIds' => array( 2 ),
                                                     'pathStrings' => array( '/1/2/107/' ) ) );
        foreach ( array( 'c7', 'l107', 'pl2', 'l2', 'p2', 'dq' ) as $tag )
            $this->assertContains( $tag, $trash );

        $summary = expGraphQLEvents::purgeTags( array( 'event' => 'mutation', 'mutation' => 'migration', 'objectIds' => array( 8, 9 ), 'nodeIds' => array( 108 ) ) );
        foreach ( array( 'c8', 'c9', 'l108', 'dq' ) as $tag )
            $this->assertContains( $tag, $summary, 'a migration summary purges what it changed' );

        // an address that answered "not found" (or pointed elsewhere) is asked again after any content event
        foreach ( array( $move, $trash, $summary ) as $kindTags )
            $this->assertContains( 'exp-routing', $kindTags, 'the answers about addresses' );
        $this->assertNotContains( 'exp-routing', expGraphQLEvents::purgeTags( array( 'event' => 'newsletter.subscription.confirmed', 'objectId' => 5 ) ) );

        $this->assertSame( array( 'ez-all' ), expGraphQLEvents::purgeTags( array( 'event' => 'clear', 'data' => array( 'scope' => 'content' ) ) ) );
        $this->assertSame( array(), expGraphQLEvents::purgeTags( array( 'event' => 'ping' ) ) );
        $this->assertSame( array(), expGraphQLEvents::purgeTags( array( 'event' => 'newsletter.subscription.confirmed', 'objectId' => 5 ) ) );
        $this->assertNotContains( 'p1', expGraphQLEvents::purgeTags( $publish ), 'never the top node 1' );
    }

    public function testTheFiltersOfWebhooksAndSubscriptions()
    {
        $event = self::event( 'publish', 5 );
        $this->assertTrue( expGraphQLEvents::matches( $event, array() ) );
        $this->assertTrue( expGraphQLEvents::matches( $event, array( 'events' => array( 'publish', 'update' ), 'classes' => array( 'article' ) ) ) );
        $this->assertFalse( expGraphQLEvents::matches( $event, array( 'events' => array( 'trash' ) ) ) );
        $this->assertFalse( expGraphQLEvents::matches( $event, array( 'classes' => array( 'folder' ) ) ) );
        $this->assertTrue( expGraphQLEvents::matches( $event, array( 'parentId' => 2 ) ) );
        $this->assertFalse( expGraphQLEvents::matches( $event, array( 'parentId' => 1 ) ), 'parentId: directly below only' );
        $this->assertTrue( expGraphQLEvents::matches( $event, array( 'subtreeId' => 1 ) ), 'subtreeId: anywhere below' );
        $this->assertTrue( expGraphQLEvents::matches( $event, array( 'subtreeId' => 105 ) ), 'subtreeId: the node itself' );
        $this->assertFalse( expGraphQLEvents::matches( $event, array( 'subtreeId' => 43 ) ) );
        $this->assertTrue( expGraphQLEvents::matches( $event, array( 'rootNodeIds' => array( 2 ), 'languages' => array( 'eng-GB', 'ger-DE' ) ) ) );
        $this->assertFalse( expGraphQLEvents::matches( $event, array( 'languages' => array( 'ger-DE' ) ) ) );
        $move = array( 'event' => 'move', 'objectId' => 5, 'nodeIds' => array( 105 ), 'newParentNodeId' => 60, 'parentNodeIds' => array( 60 ) );
        $this->assertTrue( expGraphQLEvents::matches( $move, array( 'languages' => array( 'ger-DE' ) ) ), 'an event without languages concerns every language' );
        $this->assertTrue( expGraphQLEvents::matches( $move, array( 'parentId' => 60 ) ) );
    }

    public function testTheListenerWritesItsNotesAtTheEndOfTheRequestOnly()
    {
        expGraphQLEventListener::$journal = $this->journal();
        expGraphQLEventListener::$forceActive = false;
        expGraphQLEventListener::mutation( 'createContent', array( 'contentId' => 5 ) );
        $this->assertSame( array(), expGraphQLEventListener::pending(), 'nobody listens: nothing is noted' );

        expGraphQLEventListener::$forceActive = true;
        $start = expGraphQLEventListener::$journal->end();
        expGraphQLEventListener::mutation( 'createContent', array( 'contentId' => 5, 'nodeId' => 105, 'version' => 1 ) );
        $pending = expGraphQLEventListener::pending();
        $this->assertCount( 1, $pending );
        $this->assertSame( array( 'event' => 'mutation', 'mutation' => 'createContent', 'objectId' => 5, 'nodeIds' => array( 105 ), 'version' => 1 ),
                           array_intersect_key( $pending[0], array_flip( array( 'event', 'mutation', 'objectId', 'nodeIds', 'version' ) ) ) );
        $this->assertSame( array(), expGraphQLEventListener::$journal->read( $start )['events'], 'nothing written before the end of the request' );
    }

    // ---- events of packages -----------------------------------------------------------------------------------------

    /**
     * @return expGraphQLEventKinds the kinds of the fixture extension, current for the listener and the webhooks
     */
    protected static function packageKinds()
    {
        require_once __DIR__ . '/fixtures/expGraphQLEventKindsFixtureExtension.php';
        $kinds = expGraphQLEventKinds::fromExtensions( array( new expGraphQLEventKindsFixtureExtension() ) );
        expGraphQLEventKinds::setCurrent( $kinds );
        return $kinds;
    }

    public function testARecordKeepsTheDataOfAPackageEvent()
    {
        $record = expGraphQLEvents::record( array( 'event' => 'test.thing.happened', 'objectId' => 5,
                                                   'data' => array( 'listId' => 7, 'state' => 'confirmed', 'confirmed' => false, 'tagIds' => array( 1, 2 ),
                                                                    'labels' => array( 'a' ), 'nested' => array( array( 1 ) ), 'mixed' => array( 1, 'a' ),
                                                                    'Bad-Name' => 1, 'object' => new stdClass() ) ) );
        $this->assertSame( array( 'listId' => 7, 'state' => 'confirmed', 'confirmed' => false, 'tagIds' => array( 1, 2 ), 'labels' => array( 'a' ) ),
                           $record['data'], 'scalars and lists of one kind of scalar keep their type; anything else is dropped' );
        $this->assertSame( $record, expGraphQLEvents::record( $record ), 'a record read again is the same' );
        $this->assertArrayNotHasKey( 'data', expGraphQLEvents::record( array( 'event' => 'publish', 'objectId' => 5, 'data' => array() ) ) );

        $public = expGraphQLEvents::publicFields( $record );
        $this->assertSame( 7, $public['data']['listId'] );
        $this->assertSame( '{}', json_encode( expGraphQLEvents::publicFields( array( 'event' => 'test.account.changed' ) )['data'] ),
                           'a package event without data has an empty object' );
        $this->assertArrayNotHasKey( 'data', expGraphQLEvents::publicFields( expGraphQLEvents::record( self::event( 'publish', 5 ) ) ),
                                     'the payload of a core event is as before' );
    }

    public function testAPackageEventIsNotedAndWrittenAtTheEndOfTheRequest()
    {
        self::packageKinds();
        expGraphQLEventListener::$journal = $this->journal();
        expGraphQLEventListener::$forceActive = true;
        $start = expGraphQLEventListener::$journal->end();

        // an event without object: its declared fields only
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'test.account.changed', array( 'accountId' => 14, 'email' => 'someone@example.com' ) ) );
        $pending = expGraphQLEventListener::pending();
        $this->assertCount( 1, $pending );
        $this->assertSame( 'test.account.changed', $pending[0]['event'] );
        $this->assertSame( array( 'accountId' => 14 ), $pending[0]['data'] );
        $this->assertArrayNotHasKey( 'objectId', $pending[0] );
        $this->assertSame( array(), expGraphQLEventListener::$journal->read( $start )['events'], 'nothing written before the end of the request' );
        $this->assertSame( 1, expGraphQLEventListener::flush() );
        $written = expGraphQLEventListener::$journal->read( $start )['events'];
        $this->assertSame( 'test.account.changed', $written[0]['event'] );
        $this->assertSame( array( 'accountId' => 14 ), $written[0]['data'] );
        $this->assertArrayNotHasKey( 'objectId', $written[0] );
        $this->assertStringNotContainsString( 'someone@example.com', (string)file_get_contents( expGraphQLEventListener::$journal->file( 1 ) ) );

        // an event bound to an object: with it, or not at all
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'test.thing.happened', array( 'listId' => 3 ) ), 'the object is missing' );
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'test.thing.happened', array( 'listId' => 3 ), 5, array( 105 ) ) );
        $pending = expGraphQLEventListener::pending();
        $this->assertCount( 1, $pending );
        $this->assertSame( array( 'event' => 'test.thing.happened', 'data' => array( 'listId' => 3 ), 'objectId' => 5, 'nodeIds' => array( 105 ) ),
                           array_intersect_key( $pending[0], array_flip( array( 'event', 'data', 'objectId', 'nodeIds' ) ) ) );
        expGraphQLEventListener::reset();

        // an unknown kind, a core kind, too much data, nobody listening
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'test.other.happened', array() ) );
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'publish', array(), 5 ), 'core events have their own calls' );
        $this->assertSame( array(), expGraphQLEventListener::pending() );
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'test.thing.happened', array( 'labels' => array_fill( 0, 90, str_repeat( 'y', 100 ) ) ), 5 ) );
        $this->assertArrayNotHasKey( 'data', expGraphQLEventListener::pending()[0], 'more than 8 KB: written without data' );
        expGraphQLEventListener::reset();
        expGraphQLEventListener::$forceActive = false;
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'test.account.changed', array( 'accountId' => 1 ) ) );
        $this->assertSame( array(), expGraphQLEventListener::pending(), 'nobody listens: nothing is noted' );
    }

    public function testAPackageEventDuringAMigration()
    {
        self::packageKinds();
        expGraphQLEventListener::$journal = $this->journal();
        expGraphQLEventListener::$forceActive = true;
        expGraphQLEventListener::beginMigration( 'm-none', 'none' );
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'test.account.changed', array( 'accountId' => 1 ) ) );
        expGraphQLEventListener::endMigration();
        $this->assertSame( array(), expGraphQLEventListener::pending(), 'none: nothing' );

        expGraphQLEventListener::beginMigration( 'm-summary', 'summary' );
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'test.account.changed', array( 'accountId' => 1 ) ) );
        expGraphQLEventListener::endMigration();
        $pending = expGraphQLEventListener::pending();
        $this->assertCount( 1, $pending, 'summary: the package event on its own, never folded into the summary' );
        $this->assertSame( 'test.account.changed', $pending[0]['event'] );
        $this->assertSame( 'm-summary', $pending[0]['migration'] );
        expGraphQLEventListener::reset();

        expGraphQLEventListener::beginMigration( 'm-each', 'each' );
        expGraphQLEventListener::packageEvent( 'test.account.changed', array( 'accountId' => 1 ) );
        expGraphQLEventListener::endMigration();
        $this->assertSame( 'm-each', expGraphQLEventListener::pending()[0]['migration'] );
    }

    // ---- the webhooks -----------------------------------------------------------------------------------------------

    protected function webhooks( array $endpoints, array $settings = array() )
    {
        $list = array();
        foreach ( $endpoints as $name => $endpoint )
            $list[$name] = expGraphQLWebhooks::endpoint( $name, $endpoint );
        $webhooks = new expGraphQLWebhooks( $this->dir . '/webhooks', $this->journal(), $list, $settings + array( 'RetryBackoff' => 30, 'MaxAttempts' => 3 ) );
        $webhooks->secretReader = function ( $name ) { return $name === 'graphql.webhook.missing' ? null : 'secret-of-' . $name; };
        $webhooks->now = 1767225600;
        return $webhooks;
    }

    public function testAnEventForOneRecipientNeverLeavesThroughAWebhook()
    {
        // the fixture's kinds and notification.created of the set notifications (declared for one recipient)
        require_once __DIR__ . '/fixtures/expGraphQLEventKindsFixtureExtension.php';
        $kinds = expGraphQLEventKindsFixtureExtension::defaultKinds() + ( new expApiNotificationOperations() )->eventKinds();
        expGraphQLEventKinds::setCurrent( expGraphQLEventKinds::fromExtensions( array( new expGraphQLEventKindsFixtureExtension( $kinds ) ) ) );
        $this->assertTrue( expGraphQLEventKinds::forSiteAccess()->definition( 'notification.created' )['recipient'] );

        // end points for every kind there is: every core event, the package kinds by name and by namespace
        $webhooks = $this->webhooks( array( 'all' => array( 'URL' => 'https://all.example.com/hook',
                                                            'Events' => array( 'publish', 'notification.created', 'test.thing.happened' ) ),
                                            'namespace' => array( 'URL' => 'https://ns.example.com/hook', 'Events' => array( 'notification.*' ) ) ) );
        $journal = $this->journal();
        $webhooks->dispatch();

        // the event as the set notes it, through the listener and the journal
        expGraphQLEventListener::$journal = $journal;
        expGraphQLEventListener::$forceActive = true;
        $this->assertFalse( expGraphQLEventListener::packageEvent( 'notification.created', expApiNotificationOperations::createdFields( 6, 't', 's', 'r' ) ),
                            'a recipient kind without its recipient is not noted' );
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'notification.created', expApiNotificationOperations::createdFields( 6, 't', 's', 'r' ), 0, array(), 14 ) );
        $this->assertTrue( expGraphQLEventListener::packageEvent( 'test.thing.happened', array( 'listId' => 3 ), 5 ) );
        $this->assertSame( 2, expGraphQLEventListener::flush() );
        $written = $journal->read( '1.0' )['events'];
        $this->assertSame( 14, $written[0]['recipientId'], 'the journal keeps whom it is for' );

        $result = $webhooks->dispatch();
        $this->assertSame( 2, $result['events'] );
        $this->assertSame( 1, $result['queued'], 'only the event bound to content went out' );
        $outbox = $webhooks->outbox();
        $this->assertCount( 1, $outbox );
        $sent = json_encode( $outbox );
        $this->assertStringNotContainsString( 'notification.created', $sent );
        $this->assertStringNotContainsString( 'recipientId', $sent );

        // a record of the kind without its recipient (written by an older kernel) does not leave either
        $journal->append( array( array( 'event' => 'notification.created', 'data' => expApiNotificationOperations::createdFields( 7, 't', 's', 'r' ) ) ) );
        $this->assertTrue( expGraphQLWebhooks::forOneRecipient( array( 'event' => 'notification.created' ) ) );
        $this->assertFalse( expGraphQLWebhooks::forOneRecipient( array( 'event' => 'test.thing.happened', 'objectId' => 5 ) ) );
        $this->assertSame( 0, $webhooks->dispatch()['queued'] );
        $this->assertCount( 1, $webhooks->outbox() );

        // the recipient is in no payload a client or an end point gets
        foreach ( $written as $event )
        {
            $public = expGraphQLEvents::publicFields( $event );
            $this->assertArrayNotHasKey( 'recipientId', $public );
            $this->assertStringNotContainsString( 'recipientId', json_encode( $public ) );
            $this->assertArrayNotHasKey( 'recipientId', isset( $public['data'] ) ? (array)$public['data'] : array() );
        }
    }

    public function testAnEndPointIsCheckedWhenItIsRead()
    {
        $ok = expGraphQLWebhooks::endpoint( 'shop', array( 'URL' => 'https://shop.example.com/hook', 'Events' => array( 'publish', '', 'publish' ) ) );
        $this->assertSame( '', $ok['problem'] );
        $this->assertSame( array( 'publish' ), $ok['events'] );
        $this->assertSame( 'graphql.webhook.shop', $ok['secret'], 'the default name of the signing secret' );
        $this->assertSame( 'event', $ok['payload'] );
        $problem = function ( array $settings, $name = 'shop' ) { return expGraphQLWebhooks::endpoint( $name, $settings )['problem']; };
        $this->assertStringContainsString( 'URL', $problem( array( 'URL' => 'ftp://x' ) ) );
        $this->assertStringContainsString( 'password', $problem( array( 'URL' => 'https://u:p@x.example.com/' ) ) );
        $this->assertStringContainsString( 'unknown event', $problem( array( 'URL' => 'https://x.example.com/', 'Events' => array( 'created' ) ) ) );
        $this->assertStringContainsString( 'Query', $problem( array( 'URL' => 'https://x.example.com/', 'Payload' => 'query' ) ) );
        $this->assertStringContainsString( 'name', $problem( array( 'URL' => 'https://x.example.com/' ), 'Shop-1' ) );
        $this->assertSame( '', $problem( array( 'URL' => 'http://localhost:8099/hook', 'Secret' => 'env:SHOP_SECRET' ) ) );
        $this->assertArrayHasKey( 'warnings', $ok );
        $this->assertSame( array(), $ok['warnings'] );

        // package kinds: named one by one or by namespace; one not registered here is a warning, not a problem
        self::packageKinds();
        $endpoint = function ( array $events ) { return expGraphQLWebhooks::endpoint( 'shop', array( 'URL' => 'https://x.example.com/', 'Events' => $events ) ); };
        $unregistered = $endpoint( array( 'publish', 'shop.order.paid' ) );
        $this->assertSame( '', $unregistered['problem'] );
        $this->assertCount( 1, $unregistered['warnings'] );
        $this->assertStringContainsString( 'shop.order.paid', $unregistered['warnings'][0] );
        $this->assertSame( array( '', array() ), array_values( array_intersect_key( $endpoint( array( 'test.*', 'test.thing.happened' ) ), array_flip( array( 'problem', 'warnings' ) ) ) ) );
        $namespace = $endpoint( array( 'newsletter.*' ) );
        $this->assertSame( '', $namespace['problem'] );
        $this->assertStringContainsString( 'newsletter.*', $namespace['warnings'][0] );
        $this->assertStringContainsString( 'unknown event', $endpoint( array( 'paid' ) )['problem'] );
        $this->assertStringContainsString( 'unknown event', $endpoint( array( 'ping' ) )['problem'] );
        $this->assertStringContainsString( 'unknown event', $endpoint( array( 'Shop.Order' ) )['problem'] );
        $this->assertTrue( expGraphQLWebhooks::isEventName( 'newsletter.*' ) );
        $this->assertTrue( expGraphQLWebhooks::isEventName( 'publish' ) );
        $this->assertFalse( expGraphQLWebhooks::isEventName( 'created' ) );
    }

    public function testPackageKindsAreDeliveredOnlyWhereTheyAreNamed()
    {
        self::packageKinds();
        $webhooks = $this->webhooks( array( 'all' => array( 'URL' => 'https://all.example.com/' ),
                                            'named' => array( 'URL' => 'https://named.example.com/', 'Events' => array( 'test.thing.happened' ) ),
                                            'space' => array( 'URL' => 'https://space.example.com/', 'Events' => array( 'test.*' ) ),
                                            'classes' => array( 'URL' => 'https://classes.example.com/', 'Events' => array( 'test.*' ), 'ClassList' => array( 'article' ) ),
                                            'elsewhere' => array( 'URL' => 'https://elsewhere.example.com/', 'Events' => array( 'shop.order.paid' ) ) ) );
        $all = $webhooks->all();
        $publish = expGraphQLEvents::record( self::event( 'publish', 5 ) );
        $thing = expGraphQLEvents::record( self::event( 'test.thing.happened', 5, array( 'data' => array( 'listId' => 3 ) ) ) );
        $account = expGraphQLEvents::record( array( 'event' => 'test.account.changed', 'data' => array( 'accountId' => 14 ) ) );
        $paid = expGraphQLEvents::record( array( 'event' => 'shop.order.paid' ) );
        $wanted = array();
        foreach ( $all as $name => $endpoint )
            foreach ( array( $publish, $thing, $account, $paid ) as $event )
                if ( $webhooks->wants( $endpoint, $event ) )
                    $wanted[$name][] = $event['event'];
        $this->assertSame( array( 'all' => array( 'publish' ),
                                  'named' => array( 'test.thing.happened' ),
                                  'space' => array( 'test.thing.happened', 'test.account.changed' ),
                                  'classes' => array( 'test.thing.happened' ),
                                  'elsewhere' => array( 'shop.order.paid' ) ), $wanted,
                           'no events named: the core kinds only; a class filter leaves out an event without object; a kind registered elsewhere still arrives' );
        $this->assertNotEmpty( $all['elsewhere']['warnings'] );

        list( $body, $headers ) = $webhooks->request( $all['named'], $thing, 'd-1', 1, 'k', 1767225601 );
        $payload = json_decode( $body, true );
        $this->assertSame( 'test.thing.happened', $payload['data']['contentEvent']['event'] );
        $this->assertSame( array( 'listId' => 3 ), $payload['data']['contentEvent']['data'] );
        $this->assertContains( 'X-Exponential-Event: test.thing.happened', $headers );
        list( $body ) = $webhooks->request( $all['space'], $account, 'd-2', 1, 'k', 1767225601 );
        $this->assertNull( json_decode( $body, true )['data']['contentEvent']['objectId'] );
    }

    public function testACacheClearIsOneEventSentOnlyWhereItIsNamed()
    {
        expGraphQLEventListener::$journal = $this->journal();
        expGraphQLEventListener::$forceActive = true;
        $start = expGraphQLEventListener::$journal->end();
        expGraphQLEventListener::cacheCleared( 'graphql' );
        expGraphQLEventListener::cacheCleared( 'content' );
        expGraphQLEventListener::cacheCleared( 'graphql' );
        $pending = expGraphQLEventListener::pending();
        $this->assertCount( 1, $pending, 'once per request' );
        $this->assertSame( array( 'scope' => 'content' ), $pending[0]['data'], 'the widest scope' );
        $this->assertSame( 1, expGraphQLEventListener::flush() );
        $written = expGraphQLEventListener::$journal->read( $start )['events'];
        $this->assertSame( 'clear', $written[0]['event'] );
        $this->assertSame( array( 'scope' => 'content' ), $written[0]['data'] );

        $clear = expGraphQLEvents::record( array( 'event' => 'clear', 'data' => array( 'scope' => 'content' ) ) );
        $this->assertTrue( expGraphQLEvents::isEvent( 'clear' ) );
        $this->assertNotContains( 'clear', expGraphQLEvents::ALL, 'not among the kinds a receiver that names none gets' );
        $this->assertTrue( expGraphQLEvents::matches( $clear, array( 'events' => array( 'clear' ), 'classes' => array( 'article' ), 'subtreeId' => 43 ) ),
                           'a clear concerns every content' );
        $this->assertFalse( expGraphQLEvents::matches( $clear, array( 'events' => array( 'publish' ) ) ) );

        $webhooks = $this->webhooks( array( 'all' => array( 'URL' => 'https://all.example.com/' ),
                                            'clear' => array( 'URL' => 'https://clear.example.com/', 'Events' => array( 'publish', 'clear' ), 'ClassList' => array( 'article' ) ) ) );
        $all = $webhooks->all();
        $this->assertSame( '', $all['clear']['problem'] );
        $this->assertFalse( $webhooks->wants( $all['all'], $clear ), 'no events named: no clear' );
        $this->assertTrue( $webhooks->wants( $all['clear'], $clear ), 'named: sent, whatever the class filter' );
        list( $body, $headers ) = $webhooks->request( $all['clear'], $clear, 'd-1', 1, 'k', 1767225601 );
        $payload = json_decode( $body, true );
        $this->assertSame( 'clear', $payload['data']['contentEvent']['event'] );
        $this->assertSame( array( 'scope' => 'content' ), $payload['data']['contentEvent']['data'] );
        $this->assertContains( 'X-Exponential-Event: clear', $headers );
        $core = json_decode( $webhooks->request( $all['all'], expGraphQLEvents::record( self::event( 'publish', 5 ) ), 'd-2', 1, 'k', 1767225601 )[0], true );
        $this->assertArrayNotHasKey( 'data', $core['data']['contentEvent'], 'the payload of the other kernel kinds is unchanged' );
    }

    public function testAnEndPointWithDeliveryQueueHandsItsDeliveriesToTheJobQueue()
    {
        $webhooks = $this->webhooks( array( 'queued' => array( 'URL' => 'https://queued.example.com/hook', 'Delivery' => 'queue' ),
                                            'outbox' => array( 'URL' => 'https://outbox.example.com/hook' ),
                                            'odd' => array( 'URL' => 'https://odd.example.com/hook', 'Delivery' => 'carrier pigeon' ) ) );
        $all = $webhooks->all();
        $this->assertSame( 'queue', $all['queued']['delivery'] );
        $this->assertSame( 'outbox', $all['outbox']['delivery'] );
        $this->assertSame( 'outbox', $all['odd']['delivery'], 'anything but queue is the outbox' );
        $this->assertContains( array( 'scope' => 'global', 'file' => 'graphql', 'op' => 'set', 'block' => 'GraphQLWebhook_queued', 'variable' => 'Delivery', 'value' => 'queue' ),
                               expGraphQLWebhooks::addChanges( 'queued', array( 'URL' => 'https://queued.example.com/hook', 'Delivery' => 'queue' ) ) );
        $this->assertSame( array(), array_values( array_filter( expGraphQLWebhooks::addChanges( 'plain', array( 'URL' => 'https://plain.example.com/hook' ) ),
            function ( $c ) { return $c['variable'] === 'Delivery'; } ) ), 'an end point that names no delivery gets no Delivery line' );

        $jobs = array();
        $webhooks->enqueue = function ( $type, array $payload, array $options ) use ( &$jobs ) {
            $jobs[] = array( $type, $payload, $options );
            return (object)array( 'id' => count( $jobs ) );
        };
        $journal = $this->journal();
        $webhooks->dispatch();
        $journal->append( array( self::event( 'publish', 7 ) ) );
        $this->assertSame( 3, $webhooks->dispatch()['queued'] );
        $this->assertCount( 1, $jobs, 'one job: the end point with Delivery=queue' );
        list( $type, $payload, $options ) = $jobs[0];
        $this->assertSame( 'graphql.webhook', $type );
        $this->assertSame( 'queued', $payload['endpoint'] );
        $this->assertSame( 7, $payload['event']['objectId'] );
        $this->assertArrayNotHasKey( 'secret', $payload, 'never the secret' );
        $this->assertSame( 'graphql-webhook:' . $payload['id'], $options['idempotency_key'] );
        $this->assertSame( 'graphql-webhook:queued', $options['resource'] );
        $this->assertSame( 3, $options['max_attempts'], 'the end points\' MaxAttempts' );
        $this->assertCount( 2, $webhooks->outbox(), 'the others go to the outbox' );

        // a queue that refuses the job: the outbox takes it
        $webhooks->enqueue = function () { throw new RuntimeException( 'quota reached' ); };
        $journal->append( array( self::event( 'publish', 8 ) ) );
        $webhooks->dispatch();
        $this->assertCount( 5, $webhooks->outbox() );

        // the worker's try: sent, retried after the backoff, given up at the last attempt
        $status = 200;
        $sent = array();
        $webhooks->transport = function ( $url, $body, array $headers, $timeout ) use ( &$status, &$sent ) {
            $sent[] = array( $url, $headers );
            return array( $status, null );
        };
        $this->assertSame( 'sent', $webhooks->deliverQueued( $payload, 1 )['result'] );
        $this->assertSame( 'https://queued.example.com/hook', $sent[0][0] );
        $this->assertContains( 'X-Exponential-Delivery: ' . $payload['id'], $sent[0][1] );
        $status = 503;
        $retry = $webhooks->deliverQueued( $payload, 2 );
        $this->assertSame( 'retry', $retry['result'] );
        $this->assertSame( 60, $retry['retryAfter'], 'the backoff after the second try' );
        $this->assertSame( 'gaveUp', $webhooks->deliverQueued( $payload, 3 )['result'], 'MaxAttempts' );
        $log = $webhooks->recent( 10 );
        $this->assertSame( array( 'sent', 'retry', 'gave-up' ), array_slice( array_column( $log, 'result' ), -3 ), 'the delivery log, oldest first' );
    }

    public function testTheSignatureAndItsCheck()
    {
        $signature = expGraphQLWebhooks::signature( 'k', 1767225600, '{"a":1}' );
        $this->assertSame( 'sha256=' . hash_hmac( 'sha256', '1767225600.{"a":1}', 'k' ), $signature );
        $this->assertSame( '', expGraphQLWebhooks::verify( 'k', '1767225600', '{"a":1}', $signature, 300, 1767225700 ) );
        $this->assertSame( 'bad_signature', expGraphQLWebhooks::verify( 'k', '1767225600', '{"a":2}', $signature, 300, 1767225700 ) );
        $this->assertSame( 'bad_signature', expGraphQLWebhooks::verify( 'other', '1767225600', '{"a":1}', $signature, 300, 1767225700 ) );
        $this->assertSame( 'stale_timestamp', expGraphQLWebhooks::verify( 'k', '1767225600', '{"a":1}', $signature, 300, 1767226000 ), 'a replay after 300 s' );
        $this->assertSame( 'stale_timestamp', expGraphQLWebhooks::verify( 'k', 'x', '{"a":1}', $signature ) );
        $this->assertSame( 64, strlen( expGraphQLWebhooks::newSecret() ) );
    }

    public function testTheRequestOfADelivery()
    {
        $webhooks = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook' ) ) );
        $event = expGraphQLEvents::record( self::event( 'publish', 5, array( 'id' => '1767225600000000-0a0b0c0d', 'time' => 1767225600 ) ) );
        list( $body, $headers ) = $webhooks->request( $webhooks->all()['shop'], $event, 'd-1', 2, 'k', 1767225601 );
        $payload = json_decode( $body, true );
        $this->assertSame( 'publish', $payload['data']['contentEvent']['event'] );
        $this->assertSame( 5, $payload['data']['contentEvent']['objectId'] );
        $this->assertSame( '2026-01-01T00:00:00.000Z', $payload['data']['contentEvent']['time'] );
        $this->assertArrayNotHasKey( 'data', $payload['data']['contentEvent'], 'a core event has no data' );
        $this->assertSame( array( 'schema' => 'exp-graphql-webhook/1', 'webhook' => 'shop', 'delivery' => 'd-1', 'attempt' => 2 ), $payload['extensions'] );
        $this->assertContains( 'X-Exponential-Event: publish', $headers );
        $this->assertContains( 'X-Exponential-Event-Id: 1767225600000000-0a0b0c0d', $headers );
        $this->assertContains( 'X-Exponential-Delivery: d-1', $headers );
        $this->assertContains( 'X-Exponential-Timestamp: 1767225601', $headers );
        $this->assertContains( 'X-Exponential-Signature: ' . expGraphQLWebhooks::signature( 'k', 1767225601, $body ), $headers );
        $this->assertStringNotContainsString( 'secret', $body );
        $this->assertContains( 'X-Exponential-Signature: sha256=…', expGraphQLWebhooks::maskSignature( $headers ) );

        // Payload=query: the answer of the persisted query, the event in the extensions
        $search = $this->webhooks( array( 'search' => array( 'URL' => 'https://search.example.com/', 'Payload' => 'query', 'Query' => 'article_for_index' ) ) );
        $search->queryRunner = function ( array $endpoint, array $event ) { return array( 'data' => array( 'content' => array( 'name' => $event['name'] ) ) ); };
        list( $body ) = $search->request( $search->all()['search'], $event, 'd-2', 1, 'k' );
        $payload = json_decode( $body, true );
        $this->assertSame( array( 'content' => array( 'name' => 'Article 5' ) ), $payload['data'] );
        $this->assertSame( 5, $payload['extensions']['event']['objectId'] );
    }

    public function testDeliveriesAreRetriedWithBackOffAndThenGivenUp()
    {
        $webhooks = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook', 'Events' => array( 'publish' ) ),
                                            'all' => array( 'URL' => 'https://all.example.com/hook' ),
                                            'missing' => array( 'URL' => 'https://missing.example.com/hook' ) ) );
        $journal = $this->journal();
        $journal->append( array( self::event( 'publish', 1 ) ) );

        // the first run starts at the end of the journal: what happened before the webhook is not sent
        $first = $webhooks->dispatch();
        $this->assertSame( array( 0, 0 ), array( $first['events'], $first['queued'] ) );
        $this->assertSame( $journal->end(), $webhooks->cursor() );

        $journal->append( array( self::event( 'publish', 2 ), self::event( 'trash', 3 ) ) );
        $dispatched = $webhooks->dispatch();
        $this->assertSame( 2, $dispatched['events'] );
        $this->assertSame( 5, $dispatched['queued'], 'shop wants the publish, all and missing want both' );
        $this->assertSame( 0, $webhooks->dispatch()['events'], 'the cursor moved on' );

        $sent = array();
        $answer = array( 'https://shop.example.com/hook' => array( 200, null ), 'https://all.example.com/hook' => array( 503, null ),
                         'https://missing.example.com/hook' => array( 200, null ) );
        $webhooks->transport = function ( $url, $body, array $headers, $timeout ) use ( &$sent, &$answer ) {
            $sent[] = array( $url, json_decode( $body, true )['data']['contentEvent']['event'] );
            return $answer[$url];
        };
        $report = $webhooks->deliver();
        $this->assertSame( 1, $report['sent'] );
        $this->assertSame( 4, $report['failed'], 'all answered 503 twice; missing has no secret twice' );
        $this->assertSame( array( array( 'https://shop.example.com/hook', 'publish' ), array( 'https://all.example.com/hook', 'publish' ),
                                  array( 'https://all.example.com/hook', 'trash' ) ), $sent, 'nothing is sent without a secret' );

        // not due yet: nothing is sent
        $sent = array();
        $this->assertSame( 0, $webhooks->deliver()['sent'] );
        $this->assertSame( array(), $sent );
        $this->assertSame( 30, $webhooks->backoff( 1 ) );
        $this->assertSame( 60, $webhooks->backoff( 2 ) );
        $this->assertSame( 3600, $webhooks->backoff( 20 ), 'at most MaxBackoff' );

        // after the back-off: all answers now, missing still has no secret
        $webhooks->now += 31;
        $answer['https://all.example.com/hook'] = array( 204, null );
        $report = $webhooks->deliver();
        $this->assertSame( 2, $report['sent'] );
        $this->assertSame( 2, $report['failed'] );

        // the third failed try of missing gives up: kept in failed/
        $webhooks->now += 61;
        $report = $webhooks->deliver();
        $this->assertSame( 2, $report['gaveUp'] );
        $this->assertSame( array(), $webhooks->outbox() );
        $stats = $webhooks->stats();
        $this->assertSame( 2, $stats['missing']['failed'] );
        $this->assertSame( 'gave-up', $stats['missing']['last']['result'] );
        $this->assertSame( 'sent', $stats['shop']['last']['result'] );
        $log = $webhooks->recent( 100 );
        $this->assertCount( 11, $log, 'every try is a line of the log: 5, then 4, then 2' );
        foreach ( $log as $line )
            $this->assertStringNotContainsString( 'secret-of', json_encode( $line ), 'never a secret in the log' );
        $missing = array_values( array_filter( $log, function ( $line ) { return $line['endpoint'] === 'missing'; } ) );
        $this->assertCount( 6, $missing );
        $this->assertStringContainsString( 'not set', $missing[0]['error'] );
    }

    public function testARotationWithAGracePeriodSignsWithBothSecrets()
    {
        $webhooks = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook' ) ) );
        $store = array( 'graphql.webhook.shop' => 'old' );
        $webhooks->secretReader = function ( $name ) use ( &$store ) { return isset( $store[$name] ) ? $store[$name] : null; };
        $webhooks->secretWriter = function ( $name, $value ) use ( &$store ) {
            if ( $value === null ) unset( $store[$name] ); else $store[$name] = $value;
            return true;
        };
        $sent = array();
        $webhooks->transport = function ( $url, $body, array $headers, $timeout ) use ( &$sent ) { $sent[] = array( $body, $headers ); return array( 200, null ); };

        $rotated = $webhooks->rotate( 'shop', 3600 );
        $this->assertSame( 64, strlen( $rotated['secret'] ) );
        $this->assertSame( 1767225600 + 3600, $rotated['graceUntil'] );
        $this->assertSame( $rotated['secret'], $store['graphql.webhook.shop'] );
        $this->assertSame( 'old', $store['graphql.webhook.shop.previous'] );
        $this->assertSame( 1767225600 + 3600, $webhooks->graceUntil( 'shop' ) );

        $webhooks->sendTest( 'shop' );
        list( $body, $headers ) = $sent[0];
        $signature = substr( current( preg_grep( '/^X-Exponential-Signature: /', $headers ) ), strlen( 'X-Exponential-Signature: ' ) );
        $this->assertSame( 2, substr_count( $signature, 'sha256=' ), 'two signatures during the grace period' );
        $this->assertSame( '', expGraphQLWebhooks::verify( $rotated['secret'], '1767225600', $body, $signature, 300, 1767225600 ), 'a receiver with the new secret' );
        $this->assertSame( '', expGraphQLWebhooks::verify( 'old', '1767225600', $body, $signature, 300, 1767225600 ), 'a receiver still with the old one' );
        $this->assertSame( 'bad_signature', expGraphQLWebhooks::verify( 'other', '1767225600', $body, $signature, 300, 1767225600 ) );
        $this->assertSame( strpos( $signature, expGraphQLWebhooks::signature( $rotated['secret'], 1767225600, $body ) ), 0, 'the new secret first' );
        $this->assertContains( 'X-Exponential-Signature: sha256=…, sha256=…', expGraphQLWebhooks::maskSignature( $headers ) );

        // after the period: one signature, the old secret removed from the store
        $webhooks->now += 3601;
        $webhooks->sendTest( 'shop' );
        $this->assertSame( 1, substr_count( current( preg_grep( '/^X-Exponential-Signature: /', $sent[1][1] ) ), 'sha256=' ) );
        $this->assertArrayNotHasKey( 'graphql.webhook.shop.previous', $store );
        $this->assertNull( $webhooks->graceUntil( 'shop' ) );

        // without a period the old secret is gone at once, and a period still running ends
        $webhooks->rotate( 'shop', 600 );
        $plain = $webhooks->rotate( 'shop', 0 );
        $this->assertNull( $plain['graceUntil'] );
        $this->assertArrayNotHasKey( 'graphql.webhook.shop.previous', $store );
        $this->assertSame( 7 * 86400, expGraphQLWebhooks::GRACE_MAX );
        $this->assertSame( 1767225600 + 3601 + expGraphQLWebhooks::GRACE_MAX, $webhooks->rotate( 'shop', 999999999 )['graceUntil'], 'at most 7 days' );
        $webhooks->forgetRotation( 'shop' );
        $this->assertArrayNotHasKey( 'graphql.webhook.shop.previous', $store );

        // a secret from the environment is not rotated here
        $env = $this->webhooks( array( 'env' => array( 'URL' => 'https://env.example.com/hook', 'Secret' => 'env:HOOK_SECRET' ) ) );
        $this->assertNull( $env->rotate( 'env', 60 ) );
        $this->assertSame( 422, $env->rotateRefusal( 'env' )[0], 'the API and the console refuse it alike' );
        $this->assertSame( 404, $env->rotateRefusal( 'none' )[0] );
        $this->assertNull( $webhooks->rotateRefusal( 'shop' ) );
    }

    /**
     * The time range of a replay is checked once, for webhooks.replay and exp:graphql:webhooks --replay alike.
     */
    public function testTheTimeRangeOfAReplay()
    {
        $this->assertNull( expGraphQLWebhooks::replayRangeProblem( 1767225600, 1767225600 + 7 * 86400 ) );
        $this->assertNotNull( expGraphQLWebhooks::replayRangeProblem( 1767225600, 1767225600 + 7 * 86400 + 1 ), 'over 7 days' );
        $this->assertNotNull( expGraphQLWebhooks::replayRangeProblem( 1767225600, 1767225599 ), 'to before from' );
        $this->assertNotNull( expGraphQLWebhooks::replayRangeProblem( false, 1767225600 ), 'not a date' );
    }

    public function testADeliveryIsSentAgainWithItsOwnId()
    {
        $webhooks = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook', 'Events' => array( 'publish' ) ) ), array( 'MaxAttempts' => 1 ) );
        $journal = $this->journal();
        $webhooks->dispatch();
        $journal->append( array( self::event( 'publish', 1 ), self::event( 'publish', 2 ) ) );
        $webhooks->dispatch();
        $answer = array( 200, null );
        $sent = array();
        $webhooks->transport = function ( $url, $body, array $headers, $timeout ) use ( &$sent, &$answer ) {
            $sent[] = current( preg_grep( '/^X-Exponential-Delivery: /', $headers ) );
            $first = count( $sent ) === 1;
            return $first ? array( 200, null ) : $answer;
        };
        $answer = array( 503, null );
        $report = $webhooks->deliver();
        $this->assertSame( array( 1, 1 ), array( $report['sent'], $report['gaveUp'] ) );
        $log = $webhooks->recent( 10 );
        $delivered = $log[0]['delivery'];
        $failed = $log[1]['delivery'];
        $this->assertTrue( expGraphQLWebhooks::isDeliveryId( $delivered ) );

        // a dry run (the console without --apply) checks the same and writes nothing
        $outbox = count( $webhooks->outbox() );
        $this->assertSame( array( 'delivery' => $failed, 'endpoint' => 'shop', 'queued' => false, 'reason' => null ), $webhooks->replay( $failed, true ) );
        $this->assertSame( array( 'delivery' => $delivered, 'endpoint' => 'shop', 'queued' => false, 'reason' => null ), $webhooks->replay( $delivered, true ) );
        $this->assertSame( array( null ), array_column( $webhooks->replayRange( 'shop', 1767225600, 1767225600 + 60, 'gave-up', true )['items'], 'reason' ) );
        $this->assertSame( $outbox, count( $webhooks->outbox() ), 'nothing queued by a dry run' );

        // a failed one goes back to the outbox, a delivered one is rebuilt from the journal; both keep their ids
        $this->assertSame( array( 'delivery' => $failed, 'endpoint' => 'shop', 'queued' => true, 'reason' => null ), $webhooks->replay( $failed ) );
        $this->assertSame( array( 'delivery' => $failed, 'endpoint' => 'shop', 'queued' => false, 'reason' => 'pending' ), $webhooks->replay( $failed ), 'waiting already' );
        $this->assertSame( array( 'delivery' => $delivered, 'endpoint' => 'shop', 'queued' => true, 'reason' => null ), $webhooks->replay( $delivered ) );
        $this->assertSame( 'not_found', $webhooks->replay( '1767225600000000-deadbeef' )['reason'] );
        $this->assertSame( 'not_found', $webhooks->replay( '../../etc' )['reason'] );
        $sent = array();
        $answer = array( 200, null );
        $this->assertSame( 2, $webhooks->deliver()['sent'] );
        sort( $sent );
        $expected = array( 'X-Exponential-Delivery: ' . $delivered, 'X-Exponential-Delivery: ' . $failed );
        sort( $expected );
        $this->assertSame( $expected, $sent, 'the same delivery ids: a receiver de-duplicates by them' );

        // a time range: the deliveries given up (none now), or every one by its last attempt
        $range = $webhooks->replayRange( 'shop', 1767225600, 1767225600 + 60, 'gave-up' );
        $this->assertSame( array( 'items' => array(), 'more' => false ), $range );
        $range = $webhooks->replayRange( 'shop', 1767225600, 1767225600 + 60, 'any' );
        $this->assertCount( 2, $range['items'] );
        $this->assertSame( array( true, true ), array_column( $range['items'], 'queued' ) );

        // an end point that no longer asks for the event, and an event for one recipient, are never sent again
        $other = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook', 'Events' => array( 'trash' ) ) ) );
        foreach ( $other->outbox() as $path ) unlink( $path );
        $this->assertSame( 'not_wanted', $other->replay( $delivered )['reason'] );
        $recipient = new ReflectionMethod( $other, 'replayRefusal' );
        $this->assertSame( 'recipient_only', $recipient->invoke( $other, 'shop', array( 'event' => 'publish', 'recipientId' => 14 ) ) );
        $this->assertSame( 'endpoint_gone', $recipient->invoke( $other, 'gone', array( 'event' => 'publish' ) ) );
    }

    /**
     * The user accounts (and the other classes of [GraphQLSettings] ExcludedClassList[]) reach only an end point that
     * names them in ClassList[]: their events carry a person's name.
     */
    public function testUserAccountEventsOnlyWhereTheEndPointAsksForThem()
    {
        $webhooks = $this->webhooks( array( 'all' => array( 'URL' => 'https://all.example.com/' ),
                                            'accounts' => array( 'URL' => 'https://crm.example.com/', 'ClassList' => array( 'user' ) ) ) );
        $account = self::event( 'publish', 61948, array( 'classIdentifier' => 'user' ) );
        $group = self::event( 'update', 12, array( 'classIdentifier' => 'user_group' ) );
        $this->assertFalse( $webhooks->wants( $webhooks->all()['all'], $account ), 'no ClassList[]: no user account' );
        $this->assertFalse( $webhooks->wants( $webhooks->all()['all'], $group ), 'no ClassList[]: no user group' );
        $this->assertTrue( $webhooks->wants( $webhooks->all()['all'], self::event( 'publish', 5 ) ), 'other content still' );
        $this->assertTrue( $webhooks->wants( $webhooks->all()['accounts'], $account ), 'named in ClassList[]: sent' );
        // the classes come from [GraphQLSettings] ExcludedClassList[] when the settings name them
        $custom = $this->webhooks( array( 'all' => array( 'URL' => 'https://all.example.com/' ) ), array( 'ExcludedClasses' => array( 'member' ) ) );
        $this->assertFalse( $custom->wants( $custom->all()['all'], self::event( 'publish', 7, array( 'classIdentifier' => 'member' ) ) ) );
        $this->assertTrue( $custom->wants( $custom->all()['all'], $account ), 'only the classes of the setting' );
    }

    public function testAnEndPointOfSiteaccessesGetsTheirContentOnly()
    {
        $webhooks = $this->webhooks( array( 'ger' => array( 'URL' => 'https://ger.example.com/', 'SiteAccessList' => array( 'ger' ) ) ) );
        $webhooks->siteAccessScope = function ( $siteAccess ) { return array( 'rootNodeIds' => array( 60 ), 'languages' => array( 'ger-DE' ) ); };
        $endpoint = $webhooks->all()['ger'];
        $this->assertFalse( $webhooks->wants( $endpoint, self::event( 'publish', 5 ) ), 'below node 2, in English' );
        $this->assertTrue( $webhooks->wants( $endpoint, self::event( 'publish', 5, array( 'pathStrings' => array( '/1/2/60/105/' ), 'languages' => array( 'ger-DE' ), 'language' => 'ger-DE' ) ) ) );
        $disabled = expGraphQLWebhooks::endpoint( 'off', array( 'URL' => 'https://off.example.com/', 'Enabled' => 'disabled' ) );
        $this->assertFalse( $webhooks->wants( $disabled, self::event( 'publish', 5 ) ) );
    }

    public function testATestDeliveryAndTheChangesOfTheSettings()
    {
        $webhooks = $this->webhooks( array( 'shop' => array( 'URL' => 'https://shop.example.com/hook' ) ) );
        $webhooks->transport = function () { return array( 0, 'Could not resolve host' ); };
        $result = $webhooks->sendTest( 'shop' );
        $this->assertSame( 'Could not resolve host', $result['error'] );
        $this->assertSame( 'ping', json_decode( $result['body'], true )['data']['contentEvent']['event'] );
        $this->assertContains( 'X-Exponential-Signature: sha256=…', $result['headers'] );
        $this->assertNotNull( $webhooks->queueTest( 'shop' ) );
        $this->assertCount( 1, $webhooks->outbox() );

        $changes = expGraphQLWebhooks::addChanges( 'shop', array( 'URL' => 'https://shop.example.com/hook', 'Events' => array( 'publish', 'update' ),
                                                                  'ClassList' => array( 'article' ) ) );
        $rows = array_map( function ( $c ) { return array( $c['op'], $c['block'], $c['variable'], $c['value'] ); }, $changes );
        $this->assertContains( array( 'add', 'GraphQLWebhooks', 'EndpointList', 'shop' ), $rows );
        $this->assertContains( array( 'set', 'GraphQLWebhook_shop', 'URL', 'https://shop.example.com/hook' ), $rows );
        $this->assertContains( array( 'add', 'GraphQLWebhook_shop', 'Events', 'update' ), $rows );
        $this->assertContains( array( 'set', 'GraphQLWebhook_shop', 'Secret', 'graphql.webhook.shop' ), $rows );
        foreach ( $changes as $change )
            $this->assertSame( 'global', $change['scope'], 'settings/override' );
        try
        {
            expGraphQLWebhooks::addChanges( 'shop', array( 'URL' => 'mailto:x@example.com' ) );
            $this->fail( 'a URL that is not one' );
        }
        catch ( expGraphQLError $e )
        {
            $this->assertSame( expGraphQLError::BAD_USER_INPUT, $e->errorCode() );
        }
        $this->assertSame( array( array( 'remove', 'GraphQLWebhooks', 'EndpointList', 'shop' ), array( 'removeBlock', 'GraphQLWebhook_shop', '', '' ) ),
                           array_map( function ( $c ) { return array( $c['op'], $c['block'], $c['variable'], $c['value'] ); }, expGraphQLWebhooks::removeChanges( 'shop' ) ) );
    }

    // ---- the subscriptions ------------------------------------------------------------------------------------------

    public function testTheLimitsOfOpenSubscriptions()
    {
        $now = 1767225600;
        $one = new expGraphQLSubscriptions( $this->dir . '/subscriptions', array( 'max' => 4, 'perUser' => 2, 'perAddress' => 3, 'heartbeat' => 15 ) );
        $this->assertNull( $one->acquire( 'user:14', '10.0.0.1', $now ) );
        $two = new expGraphQLSubscriptions( $this->dir . '/subscriptions', $one->settings() );
        $this->assertNull( $two->acquire( 'user:14', '10.0.0.2', $now ) );
        $three = new expGraphQLSubscriptions( $this->dir . '/subscriptions', $one->settings() );
        $this->assertStringContainsString( '2', (string)$three->acquire( 'user:14', '10.0.0.3', $now ), 'per user' );
        $this->assertNull( $three->acquire( '', '10.0.0.1', $now ), 'anonymous: by address only' );
        $four = new expGraphQLSubscriptions( $this->dir . '/subscriptions', $one->settings() );
        $this->assertNull( $four->acquire( '', '10.0.0.1', $now ) );
        $five = new expGraphQLSubscriptions( $this->dir . '/subscriptions', $one->settings() );
        $this->assertNotNull( $five->acquire( '', '10.0.0.9', $now ), 'at most max on the installation' );
        $this->assertCount( 4, $one->open( $now ) );
        $one->release();
        $this->assertCount( 3, $one->open( $now ) );
        $this->assertNull( $five->acquire( '', '10.0.0.9', $now ) );
        $this->assertNotNull( ( new expGraphQLSubscriptions( $this->dir . '/subscriptions', $one->settings() ) )->acquire( '', '10.0.0.1', $now ), 'per address' );

        // a process that stopped beating is not counted (and its file goes)
        $two->beat( $now + 100 );
        $this->assertCount( 1, $one->open( $now + 100 ), 'only the one that beat' );
    }

    public function testTheMessagesOfTheStream()
    {
        $this->assertSame( "event: next\nid: 1.20\ndata: {\"data\":1}\n\n", expGraphQLSubscriptions::sseMessage( 'next', '{"data":1}', '1.20' ) );
        $this->assertSame( "event: complete\ndata:\n\n", expGraphQLSubscriptions::sseMessage( 'complete' ) );
        $this->assertSame( ": heartbeat\nid: 2.0\n\n", expGraphQLSubscriptions::sseMessage( null, null, '2.0', 'heartbeat' ) );
        $this->assertSame( "event: next\ndata: a\ndata: b\n\n", expGraphQLSubscriptions::sseMessage( 'next', "a\r\nb" ) );
    }

    public function testTheStreamSendsWhatMatchesAndHoldsNoDatabaseWhileItWaits()
    {
        $journal = $this->journal();
        $subscriptions = new expGraphQLSubscriptions( $this->dir . '/subscriptions', array( 'heartbeat' => 15, 'maxDuration' => 60, 'poll' => 500 ) );
        $prepared = array( 'filter' => array( 'events' => array( 'publish', 'update' ), 'classes' => array( 'article' ), 'parentId' => 2, 'subtreeId' => null ) );
        $time = 1000.0;
        $written = '';
        $database = array();
        $delivered = array();
        $start = $journal->end();
        $steps = 0;
        $hooks = array(
            'clock' => function () use ( &$time ) { return $time; },
            'sleep' => function ( $ms ) use ( &$time, &$steps, $journal ) {
                $time += $ms / 1000;
                $steps++;
                // the events arrive while the stream waits
                if ( $steps === 2 )
                    $journal->append( array( self::event( 'publish', 1 ), self::event( 'trash', 2 ), self::event( 'update', 3, array( 'parentNodeIds' => array( 60 ) ) ),
                                             self::event( 'update', 4 ), self::event( 'publish', 5 ) ) );
            },
            'database' => function ( $open ) use ( &$database ) { $database[] = $open ? 'open' : 'close'; },
        );
        $deliver = function ( array $event ) use ( &$delivered ) {
            $delivered[] = $event['objectId'];
            // object 4 may not be read by this subscriber
            return $event['objectId'] === 4 ? null : json_encode( array( 'data' => array( 'contentPublished' => array( 'objectId' => $event['objectId'] ) ) ) );
        };
        $write = function ( $text ) use ( &$written ) { $written .= $text; return true; };
        $result = $subscriptions->stream( $journal, $prepared, $start, $deliver, $write, $hooks );

        $this->assertSame( 'duration', $result['reason'], 'ends after SubscriptionMaxDuration' );
        $this->assertSame( array( 1, 4, 5 ), $delivered, 'only what the filter matches is delivered: not the trash, not the update below 60' );
        $this->assertSame( 2, $result['events'] );
        $this->assertSame( array( 'open', 'close', 'open', 'close', 'open', 'close' ), $database, 'a connection per event delivered, closed again' );
        $this->assertStringStartsWith( ": subscribed\n\n", $written );
        $this->assertSame( 2, substr_count( $written, "event: next\n" ) );
        $this->assertStringContainsString( '"objectId":5', $written );
        $this->assertStringContainsString( ': heartbeat', $written );
        $this->assertStringEndsWith( "id: " . $journal->end() . "\n\n", $written, 'the client resumes at the end' );
        $this->assertSame( $journal->end(), $result['position'] );
    }

    public function testTheStreamEndsWhenTheClientLeavesOrItIsIdle()
    {
        $journal = $this->journal();
        $time = 0.0;
        $hooks = array( 'clock' => function () use ( &$time ) { return $time; }, 'sleep' => function ( $ms ) use ( &$time ) { $time += $ms / 1000; } );
        $prepared = array( 'filter' => array() );
        $never = function () { return 'x'; };
        $idle = new expGraphQLSubscriptions( $this->dir . '/s', array( 'heartbeat' => 15, 'maxDuration' => 280, 'idleTimeout' => 20, 'poll' => 1000 ) );
        $result = $idle->stream( $journal, $prepared, null, $never, function () { return true; }, $hooks );
        $this->assertSame( 'idle', $result['reason'] );
        $this->assertEqualsWithDelta( 20.0, $time, 1.0 );

        $time = 0.0;
        $calls = 0;
        $gone = function () use ( &$calls ) { return ++$calls < 2; };
        $result = $idle->stream( $journal, $prepared, null, $never, $gone, $hooks + array() );
        $this->assertSame( 'gone', $result['reason'], 'the heartbeat finds the client gone' );

        $time = 0.0;
        $result = $idle->stream( $journal, $prepared, null, $never, function () { return true; }, $hooks + array( 'aborted' => function () { return true; } ) );
        $this->assertSame( 'gone', $result['reason'] );
    }

    public function testARemovedObjectIsSentToWhoCouldReadIt()
    {
        $event = self::event( 'trash', 5, array( 'stateIds' => array( 1 ) ) );
        $this->assertTrue( expGraphQLSubscriptions::snapshotReadable( array( 'accessWord' => 'yes' ), $event, 10 ) );
        $this->assertFalse( expGraphQLSubscriptions::snapshotReadable( array( 'accessWord' => 'no' ), $event, 10 ) );
        $limited = function ( array $policies ) { return array( 'accessWord' => 'limited', 'policies' => $policies ); };
        $this->assertTrue( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Class' => array( 2 ), 'Section' => array( 1 ) ) ) ), $event, 10 ) );
        $this->assertFalse( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Class' => array( 3 ) ) ) ), $event, 10 ) );
        $this->assertTrue( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Class' => array( 3 ) ), 'p2' => array( 'Subtree' => array( '/1/2/' ) ) ) ), $event, 10 ),
                           'any policy that holds' );
        $this->assertFalse( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Subtree' => array( '/1/43/' ) ) ) ), $event, 10 ) );
        $this->assertTrue( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Owner' => array( 1 ) ) ) ), $event, 14 ) );
        $this->assertFalse( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Owner' => array( 1 ) ) ) ), $event, 10 ) );
        $this->assertTrue( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'Node' => array( 105 ), 'StateGroup_lock' => array( 1 ) ) ) ), $event, 10 ) );
        $this->assertFalse( expGraphQLSubscriptions::snapshotReadable( $limited( array( 'p1' => array( 'SiteAccess' => array( 1 ) ) ) ), $event, 10 ),
                            'a limitation it cannot judge refuses' );
    }

    public function testWhoMayHearAnEventOfAPackageKind()
    {
        $object = array( 'object' => true, 'policy' => null );
        $policy = array( 'object' => false, 'policy' => array( 'shop', 'administrate' ) );
        $both = array( 'object' => true, 'policy' => array( 'shop', 'administrate' ) );
        $access = function ( $word ) { return function ( $module, $function ) use ( $word ) { return array( 'accessWord' => $word, 'policies' => array() ); }; };
        $readable = function ( $yes ) { return function ( $objectId ) use ( $yes ) { return $yes; }; };
        $event = array( 'event' => 'shop.order.paid', 'objectId' => 5 );
        $this->assertTrue( expGraphQLSubscriptions::packageEventReadable( $object, $event, $access( 'no' ), $readable( true ) ), 'object: who may read it' );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $object, $event, $access( 'yes' ), $readable( false ) ) );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $object, array( 'event' => 'shop.order.paid' ), $access( 'yes' ), $readable( true ) ),
                            'object-bound without its object: nobody' );
        $this->assertTrue( expGraphQLSubscriptions::packageEventReadable( $policy, array( 'event' => 'shop.order.paid' ), $access( 'yes' ), $readable( false ) ) );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $policy, array( 'event' => 'shop.order.paid' ), $access( 'limited' ), $readable( true ) ),
                            'a limitation cannot be judged without an object: refused' );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $policy, array( 'event' => 'shop.order.paid' ), $access( 'no' ), $readable( true ) ) );
        $this->assertTrue( expGraphQLSubscriptions::packageEventReadable( $both, $event, $access( 'yes' ), $readable( true ) ) );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $both, $event, $access( 'yes' ), $readable( false ) ), 'both: both must hold' );
        $this->assertFalse( expGraphQLSubscriptions::packageEventReadable( $both, $event, $access( 'limited' ), $readable( true ) ) );
    }

    public function testSubscriptionsFollowPackageKindsWhenAskedFor()
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        require_once __DIR__ . '/fixtures/expGraphQLEventKindsFixtureExtension.php';
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => '', 'attributes' => array() ) ),
                                                         array( 'ClassList' => array(), 'ExcludedClassList' => array(), 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array() ) );
        $plain = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ) );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLEventKindsFixtureExtension() ) );
        $schema = $builder->schema();
        $enum = $schema->getType( 'ContentEventKind' );
        $this->assertSame( 'test.thing.happened', $enum->getValue( 'test_thing_happened' )->value );
        $this->assertSame( 'A thing happened to the content.', $enum->getValue( 'test_thing_happened' )->description );
        $this->assertNull( $plain->schema()->getType( 'ContentEventKind' )->getValue( 'test_thing_happened' ), 'only where the extension is' );
        $this->assertTrue( $schema->getType( 'ContentEvent' )->hasField( 'data' ) );
        $this->assertStringContainsString( 'type ContentEventDatum {', $builder->sdl() );

        // asked for by name; without events: the core kinds
        $prepared = expGraphQLSubscriptions::prepare( $schema, 'subscription { contentEvents(events: [test_thing_happened, publish]) { event data { name value values } } }', null, null, true );
        $this->assertArrayNotHasKey( 'error', $prepared );
        $this->assertSame( array( 'test.thing.happened', 'publish' ), $prepared['filter']['events'] );
        $default = expGraphQLSubscriptions::prepare( $schema, 'subscription { contentEvents { event } }', null, null, true );
        $this->assertSame( expGraphQLEvents::ALL, $default['filter']['events'] );
        $this->assertFalse( expGraphQLEvents::matches( array( 'event' => 'test.thing.happened' ), $default['filter'] ) );

        // the selection with a package event as its root
        $context = new expGraphQLContext( null, expGraphQLContext::AUTH_CONSOLE, new expGraphQLRepository( $catalogue ) );
        $event = expGraphQLEvents::record( self::event( 'test.thing.happened', 5, array( 'data' => array( 'listId' => 3, 'confirmed' => true, 'tagIds' => array( 1, 2 ) ) ) ) );
        $result = \GraphQL\GraphQL::executeQuery( $schema, $prepared['document'], $event, $context, null, null, null, array() )->toArray();
        $this->assertSame( array( 'contentEvents' => array( 'event' => 'test_thing_happened', 'data' => array(
                               array( 'name' => 'listId', 'value' => '3', 'values' => null ),
                               array( 'name' => 'confirmed', 'value' => 'true', 'values' => null ),
                               array( 'name' => 'tagIds', 'value' => null, 'values' => array( '1', '2' ) ) ) ) ), $result['data'] );
        $core = \GraphQL\GraphQL::executeQuery( $schema, $prepared['document'], expGraphQLEvents::record( self::event( 'publish', 5 ) ), $context, null, null, null, array() )->toArray();
        $this->assertSame( array(), $core['data']['contentEvents']['data'], 'a core event has no data' );

        // a kind the schema does not know (its package switched off, another siteaccess's kind) is skipped
        $this->assertTrue( expGraphQLSubscriptions::kindInSchema( $schema, 'test.thing.happened' ) );
        $this->assertTrue( expGraphQLSubscriptions::kindInSchema( $schema, 'publish' ) );
        $this->assertFalse( expGraphQLSubscriptions::kindInSchema( $schema, 'shop.order.paid' ) );
        $this->assertFalse( expGraphQLSubscriptions::kindInSchema( $plain->schema(), 'test.thing.happened' ) );

        // the schema hash follows the kinds
        $more = new expGraphQLEventKindsFixtureExtension( expGraphQLEventKindsFixtureExtension::defaultKinds() + array( 'test.more' => array( 'object' => true ) ) );
        $this->assertNotSame( $plain->schemaHash(), $builder->schemaHash() );
        $this->assertNotSame( $builder->schemaHash(), ( new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( $more ) ) )->schemaHash() );
        $plainExtension = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLEventKindsFixtureExtension( array() ) ) );
        $this->assertNotSame( $plainExtension->schemaHash(), $builder->schemaHash(), 'the same extension with one kind less' );
    }

    public function testTheSubscriptionTypeAndTheCheckOfADocument()
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                $this->fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            $this->markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
        $attribute = array( 'id' => 1, 'identifier' => 'title', 'datatype' => 'ezstring', 'name' => 'Title', 'description' => '', 'required' => false, 'options' => array() );
        $catalogue = expGraphQLClassCatalogue::filtered( array( array( 'id' => 2, 'identifier' => 'article', 'name' => 'Article', 'description' => '',
                                                                       'attributes' => array( $attribute ) ) ),
                                                         array( 'ClassList' => array(), 'ExcludedClassList' => array(), 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array() ) );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ) );
        $schema = $builder->schema();
        $this->assertNotNull( $schema->getSubscriptionType() );
        $this->assertSame( array_keys( expGraphQLSubscriptions::FIELDS ), array_keys( $schema->getSubscriptionType()->getFields() ) );
        $sdl = $builder->sdl();
        $this->assertStringContainsString( 'type Subscription {', $sdl );
        $this->assertMatchesRegularExpression( '/contentPublished\(.*?classes: \[String!\].*?parentId: Int.*?subtreeId: Int.*?\): ContentEvent\n/s', $sdl );
        $this->assertStringContainsString( 'enum ContentEventKind {', $sdl );

        $prepared = expGraphQLSubscriptions::prepare( $schema, 'subscription($c: [String!]) { contentPublished(classes: $c, parentId: 2) { event objectId name } }',
                                                      array( 'c' => array( 'article' ) ), null, true );
        $this->assertArrayNotHasKey( 'error', $prepared );
        $this->assertSame( 'contentPublished', $prepared['field'] );
        $this->assertSame( array( 'events' => array( 'publish', 'update' ), 'classes' => array( 'article' ), 'parentId' => 2, 'subtreeId' => null ), $prepared['filter'] );

        $events = expGraphQLSubscriptions::prepare( $schema, 'subscription { contentEvents(events: [move, hide]) { event } }', null, null, true );
        $this->assertSame( array( 'move', 'hide' ), $events['filter']['events'] );

        $two = expGraphQLSubscriptions::prepare( $schema, 'subscription { contentMoved { event } contentHidden { event } }', null, null, true );
        $this->assertSame( expGraphQLError::VALIDATION, $two['error'][1], 'one root field' );
        $unknown = expGraphQLSubscriptions::prepare( $schema, 'subscription { contentCreated { event } }', null, null, true );
        $this->assertSame( expGraphQLError::VALIDATION, $unknown['error'][1] );
        $this->assertSame( expGraphQLError::PARSE, expGraphQLSubscriptions::prepare( $schema, 'subscription {', null, null, true )['error'][1] );
        $this->assertSame( 'query', expGraphQLSubscriptions::prepare( $schema, '{ translations { code } }', null, null, true )['operation'] );

        // the selection runs with the event as its root (content needs a database: not asked for here)
        $context = new expGraphQLContext( null, expGraphQLContext::AUTH_CONSOLE, new expGraphQLRepository( $catalogue ) );
        $event = expGraphQLEvents::record( self::event( 'update', 5, array( 'version' => 3 ) ) );
        $result = \GraphQL\GraphQL::executeQuery( $schema, $prepared['document'], $event, $context, $prepared['variables'], null, null, array() )->toArray();
        $this->assertSame( array( 'contentPublished' => array( 'event' => 'update', 'objectId' => 5, 'name' => 'Article 5' ) ), $result['data'] );

        // and /api/graphql refuses a subscription: it is a stream
        $answer = ( new expGraphQLServer( $builder ) )->execute( 'subscription { contentMoved { event } }', null, null, $context );
        $this->assertSame( expGraphQLError::BAD_USER_INPUT, $answer['errors'][0]['extensions']['code'] );
        $this->assertStringContainsString( '/api/graphql/subscribe', $answer['errors'][0]['message'] );
    }
}

?>
