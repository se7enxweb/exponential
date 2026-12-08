<?php
/**
 * The account forms of the GraphQL API (doc/eng-us/features/6.0/graphql.md, "Account forms"): the sign-in form and
 * the profile of the session of the request, answered on the session end point only; the profile and its form token
 * for a signed-in user only. No database, no session: a source of fixed answers.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package tests
 * @group kernel
 */

require_once __DIR__ . '/expGraphQLSchemaTest.php';

class expGraphQLTestAccountFormsSource extends expGraphQLAccountFormsSource
{
    /** @var int how often a passkey challenge was issued */
    public $challenges = 0;

    /** @var string[] the policies the user has, module/function */
    public $policies = array( 'content/edit', 'shop/buy' );

    public function passkeyLoginOptions()
    {
        $this->challenges++;
        return '{"challenge":"c' . $this->challenges . '","rpId":"example.com"}';
    }
    public function rememberMe() { return true; }
    public function canOpen( $uri ) { return $uri === 'user/register'; }
    public function moduleAllowed( $uri ) { return $uri === 'user/passkeys'; }
    public function hasAccessTo( eZUser $user, $module, $function ) { return in_array( "$module/$function", $this->policies, true ); }
    public function sessionsTracking() { return true; }
    public function formToken() { return 'token-of-the-session'; }
    public function formTokenField() { return 'ezxform_token'; }
    public function account( eZUser $user ) { return array( 'id' => (int)$user->id(), 'login' => 'jane', 'email' => 'jane@example.com', 'name' => 'Jane Doe' ); }
    public function apiKeys() { return array( 'canCreate' => true, 'total' => 2, 'active' => 1 ); }
    public function twoFactor( eZUser $user ) { return array( 'active' => true, 'method' => 'totp' ); }
    public function basketCount() { return 3; }
    public function canEditOwnAccount( eZUser $user ) { return true; }
    public function headerBasket() { return true; }
    public function adminSiteAccess( eZUser $user ) { return 'admin'; }
    public function redirectIfDiscarded() { return '/fitness'; }
}

