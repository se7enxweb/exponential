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
 *   GET    /api/content/v1/account/profile             accountProfileGet         the fields of the user's object the API may answer
 *   PATCH  /api/content/v1/account/profile             accountProfileUpdate      change the fields of [AccountApiSettings] ProfileFieldList[]
 *   PUT    /api/content/v1/account/avatar              accountAvatarSet          a new picture in the image field AvatarField
 *   DELETE /api/content/v1/account/avatar              accountAvatarDelete       remove the picture
 *   POST   /api/content/v1/account/email               accountEmailChange        a new address, confirmed from the new mailbox
 *   GET    /api/content/v1/account/gdpr/export         accountGdprExport         the account as exp:user:export writes it
 *   GET|POST|DELETE /api/content/v1/account/gdpr/deletion   accountGdprDeletion*  ask to delete the account, see, cancel
 *
 * Only for signed-in users, never for a public request. Two rules hold every time: an API key never makes another key
 * (a key that leaked cannot plant a spare), and a new key gets no scope the user could not give it on the page API
 * access. The second factor is never touched through the API (web form only).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package kernel
 */

class expApiAccountOperations implements expApiOperationEventProvider
{
    public function set()
    {
        return 'account';
    }

    public function description()
    {
        return 'Self-service of the signed-in user: who am I, profile and picture, e-mail address, password, sessions, preferences, own API keys, data export and deletion.';
    }

    const UPDATED = 'account.updated';
    const GDPR_REQUESTED = 'account.gdpr.requested';

