---
title: Purging Cloudflare when Exponential publishes
audience: admin, hosting, developer
summary: How a publish in Exponential reaches Cloudflare's cache - the Cloudflare driver of exp_proxy_purge (Type=cloudflare) with ZoneId and TokenFile, purge by URL on every plan, by Cache-Tag with httpcache.ini TagHeader=Cache-Tag, by prefix and the whole zone, the API token's permission, several zones and hosts, the queue and the cron part, purging by hand from the console, and what the driver does not do.
keywords: Cloudflare, purge, purge_cache, exp_proxy_purge, Type=cloudflare, Driver_cdn, ZoneId, TokenFile, TagPurge, PrefixPurge, PurgeEverything, ItemsPerRequest, ApiBase, Cache-Tag, TagHeader, SiteUrls, ChangePurges, HistoryUrlsPerNode, QueueThreshold, cron part, ext:exp_proxy_purge:purge, ext:exp_proxy_purge:test, ext:exp_proxy_purge:status, Zone Cache Purge, API token, content/cache
type: guide
---
# Purging Cloudflare on publish

[Cloudflare guide](README.md) · Previous: [Caching pages at the edge](edge-caching-without-varnish.md) · Next: [Security](security.md)

The kernel purges its own caches on every publish (the view cache, the role-aware HTTP cache). The extension
**`exp_proxy_purge`**, which ships with every Exponential installation (the root `composer.json` requires
`se7enxweb/exp_proxy_purge`) and stays off until configured, listens to the same `content/cache` events and sends
the purge to the caches in front, Cloudflare among them.

## Contents

