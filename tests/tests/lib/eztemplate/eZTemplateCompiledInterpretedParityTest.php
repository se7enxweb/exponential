<?php
/**
 * Operators that gave a different result compiled than interpreted, rendered four ways.
 *
 * Every case is rendered by the processing interpreter and by the template compiler, both with its input written as
 * a literal (so the compiler folds the operator at compile time) and with the same input passed in as a template
 * variable (so the compiled template evaluates it at run time). All four outputs must equal the expected text.
 *
 *   - eZTemplateArithmeticOperator sum, sub, mul and div: the interpreter and the compile time folding cut every
 *     operand to an integer, the run time code of a compiled template did not, so sum(1.5,2.25) was 3 or 3.75
 *     depending on how the template ran. All of them now calculate with the numbers as given.
 *   - eZTemplateLogicOperator lt, le, gt and ge: compiled templates compared the raw values with PHP's operators,
 *     the interpreter compares counts (array count, string length, the number). Both compare counts now.
 *   - eZTemplateLocaleOperator gettime: the weeknumber of a Sunday was one higher in both ways of running a
 *     template; it is the ISO-8601 week number, date( 'W' ), on every day now.
 *   - eZTemplateControlOperator cond: the interpreter took the last parameter (the value when no condition holds)
 *     only when it was true, so cond( ..., array() ), cond( ..., hash() ), cond( ..., 0 ), cond( ..., '' ) and
 *     cond( ..., false() ) gave no value without template compilation (TemplateCompile=disabled). That empty
 *     value then contained everything ($l|contains( 1 ) was true), which put every link of the admin4 left menu and
 *     the Setup overview into the first group without GroupLinks_<group>[]. The interpreter takes it as given now.
 *
 * No kernel bootstrap, no database and no siteaccess: a bare eZTemplate with the lib/eztemplate autoloads. Template
 * files and compiled templates go to a private directory under var/tmp that tearDownAfterClass() removes.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group lib
 * @group eztemplate
 */

#[\PHPUnit\Framework\Attributes\Group('lib')]
#[\PHPUnit\Framework\Attributes\Group('eztemplate')]
class eZTemplateCompiledInterpretedParityTest extends PHPUnit\Framework\TestCase
{
    /** @var string directory of this class's template files and compiled templates */
    private static $dir;

    private $savedGlobals = array();

    public static function setUpBeforeClass(): void
    {
        chdir( dirname( __DIR__, 4 ) );
        self::$dir = 'var/tmp/phpunit-eztemplate-parity-' . getmypid() . '-' . substr( md5( uniqid( '', true ) ), 0, 8 );
        mkdir( self::$dir . '/compiled', 0777, true );
    }

    public static function tearDownAfterClass(): void
    {
        self::removeTree( self::$dir );
    }

    protected function setUp(): void
    {
        foreach ( array( 'eZTemplateCompilerSettings', 'eZSiteBasics' ) as $name )
            $this->savedGlobals[$name] = array_key_exists( $name, $GLOBALS ) ? array( $GLOBALS[$name] ) : null;
    }

    protected function tearDown(): void
    {
        foreach ( $this->savedGlobals as $name => $saved )
        {
            if ( $saved === null )
                unset( $GLOBALS[$name] );
            else
                $GLOBALS[$name] = $saved[0];
        }
    }

    private static function removeTree( $path )
    {
        if ( !$path || !file_exists( $path ) )
            return;
        if ( is_dir( $path ) && !is_link( $path ) )
        {
            foreach ( scandir( $path ) as $entry )
            {
                if ( $entry !== '.' && $entry !== '..' )
                    self::removeTree( $path . '/' . $entry );
            }
            rmdir( $path );
        }
        else
            unlink( $path );
    }

