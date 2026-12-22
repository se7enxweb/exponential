# Moving caches out of the DFS cluster into Valkey

This guide is for administrators of an Exponential installation that runs on the DFS cluster
(`file.ini [ClusteringSettings] FileHandler=eZDFSFileHandler`) on one or several nodes. On the DFS cluster every cache
file is stored twice: as a row of the table `ezdfsfile_cache` and as a file on the shared mount. A busy site writes
thousands of template-block and view cache rows a day, the table and its indexes grow, and the database and the
shared disk carry load that has nothing to do with content. This guide moves the caches into Valkey (or Redis) with
the dispatching cluster file handler, while images, uploads and other stored files stay in the DFS cluster.

Everything below was checked against the code: `kernel/private/classes/clusterfilehandlers/expdispatchclusterfilehandler.php`,
`lib/ezutils/classes/ezexpiryhandler.php`, `lib/ezutils/classes/expexpirystorage.php`, and in the extension
`sevenx_valkey_cache` the classes `sevenxValkeyClusterFileHandler` and `sevenxValkeyExpiryStorage`.

[Guides](README.md) · Feature: [Caches and files in different places](../features/6.0/dispatch-cluster-file-handler.md) ·
Related: [Caches](caches.md), [Clustering overview](../features/6.0/clustering-overview.md)

## In short

- Switch `FileHandler` to `expDispatchClusterFileHandler`, with `CacheHandler=sevenxValkeyClusterFileHandler` and
  `StorageHandler=eZDFSFileHandler`, and keep the expiry timestamps in Valkey with
  `site.ini [FileSettings] ExpiryStorage=sevenxValkeyExpiryStorage`.
- Every node that serves the installation, and every node that runs its cronjobs, must use the **same Valkey
  server** and switch at the same time. A Valkey per node, or one node left on the DFS handler, keeps caches and
  expiry timestamps in two places, and a publish then expires only one of them.
- Cache paths go to Valkey; images, uploads, image aliases and the public caches browsers fetch by URL (packed
  scripts and stylesheets, text images) stay in the DFS cluster.
- Afterwards, remove the old cache rows of `ezdfsfile_cache` and their files in small batches.

## Requirements

- **The kernel**: Exponential 6.0.15 with `expDispatchClusterFileHandler`
  (`kernel/private/classes/clusterfilehandlers/expdispatchclusterfilehandler.php` exists). Cache-blocks with
  `subtree_expiry` and Velocity's public cache roots need the kernel of 2026-12-22 or later.
- **The extension**: `sevenx_valkey_cache` 1.0.2.18 or later, active for every siteaccess, with `sevenx_valkey` for the
  connection. 1.0.2.16 and 1.0.2.17 have the handler too, but with `InstallationHash=auto` they give each siteaccess
  with a site name of its own a namespace of its own: a publish in the administration does not expire the caches of
  the front siteaccesses. Do not use them for this.
- **The same code on every node**: check each node that is in the load balancer's backends with a weight, and the node
  that runs the cronjobs. A node without the class stops with a fatal error once the setting reaches it.
- **Valkey**: one server (or one replicated master behind the same address) reachable from every node,
  `maxmemory-policy volatile-lru` (every entry has a lifetime, `FileTTL`, default 7 days), and memory to spare for the
  template-block and view caches of the installation.

Check the connection on every node, as the site user:

```bash
php extension/sevenx_valkey_cache/bin/php/ezvalkeycachecheck.php
valkey-cli -h 127.0.0.1 -p 6379 info server | grep run_id     # the same run_id on every node
```

## The settings

In `settings/override/file.ini.append.php`, after the DFS block (the `[eZDFSClusteringSettings]` stay as they are,
the storage side uses them):

```ini
[ClusteringSettings]
FileHandler=expDispatchClusterFileHandler

[DispatchClusteringSettings]
CacheHandler=sevenxValkeyClusterFileHandler
StorageHandler=eZDFSFileHandler
```

In `settings/override/site.ini.append.php`:

