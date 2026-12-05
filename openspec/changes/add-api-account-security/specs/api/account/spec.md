# api/account Specification (delta)

## ADDED Requirements

### Requirement: No password change by key or for 2FA accounts
`account.password.change` SHALL refuse a request signed with an API key (403 forbidden) and an account with two-step sign-in (403 web_form_required).

#### Scenario: A key
- **WHEN** a client with an API key changes the password
- **THEN** the answer is 403 and nothing changes

### Requirement: Own sessions only
`account.sessions.revoke` SHALL end only a running session of the requester.

#### Scenario: Another session id
- **WHEN** a user revokes a session id that is not theirs
- **THEN** the answer is 404
