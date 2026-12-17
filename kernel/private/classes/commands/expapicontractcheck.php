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
                                               "Two documents, without a site (the core document in CI, a pull request against its base):\n" .
                                               "./console exp:api:contract:check --against=base.openapi.json --current=share/api/exponential-core.openapi.json\n" .
                                               "\n" .
                                               "Exit code: 0 compatible; 1 breaking; 2 wrong options or an unreadable baseline.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[against:][current:][json]', '', array( 'against' => 'the last exported OpenAPI document',
                                                                             'current' => 'compare with this OpenAPI document instead of the contract of the siteaccess',
                                                                             'json' => 'print JSON' ) );
        $against = isset( $options['against'] ) ? (string)$options['against'] : '';
        $old = $against !== '' && is_file( $against ) ? json_decode( (string)file_get_contents( $against ), true ) : null;
        if ( !is_array( $old ) || !isset( $old['openapi'] ) )
        {
            $this->cli()->error( 'FAIL --against must name an OpenAPI document written by exp:api:openapi:export: ' . $against );
            $this->shutdown( self::EXIT_USAGE );
        }
        $current = isset( $options['current'] ) ? (string)$options['current'] : '';
        if ( $current !== '' )
        {
            $new = is_file( $current ) ? json_decode( (string)file_get_contents( $current ), true ) : null;
            if ( !is_array( $new ) || !isset( $new['openapi'] ) )
            {
                $this->cli()->error( 'FAIL --current must name an OpenAPI document: ' . $current );
                $this->shutdown( self::EXIT_USAGE );
            }
            $newHash = isset( $new['info']['x-exponential-schema-hash'] ) ? (string)$new['info']['x-exponential-schema-hash'] : '?';
        }
        else
        {
            $generator = \expContentApiOpenApi::fromSettings();
            $new = json_decode( $generator->json(), true );
            $newHash = $generator->hash();
        }
        $diff = \expContentApiOpenApi::compare( $old, $new );
        $oldHash = isset( $old['info']['x-exponential-schema-hash'] ) ? (string)$old['info']['x-exponential-schema-hash'] : '?';
        if ( !empty( $options['json'] ) )
            fwrite( STDOUT, json_encode( array( 'from' => $oldHash, 'to' => $newHash ) + $diff, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n" );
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
            $this->cli()->error( 'FAIL ' . count( $diff['breaking'] ) . " breaking change(s) from schema $oldHash to " . $newHash
                                 . ': deprecate fields first (graphql.ini DeprecatedFieldList[]) and remove them in a later release' );
            $this->shutdown( self::EXIT_BREAKING );
        }
        $this->cli()->output( "PASS schema $oldHash to " . $newHash . ' is compatible (' . count( $diff['additive'] ) . ' additive, '
                              . count( $diff['deprecated'] ) . ' deprecated)' );
        $this->shutdown( self::EXIT_OK );
    }
}

}
