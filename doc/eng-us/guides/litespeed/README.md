---
title: LiteSpeed Cache in front of Exponential
audience: admin, hosting, developer
summary: The guide to LiteSpeed Cache (LSCache) of OpenLiteSpeed and LiteSpeed Enterprise in front of an Exponential 6.x site, driven by the kernel's own response headers - X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag and the _lscache_vary cookie - and purged by exp_proxy_purge's litespeed driver; setup, signed-in users, purging, security, runtimes, emergencies and testing, with the Varnish to LSCache mapping.
keywords: LiteSpeed, OpenLiteSpeed, OLS, LiteSpeed Enterprise, LSWS, LSCache, LiteSpeed Cache, X-LiteSpeed-Cache-Control, X-LiteSpeed-Tag, X-LiteSpeed-Purge, X-LiteSpeed-Vary, X-LiteSpeed-Cache, _lscache_vary, private cache, httpcache.ini, LiteSpeedSettings, exp_proxy_purge, Driver_litespeed, lspurge, kill switch, Varnish mapping, guide index
type: guide
---
# LiteSpeed Cache in front of Exponential

This guide is for administrators, hosting companies and developers whose Exponential 6.x site is served by
**OpenLiteSpeed** or **LiteSpeed Enterprise** and who want the server's own page cache, **LSCache**, to answer
visitors. It is the LiteSpeed counterpart of [Varnish in front of Exponential](../varnish/README.md): the kernel decides
per answer what may be kept, names the purge tags of every page, and the extension `exp_proxy_purge` purges what a
publish changed.

[Guides](../README.md) · Related: [Varnish in front of Exponential](../varnish/README.md) ·
[Page caching with LiteSpeed (rewrite rules)](../litespeed-page-cache.md) ·
[The role-aware HTTP cache](../../bc/6.0/httpcache.md)

## In short

- **The kernel decides, LiteSpeed keeps.** The server's cache stays off for every answer the application does not mark
  (`enableCache 0`). Exponential 6.0.15 marks each answer with LSCache's own headers
  (`kernel/private/classes/httpcache/ezplitespeedcache.php`, `httpcache.ini [LiteSpeedSettings]`): a content view for
  an anonymous visitor goes out `public,max-age=300` with its purge tags; everything else (POST, errors, admin, edit
  views, answers that set a cookie, the debug report) goes out `no-cache`.
- **Signed-in users** get their pages from LSCache's private cache for two minutes by default, and never the copy kept
  for anonymous visitors ([Signed-in users](signed-in-users.md)).
- **A publish purges at once.** `exp_proxy_purge`'s `litespeed` driver puts `X-LiteSpeed-Purge` on the publish's own
  answer; cron parts, the console and imports purge through a token-protected endpoint ([Purging](purging.md)).
- **One switch to stop it.** A kill switch (one command or one button) purges everything and makes every answer
  `no-cache` at once ([Emergencies](emergencies.md)).
- **What was verified:** the kernel's headers and the extension's driver against OpenLiteSpeed 1.9.6 (official
  container image, lsphp 8.3 and a proxied PHP backend): miss then hit, purge by the header of a publish's `302`, purge
  from the console through the endpoint, private copies kept apart, signed-in visitors never given the anonymous copy,
  answers with `Set-Cookie` and admin answers never kept, external `PURGE` refused (`405`), the kill switch.
  LiteSpeed Enterprise was not run in a lab here; where its behavior may differ, the pages say so.

## The header names

