# Tasks

Places and abbreviations (every task names its place):

- **WORKTREE** = `/Volumes/KINGSTON/claude-wt.noindex/exponential-fix-workflow-process-orphans` (branch
  `change/fix-workflow-process-orphans`, from `main`). Task 1.1 creates it: `git -C MAIN worktree add WORKTREE -b
  change/fix-workflow-process-orphans main`, `vendor/` by rsync from MAIN (no symlink), `php
  bin/php/ezpgenerateautoloads.php -e`. **MAIN** = `/Volumes/KINGSTON/Sites/exponential` (read only). **KIT** =
  the night-run kit (`$KIT`, set by the run).
- **DB** = `EXP_TEST_DB_USER=exp_test EXP_TEST_DB_PASSWORD=<from the night-run stream conf>` (throwaway databases,
  AGENTS.md "Datenbank-Tests"; without it the database tests are skipped, which does not count as green). Database
  runs go through the kit's test-gate and matrix-lock.
- **CLEAR** = `KIT/bin/clear-ini-cache WORKTREE`.
- **KORPH** = `cd WORKTREE && CLEAR && DB vendor/bin/phpunit --no-coverage --testsuite kernel-classes --filter eZWorkflowProcessOrphanTest`.
- **KPL** = `cd WORKTREE && CLEAR && DB vendor/bin/phpunit --no-coverage --testsuite kernel-classes --filter 'eZWorkflowProcessList|eZWorkflowProcessGrouping|eZWorkflowEventTypes'`.
- **WFGATE** = `cd WORKTREE && CLEAR && DB vendor/bin/phpunit --no-coverage --testsuite expworkflow --filter expWorkflowGateTypeTest`.
- **KC** (from `.github/workflows/tests.yml`) = `cd WORKTREE && CLEAR && DB vendor/bin/phpunit --no-coverage --testsuite kernel-classes --log-junit build/junit/kernel-classes.xml`.
- **KPRIV** (from `.github/workflows/tests.yml`) = `cd WORKTREE && CLEAR && DB vendor/bin/phpunit --no-coverage --testsuite kernel-private --log-junit build/junit/kernel-private.xml`.
- **REF** = `cd WORKTREE && openspec/bin/ref --check` (0 errors).
- Code comments: English, self-contained, **no** ticket number and **no** `D:` id (upstream code, proposal). New
  files carry `@copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential
  Foundation. All rights reserved.`

## 1. Test base and the shared cancel rule

- [ ] 1.1 Create WORKTREE as above; record the baseline of KPL and of KC (counts of tests/errors/failures/skipped,
  cold INI cache) under this task. Check: `ls WORKTREE/vendor/autoload.php` exists and is not a symlink; KPL numbers
  written here.
- [ ] 1.2 Add the test fixtures `tests/tests/kernel/classes/workflowevents/fixtures/ezptestworkflowtypes.php`: event
  type `event_ezptestdefer` (returns `STATUS_DEFERRED_TO_CRON_REPEAT` until a static switch releases it, then
  `STATUS_ACCEPTED`) and `event_ezptestaccept` (returns `STATUS_ACCEPTED` and appends its event id to a static run
  log), both registered with `eZWorkflowEventType::registerEventType()`, trigger types `*`; and the skeleton of
  `tests/tests/kernel/classes/eZWorkflowProcessOrphanTest.php` (`ezpDatabaseTestCase`, group `database`) with helpers:
  workflow with given event types on a `content/publish/before` trigger, a draft sent through
  `eZOperationHandler::execute( 'content', 'publish', … )` (asserting `STATUS_HALTED`, version pending, one deferred
  process, mementos present), the kernel cron run (`\Exponential\Cronjob\Kernel\Workflow::main()`, as in
  `expWorkflowGateTypeTest::runWorkflowCron()`), and a state reader (version status, current version, process rows,
  memento rows, approval rows). One test `testDeferredPublishWaitsAndReleasedIsPublished` proves the helpers
  (release the switch, cron run, version published). Check: KORPH green with 1 test, 0 skipped.
