<?php
/**
 * File containing the eZContentClass class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZContentClass ezcontentclass.php
  \ingroup eZKernel
  \brief Handles eZ Publish content classes

  \sa eZContentObject
*/

class eZContentClass extends eZPersistentObject
{
    public $InGroupIDs;
    const VERSION_STATUS_DEFINED = 0;
    const VERSION_STATUS_TEMPORARY = 1;
    const VERSION_STATUS_MODIFIED = 2;

    /**
     * Max length of content object name.
     * @var int
     */
    const CONTENT_OBJECT_NAME_MAX_LENGTH = 255;

    public function __construct( $row )
    {
        if ( is_array( $row ) )
        {
            parent::__construct( $row );
            $this->VersionCount = false;
            $this->InGroups = null;
            $this->AllGroups = null;
            if ( isset( $row["version_count"] ) )
                $this->VersionCount = $row["version_count"];

            $this->NameList = new eZContentClassNameList();
            if ( isset( $row['serialized_name_list'] ) )
                $this->NameList->initFromSerializedList( $row['serialized_name_list'] );
            else
                $this->NameList->initDefault();

            $this->DescriptionList = new eZSerializedObjectNameList();
            if ( isset( $row['serialized_description_list'] ) )
                $this->DescriptionList->initFromSerializedList( $row['serialized_description_list'] );
            else
                $this->DescriptionList->initDefault();
        }
        $this->DataMap = false;
    }

