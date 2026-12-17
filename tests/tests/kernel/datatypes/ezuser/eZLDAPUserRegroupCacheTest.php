<?php
/**
 * A directory login that takes a user out of a group expires the user's cached rights: the next request must not see
 * the group (or its roles) of the cached user data any more.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

#[\PHPUnit\Framework\Attributes\Group('database')]
class eZLDAPUserRegroupCacheTest extends ezpDatabaseTestCase
{
    protected $backupGlobals = false; // If true, user object publishing fails

    private $userId = 0;

    public function setUp(): void
    {
        parent::setUp();
        ezpINIHelper::setINISetting( 'site.ini', 'RoleSettings', 'EnableCaching', 'true' );
        ezpINIHelper::setINISetting( 'ldap.ini', 'LDAPSettings', 'KeepGroupAssignment', 'disabled' );
        // Publishing needs a user that may create users.
        eZUser::setCurrentlyLoggedInUser( eZUser::fetch( 14 ), 14 );
    }

    public function tearDown(): void
    {
        if ( $this->userId )
        {
            eZUser::purgeUserCacheByUserId( $this->userId );
            eZDir::cleanupEmptyDirectories( eZUser::getCacheDir( $this->userId ) );
        }
        ezpINIHelper::restoreINISettings();
        eZUser::logoutCurrent();
        parent::tearDown();
    }

    /** @return int[] the group object IDs in the cached user data, as a fresh request reads them */
    private function cachedGroups()
    {
        $user = eZUser::fetch( $this->userId );
        $cache = $user->getUserCache();
        return array_map( 'intval', $cache['groups'] );
    }

    public function testRemovedGroupLeavesTheCachedUserData()
    {
        $attributes = array( 'login' => 'x-ldap-regroup', 'first_name' => 'Xre', 'last_name' => 'Group',
                             'email' => 'x-ldap-regroup@example.invalid' );
        // Members (node 12, object 11) and Administrator users (node 13, object 12)
        $user = eZLDAPUser::publishUpdateUser( array( 12, 13 ), 12, $attributes, true );
        $this->assertInstanceOf( 'eZUser', $user );
        $this->userId = (int)$user->attribute( 'contentobject_id' );

        $before = $this->cachedGroups();
        $this->assertContains( 12, $before, 'the user starts in Administrator users' );
        $cacheFile = eZUser::getCacheDir( $this->userId ) . "/user-data-{$this->userId}.cache.php";
        $this->assertFileExists( $cacheFile, 'the user data is cached' );

        // The directory no longer lists the user in Administrator users.
        eZLDAPUser::publishUpdateUser( array( 12 ), 12, $attributes, true );

        $this->assertNotContains( 12, $this->cachedGroups(), 'the removed group is not in the cached user data' );
        $this->assertContains( 11, $this->cachedGroups() );
    }

    public function testAddedGroupReachesTheCachedUserData()
    {
        $attributes = array( 'login' => 'x-ldap-regroup-add', 'first_name' => 'Xre', 'last_name' => 'Add',
                             'email' => 'x-ldap-regroup-add@example.invalid' );
        $user = eZLDAPUser::publishUpdateUser( array( 12 ), 12, $attributes, true );
        $this->assertInstanceOf( 'eZUser', $user );
        $this->userId = (int)$user->attribute( 'contentobject_id' );

        $this->assertNotContains( 12, $this->cachedGroups(), 'the user starts in Members only' );

        // The directory now lists the user in Administrator users as well.
        eZLDAPUser::publishUpdateUser( array( 12, 13 ), 12, $attributes, true );

        $this->assertContains( 12, $this->cachedGroups(), 'the added group is in the cached user data' );
    }

    /**
     * The re-mapping runs in its own transaction; the purges of eZUser::store() and removeThis() run before its commit,
     * so a request in between could rebuild the cache from the old groups. After the commit the user's cache is purged
     * once more whenever a location changed.
     */
    public function testTheRegroupPurgesAfterItsCommit()
    {
        $source = (string)file_get_contents( __DIR__ . '/../../../../../kernel/classes/datatypes/ezuser/ezldapuser.php' );
        $this->assertMatchesRegularExpression(
            '/\$db->commit\(\);\s*\n(?:\s*\/\/[^\n]*\n)*\s*if \( \$objectIsChanged \)\s*\{[^}]*eZUser::purgeUserCacheByUserId\( \$contentObjectID \);/', $source );
    }
}
