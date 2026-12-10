<?php
/**
 * Copyright CJW Network and Exponential Foundation. All rights reserved.
 */

/**
 * Sends one webhook request: resolves the host once, checks the address, pins it, never follows redirects.
 * Kernel-free: resolver and transport are injectable. Result: array( status_code, excerpt, error ), status 0 on
 * refusal or transport failure. D:add-workflow-webhooks-and-importers/2, /4
 */
class expWorkflowHttpSender
{
    const EXCERPT_BYTES = 2048;
    const DENIED_RANGES = array( '100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '64:ff9b::/96', '2002::/16' );

    private $allowLoopbackHttp;
    private $privateHosts;
    private $timeout;
    private $resolver;
    private $transport;

    /**
     * @param callable|null $resolver  fn( string $host ): string[] of IPs
     * @param callable|null $transport fn( $url, $body, $headers, $timeout, $pinnedAddress ): array( status, bodyStart, error )
     */
    public function __construct( bool $allowLoopbackHttp = false, array $privateHosts = array(), int $timeout = 10,
                                 ?callable $resolver = null, ?callable $transport = null )
    {
        $this->allowLoopbackHttp = $allowLoopbackHttp;
        $this->privateHosts = array_map( 'strtolower', $privateHosts );
        $this->timeout = $timeout > 0 ? $timeout : 10;
        $this->resolver = $resolver ?: array( __CLASS__, 'resolveHost' );
        $this->transport = $transport ?: array( __CLASS__, 'curlTransport' );
    }

    public static function fromIni( ?callable $resolver = null, ?callable $transport = null ): self
    {
        $loopback = false;
        $hosts = array();
        $timeout = 10;
        if ( class_exists( 'eZINI' ) )
        {
            $ini = eZINI::instance( 'expworkflow.ini' );
            $loopback = $ini->hasVariable( 'Webhook', 'AllowLoopbackHttp' )
                && $ini->variable( 'Webhook', 'AllowLoopbackHttp' ) === 'enabled';
            if ( $ini->hasVariable( 'Webhook', 'PrivateHosts' ) )
                $hosts = array_filter( (array) $ini->variable( 'Webhook', 'PrivateHosts' ), 'strlen' );
            if ( $ini->hasVariable( 'Webhook', 'Timeout' ) )
                $timeout = (int) $ini->variable( 'Webhook', 'Timeout' );
        }
        return new self( $loopback, $hosts, $timeout, $resolver, $transport );
    }

    /** @return array{status_code:int,excerpt:string,error:string} */
    public function send( string $url, string $body, array $headers = array() ): array
    {
        $parts = parse_url( $url );
        $scheme = strtolower( (string) ( $parts['scheme'] ?? '' ) );
        $host = strtolower( trim( (string) ( $parts['host'] ?? '' ), '[]' ) );
        if ( $host === '' || ( $scheme !== 'https' && $scheme !== 'http' ) )
            return $this->refuse( 'URL needs an http(s) scheme and a host' );
        if ( isset( $parts['user'] ) || isset( $parts['pass'] ) )
            return $this->refuse( 'URL must not carry a user or password' );

        // Resolved once; the same address is checked and pinned. D:add-workflow-webhooks-and-importers/2
        $addresses = filter_var( $host, FILTER_VALIDATE_IP ) ? array( $host ) : array_values( (array) call_user_func( $this->resolver, $host ) );
        if ( !$addresses )
            return $this->refuse( "host $host does not resolve" );

        $allLoopback = true;
        foreach ( $addresses as $ip )
            $allLoopback = $allLoopback && self::isLoopback( $ip );

        if ( $scheme === 'http' )
        {
            if ( !$allLoopback || !$this->allowLoopbackHttp )
                return $this->refuse( 'http is allowed on loopback only, and only with AllowLoopbackHttp' );
        }
        elseif ( !in_array( $host, $this->privateHosts, true ) )
        {
            foreach ( $addresses as $ip )
            {
                // Shared, special-purpose, benchmarking and translation ranges the filter flags let through. D:fix-workflow-security-hardening/2
                if ( !filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE )
                    || self::inDeniedRange( $ip ) )
                    return $this->refuse( "host $host resolves to a private or reserved address ($ip)" );
            }
        }

        $r = call_user_func( $this->transport, $url, $body, $headers, $this->timeout, $addresses[0] );
        $status = (int) ( $r[0] ?? 0 );
        $excerpt = substr( (string) ( $r[1] ?? '' ), 0, self::EXCERPT_BYTES );
        $error = (string) ( $r[2] ?? '' );
        if ( $error === '' && $status >= 300 && $status < 400 )
            $error = "redirect $status not followed";
        return array( 'status_code' => $status, 'excerpt' => $excerpt, 'error' => $error );
    }

