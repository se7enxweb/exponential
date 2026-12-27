## 2026-12-27: Custom tags show the day that was entered, and their options have German names

### Fixed

- Fixed: A date in a custom tag was shown one day early on sites west of UTC (`dateline`, `outdated_notice` and every
  other tag that prints a date in words), and `date_calendar` could show the month before. The day entered is now the
  day shown in every time zone. A template that reads `$customtag.value.<date>.timestamp` now gets the start of the day
  in the site's time zone instead of midnight UTC.
- Fixed: `elapsed_time` counts whole days on both sides of a change to or from summer time.
- Fixed: Wrong German names in the custom tag dialogs, among them "An" and "Betreff" of a memo, "Mitwirkende",
  "Verteilung", "Symbol", "Nummer" and "Quellenangabe".
- Fixed: In every language but English the dialog called a field of a library tag "Title", "Name" or "Author" where the
  tag gives it a name of its own, such as "Full form" of an abbreviation.

### Added

- Added: German names for 182 options of the custom tags' drop-down lists.
- Added: A translation of a custom tag's label can be for one place only, with a `<comment>` such as `memo_header/to`
  (`doc/eng-us/reference/custom-tag-definition.md`, section 9).