    public function eventKinds()
    {
        // for the user the account is (recipient): never a webhook, never another user
        return array(
            self::UPDATED => array( 'description' => 'The profile, the picture or the e-mail address of the account changed (only its user hears it).',
                                    'recipient' => true, 'object' => false, 'policy' => null, 'fields' => array( 'fields' => 'string[]' ) ),
            self::GDPR_REQUESTED => array( 'description' => 'The user asked to delete the account, or cancelled it (only its user hears it).',
                                           'recipient' => true, 'object' => false, 'policy' => null,
                                           'fields' => array( 'action' => 'string', 'due' => 'string' ) ),
        );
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
            'AccountProfileField' => array( 'type' => 'object', 'required' => array( 'identifier', 'name', 'datatype', 'value', 'editable' ),
                                            'properties' => array( 'identifier' => $string, 'name' => $string, 'datatype' => $string,
                                                                   'value' => array( 'type' => array( 'string', 'null' ), 'description' => 'The field as text; an image as the address of its original; null when empty.' ),
                                                                   'editable' => array( 'type' => 'boolean', 'description' => 'accountProfileUpdate may change it ([AccountApiSettings] ProfileFieldList[]).' ) ) ),
            'AccountAvatar' => array( 'type' => 'object', 'required' => array( 'url', 'width', 'height', 'mimeType', 'alternativeText' ),
                                      'properties' => array( 'url' => $string, 'width' => array( 'type' => array( 'integer', 'null' ) ),
                                                             'height' => array( 'type' => array( 'integer', 'null' ) ), 'mimeType' => $nullableString,
                                                             'alternativeText' => $string ) ),
            'AccountProfile' => array( 'type' => 'object', 'required' => array( 'id', 'class', 'fields', 'avatarField', 'avatar' ),
                                       'properties' => array( 'id' => $int, 'class' => $string,
                                                              'fields' => array( 'type' => 'array', 'items' => array( '$ref' => '#/components/schemas/AccountProfileField' ) ),
                                                              'avatarField' => array( 'type' => array( 'string', 'null' ), 'description' => 'The image field of the picture; null when the site has none.' ),
                                                              'avatar' => array( 'oneOf' => array( array( '$ref' => '#/components/schemas/AccountAvatar' ), array( 'type' => 'null' ) ) ) ) ),
            'AccountEmailChange' => array( 'type' => 'object', 'required' => array( 'status', 'email' ),
                                           'properties' => array( 'status' => array( 'type' => 'string', 'enum' => array( 'changed', 'pending_confirmation', 'unchanged' ),
                                                                                     'description' => 'pending_confirmation: the link went to the new address; the account keeps its address until it is followed.' ),
                                                                  'email' => array( 'type' => 'string', 'description' => 'The new address, masked.' ) ) ),
            'AccountExport' => array( 'type' => 'object', 'required' => array( 'format', 'exported', 'account' ),
                                      'properties' => array( 'format' => array( 'type' => 'string', 'enum' => array( 'exp-user-export' ) ),
                                                             'exported' => array( 'type' => 'string', 'description' => 'ISO 8601.' ),
                                                             'account' => array( '$ref' => '#/components/schemas/AccountExportRow' ) ) ),
            'AccountExportRow' => array( 'type' => 'object', 'description' => 'The columns of exp:user:export; never a password or its hash.',
                                         'required' => array( 'id', 'login', 'email', 'first_name', 'last_name', 'name', 'enabled', 'states', 'groups', 'main_group', 'last_visit', 'login_count' ),
                                         'properties' => array( 'id' => $int, 'login' => $string, 'email' => $string, 'first_name' => $string, 'last_name' => $string,
                                                                'name' => $string, 'enabled' => array( 'type' => 'boolean' ),
                                                                'states' => array( 'type' => 'string', 'description' => 'Separated by |.' ),
                                                                'groups' => array( 'type' => 'string', 'description' => 'Node ids separated by |.' ),
                                                                'main_group' => $int, 'last_visit' => $string, 'login_count' => $int ) ),
            'AccountDeletion' => array( 'type' => 'object', 'required' => array( 'pending', 'mode', 'requested', 'due', 'coolingOffDays' ),
                                        'properties' => array( 'pending' => array( 'type' => 'boolean' ),
                                                               'mode' => array( 'type' => 'string', 'enum' => array( 'deactivate', 'remove' ),
                                                                                'description' => 'What happens when it is due: deactivate (an administrator can undo it) or remove (for good).' ),
                                                               'requested' => $nullableString, 'due' => $nullableString,
                                                               'coolingOffDays' => array( 'type' => 'integer', 'description' => 'Days between a request and its execution.' ) ) ),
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
            array( 'id' => 'account.profile.get', 'http' => array( 'GET', '/profile' ),
                   'summary' => 'The fields of the user\'s own object that the API may answer, which of them may be changed, the picture.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountProfile' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'profileGet' ) ),
            array( 'id' => 'account.profile.update', 'kind' => 'mutation', 'http' => array( 'PATCH', '/profile' ),
                   'summary' => 'Change fields of the user\'s own object that the site opens (ProfileFieldList[]); published as a new version.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'fields' ), 'properties' => array(
                       'fields' => array( 'type' => 'array', 'minItems' => 1, 'maxItems' => 50, 'items' => array(
                           'type' => 'object', 'additionalProperties' => false, 'required' => array( 'identifier', 'value' ), 'properties' => array(
                               'identifier' => array( 'type' => 'string', 'pattern' => '^[a-z0-9_]{1,50}$' ),
                               'value' => array( 'type' => 'string', 'maxLength' => 10000 ) ) ) ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountProfile' ), 'policy' => 'user', 'internal' => true,
                   'access' => array( __CLASS__, 'maySelfEdit' ), 'handler' => array( __CLASS__, 'profileUpdate' ) ),
            array( 'id' => 'account.avatar.set', 'kind' => 'mutation', 'http' => array( 'PUT', '/avatar' ),
                   'summary' => 'A new picture (JPEG, PNG, GIF or WebP, base64) in the image field AvatarField; published as a new version.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'name', 'data' ), 'properties' => array(
                       'name' => array( 'type' => 'string', 'pattern' => '^[A-Za-z0-9 ._\-]{1,100}\.(jpe?g|png|gif|webp)$', 'description' => 'The file name.' ),
                       'data' => array( 'type' => 'string', 'minLength' => 4, 'maxLength' => 22369624, 'description' => 'The file, base64; at most [AccountApiSettings] AvatarMaxBytes.' ),
                       'alternativeText' => array( 'type' => 'string', 'maxLength' => 255 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountProfile' ), 'policy' => 'user', 'internal' => true,
                   'access' => array( __CLASS__, 'maySelfEdit' ), 'handler' => array( __CLASS__, 'avatarSet' ) ),
            array( 'id' => 'account.avatar.delete', 'kind' => 'mutation', 'http' => array( 'DELETE', '/avatar' ), 'summary' => 'Remove the picture; published as a new version.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountProfile' ), 'policy' => 'user', 'internal' => true,
                   'access' => array( __CLASS__, 'maySelfEdit' ), 'handler' => array( __CLASS__, 'avatarDelete' ) ),
            array( 'id' => 'account.email.change', 'kind' => 'mutation', 'http' => array( 'POST', '/email' ),
                   'summary' => 'A new e-mail address with the current password; it takes effect once confirmed from the new mailbox. Not with an API key, not for two-step accounts.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'currentPassword', 'newEmail' ), 'properties' => array(
                       'currentPassword' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 4096 ),
                       'newEmail' => array( 'type' => 'string', 'minLength' => 3, 'maxLength' => 254 ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountEmailChange' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'emailChange' ) ),
            array( 'id' => 'account.gdpr.export', 'http' => array( 'GET', '/gdpr/export' ),
                   'summary' => 'The account as exp:user:export writes it (login, e-mail, names, state, groups, last visit; never a password).',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountExport' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'gdprExport' ) ),
        ), expApiOperationCatalogue::buildingReference() || expAccountDeletion::mode() !== 'disabled' ? array(
            array( 'id' => 'account.gdpr.deletion.status', 'http' => array( 'GET', '/gdpr/deletion' ), 'summary' => 'Whether the user asked to delete the account, and when it is due.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountDeletion' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'deletionStatus' ) ),
            array( 'id' => 'account.gdpr.deletion.request', 'kind' => 'mutation', 'http' => array( 'POST', '/gdpr/deletion' ),
                   'summary' => 'Ask to delete the account, with the current password and the login typed again; carried out after the cooling-off period. Not with an API key, not for two-step accounts.',
                   'input' => array( 'type' => 'object', 'additionalProperties' => false, 'required' => array( 'currentPassword', 'confirmLogin' ), 'properties' => array(
                       'currentPassword' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 4096 ),
                       'confirmLogin' => array( 'type' => 'string', 'minLength' => 1, 'maxLength' => 150, 'description' => 'The login of the account, typed again.' ) ) ),
                   'output' => array( '$ref' => '#/components/schemas/AccountDeletion' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'deletionRequest' ) ),
            array( 'id' => 'account.gdpr.deletion.cancel', 'kind' => 'mutation', 'http' => array( 'DELETE', '/gdpr/deletion' ), 'summary' => 'Cancel the deletion request before it is due.',
                   'input' => $empty, 'output' => array( '$ref' => '#/components/schemas/AccountDeletion' ), 'policy' => 'user', 'internal' => true,
                   'handler' => array( __CLASS__, 'deletionCancel' ) ),
        ) : array(), expApiOperationCatalogue::buildingReference() || self::sessionsAvailable() ? array(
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

    // ------------------------------------------------------------------ re-authentication

    /**
     * The current password again, as account.password.change asks it: never with an API key (a key that leaked must not
     * take the account over), never for an account with two-step sign-in (web form only), never for a protected
     * account in demo mode. A wrong password is audited as a failed re-authentication.
     *
     * @param expApiOperationCall $call
     * @param string $password
     * @param string $what what is asked for, for the messages and the audit (an operation id)
     * @throws expApiProblem 403 forbidden, web_form_required or wrong_password
     */
    public static function reauthenticate( expApiOperationCall $call, $password, $what )
    {
        $user = $call->user;
        if ( $call->key !== null )
            throw new expApiProblem( 403, 'An API key cannot do this (' . $what . '). Sign in with a session or an OAuth token.', 'forbidden' );
        $twoFactor = expUserManager::twoFactor( $user );
        if ( $twoFactor['active'] )
            throw new expApiProblem( 403, 'This account signs in in two steps: do this on the web form.', 'web_form_required' );
        if ( class_exists( 'expDemoMode' ) && expDemoMode::protectsPassword( $user ) )
            throw new expApiProblem( 403, expDemoMode::refusalText(), 'forbidden' );
        if ( !eZUser::authenticateHash( $user->attribute( 'login' ), (string)$password, $user->site(),
                                        $user->attribute( 'password_hash_type' ), $user->attribute( 'password_hash' ) ) )
        {
            if ( class_exists( 'expAuditHook' ) )
                expAuditHook::emit( 'access.session.reauth.failed', array( 'object' => expAuditHook::user( (int)$user->attribute( 'contentobject_id' ) ),
                                                                           'method' => 'password', 'reason' => 'wrong_password', 'view' => 'api:' . $what ) );
            throw new expApiProblem( 403, 'The current password is wrong.', 'wrong_password' );
        }
    }

    /**
     * Notes an event of the account for its user only (a recipient event: never a webhook). Never throws.
     *
     * @return bool it was noted
     */
    public static function noteEvent( $kind, array $fields, $userId )
    {
        try
        {
            if ( (int)$userId <= 0 || !class_exists( 'expGraphQLEventListener' ) || !class_exists( 'expGraphQLEventKinds' ) || !expGraphQLEventListener::active() )
                return false;
            if ( expGraphQLEventKinds::forSiteAccess()->definition( $kind ) === null )
                return false;
            return expGraphQLEventListener::packageEvent( $kind, $fields, 0, array(), (int)$userId );
        }
        catch ( Throwable $e )
        {
            return false;
        }
    }

    // ------------------------------------------------------------------ profile and picture

    /** Datatypes accountProfileUpdate may write as text; files go through the picture operations */
    const PROFILE_DATATYPES = array( 'ezstring', 'eztext', 'ezinteger', 'ezfloat', 'ezboolean', 'ezurl', 'ezemail' );

    /** Datatypes never answered or written by the profile, whatever graphql.ini says */
    const NEVER_DATATYPES = array( 'ezuser', 'ezpassword', 'sevenxauthentication2fa' );

    /** The picture types taken */
    const AVATAR_TYPES = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

    /**
     * @param eZUser $user
     * @return bool the user may edit their own account (user/selfedit, as the page user/edit asks)
     */
    public static function maySelfEdit( $user )
    {
        if ( !$user instanceof eZUser || !$user->isRegistered() )
            return false;
        $access = $user->hasAccessTo( 'user', 'selfedit' );
        return isset( $access['accessWord'] ) && $access['accessWord'] !== 'no';
    }

    /**
     * @return string[] the fields of rest.ini [AccountApiSettings] ProfileFieldList[] (none by default)
     */
    public static function profileFieldList()
    {
        $ini = eZINI::instance( 'rest.ini' );
        if ( !$ini->hasVariable( 'AccountApiSettings', 'ProfileFieldList' ) )
            return array();
        return array_values( array_unique( array_filter( array_map( 'trim', (array)$ini->variable( 'AccountApiSettings', 'ProfileFieldList' ) ), 'strlen' ) ) );
    }

    /**
     * @return string the image field of the picture ([AccountApiSettings] AvatarField, image by default; '' for none)
     */
    public static function avatarFieldName()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $name = $ini->hasVariable( 'AccountApiSettings', 'AvatarField' ) ? trim( (string)$ini->variable( 'AccountApiSettings', 'AvatarField' ) ) : 'image';
        return preg_match( '/^[a-z0-9_]{1,50}$/', $name ) ? $name : '';
    }

