# Design: Reference deployment of Exponential on AWS Lambda

## Context

See proposal.md - Why. Prerequisites from the other changes of #16915: `add-dfs-s3-backend` (stored files in S3,
`applyServerUri()` to the CDN), `add-valkey-cache-serverless` (caches, INI cache and expiry timestamps in Valkey),
`add-readonly-runtime` (`EXP_WRITABLE_ROOT`, `exp:build`, logs on stderr).

Cronjobs today: `runcronjobs.php [part]` runs the scripts of `cronjob.ini [CronjobSettings]` or of a
`[CronjobPart-<name>]`; `eZRunCronjobs` locks each script with an `eZMutex` (a local lock file with the holder's pid)
and steals the lock after `2 × maxScriptExecutionTime`. The lock does not reach other instances.

## Goals / Non-Goals

Goals: a reproducible AWS reference; a cross-instance cron lock with time budget; documented limits. Non-goals:
Solr, browser-direct uploads, other clouds, other IaC tools.

## Architecture rules touched

- **Kernel changes surgical, offered upstream:** the cron lock and budget change `ezruncronjobs.php` and
  `runcronjobs.php` minimally (comment with #16915, AGENTS.md kernel table); the classic crontab path is unchanged.
- **New functionality outside the kernel:** the deployment lives in `deploy/aws-lambda/`.
- **Secrets not in git:** database and Valkey passwords come from AWS Secrets Manager into environment variables
  at deploy time; the template references them, the repository holds none.
- **Upstream changes name no installation detail:** the template is parameterised; no domain, account or site name.

## Decisions

### D1 Lambda container image with Bref

The image is based on Bref's PHP-FPM image for the PHP version the kernel supports, plus Bref's extra extension
layers for `redis` (and `igbinary`) and `imagick` or `gd`, whichever the installation's image handler needs. A
container image (up to 10 GB) instead of a zip package (250 MB unpacked): the vendor tree, the seeds and the
extensions fit without trimming fights. Alternative: zip with layers. Rejected for the reference: the size limit and
layer juggling are the most common failure. `bref/bref` goes to `suggest`.

### D2 Two functions from one image

- **web:** PHP-FPM handler on `index.php`, memory 1024 MB (to be measured), timeout 60 s, behind a Lambda function
  URL (`AuthType: AWS_IAM`, reachable only through CloudFront with origin access control).
- **console:** Bref console handler (`bin/php` and `runcronjobs.php`), memory 1024 MB, timeout 900 s.

Alternative: API Gateway HTTP API. Rejected: its 30 s integration timeout cuts long admin requests; the function URL
plus CloudFront has the function's own timeout and no extra cost per request.

### D3 CloudFront routing

Behaviours: `/design/*`, `/extension/*/design/*`, `/share/icons/*` → S3 assets bucket (uploaded by the build);
`/var/*/storage/*` and the public cache paths → S3 storage bucket (the DFS bucket, read-only through origin access
control); default → web function, no caching unless the installation's HTTP cache headers allow it. `PublicBaseUrl`
of the S3 backend is the CloudFront domain.

### D4 Data services

- **Database:** Aurora MySQL Serverless v2 or Aurora PostgreSQL Serverless v2 (parameter `DatabaseEngine`; or an existing RDS instance), `utf8mb4`, through RDS Proxy, so
  bursts of function instances do not exhaust `max_connections`.
- **Valkey:** ElastiCache Serverless for Valkey, TLS, user and password, cluster mode (settings from
  `add-valkey-cache-serverless` D1).
- **S3:** one bucket for stored files, one for design assets; versioning on the storage bucket.
- **Mail:** SES SMTP interface through the kernel's SMTP transport.
- **Network:** functions in private subnets of a VPC with an S3 gateway endpoint; NAT only when the installation
  calls external services. The template creates a VPC or takes existing subnet ids.

### D5 Sessions

Default: `ezpSessionHandlerDB` in the database (no new moving part). Option: PHP's `redis` session handler to Valkey
(`session.save_handler=rediscluster` with `tls://` seeds and auth), set in the image's `php/conf.d`. Both survive
instance changes (Scenario: Login on one instance, next request on another).

### D6 Cron: shared lock, budget, exit codes

- **Lock:** a lock interface `expCronLock` with `acquire( $part, $ttl )`, `refresh()`, `release()`. Default
  implementation: today's `eZMutex` (crontab installations unchanged). New `expCronLockDB`: one row per part in a new
  table `exp_cron_lock` (part, holder, expires), acquired with an insert or a conditional update on `expires`;
  `cronjob.ini [CronjobSettings] LockHandler` selects it. (A Valkey implementation can follow in the extension.)
- **Budget:** `runcronjobs.php <part> --time-budget=<seconds>` (part name positional, as today) exposes the remaining time to scripts through
  `eZRunCronjobs::remainingTime()`. Scripts that process queues (`indexcontent.php`, `workflow.php`,
  `notification.php`) check it between items and stop when less than their per-item estimate remains. Others run
  to the end.
- **Exit codes:** 0 done, 3 work remains, 4 already running, 1 failed. The console function returns the code in its
  result so EventBridge Scheduler retries only on 1.
- **Schedules:** one EventBridge Scheduler entry per part, template parameter with defaults (`frequent` every 5
  minutes, `infrequent` hourly, `indexcontent` every minute with budget 840 s).

### D6a Resumable batches and the expqueue alternative (owner decision 2026-12-15)

A queue-processing script that stops at its budget stores a cursor (last processed id) in the lock row of its
part (`exp_cron_lock.cursor`), so the next run continues after it instead of re-reading from the start. The same
parts can run as `expqueue` jobs instead (`cronjob.ini [CronjobSettings] Runner=single|expqueue`, default
`single`): the scheduler then only enqueues, and long-running workers process.

### D7 Image build

`deploy/aws-lambda/build.sh`: `composer install --no-dev`, the AWS SDK's `Aws\Script\Composer\Composer::removeUnusedServices`
with `S3` kept, `exp:build` for all siteaccesses (seeds, autoloads, packed assets), upload of design assets to the
assets bucket, `docker build`, push to ECR with a tag per commit.

### D8 Deploy and rollback

`sam deploy` with the image tag as parameter. Rollback = `sam deploy` with the previous tag (Scenario: Faulty
release). Database migrations are not part of the image start; they run as a console invocation before the switch,
and only forward-compatible migrations are allowed (documented).

### D9 Limits and measurements

The documentation states with numbers: 6 MB request and response payload, 900 s console timeout, 60 s web timeout
(configurable), maximum upload size, cold start (p50/p95) measured on the reference site with and without seeds,
the database search engine, and the cost drivers (requests, duration, NAT, RDS Proxy, ElastiCache minimum).

### D10 Tests

Kernel: unit tests for `expCronLockDB` (throwaway database), budget handling and exit codes. Deployment: a
`sam validate` and `cfn-lint` run in CI; an end-to-end run on a test account before release (manual, documented
checklist), covering every scenario of `aws-lambda-deployment`.

## Risks / Trade-offs

- [Cold starts on rarely used sites] → seeds, container image caching; provisioned concurrency as a documented
  option with its cost.
- [Uploads over 6 MB fail] → documented limit; browser-direct uploads are the follow-up ticket.
- [Costs that do not scale to zero: RDS Proxy, Aurora minimum capacity, ElastiCache minimum, NAT] → listed in the
  documentation with the alternatives (RDS without proxy for small sites, no NAT without external calls).
- [Extensions with their own cronjobs or file writes] → `exp:readonly:check` and the smoke test of
  `add-readonly-runtime`; the documentation lists what an extension must do.

## Migration Plan

New deployments only. Moving an existing installation: migrate storage with `exp:cluster:s3:migrate`, import the
database into Aurora, deploy, switch DNS. Rollback: switch DNS back; the old installation is untouched.

## Open Questions

- Default image handler on Lambda (`imagick` or `gd`): decided by measuring alias generation time and image size in
  task 2; does not change the specs.
