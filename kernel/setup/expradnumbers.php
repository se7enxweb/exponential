<?php
/**
 * The extension points in numbers: one report, used by the admin pages (setup/rad, setup/radsurvey), by the command
 * exp:rad:survey, by the documentation and by the committed file share/extension-points.json, so that none of them
 * can say something else than the others.
 *
 * It counts nothing itself: the total and its groups come from expRADSurvey, the curated list from expRADCatalogue.
 *
 * Guide: doc/eng-us/bc/6.0/rad-extension-surface.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

if ( !class_exists( 'expRADNumbers', false ) ) {
class expRADNumbers
{
    /** The committed numbers of the reference installation, relative to the installation's root. */
    const DATA_FILE = 'share/extension-points.json';

    /** The command that prints the numbers of an installation. */
    const COMMAND = './console exp:rad:survey';

    /** The command that writes the committed numbers and the documentation, on a fresh default installation. */
    const REFRESH_COMMAND = './console exp:rad:survey --write-docs';

    /** The command that writes only the numbers of the curated list, in any checkout. */
    const REFRESH_CURATED_COMMAND = './console exp:rad:survey --write-docs --curated-only';

    /** How far the total may be from the committed one, in percent, before compare() calls it a drift. */
    const TOLERANCE_TOTAL = 5;

    /** The same for one group of the total, in percent, and never less than TOLERANCE_GROUP_POINTS points. */
    const TOLERANCE_GROUP = 10;
    const TOLERANCE_GROUP_POINTS = 15;

    /**
     * The figures that are not added to the total, because they say what is inside a group of it or are no
     * extension points: count key of the survey => what it is.
     *
     * @return array
     */
    public static function additional()
    {
        return array(
            'ini'                        => 'ini files read',
            'aliases'                    => 'settings whose value is an alias, inside the settings that name a class',
            'broken'                     => 'settings whose value looks like a class and is not one, inside the settings that name a class',
            'implemented'                => 'interfaces and abstract classes something implements, inside the interfaces and abstract classes',
            'modules'                    => 'modules',
            'policies'                   => 'policy functions',
            'operators'                  => 'template operators, inside the template operators and functions',
            'functions'                  => 'template functions, inside the template operators and functions',
            'runnable_commands'          => 'commands, inside the commands, cronjob parts and views as classes',
            'runnable_cronjobs'          => 'cronjob parts, inside the commands, cronjob parts and views as classes',
            'runnable_views'             => 'views, inside the commands, cronjob parts and views as classes',
            'ini_actions'                => 'actions of exp:ini, inside the settings that name a class',
            'ini_scope_providers'        => 'scope providers of exp:ini, inside the settings that name a class',
            'content_job_types'          => 'content job types, inside the settings that name a class',
            'registries'                 => 'entries of all registries: in the total as settings or as registry entries, or only listed',
            'registries_declared'        => 'registries declared in rad.ini',
            'registries_declared_by'     => 'sources that declare registries (the kernel and extensions)',
            'registries_declared_entries' => 'entries of the registries declared in rad.ini, inside the entries of all registries',
            'registries_waiting'         => 'registry entries waiting for an extension that is not active',
            'registries_broken'          => 'registry entries that cannot work' );
    }

    /**
     * The numbers of this installation. The total is the first entry, its groups the second: every group is counted
     * once and the sum of the groups is the total.
     *
     * @param array|null $survey expRADSurvey::survey(), when the caller has it
     * @return array total, groups (key, label, count), curated, not_added_to_total, version, counted, installation, check
     */
    public static function report( $survey = null )
    {
        self::load();
        $survey = $survey === null ? expRADSurvey::survey() : $survey;
        $counts = $survey['counts'];

        $groups = array();
        foreach ( expRADSurvey::totalGroups() as $key => $group )
            $groups[] = array( 'key' => $key, 'label' => $group['label'], 'count' => (int) $counts[$key] );

        $additional = array();
        foreach ( array_keys( self::additional() ) as $key )
            $additional[$key] = isset( $counts[$key] ) ? (int) $counts[$key] : 0;

        return array(
            'total'              => (int) $counts['total'],
            'groups'             => $groups,
            'curated'            => self::curated(),
            'not_added_to_total' => $additional,
            'version'            => self::version(),
            'counted'            => date( 'Y-m-d' ),
            'installation'       => self::installation(),
            'check'              => self::COMMAND );
    }

    /**
     * The version, with its state only when it is not a stable one: 6.0.15, 6.0.15alpha9.
     *
     * @return string
     */
    protected static function version()
    {
        if ( !class_exists( 'ExponentialSDK' ) )
            return '';

        return ExponentialSDK::VERSION_MAJOR . '.' . ExponentialSDK::VERSION_MINOR . '.' . ExponentialSDK::VERSION_RELEASE
               . ( ExponentialSDK::VERSION_STATE === 'stable' ? '' : ExponentialSDK::VERSION_STATE );
    }

    /**
     * The curated list: the points explained one by one on setup/rad and in the documentation.
     *
     * @return array total, with_tool, without_tool
     */
    public static function curated()
    {
        self::load();
        $coverage = expRADCatalogue::coverage();

        return array( 'total'        => $coverage['total'],
                      'with_tool'    => $coverage['covered'],
                      'without_tool' => $coverage['total'] - $coverage['covered'] );
    }

    /**
     * What was read: every installation has its own numbers, so the numbers say whose they are.
     *
     * @return array kind, siteaccess, database, extensions (the extension directories, active or not), active_extensions
     */
    public static function installation()
    {
        $present = array_map( 'basename', array_filter( (array) glob( 'extension/*', GLOB_ONLYDIR ) ) );
        sort( $present );
        $active = class_exists( 'eZExtension' ) ? array_values( array_intersect( $present, (array) eZExtension::activeExtensions() ) ) : array();

        $committed = self::committed();
        $reference = is_array( $committed ) && isset( $committed['installation']['extensions'] ) ? $committed['installation']['extensions'] : array();
        $installed = is_file( 'settings/override/site.ini.append.php' );

        return array(
            'kind'              => !$installed ? 'code without an installed site'
                                 : ( $present === $reference ? 'default installation' : 'installation with extensions of its own' ),
            'siteaccess'        => isset( $GLOBALS['eZCurrentAccess']['name'] ) ? (string) $GLOBALS['eZCurrentAccess']['name'] : '',
            'database'          => self::database(),
            'extensions'        => $present,
            'active_extensions' => count( $active ) );
    }

    /**
     * The kind of database the installation runs on, never its name or address: SQLite, MySQL, PostgreSQL ...
     *
     * @return string empty without a connection
     */
    protected static function database()
    {
        if ( !class_exists( 'eZDB' ) || !eZDB::hasInstance() )
            return '';

        $kind  = (string) eZDB::instance()->databaseName();
        $names = array( 'sqlite' => 'SQLite', 'sqlite3' => 'SQLite', 'mysql' => 'MySQL', 'postgresql' => 'PostgreSQL',
                        'oracle' => 'Oracle', 'mongo' => 'MongoDB', 'SQLServer' => 'SQL Server' );

        return isset( $names[$kind] ) ? $names[$kind] : $kind;
    }

    /**
     * The extension directories that neither the kernel nor Composer brought: the documentation is never written from
     * an installation that has one, because its names would be published.
     *
     * @return string[]
     */
    public static function foreignExtensions()
    {
        $known     = array();
        $installed = is_file( 'vendor/composer/installed.json' ) ? json_decode( (string) file_get_contents( 'vendor/composer/installed.json' ), true ) : array();
        foreach ( isset( $installed['packages'] ) ? $installed['packages'] : array() as $package )
            if ( isset( $package['install-path'] ) )
                $known[] = basename( rtrim( $package['install-path'], '/' ) );

        // the extensions of the kernel's own repository are the ones its file list names
        if ( preg_match_all( '#^[0-9a-f]{32}\s+extension/([^/]+)/#m', (string) @file_get_contents( 'share/filelist.md5' ), $m ) )
            $known = array_merge( $known, $m[1] );

        return array_values( array_diff( array_map( 'basename', array_filter( (array) glob( 'extension/*', GLOB_ONLYDIR ) ) ), $known ) );
    }

    /**
     * What the admin pages show, with the numbers as text in the form of the page's locale: the total, the curated
     * list, the groups of the total, and the figures that are not added to it.
     *
     * @param array|null $survey expRADSurvey::survey(), when the caller has it
     * @return array total, explained, with_tool, groups and registries (label, text, section, counted, description),
     *               ini, registry_entries, registry_settings, waiting, broken
     */
    public static function page( $survey = null )
    {
        self::load();
        $survey  = $survey === null ? expRADSurvey::survey() : $survey;
        $counts  = $survey['counts'];
        $curated = self::curated();

        $groups     = array();
        $registries = array();
        $inSettings = 0;
        foreach ( expRADSurvey::groupCounts( $survey ) as $group )
        {
            $entry = array( 'label'       => $group['label'],
                            'text'        => self::format( $group['count'] ),
                            'section'     => $group['section'],
                            'counted'     => $group['counted'] > 0 ? self::format( $group['counted'] ) : '',
                            'description' => isset( $group['description'] ) ? $group['description'] : '' );
            if ( $group['in_total'] )
                $groups[] = $entry;
            else
            {
                $registries[] = $entry;
                $inSettings += $group['counted'];
            }
        }

        return array( 'total'             => self::format( $counts['total'] ),
                      'explained'         => self::format( $curated['total'] ),
                      'with_tool'         => self::format( $curated['with_tool'] ),
                      'groups'            => $groups,
                      'registries'        => $registries,
                      'ini'               => self::format( $counts['ini'] ),
                      'registry_entries'  => self::format( $counts['registries'] ),
                      'registry_settings' => self::format( $inSettings ),
                      'waiting'           => $counts['registries_waiting'] > 0 ? self::format( $counts['registries_waiting'] ) : '',
                      'broken'            => $counts['registries_broken'] > 0 ? self::format( $counts['registries_broken'] ) : '' );
    }

    /**
     * A whole number with the thousands separator of a locale.
     *
     * @param int $number
     * @param string|null $separator null: the one of the current locale
     * @return string
     */
    public static function format( $number, $separator = null )
    {
        if ( $separator === null )
            $separator = class_exists( 'eZLocale' ) ? (string) eZLocale::instance()->thousandsSeparator() : ',';

        return number_format( (float) $number, 0, '.', $separator );
    }

    /**
     * The committed numbers.
     *
     * @param string $root the installation's root, with a slash at the end, or '' for the current directory
     * @return array|null null when the file is missing or no JSON
     */
    public static function committed( $root = '' )
    {
        $file = $root . self::DATA_FILE;
        $data = is_file( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;

        return is_array( $data ) ? $data : null;
    }

    /**
     * The JSON text of a report, as it is committed and printed.
     *
     * @param array $report
     * @return string
     */
    public static function json( array $report )
    {
        return json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "\n";
    }

    /**
     * Compares the numbers of a default installation with the committed ones.
     *
     *  fail   something is wrong whatever the numbers are: the groups do not add up to the total, or the curated list
     *         was changed and the committed numbers were not
     *  drift  the total or a group moved further than the tolerance: time to refresh the committed numbers
     *  note   it moved less than that, as it does with every new view or setting
     *
     * @param array $committed
     * @param array $current report()
     * @return array of array( level, text )
     */
    public static function compare( array $committed, array $current )
    {
        $found = array();
        foreach ( array( 'the committed numbers' => $committed, 'this installation' => $current ) as $whose => $numbers )
        {
            $sum = array_sum( array_column( $numbers['groups'], 'count' ) );
            if ( $sum !== $numbers['total'] )
                $found[] = array( 'level' => 'fail', 'text' => "$whose: the groups add up to $sum and the total says {$numbers['total']}" );
        }

        foreach ( $current['curated'] as $key => $count )
            if ( !isset( $committed['curated'][$key] ) || $committed['curated'][$key] !== $count )
                $found[] = array( 'level' => 'fail',
                                  'text'  => "curated list, $key: " . ( isset( $committed['curated'][$key] ) ? $committed['curated'][$key] : 'nothing' )
                                             . " committed, $count in kernel/setup/expradcatalogue.php (" . self::REFRESH_CURATED_COMMAND . ')' );

        $found = array_merge( $found, self::difference( 'total', $committed['total'], $current['total'], self::TOLERANCE_TOTAL, 0 ) );
        $was   = array_column( $committed['groups'], 'count', 'key' );
        foreach ( $current['groups'] as $group )
            $found = array_merge( $found, self::difference( $group['label'], isset( $was[$group['key']] ) ? $was[$group['key']] : 0, $group['count'],
                                                            self::TOLERANCE_GROUP, self::TOLERANCE_GROUP_POINTS ) );

        return $found;
    }

    /**
     * @param string $what
     * @param int $was
     * @param int $is
     * @param int $percent
     * @param int $points
     * @return array nothing, or one entry of compare()
     */
    protected static function difference( $what, $was, $is, $percent, $points )
    {
        if ( $was === $is )
            return array();

        return array( array( 'level' => abs( $is - $was ) > max( $was * $percent / 100, $points ) ? 'drift' : 'note',
                             'text'  => "$what: $was committed, $is here (" . sprintf( '%+d', $is - $was ) . ')' ) );
    }

    /** Loads the two sources of the numbers where the autoload maps are not there (a bare unit test). */
    protected static function load()
    {
        if ( !class_exists( 'expRADCatalogue' ) )
            require_once __DIR__ . '/expradcatalogue.php';
        if ( !class_exists( 'expRADSurvey' ) )
            require_once __DIR__ . '/expradsurvey.php';
    }
}
}
