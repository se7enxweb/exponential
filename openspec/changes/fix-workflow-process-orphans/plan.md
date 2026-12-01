# fix-workflow-process-orphans Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** A waiting kernel workflow process whose workflow or current event is gone is cancelled (version back to
draft, approval closed, mementos and process removed, logged), never advanced or resumed.

**Architecture:** One cancel rule in the model (`eZWorkflowProcess::cancel()`, D1), an orphan test
(`isOrphaned()`, D2) and a bulk entry (`cancelForWorkflow()`, D4); the cron, `run()`, Store and workflow delete
use them (later groups).

**Tech Stack:** PHP 8.2–8.5, Exponential 6 kernel, PHPUnit 13, `ezpDatabaseTestCase` with throwaway databases.

**Spec:** `specs/kernel-workflow/waiting-processes/spec.md` and `design.md` in this change directory; they win over
this plan. Abbreviations (WORKTREE, MAIN, DB, CLEAR, KORPH, KPL, KC) are defined at the top of `tasks.md`.

## Global Constraints

- Upstream code: comments in English, self-contained, **no** ticket number, **no** `D:` id (proposal "upstream").
- Kernel edits are surgical: only the methods named in design.md "Files the implementation touches"; no
  reformatting of neighbouring lines.
- New files: `@copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential
  Foundation. All rights reserved.` and `@license For full copyright and license information view LICENSE file
  distributed with this source code.`
- Tests never write to a site database: `ezpDatabaseTestCase`, attribute `#[\PHPUnit\Framework\Attributes\Group('database')]`;
  runs with DB under the kit's test-gate and matrix-lock; skipped does not count as green.
- After every INI or autoload-relevant change: CLEAR; new kernel classes need none (no new class in Group 1 besides
  test fixtures, which are `require_once`d).
- No `vendor/` path in a commit; commit messages checked against `co-authored|claude|anthropic|generated with`.
- Commits go through a private index in WORKTREE (`GIT_INDEX_FILE`, `read-tree`, `commit-tree`, `update-ref` with the
  old value), as root AGENTS.md "Several Sessions Share This Working Tree" says.

## Review Focus

- A process with `event_id = 0` (not started) must never count as orphaned — covered by
  `testProcessNotYetInAnEventIsNotOrphaned` (1.4).
- A version that is no longer pending (published meanwhile) must keep its status on cancel — covered by
  `testCancelLeavesAVersionThatIsNoLongerPending` (1.3).
- `cancel()` called inside an outer transaction (the process list) must not commit half: the method uses
  `begin()`/`commit()` with the rollback-on-Throwable pattern of `removeThis()` — covered by KPL (WL-03) staying green.
- A process without `content_id` but with `object_id`/`version` in its parameters (the publish path stores them
  there) must still find its version — covered by 1.3 tests using a real publish.
- The log line must not fire for the administrator's cancel (no reason) — covered by
  `testCancelWithoutReasonWritesNoErrorLine` (1.3).

---

## Group 1: Test base and the shared cancel rule

### Task 1.1: Worktree and baseline

**Files:** none in the repository.

- [ ] **Step 1:** `git -C MAIN worktree add WORKTREE -b change/fix-workflow-process-orphans main`; `rsync -a
  MAIN/vendor/ WORKTREE/vendor/`; `cd WORKTREE && php bin/php/ezpgenerateautoloads.php -e`.
- [ ] **Step 2:** Run KPL and KC (cold INI cache). Write tests/errors/failures/skipped of each under task 1.1 in
  `tasks.md`. Expected: KPL green (some live tests may skip without DB: run with DB).
- [ ] **Step 3:** Tick 1.1 (no commit needed beyond tasks.md).

### Task 1.2: Fixtures and the test skeleton

**Files:**
- Create: `tests/tests/kernel/classes/workflowevents/fixtures/ezptestworkflowtypes.php`
- Create: `tests/tests/kernel/classes/eZWorkflowProcessOrphanTest.php`

**Interfaces (produces):**
- `class ezpTestDeferType extends eZWorkflowEventType` — type string `event_ezptestdefer`; constructor calls
  `parent::__construct( 'ezptestdefer', 'Test defer' )` and `setTriggerTypes( array( '*' ) )`; `public static $release
  = false`; `execute( $process, $event )` returns `STATUS_ACCEPTED` when `self::$release`, else
  `STATUS_DEFERRED_TO_CRON_REPEAT`.
