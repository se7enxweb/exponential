# Proposal

Set 8 (notifications), later part: the live stream per recipient, after `add-api-editorial-schedule`. Meant for
upstream.

## Why

Front ends and apps could read the bell but had to poll it. The event journal carried only events bound to content or
to a policy, which every reader with that right hears; a notification is one user's alone.

## What Changes

- Event kinds can be declared for a **recipient** (`'recipient' => true`): `expGraphQLEventListener::packageEvent()`
  takes the user as a fifth argument, the journal keeps it as `recipientId` (never a public field), and
  `expGraphQLSubscriptions::packageEventReadable()` lets only that user hear it (GraphQL subscriptions, events.feed).
  Webhooks never send such an event.
- The set notifications declares `notification.created` (id, type, source, reference) for the recipient and notes it
  when `expUserNotificationService` stores a notification, so a client follows its own bell over
  `/api/graphql/subscribe` (contentEvents(events: [notification_created])) or events.feed.

## Capabilities

### Modified Capabilities
- `api/notifications`
- `graphql/events`

## Impact

Kernel: `expgraphqleventlistener.php`, `expgraphqleventkinds.php`, `expgraphqlsubscriptions.php`, `expgraphqlevents.php`,
`expgraphqlwebhooks.php`, `expapieventoperations.php`, `expapinotificationoperations.php`,
`expusernotificationservice.php`; EN and DE documentation; tests. Off by default.
