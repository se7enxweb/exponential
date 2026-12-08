---
title: SSR service settings
audience: admin, hosting
category: hosting
order: 64
summary: Every environment variable of the SSR service with its default - address, site, siteaccess, prefix, API, timeouts, log, keys, page cache, warm-up, API answer cache, Valkey and webhook - and where to set them for vcc and systemd.
keywords: environment variables, EXP_SSR_LISTEN, EXP_SSR_ALLOW_PUBLIC, EXP_SSR_SITE_URL, EXP_SSR_API_URL, EXP_SSR_SITEACCESS, EXP_SSR_PATH_PREFIX, EXP_SSR_API_TIMEOUT_MS, EXP_SSR_HEAD_TIMEOUT_MS, EXP_SSR_RENDER_WAIT_MS, EXP_SSR_LOG, EXP_SSR_API_KEY, EXP_SSR_SITE_CONFIG, EXP_SSR_SELF_KEY_FILE, EXP_SSR_CACHE_TTL, EXP_SSR_CACHE_DIR, EXP_SSR_REWARM_SECONDS, EXP_SSR_FRONT_SECONDS, EXP_SSR_WARM, EXP_SSR_API_CACHE, EXP_SSR_VALKEY_URL, EXP_SSR_VALKEY_PREFIX, EXP_SSR_API_CACHE_TTL, EXP_SSR_WEBHOOK_SECRET
type: help
---
# SSR service settings

The service reads its settings from the environment when it starts: change one and restart the service. With systemd
they live in `/etc/exp-react-ssr/<site user>.env`; with vcc in the service environment vcc keeps for the site.

## The service

| Variable | Default | Meaning |
|---|---|---|
| `EXP_SSR_LISTEN` | `127.0.0.1:7390` | address and port; a non-loopback address is refused unless `EXP_SSR_ALLOW_PUBLIC=1` |
| `EXP_SSR_ALLOW_PUBLIC` | unset | `1` allows a private-network address (several web nodes); keep it closed to the outside |
| `EXP_SSR_SITE_URL` | required | the site's origin, for example `https://www.example.com`, no path |
| `EXP_SSR_API_URL` | the site URL | where the GraphQL API is reached |
| `EXP_SSR_SITEACCESS` | `react` | the siteaccess the pages are rendered in |
| `EXP_SSR_PATH_PREFIX` | none | the siteaccess's prefix; `react`, `/react` and `/react/` all mean `/react` |
| `EXP_SSR_LOG` | stdout | a log file, one JSON line per request |
| `EXP_SSR_API_KEY` | none | a public read key ([the public read key](public-read-key.md)) |
| `EXP_SSR_SITE_CONFIG` | `ssr/site.config.json` | another site settings file |
| `EXP_SSR_SELF_KEY_FILE` | `var/request-shield/cache/self.key` | the request shield's key for signing the service's own requests |

## Time limits

| Variable | Default | Meaning |
|---|---|---|
| `EXP_SSR_API_TIMEOUT_MS` | `4000` | the longest an API answer may take |
| `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` | the longest reading media's page head may take |
| `EXP_SSR_RENDER_WAIT_MS` | `3500` | how long a visitor waits for a page without a cached copy; then PHP answers |

## The page cache and warm-up

| Variable | Default | Meaning |
|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | seconds a rendered page is fresh |
| `EXP_SSR_CACHE_DIR` | `var/react-ssr-cache` | where rendered pages are kept and restored from at start |
| `EXP_SSR_REWARM_SECONDS` | `1800` | how often the warm-up renders the known pages again |
| `EXP_SSR_FRONT_SECONDS` | `60` | how often the front page is rendered again |
| `EXP_SSR_WARM` | on | `off`: no warm-up (a test instance) |

## The API answer cache and purges

| Variable | Default | Meaning |
|---|---|---|
| `EXP_SSR_API_CACHE` | `on` | `off` sends every query to the API |
| `EXP_SSR_VALKEY_URL` | none (in the process) | `redis://`, `rediss://`, `valkey://`, `valkeys://` or `unix:///path?db=N` |
| `EXP_SSR_VALKEY_PREFIX` | `expssr:<siteaccess>:` | the key prefix; one per site |
| `EXP_SSR_API_CACHE_TTL` | `3600` with a webhook secret, else `60` | seconds an answer is kept unless purged |
| `EXP_SSR_WEBHOOK_SECRET` | none | switches on `POST /_ssr/webhook` ([purging with the webhook](purging-with-the-webhook.md)) |

## systemd only

`EXP_SSR_NODE` (the Node.js binary, default `node`) and `EXP_SSR_ENTRY` (the built `ssr/dist/server.js`).

## Related pages

- [The file site.config.json](site-config-json.md): the settings the service reads at run time