1. [What a publish sends](#what-a-publish-sends)
2. [The API token](#the-api-token)
3. [Purge by URL (every plan)](#purge-by-url-every-plan)
4. [Purge by Cache-Tag](#purge-by-cache-tag)
5. [Prefixes and everything](#prefixes-and-everything)
6. [Several zones, hosts and installations](#several-zones-hosts-and-installations)
7. [Testing and purging by hand](#testing-and-purging-by-hand)
8. [Queue, failures and the status page](#queue-failures-and-the-status-page)
9. [What the driver does not do](#what-the-driver-does-not-do)

## What a publish sends

1. An editor publishes. The kernel emits `content/cache` with the node and object ids of the change.
2. `exp_proxy_purge` collects everything of that request: the purge tags of the changed nodes, objects and parents,
   and the URLs of the changed nodes on every `SiteUrls[]` host, including up to `HistoryUrlsPerNode` older aliases
   (a renamed page is still cached under its old URL).
3. At the end of the request it sends one batch per driver. The Cloudflare driver calls
   `POST https://api.cloudflare.com/client/v4/zones/<ZoneId>/purge_cache` with up to `ItemsPerRequest` (30) items per
   call.

Publishing never waits for Cloudflare: a large batch (more than `QueueThreshold` items) or a failed call goes to a
queue that the cron part `exp_proxy_purge` sends.

## The API token

Create a **custom API token** in the Cloudflare dashboard (My Profile > API Tokens):

- Permission: **Zone > Cache Purge > Purge**.
- Zone resources: only the zone (or zones) of the site.
- Optional: client IP filtering to the origin's outgoing addresses, and an expiry date you put in the calendar.

Store it in a file outside the web root that only the web server's user can read:

```bash
install -m 0600 -o <php-user> /dev/null /etc/exponential/cloudflare-purge.token
# paste the token into the file with an editor; no trailing text
```

The token never goes into an INI file, a repository or a log line; the extension's log never contains it.

## Purge by URL (every plan)

```ini
# settings/override/exp_proxy_purge.ini.append.php
[GeneralSettings]
Enabled=enabled
Drivers[]
Drivers[]=cdn
SiteUrls[]
SiteUrls[]=https://www.example.com

[Driver_cdn]
Type=cloudflare
# the 32-character zone ID (dashboard, the zone's Overview, API section)
ZoneId=0123456789abcdef0123456789abcdef
TokenFile=/etc/exponential/cloudflare-purge.token
TagPurge=disabled
PrefixPurge=disabled
PurgeEverything=disabled
```

The changed pages are purged by their own URLs ("files"). Pages that only **list** the changed content (a parent
folder, a front page with the latest news, a menu, a related block on another page) wait for their edge lifetime. Keep that lifetime short with URL purges
([Edge lifetime](edge-caching-without-varnish.md#edge-lifetime-etag-and-vary)).

## Purge by Cache-Tag

With a plan that purges by cache tag, every page names the content it shows, and a publish purges exactly the pages
that showed the change, wherever they are.

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
TagHeader=Cache-Tag
```

```ini
# settings/override/exp_proxy_purge.ini.append.php
[Driver_cdn]
TagPurge=enabled
```

- `TagHeader=Cache-Tag` makes the kernel send each page's purge tags comma-separated, as Cloudflare requires.
  Cloudflare reads the header and removes it before the answer reaches the visitor, so the internal ids are not shown.
- `TagHeader=inherit` in `exp_proxy_purge.ini` (the default) sends the same tags the pages were served with.
- `./console ext:exp_proxy_purge:test` warns when `TagPurge=enabled` but the pages do not send `Cache-Tag`.
- URLs of the changed nodes are purged as well.

## Prefixes and everything

Some purges mean "everything": the kernel's `content/cache/all` event, every change with `ChangePurges=all`, and
`./console ext:exp_proxy_purge:purge --all`. The Cloudflare driver sends that as:

| Settings | What Cloudflare gets |
|---|---|
| `PurgeEverything=enabled` | `purge_everything`: the whole zone, **other hosts of the zone too** |
| `PrefixPurge=enabled` | the prefixes of `SiteUrls[]` (host and path, no scheme): only this site |
| neither | the URLs of the batch only; the rest expires on its own |

`PrefixPurge=enabled` also sends the prefixes a batch names (`--prefix=` from the console). Use it where the plan
offers purge by prefix; otherwise leave it off.

## Several zones, hosts and installations

- **Several hosts in one zone** (`www.` and a language host): list each in `SiteUrls[]`; one driver.
- **Several zones** (one per language domain): one `[Driver_<name>]` group per zone, each with its `ZoneId`, all
  listed in `Drivers[]`. The token may cover all of them.
- **Several installations in one zone**: tag purging sends the kernel's tags as they are (`c57`, `l89`), so one
  installation's purge also drops the other's pages with the same ids. Use URL purges for them, or separate zones.
- **Several web servers**: purges are sent by the server where the publish happened; Cloudflare is one cache for all
  of them. Make sure the cron part runs on one server at least.
- **With Varnish as well**: list `varnish` before `cdn` in `Drivers[]`
  ([Cloudflare in front of Varnish](../varnish/cloudflare-in-front-of-varnish.md#purging-both)).

## Testing and purging by hand

```bash
./console ext:exp_proxy_purge:test --dry-run                 # every request each driver would send
./console ext:exp_proxy_purge:test                           # check the settings and the token, send a harmless probe
./console ext:exp_proxy_purge:purge --node=62 --dry-run
./console ext:exp_proxy_purge:purge --node=62
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news
./console ext:exp_proxy_purge:purge --tag=c57,pl2            # TagPurge=enabled only
./console ext:exp_proxy_purge:purge --prefix=https://www.example.com/news/
./console ext:exp_proxy_purge:status
```

A full check after a publish:

```bash
curl -sI https://www.example.com/news | grep -i cf-cache-status   # HIT
# publish a change to /news in the administration
curl -sI https://www.example.com/news | grep -i cf-cache-status   # MISS, then HIT again
```

Purge the kernel's own HTTP cache first when you purge by hand, so Cloudflare refetches the new page:
`./console exp:cache httpcache purge --node=62`, then `ext:exp_proxy_purge:purge --node=62`.

## Queue, failures and the status page

- Failed calls (a timeout, a `5xx`, a rate limit of the API) are retried `Retries` times and then queued
  (`QueueFailures=enabled`); the cron part `exp_proxy_purge` sends the queue. Entries older than `MaxQueueAge` are
  dropped.
- After `AlertAfterFailures` failed sends in a row the log `var/log/exp_proxy_purge.log` gets an `ALERT` line and the
  status page a warning.
- The administration's read-only page `exp_proxy_purge/status` shows the last sends of each driver.
- `401` or `403` from the API: the token is wrong, expired, filtered to another address, or lacks Cache Purge on this
  zone.

## What the driver does not do

- It does not change Cloudflare settings or rules; it only purges.
- It does not purge Cloudflare's **Images** variants or an **R2** bucket; those are not caches of pages.
- It purges the pages of `SiteUrls[]`. A headless front end on Pages or Workers renders its own pages; purge those
  from your webhook receiver ([Headless and edge](headless-and-edge.md#purging-a-front-end-at-the-edge)).

## Related pages

- [exp_proxy_purge settings](../varnish/exp-proxy-purge-settings.md)
- [Purging: tags, URLs and bans](../varnish/purging-tags-urls-and-bans.md)
- [TagHeader and xkey](../varnish/tag-header-and-xkey.md)
- [Cache tags and invalidation (headless)](../../headless/caching.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
