<?php
/**
 * File containing the eZTextfileuser class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZTextFileUser eztextfileuser.php
  \ingroup eZDatatype
  \brief Handles logins for users defined a simple text file

  The handler will read the users from the text file defined in textfile.ini,
  the file contains multiple users on separate lines. Each line is again
  separated by a field-separator (default is tab).

  Once a login is requested by a user the handler will do one of two things:
  - Login the user with the existing user object found in the system
  - Creates a new user with the information found in the text file and login with that user.

*/

class eZTextFileUser extends eZUser
{
    public function __construct()
    {
    }

    /**
     * Whether the login column $uid of a line of the text file is the login $login. Strings, compared as they are:
     * == compared two numeric strings as numbers ("1e3" == "1000").
     *
     * @param mixed $login the login the visitor gave
     * @param mixed $uid the login column of a line
     * @return bool
     */
    static function lineMatchesLogin( $login, $uid )
    {
        return is_string( $login ) && is_string( $uid ) && $login !== '' && $login === $uid;
    }

    /**
     * Whether the password $password the visitor gave is the password column $pass of the user's line. Never an
     * empty password, and compared in constant time (hash_equals()): == took "1000" for a password "1e3" (two
     * numeric strings compare as numbers), let an empty column sign in with an empty password, and stopped at the
     * first differing byte.
     *
     * @param mixed $password the password the visitor gave
     * @param mixed $pass the password column of the user's line
     * @return bool
     */
    static function passwordMatches( $password, $pass )
    {
        if ( !is_string( $password ) || !is_string( $pass ) )
            return false;
        $pass = trim( $pass );
        return $password !== '' && $pass !== '' && hash_equals( $pass, $password );
    }

