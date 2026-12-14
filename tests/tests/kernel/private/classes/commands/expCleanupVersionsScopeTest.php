<?php
/**
 * exp:cleanupversions --class and --subtree: the cleanup limited to objects of some content classes and to some
 * subtrees. No database: the pure functions of kernel/private/classes/commands/cleanupversions.php and its option
 * definitions and help.
 *
 *  CV-01 - --class takes identifiers and --subtree node ids, separated by commas; repeats and empty items are dropped
 *  CV-02 - a value that is no identifier or node id, or an option without a value, is an error (the command exits 2)
 *  CV-03 - a subtree inside another listed subtree is walked once, with the outer one
 *  CV-04 - the options are declared next to --apply and --dry-run and explained in --help; the dry run and the
 *          write guard stay as they were (expApplyFlagMaintenanceCommandsTest)
 *  CV-05 - the subtrees and the class filter reach the tree fetch: a class filter on subTreeByNodeID(), each
 *          subtree's own node checked too, the dry run lists before anything is removed
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

require_once dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/cleanupversions.php';

use Exponential\Command\Kernel\Cleanupversions;

class expCleanupVersionsScopeTest extends PHPUnit\Framework\TestCase
{
    /** CV-01 */
    public function testClassesAndSubtreesAreReadFromTheOptions()
    {
        $scope = Cleanupversions::scopeOptions( array( 'class' => 'article, blog_post,,article', 'subtree' => '2,43, 2' ) );
        $this->assertSame( array( 'classes' => array( 'article', 'blog_post' ), 'subtrees' => array( 2, 43 ), 'errors' => array() ), $scope );
        $this->assertSame( array( 'classes' => array(), 'subtrees' => array(), 'errors' => array() ),
                           Cleanupversions::scopeOptions( array( 'apply' => true, 'class' => false, 'subtree' => null ) ) );
        // an option given twice
        $this->assertSame( array( 'folder', 'image' ), Cleanupversions::scopeOptions( array( 'class' => array( 'folder', 'image' ) ) )['classes'] );
        $this->assertSame( 'objects of the classes article, blog_post in the subtrees 2, 43', Cleanupversions::scopeText( $scope ) );
    }

    /** CV-02 */
    public function testValuesThatAreNotIdentifiersOrNodeIdsAreErrors()
    {
        $scope = Cleanupversions::scopeOptions( array( 'class' => 'article;drop', 'subtree' => '2,x,0,-4' ) );
        $this->assertSame( array( 2 ), $scope['subtrees'] );
        $this->assertCount( 4, $scope['errors'] );
        $this->assertSame( '--class: "article;drop" is not a content class identifier', $scope['errors'][0] );
        $this->assertSame( '--subtree: "x" is not a node id', $scope['errors'][1] );
        $this->assertSame( array( '--class needs a value' ), Cleanupversions::scopeOptions( array( 'class' => ' , ' ) )['errors'] );
    }

    /** CV-03 */
    public function testNestedSubtreesAreWalkedOnce()
    {
        $this->assertSame( array( 2, 60 ), Cleanupversions::outermostSubtrees( array( 2 => '/1/2/', 43 => '/1/2/43/', 60 => '/1/5/60/', 61 => '/1/5/60/61/' ) ) );
        $this->assertSame( array( 43, 430 ), Cleanupversions::outermostSubtrees( array( 43 => '/1/2/43/', 430 => '/1/2/430/' ) ), 'a common prefix of digits is no parent' );
    }

    /** CV-04 */
    public function testTheOptionsAndTheHelp()
    {
        $code = file_get_contents( dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/cleanupversions.php' );
        $this->assertStringContainsString( '"[apply][dry-run][n][class:][subtree:]"', $code );
        $this->assertStringContainsString( "'class' => 'Only objects of these content classes", $code );
        $this->assertStringContainsString( "'subtree' => 'Only objects whose main location is in these subtrees", $code );
        $this->assertStringContainsString( '--class=article,blog_post --subtree=2', $code, 'an example in the description' );
        $this->assertStringContainsString( '--class, --subtree', substr( $code, 0, 600 ), 'the @description line' );
    }

    /** CV-05 */
    public function testTheScopeReachesTheTreeFetch()
    {
        $code = file_get_contents( dirname( __DIR__, 6 ) . '/kernel/private/classes/commands/cleanupversions.php' );
        $this->assertStringContainsString( "\$subTreeParams['ClassFilterType'] = 'include';", $code );
        $this->assertStringContainsString( "\$subTreeParams['ClassFilterArray'] = \$scope['classes'];", $code );
        $this->assertStringContainsString( "\\eZContentObjectTreeNode::subTreeByNodeID( \$subTreeParams, \$rootNode === null ? 1 : (int)\$rootNode->attribute( 'node_id' ) )", $code );
        $this->assertStringContainsString( "\$this->cleanObject( \$rootNode->attribute( 'object' ), \$dryRun, \$counts );", $code );
        // usage errors end the command before the 10 seconds' warning and before anything is fetched or removed
        $this->assertLessThan( strpos( $code, 'You have 10 seconds' ), strpos( $code, "\$cli->error( 'FAIL: ' . \$error );" ) );
    }
}

?>
