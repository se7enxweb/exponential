<?php
/**
 * File containing the eZContentObjectTreeNodeOperationsUserCacheTest class
 *
 * Moving a node expires the cached rights of the user accounts below it, after the move was committed.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZContentObjectTreeNodeOperationsUserCacheTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false; // If true, user object publishing fails

    private $groupA;
    private $groupB;
    private $groupC;
    private $userObject;
    private $role;

    public function setUp(): void
    {
        parent::setUp();
        ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'EnableCaching', 'true' );
        $suffix = 'x1-mv-' . mt_rand( 1000, 999999 );

        $this->groupA = $this->publish( 'user_group', 5, 'A ' . $suffix );
        $this->groupB = $this->publish( 'user_group', (int)$this->groupA->attribute( 'main_node_id' ), 'B ' . $suffix );
        $this->groupC = $this->publish( 'user_group', 5, 'C ' . $suffix );

        $this->userObject = $this->publish( 'user', (int)$this->groupB->attribute( 'main_node_id' ), $suffix );
        $id = (int)$this->userObject->attribute( 'id' );
        $user = eZUser::create( $id );
        $user->setInformation( $id, $suffix, $suffix . '@example.invalid', 'x1-Mv-pw-1', 'x1-Mv-pw-1' );
        $user->store();
        $setting = eZUserSetting::fetch( $id );
        if ( !$setting )
        {
            $setting = eZUserSetting::create( $id, 1 );
            $setting->store();
        }

        $this->role = eZRole::create( $suffix . '-role' );
        $this->role->store();
        $this->role->appendPolicy( 'setup', '*' );
        $this->role->assignToUser( (int)$this->groupA->attribute( 'id' ) );
        eZRole::expireCache();
    }

    public function tearDown(): void
    {
        ezpINIHelper::restoreINISettings();
        parent::tearDown();
    }

    private function publish( $class, $parentNodeID, $name )
    {
        $folder = new ezpObject( $class, $parentNodeID );
        if ( $class === 'user' )
        {
            $folder->first_name = $name;
            $folder->last_name = 'x1';
        }
        else
        {
            $folder->name = $name;
        }
        $folder->publish();
        return $folder->object;
    }

    private function nextRequestUser( $id )
    {
        eZUser::resetAccessUsers();
        unset( $GLOBALS['eZUserObject_' . $id] );
        return eZUser::fetch( $id );
    }

    /**
     * Builds the cache file of the user, dated at the current expiry (so it is valid), and waits for the next second:
     * an expiry set within the same second would not outdate it (the expiry check compares whole seconds).
     */
    private function primeCache( $id )
    {
        $this->assertSame( 'yes', $this->nextRequestUser( $id )->hasAccessTo( 'setup' )['accessWord'] );
        $file = eZUser::getCacheDir( $id ) . "/user-data-$id.cache.php";
        $this->assertFileExists( $file );
        touch( $file, eZExpiryHandler::instance()->timestamp( 'user-info-cache' ) );
        sleep( 1 );
    }

    private function rightsOf( $id )
    {
        return $this->nextRequestUser( $id )->hasAccessTo( 'setup' )['accessWord'];
    }

    public function testMovedGroupLosesTheOldGroupsRights()
    {
        $id = (int)$this->userObject->attribute( 'id' );
        $this->primeCache( $id );

        $this->assertTrue( eZContentObjectTreeNodeOperations::move( (int)$this->groupB->attribute( 'main_node_id' ),
                                                                    (int)$this->groupC->attribute( 'main_node_id' ) ) );
        $this->assertSame( 'no', $this->rightsOf( $id ) );
    }

    public function testMovedUserLosesTheOldGroupsRights()
    {
        $id = (int)$this->userObject->attribute( 'id' );
        $this->primeCache( $id );

        $this->assertTrue( eZContentObjectTreeNodeOperations::move( (int)$this->userObject->attribute( 'main_node_id' ),
                                                                    (int)$this->groupC->attribute( 'main_node_id' ) ) );
        $this->assertSame( 'no', $this->rightsOf( $id ) );
    }

    public function testRolledBackMoveKeepsTheRights()
    {
        $id = (int)$this->userObject->attribute( 'id' );
        $this->primeCache( $id );

        $db = eZDB::instance();
        $db->begin();
        eZContentObjectTreeNodeOperations::move( (int)$this->groupB->attribute( 'main_node_id' ),
                                                 (int)$this->groupC->attribute( 'main_node_id' ) );
        $db->rollback();
        eZContentObject::clearCache();
        $this->assertSame( 'yes', $this->rightsOf( $id ) );
    }

    public function testRefusedMoveExpiresNothing()
    {
        $before = eZExpiryHandler::instance()->timestamp( 'user-info-cache' );
        $child = $this->publish( 'user_group', (int)$this->groupB->attribute( 'main_node_id' ), 'child' );
        $this->assertFalse( eZContentObjectTreeNodeOperations::move( (int)$this->groupB->attribute( 'main_node_id' ),
                                                                     (int)$child->attribute( 'main_node_id' ) ) );
        $this->assertSame( $before, eZExpiryHandler::instance()->timestamp( 'user-info-cache' ) );
    }

    public function testMovingANodeWithoutUsersExpiresNothing()
    {
        $folder = $this->publish( 'folder', 2, 'x1 empty' );
        $before = eZExpiryHandler::instance()->timestamp( 'user-info-cache' );
        $this->assertTrue( eZContentObjectTreeNodeOperations::move( (int)$folder->attribute( 'main_node_id' ),
                                                                    (int)$this->groupC->attribute( 'main_node_id' ) ) );
        $this->assertSame( $before, eZExpiryHandler::instance()->timestamp( 'user-info-cache' ) );
    }
}
