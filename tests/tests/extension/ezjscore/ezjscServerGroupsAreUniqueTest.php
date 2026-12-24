<?php
/**
 * Every [ezjscServer_<group>] block that names a Class is shipped once, without a database. Two extensions with the
 * same group would merge into one block: the Class of whichever loads last wins and the other's Functions[] apply
 * to it, so a group could lose its policy depending on the load order.
 *
 *  SG-01 - no group with a Class is defined in two shipped settings files with different classes
 *  SG-02 - the expworkflow designer group carries its class and Functions[]=expworkflow; the kernel workflow
 *          services of expservices have a group of their own (expkernelworkflow)
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class ezjscServerGroupsAreUniqueTest extends PHPUnit\Framework\TestCase
{
    /** @return array group => array( file => block lines ) */
    private static function shippedGroups()
    {
        $root = dirname( __DIR__, 4 );
        $files = array_merge( glob( $root . '/settings/ezjscore.ini*' ) ?: array(),
                              glob( $root . '/extension/*/settings/ezjscore.ini*' ) ?: array(),
                              glob( $root . '/extension/*/settings/siteaccess/*/ezjscore.ini*' ) ?: array() );
        $groups = array();
        foreach ( $files as $file )
        {
            $group = null;
            foreach ( preg_split( '/\R/', (string)file_get_contents( $file ) ) as $line )
            {
                $line = trim( $line );
                if ( preg_match( '/^\[(ezjscServer_[^\]]+)\]$/', $line, $m ) )
                {
                    $group = $m[1];
                    $groups[$group][substr( $file, strlen( $root ) + 1 )] = array();
                }
                else if ( preg_match( '/^\[/', $line ) )
                    $group = null;
                else if ( $group !== null && $line !== '' && $line[0] !== '#' )
                    $groups[$group][substr( $file, strlen( $root ) + 1 )][] = $line;
            }
        }
        return $groups;
    }

    private static function classOf( array $lines )
    {
        foreach ( $lines as $line )
            if ( strpos( $line, 'Class=' ) === 0 )
                return substr( $line, 6 );
        return null;
    }

    /** SG-01 */
    public function testNoGroupIsShippedWithTwoClasses()
    {
        $clashes = array();
        foreach ( self::shippedGroups() as $group => $byFile )
        {
            $classes = array();
            foreach ( $byFile as $file => $lines )
                if ( ( $class = self::classOf( $lines ) ) !== null )
                    $classes[$class][] = $file;
            if ( count( $classes ) > 1 )
                $clashes[] = $group . ': ' . json_encode( $classes );
        }
        $this->assertSame( array(), $clashes );
    }

    /** SG-02 */
    public function testTheWorkflowGroups()
    {
        $groups = self::shippedGroups();
        $designer = $groups['ezjscServer_expworkflow'];
        $this->assertSame( array( 'extension/expworkflow/settings/ezjscore.ini.append.php' ), array_keys( $designer ) );
        $lines = $designer['extension/expworkflow/settings/ezjscore.ini.append.php'];
        $this->assertSame( 'expWorkflowServerFunctions', self::classOf( $lines ) );
        $this->assertContains( 'Functions[]=expworkflow', $lines );
        $this->assertSame( 'expWorkflowServices', self::classOf( $groups['ezjscServer_expkernelworkflow']['extension/expservices/settings/ezjscore.ini.append.php'] ) );
    }
}
