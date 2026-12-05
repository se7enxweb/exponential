# api/webhooks Specification (end points in the database)

## ADDED Requirements

### Requirement: New end points are rows
`webhooks.create` and Setup > GraphQL SHALL keep a new end point as a row of `exp_webhook_endpoint`, with the name of
its signing secret and never the secret, which stays in the secret store.

#### Scenario: Creating through the API
- **WHEN** `webhooks.create` adds the end point `front`
- **THEN** a row `front` exists, `settings/override/graphql.ini.append.php` is unchanged, the answer has `source: table`
  and the secret once, and the row holds the secret's name only

### Requirement: End points of graphql.ini are read-only for the API
`webhooks.update` and `webhooks.delete` SHALL refuse an end point of `graphql.ini` with 409 `ini_endpoint`.

#### Scenario: Changing a settings end point
- **WHEN** `webhooks.update` names an end point of `graphql.ini`
- **THEN** the answer is 409 `ini_endpoint` and nothing changes

### Requirement: Import with a dry run
`exp:graphql:webhooks --import` SHALL only report without `--apply`, and with it SHALL move each end point of
`graphql.ini` into the table with the same settings and secret name, taking its block out of settings/override.

#### Scenario: Importing one end point
- **WHEN** `--import=front --apply` runs for an end point of settings/override
- **THEN** `front` is a row, its block is gone from settings/override, deliveries keep their signature, and a second
  run finds nothing of that name in graphql.ini to move
