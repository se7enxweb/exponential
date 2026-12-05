# Tasks

- [x] 1 table exp_webhook_endpoint in share/db_schema.dba, the kernel schemas and the update files; upgrade step
- [x] 2 expGraphQLWebhookEndpoint; fromSettings() reads both, source ini/table, shadowed rows; hasEndpoints()
- [x] 3 save() and removeEndpoint() on the table; settings/override only without the table
- [x] 4 webhooks.create in the table; update/delete refuse graphql.ini end points (409 ini_endpoint); source, readOnly
- [x] 5 exp:graphql:webhooks --import[=<name>] with a dry run; --remove of a row; the list shows the source
- [x] 6 docs EN and DE, upgrade notes; tests without a database; sandbox proof on SQLite, end points removed
