# Tasks

**This change is larger and comes later than `add-newsletter-queue-delivery`, `add-newsletter-graphql` and
`add-newsletter-ai-assist`.** It is split into four milestones; each ends in a released, usable state:

- **M1** (groups 1–2): the mail group in `se7enxweb/explayouts` and `se7enxweb/explayouts-ui-api`. Released alone.
- **M2** (groups 3–5): a layout edition renders and sends with the core blocks inside the bundled skins.
- **M3** (groups 6–7): newsletter blocks, languages, template copies.
- **M4** (groups 8–9): admin (compose, detach, preview, check, send form) and the integration check.

All commands run from the root of a separate worktree, e.g. `../exponential-add-newsletter-layout-editions`.
Package code (`extension/cjw_newsletter`, `extension/explayouts`, `extension/explayouts_ui_api`) is written for
upstream: **no decision IDs, no siteaccess or customer names** in code, comments, docs or tests. New files
carry the copyright line of the package they belong to and its GPL line. New strings of cjw_newsletter use the
context `cjw_newsletter/layout`; no `.ts` file is edited. Abbreviations:

- **UNIT `<File>`** = `php vendor/bin/phpunit --no-coverage extension/cjw_newsletter/tests/<File>.php` (kernel-free)
- **SCHEMA** = `php vendor/bin/phpunit --no-coverage tests/tests/extension/cjw_newsletter/cjwNewsletterSchemaTest.php`
- **LAYOUTS `<File>`** = `php vendor/bin/phpunit --no-coverage extension/explayouts/tests/<File>.php` (stand-ins, as
  `explayoutsresolvertest.php`)
- **UIAPI** = `vendor/bin/phpunit --no-coverage --fail-on-risky --fail-on-warning --bootstrap extension/explayouts_ui_api/tests/bootstrap.php extension/explayouts_ui_api/tests/`
- **TPL `<dir>`** = `php bin/php/exptemplatecheck.php --level=compile <dir>`
- **LINT** = `git diff --name-only --diff-filter=AM main -- '*.php' | xargs -n1 php -l` (every new or changed PHP file)

## 1. M1 — Mail group in explayouts (D2)

- [x] 1.1 Prepare the worktree: real `vendor/` (`composer install`, no symlink to another checkout), `php bin/php/ezpgenerateautoloads.php -e`, `rm -f var/cache/ini/*.php`; record the baseline of UNIT (all files), LAYOUTS (all files) and UIAPI. Check: the three baselines are written into the task log; `git status --short` shows nothing under `vendor/`.
- [x] 1.2 `expLayoutsLayoutType`: `GROUP_MAIL`, `getGroup()` returns `mail` for `Group=mail`, `getAvailableTypes( 'mail' )`, `isMailType()`. Test `explayoutsLayoutTypeGroupTest` (new, stand-ins): a `mail` type is in the mail list only; an unknown group value stays `site`; the default list is unchanged. Check: LAYOUTS `explayoutsLayoutTypeGroupTest` green.
- [x] 1.3 Resolver resolves only `site` layouts (the three `!isAdminType()` places and the admin branch keep their meaning). Extend `explayoutsresolvertest.php`: Scenario: Rule pointing at a mail layout (path rendered as if no rule matched). Check: LAYOUTS `explayoutsresolvertest` green, existing cases unchanged.
- [x] 1.4 `expLayoutsBlockHandlerFactory::getMailBlocks()` reads `[MailBlockSettings] AvailableBlocks[]` and returns only blocks with `[MailBlock_<id>] HtmlTemplate` and `TextTemplate`; `mailViewTypes( $id )` returns `[MailBlock_<id>] ViewTypes[]` or the block's view types. Test `explayoutsMailBlocksTest`: Scenario: Block listed for mail, a listed block without templates is not returned, Scenario: View types for mail, Scenario: Extension adds a mail block (a second INI fragment appends). Check: LAYOUTS `explayoutsMailBlocksTest` green.
- [x] 1.5 Document the group in `extension/explayouts/README.md` (section "Mail layouts": `Group=mail`, `[MailBlockSettings]`, `[MailBlock_<id>]`, never resolved) and the commented example keys in `settings/explayouts.ini.append.php` (no active entries). Check: `grep -c 'MailBlockSettings' extension/explayouts/README.md` ≥ 1; LINT green.

