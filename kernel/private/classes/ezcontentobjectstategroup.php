<?php
/**
 * File containing the eZContentObjectStateGroup class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/**
 * Class respresenting a content object state group
 *
 * @version //autogentag//
 * @package kernel
 */
class eZContentObjectStateGroup extends eZPersistentObject
{
    public $DefaultLanguageID;
    const MAX_IDENTIFIER_LENGTH = 45;

    /**
     * flag which specifies if it is allowed to create, update or delete internal state groups and their states
     *
     * @var boolean
     */
    static $allowInternalCUD = false;

    /**
     * The identifiers of the built-in lock group: the one of Exponential, and the one that a database made by the
     * installer of Exponential Platform has.
     */
    const LOCK_IDENTIFIERS = array( 'ez_lock', 'ibexa_lock' );

    /**
     * Whether a state group belongs to the system: nobody edits or removes it, assigns its states or limits a role by
     * it. These are the groups whose identifier starts with "ez", and the lock group under each of its names. Another
     * identifier that starts with "ibexa_" is a group of the site.
     *
     * notSystemSQL() and notSystemMatch() say the same to the database.
     *
     * @param string $identifier
     * @return bool
     */
    public static function isSystemIdentifier( $identifier )
    {
        return strncmp( (string)$identifier, 'ez', 2 ) === 0 || in_array( (string)$identifier, self::LOCK_IDENTIFIERS, true );
    }

    /**
     * The SQL condition for the groups that are not the system's.
     *
     * @param string $column the identifier column
     * @return string
     */
    public static function notSystemSQL( $column = 'identifier' )
    {
        return "$column NOT LIKE 'ez%' AND $column <> 'ibexa_lock'";
    }

    /**
     * The condition on the identifier for the groups that are not the system's, for MongoDB.
     *
     * @return array
     */
    public static function notSystemMatch()
    {
        return array( '$not' => new \MongoDB\BSON\Regex( '^(ez|ibexa_lock$)' ) );
    }

    /**
     * The other name of the lock group.
     *
     * @param string $identifier
     * @return string|null null: the identifier is not one of the lock group
     */
    public static function otherLockIdentifier( $identifier )
    {
        $at = array_search( $identifier, self::LOCK_IDENTIFIERS, true );
        return $at === false ? null : self::LOCK_IDENTIFIERS[1 - $at];
    }

    /**
     * The group with an identifier that was written for another installation: the lock group is found under the name it
     * has here. Every other identifier is looked up as it is.
     *
     * @param string $identifier
     * @return eZContentObjectStateGroup|boolean
     */
    public static function fetchByIdentifierOrLock( $identifier )
    {
        $group = self::fetchByIdentifier( $identifier );
        $other = self::otherLockIdentifier( $identifier );
        return $group || $other === null ? $group : self::fetchByIdentifier( $other );
    }

    /**
     * Whether an object with these states is locked.
     *
     * @param string[] $stateIdentifiers as eZContentObject::stateIdentifierArray() gives them, "<group>/<state>"
     * @return bool|null null: none of them is of the lock group
     */
    public static function isLockedByStates( array $stateIdentifiers )
    {
        $locked = null;
        foreach ( $stateIdentifiers as $state )
        {
            $parts = explode( '/', (string)$state, 2 );
            if ( !in_array( $parts[0], self::LOCK_IDENTIFIERS, true ) )
                continue;
            if ( isset( $parts[1] ) && $parts[1] === 'locked' )
                return true;
            $locked = false;
        }
        return $locked;
    }

    /**
     * Per-request cache for limitations()
     *
     * @var array|null
     */
    protected static $limitationsCache = null;

