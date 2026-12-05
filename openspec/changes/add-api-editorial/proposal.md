# Proposal

Set 7 of the headless program (versions and editorial), after `add-api-pdf-export` and the merge of #399
(`inboxIsApprover`). Meant for upstream (se7enxweb/exponential).

## Why

Editorial front ends and agents had versions, differences and approvals only in the admin and the ezjscore services.

## What Changes

- The set `editorial` (`expApiEditorialOperations`): versions, version, diff (secret fields never answered), drafts
  create and discard, schedule (read), the collaboration inbox (`expCollaborationInbox`) and approve, reject and
  comment of approvals, by approvers as `inboxIsApprover` says. Internal; the kernel's permission checks per object
  and version.

## Capabilities

### New Capabilities
- `api/editorial`

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
