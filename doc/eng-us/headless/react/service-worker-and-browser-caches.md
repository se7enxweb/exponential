# The service worker, browser and CDN caches

> Exponential React · developer and operations guide · [All pages](README.md)

Between a publish and a visitor's screen there can be up to five caches: the kernel's API response cache, the SSR
service's API answer cache, its page cache, a CDN or front cache, and the browser with media's service worker. This
page covers the last two: the HTTP headers the service sends, how a CDN can purge by tag, and how media's service
worker interacts with React pages.

## What the service sends

| Answer | `Cache-Control` | Other headers |
|---|---|---|
| React page, anonymous visitor | `public, max-age=60` | `X-Exponential-Cache-Tags`, `Content-Language` |
| React page, visitor with a session cookie (`eZSESSID...` or `is_logged_in`) | `private, no-store` | |
| Page drawn for one session (sign-in, profile, basket ...) | `private, no-store` | `X-Exp-SSR-Cache: BYPASS`, the kernel's `Set-Cookie` |
| Error page (404 and the like) | `no-cache, must-revalidate` | `Expires: Mon, 26 Jul 1997 05:00:00 GMT`, `Pragma: no-cache`, as media sends it |
| Redirect (302, for example an author page) | `public, max-age=300`, `private, no-store` with a session | `Location` |
| Browser bundle below `<prefix>/_ssr/assets/` | `public, max-age=31536000, immutable` | the file names carry a content hash |
| Declined page, health, purge, webhook | `no-store` | |

## A CDN or front cache

- Key the cache on the full URL and the session cookies, or bypass it for requests with `eZSESSID*` or
  `is_logged_in`; the service already marks those answers `private`.
- Purge by `X-Exponential-Cache-Tags`: every React page lists the API cache tags of everything it showed. The same
  tags arrive in the kernel's webhooks (`purgeTags`), so one receiver can purge the CDN and call the service's
  `POST /_ssr/purge`.
- Never let a front cache keep the answers of the prefix under the same key as the PHP answers of the same URL:
  vcc's nginx route sets `proxy_cache off` for the Node location for exactly this reason (a request with
  `X-Exp-SSR: off` must get PHP).

## Media's service worker

The PHP media design registers a service worker for anonymous visitors (`pagelayout/script_bottom.tpl` prints
`exp-service-worker.js`, which registers `/index.js`, falling back to `/sw.js` on older installations, after the
page's load, and stays away when a session cookie is present).

React pages link media's stylesheets and its first head script (the color mode guard), not the scripts at the end of
media's page, so they do not register the worker. A worker is registered per origin and scope, though: a visitor who
once saw any PHP page of the site (a page React declines, a form answer) may have it, and it can then answer
navigations to React pages too.

Symptoms of the worker answering:

- a page looks old for a reload or two after a deploy, in one browser only;
- the browser's network panel shows no `X-Exp-Render` header for the document (the answer came from the worker).

How to rule it out:

```bash
curl -sI https://www.example.com/react/ | grep -i '^x-exp'     # curl never involves a worker
```

In the browser: DevTools, Application, Service workers, then "Bypass for network" or "Unregister". The screenshot
comparison of `exp:react:parity --screens` runs with service workers blocked (`serviceWorkers: 'block'` in
`ssr/scripts/screens.mjs`), so it always compares what the server sends.

## Which cache answered?

| Observation | Cache | Next step |
|---|---|---|
| `X-Exp-SSR-Cache: HIT` with old content | page cache, purge missing | is the webhook registered, `webhook: true` in health? |
| `STALE` for a long time | page cache, renders fail | `render-failed` lines in the log |
| no `X-Exp-Render` in DevTools | service worker or browser cache | bypass the worker, hard reload |
| `X-Exp-Render: php-fallback` | none: PHP answered | [Why did PHP answer?](why-php-answered.md) |
| old content in `curl` and in the API | kernel cache | clear the kernel caches, then purge the service |

## See also

- [Stale or old pages](stale-pages.md)
- [The page cache of the SSR service](page-cache.md)
- [Purging with the kernel's webhooks](purging-and-webhooks.md)
- [Reference: HTTP headers](reference-http-headers.md)
- [Cache tags and invalidation](../caching.md)
