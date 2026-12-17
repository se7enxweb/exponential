<?php
/**
 * File containing the ezpRestClient class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Persistent object class representing a REST application.
 */
class ezpRestClient
{
    public $id = null;

    /**
     * Application name
     * @var string
     */
    public $name = null;

    /**
     * Application description
     * @var string
     */
    public $description = null;

    /**
     * Application client ID, as used over oAuth to authentify the application
     * @var string
     */
    public $client_id = null;

    /**
     * Application client secret, as used over oAuth to authentify the application
     * @var string
     */
    public $client_secret = null;

    /**
     * Application client endpoint URI. Used to validate the redirection URI requested by the authorize call.
     * @var string
     */
    public $endpoint_uri = null;

    /**
     * The redirect URIs of the application, one per line (6.0.15). endpoint_uri keeps the first one for code that
     * reads it. Empty for an application stored before the list existed: its endpoint_uri is its only redirect URI.
     * @see expOAuthRedirectUri
     * @var string
     */
    public $redirect_uris = null;

    /**
     * ID of the eZ Publish user who owns the application
     * @var int
     */
    public $owner_id = null;

    /**
     * Application creation date, as a unix timestamp
     * @var int
     */
    public $created = null;

    /**
     * Application update date, as a unix timestamp
     * @var int
     */
    public $updated = null;

    /**
     * Application version, used to pre-create a draft when first creation a new application.
     * @var int
     */
    public $version = null;

    /**
     * Cached owner for _owner(); false means "not fetched". Not part of getState().
     * @var eZUser|null|false
     */
    private $ownerCache = false;

    /**
     * owner_id the cached owner was fetched for
     * @var int|null
     */
    private $ownerCacheId = null;

    public function getState()
    {
        $result = array();
        $result['id'] = $this->id;
        $result['name'] = $this->name;
        $result['description'] = $this->description;
        $result['client_id'] = $this->client_id;
        $result['client_secret'] = $this->client_secret;
        $result['endpoint_uri'] = $this->endpoint_uri;
        $result['redirect_uris'] = $this->redirect_uris;
        $result['owner_id'] = $this->owner_id;
        $result['created'] = $this->created;
        $result['updated'] = $this->updated;
        $result['version'] = $this->version;
        return $result;
    }

    public function setState( array $properties )
    {
        foreach( $properties as $key => $value )
        {
            $this->$key = $value;
        }
    }

    /**
     * eZPersistentObject wrapper method
     * @param string $attributeName
     * @return mixed
     */
    public function attribute( $attributeName )
    {
        if ( property_exists( $this, $attributeName ) )
            return $this->$attributeName;
        elseif ( $this->__isset( $attributeName ) )
            return $this->__get( $attributeName );
        else
            eZDebug::writeError( "Attribute '$attributeName' does not exist", __METHOD__ );
    }

    /**
     * eZPersistentObject wrapper method
     * @param string $attributeName
     * @return bool
     */
    public function hasAttribute( $attributeName )
    {
        return property_exists( $this, $attributeName ) or $this->__isset( $attributeName );
    }

    /**
     * eZPersistentObject wrapper method:
     * handles "function attributes"
     * @param string $propertyName
     * @return mixed
     */
    public function __get( $propertyName )
    {
        switch( $propertyName )
        {
            case 'owner':
            {
                return $this->_owner();
            } break;

            case 'redirect_uri_list':
                return $this->redirectUris();

            case 'is_public':
                return $this->isPublic();

            default:
                throw new ezcBasePropertyNotFoundException( $propertyName );
        }
    }

    /**
     * Returns the eZUser who owns the object
     * @return eZUser
     */
    protected function _owner()
    {
        // Cached per instance (and per owner_id), not in a method static: a
        // method static is shared by every ezpRestClient object and, under a
        // persistent worker, by every request, so it returned the first
        // client's owner for all later clients.
        if ( $this->ownerCache === false || $this->ownerCacheId !== $this->owner_id )
        {
            $this->ownerCache = eZUser::fetch( $this->owner_id );
            $this->ownerCacheId = $this->owner_id;
        }

        return $this->ownerCache;
    }

    public function __isset( $propertyName )
    {
        return in_array( $propertyName, array( 'owner', 'redirect_uri_list', 'is_public' ) );
    }

