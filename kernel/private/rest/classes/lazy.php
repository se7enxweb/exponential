<?php
/**
 * File containing a collection lazy initialisation hooks
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

class ezpRestDbConfig implements ezcBaseConfigurationInitializer
{
    public static function configureObject( $instance )
    {
        //Ignoring $instance
        $dsn = self::lazyDbHelper();
        $refused = is_array( $dsn )
            ? expTestRunDatabase::fileReason( 'sqlite', isset( $dsn['database'] ) ? $dsn['database'] : ':memory:' )
            : expTestRunDatabase::uriReason( '', $dsn, preg_replace( '#^.*/([^/?]*)(\?.*)?$#s', '$1', $dsn ) );
        if ( $refused !== null )
            throw new eZDBNoConnectionException( 'REST', $refused, 0 );
        return ezcDbFactory::create( $dsn );
    }

    protected static function lazyDbHelper()
    {
        $dbMapping = array( 'ezmysqli' => 'mysql',
                            'ezmysql' => 'mysql',
                            'mysql' => 'mysql',
                            'mysqli' => 'mysql',
                            'pgsql' => 'pgsql',
                            'postgresql' => 'pgsql',
                            'ezpostgresql' => 'pgsql',
                            'ezoracle' => 'oracle',
                            'oracle' => 'oracle' );

        $ini = eZINI::instance();
        list( $dbType, $dbHost, $dbPort, $dbUser, $dbPass, $dbName ) =
            $ini->variableMulti( 'DatabaseSettings',
                                 array( 'DatabaseImplementation', 'Server', 'Port',
                                        'User', 'Password', 'Database',
                                       )
                                );

        // SQLite: the file the site's own driver opens (eZSQLite3DB::filePath()),
        // as an absolute path, which ezcDbHandlerSqlite requires.
        if ( $dbType === 'sqlite3' || $dbType === 'sqlite' )
        {
            $file = eZSQLite3DB::filePath( $dbName );
            if ( $file === ':memory:' )
            {
                return array( 'phptype' => 'sqlite', 'port' => 'memory' );
            }
            if ( !eZDir::isAbsolutePath( $file ) )
            {
                $file = getcwd() . '/' . $file;
            }
            return array( 'phptype' => 'sqlite', 'database' => $file );
        }

        if ( !isset( $dbMapping[$dbType] ) )
        {
            $wireType = self::wireProtocolType( $dbType );
            if ( $wireType === null )
            {
                // @TODO: Add a proper exception type here.
                throw new Exception( "Unknown / unmapped DB type '$dbType'" );
            }
            $dbMapping[$dbType] = $wireType;
        }

        $dbType = $dbMapping[$dbType];

        $dsnHost = $dbHost . ( $dbPort != '' ? ":$dbPort" : '' );
        // ezcDbFactory::parseDSN() rawurldecodes the user and the password, and splits them at the first colon
        $dsn = "{$dbType}://" . rawurlencode( (string)$dbUser ) . ":" . rawurlencode( (string)$dbPass ) . "@{$dsnHost}/{$dbName}";
        if ( $dbType === 'mysql' )
        {
            // The charset the site's own connections speak; without the option
            // the connection takes the server's default instead.
            $dsn .= '?charset=' . rawurlencode( self::mysqlCharset() );
        }
        else if ( $dbType === 'oracle' )
        {
            // As the site's oci8 connection (ezoracle): without it PDO_OCI
            // takes the client's NLS_LANG, often a single-byte charset.
            $dsn .= '?charset=' . rawurlencode( self::oracleCharset() );
        }

        return $dsn;
    }

    /**
     * The MySQL name of the charset the site's own database connections use: site.ini [DatabaseSettings] Charset,
     * else the internal charset (as eZDB::instance() chooses it), resolved and mapped as eZMySQLiDB does. A site
     * set to utf-8 gets utf8, one set to utf8mb4 gets utf8mb4.
     *
     * @return string
     */
    public static function mysqlCharset()
    {
        return eZMySQLCharset::mapTo( eZCharsetInfo::realCharsetCode( self::siteCharset() ) );
    }

    /**
     * The site's charset for the database connections, as eZDB::instance() chooses it: site.ini [DatabaseSettings]
     * Charset, else the internal charset.
     *
     * @return string
     */
    protected static function siteCharset()
    {
        $charset = (string)eZINI::instance()->variable( 'DatabaseSettings', 'Charset' );
        return trim( $charset ) === '' ? eZTextCodec::internalCharset() : $charset;
    }

    /**
     * The Oracle name of the charset the site's own connection uses: the mapping of the ezoracle driver when it is
     * installed, AL32UTF8 for UTF-8 and wherever there is no mapping, as that driver falls back.
     *
     * @return string
     */
    public static function oracleCharset()
    {
        $charset = strtolower( eZCharsetInfo::realCharsetCode( self::siteCharset() ) );
        if ( class_exists( 'eZOracleDB' ) )
        {
            $defaults = ( new ReflectionClass( 'eZOracleDB' ) )->getDefaultProperties();
            if ( isset( $defaults['CharsetsMap'] ) && is_array( $defaults['CharsetsMap'] ) )
            {
                foreach ( $defaults['CharsetsMap'] as $ezCharset => $oraCharset )
                {
                    if ( strtolower( $ezCharset ) === $charset )
                        return $oraCharset;
                }
            }
        }
        return 'AL32UTF8';
    }

    /**
     * 'mysql' or 'pgsql' for an implementation whose driver speaks the MySQL or the PostgreSQL wire protocol (TiDB,
     * Vitess, Aurora, CockroachDB, YugabyteDB, Neon ...: classes derived from eZMySQLiDB or eZPostgreSQLDB, named
     * through site.ini [DatabaseSettings] ImplementationAlias), null for any other.
     *
     * @param string $implementation
     * @return string|null
     */
    public static function wireProtocolType( $implementation )
    {
        $aliases = eZINI::instance()->variable( 'DatabaseSettings', 'ImplementationAlias' );
        $class = ( is_array( $aliases ) && isset( $aliases[$implementation] ) ) ? $aliases[$implementation] : $implementation;
        if ( !is_string( $class ) || $class === '' || !class_exists( $class ) )
            return null;
        if ( is_a( $class, 'eZMySQLiDB', true ) )
            return 'mysql';
        if ( is_a( $class, 'eZPostgreSQLDB', true ) )
            return 'pgsql';
        return null;
    }

    /**
     * Registers the lazy initialisation callbacks of the REST database and
     * persistent session, unless they are registered already.
     *
     * Called every time the REST kernel is built, not only when this file is
     * loaded: a persistent application server worker loads the file once, but
     * puts every class's static properties, ezcBaseInit's callback map among
     * them, back to their initial values between two requests. Without the
     * callbacks ezcDbInstance::get() has no handler, so the second request in
     * a worker that had to look up an OAuth token died with a server error.
     */
    public static function registerCallbacks()
    {
        $callbacks = array( 'ezcInitDatabaseInstance' => 'ezpRestDbConfig',
                            'ezcInitPersistentSessionInstance' => 'ezpRestPoConfig' );
        foreach ( $callbacks as $identifier => $className )
        {
            try
            {
                ezcBaseInit::setCallback( $identifier, $className );
            }
            catch ( ezcBaseInitCallbackConfiguredException $e )
            {
                // Registered already, by this file or by the application.
            }
        }
    }
}

class ezpRestPoConfig implements ezcBaseConfigurationInitializer
{
    public static function configureObject( $instance )
    {
        $directories = self::definitionDirectories();
        return new ezcPersistentSession( ezcDbInstance::get(),
            new ezcPersistentMultiManager( array(
                new ezcPersistentCodeManager( $directories[0] ),
                new ezcPersistentCodeManager( $directories[1] )
            ))
        );
    }

    /**
     * The directories holding the persistent-object definitions of the REST layer and of OAuth, as absolute
     * paths: they do not depend on the working directory of the process.
     *
     * Taken from this file's own location, not from eZSys::rootDir(): that one is worked out from the working
     * directory the first time it is asked, so a process that starts elsewhere (a cronjob, a console command, a
     * test) gets the wrong root. __DIR__ is also right when the kernel runs from the engine archive.
     *
     * @return string[]
     */
    public static function definitionDirectories()
    {
        $private = dirname( __DIR__, 2 ); // kernel/private
        return array( $private . '/rest/classes/po_maps/',
                      $private . '/oauth/classes/persistentobjects/' );
    }
}
ezpRestDbConfig::registerCallbacks();

?>
