# The page cache of the SSR service
> Exponential React · developer and operations guide · [All pages](README.md)

What the service keeps of a rendered page, how long a copy counts as fresh, what a visitor gets when it is old or
missing, and how the cache survives a restart. Everything here is in `ssr/src/server.ts`.

## The three states

Every rendered answer carries `X-Exp-SSR-Cache`:

| State | Meaning | The visitor waits for |
|---|---|---|
| `HIT` | a copy younger than `EXP_SSR_CACHE_TTL` (60 s) | nothing |
| `STALE` | an older copy, at any age; one background render refreshes it | nothing |
| `MISS` | no copy: rendered now | the render, at most `EXP_SSR_RENDER_WAIT_MS` (3500 ms) |
| `BYPASS` | a page drawn for one session (sign-in, profile ...), never kept | the render |

The last good copy is served at any age: stale-while-revalidate and stale-if-error without an upper bound. A visitor
never waits for the API when a copy exists.

## One render per address

`render(alias)` keeps a map of renders in flight (`inflight`). Concurrent requests for the same address share one
render; the API sees one set of queries, not one per visitor.

## What an entry holds

```ts
interface Entry {
  at: number;          // when it was rendered (0: marked out of date by a purge)
  html?: string;       // the document
  tags?: string[];     // the cache tags of everything the page showed
  language?: string;   // Content-Language
  pass?: string;       // a decision to leave the page to PHP, with its reason
  redirect?: string;   // the Location of a page media redirects
  status?: number;     // an error page's status (404)
}
```

Decisions are cached as well: a declined page and an author page's redirect are kept like a rendered page.

## Size and persistence

- At most 2000 entries (`MAX_ENTRIES`); beyond that the oldest is dropped.
- Every good render is written as a JSON file to `EXP_SSR_CACHE_DIR` (default `var/react-ssr-cache` of the
  installation; the file name is the SHA-1 of `<siteaccess>|<alias>`) and read back at start (`restoreCache()`), so a
  restarted service answers from its last copies at once. The start log line says how many it `restored`.
- Error pages (status other than 200) stay in memory only: any address can ask for one, and the folder must not grow
  with them.

## Search pages

The search page has a cache of its own: in memory only, at most 200 searches (`SEARCH_MAX`), fresh for
`EXP_SSR_CACHE_TTL`, never written to disk, never warmed, emptied by every purge. An expired search is rendered again
while the visitor waits, as media's search page is never cached either.

## Answers to the browser

| Answer | `Cache-Control` |
|---|---|
| page, anonymous visitor | `public, max-age=60` |
| page, visitor with a session cookie (`eZSESSID...`, `is_logged_in`) | `private, no-store` |
| redirect (302), anonymous | `public, max-age=300` |
| error page (404) | `no-cache, must-revalidate` with `Expires` in the past and `Pragma: no-cache`, as media sends it |
| decline, health, purge | `no-store` |

Signed-in visitors get the same cached public page (the service reads the API anonymously), marked private.

## Measuring

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exp-ssr-cache'
curl -s http://127.0.0.1:7390/_ssr/health        # "cached": number of pages in memory
```

## Settings

| Variable | Default | Effect |
|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | seconds a copy is fresh |
| `EXP_SSR_CACHE_DIR` | `<installation>/var/react-ssr-cache` | where copies are written and restored from |
| `EXP_SSR_CACHE_STALE` | `600` | read; copies are served stale at any age in this build |

Point `EXP_SSR_CACHE_DIR` to a scratch folder for a local test service, so it does not restore the installation's
copies.

## See also

- [The render cap](render-wait-cap.md)
- [The warm-up crawl](warm-up.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [Stale or old pages](stale-pages.md)
- [Cache tags and invalidation](../caching.md)
