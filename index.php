<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @copyright Copyright (C) eZ Systems AS. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @version //autogentag//
 * @package kernel
 */

// Set a default time zone if none is given to avoid "It is not safe to rely
// on the system's timezone settings" warnings. The time zone can be overriden
// in config.php or php.ini.
if ( !ini_get( "date.timezone" ) )
{
    date_default_timezone_set( "UTC" );
}

ignore_user_abort( true );
error_reporting ( E_ALL );

// Maintenance mode (var/maintenance.json): answered here, before the settings,
// the database and every cache, so a site being installed or taken offline never
// serves a half-built page. Asked for every request: a persistent worker
// (Velocity, FrankenPHP) remembers what it learnt about files, so a plain
// is_file() here kept serving the site to the workers that had looked before
// the installation began. See kernel/classes/expmaintenance.php.
if ( !class_exists( 'expMaintenance', false ) )
    require_once __DIR__ . '/kernel/classes/expmaintenance.php';
if ( expMaintenance::check( __DIR__ ) )
    return;

// The repair of the missing-libraries page: its start (only while the libraries
// are missing, before the kernel fails and prints its error ahead of the answer),
// and its status and "update the lock file" run (only with that run's token), so
// the page keeps showing the steps and the log after the libraries are back.
// Anything else goes on to the kernel.
if ( isset( $_REQUEST['exp_repair'] ) )
{
    require_once __DIR__ . '/lib/ezutils/classes/ezprepairqueue.php';
    if ( ezpRepairQueue::handleRunRequest() )
        return;
}

require 'autoload.php';

// A file that config.php names in EXP_REQUEST_PREPEND_FILE runs at the start of every request, also in a
// persistent worker, where config.php itself runs only once: the place for a request filter in front of the
// site. Only config.php can name it, never a file the web server may write.
if ( defined( 'EXP_REQUEST_PREPEND_FILE' ) && is_file( EXP_REQUEST_PREPEND_FILE ) )
{
    require EXP_REQUEST_PREPEND_FILE;
}

// A well-known URI (/.well-known/<name>: the OAuth discovery document of RFC 8414, the app-link files an extension
// maps in its rest.ini [WellKnownSettings] Map[] ...) is rewritten to index_rest.php by .htaccess_root. A site whose
// web server rules were copied before that rule existed (an .htaccess from an older .htaccess_root, an nginx or
// Velocity configuration written from it) sends it here instead, where the site answered 404: it is handed to the
// REST kernel, which routes the mapped names and answers 404 for the others, as with .htaccess_root. The map is not
// read here: the extensions' settings are only active once a kernel has started.
if ( isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) && strncmp( $_SERVER['REQUEST_URI'], '/.well-known/', 13 ) === 0
     && expRestWellKnown::isWellKnownAddress( $_SERVER['REQUEST_URI'] ) )
{
    $kernel = new ezpKernel( new ezpKernelRest() );
    $kernel->run();
    return;
}

// In a persistent worker (Exponential Velocity) config.php, and with it the early exit of the HTTP cache, ran once:
// a visitor the debug bar is shown to is answered from the page cache here, with the bar of the render that stored
// the page (the server process in front of the workers does not know the visitor's address).
if ( PHP_SAPI === 'cli' && class_exists( 'Q_WebServer', false ) && is_file( __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheworkerdebug.php' ) )
{
    require __DIR__ . '/kernel/private/classes/httpcache/ezphttpcacheworkerdebug.php';
}

// On a development or test machine (EXP_ENV dev or test in config.env.php) PHP
// errors are shown in the browser. Any other environment, or none, keeps the
// display_errors setting of php.ini.
if ( in_array( eZINI::environment(), array( 'dev', 'test' ), true ) )
{
    ini_set( 'display_errors', '1' );
}

$kernel = new ezpKernel( new ezpKernelWeb() );
echo $kernel->run()->getContent();
