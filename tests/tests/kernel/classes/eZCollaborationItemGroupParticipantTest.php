<?php
/**
 * eZCollaborationItem::userIsParticipant() with a user group among the participants: eZUser::groups() answers
 * the ids of the user's groups (objects only with groups( true )), and an item an approver group takes part in
 * must open for its users (it threw "attribute() on int" before).
 *
 * No database: the participant list, the participants and the user's groups are set by the test.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/classes/eZCollaborationItemGroupParticipantTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class eZCollaborationItemGroupParticipantTest extends PHPUnit\Framework\TestCase
{
    private static function link( $participant )
    {
        return new class( $participant ) extends eZCollaborationItemParticipantLink {
            private $p;
            public function __construct( $p ) { $this->p = $p; }
            public function participant() { return $this->p; }
        };
    }

    private static function user( array $groupIds )
    {
        $user = new class( array( 'contentobject_id' => 40 ) ) extends eZUser {
            public $groupIds = array();
            public function groups( $asObject = false ) { return $this->groupIds; }
        };
        $user->groupIds = $groupIds;
        return $user;
    }

    private static function item( array $participants )
    {
        $item = new class( array( 'id' => 7 ) ) extends eZCollaborationItem {
            public $links = array();
            public function participantList( $offset = false, $limit = 10 ) { return $this->links; }
        };
        foreach ( $participants as $participant )
        {
            $item->links[] = self::link( $participant );
        }
        return $item;
    }

    public function testAUserAfterAGroupTheyAreNotInIsAParticipant()
    {
        $item = self::item( array( new eZContentObject( array( 'id' => 12 ) ), new eZUser( array( 'contentobject_id' => 40 ) ) ) );
        $this->assertTrue( $item->userIsParticipant( self::user( array( 11 ) ) ) );
    }

    public function testAMemberOfTheParticipantGroupIsAParticipant()
    {
        $item = self::item( array( new eZContentObject( array( 'id' => 12 ) ) ) );
        $this->assertTrue( $item->userIsParticipant( self::user( array( 11, '12' ) ) ) );
    }

    public function testAUserInNeitherIsNotAParticipant()
    {
        $item = self::item( array( new eZContentObject( array( 'id' => 12 ) ), new eZUser( array( 'contentobject_id' => 41 ) ) ) );
        $this->assertFalse( $item->userIsParticipant( self::user( array( 11 ) ) ) );
    }
}

?>
