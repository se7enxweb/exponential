<?php
/**
 * File containing the eZStepDatabaseChoice class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

/*!
  \class eZStepDatabaseChoice ezstep_database_choice.php
  \brief The class eZStepDatabaseChoice lets the user pick the database system.

  SQLite is the recommended default: it is listed first and preselected
  whenever the PHP sqlite3 extension is available. Otherwise the first
  available engine is preselected and the page says why.
*/

class eZStepDatabaseChoice extends eZStepInstaller
{
    /**
     * Constructor
     *
     * @param eZTemplate $tpl
     * @param eZHTTPTool $http
     * @param eZINI $ini
     * @param array $persistenceList
     */
    public function __construct( $tpl, $http, $ini, &$persistenceList )
    {
        parent::__construct( $tpl, $http, $ini, $persistenceList,
                                'database_choice', 'Database choice' );
    }

    /** @var bool|null tests: whether FFI may be used, instead of asking PHP (expDuckDBFFI::ffiUsable()) */
    public static $FFIUsable = null;

    /** @var bool|null tests: whether SAP HANA's ODBC driver is there, instead of asking the driver (expHANADB::isAvailable()) */
    public static $HANAAvailable = null;

    /** @var bool|null tests: whether PHP can speak MonetDB's protocol, instead of asking the driver (expMonetDBMapi::isAvailable()) */
    public static $MonetDBAvailable = null;

    /** @var string[] the warnings of the last databaseGroups() (settings missing, a stale INI cache), also given to eZDebug */
    public static $GroupWarnings = array();

    function processPostData()
    {
        $databaseMap = eZSetupDatabaseMap();
        $type = $this->Http->hasPostVariable( 'eZSetupDatabaseType' ) ? $this->Http->postVariable( 'eZSetupDatabaseType' ) : '';
        if ( !is_string( $type ) || !isset( $databaseMap[$type] ) || in_array( $type, self::NOT_OFFERED_TYPES, true ) )
        {
            // Nothing (or something unknown) was posted: take the default the
            // page preselects, so the wizard never carries an empty choice on.
            $choice = $this->defaultChoice( $this->foundDatabaseTypes() );
            $type = $choice['type'];
        }
        if ( $type === null || !isset( $databaseMap[$type] ) )
            return false;
        $this->PersistenceList['database_info'] = $databaseMap[$type];
        return true;
    }

    /**
     * The database type the wizard recommends and preselects.
     *
     * Read from setup.ini [DatabaseSettings] DefaultType; SQLite when unset,
     * because it needs no database server and carries the bundled data.
     *
     * @return string
     */
    /// The databases the wizard has offered longest; they head the list, the rest come below Oracle.
    const ESTABLISHED_TYPES = array( 'mysqli', 'pgsql', 'sqlite3', 'mongodb', 'oci8' );

    /// The databases listed right below Oracle, in this order.
    const NEXT_TYPES = array( 'sqlserver', 'odbc_sqlserver', 'firebird', 'duckdb' );

    /// Types of eZSetupDatabaseMap() the wizard never offers, because they cannot hold a site: Cloudflare D1 (its API
    /// allows 1,200 requests per 5 minutes). Like the data-table databases, they are named in the documentation only.
    const NOT_OFFERED_TYPES = array( 'd1' );

    /// The groups of the page when setup.ini [DatabaseChoiceSettings] GroupList is missing (a stale INI cache).
    const DEFAULT_GROUPS = array( 'recommended', 'tested', 'compatible', 'other', 'experimental' );

    /// The neutral group: a database without a [DatabaseChoice_<type>] of a known group goes here, never in experimental.
    const OTHER_GROUP = 'other';

    /// The groups shown folded when setup.ini [DatabaseChoiceSettings] FoldedGroupList is missing.
    const DEFAULT_FOLDED_GROUPS = array( 'compatible', 'experimental' );

