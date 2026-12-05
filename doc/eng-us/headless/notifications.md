# Notifications

**What this is.** The feature set `notifications` ([Feature sets](feature-sets.md)) gives front ends and apps the
requester's own user notifications, the ones of the admin4 bell and `usernotification/list` (kernel user
notifications on Symfony Notifier).

| Operation | REST | GraphQL | What |
|---|---|---|---|
| `notifications.list` | `GET /api/content/v1/notifications/notifications?state=&type=&source=&from=&to=&limit=&offset=` | `notificationsList` | newest first: `id`, `type`, `label`, `source`, `reference`, `created`, `read`, `title`, `text`, `url`; with `total` and `unread` |
| `notifications.get` | `GET .../notifications/{id}` | `notificationsGet` | one notification |
| `notifications.unreadCount` | `GET /api/content/v1/notifications/unread-count` | `notificationsUnreadCount` | the bell's number |
| `notifications.markRead` | `POST .../notifications/{id}/read` (`{"read":false}` for unread) | `notificationsMarkRead` | read or unread again |
| `notifications.markAllRead` | `POST /api/content/v1/notifications/read-all` | `notificationsMarkAllRead` | every unread one, optionally of a `type` or `source`: `changed`, `unread` |
| `notifications.dismiss` | `DELETE .../notifications/{id}` | `notificationsDismiss` | removes one |
| `notifications.types` | `GET /api/content/v1/notifications/types` | `notificationsTypes` | the types of the installation and the channels each goes to here (usernotification.ini `[Subscriptions]`) |

```bash
curl -s -H "Authorization: Bearer $KEY" "https://www.example.com/api/content/v1/notifications/notifications?state=unread&limit=2"
# {"items":[{"id":3,"type":"workflow.stage_entered","label":"...","source":"expworkflow","reference":"...","created":"2026-12-05T05:20:00Z",
#            "read":false,"title":"...","text":"...","url":"/content/view/full/57"}],"total":3,"unread":3,"offset":0,"limit":2}
curl -s -X POST -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/notifications/read-all
# {"changed":3,"unread":0}
```

**Rows.** Built by `expUserNotificationFeed::row()`, as the bell and the list page build them: the type's own texts,
and no link (`url` empty) for content that is gone or that the requester may not read.

**Permissions.** The policy `usernotification/use`, signed-in users only, their own notifications only: another
user's notification answers 404 like an unknown one. Marking read and dismissing need only the key scope `read`, as
they change only the requester's own inbox.

**Off by default.** Switch it on per siteaccess:

```ini
[ApiOperationSettings]
EnabledSetList[]=notifications
```

Live delivery (a stream per recipient) and per-user channel preferences follow; today the channels are chosen per
siteaccess in usernotification.ini.

Tests: `tests/tests/kernel/classes/api/expApiNotificationOperationsTest.php` (no database).
