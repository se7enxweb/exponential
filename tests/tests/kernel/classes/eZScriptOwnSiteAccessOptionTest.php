<?php
/**
 * eZScript::getOptions() and a script with a --siteaccess option of its own (exp:graphql:enable --siteaccess=a,b,
 * exp:graphql:disable, exp:graphql:webhooks, exp:migration:generate, exp:template:check):
 *
 *  SO-01 — the script's own --siteaccess keeps its value and is not the siteaccess the script runs in
 *          (--siteaccess=site,blog ran the script in a siteaccess "site,blog", which has no database settings)
 *  SO-02 — the siteaccess to run in is then given with -s
 *  SO-03 — a script without an own --siteaccess keeps -s and --siteaccess as the standard option to run in
 *  SO-04 — the help lists -s alone for a script with its own --siteaccess, -s,--siteaccess otherwise
 *
 * No database: getOptions() is given the arguments; --allow-root-user keeps a run as root going.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZScriptOwnSiteAccessOptionTest extends PHPUnit\Framework\TestCase
{
    private function parse( $config, array $args )
    {
        $script = new eZScript( array( 'use-session' => false, 'use-extensions' => false, 'use-modules' => false ) );
        $options = $script->getOptions( $config, '', false, array_merge( array( 'test.php', '--allow-root-user' ), $args ) );
        return array( $script, $options );
    }

    public function testOwnSiteAccessOptionIsNotTheSiteAccessToRunIn()
    {
        list( $script, $options ) = $this->parse( '[siteaccess:][apply]', array( '--siteaccess=site,blog', '--apply' ) );
        $this->assertTrue( $script->OwnSiteAccessOption );
        $this->assertSame( 'site,blog', $options['siteaccess'] );
        $this->assertFalse( $script->usedSiteAccess(), 'SO-01: --siteaccess is the command\'s own option' );
    }

    public function testShortOptionSelectsTheSiteAccessToRunIn()
    {
        list( $script, $options ) = $this->parse( '[siteaccess:]', array( '-s', 'admin', '--siteaccess=site,blog' ) );
        $this->assertSame( 'admin', $script->usedSiteAccess(), 'SO-02' );
        $this->assertSame( 'site,blog', $options['siteaccess'] );
    }

    public function testStandardSiteAccessOptionWithoutOwnOption()
    {
        list( $script, ) = $this->parse( '[apply]', array( '--siteaccess=admin' ) );
        $this->assertFalse( $script->OwnSiteAccessOption );
        $this->assertSame( 'admin', $script->usedSiteAccess(), 'SO-03: --siteaccess' );
        list( $script, ) = $this->parse( '[apply]', array( '-s', 'site' ) );
        $this->assertSame( 'site', $script->usedSiteAccess(), 'SO-03: -s' );
    }

    public function testHelpNamesTheStandardOption()
    {
        $source = file_get_contents( __DIR__ . '/../../../../kernel/classes/ezscript.php' );
        $this->assertStringContainsString( "\$this->OwnSiteAccessOption ? '-s' : '-s,--siteaccess'", $source, 'SO-04' );
    }
}
