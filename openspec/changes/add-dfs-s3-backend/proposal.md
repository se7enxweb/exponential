# Proposal: Amazon S3 as file storage of the DFS cluster

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb). Written for any
Exponential installation. First of three changes for running Exponential on AWS Lambda; the others are
`add-readonly-runtime` and `add-aws-lambda-deployment`.

## Owner decisions (2026-12-15)

These decisions were taken after the specs were merged and override the text below where they differ.

- **Kernel, off by default.** The backend ships in the kernel next to the other DFS backends (the open question of
  design.md is closed). Nothing changes until `DFSBackend` names it. All four changes of #16915 ship in 6.0.15, built
  in the order S3, Valkey, read-only, Lambda, one pull request each.
- **S3-compatible endpoints are in scope.** Designed for AWS first; `Endpoint` and `UsePathStyleEndpoint` are
  supported and tested with MinIO in CI, and documented for STACKIT Object Storage, Open Telekom Cloud OBS and
  Google Cloud Storage (XML API with HMAC keys). Real-account tests for AWS and STACKIT follow once accounts exist.
- **Credentials never in an INI file.** On AWS the SDK's default provider chain. Elsewhere the INI names a secret
  (`AccessKeyIdSecret`, `SecretAccessKeySecret`) resolved by the kernel's secret store, which reads `env:<VARIABLE>`
  or an encrypted stored secret. The `AccessKeyId`/`SecretAccessKey` keys of D3 are dropped.
- **Presigned direct-to-bucket uploads are in scope now** (moved from "Out of scope"): the admin's file, image and
  media uploads, front-end upload forms (with the request shield's upload budgets) and the REST/headless API.
- **Tests:** MinIO in CI; on the maintainers' build host MinIO runs as a podman container. A throwaway copy of a
  real installation runs on MinIO before the change is called done.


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

- ~~S3-compatible stores other than AWS~~: in scope (owner decision 2026-12-15); Hitachi HCP stays untested.
- ~~Direct uploads from the browser to the bucket~~: in scope (owner decision 2026-12-15), see design D13.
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
