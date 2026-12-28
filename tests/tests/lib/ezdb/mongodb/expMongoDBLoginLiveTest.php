<?php
/**
 * Signing in on MongoDB finds a login in any letter case, as on the SQL engines (eZUser::_loginUser()):
 *
 *  LI-1  two accounts whose logins differ only in case: each password signs in its own account, whatever the spelling;
 *        with one password for both the exact spelling decides
 *  LI-2  the same for the e-mail address, only where signing in with it is allowed
 *  LI-3  a disabled, locked or unpublished account does not get in with another spelling, and a failed attempt with
 *        another spelling counts; of two accounts the one spelled as typed counts
 *  LI-4  a pattern typed as a login finds nobody
 *
 * Needs a MongoDB server: EXP_TEST_MONGO_URI (a mongodb:// connection string). Everything is written to a database of its
 * own, which is dropped afterwards.
 *
 * Run: php vendor/bin/phpunit --testsuite mongodb-live --group mongodb-live --filter expMongoDBLoginLiveTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group mongodb-live
 */

/** The password check of a sign-in, without the session of one */
class expMongoDBLoginUser extends eZUser
{
    /** @return int|false the id of the account signed in */
    public static function attempt( $login, $password, $match = eZUser::AUTHENTICATE_LOGIN )
    {
        $user = self::_loginUser( $login, $password, $match );
        if ( is_object( $user ) )
            return (int)$user->attribute( 'contentobject_id' );
        self::loginFailed( $user, $login );
        return false;
    }
}

#[\PHPUnit\Framework\Attributes\Group('mongodb-live')]
class expMongoDBLoginLiveTest extends PHPUnit\Framework\TestCase
{
    /** @var expMongoDB|null */
    private $db = null;

    /** @var array|null */
    private $savedGlobal = null;

    /** @var array */
    private $savedSettings = array();

