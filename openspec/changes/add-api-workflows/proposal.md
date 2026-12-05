# Proposal

A new feature set `workflows` on the API contract: workflows, triggers and workflow processes, read, and the cancel of
a waiting process. Meant for upstream.

## Why

A process waiting for an approver, a deferred publish or a user who left a payment page could only be seen and
cancelled on the administration's process list. A monitoring front end or an operator's dashboard had no
machine-readable way to see what waits, for how long, and to cancel what is stuck.

## What Changes

- `workflows.list` and `workflows.get`: workflows with groups, events (type, description, never their settings) and
  triggers.
- `workflows.triggers`: every trigger with the operation in words (`Processlist::triggerLabel()`).
- `workflows.processes` and `workflows.process`: through `Processlist::statusConditions()`, `processView()`,
  `approvalItems()`, `statusCounts()` and `summary()`, so the filters, words and overview are the process list's; the
  memento key is never shown and the content name only when the requester may read it.
- `workflows.processes.cancel`: `Processlist::cancelProcess()` (pending version back to a draft, approval closed,
  mementos removed), scope `edit`.
- Policies `workflow/*` and `trigger/*`, never a public request; every operation names its problems. Off by default.

## Capabilities

### New Capabilities
- `api/workflows`

## Impact

Kernel: `kernel/classes/api/sets/expapiworkflowoperations.php`, `settings/rest.ini` (ProviderList),
`autoload/ezp_kernel.php`, EN and DE documentation, a test. No schema change.
