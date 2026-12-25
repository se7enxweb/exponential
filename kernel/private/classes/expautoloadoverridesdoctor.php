<?php
/**
 * File containing the expAutoloadOverridesDoctor class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package kernel
 */

/**
 * The checks of ./console exp:autoload:overrides (list, check, explain): what the override scan
 * (bin/php/ezpgenerateautoloads.php -o) found, read from var/autoload/ezp_override_state.php, and whether the
 * installation loads it as intended.
 *
 * Each finding has a level: INFO and NOTICE report, WARNING asks for a look (a file an override replaces has changed,
 * the arrays are not current), FAIL means the overrides cannot work as generated (an override file inside the engine
 * archive, a kernel class in Composer's class map, the override loader not first). Only FAIL makes check() fail: two
 * copies of one class and a changed replaced file never do.
 *
 * Reads files only; writes nothing. The inputs a test needs to set are options of the constructor.
 *
 * @package kernel
 */
class expAutoloadOverridesDoctor
{
    const INFO = 'INFO';
    const NOTICE = 'NOTICE';
    const WARNING = 'WARNING';
    const FAIL = 'FAIL';
    const PASS = 'PASS';

    /** @var string */
    protected $root;

    /** @var eZAutoloadGenerator|null */
    protected $generator;

    /** @var array */
    protected $options;

    /** @var array */
    protected $findings = array();

    /**
     * @param string $root the installation root
     * @param eZAutoloadGenerator|null $generator a generator for the installation (Composer lookups, the scan of
     *        inactive extensions); made when needed
     * @param array $options
     *        - overridesOn (bool): EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE, default the constant
     *        - loaders (array): spl_autoload_functions(), default the running process's
     *        - archiveFiles (array|null): the files of the engine archive, default read from the index beside it
     *        - preloaded (array): classes opcache.preload declared, default read from OPcache
     *        - scanInactive (bool): look for overrides left in inactive extensions (a scan), default true
     */
    public function __construct( $root, ?eZAutoloadGenerator $generator = null, array $options = array() )
    {
        $this->root = rtrim( (string)$root, '/\\' );
        $this->generator = $generator;
        $this->options = $options + array( 'scanInactive' => true );
    }

    /**
     * The state file, null when there is none.
     *
     * @return array|null
     */
    public function state()
    {
        $file = $this->root . '/var/autoload/ezp_override_state.php';
        $state = is_file( $file ) ? @include $file : null;
        return is_array( $state ) && isset( $state['overrides'] ) ? $state : null;
    }

    /**
     * The override array as autoload.php reads it: class => file. An empty array when there is none.
     *
     * @return array
     */
    public function map()
    {
        $file = $this->root . '/var/autoload/ezp_override.php';
        $map = is_file( $file ) ? @include $file : array();
        return is_array( $map ) ? $map : array();
    }