    /*!
    \static
     Logs in the user if applied username and password is
     valid. The userID is returned if succesful, false if not.
    */
    static function loginUser( $login, $password, $authenticationMatch = false )
    {
        $http = eZHTTPTool::instance();
        $db = eZDB::instance();

        if ( $authenticationMatch === false )
            $authenticationMatch = eZUser::authenticationMatch();

        $loginEscaped = $db->escapeString( $login );

        $loginArray = array();
        if ( $authenticationMatch & eZUser::AUTHENTICATE_LOGIN )
            $loginArray[] = "login='$loginEscaped'";
        if ( $authenticationMatch & eZUser::AUTHENTICATE_EMAIL )
            $loginArray[] = "email='$loginEscaped'";
        if ( count( $loginArray ) == 0 )
            $loginArray[] = "login='$loginEscaped'";
        $loginText = implode( ' OR ', $loginArray );

        $contentObjectStatus = eZContentObject::STATUS_PUBLISHED;

        $ini = eZINI::instance();
        $textFileIni = eZINI::instance( 'textfile.ini' );
        $query = "SELECT contentobject_id, password_hash, password_hash_type, email, login
                  FROM ezuser, ezcontentobject
                  WHERE ( $loginText ) AND
                        ezcontentobject.status='$contentObjectStatus' AND
                        ezcontentobject.id=contentobject_id";

        $users = $db->arrayQuery( $query );
        $exists = false;
        if ( is_array( $users ) and count( $users ) >= 1 )
        {
            foreach ( $users as $userRow )
            {
                $userID = $userRow['contentobject_id'];
                $hashType = $userRow['password_hash_type'];
                $hash = $userRow['password_hash'];
                // A legacy MySQL hash can only be checked by sending the typed password
                // to the database; such an account is decided by the directory or text
                // file only.
                if ( $hashType == eZUser::PASSWORD_HASH_MYSQL )
                    continue;
                $exists = eZUser::authenticateHash( $userRow['login'], $password, eZUser::site(),
                                                    $hashType,
                                                    $hash );

                 // If current user has been disabled after a few failed login attempts.
                $canLogin = eZUser::isEnabledAfterFailedLogin( $userID );

                if ( $exists )
                {
                    eZDebugSetting::writeDebug( 'kernel-user', eZUser::createHash( $userRow['login'], $password, eZUser::site(),
                                                                                   $hashType ), "check hash" );
                    eZDebugSetting::writeDebug( 'kernel-user', $hash, "stored hash" );

                    // We should store userID for warning message.
                    $GLOBALS['eZFailedLoginAttemptUserID'] = $userID;

                    $userSetting = eZUserSetting::fetch( $userID );
                    // A missing settings row is "not enabled", as in the standard handler
                    $isEnabled = $userSetting ? (bool) $userSetting->attribute( "is_enabled" ) : false;
                    if ( $hashType != eZUser::hashType() and
                         strtolower( $ini->variable( 'UserSettings', 'UpdateHash' ) ) == 'true' )
                    {
                        $hashType = eZUser::hashType();
                        $hash = eZUser::createHash( $login, $password, eZUser::site(),
                                                    $hashType );
                        $db->query( "UPDATE ezuser SET password_hash='$hash', password_hash_type='$hashType' WHERE contentobject_id='$userID'" );
                    }
                    break;
                }
            }
        }
        if ( $exists and $isEnabled and $canLogin )
        {
            eZDebugSetting::writeDebug( 'kernel-user', $userRow, 'user row' );
            $user = new eZUser( $userRow );
            eZDebugSetting::writeDebug( 'kernel-user', $user, 'user' );
            $userID = $user->attribute( 'contentobject_id' );

            eZUser::updateLastVisit( $userID );
            eZUser::setCurrentlyLoggedInUser( $user, $userID );

            // Reset number of failed login attempts
            eZUser::setFailedLoginAttempts( $userID, 0 );

            return $user;
        }
        else if ( $textFileIni->variable( 'TextFileSettings', 'TextFileEnabled' ) == "true" )
        {
            $fileName =  $textFileIni->variable( 'TextFileSettings', 'FileName' );
            $filePath =  $textFileIni->variable( 'TextFileSettings', 'FilePath' );
            $defaultUserPlacement = $ini->variable( "UserSettings", "DefaultUserPlacement" );
            $separator = $textFileIni->variable( "TextFileSettings", "FileFieldSeparator" );
            $loginColumnNr = $textFileIni->variable( "TextFileSettings", "LoginAttribute" );
            $passwordColumnNr = $textFileIni->variable( "TextFileSettings", "PasswordAttribute" );
            $emailColumnNr = $textFileIni->variable( "TextFileSettings", "EmailAttribute" );
            $lastNameColumnNr = $textFileIni->variable( "TextFileSettings", "LastNameAttribute" );
            $firstNameColumnNr = $textFileIni->variable( "TextFileSettings", "FirstNameAttribute" );
            if ( $textFileIni->hasVariable( 'TextFileSettings', 'DefaultUserGroupType' ) )
            {
                $UserGroupType =  $textFileIni->variable( 'TextFileSettings', 'DefaultUserGroupType' );
                $UserGroup = $textFileIni->variable( 'TextFileSettings', 'DefaultUserGroup' );
            }

            // false: the group could not be read, the account stays where it is and a new one is not made
            $groupObject = array();
            if ( $UserGroupType != null )
            {
                if ( $UserGroupType == "name" )
                {
                    $groupName = $UserGroup;
                    $groupQuery = "SELECT ezcontentobject_tree.node_id
                                       FROM ezcontentobject, ezcontentobject_tree
                                       WHERE ezcontentobject.name='$groupName'
                                       AND ezcontentobject.id=ezcontentobject_tree.contentobject_id";
                    $groupObject = $db->arrayQuery( $groupQuery );

                    if ( $groupObject  )
                    {
                        $defaultUserPlacement = $groupObject[0]['node_id'];
                    }
                }
                else if ( $UserGroupType == "id" )
                {
                    $groupID = $UserGroup;
                    $groupQuery = "SELECT ezcontentobject_tree.node_id
                                           FROM ezcontentobject, ezcontentobject_tree
                                           WHERE ezcontentobject.id='$groupID'
                                           AND ezcontentobject.id=ezcontentobject_tree.contentobject_id";
                    $groupObject = $db->arrayQuery( $groupQuery );

                    if ( $groupObject  )
                    {
                        $defaultUserPlacement = $groupObject[0]['node_id'];
                    }
                }
            }

            if ( $filePath != "root" and $filePath != null  )
                $fileName = $filePath . "/" . $fileName;

            if ( file_exists( $fileName ) )
                $handle = fopen ( $fileName, "r");
            else
            {
                // Increase number of failed login attempts.
                if ( isset( $userID ) )
                    eZUser::setFailedLoginAttempts( $userID );

                return false;
            }

            while ( !feof( $handle ) )
            {
                $line = trim( fgets( $handle, 4096 ) );

                if ( $line === '' )
                    continue;

                if ( $separator == "tab" )
                    $userArray = explode( "\t", $line );
                else
                    $userArray = explode( $separator, $line );

                $uid = $userArray[$loginColumnNr-1];
                $email = $userArray[$emailColumnNr-1];
                $pass = $userArray[$passwordColumnNr-1];
                $firstName = $userArray[ $firstNameColumnNr-1];
                $lastName = $userArray[$lastNameColumnNr-1];
                if ( self::lineMatchesLogin( $login, $uid ) )
                {
                    if ( self::passwordMatches( $password, $pass ) )
                    {
                        $createNewUser = true;
                        $existUser = eZUser::fetchByName( $login );
                        if ( $existUser != null )
                        {
                            $createNewUser = false;
                        }
                        if ( $createNewUser && $groupObject === false )
                        {
                            eZDebug::writeError( 'The user group could not be read, no account is made.', __METHOD__ );
                            fclose( $handle );
                            return false;
                        }
                        if ( $createNewUser )
                        {
                            $userClassID = $ini->variable( "UserSettings", "UserClassID" );
                            $userCreatorID = $ini->variable( "UserSettings", "UserCreatorID" );
                            $defaultSectionID = $ini->variable( "UserSettings", "DefaultSectionID" );

                            $remoteID = "TextFile_" . $login;

                            $db->begin();
                            try
                            {

                                // The content object may already exist if this process has failed once before, before the eZUser object was created.
                                // Therefore we try to fetch the eZContentObject before instantiating it.
                                $contentObject = eZContentObject::fetchByRemoteID( $remoteID );
                                if ( !is_object( $contentObject ) )
                                {
                                    $class = eZContentClass::fetch( $userClassID );
                                    $contentObject = $class->instantiate( $userCreatorID, $defaultSectionID );
                                }

                                $contentObject->setAttribute( 'remote_id', $remoteID );
                                $contentObject->store();

                                $contentObjectID = $contentObject->attribute( 'id' );
                                $userID = $contentObjectID;
                                $nodeAssignment = eZNodeAssignment::create( array( 'contentobject_id' => $contentObjectID,
                                                                                   'contentobject_version' => 1,
                                                                                   'parent_node' => $defaultUserPlacement,
                                                                                   'is_main' => 1 ) );
                                $nodeAssignment->store();
                                $version = $contentObject->version( 1 );
                                $version->setAttribute( 'modified', time() );
                                $version->setAttribute( 'status', eZContentObjectVersion::STATUS_DRAFT );
                                $version->store();

                                $contentObjectID = $contentObject->attribute( 'id' );
                                $contentObjectAttributes = $version->contentObjectAttributes();

                                $contentObjectAttributes[0]->setAttribute( 'data_text', $firstName );
                                $contentObjectAttributes[0]->store();

                                $contentObjectAttributes[1]->setAttribute( 'data_text', $lastName );
                                $contentObjectAttributes[1]->store();

                                $user = eZUser::create( $userID );
                                $user->setAttribute( 'login', $login );
                                $user->setAttribute( 'email', $email );
                                $user->setAttribute( 'password_hash', "" );
                                $user->setAttribute( 'password_hash_type', self::PASSWORD_HASH_EMPTY );
                                $user->store();

                                $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $contentObjectID,
                                                                                                             'version' => 1 ) );

                            }
                            catch ( Throwable $e )
                            {
                                // nothing of a transaction that failed half way is committed by a later commit()
                                if ( $db->transactionCounter() > 0 )
                                    $db->rollback();
                                throw $e;
                            }
                            $db->commit();

                            // Sign in only after the publish was committed and left the account usable; the session
                            // is not changed inside the transaction. A refused account stays as the publish left it.
                            if ( !self::accountCanSignIn( $userID ) )
                            {
                                return self::refuseAccount( $handle, $userID );
                            }

                            eZUser::updateLastVisit( $userID );
                            eZUser::setCurrentlyLoggedInUser( $user, $userID );

                            // Reset number of failed login attempts
                            eZUser::setFailedLoginAttempts( $userID, 0 );

                            return $user;
                        }
                        else
                        {
                            // A disabled, locked or incomplete account is refused like in the standard handler,
                            // and is not updated from the text file
                            if ( !self::accountCanSignIn( $existUser->attribute( 'contentobject_id' ) ) )
                            {
                                return self::refuseAccount( $handle, $existUser->attribute( 'contentobject_id' ) );
                            }

                            $db->begin();
                            try
                            {

                                // Update user information
                                $userID = $existUser->attribute( 'contentobject_id' );
                                $contentObject = eZContentObject::fetch( $userID );

                                $parentNodeID = $contentObject->attribute( 'main_parent_node_id' );
                                $currentVersion = $contentObject->attribute( 'current_version' );

                                $version = $contentObject->attribute( 'current' );
                                $contentObjectAttributes = $version->contentObjectAttributes();

                                $contentObjectAttributes[0]->setAttribute( 'data_text', $firstName );
                                $contentObjectAttributes[0]->store();

                                $contentObjectAttributes[1]->setAttribute( 'data_text', $lastName );
                                $contentObjectAttributes[1]->store();

                                $existUser = eZUser::fetch(  $userID );
                                $existUser->setAttribute('email', $email );
                                $existUser->setAttribute('password_hash', "" );
                                $existUser->setAttribute('password_hash_type', self::PASSWORD_HASH_EMPTY );
                                $existUser->store();

                                if ( $groupObject !== false && $defaultUserPlacement != $parentNodeID )
                                {
                                    $newVersion = $contentObject->createNewVersion();
                                    $newVersion->assignToNode( $defaultUserPlacement, 1 );
                                    $newVersion->removeAssignment( $parentNodeID );
                                    $newVersionNr = $newVersion->attribute( 'version' );
                                    $operationResult = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => $userID,
                                                                                                                 'version' => $newVersionNr ) );
                                }

                                eZUser::updateLastVisit( $userID );
                                eZUser::setCurrentlyLoggedInUser( $existUser, $userID );

                                // Reset number of failed login attempts
                                eZUser::setFailedLoginAttempts( $userID, 0 );

                            }
                            catch ( Throwable $e )
                            {
                                // nothing of a transaction that failed half way is committed by a later commit()
                                if ( $db->transactionCounter() > 0 )
                                    $db->rollback();
                                throw $e;
                            }
                            $db->commit();

                            return $existUser;
                        }
                    }
                    else
                    {
                        // Increase number of failed login attempts.
                        if ( isset( $userID ) )
                            eZUser::setFailedLoginAttempts( $userID );

                        return false;
                    }
                }
            }
            fclose( $handle );
        }
        // Increase number of failed login attempts.
        if ( isset( $userID ) )
            eZUser::setFailedLoginAttempts( $userID );

        return false;
    }

    /**
     * Refuses a sign-in the text file accepted, the way a refused standard sign-in is handled: the login view
     * warns about the account, the failed attempt counts, and the session stays as it is.
     *
     * @param resource $handle the open text file
     * @param int $userID
     * @return false
     */
    private static function refuseAccount( $handle, $userID )
    {
        $GLOBALS['eZFailedLoginAttemptUserID'] = $userID;
        eZUser::setFailedLoginAttempts( $userID );
        eZDebug::writeWarning( "User $userID is disabled, locked or has no account settings; text file sign-in refused", __METHOD__ );
        fclose( $handle );
        return false;
    }
}

?>
