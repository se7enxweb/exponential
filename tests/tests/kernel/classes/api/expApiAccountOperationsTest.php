<?php
/**
 * The set account (doc/eng-us/headless/accounts.md): valid descriptors, signed-in users only and never public, an API
 * key never makes a key, preferences only by the allowlist, no secret in a key answer.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 */

/** A user whose sign-in state a test sets. */
class expApiAccountTestUser extends eZUser
{
    public $anonymous;

    public function __construct( $anonymous = false )
    {
        parent::__construct( array( 'contentobject_id' => $anonymous ? 10 : 14, 'login' => $anonymous ? 'anonymous' : 'editor', 'email' => 'editor@example.com' ) );
        $this->anonymous = $anonymous;
    }

    public function hasAccessTo( $module, $function = false )
    {
        return array( 'accessWord' => 'no' );
    }

    public function isAnonymous()
    {
        return $this->anonymous;
    }

    public function isRegistered()
    {
        return !$this->anonymous;
    }
}

/** A key that only answers what keyAnswer() reads. */
class expApiAccountTestKey extends expApiKey
{
    public function __construct()
    {
        parent::__construct( array( 'id' => 7, 'user_id' => 14, 'name' => 'Front end', 'key_prefix' => 'ab12cd34ef56', 'secret_hash' => 'HASH-NEVER',
                                    'salt' => 'SALT-NEVER', 'scopes' => 'graphql:read siteaccess:site', 'created' => 100, 'expires' => 0, 'last_used' => 0,
                                    'revoked' => 0 ) );
    }

    public function scopeList()
    {
        return array( 'graphql:read', 'siteaccess:site' );
    }

    public function status()
    {
        return 'active';
    }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
#[\PHPUnit\Framework\Attributes\Group('rest')]
class expApiAccountOperationsTest extends PHPUnit\Framework\TestCase
{
    protected static function catalogue()
    {
        return new expApiOperationCatalogue( array( new expApiCoreOperations(), new expApiAccountOperations() ),
                                             expApiOperationCatalogue::reservedPaths(), expApiOperationCatalogue::reservedSchemas() );
    }

    protected static function ids( expApiOperationCatalogue $catalogue )
    {
        return array_values( array_filter( array_keys( $catalogue->operations() ), function ( $id ) { return strpos( $id, 'account.' ) === 0; } ) );
    }

    public function testTheSetIsValidRegisteredAndOff()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), $catalogue->errors() );
        $this->assertSame( array( 'account.apiKeysCreate', 'account.apiKeysList', 'account.apiKeysRevoke', 'account.me', 'account.password.change', 'account.preferencesGet', 'account.preferencesSet' ),
                           self::ids( $catalogue ) );
        $this->assertContains( 'expApiAccountOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'account', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertSame( array(), expApiAccountOperations::preferenceList(), 'no preference is open by default' );
    }

    public function testSignedInUsersOnlyAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiAccountTestUser( true ), false ) ), 'not for anonymous' );
        $this->assertCount( 7, self::ids( $catalogue->visibleTo( new expApiAccountTestUser(), false ) ) );
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiAccountTestUser(), true ) ), 'never for a public request' );
    }

    public function testAnApiKeyNeverMakesAKey()
    {
        $call = new expApiOperationCall( array(), new expApiAccountTestUser(), new expApiAccountTestKey(), false );
        try
        {
            expApiAccountOperations::apiKeysCreate( array( 'name' => 'spare', 'scopes' => array( 'read' ), 'days' => 30 ), $call );
            $this->fail( 'a key made a key' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( array( 403, 'forbidden' ), array( $problem->status, $problem->problemCode ) );
        }
        $this->assertSame( 'apiKey', expApiAccountOperations::signedInWith( $call ) );
        $token = new expApiOperationCall( array(), new expApiAccountTestUser(), null, false );
        $token->bearer = true;
        $this->assertSame( 'token', expApiAccountOperations::signedInWith( $token ) );
    }

    public function testAPreferenceOutsideTheListIsRefused()
    {
        $call = new expApiOperationCall( array(), new expApiAccountTestUser(), null, false );
        try
        {
            expApiAccountOperations::preferencesSet( array( 'name' => 'admin_navigation_content', 'value' => '1' ), $call );
            $this->fail( 'a preference outside the list was set' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 400, $problem->status );
        }
    }

    public function testAKeyAnswerHasNoSecret()
    {
        $answer = expApiAccountOperations::keyAnswer( new expApiAccountTestKey() );
        $this->assertSame( array( 'graphql:read' ), $answer['scopes'] );
        $this->assertSame( array( 'site' ), $answer['siteAccesses'] );
        $this->assertNull( $answer['expires'] );
        $json = json_encode( $answer );
        $this->assertStringNotContainsString( 'HASH-NEVER', $json );
        $this->assertStringNotContainsString( 'SALT-NEVER', $json );
        $catalogue = self::catalogue();
        $operation = $catalogue->operation( 'account.apiKeysRevoke' );
        $this->assertSame( array(), expJsonSchemaValidator::validate( json_decode( json_encode( array( 'revoked' => true, 'key' => $answer ) ), true ),
                                                                       $catalogue->resolvable( $operation['output'] ) ) );
        $this->assertSame( array( array( 'read', 'edit' ), array( 'eng', 'ger' ) ),
                           expApiAccountOperations::splitScopes( array( 'read', 'siteaccess:eng', 'public', 'edit', 'siteaccess:ger' ) ) );
    }

    public function testASessionIsAnsweredWithoutItsFullAddress()
    {
        $row = array( 'host' => 'h', 'country' => 'DE', 'location' => 'Berlin', 'auth_detail' => '', 'remember' => true, 'id' => 4, 'current' => true,
                      'browser' => 'Firefox', 'browser_version' => '140', 'os' => 'Linux', 'os_version' => '', 'device' => 'desktop', 'label' => 'Firefox on Linux',
                      'user_agent' => 'Mozilla/5.0 ...', 'created' => 1796400000, 'last_active' => 1796400600, 'ip' => '203.0.113.x', 'first_ip' => '203.0.113.x',
                      'ip_full' => '203.0.113.77', 'method' => 'password', 'remember_until' => 0, 'siteaccess' => 'site', 'ended' => 0, 'end_reason' => '', 'ended_by' => 0 );
        $shape = expApiAccountOperations::sessionShape( $row );
        $this->assertSame( '203.0.113.x', $shape['ip'] );
        $this->assertStringNotContainsString( '203.0.113.77', json_encode( $shape ) );
        $this->assertArrayNotHasKey( 'user_agent', $shape );
        $this->assertSame( gmdate( 'Y-m-d\TH:i:s\Z', 1796400600 ), $shape['lastActive'] );
        $this->assertTrue( $shape['current'] );
    }
}


?>
