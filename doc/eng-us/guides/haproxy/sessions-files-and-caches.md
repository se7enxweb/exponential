---
title: Sessions, files and caches behind HAProxy
audience: admin, hosting, developer
summary: What several Exponential nodes behind HAProxy must share so that any node can answer any request - sessions in the database or in Valkey/Redis (and why sticky sessions are then not needed), sticky sessions with a cookie when they are, stored files on the DFS cluster, cache expiry and purges across nodes, the HTTP cache with SharedStateDir, Varnish, nginx front caches and Cloudflare in front, purging on publish with exp_proxy_purge, and the same for Exponential Platform.
keywords: sessions, ezpSessionHandlerDB, session handler, Redis, Valkey, session.save_handler, sticky sessions, cookie SERVERID, stick table, persistence, CookieAlwaysAddToHttpResponse, DFS, cluster file handler, NFS, S3, index_cluster.php, expiry.php, httpcache.ini, SharedStateDir, exphttpcache, Velocity response cache, Varnish, nginx microcache, Cloudflare, exp_proxy_purge, purge on publish, sevenx_valkey_cache, SESSION_HANDLER_ID, HTTPCACHE_PURGE_TYPE
type: guide
---
# Sessions, files and caches

[HAProxy guide](README.md) · Previous: [Weights, draining and deploys](weights-draining-and-deploys.md) · Next: [HTTP/2 and HTTP/3](http2-and-http3.md)

## Contents