    /**
     * Renders $source with $variables, compiled or interpreted, and returns array( output, errors, warnings ).
     */
    private function render( $source, $variables, $compiled )
    {
        if ( $compiled )
        {
            unset( $GLOBALS['eZSiteBasics'] );
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = true;
            $GLOBALS['eZTemplateCompilerSettings']['compilation-directory'] = self::$dir . '/compiled';
        }
        else
        {
            $GLOBALS['eZTemplateCompilerSettings']['compile'] = false;
            $GLOBALS['eZSiteBasics']['no-cache-adviced'] = true;
        }

        $file = self::$dir . '/' . md5( $source ) . '.tpl';
        if ( !file_exists( $file ) )
            file_put_contents( $file, $source );

        $tpl = new eZTemplate();
        $tpl->autoload();
        foreach ( $variables as $name => $value )
            $tpl->setVariable( $name, $value );
        $output = $tpl->fetch( $file );
        return array( $output, $tpl->errorLog(), $tpl->warningLog() );
    }

    /**
     * Cases: name => array( template with literal input, template with variable input, variables, expected ).
     */
    public static function caseTable()
    {
        return array(
            // arithmetic keeps fractions
            'sum of floats'             => array( '{sum(1.5,2.25)}', '{sum($a,$b)}', array( 'a' => 1.5, 'b' => 2.25 ), '3.75' ),
            'sum piped float'           => array( '{1.5|sum(2)}', '{$a|sum($b)}', array( 'a' => 1.5, 'b' => 2 ), '3.5' ),
            'sum of float strings'      => array( '{sum("0.5","0.25")}', '{sum($a,$b)}', array( 'a' => '0.5', 'b' => '0.25' ), '0.75' ),
            'sum, literal and variable' => array( '{sum(1,2.5,0.5)}', '{sum(1,$a,0.5)}', array( 'a' => 2.5 ), '4' ),
            'sum of a word'             => array( '{sum("abc",2)}', '{sum($a,$b)}', array( 'a' => 'abc', 'b' => 2 ), '2' ),
            'sum of integers'           => array( '{sum(1,2,3)}', '{sum($a,$b,$c)}', array( 'a' => 1, 'b' => 2, 'c' => 3 ), '6' ),
            'sub of floats'             => array( '{sub(5,1.5)}', '{sub($a,$b)}', array( 'a' => 5, 'b' => 1.5 ), '3.5' ),
            'sub piped float'           => array( '{2.5|sub(1)}', '{$a|sub($b)}', array( 'a' => 2.5, 'b' => 1 ), '1.5' ),
            'sub, variable second'      => array( '{sub(10,2.5,0.5)}', '{sub(10,$a,0.5)}', array( 'a' => 2.5 ), '7' ),
            'mul of floats'             => array( '{mul(1.5,3)}', '{mul($a,$b)}', array( 'a' => 1.5, 'b' => 3 ), '4.5' ),
            'mul, variable second'      => array( '{mul(2,1.25,2)}', '{mul(2,$a,2)}', array( 'a' => 1.25 ), '5' ),
            'div of floats'             => array( '{div(7.5,2)}', '{div($a,$b)}', array( 'a' => 7.5, 'b' => 2 ), '3.75' ),
            'div by a fraction'         => array( '{div(1,0.5)}', '{div($a,$b)}', array( 'a' => 1, 'b' => 0.5 ), '2' ),
            'div, variable first'       => array( '{div(9,3,2)}', '{div($a,3,2)}', array( 'a' => 9 ), '1.5' ),
            'div by zero'               => array( '{div(4,0)}', '{div($a,$b)}', array( 'a' => 4, 'b' => 0 ), '0' ),

            // comparisons use the count the interpreter uses: the number, the array count, the string length
            'lt arrays of one element'  => array( '{if lt(array(1),array(2))}y{else}n{/if}', '{if lt($a,$b)}y{else}n{/if}', array( 'a' => array( 1 ), 'b' => array( 2 ) ), 'n' ),
            'le arrays of one element'  => array( '{if le(array(5),array(2))}y{else}n{/if}', '{if le($a,$b)}y{else}n{/if}', array( 'a' => array( 5 ), 'b' => array( 2 ) ), 'y' ),
            'gt string lengths'         => array( '{if gt("b","abc")}y{else}n{/if}', '{if gt($a,$b)}y{else}n{/if}', array( 'a' => 'b', 'b' => 'abc' ), 'n' ),
            'ge string lengths'         => array( '{if ge("ab","z")}y{else}n{/if}', '{if ge($a,$b)}y{else}n{/if}', array( 'a' => 'ab', 'b' => 'z' ), 'y' ),
            'lt string and number'      => array( '{if lt("abcd",3)}y{else}n{/if}', '{if lt($a,$b)}y{else}n{/if}', array( 'a' => 'abcd', 'b' => 3 ), 'n' ),
            'gt array and number'       => array( '{if gt(array(7,8),1)}y{else}n{/if}', '{if gt($a,$b)}y{else}n{/if}', array( 'a' => array( 7, 8 ), 'b' => 1 ), 'y' ),
            'lt numeric strings'        => array( '{if lt("10","9")}y{else}n{/if}', '{if lt($a,$b)}y{else}n{/if}', array( 'a' => '10', 'b' => '9' ), 'n' ),
            'gt piped string length'    => array( '{if "abc"|gt("z")}y{else}n{/if}', '{if $a|gt($b)}y{else}n{/if}', array( 'a' => 'abc', 'b' => 'z' ), 'y' ),
            'lt true and two'           => array( '{if lt(true(),2)}y{else}n{/if}', '{if lt($a,$b)}y{else}n{/if}', array( 'a' => true, 'b' => 2 ), 'y' ),
            'ge false and zero'         => array( '{if ge(false(),0)}y{else}n{/if}', '{if ge($a,$b)}y{else}n{/if}', array( 'a' => false, 'b' => 0 ), 'y' ),

            // cond returns its last parameter when no condition holds, also when that value is empty or false
            'cond default empty array'  => array( '{def $l=cond(false(),array(1),array())}{if is_array($l)}a{$l|count}{else}n{/if}{undef $l}', '{def $l=cond($c,array(1),array())}{if is_array($l)}a{$l|count}{else}n{/if}{undef $l}', array( 'c' => false ), 'a0' ),
            'cond default empty hash'   => array( '{def $l=cond(false(),hash(1,2),hash())}{if is_array($l)}a{$l|count}{else}n{/if}{undef $l}', '{def $l=cond($c,hash(1,2),hash())}{if is_array($l)}a{$l|count}{else}n{/if}{undef $l}', array( 'c' => false ), 'a0' ),
            'cond default zero'         => array( '[{cond(false(),5,0)}]', '[{cond($c,5,0)}]', array( 'c' => false ), '[0]' ),
            'cond default false'        => array( '{if is_boolean(cond(false(),1,false()))}b{else}n{/if}', '{if is_boolean(cond($c,1,false()))}b{else}n{/if}', array( 'c' => false ), 'b' ),
            'cond default empty string' => array( '{if is_string(cond(false(),"x",""))}s{else}n{/if}', '{if is_string(cond($c,"x",""))}s{else}n{/if}', array( 'c' => false ), 's' ),
            'cond second clause'        => array( '[{cond(false(),1,true(),0,7)}]', '[{cond($c,1,$d,0,7)}]', array( 'c' => false, 'd' => true ), '[0]' ),
            'cond default variable'     => array( '{def $l=cond(false(),array(1),array())}{$l|contains(1)|choose("n","y")}{undef $l}', '{def $l=cond($c,array(1),$e)}{$l|contains(1)|choose("n","y")}{undef $l}', array( 'c' => false, 'e' => array() ), 'n' ),
            'cond first clause'         => array( '[{cond(true(),3,9)}]', '[{cond($c,3,9)}]', array( 'c' => true ), '[3]' ),
        );
    }