    /**
     * @return int the largest picture in bytes ([AccountApiSettings] AvatarMaxBytes, 2 MiB by default, at most 16 MiB)
     */
    public static function avatarMaxBytes()
    {
        $ini = eZINI::instance( 'rest.ini' );
        $value = $ini->hasVariable( 'AccountApiSettings', 'AvatarMaxBytes' ) ? trim( (string)$ini->variable( 'AccountApiSettings', 'AvatarMaxBytes' ) ) : '';
        return ctype_digit( $value ) && (int)$value > 0 ? min( 16777216, (int)$value ) : 2097152;
    }

    /**
     * Whether a field may be changed by accountProfileUpdate (pure apart from the field rules): named in the list, a
     * datatype written as text, and one the API may answer.
     *
     * @param string $class
     * @param string $identifier
     * @param string $datatype
     * @param string[] $list ProfileFieldList[]
     * @return bool
     */
    public static function fieldEditable( $class, $identifier, $datatype, array $list )
    {
        // never the account, a password or the second factor, whatever ProfileFieldList[] names
        if ( in_array( (string)$datatype, self::NEVER_DATATYPES, true ) )
            return false;
        return in_array( (string)$identifier, $list, true ) && in_array( (string)$datatype, self::PROFILE_DATATYPES, true )
            && expApiOperationCall::fieldShown( (string)$class, (string)$identifier, (string)$datatype, true );
    }

