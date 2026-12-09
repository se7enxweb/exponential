<?php
/**
 * The public policies of the Anonymous role (expAnonymousPublicPolicies): what the upgrade script
 * bin/php/addanonymouspublicpolicies.php adds, and the setup step's user/register guarantee.
 *
 * No database: the role's policies are plain arrays as policiesOf() makes them.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/expAnonymousPublicPoliciesTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expAnonymousPublicPoliciesTest extends PHPUnit\Framework\TestCase
{
    private static function policies( array $names )
    {
        $list = array();
        foreach ( $names as $name )
        {
            list( $module, $function ) = explode( '/', $name );
            $list[] = array( 'module' => $module, 'function' => $function );
        }
        return $list;
    }

    private static function granted( array $plan )
    {
        $names = array();
        foreach ( $plan as $entry )
            if ( $entry['action'] === 'grant' )
                $names[] = $entry['module'] . '/' . $entry['function'];
        return $names;
    }

    /** The base data before 6.0.15: content/read, content/pdf, user/login; a kernel without eztags and cjw_newsletter. */
    public function testOldBaseDataGetsRegisterAndFeed()
    {
        $plan = expAnonymousPublicPolicies::plan( self::policies( array( 'content/read', 'content/pdf', 'user/login' ) ), array( 'content', 'user', 'rss' ) );
        $this->assertSame( array( 'user/register', 'rss/feed', 'graphql/query' ), self::granted( $plan ) );
        $this->assertCount( count( expAnonymousPublicPolicies::definitions() ), $plan );
    }

    public function testExtensionPoliciesOnlyWhereTheModuleExists()
    {
        $plan = expAnonymousPublicPolicies::plan( self::policies( array( 'user/register', 'rss/feed', 'graphql/query' ) ), array( 'tags', 'newsletter' ) );
        $this->assertSame( array( 'tags/view', 'newsletter/subscribe', 'newsletter/configure', 'newsletter/unsubscribe', 'newsletter/archive' ),
                           self::granted( $plan ) );
        $plan = expAnonymousPublicPolicies::plan( self::policies( array( 'user/register', 'rss/feed', 'graphql/query' ) ), array() );
        $this->assertSame( array(), self::granted( $plan ) );
    }

    /** A policy in any form counts: module/*, * / *, a limited one; a second run adds nothing. */
    public function testExistingPoliciesAreLeftAlone()
    {
        $this->assertTrue( expAnonymousPublicPolicies::covers( self::policies( array( 'user/*' ) ), 'user', 'register' ) );
        $this->assertTrue( expAnonymousPublicPolicies::covers( self::policies( array( '*/*' ) ), 'newsletter', 'archive' ) );
        $this->assertFalse( expAnonymousPublicPolicies::covers( self::policies( array( 'user/login' ) ), 'user', 'register' ) );
        $all = self::policies( array( 'user/register', 'rss/feed', 'graphql/*', 'tags/view', 'newsletter/*' ) );
        $this->assertSame( array(), self::granted( expAnonymousPublicPolicies::plan( $all, array( 'tags', 'newsletter' ) ) ) );
    }

    public function testOnlyAndSkip()
    {
        $plan = expAnonymousPublicPolicies::plan( array(), array( 'tags', 'newsletter' ), array( 'user/register' ) );
        $this->assertSame( array( 'user/register' ), self::granted( $plan ) );
        $plan = expAnonymousPublicPolicies::plan( array(), array(), array(), array( 'user/register' ) );
        $this->assertSame( array( 'rss/feed', 'graphql/query' ), self::granted( $plan ) );
    }

    /** Every planned grant is a module/function the role can hold without limitations. */
    public function testDefinitionsAreUniqueAndExplained()
    {
        $seen = array();
        foreach ( expAnonymousPublicPolicies::definitions() as $definition )
        {
            $name = $definition['module'] . '/' . $definition['function'];
            $this->assertArrayNotHasKey( $name, $seen );
            $seen[$name] = true;
            $this->assertNotSame( '', $definition['reason'] );
        }
        $this->assertArrayHasKey( 'user/register', $seen );
        $this->assertArrayHasKey( 'graphql/query', $seen );
        $this->assertArrayNotHasKey( 'ezinfo/about', $seen );
    }

    /**
     * graphql/query (the session end point a GraphQL-drawn site asks for the sign-in form) is a kernel module: added
     * wherever the Anonymous role lacks it, unless another role of the same users and groups grants it.
     */
    public function testGraphQLQueryUnlessAnotherRoleOfTheGroupsHasIt()
    {
        $base = self::policies( array( 'content/read', 'user/login', 'user/register', 'rss/feed' ) );
        $this->assertSame( array( 'graphql/query' ), self::granted( expAnonymousPublicPolicies::plan( $base, array() ) ) );
        $this->assertSame( array(), self::granted( expAnonymousPublicPolicies::plan( array_merge( $base, self::policies( array( 'graphql/query' ) ) ), array() ) ) );
        // held through another role of the same users or groups: the visitor has it, nothing is added
        foreach ( array( 'graphql/query', 'graphql/*', '*/*' ) as $held )
        {
            $plan = expAnonymousPublicPolicies::plan( $base, array(), array(), array(), self::policies( array( $held ) ) );
            $this->assertSame( array(), self::granted( $plan ), $held );
            foreach ( $plan as $entry )
                if ( $entry['module'] === 'graphql' )
                    $this->assertSame( 'another role of the same users or groups has it', $entry['why'] );
        }
        // another function of the module does not count
        $plan = expAnonymousPublicPolicies::plan( $base, array(), array(), array(), self::policies( array( 'graphql/playground' ) ) );
        $this->assertSame( array( 'graphql/query' ), self::granted( $plan ) );
        // --skip keeps it out
        $this->assertSame( array(), self::granted( expAnonymousPublicPolicies::plan( $base, array(), array(), array( 'graphql/query' ) ) ) );
        // the module exists in the kernel
        $root = dirname( __DIR__, 4 );
        $this->assertStringContainsString( "\$FunctionList['query']", file_get_contents( $root . '/kernel/graphql/module.php' ) );
    }

    /** The setup step guarantees user/register and graphql/query, and nothing else (the rest is the package's choice). */
    public function testSetupStepGuaranteesRegisterAndGraphQLQuery()
    {
        $this->assertSame( array( 'user/register', 'graphql/query' ), expAnonymousPublicPolicies::ensuredPolicies() );
        $plan = expAnonymousPublicPolicies::plan( array(), array( 'tags', 'newsletter' ), expAnonymousPublicPolicies::ensuredPolicies() );
        $this->assertSame( array( 'user/register', 'graphql/query' ), self::granted( $plan ) );
        $plan = expAnonymousPublicPolicies::plan( array(), array(), expAnonymousPublicPolicies::ensuredPolicies(), array(),
                                                  self::policies( array( 'graphql/query' ) ) );
        $this->assertSame( array( 'user/register' ), self::granted( $plan ) );
    }

    /** The setup step, the script and the upgrade step all count the roles held alongside the Anonymous role. */
    public function testEveryCallerPassesTheRolesHeldAlongside()
    {
        $root = dirname( __DIR__, 4 );
        $class = file_get_contents( $root . '/kernel/classes/expanonymouspublicpolicies.php' );
        $this->assertStringContainsString( 'self::ensuredPolicies(), array(), self::heldAlongside( $role ) )', $class );
        $step = file_get_contents( $root . '/kernel/classes/upgrade/steps/expupgradestepanonymouspublicpolicies.php' );
        $this->assertStringContainsString( 'expAnonymousPublicPolicies::heldAlongside( $role )', $step );
        $command = file_get_contents( $root . '/kernel/private/classes/commands/addanonymouspublicpolicies.php' );
        $this->assertStringContainsString( '$alongside = \\expAnonymousPublicPolicies::heldAlongside( $role );', $command );
        $this->assertSame( 2, substr_count( $command, '$only, $skip, $alongside )' ) );
        $setup = file_get_contents( $root . '/kernel/setup/steps/ezstep_create_sites.php' );
        $this->assertStringContainsString( 'expAnonymousPublicPolicies::ensure()', $setup );
        $this->assertMatchesRegularExpression( '/^StepList\[\]=expUpgradeStepAnonymousPublicPolicies$/m', file_get_contents( $root . '/settings/upgrade.ini' ) );
    }
}
