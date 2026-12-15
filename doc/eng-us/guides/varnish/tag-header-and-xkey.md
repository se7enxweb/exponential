---
title: TagHeader and xkey - the purge tags of every page
audience: admin, hosting, developer
summary: How httpcache.ini [HttpCacheSettings] TagHeader=xkey makes every page name its purge tags, what each tag (ez-all, c, ct, l, pl, p, s, dq, r, rl) means, how the xkey vmod indexes them, and how the tags of a page and the tags of a purge meet.
keywords: TagHeader, xkey, Surrogate-Key, Cache-Tag, ProxyHeaders, purge tags, ez-all, l<node>, pl<parent>, c<object>, ct<class>, s<section>, p<path>, dq, r, rl, xkey vmod, xkey.purge, xkey.softpurge, ezpHttpCacheContract, tagHeaders, tagHeaderName, addTags, ContentChangePurges
type: guide
---
# TagHeader and xkey

[Varnish guide](README.md) · Previous: [The HTTP cache layers](http-cache-overview.md) · Next: [Setting up Varnish](setup-step-by-step.md)

A page is purged from Varnish by tag when the page **carries** its tags and the purge **names** one of them. The kernel
sends the tags; the xkey vmod remembers which stored object has which tags; `exp_proxy_purge` names the tags of a
change. This page describes all three.

## Contents

1. [Switching the header on](#switching-the-header-on)
2. [The tags](#the-tags)
3. [How xkey uses them](#how-xkey-uses-them)
4. [What a change purges](#what-a-change-purges)
5. [Other header names](#other-header-names)
6. [Tags of your own](#tags-of-your-own)

## Switching the header on

The header belongs to the role-aware HTTP cache, so that cache must be on:

```ini
# settings/override/httpcache.ini.append.php
[HttpCacheSettings]
Enabled=enabled
TagHeader=xkey
```

Then clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`) and request a page:

```bash
curl -sI https://www.example.com/ | grep -i -E '^(xkey|x-exp-cache|cache-control):'
# xkey: ez-all c57 ct23 l2 pl1 s1 p1 p2
# x-exp-cache: MISS
# cache-control: public, max-age=300
```

Facts from the code (`kernel/private/classes/httpcache/ezphttpcachecontract.php`):

- `TagHeader=disabled` (the default), empty, `false`, `off` or `none` sends no header. The older setting
  `ProxyHeaders=enabled` still means `xkey` when `TagHeader` says nothing else (`tagHeaderName()`).
- The value must be a valid header name; `Content-Length`, `Transfer-Encoding`, `Connection`, `Content-Type` and
  `Set-Cookie` are refused.
- The tags are separated by spaces, except for `Cache-Tag`, where they are separated by commas because Cloudflare reads
  a comma list (`tagHeaderValue()`).
- A page rendered now (`MISS`) and a page served from the HTTP cache (`HIT`) carry the same header, in the early exit
  and in Velocity. A stored page never repeats a tag header of another name that an older entry kept.

## The tags

| Tag | Names | Set from |
|---|---|---|
| `ez-all` | every page of the HTTP cache | always |
| `c<object>` | the content object shown | the content view |
| `ct<class>` | its content class | the content view |
| `l<node>` | the node shown, and the object's main node | the content view; `fetch( 'content', 'node' )` |
| `pl<parent>` | the parent node | the content view; `fetch( 'content', 'list' )` and `list_count` of a parent's children |
| `s<section>` | the section | the content view |
| `p<node>` | each node of the path, root to page | the content view |
| `dq` | pages with listings that cannot be named exactly (deeper `tree` fetches, layout query blocks) | while rendering |
| `r<object>`, `rl<node>` | pages related to an object or node | extensions only, through `ezpHttpCacheListener::addTags()` |

`ezpHttpCacheListener::tags()` builds the first group; templates add more while they render.

## How xkey uses them

The xkey vmod reads the response header named **`xkey`** of every object Varnish stores and keeps an index from each
tag to the objects that carry it. Nothing has to be written in VCL for that; `import xkey;` is enough. A purge then
calls:

- `xkey.purge("c57 l2")`: every object carrying `c57` or `l2` is removed at once;
- `xkey.softpurge("c57 l2")`: the same objects are marked expired but stay usable within their grace, so the next
  visitor is answered at once while a fresh copy is fetched.

Both return the number of objects they touched, which the reference VCL puts in the answer: `200 Purged 3 objects`.

The tags remain in the stored object's headers. The reference VCL removes the `xkey` header in `vcl_deliver` for
every client outside the `debuggers` ACL ([Security](security.md)).

## What a change purges

`exp_proxy_purge` sends the tags the kernel would purge in its own HTTP cache (`[GeneralSettings] ChangePurges=inherit`
follows `httpcache.ini ContentChangePurges`):

| `ContentChangePurges` | A publish of object 57 at node 62 purges, for example |
|---|---|
| `all` (the default) | `ez-all`: every page in Varnish |
| `tags` | `l<node> pl<node> rl<node>` for every node the kernel's Smart View Cache Clear names (node 62, its parent, related nodes), `c57 r57`, and `dq` |

`all` is safe and simple: any change empties the cache (the kernel's own HTTP cache too), and each page is rendered
once more on its next request. `tags` keeps the rest of the site cached and is for installations whose templates do not read
content in ways the tags cannot see ([The role-aware HTTP cache](../../bc/6.0/httpcache.md#when-pages-are-purged)).

## Other header names

| `TagHeader` | For | In Varnish |
|---|---|---|
| `xkey` | Varnish with the xkey vmod | indexed directly |
| `Surrogate-Key` | Fastly, or Varnish setups that copy it | copy it to `xkey` in `vcl_backend_response` (commented block in the reference VCL) |
| `Cache-Tag` | Cloudflare (purge by tag) | comma-separated: copy with `regsuball(beresp.http.Cache-Tag, ",", " ")` |

One installation sends one header. When Cloudflare purges by tag and Varnish sits behind it, send `Cache-Tag` and
copy it to `xkey` in Varnish ([Cloudflare in front of Varnish](cloudflare-in-front-of-varnish.md)).

## Tags of your own

An extension that renders something the standard tags do not describe tags the page while it renders:

```php
ezpHttpCacheListener::addTags( array( 'r' . $objectID ) );
```

and purges it through the kernel (`ezpHttpCacheListener` purges its own copies) and through
`ext:exp_proxy_purge:purge --tag=r57` for Varnish.

## Related pages

- [httpcache.ini for Varnish](httpcache-ini-settings.md)
- [Purging: tags, URLs and bans](purging-tags-urls-and-bans.md)
- [Cache control from the console](../../bc/6.0/cache-console.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../help/partners/partners-start-here.md) and [How to apply](../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
