# Accounts (self-service)

**What this is.** The feature set `account` ([Feature sets](feature-sets.md)) gives a signed-in user's front end the
self-service it needs, through the API contract: who the request acts as, the profile and picture, the e-mail address,
the password, the sessions, the preferences a site opens to the API, the user's own API keys (list, make, revoke), and
the data export and deletion requests (GDPR).

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `account.me` | `GET /api/content/v1/account/me` | `accountMe` | content id, login, e-mail, name, groups, `signedInWith` (apiKey, token, session) |
| `account.preferencesGet` | `GET /api/content/v1/account/preferences` | `accountPreferencesGet` | the preferences of `[AccountApiSettings] PreferenceList[]` with their values |
| `account.preferencesSet` | `PATCH /api/content/v1/account/preferences` `{name, value}` | `accountPreferencesSet` | set one of them |
| `account.apiKeysList` | `GET /api/content/v1/account/api-keys` | `accountApiKeysList` | the user's keys (name, prefix, scopes, siteaccesses, status, created, expires, last used), whether and with what a new one may be made |
| `account.apiKeysCreate` | `POST /api/content/v1/account/api-keys` `{name, scopes, days, siteAccesses?}` | `accountApiKeysCreate` | a new key; **the token is answered once** |
| `account.apiKeysRevoke` | `DELETE /api/content/v1/account/api-keys/{id}` | `accountApiKeysRevoke` | revoke one of the user's keys (also the one the request uses) |

**Off by default.** Switch it on per siteaccess, and open the preferences you want:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=account

[AccountApiSettings]
PreferenceList[]=theme
```

## Rules

- **Signed-in users only, never a public request**: anonymous answers 401.
- **An API key never makes a key.** `accountApiKeysCreate` with an API key answers 403 `forbidden`: a key that leaked
  cannot plant a spare. Make keys signed in with a session (the GraphQL session end point `graphql/query` with the
  form token in `X-CSRF-Token`) or an OAuth token.
- A new key gets **no scope the user could not give it** on the page *API access* (422 `invalid`), one of the offered
  lifetimes (`expiryDays`; 422 otherwise), and the user's active keys stay within `[ApiKeySettings] MaxKeysPerUser`
  (409 `conflict`). Making and revoking are written to the audit (`access.apikey.create`, `.revoke`, `via: api`).
- A key answer never holds the secret, its hash or its salt; the token of a new key is answered once.
- A key of another user answers 404, like an unknown one.
- **The second factor is never touched through the API** (owner rule: 2FA on the web form only). The password, the
  e-mail address and a deletion request need the current password, are refused with an API key (403 `forbidden`) and
  for an account with two-step sign-in (403 `web_form_required`).
- Preferences are only those of `PreferenceList[]` (none by default); any other name answers 400.

## Examples

```bash
curl -s -H 'Authorization: Bearer expk_...' https://www.example.com/api/content/v1/account/me
# {"id":14,"login":"admin","email":"...","name":"Administrator User","groups":[{"id":12,"name":"Administrator users"}],"signedInWith":"apiKey"}