    /// What the page knows of SQLite and PostgreSQL without their [DatabaseChoice_<type>]: both are recommended.
    const BUILT_IN_CHOICES = array( 'sqlite3' => array( 'group' => 'recommended', 'level' => 'default', 'extension' => 'sqlite3' ),
                                    'pgsql' => array( 'group' => 'recommended', 'level' => 'recommended', 'extension' => 'pgsql' ) );

    static function preferredDatabaseType()
    {
        $type = 'sqlite3';
        $ini = eZINI::instance( 'setup.ini' );
        if ( $ini->hasVariable( 'DatabaseSettings', 'DefaultType' ) )
        {
            $configured = trim( $ini->variable( 'DatabaseSettings', 'DefaultType' ) );
            $databaseMap = eZSetupDatabaseMap();
            if ( $configured !== '' && isset( $databaseMap[$configured] ) && !in_array( $configured, self::NOT_OFFERED_TYPES, true ) )
                $type = $configured;
        }
        return $type;
    }

    /**
     * The database types whose PHP extension the system check found, in
     * setup.ini order, limited to the ones the wizard knows.
     *
     * @return array
     */
    function foundDatabaseTypes()
    {
        $databaseMap = eZSetupDatabaseMap();
        $types = array();
        if ( isset( $this->PersistenceList['database_extensions']['found'] ) )
        {
            foreach ( (array)$this->PersistenceList['database_extensions']['found'] as $extension )
            {
                // the PHP extension of a driver in the kernel, by the type it gives
                // PDO_ODBC and PHP's odbc extension: a site over ODBC, one type per dialect (eZSetupODBCDatabaseMap())
                if ( $extension === 'pdo_odbc' || $extension === 'odbc' )
                {
                    foreach ( array_keys( eZSetupODBCDatabaseMap() ) as $type )
                        if ( isset( $databaseMap[$type] ) && !in_array( $type, $types ) )
                            $types[] = $type;
                    // SAP HANA too (expHANADB), when SAP's HANA ODBC driver is registered
                    if ( isset( $databaseMap['hana'] ) && !in_array( 'hana', $types ) && self::hanaAvailable() )
                        $types[] = 'hana';
                    continue;
                }
                $extension = self::typeOfExtension( $extension );
                if ( $extension === '' )
                    continue;
                // pdo_ibm and ibm_db2 reach Db2 and, over DRDA, Informix
                if ( $extension === 'pdo_ibm' || $extension === 'ibm_db2' )
                {
                    foreach ( array( 'db2', 'informix' ) as $type )
                        if ( isset( $databaseMap[$type] ) && !in_array( $type, $types ) )
                            $types[] = $type;
                    continue;
                }
                if ( isset( $databaseMap[$extension] ) && !in_array( $extension, $types ) )
                    $types[] = $extension;
            }
        }
        return $types;
    }

    /**
     * Whether SAP HANA can be offered: PHP has PDO_ODBC or the odbc extension and the ODBC driver of [HANASettings]
     * Driver (HDBODBC, SAP's HANA client) is registered with unixODBC, or is a library that exists.
     *
     * @return bool
     */
    static function hanaAvailable()
    {
        if ( self::$HANAAvailable !== null )
            return (bool)self::$HANAAvailable;
        return class_exists( 'expHANADB' ) && expHANADB::isAvailable();
    }

    /**
     * The databases offered without a PHP extension of their own, listed below the others but never chosen on their
     * own: MonetDB, whose protocol (MAPI) the driver speaks in plain PHP over a socket (expMonetDBMapi::isAvailable());
     * its database page checks the login like any server's.
     *
     * @return string[]
     */
    static function typesWithoutExtension()
    {
        $available = self::$MonetDBAvailable !== null ? (bool)self::$MonetDBAvailable
                                                       : class_exists( 'expMonetDBMapi' ) && expMonetDBMapi::isAvailable();
        return $available && isset( eZSetupDatabaseMap()['monetdb'] ) ? array( 'monetdb' ) : array();
    }