1. [Any node answers any request](#any-node-answers-any-request)
2. [Sessions](#sessions)
3. [When you do want sticky sessions](#when-you-do-want-sticky-sessions)
4. [Stored files: the DFS cluster](#stored-files-the-dfs-cluster)
5. [Caches on each node](#caches-on-each-node)
6. [Caches in front of the nodes](#caches-in-front-of-the-nodes)
7. [Purging on publish](#purging-on-publish)
8. [Exponential Platform](#exponential-platform)

## Any node answers any request

HAProxy sends each request to whichever node its balancing picks. An installation behind it works without surprises
when nothing a request needs lives on only one node:

| What | Shared how | Without it |
|---|---|---|
| Database | one database (primary, optionally replicas) | nodes show different content |
| Sessions | database or Valkey/Redis | users are signed out when they change node |
| Stored files | DFS cluster file handler (NFS mount or S3 bucket) | images uploaded on one node are missing on the other |
| Cache expiry | DFS (cache files and `expiry.php`) or a shared Valkey cache | a clear on one node is not seen on the others |
| HTTP cache purges | `httpcache.ini SharedStateDir` on the shared disk | stale pages on the nodes that did not publish |
| Code and settings | deployed to every node from one source | requests behave differently by node |

[Several web nodes (hosting)](../../help/hosting/operations/several-web-nodes.md) and the
[Clustering overview](../../features/6.0/clustering-overview.md) describe each part.

## Sessions

`site.ini [Session] Handler` decides where sessions live ([Sessions](../sessions.md)):

```ini
# settings/override/site.ini.append.php: sessions in the database, seen by every node
[Session]
Handler=ezpSessionHandlerDB
```

Or keep the default handler (PHP's own) and point PHP at one Redis or Valkey server for all nodes, in the PHP-FPM pool
of every node:

```ini
; php-fpm pool or php.ini, the same on every node (phpredis extension)
php_value[session.save_handler] = redis
php_value[session.save_path]    = "tcp://10.0.0.20:6379?database=2"
```

With shared sessions **no sticky sessions are needed**: a signed-in editor may reach a different node on every request
and stays signed in. That is the better choice for editors: a node that fails or is drained takes nobody's session
with it, and the administration keeps drafts and locks in the database anyway. `ezpSessionHandlerDB` also lets
**Setup > Sessions** list and remove sessions.

A Valkey or Redis server that evicts keys when full loses sessions silently: give it enough memory, a `maxmemory-policy`
that does not evict session keys (or a dedicated database or instance for sessions), and watch evictions.

## When you do want sticky sessions

If sessions stay in files on each node, HAProxy must keep each user on the node that holds the session. In HTTP mode
(TLS terminated on HAProxy):

```haproxy
backend be_example
    mode http
    cookie SRV insert indirect nocache httponly secure
    server node1 10.0.0.11:80 check cookie n1
    server node2 10.0.0.12:80 check cookie n2
```

HAProxy adds its own cookie naming the node and sends returning users there. A node that fails or is drained then signs
its users out. `[Session] CookieAlwaysAddToHttpResponse=enabled` makes Exponential send the session cookie on every
response once a session runs, for balancers that route by the session cookie itself (those responses are
`Cache-Control: private`).

In TCP mode (passthrough) HAProxy cannot see cookies; the only persistence there is by source address
(`balance source` or a `stick-table` on `src`), which sends everybody behind one corporate proxy or one Cloudflare edge
address to the same node. Prefer shared sessions.

## Stored files: the DFS cluster

Uploaded files, image aliases and (with DFS) cache files live in `var/<site>/storage/`. With several nodes, use the DFS
cluster file handler: metadata in the database, the files on a shared mount (NFS) or in an S3 bucket, a local copy on
each node, and `index_cluster.php` serving stored files
([Clustering and shared storage (hosting)](../../help/hosting/operations/clustering-and-shared-storage.md)).

- Mount the share the same way and with the same path on every node; the production share is mounted with a timeout,
  so a share that hangs fails requests that need files instead of blocking PHP workers forever.
- Image aliases generated on one node are visible to all.
- Write and read checks belong in the health check only if a missing share should take the node out; the
  `health/ready` route includes the storage.

## Caches on each node

| Cache | Where | After a publish | After a deploy |
|---|---|---|---|
| View cache, template blocks, `expiry.php` | DFS (shared) or `sevenx_valkey_cache` | cleared by the publish for all nodes | clear once |
| Compiled templates, INI cache | local `var/cache/` (or Valkey) | not affected | clear on each node (`exp:velocity deploy`) |
| Role-aware HTTP cache (`var/<site>/cache/exphttpcache`) | local per node | purge state shared through `SharedStateDir` | clear on each node |
| Velocity response cache | local per node | follows the kernel's purges | `exp:velocity cache clear` on each node |
| OPcache | per PHP-FPM or Velocity | not affected | PHP-FPM reload, Velocity restart |

`httpcache.ini SharedStateDir` points the HTTP cache's purge state at a directory on the shared disk; every node then
sees a purge made on any node ([httpcache.ini settings](../varnish/httpcache-ini-settings.md)).

## Caches in front of the nodes

| Layer | Where it sits | Notes behind HAProxy |
|---|---|---|
| An nginx microcache on each node | between HAProxy and PHP | a few minutes at most; never for requests with a session or sign-in cookie, never for health checks |
| Varnish | between HAProxy and the nodes, or on each node | one shared Varnish is one cache for all nodes; HAProxy sends to Varnish, Varnish to the nodes ([Varnish](../varnish/README.md)) |
| Cloudflare | in front of HAProxy | one edge cache for all nodes ([Cloudflare](../cloudflare/README.md)) |
| HAProxy's own cache (`cache` section, `http-request cache-use`) | on the load balancer, HTTP mode | small objects in memory, no purge by tag; use it for static files at most |

Every cache must pass requests that carry a session cookie or the `is_logged_in` cookie, and must never store a
response with `Set-Cookie`, `private` or `no-store`. The kernel sends the headers that say what may be stored
([HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)).

## Purging on publish

`exp_proxy_purge` ships with every installation and sends the kernel's purges to caches outside PHP: Varnish
(`Type=varnish`, every server in `Servers[]` gets every request), LiteSpeed and Cloudflare. Behind HAProxy:

- Send purges to each Varnish server directly, not through HAProxy: a purge sent through a balancer reaches one
  server only.
- With a cache on each node (Varnish per node), list every node's cache in `Servers[]`.
- With Cloudflare in front, the Cloudflare driver purges the edge once for all nodes; the node where the publish
  happened sends it.
- nginx microcaches with a lifetime of a few minutes are usually left to expire; purge them per node when a change
  must be visible at once.

[exp_proxy_purge settings](../varnish/exp-proxy-purge-settings.md) lists every setting.

## Exponential Platform

- **Sessions:** Symfony's session handler. On 1.0.0.x `SESSION_HANDLER_ID` and `SESSION_SAVE_PATH` select it (the
  shipped Docker example uses `ezplatform.core.session.handler.native_redis` with `tcp://<host>:6379`). On the later
  lines `framework.session.handler_id: null` in `config/packages/framework.yaml` uses PHP's own handler, so the
  `session.save_handler = redis` setting above applies; the DXP skeleton's `.env` sets
  `SESSION_HANDLER_ID=session.handler.native_file` and `SESSION_SAVE_PATH`, which you point at a shared store for
  several nodes.
- **Files:** the DFS settings (`DFS_NFS_PATH` and the `DFS_DATABASE_*` variables on the Nexus 1.0.0.x line) switch the
  DFS file handler on; every node mounts the same share.
- **HTTP cache:** `HTTPCACHE_PURGE_TYPE=local` keeps Symfony's HTTP cache on each node, and a purge reaches only the node
  that published. With several nodes use Varnish (`HTTPCACHE_PURGE_TYPE=varnish`, `HTTPCACHE_PURGE_SERVER` listing
  every Varnish) and list Varnish and HAProxy in `TRUSTED_PROXIES`.
- **Application cache pools:** a shared Redis or Valkey cache pool (`CACHE_POOL`) keeps the content cache consistent
  across nodes; a filesystem pool on each node does not see the other nodes' invalidations.

## Related pages

- [Several web nodes (hosting)](../../help/hosting/operations/several-web-nodes.md)
- [Sessions](../sessions.md)
- [Valkey and Redis (hosting)](../../help/hosting/performance/valkey-and-redis.md)
- [Caching layers (hosting)](../../help/hosting/performance/caching-layers.md)
- [Several Varnish servers and clusters](../varnish/several-servers-and-clusters.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
