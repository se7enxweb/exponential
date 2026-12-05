# Proposal

Feature set S18 of the headless program, kernel part 2 (after `add-api-bulk` and `add-api-commerce`). Meant for
upstream (se7enxweb/exponential).

## Why

Front ends, static builds and agents need content out (a subtree as a file) and in (rows of a class), planned before
anything is written and run in the background with the requesting user's rights, and the file of an export reachable
without handing out a session.

## What Changes

- Content job types `contentexport` (a subtree as JSON lines or CSV, read as the job's owner) and `contentimport`
  (objects of a class created or updated by remote id from JSON lines or CSV; validate() parses and plans, so a dry run
  answers rows, creates, updates and the first errors).
- `bulk.contentJobs.download`: a short-lived signed address of an export's file (secret `api_bulk_export_signing`,
  `[BulkApiSettings] ExportLinkTTL`), served by the REST route `.../content-jobs/{id}/file` without signing in.
- The answers of jobs carry the number of an import's rows, never the rows.
- `[BulkApiSettings] ContentJobTypeList[]` offers both; `MaxExportItems`, `MaxImportBytes`.

## Capabilities

### Modified Capabilities
- `api/bulk`: exports and imports.

## Impact

Kernel: `kernel/classes/contentjob/`, the bulk set, the operation REST controller (one route), `settings/content.ini`,
`settings/rest.ini`, EN and DE documentation, tests. Off with the set.
