---
title: HAProxy in front of Exponential
audience: admin, hosting, developer
summary: The complete guide to running Exponential 6.x and Exponential Platform behind HAProxy - why a load balancer, the usual topologies from one node to a weighted cluster behind Cloudflare with an HTTP/3 front, TLS passthrough or termination, the PROXY protocol and the visitor's real address, health checks that prove PHP answers, weights, draining and zero-downtime deploys, sessions, files and caches, security, logging and monitoring, complete example configurations and troubleshooting.
keywords: HAProxy, load balancer, load balancing, reverse proxy, cluster, several web nodes, SNI, TLS passthrough, TLS termination, PROXY protocol, send-proxy-v2, X-Forwarded-For, X-Forwarded-Proto, TrustedProxies, health check, httpchk, agent-check, weights, backup, drain, maintenance, zero downtime, HTTP/2, HTTP/3, QUIC, Alt-Svc, stick table, rate limiting, stats socket, Exponential Platform, guide index
type: guide
---
# HAProxy in front of Exponential

This guide is for administrators, hosting companies and developers who put **HAProxy** in front of one or more
Exponential 6.x web nodes, or in front of an Exponential Platform (Symfony) installation. It starts from what
Exponential already has (trusted proxies, health routes, shared sessions, the DFS cluster, the HTTP cache and its
purges) and shows the HAProxy configuration that fits it, where the two meet, and what to check.

Everything here is taken from a production load balancer that serves several dozen Exponential sites over three web
nodes, and from the kernel's own documentation. Configurations were checked with HAProxy **3.4.8** and **3.4.9**
(OpenSSL 3.5, built with QUIC); the directives used are also available in the 2.8 and 3.0 long-term branches unless a
page says otherwise.

[Guides](../README.md) · Related: [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md) ·
[Several web nodes (hosting)](../../help/hosting/operations/several-web-nodes.md) ·
[Clustering overview](../../features/6.0/clustering-overview.md) · [Cloudflare with Exponential](../cloudflare/README.md)

```
visitor --> (Cloudflare) --> HAProxy :443 TCP (SNI) / :443 UDP (QUIC) / :80
                                 |  PROXY protocol v2
                                 v
               web node 1, web node 2, ...  (nginx or Apache, PHP-FPM or Velocity)
                                 |
                                 v
               database node (one database), shared files (DFS), shared sessions
```

## In short

- **Two ways to pass HTTPS.** HAProxy either passes TLS through untouched, choosing the backend by the SNI name
  (certificates stay on the web nodes, HTTP/2 is negotiated by the nodes), or ends TLS itself and speaks HTTP to the
  nodes (one place for certificates, HTTP rules and headers). [TLS passthrough or termination](tls-passthrough-or-termination.md).
- **The visitor's address.** With passthrough, the PROXY protocol (`send-proxy-v2`) carries it; the web server takes it
  with `real_ip_header proxy_protocol` (nginx) or `RemoteIPProxyProtocol On` (Apache). With termination, HAProxy
  writes `X-Forwarded-For` and `X-Forwarded-Proto`, and the kernel believes them only from addresses in
  `site.ini [HTTPHeaderSettings] TrustedProxies[]`. [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md).
- **Health checks that mean something.** A check must fail when the site cannot serve, not only when nginx is down,
  and must not take every node out under a load spike. [Health checks](health-checks.md).
- **Any node answers any request.** One database, stored files on the DFS cluster, sessions in the database or in
  Valkey/Redis: then no sticky sessions are needed. [Sessions, files and caches](sessions-files-and-caches.md).
- **Change without downtime.** Weights, backup servers, drain before a deploy, graceful reloads, and a rule that
  never lets the last serving node leave. [Weights, draining and deploys](weights-draining-and-deploys.md).

## Which page for which goal

| Your goal | Read | Time |
|---|---|---|
| Choose a shape: one node, active and backup, a weighted cluster, behind Cloudflare, with HTTP/3 | [Topologies](topologies.md) | 15 minutes |
| Decide where TLS ends, and what that means for certificates, HTTP/2 and headers | [TLS passthrough or termination](tls-passthrough-or-termination.md) | 15 minutes |
| Get the visitor's real address and `https` into nginx, Apache, Velocity, the kernel and Symfony | [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md) | 20 minutes |
| Health checks that reflect PHP and the site, without false alarms | [Health checks](health-checks.md) | 20 minutes |
| Weights, backup servers, draining, maintenance, zero-downtime deploys and reloads | [Weights, draining and deploys](weights-draining-and-deploys.md) | 20 minutes |
| Sessions, stored files and caches on several nodes; purging on publish | [Sessions, files and caches](sessions-files-and-caches.md) | 20 minutes |
| HTTP/2 and HTTP/3 (QUIC) for visitors | [HTTP/2 and HTTP/3](http2-and-http3.md) | 15 minutes |
| Rate limits, crawlers, logging, the stats socket and monitoring | [Security, logging and monitoring](security-logging-and-monitoring.md) | 20 minutes |
| A complete, annotated `haproxy.cfg` for Exponential and one for Exponential Platform | [Example configurations](example-configurations.md) | 30 minutes |
| 504s, wrong client addresses, redirect loops, mixed content, PROXY protocol mismatches, HTTP/3 problems; the go-live checklist | [Troubleshooting and checklist](troubleshooting-and-checklist.md) | 15 minutes |

