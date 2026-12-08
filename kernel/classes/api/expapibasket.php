<?php
/**
 * The baskets of the API set commerce (doc/eng-us/headless/commerce.md, "Basket"). Exponential keeps a basket per
 * session (eZBasket, ezbasket.session_id); the API signs in without a session, so its baskets belong to
 *
 *   an anonymous client  by a basket token: "<32 hex id>.<32 hex signature>", made by commerce.basket.create and sent
 *                         back in the header X-Exponential-Basket;
 *   a signed-in user     by the user: one API basket per user, whatever key or token signs in.
 *
 * Each API basket has a session row of its own (ezsession, empty data, the user's id), whose key is derived from the
 * token or the user with the secret api_basket_signing and never handed out (user_hash api-basket). The rest of the
 * shop then treats it as any basket: the add-to-basket and checkout operations and workflows run unchanged. A basket
 * expires like every other one: each use moves its session's expiration to now + site.ini [Session] SessionTimeout,
 * and the basket cleanup removes a basket whose session expired (cleanupExpired(), also with the PHP session handler,
 * whose sessions have no rows).
 *
 * The request's basket is also the shop's current basket for the rest of the request (eZBasket::setSessionKeyOverride()),
 * so the add-to-basket and checkout operations and their workflows, which ask for the current basket, use it.
 *
 * When a signed-in request also sends a basket token, the token's lines move into the user's basket and the token's
 * basket is removed (a sign-in after shopping anonymously).
 *
 * A request through the session end point graphql/query (expGraphQLContext::$webSession) works on the basket of the
 * visitor's own web session instead, the one the site's shop pages show, signed in or not: reading it needs only the
 * session (without one, or without a basket yet, the basket is empty and nothing is created); a change needs the
 * form token of the session as well (header X-CSRF-Token), as the shop's forms do. Basket tokens are not used there.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiBasket
{
    /** The secret that signs basket tokens and derives the session keys */
    const SECRET = 'api_basket_signing';

    /** The user_hash of the session rows of API baskets: the cleanup finds them by it */
    const MARK = 'api-basket';

    /** The request header of a basket token */
    const HEADER = 'X-Exponential-Basket';

    /** @var string|null tests: the key instead of the secret store */
    public static $key = null;

    /** @var string|null tests: the token instead of the request header */
    public static $requestToken = null;

    /**
     * @param bool $create make the key when there is none
     * @return string
     * @throws expApiProblem 503 without a secret store
     */
    protected static function key( $create = true )
    {
        if ( self::$key !== null )
            return self::$key;
        $key = class_exists( 'expSecrets' ) ? expSecrets::get( self::SECRET ) : null;
        if ( ( $key === null || $key === '' ) && $create && class_exists( 'expSecrets' ) )
        {
            $key = bin2hex( random_bytes( 32 ) );
            expSecrets::set( self::SECRET, $key, 'api', 'Signs the basket tokens of the API set commerce' );
        }
        if ( $key === null || $key === '' )
            throw new expApiProblem( 503, 'There is no secret store for the basket tokens.' );
        return (string)$key;
    }

    /**
     * @return string a new basket token
     */
    public static function newToken()
    {
        $id = bin2hex( random_bytes( 16 ) );
        return $id . '.' . substr( hash_hmac( 'sha256', 'token:' . $id, self::key() ), 0, 32 );
    }

    /**
     * @param string $token
     * @return string|null the token's id when its signature holds
     */
    public static function tokenId( $token )
    {
        if ( !is_string( $token ) || !preg_match( '/^([0-9a-f]{32})\.([0-9a-f]{32})$/', $token, $m ) )
            return null;
        return hash_equals( substr( hash_hmac( 'sha256', 'token:' . $m[1], self::key() ), 0, 32 ), $m[2] ) ? $m[1] : null;
    }

    /**
     * @return string the session key of a token's basket (32 hex, never handed out)
     */
    public static function tokenSessionKey( $tokenId )
    {
        return substr( hash_hmac( 'sha256', 'basket:' . $tokenId, self::key() ), 0, 32 );
    }

    /**
     * @return string the session key of a user's API basket
     */
    public static function userSessionKey( $userId )
    {
        return substr( hash_hmac( 'sha256', 'user:' . (int)$userId, self::key() ), 0, 32 );
    }

    /**
     * @return string|null the basket token of the request (the header), when it has one
     */
    public static function requestToken()
    {
        if ( self::$requestToken !== null )
            return self::$requestToken;
        $name = 'HTTP_' . strtoupper( str_replace( '-', '_', self::HEADER ) );
        return isset( $_SERVER[$name] ) && is_string( $_SERVER[$name] ) && $_SERVER[$name] !== '' ? trim( $_SERVER[$name] ) : null;
    }

    /**
     * Keeps the session row of a basket alive: expiration now + SessionTimeout.
     */
    public static function touch( $sessionKey, $userId )
    {
        $db = eZDB::instance();
        $key = $db->escapeString( (string)$sessionKey );
        $expires = time() + (int)eZINI::instance()->variable( 'Session', 'SessionTimeout' );
        $rows = $db->arrayQuery( "SELECT session_key FROM ezsession WHERE session_key='$key'" );
        if ( is_array( $rows ) && $rows )
            $db->query( "UPDATE ezsession SET expiration_time=" . (int)$expires . " WHERE session_key='$key'" );
        else
            $db->query( "INSERT INTO ezsession ( session_key, expiration_time, data, user_id, user_hash ) VALUES ( '$key', " . (int)$expires . ", '', " . (int)$userId . ", '" . self::MARK . "' )" );
    }

    /**
     * The basket of a session key, as eZBasket::currentBasket() picks it: not attached to an order, or attached to the
     * temporary order of a running checkout.
     *
     * @return eZBasket|null
     */
    public static function fetch( $sessionKey )
    {
        foreach ( (array)eZPersistentObject::fetchObjectList( eZBasket::definition(), null, array( 'session_id' => (string)$sessionKey ), array( 'id' => 'desc' ) ) as $basket )
        {
            $orderId = (int)$basket->attribute( 'order_id' );
            if ( $orderId === 0 )
                return $basket;
            $order = eZOrder::fetch( $orderId );
            if ( !$order instanceof eZOrder )
            {
                $basket->setAttribute( 'order_id', 0 );
                $basket->store();
                return $basket;
            }
            if ( $order->attribute( 'is_temporary' ) )
                return $basket;
        }
        return null;
    }

    /**
     * @return eZBasket a new, empty basket of a session key
     */
    public static function create( $sessionKey )
    {
        $db = eZDB::instance();
        $db->begin();
        $collection = eZProductCollection::create();
        $collection->store();
        $basket = new eZBasket( array( 'session_id' => (string)$sessionKey, 'productcollection_id' => $collection->attribute( 'id' ) ) );
        $basket->store();
        $db->commit();
        return $basket;
    }

    /**
     * Moves the lines of one basket into another and removes the first (with its session row).
     */
    public static function merge( eZBasket $from, eZBasket $into )
    {
        if ( (int)$from->attribute( 'id' ) === (int)$into->attribute( 'id' ) )
            return;
        $db = eZDB::instance();
        $db->begin();
        $target = (int)$into->attribute( 'productcollection_id' );
        foreach ( (array)eZProductCollectionItem::fetchList( array( 'productcollection_id' => (int)$from->attribute( 'productcollection_id' ) ) ) as $item )
        {
            $item->setAttribute( 'productcollection_id', $target );
            $item->store();
        }
        $key = $db->escapeString( (string)$from->attribute( 'session_id' ) );
        $collection = eZProductCollection::fetch( (int)$from->attribute( 'productcollection_id' ) );
        if ( $collection instanceof eZProductCollection )
            $collection->remove();
        $from->remove();
        $db->query( "DELETE FROM ezsession WHERE session_key='$key' AND user_hash='" . self::MARK . "'" );
        $db->commit();
    }

    /**
     * The basket of an API request.
     *
     * @param expApiOperationCall $call
     * @param bool $create make one when there is none (a signed-in user; an anonymous client needs its token first)
     * @return array( eZBasket|null, string|null the token of an anonymous basket )
     * @throws expApiProblem 401 basket_token_required, 404 for a token whose basket is gone
     */
    public static function forCall( expApiOperationCall $call, $create )
    {
        if ( $call->context instanceof expGraphQLContext && $call->context->webSession )
            return self::forWebSession( $call, $create );
        $token = self::requestToken();
        $tokenId = $token !== null ? self::tokenId( $token ) : null;
        if ( $token !== null && $tokenId === null )
            throw new expApiProblem( 401, 'The basket token is not valid.', 'basket_token_invalid' );
        $signedIn = !$call->public && !$call->user->isAnonymous();
        if ( $signedIn )
        {
            $userId = (int)$call->user->attribute( 'contentobject_id' );
            $key = self::userSessionKey( $userId );
            $basket = self::fetch( $key );
            $tokenBasket = $tokenId !== null ? self::fetch( self::tokenSessionKey( $tokenId ) ) : null;
            if ( !$basket && ( $create || $tokenBasket ) )
                $basket = self::create( $key );
            if ( $basket && $tokenBasket && !(int)$tokenBasket->attribute( 'order_id' ) )
                self::merge( $tokenBasket, $basket );
            if ( $basket )
            {
                self::touch( $key, $userId );
                eZBasket::setSessionKeyOverride( $key );
            }
            return array( $basket, null );
        }
        if ( $tokenId === null )
        {
            if ( $create )
                throw new expApiProblem( 401, 'An anonymous basket needs its token: commerce.basket.create, then the header ' . self::HEADER . '.', 'basket_token_required' );
            return array( null, null );
        }
        $key = self::tokenSessionKey( $tokenId );
        $basket = self::fetch( $key );
        if ( !$basket )
            throw new expApiProblem( 404, 'The basket of this token is gone (expired or checked out): make a new one.', 'basket_gone' );
        self::touch( $key, (int)$call->user->attribute( 'contentobject_id' ) );
        eZBasket::setSessionKeyOverride( $key );
        return array( $basket, $token );
    }

    /**
     * What a request of the web session may do with the session's basket.
     *
     * @param bool $hasSession the visitor sent the session cookie and the session runs
     * @param bool $create the operation changes the basket (or makes one)
     * @param bool $formTokenChecked the request sent the form token of the session
     * @return string none (no session, or a read: answered without a basket of the session), read, write, or
     *                form_token (a change without the form token: refused)
     */
    public static function webSessionAccess( $hasSession, $create, $formTokenChecked )
    {
        if ( $create )
            return $hasSession && $formTokenChecked ? 'write' : 'form_token';
        return $hasSession ? 'read' : 'none';
    }

    /**
     * The basket of the visitor's web session (a request through graphql/query).
     *
     * @return array( eZBasket|null, null )
     * @throws expApiProblem 403 form_token for a change without the form token of the session
     */
    protected static function forWebSession( expApiOperationCall $call, $create )
    {
        $hasSession = eZSession::hasStarted() && (string)session_id() !== '';
        $access = self::webSessionAccess( $hasSession, $create, (bool)$call->context->formTokenChecked );
        if ( $access === 'form_token' )
            throw new expApiProblem( 403, 'A change to the basket of the session needs the form token of the session (header X-CSRF-Token).', 'form_token' );
        if ( $access === 'none' )
            return array( null, null );
        // reading never makes a basket: only a session that has one gets it
        if ( $access === 'read' && !eZBasket::fetch( (string)session_id() ) instanceof eZBasket )
            return array( null, null );
        $basket = eZBasket::currentBasket();
        return array( $basket instanceof eZBasket ? $basket : null, null );
    }

    /**
     * Removes the API baskets whose session expired, with their session rows (the basket cleanup cronjob calls it):
     * with the database session handler the session cleanup removes such rows too, with the PHP handler nothing else
     * does. A basket attached to an order (a completed checkout) stays with the order.
     *
     * @param int $now
     * @return int baskets removed
     */
    public static function cleanupExpired( $now )
    {
        $db = eZDB::instance();
        $rows = $db->arrayQuery( "SELECT session_key FROM ezsession WHERE user_hash='" . self::MARK . "' AND expiration_time < " . (int)$now );
        $removed = 0;
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $key = (string)$row['session_key'];
            $db->begin();
            foreach ( (array)eZPersistentObject::fetchObjectList( eZBasket::definition(), null, array( 'session_id' => $key ) ) as $basket )
            {
                $orderId = (int)$basket->attribute( 'order_id' );
                $order = $orderId ? eZOrder::fetch( $orderId ) : null;
                if ( $order instanceof eZOrder && !$order->attribute( 'is_temporary' ) )
                    continue;
                if ( $order instanceof eZOrder )
                    $order->purge( false );
                $collection = eZProductCollection::fetch( (int)$basket->attribute( 'productcollection_id' ) );
                if ( $collection instanceof eZProductCollection )
                {
                    foreach ( (array)eZProductCollectionItem::fetchList( array( 'productcollection_id' => (int)$collection->attribute( 'id' ) ) ) as $item )
                        $item->remove();
                    $collection->remove();
                }
                $basket->remove();
                $removed++;
            }
            $db->query( "DELETE FROM ezsession WHERE session_key='" . $db->escapeString( $key ) . "' AND user_hash='" . self::MARK . "'" );
            $db->commit();
        }
        return $removed;
    }

    /**
     * A new basket for an anonymous client.
     *
     * @return array( eZBasket, string token )
     */
    public static function createForToken( $userId )
    {
        $token = self::newToken();
        $key = self::tokenSessionKey( self::tokenId( $token ) );
        $basket = self::create( $key );
        self::touch( $key, $userId );
        eZBasket::setSessionKeyOverride( $key );
        return array( $basket, $token );
    }
}

?>
