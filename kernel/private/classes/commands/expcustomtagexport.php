<?php
/**
 * @description Write the manifest of the custom tag library (JSON, translated labels on request), for the draft generator and the parity check of the Exponential Platform custom tag library
 * @alias exp:customtag:export
 *
 * File containing the exp:customtag:export command (bin/php/expcustomtagexport.php); guide: doc/eng-us/guides/custom-tags-platform-library.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcustomtagexport extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Write the manifest of the custom tag library\n" .
                                               "One JSON document with every library tag of the siteaccess: id, family, since, inline,\n" .
                                               "typed attributes, nesting, aliases, outputs and, with --labels, the translated labels from\n" .
                                               "the .ts files (share/translations-customtags, then share/translations; context " . \expCustomTagManifest::LABEL_CONTEXT . "). The Exponential Platform custom tag\n" .
                                               "library reads it in exponential:custom-tags:draft and exponential:custom-tags:parity. The\n" .
                                               "output has no timestamp: the same library always gives the same bytes.\n" .
                                               "\n" .
                                               "./console exp:customtag:export --output=manifest.json\n" .
                                               "./console exp:customtag:export --labels --output=share/customtags/manifest.json\n" .
                                               "./console exp:customtag:export --check=share/customtags/manifest.json --labels\n" .
                                               "\n" .
                                               "Exit code: 0 written (or --check: current); 1 not written (or --check: out of date); 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[output:][labels][check:]', '', array( 'output' => 'write to this file instead of the screen',
                                                                        'labels' => 'add the translated labels of every language that has them',
                                                                        'check' => 'compare with this manifest file instead of writing; exit 1 when it differs' ) );
        $registry = \expCustomTagRegistry::instance();
        $labels = array();
        if ( !empty( $options['labels'] ) )
        {
            // the custom tag catalogue (share/translations-customtags) first, the regular catalogue as its fallback
            foreach ( array( 'share/translations/*/translation.ts', 'share/translations-customtags/*/translation.ts' ) as $pattern )
            {
                $tsFiles = array();
                foreach ( glob( $pattern ) as $file )
                {
                    $tsFiles[basename( dirname( $file ) )] = $file;
                }
                foreach ( \expCustomTagManifest::labelsFromTsFiles( $registry->libraryDefinitions(), $tsFiles ) as $locale => $strings )
                {
                    $labels[$locale] = isset( $labels[$locale] ) ? array_replace_recursive( $labels[$locale], $strings ) : $strings;
                }
            }
            ksort( $labels );
        }
        $manifest = \expCustomTagManifest::fromRegistry( $registry, \ExponentialSDK::version( true, false, false ), $labels );
        $text = $manifest->json();
        $check = isset( $options['check'] ) ? (string)$options['check'] : '';
        if ( $check !== '' )
        {
            $current = @file_get_contents( $check );
            if ( $current === $text )
            {
                $this->cli()->output( 'PASS ' . $check . ' is current (' . count( $manifest->tags() ) . ' library tags)' );
                $this->shutdown( self::EXIT_OK );
            }
            $this->cli()->error( 'FAIL ' . $check . ' is out of date: run ./console exp:customtag:export' . ( empty( $options['labels'] ) ? '' : ' --labels' ) . " --output=$check" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
        {
            fwrite( STDOUT, $text );
            $this->shutdown( self::EXIT_OK );
        }
        if ( !is_dir( dirname( $output ) ) && !\eZDir::mkdir( dirname( $output ), false, true ) )
        {
            $this->cli()->error( 'FAIL ' . dirname( $output ) . ' could not be created' );
            $this->shutdown( self::EXIT_ERRORS );
        }
        if ( @file_put_contents( $output, $text ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $this->cli()->output( 'PASS ' . count( $manifest->tags() ) . " library tags written to $output (" . strlen( $text ) . ' bytes)' );
        $this->shutdown( self::EXIT_OK );
    }
}

}
