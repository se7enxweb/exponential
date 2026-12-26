<?php
/**
 * @description Compare the custom tag library with the Exponential Platform custom tag library (exponential:custom-tags:list --json): ids, aliases, inline, attributes, types, options
 * @alias exp:customtag:parity
 *
 * File containing the exp:customtag:parity command (bin/php/expcustomtagparity.php); guide: doc/eng-us/guides/custom-tags-platform-library.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expcustomtagparity extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_DIFFERENT = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Compare the custom tag library with the Exponential Platform custom tag library\n" .
                                               "--against is the JSON that exponential:custom-tags:list --json prints in a Platform project.\n" .
                                               "Same tag ids and aliases, same inline flag, same attribute names, compatible types, same\n" .
                                               "options and required flags; the same rules as exponential:custom-tags:parity on the\n" .
                                               "Platform side. --exceptions names tags that differ on purpose (YAML-like lines\n" .
                                               "'<tag>: <reason>', or the Platform bundle's parity-exceptions.yaml).\n" .
                                               "\n" .
                                               "./console exp:customtag:parity --against=platform-library.json\n" .
                                               "./console exp:customtag:parity --against=platform-library.json --exceptions=parity-exceptions.yaml\n" .
                                               "\n" .
                                               "Exit code: 0 the libraries match; 1 they differ; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[against:][exceptions:]', '', array( 'against' => 'the Platform library as JSON (exponential:custom-tags:list --json)',
                                                                       'exceptions' => 'tags that differ on purpose, one "<tag>: <reason>" per line' ) );
        $against = isset( $options['against'] ) ? (string)$options['against'] : '';
        $platform = $against !== '' ? json_decode( (string)@file_get_contents( $against ), true ) : null;
        if ( !is_array( $platform ) || !isset( $platform['tags'] ) || !is_array( $platform['tags'] ) )
        {
            $this->cli()->error( 'FAIL --against must name the JSON of exponential:custom-tags:list --json' );
            $this->shutdown( self::EXIT_USAGE );
        }
        $exceptions = isset( $options['exceptions'] ) ? self::exceptions( (string)$options['exceptions'] ) : array();
        $manifest = \expCustomTagManifest::fromRegistry( \expCustomTagRegistry::instance(), \ExponentialSDK::version( true, false, false ) );
        $counts = array( 'PASS' => 0, 'FAIL' => 0, 'SKIP' => 0 );
        foreach ( $manifest->parity( $platform['tags'], $exceptions ) as $result )
        {
            $counts[$result['status']]++;
            $this->cli()->output( $result['status'] . ' ' . $result['tag'] . ': ' . $result['message'] );
        }
        $ok = $counts['FAIL'] === 0;
        $this->cli()->output( ( $ok ? 'PASS' : 'FAIL' ) . " parity: {$counts['PASS']} matching, {$counts['FAIL']} different, {$counts['SKIP']} exceptions" );
        $this->shutdown( $ok ? self::EXIT_OK : self::EXIT_DIFFERENT );
    }

    /**
     * The exceptions of a parity-exceptions.yaml (only its simple "  <tag>: <reason>" lines are read).
     *
     * @param string $file
     * @return string[] tag id => reason
     */
    public static function exceptions( $file )
    {
        $out = array();
        foreach ( preg_split( '/\R/', (string)@file_get_contents( $file ) ) as $line )
        {
            if ( preg_match( '/^\s*([A-Za-z][A-Za-z0-9_\-]*)\s*:\s*(\S.*?)\s*$/', $line, $match ) && $match[1] !== 'exceptions' )
            {
                $out[$match[1]] = trim( $match[2], "\"' " );
            }
        }
        return $out;
    }
}

}
