<?php
/**
 * Which identifiers are those of the system's state groups, and the places that ask it without a database.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\State\Groups;

class eZSystemStateGroupNamesTest extends PHPUnit\Framework\TestCase
{
    public static function identifiers()
    {
        return array( array( 'ez_lock', true ), array( 'ezanything', true ), array( 'ibexa_lock', true ),
                      array( 'ibexa_locks', false ), array( 'ibexa_review', false ), array( 'my_ibexa_lock', false ),
                      array( 'lock', false ), array( 'review', false ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'identifiers' )]
    public function testTheSystemsIdentifiers( $identifier, $system )
    {
        $this->assertSame( $system, eZContentObjectStateGroup::isSystemIdentifier( $identifier ) );
        $this->assertSame( $system ? '' : "StateGroup_$identifier", Groups::limitationKey( $identifier ) );

        $step = new expMigrationStepObjectStateGroup();
        $problems = implode( "\n", $step->validate( array( 'mode' => 'ensure', 'identifier' => $identifier, 'name' => 'Name' ) ) );
        if ( $system )
            $this->assertStringContainsString( "the kernel's", $problems );
        else
            $this->assertSame( '', $problems );
    }

    public function testNoIdentifierIsNotTheSystems()
    {
        $this->assertFalse( eZContentObjectStateGroup::isSystemIdentifier( '' ) );
        $this->assertFalse( eZContentObjectStateGroup::isSystemIdentifier( null ) );
    }

    public function testLockedByStates()
    {
        foreach ( array( 'ez_lock', 'ibexa_lock' ) as $group )
        {
            $this->assertTrue( eZContentObjectStateGroup::isLockedByStates( array( 'review/draft', "$group/locked" ) ) );
            $this->assertFalse( eZContentObjectStateGroup::isLockedByStates( array( "$group/not_locked", 'review/locked' ) ) );
        }
        $this->assertNull( eZContentObjectStateGroup::isLockedByStates( array( 'review/locked', 'ibexa_locks/locked' ) ) );
        $this->assertNull( eZContentObjectStateGroup::isLockedByStates( array() ) );
    }

    public function testTheConditionForMongoDB()
    {
        if ( !class_exists( 'MongoDB\\BSON\\Regex' ) )
            $this->markTestSkipped( 'The MongoDB extension is not loaded' );
        $match = eZContentObjectStateGroup::mongoMatch( array( eZContentObjectStateGroup::notSystemSQL() ) );
        $this->assertSame( array( 'identifier' ), array_keys( $match ) );
        $pattern = '/' . $match['identifier']['$not']->getPattern() . '/';
        foreach ( self::identifiers() as $row )
            $this->assertSame( $row[1] ? 1 : 0, preg_match( $pattern, $row[0] ), $row[0] );
    }
}