- [ ] 1.3 Move the cancel rule into the model (design D1, D5): failing test first
  `testCancelPutsThePendingVersionBackToDraft` and `testCancelLeavesAVersionThatIsNoLongerPending` (call
  `$process->cancel()` directly; Scenario: Version no longer pending), then `eZWorkflowProcess::cancel( $reason =
  null )` in `kernel/classes/ezworkflowprocess.php` with the body of `Processlist::cancelProcess()` (own
  transaction, returns `version_to_draft`, `approval_closed`; `writeError` line only with a reason), and
  `Processlist::cancelProcess()` in `kernel/private/classes/views/workflow/processlist.php` delegating while keeping
  its messages and return keys (Scenario: Cancel in the process list). Check: KORPH green; KPL not worse than 1.1.
- [ ] 1.4 Add `isOrphaned()` and the static `cancelForWorkflow( $workflowID, array $keepEventIDs = array() )` (D2,
  D4) with unit-level database tests `testProcessNotYetInAnEventIsNotOrphaned`,
  `testProcessWithMissingEventIsOrphaned`, `testProcessWithMissingWorkflowIsOrphaned`,
  `testCancelForWorkflowKeepsProcessesInRemainingEvents` written first. Check: KORPH green.

## 2. The cron and run() never resume an orphaned process

