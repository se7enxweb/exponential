# Proposal

Feature set S12 of the headless program (after `add-api-seo`). Meant for upstream (se7enxweb/exponential).

## Why

Webhooks exist (signing, outbox, retries, delivery log, queue handler) but are managed by `exp:graphql:webhooks` on the
server only. Operators and dashboards need to see the end points' state, read the delivery log and send a test without
a shell, and an integration needs the list of event kinds it can subscribe to.

## What Changes

- The set `webhooks` (`expApiWebhookOperations`), all for `graphql/administrate`, internal:
  - `webhooks.list`, `webhooks.get`: the end points with events, filters, payload, delivery, enabled, `secretSet`,
    problem, warnings, waiting, failed and last result. Never the secret or its name, the query or query user, nor a
    user part, query or fragment of the address.
  - `webhooks.deliveries`: the delivery log, newest first, by end point and result.
  - `webhooks.test` (mutation): a signed ping now; the receiver's status, time and error.
  - `webhooks.eventKinds`: content kinds, clear, ping and the package kinds.

## Capabilities

### New Capabilities
- `api/webhooks`: managing the webhooks through the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests. Off by
default. End points in a table, secret rotation, replay and the `webhook/*` policy functions follow.
