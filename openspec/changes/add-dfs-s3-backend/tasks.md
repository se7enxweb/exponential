# Tasks

Abbreviations (`$WT_ROOT` = the local worktree root on the external disk): **WT** = the change's worktree under `$WT_ROOT/exponential-dfs-s3`.
**MINIO** = a MinIO container for the suite (`docker run -d -p 9000:9000 minio/minio server /data`), path-style,
throwaway bucket per run. Run lines of suites are copied from `.github/workflows/tests.yml`.

## 1. Dependency and settings

- [ ] 1.1 Add `aws/aws-sdk-php` to `suggest` and `require-dev` in `composer.json`; verify `composer validate` passes and `composer install` in WT pulls the SDK.
- [ ] 1.2 Add the `[eZDFSS3Settings]` block with comments to `settings/file.ini` (D3) and the `DFSBackend` option to the comment above `DBBackend`; verify `deploy/ci/lint-extensions.sh` and an INI parse with a cold INI cache.

## 2. Backend

- [ ] 2.1 Write the key-mapping and dot-segment tests, then `expDFSFileHandlerS3Backend::build()` and key mapping (D2, D3, D5); verify the unit tests and the missing-SDK message (Scenario: SDK not installed).
- [ ] 2.2 Implement writes (`copyToDFS` incl. multipart, `createFileOnDFS`, `copyFromDFSToDFS`) (D6); verify with MINIO: round trip and the 200 MB multipart case with a memory assertion (Scenario: Upload on one instance, read on another; Scenario: Binary-safe content; Scenario: Upload above the part size).
- [ ] 2.3 Implement reads (`copyFromDFS` via temp file and rename, `getContents`, `passthrough` with range, `existsOnDFS`, `getDfsFileSize`) (D7); verify with MINIO, including a request log that shows the `Range` header (Scenario: Range request for a video).
- [ ] 2.4 Implement `renameOnDFS`, `delete` (single, array in batches), `getFilesList` (D8, D9); verify with MINIO including an interrupted rename by a fault-injection test double (Scenario: Process stops after the copy).
- [ ] 2.5 Implement `applyServerUri` (D10); verify the image URL with and without `PublicBaseUrl` (Scenario: CDN in front of the bucket; Scenario: No public base URL).
- [ ] 2.6 Error handling and logging without credentials (D4); verify a test with a denied bucket policy in MINIO asserts the log line has bucket, operation and error code and no key or secret (Scenario: Access denied).
- [ ] 2.7 Run the DFS backend parity checks against the S3 backend with MINIO and a throwaway metadata database (D12); verify all parity checks pass (Scenario: Parity suite). Add the run to `.github/workflows/tests.yml` with a MinIO service.

## 3. Commands

- [ ] 3.1 `exp:cluster:s3:check` with orphan report and delete (D11); verify against MINIO: missing bucket, correct setup, orphan listing and deletion (Scenario: Bucket missing; Scenario: Everything in order; Scenario: Report only; Scenario: Delete orphans).
- [ ] 3.2 `exp:cluster:s3:migrate` with `--from-mount`, `--dry-run`, resume (D11); verify a migration of a fixture storage, an interrupted run resumed, and a dry run that writes nothing (Scenario: Resume after an interruption; Scenario: Dry run).

## 4. Documentation

- [ ] 4.1 Feature page `doc/eng-us/features/6.0/dfs-s3-backend.md`: settings, IAM policy (least privilege on bucket and prefix), CDN setup, migration and rollback; verify every command on the page runs as written against MINIO.
- [ ] 4.2 Manual check against a real AWS bucket in `eu-central-1` with an IAM role (no keys): check command, migration of a small storage, page and image delivery; record the result in the verify notes.
- [ ] 4.3 Kernel table row in AGENTS.md for the new files and the `file.ini` block; verify `openspec/bin/ref --check` reports 0 errors.

## 5. Owner decisions 2026-12-15

- [ ] 5.1 Secret names instead of key values (`AccessKeyIdSecret`, `SecretAccessKeySecret`) through `expSecrets`; verify an INI with only `env:` names connects to MINIO and no value appears in any log line.
- [ ] 5.2 Endpoint and path-style tested against MINIO in CI; feature page sections for STACKIT, OTC OBS and GCS.
- [ ] 5.3 Presigned uploads (D13) for the admin datatypes, front-end forms with the request shield's upload budget, and the REST/headless upload endpoint; verify against MINIO: upload, MIME refusal, size refusal, expired URL, staging cleanup.
- [ ] 5.4 Throwaway copy of a real installation on MinIO (podman on the build host): page, image and download delivery, upload, migration and rollback; listed for removal afterwards.

## Workflow follow-up

- Offer the change upstream as a PR to `se7enxweb/exponential` with #16915 in the description.
- Archive the change after review.
