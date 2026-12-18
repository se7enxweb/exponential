# Running serverless

This guide is for administrators who want to run Exponential without servers to maintain: on AWS Lambda, Google
Cloud Run, Azure Container Apps, STACKIT or Open Telekom Cloud, or in any container platform that scales instances up
and down. It shows how the parts of Exponential 6.0.15 fit together and walks through the AWS reference deployment, a
Cloud Run deployment and a local stack to try it all on one machine. Redmine #16915.

## Contents

1. [What changes when instances come and go](#what-changes-when-instances-come-and-go)
2. [The five building blocks](#the-five-building-blocks)
3. [Try it locally: MinIO, Valkey and MariaDB](#try-it-locally-minio-valkey-and-mariadb)
4. [AWS Lambda: the reference deployment](#aws-lambda-the-reference-deployment)
5. [Google Cloud Run](#google-cloud-run)
6. [Other clouds](#other-clouds)
7. [Limits and costs](#limits-and-costs)
8. [Checklist](#checklist)

## What changes when instances come and go

A classic installation keeps everything on one disk: stored files, caches, logs, compiled templates. A serverless
platform starts instances on demand, stops them when idle, and gives each one a small writable directory that
disappears with it. Exponential therefore needs:

- stored files (images, uploads, aliases) on storage every instance shares: an S3 bucket;
- caches and the expiry timestamps that decide whether caches are valid in a shared store: Valkey;
- the code read-only, with one writable directory, and caches prepared at build time so a new instance starts fast;
- logs on standard error, where the platform collects them;
- cronjobs started by the platform's scheduler, safely on many instances.

Every one of these is off by default; a classic installation keeps working as before.

## The five building blocks

| Block | What it does | Guide |
|---|---|---|
| S3 DFS backend | Stored files in Amazon S3 or an S3-compatible store; CDN URLs; check and migration commands | [dfs-s3-backend.md](../../features/6.0/dfs-s3-backend.md) |
| Caches in Valkey | `expDispatchClusterFileHandler` sends caches to `sevenxValkeyClusterFileHandler` (sevenx_valkey_cache 1.0.2.16), files to the DFS; expiry timestamps in Valkey; TLS, ACL user and cluster mode (sevenx_valkey 1.0.7) | [dispatch-cluster-file-handler.md](../../features/6.0/dispatch-cluster-file-handler.md) |
| Read-only code | `WritableDir`, `exp:build`, `exp:readonly:check`, read-only Setup | [readonly-runtime.md](../../features/6.0/readonly-runtime.md) |
| Logs on stderr | JSON lines with request id, secrets masked | [log-stream-output.md](../../features/6.0/log-stream-output.md) |
| Cronjobs as single runs | Shared lock, time budget, exit codes; or the expqueue runner | [cronjob-single-run.md](../../features/6.0/cronjob-single-run.md) |

**Settings from the environment.** Endpoints and passwords are known only when the platform creates them. Any setting
can be given as an environment variable `EXP_INI__<file>__<section>__<setting>`, for example
`EXP_INI__site__DatabaseSettings__Server=db.example.com` or
`EXP_INI__valkey__ValkeySettings__Seeds=["cache.example.com:6379"]` (JSON for lists). These override every settings
file. Passwords stay out of INI files: the S3 keys and the Valkey password are read from environment variables the
settings name (`env:S3_SECRET_ACCESS_KEY`, `PasswordEnvVar=VALKEY_PASSWORD`), or come from the platform's role.

## Try it locally: MinIO, Valkey and MariaDB

`deploy/local-stack/` runs the whole picture with docker compose or podman compose:

```bash
cd deploy/local-stack
for f in db minio valkey; do openssl rand -hex 24 | tr -d '\n' > ${f}_password.txt; done
podman compose up -d        # or: docker compose up -d
```

The site answers on http://localhost:8080/. Upload an image in the administration and find it in MinIO's console
(http://localhost:9001/, user `exponential`, the password of `minio_password.txt`); clear the caches and watch Valkey's
keys change generation. Check the parts:

```bash
podman compose exec web ./console exp:cluster:s3:check
podman compose exec web php extension/sevenx_valkey_cache/bin/php/ezvalkeycachecheck.php
```

## AWS Lambda: the reference deployment

`deploy/aws-lambda/` (SAM) and `deploy/terraform/` (Terraform or OpenTofu) build the same architecture:

```
            CloudFront ──── /var/*/storage/*, /var/*/cache/public/* ──► S3 storage bucket
                │      └─── /design/*, /extension/*, /share/icons/* ──► S3 assets bucket
                ▼
     Lambda web function (PHP-FPM, Bref)          EventBridge Scheduler
                │                                          ▼
                │                           Lambda console function (runcronjobs.php --time-budget=840)
                ▼                                          │
   RDS Proxy ─► Aurora Serverless v2 (MySQL or PostgreSQL) ◄┘
   ElastiCache Serverless for Valkey (TLS, ACL user)
```

1. **Build the image** in a clean checkout (it runs composer, trims the AWS SDK to S3, runs `exp:build
   --writable-dir=/tmp/exp`, uploads the design assets and pushes to ECR):

   ```bash
   ASSETS_BUCKET=<assets bucket> ECR_REPOSITORY=<account>.dkr.ecr.eu-central-1.amazonaws.com/exponential \
     deploy/aws-lambda/build.sh --siteaccess-list=site,admin
   ```

2. **Deploy** with SAM:

   ```bash
   sam deploy --template-file deploy/aws-lambda/template.yaml --stack-name exponential \
     --capabilities CAPABILITY_IAM --resolve-image-repos \
     --parameter-overrides ImageUri=<image> DatabaseEngine=postgresql DomainName=www.example.com CertificateArn=<arn>
   ```

   or with Terraform / OpenTofu:

   ```bash
   cd deploy/terraform && tofu init && tofu apply -var image_uri=<image> -var database_engine=mysql
   ```

   `DatabaseEngine` / `database_engine` chooses Aurora MySQL or Aurora PostgreSQL; both are Serverless v2 behind RDS
   Proxy, so bursts of function instances do not exhaust the database's connections.

3. **Install the database** once from the console function (`bin/php/install.php` or importing an existing
   database), then open the site under the CloudFront domain.

4. **Roll back** by deploying the previous image tag; files, caches and data stay as they are. Database migrations
   run as a console invocation before the switch and must be forward compatible.

**Sessions** stay in the database by default (`ezpSessionHandlerDB`), so a login survives a change of instance.

**Cronjobs:** one EventBridge schedule per part, each a single run with a budget of 840 s below the 900 s limit; exit
code 3 means work remains and the next schedule continues it.

**Logs:** every line in CloudWatch is JSON with `level`, `message`, `siteaccess` and the request id. Watch errors,
duration, throttles, database connections (RDS Proxy) and cache memory.

**Uploads above 6 MB:** Lambda limits a request to 6 MB. Large files need direct uploads to the bucket; until those
are enabled, the upload limit of the site is 6 MB.

## Google Cloud Run

Cloud Run runs the same container image idea without Bref, with the image from `docker/Dockerfile`:

- **Files:** Google Cloud Storage through its S3-compatible XML API: create an HMAC key for a service account and set
  `EXP_INI__file__eZDFSS3Settings__Endpoint=https://storage.googleapis.com`, `...__UsePathStyleEndpoint=true`,
  `...__Region=auto`, the key in `S3_ACCESS_KEY_ID` / `S3_SECRET_ACCESS_KEY` (from Secret Manager), and
  `AccessKeyIdSecret=env:S3_ACCESS_KEY_ID`, `SecretAccessKeySecret=env:S3_SECRET_ACCESS_KEY`.
- **Caches:** Memorystore for Valkey (cluster mode, TLS, IAM or password auth): `EXP_INI__valkey__ValkeySettings__Mode=cluster`,
  `...__Seeds`, `...__TLS=enabled`.
- **Database:** Cloud SQL for MySQL or PostgreSQL through the Cloud SQL connector socket.
- **Read-only:** Cloud Run's file system is writable in memory; still set `EXP_WRITABLE_DIR=/tmp/exp` and build with
  `exp:build --writable-dir=/tmp/exp`, so instances start from the seed.
- **Cronjobs:** Cloud Scheduler calls a Cloud Run job running `php runcronjobs.php <part> --time-budget=<s>`.
- **Logs:** `EXP_LOG_OUTPUT=stderr`; Cloud Logging reads the JSON lines as structured entries.

```bash
gcloud run deploy exponential --image <image> --region europe-west3 \
  --set-env-vars EXP_WRITABLE_DIR=/tmp/exp,EXP_LOG_OUTPUT=stderr,EXP_INI__file__eZDFSS3Settings__Bucket=<bucket>,... \
  --set-secrets S3_SECRET_ACCESS_KEY=exp-s3-secret:latest,VALKEY_PASSWORD=exp-valkey:latest
```

## Other clouds

| Cloud | Files | Caches | Functions or containers | What differs |
|---|---|---|---|---|
| STACKIT | Object Storage (`https://object.storage.eu01.onstackit.cloud`, path-style, region `eu01`) | Redis/Valkey service | SKE (Kubernetes) | No function runtime: containers with the local-stack image settings |
| Open Telekom Cloud | OBS (`https://obs.eu-de.otc.t-systems.com`, region `eu-de`) | DCS for Redis | FunctionGraph (container images) or CCE | FunctionGraph has its own HTTP trigger and time limits; cronjobs through its timer trigger |
| Azure | Blob Storage has no S3 API: use an S3 gateway (MinIO gateway) or NFS on Azure Files | Azure Cache for Redis | Container Apps | Container Apps jobs for cronjobs |

S3-compatible stores are tested with MinIO; check any of them with `exp:cluster:s3:check` before switching.

The same building blocks (files in a bucket, caches and sessions in Valkey, one database) also let long-running nodes
share one site behind a load balancer of your own: [HAProxy in front of Exponential](../haproxy/README.md).

## Limits and costs

- Request and response: 6 MB on Lambda. Web function time limit: 60 s by default (configurable up to 900 s).
- Cold start: an instance copies the build's seed into `/tmp/exp` once and compiles nothing; first requests also
  open the database and Valkey connections.
- Search: the built-in database search engine; Solr or OpenSearch need a service of their own.
- Costs that do not scale to zero: RDS Proxy, the Aurora minimum capacity, the ElastiCache minimum, NAT gateways (the
  reference has none; add one only when the site calls external services). Small sites can drop RDS Proxy and use a
  small RDS instance.

## Checklist

- [ ] `exp:cluster:s3:check` passes; `exp:cluster:s3:migrate` copied the existing files
- [ ] `ezvalkeycachecheck.php` passes, eviction policy `volatile-lru`
- [ ] `exp:build --writable-dir=...` passes; `exp:readonly:check` passes
- [ ] `EXP_LOG_OUTPUT=stderr`; log lines arrive in the platform's log service
- [ ] every cronjob part scheduled with `--time-budget`
- [ ] no password in any INI file or image layer
