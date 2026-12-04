<?php
/**
 * The set i18n (doc/eng-us/headless/i18n.md): the languages of content, for front ends and translators, on the
 * contract.
 *
 *   GET /api/content/v1/i18n/languages             i18nLanguages   the languages of the siteaccess in fallback order
 *   GET /api/content/v1/i18n/status/{contentId}    i18nStatus      the translations of one content item: present,
 *                                                                  outdated against the main language, missing
 *   GET /api/content/v1/i18n/coverage              i18nCoverage    how much of a subtree is translated, per language
 *                                                                  (content/translations, never public)
 *
 * The fallback order is site.ini [RegionalSettings] SiteLanguageList[] (what a page shows when a translation is
 * missing); ShowUntranslatedObjects says whether content without any of them is shown in its main language.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiI18nOperations implements expApiOperationProvider
{
    /** The version states that count as an edit of a translation: published and archived. */
    const EDIT_STATES = array( 1, 3 );

    public function set()
    {
        return 'i18n';
    }

    public function description()
    {
        return 'The languages of content: the fallback order of a siteaccess, the translations of an item, translation coverage.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $int = array( 'type' => 'integer' );
        $language = array( 'type' => 'object', 'required' => array( 'locale', 'name', 'id' ),
                           'properties' => array( 'locale' => $string, 'name' => $string, 'id' => $int ) );
        return array(
            'I18nLanguage' => $language,
            'I18nLanguages' => array( 'type' => 'object', 'required' => array( 'siteaccess', 'fallback', 'showUntranslated', 'all' ),
                                      'properties' => array(
                                          'siteaccess' => $string,
                                          'fallback' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/I18nLanguage' ),
                                                               'description' => 'SiteLanguageList[]: the first is the main language of the siteaccess, then the order missing translations fall back through.' ),
                                          'showUntranslated' => array( 'type' => 'boolean', 'description' => 'Content in none of these languages is shown in its own main language.' ),
                                          'all' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/I18nLanguage' ),
                                                          'description' => 'Every content language of the installation.' ),
                                      ) ),
            'I18nTranslation' => array( 'type' => 'object', 'required' => array( 'locale', 'name', 'main', 'modified', 'outdated' ),
                                        'properties' => array(
                                            'locale' => $string, 'name' => array( 'type' => 'string', 'description' => 'The content name in this language.' ),
                                            'main' => array( 'type' => 'boolean' ),
                                            'modified' => array( 'type' => array( 'string', 'null' ), 'description' => 'ISO 8601: the last edit of this translation.' ),
                                            'outdated' => array( 'type' => 'boolean', 'description' => 'The main language was edited after this translation.' ),
                                        ) ),
            'I18nStatus' => array( 'type' => 'object', 'required' => array( 'contentId', 'mainLanguage', 'alwaysAvailable', 'translations', 'missing' ),
                                   'properties' => array(
                                       'contentId' => $int, 'mainLanguage' => $string,
                                       'alwaysAvailable' => array( 'type' => 'boolean', 'description' => 'Shown in its main language where a translation is missing.' ),
                                       'translations' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/I18nTranslation' ) ),
                                       'missing' => array( 'type' => 'array', 'items' => $string, 'description' => 'Languages of the siteaccess without a translation.' ),
                                   ) ),
            'I18nCoverageEntry' => array( 'type' => 'object', 'required' => array( 'locale', 'translated', 'percent' ),
                                          'properties' => array( 'locale' => $string, 'translated' => $int, 'percent' => array( 'type' => 'number' ) ) ),
            'I18nCoverage' => array( 'type' => 'object', 'required' => array( 'subtree', 'total', 'languages' ),
                                     'properties' => array( 'subtree' => $int, 'total' => array( 'type' => 'integer', 'description' => 'Published content items in the subtree.' ),
                                                            'languages' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/I18nCoverageEntry' ) ) ) ),
        );
    }

    public function operations()
    {
        return array(
            array( 'id' => 'i18n.languages', 'http' => array( 'GET', '/languages' ),
                   'summary' => 'The languages of the siteaccess in fallback order, and every content language.',
                   'input' => array( 'type' => 'object', 'properties' => array() ),
                   'output' => array( '$ref' => '#/components/schemas/I18nLanguages' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'languages' ) ),
            array( 'id' => 'i18n.status', 'http' => array( 'GET', '/status/{contentId}' ),
                   'summary' => 'The translations of a content item: present, outdated against the main language, missing.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'contentId' ),
                                     'properties' => array( 'contentId' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/I18nStatus' ), 'policy' => 'public', 'handler' => array( __CLASS__, 'status' ) ),
            array( 'id' => 'i18n.coverage', 'http' => array( 'GET', '/coverage' ),
                   'summary' => 'How many content items of a subtree are translated, per language.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false,
                                     'properties' => array( 'subtree' => array( 'type' => 'integer', 'minimum' => 1, 'default' => 2, 'description' => 'A node id (default 2, the content root).' ),
                                                            'all' => array( 'type' => 'boolean', 'description' => 'Every content language, not only those of the siteaccess.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/I18nCoverage' ), 'policy' => array( 'content', 'translations' ),
                   'internal' => true, 'handler' => array( __CLASS__, 'coverage' ) ),
        );
    }

    // ------------------------------------------------------------------ i18n.languages

    public static function languages( array $input, expApiOperationCall $call )
    {
        $ini = eZINI::instance();
        $fallback = array();
        foreach ( (array)eZContentLanguage::prioritizedLanguages() as $language )
            $fallback[] = self::language( $language );
        $all = array();
        foreach ( (array)eZContentLanguage::fetchList() as $language )
            $all[] = self::language( $language );
        usort( $all, function ( $a, $b ) { return $a['id'] - $b['id']; } );
        return array( 'siteaccess' => class_exists( 'expGraphQL' ) ? (string)expGraphQL::currentSiteAccess() : '',
                      'fallback' => $fallback,
                      'showUntranslated' => $ini->hasVariable( 'RegionalSettings', 'ShowUntranslatedObjects' ) && $ini->variable( 'RegionalSettings', 'ShowUntranslatedObjects' ) === 'enabled',
                      'all' => $all );
    }

    /**
     * @param eZContentLanguage $language
     * @return array I18nLanguage
     */
    protected static function language( $language )
    {
        return array( 'locale' => (string)$language->attribute( 'locale' ), 'name' => (string)$language->attribute( 'name' ), 'id' => (int)$language->attribute( 'id' ) );
    }

    // ------------------------------------------------------------------ i18n.status

    public static function status( array $input, expApiOperationCall $call )
    {
        $object = eZContentObject::fetch( (int)$input['contentId'] );
        $catalogue = expGraphQLClassCatalogue::cached()->readableBy( $call->user, $call->public );
        if ( !$object instanceof eZContentObject || !$object->attribute( 'status' ) || !$object->canRead()
             || $catalogue->classByIdentifier( (string)$object->attribute( 'class_identifier' ) ) === null )
            throw new expApiProblem( 404, 'There is no content ' . (int)$input['contentId'] . ' this request may read.' );
        $db = eZDB::instance();
        $edits = array();
        foreach ( (array)$db->arrayQuery( 'SELECT initial_language_id, MAX(modified) AS modified FROM ezcontentobject_version WHERE contentobject_id = '
                                          . (int)$object->attribute( 'id' ) . ' AND status IN (' . implode( ', ', self::EDIT_STATES ) . ') GROUP BY initial_language_id' ) as $row )
        {
            $language = eZContentLanguage::fetch( (int)$row['initial_language_id'] );
            if ( $language instanceof eZContentLanguage )
                $edits[(string)$language->attribute( 'locale' )] = (int)$row['modified'];
        }
        $names = array();
        foreach ( (array)$object->languages() as $locale => $language )
            $names[(string)$locale] = (string)$object->name( false, (string)$locale );
        $site = array();
        foreach ( (array)eZContentLanguage::prioritizedLanguages() as $language )
            $site[] = (string)$language->attribute( 'locale' );
        $call->addTags( array( 'exp-content-' . (int)$object->attribute( 'id' ) ) );
        return self::statusOf( (int)$object->attribute( 'id' ), (string)$object->initialLanguageCode(), (bool)$object->isAlwaysAvailable(), $names, $edits, $site );
    }

    /**
     * @param int $contentId
     * @param string $main the main language
     * @param bool $alwaysAvailable
     * @param array $names locale => name of the translations present
     * @param array $edits locale => Unix time of the last version made in that language
     * @param string[] $site the languages of the siteaccess
     * @return array I18nStatus: translations sorted main first, then by locale; outdated when the main language's last
     *               edit is newer than the translation's
     */
    public static function statusOf( $contentId, $main, $alwaysAvailable, array $names, array $edits, array $site )
    {
        $mainEdit = isset( $edits[$main] ) ? $edits[$main] : null;
        $translations = array();
        foreach ( $names as $locale => $name )
        {
            $edit = isset( $edits[$locale] ) ? $edits[$locale] : null;
            $translations[] = array( 'locale' => (string)$locale, 'name' => (string)$name, 'main' => $locale === $main,
                                     'modified' => $edit !== null ? gmdate( 'c', $edit ) : null,
                                     'outdated' => $locale !== $main && $mainEdit !== null && ( $edit === null || $edit < $mainEdit ) );
        }
        usort( $translations, function ( $a, $b ) { return $a['main'] === $b['main'] ? strcmp( $a['locale'], $b['locale'] ) : ( $a['main'] ? -1 : 1 ); } );
        return array( 'contentId' => (int)$contentId, 'mainLanguage' => (string)$main, 'alwaysAvailable' => (bool)$alwaysAvailable,
                      'translations' => $translations, 'missing' => array_values( array_diff( $site, array_keys( $names ) ) ) );
    }

    // ------------------------------------------------------------------ i18n.coverage

    public static function coverage( array $input, expApiOperationCall $call )
    {
        $subtree = isset( $input['subtree'] ) ? (int)$input['subtree'] : 2;
        $node = eZContentObjectTreeNode::fetch( $subtree );
        if ( !$node instanceof eZContentObjectTreeNode || !$node->canRead() )
            throw new expApiProblem( 404, "There is no node $subtree this request may read." );
        $languages = !empty( $input['all'] ) ? (array)eZContentLanguage::fetchList() : (array)eZContentLanguage::prioritizedLanguages();
        $db = eZDB::instance();
        $path = $db->escapeString( (string)$node->attribute( 'path_string' ) );
        $from = "FROM ezcontentobject o WHERE o.status = 1 AND o.id IN (SELECT t.contentobject_id FROM ezcontentobject_tree t WHERE t.path_string LIKE '$path%')";
        $total = $db->arrayQuery( "SELECT COUNT(*) AS n $from" );
        $counts = array();
        foreach ( $languages as $language )
        {
            $id = (int)$language->attribute( 'id' );
            $rows = $db->arrayQuery( "SELECT COUNT(*) AS n $from AND " . $db->bitAnd( 'o.language_mask', $id ) . ' > 0' );
            $counts[(string)$language->attribute( 'locale' )] = isset( $rows[0]['n'] ) ? (int)$rows[0]['n'] : 0;
        }
        return self::coverageOf( $subtree, isset( $total[0]['n'] ) ? (int)$total[0]['n'] : 0, $counts );
    }

    /**
     * @param int $subtree
     * @param int $total
     * @param array $counts locale => translated items
     * @return array I18nCoverage, percent with one decimal
     */
    public static function coverageOf( $subtree, $total, array $counts )
    {
        $languages = array();
        foreach ( $counts as $locale => $count )
            $languages[] = array( 'locale' => (string)$locale, 'translated' => (int)$count, 'percent' => $total > 0 ? round( 100 * $count / $total, 1 ) : 0.0 );
        return array( 'subtree' => (int)$subtree, 'total' => (int)$total, 'languages' => $languages );
    }
}

?>