    protected function setUp(): void
    {
        $uri = trim( (string)getenv( 'EXP_TEST_MONGO_URI' ) );
        if ( !extension_loaded( 'mongodb' ) || $uri === '' )
            $this->markTestSkipped( 'needs the PHP extension mongodb and EXP_TEST_MONGO_URI (a mongodb:// connection string)' );
        $parts = parse_url( $uri );
        $this->savedGlobal = array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : array();
        $this->db = new expMongoDB( array( 'server' => $parts['host'], 'port' => isset( $parts['port'] ) ? $parts['port'] : 27017,
                                           'user' => isset( $parts['user'] ) ? rawurldecode( $parts['user'] ) : '',
                                           'password' => isset( $parts['pass'] ) ? rawurldecode( $parts['pass'] ) : '',
                                           'database' => 'exp_test_li_' . getmypid(),
                                           'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                           'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                           'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                           'use_persistent_connection' => false, 'show_errors' => false ) );
        if ( !$this->db->IsConnected )
            $this->markTestSkipped( 'Cannot connect to MongoDB' );
        $this->db->getClient()->dropDatabase( $this->db->DB );
        eZDB::setInstance( $this->db );
        $ini = eZINI::instance();
        foreach ( array( 'MaxNumberOfFailedLogin' => '3', 'UpdateHash' => 'false', 'TrustedIPList' => array() ) as $name => $value )
        {
            $this->savedSettings[$name] = $ini->hasVariable( 'UserSettings', $name ) ? $ini->variable( 'UserSettings', $name ) : null;
            $ini->setVariable( 'UserSettings', $name, $value );
        }
        // the later spelling has the lower id: the order of the ids must not decide
        $this->account( 902, 'admin', 'small', 'info@example.org' );
        $this->account( 901, 'Admin', 'large', 'Info@Example.org' );
        $this->account( 903, "m\u{fc}ller", 'mill', 'mill@example.org' );
        $this->account( 904, 'a.b', 'dot', 'dot@example.org' );
    }

    protected function tearDown(): void
    {
        if ( $this->savedGlobal === null )
            return;
        foreach ( $this->savedSettings as $name => $value )
            if ( $value !== null )
                eZINI::instance()->setVariable( 'UserSettings', $name, $value );
        if ( $this->db && $this->db->IsConnected )
            $this->db->getClient()->dropDatabase( $this->db->DB );
        if ( $this->savedGlobal )
            $GLOBALS['eZDBGlobalInstance'] = $this->savedGlobal[0];
        else
            unset( $GLOBALS['eZDBGlobalInstance'] );
    }

    private function account( $id, $login, $password, $email, $enabled = 1, $status = 1 )
    {
        // this hash is made of the login too: it fits only when it is checked with the stored spelling
        $hash = eZUser::createHash( $login, $password, eZUser::site(), eZUser::PASSWORD_HASH_MD5_USER );
        $this->db->insert( 'ezcontentobject', array( 'id' => $id, 'status' => $status, 'name' => $login ) );
        $this->db->insert( 'ezuser', array( 'contentobject_id' => $id, 'login' => $login, 'email' => $email, 'password_hash' => $hash,
                                            'password_hash_type' => eZUser::PASSWORD_HASH_MD5_USER ) );
        $this->db->insert( 'ezuser_setting', array( 'user_id' => $id, 'is_enabled' => $enabled, 'max_login' => 0 ) );
    }

    /** LI-1 */
    public function testEachPasswordSignsInItsOwnAccount()
    {
        $this->assertSame( 902, expMongoDBLoginUser::attempt( 'admin', 'small' ) );
        $this->assertSame( 901, expMongoDBLoginUser::attempt( 'Admin', 'large' ) );
        $this->assertSame( 901, expMongoDBLoginUser::attempt( 'admin', 'large' ) );
        $this->assertSame( 902, expMongoDBLoginUser::attempt( 'Admin', 'small' ) );
        $this->assertSame( 902, expMongoDBLoginUser::attempt( 'ADMIN', 'small' ) );
        $this->assertSame( 901, expMongoDBLoginUser::attempt( 'ADMIN', 'large' ) );
        foreach ( array( 'admin', 'Admin', 'ADMIN' ) as $login )
            $this->assertFalse( expMongoDBLoginUser::attempt( $login, 'wrong' ), $login );
        $this->assertSame( 903, expMongoDBLoginUser::attempt( "M\u{dc}LLER", 'mill' ) );
        $this->assertFalse( expMongoDBLoginUser::attempt( 'nobody', 'small' ) );
    }

    /** LI-1 */
    public function testTheExactSpellingDecidesBetweenEqualPasswords()
    {
        $this->account( 911, 'Twin', 'same', 'twin1@example.org' );
        $this->account( 912, 'twin', 'same', 'twin2@example.org' );
        $this->assertSame( 911, expMongoDBLoginUser::attempt( 'Twin', 'same' ) );
        $this->assertSame( 912, expMongoDBLoginUser::attempt( 'twin', 'same' ) );
        $this->assertSame( 911, expMongoDBLoginUser::attempt( 'TWIN', 'same' ), 'no exact spelling: the lower id, always' );
    }

    /** LI-2 */
    public function testTheEmailAddressFitsInAnyCaseWhereItIsAllowed()
    {
        $both = eZUser::AUTHENTICATE_LOGIN | eZUser::AUTHENTICATE_EMAIL;
        $this->assertSame( 902, expMongoDBLoginUser::attempt( 'INFO@EXAMPLE.ORG', 'small', $both ) );
        $this->assertSame( 901, expMongoDBLoginUser::attempt( 'INFO@EXAMPLE.ORG', 'large', $both ) );
        $this->assertSame( 903, expMongoDBLoginUser::attempt( 'Mill@Example.org', 'mill', eZUser::AUTHENTICATE_EMAIL ) );
        $this->assertFalse( expMongoDBLoginUser::attempt( 'mill@example.org', 'mill' ), 'only the login is allowed' );
    }

    /** LI-3 */
    public function testADisabledOrUnpublishedAccountStaysOutInEverySpelling()
    {
        $this->account( 921, 'closed', 'pass', 'closed@example.org', 0 );
        $this->account( 922, 'draft', 'pass', 'draft@example.org', 1, 0 );
        foreach ( array( 'closed', 'Closed', 'CLOSED', 'draft', 'Draft', 'DRAFT' ) as $login )
            $this->assertFalse( expMongoDBLoginUser::attempt( $login, 'pass' ), $login );
        // the right password of a disabled account does not open the other one
        $this->account( 923, 'Closed', 'other', 'other@example.org' );
        $this->assertFalse( expMongoDBLoginUser::attempt( 'Closed', 'pass' ) );
        $this->assertSame( 923, expMongoDBLoginUser::attempt( 'closed', 'other' ) );
    }

    /** LI-3 */
    public function testAFailedAttemptCountsAndTheLockHoldsInEverySpelling()
    {
        $this->account( 931, 'member', 'pass', 'member@example.org' );
        foreach ( array( 'MEMBER', 'Member', 'member', 'mEMBER' ) as $count => $login )
        {
            $this->assertFalse( expMongoDBLoginUser::attempt( $login, 'wrong' ) );
            $this->assertSame( $count + 1, eZUser::failedLoginAttemptsByUserID( 931 ), $login );
        }
        foreach ( array( 'member', 'Member', 'MEMBER' ) as $login )
            $this->assertFalse( expMongoDBLoginUser::attempt( $login, 'pass' ), "$login is locked" );
    }

    /** LI-3 */
    public function testWrongPasswordsLockTheAccountSpelledAsTyped()
    {
        for ( $i = 1; $i <= 4; $i++ )
        {
            $this->assertFalse( expMongoDBLoginUser::attempt( 'admin', 'wrong' ) );
            $this->assertSame( array( $i, 0 ), $this->failedAttempts() );
        }
        $this->assertFalse( expMongoDBLoginUser::attempt( 'admin', 'small' ), 'admin is locked' );
        $this->assertFalse( expMongoDBLoginUser::attempt( 'ADMIN', 'small' ), 'admin is locked in every spelling' );
        $this->assertSame( 901, expMongoDBLoginUser::attempt( 'Admin', 'large' ), 'Admin is not locked' );
    }

    /** LI-3 */
    public function testWithoutAnExactSpellingTheFirstAccountCounts()
    {
        $this->assertFalse( expMongoDBLoginUser::attempt( 'ADMIN', 'wrong' ) );
        $this->assertSame( array( 0, 1 ), $this->failedAttempts() );
        $this->assertFalse( expMongoDBLoginUser::attempt( 'Admin', 'wrong' ) );
        $this->assertSame( array( 0, 2 ), $this->failedAttempts() );
    }

    /** @return int[] the failed attempts of admin (902) and Admin (901) */
    private function failedAttempts()
    {
        return array( eZUser::failedLoginAttemptsByUserID( 902 ), eZUser::failedLoginAttemptsByUserID( 901 ) );
    }

    /** LI-4 */
    public function testAPatternTypedAsALoginFindsNobody()
    {
        foreach ( array( '.*', '.+', '^admin$', 'admin|a.b', 'a.*', '[a-z]+', '\\w+', '(admin)', 'adm', 'dmin', 'admin.', "admin\n", '(?i)admin', '\\Eadmin', '$ne', '{"$gt":""}', '/admin/i', '*', '(' ) as $login )
            foreach ( array( 'small', 'large', 'dot' ) as $password )
                $this->assertFalse( expMongoDBLoginUser::attempt( $login, $password ), json_encode( $login ) );
        $this->account( 941, 'aXb', 'dot', 'x@example.org' );
        $this->assertSame( 904, expMongoDBLoginUser::attempt( 'A.B', 'dot' ), 'a dot is a dot' );
        $this->account( 942, '(c)*[d]+', 'odd', 'odd@example.org' );
        $this->assertSame( 942, expMongoDBLoginUser::attempt( '(C)*[D]+', 'odd' ) );
    }
}
