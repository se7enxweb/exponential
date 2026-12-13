## 2026-12-13: an RSS or Atom export can take the object name as the title of its entries

### Added

- Added: Object name as the title of RSS and Atom export entries. The title drop-down of an export source
  (Setup, RSS, edit export) offers "[Object name]" next to the class attributes; it is stored as
  `eZRSSExportItem::TITLE_OBJECT_NAME` (`-object-name-`, which no class attribute identifier can be). A class whose
  name pattern joins several attributes (for example `<name> <version> <subversion>`) has no single attribute that
  holds the whole name, so a feed mapped to one of them gave every entry the same title ("Exponential Basic" for
  every release). The name is the node's name in the exported language, trimmed (an empty last part of the name
  pattern leaves a trailing space); podcast feeds that fall back to the object name trim it too. Files:
  `kernel/classes/ezrssexportitem.php`, `kernel/classes/ezrssexport.php`, `kernel/rss/edit_functions.php`,
  `design/admin4/templates/rss/edit_export.tpl`, `design/admin/templates/rss/edit_export.tpl`,
  `design/standard/templates/rss/edit_export.tpl`. Tested in `eZRSSExportItemObjectNameTitleTest` (no database).

### Fixed

- Fixed: Atom exports are sent as `application/atom+xml` (RFC 4287 section 7) instead of `application/xml`, the
  media type feed readers and validators look for. File: `kernel/private/classes/views/rss/feed.php`; the web
  platform standards page no longer lists it as a gap. Tested in `eZRSSExportItemObjectNameTitleTest`.
