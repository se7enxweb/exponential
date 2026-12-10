<?php
/**
 * Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowMailLinkTokenTest extends TestCase
{
    const KEY = '0123456789abcdef0123456789abcdef';

    private function claims(): array
    {
        return array( 'i' => '6f1c2b9e-0d4a-4c1e-9a7b-3f2e1d0c9b8a', 'e' => 1764670000, 'u' => 14, 't' => 'approve', 'x' => 1764929200 );
    }

    private static function b64( string $data ): string
    {
        return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
    }

    private function signed( string $claimsPart, string $key = self::KEY ): string
    {
        return $claimsPart . '.' . self::b64( hash_hmac( 'sha256', 'expwf-mail/1|' . $claimsPart, $key, true ) );
    }

    public function testRoundTrip(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        $this->assertLessThanOrEqual( 512, strlen( $token ) );
        $this->assertMatchesRegularExpression( '/^[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\z/', $token );
        $this->assertSame( $this->claims(), expWorkflowMailLinkToken::parse( self::KEY, $token ) );
    }

    public function testParseDoesNotCheckExpiry(): void
    {
        $claims = $this->claims();
        $claims['x'] = 1;
        $this->assertSame( $claims, expWorkflowMailLinkToken::parse( self::KEY, expWorkflowMailLinkToken::make( self::KEY, $claims ) ) );
    }

    public function testChangedClaimIsRefused(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        $sig = substr( $token, strpos( $token, '.' ) );
        $claims = $this->claims();
        $claims['u'] = 15;
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, self::b64( json_encode( $claims ) ) . $sig ) );
    }

    public function testChangedSignatureIsRefused(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        // A character in the middle of the signature: reaches hash_equals, not the canonical-encoding check.
        $at = strlen( $token ) - 10;
        $mid = $token[$at] === 'A' ? 'B' : 'A';
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, substr( $token, 0, $at ) . $mid . substr( $token, $at + 1 ) ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, substr( $token, 0, -2 ) ) );
    }

    public function testAnotherKeyIsRefused(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        $this->assertNull( expWorkflowMailLinkToken::parse( 'fedcba9876543210fedcba9876543210', $token ) );
    }

    public function testTokenOver512CharactersIsRefused(): void
    {
        $claims = $this->claims();
        $claims['i'] = str_repeat( 'a', 400 );
        $token = $this->signed( self::b64( json_encode( $claims ) ) );
        $this->assertGreaterThan( 512, strlen( $token ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $token ) );
    }

    public function testMakeRefusesAResultOver512Characters(): void
    {
        $claims = $this->claims();
        $claims['i'] = str_repeat( 'a', 400 );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowMailLinkToken::make( self::KEY, $claims );
    }

    public function testBadBase64IsRefused(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        list( $claimsPart, $sigPart ) = explode( '.', $token );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $claimsPart . '*.' . $sigPart ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $claimsPart . '.' . $sigPart . '=' ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $this->signed( 'ab+/' ) ) );
    }

    public function testMalformedShapesAreRefused(): void
    {
        $token = expWorkflowMailLinkToken::make( self::KEY, $this->claims() );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, '' ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, str_replace( '.', '', $token ) ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $token . '.x' ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, '.' ) );
    }

    public function testNonJsonClaimsAreRefused(): void
    {
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $this->signed( self::b64( 'not json {' ) ) ) );
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $this->signed( self::b64( '"a string"' ) ) ) );
    }

    public static function badClaims(): array
    {
        $ok = array( 'i' => 'uuid-1', 'e' => 100, 'u' => 14, 't' => 'approve', 'x' => 200 );
        $cases = array();
        $missing = $ok;
        unset( $missing['t'] );
        $cases['missing key'] = array( $missing );
        $cases['extra key'] = array( $ok + array( 'z' => 1 ) );
        $cases['empty uuid'] = array( array_replace( $ok, array( 'i' => '' ) ) );
        $cases['entered as string'] = array( array_replace( $ok, array( 'e' => '100' ) ) );
        $cases['user as string'] = array( array_replace( $ok, array( 'u' => '14' ) ) );
        $cases['user zero'] = array( array_replace( $ok, array( 'u' => 0 ) ) );
        $cases['transition as int'] = array( array_replace( $ok, array( 't' => 3 ) ) );
        $cases['empty transition'] = array( array_replace( $ok, array( 't' => '' ) ) );
        $cases['expiry as float'] = array( array_replace( $ok, array( 'x' => 1.5 ) ) );
        $cases['list'] = array( array_values( $ok ) );
        return $cases;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'badClaims' )]
    public function testClaimsOfTheWrongShapeAreRefused( array $claims ): void
    {
        $this->assertNull( expWorkflowMailLinkToken::parse( self::KEY, $this->signed( self::b64( json_encode( $claims ) ) ) ) );
        $this->expectException( InvalidArgumentException::class );
        expWorkflowMailLinkToken::make( self::KEY, $claims );
    }

    public function testMakeRefusesAShortKey(): void
    {
        $this->expectException( InvalidArgumentException::class );
        expWorkflowMailLinkToken::make( str_repeat( 'k', 31 ), $this->claims() );
    }

    public function testParseWithAShortKeyIsNull(): void
    {
        $short = str_repeat( 'k', 31 );
        $this->assertNull( expWorkflowMailLinkToken::parse( $short, $this->signed( self::b64( json_encode( $this->claims() ) ), $short ) ) );
    }

    public function testExceptionMessagesCarryNoKey(): void
    {
        try
        {
            expWorkflowMailLinkToken::make( 'secret-short-key', $this->claims() );
            $this->fail( 'no exception' );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->assertStringNotContainsString( 'secret-short-key', $e->getMessage() );
        }
    }

    public function testKeyOf32BytesIsAvailable(): void
    {
        $this->assertSame( self::KEY, expWorkflowMailLinkToken::keyFromSecrets( self::KEY, null ) );
        $this->assertSame( self::KEY, expWorkflowMailLinkToken::keyFromSecrets( self::KEY, '' ) );
        $this->assertSame( self::KEY, expWorkflowMailLinkToken::keyFromSecrets( self::KEY, 'another-key-for-callbacks-0123456789' ) );
    }

    public function testKeyOf31BytesIsUnavailable(): void
    {
        $this->assertNull( expWorkflowMailLinkToken::keyFromSecrets( str_repeat( 'k', 31 ), null ) );
    }

    public function testMissingKeyIsUnavailable(): void
    {
        $this->assertNull( expWorkflowMailLinkToken::keyFromSecrets( null, null ) );
        $this->assertNull( expWorkflowMailLinkToken::keyFromSecrets( '', null ) );
    }

    public function testKeyEqualToTheCallbackKeyIsUnavailable(): void
    {
        $this->assertNull( expWorkflowMailLinkToken::keyFromSecrets( self::KEY, self::KEY ) );
    }

    public function testKeyResolvesThroughTheSecretResolver(): void
    {
        $secrets = new expWorkflowWebhookSecret( array( 'link' => self::KEY, 'cb' => self::KEY, 'other' => str_repeat( 'o', 40 ) ) );
        $this->assertSame( self::KEY, expWorkflowMailLinkToken::keyWith( $secrets, 'link', '' ) );
        $this->assertSame( self::KEY, expWorkflowMailLinkToken::keyWith( $secrets, 'link', 'other' ) );
        $this->assertNull( expWorkflowMailLinkToken::keyWith( $secrets, 'link', 'cb' ) );
        $this->assertNull( expWorkflowMailLinkToken::keyWith( $secrets, '', '' ) );
        $this->assertNull( expWorkflowMailLinkToken::keyWith( $secrets, 'unknown', '' ) );
    }

    public function testLifetimeIsClamped(): void
    {
        $this->assertSame( 72, expWorkflowMailLinkToken::clampLifetime( null ) );
        $this->assertSame( 72, expWorkflowMailLinkToken::clampLifetime( '' ) );
        $this->assertSame( 72, expWorkflowMailLinkToken::clampLifetime( 'abc' ) );
        $this->assertSame( 24, expWorkflowMailLinkToken::clampLifetime( '24' ) );
        $this->assertSame( 720, expWorkflowMailLinkToken::clampLifetime( '1000' ) );
        $this->assertSame( 1, expWorkflowMailLinkToken::clampLifetime( '0' ) );
        $this->assertSame( 1, expWorkflowMailLinkToken::clampLifetime( '-5' ) );
    }
}
