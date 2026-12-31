<?php
/**
 * @description Print how many extension points this installation has and what they are, as text, JSON or Markdown, and check or refresh the documented numbers
 * @alias exp:rad:survey
 *
 * File containing the exp:rad:survey command (bin/php/expradsurvey.php); guide:
 * doc/eng-us/bc/6.0/rad-extension-surface.md. The numbers are those of the admin page setup/rad (expRADNumbers).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expradsurvey extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "The extension points of this installation: how many there are and what they are\n" .
                                               "Reads the settings, the modules, the templates' operators and the source, as Setup > RAD does,\n" .
                                               "and changes nothing. The extensions of a siteaccess count too: give the one of the\n" .
                                               "administration (-s <admin siteaccess>) to get the numbers its page shows.\n" .
                                               "\n" .
                                               "./console exp:rad:survey                      the numbers\n" .
                                               "./console exp:rad:survey --list               the numbers and every extension point\n" .
                                               "./console exp:rad:survey --format=json        for a program\n" .
                                               "./console exp:rad:survey --check              compare with the documented numbers\n" .
                                               "\n" .
                                               "Exit code: 0 done; 1 the check failed or nothing could be written; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[format:][language:][list][check][strict][write-docs][curated-only]', '', array(
            'format'       => 'text (default), json or markdown',
            'language'     => 'The language of --format=markdown: eng-us (default) or ger-de',
            'list'         => 'Every extension point too, not only the numbers',
            'check'        => 'Compare the numbers with share/extension-points.json (for a default installation)',
            'strict'       => 'With --check: exit 1 as well when the numbers moved further than the tolerance',
            'write-docs'   => 'Write share/extension-points.json and the generated parts of the documentation (on a fresh default installation)',
            'curated-only' => 'With --write-docs: only the numbers of the list explained in kernel/setup/expradcatalogue.php (in any checkout)',
        ) );

        $format   = empty( $options['format'] ) ? 'text' : (string) $options['format'];
        $language = empty( $options['language'] ) ? 'eng-us' : (string) $options['language'];
        if ( !in_array( $format, array( 'text', 'json', 'markdown' ), true ) || !in_array( $language, \expRADSurveyMarkdown::languages(), true ) )
        {
            $this->error( 'Use --format=text, json or markdown, and --language=' . implode( ' or ', \expRADSurveyMarkdown::languages() ) );
            $this->shutdown( 2 );
            return;
        }

        if ( !empty( $options['write-docs'] ) )
            $this->shutdown( $this->writeDocs( !empty( $options['curated-only'] ) ) ? 0 : 1 );
        elseif ( !empty( $options['check'] ) )
            $this->shutdown( $this->check( !empty( $options['strict'] ) ) ? 0 : 1 );
        else
        {
            $this->printSurvey( $format, $language, !empty( $options['list'] ) );
            $this->shutdown( 0 );
        }
    }

    /**
     * Prints the numbers, and with $list every extension point.
     *
     * @param string $format
     * @param string $language
     * @param bool $list
     * @return void
     */
    protected function printSurvey( $format, $language, $list )
    {
        $survey = \expRADSurvey::survey();
        $report = \expRADNumbers::report( $survey );

        if ( $format === 'json' )
        {
            if ( $list )
                $report['inventory'] = array_intersect_key( $survey, array_flip( \expRADSurveyMarkdown::PARTS ) );
            $this->output( rtrim( \expRADNumbers::json( $report ) ) );
            return;
        }

        if ( $format === 'markdown' )
        {
            $this->output( \expRADSurveyMarkdown::numbers( $report, $language ) );
            foreach ( $list ? \expRADSurveyMarkdown::PARTS : array() as $part )
                $this->output( "## $part\n\n" . \expRADSurveyMarkdown::part( $part, $survey, $language ) );
            return;
        }

        $line = function ( $count, $label ) { return sprintf( '%10s  %s', \expRADNumbers::format( $count, ',' ), $label ); };
        $this->output( \expRADNumbers::format( $report['total'], ',' ) . ' extension points in this installation' );
        $this->output( '' );
        $this->output( 'The total is the sum of these groups:' );
        foreach ( $report['groups'] as $group )
            $this->output( $line( $group['count'], $group['label'] ) );
        $this->output( $line( array_sum( array_column( $report['groups'], 'count' ) ), 'sum' ) );
        $this->output( '' );
        $this->output( 'Explained one by one on Setup > RAD: ' . $report['curated']['total'] . ', with a tool: ' . $report['curated']['with_tool'] );
        $this->output( '' );
        $this->output( 'Also counted, not added to the total:' );
        $labels = \expRADNumbers::additional();
        foreach ( $report['not_added_to_total'] as $key => $count )
            $this->output( $line( $count, $labels[$key] ) );
        foreach ( $survey['registries'] as $registry )
            foreach ( array_merge( $registry['waiting'], $registry['broken'] ) as $entry )
                $this->output( '            ' . $registry['title'] . ': ' . $registry['ini'] . ' [' . $entry['section'] . '] ' . $entry['variable'] . '='
                               . $entry['value'] . ' (' . $entry['origin'] . '): ' . $entry['why'] );
        $this->output( '' );
        $installation = $report['installation'];
        $this->output( 'Read on ' . $report['counted'] . ': Exponential ' . $report['version'] . ', ' . $installation['kind'] . ', siteaccess ' . $installation['siteaccess']
                       . ', ' . $installation['active_extensions'] . ' of ' . count( $installation['extensions'] ) . ' extensions active' );
        if ( $list )
        {
            $this->output( '' );
            foreach ( \expRADSurveyMarkdown::PARTS as $part )
                $this->output( "## $part\n\n" . \expRADSurveyMarkdown::part( $part, $survey, 'eng-us' ) );
        }
    }

    /**
     * Compares this installation with the committed numbers. A line starts with PASS, NOTE, WARN or FAIL.
     *
     * @param bool $strict a drift beyond the tolerance fails too
     * @return bool
     */
    protected function check( $strict )
    {
        $committed = \expRADNumbers::committed();
        if ( $committed === null )
        {
            $this->error( 'FAIL ' . \expRADNumbers::DATA_FILE . ' is missing or no JSON' );
            return false;
        }

        $survey  = \expRADSurvey::survey();
        $current = \expRADNumbers::report( $survey );
        $words   = array( 'fail' => 'FAIL', 'drift' => $strict ? 'FAIL' : 'WARN', 'note' => 'NOTE' );
        $ok      = true;
        $drift   = false;
        foreach ( \expRADNumbers::compare( $committed, $current ) as $found )
        {
            $this->output( $words[$found['level']] . ' ' . $found['text'] );
            $ok    = $ok && $words[$found['level']] !== 'FAIL';
            $drift = $drift || $found['level'] === 'drift';
        }

        // An entry of the kernel that cannot work is a fault of the change that brought it, never a natural growth;
        // one of an extension comes with that extension's release and is only named.
        // One that waits for an extension that is not active is no fault at all.
        foreach ( $survey['registries'] as $registry )
        {
            foreach ( $registry['waiting'] as $entry )
                $this->output( 'NOTE a registry entry waits for an extension that is not active: ' . $registry['ini'] . ' [' . $entry['section'] . '] '
                               . $entry['variable'] . '=' . $entry['value'] . ' (' . $entry['origin'] . '): ' . $entry['why'] );
            foreach ( $registry['broken'] as $entry )
            {
                $kernel = $entry['origin'] === 'kernel';
                $ok     = $ok && !$kernel;
                $this->output( ( $kernel ? 'FAIL' : 'WARN' ) . ' a registry entry cannot work: ' . $registry['ini'] . ' [' . $entry['section'] . '] '
                               . $entry['variable'] . '=' . $entry['value'] . ' (' . $entry['origin'] . '): ' . $entry['why'] );
            }
        }

        if ( $drift )
            $this->output( ( $strict ? 'FAIL' : 'WARN' ) . ' the documented numbers are out of date: on a fresh default installation run ' . \expRADNumbers::REFRESH_COMMAND
                           . ' -s <admin siteaccess> and commit what it writes' );
        if ( $ok )
            $this->output( 'PASS ' . \expRADNumbers::format( $current['total'], ',' ) . ' extension points here, ' . \expRADNumbers::format( $committed['total'], ',' )
                           . ' documented (' . $committed['version'] . ', ' . $committed['counted'] . ')' );

        return $ok;
    }

    /**
     * Writes the committed numbers and the generated parts of the documentation.
     *
     * @param bool $curatedOnly only the numbers of the curated list, everything else stays as it is committed
     * @return bool
     */
    protected function writeDocs( $curatedOnly )
    {
        $survey = null;
        if ( $curatedOnly )
        {
            $report = \expRADNumbers::committed();
            if ( $report === null )
            {
                $this->error( 'FAIL ' . \expRADNumbers::DATA_FILE . ' is missing or no JSON' );
                return false;
            }
            $report['curated'] = \expRADNumbers::curated();
        }
        else
        {
            // The pages are public: they are written from the kernel and its published packages only, never from an
            // installation with extensions of its own
            $foreign = \expRADNumbers::foreignExtensions();
            if ( count( $foreign ) )
            {
                $this->error( 'FAIL no default installation: neither the kernel nor Composer brought ' . implode( ', ', $foreign ) );
                return false;
            }
            $survey = \expRADSurvey::survey();
            $report = \expRADNumbers::report( $survey );
            $report['installation']['kind'] = 'fresh default installation';
        }

        $written = array( \expRADNumbers::DATA_FILE => \expRADNumbers::json( $report ) );
        foreach ( \expRADSurveyMarkdown::PAGES as $language => $pages )
            foreach ( $pages as $file => $what )
            {
                $page  = is_file( $file ) ? file_get_contents( $file ) : '';
                $parts = array( 'numbers' => \expRADSurveyMarkdown::numbers( $report, $language ) );
                foreach ( $what === 'all' && $survey !== null ? \expRADSurveyMarkdown::PARTS : array() as $part )
                    $parts[$part] = \expRADSurveyMarkdown::part( $part, $survey, $language );
                foreach ( $parts as $part => $text )
                {
                    $page = \expRADSurveyMarkdown::replacePart( $page, $part, $text );
                    if ( $page === false )
                    {
                        $this->error( "FAIL $file has no marks for the part $part" );
                        return false;
                    }
                }
                $written[$file] = $page;
            }

        foreach ( $written as $file => $text )
        {
            if ( is_file( $file ) && file_get_contents( $file ) === $text )
            {
                $this->output( "same    $file" );
                continue;
            }
            if ( @file_put_contents( $file, $text ) === false )
            {
                $this->error( "FAIL cannot write $file" );
                return false;
            }
            $this->output( "written $file" );
        }

        return true;
    }
}

}