## Why HAProxy in front of Exponential

- **More than one node.** A second web node lets the site survive one node failing and lets you update one node while
  the other serves. HAProxy spreads requests by weight and takes a node out when its health check fails.
- **One public address for many sites.** One HAProxy can route dozens of host names by SNI or `Host` to the nodes that
  serve each site, each site with its own servers, weights and checks.
- **Maintenance without visitors noticing.** A node can be drained (no new connections, existing ones finish), updated
  and put back; a graceful reload of HAProxy keeps open connections.
- **A place for edge rules.** Rate limits, connection limits and denying abusive clients cost far less in HAProxy than
  in PHP. The kernel's request shield stays the place for rules that need Exponential's knowledge.
- **Protocols for visitors.** HAProxy built with QUIC answers HTTP/3 and forwards to nodes that speak HTTP/1.1 or
  HTTP/2, so Velocity and PHP-FPM need nothing new.

## What Exponential provides for a load balancer

| Need | Exponential's side | Page |
|---|---|---|
| The visitor's address and scheme | `TrustedProxies[]`, `ClientIpByCustomHTTPHeader`; Velocity's `TrustedProxies[]` (`Q.webserver.proxy.trusted`) | [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md) |
| A health route | `/api/content/v1/health/ready` and `/health/live` (feature set `health`), Velocity's `/Q/health`, maintenance mode answering `503` | [Health checks](health-checks.md) |
| Any node answers any request | `ezpSessionHandlerDB` or a shared Redis/Valkey session store, the DFS cluster file handler, `sevenx_valkey_cache` | [Sessions, files and caches](sessions-files-and-caches.md) |
| Purges that reach every cache | `httpcache.ini SharedStateDir`, `exp_proxy_purge` (Varnish, LiteSpeed, Cloudflare drivers) | [Sessions, files and caches](sessions-files-and-caches.md) |
| Zero-downtime deploys | `exp:velocity deploy`, graceful PHP-FPM reloads, maintenance mode per node | [Weights, draining and deploys](weights-draining-and-deploys.md) |
| Abuse protection with site knowledge | the request shield (`exp_request_shield`) on the restored visitor address | [Security, logging and monitoring](security-logging-and-monitoring.md) |

## Exponential Platform

Exponential Platform (the Symfony-based Nexus and DXP distributions) sits behind HAProxy the same way. The differences
are on the application side: Symfony's `TRUSTED_PROXIES` instead of (or, on lines with a legacy kernel, next to) the
kernel's `TrustedProxies[]`, Symfony's session handler, the Platform's own HTTP cache (Symfony's proxy per node, or
Varnish for several nodes) and its DFS settings. Each page has a section for it, and
[Example configurations](example-configurations.md#exponential-platform) has a complete one.

## Conventions on these pages

- `www.example.com` is the site, `admin.example.com` an administration host. `203.0.113.10` is the load balancer's
  public address, `10.0.0.11` and `10.0.0.12` are web nodes on a private network, `10.0.0.5` is the load balancer on
  that network. These are documentation addresses; use your own.
- "Load balancer", "web node" and "database node" are roles, not host names. One machine can hold several roles in a
  small installation.
- Exponential settings go into `settings/override/<file>.ini.append.php` unless a page says otherwise; after a change
  run `./console exp:velocity deploy` (or clear the INI cache and reload PHP-FPM).
- HAProxy changes: check with `haproxy -c -f /etc/haproxy/haproxy.cfg`, then `systemctl reload haproxy` (graceful).

## Related pages

- [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)
- [Velocity protocols](../../bc/6.0/velocity-protocols.md)
- [Several web nodes (hosting)](../../help/hosting/operations/several-web-nodes.md)
- [Health checks and uptime (hosting)](../../help/hosting/operations/health-checks-and-uptime.md)
- [Varnish in front of Exponential](../varnish/README.md)
- [Cloudflare with Exponential](../cloudflare/README.md)
- [Running serverless](../serverless/README.md)
- [The request shield](../request-shield.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
