<?php
/**
 * The access check of a node returns the list of what it required when asked for it, as the check of the object does.
 * Live style: no test database. Each test creates its own user (never published, address at x2.example.invalid) and
 * role and removes both in tearDown(); where there is no installation (CI) the tests are skipped.
 *
 *  NL-01 - The plain check returns 1 or 0, with and without a matching policy
 *  NL-02 - A user without any policy for the function gets the list of the function that was required
 *  NL-03 - An owner limitation that does not match gets a list naming the limitation and what it required
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZContentObjectTreeNodeAccessListLiveTest extends PHPUnit\Framework\TestCase
{
    const ADDRESS_DOMAIN = 'x2.example.invalid';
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

    /**
     * A user that was never published (no groups, so only the role given here applies), logged in.
     *
     * @param array $policies array( array( module, function, limitations ), ... )
     * @return int the user's content object ID
     */
    private function logInUserWithRole( array $policies )
    {
        $login = 'node-access-list-' . bin2hex( random_bytes( 4 ) );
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
        // an account without an active ezuser_setting row is not enabled, and signing it in falls back to
        // anonymous; instantiate() normally creates the row, this does not rely on it
        $setting = eZUserSetting::fetch( $userID ) ?: eZUserSetting::create( $userID, 1 );
        $setting->setAttribute( 'is_enabled', 1 );
        $setting->store();

        $role = eZRole::create( 'Node access list ' . $login );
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

    private function rootNode()
    {
        $node = eZContentObjectTreeNode::fetch( 2 );
        $this->assertInstanceOf( eZContentObjectTreeNode::class, $node );
        return $node;
    }

    /** NL-01 */
    public function testThePlainCheckStaysAnInteger()
    {
        $this->logInUserWithRole( array( array( 'content', 'read' ) ) );
        $this->assertSame( 1, $this->rootNode()->checkAccess( 'read' ) );
        $this->assertSame( 1, $this->rootNode()->checkAccess( 'read', false, false, true ), 'allowed stays 1 with the list flag' );
        $this->tearDown();

        $this->logInUserWithRole( array( array( 'content', 'diff' ) ) );
        $this->assertSame( 0, $this->rootNode()->checkAccess( 'read' ) );

        $this->tearDown();
        $this->logInUserWithRole( array( array( 'content', 'read', array( 'Owner' => array( 1 ) ) ) ) );
        $this->assertSame( 0, $this->rootNode()->checkAccess( 'read' ) );
    }

    /** NL-02 */
    public function testNoPolicyReturnsTheFunctionRequired()
    {
        $this->logInUserWithRole( array( array( 'content', 'diff' ) ) );
        $list = $this->rootNode()->checkAccess( 'read', false, false, true );
        $this->assertIsArray( $list );
        $this->assertSame( 'content', $list['FunctionRequired']['Module'] );
        $this->assertSame( 'read', $list['FunctionRequired']['Function'] );
    }

    /** NL-03 */
    public function testAnOwnerLimitationReturnsTheLimitationAndWhatItRequired()
    {
        $this->logInUserWithRole( array( array( 'content', 'read', array( 'Owner' => array( 1 ) ) ) ) );
        $list = $this->rootNode()->checkAccess( 'read', false, false, true );
        $this->assertIsArray( $list, 'the list, not 0' );
        $this->assertSame( 'read', $list['FunctionRequired']['Function'] );
        $this->assertCount( 1, $list['PolicyList'] );
        $limitation = $list['PolicyList'][0]['LimitationList'];
        $this->assertSame( 'Owner', $limitation['Limitation'] );
        $this->assertSame( array( 1 ), array_map( 'intval', $limitation['Required'] ) );
    }
}
