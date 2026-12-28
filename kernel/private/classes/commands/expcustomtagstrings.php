<?php
/**
 * @description Write the strings of the library custom tags (labels, descriptions, attribute and option labels, the texts of their templates) as the input of exp:i18n:draft, for the tag catalogue share/translations-customtags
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
                                               "Every Label, Description, AttributeLabel[] and AttributeOptionLabel[] of content.ini, and every option\n" .
                                               "without a label (its value in words, as the editor shows it), once each, in\n" .
                                               "context content/customtags, and every text the tags' templates write themselves, in context\n" .
                                               "design/standard/content/datatype/customtag. They are translated into the tag catalogue, never the\n" .
                                               "administration's:\n" .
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
        $family = isset( $options['family'] ) ? (string)$options['family'] : null;
        $strings = array();
        foreach ( array_merge( \expCustomTagTranslations::strings( \expCustomTagRegistry::instance(), $family ),
                               \expCustomTagTranslations::templateStrings( \expCustomTagRegistry::instance(), $family ) ) as $row )
            $strings[$row['context'] . "\0" . $row['source'] . "\0" . ( isset( $row['comment'] ) ? $row['comment'] : '' )] = $row;
        $strings = array_values( $strings );
        $json = json_encode( $strings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
            $this->cli()->output( rtrim( $json ) );
        else
        {
            if ( ( !is_dir( dirname( $output ) ) && !\eZDir::mkdir( dirname( $output ), false, true ) ) || file_put_contents( $output, $json ) === false )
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
