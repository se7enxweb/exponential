<?php
/**
 * @description Write tron's tool catalogue (every tool, with input and output JSON Schemas and hashes) as tron-catalogue.json and its .sha file, the reference @exponentialcms/ai-tools is generated from
 * @alias exp:tron:catalogue:export
 *
 * File containing the exp:tron:catalogue:export command (bin/php/exptroncatalogueexport.php); guide: doc/eng-us/headless/tron-tools.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Exptroncatalogueexport extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_ERRORS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "Write tron's tool catalogue\n" .
                                               "Every tool tron's registry holds in this installation (the programs it loads, the switches of\n" .
                                               "Setup > tron), whatever a user's policies allow: name, program, input and output JSON Schema, flags,\n" .
                                               "policy, a hash per tool and the catalogue hash. The file is what @exponentialcms/ai-tools generates its\n" .
                                               "tool types from; the .sha file next to it holds the catalogue hash. Over HTTP the same entries, filtered\n" .
                                               "by the requester's policies, are GET /api/content/v1/tron/tools (the set tron).\n" .
                                               "\n" .
                                               "./console exp:tron:catalogue:export --output=tron-catalogue.json\n" .
                                               "./console exp:tron:catalogue:export --check=<hash>\n" .
                                               "\n" .
                                               "Exit code: 0 written (or the hash matches); 1 tron is not installed or cannot start, the file could not\n" .
                                               "be written, or the hash differs; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[output:][check:]', '', array( 'output' => 'write to this file (and <file>.sha) instead of the screen',
                                                                   'check' => 'only compare the catalogue hash with this one' ) );
        $provider = new \expApiTronOperations();
        if ( !$provider->isAvailable() )
        {
            $this->cli()->error( 'FAIL tron is not installed here (tronRegistry, tronTool, tronFactory and tronKernel are needed)' );
            $this->shutdown( self::EXIT_ERRORS );
        }
        try
        {
            $catalogue = \expApiTronOperations::export( \expApiTronOperations::entries() );
        }
        catch ( \expApiProblem $problem )
        {
            $this->cli()->error( 'FAIL ' . $problem->getMessage() );
            $this->shutdown( self::EXIT_ERRORS );
        }
        if ( isset( $options['check'] ) && (string)$options['check'] !== '' )
        {
            if ( $catalogue['hash'] !== (string)$options['check'] )
            {
                $this->cli()->error( 'FAIL the catalogue hash is ' . $catalogue['hash'] . ', not ' . $options['check'] );
                $this->shutdown( self::EXIT_ERRORS );
            }
            $this->cli()->output( 'PASS the catalogue hash is ' . $catalogue['hash'] . " ({$catalogue['count']} tools)" );
            $this->shutdown( self::EXIT_OK );
        }
        $text = json_encode( $catalogue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS ) . "\n";
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
        {
            fwrite( STDOUT, $text );
            $this->shutdown( self::EXIT_OK );
        }
        if ( @file_put_contents( $output, $text ) === false || @file_put_contents( $output . '.sha', $catalogue['hash'] . "\n" ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_ERRORS );
        }
        $this->cli()->output( "PASS {$catalogue['count']} tools of " . count( $catalogue['programs'] ) . " programs, catalogue {$catalogue['hash']}, written to $output" );
        $this->shutdown( self::EXIT_OK );
    }
}

}

?>
