# Files in Amazon S3: the S3 DFS backend

This page is for administrators who want a clustered Exponential installation to keep its stored files (images,
binary files, media, image aliases and, without a separate cache store, caches) in an object store instead of a
mounted network file system. From Exponential 6.0.15 the kernel's DFS cluster has a file backend for Amazon S3 and
every store that speaks the S3 API: MinIO, STACKIT Object Storage, Open Telekom Cloud OBS, Google Cloud Storage
(XML API with HMAC keys) and others. It is off by default; nothing changes until `DFSBackend` names it.

The DFS cluster has two halves: a **metadata backend** in a database (MySQL/MariaDB, PostgreSQL, SQLite, Oracle,
MongoDB, SQL Server) and a **file backend** that holds the bytes. The S3 backend replaces only the file backend, so
locking, expiry and cache generation stay in the metadata database as before.

It is the first part of running Exponential serverless (Redmine #16915): with caches in Valkey and a read-only code
directory, no instance needs a shared or writable file system.

## Contents

1. [Requirements](#requirements)
2. [Settings](#settings)
3. [Credentials](#credentials)
4. [Serving files: CDN or gateway](#serving-files-cdn-or-gateway)
5. [Checking the setup](#checking-the-setup)
6. [Moving an existing installation](#moving-an-existing-installation)
7. [S3-compatible stores](#s3-compatible-stores)
8. [IAM policy](#iam-policy)
9. [Direct uploads to the bucket](#direct-uploads-to-the-bucket)
10. [How it behaves](#how-it-behaves)
11. [Tests](#tests)
12. [Limits](#limits)

## Requirements

- An Exponential installation with the DFS cluster (`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) and
  one of its metadata backends.
- The AWS SDK for PHP: `composer require aws/aws-sdk-php`. Without it the first file access fails with a message that
  names the package and this command.
- A bucket. Keep it private; a CDN with origin access serves the public files.

## Settings

`settings/override/file.ini.append.php`:

```ini
[eZDFSClusteringSettings]
DFSBackend=expDFSFileHandlerS3Backend

[eZDFSS3Settings]
Bucket=my-exponential-files
Region=eu-central-1
# optional
Prefix=site-a/
PublicBaseUrl=https://d1234abcd.cloudfront.net
```

| Setting | Default | Meaning |
|---|---|---|
| `Bucket` | (required) | the bucket |
| `Region` | (required) | the bucket's region; an S3-compatible store accepts any value, e.g. `us-east-1` |
| `Prefix` | empty | key prefix, so several installations can share one bucket |
| `PublicBaseUrl` | empty | address files are served from (CDN or bucket); empty: URLs stay as with NFS |
| `MultipartThreshold` | `16` | MB; larger files are uploaded in parts |
| `PartSize` | `16` | MB per part, at least 5 |
| `Profile` | empty | a profile of the shared AWS credentials file |
| `AccessKeyIdSecret`, `SecretAccessKeySecret` | empty | names of two secrets of the [secret store](secret-store.md) |
| `Endpoint` | empty | address of an S3-compatible store |
| `UsePathStyleEndpoint` | `false` | `true` for MinIO and most S3-compatible stores |
| `ConnectTimeout`, `Timeout` | `5`, `0` | seconds; `0`: no limit for a request |

`MountPointPath` is not used by the S3 backend. Clear all caches after the change, as after every INI change.

## Credentials

No key is ever written into an INI file.

- **On AWS** leave every credential setting empty. The SDK's default provider chain finds the credentials: the
  environment variables `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` and `AWS_SESSION_TOKEN` (which AWS Lambda sets from
  the execution role), web identity, the ECS task role or the EC2 instance profile. Temporary credentials are
  refreshed by the SDK.
- **A named profile** of `~/.aws/credentials`: `Profile=<name>`.
- **Elsewhere** (MinIO, STACKIT, OTC OBS, a laptop) name two secrets of the kernel's secret store. `env:<VARIABLE>`
  reads an environment variable; any other name is a secret stored encrypted through Setup > Secrets:

  ```ini
  [eZDFSS3Settings]
  AccessKeyIdSecret=env:S3_ACCESS_KEY_ID
  SecretAccessKeySecret=env:S3_SECRET_ACCESS_KEY
  ```

Log lines name the bucket, region, operation, path and the store's error code (`AccessDenied`, `NoSuchBucket` ...),
never a key, a secret or a signed address.

## Serving files: CDN or gateway

**With a CDN** (recommended): set `PublicBaseUrl` to the CDN's address. Every image and file URL the installation
generates then points there, and stored files never pass through PHP. On AWS: a CloudFront distribution with the
bucket as origin and origin access control; the bucket policy allows `s3:GetObject` for that distribution only.
Restrict the public paths to `var/*/storage/*` (and the public cache paths if packed JavaScript and CSS go to the
bucket); private files such as `var/*/cache/*` must not be reachable.

**Without a CDN** the cluster gateway (`index_cluster.php`) streams files from the bucket. In `config.cluster.php`,
next to the gateway's database settings:

```php
define( 'CLUSTER_S3_BUCKET', 'my-exponential-files' );
define( 'CLUSTER_S3_REGION', 'eu-central-1' );
define( 'CLUSTER_S3_PREFIX', 'site-a/' );               // optional
define( 'CLUSTER_S3_ENDPOINT', 'https://s3.example.com' ); // optional, S3-compatible stores
define( 'CLUSTER_S3_PATH_STYLE', true );                // optional
```

The gateway takes credentials from the provider chain only (environment variables, role, instance profile). Range
requests (video seeking) fetch only the requested bytes from the bucket.

## Checking the setup

```bash
./console exp:cluster:s3:check --siteaccess=<siteaccess>
```

Checks the settings, then writes, reads, lists and deletes a test object below `<Prefix>.exp-check/`, and says what
failed in plain words (a missing bucket names the region). It runs against `[eZDFSS3Settings]` also before
`DFSBackend` is switched. Exit code 0 when every check passed, 1 when one failed, 2 for wrong settings.

`--orphans` lists the objects below the prefix that the cluster metadata does not know (a rename stopped half way,
see below); `--orphans --delete-orphans` deletes exactly those. `--limit=<n>` stops after n orphans.

## Moving an existing installation

1. Install the SDK, create the bucket and the IAM policy, configure `[eZDFSS3Settings]` (leave `DFSBackend` as it is).
2. `./console exp:cluster:s3:check`
3. `./console exp:cluster:s3:migrate --dry-run` lists what would be copied; then run it without `--dry-run`. It walks
   the file names of the metadata and uploads each file from the share (`--from-mount=<path>`, default
   `MountPointPath`; `--path=var/site/storage` limits it). Files already in the bucket with the same size are skipped,
   so a stopped run is resumed by starting it again. Exit code 1 lists files that failed or are missing on the share.
4. Set `DFSBackend=expDFSFileHandlerS3Backend` (and `PublicBaseUrl`), clear all caches.
5. **Rollback:** set `DFSBackend=eZDFSFileHandlerDFSBackend` again and clear the caches. The migration only reads the
   share, so it is unchanged; files uploaded after the switch are only in the bucket (copy them back with
   `aws s3 sync` if needed).

## S3-compatible stores

| Store | `Endpoint` | `UsePathStyleEndpoint` | `Region` |
|---|---|---|---|
| MinIO | `http://minio:9000` | `true` | `us-east-1` |
| STACKIT Object Storage | `https://object.storage.eu01.onstackit.cloud` | `true` | `eu01` |
| Open Telekom Cloud OBS | `https://obs.eu-de.otc.t-systems.com` | `false` | `eu-de` |
| Google Cloud Storage (XML API, HMAC key) | `https://storage.googleapis.com` | `true` | `auto` |

MinIO is what the kernel's tests run against. STACKIT, OTC OBS and GCS follow the same API; check them with
`exp:cluster:s3:check` before switching.

## IAM policy

Least privilege for one bucket and prefix (replace `my-exponential-files` and `site-a/`):

```json
{
  "Version": "2012-10-17",
  "Statement": [
    { "Effect": "Allow", "Action": ["s3:ListBucket"], "Resource": "arn:aws:s3:::my-exponential-files",
      "Condition": { "StringLike": { "s3:prefix": ["site-a/*"] } } },
    { "Effect": "Allow",
      "Action": ["s3:GetObject", "s3:PutObject", "s3:DeleteObject", "s3:AbortMultipartUpload", "s3:ListMultipartUploadParts"],
      "Resource": "arn:aws:s3:::my-exponential-files/site-a/*" }
  ]
}
```

`exp:cluster:s3:check` also calls `HeadBucket`, which `s3:ListBucket` covers.

## Direct uploads to the bucket

With `PresignedUploads=enabled` a file chosen in a form goes from the browser straight to the bucket; the request to
the site carries only a signed ticket. This lifts the 6 MB request limit of AWS Lambda for uploads and spares PHP the
bytes on every platform.

```ini
[eZDFSS3Settings]
PresignedUploads=enabled
PresignedUploadTTL=900
PresignedUploadMaxSize=1024
```

1. The script `exp_direct_upload.js` (in the front-end and administration script lists; not loaded while the setting is off)
   sees a form with a chosen file, asks `directupload/presign` for an address (name, size, type, the form token) and
   puts the file into `var/<site>/storage/upload-staging/<random>/<name>` of the bucket.
2. The form is sent with the field `<file field>__direct` holding the ticket instead of the file.
3. `eZHTTPFile` takes the ticket (signature, lifetime, the same session, the staging folder), copies the object into a
   temporary file, checks it has the announced size, and hands it to the datatype as an upload. So the file, image and
   media datatypes, front-end forms and the API endpoints that take multipart uploads all work unchanged.
4. Abandoned staging objects are removed after a day by the cronjob `directuploadcleanup.php` (part `infrequent`).

When `directupload/presign` gives no address (a guard in front of the site answers 403 or 405, the user has no policy,
the answer is no JSON), the form is sent the usual way, with the file. Only a refusal of the file itself, which the
address marks with `"refused": true`, is shown and keeps the form on the page.

A datatype with an upload of its own puts `data-exp-direct-upload="off"` on its file field; the script leaves that field
alone, and the file goes with the form.

**After switching it on or off** clear the template and template-block caches (`./console exp:velocity deploy
--clear-content`), so that the pages load the script, or stop loading it.

**Who may upload:** the policy `directupload/presign`. Administrator has it; give it to the editors' roles, and to
Anonymous only when front-end forms take files. **How often:** a budget of the request shield, e.g.

```
limit EXP-UPLOADS 30/hour at /directupload/presign
```

**Refused:** file names ending in `.php`, `.phtml`, `.phar` and other executable endings, empty files, and files above
`PresignedUploadMaxSize`. The datatypes check their own limits (`MaxFileSize`) as for any upload.

**The bucket's CORS rule** must allow `PUT` from the site's address:

```json
[{ "AllowedOrigins": ["https://www.example.com"], "AllowedMethods": ["PUT"], "AllowedHeaders": ["Content-Type"], "MaxAgeSeconds": 3600 }]
```

## How it behaves

- **Keys:** `Prefix` + the DFS path (`var/site/storage/images/a/b.png`). A path with a `.` or `..` segment is refused
  without a request.
- **Writes:** one `PutObject` up to `MultipartThreshold`, above that a multipart upload in parts of `PartSize`; both
  stream from disk, so a large video is never held in memory. The content type comes from the file.
- **Reads:** a local copy is downloaded into a temporary file next to the target and renamed into place, so a
  reader on the same host never sees half a file. `passthrough()` with an offset and length is a ranged request.
- **Copy and rename:** server-side copy (above 5 GB in parts). A rename copies, then deletes the old key; the metadata
  row moves only afterwards. A process stopped between the two leaves the file readable under the new name and the old
  key as an orphan, which `--orphans` reports. This is the order the MongoDB metadata backend keeps for its
  multi-document writes.
- **Deletes:** a list is deleted in batches of 1000 keys; a missing key counts as deleted.
- **Errors:** "not found" is no error for existence and size checks; any other error of an existence check (access
  denied, no connection) throws, as the NFS backend does when its mount is gone.
- **Caches:** without a cache store, caches are cluster files like any other and go to the bucket. That is the main
  cost and latency driver of the backend; keep caches in Valkey (`add-valkey-cache-serverless`) so the bucket holds
  only stored files.
- **Shared state on the mount:** the HTTP cache purge state, the query cache state and the setup shared state use
  `MountPointPath` when it is set; with the S3 backend and no mount they stay per host.

## Tests

- `tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSFileHandlerS3BackendTest.php`: key mapping,
  dot segments, range headers, URLs, settings, credentials, log lines; no store needed.
- `expDFSS3BackendIntegrationTest.php`: round trips between two instances, binary content, a multipart upload with a
  memory bound, ranged reads, the interrupted rename and the orphan report, batch deletes over 1000 keys, prefixes,
  wrong credentials, presigned upload addresses, the check and the migration.
- `expDFSS3SQLiteParityTest.php`: the parity checks every DFS backend passes, with the metadata in SQLite and the
  files in the bucket.

Both need an S3-compatible store and make a throwaway bucket per run:

```bash
podman run -d --name minio -p 127.0.0.1:9000:9000 -e MINIO_ROOT_USER=... -e MINIO_ROOT_PASSWORD=... \
  cgr.dev/chainguard/minio:latest server /tmp/data
EXP_TEST_S3_ENDPOINT=http://127.0.0.1:9000 EXP_TEST_S3_ACCESS_KEY=... EXP_TEST_S3_SECRET_KEY=... \
  php vendor/bin/phpunit tests/tests/kernel/classes/clusterfilehandlers/dfsbackends/expDFSS3SQLiteParityTest.php
```

CI runs them in the job "DFS cluster backends" with a MinIO container.

## Limits

- Real AWS and STACKIT accounts are not part of CI; the backend is tested against MinIO.
- Signed download URLs for private files are not generated; private files go through PHP as before.
- Direct uploads arrive in PHP once, when the form is submitted (the file is copied from the bucket into a temporary
  file for the datatype); the browser's request never carries the bytes.
- `exp:cluster:s3:migrate` copies the files the metadata lists, not every file on the share.
