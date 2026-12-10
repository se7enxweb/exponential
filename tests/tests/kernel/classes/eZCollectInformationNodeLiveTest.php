<?php
/**
 * The node information collection works with: a posted node counts only when it is a readable location of the
 * collected object, else a readable location of the object is used. Live style: no test database; every object,
 * user and role is created here (addresses at x3.example.invalid) and removed in tearDown(); where there is no
 * installation (CI) the tests are skipped.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\View\Kernel\Content\Collectinformation;

class eZCollectInformationNodeLiveTest extends PHPUnit\Framework\TestCase
{
    const ADDRESS_DOMAIN = 'x3.example.invalid';
    const ADMIN_ID = 14;

    private static $installation;
    private $previousUser;
    private $objects = array();
    private $roles = array();
    private $userIDs = array();

    public static function setUpBeforeClass(): void
    {
        self::$installation = dirname( __DIR__, 4 );
        ezpLiveInstallation::requireOrSkip();
    }

    protected function setUp(): void
    {
        chdir( self::$installation );
        $this->previousUser = eZUser::currentUser();
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( self::ADMIN_ID ), self::ADMIN_ID, eZUser::NO_SESSION_REGENERATE );
    }

    protected function tearDown(): void
    {
        if ( $this->previousUser instanceof eZUser )
        {
            eZUser::setCurrentlyLoggedInUser( $this->previousUser, $this->previousUser->attribute( 'contentobject_id' ), eZUser::NO_SESSION_REGENERATE );
        }
        foreach ( $this->roles as $role )
        {
            try { $role->removeThis(); } catch ( Exception $e ) { /* go on with the rest */ }
        }
        foreach ( array_reverse( $this->objects ) as $objectID )
        {
            try
            {
                $object = eZContentObject::fetch( $objectID );
                if ( $object instanceof eZContentObject )
                {
                    $object->purge();
                }
            }
            catch ( Exception $e ) { /* go on with the rest */ }
        }
        foreach ( $this->userIDs as $userID )
        {
            if ( eZUser::fetch( $userID ) )
            {
                eZUser::removeUser( $userID );
            }
            eZUserSetting::removeByUserID( $userID );
            eZUser::purgeUserCacheByUserId( $userID );
        }
        eZRole::expireCache();
        eZContentObject::clearCache();
        $this->roles = $this->objects = $this->userIDs = array();
    }

    /** A published folder below $parentNodeID */
    private function folder( $parentNodeID )
    {
        $object = eZContentFunctions::createAndPublishObject( array(
            'parent_node_id' => $parentNodeID,
            'class_identifier' => 'folder',
            'creator_id' => self::ADMIN_ID,
            'attributes' => array( 'name' => 'x3 collect ' . bin2hex( random_bytes( 3 ) ) ) ) );
        if ( !$object instanceof eZContentObject )
        {
            $this->markTestSkipped( 'a folder cannot be published here' );
        }
        $this->objects[] = (int)$object->attribute( 'id' );
        return eZContentObject::fetch( $object->attribute( 'id' ) );
    }

    /** @return int the node ID of a second location of $object below $parentNodeID */
    private function addLocation( eZContentObject $object, $parentNodeID )
    {
        $node = eZContentObjectTreeNode::addChildTo( $object->attribute( 'id' ), $parentNodeID, true, 0, $object->attribute( 'current_version' ) );
        return (int)$node->attribute( 'node_id' );
    }

    private function logInUserWithRole( array $policies )
    {
        $login = 'x3-collect-' . bin2hex( random_bytes( 4 ) );
        $userObject = eZContentClass::fetchByIdentifier( 'user' )->instantiate( self::ADMIN_ID );
        $userID = (int)$userObject->attribute( 'id' );
        $this->objects[] = $userID;
        $this->userIDs[] = $userID;

        $user = eZUser::fetch( $userID );
        if ( !$user )
        {
            $user = eZUser::create( $userID );
        }
        $user->setAttribute( 'login', $login );
        $user->setAttribute( 'email', $login . '@' . self::ADDRESS_DOMAIN );
        $user->setAttribute( 'password_hash', eZUser::createHash( $login, bin2hex( random_bytes( 12 ) ), eZUser::site(), eZUser::hashType() ) );
        $user->setAttribute( 'password_hash_type', eZUser::hashType() );
        $user->store();
        $setting = eZUserSetting::fetch( $userID ) ?: eZUserSetting::create( $userID, 1 );
        $setting->setAttribute( 'is_enabled', 1 );
        $setting->store();

        $role = eZRole::create( 'X3 collect ' . $login );
        $role->store();
        $this->roles[] = $role;
        foreach ( $policies as $policy )
        {
            $role->appendPolicy( $policy[0], $policy[1], isset( $policy[2] ) ? $policy[2] : array() );
        }
        $role->assignToUser( $userID );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( $userID );
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( $userID ), $userID, eZUser::NO_SESSION_REGENERATE );
        $this->assertSame( $userID, (int)eZUser::currentUserID() );
        return $userID;
    }

    private function resolved( eZContentObject $object, $posted )
    {
        eZContentObject::clearCache( array( (int)$object->attribute( 'id' ) ) );
        $object = eZContentObject::fetch( $object->attribute( 'id' ) );
        $node = Collectinformation::collectorNode( $object, $posted );
        return $node instanceof eZContentObjectTreeNode ? (int)$node->attribute( 'node_id' ) : null;
    }

    public function testAForeignOrMissingNodeGivesTheMainNode()
    {
        $a = $this->folder( 2 );
        $b = $this->folder( 2 );
        $mainA = (int)$a->attribute( 'main_node_id' );
        $this->assertGreaterThan( 0, $mainA );
        $foreign = (int)$b->attribute( 'main_node_id' );

        $this->assertSame( $mainA, $this->resolved( $a, $foreign ), 'node of another object' );
        $this->assertSame( $mainA, $this->resolved( $a, (string)$foreign ), 'node of another object as a string' );
        $this->assertSame( $mainA, $this->resolved( $a, 999999999 ), 'node that does not exist' );
        $this->assertSame( $mainA, $this->resolved( $a, '12abc' ) );
        $this->assertSame( $mainA, $this->resolved( $a, array( 1 ) ) );
        $this->assertSame( $mainA, $this->resolved( $a, null ) );
        $this->assertSame( $mainA, $this->resolved( $a, $mainA ), 'the matching node' );
    }

    public function testALocationOfTheObjectIsKept()
    {
        $a = $this->folder( 2 );
        $c = $this->folder( 2 );
        $second = $this->addLocation( $a, (int)$c->attribute( 'main_node_id' ) );
        $this->assertSame( $second, $this->resolved( $a, $second ) );
        $this->assertSame( $second, $this->resolved( $a, (string)$second ) );
    }

    public function testAnUnreadableLocationGivesAReadableOne()
    {
        $a = $this->folder( 2 );
        $c = $this->folder( 2 );
        $mainA = (int)$a->attribute( 'main_node_id' );
        $second = $this->addLocation( $a, (int)$c->attribute( 'main_node_id' ) );
        $path = eZContentObjectTreeNode::fetch( $mainA, false, false );
        $this->logInUserWithRole( array( array( 'content', 'read', array( 'Subtree' => array( $path['path_string'] ) ) ) ) );
        $this->assertSame( $mainA, $this->resolved( $a, $second ) );
    }
}
