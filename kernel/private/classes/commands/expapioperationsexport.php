<?php
/**
 * @description Write the reference OpenAPI document of the feature sets: the core document of the content API with the operations of every available provider, switched on or not (what @exponentialcms/api is generated from)
 * @alias exp:api:operations:export
 *
 * File containing the exp:api:operations:export command (bin/php/expapioperationsexport.php); guide: doc/eng-us/headless/feature-sets.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expapioperationsexport extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Write the reference OpenAPI 3.1 document of the feature sets\n" .
                                               "The core document of the content API (no content classes) with the operations of every provider of\n" .
                                               "rest.ini [ApiOperationSettings] ProviderList[] that is available, whether or not EnabledSetList[]\n" .
                                               "switches its set on. The generated SDK (@exponentialcms/api) is made from it; a site generates its own\n" .
                                               "client from /api/openapi.json instead.\n" .
                                               "\n" .
                                               "./console exp:api:operations:export --output=exponential-operations.openapi.json\n" .
                                               "./console exp:api:operations:export --set=health --set=services\n" .
                                               "\n" .
                                               "Exit code: 0 written; 1 a provider has faults or the file could not be written; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[output:][server-url:][set:*]', '', array( 'output' => 'write to this file instead of the screen',
                                                                                   'server-url' => 'the address of the API in the document (servers)',
                                                                                   'set' => 'only these sets (repeat the option)' ) );
        $catalogue = \expApiOperationCatalogue::reference();
        foreach ( $catalogue->errors() as $error )
            $this->cli()->error( "FAIL $error" );
        $sets = isset( $options['set'] ) ? array_filter( (array)$options['set'], 'strlen' ) : array();
        if ( $sets )
        {
            $known = array_keys( $catalogue->sets() );
            foreach ( $sets as $set )
            {
                if ( !in_array( $set, $known, true ) )
                {
                    $this->cli()->error( "FAIL there is no set $set here (" . implode( ', ', $known ) . ')' );
                    $this->shutdown( self::EXIT_USAGE );
                }
            }
            $catalogue = $catalogue->onlySets( $sets );
        }
        $generator = \expContentApiOpenApi::contentApi()->withOperations( $catalogue );
        $text = $generator->json( isset( $options['server-url'] ) ? (string)$options['server-url'] : '' );
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
            fwrite( STDOUT, $text );
        else if ( @file_put_contents( $output, $text ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        else
            $this->cli()->output( 'PASS ' . count( $catalogue->operations() ) . ' operations of ' . count( $catalogue->sets() ) . ' sets, schema '
                                  . $generator->hash() . ", operations " . $catalogue->hash() . " written to $output" );
        $this->shutdown( $catalogue->errors() ? self::EXIT_ERRORS : self::EXIT_OK );
    }
}

}

?>
