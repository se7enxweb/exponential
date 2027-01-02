---
title: Varnish on Exponential 6.x compared with the Platform and DXP lines
audience: admin, hosting, developer
summary: How Varnish with the Exponential 6.x kernel differs from the Symfony-based Platform and DXP lines (FOSHttpCache, ibexa/http-cache, se7enxweb/ezplatform-http-cache) - purge client, VCL files per line, user context hash, session cookie names, tag names, environment variables, and what to keep apart when both run behind one Varnish.
keywords: Platform, DXP, Nexus, FOSHttpCache, FOSHttpCacheBundle, ibexa/http-cache, ezplatform-http-cache, se7enxweb/http-cache, HTTPCACHE_PURGE_TYPE, HTTPCACHE_PURGE_SERVER, HTTPCACHE_DEFAULT_TTL, HTTPCACHE_VARNISH_INVALIDATE_TOKEN, APP_HTTP_CACHE, SYMFONY_HTTP_CACHE, user context hash, X-User-Context-Hash, /_fos_user_context_hash, xkey-softpurge, PURGEKEYS, IBX_SESSION_ID, eZSESSID, varnish6.vcl, varnish7.vcl, ez-all, tags, legacy bridge
type: guide
---
# Platform and DXP notes

[Varnish guide](README.md) · Previous: [Cloudflare in front of Varnish](cloudflare-in-front-of-varnish.md) · Next: [Migrating older setups](migrating-older-varnish-setups.md)

The Symfony-based lines (Platform 3.2, Nexus, DXP 4.6 and 5.x) cache with FOSHttpCache and the `http-cache` bundle of
their line, and ship their own VCL. The Exponential 6.x kernel described in this guide does not use either. The tag
names are deliberately the same (the kernel's purge tags follow the Ibexa scheme: `l`, `pl`, `rl`, `c`, `r`, `ez-all`),
so the ideas carry over; the files, the purge client and the way signed-in users are handled do not.

## Contents

1. [Side by side](#side-by-side)
2. [The user context hash](#the-user-context-hash)
3. [Use the VCL of the line you run](#use-the-vcl-of-the-line-you-run)
4. [Both behind one Varnish](#both-behind-one-varnish)

## Side by side

| | Exponential 6.x kernel | DXP 4.6 and 5.x, Platform 3.2, Nexus |
|---|---|---|
| Tags in pages | `httpcache.ini [HttpCacheSettings] TagHeader=xkey` | `xkey`, always, from the http-cache bundle |
| Purge client | `exp_proxy_purge`, `[Driver_varnish]` | FOSHttpCache, `HTTPCACHE_PURGE_TYPE=varnish`, `HTTPCACHE_PURGE_SERVER` |
| Purge request | `PURGE` with `xkey-purge` (or `xkey-softpurge`), URL `PURGE`, `BAN` | `PURGEKEYS` with `xkey-softpurge` (DXP 4.6, 5.x, 3.2); `PURGE` with `key` (Nexus) |
| Purge authorization | `acl purgers` plus `X-Purge-Token` | `invalidators` ACL, optional `HTTPCACHE_VARNISH_INVALIDATE_TOKEN` |
| Signed-in visitors | passed by Varnish; answered per role by the kernel's own HTTP cache | cached in Varnish per user context hash |
| Session cookie | `eZSESSID...` or `PHPSESSID`, plus `is_logged_in` | `IBX_SESSION_ID` (DXP 5.x), `eZSESSID` (DXP 4.6, 3.2, Nexus) |
| Default lifetime | `max-age=300` from the kernel | `HTTPCACHE_DEFAULT_TTL=86400` |
| VCL | `share/varnish/default.vcl` (Varnish 7.x) | `vendor/ibexa/http-cache/docs/varnish/vcl/` (DXP 4.6, 5.x), `vendor/se7enxweb/ezplatform-http-cache/docs/varnish/vcl/` (3.2, Nexus) |
| Symfony proxy to turn off behind Varnish | none | `APP_HTTP_CACHE=0` (3.2, Nexus 1.1 and newer), `SYMFONY_HTTP_CACHE=0` (Nexus 1.0 and 2.5) |

DXP-side settings are described on [HTTP cache and Varnish](../../help/dxp-developers/http-cache-and-varnish.md).

## The user context hash

The Platform and DXP VCLs ask the application for a hash of the visitor's roles (`/_fos_user_context_hash`, requested
with `Accept: application/vnd.fos.user-context-hash`) and cache pages in Varnish per hash (`X-User-Context-Hash`).
The Exponential 6.x kernel gets the same effect one layer further in: its role-aware HTTP cache keys each page by a
permission context and answers it before the kernel boots, while Varnish keeps anonymous pages only. No hash route is
needed, and a Varnish outside the application never holds a member's page.

## Use the VCL of the line you run

Each line's VCL matches its purge client and its routes. A DXP VCL in front of Exponential 6.x would ask for a user
context hash route the kernel does not have; `share/varnish/default.vcl` in front of a DXP would never answer its
`PURGEKEYS`. Keep each copied VCL under configuration management and compare it with its source after every update.

## Both behind one Varnish

When a DXP and an Exponential 6.x site share one Varnish (a legacy bridge, or two products on one host), give each its
own VCL and route by host with `vcl.label`:

```bash
varnishadm vcl.load exp /etc/varnish/exponential.vcl
varnishadm vcl.label label_exp exp
varnishadm vcl.load dxp /etc/varnish/dxp.vcl
varnishadm vcl.label label_dxp dxp
# a small top-level VCL: if (req.http.host == "www.example.com") { return (vcl(label_exp)); }
```

Both use the same tag names, and the xkey index belongs to the Varnish instance, not to a VCL: an `xkey-purge: ez-all`
from one site, or `l2` from one site, also removes the other site's objects with that tag. Run a separate Varnish
instance per product (`varnishd -n <name>` with its own port and storage) when that matters; labels alone do not keep
the tags apart.

## Related pages

- [HTTP cache and Varnish on the DXP](../../help/dxp-developers/http-cache-and-varnish.md)
- [TagHeader and xkey](tag-header-and-xkey.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
