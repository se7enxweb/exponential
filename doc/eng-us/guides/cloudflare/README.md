---
title: Cloudflare with Exponential
audience: admin, hosting, developer
summary: The complete guide to running an Exponential 6.x site behind Cloudflare - what Cloudflare can do for it, which page to read for which goal, and how the pieces fit - DNS and TLS, edge caching without Varnish, purging with exp_proxy_purge, security rules, R2 and media, headless front ends at the edge, load balancing and operations.
keywords: Cloudflare, CDN, edge, proxy, DNS, SSL/TLS, Full (strict), cache rules, purge, exp_proxy_purge, WAF, rate limiting, Turnstile, Zero Trust, Access, Tunnel, R2, Images, Stream, Workers, Pages, Load Balancing, Logpush, API token, guide index
type: guide
---
# Cloudflare with Exponential

This guide is for administrators, hosting companies and developers who put an Exponential 6.x site behind
**Cloudflare**, or who want to use more of Cloudflare than its cache. Each page starts from what Exponential already
has (settings, extensions, console commands) and shows which Cloudflare feature fits it, where the two meet, and what to
check.

[Guides](../README.md) · Related: [Cloudflare in front of Varnish](../varnish/cloudflare-in-front-of-varnish.md) ·
[CDN (hosting)](../../help/hosting/performance/cdn.md) · [Forwarded headers and trusted proxies](../../bc/6.0/trusted-proxies.md)

```
visitor --> Cloudflare (DNS, TLS, WAF, cache, Workers) --> origin: Apache / nginx / Velocity --> Exponential
```

## In short

- **The minimum:** DNS proxied through Cloudflare, SSL/TLS mode **Full (strict)**, Cloudflare's address ranges in
  `site.ini [HTTPHeaderSettings] TrustedProxies[]` (or in the web server's real-IP module), and the origin closed to
  everybody else. [DNS, proxying and SSL/TLS](dns-proxying-and-tls.md).
- **Pages at the edge:** Cloudflare caches HTML only when a Cache Rule says so. The rule must bypass every request that
  carries a session cookie or the `is_logged_in` cookie. [Caching pages at the edge](edge-caching-without-varnish.md).
- **Purging:** the extension `exp_proxy_purge`, which ships with every installation, has a Cloudflare driver
  (`Type=cloudflare`): URLs on every plan, cache tags, prefixes or the whole zone where the plan allows.
  [Purging Cloudflare on publish](purging.md).
- **Security:** WAF and rate limiting rules for the login, the administration, the API, search and language switching;
  Access or Tunnel in front of the administration. [Security](security.md).
- **What is not built in:** Exponential has no Cloudflare Turnstile datatype, no Cloudflare Images or Stream
  integration and no Workers code of its own. The pages say where a template, a Worker or your own code fills that place.

## Which page for which goal

| Your goal | Read | Time |
|---|---|---|
| Put the site behind Cloudflare safely, with the visitor's real address and HTTPS end to end | [DNS, proxying and SSL/TLS](dns-proxying-and-tls.md) | 20 minutes |
| Serve anonymous pages, static files and images from the edge, without Varnish | [Caching pages at the edge](edge-caching-without-varnish.md) | 20 minutes |
| See a change at the edge as soon as an editor publishes | [Purging Cloudflare on publish](purging.md) | 15 minutes |
| Keep bots, brute force and crawl storms away from PHP; protect the administration | [Security](security.md) | 30 minutes |
| Store files in R2, resize images, serve video | [Storage and media](storage-and-media.md) | 20 minutes |
| Run a headless front end or an app against the content API through Cloudflare | [Headless and edge](headless-and-edge.md) | 20 minutes |
| Spread traffic over several Exponential nodes and survive one failing; outgoing mail DNS | [Clusters and reliability](clusters-and-reliability.md) | 20 minutes |
| API tokens, logs, analytics and the checklist before go-live | [Operations and checklist](operations-and-checklist.md) | 15 minutes |
| Cloudflare **and** Varnish, two caches in a row | [Cloudflare in front of Varnish](../varnish/cloudflare-in-front-of-varnish.md) | 10 minutes |

## What Cloudflare can do for an Exponential site

| Cloudflare feature | What it does for Exponential | Exponential's side |
|---|---|---|
| DNS and the proxy | hides the origin's address, ends TLS at the edge, HTTP/2 and HTTP/3 to visitors | `TrustedProxies[]`, `ClientIpByCustomHTTPHeader` |
| Cache (Cache Rules, Tiered Cache, Cache Reserve) | answers anonymous visitors and static files without the origin | the kernel's `Cache-Control`, `ETag`, `Vary`; `httpcache.ini` |
| Purge API | drops changed pages at the edge | `exp_proxy_purge` with `Type=cloudflare` |
| WAF, rate limiting, bot management | stops attacks and crawl storms before they reach PHP | the request shield (`exp_request_shield`) works behind it with the visitor's address |
| Access, Tunnel, mTLS | the administration and the API only for the right people and clients; no open ports | the admin siteaccess, OAuth and API keys stay in charge of permissions |
| R2 | object storage for stored files | the S3 DFS backend (`expDFSFileHandlerS3Backend`) |
| Workers, Pages, KV | front ends and logic at the edge | the content API, GraphQL, CORS settings, static publishing to a git repository |
| Load Balancing | health-checked traffic over several nodes | the health routes of the content API, cluster commands |
| Logs, analytics | who asked for what, what the edge answered | `X-Exp-Cache`, the kernel's purge tags, the shield's log |

## Plans and limits

Some features depend on the Cloudflare plan of the zone (purging by tag or prefix, some bot and rate limiting
options, Load Balancing, Argo, Logpush, Cache Reserve). Cloudflare changes plans and limits often, so this guide does
not repeat them: check the zone's plan in the dashboard and Cloudflare's own documentation before relying on one.
Every setting on the Exponential side works the same on every plan.

## Conventions on these pages

- `www.example.com` is the site, `admin.example.com` an administration host, `203.0.113.10` the origin.
- Settings go into `settings/override/<file>.ini.append.php` unless a page says otherwise; after a change run
  `./console exp:velocity deploy` (or clear the INI cache and reload PHP-FPM).
- Cloudflare's dashboard names are written as Cloudflare shows them ("Cache Rules", "Full (strict)").
- No token, zone id or account id belongs in a settings file or a repository: tokens live in files of mode `0600`
  or in the kernel's secret store.

## Related pages

- [HAProxy in front of Exponential](../haproxy/README.md)
- [Varnish in front of Exponential](../varnish/README.md)
- [LiteSpeed Cache in front of Exponential](../litespeed/README.md)
- [Running serverless](../serverless/README.md)
- [HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)
- [The role-aware HTTP cache](../../bc/6.0/httpcache.md)
- [The request shield](../request-shield.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
