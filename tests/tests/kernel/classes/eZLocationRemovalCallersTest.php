<?php
/**
 * File containing the eZLocationRemovalCallersTest class
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 *
 * The callers of the location removal follow its rules (checked on the files alone; the removal itself is covered by
 * the database tests eZLocationRemovalIntegrityTest and eZLocationRemovalConcurrencyTest):
 *
 *  LC-01 - removeNodeFromTreeUnaudited() takes main_node_id and path_string from the locked row, so a node moved
 *          after it was fetched is checked for rows below it at its current path
 *  LC-02 - WebDAV DELETE answers a failed removal (the removal rolled back) and a failed read as refused, instead of
 *          a fatal error or a TypeError of count( false )
 *  LC-03 - the REST removal of a group membership answers 409 when removeNodes() skipped the location, instead of
 *          reporting the membership as gone
 */
class eZLocationRemovalCallersTest extends PHPUnit\Framework\TestCase
{
    private static function read( $path )
    {
        $file = dirname( __DIR__, 4 ) . '/' . $path;
        if ( !is_file( $file ) )
        {
            self::markTestSkipped( "$path is not in this checkout" );
        }
        return file_get_contents( $file );
    }

    private static function slice( $source, $from, $length = 4000 )
    {
        $start = strpos( $source, $from );
        self::assertNotFalse( $start, "$from not found" );
        return substr( $source, $start, $length );
    }

    public function testTheLockedRowGivesMainNodeAndPath()
    {
        $body = self::slice( self::read( 'kernel/classes/ezcontentobjecttreenode.php' ), 'function removeNodeFromTreeUnaudited(' );
        $lock = strpos( $body, 'self::lockObjectLocations(' );
        $main = strpos( $body, "\$this->setAttribute( 'main_node_id', (int)\$row['main_node_id'] );" );
        $path = strpos( $body, "\$this->setAttribute( 'path_string', \$row['path_string'] );" );
        $remove = strpos( $body, '$this->removeThis();' );
        $this->assertNotFalse( $lock );
        $this->assertNotFalse( $main );
        $this->assertNotFalse( $path, 'the path of the locked row' );
        $this->assertTrue( $lock < $path && $path < $remove, 'lock, then path, then removeThis()' );
    }

    public function testWebdavDeleteAnswersAFailedRemovalAsRefused()
    {
        $body = self::slice( self::read( 'kernel/private/classes/webdav/ezwebdavcontentbackend.php' ),
                             'eZContentObjectTreeNode::removeSubtrees( array( $nodeID ), $moveToTrash );', 900 );
        $this->assertMatchesRegularExpression( '/catch \( Throwable \$e \)\s*\{[^}]*return false;\s*\}/', $body );
        $this->assertStringContainsString( 'return is_array( $rows ) && count( $rows ) === 0;', $body );
    }

    public function testRestMembershipRemovalReportsASkippedLocation()
    {
        $body = self::slice( self::read( 'extension/expservices/classes/users/expusergroupservices.php' ), "self::guard( 'removeMember' );", 2500 );
        $this->assertStringContainsString( '$removal = eZContentOperationCollection::removeNodes(', $body );
        $check = strpos( $body, "\$removal['removed']" );
        $this->assertNotFalse( $check );
        $this->assertStringContainsString( ', 409 );', $body );
        $this->assertLessThan( strpos( $body, "self::audit( 'access.group.member.remove'" ), $check, 'checked before the audit and the answer' );
    }
}
