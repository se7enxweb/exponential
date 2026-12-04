# add-newsletter-queue-delivery Implementation Plan

> Implement this plan task by task, in order. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** cjw_newsletter delivers its sends through expqueue when a site switches it on — soon after they are due,
each item at most once, failures per recipient, the cron as fallback, the state in the admin.

**Architecture:** A bridge (`CjwNewsletterQueue` interface, `CjwNewsletterExpQueue`) behind
`CjwNewsletterQueueDelivery::inEffect()`; three job types whose handlers call the existing runner code; an item claim
(status 2 with the batch id, read back) shared by job and cron; hooks on the existing extension points queue the work.

**Tech Stack:** PHP 8.0+ (package floor), eZPersistentObject, expqueue public API, PHPUnit 13 with the root bootstrap.

**Spec:** `specs/newsletter/queue-delivery/spec.md` and `design.md` in this change directory; they win over this plan.

## Global Constraints

- All code in `extension/cjw_newsletter`; no edit in `kernel/`, `lib/` or `extension/expqueue` (D1).
- expqueue only after `CjwNewsletterQueueDelivery::inEffect()`; `composer.json` lists it under `suggest` (D1, D2).
- `QueueDelivery=disabled` by default; with `disabled` the item loop is the 4.3 code path, no claims (D8).
- Payloads carry ids only, never an e-mail address (D3).
- No new table or column; new item states `STATUS_SENDING = 2`, `STATUS_UNKNOWN = 3` (D7).
- `ClaimTimeout=900`, `EditionClass=bulk`, `SeriesClass=interactive`, `CreateClass=editorial`; transport resources
  `cjw_newsletter.<transport>` with `MaxConcurrent=1` for smtp, sendmail, file (D3, D5, D7).
- `external_ref = 'cjw_newsletter:send:<id>'`; idempotency keys `cjwnl-send:<id>:<now>`, `cjwnl-create:<minute>`,
  `cjwnl-mail:<user id>:<mail>:<request id>` (D4, D9, D10).
- Meant for upstream: comments self-contained, no decision IDs or ticket numbers; copyright head of neighbouring files;
  commits `Added:`/`Fixed:`/`Updated:` without change name or ticket; test addresses `example.org/.net/.invalid`.
- Database tests only on throwaway databases (`ezpDatabaseTestCase`, `EXP_TEST_DB_USER`); a skip is not a pass.
- Commands: NL, NLDB, LINT, REF as defined at the top of `tasks.md`; clear `var/cache/ini/*.php` before each run.

## Review Focus

- A send aborted while its delivery job waits: the next run must end without claiming (test in 3.1).
- Items reopened for a retry after the send was finished: `ensureDelivery()` must queue a new job although a done job
  of the send exists (test in 1.3).
- A batch write after another batch reclaimed the item (stale → unknown → resent): the guarded write changes nothing
  (test in 2.1).
- Queue delivery switched off while items are claimed: the cron must not send them and must turn them unknown after
  the timeout (test in 4.2).
- The send form or a subscription when enqueueing throws (quota, busy lock): the request succeeds, the failure is
  logged (test in 4.1).

---

## Task 1.1: Settings and availability

**Files:**
- Modify: `extension/cjw_newsletter/settings/cjw_newsletter.ini` (new block `[QueueDeliverySettings]`)
- Create: `extension/cjw_newsletter/classes/queue/cjwnewsletterqueuedelivery.php`
- Test: `extension/cjw_newsletter/tests/cjwNewsletterQueueDeliveryAvailabilityTest.php`

**Interfaces:**
- Produces: `CjwNewsletterQueueDelivery::inEffect(): bool`, `::reason(): string` (`''`, `'disabled'`,
  `'not_active'`, `'not_installed'`), `::setting( string $name, $default )`, test seams
  `::$activeExtensions` (array|null) and `::$installed` (bool|null).

**Scenarios:** Default; Switched on without the job queue; Switched on with the job queue.

- [ ] **Step 1:** Write the failing test: four cases → `reason()` returns `'disabled'`, `'not_active'`,
  `'not_installed'`, `''`; `inEffect()` true only in the last.
- [ ] **Step 2:** Run NL with the test file; expect FAIL (class missing).
- [ ] **Step 3:** Add the INI block with the five keys and their defaults; implement the class (active extensions from
  `eZExtension::activeExtensions()`, installed from `expQueue::installed()` only when the class exists).
