# Design

## Context

See proposal.md, "Why". The code as it stands (main a7f6a07c3e, identical with upstream apart from the copyright line):

- `kernel/private/classes/cronjobs/workflow.php` (`Exponential\Cronjob\Kernel\Workflow::run()`): for each process
  with status `STATUS_DEFERRED_TO_CRON` it fetches the workflow and, only when `event_id != 0`, the event (the
  variable `$workflowEvent` is otherwise carried over from the previous iteration), calls `$process->run()`, and then
  either removes mementos for `RESET/FAILED/NONE/CANCELLED/BUSY` (and the process for `CANCELLED`), or, for `DONE`,
  restores the child memento and resumes the operation with `eZOperationHandler::execute()`.
- `kernel/classes/ezworkflowprocess.php`, `run()`: if the event passed in is null it fetches it again; a null event
  is silently skipped, the loop asks `$workflow->fetchEventIndexed( event_position + 1 )` for the next event and, if
  there is none, ends with `STATUS_DONE`. A null `$workflow` is a fatal error at that call.
  `removeThis()` runs `eventType()->cleanup()` for each id in the parameter `cleanup_list` without checking that the
  event still exists.
- `kernel/classes/ezworkflow.php`, `cleanupWorkFlowProcess()`: one raw `DELETE FROM ezworkflow_process WHERE
  workflow_id = … AND event_id NOT IN (<existing event ids>)` (all processes of the workflow when it has no events).
  Its one caller is the Store branch of `kernel/private/classes/views/workflow/edit.php` (after `removeEvents()`,
  `setVersion( 0 )`, `adjustEventPlacements()`, `storeDefined()`). Event ids survive Store (version 1 copies keep
  their id), so "not in the list" means "removed".
- `fetchEventIndexed( $index )` fetches with `offset = index - 1, length = 1` and returns `$list[$index - 1]['id']`.
  Every SQL driver keys `arrayQuery()` rows from the offset (`ezmysqlidb.php` `$retArray[$i + $offset]`, likewise
  PostgreSQL, SQLite, PDO, Oracle), so this is correct there. The MongoDB branch of
  `eZPersistentObject::fetchObjectList()` returns `aggregate()` rows keyed from 0, so there index 2 and above read an
  undefined key and the process ends after its first event. (The finding "always null above 1" from the measurement
  notes holds only for MongoDB.)
- `kernel/private/classes/views/workflow/processlist.php`, `Processlist::cancelProcess()`: the kernel's existing
  cancel of a waiting process: in a transaction, a pending version becomes a draft, an `ezapprove_items` row closes
  its collaboration item and is deleted, main and child mementos are removed, then `$process->removeThis()`; returns
  `ok`, a translated `message`, `version_to_draft`, `approval_closed`. Guarded by `eZWorkflowProcessListLiveTest`
  (WL-03) and `eZWorkflowProcessListTest`.
- `eZApproveType::checkApproveCollaboration()` on a denied approval sets the version to draft and returns
  `STATUS_WORKFLOW_CANCELLED`; the cron then removes mementos and process. This is the outcome an approval author
  already sees for a refusal.
- `kernel/private/classes/views/workflow/workflowlist.php`, `expModuleViewWorkflowWorkflowListRemoveWorkflowCompletely()`
  removes triggers, group links, the workflow and its events, and leaves its processes.

Carrying extension: none. The defects are in the kernel's generic workflow machinery and every event type is
affected (kernel approve, payment gateway, any extension event that defers). Every edit is in `kernel/`; this is the
justification the project rules ask for. No INI file or key, no policy, no table changes.

## Goals / Non-Goals

**Goals:** one outcome for every way a waiting process loses its workflow or event; the cron never resumes such a
process and never stops on it; a log line an administrator can find; the smallest diff that does this.

**Non-Goals:** reworking `run()`'s loop or the cron; detecting stale positions after a reorder; repairing versions
already left pending (documented query only, Q2); anything in the expworkflow engine.

## Architecture rules touched

- **Kernel interventions are surgical, commented, and listed** (project rules): edits limited to the methods named
  below; comments in English without ticket or decision IDs because the code goes upstream (proposal: upstream);
  a row in the kernel table of root `AGENTS.md` with the measured symptom, guard tests and "Upstream-PR offen".
- **Tests never write to a site database**: all new tests are `ezpDatabaseTestCase` (group `database`, throwaway
  databases); without `EXP_TEST_DB_USER` they are skipped, which does not count as green.
- **No reference to AI tools** in comments, commits, PR text.

## Decisions

### D1 The one cancel rule lives in eZWorkflowProcess::cancel()

