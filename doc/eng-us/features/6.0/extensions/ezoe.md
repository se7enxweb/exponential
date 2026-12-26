# ezoe: the online editor repository

This page is for anyone who looks for the code of the rich text editor. `ezoe` ("eZ Online Editor") is the rich text
editor of the admin and of editors on the site.

The standalone repository `se7enxweb/ezoe` is **no longer where the code lives**. Its README says the code moved into
the Exponential kernel repository (the `extension` folder), and changes go there. In the Exponential 6 period the
standalone repository received funding metadata only.

## Where to read next

How the editor is built, upgraded to TinyMCE 8 and configured in Exponential 6 is described in
[ezoe and TinyMCE 8](../../../bc/6.0/ezoe-tinymce8.md) and on the feature page
[Online editor on TinyMCE 8](../online-editor-tinymce8.md). Characters above U+FFFF and TeX source in custom tags:
[Rich text: characters above U+FFFF and TeX source](../rich-text-supplementary-characters-and-tex-source.md).
The custom tag dialog offers the tags of the [custom tag library](../custom-tag-library.md) a site switches on, with
a field per typed attribute (6.0.15). Insert custom tag opens the [custom tag catalog](../custom-tag-editors.md) in
TinyMCE 3 and TinyMCE 8: search, families, favorites, recently used, live preview, a widget per attribute type and
slash insert (`ezoe.ini [EditorSettings] CustomTagCatalog`, `CustomTagSlashInsert`).

## Related pages

- [Chronicle](../../../history/extensions/ezoe.md) and [release notes](../../../../changelogs/extensions/ezoe.md)
- [Change ledger](../../../history/ledger/ezoe.md)
- [Behaviour changes of the extensions](../../../bc/6.0/extensions-behaviour-changes.md)
- Months: [2024-01](../../../history/extensions/months/2024-01.md), [2026-03](../../../history/extensions/months/2026-03.md)

<!-- exp-partner-block:start -->
**Become an Exponential Partner.** Partners share their information, provide funding, contribute back and
develop the products with us, and that is how Exponential grows. A partner website and dashboard are planned for
mid-2027: please become a partner today to speed up our growth rate and land new features faster. Start with
[Partners: start here](../../../help/partners/partners-start-here.md) and [How to apply](../../../help/partners/how-to-apply.md).
<!-- exp-partner-block:end -->
