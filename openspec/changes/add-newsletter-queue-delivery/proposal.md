# Proposal

Redmine: to be created. Until then this change has no ticket number; the link will be
`https://pm.team.in-mv.com/issues/<n>` once the ticket exists.

Meant for upstream (se7enxweb). The code lands in the package `se7enxweb/cjw_newsletter` (`extension/cjw_newsletter`
in this tree, carried to the package clone as the same diff); this change is the plan. Written for any Exponential
installation. `se7enxweb/expqueue` stays optional: without it nothing changes.

Builds on what cjw_newsletter 4.3 already has: the batches and rate limits of the transports, the retry of temporary
refusals with growing delays and the hard bounce of permanent ones (`[ThrottleSettings]`, deliverability), the welcome
series (`add-newsletter-welcome-series`), the segments (`add-newsletter-segments`) and the VERP return path and
unsubscribe headers (`add-mail-bulk-sender-headers`). None of them changes its behaviour.

## Why

cjw_newsletter sends from two cronjob parts: one creates the queue of a send (one item per recipient), the other sends
the items. Both run on the cron interval, one process at a time, guarded by a file lock on the host that runs them.
That has three consequences:

- **Waiting.** A send started from the send form, a scheduled send whose time has come, or the first step of a
  welcome series for a subscriber who just confirmed waits for the next cron run of the create part, and then for the
  next run of the send part. With a cron every five or fifteen minutes, a "welcome" arrives a quarter of an hour late.
- **One process, one host.** A large edition is sent by one process; nothing spreads it over workers, and the file
  lock does not protect two hosts that both run the cron.
- **Possible duplicates.** An item is marked sent after its mail went out. A process that dies between the two (a
  timeout, a deploy, a killed cron) leaves the item new, and the next run sends the mail again.

Exponential ships a job queue, expqueue, with workers, priority classes, concurrency limits per resource, retries and a
dead letter. The newsletter does not use it.

## What Changes

- **Queue delivery, switched on per installation.** When it is on and expqueue is active and installed in the
  siteaccess, the newsletter hands its work to expqueue instead of waiting for the cron:
  - creating the queue of a send runs as a job as soon as there is something to create (a send from the send form,
    a scheduled send at its time, a welcome-series step that is due now), not at the next cron run;
  - each send that has items to deliver gets **one delivery job**. The job sends one batch, then gives the worker back
    and comes again when the next batch may go (the rate limits of the transport, the pause between batches, the
    earliest retry of a refused item). Sends of different lists run side by side, within a concurrency limit per
    transport;
  - edition sends go into the bulk priority class, welcome-series steps into the interactive class, both settable.
- **At most once per item.** Before a mail is sent, its item is claimed in the database for the batch that sends it;
  a second worker, a retried job or the cron cannot take the same item. An item whose sender disappeared after the
  claim is never sent again by itself: after a timeout it is marked as "outcome unknown", counted apart, and an
  administrator decides whether to send it again or close it. The claim applies to the cron path as well while queue
  delivery is on, so a cron fallback and a worker that still runs never send the same item twice.
- **Failures stay per recipient.** A temporary refusal is retried with the existing growing delays, a permanent one is
  a hard bounce of that recipient, a mail the e-mail preferences refuse is closed — exactly as today. None of them fails
  the job or stops the send. A delivery job fails only when the send itself cannot be worked on (for example the
  database is gone); then it is retried by expqueue and, after its attempts, lands in the dead letter, which the
  newsletter admin shows on the send.
- **Transactional mails at once.** The opt-in confirmation keeps being sent within the subscription request, as today;
  when that send fails temporarily, it is no longer lost but retried by a job. A welcome series whose first step is due
  at entry sends that step within the next worker round instead of the next cron run.
- **Fallback to the cron.** With queue delivery off, expqueue not active in the siteaccess or its tables missing, the
  two cronjob parts work as today. With queue delivery on, the cron parts stay the safety net: the create part runs as
  before, and the send part, instead of sending, makes sure every open send has its delivery job (a job lost with a
  worker is queued again) and runs the parts other features hook into (the SMS queue, the choice of an A/B winner).
- **Queue state in the admin.** The statistic of a send (standard and admin4 designs) shows how it is delivered (cron
  or queue), the state of its delivery job (waiting until, running, retrying, dead) with a link to the job for users
  who may view the job queue, and the items that are claimed, sent, waiting for a retry, closed and of unknown outcome,
  with the actions "send again" and "close" for the unknown ones. The console command of the queue lists and resolves
  them as well.

## Capabilities

### New Capabilities
- `newsletter/queue-delivery`: sending newsletter sends through the job queue, the claim of an item, the unknown
  outcome, the cron fallback and the queue state of a send.

### Modified Capabilities
- none.

## Impact

- Newsletter `extension/cjw_newsletter`: `settings/cjw_newsletter.ini` (new group `[QueueDeliverySettings]`), a new
  `settings/expqueue.ini.append.php` (three job types, the resources of the transports), new classes for the queue
  bridge and the three handlers, the runner (claim, dispatch mode), the send item (two new status values), the send
  (statistic), the series hooks and the subscription mail (hand-off to the queue), the cronjob part of the send queue,
  the statistic templates of the standard and admin4 designs, the console command `ext:cjw_newsletter:queue`, tests,
  `doc/queue-delivery.md`, `doc/deliverability.md`, README, CHANGELOG, translations.
- expqueue: none (used through its public API: `expQueue::enqueue()`, `withLock()`, `count()`, `listJobs()`,
  `fetch()`, `expQueueResult`). Package `composer.json` gets expqueue as `suggest`, not `require`.
- Database: no new table or column (design D7). Two new values of `cjwnl_edition_send_item.status`.
- Kernel: none.

## Out of scope

- SMS sends: their queue stays where it is (the send part of the cron and its extension point). A later change if SMS
  should go through expqueue as well.
- Splitting one send over several workers at once: one delivery job per send; the parallelism is across sends. A later
  change if one huge edition must go faster than one worker sends it.
- The mail rendering of an edition, layouts for editions, AI assistance for subjects: separate changes.
- Workflow actions that send newsletter mail (`add-workflow-jobs-and-timers`, `add-workflow-outward-action-safeguards`):
  they create sends or series entries through the newsletter; how those are delivered is this change, unchanged for them.
- A GraphQL API for subscriptions: a separate change.
