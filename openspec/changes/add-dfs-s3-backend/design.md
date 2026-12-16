# Design: Amazon S3 as file storage of the DFS cluster

## Context

See proposal.md - Why. The DFS file handler (`eZDFSFileHandler`) talks to two backends: a metadata backend in the
database (MySQLi, PostgreSQL, SQLite, Oracle, MongoDB) and a file backend that implements
`eZDFSFileHandlerDFSBackendInterface` (12 methods). The file backend is chosen by
`file.ini [eZDFSClusteringSettings] DFSBackend` and built by `eZDFSFileHandlerBackendFactory::buildHandler()`, which
calls `build()` when the class implements `eZDFSFileHandlerDFSBackendFactoryInterface`. The only file backend today
is `eZDFSFileHandlerDFSBackend` (`dfsbackends/dfs.php`), which needs a writable `MountPointPath`.

Locking for cache generation lives in the metadata backend, not in the file system, so an object store without
locks is sufficient.

## Goals / Non-Goals

Goals: a drop-in file backend for AWS S3; credentials from the AWS provider chain; streaming for large files;
CDN URLs; a check and a migration command.

Non-goals: non-AWS endpoints (configurable, untested, see proposal); browser-direct uploads; changes to the
metadata backends or to `eZDFSFileHandler`.

## Architecture rules touched

- **New functionality in an extension, kernel changes surgical:** the backend is a new class next to the existing
  DFS backends, because the factory and the parity checks live in the kernel and upstream ships every DFS backend
  there. No existing kernel file changes behaviour; `settings/file.ini` gains a block and comment lines. The fork
  records the new files in the kernel table of AGENTS.md.
- **Upstream changes name no installation detail:** no siteaccess, customer or product name in code, INI comments,
  docs or tests.
- **CLI scripts:** both commands follow `startup() -> getOptions() -> initialize()` once, long options documented
  as `--opt=value`, and name the siteaccess they work on.
- **Secrets not in git:** the default needs no secret at all (D4). Optional static keys belong in an override that
  is not committed.
- **Tests never write to a site database:** the parity tests use a throwaway metadata database and a throwaway
  bucket in the emulator.

## Decisions

### D1 AWS SDK for PHP as the S3 client

Use `aws/aws-sdk-php` (`Aws\S3\S3Client`). It brings the default credential provider chain (D4), the multipart
uploader (D6), ranged reads, server-side copy including multipart copy over 5 GB, batch delete, paginators and
retries with backoff. Guzzle, its HTTP layer, is already a dependency of the kernel.

Alternatives: `async-aws/s3` is smaller but less known upstream and brings its own HTTP stack; a hand-written SigV4
client (dependency-free, as some extensions have) would have to re-implement credential rotation, session tokens,
multipart upload, multipart copy and retries. Rejected: that is the bulk of the risk, and the SDK already solves it.

Package size on Lambda (the SDK ships all AWS services) is handled in `add-aws-lambda-deployment` with the SDK's
own Composer script that removes unused services.

### D2 Suggested, not required

`aws/aws-sdk-php` goes to `suggest` in `composer.json` and to `require-dev` for the tests. `build()` checks
`class_exists( 'Aws\S3\S3Client' )` and throws an exception that names the package and the command
`composer require aws/aws-sdk-php` (Scenario: SDK not installed).

### D3 Class and settings

Class `expDFSFileHandlerS3Backend` in `kernel/private/classes/clusterfilehandlers/dfsbackends/s3.php`, implementing
`eZDFSFileHandlerDFSBackendInterface` and `eZDFSFileHandlerDFSBackendFactoryInterface`. Configuration in a new block
`file.ini [eZDFSS3Settings]`:

| Key | Default | Meaning |
|---|---|---|
| `Bucket` | empty (required) | bucket name |
| `Region` | empty (required) | e.g. `eu-central-1` |
| `Prefix` | empty | key prefix, lets several installations share a bucket |
| `PublicBaseUrl` | empty | CDN or bucket URL for `applyServerUri()` (D10) |
| `MultipartThreshold` | `16` | MB; larger files are uploaded in parts |
| `PartSize` | `16` | MB per part (minimum 5) |
| `Profile` | empty | named profile from the shared credentials file |
| `AccessKeyIdSecret`, `SecretAccessKeySecret` | empty | names of secrets in the kernel secret store (`env:<VAR>` or a stored secret), only for environments without a role (D4) |
| `Endpoint`, `UsePathStyleEndpoint` | empty, `false` | other S3-compatible stores (MinIO, STACKIT, OTC OBS, GCS XML API) |
| `PresignedUploads` | `disabled` | `enabled` lets uploads go from the browser straight to the bucket (D13) |
| `PresignedUploadTTL` | `900` | seconds a presigned upload stays valid |

### D4 Credentials

Without static keys the client uses the SDK's default provider chain: environment variables (`AWS_ACCESS_KEY_ID`,
`AWS_SECRET_ACCESS_KEY`, `AWS_SESSION_TOKEN`, which Lambda sets from the execution role), web identity, shared
profile, ECS task role, EC2 instance metadata. Temporary credentials refresh inside the SDK. Static keys are used only when both secret names are
set and resolve; their values come from `expSecrets` (environment or encrypted store), never from an INI value
(owner decision 2026-12-15). Credentials never reach a log: error messages are built from the operation,
bucket, key and the AWS error code only.

### D5 Key mapping

Object key = `Prefix` + DFS path without a leading slash, for example `var/site/storage/images/a/b.png`. A path with
a `.` or `..` segment is refused without a request. Keys keep the path's case and characters; the SDK encodes them.

### D6 Writes

