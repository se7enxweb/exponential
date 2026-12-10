# Proposal

Ticket: #16862, subticket of #16858, part of the workflow designer (#16702). Written for any Exponential
installation; no artifact names a siteaccess or customer. A workflow stage limitation and a version lock are common
in comparable content platforms.

## Why

Today an editorial stage restricts nothing about editing. The stage is mirrored into an object state (`wf_*`), and a
role may carry a State limitation on `content/edit` and `content/publish`, so "only editors-in-chief edit while the
content is in review" can be written by hand, per role and per state. That covers part of the need, but three things
stay open: the rule lives in role configuration far from the workflow that causes the situation (and is forgotten when
a stage is added); it can only name a role, never "the assignees of this stage" or "only the author", which differ per
content; and nothing says "nobody edits while the legal check runs" without a dummy role. Editors then change content
that reviewers are voting on, and votes are given for text that no longer exists.

## What Changes

- A stage MAY carry `edit`, who may edit the content while an instance sits in that stage: `anyone` (default, today's
  behavior), `author` (the creator of the version under workflow), `assignees` (the stage's assignees or chosen
  reviewers), `nobody`. The rule only narrows what the user's roles already allow; it never grants.
- The rule is enforced on the server where the kernel asks whether a user may edit (opening the editor, creating a
  draft, REST and other edit checks), and again when a version is published: a publish by a user the stage excludes is
  refused with a history note. Hiding buttons in the interface is not the enforcement.
- A new limitation "Workflow stage" for the policies `content/edit` and `content/publish`, offered in the role editor
  with the stages of the published workflows. It matches content that has a running instance in that stage, so one
  policy can say "Editors may edit while in stage Draft of any workflow" across workflows. It is registered through
  the kernel's limitation-handler interface; no kernel change.
- Reviewer edits keep working as designed: with `edit: assignees` and `reviewers_may_edit` the reviewer edits through
  the copy of the pending version (review-options D6); `edit` does not replace that mechanism.
- Validator findings for an unknown `edit` value and for `edit: assignees` on a stage without assignees and without author-chosen reviewers, and for `edit: author` or
  `nobody` combined with `reviewers_may_edit`; the editor's stage panel offers the four choices; the Workflow tab says who may edit now.
- No new table: `edit` is a key of the stage in the definition JSON.

## Capabilities

### New Capabilities
- `workflow/stage-edit-lock`: who may edit or publish content while a workflow instance sits in a stage, the "Workflow
  stage" policy limitation, and how a refusal is reported.

### Modified Capabilities
- `workflow/definition`: ADDED requirement for the stage attribute `edit` and its validation.
- `workflow/editor`: ADDED requirement for the choice in the stage panel.

## Impact

- Code in `extension/expworkflow` only (definition and validator, a listener class for the kernel's
  `content/edit/access` filter, a limitation handler registered through `module/functionlist` and `[RoleSettings]
  LimitationHandlers[]`, a gate row on publish, editor config and JS, tab text, translations, docs, tests). No kernel
  change, no schema change; existing definitions stay valid (no `edit` means `anyone`).
- Depends on the kernel features `content/edit/access` and the limitation handlers (`doc/eng-us/features/6.0/`),
  both present in this tree; task 1.1 checks it.
- Existing installations: nothing to run. Roles gain the new limitation only when an administrator adds it.

## Out of scope

- Version lock with "assigned only" and a `content/unlock` function: the kernel has no lock on versions
  and the stage rule above gives the same protection per stage; a general lock is a kernel feature and its own ticket.
- Gating delete, move, hide and location removal: `add-workflow-content-change-gates`.
- Who may fire a transition, cancel an instance or read the content: `fix-workflow-security-hardening`.
- Starting a workflow from an object state: `add-workflow-object-state-trigger`.
- Editing by reviewers through a copy of the pending version: `add-workflow-review-options` (unchanged).
