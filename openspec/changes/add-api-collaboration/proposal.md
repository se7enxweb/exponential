# Proposal

A new feature set `collaboration` on the API contract: the rest of the collaboration module beside the editorial inbox.
Meant for upstream.

## Why

The set `editorial` answers the inbox counts and the decisions of approvals. A front end could not list the
requester's collaboration groups, the items of one group with their read state, an item's participants and messages,
nor do what the collaboration pages do with them, without the administration's HTML pages.

## What Changes

- `collaboration.groups`, `.groups.create`, `.groups.rename`, `.groups.delete`: the requester's groups with item and
  unread counts, managed through `expCollaborationGroupManager` (which now also returns a stable `code` for each
  refusal and the new group's id; the pages use `ok` and `text` as before).
- `collaboration.items`: `expCollaborationInbox::fetch()` with the group and a new `read` filter (`all` by default, so
  the page is unchanged); `fetch()` also returns `group_counts`.
- `collaboration.item`: the inbox row, the participants (id, type, role, name, isMe) and the messages (author id and
  name, text, created, unread); never an e-mail address or another field of an account.
- `collaboration.items.move`, `collaboration.items.markRead`, `collaboration.messages.add`.
- The page actions move into `expCollaborationActions`: `canOpen()` (was `Collaboration\Item::access()`, which now
  calls it), `messageRefusal()` and `addMessage()` (the approval handler's Comment), `markRead()` (the item page). The
  pages behave as before. `editorial.approval.comment` uses the same rule and now answers 409 `closed` on a decided
  approval, as the page refuses it.
- Policy `collaboration/*`, never a public request; every operation names its problems. Off by default.

## Capabilities

### New Capabilities
- `api/collaboration`

## Impact

Kernel: `kernel/classes/api/sets/expapicollaborationoperations.php`, `kernel/classes/expcollaborationactions.php`,
`expcollaborationinbox.php`, `expcollaborationgroupmanager.php`, the collaboration item view and the ezapprove
handler, `settings/rest.ini` (ProviderList), `autoload/ezp_kernel.php`, EN and DE documentation, a test. No schema
change.
