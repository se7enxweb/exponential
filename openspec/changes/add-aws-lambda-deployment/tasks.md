# Tasks

Abbreviations (`$WT_ROOT` = the local worktree root on the external disk): **WT** = worktree `$WT_ROOT/exponential-aws-lambda`. **TESTACC** = an AWS
test account, region `eu-central-1`. Depends on `add-dfs-s3-backend`, `add-valkey-cache-serverless` and
`add-readonly-runtime` being merged into WT.

## 1. Cron single runs (kernel)

- [ ] 1.1 Tests first, then `expCronLock` with the `eZMutex` default and `expCronLockDB` with table `exp_cron_lock` (schema for MySQL, PostgreSQL, SQLite, Oracle) and `LockHandler` (D6); verify with throwaway databases (Scenario: Two invocations overlap; Scenario: Holder died).
- [ ] 1.2 `--time-budget`, `eZRunCronjobs::remainingTime()` and the budget checks in `indexcontent.php`, `workflow.php`, `notification.php` (D6); verify a queue fixture needing three runs (Scenario: Indexing queue larger than one run).
- [ ] 1.3 Exit codes and single-part run (D6); verify each code and that a plain crontab call behaves as before (Scenario: Scheduler starts the indexing part; Scenario: Script error; Scenario: Existing crontab line).
- [ ] 1.4 AGENTS.md kernel-table rows, comments with #16915; verify `openspec/bin/ref --check` reports 0 errors.

## 2. Image

- [ ] 2.1 `deploy/aws-lambda/Dockerfile` on Bref's PHP-FPM image plus `redis`, `igbinary` and the image extension (D1); verify the image starts locally with Bref's local runtime and serves the front page.
- [ ] 2.2 `deploy/aws-lambda/build.sh` (D7): composer, SDK trimming, `exp:build`, asset upload, push; verify the image size and that `exp:readonly:check` passes inside the image.
- [ ] 2.3 Measure alias generation with `imagick` and `gd` and pick the default (design Open Question); record the numbers in the README.

## 3. Template

- [ ] 3.1 `deploy/aws-lambda/template.yaml` (SAM): functions, function URL with origin access control, CloudFront behaviours, buckets, Aurora or existing RDS, RDS Proxy, ElastiCache Serverless, Secrets Manager references, VPC, EventBridge schedules (D2-D6); verify `sam validate` and `cfn-lint` in CI.
- [ ] 3.2 Deploy to TESTACC with the demo installation; verify every scenario of `aws-lambda-deployment` by the checklist in the README (Scenario: First deployment; Scenario: Image request; Scenario: Page request; Scenario: Remaining work; Scenario: Login on one instance, next request on another; Scenario: Error in a request).
- [ ] 3.3 Rollback to the previous image tag on TESTACC (D8); verify files, caches and data unchanged (Scenario: Faulty release).
- [ ] 3.4 Measure cold starts (p50/p95, with and without seeds), the upload limit and the cost drivers (D9); verify the documented numbers come from these measurements (Scenario: Upload above the limit).

## 4. Documentation

- [ ] 4.1 `doc/eng-us/features/6.0/aws-lambda.md` and `deploy/aws-lambda/README.md`: architecture, parameters, IAM, limits, costs, migration of an existing installation, rollback; verify a second person deploys from the page alone on TESTACC.

## 5. Owner decisions 2026-12-15

- [ ] 5.1 Cursor batches (`exp_cron_lock.cursor`) and `Runner=single|expqueue`; verify both runners on a queue fixture.
- [ ] 5.2 Terraform/OpenTofu module `deploy/terraform/`; verify `tofu validate`.
- [ ] 5.3 Cloud Run guide; local stack `deploy/local-stack/` (compose file usable by docker compose and podman compose) with MinIO, Valkey and a database; verify it starts with podman.
- [ ] 5.4 Aurora PostgreSQL variant in the template; verify `sam validate` for both engines.
- [ ] 5.5 Template exercised against LocalStack and MinIO (podman on the build host).
- [ ] 5.6 Guides "Running serverless" in English and German.

## Workflow follow-up

- PR to `se7enxweb/exponential` naming #16915.
- Tear down TESTACC resources after verify.
- Archive the change after review.
