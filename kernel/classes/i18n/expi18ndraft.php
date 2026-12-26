<?php
/**
 * File containing the expI18nDraft class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Translation drafts: brings a list of new source strings (context, source, comment) into every catalogue of a
 * translation directory (share/translations/<code>/translation.ts, or an extension's translations/), drafted by a
 * machine engine or by a translator from a worklist, and checked before anything is written
 * (./console exp:i18n:draft, doc/eng-us/translation-drafts.md).
 *
 * - The strings come from a JSON file (a list of { context, source, comment }) or a TSV file (context, source,
 *   comment a line).
 * - The glossary is share/translations/glossary.json (terms every language keeps as they are, and the shared terms
 *   with a note for translators) plus the glossary table of each language's GUIDE.md (section "Glossary",
 *   English | translation). Only the terms that appear in the strings are given to a translator or an engine.
 * - The checks are the rules of share/translations/TRANSLATING.md, the same as expTranslationQualityTest
 *   (placeholders, HTML tags and entities, leading and trailing whitespace, line breaks, backslashes, not empty, not
 *   the English text), plus: every term of the glossary that is kept stays in the text, and the length stays sane.
 * - Writing is a text edit: a new message goes into its context (or a new context before </TS>), an unfinished
 *   message gets its translation; the rest of the file keeps its bytes. A finished message is never changed unless
 *   asked (replace). The result must parse, or the file is not written. Running it again changes nothing.
 * - English catalogues (eng-*) get the source itself, the untranslated template gets the message unfinished.
 *
 * Nothing here needs a database.
 *
 * @package kernel
 */
class expI18nDraft
{
    /** The template catalogue of a translation directory */
    const TEMPLATE = 'untranslated';

    /** The shared glossary, relative to the installation */
    const GLOSSARY = 'share/translations/glossary.json';

    /** The allowlist of translations identical to the source (kept with the quality test) */
    const ALLOWLIST = 'tests/tests/lib/ezi18n/translation-identical-allowlist.json';

    /** The checks of TRANSLATING.md, as expTranslationQualityTest has them */
    const TAG = '/<[ \t\n\r]*\/?[ \t\n\r]*[A-Za-z][A-Za-z0-9]*(?:[ \t\n\r][^<>]*)?\/?[ \t\n\r]*>/';
    const ENTITY = '/&(?:#[0-9]+|#x[0-9A-Fa-f]+|[A-Za-z][A-Za-z0-9]*);/';
    const LEADING = '/^[ \t\n\r\f\x0B]*/';
    const TRAILING = '/[ \t\n\r\f\x0B]*\z/';

    /** Length sanity: a translation at most this many times as long as its source (in characters), or SHORT_MAX for a short source */
    const MAX_RATIO = 4.0;
    const SHORT_SOURCE = 12;
    const SHORT_MAX = 60;
    /** and at least this share of it, for a source of MIN_RATIO_FROM characters or more (scripts without spaces are dense) */
    const MIN_RATIO = 0.12;
    const MIN_RATIO_FROM = 20;

    /** @var string */
    protected $root;
    /** @var string the translation directory, relative to the root */
    protected $directory;
    /** @var array|null */
    protected $glossary;
    /** @var array|null */
    protected $allowlist;
    /** @var array locale => terms */
    protected $guides = array();

    /**
     * @param string $root the installation
     * @param string $directory the translation directory relative to it (share/translations, extension/<name>/translations)
     */
    public function __construct( $root, $directory = 'share/translations' )
    {
        $this->root = rtrim( $root, '/' );
        $this->directory = trim( $directory, '/' );
    }

    /** @return string */
    public function directory()
    {
        return $this->directory;
    }

