# Benachrichtigungen

**Worum es geht.** Der Funktionsbereich `notifications` ([Funktionsbereiche](funktionsbereiche.md)) gibt Frontends und
Apps die eigenen Benutzer-Benachrichtigungen des Anfragenden, die der admin4-Glocke und von `usernotification/list`.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `notifications.list` | `GET /api/content/v1/notifications/notifications?state=&type=&source=&from=&to=&limit=&offset=` | `notificationsList` | neueste zuerst: `id`, `type`, `label`, `source`, `reference`, `created`, `read`, `title`, `text`, `url`; dazu `total` und `unread` |
| `notifications.get` | `GET .../notifications/{id}` | `notificationsGet` | eine Benachrichtigung |
| `notifications.unreadCount` | `GET /api/content/v1/notifications/unread-count` | `notificationsUnreadCount` | die Zahl der Glocke |
| `notifications.markRead` | `POST .../notifications/{id}/read` (`{"read":false}` für ungelesen) | `notificationsMarkRead` | gelesen oder wieder ungelesen |
| `notifications.markAllRead` | `POST /api/content/v1/notifications/read-all` | `notificationsMarkAllRead` | alle ungelesenen, optional eines `type` oder einer `source` |
| `notifications.dismiss` | `DELETE .../notifications/{id}` | `notificationsDismiss` | entfernt eine |
| `notifications.types` | `GET /api/content/v1/notifications/types` | `notificationsTypes` | die Typen der Installation und ihre Kanäle hier |
| `notifications.preferences` | `GET /api/content/v1/notifications/preferences` | `notificationsPreferences` | je Typ die Kanäle, an die die Site ihn sendet, und ob jeder für den Anfragenden an ist |
| `notifications.preferences.set` | `PUT /api/content/v1/notifications/preferences` `{"type":"search.saved_matched","channel":"email","enabled":false}` | `notificationsPreferencesSet` | schaltet einen Kanal eines Typs für das eigene Konto an oder aus |

**Zeilen.** Gebaut von `expUserNotificationFeed::row()`, wie Glocke und Listenseite sie bauen: die Texte des Typs, kein
Link für Inhalte, die weg sind oder die der Anfragende nicht lesen darf.

**Rechte.** Die Policy `usernotification/use`, nur angemeldete Benutzer, nur die eigenen Benachrichtigungen: die eines
anderen ergibt 404 wie eine unbekannte. Als gelesen markieren und entfernen brauchen nur den Schlüssel-Scope `read`.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=notifications
```

## Kanal-Einstellungen

Die Site legt fest, wohin ein Typ geht (`usernotification.ini [Subscriptions] Channels[<Typ>]`, sonst `Channels[*]`).
Ein Benutzer kann einen Kanal dieser Liste für sein eigenes Konto ausschalten, nie einen hinzufügen und nie `system`
ausschalten: dieser Kanal führt die Liste, die Glocke und `notifications.list`, auf die sich die anderen Kanäle beziehen.
Die Wahl liegt in der Benutzereinstellung `usernotification_channels_off` (`expUserNotificationPreferences`), eine
JSON-Zuordnung je Benutzer; der Kernel wendet sie beim Senden an (`expUserNotificationService::notifyUsers()`:
Empfänger mit denselben Kanälen teilen sich eine Nachricht). Eine Site, die nur an `system` sendet, liest keine
Einstellung.

```bash
curl -s -X PUT -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"type":"search.saved_matched","channel":"email","enabled":false}' https://www.example.com/api/content/v1/notifications/preferences
```

Die Eingabe hat keine Benutzer-ID: eine Anfrage ändert nur das eigene Konto. Der Schlüssel-Scope `read` genügt, wie beim
Markieren als gelesen. Probleme: 404 `unknown_type`; 422 `not_a_channel` (die Site sendet den Typ nicht dorthin); 409
`required_channel` (`system`); 500 `not_stored`.

## Der Live-Strom je Empfänger

Jede gespeicherte Benachrichtigung notiert das Ereignis `notification.created` (Felder `id`, `type`, `source`,
`reference`) für ihren Besitzer. Die Art ist für einen **Empfänger** deklariert: nur der Benutzer, für den die
Benachrichtigung ist, erhält sie, nie ein anderer Benutzer (auch kein Administrator), nie ein Webhook-Endpunkt; der
Empfänger ist kein Feld des Ereignisses. Ein Client folgt seiner eigenen Glocke live über den Strom der
GraphQL-Subscriptions, als SSE unter `/api/graphql/subscribe` (oder WebSocket über Velocity), und holt die Zeile mit
`notificationsGet`:

```bash
curl -N -H 'Authorization: Bearer expk_...' -H 'Accept: text/event-stream' -H 'Content-Type: application/json' \
     -d '{"query":"subscription { contentEvents(events: [notification_created]) { id event time data { name value } } }"}' \
     https://www.example.com/api/graphql/subscribe
```

Ein Client ohne Strom fragt `events.feed` ab (`GET /api/content/v1/events/feed?after=<Position>&events=notification.created`),
mit derselben Regel. Beides braucht `usernotification/use`, den eingeschalteten Bereich notifications und das
Ereignisjournal. Hinter PHP-FPM muss der Webserver den Strom ungepuffert durchreichen (Apache `flushpackets=on` für den
FastCGI-Proxy, nginx `X-Accel-Buffering: no`); Velocity streamt ohne Einstellungen.

Tests: `tests/tests/kernel/classes/api/expApiNotificationOperationsTest.php` (ohne Datenbank).
