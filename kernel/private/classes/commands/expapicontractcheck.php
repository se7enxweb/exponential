<?php
/**
 * @description Check the contract of the content API against the last exported OpenAPI document: a class change that breaks generated clients (a removed class or field that was not deprecated first, a changed type or nullability) fails
 * @alias exp:api:contract:check
 *
 * File containing the exp:api:contract:check command (bin/php/expapicontractcheck.php); guide: doc/eng-us/headless/rest-and-openapi.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expapicontractcheck extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_BREAKING = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Check the contract against the last exported OpenAPI document (exp:api:openapi:export)\n" .
                                               "Breaking, exit 1: a class, path or field removed (a field may go only after it was deprecated,\n" .
                                               "graphql.ini DeprecatedFieldList[]), a field whose type or nullability changed. Additive changes and\n" .
                                               "new deprecations are listed and pass. Run it before a class change goes live, and in CI.\n" .
                                               "\n" .
                                               "./console exp:api:openapi:export --siteaccess=site --output=contract/openapi.json   # the baseline\n" .
                                               "./console exp:api:contract:check --siteaccess=site --against=contract/openapi.json\n" .
                                               "\n" .
                                               "Exit code: 0 compatible; 1 breaking; 2 wrong options or an unreadable baseline.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[against:][json]', '', array( 'against' => 'the last exported OpenAPI document', 'json' => 'print JSON' ) );
        $against = isset( $options['against'] ) ? (string)$options['against'] : '';
        $old = $against !== '' && is_file( $against ) ? json_decode( (string)file_get_contents( $against ), true ) : null;
        if ( !is_array( $old ) || !isset( $old['openapi'] ) )
        {
            $this->cli()->error( 'FAIL --against must name an OpenAPI document written by exp:api:openapi:export: ' . $against );
            $this->shutdown( self::EXIT_USAGE );
        }
        $generator = \expContentApiOpenApi::fromSettings();
        $new = json_decode( $generator->json(), true );
        $diff = \expContentApiOpenApi::compare( $old, $new );
        $oldHash = isset( $old['info']['x-exponential-schema-hash'] ) ? (string)$old['info']['x-exponential-schema-hash'] : '?';
        if ( !empty( $options['json'] ) )
            fwrite( STDOUT, json_encode( array( 'from' => $oldHash, 'to' => $generator->hash() ) + $diff, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
        else
        {
            foreach ( array( 'breaking' => 'BREAKING', 'deprecated' => 'DEPRECATED', 'additive' => 'ADDED' ) as $kind => $label )
            {
                foreach ( $diff[$kind] as $line )
                    $this->cli()->output( str_pad( $label, 11 ) . $line );
            }
        }
        if ( $diff['breaking'] )
        {
            $this->cli()->error( 'FAIL ' . count( $diff['breaking'] ) . " breaking change(s) from schema $oldHash to " . $generator->hash()
                                 . ': deprecate fields first (graphql.ini DeprecatedFieldList[]) and remove them in a later release' );
            $this->shutdown( self::EXIT_BREAKING );
        }
        $this->cli()->output( "PASS schema $oldHash to " . $generator->hash() . ' is compatible (' . count( $diff['additive'] ) . ' additive, '
                              . count( $diff['deprecated'] ) . ' deprecated)' );
        $this->shutdown( self::EXIT_OK );
    }
}

}
