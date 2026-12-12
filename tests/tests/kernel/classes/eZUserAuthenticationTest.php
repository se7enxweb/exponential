<?php
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * File containing the eZUserAuthenticationTest class
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package tests
 */

class eZUserAuthenticationTest extends ezpTestCase
{
    protected $backupGlobals = false;

    /**
     * Unit test for eZUser::createHash()
     */
    #[DataProvider('hashDataProvider')]
    public function testCreateHash( $user, $password, $site, $type, $hash, $expected )
    {
        $this->assertSame( $expected, eZUser::createHash( $user, $password, $site, $type, $hash ) );
    }

    /**
     * Unit test for eZUser::authenticateHash()
     */
    #[DataProvider('hashDataProvider')]
    public function testAuthenticateHashSuccess( $user, $password, $site, $type, $hash, $expected )
    {
        $this->assertTrue( eZUser::authenticateHash( $user, $password, $site, $type, $expected ) );
    }

    /**
     * Unit test for eZUser::authenticateHash()
     */
    #[DataProvider('hashDataProviderFail')]
    public function testAuthenticateHashFail( $user, $password, $site, $type, $hash, $expected )
    {
        $this->assertFalse( eZUser::authenticateHash( $user, $password, $site, $type, $expected ) );
    }

    /**
     * eZUser::loginMatchSQL(): MySQL and MariaDB keep the plain comparison (their collation ignores case and the
     * index on login is used); every other engine compares LOWER() of both sides, so a sign-in with other capitals
     * than the stored login or e-mail address finds the account after a move to PostgreSQL.
     */
    public function testLoginMatchSQLIgnoresCaseOnEveryEngine()
    {
        $db = static function ( $name )
        {
            return new class( $name ) {
                private $name;
                public function __construct( $name ) { $this->name = $name; }
                public function databaseName() { return $this->name; }
            };
        };
        $this->assertSame( "login='Admin'", eZUser::loginMatchSQL( 'login', 'Admin', $db( 'mysql' ) ) );
        $this->assertSame( "email='A@B.example'", eZUser::loginMatchSQL( 'email', 'A@B.example', $db( 'mysql' ) ) );
        $this->assertSame( "LOWER( login ) = LOWER( 'Admin' )", eZUser::loginMatchSQL( 'login', 'Admin', $db( 'postgresql' ) ) );
        $this->assertSame( "LOWER( email ) = LOWER( 'A@B.example' )", eZUser::loginMatchSQL( 'email', 'A@B.example', $db( 'postgresql' ) ) );
        $this->assertSame( "LOWER( login ) = LOWER( 'x' )", eZUser::loginMatchSQL( 'login', 'x', $db( 'sqlite' ) ) );
        $this->assertSame( "LOWER( login ) = LOWER( 'x' )", eZUser::loginMatchSQL( 'login', 'x', $db( 'oracle' ) ) );
        // only the two columns: anything else is the login column
        $this->assertSame( "LOWER( login ) = LOWER( 'x' )", eZUser::loginMatchSQL( 'password_hash', 'x', $db( 'postgresql' ) ) );
    }

    /**
     * Data provider for successful hash creation/authentication
     * @see testCreateHash()
     * @see testAuthenticateHashSuccess()
     */
    public static function hashDataProvider()
    {
        return array(
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '51f9ee797053cbfa8c77e8fa273f5518' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '06fe380a1bce9e9ffc9858413f199f38' ),
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_MD5_SITE, false, '532f517deae96c64770987c656dd507e' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ez.no', eZUser::PASSWORD_HASH_MD5_SITE, false, 'a76f77e805be362fc90765451d630d77' ),
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, 'password' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, 'wîŧħAQuiteßécurePasswörð' ),
        );
    }

   /**
     * Data provider for self::testAuthenticateHashFail()
     * @see testAuthenticateHashFail()
     */
    public static function hashDataProviderFail()
    {
        return array(
            // Data changed slightly
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '51f9ee797053cbfa8c77e8fa273f5518a' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '06fe380a1bce9e9ffc9858413f199f38a' ),
            array( 'admin', 'passwordx', 'ez.no', eZUser::PASSWORD_HASH_MD5_SITE, false, '532f517deae96c64770987c656dd507e' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörðx', 'ez.no', eZUser::PASSWORD_HASH_MD5_SITE, false, 'a76f77e805be362fc90765451d630d77' ),
            array( 'admin', 'password', 'ezpublish.no', eZUser::PASSWORD_HASH_MD5_SITE, false, '532f517deae96c64770987c656dd507e' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ezpublish.no', eZUser::PASSWORD_HASH_MD5_SITE, false, 'a76f77e805be362fc90765451d630d77' ),
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, 'passwordx' ),
            array( 'AVeryLongUsername', 'wîŧħAQuiteßécurePasswörð', 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, 'wîŧħAQuiteßécurePasswörðx' ),

            // Test with a very long login and password, it will be trimmed so the hash should not be valid
            array( str_repeat( 'user', 1100 ), str_repeat( 'pass', 1100 ), 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '0d37bb08a57694b888ff71dd84280eaa' ),

            // Wrong type used
            array( true, 'password', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '51f9ee797053cbfa8c77e8fa273f5518' ),
            array( 'admin', true, 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, '51f9ee797053cbfa8c77e8fa273f5518' ),
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_MD5_USER, false, true ),
            array( 'admin', true, 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, 'password' ),
            array( 'admin', 'password', 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, true ),
            array( 'admin', true, 'ez.no', eZUser::PASSWORD_HASH_PLAINTEXT, false, true ),
        );
    }
}
