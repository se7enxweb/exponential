<?php
/**
 * @description Register and list OAuth clients: public clients for mobile, desktop and browser applications (PKCE, no secret) and confidential ones, with several redirect URIs
 * @alias exp:oauth:client
 *
 * File containing the exp:oauth:client command (bin/php/expoauthclient.php); guide: doc/eng-us/headless/oauth-for-apps.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expoauthclient extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_FAILED = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $cli = $this->cli();
        $this->script( array( 'description' => "Register and list the OAuth clients of the installation (Setup > oAuth admin does the same).\n" .
                                               "\n" .
                                               "./console exp:oauth:client list\n" .
                                               "./console exp:oauth:client show exponential-app\n" .
                                               "./console exp:oauth:client create --name=\"Exponential App\" --public --client-id=exponential-app \\\n" .
                                               "    --redirect-uri=earth.exponential.app:/oauth/callback --redirect-uri=http://127.0.0.1/oauth/callback\n" .
                                               "./console exp:oauth:client redirect-uris exponential-app --redirect-uri=https://app.example.com/oauth/callback\n" .
                                               "\n" .
                                               "A public client (--public) has no secret and signs users in with PKCE (S256); use it for apps on devices\n" .
                                               "and single-page web applications. A confidential client gets a secret, printed once by create.\n" .
                                               "Redirect URIs: https, http on 127.0.0.1 or [::1] (matched with any port), or a private-use scheme\n" .
                                               "in reverse domain order (com.example.app:/oauth/callback). redirect-uris replaces the whole list.\n" .
                                               "--json prints the result as JSON (the secret of a new confidential client included).\n" .
                                               "\n" .
                                               "Exit code: 0 done; 1 refused (the reasons are printed); 2 wrong arguments.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[name:][description:][public][client-id:][redirect-uri:*][owner:][json]', '[ACTION] [CLIENT_ID]',
                                   array( 'name' => 'create: the name users see when the application asks for authorization',
                                          'description' => 'create: a description',
                                          'public' => 'create: a public client, without a secret (PKCE with S256)',
                                          'client-id' => 'create: a fixed client identifier (3 to 64 of A-Z a-z 0-9 . _ -); random without it',
                                          'redirect-uri' => 'create, redirect-uris: a redirect URI; may be repeated',
                                          'owner' => 'create: the user ID of the owner (default: the administrator, 14)',
                                          'json' => 'print JSON' ) );

        $arguments = isset( $options['arguments'] ) ? array_values( (array)$options['arguments'] ) : array();
        $action = isset( $arguments[0] ) ? strtolower( trim( (string)$arguments[0] ) ) : 'list';
        $clientId = isset( $arguments[1] ) ? trim( (string)$arguments[1] ) : '';
        $json = !empty( $options['json'] );
        $uris = isset( $options['redirect-uri'] ) && $options['redirect-uri'] ? (array)$options['redirect-uri'] : array();

        // the REST tables' database and persistent session, also for show and redirect-uris (ezpRestClient::fetchByClientId())
        \expOAuthClientRegistration::session();
        switch ( $action )
        {
            case 'list':
                $rows = array();
                $session = \expOAuthClientRegistration::session();
                $q = $session->createFindQuery( 'ezpRestClient' );
                $q->where( $q->expr->eq( 'version', $q->bindValue( \ezpRestClient::STATUS_PUBLISHED ) ) );
                foreach ( $session->find( $q, 'ezpRestClient' ) as $client )
                    $rows[] = self::describe( $client );
                if ( $json )
                    $cli->output( json_encode( $rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
                else
                {
                    foreach ( $rows as $row )
                        $cli->output( sprintf( '%-34s %-12s %s (%d redirect URI%s)', $row['client_id'], $row['type'], $row['name'],
                                               count( $row['redirect_uris'] ), count( $row['redirect_uris'] ) === 1 ? '' : 's' ) );
                    $cli->output( 'PASS ' . count( $rows ) . ' client(s)' );
                }
                $this->shutdown( self::EXIT_OK );
                return;

            case 'show':
                $client = $clientId !== '' ? \ezpRestClient::fetchByClientId( $clientId ) : false;
                if ( !$client instanceof \ezpRestClient )
                {
                    $cli->error( "FAIL no client with the identifier '$clientId'" );
                    $this->shutdown( self::EXIT_FAILED );
                    return;
                }
                $this->printClient( self::describe( $client ), $json );
                $this->shutdown( self::EXIT_OK );
                return;

            case 'create':
                $result = \expOAuthClientRegistration::register( array(
                    'name' => isset( $options['name'] ) ? (string)$options['name'] : '',
                    'description' => isset( $options['description'] ) ? (string)$options['description'] : '',
                    'public' => !empty( $options['public'] ),
                    'client_id' => isset( $options['client-id'] ) ? (string)$options['client-id'] : '',
                    'redirect_uris' => $uris,
                    'owner_id' => isset( $options['owner'] ) ? (int)$options['owner'] : (int)\eZINI::instance()->variable( 'UserSettings', 'UserCreatorID' ),
                ) );
                if ( $result['errors'] )
                {
                    foreach ( $result['errors'] as $error )
                        $cli->error( "FAIL $error" );
                    $this->shutdown( self::EXIT_FAILED );
                    return;
                }
                $row = self::describe( $result['client'] );
                if ( !$result['client']->isPublic() )
                    $row['client_secret'] = $result['client']->client_secret;
                $this->printClient( $row, $json );
                if ( !$json )
                    $cli->output( 'PASS client ' . $row['client_id'] . ' registered' . ( isset( $row['client_secret'] ) ? '; keep the secret, it is shown here once' : '' ) );
                $this->shutdown( self::EXIT_OK );
                return;

            case 'redirect-uris':
                $client = $clientId !== '' ? \ezpRestClient::fetchByClientId( $clientId ) : false;
                if ( !$client instanceof \ezpRestClient )
                {
                    $cli->error( "FAIL no client with the identifier '$clientId'" );
                    $this->shutdown( self::EXIT_FAILED );
                    return;
                }
                $errors = \expOAuthClientRegistration::setRedirectUris( $client, $uris );
                if ( $errors )
                {
                    foreach ( $errors as $error )
                        $cli->error( "FAIL $error" );
                    $this->shutdown( self::EXIT_FAILED );
                    return;
                }
                $this->printClient( self::describe( $client ), $json );
                if ( !$json )
                    $cli->output( 'PASS ' . count( $client->redirectUris() ) . ' redirect URI(s) stored' );
                $this->shutdown( self::EXIT_OK );
                return;
        }

        $cli->error( 'Usage: ./console exp:oauth:client list|show|create|redirect-uris [CLIENT_ID] [options] (see --help)' );
        $this->shutdown( self::EXIT_USAGE );
    }

    /**
     * The public facts of a client: never its secret.
     *
     * @param \ezpRestClient $client
     * @return array
     */
    public static function describe( \ezpRestClient $client )
    {
        return array( 'client_id' => (string)$client->client_id,
                      'name' => (string)$client->name,
                      'type' => $client->isPublic() ? 'public' : 'confidential',
                      'redirect_uris' => $client->redirectUris(),
                      'owner_id' => (int)$client->owner_id,
                      'created' => (int)$client->created );
    }

    private function printClient( array $row, $json )
    {
        $cli = $this->cli();
        if ( $json )
        {
            $cli->output( json_encode( $row, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
            return;
        }
        $cli->output( 'client_id:     ' . $row['client_id'] );
        if ( isset( $row['client_secret'] ) )
            $cli->output( 'client_secret: ' . $row['client_secret'] );
        $cli->output( 'name:          ' . $row['name'] );
        $cli->output( 'type:          ' . $row['type'] );
        foreach ( $row['redirect_uris'] as $uri )
            $cli->output( 'redirect_uri:  ' . $uri );
    }
}

}
