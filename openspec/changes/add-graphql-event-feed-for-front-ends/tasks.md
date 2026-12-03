# Tasks

## 1. The `clear` event

- [ ] 1.1 `expGraphQLEvents::CLEAR`, `EXPLICIT`; `matches()` lets an explicit kind through only when named, and
      ignores the content filters for it
- [ ] 1.2 `expGraphQLEventListener::cacheCleared( $scope )`, once per request; hooks in `clearAllContentCache()` and
      the `content` and `graphql` cache entries
- [ ] 1.3 Webhooks (`problem()`, the Setup form), subscriptions (enum value, delivery to readers of the root node)
- [ ] 1.4 Tests in `expGraphQLRealTimeTest`; contract test (`expGraphQLCommandContractTest` list of kinds)
- [ ] 1.5 Docs EN/DE: the event table, "Events for front ends" with the SDK names

## 2. Queue delivery

- [ ] 2.1 `[GraphQLWebhook_<name>] Delivery=outbox|queue`; `expGraphQLWebhooks::enqueueDelivery()` and the fallback
- [ ] 2.2 `expGraphQLWebhookJobHandler` (same `send()`, retry mapping); the job type declaration
- [ ] 2.3 Tests with a fake queue (no database); a live test against expqueue on SQLite
- [ ] 2.4 Docs EN/DE: "Sending, retries, the log" with the queue mode; `exp:graphql:webhooks` shows the mode

## 3. Close

- [ ] 3.1 Changelog 6.0.15 (or the next line), index row moved to Finished, archive with verify.md
