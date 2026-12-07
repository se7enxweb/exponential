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
| `notifications.preferences` | `GET /api/content/v1/notifications/preferences` | `notificationsPreferences` | per type, the channels the site sends it to and whether each is on for the requester |
| `notifications.preferences.set` | `PUT /api/content/v1/notifications/preferences` `{"type":"search.saved_matched","channel":"email","enabled":false}` | `notificationsPreferencesSet` | switches one channel of one type on or off for the requester's own account |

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

## Channel preferences

The site decides where each type goes (`usernotification.ini [Subscriptions] Channels[<type>]`, else `Channels[*]`). A
user can switch off a channel of that list for their own account, never add one, and never switch off `system`: that
channel keeps the list, the bell and `notifications.list`, which the other channels refer to. The choice is kept as the
user preference `usernotification_channels_off` (`expUserNotificationPreferences`), one JSON map per user; the kernel
applies it when it sends (`expUserNotificationService::notifyUsers()`: recipients with the same channels share one
message). A site that sends to `system` only reads no preference at all.

```bash
curl -s -H "Authorization: Bearer $KEY" https://www.example.com/api/content/v1/notifications/preferences
# {"items":[{"type":"search.saved_matched","label":"New hits for a saved search","channels":[
#   {"channel":"system","enabled":true,"required":true,"available":true},
#   {"channel":"email","enabled":true,"required":false,"available":true}]}]}
curl -s -X PUT -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"type":"search.saved_matched","channel":"email","enabled":false}' https://www.example.com/api/content/v1/notifications/preferences
```

The same switches are a page of the administration: My account > My notification channels
(`usernotification/preferences`, in admin4 and the old admin design, also linked from the notification list and the
Users tab's mega menu). It shows each kind with its channels; the list channel is drawn as always on, a channel the
site has not set up is marked as such. Saving stores what changed through `expUserNotificationPreferences::set()`, the
same code as the API, needs `usernotification/use` and the form token, and an anonymous visitor gets no page.

There is no user id in the input: a request changes only the requester's own account. The key scope `read` is enough,
as for marking read. Problems: 404 `unknown_type`; 422 `not_a_channel` (the site does not send the type there); 409
`required_channel` (`system`); 500 `not_stored`.

## The live stream per recipient

Every stored notification notes the event `notification.created` (fields `id`, `type`, `source`, `reference`) for its
owner. The kind is declared for one **recipient**: only the user the notification is for hears it, never another
user (an administrator neither), never a webhook end point; the recipient is not a field of the event. A client
follows its own bell live over the GraphQL subscription stream, as SSE at `/api/graphql/subscribe` (or a WebSocket
through Velocity), and fetches the row with `notificationsGet`:

```bash
curl -N -H 'Authorization: Bearer expk_...' -H 'Accept: text/event-stream' -H 'Content-Type: application/json' \
     -d '{"query":"subscription { contentEvents(events: [notification_created]) { id event time data { name value } } }"}' \
     https://www.example.com/api/graphql/subscribe
# event: next
# data: {"data":{"contentEvents":{"event":"notification_created","data":[{"name":"id","value":"14"},
#        {"name":"type","value":"sandbox.test"},{"name":"source","value":"test"},{"name":"reference","value":"stream-1"}]}}}
```

A client without a stream polls `events.feed` (`GET /api/content/v1/events/feed?after=<position>&events=notification.created`)
with the same rule. Both need `usernotification/use`, the set notifications switched on and the event journal
(subscriptions, webhooks or the set events). Behind PHP-FPM, the web server must pass the stream through unbuffered
(Apache `flushpackets=on` for the FastCGI proxy, nginx `X-Accel-Buffering: no`); Velocity streams without settings.

Tests: `tests/tests/kernel/classes/api/expApiNotificationOperationsTest.php` (no database).
