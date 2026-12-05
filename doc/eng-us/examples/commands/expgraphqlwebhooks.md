---
title: exp:expgraphqlwebhooks
audience: developer, admin
category: examples
summary: "The webhooks of the GraphQL API: list them, add or change one (with a new signing secret), remove one, move those of settings/override into the database, give one a new signing secret (with a grace period), send a test, send deliveries again, deliver now, read the delivery log ..."
keywords: exp:expgraphqlwebhooks, expgraphqlwebhooks, console, command, CLI, expgraphqlwebhooks.php, exp:graphql:webhooks
type: generated
generated: exp:help:examples
---
# exp:expgraphqlwebhooks

The webhooks of the GraphQL API: list them, add or change one (with a new signing secret), remove one, move those of settings/override into the database, give one a new signing secret (with a grace period), send a test, send deliveries again, deliver now, read the delivery log; a dry run unless --apply.

Script `bin/php/expgraphqlwebhooks.php`, code in `kernel/private/classes/commands/expgraphqlwebhooks.php`. Run it from the installation root, as the user the web server runs as:

```bash
./console exp:expgraphqlwebhooks --help
./console exp:graphql:webhooks --help
php bin/php/expgraphqlwebhooks.php --help
```

## Help text

```text
The webhooks of the GraphQL API
Every event of the GraphQL event journal an end point asks for (publish, update, trash, delete, move,
hide, reveal, mutation) is POSTed to it as JSON, signed with HMAC-SHA-256 (X-Exponential-Signature,
X-Exponential-Timestamp), by the cronjob part graphqlwebhooks, with retries. The end points are
settings (graphql.ini [GraphQLWebhooks] EndpointList[] and a block [GraphQLWebhook_<name>] each,
written to settings/override) or rows of the table exp_webhook_endpoint (made by the API and
Setup > GraphQL; --import moves the settings ones there); the signing secret is kept in the secret
store (Setup > Secrets) and shown once, when --add makes it. Nothing is written or sent without --apply.

./console exp:graphql:webhooks                                    the list
./console exp:graphql:webhooks --add=shop --url=https://shop.example.com/hooks/exponential \
      --events=publish,update,trash --classes=article --siteaccess=eng --apply
./console exp:graphql:webhooks --add=search --url=https://search.example.com/hook --payload=query \
      --query=article_for_index --as=indexer --apply
./console exp:graphql:webhooks --test=shop --apply                 send a test event now
./console exp:graphql:webhooks --deliver --apply                   what the cronjob part does, now
./console exp:graphql:webhooks --log --limit=50
./console exp:graphql:webhooks --rotate=shop --grace=86400 --apply  a new signing secret; the old one
      signs beside it for the grace period (seconds, at most 604800 = 7 days; 0 or none: gone at once)
./console exp:graphql:webhooks --replay=1764936000123456-1a2b3c4d --apply   send one delivery again
./console exp:graphql:webhooks --replay=shop --from=2026-12-01T00:00:00Z --to=2026-12-02T00:00:00Z \
      --result=gave-up --apply                                   the deliveries of a time range (at most 7 days, 100)
A replay keeps the delivery id (receivers de-duplicate by it), goes through the outbox and never sends an
event meant for one recipient; the same rules as webhooks.replay of the API.
./console exp:graphql:webhooks --remove=shop --apply
./console exp:graphql:webhooks --import                         which end points of graphql.ini would move
./console exp:graphql:webhooks --import=shop --apply             move one into the table (all: --import --apply);
      same settings and secret name, the secret stays in the store; its block leaves settings/override

Exit code: 0 done (or shown); 1 a file could not be written, a secret not stored, or the test was
not answered with 2xx, or a delivery could not be sent again; 2 wrong options (an unknown webhook, a URL or an
event that is not one, a delivery that is not there, a time range over 7 days).
```

## Options

| Option | Value | Help |
|---|---|---|
| `--list` |  | list the webhooks (the default) |
| `--add` | required | add the webhook of this name, or change it (lower case letters, digits and _) |
| `--remove` | required | remove the webhook of this name (and its signing secret) |
| `--import` | optional | move the end points of graphql.ini (settings/override) into the table exp_webhook_endpoint; a name: only that one |
| `--test` | required | send a test event (ping) to the webhook of this name |
| `--rotate` | required | give the webhook of this name a new signing secret, shown this once |
| `--grace` | required | seconds the old signing secret keeps signing beside the new one (--rotate; 0 to 604800; default 0) |
| `--replay` | required | a delivery id: send it again; a webhook name with --from and --to: its deliveries of that time |
| `--from` | required | the start of the time range (--replay=<name>), ISO 8601, inclusive |
| `--to` | required | the end of the time range (--replay=<name>), ISO 8601, inclusive; at most 7 days after --from |
| `--result` | required | which deliveries of the range by their last attempt (--replay=<name>): gave-up (the default), sent or any |
| `--deliver` |  | read the journal and send the deliveries that are due, as the cronjob part does |
| `--log` |  | the last lines of the delivery log |
| `--url` | required | the end point (--add): http:// or https:// |
| `--events` | required | the events it wants (--add), comma separated: publish, update, trash, delete, move, hide, reveal, mutation, package kinds (newsletter.subscription.confirmed) or their namespace (newsletter.*); none: every core event |
| `--siteaccess` | required | only content of these siteaccesses (their root node and languages), comma separated |
| `--classes` | required | only these class identifiers, comma separated |
| `--subtree` | required | only content at or below these node ids, comma separated |
| `--payload` | required | event (the default): the event and its ids; query: the answer of a persisted query |
| `--delivery` | required | outbox (the default): files sent by the cronjob part; queue: a job of the job queue (expqueue) per delivery |
| `--query` | required | the name or SHA-256 of the persisted query (--payload=query) |
| `--as` | required | the user the persisted query runs as (a login; default: anonymous) |
| `--secret-name` | required | the name of the signing secret in the secret store, or env:VARIABLE (default graphql.webhook.<name>) |
| `--limit` | required | lines of the delivery log (--log; default 20) |
| `--format` | required | text (the default) or json (the list, --log) |
| `--apply` |  | write and send; without it nothing is changed |

Read from the option definitions in the code (`startup()`, `getOptions()`, `options()` or `ezcConsoleOption`). Every script also takes the standard options of the script framework (`--help`, `--siteaccess`, `--debug`, `--quiet`, `--allow-root-user` ...).

## Related

- [All console commands](README.md)

---

Generated by `./console exp:help:examples` from `bin/php/expgraphqlwebhooks.php`, `kernel/private/classes/commands/expgraphqlwebhooks.php`. Do not edit this page: change the source and generate again ([how](../README.md#how-the-generated-pages-are-made)). Free documentation: [GFDL 1.3 or later](../../help/free-documentation.md).