- [ ] **Step 4:** Run NL; expect PASS. Regenerate autoloads (`php bin/php/ezpgenerateautoloads.php -e`).
- [ ] **Step 5:** Commit `Added: Queue delivery setting of the newsletter and its availability check`.

## Task 1.2: Queue bridge and job type registration

**Files:**
- Create: `classes/queue/cjwnewsletterqueue.php` (interface), `classes/queue/cjwnewsletterexpqueue.php`,
  `tests/fixtures/cjwNewsletterFakeQueue.php`, `settings/expqueue.ini.append.php`
- Modify: `composer.json` (`suggest`), `autoloads/` (regenerated)
- Test: `tests/cjwNewsletterQueueBridgeTest.php`

**Interfaces:**
- Produces: `interface CjwNewsletterQueue { enqueue( string $type, array $payload, array $options ): string;
  activeJobFor( string $externalRef ): ?array; lastJobFor( string $externalRef ): ?array; available(): bool; }`
  (job arrays: `uuid`, `state`, `not_before`, `attempts`, `last_error`); `CjwNewsletterQueueDelivery::queue():
  CjwNewsletterQueue` with seam `::$queue`.

- [ ] **Step 1:** Failing test: the INI file parses and names the three types with the handlers, classes and timeouts of
  D3 and the three resources of D5; the fake records `enqueue()` calls.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement interface, expqueue implementation (`expQueue::enqueue()`, `listJobs()` filtered by
  `external_ref`, newest first), fake, INI, `suggest` entry.
- [ ] **Step 4:** NL; expect PASS. LINT.
- [ ] **Step 5:** Commit `Added: Bridge from the newsletter to the job queue and its job types`.

## Task 1.3: One active delivery job per send

**Files:**
- Modify: `classes/queue/cjwnewsletterqueuedelivery.php`
- Test: `tests/cjwNewsletterQueueEnsureDeliveryTest.php`

**Interfaces:**
- Consumes: 1.2.
- Produces: `CjwNewsletterQueueDelivery::ensureDelivery( CjwNewsletterEditionSend $send ): ?string` (uuid queued, or
  null), `::externalRef( int $sendId ): string`, `::classFor( CjwNewsletterEditionSend $send ): string`.

**Scenarios:** One delivery job per send (all); Dead delivery job.

- [ ] **Step 1:** Failing tests: no job → one enqueue with `external_ref 'cjw_newsletter:send:7'`, class `bulk`,
  resource `cjw_newsletter.file`; active job → no enqueue; last job `done` → new enqueue (Review Focus 2); last job
  `dead` → no enqueue; a series step send → class `interactive`.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement; the real queue path wraps the check and the enqueue in `expQueue::withLock()`.
- [ ] **Step 4:** NL; expect PASS.
- [ ] **Step 5:** Commit `Added: The newsletter keeps one delivery job per send`.

## Task 2.1: Claim and guarded writes

**Files:**
- Modify: `classes/cjwnewslettereditionsenditem.php` (constants), `classes/deliverability/cjwnewsletterdeliverability.php`
  (`startBatch( $sendObject, $cli = null, $always = false )`, new `claimItems()`, `finishItem()`)
- Test: `tests/cjwNewsletterSendItemClaimDbTest.php` (`@group database`, `ezpDatabaseTestCase`)

**Interfaces:**
- Produces: `CjwNewsletterDeliverability::claimItems( int $sendId, int $batchId, int $limit ): CjwNewsletterEditionSendItem[]`,
  `::finishItem( CjwNewsletterEditionSendItem $item, int $batchId, int $status ): bool` (false when the row was not
  ours), `CjwNewsletterEditionSendItem::STATUS_SENDING = 2`, `::STATUS_UNKNOWN = 3`.

**Scenarios:** Two workers, one send; Cron fallback while a worker runs.

- [ ] **Step 1:** Failing database test: ten due items; batch A claims 6, batch B then claims → gets the other 4, sets
  disjoint; `finishItem()` of B on an item of A returns false and leaves status 2 (Review Focus 3); items with
  `next_retry` in the future are not claimed; `startBatch( …, true )` makes a batch row with `Throttle=disabled`.
