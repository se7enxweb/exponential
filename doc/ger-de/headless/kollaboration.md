# Kollaboration

**Was das ist.** Der Funktionsbereich `collaboration` ([Funktionsbereiche](funktionsbereiche.md)) gibt einem
Frontend, was die Kollaborationsseiten (Mein Konto > Kollaboration) zeigen und tun: die Kollaborationsgruppen des
Anfragenden, die darin abgelegten Einträge mit Zustand und Lesestatus, einen Eintrag mit Beteiligten und Nachrichten,
und die Aktionen der Seiten: Gruppen anlegen, umbenennen und löschen, einen Eintrag in eine Gruppe ablegen, eine
Nachricht ergänzen, einen Eintrag als gelesen markieren. Der Bereich [editorial](versionen-und-redaktion.md) behält
die Zähler des Eingangs und die Entscheidungen über Freigaben; dieser Bereich ist der Rest des Moduls.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `collaboration.groups` | `GET /api/content/v1/collaboration/groups` | `collaborationGroups` | die Gruppen des Anfragenden mit `items` und `unreadItems`; `mainGroupId` |
| `collaboration.groups.create` | `POST /api/content/v1/collaboration/groups` `{"title":"Recht","parentId":0}` | `collaborationGroupsCreate` | eine neue Gruppe, oben oder unter einer eigenen Gruppe |
| `collaboration.groups.rename` | `PATCH /api/content/v1/collaboration/groups/{id}` `{"title":"..."}` | `collaborationGroupsRename` | benennt eine Gruppe um; nie die Hauptgruppe |
| `collaboration.groups.delete` | `DELETE /api/content/v1/collaboration/groups/{id}` | `collaborationGroupsDelete` | löscht eine Gruppe und ihre Untergruppen; ihre Einträge kommen in die Hauptgruppe, nie weg |
| `collaboration.items` | `GET /api/content/v1/collaboration/items?groupId=&status=&role=&type=&read=&limit=&offset=` | `collaborationItems` | die Einträge des Anfragenden, neueste zuerst, mit `unread`, `unreadMessages`, `messageCount`, der Gruppe |
| `collaboration.item` | `GET /api/content/v1/collaboration/items/{id}?messageLimit=&messageOffset=` | `collaborationItem` | ein Eintrag mit `participants` und `messages` (älteste zuerst); Lesen markiert ihn nicht als gelesen |
| `collaboration.items.move` | `POST /api/content/v1/collaboration/items/{id}/group` `{"groupId":7}` | `collaborationItemsMove` | legt den Eintrag in einer eigenen Gruppe ab |
| `collaboration.items.markRead` | `POST /api/content/v1/collaboration/items/{id}/read` | `collaborationItemsMarkRead` | markiert Eintrag und Nachrichten als gelesen, wie das Öffnen auf der Seite |
| `collaboration.messages.add` | `POST /api/content/v1/collaboration/items/{id}/messages` `{"text":"..."}` | `collaborationMessagesAdd` | ergänzt eine Nachricht wie der Kommentar der Freigabeseite: nur solange der Eintrag offen ist oder wartet |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=collaboration
```

## Einträge und Lesestatus

`collaboration.items` nimmt die Filter der Kollaborationsseite: `groupId` (0: alle Gruppen), `status` (`waiting`,
`approved`, `denied` bei Freigaben; `open`, `closed` bei anderen Typen), `role` (`approver`, `author`), `type` (ein
Kollaborationstyp wie `ezapprove`) und `read`: `unread` listet Einträge, die seit ihrer Änderung nicht geöffnet wurden
oder ungelesene Nachrichten anderer haben, `read` die übrigen. `unreadItems` zählt alle ungelesenen Einträge des
Anfragenden, unabhängig von den Filtern.

```bash
curl -s -H 'Authorization: Bearer <key>' 'https://www.example.com/api/content/v1/collaboration/items?read=unread&status=waiting'
curl -s -X POST -H 'Authorization: Bearer <key>' -H 'Content-Type: application/json' \
     -d '{"text":"Bitte den zweiten Absatz prüfen."}' https://www.example.com/api/content/v1/collaboration/items/42/messages
