<?php
/**
 * @description The contract of the headless APIs of a siteaccess: API version, kernel version, the hash of the OpenAPI document and of the GraphQL schema; --check fails when a hash differs (drift in CI)
 * @alias exp:api:contract
 *
 * File containing the exp:api:contract command (bin/php/expapicontract.php); guide: doc/eng-us/headless/rest-and-openapi.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expapicontract extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_DRIFT = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "The contract of the headless APIs of a siteaccess, as /api/content/v1/version answers it\n" .
                                               "--check=<hash> exits 1 when neither the OpenAPI hash nor the GraphQL hash is <hash>: a client\n" .
                                               "generated from that hash is out of date.\n" .
                                               "\n" .
                                               "./console exp:api:contract --siteaccess=site\n" .
                                               "./console exp:api:contract --siteaccess=site --check=4f1c2a9b7e3d --json\n" .
                                               "\n" .
                                               "Exit code: 0 printed (or the hash is current); 1 drift; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[check:][json]', '', array( 'check' => 'a schema hash a client was generated from', 'json' => 'print JSON' ) );
        $check = isset( $options['check'] ) ? strtolower( trim( (string)$options['check'] ) ) : '';
        if ( $check !== '' && !preg_match( '/^[0-9a-f]{12}$/', $check ) )
        {
            $this->cli()->error( "FAIL --check must be a schema hash of 12 hexadecimal digits: $check" );
            $this->shutdown( self::EXIT_USAGE );
        }
        $generator = \expContentApiOpenApi::fromSettings();
        $graphqlHash = \expGraphQL::loadLibrary() ? \expGraphQLSchemaBuilder::fromSettings()->schemaHash() : null;
        $contract = array( 'api' => \expContentApi::VERSION, 'apiVersions' => \expContentApi::VERSIONS,
                           'openapi' => array( 'version' => \expContentApi::OPENAPI_VERSION, 'hash' => $generator->hash() ),
                           'graphql' => array( 'enabled' => \expGraphQL::isEnabled(), 'schemaHash' => $graphqlHash ),
                           'contentApi' => array( 'enabled' => \expContentApi::isEnabled() ),
                           'kernel' => \expContentApi::kernelVersion(), 'siteaccess' => \expGraphQL::currentSiteAccess(),
                           'classes' => count( $generator->classNames() ) );
        if ( !empty( $options['json'] ) )
            fwrite( STDOUT, json_encode( $contract, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
        else
        {
            $cli = $this->cli();
            $cli->output( 'API             v' . \expContentApi::VERSION . ' (/api/content/v1), ' . ( $contract['contentApi']['enabled'] ? 'on' : 'off' ) . ' in this siteaccess' );
            $cli->output( 'OpenAPI         ' . \expContentApi::OPENAPI_VERSION . ', schema ' . $contract['openapi']['hash'] . ', ' . $contract['classes'] . ' classes' );
            $cli->output( 'GraphQL         ' . ( $graphqlHash !== null ? 'schema ' . $graphqlHash : 'library not installed' ) . ', ' . ( $contract['graphql']['enabled'] ? 'on' : 'off' ) );
            $cli->output( 'Kernel          ' . $contract['kernel'] . ', siteaccess ' . $contract['siteaccess'] );
        }
        if ( $check !== '' )
        {
            if ( $check === $contract['openapi']['hash'] || ( $graphqlHash !== null && $check === $graphqlHash ) )
            {
                $this->cli()->output( "PASS $check is current" );
                $this->shutdown( self::EXIT_OK );
            }
            $this->cli()->error( "FAIL $check is out of date: OpenAPI " . $contract['openapi']['hash'] . ( $graphqlHash !== null ? ", GraphQL $graphqlHash" : '' ) . '; generate the client again' );
            $this->shutdown( self::EXIT_DRIFT );
        }
        $this->shutdown( self::EXIT_OK );
    }
}

}
