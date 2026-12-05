# Beziehungen, Zustände, Sektionen und Papierkorb

**Worum es geht.** Der Bereich `objects` ([Funktionsbereiche](funktionsbereiche.md)) liest, was um ein Inhaltsobjekt
neben seinen Feldern liegt: seine Beziehungen in beide Richtungen, seine Zustände, die Sektionen und den Papierkorb.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `objects.relations` | `GET /api/content/v1/objects/relations/{objectId}[?direction=out|in|both&limit=]` | `objectsRelations` | Leser des Objekts | verbundene Objekte, ausgehend (`out`) und rückwärts (`in`), mit `kinds` (`common`, `embed`, `link`, `attribute`) und dem `attribute` einer Attributbeziehung |
| `objects.states` | `GET /api/content/v1/objects/states/{objectId}` | `objectsStates` | Leser des Objekts | der Zustand in jeder Zustandsgruppe |
| `objects.sections` | `GET /api/content/v1/objects/sections` | `objectsSections` | `section/view` | die Sektionen |
| `objects.trash` | `GET /api/content/v1/objects/trash[?q=&limit=&offset=]` | `objectsTrash` | `content/restore` | der Papierkorb, neueste zuerst, mit dem früheren Ort |

**Wer.** Eine Beziehung nur, wenn der Anfragende das Objekt am anderen Ende lesen darf; Beziehungen und Zustände nur
für Leser des Objekts (sonst 404).

## Änderungen

Die Änderungen, die die Administration außerhalb des Bearbeitungsformulars an einem Objekt vornimmt, jede mit **dem
Code der Seite selbst** (`expContentObjectActions` für state/assign, section/assign und content/restore;
`Exponential\Service\Trash` für Entfernen im Papierkorb), so dass eine Korrektur in einem eine Korrektur in beiden ist.
Die Seiten verhalten sich wie bisher.

| Operation | REST | GraphQL | Richtlinie, Schlüssel-Scope | Was |
|---|---|---|---|---|
| `objects.states.set` | `PUT /api/content/v1/objects/states/{objectId}` `{"states":["review_hold/held"]}` | `objectsStatesSet` | `state/assign`, `edit` | setzt Zustände, `group/state` wie `objects.states` sie liefert, einer je Gruppe; jeder muss ein Zustand sein, den die anfragende Person diesem Objekt geben darf (`allowed_assign_state_id_list`, wie die Seite sie anbietet), sonst 403 für alle; liefert `status` und die Zustände danach |
| `objects.sections.assign` | `POST /api/content/v1/objects/sections/{sectionId}/assign` `{"nodeId":61,"scope":"subtree"}` | `objectsSectionsAssign` | `section/assign`, `edit` | die Sektion für das Objekt des Knotens und, je nach `scope`, darunter: `subtree` (Standard, alles), `inherited` (wo es die Sektion des Knotens hat), `object` (nur es); Objekte darunter, denen die Person die Sektion nicht geben darf, behalten ihre, wie auf der Seite |
| `objects.trash.restore` | `POST /api/content/v1/objects/trash/{objectId}/restore` `{"parentNodeId":2}` | `objectsTrashRestore` | `content/restore`, `publish` | zurück unter den ursprünglichen Elternknoten oder unter `parentNodeId`; `content/create` dort wird zuerst geprüft; veröffentlicht über content/publish und als Wiederherstellung protokolliert |
| `objects.trash.purge` | `POST /api/content/v1/objects/trash/purge` `{"objectIds":[123,124]}` | `objectsTrashPurge` | `content/cleantrash`, `remove` | löscht bis zu 100 Objekte des Papierkorbs endgültig; eine ID, die nicht im Papierkorb ist, steht in `skipped` und wird nie angefasst |

`status` ist `done`, `waiting` (ein Workflow der Operation hält die Änderung, etwa eine Freigabe) oder `cancelled` (ein
Workflow hat sie abgelehnt). Zustände setzen führt die Workflows von content/updateobjectstate aus, wie die
GraphQL-Mutation; die Seite state/assign tut das wie bisher nicht.

Ein großer Teilbaum ist, was die Seite bestätigen lässt und als Hintergrund-Job anbietet: hat der Teilbaum von
`objects.sections.assign` mehr Objekte als `content.ini [ContentJobSettings] NowLimit`, ist die Antwort 409
`use_content_job`; starten Sie einen Content-Job des Typs `section` mit `bulk.contentJobs.start`. Zustände für einen
ganzen Teilbaum sind ebenfalls ein Content-Job (Typ `state`), ebenso den ganzen Papierkorb leeren und Teilbäume
entfernen.

Die GraphQL-API behält ihre eigenen Mutationen (`restoreContent`, `assignSection`, `setObjectStates`), die zur
Content-API und ihren Klassenregeln gehören; diese Operationen handeln wie die Seiten der Administration.

| HTTP | `code` | Wann |
|---|---|---|
| 403 | `forbidden` | ein Zustand, eine Sektion oder ein Elternknoten, den die Person nicht verwenden darf |
| 404 | `not_found` | ein Objekt, das die Person nicht lesen darf, ein Knoten, eine Sektion oder Zustandsgruppe, die es nicht gibt; ein Objekt, das nicht im Papierkorb ist (Wiederherstellen) |
| 409 | `original_location_gone` | Wiederherstellen ohne `parentNodeId`, wenn der ursprüngliche Elternknoten fehlt |
| 409 | `use_content_job` | eine Sektion für mehr Objekte als `NowLimit` |
| 422 | `invalid` | ein unbekanntes `group/state`; zwei Zustände einer Gruppe |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=objects
```