    /**
     * What is wrong with a value for a field, '' when nothing (pure).
     *
     * @param string $datatype
     * @param string $value
     * @param int $maxLength ezstring: the class attribute's maximum (0: none)
     * @return string
     */
    public static function valueProblem( $datatype, $value, $maxLength = 0 )
    {
        $value = (string)$value;
        if ( preg_match( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value ) )
            return 'control characters are not allowed';
        switch ( (string)$datatype )
        {
            case 'ezstring':
                if ( strpos( $value, "\n" ) !== false )
                    return 'one line only';
                return $maxLength > 0 && mb_strlen( $value, 'UTF-8' ) > $maxLength ? "at most $maxLength characters" : '';
            case 'ezinteger':
                return $value === '' || preg_match( '/^-?[0-9]{1,18}$/', $value ) ? '' : 'a whole number';
            case 'ezfloat':
                return $value === '' || is_numeric( $value ) ? '' : 'a number';
            case 'ezboolean':
                return in_array( $value, array( '0', '1' ), true ) ? '' : '0 or 1';
            case 'ezurl':
                return $value === '' || preg_match( '#^https?://[^\s|]+$#i', $value ) ? '' : 'an http or https address';
            case 'ezemail':
                return $value === '' || eZMail::validate( $value ) ? '' : 'an e-mail address';
        }
        return '';
    }

