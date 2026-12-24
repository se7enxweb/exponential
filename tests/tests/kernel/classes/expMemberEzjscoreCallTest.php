<?php
/**
 * The ezjscore/call policy of the role Member (expMemberEzjscoreCall): an unlimited policy is replaced by one limited
 * to the front end's server functions, anything else is left alone, and a second run changes nothing.
 *
 * No database: the role's policies are plain arrays as policiesOf() makes them.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/expMemberEzjscoreCallTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expMemberEzjscoreCallTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname( __DIR__, 4 ) . '/kernel/classes/expmemberezjscorecall.php';
    }

    private static function policy( $id, $module, $function, array $limitations = array() )
    {
        return array( 'id' => $id, 'module' => $module, 'function' => $function, 'limitations' => $limitations );
    }

    /** What the site packages gave Member: ezjscore/call with no limitation */
    public function testUnlimitedPolicyIsReplaced()
    {
        $plan = expMemberEzjscoreCall::plan( array(
            self::policy( 10, 'content', 'read', array( 'Section' => array( '1' ) ) ),
            self::policy( 11, 'ezjscore', 'call' ),
            self::policy( 12, 'user', 'password' ),
        ) );
        $this->assertSame( array( 'remove' => array( 11 ), 'add' => true ), $plan );
        $lines = expMemberEzjscoreCall::describe( $plan );
        $this->assertCount( 2, $lines );
        $this->assertStringContainsString( 'ezstarrating_rate, ezstarrating_user_has_rated, loadMore', $lines[0] );
        $this->assertStringContainsString( 'policy 11', $lines[1] );
    }

    /** The list is the front end's gated functions only, never an editor's or administrator's */
    public function testFunctionListIsTheFrontEndOnly()
    {
        $this->assertSame( array( 'ezstarrating_rate', 'ezstarrating_user_has_rated', 'loadMore' ), expMemberEzjscoreCall::FUNCTION_LIST );
        foreach ( array( 'ezjsctemplate', 'ezjscnode', 'ezajaxuploader', 'sqliimport', 'expai', 'expworkflow', 'ezjsctags', 'ezjsctagschildren' ) as $adminOnly )
            $this->assertNotContains( $adminOnly, expMemberEzjscoreCall::FUNCTION_LIST );
    }

    /** A second run, after the change: nothing to do */
    public function testLimitedPolicyIsLeftAlone()
    {
        $plan = expMemberEzjscoreCall::plan( array(
            self::policy( 20, 'ezjscore', 'call', array( 'FunctionList' => expMemberEzjscoreCall::FUNCTION_LIST ) ),
        ) );
        $this->assertSame( array( 'remove' => array(), 'add' => false ), $plan );
        $this->assertSame( array(), expMemberEzjscoreCall::describe( $plan ) );
    }

    /** A site's own limited list stays, even a shorter one or one with more entries */
    public function testOtherLimitedPoliciesStay()
    {
        $plan = expMemberEzjscoreCall::plan( array(
            self::policy( 30, 'ezjscore', 'call', array( 'FunctionList' => array( 'loadMore' ) ) ),
            self::policy( 31, 'ezjscore', 'call', array( 'FunctionList' => array( 'ezjscnode', 'loadMore' ) ) ),
        ) );
        $this->assertSame( array( 'remove' => array(), 'add' => false ), $plan );
    }

    /** Unlimited plus an existing policy that already names the whole list: only the removal */
    public function testUnlimitedNextToTheLimitedOneIsOnlyRemoved()
    {
        $plan = expMemberEzjscoreCall::plan( array(
            self::policy( 40, 'ezjscore', 'call' ),
            self::policy( 41, 'ezjscore', 'call', array( 'FunctionList' => array( 'loadMore', 'ezstarrating_user_has_rated', 'ezstarrating_rate', 'usernotification' ) ) ),
            self::policy( 42, 'ezjscore', 'call' ),
        ) );
        $this->assertSame( array( 'remove' => array( 40, 42 ), 'add' => false ), $plan );
    }

    /** ezjscore/* and * / * are a site's deliberate grant, not the package default: left alone */
    public function testWildcardPoliciesAreNotTouched()
    {
        $plan = expMemberEzjscoreCall::plan( array(
            self::policy( 50, 'ezjscore', '*' ),
            self::policy( 51, '*', '*' ),
        ) );
        $this->assertSame( array( 'remove' => array(), 'add' => false ), $plan );
    }

    /** The upgrade step and the setup wizard are wired to the class */
    public function testStepIsRegisteredAndSetupCallsEnsure()
    {
        $root = dirname( __DIR__, 4 );
        $this->assertStringContainsString( 'StepList[]=expUpgradeStepMemberEzjscoreCall', file_get_contents( $root . '/settings/upgrade.ini' ) );
        $this->assertStringContainsString( 'expMemberEzjscoreCall::ensure()', file_get_contents( $root . '/kernel/setup/steps/ezstep_create_sites.php' ) );
        $autoload = file_get_contents( $root . '/autoload/ezp_kernel.php' );
        $this->assertStringContainsString( "'expMemberEzjscoreCall'", $autoload );
        $this->assertStringContainsString( "'expUpgradeStepMemberEzjscoreCall'", $autoload );
    }
}
