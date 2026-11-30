<?php
/**
 * File containing the eZTextFileUserAccountStateTest class
 *
 * The text-file login handler and the state of the account it signs in, with a text file of its own in a temporary
 * directory.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZTextFileUserAccountStateTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false; // If true, user object publishing fails

    private $directory;

    public function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'x1-textfile-' . getmypid() . '-' . uniqid();
        mkdir( $this->directory );

        // Without a limit setFailedLoginAttempts() does nothing, and no counter is kept
        ezpINIHelper::setINISetting( 'site.ini', 'UserSettings', 'MaxNumberOfFailedLogin', 3 );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'TextFileEnabled', 'true' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'FileName', 'users.csv' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'FilePath', $this->directory );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'FileFieldSeparator', ',' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'DefaultUserGroupType', 'id' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'DefaultUserGroup', '13' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'LoginAttribute', '1' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'PasswordAttribute', '3' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'FirstNameAttribute', '4' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'LastNameAttribute', '5' );
        ezpINIHelper::setINISetting( 'textfile.ini', 'TextFileSettings', 'EmailAttribute', '2' );
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        eZUser::logoutCurrent();
        unset( $GLOBALS['eZFailedLoginAttemptUserID'] );
        foreach ( glob( $this->directory . DIRECTORY_SEPARATOR . '*' ) ?: array() as $file )
        {
            unlink( $file );
        }
        rmdir( $this->directory );
        parent::tearDown();
    }

    private function writeAccount( $login )
    {
        file_put_contents( $this->directory . DIRECTORY_SEPARATOR . 'users.csv',
                           "$login,$login@example.invalid,x1-pass,Xone,Text\n" );
    }

    private function signIn( $login )
    {
        return eZUserLoginHandler::instance( 'textfile' )->loginUser( $login, 'x1-pass' );
    }

    /**
     * Creates the account with a first sign-in and returns its id; the session is anonymous again afterwards.
     */
    private function createAccount( $login )
    {
        $this->writeAccount( $login );
        $user = $this->signIn( $login );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::logoutCurrent();
        return (int)$user->attribute( 'contentobject_id' );
    }

    private function storedEmail( $id )
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT email FROM ezuser WHERE contentobject_id=" . (int)$id );
        return $rows[0]['email'];
    }

    public function testFirstSignInStaysSignedIn()
    {
        $this->writeAccount( 'x1-text-a' );

        $user = $this->signIn( 'x1-text-a' );
        $this->assertInstanceOf( 'eZUser', $user );
        $id = (int)$user->attribute( 'contentobject_id' );
        $this->assertSame( $id, (int)eZUser::currentUserID() );
        $this->assertSame( 0, (int)eZUser::failedLoginAttemptsByUserID( $id ) );
    }

    public function testNewAccountLeftDisabledIsRefused()
    {
        // The handler reuses a content object with this remote id, which gives the test the id of the new account
        // before the sign-in: a pending account key makes the publish write a disabled settings row.
        $class = eZContentClass::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'UserClassID' ) );
        $object = $class->instantiate( (int)eZINI::instance()->variable( 'UserSettings', 'UserCreatorID' ),
                                       (int)eZINI::instance()->variable( 'UserSettings', 'DefaultSectionID' ) );
        $object->setAttribute( 'remote_id', 'TextFile_x1-text-b' );
        $object->store();
        $id = (int)$object->attribute( 'id' );
        eZUserSetting::create( $id, 0 )->store();

        $this->writeAccount( 'x1-text-b' );
        $this->assertFalse( $this->signIn( 'x1-text-b' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        $this->assertSame( $id, (int)$GLOBALS['eZFailedLoginAttemptUserID'] );

        // The account stays as the publish left it
        $setting = eZUserSetting::fetch( $id );
        $this->assertNotNull( $setting );
        $this->assertFalse( (bool)$setting->attribute( 'is_enabled' ) );
    }

    public function testDisabledAccountIsRefused()
    {
        $id = $this->createAccount( 'x1-text-c' );
        eZDB::instance()->query( "UPDATE ezuser SET email='x1-text-c-local@example.invalid' WHERE contentobject_id=$id" );
        $setting = eZUserSetting::fetch( $id );
        $setting->setAttribute( 'is_enabled', 0 );
        $setting->store();

        $this->assertFalse( $this->signIn( 'x1-text-c' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        $this->assertSame( $id, (int)$GLOBALS['eZFailedLoginAttemptUserID'] );
        $this->assertSame( 'x1-text-c-local@example.invalid', $this->storedEmail( $id ) );
    }

    public function testLockedAccountIsRefused()
    {
        $id = $this->createAccount( 'x1-text-d' );
        eZUser::setFailedLoginAttempts( $id, 4, true );

        $this->assertFalse( $this->signIn( 'x1-text-d' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        $this->assertSame( 5, (int)eZUser::failedLoginAttemptsByUserID( $id ) );
    }

    public function testEnabledAccountSignsIn()
    {
        $id = $this->createAccount( 'x1-text-e' );
        eZUser::setFailedLoginAttempts( $id, 2, true );

        $this->assertInstanceOf( 'eZUser', $this->signIn( 'x1-text-e' ) );
        $this->assertSame( $id, (int)eZUser::currentUserID() );
        $this->assertSame( 0, (int)eZUser::failedLoginAttemptsByUserID( $id ) );
    }

    /**
     * Runs $callback with every query of the connection kept by eZDebug and returns the queries and the result.
     */
    private function capturingQueries( $callback )
    {
        $db = eZDB::instance();
        $debug = eZDebug::instance();
        $oldEnabled = isset( $GLOBALS['eZDebugEnabled'] ) ? $GLOBALS['eZDebugEnabled'] : null;
        $oldOutput = $debug->MessageOutput;
        $oldStrings = $debug->DebugStrings;
        $oldSql = $db->OutputSQL;
        $GLOBALS['eZDebugEnabled'] = true;
        $debug->MessageOutput = eZDebug::OUTPUT_MESSAGE_STORE;
        $debug->DebugStrings = array();
        $db->setIsSQLOutputEnabled( true );
        try
        {
            $result = $callback();
            $queries = array();
            foreach ( $debug->DebugStrings as $message )
            {
                $queries[] = $message['String'];
            }
        }
        finally
        {
            $db->setIsSQLOutputEnabled( $oldSql );
            $debug->DebugStrings = $oldStrings;
            $debug->MessageOutput = $oldOutput;
            if ( $oldEnabled === null )
                unset( $GLOBALS['eZDebugEnabled'] );
            else
                $GLOBALS['eZDebugEnabled'] = $oldEnabled;
        }
        return array( $queries, $result );
    }

    private function assertNoQueryCarries( array $queries, $password )
    {
        $this->assertNotEmpty( $queries, 'No query was captured' );
        foreach ( $queries as $query )
        {
            $this->assertStringNotContainsString( $password, $query );
            $this->assertStringNotContainsString( 'PASSWORD(', $query );
        }
    }

    private function useLegacyHash( $id, $password = 'x1-unused' )
    {
        $db = eZDB::instance();
        $hash = '*' . strtoupper( sha1( sha1( $password, true ) ) );
        $db->query( "UPDATE ezuser SET password_hash='$hash', password_hash_type=" . eZUser::PASSWORD_HASH_MYSQL
                    . " WHERE contentobject_id=$id" );
    }

    public function testNoQueryCarriesThePassword()
    {
        $id = $this->createAccount( 'x1-text-f' );
        $this->useLegacyHash( $id );
        file_put_contents( $this->directory . DIRECTORY_SEPARATOR . 'users.csv',
                           "x1-text-f,x1-text-f@example.invalid,S3cret!x,Xone,Text\n" );

        list( $queries, $user ) = $this->capturingQueries( function () {
            return eZUserLoginHandler::instance( 'textfile' )->loginUser( 'x1-text-f', 'S3cret!x' );
        } );
        $this->assertNoQueryCarries( $queries, 'S3cret!x' );
        $this->assertInstanceOf( 'eZUser', $user );
    }

    public function testLegacyHashIsNotCheckedLocally()
    {
        $id = $this->createAccount( 'x1-text-g' );
        $this->useLegacyHash( $id, "x1-other" );

        // The text file has another password: the local hash does not decide
        $this->assertFalse( eZUserLoginHandler::instance( 'textfile' )->loginUser( 'x1-text-g', 'x1-other' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );

        // The text file decides
        $this->assertInstanceOf( 'eZUser', $this->signIn( 'x1-text-g' ) );
        $this->assertSame( $id, (int)eZUser::currentUserID() );
    }
}
