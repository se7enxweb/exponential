<?php
/**
 * File containing the expOAuthClientRegistration class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package oauth
 */

/**
 * Registering an OAuth client (ezprest_clients), the same way from the administration (oauthadmin/edit) and from the
 * console (exp:oauth:client): a confidential client gets a random secret, a public client none; the client
 * identifier is random unless one is given (a public application that is the same on every site, such as the
 * Exponential App, uses a fixed one: exponential-app); the redirect URIs are checked by expOAuthRedirectUri.
 *
 * @since 6.0.15
 */
class expOAuthClientRegistration
{
    /** A client identifier given by hand: 3 to 64 letters, digits, dots, hyphens or underscores */
    const CLIENT_ID_PATTERN = '/^[A-Za-z0-9._\-]{3,64}\z/';

    /**
     * The persistent session of the REST tables, also outside a REST request (the console, an extension's setup
     * page): there nothing has registered the lazy initialisation of the database and the session yet, and
     * ezcPersistentSessionInstance::get() died with "Could not find the persistent session: no name provided".
     *
     * @return ezcPersistentSession
     */
    public static function session()
    {
        ezpRestDbConfig::registerCallbacks();
        return ezcPersistentSessionInstance::get();
    }

    /**
     * @return string a random client identifier (32 hexadecimal characters)
     */
    public static function randomClientId()
    {
        return bin2hex( random_bytes( 16 ) );
    }

    /**
     * @return string a random client secret (64 hexadecimal characters)
     */
    public static function randomSecret()
    {
        return bin2hex( random_bytes( 32 ) );
    }

    /**
     * Checks the form of a client identifier given by hand (no database).
     *
     * @param mixed $clientId
     * @return string|null null when the form is right, otherwise the reason
     */
    public static function checkClientIdFormat( $clientId )
    {
        if ( !is_string( $clientId ) || !preg_match( self::CLIENT_ID_PATTERN, $clientId ) )
            return 'The client identifier must have 3 to 64 letters, digits, dots, hyphens or underscores.';
        return null;
    }

    /**
     * Checks a client identifier given by hand: its form, and that no other client has it.
     *
     * @param mixed $clientId
     * @return string|null null when it may be used, otherwise the reason
     */
    public static function checkClientId( $clientId )
    {
        $problem = self::checkClientIdFormat( $clientId );
        if ( $problem !== null )
            return $problem;
        self::session();
        if ( ezpRestClient::fetchByClientId( $clientId ) instanceof ezpRestClient )
            return "Another application has the client identifier $clientId.";
        return null;
    }

    /**
     * Registers a client.
     *
     * @param array $data name, description, public (bool), client_id ('' for a random one), redirect_uris (string[]),
     *                    owner_id
     * @return array array( 'client' => ezpRestClient|null, 'errors' => string[] ); the secret of a confidential client
     *               is in client->client_secret and shown once
     */
    public static function register( array $data )
    {
        $name = isset( $data['name'] ) ? trim( (string)$data['name'] ) : '';
        $public = !empty( $data['public'] );
        $clientId = isset( $data['client_id'] ) ? trim( (string)$data['client_id'] ) : '';
        $uris = expOAuthRedirectUri::parseList( isset( $data['redirect_uris'] ) ? (array)$data['redirect_uris'] : array() );

        $errors = array();
        if ( $name === '' )
            $errors[] = 'Give the application a name.';
        if ( strlen( $name ) > 100 )
            $errors[] = 'The name is longer than 100 characters.';
        foreach ( expOAuthRedirectUri::validateList( $uris, $public ) as $problem )
            $errors[] = $problem;
        if ( $clientId !== '' )
        {
            $problem = self::checkClientId( $clientId );
            if ( $problem !== null )
                $errors[] = $problem;
        }
        if ( $errors )
            return array( 'client' => null, 'errors' => $errors );

        $client = new ezpRestClient();
        $client->name = $name;
        $client->description = isset( $data['description'] ) ? (string)$data['description'] : '';
        $client->client_id = $clientId !== '' ? $clientId : self::randomClientId();
        $client->client_secret = $public ? '' : self::randomSecret();
        $client->setRedirectUris( $uris );
        $client->owner_id = isset( $data['owner_id'] ) ? (int)$data['owner_id'] : 0;
        $client->created = time();
        $client->updated = time();
        $client->version = ezpRestClient::STATUS_PUBLISHED;

        self::session()->save( $client );
        return array( 'client' => $client, 'errors' => array() );
    }

    /**
     * Replaces the redirect URIs of a client.
     *
     * @param ezpRestClient $client
     * @param string[] $uris
     * @return string[] the problems; empty when the list was stored
     */
    public static function setRedirectUris( ezpRestClient $client, array $uris )
    {
        $uris = expOAuthRedirectUri::parseList( $uris );
        $errors = expOAuthRedirectUri::validateList( $uris, $client->isPublic() );
        if ( $errors )
            return $errors;
        $client->setRedirectUris( $uris );
        $client->updated = time();
        self::session()->update( $client );
        return array();
    }
}
