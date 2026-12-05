# Proposal

Feature set S18 of the headless program, kernel part (after `add-api-extension-takeover`; the expqueue set `jobs`
shipped in expqueue 0.1.13). Meant for upstream (se7enxweb/exponential).

## Why

Large subtree operations (remove, copy, move, hide, section, state, locations) run as content jobs with locks,
batches and resume, but only the administration and the ezjscore services could start and follow them. Front ends
and agents need them on the contract, with a dry run that shows what an operation would touch before it runs.

## What Changes

- The set `bulk` (`expApiBulkOperations`): `bulk.contentJobTypes`, `bulk.contentJobs.list`, `.get`, `.start`
  (with `dryRun`), `.cancel`.
- `rest.ini [BulkApiSettings] ContentJobTypeList[]`: the types the API may start (the subtree types by default).
- Visibility as on the job pages: owner, `content/jobs`, unlimited `content/remove` (`content/create` for a copy).

## Capabilities

### New Capabilities
- `api/bulk`: content jobs on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
