# api/objects Specification

## ADDED Requirements

### Requirement: The pages' code
Setting states, assigning a section and restoring from the trash through the set `objects` SHALL run the same
functions as the pages state/assign, section/assign and content/restore.

#### Scenario: A restore
- **WHEN** an object is restored through `objects.trash.restore`
- **THEN** `expContentObjectActions::restoreFromTrash()` restores it, as the restore page does, and it is published
  below its original parent and out of the trash

### Requirement: Only what the requester may assign
`objects.states.set` SHALL refuse as a whole when one state is not in the object's allowed assign state list.

#### Scenario: An internal lock state
- **WHEN** an administrator sets `ez_lock/locked`, which is not assignable
- **THEN** the answer is 403 and no state changes

### Requirement: Purge only the trash
`objects.trash.purge` SHALL purge only objects that are in the trash and answer every other id as skipped.

#### Scenario: A live object among the ids
- **WHEN** the purge names a trashed object and object 1
- **THEN** the trashed object is purged, `skipped` is `[1]` and object 1 stays published

### Requirement: Large subtrees are content jobs
`objects.sections.assign` SHALL answer 409 `use_content_job` for a subtree with more objects than
`[ContentJobSettings] NowLimit`.

#### Scenario: A large subtree
- **WHEN** a section is assigned to a node whose subtree exceeds NowLimit with scope subtree
- **THEN** nothing changes and the answer is 409 `use_content_job`

### Requirement: Relations only on the requester's own draft
`objects.relations.add` and `objects.relations.remove` SHALL change only a draft created by the requester of an object
the requester may edit in the draft's language, through the functions the edit form uses.

#### Scenario: Someone else's draft
- **WHEN** an editor adds a relation to a draft created by another user
- **THEN** the answer is 403 `forbidden` and the draft's relations do not change

#### Scenario: A published version
- **WHEN** the version named is published
- **THEN** the answer is 409 `not_a_draft`

#### Scenario: Add and remove
- **WHEN** the author adds objects 57 and 58 to their draft, one of them already related
- **THEN** `changed` holds the new one, `skipped` the other, and removing it again leaves embed, link and attribute
  relations of the draft untouched