- [ ] **Step 2:** NLDB; expect FAIL (or SKIP without the account — then get the account first).
- [ ] **Step 3:** Implement the `UPDATE … WHERE status = 0 AND next_retry <= now AND id IN (…)` plus read-back by
  `batch_id`, and the guarded status writes of D7.
- [ ] **Step 4:** NLDB; expect PASS.
- [ ] **Step 5:** Commit `Added: Newsletter items are claimed by the batch that sends them`.

## Task 2.2: Unknown outcome, statistic, finishing

**Files:**
- Modify: `classes/deliverability/cjwnewsletterdeliverability.php` (`markStaleClaims()`, `resolveUnknown()`),
  `classes/cjwnewslettereditionsend.php` (`getSendItemsStatistic()`, new `isComplete()`)
- Test: `tests/cjwNewsletterSendItemClaimDbTest.php`, `tests/cjwNewsletterSendStatisticTest.php`

**Interfaces:**
- Produces: `CjwNewsletterDeliverability::markStaleClaims( int $sendId, int $now ): int`,
  `::resolveUnknown( int $sendId, string $action ): int` (`resend`|`close`), statistic keys `items_sending`,
  `items_unknown`, `CjwNewsletterEditionSend::isComplete(): bool`.

**Scenarios:** Worker killed after sending; Send again; Close.

- [ ] **Step 1:** Failing tests: a claim older than 900 s becomes 3, a younger one stays 2; `resend` → 0 with
  `next_retry 0`, `close` → 9; statistic of 10 items (3 sent, 2 sending, 1 unknown, 4 new) gives
  `items_abort 0`; `isComplete()` false with sending or new left, true with only sent/aborted/unknown; a send with only
  0/1/9 items gives the same figures as before (unit test without database, figures passed in).
- [ ] **Step 2:** NL and NLDB; expect FAIL.
- [ ] **Step 3:** Implement; `resolveUnknown()` writes the audit event `system.cjw_newsletter.unknown_items` when
  `expAudit` exists.
- [ ] **Step 4:** NL and NLDB; expect PASS.
- [ ] **Step 5:** Commit `Added: Newsletter items of unknown outcome are counted and can be resolved`.

## Task 2.3: Shared per-send processing

**Files:**
- Modify: `classes/cjwnewsletterrunner.php` (`processSend()` extracted, `doQueueProcess()` calls it)

**Interfaces:**
- Consumes: 2.1, 2.2.
- Produces: `CjwNewsletterRunner::processSend( CjwNewsletterEditionSend $send, $out, array &$totals, bool $claim ):
  array` returning `array( 'batch' => ?CjwNewsletterSendBatch, 'held' => bool, 'throttled' => bool, 'sent' => int )`.

- [ ] **Step 1:** Run NL over `extension/cjw_newsletter/tests/` as the baseline; note the result.
- [ ] **Step 2:** Extract the loop body of `doQueueProcess()` unchanged into `processSend()`; with `$claim` true it uses
  `claimItems()`/`finishItem()`, otherwise `dueItems()` and the 4.3 writes; finishing uses `isComplete()`.
- [ ] **Step 3:** Run the same NL; expect the baseline result, no new failure.
- [ ] **Step 4:** Commit `Updated: The newsletter queue runner processes one send in a method of its own`.

## Task 3.1: Delivery handler

**Files:**
- Create: `classes/queue/cjwnewsletterdeliversendhandler.php`, `classes/queue/cjwnewsletterdeliveryschedule.php`
- Test: `tests/cjwNewsletterDeliverDeferTest.php`, `tests/cjwNewsletterDeliverSendHandlerTest.php`

**Interfaces:**
- Consumes: 2.3.
- Produces: `CjwNewsletterDeliverySchedule::nextRun( array $state, int $now ): ?int` (seconds to defer, null = done;
  `$state` keys `aborted`, `complete`, `held`, `due_now`, `paused_until`, `throttled`, `window_start_next`,
  `last_batch_finished`, `pause_between`, `earliest_retry`); the handler `run()` per D4.

**Scenarios:** Rate limit reached; Only retries left; Send held back; Aborted send; One address refused; Mail server not
reachable.

- [ ] **Step 1:** Failing tests for `nextRun()`: aborted → null; complete → null; held → 60; due now → 1; throttled at
  12:00:30 → 30; pause until 12:05 → 300 from 12:00; earliest retry 14:30 at 14:00 → 1800; pause between batches
  60 s after 12:00:10 at 12:00:40 → 30.
