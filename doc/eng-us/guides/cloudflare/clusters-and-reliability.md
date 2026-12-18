---
title: Cloudflare Load Balancing, failover and reliability for Exponential clusters
audience: admin, hosting
summary: Spreading an Exponential site over several nodes with Cloudflare Load Balancing - pools, monitors on the content API's health routes, sessions shared or pinned with session affinity, what must be shared between nodes (DFS storage, the HTTP cache state, purges), maintenance one node at a time, Argo Smart Routing, Always Online and stale-if-error, failover to a standby, and DNS for the site's outgoing mail (SPF, DKIM, DMARC) with Cloudflare.
keywords: Cloudflare, Load Balancing, load balancer, pool, origin, monitor, health check, /api/content/v1/health/ready, health.ready, EnabledSetList, health, session affinity, __cflb, ezpSessionHandlerDB, sessions, DFS cluster, SharedStateDir, failover, standby, steering, Argo Smart Routing, Always Online, stale-if-error, ClientStaleIfError, maintenance mode, 503, Retry-After, MX, SPF, DKIM, DMARC, MailSettings, TransportServer, Email Routing, cluster
type: guide
---
# Clusters and reliability

[Cloudflare guide](README.md) · Previous: [Headless and edge](headless-and-edge.md) · Next: [Operations and checklist](operations-and-checklist.md)

## Contents

