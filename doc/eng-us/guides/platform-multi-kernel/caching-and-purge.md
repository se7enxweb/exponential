---
title: Caching and purge with the Multi-Kernel Bridge
audience: developer, admin, hosting
summary: How the Multi-Kernel Bridge makes one cache of many kernels - cache tags collected from every upstream (Cache-Tag, Surrogate-Key, xkey, X-Cache-Tags) and namespaced per instance, one purge for the platform cache, Varnish, Velocity and Cloudflare with exponential:kernel:cache:purge, signed CloudEvents from foreign kernels that invalidate their own pages, the tag index for URL-based layers, and the limits.
keywords: cache, cache tags, Cache-Tag, Surrogate-Key, xkey, X-Cache-Tags, namespaced tags, <instance>.<tag>, purge, one purge, exponential:kernel:cache:purge, Varnish, xkey-purge, Velocity, response cache, Cloudflare, tag purge, URL purge, FOSHttpCache, purge client, CloudEvents, com.exponential.mkb.cache.invalidate, X-Exp-Mkb-Signature, HMAC-SHA256, webhook, /_exp_mkb/events, tag index, max_tags
type: guide
---
# Caching and purge

[MKB guide](README.md) · Previous: [Identity](identity.md) · Next: [Security](security.md)

A page of a foreign kernel is cached like a page of the platform: by the platform's HTTP cache, by Varnish, by Velocity's
response cache or by Cloudflare. The bridge makes that one cache: it collects every kernel's cache tags, keeps them apart
per instance, and purges every layer at once.

## Cache tags from every kernel

As a response passes the proxy, the bridge collects the cache tags the upstream sent in any of the common headers
(`Cache-Tag`, `Surrogate-Key`, `xkey`, `X-Cache-Tags`) and namespaces each one with the instance name: the tag `post-42`
of the instance `blog` becomes `blog.post-42`. Tags of two kernels can never collide, and a purge for one instance never
empties another's pages.

The tags are handed to the platform's response tagger (FOSHttpCache) when it is installed, otherwise written to the
header in `cache.tag_header` (default `xkey`). `cache.max_tags` (default 100) and `cache.max_header_bytes` (default 4096)
keep the header within what the caches in front accept.

## One purge

```bash
bin/console exponential:kernel:cache:purge blog --tag=post-42
bin/console exponential:kernel:cache:purge shop --tag=product-7 --tag=category-3 --format=json
```

One purge goes to every configured layer, with one log line per layer and the correlation id. A tag leaves the tag index
only when every layer succeeded.

```yaml
exponential_multi_kernel:
    purge:
        platform: true                       # the platform's own purge client (or FOSHttpCache), when it has one
        varnish:
            servers: ['http://127.0.0.1:6081']
            method: PURGE
            header: xkey-purge
        velocity:
            panel: 'http://127.0.0.1:8080'   # Velocity's control panel
            password: '%env(EXP_MKB_VELOCITY_PANEL_PASSWORD)%'
        cloudflare:
            zone: '%env(EXP_MKB_CF_ZONE)%'
            token: '%env(EXP_MKB_CF_TOKEN)%'
            tag_purge: true                  # false: purge the URLs the tag index knows (plans without tag purge)
        index_ttl: 86400
```

| Layer | How it is purged |
|---|---|
| Platform | Its own purge client, the same one the platform uses on publish |
| Varnish | By xkey (`xkey-purge` header) |
| Velocity | By URL, through the control panel's purge API; the layer signs in with the panel password and again when the session expires |
| Cloudflare | By tag (`tag_purge: true`) or by URL, 30 URLs per call |

For the layers that purge by URL, the bridge keeps a tag index: which URLs carried which tag, written as tagged upstream
pages pass, kept for `index_ttl` seconds.

## Invalidation from the foreign kernel

A foreign application knows best when its own pages change. It can ask the platform to purge them by sending a signed
CloudEvent (spec 1.0, type `com.exponential.mkb.cache.invalidate`) to `/_exp_mkb/events/<instance>`:

- signed with the instance's `webhook.secret` (an environment reference) in the header
  `X-Exp-Mkb-Signature: t=<unix time>,v1=<hex HMAC-SHA256 over "<time>.<body>">`;
- at most `webhooks.max_age` seconds old (default 300);
- event ids are remembered across processes, so a replay is refused.

The answers: 401 for no or a wrong signature, 202 when the purge was accepted, 409 for a replayed event. The tags in the
event are namespaced to the instance, so an upstream can only purge its own pages. The same endpoint takes the shared
layer's `com.exponential.mkb.summary.upsert` and `.delete` events.

```yaml
exponential_multi_kernel:
    instances:
        blog:
            webhook:
                secret: '%env(EXP_MKB_WEBHOOK_BLOG)%'
```

## What was proven

Varnish 7.6 with xkey: one purge of one tag turned that page into a MISS and left the others a HIT. A signed event from
an upstream: 202, platform and Varnish layers both purged; the same event again: 409. Velocity: one purge through the
dispatcher, the next request a MISS with a newly rendered page, the one after a HIT. Cloudflare's tag and URL purge
calls are covered at the API level. The platform layer's own cache entry turned to a MISS after the purge.

Related: [Exponential as a target](exponential-as-target.md#cache-tags-and-purge) · [Velocity response cache](../../features/6.0/velocity-response-cache.md) ·
[Purging Cloudflare](../cloudflare/purging.md)
