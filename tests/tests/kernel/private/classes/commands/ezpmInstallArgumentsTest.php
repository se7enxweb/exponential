<?php
/**
 * ezpm.php install reads its destination node after the command, as its usage says:
 * install PACKAGE [-d NODE_ID | --destination-node-id NODE_ID].
 *
 * Options end at the command name, so "-d 61" after "install mypackage" reached the install command's own arguments,
 * which knew only the package name and --as-drafts: the node ID was dropped and the package went to node 2. The -d
 * handling among the options could never see the install command. expEzpmReadInstallArgument() reads both forms now.
 *
 *  EZPM-01  -d 61, -d61, --destination-node-id 61 and --destination-node-id=61 after the package name
 *  EZPM-02  the same before the package name; the name is still read
 *  EZPM-03  --as-drafts and --drafts-existing are read as before
 *  EZPM-04  -d without a number is not taken as the package name or a node
 *
 * The command file declares global helper functions, so each test runs in a process of its own.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/classes/commands/ezpmInstallArgumentsTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
class ezpmInstallArgumentsTest extends PHPUnit\Framework\TestCase
{
    /**
     * The install command as ezpm.php builds it from "install" and the arguments that follow.
     */
    private static function install( array $arguments )
    {
        require_once dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/ezpm.php';
        $commandItem = resetCommandItem();
        $commandItem['command'] = 'install';
        $argv = array_merge( array( 'ezpm.php', 'install' ), $arguments );
        for ( $i = 2; $i < count( $argv ); ++$i )
            $i = expEzpmReadInstallArgument( $commandItem, $argv, $i );
        return $commandItem;
    }

    public function testTheDestinationNodeAfterThePackageName()
    {
        foreach ( array( array( '-d', '61' ), array( '-d61' ), array( '--destination-node-id', '61' ), array( '--destination-node-id=61' ) ) as $option )
        {
            $item = self::install( array_merge( array( 'mypackage' ), $option ) );
            $this->assertSame( 'mypackage', $item['name'], implode( ' ', $option ) );
            $this->assertSame( 61, $item['destination-node-id'], implode( ' ', $option ) );
        }
    }

    public function testTheDestinationNodeBeforeThePackageName()
    {
        $item = self::install( array( '-d', '61', 'mypackage' ) );
        $this->assertSame( 'mypackage', $item['name'] );
        $this->assertSame( 61, $item['destination-node-id'] );
    }

    public function testDraftOptions()
    {
        $item = self::install( array( 'mypackage', '--as-drafts', '--drafts-existing=skip' ) );
        $this->assertSame( 'mypackage', $item['name'] );
        $this->assertTrue( $item['as-drafts'] );
        $this->assertSame( 'skip', $item['drafts-existing'] );
        $this->assertFalse( $item['destination-node-id'] );
    }

    public function testDashDWithoutANumber()
    {
        $item = self::install( array( 'mypackage', '-d', 'other' ) );
        $this->assertSame( 'mypackage', $item['name'] );
        $this->assertFalse( $item['destination-node-id'] );

        $item = self::install( array( '-d' ) );
        $this->assertFalse( $item['name'] );
    }
}
