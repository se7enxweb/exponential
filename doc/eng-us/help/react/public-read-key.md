---
title: The public read key for the SSR service
audience: admin, hosting
category: hosting
order: 83
summary: Give the SSR service a rate limit of its own with a public read key - exp:graphql:public-key with dry run, apply, list and revoke - put it in EXP_SSR_API_KEY, and weigh it against the API answer cache, which it bypasses.
keywords: public read key, exp:graphql:public-key, EXP_SSR_API_KEY, rate limit, RateLimitPublicKey, graphql.ini, read-only, expk_, --apply, --list, --revoke, --new, --days, bypassed, API answer cache
type: help
---
# The public read key for the SSR service

The API limits anonymous requests per IP address. All of the service's requests come from the server itself, so a busy
site can reach that limit. A **public read key** gives the service a limit of its own (`RateLimitPublicKey` in
`graphql.ini`).

## Make the key

```bash
./console exp:graphql:public-key --siteaccess=react                 # what would be made
./console exp:graphql:public-key --siteaccess=react --apply         # make it; the token is shown once
./console exp:graphql:public-key --list
./console exp:graphql:public-key --revoke=expk_4f2a9c1d7e3b --apply
```

The command makes a read-only role, group and user, limited to the siteaccesses you name. `--new` makes a second key
although one exists, `--days` sets its lifetime.

## Give it to the service

```bash
# /etc/exp-react-ssr/<site user>.env, or the service environment in vcc
EXP_SSR_API_KEY=expk_...
```

Restart the service. Keep the token out of repositories and never put it in the browser bundle.

## Weigh it first

Requests with a key are **not** taken from the API answer cache (they show as `bypassed` in `/_ssr/health`). With the
webhook and Valkey, the answer cache alone usually keeps the service far below the anonymous limit. Look at the
counters before adding a key.

## Related pages

- [The API answer cache and Valkey](the-api-answer-cache-and-valkey.md)
- [Security of the SSR service](security-of-the-ssr-service.md)
