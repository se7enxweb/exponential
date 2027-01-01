<?php
/**
 * File containing the eZUser class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 *
 * Portions derived from LoveStack (mugoweb/ezpublish-legacy, commit 13ace6c9c8), Copyright (C) Mugo Web, GPL v2
 */

/*!
  \class eZUser ezuser.php
  \brief eZUser handles eZ Publish user accounts
  \ingroup eZDatatype

*/

class eZUser extends eZPersistentObject
{
    public $GroupsAsObjects;

    /**
     * The choice "change password at next sign-in" of the account edit form while it is a draft (eZUserType): true,
     * false, or null when the form did not show it. Applied on publish (expPasswordChangeRequired::applyFromEdit()).
     *
     * @var bool|null
     */
    public $PasswordChangeRequiredDraft = null;

    /// No hash, used by external handlers such as LDAP and TextFile
    const PASSWORD_HASH_EMPTY = 0;
    /// MD5 of password
    const PASSWORD_HASH_MD5_PASSWORD = 1;
    /// MD5 of user and password
    const PASSWORD_HASH_MD5_USER = 2;
    /// MD5 of site, user and password
    const PASSWORD_HASH_MD5_SITE = 3;
    /// Legacy support for mysql hashed passwords
    /// NB! Does not work as of MySQL 8.0 where this has been removed from MySQL.
    const PASSWORD_HASH_MYSQL = 4;
    /// Passwords in plaintext, should not be used for real sites
    const PASSWORD_HASH_PLAINTEXT = 5;
    /// Passwords in bcrypt format
    const PASSWORD_HASH_BCRYPT = 6;
    /// Passwords in PHP default format
    const PASSWORD_HASH_PHP_DEFAULT = 7;

    /// Default password hashing algorithm, used in case of invalid configuration or usage.
    /// Update this if support for better algorithms is added.
    const DEFAULT_PASSWORD_HASH = self::PASSWORD_HASH_PHP_DEFAULT;

    /**
     * Max length allowed for a login or a password
     *
     * @var string
     */
    const AUTH_STRING_MAX_LENGTH = 4096;

    /// Authenticate by matching the login field
    const AUTHENTICATE_LOGIN = 1;
    /// Authenticate by matching the email field
    const AUTHENTICATE_EMAIL = 2;

    const AUTHENTICATE_ALL = 3; //EZ_USER_AUTHENTICATE_LOGIN | EZ_USER_AUTHENTICATE_EMAIL;

    /**
     * Flag used to prevent session regeneration
     *
     * @var int
     * @see eZUser::setCurrentlyLoggedInUser()
     */
    const NO_SESSION_REGENERATE = 1;

    protected static $anonymousId = null;

    /**
     * The users accessUser() fetched in the request $accessUsersRequest (ID => eZUser, or null for none).
     *
     * @var array
     */
    protected static $accessUsers = array();

    /** @var string|null REQUEST_TIME_FLOAT of the request $accessUsers belongs to */
    protected static $accessUsersRequest = null;

    public function __construct( $row = array() )
    {
        parent::__construct( $row );
        $this->OriginalPassword = false;
        $this->OriginalPasswordConfirm = false;
    }

    /**
     * @deprecated Use eZUser::__construct() instead
     * @param array $row
     */
    function eZUser( $row = array() )
    {
        self::__construct( $row );
    }

    static function definition()
    {
        static $definition = array( 'fields' => array( 'contentobject_id' => array( 'name' => 'ContentObjectID',
                                                                      'datatype' => 'integer',
                                                                      'default' => 0,
                                                                      'required' => true,
                                                                      'foreign_class' => 'eZContentObject',
                                                                      'foreign_attribute' => 'id',
                                                                      'multiplicity' => '0..1' ),
                                         'login' => array( 'name' => 'Login',
                                                           'datatype' => 'string',
                                                           'default' => '',
                                                           'required' => true ),
                                         'email' => array( 'name' => 'Email',
                                                           'datatype' => 'string',
                                                           'default' => '',
                                                           'required' => true ),
                                         'password_hash' => array( 'name' => 'PasswordHash',
                                                                   'datatype' => 'string',
                                                                   'default' => '',
                                                                   'required' => true ),
                                         'password_hash_type' => array( 'name' => 'PasswordHashType',
                                                                        'datatype' => 'integer',
                                                                        'default' => 1,
                                                                        'required' => true ) ),
                      'keys' => array( 'contentobject_id' ),
                      'sort' => array( 'contentobject_id' => 'asc' ),
                      'function_attributes' => array( 'contentobject' => 'contentObject',
                                                      'account_key' => 'accountKey',
                                                      'groups' => 'groups',
                                                      'has_stored_login' => 'hasStoredLogin',
                                                      'password_change_required' => 'passwordChangeRequired',
                                                      'password_change_checked' => 'passwordChangeChecked',
                                                      'original_password' => 'originalPassword',
                                                      'original_password_confirm' => 'originalPasswordConfirm',
                                                      'roles' => 'roles',
                                                      'role_id_list' => 'roleIDList',
                                                      'limited_assignment_value_list' => 'limitValueList',
                                                      'is_logged_in' => 'isRegistered',
                                                      'is_enabled' => 'isEnabled',
                                                      'is_locked' => 'isLocked',
                                                      'last_visit' => 'lastVisit',
                                                      'login_count' => 'loginCount',
                                                      'has_manage_locations' => 'hasManageLocations' ),
                      'relations' => array( 'contentobject_id' => array( 'class' => 'ezcontentobject',
                                                                         'field' => 'id' ) ),
                      'class_name' => 'eZUser',
                      "name" => "ezuser" );
        return $definition;
    }

    /*!
     \return a textual identifier for the hash type $id
    */
    static function passwordHashTypeName( $id )
    {
        switch ( $id )
        {
            case self::PASSWORD_HASH_EMPTY:
            {
                return 'empty';
            } break;
            case self::PASSWORD_HASH_MD5_PASSWORD:
            {
                return 'md5_password';
            } break;
            case self::PASSWORD_HASH_MD5_USER:
            {
                return 'md5_user';
            } break;
            case self::PASSWORD_HASH_MD5_SITE:
            {
                return 'md5_site';
            } break;
            case self::PASSWORD_HASH_MYSQL:
            {
                return 'mysql';
            } break;
            case self::PASSWORD_HASH_PLAINTEXT:
            {
                return 'plaintext';
            } break;
            case self::PASSWORD_HASH_BCRYPT:
            {
                return 'bcrypt';
            } break;
            case self::PASSWORD_HASH_PHP_DEFAULT:
            {
                return 'php_default';
            } break;
        }
    }

    /*!
     \return the hash type for the textual identifier $identifier
    */
    static function passwordHashTypeID( $identifier )
    {
        switch ( $identifier )
        {
            case 'empty':
            {
                return self::PASSWORD_HASH_EMPTY;
            } break;
            case 'md5_password':
            {
                return self::PASSWORD_HASH_MD5_PASSWORD;
            } break;
            case 'md5_user':
            {
                return self::PASSWORD_HASH_MD5_USER;
            } break;
            case 'md5_site':
            {
                return self::PASSWORD_HASH_MD5_SITE;
            } break;
            case 'mysql':
            {
                return self::PASSWORD_HASH_MYSQL;
            } break;
            case 'plaintext':
            {
                return self::PASSWORD_HASH_PLAINTEXT;
            } break;
            case 'bcrypt':
            {
                return self::PASSWORD_HASH_BCRYPT;
            } break;
            case 'php_default':
            {
                return self::PASSWORD_HASH_PHP_DEFAULT;
            } break;
            default:
            {
                eZDebug::writeError( "Password hash type identifier '$identifier' is not recognized. " .
                                     'Check the site.ini [UserSettings] HashType setting. ' .
                                     'Defaulting to ' . self::passwordHashTypeName( self::DEFAULT_PASSWORD_HASH ) );
                return self::DEFAULT_PASSWORD_HASH;
            }
        }
    }

    /*!
     Check if current user has "content/manage_locations" access
    */
    function hasManageLocations()
    {
        $accessResult = $this->hasAccessTo( 'content', 'manage_locations' );
        if ( $accessResult['accessWord'] != 'no' )
        {
            return true;
        }

        return false;
    }

    static function create( $contentObjectID )
    {
        $row = array(
            'contentobject_id' => $contentObjectID,
            'login' => null,
            'email' => null,
            'password_hash' => null,
            'password_hash_type' => null
            );
        return new eZUser( $row );
    }

    /**
     * Only stores the entry if it has a Login value
     *
     * @param mixed|null $fieldFilters
     */
    public function store( $fieldFilters = null )
    {
        if( !is_null( $this->Email ) )
        {
            $this->Email = trim( $this->Email );
            $userID = $this->attribute( 'contentobject_id' );
            // Clear memory cache
            unset( $GLOBALS['eZUserObject_' . $userID] );
            $GLOBALS['eZUserObject_' . $userID] = $this;
            self::purgeUserCacheByUserId( $userID );
        }

        if ( $this->Login )
        {
            // Demo mode (EXP_DEMO_MODE=1): the stored password of an administrator stays, whatever path changed it
            // (doc/eng-us/bc/6.0/demo-mode.md). class_exists: a worker started before the class was added.
            if ( class_exists( 'expDemoMode' ) && expDemoMode::enabled() )
                expDemoMode::guardStore( $this );
            $auditBefore = $this->auditStoredRow();
            $storedBefore = self::storedRow( $this->attribute( 'contentobject_id' ) );
            parent::store( $fieldFilters );
            $this->storePasswordTime( $storedBefore );
            if ( $auditBefore !== null )
                $this->auditStore( $auditBefore );
            // The session that stores its own user (a new password) stays signed in; its other sessions end on
            // their next request (expPasswordPolicy::sessionIsCurrent())
            if ( class_exists( 'expPasswordPolicy' ) )
                expPasswordPolicy::restampOwnSession( $this );
        }
    }

    /**
     * The whole row of an account, with the columns another system that shares the database has added.
     *
     * @param int $id
     * @return array|null
     */
    private static function storedRow( $id )
    {
        $db = eZDB::instance();
        $rows = $db->databaseName() === 'mongo'
            ? $db->aggregate( 'ezuser', [ [ '$match' => [ 'contentobject_id' => (int)$id ] ], [ '$project' => [ '_id' => 0 ] ] ] )
            : $db->arrayQuery( 'SELECT * FROM ezuser WHERE contentobject_id=' . (int)$id );
        return is_array( $rows ) && isset( $rows[0] ) ? $rows[0] : null;
    }

    /**
     * Another system that shares the database lets passwords expire by the time in the column password_updated_at. Where
     * it exists, a new password sets it.
     *
     * @param array|null $before the row before the store, null for a new account
     */
    private function storePasswordTime( $before )
    {
        $id = (int)$this->attribute( 'contentobject_id' );
        if ( $before !== null && (string)$before['password_hash'] === (string)$this->attribute( 'password_hash' ) )
            return;
        $row = $before !== null ? $before : self::storedRow( $id );
        if ( $row === null || !array_key_exists( 'password_updated_at', $row ) )
            return;
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
            $db->upsert( 'ezuser', [ 'contentobject_id' => $id ], [ 'password_updated_at' => time() ] );
        else
            $db->query( 'UPDATE ezuser SET password_updated_at=' . time() . " WHERE contentobject_id=$id" );
    }

    /**
     * The stored row of this user before a store, for the audit (false: none yet), or null when no access.user.*
     * event of store() is recorded.
     *
     * @return array|false|null
     */
    protected function auditStoredRow()
    {
        if ( !class_exists( 'expAuditHook' ) )
            return null;
        if ( !expAuditHook::on( 'access.user.create' ) && !expAuditHook::on( 'access.user.email.change' )
             && !expAuditHook::on( 'access.user.login.change' ) && !expAuditHook::on( 'access.user.password.change' ) )
            return null;
        $row = expAuditHook::safe( function () {
            return eZPersistentObject::fetchObject( eZUser::definition(), null,
                                                    array( 'contentobject_id' => (int)$this->attribute( 'contentobject_id' ) ), false );
        } );
        return is_array( $row ) ? $row : false;
    }

    /**
     * Records what a store changed (doc/eng-us/bc/6.0/audit.md): access.user.create for a new account,
     * access.user.email.change and access.user.login.change, access.user.password.change (never the password, the
     * hash or its type).
     *
     * @param array|false $before
     */
    protected function auditStore( $before )
    {
        $user = $this;
        $id = (int)$this->attribute( 'contentobject_id' );
        if ( $before === false )
        {
            expAuditHook::emit( 'access.user.create', function () use ( $user, $id ) {
                $groups = array();
                $object = eZContentObject::fetch( $id );
                if ( $object )
                {
                    foreach ( (array)$object->attribute( 'parent_nodes' ) as $parentNodeID )
                    {
                        $parent = eZContentObjectTreeNode::fetch( is_object( $parentNodeID ) ? $parentNodeID->attribute( 'node_id' ) : $parentNodeID );
                        if ( $parent )
                            $groups[] = (int)$parent->attribute( 'contentobject_id' );
                    }
                }
                return array( 'object' => expAuditHook::user( $user, true ),
                              'after' => array( 'login' => (string)$user->attribute( 'login' ), 'email' => (string)$user->attribute( 'email' ),
                                                'groups' => $groups ) );
            } );
            return;
        }
        if ( (string)$before['email'] !== (string)$this->attribute( 'email' ) )
            expAuditHook::emit( 'access.user.email.change', array( 'object' => expAuditHook::user( $user ),
                'before' => array( 'email' => (string)$before['email'] ), 'after' => array( 'email' => (string)$this->attribute( 'email' ) ) ) );
        if ( (string)$before['login'] !== (string)$this->attribute( 'login' ) )
            expAuditHook::emit( 'access.user.login.change', array( 'object' => expAuditHook::user( $user ),
                'before' => array( 'login' => (string)$before['login'] ), 'after' => array( 'login' => (string)$this->attribute( 'login' ) ) ) );
        if ( (string)$before['password_hash'] !== (string)$this->attribute( 'password_hash' ) )
            expAuditHook::emit( 'access.user.password.change', function () use ( $user, $id ) {
                return array( 'object' => expAuditHook::user( $user ),
                              'after' => array( 'self' => (int)eZUser::currentUserID() === $id ) );
            } );
    }

    /**
     * @return bool the account is marked "change password at next sign-in" (expPasswordChangeRequired)
     */
    function passwordChangeRequired()
    {
        return class_exists( 'expPasswordChangeRequired' ) && expPasswordChangeRequired::isMarked( $this );
    }

    /**
     * Whether the edit form ticks "change password at next sign-in": the draft's choice, else ticked for an account
     * whose user object was never published (an administrator creating it), else the account's mark.
     *
     * @return bool
     */
    function passwordChangeChecked()
    {
        if ( !class_exists( 'expPasswordChangeRequired' ) )
            return false;
        $object = $this->ContentObjectID ? eZContentObject::fetch( (int)$this->ContentObjectID ) : null;
        $isNew = !$object instanceof eZContentObject || (int)$object->attribute( 'status' ) === eZContentObject::STATUS_DRAFT;
        $marked = $isNew ? false : expPasswordChangeRequired::isMarked( $this );
        return expPasswordChangeRequired::checkboxState( $this->PasswordChangeRequiredDraft, $isNew, $marked );
    }

    function originalPassword()
    {
        return $this->OriginalPassword;
    }

    function setOriginalPassword( $password )
    {
        $this->OriginalPassword = $password;
    }

    function originalPasswordConfirm()
    {
        return $this->OriginalPasswordConfirm;
    }

    function setOriginalPasswordConfirm( $password )
    {
        $this->OriginalPasswordConfirm = $password;
    }

