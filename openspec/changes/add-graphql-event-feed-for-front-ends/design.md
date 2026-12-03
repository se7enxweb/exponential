# Design

## Context

Read on 2026-12-03: `expGraphQLEvents::ALL` and `matches()` (an empty `events` filter lets every kind through);
`expGraphQLEventListener::note()` drops an event without `objectId` unless it is `mutation` or a package kind;
`expGraphQLSubscriptions::deliverEvent()` delivers object-less events only for package kinds bound to a policy;
`expGraphQLWebhooks` keeps an outbox and a log per siteaccess and is run by the cronjob part `graphqlwebhooks`;
`eZContentCacheManager::clearAllContentCache()` and the `content` and `graphql` entries of `eZCache` clear the caches
and expire the response cache (`expGraphQLResponseCache::expireIfAvailable()`). expqueue: `expQueue::enqueue( $type,
$payload, $options )` with `idempotency_key`, `resource`, `max_attempts`; handlers implement `expQueueHandler`.

## Decisions

### D1 `clear` is a kernel kind delivered only when named
`expGraphQLEvents::CLEAR = 'clear'` joins a new list `EXPLICIT` (kinds an empty filter does not include), not `ALL`,
so `matches()` with an empty `events` filter keeps its old answer. `note()` lets it through without object; the
filters by class, subtree, siteaccess root and language do not apply to it. Subscriptions deliver it to every
subscriber who named it: it names no content, so there is nothing to check against the policies.

### D2 One event per clear, at the end of the request
The listener notes `clear` from `eZContentCacheManager::clearAllContentCache()` and from the `content` and `graphql`
cache entries of `eZCache` (once per request, the widest scope wins), and writes it with the other notes at the end of
the request. Smart view cache clears of a publish do not note it: their events are the publish events.

### D3 Queue delivery behind an interface
`expGraphQLWebhooks::enqueueDelivery()` asks `class_exists( 'expQueue' )` and the extension's activation; it enqueues
`graphql.webhook` with the delivery as payload (never the secret: the handler reads the secret store by the end
point's `Secret` name), `idempotency_key` = delivery id, `resource` = `graphql-webhook:<name>`, `max_attempts` =
`MaxAttempts`. The handler `expGraphQLWebhookJobHandler` calls the same `send()` as the cronjob part and maps the
retry decision to `expQueueRetryableException` (with the backoff) or success. The job type is declared in
`settings/expqueue.ini` of the kernel only if expqueue reads kernel settings; otherwise in the package.

### D4 SDK names live in the documentation and the SDK
No alias kinds in the journal: the SDK maps the names, the GraphQL page lists the mapping.

## Risks

- Existing receivers: `clear` reaches only those that name it (D1).
- A cluster: the queue delivers from whichever node runs a worker; the outbox fallback stays per node as today.