    public static function definition()
    {
        static $definition = array( "fields" => array( "id" => array( "name" => "ID",
                                                        "datatype" => "integer",
                                                        "required" => true ),
                                         "identifier" => array( "name" => "Identifier",
                                                                "datatype" => "string",
                                                                "required" => true,
                                                                "max_length" => self::MAX_IDENTIFIER_LENGTH ),
                                         "language_mask" => array( "name" => "LanguageMask",
                                                                   "datatype" => "integer",
                                                                   "default" => 0,
                                                                   "required" => true ),
                                         "default_language_id" => array( "name" => "DefaultLanguageID",
                                                                         "datatype" => "integer",
                                                                         "required" => true ) ),
                      "keys" => array( "id" ),
                      "function_attributes" => array( "current_translation" => "currentTranslation",
                                                      "all_translations" => "allTranslations",
                                                      "translations" => "translations",
                                                      "languages" => "languages",
                                                      "available_languages" => "availableLanguages",
                                                      "default_language" => "defaultLanguage",
                                                      "states" => "states",
                                                      "is_internal" => "isInternal" ),
                      "increment_key" => "id",
                      "class_name" => "eZContentObjectStateGroup",
                      "sort" => array( "identifier" => "asc" ),
                      "name" => "ezcobj_state_group" );
        return $definition;
    }

    /**
     * Fetches a content object state group by its numerical ID
     *
     * @param integer $id
     * @return eZContentObjectStateGroup|boolean
     */
    public static function fetchById( $id )
    {
        $id = (int)$id;
        $stateGroups = self::fetchByConditions( array( "ezcobj_state_group.id=$id" ), 1, 0 );
        $stateGroup = count( $stateGroups ) > 0 ? $stateGroups[0] : false;
        return $stateGroup;
    }

    /**
     * Fetches a content object state group by its identifier
     *
     * @param string $identifier
     * @return eZContentObjectStateGroup|boolean
     */
    public static function fetchByIdentifier( $identifier )
    {
        $db = eZDB::instance();
        $identifier = $db->escapeString( $identifier );
        $stateGroups = self::fetchByConditions( array( "ezcobj_state_group.identifier='$identifier'" ), 1, 0 );
        $stateGroup = count( $stateGroups ) > 0 ? $stateGroups[0] : false;
        return $stateGroup;
    }

    /**
     * Fetches content object state groups by certain conditions
     *
     * @param array $conditions
     * @param integer $limit
     * @param integer $offset
     * @return array
     */
    private static function fetchByConditions( $conditions, $limit, $offset )
    {
        $db = eZDB::instance();

        $defaultConditions = array(
            'ezcobj_state_group_language.contentobject_state_group_id=ezcobj_state_group.id',
            eZContentLanguage::languagesSQLFilter( 'ezcobj_state_group' ),
            eZContentLanguage::sqlFilter( 'ezcobj_state_group_language', 'ezcobj_state_group' )
        );

        $conditions = array_merge( $conditions, $defaultConditions );

        $conditionsSQL = implode( ' AND ', $conditions );

        $sql = "SELECT * " .
               "FROM ezcobj_state_group, ezcobj_state_group_language ".
               "WHERE $conditionsSQL";

        if ( $db->databaseName() === 'mongo' )
        {
            // the conditions of this class as a $match: without it every lookup by identifier or id got the first
            // group (ez_lock), so the review hold's group was never found and a new one could not be told apart
            $match = self::mongoMatch( array_slice( $conditions, 0, count( $conditions ) - count( $defaultConditions ) ) );
            if ( $match === null )
                return array();
            $pipeline = $match ? [ [ '$match' => $match ] ] : [];
            $pipeline = array_merge( $pipeline, [
                [ '$lookup' => [
                    'from'         => 'ezcobj_state_group_language',
                    'localField'   => 'id',
                    'foreignField' => 'contentobject_state_group_id',
                    'as'           => '_lang',
                ] ],
                [ '$unwind' => [ 'path' => '$_lang', 'preserveNullAndEmptyArrays' => true ] ],
                [ '$addFields' => [
                    'language_id'   => '$_lang.language_id',
                    'name'          => '$_lang.name',
                    'description'   => '$_lang.description',
                    'real_language_id' => '$_lang.real_language_id',
                    'contentobject_state_group_id' => '$_lang.contentobject_state_group_id',
                ] ],
                [ '$project' => [ '_id' => 0, '_lang' => 0 ] ],
            ] );
            $rows = self::inSiteLanguages( $db->aggregate( 'ezcobj_state_group', $pipeline ), $limit, $offset );
        }
        else
        {
            $rows = $db->arrayQuery( $sql, array( 'limit' => $limit, 'offset' => $offset ) );
        }

        $shown = array();
        foreach ( $rows as $row )
            $shown[(int)$row['id']] = (int)$row['language_id'] & ~1;
        $better = expStateTranslation::better( expStateTranslation::GROUP, $shown );

        $stateGroups = array();
        foreach ( $rows as $row )
        {
            if ( isset( $better[(int)$row['id']] ) )
                $row = array( 'real_language_id' => $better[(int)$row['id']]['language_id'] ) + $better[(int)$row['id']] + $row;
            $stateGroup = new eZContentObjectStateGroup( $row );
            $stateGroupLanguage = new eZContentObjectStateGroupLanguage( $row );
            $stateGroup->setLanguageObject( $stateGroupLanguage );
            $stateGroups[] = $stateGroup;
        }

        return $stateGroups;
    }

