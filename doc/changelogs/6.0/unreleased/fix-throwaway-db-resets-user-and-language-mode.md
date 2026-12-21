## 2026-12-16: A throwaway test database starts without a signed-in user and with the default language mode

### Updated

- Updated: `ezpThrowawayDatabase` resets the kernel's per-request caches when a test class switches to a fresh
  database. It now also resets the current user (`eZUserGlobalInstance_`), so a class starts as the anonymous user
  instead of a user id from the previous database (about 1000 "the person does not exist" errors in one package's
  database group), and the "all languages visible" cronjob mode (`eZContentLanguageCronjobMode`). Test toolkit only.
