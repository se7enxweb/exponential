# Proposal

Feature set 23 of the headless program ("capabilities"), after `add-api-commerce-basket`. Meant for upstream
(se7enxweb/exponential).

## Why

Front ends show actions the user cannot take and learn it only from a refusal. The kernel knows per node what a user
may do (the admin's buttons ask the same functions); the contract did not say it.

## What Changes

- The set `access` (`expApiAccessOperations`): `access.capabilities` (per node: read, edit, remove, hide, move,
  locations, the classes creatable below, the languages editable and addable, diff) and `access.check`
  (module/function pairs as yes, limited or no). Public; for the requester only; limitations never answered.

## Capabilities

### New Capabilities
- `api/access`: what the requester may do.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
