---
title: Operating Exponential behind Cloudflare - API tokens, logs, analytics and a checklist
audience: admin, hosting
summary: Day-to-day operation of an Exponential site behind Cloudflare - least-privilege API tokens for purging, Workers and DNS and where to keep them, reading what the edge did (cf-cache-status, cf-ray, X-Exp-Cache, analytics, Logpush to a bucket or a log service), finding a request in both logs, changes that need care (Cloudflare's address ranges, rules, deploys), timeouts, and a go-live checklist.
keywords: Cloudflare, API token, least privilege, Cache Purge, Zone Read, DNS Edit, Workers Scripts, R2 token, TokenFile, secret store, Worker secrets, analytics, Web Analytics, Logpush, logs, cf-ray, CF-Ray, cf-cache-status, X-Exp-Cache, exp_proxy_purge.log, request shield log, 524, 520, 521, 522, IP ranges, checklist, go-live
type: guide
---
# Operations and checklist

[Cloudflare guide](README.md) · Previous: [Clusters and reliability](clusters-and-reliability.md)

## Contents

1. [API tokens](#api-tokens)
2. [What the edge did: headers](#what-the-edge-did-headers)
3. [Analytics and logs](#analytics-and-logs)
4. [Errors from Cloudflare](#errors-from-cloudflare)
5. [Changes that need care](#changes-that-need-care)
6. [Checklist](#checklist)

## API tokens

One token per job, each with the least it needs, scoped to the zone (or bucket) it works on:

| Job | Permissions | Kept in |
|---|---|---|
| Purging on publish (`exp_proxy_purge`) | Zone > Cache Purge > Purge | a `0600` file named by `TokenFile` |
| Purging from a Worker or webhook receiver | Zone > Cache Purge > Purge | a Worker secret (`wrangler secret put`) |
| Deploying Workers and Pages from CI | Account > Workers Scripts > Edit, Account > Cloudflare Pages > Edit | the CI's secret store |
| R2 for the S3 DFS backend | an R2 token with Object Read & Write on one bucket | environment variables read by the kernel's secret store |
| Reading analytics or DNS for monitoring | Zone > Analytics > Read, Zone > DNS > Read | the monitoring system |
| Changing DNS records | Zone > DNS > Edit | a person's account, not a server |

- Never use the Global API Key. Never put a token in an INI file, a template, a repository, a front end's code, a
  ticket or a chat.
- Restrict tokens to the source addresses that use them where you can (client IP filtering), and give them an expiry
  you renew on purpose.
- `./console ext:exp_proxy_purge:test` shows whether the purge token works; the log `var/log/exp_proxy_purge.log`
  never contains it.

## What the edge did: headers

| Header | From | Tells you |
|---|---|---|
| `cf-cache-status` | Cloudflare | `HIT`, `MISS`, `EXPIRED`, `REVALIDATED`, `STALE`, `UPDATING`, `BYPASS`, `DYNAMIC` (not eligible) |
| `age` | Cloudflare | seconds the copy has been at the edge |
| `cf-ray` | Cloudflare | the request's id, also in Cloudflare's logs and on its error pages |
| `X-Exp-Cache` | the kernel's HTTP cache | `HIT`, `STALE`, `MISS (reason)`, `BYPASS (reason)` at the origin |
| `cache-control`, `etag`, `vary` | the kernel | what the origin allowed ([Caching pages at the edge](edge-caching-without-varnish.md)) |

```bash
curl -sI https://www.example.com/news | grep -i -E '^(cf-cache-status|age|cf-ray|x-exp-cache|cache-control|etag)'
```

`DYNAMIC` on an anonymous page means no Cache Rule made it eligible; `BYPASS` means a rule or a `private` answer kept
it out; `MISS` again and again on the same page means the cache key changes (a query string, a cookie in the key).

## Analytics and logs

- **Cache and security analytics** in the dashboard show the hit ratio, the top uncached paths and what the WAF and
  the rate limiting rules matched. The top uncached paths are where an extra Cache Rule or a rate limit helps most.
- **Web Analytics** (a script in the page layout, or automatic for proxied sites) counts visits without cookies.
  Exponential has its own view counter and statistics ([View count statistics](../view-count-statistics.md)); the two
  count differently, as cached pages never reach the kernel.
- **Logpush** (on plans that have it) sends the edge's request logs to a bucket (R2, S3) or a log service. Fields worth
  keeping: `RayID`, `ClientIP`, `ClientRequestHost`, `ClientRequestPath`, `EdgeResponseStatus`, `CacheCacheStatus`,
  `OriginResponseStatus`, `OriginResponseDurationMs`, `SecurityAction`.
- **Finding one request in both logs:** log `CF-Ray` at the origin too (Apache `%{CF-Ray}i`, nginx `$http_cf_ray`), so
  an error a visitor reports with a Ray ID leads to the web server's line, and from there to the kernel's error log and
  its reference ([Finding an error by its reference](../finding-an-error-by-its-reference.md)).
- Logs hold visitors' addresses: keep them only as long as your privacy policy says.

## Errors from Cloudflare

| Code | Meaning | Look at |
|---|---|---|
| `520` | the origin answered something Cloudflare could not use (empty, too many headers) | the web server's error log; very large `Set-Cookie` or tag headers |
| `521` | the origin refused the connection | the web server or Velocity is down, or the firewall blocks Cloudflare's ranges |
| `522` / `523` | no connection to the origin | routing, firewall, a Tunnel that is down |
| `524` | the origin did not start answering in time | long requests: imports, exports, huge listings; run them from the console or as jobs |
| `525` / `526` | TLS to the origin failed / the origin's certificate is not valid | the origin certificate (Full (strict)) |

The `Cache-Tag` header has a size limit at Cloudflare; a page that lists very many objects carries many tags. If such
pages are refused or lose their tags, keep them out of tag purging with a short edge lifetime.

## Changes that need care

- **Cloudflare's address ranges** change from time to time. They are in `TrustedProxies[]` (or the web server's
  real-IP module), the request shield's `trust` lines and the origin's firewall: update all of them together.
- **Rules before deploys:** a new extension path that personalizes pages needs to be in the Cache Rule's bypass list
  before the extension is deployed.
- **Purge after deploys:** a design change (templates, stylesheets) changes pages without a publish. Purge the zone
  (or the site's prefix) after such a deploy, after the origin's caches are cleared
  (`./console exp:velocity deploy`, then `./console ext:exp_proxy_purge:purge --all`).
- **Development mode** at Cloudflare bypasses the cache for a few hours; switch it on while you test a design change,
  not as a fix.
- Keep a short record of the zone's rules in your operations documentation, with the reason for each. Cloudflare's
  dashboard does not tell the next person why a rule is there.

## Checklist

**DNS and TLS**

- [ ] The site's names proxied; mail and non-HTTP names DNS only; no record reveals the origin's address
- [ ] SSL/TLS mode Full (strict); the origin's certificate valid (Origin CA or public)
- [ ] HSTS set in one place, with a lifetime you mean
- [ ] The origin reachable only from Cloudflare (firewall, Tunnel or Authenticated Origin Pulls)
- [ ] `TrustedProxies[]` / real-IP module and the request shield see the visitor's address

**Caching and purging**

- [ ] The kernel sends public headers to anonymous visitors only (HTTP cache or `OnlyForAnonymous`)
- [ ] The Cache Rule bypasses `is_logged_in`, the session cookie, `/user/`, `/shop/`, `/content/edit`, `/content/action`, `/api/` and your own personal paths
- [ ] Signed in in a browser: every page shows your user menu
- [ ] `exp_proxy_purge` with `Type=cloudflare` enabled; `ext:exp_proxy_purge:test` passes; a publish turns `HIT` into `MISS`
- [ ] The cron part `exp_proxy_purge` runs

**Security**

- [ ] WAF managed rules on, with a skip for the administration's rich text
- [ ] Rate limits on sign-in, registration, password reset, search and language switching
- [ ] Bot settings checked against apps, monitors, payment callbacks and webhooks
- [ ] The administration behind Access, or at least limited by network; two-factor login in Exponential

**Operations**

- [ ] One least-privilege token per job, none in a repository
- [ ] Monitors on `/api/content/v1/health/ready` (or a page) per node
- [ ] `CF-Ray` logged at the origin
- [ ] SPF, DKIM and DMARC for the domain the site sends from

## Related pages

- [Purging Cloudflare on publish](purging.md)
- [Security](security.md)
- [Security and audit](../security-and-audit.md)
- [Operating a site](../operating-a-site.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
