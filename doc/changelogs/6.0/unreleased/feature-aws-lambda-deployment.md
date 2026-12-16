## 2026-12-16: A reference deployment on AWS Lambda, a Terraform module, a local serverless stack and the guide

### Added

- Added: `deploy/aws-lambda/` (SAM template, Bref image, `build.sh`): web and console functions, CloudFront in front of
  the function and the S3 buckets, Aurora Serverless v2 MySQL or PostgreSQL through RDS Proxy, ElastiCache Serverless
  for Valkey, EventBridge schedules for the cronjob parts.
- Added: `deploy/terraform/`, the same architecture as a Terraform / OpenTofu module.
- Added: `deploy/local-stack/`, MinIO, Valkey, MariaDB and the site for docker compose and podman compose.
- Added: settings from environment variables, `EXP_INI__<file>__<section>__<setting>` (`eZINI::environmentSettings()`),
  above every settings file, for endpoints and secrets known only at deploy time.
- Added: guides "Running serverless" (`doc/eng-us/guides/serverless/`) and "Serverless betreiben"
  (`doc/ger-de/anleitungen/serverless/`), with AWS Lambda, Google Cloud Run, STACKIT, Open Telekom Cloud and Azure.
