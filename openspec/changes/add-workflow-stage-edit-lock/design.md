# Design

## Context

See proposal.md for motivation. Measured in this tree:

- **What exists.** `expWorkflowStateSync` keeps one object state per stage in the group `wf_<identifier>` (or the
  definition's named group), set by the engine as the system user. The kernel offers State limitations on
  `content/edit` and `content/publish` (`$stateLimitations` in `kernel/content/module.php`). So "role X edits only in
  state wf_news/draft" is possible today, by hand, per role and per workflow state group.
- **What does not exist.** No rule on the stage itself; no limitation that names a stage across workflows; no way to
  say "the assignees of this stage" or "the author", because those depend on the instance, not on a role. State
  limitations also cannot express "nobody" without an empty role. The extension has no listener on
  `content/edit/access` and no limitation handler (`expWorkflowPolicy` only supplies the value lists of the
  expworkflow module's own limitations).
- **Kernel hooks, both present** (`doc/eng-us/features/6.0/access-and-cache-filters.md`,
  `content-limitation-handlers.md`): the filter `content/edit/access` (`eZContentObject::editAccess()` and
  `filterEditAccess()`, args: answer, object, version or null, user id, language; only `true` allows; asked by the
  edit view for existing and new drafts, history, REST); and `module/functionlist` plus
  `[RoleSettings] LimitationHandlers[<name>]=<class>` with `ezpContentLimitationHandler::checkAccess()` and
  `permissionSQL()`. A limitation without a handler denies everywhere, so the handler and the registration ship
  together.
- **Publish** has no such filter. The workflow gate (`expWorkflowGateType`, `expWorkflowGateDecision`) runs on every
  publish of bound content and already cancels to draft with a history note (`cancel_to_draft`).
- The pending version cannot be edited by anyone but its creator (kernel `findEditVersion()`); reviewer edits go
  through a copy (review-options D6). The stage rule is therefore about *new edits of content under workflow* (a new
  draft of published content, or drafts older than the instance), not about the pending version itself.

Overlap checked: `add-workflow-content-change-gates` gates delete, move, hide
and location removal, not edit or publish rules; `fix-workflow-security-hardening` covers fire/cancel/read access and
webhook secrets; `add-workflow-object-state-trigger` starts workflows from states and uses the same stage-to-state
mirror but adds no access rule; `add-workflow-review-options` owns reviewer edits. Nothing here duplicates them.

## Goals / Non-Goals

**Goals:**
- A stage can state who edits, enforced on the server, without a kernel change.
- A policy limitation by stage for roles, with list-fetch support.

**Non-Goals:**
- No replacement of the State limitation; it keeps working and stays the way to write role-per-state rules.
- No version lock, no `content/unlock` (proposal, Out of scope).
- No rule for reading, deleting or moving content.

## Architecture rules this change keeps

- *New functionality goes into an extension; lib/ and kernel/ untouched.* Both hooks are the kernel's own extension
  points; no kernel table needs a row.
- *Names the policies and limitations:* the new limitation `WorkflowStage` on `content/edit` and `content/publish`
  (D3); no new policy function.
- *INI:* one listener line and one limitation-handler line in the extension's `settings/site.ini.append.php`
  (`[Event] Listeners[]`, `[Event]` for `module/functionlist`, `[RoleSettings] LimitationHandlers[]`). Extension
  level is right: they are the same on every installation. INI cache cleared after the change.
- *Database:* none. `edit` is a stage key in the definition JSON; permission SQL reads `expwf_instance`
  (existing).
- *Upstream-bound:* no installation detail in any artifact; comments in code carry no decision id.

## Decisions

### D1 The stage attribute and its values
`stages[].edit` is `anyone` (default, key absent), `author`, `assignees` or `nobody`. `author` is the creator of the
version the instance follows (`expwf_instance`: object and version; creator read from the version). `assignees` is the
set the stage already defines for tasks and reviewer edits: `expWorkflowTaskLogic::approversFor()` over the stage's
assignees and the reviewers the author chose. One definition of "assignee" for task, vote, reviewer edit and lock.
Alternatives: a free list of roles on the stage (rejected: roles are what the policy limitation is for; the stage
describes people in the process); a transition-level flag (rejected: the lock is a property of the time spent in the
stage, like `kind`).

### D2 Narrowing filter on `content/edit/access`
A listener `expWorkflowEditLock::editAccess( $allowed, $object, $version, $userId, $language )` returns `false` when
`$allowed` is false or a running instance of the object sits in a stage that excludes the user; otherwise it returns
`$allowed` unchanged. It never turns `false` into `true` (the "Roles still count" scenario). Instances are looked up by
object id and status `running`; with more than one (different versions) the most restrictive stage wins. The rule
runs on arrays for the decision (`expWorkflowEditLockRule::allows( $stage, $facts )`, kernel-free, like
`expWorkflowPermission`); the listener only gathers facts. No instance, or an unreadable definition: `$allowed`
unchanged and one log line (a broken definition must not lock content out).
The check runs only for users the kernel already allows.

### D2a One indexed query per check, no cache
Each check makes one indexed query (`allRunningForObject()`, `expwf_instance (object_id, status)`) and nothing else when
the object has no running instance; the definition, the author and the group members are read only when a stage's rule
needs them. Listener and handler keep no cache and no static state: a persistent worker would serve the next request
from the same process, and a stale stage would lock content wrongly or leave it open. Measured in task 2.3: ten checks
on content without an instance make ten queries, none extra after the first.

### D3 Limitation "Workflow stage" through the kernel's handler interface
Name `WorkflowStage`, values `<identifier>/<stage id>` from the published definitions (list built by an
`expWorkflowPolicy` method in the style of `transitions()`), registered for `content/edit` and `content/publish` by a
`module/functionlist` listener; handler class `expWorkflowStageLimitation implements ezpContentLimitationHandler`.
Before any comparison the values are filtered against the set of published stages (`<identifier>/<stage id>`, as
`expWorkflowPolicy::stages()` lists them; injectable for tests); only exact ids pass, which also keeps the PHP
comparison and the database's case-insensitive one from disagreeing. `checkAccess()` answers true when the subject's
object has a running instance whose `<identifier>/<stage>` is among the remaining values; `permissionSQL()` returns
`ezcontentobject.id IN ( SELECT i.object_id FROM expwf_instance i INNER JOIN expwf_definition d ON d.id =
i.definition_id WHERE i.status = 'running' AND ( ( d.identifier = '…' AND i.stage = '…' ) OR … ) )` with the values
escaped by the database layer (self-contained condition, as the interface demands). Without a remaining value both
answer false. Alternative considered: generate State limitation entries per stage — they
exist already, but are per workflow group and need the role edited when a stage is added; the new limitation names
the stage across workflows, and a removed stage simply matches nothing: removed means no longer in the published definition, and then nothing
matches, not even instances that still run on an older version of it.
A policy with the limitation does not match content without an instance (the kernel treats a non-matching policy as
not granting); the documentation says to combine it with a policy for unbound content.

### D4 Publish check in the gate
`expWorkflowGateDecision` gets a row before the existing ones: a publish by a user whom the stage of a *running*
instance of the object excludes → `cancel_to_draft`, note `edit_locked:<stage>`. The kernel offers no filter on
publish, and the gate already sees every publish. The row runs before the `bound` check (D4a), so it covers every object that has a
running instance, bound or not; the edit filter (D2) covers the same objects on the edit side. A publish by the system user (importers, the cron run that carries out an approved publish)
is never refused by this row; otherwise an approved publish would be refused by the stage it just left.

### D4a Which publishes the row refuses
The publish row applies to other versions only: the instance's own `edit_version` / submit of a draft / cron re-run
of the deferred process / system user are never refused. The check fails open like D2 (an error logs and lets the gate
continue; the rest of the gate fails closed). The row runs before the `bound` check and applies whenever any running
instance excludes the user. The lock is per content object, across all languages: a translator publishing a translation draft while a parent-language instance sits in a stage that excludes them is refused at the gate, exactly as `content/edit/access` already refuses them, so the translation join cannot start until that stage is left or the instance is cancelled. Decided: document it, no carve-out for translators; a different lock scope would be a spec change of its own. `expWorkflowEditLock::restrictedBy()` skips instances that
follow the published version or hold it as `edit_version`; the gate asks once, before its first round, and notes a
refusal on the instance that holds the lock because the published version may have no instance of its own.

### D5 Interaction with reviewer edits
The reviewer edit copies the pending version into a new draft owned by the reviewer, and opening that draft asks
`content/edit/access` for that reviewer. `author` and `nobody` would refuse it, so the combination is not allowed:
the validator reports `reviewers_may_edit` on a transition leaving a stage with `edit: author` or `nobody`
(`edit_conflicts_reviewer_edit`). `anyone` and `assignees` work with reviewer edits unchanged.

### D6 Validation, editor, tab
Validator finding keys `invalid_edit` (value), `edit_assignees_empty` (D1: no assignees, no `author_selects` on a
leaving transition), `edit_conflicts_reviewer_edit` (D5); texts in `doc/index.md` and the finding catalogue. Editor:
radio group in the stage panel (no `<select>`, no inline style: CSP rules of `doc/invariants.md`), label keys literal,
`toDefinition()` drops `anyone`; the box shows a lock mark for non-`anyone`. Tab: one line next to the current stage.
Translations `ger-DE` plus the extension's catalogue as for other texts.

## Risks / Trade-offs

- [A lock-out by a stage that no one leaves] → the existing `waiting_dead_end` finding and cancel path stay; users
  with `expworkflow/cancel` can end the instance, which lifts the lock; the Workflow tab names the lock.
- [`nobody` blocks the author from fixing a typo] → intended; the transition back to a draft stage is the way, and the
  validator does not hide this.
- [Filter runs on every edit check] → one indexed query per check and nothing else for an object without a running
  instance, no cache (D2a); measured in task 2.3: ten checks, ten queries.
- [Edit check by other users, e.g. notifications] → the filter receives the user id of the check, not the current
  user; the rule uses that id.
- [A role with the limitation but no policy for unbound content] → documented; the role editor text names it.
- [Permission SQL regression in list fetches] → covered by a database test that fetches the editable list with and
  without the limitation.

## Migration Plan

No schema or data step. Deploy with the code; the filter and handler register through INI (clear all caches per
siteaccess VarDir). Rollback: remove the listener and handler lines or the code; a role with the limitation would then
deny (kernel safety rule), so remove the limitation from roles first (documented in the upgrade note). Definitions
keep a stage's `edit` key; older code ignores unknown stage keys in running instances, but the validator of older code
would report it, so publish definitions with `edit` only after the code is deployed.

## Open Questions

- Should `author` also cover the users who may edit the author's drafts through a co-editor listener (`content/edit/access`
  of other extensions)? Default here: no, the rule only narrows, so other listeners may still refuse but not extend it.
- Is `nobody` also meant to stop a *publish by an administrator*? Here it does, except the system user (D4); a
  decision whether a role-based override (policy function) is wanted instead.
- Whether a general version lock ("assigned only", `content/unlock`) is wanted at all as a separate kernel
  ticket (proposal, Out of scope) is open.
