<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Base of the expworkflow database tests: the throwaway database of ezpDatabaseTestCase, run as an installation
 * that has expworkflow active.
 *
 * The test siteaccess need not activate expworkflow or expqueue. Without them the settings of the extension are not
 * read ([Actions] List[], [Runtime] SystemUserID, the expqueue job types), the collaboration handler, the event type
 * and the state/assign listener are not registered, and the database lacks eng-GB, the language of the fixtures,
 * and the default content language of the siteaccess (the clean data has eng-US only). Static caches that hold IDs
 * of the previous class's database are emptied for every test.
 */
abstract class expWorkflowDatabaseTestCase extends ezpDatabaseTestCase
{
    /** Loaded in this order: expworkflow's settings append to those of expqueue. */
    const EXTENSIONS = array( 'expqueue', 'expworkflow' );

    /** The language the fixtures of this suite create content in; the clean data has eng-US only. */
    const FIXTURE_LANGUAGE = 'eng-GB';

    protected function setUp(): void
    {
        self::activateExtensions();
        parent::setUp();
        // the language list of the previous class's database (memory and the cache file): its IDs need not be this
        // database's, and a language it had would not be added here
        eZContentLanguage::expireCache();
        self::ensureLanguages();
        expWorkflowStateSync::resetCache();
        // the default states of the previous class's database (a wf_* group it created): a new object would get them,
        // and the state this class creates with the same ID would then be linked to that object twice
        eZContentObjectState::cleanDefaultsCache();
    }

    /**
     * Activates the extensions for the rest of the run, before the database is chosen: loading one re-reads every
     * settings file, which parent::setUp() then points to the throwaway database again.
     */
    public static function activateExtensions()
    {
        $loaded = false;
        foreach ( self::EXTENSIONS as $extension )
            $loaded = ezpExtensionHelper::load( $extension ) || $loaded;
        if ( !$loaded )
            return;
        // listeners and collaboration handlers were read from the settings before the extensions were active; the
        // kernel registers the listeners once per request, which a test run never starts
        ezpEvent::resetInstance();
        ezpEvent::getInstance()->registerEventListeners();
        unset( $GLOBALS['eZCollaborationHandlerObjectCache'] );
    }

    /**
     * Adds the fixture language and the language the siteaccess creates content in ([RegionalSettings]
     * ContentObjectLocale, named by eZContentObject::defaultLanguage() for every object created without one) when
     * the database lacks them.
     */
    public static function ensureLanguages()
    {
        $added = false;
        foreach ( array_unique( array_filter( array( self::FIXTURE_LANGUAGE, eZContentObject::defaultLanguage() ) ) ) as $locale )
        {
            if ( eZContentLanguage::fetchByLocale( $locale ) instanceof eZContentLanguage )
                continue;
            if ( !eZContentLanguage::addLanguage( $locale, $locale ) instanceof eZContentLanguage )
                self::fail( "the content language $locale could not be added to the test database" );
            $added = true;
        }
        if ( !$added )
            return;
        eZContentLanguage::expireCache();
        eZContentLanguage::clearPrioritizedLanguages();
    }
}
