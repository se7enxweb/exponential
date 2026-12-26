<?php
/**
 * The translations of library custom tags: labels, descriptions, attribute labels and option labels, in context
 * content/customtags. They live in a catalogue of their own, share/translations-customtags/<locale>/translation.ts
 * (and <extension>/translations-customtags/<locale>/translation.ts of the extensions in site.ini [RegionalSettings]
 * TranslationExtensions[]), so tens of thousands of tags never grow the administration's catalogue, and the strings are
 * read only where a tag is offered or rendered. Each catalogue is compiled once into a PHP array below
 * var/cache/customtags/translations/ (kept until a catalogue changes). A text the tag catalogue lacks is looked up in
 * the regular catalogues (ezpI18n), so a site's own translation there keeps working.
 *
 *   expCustomTagTranslations::tr( 'Collapsible section' );     // "Ausklappbarer Abschnitt" in ger-DE
 *   expCustomTagTranslations::strings( $registry );            // the input of exp:i18n:draft for every library tag
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagTranslations
{
    /** The context of every custom tag string */
    const CONTEXT = 'content/customtags';

    /** The directory below the installation and below each extension */
    const DIRECTORY = 'translations-customtags';

    /** @var array locale => source => translation, for this request */
    protected static $tables = array();

    /** @var string|null a locale set by a test */
    public static $locale = null;

    /**
     * The translation of a custom tag string in the current locale; the source when there is none.
     *
     * @param string $source the English text from content.ini
     * @return string
     */
    public static function tr( $source )
    {
        $source = (string)$source;
        if ( $source === '' )
            return '';
        $locale = self::locale();
        if ( $locale !== null && $locale !== 'eng-GB' )
        {
            $table = self::table( $locale );
            if ( isset( $table[$source] ) )
                return $table[$source];
        }
        if ( self::$locale === null && class_exists( 'ezpI18n' ) && class_exists( 'eZINI' ) )
            return ezpI18n::tr( self::CONTEXT, $source );
        return $source;
    }

    /** @return string|null the locale whose catalogue is read, null when text translation is off */
    public static function locale()
    {
        if ( self::$locale !== null )
            return self::$locale;
        if ( !class_exists( 'eZINI' ) || !class_exists( 'eZLocale' ) )
            return null;
        if ( eZINI::instance()->variable( 'RegionalSettings', 'TextTranslation' ) === 'disabled' )
            return null;
        return eZLocale::instance()->localeFullCode();
    }

    /**
     * The catalogue files of a locale, kernel first: a later file wins for the same source.
     *
     * @param string $locale
     * @return string[]
     */
    public static function files( $locale )
    {
        $roots = array( 'share/' . self::DIRECTORY );
        if ( class_exists( 'eZINI' ) && class_exists( 'eZExtension' ) )
        {
            $ini = eZINI::instance();
            if ( $ini->hasVariable( 'RegionalSettings', 'TranslationExtensions' ) )
            {
                foreach ( eZExtension::expandedPathList( (array)$ini->variable( 'RegionalSettings', 'TranslationExtensions' ), self::DIRECTORY ) as $path )
                    $roots[] = $path;
            }
        }
        $files = array();
        foreach ( $roots as $root )
        {
            $file = $root . '/' . $locale . '/translation.ts';
            if ( is_file( $file ) )
                $files[] = $file;
        }
        return $files;
    }

    /**
     * source => translation of a locale, from the compiled cache or the catalogues.
     *
     * @param string $locale
     * @return array
     */
    public static function table( $locale )
    {
        if ( isset( self::$tables[$locale] ) )
            return self::$tables[$locale];
        $files = self::files( $locale );
        if ( !$files )
            return self::$tables[$locale] = array();
        $key = $locale;
        foreach ( $files as $file )
            $key .= "\n" . $file . ':' . filemtime( $file ) . ':' . filesize( $file );
        $cacheFile = class_exists( 'eZSys' ) ? eZSys::cacheDirectory() . '/customtags/translations/' . preg_replace( '/[^A-Za-z@_-]/', '', $locale ) . '-' . md5( $key ) . '.php' : '';
        if ( $cacheFile !== '' && is_file( $cacheFile ) )
        {
            $table = include $cacheFile;
            if ( is_array( $table ) )
                return self::$tables[$locale] = $table;
        }
        $table = array();
        foreach ( $files as $file )
            $table = array_merge( $table, self::parse( $file ) );
        if ( $cacheFile !== '' )
        {
            if ( is_dir( dirname( $cacheFile ) ) || eZDir::mkdir( dirname( $cacheFile ), false, true ) )
            {
                $temporary = $cacheFile . '.' . getmypid() . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
                if ( @file_put_contents( $temporary, "<?php\nreturn " . var_export( $table, true ) . ";\n" ) !== false && !@rename( $temporary, $cacheFile ) )
                    @unlink( $temporary );
            }
        }
        return self::$tables[$locale] = $table;
    }

    /**
     * The finished translations of context content/customtags in one catalogue (no DTD, no entities, no network).
     *
     * @param string $file
     * @return array source => translation
     */
    public static function parse( $file )
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( (string)file_get_contents( $file ), LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        $table = array();
        if ( !$ok )
            return $table;
        foreach ( $dom->getElementsByTagName( 'context' ) as $context )
        {
            $name = $context->getElementsByTagName( 'name' )->item( 0 );
            if ( !$name || trim( $name->textContent ) !== self::CONTEXT )
                continue;
            foreach ( $context->getElementsByTagName( 'message' ) as $message )
            {
                $source = $message->getElementsByTagName( 'source' )->item( 0 );
                $translation = $message->getElementsByTagName( 'translation' )->item( 0 );
                if ( !$source || !$translation || $translation->getAttribute( 'type' ) !== '' || $translation->textContent === '' )
                    continue;
                $table[$source->textContent] = $translation->textContent;
            }
        }
        return $table;
    }

    /** Forgets the tables of this request (tests, persistent workers after a deploy). */
    public static function reset()
    {
        self::$tables = array();
    }

    /**
     * Every string of the library tags, as the input of ./console exp:i18n:draft: the label and description of each
     * tag, the labels of its attributes and of their options. Each string once.
     *
     * @param expCustomTagRegistry $registry
     * @param string|null $family only the tags of this family
     * @return array list of array( 'context' => content/customtags, 'source' => ... )
     */
    public static function strings( expCustomTagRegistry $registry, $family = null )
    {
        $seen = array();
        foreach ( $registry->libraryDefinitions() as $definition )
        {
            if ( $family !== null && $family !== '' && (string)$definition->get( 'family', '' ) !== $family )
                continue;
            $texts = array( $definition->label(), (string)$definition->get( 'description', '' ) );
            foreach ( $definition->attributes() as $attribute )
            {
                $texts[] = $attribute->label;
                foreach ( $attribute->optionLabels as $label )
                    $texts[] = $label;
            }
            foreach ( $texts as $text )
            {
                if ( $text !== '' )
                    $seen[$text] = true;
            }
        }
        $strings = array();
        foreach ( array_keys( $seen ) as $source )
            $strings[] = array( 'context' => self::CONTEXT, 'source' => (string)$source );
        return $strings;
    }
}
