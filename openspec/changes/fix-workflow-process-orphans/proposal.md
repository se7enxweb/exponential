# Proposal: A waiting workflow process whose event or workflow is gone is cancelled, never resumed

Redmine: #16869 (https://pm.team.in-mv.com/issues/16869), under the workflow ticket #16702, where the defect was
measured. Meant for **upstream** (se7enxweb): kernel
code that every Exponential installation runs when a trigger workflow waits (approval, wait-until-date, payment, or
any extension event that defers to the cron). Written for any Exponential installation.

## Why

A publish (or any triggered operation) that a workflow holds is parked in a kernel workflow process plus operation
mementos, with the content version pending. The kernel assumes the process's workflow and current event still exist
when the process is resumed. When they do not, two different things happen, both silent (measured on a throwaway
database with an extension event that defers to the cron, 01.12.2026):

1. **The event row is gone (deleted outside the workflow admin):** the workflow cron (`workflow.php`) runs the
   process, `eZWorkflowProcess::run()` finds no event, moves on to the next placement, finds none (or finds the next
   event and runs it), ends the process as **done**, and the cron resumes the held operation. The waiting version is
   **published without the approval the removed event required**.
2. **The event is removed in the workflow admin (Remove, Store):** Store calls
   `eZWorkflow::cleanupWorkFlowProcess()`, which deletes every process of the workflow whose event is gone with a raw
   `DELETE`. The operation mementos stay in `ezoperation_memento`, the approval request stays in the approvers'
   inbox, and the version stays **pending for good**: not published, not a draft, and nobody is told.

Two neighbouring defects in the same code make it worse: a process whose whole **workflow** was deleted reaches
`run()` with a null workflow and stops the cron run with a fatal error (every later process waits too), and
`eZWorkflowProcess::removeThis()` calls a method on null when an event in its cleanup list (payment gateway events)
no longer exists.

The kernel already has the right outcome for a waiting process that ends without its operation: a rejected approval
and a cancel in the process list (`workflow/processlist`) put the version back to draft, close the approval request
and remove the mementos and the process. An orphaned process gets the same outcome.

## What Changes

- **A waiting process whose workflow, or whose current event, no longer exists is cancelled**, never advanced past
  the missing event and never resumed: the version goes back to draft (if it is still pending), its approval request
  is closed, its operation mementos and the process are removed, and one error-log line names the process,
  workflow, object and version.
- **Storing a workflow whose events were removed** cancels the processes waiting in those events with the same rule,
  instead of deleting only their process rows. Deleting a whole workflow does the same for all its processes.
- **The cancel rule lives once, in the model**: the cancel of `workflow/processlist` and the three new callers run the
  same code; the process list keeps its messages.
- **`eZWorkflowProcess::run()` refuses to advance past a missing current event** for every caller (cron, trigger
  request, `workflow/run`): the process ends as cancelled.
- **Removing a process skips cleanup events that no longer exist** instead of a fatal error.
- **The workflow cron no longer carries an event over from the previous process** (the variable is reset each
  iteration).
- **`eZWorkflow::fetchEventIndexed()` reads the first returned row whatever its key**: the SQL drivers key rows from
  the offset, the MongoDB driver from 0, so with MongoDB a multi-event workflow stopped after its first event.
- **Administrators** get a behaviour note (`doc/eng-us/bc/6.0/workflow-process-orphans.md`): what changes, and a
  read-only query that lists versions left pending by the old behaviour so they can be dealt with by hand.

No **BREAKING** API change: `cleanupWorkFlowProcess()`, `run()`, `fetchEventIndexed()` and
`Processlist::cancelProcess()` keep their signatures; `eZWorkflowProcess` gains `isOrphaned()`, `cancel()` and the static `cancelForWorkflow()`.

## Capabilities

### New Capabilities

- `kernel-workflow/waiting-processes`: what the kernel does with a workflow process that holds an operation (a
  pending version) when it is resumed, cancelled, or its workflow or event is removed.

### Modified Capabilities

None. (`workflow/*` are the specs of the expworkflow extension; this change does not alter them.)

## Impact

- Kernel (upstream code, no fork-only comment IDs): `kernel/classes/ezworkflowprocess.php`,
  `kernel/classes/ezworkflow.php`, `kernel/private/classes/cronjobs/workflow.php`,
  `kernel/private/classes/views/workflow/processlist.php`, `kernel/private/classes/views/workflow/workflowlist.php`.
- New tests in the root suite `kernel-classes` (group `database`, throwaway databases); the existing process list
  tests stay green.
- No INI key, no policy, no table, no schema change, no new dependency.
- Fork side: the expworkflow tests that recorded the old behaviour (`expWorkflowGateTypeTest`) and the "Rollback"
  section of `extension/expworkflow/INSTALL.md` are updated to the new outcome; root `AGENTS.md` gets a row in the
  kernel table ("Der Kernel ist angefasst").
- Depends on no open change. It touches kernel files only; the open expworkflow changes do not edit them.

## Out of scope

- What the expworkflow instance does when its kernel process is cancelled from outside (it stays in its waiting
  stage): that is expworkflow's own rollback path (#16702, its runtime changes), not kernel behaviour.
- Processes whose event still exists but whose position no longer matches after events were reordered in the admin.
- Hooking `eZWorkflowEvent::remove()`: it is the generic persistent remove, also used for the temporary copies of the
  edit view; the cron and Store paths catch every way an event disappears (design D4).
- A CLI that repairs versions left pending by the old behaviour (owner question Q2).
