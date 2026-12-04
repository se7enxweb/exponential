# Design

## Context

Read against `extension/cjw_newsletter` (cjw_newsletter 4.3.x) and `extension/expqueue` in this tree on 2026-11-30.

**How a send goes out today.** `CjwNewsletterRunner` holds the work of the two cronjob parts, the console command
`ext:cjw_newsletter:queue` and the admin's "run now" (`CjwNewsletterJob`, a background process):

- `queueCreate()` → `doQueueCreate()`: extension point `queueCreateBefore` (the recurring sends, the welcome series
  make their sends here, `CjwNewsletterSeriesHooks::queueCreateBefore()`), confirms pending users of the user
  registration, wakes sends in `STATUS_WAIT_FOR_SCHEDULE` whose `mailqueue_process_scheduled` has come, and creates one
  `cjwnl_edition_send_item` per approved subscription and output format for every send in `STATUS_WAIT_FOR_PROCESS`
  (filter `sendRecipients`: segments, series members), then `sendQueueCreated` per send.
- `queueProcess()` → `doQueueProcess()`: `queueProcessBefore` (the SMS queue, the A/B winner), then per send in
  `MAILQUEUE_CREATED`/`MAILQUEUE_PROCESS_STARTED`: `sendProcessAllowed` (A/B wait, pause), with
  `[ThrottleSettings] Throttle=enabled` a batch (`CjwNewsletterDeliverability::startBatch()`, rows in
  `cjwnl_send_batch`, limits per transport and minute/hour in `cjwnl_throttle_state`, `CjwNewsletterThrottle`), the
  due items (`dueItems()`: `STATUS_NEW` and `next_retry <= now`), per item `itemBeforeSend` → `CjwNewsletterMail::sendEmail()`
  → status `STATUS_SEND`, a temporary refusal → `CjwNewsletterBounce::sendFailed()` → `scheduleRetry()` (status stays
  new, `retry_count`, `next_retry = now + RetryDelay * 2^count`, reopens a finished send), a permanent refusal → hard
  bounce, refused by the e-mail preferences → `STATUS_ABORT`; `itemSent`; `endBatch()`; the send is finished when
  `items_count == items_send + items_abort`.
- Both runs take a file lock (`CjwNewsletterRunner::lock()`, `flock` in `eZSys::cacheDirectory()`): one run per kind
  **per host**. The item is marked sent after `sendEmail()` returned; a process that dies in between leaves it new.
- `CjwNewsletterEditionSend::getSendItemsStatistic()` counts all, new and sent items and takes **everything else** as
  aborted (`items_abort = count - new - sent`).
- The confirmation mail: `CjwNewsletterUser::sendSubcriptionMail()` renders the template and sends with
  `TransportMethodDirectly` inside the request; the result is returned, nothing is retried.

**expqueue** (`extension/expqueue`, package `se7enxweb/expqueue`): `expQueue::enqueue( $type, $payload, $options )`
with `class`, `priority`, `idempotency_key` (unique per type among active jobs and done jobs younger than
`IdempotencyWindow`, default 86400 s), `resource` (concurrency key, `[QueueResource_<key>] MaxConcurrent`, defaults in
`[ResourceSettings]`), `not_before`, `external_ref` (stored, 120 characters, queryable through `expQueue::count()`/
`listJobs()`), `max_attempts`, `timeout`. `expQueue::withLock()` takes the dispatcher lock (a database row across
hosts, `DatabaseMutex=auto`). Handlers implement `expQueueHandler::run( $job, $context )` or extend
`expQueueHandlerBase` (`validate()`, `describe()`); `run()` returns an array (done) or `expQueueResult::done()/retry()/
fail()/defer( $seconds )/hold()`; `defer` reschedules without using an attempt; any exception other than
`expQueuePermanentException` is retryable (`RetryBase`, `MaxBackoff`); after `max_attempts` the job is dead. Workers
run from `runcronjobs.php -q expqueue` (a slice of `CronMaxSeconds` each minute), `./console ext:expqueue:work` or a
systemd service, **never in a web request or a Velocity worker**; producers may run anywhere. `expQueue::installed()`
says whether its tables exist. The pattern of an optional use is `expWorkflowExpQueue` (D:add-workflow-jobs-and-timers/7):
an interface with an expqueue implementation behind `available()`.

## Goals / Non-Goals

**Goals:**
- Deliver sends through expqueue when the site has it, without changing what is sent, to whom, or how failures and
  limits are handled.
- At most one delivery of each item, across processes and hosts, also while the cron fallback runs.
- No change at all for a site that does not switch it on.

**Non-Goals:**
- SMS through expqueue; several workers on one send; a new rate-limit mechanism (the throttle stays the one);
  changes to expqueue or the kernel; a new database table.

## Decisions

