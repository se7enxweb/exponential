# Proposal

Set 8 (notifications), per-user channel preferences on the user notifications of #400. Meant for upstream.

## Why

The site decides where a notification type goes (`usernotification.ini [Subscriptions]`), for every user alike. A user
who wants the bell but no e-mail for a type had no way to say so, neither in the administration nor through the API.

## What Changes

- `expUserNotificationPreferences` (kernel): the channels a user switched off per type, kept as the user preference
  `usernotification_channels_off` (eZPreferences, one JSON map per user; no schema change). A user can only switch off a
  channel the site sends the type to, never add one, never switch off `system` (the stored notification the other
  channels refer to).
- `expUserNotificationService::notifyUsers()` applies them: recipients with the same channels share one message; with
  `system` as the only channel of a type nothing is read, so a default install behaves as before.
- Set notifications: `notifications.preferences` (per type: channel, enabled, required, available) and
  `notifications.preferences.set` (`type`, `channel`, `enabled`), the requester's own account only (no user id in the
  input), policy `usernotification/use`, key scope `read`, problems named (404 `unknown_type`, 422 `not_a_channel`, 409
  `required_channel`, 500 `not_stored`).

## Capabilities

### Modified Capabilities
- `api/notifications`

## Impact

Kernel: `kernel/classes/usernotification/expusernotificationpreferences.php` (new),
`expusernotificationservice.php`, `kernel/classes/api/sets/expapinotificationoperations.php`, `autoload/ezp_kernel.php`,
EN and DE documentation, tests. No schema change, no setting.
