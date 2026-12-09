---
title: The PHP fallback
audience: admin, website-creator, hosting
category: hosting
order: 66
summary: Why a React site never shows an error because of Node.js - every page the service declines, cannot render in time or cannot reach is served by the PHP media design, how that works and how to see it.
keywords: fallback, php-fallback, PHP media, safety net, Node down, declined, pass, 501, 502, 503, timeout, X-Accel-Redirect, @exp_ssr_php, design chain, react_media empty
type: help
---
# The PHP fallback

A React site has a safety net: the PHP media design. Every page has two ways to be drawn, and the visitor always gets
one of them.

## When PHP answers

| Situation | What happens |
|---|---|
| The service declines the page (`X-Exp-SSR: pass`, status 501) | the front serves the PHP page |
| The render fails (503) | the front serves the PHP page |
| A page without a cached copy takes longer than 3.5 s | PHP answers this visitor; the render goes on and serves the next one |
| The service is down (connection refused) or does not answer in time | the front serves the PHP page |
| A form post, or `X-Exp-SSR: off` | PHP directly, Node is not asked |

The answer header says `X-Exp-Render: php-fallback`.

## Why it looks the same

The design `react_media` has no templates of its own. When PHP draws a page in a React siteaccess, the design chain
(`react_media`, then `media`, `ezwebin`, `standard`, `base`) falls through to media's templates. React copies media's
markup and stylesheets, so the two are the same page.

## What the fallback does not cover

- If PHP itself fails, the site's normal error handling applies, as on any PHP site.
- A page the service already rendered with a mistake is not "fallen back": hold it back with `holdAliases`
  ([hold back a page](hold-back-a-page.md)).

## Test it

Stop the service for a moment and open a page: it answers 200 with `php-fallback`. vcc or systemd start the service
again.

## Related pages

- [The Node.js service is down](node-service-is-down.md)
- [Render time limits](render-time-limits.md)
