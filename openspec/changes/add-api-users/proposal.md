# Proposal

A new feature set `users` on the API contract: the directory of user accounts for administrators, read only, as the
page Check user accounts (`user/hygiene`) lists them. Meant for upstream.

## Why

An administration front end, an access review or a clean-up script needs the user accounts with their state: enabled,
waiting for activation, locked after failed sign-ins, never signed in, not seen for a year, without an object or a
location, sharing a login or an address; with their groups and roles. The page Check user accounts has all of this,
but no API did: the services bridge offers only untyped functions open to every signed-in user, and those that answer
other users' data were taken off its allowlist (field privacy).

## What Changes

- `users.list` (filters of the page plus the console's `enabled` and `unactivated`, `days`, `groupNodeId`, search,
  orders, paging), `users.groups` (the user groups with members, subgroups and the roles assigned to each) and
  `users.get` (one account with every role assignment, `via` user or group, with its limitation, and the profile
  fields) under `/api/content/v1/users`.
- The list is made by `expUserHygiene`, the page's own code: the same SQL, filters, orders and states.
- E-mail addresses only for `role/assign`, as on the page; `duplicate_email` and the order `email` answer 403 without
  it.
- Never a password, hash, hash type, account key, session or passkey. Profile fields through
  `expApiOperationCall::showsField()`, never `ezuser`, `ezpassword` or `sevenxauthentication2fa`, and only with
  `content/read` on the account's object.
- `[EzjscoreBridgeSettings] SupersededFunctionList[expusergroup::rolesOf]=users.groups`; the other bridged user reads
  are open to every signed-in user, a different audience, and stay.
- Policy `user/hygiene`, never a public request, read only. Off by default.

## Capabilities

### New Capabilities
- `api/users`

## Impact

Kernel: `kernel/classes/api/sets/expapiuseroperations.php`, `settings/rest.ini`, `autoload/ezp_kernel.php`, EN and DE
documentation, tests. No schema change; the page user/hygiene is unchanged.
