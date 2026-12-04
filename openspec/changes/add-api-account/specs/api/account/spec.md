# api/account Specification

## Purpose

Lets the front end of a signed-in user read who it acts as, a few preferences and the user's own API keys through the
API contract.

## Requirements

### Requirement: No key from a key
`account.apiKeysCreate` SHALL answer 403 `forbidden` when the request is signed in with an API key.

#### Scenario: A leaked key tries to plant a spare
- **WHEN** a request signed in with an API key asks to make a key
- **THEN** the answer is 403 and no key is made

### Requirement: No wider scope
`account.apiKeysCreate` SHALL refuse with 422 `invalid` any scope the user could not give a key on the page API access,
and any lifetime not offered.

#### Scenario: Scope the user does not have
- **WHEN** a user asks for a scope outside the scopes offered to them
- **THEN** the answer is 422 and no key is made

### Requirement: Own keys only
`account.apiKeysRevoke` SHALL answer 404 for a key of another user, as for an unknown key.

#### Scenario: Someone else's key id
- **WHEN** a user revokes a key id that belongs to another user
- **THEN** the answer is 404 and the key stays active

### Requirement: Preferences by allowlist
`account.preferencesSet` SHALL refuse with 400 any preference outside `[AccountApiSettings] PreferenceList[]`.

#### Scenario: An administration preference
- **WHEN** a user sets admin_navigation_content through the API
- **THEN** the answer is 400 and the preference is unchanged
