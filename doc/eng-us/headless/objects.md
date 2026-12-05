# Relations, states, sections and the trash

**What this is.** The feature set `objects` ([Feature sets](feature-sets.md)) reads what lies around a content object
beside its fields: its relations both ways, its states, the sections, and the trash.

| Operation | REST | GraphQL | Who | What |
|---|---|---|---|---|
| `objects.relations` | `GET /api/content/v1/objects/relations/{objectId}[?direction=out|in|both&limit=]` | `objectsRelations` | readers of the object | the related objects, outgoing (`out`: this object relates to them) and reverse (`in`), each with `kinds` (`common`, `embed`, `link`, `attribute`) and the `attribute` of an attribute relation |
| `objects.states` | `GET /api/content/v1/objects/states/{objectId}` | `objectsStates` | readers of the object | the object's state in each state group: `group`, `state` (identifiers), `name` |
| `objects.sections` | `GET /api/content/v1/objects/sections` | `objectsSections` | `section/view` | the sections: `id`, `name`, `identifier` |
| `objects.trash` | `GET /api/content/v1/objects/trash[?q=&limit=&offset=]` | `objectsTrash` | `content/restore` | the trash, newest first, by words in the name, with where each item was (`originalParentNodeId`, `originalPath`) |

```bash
curl -s https://www.example.com/api/content/v1/objects/relations/329
# {"objectId":329,"items":[{"objectId":116,"mainNodeId":118,"name":"form-426165-unsplash","classIdentifier":"image",
#  "direction":"out","kinds":["attribute"],"attribute":"image"}, ...]}
```

**Who.** A relation is answered only when the requester may read the object at its other end; the relations and
states of an object only to readers of the object (404 otherwise, as for one that does not exist).

## Changes

The changes the administration makes to an object outside its edit form, each running **the page's own code**
(`expContentObjectActions` for state/assign, section/assign and content/restore; `Exponential\Service\Trash` for the
trash's Remove), so a fix in one is a fix in both. The pages behave as before.

| Operation | REST | GraphQL | Policy, key scope | What |
|---|---|---|---|---|
| `objects.states.set` | `PUT /api/content/v1/objects/states/{objectId}` `{"states":["review_hold/held"]}` | `objectsStatesSet` | `state/assign`, `edit` | sets states, `group/state` as `objects.states` answers them, one per group; every one must be a state the requester may give this object (`allowed_assign_state_id_list`, as the page offers them), else 403 for all; answers `status` and the states after |
| `objects.sections.assign` | `POST /api/content/v1/objects/sections/{sectionId}/assign` `{"nodeId":61,"scope":"subtree"}` | `objectsSectionsAssign` | `section/assign`, `edit` | the section for the node's object and, by `scope`, below it: `subtree` (default, everything), `inherited` (where it has the node's section), `object` (only it); objects below that the requester may not assign keep theirs, as on the page |
| `objects.trash.restore` | `POST /api/content/v1/objects/trash/{objectId}/restore` `{"parentNodeId":2}` | `objectsTrashRestore` | `content/restore`, `publish` | back below the original parent, or below `parentNodeId`; `content/create` there is checked first; published through content/publish and audited as a restore |
| `objects.trash.purge` | `POST /api/content/v1/objects/trash/purge` `{"objectIds":[123,124]}` | `objectsTrashPurge` | `content/cleantrash`, `remove` | purges up to 100 objects of the trash for good; an id that is not in the trash is answered in `skipped` and never touched |

`status` is `done`, `waiting` (a workflow of the operation holds the change, such as an approval) or `cancelled` (a
workflow refused it). Setting states runs the workflows of content/updateobjectstate, as the GraphQL mutation does;
the page state/assign does not, as before.

A large subtree is what the page confirms and offers as a background job: when the subtree of `objects.sections.assign`
has more objects than `content.ini [ContentJobSettings] NowLimit`, the answer is 409 `use_content_job`; start a
content job of the type `section` with `bulk.contentJobs.start` ([Bulk operations](bulk-and-jobs.md)). States for a
whole subtree are a content job of the type `state` too. Emptying the whole trash and removing subtrees are content
jobs as well.

The GraphQL API keeps its own mutations (`restoreContent`, `assignSection`, `setObjectStates`,
[GraphQL reference](graphql-reference.md)), which belong to the content API and its class rules (a class graphql.ini
leaves out is not changed there); these operations act as the administration pages do.

| HTTP | `code` | When |
|---|---|---|
| 403 | `forbidden` | a state, section or parent the requester may not use |
| 404 | `not_found` | an object the requester may not read, a node, section or state group that does not exist; an object that is not in the trash (restore) |
| 409 | `original_location_gone` | restore without `parentNodeId` when the original parent is gone |
| 409 | `use_content_job` | a section for more objects than `NowLimit` |
| 422 | `invalid` | an unknown `group/state`; two states of one group |

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=objects
```

Tests: `tests/tests/kernel/classes/api/expApiObjectOperationsTest.php` (no database: the policies and scopes, never
public, the status of an operation, the pages and the API calling the same functions, the purge only of trashed objects).