## 2. M1 — Mail group in the editor API (D2, D3)

- [x] 2.1 `expLayoutsUiApplicationApi::requestedGroup()` accepts `mail`; layout list, type list and `layoutInGroup()` follow the group; the block list for `mail` comes from `getMailBlocks()` with `mailViewTypes()`, for `site` it skips `Group=admin` and `Group=mail`. Tests in `extension/explayouts_ui_api/tests/` (new `MailGroupTest`): Scenario: Site list unchanged, Scenario: Mail list, Scenario: Mail-only block in a site layout, Scenario: Carousel not offered (carousel not in `[MailBlockSettings]`), the rule list marks a rule whose layout is a mail layout as not applicable (Scenario: Rule pointing at a mail layout). Check: UIAPI green.
- [x] 2.2 The editor app keeps `group=mail` in its links and shows a "Back" link from a `return` parameter that is a relative address of this installation (anything else is ignored). Test in `MailGroupTest`: a `return` with a scheme or `//` is dropped. Check: UIAPI green; `node --test` in `extension/explayouts_ui_api` green if the app code changed.
- [x] 2.3 CHANGELOG entries in `extension/explayouts/CHANGELOG.md` and `extension/explayouts_ui_api/CHANGELOG.md`; README of explayouts_ui_api names the `group=mail` parameter. Check: `grep -c 'mail' extension/explayouts_ui_api/README.md` ≥ 1.

## 3. M2 — Link table and renderer (D4, D10)

- [x] 3.1 Add `cjwnl_edition_layout` (D10) to `share/db_schema.dba`, the three `sql/*/schema.sql` and the upgrade file `update/database/<engine>/5.2/dbupdate-5.1.0-to-5.2.0.sql` (or the still unreleased 5.1/5.0 file, D10); extend `cjwNewsletterSchemaTest` with the table. Check: SCHEMA green.
- [x] 3.2 `classes/layout/cjwnewslettereditionlayout.php` (persistent object; `fetchByEdition( $objectId )`, `create( $objectId, $layoutId, $userId )`), autoloads regenerated. Check: `php -l`; `php -r 'require "autoload.php"; var_dump(class_exists("CjwNewsletterEditionLayout"));'` prints `bool(true)`.
- [x] 3.3 `classes/layout/cjwnewsletterlayoutrenderer.php`: walks a prepared layout (array in, the result of `prepareLayout()`), container children by `parent_id`, calls a template callback per block with `HtmlTemplate`/`TextTemplate`, leaves out blocks without mail templates and returns `html`, `text`, `left_out` (block ids). Kernel-free test `cjwNewsletterLayoutRendererTest` with an array layout and a recording callback: order of zones and blocks, children inside their container, Scenario: Mail rendering removed later (block in `left_out`, nothing rendered). Check: UNIT `cjwNewsletterLayoutRendererTest` green.
- [x] 3.4 Document the table in `doc/schema-4.2.md` (or the 4.3 schema doc made by the segments change) and the upgrade in `doc/upgrade-4.3.md`, including the rollback note of the design's Migration Plan. Check: `grep -c cjwnl_edition_layout <schema doc>` ≥ 1.

## 4. M2 — Mail and text templates of the core blocks (D3, D5)

