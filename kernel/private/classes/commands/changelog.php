<?php
/**
 * @description The changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md): list them, or fold them into the release's changelog
 * @alias exp:changelog
 *
 * File containing the exp:changelog command. A pull request writes its changelog section into
 * doc/changelogs/<series>/unreleased/<name>.md; after the merge the Manifest workflow folds every fragment into the
 * release's changelog (the file of the highest version, doc/changelogs/6.0/6.0.15.md) and removes it, so pull
 * requests never conflict in that file. Uses expChangelogFragments; no database.
 * doc/eng-us/features/6.0/quality-checks.md, "Changelog fragments".
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Changelog extends \Exponential\Runnable\Command
{
    /** exit codes */
    const EXIT_OK = 0;
    const EXIT_PROBLEMS = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $cli = $this->cli();
        $this->script(
            array(
                'description' => "The changelog fragments of pull requests (doc/changelogs/<series>/unreleased/*.md)\n" .
                                 "\n" .
                                 "./console exp:changelog list                 the fragments of every series, in the order they fold\n" .
                                 "./console exp:changelog fold                 append them to the release's changelog and remove them\n" .
                                 "./console exp:changelog fold --dry-run       show what fold would do, change nothing\n" .
                                 "./console exp:changelog fold --series=6.0    one series only\n" .
                                 "\n" .
                                 "Exit code: 0 fine, 1 a fragment could not be folded, 2 usage error.",
                'use-session'    => false,
                'use-modules'    => false,
                'use-extensions' => false
            )
        );
        $options = $this->startup( '[series:][dry-run]', '[ACTION]', array(
            'series'  => 'Only this series (6.0); default: every series with an unreleased/ directory',
            'dry-run' => 'With fold: list what would be folded, write nothing'
        ) );

        $action = isset( $options['arguments'][0] ) ? strtolower( trim( $options['arguments'][0] ) ) : 'list';
        if ( !in_array( $action, array( 'list', 'fold' ), true ) )
        {
            $cli->error( 'Usage: ./console exp:changelog list|fold [--series=6.0] [--dry-run] (see --help)' );
            $this->shutdown( self::EXIT_USAGE );
            return;
        }

        $fragments = new \expChangelogFragments( \eZSys::rootDir() );
        $series = $fragments->series();
        if ( isset( $options['series'] ) && is_string( $options['series'] ) && $options['series'] !== '' )
        {
            if ( !in_array( $options['series'], $series, true ) )
            {
                $cli->error( "No directory doc/changelogs/{$options['series']}/unreleased" );
                $this->shutdown( self::EXIT_USAGE );
                return;
            }
            $series = array( $options['series'] );
        }

        $status = self::EXIT_OK;
        foreach ( $series as $one )
        {
            if ( $action === 'list' )
            {
                $paths = $fragments->fragments( $one );
                $cli->output( "$one: " . count( $paths ) . ' fragment(s), folded into ' . (string)$fragments->target( $one ) );
                foreach ( $paths as $path )
                    $cli->output( "  $path" );
                continue;
            }
            $result = $fragments->fold( $one, !empty( $options['dry-run'] ) );
            if ( $result['error'] !== null )
            {
                $cli->error( "$one: " . $result['error'] );
                $status = self::EXIT_PROBLEMS;
                continue;
            }
            $verb = !empty( $options['dry-run'] ) ? 'would fold' : 'folded';
            $cli->output( "$one: $verb " . count( $result['folded'] ) . ' fragment(s) into ' . (string)$result['target'] );
            foreach ( $result['folded'] as $path )
                $cli->output( "  $path" );
        }
        $this->shutdown( $status );
    }
}

}
