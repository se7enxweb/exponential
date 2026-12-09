# Proposal: Reference deployment of Exponential on AWS Lambda

Redmine: #16915 (https://pm.team.in-mv.com/issues/16915). Meant for **upstream** (se7enxweb). Written for any
Exponential installation. Last of the AWS Lambda series; builds on `add-dfs-s3-backend` (files in S3),
`add-valkey-cache-serverless` (caches in Valkey) and `add-readonly-runtime` (read-only code, seeds, logs on stderr).

## Why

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
- Direct browser uploads to S3 for files over the 6 MB request limit of Lambda: follow-up ticket (see
  `add-dfs-s3-backend`).
- Other clouds (Azure Container Apps, Google Cloud Run, Open Telekom Cloud, STACKIT): follow-up tickets once the
  AWS reference works.
- Serverless Framework, CDK or Terraform variants of the template.

## Impact

- Kernel: `kernel/classes/ezruncronjobs.php` and `runcronjobs.php` (shared lock, time budget, exit codes), a lock
  interface with a database implementation; comment and AGENTS.md kernel-table row.
- New directory `deploy/aws-lambda/`: `Dockerfile`, `template.yaml` (SAM), `php/conf.d/`, `build.sh`, README.
- `composer.json`: `bref/bref` under `suggest`; the AWS SDK trimming script in the image build only.
- Documentation page under `doc/eng-us/features/6.0/`.