    /**
     * The database type a PHP extension of setup.ini [database_extensions] gives, '' for none: the extension's name
     * when it is a type itself (mysqli, pgsql, sqlite3, mongodb, oci8), else the type of the kernel's driver that uses
     * it. sqlsrv and pdo_sqlsrv give SQL Server (expSQLServerDB), curl libSQL (expLibSQLDB, Turso listed after it). ffi
     * gives DuckDB (expDuckDBDB reaches libduckdb
     * through FFI) only when FFI may be used in this process: ffi.enable=preload, PHP's default, allows it on the
     * command line only, so a wizard in the web server would offer a database it cannot open.
     *
     * @param string $extension
     * @return string
     */
    static function typeOfExtension( $extension )
    {
        $extension = strtolower( (string)$extension );
        $types = array( 'pdo_firebird' => 'firebird', 'sqlsrv' => 'sqlserver', 'pdo_sqlsrv' => 'sqlserver', 'curl' => 'libsql' );
        if ( isset( $types[$extension] ) )
            return $types[$extension];
        if ( $extension === 'ffi' )
        {
            $usable = self::$FFIUsable !== null ? self::$FFIUsable : class_exists( 'expDuckDBFFI' ) && expDuckDBFFI::ffiUsable();
            return $usable ? 'duckdb' : '';
        }
        return $extension;
    }

    /**
     * Picks the default database type out of the available ones.
     *
     * @param array $types Available types, see foundDatabaseTypes()
     * @return array 'type' (null when nothing is available) and
     *               'preferred_missing' (true when the recommended type is
     *               not available and another one was taken instead)
     */
    function defaultChoice( $types )
    {
        $preferred = self::preferredDatabaseType();
        if ( in_array( $preferred, $types ) )
            return array( 'type' => $preferred, 'preferred_missing' => false );
        // without the recommended one, the first established database found, else the first one found
        $established = array_values( array_intersect( $types, self::ESTABLISHED_TYPES ) );
        if ( count( $established ) > 0 )
            return array( 'type' => $established[0], 'preferred_missing' => true );
        return array( 'type' => count( $types ) > 0 ? $types[0] : null,
                      'preferred_missing' => true );
    }

