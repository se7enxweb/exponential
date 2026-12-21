## 2026-12-16: Extension marks show in every class preview of the administration, and extensions can add badges to the version list

### Added

- Added: `content.ini [HistorySettings] VersionRowTemplates[]` (empty by default): `content/history.tpl` of admin4
  includes each listed template inside a row's badge list, with `$row`, `$object` and `$versions` (the version numbers
  shown on the page, collected once), so an extension can look the whole page up with one query and add
  `<li class="a4-badge ...">` items. expai uses it for the review state of machine translated drafts. Without an
  entry the list renders as before. Only admin4 has it. Test: `AdminHistoryRowTemplatesTest`.

### Fixed

- Fixed: The marks of `content.ini [AdminPreviewSettings] AttributeTemplates[]` (shown by an extension beside a stored
  field) were included only by the default `node/view/admin_preview.tpl`. All 22 class overrides of
  `override/templates/admin_preview/` in admin4 and admin include the list after each field they show, through one
  part, `parts/admin_preview_marks.tpl`. Test: `AdminPreviewAttributeTemplatesTest` (AP-04).
