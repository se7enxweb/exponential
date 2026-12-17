<?php
/**
 * Registering OAuth clients on the server engines: the tables ezprest_clients and ezprest_authorized_clients are
 * created from the kernel's own schema files (kernel/sql/postgresql/kernel_schema.sql, kernel/sql/mysql/
 * kernel_schema.sql), and expOAuthClientRegistration::register() stores clients through the persistent objects of
 * the REST layer, as on a site:
 *
 * - a client gets the key the database chose, and a second one the next key;
 * - on PostgreSQL also with the sequence a site upgraded from 4.x still has (ezprest_clients_s), before the 6.0.15
 *   sequence renames ran;
 * - an authorization of a client is stored the same way (ezprest_authorized_clients).
 *
 * SQLite is covered by expOAuthPublicClientStorageTest. Needs a server: EXP_TEST_PGCLUSTER_DSN
 * (pgsql://postgres@127.0.0.1:5432/postgres) and EXP_TEST_MYCLUSTER_DSN (mysql://root@127.0.0.1:3306), as the
 * cluster backend tests; each engine is skipped without its variable. Works in a schema or database of its own,
 * removed afterwards.
 *
 * Run: EXP_TEST_PGCLUSTER_DSN=... EXP_TEST_MYCLUSTER_DSN=... php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthClientServerEnginesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthClientServerEnginesTest extends PHPUnit\Framework\TestCase
{
    private $previousSession;
    private $cleanup = array();

    protected function setUp(): void
    {
        if ( !class_exists( 'ezcPersistentSession' ) || !class_exists( 'ezcDbFactory' ) )
            $this->markTestSkipped( 'the persistent object component is not installed' );
        try
        {
            $this->previousSession = ezcPersistentSessionInstance::get();
        }
        catch ( Exception $e )
        {
            $this->previousSession = null;
        }
    }

    protected function tearDown(): void
    {
        if ( $this->previousSession !== null )
            ezcPersistentSessionInstance::set( $this->previousSession );
        else
            ezcPersistentSessionInstance::reset();
        foreach ( array_reverse( $this->cleanup ) as $callback )
            $callback();
        $this->cleanup = array();
    }

    public function testPostgresqlNewInstallation()
    {
        $db = $this->postgresql();
        $this->createFromKernelSchema( $db, 'postgresql' );
        $this->assertRegistersTwoClients();
    }

    public function testPostgresqlSiteUpgradedFrom4x()
    {
        $db = $this->postgresql();
        // the 4.5 upgrade script's tables: the sequence keeps its 4.x name until the 6.0.15 renames run
        $db->exec( "CREATE SEQUENCE ezprest_clients_s START 1 INCREMENT 1" );
        $sql = self::statement( 'postgresql', 'CREATE TABLE ezprest_clients ' );
        $db->exec( str_replace( 'ezprest_clients_id_seq', 'ezprest_clients_s', $sql ) );
        $db->exec( "CREATE SEQUENCE ezprest_authorized_clients_s START 1 INCREMENT 1" );
        $sql = self::statement( 'postgresql', 'CREATE TABLE ezprest_authorized_clients ' );
        $db->exec( str_replace( 'ezprest_authorized_clients_id_seq', 'ezprest_authorized_clients_s', $sql ) );
        $this->assertRegistersTwoClients();
    }

    public function testMysql()
    {
        $db = $this->mysql();
        $this->createFromKernelSchema( $db, 'mysql' );
        $this->assertRegistersTwoClients();
    }

    private function assertRegistersTwoClients()
    {
        $first = expOAuthClientRegistration::register( array( 'name' => 'App', 'public' => true, 'client_id' => 'exponential-app',
                                                             'redirect_uris' => array( 'earth.exponential.app:/oauth/callback', 'http://127.0.0.1/oauth/callback' ) ) );
        $this->assertSame( array(), $first['errors'] );
        $this->assertGreaterThan( 0, (int)$first['client']->id );

        $second = expOAuthClientRegistration::register( array( 'name' => 'Other', 'redirect_uris' => array( 'https://app.example.com/cb' ) ) );
        $this->assertSame( array(), $second['errors'] );
        $this->assertSame( (int)$first['client']->id + 1, (int)$second['client']->id );

        $session = ezcPersistentSessionInstance::get();
        $loaded = $session->load( 'ezpRestClient', $first['client']->id );
        $this->assertSame( 'exponential-app', $loaded->client_id );
        $this->assertTrue( $loaded->isPublic() );
        $this->assertSame( array(), expOAuthClientRegistration::setRedirectUris( $loaded, array( 'https://app.example.com/oauth/callback' ) ) );

        $authorization = new ezpRestAuthorizedClient();
        $authorization->rest_client_id = (int)$first['client']->id;
        $authorization->user_id = 14;
        $authorization->created = time();
        $session->save( $authorization );
        $this->assertGreaterThan( 0, (int)$authorization->id );
    }

    private function createFromKernelSchema( ezcDbHandler $db, $engine )
    {
        foreach ( array( 'ezprest_clients', 'ezprest_authorized_clients' ) as $table )
        {
            if ( $engine === 'postgresql' )
                $db->exec( self::statement( $engine, "CREATE SEQUENCE {$table}_id_seq" ) );
            $db->exec( self::statement( $engine, "CREATE TABLE $table " ) );
        }
    }

    /** The statement of kernel/sql/<engine>/kernel_schema.sql that starts with $start, up to its semicolon */
    private static function statement( $engine, $start )
    {
        $sql = file_get_contents( dirname( __DIR__, 5 ) . "/kernel/sql/$engine/kernel_schema.sql" );
        $at = strpos( $sql, $start );
        if ( $at === false )
            throw new RuntimeException( "kernel/sql/$engine/kernel_schema.sql has no '$start'" );
        return substr( $sql, $at, strpos( $sql, ';', $at ) - $at );
    }

    private function postgresql()
    {
        $dsn = getenv( 'EXP_TEST_PGCLUSTER_DSN' );
        if ( !$dsn || !in_array( 'pgsql', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'EXP_TEST_PGCLUSTER_DSN is not set or there is no pdo_pgsql' );
        $db = ezcDbFactory::create( $dsn );
        $schema = 'exp_oauth_test_' . getmypid() . '_' . mt_rand( 1000, 9999 );
        $db->exec( "CREATE SCHEMA $schema" );
        $db->exec( "SET search_path TO $schema" );
        $this->cleanup[] = function () use ( $db, $schema ) { $db->exec( "DROP SCHEMA $schema CASCADE" ); };
        $this->useSession( $db );
        return $db;
    }

    private function mysql()
    {
        $dsn = getenv( 'EXP_TEST_MYCLUSTER_DSN' );
        if ( !$dsn || !in_array( 'mysql', PDO::getAvailableDrivers(), true ) )
            $this->markTestSkipped( 'EXP_TEST_MYCLUSTER_DSN is not set or there is no pdo_mysql' );
        $name = 'exp_oauth_test_' . getmypid() . '_' . mt_rand( 1000, 9999 );
        $parts = ezcDbFactory::parseDSN( $dsn );
        $host = isset( $parts['hostspec'] ) ? $parts['hostspec'] : '127.0.0.1';
        $port = isset( $parts['port'] ) && $parts['port'] ? ';port=' . $parts['port'] : '';
        $user = isset( $parts['username'] ) ? $parts['username'] : 'root';
        $password = isset( $parts['password'] ) ? $parts['password'] : '';
        $admin = new PDO( "mysql:host=$host$port", $user, $password );
        $admin->exec( "CREATE DATABASE $name CHARACTER SET utf8mb4" );
        $this->cleanup[] = function () use ( $admin, $name ) { $admin->exec( "DROP DATABASE $name" ); };
        $db = ezcDbFactory::create( rtrim( $dsn, '/' ) . '/' . $name );
        $this->useSession( $db );
        return $db;
    }

    private function useSession( ezcDbHandler $db )
    {
        $directories = ezpRestPoConfig::definitionDirectories();
        ezcPersistentSessionInstance::set( new ezcPersistentSession( $db, new ezcPersistentMultiManager( array(
            new ezcPersistentCodeManager( $directories[0] ),
            new ezcPersistentCodeManager( $directories[1] ) ) ) ) );
    }
}