    /**
     * The databases of the page grouped by how proven their support is (setup.ini [DatabaseChoiceSettings]
     * GroupList), each group in the order of DisplayOrder, every database with what [DatabaseChoice_<type>] says of
     * it under 'choice' (group, level, extension, cluster, versions, tested, covers, same_engine, transactions).
     * Every database of $databaseList is in exactly one group; empty groups are left out.
     *
     * A database without a [DatabaseChoice_<type>] of a known group goes in the neutral group "other" with no level,
     * never in experimental: a stale INI cache must not label a database the wizard offers as experimental. Without
     * any settings (no GroupList), the groups are DEFAULT_GROUPS and SQLite and PostgreSQL stay recommended
     * (BUILT_IN_CHOICES). Either case is logged as a warning.
     *
     * Each group says whether the page folds it ('folded', FoldedGroupList, by default compatible and experimental)
     * and whether it is shown open ('open'): a folded group is closed unless it holds $selectedType, so the
     * preselected radio button is always visible. Recommended is never folded.
     * Display only: the list itself, its order and the preselected choice stay as display() makes them.
     *
     * @param array $databaseList entries of eZSetupDatabaseMap()
     * @param string|null $selectedType the type preselected on the page
     * @return array of array( 'identifier' => string, 'databases' => array, 'folded' => bool, 'open' => bool )
     */
    static function databaseGroups( array $databaseList, $selectedType = null )
    {
        $ini = eZINI::instance( 'setup.ini' );
        $listSetting = function ( $name ) use ( $ini ) {
            if ( !$ini->hasVariable( 'DatabaseChoiceSettings', $name ) )
                return null;
            return array_values( array_filter( array_map( 'trim', (array)$ini->variable( 'DatabaseChoiceSettings', $name ) ), 'strlen' ) );
        };

        $warnings = array();
        $groupList = $listSetting( 'GroupList' );
        if ( !$groupList )
        {
            $groupList = self::DEFAULT_GROUPS;
            $warnings[] = 'setup.ini [DatabaseChoiceSettings] GroupList is missing or empty (a stale INI cache?): ' .
                          'the built-in groups are used, SQLite and PostgreSQL as recommended';
        }
        // the neutral group is always there, right above experimental
        if ( !in_array( self::OTHER_GROUP, $groupList, true ) )
        {
            $position = array_search( 'experimental', $groupList, true );
            array_splice( $groupList, $position === false ? count( $groupList ) : $position, 0, array( self::OTHER_GROUP ) );
        }
        $foldedGroups = $listSetting( 'FoldedGroupList' );
        if ( $foldedGroups === null )
            $foldedGroups = self::DEFAULT_FOLDED_GROUPS;
        $foldedGroups = array_diff( $foldedGroups, array( 'recommended' ) );
        $order = $listSetting( 'DisplayOrder' );
        if ( !$order )
            $order = array_keys( self::BUILT_IN_CHOICES );
        $keys = array( 'group' => 'Group', 'level' => 'Level', 'extension' => 'Extension', 'cluster' => 'Cluster',
                       'versions' => 'Versions', 'tested' => 'Tested', 'covers' => 'Covers', 'same_engine' => 'SameEngine',
                       'transactions' => 'Transactions' );

        $grouped = array_fill_keys( $groupList, array() );
        $unsorted = array();
        foreach ( array_values( $databaseList ) as $position => $database )
        {
            $type = isset( $database['type'] ) ? (string)$database['type'] : '';
            $section = 'DatabaseChoice_' . $type;
            $choice = array();
            foreach ( $keys as $key => $setting )
            {
                $value = $ini->hasVariable( $section, $setting ) ? trim( (string)$ini->variable( $section, $setting ) ) : '';
                $choice[$key] = ( $value === '-' ) ? '' : $value;
            }
            // SQLite and PostgreSQL without a group of their own: the built-in defaults fill what the settings leave empty
            if ( $choice['group'] === '' && isset( self::BUILT_IN_CHOICES[$type] ) )
                foreach ( self::BUILT_IN_CHOICES[$type] as $key => $value )
                    if ( $choice[$key] === '' )
                        $choice[$key] = $value;
            if ( $choice['group'] === self::OTHER_GROUP || !isset( $grouped[$choice['group']] ) )
            {
                // neutral: no level that could say more (or less) than the settings do
                if ( $choice['group'] !== self::OTHER_GROUP )
                    $unsorted[] = $type;
                $choice['group'] = self::OTHER_GROUP;
                $choice['level'] = '';
            }
            $database['choice'] = $choice;
            $index = array_search( $type, $order, true );
            $grouped[$choice['group']][] = array( 'sort' => array( $index === false ? PHP_INT_MAX : $index, $position ),
                                                  'database' => $database );
        }
        if ( count( $unsorted ) > 0 )
            $warnings[] = 'setup.ini has no [DatabaseChoice_<type>] with a group of GroupList for ' . implode( ', ', $unsorted ) .
                          ' (a stale INI cache?): listed under "' . self::OTHER_GROUP . '"';
        self::$GroupWarnings = $warnings;
        foreach ( $warnings as $warning )
            eZDebug::writeWarning( $warning, __METHOD__ );

        $groups = array();
        foreach ( $grouped as $identifier => $entries )
        {
            if ( count( $entries ) == 0 )
                continue;
            usort( $entries, function ( $a, $b ) { return $a['sort'] <=> $b['sort']; } );
            $databases = array_column( $entries, 'database' );
            $folded = in_array( $identifier, $foldedGroups, true );
            $holdsSelected = $selectedType !== null && in_array( (string)$selectedType, array_column( $databases, 'type' ), true );
            $groups[] = array( 'identifier' => $identifier, 'databases' => $databases,
                               'folded' => $folded, 'open' => !$folded || $holdsSelected );
        }
        return $groups;
    }

