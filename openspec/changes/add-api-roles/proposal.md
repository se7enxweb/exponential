# Proposal

A new feature set `roles` on the API contract: the roles of the installation, read only. Meant for upstream.

## Why

An access review or an administration front end had no machine-readable way to see which roles exist, what their
policies allow and to whom they are assigned, short of the administration's HTML pages or the database.

## What Changes

- `roles.list`: every published role with its counts of policies and assignments (`eZRole::assignmentCounts()`).
- `roles.get`: one role with its policies and their limitations.
- `roles.assignments`: the users and groups it is assigned to, with each assignment's limitation, paged and filtered
  through `eZRole::assignmentRows()` / `assignmentCount()`, sorted as the role view sorts them.
- Policy `role/*`, never a public request; only queries; every operation names its problems. Off by default.

## Capabilities

### New Capabilities
- `api/roles`

## Impact

Kernel: `kernel/classes/api/sets/expapiroleoperations.php`, `settings/rest.ini` (ProviderList), EN and DE
documentation, a test. No schema change.
