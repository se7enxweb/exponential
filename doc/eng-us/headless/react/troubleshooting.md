# Troubleshooting: symptoms and fixes

> Exponential React · developer and operations guide · [All pages](README.md)

Most questions about a `react_media` site have a short answer in the headers of one request. This page starts with the
three commands that answer most of them, then lists symptoms with their usual cause and the fix.

## Three commands first

```bash
# 1. Who answered, from which cache?
curl -sI https://www.example.com/react/recipes | grep -iE '^(x-exp-render|x-exp-ssr-cache|x-request-id|cache-control)'
# 2. Why does the service decline it? (on the node, straight to the service)
curl -sI http://127.0.0.1:7390/react/recipes | grep -iE '^(x-exp-ssr|x-exp-ssr-reason)'
# 3. Is the service well?
curl -s http://127.0.0.1:7390/_ssr/health
```

## Symptoms

| Symptom | Usual cause | Fix |
|---|---|---|
| Every page `php-fallback`, the service answers 501 `outside prefix` | `EXP_SSR_PATH_PREFIX` differs from the siteaccess's URI prefix | set it to the prefix the front routes (`/react`), restart |
| Every page `php-fallback`, `curl` to the service is refused | the service is down or listens elsewhere | `systemctl status exp-react-ssr@<user>` or `vcc node status`; check `EXP_SSR_LISTEN` |
| The service does not start: `EXP_SSR_LISTEN: ... is not a loopback address` | a public address without `EXP_SSR_ALLOW_PUBLIC=1` | listen on 127.0.0.1, or set the flag for a private address only |
| The service does not start: `EXP_SSR_SITE_URL must be the origin of the site` | a path or trailing text in the URL | `https://www.example.com` only |
| Many pages `error` (503) | the API is unreachable or slow, or answers errors | `render-failed` lines in the log; test the API with `curl` and `X-Siteaccess` |
| Reason `media head unavailable: ...` | the PHP page head could not be read within `EXP_SSR_HEAD_TIMEOUT_MS` and no earlier head is kept | check that PHP answers `X-Exp-SSR: off` requests for the prefix; check the request shield key |
| Reason `render takes longer than 3500 ms` | a first render of a page without a copy took longer than `EXP_SSR_RENDER_WAIT_MS` | normal on a cold start; the next visitor gets React. Raise the value on a slow API |
| Reason `not ported: <class>` or `block not ported: ...` | the page needs a component React does not have | expected; port it or leave it to PHP ([Porting a page type](porting-overview.md)) |
| Reason `switched off: <class>`, `module switched off`, `held back: ...` | `site.config.json` switches | see [The switches](switches.md) |
| Reason `no content at the address (view.resolve unavailable)` | the feature set `view` is off for the siteaccess | `EnabledSetList[]=view` in its `rest.ini` ([Reference: INI settings](reference-ini-settings.md)) |
| Reason `no accountForms`, `session end point 404` | GraphQL is off for the siteaccess, or the kernel predates the account forms | `./console exp:graphql:enable --siteaccess=react --apply`; update the kernel |
| Reason `session end point 405` or `403` | the request shield or the kernel refused the session call | see [The request shield and the SSR service](request-shield-interplay.md) |
| Page renders, menus and the color switch do nothing | the browser bundle did not load: `client: false`, or `<prefix>/_ssr/assets/` not routed to the service | rebuild; check the front's route for `_ssr/` |
| Hydration warning `react_media: hydration ...` in the console | the browser's first render differs from the server's | [Hydration mismatches](hydration-mismatches.md) |
| An edit shows only after about a minute | page cache freshness (60 s) without the webhook | register the kernel's webhook |
| An old page in one browser only | media's service worker or the browser cache | [The service worker, browser and CDN caches](service-worker-and-browser-caches.md) |
| Inline editor: saving answers 405 | the shield's `EXP-POST` rule | allow `POST <prefix>/graphql/query` |
| After a Composer or xne update every page is PHP | `ssr/dist` was removed by the update and not put back | `./console exp:upgrade --stages=scripts` to see the step, then `--apply`; or build |
| The upgrade step is not listed at all | the extension is active only through one siteaccess's `ActiveAccessExtensions[]` | activate it in `ActiveExtensions[]` of `settings/override/site.ini.append.php` |

## Reading a failing render

```bash
grep '"event":"render-failed"' /var/log/exp-react-ssr/example.log | tail -3
# {"time":"...","event":"render-failed","path":"recipes","error":"..."}
```

Then send the failing query by hand with the siteaccess header:

```bash
curl -s https://www.example.com/api/graphql -H 'Content-Type: application/json' -H 'X-Siteaccess: react' \
  -d '{"query":"{ node(urlAlias: \"recipes\") { name classIdentifier } }"}'
```

`Cannot query field ...` means the class has no such field on this installation: the query of that class needs the
field removed, or a query of its own with a fallback.

## Running the service locally against the site

```bash
cd ssr && npm run build
EXP_SSR_LISTEN=127.0.0.1:7399 EXP_SSR_SITE_URL=https://www.example.com EXP_SSR_PATH_PREFIX=/react \
EXP_SSR_WARM=off EXP_SSR_CACHE_DIR=var/ssr-cache-test node dist/server.js
curl -sI http://127.0.0.1:7399/react/recipes
```

A separate `EXP_SSR_CACHE_DIR` keeps the test from restoring or overwriting the real service's copies.

## See also

- [Why did PHP answer?](why-php-answered.md)
- [Stale or old pages](stale-pages.md)
- [Reference: decline reasons](reference-decline-reasons.md)
- [The service log](logs.md)
- [FAQ](faq.md)
