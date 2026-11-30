<?php
/**
 * A minimal directory server for the tests of the LDAP login handler.
 *
 * Usage: php fake_ldap_server.php <port> <entry-json>
 *
 * The entry is {"dn": "...", "attributes": {"uid": ["..."], ...}}. The server speaks the subset of LDAP (RFC 4511,
 * BER encoded) that the PHP client sends during a login: every simple bind succeeds, every search is answered with
 * the one entry, an unbind closes the connection. It does not read standard input: the test starts it with
 * /dev/null there.
 *
 * @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 * @package tests
 */

/** BER length octets of a value of $length bytes */
function berLength( $length )
{
    if ( $length < 128 )
        return chr( $length );
    $octets = ltrim( pack( 'N', $length ), "\0" );
    return chr( 0x80 | strlen( $octets ) ) . $octets;
}

/** One BER element */
function ber( $tag, $content )
{
    return chr( $tag ) . berLength( strlen( $content ) ) . $content;
}

function berOctets( $value )
{
    return ber( 0x04, (string)$value );
}

function berInteger( $value )
{
    return ber( 0x02, chr( (int)$value ) );
}

/** LDAPMessage: message id and protocol operation */
function ldapMessage( $messageId, $operation )
{
    return ber( 0x30, berInteger( $messageId ) . $operation );
}

/** LDAPResult body: success, empty matched DN, empty diagnostic message */
function ldapSuccess()
{
    return ber( 0x0A, chr( 0 ) ) . berOctets( '' ) . berOctets( '' );
}

/** Reads the length octets at $offset of $data; returns array( length, octets used ) */
function readLength( $data, $offset )
{
    $first = ord( $data[$offset] );
    if ( $first < 128 )
        return array( $first, 1 );
    $count = $first & 0x7F;
    $length = 0;
    for ( $i = 1; $i <= $count; $i++ )
        $length = ( $length << 8 ) | ord( $data[$offset + $i] );
    return array( $length, 1 + $count );
}

/** Reads one complete message from the connection; false when it is closed */
function readMessage( $connection )
{
    $head = '';
    while ( strlen( $head ) < 2 )
    {
        $chunk = fread( $connection, 2 - strlen( $head ) );
        if ( $chunk === false || $chunk === '' )
            return false;
        $head .= $chunk;
    }
    $lengthOctets = ord( $head[1] ) < 128 ? 0 : ( ord( $head[1] ) & 0x7F );
    while ( strlen( $head ) < 2 + $lengthOctets )
    {
        $chunk = fread( $connection, 2 + $lengthOctets - strlen( $head ) );
        if ( $chunk === false || $chunk === '' )
            return false;
        $head .= $chunk;
    }
    list( $length, $used ) = readLength( $head, 1 );
    $body = '';
    while ( strlen( $body ) < $length )
    {
        $chunk = fread( $connection, $length - strlen( $body ) );
        if ( $chunk === false || $chunk === '' )
            return false;
        $body .= $chunk;
    }
    return $body;
}

/** The SearchResultEntry operation for the configured entry */
function searchEntry( array $entry )
{
    $attributes = '';
    foreach ( $entry['attributes'] as $type => $values )
    {
        $set = '';
        foreach ( $values as $value )
            $set .= berOctets( $value );
        $attributes .= ber( 0x30, berOctets( $type ) . ber( 0x31, $set ) );
    }
    return ber( 0x64, berOctets( $entry['dn'] ) . ber( 0x30, $attributes ) );
}

$port = isset( $argv[1] ) ? (int)$argv[1] : 0;
$entry = isset( $argv[2] ) ? json_decode( $argv[2], true ) : null;
if ( !$port || !is_array( $entry ) || !isset( $entry['dn'], $entry['attributes'] ) )
{
    fwrite( STDERR, "Usage: php fake_ldap_server.php <port> <entry-json>\n" );
    exit( 2 );
}

$server = stream_socket_server( 'tcp://127.0.0.1:' . $port, $errno, $errstr );
if ( !$server )
{
    fwrite( STDERR, "Cannot listen on port $port: $errstr\n" );
    exit( 1 );
}

while ( $connection = @stream_socket_accept( $server, -1 ) )
{
    while ( ( $body = readMessage( $connection ) ) !== false )
    {
        // body: messageID INTEGER, then the protocol operation
        list( , $used ) = readLength( $body, 1 );
        $idLength = ord( $body[1] );
        $messageId = ord( $body[2 + $idLength - 1] );
        $operation = 2 + $idLength;
        $tag = ord( $body[$operation] );

        if ( $tag === 0x60 )        // BindRequest
            fwrite( $connection, ldapMessage( $messageId, ber( 0x61, ldapSuccess() ) ) );
        else if ( $tag === 0x63 )   // SearchRequest
        {
            fwrite( $connection, ldapMessage( $messageId, searchEntry( $entry ) ) );
            fwrite( $connection, ldapMessage( $messageId, ber( 0x65, ldapSuccess() ) ) );
        }
        else if ( $tag === 0x42 )   // UnbindRequest
            break;
    }
    fclose( $connection );
}
