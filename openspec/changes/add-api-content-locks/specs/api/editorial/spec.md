# api/editorial Specification (content locks; option B of the proposal)

## ADDED Requirements

### Requirement: One holder per object and language
The kernel SHALL let at most one user hold an object in a language for editing at a time, until the lock expires or is
released.

#### Scenario: A second editor asks for the lock
- **WHEN** user A holds object 57 in eng-GB and user B asks `editorial.lock.acquire` for it
- **THEN** the answer is 409 `locked` with A's id and name and the expiry, and A keeps the lock

### Requirement: Only an administrator breaks someone else's lock
`editorial.lock.forceRelease` SHALL release another user's lock only for a requester with `content/unlock`, and SHALL
write an audit record of it.

#### Scenario: An editor without content/unlock
- **WHEN** an editor without `content/unlock` asks to force-release A's lock
- **THEN** the answer is 403 and the lock stays

### Requirement: Off unless switched on
Without `content.ini [EditLockSettings] Enabled=true` the kernel SHALL write no lock and the lock operations SHALL not be
listed.

#### Scenario: A default install
- **WHEN** the settings are the defaults
- **THEN** editing and publishing behave as before and no lock operation is in the operation list
