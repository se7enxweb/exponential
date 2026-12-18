## 2026-12-18: symfony/notifier is optional, so the kernel installs again next to Symfony 3.4

### Updated

- Updated: `symfony/notifier` moved from `require` to `suggest` (and `require-dev`, for the kernel's own tests). It cannot
  be installed next to Symfony 3.4, so since it became required Exponential Platform Legacy 2.5 could only install the
  6.0.14 release, and not at all on PHP 8.0. Without the package, user notifications deliver nothing:
  `expUserNotificationChannelRegistry::notifierInstalled()` is checked before any channel or message class is loaded,
  every channel reports itself unavailable with the reason `notifier missing`, `expUserNotificationService::notify()`
  reports every recipient as skipped (`notifier_missing`) and stores nothing, and the `usernotification` cron part
  skips with a message. Stored notices, the admin bell and the notification list keep working. Install the package
  with `composer require symfony/notifier` to deliver notifications.