- [x] 4.1 Skin settings: `skinSettings()` returns `content_width` (default 600), `font_family`, `text_color`, `link_color`, `background_color`, validated like `AccentColor`; keys documented in `settings/cjw_newsletter.ini` under each bundled `[Skin_*]`. Test `cjwNewsletterSkinSettingsTest` (kernel-free INI stand-in): defaults, invalid colour falls back. Check: UNIT green.
- [x] 4.2 `[MailBlockSettings]` and `[MailBlock_<id>]` for `title, text, rich_text, image, button, spacer, divider, card, quote, list, single, column, two_columns` in `extension/cjw_newsletter/settings/explayouts.ini.append.php` together with the mail layout types `[LayoutType_mail_1_column]` (zone `main`) and `[LayoutType_mail_header_main_footer]` (zones `header`, `main`, `footer`), both `Group=mail`, and their templates `design/standard/templates/newsletter/layout/block/<id>.tpl` and `.../layout/block_text/<id>.tpl`: tables, inline styles from `$skin`, images with `width` and `alt` (content images through an alias no wider than `content_width`; address images with `width=content_width` and `height:auto`), absolute links. Check: TPL `extension/cjw_newsletter/design/standard` green; LINT green.
- [x] 4.3 The `html` block's mail template filters its HTML through `CjwNewsletterLayoutHtmlFilter::clean()` (DOM: removes `script`, `iframe`, `form`, `object`, `embed`, `video`, `audio`, `on*` attributes, `javascript:` links; reports what it removed). Test `cjwNewsletterLayoutHtmlFilterTest`: Scenario: Free HTML block with a script, a harmless snippet passes unchanged, UTF-8 text survives. Check: UNIT green.
- [x] 4.4 Static mail-safety test `cjwNewsletterLayoutTemplatesTest`: every template under `newsletter/layout/block/` contains no `<script`, `<style`, `class=`, `<link`, `<div` with `display:flex|grid`; every listed block has both templates. Scenario: Two columns (the `two_columns` template uses `<table>` with inline `width`). Check: UNIT green.
- [x] 4.5 Text templates: Scenario: Button in the text part, Scenario: Divider in the text part, rendered through the kernel in a live test `tests/tests/extension/cjw_newsletter/cjwNewsletterLayoutTextLiveTest.php` (skips without the extensions active, as the other live tests). Check: LIVE skipped or green, no error.
- [x] 4.6 `doc/layout-editions.md` (new): what a layout edition is, the blocks offered for mail and why the others are not, the skin keys, how an extension adds a mail block (`[MailBlock_<id>]`), the limits (static check, dark mode, real-client testing as a manual step). Linked from `doc/rendering.md` and the README "Usage". Check: `grep -c 'MailBlock_' extension/cjw_newsletter/doc/layout-editions.md` ≥ 1.

## 5. M2 — Output command, skin frames, send (D8)

- [x] 5.1 Skin frames `outputformat/layout_html.tpl` and `layout_text.tpl` for `default`, `company`, `news`, `shop` (header, footer, unsubscribe and settings links as in their `html.tpl`/`text.tpl`, `$subject` set the same way, `color-scheme` meta per `DarkMode`, media query for stacked columns). Check: TPL `extension/cjw_newsletter/design/standard` green.
- [x] 5.2 `php_createoutput.php`: when the edition has a row in `cjwnl_edition_layout` and `expLayoutsRenderer` exists, render the published layout with the renderer and fetch the `layout_*` templates; otherwise unchanged. `CjwNewsletterRendering::layoutSkinExists( $skin )`, `allowedSkins()` filtered for layout editions. Kernel-free test of the decision (`cjwNewsletterLayoutOutputChoiceTest`): Scenario: Classic edition unchanged (no row → classic templates), row without explayouts → classic, row → layout templates. Check: UNIT green.
- [x] 5.3 `CjwNewsletterRenderingHooks::sendFormValidate`: refuse a skin without layout frame (Scenario: Skin without a layout frame) and a layout without published state (Scenario: Layout never published); `sendFormStored` unchanged. Test `cjwNewsletterLayoutSendValidationTest` (kernel-free, stand-ins for the lookups). Check: UNIT green.
- [x] 5.4 Live test `cjwNewsletterLayoutOutputLiveTest`: a layout edition renders through the output command; Scenario: Skin frame, Scenario: Placeholder in a text block, Scenario: Tracked link in a button (statistics handler on the stored output), Scenario: Changed after sending (stored output unchanged after a layout change). Check: LIVE skipped or green, no error.
- [x] 5.5 `doc/rendering.md`: the output command's two paths and the `layout_*` skin templates a custom skin needs. Check: `grep -c layout_html extension/cjw_newsletter/doc/rendering.md` ≥ 1.

## 6. M3 — Newsletter blocks (D6)

