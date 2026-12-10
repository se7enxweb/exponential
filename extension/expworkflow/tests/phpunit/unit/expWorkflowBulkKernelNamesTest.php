<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 *
 * Guards the kernel names expWorkflowBulk::FRAMES matches by string. D:add-workflow-outward-action-safeguards/6
 */

use PHPUnit\Framework\TestCase;

class expWorkflowBulkKernelNamesTest extends TestCase
{
    private function kernelSource( string $relative ): string
    {
        $path = dirname( __DIR__, 5 ) . '/' . $relative;
        self::assertFileExists( $path );
        return (string) file_get_contents( $path );
    }

    public function testContentJobWorkerClassExists(): void
    {
        $source = $this->kernelSource( 'kernel/classes/contentjob/expcontentjobworker.php' );
        self::assertSame( 1, preg_match( '/^class\s+expContentJobWorker\b/m', $source ) );
    }

    public function testPackageHandlerMethodExists(): void
    {
        $source = $this->kernelSource( 'kernel/classes/packagehandlers/ezcontentobject/ezcontentobjectpackagehandler.php' );
        self::assertSame( 1, preg_match( '/^class\s+eZContentObjectPackageHandler\b/m', $source ) );
        self::assertSame( 1, preg_match( '/function\s+installContentObjects\s*\(/', $source ) );
    }

    public function testRestoreViewNamespaceAndClassExist(): void
    {
        $source = $this->kernelSource( 'kernel/private/classes/views/content/restore.php' );
        self::assertSame( 1, preg_match( '/^namespace\s+Exponential\\\\View\\\\Kernel\\\\Content\s*(;|$)/m', $source ) );
        self::assertSame( 1, preg_match( '/^class\s+Restore\b/m', $source ) );
    }

    public function testEveryFrameKeyIsCoveredByAKernelFile(): void
    {
        self::assertSame(
            array( 'expContentJobWorker', 'eZContentObjectPackageHandler::installContentObjects', 'Exponential\View\Kernel\Content\Restore' ),
            array_keys( expWorkflowBulk::FRAMES )
        );
    }
}