1. [Before you balance: what the nodes share](#before-you-balance-what-the-nodes-share)
2. [Pools and origins](#pools-and-origins)
3. [Health checks](#health-checks)
4. [Sessions and affinity](#sessions-and-affinity)
5. [Maintenance one node at a time](#maintenance-one-node-at-a-time)
6. [Failover to a standby](#failover-to-a-standby)
7. [Argo Smart Routing](#argo-smart-routing)
8. [Always online and maintenance](#always-online-and-maintenance)
9. [Mail DNS for the site](#mail-dns-for-the-site)

## Before you balance: what the nodes share

Cloudflare Load Balancing sends each request to one of several origins. Exponential must be set up so that any node
can answer any request ([Clustering overview](../../features/6.0/clustering-overview.md),
[Clustering and shared storage (hosting)](../../help/hosting/operations/clustering-and-shared-storage.md)):

| What | Shared how |
|---|---|
| The database | one database (or a primary with replicas) for all nodes |
| Stored files (`var/<site>/storage/`) | the DFS cluster: an NFS share, or a bucket ([R2](storage-and-media.md#r2-as-the-s3-dfs-backend)) |
| Sessions | a shared store, or session affinity at the load balancer ([below](#sessions-and-affinity)) |
| The role-aware HTTP cache | each node keeps its own pages; purges reach every node through `httpcache.ini SharedStateDir` on the shared disk |
| Purges to Cloudflare | sent by the node where the publish happened; Cloudflare is one cache for all |
| Cron parts | on one node, unless a part is meant to run on every node |

## Pools and origins

- One **pool** per data center or provider, one **origin** per Exponential node (its public address, or its
  [Tunnel](security.md#cloudflare-tunnel-instead-of-open-ports)).
- Origins keep their own TLS certificate for the site's host name; with Full (strict) each must present a valid one
  ([SSL/TLS](dns-proxying-and-tls.md#ssltls-full-strict)).
- Every node needs the same `TrustedProxies[]` for Cloudflare's ranges, and every node's firewall admits only them.
- Weights per origin let a larger node take more traffic; steering by latency or region suits pools in several places.

## Health checks

A monitor should fail when a node cannot serve real pages, and should not create sessions or fill caches.

| Monitor path | What it proves | Notes |
|---|---|---|
| `/api/content/v1/health/ready` | PHP, the database, `var`, the cache and the storage answer; `503` when one fails | needs the feature set `health` (`rest.ini [ApiOperationSettings] EnabledSetList[]=health`) and the content API on ([Health and status](../../headless/health-and-status.md)) |
| `/api/content/v1/health/live` | PHP answers | a liveness probe only |
| A small public page | the whole stack renders | heavier; make sure it starts no session |

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

- Monitor settings: method `GET`, expected code `200`, the site's host name in the `Host` header, interval 60 seconds,
  two retries.
- Anonymous answers of `live` and `ready` may be cached for `[ContentApiSettings] AnonymousMaxAge` seconds; monitors
  of the load balancer go to the origin directly and are not cached by the zone, but a cache at the origin (Velocity's
  response cache) could answer. Lower `AnonymousMaxAge` if every probe must reach PHP.
- Allow the monitors through the [request shield](../request-shield.md) and through your WAF rules; Cloudflare
  documents the address ranges its health checks come from.
- [Health checks and uptime (hosting)](../../help/hosting/operations/health-checks-and-uptime.md) compares the options.

## Sessions and affinity

By default (`site.ini [Session] Handler=` empty), PHP keeps sessions, usually in files on each node. A signed-in user
sent to another node is then signed out. Either:

- **share the sessions**: `Handler=ezpSessionHandlerDB` (sessions in the database), or PHP's Redis or Valkey session
  handler pointing at one server for all nodes; or
- **pin users to a node**: session affinity "By cookie" on the load balancer (Cloudflare sets its own `__cflb`
  cookie). Simple, but a node that fails takes its users' sessions with it.

Shared sessions are the better choice for editors: the administration keeps drafts and locks in the database
anyway.

## Maintenance one node at a time

Exponential's maintenance mode ([Maintenance mode](../maintenance-mode.md)) answers pages and the API with
`503 Service Unavailable`, `Retry-After` and `no-store`, so the monitor takes that node out of the pool. For an
upgrade:

1. Disable the origin in the pool (or let maintenance mode do it through the monitor).
2. Upgrade the node, check it on its own address.
3. Enable it again, then the next node.

Database migrations that the code of every node depends on run once, at the switch, as the upgrade guide says
([Upgrading](../upgrading.md)).

## Failover to a standby

- **Steering "Off" with failover**: all traffic to the primary pool, the standby pool only when every origin of the
  primary is unhealthy.
- The standby must be current: a database replica that can be promoted, and the same storage (a bucket both use, or
  a synchronized copy). A standby on a read-only replica can serve visitors; editors must not publish there until it
  is promoted.
- A fallback pool can be a static copy of the site (a [static publishing](../static-publishing.md) target served by
  Pages), so visitors read the last published state while the cluster is down.

## Argo Smart Routing

Argo sends the edge-to-origin traffic over Cloudflare's faster paths. It helps uncached requests (signed-in users,
the administration, the API, search) when the origin is far from the visitors. Nothing changes in Exponential; it is
billed by traffic.

## Always online and maintenance

- **Stale content first:** with `httpcache.ini ClientStaleIfError=<n>` the kernel allows the edge to serve an expired
  page for `<n>` seconds while the origin fails ([Caching pages at the edge](edge-caching-without-varnish.md#stale-content-while-the-origin-works-or-fails)).
  That covers anonymous pages Cloudflare already holds.
- **Always Online** serves a saved copy of public pages when the origin cannot be reached at all. It covers only
  anonymous pages that were saved; signed-in users, forms and the API get an error. Treat it as a last resort, not as
  the plan.
- **Custom error pages** at Cloudflare (for `5xx` and `1xxx` errors) can show your design instead of Cloudflare's.

## Mail DNS for the site

Exponential sends mail itself (`site.ini [MailSettings]`: `Transport=sendmail` by default, or `SMTP` with
`TransportServer`, `TransportPort`, `TransportConnectionType`). Cloudflare does not send it; Cloudflare's DNS only
holds the records that make it trusted:

- **`MX`** and the mail host's `A` records: DNS only, never proxied.
- **SPF** (`TXT` on the sending domain): name the server or relay that really sends, e.g.
  `v=spf1 include:<your relay's SPF> -all`.
- **DKIM**: the `TXT` record your relay or mail server publishes the key in.
- **DMARC**: `_dmarc` `TXT`, start with `p=none` and a report address, tighten later.
- Sending straight from the web server puts the origin's address in the mail's headers. Behind Cloudflare, send through
  an SMTP relay (`Transport=SMTP`) so the origin stays hidden.
- **Email Routing** at Cloudflare forwards incoming mail for the domain to other mailboxes; it does not send the site's
  mail.

## Related pages

- [HAProxy in front of Exponential](../haproxy/README.md): the same cluster behind your own load balancer
- [Clustering overview](../../features/6.0/clustering-overview.md)
- [Clustering and shared storage (hosting)](../../help/hosting/operations/clustering-and-shared-storage.md)
- [Health checks and uptime (hosting)](../../help/hosting/operations/health-checks-and-uptime.md)
- [Several Varnish servers and clusters](../varnish/several-servers-and-clusters.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
