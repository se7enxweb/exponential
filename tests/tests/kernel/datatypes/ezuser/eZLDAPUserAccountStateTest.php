<?php
/**
 * File containing the eZLDAPUserAccountStateTest class
 *
 * The LDAP login handler against a fake directory server (data/fake_ldap_server.php) on the loopback interface.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZLDAPUserAccountStateTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false; // If true, user object publishing fails

    private $directory;

    public function setUp(): void
    {
        parent::setUp();
        if ( !extension_loaded( 'ldap' ) || !function_exists( 'proc_open' ) )
        {
            $this->markTestSkipped( 'The ldap extension or proc_open() is not available' );
        }
    }

    public function tearDown(): void
    {
        ezpLoopbackServer::stop( $this->directory );
        $this->directory = null;
        ezpINIHelper::restoreINISettings();
        eZUser::logoutCurrent();
        parent::tearDown();
    }

    /**
     * Starts the fake directory with one entry and points ldap.ini at it.
     */
    private function startDirectory( array $attributes )
    {
        $socket = stream_socket_server( 'tcp://127.0.0.1:0' );
        $port = (int)substr( strrchr( stream_socket_get_name( $socket, false ), ':' ), 1 );
        fclose( $socket );

        $entry = json_encode( array( 'dn' => 'uid=' . $attributes['uid'][0] . ',dc=example,dc=invalid',
                                     'attributes' => $attributes ) );
        $this->directory = ezpLoopbackServer::start( array( PHP_BINARY, __DIR__ . '/data/fake_ldap_server.php',
                                                            (string)$port, $entry ) );

        $deadline = microtime( true ) + 5;
        $up = false;
        while ( !$up && microtime( true ) < $deadline )
        {
            $probe = @stream_socket_client( 'tcp://127.0.0.1:' . $port, $errno, $errstr, 1 );
            if ( $probe )
            {
                fclose( $probe );
                $up = true;
            }
            else
            {
                usleep( 50000 );
            }
        }
        $this->assertTrue( $up, 'The fake directory did not start' );

        $settings = array( 'LDAPEnabled' => 'true',
                           'LDAPServer' => '127.0.0.1',
                           'LDAPPort' => $port,
                           'LDAPVersion' => 3,
                           'LDAPFollowReferrals' => 0,
                           'LDAPBaseDn' => 'dc=example,dc=invalid',
                           'LDAPBindUser' => '',
                           'LDAPBindPassword' => '',
                           'LDAPEqualSign' => '--',
                           'LDAPSearchScope' => 'sub',
                           'LDAPSearchFilters' => array(),
                           'LDAPLoginAttribute' => 'uid',
                           'LDAPFirstNameAttribute' => 'givenname',
                           'LDAPLastNameAttribute' => 'sn',
                           'LDAPEmailAttribute' => 'mail',
                           'LDAPUserGroupAttributeType' => '',
                           'LDAPUserGroupType' => '',
                           'LDAPDebugTrace' => 'disabled' );
        // Without a limit setFailedLoginAttempts() does nothing, and no counter is kept
        ezpINIHelper::setINISetting( 'site.ini', 'UserSettings', 'MaxNumberOfFailedLogin', 3 );
        foreach ( $settings as $name => $value )
        {
            ezpINIHelper::setINISetting( 'ldap.ini', 'LDAPSettings', $name, $value );
        }
    }

    private function signIn( $login, $password )
    {
        return eZUserLoginHandler::instance( 'LDAP' )->loginUser( $login, $password );
    }

    public function testEnabledAccountSignsIn()
    {
        $this->startDirectory( array( 'uid' => array( 'x1-ldap-a' ),
                                      'givenname' => array( 'Xone' ),
                                      'sn' => array( 'Ldap' ),
                                      'mail' => array( 'x1-ldap-a@example.invalid' ) ) );

        $user = $this->signIn( 'x1-ldap-a', 'any' );
        $this->assertInstanceOf( 'eZUser', $user );
        $id = (int)$user->attribute( 'contentobject_id' );
        $setting = eZUserSetting::fetch( $id );
        $this->assertNotNull( $setting );
        $this->assertTrue( (bool)$setting->attribute( 'is_enabled' ) );

        eZUser::logoutCurrent();
        eZUser::setFailedLoginAttempts( $id, 2, true );

        $user = $this->signIn( 'x1-ldap-a', 'any' );
        $this->assertInstanceOf( 'eZUser', $user );
        $this->assertSame( $id, (int)eZUser::currentUserID() );
        $this->assertSame( 0, (int)eZUser::failedLoginAttemptsByUserID( $id ) );
    }

    /**
     * Creates the account with a first sign-in and returns its id; the session is anonymous again afterwards.
     */
    private function createAccount( $login )
    {
        $this->startDirectory( array( 'uid' => array( $login ),
                                      'givenname' => array( 'Xone' ),
                                      'sn' => array( 'Ldap' ),
                                      'mail' => array( $login . '@example.invalid' ) ) );
        $user = $this->signIn( $login, 'any' );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::logoutCurrent();
        return (int)$user->attribute( 'contentobject_id' );
    }

    private function storedEmail( $id )
    {
        $rows = eZDB::instance()->arrayQuery( "SELECT email FROM ezuser WHERE contentobject_id=" . (int)$id );
        return $rows[0]['email'];
    }

    public function testDisabledAccountIsRefused()
    {
        $id = $this->createAccount( 'x1-ldap-b' );
        eZDB::instance()->query( "UPDATE ezuser SET email='x1-ldap-b-local@example.invalid' WHERE contentobject_id=$id" );
        $setting = eZUserSetting::fetch( $id );
        $setting->setAttribute( 'is_enabled', 0 );
        $setting->store();

        $this->assertFalse( $this->signIn( 'x1-ldap-b', 'any' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        $this->assertSame( 'x1-ldap-b-local@example.invalid', $this->storedEmail( $id ) );
    }

    public function testLockedAccountIsRefused()
    {
        $id = $this->createAccount( 'x1-ldap-c' );
        eZUser::setFailedLoginAttempts( $id, 4, true );

        $this->assertFalse( $this->signIn( 'x1-ldap-c', 'any' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        $this->assertSame( 5, (int)eZUser::failedLoginAttemptsByUserID( $id ) );
    }

    public function testAccountWithoutSettingsRowIsRefused()
    {
        $id = $this->createAccount( 'x1-ldap-d' );
        $db = eZDB::instance();
        $db->query( "DELETE FROM ezuser_setting WHERE user_id=$id" );

        // Through the directory
        $this->assertFalse( $this->signIn( 'x1-ldap-d', 'any' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );

        // With the password of a local hash
        $hashType = eZUser::hashType();
        $hash = $db->escapeString( eZUser::createHash( 'x1-ldap-d', 'x1-local', eZUser::site(), $hashType ) );
        $db->query( "UPDATE ezuser SET password_hash='$hash', password_hash_type='$hashType' WHERE contentobject_id=$id" );
        $this->assertFalse( $this->signIn( 'x1-ldap-d', 'x1-local' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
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
        $id = $this->createAccount( 'x1-ldap-e' );
        $this->useLegacyHash( $id );

        list( $queries, $user ) = $this->capturingQueries( function () {
            return $this->signIn( 'x1-ldap-e', 'S3cret!x' );
        } );
        $this->assertNoQueryCarries( $queries, 'S3cret!x' );
        $this->assertInstanceOf( 'eZUser', $user );
    }

    public function testLegacyHashIsNotCheckedLocally()
    {
        $id = $this->createAccount( 'x1-ldap-f' );
        $this->useLegacyHash( $id, "any" );

        // Directory off: the local hash does not decide
        ezpINIHelper::setINISetting( 'ldap.ini', 'LDAPSettings', 'LDAPEnabled', 'false' );
        $this->assertFalse( $this->signIn( 'x1-ldap-f', 'any' ) );
        $this->assertSame( (int)eZUser::anonymousId(), (int)eZUser::currentUserID() );
        ezpINIHelper::setINISetting( 'ldap.ini', 'LDAPSettings', 'LDAPEnabled', 'true' );

        // The directory decides
        $this->assertInstanceOf( 'eZUser', $this->signIn( 'x1-ldap-f', 'any' ) );
    }
}
