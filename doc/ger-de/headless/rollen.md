# Rollen

**Was das ist.** Der Funktionsbereich `roles` ([Funktionsbereiche](funktionsbereiche.md)) liest die Rollen der
Installation für eine Rechteprüfung, einen Compliance-Bericht oder ein Administrations-Frontend: jede Rolle mit ihren
Richtlinien (Modul, Funktion und Einschränkungen) und den Benutzern und Benutzergruppen, denen sie zugewiesen ist, samt
der Einschränkung jeder Zuweisung. Er liest nur: Rollen anlegen, bearbeiten und zuweisen bleibt in der Administration,
mit ihren Formular-Tokens und ihrem Audit.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `roles.list` | `GET /api/content/v1/roles` | `rolesList` | alle Rollen nach Namen, mit `policyCount` und `assignmentCount` |
| `roles.get` | `GET /api/content/v1/roles/{id}` | `rolesGet` | eine Rolle: `policies` (`module`, `function`, `limitations` mit `identifier` und `values`) |
| `roles.assignments` | `GET /api/content/v1/roles/{id}/assignments` | `rolesAssignments` | wem sie zugewiesen ist: `contentId`, `name`, `limitation` (`Subtree`, `Section` oder null), `limitationValue`; `q`, `limit`, `offset` |

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=roles
```

## Beispiele

```bash
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/roles/3
```

```graphql
{ rolesGet(id: 3) { name policies { module function limitations { identifier values } } } }
```

```ts
import { rolesList, rolesAssignments } from '@exponentialcms/api/roles';
const { items } = await rolesList(client, {});
const who = await rolesAssignments(client, { id: items[0].id, limit: 20 });
```

`*` als Modul oder Funktion heißt jedes Modul oder jede Funktion. Die Werte einer Einschränkung stehen so da, wie die
Administration sie speichert: Klassen-, Sektions- und Knoten-Kennungen, Teilbaum-Pfade (`/1/2/60/`), `1` für „eigene“,
Sprachcodes. Eine Zuweisung, deren Benutzer oder Gruppe entfernt wurde, antwortet `contentId: null, name: null`; die
Zuweisungen sind sortiert wie in der Rollenansicht (die ohne Objekt zuerst, dann nach Namen).

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle drei | `role/*` (das Rollen-Modul der Administration) | nie (intern) |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter außerhalb seines Schemas (mit `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | nicht angemeldet; kein `role/*` |
| 404 | `not_found` | eine Rollen-Kennung, die es nicht gibt (oder ein Entwurf einer Rolle); der Bereich ist aus |

## Tests

`tests/tests/kernel/classes/api/expApiRoleOperationsTest.php`: gültige Deskriptoren, die nur lesen und ihre Probleme
nennen, der Bereich registriert und aus, nur `role/*` und nie öffentlich, die Form einer Zuweisung und einer
Einschränkung.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Zugriff: Was darf ich?](zugriff.md)