    /**
     * The strings of an input file.
     *
     * @param string $file JSON (list of { context, source, comment }) or TSV (context TAB source [TAB comment])
     * @return array list of array( context, source, comment ), each once, in the order of the file
     * @throws RuntimeException when the file is missing or not valid
     */
    public static function readInput( $file )
    {
        if ( !is_file( $file ) || !is_readable( $file ) )
            throw new RuntimeException( "Cannot read the input file $file" );
        $text = (string) file_get_contents( $file );
        $rows = array();
        if ( preg_match( '/\.json$/i', $file ) || ltrim( $text ) !== '' && ltrim( $text )[0] === '[' )
        {
            $data = json_decode( $text, true );
            if ( !is_array( $data ) )
                throw new RuntimeException( "$file is not a JSON list: " . json_last_error_msg() );
            foreach ( $data as $i => $row )
            {
                if ( !is_array( $row ) || !isset( $row['context'], $row['source'] ) || !is_string( $row['context'] ) || !is_string( $row['source'] ) )
                    throw new RuntimeException( "$file: entry $i needs a context and a source" );
                $rows[] = array( 'context' => $row['context'], 'source' => $row['source'],
                                 'comment' => isset( $row['comment'] ) && is_string( $row['comment'] ) ? $row['comment'] : '' );
            }
        }
        else
        {
            foreach ( preg_split( '/\r?\n/', $text ) as $n => $line )
            {
                if ( trim( $line ) === '' || $line[0] === '#' )
                    continue;
                $cells = explode( "\t", $line );
                if ( count( $cells ) < 2 )
                    throw new RuntimeException( "$file: line " . ( $n + 1 ) . ' needs a context and a source separated by a tab' );
                $rows[] = array( 'context' => $cells[0], 'source' => str_replace( '\n', "\n", $cells[1] ),
                                 'comment' => isset( $cells[2] ) ? $cells[2] : '' );
            }
        }
        $seen = array();
        $out = array();
        foreach ( $rows as $row )
        {
            if ( trim( $row['context'] ) === '' || trim( $row['source'] ) === '' )
                throw new RuntimeException( "$file: an entry has an empty context or source" );
            if ( !preg_match( '//u', $row['context'] . $row['source'] . $row['comment'] ) )
                throw new RuntimeException( "$file: an entry is not UTF-8" );
            $key = self::key( $row );
            if ( !isset( $seen[$key] ) )
                $out[] = $row;
            $seen[$key] = true;
        }
        return $out;
    }

    /**
     * The key of a message: context, source and comment, as the translator finds it.
     *
     * @param array $row
     * @return string
     */
    public static function key( array $row )
    {
        return $row['context'] . "\x04" . $row['source'] . "\x04" . ( isset( $row['comment'] ) ? $row['comment'] : '' );
    }

    /**
     * The catalogues of the translation directory: every <code>/translation.ts, the template left out.
     *
     * @param array|null $only these locales only
     * @return array list of locale codes, sorted
     * @throws RuntimeException when one of $only has no catalogue
     */
    public function locales( $only = null )
    {
        $all = array();
        foreach ( glob( $this->root . '/' . $this->directory . '/*/translation.ts' ) ?: array() as $file )
        {
            $code = basename( dirname( $file ) );
            if ( $code !== self::TEMPLATE )
                $all[] = $code;
        }
        sort( $all );
        if ( $only === null )
            return $all;
        foreach ( $only as $code )
        {
            if ( !in_array( $code, $all, true ) )
                throw new RuntimeException( "No catalogue $this->directory/$code/translation.ts" );
        }
        return array_values( array_intersect( $all, $only ) );
    }

    /** @return bool is it an English catalogue (the source is its translation) */
    public static function isEnglish( $locale )
    {
        return strpos( $locale, 'eng-' ) === 0;
    }

    /** @return string the catalogue file of a locale (or of the template) */
    public function file( $locale )
    {
        return $this->root . '/' . $this->directory . '/' . $locale . '/translation.ts';
    }

    /**
     * The messages of a catalogue.
     *
     * @param string $locale
     * @return array key => array( translation, finished )
     */
    public function entries( $locale )
    {
        $file = $this->file( $locale );
        $out = array();
        if ( !is_file( $file ) )
            return $out;
        $doc = new DOMDocument();
        if ( !@$doc->load( $file, LIBXML_NONET ) )
            throw new RuntimeException( "$file is not valid XML" );
        foreach ( $doc->getElementsByTagName( 'context' ) as $context )
        {
            $name = '';
            foreach ( $context->childNodes as $child )
            {
                if ( $child instanceof DOMElement && $child->tagName === 'name' )
                    $name = $child->textContent;
            }
            foreach ( $context->getElementsByTagName( 'message' ) as $message )
            {
                $row = array( 'context' => $name, 'source' => '', 'comment' => '' );
                $translation = null;
                foreach ( $message->childNodes as $child )
                {
                    if ( !$child instanceof DOMElement )
                        continue;
                    if ( $child->tagName === 'source' || $child->tagName === 'comment' )
                        $row[$child->tagName] = $child->textContent;
                    elseif ( $child->tagName === 'translation' )
                        $translation = $child;
                }
                $text = $translation ? $translation->textContent : '';
                $type = $translation ? $translation->getAttribute( 'type' ) : '';
                $out[self::key( $row )] = array( 'translation' => $text,
                                                 'finished' => $text !== '' && !in_array( $type, array( 'unfinished', 'obsolete', 'vanished' ), true ) );
            }
        }
        return $out;
    }