- `copyToDFS()`: `putObject` with `SourceFile` up to `MultipartThreshold`, otherwise `MultipartUploader` with
  `PartSize`; both stream from disk. `ContentType` from `eZMimeType::findByFileContents()`.
- `createFileOnDFS()`: `putObject` with the string body.
- `copyFromDFSToDFS()`: `copyObject` (server side); above 5 GB `MultipartCopy`.

### D7 Reads

- `copyFromDFS()`: `getObject` with `SaveAs` into a temporary file in the target directory, then `rename()` into
  place, so a reader on the same instance never sees a half-written file. Missing target directories are created
  with the configured directory permissions.
- `getContents()`: `getObject`, body as string; `false` on 404.
- `passthrough()`: `getObject` with `Range: bytes=start-end` when an offset or length is given; the body stream is
  copied to output in 1 MB chunks (Scenario: Range request for a video).
- `existsOnDFS()`, `getDfsFileSize()`: `headObject`; 404 gives `false`.

### D8 Rename and delete

- `renameOnDFS()`: `copyObject` to the new key, then `deleteObject` of the old key. A stop between the two leaves
  both objects; the metadata backend updates its rows only after `renameOnDFS()` returned, so the old key becomes an
  orphan (D11). This is the same order the MongoDB metadata backend documents for its multi-document writes.
- `delete()`: a single key with `deleteObject`; an array with `deleteObjects` in batches of 1000. A missing key
  counts as deleted, as `unlink()` on a missing file does in the NFS backend's callers.

### D9 Listing

`getFilesList()`: a generator over the `ListObjectsV2` paginator without delimiter, yielding paths relative to
`Prefix`, wrapped as an `Iterator`. Same values as the NFS backend's filter iterator.

### D10 Public URLs

`applyServerUri()` returns `PublicBaseUrl` + `/` + path when `PublicBaseUrl` is set, otherwise the path unchanged
(as `dfs.php` does today). The bucket stays private; a CDN with origin access serves it. Signed URLs are out of
scope.

### D11 Check and migration commands

Two commands following the `exp:cluster:*` pattern (entry point in `bin/php/`, code in
`kernel/private/classes/commands/`):

- `exp:cluster:s3:check` (`bin/php/expclusters3check.php`): validates settings, then writes, reads, lists and
  deletes a test object under `Prefix/.exp-check/`. `--orphans` lists keys without a metadata row (compared through
  the metadata backend); `--orphans --delete-orphans` deletes them. Exit status 0 only when every check passed.
- `exp:cluster:s3:migrate` (`bin/php/expclusters3migrate.php`): walks the metadata rows, uploads each file from
  the old file backend (`--from-mount=<path>`), skips keys that exist with the same size, `--dry-run` lists only.
  Progress and failures on stdout, a summary at the end, resumable by design.

### D12 Tests

The existing parity checks (`tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSBackendParityChecks.php`)
get a run against the S3 backend. The S3 side is a MinIO container started for the suite (path-style endpoint,
throwaway bucket per run), the metadata side a throwaway database. Without Docker the suite is skipped with a
message that says so. Separate unit tests cover key mapping, the refusal of dot segments, error logging without
credentials, and the missing-SDK message.

### D13 Presigned direct-to-bucket uploads (owner decision 2026-12-15)

With `PresignedUploads=enabled` and the S3 backend active, an upload does not pass through PHP:

1. The client asks `POST /api/upload/presign` (session or API token, the same policy check as the upload it
   prepares, a form token for session use) with name, size and MIME type. The server checks the size against the
   class attribute's limit and the request shield's upload budget, and returns a presigned `PUT` (or `POST` policy
   with `content-length-range`) for a key below `<Prefix>var/<site>/storage/upload-staging/<random>/`, valid for
   `PresignedUploadTTL` seconds.
2. The browser uploads straight to the bucket.
3. The form (admin edit, front-end form, REST/headless call) submits the staging key instead of the file. The
   server verifies the object (HEAD: size, type; first bytes for the MIME check), moves it to its final key with
   `renameOnDFS()` and creates the metadata row, as a normal upload would.

Staging objects older than one day are removed by the cleanup cronjob part (and by a bucket lifecycle rule the
documentation shows). Without the setting, or with another DFS backend, uploads work as today. Uses: admin file,
image and media datatypes (ezbinaryfile, ezimage, ezmedia), front-end upload forms, the REST and headless upload
endpoints. Applies on every platform, and lifts the 6 MB request limit of AWS Lambda for uploads.

## Risks / Trade-offs

- [Latency and request costs if caches go to the bucket] → caches belong in Valkey
  (`add-valkey-cache-serverless`); the bucket then holds only stored files. Without Valkey the backend works, but
  the documentation names caches in S3 as the cost and latency driver.
- [Latency on first read of a stored file per instance] → local copies of the DFS handler (D7); a CDN serves
  public files (D10).
- [MinIO behaves differently from AWS in details] → a manual check against a real AWS bucket is part of verify;
  the documentation names the AWS region and the IAM policy used.
- [Orphans after interrupted renames] → orphan report and delete in the check command (D11).

## Migration Plan

1. Install `aws/aws-sdk-php`, create the bucket and an IAM policy (documented).
2. Configure `[eZDFSS3Settings]`, run `exp:cluster:s3:check`.
3. `exp:cluster:s3:migrate --dry-run`, then without it.
4. Switch `DFSBackend=expDFSFileHandlerS3Backend`, clear caches.
5. Rollback: switch `DFSBackend` back; the NFS copy is untouched by the migration.

## Open Questions

- ~~Kernel or extension~~: kernel, off by default (owner decision 2026-12-15).
