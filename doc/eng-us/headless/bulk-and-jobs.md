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
| `bulk.contentJobs.cancel` | `POST /api/content/v1/bulk/content-jobs/{id}/cancel` | `bulkContentJobsCancel` | a queued or failed job at once, a running one after its current batch |

The types offered are those of `rest.ini [BulkApiSettings] ContentJobTypeList[]` that are registered
(`content.ini [ContentJobSettings] JobTypes[]`): by default `remove`, `copy`, `move`, `hide`, `reveal`, `section`,
`state`, `addlocation`, `removelocation`. Package installs, audit exports, help manuals, transfers and moderation stay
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
finished job), 403 (`all=true` without `content/jobs`). Creating and cancelling are audited by the engine
(`content.job.create`, `content.job.cancel`).

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=bulk
```

**Later in this set:** imports (CSV, JSON lines, sqliimport sources) and exports (JSON lines, CSV, signed download)
with a dry run, the migrations of `exp:migration:*`, and progress as events.
