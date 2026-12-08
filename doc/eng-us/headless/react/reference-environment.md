# Reference: environment variables

> Exponential React · developer and operations guide · [All pages](README.md)

Every environment variable the SSR service of `react_media` reads, with its default as the code of
`sevenx_themes_react` 0.0.1.5 has it, and where it is read. Variables are read once at start: change one, then restart
the service. With systemd they live in `/etc/exp-react-ssr/<site user>.env`; with vcc pass them with
`vcc node enable <site> --env=NAME=value,...` (vcc sets the first five rows itself).

## The service

| Variable | Default | Read in | Meaning |
|---|---|---|---|
| `EXP_SSR_LISTEN` | `127.0.0.1:7390` | `lib.ts readConfig()` | `host:port` (IPv6 as `[::1]:7390`); a host that is not loopback is refused at start |
| `EXP_SSR_SITE_URL` | required | `readConfig()` | the site's origin, `https://www.example.com`, no path |
| `EXP_SSR_SITEACCESS` | `react` | `readConfig()` | the siteaccess the pages are rendered in, sent as `X-Siteaccess` |
| `EXP_SSR_PATH_PREFIX` | empty | `readConfig()` | the siteaccess's URI prefix; `react`, `/react` and `/react/` all mean `/react`; empty for a host-matched siteaccess at the root |
| `EXP_SSR_ALLOW_PUBLIC` | unset | `readConfig()` | `1` allows a non-loopback `EXP_SSR_LISTEN` (private network, container) |
| `EXP_SSR_API_URL` | the site URL | `readConfig()` | where `/api/graphql` is reached |
| `EXP_SSR_API_TIMEOUT_MS` | `4000` | `readConfig()` | the longest one API call or session end point call may take |
| `EXP_SSR_API_KEY` | none | `readConfig()` | a public read key, sent as `Authorization: Bearer ...` |
| `EXP_SSR_LOG` | standard output | `readConfig()` | a log file, one JSON line per request or event |
| `EXP_SSR_SITE_CONFIG` | `ssr/site.config.json` | `siteconfig.ts` | another site settings file |
| `EXP_SSR_SELF_KEY_FILE` | `<installation>/var/request-shield/cache/self.key` | `selfsign.ts` | the request shield's key for `X-Exp-Self` |

## Rendering and the page cache

| Variable | Default | Read in | Meaning |
|---|---|---|---|
| `EXP_SSR_CACHE_TTL` | `60` | `server.ts` | seconds a page copy is fresh (`HIT`); also the freshness of search pages |
| `EXP_SSR_CACHE_STALE` | `600` | `server.ts` | read into `STALE_MS`; a stale copy is served at any age in this build |
| `EXP_SSR_RENDER_WAIT_MS` | `3500` | `server.ts` | how long a request for a page without any copy waits for its render; then PHP answers (`render takes longer than ... ms`) and the render goes on |
| `EXP_SSR_HEAD_TIMEOUT_MS` | `3000` | `server.ts` | how long the read of media's page head may take; the last good head is reused on failure |
| `EXP_SSR_CACHE_DIR` | `<installation>/var/react-ssr-cache` | `server.ts` | where good renders are written and restored from at start |
| `EXP_SSR_WARM` | on | `server.ts` | `off`: no warm-up crawl and no front page timer (a test instance) |
| `EXP_SSR_REWARM_SECONDS` | `1800` | `server.ts` | the period of the warm-up crawl |
| `EXP_SSR_FRONT_SECONDS` | `60` | `server.ts` | how often the front page is rendered again |

## The API answer cache and purges

| Variable | Default | Read in | Meaning |
|---|---|---|---|
| `EXP_SSR_API_CACHE` | `on` | `apicache.ts readApiCacheConfig()` | `off`, `0`, `false` or `disabled` sends every query to the API |
| `EXP_SSR_VALKEY_URL` | none: in process | `readApiCacheConfig()` | `redis://`, `rediss://`, `valkey://`, `valkeys://` or `unix:///path?db=N` |
| `EXP_SSR_VALKEY_PREFIX` | `expssr:<siteaccess>:` | `readApiCacheConfig()` | key prefix; give each site its own |
| `EXP_SSR_API_CACHE_TTL` | `3600` with a webhook secret, else `60` | `readApiCacheConfig()` | seconds an answer is kept unless purged sooner |
| `EXP_SSR_WEBHOOK_SECRET` | none | `server.ts`, `apicache.ts` | the signing secret of the kernel's webhook end point; switches on `POST /_ssr/webhook` |

## Outside the service

| Variable | Read by | Meaning |
|---|---|---|
| `EXP_SSR_NODE` | the systemd unit `exp-react-ssr@.service` | the Node.js binary (default `node`) |
| `EXP_SSR_ENTRY` | the systemd unit | the built `ssr/dist/server.js` |
| `NODE_ENV` | Node.js | vcc's unit sets `production` |
| `EXP_REACT_SSR_NO_NPM` | the installer of the site package `sevenx_multisite_react` | `1` skips the npm build at install and uses the prebuilt release bundle |

## An example environment file

```bash
# /etc/exp-react-ssr/example.env
EXP_SSR_NODE=/usr/bin/node
EXP_SSR_ENTRY=/var/www/example/extension/sevenx_themes_react/ssr/dist/server.js
EXP_SSR_LISTEN=127.0.0.1:7390
EXP_SSR_SITE_URL=https://www.example.com
EXP_SSR_SITEACCESS=react
EXP_SSR_PATH_PREFIX=/react
EXP_SSR_LOG=/var/log/exp-react-ssr/example.log
EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0
EXP_SSR_WEBHOOK_SECRET=<the secret exp:graphql:webhooks showed once>
```

## See also

- [Reference: site.config.json keys](reference-site-config.md)
- [Performance tuning](performance-tuning.md)
- [Running the SSR service with systemd and nginx](running-with-systemd-and-nginx.md)
- [Running the SSR service with vcc](running-with-vcc.md)
