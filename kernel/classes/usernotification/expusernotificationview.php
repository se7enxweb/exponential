<?php
/**
 * File containing the expUserNotificationView class.
 *
 * What one viewer may see of the content a notification is about. The state of an object is 'none' (the notification
 * has no content object), 'gone' (the object does not exist any more), 'hidden' (it exists but the viewer may not read
 * it) or 'readable'. A name is only loaded for a readable object. Anything unclear counts as 'hidden'.
 *
 * Both lookups can be injected (callables), so a type can be tested without a database.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expUserNotificationView
{
    const STATE_NONE = 'none';
    const STATE_GONE = 'gone';
    const STATE_HIDDEN = 'hidden';
    const STATE_READABLE = 'readable';

    protected $viewerId;
    protected $stateResolver;
    protected $nameResolver;
    protected $states = array();

    /**
     * @param int $viewerId the user the texts are made for
     * @param callable|null $stateResolver function( int $objectId, int $viewerId ): 'gone'|'hidden'|'readable'
     * @param callable|null $nameResolver function( int $objectId ): string|null
     */
    public function __construct( $viewerId, $stateResolver = null, $nameResolver = null )
    {
        $this->viewerId = (int)$viewerId;
        $this->stateResolver = $stateResolver !== null ? $stateResolver : array( __CLASS__, 'kernelState' );
        $this->nameResolver = $nameResolver !== null ? $nameResolver : array( __CLASS__, 'kernelName' );
    }

    public function viewerId()
    {
        return $this->viewerId;
    }

    /** @return string one of the STATE_ constants */
    public function state( $objectId )
    {
        $objectId = (int)$objectId;
        if ( $objectId <= 0 )
            return self::STATE_NONE;
        if ( !isset( $this->states[$objectId] ) )
        {
            try
            {
                $state = call_user_func( $this->stateResolver, $objectId, $this->viewerId );
            }
            catch ( Throwable $e )
            {
                $state = self::STATE_HIDDEN;
            }
            if ( !in_array( $state, array( self::STATE_GONE, self::STATE_HIDDEN, self::STATE_READABLE ), true ) )
                $state = self::STATE_HIDDEN;
            $this->states[$objectId] = $state;
        }
        return $this->states[$objectId];
    }

    /** @return string|null the name of the object, null unless it exists and the viewer may read it */
    public function objectName( $objectId )
    {
        if ( $this->state( $objectId ) !== self::STATE_READABLE )
            return null;
        try
        {
            $name = call_user_func( $this->nameResolver, (int)$objectId );
        }
        catch ( Throwable $e )
        {
            return null;
        }
        return is_string( $name ) && $name !== '' ? $name : null;
    }

    /** @return bool whether a link to the object may be shown */
    public function mayLink( $objectId )
    {
        return $this->state( $objectId ) === self::STATE_READABLE;
    }

    /** @return string a note for a gone or hidden object, an empty string otherwise */
    public function stateNote( $objectId )
    {
        switch ( $this->state( $objectId ) )
        {
            case self::STATE_GONE:
                return ezpI18n::tr( 'kernel/usernotification', 'The content no longer exists.' );
            case self::STATE_HIDDEN:
                return ezpI18n::tr( 'kernel/usernotification', 'You may no longer read this content.' );
        }
        return '';
    }

    /** @return string default state lookup, through the content kernel */
    public static function kernelState( $objectId, $viewerId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        // A trashed object (archived, no main node) counts as gone.
        if ( !$object instanceof eZContentObject
             || (int)$object->attribute( 'status' ) === eZContentObject::STATUS_ARCHIVED
             || (int)$object->mainNodeID() === 0 )
            return self::STATE_GONE;
        return $object->checkAccess( 'read', false, false, false, false, (int)$viewerId ) ? self::STATE_READABLE : self::STATE_HIDDEN;
    }

    /** @return string|null default name lookup, through the content kernel */
    public static function kernelName( $objectId )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( !$object instanceof eZContentObject
             || (int)$object->attribute( 'status' ) === eZContentObject::STATUS_ARCHIVED
             || (int)$object->mainNodeID() === 0 )
            return null;
        return $object->name();
    }
}
