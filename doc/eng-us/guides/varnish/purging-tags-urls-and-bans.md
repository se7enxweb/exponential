---
title: Purging Varnish - tags, URLs and bans
audience: admin, hosting, developer
summary: What a publish sends to Varnish and when, purging by hand from the console and with curl, PURGE by xkey tag against BAN by regular expression, soft purges, URL purges and renamed pages, purging everything, and how to make sure the kernel's HTTP cache and Varnish are purged together.
keywords: purge, PURGE, BAN, xkey-purge, xkey-softpurge, soft purge, X-Ban-Tags, X-Ban-Header, X-Ban-Url, X-Ban-Host, ez-all, content/cache, content/cache/all, Smart View Cache Clear, ext:exp_proxy_purge:purge, exp:cache httpcache purge, ban.list, varnishadm, HistoryUrlsPerNode, purge everything, curl -X PURGE
type: guide
---
# Purging: tags, URLs and bans

[Varnish guide](README.md) · Previous: [exp_proxy_purge settings](exp-proxy-purge-settings.md) · Next: [Signed-in users](signed-in-users-and-role-aware-cache.md)

## Contents

1. [What a publish sends](#what-a-publish-sends)
2. [Purging by hand](#purging-by-hand)
3. [PURGE, soft purge or BAN](#purge-soft-purge-or-ban)
4. [URL purges and renamed pages](#url-purges-and-renamed-pages)
5. [Purging everything](#purging-everything)
6. [Order: the kernel first, then Varnish](#order-the-kernel-first-then-varnish)

## What a publish sends

1. The editor publishes. The kernel clears its view caches (Smart View Cache Clear) and fires `content/cache` with the
   node and object ids.
2. The kernel's HTTP cache purges its own copies on that event (`ContentChangePurges`).
3. `exp_proxy_purge` collects the tags (`l`, `pl`, `rl`, `c`, `r`, `dq`, or `ez-all`) and the URLs of the changed nodes,
   removes duplicates, and at the end of the request sends them to every server of every driver:

```
PURGE / HTTP/1.1
Host: 127.0.0.1:6081
X-Purge-Token: ...
xkey-purge: l62 pl62 rl62 l2 pl2 rl2 c57 r57 dq

PURGE /news/my-article HTTP/1.1
Host: www.example.com
X-Purge-Token: ...
```

Large batches (more than `QueueThreshold` items) and failed sends wait for the cron part. Moves, hides, deletions, a
change of a role or a class (`content/cache/all`) work the same way; the last purges everything.

## Purging by hand

Through Exponential, which builds the same requests a publish would:

```bash
./console ext:exp_proxy_purge:purge --node=62 --dry-run
./console ext:exp_proxy_purge:purge --node=62
./console ext:exp_proxy_purge:purge --tag=c57,pl2
./console ext:exp_proxy_purge:purge --url=https://www.example.com/news
./console ext:exp_proxy_purge:purge --prefix=https://www.example.com/news/
./console ext:exp_proxy_purge:purge --all
```

The kernel's own HTTP cache is purged separately:

```bash
./console exp:cache httpcache purge --node=62
./console exp:cache httpcache purge --tag=c57,pl2
./console exp:cache httpcache clear
```

Directly against Varnish, from an address in `purgers`:

```bash
TOKEN=$(cat /etc/exponential/varnish-purge.token)
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'xkey-purge: l62' http://127.0.0.1:6081/
# Purged 2 objects
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'xkey-softpurge: l62' http://127.0.0.1:6081/
curl -s -X PURGE -H "X-Purge-Token: $TOKEN" -H 'Host: www.example.com' http://127.0.0.1:6081/news
curl -s -X BAN -H "X-Purge-Token: $TOKEN" -H 'X-Ban-Url: ^/news/' -H 'X-Ban-Host: www.example.com' http://127.0.0.1:6081/
varnishadm ban.list
```

## PURGE, soft purge or BAN

| | `PURGE` + `xkey-purge` | `PURGE` + `xkey-softpurge` | `BAN` |
|---|---|---|---|
| Needs | xkey vmod | xkey vmod | nothing |
| Effect | objects removed now | objects expired, served within grace while refetched | an entry in the ban list; objects tested when looked up or by the lurker |
| Next visitor | waits for the backend | answered at once with the old copy | waits for the backend |
| Use | the default | very busy pages where a few seconds of old content are acceptable | no vmod available, or a path prefix |

`exp_proxy_purge` sends `xkey-purge`. To make it send soft purges, set `TagRequestHeader=xkey-softpurge`; the reference
VCL handles both.

## URL purges and renamed pages

A URL purge removes one address on one host, both its `https` and `http` copies (the reference VCL restarts once).
After a rename, the page is still cached under its old alias: `exp_proxy_purge` purges up to `HistoryUrlsPerNode` older
aliases of each node, translations and custom aliases too. `SiteUrls[]` and `PathPrefix` must describe the public site,
or the URLs purged are not the URLs visitors use.

Tags avoid all of this: a tag purge finds the page whatever its address, its query string or its encoding.

## Purging everything

- `exp_proxy_purge`: `./console ext:exp_proxy_purge:purge --all` sends the tag `ez-all` (`TagMode=xkey`), which every
  page of the kernel's HTTP cache carries. Static files carry no tags and stay.
- Varnish itself, everything including static files: `varnishadm 'ban req.url ~ .'`.
- A restart of Varnish empties its memory storage too, and is the slowest way.

## Order: the kernel first, then Varnish

The kernel purges its own copies during the publishing request; `exp_proxy_purge` sends to Varnish at the end of the
same request. When Varnish fetches the page again, the kernel renders it fresh. Purging Varnish alone (with `curl`)
while the kernel's HTTP cache still holds the old page only refills Varnish with the old page. By hand, purge in the
same order as a publish: `exp:cache httpcache purge` first, then `ext:exp_proxy_purge:purge`.

## Related pages

- [TagHeader and xkey](tag-header-and-xkey.md)
- [Testing with curl, varnishlog and varnishstat](testing-with-curl-varnishlog-varnishstat.md)
- [Cache control from the console](../../bc/6.0/cache-console.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
