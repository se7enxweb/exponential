<?php
/**
 * The owner of the public read keys (exp:graphql:public-key, expGraphQLPublicKey) on SQLite: a database file of its own
 * with the kernel schema and the clean data. The role, the group and the user are made once and reused, the key is
 * made with the code of exp:graphql:keys, found again and revoked; what cannot be used is refused. The mirroring of the
 * anonymous user's content/read is tested without a database too. No installation needed.
 *
 *     php vendor/bin/phpunit --filter expGraphQLPublicKeySqliteTest
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

use Exponential\Command\Kernel\Expgraphqlkeys;
use PHPUnit\Framework\TestCase;

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLPublicKeySqliteTest extends TestCase
{
    /** The anonymous user and the administrator of the clean data. */
    const ANONYMOUS = 10;
    const ADMIN = 14;

    /** @var eZSQLite3DB|null */
    private $db;

    /** @var string|null */
    private $dir;

    /** @var array|null */
    private $saved;

    protected function setUp(): void
    {
        if ( !class_exists( 'SQLite3' ) )
            $this->markTestSkipped( 'The SQLite3 extension is not loaded' );
        $root = dirname( __DIR__, 5 );
        $this->dir = $root . '/var/tmp/graphql-public-key-' . getmypid() . '-' . bin2hex( random_bytes( 3 ) );
        mkdir( $this->dir, 0775, true );
        $handler = set_exception_handler( null );
        restore_exception_handler();
        // nothing here may ask the installation's database: a run without one (the DB-less suite) has none
        $this->saved = array( 'db' => array_key_exists( 'eZDBGlobalInstance', $GLOBALS ) ? array( $GLOBALS['eZDBGlobalInstance'] ) : null, 'handler' => $handler );
        $this->db = new eZSQLite3DB( array( 'server' => '', 'port' => false, 'user' => '', 'password' => '', 'database' => $this->dir . '/kernel.sqlite',
                                            'use_slave_server' => false, 'slave_server' => '', 'slave_port' => false, 'slave_user' => '',
                                            'slave_password' => '', 'slave_database' => '', 'socket' => false, 'charset' => 'utf-8',
                                            'is_internal_charset' => false, 'builtin_encoding' => false, 'connect_retries' => 1,
                                            'use_persistent_connection' => false, 'show_errors' => false ) );
        // publishing reads the siteaccess, which a test run has none of
        $this->saved['access'] = array_key_exists( 'eZCurrentAccess', $GLOBALS ) ? array( $GLOBALS['eZCurrentAccess'] ) : null;
        if ( $this->saved['access'] === null )
            $GLOBALS['eZCurrentAccess'] = array( 'name' => 'test', 'type' => 1 );
        // the kernel's operations (content/publish) are read from the kernel's modules
        $this->saved['modules'] = eZModule::globalPathList();
        eZModule::setGlobalPathList( array( 'kernel' ) );
        $GLOBALS['eZDBGlobalInstance'] = $this->db;
        $messages = array();
        $this->assertTrue( expKernelTableSchema::install( array(), $this->db, $root . '/share/db_schema.dba', $messages ), 'the kernel schema' );
        $this->assertNotFalse( $this->db->insertFile( $root . '/kernel/sql/sqlite', 'cleandata.sql', false ), 'kernel/sql/sqlite/cleandata.sql loads' );
        eZContentLanguage::expireCache( false );
        eZContentObject::clearCache();
        eZRole::expireCache();
        $this->signIn( self::ADMIN );
    }

    protected function tearDown(): void
    {
        // what the test published is noted for the end of the process, when its database is gone: the kernel would open
        // the default connection of settings/site.ini to complete the notes
        expGraphQLEventListener::reset();
        if ( $this->saved !== null )
        {
            if ( $this->saved['access'] === null )
                unset( $GLOBALS['eZCurrentAccess'] );
            eZModule::setGlobalPathList( $this->saved['modules'] );
            if ( $this->saved['db'] === null )
                unset( $GLOBALS['eZDBGlobalInstance'] );
            else
                $GLOBALS['eZDBGlobalInstance'] = $this->saved['db'][0];
            for ( $i = 0; $i < 5; $i++ )
            {
                $now = set_exception_handler( null );
                restore_exception_handler();
                if ( $now === $this->saved['handler'] )
                    break;
                restore_exception_handler();
            }
        }
        eZContentObject::clearCache();
        eZContentLanguage::expireCache( false );
        eZRole::expireCache();
        if ( $this->db )
            $this->db->close();
        if ( $this->dir !== null && is_dir( $this->dir ) )
        {
            foreach ( array_diff( (array)scandir( $this->dir ), array( '.', '..' ) ) as $file )
                @unlink( $this->dir . '/' . $file );
            @rmdir( $this->dir );
        }
        parent::tearDown();
    }

    private function signIn( $userID )
    {
        $user = eZUser::fetch( (int)$userID );
        $this->assertInstanceOf( 'eZUser', $user );
        eZUser::setCurrentlyLoggedInUser( $user, (int)$userID, eZUser::NO_SESSION_REGENERATE );
    }

    /** @return array[] what the anonymous user of the clean data reads, for the siteaccess site */
    private function readPolicies()
    {
        return expGraphQLPublicKey::readPolicies( array( 'site' ), function () { return self::ANONYMOUS; } );
    }

    private function rowCount( $sql )
    {
        $rows = $this->db->arrayQuery( $sql );
        return (int)$rows[0]['n'];
    }

    // ---- without a database ----

    public function testTheReadPoliciesMirrorTheAnonymousAccess()
    {
        $this->assertSame( array( array() ), expGraphQLPublicKey::readPoliciesOf( array( 'accessWord' => 'yes' ) ), 'unlimited: one policy without limitation' );
        $this->assertSame( array( array( 'Section' => array( '1', '6' ) ), array( 'Subtree' => array( '/1/2/' ) ) ),
                           expGraphQLPublicKey::readPoliciesOf( array( 'accessWord' => 'limited', 'policies' => array(
                               'p_2' => array( 'Subtree' => array( '/1/2/' ) ), 'p_1' => array( 'Section' => array( 6, 1, '6' ) ) ) ) ),
                           'one set per policy, values as text, sorted' );
        $this->assertSame( array( array( 'Section' => array( '1' ) ), array( 'Subtree' => array( '/1/43/' ) ) ),
                           expGraphQLPublicKey::readPoliciesOf( array( 'accessWord' => 'limited', 'policies' => array(
                               'p_1_7' => array( 'Section' => array( '1', '3' ), 'User_Section' => array( '1', '6' ) ),
                               'p_1_8' => array( 'User_Subtree' => array( '/1/43/' ) ),
                               'p_1_9' => array( 'Section' => array( '3' ), 'User_Section' => array( '6' ) ) ) ) ),
                           'an assignment limitation becomes the policy limitation; sections of both are intersected, none in common reads nothing' );

        foreach ( array( array( 'accessWord' => 'no' ), array( 'accessWord' => 'limited', 'policies' => array() ),
                         array( 'accessWord' => 'limited', 'policies' => array( 'p_1' => array( 'Section' => array( '3' ), 'User_Section' => array( '6' ) ) ) ),
                         array( 'accessWord' => 'limited', 'policies' => array( 'p_1' => array( 'Subtree' => array( '/1/2/' ), 'User_Subtree' => array( '/1/43/' ) ) ) ) ) as $access )
        {
            try
            {
                expGraphQLPublicKey::readPoliciesOf( $access );
                $this->fail( 'refused: ' . json_encode( $access ) );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertNotSame( '', $e->getMessage() );
            }
        }

        $policies = expGraphQLPublicKey::rolePolicies( array( array( 'Section' => array( '1' ) ) ) );
        $this->assertSame( array( array( 'module' => 'apikey', 'function' => 'create', 'limitations' => array( 'Scope' => array( 'graphql:read' ) ) ),
                                  array( 'module' => 'content', 'function' => 'read', 'limitations' => array( 'Section' => array( '1' ) ) ) ), $policies );
        $this->assertSame( 'apikey/create (Scope graphql:read), content/read (Section 1)', expGraphQLPublicKey::describe( $policies ) );
    }

    // ---- on SQLite ----

    public function testTheOwnerIsMadeOnceTheKeyFoundAgainAndRevoked()
    {
        $read = $this->readPolicies();
        $anonymous = eZUser::fetch( self::ANONYMOUS )->hasAccessTo( 'content', 'read' );
        $this->assertSame( expGraphQLPublicKey::readPoliciesOf( $anonymous ), $read );

        $plan = expGraphQLPublicKey::plan( $read );
        $this->assertSame( '', $plan['problem'] );
        $this->assertSame( array(), $plan['warnings'] );
        $this->assertCount( 4, $plan['steps'] );
        foreach ( $plan['steps'] as $step )
            $this->assertStringNotContainsString( 'reuse', $step, 'a fresh installation has nothing to reuse' );
        $this->assertNull( eZRole::fetchByName( expGraphQLPublicKey::ROLE_NAME ), 'a plan writes nothing' );

        $first = expGraphQLPublicKey::ensure( $read );
        $this->assertCount( 4, $first['made'] );
        $owner = $first['user'];
        $this->assertInstanceOf( 'eZUser', $owner );
        $this->assertSame( expGraphQLPublicKey::USER_LOGIN, $owner->attribute( 'login' ) );
        $this->assertTrue( $owner->isEnabled(), 'enabled: a disabled owner ends its keys' );
        $this->assertSame( 'no', $owner->hasAccessTo( 'user', 'login' )['accessWord'], 'the owner cannot sign in' );
        $this->assertSame( array( 'graphql:read' ), expApiKey::scopesForUser( $owner ), 'graphql:read and no other scope' );
        foreach ( array( 'create', 'edit', 'remove' ) as $function )
            $this->assertSame( 'no', $owner->hasAccessTo( 'content', $function )['accessWord'], "no content/$function" );
        $this->assertSame( expGraphQLPublicKey::readPoliciesOf( $owner->hasAccessTo( 'content', 'read' ) ), $read, 'reads what the anonymous user reads' );

        $role = eZRole::fetchByName( expGraphQLPublicKey::ROLE_NAME );
        $this->assertSame( expGraphQLPublicKey::rolePolicies( $read ), expGraphQLPublicKey::policiesOfRole( $role ) );
        $group = eZContentObject::fetchByRemoteID( expGraphQLPublicKey::GROUP_REMOTE_ID );
        $groupNode = $group->mainNode();
        $this->assertSame( (int)eZINI::instance( 'content.ini' )->variable( 'NodeSettings', 'UserRootNode' ), (int)$groupNode->attribute( 'parent_node_id' ) );
        $this->assertSame( 1, (int)$groupNode->attribute( 'is_hidden' ), 'the group is hidden' );
        $this->assertSame( (int)$groupNode->attribute( 'node_id' ), (int)$owner->contentObject()->mainNode()->attribute( 'parent_node_id' ) );
        $this->assertSame( '', expGraphQLPublicKey::ownerProblem( $owner, array( 'site' ) ) );
        $this->assertNotSame( '', expGraphQLPublicKey::ownerProblem( $owner, array() ), 'a public key names a siteaccess' );

        $this->assertNull( expGraphQLPublicKey::existingKey( $owner, array( 'site' ) ) );
        $made = Expgraphqlkeys::make( $owner, expGraphQLPublicKey::DEFAULT_KEY_NAME, array( 'graphql:read' ), 0, array( 'site' ), true );
        $this->assertNotNull( $made );
        $this->assertTrue( expApiKey::looksLikeKey( $made['token'] ) );
        $key = expGraphQLPublicKey::existingKey( $owner, array( 'site' ) );
        $this->assertInstanceOf( 'expApiKey', $key );
        $this->assertSame( $made['prefix'], $key->attribute( 'key_prefix' ) );
        $this->assertTrue( $key->isPublic() );
        $this->assertSame( array( 'site' ), $key->siteAccessList() );
        $this->assertNull( expGraphQLPublicKey::existingKey( $owner, array( 'site', 'other' ) ), 'only a key of the same siteaccesses counts' );
        $listed = expGraphQLPublicKey::publicKeys();
        $this->assertCount( 1, $listed );
        $this->assertSame( array( $made['prefix'], expGraphQLPublicKey::USER_LOGIN, array( 'site' ), 'active' ),
                           array( $listed[0]['prefix'], $listed[0]['owner'], $listed[0]['siteaccesses'], $listed[0]['status'] ) );
        $this->assertStringContainsString( 'never expires', Exponential\Command\Kernel\Expgraphqlpublickey::row( $listed[0] ) );

        // a second run reuses everything and makes nothing
        $counts = array( $this->rowCount( 'SELECT COUNT(*) AS n FROM ezrole' ), $this->rowCount( 'SELECT COUNT(*) AS n FROM ezpolicy' ),
                         $this->rowCount( 'SELECT COUNT(*) AS n FROM ezuser_role' ), $this->rowCount( 'SELECT COUNT(*) AS n FROM ezcontentobject' ) );
        $plan = expGraphQLPublicKey::plan( $read );
        $this->assertSame( array(), $plan['warnings'] );
        $this->assertCount( 3, $plan['steps'] );
        foreach ( $plan['steps'] as $step )
            $this->assertStringStartsWith( 'reuse', $step );
        $second = expGraphQLPublicKey::ensure( $read );
        $this->assertSame( array(), $second['made'] );
        $this->assertSame( (int)$owner->attribute( 'contentobject_id' ), (int)$second['user']->attribute( 'contentobject_id' ) );
        $this->assertSame( $counts, array( $this->rowCount( 'SELECT COUNT(*) AS n FROM ezrole' ), $this->rowCount( 'SELECT COUNT(*) AS n FROM ezpolicy' ),
                                           $this->rowCount( 'SELECT COUNT(*) AS n FROM ezuser_role' ), $this->rowCount( 'SELECT COUNT(*) AS n FROM ezcontentobject' ) ) );
        $this->assertSame( $made['prefix'], expGraphQLPublicKey::existingKey( $second['user'], array( 'site' ) )->attribute( 'key_prefix' ) );

        $this->assertTrue( Expgraphqlkeys::revoke( $key ) );
        $this->assertFalse( Expgraphqlkeys::revoke( expApiKey::fetchByPrefix( $made['prefix'] ) ), 'revoked once' );
        $this->assertNull( expGraphQLPublicKey::existingKey( $owner, array( 'site' ) ), 'a revoked key is no reason to refuse a new one' );
        $this->assertSame( 'revoked', expGraphQLPublicKey::publicKeys()[0]['status'] );
    }

    public function testWhatCannotBeUsedIsRefused()
    {
        foreach ( array( array( array(), null ), array( array( 'site' ), 999999 ) ) as $case )
        {
            try
            {
                expGraphQLPublicKey::readPolicies( $case[0], function () use ( $case ) { return $case[1]; } );
                $this->fail( 'refused: no siteaccess, or an anonymous user that does not exist' );
            }
            catch ( InvalidArgumentException $e )
            {
                $this->assertNotSame( '', $e->getMessage() );
            }
        }
        try
        {
            // the administrator reads everything, the anonymous user does not: one role cannot mirror both
            expGraphQLPublicKey::readPolicies( array( 'site', 'admin' ), function ( $sa ) { return $sa === 'admin' ? self::ADMIN : self::ANONYMOUS; } );
            $this->fail( 'refused: siteaccesses whose anonymous users read different content' );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->assertStringContainsString( 'read different content', $e->getMessage() );
        }

        $read = $this->readPolicies();
        $made = expGraphQLPublicKey::ensure( $read );
        $owner = $made['user'];

        // a role an administrator gave more is reported, left as it is, and its owner refused for a public key
        $role = eZRole::fetchByName( expGraphQLPublicKey::ROLE_NAME );
        $role->appendPolicy( 'content', 'edit' );
        eZRole::expireCache();
        eZUser::purgeUserCacheByUserId( (int)$owner->attribute( 'contentobject_id' ) );
        $plan = expGraphQLPublicKey::plan( $read );
        $this->assertCount( 1, $plan['warnings'] );
        $this->assertSame( array(), expGraphQLPublicKey::ensure( $read )['made'] );
        $owner = eZUser::fetch( (int)$owner->attribute( 'contentobject_id' ) );
        $this->assertStringContainsString( 'content/edit', expGraphQLPublicKey::ownerProblem( $owner, array( 'site' ) ) );
        try
        {
            expApiKey::create( (int)$owner->attribute( 'contentobject_id' ), 'x', array( 'graphql:read', 'graphql:write' ), 0, self::ADMIN, array( 'site' ), true );
            $this->fail( 'a public key has graphql:read and no other scope' );
        }
        catch ( InvalidArgumentException $e )
        {
            $this->assertNotSame( '', $e->getMessage() );
        }
    }

    public function testAUserOfTheSameLoginThatIsNotOursIsNotTaken()
    {
        $class = eZContentClass::fetch( (int)eZINI::instance()->variable( 'UserSettings', 'UserClassID' ) );
        $hash = eZUser::createHash( expGraphQLPublicKey::USER_LOGIN, 'Some-password-9!', eZUser::site(), eZUser::hashType() );
        $object = eZContentFunctions::createAndPublishObject( array( 'parent_node_id' => 12, 'class_identifier' => $class->attribute( 'identifier' ),
            'attributes' => array( 'first_name' => 'Somebody', 'last_name' => 'Else',
                                   'user_account' => expGraphQLPublicKey::USER_LOGIN . '|someone@example.invalid|' . $hash . '|'
                                                     . eZUser::passwordHashTypeName( eZUser::hashType() ) . '|1' ) ) );
        $this->assertInstanceOf( 'eZContentObject', $object );
        $this->assertInstanceOf( 'eZUser', eZUser::fetchByName( expGraphQLPublicKey::USER_LOGIN ) );

        $plan = expGraphQLPublicKey::plan( $this->readPolicies() );
        $this->assertStringContainsString( 'was not made by this command', $plan['problem'] );
        $roles = $this->rowCount( 'SELECT COUNT(*) AS n FROM ezrole' );
        try
        {
            expGraphQLPublicKey::ensure( $this->readPolicies() );
            $this->fail( 'the user of someone else is not taken' );
        }
        catch ( RuntimeException $e )
        {
            $this->assertStringContainsString( expGraphQLPublicKey::USER_LOGIN, $e->getMessage() );
        }
        $this->assertSame( $roles, $this->rowCount( 'SELECT COUNT(*) AS n FROM ezrole' ), 'nothing made' );
    }
}
