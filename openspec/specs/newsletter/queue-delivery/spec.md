# newsletter/queue-delivery Specification

## Purpose

Newsletter sends are delivered by the workers of the job queue when the site uses it: soon after they are due, spread
over workers, each recipient's mail at most once, with the cron as the fallback and the state visible in the admin.

## Requirements

### Requirement: Queue delivery is optional and falls back to the cron
Queue delivery SHALL be off by default. It SHALL be in effect only when it is switched on in the newsletter settings,
the job queue is active in the siteaccess and its tables exist. When it is not in effect, newsletter sends SHALL be
created and sent by the cronjob parts as before, and nothing SHALL be queued.

#### Scenario: Default
- **WHEN** queue delivery is not switched on
- **THEN** the cronjob parts create and send the queue as before and no job of the newsletter is queued

#### Scenario: Switched on without the job queue
- **WHEN** queue delivery is switched on but the job queue is not active in the siteaccess, or its tables are missing
- **THEN** the cronjob parts send as before, and the newsletter dashboard says that queue delivery is switched on but
  not available and why

#### Scenario: Switched on with the job queue
- **WHEN** queue delivery is switched on and the job queue is active and installed
- **THEN** the cronjob part that sends the queue no longer sends mails itself; it makes sure every open send has a
  delivery job

### Requirement: Creating the queue is queued when work becomes due
With queue delivery in effect, the creation of the newsletter queue SHALL be queued as a job when a send is made for
immediate sending, when a scheduled send is stored (not starting before its time), and when a subscriber enters a
welcome series whose first step is due at once. The job SHALL do the same as the cronjob part that creates the queue.

#### Scenario: Send now
- **WHEN** an editor sends an edition now and a worker is running
- **THEN** the queue of the send is created and its first mails go out within the worker's next rounds, without waiting
  for the cron

#### Scenario: Scheduled send
- **WHEN** an editor schedules a send for 10:00
- **THEN** its queue is created by a job that does not start before 10:00

#### Scenario: Welcome series step due at entry
- **WHEN** a subscription to a list with an active welcome series whose first step has no delay becomes approved
- **THEN** that step is created and delivered by jobs without waiting for the cron

### Requirement: Close events share one creation run
Several events that need the queue created within the same minute SHALL lead to one creation job, not one per event.
Events inside a bulk operation such as an import SHALL queue nothing.

#### Scenario: Many confirmations at once
- **WHEN** fifty subscriptions of the same list are approved within one minute
- **THEN** one creation job is queued for them, and each subscriber gets the first step once

#### Scenario: Import
- **WHEN** an import approves subscriptions
- **THEN** no creation job is queued by those approvals

### Requirement: One delivery job per send
Each send whose queue was created SHALL get a delivery job, and each send SHALL have at most one active delivery job.
The job SHALL end when the send is finished or aborted.

#### Scenario: Aborted send
- **WHEN** an administrator aborts a send while its delivery job waits
- **THEN** the job ends at its next run without sending, and its items stay as the abort left them

#### Scenario: Send reopened by a retry
- **WHEN** a finished send is reopened because one of its items is due for a retry, and its earlier job is done
- **THEN** a new delivery job is queued for it

### Requirement: Delivery goes batch by batch within the limits
A run of a delivery job SHALL send at most one batch, within the rate limits and the pause of the send's transport, and
SHALL then be scheduled again for the time the next batch may go, the pause ends, or the earliest refused item is due
for its retry. A job that waits SHALL not hold a worker.

#### Scenario: Rate limit reached
- **WHEN** the transport of a send may send 120 mails per minute and a batch of 120 went out
- **THEN** the delivery job is scheduled again for the start of the next minute and does not hold a worker meanwhile

#### Scenario: Only retries left
- **WHEN** every item left of a send waits for a retry, the earliest at 14:30
- **THEN** the delivery job is scheduled again for 14:30

#### Scenario: Send held back
- **WHEN** a feature holds a send back (for example an A/B test that waits for its winner)
- **THEN** the delivery job sends nothing and is scheduled again a minute later

### Requirement: Concurrency per transport
Sends of different lists SHALL be delivered side by side, at most as many per transport at once as configured, one by
default.

#### Scenario: Two sends, one transport
- **WHEN** two sends of different lists use the same transport and its concurrency is one
- **THEN** their batches go out one after the other, never at the same time

### Requirement: Each item is claimed before it is sent
With queue delivery switched on, an item SHALL be claimed for a batch before its mail is sent, and only the batch that
claimed it SHALL send it or record its result. A claimed item SHALL not be claimed again, whether by another job, a
rerun of the same job or the cronjob part.

