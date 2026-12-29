<?php
/**
 * File containing the expExtraLanguageSwitch class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * Switches content languages beyond the 62nd (expExtraLanguage) on and off, and says what stands against it: the console
 * command exp:language:extra.
 *
 * What is checked is what would lose content: old software on the same database takes a version saved without these
 * languages for the whole version. Code that only reads the masks loses nothing, it is listed and stops nothing.
 *
 * @package kernel
 */
class expExtraLanguageSwitch
{
    /** The row in ezsite_data in which a Platform that knows these languages notes the release it is */
    const PLATFORM_NAME = 'exp-extra-languages-platform';

    /** The rows in ezsite_data by which a Platform is known, the newest first */
    const PLATFORM_RELEASES = array( 'ibexa-release', 'ezplatform-release' );

    /** What code that reads the languages of the 62 itself has in it */
    const PATTERN = '/\b(language_mask|lang_mask|language_id)\b/';

    /**
     * What stands against switching on.
     *
     * @throws RuntimeException when the database cannot be read
     * @return string[] empty when nothing does
     */
    public static function obstacles()
    {
        $out = array();
        if ( PHP_INT_SIZE < 8 )
            $out[] = 'PHP has 32 bits here; the ids of these languages need 64';
        $db = eZDB::instance();
        // on MongoDB too: its index lets only one language have an id
        $missing = array_values( array_filter( array_merge( array( 'exp_language' ), expExtraLanguage::TABLES ), function ( $table ) use ( $db ) { return expKernelTableSchema::exists( $table, $db, true ) !== true; } ) );
        if ( $missing )
            $out[] = 'missing in the database: ' . implode( ', ', $missing ) . '; run ./console exp:upgrade --apply';
        $release = self::platformRelease();
        if ( $release !== '' )
        {
            $registered = expExtraLanguageState::value( self::PLATFORM_NAME );
            if ( $registered === '' )
                $out[] = "a Platform ($release) uses this database and has not said that it knows these languages; it would drop translations or refuse to save. Update it first";
            else if ( $registered !== $release )
                $out[] = "the Platform on this database is $release, but $registered said that it knows these languages; clear the cache of the Platform, and update it if this stays";
        }
        if ( in_array( 'eztags', eZExtension::activeExtensions(), true ) && !class_exists( 'expTagsLanguages' ) )
            $out[] = 'the extension eztags does not know these languages; update it first';
        return $out;
    }

    /**
     * @throws RuntimeException when the database cannot be read
     * @return string the release of the Platform on this database, '' without one
     */
    public static function platformRelease()
    {
        foreach ( self::PLATFORM_RELEASES as $name )
        {
            $release = expExtraLanguageState::value( $name );
            if ( $release !== '' )
                return $release;
        }
        return '';
    }

    /**
     * Switches on. With a Platform on the database this takes two steps, because the Platform keeps the old answer in its
     * cache: the state is "pending" until the caller says that this cache is cleared. A Platform refuses to save in that
     * time, and no language can be added yet.
     *
     * @param bool $platformCacheCleared
     * @throws RuntimeException when something stands against it, or the database cannot be read or written
     * @return string the state now, expExtraLanguageState::ENABLED or PENDING
     */
    public static function enable( $platformCacheCleared = false )
    {
        $state = expExtraLanguageState::read();
        if ( $state === expExtraLanguageState::ENABLED )
            return $state;
        $obstacles = self::obstacles();
        if ( $obstacles )
            throw new RuntimeException( implode( '; ', $obstacles ) );
        // only an answer to the pending state counts: a cache cleared before it can hold the old state again
        $new = self::platformRelease() === '' || ( $platformCacheCleared && $state === expExtraLanguageState::PENDING ) ? expExtraLanguageState::ENABLED : expExtraLanguageState::PENDING;
        if ( $new !== $state )
        {
            expExtraLanguageState::setValue( expExtraLanguageState::NAME, $new );
            eZContentLanguage::expireCache();
        }
        return $new;
    }

    /**
     * Switches off, while there is none of these languages and nothing in one of them.
     *
     * @throws RuntimeException when there is, or the database cannot be read or written
     */
    public static function disable()
    {
        if ( expExtraLanguageState::read() === '' )
            return;
        $languages = expExtraLanguage::fetchAll();
        if ( $languages )
            throw new RuntimeException( sprintf( 'there are %d of these languages (%s); remove them first', count( $languages ),
                                                 implode( ', ', array_map( function ( $language ) { return $language->attribute( 'locale' ); }, array_slice( $languages, 0, 10 ) ) ) . ( count( $languages ) > 10 ? ', ...' : '' ) ) );
        if ( expExtraLanguage::highestUsedID() )
            throw new RuntimeException( 'the tables of these languages are not empty, although there is none of them; nothing was changed' );
        expExtraLanguageState::setValue( expExtraLanguageState::NAME, '' );
        eZContentLanguage::expireCache();
    }

    /**
     * The files that read the languages of the 62 themselves: PHP, templates and settings. They keep working and do not
     * see the other languages.
     *
     * @param string[] $directories
     * @return array file => number of lines, sorted by name; with / on Windows as well
     */
    public static function filesReadingMasks( array $directories )
    {
        $out = array();
        foreach ( $directories as $directory )
        {
            if ( !is_dir( $directory ) )
                continue;
            $filter = new RecursiveCallbackFilterIterator( new RecursiveDirectoryIterator( $directory, FilesystemIterator::SKIP_DOTS ), function ( $file ) {
                if ( $file->isDir() )
                    return !$file->isLink() && !in_array( $file->getFilename(), array( '.git', 'vendor', 'node_modules', 'tests', 'doc', 'translations', 'var' ), true );
                return (bool)preg_match( '/\.(php|tpl|twig|ini|ini\.append)$/', $file->getFilename() );
            } );
            foreach ( new RecursiveIteratorIterator( $filter ) as $file )
            {
                $lines = preg_grep( self::PATTERN, (array)@file( $file->getPathname() ) );
                if ( $lines )
                    $out[str_replace( '\\', '/', $file->getPathname() )] = count( $lines );
            }
        }
        ksort( $out );
        return $out;
    }

    /** @return string[] where filesReadingMasks() looks in this installation: the active extensions and the settings */
    public static function directories()
    {
        $out = array();
        foreach ( eZExtension::activeExtensions() as $extension )
            $out[] = eZExtension::baseDirectory() . '/' . $extension;
        return array_merge( $out, array( 'settings/override', 'settings/siteaccess' ) );
    }
}
