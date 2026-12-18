---
title: HAProxy topologies for Exponential
audience: admin, hosting
summary: The shapes an Exponential installation takes behind HAProxy - one node with HAProxy in front, two nodes active and backup, a weighted cluster of several nodes with last-resort servers, many sites on one load balancer, HAProxy behind Cloudflare, and an HTTP/3 front next to TCP passthrough - with what each needs from Exponential and what it survives.
keywords: HAProxy, topology, single node, active backup, failover, weighted cluster, weight, backup, last resort, multi-site, SNI routing, Host routing, Cloudflare, CF-Connecting-IP, HTTP/3, QUIC, DFS, shared sessions, single point of failure, VRRP, keepalived
type: guide
---
# Topologies

[HAProxy guide](README.md) · Next: [TLS passthrough or termination](tls-passthrough-or-termination.md)

## Contents

1. [One node with HAProxy in front](#one-node-with-haproxy-in-front)
2. [Two nodes: active and backup](#two-nodes-active-and-backup)
3. [A weighted cluster](#a-weighted-cluster)
4. [Many sites on one load balancer](#many-sites-on-one-load-balancer)
5. [Behind Cloudflare](#behind-cloudflare)
6. [With an HTTP/3 front](#with-an-http3-front)
7. [What each shape survives](#what-each-shape-survives)

## One node with HAProxy in front

```
visitor --> HAProxy :443 --> nginx / Apache / Velocity on the same machine or one web node
```

Useful even without a second node: HAProxy terminates TLS or passes it through, adds rate limits, and gives you a
place to put a second node later without a DNS change. Exponential needs only the trusted proxy:

- HAProxy on the **same machine**: the kernel's default `TrustedProxies[]` (`127.0.0.1`, `::1`) already trusts it.
- HAProxy on **another machine**: list its address in `site.ini [HTTPHeaderSettings] TrustedProxies[]`, or use the
  PROXY protocol so the web server sees the visitor as the peer
  ([PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md)).

## Two nodes: active and backup

```
              +--> node A  weight 100          (serves everything)
HAProxy ------+
              +--> node B  backup              (serves only when A is down)
```

```haproxy
backend be_site_https
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com
    http-check expect status 200
    server a 10.0.0.11:443 check check-ssl verify none
    server b 10.0.0.12:443 check check-ssl verify none backup
```

- A `backup` server receives traffic only when every non-backup server is down (or, with `option allbackups`, all
  backups share it).
- The backup must be able to serve the site **now**: the same code, the same database (or a replica that can be
  promoted), the same stored files. A backup on a stale copy is worse than a maintenance page.
- This is the simplest shape for a site whose second node is smaller or farther away.

## A weighted cluster

```
              +--> node A  weight 100
HAProxy ------+--> node B  weight 100
              +--> node C  weight 30        (a smaller node, or one that also runs the database)
              +--> node A  backup, no check (last resort)
```

Requests are spread by weight (`balance roundrobin` is the default; `leastconn` suits long requests such as
exports). In production, a third node that also carries other work serves at weight 30 next to two nodes at 100,
and a smaller standby node is a `backup` with a slower check interval (`inter 30s`).

What the nodes must share so that any node can answer any request
([Sessions, files and caches](sessions-files-and-caches.md)):

| What | Shared how |
|---|---|
| The database | one database for all nodes (a primary, with replicas if you have them) |
| Stored files (`var/<site>/storage/`) | the DFS cluster file handler on a shared mount or an S3 bucket |
| Sessions | `ezpSessionHandlerDB`, or PHP's Redis/Valkey session handler pointing at one store |
| Cache expiry and purges | the DFS cluster (cache files and `expiry.php`), `httpcache.ini SharedStateDir` on the shared disk |
| Code | identical on every node, deployed from one source |

**Last-resort servers.** The production configuration ends every backend with one `backup` line per node that has
no check of its own and tracks a plain TCP "floor" check instead (see
[Health checks](health-checks.md#a-floor-so-a-backend-is-never-empty)). If every real check fails at once (a load
spike that makes all application checks time out), HAProxy still sends visitors to a node instead of answering
`503`.

## Many sites on one load balancer

One HAProxy can carry many sites. The front end chooses the backend from the name:

- in a TCP front (TLS passthrough) by the SNI name: `use_backend be_site_https if { req.ssl_sni,lower -m str www.example.com }`;
- in an HTTP front by the `Host` header: `use_backend be_site_http if { req.hdr(host),field(1,:),lower -m str www.example.com }`.

`field(1,:)` drops a port (`www.example.com:443`), `lower` makes the match case-insensitive, `-m str` is an exact
match and `-m end .example.com` matches every subdomain. Put exact names before suffix rules; HAProxy uses the first
`use_backend` that matches. A `default_backend` catches names you did not list; make it a backend that answers
nothing useful (a closed TLS handshake or a `404`) rather than an arbitrary site, so that an unknown name never shows
another site's content.

Each site gets its own backend pair (`be_<site>_http`, `be_<site>_https`) with its own servers, weights and checks,
so one site can run on two nodes and another on one. Keep a site's two backends in step: the production
configuration makes the HTTPS servers `track` the HTTP servers, so both change state together.

## Behind Cloudflare

```
visitor --> Cloudflare edge --> HAProxy :443 (TCP) --> nodes
```

- HAProxy sees Cloudflare's edge addresses, not the visitor. In TCP mode it cannot read headers, so it passes the
  edge address on in the PROXY protocol. The node's web server then takes the visitor from `CF-Connecting-IP`, but
  only when the PROXY address is one of Cloudflare's published ranges
  ([PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md#behind-cloudflare)).
- With HAProxy terminating TLS (HTTP mode), HAProxy can do that itself: an ACL with Cloudflare's ranges, and
  `http-request set-header X-Forwarded-For %[req.hdr(CF-Connecting-IP)] if from_cloudflare`.
- SSL/TLS mode **Full (strict)** in Cloudflare; the origin (HAProxy or the nodes) presents a valid certificate for the
  name. HTTP/3 for visitors of a proxied name is a Cloudflare setting; HAProxy's own HTTP/3 front is reached only by
  names that are not proxied.
- Keep the Cloudflare ranges current (they change from time to time) and refuse a download that is empty or
  implausible; the production setup refreshes them daily and keeps the old list on any error.
- [Cloudflare with Exponential](../cloudflare/README.md) covers the Cloudflare side.

## With an HTTP/3 front

```
visitor --TCP 443--> HAProxy fe_https (mode tcp, SNI passthrough) --PROXY v2--> node :9444 (TLS)
visitor --UDP 443--> HAProxy fe_h3 (QUIC, TLS ends here) --TLS + PROXY v2--> node :9444 (same port)
```

QUIC cannot be passed through by SNI the way TCP TLS can, so HTTP/3 needs a second front that ends QUIC on the load
balancer and then forwards each request to the same node port the TCP path uses, over verified TLS. The HTTP/3
servers `track` their TCP twins, so a drain or a failed check takes both out together.
[HTTP/2 and HTTP/3](http2-and-http3.md) has the configuration.

## What each shape survives

| Shape | Survives | Does not survive |
|---|---|---|
| One node behind HAProxy | nothing more than the node alone | the node failing |
| Active and backup | the active node failing (the backup takes over within the check's `fall` x `inter`) | both failing; a stale backup |
| Weighted cluster with last resort | one or more nodes failing; all checks timing out at once (last resort serves) | the database or the shared file store failing |
| Any shape | maintenance on one node at a time | the load balancer itself failing |

**The load balancer is one machine.** To survive it failing, run two HAProxy machines with a floating address
(VRRP, for example keepalived) or DNS failover, with the same configuration on both. A second load balancer is its own
project; the configuration on these pages works unchanged on each of them.

## Related pages

- [Several web nodes (hosting)](../../help/hosting/operations/several-web-nodes.md)
- [Clustering overview](../../features/6.0/clustering-overview.md)
- [Clustering and shared storage (hosting)](../../help/hosting/operations/clustering-and-shared-storage.md)
- [Cloudflare: clusters and reliability](../cloudflare/clusters-and-reliability.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
