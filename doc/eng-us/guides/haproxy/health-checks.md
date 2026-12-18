---
title: HAProxy health checks for Exponential
audience: admin, hosting
summary: Health checks that tell HAProxy whether an Exponential node can really serve - what each check proves (TCP, a static token, the site's own token file, the content API's health/ready route, Velocity's /Q/health, a page), checking through the PROXY protocol and TLS with SNI, tolerant timing that survives load spikes, a TCP floor with last-resort servers so a backend is never empty, watch-only backends that alert without taking servers out, agent-check weights from the node's CPU, and maintenance mode.
keywords: HAProxy, health check, option httpchk, http-check send, http-check expect, check-ssl, check-sni, check-alpn, check-send-proxy, inter, fastinter, downinter, fall, rise, timeout check, observe layer7, track, backup, last resort, agent-check, agent-port, agent-inter, weight, drain, /api/content/v1/health/ready, /api/content/v1/health/live, EnabledSetList, health, /Q/health, maintenance mode, 503, Retry-After, exp-cluster-health
type: guide
---
# Health checks

[HAProxy guide](README.md) · Previous: [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md) · Next: [Weights, draining and deploys](weights-draining-and-deploys.md)

## Contents

1. [What a check should prove](#what-a-check-should-prove)
2. [The check targets Exponential offers](#the-check-targets-exponential-offers)
3. [Checking through TLS and the PROXY protocol](#checking-through-tls-and-the-proxy-protocol)
4. [Timing: fast enough, but tolerant](#timing-fast-enough-but-tolerant)
5. [A floor so a backend is never empty](#a-floor-so-a-backend-is-never-empty)
6. [Watch-only checks for PHP](#watch-only-checks-for-php)
7. [Agent checks: weight from the node's CPU](#agent-checks-weight-from-the-nodes-cpu)
8. [Maintenance mode](#maintenance-mode)
9. [Exponential Platform](#exponential-platform)

## What a check should prove

A check decides whether real visitors are sent to a node. It must:

- **fail when the site cannot serve** on that node: the site switched off there, PHP or Velocity dead, the database
  unreachable, the wrong site answering the name;
- **not fail when the node is merely busy**, or every node fails together under a load spike and the backend serves
  nothing at all;
- **be cheap**: no session, no cache entry per request, no full page render every two seconds per backend;
- **never be cached** by a cache in front of PHP (a cached `200` hides a dead node).

No single check does all of this. The production configuration combines a load-independent check that decides
traffic, a floor, and watch-only PHP checks that alert, as described below.

## The check targets Exponential offers

| Target | What a `200` proves | Notes |
|---|---|---|
| A TCP connect | something listens | a default virtual host answers for every name: not enough on its own |
| A static token file answered by the node's web server | the node and its front web server are up | load-independent; says nothing about PHP |
| A token file of the site (`/exp-cluster-health.txt` holding `exp-cluster-health <domain>`) | this site's document root is served for this name | a node where the site is switched off answers with another site's content and fails the `expect string` |
| `/api/content/v1/health/live` | PHP answers through the kernel | needs the content API and the feature set `health` |
| `/api/content/v1/health/ready` | PHP, the database, `var`, the cache and the storage answer; `503` when one fails | the best application check; same requirements |
| Velocity's `/Q/health` | the Velocity process answers `{"status":"ok"}` | does not render the site |
| A small public page | the whole stack renders | heaviest; must not start a session |

Switch the health routes on:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=health
```

Anonymous answers of `live` and `ready` may be cached for `[ContentApiSettings] AnonymousMaxAge` seconds by a cache at
the origin (Velocity's response cache, an nginx microcache); exclude the route from such caches, or lower that value,
if every probe must reach PHP. See [Health and status](../../headless/health-and-status.md).

## Checking through TLS and the PROXY protocol

The check should travel the same path as a visitor. With TLS passthrough and the PROXY protocol:

```haproxy
backend be_example_https
    mode tcp
    option httpchk
    http-check connect default
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com hdr User-Agent haproxy-check
    http-check expect status 200
    server node1 10.0.0.11:9444 send-proxy-v2 check check-send-proxy check-ssl check-sni www.example.com check-alpn http/1.1 verify none
```

- `check-send-proxy` sends a PROXY header with the check; without it a PROXY port refuses the check and the server is
  DOWN although it works.
- `check-ssl check-sni <name>` makes the node choose the site's certificate and virtual host; `check-alpn http/1.1`
  keeps the check on HTTP/1.1 even when the port offers HTTP/2.
- `hdr Host <name>` is required: without it the node's default virtual host answers.
- Give the check its own `User-Agent` so you can exclude it from statistics, view counters and the request shield.
- `http-check expect status 301` with `http-check expect hdr name location value -m str https://www.example.com/...`
  checks the HTTP backend's redirect: a node that answers for the name redirects to the site's own HTTPS URL.

## Timing: fast enough, but tolerant

```haproxy
backend be_example_https
    default-server inter 3s fastinter 1s downinter 3s fall 5 rise 2
    timeout check 10s
    option redispatch
    retries 3
```

- `inter` is the interval while UP, `fastinter` while a server is going up or down, `downinter` while DOWN.
- `fall 5` takes a server out after five failures in a row; `rise 2` puts it back after two successes.
- `timeout check` must be longer than the slowest normal answer of the check target under load. A check of a PHP route
  with `timeout check 2s` took both nodes out together during load spikes in production; `5s` to `10s` with `fall 3`
  to `fall 5` stopped that while a dead node (connection refused) still leaves at once.
- `option redispatch` with `retries 3` sends a request whose connection was refused to another server, so a node that
  just died costs a retry, not an error page.
- A hung node (accepts, never answers) leaves after about `fall` x (`inter` + `timeout check`); choose the values
  for how long a hung node may receive traffic.

## A floor so a backend is never empty

When every server of a backend fails its check at once, HAProxy answers `503` to everybody. A load spike can do that
to application checks on every node together. The production configuration therefore adds, per node, a `backup`
server that does not check the application but **tracks a plain TCP check** of the node's front web server in a
separate backend that carries no traffic:

```haproxy
backend be_node_floor
    # no traffic: a TCP connect (with the PROXY header) to each node's front web server
    default-server inter 3s fastinter 1s downinter 3s fall 3 rise 2
    timeout check 5s
    server node1 10.0.0.11:9081 check check-send-proxy
    server node2 10.0.0.12:9081 check check-send-proxy

backend be_example_https
    # ... checked servers as above ...
    server lastresort_node1 10.0.0.11:9444 send-proxy-v2 backup track be_node_floor/node1
    server lastresort_node2 10.0.0.12:9444 send-proxy-v2 backup track be_node_floor/node2
```

- Backups serve only when every regular server is DOWN, drained or at weight 0, so in normal operation they do
  nothing.
- A node that is really down (refuses connections) fails the floor too, so its last-resort line is not used.
- The decision is the same as without the floor in every case but one: "all application checks fail, the nodes are up"
  now serves pages (perhaps slowly) instead of `503`.

The production health check that decides traffic is itself load-independent: the node's front nginx answers a token
URL on a reserved host name without touching PHP (`location = /exp-lb-health.txt { return 200 "exp-lb-health\n"; }`
with `Cache-Control: no-store`), checked with `fall 5 rise 2`. Whether PHP answers is watched separately.

## Watch-only checks for PHP

A backend with no traffic can hold a stricter application check that only **reports**:

```haproxy
backend watch_example
    # no use_backend points here: this backend only checks and reports
    default-server inter 10s fastinter 5s downinter 10s fall 3 rise 2
    timeout check 10s
    option httpchk
    http-check send meth GET uri /api/content/v1/health/ready ver HTTP/1.1 hdr Host www.example.com
    http-check expect status 200
    server node1 10.0.0.11:9444 check check-send-proxy check-ssl check-sni www.example.com verify none
    server node2 10.0.0.12:9444 check check-send-proxy check-ssl check-sni www.example.com verify none
```

Alert when a watch server is DOWN while the same node's traffic server is UP: the node's web server answers but PHP
does not, which needs a person (or an automated restart of PHP-FPM or Velocity), not a silent failover. The stats
socket shows both (`show stat`, [Security, logging and monitoring](security-logging-and-monitoring.md#the-stats-socket)).

If you prefer PHP to decide traffic directly, use `/api/content/v1/health/ready` as the traffic check with tolerant
timing and the floor above; that is the simpler setup for a single site.

## Agent checks: weight from the node's CPU

`agent-check` lets a small program on the node tell HAProxy how much traffic it wants. HAProxy connects to the agent's
port every `agent-inter` and reads one line:

```haproxy
server node1 10.0.0.11:9444 send-proxy-v2 weight 100 agent-check agent-addr 10.0.0.11 agent-port 9777 agent-inter 15s
```

| Agent replies | HAProxy does |
|---|---|
| `up 60%` | keeps the server UP at 60 % of its configured weight |
| `drain` | no new connections; existing ones finish |
| `maint`, `down` | takes it out |
| `ready`, `up` | puts it back in service |

In production the agent replies only `up <pct>%`, where `<pct>` is the lower of the node's idle CPU share and a curve
of load per core, clamped to 10 to 100 and never 0. It never replies `drain` or `ready`: HAProxy applies `ready` like
an operator's command, which undid drains set on purpose for deploys. Taking a node out is left to the drain tooling
([Weights, draining and deploys](weights-draining-and-deploys.md)). A minimal agent:

```python
#!/usr/bin/env python3
# Reply "up <pct>%" from the idle CPU share over one second; listen on the private network only.
import socket, time
def idle():
    a = [int(x) for x in open('/proc/stat').readline().split()[1:]]
    time.sleep(1)
    b = [int(x) for x in open('/proc/stat').readline().split()[1:]]
    d = [y - x for x, y in zip(a, b)]
    return (d[3] + d[4]) / max(sum(d), 1)      # idle + iowait
s = socket.create_server(('10.0.0.11', 9777))
while True:
    c, _ = s.accept()
    pct = max(10, min(100, int(idle() * 100)))
    c.sendall(b'up %d%%\n' % pct)
    c.close()
```

This sketch samples per connection; a production agent samples in the background and answers at once, runs as an
unprivileged user, and is reachable only from the load balancer (firewall). An agent that does not answer leaves the
server as it was.

## Maintenance mode

Exponential's maintenance mode ([Maintenance mode](../maintenance-mode.md)) answers pages and the API with
`503 Service Unavailable`, `Retry-After` and `no-store`. A check on a page or on `/api/content/v1/health/ready` then
takes the node out by itself. A load-independent token check does not; drain the node first
([Weights, draining and deploys](weights-draining-and-deploys.md#maintenance-one-node-at-a-time)).

## Exponential Platform

Platform sites have no `/api/content/v1/health/*` routes. Use a site token file in `public/` (a static file served by
the web server, holding the site's name, checked with `expect string`) for routing, and a small anonymous page that
starts no session for the watch-only check. Velocity's `/Q/health` works the same for Platform sites served by
Velocity. Exclude the check's path from Varnish or Symfony's HTTP cache, or the check reads a cached answer.

## Related pages

- [Health checks and uptime (hosting)](../../help/hosting/operations/health-checks-and-uptime.md)
- [Health and status (content API)](../../headless/health-and-status.md)
- [Cloudflare: clusters and reliability](../cloudflare/clusters-and-reliability.md#health-checks)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
