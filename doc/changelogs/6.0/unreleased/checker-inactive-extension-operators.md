## 2026-12-22: exp:template:check reports an operator of an inactive extension as a note

### Updated

- Updated: `exp:template:check` no longer counts a `.stpl` as failed when it uses a template operator that only an extension which is not active here registers. It reports the new rule `STPL-INACTIVE-EXTENSION-OPERATOR` (NOTE) naming the extension, for example `ng_render_field` of `sevenx_themes_media` in the `smarty_media` design on installations that have the theme on disk without activating it; a directory check of such an installation reported some 310 errors that no site renders. `expTemplateBridge::inactiveExtensionOperator()` finds the extension from its `autoloads/eztemplateautoload.php` (read as text). An operator that no extension has stays `STPL-SYNTAX-001`. Test: `expSmartyInactiveExtensionOperatorTest`; the rule is in the reference of the check rules (English and German) and in `expTemplateCommandContractTest`.
