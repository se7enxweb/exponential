---
title: Queue delivery for newsletters
audience: businesses, admin, hosting
category: business-solutions
order: 75
summary: How cjw_newsletter 5.0.0 sends editions through the job queue of Exponential instead of waiting for cron - switching it on, what changes for editors, why every mail goes out at most once, what "unknown outcome" means, and how an administrator sends such items again or closes them.
keywords: queue delivery, job queue, expqueue, worker, newsletter sending, at most once, unknown outcome, send again, close, ClaimTimeout, batch, cron, dead letter, subscription confirmation
type: help
---
# Queue delivery for newsletters

Does your newsletter start only when cron runs, and do you worry that a crash sends some mails twice? Queue delivery
answers both. This page is for the administrator or hosting partner who switches it on, and for the manager who needs
to know what changes. It needs **cjw_newsletter 5.0.0** or later.

## Contents

1. [What queue delivery does](#what-queue-delivery-does)
2. [Switching it on](#switching-it-on)
3. [Is it in effect](#is-it-in-effect)
4. [What changes for editors](#what-changes-for-editors)
5. [At most once, and unknown outcome](#at-most-once-and-unknown-outcome)
6. [Send again or close](#send-again-or-close)
7. [Keep the cron parts running](#keep-the-cron-parts-running)
8. [Subscription mails](#subscription-mails)
9. [Switching it off and downgrading](#switching-it-off-and-downgrading)
10. [Queue delivery checklist](#queue-delivery-checklist)

## What queue delivery does

Without queue delivery, two cron parts send a newsletter: one builds the queue of a send, the other sends it. Both wait
for the cron interval ([Newsletter mail delivery](newsletter-mail-delivery.md#the-cron-parts)).

With queue delivery, the newsletter hands this work to the job queue of Exponential, the extension
[expqueue](../../../features/6.0/extensions/expqueue.md):

- a job builds the queue of a send as soon as there is something to build;
- each send gets one delivery job; it sends one batch, frees the worker and comes back when the next batch may go;
- every recipient is claimed in the database before the mail goes out, so each mail is sent **at most once**.

Queue delivery is **off by default**. Switched off, or without expqueue, everything works as before.

## Switching it on

The administrator does this once, on the site that sends newsletters:

1. Activate the extension `expqueue` in the siteaccesses that send newsletters: the administration and the siteaccess
   of the cron.
2. Install its tables: `./console ext:expqueue:install-schema`.
3. Run a worker: the cron part `expqueue` every minute (`php runcronjobs.php -q -s <siteaccess> expqueue`), or the
   systemd service of expqueue. Workers never run inside a web request.
4. Switch the feature on in `settings/override/cjw_newsletter.ini.append.php`:

   ```ini
   [QueueDeliverySettings]
   QueueDelivery=enabled
   ```

5. Clear the INI cache (`php bin/php/ezcache.php --clear-tag=ini`) and reload PHP-FPM.

The full reference, with job types, classes and concurrency, is the package's
[queue-delivery.md](https://github.com/se7enxweb/cjw_newsletter/blob/5.0.0/doc/queue-delivery.md).

## Is it in effect

Queue delivery is in effect only when all three are true:

- `QueueDelivery=enabled`;
- `expqueue` is active in the current siteaccess;
- the tables of expqueue exist.

The newsletter dashboard (**Newsletter** in the top menu) has a block **Queue delivery**. It says whether the feature
is in effect. When it is switched on but not in effect, it says why, for example "expqueue not active" or "tables
missing".

## What changes for editors

Editors write, test and send editions as before ([Writing and sending editions](writing-and-sending-editions.md)).
What they notice:

- A send starts within the worker's next rounds, not at the next cron run.
- A scheduled send starts at its time.
- The first step of a welcome series goes out within about a minute after the subscription is approved.
- Each send goes out batch by batch (`[ThrottleSettings] BatchSize`), within the rate limits of
  [Newsletter mail delivery](newsletter-mail-delivery.md#rate-limits-and-batches). One batch per transport runs at a
  time, so two sends over the same transport take turns.
- Bounces, retries of refused mails and refusals by the e-mail preferences work exactly as before.

## At most once, and unknown outcome

Before a mail goes out, its recipient is marked **being sent** for the batch that sends it. The result is written
after the mail server answered.

What happens when a worker dies in the middle of a batch? The mails of that batch may or may not have gone out. After
15 minutes (`[QueueDeliverySettings] ClaimTimeout`, 900 seconds) these recipients become **unknown outcome**.

> **Note**
> Items of unknown outcome are **never sent again by themselves**. A possibly lost mail is preferred over a possible
> duplicate. A person decides.

An item of unknown outcome counts as done, so the send can still finish.

## Send again or close

An administrator decides what happens to items of unknown outcome:

- In the administration: open the edition's **statistic** and its **Delivery** part. **Send again** makes the items
  due at once, and a finished send is opened again. **Close** marks them aborted. Both need the policy
  `newsletter/send`.
- On the console:

  ```bash
  ./console ext:cjw_newsletter:queue --unknown                                  # the sends with unknown items
  ./console ext:cjw_newsletter:queue --resolve-unknown=<send id> --action=resend
  ./console ext:cjw_newsletter:queue --resolve-unknown=<send id> --action=close
  ```

Which one should you choose? Send again when a missing mail matters more than a duplicate, for example a notice
every reader must get. Close when a duplicate would annoy readers more than a gap, for example a regular newsletter.

With the audit trail on, each decision is recorded with the send, the count and the action, never with an address.

## Keep the cron parts running

Keep the newsletter cron parts `cjw_newsletter` and `cjw_newsletter_mailbox` in the crontab. With queue delivery they
are the safety net:

- the part that builds queues runs as before, and each send it builds gets its delivery job;
- the part that processes the queue sends no newsletter mail any more; it turns stale items into unknown outcome and
  queues a delivery job again when a worker lost one;
- a delivery job that failed for good (a **dead** job) is left to an administrator. Retry it in the job queue of the
  administration (`expqueue/job/<id>`) or with `./console ext:expqueue:retry`. The send's statistic says when this is
  the case.

A queue that refuses work (a quota, a busy lock) never breaks the send form. The refusal is logged, and the cron picks
the work up at its next run.

## Subscription mails

Confirmation and information mails are still sent at once, during the visitor's request, so the visitor reads "check
your mailbox" a second later. When that fails for a **temporary** reason (the mail server is down or answers "try
later"), a job now sends the mail again. A permanent failure bounces the address as before.

## Switching it off and downgrading

Set `QueueDelivery=disabled` and clear the INI cache. Open sends continue with the cron at its next run.

Before you downgrade the package to a release older than 5.0.0:

1. Resolve every item of unknown outcome (**Send again** or **Close**, or `--resolve-unknown`).
2. Wait until no item is **being sent**.

Older releases do not know these two states.

## Queue delivery checklist

- [ ] cjw_newsletter 5.0.0 or later installed.
- [ ] `expqueue` active in the administration and the cron siteaccess; its tables installed.
- [ ] A worker runs every minute, as cron part or systemd service.
- [ ] `QueueDelivery=enabled` set, INI cache cleared, PHP-FPM reloaded.
- [ ] The dashboard block **Queue delivery** says it is in effect.
- [ ] The newsletter cron parts still run.
- [ ] Someone checks the dashboard for unknown items and dead jobs after each large send.

## Related pages

- [Newsletters for businesses](README.md)
- [Newsletter mail delivery](newsletter-mail-delivery.md)
- [Writing and sending editions](writing-and-sending-editions.md)
- [expqueue](../../../features/6.0/extensions/expqueue.md)
- [Cronjobs](../../../guides/cronjobs.md)
- [Free documentation](../../free-documentation.md): this page is free to copy, translate and improve under the GNU FDL 1.3.

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../partners/partners-start-here.md) and [How to apply](../../partners/how-to-apply.md).
<!-- exp-partner-block:end -->
