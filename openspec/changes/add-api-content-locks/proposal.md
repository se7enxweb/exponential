# Proposal

Set 7 (versions and editorial), content locks: who holds an object for editing, taking and giving back that hold, and
an administrator breaking it. A design for review first; nothing is implemented in this change. Meant for upstream.

## Why

Headless editors work beside the administration and beside each other. Today two of them find out that they edited the
same object only at publishing time (the edit conflict page, `eZContentObjectVersion::hasConflicts()`), and
`editorial.editing` can only say that someone else has a draft changed in the last hour.

## What the kernel has today

The order was to build locks on the kernel's existing locking. There are three mechanisms; none is a lock of an object
by a user:

1. **The object state group `ez_lock`** (`not_locked`, `locked`, created by every install). It locks an object for
   everybody whose `content/edit` policy carries a state limitation (`StateGroup_ez_lock`). It records no owner, and the
   default roles carry no such limitation, so on a default install it changes nothing. Nothing in the kernel sets it on
   its own: an editor does, on the states page or through `objects.states.set` with `ez_lock/locked`. The cronjob part
   `unlock` (`cronjobs/unlock.php`, `[CronjobPart-unlock]`, not in the default run) puts every locked object back to
   `not_locked`, with no notion of who locked it or since when.
2. **The class editor's lock** (`content.ini [ClassSettings] DraftTimeout`, 7200 seconds): the temporary version of a
   class is held by its modifier until the timeout, and the page `class/edit_locked.tpl` tells others. It covers classes
   only.
3. **The edit conflict check** at publishing: versions published after the draft was created are shown before
   publishing. It is a check after the fact, not a hold.

So "read, acquire, release, force-release" with an owner does not exist, and building it is a kernel feature of its own,
not an API on existing behaviour.

## Options

- **A. An owner on top of `ez_lock`.** Acquire sets `ez_lock/locked` and records the owner. The owner needs a store
  that does not exist (a column or a table), and the lock only binds users whose policies carry the state limitation. Two
  meanings in one state; not recommended.
- **B. An advisory edit lock (recommended).** A table `ezcontentobject_lock` (object id, language, user id, acquired,
  expires, primary key object id and language). Acquire succeeds when there is no unexpired lock of another user; it
  extends one's own. Release removes one's own; force-release (policy `content/unlock`, new, granted to Administrator)
  removes anyone's and is audited. A lock expires after `content.ini [EditLockSettings] Timeout` (default 1800 seconds,
  as long as the class editor's model suggests for content) and is extended by every autosave and store of a draft. The
  edit page shows "X is editing this since ..." and offers to continue read-only or (with `content/unlock`) to break the
  lock; publishing is not blocked, so nothing that works today stops working. `[EditLockSettings] Enabled=false` by
  default: without it the table is never written and the operations answer 404 as an unenabled set does.
- **C. Derived locks without a table.** "Locked" means another user has a draft of the object in the language modified
  within the timeout (what `editorial.editing` reports already). Acquire creates a draft, release discards it,
  force-release discards another user's draft (`content/versionremove`). No schema change, but releasing loses the other
  editor's work, so force-release is destructive. Not recommended.

## What Changes (option B, after the review)

- Kernel: table `ezcontentobject_lock` in the kernel schema and the update SQL of every database engine, class
  `expContentLock` (acquire, release, forceRelease, holderOf; expired rows removed by the cronjob `unlock.php`, which
  today releases the `ez_lock` state and would remove expired lock rows too), policy function `content/unlock`.
- Edit page: the notice and the read-only choice; autosave and store extend the lock.
- Set editorial: `editorial.lock.get` (holder id and name, acquired, expires, mine), `editorial.lock.acquire`,
  `editorial.lock.release`, `editorial.lock.forceRelease` (content/unlock; scope edit). Problems named: 404 object, 409
  `locked` (with the holder), 403 for force-release without content/unlock. Holders by id and name only.
- Events: `content.lock.acquired` and `content.lock.released` bound to the object and `content/versionread`, so a
  front end shows the hold live; never with a secret, delivered to webhooks like other object events.

## Capabilities

### Modified Capabilities
- `api/editorial`

## Impact

A schema change on every engine (MySQL/MariaDB, PostgreSQL, SQLite, Oracle, SQL Server, MongoDB collections), the edit
page and autosave, a policy function, and the set editorial. That is why this change waits for a decision before any
code: the editorial set itself does not need it, and option B touches the edit form every site uses.

## Questions for the review

1. Option B, or none (keep `editorial.editing` as the advisory signal)?
2. Does an expired or broken lock warn the editor who held it at the next store (recommended), or only at publishing?
3. Is `content/unlock` a new function, or is force-release part of `content/remove`?
