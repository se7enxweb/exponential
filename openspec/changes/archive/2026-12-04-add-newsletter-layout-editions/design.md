# Design

## Context

See proposal.md (Why) and the two specs (`newsletter/layout-editions`, `layouts/mail-layouts`). Code is carried by
three packages, in this tree their tracked copies: `extension/cjw_newsletter` (4.3.3, `extension.xml`),
`extension/explayouts` (constraint `~1.4.43`) and `extension/explayouts_ui_api`. State read on 30.11.2026:

- **How an edition becomes a mail.** `CjwNewsletterEdition::getOutputRaw()` starts
  `extension/cjw_newsletter/bin/php/createoutput.php` as a child process in the list's main siteaccess
  (`classes/runnable/commands/php_createoutput.php`). It fetches the edition version, calls
  `CjwNewsletterRendering::prepareTemplate()` (sets `newsletter_list`, `newsletter_language`, `newsletter_skin`,
  `newsletter_site_url`, `newsletter_root_url`, switches condition markers on) and fetches
  `design:newsletter/skin/<skin>/outputformat/html.tpl` and `text.tpl`. The skin template draws the **whole** mail
  from `$contentobject.data_map` and the `cjw_newsletter_article` children, and sets `$subject`. HTML gets absolute
  links (`generateAbsoluteLinks`), text either `CjwNewsletterPlainText::finish()` (skin `TextFormat=plain`) or the old
  conversion. The result is serialised back to the parent.
- **What a send stores.** `CjwNewsletterEditionSend::create()` calls `createOutputXml()` and stores the outputs in
  `cjwnl_edition_send.output_xml`; other languages go to `cjwnl_edition_send_output` (`renderLanguageOutputs()`).
  Archive and archive preview read `getParsedOutputXml()` — the stored output, never a new rendering.
- **Per subscriber.** At `itemBeforeSend` the rendering hooks pick the language, resolve condition markers
  (`CjwNewsletterConditions`, plain-text markers that survive HTML and text) and the interests marker
  `[[cjwnl:interests:<limit>:<settings>]]` (`CjwNewsletterInterestBlock`); placeholders (`CjwNewsletterPlaceholders`,
  HTML-escaped in the HTML part) and the statistics handler (link rewriting, open pixel) run on the final bodies.
  All of this works on the stored output, so it does not care which template produced it.
- **Styling.** The bundled 4.2 skins (`company`, `news`, `shop`) are "table layouts with inline styles, a text part
  of their own" (`cjw_newsletter.ini`, `[NewsletterSettings]`); `CjwNewsletterRichText::toHtml()` writes inline
  styles. Skin settings: `[Skin_<name>] Description, PreviewImage, TextFormat, AccentColor`. No CSS inliner exists in
  `vendor/` (checked: no `pelago/emogrifier`, no `tijsverkoyen/css-to-inline-styles`, no `symfony/css-selector`).
- **Editions and copies.** `cjwnl_edition` has one row per edition attribute version (keys
  `contentobject_attribute_id`, `contentobject_attribute_version`). `CjwNewsletterEditionBuilder::copyEdition()`
  copies a template edition under its list (recurring sends, "new articles"); pool picks become
  `cjw_newsletter_article` children with a row in `cjwnl_edition_article`.