#[\PHPUnit\Framework\Attributes\Group('kernel')]
class expGraphQLAccountFormsExtensionTest extends PHPUnit\Framework\TestCase
{
    const QUERY = '{ accountForms { login { passkeyOptions rememberMe canRegister socialLogin }
        profile { id login email name formToken formTokenField redirectIfDiscarded menu { profile edit password basket adminSiteAccess } links { apiKeysCanCreate apiKeysTotal apiKeysActive twoFactorSetup twoFactorPresent
        twoFactorActive twoFactorMethod passkeys sessions security bookmarks drafts orders pendingList notifications shop basketCount } } } }';

    public static function setUpBeforeClass(): void
    {
        if ( !expGraphQL::loadLibrary() )
        {
            if ( getenv( 'CI' ) )
                self::fail( 'webonyx/graphql-php is not installed (composer.json requires it)' );
            self::markTestSkipped( 'webonyx/graphql-php is not installed; set GRAPHQL_LIBRARY_PATH' );
        }
    }

    /**
     * @param string $query
     * @param expGraphQLTestAccountFormsSource $source
     * @param eZUser $user
     * @param string $authMode
     * @param bool $sessionEndpoint
     * @return array
     */
    protected static function query( $query, expGraphQLTestAccountFormsSource $source, eZUser $user, $authMode, $sessionEndpoint )
    {
        $catalogue = expGraphQLClassCatalogue::filtered( array(), array() );
        $builder = new expGraphQLSchemaBuilder( $catalogue, new expGraphQLNaming( 'identifier' ), array( new expGraphQLAccountFormsExtension( $source ) ) );
        $context = new expGraphQLContext( $user, $authMode, new expGraphQLTestRepository( $catalogue, array() ) );
        $context->sessionEndpoint = $sessionEndpoint;
        return ( new expGraphQLServer( $builder ) )->execute( $query, null, null, $context );
    }

    protected static function signedIn()
    {
        return new eZUser( array( 'contentobject_id' => 42, 'login' => 'jane' ) );
    }

    protected static function anonymous()
    {
        return new eZUser( array( 'contentobject_id' => (int)eZINI::instance()->variable( 'UserSettings', 'AnonymousUserID' ), 'login' => 'anonymous' ) );
    }

    public function testTheSessionEndPointAnswersTheSignedInUsersProfileAndToken()
    {
        $source = new expGraphQLTestAccountFormsSource();
        $answer = self::query( self::QUERY, $source, self::signedIn(), expGraphQLContext::AUTH_SESSION, true );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $forms = $answer['data']['accountForms'];
        $this->assertSame( array( 'passkeyOptions' => '{"challenge":"c1","rpId":"example.com"}', 'rememberMe' => true, 'canRegister' => true,
                                  'socialLogin' => false ), $forms['login'] );
        $this->assertSame( array( 'id' => 42, 'login' => 'jane', 'email' => 'jane@example.com', 'name' => 'Jane Doe',
                                  'formToken' => 'token-of-the-session', 'formTokenField' => 'ezxform_token', 'redirectIfDiscarded' => '/fitness' ),
                           array_diff_key( $forms['profile'], array( 'links' => 1, 'menu' => 1 ) ) );
        $this->assertSame( array( 'profile' => false, 'edit' => true, 'password' => false, 'basket' => true, 'adminSiteAccess' => 'admin' ), $forms['profile']['menu'] );
        $this->assertSame( array( 'apiKeysCanCreate' => true, 'apiKeysTotal' => 2, 'apiKeysActive' => 1, 'twoFactorSetup' => false,
                                  'twoFactorPresent' => true, 'twoFactorActive' => true, 'twoFactorMethod' => 'totp', 'passkeys' => true,
                                  'sessions' => true, 'security' => false, 'bookmarks' => false, 'drafts' => true, 'orders' => false,
                                  'pendingList' => false, 'notifications' => false, 'shop' => true, 'basketCount' => 3 ), $forms['profile']['links'] );
    }

    public function testEveryRequestForTheSignInFormGetsANewChallenge()
    {
        $source = new expGraphQLTestAccountFormsSource();
        $first = self::query( '{ accountForms { login { passkeyOptions } } }', $source, self::anonymous(), expGraphQLContext::AUTH_SESSION, true );
        $second = self::query( '{ accountForms { login { passkeyOptions } } }', $source, self::anonymous(), expGraphQLContext::AUTH_SESSION, true );
        $this->assertNotSame( $first['data']['accountForms']['login']['passkeyOptions'], $second['data']['accountForms']['login']['passkeyOptions'] );
        $this->assertSame( 2, $source->challenges );
    }

    public function testAnAnonymousSessionGetsTheSignInFormButNoProfileOrToken()
    {
        $source = new expGraphQLTestAccountFormsSource();
        $answer = self::query( self::QUERY, $source, self::anonymous(), expGraphQLContext::AUTH_SESSION, true );
        $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
        $this->assertNull( $answer['data']['accountForms']['profile'] );
        $this->assertTrue( $answer['data']['accountForms']['login']['canRegister'] );
    }

    public function testNoOtherEndPointAnswersAccountFormsNorIssuesAChallenge()
    {
        foreach ( array( expGraphQLContext::AUTH_TOKEN, expGraphQLContext::AUTH_API_KEY, expGraphQLContext::AUTH_ANONYMOUS ) as $mode )
        {
            $source = new expGraphQLTestAccountFormsSource();
            $answer = self::query( self::QUERY, $source, $mode === expGraphQLContext::AUTH_ANONYMOUS ? self::anonymous() : self::signedIn(), $mode, false );
            $this->assertArrayNotHasKey( 'errors', $answer, json_encode( $answer ) );
            $this->assertNull( $answer['data']['accountForms'], $mode );
            $this->assertSame( 0, $source->challenges, $mode );
        }
    }

    public function testTheTypesAreReservedNames()
    {
        foreach ( array( 'AccountForms', 'AccountLoginForm', 'AccountProfile', 'AccountMenu', 'AccountLinks' ) as $type )
            $this->assertContains( $type, expGraphQLNaming::RESERVED_TYPES );
    }
}

?>
