<?php
/**
 * The translation catalogue of library custom tags (share/translations-customtags). No database.
 *
 *  CT-T1  the strings of the library tags: label, description, attribute and option labels, once each
 *  CT-T2  a translation is read from the tag catalogue of the locale; unfinished messages and other contexts are not
 *  CT-T3  the shipped catalogues: one per locale of share/translations, every sample tag string finished in ger-DE
 *  CT-T4  labels, option labels and the editor's tag title use the translation
 *  CT-T5  a message with a comment is the translation in that place only (<tag>/<attribute>)
 *  CT-T6  every option of a select attribute has a German name, also one without AttributeOptionLabel[] (the editor
 *         shows the value in words)
 *  CT-T7  strings() collects the name of every option of every library tag and every color token, as the editor's
 *         dialog shows it, and each is in the untranslated template and in eng-US
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagTranslationsTest extends PHPUnit\Framework\TestCase
{
    protected function tearDown(): void
    {
        expCustomTagTranslations::$locale = null;
        expCustomTagTranslations::reset();
        parent::tearDown();
    }

    protected static function registry()
    {
        return expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'note', 'box', 'plain' ) ),
            'note' => array( 'Label' => 'Note', 'Description' => 'A short note.', 'Family' => 'text',
                             'CustomAttributes' => array( 'kind', 'title' ), 'AttributeType' => array( 'kind' => 'select' ),
                             'AttributeOptions' => array( 'kind' => 'info;tip' ), 'AttributeLabel' => array( 'kind' => 'Kind', 'title' => 'Title' ),
                             'AttributeOptionLabel' => array( 'kind/info' => 'Information', 'kind/tip' => 'Tip' ) ),
            'box' => array( 'Label' => 'Box', 'Family' => 'layout', 'CustomAttributes' => array( 'title' ), 'AttributeLabel' => array( 'title' => 'Title' ) ),
            'plain' => array( 'CustomAttributes' => array( 'x' ) ),
        ) );
    }

    /** CT-T1 */
    public function testStrings()
    {
        $sources = array_column( expCustomTagTranslations::strings( self::registry() ), 'source' );
        sort( $sources );
        $this->assertSame( array( 'A short note.', 'Box', 'Information', 'Kind', 'Note', 'Tip', 'Title' ), $sources );
        foreach ( expCustomTagTranslations::strings( self::registry() ) as $string )
            $this->assertSame( 'content/customtags', $string['context'] );
        $this->assertSame( array( 'Box', 'Title' ), array_column( expCustomTagTranslations::strings( self::registry(), 'layout' ), 'source' ) );
        // an option without a label is collected as its value in words
        $registry = expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'note' ) ),
            'note' => array( 'Label' => 'Note', 'Family' => 'text', 'CustomAttributes' => array( 'side' ), 'AttributeType' => array( 'side' => 'select' ),
                             'AttributeOptions' => array( 'side' => 'left_side;right-side;2' ), 'AttributeLabel' => array( 'side' => 'Side' ),
                             'AttributeOptionLabel' => array( 'side/right-side' => 'On the right' ) ),
        ) );
        $sources = array_column( expCustomTagTranslations::strings( $registry ), 'source' );
        sort( $sources, SORT_STRING );
        $this->assertSame( array( '2', 'Left side', 'Note', 'On the right', 'Side' ), $sources );
    }

    /** CT-T2 */
    public function testParse()
    {
        $file = sys_get_temp_dir() . '/exp-customtag-ts-' . getmypid() . '.ts';
        file_put_contents( $file, '<?xml version="1.0" encoding="utf-8"?><!DOCTYPE TS><TS version="2.0" language="de_DE">'
            . '<context><name>content/customtags</name>'
            . '<message><source>Note</source><translation>Notiz</translation></message>'
            . '<message><source>Box</source><translation type="unfinished">Kasten</translation></message>'
            . '<message><source>Fish &amp; chips</source><translation>Fisch &amp; Pommes</translation></message>'
            . '</context><context><name>design/admin</name><message><source>Tip</source><translation>Tipp</translation></message></context></TS>' );
        $this->assertSame( array( 'Note' => 'Notiz', 'Fish & chips' => 'Fisch & Pommes' ), expCustomTagTranslations::parse( $file ) );
        unlink( $file );
    }

    /** CT-T3 */
    public function testShippedCatalogues()
    {
        $root = dirname( __DIR__, 5 );
        foreach ( glob( $root . '/share/translations/*/translation.ts' ) as $file )
        {
            $locale = basename( dirname( $file ) );
            $this->assertFileExists( $root . '/share/translations-customtags/' . $locale . '/translation.ts', $locale );
        }
        expCustomTagTranslations::$locale = 'ger-DE';
        $previous = getcwd();
        chdir( $root );
        try
        {
            $table = expCustomTagTranslations::parse( 'share/translations-customtags/ger-DE/translation.ts' );
            foreach ( array( 'Callout' => 'Hinweiskasten', 'Collapsible section' => 'Ausklappbarer Abschnitt', 'Video player' => 'Videoplayer' ) as $source => $translation )
                $this->assertSame( $translation, $table[$source] ?? null, $source );
        }
        finally
        {
            chdir( $previous );
        }
    }

    /** CT-T4 */
    public function testLabelsUseTheTranslation()
    {
        $root = dirname( __DIR__, 5 );
        $previous = getcwd();
        chdir( $root );
        try
        {
            expCustomTagTranslations::$locale = 'ger-DE';
            $registry = expCustomTagRegistry::fromBlocks( array(
                'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'callout' ) ),
                'callout' => array( 'Label' => 'Callout', 'Description' => 'A highlighted note that draws attention to a tip, a warning or other information.',
                                    'CustomAttributes' => array( 'variant' ), 'AttributeType' => array( 'variant' => 'select' ),
                                    'AttributeOptions' => array( 'variant' => 'info;warning' ), 'AttributeLabel' => array( 'variant' => 'Kind' ),
                                    'AttributeOptionLabel' => array( 'variant/warning' => 'Warning' ) ),
            ) );
            $definition = $registry->definition( 'callout' );
            $this->assertSame( 'Hinweiskasten', $definition->translatedLabel() );
            $this->assertSame( 'Callout', $definition->label(), 'the English label stays the source' );
            $this->assertStringStartsWith( 'Ein hervorgehobener Hinweis', $definition->translatedDescription() );
            $attributes = $definition->attributes();
            $this->assertSame( 'Art', $attributes['variant']->translatedLabel() );
            $this->assertSame( 'Warnung', $attributes['variant']->optionLabel( 'warning' ) );
            $this->assertSame( 'info', $attributes['variant']->optionLabel( 'info' ), 'no label: the value' );
            expCustomTagTranslations::$locale = 'xyz-XY';
            expCustomTagTranslations::reset();
            $this->assertSame( 'Callout', $definition->translatedLabel(), 'no catalogue: the source' );
        }
        finally
        {
            chdir( $previous );
        }
    }

    /** CT-T5 */
    public function testACommentNamesThePlace()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        try
        {
            expCustomTagTranslations::$locale = 'ger-DE';
            $registry = expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() );
            $label = function ( $tag, $attribute ) use ( $registry ) {
                return $registry->definition( $tag )->attribute( $attribute )->translatedLabel();
            };
            $this->assertSame( 'Bis', $label( 'date_range', 'end' ) );
            $this->assertSame( 'An', $label( 'memo_header', 'to' ) );
            $this->assertSame( 'Nach', $label( 'map_route', 'to' ) );
            $this->assertSame( 'Fach', $label( 'lesson_plan', 'subject' ) );
            $this->assertSame( 'Betreff', $label( 'memo_header', 'subject' ) );
            $this->assertSame( 'Leistungspunkte', $label( 'study_program', 'credits' ) );
            $this->assertSame( 'Mitwirkende', $registry->definition( 'credits_section' )->translatedLabel() );
            $this->assertSame( 'Verteilung', $label( 'cluster', 'justify' ) );
            $this->assertSame( 'Kürzel', $label( 'stock_quote', 'symbol' ) );
            foreach ( array( 'icon_box', 'section_break', 'inline_separator', 'end_mark' ) as $tag )
                $this->assertSame( 'Symbol', $label( $tag, 'symbol' ), $tag );
            $this->assertSame( 'Nummer', $label( 'chapter_opener', 'number' ) );
            $this->assertSame( 'Zahl', $label( 'social_proof_stat', 'value' ) );
            $this->assertSame( 'Zahl', $registry->definition( 'trend_indicator' )->attribute( 'unit_kind' )->optionLabel( 'number' ) );
        }
        finally
        {
            chdir( $previous );
        }
    }

    /** CT-T6 */
    public function testEveryOptionHasAGermanName()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        try
        {
            $table = expCustomTagTranslations::parse( 'share/translations-customtags/ger-DE/translation.ts' );
            $missing = array();
            $options = 0;
            foreach ( expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() )->libraryDefinitions() as $definition )
            {
                foreach ( $definition->attributes() as $name => $attribute )
                {
                    foreach ( $attribute->type === 'select' ? $attribute->options : array() as $option )
                    {
                        $options++;
                        $label = isset( $attribute->optionLabels[$option] ) && $attribute->optionLabels[$option] !== '' ? $attribute->optionLabels[$option] : expCustomTagEditorCatalog::humanize( $option );
                        if ( !isset( $table[$label] ) )
                            $missing[] = $definition->name() . '/' . $name . '/' . $option . ': ' . $label;
                    }
                }
            }
            $this->assertGreaterThan( 500, $options );
            $this->assertSame( array(), $missing );
        }
        finally
        {
            chdir( $previous );
        }
    }

    /** CT-T7 */
    public function testEveryOptionNameIsCollected()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        try
        {
            $registry = expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() );
            $collected = array_fill_keys( array_column( expCustomTagTranslations::strings( $registry ), 'source' ), true );
            // the names the editor's dialog asks a translation for, worked out here and not by the collector
            $names = array();
            foreach ( $registry->libraryDefinitions() as $definition )
            {
                foreach ( $definition->attributes() as $name => $attribute )
                {
                    $options = $attribute->type === 'color' ? expCustomTagAttribute::colorTokens() : ( $attribute->type === 'select' ? $attribute->options : array() );
                    foreach ( $options as $option )
                    {
                        $label = isset( $attribute->optionLabels[$option] ) && $attribute->optionLabels[$option] !== '' ? $attribute->optionLabels[$option] : expCustomTagEditorCatalog::humanize( $option );
                        $names[$label] = $definition->name() . '/' . $name . '/' . $option . ': ' . $label;
                    }
                }
            }
            $this->assertGreaterThan( 500, count( $names ) );
            $this->assertSame( array(), array_values( array_diff_key( $names, $collected ) ), 'not collected by exp:customtag:strings' );
            foreach ( array( 'untranslated', 'eng-US' ) as $locale )
            {
                $sources = array();
                $dom = new DOMDocument();
                $this->assertTrue( $dom->load( "share/translations-customtags/$locale/translation.ts", LIBXML_NONET ) );
                foreach ( ( new DOMXPath( $dom ) )->query( '//context[name="' . expCustomTagTranslations::CONTEXT . '"]/message/source' ) as $source )
                    $sources[$source->textContent] = true;
                $this->assertSame( array(), array_values( array_diff_key( $names, $sources ) ), "not in share/translations-customtags/$locale" );
            }
        }
        finally
        {
            chdir( $previous );
        }
    }
}
