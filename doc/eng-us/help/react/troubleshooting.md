---
title: Troubleshooting a React site
audience: admin, website-creator, editor, hosting
category: support
order: 90
summary: Symptoms on a React site with their cause and fix - php-fallback everywhere or on one page, 429 "One moment, please", a stale page, a page that changes every reload, editing in place that does not save, a slow first visit, a missing menu entry, the service not starting.
keywords: troubleshooting, problems, php-fallback, 429, One moment, please, stale page, old page, service worker, inline editing, 405, slow, menu missing, service down, health, render-failed, symptoms
type: help
---
# Troubleshooting a React site

| Symptom | Likely cause | Where to look |
|---|---|---|
| Every page says `php-fallback` | the service is down, not routed, or the API is off for the siteaccess | [The Node.js service is down](node-service-is-down.md) |
| One page says `php-fallback` | the page type, a block or the address is not React's (yet) | [A page shows php-fallback](page-shows-php-fallback.md) |
| "One moment, please" (status 429) | the request shield's browser check: normal before sign-in and registration | [The browser check](the-browser-check-one-moment-please.md) |
| A published change does not show | webhook missing, renders failing, browser cache or service worker | [A page is stale after publishing](stale-page-after-publishing.md) |
| A page looks old for a reload or two after a deploy, with no `X-Exp-Render` in the browser | media's service worker answered | [The service worker](the-service-worker.md) |
| Editing in place does not save | the shield refuses the POST to the API, or the session has no form token | [Editing in place does not save](inline-editing-does-not-save.md) |
| The first visit to a page is slow, or shows `php-fallback` once | no cached copy yet: the render took longer than 3.5 s | [Render time limits](render-time-limits.md) |
| A new menu entry does not appear | the menus' node ids are written by `exp:react:config` | [Menus and footer](menus-and-footer.md) |
| A page differs from media | a known difference, or a defect | [Compare React and media](compare-react-and-media.md), then [hold it back](hold-back-a-page.md) |
| The page has no interactive menu | the browser bundle is missing (`"client":false` in the health check) | rebuild or reinstall `ssr/dist` ([the prebuilt bundle](the-prebuilt-ssr-bundle.md)) |
| Everyone in one office gets 429 | the shield sees one address for all | [Request shield troubleshooting](../request-shield/troubleshooting.md) |

## The three first commands

```bash
curl -sI https://www.example.com/react/<address> | grep -i '^x-exp'     # who answered, from which cache
curl -s http://127.0.0.1:7390/_ssr/health                              # is the service up, what does it count
curl -sI http://127.0.0.1:7390/react/<address> | grep -i '^x-exp-ssr'  # why the service declines a page
```

## Related pages

- [Health check and logs](health-check-and-logs.md)
- [FAQ](faq.md)
