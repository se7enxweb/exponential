<?php
/**
 * OAuth for public applications against a database: the tables of share/db_schema.dba (ezprest_clients with
 * redirect_uris, ezprest_authcode with redirect_uri, ezprest_token and ezprest_token_rotated) are created in a SQLite
 * database in memory, and the persistent objects of the REST layer read and write them through ezcPersistentSession,
 * as on a site:
 *
 * - a public client registered with several redirect URIs is stored without a secret, found by its client_id and
 *   matches a loopback address with any port; a confidential one gets a secret; a taken client_id is refused;
 * - a code keeps its redirect_uri;
 * - refresh token rotation: a rotated token is remembered by hash only, a second rotation of the same token fails
 *   (single use, also for two requests at once), revoking removes every token of the client and user and no other,
 *   and expired rotations are forgotten.
 *
 * Needs pdo_sqlite; no installation.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthPublicClientStorageTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthPublicClientStorageTest extends PHPUnit\Framework\TestCase
{
    private $previousSession;
    private $previousDb;

    protected function setUp(): void
    {
        if ( !in_array( 'sqlite', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'no pdo_sqlite' );
        if ( !class_exists( 'ezcPersistentSession' ) || !class_exists( 'ezcDbFactory' ) )
            $this->markTestSkipped( 'the persistent object component is not installed' );

        // @: the database component of the PHP 8.5 vendor tree calls PDO::sqliteCreateFunction(), deprecated in 8.5
        $db = @ezcDbFactory::create( 'sqlite://:memory:' );
        $schema = null;
        include dirname( __DIR__, 5 ) . '/share/db_schema.dba';
        foreach ( array( 'ezprest_clients', 'ezprest_authcode', 'ezprest_token', 'ezprest_token_rotated' ) as $table )
            $db->exec( self::createTable( $table, $schema[$table] ) );

        $directories = ezpRestPoConfig::definitionDirectories();
        $session = new ezcPersistentSession( $db, new ezcPersistentMultiManager( array(
            new ezcPersistentCodeManager( $directories[0] ),
            new ezcPersistentCodeManager( $directories[1] ) ) ) );
        try
        {
            $this->previousSession = ezcPersistentSessionInstance::get();
        }
        catch ( Exception $e )
        {
            $this->previousSession = null;
        }
        ezcPersistentSessionInstance::set( $session );
    }

    protected function tearDown(): void
    {
        if ( $this->previousSession !== null )
            ezcPersistentSessionInstance::set( $this->previousSession );
        else
            ezcPersistentSessionInstance::reset();
    }

    /** A CREATE TABLE for SQLite from a table of the .dba (only the types these tables use) */
    private static function createTable( $name, array $definition )
    {
        $columns = array();
        foreach ( $definition['fields'] as $field => $def )
        {
            switch ( $def['type'] )
            {
                case 'auto_increment': $columns[] = "$field INTEGER PRIMARY KEY AUTOINCREMENT"; continue 2;
                case 'int': case 'bigint': $type = 'INTEGER'; break;
                case 'longtext': $type = 'TEXT'; break;
                default: $type = 'VARCHAR(' . (int)$def['length'] . ')';
            }
            $sql = "$field $type";
            if ( !empty( $def['not_null'] ) )
                $sql .= ' NOT NULL';
            if ( array_key_exists( 'default', $def ) && $def['default'] !== false && $def['default'] !== null )
                $sql .= " DEFAULT '" . $def['default'] . "'";
            $columns[] = $sql;
        }
        if ( isset( $definition['indexes']['PRIMARY'] ) && $definition['fields'][$definition['indexes']['PRIMARY']['fields'][0]]['type'] !== 'auto_increment' )
            $columns[] = 'PRIMARY KEY (' . implode( ', ', $definition['indexes']['PRIMARY']['fields'] ) . ')';
        return "CREATE TABLE $name ( " . implode( ', ', $columns ) . ' )';
    }

    public function testAPublicClientIsStoredWithoutSecretAndSeveralRedirectUris()
    {
        $result = expOAuthClientRegistration::register( array(
            'name' => 'Exponential App', 'public' => true, 'client_id' => 'exponential-app',
            'redirect_uris' => array( 'earth.exponential.app:/oauth/callback', 'http://127.0.0.1/oauth/callback',
                                      'https://se7enxweb.github.io/exponential-app/auth.html' ),
            'owner_id' => 14 ) );
        $this->assertSame( array(), $result['errors'] );

        $client = ezpRestClient::fetchByClientId( 'exponential-app' );
        $this->assertInstanceOf( 'ezpRestClient', $client );
        $this->assertTrue( $client->isPublic() );
        $this->assertSame( '', (string)$client->client_secret );
        $this->assertSame( 'earth.exponential.app:/oauth/callback', $client->endpoint_uri, 'the first one, for code written before 6.0.15' );
        $this->assertCount( 3, $client->redirectUris() );
        $this->assertTrue( $client->isEndPointValid( 'http://127.0.0.1:49152/oauth/callback' ) );
        $this->assertTrue( $client->isEndPointValid( 'https://se7enxweb.github.io/exponential-app/auth.html' ) );
        $this->assertFalse( $client->isEndPointValid( 'https://se7enxweb.github.io/' ) );
        $this->assertTrue( ezpRestClient::authorizeApplication( 'exponential-app', 'earth.exponential.app:/oauth/callback' ) );
        $this->assertFalse( ezpRestClient::authorizeApplication( 'exponential-app', 'https://evil.example/' ) );
    }

    public function testAConfidentialClientGetsASecretAndATakenIdentifierIsRefused()
    {
        $first = expOAuthClientRegistration::register( array( 'name' => 'Server', 'redirect_uris' => array( 'https://srv.example/cb' ) ) );
        $this->assertSame( array(), $first['errors'] );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{64}$/', $first['client']->client_secret );
        $this->assertMatchesRegularExpression( '/^[0-9a-f]{32}$/', $first['client']->client_id );

        $again = expOAuthClientRegistration::register( array( 'name' => 'Copy', 'client_id' => $first['client']->client_id,
                                                              'redirect_uris' => array( 'https://srv.example/cb' ) ) );
        $this->assertNull( $again['client'] );
        $this->assertNotEmpty( $again['errors'] );

        $bad = expOAuthClientRegistration::register( array( 'name' => 'App', 'public' => true, 'redirect_uris' => array( 'myapp:/cb' ) ) );
        $this->assertNull( $bad['client'], 'a public client needs a reverse domain scheme' );
    }

    public function testTheRedirectListCanBeReplaced()
    {
        $client = expOAuthClientRegistration::register( array( 'name' => 'App', 'public' => true,
                                                               'redirect_uris' => array( 'com.example.app:/cb' ) ) )['client'];
        $this->assertSame( array(), expOAuthClientRegistration::setRedirectUris( $client, array( 'https://app.example/cb', 'com.example.app:/cb2' ) ) );
        $stored = ezpRestClient::fetchByClientId( $client->client_id );
        $this->assertSame( array( 'https://app.example/cb', 'com.example.app:/cb2' ), $stored->redirectUris() );
        $this->assertNotEmpty( expOAuthClientRegistration::setRedirectUris( $stored, array( 'http://evil.example/' ) ) );
    }

    public function testACodeKeepsItsRedirectUri()
    {
        $code = new ezpRestAuthcode();
        $code->id = 'code-1';
        $code->client_id = 'exponential-app';
        $code->user_id = 14;
        $code->expirytime = time() + 60;
        $code->redirect_uri = 'http://127.0.0.1:50001/oauth/callback';
        ezcPersistentSessionInstance::get()->save( $code );

        $session = ezcPersistentSessionInstance::get();
        $q = $session->createFindQuery( 'ezpRestAuthcode' );
        $q->where( $q->expr->eq( 'id', $q->bindValue( 'code-1' ) ) );
        $found = $session->find( $q, 'ezpRestAuthcode' );
        $this->assertSame( 'http://127.0.0.1:50001/oauth/callback', array_shift( $found )->redirect_uri );
    }

    public function testARefreshTokenIsRotatedOnceAndItsReuseRevokesTheSignIn()
    {
        $session = ezcPersistentSessionInstance::get();
        foreach ( array( array( 'a1', 'r1', 'app', 14 ), array( 'a2', 'r2', 'app', 14 ), array( 'a3', 'r3', 'app', 15 ), array( 'a4', 'r4', 'other', 14 ) ) as $row )
        {
            $token = new ezpRestToken();
            list( $token->id, $token->refresh_token, $token->client_id, $token->user_id ) = $row;
            $token->expirytime = time() + 3600;
            $session->save( $token );
        }

        $this->assertTrue( expOAuthRefreshRotation::remember( 'r1', 'app', 14, 3600 ) );
        $this->assertFalse( expOAuthRefreshRotation::remember( 'r1', 'app', 14, 3600 ), 'a refresh token is rotated once' );

        $rotated = expOAuthRefreshRotation::find( 'r1' );
        $this->assertNotNull( $rotated );
        $this->assertSame( expOAuthRefreshRotation::hash( 'r1' ), $rotated->id );
        $this->assertNull( expOAuthRefreshRotation::find( 'r2' ) );

        $this->assertSame( 2, expOAuthRefreshRotation::revoke( 'app', 14 ) );
        $left = array();
        foreach ( $session->find( $session->createFindQuery( 'ezpRestToken' ), 'ezpRestToken' ) as $token )
            $left[] = $token->id;
        sort( $left );
        $this->assertSame( array( 'a3', 'a4' ), $left, 'only the tokens of that client and user' );
    }

    public function testExpiredRotationsAreForgotten()
    {
        $session = ezcPersistentSessionInstance::get();
        $old = new expOAuthRotatedToken();
        $old->id = expOAuthRefreshRotation::hash( 'old' );
        $old->client_id = 'app';
        $old->user_id = 14;
        $old->expirytime = time() - 10;
        $session->save( $old );

        $this->assertNull( expOAuthRefreshRotation::find( 'old' ), 'an expired rotation is not reuse' );
        expOAuthRefreshRotation::remember( 'new', 'app', 14, 3600 );
        $this->assertCount( 1, $session->find( $session->createFindQuery( 'expOAuthRotatedToken' ), 'expOAuthRotatedToken' ) );
    }

    public function testOnlyADuplicateKeyCountsAsReuse()
    {
        $this->assertTrue( expOAuthRefreshRotation::isDuplicateKey( new ezcPersistentObjectAlreadyPersistentException( 'expOAuthRotatedToken' ) ) );
        $this->assertTrue( expOAuthRefreshRotation::isDuplicateKey( new Exception( 'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry' ) ) );
        $this->assertTrue( expOAuthRefreshRotation::isDuplicateKey( new Exception( 'outer', 0, new Exception( 'SQLSTATE[23505]: duplicate key value' ) ) ) );
        $this->assertFalse( expOAuthRefreshRotation::isDuplicateKey( new Exception( 'SQLSTATE[HY000]: General error: 2006 MySQL server has gone away' ) ) );
        $this->assertFalse( expOAuthRefreshRotation::isDuplicateKey( new Exception( 'SQLSTATE[40001]: deadlock' ) ) );
    }

    public function testAFailedSuccessorIsForgottenAndARevokedSignInIsSeenByTheWinner()
    {
        $this->assertTrue( expOAuthRefreshRotation::remember( 'r9', 'app', 14, 3600 ) );
        expOAuthRefreshRotation::forget( 'r9' );
        $this->assertNull( expOAuthRefreshRotation::find( 'r9' ) );
        $this->assertTrue( expOAuthRefreshRotation::remember( 'r9', 'app', 14, 3600 ), 'a retry after a failed successor is a refresh' );

        $since = time();
        $this->assertFalse( expOAuthRefreshRotation::wasRevokedSince( 'app', 14, $since ) );
        expOAuthRefreshRotation::markRevoked( 'app', 14 );
        expOAuthRefreshRotation::markRevoked( 'app', 14 );
        $this->assertTrue( expOAuthRefreshRotation::wasRevokedSince( 'app', 14, $since ) );
        $this->assertFalse( expOAuthRefreshRotation::wasRevokedSince( 'app', 15, $since ), 'another user' );
        $this->assertFalse( expOAuthRefreshRotation::wasRevokedSince( 'app', 14, $since + 5 ), 'a revocation before the rotation' );

        expOAuthRefreshRotation::forgetClient( 'app' );
        $session = ezcPersistentSessionInstance::get();
        $this->assertCount( 0, $session->find( $session->createFindQuery( 'expOAuthRotatedToken' ), 'expOAuthRotatedToken' ) );
    }

    public function testAPublicClientNeverGetsThePasswordGrant()
    {
        expOAuthClientRegistration::register( array( 'name' => 'App', 'public' => true, 'client_id' => 'pw-public-app',
                                                     'redirect_uris' => array( 'com.example.app:/cb' ) ) );
        try
        {
            expOAuthPasswordGrant::issue( 'pw-public-app', null, 'someone', 'secret' );
            $this->fail( 'a public client got past the password grant' );
        }
        catch ( ezpOauthInvalidRequestException $e )
        {
            $this->assertStringStartsWith( 'unauthorized_client', $e->getMessage() );
            $this->assertStringContainsString( 'public client', $e->getMessage() );
        }
    }
}
