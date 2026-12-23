# Caches and files in different places: the dispatching cluster file handler and shared expiry timestamps

This page is for administrators who want the caches of an installation in a cache store (Valkey or Redis) while the
stored files stay on the file storage (a local directory, the DFS cluster, the DFS cluster on S3). It describes two
kernel pieces of Exponential 6.0.15 that any cache store can use; the Valkey cache extension `sevenx_valkey_cache`
provides the cache handler and the expiry store for them. Both are off by default. Redmine #16915.

## The dispatching cluster file handler

Every cache and every stored file goes through one cluster file handler (`file.ini [ClusteringSettings]
FileHandler`). `expDispatchClusterFileHandler` is a handler that hands each path to one of two others:

```ini
[ClusteringSettings]
FileHandler=expDispatchClusterFileHandler

[DispatchClusteringSettings]
CacheHandler=sevenxValkeyClusterFileHandler
StorageHandler=eZDFSFileHandler
```

- **Cache paths** go to `CacheHandler`: everything below the cache directory of the current siteaccess
  (`eZSys::cacheDirectory()`, which follows `CacheVarDir` and `CacheDir`), below `var/<site>/cache/` of any siteaccess
  and below `var/cache/`.
- **The public caches** browsers fetch by URL stay with `StorageHandler`, so its `applyServerUri()` (a CDN with the S3
  backend) reaches them: the folders of `PublicCacheDirectories[]` in the cache directory, by default `public`
  (packed JavaScript and CSS) and `texttoimage`.
- **Everything else** (images, uploads, image aliases, binary files) goes to `StorageHandler`.

A method of an instance follows the instance's path. A method that takes paths follows its arguments: a wildcard or
directory list below the cache directory goes to the cache handler, one in the storage to the storage handler, and a
pattern above both (for example `var/*`) to both. A copy or move across the boundary reads on one side and writes on
the other. `getFileList()` and `purge()` ask both handlers.

Clear all caches after switching, and again when switching back.

Cache-blocks with `subtree_expiry` expire by the `modified_subnode` of their node, as on the DFS handler: subtree
caches are never deleted on publish behind this handler. Velocity serves the public caches from the DFS mount when
`StorageHandler` is `eZDFSFileHandler`, as it does without the dispatcher.

## Expiry timestamps in a shared store

The timestamps that decide whether caches are valid (`content-view-cache`, `template-block-cache`, `user-info-cache`
...) live in `expiry.php`, written under a local file lock. Servers or function instances that share no file system
cannot lock each other that way. `site.ini [FileSettings] ExpiryStorage` names an `expExpiryStorage` class that keeps
them in a shared store instead:

```ini
[FileSettings]
ExpiryStorage=sevenxValkeyExpiryStorage
```

The store is made with the path `expiry.php` would have, so each site keeps its own timestamps. Every update is
atomic in the store: `raise()` never lowers a value (two instances that expire different caches at the same moment
both keep their value) and `increment()` never gives the same number twice. Empty (the default) keeps `expiry.php`
exactly as before.

An own store implements `expExpiryStorage` (`lib/ezutils/classes/expexpirystorage.php`): `load()`, `raise()`,
`increment()`, `values()` and `name()`.

## Tests

- `tests/tests/kernel/classes/clusterfilehandlers/expDispatchClusterFileHandlerTest.php`: which paths are cache
  paths, round trips, deletes by pattern and directory list, copies and moves across the boundary, with two file
  handlers on the two sides.
- `tests/tests/lib/ezutils/expExpiryStorageTest.php`: timestamps in a store, two instances, counters, the fallback.