#### Scenario: Two workers, one send
- **WHEN** a delivery job runs twice at the same time for the same send (a reaped lease, a second worker)
- **THEN** every item is sent by exactly one of them

#### Scenario: Cron fallback while a worker runs
- **WHEN** queue delivery is on, the job queue becomes unavailable for the cron process, and a worker still delivers a
  send
- **THEN** the cronjob part sends only items that no batch has claimed

### Requirement: Items of unknown outcome
An item that stays claimed longer than the claim timeout without a result SHALL be marked as of unknown outcome and
SHALL not be sent again without an administrator's action. Items of unknown outcome SHALL count as not delivered for
finishing the send.

#### Scenario: Worker killed after sending
- **WHEN** a worker is killed after an item's mail went out and before the item was marked sent
- **THEN** the item is not sent again by the next run; after the claim timeout it is shown as of unknown outcome

#### Scenario: Send again
- **WHEN** an administrator chooses "send again" for the items of unknown outcome of a send
- **THEN** those items are delivered by the next batch, and the choice is recorded in the audit log

#### Scenario: Close
- **WHEN** an administrator chooses "close" for them
- **THEN** they are closed like aborted items and the send can finish

### Requirement: Failures are recorded per recipient
A failed mail SHALL be handled per recipient as without queue delivery: a temporary refusal is retried later with a
growing delay, a permanent refusal is a hard bounce of the recipient, a mail refused by the e-mail preferences is
closed. A failed mail SHALL not fail the delivery job and SHALL not stop the send.

#### Scenario: One address refused
- **WHEN** one recipient's mail server refuses the address permanently in a batch of 200
- **THEN** that recipient is marked as hard bounced and the other 199 mails go out

#### Scenario: Mail server not reachable
- **WHEN** the transport cannot reach the mail server for a whole batch
- **THEN** the items wait for their retry as without queue delivery, and the delivery job is scheduled for the earliest
  retry

### Requirement: A dead delivery job stops the send
A delivery job SHALL fail only when the send cannot be worked on; it is then retried by the job queue and, after its
last attempt, stays in the dead letter. A send whose delivery job is dead SHALL not be delivered by the cron fallback
until an administrator retries the job.

#### Scenario: Dead delivery job
- **WHEN** a delivery job fails on every attempt because the send's data cannot be read
- **THEN** it ends in the dead letter, the send's statistic says so, and the cronjob part does not queue a new job for
  that send until the dead one is retried

### Requirement: Queueing never breaks the request
When queueing a job fails, the send form and the subscription SHALL complete as without queue delivery, the failure
SHALL be logged, and the cronjob parts SHALL pick the work up at their next run.

#### Scenario: Queue busy
- **WHEN** the job queue refuses a job while an editor sends an edition
- **THEN** the send is stored as usual and is delivered once the cron part of the send queue runs

### Requirement: Subscription mails are retried
The confirmation mail of a subscription SHALL be sent within the subscription request as before. When it fails with a
temporary error and queue delivery is in effect, it SHALL be sent again by a job with retries. The job SHALL carry only
identifiers, never the address, and SHALL send at most once per request.

#### Scenario: Mail server down at subscription
- **WHEN** a person subscribes while the mail server cannot be reached
- **THEN** the page shows the usual confirmation note, and the confirmation mail is sent by a job once the server is
  reachable again

#### Scenario: Without queue delivery
- **WHEN** queue delivery is not in effect and the confirmation mail fails
- **THEN** the behaviour is as before (the failure is logged, nothing is retried)

### Requirement: Queue state of a send in the admin
The statistic of a send SHALL show, in the standard and the admin4 designs, whether it is delivered by the cron or the
job queue; with the job queue, the state of its delivery job, its next run, and the counts of items claimed, sent,
waiting for a retry, closed and of unknown outcome. Only a user who may view the job queue SHALL get a link to the job.

#### Scenario: Editor without job queue access
- **WHEN** a user with the newsletter's send permission but without access to the job queue opens the statistic of a
  send delivered by the job queue
- **THEN** the state of the delivery job and the counts are shown, without a link to the job

#### Scenario: Send delivered by the cron
- **WHEN** queue delivery is not in effect
- **THEN** the statistic shows "delivered by the cron" and the counts as before

### Requirement: Resolving unknown items needs the send permission
The actions on items of unknown outcome SHALL require the newsletter's send permission. The newsletter's console command
for the queue SHALL list the items of unknown outcome per send and resolve them the same way.

#### Scenario: User without send permission
- **WHEN** a user without the newsletter's send permission posts "send again" for a send
- **THEN** the request is refused and no item changes

#### Scenario: Console
- **WHEN** an administrator runs the queue command to close the unknown items of a send
- **THEN** they are closed as by the admin action, and the command reports how many
