# Cronjob parts as single runs for a scheduler, and the expqueue runner

This page is for administrators who start cronjob parts from a scheduler instead of a crontab: AWS EventBridge
Scheduler, Google Cloud Scheduler, Kubernetes CronJobs, or several servers with the same crontab. From Exponential
6.0.15 a part can run as one invocation with a lock shared by every instance, a time budget and exit codes a scheduler
can act on. It is part of running Exponential serverless (Redmine #16915).

## A single run

```bash
php runcronjobs.php --script=indexcontent.php --time-budget=840
```

- **Shared lock:** the part takes a lock in the database table `exp_cron_lock` (made on first use), one row per
  siteaccess and part. A second start on any instance while it runs exits at once with code 4. A lock whose holder
  died ends after the budget plus 60 seconds.
- **Time budget:** scripts that work through a queue stop between items before the budget is used up and report that
  work remains: `indexcontent.php` (the search index queue) and `workflow.php` (waiting workflow processes). Other
  scripts run to their end. The next run continues where the queue stands.
- **Exit codes:** 0 done, 3 work remains, 4 already running, 1 failed (the error and the script are logged and the
  lock is released). A scheduler retries only on 1.
- **Cursor:** a script that walks a list instead of a queue keeps its place between runs with
  `eZRunCronjobs::cursor()` and `eZRunCronjobs::setCursor()`.

Without `--time-budget` nothing changes: a crontab line runs as before.

## Settings (`cronjob.ini [CronjobSettings]`)

| Setting | Values |
|---|---|
| `LockHandler` | `mutex` (default: the lock file per script on this host, as before; a single run still takes the shared lock), `database` (the shared lock for every run), or a class implementing `expCronLock` |
| `Runner` | `single` (default: the call runs the part), `expqueue` (the call only queues the part; the expqueue workers run it) |

## The expqueue runner

With `Runner=expqueue` a crontab line or scheduler call queues the part as the expqueue job `cronjob_part`, and the
queue's long-running workers run it as a single run with a time budget below the job's timeout. "Work remains" queues
it again; "already running" counts as done; a failure is retried by the queue. Register the job type in
`settings/override/expqueue.ini.append.php`:

```ini
[JobType_cronjob_part]
Handler=expCronPartQueueHandler
Timeout=900
```

## Tests

`tests/tests/kernel/classes/expCronSingleRunTest.php`: two invocations, a dead holder, the cursor, the budget, the exit
codes and the lock handler.
