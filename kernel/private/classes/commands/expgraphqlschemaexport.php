<?php
/**
 * @description Write the GraphQL schema of a siteaccess in the schema language (SDL) with its hash beside it (<file>.sha), for code generators and CI
 * @alias exp:graphql:schema:export
 *
 * File containing the exp:graphql:schema:export command (bin/php/expgraphqlschemaexport.php); guide: doc/eng-us/headless/rest-and-openapi.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expgraphqlschemaexport extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;
    const EXIT_UNAVAILABLE = 3;

    public function run()
    {
        $this->script( array( 'description' => "Write the GraphQL schema of a siteaccess in the schema language (SDL)\n" .
                                               "The same schema /api/graphql/schema.graphql serves, generated from the content classes, whether\n" .
                                               "or not the API is switched on. Its hash is written beside it (<output>.sha) and printed.\n" .
                                               "\n" .
                                               "./console exp:graphql:schema:export --siteaccess=site --output=schema.graphql\n" .
                                               "\n" .
                                               "Exit code: 0 written; 1 the file could not be written; 2 wrong options; 3 the library is missing.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[output:]', '', array( 'output' => 'the file to write (default schema.graphql)' ) );
        if ( !\expGraphQL::loadLibrary() )
        {
            $this->cli()->error( 'FAIL webonyx/graphql-php is not installed (composer.json, or graphql.ini [GraphQLSettings] LibraryPath)' );
            $this->shutdown( self::EXIT_UNAVAILABLE );
        }
        $output = isset( $options['output'] ) && $options['output'] !== '' ? (string)$options['output'] : 'schema.graphql';
        list( $sdl, $hash ) = \expContentApi::graphqlSdl();
        if ( $output === '-' )
        {
            fwrite( STDOUT, $sdl );
            $this->shutdown( self::EXIT_OK );
        }
        if ( @file_put_contents( $output, $sdl ) === false || @file_put_contents( $output . '.sha', $hash . "\n" ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $this->cli()->output( "PASS GraphQL schema $hash written to $output (" . strlen( $sdl ) . " bytes) and $output.sha" );
        $this->shutdown( self::EXIT_OK );
    }
}

}
