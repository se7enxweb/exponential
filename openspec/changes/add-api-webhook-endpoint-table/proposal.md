# Proposal

Set 12 (webhooks), the open task of the plan: webhook end points kept in a table beside the end points of
`graphql.ini`. Meant for upstream.

## Why

Every end point the API or Setup > GraphQL added was a block in `settings/override/graphql.ini.append.php`: a settings
file written at run time by the web server, shared by every node only if `settings/` is, and edited by hand beside it.
End points managed through the API belong in the database, like the API keys and the secret store.

## What Changes

- New kernel table `exp_webhook_endpoint` (share/db_schema.dba; kernel schemas of MySQL, PostgreSQL, SQLite and the
  generated DuckDB, MonetDB, Db2 and Informix ones; Oracle through ezoracle and MongoDB from the same definition; the
  6.0.0 to 6.0.15 update files of MySQL, PostgreSQL and SQLite; upgrade step `6.0.15-webhook-endpoint-table`):
  name (unique), url, settings (the filters as JSON), secret (the NAME of the signing secret in the secret store, never
  the secret), enabled, created/creator, modified/modifier. Persistent object `expGraphQLWebhookEndpoint`.
- `expGraphQLWebhooks::fromSettings()` reads both; an end point carries `source` (`ini` or `table`). When both have a
  name, the `graphql.ini` one is used and the row is listed as shadowed. `hasEndpoints()` replaces `configuredNames()`
  for the cronjob part and the event listener.
- `save()` writes a row for every end point that is not in `graphql.ini` (settings/override as before while the table
  does not exist); an end point of `graphql.ini` is still changed in settings/override by Setup > GraphQL.
  `removeEndpoint()` removes the row or the block.
- Set webhooks: `webhooks.create` makes a row; `webhooks.update` and `webhooks.delete` refuse an end point of
  `graphql.ini` with 409 `ini_endpoint`; `test` and `secret.rotate` work on both (the secret is in the secret store
  either way); answers carry `source` and `readOnly` (additions only, nothing breaking).
- `exp:graphql:webhooks --import[=<name>]` moves the end points of `graphql.ini` into the table (a dry run unless
  `--apply`): same settings and secret name, so the secret, a rotation, the cursor and the waiting deliveries stay;
  the block leaves settings/override; an end point set in another settings file is reported (it still wins there).
  `--remove` removes a row too; the list shows the source.

## Impact

- Kernel: `expGraphQLWebhookEndpoint`, `expGraphQLWebhooks`, `expApiWebhookOperations`, the console command, the cronjob
  part, the event listener, the schema files, the upgrade step.
- Docs: `doc/eng-us/headless/webhooks-api.md` ("End points in the database"), `doc/ger-de/headless/webhooks-api.md`,
  upgrade notes `doc/eng-us/bc/6.0/webhook-endpoint-table.md`, `doc/ger-de/bc/6.0/webhook-endpunkt-tabelle.md`.
- Nothing changes for an installation that does not use the API or Setup to add end points: its `graphql.ini` end
  points keep working as they are.
