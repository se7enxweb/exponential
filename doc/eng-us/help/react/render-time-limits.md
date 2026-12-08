---
title: Render time limits
audience: admin, hosting
category: hosting
order: 67
summary: The time limits that keep a React site fast - 3.5 seconds for a page without a cached copy, 4 seconds for an API answer, 3 seconds for reading media's head, the front's own timeout - what each does when reached and when to change it.
keywords: render time, timeout, cap, EXP_SSR_RENDER_WAIT_MS, EXP_SSR_API_TIMEOUT_MS, EXP_SSR_HEAD_TIMEOUT_MS, render takes longer than 3500 ms, proxy_read_timeout, slow API, slow page, first visit
type: help
---
# Render time limits

A visitor never waits long for React. Several limits make sure of it.

| Limit | Default | When it is reached |
|---|---|---|
| A page without a cached copy (`EXP_SSR_RENDER_WAIT_MS`) | 3500 ms | PHP answers this visitor (`render takes longer than 3500 ms`); the render goes on, and its result serves the next visitors |
| An API answer (`EXP_SSR_API_TIMEOUT_MS`) | 4000 ms | the render fails; PHP answers |
| Reading media's page head (`EXP_SSR_HEAD_TIMEOUT_MS`) | 3000 ms | the last good head is used, else PHP answers |
| The front's wait for Node | yours: for example `proxy_read_timeout 5s` in nginx, `timeout` in the Velocity node module | the front serves PHP |

A page with a cached copy is never held up: the copy is sent at once, even when it is old, and one render refreshes it
in the background.

## When the cap is reached often

The log shows `"pass":"render takes longer than 3500 ms"`. Usually it is the first visit after a restart or a purge,
and it disappears once the warm-up has run. If it stays:

- check the API's speed (the kernel's own page time, the database);
- use the API answer cache, ideally shared in Valkey ([the API answer cache](the-api-answer-cache-and-valkey.md));
- raise the limit only together with the front's timeout, which must stay longer than the service's.

## Related pages

- [The PHP fallback](the-php-fallback.md)
- [SSR service settings](ssr-service-settings.md)
