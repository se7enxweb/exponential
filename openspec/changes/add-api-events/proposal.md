# Proposal

Feature set S17 of the headless program, the realtime part (after `add-api-bulk`). Meant for upstream
(se7enxweb/exponential).

## Why

The event journal reaches clients only over long-lived connections (GraphQL subscriptions over SSE or WebSocket) or
as webhooks to a server that must be reachable. Static builds, apps that were offline and agents need the same events
by polling: what changed after a cursor, with the same rules of who may see which event.

## What Changes

- The set `events` (`expApiEventOperations`): `events.kinds` (the kinds the requester may receive) and `events.feed`
  (the events after a journal position, filtered by kinds, classes and subtree, paged, oldest first).
- Visibility as in the subscriptions: content events while the content is readable, trashed and deleted objects by
  the recorded policies, package kinds by their declared object or policy, `clear` only when named; public fields only.
- The journal is written while the set is on (`expGraphQLEventListener::active()`), or with `rest.ini
  [EventsApiSettings] WriteJournal=enabled` for a set that is on in a front siteaccess only.

## Capabilities

### New Capabilities
- `api/events`: the event feed on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `expGraphQLEventListener`, `settings/rest.ini`, EN and DE documentation, tests. Off
by default; nothing changes for subscriptions and webhooks.
