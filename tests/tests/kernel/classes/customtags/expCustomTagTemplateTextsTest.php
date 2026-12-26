<?php
/**
 * The texts the templates of library custom tags write themselves come from the tag catalogue. No database; the
 * catalogues of an extension of its own below var/tmp are used, with locales no installation has (qaa-*).
 *
 *  CT-X1  lookup order: tag catalogue, then the regular catalogue, then the source; arguments are inserted
 *  CT-X2  the locale is asked at every call: switching it back and forth never mixes translations
 *  CT-X3  a locale without a catalogue follows the translation fallbacks; eng-GB is the source
 *  CT-X4  an extension's own catalogue adds to the kernel's and wins for the same text, with and without a comment
 *  CT-X5  the i18n operator gives the same text at run time, compiled, and compiled with arguments
 *  CT-X6  no other context asks the tag catalogue
 *  CT-X7  the texts are read from the templates (both contexts, escapes, comments), for a family and for all
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expCustomTagTemplateTextsTest extends PHPUnit\Framework\TestCase
{
    const CONTEXT = 'design/standard/content/datatype/customtag';

    private $directory;
    private $extension;
    private $saved = array();
    private $savedGlobals = array();
    private $locale;

    protected function setUp(): void
    {
        chdir( dirname( __DIR__, 5 ) );
        $this->directory = 'var/tmp/phpunit-tag-texts-' . getmypid() . '-' . bin2hex( random_bytes( 4 ) );
        // a name of its own per test: eZExtension keeps the path of a name for the process
        $name = 'qaatags' . bin2hex( random_bytes( 4 ) );
        $extension = $this->extension = $this->directory . '/extension/' . $name;
        mkdir( $extension, 0777, true );
        mkdir( $this->directory . '/kernel', 0777, true );
        $this->set( 'site.ini', 'ExtensionSettings', 'ExtensionDirectory', $this->directory . '/extension' );
        $this->set( 'site.ini', 'RegionalSettings', 'TranslationExtensions', array( $name ) );
        $this->set( 'site.ini', 'RegionalSettings', 'TranslationRepository', $this->directory . '/kernel/' );
        $this->set( 'site.ini', 'RegionalSettings', 'TextTranslation', 'enabled' );
        $this->set( 'i18n.ini', 'TranslationSettings', 'FallbackLanguages', array( 'qaa-CC' => 'qaa-AA' ) );
        $this->set( 'i18n.ini', 'TranslationSettings', 'FallbackMode', 'first' );
        foreach ( array( 'eZTSTranslationTables', 'eZTranslatorManagerInstance' ) as $key )
        {
            $this->savedGlobals[$key] = array_key_exists( $key, $GLOBALS ) ? array( $GLOBALS[$key] ) : null;
            unset( $GLOBALS[$key] );
        }
        $this->locale = eZLocale::instance()->LocaleCode;
        $this->reset();

        $this->ts( $extension . '/translations-customtags/qaa-AA', self::CONTEXT, array( 'Buy' => 'AA-tag', 'From %1' => 'AA-from %1', 'Open' => 'AA-open' ), array( 'Open' => array( 'verb' => 'AA-open-verb' ) ) );
        $this->ts( $extension . '/translations-customtags/qaa-BB', self::CONTEXT, array( 'Buy' => 'BB-tag' ) );
        $this->ts( $this->directory . '/kernel/qaa-AA', self::CONTEXT, array( 'Buy' => 'AA-admin', 'Only there' => 'AA-only' ) );
        $this->ts( $this->directory . '/kernel/qaa-BB', self::CONTEXT, array( 'Buy' => 'BB-admin' ) );
    }

    protected function tearDown(): void
    {
        foreach ( array_reverse( $this->saved ) as $row )
        {
            list( $file, $block, $name, $value ) = $row;
            if ( $value === null )
                eZINI::instance( $file )->removeSetting( $block, $name );
            else
                eZINI::instance( $file )->setVariable( $block, $name, $value[0] );
        }
        foreach ( $this->savedGlobals as $key => $value )
        {
            unset( $GLOBALS[$key] );
            if ( $value !== null )
                $GLOBALS[$key] = $value[0];
        }
        $this->reset();
        eZDir::recursiveDelete( $this->directory );
    }

    private function reset()
    {
        expCustomTagTranslations::reset();
        expI18nFallbackResolver::resetInstances();
        ezpI18n::reset();
    }

    private function set( $file, $block, $name, $value )
    {
        $ini = eZINI::instance( $file );
        $this->saved[] = array( $file, $block, $name, $ini->hasVariable( $block, $name ) ? array( $ini->variable( $block, $name ) ) : null );
        $ini->setVariable( $block, $name, $value );
    }

    private function ts( $directory, $context, array $texts, array $commented = array() )
    {
        mkdir( $directory, 0777, true );
        $xml = '';
        foreach ( $commented as $source => $rows )
            foreach ( $rows as $comment => $translation )
                $xml .= "<message><source>$source</source><comment>$comment</comment><translation>$translation</translation></message>";
        foreach ( $texts as $source => $translation )
            $xml .= "<message><source>$source</source><translation>$translation</translation></message>";
        file_put_contents( "$directory/translation.ts", '<?xml version="1.0" encoding="utf-8"?><!DOCTYPE TS><TS version="2.0"><context><name>' . $context . "</name>$xml</context></TS>" );
    }

    /** ezpI18n::translateText() with a given locale, as tr() calls it with the current one */
    private static function text( $locale, $source, $comment = null, $arguments = null, $context = self::CONTEXT )
    {
        $found = ezpI18n::customTagText( $context, $source, $comment, $locale );
        return $found === null ? null : strtr( $found, (array)$arguments );
    }

    private function useLocale( $code )
    {
        $locale = eZLocale::instance();
        $locale->LocaleCode = $code;
        $locale->CountryVariation = '';
    }

    /** CT-X1 */
    public function testLookupOrder()
    {
        $locale = eZLocale::instance();
        $saved = array( $locale->LocaleCode, $locale->CountryVariation );
        try
        {
            $this->useLocale( 'qaa-AA' );
            $this->assertSame( 'qaa-AA', $locale->localeFullCode() );
            $this->assertSame( 'AA-tag', ezpI18n::tr( self::CONTEXT, 'Buy' ), 'the tag catalogue first' );
            $this->assertSame( 'AA-from 5', ezpI18n::tr( self::CONTEXT, 'From %1', null, array( '5' ) ) );
            $this->assertSame( 'AA-only', ezpI18n::tr( self::CONTEXT, 'Only there' ), 'then the regular catalogue' );
            $this->assertSame( 'Nowhere 5', ezpI18n::tr( self::CONTEXT, 'Nowhere %1', null, array( '5' ) ), 'then the source' );
        }
        finally
        {
            list( $locale->LocaleCode, $locale->CountryVariation ) = $saved;
        }
    }

    /** CT-X2 */
    public function testLocaleSwitch()
    {
        $locale = eZLocale::instance();
        $saved = array( $locale->LocaleCode, $locale->CountryVariation );
        try
        {
            foreach ( array( 'qaa-AA' => 'AA-tag', 'qaa-BB' => 'BB-tag', 'eng-GB' => 'Buy', 'qaa-CC' => 'AA-tag' ) as $code => $expected )
            {
                for ( $i = 0; $i < 2; $i++ )
                {
                    $this->useLocale( $code );
                    $this->assertSame( $expected, ezpI18n::tr( self::CONTEXT, 'Buy' ), $code );
                    $this->useLocale( 'qaa-BB' );
                    $this->assertSame( 'BB-tag', ezpI18n::tr( self::CONTEXT, 'Buy' ), "after $code" );
                }
            }
        }
        finally
        {
            list( $locale->LocaleCode, $locale->CountryVariation ) = $saved;
        }

        // the extensions are a setting of the siteaccess: another siteaccess in the same process has its own table
        $access = isset( $GLOBALS['eZCurrentAccess'] ) ? $GLOBALS['eZCurrentAccess'] : null;
        try
        {
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'qaa_with', 'type' => 1 );
            $this->assertSame( 'AA-tag', self::text( 'qaa-AA', 'Buy' ) );
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'qaa_without', 'type' => 1 );
            eZINI::instance()->setVariable( 'RegionalSettings', 'TranslationExtensions', array() );
            $this->assertNull( self::text( 'qaa-AA', 'Buy' ) );
        }
        finally
        {
            unset( $GLOBALS['eZCurrentAccess'] );
            if ( $access !== null )
                $GLOBALS['eZCurrentAccess'] = $access;
        }
    }

    /** CT-X3 */
    public function testFallback()
    {
        $this->assertSame( 'AA-tag', self::text( 'qaa-CC', 'Buy' ), 'FallbackLanguages[qaa-CC]=qaa-AA' );
        $this->assertNull( self::text( 'qaa-BB', 'Open' ), 'a locale with a catalogue of its own does not fall back (FallbackMode=first)' );
        eZINI::instance( 'i18n.ini' )->setVariable( 'TranslationSettings', 'FallbackLanguages', array( 'qaa-BB' => 'qaa-AA' ) );
        eZINI::instance( 'i18n.ini' )->setVariable( 'TranslationSettings', 'FallbackMode', 'merge' );
        $this->reset();
        $this->assertSame( 'AA-open', self::text( 'qaa-BB', 'Open' ), 'FallbackMode=merge fills the gap' );
        $this->assertSame( 'BB-tag', self::text( 'qaa-BB', 'Buy' ), 'and keeps the own translation' );
    }

    /** CT-X4 */
    public function testExtensionCatalogue()
    {
        $this->ts( $this->extension . '/translations-customtags/ger-DE', self::CONTEXT, array( 'Load from %provider' => 'Eigener Text %provider' ) );
        $this->assertSame( 'Eigener Text X', self::text( 'ger-DE', 'Load from %provider', null, array( '%provider' => 'X' ) ), 'the extension wins' );
        $this->assertSame( 'Dieser Inhalt kann nicht angezeigt werden.', self::text( 'ger-DE', 'This content cannot be shown.' ), 'the kernel text stays' );
        $this->assertSame( 'AA-open-verb', self::text( 'qaa-AA', 'Open', 'verb' ) );
        $this->assertSame( 'AA-open', self::text( 'qaa-AA', 'Open', 'other' ) );
        $this->assertSame( 'AA-open', self::text( 'qaa-AA', 'Open' ) );
    }

    /** CT-X5 */
    public function testOperator()
    {
        $locale = eZLocale::instance();
        $saved = array( $locale->LocaleCode, $locale->CountryVariation );
        try
        {
            $this->useLocale( 'qaa-AA' );
            $operator = new eZi18nOperator();
            $value = 'From %1';
            $operator->modify( null, 'i18n', array(), '', '', $value, array( 'context' => self::CONTEXT, 'comment' => '', 'arguments' => array( '7' ) ), null );
            $this->assertSame( 'AA-from 7', $value );

            $node = array();
            $resource = array();
            $constant = function ( $text ) { return array( eZTemplateNodeTool::createStringElement( $text ) ); };
            $parameters = array( $constant( 'Buy' ), $constant( self::CONTEXT ) );
            $compiled = $operator->i18nTrans( 'i18n', $node, null, $resource, null, null, null, null, $parameters );
            $this->assertSame( 'AA-tag', eZTemplateNodeTool::elementConstantValue( $compiled ) );

            $parameters = array( $constant( 'From %1' ), $constant( self::CONTEXT ), $constant( '' ), $constant( 'x' ) );
            $compiled = $operator->i18nTrans( 'i18n', $node, null, $resource, null, null, null, null, $parameters );
            $this->assertStringContainsString( 'AA-from %1', var_export( $compiled, true ) );
        }
        finally
        {
            list( $locale->LocaleCode, $locale->CountryVariation ) = $saved;
        }
    }

    /** CT-X6 */
    public function testOtherContextsAreNotLookedUp()
    {
        $this->ts( $this->extension . '/translations-customtags/qaa-EE', 'design/standard/node/view', array( 'Buy' => 'never' ) );
        $this->assertNull( self::text( 'qaa-EE', 'Buy', null, null, 'design/standard/node/view' ) );
        $this->assertNull( self::text( 'qaa-EE', 'Buy', null, null, null ) );
        $tables = new ReflectionProperty( 'expCustomTagTranslations', 'tables' );
        if ( PHP_VERSION_ID < 80100 )
            $tables->setAccessible( true );
        $this->assertSame( array(), $tables->getValue(), 'nothing was loaded' );
    }

    /** CT-X7 */
    public function testStringsOfTemplates()
    {
        $directory = $this->directory . '/design/standard/templates/' . expCustomTagTranslations::TEMPLATES;
        mkdir( $directory . '/email', 0777, true );
        file_put_contents( $directory . '/note.tpl', "{'It\\'s new'|i18n( '" . self::CONTEXT . "' )} {'Open'|i18n('" . self::CONTEXT . "', 'verb')} {'Other'|i18n( 'design/standard/node' )}" );
        file_put_contents( $directory . '/email/note.tpl', "{'Mail %1'|i18n( 'content/customtags', , array( 1 ) )}{'It\\'s new'|i18n( '" . self::CONTEXT . "' )}" );
        file_put_contents( $directory . '/box.tpl', "{'Box text'|i18n( '" . self::CONTEXT . "' )}" );
        $registry = expCustomTagRegistry::fromBlocks( array(
            'CustomTagSettings' => array( 'AvailableCustomTags' => array( 'note', 'box' ) ),
            'note' => array( 'Label' => 'Note', 'Family' => 'text' ), 'box' => array( 'Label' => 'Box', 'Family' => 'layout' ) ) );
        $designs = array( $this->directory . '/design' );
        $strings = expCustomTagTranslations::templateStrings( $registry, 'text', $designs );
        usort( $strings, function ( $a, $b ) { return strcmp( $a['source'], $b['source'] ); } );
        $this->assertSame( array( array( 'context' => self::CONTEXT, 'source' => "It's new" ),
                                  array( 'context' => 'content/customtags', 'source' => 'Mail %1' ),
                                  array( 'context' => self::CONTEXT, 'source' => 'Open', 'comment' => 'verb' ) ), $strings );
        $all = array_column( expCustomTagTranslations::templateStrings( $registry, null, $designs ), 'source' );
        $this->assertContains( 'Box text', $all );
        $this->assertContains( 'Load from %provider', $all, 'the texts of the consent facade' );
    }
}
