## 2026-12-27: A page replayed from the view cache in Valkey keeps its own lifetime

### Fixed

- Fixed: With the content view cache in Valkey (`sevenx_valkey_cache`), a page whose template sets `cache_ttl` or calls
  `cache_until()` could stay in the HTTP cache for that cache's full lifetime (`MaxAge` plus `StaleWhileRevalidate`).
  It happened when the view was replayed from Valkey while the page was stored: the time that was left did not reach
  the page. It now does, as with the view cache files (`eZNodeviewfunctions::limitToCachedView()`).