    /**
     * What the language conditions of the SQL query do, for the rows of the MongoDB pipelines of this class and of
     * eZContentObjectState (one for each translation): each group or state once, in the first language of the site it
     * has, else in its main language when it is always available. One in none of them is left out; one without any
     * translation stays. Pure, but for the languages of the site.
     *
     * @param array[]|false $rows with id, language_mask and language_id
     * @param int|false $limit
     * @param int|false $offset
     * @return array[]
     */
    public static function inSiteLanguages( $rows, $limit, $offset )
    {
        $order = array();
        foreach ( eZContentLanguage::prioritizedLanguages() as $language )
            $order[] = (int)$language->attribute( 'id' );
        $best = array();
        $ranks = array();
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $id = (int)$row['id'];
            $languageID = isset( $row['language_id'] ) ? (int)$row['language_id'] : 0;
            $rank = array_search( $languageID & ~1, $order, true );
            if ( $rank === false )
            {
                if ( $languageID !== 0 && !( $languageID & 1 ) )
                    continue;
                $rank = count( $order );
            }
            if ( isset( $ranks[$id] ) && $ranks[$id] <= $rank )
                continue;
            $ranks[$id] = $rank;
            // at the place of its first row: the order of the rows is that of the query
            $best[$id] = $row;
        }
        return array_slice( array_values( $best ), (int)$offset, $limit > 0 ? (int)$limit : null );
    }

    /**
     * The conditions this class and eZContentObjectState put into their SQL, as a MongoDB $match: an identifier, an
     * id, a group id, notSystemSQL(). Another condition cannot be translated: null, and the caller
     * returns nothing rather than every row. Pure.
     *
     * @param string[] $conditions
     * @param string $table ezcobj_state_group or ezcobj_state (whose ezcobj_state_group.id is its group_id)
     * @return array|null the $match (empty: no condition)
     */
    public static function mongoMatch( array $conditions, $table = 'ezcobj_state_group' )
    {
        $match = array();
        foreach ( $conditions as $condition )
        {
            $condition = trim( (string)$condition );
            if ( preg_match( "/^(?:(ezcobj_state_group|ezcobj_state)\\.)?identifier\\s*=\\s*'((?:[^'\\\\]|\\\\.)*)'$/", $condition, $m ) )
            {
                if ( $m[1] === '' || $m[1] === $table )
                    $match['identifier'] = stripslashes( $m[2] );
                else
                    return null;
            }
            elseif ( preg_match( '/^(ezcobj_state_group|ezcobj_state)\\.id\\s*=\\s*(\\d+)$/', $condition, $m ) )
                $match[$m[1] === $table ? 'id' : 'group_id'] = (int)$m[2];
            elseif ( $condition === self::notSystemSQL() )
                $match['identifier'] = self::notSystemMatch();
            else
                return null;
        }
        return $match;
    }

    /**
     *
     *
     * @param int $limit
     * @param int $offset
     * @return array
     */
    public static function fetchByOffset( $limit, $offset )
    {
        return self::fetchByConditions( array(), $limit, $offset );
    }

    /**
     *
     *
     * @param eZContentObjectStateGroupLanguage $stateGroupLanguage
     */
    private function setLanguageObject( eZContentObjectStateGroupLanguage $stateGroupLanguage )
    {
        $this->LanguageObject = $stateGroupLanguage;
    }

    /**
     *
     *
     * @return eZContentObjectStateGroupLanguage
     */
    public function currentTranslation()
    {
        return $this->LanguageObject;
    }

    /**
     *
     *
     * @param string $locale
     * @return boolean
     */
    public function setCurrentLanguage( $locale )
    {
        $lang = eZContentLanguage::fetchByLocale( $locale );
        $langID = $lang->attribute( 'id' );
        foreach ( $this->translations() as $translation )
        {
            if ( $translation->attribute( 'language_id' ) == $langID )
            {
                $this->setLanguageObject( $translation );
                return true;
            }
        }

        return false;
    }

    /**
     *
     *
     * @return array
     */
    public function allTranslations()
    {
        if ( !is_array( $this->AllTranslations ) )
        {
            $allTranslations = array();
            foreach ( $this->translations() as $translation )
            {
                $languageID = expExtraLanguage::isExtraID( $translation->attribute( 'language_id' ) ) ? $translation->realLanguageID() : $translation->attribute( 'language_id' ) & ~1;
                $allTranslations[$languageID] = $translation;
            }

            $languages = eZContentLanguage::fetchList();
            foreach ( $languages as $language )
            {
                $languageID = $language->attribute( 'id' );

                if ( !array_key_exists( $languageID, $allTranslations ) )
                {
                    $row = array( 'real_language_id' => $languageID );
                    if ( isset( $this->ID ) )
                    {
                        $row['contentobject_state_group_id'] = $this->ID;
                    }
                    $allTranslations[$languageID] = new eZContentObjectStateGroupLanguage( $row );
                }
            }
            ksort( $allTranslations );
            // array_values is needed here to reset keys, otherwise eZHTTPPersistence::fetch() won't work
            $this->AllTranslations = array_values( $allTranslations );
        }
        return $this->AllTranslations;
    }

    public function translationByLocale( $locale )
    {
        $languageID = eZContentLanguage::idByLocale( $locale );

        if ( $languageID )
        {
            $translations = $this->allTranslations();
            foreach ( $translations as $translation )
            {
                if ( $translation->attribute( 'real_language_id' ) == $languageID )
                {
                    return $translation;
                }
            }
        }

        return false;
    }

    /**
     *
     *
     * @return array
     */
    public function translations()
    {
        if ( !isset( $this->ID ) )
        {
            $this->Translations = array();
        }
        else if ( !is_array( $this->Translations ) )
        {
            $this->Translations = eZContentObjectStateGroupLanguage::fetchByGroup( $this->ID );
        }
        return $this->Translations;
    }

    /**
     * Get the languages the state group exists in.
     *
     * @return array an array of eZContentLanguage instances
     */
    public function languages()
    {
        return isset( $this->LanguageMask ) ? expStateTranslation::languages( expStateTranslation::GROUP, $this->ID, $this->LanguageMask ) : array();
    }

    /**
     * Get the languages the state group exists in.
     *
     * @return array an array of language code strings.
     */
    public function availableLanguages()
    {
        $languages = array();
        $languageObjects = $this->languages();

        foreach ( $languageObjects as $languageObject )
        {
            $languages[] = $languageObject->attribute( 'locale' );
        }

        return $languages;
    }

    /**
     * Stores the content object state group and its translations.
     *
     * Before storing a content object state group, you should use
     * {@link eZContentObjectStateGroup::isValid()} to check its validness.
     *
     * @param array $fieldFilters
     */
    public function store( $fieldFilters = null )
    {
        $db = eZDB::instance();

        $db->begin();
        try
        {
            $wrong = expStateTranslation::wrongMainLanguage( $this->DefaultLanguageID, $this->allTranslations() );
            if ( $wrong )
                throw new InvalidArgumentException( $wrong->attribute( 'locale' ) . ' cannot be the main language of an object state group' );

            $languageMask = 1;
            // set language mask and always available bits
            foreach ( $this->AllTranslations as $translation )
            {
                if ( $translation->hasData() && !expExtraLanguage::isExtraID( $translation->attribute( 'real_language_id' ) ) )
                {
                    $languageID = $translation->attribute( 'real_language_id' );
                    if ( empty( $this->DefaultLanguageID ) )
                    {
                        $this->DefaultLanguageID = $languageID & ~1;
                    }
                    // if default language, set always available flag
                    if ( $languageID & $this->DefaultLanguageID )
                    {
                        $translation->setAttribute( 'language_id', $languageID | 1 );
                    }
                    // otherwise, remove always available flag if it's set
                    else
                    {
                        $translation->setAttribute( 'language_id',  $languageID & ~1 );
                    }

                    $languageMask = $languageMask | $languageID;
                }
            }
            $this->setAttribute( 'language_mask', $languageMask );

            // store state group
            eZPersistentObject::storeObject( $this, $fieldFilters );

            // store or remove translations
            expStateTranslation::store( expStateTranslation::GROUP, $this->ID, $this->AllTranslations );
            foreach ( $this->AllTranslations as $translation )
            {
                if ( expExtraLanguage::isExtraID( $translation->attribute( 'real_language_id' ) ) )
                    $translation->setAttribute( 'contentobject_state_group_id', $this->ID );
                else if ( !$translation->hasData() )
                {
                    // the name and description are empty
                    // so the translation needs to be removed if it was stored before
                    if ( $translation->attribute( 'contentobject_state_group_id' ) !== null )
                    {
                        $translation->remove();
                    }
                }
                else
                {
                    if ( $translation->attribute( 'contentobject_state_group_id' ) != $this->ID )
                    {
                        $translation->setAttribute( 'contentobject_state_group_id', $this->ID );
                    }

                    $translation->store();
                }
            }

            $handler = eZExpiryHandler::instance();
            $handler->setTimestamp( 'state-limitations', time() );

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     *
     *
     * @return eZContentLanguage
     */
    public function defaultLanguage()
    {
        return eZContentLanguage::fetch( $this->DefaultLanguageID );
    }

    /**
     * Checks if all data is valid and can be stored to the database.
     *
     * @param array &$messages
     * @return boolean true when valid, false when not valid
     * @see eZContentObjectStateGroup::store()
     */
    public function isValid( &$messages = array() )
    {
        $isValid = true;
        // missing identifier
        if ( !isset( $this->Identifier ) || $this->Identifier == '' )
        {
            $messages[] = ezpI18n::tr( 'kernel/state/edit', 'Identifier: input required' );
            $isValid = false;
        }
        else
        {
            // make sure the identifier contains only valid characters
            $trans = eZCharTransform::instance();
            $validIdentifier = $trans->transformByGroup( $this->Identifier, 'identifier' );
            if ( strcmp( $validIdentifier, $this->Identifier ) != 0 )
            {
                // invalid identifier
                $messages[] = ezpI18n::tr( 'kernel/state/edit', 'Identifier: invalid, it can only consist of characters in the range a-z, 0-9 and underscore.' );
                $isValid = false;
            }
            else if ( !self::$allowInternalCUD && self::isSystemIdentifier( $this->Identifier ) )
            {
                $messages[] = ezpI18n::tr( 'kernel/state/edit', 'Identifier: identifiers starting with "ez" are reserved.' );
                $isValid = false;
            }
            else if ( strlen( $this->Identifier ) > self::MAX_IDENTIFIER_LENGTH )
            {
                $messages[] = ezpI18n::tr( 'kernel/state/edit', 'Identifier: invalid, maximum %max characters allowed.',
                                      null, array( '%max' => self::MAX_IDENTIFIER_LENGTH ) );
                $isValid = false;
            }
            else
            {
                // check for existing identifier
                $existingGroup = self::fetchByIdentifier( $this->Identifier );
                if ( $existingGroup && ( !isset( $this->ID ) || $existingGroup->attribute( 'id' ) !== $this->ID ) )
                {
                    $messages[] = ezpI18n::tr( 'kernel/state/edit', 'Identifier: a content object state group with this identifier already exists, please give another identifier' );
                    $isValid = false;
                }
            }
        }

        $translationsWithData = 0;
        foreach ( $this->AllTranslations as $translation )
        {
            if ( $translation->hasData() )
            {
                $translationsWithData++;
                if ( !$translation->isValid( $messages ) )
                {
                    $isValid = false;
                }
            }
            else if ( ( $translation->attribute( 'language_id' ) & ~1 ) == $this->DefaultLanguageID )
            {
                // if name nor description are set but translation is specified as main language
                $isValid = false;
                $messages[] =  ezpI18n::tr( 'kernel/state/edit', '%language_name: this language is the default but neither name or description were provided for this language', null, array( '%language_name' => $translation->attribute( 'language' )->attribute( 'locale_object' )->attribute( 'intl_language_name' ) ) );
            }
        }

        $wrong = expStateTranslation::wrongMainLanguage( $this->DefaultLanguageID, $this->allTranslations() );
        if ( $wrong )
        {
            $isValid = false;
            $messages[] = ezpI18n::tr( 'kernel/state/edit', '%language_name: this language cannot be the main language, choose another one for it', null, array( '%language_name' => $wrong->attribute( 'locale_object' )->attribute( 'intl_language_name' ) ) );
        }

        if ( $translationsWithData == 0 )
        {
            $isValid = false;
            $messages[] =  ezpI18n::tr( 'kernel/state/edit', 'Translations: you need to add at least one localization' );
        }
        else if ( empty( $this->DefaultLanguageID ) && $translationsWithData > 1 )
        {
            $isValid = false;
            $messages[] =  ezpI18n::tr( 'kernel/state/edit', 'Translations: there are multiple localizations but you did not specify which is the default one' );
        }

        return $isValid;
    }

    /**
     *
     *
     * @param boolean $refreshMemberVariable
     * @return array
     */
    public function states( $refreshMemberVariable = false )
    {
        if ( !isset( $this->ID ) )
        {
            return array();
        }
        else if ( !is_array( $this->States ) || $refreshMemberVariable )
        {
            $this->States = eZContentObjectState::fetchByGroup( $this->ID );
        }

        return $this->States;
    }

    /**
     * Fetches the HTTP persistent variables for this content object state group and its localizations.
     *
     * "ContentObjectStateGroup" is used as base name for the persistent variables.
     *
     * @see eZHTTPPersistence
     */
    public function fetchHTTPPersistentVariables()
    {
        $translations = $this->allTranslations();

        $http = eZHTTPTool::instance();
        eZHTTPPersistence::fetch( 'ContentObjectStateGroup' , eZContentObjectStateGroup::definition(), $this, $http, false );
        eZHTTPPersistence::fetch( 'ContentObjectStateGroup' , eZContentObjectStateGroupLanguage::definition(), $translations, $http, true );
    }

    /**
     *
     *
     * @param integer $id
     */
    public static function removeByID( $id )
    {
        $db = eZDB::instance();
        $db->begin();
        try
        {
            $states = eZContentObjectState::fetchByGroup( $id );
            foreach ( $states as $state )
            {
                eZContentObjectState::removeByID( $state->attribute( 'id' ) );
            }
            eZPersistentObject::removeObject( eZContentObjectStateGroupLanguage::definition(), array( 'contentobject_state_group_id' => $id ) );
            expStateTranslation::remove( expStateTranslation::GROUP, $id );
            eZPersistentObject::removeObject( eZContentObjectStateGroup::definition(), array( 'id' => $id ) );
            // the group's StateGroup_<identifier> limitation goes with it, as store() adds it
            eZExpiryHandler::instance()->setTimestamp( 'state-limitations', time() );
            self::$limitationsCache = null;
            eZContentObjectState::cleanDefaultsCache();
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     *
     *
     * @param array $idList
     */
    public function removeStatesByID( $idList )
    {
        $newDefaultStateID = null;
        $removeIDList = array();

        $db = eZDB::instance();
        $db->begin();
        try
        {

            $states = $this->states();

            foreach ( $states as $state )
            {
                $stateID = $state->attribute( 'id' );
                if ( in_array( $stateID, $idList ) )
                {
                    $removeIDList[] = $stateID;
                }
                else if ( $newDefaultStateID === null )
                {
                    $newDefaultStateID = $stateID;
                }
            }

            $removeIDListCount = count( $removeIDList );
            if ( $removeIDListCount > 0 )
            {
                if ( $newDefaultStateID )
                {
                    $contentObjectStateIDCondition = $removeIDListCount > 1 ? $db->generateSQLINStatement( $removeIDList, 'contentobject_state_id' ) :
                                                                              "contentobject_state_id=$removeIDList[0]";
                    $db->query( "UPDATE ezcobj_state_link
                             SET contentobject_state_id=$newDefaultStateID
                             WHERE $contentObjectStateIDCondition" );
                    eZContentObjectState::cleanDefaultsCache();
                }

                foreach ( $removeIDList as $id )
                {
                    eZContentObjectState::removeByID( $id );
                }

                // re-order remaining states in the same group
                $states = $this->states( true );
                $i = 0;
                foreach ( $states as $state )
                {
                    $state->setAttribute( 'priority', $i );
                    $state->sync( array( 'priority' ) );
                    $i++;
                }
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();
    }

    /**
     *
     *
     * @param array $stateIDList
     * @return boolean
     */
    public function reorderStates( $stateIDList )
    {
        $stateIDList = array_values( $stateIDList );

        $states = $this->states();

        $currentStateIDList = array();
        foreach ( $states as $state )
        {
            $stateID = $state->attribute( 'id' );
            if ( !in_array( $stateID, $stateIDList ) )
            {
                return false;
            }

            // need to convert to int here, otherwise comparing arrays with === won't work
            $currentStateIDList[] = (int)$stateID;
        }

        if ( $stateIDList === $currentStateIDList )
        {
            // order didn't change at all
            return true;
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $stateIDList as $i => $updateID )
            {
                if ( $currentStateIDList[$i] != $updateID )
                {
                    $db->query( "UPDATE ezcobj_state SET priority=$i WHERE id=$updateID" );
                }
            }
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        // re-order states in the same group
        $this->states( true );

        return true;
    }

    /**
     * Creates a new content object state in this content object state group
     *
     * @param string $identifier identifier for the new state group
     * @return eZContentObjectState the new content object state
     */
    public function newState( $identifier = null )
    {
        return new eZContentObjectState( array( 'group_id' => $this->ID,
                                                'identifier' => $identifier ) );
    }

    public function isInternal()
    {
        return ( $this->ID && self::isSystemIdentifier( $this->Identifier ) );
    }

    public function stateByIdentifier( $stateIdentifier )
    {
        return eZContentObjectState::fetchByIdentifier( $stateIdentifier, $this->attribute( 'id' ) );
    }

    /**
     * Returns an array of limitations useable by the policy system
     *
     * @return array
     */
    public static function limitations()
    {
        // A static property, not a function static: a persistent worker resets it per
        // request, so a new state group and another siteaccess's database are seen
        $limitations =& self::$limitationsCache;

        if ( $limitations === null )
        {
            $db = eZDB::instance();
            $dbName = md5( $db->DB );

            $cacheDir = eZSys::cacheDirectory();
            $phpCache = new eZPHPCreator( $cacheDir,
                                          'statelimitations_' . $dbName . '.php',
                                          '',
                                          array( 'clustering' => 'statelimitations' ) );

            $handler = eZExpiryHandler::instance();
            $storedTimeStamp = $handler->hasTimestamp( 'state-limitations' ) ? $handler->timestamp( 'state-limitations' ) : false;
            $expiryTime = $storedTimeStamp !== false ? $storedTimeStamp : 0;

            if ( $phpCache->canRestore( $expiryTime ) )
            {
                $var = $phpCache->restore( array( 'state_limitations' => 'state_limitations' ) );
                $limitations = $var['state_limitations'];
                // a list stored by an earlier release may still have a group that is the system's now
                foreach ( array_keys( $limitations ) as $name )
                {
                    if ( self::isSystemIdentifier( substr( $name, strlen( 'StateGroup_' ) ) ) )
                        unset( $limitations[$name] );
                }
            }
            else
            {
                $limitations = array();

                $groups = self::fetchByConditions( array( self::notSystemSQL() ), false, false );

                foreach ( $groups as $group )
                {
                    $limitation = self::limitationOf( $group );
                    $limitations[$limitation['name']] = $limitation;
                }

                $phpCache->addVariable( 'state_limitations', $limitations );
                $phpCache->store();
            }

            if ( $storedTimeStamp === false )
            {
                $handler->setTimestamp( 'state-limitations', time() );
            }
        }

        return $limitations;
    }

    /**
     * Returns an array of limitation values useable by the policy system
     *
     * @param integer $groupID
     * @return array
     */
    public static function limitationValues( $groupID )
    {
        $group = self::fetchById( $groupID );
        $states = array();

        if ( $group !== false )
            $states = $group->attribute( 'states' );

        $limitationValues = array();
        foreach ( $states as $state )
        {
            $limitationValues[] = array( 'name' => $state->attribute( 'current_translation' )->attribute( 'name' ),
                                         'id'   => $state->attribute( 'id' ) );
        }

        return $limitationValues;
    }

    /**
     * @param eZContentObjectStateGroup $group
     * @return array the limitation of a policy to states of the group, as in the function list of a module
     */
    private static function limitationOf( eZContentObjectStateGroup $group )
    {
        return array( 'name' => 'StateGroup_' . $group->attribute( 'identifier' ),
                      'values' => array(),
                      'class' => __CLASS__,
                      'function' => 'limitationValues',
                      'parameter' => array( $group->attribute( 'id' ) ) );
    }

    /**
     * The limitation to the lock group under its name "ibexa_lock". It is not offered for a policy, but earlier releases
     * did offer it: a policy that has it keeps it, and the role pages show it with the names of its states.
     *
     * @param string $name
     * @return array|null null: another limitation, or no such group
     */
    public static function storedLimitation( $name )
    {
        $group = $name === 'StateGroup_ibexa_lock' ? self::fetchByIdentifier( 'ibexa_lock' ) : false;
        return $group ? self::limitationOf( $group ) : null;
    }

    /**
     * The limitations of a function for the page that edits a policy: the offered ones, and what the policy has of
     * storedLimitation(). The page stores the limitations it shows only, so without it the policy would lose the
     * limitation, and allow more, when it is saved. The same for the states in its limitation NewState.
     *
     * @param array $limitations the limitations of the function, by name
     * @param int $policyID
     * @return array
     */
    public static function withStoredLimitation( array $limitations, $policyID )
    {
        foreach ( (array)eZPolicyLimitation::fetchByPolicyID( $policyID ) as $stored )
        {
            $name = (string)$stored->attribute( 'identifier' );
            $limitation = isset( $limitations[$name] ) ? null : self::storedLimitation( $name );
            if ( $limitation )
                $limitations[$name] = $limitation;
            elseif ( $name === 'NewState' && isset( $limitations[$name] ) )
                $limitations[$name] = self::withStoredStates( $limitations[$name], $stored->allValues() );
        }
        return $limitations;
    }

    /**
     * @param array $limitation the definition of a limitation
     * @param array $stored the values that the policy has of it
     * @return array the definition; that of NewState lists the stored states of the group "ibexa_lock" as well
     */
    public static function withStoredStates( array $limitation, array $stored )
    {
        if ( isset( $limitation['name'] ) && $limitation['name'] === 'NewState' )
            $limitation['parameter'] = array( $stored );
        return $limitation;
    }

    private $LanguageObject;
    private $Translations;
    private $AllTranslations;
    private $States;
}
?>
