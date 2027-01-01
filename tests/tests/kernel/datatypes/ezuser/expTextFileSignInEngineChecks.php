<?php
/**
 * Signing in through a text file (textfile.ini), the checks that run on every engine the same way: SQLite in process
 * (expTextFileSignInSqliteTest) and MongoDB (expTextFileSignInMongoDBTest). Each gives a connection with the kernel
 * schema and the clean data. No directory server is needed.
 *
 *  TS-1 an account with a password stored in the database signs in through the text file handler and through the LDAP
 *       handler, without a line in the file and without a directory; a wrong password does not
 *  TS-2 a line of the file signs in: the first time it makes the account, in the group of textfile.ini; the next time
 *       the same account is used and takes over the e-mail address of the file; a wrong password and an unknown login
 *       do not sign in and make no account
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 2 ) . '/classes/migration/expMigrationRunnerEngineChecks.php';

trait expTextFileSignInEngineChecks
{
    use expMigrationRunnerEngineChecks;

    /** The settings of the handlers; the text file is in a directory of the test. */
    protected function signInBegin()
    {
        foreach ( array( 'TextFileEnabled' => 'true', 'FileName' => 'users.csv', 'FilePath' => $this->runnerDir(),
                         'FileFieldSeparator' => ',', 'DefaultUserGroupType' => 'id', 'DefaultUserGroup' => '12',
                         'LoginAttribute' => '1', 'EmailAttribute' => '2', 'PasswordAttribute' => '3',
                         'FirstNameAttribute' => '4', 'LastNameAttribute' => '5' ) as $name => $value )
            ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', $name, $value );
        ezpINIHelper::setINISetting( 'ldap.ini', 'LDAPSettings', 'LDAPEnabled', 'false' );
        ezpINIHelper::setINISetting( 'site.ini', 'UserSettings', 'MaxNumberOfFailedLogin', '0' );
        $this->signInFile( 'ts-file@example.invalid' );
        $admin = eZUser::fetch( 14 );
        $admin->setAttribute( 'password_hash_type', eZUser::hashType() );
        $admin->setAttribute( 'password_hash', eZUser::createHash( $admin->attribute( 'login' ), 'ts-local', eZUser::site(), eZUser::hashType() ) );
        $admin->store();
    }

    protected function signInEnd()
    {
        eZUser::logoutCurrent();
        ezpINIHelper::restoreINISettings();
        unset( $GLOBALS['eZFailedLoginAttemptUserID'] );
    }

    private function signInFile( $email )
    {
        file_put_contents( $this->runnerDir() . '/users.csv', "ts-other,ts-other@example.invalid,ts-pass,Other,Line\nts-file,$email,ts-pass,Text,File\n" );
    }

    /**
     * @param string $handler textfile or LDAP
     * @return int|false the id of the account that is signed in afterwards
     */
    private function signIn( $handler, $login, $password )
    {
        eZUser::logoutCurrent();
        $class = eZUserLoginHandler::instance( $handler );
        $user = $class->loginUser( $login, $password, eZUser::AUTHENTICATE_LOGIN );
        if ( !$user instanceof eZUser )
        {
            $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID(), 'nobody is signed in' );
            return false;
        }
        $this->assertSame( (int)$user->attribute( 'contentobject_id' ), (int)eZUser::currentUserID() );
        return (int)$user->attribute( 'contentobject_id' );
    }

    /** TS-1 */
    public function testAnAccountWithAStoredPasswordSignsIn()
    {
        $login = eZUser::fetch( 14 )->attribute( 'login' );
        foreach ( array( 'textfile', 'LDAP' ) as $handler )
        {
            $this->assertSame( 14, $this->signIn( $handler, $login, 'ts-local' ), $handler );
            $this->assertFalse( $this->signIn( $handler, $login, 'ts-wrong' ), $handler );
            // MongoDB compares the letter case itself: any spelling fits, as with the standard sign-in
            if ( eZDB::instance()->databaseName() === 'mongo' )
                $this->assertSame( 14, $this->signIn( $handler, strtoupper( $login ), 'ts-local' ), $handler );
        }
    }

    /** TS-2 */
    public function testALineOfTheFileSignsIn()
    {
        // the tests of a class may share one database
        $left = eZUser::fetchByName( 'ts-file' );
        if ( $left )
        {
            eZContentObject::fetch( $left->attribute( 'contentobject_id' ) )->purge();
            eZContentObject::clearCache();
        }
        $accounts = (int)eZPersistentObject::count( eZUser::definition() );
        $this->assertFalse( $this->signIn( 'textfile', 'ts-file', 'ts-wrong' ) );
        $this->assertFalse( $this->signIn( 'textfile', 'ts-nobody', 'ts-pass' ) );
        $this->assertSame( $accounts, (int)eZPersistentObject::count( eZUser::definition() ) );

        $id = $this->signIn( 'textfile', 'ts-file', 'ts-pass' );
        $this->assertIsInt( $id );
        $object = eZContentObject::fetch( $id );
        $this->assertSame( 'Text File', $object->attribute( 'name' ) );
        $this->assertSame( eZContentObject::STATUS_PUBLISHED, (int)$object->attribute( 'status' ) );
        $group = eZContentObject::fetch( 12 );
        $this->assertSame( (int)$group->attribute( 'main_node_id' ), (int)$object->attribute( 'main_parent_node_id' ) );
        $this->assertSame( 'ts-file@example.invalid', eZUser::fetch( $id )->attribute( 'email' ) );

        $this->signInFile( 'ts-new@example.invalid' );
        eZContentObject::clearCache();
        $this->assertSame( $id, $this->signIn( 'textfile', 'ts-file', 'ts-pass' ), 'the same account' );
        $this->assertSame( 'ts-new@example.invalid', eZUser::fetch( $id )->attribute( 'email' ) );
        $this->assertSame( $accounts + 1, (int)eZPersistentObject::count( eZUser::definition() ) );
        $this->assertFalse( $this->signIn( 'textfile', 'ts-file', 'ts-wrong' ) );
    }
}
