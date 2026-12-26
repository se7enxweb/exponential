## 2026-12-26: the custom tag catalog in the editors

### Added

- Added: the custom tag catalog of the Online Editor, the same in TinyMCE 3, TinyMCE 8 and exp_oe_tiptap: Insert custom
  tag opens a searchable catalog of the tags the field offers (families, favorites, recently used, a live preview
  rendered with the site's templates in a sandboxed frame), and the chosen tag's form has a widget for each attribute
  type (text, textarea, number, url, color token, node and image with a picker and preview, select with translated
  option labels, boolean, date, html). Editing a tag reopens its form with the stored values; nesting follows
  `Contains=` and `AllowedChildren[]`. See [The custom tag catalog in the editors](../../../eng-us/features/6.0/custom-tag-editors.md).
- Added: slash insert: `/` at the start of an empty paragraph opens the catalog.
- Added: `ezoe.ini [EditorSettings] CustomTagCatalog` and `CustomTagSlashInsert` (both `enabled`).
- Added: the ezjscore functions `expcustomtag::catalog`, `::preview`, `::node` and `::nodes` (signed-in users who may
  edit content), the classes `expCustomTagEditorCatalog` and `expCustomTagServerFunctions`, the TinyMCE 3 plugin
  `exp_customtag_catalog` and the script `javascript/customtags/exp-customtag-catalog.js` (`window.ExpCustomTagCatalog`).
- Added: the optional tag keys `AttributeHelp[]` and `AttributeOptionLabels[]` for the forms.

### Updated

- Updated: the TinyMCE 8 custom tag plugin escapes the tag name in the markup it inserts.
