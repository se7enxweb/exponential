---
title: Exponential Velocity and Varnish
audience: admin, hosting
summary: Varnish in front of Exponential Velocity - whether you need it at all, the backend address, which response cache to keep (Velocity's own or Varnish), the kernel's HTTP cache served by Velocity's parent, trusting Varnish in Q.webserver.proxy.trusted, deploys, and the headers each layer adds.
keywords: Velocity, Exponential Velocity, Varnish, response cache, Q.web.cache, defaultTtl, X-Cache, exp:velocity cache clear, exp:velocity deploy, Q.webserver.proxy.trusted, appCache, role-aware HTTP cache, early exit, StaticMaxAge, backend, port, HTTP/2
type: guide
---
# Velocity and Varnish

[Varnish guide](README.md) · Previous: [Several servers and clusters](several-servers-and-clusters.md) · Next: [nginx microcache](nginx-microcache-alternative.md)

Exponential Velocity is the persistent worker server of Exponential. It already has a response cache for anonymous
pages, serves the kernel's role-aware HTTP cache from its parent process, and speaks HTTPS and HTTP/2 itself.

## Contents

1. [Do you need Varnish with Velocity?](#do-you-need-varnish-with-velocity)
2. [Velocity as Varnish's backend](#velocity-as-varnishs-backend)
3. [Which response cache to keep](#which-response-cache-to-keep)
4. [Deploys](#deploys)

## Do you need Varnish with Velocity?

| Situation | Varnish? |
|---|---|
| One server, Velocity answers anonymous pages from its response cache in well under a millisecond | not needed |
| Several Velocity servers behind one address, and one shared cache of public pages wanted | yes |
| A backend outage must be hidden for minutes (grace) | yes |
| Purges by tag for anonymous pages within a second of a publish | yes, or the kernel's HTTP cache alone, which purges itself |

## Velocity as Varnish's backend

Let Velocity listen for plain HTTP on loopback and point the backend at it:

```vcl
backend exponential { .host = "127.0.0.1"; .port = "8080"; ... }
```

TLS moves to the terminator in front of Varnish ([TLS termination](tls-termination-and-forwarded-headers.md)). Velocity
trusts forwarded headers only from `Q.webserver.proxy.trusted` (loopback by default); Varnish on another machine goes
in that list, for example in `/etc/vc/conf-available/reverse-proxy.conf`, enabled with
`exp:velocity conf enable reverse-proxy`. Under Velocity the engine hands the visitor's address to PHP as
`REMOTE_ADDR`; `ClientIpByCustomHTTPHeader` is for PHP-FPM only.

## Which response cache to keep

Three caches can hold the same anonymous page: Varnish, Velocity's response cache and the kernel's HTTP cache.

| Keep | Purged on publish by | Remarks |
|---|---|---|
| **Varnish** | `exp_proxy_purge` | the shared cache in front |
| Velocity's response cache | its generation marker (`exp:velocity cache clear`) or expiry | not reached by `exp_proxy_purge`; behind Varnish, turn it off (`enabled: false`) or keep its lifetime short |
| **The kernel's HTTP cache** (served by Velocity's parent) | the kernel itself | keep: it is the source of the tags, and it answers signed-in members |

So behind Varnish: Varnish plus the kernel's HTTP cache, and Velocity's response cache off. Otherwise a purge reaches
Varnish, Varnish refetches from Velocity, and Velocity answers with its own old copy until it expires.

Velocity's answers carry `X-Cache: HIT` from its own response cache. The reference VCL overwrites `X-Cache` for
debuggers with Varnish's own outcome, so read `X-Exp-Cache` and `Age` to see what happened behind Varnish.

Static files: Velocity sends long lifetimes (`StaticMaxAge`); Varnish keeps them accordingly.

## Deploys

After a PHP change, `exp:velocity deploy` reloads the code and clears Velocity's and the kernel's caches. Varnish keeps
its copies until they expire or are purged: purge everything after a deploy that changes the look of pages
(`./console ext:exp_proxy_purge:purge --all`).

## Related pages

- [Velocity response cache](../../features/6.0/velocity-response-cache.md)
- [Velocity beside Apache or nginx](../../help/hosting/servers/velocity-beside-apache-or-nginx.md)
- [The HTTP cache layers](http-cache-overview.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
