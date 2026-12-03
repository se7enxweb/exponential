# Tasks

## 1. The `clear` event

- [x] 1.1 `expGraphQLEvents::CLEAR`, `EXPLICIT`, `isExplicitKind()`; `matches()` ignores the content filters for it;
      `expGraphQLWebhooks::asksFor()` gives a receiver that names no events `ALL` only
- [x] 1.2 `expGraphQLEventListener::cacheCleared( $scope )`, once per request, widest scope; hooks in
      `eZContentCacheManager::clearAllContentCache()` and `expGraphQLResponseCache::clearCacheItem()` (ezcache
      `--clear-id=graphql`); the scope travels in `data.scope`
- [x] 1.3 Webhooks (`problem()`, the Setup form offers it), subscriptions (enum value `clear`; delivered to who
      subscribed to it by name: it names no content)
- [x] 1.4 `expGraphQLRealTimeTest::testACacheClearIsOneEventSentOnlyWhereItIsNamed`, `expGraphQLCommandContractTest`,
      `expGraphQLSetupTest`
- [x] 1.5 Docs EN/DE: the event table, `Events[]`, "Events for front ends" with the SDK names

## 2. Queue delivery

- [ ] 2.1 `[GraphQLWebhook_<name>] Delivery=outbox|queue`; `expGraphQLWebhooks::enqueueDelivery()` and the fallback
- [ ] 2.2 `expGraphQLWebhookJobHandler` (same `send()`, retry mapping); the job type declaration
- [ ] 2.3 Tests with a fake queue (no database); a live test against expqueue on SQLite
- [ ] 2.4 Docs EN/DE: "Sending, retries, the log" with the queue mode; `exp:graphql:webhooks` shows the mode

## 3. Close

- [ ] 3.1 Changelog 6.0.15 (or the next line), index row moved to Finished, archive with verify.md
