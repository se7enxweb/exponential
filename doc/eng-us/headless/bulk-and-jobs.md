# Bulk operations and content jobs

**What this is.** The feature set `bulk` ([Feature sets](feature-sets.md)) puts the kernel's content jobs on the
contract: the large subtree operations that run in batches in the background, with locks, a checkpoint per batch,
cancel and resume (`kernel/classes/contentjob/`, the job pages under `content/jobs`). A front end or an agent plans an
operation without writing anything, starts it, follows its progress and cancels it. The jobs of the job queue
(expqueue) are the set `jobs` of that extension.

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `bulk.contentJobTypes` | `GET /api/content/v1/bulk/content-job-types` | `bulkContentJobTypes` | the types the API may start, with their parameters |
| `bulk.contentJobs.list` | `GET /api/content/v1/bulk/content-jobs[?state=&all=&limit=&offset=]` | `bulkContentJobsList` | jobs, newest first: own ones, everybody's with `all=true` and `content/jobs` |
| `bulk.contentJobs.get` | `GET /api/content/v1/bulk/content-jobs/{id}` | `bulkContentJobsGet` | one job: state, progress, result, error |
| `bulk.contentJobs.start` | `POST /api/content/v1/bulk/content-jobs` | `bulkContentJobsStart` | `{type, params, dryRun}`: with `dryRun: true` the plan only (nodes, locks, the job holding one of them), nothing written; otherwise the job is created and its worker started |
| `bulk.contentJobs.download` | `GET /api/content/v1/bulk/content-jobs/{id}/download` | `bulkContentJobsDownload` | a signed address of the file of a finished export (see below) |
| `bulk.contentJobs.cancel` | `POST /api/content/v1/bulk/content-jobs/{id}/cancel` | `bulkContentJobsCancel` | a queued or failed job at once, a running one after its current batch |

The types offered are those of `rest.ini [BulkApiSettings] ContentJobTypeList[]` that are registered
(`content.ini [ContentJobSettings] JobTypes[]`): by default `remove`, `copy`, `move`, `hide`, `reveal`, `section`,
`state`, `addlocation`, `removelocation`, `contentexport`, `contentimport`. Package installs, audit exports, help manuals, transfers and moderation stay
in the administration.

```bash
curl -s -X POST https://www.example.com/api/content/v1/bulk/content-jobs \
  -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"type":"hide","params":{"node_id":87},"dryRun":true}'
# {"dryRun":true,"plan":{"type":"hide","description":"Hide the subtree of node 87","nodes":5,"defaultMode":"now",
#  "nowAllowed":true,"locks":[{"path":"/1/2/81/86/87/","mode":"subtree"}],"lockedBy":null,"params":{...}},"job":null,"spawned":false}
```