curl -s -X DELETE -H 'Authorization: Bearer expk_...' https://www.example.com/api/content/v1/account/api-keys/4
```

```graphql
mutation { accountApiKeysCreate(name: "Shop front end", scopes: ["graphql:read"], days: 90) { key { id prefix expires } token } }
```

## Errors

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a preference outside `PreferenceList[]` |
| 401 | `unauthorized` | not signed in |
| 403 | `forbidden` / `insufficient_scope` | making a key with an API key; a user who may not make keys; a mutation with a read-only key |
| 404 | `not_found` | a key that is not the user's |
| 409 | `conflict` | already `MaxKeysPerUser` active keys |
| 422 | `invalid` | a scope the user may not give, a lifetime not offered, an empty name, an unknown siteaccess |

## Password and sessions

| Operation | REST | What |
|---|---|---|
| `account.password.change` | `POST /api/content/v1/account/password` | `currentPassword`, `newPassword`; the password rules of the console (`expUserManager::passwordProblems()`) apply |
| `account.sessions.list` | `GET /api/content/v1/account/sessions` | the user's running sessions, the current one first: `id`, `current`, `label`, `browser`, `os`, `device`, `method`, `siteaccess`, `ip` (as shortened as the site keeps it), `country`, `created`, `lastActive`, `remember` |
| `account.sessions.revoke` | `DELETE /api/content/v1/account/sessions/{id}` | ends one session |
| `account.sessions.revokeOthers` | `POST /api/content/v1/account/sessions/revoke-others` | ends every session but this one |

A password is never changed with an API key (403 `forbidden`: a key that leaked must not lock its user out), nor for
an account with two-step sign-in (403 `web_form_required`: the API never touches the second factor), nor in demo mode
for a protected account. A wrong current password answers 403 `wrong_password` and is audited
(`access.user.password.change.failed`), as on the web form; a weak one 422 with the rules it breaks. The sessions are
those of the session tracking of the kernel (Account > Sessions), offered where its table exists; the full address and
the user agent are never answered.

## Profile and picture

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `account.profile.get` | `GET /api/content/v1/account/profile` | `accountProfileGet` | the fields of the user's own object (`identifier`, `name`, `datatype`, `value`, `editable`), the picture field and picture |
| `account.profile.update` | `PATCH /api/content/v1/account/profile` `{fields: [{identifier, value}]}` | `accountProfileUpdate` | change fields of `ProfileFieldList[]`, published as a new version; answers the profile |
| `account.avatar.set` | `PUT /api/content/v1/account/avatar` `{name, data, alternativeText?}` | `accountAvatarSet` | a new picture (JPEG, PNG, GIF or WebP, `data` base64) in the image field `AvatarField` |
| `account.avatar.delete` | `DELETE /api/content/v1/account/avatar` | `accountAvatarDelete` | remove the picture |

- Fields are answered only where the field rules of the API allow them (`expApiOperationCall::fieldShown()`,
  graphql.ini `HiddenFieldList[]`, `HiddenDatatypeList[]` ...); the account itself (`ezuser`), passwords and the
  two-factor setup (`sevenxauthentication2fa`) never, whatever those rules say. An image field is answered as the address of its original.
- Only the fields of `[AccountApiSettings] ProfileFieldList[]` (none by default) are changed, and only text-like
  datatypes: `ezstring`, `eztext`, `ezinteger`, `ezfloat`, `ezboolean` (`0`/`1`), `ezurl` (http or https), `ezemail`.
  A value is checked before anything is written (one line for `ezstring` and its length, numbers, no control
  characters, a required field not empty): 422 `invalid` with `errors`, nothing changed.
- Changing the profile and the picture needs the policy `user/selfedit` (as the page *Edit my account*); without it
  the operations are not listed.
- A picture is at most `AvatarMaxBytes` (2 MiB by default), the class attribute's own limit and graphql.ini
  `MaxUploadSize`; it passes the upload checks of the API (`UploadCheckList[]`) and the image checks of the kernel.
  No picture field: 409 `not_configured`.
- The login and the e-mail address are not profile fields: the address changes through `account.email.change`.

## E-mail address

`account.email.change` (`POST /api/content/v1/account/email` `{currentPassword, newEmail}`) asks for a new address as
every other way does (`expMailAddressChange`): with `mailpreferences.ini [EmailChangeSettings] Confirm=enabled` (the
default) a confirmation link goes to the new address, the old one is told, and the account keeps its address until the
link is followed (`status: pending_confirmation`); with `Confirm=disabled` it changes at once (`changed`). The answer
shows the new address masked. The address rules of the console apply (valid; with `RequireUniqueEmail` no other
account's): 422 `invalid`. A wrong current password answers 403 `wrong_password` and is audited as a failed
re-authentication (`access.session.reauth.failed`).

## Data export and deletion (GDPR)

| Operation | REST | What |
|---|---|---|
| `account.gdpr.export` | `GET /api/content/v1/account/gdpr/export` | `{format, exported, account}`: `account` is the account as `exp:user:export` writes it: `id`, `login`, `email`, `first_name`, `last_name`, `name`, `enabled`, `states`, `groups`, `main_group`, `last_visit`, `login_count`; never a password or its hash |
| `account.gdpr.deletion.status` | `GET /api/content/v1/account/gdpr/deletion` | whether a request is pending, when it was asked and when it is due |
| `account.gdpr.deletion.request` | `POST /api/content/v1/account/gdpr/deletion` `{currentPassword, confirmLogin}` | ask to delete the account; the login typed again |
| `account.gdpr.deletion.cancel` | `DELETE /api/content/v1/account/gdpr/deletion` | cancel it before it is due |

The export is the row of `exp:user:export` (`expUserBulk::export()`), not a second export; reading it is audited as
`access.view.sensitive`. Deletion has no code of its own either: a request is remembered (one `ezsite_data` row,
`expAccountDeletion`), the account keeps working, and after the cooling-off period the cronjob `accountdeletions.php`
(group `infrequent`, or `php runcronjobs.php accountdeletions`) carries it out as the user of
`[UserSettings] UserCreatorID`, through the paths of the administration:

```ini
[AccountApiSettings]
# disabled (default: the deletion operations are not offered), deactivate or remove
SelfDeletion=deactivate
DeletionCoolingOffDays=14
```

- `deactivate`: "Deactivate and move" (`expUserDeactivation`, needs `site.ini [UserSettings] DeactivateAndMove=enabled`
  and the group for deactivated accounts): disabled and moved, an administrator can undo it.
- `remove`: the removal of the administration (`expUserManager::delete()`, audited as `access.user.remove`), for good.

A protected account (anonymous, the creator, the administrator account) and the last administrator answer 409
`protected` and are never removed; a request or cancellation is audited (`access.user.deletion.request`,
`access.user.deletion.cancel`). Asking again keeps the first date.

## Events

`account.updated` (`fields`: the changed field names, `email` for an address that changed) and
`account.gdpr.requested` (`action`: requested or cancelled, `due`) are declared for one recipient: only the user the
account is heard them, over the GraphQL subscription stream or `events.feed`; they **never go to a webhook**.

## Errors of the later operations

| HTTP | `code` | When |
|---|---|---|
| 400 | `bad_request` | a picture whose `data` is not base64 |
| 403 | `forbidden` | an API key for e-mail change or deletion |
| 404 | `not_found` | the deletion operations while `SelfDeletion=disabled` (they are not offered) |
| 403 | `web_form_required` | an account with two-step sign-in |
| 403 | `wrong_password` | the current password is wrong |
| 409 | `not_configured` | no picture field; `deactivate` without DeactivateAndMove |
| 409 | `protected` | deletion of a protected account or the last administrator |
| 422 | `invalid` / `too_large` / `refused` | a field or value not allowed, a picture too large or not an image, a workflow stopped the publish |

## Tests

`tests/tests/kernel/classes/api/expApiAccountOperationsTest.php`: descriptors, signed-in only and never public, an API
key never makes a key, preferences by the list only, no secret in a key answer, no re-authentication with a key,
profile fields by the list and the field rules, values checked, deletion records and their cooling-off period, the
kernel paths of export and deletion, recipient-only events.

## Related pages

- [Authentication](authentication.md)
- [Feature sets: operations on the contract](feature-sets.md)
