# Accounts (self-service)

**What this is.** The feature set `account` ([Feature sets](feature-sets.md)) gives a signed-in user's front end the
self-service it needs, through the API contract: who the request acts as, the preferences a site opens to the API, and
the user's own API keys (list, make, revoke).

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
- **The second factor is never touched through the API** (owner rule: 2FA on the web form only). Password and e-mail
  changes are not in this set yet; when they come, an account with 2FA answers `web_form_required`.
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

## Next in this set

Profile update, avatar (with the media set's signed uploads), e-mail change with confirmation, and GDPR export and
deletion requests (with the jobs set).

## Tests

`tests/tests/kernel/classes/api/expApiAccountOperationsTest.php`: descriptors, signed-in only and never public, an API
key never makes a key, preferences by the list only, no secret in a key answer.

## Related pages

- [Authentication](authentication.md)
- [Feature sets: operations on the contract](feature-sets.md)