- [ ] 2.1 Failing tests first: `testDeletedEventRowIsCancelledNotPublished` (Scenario: Approval event row deleted,
  cron run; with `event_ezptestdefer`), `testFirstOfTwoEventsDeletedRunsNeitherEventNorPublish` (Scenario: First of
  two events deleted; the accept fixture's run log stays empty), `testDeletedWorkflowIsCancelledAndTheNextProcessRuns`
  (Scenario: Deleted workflow, next process still runs; today a fatal error), and one asserting the error-log line
  names object and version (read `eZDebug` output or the log file under the test VarDir). Then in
  `kernel/private/classes/cronjobs/workflow.php`: reset `$workflowEvent = null` per iteration and the orphan check
  before `run()` (D4). Check: KORPH green.
- [ ] 2.2 The `run()` backstop (D4): failing test `testRunWithMissingCurrentEventReturnsCancelledWithoutAdvancing`
  (call `run()` directly; status `STATUS_CANCELLED`, `event_id` unchanged, the accept fixture not run) and
  `testRunWithoutWorkflowReturnsCancelled`; then the guard at the start of `eZWorkflowProcess::run()`. Check: KORPH
  green; KPL not worse than 1.1.
- [ ] 2.3 `removeThis()` skips gone cleanup events (D6): failing test
  `testCancelOfAProcessWhoseCleanupEventIsGone` (process with `cleanup_list` naming a deleted event; today "Call to a
  member function eventType() on null"), then the skip with `writeWarning` in `eZWorkflowProcess::removeThis()`.
  Check: KORPH green.

## 3. Store and workflow delete cancel the waiting processes

- [ ] 3.1 Failing tests first: `testRemovingTheEventInTheAdminPutsTheVersionBackToDraft` (Scenario: Gate removed and
  stored; replays the Store branch of `kernel/private/classes/views/workflow/edit.php` on the stored rows as
  `expWorkflowGateTypeTest::testRemovingTheGateInTheWorkflowAdminLeavesTheVersionPending` does; no memento left),
  `testStoringKeepsProcessesInRemainingEvents` (Scenario: Other events stored unchanged), and
  `testRemovingAnApprovalEventClosesTheApprovalRequest` (kernel `event_ezapprove` as in
  `tests/tests/kernel/classes/workflowtypes/ezapprovetype_regression.php`, publish as anonymous; collaboration item
  inactive, no `ezapprove_items` row). Then `eZWorkflow::cleanupWorkFlowProcess()` in
  `kernel/classes/ezworkflow.php` calls `eZWorkflowProcess::cancelForWorkflow()` with the stored event ids. Check:
  KORPH green.
- [ ] 3.2 Failing test `testDeletingTheWorkflowCancelsItsProcesses` (Scenario: Workflow deleted; calls
  `expModuleViewWorkflowWorkflowListRemoveWorkflowCompletely()` after including
  `kernel/private/classes/views/workflow/workflowlist.php` as the view does), then the `cancelForWorkflow()` call in
  that function. Check: KORPH green.

## 4. fetchEventIndexed() and documentation

- [ ] 4.1 Test `testTwoAcceptingEventsRunInPlacementOrder` (Scenario: Two accepting events; the accept fixture's run
  log lists both event ids in placement order, process ends done). On the SQL drivers it is green before the change;
  record that under this task (design D7), then change `eZWorkflow::fetchEventIndexed()` to return the id of the
  first element of `$list`. Check: KORPH green; `grep -n 'list\[\$index - 1\]' WORKTREE/kernel/classes/ezworkflow.php`
  finds nothing.
- [ ] 4.2 Write `doc/eng-us/bc/6.0/workflow-process-orphans.md` (design D8: what changed, who is affected, the log
  line, the read-only query for versions pending without a process or publishing-queue row, what to do per version)
  in the format of `doc/eng-us/bc/6.0/content-removal-checks.md`; no customer, siteaccess or fork detail. The query
  is guarded by `testBehaviourNoteQueryListsAStrandedVersion` (written first: a version set to pending with no
  process and no publishing-queue row, as the old Store left it, plus a pending version that a waiting process
  holds; the test reads the query out of the document between its SQL fences and asserts it lists only the first).
  Check: KORPH green.
- [ ] 4.3 Root `AGENTS.md`, kernel table "Der Kernel ist angefasst": one row in German in the style of the existing
  rows (key `fix-workflow-process-orphans`; files `kernel/classes/ezworkflowprocess.php` `isOrphaned()`/`cancel()`/
  `cancelForWorkflow()`/`run()`/`removeThis()`, `kernel/classes/ezworkflow.php` `cleanupWorkFlowProcess()`/
  `fetchEventIndexed()`, `kernel/private/classes/cronjobs/workflow.php`, `views/workflow/processlist.php`
  `cancelProcess()`, `views/workflow/workflowlist.php`; gemessen: ein Prozess, dessen Ereigniszeile gelöscht war,
  veröffentlichte die wartende Version ohne Freigabe; Store im Workflow-Admin löschte den Prozess und ließ Version
  (Status 5), Mementos und Freigabeanfrage für immer liegen; ein gelöschter Workflow brach den Cronlauf ab;
  "Upstream-PR offen"; Wächter `eZWorkflowProcessOrphanTest` (kernel-classes, Gruppe database)). Check: `grep -n
  eZWorkflowProcessOrphanTest WORKTREE/AGENTS.md` finds the row; REF 0 errors.

## 5. Fork follow-up and integration

- [ ] 5.1 expworkflow (fork side, D: ids allowed there): `expWorkflowGateTypeTest`
  `testRemovingTheGateInTheWorkflowAdminLeavesTheVersionPending` and
  `testDeletingTheGateEventRowPublishesTheWaitingVersionWithoutReview` now fail (they recorded the old behaviour);
  rename them to `…PutsTheVersionBackToDraft` / `…CancelsTheWaitingVersion`, expect version draft, previous
  `current_version`, 0 process rows, 0 memento rows (the instance stays `review/running`: not this change), and
  update their docblocks and the class docblock; rewrite the "Rollback" section of `extension/expworkflow/INSTALL.md`
  to the new outcome (both ways now leave a draft and an error-log line; the expworkflow instance still stays in its
  waiting stage). Check: WFGATE green.
- [ ] 5.2 Integration: KORPH, KPL, WFGATE green; KC and KPRIV not worse than 1.1 (cold INI cache; whole-suite runs as
  the kit's matrix-lock rules say); REF 0 errors; `openspec validate fix-workflow-process-orphans --strict`; `git -C
  WORKTREE diff --cached --name-only | grep '^vendor/'` empty before every commit; commit messages checked against
  `co-authored|claude|anthropic|generated with`. Check: the numbers under this task.
- [ ] 5.3 Owner: open a Redmine ticket (project exp, under #16702) for the kernel defects, open the pull request to
  `se7enxweb/exponential` with the kernel files, the new test and fixtures and the bc note (not `AGENTS.md`, not
  expworkflow), set the ticket to Fertig when the PR is out, merge WORKTREE's branch into `main`.

## Workflow follow-up

- After the upstream merge: drop the AGENTS.md kernel row, take upstream's version of the five kernel files, archive
  the change, remove WORKTREE (`git worktree remove`, `git worktree prune`).
