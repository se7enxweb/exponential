<?php
/**
 * Which POSTs to the GraphQL end point may read from a read replica (expGraphQLReplicaRequest,
 * eZDBInterface::requestMayReadReplica()): queries only, never a mutation or a subscription, without a session or
 * credentials; persisted queries by their stored text; anything that cannot be read with certainty reads the primary.
 * No database: the bodies are given, the store of persisted queries is a closure.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLReplicaRequestTest extends PHPUnit\Framework\TestCase
{
    public static function setUpBeforeClass(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                self::fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            self::markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
    }

    private static function server( array $extra = array() )
    {
        return $extra + array( 'REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/api/graphql', 'CONTENT_TYPE' => 'application/json' );
    }

    private static function json( array $input )
    {
        return json_encode( $input );
    }

    private static function store( array $queries )
    {
        return static function ( $id ) use ( $queries ) {
            return isset( $queries[$id] ) ? $queries[$id] : null;
        };
    }

    private static function may( $body, array $server = array(), array $cookies = array(), $store = null )
    {
        return expGraphQLReplicaRequest::mayReadReplica( self::server( $server ), $cookies, $body, $store !== null ? $store : self::store( array() ) );
    }

    public static function readOnlyDocuments()
    {
        return array(
            'anonymous shorthand'        => array( '{ node(id: 2) { name } }' ),
            'named query'                => array( 'query Page($a: String!) { node(urlAlias: $a) { id name } }' ),
            'query with fragments'       => array( "query P { node(id: 2) { ...F ...on ng_article { title } } }\nfragment F on Content { id name }" ),
            'two queries'                => array( 'query A { node(id: 2) { id } } query B { node(id: 3) { id } }' ),
            'comment naming a mutation'  => array( "# mutation { deleteContent(id: 1) }\nquery { node(id: 2) { id } }" ),
            'string naming a mutation'   => array( 'query { search(text: "mutation { x }") { total } }' ),
            'block string'               => array( 'query { search(text: """subscription mutation""") { total } }' ),
        );
    }

    /** @dataProvider readOnlyDocuments */
    #[\PHPUnit\Framework\Attributes\DataProvider('readOnlyDocuments')]
    public function testQueriesAreReadOnly( $query )
    {
        $this->assertTrue( expGraphQLReplicaRequest::isReadOnlyDocument( $query ) );
        $this->assertTrue( self::may( self::json( array( 'query' => $query ) ) ) );
    }

    public static function writingOrUnreadableDocuments()
    {
        return array(
            'mutation'                     => array( 'mutation { deleteContent(id: 1) { id } }' ),
            'subscription'                 => array( 'subscription { contentPublished { id } }' ),
            'query then mutation'          => array( 'query A { node(id: 2) { id } } mutation B { deleteContent(id: 1) { id } }' ),
            'mutation then query'          => array( 'mutation B { deleteContent(id: 1) { id } } query A { node(id: 2) { id } }' ),
            'shorthand and subscription'   => array( '{ node(id: 2) { id } } subscription S { contentPublished { id } }' ),
            'fragments only'               => array( 'fragment F on Content { id }' ),
            'type system definition'       => array( 'type Foo { id: ID } query { node(id: 2) { id } }' ),
            'schema extension'             => array( 'extend type Query { x: Int } query { node(id: 2) { id } }' ),
            'syntax error'                 => array( 'query { node(id: 2) { id }' ),
            'not graphql'                  => array( 'SELECT 1' ),
            'empty'                        => array( '' ),
            'whitespace'                   => array( "  \n\t" ),
        );
    }

    /** @dataProvider writingOrUnreadableDocuments */
    #[\PHPUnit\Framework\Attributes\DataProvider('writingOrUnreadableDocuments')]
    public function testMutationsSubscriptionsAndUnreadableDocumentsReadThePrimary( $query )
    {
        $this->assertFalse( expGraphQLReplicaRequest::isReadOnlyDocument( $query ) );
        $this->assertFalse( self::may( self::json( array( 'query' => $query ) ) ) );
    }

    public function testOperationNameDoesNotChooseAQueryOutOfADocumentWithAMutation()
    {
        $query = 'query A { node(id: 2) { id } } mutation B { deleteContent(id: 1) { id } }';
        $this->assertFalse( self::may( self::json( array( 'query' => $query, 'operationName' => 'A' ) ) ) );
        $this->assertTrue( self::may( self::json( array( 'query' => 'query A { node(id: 2) { id } } query B { node(id: 3) { id } }', 'operationName' => 'B' ) ) ) );
    }

    public static function malformedBodies()
    {
        return array(
            'not json'            => array( '{"query": "{ node(id: 2) { id } }"' ),
            'json string'         => array( '"{ node(id: 2) { id } }"' ),
            'json number'         => array( '42' ),
            'empty object'        => array( '{}' ),
            'empty list'          => array( '[]' ),
            'batch'               => array( '[{"query":"{ node(id: 2) { id } }"},{"query":"{ node(id: 3) { id } }"}]' ),
            'query not a string'  => array( '{"query": ["{ node(id: 2) { id } }"]}' ),
            'query an object'     => array( '{"query": {"a": 1}}' ),
            'empty query'         => array( '{"query": ""}' ),
            'no query'            => array( '{"variables": {"a": 1}}' ),
            'empty body'          => array( '' ),
        );
    }

    /** @dataProvider malformedBodies */
    #[\PHPUnit\Framework\Attributes\DataProvider('malformedBodies')]
    public function testMalformedBodiesReadThePrimary( $body )
    {
        $this->assertFalse( self::may( $body ) );
    }

    public function testATooLongBodyReadsThePrimary()
    {
        $query = '{ node(id: 2) { id } }' . str_repeat( ' ', expGraphQLReplicaRequest::MAX_BODY_BYTES );
        $this->assertFalse( self::may( self::json( array( 'query' => $query ) ) ) );
    }

    public function testContentTypes()
    {
        $query = '{ node(id: 2) { id } }';
        $this->assertTrue( self::may( self::json( array( 'query' => $query ) ), array( 'CONTENT_TYPE' => 'application/json; charset=utf-8' ) ) );
        $this->assertTrue( self::may( $query, array( 'CONTENT_TYPE' => 'application/graphql' ) ) );
        $this->assertFalse( self::may( 'mutation { deleteContent(id: 1) { id } }', array( 'CONTENT_TYPE' => 'application/graphql' ) ) );
        // no type: a JSON object only, as expGraphQLServer::parseHttpRequest() reads it
        $this->assertTrue( self::may( self::json( array( 'query' => $query ) ), array( 'CONTENT_TYPE' => '' ) ) );
        $this->assertFalse( self::may( $query, array( 'CONTENT_TYPE' => '' ) ) );
        // a form, and a multipart upload (always a mutation), read the primary
        $this->assertFalse( self::may( 'query=' . rawurlencode( $query ), array( 'CONTENT_TYPE' => 'application/x-www-form-urlencoded' ) ) );
        $this->assertFalse( self::may( self::json( array( 'query' => $query ) ), array( 'CONTENT_TYPE' => 'multipart/form-data; boundary=x' ) ) );
        $this->assertFalse( self::may( self::json( array( 'query' => $query ) ), array( 'CONTENT_TYPE' => 'text/plain' ) ) );
    }

    public function testVariablesAndExtensionsAsStrings()
    {
        $this->assertTrue( self::may( self::json( array( 'query' => 'query P($a: String!) { node(urlAlias: $a) { id } }', 'variables' => '{"a":"x"}' ) ) ) );
        $this->assertTrue( self::may( self::json( array( 'query' => '{ node(id: 2) { id } }', 'extensions' => 'not json' ) ) ) );
    }

    public function testPersistedQueriesAreReadFromTheStore()
    {
        $query = 'query Articles { node(id: 2) { id } }';
        $mutation = 'mutation Delete { deleteContent(id: 1) { id } }';
        $qHash = hash( 'sha256', $query );
        $mHash = hash( 'sha256', $mutation );
        $store = self::store( array( $qHash => $query, $mHash => $mutation, 'articles' => $query, 'delete' => $mutation ) );
        $apq = static function ( $hash ) {
            return array( 'persistedQuery' => array( 'version' => 1, 'sha256Hash' => $hash ) );
        };

        // Apollo's automatic persisted queries: the hash alone
        $this->assertTrue( self::may( self::json( array( 'extensions' => $apq( $qHash ) ) ), array(), array(), $store ) );
        $this->assertTrue( self::may( self::json( array( 'extensions' => json_encode( $apq( strtoupper( $qHash ) ) ) ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'extensions' => $apq( $mHash ) ) ), array(), array(), $store ) );
        // a hash the store does not know (the server answers PersistedQueryNotFound): the primary
        $this->assertFalse( self::may( self::json( array( 'extensions' => $apq( str_repeat( 'a', 64 ) ) ) ), array(), array(), $store ) );
        // the text with its hash: the text; a text that is not the text of its hash: the primary
        $this->assertTrue( self::may( self::json( array( 'query' => $query, 'extensions' => $apq( $qHash ) ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'query' => $query, 'extensions' => $apq( $mHash ) ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'query' => $mutation, 'extensions' => $apq( $mHash ) ) ), array(), array(), $store ) );

        // a named query: an id runs the stored query, whatever text comes with it
        $this->assertTrue( self::may( self::json( array( 'id' => 'articles' ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'id' => 'delete' ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'id' => 'delete', 'query' => $query ) ), array(), array(), $store ) );
        $this->assertTrue( self::may( self::json( array( 'id' => 'articles', 'query' => $mutation ) ), array(), array(), $store ) );
        $this->assertFalse( self::may( self::json( array( 'id' => 'unknown' ) ), array(), array(), $store ) );

        // a store that fails: the primary
        $broken = static function ( $id ) {
            throw new RuntimeException( 'store unavailable' );
        };
        $this->assertFalse( self::may( self::json( array( 'id' => 'articles' ) ), array(), array(), $broken ) );
    }

    public function testSessionsAndCredentialsReadThePrimary()
    {
        $body = self::json( array( 'query' => '{ node(id: 2) { id } }' ) );
        $this->assertTrue( self::may( $body, array(), array( 'cookie_consent' => '1' ) ) );
        $this->assertFalse( self::may( $body, array(), array( 'is_logged_in' => 'true' ) ) );
        $this->assertFalse( self::may( $body, array(), array( 'eZSESSID' => 'abc' ) ) );
        $this->assertFalse( self::may( $body, array(), array( 'eZSESSID' . md5( 'site' ) => 'abc' ) ) );
        $this->assertFalse( self::may( $body, array(), array( 'PHPSESSID' => 'abc' ) ) );
        $this->assertFalse( self::may( $body, array( 'HTTP_AUTHORIZATION' => 'Bearer x' ) ) );
        $this->assertFalse( self::may( $body, array( 'REDIRECT_HTTP_AUTHORIZATION' => 'Bearer x' ) ) );
        $this->assertFalse( self::may( $body, array( 'HTTP_X_API_KEY' => 'k' ) ) );
        $this->assertFalse( self::may( $body, array( 'PHP_AUTH_USER' => 'admin' ) ) );
        $this->assertTrue( self::may( $body, array( 'HTTP_AUTHORIZATION' => '' ) ) );
    }

    public function testOnlyTheEndPointItself()
    {
        $body = self::json( array( 'query' => '{ node(id: 2) { id } }' ) );
        $this->assertTrue( self::may( $body, array( 'REQUEST_URI' => '/api/graphql/' ) ) );
        $this->assertTrue( self::may( $body, array( 'REQUEST_URI' => '/site/api/graphql?x=1' ) ) );
        $this->assertFalse( self::may( $body, array( 'REQUEST_URI' => '/api/graphql/subscribe' ) ) );
        $this->assertFalse( self::may( $body, array( 'REQUEST_URI' => '/graphql/query' ) ) );
        $this->assertFalse( self::may( $body, array( 'REQUEST_URI' => '/content/edit/1' ) ) );
        $this->assertFalse( self::may( $body, array( 'REQUEST_URI' => '' ) ) );
        $this->assertFalse( self::may( $body, array( 'REQUEST_METHOD' => 'PUT' ) ) );
    }

    public function testTheDatabaseRuleForEveryMethod()
    {
        $body = self::json( array( 'query' => '{ node(id: 2) { id } }' ) );
        $post = self::server();
        $this->assertTrue( eZDBInterface::requestMayReadReplica( $post, array(), true, $body ) );
        $this->assertTrue( eZPostgreSQLDB::requestMayReadReplica( $post, array(), true, $body ) );
        $this->assertFalse( eZDBInterface::requestMayReadReplica( $post, array(), false, $body ) );
        $this->assertFalse( eZDBInterface::requestMayReadReplica( $post, array( 'is_logged_in' => 'true' ), true, $body ) );
        $this->assertFalse( eZDBInterface::requestMayReadReplica( $post, array(), true, self::json( array( 'query' => 'mutation { deleteContent(id: 1) { id } }' ) ) ) );
        $this->assertFalse( eZDBInterface::requestMayReadReplica( array( 'REQUEST_URI' => '/content/action' ) + $post, array(), true, $body ) );
        // GET and HEAD as before
        $this->assertTrue( eZDBInterface::requestMayReadReplica( array( 'REQUEST_METHOD' => 'GET' ), array(), true ) );
        $this->assertTrue( eZDBInterface::requestMayReadReplica( array( 'REQUEST_METHOD' => 'HEAD' ), array(), true ) );
        $this->assertFalse( eZDBInterface::requestMayReadReplica( array( 'REQUEST_METHOD' => 'PATCH' ), array(), true, $body ) );
    }
}

?>