**Who.** Signed-in users only, never a public request. Starting checks the rules of the type as the requesting user,
as the administration does (`content/remove`, `content/move` with the class allowed under the new parent,
`content/create`, `content/hide`, `section/assign`, `state/assign`, `content/manage_locations`). A job is seen by its
owner, by `content/jobs` (everybody's jobs) and by unlimited `content/remove` (`content/create` for a copy), as on
the job pages; any other job answers 404, as an unknown one. Mutations need the scope `edit` of an API key.

**Answers.** A job without the worker's process data, its batches and its log (those stay on the job pages). Errors:
404 `unknown_type` (a type not offered), 422 `refused` (the type refused the operation: a missing node, no
permission, a move into its own subtree), 409 `locked` (another job holds the subtree), 409 `conflict` (cancel of a
finished job), 403 (`all=true` without `content/jobs`). The download of an export: 404 for a job that is not an
export, 403 for anyone but its owner or `content/jobs`, 409 `not_ready` before the export is done, 503 `unavailable`
without a secret store to sign the download. Creating and cancelling are audited by the engine
(`content.job.create`, `content.job.cancel`).

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=bulk
```

## Exports and imports

Two more types of the same jobs carry content out and in. The file of an export is fetched from a signed address.

| Type | Parameters | What |
|---|---|---|
| `contentexport` | `node_id`, `class` (optional), `format` (`jsonl` or `csv`), `fields` (optional), `language` (optional) | the subtree as the requesting user may read it, main locations only, in path order, at most `[BulkApiSettings] MaxExportItems` (20000) |
| `contentimport` | `format` (`jsonl` or `csv`), `data` (the text, at most `MaxImportBytes`, 2 MB), `class`, `parent_node_id`, `update` (bool), `language` (optional) | objects of one class created below the parent, or updated by their remote id when `update` is true |

```bash
# export, then fetch the file
curl -s -X POST https://www.example.com/api/content/v1/bulk/content-jobs -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"type":"contentexport","params":{"node_id":2,"class":"article","format":"csv","fields":["title","intro"]}}'
curl -s https://www.example.com/api/content/v1/bulk/content-jobs/$JOB/download -H "Authorization: Bearer $KEY"
# {"url":"https://www.example.com/api/content/v1/bulk/content-jobs/$JOB/file?expires=...&signature=...","expires":"...",
#  "name":"export-$JOB.csv","format":"csv","bytes":912566,"sha256":"..."}
# plan an import: nothing is written
curl -s -X POST https://www.example.com/api/content/v1/bulk/content-jobs -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
  -d '{"type":"contentimport","params":{"format":"jsonl","class":"folder","parent_node_id":2,"data":"{\"remoteId\":\"b\",\"fields\":{\"name\":\"B\"}}"},"dryRun":true}'
```

**Records.** An export line (JSON lines) has `nodeId`, `objectId`, `remoteId`, `parentNodeId`, `classIdentifier`, `name`,
`language`, `urlAlias`, `published`, `modified` and `fields`: attribute identifier => the datatype's string format
(`toString()`). A CSV has the same base columns, then a column per field of `fields`, or of the class's attributes
when `class` is given (without either, no field columns); a value starting with `= + - @` gets a leading `'` against
spreadsheet formulas. An import reads the same: a JSON line with `remoteId` and `fields` (or the fields at the top
level), a CSV with a header line of `remoteId` and attribute identifiers. The base columns are ignored and the formula
guard is taken off, so an export of a class reads back as an import (`fromString()`).

**The dry run of an import** answers the plan: `rows`, `creates`, `updates`, the `columns` read, the columns
`ignored` (no attribute of the class), `errorCount` and the first 50 `errors` (line and reason: not JSON, a short CSV
line, a remote id twice, an existing remote id while `update` is false, an object the user may not edit, a row without
a field of the class). Creating needs `content/create` of the class below the parent, updating `content/edit` of each
object, checked as the requesting user before the job exists and again by the worker. A row that fails while the job
runs is skipped and listed in the result's `errors`; the result also has `created`, `updated` and `skipped`. A row
without a remote id gets `import:<job>:<line>`, so a batch run again after a crash does not create it twice. An
import takes the parent node's lock (node), so the parent is not moved or removed meanwhile.

**The download.** `bulk.contentJobs.download` (`GET .../content-jobs/{id}/download`) answers a signed address of the
file of a finished export, to its owner or `content/jobs`. The address works without signing in for `[BulkApiSettings]
ExportLinkTTL` seconds (600; 30 to 86400): treat it as a password. It is signed with the secret
`api_bulk_export_signing` (made on first use, Setup > Secrets); a tampered or expired address answers 403. The file goes
with the job when finished jobs are purged (`[ContentJobSettings] KeepDays`). The answers of the jobs carry the number
of an import's rows, never the rows.

## Job events

While the set `bulk` is switched on, the worker of every content job (started by the API, the admin or the console)
writes its progress into the event journal:

| Kind | When |
|---|---|
| `job.started` | the worker starts the job, or resumes it |
| `job.progress` | after a batch, at most every 5 percent (never 100) |
| `job.finished` | the job is done or cancelled (`state`) |
| `job.failed` | the job failed; it may be resumed |

Each carries `data`: `jobId`, `type`, `state`, `done`, `total`, `percent` and `source` (`content`): ids, states and
counts, never parameters or results. They are written at once, not when the worker ends, so a client that follows
`eventsFeed` (set `events`), a subscription or a webhook sees the job move. Who hears them: the policy `content/jobs`
(the declaration's policy). Nothing is noted where nobody listens or the set is off.

```bash
# the position of the end first (no after), then what came after it; package kinds are asked for by name
curl -s -H "Authorization: Bearer $KEY" "https://www.example.com/api/content/v1/events/feed?after=$POSITION&events=job.started,job.progress,job.finished,job.failed"
# {"events":[{"event":"job.started","data":{"jobId":"...","type":"contentexport","state":"running","done":0,"total":180,"percent":0,"source":"content"}, ...},
#            {"event":"job.progress","data":{...,"done":20,"percent":11}, ...}, ...
#            {"event":"job.finished","data":{...,"state":"done","done":180,"percent":100}, ...}],"position":"1.24267","lost":false,"more":false}
```

## Migrations

The set `migration` (`EnabledSetList[]=migration`, policy `migration/read`, never for a public request) puts the state
of the migrations on the contract. It takes over the GraphQL fields the kernel had defined by hand, under the same
names, arguments, defaults and types, so GraphQL clients keep working, and adds REST:

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `migration.status` | `GET /api/content/v1/migration/status` | `migrationStatus` | counts, environment, engine, lock, warnings, errors |
| `migration.list` | `GET /api/content/v1/migration?state=&source=` | `migrations(state, source)` | every migration found, with its state |
| `migration.runs` | `GET /api/content/v1/migration/runs?limit=&offset=` | `migrationRuns(limit = 20, offset = 0)` | the latest runs, newest first |
| `migration.run` | `GET /api/content/v1/migration/runs/{id}` | `migrationRun(id)` | one run and the migrations it wrote |

```bash
curl -s -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/migration/status
# {"pending":0,"failed":0,"orphans":0,"total":42,"ready":true,"environment":"production","engine":"mysql","lock":"","warnings":[],"errors":[]}
```

While the set is on, the hand-written schema extension (`expMigrationGraphQLExtension`) steps aside, so nothing is
defined twice; with the set off it serves the fields as before. One difference: a requester without
`migration/read` no longer sees the fields at all (before, they answered `null` or an empty list). REST answers a
missing run with 404, GraphQL with `null` as before. No migration runs through the API: that stays with the console
and Setup > Migrations, where the administration asks "Verify it's you".
