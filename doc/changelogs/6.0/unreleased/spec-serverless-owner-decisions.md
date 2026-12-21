## 2026-12-16: The serverless OpenSpec changes record the decisions taken for them on 15 December 2026

### Updated

- Updated: The four OpenSpec changes of the serverless work (#16915) carry the decisions taken before their
  implementation: `add-dfs-s3-backend` (in the kernel, off by default; S3-compatible stores such as MinIO, STACKIT,
  OTC OBS and GCS in scope; credentials from the AWS provider chain or the secret store, never from an INI file;
  presigned uploads from the browser straight to the bucket), `add-valkey-cache-serverless` (the connection layer in
  sevenx_valkey; Valkey optional, needed only without a server; the password from the environment or the secret
  store), `add-readonly-runtime` (a new `WritableDir` setting, `VarDir` unchanged; what `exp:build` builds; every log
  to standard error as JSON) and `add-aws-lambda-deployment` (single-run cronjob parts by default, plus expqueue;
  batches with a cursor; Terraform/OpenTofu, a Cloud Run guide, a local compose/podman stack; Aurora MySQL and
  PostgreSQL). They were built in that order, one pull request each.