    public static function renderProvider()
    {
        $rows = array();
        foreach ( self::caseTable() as $name => $case )
        {
            list( $literal, $withVariables, $variables, $expected ) = $case;
            foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
            {
                $rows["$name, literal, $mode"] = array( $literal, array(), $compiled, $expected );
                $rows["$name, variables, $mode"] = array( $withVariables, $variables, $compiled, $expected );
            }
        }
        return $rows;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('renderProvider')]
    public function testOutput( $source, $variables, $compiled, $expected )
    {
        list( $output, $errors ) = $this->render( $source, $variables, $compiled );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( $expected, $output );
    }

    /**
     * maketime and makedate accept dst and never pass it on to mktime(), which has no such argument since PHP 7.0.
     * Cases: name => array( template with literal input, template with variable input, variables, expected in UTC ).
     */
    public static function makeTimeProvider()
    {
        $cases = array(
            'maketime with dst'    => array( '{maketime(12,30,0,7,13,2025,1)}', '{maketime($h,30,0,7,13,2025,$d)}', array( 'h' => 12, 'd' => 1 ), '1752409800' ),
            'maketime without dst' => array( '{maketime(12,30,0,7,13,2025)}', '{maketime($h,30,0,7,13,2025)}', array( 'h' => 12 ), '1752409800' ),
            'makedate with dst'    => array( '{makedate(7,13,2025,0)}', '{makedate($m,13,2025,$d)}', array( 'm' => 7, 'd' => 0 ), '1752364800' ),
            'makedate without dst' => array( '{makedate(7,13,2025)}', '{makedate($m,13,2025)}', array( 'm' => 7 ), '1752364800' ),
        );
        $rows = array();
        foreach ( $cases as $name => $case )
        {
            list( $literal, $withVariables, $variables, $expected ) = $case;
            foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
            {
                $rows["$name, literal, $mode"] = array( $literal, array(), $compiled, $expected );
                $rows["$name, variables, $mode"] = array( $withVariables, $variables, $compiled, $expected );
            }
        }
        return $rows;
    }