    /**
     * The shared glossary (share/translations/glossary.json): keep (terms no language translates) and terms
     * (English term => note for translators).
     *
     * @return array array( 'keep' => list, 'terms' => term => note )
     */
    public function glossary()
    {
        if ( $this->glossary === null )
        {
            $this->glossary = array( 'keep' => array(), 'terms' => array() );
            $file = $this->root . '/' . self::GLOSSARY;
            $data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
            if ( is_array( $data ) )
            {
                foreach ( isset( $data['keep'] ) && is_array( $data['keep'] ) ? $data['keep'] : array() as $term => $reason )
                    $this->glossary['keep'][] = is_int( $term ) ? (string) $reason : (string) $term;
                foreach ( isset( $data['terms'] ) && is_array( $data['terms'] ) ? $data['terms'] : array() as $term => $note )
                    $this->glossary['terms'][(string) $term] = is_string( $note ) ? $note : '';
            }
        }
        return $this->glossary;
    }

    /**
     * The glossary of a language's GUIDE.md: the rows of the table in its section "Glossary" (English | translation | note).
     *
     * @param string $locale
     * @return array English term => translation (with its note in brackets when it has one)
     */
    public function guideTerms( $locale )
    {
        if ( isset( $this->guides[$locale] ) )
            return $this->guides[$locale];
        $terms = array();
        foreach ( array( $this->root . '/' . $this->directory . "/$locale/GUIDE.md", $this->root . "/share/translations/$locale/GUIDE.md" ) as $file )
        {
            if ( !is_file( $file ) )
                continue;
            $in = false;
            foreach ( preg_split( '/\r?\n/', (string) file_get_contents( $file ) ) as $line )
            {
                if ( preg_match( '/^##\s/', $line ) )
                {
                    $in = (bool) preg_match( '/^##\s+(?:\d+\.\s*)?(Glossary|Glossar)\b/i', $line );
                    continue;
                }
                if ( !$in || !preg_match( '/^\|(.+)\|\s*$/', $line, $m ) )
                    continue;
                $cells = array_map( 'trim', explode( '|', $m[1] ) );
                if ( count( $cells ) < 2 || $cells[0] === '' || preg_match( '/^:?-+:?$/', $cells[0] ) || strcasecmp( $cells[0], 'English' ) === 0 )
                    continue;
                $english = trim( str_replace( array( '**', '`' ), '', $cells[0] ) );
                $value = trim( str_replace( '**', '', $cells[1] ) );
                if ( $english === '' || $value === '' || isset( $terms[$english] ) )
                    continue;
                $terms[$english] = $value . ( isset( $cells[2] ) && $cells[2] !== '' ? ' (' . $cells[2] . ')' : '' );
            }
            break;
        }
        return $this->guides[$locale] = $terms;
    }

    /**
     * The terms of the glossaries that appear in some strings, for a translator or an engine.
     *
     * @param string $locale
     * @param array $sources list of source texts
     * @return array array( 'keep' => list, 'terms' => English term => translation or note )
     */
    public function hints( $locale, array $sources )
    {
        $text = ' ' . strtolower( implode( "\n", $sources ) ) . ' ';
        $found = function ( $term ) use ( $text )
        {
            $base = strtolower( trim( preg_replace( '/\s*\(.*\)\s*$/', '', $term ) ) );
            return $base !== '' && preg_match( '/(?<![a-z])' . preg_quote( $base, '/' ) . '(?:s|es)?(?![a-z])/', $text );
        };
        $glossary = $this->glossary();
        $out = array( 'keep' => array(), 'terms' => array() );
        foreach ( $glossary['keep'] as $term )
        {
            if ( $found( $term ) )
                $out['keep'][] = $term;
        }
        foreach ( $this->guideTerms( $locale ) as $term => $translation )
        {
            if ( $found( $term ) )
                $out['terms'][$term] = $translation;
        }
        foreach ( $glossary['terms'] as $term => $note )
        {
            if ( !isset( $out['terms'][$term] ) && $found( $term ) )
                $out['terms'][$term] = $note;
        }
        return $out;
    }

