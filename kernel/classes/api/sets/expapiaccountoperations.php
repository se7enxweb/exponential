<?php
/**
 * The set account (doc/eng-us/headless/accounts.md): self-service of the signed-in user, on the contract.
 *
 *   GET    /api/content/v1/account/me                  accountMe                 who the request acts as
 *   GET    /api/content/v1/account/preferences         accountPreferencesGet     the preferences a site opens to the API
 *   PATCH  /api/content/v1/account/preferences         accountPreferencesSet     set one of them
 *   GET    /api/content/v1/account/api-keys            accountApiKeysList        the user's own API keys (never a secret)
 *   POST   /api/content/v1/account/api-keys            accountApiKeysCreate      a new key, its token shown once
 *   DELETE /api/content/v1/account/api-keys/{id}       accountApiKeysRevoke      revoke one of the user's keys
 *
 * Only for signed-in users, never for a public request. Two rules hold every time: an API key never makes another key
 * (a key that leaked cannot plant a spare), and a new key gets no scope the user could not give it on the page API
 * access. The second factor is never touched through the API (web form only).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiAccountOperations implements expApiOperationProvider
{
    public function set()
    {
        return 'account';
    }

    public function description()
    {
        return 'Self-service of the signed-in user: who am I, preferences the site opens, the own API keys.';
    }

    public function version()
    {
        return '1';
    }

    public function isAvailable()
    {
        return true;
    }

    public function schemas()
    {
        $string = array( 'type' => 'string' );
        $strings = array( 'type' => 'array', 'items' => $string );
        $int = array( 'type' => 'integer' );
        $nullableString = array( 'type' => array( 'string', 'null' ) );
        return array(
            'AccountGroup' => array( 'type' => 'object', 'required' => array( 'id', 'name' ), 'properties' => array( 'id' => $int, 'name' => $string ) ),
            'AccountMe' => array( 'type' => 'object', 'required' => array( 'id', 'login', 'email', 'name', 'groups', 'signedInWith' ),
                                  'properties' => array(
                                      'id' => array( 'type' => 'integer', 'description' => 'The content id of the user.' ),
                                      'login' => $string, 'email' => $string, 'name' => $string,
                                      'groups' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AccountGroup' ) ),
                                      'signedInWith' => array( 'type' => 'string', 'enum' => array( 'apiKey', 'token', 'session' ) ),
                                  ) ),
            'AccountPreference' => array( 'type' => 'object', 'required' => array( 'name', 'value' ),
                                          'properties' => array( 'name' => $string, 'value' => $nullableString ) ),
            'AccountPreferences' => array( 'type' => 'object', 'required' => array( 'items' ),
                                           'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AccountPreference' ) ) ) ),
            'AccountApiKey' => array( 'type' => 'object', 'required' => array( 'id', 'name', 'prefix', 'scopes', 'siteAccesses', 'status', 'created', 'expires', 'lastUsed' ),
                                      'properties' => array(
                                          'id' => $int, 'name' => $string,
                                          'prefix' => array( 'type' => 'string', 'description' => 'The visible start of the token (expk_ and the key id), not secret.' ),
                                          'scopes' => $strings, 'siteAccesses' => $strings,
                                          'status' => array( 'type' => 'string', 'enum' => array( 'active', 'expired', 'revoked' ) ),
                                          'created' => $string, 'expires' => $nullableString, 'lastUsed' => $nullableString,
                                      ) ),
            'AccountApiKeys' => array( 'type' => 'object', 'required' => array( 'canCreate', 'maxKeys', 'allowedScopes', 'expiryDays', 'items' ),
                                       'properties' => array(
                                           'canCreate' => array( 'type' => 'boolean' ),
                                           'maxKeys' => array( 'type' => 'integer', 'description' => 'Active keys a user may have; 0: no limit.' ),
                                           'allowedScopes' => $strings,
                                           'expiryDays' => array( 'type' => 'array', 'items' => $int, 'description' => 'The lifetimes offered (0: never expires).' ),
                                           'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AccountApiKey' ) ),
                                       ) ),
            'AccountNewApiKey' => array( 'type' => 'object', 'required' => array( 'key', 'token' ),
                                         'properties' => array( 'key' => array( '$ref' => '#/components/schemas/AccountApiKey' ),
                                                                'token' => array( 'type' => 'string', 'description' => 'The only copy of the token: store it now.' ) ) ),
            'AccountSession' => array( 'type' => 'object',
                                       'required' => array( 'id', 'current', 'label', 'browser', 'os', 'device', 'method', 'siteaccess', 'ip', 'country', 'created', 'lastActive', 'remember' ),
                                       'properties' => array( 'id' => array( 'type' => 'integer' ), 'current' => array( 'type' => 'boolean', 'description' => 'The session this request belongs to.' ),
                                                              'label' => array( 'type' => 'string' ), 'browser' => array( 'type' => 'string' ), 'os' => array( 'type' => 'string' ),
                                                              'device' => array( 'type' => 'string' ), 'method' => array( 'type' => 'string', 'description' => 'How it signed in.' ),
                                                              'siteaccess' => array( 'type' => 'string' ),
                                                              'ip' => array( 'type' => 'string', 'description' => 'The address as far as the site keeps it (shortened by default).' ),
                                                              'country' => array( 'type' => 'string' ),
                                                              'created' => array( 'type' => 'string', 'description' => 'ISO 8601.' ), 'lastActive' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                                              'remember' => array( 'type' => 'boolean', 'description' => 'Kept by Remember me.' ) ) ),
            'AccountSessions' => array( 'type' => 'object', 'required' => array( 'items' ),
                                        'properties' => array( 'items' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AccountSession' ) ) ) ),
            'AccountRevokedSessions' => array( 'type' => 'object', 'required' => array( 'revoked' ),
                                               'properties' => array( 'revoked' => array( 'type' => 'integer', 'description' => 'How many sessions were ended.' ) ) ),
            'AccountPasswordChanged' => array( 'type' => 'object', 'required' => array( 'changed' ), 'properties' => array( 'changed' => array( 'type' => 'boolean' ) ) ),
            'AccountRevokedApiKey' => array( 'type' => 'object', 'required' => array( 'revoked', 'key' ),
                                             'properties' => array( 'revoked' => array( 'type' => 'boolean', 'description' => 'false when it was revoked before.' ),
                                                                    'key' => array( '$ref' => '#/components/schemas/AccountApiKey' ) ) ),
        );
    }

    public function operations()
    {
        $empty = array( 'type' => 'object', 'properties' => array() );
        return array_merge( array(
            array( 'id' => 'account.me', 'http' => array( 'GET', '/me' ), 'summary' => 'The user the request acts as: login, e-mail, name, groups, how it signed in.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountMe' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'me' ) ),
            array( 'id' => 'account.preferencesGet', 'http' => array( 'GET', '/preferences' ), 'summary' => 'The preferences of the user that the site opens to the API.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountPreferences' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'preferencesGet' ) ),
            array( 'id' => 'account.preferencesSet', 'kind' => 'mutation', 'http' => array( 'PATCH', '/preferences' ), 'summary' => 'Set one preference the site opens to the API.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name', 'value' ), 'properties' => array(
                       'name' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_.\-]{1,100}$' ),
                       'value' => array( 'type' => 'string', 'maxLength' => 1000 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountPreference' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'preferencesSet' ) ),
            array( 'id' => 'account.apiKeysList', 'http' => array( 'GET', '/api-keys' ), 'summary' => 'The user\'s own API keys, what a new one may have.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountApiKeys' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'apiKeysList' ) ),
            array( 'id' => 'account.apiKeysCreate', 'kind' => 'mutation', 'http' => array( 'POST', '/api-keys' ),
                   'summary' => 'Make an API key for the user; its token is answered once. Not with an API key.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name', 'scopes', 'days' ), 'properties' => array(
                       'name' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 100 ),
                       'scopes' => array( 'type' => 'array', 'minItems' => 1, 'items' => array( 'type' => 'string', 'pattern' => '^[a-z][a-z0-9:_\-]*$' ) ),
                       'days' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'One of expiryDays; 0: never expires, where offered.' ),
                       'siteAccesses' => array( 'type' => 'array', 'items' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9_\-]+$' ) ),
                   ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountNewApiKey' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'apiKeysCreate' ) ),
            array( 'id' => 'account.apiKeysRevoke', 'kind' => 'mutation', 'http' => array( 'DELETE', '/api-keys/{id}' ),
                   'summary' => 'Revoke one of the user\'s own API keys (also the one this request uses).',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountRevokedApiKey' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'apiKeysRevoke' ) ),
            array( 'id' => 'account.password.change', 'kind' => 'mutation', 'http' => array( 'POST', '/password' ),
                   'summary' => 'Change the password with the current one. Not for an account with two-step sign-in (web form only), not with an API key.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'currentPassword', 'newPassword' ), 'properties' => array(
                       'currentPassword' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 4096 ),
                       'newPassword' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 4096 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountPasswordChanged' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'passwordChange' ) ),
        ), self::sessionsAvailable() ? array(
            array( 'id' => 'account.sessions.list', 'http' => array( 'GET', '/sessions' ), 'summary' => 'The user\'s signed-in sessions now, the current one first.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountSessions' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'sessionsList' ) ),
            array( 'id' => 'account.sessions.revoke', 'kind' => 'mutation', 'http' => array( 'DELETE', '/sessions/{id}' ), 'summary' => 'Ends one of the user\'s sessions.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'id' ),
                                     'properties' => array( 'id' => array( 'type' => 'integer', 'minimum' => 1 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountRevokedSessions' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'sessionsRevoke' ) ),
            array( 'id' => 'account.sessions.revokeOthers', 'kind' => 'mutation', 'http' => array( 'POST', '/sessions/revoke-others' ),
                   'summary' => 'Ends every session of the user but the one of this request.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountRevokedSessions' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'sessionsRevokeOthers' ) ),
        ) : array() );
    }

    // ------------------------------------------------------------------ sessions and password

    /** @return bool the sessions of users are tracked here (expUserSessionTracker) */
    public static function sessionsAvailable()
    {
        return class_exists( 'expUserSessionTracker' ) && expUserSessionTracker::available();
    }

    /**
     * A session row of expUserSessionTracker::describe() as the contract shows it (pure): the shortened address only,
     * never the full one or the user agent.
     */
    public static function sessionShape( array $row )
    {
        $iso = function ( $t ) { return gmdate( 'Y-m-d\TH:i:s\Z', (int)$t ); };
        return array( 'id' => (int)$row['id'], 'current' => (bool)$row['current'], 'label' => (string)$row['label'], 'browser' => (string)$row['browser'],
                      'os' => (string)$row['os'], 'device' => (string)$row['device'], 'method' => (string)$row['method'], 'siteaccess' => (string)$row['siteaccess'],
                      'ip' => (string)$row['ip'], 'country' => (string)$row['country'], 'created' => $iso( $row['created'] ), 'lastActive' => $iso( $row['last_active'] ),
                      'remember' => (bool)$row['remember'] );
    }

    public static function sessionsList( array $input, expApiOperationCall $call )
    {
        $list = expUserSessionTracker::listForUser( (int)$call->user->attribute( 'contentobject_id' ), false );
        return array( 'items' => array_map( array( __CLASS__, 'sessionShape' ), $list['active'] ) );
    }

    public static function sessionsRevoke( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        if ( !expUserSessionTracker::revoke( $userId, (int)$input['id'], $userId ) )
            throw new expApiProblem( 404, 'There is no running session ' . (int)$input['id'] . ' of yours.' );
        return array( 'revoked' => 1 );
    }

    public static function sessionsRevokeOthers( array $input, expApiOperationCall $call )
    {
        $userId = (int)$call->user->attribute( 'contentobject_id' );
        return array( 'revoked' => (int)expUserSessionTracker::revokeOthers( $userId, $userId ) );
    }

    public static function passwordChange( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        if ( $call->key !== null )
            throw new expApiProblem( 403, 'An API key cannot change the password. Sign in with a session or an OAuth token.', 'forbidden' );
        $twoFactor = expUserManager::twoFactor( $user );
        if ( $twoFactor['active'] )
            throw new expApiProblem( 403, 'This account signs in in two steps: change the password on the web form.', 'web_form_required' );
        if ( class_exists( 'expDemoMode' ) && expDemoMode::protectsPassword( $user ) )
            throw new expApiProblem( 403, expDemoMode::refusalText(), 'forbidden' );
        $id = (int)$user->attribute( 'contentobject_id' );
        if ( !eZUser::authenticateHash( $user->attribute( 'login' ), (string)$input['currentPassword'], $user->site(),
                                        $user->attribute( 'password_hash_type' ), $user->attribute( 'password_hash' ) ) )
        {
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::emit( 'access.user.password.change.failed', array( 'object' => expAuditHook::user( $id ), 'result' => 'refused', 'reason' => 'old_password' ) );
            throw new expApiProblem( 403, 'The current password is wrong.', 'wrong_password' );
        }
        $problems = expUserManager::passwordProblems( (string)$input['newPassword'], $user );
        if ( $problems )
            throw new expApiProblem( 422, 'The password is not acceptable: ' . implode( ' ', $problems ), 'invalid', array( 'errors' => array_values( $problems ) ) );
        $r = eZUserOperationCollection::password( $id, (string)$input['newPassword'] );
        if ( empty( $r['status'] ) )
            throw new expApiProblem( 422, 'The password could not be changed.', 'refused' );
        return array( 'changed' => true );
    }

    // ------------------------------------------------------------------ me

    public static function me( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        $groups = array();
        $object = $user->contentObject();
        if ( $object instanceof eZContentObject )
        {
            foreach ( (array)$object->assignedNodes() as $node )
            {
                $parent = $node->fetchParent();
                if ( $parent instanceof eZContentObjectTreeNode )
                    $groups[] = array( 'id' => (int)$parent->attribute( 'contentobject_id' ), 'name' => (string)$parent->attribute( 'name' ) );
            }
        }
        return array( 'id' => (int)$user->attribute( 'contentobject_id' ), 'login' => (string)$user->attribute( 'login' ),
                      'email' => (string)$user->attribute( 'email' ),
                      'name' => $object instanceof eZContentObject ? (string)$object->attribute( 'name' ) : (string)$user->attribute( 'login' ),
                      'groups' => $groups, 'signedInWith' => self::signedInWith( $call ) );
    }

    /**
     * @return string apiKey, token (OAuth) or session
     */
    public static function signedInWith( expApiOperationCall $call )
    {
        if ( $call->key !== null )
            return 'apiKey';
        return $call->bearer ? 'token' : 'session';
    }

    // ------------------------------------------------------------------ preferences

    /**
     * @return string[] the preference names of rest.ini [AccountApiSettings] PreferenceList[] (none by default)
     */
    public static function preferenceList()
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( !$ini->hasVariable( 'AccountApiSettings', 'PreferenceList' ) )
            return array();
        return array_values( array_unique( array_filter( array_map( 'trim', (array)$ini->variable( 'AccountApiSettings', 'PreferenceList' ) ), 'strlen' ) ) );
    }

    public static function preferencesGet( array $input, expApiOperationCall $call )
    {
        $items = array();
        foreach ( self::preferenceList() as $name )
        {
            $value = eZPreferences::value( $name, $call->user );
            $items[] = array( 'name' => $name, 'value' => $value === false || $value === null ? null : (string)$value );
        }
        return array( 'items' => $items );
    }

    public static function preferencesSet( array $input, expApiOperationCall $call )
    {
        if ( !in_array( (string)$input['name'], self::preferenceList(), true ) )
            throw new expApiProblem( 400, 'The preference ' . $input['name'] . ' is not open to the API (rest.ini [AccountApiSettings] PreferenceList[]).', 'bad_request' );
        eZPreferences::setValue( (string)$input['name'], (string)$input['value'], (int)$call->user->attribute( 'contentobject_id' ) );
        return array( 'name' => (string)$input['name'], 'value' => (string)$input['value'] );
    }

    // ------------------------------------------------------------------ API keys

    public static function apiKeysList( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        $canCreate = expApiKey::enabled() && expApiKey::userCanCreate( $user );
        $items = array();
        foreach ( (array)expApiKey::fetchListForUser( (int)$user->attribute( 'contentobject_id' ) ) as $key )
        {
            if ( $key instanceof expApiKey )
                $items[] = self::keyAnswer( $key );
        }
        return array( 'canCreate' => $canCreate, 'maxKeys' => (int)expApiKey::setting( 'MaxKeysPerUser', 10 ),
                      'allowedScopes' => $canCreate ? array_values( expApiKey::scopesForUser( $user, expApiKey::scopeCatalogue() ) ) : array(),
                      'expiryDays' => array_values( array_map( 'intval', (array)expApiKey::expiryChoices() ) ), 'items' => $items );
    }

    public static function apiKeysCreate( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        $userID = (int)$user->attribute( 'contentobject_id' );
        if ( $call->key !== null )
            throw new expApiProblem( 403, 'An API key cannot make another key. Sign in with a session or an OAuth token.', 'forbidden' );
        if ( !expApiKey::enabled() || !expApiKey::userCanCreate( $user ) )
            throw new expApiProblem( 403, 'This user may not make API keys.', 'forbidden' );
        $catalogue = expApiKey::scopeCatalogue();
        $requested = expApiKey::normaliseScopes( (array)$input['scopes'], $catalogue );
        $scopes = expApiKey::limitScopes( $requested, expApiKey::scopesForUser( $user, $catalogue ) );
        if ( !$scopes || count( $scopes ) !== count( (array)$input['scopes'] ) )
            throw new expApiProblem( 422, 'A scope is not one this user may give a key.', 'invalid' );
        $name = expApiKey::cleanName( (string)$input['name'] );
        if ( $name === '' )
            throw new expApiProblem( 422, 'Give the key a name.', 'invalid' );
        $days = (int)$input['days'];
        $expires = in_array( $days, array_map( 'intval', (array)expApiKey::expiryChoices() ), true )
            ? expApiKey::expiryFor( $days, time(), (int)expApiKey::setting( 'MaxExpiryDays', 365 ) ) : false;
        if ( $expires === false )
            throw new expApiProblem( 422, 'Choose one of the offered lifetimes (expiryDays).', 'invalid' );
        $maxKeys = (int)expApiKey::setting( 'MaxKeysPerUser', 10 );
        if ( $maxKeys > 0 && expApiKey::activeCountForUser( $userID ) >= $maxKeys )
            throw new expApiProblem( 409, "This user already has $maxKeys active keys, the most allowed. Revoke one first.", 'conflict' );
        $siteAccesses = isset( $input['siteAccesses'] ) ? array_values( array_unique( (array)$input['siteAccesses'] ) ) : array();
        $known = (array)eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        if ( array_diff( $siteAccesses, $known ) )
            throw new expApiProblem( 422, 'A siteaccess is not one of this installation.', 'invalid' );
        $made = expApiKey::create( $userID, $name, $scopes, $expires, $userID, $siteAccesses );
        if ( class_exists( 'expAudit' ) )
            expAudit::event( 'access.apikey.create', array( 'object' => $made['key']->auditObject(),
                                                             'after' => array( 'scopes' => $scopes, 'siteaccesses' => $siteAccesses,
                                                                               'expires' => (int)$expires, 'via' => 'api' ) ) );
        return array( 'key' => self::keyAnswer( $made['key'] ), 'token' => (string)$made['token'] );
    }

    public static function apiKeysRevoke( array $input, expApiOperationCall $call )
    {
        $userID = (int)$call->user->attribute( 'contentobject_id' );
        $key = expApiKey::fetch( (int)$input['id'] );
        // only the user's own key: someone else's id is treated like an unknown one
        if ( !$key instanceof expApiKey || (int)$key->attribute( 'user_id' ) !== $userID )
            throw new expApiProblem( 404, 'There is no key ' . (int)$input['id'] . ' of this user.' );
        $revoked = $key->revoke( $userID );
        if ( $revoked && class_exists( 'expAudit' ) )
            expAudit::event( 'access.apikey.revoke', array( 'object' => $key->auditObject(), 'before' => array( 'status' => 'active' ),
                                                             'after' => array( 'status' => 'revoked', 'by' => 'owner', 'via' => 'api' ) ) );
        return array( 'revoked' => $revoked, 'key' => self::keyAnswer( $key ) );
    }

    /**
     * @param expApiKey $key
     * @return array AccountApiKey: never the secret, its hash or the salt
     */
    public static function keyAnswer( $key )
    {
        list( $scopes, $siteAccesses ) = self::splitScopes( $key->scopeList() );
        $time = function ( $value ) { return (int)$value > 0 ? gmdate( 'c', (int)$value ) : null; };
        return array( 'id' => (int)$key->attribute( 'id' ), 'name' => (string)$key->attribute( 'name' ), 'prefix' => (string)$key->attribute( 'key_prefix' ),
                      'scopes' => $scopes, 'siteAccesses' => $siteAccesses, 'status' => (string)$key->status(),
                      'created' => (string)$time( $key->attribute( 'created' ) ), 'expires' => $time( $key->attribute( 'expires' ) ),
                      'lastUsed' => $time( $key->attribute( 'last_used' ) ) );
    }

    /**
     * @param string[] $entries a key's scope list (scopes, siteaccess:<name>, public)
     * @return array array( scopes, siteaccesses )
     */
    public static function splitScopes( array $entries )
    {
        $scopes = array();
        $siteAccesses = array();
        foreach ( $entries as $entry )
        {
            $entry = (string)$entry;
            if ( strpos( $entry, 'siteaccess:' ) === 0 )
                $siteAccesses[] = substr( $entry, strlen( 'siteaccess:' ) );
            else if ( $entry !== 'public' && $entry !== '' )
                $scopes[] = $entry;
        }
        return array( $scopes, $siteAccesses );
    }
}

?>
