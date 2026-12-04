# Verification Report

**Change:** `add-graphql-event-feed-for-front-ends`
**Verified at:** 2026-12-03

## Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| A whole cache clear is an event | Clearing the content caches; a receiver that names no events; a receiver that names it | `expGraphQLRealTimeTest::testACacheClearIsOneEventSentOnlyWhereItIsNamed` | pass |
| Webhooks can be delivered by the job queue | Queue active; Queue not active (the outbox takes it) | `expGraphQLRealTimeTest::testAnEndPointWithDeliveryQueueHandsItsDeliveriesToTheJobQueue` (a fake queue) | pass |
| Webhooks can be delivered by the job queue | Queue active, end to end: one job in expqueue's tables, run by an expqueue worker, one signed request to a receiving end point | `expGraphQLWebhookQueueLiveTest::testAQueuedDeliveryIsRunByAWorkerAndArrivesSigned` (network-live; run on alpha, PostgreSQL) | pass |
| The SDK names of the events are fixed | A front end maps an event | documented in the GraphQL page (EN/DE), "Events for front ends"; `@exponentialcms/client` `sdkEventName()` and its tests | pass |

## Project checks

- `php vendor/bin/phpunit tests/tests/kernel/classes/graphql/`: green; `expGraphQLCommandContractTest` and
  `expGraphQLSetupTest` green; the root gates `--fast` before each push.
- The live test writes one job and one resource row to the queue of the database it runs on and deletes them again;
  its end point is a PHP built-in server on 127.0.0.1, its secret random and never stored.
