<?php
/**
 * bin/php/trashpurge.php --trashed-days takes a whole number of days greater than 0; an empty, zero or mistyped
 * value ends the command with exit code 2 before anything is counted or purged.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once __DIR__ . '/expApplyFlagCommandsTest.php';

class expTrashpurgeTrashedDaysTest extends PHPUnit\Framework\TestCase
{
    public static function invalidValues()
    {
        return array( 'empty' => array( '' ), 'zero' => array( '0' ), 'text' => array( 'abc' ),
                      'negative' => array( '-3' ), 'trailing text' => array( '3o' ) );
    }

    #[PHPUnit\Framework\Attributes\DataProvider( 'invalidValues' )]
    public function testAnInvalidValueExitsWithTwoInADryRun( $value )
    {
        list( $exit, $out ) = expApplyFlagCommandsTest::runCommand( 'trashpurge', array( '--trashed-days=' . $value ) );
        $this->assertSame( 2, $exit, $out );
        $this->assertStringContainsString( 'whole number of days from 1 to 36500', $out );
    }

    public function testTheValidatedDaysReachEveryUse()
    {
        $code = expApplyFlagCommandsTest::code( 'trashpurge' );
        $validated = strpos( $code, 'trashedDaysOption( $options[\'trashed-days\'] )' );
        $this->assertNotFalse( $validated, 'the option is validated' );
        $this->assertLessThan( strpos( $code, 'if ( $dryRun )' ), $validated, 'before the dry run branch' );
        $this->assertSame( 1, substr_count( $code, '$options[\'trashed-days\']' ), 'the raw option is read once' );
        $this->assertStringContainsString( 'trashedBefore( $days )', $code );
        $this->assertMatchesRegularExpression( '/^\s*\$days\s*$/m', $code, '$days is the last argument of Trash::purge(' );
        $lines = explode( "\n", $code );
        foreach ( $lines as $n => $line )
        {
            if ( strpos( $line, 'Trash::purge(' ) !== false )
            {
                $this->assertStringContainsString( '!$dryRun &&', $lines[$n - 1] );
            }
        }
    }
}
