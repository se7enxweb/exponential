# add-newsletter-layout-editions Implementation Plan

> Implement this plan task by task, in order. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Editors compose a newsletter edition from layout blocks, and it is sent as mail-safe HTML plus a text part inside the list's skin, with personalisation, tracking and languages unchanged.

**Architecture:** explayouts gets a third layout group `mail` (types, blocks, resolver, editor filter). cjw_newsletter links an edition to a mail layout (`cjwnl_edition_layout`), renders the published layout with per-block mail/text templates inside the output command, and lets the skin's `layout_html.tpl`/`layout_text.tpl` frame it; everything after the output command (stored output, per-subscriber markers, tracking) is unchanged.

**Tech Stack:** PHP 8.1–8.5, Exponential 6 legacy kernel (eZTemplate, eZINI, eZPersistentObject), PHPUnit 13, packages `se7enxweb/cjw_newsletter`, `se7enxweb/explayouts`, `se7enxweb/explayouts-ui-api`.

**Spec:** `specs/` and `design.md` in this change directory; they win over this plan.

## Global Constraints

- Package code is for upstream: no decision IDs, no siteaccess or customer names in code, comments, docs or tests; comments short and self-contained.
- No edit in `lib/` or `kernel/`.
- Tests never write to a site database; kernel-free tests use stand-ins; live tests skip when the extensions are not active.
- cjw_newsletter keeps working without explayouts: every use of explayouts is behind `class_exists( 'expLayoutsRenderer' )` and `defined( 'expLayoutsLayoutType::GROUP_MAIL' )`.
- Mail HTML from bundled templates: no `<script>`, `<style>` (except the frame's media query), `class=`, `<link>`, flex/grid; images carry `width` and `alt`; links absolute.
- Clipping limit default `102400` bytes (`[LayoutEditionSettings] ClippingLimit`); content width default `600`.
- A send renders layout status `2` (published) only.
- After every INI change: `rm -f var/cache/ini/*.php` and `php bin/php/ezcache.php --clear-all`.
- Abbreviations UNIT, SCHEMA, LAYOUTS, UIAPI, TPL, LINT, LIVE as defined in tasks.md.

## Review Focus

- A `return` parameter pointing off-site (`https://evil`, `//evil`, `javascript:`) must not become a link — test in 2.2.
- A layout block whose definition no longer exists (extension removed) must be left out, not fatal — test in 3.3 (`testUnknownDefinitionIsLeftOut`).
- Placeholder values with `<`/`&` inside a block must stay escaped in HTML — covered by the existing placeholder path, asserted in 5.4 (`first_name` = `Ana & <b>`).
- A nested conditional container (condition inside condition) must produce balanced markers — test in 6.1 (`testNestedConditionsBalance`).
- Copying a template edition whose layout has only a draft must not produce a copy without a published state — test in 7.2 (copy is published).

---

## Task 1.1: Prepare the worktree and baseline

**Files:** none (worktree only)

- [ ] **Step 1:** `composer install` (a real `vendor/`, no symlink to another checkout); `php bin/php/ezpgenerateautoloads.php -e`; `rm -f var/cache/ini/*.php`
- [ ] **Step 2:** Run UNIT on `extension/cjw_newsletter/tests/`, LAYOUTS on `extension/explayouts/tests/`, UIAPI; write counts (tests/failures/errors/skipped) into the task log
- [ ] **Step 3:** `git status --short | grep '^?? vendor' ` prints nothing

## Task 1.2: Layout type group `mail`

**Files:** Modify `extension/explayouts/classes/explayoutslayouttype.php`; Test `extension/explayouts/tests/explayoutsLayoutTypeGroupTest.php`

**Interfaces:** Produces `expLayoutsLayoutType::GROUP_MAIL = 'mail'`, `getGroup( string $identifier ): string` (`site|admin|mail`), `isMailType( string $identifier ): bool`, `getAvailableTypes( 'mail' )`.

- [ ] **Step 1:** Test with INI stand-in holding `LayoutType_m1` (`Group=mail`), `LayoutType_a` (`Group=admin`), `LayoutType_s` (none), `LayoutType_x` (`Group=foo`): `testMailTypeListedOnlyInMailGroup` (identifiers of `getAvailableTypes('mail')` == `['m1']`, not in `getAvailableTypes()`), `testUnknownGroupIsSite` (`getGroup('x') === 'site'`), `testDefaultListUnchanged` (`['s','x']`)
- [ ] **Step 2:** LAYOUTS `explayoutsLayoutTypeGroupTest` → FAIL (`GROUP_MAIL` undefined)
- [ ] **Step 3:** Implement; `getGroup()` maps `admin`→admin, `mail`→mail, else site
- [ ] **Step 4:** LAYOUTS `explayoutsLayoutTypeGroupTest` → PASS
- [ ] **Step 5:** Commit

## Task 1.3: Resolver resolves site layouts only

**Files:** Modify `extension/explayouts/classes/explayoutsresolver.php` (the checks near lines 157, 195, 216); Test `extension/explayouts/tests/explayoutsresolvertest.php`

- [ ] **Step 1:** Add `testRuleToMailLayoutDoesNotMatch`: rule for `/news` → layout of type `m1` (mail) → `resolve('/news')` returns the fallback (`DefaultLayout`) / false as for no rule
- [ ] **Step 2:** LAYOUTS `explayoutsresolvertest` → new test FAILS
- [ ] **Step 3:** Replace `!isAdminType( … )` by `getGroup( … ) === expLayoutsLayoutType::GROUP_SITE` in the site branches; admin branch (lines ~760/778) unchanged
- [ ] **Step 4:** LAYOUTS `explayoutsresolvertest` → all PASS
- [ ] **Step 5:** Commit

## Task 1.4: Mail block list

**Files:** Modify `extension/explayouts/classes/explayoutsblockhandlerfactory.php`; Test `extension/explayouts/tests/explayoutsMailBlocksTest.php`

**Interfaces:** Produces `expLayoutsBlockHandlerFactory::getMailBlocks(): string[]`, `mailTemplates( string $id ): array|false` (`['html' => uri, 'text' => uri]`), `mailViewTypes( string $id ): string[]`.

- [ ] **Step 1:** Tests: `testListedBlockWithTemplatesIsOffered` (`text` with both templates in list), `testListedBlockWithoutTemplatesIsNot` (`image` without `TextTemplate` absent), `testMailViewTypes` (`list` with `[MailBlock_list] ViewTypes[]=list,grid` → `['list','grid']`; without → block's `ViewTypes`), `testSecondFragmentAppends` (second INI fragment adds `ext_block`)
- [ ] **Step 2:** LAYOUTS → FAIL
- [ ] **Step 3:** Implement reading `[MailBlockSettings] AvailableBlocks[]` (unique) and `[MailBlock_<id>]`
- [ ] **Step 4:** LAYOUTS `explayoutsMailBlocksTest` → PASS
- [ ] **Step 5:** Commit

## Task 1.5: Document the mail group

**Files:** Modify `extension/explayouts/README.md`, `extension/explayouts/settings/explayouts.ini.append.php` (commented example only)

- [ ] **Step 1:** Write section "Mail layouts" (Group=mail, `[MailBlockSettings]`, `[MailBlock_<id>] HtmlTemplate/TextTemplate/ViewTypes[]`, never resolved for a page)
- [ ] **Step 2:** LINT green; `grep -c MailBlockSettings extension/explayouts/README.md` ≥ 1
- [ ] **Step 3:** Commit

## Task 2.1: Editor API group `mail`

**Files:** Modify `extension/explayouts_ui_api/classes/explayoutsuiapplicationapi.php` (`requestedGroup()`, `layoutInGroup()`, `layoutTypes()`, block config ~line 295); Test `extension/explayouts_ui_api/tests/MailGroupTest.php`

**Consumes:** 1.2, 1.4.

- [ ] **Step 1:** Tests (own process each, as the suite does): `testSiteIsDefault` (no `group` → no mail layout in list), `testMailLayoutList` (`group=mail` → only mail layouts, types only mail), `testSiteBlockListSkipsMailAndAdmin` (no `Group=mail` / `Group=admin` block), `testMailBlockListFromMailBlocks` (`carousel` absent, `text` present, list view types `['list','grid']`), `testRuleToMailLayoutMarked` (rule list entry carries `applicable: false`)
- [ ] **Step 2:** UIAPI → FAIL
- [ ] **Step 3:** Implement; `requestedGroup()` accepts `site|admin|mail|all`
- [ ] **Step 4:** UIAPI → PASS
- [ ] **Step 5:** Commit

## Task 2.2: Back link from the editor

**Files:** Modify `extension/explayouts_ui_api/classes/explayoutsuiapplicationapi.php` (app config), app source under `extension/explayouts_ui_api/src/` if the link is drawn there; Test `MailGroupTest`

**Interfaces:** Produces `expLayoutsUiApplicationApi::returnUrl( string $value ): string` (`''` when rejected).

- [ ] **Step 1:** Tests `testReturnAcceptsRelativePath` (`/newsletter/edition/12` kept), `testReturnRejectsForeign` (each of `https://evil.example`, `//evil.example`, `javascript:alert(1)`, `/\evil` → `''`)
- [ ] **Step 2:** UIAPI → FAIL
- [ ] **Step 3:** Implement: accept only strings starting with a single `/` not followed by `/` or `\`, no control characters
- [ ] **Step 4:** UIAPI → PASS; `node --test` in `extension/explayouts_ui_api` if `src/` changed
- [ ] **Step 5:** Commit

## Task 2.3: Changelogs and README

**Files:** `extension/explayouts/CHANGELOG.md`, `extension/explayouts_ui_api/CHANGELOG.md`, `extension/explayouts_ui_api/README.md`

- [ ] **Step 1:** Entries and the `group=mail` / `return` parameters documented
- [ ] **Step 2:** `grep -c mail extension/explayouts_ui_api/README.md` ≥ 1
- [ ] **Step 3:** Commit (end of M1)

## Task 3.1: Table `cjwnl_edition_layout`

**Files:** `extension/cjw_newsletter/share/db_schema.dba`, `sql/{mysql,postgresql,sqlite}/schema.sql`, new `update/database/{mysql,postgresql,sqlite}/5.2/dbupdate-5.1.0-to-5.2.0.sql` (or the still unreleased 5.1/5.0 file, D10); Test `tests/tests/extension/cjw_newsletter/cjwNewsletterSchemaTest.php`

- [ ] **Step 1:** Extend the schema test: the table with `contentobject_id` (int, PK), `layout_id` (int, not null), `created` (int), `creator_id` (int) is in every schema file and in the new upgrade files
- [ ] **Step 2:** SCHEMA → FAIL
- [ ] **Step 3:** Add the table everywhere
- [ ] **Step 4:** SCHEMA → PASS
- [ ] **Step 5:** Commit

## Task 3.2: `CjwNewsletterEditionLayout`

**Files:** Create `extension/cjw_newsletter/classes/layout/cjwnewslettereditionlayout.php`

**Interfaces:** Produces `CjwNewsletterEditionLayout extends eZPersistentObject`, `fetchByEdition( int $objectId ): ?self`, `create( int $objectId, int $layoutId, int $userId ): self`.

- [ ] **Step 1:** Implement (definition like `CjwNewsletterTestGroup`); `php bin/php/ezpgenerateautoloads.php -e`
- [ ] **Step 2:** `php -l` clean; `php -r 'require "autoload.php"; var_dump(class_exists("CjwNewsletterEditionLayout"));'` → `bool(true)`
- [ ] **Step 3:** Commit

## Task 3.3: Layout renderer

**Files:** Create `extension/cjw_newsletter/classes/layout/cjwnewsletterlayoutrenderer.php`; Test `extension/cjw_newsletter/tests/cjwNewsletterLayoutRendererTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutRenderer::render( array $preparedLayout, callable $templates, callable $fetch ): array` → `['html' => string, 'text' => string, 'left_out' => int[]]`. `$templates( string $definitionIdentifier ): array|false` (as `mailTemplates()`), `$fetch( string $uri, array $block, array $children ): string` where `$children = ['html' => string, 'text' => string]` rendered children of a container.

- [ ] **Step 1:** Tests with an array layout (zones `header`,`main`; blocks with `parent_id`): `testZonesAndBlocksInOrder`, `testChildrenRenderedInsideContainer` (fetch of `two_columns` receives children html of both `column`s), `testBlockWithoutMailTemplatesIsLeftOut` (`left_out == [7]`, its uri never fetched), `testUnknownDefinitionIsLeftOut`
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement; top-level blocks are `parent_id == 0`
- [ ] **Step 4:** UNIT `cjwNewsletterLayoutRendererTest` → PASS
- [ ] **Step 5:** Commit

## Task 3.4: Schema and upgrade docs

**Files:** the package schema doc (`doc/schema-4.2.md` or the 4.3 doc), `doc/upgrade-4.3.md`

- [ ] **Step 1:** Describe the table and the rollback note (design, Migration Plan)
- [ ] **Step 2:** `grep -c cjwnl_edition_layout` on the schema doc ≥ 1
- [ ] **Step 3:** Commit

## Task 4.1: Skin settings for mail blocks

**Files:** Modify `extension/cjw_newsletter/classes/rendering/cjwnewsletterrendering.php` (`skinSettings()`), `settings/cjw_newsletter.ini` (`[Skin_*]`); Test `extension/cjw_newsletter/tests/cjwNewsletterSkinSettingsTest.php`

**Interfaces:** `skinSettings()` additionally returns `content_width` (int, 320–900, default 600), `font_family` (default `Arial, Helvetica, sans-serif`), `text_color` (`#222222`), `link_color` (= accent), `background_color` (`#ffffff`), `dark_mode` (bool, `DarkMode=enabled`).

- [ ] **Step 1:** Tests `testDefaults`, `testInvalidColourFallsBack` (`TextColor=red` → `#222222`), `testWidthClamped` (`ContentWidth=2000` → 600)
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement; font family accepts only `[A-Za-z0-9 ,'"-]`
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 4.2: Core block mail and text templates

**Files:** Create `extension/cjw_newsletter/settings/explayouts.ini.append.php`, `design/standard/templates/newsletter/layout/block/{title,text,rich_text,image,button,spacer,divider,card,quote,list,single,column,two_columns}.tpl`, same names under `layout/block_text/`

- [ ] **Step 1:** INI: `[LayoutType_mail_1_column]` (`Zones[]=main`) and `[LayoutType_mail_header_main_footer]` (`header`,`main`,`footer`), both `Group=mail`; `[MailBlockSettings] AvailableBlocks[]=` the 13 blocks; `[MailBlock_<id>] HtmlTemplate=design:newsletter/layout/block/<id>.tpl`, `TextTemplate=design:newsletter/layout/block_text/<id>.tpl`; `[MailBlock_list] ViewTypes[]=list`, `ViewTypes[]=grid`
- [ ] **Step 2:** Templates per Global Constraints; image: content image → alias whose width ≤ `$skin.content_width`, address image → `width="{$skin.content_width}" style="height:auto"`
- [ ] **Step 3:** TPL `extension/cjw_newsletter/design/standard` and LINT green
- [ ] **Step 4:** Commit

## Task 4.3: HTML filter for the free HTML block

**Files:** Create `extension/cjw_newsletter/classes/layout/cjwnewsletterlayouthtmlfilter.php`, `design/standard/templates/newsletter/layout/block/html.tpl`, `block_text/html.tpl`, INI entry for `html`; Test `extension/cjw_newsletter/tests/cjwNewsletterLayoutHtmlFilterTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutHtmlFilter::clean( string $html ): array` → `['html' => string, 'removed' => string[]]` (element/attribute names), template operator or fetch used by `html.tpl`.

- [ ] **Step 1:** Tests `testScriptAndEventAttributesRemoved` (`<p onclick="x">a</p><script>y</script>` → `<p>a</p>`, removed `['script','onclick']`), `testJavascriptLinkRemoved`, `testHarmlessSnippetUnchanged`, `testUtf8Survives` (`Grüße – ✓`)
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement with `DOMDocument` (UTF-8 prefix, `LIBXML_NONET`), remove `script, iframe, form, object, embed, video, audio`, `on*` attributes, `javascript:` hrefs
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 4.4: Static mail-safety test of the templates

**Files:** Test `extension/cjw_newsletter/tests/cjwNewsletterLayoutTemplatesTest.php`

- [ ] **Step 1:** Tests `testNoUnsafeMarkup` (each file under `newsletter/layout/block/`: no `<script`, `<style`, `class=`, `<link`, `display:flex`, `display:grid`), `testEveryMailBlockHasBothTemplates` (from the INI of 4.2), `testTwoColumnsIsATable` (`two_columns.tpl` contains `<table` and `width=`)
- [ ] **Step 2:** UNIT → PASS (templates exist); break one template locally to see it FAIL, revert
- [ ] **Step 3:** Commit

## Task 4.5: Text parts through the kernel

**Files:** Test `tests/tests/extension/cjw_newsletter/cjwNewsletterLayoutTextLiveTest.php`

- [ ] **Step 1:** `testButtonInTextPart` (`Read more` then the absolute URL), `testDividerAndSpacer` (line of dashes; spacer one empty line)
- [ ] **Step 2:** LIVE → skipped or PASS, no error
- [ ] **Step 3:** Commit

## Task 4.6: `doc/layout-editions.md`

**Files:** Create `extension/cjw_newsletter/doc/layout-editions.md`; Modify `doc/rendering.md`, `README.md` (Usage link)

- [ ] **Step 1:** Write the sections of tasks.md 4.6
- [ ] **Step 2:** `grep -c MailBlock_ extension/cjw_newsletter/doc/layout-editions.md` ≥ 1
- [ ] **Step 3:** Commit

## Task 5.1: Skin frames

**Files:** Create `design/standard/templates/newsletter/skin/{default,company,news,shop}/outputformat/layout_html.tpl` and `layout_text.tpl`

**Interfaces:** Consumes template variables `$newsletter_layout_html`, `$newsletter_layout_text` (5.2), `$newsletter_skin`; sets `$subject` like `html.tpl`.

- [ ] **Step 1:** Frames from each skin's `html.tpl`/`text.tpl` with the body replaced; `<meta name="color-scheme">` `light dark` only with `dark_mode`, else `light`; media query stacking `.cjwnl-col` cells under `content_width`
- [ ] **Step 2:** TPL green
- [ ] **Step 3:** Commit

## Task 5.2: Output command chooses the body

**Files:** Modify `extension/cjw_newsletter/classes/runnable/commands/php_createoutput.php`, `classes/rendering/cjwnewsletterrendering.php`; Create `classes/layout/cjwnewsletterlayoutoutput.php`; Test `extension/cjw_newsletter/tests/cjwNewsletterLayoutOutputChoiceTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutOutput::templateSet( bool $hasRow, bool $layoutsAvailable ): string` (`'classic'|'layout'`), `CjwNewsletterLayoutOutput::render( int $editionObjectId, eZTemplate $tpl, array $skin, string $language ): array|false` (`['html','text','left_out']`), `CjwNewsletterRendering::layoutSkinExists( string $skin ): bool`, `allowedSkins( $list, bool $layoutEdition = false )`.

- [ ] **Step 1:** Tests `testNoRowIsClassic`, `testRowWithoutLayoutsIsClassic`, `testRowWithLayoutsIsLayout`
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement; in the command, set `newsletter_layout_html`/`_text` and use `layout_html.tpl`/`layout_text.tpl` for set `layout`; rest of the command unchanged
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 5.3: Send validation

**Files:** Modify `extension/cjw_newsletter/classes/rendering/cjwnewsletterrenderinghooks.php` (`sendFormValidate`); Create `classes/layout/cjwnewsletterlayoutsendrules.php`; Test `cjwNewsletterLayoutSendValidationTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutSendRules::errors( bool $layoutEdition, bool $skinHasFrame, bool $hasPublished ): string[]` (messages in context `cjw_newsletter/layout`).

- [ ] **Step 1:** Tests `testSkinWithoutFrameRefused`, `testNeverPublishedRefused`, `testClassicEditionUntouched` (`errors(false, false, false) === []`)
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement and call from `sendFormValidate`
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 5.4: Output through the kernel

**Files:** Test `tests/tests/extension/cjw_newsletter/cjwNewsletterLayoutOutputLiveTest.php`

- [ ] **Step 1:** `testSkinFrame` (skin `news`: header, footer, unsubscribe link present, block text inside), `testPlaceholderInTextBlock` (`Hello [[first_name]]` → `Hello Ana` in both parts; with `Ana & <b>` HTML part contains `Ana &amp; &lt;b&gt;`), `testTrackedLinkInButton` (tracking on → button href is a tracking address), `testChangedAfterSending` (stored `output_xml` unchanged after layout change and publish)
- [ ] **Step 2:** LIVE → skipped or PASS
- [ ] **Step 3:** Commit

## Task 5.5: Rendering doc

**Files:** `extension/cjw_newsletter/doc/rendering.md`

- [ ] **Step 1:** Two paths of the output command, `layout_*` templates for custom skins
- [ ] **Step 2:** `grep -c layout_html` ≥ 1; Commit (end of M2)

## Task 6.1: Newsletter blocks

**Files:** Create `extension/cjw_newsletter/classes/layout/cjwnewsletter{articles,interests,condition}blockhandler.php`, templates `newsletter/layout/block{,_text}/newsletter_{articles,interests,condition}.tpl`; Modify `settings/explayouts.ini.append.php` (`[BlockDefinition_newsletter_*]` with `Group=mail`, `IsContainer=1` for condition, `[MailBlockSettings]`, `[MailBlock_*]`); Test `cjwNewsletterLayoutBlocksTest.php`

**Interfaces:** Handlers implement `expLayoutsBlockHandlerInterface` (`getParameters()`, `getValues( $block )`); condition values `['open' => CjwNewsletterConditions::open( $settings ), 'close' => …]`, interests `['marker' => CjwNewsletterInterestBlock::marker( $limit, $heading, $accent )]`, articles `['node_ids' => int[]]` ordered by priority.

- [ ] **Step 1:** Tests `testConditionWrapsChildren` (HTML and text start with the open marker and end with the close marker), `testNestedConditionsBalance` (two levels → markers balanced, inner closed first), `testInterestsMarker` (limit 3, heading "For you" encoded in marker), `testArticlesOrderedByPriority`
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 6.2: Pool articles and web exclusion

**Files:** Test `tests/tests/extension/cjw_newsletter/cjwNewsletterLayoutBlocksLiveTest.php`; UIAPI `MailGroupTest`

- [ ] **Step 1:** `testPoolArticlesInArticlesBlock` (two `addArticle()` picks → both titles in HTML in edition order); add to `MailGroupTest` `testNewsletterBlocksNotInSiteList`
- [ ] **Step 2:** LIVE skipped or PASS; UIAPI PASS
- [ ] **Step 3:** Commit

## Task 6.3: Doc of newsletter blocks

- [ ] **Step 1:** Section in `doc/layout-editions.md`; `grep -c newsletter_condition` ≥ 1; Commit

## Task 7.1: Languages

**Files:** Modify the content-showing templates/handlers if they ignore the render language; Test `cjwNewsletterLayoutLanguagesLiveTest.php`

- [ ] **Step 1:** `testTwoLanguages` (ger-DE and eng-GB outputs show the matching article titles, same block order)
- [ ] **Step 2:** LIVE → skipped or PASS (fix fetches to use the switched language if it fails)
- [ ] **Step 3:** Commit

## Task 7.2: Template copies

**Files:** Modify `extension/cjw_newsletter/classes/editorial/cjwnewslettereditionbuilder.php` (`copyEdition()`); Create `classes/layout/cjwnewsletterlayoutcopier.php`; Test `cjwNewsletterLayoutCopyLiveTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutCopier::copy( int $layoutId, string $newIdentifier ): int` (new layout id, published).

- [ ] **Step 1:** `testCopyHasOwnPublishedLayout` (new row, other layout id, identifier `cjwnl_edition_<new id>`, published state exists — also when the template's layout had only a draft newer than published: copy is made from the published state), `testEditingCopyLeavesTemplate`
- [ ] **Step 2:** LIVE → FAIL or skipped (run where active)
- [ ] **Step 3:** Implement via `expLayoutsExporter::exportArray()` → change identifier → `expLayoutsImporter::import()` → publish
- [ ] **Step 4:** LIVE → PASS or skipped
- [ ] **Step 5:** Commit

## Task 7.3: Removal

**Files:** Modify `extension/cjw_newsletter/datatypes/cjwnewsletteredition/cjwnewslettereditiontype.php` (`deleteStoredObjectAttribute`, only when `$version === null`); Test in `cjwNewsletterLayoutCopyLiveTest.php`

- [ ] **Step 1:** `testRemovingEditionRemovesLayout`
- [ ] **Step 2:** LIVE → FAIL or skipped; implement; PASS or skipped
- [ ] **Step 3:** Commit

## Task 7.4: Docs languages and copies

- [ ] **Step 1:** `doc/layout-editions.md`, `doc/editorial.md`; `grep -ci language` ≥ 1; Commit (end of M3)

## Task 8.1: Mail check

**Files:** Create `extension/cjw_newsletter/classes/layout/cjwnewsletterlayoutcheck.php`; Modify `settings/cjw_newsletter.ini` (`[LayoutEditionSettings] ClippingLimit=102400`); Test `cjwNewsletterLayoutCheckTest.php`

**Interfaces:** Produces `CjwNewsletterLayoutCheck::check( string $html, string $text, array $blocks, array $listLanguages, array $leftOut, array $removed, int $limit ): array` → list of `['block_id' => int, 'code' => string, 'message' => string]`; codes `size`, `alt_missing`, `width_unknown`, `left_out`, `html_removed`, `html_style`, `shared_text`.

- [ ] **Step 1:** Tests `testLargeMail` (102401 bytes → `size` with the byte count), `testMissingAlt`, `testAddressImageWidthUnknown`, `testLeftOutBlock`, `testSharedTextOnTwoLanguages` (`text` block + `['ger-DE','eng-GB']` → `shared_text`; one language → none)
- [ ] **Step 2:** UNIT → FAIL
- [ ] **Step 3:** Implement
- [ ] **Step 4:** UNIT → PASS
- [ ] **Step 5:** Commit

## Task 8.2: View `newsletter/layout`

**Files:** Create `extension/cjw_newsletter/classes/runnable/views/newsletter/layout.php`, `modules/newsletter/layout.php`; Modify `modules/newsletter/module.php`; Test `cjwNewsletterLayoutViewLiveTest.php`

**Interfaces:** `newsletter/layout/<action>/<editionObjectId>` with `action` ∈ `compose|detach|open`; compose creates layout type `mail_1_column` (from 4.2) and redirects to the editor with `group=mail&return=<edition url>`.

- [ ] **Step 1:** Tests `testStartComposing`, `testOnlyOneLayout`, `testNoRightToEdit` (refused, no layout created), `testDetachBeforeSending`, `testDetachAfterSendRefused`
- [ ] **Step 2:** LIVE → FAIL or skipped
- [ ] **Step 3:** Implement; POST + form token for compose/detach
- [ ] **Step 4:** LIVE → PASS or skipped; `php -l`
- [ ] **Step 5:** Commit

## Task 8.3: Edition window, preview, test mail, send form

**Files:** Modify `design/{standard,admin4}/templates/cjw_newsletter_edition_windows.tpl`, `cjw_newsletter_edition_preview.tpl`, `classes/runnable/views/newsletter/preview.php`; Create `design/{standard,admin4}/templates/newsletter/layout/send_form_part.tpl`; Modify `settings/cjw_newsletter.ini` (`SendFormParts[]`); Test `cjwNewsletterLayoutPreviewLiveTest.php`

- [ ] **Step 1:** Tests `testMailPreview` (skin `company` frame + text tab), `testTestMailIsMailRendering`, `testDraftNote` (draft `modified` > published → note), `testWarningsDoNotBlock`
- [ ] **Step 2:** LIVE → FAIL or skipped
- [ ] **Step 3:** Implement
- [ ] **Step 4:** LIVE → PASS or skipped; TPL on both designs green; UNIT `cjwNewsletterAdmin4Test` green
- [ ] **Step 5:** Commit

## Task 8.4: Editor docs

- [ ] **Step 1:** `doc/layout-editions.md` editor part, `doc/admin4.md`; `grep -c 'Compose with blocks'` ≥ 1; Commit (end of M4)

## Task 9.1: Full runs

- [ ] **Step 1:** UNIT (all), SCHEMA, LAYOUTS (all), UIAPI, TPL (all touched designs), LINT, `openspec validate add-newsletter-layout-editions --strict`
- [ ] **Step 2:** Compare with 1.1; no new failure; record in verify.md

## Task 9.2: Release notes

- [ ] **Step 1:** CHANGELOG/README of the three packages; `grep -c 'layout edition' extension/cjw_newsletter/CHANGELOG` ≥ 1
- [ ] **Step 2:** Commit