    static function definition()
    {
        static $definition = array( "fields" => array( "id" => array( 'name' => 'ID',
                                                        'datatype' => 'integer',
                                                        'default' => 0,
                                                        'required' => true ),
                                         "version" => array( 'name' => 'Version',
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         "serialized_name_list" => array( 'name' => 'SerializedNameList',
                                                                          'datatype' => 'string',
                                                                          'default' => '',
                                                                          'required' => true ),
                                         'serialized_description_list' => array( 'name' => 'SerializedDescriptionList',
                                                                          'datatype' => 'string',
                                                                          'default' => '',
                                                                          'required' => true ),
                                         "identifier" => array( 'name' => "Identifier",
                                                                'datatype' => 'string',
                                                                'default' => '',
                                                                'required' => true,
                                                                'max_length' => 50 ),
                                         "contentobject_name" => array( 'name' => "ContentObjectName",
                                                                        'datatype' => 'string',
                                                                        'default' => '',
                                                                        'required' => true ),
                                         "url_alias_name" => array( 'name' => "URLAliasName",
                                                                    'datatype' => 'string',
                                                                    'default' => '',
                                                                    'required' => false ),
                                         "creator_id" => array( 'name' => "CreatorID",
                                                                'datatype' => 'integer',
                                                                'default' => 0,
                                                                'required' => true,
                                                                'foreign_class' => 'eZUser',
                                                                'foreign_attribute' => 'contentobject_id',
                                                                'multiplicity' => '1..*' ),
                                         "modifier_id" => array( 'name' => "ModifierID",
                                                                 'datatype' => 'integer',
                                                                 'default' => 0,
                                                                 'required' => true,
                                                                 'foreign_class' => 'eZUser',
                                                                 'foreign_attribute' => 'contentobject_id',
                                                                 'multiplicity' => '1..*' ),
                                         "created" => array( 'name' => "Created",
                                                             'datatype' => 'integer',
                                                             'default' => 0,
                                                             'required' => true ),
                                         "remote_id" => array( 'name' => "RemoteID",
                                                               'datatype' => 'string',
                                                               'default' => '',
                                                               'required' => true ),
                                         "modified" => array( 'name' => "Modified",
                                                              'datatype' => 'integer',
                                                              'default' => 0,
                                                              'required' => true ),
                                         "is_container" => array( 'name' => "IsContainer",
                                                                  'datatype' => 'integer',
                                                                  'default' => 0,
                                                                  'required' => true ),
                                         'always_available' => array( 'name' => "AlwaysAvailable",
                                                                      'datatype' => 'integer',
                                                                      'default' => 0,
                                                                      'required' => true ),
                                         'language_mask' => array( 'name' => "LanguageMask",
                                                                   'datatype' => 'integer',
                                                                   'default' => 0,
                                                                   'required' => true ),
                                         'initial_language_id' => array( 'name' => "InitialLanguageID",
                                                                         'datatype' => 'integer',
                                                                         'default' => 0,
                                                                         'required' => true,
                                                                         'foreign_class' => 'eZContentLanguage',
                                                                         'foreign_attribute' => 'id',
                                                                         'multiplicity' => '1..*' ),
                                         'sort_field' => array( 'name' => 'SortField',
                                                                'datatype' => 'integer',
                                                                'default' => 1,
                                                                'required' => true ),
                                         'sort_order' => array( 'name' => 'SortOrder',
                                                                'datatype' => 'integer',
                                                                'default' => 1,
                                                                'required' => true ) ),
                      "keys" => array( "id", "version" ),
                      "function_attributes" => array( "data_map" => "dataMap",
                                                      'object_count' => 'objectCount',
                                                      'object_list' => 'objectList',
                                                      'version_count' => 'versionCount',
                                                      'version_status' => 'versionStatus',
                                                      'remote_id' => 'remoteID', // Note: This overrides remote_id field
                                                      'ingroup_list' => 'fetchGroupList',
                                                      'ingroup_id_list' => 'fetchGroupIDList',
                                                      'match_ingroup_id_list' => 'fetchMatchGroupIDList',
                                                      'group_list' => 'fetchAllGroups',
                                                      'creator' => 'creator',
                                                      'modifier' => 'modifier',
                                                      'can_instantiate_languages' => 'canInstantiateLanguages',
                                                      'name' => 'name',
                                                      'nameList' => 'nameList',
                                                      'description' => 'description',
                                                      'descriptionList' => 'descriptionList',
                                                      'languages' => 'languages',
                                                      'prioritized_languages' => 'prioritizedLanguages',
                                                      'prioritized_languages_js_array' => 'prioritizedLanguagesJsArray',
                                                      'can_create_languages' => 'canCreateLanguages',
                                                      'top_priority_language_locale' => 'topPriorityLanguageLocale',
                                                      'always_available_language' => 'alwaysAvailableLanguage' ),
                      'set_functions' => array( 'name' => 'setName' ),
                      "increment_key" => "id",
                      "class_name" => "eZContentClass",
                      "sort" => array( "id" => "asc" ),
                      "name" => "ezcontentclass" );
        return $definition;
    }

    function __clone()
    {
        unset( $this->Version );
        unset( $this->InGroups );
        unset( $this->AllGroups );
        unset( $this->CanInstantiateLanguages );
        unset( $this->VersionCount );
        $this->ID = null;
        $this->RemoteID = eZRemoteIdUtility::generate( 'class' );
    }

    /*!
     Creates an 'eZContentClass' object.

     To specify contentclass name use either $optionalValues['serialized_name_list'] or
     combination of $optionalValues['name'] and/or $languageLocale.

     In case of conflict(when both 'serialized_name_list' and 'name' with/without $languageLocale
     are specified) 'serialized_name_list' has top priority. This means that 'name' and
     $languageLocale will be ingnored because 'serialized_name_list' already has all needed info
     about names and languages.

     If 'name' is specified then the contentclass will have a name in $languageLocale(if specified) or
     in default language.

     If neither of 'serialized_name_list' or 'name' isn't specified then the contentclass will have an empty
     name in 'languageLocale'(if specified) or in default language.

     'language_mask' and 'initial_language_id' attributes will be set according to specified(either
     in 'serialized_name_list' or by $languageLocale) languages.

     \return 'eZContentClass' object.
    */
    static function create( $userID = false, $optionalValues = array(), $languageLocale = false )
    {
        $dateTime = time();
        if ( !$userID )
            $userID = eZUser::currentUserID();

        $nameList = new eZContentClassNameList();
        if ( isset( $optionalValues['serialized_name_list'] ) )
            $nameList->initFromSerializedList( $optionalValues['serialized_name_list'] );
        else if ( isset( $optionalValues['name'] ) )
            $nameList->initFromString( $optionalValues['name'], $languageLocale );
        else
            $nameList->initFromString( '', $languageLocale );

        $descriptionList = new eZSerializedObjectNameList();
        if ( isset( $optionalValues['serialized_description_list'] ) )
            $descriptionList->initFromSerializedList( $optionalValues['serialized_description_list'] );
        else if ( isset( $optionalValues['description'] ) )
            $descriptionList->initFromString( $optionalValues['description'], $languageLocale );
        else
            $descriptionList->initFromString( '', $languageLocale );

        $languageMask = $nameList->languageMask();
        eZContentLanguage::requireMainLanguage( $nameList->alwaysAvailableLanguageLocale() );
        $initialLanguageID = $nameList->alwaysAvailableLanguageID();

        $contentClassDefinition = eZContentClass::definition();
        $row = array(
            "id" => null,
            "version" => 1,
            "serialized_name_list" => $nameList->serializeNames(),
            'serialized_description_list' => $descriptionList->serializeNames(),
            "identifier" => "",
            "contentobject_name" => "",
            "creator_id" => $userID,
            "modifier_id" => $userID,
            "created" => $dateTime,
            'remote_id' => eZRemoteIdUtility::generate( 'class' ),
            "modified" => $dateTime,
            "is_container" => $contentClassDefinition[ 'fields' ][ 'is_container' ][ 'default' ],
            "always_available" => $contentClassDefinition[ 'fields' ][ 'always_available' ][ 'default' ],
            'language_mask' => $languageMask,
            'initial_language_id' => $initialLanguageID,
            "sort_field" => $contentClassDefinition[ 'fields' ][ 'sort_field' ][ 'default' ],
            "sort_order" => $contentClassDefinition[ 'fields' ][ 'sort_order' ][ 'default' ] );

        $row = array_merge( $row, $optionalValues );

        $contentClass = new eZContentClass( $row );

        // setting 'dirtyData' to make sure the 'NameList' will be stored into db.
        $contentClass->NameList->setHasDirtyData( true );

        return $contentClass;
    }

    function instantiateIn( $lang, $userID = false, $sectionID = 0, $versionNumber = false, $versionStatus = eZContentObjectVersion::STATUS_INTERNAL_DRAFT )
    {
        return eZContentClass::instantiate( $userID, $sectionID, $versionNumber, $lang, $versionStatus );
    }

    /*!
     Creates a new content object instance and stores it.

     \param userID user ID (optional), current user if not set (also store object id in session if $userID = false)
     \param sectionID section ID (optional), 0 if not set
     \param versionNumber version number, create initial version if not set
     \note Transaction unsafe. If you call several transaction unsafe methods you must enclose
     the calls within a db transaction; thus within db->begin and db->commit.
    */
    function instantiate( $userID = false, $sectionID = 0, $versionNumber = false, $languageCode = false, $versionStatus = eZContentObjectVersion::STATUS_INTERNAL_DRAFT )
    {
        $attributes = $this->fetchAttributes();

        if ( $userID === false )
        {
            $user   = eZUser::currentUser();
            $userID = $user->attribute( 'contentobject_id' );
        }

        if ( $languageCode == false )
        {
            $languageCode = eZContentObject::defaultLanguage();
        }

        // A class without a name in this language falls back to its name in the prioritized languages
        $className = $this->name( $languageCode );
        if ( trim( $className ) === '' )
        {
            $className = $this->name();
        }

        $object = eZContentObject::create( ezpI18n::tr( "kernel/contentclass", "New %1", null, array( $className ) ),
                                           $this->attribute( "id" ),
                                           $userID,
                                           $sectionID,
                                           1,
                                           $languageCode );

        if ( $this->attribute( 'always_available' ) )
        {
            $object->setAttribute( 'language_mask', (int)$object->attribute( 'language_mask') | 1 );
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {

            $object->store();
            $object->assignDefaultStates();
            $object->setName( ezpI18n::tr( "kernel/contentclass", "New %1", null, array( $className ) ), false, $languageCode );

            if ( !$versionNumber )
            {
                $version = $object->createInitialVersion( $userID, $languageCode );
            }
            else
            {
                $version = eZContentObjectVersion::create( $object->attribute( "id" ), $userID, $versionNumber, $languageCode );
            }
            if ( $versionStatus !== false )
            {
                $version->setAttribute( 'status', $versionStatus );
            }

            $version->store();

            foreach ( $attributes as $attribute )
            {
                $attribute->instantiate( $object->attribute( 'id' ), $languageCode );
            }

            if ( isset( $user ) && $user instanceof eZUser && $user->isAnonymous() )
            {
                $createdObjectIDList = eZPreferences::value( 'ObjectCreationIDList' );
                if ( !$createdObjectIDList )
                {
                    $createdObjectIDList = array( $object->attribute( 'id' ) );
                }
                else
                {
                    $createdObjectIDList = unserialize( $createdObjectIDList );
                    $createdObjectIDList[] = $object->attribute( 'id' );
                }
                eZPreferences::setValue( 'ObjectCreationIDList', serialize( $createdObjectIDList ) );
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
        return $object;
    }

    static function canInstantiateClasses()
    {
        $accessResult = eZUser::currentUser()->hasAccessTo( 'content' , 'create' );
        $canInstantiateClasses = 1;
        if ( $accessResult['accessWord'] == 'no' )
        {
            $canInstantiateClasses = 0;
        }
        return $canInstantiateClasses;
    }

    // code-template::create-block: can-instantiate-class-list, group-filter, role-caching, class-policy-list, name-instantiate, object-creation, class-sql-creation, static-method
    // code-template::auto-generated:START can-instantiate-class-list
    // This code is automatically generated from templates/classcreatelist.ctpl
    // DO NOT EDIT THIS CODE DIRECTLY, CHANGE THE TEMPLATE FILE INSTEAD

    /*!
     \static
     Finds all classes that the current user can create objects from and returns.
     It is also possible to filter the list event more with \a $includeFilter and \a $groupList.

     \param $asObject If \c true then it return eZContentClass objects, if not it will
                      be an associative array with \c name and \c id keys.
     \param $includeFilter If \c true then it will include only from class groups defined in
                           \a $groupList, if not it will exclude those groups.
     \param $groupList An array with class group IDs that should be used in filtering, use
                       \c false if you do not wish to filter at all.
     \param $fetchID A unique name for the current fetch, this must be supplied when filtering is
                     used if you want caching to work.
    */
    static function canInstantiateClassList( $asObject = false, $includeFilter = true, $groupList = false, $fetchID = false )
    {
        $ini = eZINI::instance();
        $groupArray = array();

        $enableCaching = ( $ini->variable( 'RoleSettings', 'EnableCaching' ) == 'true' );
        if ( is_array( $groupList ) )
        {
            if ( $fetchID == false )
                $enableCaching = false;
        }

        if ( $enableCaching )
        {
            $http = eZHTTPTool::instance();
            $handler = eZExpiryHandler::instance();
            $expiredTimeStamp = 0;
            if ( $handler->hasTimestamp( 'user-class-cache' ) )
                $expiredTimeStamp = $handler->timestamp( 'user-class-cache' );

            $classesCachedForUser = $http->sessionVariable( 'ClassesCachedForUser' );
            $classesCachedTimestamp = $http->sessionVariable( 'ClassesCachedTimestamp' );

            $cacheVar = 'CanInstantiateClassList';
            if ( is_array( $groupList ) and $fetchID !== false )
            {
                $cacheVar = 'CanInstantiateClassListGroup';
            }

            $user = eZUser::currentUser();
            $userID = $user->id();
            if ( ( $classesCachedTimestamp >= $expiredTimeStamp ) && $classesCachedForUser == $userID )
            {
                if ( $http->hasSessionVariable( $cacheVar ) )
                {
                    if ( $fetchID !== false )
                    {
                        // Check if the group contains our ID, if not we need to fetch from DB
                        $groupArray = $http->sessionVariable( $cacheVar );
                        if ( isset( $groupArray[$fetchID] ) )
                        {
                            return $groupArray[$fetchID];
                        }
                    }
                    else
                    {
                        return $http->sessionVariable( $cacheVar );
                    }
                }
            }
            else
            {
                $http->setSessionVariable( 'ClassesCachedForUser' , $userID );
                $http->setSessionVariable( 'ClassesCachedTimestamp', time() );
            }
        }

        $languageCodeList = eZContentLanguage::fetchLocaleList();
        $allowedLanguages = array( '*' => array() );

        $user = eZUser::currentUser();
        $accessResult = $user->hasAccessTo( 'content' , 'create' );
        $accessWord = $accessResult['accessWord'];

        $classIDArray = array();
        $classList = array();
        $fetchAll = false;
        if ( $accessWord == 'yes' )
        {
            $fetchAll = true;
            $allowedLanguages['*'] = $languageCodeList;
        }
        else if ( $accessWord == 'no' )
        {
            // Cannot create any objects, return empty list.
            return $classList;
        }
        else
        {
            $policies = $accessResult['policies'];
            foreach ( $policies as $policyKey => $policy )
            {
                $classIDArrayPart = '*';
                if ( isset( $policy['Class'] ) )
                {
                    $classIDArrayPart = $policy['Class'];
                }
                $languageCodeArrayPart = $languageCodeList;
                if ( isset( $policy['Language'] ) )
                {
                    $languageCodeArrayPart = array_intersect( $policy['Language'], $languageCodeList );
                }

                // No class limitation for this policy AND no previous limitation(s)
                if ( $classIDArrayPart == '*' && empty( $classIDArray ) )
                {
                    $fetchAll = true;
                    $allowedLanguages['*'] = array_unique( array_merge( $allowedLanguages['*'], $languageCodeArrayPart ) );
                }
                else if ( is_array( $classIDArrayPart ) )
                {
                    $fetchAll = false;
                    foreach( $classIDArrayPart as $class )
                    {
                        if ( isset( $allowedLanguages[$class] ) )
                        {
                            $allowedLanguages[$class] = array_unique( array_merge( $allowedLanguages[$class], $languageCodeArrayPart ) );
                        }
                        else
                        {
                            $allowedLanguages[$class] = $languageCodeArrayPart;
                        }
                    }
                    $classIDArray = array_merge( $classIDArray, array_diff( $classIDArrayPart, $classIDArray ) );
                }
            }
        }

        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' ) {
            $mongoClassMatchFilter = [ 'version' => eZContentClass::VERSION_STATUS_DEFINED ];
            if ( is_array( $groupList ) ) {
                $classGroupRows = $db->aggregate( 'ezcontentclass_classgroup', [
                    [ '$match' => [ 'group_id' => [ '$in' => array_map( 'intval', $groupList ) ] ] ],
                    [ '$group' => [ '_id' => '$contentclass_id' ] ],
                ] );
                $filteredContentClassIDs = array_column( $classGroupRows, '_id' );
                if ( $includeFilter ) {
                    if ( empty( $filteredContentClassIDs ) ) return $classList;
                    $mongoClassMatchFilter['id'] = [ '$in' => $filteredContentClassIDs ];
                } elseif ( !empty( $filteredContentClassIDs ) ) {
                    $mongoClassMatchFilter['id'] = [ '$nin' => $filteredContentClassIDs ];
                }
            }
            if ( !$fetchAll ) {
                if ( empty( $classIDArray ) ) return $classList;
                $intersectedClassIDs = isset( $mongoClassMatchFilter['id']['$in'] )
                    ? array_intersect( $classIDArray, $mongoClassMatchFilter['id']['$in'] )
                    : $classIDArray;
                $mongoClassMatchFilter['id'] = [ '$in' => array_values( array_map( 'intval', $intersectedClassIDs ) ) ];
            }
            $contentClassRows = $db->aggregate( 'ezcontentclass', [
                [ '$match' => $mongoClassMatchFilter ],
                [ '$sort'  => [ 'identifier' => 1 ] ],
            ] );
            $classList = eZPersistentObject::handleRows( $contentClassRows, 'eZContentClass', $asObject );
            if ( !$asObject )
            {
                // MongoDB documents store name in serialized_name_list; add 'name' key for raw array consumers
                foreach ( $classList as &$classRow )
                {
                    if ( !isset( $classRow['name'] ) && isset( $classRow['serialized_name_list'] ) )
                    {
                        $unserializedNameData = @unserialize( $classRow['serialized_name_list'] );
                        if ( is_array( $unserializedNameData ) )
                        {
                            $alwaysAvailableLocale = $unserializedNameData['always-available'] ?? '';
                            $classRow['name'] = $unserializedNameData[$alwaysAvailableLocale] ?? ( current( array_diff_key( $unserializedNameData, ['always-available' => ''] ) ) ?: '' );
                        }
                        else
                            $classRow['name'] = '';
                    }
                }
                unset( $classRow );
            }
            if ( $asObject ) {
                foreach ( $classList as $key => $class ) {
                    $id = $class->attribute( 'id' );
                    $languageCodes = isset( $allowedLanguages[$id] )
                        ? array_unique( array_merge( $allowedLanguages['*'], $allowedLanguages[$id] ) )
                        : $allowedLanguages['*'];
                    $classList[$key]->setCanInstantiateLanguages( $languageCodes );
                }
            }
            eZDebugSetting::writeDebug( 'kernel-content-class', $classList, "class list fetched from db" );
            if ( $enableCaching ) {
                if ( $fetchID !== false ) {
                    $groupArray[$fetchID] = $classList;
                    $http->setSessionVariable( $cacheVar, $groupArray );
                } else {
                    $http->setSessionVariable( $cacheVar, $classList );
                }
            }
            return $classList;
        }

        $filterTableSQL = '';
        $filterSQL = '';
        // Create extra SQL statements for the class group filters.
        if ( is_array( $groupList ) )
        {
            if ( count( $groupList ) == 0 )
            {
                return $classList;
            }

            $filterTableSQL = ', ezcontentclass_classgroup ccg';
            $filterSQL = ( " AND" .
                           "      cc.id = ccg.contentclass_id AND" .
                           "      " );
            $filterSQL .= $db->generateSQLINStatement( $groupList, 'ccg.group_id', !$includeFilter, true, 'int' );
        }

        $classNameFilter = eZContentClassName::sqlFilter( 'cc' );
        // one name for each class: without the condition a class came back once for each language of its name
        $filterSQL .= " AND $classNameFilter[where]";

        if ( $fetchAll )
        {
            // If $asObject is true we fetch all fields in class
            $fields = $asObject ? "cc.*, $classNameFilter[selectField]" : "cc.id, $classNameFilter[selectField]";
            $rows = $db->arrayQuery( "SELECT DISTINCT $fields " .
                                     "FROM ezcontentclass cc$filterTableSQL, $classNameFilter[from] " .
                                     "WHERE cc.version = " . eZContentClass::VERSION_STATUS_DEFINED . " $filterSQL " .
                                     "ORDER BY $classNameFilter[orderBy] ASC" );
            $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
        }
        else
        {
            // If the constrained class list is empty we are not allowed to create any class
            if ( count( $classIDArray ) == 0 )
            {
                return $classList;
            }

            $classIDCondition = $db->generateSQLINStatement( $classIDArray, 'cc.id' );
            // If $asObject is true we fetch all fields in class
            $fields = $asObject ? "cc.*, $classNameFilter[selectField]" : "cc.id, $classNameFilter[selectField]";
            $rows = $db->arrayQuery( "SELECT DISTINCT $fields " .
                                     "FROM ezcontentclass cc$filterTableSQL, $classNameFilter[from] " .
                                     "WHERE $classIDCondition AND" .
                                     "      cc.version = " . eZContentClass::VERSION_STATUS_DEFINED . " $filterSQL " .
                                     "ORDER BY $classNameFilter[orderBy] ASC" );
            $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
        }

        if ( $asObject )
        {
            foreach ( $classList as $key => $class )
            {
                $id = $class->attribute( 'id' );
                if ( isset( $allowedLanguages[$id] ) )
                {
                    $languageCodes = array_unique( array_merge( $allowedLanguages['*'], $allowedLanguages[$id] ) );
                }
                else
                {
                    $languageCodes = $allowedLanguages['*'];
                }
                $classList[$key]->setCanInstantiateLanguages( $languageCodes );
            }
        }

        eZDebugSetting::writeDebug( 'kernel-content-class', $classList, "class list fetched from db" );
        if ( $enableCaching )
        {
            if ( $fetchID !== false )
            {
                $groupArray[$fetchID] = $classList;
                $http->setSessionVariable( $cacheVar, $groupArray );
            }
            else
            {
                $http->setSessionVariable( $cacheVar, $classList );
            }
        }

        return $classList;
    }

    // This code is automatically generated from templates/classcreatelist.ctpl
    // code-template::auto-generated:END can-instantiate-class-list

    /*!
     \return The creator of the class as an eZUser object by using the $CreatorID as user ID.
    */
    function creator()
    {
        if ( isset( $this->CreatorID ) and $this->CreatorID )
        {
            return eZUser::fetch( $this->CreatorID );
        }
        return null;
    }

    /*!
     \return The modifier of the class as an eZUser object by using the $ModifierID as user ID.
    */
    function modifier()
    {
        if ( isset( $this->ModifierID ) and $this->ModifierID )
        {
            return eZUser::fetch( $this->ModifierID );
        }
        return null;
    }

    /*!
     Find all groups the current class is placed in and returns a list of group objects.
     \return An array with eZContentClassGroup objects.
     \sa fetchGroupIDList()
    */
    function fetchGroupList()
    {
        $this->InGroups = eZContentClassClassGroup::fetchGroupList( $this->attribute( "id" ),
                                                                     $this->attribute( "version" ),
                                                                     true );
        return $this->InGroups;
    }

    /*!
     Find all groups the current class is placed in and returns a list of group IDs.
     \return An array with integers (ids).
     \sa fetchGroupList()
    */
    function fetchGroupIDList()
    {
        $list = eZContentClassClassGroup::fetchGroupList( $this->attribute( "id" ),
                                                          $this->attribute( "version" ),
                                                          false );
        $this->InGroupIDs = array();
        foreach ( $list as $item )
        {
            $this->InGroupIDs[] = $item['group_id'];
        }
        return $this->InGroupIDs;
    }

    /*!
     Returns the result from fetchGroupIDList() if class group overrides is
     enabled in content.ini.
     \return An array with eZContentClassGroup objects or \c false if disabled.
     \note \c EnableClassGroupOverride in group \c ContentOverrideSettings from INI file content.ini
           controls this behaviour.
    */
    function fetchMatchGroupIDList()
    {
        $contentINI = eZINI::instance( 'content.ini' );
        if( $contentINI->variable( 'ContentOverrideSettings', 'EnableClassGroupOverride' ) == 'true' )
        {
            return $this->attribute( 'ingroup_id_list' );
        }

        return false;
    }

    /*!
     Finds all Classes in the system and returns them.
     \return An array with eZContentClass objects.
    */
    static function fetchAllClasses( $asObject = true, $includeFilter = true, $groupList = false )
    {
        $filterTableSQL = '';
        $filterSQL = '';
        if ( is_array( $groupList ) )
        {
            $filterTableSQL = ', ezcontentclass_classgroup ccg';
            $filterSQL = ( " AND" .
                           "      cc.id = ccg.contentclass_id AND" .
                           "      ccg.group_id " );
            $groupText = implode( ', ', $groupList );
            if ( $includeFilter )
                $filterSQL .= "IN ( $groupText )";
            else
                $filterSQL .= "NOT IN ( $groupText )";
        }

        $classNameFilter = eZContentClassName::sqlFilter( 'cc' );

        $classList = array();
        $db = eZDB::instance();

        if ( $db->databaseName() === 'mongo' ) {
            $mongoClassMatchFilter = [ 'version' => eZContentClass::VERSION_STATUS_DEFINED ];
            if ( is_array( $groupList ) ) {
                $classGroupRows = $db->aggregate( 'ezcontentclass_classgroup', [
                    [ '$match' => [ 'group_id' => [ '$in' => array_map( 'intval', $groupList ) ] ] ],
                    [ '$group' => [ '_id' => '$contentclass_id' ] ],
                ] );
                $filteredContentClassIDs = array_column( $classGroupRows, '_id' );
                if ( $includeFilter ) {
                    if ( empty( $filteredContentClassIDs ) ) return [];
                    $mongoClassMatchFilter['id'] = [ '$in' => $filteredContentClassIDs ];
                } elseif ( !empty( $filteredContentClassIDs ) ) {
                    $mongoClassMatchFilter['id'] = [ '$nin' => $filteredContentClassIDs ];
                }
            }
            $contentClassRows = $db->aggregate( 'ezcontentclass', [
                [ '$match' => $mongoClassMatchFilter ],
                [ '$sort' => [ 'identifier' => 1 ] ],
            ] );
            $classList = eZPersistentObject::handleRows( $contentClassRows, 'eZContentClass', $asObject );
            return $classList;
        }

        // If $asObject is true we fetch all fields in class. The name the list is ordered by is selected too:
        // PostgreSQL (and MySQL with ONLY_FULL_GROUP_BY) refuse SELECT DISTINCT with an ORDER BY expression that is not
        // in the select list ("for SELECT DISTINCT, ORDER BY expressions must appear in select list"), and the query
        // failed there, so no class was found at all.
        $fields = $asObject ? "cc.*, $classNameFilter[nameField] AS hd_sort_name" : "cc.id, $classNameFilter[selectField]";
        $rows = $db->arrayQuery( "SELECT DISTINCT $fields " .
                                 "FROM ezcontentclass cc$filterTableSQL, $classNameFilter[from] " .
                                 "WHERE cc.version = " . eZContentClass::VERSION_STATUS_DEFINED . "$filterSQL AND $classNameFilter[where]" .
                                 "ORDER BY " . ( $asObject ? 'hd_sort_name' : $classNameFilter['orderBy'] ) . " ASC" );
        if ( !is_array( $rows ) )
        {
            eZDebug::writeError( 'The content classes could not be fetched: ' . $db->errorMessage(), __METHOD__ );
            return array();
        }
        if ( $asObject )
        {
            foreach ( $rows as $key => $row )
                unset( $rows[$key]['hd_sort_name'] );
        }

        $classList = eZPersistentObject::handleRows( $rows, 'eZContentClass', $asObject );
        return $classList;
    }

    /*!
     Finds all Class groups in the system and returns them.
     \return An array with eZContentClassGroup objects.
     \sa fetchGroupList(), fetchGroupIDList()
    */
    function fetchAllGroups()
    {
        $this->AllGroups = eZContentClassGroup::fetchList();
        return $this->AllGroups;
    }

    /*!
     \return true if the class is part of the group \a $groupID
    */
    function inGroup( $groupID )
    {
        return eZContentClassClassGroup::classInGroup( $this->attribute( 'id' ),
                                                       $this->attribute( 'version' ),
                                                       $groupID );
    }

    /*!
     \static
     Will remove all temporary classes from the database.
    */
    static function removeTemporary()
    {
        $version = eZContentClass::VERSION_STATUS_TEMPORARY;
        $temporaryClasses = eZContentClass::fetchList( $version, true );
        $db = eZDB::instance();
        $db->begin();
        try
        {
            foreach ( $temporaryClasses as $class )
            {
                $class->remove( true, $version );
            }
            eZPersistentObject::removeObject( eZContentClassAttribute::definition(),
                                              array( 'version' => $version ) );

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

    /*!
     Get remote id of content node
    */
    function remoteID()
    {
        $remoteID = $this->attribute( 'remote_id', true );
        if ( !$remoteID &&
             $this->Version == eZContentClass::VERSION_STATUS_DEFINED )
        {
            $this->setAttribute( 'remote_id', eZRemoteIdUtility::generate( 'class' ) );
            $this->sync( array( 'remote_id' ) );
            $remoteID = $this->attribute( 'remote_id', true );
        }

        return $remoteID;
    }

    /*!
     \note If you want to remove a class with all data associated with it (objects/classMembers)
           you should use eZContentClassOperations::remove()
    */
    function remove( $removeAttributes = false, $version = eZContentClass::VERSION_STATUS_DEFINED )
    {
        // If we are not allowed to remove just return false
        if ( $this->Version == eZContentClass::VERSION_STATUS_DEFINED && !$this->isRemovable() )
            return false;

        if ( is_array( $removeAttributes ) or $removeAttributes )
            $this->removeAttributes( $removeAttributes );

        $this->NameList->remove( $this );
        parent::remove();
    }

    /*!
     Checks if the class can be removed and returns \c true if it can, \c false otherwise.
     \sa removableInformation()
    */
    function isRemovable()
    {
        $info = $this->removableInformation( false );
        return count( $info['list'] ) == 0;
    }

    /*!
     Returns information on why the class cannot be removed,
     it does the same checks as in isRemovable() but generates
     some text in the return array.
     \return An array which contains:
             - text - Plain text description why this cannot be removed
             - list - An array with reasons why this failed, each entry contains:
                      - text - Plain text description of the reason.
                      - list - A sublist of reason (e.g from an attribute), is optional.
     \param $includeAll Controls whether the returned information will contain all
                        sources for not being to remove or just the first that it finds.
    */
    function removableInformation( $includeAll = true )
    {
        $result  = array( 'text' => ezpI18n::tr( 'kernel/contentclass', "Cannot remove class '%class_name':",
                                         null, array( '%class_name' => $this->attribute( 'name' ) ) ),
                       'list' => array() );
        $db      = eZDB::instance();

        // Check top-level nodes
        if ( $db->databaseName() === 'mongo' ) {
            $classID = (int)$this->ID;
            $contentObjectRows = $db->aggregate( 'ezcontentobject', [
                [ '$match'   => [ 'contentclass_id' => $classID ] ],
                [ '$project' => [ '_id' => 0, 'id' => 1 ] ],
            ] );
            $contentObjectIDList = array_map( function( $contentObjectRow ) { return (int)$contentObjectRow['id']; }, $contentObjectRows );
            if ( !empty( $contentObjectIDList ) ) {
                $rows = $db->aggregate( 'ezcontentobject_tree', [
                    [ '$match'   => [ 'depth' => 1, 'contentobject_id' => [ '$in' => $contentObjectIDList ] ] ],
                    [ '$project' => [ '_id' => 0, 'node_id' => 1 ] ],
                ] );
            } else {
                $rows = [];
            }
        } else {
            $rows = $db->arrayQuery( "SELECT ezcot.node_id
FROM ezcontentobject_tree ezcot, ezcontentobject ezco
WHERE ezcot.depth = 1 AND
      ezco.contentclass_id = $this->ID AND
      ezco.id=ezcot.contentobject_id" );
        }
        if ( count( $rows ) > 0 )
        {
            $result['list'][] = array( 'text' => ezpI18n::tr( 'kernel/contentclass', 'The class is used by a top-level node and cannot be removed.
You will need to change the class of the node by using the swap functionality.' ) );
            if ( !$includeAll )
                return $result;
        }

        // Check class attributes
        foreach ( $this->fetchAttributes() as $attribute )
        {
            $dataType = $attribute->dataType();

            if ( $dataType === null )
            {
                eZDebug::writeError(
                    "Skipping removal of class attribute for non-existent datatype " . $attribute->DataTypeString,
                    __METHOD__
                );
                continue;
            }

            if ( !$dataType->isClassAttributeRemovable( $attribute ) )
            {
                $info = $dataType->classAttributeRemovableInformation( $attribute, $includeAll );
                $result['list'][] = $info;
                if ( !$includeAll )
                    return $result;
            }
        }

        return $result;
    }

    /*!
     \note Removes class attributes

     \param removeAttributes Array of attributes to remove
     \param version Version to remove( optional )
    */
    function removeAttributes( $removeAttributes = false, $version = false )
    {
        if ( is_array( $removeAttributes ) )
        {
            $db = eZDB::instance();
            $db->begin();
            try
            {
                foreach( $removeAttributes as $attribute )
                {
                    $attribute->removeThis();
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
        else
        {
            $contentClassID = $this->ID;

            if ( $version === false )
            {
                $version = $this->Version;
            }
            $classAttributes = $this->fetchAttributes( );

            $db = eZDB::instance();
            $db->begin();
            try
            {
                foreach ( $classAttributes as $classAttribute )
                {
                    $dataType = $classAttribute->dataType();
                    if ( $dataType === null )
                    {
                        eZDebug::writeError(
                            "Skipping removal of class attribute for non-existent datatype " . $classAttribute->DataTypeString,
                            __METHOD__
                        );
                        continue;
                    }
                    $dataType->deleteStoredClassAttribute( $classAttribute, $version );
                }
                eZPersistentObject::removeObject( eZContentClassAttribute::definition(),
                                                  array( 'contentclass_id' => $contentClassID,
                                                         'version' => $version ) );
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
    }

    function compareAttributes( $attr1, $attr2 )
    {
        return  ( $attr1->attribute( "placement" ) > $attr2->attribute( "placement" )  ) ? 1 : -1;
    }

    function adjustAttributePlacements( $attributes )
    {
        if ( !is_array( $attributes ) )
            return;
        usort( $attributes, array( $this, "compareAttributes" ) );
        $i = 0;
        foreach( $attributes as $attribute )
        {
            $attribute->setAttribute( "placement", ++$i );
        }
    }

    function store( $store_childs = false, $fieldFilters = null )
    {

        self::expireCache();

        $undefinedColumns = array();
        $db = eZDB::instance();
        $db->begin();
        try
        {

            if ( is_array( $store_childs ) ||
                 $store_childs )
            {
                if ( is_array( $store_childs ) )
                {
                    $attributes = $store_childs;
                }
                else
                {
                    $attributes = $this->fetchAttributes();
                }

                // a new draft takes over what other systems stored with the defined class
                if ( $this->ID && (int)$this->Version !== self::VERSION_STATUS_DEFINED )
                    $undefinedColumns = $this->undefinedColumns( $attributes, array( $this->Version, self::VERSION_STATUS_DEFINED ), true );

               foreach( $attributes as $attribute )
               {
                   if ( is_object ( $attribute ) )
                       $attribute->store();
               }
            }

            $handler = eZExpiryHandler::instance();
            $handler->setTimestamp( 'user-class-cache', time() );
            $handler->store();

            $this->setAttribute( 'serialized_name_list', $this->NameList->serializeNames() );
            $this->setAttribute( 'serialized_description_list', $this->DescriptionList->serializeNames() );

            parent::store( $fieldFilters );
            $this->storeUndefinedClassColumns( $undefinedColumns, (int)$this->Version );

            $this->NameList->store( $this );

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

    function sync( $fieldFilters = null )
    {
        if ( $this->hasDirtyData() )
            $this->store( false, $fieldFilters );
    }

    /*!
     Initializes this class as a copy of \a $originalClass by
     creating new a new name and identifier.
     It will check if there are other classes already with this name
     in which case it will append a unique number to the name and identifier.
    */
    function initializeCopy( &$originalClass )
    {
        $name = ezpI18n::tr( 'kernel/class', 'Copy of %class_name', null,
                        array( '%class_name' => $originalClass->attribute( 'name' ) ) );
        $identifier = 'copy_of_' . $originalClass->attribute( 'identifier' );
        $db = eZDB::instance();
        $sql = "SELECT count( ezcontentclass_name.name ) AS count FROM ezcontentclass, ezcontentclass_name WHERE ezcontentclass.id = ezcontentclass_name.contentclass_id AND ezcontentclass_name.name like '" . $db->escapeString( $name ) . "%'";
        if ( $db->databaseName() === 'mongo' ) {
            $classNameCountRows = $db->aggregate( 'ezcontentclass_name', [
                [ '$match'  => [ 'name' => [ '$regex' => '^' . preg_quote( $name, '/' ), '$options' => 'i' ] ] ],
                [ '$count'  => 'count' ],
            ] );
            $count = !empty( $classNameCountRows ) ? (int)$classNameCountRows[0]['count'] : 0;
        } else {
            $rows = $db->arrayQuery( $sql );
            $count = $rows[0]['count'];
        }
        if ( $count > 0 )
        {
            ++$count;
            $name .= $count;
            $identifier .= $count;
            if ( strlen( $identifier ) > 50 )
            {
                $identifier = "copy_{$count}_of_" . $originalClass->attribute( 'identifier' );
            }
        }
        $this->setName( $name );
        $this->setAttribute( 'identifier', $identifier );
        $this->setAttribute( 'created', time() );
        $user = eZUser::currentUser();
        $userID = $user->attribute( "contentobject_id" );
        $this->setAttribute( 'creator_id', $userID );
    }

    /**
     * Stores the current class as a defined version, updates the contentobject_name
     * attribute and recreates the class group entries.
     *
     * @note It will remove any existing temporary or defined classes before storing.
     *
     * @param array $attributes array of attributes of the content class
     */
    public function storeDefined( $attributes )
    {
        $this->storeVersioned( $attributes, self::VERSION_STATUS_DEFINED );
    }

    /**
     * Stores the current class as a modified version, updates the contentobject_name
     * attribute and recreates the class group entries.
     *
     * @note It will remove classes in the previous and specified version before storing.
     *
     * @param array $attributes array of attributes
     * @param int $version version status
     * @since Version 4.3
     */
    public function storeVersioned( $attributes, $version )
    {
        $previousVersion = $this->attribute( 'version' );

        $db = eZDB::instance();
        $db->begin();
        try
        {

            // The attributes of the defined class before this store: a field it loses stays in the contract of the APIs,
            // deprecated, until the next release (expContentApiRetiredFields)
            $definedBefore = array();
            if ( (int)$version === eZContentClass::VERSION_STATUS_DEFINED && class_exists( 'expContentApiRetiredFields' ) )
            {
                foreach ( eZContentClassAttribute::fetchFilteredList( array( 'contentclass_id' => $this->ID,
                                                                             'version' => eZContentClass::VERSION_STATUS_DEFINED ) ) as $definedAttribute )
                    $definedBefore[(string)$definedAttribute->attribute( 'identifier' )] = array( 'datatype' => (string)$definedAttribute->attribute( 'data_type_string' ),
                                                                                                 'name' => (string)$definedAttribute->attribute( 'name' ) );
            }

            // Before removing anything from the attributes, load attribute information
            // which might otherwise not accessible when recreating them below.
            // See issue #18164
            foreach ( $attributes as $attribute )
            {
                $attribute->content();
            }

            // The rows are removed and inserted again: what other systems stored in them is kept
            $undefinedColumns = $this->ID ? $this->undefinedColumns( $attributes, array( $previousVersion, $version ) ) : array();

            $this->removeAttributes( false, $version );
            $this->removeAttributes( false, $previousVersion );
            $this->remove( false );
            $this->setVersion( $version, $attributes );
            $this->setAttribute( "modifier_id", eZUser::currentUser()->attribute( "contentobject_id" ) );
            $this->setAttribute( "modified", time() );
            $this->adjustAttributePlacements( $attributes );
            foreach( $attributes as $attribute )
            {
                $attribute->storeVersioned( $version );
            }

            // Set contentobject_name to something sensible if it is missing
            if ( count( $attributes ) > 0 && trim( $this->attribute( 'contentobject_name' ) ) == '' )
            {
                $this->setAttribute( 'contentobject_name', '<' . $attributes[0]->attribute( 'identifier' ) . '>' );
            }

            // Recreate class member entries
            eZContentClassClassGroup::removeClassMembers( $this->ID, $version );

            foreach( eZContentClassClassGroup::fetchGroupList( $this->ID, $previousVersion ) as $classgroup )
            {
                $classgroup->setAttribute( 'contentclass_version', $version );
                $classgroup->store();
            }
            eZContentClassClassGroup::removeClassMembers( $this->ID, $previousVersion );

            $handler = eZExpiryHandler::instance();
            $time = time();
            $handler->setTimestamp( 'user-class-cache', $time );
            $handler->setTimestamp( 'class-identifier-cache', $time );
            $handler->setTimestamp( 'sort-key-cache', $time );
            $handler->store();
            // a defined class changed: the contract of the APIs (OpenAPI document, GraphQL schema) changes with it
            if ( (int)$version === eZContentClass::VERSION_STATUS_DEFINED && class_exists( 'expContentApi' ) )
            {
                if ( $definedBefore && class_exists( 'expContentApiRetiredFields' ) )
                {
                    $storedIdentifiers = array();
                    foreach ( $attributes as $attribute )
                        $storedIdentifiers[] = (string)$attribute->attribute( 'identifier' );
                    expContentApiRetiredFields::recordStore( (string)$this->attribute( 'identifier' ), $definedBefore, $storedIdentifiers );
                }
                expContentApi::classChanged( array( (int)$this->ID ) );
            }

            $this->setAttribute( 'serialized_name_list', $this->NameList->serializeNames() );
            $this->setAttribute( 'serialized_description_list', $this->DescriptionList->serializeNames() );
            parent::store();
            $this->storeUndefinedClassColumns( $undefinedColumns, (int)$version );
            $this->NameList->store( $this );

        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        eZContentCacheManager::clearAllContentCache();
    }

    /**
     * The values in columns Exponential does not know (fetchUndefinedColumns()) of this class and of $attributes. Where
     * two versions have a value, the version named first counts.
     *
     * @param array $attributes the attributes that are stored: one that was removed from the class gets nothing back
     * @param array $versions
     * @param bool $missingOnly leave out what the version named first has already
     * @return array table => id => column => value
     */
    private function undefinedColumns( $attributes, $versions, $missingOnly = false )
    {
        $versions = array_values( array_unique( array_map( 'intval', $versions ) ) );
        $attributeIDs = array();
        foreach ( $attributes as $attribute )
            if ( is_object( $attribute ) )
                $attributeIDs[(int)$attribute->attribute( 'id' )] = true;

        $kept = array();
        foreach ( array( array( self::definition(), 'id', array( (int)$this->ID => true ) ),
                         array( eZContentClassAttribute::definition(), 'contentclass_id', $attributeIDs ) ) as list( $def, $classColumn, $ids ) )
        {
            $found = self::fetchUndefinedColumns( $def, array( $classColumn => (int)$this->ID, 'version' => array( $versions ) ) );
            $values = array();
            foreach ( $found as $entry )
                if ( isset( $ids[(int)$entry['row']['id']] ) )
                    $values[(int)$entry['row']['id']][(int)$entry['row']['version']] = $entry['unknown'];
            foreach ( $values as $id => $byVersion )
            {
                if ( $missingOnly && isset( $byVersion[$versions[0]] ) )
                    continue;
                $kept[$def['name']][$id] = array();
                foreach ( $versions as $version )
                    $kept[$def['name']][$id] += $byVersion[$version] ?? array();
            }
        }
        return $kept;
    }

    /**
     * Writes the values of undefinedColumns() to the rows of this class and its attributes in $version.
     *
     * @param array $kept
     * @param int $version
     */
    private function storeUndefinedClassColumns( $kept, $version )
    {
        foreach ( array( self::definition(), eZContentClassAttribute::definition() ) as $def )
            foreach ( $kept[$def['name']] ?? array() as $id => $values )
                self::storeUndefinedColumns( $def, array( 'id' => $id, 'version' => $version ), $values );
    }

    /**
     * Takes over the values in columns Exponential does not know from the class this one is a copy of.
     *
     * @param eZContentClass $original
     * @param array $attributeIDs id of the original attribute => id of its copy
     */
    public function copyUndefinedColumns( $original, $attributeIDs )
    {
        $kept = $original->undefinedColumns( $original->fetchAttributes(), array( $original->attribute( 'version' ) ) );
        $copied = array();
        foreach ( array( array( self::definition(), array( (int)$original->attribute( 'id' ) => (int)$this->attribute( 'id' ) ) ),
                         array( eZContentClassAttribute::definition(), $attributeIDs ) ) as list( $def, $ids ) )
            foreach ( $kept[$def['name']] ?? array() as $id => $values )
                if ( isset( $ids[$id] ) )
                    $copied[$def['name']][$ids[$id]] = $values;
        $this->storeUndefinedClassColumns( $copied, (int)$this->attribute( 'version' ) );
    }

    function setVersion( $version, $set_childs = false )
    {
        if ( is_array( $set_childs ) or $set_childs )
        {
            if ( is_array( $set_childs ) )
            {
                $attributes = $set_childs;
            }
            else
            {
                $attributes = $this->fetchAttributes();
            }
            foreach( $attributes as $attribute )
            {
                $attribute->setAttribute( "version", $version );
            }
        }

        if ( $this->Version != $version )
            $this->NameList->setHasDirtyData();

        $this->setAttribute( "version", $version );
    }

    static function exists( $id, $version = eZContentClass::VERSION_STATUS_DEFINED, $userID = false, $useIdentifier = false )
    {
        $conds = array( "version" => $version );
        if ( $useIdentifier )
            $conds["identifier"] = $id;
        else
            $conds["id"] = $id;
        if ( $userID !== false and is_numeric( $userID ) )
            $conds["creator_id"] = $userID;
        $version_sort = "desc";
        if ( $version == eZContentClass::VERSION_STATUS_DEFINED )
            $conds['version'] = $version;
        $rows = eZPersistentObject::fetchObjectList( eZContentClass::definition(),
                                                      null,
                                                      $conds,
                                                      null,
                                                      array( "offset" => 0,
                                                             "length" => 1 ),
                                                      false );
        self::checkRows( $rows );
        if ( count( $rows ) > 0 )
            return $rows[0]['id'];
        return false;
    }

    /**
     * Stops when the database could not answer. "No such class" would be the wrong answer then: a package or a
     * migration would create a class that is there already.
     *
     * @param array|null $rows What eZPersistentObject::fetchObjectList() gave: null after a failed query
     * @throws eZDBException
     */
    private static function checkRows( $rows )
    {
        if ( $rows === null )
            throw new eZDBException( 'The content classes could not be read from the database. The error log has the reason.' );
    }

    static function fetch( $id, $asObject = true, $version = eZContentClass::VERSION_STATUS_DEFINED, $user_id = false ,$parent_id = null )
    {
        global $eZContentClassObjectCache;

        if ( is_numeric( $id ) )
            $id = (int)$id;

        // If the object given by its id is not cached or should be returned as array
        // then we fetch it from the DB (objects are always cached as arrays).
        if ( !isset( $eZContentClassObjectCache[$id] ) or $asObject === false or $version != eZContentClass::VERSION_STATUS_DEFINED )
        {
            $conds = array( "id" => $id,
                        "version" => $version );

            if ( $user_id !== false and is_numeric( $user_id ) )
                $conds["creator_id"] = $user_id;

            $version_sort = "desc";
            if ( $version == eZContentClass::VERSION_STATUS_DEFINED )
                $version_sort = "asc";
            $rows = eZPersistentObject::fetchObjectList( eZContentClass::definition(),
                                                      null,
                                                      $conds,
                                                      array( "version" => $version_sort ),
                                                      array( "offset" => 0,
                                                             "length" => 2 ),
                                                      false );

            self::checkRows( $rows );
            if ( count( $rows ) == 0 )
            {
                $contentClass = null;
                return $contentClass;
            }

            $row = $rows[0];
            $row["version_count"] = count( $rows );

            if ( $asObject )
            {
                $contentClass = new eZContentClass( $row );
                if ( $version == eZContentClass::VERSION_STATUS_DEFINED )
                {
                    $eZContentClassObjectCache[$id] = $contentClass;
                }
                return $contentClass;
            }
            else
                $contentClass = $row;
        }
        else
        {
            $contentClass = $eZContentClassObjectCache[$id];
        }

        return $contentClass;
    }

    static function fetchByRemoteID( $remoteID, $asObject = true, $version = eZContentClass::VERSION_STATUS_DEFINED, $user_id = false ,$parent_id = null )
    {
        $conds = array( "remote_id" => $remoteID,
                        "version" => $version );
        if ( $user_id !== false and is_numeric( $user_id ) )
            $conds["creator_id"] = $user_id;
        $version_sort = "desc";
        if ( $version == eZContentClass::VERSION_STATUS_DEFINED )
            $version_sort = "asc";
        $rows = eZPersistentObject::fetchObjectList( eZContentClass::definition(),
                                                      null,
                                                      $conds,
                                                      array( "version" => $version_sort ),
                                                      array( "offset" => 0,
                                                             "length" => 2 ),
                                                      false );
        self::checkRows( $rows );
        if ( count( $rows ) == 0 )
        {
            $contentClass = null;
            return $contentClass;
        }

        $row = $rows[0];
        $row["version_count"] = count( $rows );

        if ( $asObject )
        {
            return new eZContentClass( $row );
        }

        return $row;
    }

    static function fetchByIdentifier( $identifier, $asObject = true, $version = eZContentClass::VERSION_STATUS_DEFINED, $user_id = false ,$parent_id = null )
    {
        $conds = array( "identifier" => $identifier,
                        "version" => $version );
        if ( $user_id !== false and is_numeric( $user_id ) )
            $conds["creator_id"] = $user_id;
        $version_sort = "desc";
        if ( $version == eZContentClass::VERSION_STATUS_DEFINED )
            $version_sort = "asc";
        $rows = eZPersistentObject::fetchObjectList( eZContentClass::definition(),
                                                      null,
                                                      $conds,
                                                      array( "version" => $version_sort ),
                                                      array( "offset" => 0,
                                                             "length" => 2 ),
                                                      false );


        self::checkRows( $rows );
        if ( count( $rows ) == 0 )
        {
            $contentClass = null;
            return $contentClass;
        }

        $row = $rows[0];
        $row["version_count"] = count( $rows );

        if ( $asObject )
        {
            return new eZContentClass( $row );
        }
        return $row;
    }

    /*!
     \static
    */
    static function fetchList( $version = eZContentClass::VERSION_STATUS_DEFINED, $asObject = true, $user_id = false,
                         $sorts = null, $fields = null, $classFilter = false, $limit = null )
    {
        $conds = array();
        $custom_fields = null;
        $custom_tables = null;
        $custom_conds = null;

        if ( is_numeric( $version ) )
            $conds["version"] = $version;
        if ( $user_id !== false and is_numeric( $user_id ) )
            $conds["creator_id"] = $user_id;
        if ( $classFilter )
        {
            $classIDCount = 0;
            $classIdentifierCount = 0;

            $classIDFilter = array();
            $classIdentifierFilter = array();
            foreach ( $classFilter as $classType )
            {
                if ( is_numeric( $classType ) )
                {
                    $classIDFilter[] = $classType;
                    $classIDCount++;
                }
                else
                {
                    $classIdentifierFilter[] = $classType;
                    $classIdentifierCount++;
                }
            }

            if ( $classIDCount > 1 )
                $conds['id'] = array( $classIDFilter );
            else if ( $classIDCount == 1 )
                $conds['id'] = $classIDFilter[0];
            if ( $classIdentifierCount > 1 )
                $conds['identifier'] = array( $classIdentifierFilter );
            else if ( $classIdentifierCount == 1 )
                $conds['identifier'] = $classIdentifierFilter[0];
        }

        $isDatabaseMongoDB = ( eZDB::instance()->databaseName() == 'mongo' );

        if ( $sorts && isset( $sorts['name'] ) )
        {
            if ( $isDatabaseMongoDB )
            {
                // MongoDB has no ezcontentclass_name JOIN table; sort by identifier instead.
                $sorts['identifier'] = $sorts['name'];
                unset( $sorts['name'] );
            }
            else
            {
                $nameFiler = eZContentClassName::sqlFilter( 'ezcontentclass' );
                $custom_tables = array( $nameFiler['from'] );
                $custom_conds = "AND " . $nameFiler['where'];
                $custom_fields = array( $nameFiler['selectField'] );

                $nameSort = $sorts['name'];
                unset( $sorts['name'] );
                $sorts[$nameFiler['orderBy']] = $nameSort;
            }
        }

        $fetchListResult = eZPersistentObject::fetchObjectList( eZContentClass::definition(),
                                                            $fields,
                                                            $conds,
                                                            $sorts,
                                                            $limit,
                                                            $asObject,
                                                            false,
                                                            $custom_fields,
                                                            $custom_tables,
                                                            $custom_conds );

        // MongoDB: when returning raw arrays, add a 'name' key synthesized from
        // serialized_name_list so callers expecting the SQL-JOIN 'name' column work.
        if ( $isDatabaseMongoDB && !$asObject && is_array( $fetchListResult ) )
        {
            foreach ( $fetchListResult as &$classRow )
            {
                if ( !isset( $classRow['name'] ) && isset( $classRow['serialized_name_list'] ) )
                {
                    $contentClassNameList = new eZContentClassNameList();
                    $contentClassNameList->initFromSerializedList( $classRow['serialized_name_list'] );
                    $classRow['name'] = $contentClassNameList->name();
                }
            }
            unset( $classRow );
        }

        return $fetchListResult;
    }

    /*!
     Returns all attributes as an associative array with the key taken from the attribute identifier.
    */
    function dataMap()
    {
        if ( !isset( $this->DataMap[$this->Version] ) )
        {
            if ( !is_array( $this->DataMap ) )
                $this->DataMap = array();
            $attributes = $this->fetchAttributes( false, true, $this->Version );
            foreach ( $attributes as $attribute )
            {
                $this->DataMap[$this->Version][$attribute->attribute( 'identifier' )] = $attribute;
            }
        }
        return $this->DataMap[$this->Version];
    }

    function fetchAttributes( $id = false, $asObject = true, $version = eZContentClass::VERSION_STATUS_DEFINED )
    {
        if ( $id === false )
        {
            $id = $this->ID;
            $version = $this->Version;
        }

        return eZContentClassAttribute::fetchFilteredList( array( "contentclass_id" => $id,
                                                                  "version" => $version ),
                                                           $asObject );
    }

    /*!
     Fetch class attribute by identifier, return null if none exist.

     \param attribute identifier.

     \return Class Attribute, null if none matched
    */
    function fetchAttributeByIdentifier( $identifier, $asObject = true )
    {
        $attributeArray = eZContentClassAttribute::fetchFilteredList( array( 'contentclass_id' => $this->ID,
                                                                             'version' => $this->Version,
                                                                             'identifier' => $identifier ), $asObject );
        if ( count( $attributeArray ) > 0 )
        {
            return $attributeArray[0];
        }
        return null;
    }

    function fetchSearchableAttributes( $id = false, $asObject = true, $version = eZContentClass::VERSION_STATUS_DEFINED )
    {
        if ( $id === false )
        {
            $id = $this->ID;
            $version = $this->Version;
        }

        return eZContentClassAttribute::fetchFilteredList( array( "contentclass_id" => $id,
                                                                  "is_searchable" => 1,
                                                                  "version" => $version ), $asObject );
    }

    function versionStatus()
    {

        if ( $this->VersionCount == 1 )
        {
            if ( $this->Version == eZContentClass::VERSION_STATUS_TEMPORARY )
            {
                return eZContentClass::VERSION_STATUS_TEMPORARY;
            }
            return eZContentClass::VERSION_STATUS_DEFINED;
        }
        return eZContentClass::VERSION_STATUS_MODIFIED;
    }

    /*!
     \deprecated
     \return The version count for the class if has been determined.
    */
    function versionCount()
    {
        return $this->VersionCount;
    }

    /**
     * Will generate a name for the content object based on the class
     * settings for content object limited by self::CONTENT_OBJECT_NAME_MAX_LENGTH.
     *
     * @param eZContentObject $contentObject
     * @param int|false $version
     * @param string|false $translation
     * @return string
     */
    function contentObjectName( eZContentObject $contentObject, $version = false, $translation = false )
    {
        $contentObjectNamePattern = $this->ContentObjectName;

        $ini = eZINI::instance();
        $length = (int) $ini->variable('ContentSettings', 'ContentObjectNameLimit');
        $sequence = $ini->variable('ContentSettings', 'ContentObjectNameLimitSequence');
        if ( $length < 1 || $length > self::CONTENT_OBJECT_NAME_MAX_LENGTH )
        {
            $length = self::CONTENT_OBJECT_NAME_MAX_LENGTH;
        }
        // a resolver class named in the pattern ({ClassName}, content.ini [NamePatternSettings]) or the tokens.
        // Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 95d86f5990), Copyright (C) Mugo Web, GPL v2
        $contentObjectName = eZNamePatternResolver::resolve( $contentObjectNamePattern, $contentObject, $version, $translation, $length, $sequence );

        return $contentObjectName;
    }

    /**
     * Will generate a name for the url alias based on the class
     * settings for content object limited by site.ini\[URLTranslator]\UrlAliasNameLimit
     *
     * @param eZContentObject $contentObject
     * @param int|false $version
     * @param string|false $translation
     * @return string
     */
    function urlAliasName( eZContentObject $contentObject, $version = false, $translation = false )
    {
        if ( $this->URLAliasName )
        {
            $urlAliasNamePattern = $this->URLAliasName;
        }
        else
        {
            $urlAliasNamePattern = $this->ContentObjectName;
        }

        $length = (int) eZINI::instance()->variable('URLTranslator', 'UrlAliasNameLimit');
        $urlAliasName = eZNamePatternResolver::resolve( $urlAliasNamePattern, $contentObject, $version, $translation, $length );

        return $urlAliasName;
    }

    /*!
     Generates a name for the content object based on the content object name pattern
     and data map of an object.
    */
    function buildContentObjectName( $contentObjectName, $dataMap, $tmpTags = false )
    {
        preg_match_all( "|<[^>]+>|U",
                        $contentObjectName,
                        $tagMatchArray );

        foreach ( $tagMatchArray[0] as $tag )
        {
            $tagName = str_replace( "<", "", $tag );
            $tagName = str_replace( ">", "", $tagName );

            $tagParts = explode( '|', $tagName );

            $namePart = "";
            foreach ( $tagParts as $name )
            {
                // get the value of the attribute to use in name
                if ( isset( $dataMap[$name] ) )
                {
                    $namePart = $dataMap[$name]->title();
                    if ( $namePart != "" )
                        break;
                }
                elseif ( $tmpTags && isset( $tmpTags[$name] ) && $tmpTags[$name] != '' )
                {
                    $namePart = $tmpTags[$name];
                    break;
                }

            }

            // replace tag with object name part
            $contentObjectName = str_replace( $tag, $namePart, $contentObjectName );
        }
        return $contentObjectName;
    }

    /*!
     \return will return the number of objects published by this class.
    */
    function objectCount()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $objectCountRows = $db->aggregate( 'ezcontentobject', [
                [ '$match'  => [ 'contentclass_id' => (int)$this->ID, 'status' => eZContentObject::STATUS_PUBLISHED ] ],
                [ '$count'  => 'count' ],
            ] );
            return isset( $objectCountRows[0]['count'] ) ? $objectCountRows[0]['count'] : 0;
        }
        $countRow = $db->arrayQuery( 'SELECT count(*) AS count FROM ezcontentobject '.
                                     'WHERE contentclass_id='.$this->ID ." and status = " . eZContentObject::STATUS_PUBLISHED );

        return isset( $countRow[0]['count'] ) ? $countRow[0]['count'] : 0;
    }

    /*!
     \return will return the list of objects published by this class.
    */
    function objectList()
    {
        return eZContentObject::fetchSameClassList( $this->ID );
    }

    /*!
     \return Sets the languages which are allowed to be instantiated for the class.
     Used only for the content/ fetch function.
    */
    function setCanInstantiateLanguages( $languageCodes )
    {
        $this->CanInstantiateLanguages = $languageCodes;
    }

    function canInstantiateLanguages()
    {
        if ( is_array( $this->CanInstantiateLanguages ) )
        {
            $codes = array_intersect( eZContentLanguage::prioritizedLanguageCodes(), $this->CanInstantiateLanguages );
            // Content is created in a language with a bit, and translated into the others
            return eZContentLanguage::extraIDs() ? array_filter( $codes, function ( $code ) {
                $language = eZContentLanguage::fetchByLocale( $code );
                return $language && !$language->isExtra();
            } ) : $codes;
        }
        return array();
    }

    /*!
     \static
     Returns a contentclass name from serialized array \a $serializedNameList using
     top language from siteaccess language list or 'always available' name
     from \a $serializedNameList.

     \return string with contentclass name.
    */
    static function nameFromSerializedString( $serializedNameList )
    {
        return eZContentClassNameList::nameFromSerializedString( $serializedNameList );
    }

    /*!
     \static
     Returns a contentclass description from serialized array \a $serializedNameList using
     top language from siteaccess language list or 'always available' name
     from \a $serializedNameList.

     \return string with contentclass description.
    */
    static function descriptionFromSerializedString( $serializedNameList )
    {
        return eZSerializedObjectNameList::nameFromSerializedString( $serializedNameList );
    }

    function hasNameInLanguage( $languageLocale )
    {
        $hasName = $this->NameList->hasNameInLocale( $languageLocale );
        return $hasName;
    }

    /*!
     Returns a contentclass name in \a $languageLocale language.
     Uses siteaccess language list or 'always available' language if \a $languageLocale is 'false'.

     \return string with contentclass name.
    */
    function name( $languageLocale = false )
    {
        return $this->NameList->name( $languageLocale );
    }

    function setName( $name, $languageLocale = false )
    {
        if ( !$languageLocale )
            $languageLocale = $this->topPriorityLanguageLocale();
        $this->NameList->setNameByLanguageLocale( $name, $languageLocale );

        $languageMask = $this->attribute( 'language_mask' );
        $this->setAttribute( 'language_mask', $languageMask | eZContentLanguage::maskByLocale( $languageLocale ) );
    }

    function nameList()
    {
        return $this->NameList->nameList();
    }

    /*!
     Returns a contentclass description in \a $languageLocale language.
     Uses siteaccess language list or 'always available' language if \a $languageLocale is 'false'.

     \return string with contentclass name.
    */
    function description( $languageLocale = false )
    {
        return $this->DescriptionList->name( $languageLocale );
    }

    function setDescription( $description, $languageLocale = false )
    {
        $this->DescriptionList->setName( $description, $languageLocale );
    }

    function descriptionList()
    {
        return $this->DescriptionList->nameList();
    }

    function setAlwaysAvailableLanguageID( $languageID, $updateChilds = true )
    {
        // Always available is the main language, which has a bit
        if ( expExtraLanguage::isExtraID( $languageID ) )
        {
            eZDebug::writeError( "Language $languageID cannot be the always available one", __METHOD__ );
            return;
        }
        $db = eZDB::instance();
        $db->begin();
        try
        {

            $languageLocale = false;
            if ( $languageID )
            {
                $language = eZContentLanguage::fetch( $languageID );
                $languageLocale = $language->attribute( 'locale' );
            }

            if ( $languageID )
            {
                $this->setAttribute( 'language_mask', (int)$this->attribute( 'language_mask' ) | 1 );
                $this->NameList->setAlwaysAvailableLanguage( $languageLocale );
                $this->DescriptionList->setAlwaysAvailableLanguage( $languageLocale );
            }
            else
            {
                $this->setAttribute( 'language_mask', (int)$this->attribute( 'language_mask' ) & ~1 );
                $this->NameList->setAlwaysAvailableLanguage( false );
                $this->DescriptionList->setAlwaysAvailableLanguage( false );
            }
            $this->store();

            $classID = $this->attribute( 'id' );
            $version = $this->attribute( 'version' );

            $attributes = $this->fetchAttributes();
            foreach( $attributes as $attribute )
            {
                $attribute->setAlwaysAvailableLanguage( $languageLocale );
                $attribute->store();
            }

            // reset 'always available' flag
            $sql = "UPDATE ezcontentclass_name SET language_id=";
            if ( $db->databaseName() == 'oracle' )
            {
                $sql .= "bitand( language_id, -2 )";
            }
            else
            {
                $sql .= "language_id & ~1";
            }
            $sql .= " WHERE contentclass_id = '$classID' AND contentclass_version = '$version'";
            $db->query( $sql );

            if ( $languageID != false )
            {
                $newLanguageID = $languageID | 1;

                $sql = "UPDATE ezcontentclass_name
                    SET language_id='$newLanguageID'
                WHERE language_id='$languageID' AND contentclass_id = '$classID' AND contentclass_version = '$version'";
                $db->query( $sql );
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

    function clearAlwaysAvailableLanguageID()
    {
        $this->setAlwaysAvailableLanguageID( false );
    }

    /*!
     Wrapper for eZContentClassNameList::languages.
    */
    function languages()
    {
        return $this->NameList->languages();
    }

    /*!
     Wrapper for eZContentClassNameList::prioritizedLanguages.
    */
    function prioritizedLanguages()
    {
        return $this->NameList->prioritizedLanguages();
    }

    function prioritizedLanguagesJsArray()
    {
        return $this->NameList->prioritizedLanguagesJsArray();
    }

    /*!
     Wrapper for eZContentClassNameList::untranslatedLanguages.
    */
    function canCreateLanguages()
    {
        return $this->NameList->untranslatedLanguages();
    }

    /*!
     Wrapper for eZContentClassNameList::topPriorityLanguageLocale.
    */
    function topPriorityLanguageLocale()
    {
        return $this->NameList->topPriorityLanguageLocale();
    }

    /*!
     Wrapper for eZContentClassNameList::alwaysAvailableLanguage.

     \return 'language' object.
    */
    function alwaysAvailableLanguage()
    {
        return $this->NameList->alwaysAvailableLanguage();
    }

    /*!
     Wrapper for eZContentClassNameList::alwaysAvailableLanguageLocale.

     \return 'language' object.
    */
    function alwaysAvailableLanguageLocale()
    {
        $language = $this->NameList->alwaysAvailableLanguageLocale();
        return $language;
    }

    /*!
     Removes translated name for specified by \a $languageID language.
    */
    function removeTranslation( $languageID )
    {
        $language = eZContentLanguage::fetch( $languageID );

        if ( !$language )
        {
            return false;
        }

        // check if it is not the initial language
        $classInitialLanguageID = $this->attribute( 'initial_language_id' );
        if ( $classInitialLanguageID == $languageID )
        {
            return false;
        }

        $db = eZDB::instance();
        $db->begin();
        try
        {

            $classID = $this->attribute( 'id' );
            $languageID = $language->attribute( 'id' );

            // change language_mask of the object
            $languageMask = (int) $this->attribute( 'language_mask' );
            $languageMask = (int) $languageMask & ~ $language->mask();
            $this->setAttribute( 'language_mask', $languageMask );

            // Remove all names in the language
            $db->query( "DELETE FROM ezcontentclass_name
                     WHERE contentclass_id='$classID'
                       AND language_id='$languageID'" );
            if ( $language->isExtra() )
                expClassTranslation::removeLanguage( $classID, $languageID );

            $languageLocale = $language->attribute( 'locale' );
            $this->NameList->removeName( $languageLocale );
            $this->DescriptionList->removeName( $languageLocale );

            $this->store();

            // Remove names for attributes in the language
            $attributes = $this->fetchAttributes();
            foreach ( $attributes as $attribute )
            {
                $attribute->removeTranslation( $languageLocale );
                $attribute->store();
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

        return true;
    }

    /**
     * Resolves the string class identifier $identifier to its numeric value
     * Use {@link eZContentObjectTreeNode::classIDByIdentifier()} for < 4.1.
     * If multiple classes have the same identifier, the first found is returned.
     *
     * @static
     * @since Version 4.1
     * @param string|array $identifier identifier string or array of identifiers (array support added in 4.1.1)
     * @return int|false Returns classid or false
     */
    public static function classIDByIdentifier( $identifier )
    {
        $identifierHash = self::classIdentifiersHash();
        foreach ( (array)$identifier as $identifierItem )
        {
            if ( is_string( $identifierItem ) && $identifierItem !== '' && !is_numeric( $identifierItem ) && !isset( $identifierHash[$identifierItem] ) )
            {
                if ( self::rereadIdentifiersHash() )
                    $identifierHash = self::classIdentifiersHash();
                break;
            }
        }

        if ( is_array( $identifier ) )
        {
            $idList = array();
            foreach( $identifier as $identifierItem )
            {
                if ( isset( $identifierHash[$identifierItem] )  )
                    $idList[] = $identifierHash[$identifierItem];
                else if ( is_numeric( $identifierItem ) ) // to be able to pass mixed arrays
                    $idList[] = $identifierItem;
            }
            return $idList;
        }
        else if ( isset( $identifierHash[$identifier] ) )
            return $identifierHash[$identifier];
        else
            return false;
    }

    /**
     * Resolves the numeric class identifier $id to its string value
     *
     * @static
     * @since Version 4.1
     * @return string|false Returns classidentifier or false
     */
    public static function classIdentifierByID( $id )
    {
        $identifierHash = array_flip( self::classIdentifiersHash() );
        if ( is_numeric( $id ) && $id > 0 && !isset( $identifierHash[$id] ) && self::rereadIdentifiersHash() )
            $identifierHash = array_flip( self::classIdentifiersHash() );

        if ( isset( $identifierHash[$id] ) )
            return $identifierHash[$id];
        else
            return false;
    }

    /**
     * Returns the class identifier hash for the current database.
     * If it is outdated or non-existent, the method updates/generates the file
     *
     * @static
     * @since Version 4.1
     * @access protected
     * @return array Returns hash of classidentifier => classid
     */
    protected static function classIdentifiersHash()
    {
        // read from another database than the global one now (a script or a test that switched the global database):
        // its ids are not this database's
        if ( self::$identifierHash !== null && eZDB::hasInstance() && self::$identifierHashDatabase !== (string)eZDB::instance()->DB )
            self::$identifierHash = null;
        if ( self::$identifierHash === null )
        {
            $db = eZDB::instance();
            self::$identifierHashDatabase = (string)$db->DB;
            $dbName = md5( (string)$db->DB );

            $cacheDir = eZSys::cacheDirectory();
            $phpCache = new eZPHPCreator( $cacheDir,
                                          'classidentifiers_' . $dbName . '.php',
                                          '',
                                          array( 'clustering' => 'classidentifiers' ) );

            $handler = eZExpiryHandler::instance();
            $expiryTime = 0;
            if ( $handler->hasTimestamp( 'class-identifier-cache' ) )
            {
                $expiryTime = $handler->timestamp( 'class-identifier-cache' );
            }

            if ( self::$identifierHashKnown === null && $phpCache->canRestore( $expiryTime ) )
            {
                $var = $phpCache->restore( array( 'identifierHash' => 'identifier_hash' ) );
                self::$identifierHash = $var['identifierHash'];
            }
            else
            {
                // Fetch identifier/id pair from db
                $query = "SELECT id, identifier FROM ezcontentclass where version=0";
                if ( $db->databaseName() === 'mongo' )
                {
                    $identifierArray = $db->aggregate( 'ezcontentclass', [
                        [ '$match'   => [ 'version' => 0 ] ],
                        [ '$project' => [ '_id' => 0, 'id' => 1, 'identifier' => 1 ] ],
                    ] );
                }
                else
                {
                    $identifierArray = $db->arrayQuery( $query );
                }

                // reading it once more has failed: rereadIdentifiersHash() keeps the list as it was
                if ( self::$identifierHashKnown !== null && !is_array( $identifierArray ) )
                    return array();

                self::$identifierHash = array();
                foreach ( $identifierArray as $identifierRow )
                {
                    self::$identifierHash[$identifierRow['identifier']] = $identifierRow['id'];
                }

                // Store identifier list to cache file, unless reading it once more has brought nothing or nothing new
                if ( self::$identifierHashKnown === null || ( self::$identifierHash && self::$identifierHashKnown != self::$identifierHash ) )
                {
                    $phpCache->addVariable( 'identifier_hash', self::$identifierHash );
                    $phpCache->store();
                }
            }
        }
        return self::$identifierHash;
    }

    /**
     * Reads the list once more from the database, for a class that is not in it: another installation on the same
     * database may have added it, and its changes do not expire the cache file of this one.
     *
     * At most once per request, so that a wrong identifier does not cost a query each time. If the read fails or brings
     * nothing, the list known before stays, here and in the cache file.
     *
     * @return bool true if the list was read again
     */
    private static function rereadIdentifiersHash()
    {
        // workers that live longer than a request set the time for each one
        $request = (string)( $_SERVER['REQUEST_TIME_FLOAT'] ?? '' );
        if ( self::$identifierHashRereadIn === $request )
            return false;
        self::$identifierHashRereadIn = $request;

        $known = self::$identifierHash;
        self::$identifierHash = null;
        self::$identifierHashKnown = $known;
        try
        {
            self::classIdentifiersHash();
        }
        catch ( Throwable $e )
        {
            self::$identifierHash = null;
            eZDebug::writeError( $e->getMessage(), __METHOD__ );
        }
        self::$identifierHashKnown = null;
        if ( !self::$identifierHash && $known )
        {
            self::$identifierHash = $known;
            return false;
        }
        return true;
    }

    /*!
     Returns an array of IDs of classes containing a specified datatype

     \param $dataTypeString a datatype identification string
    */
    static function fetchIDListContainingDatatype( $dataTypeString )
    {
        $db = eZDB::instance();

        $version = self::VERSION_STATUS_DEFINED;
        $escapedDataTypeString = $db->databaseName() === 'mongo' ? $dataTypeString : $db->escapeString( $dataTypeString );

        $sql = "SELECT DISTINCT contentclass_id
                FROM ezcontentclass_attribute
                WHERE version=$version
                AND data_type_string='$escapedDataTypeString'";

        if ( $db->databaseName() === 'mongo' ) {
            $classAttributeRows = $db->aggregate( 'ezcontentclass_attribute', [
                [ '$match'  => [ 'version' => (int)$version, 'data_type_string' => $escapedDataTypeString ] ],
                [ '$group'  => [ '_id' => '$contentclass_id' ] ],
                [ '$project'=> [ '_id' => 0, 'contentclass_id' => '$_id' ] ],
            ] );
            $classIDArray = array_column( $classAttributeRows, 'contentclass_id' );
        } else {
            $classIDArray = $db->arrayQuery( $sql, array( 'column' => 'contentclass_id' ) );
        }
        return $classIDArray;
    }

    /**
     * Expires in-memory cache for eZContentClass.
     *
     * Clears cache for fetched eZContentClass objects,
     * class identifiers and class attributes.
     *
     * @since 4.2
     */
    public static function expireCache()
    {
        unset( $GLOBALS['eZContentClassObjectCache'] );
        self::$identifierHash = null;
        eZContentClassAttribute::expireCache();
    }

    /**
     * Computes the version history limit for a content class
     *
     * @param mixed $class
     *        Content class ID, content class identifier or content class object
     * @return int
     * @since 4.2
     */
    public static function versionHistoryLimit( $class )
    {
        // default version limit
        $contentINI = eZINI::instance( 'content.ini' );
        $versionLimit = $contentINI->variable( 'VersionManagement', 'DefaultVersionHistoryLimit' );

        // version limit can't be < 2
        if ( $versionLimit < 2 )
        {
            eZDebug::writeWarning( "Global version history limit must be equal to or higher than 2", __METHOD__ );
            $versionLimit = 2;
        }

        // we need to take $class down to a class ID
        if ( is_numeric( $class ) )
        {
            if (!eZContentClass::classIdentifierByID( $class ) )
            {
                eZDebug::writeWarning( "class integer parameter doesn't match any content class ID", __METHOD__ );
                return $versionLimit;
            }
            $classID = (int)$class;
        }
        // literal identifier
        elseif ( is_string( $class ) )
        {
            $classID = eZContentClass::classIDByIdentifier( $class );
            if ( !$classID )
            {
                eZDebug::writeWarning( "class string parameter doesn't match any content class identifier", __METHOD__ );
                return $versionLimit;
            }
        }
        // eZContentClass object
        elseif ( is_object( $class ) )
        {
            if ( !$class instanceof eZContentClass )
            {
                eZDebug::writeWarning( "class object parameter is not an eZContentClass", __METHOD__ );
                return  $versionLimit;
            }
            else
            {
                $classID = $class->attribute( 'id' );
            }
        }

        $classLimitSetting = $contentINI->variable( 'VersionManagement', 'VersionHistoryClass' );
        $classArray = array_keys( $classLimitSetting );
        $limitsArray = array_values( $classLimitSetting );

        $classArray = eZContentClass::classIDByIdentifier( $classArray );

        foreach ( $classArray as $index => $id )
        {
            if ( $id == $classID )
            {
                $limit = $limitsArray[$index];
                // version limit can't be < 2
                if ( $limit < 2 )
                {
                    $classIdentifier = eZContentClass::classIdentifierByID( $classID );
                    eZDebug::writeWarning( "Version history limit for class {$classIdentifier} must be equal to or higher than 2", __METHOD__ );
                    $limit = 2;
                }
                $versionLimit = $limit;
            }
        }

        return $versionLimit;
    }

    /// \privatesection
    public $ID;
    // serialized array of translated class names
    public $SerializedNameList;
    // unserialized class names
    public $NameList;
    // unserialized class description
    public $DescriptionList;
    public $Identifier;
    public $ContentObjectName;
    public $Version;
    public $VersionCount;
    public $CreatorID;
    public $ModifierID;
    public $Created;
    public $Modified;
    public $InGroups;
    public $AllGroups;
    public $IsContainer;
    public $CanInstantiateLanguages;
    public $LanguageMask;
    public $DataMap;

    /**
     * In-memory cache for class identifiers / id matching
     */
    private static $identifierHash = null;

    /**
     * The name of the database $identifierHash was read from
     *
     * @var string|null
     */
    private static $identifierHashDatabase = null;

    /**
     * The request in which the list was read once more for an unknown entry
     *
     * @var string|null
     */
    private static $identifierHashRereadIn = null;

    /**
     * While the list is read once more: the list as it was, null otherwise
     *
     * @var array|null
     */
    private static $identifierHashKnown = null;
}

?>
