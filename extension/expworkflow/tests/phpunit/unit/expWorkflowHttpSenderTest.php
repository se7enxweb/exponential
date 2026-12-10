<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

use PHPUnit\Framework\TestCase;

class expWorkflowHttpSenderTest extends TestCase
{
    private $calls = array();

    private function sender( string $ip, int $status = 200, string $body = 'ok', bool $loop = false, array $private = array() ): expWorkflowHttpSender
    {
        $this->calls = array();
        $transport = function ( $url, $b, $h, $t, $pin ) use ( $status, $body ) {
            $this->calls[] = array( $url, $pin, $t );
            return array( $status, $body, '' );
        };
        return new expWorkflowHttpSender( $loop, $private, 7, function ( $host ) use ( $ip ) { return array( $ip ); }, $transport );
    }

    public function testPublicHttpsIsSentPinned(): void
    {
        $r = $this->sender( '93.184.216.34' )->send( 'https://example.org/hook', '{}' );
        self::assertSame( 200, $r['status_code'] );
        self::assertSame( '', $r['error'] );
        self::assertSame( '93.184.216.34', $this->calls[0][1] );
        self::assertSame( 7, $this->calls[0][2] );
    }

    public function testPrivateAddressIsRefusedWithoutRequest(): void
    {
        $r = $this->sender( '10.0.0.5' )->send( 'https://intra.example/hook', '{}' );
        self::assertSame( 0, $r['status_code'] );
        self::assertStringContainsString( '10.0.0.5', $r['error'] );
        self::assertCount( 0, $this->calls );
    }

    public function testPrivateHostListedIsAllowed(): void
    {
        $r = $this->sender( '10.0.0.5', 200, 'ok', false, array( 'Intra.Example' ) )->send( 'https://intra.example/hook', '{}' );
        self::assertSame( 200, $r['status_code'] );
        self::assertCount( 1, $this->calls );
    }

    public function testRedirectIsAFailureWithOneRequest(): void
    {
        $r = $this->sender( '93.184.216.34', 302 )->send( 'https://example.org/hook', '{}' );
        self::assertSame( 302, $r['status_code'] );
        self::assertNotSame( '', $r['error'] );
        self::assertCount( 1, $this->calls );
    }

    public function testExcerptIsCutAt2048Bytes(): void
    {
        $r = $this->sender( '93.184.216.34', 200, str_repeat( 'x', 5000 ) )->send( 'https://example.org/hook', '{}' );
        self::assertSame( 2048, strlen( $r['excerpt'] ) );
    }

    public function testHttpOnlyOnLoopbackWithSwitch(): void
    {
        $r = $this->sender( '127.0.0.1' )->send( 'http://localhost/hook', '{}' );
        self::assertSame( 0, $r['status_code'] );
        $r = $this->sender( '127.0.0.1', 200, 'ok', true )->send( 'http://localhost/hook', '{}' );
        self::assertSame( 200, $r['status_code'] );
        $r = $this->sender( '93.184.216.34', 200, 'ok', true )->send( 'http://example.org/hook', '{}' );
        self::assertSame( 0, $r['status_code'] );
    }

    public function testLoopbackHttpsAndUserInfoAreRefused(): void
    {
        self::assertSame( 0, $this->sender( '127.0.0.1', 200, 'ok', true )->send( 'https://localhost/h', '{}' )['status_code'] );
        self::assertSame( 0, $this->sender( '93.184.216.34' )->send( 'https://u:p@example.org/h', '{}' )['status_code'] );
        self::assertSame( 0, $this->sender( '93.184.216.34' )->send( 'ftp://example.org/h', '{}' )['status_code'] );
    }

    public static function deniedAddresses(): array
    {
        // ::ffff:100.64.0.1 is refused by the filter flags already (::ffff:0:0/96 is reserved); kept for the mapped path.
        return array(
            array( '100.64.0.1' ), array( '100.127.255.254' ), array( '192.0.0.8' ), array( '198.18.0.1' ),
            array( '198.19.255.1' ), array( '64:ff9b::a00:1' ), array( '2002:a00:1::1' ), array( '::ffff:100.64.0.1' ),
        );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'deniedAddresses' )]
    public function testDeniedRangesAreRefusedWithoutRequest( string $ip ): void
    {
        $r = $this->sender( $ip )->send( 'https://h.example/hook', '{}' );
        self::assertSame( 0, $r['status_code'] );
        self::assertStringContainsString( $ip, $r['error'] );
        self::assertStringContainsString( 'private or reserved', $r['error'] );
        self::assertCount( 0, $this->calls );
    }

    public static function outsideAddresses(): array
    {
        return array( array( '100.128.0.1' ), array( '192.0.1.1' ), array( '198.20.0.1' ), array( '64:ff9b::1:0:1' ), array( '2003::1' ) );
    }

    #[\PHPUnit\Framework\Attributes\DataProvider( 'outsideAddresses' )]
    public function testAddressesJustOutsideTheRangesAreSent( string $ip ): void
    {
        $r = $this->sender( $ip )->send( 'https://h.example/hook', '{}' );
        self::assertSame( 200, $r['status_code'] );
        self::assertCount( 1, $this->calls );
    }

    public function testListedPrivateHostMayResolveToADeniedRange(): void
    {
        $r = $this->sender( '198.18.0.5', 200, 'ok', false, array( 'bench.example' ) )->send( 'https://bench.example/hook', '{}' );
        self::assertSame( 200, $r['status_code'] );
        self::assertCount( 1, $this->calls );
    }

    public function testInDeniedRangeIgnoresNonAddresses(): void
    {
        self::assertFalse( expWorkflowHttpSender::inDeniedRange( 'example.org' ) );
    }

    public function testInDeniedRangeChecksMappedAddressesAndLowerEdges(): void
    {
        self::assertTrue( expWorkflowHttpSender::inDeniedRange( '::ffff:100.64.0.1' ) );
        self::assertFalse( expWorkflowHttpSender::inDeniedRange( '::ffff:8.8.8.8' ) );
        foreach ( array( '100.63.255.255', '198.17.255.255', '191.255.255.255' ) as $ip )
            self::assertFalse( expWorkflowHttpSender::inDeniedRange( $ip ), $ip );
        foreach ( array( '100.64.0.0', '198.18.0.0', '192.0.0.0' ) as $ip )
            self::assertTrue( expWorkflowHttpSender::inDeniedRange( $ip ), $ip );
    }
}