    /**
     * @param eZContentObject $object
     * @param string $identifier
     * @return eZContentObjectAttribute|null the image field of the picture
     */
    protected static function avatarAttribute( eZContentObject $object, $identifier )
    {
        if ( $identifier === '' )
            return null;
        $map = $object->attribute( 'data_map' );
        return isset( $map[$identifier] ) && (string)$map[$identifier]->attribute( 'data_type_string' ) === 'ezimage' ? $map[$identifier] : null;
    }

    /**
     * @return array|null AccountAvatar of an image field, null when it holds no image
     */
    protected static function avatarShape( $attribute, expApiOperationCall $call )
    {
        if ( !$attribute instanceof eZContentObjectAttribute || !$attribute->attribute( 'has_content' ) )
            return null;
        $handler = $attribute->content();
        $data = is_object( $handler ) ? $handler->imageAlias( 'original' ) : null;
        if ( !is_array( $data ) || empty( $data['url'] ) )
            return null;
        return array( 'url' => expApiMediaOperations::absoluteUrl( (string)$data['url'], $call->baseUrl ),
                      'width' => isset( $data['width'] ) && $data['width'] !== '' ? (int)$data['width'] : null,
                      'height' => isset( $data['height'] ) && $data['height'] !== '' ? (int)$data['height'] : null,
                      'mimeType' => isset( $data['mime_type'] ) && $data['mime_type'] !== '' ? (string)$data['mime_type'] : null,
                      'alternativeText' => (string)$handler->attribute( 'alternative_text' ) );
    }

    /**
     * @return eZContentObject the object of the requester's account
     */
    protected static function ownObject( expApiOperationCall $call )
    {
        if ( !$call->user->isRegistered() )
            throw new expApiProblem( 401, 'Sign in first.' );
        $id = (int)$call->user->attribute( 'contentobject_id' );
        eZContentObject::clearCache( array( $id ) );
        $object = eZContentObject::fetch( $id );
        if ( !$object instanceof eZContentObject )
            throw new expApiProblem( 404, 'The account has no content object.' );
        return $object;
    }

    /**
     * Whether account.profile.get answers a field: the field rules of the API (graphql.ini), and never the account, a
     * password or the second factor (NEVER_DATATYPES), whatever those rules say.
     *
     * @param eZContentObjectAttribute $attribute
     * @param string $class
     * @param expApiOperationCall $call
     * @return bool
     */
    public static function shownInProfile( $attribute, $class, expApiOperationCall $call )
    {
        return !in_array( (string)$attribute->attribute( 'data_type_string' ), self::NEVER_DATATYPES, true ) && $call->showsField( $attribute, (string)$class );
    }

    public static function profileGet( array $input, expApiOperationCall $call )
    {
        $object = self::ownObject( $call );
        $class = (string)$object->attribute( 'class_identifier' );
        $list = self::profileFieldList();
        $avatarName = self::avatarFieldName();
        $fields = array();
        foreach ( (array)$object->attribute( 'data_map' ) as $identifier => $attribute )
        {
            $datatype = (string)$attribute->attribute( 'data_type_string' );
            if ( !self::shownInProfile( $attribute, $class, $call ) )
                continue;
            if ( $datatype === 'ezimage' )
            {
                $image = self::avatarShape( $attribute, $call );
                $value = $image === null ? null : $image['url'];
            }
            else
                $value = $attribute->attribute( 'has_content' ) ? (string)$attribute->toString() : null;
            $fields[] = array( 'identifier' => (string)$identifier, 'name' => (string)$attribute->contentClassAttributeName(), 'datatype' => $datatype,
                               'value' => $value, 'editable' => self::fieldEditable( $class, $identifier, $datatype, $list ) );
        }
        $avatar = self::avatarAttribute( $object, $avatarName );
        if ( $avatar !== null && !$call->showsField( $avatar, $class ) )
            $avatar = null;
        $call->addTags( array( 'exp-content-' . (int)$object->attribute( 'id' ) ) );
        return array( 'id' => (int)$object->attribute( 'id' ), 'class' => $class, 'fields' => $fields,
                      'avatarField' => $avatar !== null ? $avatarName : null, 'avatar' => self::avatarShape( $avatar, $call ) );
    }

