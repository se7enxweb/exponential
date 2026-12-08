<?php
/**
 * File containing the expUpgradeRegistry class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The registered upgrade steps, in the order they run.
 *
 *   upgrade.ini [UpgradeSettings] StepList[]           the kernel's steps (class names)
 *   upgrade.ini [UpgradeSettings] ExtensionStepList[]  steps of extensions, added by their settings/upgrade.ini.append.php
 *
 * Order: by stage (code, libraries, database, scripts, finish), then by version (version_compare), then as declared;
 * a step that names another in after() comes after it. A class that does not exist or does not implement
 * expUpgradeStep, a duplicate id and an after() that names no step or makes a cycle are reported in errors().
 *
 * The lists are read from the files, never from the INI cache (settings()): an upgrade runs right after the code
 * changed, and where config.php turns the cache's file time check off (EZP_INI_FILEMTIME_CHECK false) the cached
 * upgrade.ini is still the one of the code before. The steps the new code added (6.0.15-user-notification-tables
 * ...) were then never seen by the run and stayed pending once the cache was cleared.
 *
 * @since 6.0.15
 * @package kernel
 */
class expUpgradeRegistry
{
    /** The stages in the order they run (permanent). */
    const STAGES = array( 'code', 'libraries', 'database', 'scripts', 'finish' );

    /** @var expUpgradeStep[] */
    protected $steps = array();

    /** @var string[] */
    protected $errors = array();

    /**
     * @param expUpgradeStep[] $steps in declared order
     * @param string[] $errors problems found while loading
     */
    public function __construct( array $steps, array $errors = array() )
    {
        $this->errors = $errors;
        $this->steps = self::order( $steps, $this->errors );
    }

    /**
     * upgrade.ini as the files on disk say now, with the overrides and the settings of the active extensions: read
     * past the INI cache, which may predate the code (see the class comment).
     *
     * @param string $rootDir
     * @return eZINI
     */
    public static function settings( $rootDir = 'settings' )
    {
        return new eZINI( 'upgrade.ini', $rootDir, null, false );
    }

    /**
     * The registry of the installation's settings.
     *
     * @param eZINI|null $ini upgrade.ini
     * @return expUpgradeRegistry
     */
    public static function fromSettings( $ini = null )
    {
        $ini = $ini ?: self::settings();
        $classes = array();
        foreach ( array( 'StepList', 'ExtensionStepList' ) as $list )
            if ( $ini->hasVariable( 'UpgradeSettings', $list ) )
                foreach ( (array)$ini->variable( 'UpgradeSettings', $list ) as $class )
                    if ( trim( (string)$class ) !== '' )
                        $classes[] = trim( (string)$class );
        foreach ( self::accessExtensionStepClasses() as $class )
            $classes[] = $class;
        return self::fromClasses( $classes );
    }

    /**
     * The ExtensionStepList[] of extensions that are active in a siteaccess only (ActiveAccessExtensions[]): an upgrade
     * runs for the whole installation, outside any siteaccess, so their settings/upgrade.ini.append.php is never part
     * of upgrade.ini and their steps were never registered (a theme active for one siteaccess, 2026-12-08: its SSR
     * bundle step did not run). Read from the files, as settings() is (past the INI cache).
     *
     * @param string $settingsDir the installation's settings directory
     * @param string|null $extensionDir the extension directory (eZExtension::baseDirectory() by default)
     * @return string[] class names
     */
    public static function accessExtensionStepClasses( $settingsDir = 'settings', $extensionDir = null )
    {
        $extensionDir = $extensionDir === null ? eZExtension::baseDirectory() : $extensionDir;
        $global = array();
        $site = new eZINI( 'site.ini', $settingsDir, null, false );
        if ( $site->hasVariable( 'ExtensionSettings', 'ActiveExtensions' ) )
            $global = array_map( 'trim', (array)$site->variable( 'ExtensionSettings', 'ActiveExtensions' ) );
        $access = array();
        foreach ( (array)glob( $settingsDir . '/siteaccess/*', GLOB_ONLYDIR ) as $dir )
        {
            foreach ( array( 'site.ini.append.php', 'site.ini.append', 'site.ini' ) as $file )
            {
                if ( !is_file( $dir . '/' . $file ) )
                    continue;
                $ini = new eZINI( $file, $dir, null, false, null, true );
                if ( $ini->hasVariable( 'ExtensionSettings', 'ActiveAccessExtensions' ) )
                    foreach ( (array)$ini->variable( 'ExtensionSettings', 'ActiveAccessExtensions' ) as $extension )
                        if ( ( $extension = trim( (string)$extension ) ) !== '' && !in_array( $extension, $global, true ) )
                            $access[$extension] = true;
            }
        }
        $classes = array();
        foreach ( array_keys( $access ) as $extension )
        {
            $dir = $extensionDir . '/' . $extension . '/settings';
            foreach ( array( 'upgrade.ini.append.php', 'upgrade.ini.append' ) as $file )
            {
                if ( !is_file( $dir . '/' . $file ) )
                    continue;
                $ini = new eZINI( $file, $dir, null, false, null, true );
                if ( $ini->hasVariable( 'UpgradeSettings', 'ExtensionStepList' ) )
                    foreach ( (array)$ini->variable( 'UpgradeSettings', 'ExtensionStepList' ) as $class )
                        if ( trim( (string)$class ) !== '' )
                            $classes[] = trim( (string)$class );
            }
        }
        return array_values( array_unique( $classes ) );
    }

