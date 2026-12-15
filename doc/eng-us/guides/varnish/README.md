---
title: Varnish in front of Exponential
audience: admin, hosting, developer
summary: The complete guide to running Varnish 7 with the xkey module in front of an Exponential 6.x site - the shipped reference VCL, the kernel's role-aware HTTP cache and its TagHeader, purging with exp_proxy_purge, signed-in users, testing, troubleshooting, Velocity, nginx, Cloudflare, Platform/DXP and migrating older setups.
keywords: Varnish, Varnish 7, xkey, vmod, varnish-modules, VCL, default.vcl, share/varnish, reverse proxy, HTTP cache, httpcache.ini, TagHeader, exp_proxy_purge, purge, ban, xkey-purge, is_logged_in, eZSESSID, grace, guide index
type: guide
---
# Varnish in front of Exponential

This guide is for administrators, hosting companies and developers who put **Varnish** in front of an Exponential 6.x
site. It starts from a configuration that ships with the kernel, [`share/varnish/default.vcl`](../../../../share/varnish/default.vcl),
and explains every part of it: what Exponential sends, what Varnish keeps, who is never answered from the cache, and
how a publish reaches Varnish within a second.

[Guides](../README.md) · Related: [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md) ·
[The role-aware HTTP cache](../../bc/6.0/httpcache.md) · [Page caching with LiteSpeed](../litespeed-page-cache.md) ·
[LiteSpeed instead of Varnish](../litespeed/README.md)

## In short

- **The pieces:** Varnish 7.x with the `xkey` vmod (from varnish-modules) in front; the kernel's role-aware HTTP cache
  (`settings/httpcache.ini`) with `TagHeader=xkey`, so every page names its purge tags; the extension
  `exp_proxy_purge`, which sends a `PURGE` to Varnish when content changes.
- **Already there:** `exp_proxy_purge` ships with every Exponential installation (the root `composer.json` requires
  `se7enxweb/exp_proxy_purge`) and a new installation activates it. It stays switched off (`Enabled=disabled`, no
  driver) until you name your Varnish servers in `settings/override/exp_proxy_purge.ini.append.php` and switch it on
  ([step 7](setup-step-by-step.md#7-configure-exp_proxy_purge)).
- **Who is cached:** anonymous visitors (no session cookie, no `is_logged_in` cookie) and static files. Signed-in
  visitors and every visitor with a session go to the backend, where the kernel's own cache serves them per role.
- **What it costs to set up:** about 30 minutes with [Setting up Varnish, step by step](setup-step-by-step.md).
- **What was verified:** the reference VCL compiles with `varnishd -C` on Varnish 7.7.3 with varnish-modules, and two
  `varnishtest` files shipped beside it (`share/varnish/tests/`) pass: anonymous
  hit, signed-in pass, tag purge, URL purge (http and https copies), ban by tags, ban by prefix, the purge token and the
  ACL.

## The pages of this guide

| Page | You finish with | Time |
|---|---|---|
| [The HTTP cache layers](http-cache-overview.md) | Which cache answers which request: browser, CDN, Varnish, Velocity, the kernel's HTTP cache, the view cache | 10 minutes |
| [TagHeader and xkey](tag-header-and-xkey.md) | The purge tags every page carries, what each one names, how xkey indexes them | 10 minutes |
| [Setting up Varnish, step by step](setup-step-by-step.md) | Varnish 7 and xkey installed, the reference VCL loaded, Exponential configured, the first hit and the first purge seen | 30 minutes |
| [The VCL explained](the-vcl-explained.md) | Every subroutine of `default.vcl`, why it is there and what to change | 20 minutes |
| [httpcache.ini for Varnish](httpcache-ini-settings.md) | Every setting of `[HttpCacheSettings]` and its value behind Varnish | 10 minutes |
| [exp_proxy_purge settings](exp-proxy-purge-settings.md) | `[GeneralSettings]`, `[HttpSettings]` and `[Driver_varnish]` set for one or several Varnish servers | 15 minutes |
| [Purging: tags, URLs and bans](purging-tags-urls-and-bans.md) | What a publish sends, purging by hand, `PURGE` against `BAN`, soft purges | 15 minutes |
| [Signed-in users and the role-aware cache](signed-in-users-and-role-aware-cache.md) | Why Varnish never serves a signed-in page, and how members are still fast | 10 minutes |
| [Grace and stale content](grace-and-stale-content.md) | `grace`, `keep`, stale-while-revalidate and stale-if-error set so that a slow or failing backend is hidden | 10 minutes |
| [TLS termination and forwarded headers](tls-termination-and-forwarded-headers.md) | HTTPS in front of Varnish, `X-Forwarded-Proto`, `TrustedProxies[]` | 10 minutes |
| [Testing with curl, varnishlog and varnishstat](testing-with-curl-varnishlog-varnishstat.md) | A hit, a pass and a purge proved from the shell | 15 minutes |
| [Troubleshooting](troubleshooting.md) | A table of symptoms, causes and fixes | reference |
| [Security](security.md) | The purge ACL and token, tags hidden from visitors, the backend not reachable around Varnish | 10 minutes |
| [Several Varnish servers and clusters](several-servers-and-clusters.md) | Purges that reach every Varnish and every web server | 10 minutes |
| [Velocity and Varnish](velocity-and-varnish.md) | Varnish in front of Exponential Velocity, and which response cache to keep | 10 minutes |
| [nginx microcache instead of Varnish](nginx-microcache-alternative.md) | A short-lived nginx cache with purges, when Varnish is too much | 15 minutes |
| [Cloudflare in front of Varnish](cloudflare-in-front-of-varnish.md) | Two caches in a row, purged in the right order | 10 minutes |
| [Platform and DXP notes](platform-and-dxp-notes.md) | How this differs from the Symfony-based Platform and DXP lines (FOSHttpCache, ibexa/http-cache) | 10 minutes |
| [Migrating older Varnish setups](migrating-older-varnish-setups.md) | A VCL from a 4.x or 5.x legacy site moved to the reference VCL | 20 minutes |

## Files

| File | What it is |
|---|---|
| [`share/varnish/default.vcl`](../../../../share/varnish/default.vcl) | The reference VCL for Varnish 7.x with xkey |
| [`share/varnish/tests/anonymous-signed-in-and-purges.vtc`](../../../../share/varnish/tests/anonymous-signed-in-and-purges.vtc) | `varnishtest`: anonymous, signed in, session, module views, tag, URL and ban purges |
| [`share/varnish/tests/purge-token.vtc`](../../../../share/varnish/tests/purge-token.vtc) | `varnishtest`: the purge token |
| `settings/httpcache.ini` | The kernel's HTTP cache, `TagHeader` |
| `kernel/private/classes/httpcache/ezphttpcachecontract.php` | Tags in the header (`tagHeaders()`), the answer headers |
| `extension/exp_proxy_purge/settings/exp_proxy_purge.ini.append.php` | The purge drivers (extension `se7enxweb/exp_proxy_purge`) |

## Related pages

- [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md)
- [HTTP cache and Varnish on the DXP](../../help/dxp-developers/http-cache-and-varnish.md)
- [HTTP caching for anonymous visitors](../../bc/6.0/http-caching.md)
- [Cache control from the console](../../bc/6.0/cache-console.md)
- [Velocity response cache](../../features/6.0/velocity-response-cache.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
