---
title: Security, rate limits, logging and monitoring with HAProxy and Exponential
audience: admin, hosting
summary: What to do at HAProxy and what to leave to Exponential - connection and request rate limits with stick tables, crawler and abuse protection at the edge versus the request shield with site knowledge, timeouts against slow clients, closing the nodes to everybody but the load balancer, the stats socket and the stats page, logging that stays readable, Prometheus metrics, alerts when a backend serves nothing, and the counters that matter.
keywords: HAProxy, security, rate limiting, stick-table, track-sc0, sc_http_req_rate, conn_cur, http-request deny, tarpit, deny_status 429, crawler, bot, request shield, exp_request_shield, timeout http-request, slowloris, firewall, stats socket, show stat, show info, stats page, logging, option tcplog, option httplog, dontlog-normal, log format, Prometheus, prometheus-exporter, monitoring, alert, serves nothing
type: guide
---
# Security, logging and monitoring

[HAProxy guide](README.md) · Previous: [HTTP/2 and HTTP/3](http2-and-http3.md) · Next: [Example configurations](example-configurations.md)

## Contents

1. [Edge rules or the request shield](#edge-rules-or-the-request-shield)
2. [Rate limits with stick tables](#rate-limits-with-stick-tables)
3. [Crawlers and abusive clients](#crawlers-and-abusive-clients)
4. [Timeouts against slow clients](#timeouts-against-slow-clients)
5. [Close the nodes to everybody else](#close-the-nodes-to-everybody-else)
6. [Logging](#logging)
7. [The stats socket](#the-stats-socket)
8. [Monitoring and alerts](#monitoring-and-alerts)

## Edge rules or the request shield

| Rule | Where | Why |
|---|---|---|
| Too many connections or requests from one address | HAProxy | costs almost nothing there; nothing reaches PHP |
| Requests that are never valid (non-TLS on 443, unknown host names, absurd methods) | HAProxy | no site needs them |
| Expensive URLs of the site (search, language switching, feeds with parameters, sign-in) | the request shield, or HAProxy in HTTP mode | the shield knows siteaccesses, users and the site's own paths |
| Signed-in users, roles, API keys | Exponential | only the application knows who is signed in |

The request shield (`exp_request_shield`) runs inside Exponential on the **restored** visitor address, so it needs
the address chain from [PROXY protocol and the visitor's address](proxy-protocol-and-client-addresses.md) to work. In
TCP mode HAProxy cannot see paths or headers; per-path rules then belong on the node (the shield, or nginx limits) and
HAProxy limits connections only. See [The request shield](../request-shield.md).

## Rate limits with stick tables

Connection limits work in TCP and HTTP mode:

```haproxy
frontend fe_https
    mode tcp
    stick-table type ipv6 size 200k expire 60s store conn_cur,conn_rate(10s)
    tcp-request connection track-sc0 src
    tcp-request connection reject if { sc0_conn_cur gt 100 }
    tcp-request connection reject if { sc0_conn_rate gt 200 }
```

Request rate limits need HTTP mode:

```haproxy
frontend fe_https
    mode http
    stick-table type ipv6 size 200k expire 120s store http_req_rate(10s)
    http-request track-sc0 src
    http-request deny deny_status 429 if { sc0_http_req_rate gt 300 }
    # a stricter limit for the search, sign-in and language switching paths
    acl expensive path_beg /content/search /user/login /switchlanguage
    http-request deny deny_status 429 if expensive { sc0_http_req_rate gt 60 }
```

- `type ipv6` stores IPv4 addresses too (as mapped addresses), so one table covers both.
- Behind Cloudflare, `src` is an edge address: track the visitor instead
  (`http-request track-sc0 req.hdr(CF-Connecting-IP) if from_cf`), or limit on the nodes where the visitor is restored.
- Several visitors share one address (offices, mobile carriers): choose limits from your logs, and start by logging
  what would be denied (`http-request set-var(txn.over) bool(true) if ...` and a log format that shows it).
- Health checks, monitors and your own purge senders must be exempt (`acl monitors src -f /etc/haproxy/monitors.txt`).

## Crawlers and abusive clients

- Deny by address list (`acl blocked src -f /etc/haproxy/blocked.lst`, `tcp-request connection reject if blocked`),
  kept short and expiring.
- `http-request tarpit` holds a denied request open for `timeout tarpit` before answering, which slows scripted
  clients.
- Crawlers that respect `robots.txt` and crawl-delay are better handled in the site; aggressive ones that do not are
  better handled at the edge.
- A short front cache for anonymous pages (an nginx microcache on the nodes, Varnish, or Cloudflare) takes the load of
  crawl storms off PHP without blocking anybody. In production, crawlers are served from a three-minute nginx cache
  first; requests with a session or sign-in cookie, the administration and the API are never cached.

## Timeouts against slow clients

```haproxy
defaults
    timeout connect 5s
    timeout client 120s
    timeout server 120s
    timeout http-request 10s       # HTTP mode: the whole request head must arrive within 10 s
    timeout http-keep-alive 10s
    timeout queue 30s
    timeout tunnel 1h              # WebSockets and other upgraded connections
```

`timeout server` must be longer than the slowest legitimate request of the site (an export, an import, a large upload);
otherwise HAProxy answers `504` while PHP is still working. In production `120s` covers the sites; a backend with
longer jobs sets its own value.

## Close the nodes to everybody else

- The node ports HAProxy uses accept connections only from the load balancer (firewall), and the web server believes the
  PROXY header or forwarded headers only from it.
- Any other public access to the nodes (a direct name, the node's own address) answers nothing useful, or the same site
  with the same rules. A node reachable around the load balancer bypasses every rule on this page.
- The stats socket is a local file (`mode 600`); a stats page listens on `127.0.0.1` only, or behind authentication.

## Logging

```haproxy
global
    log stdout format short daemon      # to the journal under systemd
defaults
    log global
    option dontlognull
    option dontlog-normal               # log only errors and abnormal sessions
```

- `option tcplog` (TCP mode) and `option httplog` (HTTP mode) choose the format. `dontlog-normal` keeps only errors,
  timeouts, retries and redispatches: production went from about 900 lines a minute to the lines worth reading.
  Switch it off for a while when you need every request.
- In TCP mode the log shows the connection's backend, server, times and bytes, not URLs; the nodes' access logs have
  the requests (with the visitor's address once the PROXY protocol is in place).
- Health check state changes ("Server be_x/node1 is DOWN, reason: Layer7 timeout") go to the log too; they are the
  first place to look after an incident. Note the time zone of the log.

## The stats socket

```haproxy
global
    stats socket /var/lib/haproxy/stats mode 600 level admin
listen stats_local
    mode http
    bind 127.0.0.1:8404
    stats enable
    stats uri /stats
    stats refresh 10s
```

```bash
S=/var/lib/haproxy/stats
echo "show info" | socat stdio $S | grep -E 'Uptime|CurrConns|MaxConn'
echo "show stat" | socat stdio $S | cut -d, -f1,2,5,18,19   # backend, server, current sessions, status, weight
echo "show servers state" | socat stdio $S
echo "show stat" | socat stdio $S | awk -F, '$2!="FRONTEND" && $2!="BACKEND" && $18!~/^(UP|OPEN|no check)/ {print $1"/"$2" "$18}'
```

The last line lists every server that is not UP. The stats page (`ssh -L 8404:127.0.0.1:8404 <load balancer>`, then
`http://127.0.0.1:8404/stats`) shows the same in a table.

## Monitoring and alerts

- **Prometheus:** a build with `USE_PROMEX` (`haproxy -vv`) exports metrics with
  `http-request use-service prometheus-exporter if { path /metrics }` in a local HTTP front.
- **Alerts that matter:**
  - a backend with **no** usable server (every server DOWN, DRAIN or MAINT): the site is down;
  - a backend running on its **last-resort** servers: the checks fail everywhere, look at load and PHP;
  - a watch-only server DOWN while the traffic server of the same node is UP: PHP fails on that node;
  - an agent that does not answer, or a drain that is still set an hour after its deploy;
  - `5xx` rates and `retries`/`redispatches` per backend rising.
- **From outside:** check the important pages of every site through the public address, from more than one place, and
  stop risky operations (database switchovers, disk work, mass restarts) when one of those pages fails. In production a
  list of key sites is checked before and after every such step.
- Exponential's side: [Health checks and uptime (hosting)](../../help/hosting/operations/health-checks-and-uptime.md),
  [Monitoring overview (hosting)](../../help/hosting/operations/monitoring-overview.md).

## Related pages

- [The request shield](../request-shield.md)
- [Request shield and request rules (hosting)](../../help/hosting/security/request-shield-and-request-rules.md)
- [Hardening (hosting)](../../help/hosting/security/hardening-for-hosts.md)
- [Request logs (hosting)](../../help/hosting/operations/request-logs.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