### D1 Carried by cjw_newsletter, expqueue optional
All code is in `extension/cjw_newsletter`; expqueue is used only through its public API and only after
`CjwNewsletterQueueDelivery::inEffect()` (D2). `composer.json` of the package lists `se7enxweb/expqueue` under
`suggest`. The newsletter talks to the queue through an interface `CjwNewsletterQueue` (`enqueue()`, `activeJobFor()`,
`lastJobFor()`, `available()`) with the implementation `CjwNewsletterExpQueue`, as expworkflow does; the tests use a
fake. No kernel edit, no expqueue edit.

### D2 The switch and when it is in effect
`cjw_newsletter.ini [QueueDeliverySettings] QueueDelivery=disabled` (default). In effect when `enabled`, `expqueue` is
in `eZExtension::activeExtensions()` of the current siteaccess, and `expQueue::installed()`. `class_exists( 'expQueue' )`
alone is not enough: the autoload array may know the classes of an extension that is not active in this siteaccess.
The newsletter dashboard block of deliverability shows the setting and, when it is on but not in effect, the reason
(not active, tables missing). The setting lives in the extension's INI and is overridden per site in
`settings/override/cjw_newsletter.ini.append.php` or a siteaccess, like every other newsletter setting.

### D3 Three job types
Registered in a new `extension/cjw_newsletter/settings/expqueue.ini.append.php` (read only when expqueue reads it):

| Type | Handler | Payload | Does |
|---|---|---|---|
| `cjw_newsletter.queue_create` | `CjwNewsletterQueueCreateHandler` | `reason` | `CjwNewsletterRunner::queueCreate( $out, 'queue' )`, the same run as the cron part |
| `cjw_newsletter.deliver_send` | `CjwNewsletterDeliverSendHandler` | `send_id` | one batch of one send (D4) |
| `cjw_newsletter.system_mail` | `CjwNewsletterSystemMailHandler` | `newsletter_user_id`, `mail` (`confirmation`/`information`), `request` | the subscription mail again (D9) |

Payloads carry ids only, never an address (the job admin shows payloads). `queue_create` uses class `editorial`
(`[QueueDeliverySettings] CreateClass`), `system_mail` class `interactive`, `deliver_send` the class of D5. Timeouts:
`queue_create` 600 s, `deliver_send` 600 s, `system_mail` 60 s; `MaxAttempts` 5 (expqueue default) for all.

### D4 One delivery job per send, one batch per run
`deliver_send` runs: fetch the send (gone → done); aborted or finished with nothing due → done; `sendProcessAllowed`
false → `defer( 60 )`; else take one batch with the existing `CjwNewsletterDeliverability::startBatch()` — but always,
not only with `Throttle=enabled` (D6) — send it through the shared item loop of the runner (D8), `endBatch()`, and then:
items due now → `defer( 1 )`; else the earliest of: the end of the transport's pause (`pausedUntil`), the start of the
next throttle window when the limit refused (`startBatch()` returned false), `finished + PauseBetweenBatches`, the
earliest `next_retry` of a new item → `defer( that - now )`; nothing new and nothing claimed → the finishing step of
`doQueueProcess()` (status `MAILQUEUE_PROCESS_FINISHED`) and done. `progress()` after every 50 items keeps the lease.
The runner's code for one send is moved out of `doQueueProcess()` into `CjwNewsletterRunner::processSend( $send, $out,
&$totals )` so the cron and the job share it line for line.

**One active job per send.** The producer (`CjwNewsletterQueueDelivery::ensureDelivery( $send )`) runs inside
`expQueue::withLock()`: it counts jobs of type `deliver_send` with `external_ref = 'cjw_newsletter:send:<id>'` in the
active states (`queued`, `ready`, `running`, `retry`, `held`); none → enqueue with that `external_ref` and
`idempotency_key = 'cjwnl-send:<id>:<now>'`. Alternative: a fixed idempotency key `cjwnl-send:<id>` — rejected, a done
job keeps the key for `IdempotencyWindow` (a day) and a send reopened by a retry within that day would get no job. Even
if two jobs ran (a lease reaped while the first still works), the claim (D7) keeps every item to one delivery.

### D5 Classes, priorities and the concurrency per transport
Edition sends: `[QueueDeliverySettings] EditionClass=bulk`; sends made by a welcome series (`cjwnl_series_member
.pending_send_id` points to them, `CjwNewsletterSeries` knows its step sends): `SeriesClass=interactive`. Resource
`cjw_newsletter.<transport>` with `<transport>` = `CjwNewsletterDeliverability::transportOf( $send )`. The package's
`expqueue.ini.append.php` sets `[QueueResource_cjw_newsletter.smtp]`, `.sendmail`, `.file` `MaxConcurrent=1`,
`MinConcurrent=1`, `Adaptive=disabled`: the throttle's `acquire()`/`record()` pair is not atomic, so two batches of one
transport at once could both get the whole remaining minute. A site that raises `MaxConcurrent` accepts an overshoot of
up to one batch per extra worker; `doc/queue-delivery.md` says so.

### D6 Batches always in queue mode, the throttle unchanged
In queue mode every run of a send is a batch row in `cjwnl_send_batch` — the claim needs its id (D7). With
`Throttle=disabled` `CjwNewsletterThrottle::acquire()` already returns everything wanted (pause excepted), so
`startBatch()` gets a parameter `$always` that skips its `enabled()` early return; the limits are still applied only
with `Throttle=enabled`. `BatchSize` (200) is the batch size in both modes. No new rate setting: the rate per transport
is `[ThrottleSettings] MaxPerMinute[<transport>]`/`MaxPerHour[<transport>]`, as today.

### D7 The claim: two new item states, no new column
`CjwNewsletterEditionSendItem::STATUS_SENDING = 2` and `STATUS_UNKNOWN = 3` (0, 1, 9 are taken). A batch claims its
items in one statement and reads back what it got:

```
UPDATE cjwnl_edition_send_item SET status = 2, batch_id = <batch id>, processed = <now>
 WHERE edition_send_id = <send> AND status = 0 AND next_retry <= <now> AND id IN ( <ids of dueItems()> )
