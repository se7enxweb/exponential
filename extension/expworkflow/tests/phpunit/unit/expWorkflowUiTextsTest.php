<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Every text the admin UI shows is in the three translation files, in the context the call site names. D:add-workflow-admin-ui/8
 */

use PHPUnit\Framework\TestCase;

class expWorkflowUiTextsTest extends TestCase
{
    private function root(): string
    {
        return dirname( __DIR__, 3 );
    }

    /** @return array context => string[] the texts the code asks for */
    private function used(): array
    {
        $used = array();
        $it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $this->root(), FilesystemIterator::SKIP_DOTS ) );
        foreach ( $it as $file )
        {
            $path = $file->getPathname();
            $rel = substr( $path, strlen( $this->root() ) + 1 );
            if ( strpos( $rel, 'tests/' ) === 0 || strpos( $rel, 'translations/' ) === 0 )
                continue;
            $source = null;
            if ( substr( $path, -4 ) === '.tpl' )
            {
                $source = (string) file_get_contents( $path );
                preg_match_all( "/'((?:[^'\\\\\\\\]|\\\\\\\\.)*)'\\s*\\|\\s*i18n\\(\\s*'(extension\\/expworkflow[a-z\\/]*)'/", $source, $m, PREG_SET_ORDER );
                foreach ( $m as $x )
                    $used[$x[2]][$x[1]] = true;
            }
            elseif ( substr( $path, -4 ) === '.php' )
            {
                $source = (string) file_get_contents( $path );
                preg_match_all( "/ezpI18n::tr\\(\\s*'(extension\\/expworkflow[a-z\\/]*)',\\s*'((?:[^'\\\\]|\\\\.)*)'/", $source, $m, PREG_SET_ORDER );
                foreach ( $m as $x )
                    $used[$x[1]][str_replace( "\\'", "'", $x[2] )] = true; // PHP source escapes the apostrophe
            }
        }
        // error texts are passed on as plain strings: sentences in the three action classes
        foreach ( array( 'designactions', 'runtimeactions', 'serverfunctions' ) as $name )
        {
            $code = (string) file_get_contents( $this->root() . '/classes/expworkflow' . $name . '.php' );
            preg_match_all( "/'([A-Z][^'\\\\\\\\]*\\.)'/", $code, $m );
            foreach ( $m[1] as $text )
                $used['extension/expworkflow/error'][$text] = true;
        }
        // action labels are translated with a variable text in forIdentifier(): the catalogue stands for them
        foreach ( expWorkflowEditorConfig::ACTION_LABELS as $label )
            $used['extension/expworkflow/action'][$label] = true;
        return $used;
    }

    /** @return array context => string[] key => translation */
    private function file( string $locale ): array
    {
        $xml = simplexml_load_file( $this->root() . '/translations/' . $locale . '/translation.ts' );
        self::assertNotFalse( $xml );
        $have = array();
        foreach ( $xml->context as $context )
        {
            foreach ( $context->message as $message )
                $have[(string) $context->name][(string) $message->source] = trim( (string) $message->translation );
        }
        return $have;
    }

    public static function locales(): array
    {
        return array( 'untranslated' => array( 'untranslated' ), 'eng-GB' => array( 'eng-GB' ), 'ger-DE' => array( 'ger-DE' ) );
    }

    public function testTheScanFindsTheThreeContexts(): void
    {
        $used = $this->used();
        foreach ( array( 'extension/expworkflow', 'extension/expworkflow/editor', 'extension/expworkflow/error' ) as $context )
            self::assertNotEmpty( $used[$context] ?? array(), $context );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testEveryTextIsTranslated( string $locale ): void
    {
        $have = $this->file( $locale );
        $missing = array();
        foreach ( $this->used() as $context => $texts )
        {
            foreach ( array_keys( $texts ) as $text )
            {
                if ( !isset( $have[$context][$text] ) )
                    $missing[] = $context . ': ' . $text;
                elseif ( $locale !== 'untranslated' && $have[$context][$text] === '' )
                    $missing[] = $context . ': ' . $text . ' (empty)';
            }
        }
        self::assertSame( array(), $missing, $locale );
    }

    /** The cancel refusal of the server function. D:fix-workflow-security-hardening/4 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testTheCancelRefusalIsInEveryFile( string $locale ): void
    {
        $text = 'You may not cancel this workflow.';
        self::assertTrue( isset( $this->used()['extension/expworkflow/error'][$text] ), 'the server function uses it' );
        $have = $this->file( $locale );
        self::assertArrayHasKey( $text, $have['extension/expworkflow/error'] ?? array(), $locale );
        $expected = array( 'untranslated' => '', 'eng-GB' => $text, 'ger-DE' => 'Sie dürfen diesen Workflow nicht abbrechen.' );
        self::assertSame( $expected[$locale], $have['extension/expworkflow/error'][$text] );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testNoTextIsUnused( string $locale ): void
    {
        $used = $this->used();
        $keys = array_merge( expWorkflowValidator::MESSAGE_KEYS, expWorkflowValidator::ACTION_MESSAGE_KEYS, expWorkflowBindingResolver::MESSAGE_KEYS,
            array( expWorkflowOverview::NEVER_RUNS, expWorkflowOverview::CALLBACK_NOT_READY, expWorkflowOverview::GATE_MISSING, expWorkflowOverview::GATE_TWICE, expWorkflowOverview::DOUBLE_APPROVAL ) );
        // hook messages are keys passed on by the hook rules and the hook views; the menu text comes from menu.ini
        foreach ( array( 'classes', 'modules' ) as $dir )
        {
            foreach ( glob( $this->root() . '/' . $dir . '/{,*/}*.php', GLOB_BRACE ) as $path )
            {
                preg_match_all( "/'(hook_[a-z_]+)'/", (string) file_get_contents( $path ), $m );
                $keys = array_merge( $keys, $m[1] );
            }
        }
        preg_match_all( '/^LinkDescriptions\\[expworkflow_[a-z]+\\]=(.+)$/m', (string) file_get_contents( $this->root() . '/settings/menu.ini.append.php' ), $m );
        $keys = array_merge( $keys, array_map( 'trim', $m[1] ) );
        $unused = array();
        foreach ( $this->file( $locale ) as $context => $texts )
        {
            if ( strpos( $context, 'extension/expworkflow' ) !== 0 )
                continue;
            foreach ( array_keys( $texts ) as $text )
            {
                if ( !isset( $used[$context][$text] ) && !( $context === 'extension/expworkflow' && in_array( $text, $keys, true ) ) )
                    $unused[] = $context . ': ' . $text;
            }
        }
        self::assertSame( array(), $unused, $locale );
    }

    /** Every shipped action's label is in the catalogue and in all three files. D:fix-workflow-browser-findings/8 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testEveryActionLabelIsCataloguedAndTranslated( string $locale ): void
    {
        $ini = (string) file_get_contents( $this->root() . '/settings/expworkflow.ini.append.php' );
        preg_match_all( '/^\\[Action_[^\\]]+\\]\\s*\\R\\s*Class=(\\w+)/m', $ini, $m );
        self::assertCount( count( expWorkflowEditorConfig::ACTION_LABELS ), $m[1], 'one catalogue entry per shipped action' );
        $have = $this->file( $locale )['extension/expworkflow/action'] ?? array();
        foreach ( $m[1] as $class )
        {
            $code = (string) file_get_contents( $this->root() . '/classes/' . strtolower( $class ) . '.php' );
            self::assertSame( 1, preg_match( "/function label\\(\\)\\s*\\{\\s*return '([^']+)';/", $code, $label ), $class );
            self::assertContains( $label[1], expWorkflowEditorConfig::ACTION_LABELS, $class );
            self::assertArrayHasKey( $label[1], $have, $locale . ': ' . $label[1] );
            if ( $locale !== 'untranslated' )
                self::assertNotSame( '', $have[$label[1]], $locale . ': ' . $label[1] );
        }
    }

    public function testAGermanLabelIsTheTranslatedOne(): void
    {
        $have = $this->file( 'ger-DE' )['extension/expworkflow/action'];
        self::assertSame( array( 'Benachrichtigen', 'Verstecken', 'Aufdecken', 'Webhook', 'KI-Entwurf', 'Übersetzungsprüfung', 'Freigabe-Mail', 'Newsletter versenden' ),
            array_values( array_map( fn( $l ) => $have[$l], expWorkflowEditorConfig::ACTION_LABELS ) ) );
    }

    /** The texts of the translation round in the tab. D:add-workflow-translation-join/8 */
    #[\PHPUnit\Framework\Attributes\DataProvider( 'locales' )]
    public function testTheTranslationRoundTextsAreInEveryFile( string $locale ): void
    {
        $used = $this->used()['extension/expworkflow/editor'] ?? array();
        $have = $this->file( $locale )['extension/expworkflow/editor'] ?? array();
        foreach ( array( 'Translations:', 'in progress in "%stage"', 'not started', 'all translations finished', 'Part of the translation round of version %version in "%stage".' ) as $text )
        {
            self::assertArrayHasKey( $text, $used, $text );
            self::assertArrayHasKey( $text, $have, $locale . ': ' . $text );
        }
        if ( $locale === 'ger-DE' )
            self::assertSame( 'alle Übersetzungen fertig', $have['all translations finished'] );
    }
}
