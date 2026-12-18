---
title: Troubleshooting HAProxy in front of Exponential, and a go-live checklist
audience: admin, hosting, developer
summary: The problems seen with Exponential behind HAProxy and how to find and fix them - 503 when every server is down, 504 gateway timeouts, the wrong client address, redirect loops on https, mixed content and http:// links, PROXY protocol mismatches, another site answering a name, signed-out users, stale pages on one node, HTTP/3 Alt-Svc and certificate problems, drains that stayed on - plus the checklist before go-live.
keywords: HAProxy, troubleshooting, 503, no server available, 504, gateway timeout, timeout server, wrong client IP, REMOTE_ADDR, X-Forwarded-For, TrustedProxies, redirect loop, ERR_TOO_MANY_REDIRECTS, X-Forwarded-Proto, mixed content, http links, PROXY protocol mismatch, broken header, SSL_ERROR, wrong site, default_backend, signed out, sessions, stale cache, Alt-Svc, HTTP/3, QUIC, certificate, drain, checklist, go-live
type: guide
---
# Troubleshooting and checklist

[HAProxy guide](README.md) · Previous: [Example configurations](example-configurations.md)

## Contents

1. [Where to look first](#where-to-look-first)
2. [503 Service Unavailable from HAProxy](#503-service-unavailable-from-haproxy)
3. [504 Gateway Timeout](#504-gateway-timeout)
4. [The wrong client address](#the-wrong-client-address)
5. [Redirect loops on https](#redirect-loops-on-https)
6. [Mixed content and http links](#mixed-content-and-http-links)
7. [PROXY protocol mismatch](#proxy-protocol-mismatch)
8. [Another site answers the name](#another-site-answers-the-name)
9. [Users are signed out, or see stale pages](#users-are-signed-out-or-see-stale-pages)
10. [HTTP/3, Alt-Svc and certificate problems](#http3-alt-svc-and-certificate-problems)
11. [A node that never gets traffic again](#a-node-that-never-gets-traffic-again)
12. [Checklist before go-live](#checklist-before-go-live)

## Where to look first

```bash
echo "show stat" | socat stdio /var/lib/haproxy/stats | cut -d, -f1,2,18,19 | grep -v -E ',(UP|OPEN|no check),'
journalctl -u haproxy --since "-1h" | grep -E 'is DOWN|is UP|backup|no server available'
curl -s -o /dev/null -w '%{http_code} %{time_total}\n' --resolve www.example.com:443:203.0.113.10 https://www.example.com/
curl -s -o /dev/null -w '%{http_code} %{time_total}\n' --resolve www.example.com:443:10.0.0.11 https://www.example.com/   # a node directly, where allowed
```

Compare the answer through the load balancer with the answer of each node. The state change lines in HAProxy's log
give the reason (`Layer4 connection problem`, `Layer6 invalid response`, `Layer7 timeout`, `Layer7 wrong status`).

## 503 Service Unavailable from HAProxy

HAProxy answers `503` itself ("No server is available to handle this request") when no server of the backend can take
the request.

- **Every server DOWN at once, nodes fine:** the checks are too strict for the load (`timeout check` shorter than the
  check target's answer under load, `fall` too low). Loosen the timing and add a floor with last-resort servers
  ([Health checks](health-checks.md#timing-fast-enough-but-tolerant)).
- **Every server drained:** two drains overlapped, or one node was drained while the other failed its check. Set one
  back to `ready` and adopt the last-server rule ([Weights, draining and deploys](weights-draining-and-deploys.md#the-last-server-rule)).
- **The check expects something the site no longer returns:** a changed token file, a redirect target, a status. Run
  the check by hand with the same Host, SNI and PROXY settings.
- **`maxconn` reached:** `show info` (`CurrConns` against `MaxConn`) and per-server `maxconn`/queue (`qcur`).

A `503` with `Retry-After` from the **site** (not HAProxy) is maintenance mode on that node; a `503` from the
`health/ready` route names a failing part.

## 504 Gateway Timeout

HAProxy waited `timeout server` without an answer.

- A long request (export, import, a big upload, a slow search): raise `timeout server` for that backend, or move the
  job to the console and a cron part.
- Every request slow on one node: PHP workers all busy (PHP-FPM `pm.max_children`, Velocity workers). The node's
  status page or Velocity's figures show queued requests; add workers or lower that node's weight.
- Requests that wait for the shared file store: a hanging NFS mount blocks PHP. Check the mount on the node.
- With TLS termination, an upstream nginx or Velocity timeout shorter than HAProxy's answers `502`/`504` from the node:
  look at the node's own error log for the same time.

## The wrong client address

Symptoms: every visitor has the load balancer's address (or Cloudflare's) in logs, the request shield and the audit log;
sign-in lockouts hit everybody at once.

| Check | Fix |
|---|---|
| Does the node's web server see the visitor? (its access log) | PROXY protocol on both sides with `set_real_ip_from` the load balancer, or `RemoteIPProxyProtocol On` |
| Does PHP see the visitor? (`REMOTE_ADDR` in the debug bar's address test) | the web server passes the restored address (`fastcgi_param REMOTE_ADDR $remote_addr`, or `X-Forwarded-For` to a trusted Velocity) |
| HTTP mode: is the load balancer in `TrustedProxies[]` and `ClientIpByCustomHTTPHeader=X-Forwarded-For` set? | add them ([The kernel's trusted proxies](proxy-protocol-and-client-addresses.md#the-kernels-trusted-proxies)) |
| Velocity: is the peer in `velocity.ini [ServerSettings] TrustedProxies[]`? | add it, restart the engine |
| Behind Cloudflare: is `CF-Connecting-IP` used only from Cloudflare's ranges, and are the ranges current? | [Behind Cloudflare](proxy-protocol-and-client-addresses.md#behind-cloudflare) |

## Redirect loops on https

The browser shows "too many redirects": HTTPS reaches HAProxy, HAProxy sends HTTP to the node, and the site, not
believing `https`, redirects to `https://` again.

- HAProxy sets `X-Forwarded-Proto: https` in the HTTPS front (`http-request set-header`, not passed from the visitor).
- The peer PHP sees is trusted: HAProxy's address in `TrustedProxies[]`, or the local nginx/Apache that forwards it
  (loopback, trusted by default) passes `X-Forwarded-Proto` on.
- Velocity 0.0.4.44 or later believes `X-Forwarded-Proto` only from its trusted peers: list HAProxy there.
- A redirect to HTTPS both in HAProxy and in a rule that tests `$scheme`/`HTTPS` on the node: keep one.
- Exponential Platform: HAProxy's address in `TRUSTED_PROXIES`; on releases that do not read it, add the
  `framework.trusted_proxies` setting ([Exponential Platform](proxy-protocol-and-client-addresses.md#exponential-platform)).

## Mixed content and http links

Pages load over HTTPS but contain `http://` links, images or form targets, or the session cookie lacks `Secure`. Same
cause as the redirect loop, without the loop: the kernel does not believe the request is HTTPS. Fix the trust chain
above, then clear the caches that stored the pages (view cache, HTTP cache, Velocity's response cache, any front
cache). A hard-coded `http://` in a template or in `SiteURL` is a separate fix.

## PROXY protocol mismatch

| Symptom | Cause |
|---|---|
| nginx logs `broken header` and closes connections; HAProxy checks show `Layer4`/`Layer6` errors | HAProxy does not send PROXY (`send-proxy-v2` missing on the server line, or `check-send-proxy` missing on the check) to a port that expects it |
| Visitors get TLS errors (`SSL_ERROR_RX_RECORD_TOO_LONG`, `wrong version number`) or a `400 Bad Request` | HAProxy sends PROXY to a port that does not expect it: the node reads the PROXY line as TLS or HTTP |
| Direct requests to a node fail on a port that works through HAProxy | expected: that port requires the PROXY header; use another port for local tests |
| Requests through Velocity's own port fail after `send-proxy-v2` was added | Velocity's listener does not accept the PROXY protocol; put nginx in front, or use HTTP mode with `X-Forwarded-For` |

Change both sides in one step (the node's `listen ... proxy_protocol` and HAProxy's `send-proxy-v2` with
`check-send-proxy`), or use a new port for the PROXY variant and switch HAProxy over to it.

## Another site answers the name

- The name is missing from the front's `use_backend` rules and fell to `default_backend`, or a suffix rule
  (`-m end .example.com`) came before the exact rule of another site.
- On the node, the name is missing from the site's `server_name` (or the host name alias list of the control panel),
  so the node's default virtual host answered. A check with `expect string "<site token>"` catches this; a check that
  accepts any `200` does not.
- With HTTP/3, the QUIC front's rules were not regenerated after the TCP front changed.

## Users are signed out, or see stale pages

- **Signed out when moving between nodes:** sessions are not shared. `Handler=ezpSessionHandlerDB` or a shared
  Redis/Valkey session store ([Sessions](sessions-files-and-caches.md#sessions)); check that the Valkey/Redis server
  does not evict session keys.
- **Signed out after a drain:** sticky sessions with sessions in files: share the sessions instead.
- **A page is current on one node and stale on another:** a cache that is local to each node was not cleared or purged
  there (HTTP cache without `SharedStateDir`, Velocity's response cache, an nginx microcache, Symfony's local HTTP
  cache on Platform). See [Caches on each node](sessions-files-and-caches.md#caches-on-each-node).
- **An uploaded image is missing on one node:** stored files are not on the DFS cluster, or the share is not mounted on
  that node.

## HTTP/3, Alt-Svc and certificate problems

- **Browsers never use HTTP/3:** no `Alt-Svc` header on the TCP answers (with passthrough the nodes must send it; in
  nginx, every block that sets its own headers must repeat `add_header Alt-Svc`), UDP 443 closed in a firewall, or the
  HAProxy build has no QUIC (`haproxy -vv`).
- **Slow first requests or failed handshakes for some names:** `Alt-Svc` advertised for a name whose certificate the QUIC
  front does not hold, or holds in an expired version. Advertise only the names whose current certificate is on the
  load balancer, and update both from the same renewal.
- **HTTP/3 serves while the TCP path is drained, or the other way round:** the HTTP/3 servers do not `track` their TCP
  twins.
- **Names behind Cloudflare:** HTTP/3 for their visitors is Cloudflare's; HAProxy's QUIC front never sees them.
- **TLS sessions do not resume across nodes:** the nodes use different session ticket keys
  ([Session resumption](http2-and-http3.md#session-resumption-across-nodes)).

## A node that never gets traffic again

- Still drained or in maintenance from an interrupted deploy: `show servers state` shows its admin state; set it
  `ready` (after checking it). Look for drains left behind after every interrupted operation.
- Disabled agent: `disable agent` persists through reloads with a server state file; `enable agent <backend>/<server>`.
- Runtime weight 0 from a tool that changes weights: the tool's own state or log, then `set weight`.
- A `track` to a server that is DOWN in another backend: the tracked server decides.

## Checklist before go-live

1. Every name of every site routes to the right backend over TCP 443, port 80 and (if used) UDP 443; an unknown name
   gets nothing useful.
2. Each node answers each name on its own, with a valid certificate (same on every node, enough days left).
3. The visitor's address reaches the web server, PHP, the request shield and the logs; a forged `X-Forwarded-For`
   or `X-Forwarded-Proto` sent around the load balancer changes nothing; the node ports accept only the load balancer.
4. `https` is believed: no `http://` links, no redirect loop, `Secure` session cookie.
5. Health checks: switching the site off on one node takes that node out; a load spike does not take all nodes out;
   last-resort servers exist; watch-only PHP checks alert.
6. Sessions shared (or sticky with the consequences accepted); stored files on the DFS cluster; cache clears and
   purges reach every node and every cache in front.
7. Drain, deploy and `ready` one node at a time without a failed request; a reload keeps drains (server state file).
8. Rate limits and timeouts set and tested; monitors and purge senders exempt.
9. Alerts for "a backend serves nothing", "runs on last resort", "PHP fails on a node", drains left on.
10. HTTP/2 to visitors; HTTP/3 only for names whose certificate the QUIC front holds; `Alt-Svc` checked.
11. A dated copy of the working `haproxy.cfg`, and the procedure to restore it.
12. Exponential Platform: `TRUSTED_PROXIES`, the session handler, the HTTP cache (Varnish for several nodes) and
    the DFS settings checked on every node.

## Related pages

- [Installing: troubleshooting](../../install/12-troubleshooting.md)
- [Varnish troubleshooting](../varnish/troubleshooting.md)
- [Cloudflare operations and checklist](../cloudflare/operations-and-checklist.md)
- [New customer site go-live (hosting checklist)](../../help/hosting/checklists/new-customer-site-go-live.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
