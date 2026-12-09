# Purging with the kernel's webhooks
> Exponential React · developer and operations guide · [All pages](README.md)

How a publish in the administration reaches the React pages within seconds: the kernel's signed webhook, the
service's receiver, what a purge does to each cache, and how to purge by hand.

## What a purge does

Both caches are purged by the API's cache tags; `ez-all`, or no tag at all, purges everything.

1. **API answers** that carry a tag are dropped (Valkey: through the `t:<tag>` sets).
2. **Pages** that showed a tag are marked out of date (`at = 0`), not deleted; the search cache is emptied.
3. The warm-up renders the marked pages again, two at a time; the old copy is served until the new one is there.

The order matters: a page rendered again must not find the old answers. When the shared store fails, the pages are
still marked and the purge answers with an error, so the kernel retries.

## Registering the webhook

On the installation, as its system user (a dry run without `--apply`):

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
# PASS ... the signing secret, shown this once: <64 hexadecimal digits>
```

1. Put the secret into the service's environment as `EXP_SSR_WEBHOOK_SECRET` and restart the service.
2. Test: `./console exp:graphql:webhooks --test=react_ssr --apply` must answer `204`; the service logs
   `{"event":"webhook","status":204,"kind":"ping"}`.
3. Deliveries are sent by the cron part `graphqlwebhooks` (group `frequent`). For purges within a minute, run it every
   minute on its own: `php runcronjobs.php -q graphqlwebhooks`.

Do not filter this end point by siteaccess, class or subtree: `clear` and `layout.publish` carry no content object and
would never arrive.

## The receiver

`POST /_ssr/webhook` (also `<prefix>/_ssr/webhook`) exists only with `EXP_SSR_WEBHOOK_SECRET`; without it the answer
is `404`. `makeWebhookHandler()` in `ssr/src/webhook.ts` uses `createWebhookReceiver()` of `@exponentialcms/client`:

| Check | Answer |
|---|---|
| body larger than 1 MiB (`MAX_WEBHOOK_BODY`) | `413` |
| signature over the raw body or timestamp wrong | `401` |
| a delivery already handled | `200` (`duplicate`) |
| purged | `204` |
| the purge failed (Valkey unreachable) | `500`, and Exponential retries |

The tags come from the event's `purgeTags` (`tagsForEvent()`).

## Rotating the secret

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

During the grace period both signatures are sent and either is accepted; put the new secret into the service's
environment within that day and restart.

## Purging by hand

On the node (the end point listens on loopback only):

```bash
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{"tags":["c312"]}'
# {"purged":4,"answers":9}
curl -s -X POST http://127.0.0.1:7390/_ssr/purge -d '{}'      # everything
```

`/_ssr/purge` is served only at that path, never below the prefix. Never route it from the public front.

## When to purge by hand

- after switching a class off in `enabledTypes` or adding an address to `holdAliases`, so cached React copies are
  rendered again at once;
- after deploying a new build (the page cache on disk still holds the old markup);
- after changing media's stylesheets (the head is re-read within five minutes; a purge re-renders the pages).

## See also

- [The page cache](page-cache.md)
- [The API answer cache](api-answer-cache.md)
- [Events, webhooks and subscriptions](../events-and-webhooks.md)
- [Stale or old pages](stale-pages.md)
- [Several web nodes](several-web-nodes.md)