    function init()
    {
        $databaseMap = eZSetupDatabaseMap();

        if ( $this->hasKickstartData() )
        {
            $data = $this->kickstartData();
            $extension = isset( $data['Type'] ) ? $data['Type'] : self::preferredDatabaseType();
            $map = array( 'postgresql' => 'pgsql',
                          'mysql' => 'mysqli',
                          'sqlite' => 'sqlite3',
                          'oracle' => 'oci8',
                          'mssql' => 'sqlserver',
                          'sqlsrv' => 'sqlserver',
                          'planetscale' => 'vitess',
                          'memsql' => 'singlestore',
                          'aurora-mysql' => 'aurora',
                          'auroramysql' => 'aurora',
                          'percona-server' => 'percona',
                          'percona-xtradb-cluster' => 'pxc',
                          'xtradb' => 'pxc',
                          'fb' => 'firebird',
                          'pdo_firebird' => 'firebird',
                          'duckdb' => 'duckdb',
                          'sqld' => 'libsql',
                          'monetdb' => 'monetdb',
                          'cockroach' => 'cockroachdb',
                          'crdb' => 'cockroachdb',
                          'yugabyte' => 'yugabytedb',
                          'ysql' => 'yugabytedb',
                          'aurora-postgresql' => 'aurorapostgresql',
                          'alloydbomni' => 'alloydb',
                          'timescale' => 'timescaledb',
                          'citusdata' => 'citus',
                          'cosmosdbpostgresql' => 'citus',
                          'ibm_db2' => 'db2',
                          'ifx' => 'informix',
                          'hana' => 'hana',
                          'saphana' => 'hana',
                          'ase' => 'ase',
                          'sybase' => 'ase',
                          'ezoracle' => 'oci8' );
            if ( isset( $map[$extension] ) )
                $extension = $map[$extension];
            // Type=odbc: the wizard type of the dialect ([database_choice] Dialect=sqlserver, postgresql, mysql or db2)
            if ( $extension === 'odbc' )
            {
                $odbcType = eZSetupODBCType( isset( $data['Dialect'] ) ? $data['Dialect'] : '' );
                if ( $odbcType !== null )
                    $extension = $odbcType;
            }

            if ( isset( $databaseMap[$extension] ) )
            {
                $this->PersistenceList['database_info'] = $databaseMap[$extension];
                return $this->kickstartContinueNextStep();
            }
        }

        $types = $this->foundDatabaseTypes();

        if ( eZSetupTestInstaller() == 'windows' )
        {
            $choice = $this->defaultChoice( $types );
            $type = $choice['type'] !== null ? $choice['type'] : 'mysqli';
            $this->PersistenceList['database_info'] = $databaseMap[$type];
            return true;
        }

        if ( count( $types ) != 1 )
        {
            return false;
        }

        $database = $databaseMap[$types[0]];
        $database['name'] = null;
        $this->PersistenceList['database_info'] = $database;

        return true;
    }

