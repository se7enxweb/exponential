## 2026-12-15: The administration texts of Setup > Telemetry, the RSS export, the content history and the notifications are translated

### Updated

- Updated: 7,005 administration translations that were missing are added: the 30 texts of Setup > Telemetry and of
  the RSS export's object name title in 120 catalogues, and the 105 texts of the language compare of the content
  history and of the notification pages in 34 more. Every complete language had dropped to 99 %, so
  `expAdminTranslationsRegisteredTest` and `expI18nCoverageMapTest` failed on every PHPUnit, database, wire-engine and
  Windows job of `main`.
- Updated: Messages are keyed as the kernel keys them (context, source, comment); a message a catalogue already had
  as empty or unfinished is completed in place. Placeholders, tags, host names and code stay as in the source, and
  every changed catalogue passes xmllint. The texts of the less widely used languages are machine translations.
- Updated: The language and translation wave pages, [Languages](../../../eng-us/languages.md) and
  [Translation waves](../../../eng-us/translation-waves.md) and their German pages, are regenerated with
  `./console exp:i18n coverage` and `./console exp:i18n waves`.