    /**
     * @param string[] $classes
     * @return expUpgradeRegistry
     */
    public static function fromClasses( array $classes )
    {
        $steps = array();
        $errors = array();
        foreach ( array_unique( $classes ) as $class )
        {
            if ( !class_exists( $class ) )
            {
                $errors[] = "the step class $class does not exist (autoloads not regenerated, or the extension is not active)";
                continue;
            }
            $step = new $class();
            if ( !$step instanceof expUpgradeStep )
            {
                $errors[] = "the class $class is not an upgrade step (expUpgradeStep)";
                continue;
            }
            $steps[] = $step;
        }
        return new self( $steps, $errors );
    }

    /** @return expUpgradeStep[] every step, in order */
    public function steps()
    {
        return $this->steps;
    }

    /**
     * The steps of some stages, in order.
     *
     * @param string[] $stages
     * @return expUpgradeStep[]
     */
    public function stageSteps( array $stages )
    {
        $out = array();
        foreach ( $this->steps as $step )
            if ( in_array( $step->stage(), $stages, true ) )
                $out[] = $step;
        return $out;
    }

    /**
     * @param string $id
     * @return expUpgradeStep|null
     */
    public function get( $id )
    {
        foreach ( $this->steps as $step )
            if ( $step->id() === $id )
                return $step;
        return null;
    }

    /** @return string[] */
    public function errors()
    {
        return $this->errors;
    }

    /**
     * The steps in the order they run. Pure: no settings, no database.
     *
     * @param expUpgradeStep[] $steps in declared order
     * @param string[] $errors problems are added here
     * @return expUpgradeStep[]
     */
    public static function order( array $steps, array &$errors = array() )
    {
        $byId = array();
        $declared = array();
        foreach ( array_values( $steps ) as $i => $step )
        {
            $id = $step->id();
            if ( isset( $byId[$id] ) )
            {
                $errors[] = "two steps have the id $id (" . get_class( $byId[$id] ) . ', ' . get_class( $step ) . ')';
                continue;
            }
            if ( !in_array( $step->stage(), self::STAGES, true ) )
            {
                $errors[] = "the step $id names the unknown stage " . $step->stage();
                continue;
            }
            $byId[$id] = $step;
            $declared[$id] = $i;
        }
        $stageRank = array_flip( self::STAGES );
        $ids = array_keys( $byId );
        usort( $ids, function ( $a, $b ) use ( $byId, $declared, $stageRank ) {
            $sa = $stageRank[$byId[$a]->stage()];
            $sb = $stageRank[$byId[$b]->stage()];
            if ( $sa !== $sb )
                return $sa - $sb;
            $v = version_compare( $byId[$a]->version(), $byId[$b]->version() );
            if ( $v !== 0 )
                return $v;
            return $declared[$a] - $declared[$b];
        } );

        // dependencies: a step waits for what it names in after(); stable otherwise
        $requires = array();
        foreach ( $byId as $id => $step )
        {
            $requires[$id] = $step->after();
            foreach ( $step->after() as $dep )
                if ( !isset( $byId[$dep] ) )
                    $errors[] = "the step $id runs after $dep, which is not registered";
        }
        $blocked = array();
        $ordered = array();
        foreach ( expDependencyOrder::sort( $ids, $requires, $blocked ) as $id )
            $ordered[] = $byId[$id];
        if ( $blocked )
            $errors[] = 'the steps ' . implode( ', ', $blocked ) . ' wait for each other (a cycle in after())';
        // a dependency may not sit in a later stage
        foreach ( $ordered as $step )
            foreach ( $step->after() as $dep )
                if ( isset( $byId[$dep] ) && $stageRank[$byId[$dep]->stage()] > $stageRank[$step->stage()] )
                    $errors[] = 'the step ' . $step->id() . " runs after $dep, which is in a later stage";
        return $ordered;
    }
}
