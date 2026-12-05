## ADDED Requirements

### Requirement: webhook/read and webhook/manage
The webhooks SHALL be shown to a user with `webhook/read` or `webhook/manage`, and changed (added, changed, removed,
rotated, tested, replayed) only by a user with `webhook/manage`, in Setup > GraphQL and through the set `webhooks`.

#### Scenario: A reader
- **WHEN** a user with only `webhook/read` lists the operations of the set `webhooks`
- **THEN** `webhooks.list`, `get`, `deliveries` and `eventKinds` are listed and no change is

#### Scenario: A reader posts a change to the page
- **WHEN** a user with `graphql/playground` and `webhook/read` posts the form that adds a webhook
- **THEN** nothing is written

### Requirement: graphql/administrate keeps the webhooks
A user with `graphql/administrate` SHALL keep every webhook right it had before these functions: the section, the
operations and the key scope `webhooks`.

#### Scenario: An administrator after the upgrade
- **WHEN** a role with `graphql/administrate` and no `webhook/*` lists the set `webhooks` and makes a key
- **THEN** all ten operations are listed and the scope `webhooks` can be given to the key
