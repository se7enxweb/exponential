# Benutzerverzeichnis

**Was das ist.** Der Funktionsbereich `users` ([Funktionsbereiche](funktionsbereiche.md)) ist das Verzeichnis der
Benutzerkonten für Administratoren: die Konten auflisten und durchsuchen, ein Konto mit seinen Rollenzuweisungen und
Profilfeldern lesen und die Benutzergruppen lesen. Er ist die Seite **Benutzerkonten prüfen** (`user/hygiene`) als
API: die Liste entsteht im selben Code (`expUserHygiene`), mit denselben Filtern, derselben Suche, denselben
Sortierungen und Zuständen, so dass Seite und API nie voneinander abweichen. Er liest nur: Deaktivieren, Aktivieren und
Entsperren bleiben auf der Seite, nach ihrer Bestätigung.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `users.list` | `GET /api/content/v1/users` | `usersList` | die Konten, seitenweise (`limit` 1 bis 100, `offset`): `id`, `login`, `email`, `name`, `states`, `enabled`, `unactivated`, `locked`, `failedLoginAttempts`, `loginCount`, `lastLogin`, `idleDays`, `object`, `mainNodeId`, `groups`, `roles`, `sharedLogin`, `sharedEmail`; `total` und `emailShown` |
| `users.groups` | `GET /api/content/v1/users/groups` | `usersGroups` | die Benutzergruppen unter dem Benutzer-Wurzelknoten (`content.ini [NodeSettings] UserRootNode`) in Baumreihenfolge: `nodeId`, `objectId`, `name`, `parentNodeId`, `depth`, `memberCount`, `subgroupCount` und die jeder Gruppe zugewiesenen `roles` mit ihrer Einschränkung |
| `users.get` | `GET /api/content/v1/users/{id}` | `usersGet` | ein Konto (seine Content-Objekt-ID): alles aus der Liste, dazu `maxLogin`, `created`, `modified`, `roleAssignments` (jede Rolle mit `via` user oder group, der Gruppe, der Einschränkung) und `fields` |

Die Filter von `users.list`:

| Eingabe | Werte |
|---|---|
| `filter` | `all` (Standard), `enabled`, `disabled`, `unactivated`, `locked`, `never` (nie angemeldet), `inactive` (seit `days` Tagen nicht gesehen), `orphaned` (kein Objekt, nur ein Entwurf oder kein Ort im Baum), `duplicate_login`, `duplicate_email` |
| `days` | für `inactive`, 1 bis 36500 (Standard 180) |
| `groupNodeId` | nur Konten unterhalb dieses Gruppenknotens |
| `q` | Text, den Login oder Name enthält (für Anfragende, die Adressen sehen, auch die Adresse) |
| `sort`, `order` | `name` (Standard), `login`, `email`, `lastLogin`, `loginCount`, `id`; `asc` (Standard) oder `desc` |

`states` nennt das Dringendste zuerst: `disabled` oder `unactivated`, `locked`, `no_object`, `draft_only`,
`no_location`, `never`; `active`, wenn nichts davon zutrifft. `lastLogin` ist die Zeit der letzten Anmeldung oder der
letzten Anfrage nach einer längeren Pause, null bei nie. Konten, deren Objekt im Papierkorb liegt, werden nicht
gelistet.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=users
```

## Beispiele

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/users?filter=inactive&days=365&sort=lastLogin'
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/users/14
curl -s -H 'Authorization: Bearer <key>' https://www.example.com/api/content/v1/users/groups
```

```graphql
{
  usersList(filter: locked, limit: 50) { total items { id login name failedLoginAttempts groups { name } } }
  usersGet(id: 14) { login roleAssignments { name via groupName limitation { identifier value } } fields { identifier value } }
}
```

```ts
import { usersList, usersGet, usersGroups } from '@exponentialcms/api/users';
const { items } = await usersList(client, { filter: 'never', sort: 'name' });
const account = await usersGet(client, { id: items[0].id });
```