- [x] 6.1 Handlers `CjwNewsletterArticlesBlockHandler`, `CjwNewsletterInterestsBlockHandler`, `CjwNewsletterConditionBlockHandler` in `classes/layout/`, definitions with `Group=mail` in `settings/explayouts.ini.append.php`, listed in `[MailBlockSettings]`, templates in both directories. Tests `cjwNewsletterLayoutBlocksTest` (kernel-free): the condition block writes `open()`/`close()` markers around its children in HTML and text (Scenario: Conditional container), the interests block writes the marker with limit, heading and accent, the articles block orders by priority. Check: UNIT green.
- [x] 6.2 Live test: Scenario: Articles from a pool (two pool picks shown in the articles block), Scenario: Not in web layouts (site block list without the three). Check: LIVE skipped or green; UIAPI green.
- [x] 6.3 `doc/layout-editions.md`: the three newsletter blocks. Check: `grep -c newsletter_condition extension/cjw_newsletter/doc/layout-editions.md` ≥ 1.

## 7. M3 — Languages and template copies (D7, D10)

- [x] 7.1 Content blocks fetch in the render language with the list's fallback; live test Scenario: Two languages (German and English subscribers get their articles, same arrangement). Check: LIVE skipped or green.
- [x] 7.2 `CjwNewsletterEditionBuilder::copyEdition()` copies the layout (exporter → importer, new identifier `cjwnl_edition_<new id>`, published) and writes the row. Live test: Scenario: Recurring send from a template, Scenario: Editing the copy. Check: LIVE skipped or green.
- [x] 7.3 Removing an edition object removes its row and layout (`deleteStoredObjectAttribute` of the edition datatype, last version only). Live test: removal leaves no `explayouts_layout` row with the edition's identifier. Check: LIVE skipped or green.
- [x] 7.4 `doc/layout-editions.md` and `doc/editorial.md`: languages (shared block text) and copies. Check: `grep -ci 'language' extension/cjw_newsletter/doc/layout-editions.md` ≥ 1.

## 8. M4 — Admin, preview, check (D9, D11)

- [x] 8.1 `CjwNewsletterLayoutCheck::check()` (kernel-free): Scenario: Large mail (limit from `[LayoutEditionSettings] ClippingLimit`, default 102400), Scenario: Missing alternative text, image without width (Scenario: Image given by address), left-out blocks, removed elements of the HTML filter, shared block text on a multi-language list. Test `cjwNewsletterLayoutCheckTest`. Check: UNIT green.
- [x] 8.2 Module view `newsletter/layout` (`compose`, `detach`, `open`; function `editorial` and `content/edit` on the edition; detach refused with a send), registered in `modules/newsletter/module.php`. Live tests: Scenario: Start composing, Scenario: Only one layout, Scenario: No right to edit, Scenario: Detach before sending, Scenario: Detach after a send. Check: LIVE skipped or green; `php -l` on the view.
- [x] 8.3 Edition window (standard and admin4) shows the layout state and the actions; `newsletter/preview` gets mail, text and check tabs for layout editions; the test mail sends the mail rendering; `SendFormParts[]` template shows the check and the draft note (Scenario: Draft newer than published, Scenario: Warnings do not block). Live tests: Scenario: Mail preview, Scenario: Test mail. Check: TPL on both design directories green; LIVE skipped or green; `cjwNewsletterAdmin4Test` still green.
- [x] 8.4 `doc/layout-editions.md` (editor's part: compose, edit, preview, check, detach) and `doc/admin4.md`. Check: `grep -c 'Compose with blocks' extension/cjw_newsletter/doc/layout-editions.md` ≥ 1.

## 9. Integration

- [x] 9.1 Full runs: UNIT (all files), SCHEMA, LAYOUTS (all files), UIAPI, TPL on all touched design directories, LINT, `openspec validate add-newsletter-layout-editions --strict`; compare with the baseline of 1.1 (no new failure). Check: all green or equal to the baseline; results in verify.md.
- [x] 9.2 Package READMEs/CHANGELOGs complete (cjw_newsletter: new version and upgrade note; explayouts and explayouts_ui_api: the mail group). Check: `grep -c 'layout edition' extension/cjw_newsletter/CHANGELOG` ≥ 1.

## Workflow follow-up

- Pull requests in the order explayouts → explayouts-ui-api → cjw_newsletter, each from your fork of the package;
  sent as each milestone is done, without waiting for a separate approval of M1.
- Raise the `composer.json` constraints of this repository once the releases exist.
- Archive the change after the cjw_newsletter release is required by `composer.json`.
