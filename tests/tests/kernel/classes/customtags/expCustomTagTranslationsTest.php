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
 *  CT-T8  in every catalogue two options of one list have different names, so that an editor can tell them apart
 *  CT-T9  in every catalogue the texts a template chooses between by one attribute differ, so that a reader can tell
 *         them apart: a safety notice never prints one word for WARNING and CAUTION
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

    /**
     * The choices that have the same text in a catalogue (upper and lower case count as the same; a text the
     * catalogue does not have is shown in English).
     *
     * @param array $lists the place => array( the choice's place => its English text )
     */
    protected static function sameTexts( array $lists, array $table, $locale )
    {
        $same = array();
        foreach ( $lists as $place => $choices )
        {
            $seen = array();
            foreach ( $choices as $key => $source )
            {
                $text = $table[$source . "\0" . $key] ?? $table[$source] ?? $source;
                $seen[mb_strtolower( trim( $text ), 'UTF-8' )][$source] = true;
            }
            foreach ( $seen as $text => $sources )
            {
                if ( count( $sources ) > 1 )
                    $same[] = "$locale $place: " . implode( ', ', array_keys( $sources ) ) . " = $text";
            }
        }
        return $same;
    }

    /** The finished messages of one context of a catalogue: source => text, and source NUL comment => text. */
    protected static function messages( $file, $context )
    {
        $table = array();
        $dom = new DOMDocument();
        self::assertTrue( $dom->load( $file, LIBXML_NONET ), $file );
        $xpath = new DOMXPath( $dom );
        foreach ( $xpath->query( '//context[name="' . $context . '"]/message[translation[not(@type)]]' ) as $message )
        {
            $text = $xpath->evaluate( 'string(translation)', $message );
            $comment = $xpath->evaluate( 'string(comment)', $message );
            if ( $text !== '' )
                $table[$xpath->evaluate( 'string(source)', $message ) . ( $comment === '' ? '' : "\0" . $comment )] = $text;
        }
        return $table;
    }

    /**
     * The texts a template chooses between: each {if}{elseif}{else} chain whose conditions all compare the same
     * attribute with a value (eq( $customtag.value.signal, 'danger' )) and whose branches write one text each.
     */
    protected static function choices( $template )
    {
        $template = preg_replace( '/\{\*.*?\*\}/s', '', $template );
        $context = preg_quote( expCustomTagTranslations::TEMPLATE_CONTEXT, '/' );
        $lists = $open = array();
        $position = 0;
        preg_match_all( '/\{(if|elseif|else|\/if)\b([^{}]*)\}/', $template, $tokens, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
        foreach ( $tokens as $token )
        {
            if ( $open )
            {
                preg_match_all( "/'((?:[^'\\\\]|\\\\.)*)'\s*\|\s*i18n\(\s*'$context'/", substr( $template, $position, $token[0][1] - $position ), $texts );
                $chain = &$open[count( $open ) - 1];
                $branch = count( $chain['texts'] ) - 1;
                $chain['texts'][$branch] = array_merge( $chain['texts'][$branch], array_map( 'stripslashes', $texts[1] ) );
                unset( $chain );
            }
            $position = $token[0][1] + strlen( $token[0][0] );
            if ( $token[1][0] === '/if' )
            {
                $chain = array_pop( $open );
                $single = array();
                foreach ( $chain['texts'] as $texts )
                {
                    if ( count( $texts ) === 1 )
                        $single[] = $texts[0];
                }
                if ( count( array_unique( $chain['attributes'] ) ) === 1 && $chain['attributes'][0] !== '' && count( array_unique( $single ) ) > 1 )
                    $lists[$chain['attributes'][0] . ' #' . count( $lists )] = $single;
                continue;
            }
            if ( $token[1][0] === 'if' )
                $open[] = array( 'attributes' => array(), 'texts' => array() );
            $last = count( $open ) - 1;
            $open[$last]['texts'][] = array();
            if ( $token[1][0] !== 'else' )
                $open[$last]['attributes'][] = preg_match( "/eq\(\s*\\\$customtag\.\w+\.(\w+)\s*,\s*'/", $token[2][0], $m ) ? $m[1] : '';
        }
        return $lists;
    }

    /** CT-T8 */
    public function testTheOptionsOfOneListDiffer()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        try
        {
            $lists = array();
            foreach ( expCustomTagRegistry::fromBlocks( eZINI::instance( 'content.ini' )->groups() )->libraryDefinitions() as $definition )
            {
                foreach ( $definition->attributes() as $name => $attribute )
                {
                    $place = $definition->name() . '/' . $name;
                    foreach ( $attribute->type === 'select' ? $attribute->options : array() as $option )
                        $lists[$place]["$place/$option"] = isset( $attribute->optionLabels[$option] ) && $attribute->optionLabels[$option] !== '' ? $attribute->optionLabels[$option] : expCustomTagEditorCatalog::humanize( $option );
                }
            }
            $this->assertGreaterThan( 300, count( $lists ) );
            $this->assertSame( array( 'xx a/b: One, Two = same' ), self::sameTexts( array( 'a/b' => array( 'a/b/1' => 'One', 'a/b/2' => 'Two' ) ), array( 'One' => 'Same', 'Two' => 'SAME' ), 'xx' ) );
            $this->assertSame( array(), self::sameTexts( array( 'a/b' => array( 'a/b/1' => 'One', 'a/b/2' => 'Two' ) ), array( 'One' => 'Same', 'Two' => 'SAME', "Two\0a/b/2" => 'Other' ), 'xx' ), 'the message with a comment wins' );
            $same = array();
            foreach ( glob( 'share/translations-customtags/*/translation.ts' ) as $file )
                $same = array_merge( $same, self::sameTexts( $lists, self::messages( $file, expCustomTagTranslations::CONTEXT ), basename( dirname( $file ) ) ) );
            $this->assertSame( array(), $same );
        }
        finally
        {
            chdir( $previous );
        }
    }

    /** CT-T9 */
    public function testTheTextsATemplateChoosesBetweenDiffer()
    {
        $previous = getcwd();
        chdir( dirname( __DIR__, 5 ) );
        try
        {
            $lists = array();
            foreach ( glob( 'design/*/templates/content/datatype/view/ezxmltags/*.tpl' ) as $file )
            {
                foreach ( self::choices( file_get_contents( $file ) ) as $attribute => $texts )
                    $lists[basename( $file, '.tpl' ) . '/' . $attribute] = $texts;
            }
            $this->assertGreaterThan( 40, count( $lists ) );
            $this->assertSame( array( 'DANGER', 'CAUTION', 'NOTICE', 'WARNING' ), $lists['safety_notice/signal #0'] ?? null, 'the levels of a safety notice are compared' );
            $same = array();
            foreach ( glob( 'share/translations-customtags/*/translation.ts' ) as $file )
                $same = array_merge( $same, self::sameTexts( $lists, self::messages( $file, expCustomTagTranslations::TEMPLATE_CONTEXT ), basename( dirname( $file ) ) ) );
            $this->assertSame( array(), $same );
        }
        finally
        {
            chdir( $previous );
        }
    }
}
