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

- [x] 2.1 `[GraphQLWebhook_<name>] Delivery=outbox|queue`; `expGraphQLWebhooks::queueAvailable()`, `enqueueDelivery()`
      and the fallback to the outbox (queue missing, or the job refused)
- [x] 2.2 `expGraphQLWebhookQueueHandler` (`deliverQueued()`: the same request and log line; retry with the end
      point's backoff, dead letter at the last attempt); `[JobType_graphql.webhook]` in `settings/expqueue.ini`
- [x] 2.3 `expGraphQLRealTimeTest::testAnEndPointWithDeliveryQueueHandsItsDeliveriesToTheJobQueue` (a fake queue)
- [x] 2.3b A live test against expqueue (a worker runs the job): `expGraphQLWebhookQueueLiveTest` (group network-live; on the
      database of a site only with EXP_TEST_QUEUE_ON_SITE_DATABASE=1); run on alpha (PostgreSQL) on 2026-12-03: pass
- [x] 2.4 Docs EN/DE: "Delivery by the job queue"; the generated expqueue.ini pages
- [x] 2.4b `exp:graphql:webhooks` (`--delivery`, the list, JSON) and Setup > GraphQL (the tag *job queue*) show the delivery mode

## 3. Close

- [x] 3.1 Changelog 6.0.15 (or the next line), index row moved to Finished, archive with verify.md
