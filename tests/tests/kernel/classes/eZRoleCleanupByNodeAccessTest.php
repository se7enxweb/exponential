<?php
/**
 * Removing a node expires every user's access (eZRole::expireCache(), and with it every page of the page cache) only
 * when a role assignment or a policy limitation pointed at the node (eZRole::accessChangedByCleanup()).
 *
 *  RC-01 - Nothing pointed at the node: no one's access changed, nothing is expired
 *  RC-02 - A subtree-limited role assignment went: access changed
 *  RC-03 - A policy subtree or node limitation named the node: access changed
 *  RC-04 - cleanupByNode() calls expireCache() only behind that answer
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

class eZRoleCleanupByNodeAccessTest extends PHPUnit\Framework\TestCase
{
    public function testNothingPointedAtTheNode()
    {
        $this->assertFalse( eZRole::accessChangedByCleanup( 0, 0, 0 ) );
        $this->assertFalse( eZRole::accessChangedByCleanup( '0', null, false ) );
    }

    public function testASubtreeAssignmentWent()
    {
        $this->assertTrue( eZRole::accessChangedByCleanup( 1, 0, 0 ) );
        $this->assertTrue( eZRole::accessChangedByCleanup( 12, 0, 0 ) );
    }

    public function testAPolicyLimitationNamedTheNode()
    {
        $this->assertTrue( eZRole::accessChangedByCleanup( 0, 1, 0 ), 'subtree limitation' );
        $this->assertTrue( eZRole::accessChangedByCleanup( 0, 0, 2 ), 'node limitation' );
    }

    public function testCleanupByNodeExpiresOnlyBehindTheAnswer()
    {
        $src = (string)file_get_contents( __DIR__ . '/../../../../kernel/classes/ezrole.php' );
        $start = strpos( $src, 'static function cleanupByNode(' );
        $this->assertNotFalse( $start );
        $body = substr( $src, $start, strpos( $src, 'static function accessChangedByCleanup(', $start ) - $start );
        $this->assertSame( 1, substr_count( $body, 'eZRole::expireCache()' ), 'one expiry in cleanupByNode' );
        $this->assertMatchesRegularExpression( '/if \( self::accessChangedByCleanup\( [^;]+\) \)\s+eZRole::expireCache\(\);/', $body );
    }
}