    function hasStoredLogin()
    {
        $db = eZDB::instance();
        $contentObjectID = $this->attribute( 'contentobject_id' );
        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuser', [
                [ '$match' => [
                    'contentobject_id' => (int)$contentObjectID,
                    'login'            => [ '$exists' => true, '$ne' => '', '$type' => 'string' ],
                ] ],
                [ '$limit' => 1 ],
            ] );
        }
        else
        {
            $sql = "SELECT * FROM ezuser WHERE contentobject_id='$contentObjectID' AND LENGTH( login ) > 0";
            $rows = $db->arrayQuery( $sql );
        }
        if ( !empty( $rows ) )
        {
            return true;
        }

        // If there are no stored logins, we look for a "draft" login before we give up
        $userObject = eZContentObject::fetch( $contentObjectID );
        if ( $userObject instanceof eZContentObject )
        {
            foreach ( $userObject->attribute( 'contentobject_attributes' ) as $contentObjectAttribute )
            {
                if ( $contentObjectAttribute->attribute( 'data_type_string' ) === 'ezuser' )
                {
                    $serializedDraft = $contentObjectAttribute->attribute( 'data_text' );
                    return !empty( $serializedDraft );
                }
            }
        }

        return false;
    }

    /*!
     Fills in the \a $id, \a $login, \a $email and \a $password for the user
     and creates the proper password hash.
    */
    function setInformation( $id, $login, $email, $password, $passwordConfirm = false )
    {
        $this->setAttribute( "contentobject_id", $id );
        $this->setAttribute( "email", $email );
        $this->setAttribute( "login", $login );
        if ( eZUser::validatePassword( $password ) and
             $password === $passwordConfirm ) // Cannot change login or password_hash without login and password
        {
            if ( eZUser::hashType() !== self::PASSWORD_HASH_EMPTY )
            {
                $this->setAttribute(
                    "password_hash",
                    eZUser::createHash( $login, $password, eZUser::site(), eZUser::hashType() )
                );
            }

            $this->setAttribute( "password_hash_type", eZUser::hashType() );
        }
        else
        {
            $this->setOriginalPassword( $password );
            $this->setOriginalPasswordConfirm( $passwordConfirm );
        }
    }

    /**
     * @param integer $id
     * @param bool $asObject
     * @return eZUser|null
     */
    static function fetch( $id, $asObject = true )
    {
        if ( !$id )
            return null;
        if ( !is_numeric( $id ) || !expRequestObjectCache::enabledFor( eZUser::definition() ) )
            return eZPersistentObject::fetchObject( eZUser::definition(),
                                                    null,
                                                    array( "contentobject_id" => $id ),
                                                    $asObject );

        // The row is read once per request (expRequestObjectCache): the creator and the owner of every story line
        // of a front page were asked for again and again. Every caller gets an object of its own.
        $row = expRequestObjectCache::remember( 'user', (int)$id, function() use ( $id ) {
            $row = eZPersistentObject::fetchObject( eZUser::definition(), null, array( "contentobject_id" => (int)$id ), false );
            return is_array( $row ) ? $row : null;
        } );
        if ( !is_array( $row ) )
            return null;
        return $asObject ? new eZUser( $row ) : $row;
    }

    static function fetchByName( $login, $asObject = true )
    {
        return eZPersistentObject::fetchObject( eZUser::definition(),
                                                null,
                                                array( 'LOWER( login )' => strtolower( $login ) ),
                                                $asObject );
    }

    static function fetchByEmail( $email, $asObject = true )
    {
        return eZPersistentObject::fetchObject( eZUser::definition(),
                                                  null,
                                                  array( 'LOWER( email )' => strtolower( $email ) ),
                                                  $asObject );
    }

    /**
     * Return an array of unactivated eZUser object
     *
     * @param array|false|null An associative array of sorting conditions,
     *        if set to false ignores settings in $def, if set to null uses
     *        settingss in $def.
     * @param int $limit
     * @param int $offset
     * @return array( eZUser )
     */
    static public function fetchUnactivated( $sort = false, $limit = 10, $offset = 0 )
    {
        $accountDef = eZUserAccountKey::definition();
        $settingsDef = eZUserSetting::definition();

        return eZPersistentObject::fetchObjectList(
            eZUser::definition(), null, null, $sort,
            array(
                'limit' => $limit,
                'offset' => $offset
            ),
            true, false, null,
            array( $accountDef['name'], $settingsDef['name'] ),
            " WHERE contentobject_id = {$accountDef['name']}.user_id"
                . " AND {$settingsDef['name']}.user_id = contentobject_id"
                . " AND is_enabled = 0"
        );
    }

    /*!
     \static
     \return a list of the logged in users.
     \param $asObject If false it will return a list with only the names of the users as elements and user ID as key,
                      otherwise each entry is a eZUser object.
     \sa fetchLoggedInCount
    */
    static function fetchLoggedInList( $asObject = false, $offset = false, $limit = false, $sortBy = false )
    {
        $db = eZDB::instance();
        $time = time() - eZINI::instance()->variable( 'Session', 'ActivityTimeout' );

        $parameters = array();
        if ( $offset )
            $parameters['offset'] =(int) $offset;
        if ( $limit )
            $parameters['limit'] =(int) $limit;
        $sortText = '';
        if ( $asObject )
        {
            $selectArray = array( "distinct ezuser.*" );
        }
        else
        {
            $selectArray = array( "ezuser.contentobject_id as user_id", "ezcontentobject.name" );
        }
        if ( $sortBy !== false )
        {
            $sortElements = array();
            if ( !is_array( $sortBy ) )
            {
                $sortBy = array( array( $sortBy, true ) );
            }
            else if ( !is_array( $sortBy[0] ) )
                $sortBy = array( $sortBy );
            $sortColumns = array();
            foreach ( $sortBy as $sortElements )
            {
                $sortColumn = $sortElements[0];
                $sortOrder = $sortElements[1];
                $orderText = $sortOrder ? 'asc' : 'desc';
                switch ( $sortColumn )
                {
                    case 'user_id':
                    {
                        $sortColumn = "ezuser.contentobject_id $orderText";
                    } break;

                    case 'login':
                    {
                        $sortColumn = "ezuser.login $orderText";
                    } break;

                    case 'activity':
                    {
                        $selectArray[] = "ezuservisit.current_visit_timestamp AS activity";
                        $sortColumn = "activity $orderText";
                    } break;

                    case 'email':
                    {
                        $sortColumn = "ezuser.email $orderText";
                    } break;

                    default:
                    {
                        eZDebug::writeError( "Unkown sort column '$sortColumn'", __METHOD__ );
                        $sortColumn = false;
                    } break;
                }
                if ( $sortColumn )
                    $sortColumns[] = $sortColumn;
            }
            if ( !empty( $sortColumns ) )
                $sortText = "ORDER BY " . implode( ', ', $sortColumns );
        }
        if ( $db->databaseName() === 'mongo' )
        {
            // Build MongoDB sort stage from $sortBy
            $mongoSort = array();
            if ( $sortBy !== false )
            {
                $sortByCopy = $sortBy;
                if ( !is_array( $sortByCopy ) )
                    $sortByCopy = array( array( $sortByCopy, true ) );
                else if ( !is_array( $sortByCopy[0] ) )
                    $sortByCopy = array( $sortByCopy );
                foreach ( $sortByCopy as $sortElement )
                {
                    $sortCol = $sortElement[0];
                    $sortDir = $sortElement[1] ? 1 : -1;
                    switch ( $sortCol )
                    {
                        case 'user_id':  $mongoSort['user_id'] = $sortDir; break;
                        case 'login':    $mongoSort['_user.login'] = $sortDir; break;
                        case 'activity': $mongoSort['current_visit_timestamp'] = $sortDir; break;
                        case 'email':    $mongoSort['_user.email'] = $sortDir; break;
                    }
                }
            }
            $anonId = (int)self::anonymousId();
            $pipeline = array(
                array( '$match' => array( 'user_id' => array( '$ne' => $anonId ),
                                          'current_visit_timestamp' => array( '$gt' => (int)$time ) ) ),
                array( '$lookup' => array( 'from' => 'ezuser', 'localField' => 'user_id',
                                           'foreignField' => 'contentobject_id', 'as' => '_user' ) ),
                array( '$unwind' => '$_user' ),
            );
            if ( !$asObject )
            {
                $pipeline[] = array( '$lookup' => array( 'from' => 'ezcontentobject', 'localField' => 'user_id',
                                                          'foreignField' => 'id', 'as' => '_obj' ) );
                $pipeline[] = array( '$unwind' => '$_obj' );
            }
            if ( !empty( $mongoSort ) )
                $pipeline[] = array( '$sort' => $mongoSort );
            if ( $offset )
                $pipeline[] = array( '$skip' => (int)$offset );
            if ( $limit )
                $pipeline[] = array( '$limit' => (int)$limit );
            if ( $asObject )
                $pipeline[] = array( '$replaceRoot' => array( 'newRoot' => '$_user' ) );
            else
                $pipeline[] = array( '$project' => array( '_id' => 0, 'user_id' => '$user_id', 'name' => '$_obj.name' ) );

            $rows = $db->aggregate( 'ezuservisit', $pipeline );
            $list = array();
            if ( $asObject )
            {
                foreach ( $rows as $row )
                    $list[] = new eZUser( $row );
            }
            else
            {
                foreach ( $rows as $row )
                    $list[$row['user_id']] = $row['name'];
            }
            return $list;
        }
        if ( $asObject )
        {
            $selectText = implode( ', ',  $selectArray );
            $sql = "SELECT $selectText
FROM ezuservisit, ezuser
WHERE ezuservisit.user_id != '" . self::anonymousId() . "' AND
      ezuservisit.current_visit_timestamp > '$time' AND
      ezuser.contentobject_id = ezuservisit.user_id
$sortText";
            $rows = $db->arrayQuery( $sql, $parameters );
            $list = array();
            foreach ( $rows as $row )
            {
                $list[] = new eZUser( $row );
            }
        }
        else
        {
            $selectText = implode( ', ',  $selectArray );
            $sql = "SELECT $selectText
FROM ezuservisit, ezuser, ezcontentobject
WHERE ezuservisit.user_id != '" . self::anonymousId() . "' AND
      ezuservisit.current_visit_timestamp > '$time' AND
      ezuser.contentobject_id = ezuservisit.user_id AND
      ezcontentobject.id = ezuser.contentobject_id
$sortText";
            $rows = $db->arrayQuery( $sql, $parameters );
            $list = array();
            foreach ( $rows as $row )
            {
                $list[$row['user_id']] = $row['name'];
            }
        }
        return $list;
    }

    /*!
     \return the number of logged in users in the system.
     \note The count will be cached for the current page if caching is allowed.
     \sa fetchAnonymousCount
    */
    static function fetchLoggedInCount()
    {
        if ( isset( $GLOBALS['eZSiteBasics']['no-cache-adviced'] ) and
             !$GLOBALS['eZSiteBasics']['no-cache-adviced'] and
             isset( $GLOBALS['eZUserLoggedInCount'] ) )
            return $GLOBALS['eZUserLoggedInCount'];
        $db = eZDB::instance();
        $time = time() - eZINI::instance()->variable( 'Session', 'ActivityTimeout' );

        if ( $db->databaseName() === 'mongo' )
        {
            $anonId = (int)self::anonymousId();
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match' => [
                    'user_id'                   => [ '$ne' => $anonId, '$gt' => 0 ],
                    'current_visit_timestamp'   => [ '$gt' => (int)$time ],
                ] ],
                [ '$group' => [ '_id' => '$user_id' ] ],
                [ '$count' => 'count' ],
            ] );
            $count = !empty( $rows ) ? (int)$rows[0]['count'] : 0;
        }
        else
        {
            $sql = "SELECT count( DISTINCT user_id ) as count
FROM ezuservisit
WHERE user_id != '" . self::anonymousId() . "' AND
      user_id > 0 AND
      current_visit_timestamp > '$time'";
            $rows = $db->arrayQuery( $sql );
            $count = isset( $rows[0] ) ? $rows[0]['count'] : 0;
        }
        $GLOBALS['eZUserLoggedInCount'] = $count;
        return $count;
    }

    /**
     * Return the number of anonymous users in the system.
     *
     * @deprecated As of 4.4 since default session handler does not support this.
     * @return int
     */
    static function fetchAnonymousCount()
    {
        if ( isset( $GLOBALS['eZSiteBasics']['no-cache-adviced'] ) and
             !$GLOBALS['eZSiteBasics']['no-cache-adviced'] and
             isset( $GLOBALS['eZUserAnonymousCount'] ) )
            return $GLOBALS['eZUserAnonymousCount'];
        $db = eZDB::instance();
        $time = time();
        $ini = eZINI::instance();
        $activityTimeout = $ini->variable( 'Session', 'ActivityTimeout' );
        $sessionTimeout = $ini->variable( 'Session', 'SessionTimeout' );
        $time = $time + $sessionTimeout - $activityTimeout;

        $sql = "SELECT count( session_key ) as count
FROM ezsession
WHERE user_id = '" . self::anonymousId() . "' AND
      expiration_time > '$time'";
        $rows = $db->arrayQuery( $sql );
        $count = isset( $rows[0] ) ? $rows[0]['count'] : 0;
        $GLOBALS['eZUserAnonymousCount'] = $count;
        return $count;
    }

    /*!
     \static
     \return true if the user with ID $userID is currently logged into the system.
     \note The information will be cached for the current page if caching is allowed.
     \sa fetchLoggedInList
    */
    static function isUserLoggedIn( $userID )
    {
        $userID = (int)$userID;
        if ( isset( $GLOBALS['eZSiteBasics']['no-cache-adviced'] ) and
             !$GLOBALS['eZSiteBasics']['no-cache-adviced'] and
             isset( $GLOBALS['eZUserLoggedInMap'][$userID] ) )
            return $GLOBALS['eZUserLoggedInMap'][$userID];
        $db = eZDB::instance();
        $time = time() - eZINI::instance()->variable( 'Session', 'ActivityTimeout' );

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match' => [
                    'user_id'                 => (int)$userID,
                    'current_visit_timestamp' => [ '$gt' => (int)$time ],
                ] ],
                [ '$limit' => 1 ],
            ] );
            $isLoggedIn = !empty( $rows );
        }
        else
        {
            $sql = "SELECT DISTINCT user_id
FROM ezuservisit
WHERE user_id = '" . $userID . "' AND
      current_visit_timestamp > '$time'";
            $rows = $db->arrayQuery( $sql, array( 'limit' => 2 ) );
            $isLoggedIn = isset( $rows[0] );
        }
        $GLOBALS['eZUserLoggedInMap'][$userID] = $isLoggedIn;
        return $isLoggedIn;
    }

    /*!
     \static
     Removes any cached session information, this is:
     - logged in user count
     - anonymous user count
     - logged in user map
    */
    static function clearSessionCache()
    {
        unset( $GLOBALS['eZUserLoggedInCount'] );
        unset( $GLOBALS['eZUserAnonymousCount'] );
        unset( $GLOBALS['eZUserLoggedInMap'] );
    }

    /**
     * Remove session data for user \a $userID.
     * @todo should use eZSession api (needs to be created) so
     *       callbacks (like preference / basket..) is cleared as well.
     *
     * @params int $userID
     */
    static function removeSessionData( $userID )
    {
        eZUser::clearSessionCache();
        eZSession::getHandlerInstance()->deleteByUserIDs( array( $userID ) );
    }

    /*!
     Removes the user from the ezuser table.
     \note Will also remove any notifications and session related to the user, and its preferences, browse history,
     bookmarks and API keys.
    */
    static function removeUser( $userID )
    {
        $user = eZUser::fetch( $userID );
        if ( !$user )
        {
            eZDebug::writeError( "unable to find user with ID $userID", __METHOD__ );
            return false;
        }

        // Audit (doc/eng-us/bc/6.0/audit.md, access.user.remove): the e-mail address under the privacy rule of email
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'access.user.remove', array( 'object' => expAuditHook::user( $user ),
                'before' => array( 'login' => (string)$user->attribute( 'login' ), 'email' => (string)$user->attribute( 'email' ) ) ) );

        eZUser::removeSessionData( $userID );

        // E-mail preferences (doc/eng-us/bc/6.0/mail-preferences.md): the preferences and pending confirmations are erased and
        // the consent log anonymised, keeping the proof of each withdrawal; the suppression list (hashes) stays
        if ( class_exists( 'expMailPreferences' ) )
        {
            try
            {
                expMailPreferences::eraseForRemovedAccount( $user );
            }
            catch ( Exception $e )
            {
                eZDebug::writeError( 'The e-mail preferences of the removed user could not be erased: ' . $e->getMessage(), __METHOD__ );
            }
        }

        // Passkeys (doc/eng-us/guides/passkeys.md): a removed account signs in with none of them again; an installation
        // whose database has no exppasskey table yet (update script not run) still removes the user
        if ( class_exists( 'expPasskeyService' ) )
            expPasskeyService::removeForRemovedAccount( $user );

        // Signed-in sessions (doc/eng-us/features/6.0/user-sessions.md): the rows of the account and their details are
        // erased, so its sessions end at their next request; the security events stay in the user audit log until its
        // retention, as the audit's own record of the removal
        if ( class_exists( 'expUserSessionTracker' ) )
        {
            try
            {
                expUserSessionTracker::eraseForUser( (int)$userID );
            }
            catch ( Throwable $e )
            {
                eZDebug::writeError( 'The sessions of the removed user could not be erased: ' . $e->getMessage(), __METHOD__ );
            }
        }

        eZSubtreeNotificationRule::removeByUserID( $userID );
        eZCollaborationNotificationRule::removeByUserID( $userID );
        eZUserSetting::removeByUserID( $userID );
        eZUserAccountKey::removeByUserID( $userID );
        eZForgotPassword::removeByUserID( $userID );
        eZWishList::removeByUserID( $userID );
        eZGeneralDigestUserSettings::removeByUserId( $userID );
        // the account's own rows of personal data: preferences, browse history, bookmarks with their folders, API
        // keys; none of them means anything once the account is gone (GDPR: not kept)
        eZPreferences::removeByUserID( $userID );
        eZContentBrowseRecent::removeByUserID( $userID );
        eZContentBrowseBookmark::removeByUserID( $userID );
        if ( class_exists( 'expApiKey' ) )
            expApiKey::removeForUser( $userID );
        // the account's rows in the tables without a removal of their own (expUserRemovalCleanup::tables()): the last
        // visit, role and discount rule assignments, the collaboration inbox, the user notifications, the OAuth tokens
        // of the REST API and the service tokens. Removals before it left them; exp:user:purge-leftovers removes those.
        expUserRemovalCleanup::removeForUser( $userID );

        eZPersistentObject::removeObject( eZUser::definition(),
                                          array( 'contentobject_id' => $userID ) );
        return true;
    }

    /*!
     \return a list of valid and enabled users, the data returned is an array
             with ezcontentobject database data.
    */
    static function fetchContentList()
    {
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            $contentObjectStatus = (int)eZContentObject::STATUS_PUBLISHED;
            $rows = $db->aggregate( 'ezuser', [
                [ '$lookup' => [
                    'from'         => 'ezcontentobject',
                    'localField'   => 'contentobject_id',
                    'foreignField' => 'id',
                    'as'           => '_obj',
                ] ],
                [ '$unwind' => '$_obj' ],
                [ '$match'  => [ '_obj.status' => $contentObjectStatus ] ],
                [ '$lookup' => [
                    'from'         => 'ezuser_setting',
                    'localField'   => 'contentobject_id',
                    'foreignField' => 'user_id',
                    'as'           => '_setting',
                ] ],
                [ '$unwind' => '$_setting' ],
                [ '$match'  => [ '_setting.is_enabled' => 1 ] ],
                [ '$replaceRoot' => [ 'newRoot' => '$_obj' ] ],
            ] );
        }
        else
        {
            $contentObjectStatus = eZContentObject::STATUS_PUBLISHED;
            $query = "SELECT ezcontentobject.*
                      FROM ezuser, ezcontentobject, ezuser_setting
                      WHERE ezcontentobject.status = '$contentObjectStatus' AND
                            ezuser_setting.is_enabled = 1 AND
                            ezcontentobject.id = ezuser.contentobject_id AND
                            ezuser_setting.user_id = ezuser.contentobject_id";
            $rows = $db->arrayQuery( $query );
        }
        return $rows;
    }

    /*!
     \static
     \return the default hash type which is specified in UserSettings/HashType in site.ini
    */
    static function hashType()
    {
        $ini = eZINI::instance();
        $type = strtolower( $ini->variable( 'UserSettings', 'HashType' ) );

        return self::passwordHashTypeID( $type );
    }

    /*!
     \static
     \return the site name used in password hashing.
    */
    static function site()
    {
        $ini = eZINI::instance();
        return $ini->variable( 'UserSettings', 'SiteName' );
    }

    /*!
     Fetches a builtin user and returns it, this helps avoid special cases where
     user is not logged in.
    */
    static function fetchBuiltin( $id )
    {
        if ( !in_array( $id, $GLOBALS['eZUserBuiltins'] ) )
            $id = self::anonymousId();
        if ( empty( $GLOBALS["eZUserBuilitinInstance-$id"] ) )
        {
            $GLOBALS["eZUserBuilitinInstance-$id"] = eZUser::fetch( self::anonymousId() );
        }
        return $GLOBALS["eZUserBuilitinInstance-$id"];
    }

    /*!
     \return the user id.
    */
    function id()
    {
        return $this->ContentObjectID;
    }

    /*!
     \return a bitfield which decides the authenticate methods.
    */
    static function authenticationMatch()
    {
        $ini = eZINI::instance();
        $matchArray = $ini->variableArray( 'UserSettings', 'AuthenticateMatch' );
        $match = 0;
        foreach ( $matchArray as $matchItem )
        {
            switch ( $matchItem )
            {
                case "login":
                {
                    $match = ( $match | self::AUTHENTICATE_LOGIN );
                } break;
                case "email":
                {
                    $match = ( $match | self::AUTHENTICATE_EMAIL );
                } break;
            }
        }
        return $match;
    }

    /*!
     \return \c true if there can only be one instance of an email address on the site.
    */
    static function requireUniqueEmail()
    {
        $ini = eZINI::instance();
        return $ini->variable( 'UserSettings', 'RequireUniqueEmail' ) == 'true';
    }

    /**
     * Logs in the user if applied username and password is valid.
     *
     * @param string $login
     * @param string $password
     * @param bool $authenticationMatch
     * @return mixed eZUser on success, bool false on failure
     */
    public static function loginUser( $login, $password, $authenticationMatch = false )
    {
        $user = self::_loginUser( $login, $password, $authenticationMatch );

        if ( is_object( $user ) )
        {
            self::loginSucceeded( $user );
            return $user;
        }
        else
        {
            self::loginFailed( $user, $login );
            return false;
        }
    }

    /**
     * Does some house keeping work once a log in has succeeded.
     *
     * @param eZUser $user
     */
    protected static function loginSucceeded( $user )
    {
        $userID = $user->attribute( 'contentobject_id' );

        eZUser::updateLastVisit( $userID, true );
        eZUser::setCurrentlyLoggedInUser( $user, $userID );

        // Who logs in (doc/eng-us/bc/6.0/audit.md, access.session.login): the user logging in is the actor, with the new
        // session (hashed); every login handler reaches this through eZUser::loginUser()
        if ( class_exists( 'expAuditHook' ) )
        {
            $handler = static::class;
            expAuditHook::emit( 'access.session.login', function () use ( $user, $userID, $handler ) {
                return array( 'object' => expAuditHook::user( $user ),
                              'actor' => array( 'user_id' => (int)$userID, 'login' => (string)$user->attribute( 'login' ),
                                                'roles' => array_values( array_map( 'intval', (array)$user->roleIDList() ) ) ),
                              'after' => array( 'handler' => $handler === 'eZUser' ? 'standard' : $handler )
                                         + ( class_exists( 'expUserSessionTracker' ) && expUserSessionTracker::currentRowID()
                                             ? array( 'session' => (int)expUserSessionTracker::currentRowID() ) : array() ) );
            } );
        }

        // Reset number of failed login attempts
        eZUser::setFailedLoginAttempts( $userID, 0 );
    }

    /**
     * Does some house keeping work when a log in has failed.
     *
     * @param mixed $userID
     * @param string $login
     */
     protected static function loginFailed( $userID, $login )
    {
        // Increase number of failed login attempts.
        if ( $userID )
            eZUser::setFailedLoginAttempts( $userID );

        // A failed login (doc/eng-us/bc/6.0/audit.md, access.session.login.failed): never the password; a login typed for
        // no account is often a password in the wrong field, so it is only ever recorded hashed (attempted_login)
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'access.session.login.failed', function () use ( $userID, $login ) {
                $known = $userID ? eZUser::fetch( (int)$userID ) : null;
                if ( $known instanceof eZUser )
                    return array( 'object' => expAuditHook::user( $known ), 'result' => 'failed', 'reason' => 'credentials',
                                  'after' => array( 'attempts' => (int)$known->failedLoginAttempts() ) );
                return array( 'object' => array( 'type' => 'user', 'attempted_login' => (string)$login ),
                              'result' => 'failed', 'reason' => 'not_found' );
            } );
    }

    /**
     * The SQL condition that matches a sign-in name or e-mail address in ezuser without regard to letter case, on
     * every engine. MySQL and MariaDB compare without case already (the column's collation) and keep the plain
     * comparison, which uses the index on login. Every other engine (PostgreSQL, SQLite, Oracle, ...) compares
     * case-sensitively, so a member who typed his name with other capitals than he registered with could not sign
     * in after a move from MySQL; there both sides go through LOWER(), as fetchByName() and fetchByEmail() always
     * did. The database lowers both sides, so the two agree for any letters the database knows.
     *
     * The password hash is still checked against the stored login (_loginUser() passes $userRow['login']), and
     * when two accounts differ only by case, each is tried with its own hash.
     *
     * @param string $column 'login' or 'email'
     * @param string $escaped the typed value, already escaped for $db
     * @param eZDBInterface|object|null $db the database (default: eZDB::instance())
     * @return string
     * @since 6.0.15
     */
    public static function loginMatchSQL( $column, $escaped, $db = null )
    {
        $column = $column === 'email' ? 'email' : 'login';
        if ( $db === null )
            $db = eZDB::instance();
        $name = is_object( $db ) && method_exists( $db, 'databaseName' ) ? (string)$db->databaseName() : 'mysql';
        if ( $name === 'mysql' )
            return "$column='$escaped'";
        return "LOWER( $column ) = LOWER( '$escaped' )";
    }

    /**
     * The value that matches a sign-in name or e-mail address in ezuser without regard to letter case on MongoDB: the
     * whole value, every character of $login as itself (a pattern typed as a login finds nobody).
     *
     * @param string $login the typed value
     * @return MongoDB\BSON\Regex
     * @since 6.0.15
     */
    public static function loginMatchMongo( $login )
    {
        // \z and not $, which also fits before a line break at the end
        return new MongoDB\BSON\Regex( '^' . preg_quote( (string)$login ) . '\\z', 'i' );
    }

    /**
     * The accounts a login fits in a fixed order, so that the result does not depend on the order they are stored in: the
     * login spelled exactly as typed, then the e-mail address spelled so, then the others; by id among equals.
     *
     * @param array[] $users rows with contentobject_id, login and email
     * @param string $login the typed value
     * @param bool $matchEmail whether the e-mail address may be used to sign in
     * @return array[]
     * @since 6.0.15
     */
    public static function exactSpellingFirst( array $users, $login, $matchEmail )
    {
        $rank = static function ( $user ) use ( $login, $matchEmail )
        {
            if ( (string)$user['login'] === (string)$login )
                return 0;
            return $matchEmail && isset( $user['email'] ) && (string)$user['email'] === (string)$login ? 1 : 2;
        };
        usort( $users, static function ( $a, $b ) use ( $rank )
        {
            return array( $rank( $a ), (int)$a['contentobject_id'] ) <=> array( $rank( $b ), (int)$b['contentobject_id'] );
        } );
        return $users;
    }

    /**
     * The published accounts a login fits on MongoDB, the exact spelling first: read from ezuser, each with its
     * content object, so that an installation of any size answers.
     *
     * @param string $login the typed value
     * @param bool $matchLogin whether the login may be used to sign in
     * @param bool $matchEmail whether the e-mail address may
     * @param bool $withPassword only accounts with a password of their own
     * @return array[]|false false when they could not be read
     */
    private static function publishedAccountsMongo( $login, $matchLogin, $matchEmail, $withPassword )
    {
        $db = eZDB::instance();
        $contentObjectStatus = eZContentObject::STATUS_PUBLISHED;
        // without regard to letter case, as loginMatchSQL() on the SQL engines
        $anyCase = self::loginMatchMongo( $login );
        $loginConditions = [];
        if ( $matchLogin )
            $loginConditions[] = [ 'login' => $anyCase ];
        if ( $matchEmail )
            $loginConditions[] = [ 'email' => $anyCase ];
        if ( empty( $loginConditions ) )
            $loginConditions[] = [ 'login' => $anyCase ];

        $matchUser = count( $loginConditions ) === 1
            ? $loginConditions[0]
            : [ '$or' => $loginConditions ];
        if ( $withPassword )
            $matchUser['password_hash_type'] = [ '$ne' => 0 ];

        $rawRows = $db->aggregate( 'ezuser', [
            [ '$match' => $matchUser ],
            [
                '$lookup' => [
                    'from'         => 'ezcontentobject',
                    'localField'   => 'contentobject_id',
                    'foreignField' => 'id',
                    'as'           => '_obj',
                ],
            ],
            [ '$unwind' => '$_obj' ],
            [ '$match'  => [ '_obj.status' => (int) $contentObjectStatus ] ],
            [
                '$project' => [
                    '_id'                => 0,
                    'contentobject_id'   => 1,
                    'password_hash'      => 1,
                    'password_hash_type' => 1,
                    'email'              => 1,
                    'login'              => 1,
                ],
            ],
        ] );
        if ( $rawRows === false )
            return false;
        $users = [];
        foreach ( $rawRows as $doc )
        {
            $row = [];
            foreach ( $doc as $k => $v )
                $row[$k] = $v;
            $users[] = $row;
        }
        return self::exactSpellingFirst( $users, $login, $matchEmail );
    }

    /**
     * The published accounts that a login handler with a directory or a file of its own (eZLDAPUser, eZTextFileUser)
     * looks at first: a password stored here signs in without them.
     *
     * @param string $login the typed value
     * @param int $authenticationMatch eZUser::AUTHENTICATE_*
     * @return array[]|false false when the database could not be read: nobody is signed in then
     */
    protected static function localAccounts( $login, $authenticationMatch )
    {
        return eZPersistentObject::rowsOrFalse( function () use ( $login, $authenticationMatch )
        {
            $db = eZDB::instance();
            $matchLogin = (bool)( $authenticationMatch & eZUser::AUTHENTICATE_LOGIN );
            $matchEmail = (bool)( $authenticationMatch & eZUser::AUTHENTICATE_EMAIL );
            if ( $db->databaseName() === 'mongo' )
                return self::publishedAccountsMongo( $login, $matchLogin, $matchEmail, false );

            $loginEscaped = $db->escapeString( $login );
            $conditions = array();
            if ( $matchLogin || !$matchEmail )
                $conditions[] = "login='$loginEscaped'";
            if ( $matchEmail )
                $conditions[] = "email='$loginEscaped'";
            return $db->arrayQuery( 'SELECT contentobject_id, password_hash, password_hash_type, email, login
                  FROM ezuser, ezcontentobject
                  WHERE ( ' . implode( ' OR ', $conditions ) . " ) AND
                        ezcontentobject.status='" . eZContentObject::STATUS_PUBLISHED . "' AND
                        ezcontentobject.id=contentobject_id" );
        } );
    }

    /**
     * Logs in an user if applied login and password is valid.
     *
     * This method does not do any house keeping work anymore (writing audits, etc).
     * When you call this method make sure to call loginSucceeded() or loginFailed()
     * depending on the success of the login.
     *
     * @param string $login
     * @param string $password
     * @param bool $authenticationMatch
     * @return mixed eZUser object on log in success, int userID if the username
     *         exists but log in failed, or false if the username doesn't exists.
     */
    protected static function _loginUser( $login, $password, $authenticationMatch = false )
    {
        if ( $login == '' || $password == '' )
        {
            return false;
        }

        $http = eZHTTPTool::instance();
        $db = eZDB::instance();

        if ( $authenticationMatch === false )
            $authenticationMatch = eZUser::authenticationMatch();

        $login = self::trimAuthString( $login );
        $password = self::trimAuthString( $password );

        $loginEscaped = $db->databaseName() === 'mongo' ? $login : $db->escapeString( $login );
        $passwordEscaped = $db->escapeString( $password );

        $loginArray = array();
        if ( $authenticationMatch & self::AUTHENTICATE_LOGIN )
            $loginArray[] = self::loginMatchSQL( 'login', $loginEscaped, $db );
        if ( $authenticationMatch & self::AUTHENTICATE_EMAIL )
        {
            if ( eZMail::validate( $login ) )
            {
                $loginArray[] = self::loginMatchSQL( 'email', $loginEscaped, $db );
            }
        }
        if ( empty( $loginArray ) )
            $loginArray[] = self::loginMatchSQL( 'login', $loginEscaped, $db );
        $loginText = implode( ' OR ', $loginArray );

        $contentObjectStatus = eZContentObject::STATUS_PUBLISHED;

        // PASSWORD_HASH_MYSQL is handled further down as this inital SQL needs to work on MySQL 8.0 as well as PostgreSQL
        $query = "SELECT contentobject_id, password_hash, password_hash_type, email, login
            FROM   ezuser, ezcontentobject
            WHERE  ( $loginText )
            AND    password_hash_type!=0
            AND    ezcontentobject.status='$contentObjectStatus'
            AND    ezcontentobject.id=contentobject_id";

        // --- MongoDB native path -----------------------------------------
        if ( $db->databaseName() === 'mongo' )
        {
            $matchEmail = ( $authenticationMatch & self::AUTHENTICATE_EMAIL ) && eZMail::validate( $login );
            $users = self::publishedAccountsMongo( $login, (bool)( $authenticationMatch & self::AUTHENTICATE_LOGIN ), $matchEmail, true );
        }
        else
        {
        // --- SQL path (MySQL / PostgreSQL) --------------------------------
        $users = $db->arrayQuery( $query );
        } // end SQL path
        $exists = false;
        if ( $users !== false && isset( $users[0] ) )
        {
            $ini = eZINI::instance();
            foreach ( $users as $userRow )
            {
                $userID = $userRow['contentobject_id'];
                $hashType = $userRow['password_hash_type'];
                $hash = $userRow['password_hash'];
                $exists = eZUser::authenticateHash( $userRow['login'], $password, eZUser::site(),
                                                    $hashType,
                                                    $hash );

                $databaseName = $db->databaseName();
                // If hash type is MySql
                if ( $hashType == self::PASSWORD_HASH_MYSQL and $databaseName === 'mysql' )
                {
                    $queryMysqlUser = "SELECT contentobject_id, password_hash, password_hash_type, email, login
                              FROM ezuser, ezcontentobject
                              WHERE ezcontentobject.status='$contentObjectStatus' AND
                                    password_hash_type=4 AND ( $loginText ) AND password_hash=PASSWORD('$passwordEscaped') ";
                    $mysqlUsers = $db->arrayQuery( $queryMysqlUser );
                    if ( isset( $mysqlUsers[0] ) )
                        $exists = true;

                }

                 // If current user has been disabled after a few failed login attempts.
                $canLogin = eZUser::isEnabledAfterFailedLogin( $userID );

                if ( $exists )
                {
                    eZDebugSetting::writeDebug( 'kernel-user', eZUser::createHash( $userRow['login'], $password, eZUser::site(),
                                                                                   $hashType, $hash ), "check hash" );
                    eZDebugSetting::writeDebug( 'kernel-user', $hash, "stored hash" );

                    // We should store userID for warning message.
                    $GLOBALS['eZFailedLoginAttemptUserID'] = $userID;

                    $userSetting = eZUserSetting::fetch( $userID );
                    // Security fix (F-06, CWE-636/697): fail closed. A user with no
                    // ezuser_setting row must not be treated as enabled. Normal
                    // disabling keeps the row (is_enabled=0), so this only affects
                    // accounts created without a settings row (SQL/package/migration);
                    // create the row on import if such accounts must be able to log in.
                    $isEnabled = $userSetting ? (bool) $userSetting->attribute( "is_enabled" ) : false;
                    if ( $hashType != eZUser::hashType() and
                         strtolower( $ini->variable( 'UserSettings', 'UpdateHash' ) ) == 'true' )
                    {
                        $hashType = eZUser::hashType();
                        $hash = eZUser::createHash( $userRow['login'], $password, eZUser::site(),
                                                    $hashType );
                        $db->query( "UPDATE ezuser SET password_hash='$hash', password_hash_type='$hashType' WHERE contentobject_id='$userID'" );
                        // the user signs in with the hash now stored (the session's password stamp is made from
                        // it), and the cached user info must not keep the old one
                        $userRow['password_hash'] = $hash;
                        $userRow['password_hash_type'] = $hashType;
                        self::purgeUserCacheByUserId( $userID );
                    }
                    break;
                }
            }
        }
        else
        {
            // No such login: spend the time a password check would have, so
            // the response time does not tell an unknown login from a known
            // one with the wrong password.
            eZUser::createHash( (string)$login, (string)$password, eZUser::site(), eZUser::hashType() );
        }

        if ( $exists and $isEnabled and $canLogin )
        {
            return new eZUser( $userRow );
        }
        else
        {
            // No password fitted: on MongoDB the failed attempt counts for the account spelled as typed (the first in the
            // order), not for the last one tried, so that wrong passwords for one login lock that login
            if ( !$exists && isset( $userID ) && $db->databaseName() === 'mongo' )
                $userID = $users[0]['contentobject_id'];
            return isset( $userID ) ? $userID : false;
        }
    }

    /*!
     \static
     Checks if IP address of current user is in \a $ipList.
    */
    static function isUserIPInList( $ipList )
    {
        $ipAddress = eZSys::clientIP();
        if ( $ipAddress )
        {
            $result = false;
            foreach( $ipList as $itemToMatch )
            {
                if ( preg_match("/^(([0-9]+)\.([0-9]+)\.([0-9]+)\.([0-9]+))(\/([0-9]+)$|$)/", $itemToMatch, $matches ) )
                {
                    if ( $matches[6] )
                    {
                        if ( eZDebug::isIPInNet( $ipAddress, $matches[1], $matches[7] ) )
                        {
                            $result = true;
                            break;
                        }
                    }
                    else
                    {
                        if ( $matches[1] == $ipAddress )
                        {
                            $result = true;
                            break;
                        }
                    }
                }
            }
        }
        else
        {
            $result = (
                in_array( 'commandline', $ipList ) &&
                ( php_sapi_name() == 'cli' )
            );
        }
        return $result;
    }

    /*!
     \static
      Returns true if current user is trusted user.
    */
    static function isTrusted()
    {
        $ini = eZINI::instance();

        // Check if current user is trusted user.
        $trustedIPs = $ini->hasVariable( 'UserSettings', 'TrustedIPList' ) ? $ini->variable( 'UserSettings', 'TrustedIPList' ) : array();

        // Check if IP address of current user is in $trustedIPs array.
        $trustedUser = eZUser::isUserIPInList( $trustedIPs );
        if ( $trustedUser )
            return true;

        return false;
    }

    /*!
     \static
     Returns max number of failed login attempts.
    */
    static function maxNumberOfFailedLogin()
    {
        $ini = eZINI::instance();

        $maxNumberOfFailedLogin = $ini->hasVariable( 'UserSettings', 'MaxNumberOfFailedLogin' ) ? $ini->variable( 'UserSettings', 'MaxNumberOfFailedLogin' ) : '0';
        return $maxNumberOfFailedLogin;
    }

    /*
     \static
     Returns true if the user can login
     If user has number of failed login attempts more than eZUser::maxNumberOfFailedLogin()
     and user is not trusted
     the user will not be allowed to login.
    */
    static function isEnabledAfterFailedLogin( $userID, $ignoreTrusted = false )
    {
        if ( !is_numeric( $userID ) )
            return true;

        $userObject = eZUser::fetch( $userID );
        if ( !$userObject )
            return true;

        $trustedUser = eZUser::isTrusted();
        // If user is trusted we should stop processing
        if ( $trustedUser and !$ignoreTrusted )
            return true;

        $maxNumberOfFailedLogin = eZUser::maxNumberOfFailedLogin();

        if ( $maxNumberOfFailedLogin == '0' )
            return true;

        $failedLoginAttempts = $userObject->failedLoginAttempts();
        if ( $failedLoginAttempts > $maxNumberOfFailedLogin )
            return false;

        return true;
    }

    /**
     * The locations of the first object that $condition names and that has one: the user group a login handler places
     * an account in. The object is read first and its locations then, without a join, so that a MongoDB installation
     * of any size answers.
     *
     * @param string $condition on the columns of ezcontentobject, escaped
     * @param int|false $classID only objects of this class
     * @return array|false rows with node_id, empty when there is none; false when the database could not be read
     */
    protected static function groupLocations( $condition, $classID = false )
    {
        $db = eZDB::instance();
        if ( $classID !== false )
            $condition .= ' AND contentclass_id=' . (int) $classID;
        $objects = eZPersistentObject::rowsOrFalse( function () use ( $db, $condition )
        {
            return $db->arrayQuery( "SELECT id FROM ezcontentobject WHERE $condition ORDER BY id" );
        } );
        if ( $objects === false )
            return false;
        foreach ( array_chunk( array_map( 'intval', array_column( $objects, 'id' ) ), 500 ) as $ids )
        {
            $rows = eZPersistentObject::rowsOrFalse( function () use ( $db, $ids )
            {
                return $db->arrayQuery( 'SELECT node_id, contentobject_id FROM ezcontentobject_tree WHERE '
                                        . $db->generateSQLINStatement( $ids, 'contentobject_id', false, true, 'int' )
                                        . ' ORDER BY contentobject_id, node_id' );
            } );
            if ( $rows === false )
                return false;
            if ( $rows )
                return $rows;
        }
        return array();
    }

    /**
     * Whether an account may be signed in by a login handler that verifies the password elsewhere (a directory,
     * a text file): the same conditions the standard handler applies. The content object is published, the
     * settings row exists and is enabled, and the account is not locked by failed sign-ins.
     *
     * @param int $userID
     * @return bool
     */
    protected static function accountCanSignIn( $userID )
    {
        // Read past the in-process object cache: handlers ask right after a publish
        $object = eZContentObject::fetch( (int)$userID, false );
        if ( !is_array( $object ) || (int)$object['status'] !== eZContentObject::STATUS_PUBLISHED )
            return false;

        // A missing settings row is "not enabled", as in the standard handler
        $userSetting = eZUserSetting::fetch( $userID );
        if ( !$userSetting || !$userSetting->attribute( 'is_enabled' ) )
            return false;

        return (bool)eZUser::isEnabledAfterFailedLogin( $userID );
    }

    /**
     * Makes sure the $user is set as the currently logged in user by
     * updating the session and setting the necessary global variables.
     *
     * All login handlers should use this function to ensure that the process
     * is executed properly.
     *
     * @access private
     *
     * @param eZUser $user User
     * @param int $userID User ID
     * @param int $flags Optional flag that can be set to:
     *        eZUser::NO_SESSION_REGENERATE to avoid session to be regenerated
     */
    static function setCurrentlyLoggedInUser( $user, $userID, $flags = 0 )
    {
        $GLOBALS["eZUserGlobalInstance_$userID"] = $user;
        // Set/overwrite the global user, this will be accessed from
        // instance() when there is no ID passed to the function.
        $GLOBALS["eZUserGlobalInstance_"] = $user;
        eZSession::setUserID( $userID );

        if ( !( $flags & self::NO_SESSION_REGENERATE) )
            eZSession::regenerate();

        eZSession::set( 'eZUserLoggedInID', $userID );
        // When the user signed in, for OpenID Connect (the auth_time claim, prompt=login and max_age at oauth/authorize,
        // expOpenIDConnect::AUTH_TIME_SESSION_VARIABLE); a temporary switch does not touch it
        if ( !( $flags & self::NO_SESSION_REGENERATE ) )
            eZSession::set( 'expAuthTime', time() );
        // A sign-in remembers which password it was made with (expPasswordPolicy::stampSession()); a temporary
        // switch does not touch it
        if ( !( $flags & self::NO_SESSION_REGENERATE ) && class_exists( 'expPasswordPolicy' ) )
            expPasswordPolicy::stampSession( $user );
        // A sign-in is a session of the user's own (expUserSessionTracker: user/sessions, "Your devices"); a temporary
        // switch is not
        if ( !( $flags & self::NO_SESSION_REGENERATE ) && class_exists( 'expUserSessionTracker' ) )
            expUserSessionTracker::signedIn( $user );
        self::cleanup();
        // A sign-in regenerates the session; a temporary switch (preview caches) does not.
        if ( !( $flags & self::NO_SESSION_REGENERATE ) && class_exists( 'ezpHttpCacheListener' ) )
            ezpHttpCacheListener::noteLogin( $user );
    }

    /*!
     \virtual
     Used by login handler to clean up session variables
    */
    function sessionCleanup()
    {
    }

    /**
     * Cleanup user related session values, for use by login / logout code
     *
     * @internal
     */
    static function cleanup()
    {
        $http = eZHTTPTool::instance();

        $http->removeSessionVariable( 'CanInstantiateClassList' );
        $http->removeSessionVariable( 'ClassesCachedForUser' );

        // Note: This must be done more generic with an internal
        //       callback system.
        eZPreferences::sessionCleanup();
    }

    /*!
     \return logs in the current user object
    */
    function loginCurrent()
    {
        self::setCurrentlyLoggedInUser( $this, $this->ContentObjectID );
    }

    /*!
     \static
     Logs out the current user
    */
    static function logoutCurrent()
    {
        $http = eZHTTPTool::instance();
        $contentObjectID = $http->sessionVariable( 'eZUserLoggedInID' );

        // Recorded while the user is still the current one, with the session that ends
        // The audit asks currentUser() who acts; for a disabled user that logged out again and recorded again,
        // until memory ran out. While it records, currentUser() answers with the user being logged out.
        if ( class_exists( 'expAudit' ) && $contentObjectID && $contentObjectID != self::anonymousId() && !self::$recordingLogout )
        {
            self::$recordingLogout = true;
            try
            {
                $sessionRow = class_exists( 'expUserSessionTracker' ) ? expUserSessionTracker::currentRowID() : null;
                expAudit::event( 'access.session.logout', array( 'object' => array( 'type' => 'user', 'id' => (int)$contentObjectID ) )
                                                          + ( $sessionRow ? array( 'after' => array( 'session' => (int)$sessionRow ) ) : array() ) );
            }
            finally
            {
                self::$recordingLogout = false;
            }
        }

        $id = false;
        $GLOBALS["eZUserGlobalInstance_$id"] = false;

        // reset session data
        $newUserID = self::anonymousId();
        eZSession::setUserID( $newUserID );
        $http->setSessionVariable( 'eZUserLoggedInID', $newUserID );
        // the session's row ends as signed out (expUserSessionTracker), unless it was ended already (revoked)
        if ( class_exists( 'expUserSessionTracker' ) )
            expUserSessionTracker::signedOut();
        // the password stamp of the sign-in that ends (expPasswordPolicy::stampSession())
        if ( eZSession::hasStarted() )
            eZSession::unsetkey( 'eZUserPasswordStamp', false );
        // the sign-in time of the sign-in that ends (OpenID Connect auth_time)
        if ( eZSession::hasStarted() )
            eZSession::unsetkey( 'expAuthTime', false );
        // the interface choices of the sign-in that ends (expUISwitch::SESSION_VARIABLE)
        if ( eZSession::hasStarted() )
            eZSession::unsetkey( 'expUISwitch', false );

        // Clear current basket if necessary
        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {
                eZBasket::cleanupCurrentBasket();
            }
            catch ( Throwable $e )
            {
                // nothing of a transaction that failed half way is committed by a later commit()
                if ( $db->transactionCounter() > 0 )
                    $db->rollback();
                throw $e;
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

        if ( $contentObjectID )
        {
            //set last visit to minus
            self::updateLastVisitByLogout( $contentObjectID );
            //clean up sessions
            self::cleanup();
        }

        // The session ends: its data, its id and its cookie (with the parameters it was set with) are gone, and the
        // id the browser sent no longer signs anyone in. A new id only would have kept the session's data.
        eZSession::remove();

        // The browser forgets what it kept of the signed-in visit, and the is_logged_in cookie of HTTP caches ends
        // with the session (logoutResponseHeaders())
        self::endBrowserState();

        // set the property used to prevent SSO from running again
        self::$userHasLoggedOut = true;
    }

    /**
     * The headers of the response that ends a sign-in (pure): the browser drops what it keeps of this site
     * (Clear-Site-Data: "cache"), so no page it stored while signed in is shown again after the logout (a front
     * cache answers the browser's If-Modified-Since for it with 304 from its anonymous copy), and the response itself
     * is never stored.
     *
     * @return array name => value
     */
    public static function logoutResponseHeaders()
    {
        return array( 'Clear-Site-Data' => '"cache"',
                      'Cache-Control' => 'private, no-store' );
    }

    /**
     * Sends logoutResponseHeaders() and removes the is_logged_in cookie (with the path and domain it was set with,
     * eZSession::siteCookieOptions()): the redirect that follows a logout never reaches the code that removes it
     * for other pages. Nothing happens once the headers have gone out.
     */
    protected static function endBrowserState()
    {
        if ( headers_sent() )
            return;
        foreach ( self::logoutResponseHeaders() as $name => $value )
            header( $name . ': ' . $value, true );
        header_remove( 'Last-Modified' );
        header_remove( 'ETag' );
        if ( isset( $_COOKIE['is_logged_in'] ) )
        {
            setcookie( 'is_logged_in', '', array( 'expires' => 1 ) + eZSession::siteCookieOptions() );
            unset( $_COOKIE['is_logged_in'] );
        }
    }

    /**
     * Update LastVisit When a user logout. Logout will set current_visit_timestamp to -current_visit_timestamp.
     * If the user relogin, the last_visit_timestamp will get ABS(current_visit_timestamp).
     * @static
     * @param $userID
     * @since 5.1
     * @see eZUser::updateLastVisit
     */
    static function updateLastVisitByLogout( $userID )
    {
        $userID = (int)$userID;
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            // Fetch, negate PHP-side, write back
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match' => [ 'user_id' => $userID ] ],
                [ '$limit' => 1 ],
                [ '$project' => [ '_id' => 0, 'current_visit_timestamp' => 1 ] ],
            ] );
            if ( !empty( $rows ) )
            {
                $negated = -(int)abs( (int)$rows[0]['current_visit_timestamp'] );
                $db->mongoUpdateOne( 'ezuservisit',
                    [ 'user_id' => $userID ],
                    [ '$set' => [ 'current_visit_timestamp' => $negated ] ] );
            }
        }
        else
        {
            $db->query( "UPDATE ezuservisit SET current_visit_timestamp=-ABS(current_visit_timestamp) WHERE user_id=$userID" );
        }
    }

    /**
     * Returns a shared instance of the eZUser class pr $id value.
     * If user can not be fetched, then anonymous user is returned and
     * a warning trown, if anonymous user can not be fetched, then NoUser
     * is returned and another warning is thrown.
     *
     * @param int|false $id On false: Gets current user id from session
     *        or from {@link eZUser::anonymousId()} if not set.
     * @return eZUser
     */
    static function instance( $id = false )
    {
        if ( !empty( $GLOBALS["eZUserGlobalInstance_$id"] ) )
        {
            return $GLOBALS["eZUserGlobalInstance_$id"];
        }

        $userId = $id;
        $currentUser = null;
        $http = eZHTTPTool::instance();
        $anonymousUserID = self::anonymousId();
        $sessionHasStarted = eZSession::hasStarted();
        // If not specified get the current user
        if ( $userId === false )
        {
            if ( $sessionHasStarted )
            {
                $userId = $http->sessionVariable( 'eZUserLoggedInID' );
                if ( !is_numeric( $userId ) )
                {
                    $userId = $anonymousUserID;
                    eZSession::setUserID( $userId );
                    $http->setSessionVariable( 'eZUserLoggedInID', $userId );
                }
            }
            else
            {
                $userId = $anonymousUserID;
                eZSession::setUserID( $userId );
            }
        }

        // Check user cache (this effectivly fetches user from cache)
        // user not found if !isset( isset( $userCache['info'][$userId] ) )
        $userCache = self::getUserCacheByUserId( $userId );
        if ( isset( $userCache['info'][$userId] ) )
        {
            $userArray = $userCache['info'][$userId];
            if ( is_numeric( $userArray['contentobject_id'] ) )
            {
                $currentUser = new eZUser( $userArray );
                $currentUser->setUserCache( $userCache );
            }
        }

        $ini = eZINI::instance();
        // Check if:
        // - the user has not logged out,
        // - the user is not logged in,
        // - and if a automatic single sign on plugin is enabled.
        if ( !self::$userHasLoggedOut && is_object( $currentUser ) && !$currentUser->isRegistered() )
        {
            $ssoHandlerArray = $ini->variable( 'UserSettings', 'SingleSignOnHandlerArray' );
            if ( !empty( $ssoHandlerArray ) )
            {
                $ssoUser = false;
                foreach ( $ssoHandlerArray as $ssoHandler )
                {
                    $className = 'eZ' . $ssoHandler . 'SSOHandler';
                    if( class_exists( $className ) )
                    {
                        $impl = new $className();
                        $ssoUser = $impl->handleSSOLogin();
                        // If a user was found via SSO, then use it
                        if ( $ssoUser !== false )
                        {
                            $currentUser = $ssoUser;
                            $userId = $currentUser->attribute( 'contentobject_id' );

                            $userInfo = array();
                            $userInfo[$userId] = array(
                                'contentobject_id' => $userId,
                                'login' => $currentUser->attribute( 'login' ),
                                'email' => $currentUser->attribute( 'email' ),
                                'password_hash' => $currentUser->attribute( 'password_hash' ),
                                'password_hash_type' => $currentUser->attribute( 'password_hash_type' )
                            );
                            eZSession::setUserID( $userId );
                            $http->setSessionVariable( 'eZUserLoggedInID', $userId );

                            eZUser::updateLastVisit( $userId );
                            eZUser::setCurrentlyLoggedInUser( $currentUser, $userId );
                            eZHTTPTool::redirect( eZSys::wwwDir() . eZSys::indexFile( false ) . eZSys::requestURI() . eZSys::queryString(), array(), 302 );
                            eZExecution::cleanExit();
                        }
                    }
                    else
                    {
                        eZDebug::writeError( "Undefined ssoHandler class: $className", __METHOD__ );
                    }
                }
            }
        }

        if ( $userId <> $anonymousUserID )
        {
            $sessionInactivityTimeout = $ini->variable( 'Session', 'ActivityTimeout' );
            if ( !isset( $GLOBALS['eZSessionIdleTime'] ) )
            {
                eZUser::updateLastVisit( $userId );
            }
            else
            {
                $sessionIdle = $GLOBALS['eZSessionIdleTime'];
                if ( $sessionIdle > $sessionInactivityTimeout )
                {
                    eZUser::updateLastVisit( $userId );
                }
            }
        }
        // echo "<hr><Hr>";
        //var_dump($currentUser );
        if ( !$currentUser )
        {
            $currentUser = eZUser::fetch( self::anonymousId() );
            eZDebug::writeWarning( 'User not found, returning anonymous' );
        }

        if ( !$currentUser )
        {
            $currentUser = new eZUser( array( 'id' => -1, 'login' => 'NoUser' ) );
            eZDebug::writeWarning( 'Anonymous user not found, returning NoUser' );
        }

        $GLOBALS["eZUserGlobalInstance_$id"] = $currentUser;
        return $currentUser;
    }

    /**
     * Get User cache from cache file
     *
     * @since 4.4
     * @return array( 'info' => array, 'groups' => array, 'roles' => array, 'role_limitations' => array, 'access_array' => array, 'personal_limitations' => array)
     */
    public function getUserCache()
    {
        if ( $this->UserCache === null )
        {
            $this->setUserCache( self::getUserCacheByUserId( $this->ContentObjectID ) );
        }
        return $this->UserCache;
    }

    /**
     * Delete User cache from locale var and cache file for current user.
     *
     * @since 4.4
     */
    public function purgeUserCache()
    {
        $this->UserCache = null;
        self::purgeUserCacheByUserId( $this->ContentObjectID );
    }

    /**
     * Set User cache from cache file
     * Needs to be in excact same format as {@link eZUser::getUserCache()}!
     *
     * @since 4.4
     * @param array $userCache
     */
    public function setUserCache( array $userCache )
    {
        $this->UserCache = $userCache;
    }

    /**
     * Delete User cache from cache file for Anonymous user(usefull for sessionless users)
     *
     * @since 4.4
     * @see eZUser::purgeUserCacheByUserId()
     */
    static public function purgeUserCacheByAnonymousId()
    {
        self::purgeUserCacheByUserId( self::anonymousId() );
    }

    /**
     * Delete User cache pr user
     *
     * @since 4.4
     * @param int $userId
     */
    static public function purgeUserCacheByUserId( $userId )
    {
        unset( self::$accessUsers[(int)$userId] );
        if ( eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ) === 'true' )
        {
            $cacheFilePath = eZUser::getCacheDir( $userId ). "/user-data-{$userId}.cache.php" ;
            // The file is read with include: OPcache would keep the compiled old copy for every worker of this
            // server until it revalidates (opcache.revalidate_freq), with the old roles and password hash.
            // Invalidated before the delete, while the path still resolves.
            if ( function_exists( 'opcache_invalidate' ) && is_file( $cacheFilePath ) )
                @opcache_invalidate( $cacheFilePath, true );
            eZClusterFileHandler::instance()->fileDelete( $cacheFilePath );
        }
        // The role-aware HTTP cache keeps the user's permission context too.
        if ( class_exists( 'ezpHttpCacheListener' ) )
            ezpHttpCacheListener::forgetUser( $userId );
    }

    /**
     * To be called when a user has got, lost or changed a group: the rights of the user are read again. A policy limited
     * to Group also compares the groups of the owner of a content, so the content cache of everyone is cleared when such
     * a policy exists.
     *
     * @param int $userID
     */
    static public function groupsChanged( $userID )
    {
        self::purgeUserCacheByUserId( $userID );
        if ( eZPersistentObject::count( eZPolicyLimitation::definition(), array( 'identifier' => 'Group' ) ) > 0 )
            eZContentCacheManager::clearAllContentCache();
    }

    /**
     * Get User cache from cache file for Anonymous user(usefull for sessionless users)
     *
     * @since 4.4
     * @see eZUser::getUserCacheByUserId()
     * @return array
     */
    static public function getUserCacheByAnonymousId()
    {
        return self::getUserCacheByUserId( self::anonymousId() );
    }

    /**
     * Get User cache from cache file (usefull for sessionless users)
     *
     * @since 4.4
     * @see eZUser::getUserCache()
     * @param int $userId
     * @return array
     */
    static protected function getUserCacheByUserId( $userId )
    {
        $userCache = null;

        if ( eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ) === 'true' )
        {
            $cacheFilePath = eZUser::getCacheDir( $userId ) . "/user-data-{$userId}.cache.php";
            $cacheFile = eZClusterFileHandler::instance( $cacheFilePath );
            $userCache = $cacheFile->processCache( array( 'eZUser', 'retrieveUserCacheFromFile' ),
                                                   array( 'eZUser', 'generateUserCacheForFile' ),
                                                   null,
                                                   self::userInfoExpiry(),
                                                   $userId );
        }

        if ( $userCache === null || $userCache instanceof eZClusterFileFailure )
        {
            $userCache = self::generateUserCacheContent( $userId );
        }

        return $userCache;
    }

    /**
     * Callback which fetches user cache from local file.
     *
     * @internal
     * @since 4.4
     * @see eZUser::getUserCacheByUserId()
     */
    static function retrieveUserCacheFromFile( $filePath, $mtime, $userId )
    {
        // OPcache may still hold the compiled copy of an earlier file under this name: until opcache.revalidate_freq has
        // passed, and for good with opcache.validate_timestamps=0. The mark at the start of the file tells them apart.
        $mark = self::userCacheFileMark( $filePath );
        $userCache = include( $filePath );
        if ( is_array( $userCache ) && ( $userCache['mark'] ?? null ) !== $mark && function_exists( 'opcache_invalidate' ) )
        {
            // refused outside the folder in opcache.restrict_api: the file is read past OPcache then
            $userCache = @opcache_invalidate( $filePath, true )
                       ? include( $filePath )
                       : eval( '?>' . file_get_contents( $filePath ) );
        }
        if ( is_array( $userCache ) && ( $mark === null || ( $userCache['mark'] ?? null ) !== $mark ) )
        {
            // written by an earlier version, or replaced while it was read
            return new eZClusterFileFailure( 1, 'Cache file ' . $filePath . ' is not the current one, forcing generation.' );
        }

        // The time of a file cannot tell whether it was written before or after a clearing in the same second
        $handler = eZExpiryHandler::instance();
        $cleared = $handler->hasTimestamp( 'user-info-cache-sequence' ) ? (int)$handler->timestamp( 'user-info-cache-sequence' ) : 0;
        if ( is_array( $userCache ) && (int)( $userCache['sequence'] ?? 0 ) < $cleared )
        {
            return new eZClusterFileFailure( 1, 'Cache file ' . $filePath . ' is older than the last clearing, forcing generation.' );
        }

        // check that the returned array is not corrupted
        if ( is_array( $userCache )
          && isset( $userCache['info'] )
          && isset( $userCache['info'][$userId] )
          && is_numeric( $userCache['info'][$userId]['contentobject_id'] )
          && isset( $userCache['groups'] )
          && isset( $userCache['roles'] )
          && isset( $userCache['role_limitations'] )
          && isset( $userCache['access_array'] )
          && isset( $userCache['discount_rules'] ) )
        {
            // A file from before an upgrade has no personal limitations: it is built again
            if ( !isset( $userCache['personal_limitations'] ) )
                return new eZClusterFileFailure( 1, 'Cache file ' . $filePath . ' has no personal limitations.' );
            return $userCache;
        }

        eZDebug::writeError( 'Cache file ' . $filePath . ' is corrupted, forcing generation.', __METHOD__ );
        return new eZClusterFileFailure( 1, 'Cache file ' . $filePath . ' is corrupted, forcing generation.' );
    }

    /**
     * The mark generateUserCacheForFile() has put at the start of a user cache file, read from the file itself.
     *
     * @param string $filePath
     * @return string|null null without a mark
     */
    private static function userCacheFileMark( $filePath )
    {
        $start = @file_get_contents( $filePath, false, null, 0, 100 );
        return is_string( $start ) && preg_match( "/'mark' => '([0-9a-f]+)'/", $start, $matches ) ? $matches[1] : null;
    }

    /**
     * Generate cache content or fallback to an empty array (for BC)
     *
     * @since 5.3
     * @param int $userId
     * @return array
     */
    private static function generateUserCacheContent( $userId )
    {
        $cacheData = self::generateUserCacheData( $userId );

        if ( $cacheData === null )
        {
            $cacheData = array( 'info' => array(),
                                'groups' => array(),
                                'roles' => array(),
                                'role_limitations' => array(),
                                'access_array' => array(),
                                'personal_limitations' => array(),
                                'discount_rules' => array() );
        }

        return $cacheData;
    }

    /**
     * Generate cache content
     *
     * @since 5.3
     * @param int $userId
     * @return array|null
     */
    private static function generateUserCacheData( $userId )
    {
        $user = eZUser::fetch( $userId );
        if ( !$user instanceof eZUser )
        {
            return null;
        }
        //var_dump( $user->attribute( 'contentobject_id' ) ); die('finish-him');
    // var_dump( $user->attribute( 'contentobject_id' ) ); die('finish-him');
        // user info (session: eZUserInfoCache)
        $data['info'][$userId] = array( 'contentobject_id'   => $user->attribute( 'contentobject_id' ),
                                        'login'              => $user->attribute( 'login' ),
                                        'email'              => $user->attribute( 'email' ),
                                        'is_enabled'         => $user->isEnabled( false ),
                                        'password_hash'      => $user->attribute( 'password_hash' ),
                                        'password_hash_type' => $user->attribute( 'password_hash_type' ) );

        // function groups relies on caching. The function generateUserCacheData relies on function groups.
        // To avoid an infinitive loop, the code is disabling caching in function generateUserCacheData.
        // At the end of this method flag is set to previous value again
        $previousCachingState = $user->setCachingEnabled( false );
        // user groups list (session: eZUserGroupsCache)
        $groups = $user->groups();
        $data['groups'] = $groups;

        // role list (session: eZRoleIDList)
        $groups[] = $userId;
        $data['roles'] = eZRole::fetchIDListByUser( $groups );

        // role limitation list (session: eZRoleLimitationValueList)
        $data['role_limitations'] = [];
        $limitList = $user->limitList();
        foreach ( $limitList as $limit )
        {
            $data['role_limitations'][] = $limit['limit_value'];
        }

        // access array (session: AccessArray)
        $data['access_array'] = $user->generateAccessArray();

        // what limitValueList() adds for this user
        $data['personal_limitations'] = $user->personalLimitValues( $data['access_array'] );

        // discount rules (session: eZUserDiscountRules<userId>)
        $data['discount_rules'] = eZUserDiscountRule::generateIDListByUserID( $userId );

        $user->setCachingEnabled( $previousCachingState );

        return $data;
    }

    /**
     * Callback which generates user cache for user, returns null on invalid user
     *
     * @internal
     * @since 4.4
     * @see eZUser::getUserCacheByUserId()
     */
    static function generateUserCacheForFile( $filePath, $userId )
    {
        $failuresBefore = eZRole::$accessReadFailures;
        $before = eZExpiryHandler::currentValues( array( 'user-info-cache', 'user-info-cache-sequence' ) );
        $cacheData = self::generateUserCacheData( $userId );

        if ( $cacheData !== null )
        {
            // A read of the roles, policies, limitations or values failed: the access array denies what it could not
            // read, and is used for this request only, never stored, so the next request builds it again.
            // The same holds when the rights changed or their cache was cleared meanwhile: the data may predate it.
            // The mark comes first: retrieveUserCacheFromFile() reads it from the start of the file.
            $cacheData = array( 'content'  => array( 'mark' => bin2hex( random_bytes( 8 ) ),
                                                      'sequence' => (int)$before['user-info-cache-sequence'] ) + $cacheData,
                                'scope'    => 'user-info-cache',
                                'datatype' => 'php',
                                'store'    => eZRole::$accessReadFailures === $failuresBefore
                                          && !eZExpiryHandler::changedSince( $before ) );
        }

        return $cacheData;
    }

    /*!
       Updates the user's last visit timestamp
       Optionally updates user login count by setting $updateLoginCount to true
    */
    static function updateLastVisit( $userID, $updateLoginCount = false )
    {
        if ( isset( $GLOBALS['eZUserUpdatedLastVisit'] ) )
            return;
        $db = eZDB::instance();
        $userID = (int) $userID;
        $time = time();

        if ( $db->databaseName() === 'mongo' )
        {
            $existing = $db->aggregate( 'ezuservisit', [
                [ '$match' => [ 'user_id' => $userID ] ],
                [ '$limit' => 1 ],
                [ '$project' => [ '_id' => 0, 'current_visit_timestamp' => 1 ] ],
            ] );
            if ( !empty( $existing ) )
            {
                $lastTs = (int)abs( (int)$existing[0]['current_visit_timestamp'] );
                $update = [ '$set' => [ 'last_visit_timestamp' => $lastTs, 'current_visit_timestamp' => $time ] ];
                if ( $updateLoginCount )
                    $update['$inc'] = [ 'login_count' => 1 ];
                $db->mongoUpdateOne( 'ezuservisit', [ 'user_id' => $userID ], $update );
            }
            else
            {
                $db->insert( 'ezuservisit', [
                    'current_visit_timestamp' => $time,
                    'last_visit_timestamp'    => $time,
                    'user_id'                 => $userID,
                    'login_count'             => $updateLoginCount ? 1 : 0,
                ] );
            }
        }
        else
        {
            // The visit stamp alone is left out while another write holds the database (SQLite: one writer at a
            // time), so a page view does not wait for a publish; the next request writes it. A sign-in, which
            // counts the login, waits as every other write does.
            $userVisitArray = $db->arrayQuery( "SELECT 1 FROM ezuservisit WHERE user_id=$userID" );
            if ( isset( $userVisitArray[0] ) )
            {
                $loginCountSQL = $updateLoginCount ? ', login_count=login_count+1' : '';
                $sql = "UPDATE ezuservisit SET last_visit_timestamp=ABS(current_visit_timestamp), current_visit_timestamp=$time$loginCountSQL WHERE user_id=$userID";
            }
            else
            {
                $intialLoginCount = $updateLoginCount ? 1 : 0;
                $sql = "INSERT INTO ezuservisit ( current_visit_timestamp, last_visit_timestamp, user_id, login_count ) VALUES ( $time, $time, $userID, $intialLoginCount )";
            }
            if ( $updateLoginCount )
                $db->query( $sql );
            else
                $db->queryUnlessBusy( $sql );
        }
        $GLOBALS['eZUserUpdatedLastVisit'] = true;
    }

    /*!
      Returns the last visit timestamp to the current user.
    */
    function lastVisit()
    {
        $db = eZDB::instance();
        $uid = (int)$this->ContentObjectID;

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match'   => [ 'user_id' => $uid ] ],
                [ '$limit'   => 1 ],
                [ '$project' => [ '_id' => 0, 'last_visit_timestamp' => 1 ] ],
            ] );
            $userVisitArray = $rows;
        }
        else
        {
            $userVisitArray = $db->arrayQuery( "SELECT last_visit_timestamp FROM ezuservisit WHERE user_id=$this->ContentObjectID" );
        }

        if ( isset( $userVisitArray[0] ) )
        {
            return $userVisitArray[0]['last_visit_timestamp'];
        }
        else
        {
            return time();
        }
    }

    /**
     * Returns the login count for the current user.
     *
     * @since Version 4.1
     * @return int Login count for current user.
     */
    function loginCount()
    {
        $db = eZDB::instance();
        $uid = (int)$this->ContentObjectID;

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match'   => [ 'user_id' => $uid ] ],
                [ '$limit'   => 1 ],
                [ '$project' => [ '_id' => 0, 'login_count' => 1 ] ],
            ] );
            $userVisitArray = $rows;
        }
        else
        {
            $userVisitArray = $db->arrayQuery( "SELECT login_count FROM ezuservisit WHERE user_id=$this->ContentObjectID" );
        }

        if ( isset( $userVisitArray[0] ) )
        {
            return $userVisitArray[0]['login_count'];
        }
        else
        {
            return 0;
        }
    }

    /*!
       If \a $value is false will increase the user's number of failed login attempts
       otherwise failed_login_attempts will be updated by $value.
       \a $setByForce if true checking for trusting or max number of failed login attempts will be ignored.
    */
    static function setFailedLoginAttempts( $userID, $value = false, $setByForce = false )
    {
        $trustedUser = eZUser::isTrusted();
        // If user is trusted we should stop processing
        if ( $trustedUser and !$setByForce )
            return true;

        $maxNumberOfFailedLogin = eZUser::maxNumberOfFailedLogin();

        if ( $maxNumberOfFailedLogin == '0' and !$setByForce )
            return true;

        $userID = (int) $userID;
        $userObject = eZUser::fetch( $userID );
        if ( !$userObject )
            return true;

        $isEnabled = $userObject->isEnabled();
        // If current user is disabled we should not continue
        if ( !$isEnabled and !$setByForce )
            return true;

        $db = eZDB::instance();
        $db->begin();
        try
        {
            try
            {

                if ( $db->databaseName() === 'mongo' )
                {
                    $existing = $db->aggregate( 'ezuservisit', [
                        [ '$match' => [ 'user_id' => $userID ] ],
                        [ '$limit' => 1 ],
                    ] );
                    if ( !empty( $existing ) )
                    {
                        $failedLoginAttempts = $value === false
                            ? ( (int)( $existing[0]['failed_login_attempts'] ?? 0 ) + 1 )
                            : (int)$value;
                        $db->mongoUpdateOne( 'ezuservisit',
                            [ 'user_id' => $userID ],
                            [ '$set' => [ 'failed_login_attempts' => $failedLoginAttempts ] ] );
                    }
                    else
                    {
                        $failedLoginAttempts = $value === false ? 1 : (int)$value;
                        $db->insert( 'ezuservisit', [
                            'user_id'               => $userID,
                            'failed_login_attempts' => $failedLoginAttempts,
                        ] );
                    }
                }
                else
                {
                    $userVisitArray = $db->arrayQuery( "SELECT 1 FROM ezuservisit WHERE user_id=$userID" );
                    if ( isset( $userVisitArray[0] ) )
                    {
                        if ( $value === false )
                        {
                            $failedLoginAttempts = $userObject->failedLoginAttempts();
                            $failedLoginAttempts += 1;
                        }
                        else
                            $failedLoginAttempts = (int) $value;

                        $db->query( "UPDATE ezuservisit SET failed_login_attempts=$failedLoginAttempts WHERE user_id=$userID" );
                    }
                    else
                    {
                        if ( $value === false )
                        {
                            $failedLoginAttempts = 1;
                        }
                        else
                            $failedLoginAttempts = (int) $value;

                        $db->query( "INSERT INTO ezuservisit ( failed_login_attempts, user_id ) VALUES ( $failedLoginAttempts, $userID )" );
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
        }
        catch ( Throwable $e )
        {
            // nothing of a transaction that failed half way is committed by a later commit()
            if ( $db->transactionCounter() > 0 )
                $db->rollback();
            throw $e;
        }
        $db->commit();

        // Audit (doc/eng-us/bc/6.0/audit.md): the account locked by failed logins (access.user.lock, once, when the
        // count reaches [UserSettings] MaxNumberOfFailedLogin), unlocked by an administrator (access.user.unlock)
        if ( class_exists( 'expAuditHook' ) )
        {
            if ( $value === false && (int)$maxNumberOfFailedLogin > 0 && $failedLoginAttempts == (int)$maxNumberOfFailedLogin )
                expAuditHook::emit( 'access.user.lock', array( 'object' => expAuditHook::user( $userObject ),
                    'before' => array( 'attempts' => $failedLoginAttempts - 1 ),
                    'after' => array( 'attempts' => $failedLoginAttempts, 'max' => (int)$maxNumberOfFailedLogin, 'enabled' => (bool)$isEnabled ) ) );
            elseif ( $setByForce && $value !== false && (int)$value === 0 )
                expAuditHook::emit( 'access.user.unlock', array( 'object' => expAuditHook::user( $userObject ),
                    'after' => array( 'attempts' => 0 ) ) );
        }

        eZContentCacheManager::clearContentCacheIfNeeded( $userID );
        eZContentCacheManager::generateObjectViewCache( $userID );
    }

    /*!
      Returns the current user's number of failed login attempts.
    */
    function failedLoginAttempts()
    {
        return eZUser::failedLoginAttemptsByUserID( $this->attribute( 'contentobject_id' ) );
    }

    /*!
      Returns the current user's number of failed login attempts.
    */
    static function failedLoginAttemptsByUserID( $userID )
    {
        $db = eZDB::instance();
        $contentObjectID = (int) $userID;

        if ( $db->databaseName() === 'mongo' )
        {
            $rows = $db->aggregate( 'ezuservisit', [
                [ '$match'   => [ 'user_id' => $contentObjectID ] ],
                [ '$limit'   => 1 ],
                [ '$project' => [ '_id' => 0, 'failed_login_attempts' => 1 ] ],
            ] );
            $userVisitArray = $rows;
        }
        else
        {
            $userVisitArray = $db->arrayQuery( "SELECT failed_login_attempts FROM ezuservisit WHERE user_id=$contentObjectID" );
        }

        $failedLoginAttempts = isset( $userVisitArray[0] ) ? (int)$userVisitArray[0]['failed_login_attempts'] : 0;
        return $failedLoginAttempts;
    }

    /*!
     \return \c true if the user is locked (is enabled after failed login) and can be logged on the site.
    */
    function isLocked()
    {
        $userID = $this->attribute( 'contentobject_id' );
        $isNotLocked = eZUser::isEnabledAfterFailedLogin( $userID, true );
        return !$isNotLocked;
    }

    /*!
     \return \c true if the user is enabled and can be used on the site.
    */
    function isEnabled( $useCache = true )
    {
        // a user without an object id (none loaded) has no cache entry: null as an array key is deprecated in PHP 8.5
        if ( $this->ContentObjectID !== null && isset( $this->UserCache['info'][$this->ContentObjectID]['is_enabled'] ) && $useCache )
        {
            return $this->UserCache['info'][$this->ContentObjectID]['is_enabled'];
        }

        // no ezuser_setting row means not enabled, as loginUser() decides. This answered true for such an
        // account, so a session, API key or OAuth token of an account that cannot sign in kept working.
        $setting = eZUserSetting::fetch( $this->attribute( 'contentobject_id' ) );
        if ( !$setting or !$setting->attribute( 'is_enabled' ) )
        {
            return false;
        }
        return true;
    }

    /*!
     \return \c true if the user is the anonymous user.
    */
    function isAnonymous()
    {
        if ( $this->attribute( 'contentobject_id' ) != self::anonymousId() )
        {
            return false;
        }
        return true;
    }

    /*!
     \static
     Returns the currently logged in user.
    */
    static function currentUser()
    {
        $user = self::instance();
        if ( $user->isAnonymous() || self::$recordingLogout )
        {
            // While logoutCurrent() records a logout: the user being logged out, enabled or not
            return $user;
        }
        if ( $user->isEnabled() )
        {
            // A session signed in with a password that was changed since ends here
            // ([PasswordSettings] EndOtherSessions; reads only the session and the user cache)
            if ( class_exists( 'expPasswordPolicy' ) && !expPasswordPolicy::sessionIsCurrent( $user ) )
            {
                expPasswordPolicy::endStaleSession( $user );
                return self::instance();
            }
            // A session signed out from "Your devices" (user/sessions) or by an administrator ends here
            // (expUserSessionTracker: one query by the session's token, whatever the session handler)
            if ( class_exists( 'expUserSessionTracker' ) && !expUserSessionTracker::sessionIsCurrent( $user ) )
            {
                expUserSessionTracker::endRevokedSession( $user );
                return self::instance();
            }
            return $user;
        }
        self::logoutCurrent();
        return self::instance();
    }

    /*!
     \static
     Returns the ID of the currently logged in user.
    */
    static function currentUserID()
    {
        return self::currentUser()->attribute( 'contentobject_id' );
    }

    /**
     * Returns the user a permission check is made for: the current user when $userID is false, null or 0, otherwise
     * the user with the content object ID $userID, or null when there is no such user, the user is disabled, or
     * $userID is not a positive whole number.
     *
     * The checkAccess() methods of objects, nodes and versions take the user this way, so code that sends
     * notifications or builds lists for other people can ask what those people may do. It is a PHP interface only:
     * nothing a visitor sends reaches it. The other user is a separate eZUser object with roles of its own: nothing
     * of the current user (its roles, its session, the access answers cached on objects) goes into the check.
     *
     * The ID of the current user gives the current user's object. Other users are fetched once per request and kept
     * for the rest of it (a notification run checks every subscriber for every object); a persistent worker
     * (Velocity) starts again with the next request.
     *
     * @param int|bool|null $userID
     * @return eZUser|null
     */
    static function accessUser( $userID = false )
    {
        if ( !$userID )
        {
            return self::currentUser();
        }
        if ( !is_scalar( $userID ) || is_bool( $userID ) || !preg_match( '/^\s*[1-9][0-9]{0,18}\s*$/', (string)$userID ) )
        {
            return null;
        }
        $userID = (int)$userID;
        $current = self::currentUser();
        if ( $userID === (int)$current->attribute( 'contentobject_id' ) )
        {
            return $current;
        }

        $request = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
        if ( self::$accessUsersRequest !== $request || count( self::$accessUsers ) >= 200 )
        {
            self::$accessUsers = array();
            self::$accessUsersRequest = $request;
        }
        if ( !array_key_exists( $userID, self::$accessUsers ) )
        {
            $user = self::fetch( $userID );
            // A disabled account cannot sign in, so it has no rights to check
            self::$accessUsers[$userID] = $user instanceof eZUser && $user->isEnabled() ? $user : null;
        }
        return self::$accessUsers[$userID];
    }

    /**
     * Forgets the users accessUser() kept for this request: after their roles changed, and for tests.
     */
    static function resetAccessUsers()
    {
        self::$accessUsers = array();
        self::$accessUsersRequest = null;
    }

    /**
     * Forgets the user state of the request before (expKernelServiceScope's request reset 'user', at the start of
     * every web request): the users accessUser() kept, a logout the request before performed (which would stop the
     * auto-login of the next request in the same persistent worker), and the logout recording flag. The current
     * user itself lives in $GLOBALS["eZUserGlobalInstance_"], which a persistent worker (Velocity) drops between
     * requests (it is not among its KeepGlobals); it is cleared here too, so a worker that keeps it by setting never
     * hands one request's user to the next.
     */
    static function resetRequest()
    {
        self::resetAccessUsers();
        self::$userHasLoggedOut = false;
        self::$recordingLogout = false;
        foreach ( array_keys( $GLOBALS ) as $name )
        {
            if ( strpos( (string)$name, 'eZUserGlobalInstance_' ) === 0 )
                unset( $GLOBALS[$name] );
        }
    }

    /*!
     \static
     Creates a hash out of \a $user, \a $password and \a $site according to the type \a $type.
     \return true if the generated hash is equal to the supplied hash \a $hash.
    */
    static function authenticateHash( $user, $password, $site, $type, $hash )
    {
        // Strings only. A form can post an array and a caller can pass true;
        // cast, true became '1' on both sides and the plaintext "hash" of the
        // password true matched the stored hash true.
        if ( !is_string( $user ) || !is_string( $password ) || !is_string( $hash ) )
        {
            return false;
        }
        if ( $user == '' || $password == '' || $type == self::PASSWORD_HASH_EMPTY )
        {
            return false;
        }

        // hash_equals(): === stopped at the first byte that differed, so the time of a refusal told how much of
        // the stored hash a guess had right
        $computed = eZUser::createHash( $user, $password, $site, $type, $hash );
        return is_string( $computed ) && hash_equals( $hash, $computed );
    }

    /*!
     \static
     \return an array with characters which are allowed in password.
    */
    static function passwordCharacterTable()
    {
        if ( !empty( $GLOBALS['eZUserPasswordCharacterTable'] ) )
        {
            return $GLOBALS['eZUserPasswordCharacterTable'];
        }
        $table = array_merge( range( 'a', 'z' ), range( 'A', 'Z' ), range( 0, 9 ) );

        $ini = eZINI::instance();
        if ( $ini->variable( 'UserSettings', 'UseSpecialCharacters' ) == 'true' )
        {
            $specialCharacters = '!#%&{[]}+?;:*';
            $table = array_merge( $table, preg_split( '//', $specialCharacters, -1, PREG_SPLIT_NO_EMPTY ) );
        }
        // Remove some characters that are too similar visually
        $table = array_diff( $table, array( 'I', 'l', 'o', 'O', '0' ) );
        $tableTmp = $table;
        $table = array();
        foreach ( $tableTmp as $item )
        {
            $table[] = $item;
        }

        return $GLOBALS['eZUserPasswordCharacterTable'] = $table;
    }

    /*!
     Checks if the supplied content object is a user object ( contains ezuser datatype )

     \param ContentObject

     \return true or false
    */
    static function isUserObject( $contentObject )
    {
        if ( !$contentObject )
        {
            return false;
        }

        eZDataType::loadAndRegisterType( 'ezuser' );

        $contentClass = $contentObject->attribute( 'content_class' );
        $classAttributeList = $contentClass->fetchAttributes();
        foreach( $classAttributeList as $classAttribute )
        {
            if ( $classAttribute->attribute( 'data_type_string' ) == eZUserType::DATA_TYPE_STRING )
                return true;
        }

        return false;
    }

    /*!
     \static
     Creates a password with number of characters equal to \a $passwordLength and returns it.
     Every character is drawn on its own from passwordCharacterTable() with random_int(), the
     cryptographically secure random source of PHP, so each character of the table is equally likely.
     \a $seed is accepted for compatibility and no longer used: a password must never be reproducible
     from a value someone else can know or guess, such as the time of the request. No caller passed one.
    */
    static function createPassword( $passwordLength, $seed = false )
    {
        $passwordLength = max( 1, (int)$passwordLength );
        $characterTable = array_values( eZUser::passwordCharacterTable() );
        $last = count( $characterTable ) - 1;
        $password = '';
        for ( $i = 0; $i < $passwordLength; ++$i )
        {
            $password .= $characterTable[random_int( 0, $last )];
        }
        return $password;
    }

    /*!
     \static
     Will create a hash of the given string. This is used to store the passwords in the database.
    */
    static function createHash( $user, $password, $site, $type, $hash = false )
    {
        $user = self::trimAuthString( $user );
        $password = self::trimAuthString( $password );

        $str = '';
        if ( $type == self::PASSWORD_HASH_MD5_PASSWORD )
        {
            $str = md5( $password );
        }
        else if ( $type == self::PASSWORD_HASH_MD5_USER )
        {
            $str = md5( "$user\n$password" );
        }
        else if ( $type == self::PASSWORD_HASH_MD5_SITE )
        {
            $str = md5( "$user\n$password\n$site" );
        }
        else if ( $type == self::PASSWORD_HASH_MYSQL )
        {
            $db = eZDB::instance();
            $hash = $db->escapeString( $password );

            $str = $db->arrayQuery( "SELECT PASSWORD( '$hash' )" );
            $hashes = array_values( $str[0] );
            $str = $hashes[0];
        }
        else if ( $type == self::PASSWORD_HASH_PLAINTEXT )
        {
            $str = $password;
        }
        else if ( ( $type == self::PASSWORD_HASH_BCRYPT ||
                    $type == self::PASSWORD_HASH_PHP_DEFAULT ) &&
                  $hash )
        {
            if ( password_verify( $password, $hash ) )
            {
                return $hash;
            }

            return false;
        }
        else if ( $type == self::PASSWORD_HASH_BCRYPT )
        {
            $str = password_hash( $password, PASSWORD_BCRYPT );
        }
        else if ( $type == self::PASSWORD_HASH_PHP_DEFAULT )
        {
            $str = password_hash( $password, PASSWORD_DEFAULT );
        }
        else
        {
            if ( $type == self::PASSWORD_HASH_EMPTY )
            {
                eZDebug::writeError( "Cannot create hash of hash type 0 (PASSWORD_HASH_EMPTY)." );
            }
            else
            {
                eZDebug::writeError( "Password hash type ID '$type' is not recognized." );
            }

            return false;
        }

        eZDebugSetting::writeDebug( 'kernel-user', $str, "ezuser($type)" );
        return $str;
    }

    /**
     * If needed, trims $string using AUTH_STRING_MAX_LENGTH to
     * avoid DDOS attack when the password is hashed.
     *
     * @param $string
     *
     * @return string valid password
     */
    private static function trimAuthString( $string )
    {
        // A login form can post the name or password as an array
        if ( !is_string( $string ) )
        {
            return is_scalar( $string ) ? (string)$string : '';
        }
        if ( strlen( $string ) <= self::AUTH_STRING_MAX_LENGTH )
        {
            return $string;
        }
        else
        {
            return substr( $string, 0, self::AUTH_STRING_MAX_LENGTH );
        }
    }

    /*!
     Check if user has got access to the specified module and function

     \param module name
     \param funtion name

     \return Array containg result.
             Array elements : 'accessWord', yes - access allowed
                                            no - access denied
                                            limited - access array describing access included
                              'policies', array containing the policy limitations
                              'accessList', array describing missing access rights
    */
    function hasAccessTo( $module, $function = false )
    {
        return self::accessTo( $this->accessArray(), $module, $function );
    }

    /**
     * hasAccessTo() for an access array.
     *
     * @param array $accessArray
     * @param string $module
     * @param string|false $function
     * @return array
     */
    private static function accessTo( $accessArray, $module, $function )
    {
        $functionArray = array();
        if ( isset( $accessArray['*']['*'] ) )
        {
            $functionArray = $accessArray['*']['*'];
        }
        if ( isset( $accessArray[$module] ) )
        {
            if ( isset( $accessArray[$module]['*'] ) )
            {
                $functionArray = array_merge_recursive( $functionArray, $accessArray[$module]['*'] );
            }
            if ( $function and isset( $accessArray[$module][$function] ) and $function != '*' )
            {
                $functionArray = array_merge_recursive( $functionArray, $accessArray[$module][$function] );
            }
        }

        if ( !$functionArray )
        {
            return array( 'accessWord' => 'no',
                          'accessList' => array( 'FunctionRequired' => array ( 'Module' => $module,
                                                                               'Function' => $function,
                                                                               'ClassID' => '',
                                                                               'MainNodeID' => '' ),
                                                 'PolicyList' => array() )
                          );
        }

        if ( isset( $functionArray['*'] ) &&
                  ( $functionArray['*'] == '*' || in_array( '*',  $functionArray['*'] ) ) )
        {
            return array( 'accessWord' => 'yes' );
        }

        return array( 'accessWord' => 'limited', 'policies' => $functionArray );
    }

    /**
     * Returns either cached or newly generated accessArray for the user depending on
     * site.ini\[RoleSettings]\EnableCaching setting
     *
     * @access private
     * @return array
     */
    function accessArray()
    {
        if ( !isset( $this->AccessArray ) )
        {
            if ( eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ) === 'true' )
            {
                $userCache = $this->getUserCache();
                $this->AccessArray = $userCache['access_array'];
            }
            else
            {
                // if role caching is disabled then generate access array on-the-fly.
                $this->AccessArray = $this->generateAccessArray();
            }
        }
        return $this->AccessArray;
    }

    /**
     * Generates the accessArray for the user (for $this).
     * This function is uncached, and used as basis for user cache callback.
     *
     * @internal
     * @return array
     */
    function generateAccessArray()
    {
        $idList = $this->groups();
        $idList[] = $this->attribute( 'contentobject_id' );

        return eZRole::accessArrayByUserID( $idList );
    }

    /*!
     \private
     \static
     Callback which figures out global expiry and returns it.
     */
    static protected function userInfoExpiry()
    {
        /* Figure out when the last update was done */
        $handler = eZExpiryHandler::instance();
        if ( $handler->hasTimestamp( 'user-info-cache' ) )
        {
            $expiredTimestamp = $handler->timestamp( 'user-info-cache' );
        }
        else
        {
            $expiredTimestamp = time();
            $handler->setTimestamp( 'user-info-cache', $expiredTimestamp );
        }

        return $expiredTimestamp;
    }

    /*
     Returns list of sections which are allowed to assign to the given content object by the user.
    */
    function canAssignToObjectSectionList( $contentObject )
    {
        $access = $this->hasAccessTo( 'section', 'assign' );

        if ( $access['accessWord'] == 'yes' )
        {
            return array( '*' );
        }
        else if ( $access['accessWord'] == 'limited' )
        {
            $userID = $this->attribute( 'contentobject_id' );
            $classID = $contentObject->attribute( 'contentclass_id' );
            $ownerID = $contentObject->attribute( 'owner_id' );
            $sectionID = $contentObject->attribute( 'section_id' );

            $allowedSectionIDList = array();
            foreach ( $access['policies'] as $policy )
            {
                if ( ( isset( $policy['Class'] ) and !in_array( $classID, $policy['Class'] ) ) or
                     ( isset( $policy['Owner']  ) and in_array( 1, $policy['Owner'] ) and $userID != $ownerID ) or
                     ( isset( $policy['Section'] ) and !in_array( $sectionID, $policy['Section'] ) ) )
                {
                    continue;
                }
                if ( isset( $policy['NewSection'] ) && !empty( $policy['NewSection'] ) )
                {
                    $allowedSectionIDList = array_merge( $allowedSectionIDList, $policy['NewSection'] );
                }
                else
                {
                    return array( '*' );
                }
            }
            $allowedSectionIDList = array_unique( $allowedSectionIDList );
            return $allowedSectionIDList;
        }
        return array();
    }

    /*
     Checks whether user can assign the section to the given content object or not.
    */
    function canAssignSectionToObject( $checkSectionID, $contentObject )
    {
        $access = $this->hasAccessTo( 'section', 'assign' );

        if ( $access['accessWord'] == 'yes' )
        {
            return true;
        }
        else if ( $access['accessWord'] == 'limited' )
        {
            $userID = $this->attribute( 'contentobject_id' );
            $classID = $contentObject->attribute( 'contentclass_id' );
            $ownerID = $contentObject->attribute( 'owner_id' );
            $sectionID = $contentObject->attribute( 'section_id' );
            $nodePath = $contentObject->mainNode()->PathString;

            foreach ( $access['policies'] as $policy )
            {
                if ( ( isset( $policy['Class'] ) and !in_array( $classID, $policy['Class'] ) ) or
                     ( isset( $policy['Owner']  ) and in_array( 1, $policy['Owner'] ) and $userID != $ownerID ) or
                     ( isset( $policy['Section'] ) and !in_array( $sectionID, $policy['Section'] ) ) )
                {
                    continue;
                }
                if ( isset( $policy['User_Subtree'] ) )
                {
                    $subtreeLimitationResult = false;
                    foreach ( $policy['User_Subtree'] as $path )
                    {
                        if ( strpos( $nodePath, $path ) !== false )
                        {
                            $subtreeLimitationResult = true;
                        }
                    }
                    // If a subtree limitation exists and none of the path corresponds then the user have not enough rights.
                    if ( !$subtreeLimitationResult )
                    {
                        continue;
                    }
                }
                if ( isset( $policy['NewSection'] ) )
                {
                    if ( is_array( $policy['NewSection'] ) and in_array( $checkSectionID, $policy['NewSection'] ) )
                    {
                        return true;
                    }
                }
                else
                {
                    return true;
                }
            }
        }
        return false;
    }

    /*
     Checks whether user has privileges to assign the section or not at all.
    */
    function canAssignSection( $checkSectionID )
    {
        $access = $this->hasAccessTo( 'section', 'assign' );

        if ( $access['accessWord'] == 'yes' )
        {
            return true;
        }
        else if ( $access['accessWord'] == 'limited' )
        {
            foreach ( $access['policies'] as $policy )
            {
                if ( isset( $policy['NewSection'] ) )
                {
                    if ( in_array( $checkSectionID, $policy['NewSection'] ) )
                    {
                        return true;
                    }
                }
                else
                {
                    return true;
                }
            }
        }
        return false;
    }

    /*
     Returns list of sections allowed to assign for the user.
    */
    function canAssignSectionList()
    {
        $access = $this->hasAccessTo( 'section', 'assign' );

        if ( $access['accessWord'] == 'yes' )
        {
            return array( '*' );
        }
        else if ( $access['accessWord'] == 'limited' )
        {
            $allowedSectionIDList = array();
            foreach ( $access['policies'] as $policy )
            {
                if ( isset( $policy['NewSection'] ) )
                {
                    if ( is_array( $policy['NewSection'] ) && !empty( $policy['NewSection'] ) )
                    {
                        $allowedSectionIDList = array_merge( $allowedSectionIDList, $policy['NewSection'] );
                    }
                }
                else
                {
                    return array( '*' );
                }
            }
            $allowedSectionIDList = array_unique( $allowedSectionIDList );
            return $allowedSectionIDList;
        }
        return array();
    }

    /*
     Returns list of classes allowed to assign to the given section for the user.
    */
    function canAssignSectionToClassList( $checkSectionID )
    {
        $access = $this->hasAccessTo( 'section', 'assign' );

        if ( $access['accessWord'] == 'yes' )
        {
            return array( '*' );
        }
        else if ( $access['accessWord'] == 'limited' )
        {
            $allowedClassList = array();
            foreach ( $access['policies'] as $policy )
            {
                if ( !isset( $policy['NewSection'] ) or in_array( $checkSectionID, $policy['NewSection'] ) )
                {
                    if ( isset( $policy['Class'] ) )
                    {
                        $allowedClassList = array_merge( $allowedClassList, $policy['Class'] );
                    }
                    else
                    {
                        return array( '*' );
                    }
                }
            }

            if ( !empty( $allowedClassList ) )
            {
                // Now we are trying to fetch classes by collected ids list to return
                // class list consisting of existing classes's identifiers only.
                $allowedClassList = array_unique( $allowedClassList );
                $classList = eZContentClass::fetchList( eZContentClass::VERSION_STATUS_DEFINED, false, false, null, null, $allowedClassList );
                if ( is_array( $classList ) && !empty( $classList ) )
                {
                    $classIdentifierList = array();
                    foreach( $classList as $class )
                    {
                        $classIdentifierList[] = $class['identifier'];
                    }
                    return $classIdentifierList;
                }
            }
        }
        return array();
    }

    /*
     Evaluates if $this user has access to the view $viewName based on its policy functions and
     checks if the assigned to the view functions expression is valid and handles errors if it is not.
     Returns true if access is allowed, false if access is denied.
    */
    function hasAccessToView( $module, $viewName, &$params )
    {
        $validView = false;
        $accessAllowed = false;
        if ( $module->singleFunction() )
        {
            $info = $module->attribute( 'info' );
            if ( isset( $info['function'] ) )
            {
                $validView = true;
                if ( isset( $info['function']['functions'] ) && !empty( $info['function']['functions'] ) )
                {
                    $functions = $info['function']['functions'];
                }
            }
        }
        else
        {
            $views = $module->attribute( 'views' );
            if ( isset( $views[$viewName] ) )
            {
                $view = $views[$viewName];
                $validView = true;
                if ( isset( $view['functions'] ) && !empty( $view['functions'] ) )
                {
                    $functions = $view['functions'];
                }
            }
        }

        if ( $validView )
        {
            if ( isset( $functions ) )
            {
                if ( is_array( $functions ) )
                {
                    $funcExpression = false;
                    $accessAllowed = true;
                    foreach ( $functions as $function )
                    {
                        if ( empty( $function ) )
                        {
                            $funcExpression = false;
                            $accessAllowed = false;
                            break;
                        }
                        else if ( is_string( $function ) )
                        {
                            if ( $funcExpression )
                            {
                                $funcExpression .= ' and ';
                            }
                            $funcExpression .= '( ' . $function . ' )';
                        }
                    }
                }
                else if ( is_string( $functions ) )
                {
                    $funcExpression = $functions;
                }
                else
                {
                    $funcExpression = false;
                    $accessAllowed = true;
                }

                if ( $funcExpression )
                {
                    // Validate and evaluate functions expression.
                    // Lets construct functions's expression ready for evaluating first.
                    $pS = '/(?<=\b)';
                    $pE = '(?=\b)/';

                    $moduleName = $module->attribute( 'name' );
                    $availableFunctions = $module->attribute( 'available_functions' );
                    if ( is_array( $availableFunctions ) and
                         !empty( $availableFunctions ) )
                    {
                        $pattern = $pS . '(' . implode( '|', array_keys( $availableFunctions ) ) . ')' . $pE;
                        $matches = array();
                        if ( preg_match_all( $pattern, ' ' . $funcExpression . ' ', $matches ) > 0 )
                        {
                            $patterns = array();
                            $replacements = array();
                            $matches = array_unique( $matches[1] );
                            foreach ( $matches as $match )
                            {
                                if ( !isset( $replacements[$match] ) )
                                {
                                    $accessResult = $this->hasAccessTo( $moduleName, $match );
                                    if ( $accessResult['accessWord'] == 'no' )
                                    {
                                        $replacements[$match] = 'false';
                                        $params['accessList'] = $accessResult['accessList'];
                                    }
                                    else
                                    {
                                        $replacements[$match] = 'true';
                                        if ( $accessResult['accessWord'] == 'limited' )
                                        {
                                            $params['Limitation'] = $accessResult['policies'];
                                            $GLOBALS['ezpolicylimitation_list'][$this->ContentObjectID][$moduleName][$match] = $params['Limitation'];
                                        }
                                    }
                                    $patterns[$match] = $pS . $match . $pE;
                                }
                            }
                            $funcExpression = preg_replace( $patterns, $replacements, ' ' . $funcExpression . ' ' );
                        }
                    }
                    $funcExpressionForEval = $funcExpression;

                    // continue to validate expression
                    $words = array();
                    $words[] = $pS . 'and' . $pE;
                    $words[] = $pS . 'or' . $pE;
                    $words[] = $pS . 'true' . $pE;
                    $words[] = $pS . 'false' . $pE;
                    $pS = '/(?<=[^&|])';
                    $pE = '(?=[^&|])/';
                    $words[] = $pS . '\|\|' . $pE;
                    $words[] = $pS . '&&' . $pE;
                    $words[] = '/[\(\)]/';

                    $replacement = '';
                    $funcExpression = preg_replace( $words, $replacement, ' ' . $funcExpression . ' ' );

                    $funcExpression = trim( $funcExpression );

                    if ( empty( $funcExpression ) )
                    {
                        // if expression is valid then evaluate value of the $functionsToEvaluate string
                        ob_start();
                        $ret = eval( "\$accessAllowed = ( bool ) ( $funcExpressionForEval );" );
                        $buffer = ob_get_contents();
                        ob_end_clean();

                        // if we get any error while evaluating then set result to false
                        if ( !empty( $buffer ) or $ret === false )
                        {
                            eZDebug::writeError( "There was an error while evaluating the policy functions value of the '$moduleName/$viewName' view. " .
                                                 "Please check the '$moduleName/module.php' file." );
                            $accessAllowed = false;
                        }
                    }
                    else
                    {
                        eZDebug::writeError( "There is a mistake in the functions array data of the '$moduleName/$viewName' view. " .
                                             "Please check the '$moduleName/module.php' file." );
                        $accessAllowed = false;
                    }
                }
            }
            else
            {
                $moduleName = $module->attribute( 'name' );
                $accessResult = $this->hasAccessTo( $moduleName );
                if ( $accessResult['accessWord'] == 'no' )
                {
                    $params['accessList'] = $accessResult['accessList'];
                    $accessAllowed = false;
                }
                else
                {
                    $accessAllowed = true;
                    if ( $accessResult['accessWord'] == 'limited' )
                    {
                        $params['Limitation'] = $accessResult['policies'];
                        $GLOBALS['ezpolicylimitation_list'][$this->ContentObjectID][$moduleName]['*'] = $params['Limitation'];
                    }
                }
            }
        }

        return $accessAllowed;
    }

    /*!
     \return an array of roles which the user is assigned to
    */
    function roles()
    {
        $groups = $this->attribute( 'groups' );
        $groups[] = $this->attribute( 'contentobject_id' );
        return eZRole::fetchByUser( $groups );
    }

    /*!
     \return an array of role ids which the user is assigned to
    */
    function roleIDList()
    {
        if ( eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ) === 'true' )
        {
            $userCache = $this->getUserCache();
            return $userCache['roles'];
        }

        $groups = $this->attribute( 'groups' );
        $groups[] = $this->attribute( 'contentobject_id' );
        return eZRole::fetchIDListByUser( $groups );
    }

    /*!
     \return an array of limited assignments
    */
    function limitList( $useGroupsCache = true )
    {
        if ( $useGroupsCache )
            $groups = $this->groups();
        else
            $groups = $this->generateGroupIdList();
        $groups[] = (int)$this->attribute( 'contentobject_id' );
        $groups   = array_values( array_unique( array_map( 'intval', $groups ) ) );

        $db      = eZDB::instance();
        $idList  = implode( ',', $groups );
        $rows    = $db->arrayQuery( "SELECT limit_identifier, limit_value FROM ezuser_role WHERE contentobject_id IN ($idList)" );

        // Emulate SELECT DISTINCT limit_identifier, limit_value
        $seen   = [];
        $result = [];
        foreach ( $rows as $row )
        {
            $key = $row['limit_identifier'] . '|' . $row['limit_value'];
            if ( !isset( $seen[$key] ) )
            {
                $seen[$key] = true;
                $result[]   = [ 'limit_identifier' => $row['limit_identifier'],
                                'limit_value'       => $row['limit_value'] ];
            }
        }
        return $result;
    }

    /*!
     \return an array of values of limited assignments, for the keys of caches shared by users with the same rights.
     personalLimitValues() adds what keeps the pages of a user apart whose rights depend on who the user is; the
     assignments themselves are in limitList().
    */
    function limitValueList()
    {
        if ( eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ) === 'true' )
        {
            $userCache = $this->getUserCache();
            return array_merge( $userCache['role_limitations'], $userCache['personal_limitations'] ?? array() );
        }

        $limitValueList = array();
        $limitList      = $this->limitList();
        foreach ( $limitList as $limit )
        {
            $limitValueList[] = $limit['limit_value'];
        }

        return array_merge( $limitValueList, $this->personalLimitValues( $this->accessArray() ) );
    }

    /**
     * With several roles and a limited assignment, one value that says which role has which limit: the lists of the
     * roles and of the limits alone are the same for two users who have the limit on different roles.
     *
     * @return string[]
     */
    private function assignmentValues()
    {
        $groups = array_map( 'intval', $this->groups() );
        $groups[] = (int)$this->attribute( 'contentobject_id' );
        $rows = eZDB::instance()->arrayQuery( 'SELECT role_id, limit_identifier, limit_value FROM ezuser_role WHERE contentobject_id IN ( ' . implode( ', ', array_unique( $groups ) ) . ' )' );
        $assignments = $roles = array();
        $limited = false;
        foreach ( is_array( $rows ) ? $rows : array() as $row )
        {
            $roles[(int)$row['role_id']] = true;
            $limited = $limited || (string)$row['limit_identifier'] !== '';
            $assignments[] = (int)$row['role_id'] . ':' . $row['limit_identifier'] . ':' . $row['limit_value'];
        }
        if ( !$limited || count( $roles ) < 2 )
            return array();
        $assignments = array_unique( $assignments );
        sort( $assignments );
        return array( 'assignments:' . md5( implode( '|', $assignments ) ) );
    }

    /**
     * The values limitValueList() adds when the user's policies for reading content depend on who the user is: the user
     * with a limitation Owner or Group, and with Group also the locations of the user's groups, which such a policy
     * compares. Also what assignmentValues() gives. Empty for everybody else, also when another policy allows reading
     * without a limitation.
     *
     * @param array $accessArray generateAccessArray()
     * @return string[]
     */
    protected function personalLimitValues( $accessArray )
    {
        $owner = $group = false;
        // view_embed decides which contents show inside others
        foreach ( array( 'read', 'view_embed' ) as $function )
        {
            $access = self::accessTo( $accessArray, 'content', $function );
            foreach ( isset( $access['policies'] ) ? $access['policies'] : array() as $limitations )
            {
                $owner = $owner || isset( $limitations['Owner'] );
                $group = $group || isset( $limitations['Group'] );
            }
        }
        $userID = (int)$this->attribute( 'contentobject_id' );
        $values = $owner || $group ? array( 'user:' . $userID ) : array();
        if ( $group )
        {
            $groups = array_unique( array_map( 'intval', (array)eZContentObjectTreeNode::getParentNodeIdListByContentObjectID( $userID ) ) );
            sort( $groups );
            $values[] = 'groups:' . implode( '-', $groups );
        }
        return array_merge( $values, $this->assignmentValues() );
    }

    function contentObject()
    {
        if ( isset( $this->ContentObjectID ) and $this->ContentObjectID )
        {
            return eZContentObject::fetch( $this->ContentObjectID );
        }
        return null;
    }

    /**
     * Returns the eZUserAccountKey associated with this user
     *
     * @return eZUserAccountKey
     */
    public function accountKey()
    {
        return eZUserAccountKey::fetchByUserID( $this->ContentObjectID );
    }

    /**
     * Returns true if the user is a registered and not anonymous user.
     *
     * @deprecated since 5.1 Use isRegistered() / isUserLoggedIn() instead.
     */
    public function isLoggedIn()
    {
        eZDebug::writeStrict( "Method " . __METHOD__ . " has been deprecated in 5.1. Use isRegistered() / isUserLoggedIn() instead.", "Deprecation" );
        return $this->isRegistered();
    }

    /**
     * Returns true if the user is a registered and not anonymous user.
     */
    public function isRegistered()
    {
        // a user object without an object id (none could be loaded) is nobody, not a registered user
        return $this->ContentObjectID !== null && $this->ContentObjectID != self::anonymousId() && $this->ContentObjectID != -1;
    }

    /**
     * Returns whether the current user is a registered user.
     *
     * @since 5.1
     */
    static public function isCurrentUserRegistered()
    {
        return self::currentUser()->isRegistered();
    }

    /*!
     \return an array of id's with all the groups the user belongs to.
    */
    function groups( $asObject = false )
    {
        if ( $asObject == true )
        {
            if ( !isset( $this->GroupsAsObjects ) )
            {
                $this->GroupsAsObjects = array();

                foreach ( $this->groups() as $group )
                {
                    $this->GroupsAsObjects[] = new eZContentObject( $group );
                }
            }

            return $this->GroupsAsObjects;
        }
        else
        {
            if ( !isset( $this->Groups ) )
            {
                $this->fetchUserCacheIfNeeded();
                if ( !isset($this->UserCache['groups']) )
                {
                    $this->UserCache['groups'] = $this->generateGroupIdList();
                }

                $this->Groups = $this->UserCache['groups'];
            }

            return $this->Groups;
        }
    }

    /**
     * Generate list of group id's
     *
     * @since 4.4
     * @return array
     */
    protected function generateGroupIdList()
    {
        $db     = eZDB::instance();
        $userID = (int)$this->ContentObjectID;

        // Step 1: find this user's tree nodes and collect their parent_node_ids
        $userNodes = $db->arrayQuery( "SELECT parent_node_id FROM ezcontentobject_tree WHERE contentobject_id='$userID'" );
        if ( empty( $userNodes ) )
            return [];

        $parentNodeIds = [];
        foreach ( $userNodes as $node )
        {
            if ( !empty( $node['parent_node_id'] ) )
                $parentNodeIds[] = (int)$node['parent_node_id'];
        }
        if ( empty( $parentNodeIds ) )
            return [];

        // Step 2: fetch parent nodes to get direct group contentobject_ids + path_strings
        $idList      = implode( ',', $parentNodeIds );
        $parentNodes = $db->arrayQuery( "SELECT contentobject_id, path_string FROM ezcontentobject_tree WHERE node_id IN ($idList)" );

        $pathArray      = [];
        $userGroupArray = [];
        foreach ( $parentNodes as $node )
        {
            $userGroupArray[] = (int)$node['contentobject_id'];
            $pathItems = explode( '/', $node['path_string'] );
            array_pop( $pathItems );
            array_pop( $pathItems );
            foreach ( $pathItems as $pathItem )
            {
                if ( $pathItem !== '' && (int)$pathItem > 1 )
                    $pathArray[] = (int)$pathItem;
            }
        }

        // Step 3: resolve ancestor node IDs to contentobject_ids
        if ( !empty( $pathArray ) )
        {
            $pathArray     = array_values( array_unique( $pathArray ) );
            $ancestorIdList = implode( ',', $pathArray );
            $ancestorNodes  = $db->arrayQuery( "SELECT contentobject_id FROM ezcontentobject_tree WHERE node_id IN ($ancestorIdList)" );
            foreach ( $ancestorNodes as $node )
            {
                $userGroupArray[] = (int)$node['contentobject_id'];
            }
        }

        return array_values( array_unique( $userGroupArray ) );
    }

    /*!
     Checks if user is logged in, if not and the site requires user login for access
     a module redirect is returned.

     \return null, user login not required.
    */
    function checkUser( &$siteBasics, $uri )
    {
        $http = eZHTTPTool::instance();
        $check = array( "module" => "user",
                        "function" => "login" );
        if ( eZSession::issetkey( 'eZUserLoggedInID', false ) &&
             $http->sessionVariable( "eZUserLoggedInID" ) != '' &&
             $http->sessionVariable( "eZUserLoggedInID" ) != self::anonymousId() )
        {
            $currentUser = eZUser::currentUser();
            if ( !$currentUser->isEnabled() )
            {
                eZUser::logoutCurrent();
                $currentUser = eZUser::currentUser();
            }
            // currentUser() can end the session itself (a revoked or stale session, expUserSessionTracker,
            // expPasswordPolicy) and answer the anonymous user: that visitor is signed out, so the
            // RequireUserLogin check below applies and the sign-in page is shown, never an access denied page
            else if ( !$currentUser->isAnonymous() )
            {
                return null;
            }
        }

        $ini        = eZINI::instance();
        $moduleName = $uri->element();
        $viewName   = $uri->element( 1 );
        $anonymousAccessList = $ini->variable( "SiteAccessSettings", "AnonymousAccessList" );
        foreach ( $anonymousAccessList as $anonymousAccess )
        {
            $elements = explode( '/', $anonymousAccess );
            if ( !isset( $elements[1] ) )
            {
                if ( $moduleName == $elements[0] )
                {
                    return null;
                }
            }
            else
            {
                if ( $moduleName == $elements[0] and
                     $viewName == $elements[1] )
                {
                    return null;
                }
            }
        }

        return $check;
    }

    /*!
     Funtion performed before user login info is collected.
     It's optional to implement this function in new login handler.

     \return @see eZUserLoginHandler::checkUser()
    */
    function preCollectUserInfo()
    {
        return array( 'module' => 'user', 'function' => 'login' );
    }

    /*!
     Function performed after user login info has been collected.
     Store login data as array:
     array( 'login' => <username>,
            'password' = <password> )
     to session variable EZ_LOGIN_HANDLER_USER_INFO for automatic processing of login data.

     \return @see eZUserLoginHandler::checkUser()
     */
    function postCollectUserInfo()
    {
        return true;
    }

    /*!
     Check if login handler require special login URI

     \return Special login uri. If false, use system standard login uri.
    */
    function loginURI()
    {
        return false;
    }

    /*!
     Check if login handler require forced login at user check.

     \return true if force login on user check, false if not.
    */
    function forceLogin()
    {
        return false;
    }

    /**
     * Creates the cache path if it doesn't exist, and returns the cache
     * directory. The $userId parameter is used to create multi-level directory names
     *
     * @params int $userId
     * @return string Cache directory for the user
     */
    static function getCacheDir( $userId = 0 )
    {
        $dir = eZSys::cacheDirectory() . '/user-info' . eZDir::createMultilevelPath( $userId, 5 );

        if ( !is_dir( $dir ) )
        {
            eZDir::mkdir( $dir, false, true );
        }
        return $dir;
    }

    /**
     * Expire user access / info cache globally
     */
    static function cleanupCache()
    {
        // the users kept by accessUser() for this request carry the old roles
        self::resetAccessUsers();
        eZExpiryHandler::increment( 'user-info-cache-sequence' );
        $handler = eZExpiryHandler::instance();
        $handler->setTimestamp( 'user-info-cache', time() );
        $handler->store();
        // Every user's permissions may have changed: every cached context goes.
        if ( class_exists( 'ezpHttpCacheListener' ) )
            ezpHttpCacheListener::purgeAll();
        // and the GraphQL answers kept per rights, and the rights the GraphQL early answer knows of credentials
        if ( class_exists( 'expGraphQLResponseCache' ) )
        {
            expGraphQLResponseCache::expireIfAvailable();
            expGraphQLResponseCache::forgetCredentialsIfAvailable();
        }
    }

    static function fetchUserClassList( $asObject = false, $fields = false )
    {
        // Get names of user classes
        if ( !$asObject and
             is_array( $fields ) and
             !empty( $fields ) )
        {
            $fieldsFilter = '';
            $i = 0;
            foreach ( $fields as $fieldName )
            {
                if ( $i > 0 )
                    $fieldsFilter .= ', ';
                $fieldsFilter .= 'ezcontentclass.' . $fieldName;
                $i++;
            }
        }
        else
        {
            $fieldsFilter = 'ezcontentclass.*';
        }
        $db = eZDB::instance();
        if ( $db->databaseName() === 'mongo' )
        {
            // Find all ezcontentclass_attribute rows for 'ezuser', then join class rows
            $attrRows = $db->aggregate( 'ezcontentclass_attribute', [
                [ '$match' => [
                    'data_type_string' => 'ezuser',
                    'version'          => 0,
                ] ],
                [ '$group' => [ '_id' => '$contentclass_id' ] ],
            ] );
            $classIDs = array_column( $attrRows, '_id' );
            if ( empty( $classIDs ) )
                return [];
            $classRows = $db->aggregate( 'ezcontentclass', [
                [ '$match' => [
                    'id'      => [ '$in' => array_map( 'intval', $classIDs ) ],
                    'version' => (int)eZContentClass::VERSION_STATUS_DEFINED,
                ] ],
            ] );
            // If a field subset was requested, project it PHP-side
            if ( !$asObject && is_array( $fields ) && !empty( $fields ) )
            {
                $projected = [];
                foreach ( $classRows as $row )
                {
                    $p = [];
                    foreach ( $fields as $f )
                        $p[$f] = $row[$f] ?? null;
                    $projected[] = $p;
                }
                $classRows = $projected;
            }
            $userClasses = $classRows;
        }
        else
        {
            $userClasses = $db->arrayQuery( "SELECT $fieldsFilter
                                             FROM ezcontentclass, ezcontentclass_attribute
                                             WHERE ezcontentclass.id = ezcontentclass_attribute.contentclass_id AND
                                                   ezcontentclass.version = " . eZContentClass::VERSION_STATUS_DEFINED ." AND
                                                   ezcontentclass_attribute.version = 0 AND
                                                   ezcontentclass_attribute.data_type_string = 'ezuser'" );
        }

        return eZPersistentObject::handleRows( $userClasses, "eZContentClass", $asObject );
    }

    static function fetchUserClassNames()
    {
        $userClassNames = array();
        $userClasses = eZUser::fetchUserClassList( false, array( 'identifier' ) );
        foreach ( $userClasses as $class )
        {
            $userClassNames[] = $class[ 'identifier' ];
        }
        return $userClassNames;
    }

    static function fetchUserGroupClassNames()
    {
        // Get names of user classes
        $userClassNames = array();
        $userClasses = eZUser::fetchUserClassList( false, array( 'identifier' ) );
        foreach ( $userClasses as $class )
        {
            $userClassNames[] = $class[ 'identifier' ];
        }

        // Get names of all allowed content-classes for the Users subtree
        $contentIni = eZINI::instance( "content.ini" );
        $userGroupClassNames = array();
        if ( $contentIni->hasVariable( 'ClassGroupIDs', 'Users' ) and
             is_numeric( $usersClassGroupID = $contentIni->variable( 'ClassGroupIDs', 'Users' ) ) and
             count( $usersClassList = eZContentClassClassGroup::fetchClassList( eZContentClass::VERSION_STATUS_DEFINED, $usersClassGroupID ) ) > 0 )
        {
            foreach ( $usersClassList as $userClass )
            {
                $userGroupClassNames[] = $userClass->attribute( 'identifier' );
            }
        }

        // Get names of user-group classes
        $groupClassNames = array_diff( $userGroupClassNames, $userClassNames );
        return $groupClassNames;
    }

    /*!
     Checks the password for validity
     \static
     \return true when password is valid by length and not empty, false if not
    */
    static function validatePassword( $password )
    {
        $ini = eZINI::instance();
        $minPasswordLength = $ini->variable( 'UserSettings', 'MinPasswordLength' );
        // Demo mode (EXP_DEMO_MODE=1): the installation's own administrator password may be short (publish); only
        // inside expDemoMode::installing() and settingInstallationAdministratorPassword(), never an empty one
        if ( is_string( $password ) && trim( $password ) !== '' && class_exists( 'expDemoMode' )
             && expDemoMode::acceptsShortInstallationAdministratorPassword() )
            return true;
        if ( $password !== false and
             $password !== null and
             strlen( $password ) >= (int) $minPasswordLength )
        {
            return true;
        }

        return false;
    }

    /**
     * Validates user login name using site.ini[UserSettings]UserNameValidationRegex[]
     *
     * @static
     * @since Version 4.1
     * @param string $loginName that we want to validate.
     * @param string $errorText by reference for details if validation fails.
     * @return bool Indicates if validation failed (false) or not (true).
     */
    static function validateLoginName( $loginName, &$errorText )
    {
        $ini = eZINI::instance();
        $regexList = $ini->variable( 'UserSettings', 'UserNameValidationRegex' );
        $errorTextList = $ini->variable( 'UserSettings', 'UserNameValidationErrorText' );
        foreach ( $regexList as $key => $regex )
        {
            if( preg_match( $regex, $loginName) )
            {
                if ( isset( $errorTextList[$key] ) )
                    $errorText = $errorTextList[$key];
                else
                    $errorText = $ini->variable( 'UserSettings', 'DefaultUserNameValidationErrorText' );
                return false;
            }
        }
        return true;
    }

    /**
     * Gets the id of the anonymous user.
     *
     * @static
     * @return int User id of anonymous user.
     */
    public static function anonymousId()
    {
        if ( self::$anonymousId === null )
        {
            $ini = eZINI::instance();
            self::$anonymousId = (int)$ini->variable( 'UserSettings', 'AnonymousUserID' );
            $GLOBALS['eZUserBuiltins'] = array( self::$anonymousId );
        }
        return self::$anonymousId;
    }

    /*!
      Returns the IDs of content classes that contain user accounts
    */
    public static function contentClassIDs()
    {
        $userContentClassIDs = array();

        $ini = eZINI::instance( 'content.ini' );
        $userDatatypes = $ini->variable( "DataTypeSettings", "UserDataTypes" );

        $userContentClassIDs = array();
        foreach ( $userDatatypes as $datatypeIdentifier )
        {
            // a failed query answers false: no classes from it, not a stopped request
            $classIDs = eZContentClass::fetchIDListContainingDatatype( $datatypeIdentifier );
            if ( is_array( $classIDs ) )
                $userContentClassIDs = array_merge( $userContentClassIDs, $classIDs );
        }

        return $userContentClassIDs;
    }

    public function canLoginToSiteAccess( $access )
    {
        $siteAccessResult = $this->hasAccessTo( 'user', 'login' );
        $hasAccessToSite = false;

        if ( $siteAccessResult[ 'accessWord' ] == 'limited' )
        {
            $siteNameCRC = eZSys::ezcrc32( $access[ 'name' ] );
            $policyChecked = false;
            foreach ( $siteAccessResult['policies'] as $policy )
            {
                if ( isset( $policy['SiteAccess'] ) )
                {
                    $policyChecked = true;
                    if ( in_array( $siteNameCRC, $policy['SiteAccess'] ) )
                    {
                        $hasAccessToSite = true;
                        break;
                    }
                }
            }

            if ( !$policyChecked )
            {
                $hasAccessToSite = true;
            }
        }
        else if ( $siteAccessResult[ 'accessWord' ] == 'yes' )
        {
            $hasAccessToSite = true;
        }

        return $hasAccessToSite;
    }

    /**
     * Fetches user cache when given preconditions are met
     */
    protected function fetchUserCacheIfNeeded()
    {
        if ( null === $this->UserCache && true === $this->CachingEnabled && 'true' === eZINI::instance()->variable( 'RoleSettings', 'EnableCaching' ))
        {
            $this->UserCache = $this->getUserCache();
        }
    }

    /**
     * Sets cachingEnabled flag to given value. Returns previous value of cachingEnabled flag
     *
     * @param bool $cachingEnabled
     *
     * @return bool
     */
    protected function setCachingEnabled( $cachingEnabled )
    {
        $previousValue = $this->CachingEnabled;
        $this->CachingEnabled = $cachingEnabled;

        return $previousValue;
    }

    /// \privatesection
    public $Login;
    public $Email;
    public $PasswordHash;
    public $PasswordHashType;
    public $Groups;
    public $OriginalPassword;
    public $OriginalPasswordConfirm;
    public $AccessArray;
    public $ContentObjectID;


    /**
     * Holds user cache like user info and access array
     *
     * @since 4.4
     * @see eZUser::getUserCache()
     * @var array|null
     */
    protected $UserCache = null;

    /**
     * Used to keep track that a logout was performed, and therefore prevent
     * auto-login from happening if an SSO is used
     * @var bool
     * @since 4.3
     */
    protected static $userHasLoggedOut = false;

    /**
     * True while logoutCurrent() records the logout: currentUser() then answers with the user being logged out
     * instead of logging a disabled user out again (which recorded the logout again, without end). A static
     * property, so a persistent worker (Velocity) starts every request with false; logoutCurrent() resets it in a
     * finally block as well.
     *
     * @var bool
     */
    protected static $recordingLogout = false;

    private $CachingEnabled = true;
}

?>
