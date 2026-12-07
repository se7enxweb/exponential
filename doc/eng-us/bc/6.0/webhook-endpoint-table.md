# Webhook end points in the database: the table exp_webhook_endpoint

Read this page if you upgrade an installation that uses webhooks (graphql.ini `[GraphQLWebhooks]`), adds end points
through Setup > GraphQL or the set `webhooks` of the API, or keeps `settings/` per node. The webhooks themselves are
taught in [Events and webhooks](../../headless/events-and-webhooks.md) and [The webhooks API](../../headless/webhooks-api.md).

## In short

| | |
|---|---|
| What changed | A new kernel table `exp_webhook_endpoint` holds webhook end points beside those of `graphql.ini`: name, address, filters, the *name* of the signing secret in the secret store (never the secret) and whether it is on. `webhooks.create` and Setup > GraphQL add new end points there instead of writing `settings/override/graphql.ini.append.php`. `webhooks.update` and `webhooks.delete` refuse an end point of `graphql.ini` with 409 `ini_endpoint`. |
| Who is affected | Scripts that called `webhooks.update` or `webhooks.delete` for an end point of `graphql.ini` (they get 409 now); tooling that reads `settings/override/graphql.ini.append.php` to find end points added through the API or Setup (new ones are in the table: `exp:graphql:webhooks --format=json` lists both, with `source`). |
| What stays | Every end point of `graphql.ini` keeps working as it is, signed with the same secret. The console's `--add` still writes `settings/override`. Answers only gain `source` and `readOnly`. |
| How to check | `./console exp:upgrade --plan` names the step `6.0.15-webhook-endpoint-table` until the table exists; `./console exp:graphql:webhooks` shows `ini` or `table` beside each end point. |
| How to fix | Run the upgrade (`./console exp:upgrade`), or the SQL update file of your engine. To manage existing end points through the API, move them: `./console exp:graphql:webhooks --import` (a dry run), then `--import --apply`. |

## The table

`share/db_schema.dba` defines it for every engine: MySQL/MariaDB, PostgreSQL and SQLite (kernel schemas and
`update/database/<engine>/6.0/dbupdate-6.0.0-6.0.15.sql`, guarded so a second run changes nothing), Oracle (through
ezoracle) and MongoDB (a collection) from the same definition by the upgrade step `6.0.15-webhook-endpoint-table`
(`expUpgradeStepWebhookEndpointTable`), which creates it only when it is missing.

| Column | |
|---|---|
| `id` | the primary key (an integer, set by the database) |
| `name` | unique, as in `EndpointList[]` |
| `url` | the address |
| `settings` | the filters as JSON: `Events`, `SiteAccessList`, `ClassList`, `SubtreeList`, `Payload`; `Query` and `QueryUser` only with `Payload=query`, `Delivery` only for `queue` or when it was set |
| `secret` | the name of the signing secret in the secret store (Setup > Secrets), or `env:VARIABLE`; never the secret |
| `enabled` | 1 on, 0 off |
| `created`, `creator_id`, `modified`, `modifier_id` | who made and changed it, when |

Until the table exists, `webhooks.create` and Setup > GraphQL keep writing `settings/override` as before, and
`--import --apply` writes nothing: it reports `not_written` and asks you to run `./console exp:upgrade` first.

## Moving end points into the table

```bash
./console exp:graphql:webhooks --import                 # which end points would move (nothing written)
./console exp:graphql:webhooks --import=front --apply   # one
./console exp:graphql:webhooks --import --apply         # all of graphql.ini
```

Each end point becomes a row with the same name, settings and secret name, so the secret, a rotation in its grace
period, the journal cursor and the waiting deliveries stay. Its block leaves `settings/override`. An end point set in
another settings file (a siteaccess, an extension) is imported too, and the command warns: the `graphql.ini` one is
used while it is there (the console lists the row as shadowed). A name the table already has is skipped.

## Both places at once

When `graphql.ini` and the table have an end point of the same name, the settings one is used and the row is not:
nothing is sent twice. Remove the block, or the row (`--remove=<name> --apply` removes the end point that is in use).

## Deprecation

Nothing is deprecated: end points in `graphql.ini` remain supported for installations that keep their configuration
in files.
