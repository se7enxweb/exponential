<?php
/**
 * The account forms of the GraphQL API (graphql.ini SchemaExtensionList[]; doc/eng-us/features/6.0/graphql.md,
 * "Account forms"): what a design needs to draw the user pages exactly as the PHP design does, for a design that
 * draws them from the API (react_media):
 *
 *   accountForms: AccountForms        null on every end point but the session one (<siteaccess>/graphql/query)
 *     login: AccountLoginForm!        the sign-in form (user/login) as a visitor first sees it
 *       passkeyOptions                a NEW passkey challenge, issued into the session of the request (it starts one)
 *       rememberMe, canRegister, socialLogin
 *     profile: AccountProfile         the profile (user/edit) of the signed-in user; null for an anonymous one
 *       id, login, email, name, formToken, formTokenField, menu (the header's user menu), links (the account links)
 *
 * Only the session end point answers: what it gives belongs to the session of the request (a challenge, a form token,
 * the e-mail address), so it is never part of an answer for a token, an API key, a public key or the anonymous
 * /api/graphql, and the session end point answers with Cache-Control: private, no-store. The forms themselves still
 * post to the PHP views (user/login, user/edit), which check everything as before; a second sign-in step
 * (two-factor) stays on its PHP page.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;

class expGraphQLAccountFormsExtension implements expGraphQLSchemaExtension
{
    /** @var expGraphQLAccountFormsSource */
    protected $source;

    /**
     * @param expGraphQLAccountFormsSource|null $source null: the installation
     */
    public function __construct( $source = null )
    {
        $this->source = $source instanceof expGraphQLAccountFormsSource ? $source : new expGraphQLAccountFormsSource();
    }

    public function isAvailable()
    {
        return true;
    }

    public function name()
    {
        return 'accountforms/1';
    }

    public function datatypes()
    {
        return array();
    }

    public function fieldMapping( array $attribute, expGraphQLTypes $types )
    {
        return null;
    }

    public function locationFields( expGraphQLTypes $types )
    {
        return array();
    }

    public function queryFields( expGraphQLTypes $types )
    {
        return array(
            'accountForms' => array(
                'type' => $this->formsType( $types ),
                'description' => 'What the user pages (sign-in, profile) show, for the session of the request. Only on the session end point (<siteaccess>/graphql/query): null on every other one.',
                'resolve' => function ( $root, $args, expGraphQLContext $ctx ) {
                    return $ctx->sessionEndpoint ? array() : null;
                },
            ),
        );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function formsType( expGraphQLTypes $types )
    {
        $login = $this->loginType( $types );
        $profile = $this->profileType( $types );
        $register = $this->registerType( $types );
        $source = $this->source;
        return $types->register( 'AccountForms', function () use ( $login, $profile, $register, $source ) {
            return new ObjectType( array(
                'name' => 'AccountForms',
                'description' => 'The user pages of the session of the request.',
                'fields' => array(
                    'login' => array( 'type' => Type::nonNull( $login ), 'description' => 'The sign-in form (user/login).',
                                      'resolve' => function () { return array(); } ),
                    'profile' => array( 'type' => $profile, 'description' => 'The profile page (user/edit) of the signed-in user; null for an anonymous one.',
                                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) {
                                            return $ctx->user instanceof eZUser && !$ctx->user->isAnonymous() ? array() : null;
                                        } ),
                    'register' => array( 'type' => $register,
                        'description' => 'The registration form (user/register) of this session: the draft account the view keeps in the session, made now when there is none. Null when the view would not draw the form (no session cookie yet, a registration being sent).',
                        'resolve' => function () use ( $source ) { return $source->registerForm(); } ),
                ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function loginType( expGraphQLTypes $types )
    {
        $source = $this->source;
        return $types->register( 'AccountLoginForm', function () use ( $source ) {
            return new ObjectType( array(
                'name' => 'AccountLoginForm',
                'description' => 'The sign-in form as a visitor first sees it.',
                'fields' => array(
                    'passkeyOptions' => array( 'type' => Type::string(),
                        'description' => 'The options of the browser\'s passkey dialog (JSON, the value of data-exp-passkey-options): a new challenge issued into the session of the request each time; null when the form offers no passkeys.',
                        'resolve' => function () use ( $source ) { return $source->passkeyLoginOptions(); } ),
                    'rememberMe' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'The form offers "Remember me" ([Session] RememberMeTimeout).',
                        'resolve' => function () use ( $source ) { return $source->rememberMe(); } ),
                    'canRegister' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'The visitor may register (user/register): the form shows "Sign Up".',
                        'resolve' => function () use ( $source ) { return $source->canOpen( 'user/register' ); } ),
                    'socialLogin' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'Signing in through a social login is offered (user2fa/oauth).',
                        'resolve' => function () use ( $source ) { return $source->moduleAllowed( 'user2fa/oauth' ); } ),
                ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function profileType( expGraphQLTypes $types )
    {
        $source = $this->source;
        $links = $this->linksType( $types );
        $menu = $this->menuType( $types );
        return $types->register( 'AccountProfile', function () use ( $source, $links, $menu ) {
            $fact = function ( $key ) use ( $source ) {
                return function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $key ) {
                    $account = $source->account( $ctx->user );
                    return $account[$key];
                };
            };
            return new ObjectType( array(
                'name' => 'AccountProfile',
                'description' => 'The account of the signed-in user, as the profile page shows it.',
                'fields' => array(
                    'id' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The content object id of the user.', 'resolve' => $fact( 'id' ) ),
                    'login' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $fact( 'login' ) ),
                    'email' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $fact( 'email' ) ),
                    'name' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $fact( 'name' ) ),
                    'formToken' => array( 'type' => Type::string(),
                        'description' => 'The form token of this session (the value ezformtoken writes into the forms of the page); null when it writes none.',
                        'resolve' => function () use ( $source ) { return $source->formToken(); } ),
                    'formTokenField' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'The name of the form token\'s field (ezxform_token).',
                        'resolve' => function () use ( $source ) { return $source->formTokenField(); } ),
                    'redirectIfDiscarded' => array( 'type' => Type::string(),
                        'description' => 'The page the profile\'s Cancel returns to (the form\'s RedirectIfDiscarded: the page viewed before, as the session knows it); null for none.',
                        'resolve' => function () use ( $source ) { return $source->redirectIfDiscarded(); } ),
                    'menu' => array( 'type' => Type::nonNull( $menu ), 'description' => 'The entries of the header\'s user menu for the signed-in user.',
                                     'resolve' => function () { return array(); } ),
                    'links' => array( 'type' => Type::nonNull( $links ), 'description' => 'The account pages the profile links to, as the user may open them.',
                        'resolve' => function () { return array(); } ),
                ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function registerType( expGraphQLTypes $types )
    {
        $source = $this->source;
        $attribute = $types->register( 'AccountFormAttribute', function () {
            $value = function ( $key ) { return function ( array $a ) use ( $key ) { return $a[$key]; }; };
            return new ObjectType( array(
                'name' => 'AccountFormAttribute',
                'description' => 'A field of the draft account: what its edit template names its inputs after.',
                'fields' => array(
                    'id' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The content object attribute id (ContentObjectAttribute_..._<id>).', 'resolve' => $value( 'id' ) ),
                    'classAttributeId' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => $value( 'classAttributeId' ) ),
                    'identifier' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'identifier' ) ),
                    'name' => array( 'type' => Type::nonNull( Type::string() ), 'description' => 'The class attribute\'s name.', 'resolve' => $value( 'name' ) ),
                    'dataType' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'dataType' ) ),
                    'classIdentifier' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'classIdentifier' ) ),
                ),
            ) );
        } );
        $category = $types->register( 'AccountMailCategory', function () {
            $value = function ( $key ) { return function ( array $c ) use ( $key ) { return $c[$key]; }; };
            return new ObjectType( array(
                'name' => 'AccountMailCategory',
                'description' => 'An optional e-mail category the registration form offers, unticked.',
                'fields' => array(
                    'identifier' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'identifier' ) ),
                    'name' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'name' ) ),
                    'description' => array( 'type' => Type::nonNull( Type::string() ), 'resolve' => $value( 'description' ) ),
                    'doubleOptIn' => array( 'type' => Type::nonNull( Type::boolean() ), 'resolve' => $value( 'doubleOptIn' ) ),
                ),
            ) );
        } );
        return $types->register( 'AccountRegisterForm', function () use ( $source, $attribute, $category ) {
            return new ObjectType( array(
                'name' => 'AccountRegisterForm',
                'description' => 'The registration form of this session as the view draws it on a first visit.',
                'fields' => array(
                    'attributes' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $attribute ) ) ),
                        'resolve' => function ( array $form ) { return $form['attributes']; } ),
                    'errorMessage' => array( 'type' => Type::string(), 'description' => 'The view\'s error (no DefaultUserPlacement node): the form cannot be sent.',
                        'resolve' => function ( array $form ) { return $form['errorMessage']; } ),
                    'mailCategories' => array( 'type' => Type::nonNull( Type::listOf( Type::nonNull( $category ) ) ),
                        'resolve' => function () use ( $source ) { return $source->signupCategories(); } ),
                    'requireConfirmEmail' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => '[UserSettings] RequireConfirmEmail.',
                        'resolve' => function () use ( $source ) { return $source->requireConfirmEmail(); } ),
                    'socialLogin' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'Registering through a social login is offered (user2fa/oauth).',
                        'resolve' => function () use ( $source ) { return $source->moduleAllowed( 'user2fa/oauth' ); } ),
                ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function menuType( expGraphQLTypes $types )
    {
        $source = $this->source;
        $open = function ( $uri, $what ) use ( $source ) {
            return array( 'type' => Type::nonNull( Type::boolean() ), 'description' => "$what: the user may open $uri.",
                          'resolve' => function () use ( $source, $uri ) { return $source->canOpen( $uri ); } );
        };
        return $types->register( 'AccountMenu', function () use ( $source, $open ) {
            return new ObjectType( array(
                'name' => 'AccountMenu',
                'description' => 'The header\'s user menu of a signed-in user (pagelayout/header/user_menu.tpl of a design).',
                'fields' => array(
                    'profile' => $open( 'user/edit', 'My profile' ),
                    'edit' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'Edit profile: the user may edit their own account object.',
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) { return $source->canEditOwnAccount( $ctx->user ); } ),
                    'password' => $open( 'user/password', 'Change password' ),
                    'basket' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'Cart: menu.ini [HeaderUserMenu] ShowBasket and the right to open shop/basket.',
                        'resolve' => function () use ( $source ) { return $source->headerBasket(); } ),
                    'adminSiteAccess' => array( 'type' => Type::string(),
                        'description' => 'Administration: the first siteaccess of menu.ini [HeaderUserMenu] AdminSiteAccessList the user may sign in to; null for none.',
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) { return $source->adminSiteAccess( $ctx->user ); } ),
                ),
            ) );
        } );
    }

    /**
     * @param expGraphQLTypes $types
     * @return ObjectType
     */
    protected function linksType( expGraphQLTypes $types )
    {
        $source = $this->source;
        $access = function ( $module, $function ) use ( $source ) {
            return array( 'type' => Type::nonNull( Type::boolean() ), 'description' => "The policy $module/$function.",
                          'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source, $module, $function ) {
                              return $source->hasAccessTo( $ctx->user, $module, $function );
                          } );
        };
        $module = function ( $uri ) use ( $source ) {
            return array( 'type' => Type::nonNull( Type::boolean() ), 'description' => "The page $uri is there and the user may open it.",
                          'resolve' => function () use ( $source, $uri ) { return $source->moduleAllowed( $uri ); } );
        };
        return $types->register( 'AccountLinks', function () use ( $source, $access, $module ) {
            return new ObjectType( array(
                'name' => 'AccountLinks',
                'description' => 'The account pages a profile links to.',
                'fields' => array(
                    'apiKeysCanCreate' => array( 'type' => Type::nonNull( Type::boolean() ), 'resolve' => function () use ( $source ) { $k = $source->apiKeys(); return $k['canCreate']; } ),
                    'apiKeysTotal' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => function () use ( $source ) { $k = $source->apiKeys(); return $k['total']; } ),
                    'apiKeysActive' => array( 'type' => Type::nonNull( Type::int() ), 'resolve' => function () use ( $source ) { $k = $source->apiKeys(); return $k['active']; } ),
                    'twoFactorSetup' => $module( 'user2fa/setup' ),
                    'twoFactorPresent' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'The account has a two-step sign-in field.',
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) { return $source->twoFactor( $ctx->user ) !== null; } ),
                    'twoFactorActive' => array( 'type' => Type::nonNull( Type::boolean() ),
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) { $t = $source->twoFactor( $ctx->user ); return $t !== null && $t['active']; } ),
                    'twoFactorMethod' => array( 'type' => Type::string(), 'description' => 'totp or email, while it is on.',
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) { $t = $source->twoFactor( $ctx->user ); return $t !== null && $t['active'] ? $t['method'] : null; } ),
                    'passkeys' => $module( 'user/passkeys' ),
                    'sessions' => array( 'type' => Type::nonNull( Type::boolean() ), 'description' => 'The devices page (user/sessions): [UserSessionSettings] Tracking.',
                        'resolve' => function () use ( $source ) { return $source->sessionsTracking(); } ),
                    'security' => $module( 'user/security' ),
                    'bookmarks' => $access( 'content', 'bookmark' ),
                    'drafts' => $access( 'content', 'edit' ),
                    'orders' => $access( 'shop', 'administrate' ),
                    'pendingList' => $access( 'content', 'pendinglist' ),
                    'notifications' => $access( 'notification', 'use' ),
                    'shop' => $access( 'shop', 'buy' ),
                    'basketCount' => array( 'type' => Type::nonNull( Type::int() ), 'description' => 'The items in the basket (0 without shop/buy).',
                        'resolve' => function ( $root, $args, expGraphQLContext $ctx ) use ( $source ) {
                            return $source->hasAccessTo( $ctx->user, 'shop', 'buy' ) ? $source->basketCount() : 0;
                        } ),
                ),
            ) );
        } );
    }
}

?>
