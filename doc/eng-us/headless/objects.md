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

**Writes.** Restoring from the trash, assigning a section and setting states are GraphQL mutations already
(`restoreContent`, `assignSection`, `setObjectStates`, [GraphQL reference](graphql-reference.md)); emptying the trash
and removing subtrees are content jobs of the set `bulk` ([Bulk operations](bulk-and-jobs.md)). This set does not
repeat them in another shape.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=objects
```

Tests: `tests/tests/kernel/classes/api/expApiObjectOperationsTest.php` (no database).
