<?php
/**
 * @description Prepare an installation for a read-only code directory: autoloads, INI and template caches, translations, packed assets, the writable link
 * @alias exp:build
 *
 * File containing the exp:build command (bin/php/expbuild.php); guide: doc/eng-us/features/6.0/readonly-runtime.md.
 * Redmine #16915 (add-readonly-runtime, D3).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expbuild extends \Exponential\Runnable\Command
{
    /** Every step, in order */
    const STEPS = array( 'autoloads', 'ini', 'templates', 'translations', 'assets', 'image-aliases', 'seed', 'link' );

    /** Steps run when not selected: image-aliases only on request */
    const DEFAULT_STEPS = array( 'autoloads', 'ini', 'templates', 'translations', 'assets', 'seed', 'link' );

    /** The INI files compiled for each siteaccess, besides every *.ini of settings/ */
    const EXTRA_INI = array( 'site.ini', 'design.ini', 'content.ini', 'override.ini', 'image.ini', 'file.ini', 'menu.ini',
                             'toolbar.ini', 'template.ini', 'i18n.ini', 'module.ini', 'datatype.ini', 'browse.ini' );

    public function run()
    {
        // the build writes the seed into var/ of the checkout and makes the link; EXP_WRITABLE_DIR of the runtime
        // must not stop it
        \expWritableDir::$building = true;
        $this->script( array( 'description' => "Prepares the installation for a read-only code directory (AWS Lambda, containers)\n" .
                                               "Steps (each PASS/FAIL with its time): autoloads, ini (compiled INI files of every siteaccess),\n" .
                                               "templates (compiled templates of every design of every siteaccess), translations, assets\n" .
                                               "(packed JavaScript and CSS, written through the cluster file handler: DFS, bucket, CDN),\n" .
                                               "image-aliases (with --image-aliases), seed (the caches into var-seed/), link (with\n" .
                                               "--writable-dir: var/ becomes a link to <dir>/var). Run it in the image build, never on a\n" .
                                               "running installation.\n" .
                                               "\n" .
                                               "./console exp:build --writable-dir=/tmp/exp\n" .
                                               "./console exp:build --only=ini,templates --siteaccess-list=site,admin\n" .
                                               "\n" .
                                               "Exit code: 0 every step passed; 1 a step failed (it names the file); 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[siteaccess-list:][only:][skip:][image-aliases][writable-dir:][step:][dry-run]', '', array(
            'siteaccess-list' => 'Siteaccesses to build, comma separated (default: AvailableSiteAccessList)',
            'only' => 'Run only these steps, comma separated',
            'skip' => 'Skip these steps, comma separated',
            'image-aliases' => 'Also generate the image aliases of every stored image',
            'writable-dir' => 'The writable directory at runtime (EXP_WRITABLE_DIR): var/ becomes a link to <dir>/var',
            'step' => 'Internal: one step for the siteaccess of --siteaccess (run in a process of its own)',
            'dry-run' => 'List the steps and siteaccesses, change nothing',
        ) );
        $cli = $this->cli();

        if ( !empty( $options['step'] ) )
        {
            $this->shutdown( $this->runInnerStep( (string)$options['step'] ) ? 0 : 1 );
            return;
        }

        $steps = self::DEFAULT_STEPS;
        if ( !empty( $options['image-aliases'] ) )
            array_splice( $steps, 5, 0, array( 'image-aliases' ) );
        if ( !empty( $options['only'] ) )
            $steps = array_values( array_intersect( self::STEPS, self::csv( $options['only'] ) ) );
        if ( !empty( $options['skip'] ) )
            $steps = array_values( array_diff( $steps, self::csv( $options['skip'] ) ) );
        $unknown = array_diff( array_merge( self::csv( isset( $options['only'] ) ? $options['only'] : '' ), self::csv( isset( $options['skip'] ) ? $options['skip'] : '' ) ), self::STEPS );
        if ( $unknown )
        {
            $cli->error( 'FAIL unknown step(s): ' . implode( ', ', $unknown ) . '; steps: ' . implode( ', ', self::STEPS ) );
            $this->shutdown( 2 );
            return;
        }
        $writable = isset( $options['writable-dir'] ) ? rtrim( (string)$options['writable-dir'], '/' ) : '';
        if ( $writable === '' )
            $steps = array_values( array_diff( $steps, array( 'link' ) ) );
        elseif ( $writable[0] !== '/' )
        {
            $cli->error( "FAIL --writable-dir must be an absolute path" );
            $this->shutdown( 2 );
            return;
        }

        $siteAccesses = !empty( $options['siteaccess-list'] )
            ? self::csv( $options['siteaccess-list'] )
            : (array)\eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        $siteAccesses = array_values( array_filter( array_map( 'strval', $siteAccesses ), 'strlen' ) );
        if ( !$siteAccesses )
            $siteAccesses = array( '' ); // the default siteaccess only
        $cli->output( 'Siteaccesses: ' . implode( ', ', array_map( function ( $sa ) { return $sa === '' ? '(default)' : $sa; }, $siteAccesses ) ) );
        $cli->output( 'Steps: ' . implode( ', ', $steps ) );
        if ( !empty( $options['dry-run'] ) )
        {
            $this->shutdown( 0 );
            return;
        }

        $ok = true;
        foreach ( $steps as $step )
        {
            $start = microtime( true );
            switch ( $step )
            {
                case 'autoloads':
                    $result = $this->php( array( 'bin/php/ezpgenerateautoloads.php', '-e' ) );
                    break;
                case 'templates':
                    $result = array( 0, '' );
                    foreach ( $siteAccesses as $sa )
                    {
                        $result = $this->php( array_merge( array( 'bin/php/eztc.php', '-q' ), $sa === '' ? array() : array( '--siteaccess=' . $sa ) ) );
                        if ( $result[0] !== 0 )
                        {
                            $result[1] = "siteaccess $sa: " . $result[1];
                            break;
                        }
                    }
                    break;
                case 'seed':
                    $result = self::seed( \eZSys::rootDir() );
                    break;
                case 'link':
                    $result = self::link( \eZSys::rootDir(), $writable );
                    break;
                default:
                    $result = array( 0, '' );
                    foreach ( $siteAccesses as $sa )
                    {
                        $result = $this->php( array_merge( array( 'bin/php/expbuild.php', '--step=' . $step, '-q' ), $sa === '' ? array() : array( '--siteaccess=' . $sa ) ) );
                        if ( $result[0] !== 0 )
                        {
                            $result[1] = "siteaccess $sa: " . $result[1];
                            break;
                        }
                    }
            }
            $time = sprintf( '%.1f s', microtime( true ) - $start );
            if ( $result[0] === 0 )
            {
                $cli->output( "PASS $step ($time)" );
            }
            else
            {
                $cli->error( "FAIL $step ($time): " . trim( $result[1] ) );
                $ok = false;
                break;
            }
        }
        $cli->output( $ok ? 'PASS the build is ready' : 'FAIL the build stopped' );
        $this->shutdown( $ok ? 0 : 1 );
    }

    /** @return string[] the values of a comma separated option */
    private static function csv( $value )
    {
        return array_values( array_filter( array_map( 'trim', explode( ',', (string)$value ) ), 'strlen' ) );
    }

    /**
     * Runs a PHP script of the installation in a process of its own.
     *
     * @return array exit code, output
     */
    private function php( array $arguments )
    {
        $command = escapeshellarg( PHP_BINARY );
        foreach ( $arguments as $argument )
            $command .= ' ' . escapeshellarg( $argument );
        if ( function_exists( 'posix_getuid' ) && posix_getuid() === 0 )
            $command .= ' --allow-root-user';
        $output = array();
        $code = 0;
        // the steps prepare var/ before it leads into the writable directory: without EXP_WRITABLE_DIR
        if ( getenv( 'EXP_WRITABLE_DIR' ) !== false )
            $command = 'env -u EXP_WRITABLE_DIR ' . $command;
        exec( 'cd ' . escapeshellarg( \eZSys::rootDir() ) . ' && ' . $command . ' 2>&1', $output, $code );
        return array( (int)$code, implode( "\n", array_slice( $output, -20 ) ) );
    }

    /** One step for the current siteaccess */
    private function runInnerStep( $step )
    {
        $cli = $this->cli();
        try
        {
            switch ( $step )
            {
                case 'ini':
                    foreach ( self::iniFiles() as $file )
                        \eZINI::instance( $file );
                    return true;
                case 'translations':
                    \ezpI18n::tr( 'kernel/content', 'Content' );
                    return true;
                case 'assets':
                    $design = \eZINI::instance( 'design.ini' );
                    foreach ( array( 'JavaScriptSettings' => array( 'JavaScriptList', 'FrontendJavaScriptList', 'BackendJavaScriptList' ),
                                     'StylesheetSettings' => array( 'CSSFileList', 'FrontendCSSFileList', 'BackendCSSFileList', 'AdminComponentCSSFileList' ) ) as $section => $lists )
                    {
                        foreach ( $lists as $list )
                        {
                            if ( !$design->hasVariable( $section, $list ) )
                                continue;
                            $files = array_values( array_filter( (array)$design->variable( $section, $list ), 'strlen' ) );
                            if ( !$files )
                                continue;
                            if ( $section === 'JavaScriptSettings' )
                                \ezjscPacker::buildJavascriptFiles( $files );
                            else
                                \ezjscPacker::buildStylesheetFiles( $files );
                        }
                    }
                    return true;
                case 'image-aliases':
                    return self::imageAliases( $cli );
            }
            $cli->error( "unknown step $step" );
            return false;
        }
        catch ( \Throwable $e )
        {
            $cli->error( get_class( $e ) . ': ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')' );
            return false;
        }
    }

    /** @return string[] the INI files of settings/ and of the active extensions' settings */
    private static function iniFiles()
    {
        $files = self::EXTRA_INI;
        foreach ( (array)glob( 'settings/*.ini' ) as $path )
            $files[] = basename( $path );
        foreach ( \eZExtension::activeExtensions() as $extension )
        {
            foreach ( (array)glob( "extension/$extension/settings/*.ini.append.php" ) as $path )
                $files[] = basename( $path, '.append.php' );
            foreach ( (array)glob( "extension/$extension/settings/*.ini" ) as $path )
                $files[] = basename( $path );
        }
        return array_values( array_unique( $files ) );
    }

    /** The aliases of image.ini [AliasSettings] AliasList for every stored image */
    private static function imageAliases( $cli )
    {
        $aliases = (array)\eZINI::instance( 'image.ini' )->variable( 'AliasSettings', 'AliasList' );
        $db = \eZDB::instance();
        $offset = 0;
        do
        {
            $rows = $db->arrayQuery( "SELECT DISTINCT contentobject_attribute_id AS id FROM ezimagefile ORDER BY contentobject_attribute_id",
                                     array( 'offset' => $offset, 'limit' => 200 ) );
            foreach ( $rows as $row )
            {
                $attributes = \eZContentObjectAttribute::fetchObjectList( \eZContentObjectAttribute::definition(), null,
                                                                          array( 'id' => (int)$row['id'] ), array( 'version' => 'desc' ), array( 'limit' => 1 ) );
                if ( !$attributes || !$attributes[0]->hasContent() )
                    continue;
                $handler = $attributes[0]->content();
                foreach ( $aliases as $alias )
                    $handler->imageAlias( $alias );
            }
            $offset += 200;
        }
        while ( count( $rows ) === 200 );
        return true;
    }

    /**
     * Copies the caches the build made (var/cache and var/<site>/cache, without the public caches, which went to the
     * file storage) into var-seed/, the seed expWritableDir copies once into an empty writable directory.
     *
     * @return array exit code, message
     */
    public static function seed( $root )
    {
        $seed = $root . '/' . \expWritableDir::SEED;
        $var = is_link( $root . '/var' ) ? null : $root . '/var';
        if ( $var === null )
            return array( 1, "$root/var is already a link: build the seed from a fresh checkout" );
        $count = 0;
        // the caches, and the autoload arrays of the extensions (var/autoload), which the runtime reads from var/
        $dirs = array_merge( (array)glob( "$var/autoload", GLOB_ONLYDIR ), (array)glob( "$var/cache", GLOB_ONLYDIR ),
                             (array)glob( "$var/*/cache", GLOB_ONLYDIR ) );
        foreach ( $dirs as $dir )
        {
            $relative = substr( $dir, strlen( $var ) + 1 );
            $iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
            foreach ( $iterator as $file )
            {
                $sub = substr( $file->getPathname(), strlen( $dir ) + 1 );
                if ( strpos( $sub, 'public/' ) === 0 || substr( $sub, -5 ) === '.lock' )
                    continue;
                $target = "$seed/$relative/$sub";
                if ( !is_dir( dirname( $target ) ) )
                    \eZDir::mkdir( dirname( $target ), false, true );
                if ( !copy( $file->getPathname(), $target ) )
                    return array( 1, "cannot copy " . $file->getPathname() );
                touch( $target, $file->getMTime() );
                $count++;
            }
        }
        file_put_contents( "$seed/build.php", "<?php\nreturn array( 'time' => " . time() . ", 'files' => $count );\n" );
        return array( 0, "$count files" );
    }

    /**
     * Moves var/ aside (var.build/) and makes var/ a link to <writable>/var.
     *
     * @return array exit code, message
     */
    public static function link( $root, $writable )
    {
        $var = $root . '/var';
        if ( is_link( $var ) )
        {
            if ( readlink( $var ) === $writable . '/var' )
                return array( 0, 'already linked' );
            return array( 1, "$var is a link to " . readlink( $var ) . ", not $writable/var" );
        }
        if ( is_dir( $var ) && !rename( $var, $root . '/var.build' ) )
            return array( 1, "cannot move $var to $root/var.build" );
        if ( !symlink( $writable . '/var', $var ) )
            return array( 1, "cannot make the link $var -> $writable/var" );
        return array( 0, "$var -> $writable/var" );
    }
}
}