    public static function profileUpdate( array $input, expApiOperationCall $call )
    {
        $object = self::ownObject( $call );
        $class = (string)$object->attribute( 'class_identifier' );
        $list = self::profileFieldList();
        $map = (array)$object->attribute( 'data_map' );
        $changes = array();
        $errors = array();
        foreach ( (array)$input['fields'] as $field )
        {
            $identifier = (string)$field['identifier'];
            $attribute = isset( $map[$identifier] ) ? $map[$identifier] : null;
            $datatype = $attribute ? (string)$attribute->attribute( 'data_type_string' ) : '';
            if ( !$attribute || !self::fieldEditable( $class, $identifier, $datatype, $list ) )
            {
                $errors[] = "$identifier: not a field the API may change ([AccountApiSettings] ProfileFieldList[])";
                continue;
            }
            $classAttribute = $attribute->contentClassAttribute();
            $value = $datatype === 'ezstring' ? trim( (string)$field['value'] ) : (string)$field['value'];
            $problem = self::valueProblem( $datatype, $value, $datatype === 'ezstring' && $classAttribute ? (int)$classAttribute->attribute( 'data_int1' ) : 0 );
            if ( $problem === '' && $value === '' && $classAttribute && $classAttribute->attribute( 'is_required' ) )
                $problem = 'required';
            if ( $problem !== '' )
                $errors[] = "$identifier: $problem";
            else if ( $value !== ( $attribute->attribute( 'has_content' ) ? (string)$attribute->toString() : '' ) )
                $changes[$identifier] = $value;
        }
        if ( $errors )
            throw new expApiProblem( 422, 'The profile was not changed: ' . implode( '; ', $errors ), 'invalid', array( 'errors' => $errors ) );
        if ( $changes )
        {
            if ( !eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => $changes ) ) )
                throw new expApiProblem( 422, 'The profile could not be published (a workflow may have stopped it).', 'refused' );
            $id = (int)$object->attribute( 'id' );
            eZUser::purgeUserCacheByUserId( $id );
            self::noteEvent( self::UPDATED, array( 'fields' => array_keys( $changes ) ), $id );
        }
        return self::profileGet( array(), $call );
    }

    public static function avatarSet( array $input, expApiOperationCall $call )
    {
        $object = self::ownObject( $call );
        $name = self::avatarFieldName();
        $attribute = self::avatarAttribute( $object, $name );
        if ( $attribute === null || !$call->showsField( $attribute, (string)$object->attribute( 'class_identifier' ) ) )
            throw new expApiProblem( 409, 'The account has no picture field ([AccountApiSettings] AvatarField names no image field of its class).', 'not_configured' );
        $bytes = base64_decode( (string)$input['data'], true );
        if ( $bytes === false || $bytes === '' )
            throw new expApiProblem( 400, 'data is not base64.', 'bad_request' );
        $max = self::avatarMaxBytes();
        $classAttribute = $attribute->contentClassAttribute();
        $classMax = $classAttribute ? 1024 * 1024 * (int)$classAttribute->attribute( eZImageType::FILESIZE_FIELD ) : 0;
        if ( $classMax > 0 )
            $max = min( $max, $classMax );
        if ( strlen( $bytes ) > $max )
            throw new expApiProblem( 422, "The picture is larger than $max bytes.", 'too_large' );
        $type = class_exists( 'finfo' ) ? (string)( new finfo( FILEINFO_MIME_TYPE ) )->buffer( $bytes ) : '';
        if ( !in_array( $type, self::AVATAR_TYPES, true ) )
            throw new expApiProblem( 422, 'The picture must be JPEG, PNG, GIF or WebP.', 'invalid' );
        $dir = eZSys::cacheDirectory() . '/api/avatars/' . bin2hex( random_bytes( 8 ) );
        if ( !is_dir( $dir ) && !@mkdir( $dir, eZDir::dirMode( 0770 ), true ) )
            throw new expApiProblem( 500, 'The picture could not be written.' );
        $path = $dir . '/' . basename( (string)$input['name'] );
        try
        {
            if ( @file_put_contents( $path, $bytes ) === false )
                throw new expApiProblem( 500, 'The picture could not be written.' );
            // the checks of every upload of the API (graphql.ini MaxUploadSize, UploadCheckList[]), then the image checks
            $upload = new expGraphQLUpload( basename( $path ), $type, $path, strlen( $bytes ) );
            $upload->fetched = true;
            $problem = $upload->problem( false );
            if ( $problem === null && eZImageType::imageFileError( $path, basename( $path ), false ) !== false )
                $problem = 'The file is not an image that can be stored.';
            if ( $problem !== null )
                throw new expApiProblem( 422, (string)$problem, 'invalid' );
            $text = isset( $input['alternativeText'] ) ? str_replace( '|', ' ', (string)$input['alternativeText'] ) : '';
            if ( !eZContentFunctions::updateAndPublishObject( $object, array( 'attributes' => array( $name => $path . '|' . $text ) ) ) )
                throw new expApiProblem( 422, 'The picture could not be published (a workflow may have stopped it).', 'refused' );
        }
        finally
        {
            @unlink( $path );
            @rmdir( $dir );
        }
        $id = (int)$object->attribute( 'id' );
        eZUser::purgeUserCacheByUserId( $id );
        self::noteEvent( self::UPDATED, array( 'fields' => array( $name ) ), $id );
        $profile = self::profileGet( array(), $call );
        if ( $profile['avatar'] === null )
            throw new expApiProblem( 422, 'The picture was not stored (see the debug log).', 'refused' );
        return $profile;
    }

    public static function avatarDelete( array $input, expApiOperationCall $call )
    {
        $object = self::ownObject( $call );
        $name = self::avatarFieldName();
        $attribute = self::avatarAttribute( $object, $name );
        if ( $attribute === null || !$call->showsField( $attribute, (string)$object->attribute( 'class_identifier' ) ) )
            throw new expApiProblem( 409, 'The account has no picture field ([AccountApiSettings] AvatarField names no image field of its class).', 'not_configured' );
        if ( !$attribute->attribute( 'has_content' ) )
            return self::profileGet( array(), $call );
        $classAttribute = $attribute->contentClassAttribute();
        if ( $classAttribute && $classAttribute->attribute( 'is_required' ) )
            throw new expApiProblem( 422, 'The picture is required by the class: replace it instead.', 'invalid' );
        // a new version without the picture, published as the edit page publishes one (its delete_image action)
        $db = eZDB::instance();
        $db->begin();
        $version = $object->createNewVersion( false, true );
        if ( !$version instanceof eZContentObjectVersion )
        {
            $db->rollback();
            throw new expApiProblem( 422, 'No new version could be made.', 'refused' );
        }
        foreach ( (array)$version->attribute( 'contentobject_attributes' ) as $draftAttribute )
        {
            if ( (string)$draftAttribute->attribute( 'contentclass_attribute_identifier' ) === $name )
            {
                $draftAttribute->dataType()->deleteStoredObjectAttribute( $draftAttribute );
                $draftAttribute->store();
            }
        }
        $version->setAttribute( 'modified', time() );
        $version->store();
        $db->commit();
        $result = eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => (int)$object->attribute( 'id' ), 'version' => (int)$version->attribute( 'version' ) ) );
        if ( !isset( $result['status'] ) || $result['status'] != eZModuleOperationInfo::STATUS_CONTINUE )
            throw new expApiProblem( 422, 'The change could not be published (a workflow may have stopped it).', 'refused' );
        $id = (int)$object->attribute( 'id' );
        eZUser::purgeUserCacheByUserId( $id );
        self::noteEvent( self::UPDATED, array( 'fields' => array( $name ) ), $id );
        return self::profileGet( array(), $call );
    }

    // ------------------------------------------------------------------ e-mail address

    public static function emailChange( array $input, expApiOperationCall $call )
    {
        self::reauthenticate( $call, (string)$input['currentPassword'], 'account.email.change' );
        $user = $call->user;
        $id = (int)$user->attribute( 'contentobject_id' );
        $email = trim( (string)$input['newEmail'] );
        // the rules of every address change: valid, and (with RequireUniqueEmail) no other account's
        $problems = array();
        foreach ( expUserManager::accountProblems( null, $email, null, $id ) as $problem )
            $problems[] = (string)$problem['message'];
        if ( $problems )
            throw new expApiProblem( 422, 'The address is not acceptable: ' . implode( ' ', $problems ), 'invalid', array( 'errors' => $problems ) );
        // a new address takes effect once confirmed from the new mailbox (mailpreferences.ini [EmailChangeSettings]),
        // the old one is told; with Confirm=disabled it changes at once, through the console's account edit
        $result = expMailAddressChange::request( $user, $email );
        if ( $result === expMailAddressChange::CHANGED )
        {
            $r = expUserManager::edit( $user, array( 'email' => $email ), true );
            if ( $r['errors'] )
                throw new expApiProblem( 422, 'The address could not be changed: ' . implode( '; ', $r['errors'] ), 'invalid' );
            self::noteEvent( self::UPDATED, array( 'fields' => array( 'email' ) ), $id );
            $status = 'changed';
        }
        else if ( $result === expMailAddressChange::PENDING )
            $status = 'pending_confirmation';
        else if ( $result === 'unchanged' )
            $status = 'unchanged';
        else
            throw new expApiProblem( 422, 'The address is not acceptable (' . $result . ').', 'invalid' );
        return array( 'status' => $status, 'email' => expMailPreferencesService::maskAddress( $email ) );
    }

    // ------------------------------------------------------------------ data export and deletion

    public static function gdprExport( array $input, expApiOperationCall $call )
    {
        $id = (int)$call->user->attribute( 'contentobject_id' );
        $checked = expUserManager::listFilters( array() );
        $filters = $checked['filters'];
        $filters['ids'] = array( $id );
        // exactly what exp:user:export writes for this one account (expUserBulk::export(), JSON)
        $stream = fopen( 'php://temp', 'w+' );
        $result = expUserBulk::export( $stream, $filters, 'json' );
        rewind( $stream );
        $rows = json_decode( (string)stream_get_contents( $stream ), true );
        fclose( $stream );
        if ( $result['error'] !== '' )
            throw new expApiProblem( 503, 'The export cannot be made here: ' . $result['error'], 'unavailable' );
        if ( !is_array( $rows ) || count( $rows ) !== 1 || (int)$rows[0]['id'] !== $id )
            throw new expApiProblem( 404, 'The account is not listed (it may be in the trash).' );
        if ( class_exists( 'expAuditHook' ) )
            expAuditHook::emit( 'access.view.sensitive', array( 'object' => array( 'type' => 'view', 'id' => 'api/account.gdpr.export' ), 'verb' => 'read' ) );
        return array( 'format' => 'exp-user-export', 'exported' => gmdate( 'Y-m-d\TH:i:s\Z' ), 'account' => $rows[0] );
    }

    /**
     * @param array|null $record
     * @return array AccountDeletion (pure apart from the settings)
     */
    public static function deletionShape( $record, $mode, $days )
    {
        $iso = function ( $t ) { return gmdate( 'Y-m-d\TH:i:s\Z', (int)$t ); };
        return array( 'pending' => $record !== null, 'mode' => $mode === 'remove' ? 'remove' : 'deactivate',
                      'requested' => $record !== null ? $iso( $record['requested'] ) : null, 'due' => $record !== null ? $iso( $record['due'] ) : null,
                      'coolingOffDays' => (int)$days );
    }

    public static function deletionStatus( array $input, expApiOperationCall $call )
    {
        return self::deletionShape( expAccountDeletion::pending( (int)$call->user->attribute( 'contentobject_id' ) ),
                                    expAccountDeletion::mode(), expAccountDeletion::coolingOffDays() );
    }

    public static function deletionRequest( array $input, expApiOperationCall $call )
    {
        $user = $call->user;
        $id = (int)$user->attribute( 'contentobject_id' );
        $mode = expAccountDeletion::mode();
        if ( $mode === 'disabled' )
            throw new expApiProblem( 403, 'This site takes no deletion requests through the API.', 'forbidden' );
        self::reauthenticate( $call, (string)$input['currentPassword'], 'account.gdpr.deletion.request' );
        if ( (string)$input['confirmLogin'] !== (string)$user->attribute( 'login' ) )
            throw new expApiProblem( 422, 'confirmLogin is not the login of this account.', 'invalid' );
        $refusal = expAccountDeletion::refusal( $id, $mode );
        if ( $refusal === 'protected' )
            throw new expApiProblem( 409, 'This account is protected and cannot be deleted (an administrator account, or the last one).', 'protected' );
        if ( $refusal !== '' )
            throw new expApiProblem( 409, 'Deletion requests are not set up on this site (' . $refusal . ').', 'not_configured' );
        $had = expAccountDeletion::pending( $id ) !== null;
        $record = expAccountDeletion::request( $id, 'api' );
        if ( !$had )
            self::noteEvent( self::GDPR_REQUESTED, array( 'action' => 'requested', 'due' => gmdate( 'Y-m-d\TH:i:s\Z', $record['due'] ) ), $id );
        return self::deletionShape( $record, $mode, expAccountDeletion::coolingOffDays() );
    }

    public static function deletionCancel( array $input, expApiOperationCall $call )
    {
        $id = (int)$call->user->attribute( 'contentobject_id' );
        if ( expAccountDeletion::forget( $id, 'cancelled' ) )
            self::noteEvent( self::GDPR_REQUESTED, array( 'action' => 'cancelled', 'due' => '' ), $id );
        return self::deletionShape( null, expAccountDeletion::mode(), expAccountDeletion::coolingOffDays() );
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
