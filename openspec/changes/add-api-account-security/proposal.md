# Proposal

Set 15 (accounts), later part: password change and sessions, after `add-api-media-focal`. Meant for upstream.

## Why

Apps had no way to change a password or end a lost device's session.

## What Changes

- `account.password.change` (never with an API key, never for 2FA accounts: web_form_required; the console's password rules; audited on a wrong current password).
- `account.sessions.list|revoke|revokeOthers` on the kernel's session tracking; shortened addresses only.

## Capabilities

### Modified Capabilities
- `api/account`

## Impact

Kernel: `kernel/classes/api/sets/expapiaccountoperations.php`, EN and DE documentation, tests. Off by default.