- **Layouts.** A layout (`explayouts_layout`) has `identifier`, `name`, `layout_type`, `shared`, `status`
  (1 draft, 2 published; zones and blocks exist per status). It is not a content object and not versioned with one.
  `expLayoutsRenderer::prepareLayout( $layout, $status )` returns zones with prepared blocks
  (`definition_identifier`, `view_type`, `item_view_type`, `parameters`, `values` from the handler's `getValues()`).
  Web templates are picked by identifier only: `design:explayouts/block/<identifier>.tpl` (`zone.tpl`).
  Block parameters have **no language**.
- **Groups in the layout system.** `expLayoutsLayoutType` knows `GROUP_SITE` and `GROUP_ADMIN` (`[LayoutType_*]
  Group=`); `getGroup()` maps every value other than `admin` to `site`. The resolver skips admin layouts
  (`!isAdminType()`, `explayoutsresolver.php` lines 157, 195, 216). Admin blocks have `Group=admin` and are listed in
  `[AdminBlockSettings] AvailableBlocks[]`; the editor API (`expLayoutsUiApplicationApi::requestedGroup()`) accepts
  `site`, `admin`, `all`, and its block list skips `Group=admin` blocks for `site`.
- **Image block.** `expLayoutsImageBlockHandler` takes `image_url`, `alt`, `link` — an address, not a content image.

Architecture rules touched and how they are kept: new behaviour in packages, no `lib/`/`kernel/` edit; written for
upstream, so no decision IDs, siteaccess or customer names in code, docs or tests of the packages; tests
never touch a site database (kernel-free classes, SQLite in memory as in the segments change); INI keys live in the
packages' own settings.

## Goals / Non-Goals

**Goals:**
- A layout edition goes through the existing output command, send, archive and per-subscriber path; only the step
  that produces the edition's body differs.
- The mail rendering of a block is a template pair owned by whoever declares the block for mail.
- The layout packages learn only a group, not anything about newsletters.

**Non-Goals:**
- Rendering web block templates and converting their HTML afterwards.
- A CSS parser at send time.
- Per-language block text.

## Decisions

### D1 A third layout group `mail` in explayouts, newsletter code in cjw_newsletter, no bridge package
The layout packages get only what any mail use needs: the group `mail` (types, blocks, resolver, editor filter).
Everything newsletter-specific (the link to an edition, the mail templates of blocks, the newsletter blocks, the
skin frame, preview, check) lives in cjw_newsletter, which already depends on nothing of explayouts and checks at
runtime whether `expLayoutsRenderer` exists; without explayouts the "Compose with blocks" action is not shown.
Alternatives: `explayouts_standard` (rejected: it is an alternative handler set for web blocks, unrelated to
rendering targets); a bridge package `cjw_newsletter_layouts` (rejected: a fourth package to release and pin for a
feature that is meaningless without both sides, and the group change in explayouts is needed either way).

### D2 Group membership: `Group=mail` on types, `[MailBlockSettings]` for blocks
`expLayoutsLayoutType::getGroup()` returns `mail` for `[LayoutType_*] Group=mail` (constant `GROUP_MAIL`), the
resolver resolves only `site` layouts (replace the three `!isAdminType()` checks by `getGroup() === GROUP_SITE`), and
`getAvailableTypes( 'mail' )` lists mail types. Blocks offered for mail are listed in `explayouts.ini
[MailBlockSettings] AvailableBlocks[]`, the same pattern as `[AdminBlockSettings]`; a block that exists only for
mail carries `Group=mail` in its definition and is skipped by the site list (the site filter becomes "skip `admin`
and `mail`"). `requestedGroup()` accepts `mail`. Alternative: a per-definition key `Channels[]=web,mail` (rejected:
the existing pattern is a list per group, and one list is what an extension appends to without editing others).

### D3 Mail rendering registered per block in `[MailBlock_<identifier>]`, templates under the declaring extension
The extension that lists a block in `[MailBlockSettings]` also writes `[MailBlock_<identifier>]` in its
`explayouts.ini.append.php` with `HtmlTemplate=`, `TextTemplate=` (design URIs) and optionally `ViewTypes[]` (the
view types offered in mail; default: all of the block's). cjw_newsletter declares
`title, text, rich_text, image, button, spacer, divider, card, quote, list, single, column, two_columns` with
templates under `design/standard/templates/newsletter/layout/block/<identifier>.tpl` and
`.../layout/block_text/<identifier>.tpl`, and its own blocks `newsletter_articles`, `newsletter_interests`,
`newsletter_condition` (D6). A block in `[MailBlockSettings]` without both templates is not offered and, in an
existing layout, left out and reported (spec "Mail rendering removed later"). The name `view_type` stays the web
block's own view type; "mail" is not a view type, because a view type is chosen by the editor per block and the mail
rendering is not a choice. Alternative: `ViewTypes[]=mail` per block (rejected: it would put "mail" into the web
editor's view type select and let an editor pick a mail template for a web page).

### D4 The mail renderer: prepared layout in, table HTML with inline styles out
`CjwNewsletterLayoutRenderer` (cjw_newsletter, `classes/layout/`) takes `expLayoutsRenderer::prepareLayout( $layout,
2 )`, walks zones and blocks in order (children of container blocks through their `parent_id`), and fetches the
block's `HtmlTemplate`/`TextTemplate` with `block`, `skin` (the `skinSettings()` hash, extended by D5) and
`newsletter_language`. Zones of a mail layout type are rows; the only mail layout types shipped are `mail_1_column`
(zone `main`) and `mail_header_main_footer` (zones `header`, `main`, `footer`), both `Group=mail`. Columns exist only as
blocks (`two_columns` with `column` children), rendered as a table with fixed cell widths that collapse to stacked
cells through a media query in the skin frame's `<style>` (a progressive enhancement; without it the columns stay
side by side). The renderer is called from the output command (D8) inside the same template engine instance, so
`prepareTemplate()`'s variables and the condition markers are active.

### D5 Inline styles from skin settings, no CSS inliner
The mail templates write their styles inline, taking values from new optional skin keys `[Skin_<name>]
ContentWidth` (default 600), `FontFamily`, `TextColor`, `LinkColor`, `BackgroundColor` and the existing
`AccentColor`; `skinSettings()` returns them with defaults. This follows the bundled 4.2 skins and
`CjwNewsletterRichText`. Rejected: `pelago/emogrifier` or `tijsverkoyen/css-to-inline-styles` — a new dependency chain
(`symfony/css-selector`, `sabberworm/php-css-parser`) in the package for HTML we write ourselves; the only foreign
HTML is the free HTML block, which the check reports instead (D9).

### D6 Newsletter blocks
- `newsletter_articles`: the edition's `cjw_newsletter_article` children in priority order (as the bundled skins
  fetch them), each with title, intro (`short_description`) and link; view types `list` and `cards`. Pool picks are
  such children already (`CjwNewsletterEditionBuilder::addArticle()`), so pools need nothing more.
- `newsletter_interests`: writes `CjwNewsletterInterestBlock::marker( $limit, $heading, $accent )`; resolved per
  subscriber as today.
- `newsletter_condition`: a container (`IsContainer=1`) with the condition settings of the rich text tag
  (`CjwNewsletterConditions::fields()`/`operators()`), rendered as `open()` + children + `close()` markers in both
  parts.
All three have `Group=mail` and handlers in cjw_newsletter (`classes/layout/`), implementing
`expLayoutsBlockHandlerInterface`; they are listed only when explayouts is active (`explayouts.ini.append.php` of
cjw_newsletter is read only then).

### D7 Languages: block text is shared, content follows the send language
Layout block parameters have no language, and adding one to explayouts is out of scope. The output command already
runs once per language with `--language` and switches the language before rendering; blocks that show content
(`newsletter_articles`, `single`, `card`/`list` with collections) fetch it in that language with the list's fallback.
The check (D9) warns when a list has more than one language and the layout has blocks with own text (`title`, `text`,
`rich_text`, `button`, `quote`, `html`). Alternative: one layout per language (rejected for now: breaks "one edition,
many translations", which the 4.2 rendering is built on). Shared block text is enough for now, confirmed by the owner;
layouts per language would be a change of their own.

### D8 The output command chooses the body; the skin frames it
In `php_createoutput.php`, when the edition has a layout (D10) and `expLayoutsRenderer` exists: render the layout
with D4 into `$newsletter_layout_html` / `$newsletter_layout_text`, then fetch the skin's
`outputformat/layout_html.tpl` and `outputformat/layout_text.tpl`, which draw the frame and insert the variables
(and set `$subject` as `html.tpl` does). All following steps (absolute links, text finishing, image include, return
array) are unchanged. A skin "can frame a layout edition" when both templates exist
(`CjwNewsletterRenderingHooks::skinTemplateExists()` gets a layout variant); `allowedSkins()` is filtered for layout
editions, and `sendFormValidate` refuses another skin. The four bundled skins (`default`, `company`, `news`, `shop`)
get both templates. A layout edition renders the **published** layout state (status 2); a layout without a published
state makes `sendFormValidate` fail with a message, and the send form shows a note when the draft is newer
(compare `modified` of draft and published row).

### D9 The mail check is a kernel-free class over the rendered HTML
`CjwNewsletterLayoutCheck::check( $html, $text, array $blocks, array $listLanguages )` returns warnings, each with
block id and message: images without `alt`, images without `width` (address images, spec), blocks left out (D3),
free HTML with `<style>`, `class=`, or removed elements (`script`, `iframe`, `form`, `object`, `embed`, `video`,
`audio`, event attributes — removed by the `html` block's mail template through a DOM filter, then reported),
HTML size above `[LayoutEditionSettings] ClippingLimit` (default 102400 bytes, Gmail's limit), shared block text on
a multi-language list (D7). Warnings never block a send. Shown in the edition's mail preview and in the send form
(a `SendFormParts[]` template).

### D10 The link: table `cjwnl_edition_layout`, per edition object
`cjwnl_edition_layout( contentobject_id int PK, layout_id int NOT NULL, created int, creator_id int )` — per object,
not per attribute version, because the layout has its own draft/published states and is not versioned with the
content. Created by release 5.2.0 (files `update/database/<engine>/5.2/dbupdate-5.1.0-to-5.2.0.sql`, `share/db_schema.dba`,
the three `sql/*/schema.sql`). Release order set by the owner: `add-newsletter-graphql` 5.0.0, `add-newsletter-ai-assist`
5.1.0, this change 5.2.0; if the previous release is not out when this change lands, the table goes into that still
unreleased upgrade file instead. "Compose with blocks" creates a layout of type `mail_1_column`, identifier
`cjwnl_edition_<objectid>`, `shared=0`, name = edition name, and the row. Detach removes the row only while the
edition has no send (spec); removing the edition object removes the row and the layout (content removal hook
`CjwNewsletterExtensionPoints`/datatype `deleteStoredObjectAttribute`). `copyEdition()` copies the layout through
explayouts' exporter/importer API (`expLayoutsExporter`/`expLayoutsImporter`, already used to transfer layouts)
under a new identifier and publishes the copy.

### D11 Admin: views and policies
New module view `newsletter/layout` (actions `compose`, `detach`, `open`), function `editorial` plus `content/edit`
on the edition object; editing the layout itself needs `explayouts_ui_api/edit` as for any layout. The edition
window (`cjw_newsletter_edition_windows.tpl`, standard and admin4) shows "Compose with blocks" / "Edit layout" /
"Detach layout" and the layout state. The existing `newsletter/preview` gets the mail and text tabs and the check
for layout editions. The editor is opened with `group=mail` and returns to the edition (a `return` parameter the
editor API passes back as a link). Policies added: none new.

## Risks / Trade-offs

- [Mail programs differ more than any static check can tell] → bundled templates follow the tested patterns of the
  4.2 skins (tables, inline styles, fixed widths); the check is honest that it is static; real-client testing
  (Litmus, Email on Acid) is a manual step documented in `doc/layout-editions.md`, not part of the build.
- [Dark mode recolours mails] → the frame sets `color-scheme: light dark` and `supported-color-schemes` meta only
  when the skin sets `DarkMode=enabled`; otherwise `light`; images with transparent backgrounds are noted in the doc.
- [Three packages must release in order] → milestone 1 (explayouts, editor API) is useful and released alone;
  cjw_newsletter checks for `expLayoutsLayoutType::GROUP_MAIL` and hides the feature without it.
- [Shared block text on multilingual lists surprises editors] → check warning (D7); per-language layouts later.
- [Layout changes after sending] → outputs are stored at send creation (existing behaviour), the archive reads them.
- [A web layout rule pointing at a mail layout] → resolver skips it and the rule list marks it (spec).

## Migration Plan

Upgrade: package release with the schema upgrade; nothing changes for existing editions (no row in
`cjwnl_edition_layout`). Rollback: older package ignores the table; layout editions then render with the classic
`html.tpl` (title and description only) — documented in `doc/upgrade-4.3.md`.

## Open Questions

- Whether explayouts should later gain per-language block parameters; independent of this change.
