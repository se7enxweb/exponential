<?php
/**
 * The session and system domains, against the live installation.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expServicesCoreTestCase.php';

class expSessionSystemServicesTest extends expServicesCoreTestCase
{
    const SES = 'expSessionServices';
    const SYS = 'expSystemServices';

    // ---- session

    public function testWhoamiAdmin()
    {
        $d = $this->ok( self::SES, 'whoami' )['data'];
        $this->assertSame( 'admin', $d['login'] );
        $this->assertTrue( $d['registered'] );
        $this->assertFalse( $d['anonymous'] );
        $this->assertIsArray( $d['groups'] );
    }

    public function testWhoamiNeverExposesSecrets()
    {
        $json = json_encode( $this->ok( self::SES, 'whoami' ) );
        $this->assertStringNotContainsString( 'password', strtolower( $json ) );
        $this->assertStringNotContainsString( 'hash', strtolower( $json ) );
    }

    public function testWhoamiAnonymous()
    {
        $this->loginAnonymous();
        $d = $this->ok( self::SES, 'whoami' )['data'];
        $this->assertTrue( $d['anonymous'] );
        $this->assertNull( $d['login'] );
        $this->assertNull( $d['email'] );
    }

    public function testTokenShape()
    {
        $d = $this->ok( self::SES, 'token' )['data'];
        $this->assertSame( 'ezxform_token', $d['field'] );
        $this->assertSame( 'X-CSRF-Token', $d['header'] );
        $this->assertSame( expServiceBase::formToken(), $d['token'] );
    }

    public function testTokenWorksForWritesOfTheFixture()
    {
        if ( expServiceBase::formToken() === null )
            $this->markTestSkipped( 'The form token protection is off' );
        $token = $this->ok( self::SES, 'token' )['data']['token'];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['ezxform_token'] = $token;
        $this->assertTrue( $this->call( 'expServicesFixtureServices', 'change' )['ok'] );
    }

    public function testPing()
    {
        $d = $this->ok( self::SES, 'ping' )['data'];
        $this->assertTrue( $d['registered'] );
        $this->assertEqualsWithDelta( time(), $d['time'], 5 );
        $this->loginAnonymous();
        $this->assertFalse( $this->ok( self::SES, 'ping' )['data']['registered'] );
    }

    public function testAccessYes()
    {
        $d = $this->ok( self::SES, 'access', array( 'setup', 'setup' ) )['data'];
        $this->assertSame( 'yes', $d['access_word'] );
    }

    public function testAccessNo()
    {
        $d = $this->ok( self::SES, 'access', array( 'nomodule', 'nofunction' ) )['data'];
        $this->assertContains( $d['access_word'], array( 'yes', 'no', 'limited' ) );
    }

    public function testAccessArgs()
    {
        $this->assertError( $this->call( self::SES, 'access', array( 'setup' ) ), 400 );
        $this->assertError( $this->call( self::SES, 'access', array( 'set up', 'x' ) ), 400 );
    }

    public function testAccessNeedsLogin()
    {
        $this->loginAnonymous();
        $this->assertError( $this->call( self::SES, 'access', array( 'setup', 'setup' ) ), 401 );
    }

    public function testRoles()
    {
        $r = $this->ok( self::SES, 'roles' );
        $this->assertGreaterThanOrEqual( 1, $r['meta']['total'] );
        $this->assertArrayHasKey( 'policies', $r['data'][0] );
    }

    public function testGroups()
    {
        $r = $this->ok( self::SES, 'groups' );
        $this->assertGreaterThanOrEqual( 1, count( $r['data'] ) );
        $this->assertArrayHasKey( 'name', $r['data'][0] );
    }

    public function testLoginNeedsPost()
    {
        $this->assertError( $this->call( self::SES, 'login' ), 403 );
    }

    public function testLoginNeedsFields()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertError( $this->call( self::SES, 'login' ), 400 );
    }

    public function testLoginWrongPassword()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        expServiceBase::$postData = array( 'username' => 'no-such-user-' . uniqid(), 'password' => 'x' . uniqid() );
        $this->assertError( $this->call( self::SES, 'login' ), 401 );
    }

    public function testLoginFromAnotherSiteIsRefused()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $saved = array_intersect_key( $_SERVER, array_flip( array( 'HTTP_HOST', 'HTTP_ORIGIN', 'HTTP_SEC_FETCH_SITE' ) ) );
        try
        {
            $_SERVER['HTTP_HOST'] = 'www.example.com';
            expServiceBase::$postData = array( 'username' => 'no-such-user-' . uniqid(), 'password' => 'x' . uniqid() );
            // a form on another site: refused before the credentials are looked at
            $_SERVER['HTTP_ORIGIN'] = 'https://evil.example.net';
            $r = $this->call( self::SES, 'login' );
            $this->assertError( $r, 403 );
            $this->assertSame( 'cross_site_login', $r['error']['reason'] );
            unset( $_SERVER['HTTP_ORIGIN'] );
            $_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
            $this->assertError( $this->call( self::SES, 'login' ), 403 );
            $_SERVER['HTTP_ORIGIN'] = 'null';
            $this->assertError( $this->call( self::SES, 'login' ), 403 );
            // the same site, and a client that is no browser (neither header), reach the credentials check
            $_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
            $_SERVER['HTTP_ORIGIN'] = 'https://www.example.com';
            $this->assertError( $this->call( self::SES, 'login' ), 401 );
            unset( $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_SEC_FETCH_SITE'] );
            $this->assertError( $this->call( self::SES, 'login' ), 401 );
            // a cross-site request with the right form token of its session passes too
            $token = expServiceBase::formToken();
            if ( $token !== null )
            {
                $_SERVER['HTTP_ORIGIN'] = 'https://evil.example.net';
                expServiceBase::$postData['ezxform_token'] = $token;
                $this->assertError( $this->call( self::SES, 'login' ), 401 );
            }
        }
        finally
        {
            unset( $_SERVER['HTTP_HOST'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_SEC_FETCH_SITE'] );
            $_SERVER = array_merge( $_SERVER, $saved );
        }
    }

    public function testTrustedOrigin()
    {
        $saved = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : null;
        $_SERVER['HTTP_HOST'] = 'www.example.com';
        try
        {
            $this->assertTrue( expServiceBase::isTrustedOrigin( 'https://www.example.com' ) );
            $this->assertTrue( expServiceBase::isTrustedOrigin( 'HTTPS://WWW.EXAMPLE.COM/' ) );
            $this->assertFalse( expServiceBase::isTrustedOrigin( 'https://www.example.com.evil.net' ) );
            $this->assertFalse( expServiceBase::isTrustedOrigin( 'https://evil.net' ) );
            $this->assertFalse( expServiceBase::isTrustedOrigin( 'null' ) );
            $this->assertFalse( expServiceBase::isTrustedOrigin( '' ) );
            $_SERVER['HTTP_HOST'] = 'www.example.com:8443';
            $this->assertTrue( expServiceBase::isTrustedOrigin( 'https://www.example.com:8443' ) );
            $this->assertFalse( expServiceBase::isTrustedOrigin( 'https://www.example.com:9443' ) );
        }
        finally
        {
            if ( $saved === null )
                unset( $_SERVER['HTTP_HOST'] );
            else
                $_SERVER['HTTP_HOST'] = $saved;
        }
    }

    public function testLogoutNeedsPostAndLogin()
    {
        $this->assertError( $this->call( self::SES, 'logout' ), 403 );
        $this->loginAnonymous();
        expServiceBase::$trustRequest = true;
        $this->assertError( $this->call( self::SES, 'logout' ), 401 );
    }

    public function testSessionServicesAreDeclared()
    {
        $this->assertCount( 11, expSessionServices::$services );
        $this->assertTrue( expSessionServices::$services['logout']['write'] );
        $this->assertFalse( expSessionServices::$services['login']['write'] );
    }

    public function testExportUserShape()
    {
        $d = expSessionServices::exportUser( eZUser::currentUser() );
        foreach ( array( 'id', 'login', 'name', 'email', 'registered', 'anonymous', 'groups' ) as $k )
            $this->assertArrayHasKey( $k, $d );
    }

    // ---- system

    public function testVersion()
    {
        $d = $this->ok( self::SYS, 'version' )['data'];
        $this->assertSame( eZPublishSDK::version(), $d['version'] );
        $this->assertSame( PHP_VERSION, $d['php'] );
        $this->assertIsInt( $d['major'] );
    }

    public function testVersionIsPublic()
    {
        $this->loginAnonymous();
        $r = $this->call( self::SYS, 'version' );
        $this->assertTrue( $r['ok'] );
        $this->assertSame( eZPublishSDK::version(), $r['data']['version'] );
        $this->assertNull( $r['data']['php'], 'the PHP version is only for setup/system_info' );
    }

    public function testInfoNeedsPolicy()
    {
        $this->loginAnonymous();
        $this->assertError( $this->call( self::SYS, 'info' ), 401 );
    }

    public function testInfo()
    {
        $d = $this->ok( self::SYS, 'info' )['data'];
        foreach ( array( 'site_name', 'site_url', 'version', 'php', 'database', 'database_type', 'locale', 'extensions' ) as $k )
            $this->assertArrayHasKey( $k, $d );
        $this->assertGreaterThan( 0, $d['extensions'] );
    }

    public function testInfoHasNoCredentials()
    {
        $json = strtolower( json_encode( $this->ok( self::SYS, 'info' ) ) . json_encode( $this->ok( self::SYS, 'database' ) ) );
        $this->assertStringNotContainsString( 'password', $json );
        $this->assertStringNotContainsString( 'user"', $json );
    }

    public function testSettings()
    {
        $d = $this->ok( self::SYS, 'settings' )['data'];
        $this->assertArrayHasKey( 'design', $d );
        $this->assertArrayHasKey( 'default_access', $d );
    }

    public function testTime()
    {
        $d = $this->ok( self::SYS, 'time' )['data'];
        $this->assertEqualsWithDelta( time(), $d['timestamp'], 5 );
        $this->assertNotFalse( strtotime( $d['iso'] ) );
    }

    public function testPhp()
    {
        $d = $this->ok( self::SYS, 'php' )['data'];
        $this->assertSame( PHP_VERSION, $d['version'] );
        $this->assertSame( PHP_SAPI, $d['sapi'] );
        $this->assertArrayHasKey( 'memory_limit', $d );
    }

    public function testPhpExtensionsPaged()
    {
        $r = $this->ok( self::SYS, 'phpextensions', array( '5', '2' ) );
        $this->assertPaged( $r );
        $this->assertCount( 5, $r['data'] );
        $this->assertSame( 2, $r['meta']['offset'] );
        $this->assertArrayHasKey( 'name', $r['data'][0] );
    }

    public function testPhpExtensionsContainsCore()
    {
        $r = $this->ok( self::SYS, 'phpextensions', array( '200' ) );
        $names = array_column( $r['data'], 'name' );
        $this->assertContains( 'json', $names );
    }

    public function testPhpExtensionsBadPaging()
    {
        $this->assertError( $this->call( self::SYS, 'phpextensions', array( 'x' ) ), 400 );
        $this->assertError( $this->call( self::SYS, 'phpextensions', array( '0' ) ), 400 );
    }

    public function testDatabase()
    {
        $d = $this->ok( self::SYS, 'database' )['data'];
        $this->assertTrue( $d['connected'] );
        $this->assertNotSame( '', $d['name'] );
    }

    public function testSiteaccesses()
    {
        $r = $this->ok( self::SYS, 'siteaccesses' );
        $this->assertContains( 'admin', $r['data'] );
    }

    public function testSiteaccess()
    {
        $d = $this->ok( self::SYS, 'siteaccess' )['data'];
        $this->assertArrayHasKey( 'name', $d );
    }

    public function testLanguages()
    {
        $r = $this->ok( self::SYS, 'languages' );
        $this->assertGreaterThanOrEqual( 1, $r['meta']['total'] );
        $this->assertArrayHasKey( 'locale', $r['data'][0] );
    }

    public function testLocales()
    {
        $r = $this->ok( self::SYS, 'locales', array( '5' ) );
        $this->assertPaged( $r );
        $this->assertCount( 5, $r['data'] );
    }

    public function testHealth()
    {
        $d = $this->ok( self::SYS, 'health' )['data'];
        $this->assertTrue( $d['ok'] );
        $this->assertGreaterThanOrEqual( 4, count( $d['checks'] ) );
    }

    public function testDirectoriesAreRelative()
    {
        $r = $this->ok( self::SYS, 'directories' );
        foreach ( $r['data'] as $d )
            $this->assertStringStartsNotWith( '/', $d['path'] );
        $this->assertSame( 3, $r['meta']['total'] );
    }

    public function testStatistics()
    {
        $d = $this->ok( self::SYS, 'statistics' )['data'];
        $this->assertGreaterThan( 0, $d['objects'] );
        $this->assertGreaterThan( 0, $d['classes'] );
        $this->assertLessThanOrEqual( $d['objects'], $d['published_objects'] );
    }

    public function testLoad()
    {
        $d = $this->ok( self::SYS, 'load' )['data'];
        $this->assertArrayHasKey( 'used', $d['memory'] );
    }

    public function testUrls()
    {
        $d = $this->ok( self::SYS, 'urls' )['data'];
        $this->assertArrayHasKey( 'server_url', $d );
    }

    public function testSystemServicesAreAllReadOnly()
    {
        foreach ( expSystemServices::$services as $name => $decl )
            $this->assertFalse( $decl['write'], $name );
    }
}
