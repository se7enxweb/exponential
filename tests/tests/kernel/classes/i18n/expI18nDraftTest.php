<?php
/**
 * expI18nDraft and expI18nDraftEngineExpai (kernel/classes/i18n), what ./console exp:i18n:draft does, against a
 * private translation directory under var/tmp (a template, an English, a German and an Arabic catalogue, a GUIDE.md,
 * a glossary), no database, no network:
 *   - the input: JSON and TSV, duplicates once, bad entries refused
 *   - the checks: placeholders, tags, entities, whitespace, line breaks, empty, identical to English (allowed for
 *     English catalogues and texts of kept terms only), kept glossary terms, length
 *   - the glossaries: the table of GUIDE.md, the shared glossary, only the terms that appear
 *   - writing: a new message into its context, a new context, an unfinished message completed, a finished one kept
 *     (or replaced on request), a failing draft left out, the template unfinished, English the source; the rest of the
 *     file byte for byte; a second run changes nothing; a dry run writes nothing
 *   - the expai engine with a stand-in provider: the request (rules, glossary, numbered strings, a second try with
 *     the problems) and the answer parsed
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group ezi18n
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('ezi18n')]
class expI18nDraftTest extends PHPUnit\Framework\TestCase
{
    private $dir;

    const HEAD = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<!DOCTYPE TS>\n<TS version=\"2.0\">\n";

    protected function setUp(): void
    {
        $this->dir = dirname( __DIR__, 5 ) . '/var/tmp/phpunit-i18n-draft-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        $existing = "<context>\n    <name>design/standard/customtags</name>\n    <message>\n        <source>Old</source>\n        <translation>%s</translation>\n    </message>\n" .
                    "    <message>\n        <source>Open</source>\n        <translation type=\"unfinished\"></translation>\n    </message>\n</context>\n";
        $this->write( 'tr/untranslated/translation.ts', self::HEAD . sprintf( $existing, '' ) . "</TS>\n" );
        $this->write( 'tr/eng-US/translation.ts', self::HEAD . sprintf( $existing, 'Old' ) . "</TS>\n" );
        $this->write( 'tr/ger-DE/translation.ts', self::HEAD . sprintf( $existing, 'Alt' ) . "</TS>\n" );
        $this->write( 'tr/ara-SA/translation.ts', self::HEAD . "</TS>\n" );
        $this->write( 'tr/ger-DE/GUIDE.md', "# Deutsch\n\n## 3. Script\n\n| English | X |\n|---|---|\n| box | Nope |\n\n## 4. Glossary\n\n| English | German | Note |\n|---|---|---|\n" .
                                            "| attribute | Attribut | |\n| tag (HTML/XML) | Tag **(en)** | Custom-Tag |\n| class | Klasse | |\n\n## 5. Decisions\n\n| box | Kasten |\n" );
        $this->write( 'share/translations/glossary.json', json_encode( array( 'keep' => array( 'Exponential' => 'product', 'CSV' => 'format' ),
                                                                              'terms' => array( 'preset' => 'saved values', 'consent' => 'agreement' ) ) ) );
        $this->write( 'share/locale/ger-DE.ini', "[LanguageSettings]\nLanguageName=Deutsch\nInternationalLanguageName=German\n" );
    }

    protected function tearDown(): void
    {
        $this->remove( $this->dir );
    }

    private function write( $relative, $text )
    {
        $path = $this->dir . '/' . $relative;
        if ( !is_dir( dirname( $path ) ) )
            mkdir( dirname( $path ), 0777, true );
        file_put_contents( $path, $text );
    }

    private function remove( $path )
    {
        if ( is_dir( $path ) && !is_link( $path ) )
        {
            foreach ( scandir( $path ) as $entry )
            {
                if ( $entry !== '.' && $entry !== '..' )
                    $this->remove( $path . '/' . $entry );
            }
            rmdir( $path );
        }
        elseif ( file_exists( $path ) || is_link( $path ) )
            unlink( $path );
    }

    private function draft()
    {
        return new expI18nDraft( $this->dir, 'tr' );
    }

    private static function row( $source, $translation = null, $context = 'design/standard/customtags/media', $comment = '' )
    {
        $row = array( 'context' => $context, 'source' => $source, 'comment' => $comment );
        if ( $translation !== null )
            $row['translation'] = $translation;
        return $row;
    }

    public function testInputJsonAndTsv()
    {
        $this->write( 'in.json', json_encode( array( array( 'context' => 'c', 'source' => 'A' ), array( 'context' => 'c', 'source' => 'A' ),
                                                     array( 'context' => 'c', 'source' => 'B', 'comment' => 'label' ) ) ) );
        $rows = expI18nDraft::readInput( $this->dir . '/in.json' );
        $this->assertSame( array( array( 'context' => 'c', 'source' => 'A', 'comment' => '' ), array( 'context' => 'c', 'source' => 'B', 'comment' => 'label' ) ), $rows );

        $this->write( 'in.tsv', "# a comment\nc\tOne\\nTwo\n\nd\tThree\tnote\n" );
        $rows = expI18nDraft::readInput( $this->dir . '/in.tsv' );
        $this->assertSame( "One\nTwo", $rows[0]['source'] );
        $this->assertSame( 'note', $rows[1]['comment'] );

        $this->write( 'bad.json', json_encode( array( array( 'source' => 'no context' ) ) ) );
        $this->expectException( RuntimeException::class );
        expI18nDraft::readInput( $this->dir . '/bad.json' );
    }

    public function testLocalesLeaveOutTheTemplate()
    {
        $this->assertSame( array( 'ara-SA', 'eng-US', 'ger-DE' ), $this->draft()->locales() );
        $this->assertSame( array( 'ger-DE' ), $this->draft()->locales( array( 'ger-DE' ) ) );
        $this->expectException( RuntimeException::class );
        $this->draft()->locales( array( 'xxx-XX' ) );
    }

    public static function problemProvider()
    {
        return array(
            'fine' => array( 'Start at %seconds seconds', 'Start bei %seconds Sekunden', array() ),
            'empty' => array( 'Media', ' ', array( 'empty' ) ),
            'placeholder lost' => array( 'Start at %seconds seconds', 'Start bei Sekunden', array( 'placeholders' ) ),
            'placeholder glued' => array( 'Plan %plan', 'Plan %planen', array( 'placeholders' ) ),
            'tag lost' => array( 'Highlight <b>%plan</b>', 'Hervorheben %plan', array( 'tags' ) ),
            'entity lost' => array( 'A&nbsp;B', 'A B', array( 'entities' ) ),
            'trailing space' => array( 'Name: ', 'Name:', array( 'trailing whitespace' ) ),
            'line breaks' => array( "One\nTwo", 'Eins Zwei', array( 'line breaks' ) ),
            'identical' => array( 'Price table', 'Price table', array( 'identical to the English source' ) ),
            'identical, kept term and placeholder only' => array( 'CSV %n', 'CSV %n', array() ),
            'kept term translated' => array( 'Exponential editor', 'Exponentieller Editor', array( 'kept term Exponential missing' ) ),
            'too long' => array( 'Tone', trim( str_repeat( 'Farbton ', 10 ) ), array( 'too long' ) ),
            'too short' => array( 'The video loads only after the visitor gives consent.', 'Video.', array( 'too short' ) ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('problemProvider')]
    public function testProblems( $source, $translation, array $expected )
    {
        $got = array_map( function ( $p ) { return preg_replace( '/^(placeholders|tags|entities|too long|too short) .*/', '$1', $p ); },
                          $this->draft()->problems( $source, $translation, 'ger-DE' ) );
        $this->assertSame( $expected, $got );
    }

    public function testEnglishMayStayIdentical()
    {
        $this->assertSame( array(), $this->draft()->problems( 'Price table', 'Price table', 'eng-US' ) );
    }

    public function testGlossaries()
    {
        $draft = $this->draft();
        $this->assertSame( array( 'attribute' => 'Attribut', 'tag (HTML/XML)' => 'Tag (en) (Custom-Tag)', 'class' => 'Klasse' ), $draft->guideTerms( 'ger-DE' ) );
        $hints = $draft->hints( 'ger-DE', array( 'Insert a tag with these attributes', 'Apply the preset from the CSV file' ) );
        $this->assertSame( array( 'CSV' ), $hints['keep'] );
        $this->assertSame( array( 'attribute' => 'Attribut', 'tag (HTML/XML)' => 'Tag (en) (Custom-Tag)', 'preset' => 'saved values' ), $hints['terms'] );
        $this->assertSame( array(), $draft->guideTerms( 'ara-SA' ) );
    }

    public function testApplyWritesChecksAndIsIdempotent()
    {
        $draft = $this->draft();
        $file = $draft->file( 'ger-DE' );
        $before = file_get_contents( $file );
        $rows = array(
            self::row( 'Video', 'Video', 'design/standard/customtags', 'a noun' ),                     // identical: fails
            self::row( 'Open', 'Offen', 'design/standard/customtags' ),                              // unfinished: completed
            self::row( 'Old', 'Neu', 'design/standard/customtags' ),                                 // finished: kept
            self::row( 'Start at %seconds seconds', 'Start bei %seconds Sekunden' ),                 // new context
            self::row( 'Price <b>%plan</b>', 'Preis <b>%plan</b>', 'design/standard/customtags' ),  // into the context
        );
        $dry = $draft->apply( 'ger-DE', $rows, true );
        $this->assertSame( array( 2, 1, 1, false ), array( $dry['added'], $dry['updated'], $dry['kept'], $dry['written'] ) );
        $this->assertSame( $before, file_get_contents( $file ), 'a dry run writes nothing' );

        $result = $draft->apply( 'ger-DE', $rows );
        $this->assertSame( array( 2, 1, 1, true ), array( $result['added'], $result['updated'], $result['kept'], $result['written'] ) );
        $this->assertCount( 1, $result['failed'] );
        $this->assertSame( array( 'identical to the English source' ), $result['failed'][0]['problems'] );

        $entries = $draft->entries( 'ger-DE' );
        $this->assertSame( array( 'translation' => 'Offen', 'finished' => true ), $entries[expI18nDraft::key( $rows[1] )] );
        $this->assertSame( 'Alt', $entries[expI18nDraft::key( $rows[2] )]['translation'] );
        $this->assertSame( 'Start bei %seconds Sekunden', $entries[expI18nDraft::key( $rows[3] )]['translation'] );
        $this->assertSame( 'Preis <b>%plan</b>', $entries[expI18nDraft::key( $rows[4] )]['translation'] );
        $this->assertArrayNotHasKey( expI18nDraft::key( $rows[0] ), $entries );
        $text = file_get_contents( $file );
        $this->assertStringContainsString( '<source>Price &lt;b&gt;%plan&lt;/b&gt;</source>', $text );
        $this->assertSame( 1, substr_count( $text, '<name>design/standard/customtags</name>' ) );
        $this->assertStringStartsWith( self::HEAD . "<context>\n    <name>design/standard/customtags</name>\n    <message>\n        <source>Old</source>\n        <translation>Alt</translation>", $text );

        $again = $draft->apply( 'ger-DE', $rows );
        $this->assertSame( array( 0, 0, 4, false ), array( $again['added'], $again['updated'], $again['kept'], $again['written'] ) );
        $this->assertSame( $text, file_get_contents( $file ), 'a second run changes nothing' );

        $replaced = $draft->apply( 'ger-DE', array( $rows[2] ), false, true );
        $this->assertSame( 1, $replaced['updated'] );
        $this->assertSame( 'Neu', $draft->entries( 'ger-DE' )[expI18nDraft::key( $rows[2] )]['translation'] );
    }

    public function testTemplateAndEnglish()
    {
        $draft = $this->draft();
        $rows = array( self::row( 'Media' ), self::row( 'Open', null, 'design/standard/customtags' ) );
        $t = $draft->apply( expI18nDraft::TEMPLATE, $rows );
        $this->assertSame( array( 1, 1 ), array( $t['added'], $t['kept'] ) );
        $this->assertSame( array( 'translation' => '', 'finished' => false ), $draft->entries( expI18nDraft::TEMPLATE )[expI18nDraft::key( $rows[0] )] );
        $e = $draft->apply( 'eng-US', $rows );
        $this->assertSame( array( 1, 1 ), array( $e['added'], $e['updated'] ) );
        $this->assertSame( 'Open', $draft->entries( 'eng-US' )[expI18nDraft::key( $rows[1] )]['translation'] );
    }

    public function testMissingAndWorklist()
    {
        $draft = $this->draft();
        $rows = array( self::row( 'Old', null, 'design/standard/customtags' ), self::row( 'Insert a tag with a preset' ) );
        $missing = $draft->missing( $rows, array( 'ger-DE', 'ara-SA' ) );
        $this->assertSame( array( $rows[1] ), $missing['ger-DE'] );
        $this->assertCount( 2, $missing['ara-SA'] );
        $worklist = $draft->worklist( 'ger-DE', $missing['ger-DE'] );
        $this->assertSame( array( 'German', 'Deutsch', 'tr' ), array( $worklist['language'], $worklist['native_name'], $worklist['directory'] ) );
        $this->assertSame( '', $worklist['strings'][0]['translation'] );
        $this->assertArrayHasKey( 'preset', $worklist['glossary']['terms'] );
    }

    public function testExpaiEngineRequestAndAnswer()
    {
        $provider = new expI18nDraftTestProvider();
        $provider->answer = "Here:\n{\"1\": \"Start bei %seconds Sekunden\", \"2\": \"Voreinstellung\", \"9\": \"ignored\"}";
        $engine = new expI18nDraftEngineExpai( array( 'MaxTokens' => 1000 ), $provider );
        $this->assertTrue( $engine->ready() );
        $this->assertSame( 'expai test test-model', $engine->describe() );
        $draft = $this->draft();
        $worklist = $draft->worklist( 'ger-DE', array( self::row( 'Start at %seconds seconds' ), self::row( 'Preset', null, 'c', 'attribute label' ) ) );
        $this->assertSame( array( 0 => 'Start bei %seconds Sekunden', 1 => 'Voreinstellung' ), $engine->translate( $worklist ) );
        $request = $provider->requests[0];
        $this->assertSame( 1000, $request['max_tokens'] );
        $this->assertStringContainsString( 'German (Deutsch, locale ger-DE)', $request['system'] );
        $this->assertStringContainsString( 'preset => saved values', $request['system'] );
        $sent = json_decode( $request['messages'][0]['content'], true );
        $this->assertSame( array( 1, 2 ), array_keys( $sent ) );
        $this->assertSame( 'attribute label', $sent['2']['comment'] );

        $engine->translate( $worklist, array( 1 => array( 'empty' ) ) );
        $retry = json_decode( $provider->requests[1]['messages'][0]['content'], true );
        $this->assertSame( array( 2 ), array_keys( $retry ) );
        $this->assertStringContainsString( 'empty', $retry['2']['fix'] );

        $this->assertSame( array(), expI18nDraftEngineExpai::parse( 'no json', 2 ) );
        // an answer that repeats the shape of the question
        $this->assertSame( array( 0 => 'Preis', 1 => 'Name' ), expI18nDraftEngineExpai::parse( '{"1":{"source":"Price","translation":"Preis"},"2":"Name","3":{"x":"y"}}', 3 ) );
    }
}

/**
 * A stand-in for an expai provider: records the requests, answers with a fixed text.
 */
class expI18nDraftTestProvider
{
    public $requests = array();
    public $answer = '{}';

    public function send( array $request )
    {
        $this->requests[] = $request;
        return array( 'content' => array( array( 'type' => 'text', 'text' => $this->answer ) ) );
    }

    public function modelName()
    {
        return 'test-model';
    }

    public function providerId()
    {
        return 'test';
    }
}
