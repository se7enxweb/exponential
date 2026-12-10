<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowWebhookSecretTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv( 'EXPWF_TEST_SECRET' );
        putenv( 'OTHER_TEST_SECRET' );
        putenv( 'EXPWF_' );
        putenv( 'expwf_test_secret' );
    }

    public function testIniRefIsResolved(): void
    {
        $s = new expWorkflowWebhookSecret( array( 'crm' => 'abc123', 'empty' => '' ) );
        self::assertSame( 'abc123', $s->resolve( 'crm' ) );
        self::assertNull( $s->resolve( 'empty' ) );
    }

    public function testUnknownOrInvalidRefIsNull(): void
    {
        $s = new expWorkflowWebhookSecret( array( 'crm' => 'abc123' ) );
        self::assertNull( $s->resolve( 'other' ) );
        self::assertNull( $s->resolve( 'bad ref!' ) );
        self::assertNull( $s->resolve( 'env:' ) );
    }

    public function testEnvRefIsResolved(): void
    {
        putenv( 'EXPWF_TEST_SECRET=fromenv' );
        $s = new expWorkflowWebhookSecret();
        self::assertSame( 'fromenv', $s->resolve( 'env:EXPWF_TEST_SECRET' ) );
        putenv( 'EXPWF_TEST_SECRET=' );
        self::assertNull( $s->resolve( 'env:EXPWF_TEST_SECRET' ) );
        putenv( 'EXPWF_TEST_SECRET' );
        self::assertNull( $s->resolve( 'env:EXPWF_TEST_SECRET' ) );
    }

    /** D:fix-workflow-security-hardening/1 */
    public function testEnvRefWithPrefixResolves(): void
    {
        putenv( 'EXPWF_TEST_SECRET=fromenv' );
        $s = new expWorkflowWebhookSecret( array(), 'EXPWF_' );
        self::assertSame( 'fromenv', $s->resolve( 'env:EXPWF_TEST_SECRET' ) );
        self::assertTrue( $s->envNameAllowed( 'EXPWF_TEST_SECRET' ) );
    }

    public function testEnvRefWithoutPrefixIsNull(): void
    {
        putenv( 'OTHER_TEST_SECRET=x' );
        putenv( 'EXPWF_=x' );
        $s = new expWorkflowWebhookSecret( array(), 'EXPWF_' );
        self::assertNull( $s->resolve( 'env:OTHER_TEST_SECRET' ) );
        self::assertNull( $s->resolve( 'env:EXPWF_' ) );
        putenv( 'EXPWF_' );
        putenv( 'expwf_test_secret=x' );
        self::assertNull( $s->resolve( 'env:expwf_test_secret' ) );
        putenv( 'expwf_test_secret' );
        self::assertFalse( $s->envNameAllowed( 'OTHER_TEST_SECRET' ) );
        self::assertFalse( $s->envNameAllowed( 'EXPWF_' ) );
        self::assertFalse( $s->envNameAllowed( 'expwf_test_secret' ) );
    }

    public function testEmptyPrefixSwitchesEnvOff(): void
    {
        putenv( 'EXPWF_TEST_SECRET=fromenv' );
        $s = new expWorkflowWebhookSecret( array( 'crm' => 'abc123' ), '' );
        self::assertNull( $s->resolve( 'env:EXPWF_TEST_SECRET' ) );
        self::assertFalse( $s->envNameAllowed( 'EXPWF_TEST_SECRET' ) );
        self::assertSame( 'abc123', $s->resolve( 'crm' ) );
    }

    public function testDefaultPrefixIsExpwf(): void
    {
        self::assertSame( 'EXPWF_', ( new expWorkflowWebhookSecret() )->envPrefix() );
        self::assertSame( '', ( new expWorkflowWebhookSecret( array(), '' ) )->envPrefix() );
    }

    public function testMaskReplacesTheValue(): void
    {
        $s = new expWorkflowWebhookSecret();
        self::assertSame( 'Bearer *** failed, *** again', $s->mask( 'Bearer abc failed, abc again', 'abc' ) );
        self::assertSame( 'text', $s->mask( 'text', '' ) );
    }

    public function testResolverCallable(): void
    {
        $r = ( new expWorkflowWebhookSecret( array( 'crm' => 'x' ) ) )->resolver();
        self::assertSame( 'x', $r( 'crm' ) );
        self::assertNull( $r( 'nope' ) );
    }

    public function testTrailingNewlineRefIsNull(): void
    {
        $s = new expWorkflowWebhookSecret( array( 'crm' => 'abc123', "crm\n" => 'abc123' ) );
        self::assertNull( $s->resolve( "crm\n" ) );
        putenv( 'EXPWF_TEST_SECRET=fromenv' );
        self::assertNull( $s->resolve( "env:EXPWF_TEST_SECRET\n" ) );
    }
}
