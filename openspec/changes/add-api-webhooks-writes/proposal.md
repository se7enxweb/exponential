# Proposal

The set `webhooks` gains the changes Setup > GraphQL makes to the webhooks: add an end point, change it, remove it,
and give it a new signing secret. Each runs the page's code, moved into shared functions. Meant for upstream.

## Why

A deployment pipeline or an administration front end registers its receivers itself. Until now only the console and
the page could add one; the page and the console each held their own copy of the steps (settings, cursor, secret).

## What Changes

- `expGraphQLWebhooks::save()`, `removeEndpoint()` and `rotateSecret()` (kernel): the steps of Setup > GraphQL
  (graphql/playground); the page calls them and behaves as before. `addChanges()` writes `Enabled` when the settings
  name it.
- `webhooks.create` (409 `exists` for a known name), `webhooks.update` (what is named replaces, the rest stays),
  `webhooks.delete` (with the end point's own secret), `webhooks.secret.rotate`; graphql/administrate, the new key
  scope `webhooks` (`rest.ini Scopes[webhooks]=graphql/administrate`), never public, problems named.
- A new signing secret is answered once, by the call that made it; no read answers it. The API never sets the secret's
  name, a persisted query or the user it runs as.
- An event kind meant for one recipient is refused as an end point's event (422 `recipient_only`).

## Capabilities

### Modified Capabilities
- `api/webhooks`

## Impact

Kernel: `kernel/classes/graphql/expgraphqlwebhooks.php`, `kernel/private/classes/views/graphql/playground.php`,
`kernel/classes/api/sets/expapiwebhookoperations.php`, `settings/rest.ini`, EN and DE documentation, tests. No schema
change: end points stay in settings/override, as the page writes them.