    /**
     * Validates an authorization request by an application using the ID, redirection URI and secret if provided.
     *
     * @var string $clientId
     * @var string $endPointUri
     * @var string $clientSecret
     *
     * @return bool True if the app is valid, false if it isn't
     * @todo Enhance the return variable, as several status would be required. Exceptions, or constants ?
     */
    public static function authorizeApplication( $clientId, $endPointUri, $clientSecret = null )
    {
        $client = self::fetchByClientId( $clientId );

        // no client found with this ID
        if ( $client === false )
            return false;

        if ( $clientSecret !== null && !$client->validateSecret( $clientSecret ) )
            return false;

        // a client stored with an empty end point and no list accepts any address, as before 6.0.15; otherwise the
        // address must be one of its redirect URIs
        $open = $client->endpoint_uri === '' && ( $client->redirect_uris === null || $client->redirect_uris === '' );
        if ( !$open && !$client->isEndPointValid( $endPointUri ) )
            return false;

        return true;
    }

    /**
     * Fetches a rest application using a client Id
     * @param string $clientId
     * @return ezpRestClient
     */
    public static function fetchByClientId( $clientId )
    {
        $session = ezcPersistentSessionInstance::get();

        $q = $session->createFindQuery( __CLASS__ );
        $q->where( $q->expr->eq( 'client_id', $q->bindValue( $clientId ) ) );
        $results = $session->find( $q, __CLASS__ );
        if ( count( $results ) != 1 )
            return false;
        else
            return array_shift( $results );
    }

    /**
     * Convenience method to validate a client secret.
     *
     * @param  $secret
     * @return bool
     */
    public function validateSecret( $secret )
    {
        // constant time: the comparison must not tell how much of a guessed secret was right
        return is_string( $secret ) && is_string( $this->client_secret ) && $this->client_secret !== ''
               && hash_equals( $this->client_secret, $secret );
    }

    /**
     * Checks if this application has been authorized by the current user
     *
     * @param mixed $scope The requested security scope
     * @param eZUser $user The user to check authorization for. Will check for current user if not given.
     *
     * @return bool
     *
     * @todo Handle non-authorization using
     */
    public function isAuthorizedByUser( $scope, $user = null )
    {
        if ( $user === null )
            $user = eZUser::currentUser();

        if ( !$user->isRegistered() )
            throw new Exception( "Anonymous user can not authorize an application" );

        $authorized = ezpRestAuthorizedClient::fetchForClientUser( $this, $user );
        return ( $authorized instanceof ezpRestAuthorizedClient );
    }

    /**
     * Authorizes this application for a user
     * @param eZUser $user
     * @return void
     */
    public function authorizeFor( $user = null )
    {
        $authorization = new ezpRestAuthorizedClient();
        $authorization->rest_client_id = $this->id;
        $authorization->user_id = $user->attribute( 'contentobject_id' );
        // when the user authorized the application, shown on its page in the administration
        $authorization->created = time();

        $session = ezcPersistentSessionInstance::get();
        $session->save( $authorization );
    }

    /**
     * Validates the redirect URI of a request against the ones registered for the client: the same string, or for a
     * public client an http address on a loopback IP (127.0.0.1, [::1]) with any port (RFC 8252, section 7.3).
     *
     * @param string $endPointUri
     *
     * @return bool true if the URI is valid, false otherwise
     * @see expOAuthRedirectUri::matches()
     */
    public function isEndPointValid( $endPointUri )
    {
        return expOAuthRedirectUri::matches( $endPointUri, $this->redirectUris(), $this->isPublic() );
    }

    /**
     * The redirect URIs registered for the client: its list, or the single end point of a client stored before
     * 6.0.15.
     *
     * @return string[]
     */
    public function redirectUris()
    {
        return expOAuthRedirectUri::registered( $this->redirect_uris, $this->endpoint_uri );
    }

    /**
     * Stores a list of redirect URIs: the list, and its first entry as endpoint_uri for code written before 6.0.15.
     *
     * @param string[] $uris
     */
    public function setRedirectUris( array $uris )
    {
        $uris = expOAuthRedirectUri::parseList( $uris );
        $this->redirect_uris = expOAuthRedirectUri::formatList( $uris );
        // endpoint_uri is 200 characters wide: a longer first entry is matched through the list only
        $first = $uris ? $uris[0] : '';
        $this->endpoint_uri = strlen( $first ) <= 200 ? $first : '';
    }

    /**
     * A public client has no client secret (a native, mobile or browser application, RFC 6749 section 2.1). It must
     * use PKCE with S256; see expOAuthClientPolicy.
     *
     * @return bool
     */
    public function isPublic()
    {
        return expOAuthPkce::isPublicClient( $this );
    }

    const STATUS_DRAFT = 1;
    const STATUS_PUBLISHED = 0;
}
?>
