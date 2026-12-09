# Proposal: Amazon S3 as file storage of the DFS cluster

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb). Written for any
Exponential installation. First of three changes for running Exponential on AWS Lambda; the others are
`add-readonly-runtime` and `add-aws-lambda-deployment`.

## Why

The DFS cluster keeps file metadata in a database and the files themselves on a mounted network file system
(`MountPointPath`). Platforms without a mountable file system, and installations that want to drop NFS, cannot run
a clustered Exponential today. On AWS, S3 is the natural store: durable, cheap, shared by every node or function
instance, and servable through a CDN without passing through PHP.

## What Changes

- A new DFS file backend that stores the cluster's files in an Amazon S3 bucket. It plugs into the existing
  backend factory; the DFS file handler and the metadata backends stay unchanged.
- Credentials come from the AWS default provider chain (environment, Lambda execution role, ECS task role, EC2
  instance profile, SSO profile); no secret has to be written into an INI file.
- Large files are uploaded in parts; reads with offset and length use ranged requests.
- Public file URLs can point at a CDN or the bucket, so images and binary files are served without PHP.
- A command that checks the configuration and the bucket access before switching an installation over, and a
  command that copies an existing NFS or local storage into the bucket.
- The AWS SDK for PHP becomes a suggested Composer dependency. Installations that do not use the backend do not
  need it.

## Capabilities

### New Capabilities

- `cluster-object-storage`: storing, reading, copying, renaming, listing and deleting the cluster's files in an
  object store, the URLs under which they are served, and the checks and migration around it.

### Modified Capabilities

None.

## Out of scope

- S3-compatible stores other than AWS (MinIO, STACKIT, Open Telekom Cloud OBS, Hitachi HCP). The backend is
  written so that an endpoint and path-style addressing can be configured later; testing and documenting those
  stores is a follow-up ticket.
- Direct uploads from the browser to the bucket (presigned uploads in the admin interface): follow-up ticket.
- Caches: with `add-valkey-cache-serverless` they go to Valkey, and the bucket holds only stored files (images,
  uploads, image aliases, public packed assets). Without it, caches go to the bucket like any other cluster file.
- Read-only code directory, pre-built caches and log output: `add-readonly-runtime`.
- Lambda runtime, scheduled cronjobs and reference deployment: `add-aws-lambda-deployment`.

## Impact

- New kernel class under `kernel/private/classes/clusterfilehandlers/dfsbackends/`, new settings block in
  `settings/file.ini`, two new CLI commands under `bin/php/`, autoload entries.
- `composer.json`: `aws/aws-sdk-php` under `suggest`; `require-dev` for the tests.
- Tests: the existing DFS backend parity checks run against the new backend with a local S3 emulator.
- Documentation: a feature page under `doc/eng-us/features/6.0/`.
- No database schema change. No change for installations that keep `eZDFSFileHandlerDFSBackend`.
