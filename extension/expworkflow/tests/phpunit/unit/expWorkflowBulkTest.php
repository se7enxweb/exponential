<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * The bulk reason of D:add-workflow-outward-action-safeguards/6.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowBulkTest extends TestCase
{
    public function testPlainWorkerHasNoReason(): void
    {
        self::assertNull( expWorkflowBulk::reason( array(), array( '/x/worker.php' ), array( 'ezpm.php' ) ) );
    }

    public function testScopeAnswersAndCloses(): void
    {
        $in = expWorkflowBulk::during( 'import', function () { return expWorkflowBulk::reason( array(), array(), array() ); } );
        self::assertSame( 'import', $in );
        self::assertNull( expWorkflowBulk::reason( array(), array(), array() ) );
    }

    public function testNestedScopesInnermostWinsAndOuterResumes(): void
    {
        $seen = array();
        expWorkflowBulk::during( 'import', function () use ( &$seen ) {
            expWorkflowBulk::during( 'restore', function () use ( &$seen ) { $seen[] = expWorkflowBulk::reason( array(), array(), array() ); } );
            $seen[] = expWorkflowBulk::reason( array(), array(), array() );
        } );
        self::assertSame( array( 'restore', 'import' ), $seen );
        self::assertNull( expWorkflowBulk::reason( array(), array(), array() ) );
    }

    public function testExceptionClosesScope(): void
    {
        try
        {
            expWorkflowBulk::during( 'import', function () { throw new RuntimeException( 'x' ); } );
            self::fail( 'no exception' );
        }
        catch ( RuntimeException $e )
        {
        }
        self::assertNull( expWorkflowBulk::reason( array(), array(), array() ) );
    }

    public function testReturnValueOfCodeIsPassedOn(): void
    {
        self::assertSame( 7, expWorkflowBulk::during( 'import', function () { return 7; } ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'kernelFrames' )]
    public function testKernelFrameNamesItsReason( array $frame, string $reason ): void
    {
        $stack = array( array( 'class' => 'Other', 'function' => 'a' ), $frame, array( 'function' => 'main' ) );
        self::assertSame( $reason, expWorkflowBulk::reason( $stack, array(), array() ) );
    }

    public static function kernelFrames(): array
    {
        return array(
            'content job' => array( array( 'class' => 'expContentJobWorker', 'function' => 'run' ), 'content job' ),
            'package' => array( array( 'class' => 'eZContentObjectPackageHandler', 'function' => 'installContentObjects' ), 'package install' ),
            'restore' => array( array( 'class' => 'Exponential\View\Kernel\Content\Restore', 'function' => 'post' ), 'restore' ),
        );
    }

    public function testOtherMethodOfPackageHandlerIsNotBulk(): void
    {
        $stack = array( array( 'class' => 'eZContentObjectPackageHandler', 'function' => 'export' ) );
        self::assertNull( expWorkflowBulk::reason( $stack, array(), array() ) );
    }

    public function testListedScriptBasename(): void
    {
        self::assertSame( 'script ezpm.php', expWorkflowBulk::reason( array(), array( '/var/www/bin/ezpm.php' ), array( 'ezpm.php' ) ) );
        self::assertNull( expWorkflowBulk::reason( array(), array( '/var/www/bin/other.php' ), array( 'ezpm.php' ) ) );
    }

    public function testScopeBeatsFrameBeatsScript(): void
    {
        $stack = array( array( 'class' => 'expContentJobWorker', 'function' => 'run' ) );
        self::assertSame( 'content job', expWorkflowBulk::reason( $stack, array( 'ezpm.php' ), array( 'ezpm.php' ) ) );
        self::assertSame( 'import', expWorkflowBulk::during( 'import', function () use ( $stack ) { return expWorkflowBulk::reason( $stack ); } ) );
    }
}
