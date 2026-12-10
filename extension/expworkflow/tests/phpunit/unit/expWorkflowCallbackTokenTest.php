<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowCallbackTokenTest extends TestCase
{
    const KEY = '0123456789abcdef0123456789abcdef';
    const UUID = '6f1c2b9e-0d4a-4c1e-9a7b-3f2e1d0c9b8a';
    const ENTERED = 1764670000;
    const EXPIRES = 1764929200;

    protected function tearDown(): void
    {
        putenv( 'EXPWF_CB_TEST_KEY' );
        putenv( 'OTHER_CB_TEST_KEY' );
    }

    private function token( string $key = self::KEY, string $uuid = self::UUID, string $transition = 'delivered', int $entered = self::ENTERED, int $expires = self::EXPIRES ): string
    {
        return expWorkflowCallbackToken::make( $key, $uuid, $transition, $entered, $expires );
    }

    public function testTokenIsUnpaddedBase64UrlOfTheHmac(): void
    {
        $expected = rtrim( strtr( base64_encode( hash_hmac( 'sha256',
            'expwf-callback/1|' . self::UUID . '|delivered|' . self::ENTERED . '|' . self::EXPIRES, self::KEY, true ) ), '+/', '-_' ), '=' );
        $this->assertSame( $expected, $this->token() );
        $this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]{43}\z/', $this->token() );
    }

    public function testSameInputsGiveTheSameToken(): void
    {
        $this->assertSame( $this->token(), $this->token() );
    }

    public function testAnyChangedInputGivesAnotherToken(): void
    {
        $base = $this->token();
        $this->assertNotSame( $base, $this->token( self::KEY, '7f1c2b9e-0d4a-4c1e-9a7b-3f2e1d0c9b8a' ) );
        $this->assertNotSame( $base, $this->token( self::KEY, self::UUID, 'returned' ) );
        $this->assertNotSame( $base, $this->token( self::KEY, self::UUID, 'delivered', self::ENTERED + 1 ) );
        $this->assertNotSame( $base, $this->token( self::KEY, self::UUID, 'delivered', self::ENTERED, self::EXPIRES + 1 ) );
        $this->assertNotSame( $base, $this->token( 'fedcba9876543210fedcba9876543210' ) );
    }

    public function testFieldsWithTheSeparatorAreRefused(): void
    {
        // "a|b" + "c" and "a" + "b|c" would otherwise sign the same string.
        foreach ( array( array( 'a|b', 'c' ), array( 'a', 'b|c' ), array( '', 'c' ), array( 'a', '' ) ) as $case )
        {
            try
            {
                expWorkflowCallbackToken::make( self::KEY, $case[0], $case[1], self::ENTERED, self::EXPIRES );
                $this->fail( 'make() accepted ' . json_encode( $case ) );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertStringNotContainsString( self::KEY, $e->getMessage() );
            }
        }
    }

    public function testShortKeyIsRefusedByMake(): void
    {
        $this->expectException( InvalidArgumentException::class );
        expWorkflowCallbackToken::make( str_repeat( 'k', 31 ), self::UUID, 'delivered', self::ENTERED, self::EXPIRES );
    }

    public function testMatchesTheTokenItMade(): void
    {
        $this->assertTrue( expWorkflowCallbackToken::matches( self::KEY, self::UUID, 'delivered', self::ENTERED, self::EXPIRES, $this->token() ) );
    }

    public function testMatchesRejectsAChangedInputOrKey(): void
    {
        $token = $this->token();
        $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID, 'returned', self::ENTERED, self::EXPIRES, $token ) );
        $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID, 'delivered', self::ENTERED + 60, self::EXPIRES, $token ) );
        $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID, 'delivered', self::ENTERED, self::EXPIRES + 1, $token ) );
        $this->assertFalse( expWorkflowCallbackToken::matches( 'fedcba9876543210fedcba9876543210', self::UUID, 'delivered', self::ENTERED, self::EXPIRES, $token ) );
    }

    public function testMatchesRejectsGarbageWithoutThrowing(): void
    {
        $token = $this->token();
        $garbage = array( '', ' ', substr( $token, 0, 42 ), $token . 'A', $token . '=', strtoupper( $token ), str_repeat( 'A', 43 ),
            "\0" . substr( $token, 1 ), null, 42, array( $token ), true );
        foreach ( $garbage as $candidate )
        {
            $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID, 'delivered', self::ENTERED, self::EXPIRES, $candidate ),
                'accepted ' . var_export( $candidate, true ) );
        }
    }

    public function testMatchesWithUnusableInputsIsFalseNotAnException(): void
    {
        $token = $this->token();
        $this->assertFalse( expWorkflowCallbackToken::matches( str_repeat( 'k', 31 ), self::UUID, 'delivered', self::ENTERED, self::EXPIRES, $token ) );
        $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID . '|x', 'delivered', self::ENTERED, self::EXPIRES, $token ) );
        $this->assertFalse( expWorkflowCallbackToken::matches( self::KEY, self::UUID, '', self::ENTERED, self::EXPIRES, $token ) );
    }

    public function testComparisonUsesHashEquals(): void
    {
        $source = (string) file_get_contents( dirname( __DIR__, 3 ) . '/classes/expworkflowcallbacktoken.php' );
        $this->assertStringContainsString( 'hash_equals(', $source );
        $this->assertDoesNotMatchRegularExpression( '/\$token\s*===|===\s*\$token/', $source );
    }

    public function testKeyOfThirtyTwoBytesIsAvailable(): void
    {
        $secrets = new expWorkflowWebhookSecret( array( 'cb' => str_repeat( 'k', 32 ) ) );
        $this->assertSame( str_repeat( 'k', 32 ), expWorkflowCallbackToken::keyFromRef( 'cb', $secrets ) );
    }

    public function testKeyOfThirtyOneBytesIsUnavailable(): void
    {
        $secrets = new expWorkflowWebhookSecret( array( 'cb' => str_repeat( 'k', 31 ) ) );
        $this->assertNull( expWorkflowCallbackToken::keyFromRef( 'cb', $secrets ) );
    }

    public function testUnsetOrUnknownRefIsUnavailable(): void
    {
        $secrets = new expWorkflowWebhookSecret( array( 'cb' => str_repeat( 'k', 32 ) ) );
        $this->assertNull( expWorkflowCallbackToken::keyFromRef( '', $secrets ) );
        $this->assertNull( expWorkflowCallbackToken::keyFromRef( '   ', $secrets ) );
        $this->assertNull( expWorkflowCallbackToken::keyFromRef( 'missing', $secrets ) );
    }

    public function testEnvRefUnderThePrefixIsAvailable(): void
    {
        putenv( 'EXPWF_CB_TEST_KEY=' . str_repeat( 'e', 40 ) );
        $this->assertSame( str_repeat( 'e', 40 ), expWorkflowCallbackToken::keyFromRef( 'env:EXPWF_CB_TEST_KEY', new expWorkflowWebhookSecret() ) );
    }

    public function testEnvRefOutsideTheAllowedPrefixIsUnavailable(): void
    {
        putenv( 'OTHER_CB_TEST_KEY=' . str_repeat( 'e', 40 ) );
        $this->assertNull( expWorkflowCallbackToken::keyFromRef( 'env:OTHER_CB_TEST_KEY', new expWorkflowWebhookSecret() ) );
    }
}