Every header name below is LiteSpeed's, from its developer guide
[LSCache controls](https://docs.litespeedtech.com/lscache/devguide/controls/) (page dated 2026-09-22): sections
*X-LiteSpeed-Cache-Control*, *X-LiteSpeed-Tag*, *X-LiteSpeed-Purge*, *X-LiteSpeed-Vary* and *X-LiteSpeed-Cache*.
Where the page is silent or OpenLiteSpeed behaves otherwise, the behavior was measured on OpenLiteSpeed 1.9.6 and the
pages of this guide say "tested".

## OpenLiteSpeed and LiteSpeed Enterprise

| Behavior | OpenLiteSpeed 1.9.6 (tested) | LiteSpeed Enterprise |
|---|---|---|
| Cache by `X-LiteSpeed-Cache-Control` with `enableCache 0` | yes | yes (documented) |
| `X-LiteSpeed-Tag`, tag purges | yes | yes (documented) |
| URL purge in `X-LiteSpeed-Purge` | bare path only (`/news/a?x=1`), one per header line; `url=` does nothing | documented as `url=`; the driver sends the bare path, which both accept |
| `X-LiteSpeed-Vary: cookie=<name>` | does not vary; the built-in cookie `_lscache_vary` does | documented; Exponential uses `_lscache_vary` on both |
| ESI (`esi=on`) | not processed: the raw `<esi:include>` reaches the visitor | supported |
| Configuration | `vhconf.conf`, `module cache { }`, `extraHeaders` | Apache-style directives (`CacheLookup`, `Header unset`) or WebAdmin |
| `PURGE` method | from trusted addresses only (`accessControl` with a trailing `T`) | Allowed List in the WebAdmin |

## Varnish and LSCache, feature by feature

| Varnish (with the reference VCL) | LSCache with Exponential |
|---|---|
| `TagHeader=xkey`, tags separated by spaces | `X-LiteSpeed-Tag`, tags separated by commas, with the installation's prefix (`TagPrefix`), `ez-all` always |
| `PURGE` with `xkey-purge` | `X-LiteSpeed-Purge: <tags>` on the publish's answer, or through the purge endpoint |
| URL `PURGE` | one bare path per `X-LiteSpeed-Purge` line, for the host of the answer; or the `PURGE` method from a trusted address |
| `BAN` by URL prefix | no equivalent: tags (every page of a subtree carries the tags of its path) plus a purge per changed URL |
| `grace`, soft purge | `Stale=enabled`: `stale,<tags>`; the next visitor waits, the others get the old copy (tested) |
| `pass` for `is_logged_in` and `eZSESSID` | private cache (`SignedIn=private`), or `bypass`, or role-based sharing (`vary`) |
| `acl purgers` and `X-Purge-Token` | `PURGE` trusted list (trailing `T`), and `X-Exp-Purge-Token` checked by PHP at `exp_proxy_purge/lspurge` |
| `unset resp.http.xkey` | `extraHeaders` `unset X-LiteSpeed-Tag` (OpenLiteSpeed sends it on a miss otherwise; tested) |
| Tracking parameters removed in `vcl_recv` | `CacheKeyModify -qs:utm*` and the other parameters in `module cache` |
| `X-Forwarded-Proto` in the hash | not part of LSCache's key (tested): public copies only for HTTPS (`PublicSchemes[]`) |

## The pages of this guide

| Page | You finish with | Time |
|---|---|---|
| [Setting up LiteSpeed Cache, step by step](setup-step-by-step.md) | The server configuration written, the kernel's headers on, the driver and its token set, the first hit and the first purge seen | 30 minutes |
| [Signed-in users](signed-in-users.md) | Private cache, role-based sharing or bypass chosen, and why a signed-in visitor never sees the anonymous copy | 10 minutes |
| [Purging](purging.md) | What a publish sends, the endpoint for cron parts, `PURGE`, stale purges, the tag prefix, a CDN in front | 15 minutes |
| [Security](security.md) | Headers hidden from visitors, purges refused from outside, no cookie ever kept, HTTP and HTTPS kept apart | 10 minutes |
| [Runtimes](runtimes.md) | LSAPI, PHP-FPM or Velocity behind LiteSpeed, each sending the same headers | 5 minutes |
| [Emergencies](emergencies.md) | The kill switch, the cross-user check, failed purges, taking LiteSpeed caching off a vhost in one step | 10 minutes |
| [Testing](testing.md) | A miss, a hit, a purge and a refused purge proved with curl | 15 minutes |

## Files

| File | What it is |
|---|---|
| `kernel/private/classes/httpcache/ezplitespeedcache.php` | The decision: which LSCache headers an answer gets |
| `settings/httpcache.ini` `[LiteSpeedSettings]` | `Enabled`, `SignedIn`, `PrivateMaxAge`, `PublicMaxAge`, `TagPrefix`, `CachedSiteAccesses[]`, `PurgeOwnPrivate` |
| `extension/exp_proxy_purge/classes/drivers/expproxypurgelitespeeddriver.php` | The `litespeed` purge driver |
| `extension/exp_proxy_purge/modules/exp_proxy_purge/lspurge.php` | The purge endpoint for cron parts and the console |
| `extension/exp_proxy_purge/bin/php/litespeed.php` | `./console ext:exp_proxy_purge:litespeed`: state, kill switch, check, purge everything, server configuration |

## Related pages

- [Varnish in front of Exponential](../varnish/README.md)
- [Page caching with LiteSpeed and OpenLiteSpeed (rewrite rules, no PHP change)](../litespeed-page-cache.md)
- [LiteSpeed and OpenLiteSpeed (hosting)](../../help/hosting/servers/litespeed.md)
- [HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
