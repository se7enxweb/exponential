## 2026-12-17: A guide to running Exponential and Exponential Platform behind HAProxy, in English and German

### Added

- Added: The guide "HAProxy in front of Exponential" (`doc/eng-us/guides/haproxy/`, German
  `doc/ger-de/anleitungen/haproxy/`), eleven pages: topologies from one node to a weighted cluster with last-resort
  servers, behind Cloudflare and with an HTTP/3 front; SNI passthrough or TLS termination, certificates and the redirect
  to HTTPS; the PROXY protocol to nginx and Apache, `X-Forwarded-For` and `X-Forwarded-Proto`, the kernel's
  `TrustedProxies[]`, Velocity's own trusted proxy list, `CF-Connecting-IP` and Exponential Platform's
  `TRUSTED_PROXIES`; health checks through TLS and the PROXY protocol with tolerant timing, a TCP floor, watch-only PHP
  checks, CPU agent weights and maintenance mode; weights, runtime drains, the last-server rule, reloads that keep
  runtime state and zero-downtime deploys with `exp:velocity deploy`; shared sessions, the DFS cluster, caches on each
  node and purges with `exp_proxy_purge`; HTTP/2 and HTTP/3 with `Alt-Svc` and shared TLS ticket keys; rate limits with
  stick tables next to the request shield, timeouts, logging, the stats socket and alerts; three complete example
  configurations checked with `haproxy -c` (including one for Exponential Platform with Varnish); troubleshooting and a
  go-live checklist.

### Updated

- Updated: The guides indexes, the Cloudflare guide, the pages on trusted proxies, Velocity protocols, the clustering
  overview, serverless, several web nodes, health checks and Varnish and reverse proxies link the new guide.