Chosen: A. The body of `Processlist::cancelProcess()` moves into a new model method
`eZWorkflowProcess::cancel( $reason = null )`, which owns its `begin()`/`commit()` (eZDB nests by counter, so the
view's outer transaction stays harmless) and returns `array( 'version_to_draft' => bool, 'approval_closed' => int )`.
`Processlist::cancelProcess()` keeps its signature, its exception handling and its translated messages and calls
`$process->cancel()`. The cron, `cleanupWorkFlowProcess()` and the workflow delete call `cancel()` too.

Panel (case 5638c691, 2026-12-01): split 2:0, majority A; judge: A. The judge's reasoning: only one shared piece of
code satisfies "one outcome for all paths"; B makes the model and the cron depend on an admin view class whose purpose
is translated UI feedback (a layering inversion upstream would reject, for hardly a smaller diff); C drops the
approval-item handling and diverges. The model method owns the transaction so the new callers get an atomic cancel.

Rejected: B (call `\Exponential\View\Kernel\Workflow\Processlist::cancelProcess()` from the model and the cron);
C (a second, smaller implementation without approval handling).

### D2 Orphaned means: workflow gone, or a current event id with no event row

`eZWorkflowProcess::isOrphaned()` is true when `eZWorkflow::fetch( workflow_id )` (version 0) returns no workflow,
or when `event_id != 0` and `eZWorkflowEvent::fetch( event_id )` (version 0) returns no event. `event_id = 0` is the
state of a process that has not entered an event yet (`create()`, `reset()`) or has finished (`advance()` without
arguments); it is not orphaned.

Alternatives: comparing `event_position` with the current placements (rejected: a reorder in the admin changes
placements legitimately, and it would cancel healthy processes); treating a missing event as "skip to next" (today's
behaviour, which is the defect).

### D3 Outcome is "cancelled", with the version back to draft

An orphaned process ends as cancelled with the D1 outcome, not as failed. Reasons: a denied kernel approval already
ends as `STATUS_WORKFLOW_CANCELLED` with the version back to draft, and the process list's cancel does the same; the
author can edit and send the draft again, which starts a fresh process against the workflow as it is now.
`STATUS_FAILED` leaves the process row behind (the cron stores it) and says nothing about the version; a version left
pending is exactly the stuck state this change removes. Publishing (today's outcome of finding 1) is never acceptable:
the removed event may have been the approval.

### D4 Where it is detected: the cron before run(), run() as a backstop, Store and workflow delete

- **Cron** (`workflow.php`): at the start of each iteration `$workflowEvent = null`; then
  `if ( $process->isOrphaned() ) { $process->cancel( <reason> ); ++$removedProcessCount; count it under
  STATUS_CANCELLED; commit; continue; }`. This covers every way an event or workflow disappears (SQL, scripts,
  package import, the admin) and also stops the fatal error on a deleted workflow.
- **`run()`**: before the event loop, when `$workflow` is not an `eZWorkflow`, or the process has an `event_id != 0`
  and no event could be fetched for it, `run()` sets status `STATUS_CANCELLED`, sets `modified`, writes a warning and
  returns, without `advance()`. Callers other than the cron (`eZTrigger::runTrigger()` for a request that resumes a
  process, the `workflow/run` view) already treat `STATUS_CANCELLED` as "operation cancelled". `run()` does not call
  `cancel()` itself: a model method must not delete the object its caller is about to store.
- **Store** (`cleanupWorkFlowProcess()`): same selection as today (processes of the workflow whose `event_id` is not
  among the stored events, or all of them when none are left), but each process goes through
  `eZWorkflowProcess::cancelForWorkflow( $workflowID, $keepEventIDs )`, which fetches them and calls `cancel()` for
  each, instead of the raw `DELETE`. Keeping the selection unchanged keeps the change small: today these rows are
  already removed; only the stranded version, mementos and approval request are new.
- **Workflow delete** (`expModuleViewWorkflowWorkflowListRemoveWorkflowCompletely()`): one call
  `eZWorkflowProcess::cancelForWorkflow( $workflowID )` before the workflow is removed.
- **Not** `eZWorkflowEvent::remove()`: it is `eZPersistentObject::remove()`, also used on the temporary version-1
  copies that the edit view discards on every Remove click; hooking it would cancel processes for edits that are
  never stored. The cron check makes every other removal path safe.

### D5 Log line: eZDebug::writeError when the system cancels

`cancel( $reason )` writes, when `$reason` is given, one `eZDebug::writeError()` line with `__METHOD__`, naming the
process id, workflow id, object id, version number, the reason (`workflow missing`, `event <id> missing`, `event <id>
removed from the workflow`, `workflow <id> deleted`) and whether the version went back to draft. `writeError` is
always logged (`error.log`) regardless of debug settings, which is what an administrator needs for a publication
that silently stopped. The process list's cancel passes no reason (the administrator just did it and sees the page
message), so it logs nothing new. No personal data beyond ids.

### D6 removeThis() skips a cleanup event that is gone

In `eZWorkflowProcess::removeThis()`, an id in `cleanup_list` whose `eZWorkflowEvent::fetch()` returns null, or
whose `eventType()` is not an `eZWorkflowType`, is skipped with `eZDebug::writeWarning()`. Without this, `cancel()`
of an orphaned payment-gateway process would end in a fatal error inside the transaction.

### D7 fetchEventIndexed() takes the first returned row

`return $list[$index - 1]['id']` becomes "the `id` of the first element of `$list`" (`reset( $list )`), which is
right for drivers that key from the offset and for those that key from 0. Test: a database test with two events that
both accept (a fixture event type registered in the test) asserts both ran in order. On the SQL drivers this test is
green before and after (it guards the change against a regression); the red case exists only with MongoDB, which the
throwaway-database toolkit does not provide; the `mongodb-live` suite is not part of this change's checks. This is
stated, not hidden: the fix is one line and driver-neutral.

### D8 Administrators: a behaviour note with a read-only query, no repair CLI

`doc/eng-us/bc/6.0/workflow-process-orphans.md` (format of the other files in `doc/eng-us/bc/6.0/`): what changed,
who is affected (any installation with trigger workflows that wait), the new log line, and a read-only SQL query that
lists versions with status pending (5) that no `ezworkflow_process` row and no `ezpublishingqueueprocesses` row
refers to, with the advice to open the object and decide per version (set the draft back by editing or discard it).
A repair CLI that changes version status in bulk is not added (owner question Q2): deciding what becomes of a held
publication is an editorial decision, and the number of such versions is small.

## Files the implementation touches

| File | Change |
|---|---|
| `kernel/classes/ezworkflowprocess.php` | new `isOrphaned()`, `cancel( $reason = null )`, static `cancelForWorkflow( $workflowID, array $keepEventIDs = array(), $reason = null )`; guard at the start of `run()`; `removeThis()` skips gone cleanup events |
| `kernel/classes/ezworkflow.php` | `cleanupWorkFlowProcess()` calls `cancelForWorkflow()`; `fetchEventIndexed()` first row |
| `kernel/private/classes/cronjobs/workflow.php` | reset `$workflowEvent`; orphan check before `run()` |
| `kernel/private/classes/views/workflow/processlist.php` | `cancelProcess()` delegates to `$process->cancel()` |
| `kernel/private/classes/views/workflow/workflowlist.php` | `RemoveWorkflowCompletely()` calls `cancelForWorkflow()` |
| `tests/tests/kernel/classes/eZWorkflowProcessOrphanTest.php` (new) | the database tests of the spec |
| `tests/tests/kernel/classes/workflowevents/fixtures/ezptestworkflowtypes.php` (new) | two test event types: one that defers to cron until released, one that accepts and records its run |
| `doc/eng-us/bc/6.0/workflow-process-orphans.md` (new) | administrator note |
| `AGENTS.md` (root, fork) | kernel table row |
| `extension/expworkflow/tests/phpunit/database/expWorkflowGateTypeTest.php`, `extension/expworkflow/INSTALL.md` (fork) | expectations and "Rollback" text follow the new outcome |

## Risks / Trade-offs

- [A healthy process is taken for orphaned] → D2 only looks at ids that the process itself names and fetches version
  0 of workflow and event, which Store writes before `cleanupWorkFlowProcess()` runs; the test "Other events stored
  unchanged" guards it.
- [An installation relied on "delete the event row to let everything through"] → that is the defect (publication
  without approval); the behaviour note names it.
- [The moved cancel code changes the process list] → `cancelProcess()` keeps signature, messages and return keys;
  `eZWorkflowProcessListTest`/`eZWorkflowProcessListLiveTest` run in the checks.
- [Upstream merges] → small edits in five files; the AGENTS.md row lists them until upstream merges the PR.

## Migration Plan

No schema or settings change. On deploy the next cron run cancels every deferred process that is already orphaned
(versions back to draft, log lines). Versions left pending earlier by the Store path have no process any more and are
not touched; the behaviour note's query finds them. Rollback: revert the commit; nothing to undo in the database
beyond the versions that became drafts, which stay valid drafts.