    /**
     * Runs every check.
     *
     * @return array list of array( level, check, message )
     */
    public function check()
    {
        $this->findings = array();
        $state = $this->state();
        $map = $this->map();
        $on = array_key_exists( 'overridesOn', $this->options ) ? (bool)$this->options['overridesOn']
            : ( defined( 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE' ) && EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE );

        $this->add( self::INFO, 'switch', 'EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE is ' . ( $on ? 'on: the overrides are loaded' : 'off: no override is loaded' ) );
        if ( !$on && $map )
            $this->add( self::WARNING, 'switch', count( $map ) . ' override(s) generated, but EZP_AUTOLOAD_ALLOW_KERNEL_OVERRIDE is off in config.php: none of them is loaded' );

        if ( $state === null )
        {
            if ( is_file( $this->root . '/var/autoload/ezp_override.php' ) )
                $this->add( self::WARNING, 'state', 'var/autoload/ezp_override.php has no state file beside it (written before 6.0.15): it is still loaded; '
                                                   . 'regenerate it (php bin/php/ezpgenerateautoloads.php -o) so the overrides can be checked' );
            else
                $this->add( self::INFO, 'state', 'no override array generated (php bin/php/ezpgenerateautoloads.php -o)' );
        }
        else
        {
            $this->checkState( $state, $map );
        }

        $this->checkArchive( $map );
        $this->checkComposerClassMap();
        $this->checkLoaderOrder( $on, $map );
        $this->checkPreload( $map );
        $this->checkIgnoreFile();
        if ( !empty( $this->options['scanInactive'] ) )
            $this->checkInactive();

        return $this->findings;
    }

    /**
     * FAIL when a finding is a FAIL, else PASS.
     *
     * @param array $findings
     * @return string
     */
    public static function status( array $findings )
    {
        foreach ( $findings as $finding )
        {
            if ( $finding[0] === self::FAIL )
                return self::FAIL;
        }
        return self::PASS;
    }

    /**
     * Which loader answers for $class, from which file, and why: in the order of the queue (the override loader,
     * Composer, the kernel's autoloader with its kernel, extension and override arrays).
     *
     * @param string $class
     * @return array list of array( loader, file or null, why )
     */
    public function explain( $class )
    {
        $class = ltrim( (string)$class, '\\' );
        $lines = array();
        $state = $this->state();
        $map = $this->map();
        if ( isset( $map[$class] ) )
        {
            $override = $state !== null && isset( $state['overrides'][$class] ) ? $state['overrides'][$class] : null;
            $lines[] = array( 'expOverrideAutoloader', $map[$class],
                              'override' . ( $override ? " ({$override['kind']}) from the extension {$override['extension']}, replacing {$override['replaced']}" : '' )
                              . ' -- answers first' );
        }
        else if ( $state !== null && isset( $state['overrides'][$class] ) && $state['overrides'][$class]['kind'] === 'extension' )
        {
            $override = $state['overrides'][$class];
            $lines[] = array( 'ezpAutoloader', $override['file'], "declared by more than one active extension: the copy of {$override['extension']} "
                              . 'was registered first and is the one the extension array names' );
        }
        $composer = $this->generator()->composerFile( $class );
        if ( $composer !== null )
            $lines[] = array( 'Composer', $composer, isset( $map[$class] ) ? 'known to Composer, replaced by the override' : 'known to Composer (class map, PSR-4 or PSR-0)' );
        $kernel = @include $this->root . '/autoload/ezp_kernel.php';
        $extension = @include $this->root . '/var/autoload/ezp_extension.php';
        if ( is_array( $kernel ) && isset( $kernel[$class] ) )
            $lines[] = array( 'ezpAutoloader', $kernel[$class], 'kernel array (autoload/ezp_kernel.php)' . ( $lines ? '; not reached' : '' ) );
        if ( is_array( $extension ) && isset( $extension[$class] ) )
            $lines[] = array( 'ezpAutoloader', $extension[$class], 'extension array (var/autoload/ezp_extension.php)' . ( $lines ? '; only if nothing before answers' : '' ) );
        if ( !$lines )
            $lines[] = array( null, null, 'no autoload array and no Composer map knows this class' );
        return $lines;
    }

    // ---------------------------------------------------------------- the checks

    protected function checkState( array $state, array $map )
    {
        $overrides = (array)$state['overrides'];
        $loaded = 0;
        foreach ( $overrides as $class => $override )
        {
            $version = $override['package'] !== null ? " ({$override['package']}" . ( $override['version'] !== null ? " {$override['version']}" : '' ) . ')' : '';
            if ( $override['kind'] !== 'extension' )
                $loaded++;
            $this->add( self::INFO, 'override', "{$override['kind']}: {$class} from {$override['file']} (extension {$override['extension']}) replaces {$override['replaced']}{$version}" );
            foreach ( (array)$override['skipped'] as $skipped )
                $this->add( self::NOTICE, 'skipped', "{$class}: kept {$override['file']}; skipped {$skipped['file']} ({$skipped['rule']})" );

            // the replaced file as it is now
            $now = @sha1_file( $this->root . '/' . $override['replaced'] );
            if ( $override['replaced_sha1'] !== null && $now !== false && $now !== $override['replaced_sha1'] )
                $this->add( self::WARNING, 'replaced', "the file the override of {$class} replaces has changed since the overrides were generated: "
                                                     . "{$override['replaced']}; review {$override['file']} and regenerate" );
        }
        foreach ( (array)( isset( $state['replaced_changed'] ) ? $state['replaced_changed'] : array() ) as $class => $change )
            $this->add( self::WARNING, 'replaced', "the file the override of {$class} replaces changed before the last generation: {$change['replaced']}"
                                                 . ( $change['old_version'] !== '' || $change['new_version'] !== '' ? " (version {$change['old_version']} -> {$change['new_version']})" : '' )
                                                 . '; review the override' );
        foreach ( (array)( isset( $state['winner_changed'] ) ? $state['winner_changed'] : array() ) as $class => $change )
            $this->add( self::NOTICE, 'winner', "the winning copy of {$class} changed at the last generation: {$change['old']} -> {$change['new']}" );

        if ( eZAutoloadGenerator::overrideMapHash( $map ) !== $state['hash'] )
            $this->add( self::WARNING, 'state', 'var/autoload/ezp_override.php does not match its state file: regenerate (php bin/php/ezpgenerateautoloads.php -o)' );

        $this->add( self::INFO, 'summary', count( $map ) . ' override(s) loaded by the override loader, ' . ( count( $overrides ) - $loaded )
                                           . ' class(es) of several extensions resolved by the extension array; map hash ' . $state['hash']
                                           . ( $map ? ' (a Velocity worker loads the map at its start: exp:velocity deploy restarts it)' : '' ) );
    }

    protected function checkArchive( array $map )
    {
        $files = array_key_exists( 'archiveFiles', $this->options ) ? $this->options['archiveFiles'] : $this->archiveFiles();
        if ( $files === null )
            return;
        $files = array_flip( (array)$files );
        foreach ( $map as $class => $file )
        {
            if ( isset( $files[$file] ) )
                $this->add( self::FAIL, 'archive', "the override file of {$class} ({$file}) is inside the engine archive, where an override cannot be" );
        }
    }

    /**
     * The files of the engine archive (EXP_ENGINE_PHAR, else dist/engine.phar), from the index beside it; null without.
     *
     * @return array|null
     */
    protected function archiveFiles()
    {
        $archive = defined( 'EXP_ENGINE_PHAR' ) ? EXP_ENGINE_PHAR : $this->root . '/dist/engine.phar';
        $index = $archive . '.index.json';
        if ( !is_file( $index ) )
            return null;
        $data = json_decode( (string)file_get_contents( $index ), true );
        return is_array( $data ) && isset( $data['files'] ) && is_array( $data['files'] ) ? array_keys( $data['files'] ) : null;
    }

    protected function checkComposerClassMap()
    {
        $dir = $this->generator()->composerDirectory();
        $classMap = $dir !== null && is_file( "$dir/autoload_classmap.php" ) ? @include "$dir/autoload_classmap.php" : array();
        if ( !is_array( $classMap ) || !$classMap )
            return;
        $kernel = @include $this->root . '/autoload/ezp_kernel.php';
        $found = 0;
        foreach ( is_array( $kernel ) ? $kernel : array() as $class => $file )
        {
            if ( isset( $classMap[$class] ) )
            {
                $found++;
                $this->add( self::FAIL, 'composer', "Composer's class map holds the kernel class {$class} ({$classMap[$class]}): Composer loads it before the kernel and every override" );
            }
        }
        if ( !$found )
            $this->add( self::PASS, 'composer', "Composer's class map holds no kernel class name" );
    }

    protected function checkLoaderOrder( $on, array $map )
    {
        if ( !$on || !$map )
            return;
        $loaders = array_key_exists( 'loaders', $this->options ) ? (array)$this->options['loaders'] : (array)spl_autoload_functions();
        $first = reset( $loaders );
        $isOverride = is_array( $first ) && isset( $first[0], $first[1] ) && is_string( $first[0] )
                      && strcasecmp( $first[0], 'expOverrideAutoloader' ) === 0 && $first[1] === 'load';
        if ( $isOverride )
            $this->add( self::PASS, 'order', 'the override loader is the first autoloader' );
        else
            $this->add( self::FAIL, 'order', 'the override loader is not the first autoloader: a loader registered in front of it can answer for an overridden class' );
    }

    protected function checkPreload( array $map )
    {
        $preloaded = array_key_exists( 'preloaded', $this->options ) ? (array)$this->options['preloaded'] : $this->preloadedClasses();
        foreach ( array_intersect( array_keys( $map ), $preloaded ) as $class )
            $this->add( self::FAIL, 'preload', "the overridden class {$class} is preloaded (opcache.preload): the override can never load in that process" );
    }

    /**
     * @return array the classes opcache.preload declared in this process
     */
    protected function preloadedClasses()
    {
        if ( !function_exists( 'opcache_get_status' ) || (string)ini_get( 'opcache.preload' ) === '' )
            return array();
        $status = @opcache_get_status( false );
        return is_array( $status ) && isset( $status['preload_statistics']['classes'] ) ? (array)$status['preload_statistics']['classes'] : array();
    }

    protected function checkIgnoreFile()
    {
        $file = $this->root . '/.autoloadignore';
        if ( !is_file( $file ) )
            return;
        foreach ( explode( "\n", (string)file_get_contents( $file ) ) as $line )
        {
            $line = trim( $line );
            if ( $line === '' || $line[0] === '#' )
                continue;
            // an expression fragment with nothing but escaped dots is a path; others are not checked
            $path = str_replace( '\\.', '.', $line );
            if ( preg_match( '/[\\\\\\[\\]()*+?{}|^$]/', $path ) )
                continue;
            if ( !file_exists( $this->root . '/' . $path ) )
                $this->add( self::NOTICE, 'ignore', ".autoloadignore line '{$line}' matches nothing" );
        }
    }

    protected function checkInactive()
    {
        foreach ( $this->generator()->inactiveOverrides() as $class => $found )
            $this->add( self::INFO, 'inactive', "{$found['kind']} class {$class} in {$found['file']}: the extension {$found['extension']} is not active, so it is not an override" );
    }

    // ---------------------------------------------------------------- helpers

    protected function add( $level, $check, $message )
    {
        $this->findings[] = array( $level, $check, $message );
    }

    /**
     * @return eZAutoloadGenerator
     */
    protected function generator()
    {
        if ( $this->generator === null )
        {
            $this->generator = new eZAutoloadGenerator( new ezpAutoloadGeneratorOptions(
                array( 'basePath' => $this->root, 'searchKernelOverride' => true, 'writeFiles' => false ) ) );
        }
        return $this->generator;
    }
}
