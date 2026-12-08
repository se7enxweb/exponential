---
title: Purging with the webhook
audience: admin, hosting
category: hosting
order: 73
summary: Register the kernel's webhook so every publish purges the React site within a minute - exp:graphql:webhooks --add, the secret in EXP_SSR_WEBHOOK_SECRET, the test, the cron part graphqlwebhooks, the events, rotating the secret.
keywords: webhook, purge, exp:graphql:webhooks, --add, --test, --rotate, --grace, EXP_SSR_WEBHOOK_SECRET, /_ssr/webhook, graphqlwebhooks, runcronjobs, publish, update, trash, delete, move, hide, reveal, clear, layout.publish, signature
type: help
---
# Purging with the webhook

With the webhook, each publish reaches visitors within about a minute.

## Register it

On the installation, as its system user (a dry run without `--apply`):

```bash
./console exp:graphql:webhooks --add=react_ssr --url=http://127.0.0.1:7390/_ssr/webhook \
    --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply
# PASS ... the signing secret, shown this once: <64 hexadecimal digits>
```

1. Put the secret into the service's environment as `EXP_SSR_WEBHOOK_SECRET` (for systemd in
   `/etc/exp-react-ssr/<user>.env`) and restart the service. `GET /_ssr/health` now shows `"webhook":true`.
2. Test it: `./console exp:graphql:webhooks --test=react_ssr --apply` must answer `204`. The service logs
   `{"event":"webhook","status":204,"kind":"ping"}`.
3. Make sure deliveries go out every minute: they are sent by the cron part `graphqlwebhooks`. Run it on its own:

   ```bash
   php runcronjobs.php -q graphqlwebhooks
   ```

Do not limit this end point to a siteaccess, class or subtree: events without a content object (`clear`,
`layout.publish`) would never reach it.

## What the service does with a delivery

It checks the signature over the body and the time (401 otherwise), ignores a delivery it has already handled,
drops the API answers with the stale tags, then marks the pages with them for the warm-up. If a purge fails (Valkey
unreachable), it answers 500 and the kernel sends the delivery again.

## Rotate the secret

```bash
./console exp:graphql:webhooks --rotate=react_ssr --grace=86400 --apply
```

Put the new secret into the service's environment within that day; until then both signatures are accepted.

## Several web nodes

Each node's service has its own page cache: register one end point per node, see [Several web nodes](several-web-nodes.md).

## Related pages

- [When your changes appear](when-your-changes-appear.md)
- [Purging by hand](purging-by-hand.md)
