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

**Schreiben.** Wiederherstellen, Sektion zuweisen und Zustände setzen sind bereits GraphQL-Mutationen
(`restoreContent`, `assignSection`, `setObjectStates`); Teilbäume entfernen ist ein Content-Job des Bereichs `bulk`.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=objects
```
