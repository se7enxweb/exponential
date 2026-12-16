<?php
/**
 * @description List every path the kernel writes to that is not inside the writable directory of a read-only installation
 * @alias exp:readonly:check
 *
 * File containing the exp:readonly:check command (bin/php/expreadonlycheck.php); guide:
 * doc/eng-us/features/6.0/readonly-runtime.md. Redmine #16915 (add-readonly-runtime, D6).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expreadonlycheck extends \Exponential\Runnable\Command
{
    public function run()
    {
        $this->script( array( 'description' => "Checks an installation for a read-only code directory\n" .
                                               "For every siteaccess (or --siteaccess-list): each path setting the kernel writes to\n" .
                                               "(VarDir, cache, log, storage, INI cache, ExpiryDir) must lie below var/, which leads to the\n" .
                                               "writable directory (EXP_WRITABLE_DIR / site.ini [FileSettings] WritableDir).\n" .
                                               "\n" .
                                               "./console exp:readonly:check\n" .
                                               "\n" .
                                               "Exit code: 0 every path is inside; 1 a path is outside (setting and value named).",
                              'use-session' => false,
                              'use-modules' => false,
                              'use-extensions' => true ) );
        $options = $this->startup( '[siteaccess-list:][step-one]', '', array(
            'siteaccess-list' => 'Siteaccesses to check, comma separated (default: AvailableSiteAccessList)',
            'step-one' => 'Internal: check the siteaccess of --siteaccess only',
        ) );
        $cli = $this->cli();
        $root = \eZSys::rootDir();
        $writable = \expWritableDir::path();
        if ( !empty( $options['step-one'] ) )
        {
            $bad = 0;
            foreach ( \expWritableDir::paths() as $setting => $path )
            {
                if ( \expWritableDir::isInside( $path, $root, $writable ) )
                    continue;
                $cli->output( "OUTSIDE $setting = $path" );
                $bad++;
            }
            $this->shutdown( $bad ? 1 : 0 );
            return;
        }
        $cli->output( 'Writable directory: ' . ( $writable !== '' ? $writable : '(not set: EXP_WRITABLE_DIR or site.ini [FileSettings] WritableDir)' ) );
        $siteAccesses = !empty( $options['siteaccess-list'] )
            ? array_filter( array_map( 'trim', explode( ',', (string)$options['siteaccess-list'] ) ), 'strlen' )
            : (array)\eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        $ok = true;
        foreach ( $siteAccesses as $sa )
        {
            $output = array();
            $code = 0;
            $command = escapeshellarg( PHP_BINARY ) . ' bin/php/expreadonlycheck.php --step-one --siteaccess=' . escapeshellarg( $sa ) . ' -q';
            if ( function_exists( 'posix_getuid' ) && posix_getuid() === 0 )
                $command .= ' --allow-root-user';
            exec( 'cd ' . escapeshellarg( $root ) . ' && ' . $command . ' 2>&1', $output, $code );
            if ( $code === 0 )
            {
                $cli->output( "PASS $sa: every path is inside var/" );
                continue;
            }
            $ok = false;
            foreach ( $output as $line )
                if ( strpos( $line, 'OUTSIDE' ) === 0 )
                    $cli->error( "FAIL $sa: " . substr( $line, 8 ) );
            if ( !preg_grep( '/^OUTSIDE/', $output ) )
                $cli->error( "FAIL $sa: " . implode( ' ', array_slice( $output, -3 ) ) );
        }
        if ( $writable !== '' && realpath( $root . '/var' ) !== realpath( $writable . '/var' ) )
        {
            $cli->error( "FAIL $root/var does not lead to $writable/var (exp:build --writable-dir=$writable)" );
            $ok = false;
        }
        $cli->output( $ok ? 'PASS the installation writes only below the writable directory' : 'FAIL a path is outside the writable directory' );
        $this->shutdown( $ok ? 0 : 1 );
    }
}
}
