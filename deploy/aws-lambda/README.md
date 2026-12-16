# Exponential on AWS Lambda: reference deployment

The guide is [Running serverless](../../doc/eng-us/guides/serverless/README.md) (German:
[Serverless betreiben](../../doc/ger-de/anleitungen/serverless/README.md)). This directory holds:

| File | What it is |
|---|---|
| `Dockerfile` | The Lambda image on Bref's PHP-FPM runtime, with the redis and imagick extension layers |
| `php/conf.d/exponential.ini` | PHP settings of the image (6 MB requests, OPcache without timestamp checks, logs to stderr) |
| `build.sh` | composer, the AWS SDK trimmed to S3, `exp:build --writable-dir=/tmp/exp`, asset upload, image build and push |
| `template.yaml` | The SAM template: VPC, buckets, Aurora Serverless v2 (MySQL or PostgreSQL) with RDS Proxy, ElastiCache Serverless for Valkey, web and console functions, CloudFront, EventBridge schedules |

The same architecture as a Terraform / OpenTofu module: [`deploy/terraform`](../terraform/). Settings reach the
functions as `EXP_INI__<file>__<section>__<setting>` environment variables; passwords come from Secrets Manager.

Checked in CI with `sam validate --lint` and `cfn-lint`; the module with `tofu validate`. A deployment to a real AWS
account is the manual checklist of the guide.
