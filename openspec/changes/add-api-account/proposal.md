# Proposal

Feature set S15 of the headless program (after `add-api-webhooks`). Meant for upstream (se7enxweb/exponential).

## Why

A headless front end of signed-in users needs "who am I", a few user preferences, and the user's own API keys without
the web interface. The kernel has all of it (eZPreferences, expApiKey, the page API access) but not on the contract.

## What Changes

- The set `account` (`expApiAccountOperations`), for signed-in users only, never public:
  - `account.me`: content id, login, e-mail, name, groups, how the request signed in.
  - `account.preferencesGet` / `account.preferencesSet`: only the preferences of `rest.ini [AccountApiSettings]
    PreferenceList[]` (none by default).
  - `account.apiKeysList`, `account.apiKeysCreate` (token answered once), `account.apiKeysRevoke` (own keys only).
- An API key never makes a key; a new key gets no scope the user could not give it, an offered lifetime, and stays
  within MaxKeysPerUser; making and revoking are audited.
- The second factor is never touched through the API.

## Capabilities

### New Capabilities
- `api/account`: self-service of the signed-in user on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`, `[AccountApiSettings]`), EN and DE
documentation, tests. Off by default. Profile, avatar, e-mail, password, sessions and GDPR requests follow.
