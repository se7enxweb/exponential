<?php
/**
 * @description Bring new source strings into every catalogue of a translation directory: machine-drafted with the glossary, or from worklists a translator filled in, checked by the rules of TRANSLATING.md before anything is written; --check for CI
 * @alias exp:i18n:draft
 *
 * File containing the exp:i18n:draft command (doc/eng-us/translation-drafts.md). It uses expI18nDraft and an
 * expI18nDraftEngine (i18n.ini [TranslationDraftSettings]). No database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expi18ndraft extends \Exponential\Runnable\Command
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
                'description' => "Translation drafts: new source strings into every catalogue (doc/eng-us/translation-drafts.md)\n" .
                                 "\n" .
                                 "./console exp:i18n:draft status --input=strings.json         per catalogue: how many strings are missing\n" .
                                 "./console exp:i18n:draft status --input=strings.json --check exit 1 when one is missing or breaks a rule (CI)\n" .
                                 "./console exp:i18n:draft translate --input=strings.json      draft the missing ones with the engine (expai),\n" .
                                 "                                                             check them and write them into every catalogue\n" .
                                 "./console exp:i18n:draft export --input=strings.json --out=var/tmp/drafts\n" .
                                 "                                                             one worklist <locale>.json a catalogue, to fill in\n" .
                                 "./console exp:i18n:draft import --input=strings.json --from=var/tmp/drafts\n" .
                                 "                                                             check the filled worklists and write them\n" .
                                 "\n" .
                                 "The input is a JSON list of { context, source, comment } or a TSV file (context, source, comment).\n" .
                                 "--catalogue=extension/<name>/translations works on an extension's catalogues; --locale=ger-DE,fre-FR on some.\n" .
                                 "--dry-run checks and counts, writes nothing. Running it again changes nothing.\n" .
                                 "\n" .
                                 "Exit code: 0 fine, 1 problems found (a string missing or failing a rule), 2 usage error.",
                'use-session'    => false,
                'use-modules'    => false,
                'use-extensions' => true
            )
        );
        $options = $this->startup( '[input:][catalogue:][locale:][out:][from:][engine:][model:][batch:][jobs:][dry-run][replace][check]', '[ACTION]', array(
            'input'     => 'The strings: a JSON list of { context, source, comment }, or TSV (context TAB source [TAB comment])',
            'catalogue' => 'The translation directory, relative to the installation (default share/translations)',
            'locale'    => 'Only these catalogues, comma separated (ger-DE,fre-FR)',
            'out'       => 'With export: the directory of the worklists; with translate: also keep the drafts there',
            'from'      => 'With import: the directory of the filled worklists',
            'engine'    => 'With translate: expai (default, i18n.ini [TranslationDraftSettings] Engine) or custom (EngineClass)',
            'model'     => 'With translate and expai: the model alias (default: [TranslationDraftSettings] Model, else expai\'s default)',
            'batch'     => 'With translate: strings per request (default [TranslationDraftSettings] BatchSize)',
            'jobs'      => 'With translate: catalogues translated at the same time (default [TranslationDraftSettings] Jobs)',
            'dry-run'   => 'Check and count, write nothing',
            'replace'   => 'Change finished translations too (default: a finished translation that passes the checks stays)',
            'check'     => 'With status: exit 1 when a string is missing or breaks a rule in a catalogue'
        ) );

        $action = isset( $options['arguments'][0] ) ? strtolower( trim( $options['arguments'][0] ) ) : 'status';
        if ( !in_array( $action, array( 'status', 'translate', 'export', 'import' ), true ) || empty( $options['input'] ) || !is_string( $options['input'] ) )
        {
            $cli->error( 'Usage: ./console exp:i18n:draft status|translate|export|import --input=<strings.json> [--catalogue=...] [--locale=...] (see --help)' );
            $this->shutdown( self::EXIT_USAGE );
            return;
        }
        $root = defined( 'EXP_ROOT_DIR' ) ? EXP_ROOT_DIR : getcwd();
        $catalogue = isset( $options['catalogue'] ) && is_string( $options['catalogue'] ) && $options['catalogue'] !== '' ? $options['catalogue'] : 'share/translations';
        try
        {
            if ( strpos( $catalogue, '..' ) !== false || $catalogue[0] === '/' )
                throw new \RuntimeException( '--catalogue must be a directory below the installation' );
            $draft = new \expI18nDraft( $root, $catalogue );
            $rows = \expI18nDraft::readInput( self::path( $root, $options['input'] ) );
            $only = isset( $options['locale'] ) && is_string( $options['locale'] ) && $options['locale'] !== ''
                ? array_values( array_filter( array_map( 'trim', explode( ',', $options['locale'] ) ), 'strlen' ) ) : null;
            $locales = $draft->locales( $only );
            if ( !$locales )
                throw new \RuntimeException( "No catalogue below $catalogue" );
            $cli->output( sprintf( '%d strings, %d catalogues below %s', count( $rows ), count( $locales ), $catalogue ) );
            $method = 'action' . ucfirst( $action );
            $code = $this->$method( $draft, $rows, $locales, $options, $root );
        }
        catch ( \RuntimeException $e )
        {
            $cli->error( $e->getMessage() );
            $code = self::EXIT_USAGE;
        }
        $this->shutdown( $code );
    }

    /** @return string a path relative to the installation, or absolute */
    protected static function path( $root, $path )
    {
        return $path !== '' && $path[0] === '/' ? $path : $root . '/' . $path;
    }

    /** @return array the settings of i18n.ini [TranslationDraftSettings] */
    protected static function draftSettings()
    {
        $ini = \eZINI::instance( 'i18n.ini' );
        return $ini->hasGroup( 'TranslationDraftSettings' ) ? $ini->group( 'TranslationDraftSettings' ) : array();
    }

    /**
     * status: per catalogue the strings that are missing or break a rule.
     */
    protected function actionStatus( \expI18nDraft $draft, array $rows, array $locales, array $options, $root )
    {
        $cli = $this->cli();
        $missing = $draft->missing( $rows, $locales );
        $short = 0;
        foreach ( $missing as $locale => $list )
        {
            if ( $list )
            {
                $short++;
                $cli->output( sprintf( '%-8s %d of %d missing', $locale, count( $list ), count( $rows ) ) );
            }
        }
        $have = $draft->entries( \expI18nDraft::TEMPLATE );
        $noTemplate = 0;
        foreach ( $rows as $row )
        {
            if ( !isset( $have[\expI18nDraft::key( $row )] ) )
                $noTemplate++;
        }
        if ( $noTemplate && is_file( $draft->file( \expI18nDraft::TEMPLATE ) ) )
            $cli->output( sprintf( '%-8s %d of %d missing', \expI18nDraft::TEMPLATE, $noTemplate, count( $rows ) ) );
        $ok = !$short && !( $noTemplate && is_file( $draft->file( \expI18nDraft::TEMPLATE ) ) );
        $cli->output( $ok ? sprintf( 'PASS: every string in all %d catalogues', count( $locales ) )
                          : sprintf( '%s: %d of %d catalogues miss strings', empty( $options['check'] ) ? 'OPEN' : 'FAIL', $short, count( $locales ) ) );
        return !$ok && !empty( $options['check'] ) ? self::EXIT_PROBLEMS : self::EXIT_OK;
    }

    /**
     * export: one worklist a catalogue with the strings it misses.
     */
    protected function actionExport( \expI18nDraft $draft, array $rows, array $locales, array $options, $root )
    {
        $cli = $this->cli();
        if ( empty( $options['out'] ) || !is_string( $options['out'] ) )
            throw new \RuntimeException( 'export needs --out=<directory>' );
        $dir = self::path( $root, $options['out'] );
        if ( !is_dir( $dir ) && !\eZDir::mkdir( $dir, false, true ) )
            throw new \RuntimeException( "Cannot create $dir" );
        $written = 0;
        foreach ( $draft->missing( $rows, $locales ) as $locale => $list )
        {
            if ( !$list || \expI18nDraft::isEnglish( $locale ) )
                continue;
            if ( empty( $options['dry-run'] ) )
                file_put_contents( "$dir/$locale.json", json_encode( $draft->worklist( $locale, $list ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
            $written++;
        }
        $cli->output( sprintf( 'PASS: %d worklists %s %s', $written, empty( $options['dry-run'] ) ? 'written to' : 'would be written to', $dir ) );
        return self::EXIT_OK;
    }

    /**
     * import: the filled worklists, checked and written; the template and the English catalogues as well.
     */
    protected function actionImport( \expI18nDraft $draft, array $rows, array $locales, array $options, $root )
    {
        if ( empty( $options['from'] ) || !is_string( $options['from'] ) )
            throw new \RuntimeException( 'import needs --from=<directory>' );
        $dir = self::path( $root, $options['from'] );
        $wanted = array();
        foreach ( $rows as $row )
            $wanted[\expI18nDraft::key( $row )] = true;
        $failed = $this->applyBase( $draft, $rows, $locales, $options );
        foreach ( $locales as $locale )
        {
            if ( \expI18nDraft::isEnglish( $locale ) || !is_file( "$dir/$locale.json" ) )
                continue;
            $data = json_decode( (string) file_get_contents( "$dir/$locale.json" ), true );
            if ( !is_array( $data ) || !isset( $data['strings'] ) || !is_array( $data['strings'] ) )
                throw new \RuntimeException( "$dir/$locale.json is not a worklist" );
            $filled = array();
            foreach ( $data['strings'] as $row )
            {
                if ( is_array( $row ) && isset( $row['context'], $row['source'], $row['translation'] ) && is_string( $row['translation'] ) && $row['translation'] !== '' )
                {
                    $row += array( 'comment' => '' );
                    if ( isset( $wanted[\expI18nDraft::key( $row )] ) )
                        $filled[] = $row;
                }
            }
            $failed += $this->report( $locale, $draft->apply( $locale, $filled, !empty( $options['dry-run'] ), !empty( $options['replace'] ) ) );
        }
        return $this->finish( $draft, $rows, $locales, $options, $failed );
    }

    /**
     * translate: the engine drafts what is missing, batch by batch; a draft that breaks a rule gets one more try with
     * the problems, then it is left out (reported). The catalogues are shared out over --jobs processes.
     */
    protected function actionTranslate( \expI18nDraft $draft, array $rows, array $locales, array $options, $root )
    {
        $cli = $this->cli();
        $settings = self::draftSettings();
        if ( isset( $options['model'] ) && is_string( $options['model'] ) && $options['model'] !== '' )
            $settings['Model'] = $options['model'];
        $engine = self::engine( isset( $options['engine'] ) && is_string( $options['engine'] ) ? $options['engine'] : '', $settings );
        $batch = max( 1, (int) ( isset( $options['batch'] ) ? $options['batch'] : ( isset( $settings['BatchSize'] ) ? $settings['BatchSize'] : 40 ) ) );
        $jobs = max( 1, (int) ( isset( $options['jobs'] ) ? $options['jobs'] : ( isset( $settings['Jobs'] ) ? $settings['Jobs'] : 4 ) ) );
        $out = isset( $options['out'] ) && is_string( $options['out'] ) && $options['out'] !== '' ? self::path( $root, $options['out'] ) : '';
        if ( $out !== '' && !is_dir( $out ) && !\eZDir::mkdir( $out, false, true ) )
            throw new \RuntimeException( "Cannot create $out" );

        $failed = $this->applyBase( $draft, $rows, $locales, $options );
        $todo = array();
        foreach ( $draft->missing( $rows, $locales ) as $locale => $list )
        {
            if ( $list && !\expI18nDraft::isEnglish( $locale ) )
                $todo[$locale] = $list;
        }
        if ( !$todo )
            return $this->finish( $draft, $rows, $locales, $options, $failed );
        if ( !$engine->ready() )
            throw new \RuntimeException( 'The engine is not ready: ' . $engine->describe() . '. Export the worklists instead (export --out=...).' );
        $cli->output( sprintf( 'Engine: %s; %d catalogues to draft, %d strings a request, %d at a time', $engine->describe(), count( $todo ), $batch, $jobs ) );

        $groups = array_chunk( array_keys( $todo ), (int) ceil( count( $todo ) / min( $jobs, count( $todo ) ) ) );
        if ( count( $groups ) > 1 && function_exists( 'pcntl_fork' ) )
        {
            $children = array();
            foreach ( $groups as $group )
            {
                $pid = pcntl_fork();
                if ( $pid === -1 )
                    throw new \RuntimeException( 'Cannot start a job' );
                if ( $pid === 0 )
                {
                    $n = 0;
                    foreach ( $group as $locale )
                        $n += $this->translateLocale( $draft, $engine, $locale, $todo[$locale], $batch, $options, $out );
                    // a job ends here: without a clean exit the shutdown handler reports an unfinished request
                    \eZExecution::setCleanExit();
                    exit( $n ? 1 : 0 );
                }
                $children[] = $pid;
            }
            foreach ( $children as $pid )
            {
                pcntl_waitpid( $pid, $status );
                if ( !pcntl_wifexited( $status ) || pcntl_wexitstatus( $status ) !== 0 )
                    $failed++;
            }
        }
        else
        {
            foreach ( $todo as $locale => $list )
                $failed += $this->translateLocale( $draft, $engine, $locale, $list, $batch, $options, $out );
        }
        return $this->finish( $draft, $rows, $locales, $options, $failed );
    }

    /**
     * Drafts and writes one catalogue.
     *
     * @return int strings that failed
     */
    protected function translateLocale( \expI18nDraft $draft, \expI18nDraftEngine $engine, $locale, array $list, $batch, array $options, $out )
    {
        $done = array();
        $failed = 0;
        foreach ( array_chunk( $list, $batch ) as $chunk )
        {
            $worklist = $draft->worklist( $locale, $chunk );
            try
            {
                $drafts = $engine->translate( $worklist );
                $feedback = array();
                foreach ( $chunk as $i => $row )
                {
                    $problems = isset( $drafts[$i] ) ? $draft->problems( $row['source'], $drafts[$i], $locale ) : array( 'not translated' );
                    if ( $problems )
                        $feedback[$i] = $problems;
                }
                if ( $feedback )
                {
                    foreach ( $engine->translate( $worklist, $feedback ) as $i => $text )
                        $drafts[$i] = $text;
                }
            }
            catch ( \RuntimeException $e )
            {
                $this->cli()->error( "$locale: " . $e->getMessage() );
                $drafts = array();
            }
            foreach ( $chunk as $i => $row )
            {
                $row['translation'] = isset( $drafts[$i] ) ? $drafts[$i] : '';
                $done[] = $row;
            }
        }
        if ( $out !== '' )
        {
            $worklist = $draft->worklist( $locale, $list );
            $worklist['strings'] = $done;
            file_put_contents( "$out/$locale.json", json_encode( $worklist, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n" );
        }
        return $failed + $this->report( $locale, $draft->apply( $locale, $done, !empty( $options['dry-run'] ), !empty( $options['replace'] ) ) );
    }

    /**
     * The template (every string unfinished) and the English catalogues (the source).
     *
     * @return int strings that failed
     */
    protected function applyBase( \expI18nDraft $draft, array $rows, array $locales, array $options )
    {
        $failed = 0;
        if ( is_file( $draft->file( \expI18nDraft::TEMPLATE ) ) )
            $failed += $this->report( \expI18nDraft::TEMPLATE, $draft->apply( \expI18nDraft::TEMPLATE, $rows, !empty( $options['dry-run'] ) ) );
        foreach ( $locales as $locale )
        {
            if ( \expI18nDraft::isEnglish( $locale ) )
                $failed += $this->report( $locale, $draft->apply( $locale, $rows, !empty( $options['dry-run'] ), !empty( $options['replace'] ) ) );
        }
        return $failed;
    }

    /**
     * One line for a catalogue, and each string that failed.
     *
     * @return int strings that failed
     */
    protected function report( $locale, array $result )
    {
        $cli = $this->cli();
        if ( $result['added'] || $result['updated'] || $result['failed'] )
            $cli->output( sprintf( '%-12s added %d, updated %d, kept %d, failed %d%s', $locale, $result['added'], $result['updated'], $result['kept'],
                                   count( $result['failed'] ), $result['written'] ? '' : ' (not written)' ) );
        foreach ( $result['failed'] as $f )
            $cli->error( sprintf( '  %s [%s] %s: %s', $locale, $f['row']['context'], $f['row']['source'], implode( '; ', $f['problems'] ) ) );
        return count( $result['failed'] );
    }

    /** @return int the exit code, after the final line */
    protected function finish( \expI18nDraft $draft, array $rows, array $locales, array $options, $failed )
    {
        $cli = $this->cli();
        if ( !empty( $options['dry-run'] ) )
        {
            $cli->output( $failed ? "FAIL: $failed strings break a rule (nothing written)" : 'PASS: dry run, nothing written' );
            return $failed ? self::EXIT_PROBLEMS : self::EXIT_OK;
        }
        $short = 0;
        foreach ( $draft->missing( $rows, $locales ) as $list )
            $short += $list ? 1 : 0;
        if ( !$failed && !$short )
        {
            $cli->output( sprintf( 'PASS: every string in all %d catalogues (clear the translation cache: php bin/php/ezcache.php --clear-tag=i18n)', count( $locales ) ) );
            return self::EXIT_OK;
        }
        $cli->output( sprintf( 'FAIL: %d strings failed, %d catalogues still miss strings (run it again, or export them for a translator)', $failed, $short ) );
        return self::EXIT_PROBLEMS;
    }

    /**
     * The engine: expai, or the class of [TranslationDraftSettings] EngineClass.
     *
     * @return \expI18nDraftEngine
     */
    protected static function engine( $name, array $settings )
    {
        $name = $name !== '' ? strtolower( $name ) : strtolower( isset( $settings['Engine'] ) ? (string) $settings['Engine'] : 'expai' );
        if ( $name === 'expai' )
            return new \expI18nDraftEngineExpai( $settings );
        if ( $name === 'custom' )
        {
            $class = isset( $settings['EngineClass'] ) ? trim( (string) $settings['EngineClass'] ) : '';
            if ( $class === '' || !class_exists( $class ) || !in_array( 'expI18nDraftEngine', class_implements( $class ), true ) )
                throw new \RuntimeException( "[TranslationDraftSettings] EngineClass=$class does not implement expI18nDraftEngine" );
            return new $class( $settings );
        }
        throw new \RuntimeException( "Unknown engine $name (expai or custom)" );
    }
}

}
