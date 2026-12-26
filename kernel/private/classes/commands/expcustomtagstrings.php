<?php
/**
 * @description Write the strings of the library custom tags (labels, descriptions, attribute and option labels) as the input of exp:i18n:draft, for the tag catalogue share/translations-customtags
 * @alias exp:customtag:strings
 *
 * File containing the exp:customtag:strings command (bin/php/expcustomtagstrings.php); guide: doc/eng-us/reference/custom-tag-definition.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcustomtagstrings extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "Write the strings of the library custom tags as the input of exp:i18n:draft\n" .
                                               "Every Label, Description, AttributeLabel[] and AttributeOptionLabel[] of content.ini, once each, in\n" .
                                               "context content/customtags. They are translated into the tag catalogue, never the administration's:\n" .
                                               "\n" .
                                               "./console exp:customtag:strings --family=media --output=var/tmp/customtags/media.json\n" .
                                               "./console exp:i18n:draft translate -s admin --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags\n" .
                                               "./console exp:i18n:draft status --input=var/tmp/customtags/media.json --catalogue=share/translations-customtags --check\n" .
                                               "\n" .
                                               "Without --output the JSON is printed.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[family:][output:]', '', array( 'family' => 'only the tags of this family', 'output' => 'write the JSON to this file' ) );
        $strings = \expCustomTagTranslations::strings( \expCustomTagRegistry::instance(), isset( $options['family'] ) ? (string)$options['family'] : null );
        $json = json_encode( $strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
            $this->cli()->output( rtrim( $json ) );
        else
        {
            if ( !is_dir( dirname( $output ) ) )
                mkdir( dirname( $output ), 0777, true );
            if ( file_put_contents( $output, $json ) === false )
            {
                $this->cli()->error( 'FAIL cannot write ' . $output );
                $this->shutdown( 1 );
            }
            $this->cli()->output( sprintf( 'PASS %d strings written to %s', count( $strings ), $output ) );
        }
        $this->shutdown( 0 );
    }
}

}