    /**
     * Rendered in UTC, whatever time zone the machine, the PHP configuration or site.ini gives, so the expected
     * timestamps are fixed (2025-07-13 12:30 and 00:00 UTC).
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('makeTimeProvider')]
    public function testMakeTimeIgnoresDst( $source, $variables, $compiled, $expected )
    {
        $timeZone = date_default_timezone_get();
        date_default_timezone_set( 'UTC' );
        try
        {
            list( $output, $errors ) = $this->render( $source, $variables, $compiled );
        }
        finally
        {
            date_default_timezone_set( $timeZone );
        }
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( $expected, $output );
    }

    public static function sundayProvider()
    {
        $rows = array();
        $days = array(
            'Sunday in July'               => array( 7, 13, 2025 ),  // ISO week 28
            'Sunday ending ISO week 53'    => array( 1, 3, 2021 ),   // the last day of 2020-W53
            'Sunday ending a year'         => array( 12, 31, 2017 ), // 2017-W52, 2017 has no week 53
            'Monday after a Sunday'        => array( 7, 14, 2025 ),  // ISO week 29
        );
        foreach ( $days as $name => $day )
        {
            foreach ( array( 'interpreted' => false, 'compiled' => true ) as $mode => $compiled )
                $rows["$name, $mode"] = array( mktime( 12, 0, 0, $day[0], $day[1], $day[2] ), $compiled );
        }
        return $rows;
    }

    /**
     * gettime's weeknumber is the ISO-8601 week number, date( 'W' ), on Sundays too. It was one higher on every
     * Sunday, which made Sunday the first day of the next week without the rest of a Sunday based week numbering,
     * and gave week numbers that do not exist, such as 54 for 3 January 2021.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('sundayProvider')]
    public function testGettimeWeekNumberIsTheIsoWeek( $timestamp, $compiled )
    {
        list( $output, $errors ) = $this->render( '{def $g=gettime($t)}{$g.weeknumber}|{$g.weekday}{undef $g}', array( 't' => $timestamp ), $compiled );
        $this->assertSame( array(), $errors, 'template errors' );
        $this->assertSame( date( 'W', $timestamp ) . '|' . date( 'w', $timestamp ), $output );
    }
}
