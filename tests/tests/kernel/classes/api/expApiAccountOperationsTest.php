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
        $this->assertSame( array( 'account.apiKeysCreate', 'account.apiKeysList', 'account.apiKeysRevoke', 'account.avatar.delete', 'account.avatar.set',
                                  'account.email.change', 'account.gdpr.export', 'account.me', 'account.password.change', 'account.preferencesGet',
                                  'account.preferencesSet', 'account.profile.get', 'account.profile.update' ),
                           self::ids( $catalogue ), 'no deletion request while SelfDeletion is disabled (the default)' );
        $this->assertSame( 'disabled', expAccountDeletion::mode() );
        $this->assertSame( array(), expApiAccountOperations::profileFieldList(), 'no profile field is open by default' );
        $this->assertSame( 'image', expApiAccountOperations::avatarFieldName() );
        $this->assertContains( 'expApiAccountOperations', expApiOperationCatalogue::listSetting( 'ProviderList' ) );
        $this->assertNotContains( 'account', expApiOperationCatalogue::listSetting( 'EnabledSetList' ), 'off by default' );
        $this->assertSame( array(), expApiAccountOperations::preferenceList(), 'no preference is open by default' );
    }

    public function testSignedInUsersOnlyAndNeverPublic()
    {
        $catalogue = self::catalogue();
        $this->assertSame( array(), self::ids( $catalogue->visibleTo( new expApiAccountTestUser( true ), false ) ), 'not for anonymous' );
        $this->assertCount( 10, self::ids( $catalogue->visibleTo( new expApiAccountTestUser(), false ) ), 'without user/selfedit: no profile change, no picture' );
        $this->assertNotContains( 'account.profile.update', self::ids( $catalogue->visibleTo( new expApiAccountTestUser(), false ) ) );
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

    public function testReauthenticationNeverWithAKey()
    {
        $call = new expApiOperationCall( array(), new expApiAccountTestUser(), new expApiAccountTestKey(), false );
        foreach ( array( 'emailChange' => array( 'currentPassword' => 'x', 'newEmail' => 'new@example.com' ),
                         'passwordChange' => array( 'currentPassword' => 'x', 'newPassword' => 'y' ) ) as $handler => $input )
        {
            try
            {
                call_user_func( array( 'expApiAccountOperations', $handler ), $input, $call );
                $this->fail( "$handler ran with an API key" );
            }
            catch ( expApiProblem $problem )
            {
                $this->assertSame( array( 403, 'forbidden' ), array( $problem->status, $problem->problemCode ), $handler );
            }
        }
        try
        {
            expApiAccountOperations::deletionRequest( array( 'currentPassword' => 'x', 'confirmLogin' => 'editor' ), $call );
            $this->fail( 'a deletion request while SelfDeletion is disabled' );
        }
        catch ( expApiProblem $problem )
        {
            $this->assertSame( 403, $problem->status );
        }
    }

    public function testProfileFieldsAndValues()
    {
        $list = array( 'first_name', 'age', 'user_account', 'signature', 'secret' );
        $this->assertTrue( expApiAccountOperations::fieldEditable( 'user', 'first_name', 'ezstring', $list ) );
        $this->assertFalse( expApiAccountOperations::fieldEditable( 'user', 'last_name', 'ezstring', $list ), 'not in the list' );
        $this->assertFalse( expApiAccountOperations::fieldEditable( 'user', 'user_account', 'ezuser', $list ), 'the account is never a profile field' );
        $this->assertFalse( expApiAccountOperations::fieldEditable( 'user', 'signature', 'ezxmltext', $list ), 'not a text-like datatype' );
        expApiOperationCall::fieldRules( array( 'HiddenFieldList' => array( 'user/secret' ) ) );
        try
        {
            $this->assertFalse( expApiAccountOperations::fieldEditable( 'user', 'secret', 'ezstring', $list ), 'a field the API never answers is never written' );
        }
        finally
        {
            expApiOperationCall::fieldRules( null );
        }
        $this->assertSame( '', expApiAccountOperations::valueProblem( 'ezstring', 'Ada', 50 ) );
    }

    public function testTheSecondFactorIsNeverReadOrWritten()
    {
        $this->assertContains( 'sevenxauthentication2fa', expApiAccountOperations::NEVER_DATATYPES );
        $this->assertFalse( expApiAccountOperations::fieldEditable( 'user', 'two_factor', 'sevenxauthentication2fa', array( 'two_factor' ) ),
                            'not even when ProfileFieldList[] names it' );
        // rules that leave it out of HiddenDatatypeList[]: the profile still never answers it
        expApiOperationCall::fieldRules( array( 'HiddenFieldList' => array(), 'HiddenDatatypeList' => array(), 'AnonymousHiddenDatatypeList' => array() ) );
        try
        {
            $call = new expApiOperationCall( array(), new eZUser( array( 'contentobject_id' => 14 ) ), null, false );
            $field = function ( $identifier, $datatype ) {
                // a field as the profile reads it, without a database
                return new class( $identifier, $datatype ) {
                    private $values;
                    public function __construct( $identifier, $datatype )
                    {
                        $this->values = array( 'contentclass_attribute_identifier' => $identifier, 'data_type_string' => $datatype );
                    }
                    public function attribute( $name )
                    {
                        return isset( $this->values[$name] ) ? $this->values[$name] : null;
                    }
                };
            };
            $this->assertFalse( expApiAccountOperations::shownInProfile( $field( 'two_factor', 'sevenxauthentication2fa' ), 'user', $call ) );
            $this->assertFalse( expApiAccountOperations::shownInProfile( $field( 'user_account', 'ezuser' ), 'user', $call ) );
            $this->assertTrue( expApiAccountOperations::shownInProfile( $field( 'first_name', 'ezstring' ), 'user', $call ) );
        }
        finally
        {
            expApiOperationCall::fieldRules( null );
        }
    }

    public function testProfileValues()
    {
        $this->assertSame( 'at most 3 characters', expApiAccountOperations::valueProblem( 'ezstring', 'Lovelace', 3 ) );
        $this->assertSame( 'one line only', expApiAccountOperations::valueProblem( 'ezstring', "a\nb" ) );
        $this->assertSame( 'a whole number', expApiAccountOperations::valueProblem( 'ezinteger', '4x' ) );
        $this->assertSame( '0 or 1', expApiAccountOperations::valueProblem( 'ezboolean', 'yes' ) );
        $this->assertSame( 'an http or https address', expApiAccountOperations::valueProblem( 'ezurl', 'javascript:alert(1)' ) );
        $this->assertSame( 'control characters are not allowed', expApiAccountOperations::valueProblem( 'eztext', "a\x00b" ) );
        $this->assertSame( '', expApiAccountOperations::valueProblem( 'eztext', "two\nlines" ) );
    }

    public function testDeletionRequestsAreRecordsWithACoolingOffPeriod()
    {
        $this->assertSame( 'disabled', expAccountDeletion::normaliseMode( 'delete' ) );
        $this->assertSame( 'remove', expAccountDeletion::normaliseMode( 'remove' ) );
        $this->assertSame( 14, expAccountDeletion::normaliseDays( 'soon' ) );
        $this->assertSame( 365, expAccountDeletion::normaliseDays( '9999' ) );
        $record = expAccountDeletion::newRecord( 1000, 2, 'api' );
        $this->assertSame( 1000 + 2 * 86400, $record['due'] );
        $this->assertSame( $record, expAccountDeletion::decodeRecord( json_encode( $record ) ) );
        $this->assertNull( expAccountDeletion::decodeRecord( '{"requested":5,"due":1}' ), 'due before it was asked' );
        $this->assertFalse( expAccountDeletion::isDue( $record, 1000 + 86400 ) );
        $this->assertTrue( expAccountDeletion::isDue( $record, 1000 + 2 * 86400 ) );
        $shape = expApiAccountOperations::deletionShape( $record, 'remove', 2 );
        $this->assertSame( array( true, 'remove', gmdate( 'Y-m-d\TH:i:s\Z', 1000 + 2 * 86400 ) ), array( $shape['pending'], $shape['mode'], $shape['due'] ) );
        $none = expApiAccountOperations::deletionShape( null, 'deactivate', 14 );
        $this->assertSame( array( false, null ), array( $none['pending'], $none['due'] ) );
        // the only ways a due request is carried out: the kernel's own paths
        $source = file_get_contents( __DIR__ . '/../../../../../kernel/classes/user/expaccountdeletion.php' );
        $this->assertStringContainsString( 'expUserManager::delete( $user, $actorID, true )', $source );
        $this->assertStringContainsString( 'expUserDeactivation::deactivate( $id, $group )', $source );
        $this->assertStringNotContainsString( 'removeSubtrees', $source );
        $export = file_get_contents( __DIR__ . '/../../../../../kernel/classes/api/sets/expapiaccountoperations.php' );
        $this->assertStringContainsString( 'expUserBulk::export( $stream, $filters, \'json\' )', $export, 'the export is the one of exp:user:export' );
    }

    public function testTheEventsOfTheSetAreForTheirUserOnly()
    {
        foreach ( ( new expApiAccountOperations() )->eventKinds() as $kind => $definition )
            $this->assertTrue( $definition['recipient'], "$kind never goes to a webhook" );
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
