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
    /** The row in ezsite_data in which a Platform that knows these languages notes its line and version */
    const PLATFORM_NAME = 'exp-extra-languages-platform';

    /** Line and version, such as "6.x 6.0.1". The release alone says nothing: the lines from 4.6 to 6.x all note "4.6" */
    const PLATFORM_PATTERN = '/^\S+ v?\d+\.\d\S*$/D';

    /** The row in ezsite_data with the time of the first step, by the clock of the database */
    const PENDING_SINCE = 'exp-extra-languages-pending-since';

    /** Seconds between the two steps: a Platform keeps the state for 300 in its cache and for 60 in a running process */
    const WAIT = 360;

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
            else if ( self::registeredPlatform() === '' )
                $out[] = "a Platform on this database says that it knows these languages, but not which line and version it is (\"$registered\"); several lines have the same release. Update it first";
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
     * The Platform that says it knows these languages. Another one on the same database is not noticed: it notes the same
     * release, or nothing at all.
     *
     * @throws RuntimeException when the database cannot be read
     * @return string its line and version, '' when none says it, or not in this form
     */
    public static function registeredPlatform()
    {
        $registered = expExtraLanguageState::value( self::PLATFORM_NAME );
        return preg_match( self::PLATFORM_PATTERN, $registered ) ? $registered : '';
    }

    /**
     * Switches on, in two steps at least WAIT seconds apart. A Platform on the same database keeps the old answer that long
     * and would save without these languages. After the first step the state is "pending": a Platform that has read it
     * refuses to save, and no language can be added yet.
     *
     * The wait is for every installation: a Platform that joined a database made by Exponential has no row of its own in
     * it, so that nothing says for certain that there is none. A second Platform next to a noted one is not noticed either.
     * So the second step always needs a person who says it; without that the state stays "pending".
     *
     * @param bool $platformCacheCleared without effect, kept for callers that pass it
     * @param bool $confirmed no other software writes to the database, or it knows these languages or refuses to save; and its
     *                        cache has been cleared
     * @throws RuntimeException when something stands against it, the wait is not over, or the database cannot be read or written
     * @return string the state now, expExtraLanguageState::ENABLED or PENDING
     */
    public static function enable( $platformCacheCleared = false, $confirmed = false )
    {
        $state = expExtraLanguageState::read();
        if ( $state === expExtraLanguageState::ENABLED )
            return $state;
        $obstacles = self::obstacles();
        if ( $obstacles )
            throw new RuntimeException( implode( '; ', $obstacles ) );
        if ( $state !== expExtraLanguageState::PENDING )
        {
            // a time left by an earlier run must not count, whatever fails in between
            expExtraLanguageState::setValue( self::PENDING_SINCE, '' );
            expExtraLanguageState::setValue( expExtraLanguageState::NAME, expExtraLanguageState::PENDING );
            eZContentLanguage::expireCache();
            self::notePending();
            return expExtraLanguageState::PENDING;
        }
        if ( self::pendingSince() === false )
            self::notePending();
        $left = self::secondsLeft();
        if ( $left > 0 )
            throw new RuntimeException( sprintf( 'it can be finished in %d:%02d minutes; until then a Platform on this database can still have the old answer and save without these languages', intdiv( $left, 60 ), $left % 60 ) );
        // not every Platform leaves a sign in the database, and two of them leave the same one: the person says it
        if ( !$confirmed )
            return expExtraLanguageState::PENDING;
        expExtraLanguageState::setValue( expExtraLanguageState::NAME, expExtraLanguageState::ENABLED );
        expExtraLanguageState::setValue( self::PENDING_SINCE, '' );
        eZContentLanguage::expireCache();
        return expExtraLanguageState::ENABLED;
    }

    /**
     * How long the second step has to wait, by the clock of the database.
     *
     * @throws RuntimeException when the database cannot be read
     * @return int 0 when it can be done now, or when nothing is being switched on
     */
    public static function secondsLeft()
    {
        if ( expExtraLanguageState::read() !== expExtraLanguageState::PENDING )
            return 0;
        $since = self::pendingSince();
        return $since === false ? self::WAIT : max( 0, $since + self::WAIT - expExtraLanguageState::databaseTime() );
    }

    /**
     * @return int|false false without a time that can be right: the clock of the database was set back, or the state is from
     *                   a version that did not note it
     */
    private static function pendingSince()
    {
        $since = expExtraLanguageState::value( self::PENDING_SINCE );
        return ctype_digit( $since ) && (int)$since <= expExtraLanguageState::databaseTime() ? (int)$since : false;
    }

    private static function notePending()
    {
        expExtraLanguageState::setValue( self::PENDING_SINCE, (string)expExtraLanguageState::databaseTime() );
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
        expExtraLanguageState::setValue( self::PENDING_SINCE, '' );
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