```

```graphql
{ collaborationGroups { mainGroupId items { id title items unreadItems } } }
{ collaborationItem(id: 42) { title state participants { id name role isMe } messages { authorName text created unread } } }
```

```ts
import { collaborationItems, collaborationItem, collaborationItemsMarkRead } from '@exponentialcms/api/collaboration';
const unread = await collaborationItems(client, { read: 'unread' });
const item = await collaborationItem(client, { id: unread.items[0].id });
await collaborationItemsMarkRead(client, { id: item.id });
```

## Beteiligte und Nachrichten

Ein Beteiligter hat `id` (der Benutzer oder das Objekt der Benutzergruppe), `type` (`user`, `group`, `custom`),
`role` (`standard`, `observer`, `owner`, `approver`, `author`, `custom`), `name` und `isMe`. Eine Nachricht hat
`authorId`, `authorName`, `text`, `created`, `isMine` und `unread` (von jemand anderem geschrieben, nachdem der
Anfragende den Eintrag zuletzt gelesen hat). Mehr von einem Konto wird nie geantwortet: keine E-Mail-Adresse, kein
Login, kein anderes Feld des Benutzers.

Eine Nachricht wird angenommen wie ein Kommentar der Freigabeseite (`expCollaborationActions::messageRefusal()`): bei
einer Freigabe nur solange sie wartet, bei anderen Typen nur solange der Eintrag offen ist oder wartet und nur, wenn
sein Typ Nachrichten führt; nie leer, über die API höchstens 2000 Zeichen. `editorial.approval.comment` folgt
derselben Regel.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| alle | `collaboration/*` (das Kollaborationsmodul: seine Seiten haben keine eigene Funktion); die Änderungen brauchen zusätzlich den Scope `edit` eines API-Schlüssels | nie (intern) |

Gruppen sind immer die eigenen (`expCollaborationGroupManager`). Ein Eintrag wird nur geantwortet, wenn der Anfragende
ihn auf der Seite öffnen dürfte (`expCollaborationActions::canOpen()`): seine Beteiligten und wen der Filter
`collaboration/item/access` zulässt; der Eintrag eines anderen ergibt 404 wie ein unbekannter, ein Beteiligter, den
dieser Filter aussperrt, 403. Die Seiten rufen dieselben Funktionen, so dass eine Korrektur in einem eine Korrektur in
beiden ist.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein Parameter außerhalb seines Schemas (mit `errors`) |
| 401 / 403 | `unauthorized` / `forbidden` | nicht angemeldet; kein `collaboration/*`; ein Schlüssel ohne Scope `edit`; ein Beteiligter, den `collaboration/item/access` aussperrt |
| 404 | `not_found`, `group_not_found`, `parent_not_found` | ein Eintrag, den der Anfragende nicht öffnen darf oder den es nicht gibt; eine Gruppe, die nicht seine ist; der Bereich ist aus |
| 409 | `duplicate_title`, `too_deep`, `too_many_groups`, `main_group` | eine Geschwistergruppe mit diesem Namen; tiefer als 5 Ebenen; mehr als 100 Gruppen; die Hauptgruppe umbenennen oder löschen |
| 409 | `closed`, `no_messages`, `no_handler` | der Eintrag ist entschieden oder geschlossen; sein Typ führt keine Nachrichten; sein Typ hat keinen Handler (gelesen markieren) |
| 422 | `empty_title`, `empty`, `too_long` | ein leerer Gruppenname; eine leere Nachricht; eine Nachricht über 2000 Zeichen |

## Ereignisse

`collaboration.message.added` (Felder `itemId`, `itemType`, `messageId`) ist ein Ereignis **für eine Empfängerin oder
einen Empfänger**: wird einem Eintrag eine Nachricht hinzugefügt, hört es jeder Beteiligte außer der Autorin oder dem
Autor, sonst niemand. Eine beteiligte Benutzergruppe steht für ihre aktiven Mitglieder (verschachtelte Gruppen
eingeschlossen); eine Nachricht erreicht höchstens 200 Benutzer. Jeder Weg einer Nachricht meldet es, denn alle gehen
über `expCollaborationActions::addMessage()`: `collaboration.messages.add`, `editorial.approval.comment` und der
Kommentar der Freigabeseite.

- Es ist über den GraphQL-Subscription-Strom (`contentEvents(events: [collaboration_message_added])` unter
  `/api/graphql/subscribe`, SSE oder WebSocket) und `events.feed` zu hören, für Benutzer mit `collaboration/*`.
- **Es geht nie an einen Webhook**: ein Endpunkt kann es nicht verlangen (422 `recipient_only`), und ein erneutes
  Senden schickt es nie.
- Es trägt nur IDs, nie den Text: die Nachricht selbst liefert `collaborationItem`, das prüft, ob der Benutzer den
  Eintrag noch öffnen darf.

Die redaktionellen Ereignisse (`approval.requested`, `approval.decided`) bleiben im Bereich editorial; eine
Benachrichtigung über eine neue Nachricht (Glocke, E-Mail) ist Sache der Benachrichtigungseinstellungen des Benutzers.

**Damit behoben.** Ein Eintrag mit einer Benutzergruppe unter den Beteiligten (eine Freigabe mit Freigabegruppen)
scheiterte für ein Mitglied vor der Prüfung der Gruppe (`eZCollaborationItem::userIsParticipant()` las die IDs von
`eZUser::groups()` als Objekte); er antwortet wieder, auf den Seiten und über die API.

## Einstellungen

Keine eigenen; die Kollaborationstypen stehen wie bisher in `collaboration.ini [HandlerSettings] Active[]`.

## Tests

`tests/tests/kernel/classes/api/expApiCollaborationOperationsTest.php`: gültige Deskriptoren, die ihre Probleme
nennen, registriert und aus, nur `collaboration/*` und nie öffentlich, die Form eines Eintrags, eines Beteiligten
(ohne Adresse) und einer Nachricht, die Ablehnungen der Gruppenverwaltung als Probleme, eine Nachricht abgelehnt wie
auf der Seite, die Seiten rufen die gemeinsamen Funktionen, die Empfänger von `collaboration.message.added` (nie die
Autorin, Gruppenmitglieder, höchstens 200, nie ein Webhook), eine beteiligte Gruppe in der Beteiligtenprüfung.

## Verwandte Seiten

- [Versionen und redaktionelle Arbeit](versionen-und-redaktion.md)
- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
- [Die Content-REST-API und der Vertrag](rest-und-openapi.md)
