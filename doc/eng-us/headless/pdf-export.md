# Content as PDF

**What this is.** The feature set `export` ([Feature sets](feature-sets.md)) makes a PDF of a node, and of its children
if you want, in the background, and hands it out as a short-lived signed download. The PDF is drawn by the kernel's
PDF export, the same templates `content/pdf/<node>` and Setup > PDF export use (`node/view/pdf.tpl`,
`execute_pdf.tpl`, overridable per class, node or section), so a site's PDF design applies unchanged. The job and the
download are those of the set `bulk` ([Bulk operations and content jobs](bulk-and-jobs.md)).

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `export.pdf` | `POST /api/content/v1/export/pdf` | `exportPdf` (mutation) | `dryRun: true`: the plan (nodes, description), nothing written; else the job is created and its worker started |
| `export.pdfJob` | `GET /api/content/v1/export/pdf/{id}` | `exportPdfJob` | the job: `state`, `done`, `total`, `percent`, `error`, `bytes` once done |
| `export.pdfDownload` | `GET /api/content/v1/export/pdf/{id}/download` | `exportPdfDownload` | a signed address of the finished PDF: `url`, `expires`, `name`, `bytes`, `sha256` |
| (the file) | `GET /api/content/v1/export/pdf/{id}/file?expires=&signature=` | - | the PDF, `application/pdf`, without signing in while the signature is valid |

The input of `export.pdf`: `nodeId` (required), `tree` (the children too, one level, as a tree export of Setup > PDF
export), `classes` (class identifiers of the children a tree takes; default every class), `title` (a front page with
this title; default none), `dryRun`.

```bash
# plan, start, follow, download
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"nodeId":2,"tree":true,"classes":["folder","article"],"title":"Home"}' https://www.example.com/api/content/v1/export/pdf
# {"dryRun":false,"plan":{"description":"PDF of node 2 and its children","nodes":3,...},"job":{"id":"20261205-043619-af19df0a","state":"queued",...},"spawned":true}
curl -s -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/export/pdf/20261205-043619-af19df0a
# {"state":"done","done":3,"total":3,"percent":100,"bytes":34215,...}
curl -s -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/export/pdf/20261205-043619-af19df0a/download
# {"url":"https://www.example.com/api/content/v1/export/pdf/20261205-043619-af19df0a/file?expires=...&signature=...","name":"node-2.pdf","bytes":34215,"sha256":"..."}
```

```graphql
mutation { exportPdf(nodeId: 2, title: "Home") { plan { nodes } job { id state } } }
```

```ts
import { exportPdf, exportPdfJob, exportPdfDownload } from '@exponentialcms/api/export';
```

**Permissions.** The policy `content/pdf`, checked again for the node with its limitations (`canPdf()`, the rule of
`content/pdf/<node>`), and `content/read` of the node. Signed-in users only: a job belongs to a user. The worker draws
the PDF as that user, so the templates show only what they may read. A job and its download are for its owner or
`content/jobs`, as in the set `bulk`. The download address works without signing in for `[BulkApiSettings]
ExportLinkTTL` seconds (600) and is signed with the secret `api_bulk_export_signing`: treat it as a password. A
tampered or expired address answers 403.

**Events.** Where the set `bulk` is on too, the job's progress is in the job events (`job.started`, `job.finished`,
`job.failed`, type `pdfexport`); see [Bulk operations and content jobs](bulk-and-jobs.md#job-events).

**Errors.** 422 `refused`: no such node, not readable, no `content/pdf`, an unknown class. 404: a job of another user
or of another type. 409 `not_ready`: the download of a job that is not done.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=export
```

The job type is `content.ini [ContentJobSettings] JobTypes[pdfexport]=expContentJobPdfExport`; the file lies next to the
job (`var/<site>/jobs/content/<id>.pdf`) and goes with it when finished jobs are purged (`KeepDays`). The bulk set's
`bulkContentJobsDownload` also hands out a PDF job's file.

Tests: `tests/tests/kernel/classes/api/expApiExportOperationsTest.php` (no database).