    function display()
    {
        // a database that cannot hold a site (NOT_OFFERED_TYPES) is never listed, not even as a variant of its driver
        $databaseMap = array_diff_key( eZSetupDatabaseMap(), array_flip( self::NOT_OFFERED_TYPES ) );
        $types = array_values( array_diff( $this->foundDatabaseTypes(), self::NOT_OFFERED_TYPES ) );
        $choice = $this->defaultChoice( $types );
        $preferred = self::preferredDatabaseType();

        // The default goes first, the rest keep the order setup.ini gives them.
        if ( $choice['type'] !== null )
        {
            $types = array_values( array_diff( $types, array( $choice['type'] ) ) );
            array_unshift( $types, $choice['type'] );
        }

        // The long-standing databases come first (MySQL/MariaDB, PostgreSQL, SQLite, MongoDB, Oracle), then SQL
        // Server, SQL Server over ODBC, Firebird and DuckDB, then the databases of the MySQL protocol (TiDB, Vitess,
        // SingleStore, Xpand, Aurora MySQL) and of the PostgreSQL wire protocol (CockroachDB, YugabyteDB, Neon,
        // Supabase, Aurora PostgreSQL), then every database added later, in the order setup.ini gives them.
        $first = array_values( array_intersect( $types, self::ESTABLISHED_TYPES ) );
        $later = array_values( array_diff( $types, self::ESTABLISHED_TYPES ) );
        // right below Oracle: SQL Server (native, then over ODBC), Firebird and DuckDB, then the rest
        $next = array_values( array_intersect( self::NEXT_TYPES, $later ) );
        $later = array_values( array_diff( $later, self::NEXT_TYPES ) );
        // last, the databases that need no PHP extension (MonetDB)
        foreach ( self::typesWithoutExtension() as $type )
            if ( !in_array( $type, $later ) )
                $later[] = $type;

        $availableDatabases = array();
        $databaseList = array();
        foreach ( $first as $type )
        {
            $database = $databaseMap[$type];
            $database['recommended'] = ( $type === $preferred );
            $databaseList[] = $database;
            $availableDatabases[$type] = true;
        }
        foreach ( $next as $type )
        {
            $database = $databaseMap[$type];
            $database['recommended'] = ( $type === $preferred );
            $databaseList[] = $database;
            $availableDatabases[$type] = true;
        }
        foreach ( $first as $type )
        {
            foreach ( $databaseMap as $variant => $entry )
            {
                if ( isset( $entry['php_extension'] ) && $entry['php_extension'] === $type && !isset( $availableDatabases[$variant] ) )
                {
                    $entry['recommended'] = false;
                    $databaseList[] = $entry;
                    $availableDatabases[$variant] = true;
                }
            }
        }
        foreach ( $later as $type )
        {
            if ( isset( $availableDatabases[$type] ) )
                continue;
            $database = $databaseMap[$type];
            $database['recommended'] = ( $type === $preferred );
            $databaseList[] = $database;
            $availableDatabases[$type] = true;
            foreach ( $databaseMap as $variant => $entry )
            {
                if ( isset( $entry['php_extension'] ) && $entry['php_extension'] === $type && !isset( $availableDatabases[$variant] ) )
                {
                    $entry['recommended'] = false;
                    $databaseList[] = $entry;
                    $availableDatabases[$variant] = true;
                }
            }
        }

        $databaseInfo = $choice['type'] !== null ? $databaseMap[$choice['type']] : false;
        if ( isset( $this->PersistenceList['database_info']['type'] ) &&
             isset( $availableDatabases[$this->PersistenceList['database_info']['type']] ) )
        {
            // Coming back to this page keeps what was chosen before.
            $databaseInfo = $this->PersistenceList['database_info'];
        }

        $this->Tpl->setVariable( 'database_list', $databaseList );
        $this->Tpl->setVariable( 'database_groups', self::databaseGroups( $databaseList, is_array( $databaseInfo ) && isset( $databaseInfo['type'] ) ? $databaseInfo['type'] : null ) );
        $this->Tpl->setVariable( 'database_info', $databaseInfo );
        $this->Tpl->setVariable( 'available_databases', $availableDatabases );
        $this->Tpl->setVariable( 'preferred_database', $databaseMap[$preferred] );
        $this->Tpl->setVariable( 'preferred_database_missing', $choice['preferred_missing'] );

        $result = array();
        // Display template
        $result['content'] = $this->Tpl->fetch( "design:setup/init/database_choice.tpl" );
        $result['path'] = array( array( 'text' => ezpI18n::tr( 'design/standard/setup/init',
                                                          'Database choice' ),
                                        'url' => false ) );
        return $result;
    }

}

?>
