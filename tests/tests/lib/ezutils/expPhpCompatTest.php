<?php
/**
 * expPhpCompat: the kernel's calls of PHP functions that PHP 8.6 deprecates (strcoll(), metaphone()) give the
 * built-in result on every PHP version, without a deprecation.
 *
 * No kernel, database or site is needed.
 *
 * Run: php vendor/bin/phpunit tests/tests/lib/ezutils/expPhpCompatTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class expPhpCompatTest extends \PHPUnit\Framework\TestCase
{
    public function testStrcollOrders()
    {
        $this->assertLessThan( 0, expPhpCompat::strcoll( 'apple', 'banana' ) );
        $this->assertGreaterThan( 0, expPhpCompat::strcoll( 'banana', 'apple' ) );
        $this->assertSame( 0, expPhpCompat::strcoll( 'same', 'same' ) );
    }

    /**
     * Before PHP 8.6 the result is strcoll()'s own.
     */
    public function testStrcollIsTheBuiltInBeforePhp86()
    {
        if ( PHP_VERSION_ID >= 80600 )
        {
            $this->markTestSkipped( 'strcoll() is deprecated on PHP 8.6' );
        }
        foreach ( array( array( 'Zeta', 'alpha' ), array( 'b', 'B' ), array( 'Ägypten', 'Albanien' ) ) as $pair )
        {
            $this->assertSame( strcoll( $pair[0], $pair[1] ), expPhpCompat::strcoll( $pair[0], $pair[1] ) );
        }
    }

    /**
     * In the C locale strcoll() is strcmp(): the same order on PHP 8.6.
     */
    public function testStrcollInTheCLocaleIsStrcmp()
    {
        $old = setlocale( LC_COLLATE, '0' );
        setlocale( LC_COLLATE, 'C' );
        try
        {
            $this->assertSame( strcmp( 'Zeta', 'alpha' ) <=> 0, expPhpCompat::strcoll( 'Zeta', 'alpha' ) <=> 0 );
        }
        finally
        {
            setlocale( LC_COLLATE, $old );
        }
    }

    public function testMetaphoneGivesTheMetaphoneKey()
    {
        $this->assertSame( 'RBRT', expPhpCompat::metaphone( 'Robert' ) );
        $this->assertSame( 'RB', expPhpCompat::metaphone( 'Robert', 2 ) );
    }

    /**
     * Neither method raises a deprecation or another error that error_reporting lets through, also on PHP 8.6 (an
     * error handler is still called for a call silenced with @, with the reporting level lowered, and every
     * handler of the kernel and of PHPUnit leaves such a call alone, as this one does).
     */
    public function testNoDeprecation()
    {
        $raised = array();
        set_error_handler( function ( $errno, $errstr ) use ( &$raised )
        {
            if ( error_reporting() & $errno )
                $raised[] = $errstr;
            return true;
        } );
        try
        {
            expPhpCompat::strcoll( 'a', 'b' );
            expPhpCompat::metaphone( 'Robert' );
        }
        finally
        {
            restore_error_handler();
        }
        $this->assertSame( array(), $raised );
    }

    /**
     * The template operators strcoll and metaphone, and the country datatype, call expPhpCompat, not the
     * functions PHP 8.6 deprecates.
     */
    public function testTheKernelCallsTheShims()
    {
        $root = dirname( __DIR__, 4 );
        $operator = file_get_contents( $root . '/lib/eztemplate/classes/eztemplatestringsoperator.php' );
        $this->assertStringContainsString( 'expPhpCompat::metaphone(', $operator );
        $this->assertStringContainsString( 'expPhpCompat::strcoll(', $operator );
        $this->assertDoesNotMatchRegularExpression( '/=\s*(strcoll|metaphone)\s*\(/', $operator );
        $country = file_get_contents( $root . '/kernel/classes/datatypes/ezcountry/ezcountrytype.php' );
        $this->assertStringContainsString( 'expPhpCompat::strcoll(', $country );
    }
}
