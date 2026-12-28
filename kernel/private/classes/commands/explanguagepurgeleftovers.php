<?php
/**
 * @description Remove what removed content languages left behind (drafts and old versions, names, URL aliases, states, tags, workflow events), so that their places are free for other languages; a dry run unless --apply
 * @alias exp:language:purge-leftovers
 *
 * File containing the exp:language:purge-leftovers command.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Explanguagepurgeleftovers extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array(
            'description' => "Remove what removed content languages left behind\n" .
                             "An installation has 62 places for content languages. A language can be removed while drafts, old\n" .
                             "versions, URL aliases, states, tags or workflow events still have it; its place is then not given\n" .
                             "to another language, or they would turn up in that one. This command shows them by table and\n" .
                             "removes them: a draft or old version that exists in no other language, else only the translation.\n" .
                             "An object, class, state or tag that exists in a removed language only, and a workflow event that\n" .
                             "is limited to one, stays and is listed (exit 1 with --apply). A version whose object is gone is\n" .
                             "removed. Without --apply nothing is removed, and the list says how many objects lose a version. A\n" .
                             "read or write that fails ends the run (exit 1); the output then says what was done and where the\n" .
                             "backup is.\n" .
                             "Removed drafts and versions cannot be restored, so --apply first makes the backup of\n" .
                             "exp:upgrade:backup (var/backup/upgrade/<time>/) and stops when that fails.\n" .
                             "\n" .
                             "./console exp:language:purge-leftovers\n" .
                             "./console exp:language:purge-leftovers --apply\n" .
                             "./console exp:language:purge-leftovers --apply --no-backup     (a backup was made another way)",
            'use-session' => false,
            'use-modules' => true,
            'use-extensions' => true,
        ) );
        $options = $this->startup( '[apply][dry-run][no-backup][format:]', '', array(
            'apply' => 'Make a backup and remove the leftovers; without it the command only lists them (a dry run)',
            'no-backup' => 'Remove without making a backup first',
            'dry-run' => 'The default: list what would be removed, change nothing',
            'format' => 'text (default) or json (the machine output exp-language-leftovers/1)',
        ) );
        $apply = self::applyRequested( $options );
        $format = !empty( $options['format'] ) ? $options['format'] : 'text';
        if ( $apply === null || !in_array( $format, array( 'text', 'json' ), true ) )
        {
            $this->error( $apply === null ? 'FAIL: --apply and --dry-run exclude each other' : 'FAIL: --format is text or json' );
            $this->shutdown( 2 );
        }

        $report = \expContentLanguageLeftovers::purge( false );
        if ( $apply && $report['changes'] && $report['error'] === null )
        {
            $backup = null;
            if ( empty( $options['no-backup'] ) )
            {
                $backup = \expUpgradeBackup::create( \eZDB::instance() );
                if ( !$backup['ok'] )
                {
                    $this->error( 'FAIL: nothing was removed, the backup failed: ' . implode( '; ', $backup['messages'] ) );
                    $this->shutdown( 1 );
                }
            }
            $report = \expContentLanguageLeftovers::purge( true );
            $report['backup'] = $backup ? $backup['dir'] : null;
        }
        else if ( $apply && $report['error'] !== null )
            // the list could not be finished: nothing was begun
            $report = array( 'changes' => array(), 'objects' => array() ) + $report;
        $exit = $report['error'] !== null || ( $apply && $report['kept'] ) ? 1 : 0;
        if ( $format === 'json' )
            $this->output( json_encode( array( 'schema' => 'exp-language-leftovers/1', 'dry_run' => !$apply ) + $report + array( 'exit' => $exit ), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        else
            foreach ( self::lines( $report, $apply ) as $line )
                $this->output( $line );
        $this->shutdown( $exit );
    }

    /**
     * The report as text. Pure.
     *
     * @param array $report see expContentLanguageLeftovers::purge()
     * @param bool $apply
     * @return string[]
     */
    public static function lines( array $report, $apply )
    {
        $error = isset( $report['error'] ) ? 'FAIL: stopped, ' . $report['error'] : null;
        if ( $error !== null && !$report['leftovers'] )
            return array( $error . '; nothing was changed' );
        if ( !$report['leftovers'] && !$report['kept'] )
            return array( 'No removed content language left anything behind.', 'PASS' );
        $lines = array( $report['leftovers'] ? 'Left behind by removed content languages, by the id of the language:' : 'No removed content language left anything behind.' );
        foreach ( $report['leftovers'] as $bit => $counts )
            $lines[] = "  $bit: " . \expContentLanguagePlaces::describe( array( $counts ) );
        if ( !empty( $report['backup'] ) )
            $lines[] = 'Backup: ' . $report['backup'];
        $lines[] = $apply ? ( $error !== null ? 'Changed until the error:' : 'Changed:' ) : 'Would change (dry run, nothing changed; --apply makes the change):';
        foreach ( $report['changes'] as $text => $number )
            $lines[] = "  $text: $number";
        if ( !$report['changes'] )
            $lines[] = '  nothing';
        if ( $report['objects'] )
            $lines[] = sprintf( $apply ? 'Objects that lost a version or draft: %d (%d in all)' : 'WARN objects that would lose a version or draft: %d (%d in all); --apply makes a backup first',
                                count( $report['objects'] ), array_sum( $report['objects'] ) );
        foreach ( $report['kept'] as $text )
            $lines[] = 'WARN stays: ' . $text . ( strpos( $text, 'workflow event ' ) === 0 ? '; choose its languages in the workflow (without one it applies to every language)'
                                                                                             : '; translate it into a content language or remove it' ) . ', then run the command again';
        if ( $error !== null )
            $lines[] = $error . ( $apply ? '; the change it happened in was not counted, run the command again' : '; the list is not complete' ) .
                       ( !empty( $report['backup'] ) ? '. The state before is in the backup ' . $report['backup'] : '' );
        else
            $lines[] = $apply && $report['kept'] ? 'FAIL (exit 1)' : 'PASS';
        return $lines;
    }
}

}
