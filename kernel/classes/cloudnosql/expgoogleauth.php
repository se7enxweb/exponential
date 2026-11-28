<?php
/**
 * File containing the expGoogleAuth class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

/**
 * The access token of the Google imports (Firestore, Cloud Datastore), from the value of a secret:
 *
 *   the JSON key of a service account   a token is asked from Google's OAuth server with a signed JWT (RS256, PHP's
 *                                        openssl extension) for the scope datastore, kept until shortly before it expires
 *   anything else                       taken as an access token as it is (e.g. from gcloud auth print-access-token)
 *   nothing                             no Authorization header: the emulators of Firestore and Datastore
 *
 * The key, the JWT and the token are never written anywhere.
 *
 * @since 6.0.15
 * @package kernel
 */
class expGoogleAuth
{
    /** The scope of Firestore and Datastore */
    const SCOPE = 'https://www.googleapis.com/auth/datastore';

    /** The token server when the key names none */
    const TOKEN_URI = 'https://oauth2.googleapis.com/token';

    /** @var expCloudNoSQLHttp */
    protected $http;

    /** @var array|null the service account key */
    protected $key = null;

    /** @var string */
    protected $token = '';

    /** @var int when the token expires */
    protected $expires = 0;

    /** @var callable|null tests: returns the time */
    public $clock = null;

    /**
     * @param expCloudNoSQLHttp $http
     * @param string $secret the secret's value: a service account's JSON key, an access token, or ''
     */
    public function __construct( expCloudNoSQLHttp $http, $secret )
    {
        $this->http = $http;
        $secret = trim( (string)$secret );
        $json = $secret !== '' && $secret[0] === '{' ? json_decode( $secret, true ) : null;
        if ( is_array( $json ) )
        {
            if ( empty( $json['client_email'] ) || empty( $json['private_key'] ) )
                throw new RuntimeException( 'The secret is JSON but no service account key (client_email, private_key)' );
            $this->key = $json;
        }
        else
            $this->token = $secret;
    }

    /** Whether requests carry a token */
    public function hasCredentials()
    {
        return $this->key !== null || $this->token !== '';
    }

    /**
     * The Authorization header line, or null (emulators).
     *
     * @return string|null
     * @throws RuntimeException when no token can be had
     */
    public function header()
    {
        if ( $this->key === null )
            return $this->token !== '' ? 'Authorization: Bearer ' . $this->token : null;
        $now = $this->clock ? call_user_func( $this->clock ) : time();
        if ( $this->token === '' || $now >= $this->expires - 60 )
        {
            $uri = !empty( $this->key['token_uri'] ) ? (string)$this->key['token_uri'] : self::TOKEN_URI;
            $body = http_build_query( array( 'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => self::jwt( $this->key, $uri, $now ) ) );
            list( $status, $answer ) = $this->http->request( 'POST', $uri, array( 'Content-Type: application/x-www-form-urlencoded' ), $body );
            if ( $status !== 200 || empty( $answer['access_token'] ) )
            {
                $reason = is_array( $answer ) && isset( $answer['error'] ) && is_string( $answer['error'] )
                        ? $answer['error'] . ( isset( $answer['error_description'] ) ? ': ' . $answer['error_description'] : '' ) . " (HTTP $status)"
                        : expCloudNoSQLHttp::reason( $status, $answer );
                throw new RuntimeException( 'Google refused a token for ' . $this->key['client_email'] . ': ' . $reason );
            }
            $this->token = (string)$answer['access_token'];
            $this->expires = $now + ( isset( $answer['expires_in'] ) ? (int)$answer['expires_in'] : 3600 );
        }
        return 'Authorization: Bearer ' . $this->token;
    }

    /**
     * The signed JWT of a service account (pure apart from openssl).
     *
     * @param array $key client_email, private_key
     * @param string $audience the token server
     * @param int $now
     * @return string
     * @throws RuntimeException when the key cannot sign
     */
    public static function jwt( array $key, $audience, $now )
    {
        $encode = function ( $data ) {
            return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
        };
        $unsigned = $encode( json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) ) . '.' .
                    $encode( json_encode( array( 'iss' => $key['client_email'], 'scope' => self::SCOPE, 'aud' => $audience,
                                                 'iat' => (int)$now, 'exp' => (int)$now + 3600 ), JSON_UNESCAPED_SLASHES ) );
        if ( !function_exists( 'openssl_sign' ) )
            throw new RuntimeException( 'A service account key needs PHP\'s openssl extension' );
        $private = openssl_pkey_get_private( (string)$key['private_key'] );
        $signature = '';
        if ( $private === false || !openssl_sign( $unsigned, $signature, $private, OPENSSL_ALGO_SHA256 ) )
            throw new RuntimeException( 'The private key of ' . $key['client_email'] . ' cannot sign' );
        return $unsigned . '.' . $encode( $signature );
    }

    /**
     * A Google value (Firestore and Datastore share the shape) as a plain value (pure): text, numbers, booleans,
     * null, timestamps as 'Y-m-d H:i:s' (UTC), maps and entities as arrays, arrays as lists, references and keys as
     * their path, geo points as array( latitude, longitude ), bytes as base64 text.
     *
     * @param array $value e.g. array( 'integerValue' => '5' )
     * @return mixed
     */
    public static function value( $value )
    {
        if ( !is_array( $value ) )
            return null;
        foreach ( $value as $type => $v )
        {
            switch ( $type )
            {
                case 'stringValue':
                case 'bytesValue':
                case 'blobValue':
                case 'referenceValue':
                    return (string)$v;
                case 'integerValue':
                    return expDynamoDBReader::number( $v );
                case 'doubleValue':
                    return is_numeric( $v ) ? (float)$v : (string)$v; // NaN, Infinity
                case 'booleanValue':
                    return (bool)$v;
                case 'nullValue':
                    return null;
                case 'timestampValue':
                    $t = strtotime( (string)$v );
                    return $t === false ? (string)$v : gmdate( 'Y-m-d H:i:s', $t );
                case 'geoPointValue':
                    return array( 'latitude' => isset( $v['latitude'] ) ? (float)$v['latitude'] : 0.0, 'longitude' => isset( $v['longitude'] ) ? (float)$v['longitude'] : 0.0 );
                case 'mapValue':
                    return self::fields( isset( $v['fields'] ) ? (array)$v['fields'] : array() );
                case 'entityValue':
                    return self::fields( isset( $v['properties'] ) ? (array)$v['properties'] : array() );
                case 'arrayValue':
                    return array_map( array( __CLASS__, 'value' ), isset( $v['values'] ) ? array_values( (array)$v['values'] ) : array() );
                case 'keyValue':
                    return self::keyPath( (array)$v );
            }
        }
        return null;
    }

    /**
     * Named values as plain values (pure).
     *
     * @param array $fields name => value
     * @return array
     */
    public static function fields( array $fields )
    {
        $out = array();
        foreach ( $fields as $name => $value )
            $out[(string)$name] = self::value( $value );
        return $out;
    }

    /**
     * A Datastore key as text, Kind:name/Kind:id (pure).
     *
     * @param array $key
     * @return string
     */
    public static function keyPath( array $key )
    {
        $parts = array();
        foreach ( isset( $key['path'] ) ? (array)$key['path'] : array() as $element )
            $parts[] = ( isset( $element['kind'] ) ? $element['kind'] : '' ) . ':' . ( isset( $element['name'] ) ? $element['name'] : ( isset( $element['id'] ) ? $element['id'] : '' ) );
        return implode( '/', $parts );
    }
}
?>
