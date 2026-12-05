<?php
/**
 * @description The ezjscore server functions of a siteaccess, classified for the services bridge: headless-useful, ui-only, unsafe or dead; counts per class, every function with its reason, the allowlist lines of the useful ones
 * @alias exp:api:ezjscore:inventory
 *
 * File containing the exp:api:ezjscore:inventory command (bin/php/expapiezjscoreinventory.php); guide: doc/eng-us/headless/services-bridge.md
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

namespace Exponential\Command\Kernel
{

class Expapiezjscoreinventory extends \Exponential\Runnable\Command
{
    const EXIT_OK = 0;
    const EXIT_FOUND = 1;
    const EXIT_USAGE = 2;

    public function run()
    {
        $this->script( array( 'description' => "The ezjscore server functions of a siteaccess ([ezjscServer_*] of ezjscore.ini), classified for the\n" .
                                               "services bridge of the API contract: headless-useful, ui-only, unsafe or dead, with the reason.\n" .
                                               "--format=table (the default) prints the counts per class; md and json every function as well.\n" .
                                               "--allowlist prints rest.ini lines for the headless-useful functions (--reads: reads only).\n" .
                                               "\n" .
                                               "./console exp:api:ezjscore:inventory --siteaccess=site\n" .
                                               "./console exp:api:ezjscore:inventory --format=md --output=var/tmp/ezjscore-inventory.md\n" .
                                               "./console exp:api:ezjscore:inventory --category=unsafe --format=json\n" .
                                               "./console exp:api:ezjscore:inventory --allowlist --reads\n" .
                                               "./console exp:api:ezjscore:inventory --fail-on=dead\n" .
                                               "\n" .
                                               "Exit code: 0 done; 1 --fail-on found a function of that category; 2 wrong options.",
                              'use-session' => false,
                              'use-modules' => true,
                              'use-extensions' => true ) );
        $options = $this->startup( '[format:][output:][class:][category:][allowlist][reads][fail-on:]', '',
                                   array( 'format' => 'table, md or json', 'output' => 'write to this file instead of the screen',
                                          'class' => 'only the functions of this section or class', 'category' => 'only this category',
                                          'allowlist' => 'print the rest.ini lines of the headless-useful functions',
                                          'reads' => 'with --allowlist: reads only', 'fail-on' => 'exit 1 when a function of this category is found' ) );
        $format = isset( $options['format'] ) ? (string)$options['format'] : 'table';
        foreach ( array( 'category', 'fail-on' ) as $name )
        {
            if ( isset( $options[$name] ) && !in_array( $options[$name], \expApiEzjscoreInventory::CATEGORIES, true ) )
            {
                $this->cli()->error( "FAIL --$name must be one of " . implode( ', ', \expApiEzjscoreInventory::CATEGORIES ) );
                $this->shutdown( self::EXIT_USAGE );
            }
        }
        if ( !in_array( $format, array( 'table', 'md', 'json' ), true ) )
        {
            $this->cli()->error( 'FAIL --format must be table, md or json' );
            $this->shutdown( self::EXIT_USAGE );
        }
        $inventory = new \expApiEzjscoreInventory();
        $rows = array();
        foreach ( $inventory->scan() as $row )
        {
            if ( isset( $options['class'] ) && $options['class'] !== $row['section'] && $options['class'] !== $row['class'] )
                continue;
            if ( isset( $options['category'] ) && $options['category'] !== $row['category'] )
                continue;
            $rows[] = $row;
        }
        if ( !empty( $options['allowlist'] ) )
            $text = self::allowlist( $rows, !empty( $options['reads'] ) );
        else if ( $format === 'json' )
            $text = json_encode( array( 'counts' => self::counts( $rows ), 'functions' => array_map( array( __CLASS__, 'plain' ), $rows ) ),
                                 JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n";
        else
            $text = self::report( $rows, $format === 'md' );
        $output = isset( $options['output'] ) ? (string)$options['output'] : '';
        if ( $output === '' )
            fwrite( STDOUT, $text );
        else if ( @file_put_contents( $output, $text ) === false )
        {
            $this->cli()->error( "FAIL $output could not be written" );
            $this->shutdown( self::EXIT_USAGE );
        }
        else
            $this->cli()->output( "PASS written to $output (" . count( $rows ) . ' functions)' );
        if ( isset( $options['fail-on'] ) )
        {
            $found = array_filter( $rows, function ( $row ) use ( $options ) { return $row['category'] === $options['fail-on']; } );
            if ( $found )
            {
                $this->cli()->error( 'FAIL ' . count( $found ) . ' function(s) are ' . $options['fail-on'] );
                $this->shutdown( self::EXIT_FOUND );
            }
        }
        $this->shutdown( self::EXIT_OK );
    }

    /**
     * @param array $row
     * @return array the row without what does not encode (closures) and with the schemas as they are
     */
    public static function plain( array $row )
    {
        return array( 'function' => $row['section'] . '::' . $row['method'], 'class' => $row['class'], 'origin' => $row['origin'],
                      'category' => $row['category'], 'reasons' => $row['reasons'], 'write' => $row['write'],
                      'access' => $row['access'], 'args' => $row['args'], 'requiredArgs' => $row['required'], 'post' => $row['post'],
                      'typed' => $row['output'] !== null || \expApiEzjscoreSchemas::output( $row['section'], $row['method'] ) !== null,
                      'summary' => $row['summary'] );
    }

    /**
     * @param array[] $rows
     * @return array section (class) => category => count, '*' => totals
     */
    public static function counts( array $rows )
    {
        $counts = array( '*' => array_fill_keys( \expApiEzjscoreInventory::CATEGORIES, 0 ) );
        foreach ( $rows as $row )
        {
            $key = $row['section'] . ' (' . $row['class'] . ')';
            if ( !isset( $counts[$key] ) )
                $counts[$key] = array_fill_keys( \expApiEzjscoreInventory::CATEGORIES, 0 );
            $counts[$key][$row['category']]++;
            $counts['*'][$row['category']]++;
        }
        return $counts;
    }

    /**
     * @param array[] $rows
     * @param bool $markdown
     * @return string the counts per class, and with Markdown every function
     */
    public static function report( array $rows, $markdown )
    {
        $counts = self::counts( $rows );
        $total = $counts['*'];
        unset( $counts['*'] );
        ksort( $counts );
        $out = array();
        if ( $markdown )
        {
            $out[] = '# ezjscore server functions';
            $out[] = '';
            $out[] = count( $rows ) . ' functions: ' . implode( ', ', array_map( function ( $c ) use ( $total ) { return $total[$c] . ' ' . $c; }, \expApiEzjscoreInventory::CATEGORIES ) ) . '.';
            $out[] = '';
            $out[] = '| Section (class) | ' . implode( ' | ', \expApiEzjscoreInventory::CATEGORIES ) . ' |';
            $out[] = '|---|' . str_repeat( '---|', count( \expApiEzjscoreInventory::CATEGORIES ) );
            foreach ( $counts as $key => $line )
                $out[] = '| ' . $key . ' | ' . implode( ' | ', $line ) . ' |';
            $out[] = '| **all** | ' . implode( ' | ', $total ) . ' |';
            $out[] = '';
            $out[] = '## Functions';
            $out[] = '';
            $out[] = '| Function | Category | Write | Access | Typed | Reason |';
            $out[] = '|---|---|---|---|---|---|';
            foreach ( $rows as $row )
            {
                $plain = self::plain( $row );
                $out[] = '| `' . $plain['function'] . '` | ' . $row['category'] . ' | ' . ( $row['write'] ? 'yes' : 'no' ) . ' | '
                         . ( $row['access'] !== null ? \expApiEzjscoreInventory::accessText( $row['access'] ) : '' ) . ' | '
                         . ( $plain['typed'] ? 'yes' : 'no' ) . ' | ' . str_replace( '|', '\\|', implode( '; ', $row['reasons'] ) ) . ' |';
            }
            return implode( "\n", $out ) . "\n";
        }
        $width = max( 20, max( array_map( 'strlen', array_keys( $counts ) ?: array( '' ) ) ) );
        $out[] = str_pad( 'section (class)', $width ) . '  useful      ui  unsafe    dead';
        foreach ( $counts as $key => $line )
            $out[] = str_pad( $key, $width ) . sprintf( '  %6d  %6d  %6d  %6d', $line[\expApiEzjscoreInventory::USEFUL], $line[\expApiEzjscoreInventory::UI],
                                                         $line[\expApiEzjscoreInventory::UNSAFE], $line[\expApiEzjscoreInventory::DEAD] );
        $out[] = str_pad( 'all ' . count( $rows ) . ' functions', $width ) . sprintf( '  %6d  %6d  %6d  %6d', $total[\expApiEzjscoreInventory::USEFUL], $total[\expApiEzjscoreInventory::UI],
                                                                                       $total[\expApiEzjscoreInventory::UNSAFE], $total[\expApiEzjscoreInventory::DEAD] );
        return implode( "\n", $out ) . "\n";
    }

    /**
     * @param array[] $rows
     * @param bool $readsOnly
     * @return string rest.ini lines: ExposedFunctionList[]=<section>::<method> for the headless-useful functions
     */
    public static function allowlist( array $rows, $readsOnly )
    {
        $out = array( '[EzjscoreBridgeSettings]' );
        foreach ( $rows as $row )
        {
            if ( $row['category'] !== \expApiEzjscoreInventory::USEFUL || ( $readsOnly && $row['write'] ) )
                continue;
            $out[] = 'ExposedFunctionList[]=' . $row['section'] . '::' . $row['method'];
        }
        return implode( "\n", $out ) . "\n";
    }
}

}

?>