## Was er nie ausliefert

Kein Passwort und keinen Passwort-Hash, keinen Hash-Typ, keinen Kontoschlüssel, keine Sitzung und keinen Passkey. Die
Profilfelder (`fields`) von `users.get` gehen durch die Feldregel der API
([Funktionsbereiche, „Inhaltsfelder und Datenschutz“](funktionsbereiche.md#inhaltsfelder-und-datenschutz)): graphql.ini `HiddenFieldList[]` und
`HiddenDatatypeList[]` bleiben draußen, und das Konto (`ezuser`), ein Passwort (`ezpassword`) und die
Zwei-Faktor-Einrichtung (`sevenxauthentication2fa`) immer, gleich was die Einstellungen sagen. `fields` ist null, wenn
die anfragende Person das Objekt des Kontos nicht lesen darf (`content/read`).

**E-Mail-Adressen** werden nur ausgeliefert, durchsucht, sortiert und verglichen, wenn die anfragende Person Rollen
zuweisen darf (`role/assign`), wie auf der Seite. Ohne das sind `email` und `sharedEmail` null, `emailShown` ist false,
und der Filter `duplicate_email` und die Sortierung `email` antworten mit 403 (welche Konten eine Adresse teilen, ist
selbst eine Aussage über ihre Adressen).

## Die Dienste-Brücke

`services.expusergroup.rolesOf` (die Rollen einer Gruppe, `role/list`) ist über `[EzjscoreBridgeSettings]
SupersededFunctionList[]` zugunsten von `users.groups` als veraltet markiert
([Die Dienste-Brücke](dienste-bruecke.md)). Die anderen `expuser`- und `expusergroup`-Lesefunktionen der Freigabeliste
(`expuser::count`, der Gruppenbaum, Untergruppen und Mitgliederzahl einer Gruppe ...) sind offen für alle
Angemeldeten, ein anderes Publikum als dieser Bereich, und bleiben, wie sie sind.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle drei | `user/hygiene` (die Seite Benutzerkonten prüfen); Adressen zusätzlich `role/assign`; `fields` zusätzlich `content/read` auf das Konto | nie (intern) |

Wie die Seite wird die Liste nicht durch `content/read` eingeschränkt: wer `user/hygiene` hat, sieht Login und Namen
jedes Kontos, auch von Konten, die eine `content/read`-Einschränkung verbirgt, und von solchen ohne Objekt oder Ort.
Vergeben Sie die Funktion nur an Rollen, die alle Konten sehen dürfen.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | nicht angemeldet; kein `user/hygiene`; `duplicate_email` oder `sort=email` ohne `role/assign` |
| 404 | `not_found` | eine ID, die kein gelistetes Konto ist; ein `groupNodeId`, den es nicht gibt; der Bereich ist aus |
| 422 | `invalid` | ein Parameter außerhalb seines Schemas (mit `errors`) |
| 503 | `unavailable` | eine Datenbank ohne SQL (MongoDB ohne SQL-Rückfall), wo auch die Seite ihren Hinweis zeigt |

## Tests

`tests/tests/kernel/classes/api/expApiUserOperationsTest.php`: gültige Deskriptoren, die nur lesen und ihre Probleme
nennen, der Bereich registriert und aus, nur `user/hygiene` und nie öffentlich, `/users/groups` vor `/users/{id}`
geroutet, die Filter der Seite mit Adressen nur für `role/assign`, die Formen gegen ihre Schemas, kein Passwort, Hash,
Kontoschlüssel, keine Sitzung und kein Passkey gelesen, die Feldregel angewandt, und die überbrückten Gruppenrollen
zugunsten des Bereichs als veraltet markiert. Das SQL der Filter testet `expUserHygieneTest` auf SQLite.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Rollen](rollen.md)
- [Die Dienste-Brücke](dienste-bruecke.md)
