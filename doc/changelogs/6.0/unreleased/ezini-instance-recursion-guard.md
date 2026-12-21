## 2026-12-20: eZINI::instance() no longer builds site.ini over and over when building it asks for site.ini again

### Fixed

- Fixed: when the INI cache could not be written, building site.ini made eZDebug and eZDir::directoryPermission() ask
  eZINI::instance() for site.ini again before the first instance existed, so the file was built again and again until
  memory ran out (255 nested builds). A call re-entered for a file still being built now gets a copy of its own,
  without the text codec and the INI cache, and the shared instance is built once. Sites no longer need a patched
  copy of `lib/ezutils/classes/ezini.php` for it. Test: `tests/tests/lib/ezutils/eZINIInstanceReentryTest.php`.
