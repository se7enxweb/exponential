# Verification Report

**Change:** `add-newsletter-layout-editions`
**Verified at:** 2026-12-03
**Carried by:** M1, the mail layout group: se7enxweb/explayouts #25 and se7enxweb/explayouts_ui_api #25 (merged
2026-11-30, released in explayouts 1.4.54 and explayouts_ui_api 1.3.41 and later); M2 to M4: se7enxweb/cjw_newsletter
pull request #16 (feature/layout-editions), released as cjw_newsletter 5.2.0 with the update file
`update/database/<engine>/5.2/dbupdate-5.1.0-to-5.2.0.*` (six engines).

## 1. Structural validation

- [x] Checked by hand against the rules of `openspec/config.yaml` and
  `doc/eng-us/standards/planned-changes-with-openspec.md` (ticket #16824 named, out of scope stated, behavior-only
  specs with WHEN/THEN scenarios in both capabilities, design, tasks with milestones, plan present).
- [ ] `openspec validate add-newsletter-layout-editions --strict` was not run: the OpenSpec command line tool is not
  installed on the nodes, and fetching it with npx was refused by the permission system of the session.

## 2. Task completion

Every task of groups 1.2 to 8.4 is done; 9.1 and 9.2 are this report and the release. 1.1 (baseline): the 5.1.0 branch.
8.3 was completed while verifying: `newsletter/preview` now has the tabs Mail, Text and Check for a layout edition
(design D11), next to the separate page `newsletter/layout/check`.

Differences from the plan, kept on purpose:
- The checks of explayouts are kernel-free check scripts with ids (LG-01..05, MB-01..06, RS-11).
- The layout editor's way back is the existing `return_to` parameter.
- `cjwnl_edition_layout` has an `id` key and a unique `contentobject_id`, as every table of the package;
  `CjwNewsletterEditionLayout::create( $row )` follows the package's contract, `link()` is the planned three-argument call.
- The upgrade notes are `doc/upgrade-5.2.md`; the update file exists for six engines.
- The live tests are in the package (`tests/*LayoutLiveTest*`), the text-part test is
  `cjwNewsletterLayoutOutputLiveTest::testButtonDividerAndSpacerInTheTextPart`.
- The send-form validation of layout editions is in `CjwNewsletterLayoutHooks`.

Found and fixed while verifying: the admin4 edition window had two `<input>` buttons (test A4-07) and was missing from
the submit-fields record; the two-language test took the language the edition was made in as "the other language"
on an installation whose administration language differs from the list's main language.

## 3. Scenario coverage

| Requirement | Test | Result |
|---|---|---|
| Mail layout group in explayouts and the editor | explayouts LG/MB/RS checks; explayouts_ui_api `MailGroupTest`, `tests/js/mail-group.test.mjs` | pass (in those packages' releases) |
| Compose, open, detach, one layout per edition | `cjwNewsletterLayoutViewLiveTest` | pass |
| Mail-safe rendering: blocks in the skin frame, HTML and text | `cjwNewsletterLayoutRendererTest`, `cjwNewsletterLayoutTemplatesTest`, `cjwNewsletterLayoutHtmlFilterTest`, `cjwNewsletterLayoutOutputLiveTest` | pass |
| Newsletter blocks (articles, conditions, interests) | `cjwNewsletterLayoutBlocksTest`, `cjwNewsletterLayoutBlocksLiveTest` | pass |
| Languages: content per language, shared block text warned | `cjwNewsletterLayoutBlocksLiveTest::testTwoLanguages` | pass |
| Recurring sends copy the layout; removal removes it | `cjwNewsletterLayoutCopyLiveTest` | pass |
| Mail check, warnings never block | `cjwNewsletterLayoutCheckTest`, `cjwNewsletterLayoutSendValidationTest` | pass |
| Preview in mail rendering (Mail, Text, Check) and test mail | `cjwNewsletterLayoutOutputLiveTest::testMailPreview`, `::testTestMailIsTheMailRendering`, `cjwNewsletterLayoutPreviewTabsTest` | pass |
| Classic editions unchanged | `cjwNewsletterLayoutOutputChoiceTest` and the whole earlier suite | pass |

## 4. Project checks

| Check | Command | Result |
|---|---|---|
| Package tests, SQLite site with explayouts and expai active | `vendor/bin/phpunit extension/cjw_newsletter/tests` | 561 tests; the 3 failures found are fixed and re-run green |
| Engine CI, 7 databases | `.github/workflows/engines.yml` on PR #16 (upgrade check from 5.1.0 included) | all 7 green (run 47216746602; MongoDB after the kernel fix dc43cac284 of the node fetch, Oracle after the update-file split fix) |
| php -l, PHP 8.0 and 8.5 | every PHP file of the package | 0 errors |
| Templates | `bin/php/eztemplatecheck.php` on the 60 changed templates of 5.1 and 5.2 (standard and admin4) | all valid |
