# The warm-up crawl
> Exponential React · developer and operations guide · [All pages](README.md)

Why visitors rarely see `X-Exp-SSR-Cache: MISS`: the service renders pages before anyone asks for them. This page
explains what the warm-up crawls, how often, how it limits its load, and how to switch it off for a test instance.

## What it does

`warmUp()` in `ssr/src/server.ts`:

1. renders the front page of the siteaccess when it needs a render;
2. collects every address the front page links to inside the prefix (menus, lists, footer), plus every address the
   page cache already knows;
3. renders those that need it with **two workers** at a time, adding the addresses each new page links to, up to the
   page cache's 2000 entries;
4. logs one line when done:

```json
{"time":"2026-12-08T10:00:00.000Z","event":"warm","pages":184,"rendered":12,"cached":184,"ms":9312}
```

A page needs a render when it has no copy, was marked by a purge (`at` is 0), or is older than one re-warm period.

## When it runs

| Trigger | What |
|---|---|
| start (`listening`) | right after the cache copies are restored: only pages without a fresh copy are rendered |
| every `EXP_SSR_REWARM_SECONDS` (1800) | the known addresses again |
| every `EXP_SSR_FRONT_SECONDS` (60) | the front page alone, whatever else happens |
| after a purge | the marked pages, two at a time; a purge during a round triggers one more round 5 s later |

Only one round runs at a time (`warming`).

## What it never crawls

Addresses of modules and system views, which the service mostly hands to PHP and which would cost API requests for
nothing:

```ts
const NOT_CRAWLED = /^(content|tags|user|shop|notification|ezinfo|layout|search|explayouts_ui_api|graphql|api)(\/|$)/;
```

Also skipped: addresses with view parameters, the search page, the service's own `_ssr` paths, and anything that
looks like a file (`.pdf`, `.jpg` ...). Error pages are not kept warm.

## Cost

Each render costs the API two to four queries; with the API answer cache most of them (menus, site information,
footer links, the shared header and footer layout) are hits. On a site of a few hundred pages a full round is a few
hundred queries every 30 minutes, spread over two workers.

## Switching it off

```bash
EXP_SSR_WARM=off node ssr/dist/server.js
```

`EXP_SSR_WARM=off` disables the start round, the periodic rounds and the front page timer; the service renders only
the pages it is asked for. Use it for a test instance next to a live one, for parity runs that must not load the API,
and for local development.

## Tuning

- A site that changes rarely, with the kernel's webhook registered: keep the defaults; purges re-render what changed.
- A large site: raise `EXP_SSR_REWARM_SECONDS` to lower the background load; the page cache still serves stale
  copies at once.
- A front page with time-dependent blocks: lower `EXP_SSR_FRONT_SECONDS`.

## See also

- [The page cache](page-cache.md)
- [The API answer cache](api-answer-cache.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [Reference: log events](reference-log-events.md)
