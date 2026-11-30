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
 *  LC-04 - lockObjectLocations() reads with an ordered locking read (sqlForUpdateOrdered()), and sorts the rows itself
 *          by object id, then path, where the database refuses the ORDER BY (Informix, Adaptive Server)
 *  LC-05 - an LDAP login that moves a user to other groups removes the old group locations through the audited
 *          removeNodes() (never removeThis(), which keeps no main location and no last location), after it added
 *          the new ones, and reads the object again before it sets the main location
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

    public function testLocationLockReadsOrderedOrSortsItself()
    {
        $body = self::slice( self::read( 'kernel/classes/ezcontentobjecttreenode.php' ), 'public static function lockObjectLocations(', 1400 );
        $this->assertStringContainsString( "\$db->sqlForUpdateOrdered( \$sql, 'contentobject_id, path_string' )", $body );
        $this->assertStringNotContainsString( 'ORDER BY contentobject_id', $body, 'never an ORDER BY of its own: Informix and Adaptive Server refuse it' );
        $this->assertStringContainsString( 'if ( !$db->sqlForUpdateTakesOrderBy() )', $body );

        $rows = array(
            array( 'node_id' => 9, 'contentobject_id' => '12', 'path_string' => '/1/2/9/' ),
            array( 'node_id' => 40, 'contentobject_id' => '7', 'path_string' => '/1/2/40/' ),
            array( 'node_id' => 10, 'contentobject_id' => '12', 'path_string' => '/1/2/10/' ),
            array( 'node_id' => 5, 'contentobject_id' => '7', 'path_string' => '/1/2/38/5/' ),
        );
        $this->assertSame( array( 5, 40, 10, 9 ),
                           array_column( eZContentObjectTreeNode::sortLocationRows( $rows ), 'node_id' ),
                           'object 7 before 12 (as numbers), then by path as text' );
        $this->assertSame( array(), eZContentObjectTreeNode::sortLocationRows( array() ) );
    }

    public function testLdapGroupChangeUsesTheAuditedRemoval()
    {
        $body = self::slice( self::read( 'kernel/classes/datatypes/ezuser/ezldapuser.php' ),
                             '// First find the existing assignments that should not exist', 4000 );
        $this->assertStringNotContainsString( 'removeThis(', $body );
        $add = strpos( $body, '$contentObject->addLocation( $parentNodeID, true );' );
        $remove = strpos( $body, '$removal = eZContentOperationCollection::removeNodes( $obsoleteNodeIDs );' );
        $refetch = strpos( $body, '$contentObject = eZContentObject::fetch( $contentObjectID );' );
        $main = strpos( $body, "\$currentMainParentNodeID = \$contentObject->attribute( 'main_parent_node_id' );" );
        foreach ( array( 'add' => $add, 'remove' => $remove, 'refetch' => $refetch, 'main' => $main ) as $what => $at )
            $this->assertNotFalse( $at, "$what not found" );
        $this->assertLessThan( $remove, $add, 'the new groups are added before the old ones go' );
        $this->assertLessThan( $refetch, $remove );
        $this->assertLessThan( $main, $refetch, 'the main location is checked on the object as it is after the removal' );
        $this->assertStringNotContainsString( 'removeThis(', self::read( 'kernel/classes/datatypes/ezuser/ezldapuser.php' ),
                                              'no location of an LDAP user is removed past the audited removal' );
    }
}
