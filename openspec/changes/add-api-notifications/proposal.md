# Proposal

Set 8 of the headless program (notifications), on the user notifications of #400. Meant for upstream.

## Why

Front ends and apps had the bell only in admin4.

## What Changes

- The set `notifications` (`expApiNotificationOperations`): list, get, unreadCount, markRead (read or unread), markAllRead, dismiss, types; rows from `expUserNotificationFeed::row()`; policy usernotification/use, own notifications only, internal.

## Capabilities

### New Capabilities
- `api/notifications`

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
