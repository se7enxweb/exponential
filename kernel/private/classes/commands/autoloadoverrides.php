<?php
/**
 * The code of bin/php/autoloadoverrides.php (./console exp:autoload:overrides).
 * @description List and check the class overrides of the active extensions (verbs list, check, explain)
 * Guide: doc/eng-us/features/6.0/autoload-overrides.md
 *
 *   ./console exp:autoload:overrides list              the overrides and the skipped copies
 *   ./console exp:autoload:overrides check             the doctor; exit 1 only on FAIL
 *   ./console exp:autoload:overrides check --quick     without the scan of inactive extensions
 *   ./console exp:autoload:overrides explain <class>   which autoloader answers for a class, and why
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license   For full copyright and license information view LICENSE file.
 * @package   kernel
 */

namespace Exponential\Command\Kernel
{

class Autoloadoverrides extends \Exponential\Runnable\Command
{
    public function run()
    {
        $cli = $this->cli();
        $script = $this->script( array(
            'description' => "Exponential autoload overrides\n\n"
                           . "The class overrides the autoload scan (bin/php/ezpgenerateautoloads.php -o) found in the active extensions:\n"
                           . "copies of kernel classes, of Composer classes and of another extension's classes. Nothing has to be declared.",
            'use-session' => false,
            'use-modules' => false,
            'use-extensions' => false,
        ) );
        $options = $this->startup(
            '[json][quick]',
            '[verb][class]',
            array(
                'json'  => 'Print the result as JSON.',
                'quick' => 'check: leave out the scan of inactive extensions for overrides they would have made.',
                'verb'  => "list, check or explain (default: list)\n"
                         . "list     the overrides and the skipped copies\n"
                         . "check    the doctor; exit 1 only when a check FAILs (a skipped copy or a changed file is never a FAIL)\n"
                         . "explain  which autoloader answers for <class>, from which file, and why",
                'class' => 'explain: the class name',
            ) );

        $root = getcwd();
        $verb = isset( $options['arguments'][0] ) ? (string)$options['arguments'][0] : 'list';
        $json = !empty( $options['json'] );
        $doctor = new \expAutoloadOverridesDoctor( $root, null, array( 'scanInactive' => empty( $options['quick'] ) ) );

        switch ( $verb )
        {
            case 'list':
                $state = $doctor->state();
                if ( $json )
                {
                    $cli->output( json_encode( $state ) );
                    break;
                }
                if ( $state === null )
                {
                    $cli->output( 'No override state: generate it with php bin/php/ezpgenerateautoloads.php -o' );
                    break;
                }
                $cli->output( count( $state['overrides'] ) . ' override(s); map hash ' . $state['hash'] );
                foreach ( $state['overrides'] as $class => $override )
                {
                    $cli->output( sprintf( '  %-9s %s', $override['kind'], $class ) );
                    $cli->output( "            file      {$override['file']} (extension {$override['extension']})" );
                    $cli->output( "            replaces  {$override['replaced']}"
                                  . ( $override['package'] !== null ? " ({$override['package']}" . ( $override['version'] !== null ? " {$override['version']}" : '' ) . ')' : '' ) );
                    foreach ( $override['skipped'] as $skipped )
                        $cli->output( "            skipped   {$skipped['file']} ({$skipped['rule']})" );
                }
                break;

            case 'check':
                $findings = $doctor->check();
                $status = \expAutoloadOverridesDoctor::status( $findings );
                if ( $json )
                {
                    $cli->output( json_encode( array( 'status' => $status, 'findings' => $findings ) ) );
                }
                else
                {
                    foreach ( $findings as $finding )
                        $cli->output( sprintf( '%-7s %-9s %s', $finding[0], $finding[1], $finding[2] ) );
                    $cli->output( $status );
                }
                $script->shutdown( $status === \expAutoloadOverridesDoctor::FAIL ? 1 : 0 );
                return;

            case 'explain':
                $class = isset( $options['arguments'][1] ) ? (string)$options['arguments'][1] : '';
                if ( $class === '' )
                {
                    $cli->output( 'explain needs a class name' );
                    $script->shutdown( 1 );
                    return;
                }
                $lines = $doctor->explain( $class );
                if ( $json )
                {
                    $cli->output( json_encode( $lines ) );
                    break;
                }
                foreach ( $lines as $i => $line )
                    $cli->output( sprintf( '%d. %-22s %s%s', $i + 1, (string)$line[0], $line[1] !== null ? $line[1] . ': ' : '', $line[2] ) );
                break;

            default:
                $cli->output( "unknown verb '$verb'; use list, check or explain" );
                $script->shutdown( 1 );
                return;
        }

        $script->shutdown( 0 );
    }
}

}
