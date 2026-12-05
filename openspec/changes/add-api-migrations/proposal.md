# Proposal

Set 18 of the headless program (bulk, migration and jobs), the last kernel part, after `add-api-feeds`. Meant for
upstream (se7enxweb/exponential).

## Why

The migrations had their own hand-written GraphQL fields (`expMigrationGraphQLExtension`) outside the one contract:
no REST, no OpenAPI, no generated client. Content jobs had progress only on their pages and in `bulk.contentJobs.get`:
a client had to poll each job.

## What Changes

- The set `migration` (`expApiMigrationOperations`) takes over `migrationStatus`, `migrations`, `migrationRuns` and
  `migrationRun` with the mechanism of `add-api-extension-takeover`: the same names, arguments, defaults, descriptions
  and types (a test compares both schemas field by field and the answers to the same query), plus REST at
  `/api/content/v1/migration`. Policy `migration/read`, internal, read only. While the set is on, the hand-written
  extension steps aside; off, it serves as before.
- A descriptor may keep a field name that is not `<set><Name>` (`name`: `migrations`), starting with the set and not
  taken.
- `expApiOperationEventProvider`: a set declares event kinds of its own, registered while it is on (through the GraphQL
  extension of the catalogue, as a package's kinds are).
- The set `bulk` declares `job.started`, `job.progress` (every 5 percent at most), `job.finished` and `job.failed`; the
  content job worker writes them at once (`expContentJobEvents`). Fields: job id, type, state, counts; policy
  `content/jobs`.

## Capabilities

### New Capabilities
- `api/migration`: the state of the migrations on the contract.

### Modified Capabilities
- `api/bulk`: the progress of content jobs as events.

## Impact

Kernel: `kernel/classes/api/`, `kernel/classes/contentjob/`, `kernel/classes/migration/expmigrationgraphqlextension.php`,
`settings/rest.ini`, EN and DE documentation, tests. Off by default; nothing changes for a site with the sets off.
