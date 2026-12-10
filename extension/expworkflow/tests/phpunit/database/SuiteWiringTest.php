<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

// Keeps the root suite `expworkflow` non-empty (PHPUnit drops empty suites from --list-suites) until the
// first database test of the storage milestone lands here.
class SuiteWiringTest extends TestCase
{
    public function testSuiteDirectoryIsTheOneTheRootSuiteReads(): void
    {
        self::assertDirectoryExists( dirname( __DIR__ ) . '/unit' );
        self::assertSame( 'database', basename( __DIR__ ) );
    }
}
