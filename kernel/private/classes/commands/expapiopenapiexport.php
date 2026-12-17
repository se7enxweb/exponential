<?php
/**
 * @description Write the OpenAPI 3.1 document of the content API of a siteaccess, generated from its content classes (or the core document without classes), for code generators and CI
 * @alias exp:api:openapi:export
 *
 * File containing the exp:api:openapi:export command (bin/php/expapiopenapiexport.php); guide: doc/eng-us/headless/rest-and-openapi.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expapiopenapiexport extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Write the OpenAPI 3.1 document of the content API (/api/content/v1)\n" .
                                               "It is generated from the content classes of the siteaccess, as /api/openapi.json serves it,\n" .
                                               "whether or not the API is switched on. --core writes the document without classes: the value\n" .
                                               "types, ContentBase, Location, pages and errors, and the operations of the feature sets an app\n" .
                                               "edits with (share/api/exponential-core.openapi.json); --extended adds every other feature set\n" .
                                               "(share/api/exponential-extended.openapi.json).\n" .
                                               "\n" .
                                               "./console exp:api:openapi:export --siteaccess=site --output=openapi.json\n" .
                                               "./console exp:api:openapi:export --server-url=https://www.example.com/api/content/v1\n" .
                                               "./console exp:api:openapi:export --core --output=share/api/exponential-core.openapi.json\n" .
                                               "./console exp:api:openapi:export --extended --output=share/api/exponential-extended.openapi.json\n" .
                                               "\n" .
                                               "Exit code: 0 written; 1 the file could not be written; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[output:][server-url:][core][extended]', '', array( 'output' => 'write to this file instead of the screen',
                                                                                'server-url' => 'the address of the API in the document (servers)',
                                                                                'core' => 'the core document, without classes',
                                                                                'extended' => 'the extended document: the core document and every feature set' ) );
        $serverUrl = isset( $options['server-url'] ) ? (string)$options['server-url'] : '';
        if ( $serverUrl !== '' && !preg_match( '#^https?://#', $serverUrl ) )
        {
            $this->cli()->error( "FAIL --server-url must start with http:// or https://: $serverUrl" );
            $this->shutdown( self::EXIT_USAGE );
        }
        $generator = !empty( $options['extended'] ) ? \expContentApiOpenApi::extended()
                   : ( !empty( $options['core'] ) ? \expContentApiOpenApi::core() : \expContentApiOpenApi::fromSettings() );
        $text = $generator->json( $serverUrl );
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
        {
            fwrite( STDOUT, $text );
            $this->shutdown( self::EXIT_OK );
        }
        if ( @file_put_contents( $output, $text ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $this->cli()->output( 'PASS OpenAPI ' . \expContentApi::OPENAPI_VERSION . ' document, schema ' . $generator->hash() . ', '
                              . count( $generator->classNames() ) . " classes, written to $output (" . strlen( $text ) . ' bytes)' );
        $this->shutdown( self::EXIT_OK );
    }
}

}