- [ ] **Step 2:** Failing handler test (file transport, `TransportMethodCronjob=file`): a send of three items, one
  recipient forced to a permanent refusal → two sent, one aborted, job result done; a send aborted before the run →
  done, no item claimed (Review Focus 1).
- [ ] **Step 3:** NL; expect FAIL.
- [ ] **Step 4:** Implement both classes; `progress()` every 50 items; exceptions other than a vanished send propagate
  (retryable).
- [ ] **Step 5:** NL; expect PASS.
- [ ] **Step 6:** Commit `Added: Newsletter sends are delivered batch by batch by a queue job`.

## Task 3.2: Queue-create handler

**Files:**
- Create: `classes/queue/cjwnewsletterqueuecreatehandler.php`
- Test: `tests/cjwNewsletterQueueCreateHandlerTest.php`

**Interfaces:**
- Produces: handler `run()` → `CjwNewsletterRunner::queueCreate( $out, 'queue' )`; `locked` → `defer( 30 )`; not ok →
  retryable exception with the run's first error.

- [ ] **Step 1:** Failing test with a runner seam: ok → done with the totals; locked → defer 30; error → exception.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** NL; expect PASS.
- [ ] **Step 5:** Commit `Added: The newsletter queue is created by a queue job when work is due`.

## Task 3.3: Subscription mail retry

**Files:**
- Create: `classes/queue/cjwnewslettersystemmailhandler.php`
- Modify: `classes/cjwnewsletteruser.php` (`sendSubcriptionMail()` hands a temporary failure over)
- Test: `tests/cjwNewsletterSystemMailHandoffTest.php`

**Interfaces:**
- Consumes: 1.1, 1.2; `CjwNewsletterBounce::kindOfCode()`.
- Produces: `CjwNewsletterQueueDelivery::retrySubscriptionMail( int $userId, string $mail ): ?string`.

**Scenarios:** Mail server down at subscription; Without queue delivery.

- [ ] **Step 1:** Failing tests: temporary failure, in effect → one enqueue of `cjw_newsletter.system_mail`, payload
  keys exactly `newsletter_user_id`, `mail`, `request` (no address anywhere in payload or options); permanent → none;
  not in effect → none; handler for a user no longer pending and `mail = confirmation` → done without sending.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** NL; expect PASS.
- [ ] **Step 5:** Commit `Added: A subscription mail that fails temporarily is sent again by a queue job`.

## Task 4.1: Hooks

**Files:**
- Create: `classes/queue/cjwnewsletterqueuedeliveryhooks.php`
- Modify: `settings/cjw_newsletter.ini` (own `[ExtensionPointSettings]` block after the series block)
- Test: `tests/cjwNewsletterQueueDeliveryHooksTest.php`

**Interfaces:**
- Consumes: 1.3, 3.2.
- Produces: `sendFormStored()`, `subscriptionStatusChanged()`, `sendQueueCreated()`, `dashboardSummary()` per D10.

**Scenarios:** Send now; Scheduled send; Welcome series step due at entry; Many confirmations at once.

- [ ] **Step 1:** Failing tests: send now → `queue_create` without `not_before`; scheduled 10:00 → `not_before` 10:00,
  key `cjwnl-create:<10:00 minute>`; approval with first step delay 0 → `queue_create`, delay 2 days → none; `$bulk`
  → none; fifty approvals in one minute → one key; `sendQueueCreated` → `ensureDelivery()`; not in effect → nothing;
  the fake throws `expQueueException` → no exception out of the hook, one log line (Review Focus 5).
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement; register the handler.
- [ ] **Step 4:** NL; expect PASS; also `cjwNewsletterSeriesEnterTest` and `cjwNewsletterExtensionPointsBulkTest`.
- [ ] **Step 5:** Commit `Added: Newsletter work is queued when a send or a welcome step becomes due`.

## Task 4.2: Cron dispatch mode

**Files:**
- Modify: `classes/cjwnewsletterrunner.php` (`doQueueProcess()`), `classes/queue/cjwnewsletterqueuedelivery.php`
  (`dispatch()`)
- Test: `tests/cjwNewsletterQueueDispatchTest.php`

**Interfaces:**
- Produces: `CjwNewsletterQueueDelivery::dispatch( CjwNewsletterEditionSend $send, int $now ): string` (`queued`,
  `active`, `dead`).