    private function refuse( string $reason ): array
    {
        return array( 'status_code' => 0, 'excerpt' => '', 'error' => $reason );
    }

    /** True if $ip lies in one of DENIED_RANGES; an IPv4-mapped IPv6 address is checked as IPv4. */
    public static function inDeniedRange( string $ip ): bool
    {
        $bin = @inet_pton( $ip );
        if ( $bin === false )
            return false;
        if ( strlen( $bin ) === 16 && strncmp( $bin, str_repeat( "\0", 10 ) . "\xff\xff", 12 ) === 0 )
            $bin = substr( $bin, 12 );
        foreach ( self::DENIED_RANGES as $cidr )
        {
            list( $net, $bits ) = explode( '/', $cidr );
            $netBin = inet_pton( $net );
            if ( strlen( $netBin ) !== strlen( $bin ) )
                continue;
            $bits = (int) $bits;
            $whole = intdiv( $bits, 8 );
            if ( substr( $bin, 0, $whole ) !== substr( $netBin, 0, $whole ) )
                continue;
            $rest = $bits % 8;
            if ( $rest === 0 )
                return true;
            $mask = ( 0xff << ( 8 - $rest ) ) & 0xff;
            if ( ( ord( $bin[$whole] ) & $mask ) === ( ord( $netBin[$whole] ) & $mask ) )
                return true;
        }
        return false;
    }

    private static function isLoopback( string $ip ): bool
    {
        return strpos( $ip, '127.' ) === 0 || $ip === '::1';
    }

    public static function resolveHost( string $host ): array
    {
        $ips = (array) ( @gethostbynamel( $host ) ?: array() );
        $aaaa = @dns_get_record( $host, DNS_AAAA );
        foreach ( (array) $aaaa as $rec )
        {
            if ( !empty( $rec['ipv6'] ) )
                $ips[] = $rec['ipv6'];
        }
        return $ips;
    }

    public static function curlTransport( $url, $body, $headers, $timeout, $pinnedAddress ): array
    {
        $parts = parse_url( $url );
        $port = $parts['port'] ?? ( strtolower( $parts['scheme'] ) === 'https' ? 443 : 80 );
        $ip = strpos( $pinnedAddress, ':' ) !== false ? '[' . $pinnedAddress . ']' : $pinnedAddress;
        $buffer = '';
        $ch = curl_init( $url );
        curl_setopt_array( $ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RESOLVE => array( $parts['host'] . ':' . $port . ':' . $ip ),
            CURLOPT_PROXY => '', // an environment proxy would bypass the pinned address. D:add-workflow-webhooks-and-importers/2
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_WRITEFUNCTION => function ( $c, $data ) use ( &$buffer ) {
                $buffer .= $data;
                return strlen( $buffer ) > expWorkflowHttpSender::EXCERPT_BYTES * 2 ? 0 : strlen( $data );
            },
        ) );
        $ok = curl_exec( $ch );
        $status = (int) curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
        $err = curl_errno( $ch ) && $status === 0 ? curl_error( $ch ) : '';
        return array( $status, substr( $buffer, 0, self::EXCERPT_BYTES ), $err );
    }
}
