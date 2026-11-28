#!/usr/bin/env php
<?php
/**
 * File containing the expviewcountcollect.php script.
 *
 * Brings the access logs of every node that serves the installation to the node that counts them, for
 * exp:viewcount:update (logfile.ini [ViewCountSettings] Nodes[]; doc/eng-us/guides/view-count-statistics.md).
 *
 * @alias exp:viewcount:collect
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

// Started from another folder (a hosting panel's scheduled task): the command runs in the installation
if ( !is_file( 'autoload.php' ) && is_file( dirname( __DIR__, 2 ) . '/autoload.php' ) )
{
    chdir( dirname( __DIR__, 2 ) );
}

require_once 'autoload.php';

// The code is in kernel/private/classes/commands/expviewcountcollect.php; this file is the entry point.
if ( !class_exists( 'Exponential\\Command\\Kernel\\Expviewcountcollect' ) )
{
    fwrite( STDERR, "The view count command class is not in the autoload array: run php bin/php/ezpgenerateautoloads.php -k\n" );
    exit( 2 );
}
\Exponential\Command\Kernel\Expviewcountcollect::main( __FILE__ );