**Scenarios:** Switched on with the job queue; Cron fallback while a worker runs; Dead delivery job.

- [ ] **Step 1:** Failing tests: in effect → no `sendEmail()` call, `queueProcessBefore` called once, each open send
  `ensureDelivery()`; dead last job → `dead`, nothing queued; `QueueDelivery=enabled` but not in effect → items sent
  with claims, a claimed item untouched, a claim older than 900 s turned unknown (Review Focus 4);
  `QueueDelivery=disabled` → 4.3 path.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement.
- [ ] **Step 4:** NL over `extension/cjw_newsletter/tests/`; expect PASS.
- [ ] **Step 5:** Commit `Added: With queue delivery the newsletter cron makes sure every open send has its job`.

## Task 5.1: Queue state in the admin

**Files:**
- Create: `design/standard/templates/newsletter/queue/send_state.tpl`, `design/admin4/templates/newsletter/queue/send_state.tpl`,
  `classes/runnable/views/newsletter/send_unknown.php`, `modules/newsletter/send_unknown.php` (entry, as the other views)
- Modify: both `cjw_newsletter_edition_send_statistic.tpl`, `modules/newsletter/module.php` (view `send_unknown`,
  function `send`), `classes/queue/cjwnewsletterqueuedelivery.php` (`sendState( $send ): array` for the template)
- Test: `tests/cjwNewsletterAdmin4Test.php` (extended), `tests/cjwNewsletterQueueSendStateTemplateTest.php`

**Scenarios:** Editor without job queue access; Send delivered by the cron; Send again; Close.

- [ ] **Step 1:** Failing tests: the admin4 part exists, is included, uses the admin4 classes the existing test checks,
  links `expqueue/job/` only inside a check of `expqueue/view`, posts with a form token; the standard part says
  "delivered by the cron" when not in effect; `sendState()` returns `mode`, `job`, `counts`.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement templates, view (POST only, `resolveUnknown()`), module entry.
- [ ] **Step 4:** NL; expect PASS. LINT.
- [ ] **Step 5:** Commit `Added: The send statistic shows the queue state and resolves items of unknown outcome`.

## Task 5.2: Console

**Files:**
- Modify: `classes/runnable/commands/php_queue.php`
- Test: `tests/cjwNewsletterQueueCommandTest.php`

- [ ] **Step 1:** Failing test: `--unknown` lists send id and count; `--resolve-unknown=7 --action=close` calls
  `resolveUnknown( 7, 'close' )`; a missing or wrong `--action` exits non-zero with a message.
- [ ] **Step 2:** NL; expect FAIL.
- [ ] **Step 3:** Implement (options in the `=` form, documented in the help text).
- [ ] **Step 4:** NL; expect PASS.
- [ ] **Step 5:** Commit `Added: The queue command lists and resolves newsletter items of unknown outcome`.

## Task 5.3: Documentation and translations

**Files:**
- Create: `extension/cjw_newsletter/doc/queue-delivery.md`
- Modify: `doc/deliverability.md`, `README.md`, `CHANGELOG` (`Unreleased`), `doc/upgrade-4.3.md` or the next upgrade
  page (status values 2 and 3, downgrade), `translations/ger-DE/translation.ts`

- [ ] **Step 1:** Write `doc/queue-delivery.md`: switch and conditions, workers (cron part `expqueue`, systemd), the
  three job types and classes, resources and the overshoot when `MaxConcurrent` is raised, claim and unknown items,
  the cron parts stay, switching off.
- [ ] **Step 2:** Cross-reference and CHANGELOG lines; ger-DE strings of the new templates and view.
- [ ] **Step 3:** LINT; NL over the template tests.
- [ ] **Step 4:** Commit `Added: Documentation of the queue delivery of the newsletter`.

## Task 6.1: Verify

- [ ] **Step 1:** NL over `extension/cjw_newsletter/tests/`, NLDB over the database tests, LINT, REF; record each
  command and result in `verify.md`.
- [ ] **Step 2:** Confirm README and `doc/queue-delivery.md` describe the new behaviour; commit `verify.md`.

## Task 6.2: Carry to the package

- [ ] **Step 1:** Apply the same diff to the package clone on a branch; run its tests.
- [ ] **Step 2:** Open the PR to `se7enxweb/cjw_newsletter`; archive this change once `composer.json` here requires
  the release that carries it.
