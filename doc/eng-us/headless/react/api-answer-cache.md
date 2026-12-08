# The API answer cache (in process or Valkey)
> Exponential React · developer and operations guide · [All pages](README.md)

The second cache of the SSR service: it keeps the answers of GraphQL queries, so a page that is not in the page cache
is rendered mostly from answers other pages already fetched. This page explains what is kept, the keys, the two
stores, and how to read its counters. The code is `ssr/src/apicache.ts`.

## Where it sits

`cachingFetch()` is the `fetch` of `@exponentialcms/client`, so every query of every render goes through it:

```ts
const client = makeClient(config, apiStore ? cachingFetch({ store: apiStore, ttlSeconds: apiCache.ttlSeconds, stats: apiStats }) : undefined);
```

A page needs two to four queries. The menus, the site information, the footer links and the shared header and footer
layout are the same for every page; with the answer cache only the page's own node and layout go to the API.

## What is kept

Only anonymous, successful, read-only answers. `cacheKey()` returns no key (the request goes straight to the API and
counts as `bypassed`) for:

- a method other than `GET` or `POST`, or a `POST` without a string body (files);
- a request with an `Authorization` or `Cookie` header (a public read key, a session);
- a mutation (`isMutationDocument()`).

`cacheable()` keeps only status 200 with `data` and no `errors`. The key is the SHA-256 of method, address,
`X-Siteaccess`, `Accept-Language` and the exact JSON body (query, variables, operation). Requests for the same key at
the same time share one API call.

The kept answer has its body and four headers: `Content-Type`, `X-Exponential-Cache-Tags`, `X-GraphQL-Schema`,
`X-Request-Id`. A cached answer is given back with `X-Exp-SSR-API-Cache: HIT`.

## The two stores

| Store | When | Shared |
|---|---|---|
| in process (`MemoryStore`, 5000 entries, oldest dropped) | `EXP_SSR_VALKEY_URL` not set | no |
| Valkey or Redis (`ValkeyStore`) | `EXP_SSR_VALKEY_URL` set | by every service with the same address and key prefix, on every node |

Keys in Valkey:

```text
<prefix>a:<sha-256>   the answer, as JSON, with an expiry (EX <ttl>)
<prefix>t:<tag>       the set of answer keys that carry the tag, with the same expiry
```

The prefix defaults to `expssr:<siteaccess>:`; give every site its own (`EXP_SSR_VALKEY_PREFIX`).

Supported addresses: `redis://[user:password@]host[:port][/db]`, `rediss://` with TLS, `valkey://`, `valkeys://`,
and `unix:///path/to/socket?db=N`. When Valkey cannot be reached the store answers "not cached" quickly and the page is
rendered from the API; an outage never fails a page, it shows as `storeErrors`.

## Lifetime and purges

| Variable | Default |
|---|---|
| `EXP_SSR_API_CACHE` | `on` (`off`, `0`, `false`, `disabled` switch it off) |
| `EXP_SSR_API_CACHE_TTL` | `3600` when `EXP_SSR_WEBHOOK_SECRET` is set, else `60` |

With the kernel's webhook every publish drops the answers that carry the stale tags, so a long lifetime is safe.
Without it, answers live 60 seconds. A purge drops answers first, then marks pages; see
[Purging with the kernel's webhooks](purging-and-webhooks.md).

## Counters

```bash
curl -s http://127.0.0.1:7390/_ssr/health
```

```json
"apiCache":{"store":"valkey","ttl":3600,"entries":412,"hits":9120,"misses":603,"bypassed":0,"stored":598,"storeErrors":0}
```

| Counter | Meaning |
|---|---|
| `hits`, `misses` | answers from the store, answers fetched |
| `bypassed` | requests never cacheable (a key, a cookie, a mutation) |
| `stored` | answers written to the store |
| `storeErrors` | the store could not be read or written |

## The public read key and this cache

A public read key (`EXP_SSR_API_KEY`) is sent as `Authorization: Bearer expk_...`, so every query bypasses this
cache. Weigh the two: the key raises the API's limit for the service, the cache lowers the number of requests. With
Valkey and the webhook, the cache alone usually keeps the service far below the anonymous limit.

## See also

- [The page cache](page-cache.md)
- [Several web nodes](several-web-nodes.md)
- [The public read key](public-read-key.md)
- [Cache tags and invalidation](../caching.md)