```ini
[FileSettings]
ExpiryStorage=sevenxValkeyExpiryStorage
```

The namespace of the entries and of the expiry timestamps comes from `valkeycache.ini [ValkeyCacheSettings]
FileHandlerHash` (default `auto`: a fixed `InstallationHash` when one is set, else the hash of the database name and
the var directory). Set a fixed string only when two installations with the same database name and var directory
share one Valkey server.

## Switching a site that runs on several nodes

1. Back up both override files on every node (`cp -p file.ini.append.php file.ini.append.php.before-valkey-caches`).
2. Write the settings on every node, one after the other, without waiting in between.
3. On every node, as the site user: `php bin/php/ezcache.php --clear-tag=ini`.
4. On every node, let PHP read the settings again: reload PHP-FPM (`systemctl reload <php-fpm unit>`, graceful) and
   restart the site's Velocity instances, if it has any (`exp:velocity restart`, or `vcc restart <host>` for each
   instance). A worker that keeps running keeps the handler it started with.
5. There is no need to clear all caches: the Valkey side starts empty, and every cache is built again on its first
   request. On a busy site this costs one rebuild of the template-blocks; switch at a quiet time.

## Checking that it works

New cache rows must stop. Count the rows written in the last minutes, by scope (PostgreSQL; MySQL has the same
columns):

```sql
SELECT scope, count(*) FROM ezdfsfile_cache
 WHERE abs(mtime) > extract(epoch FROM now())::bigint - 900
 GROUP BY scope ORDER BY 2 DESC;
```

After the switch only stored files may appear here: `image`, `binaryfile` and the public caches (`ezjscore` for packed
files, `texttoimage`). `template-block`, `viewcache`, `user-info-cache` and the other cache scopes stay at 0.

In Valkey, the entries are hashes below `<KeyPrefix><hash>:fh:<generation>:f:{<path>}` and the expiry timestamps
one hash `<KeyPrefix><hash>:fh:expiry:{var/<site>/cache/expiry.php}`:

```bash
valkey-cli --scan --pattern 'sevenx_valkey_cache:*:fh:expiry:*'          # one key per installation
valkey-cli hgetall 'sevenx_valkey_cache:<hash>:fh:expiry:{var/site/cache/expiry.php}'
```

Then check invalidation and the stored files:

- Clear the template-block cache on one node (`php bin/php/ezcache.php --clear-id=template-block`) and load a page on
  another node: its cache-blocks are built again (the `template-block-cache` value in the expiry hash went up).
- Publish an object in the administration and load its page on a front host: the change shows.
- Load an image and a packed stylesheet of a page from every node: both answer 200 from the DFS cluster.

## Removing the old cache rows and files

The rows the DFS handler wrote for caches are not read any more. Delete them in batches, with a pause between batches
and only while the database server has load to spare, and keep the names of the deleted rows so their files can be
removed from the mount afterwards. Select by path, never by scope alone, so no stored file is touched:

```sql
DELETE FROM ezdfsfile_cache WHERE name_hash IN (
  SELECT name_hash FROM ezdfsfile_cache
   WHERE (name LIKE 'var/%/cache/%' OR name LIKE 'var/cache/%')
     AND name NOT LIKE 'var/%/cache/public/%' AND name NOT LIKE 'var/%/cache/texttoimage/%'
     AND name NOT LIKE 'var/cache/public/%' AND name NOT LIKE 'var/cache/texttoimage/%'
   LIMIT 10000)
RETURNING name;
```

Remove the files of the returned names below the mount point (`MountPointPath/<name>`), one by one; never remove a
whole folder of the mount, other nodes may still be writing to it during the switch. When the table is done, run
`VACUUM (ANALYZE) ezdfsfile_cache`; `REINDEX TABLE CONCURRENTLY ezdfsfile_cache` gives the index space back and is best
run at night.

## Going back

Restore the two override files on every node, run `ezcache.php --clear-tag=ini`, reload PHP-FPM and restart Velocity.
The DFS handler then builds its caches again; the entries in Valkey run out by their lifetime.
