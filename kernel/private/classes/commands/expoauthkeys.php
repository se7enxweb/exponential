<?php
/**
 * @description The keys OpenID Connect signs ID tokens with: list them, rotate the active key (the old one stays published for the grace period) or remove expired ones; a dry run unless --apply
 * @alias exp:oauth:keys
 *
 * File containing the exp:oauth:keys command (bin/php/expoauthkeys.php); guide: doc/eng-us/headless/openid-connect.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expoauthkeys extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_FAILED = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $cli = $this->cli();
        $this->script( array( 'description' => "The keys OpenID Connect signs ID tokens with (rest.ini [OpenIDConnectSettings]).\n" .
                                               "They are kept in the secret store (Setup > Secrets, oauth.oidc.signing_keys) and published,\n" .
                                               "public halves only, at /api/auth/v1/oauth/jwks. The first ID token makes the first key.\n" .
                                               "\n" .
                                               "./console exp:oauth:keys                           the keys (kid, algorithm, made, retired)\n" .
                                               "./console exp:oauth:keys --rotate --apply          a new key; the old one is retired and stays\n" .
                                               "                                                   published for KeyGracePeriod seconds\n" .
                                               "./console exp:oauth:keys --rotate --alg=ES256 --apply\n" .
                                               "./console exp:oauth:keys --purge --apply           remove keys whose grace period is over\n" .
                                               "./console exp:oauth:keys --format=json\n" .
                                               "\n" .
                                               "Nothing is written without --apply. No private key is ever printed.\n" .
                                               "Exit code: 0 done (or shown); 1 the key could not be made or stored; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[rotate][purge][alg:][format:][apply]', '',
                                   array( 'rotate' => 'make a new key and retire the active one',
                                          'purge' => 'remove the keys whose grace period is over',
                                          'alg' => 'the algorithm of --rotate: RS256 or ES256 (default: [OpenIDConnectSettings] SigningAlgorithm)',
                                          'format' => 'text (the default) or json',
                                          'apply' => 'write; without it nothing is changed' ) );
        $format = isset( $options['format'] ) && $options['format'] ? (string)$options['format'] : 'text';
        if ( $format !== 'text' && $format !== 'json' )
            $this->usage( "--format must be text or json: $format" );
        $restINI = \eZINI::instance( 'rest.ini' );
        $alg = isset( $options['alg'] ) && $options['alg'] ? strtoupper( (string)$options['alg'] ) : \expOpenIDConnect::signingAlgorithm( $restINI );
        if ( !in_array( $alg, \expOAuthJwt::algorithms(), true ) )
            $this->usage( "--alg must be RS256 or ES256: $alg" );
        $apply = !empty( $options['apply'] );
        if ( !\expSecrets::installed() )
        {
            $cli->error( 'FAIL the secret store is not installed (the table exp_secret; ./console exp:upgrade)' );
            $this->shutdown( self::EXIT_FAILED );
            return;
        }
        $keys = \expOAuthSigningKeys::instance( $restINI );

        try
        {
            if ( !empty( $options['rotate'] ) )
            {
                if ( $apply )
                {
                    $new = $keys->rotate( $alg );
                    $cli->output( "PASS new $alg key {$new['kid']}; the key it replaces stays published for " . $keys->grace() . ' seconds' );
                }
                else
                    $cli->output( "DRY RUN a new $alg key would be made and the active one retired (--apply)" );
            }
            if ( !empty( $options['purge'] ) )
            {
                if ( $apply )
                    $cli->output( 'PASS ' . $keys->purge() . ' expired key(s) removed' );
                else
                    $cli->output( 'DRY RUN keys whose grace period is over would be removed (--apply)' );
            }
        }
        catch ( \RuntimeException $e )
        {
            $cli->error( 'FAIL ' . $e->getMessage() );
            $this->shutdown( self::EXIT_FAILED );
            return;
        }

        $rows = array();
        $now = time();
        foreach ( $keys->keys() as $key )
        {
            $published = $key['retired'] === 0 || $key['retired'] + $keys->grace() > $now;
            $rows[] = array( 'kid' => $key['kid'], 'alg' => $key['alg'], 'created' => $key['created'], 'retired' => $key['retired'],
                             'state' => $key['retired'] === 0 ? 'active' : ( $published ? 'retired, published' : 'expired' ) );
        }
        if ( $format === 'json' )
            $cli->output( json_encode( array( 'schema' => 'exp-oauth-keys/1', 'keys' => $rows ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        else
        {
            foreach ( $rows as $row )
                $cli->output( sprintf( '%-45s %-6s made %s  %s', $row['kid'], $row['alg'], date( 'Y-m-d H:i', $row['created'] ),
                                       $row['retired'] ? $row['state'] . ' since ' . date( 'Y-m-d H:i', $row['retired'] ) : $row['state'] ) );
            $cli->output( 'PASS ' . count( $rows ) . ' key(s)' . ( $rows ? '' : '; the first ID token (or the JWKS document) makes the first one' ) );
        }
        $this->shutdown( self::EXIT_OK );
    }
}

}
