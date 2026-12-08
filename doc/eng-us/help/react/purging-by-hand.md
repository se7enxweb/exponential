---
title: Purging by hand
audience: admin, hosting
category: hosting
order: 74
summary: Purge the SSR service's caches on the server - everything, or by cache tag - what a purge does (marks pages, renders them again, keeps serving the old copy meanwhile), and when you need it.
keywords: purge, /_ssr/purge, curl, cache tags, ez-all, everything, mark, re-render, warm-up, switch change, menu change, after deploy
type: help
---
# Purging by hand

On the server where the service runs:

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'                    # everything
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'     # pages and answers with tag c312
```

The answer says how many pages and answers were purged. `{}`, an empty list or the tag `ez-all` purge everything.

## What a purge does

- The API answers with those tags are **dropped**.
- The pages with those tags are **marked** as out of date. The warm-up renders them again, two at a time. Until a
  page's new copy is there, the old copy is still served, so a purge never makes the site slow.
- The search cache is emptied.

## When to purge by hand

- After removing a class from `enabledTypes` or adding an address to `holdAliases`, so the pages go to PHP at once.
- After `exp:react:config` changed the menus.
- After a stylesheet change that changed the head media links.
- When a page stays stale and you want to rule out the cache ([a stale page](stale-page-after-publishing.md)).

The purge address answers on loopback only, as the whole service does. With `EXP_SSR_ALLOW_PUBLIC=1` it is reachable
on the private address too, which must be closed to the outside.

## Which tags does a page have?

```bash
curl -sI https://www.example.com/react/recipes | grep -i '^x-exponential-cache-tags'
```

## Related pages

- [The SSR page cache](the-ssr-page-cache.md)
- [Purging with the webhook](purging-with-the-webhook.md)
