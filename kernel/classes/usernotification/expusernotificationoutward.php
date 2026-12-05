<?php
/**
 * File containing the expUserNotificationOutward class.
 *
 * The safeguards and the queue of the outward channels (chat, sms, push). An outward message is never sent while the
 * event is handled: one pending delivery row per event and transport is queued, carrying only the type's
 * outwardText(), and send() posts it later. Both steps check the kernel switch usernotification.ini
 * [Outward] Delivery=enabled and the guard a source may register, [Outward] Guards[<source>]=<Class>::<method>. A
 * guard that is registered but not callable, throws, or answers anything but true refuses.
 *
 * Transports are DSNs in [Transports] Chat[<name>], Sms[<name>], Push[<name>]; the SMS destination is
 * [Channel_sms] To. A DSN whose scheme has no installed bridge makes the transport unavailable.
 *
 * send() claims a row (pending -> sending) before it posts, so two runs never post the same row. A row left in
 * sending by a process that died while posting is not sent again until releaseStale() puts it back to pending; that
 * message may then be posted a second time.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use Symfony\Component\Notifier\Channel\ChatChannel;
use Symfony\Component\Notifier\Channel\PushChannel;
use Symfony\Component\Notifier\Channel\SmsChannel;
use Symfony\Component\Notifier\Exception\UnsupportedSchemeException;
use Symfony\Component\Notifier\Notifier;
use Symfony\Component\Notifier\Recipient\Recipient;
use Symfony\Component\Notifier\Transport;

class expUserNotificationOutward
{
    /** @var array outward channel name => key in [Transports] */
    const CHANNELS = array( 'chat' => 'Chat', 'sms' => 'Sms', 'push' => 'Push' );

    const DEFAULT_MAX_ATTEMPTS = 5;

    /** @var string state of a row while one process posts it */
    const STATE_SENDING = 'sending';

    /** @var callable|null function( string $dsn ): TransportInterface, replaces Transport::fromDsn() */
    protected static $transportFactory = null;

    /** @var callable|null receives each log line instead of eZDebug */
    protected static $logWriter = null;

    /** @var array|null replaces the INI: Delivery, Guards, Transports (Chat/Sms/Push => name => DSN), SmsTo */
    protected static $settings = null;

    /** @param array|null $settings see $settings; null restores the INI */
    public static function setSettingsForTest( $settings )
    {
        self::$settings = $settings;
    }

    /** @param callable|null $factory see $transportFactory; null restores Transport::fromDsn() */
    public static function setTransportFactoryForTest( $factory )
    {
        self::$transportFactory = $factory;
    }

    /** @param callable|null $writer see $logWriter; null restores eZDebug */
    public static function setLogWriterForTest( $writer )
    {
        self::$logWriter = $writer;
    }

    /** @return bool whether a channel name is an outward channel */
    public static function isOutwardChannel( $channel )
    {
        return is_string( $channel ) && isset( self::CHANNELS[$channel] );
    }

    /** @return bool whether the kernel switch is on */
    public static function isEnabled()
    {
        return strtolower( trim( (string)self::setting( 'Delivery', 'disabled' ) ) ) === 'enabled';
    }

    /** @return string[] source => Class::method as configured */
    public static function guards()
    {
        $guards = self::setting( 'Guards', array() );
        return is_array( $guards ) ? $guards : array();
    }

    /**
     * Asks the guard of a source. A source without a guard is allowed.
     *
     * @param string $source
     * @return bool
     */
    public static function guardAllows( $source )
    {
        $guards = self::guards();
        $source = (string)$source;
        if ( $source === '' || !array_key_exists( $source, $guards ) )
            return true;
        $callable = trim( (string)$guards[$source] );
        if ( $callable === '' || strpos( $callable, '::' ) === false )
            return false;
        list( $class, $method ) = explode( '::', $callable, 2 );
        try
        {
            if ( !class_exists( $class ) || !is_callable( array( $class, $method ) ) )
                return false;
            return call_user_func( array( $class, $method ) ) === true;
        }
        catch ( Throwable $e )
        {
            self::log( 'guard of source ' . $source . ' failed: ' . get_class( $e ) );
            return false;
        }
    }

    /**
     * The decision for one outward delivery: '' when it may go, else the reason to record.
     *
     * @param string $source
     * @param bool $sourceAllows false unless the source passed outward => true
     * @return string '', outward_off, source_refused or guard_refused
     */
    public static function refusal( $source, $sourceAllows = true )
    {
        if ( !self::isEnabled() )
            return 'outward_off';
        if ( !$sourceAllows )
            return 'source_refused';
        if ( !self::guardAllows( $source ) )
            return 'guard_refused';
        return '';
    }

    /**
     * @param string $channel chat, sms or push
     * @return array available (bool) and reason; available when at least one transport can be built (and, for sms,
     *               a destination is set)
     */
    public static function availability( $channel )
    {
        if ( !self::isOutwardChannel( $channel ) )
            return array( 'available' => false, 'reason' => 'unknown' );
        $dsns = self::dsns( $channel );
        if ( $dsns === array() )
            return array( 'available' => false, 'reason' => 'no transport' );
        if ( $channel === 'sms' && self::smsTo() === '' )
            return array( 'available' => false, 'reason' => 'no destination' );
        $reason = '';
        foreach ( $dsns as $dsn )
        {
            $built = self::transport( $dsn );
            if ( $built['transport'] !== null )
                return array( 'available' => true, 'reason' => '' );
            $reason = $built['reason'];
        }
        return array( 'available' => false, 'reason' => $reason );
    }

    /**
     * Queues the outward delivery of an event on one channel: one pending row per usable transport, or one skipped
     * row with the reason. Never throws.
     *
     * @param expUserNotificationMessage $message
     * @param string $channel
     * @return int the number of rows queued as pending
     */
    public static function queue( expUserNotificationMessage $message, $channel )
    {
        try
        {
            // A retried event whose notifications were all stored before was posted before.
            if ( self::allDuplicates( $message ) )
                return 0;
            $refusal = self::refusal( $message->source(), $message->outwardAllowed() );
            if ( $refusal !== '' )
            {
                self::record( $message, $channel, '', 'skipped', $refusal, array() );
                return 0;
            }
            $names = array();
            foreach ( self::dsns( $channel ) as $name => $dsn )
            {
                if ( self::transport( $dsn )['transport'] !== null )
                    $names[] = (string)$name;
            }
            if ( $names === array() || ( $channel === 'sms' && self::smsTo() === '' ) )
            {
                self::record( $message, $channel, '', 'skipped', 'unavailable', array() );
                return 0;
            }
            $text = trim( self::outwardText( $message ) );
            if ( $text === '' )
            {
                self::record( $message, $channel, '', 'skipped', 'no_text', array() );
                return 0;
            }
            $payload = array( 'text' => $text );
            foreach ( $names as $name )
                self::record( $message, $channel, $name, 'pending', '', $payload );
            if ( $message->result() !== null )
                $message->result()->addQueued( count( $names ) );
            return count( $names );
        }
        catch ( Throwable $e )
        {
            self::log( 'queue on ' . $channel . ' failed: ' . get_class( $e ) );
            return 0;
        }
    }

    /**
     * Records that an outward channel of the subscription was not available when the event happened. Never throws.
     */
    public static function recordUnavailable( expUserNotificationMessage $message, $channel )
    {
        try
        {
            // The switch first: with outward delivery off, nothing would have gone out anyway.
            $reason = self::isEnabled() ? 'unavailable' : 'outward_off';
            self::record( $message, $channel, '', 'skipped', $reason, array() );
            if ( $message->result() !== null )
                $message->result()->addSkipped( null, $reason );
        }
        catch ( Throwable $e )
        {
            self::log( 'recording ' . $channel . ' failed: ' . get_class( $e ) );
        }
    }

    /**
     * Sends one pending outward row, checking the switch and the source's guard again. The row is claimed first; a
     * row another process claimed is left alone. It is stored with its new state: sent; skipped (outward_off,
     * guard_refused, unavailable, no_destination, no_text); pending (transport, to be retried); failed once
     * $maxAttempts attempts failed. Never throws.
     *
     * @param expUserNotificationDelivery $row
     * @param int|null $maxAttempts default [Delivery] MaxAttempts
     * @return string the new state, '' when the row was not a pending outward row or was claimed by another process
     */
    public static function send( expUserNotificationDelivery $row, $maxAttempts = null )
    {
        $channel = (string)$row->attribute( 'channel' );
        if ( !self::isOutwardChannel( $channel ) || $row->attribute( 'state' ) !== 'pending' )
            return '';
        try
        {
            if ( !self::claim( $row ) )
                return '';
        }
        catch ( Throwable $e )
        {
            self::log( 'claiming a row on ' . $channel . ' failed: ' . get_class( $e ) );
            return '';
        }
        try
        {
            $refusal = self::refusal( (string)$row->attribute( 'source' ) );
            if ( $refusal !== '' )
                return self::finish( $row, 'skipped', $refusal );
            $payload = $row->payloadArray();
            $text = isset( $payload['text'] ) && is_string( $payload['text'] ) ? trim( $payload['text'] ) : '';
            if ( $text === '' )
                return self::finish( $row, 'skipped', 'no_text' );
            $dsns = self::dsns( $channel );
            $name = (string)$row->attribute( 'transport' );
            $built = isset( $dsns[$name] ) ? self::transport( $dsns[$name] ) : array( 'transport' => null );
            if ( $built['transport'] === null )
                return self::finish( $row, 'skipped', 'unavailable' );
            $to = self::smsTo();
            if ( $channel === 'sms' && $to === '' )
                return self::finish( $row, 'skipped', 'no_destination' );

            $message = new expUserNotificationMessage( (string)$row->attribute( 'type' ), array(), array(),
                                                       array( 'source' => (string)$row->attribute( 'source' ),
                                                              'reference' => (string)$row->attribute( 'reference' ),
                                                              'outwardText' => $text ),
                                                       array( $channel ) );
            switch ( $channel )
            {
                case 'sms':
                    $notifierChannel = new SmsChannel( $built['transport'] );
                    break;
                case 'push':
                    $notifierChannel = new PushChannel( $built['transport'] );
                    break;
                default:
                    $notifierChannel = new ChatChannel( $built['transport'] );
            }
            $notifier = new Notifier( array( $channel => $notifierChannel ) );
            $row->setAttribute( 'attempts', (int)$row->attribute( 'attempts' ) + 1 );
            try
            {
                if ( $channel === 'sms' )
                    $notifier->send( $message, new Recipient( '', $to ) );
                else
                    $notifier->send( $message );
            }
            catch ( Throwable $e )
            {
                // The class only: a transport's message may carry the destination.
                self::log( 'sending on ' . $channel . ' failed: ' . get_class( $e ) );
                $max = $maxAttempts !== null ? (int)$maxAttempts : self::maxAttempts();
                return self::finish( $row, (int)$row->attribute( 'attempts' ) >= $max ? 'failed' : 'pending', 'transport' );
            }
            return self::finish( $row, 'sent', '' );
        }
        catch ( Throwable $e )
        {
            self::log( 'sending on ' . $channel . ' failed: ' . get_class( $e ) );
            try
            {
                return self::finish( $row, 'pending', 'error' );
            }
            catch ( Throwable $ignored )
            {
                return '';
            }
        }
    }

    /**
     * Puts outward and e-mail rows back to pending that stayed in sending longer than $seconds (the process that claimed them
     * died). Never throws.
     *
     * @param int $seconds
     * @return int the number of rows released
     */
    public static function releaseStale( $seconds = 900 )
    {
        try
        {
            $db = eZDB::instance();
            $where = "state = '" . self::STATE_SENDING . "' AND modified < " . ( time() - (int)$seconds )
                   . " AND channel IN ( '" . implode( "', '", array_merge( array_keys( self::CHANNELS ), array( 'email' ) ) ) . "' )";
            $rows = $db->arrayQuery( 'SELECT COUNT(*) AS n FROM expusernotif_delivery WHERE ' . $where );
            $count = isset( $rows[0]['n'] ) ? (int)$rows[0]['n'] : 0;
            if ( $count > 0 )
                $db->query( "UPDATE expusernotif_delivery SET state = 'pending', reason = 'stale', modified = " . time() . ' WHERE ' . $where );
            return $count;
        }
        catch ( Throwable $e )
        {
            self::log( 'releasing stale rows failed: ' . get_class( $e ) );
            return 0;
        }
    }

    /**
     * The event the type's outwardText() gets: ids, counts and a link, never a name or an address.
     *
     * @return array type, source, reference, recipientCount, data, adminUrl
     */
    public static function event( expUserNotificationMessage $message )
    {
        return array( 'type' => $message->type(),
                      'source' => $message->source(),
                      'reference' => $message->reference(),
                      'recipientCount' => count( $message->recipients() ),
                      'data' => $message->data(),
                      'adminUrl' => self::adminUrl() );
    }

    /** @return string the type's outward text of the message's event, '' when the type fails */
    public static function outwardText( expUserNotificationMessage $message )
    {
        // Not through the registry's call(): its fallback would post the unknown type's text.
        try
        {
            $text = expUserNotificationTypeRegistry::get( $message->type() )->outwardText( self::event( $message ) );
            return is_string( $text ) ? $text : '';
        }
        catch ( Throwable $e )
        {
            self::log( 'outward text of a notification type failed: ' . get_class( $e ) );
            return '';
        }
    }

    /** @return string the absolute URL of the current siteaccess, no trailing slash */
    public static function adminUrl()
    {
        $siteURL = trim( (string)eZINI::instance()->variable( 'SiteSettings', 'SiteURL' ) );
        if ( $siteURL === '' )
            return class_exists( 'expMailToken' ) ? expMailToken::baseURL() : '';
        return rtrim( preg_match( '#^https?://#i', $siteURL ) ? $siteURL : 'https://' . $siteURL, '/' );
    }

    /**
     * @param string $channel
     * @return string[] transport name => DSN, the empty ones left out
     */
    protected static function dsns( $channel )
    {
        $transports = self::setting( 'Transports', array() );
        $key = self::CHANNELS[$channel];
        $list = is_array( $transports ) && isset( $transports[$key] ) && is_array( $transports[$key] ) ? $transports[$key] : array();
        $dsns = array();
        foreach ( $list as $name => $dsn )
        {
            if ( is_string( $dsn ) && trim( $dsn ) !== '' )
                $dsns[(string)$name] = trim( $dsn );
        }
        return $dsns;
    }

    /** @return array transport (or null) and reason; never the DSN in the reason, it holds the secret */
    protected static function transport( $dsn )
    {
        try
        {
            if ( self::$transportFactory !== null )
                return array( 'transport' => call_user_func( self::$transportFactory, $dsn ), 'reason' => '' );
            return array( 'transport' => Transport::fromDsn( $dsn ), 'reason' => '' );
        }
        catch ( UnsupportedSchemeException $e )
        {
            return array( 'transport' => null, 'reason' => 'unsupported scheme' );
        }
        catch ( Throwable $e )
        {
            return array( 'transport' => null, 'reason' => 'invalid transport' );
        }
    }

    protected static function smsTo()
    {
        return trim( (string)self::setting( 'SmsTo', '' ) );
    }

    /** @return int [Delivery] MaxAttempts, 5 when unset or not positive */
    public static function maxAttempts()
    {
        if ( self::$settings !== null )
            return isset( self::$settings['MaxAttempts'] ) ? (int)self::$settings['MaxAttempts'] : self::DEFAULT_MAX_ATTEMPTS;
        $ini = eZINI::instance( 'usernotification.ini' );
        $max = $ini->hasVariable( 'Delivery', 'MaxAttempts' ) ? (int)$ini->variable( 'Delivery', 'MaxAttempts' ) : 0;
        return $max > 0 ? $max : self::DEFAULT_MAX_ATTEMPTS;
    }

    protected static function allDuplicates( expUserNotificationMessage $message )
    {
        $result = $message->result();
        if ( $result === null || $message->recipients() === array() )
            return false;
        $duplicates = array();
        foreach ( $result->skipped() as $skip )
        {
            if ( $skip['reason'] === 'duplicate' && $skip['userId'] !== null )
                $duplicates[$skip['userId']] = true;
        }
        foreach ( $message->recipients() as $userId )
        {
            if ( !isset( $duplicates[(int)$userId] ) )
                return false;
        }
        return true;
    }

    protected static function setting( $name, $default )
    {
        if ( self::$settings !== null )
            return array_key_exists( $name, self::$settings ) ? self::$settings[$name] : $default;
        $ini = eZINI::instance( 'usernotification.ini' );
        switch ( $name )
        {
            case 'Delivery':
            case 'Guards':
                return $ini->hasVariable( 'Outward', $name ) ? $ini->variable( 'Outward', $name ) : $default;
            case 'Transports':
                $transports = array();
                foreach ( self::CHANNELS as $key )
                    $transports[$key] = $ini->hasVariable( 'Transports', $key ) ? (array)$ini->variable( 'Transports', $key ) : array();
                return $transports;
            case 'SmsTo':
                return $ini->hasVariable( 'Channel_sms', 'To' ) ? $ini->variable( 'Channel_sms', 'To' ) : $default;
        }
        return $default;
    }

    protected static function record( expUserNotificationMessage $message, $channel, $transport, $state, $reason, array $payload )
    {
        $now = time();
        $siteAccess = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string)$GLOBALS['eZCurrentAccess']['name'] : '';
        $row = new expUserNotificationDelivery( array(
            'notification_id' => 0,
            'channel' => (string)$channel,
            'transport' => (string)$transport,
            'type' => $message->type(),
            'source' => $message->source(),
            'reference' => $message->reference(),
            'siteaccess' => $siteAccess,
            'payload' => $payload === array() ? '{}' : (string)json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
            'state' => $state,
            'reason' => $reason,
            'attempts' => 0,
            'created' => $now,
            'modified' => $now ) );
        $row->store();
    }

    /**
     * Moves the row from pending to sending with a token of this call and reads it back: only the call whose token
     * is stored won. A conditional UPDATE alone cannot tell, the database layer reports no affected rows.
     */
    public static function claim( expUserNotificationDelivery $row )
    {
        $db = eZDB::instance();
        $id = (int)$row->attribute( 'id' );
        $token = 'claim:' . bin2hex( random_bytes( 8 ) );
        $now = time();
        $db->query( "UPDATE expusernotif_delivery SET state = '" . self::STATE_SENDING . "', reason = '" . $token
                    . "', modified = " . $now . " WHERE id = " . $id . " AND state = 'pending'" );
        $fresh = expUserNotificationDelivery::fetch( $id );
        if ( !$fresh instanceof expUserNotificationDelivery || $fresh->attribute( 'state' ) !== self::STATE_SENDING
             || $fresh->attribute( 'reason' ) !== $token )
            return false;
        foreach ( array( 'state', 'reason', 'attempts', 'payload', 'transport', 'source', 'modified' ) as $field )
            $row->setAttribute( $field, $fresh->attribute( $field ) );
        return true;
    }

    public static function finish( expUserNotificationDelivery $row, $state, $reason )
    {
        $row->setAttribute( 'state', $state );
        $row->setAttribute( 'reason', $reason );
        $row->setAttribute( 'modified', time() );
        $row->store();
        return $state;
    }

    protected static function log( $problem )
    {
        $line = 'Outward notification: ' . substr( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', (string)$problem ), 0, 200 );
        if ( self::$logWriter !== null )
            call_user_func( self::$logWriter, $line );
        elseif ( class_exists( 'eZDebug', false ) )
            eZDebug::writeWarning( $line, __CLASS__ );
    }
}