SELECT ... WHERE batch_id = <batch id> AND status = 2
```

The batch id is unique (auto increment), so the read-back proves the row is ours — the same write-then-read pattern as
`expQueue::casUpdate()`, and it needs no affected-rows count, which `eZDBInterface` does not offer. `processed` holds
the claim time until the item is sent (then the send time, as today); `batch_id` was already written per item by
`itemHandled()`. Alternative: a `claim_token` column — rejected, a schema update for nothing the two columns cannot
carry.

After `sendEmail()`: sent → `STATUS_SEND`; temporary → `scheduleRetry()` (status back to new, as today); permanent,
refused, failed → `STATUS_ABORT`, as today. Every one of these writes has `AND status = 2 AND batch_id = <batch>` in
its `WHERE`, so a batch never overwrites what another decided.

**At most once, confirmed by the owner.** An item whose outcome is unknown is never sent again without an
administrator's decision; a possible lost mail is preferred over a possible duplicate. Alternative rejected: at least
once (automatic retry of unknown items), the behaviour of the 4.3 cron path, which can send a mail twice.

**Unknown outcome.** At the start of every delivery run and of the cron part's dispatch, items of the send in
`STATUS_SENDING` with `processed < now - ClaimTimeout` (`[QueueDeliverySettings] ClaimTimeout=900`, longer than the
job timeout plus expqueue's `LeaseMargin`) become `STATUS_UNKNOWN`. They are never claimed again by themselves.
Admin and console: "send again" → `STATUS_NEW`, `next_retry = 0`; "close" → `STATUS_ABORT`; each an audit event
`system.cjw_newsletter.unknown_items` with send id, count and action (not the addresses), when `expAudit` exists.

**Statistic and finishing.** `getSendItemsStatistic()` adds `items_sending` and `items_unknown`; `items_abort` becomes
`count - new - sent - sending - unknown`. Finished means no item new or sending: `items_count == items_send +
items_abort + items_unknown`. Without queue delivery no item ever reaches 2 or 3, so the figures stay what they were.

### D8 The cron path in queue mode and the fallback
`doQueueProcess()` keeps `queueProcessBefore` (SMS queue, A/B winner) in every mode. Then per send:

- queue delivery in effect → `CjwNewsletterQueueDelivery::dispatch( $send )`: mark stale claims unknown (D7); if the
  newest `deliver_send` job of the send is dead → nothing (the send waits for an administrator, the statistic says so);
  else `ensureDelivery()`. No mail is sent by the cron.
- not in effect → `processSend()` as today; when `QueueDelivery=enabled` (on, but not in effect) it claims as in D7,
  so a worker on another host that still runs never meets the cron on the same item. With `QueueDelivery=disabled` the
  item loop is the 4.3 code path without claims.

`queueCreate()` stays as it is in every mode; in queue mode `sendQueueCreated` (D10) adds the delivery job, so a send
created by the cron part is delivered by a worker.

### D9 Transactional mails
The confirmation and information mails stay synchronous in the request (`sendSubcriptionMail()`): the person reads
"check your mailbox" a second later, and jobs never run in the request. Only a **temporary** failure
(`CjwNewsletterBounce::kindOfCode()` soft, or the connection pattern of `sendFailed()`) is handed to
`cjw_newsletter.system_mail` when queue delivery is in effect, with `idempotency_key = 'cjwnl-mail:<user id>:<mail>:
<request id>'` (request id: a random value of the request, so a reload asks again, a retry of the job does not). The
handler renders the template again for the user (status still pending for a confirmation; else done without sending)
and sends with `TransportMethodDirectly`; temporary failure → retryable exception (expqueue's back-off), permanent →
`expQueuePermanentException` and the existing bounce handling of the user.

The first welcome-series step: `CjwNewsletterSeries::enterApproved()` runs in `subscriptionStatusChanged`. The new
handler (D10), registered after `CjwNewsletterSeriesHooks`, queues `queue_create` when the subscription's list has an
active series whose first step's delay is 0, with `idempotency_key = 'cjwnl-create:<minute>'`: the run makes the step
send (`queueCreateBefore`), creates its items, and `sendQueueCreated` queues its delivery. Fifty approvals in a minute
make one run. In bulk (`$bulk`, imports) nothing is queued, as the series itself does not enter in bulk.

### D10 Hooks
A new handler `CjwNewsletterQueueDeliveryHooks` in its own block of `cjw_newsletter.ini [ExtensionPointSettings]
Handlers[]`, after the series block:

- `sendFormStored( $send, ... )`: status `WAIT_FOR_PROCESS` → `queue_create` now; `WAIT_FOR_SCHEDULE` → `queue_create`
  with `not_before = mailqueue_process_scheduled`, `idempotency_key = 'cjwnl-create:<scheduled minute>'`.
- `subscriptionStatusChanged( ... )`: D9.
- `sendQueueCreated( $send, $cli )`: `ensureDelivery( $send )`.
- `dashboardSummary( $summary )`: the state of D2 and the totals of jobs per state for the three types.

Every method returns at once when queue delivery is not in effect. A failure to queue (`expQueueException`: quota,
busy lock) is logged with `CjwNewsletterLog` and left to the cron safety net (D8); it never breaks the send form or the
subscription.

Recurring sends (`ext:cjw_newsletter:schedule`) are made in `queueCreateBefore` by the cron's create part; their
creation is not queued ahead of time. A later change can queue it at the next recurrence.

### D11 Admin and console
`cjw_newsletter_edition_send_statistic.tpl` (design/standard and design/admin4; admin2 unchanged, it is not
maintained for new features) gets a part `design:newsletter/queue/send_state.tpl` with: "delivered by the cron" or
the job's state, next run (`not_before`), attempts and last error (first line), link `expqueue/job/<uuid>` only when
the user has `expqueue/view`; the counts of D7; for unknown items the buttons "Send again" and "Close", posted to a
new view `newsletter/send_unknown` (built like `newsletter/send_abort`) with policy `newsletter/send` and a form token. Console: `ext:cjw_newsletter:queue --unknown` lists sends with unknown items, `--resolve-unknown=<send
id> --action=resend|close` resolves them (long options in the `=` form).

### D12 Tests
Kernel-free unit tests with the fake queue: availability (D2), `ensureDelivery()` one-active-job rule, the defer
computation of D4 (pure function over send state, batches, throttle windows, retries), the hooks of D10, the
idempotency keys. A database test (group `database`, throwaway database, `ezpDatabaseTestCase`) for the claim of D7: two
batches claiming the same due items get disjoint sets; a guarded write of another batch changes nothing; stale claims
become unknown; the statistic and the finishing rule. A handler test with the fake transport (`TransportMethodCronjob=file`)
for `deliver_send`: one batch sent, deferred, finished; a permanent failure aborts one item and the job is done. The
templates get the existing template tests of the package (`cjwNewsletterAdmin4Test`).

## Risks / Trade-offs

- **Unknown items need a person.** At-most-once means a killed worker can leave a few recipients without the edition
  until an administrator decides. Accepted: a duplicate edition annoys every recipient of the batch and hurts the
  sender's reputation; an unknown item is counted and shown.
- **Throughput per send is one worker.** Large editions are bound by the transport's rate limit long before one worker
  is; parallelism across sends covers the rest.
- **Cron safety net latency.** A job lost to a queue failure is queued again by the next cron run of the send part;
  sites without that cron part lose the net. `doc/queue-delivery.md` says the cron parts stay.
- **Throttle overshoot** when `MaxConcurrent` is raised (D5): documented.
- **Status values 2 and 3** are unknown to older code: a downgrade of the package after queue delivery ran must first
  resolve them (`--resolve-unknown`) and wait for running batches; written in the upgrade notes.

## Migration Plan

No database update. Existing installations: nothing changes until `QueueDelivery=enabled` and expqueue is active and
installed (`./console ext:expqueue:install-schema` or its SQL). Switching on: enable expqueue in the siteaccess, run a
worker (cron part `expqueue` every minute or the systemd service), set `QueueDelivery=enabled`, clear the INI cache.
Switching off: set `disabled`; open sends continue with the cron at its next run (items claimed by a running job finish
with it; stale ones become unknown and are shown). Rollback of the code: resolve unknown items first (above).
