---
title: Purging LiteSpeed Cache from Exponential
audience: admin, hosting, developer
summary: What a publish purges and how it reaches LSCache - the X-LiteSpeed-Purge header on the publish's own answer (default), the token-protected endpoint exp_proxy_purge/lspurge for cron parts, the console and imports, the PURGE method from trusted addresses, bare-path URL purges, stale purges, the tag prefix, everything, and a CDN in front purged after LiteSpeed.
keywords: purge, X-LiteSpeed-Purge, tag purge, URL purge, bare path, url=, Delivery, header, both, http, lspurge, X-Exp-Purge-Token, PURGE method, trusted T, accessControl, Stale, stale purge, grace, TagPrefix, ez-all, ContentChangePurges, prefix ban, CDN, Cloudflare, order, exp_proxy_purge, cron part, console
type: guide
---
# Purging

[LiteSpeed guide](README.md) · Previous: [Signed-in users](signed-in-users.md) · Next: [Security](security.md)

## Contents

1. [What a publish purges](#what-a-publish-purges)
2. [How the purge reaches LiteSpeed](#how-the-purge-reaches-litespeed)
3. [Tags and the prefix](#tags-and-the-prefix)
4. [URLs](#urls)
5. [Stale purges](#stale-purges)
6. [Purging by hand](#purging-by-hand)
7. [A CDN in front](#a-cdn-in-front)
8. [What has no equivalent](#what-has-no-equivalent)

## What a publish purges

The same as for Varnish: the kernel announces every change it clears the view cache for (`content/cache`), and
`exp_proxy_purge` turns it into the purge tags of the kernel's own HTTP cache: with `ContentChangePurges=tags` the
changed nodes (`l`), their children's lists (`pl`), pages relating to them (`rl`), the objects (`c`, `r`) and `dq`;
with `ContentChangePurges=all` (the default, recommended to start with) the tag `ez-all`, which every page carries.
The URLs of the changed nodes (their alias, and after a rename or move the old one) are purged as well.

## How the purge reaches LiteSpeed

LiteSpeed applies `X-LiteSpeed-Purge` when it is a header of an answer of its own virtual host, and removes it before
the answer leaves the server. `[Driver_litespeed] Delivery`:

- **`header` (default).** A publish made in a web request (the admin's content/edit, a front-end edit) sends the header
  with its own answer, usually the `302` after the publish; LiteSpeed applies it on a `302` as on a `200` (tested).
  The header is rewritten after every change in the request, so the answer carries the whole batch once. Where no
  answer is in flight (cron parts, `./console` commands, imports, the queue), where output had already started, or for
  what one answer cannot reach (another host, see [URLs](#urls)), the driver sends the purge over HTTP instead,
  automatically.
- **`both`.** The header and the HTTP request, always.
- **`http`.** HTTP only.

**Over HTTP** the driver POSTs to the purge endpoint of the site, `PurgePath` (the module view
`exp_proxy_purge/lspurge`), through the LiteSpeed listener of `Servers[]` with the `Host` of each `SiteUrls[]` entry.
The request carries `X-Exp-Purge-Token` (from `TokenFile`, mode `0600`). The endpoint answers `405` to anything but
POST, `403` to a caller outside `[LiteSpeedSettings] PurgeAllowedAddresses[]` (loopback by default) or with a wrong
token (compared in constant time), and otherwise answers with the `X-LiteSpeed-Purge` lines, which LiteSpeed applies.

A send that fails is queued and retried by the cron part `exp_proxy_purge`; publishing never waits for it (see
[Emergencies](emergencies.md)).

## Tags and the prefix

Tags are sent bare and comma-separated, fifty to a header line: `X-LiteSpeed-Purge: e1a2b3c_l59975,e1a2b3c_pl2`. The
LiteSpeed documentation allows `tag=` to be left out for tags; both forms purged on OpenLiteSpeed 1.9.6 (tested).

Every tag carries the installation's prefix (`httpcache.ini [LiteSpeedSettings] TagPrefix=auto`: `e`, six hexadecimal
digits of the installation's path, `_`), on the pages and in the purges alike, so installations that share one
LiteSpeed virtual host never purge each other's pages. "Everything" for one installation is its prefixed `ez-all`;
`*` (everything in the virtual host) is sent only by the kill switch and by "Purge everything".

## URLs

A URL purge is one header line holding the bare path and query: `X-LiteSpeed-Purge: /news/a?x=1`. OpenLiteSpeed 1.9.6
ignored the documented `url=` form and comma lists of paths, and purged a bare path, one per line, for the host of the
answer that carried it (tested). The driver therefore puts on the publish's answer only the URLs of that answer's own
host, and sends the others over HTTP with the right `Host`. A publish from an admin on a host of its own (which may be
another virtual host) sends everything over HTTP.

With `UrlMethod=PURGE` URLs go as `PURGE` requests instead, which LiteSpeed accepts only from a trusted address
(`accessControl` with a trailing `T`, tested). A URL purge of `/x` did not drop a copy made from `/x?utm_source=...`
(tested): tags cover those.

## Stale purges

With `Stale=enabled` every purge line starts with `stale,`. On OpenLiteSpeed 1.9.6 the first request after it renders
the page while the requests that arrive meanwhile get the old copy (tested): the counterpart of Varnish's grace. A plain
purge lets every concurrent request render. Off by default, so editors see their change on the very next request.

## Purging by hand

```bash
./console ext:exp_proxy_purge:purge --tag=l2,pl2 --driver=litespeed
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news --driver=litespeed
./console ext:exp_proxy_purge:purge --node=59975 --dry-run
./console ext:exp_proxy_purge:litespeed --purge-all
```

The status page (`exp_proxy_purge/status`) has the same as buttons: purge everything, purge tags, purge URLs.

## A CDN in front

Purge LiteSpeed first, then the CDN: purged first, the CDN would fetch the old page from LiteSpeed again and keep it for
another lifetime. `exp_proxy_purge` sends every driver of a CDN (`cloudflare`) after the others, whatever the order of
`Drivers[]`.

## What has no equivalent

Varnish can ban every page under a URL prefix. LSCache has no prefix or pattern purge (its documentation: "Regex and
wildcards are not supported"). A subtree is purged by its tags (every page carries the tags of its path), and each
changed URL by its own purge.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
