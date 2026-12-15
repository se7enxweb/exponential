<?php
/**
 * File containing the session handler adapter
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package lib
 */

/**
 * Gives an ezpSessionHandler to PHP as an object implementing SessionHandlerInterface.
 *
 * session_set_save_handler() with six separate callbacks is deprecated since PHP 8.4; the object form
 * works on every PHP version Exponential supports (8.0 and later). Each method passes the call on to
 * the handler unchanged, so handlers (including those of extensions that inherit
 * ezpSessionHandler::setSaveHandler()) keep their open/close/read/write/destroy/gc methods as they are.
 *
 * create_sid() and validateId() are there for PHP 8.6, which deprecates a handler class without them.
 *
 * The methods carry #[\ReturnTypeWillChange] instead of return types: the interface has tentative return
 * types since PHP 8.1, and the handlers return what they always returned (gc() returns a bool).
 *
 * @package lib
 * @subpackage ezsession
 */
class ezpSessionHandlerAdapter implements SessionHandlerInterface
{
    /**
     * @param ezpSessionHandler $handler
     */
    public function __construct( ezpSessionHandler $handler )
    {
        $this->handler = $handler;
    }

    /**
     * @return ezpSessionHandler
     */
    public function handler()
    {
        return $this->handler;
    }

    #[\ReturnTypeWillChange]
    public function open( $savePath, $sessionName )
    {
        return $this->handler->open( $savePath, $sessionName );
    }

    #[\ReturnTypeWillChange]
    public function close()
    {
        return $this->handler->close();
    }

    #[\ReturnTypeWillChange]
    public function read( $sessionId )
    {
        return $this->handler->read( $sessionId );
    }

    #[\ReturnTypeWillChange]
    public function write( $sessionId, $sessionData )
    {
        return $this->handler->write( $sessionId, $sessionData );
    }

    #[\ReturnTypeWillChange]
    public function destroy( $sessionId )
    {
        return $this->handler->destroy( $sessionId );
    }

    #[\ReturnTypeWillChange]
    public function gc( $maxLifeTime )
    {
        return $this->handler->gc( $maxLifeTime );
    }

    /**
     * A new session ID.
     *
     * PHP 8.6 deprecates a SessionHandlerInterface class without create_sid() and validateId() (both move into
     * the interface in PHP 9.0). PHP calls them on every version once a handler has them, so they keep what PHP
     * did without them: an ID of session.sid_length characters (32 by default) of
     * session.sid_bits_per_character bits each (4 by default, hexadecimal), as PHP's own generator makes it, or
     * the handler's own create_sid() when it has one.
     *
     * @return string
     */
    public function create_sid()
    {
        if ( method_exists( $this->handler, 'create_sid' ) )
        {
            return $this->handler->create_sid();
        }
        return self::newSessionId();
    }

    /**
     * Whether $sessionId may be used (with session.use_strict_mode, on by default since PHP 8.6).
     *
     * The handlers accept every ID, as before: PHP 8.5 and older did not ask the adapter, so every ID was read
     * as it came. A handler can decide for itself with its own validateId().
     *
     * @param string $sessionId
     * @return bool
     */
    public function validateId( $sessionId )
    {
        if ( method_exists( $this->handler, 'validateId' ) )
        {
            return (bool)$this->handler->validateId( $sessionId );
        }
        return true;
    }

    /**
     * A random session ID made the way PHP makes one: session.sid_length characters of
     * session.sid_bits_per_character bits (4: 0-9a-f, 5: 0-9a-v, 6: 0-9a-zA-Z,-).
     *
     * @return string
     */
    public static function newSessionId()
    {
        $length = (int)ini_get( 'session.sid_length' );
        $bits = (int)ini_get( 'session.sid_bits_per_character' );
        if ( $length < 22 || $length > 256 )
        {
            $length = 32;
        }
        if ( $bits < 4 || $bits > 6 )
        {
            $bits = 4;
        }
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ,-';
        $mask = ( 1 << $bits ) - 1;
        $id = '';
        foreach ( str_split( random_bytes( $length ) ) as $byte )
        {
            $id .= $alphabet[ord( $byte ) & $mask];
        }
        return $id;
    }

    /**
     * @var ezpSessionHandler
     */
    private $handler;
}
?>