    /** @return array the allowlist of identical translations (empty where the tests are not shipped) */
    protected function allowlist()
    {
        if ( $this->allowlist === null )
        {
            $file = $this->root . '/' . self::ALLOWLIST;
            $data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
            $this->allowlist = is_array( $data ) ? $data : array();
        }
        return $this->allowlist;
    }

    /** @return string the placeholder pattern: %1, %name and the allowlist's %name% */
    protected function placeholderPattern()
    {
        $allow = $this->allowlist();
        $closed = isset( $allow['closed_placeholders'] ) ? array_keys( $allow['closed_placeholders'] ) : array();
        usort( $closed, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
        $alt = '';
        foreach ( $closed as $name )
            $alt .= preg_quote( $name, '/' ) . '%|';
        return '/%(?:' . $alt . '[0-9]+|[A-Za-z_][A-Za-z0-9_]*)/';
    }

    /** @return array the sorted matches of a pattern */
    protected static function all( $pattern, $text )
    {
        preg_match_all( $pattern, $text, $m );
        $list = $m[0];
        sort( $list );
        return $list;
    }

    /** @return string the match of a pattern at an edge */
    protected static function edge( $pattern, $text )
    {
        preg_match( $pattern, $text, $m );
        return $m[0];
    }

    /**
     * May the translation of $source be the English text itself in $locale?
     *
     * @return bool
     */
    public function mayStayIdentical( $source, $locale )
    {
        if ( self::isEnglish( $locale ) )
            return true;
        $rest = preg_replace( array( $this->placeholderPattern(), self::TAG, self::ENTITY ), '', $source );
        foreach ( $this->glossary()['keep'] as $term )
            $rest = str_ireplace( $term, '', $rest );
        if ( !preg_match( '/[A-Za-z]{2}/', $rest ) )
            return true;
        $allow = $this->allowlist();
        $source = trim( $source );
        return isset( $allow['*'][$source] ) || isset( $allow[$locale][$source] );
    }

    /**
     * The rules a translation breaks; an empty array when it passes.
     *
     * @param string $source
     * @param string $translation
     * @param string $locale
     * @return array list of problems
     */
    public function problems( $source, $translation, $locale )
    {
        if ( trim( $translation ) === '' )
            return array( 'empty' );
        $out = array();
        if ( !preg_match( '//u', $translation ) )
            return array( 'not UTF-8' );
        $pattern = $this->placeholderPattern();
        if ( self::all( $pattern, $source ) !== self::all( $pattern, $translation ) )
            $out[] = 'placeholders ' . implode( ' ', self::all( $pattern, $source ) ) . ' != ' . implode( ' ', self::all( $pattern, $translation ) );
        foreach ( array( 'tags' => self::TAG, 'entities' => self::ENTITY ) as $what => $p )
        {
            if ( self::all( $p, $source ) !== self::all( $p, $translation ) )
                $out[] = $what . ' ' . implode( ' ', self::all( $p, $source ) ) . ' != ' . implode( ' ', self::all( $p, $translation ) );
        }
        if ( self::edge( self::LEADING, $source ) !== self::edge( self::LEADING, $translation ) )
            $out[] = 'leading whitespace';
        if ( self::edge( self::TRAILING, $source ) !== self::edge( self::TRAILING, $translation ) )
            $out[] = 'trailing whitespace';
        if ( substr_count( $source, "\n" ) !== substr_count( $translation, "\n" ) )
            $out[] = 'line breaks';
        if ( substr_count( $source, '\\' ) !== substr_count( $translation, '\\' ) )
            $out[] = 'backslashes';
        if ( $translation === $source && !$this->mayStayIdentical( $source, $locale ) )
            $out[] = 'identical to the English source';
        foreach ( $this->glossary()['keep'] as $term )
        {
            if ( preg_match( '/(?<![A-Za-z])' . preg_quote( $term, '/' ) . '(?![a-z])/', $source ) && strpos( $translation, $term ) === false )
                $out[] = "kept term $term missing";
        }
        $s = mb_strlen( $source, 'UTF-8' );
        $t = mb_strlen( $translation, 'UTF-8' );
        if ( $t > max( $s * self::MAX_RATIO, $s < self::SHORT_SOURCE ? self::SHORT_MAX : 0 ) )
            $out[] = "too long ($t characters for $s)";
        if ( $s >= self::MIN_RATIO_FROM && $t < $s * self::MIN_RATIO )
            $out[] = "too short ($t characters for $s)";
        return $out;
    }

    /**
     * What is missing: per locale, the strings its catalogue does not have finished.
     *
     * @param array $rows the strings (readInput())
     * @param array $locales
     * @return array locale => list of rows
     */
    public function missing( array $rows, array $locales )
    {
        $out = array();
        foreach ( $locales as $locale )
        {
            $have = $this->entries( $locale );
            $out[$locale] = array();
            foreach ( $rows as $row )
            {
                $key = self::key( $row );
                if ( !isset( $have[$key] ) || !$have[$key]['finished'] || $this->problems( $row['source'], $have[$key]['translation'], $locale ) )
                    $out[$locale][] = $row;
            }
        }
        return $out;
    }

    /**
     * The worklist of a locale for a translator or an engine: the language, the rules, the glossary terms that
     * appear, and the strings with an empty translation to fill in.
     *
     * @param string $locale
     * @param array $rows
     * @return array
     */
    public function worklist( $locale, array $rows )
    {
        $names = $this->languageNames( $locale );
        return array(
            'locale' => $locale,
            'language' => $names['international'],
            'native_name' => $names['native'],
            'directory' => $this->directory,
            'rules' => 'share/translations/TRANSLATING.md; the form of address, typography and glossary: share/translations/' . $locale . '/GUIDE.md',
            'glossary' => $this->hints( $locale, array_column( $rows, 'source' ) ),
            'strings' => array_map( function ( $row ) { return $row + array( 'translation' => '' ); }, $rows ),
        );
    }

    /**
     * The names of a locale's language (share/locale/<code>.ini).
     *
     * @return array array( 'native' => ..., 'international' => ... )
     */
    public function languageNames( $locale )
    {
        $out = array( 'native' => $locale, 'international' => $locale );
        $file = $this->root . "/share/locale/$locale.ini";
        if ( is_file( $file ) )
        {
            foreach ( preg_split( '/\r?\n/', (string) file_get_contents( $file ) ) as $line )
            {
                if ( preg_match( '/^LanguageName=(.+)$/', $line, $m ) )
                    $out['native'] = trim( $m[1] );
                elseif ( preg_match( '/^InternationalLanguageName=(.+)$/', $line, $m ) )
                    $out['international'] = trim( $m[1] );
            }
        }
        return $out;
    }

    /**
     * Writes translations into a locale's catalogue: a new message into its context (a new context before </TS>),
     * the translation of an unfinished message, a finished one only with $replace. Every translation is checked
     * first; one that breaks a rule is left out and reported.
     *
     * @param string $locale a locale, or the template (untranslated: every row unfinished)
     * @param array $rows list of rows with a translation
     * @param bool $dryRun check and count, write nothing
     * @param bool $replace change finished messages too
     * @return array array( 'added' => n, 'updated' => n, 'kept' => n, 'failed' => list of array( row, problems ), 'written' => bool )
     */
    public function apply( $locale, array $rows, $dryRun = false, $replace = false )
    {
        $file = $this->file( $locale );
        $result = array( 'added' => 0, 'updated' => 0, 'kept' => 0, 'failed' => array(), 'written' => false );
        if ( !is_file( $file ) )
            throw new RuntimeException( "No catalogue $file" );
        $template = $locale === self::TEMPLATE;
        $have = $this->entries( $locale );
        $text = (string) file_get_contents( $file );
        $original = $text;
        foreach ( $rows as $row )
        {
            $key = self::key( $row );
            $translation = $template ? '' : ( self::isEnglish( $locale ) ? $row['source'] : (string) ( isset( $row['translation'] ) ? $row['translation'] : '' ) );
            if ( isset( $have[$key] ) && ( $template || ( $have[$key]['finished'] && !$replace && !$this->problems( $row['source'], $have[$key]['translation'], $locale ) ) ) )
            {
                $result['kept']++;
                continue;
            }
            if ( !$template )
            {
                $problems = $this->problems( $row['source'], $translation, $locale );
                if ( $problems )
                {
                    $result['failed'][] = array( 'row' => $row, 'problems' => $problems );
                    continue;
                }
            }
            if ( isset( $have[$key] ) )
            {
                $changed = self::replaceTranslation( $text, $row, $translation );
                if ( $changed === null )
                {
                    $result['failed'][] = array( 'row' => $row, 'problems' => array( 'message found but not its translation element' ) );
                    continue;
                }
                $text = $changed;
                $result['updated']++;
            }
            else
            {
                $text = self::insertMessage( $text, $row, $translation, $template );
                $result['added']++;
            }
            $have[$key] = array( 'translation' => $translation, 'finished' => !$template );
        }
        if ( $text !== $original && !$dryRun )
        {
            $doc = new DOMDocument();
            if ( !@$doc->loadXML( $text, LIBXML_NONET ) )
                throw new RuntimeException( "$file would not be valid XML after the change; nothing written" );
            $tmp = $file . '.draft-' . getmypid();
            if ( file_put_contents( $tmp, $text ) !== strlen( $text ) || !rename( $tmp, $file ) )
            {
                @unlink( $tmp );
                throw new RuntimeException( "Cannot write $file" );
            }
            $result['written'] = true;
        }
        return $result;
    }

    /** @return string text escaped as the catalogues have it */
    protected static function esc( $text )
    {
        return htmlspecialchars( $text, ENT_NOQUOTES | ENT_XML1, 'UTF-8' );
    }

    /** @return string the XML of a message */
    protected static function messageXml( array $row, $translation, $unfinished )
    {
        return "    <message>\n        <source>" . self::esc( $row['source'] ) . "</source>\n" .
               ( $row['comment'] !== '' ? '        <comment>' . self::esc( $row['comment'] ) . "</comment>\n" : '' ) .
               '        <translation' . ( $unfinished ? ' type="unfinished"' : '' ) . '>' . self::esc( $translation ) . "</translation>\n    </message>\n";
    }

    /**
     * Inserts a message at the end of its context, or a new context before </TS>.
     *
     * @return string the new text
     */
    protected static function insertMessage( $text, array $row, $translation, $unfinished )
    {
        $xml = self::messageXml( $row, $translation, $unfinished );
        $name = '<name>' . self::esc( $row['context'] ) . '</name>';
        $at = strpos( $text, $name );
        if ( $at !== false )
        {
            $end = strpos( $text, '</context>', $at );
            if ( $end !== false )
                return substr( $text, 0, $end ) . $xml . substr( $text, $end );
        }
        $end = strrpos( $text, '</TS>' );
        if ( $end === false )
            throw new RuntimeException( 'A catalogue without </TS>' );
        return substr( $text, 0, $end ) . "<context>\n    " . $name . "\n" . $xml . "</context>\n" . substr( $text, $end );
    }

    /**
     * Replaces the translation element of an existing message.
     *
     * @return string|null the new text, null when the message was not found
     */
    protected static function replaceTranslation( $text, array $row, $translation )
    {
        $name = '<name>' . self::esc( $row['context'] ) . '</name>';
        $offset = 0;
        while ( ( $at = strpos( $text, $name, $offset ) ) !== false )
        {
            $end = strpos( $text, '</context>', $at );
            if ( $end === false )
                return null;
            $block = substr( $text, $at, $end - $at );
            $found = preg_match_all( '#<message>.*?</message>#s', $block, $messages, PREG_OFFSET_CAPTURE );
            for ( $i = 0; $found && $i < count( $messages[0] ); $i++ )
            {
                list( $message, $pos ) = $messages[0][$i];
                $doc = new DOMDocument();
                if ( !@$doc->loadXML( $message, LIBXML_NONET ) )
                    continue;
                $source = $doc->getElementsByTagName( 'source' )->item( 0 );
                $comment = $doc->getElementsByTagName( 'comment' )->item( 0 );
                if ( !$source || $source->textContent !== $row['source'] || ( $comment ? $comment->textContent : '' ) !== $row['comment'] )
                    continue;
                $new = preg_replace( '#<translation\b[^>]*?(?:/>|>.*?</translation>)#s', '<translation>' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), self::esc( $translation ) ) . '</translation>', $message, 1, $count );
                if ( !$count )
                    return null;
                return substr( $text, 0, $at + $pos ) . $new . substr( $text, $at + $pos + strlen( $message ) );
            }
            $offset = $end;
        }
        return null;
    }
}
