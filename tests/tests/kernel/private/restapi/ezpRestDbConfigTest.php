<?php
/**
 * ezpRestDbConfig::lazyDbHelper(), the database connection of the REST interface's persistent objects (OAuth tokens):
 * the DSN built from site.ini [DatabaseSettings] for each database implementation, SQLite files and memory, an
 * unknown implementation refused, and user names and passwords with characters that have a meaning in a DSN, which
 * must come back unchanged when the DSN is parsed, and the connection charset a MySQL DSN carries. Also the directories
 * of the persistent-object definitions, which must not depend on the working directory.
 *
 * No database: nothing connects. The settings are set on the loaded site.ini and put back.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 * @group rest
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class ezpRestDbConfigTestDouble extends ezpRestDbConfig
{
    public static function dsn()
    {
        return self::lazyDbHelper();
    }
}

class ezpRestDbConfigTest extends PHPUnit\Framework\TestCase
{
    private $saved = array();

    protected function setUp(): void
    {
        if ( !class_exists( 'ezcDbFactory' ) )
            $this->markTestSkipped( 'the Database component of the Zeta Components is not installed' );
        chdir( dirname( __DIR__, 5 ) );
    }

    protected function tearDown(): void
    {
        $ini = eZINI::instance();
        foreach ( $this->saved as $name => $value )
        {
            if ( $value === null )
                $ini->removeSetting( 'DatabaseSettings', $name );
            else
                $ini->setVariable( 'DatabaseSettings', $name, $value[0] );
        }
        $this->saved = array();
    }

    private function database( $type, $server, $port, $user, $password, $name )
    {
        $ini = eZINI::instance();
        $values = array( 'DatabaseImplementation' => $type, 'Server' => $server, 'Port' => $port, 'User' => $user,
                         'Password' => $password, 'Database' => $name );
        foreach ( $values as $setting => $value )
        {
            if ( !array_key_exists( $setting, $this->saved ) )
                $this->saved[$setting] = $ini->hasVariable( 'DatabaseSettings', $setting ) ? array( $ini->variable( 'DatabaseSettings', $setting ) ) : null;
            $ini->setVariable( 'DatabaseSettings', $setting, $value );
        }
    }

    public static function implementationProvider()
    {
        return array(
            array( 'ezmysqli', 'mysql', 'mysql' ), array( 'mysqli', 'mysql', 'mysql' ),
            array( 'ezmysql', 'mysql', 'mysql' ), array( 'mysql', 'mysql', 'mysql' ),
            array( 'ezpostgresql', 'pgsql', '' ), array( 'postgresql', 'pgsql', '' ), array( 'pgsql', 'pgsql', '' ),
            array( 'ezoracle', 'oracle', 'oracle' ), array( 'oracle', 'oracle', 'oracle' ),
            // drivers of the MySQL and the PostgreSQL wire protocol, through site.ini ImplementationAlias
            array( 'tidb', 'mysql', 'mysql' ), array( 'vitess', 'mysql', 'mysql' ), array( 'aurora', 'mysql', 'mysql' ),
            array( 'singlestore', 'mysql', 'mysql' ), array( 'xpand', 'mysql', 'mysql' ),
            array( 'cockroachdb', 'pgsql', '' ), array( 'yugabytedb', 'pgsql', '' ), array( 'neon', 'pgsql', '' ),
            array( 'supabase', 'pgsql', '' ), array( 'aurorapostgresql', 'pgsql', '' ), array( 'citus', 'pgsql', '' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('implementationProvider')]
    public function testImplementationGivesTheDsnType( $implementation, $type, $charsetOf )
    {
        $this->database( $implementation, 'db.k1.example.invalid', '', 'k1user', 'k1pass', 'k1db' );
        $options = '';
        if ( $charsetOf === 'mysql' )
            $options = '?charset=' . ezpRestDbConfig::mysqlCharset();
        else if ( $charsetOf === 'oracle' )
            $options = '?charset=' . ezpRestDbConfig::oracleCharset();
        $this->assertSame( "$type://k1user:k1pass@db.k1.example.invalid/k1db$options", ezpRestDbConfigTestDouble::dsn() );
    }

    public function testMysqlDsnCarriesTheMappedCharset()
    {
        $this->database( 'ezmysqli', 'db.k1.example.invalid', '3307', 'k1user', 'k1pass', 'k1db' );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertSame( ezpRestDbConfig::mysqlCharset(), $parsed['charset'] );
        $this->assertSame( 'k1db', $parsed['database'] );
        $this->assertSame( 'k1user', $parsed['username'] );
        $this->assertSame( 'k1pass', (string)$parsed['password'] );
        $this->assertSame( 'db.k1.example.invalid', $parsed['hostspec'] );
        $this->assertSame( '3307', (string)$parsed['port'] );
    }

    public function testPostgresqlDsnCarriesNoCharset()
    {
        $this->database( 'ezpostgresql', 'db.k1.example.invalid', '', 'k1user', 'k1pass', 'k1db' );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertArrayNotHasKey( 'charset', $parsed );
        $this->assertSame( 'k1db', $parsed['database'] );
    }

    public function testPortIsAddedToTheHost()
    {
        $this->database( 'ezmysqli', 'db.k1.example.invalid', '3307', 'u', 'p', 'd' );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertSame( 'db.k1.example.invalid', $parsed['hostspec'] );
        $this->assertSame( '3307', (string)$parsed['port'] );
        $this->assertSame( 'd', $parsed['database'] );
    }

    public static function notWireProvider()
    {
        // drivers of their own protocol, which the Database component cannot open
        return array( array( 'mongodb' ), array( 'sqlserver' ), array( 'firebird' ), array( 'clickhouse' ), array( 'duckdb' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('notWireProvider')]
    public function testOtherDriversAreRefused( $implementation )
    {
        $this->assertNull( ezpRestDbConfig::wireProtocolType( $implementation ) );
        $this->database( $implementation, 'h', '', 'u', 'p', 'd' );
        $this->expectException( Exception::class );
        $this->expectExceptionMessage( "Unknown / unmapped DB type '$implementation'" );
        ezpRestDbConfigTestDouble::dsn();
    }

    public function testOracleDsnCarriesTheOracleCharset()
    {
        $this->database( 'ezoracle', 'db.k1.example.invalid', '1521', 'k1user', 'k1pass', 'k1db' );
        $this->assertSame( 'AL32UTF8', ezpRestDbConfig::oracleCharset() );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertSame( 'AL32UTF8', $parsed['charset'] );
        $this->assertSame( 'k1db', $parsed['database'] );
    }

    public function testUnknownImplementationIsRefused()
    {
        $this->database( 'k1db', 'h', '', 'u', 'p', 'd' );
        $this->expectException( Exception::class );
        $this->expectExceptionMessage( "Unknown / unmapped DB type 'k1db'" );
        ezpRestDbConfigTestDouble::dsn();
    }

    public function testSqliteFileAndMemory()
    {
        $this->database( 'sqlite3', '', '', '', '', ':memory:' );
        $this->assertSame( array( 'phptype' => 'sqlite', 'port' => 'memory' ), ezpRestDbConfigTestDouble::dsn() );
        $this->database( 'sqlite', '', '', '', '', '/srv/k1/site.db' );
        $this->assertSame( array( 'phptype' => 'sqlite', 'database' => '/srv/k1/site.db' ), ezpRestDbConfigTestDouble::dsn() );
        $this->database( 'sqlite3', '', '', '', '', 'k1.db' );
        $this->assertSame( array( 'phptype' => 'sqlite', 'database' => getcwd() . '/' . eZSQLite3DB::filePath( 'k1.db' ) ),
                           ezpRestDbConfigTestDouble::dsn() );
    }

    public static function credentialProvider()
    {
        return array(
            'plain' => array( 'k1user', 'secret' ),
            'percent' => array( 'k1user', '50%off%2Fx' ),
            'at and slash' => array( 'k1user', 'p@ss/w:rd' ),
            'colon in user' => array( 'k1:user', 'p' ),
            'empty password' => array( 'k1user', '' ),
            'spaces and plus' => array( 'k1 user', 'a+b c' ),
            'option characters' => array( 'k1?u&s=e%r', 'p?a&charset=latin1%w' ),
            'option characters first' => array( '?&=%', '?&=%' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('credentialProvider')]
    public function testCredentialsComeBackUnchanged( $user, $password )
    {
        $this->database( 'ezmysqli', 'db.k1.example.invalid', '', $user, $password, 'k1db' );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertSame( $user, $parsed['username'] );
        $this->assertSame( $password, (string)$parsed['password'] );
        $this->assertSame( 'db.k1.example.invalid', $parsed['hostspec'] );
        $this->assertSame( 'k1db', $parsed['database'] );
        $this->assertSame( ezpRestDbConfig::mysqlCharset(), $parsed['charset'] );
    }

    public static function siteCharsetProvider()
    {
        return array(
            'utf-8' => array( 'utf-8', 'utf8' ),
            'UTF-8' => array( 'UTF-8', 'utf8' ),
            'utf8mb4' => array( 'utf8mb4', 'utf8mb4' ),
            'iso-8859-1' => array( 'iso-8859-1', 'latin1' ),
        );
    }

    /**
     * The DSN speaks the charset of the site's own connection (eZMySQLiDB maps the same setting the same way), so
     * OAuth rows read through REST and through the site agree.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('siteCharsetProvider')]
    public function testMysqlDsnFollowsTheSiteCharsetSetting( $setting, $expected )
    {
        $this->database( 'ezmysqli', 'db.k1.example.invalid', '', 'k1user', 'k1pass', 'k1db' );
        $ini = eZINI::instance();
        if ( !array_key_exists( 'Charset', $this->saved ) )
            $this->saved['Charset'] = $ini->hasVariable( 'DatabaseSettings', 'Charset' ) ? array( $ini->variable( 'DatabaseSettings', 'Charset' ) ) : null;
        $ini->setVariable( 'DatabaseSettings', 'Charset', $setting );
        $this->assertSame( $expected, ezpRestDbConfig::mysqlCharset() );
        $this->assertSame( eZMySQLCharset::mapTo( eZCharsetInfo::realCharsetCode( $setting ) ), $expected );
        $parsed = ezcDbFactory::parseDSN( ezpRestDbConfigTestDouble::dsn() );
        $this->assertSame( $expected, $parsed['charset'] );
    }

    public function testDefinitionDirectoriesDoNotDependOnTheWorkingDirectory()
    {
        $before = getcwd();
        chdir( sys_get_temp_dir() );
        try
        {
            $directories = ezpRestPoConfig::definitionDirectories();
            $this->assertCount( 2, $directories );
            foreach ( $directories as $directory )
            {
                $this->assertStringStartsWith( dirname( __DIR__, 5 ) . '/kernel/private/', $directory );
                $this->assertTrue( is_dir( $directory ), "$directory is not a directory" );
            }
            $this->assertStringEndsWith( '/kernel/private/rest/classes/po_maps/', $directories[0] );
            $this->assertStringEndsWith( '/kernel/private/oauth/classes/persistentobjects/', $directories[1] );
        }
        finally
        {
            chdir( $before );
        }
    }
}
