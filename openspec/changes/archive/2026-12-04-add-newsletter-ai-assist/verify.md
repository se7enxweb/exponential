# Verification Report

**Change:** `add-newsletter-ai-assist`
**Verified at:** 2026-12-03
**Carried by:** se7enxweb/cjw_newsletter pull request #14 (feature/ai-assist, release/5.1.0 merged into it), released
as cjw_newsletter 5.1.0 with the update file `update/database/<engine>/5.1/dbupdate-5.0.0-to-5.1.0.*` (six engines).

## 1. Structural validation

- [x] Checked by hand against the rules of `openspec/config.yaml` and
  `doc/eng-us/standards/planned-changes-with-openspec.md` (ticket #16823 named, out of scope stated, behavior-only
  specs with WHEN/THEN scenarios, design, tasks and plan present).
- [ ] `openspec validate add-newsletter-ai-assist --strict` was not run: the OpenSpec command line tool is not installed
  on the nodes, and fetching it with npx was refused by the permission system of the session.

## 2. Task completion

Every task of groups 2 to 6.1 is done; 6.2 and 6.3 are this report. 1.1 (baseline): the baseline is the 5.0.0 branch
the change was built on; its results are those of `add-newsletter-queue-delivery` and `add-newsletter-graphql`.
Differences from the plan, kept on purpose:

- The live tests are in the package (`cjwNewsletterAiAssistLiveTest`), the schema check in
  `cjwNewsletterSchemaVariantOriginTest`, instead of new files in the kernel.
- The update file exists for all six engines (MySQL, PostgreSQL, SQLite, Oracle, SQL Server, MongoDB).
- The fetch functions `copy_check`, `ai_available` and `ai_languages` are in `CjwNewsletterAiAssistHooks`.
- The new strings are in every translation file of the package.
- Found while verifying: the AI assist part of the admin4 send form was missing from the submit-fields record of the
  admin4 templates; recorded.

## 3. Scenario coverage

| Requirement | Test | Result |
|---|---|---|
| Copy check before a send, warnings only, BlockingChecks | `cjwNewsletterCopyCheckTest` (20), `cjwNewsletterAiAssistHooksTest`, live `testSendPageShowsTheCopyCheck`, `testABlockingCheckStopsTheSendButNotTheTestSend` | pass |
| Subject proposals marked "AI — check", Use fills the first empty variant | `cjwNewsletterAiProposalsTest`, `tests/js/cjwnl_ai_assist.test.mjs` (5) | pass |
| Origin "AI proposal" in the A/B report | `cjwNewsletterAiAssistHooksTest`, live `testOriginRecordedForAnUnchangedProposalOnly`, `cjwNewsletterSchemaVariantOriginTest` | pass |
| AI review on request, nothing stored | `cjwNewsletterAiReviewTest` | pass |
| Only the edition's content with placeholders reaches the AI service | `cjwNewsletterAiInputTest`, live `testThroughExpaiNoSubscriberDataReachesTheProviderAndTheRequestIsLogged` | pass |
| Off without expai or its switch | `cjwNewsletterAiClientTest`, live `testMasterSwitchOffHidesTheAiParts` | pass |
| Newsletter tone preset | `cjwNewsletterAiClientTest::testToneGuideIsThePresetInstruction` and the override tests | pass |

## 4. Project checks

| Check | Command | Result |
|---|---|---|
| Package tests, SQLite site with expai active | `vendor/bin/phpunit extension/cjw_newsletter/tests` | 457 tests, 0 failures after the fixture record (5 skipped before expai was active, 3 of them the fake IMAP server) |
| AI live tests with expai active | `vendor/bin/phpunit extension/cjw_newsletter/tests/cjwNewsletterAiAssistLiveTest.php` | 12 tests OK |
| JavaScript | `node --test tests/js/cjwnl_ai_assist.test.mjs` (Node 22) | 5 pass |
| Engine CI, 7 databases | `.github/workflows/engines.yml` on PR #14 (upgrade check from 5.0.0 included) | all 7 green (run 47137812165) |
| php -l, PHP 8.0 and 8.5 | every PHP file of the package | 0 errors |
| Templates | `bin/php/eztemplatecheck.php` on the changed templates of 5.1 and 5.2 | 60 valid |

The browser check of the send form under the Content Security Policy is part of the deploy verification (no inline
script: the send form part loads `cjwnl_ai_assist.js` through `ezscript_require`).
