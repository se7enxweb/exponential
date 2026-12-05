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

**Zeilen.** Gebaut von `expUserNotificationFeed::row()`, wie Glocke und Listenseite sie bauen: die Texte des Typs, kein
Link für Inhalte, die weg sind oder die der Anfragende nicht lesen darf.

**Rechte.** Die Policy `usernotification/use`, nur angemeldete Benutzer, nur die eigenen Benachrichtigungen: die eines
anderen ergibt 404 wie eine unbekannte. Als gelesen markieren und entfernen brauchen nur den Schlüssel-Scope `read`.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=notifications
```

Tests: `tests/tests/kernel/classes/api/expApiNotificationOperationsTest.php` (ohne Datenbank).
