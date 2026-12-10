<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 *
 * The rules of pages in preparation without a database: the lookups are replaced in a subclass.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowPreparationFake extends expWorkflowPreparation
{
    /** @var array object id => value of its proof row */
    public static $proofs = array();

    /** @var array node id => array( object id, hidden ) */
    public static $tree = array();

    /** @var int[] object ids of the pages with a bound workflow */
    public static $bound = array();

    protected static function proofValue( $objectId )
    {
        return self::$proofs[(int) $objectId] ?? null;
    }

    protected static function preparationPages( $pathString )
    {
        $pages = array();
        foreach ( array_filter( array_map( 'intval', explode( '/', trim( $pathString, '/' ) ) ) ) as $nodeId )
        {
            if ( isset( self::$tree[$nodeId] ) && self::$tree[$nodeId][1] && static::proven( self::$tree[$nodeId][0] ) )
                $pages[] = self::$tree[$nodeId][0];
        }
        return $pages;
    }

    protected static function pageBound( $objectId )
    {
        return in_array( (int) $objectId, self::$bound, true );
    }

    public static function proof( $objectId )
    {
        return static::proven( $objectId );
    }

    public static function pagesOfPath( $path )
    {
        return static::preparationPages( $path );
    }

    public static function relocation( $nodePath, $newParentPath )
    {
        return static::relocationAllowed( $nodePath, $newParentPath );
    }
}

class expWorkflowPreparationTest extends TestCase
{
    protected function setUp(): void
    {
        // node 10 is a hidden page in preparation (object 100), node 20 a visible folder, node 11 a child of the page
        expWorkflowPreparationFake::$proofs = array( 100 => 'expai-page-abc' );
        expWorkflowPreparationFake::$tree = array( 10 => array( 100, true ), 11 => array( 101, false ), 20 => array( 200, false ) );
        expWorkflowPreparationFake::$bound = array( 100 );
    }

    public function testTheProofRowAloneMakesAPage(): void
    {
        self::assertTrue( expWorkflowPreparationFake::proof( 100 ) );
        self::assertFalse( expWorkflowPreparationFake::proof( 101 ), 'no row, no page' );
        self::assertFalse( expWorkflowPreparationFake::proof( 0 ) );
        expWorkflowPreparationFake::$proofs[102] = 'something-else';
        self::assertFalse( expWorkflowPreparationFake::proof( 102 ), 'a row that holds no page remote id' );
    }

    public function testAPageStaysAPageWhenItsRemoteIdChanges(): void
    {
        // the remote id of the object is not read at all: only the row decides
        self::assertSame( array( 100 ), expWorkflowPreparationFake::pagesOfPath( '/1/10/11/' ) );
    }

    public function testPassNeedsEveryLocationBelowAPage(): void
    {
        self::assertTrue( expWorkflowPreparationFake::pagesPass( array( array( 100 ) ) ) );
        self::assertFalse( expWorkflowPreparationFake::pagesPass( array( array( 100 ), array() ) ), 'a visible second location' );
        self::assertFalse( expWorkflowPreparationFake::pagesPass( array() ), 'no location' );
    }

    public function testAnUnboundPageDoesNotPass(): void
    {
        expWorkflowPreparationFake::$bound = array();
        self::assertFalse( expWorkflowPreparationFake::pagesPass( array( array( 100 ) ) ), 'its release would not be reviewed' );
        expWorkflowPreparationFake::$bound = array( 100 );
        expWorkflowPreparationFake::$proofs[300] = 'expai-page-def';
        expWorkflowPreparationFake::$tree[30] = array( 300, true );
        self::assertFalse( expWorkflowPreparationFake::pagesPass( array( array( 100, 300 ) ) ), 'every page above the location must be bound' );
    }

    public function testContentStaysInThePageUntilItsRelease(): void
    {
        // a child of the page (node 11 below 10) may go below the page, not out of it
        self::assertTrue( expWorkflowPreparationFake::relocation( '/1/10/11/', '/1/10/' ) );
        self::assertFalse( expWorkflowPreparationFake::relocation( '/1/10/11/', '/1/20/' ) );
        // the page itself is hidden and stays so wherever it goes
        self::assertTrue( expWorkflowPreparationFake::relocation( '/1/10/', '/1/20/' ) );
        // other nodes move as before
        self::assertTrue( expWorkflowPreparationFake::relocation( '/1/20/', '/1/10/' ) );
        self::assertTrue( expWorkflowPreparationFake::relocation( '/1/20/21/', '/1/22/' ) );
    }

    public function testARefusedFilterStaysRefused(): void
    {
        self::assertFalse( expWorkflowPreparation::mayRelocate( false, null, null ) );
        self::assertTrue( expWorkflowPreparation::mayRelocate( true, null, null ), 'nothing to judge' );
    }
}
