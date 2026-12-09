# The public read key

> Exponential React · developer and operations guide · [All pages](README.md)

The GraphQL API limits anonymous requests per IP address. All requests of the SSR service come from one address
(127.0.0.1, or the node's own), so a busy site can reach that limit. A public read key gives the service a limit of its
own. This page shows how to make one, give it to the service, rotate it, and weigh it against the API answer cache.

## The limits

`settings/graphql.ini [GraphQLSettings]` of the kernel:

| Setting | Default | Counts |
|---|---|---|
| `RateLimitAnonymous` | `120` | anonymous requests per IP address in `RateLimitWindow` |
| `RateLimit` | `600` | one signed-in user or one personal API key |
| `RateLimitPublicKey` | `3000` | one public read key: it serves every visitor of a front end |
| `RateLimitWindow` | `60` | seconds |

A request over its limit gets `429` with `RATE_LIMITED` and `Retry-After`. Every answer carries
`X-RateLimit-Limit`, `X-RateLimit-Remaining` and `X-RateLimit-Reset`.

## Making the key

A public read key may only read (`graphql:read`), only in the siteaccesses it names, and its owner is a user that only
reads. The kernel makes all of it in one command (a dry run without `--apply`):

```bash
./console exp:graphql:public-key --siteaccess=react                  # what would be made
./console exp:graphql:public-key --siteaccess=react --apply          # make it; the token is shown once
./console exp:graphql:public-key --siteaccess=react --new --days=30 --apply   # a second key, 30 days
./console exp:graphql:public-key --list
./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply
```

The general key command can do the same: `./console exp:graphql:keys --create --public ...`
(see [API keys](../../guides/api-keys.md)).

## Giving it to the service

```bash
# /etc/exp-react-ssr/<site user>.env (systemd), or the service environment of vcc or Velocity
EXP_SSR_API_KEY=expk_...
```

With vcc, pass it once: `vcc node enable <site> --env=EXP_SSR_API_KEY=expk_...` (vcc keeps it for later enables).
Restart the service afterwards. `readConfig()` in `ssr/src/lib.ts` reads the variable and `makeClient()` in
`ssr/src/data.ts` passes it as `auth: apiKey(config.apiKey)`; `@exponentialcms/client` sends it as
`Authorization: Bearer expk_...`.

Keep the token out of repositories, images and the browser bundle. "Public" means it may only read public content,
not that it may be published.

## The key and the API answer cache

`cacheKey()` in `ssr/src/apicache.ts` never stores an answer to a request that carries `Authorization` or `Cookie`.
With `EXP_SSR_API_KEY` set, the page queries therefore bypass the API answer cache (in process or Valkey) and show up as
`bypassed` in `GET /_ssr/health`. The page cache is not affected.

| Choice | Helps with | Costs |
|---|---|---|
| API answer cache, no key | fewer API requests; a purge by webhook keeps it fresh | the service counts against the anonymous limit |
| Public read key | a limit of its own (3000 per minute by default) | every page render asks the API again |

On a site with the webhook and Valkey the answer cache alone usually keeps the service well below the anonymous
limit. Look at the counters before you add a key:

```bash
curl -s http://127.0.0.1:7390/_ssr/health | jq '.apiCache | {hits, misses, bypassed}'
```

## Renewing

Keys made with `--days` expire. Make the next key with `--new` before the old one ends, put it into the environment,
restart, then revoke the old one. Installations with central tooling can schedule this; the steps stay the same.

## See also

- [The request shield and the SSR service](request-shield-interplay.md)
- [Security model](security-model.md)
- [Authentication](../authentication.md)
- [CORS, rate limits and the request shield](../cors-rate-limits-and-shield.md)
- [Reference: environment variables](reference-environment.md)