- `class ezpTestAcceptType extends eZWorkflowEventType` — type string `event_ezptestaccept`; `public static $runs =
  array()`; `execute()` appends `(int) $event->attribute( 'id' )` to `self::$runs` and returns `STATUS_ACCEPTED`.
- Both registered at file end with `eZWorkflowEventType::registerEventType( 'ezptestdefer', 'ezpTestDeferType' )`
  and `( 'ezptestaccept', 'ezpTestAcceptType' )`, guarded by `isset( $GLOBALS['eZWorkflowTypes'][...] )` so a second
  include does not log "Type already registered".
- In `eZWorkflowProcessOrphanTest` (private helpers, used by all later tasks):
  - `workflowWith( array $typeStrings ): array` → `[ int $workflowId, int[] $eventIds ]`: creates a published
    workflow (version 0, as `ezapprovetype_regression.php` `createApprovalWorkFlow()` does: create, events, store
    version 1, move to version 0, group link 1 "Standard") with one event per type string in placement order, and a
    `content/publish/before` trigger (`eZTrigger::createNew( 'content', 'publish', 'b', $workflowId )`).
  - `heldPublish(): array` → `[ int $objectId, int $versionNo, eZWorkflowProcess $process ]`: a folder created and
    published under node 2 **before** the trigger exists (`eZContentFunctions::createAndPublishObject`), a new version,
    `eZOperationHandler::execute( 'content', 'publish', array( 'object_id' => …, 'version' => … ) )`; asserts status
    `eZModuleOperationInfo::STATUS_HALTED`, version `STATUS_PENDING`, exactly one process with
    `STATUS_DEFERRED_TO_CRON`, memento rows > 0.
  - `runWorkflowCron(): void` — as `expWorkflowGateTypeTest::runWorkflowCron()`.
  - `state( int $objectId, int $versionNo, eZWorkflowProcess $p ): array` with keys `version_status`,
    `current_version`, `process_rows`, `memento_rows`, `approval_rows` (like `expWorkflowGateTypeTest::rollbackState()`,
    plus `ezapprove_items` count for the process id).
  - `setUp()`: `parent::setUp()`, `require_once` the fixtures, reset `ezpTestDeferType::$release = false`,
    `ezpTestAcceptType::$runs = array()`, delete rows of `ezworkflow_event`, `ezworkflow`, `eztrigger`,
    `ezworkflow_process`, `ezoperation_memento`, log in user 14; `tearDown()` restores the previous user.

- [ ] **Step 1:** Write `testDeferredPublishWaitsAndReleasedIsPublished`: `workflowWith( ['event_ezptestdefer'] )`,
  `heldPublish()`, `ezpTestDeferType::$release = true`, `runWorkflowCron()`, assert `state()` ===
  `version_status` `STATUS_PUBLISHED`, `current_version` = versionNo, `process_rows` 0, `memento_rows` 0,
  `approval_rows` 0.
- [ ] **Step 2:** Run KORPH. Expected: the test runs (not skipped) and passes; if it fails, the helpers are wrong
  (this test documents existing behaviour).
- [ ] **Step 3:** Commit `Added: database test base for waiting kernel workflow processes (fixture event types that defer and accept)`.

### Task 1.3: eZWorkflowProcess::cancel() and the process list delegating to it

**Files:**
- Modify: `kernel/classes/ezworkflowprocess.php` (new method after `removeThis()`)
- Modify: `kernel/private/classes/views/workflow/processlist.php` `cancelProcess()` (lines ~873–957)
- Test: `tests/tests/kernel/classes/eZWorkflowProcessOrphanTest.php`

