## 2026-12-16: Caches can live in a cache store while stored files stay on the file storage

### Added

- Added: `expDispatchClusterFileHandler`, a cluster file handler that sends cache paths to one handler and every
  other path to another (`file.ini [DispatchClusteringSettings] CacheHandler`, `StorageHandler`,
  `PublicCacheDirectories[]`); the public caches (packed JavaScript and CSS, text-to-image) stay with the storage
  handler. Off by default.
- Added: `expExpiryStorage`, the interface of a shared store for the expiry timestamps, selected with
  `site.ini [FileSettings] ExpiryStorage`; `eZExpiryHandler` uses it for reading, storing, counting and fresh reads.
  Empty keeps `expiry.php` with its file lock, as before.
- Added: `doc/eng-us/features/6.0/dispatch-cluster-file-handler.md`.
