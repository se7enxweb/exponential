# Proposal: Reference deployment of Exponential on AWS Lambda

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb). Written for any
Exponential installation. Last of the AWS Lambda series; builds on `add-dfs-s3-backend` (files in S3),
`add-valkey-cache-serverless` (caches in Valkey) and `add-readonly-runtime` (read-only code, seeds, logs on stderr).

## Owner decisions (2026-12-15)

These decisions override the text below where they differ.

- **Cron: both ways, single-run parts by default.** Single-run parts with the shared database lock, time budget,
  exit codes and resumable batches with a cursor are the default; running the same parts through `expqueue`
  workers is the alternative for installations that already run workers.
- **Infrastructure as code:** the SAM template (reference), plus a Terraform/OpenTofu module, a Google Cloud Run
  guide, and a local stack for docker compose and podman (MinIO, Valkey and a database). The Lambda reference
  documents both Aurora MySQL and Aurora PostgreSQL.
- **Other clouds kept in mind:** STACKIT, Open Telekom Cloud (OBS, FunctionGraph), Google Cloud Run and Azure
  Container Apps are named in the documentation with what differs; the Cloud Run guide is part of this change.
- **Direct uploads to the bucket are in scope** (`add-dfs-s3-backend` D13), so the 6 MB request limit no longer
  limits uploads.
- **Tests:** `sam validate` and `cfn-lint` in CI; the template is exercised against LocalStack and MinIO on the
  maintainers' build host; real AWS and STACKIT runs once accounts exist.
- **Documentation:** kernel guides "Running serverless" in English and German.


With files in S3, caches in Valkey and a read-only runtime, Exponential has what a function platform needs. What
is missing is the platform side: a runtime image, the request routing for static files, scheduled cronjobs
instead of a crontab, sessions, and a deployment someone can reproduce. Cronjobs are the one kernel gap: the
runner locks each part with a local file mutex, which does not stop two invocations on different instances, and
long parts can outlive the platform's time limit.

## What Changes

- Kernel: cronjob parts can run as single invocations with a lock shared by all instances, a time budget after
  which a part stops cleanly and reports that work remains, and exit codes a scheduler can act on.
- A reference deployment as AWS SAM template plus a Lambda container image built on Bref:
  - one web function (PHP-FPM) behind a Lambda function URL and CloudFront;
  - one console function for cronjobs and CLI commands, triggered by EventBridge Scheduler;
  - CloudFront routes design and extension assets and stored files to S3, everything else to the web function;
  - Aurora MySQL (or RDS MySQL) with RDS Proxy, ElastiCache Serverless for Valkey, S3, SES for mail;
  - sessions in the database (default) or in Valkey through PHP's `redis` session handler.
- An image build that runs `exp:build`, trims the AWS SDK to S3 and uploads design assets.
- Documentation: "Running Exponential on AWS Lambda", with the IAM policy, sizing, costs drivers and limits.

## Capabilities

### New Capabilities

- `cronjob-single-run`: running one cronjob part per invocation with a shared lock, a time budget and exit codes.
- `aws-lambda-deployment`: what the reference deployment provides and how it behaves (routing, limits, sessions,
  cold start, deploy and rollback).

### Modified Capabilities

None.

## Out of scope

- Solr search: the reference uses the kernel's database search; a managed Solr or OpenSearch is a follow-up ticket.
- ~~Direct browser uploads~~: in scope (owner decision 2026-12-15, `add-dfs-s3-backend` D13).
- Full reference deployments for Azure Container Apps, Open Telekom Cloud FunctionGraph and STACKIT: follow-up
  tickets; the documentation names what differs. Google Cloud Run gets a guide in this change.
- Serverless Framework and CDK variants. (Terraform/OpenTofu: in scope, owner decision 2026-12-15.)

## Impact

- Kernel: `kernel/classes/ezruncronjobs.php` and `runcronjobs.php` (shared lock, time budget, exit codes), a lock
  interface with a database implementation; comment and AGENTS.md kernel-table row.
- New directory `deploy/aws-lambda/`: `Dockerfile`, `template.yaml` (SAM), `php/conf.d/`, `build.sh`, README.
- `composer.json`: `bref/bref` under `suggest`; the AWS SDK trimming script in the image build only.
- Documentation page under `doc/eng-us/features/6.0/`.
