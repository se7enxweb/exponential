---
title: When your changes appear on a React site
audience: editor, admin
category: publishing
order: 32
summary: How long a published change takes to reach visitors of a React site - about a minute with the publish webhook, a few minutes without - why the old page is shown meanwhile, and what to do when a page stays old.
keywords: publish, publishing, delay, how long, cache, stale, old page, webhook, purge, warm-up, page cache, X-Exp-SSR-Cache, STALE, HIT, reload, service worker
type: help
---
# When your changes appear on a React site

React pages are kept ready in a page cache, so visitors never wait. After you publish, the cache is told what
changed, and the pages that showed it are rendered again.

## How long it takes

| The site has | Your change is visible |
|---|---|
| The publish webhook (recommended) | within about a minute: the webhook is sent by a cron job that runs every minute, then the page is rendered again |
| No webhook | when the cached copies age out: up to about a minute for the page itself, plus the time until the page is rendered again |

Until the new page is rendered, visitors keep getting the **previous** page. They never get an error or an empty
page while the site catches up.

## Check whether your change is there

Open the page and reload it. If it still looks old after a few minutes:

1. Reload once more with **Ctrl+Shift+R** (Cmd+Shift+R on a Mac): your browser may have kept the page.
2. Open it in a private window: a service worker of the site may have answered
   ([The service worker](the-service-worker.md)).
3. Tell the administrator the address and the time you published. They will look at
   [A page is stale after publishing](stale-page-after-publishing.md).

## Changes that take longer

- **Menus** of the React site are read from the site's settings. A new menu entry appears after the administrator
  runs `exp:react:config` again: see [Menus and footer](menus-and-footer.md).
- **Layouts** publish like content: a published layout purges the pages that use it.

## Related pages

- [Publishing, versions and the trash](../publishing-and-versions.md)
- [Purging with the webhook](purging-with-the-webhook.md)
