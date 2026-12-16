## 2026-12-16: The DFS cluster keeps its files in Amazon S3 or an S3-compatible store

### Added

- Added: `expDFSFileHandlerS3Backend` (`kernel/private/classes/clusterfilehandlers/dfsbackends/s3.php`), a DFS file
  backend for Amazon S3 and S3-compatible stores (MinIO, STACKIT, Open Telekom Cloud OBS, Google Cloud Storage),
  off by default: `file.ini [eZDFSClusteringSettings] DFSBackend=expDFSFileHandlerS3Backend` with the new block
  `[eZDFSS3Settings]`. Credentials come from the AWS provider chain or from two secret names of the secret store,
  never from an INI value. Multipart uploads, ranged reads, server-side copies, batch deletes, paginated listing,
  a crash-safe rename order and CDN URLs through `PublicBaseUrl`. Needs `aws/aws-sdk-php` (suggested).
- Added: `exp:cluster:s3:check` (settings and bucket access, `--orphans`, `--delete-orphans`) and
  `exp:cluster:s3:migrate` (copies an existing share into the bucket, `--dry-run`, resumable).
- Added: the cluster gateway (`index_cluster.php`) streams files from the bucket when `config.cluster.php` defines
  `CLUSTER_S3_BUCKET`.
- Added: `doc/eng-us/features/6.0/dfs-s3-backend.md`; the DFS backend parity checks run with the files in MinIO in CI.
