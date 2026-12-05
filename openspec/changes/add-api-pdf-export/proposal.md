# Proposal

Feature set 30 of the headless program (PDF and document export), kernel part, after `add-api-migrations`. Meant for
upstream (se7enxweb/exponential).

## Why

Front ends and agents cannot get a PDF of content without a browser session on `content/pdf/<node>`, which draws it
inside the request and streams it. Long trees time out, and there is no signed, shareable file.

## What Changes

- The content job type `pdfexport` (`expContentJobPdfExport`): the kernel's PDF export (`expPDFExportGenerator::render()`,
  the templates of `content/pdf` and Setup > PDF export) draws a node, or a node and its children of chosen classes,
  as the job's owner, into the job store.
- The set `export` (`expApiExportOperations`): `export.pdf` (plan with `dryRun`, or start), `export.pdfJob`,
  `export.pdfDownload` and the file route `/export/pdf/{id}/file` for a signed address. Policy `content/pdf`, checked
  again per node; owner or `content/jobs`.
- The set `bulk` hands out the file of any job type with one (`FILE_TYPES`: contentexport, pdfexport); the signing,
  the file route and the spawning of the worker are shared.

## Capabilities

### New Capabilities
- `api/export`: content as PDF through the API contract.

## Impact

Kernel: `kernel/classes/api/`, `kernel/classes/contentjob/`, `settings/content.ini`, `settings/rest.ini`, EN and DE
documentation, tests. Off by default.
