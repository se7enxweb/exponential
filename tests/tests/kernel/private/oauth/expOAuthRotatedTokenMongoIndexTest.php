<?php
/**
 * Refresh token reuse detection on MongoDB: a refresh token is used once because the hash of a rotated token is the
 * primary key of ezprest_token_rotated, and a second insert fails. MongoDB has no primary key of its own for that
 * column; the schema handler (expMongoSchema, used for a new installation and by the upgrade step
 * 6.0.15-oauth-public-clients through expKernelTableSchema::install()) must create a unique index on id. The handler is
 * run here against stand-ins of the client and the collection, which record the indexes. No MongoDB needed.
 *
 * Run: php vendor/bin/phpunit tests/tests/kernel/private/oauth/expOAuthRotatedTokenMongoIndexTest.php
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 * @group oauth
 */

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('oauth')]
class expOAuthRotatedTokenMongoIndexTest extends PHPUnit\Framework\TestCase
{
    public function testTheRotatedTokenHashIsAUniqueIndexOnMongoDB()
    {
        if ( !class_exists( 'expMongoSchema' ) )
            $this->markTestSkipped( 'the MongoDB schema handler is not there' );
        $schema = null;
        include dirname( __DIR__, 5 ) . '/share/db_schema.dba';
        $this->assertSame( array( 'type' => 'primary', 'fields' => array( 'id' ) ), $schema['ezprest_token_rotated']['indexes']['PRIMARY'] );

        $recorder = new class
        {
            public $indexes = array();
            public function selectCollection( $db, $name )
            {
                $recorder = $this;
                return new class( $recorder, $name )
                {
                    private $recorder, $name;
                    public function __construct( $recorder, $name ) { $this->recorder = $recorder; $this->name = $name; }
                    public function createIndex( array $keys, array $options = array() ) { $this->recorder->indexes[] = array( $this->name, $keys, $options ); }
                };
            }
        };
        $db = new class( $recorder )
        {
            public $DB = 'exp';
            private $client;
            public function __construct( $client ) { $this->client = $client; }
            public function getClient() { return $this->client; }
        };
        $handler = ( new ReflectionClass( 'expMongoSchema' ) )->newInstanceWithoutConstructor();
        $property = new ReflectionProperty( 'expMongoSchema', 'DBInstance' );
        $property->setValue( $handler, $db );
        $method = new ReflectionMethod( 'expMongoSchema', 'createCollectionsAndIndexes' );
        $method->invoke( $handler, array( 'ezprest_token_rotated' => $schema['ezprest_token_rotated'] ) );

        $unique = array();
        foreach ( $recorder->indexes as $index )
            if ( $index[0] === 'ezprest_token_rotated' && !empty( $index[2]['unique'] ) )
                $unique[] = $index[1];
        $this->assertContains( array( 'id' => 1 ), $unique, 'the hash must be unique, or two refreshes with one token both succeed' );
    }

    public function testADuplicateKeyOfMongoDBCountsAsReuse()
    {
        $this->assertTrue( expOAuthRefreshRotation::isDuplicateKey( new Exception( 'E11000 duplicate key error collection: exp.ezprest_token_rotated index: PRIMARY dup key' ) ) );
    }
}
