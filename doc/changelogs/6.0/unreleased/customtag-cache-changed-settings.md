## 2026-12-26: Settings changed in memory never reach the custom tag cache

### Fixed

- Fixed: A request or test that changed `content.ini` in memory (`eZINI::setVariable()`) wrote its custom tags into the
  compiled cache `var/cache/customtags/`, and other processes then found only those tags. Changed settings are now
  compiled for the process that changed them and never read from or written to the shared cache.
