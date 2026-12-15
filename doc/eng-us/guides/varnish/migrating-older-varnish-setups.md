---
title: Migrating older Varnish setups to Exponential 6.x
audience: admin, hosting, developer
summary: Move a Varnish configuration written for an Exponential 4.x site (built when the software was still called eZ Publish) or a 5.x legacy site to the reference VCL of Exponential 6.x - what the old VCLs did (X-Location-Id bans, cookie stripping, static cache, ezjscore), what replaces each part, the VCL 4.0/4.1 syntax changes, and a migration checklist.
keywords: migration, Exponential 4.x, 5.x legacy, eZ Publish 4.x, Varnish 3, Varnish 4, Varnish 6, VCL 3.0, VCL 4.0, VCL 4.1, vcl_fetch, vcl_backend_response, req.request, req.method, purge, ban, X-Location-Id, X-Group-Location-Id, ezsite, static cache, staticcache, ez_purge, user hash, X-User-Hash, eZSESSID, is_logged_in, ContentCacheSettings, migration checklist
type: guide
---
# Migrating older Varnish setups

[Varnish guide](README.md) · Previous: [Platform and DXP notes](platform-and-dxp-notes.md)

Sites built on Exponential 4.x (in the years when the software was called eZ Publish) and on 5.x legacy often ran
Varnish 3 or 4 in front, with a VCL written by an agency. This page maps what those VCLs did to what the 6.x reference
VCL and the kernel do now.

## Contents

1. [What the old VCLs did](#what-the-old-vcls-did)
2. [What replaces each part](#what-replaces-each-part)
3. [Syntax changes since VCL 3.0](#syntax-changes-since-vcl-30)
4. [The migration, step by step](#the-migration-step-by-step)
5. [Checklist](#checklist)

## What the old VCLs did

Typical parts, more or less in every one of them:

- Cookie stripping for everything but the session cookie, often only `eZSESSID`.
- A pass for `/user/`, `/shop/`, `/content/edit`, `/layout/set`, `/ezjscore/call`.
- A fixed TTL (`set beresp.ttl = 2m;`) because the kernel sent `no-cache`.
- Purges by URL from a small extension or a cronjob, or bans by `X-Location-Id` / `X-Group-Location-Id` headers that a
  patched pagelayout printed (the 5.x Symfony stack used those for its own pages).
- No purges at all, relying on a short TTL.

## What replaces each part

| Old part | In 6.x |
|---|---|
| fixed TTL in VCL | the kernel's `Cache-Control: public, max-age=300` for anonymous pages (`httpcache.ini Enabled=enabled`) |
| `X-Location-Id` headers in the pagelayout, bans on them | `TagHeader=xkey` and xkey purges by `l<node>`; remove the pagelayout patch |
| a purge extension or cronjob | `exp_proxy_purge` with `[Driver_varnish]` |
| pass on `eZSESSID` only | pass on `eZSESSID...`, `PHPSESSID` and `is_logged_in` (the cookie the kernel sets "for use by http cache solutions") |
| a user hash in Varnish (5.x Symfony stack) | not needed: members are answered by the kernel's role-aware HTTP cache |
| static cache files served by Varnish | the static cache still works; Varnish caches its HTML like any page |

## Syntax changes since VCL 3.0

| VCL 3.0 (Varnish 3) | VCL 4.x (Varnish 4 to 7) |
|---|---|
| `vcl_fetch` | `vcl_backend_response` |
| `req.request` | `req.method` |
| `obj.ttl` in `vcl_fetch` | `beresp.ttl` |
| `return (lookup)` in `vcl_recv` | `return (hash)` |
| `purge;` in `vcl_hit` | `return (purge)` in `vcl_recv` |
| `ban("req.url ~ ...")` | `std.ban("obj.http.x-url ~ ...")` (lurker friendly; `std.ban` from Varnish 6.6) |
| `error 403 "..."` | `return (synth(403, "..."))` |
| `set req.grace = 1h` in `vcl_recv` | `beresp.grace` in `vcl_backend_response`, `req.grace` to limit it |
| `remove req.http.Cookie` | `unset req.http.Cookie` |

Do not port line by line: start from `share/varnish/default.vcl` and add only the rules your site really needs.

## The migration, step by step

1. Write down what the old VCL does beyond the parts above (special hosts, redirects, A/B tests). Each becomes a small,
   tested addition to the reference VCL.
2. Upgrade the site to 6.x and switch on the HTTP cache with `TagHeader=xkey`
   ([httpcache.ini for Varnish](httpcache-ini-settings.md)).
3. Remove pagelayout patches that print `X-Location-Id` or similar headers.
4. Install Varnish 7 and varnish-modules next to the old Varnish, on another port, with the reference VCL
   ([Setting up Varnish](setup-step-by-step.md)).
5. Install `exp_proxy_purge`, point `Servers[]` at the new Varnish, test with `ext:exp_proxy_purge:test`.
6. Run the curl checks of [Testing](testing-with-curl-varnishlog-varnishstat.md) against the new port.
7. Switch the TLS terminator to the new Varnish. Keep the old one stopped but installed for a day.
8. Remove the old purge extension or cronjob.

## Checklist

- [ ] No fixed TTL left in the VCL for HTML; lifetimes come from the kernel.
- [ ] `is_logged_in` passed, not only the session cookie.
- [ ] Purges arrive (`varnishlog -q 'ReqMethod eq "PURGE"'`) and the token matches.
- [ ] `xkey` and `X-Exp-Cache` not visible from outside.
- [ ] The old Varnish, its purge tool and the pagelayout headers removed.

## Related pages

- [Varnish and reverse proxies (hosting)](../../help/hosting/performance/varnish-and-reverse-proxies.md)
- [Updating Exponential](../../UPDATE.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
