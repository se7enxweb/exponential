<?php
/**
 * The translations of library custom tags: labels, descriptions, attribute labels and option labels (context
 * content/customtags) and the texts the tags' templates write themselves (context
 * design/standard/content/datatype/customtag). They live in a catalogue of their own,
 * share/translations-customtags/<locale>/translation.ts (and <extension>/translations-customtags/<locale>/translation.ts
 * of the extensions in site.ini [RegionalSettings] TranslationExtensions[]), so tens of thousands of tags never grow the
 * administration's catalogue, and the strings are read only where a tag is offered or rendered. Each catalogue is
 * compiled once per context into a PHP array below var/cache/customtags/translations/ (kept until a catalogue changes).
 * A locale without a catalogue of its own follows the translation fallbacks (i18n.ini [TranslationSettings]). A text the
 * tag catalogue lacks is looked up in the regular catalogues (ezpI18n), so a site's own translation there keeps working.
 *
 *   expCustomTagTranslations::tr( 'Collapsible section' );     // "Ausklappbarer Abschnitt" in ger-DE
 *   {'Choose a plan'|i18n( 'design/standard/content/datatype/customtag' )}   in a tag's template (ezpI18n asks lookup())
 *   expCustomTagTranslations::strings( $registry );            // the input of exp:i18n:draft for every library tag
 *   expCustomTagTranslations::templateStrings( $registry );    // and for the texts of their templates
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expCustomTagTranslations
{
    /** The context of the labels and descriptions */
    const CONTEXT = 'content/customtags';

    /** The context of the texts the tags' templates write themselves (also compared in ezpI18n::customTagText()) */
    const TEMPLATE_CONTEXT = 'design/standard/content/datatype/customtag';

    /** The templates of the tags below a design's templates directory */
    const TEMPLATES = 'content/datatype/view/ezxmltags';

    /** The texts of the consent facade, which PHP writes (expCustomTagConsent, expCustomTagRenderer) */
    const CODE_TEXTS = array( 'This content is hosted by %provider. When you load it, %provider receives data about your visit.',
                              'Load from %provider', 'This content cannot be shown.' );

    /** The directory below the installation and below each extension */
    const DIRECTORY = 'translations-customtags';

    /**
     * @var array context => locale and siteaccess => source => translation. The siteaccess is part of the key because
     * its settings choose the extensions and the fallbacks, and a persistent worker serves many of them.
     */
    protected static $tables = array();

    /** @var string|null a locale set by a test */
    public static $locale = null;

    /**
     * The translation of a custom tag string in the current locale; the source when there is none. One English word can
     * need two translations ("To" of a date range and of a memo): a catalogue message with a <comment> naming the place,
     * <tag>, <tag>/<attribute> or <tag>/<attribute>/<option>, wins over the message without one.
     *
     * @param string $source the English text from content.ini
     * @param string|null $comment the place the text is used in
     * @return string
     */
    public static function tr( $source, $comment = null )
    {
        $source = (string)$source;
        if ( $source === '' )
            return '';
        $locale = self::locale();
        if ( $locale !== null && $locale !== 'eng-GB' )
        {
            $translation = self::lookup( self::CONTEXT, $source, $comment, $locale );
            if ( $translation !== null )
                return $translation;
        }
        if ( self::$locale === null && class_exists( 'ezpI18n' ) && class_exists( 'eZINI' ) )
            return ezpI18n::tr( self::CONTEXT, $source, $comment );
        return $source;
    }

    /**
     * A text's translation in the tag catalogue of a locale; null when it has none.
     *
     * @param string $context CONTEXT or TEMPLATE_CONTEXT
     * @param string $source
     * @param string|null $comment
     * @param string $locale
     * @return string|null
     */
    public static function lookup( $context, $source, $comment, $locale )
    {
        $table = self::table( $locale, $context );
        if ( $comment !== null && $comment !== '' && isset( $table[$source . "\0" . $comment] ) )
            return $table[$source . "\0" . $comment];
        return isset( $table[$source] ) ? $table[$source] : null;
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
     * source => translation of a locale, from the compiled cache or the catalogues. A locale without a catalogue takes
     * the first of its translation fallbacks that has one; with FallbackMode=merge every fallback fills the gaps.
     *
     * @param string $locale
     * @param string $context
     * @return array
     */
    public static function table( $locale, $context = self::CONTEXT )
    {
        $access = isset( $GLOBALS['eZCurrentAccess']['name'] ) ? $GLOBALS['eZCurrentAccess']['name'] : '';
        $key = $locale . '|' . $access;
        if ( isset( self::$tables[$context][$key] ) )
            return self::$tables[$context][$key];
        $table = array();
        $files = self::files( $locale );
        if ( $files )
            $table = self::compiled( $locale, $context, $files );
        if ( class_exists( 'expI18nFallbackResolver' ) )
        {
            $resolver = expI18nFallbackResolver::instance();
            $merge = $resolver->mode() === 'merge';
            if ( !$files || $merge )
            {
                foreach ( $resolver->chain( $locale ) as $fallback )
                {
                    if ( $fallback === 'eng-GB' )
                        break; // the source texts
                    $fallbackFiles = $fallback === 'untranslated' ? array() : self::files( $fallback );
                    if ( !$fallbackFiles )
                        continue;
                    $table += self::compiled( $fallback, $context, $fallbackFiles );
                    if ( !$merge )
                        break;
                }
            }
        }
        return self::$tables[$context][$key] = $table;
    }

    /**
     * The merged catalogue files of one locale and context, compiled into a PHP array below the cache directory.
     *
     * @param string $locale
     * @param string $context
     * @param string[] $files
     * @return array
     */
    protected static function compiled( $locale, $context, array $files )
    {
        $key = $locale . "\n" . $context;
        foreach ( $files as $file )
            $key .= "\n" . $file . ':' . filemtime( $file ) . ':' . filesize( $file );
        $cacheFile = class_exists( 'eZSys' ) ? eZSys::cacheDirectory() . '/customtags/translations/' . preg_replace( '/[^A-Za-z@_-]/', '', $locale ) . '-' . md5( $key ) . '.php' : '';
        if ( $cacheFile !== '' && is_file( $cacheFile ) )
        {
            $table = include $cacheFile;
            if ( is_array( $table ) )
                return $table;
        }
        $table = array();
        foreach ( $files as $file )
            $table = self::parse( $file, $context ) + $table; // a later file wins; not array_merge(), which renumbers a text such as '14'
        if ( $cacheFile !== '' )
        {
            if ( is_dir( dirname( $cacheFile ) ) || eZDir::mkdir( dirname( $cacheFile ), false, true ) )
            {
                $temporary = $cacheFile . '.' . getmypid() . '.' . bin2hex( random_bytes( 4 ) ) . '.tmp';
                if ( @file_put_contents( $temporary, "<?php\nreturn " . var_export( $table, true ) . ";\n" ) !== false && !@rename( $temporary, $cacheFile ) )
                    @unlink( $temporary );
            }
        }
        return $table;
    }

    /**
     * The finished translations of a context in one catalogue (no DTD, no entities, no network). A message with a
     * comment is also found by its source and comment.
     *
     * @param string $file
     * @param string $context
     * @return array source => translation
     */
    public static function parse( $file, $context = self::CONTEXT )
    {
        $dom = new DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $ok = $dom->loadXML( (string)file_get_contents( $file ), LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        $table = array();
        if ( !$ok )
            return $table;
        foreach ( $dom->getElementsByTagName( 'context' ) as $element )
        {
            $name = $element->getElementsByTagName( 'name' )->item( 0 );
            if ( !$name || trim( $name->textContent ) !== $context )
                continue;
            foreach ( $element->getElementsByTagName( 'message' ) as $message )
            {
                $source = $message->getElementsByTagName( 'source' )->item( 0 );
                $translation = $message->getElementsByTagName( 'translation' )->item( 0 );
                if ( !$source || !$translation || $translation->getAttribute( 'type' ) !== '' || $translation->textContent === '' )
                    continue;
                $comment = $message->getElementsByTagName( 'comment' )->item( 0 );
                if ( $comment && $comment->textContent !== '' )
                {
                    $table[$source->textContent . "\0" . $comment->textContent] = $translation->textContent;
                    if ( isset( $table[$source->textContent] ) )
                        continue;
                }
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
     * tag, the labels of its attributes and the names of their options, also of an option without
     * AttributeOptionLabel[] (its value in words, expCustomTagAttribute::optionSource()). Each string once.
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
                // the options without a label of their own and the color tokens: the dialog shows them in words
                foreach ( $attribute->type === 'select' ? $attribute->options : array() as $option )
                    $texts[] = $attribute->optionSource( $option );
                foreach ( $attribute->type === 'color' ? expCustomTagAttribute::colorTokens() : array() as $token )
                    $texts[] = expCustomTagAttribute::inWords( $token );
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

    /**
     * The texts the templates of the library tags write themselves ({'...'|i18n( <context> )}, both contexts of the tag
     * catalogue, literal texts only), as the input of ./console exp:i18n:draft. Each text once.
     *
     * @param expCustomTagRegistry $registry
     * @param string|null $family only the templates of this family's tags; without it also the consent facade's texts
     * @param string[]|null $designs directories holding designs; null: the kernel's and the active extensions'
     * @return array list of array( 'context' => ..., 'source' => ..., 'comment' => ... when it has one )
     */
    public static function templateStrings( expCustomTagRegistry $registry, $family = null, $designs = null )
    {
        $strings = array();
        $tags = null;
        if ( $family !== null && $family !== '' )
        {
            $tags = array();
            foreach ( $registry->libraryDefinitions() as $definition )
            {
                if ( (string)$definition->get( 'family', '' ) === $family )
                    $tags[$definition->name()] = true;
            }
        }
        else
        {
            foreach ( self::CODE_TEXTS as $source )
                $strings[self::TEMPLATE_CONTEXT . "\0" . $source . "\0"] = array( 'context' => self::TEMPLATE_CONTEXT, 'source' => $source );
        }
        // the media templates read their texts from one table, in the context of the labels
        if ( $family === null || $family === '' || $family === 'media' )
        {
            foreach ( expCustomTagMediaTexts::SOURCES as $source )
                $strings[self::CONTEXT . "\0" . $source . "\0"] = array( 'context' => self::CONTEXT, 'source' => $source );
        }
        if ( $designs === null )
        {
            $designs = array( 'design' );
            if ( class_exists( 'eZExtension' ) )
            {
                foreach ( eZExtension::expandedPathList( eZExtension::activeExtensions(), 'design' ) as $path )
                    $designs[] = $path;
            }
        }
        foreach ( $designs as $root )
        {
            foreach ( glob( $root . '/*/templates/' . self::TEMPLATES, GLOB_ONLYDIR ) ?: array() as $directory )
            {
                $files = array();
                foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory, FilesystemIterator::SKIP_DOTS ) ) as $file )
                {
                    if ( $file->getExtension() === 'tpl' && ( $tags === null || isset( $tags[$file->getBasename( '.tpl' )] ) ) )
                        $files[] = $file->getPathname();
                }
                sort( $files );
                foreach ( $files as $file )
                {
                    foreach ( self::textsOfTemplate( (string)file_get_contents( $file ) ) as $row )
                        $strings[$row['context'] . "\0" . $row['source'] . "\0" . ( isset( $row['comment'] ) ? $row['comment'] : '' )] = $row;
                }
            }
        }
        return array_values( $strings );
    }

    /**
     * The literal texts of a template in the contexts of the tag catalogue.
     *
     * @param string $code
     * @return array list of array( 'context' => ..., 'source' => ..., 'comment' => ... when it has one )
     */
    public static function textsOfTemplate( $code )
    {
        $rows = array();
        $contexts = preg_quote( self::TEMPLATE_CONTEXT, '~' ) . '|' . preg_quote( self::CONTEXT, '~' );
        preg_match_all( "~'((?:[^'\\\\]|\\\\.)*+)'\\s*\\|\\s*i18n\\(\\s*'(" . $contexts . ")'\\s*(?:,\\s*'((?:[^'\\\\]|\\\\.)*+)')?~s", $code, $matches, PREG_SET_ORDER );
        foreach ( $matches as $match )
        {
            // as the template engine reads it: \' is a quote and \} a closing brace
            $row = array( 'context' => $match[2], 'source' => preg_replace( "/\\\\(['{}])/", '$1', $match[1] ) );
            if ( isset( $match[3] ) && $match[3] !== '' )
                $row['comment'] = preg_replace( "/\\\\(['{}])/", '$1', $match[3] );
            $rows[] = $row;
        }
        return $rows;
    }
}
