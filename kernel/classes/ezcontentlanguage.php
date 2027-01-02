<?php
/**
 * File containing the eZContentLanguage class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

class eZContentLanguage extends eZPersistentObject
{
    /** @var string see addLanguageError() */
    private static $addLanguageError = '';

    /**
     * Persistent object's definition.
     */
    static function definition()
    {
        static $definition = array( 'fields' => array( 'id' => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'required' => true ),
                                         'name' => array( 'name' => 'Name',
                                                          'datatype' => 'string',
                                                          'required' => true ),
                                         'locale' => array( 'name' => 'Locale',
                                                            'datatype' => 'string',
                                                            'required' => true ),
                                         'disabled' => array( 'name' => 'Disabled',     /* disabled is reserved for the future */
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => false ) ),
                      'keys' => array( 'id' ),
                      'function_attributes' => array( 'mask' => 'mask',
                                                      'is_extra' => 'isExtra',
                                                      'translation' => 'translation',
                                                      'locale_object' => 'localeObject',
                                                      'class_count' => 'classCount',
                                                      'object_count' => 'objectCount' ),
                      'sort' => array( 'name' => 'asc' ),
                      'class_name' => 'eZContentLanguage',
                      'name' => "ezcontent_language" );
        return $definition;
    }

    /**
     * Adds new language to the site.
     *
     * \param locale Locale code (e.g. 'slk-SK') of language to add.
     * \param name Optional. Name of the language. If not specified, the international language name for the $locale locale
     *             will be used.
     * \param extra Optional. True for a language without a bit (expExtraLanguage) although a bit is free. Without it such
     *              a language is made when no bit is free. Both only where these languages are switched on.
     * \return eZContentLanguage object of the added language (or the existing one if specified language has been already used)
     *         or false in case of any error (invalid locale code, already reached eZContentLanguage::maxCount() languages, or
     *         the places left carry content of removed languages, or columns of 32 bits have no room for the 31st); addLanguageError()
     *         says why.
     * \static
     */
    static function addLanguage( $locale, $name = null, $extra = false )
    {
        self::$addLanguageError = '';
        $localeObject = eZLocale::instance( $locale );
        if ( !$localeObject )
        {
            return self::refuseLanguage( "No such locale $locale!" );
        }

        if ( $name === null )
        {
            $name = $localeObject->attribute( 'intl_language_name' );
        }

        $db = eZDB::instance();

        $languages = eZContentLanguage::fetchList( true );

        if ( ( $existingLanguage = eZContentLanguage::fetchByLocale( $locale ) ) )
        {
            eZDebug::writeWarning( "Language '$locale' already exists!", __METHOD__ );
            return $existingLanguage;
        }

        try
        {
            $extraEnabled = expExtraLanguageState::isEnabled();
            $usedExtraID = $extraEnabled ? expExtraLanguage::highestUsedID() : 0;
        }
        catch ( RuntimeException $e )
        {
            return self::refuseLanguage( 'The content languages could not be read: ' . $e->getMessage() );
        }
        if ( $extra && !$extraEnabled )
        {
            return self::refuseLanguage( 'More than ' . self::maxCount() . ' languages are not switched on.' );
        }
        $bitIDs = self::bitIDs( $languages );
        if ( !$extra && count( $bitIDs ) >= self::maxCount() )
        {
            if ( !$extraEnabled )
                return self::refuseLanguage( 'Too many languages, cannot add more!' );
            $extra = true;
        }

        // The places nobody uses: not the one of a removed language that drafts, old versions, URL aliases ... still
        // carry, or they would turn up in the new language. Read before the lock, which holds ezcontent_language only.
        $freeIDs = array();
        if ( !$extra )
        {
            $places = new expContentLanguagePlaces( $db );
            try
            {
                $freeIDs = $places->free( $bitIDs );
                if ( !$freeIDs && !$extraEnabled )
                    return self::refuseLanguage( $places->refusal( $bitIDs ) );
                $extra = !$freeIDs;
                // PostgreSQL with columns of 32 bits: the id of the 31st language does not fit
                $narrow = $freeIDs ? expContentLanguageColumns::narrow( $db ) : array();
                if ( $narrow )
                {
                    $freeIDs = array_values( array_filter( $freeIDs, function ( $id ) { return $id <= expContentLanguageColumns::HIGHEST_NARROW_ID; } ) );
                    if ( !$freeIDs )
                        return self::refuseLanguage( expContentLanguageColumns::refusal( $narrow ) );
                }
            }
            catch ( RuntimeException $e )
            {
                return self::refuseLanguage( 'The free places of the content languages could not be read: ' . $e->getMessage() );
            }
        }

        $lockedTables = array();
        foreach ( expExtraLanguage::LOCKED_TABLES as $table )
            $lockedTables[] = array( 'table' => $table );
        $db->lock( $extraEnabled ? $lockedTables : 'ezcontent_language' );

        // What another request added in the meantime
        $takenIDs = array();
        $existingID = false;
        foreach ( $extraEnabled ? array( 'ezcontent_language', 'exp_language' ) : array( 'ezcontent_language' ) as $table )
        {
            $rows = $db->arrayQuery( "SELECT id, locale FROM $table", array(), eZDBInterface::SERVER_MASTER );
            if ( !is_array( $rows ) )
            {
                $db->unlock();
                return self::refuseLanguage( "The content languages could not be read from $table." );
            }
            foreach ( $rows as $row )
            {
                $takenIDs[$table][] = (int)$row['id'];
                if ( $row['locale'] === $locale )
                    $existingID = (int)$row['id'];
            }
        }
        $reason = 'Another language was added at the same time. Please try again.';
        if ( $extra )
        {
            $freeIDs = array();
            try
            {
                if ( $existingID === false )
                    $freeIDs[] = expExtraLanguage::takeID( array_merge( array( $usedExtraID ), isset( $takenIDs['exp_language'] ) ? $takenIDs['exp_language'] : array() ) );
            }
            catch ( RuntimeException $e )
            {
                $reason = 'The language could not be added: ' . $e->getMessage();
            }
        }
        else if ( isset( $takenIDs['ezcontent_language'] ) )
            $freeIDs = array_values( array_diff( $freeIDs, $takenIDs['ezcontent_language'] ) );
        $added = false;
        $newLanguage = false;
        if ( $existingID === false && $freeIDs )
        {
            $row = array( 'id' => $freeIDs[0],
                          'locale' => $locale,
                          'name' => $name,
                          'disabled' => 0 );
            $newLanguage = $extra ? new expExtraLanguage( $row ) : new eZContentLanguage( $row );
            $added = self::insertLanguage( $db, $newLanguage );
        }

        $db->unlock();

        if ( $existingID !== false )
        {
            $languages = eZContentLanguage::fetchList( true );
            return isset( $languages[$existingID] ) ? $languages[$existingID] : false;
        }
        if ( !$added )
        {
            eZContentLanguage::fetchList( true );
            return self::refuseLanguage( $reason );
        }

        eZContentLanguage::fetchList( true );

        // clear the cache
        eZContentCacheManager::clearAllContentCache();

        return $newLanguage;
    }

    /**
     * Inserts the row of a new language. An INSERT, not store(), which would change the row of a language that got the
     * same id a moment earlier: the primary key lets only one of them in, also on a database without table locks.
     *
     * @param eZDBInterface $db
     * @param eZContentLanguage $language
     * @return bool
     */
    private static function insertLanguage( $db, eZContentLanguage $language )
    {
        $table = $language->isExtra() ? 'exp_language' : 'ezcontent_language';
        try
        {
            if ( $db->databaseName() === 'mongo' )
                return (bool)$db->insert( $table, array( 'id' => (int)$language->attribute( 'id' ),
                                                         'locale' => (string)$language->attribute( 'locale' ),
                                                         'name' => (string)$language->attribute( 'name' ),
                                                         'disabled' => 0 ) );
            return $db->query( "INSERT INTO $table ( id, locale, name, disabled ) VALUES ( " . (int)$language->attribute( 'id' ) . ", '" .
                               $db->escapeString( $language->attribute( 'locale' ) ) . "', '" .
                               $db->escapeString( $db->truncateString( (string)$language->attribute( 'name' ), 255, 'name' ) ) . "', 0 )" ) !== false;
        }
        catch ( eZDBException $e )
        {
            return false;
        }
    }

    /**
     * Notes why addLanguage() adds nothing.
     *
     * @param string $reason
     * @return bool false
     */
    private static function refuseLanguage( $reason )
    {
        self::$addLanguageError = $reason;
        eZDebug::writeError( $reason, 'eZContentLanguage::addLanguage' );
        return false;
    }

    /**
     * Why the last addLanguage() returned false, '' when it added the language.
     *
     * @return string
     */
    static function addLanguageError()
    {
        return self::$addLanguageError;
    }

    /**
     * Removes the language specified by ID.
     *
     * \param id ID of the language to be removed.
     * \return True if the language was removed from the site, false otherwise.
     * \static
     */
    static function removeLanguage( $id )
    {
        $language = eZContentLanguage::fetch( $id );
        if ( $language )
        {
            return $language->removeThis();
        }
        else
        {
            return false;
        }
    }

    /**
     * Removes the language if there is no object having translation in it.
     *
     * \return True if the language was removed from the site, false otherwise.
     */
    function removeThis()
    {
        if ( $this->isInUse() )
        {
            return false;
        }

        $this->remove();

        eZContentCacheManager::clearAllContentCache();

        eZContentLanguage::fetchList( true );

        return true;
    }

    /**
     * Whether the language must stay.
     *
     * @return bool
     */
    protected function isInUse()
    {
        return $this->objectCount() > 0 || $this->classCount() > 0;
    }

    /**
     * The bit of the language in the language masks; 0 for one that has none (expExtraLanguage). Use this and not the
     * id wherever a mask is made or read.
     *
     * @return int
     */
    function mask()
    {
        return (int)$this->ID;
    }

    /**
     * Whether this is a language without a bit (expExtraLanguage).
     *
     * @return bool
     */
    function isExtra()
    {
        return false;
    }

    /**
     * The ids of the languages that have a bit.
     *
     * @param eZContentLanguage[] $languages
     * @return int[]
     */
    private static function bitIDs( array $languages )
    {
        $ids = array();
        foreach ( $languages as $language )
            if ( !$language->isExtra() )
                $ids[] = (int)$language->attribute( 'id' );
        return $ids;
    }

    /**
     * Fetches the list of the languages used on the site. Extra languages (expExtraLanguage) come after the others.
     *
     * \param forceReloading Optional. If true, the list will be fetched from database even if it is cached in memory.
     *                       Default value is false.
     * \return Array of the eZContentLanguage objects of languages used on the site.
     * \static
     */
    static function fetchList( $forceReloading = false )
    {
        // a list with languages missing is read again after a second: a server process keeps it for the next requests
        if( isset( $GLOBALS['eZContentLanguageList'] ) && $forceReloading === false &&
            ( empty( $GLOBALS['expContentLanguageListIncomplete'] ) || $GLOBALS['expContentLanguageListIncomplete']['time'] === time() ) )
            return $GLOBALS['eZContentLanguageList'];

        $cachePath = eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php';
        $clusterFileHandler = eZClusterFileHandler::instance( $cachePath );
        $incomplete = '';

        if( $forceReloading || !$clusterFileHandler->fileExists( $cachePath ) )
        {
            $languages = eZPersistentObject::fetchObjectList( eZContentLanguage::definition() );
            // An installation always has a language: an empty list is a failed read (no database, tables not there
            // yet). It is not stored, or every page would miss its content until the cache is cleared.
            if ( is_array( $languages ) && $languages !== array() )
            {
                try
                {
                    if ( expExtraLanguageState::isEnabled() )
                        $languages = array_merge( $languages, expExtraLanguage::fetchAll() );
                    $clusterFileHandler->fileStoreContents( $cachePath, serialize( $languages ), 'content', 'php' );
                }
                catch ( RuntimeException $e )
                {
                    // Whether there are more languages is not known. The page is shown with the ones that were read; the
                    // list is not stored, and content is not saved with it (requireCompleteList()).
                    eZDebug::writeError( $e->getMessage(), __METHOD__ );
                    $incomplete = $e->getMessage();
                    if ( $forceReloading )
                        $clusterFileHandler->fileDelete( $cachePath );
                }
            }
            else
            {
                $languages = array();
                if ( $forceReloading )
                    $clusterFileHandler->fileDelete( $cachePath );
            }
        }
        else
        {
            $languages = unserialize( $clusterFileHandler->fetchContents() );
            // If for some reason unserialize operation fails, we force the cache file to regenerate
            // See http://issues.ez.no/18613
            if ( $languages === false )
            {
                eZDebug::writeError(
                    "An error occurred while reading content language cache file $cachePath. File is being re-generated",
                    __METHOD__
                );
                return self::fetchList( true );
            }
            // An empty list stored by an earlier version after a failed read
            if ( !$languages )
                return self::fetchList( true );
        }

        unset( $GLOBALS['eZContentLanguageList'] );
        unset( $GLOBALS['eZContentLanguageMask'] );
        $GLOBALS['eZContentLanguageList'] = array();
        $GLOBALS['expContentLanguageListIncomplete'] = $incomplete === '' ? array() : array( 'message' => $incomplete, 'time' => time() );
        $mask = 1; // we want have 0-th bit set too!
        foreach ( $languages as $language )
        {
            $GLOBALS['eZContentLanguageList'][$language->attribute( 'id' )] = $language;
            $mask += $language->mask();
        }

        $GLOBALS['eZContentLanguageMask'] = $mask;

        return $GLOBALS['eZContentLanguageList'];
    }

    /**
     * The condition that an object has this language, in its current version.
     *
     * @param string $objectTable the table ezcontentobject or its alias
     * @return string
     */
    function objectSQL( $objectTable )
    {
        return eZDB::instance()->bitAnd( "$objectTable.language_mask", $this->mask() ) . ' > 0';
    }

    /**
     * The ids of the languages without a bit (expExtraLanguage); empty where they are not switched on. From the list in
     * memory: what asks the tables of extra languages asks this first, so an installation without them never does.
     *
     * @return int[]
     */
    static function extraIDs()
    {
        $ids = array_keys( self::fetchList() );
        // they are the last ones in the list
        if ( !$ids || !expExtraLanguage::isExtraID( end( $ids ) ) )
            return array();
        return array_values( array_filter( $ids, array( 'expExtraLanguage', 'isExtraID' ) ) );
    }

    /**
     * The name of a class where the siteaccess has a language of exp_language: the best one of exp_class_translation
     * and of the row of ezcontentclass_name that sqlFilter() takes.
     *
     * @param string $classTable the table ezcontentclass or its alias
     * @return string|false an SQL expression; false: the name of ezcontentclass_name is it
     */
    static function classNameSQL( $classTable )
    {
        $db = eZDB::instance();
        $languages = self::prioritizedLanguages();
        if ( $db->databaseName() === 'mongo' || !expExtraLanguageFilter::isNeeded( $languages ) )
            return false;
        $filter = new expExtraLanguageFilter( $db, $languages );
        return $filter->classNameSQL( $classTable );
    }

    /**
     * The language new content and new classes get: the most prioritized one with a bit.
     *
     * @return eZContentLanguage|false
     */
    static function topPriorityMainLanguage()
    {
        $language = self::topPriorityLanguage();
        if ( !$language || !$language->isExtra() )
            return $language;
        foreach ( array_merge( self::prioritizedLanguages(), array_values( self::fetchList() ) ) as $language )
            if ( !$language->isExtra() )
                return $language;
        return false;
    }

    /**
     * An object, the row of each of its versions, and a class have a main language with a bit.
     *
     * @param string $locale
     * @throws InvalidArgumentException when the language cannot be the main one
     */
    static function requireMainLanguage( $locale )
    {
        $language = self::extraIDs() ? self::fetchByLocale( $locale ) : false;
        if ( $language && $language->isExtra() )
            throw new InvalidArgumentException( "Content cannot be created in $locale, only translated into it: it is one of the languages beyond the " . self::maxCount() . ' that can be a main language' );
    }

    /**
     * Called before content is saved: with languages missing from the list, translations would be lost.
     *
     * @throws RuntimeException when the database did not answer while the list was read
     */
    static function requireCompleteList()
    {
        self::fetchList();
        if ( !empty( $GLOBALS['expContentLanguageListIncomplete'] ) )
        {
            // it may answer now
            self::fetchList( true );
            if ( !empty( $GLOBALS['expContentLanguageListIncomplete'] ) )
                throw new RuntimeException( 'The content languages could not be read, nothing was saved: ' . $GLOBALS['expContentLanguageListIncomplete']['message'] );
        }
    }

    /**
     * Fetches the array with names and IDs of the languages used on the site. This method is used by the permission system.
     *
     * \param forceReloading Optional. If true, the list will be fetched from database even if it is cached in memory.
     *                       Default value is false.
     * \return Array with names and IDs of the languages used on the site.
     * \static
     */
    static function fetchLimitationList( $forceReloading = false )
    {
        $languages = array();
        foreach ( eZContentLanguage::fetchList( $forceReloading ) as $language )
        {
            $languages[] = array( 'name' => $language->attribute( 'name' ),
                                  'id' => $language->attribute( 'locale' ) );
        }
        return $languages;
    }

   /**
     * Fetches the array of locale codes of the languages used on the site.
     *
     * \return Array of locale codes of the languages used on the site.
     * \static
     */
    static function fetchLocaleList()
    {
        $languages = eZContentLanguage::fetchList();
        $localeList = array();

        foreach ( $languages as $language )
        {
            $localeList[] = $language->attribute( 'locale' );
        }

        return $localeList;
    }

    /**
     * Fetches the language identified by ID.
     *
     * \param id Identifier of the language to fetch.
     * \return eZContentLanguage object of language identified by ID $id.
     * \static
     */
    static function fetch( $id )
    {
        $languages = eZContentLanguage::fetchList();

        return isset( $languages[$id] )? $languages[$id]: false;
    }

    /**
     * Fetches the language identified by locale code.
     *
     * \param locale Locale of the language to fetch, e. g. 'slk-SK'.
     * \return eZContentLanguage object identified by locale code $locale.
     */
    static function fetchByLocale( $locale, $createIfNotExist = false )
    {
        $languages = eZContentLanguage::fetchList();

        foreach ( $languages as $language )
        {
            if ( $language->attribute( 'locale' ) == $locale )
            {
                return $language;
            }
        }

        $language = false;
        if ( $createIfNotExist )
        {
            $language = eZContentLanguage::addLanguage( $locale );
        }

        return $language;
    }

    /**
     * Fetches the list of the prioritized languages (in the correct order).
     *
     * \param languageList Optional. If specified, this array of locale codes with will override the INI
     *                     settings. Usage of this parameter is restricted to methods of this class!
     *                     See eZContentLanguage::setPrioritizedLanguages().
     * \return Array of the eZContentLanguage objects of the prioritized languages.
     * \static
     */
    static function prioritizedLanguages( $languageList = false )
    {
        // Rebuilt after expireCache(): the list setPrioritizedLanguages() set, not the INI one
        if ( !$languageList && !empty( $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'] ) )
            $languageList = $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'];
        if ( !isset( $GLOBALS['eZContentLanguagePrioritizedLanguages'] ) )
        {
            $GLOBALS['eZContentLanguagePrioritizedLanguages'] = array();

            $ini = eZINI::instance();

            $languageListAsParameter = false;
            if ( $languageList )
            {
                $languageListAsParameter = true;
            }

            if ( !$languageList && $ini->hasVariable( 'RegionalSettings', 'SiteLanguageList' ) )
            {
                $languageList = $ini->variable( 'RegionalSettings', 'SiteLanguageList' );
            }

            if ( !$languageList )
            {
                $languageList = array( $ini->variable( 'RegionalSettings', 'ContentObjectLocale' ) );
            }

            $processedLocaleCodes = array();
            foreach ( $languageList as $localeCode )
            {
                if ( in_array( $localeCode, $processedLocaleCodes ) )
                {
                    continue;
                }
                $processedLocaleCodes[] = $localeCode;
                $language = eZContentLanguage::fetchByLocale( $localeCode );
                if ( $language )
                {
                    $GLOBALS['eZContentLanguagePrioritizedLanguages'][] = $language;
                }
                // the setup wizard runs before the site's languages exist: nothing to warn about there
                else if ( !( class_exists( 'eZSiteAccess', false ) && ( eZSiteAccess::current()['name'] ?? '' ) === 'setup' ) )
                {
                    eZDebug::writeWarning( "Language '$localeCode' does not exist or is not used!", __METHOD__ );
                }
            }

            if ( ( !$languageListAsParameter && $ini->variable( 'RegionalSettings', 'ShowUntranslatedObjects' ) == 'enabled' ) ||
                 ( isset( $GLOBALS['eZContentLanguageCronjobMode'] ) && $GLOBALS['eZContentLanguageCronjobMode'] ) )
            {
                $completeList = eZContentLanguage::fetchList();
                foreach ( $completeList as $language )
                {
                    if ( !in_array( $language->attribute( 'locale' ), $languageList ) )
                    {
                        $GLOBALS['eZContentLanguagePrioritizedLanguages'][] = $language;
                    }
                }
            }
        }

        return $GLOBALS['eZContentLanguagePrioritizedLanguages'];
    }

    /**
     * Returns the array of the locale codes of the prioritized languages (in the correct order).
     *
     * \return Array of the locale codes of the prioritized languages (in the correct order).
     * \see eZContentLanguage::prioritizedLanguages()
     * \static
     */
    static function prioritizedLanguageCodes()
    {
        $languages = eZContentLanguage::prioritizedLanguages();
        $localeList = array();

        foreach ( $languages as $language )
        {
            $localeList[] = $language->attribute( 'locale' );
        }

        return $localeList;
    }

    /**
     * Overrides the prioritized languages set by INI settings with the specified languages.
     *
     * \param languages Locale codes of the languages which will override the prioritized languages
     *                  (the order is relevant).
     * \static
     */
    static function setPrioritizedLanguages( $languages )
    {
        // Kept, so clearPrioritizedLanguages() can go back to it
        $GLOBALS['eZContentLanguagePrioritizedLanguagesStack'][] =
            isset( $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'] ) ? $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'] : false;
        $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'] = $languages;
        unset( $GLOBALS['eZContentLanguagePrioritizedLanguages'] );
        eZContentLanguage::prioritizedLanguages( $languages );
    }

    /**
     * Undoes the last eZContentLanguage::setPrioritizedLanguages(): the list
     * set before it is back, or, when there was none, the list from the INI
     * settings.
     *
     * Code that sets a language for one fetch and clears it afterwards used to
     * reload the INI list here, dropping any list set before it - during an
     * installation the site's own languages, after which node fetches filtered
     * on the INI default and found nothing.
     *
     * \static
     */
    static function clearPrioritizedLanguages()
    {
        $previous = false;
        if ( !empty( $GLOBALS['eZContentLanguagePrioritizedLanguagesStack'] ) )
            $previous = array_pop( $GLOBALS['eZContentLanguagePrioritizedLanguagesStack'] );
        $GLOBALS['eZContentLanguagePrioritizedLanguagesSet'] = $previous;
        unset( $GLOBALS['eZContentLanguagePrioritizedLanguages'] );
        eZContentLanguage::prioritizedLanguages( $previous );
    }

    /**
     * Returns the most prioritized language.
     *
     * \return eZContentLanguage object for the most prioritized language.
     * \static
     */
    static function topPriorityLanguage()
    {
        $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
        if ( $prioritizedLanguages )
        {
            return $prioritizedLanguages[0];
        }
        else
        {
            return false;
        }
    }

    /**
     * \return Locale object for this language.
     */
    function localeObject()
    {
        $locale = eZLocale::instance( $this->Locale );
        return $locale;
    }

    /**
     * Returns array of languages which have set the corresponding bit in the mask.
     *
     * \param mask Bitmap specifying which languages should be returned.
     * \return Array of eZContentLanguage objects of languages which have set the corresponding bit in $mask.
     */
    static function languagesByMask( $mask )
    {
        $result = array();

        $languages = eZContentLanguage::fetchList();
        foreach ( $languages as $language )
        {
            if ( $language->mask() & (int) $mask )
            {
                $result[$language->attribute( 'locale' )] = $language;
            }
        }

        return $result;
    }

    /**
     * Returns array of prioritized languages which have set the corresponding bit in the mask.
     *
     * \param mask Bitmap specifying which languages should be returned.
     * \return Array of eZContentLanguage objects of prioritized languages which have set the corresponding bit in $mask.
     */
    static function prioritizedLanguagesByMask( $mask )
    {
        $result = array();

        $languages = eZContentLanguage::prioritizedLanguages();
        foreach ( $languages as $language )
        {
            if ( ( $language->mask() & (int) $mask ) > 0 )
            {
                $result[$language->attribute( 'locale' )] = $language;
            }
        }

        return $result;
    }

    /**
     * Returns array of prioritized languages which are listed in \a $languageLocaleList.
     * The function does the same as 'prioritizedLanguagesByMask' but uses language locale list instead of language mask.
     *
     * \param languageLocaleList List of language locales to choose from.
     * \return Array of eZContentLanguage objects of prioritized languages which have set the corresponding bit in $mask.
     */
    static function prioritizedLanguagesByLocaleList( $languageLocaleList )
    {
        $result = array();

        if ( is_array( $languageLocaleList ) && count( $languageLocaleList ) > 0 )
        {
            $languages = eZContentLanguage::prioritizedLanguages();
            foreach ( $languages as $language )
            {
                if ( in_array( $language->attribute( 'locale' ), $languageLocaleList ) )
                {
                    $result[$language->attribute( 'locale' )] = $language;
                }
            }
        }

        return $result;
    }

    /**
     * Returns the most prioritized language which has set the corresponding bit in the mask.
     *
     * \param mask Bitmap specifying which languages should be checked.
     * \return eZContentLanguage object of the most prioritized language which have set the corresponding bit in $mask.
     */
    static function topPriorityLanguageByMask( $mask )
    {
        $languages = eZContentLanguage::prioritizedLanguages();
        foreach ( $languages as $language )
        {
            if ( ( $language->mask() & (int) $mask ) > 0 )
            {
                return $language;
            }
        }
        return false;
    }

    /**
     * Returns the most prioritized language from specified by \a $languageLocaleList list of language locales.
     * The function does the same as 'topPriorityLanguageByMask' but uses language locale list instead of language mask.
     *
     * \param languageLocaleList List of language locales to choose from.
     * \return eZContentLanguage object of the most prioritized language.
     */
    static function topPriorityLanguageByLocaleList( $languageLocaleList )
    {
        if ( is_array( $languageLocaleList ) && count( $languageLocaleList ) > 0 )
        {
            $languages = eZContentLanguage::prioritizedLanguages();
            foreach ( $languages as $language )
            {
                if ( in_array( $language->attribute( 'locale' ), $languageLocaleList ) )
                {
                    return $language;
                }
            }
        }

        return false;
    }

    /**
     * Returns bitmap mask for the specified languages. An extra language (expExtraLanguage) has no bit and is not in it;
     * expContentLanguageSet holds both kinds.
     *
     * \param locales Array of strings or a string specifying locale codes of the languages, e. g. 'slk-SK' or array( 'eng-GB', 'nor-NO' )
     * \param setZerothBit Optional. Specifies if the 0-th bit of mask should be set. False by default.
     * \return Bitmap mask having set the corresponding bits for the specified languages.
     */
    static function maskByLocale( $locales, $setZerothBit = false )
    {
        if ( !$locales )
        {
            return 0;
        }

        if ( !is_array( $locales ) )
        {
            $locales = array( $locales );
        }

        $mask = 0;
        if ( $setZerothBit )
        {
            $mask = 1;
        }

        foreach( $locales as $locale )
        {
            $language = eZContentLanguage::fetchByLocale( $locale );
            if ( $language )
            {
                $mask |= $language->mask();
            }
        }

        return (int) $mask;
    }

    /**
     * Decodes $langMask into all languages it comprises and whether or not
     * the language mask signifies always available or not.
     *
     * The constituent languages are returned as an array of language ids. If
     * the second parameter, $returnLanguageLocale is set to TRUE, locale-codes
     * are used instead of language ids.
     *
     * @param int $langMask
     * @param boolean $returnLanguageLocale
     * @return array
     */
    public static function decodeLanguageMask( $langMask, $returnLanguageLocale = false )
    {
        $maxNumberOfLanguges = self::maxCount();

        $list = array();

        // Applying this bit-logic on negative numbers, or numbers out of bounds
        // will have unexpected results.
        if ( $langMask < 0 or $langMask > PHP_INT_MAX or $langMask == 1 )
        {
            // We use the default language if the situation above occurs
            $langMask = 0;
            foreach ( eZContentLanguage::prioritizedLanguages() as $defaultLanguage )
            {
                if ( !$defaultLanguage->isExtra() )
                {
                    $langMask = $defaultLanguage->mask();
                    break;
                }
            }
        }

        $alwaysAvailable = $langMask % 2;
        $mask = $langMask & ~1;

        // Calculating which translations are present in the current version
        for ( $i = 1; $i <= $maxNumberOfLanguges; ++$i )
        {
            $newMask = 1 << $i;
            if ( ($newMask & $mask) > 0 )
            {
                if ( $returnLanguageLocale )
                {
                    // A bit of a language that was removed has no locale; it
                    // was a fatal error on the false fetch() gives for it
                    $language = eZContentLanguage::fetch( $newMask );
                    if ( $language )
                        $list[] = $language->attribute( 'locale' );
                }
                else
                {
                    $list[] = $newMask;
                }
            }
        }

        return array(
                      'always_available' => $alwaysAvailable,
                      'language_list'    => $list
                    );
    }

    /**
     * \static
     * Returns id of the language specified.
     *
     * \param locale String specifying locale code of the language, e. g. 'slk-SK'
     * \return ID of the language specified by locale or false if the language is not set on the site.
     */
    static function idByLocale( $locale )
    {
        $language = eZContentLanguage::fetchByLocale( $locale );
        if ( $language )
        {
            return (int)$language->attribute( 'id' );
        }
        else
        {
            return false;
        }
    }

    /**
     * Returns the SQL where-condition for selecting the rows (objects, object versions) which exist in any
     * of prioritized languages or are always available.
     *
     * \param languageListTable Name of the table
     * \param languageListAttributeName Optional. Name of the attribute in the table which contains the bitmap mask. 'language_mask' by default.
     * \param kind Optional. What the table holds, one of the constants of expExtraLanguageFilter. Needed when \a languageListTable
     *             is an alias, for siteaccesses with an extra language; the kernel's tables are known by name.
     * \return SQL where-condition described above.
     * \static
     */
    static function languagesSQLFilter( $languageListTable, $languageListAttributeName = 'language_mask', $kind = null )
    {
        $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
        $mask = 1; // 1 - always available objects
        foreach( $prioritizedLanguages as $language )
        {
            $mask += $language->mask();
        }

        $db = eZDB::instance();
        if ( $db->databaseName() == 'oracle' )
        {
            $sql = "\n bitand( $languageListTable.$languageListAttributeName, $mask ) > 0 \n";
        }
        else
        {
            $sql = "\n $languageListTable.$languageListAttributeName & $mask > 0 \n";
        }

        if ( expExtraLanguageFilter::isNeeded( $prioritizedLanguages ) )
        {
            $filter = new expExtraLanguageFilter( $db, $prioritizedLanguages );
            $exists = $filter->existsSQL( $languageListTable, expExtraLanguageFilter::kind( $languageListTable, $kind ) );
            if ( $exists !== false )
                return "\n ($sql OR $exists ) \n";
        }
        return $sql;
    }

    /**
     * Returns the SQL where-condition for selecting the rows (with object names, attributes etc.) in the correct language,
     * i. e. in the most prioritized language from those in which an object exists.
     *
     * @param string $languageTable Name of the table containing the attribute with the language id.
     * @param string $languageListTable Name of the table containing the attribute with the available languages bitmap.
     * @param string $languageAttributeName Optional. Name of the attribute in $languageTable which contains
     *                               the language id. 'language_id' by default.
     * @param string $languageListAttributeName Optional. Name of the attribute in $languageListTable which contains
     *                                  the bitmap mask. 'language_mask' by default.
     * @param string $lang Language code of the most prioritized language
     * @param string|null $kind Optional. What $languageTable holds, one of the constants of expExtraLanguageFilter. Needed when
     *                          it is an alias, for siteaccesses with an extra language; the kernel's tables are known by name.
     * @return string
     */
    static function sqlFilter( $languageTable, $languageListTable = null, $languageAttributeName = 'language_id', $languageListAttributeName = 'language_mask', $lang = false, $kind = null )
    {
        $db = eZDB::instance();

        if ( $languageListTable === null )
        {
            $languageListTable = $languageTable;
        }

        $prioritizedLanguages = eZContentLanguage::prioritizedLanguages();
        if ( is_string( $lang ) )
            $lang = eZContentLanguage::fetchByLocale( $lang );
        if ( $lang instanceof eZContentLanguage )
        {
            // In front, and not a second time at its own place: with all maxCount() languages in the list the
            // first one would get a rank beyond the largest integer, and its rows would lose against every other
            $langID = (int)$lang->attribute( 'id' );
            $prioritizedLanguages = array_values( array_filter( $prioritizedLanguages, static function ( $language ) use ( $langID )
            {
                return (int)$language->attribute( 'id' ) !== $langID;
            } ) );
            array_unshift( $prioritizedLanguages, $lang );
        }

        if ( expExtraLanguageFilter::isNeeded( $prioritizedLanguages ) )
        {
            $filter = new expExtraLanguageFilter( $db, $prioritizedLanguages );
            $sql = $filter->rankSQL( $languageTable, expExtraLanguageFilter::kind( $languageTable, $kind ), $languageListTable, $languageListAttributeName );
            if ( $sql !== false )
                return $sql;
            $prioritizedLanguages = array_values( array_filter( $prioritizedLanguages, static function ( $language )
            {
                return !$language->isExtra();
            } ) );
        }

        if ( $db->databaseName() == 'oracle' )
        {
            $leftSide = "bitand( $languageListTable.$languageListAttributeName - bitand( $languageListTable.$languageListAttributeName, $languageTable.$languageAttributeName ), 1 )\n";
            $rightSide = "bitand( $languageTable.$languageAttributeName, 1 )\n";
        }
        else
        {
            $leftSide = "    ( (   $languageListTable.$languageListAttributeName - ( $languageListTable.$languageListAttributeName & $languageTable.$languageAttributeName ) ) & 1 )\n";
            $rightSide = "  ( $languageTable.$languageAttributeName & 1 )\n";
        }

        // Oracle has no << and >>, SQL Server only since 2022. The factors are powers of two, so * and / do the same.
        $hasShiftOperators = !in_array( $db->databaseName(), array( 'oracle', 'sqlserver' ), true );
        for ( $index = count( $prioritizedLanguages ) - 1, $multiplier = 2; $index >= 0; $index--, $multiplier *= 2 )
        {
            $id = $prioritizedLanguages[$index]->attribute( 'id' );

            if ( $db->databaseName() == 'oracle' )
            {
                $leftSide .= "   + bitand( $languageListTable.$languageListAttributeName - bitand( $languageListTable.$languageListAttributeName, $languageTable.$languageAttributeName ), $id )";
                $rightSide .= "   + bitand( $languageTable.$languageAttributeName, $id )";
            }
            else
            {
                $leftSide .= "   + ( ( ( $languageListTable.$languageListAttributeName - ( $languageListTable.$languageListAttributeName & $languageTable.$languageAttributeName ) ) & $id )";
                $rightSide .= "   + ( ( $languageTable.$languageAttributeName & $id )";
            }

            if ( $multiplier > $id )
            {
                $factor = $multiplier / $id;
                if ( !$hasShiftOperators )
                {
                    $factorTerm = ' * ' . $factor;
                }
                else
                {
                    for ( $shift = 0; $factor > 1; $factor = $factor / 2, $shift++ ) ;
                    $factorTerm = ' << '. $shift;
                }
                $leftSide .= $factorTerm;
                $rightSide .= $factorTerm;
            }
            else if ( $multiplier < $id )
            {
                $factor = $id / $multiplier;
                if ( !$hasShiftOperators )
                {
                    $factorTerm = ' / ' . $factor;
                }
                else
                {
                    for ( $shift = 0; $factor > 1; $factor = $factor / 2, $shift++ ) ;
                    $factorTerm = ' >> '. $shift;
                }
                $leftSide .= $factorTerm;
                $rightSide .= $factorTerm;
            }
            if ( $db->databaseName() != 'oracle' )
            {
                $leftSide .= " )\n";
                $rightSide .= " )\n";
            }
        }

        if ( $db->databaseName() == 'oracle' )
        {
            $sql = "bitand( $languageTable.$languageAttributeName, $languageListTable.$languageListAttributeName ) > 0";
        }
        else
        {
            $sql = "$languageTable.$languageAttributeName & $languageListTable.$languageListAttributeName > 0";
        }

        return "\n ( $sql AND\n $leftSide   <\n   $rightSide ) \n";
    }

    /**
     * \return The count of objects containing the translation in this language.
     */
    function objectCount()
    {
        $db = eZDB::instance();

        $languageID = $this->ID;
        if ( $db->databaseName() == 'oracle' )
        {
            $whereSQL = "bitand( language_mask, $languageID ) > 0";
        }
        else
        {
            $whereSQL = "language_mask & $languageID > 0";
        }

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezcontentobject', [
                [ '$match'   => [ '$expr' => [ '$gt' => [ [ '$bitAnd' => [ '$language_mask', (int) $languageID ] ], 0 ] ] ] ],
                [ '$count'   => 'count' ],
            ] );
            return !empty( $rows ) ? (int) $rows[0]['count'] : 0;
        }
        $count = $db->arrayQuery( "SELECT COUNT(*) AS count FROM ezcontentobject WHERE $whereSQL" );
        return $count[0]['count'];
    }

    /**
     * \return The count of classes containing the translation in this language.
     */
    function classCount()
    {
        $db = eZDB::instance();

        $languageID = $this->ID;
        if ( $db->databaseName() == 'oracle' )
        {
            $whereSQL = "bitand( language_mask, $languageID ) > 0";
        }
        else
        {
            $whereSQL = "language_mask & $languageID > 0";
        }

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezcontentclass', [
                [ '$match' => [ '$expr' => [ '$gt' => [ [ '$bitAnd' => [ '$language_mask', (int) $languageID ] ], 0 ] ] ] ],
                [ '$count' => 'count' ],
            ] );
            return !empty( $rows ) ? (int) $rows[0]['count'] : 0;
        }
        $count = $db->arrayQuery( "SELECT COUNT(*) AS count FROM ezcontentclass WHERE $whereSQL" );
        $count = $count[0]['count'];

        return $count;
    }


    /**
     * \return The count of objects having this language as the initial/main one.
     */
    function objectInitialCount()
    {
        $db = eZDB::instance();

        $languageID = $this->ID;
        $count = $db->arrayQuery( "SELECT COUNT(*) AS count FROM ezcontentobject WHERE initial_language_id = '$languageID'" );
        $count = $count[0]['count'];

        return $count;
    }

    /**
     * \return Reference to itself. Kept because of the backward compatibility.
     */
    function translation()
    {
        return $this;
    }

    /**
     * Switches on the cronjob mode. In this mode, the languages which are not in the list of the prioritized languages
     * will be automatically added to it.
     *
     * The mode belongs to the process: it stays when the caches expire and when the process switches siteaccess.
     *
     * \param enable Optional. If false, it will switch off the cronjob mode. True by default.
     */
    static function setCronjobMode( $enable = true )
    {
        $GLOBALS['eZContentLanguageCronjobMode'] = $enable;
        unset( $GLOBALS['eZContentLanguagePrioritizedLanguages'] );
    }

    /**
     * Switches off the cronjob mode.
     *
     * \see eZContentLanguage::setCronjobMode()
     */
    static function clearCronjobMode()
    {
        eZContentLanguage::setCronjobMode( false );
    }

    /**
     * Returns the Javascript array with locale codes and names of the languages which have set the corresponding
     * bit in specified mask.
     *
     * \param mask Bitmap mask specifying which languages should be considered.
     * \return JavaScript array described above.
     */
    static function jsArrayByMask( $mask )
    {
        $localList = array();
        $languages = eZContentLanguage::prioritizedLanguagesByMask( $mask );
        foreach ( $languages as $key => $language )
        {
            $localList[] = array( 'locale' => $language->attribute( 'locale' ),
                                  'name'   => $language->attribute( 'name' ) );
        }

        if ( $localList )
        {
            return json_encode( $localList );
        }
        else
        {
            return false;
        }
    }

    /**
     * \return The bitmap mask containing all languages, i. e. the sum of the IDs of all languages. (The 0-th bit is set.)
     */
    static function maskForRealLanguages()
    {
        if ( !isset( $GLOBALS['eZContentLanguageMask'] ) )
        {
            eZContentLanguage::fetchList( true );
        }
        return $GLOBALS['eZContentLanguageMask'];
    }

    /**
     * Removes all caches forcing it to read from database again for next method calls.
     *
     * The cronjob mode is not a cache: it stays as set by setCronjobMode().
     *
     * \static
     * @param bool $expireCluster whether expire cluster or not.
     */
    static function expireCache( $expireCluster = true )
    {
        unset( $GLOBALS['eZContentLanguageList'],
               $GLOBALS['eZContentLanguagePrioritizedLanguages'],
               $GLOBALS['eZContentLanguageMask'],
               $GLOBALS['expContentLanguageListIncomplete'] );

        // With the solution to #14227 we also need to clear the cached
        // list of languages
        if ( $expireCluster )
        {
            $cachePath = eZSys::cacheDirectory() . '/ezcontentlanguage_cache.php';
            eZClusterFileHandler::instance()->fileDelete( $cachePath );
        }
    }

    /**
     * Returns the maximum number of languages supported.
     *
     * On 64-bit platforms we support more languages. PHP uses signed integers,
     * and the first bit is reserved for the "always available" flag,
     * so we can use 62 bits on 64 bits hardware, or 30 on 32-bit. The database
     * uses a 64-bit integer on all platforms.
     */
    static public function maxCount()
    {
        return ( 8 * PHP_INT_SIZE ) - 2;
    }

    public $ID;
    public $Name;
    public $Locale;
    public $Disabled;
}