**Interfaces (produces):**
- `public function cancel( $reason = null ): array` on `eZWorkflowProcess`, returning
  `array( 'version_to_draft' => bool, 'approval_closed' => int )`. Body = the transaction block of today's
  `Processlist::cancelProcess()` (object id from `content_id` or parameter `object_id`, version from
  `content_version` or parameter `version`; pending → draft; `ezapprove_items` → collaboration item inactive, row
  deleted; main and child mementos removed; `$this->removeThis()`), wrapped in `begin()`/`commit()` with rollback on
  `Throwable` and rethrow. The approval lookup is an inline query on `ezapprove_items` for this process id (do not call
  the view's `approvalItems()`). When `$reason !== null`: after commit, one `eZDebug::writeError()` with `__METHOD__`:
  `"Workflow process <id> of workflow <wid> cancelled ($reason): object <oid> version <v>" . ( draft ? ' is a draft again' : '' )`.
- `Processlist::cancelProcess( \eZWorkflowProcess $process )` keeps signature, the `try`/`catch ( \Exception )`
  around the call, and its messages and return keys (`ok`, `message`, `version_to_draft`, `approval_closed`), filling
  them from `$process->cancel()`.

- [ ] **Step 1:** Write the failing tests:
  - `testCancelPutsThePendingVersionBackToDraft`: held publish with `event_ezptestdefer`; `$r = $process->cancel( 'test' )`;
    assert `$r['version_to_draft'] === true`; `state()` → `version_status` `STATUS_DRAFT`, `current_version` =
    versionNo − 1, `process_rows` 0, `memento_rows` 0.
  - `testCancelLeavesAVersionThatIsNoLongerPending`: held publish; set the version to `STATUS_ARCHIVED` and store;
    `cancel()`; assert `version_to_draft` false, version still archived, process and mementos 0.
  - `testCancelWithoutReasonWritesNoErrorLine` and `testCancelWithReasonWritesOneErrorLine`: capture
    `eZDebug` messages (`eZDebug::instance()->DebugStrings` is not public; use `eZDebug::setHandleType()`-free
    approach: read the size of `var/tests/run-<pid>/…/log/error.log` under the test VarDir before and after via
    `eZSys::varDirectory() . '/log/error.log'`) and assert the line contains `object <oid> version <v>` only when a
    reason was given.
- [ ] **Step 2:** Run KORPH. Expected: FAIL with "Call to undefined method eZWorkflowProcess::cancel()".
- [ ] **Step 3:** Implement `eZWorkflowProcess::cancel()` and make `Processlist::cancelProcess()` delegate, as in
  Interfaces. Comments: one line above `cancel()` saying it is the single way to end a waiting process without its
  operation (used by the process list, the workflow cronjob and the workflow admin).
- [ ] **Step 4:** Run KORPH and KPL. Expected: KORPH all green; KPL not worse than the 1.1 numbers.
- [ ] **Step 5:** Commit `Changed: the cancel of a waiting workflow process lives in eZWorkflowProcess::cancel(); the process list delegates to it`.

### Task 1.4: isOrphaned() and cancelForWorkflow()

**Files:**
- Modify: `kernel/classes/ezworkflowprocess.php`
- Test: `tests/tests/kernel/classes/eZWorkflowProcessOrphanTest.php`

**Interfaces (produces):**
- `public function isOrphaned(): bool` — true when `eZWorkflow::fetch( workflow_id )` is not an `eZWorkflow`, or
  when `(int) event_id !== 0` and `eZWorkflowEvent::fetch( event_id )` is null (both version 0).
- `public static function cancelForWorkflow( $workflowID, array $keepEventIDs = array(), $reason = null ): int` —
  fetches `eZWorkflowProcess::fetchList( array( 'workflow_id' => (int) $workflowID ) )`, cancels each process whose
  `event_id` is not in `$keepEventIDs` (all when the list is empty) with
  `cancel( $reason ?? "event <id> removed from the workflow" )`, returns the number cancelled.

- [ ] **Step 1:** Write the failing tests:
  - `testProcessNotYetInAnEventIsNotOrphaned`: `eZWorkflowProcess::create( uniqid(), array( 'workflow_id' => $wid ) )`
    stored with `event_id` 0 for an existing workflow → `false`.
  - `testProcessWithMissingEventIsOrphaned`: held publish; `eZWorkflowEvent::fetch( $eventId )->remove()` → `true`.
  - `testProcessWithMissingWorkflowIsOrphaned`: held publish; `eZWorkflow::removeWorkflow( $wid, 0 )` → `true`.
  - `testCancelForWorkflowKeepsProcessesInRemainingEvents`: workflow `['event_ezptestdefer','event_ezptestdefer']`
    is not reachable for two processes in different events by publishing; instead create two held publishes on
    one-event workflow, then set the second process's `event_id` to a second stored event id of the same workflow
    (add it with `eZWorkflowEvent::create()` + version 0 store) and call
    `cancelForWorkflow( $wid, array( $secondEventId ) )`; assert return 1, first version draft and its process gone,
    second process and its mementos still there and its version still pending.
- [ ] **Step 2:** Run KORPH. Expected: FAIL with "Call to undefined method …isOrphaned()".
- [ ] **Step 3:** Implement both methods as in Interfaces.
- [ ] **Step 4:** Run KORPH. Expected: green.
- [ ] **Step 5:** Commit `Added: eZWorkflowProcess::isOrphaned() and cancelForWorkflow() for processes whose workflow or event is gone`.
