<?php
/**
 * The set events (doc/eng-us/headless/events-feed.md): the event journal of the installation (expGraphQLEvents) as a
 * paged feed, for front ends, static builds and agents that poll instead of holding a subscription or receiving
 * webhooks.
 *
 *   GET /api/content/v1/events/kinds   eventsKinds   the event kinds this requester may receive
 *   GET /api/content/v1/events/feed    eventsFeed    the events after a cursor, as the requester may read them
 *
 * The feed applies the rules of the GraphQL subscriptions to every event: a content event only when the requester may
 * read that content now (a trashed or deleted object by the policies of content/read against what the event
 * recorded), an event of a package kind only by the object or policy its kind declares, a cache clear only when asked
 * for by name. The fields are the public ones of ContentEvent (expGraphQLEvents::publicFields()): never the class id,
 * section, owner, states, paths or the user who acted.
 *
 * The cursor is a journal position ("<generation>.<offset>"). A request without one answers no events and the
 * position of the end, where the next request starts; a cursor older than the files kept goes on from the oldest one
 * and answers lost: true. Switching the set on makes the journal be written (expGraphQLEventListener), as a webhook or
 * the subscriptions do.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiEventOperations implements expApiOperationProvider
{
    /** @var callable|null tests: function(): expGraphQLEvents instead of expGraphQLEvents::fromSettings() */
    public static $factory = null;

    /** @var callable|null tests: function( array $event, expApiOperationCall $call ): bool instead of readable() */
    public static $reader = null;

    /** Events read from the journal per request at most (those the requester may not read count too). */
    const SCAN = 2000;

    public function set()
    {
        return 'events';
    }

    public function description()
    {
        return 'The event journal as a paged feed: what changed after a cursor, as the requester may read it.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return class_exists( 'expGraphQLEvents' );
    }

    /**
     * Whether the journal is written for the feed (expGraphQLEventListener): the set is on in this siteaccess, or
     * rest.ini [EventsApiSettings] WriteJournal=enabled (in settings/override, so the administration's changes are
     * written while the set is on in a front siteaccess only).
     *
     * @return bool
     */
    public static function enabled()
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( $ini->hasVariable( 'EventsApiSettings', 'WriteJournal' ) && $ini->variable( 'EventsApiSettings', 'WriteJournal' ) === 'enabled' )
            return true;
        return in_array( 'events', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), true );
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        $nullableInt = array( 'type' => array( 'integer', 'null' ) );
        $ints = array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) );
        $strings = array( 'type' => 'array', 'items' => $string );
        return array(
            'EventsKind' => array( 'type' => 'object', 'required' => array( 'kind', 'origin', 'description' ),
                                   'properties' => array( 'kind' => $string,
                                                          'origin' => array( 'type' => 'string', 'enum' => array( 'content', 'explicit', 'package' ),
                                                                             'description' => 'content: sent without asking; explicit and package: only when asked for by name.' ),
                                                          'description' => $string ) ),
            'EventsKinds' => array( 'type' => 'object', 'required' => array( 'items', 'journal' ),
                                    'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/EventsKind' ) ),
                                                           'journal' => array( 'type' => 'boolean', 'description' => 'The journal is written here (the GraphQL API is on and somebody listens).' ) ) ),
            'EventsEvent' => array( 'type' => 'object',
                                    'required' => array( 'position', 'id', 'event', 'time', 'objectId', 'remoteId', 'version', 'classIdentifier', 'name', 'language', 'languages',
                                                         'nodeIds', 'mainNodeId', 'parentNodeIds', 'oldParentNodeId', 'newParentNodeId', 'mutation', 'migration', 'objectIds', 'purgeTags' ),
                                    'properties' => array(
                                        'position' => array( 'type' => 'string', 'description' => 'The cursor after this event.' ),
                                        'id' => $string, 'event' => $string, 'time' => $string,
                                        'objectId' => $nullableInt, 'remoteId' => $nullableString, 'version' => $nullableInt, 'classIdentifier' => $nullableString,
                                        'name' => $nullableString, 'language' => $nullableString, 'languages' => $strings,
                                        'nodeIds' => $ints, 'mainNodeId' => $nullableInt, 'parentNodeIds' => $ints,
                                        'oldParentNodeId' => $nullableInt, 'newParentNodeId' => $nullableInt,
                                        'mutation' => $nullableString,
                                        'migration' => array( 'type' => array( 'string', 'null' ), 'description' => 'The migration that made the change.' ),
                                        'objectIds' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'The objects of a migration\'s summary event.' ),
                                        'purgeTags' => array( 'type' => 'array', 'items' => $string, 'description' => 'The cache tags the event may have made stale.' ),
                                        'data' => array( 'type' => 'object', 'description' => 'The declared fields of an event of a package kind, or of a cache clear.' ) ) ),
            'EventsFeed' => array( 'type' => 'object', 'required' => array( 'events', 'position', 'lost', 'more' ),
                                   'properties' => array(
                                       'events' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/EventsEvent' ) ),
                                       'position' => array( 'type' => 'string', 'description' => 'Where the next request starts (after=).' ),
                                       'lost' => array( 'type' => 'boolean', 'description' => 'The cursor was older than the journal files kept: events between were lost.' ),
                                       'more' => array( 'type' => 'boolean', 'description' => 'More events wait after position: ask again at once.' ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'events.kinds', 'http' => array( 'GET', '/kinds' ), 'summary' => 'The event kinds this requester may receive: the content kinds, the explicit ones and the kinds of packages.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/EventsKinds' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'kinds' ) ),
            array( 'id' => 'events.feed', 'http' => array( 'GET', '/feed' ),
                   'summary' => 'The events after a cursor that the requester may read, oldest first; without after: none, and the position of the end.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'properties' => array(
                       'after' => array( 'type' => 'string', 'pattern' => '^\d{1,9}\.\d{1,12}$', 'description' => 'The position of an earlier answer.' ),
                       'events' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9_.\-]{0,63}$' ),
                                          'description' => 'The kinds; none: the content kinds. Explicit and package kinds only by name.' ),
                       'classes' => array( 'type' => 'array', 'maxItems' => 50, 'items' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_]{1,100}$' ) ),
                       'subtreeId' => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'Only content at or below this node.' ),
                       'limit' => array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 200, 'default' => 50 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/EventsFeed' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'feed' ) ),
        );
    }

    // ------------------------------------------------------------------ pure

    /**
     * The kinds a requester may receive (pure).
     *
     * @param array $packages kind => definition (description, object, policy) of expGraphQLEventKinds
     * @param callable $hasAccessTo function( module, function ): array
     * @return array[] EventsKind
     */
    public static function kindList( array $packages, callable $hasAccessTo )
    {
        $items = array();
        foreach ( expGraphQLEvents::ALL as $kind )
            $items[] = array( 'kind' => $kind, 'origin' => 'content', 'description' => '' );
        foreach ( expGraphQLEvents::EXPLICIT as $kind )
            $items[] = array( 'kind' => $kind, 'origin' => 'explicit', 'description' => '' );
        ksort( $packages, SORT_STRING );
        foreach ( $packages as $kind => $definition )
        {
            $definition = is_array( $definition ) ? $definition : array();
            if ( !empty( $definition['policy'] ) )
            {
                list( $module, $function ) = array_values( (array)$definition['policy'] );
                $access = (array)$hasAccessTo( (string)$module, (string)$function );
                if ( !isset( $access['accessWord'] ) || $access['accessWord'] !== 'yes' )
                    continue;
            }
            else if ( empty( $definition['object'] ) )
                continue;
            $items[] = array( 'kind' => (string)$kind, 'origin' => 'package', 'description' => isset( $definition['description'] ) ? (string)$definition['description'] : '' );
        }
        return $items;
    }

    /**
     * The filter of a feed request (pure).
     *
     * @return array events, classes, subtreeId: for expGraphQLEvents::matches()
     */
    public static function filterOf( array $input )
    {
        return array( 'events' => !empty( $input['events'] ) ? array_values( array_unique( array_map( 'strval', (array)$input['events'] ) ) ) : expGraphQLEvents::ALL,
                      'classes' => !empty( $input['classes'] ) ? array_values( array_map( 'strval', (array)$input['classes'] ) ) : array(),
                      'subtreeId' => isset( $input['subtreeId'] ) ? (int)$input['subtreeId'] : null );
    }

    /**
     * The events of a journal read that pass the filter and the reader, as answered (pure apart from the reader).
     *
     * @param array $read expGraphQLEvents::read()
     * @param array $filter filterOf()
     * @param callable $readable function( array $event ): bool
     * @param int $limit
     * @return array( events, position: after the last event looked at )
     */
    public static function select( array $read, array $filter, callable $readable, $limit )
    {
        $events = array();
        $position = (string)$read['position'];
        foreach ( (array)$read['events'] as $event )
        {
            if ( count( $events ) >= $limit )
            {
                $position = null;
                break;
            }
            $after = (string)$event['_position'];
            if ( expGraphQLEvents::matches( $event, $filter ) && $readable( $event ) )
            {
                $events[] = array( 'position' => $after ) + expGraphQLEvents::publicFields( $event );
            }
            $last = $after;
        }
        if ( $position === null )
            $position = isset( $last ) ? $last : (string)$read['position'];
        return array( $events, $position );
    }

    // ------------------------------------------------------------------ handlers

    protected static function journal()
    {
        return self::$factory !== null ? call_user_func( self::$factory ) : expGraphQLEvents::fromSettings();
    }

    /**
     * Whether the requester may read an event now, by the rules of the GraphQL subscriptions.
     */
    public static function readable( array $event, expApiOperationCall $call )
    {
        if ( self::$reader !== null )
            return (bool)call_user_func( self::$reader, $event, $call );
        $user = $call->user;
        $kind = isset( $event['event'] ) ? (string)$event['event'] : '';
        $repository = new expGraphQLRepository( expGraphQLClassCatalogue::cached()->readableBy( $user, $call->public ) );
        $contentReadable = function ( $objectId ) use ( $repository ) { return $repository->contentById( (int)$objectId ) !== null; };
        if ( expGraphQLEvents::isPackageKind( $kind ) )
        {
            $definition = expGraphQLEventKinds::forSiteAccess()->definition( $kind );
            return $definition !== null && expGraphQLSubscriptions::packageEventReadable( $definition, $event,
                function ( $module, $function ) use ( $user ) { return $user->hasAccessTo( $module, $function ); }, $contentReadable,
                $call->public ? 0 : (int)$user->attribute( 'contentobject_id' ) );
        }
        if ( $kind === expGraphQLEvents::CLEAR )
            return true;
        if ( in_array( $kind, array( expGraphQLEvents::TRASH, expGraphQLEvents::DELETE ), true ) )
            return expGraphQLSubscriptions::snapshotReadable( $user->hasAccessTo( 'content', 'read' ), $event, (int)$user->attribute( 'contentobject_id' ) );
        return !empty( $event['objectId'] ) && $contentReadable( (int)$event['objectId'] );
    }

    public static function kinds( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        $items = self::kindList( expGraphQLEventKinds::forSiteAccess()->known(), function ( $module, $function ) use ( $user ) { return $user->hasAccessTo( $module, $function ); } );
        return array( 'items' => $items, 'journal' => class_exists( 'expGraphQLEventListener' ) && expGraphQLEventListener::active() );
    }

    public static function feed( array $input, expApiOperationCall $call )
    {
        $journal = self::journal();
        if ( !isset( $input['after'] ) )
            return array( 'events' => array(), 'position' => $journal->end(), 'lost' => false, 'more' => false );
        $limit = isset( $input['limit'] ) ? (int)$input['limit'] : 50;
        $filter = self::filterOf( $input );
        $readable = function ( array $event ) use ( $call ) { return self::readable( $event, $call ); };
        $position = (string)$input['after'];
        $events = array();
        $lost = false;
        $scanned = 0;
        // read on until the page is full, the journal ends or SCAN events were looked at
        do
        {
            $read = $journal->read( $position, min( 200, self::SCAN - $scanned ) );
            $lost = $lost || !empty( $read['lost'] );
            $scanned += count( $read['events'] );
            list( $page, $position ) = self::select( $read, $filter, $readable, $limit - count( $events ) );
            $events = array_merge( $events, $page );
        }
        while ( count( $events ) < $limit && $read['events'] && $scanned < self::SCAN );
        $more = $journal->end() !== $position;
        return array( 'events' => $events, 'position' => $position, 'lost' => $lost, 'more' => $more );
    }
}

?>
