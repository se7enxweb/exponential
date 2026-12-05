# Proposal

The set `objects` gains the changes the administration makes to an object outside its edit form: set states, assign
a section, restore from the trash, purge from the trash; and the related objects of a draft, as the edit form adds and
removes them. Each runs the code of its page, moved into shared functions.
Meant for upstream.

## Why

An editor tool or an administration front end needs these four actions. The GraphQL mutations (`restoreContent`,
`assignSection`, `setObjectStates`) belong to the content API and its class rules and were written beside the pages,
so the page and the mutation could drift apart. The operations of the contract run the pages' own code instead.

## What Changes

- `expContentObjectActions` (kernel): `updateStates()`, `partitionSectionNodes()`, `assignSectionToSubtrees()`,
  `restoreFromTrash()`; the pages state/assign, section/assign and content/restore call them and behave as before.
- `objects.states.set` (state/assign, scope edit), `objects.sections.assign` (section/assign, edit),
  `objects.trash.restore` (content/restore, publish), `objects.trash.purge` (content/cleantrash, remove), never public,
  problems named; status done, waiting or cancelled from the workflows of the kernel operation.
- `objects.relations.add` and `objects.relations.remove` (content/edit, scope edit) on the requester's own draft of an
  object they may edit; the edit form's relation actions (kernel/content/relation_edit.php) move into
  `expContentObjectActions::addRelations()`, `addRelation()` and `removeRelations()`, and the form behaves as before.
- A section for a subtree above `[ContentJobSettings] NowLimit` answers 409 `use_content_job` (the page offers a
  background job there).
- The purge takes only objects that are in the trash (`Exponential\Service\Trash::trashedIDs()`, the kernel's rule
  that the trash page's Remove follows too since main 42cf1c2ce1); any other id is skipped and never touched.

## Capabilities

### Modified Capabilities
- `api/objects`

## Impact

Kernel: `kernel/classes/expcontentobjectactions.php`, the three page views, `kernel/content/relation_edit.php`, `expapiobjectoperations.php`,
`autoload/ezp_kernel.php`, EN and DE documentation, tests. No schema change.
