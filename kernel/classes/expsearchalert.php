<?php
/**
 * Alerts for saved searches (the set search of the API, doc/eng-us/headless/search.md, "Alerts"): a user switches an
 * alert on for one of their saved searches (a bookmark of content/search), and the cronjob searchalerts.php runs the
 * search again as that user, with that user's read rights, and tells them through a user notification
 * (expUserNotificationService, type search.saved_matched) how many new hits were published since the last look.
 *
 * An alert is one row of ezsite_data (eZSiteData) per saved search, named SITE_DATA_PREFIX . bookmark id, holding JSON:
 * the user, since (the newest publication time already told), checked (the last run), notified (the last notice) and
 * sent (the times of the notices of the last 24 hours, for the per-user rate). A notice carries ids and numbers only.
 *
 * Settings, rest.ini [SearchApiSettings]: SavedSearchAlerts (disabled by default: the operations are not offered and
 * the cronjob does nothing), AlertInterval (seconds between two runs of one alert), AlertsPerUser (the most alerts of one
 * user), AlertNotificationsPerDay (the most notices one user gets in 24 hours; matches over the rate wait for a later
 * run and are counted then).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expSearchAlert
{
    /** The name of the ezsite_data row of an alert, followed by the bookmark id */
    const SITE_DATA_PREFIX = 'exp.search.alert.';

    /** The notification type of a notice */
    const NOTIFICATION_TYPE = 'search.saved_matched';

    /** The most node ids a notice carries */
    const NODE_IDS = 10;

    /** @var callable|null tests: function( array $saved, int $since, expApiOperationCall $call ): array SearchResults */
    public static $search = null;

    /** @var callable|null tests: function( string $type, int $userId, array $data, array $options ): string stored|duplicate|failed */
    public static $notifier = null;

    // ------------------------------------------------------------------ settings

    /**
     * @return array enabled (bool), interval (60 to 604800 seconds), perUser (1 to 100), perDay (1 to 100)
     */
    public static function settings( $ini = null )
    {
        $ini = $ini ?: eZINI::instance( 'rest.ini' );
        $get = function ( $name, $default ) use ( $ini ) {
            return $ini->hasVariable( 'SearchApiSettings', $name ) ? $ini->variable( 'SearchApiSettings', $name ) : $default;
        };
        return self::normaliseSettings( $get( 'SavedSearchAlerts', 'disabled' ), $get( 'AlertInterval', 3600 ),
                                        $get( 'AlertsPerUser', 10 ), $get( 'AlertNotificationsPerDay', 5 ) );
    }

    /**
     * Pure.
     *
     * @return array the settings, each within its range
     */
    public static function normaliseSettings( $mode, $interval, $perUser, $perDay )
    {
        $clamp = function ( $value, $min, $max, $default ) {
            return is_numeric( $value ) ? max( $min, min( $max, (int)$value ) ) : $default;
        };
        return array( 'enabled' => strtolower( trim( (string)$mode ) ) === 'enabled',
                      'interval' => $clamp( $interval, 60, 604800, 3600 ),
                      'perUser' => $clamp( $perUser, 1, 100, 10 ),
                      'perDay' => $clamp( $perDay, 1, 100, 5 ) );
    }

    /**
     * @return bool alerts are offered: switched on, and saved searches can be kept
     */
    public static function isEnabled()
    {
        $settings = self::settings();
        return $settings['enabled'] && expApiSearchOperations::savedAvailable();
    }

    // ------------------------------------------------------------------ records (pure)

    public static function recordName( $savedId )
    {
        return self::SITE_DATA_PREFIX . (int)$savedId;
    }

    /**
     * @return array a new alert: the user, told nothing before $now
     */
    public static function newRecord( $userId, $now )
    {
        return array( 'user' => (int)$userId, 'since' => (int)$now, 'checked' => 0, 'notified' => 0, 'sent' => array(), 'created' => (int)$now );
    }

    /**
     * @return array|null the record, null when the JSON is not one
     */
    public static function decodeRecord( $json )
    {
        $record = json_decode( (string)$json, true );
        if ( !is_array( $record ) || !isset( $record['user'], $record['since'] ) || (int)$record['user'] <= 0 )
            return null;
        return array( 'user' => (int)$record['user'], 'since' => (int)$record['since'],
                      'checked' => isset( $record['checked'] ) ? (int)$record['checked'] : 0,
                      'notified' => isset( $record['notified'] ) ? (int)$record['notified'] : 0,
                      'sent' => isset( $record['sent'] ) && is_array( $record['sent'] ) ? array_values( array_map( 'intval', $record['sent'] ) ) : array(),
                      'created' => isset( $record['created'] ) ? (int)$record['created'] : 0 );
    }

    /**
     * @param array[] $records the alerts of one user
     * @return int the notices of the 24 hours before $now
     */
    public static function sentToday( array $records, $now )
    {
        $count = 0;
        foreach ( $records as $record )
        {
            foreach ( $record['sent'] as $time )
            {
                if ( $time > $now - 86400 )
                    $count++;
            }
        }
        return $count;
    }

    /**
     * @return bool a run of the alert is due: never checked, or the interval passed
     */
    public static function isDue( array $record, $now, $interval )
    {
        return $record['checked'] <= 0 || (int)$now - $record['checked'] >= (int)$interval;
    }

    /**
     * What a run does with the answer of the search (pure).
     *
     * @param array $record
     * @param array $results the SearchResults of the run (hits newest first)
     * @param int $now
     * @param bool $rateLeft the user may get another notice today
     * @return array record (the new record), notify (bool), count, nodeIds
     */
    public static function afterRun( array $record, array $results, $now, $rateLeft )
    {
        $record['checked'] = (int)$now;
        $record['sent'] = array_values( array_filter( $record['sent'], function ( $time ) use ( $now ) { return $time > $now - 86400; } ) );
        $count = isset( $results['total'] ) ? (int)$results['total'] : 0;
        $out = array( 'record' => $record, 'notify' => false, 'count' => $count, 'nodeIds' => array() );
        if ( $count <= 0 || !$rateLeft )
            return $out;
        $newest = 0;
        foreach ( isset( $results['hits'] ) ? $results['hits'] : array() as $hit )
        {
            $published = strtotime( (string)$hit['published'] );
            if ( $published !== false && $published > $newest )
                $newest = $published;
            if ( count( $out['nodeIds'] ) < self::NODE_IDS && (int)$hit['nodeId'] > 0 )
                $out['nodeIds'][] = (int)$hit['nodeId'];
        }
        // the next run starts after the newest hit told (or now, when the engine counted hits it did not answer)
        $record['since'] = max( $record['since'], $newest > 0 ? $newest : (int)$now );
        $record['notified'] = (int)$now;
        $record['sent'][] = (int)$now;
        $out['record'] = $record;
        $out['notify'] = true;
        return $out;
    }

    // ------------------------------------------------------------------ storage

    /**
     * @return array|null the alert of a saved search
     */
    public static function fetch( $savedId )
    {
        $row = eZSiteData::fetchByName( self::recordName( $savedId ) );
        return $row instanceof eZSiteData ? self::decodeRecord( (string)$row->attribute( 'value' ) ) : null;
    }

    /**
     * @return array saved search id => record of every alert, or of one user's
     */
    public static function all( $userId = null )
    {
        $out = array();
        foreach ( (array)eZSiteData::fetchList( self::SITE_DATA_PREFIX . '*', 0, 100000 ) as $row )
        {
            $id = substr( (string)$row->attribute( 'name' ), strlen( self::SITE_DATA_PREFIX ) );
            $record = self::decodeRecord( (string)$row->attribute( 'value' ) );
            if ( ctype_digit( $id ) && $record !== null && ( $userId === null || $record['user'] === (int)$userId ) )
                $out[(int)$id] = $record;
        }
        ksort( $out );
        return $out;
    }

    public static function store( $savedId, array $record )
    {
        $row = eZSiteData::fetchByName( self::recordName( $savedId ) );
        if ( $row instanceof eZSiteData )
        {
            $row->setAttribute( 'value', json_encode( $record ) );
            $row->store();
        }
        else
            eZSiteData::createNew( self::recordName( $savedId ), json_encode( $record ) );
    }

    /**
     * @return bool there was an alert
     */
    public static function forget( $savedId )
    {
        $row = eZSiteData::fetchByName( self::recordName( $savedId ) );
        if ( !$row instanceof eZSiteData )
            return false;
        $row->remove();
        return true;
    }

    /**
     * Switches the alert of a saved search of a user on or off.
     *
     * @return array|null the record (null: off)
     * @throws expApiProblem 409 alert_limit with AlertsPerUser alerts already on
     */
    public static function set( $userId, $savedId, $enabled, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $existing = self::fetch( $savedId );
        if ( !$enabled )
        {
            self::forget( $savedId );
            return null;
        }
        if ( $existing !== null && $existing['user'] === (int)$userId )
            return $existing;
        $settings = self::settings();
        if ( count( self::all( $userId ) ) >= $settings['perUser'] )
            throw new expApiProblem( 409, 'You have ' . $settings['perUser'] . ' alerts on, the most this site allows; switch one off first.', 'alert_limit' );
        $record = self::newRecord( $userId, $now );
        self::store( $savedId, $record );
        return $record;
    }

    // ------------------------------------------------------------------ the cronjob

    /**
     * Runs the due alerts of every user, each as its user (eZSearch with that user's read rights, the contract's classes
     * for that user), and notifies those with new hits within the per-user rate.
     *
     * @return array skipped ('' or why nothing ran), notified, checked, waiting, rateLimited, gone (saved search ids)
     */
    public static function runDue( $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $settings = self::settings();
        $out = array( 'skipped' => '', 'notified' => array(), 'checked' => 0, 'waiting' => 0, 'rateLimited' => array(), 'gone' => array() );
        if ( !$settings['enabled'] )
            return array( 'skipped' => 'rest.ini [SearchApiSettings] SavedSearchAlerts is disabled' ) + $out;
        if ( !expApiSearchOperations::savedAvailable() )
            return array( 'skipped' => 'saved searches are not available (the bookmark table or the bookmark kind search is missing)' ) + $out;
        $byUser = array();
        foreach ( self::all() as $savedId => $record )
            $byUser[$record['user']][$savedId] = $record;
        $previous = eZUser::currentUser();
        try
        {
            foreach ( $byUser as $userId => $records )
                self::runUser( $userId, $records, $now, $settings, $out );
        }
        finally
        {
            if ( $previous instanceof eZUser )
                eZUser::setCurrentlyLoggedInUser( $previous, (int)$previous->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        if ( class_exists( 'expGraphQLEventListener' ) && expGraphQLEventListener::active() )
            expGraphQLEventListener::flush();
        return $out;
    }

    protected static function runUser( $userId, array $records, $now, array $settings, array &$out )
    {
        $user = eZUser::fetch( (int)$userId );
        if ( !$user instanceof eZUser || !$user->isEnabled() )
        {
            foreach ( array_keys( $records ) as $savedId )
            {
                self::forget( $savedId );
                $out['gone'][] = $savedId;
            }
            return;
        }
        eZUser::setCurrentlyLoggedInUser( $user, (int)$userId, eZUser::NO_SESSION_REGENERATE );
        $call = new expApiOperationCall( array( 'id' => 'search.saved.alert' ), $user, null, false, expApiOperationCall::TRANSPORT_CONSOLE );
        $saved = self::savedSearches( $userId );
        $sent = self::sentToday( $records, $now );
        foreach ( $records as $savedId => $record )
        {
            if ( !isset( $saved[$savedId] ) )
            {
                self::forget( $savedId );
                $out['gone'][] = $savedId;
                continue;
            }
            if ( !self::isDue( $record, $now, $settings['interval'] ) )
            {
                $out['waiting']++;
                continue;
            }
            $results = self::search( $saved[$savedId], $record['since'], $call );
            $rateLeft = $sent < $settings['perDay'];
            $run = self::afterRun( $record, $results, $now, $rateLeft );
            $out['checked']++;
            if ( $run['count'] > 0 && !$rateLeft )
                $out['rateLimited'][] = $savedId;
            if ( $run['notify'] )
            {
                $told = self::notify( $userId, $savedId, $run['count'], $run['nodeIds'], $record['since'] . '-' . $run['record']['since'] );
                if ( $told === 'stored' )
                {
                    $sent++;
                    $out['notified'][] = $savedId;
                }
                else if ( $told === 'duplicate' )
                {
                    // told before (a run whose record was not kept): move on without counting it again
                    array_pop( $run['record']['sent'] );
                    $run['record']['notified'] = $record['notified'];
                }
                else
                    $run['record'] = array( 'checked' => $now ) + $record;
            }
            self::store( $savedId, $run['record'] );
        }
    }

    /**
     * @return array saved search id => saved search (expApiSearchOperations::savedShape()) of a user
     */
    protected static function savedSearches( $userId )
    {
        $saved = array();
        foreach ( expBookmarkView::urisForUser( $userId, true ) as $bookmarkId => $uri )
        {
            $bookmark = eZContentBrowseBookmark::fetch( $bookmarkId );
            if ( !$bookmark || (int)$bookmark->attribute( 'user_id' ) !== (int)$userId )
                continue;
            $shape = expApiSearchOperations::savedShape( $bookmarkId, $bookmark->attribute( 'name' ), $uri, 0 );
            if ( $shape !== null )
                $saved[(int)$bookmarkId] = $shape;
        }
        return $saved;
    }

    /**
     * @return array SearchResults: the hits of a saved search published after $since, newest first
     */
    protected static function search( array $saved, $since, expApiOperationCall $call )
    {
        if ( self::$search !== null )
            return (array)call_user_func( self::$search, $saved, $since, $call );
        $query = array( 'q' => $saved['q'], 'sort' => 'published', 'limit' => self::NODE_IDS, 'offset' => 0,
                        'publishedAfter' => gmdate( 'Y-m-d\TH:i:s\Z', (int)$since + 1 ) );
        if ( $saved['sectionId'] !== null )
            $query['sections'] = array( $saved['sectionId'] );
        if ( $saved['subtreeId'] !== null )
            $query['subtree'] = array( $saved['subtreeId'] );
        return expApiSearchOperations::query( $query, $call, false );
    }

    /**
     * Stores the notice for the user and notes the recipient event search.saved.matched (never a webhook).
     *
     * @param string $span the publication times the notice covers (the event key: the same span is stored once)
     * @return string stored, duplicate (the same span was told before) or failed
     */
    protected static function notify( $userId, $savedId, $count, array $nodeIds, $span )
    {
        $data = array( 'savedId' => (int)$savedId, 'count' => (int)$count, 'nodeIds' => array_values( array_map( 'intval', $nodeIds ) ) );
        $options = array( 'source' => 'search', 'reference' => 'saved:' . (int)$savedId, 'eventKey' => 'saved:' . (int)$savedId . ':' . $span,
                          'actorId' => 0 );
        if ( self::$notifier !== null )
            return (string)call_user_func( self::$notifier, self::NOTIFICATION_TYPE, (int)$userId, $data, $options );
        if ( !class_exists( 'expUserNotificationService' ) )
            return 'failed';
        $result = expUserNotificationService::notify( self::NOTIFICATION_TYPE, array( (int)$userId ), $data, $options );
        if ( !$result instanceof expUserNotificationResult )
            return 'failed';
        if ( $result->isEmpty() )
            return in_array( 'duplicate', array_column( $result->skipped(), 'reason' ), true ) ? 'duplicate' : 'failed';
        expApiSearchOperations::noteMatched( $userId, $savedId, $count );
        return 'stored';
    }
}

?>
