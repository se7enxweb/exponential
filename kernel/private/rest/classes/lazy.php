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
            // @TODO: Add a proper exception type here.
            throw new Exception( "Unknown / unmapped DB type '$dbType'" );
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
        $charset = (string)eZINI::instance()->variable( 'DatabaseSettings', 'Charset' );
        if ( trim( $charset ) === '' )
            $charset = eZTextCodec::internalCharset();
        return eZMySQLCharset::mapTo( eZCharsetInfo::realCharsetCode( $charset ) );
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
