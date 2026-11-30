# add-newsletter-ai-assist Implementation Plan

> Implement this plan task by task, in order. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Editors get AI subject proposals for the A/B test, a copy check (rules without AI, review with AI) and a
newsletter tone preset on the send page and in the edit form of cjw_newsletter, with no subscriber data in any request.

**Architecture:** Everything in `extension/cjw_newsletter`. Pure, kernel-free classes decide (`CjwNewsletterAiInput`,
`CjwNewsletterAiProposals`, `CjwNewsletterAiReview`, `CjwNewsletterCopyCheck`); a client seam
(`CjwNewsletterAiClient`) hides expai behind one implementation modelled on exp_oe_tiptap's adapter; a JSON view, an
extension point handler, a send form part and one script wire them into the send page.

**Tech Stack:** PHP 8.1–8.5, PHPUnit 13, Exponential kernel (eZPersistentObject, eZTemplate, eZHTTPTool session,
ezformtoken, ezjscore `ezscript_require`), expai (optional), Node `node --test` (no dependencies).

**Spec:** `specs/newsletter/{ai-subject-proposals,copy-check,ai-tone}/spec.md` and `design.md` in this change
directory; they win over this plan. Abbreviations (UNIT, SCHEMA, LIVE, TPL, JS, CLEAR) are defined at the top of
`tasks.md`.

## Global Constraints

- All code in `extension/cjw_newsletter`; no edit in `extension/expai`, `lib/` or `kernel/` (design D1).
- Upstream package: no `D:<change>/<n>`, no ticket number, no siteaccess or customer name in code,
  comments, docs or tests; comments short, English, self-contained.
- A site without expai never loads an expai class: guard with the active extension list and `class_exists( 'expAiConfig' )`;
  test doubles of expai classes only after `class_exists( …, false )` (D2).
- Request text only from `CjwNewsletterEdition::getOutputRaw()`; never `mailFor()`, `CjwNewsletterPlaceholders::values*()`,
  subscriber, statistics or segment classes (D3).
- An AI proposal never overwrites a non-empty input; variant A is never touched (D5).
- Every finding is a warning unless its id is in `[CopyCheckSettings] BlockingChecks[]`; test sends never blocked (D8).
- Settings and defaults exactly as D7/D11: `Enabled=enabled`, `ExpaiModel=`, `ProposalCount=5`,
  `MaxInputCharacters=20000`, `SubjectRecommendedLength=60`, `PreheaderClass=`, `PreheaderRecommendedLength=100`,
  `RequiredText[]`, `CapitalsShare=0.6`, `MaxExclamationMarks=1`, `MinTextCharacters=200`, `BlockingChecks[]`.
- Usage log action names `newsletter:subjects`, `newsletter:review`; i18n context `cjw_newsletter/aiassist`.
- Admin4 CSP `script-src 'self'`: no inline `<script>`; the script loads with `ezscript_require()`.
- Tests never touch a site database; live tests use throwaway `nltest-*@example.invalid` data.
- Commits name the task (`(add-newsletter-ai-assist <task>)`) and add explicit paths only.

## Review Focus

1. A proposal answer that is not JSON, or JSON with a non-string element (`{"subjects":[1,null,"Ok"]}`) → only
   `"Ok"` listed, no PHP warning. Test in 4.1: `parse('{"subjects":[1,null,"Ok"]}', 5) === ['Ok']`.
2. A subject with a placeholder (`Hello [[first_name]]!`) → length counted as written, placeholder kept in the
   proposal request. Test in 5.1: `subject_length` with limit 10 reports for `"Hello [[first_name]]"`; test in 3.2.
3. HTML that is not well-formed (`<p>unclosed <img src=x>`) → checks still run, image reported. Test in 5.1.
4. A posted `NodeID` that is not an edition, or not readable → `ok=false`, no AI call. Test in 4.2 (LIVE) with a
   folder node.
5. A send form posted with proposals in the session of another edition → no variant becomes `ai`. Test in 4.3:
   `originOf()` called with the remembered list of edition 1 for a send of edition 2 → `person`.

---

## Task 1.1: Setup and baseline

**Files:** `tasks.md` (note under 1.1 only).

- [ ] **Step 1:** Prepare the worktree as tasks.md 1.1 says; run SCHEMA and UNIT `cjwNewsletterMailSafetyTest`.
  Expected: green (skips allowed).
- [ ] **Step 2:** Read `extension.xml` `<version>` and `ls update/database/mysql/*/`: the target is
  `5.1/dbupdate-5.0.0-to-5.1.0.sql`; if 5.0.0 is not released yet, extend `5.0/dbupdate-4.3.4-to-5.0.0.sql` instead (design D6).
- [ ] **Step 3:** Commit the note `Updated: record baseline (add-newsletter-ai-assist 1.1)`.

## Task 2.1: Column `cjwnl_ab_variant.origin`

**Files:** Modify `share/db_schema.dba`, `sql/{mysql,postgresql,sqlite}/schema.sql`,
`classes/statistics/cjwnewsletterabvariant.php`.

**Interfaces:** Produces field `origin` (string, default `'person'`, values `'person'|'ai'`) on `CjwNewsletterAbVariant`.

- [ ] **Step 1:** Run SCHEMA `--filter 'SchemaFiles|SqliteSchemaFile'` after adding the column to the `.dba` only.
  Expected: FAIL naming `origin` missing in the SQL files.
- [ ] **Step 2:** Add `origin varchar(10) NOT NULL DEFAULT 'person'` to the three schema files and the definition entry
  `'origin' => array( 'name' => 'Origin', 'datatype' => 'string', 'default' => 'person', 'required' => false )`.
- [ ] **Step 3:** Run SCHEMA. Expected: PASS.
- [ ] **Step 4:** Commit.

## Task 2.2: Upgrade file and docs

**Files:** Create `update/database/{mysql,postgresql,sqlite}/5.1/dbupdate-5.0.0-to-5.1.0.sql` (or extend the unreleased
5.0 file, D6); modify `tests/tests/extension/cjw_newsletter/cjwNewsletterSchemaTest.php`, schema doc, `doc/upgrade-<x.y>.md`,
`README.md`.

- [ ] **Step 1:** Add test `testUpgradeFilesNameTheVariantOrigin`: each of the three files exists and contains
  `cjwnl_ab_variant` and `origin`; the upgrade chain test applies the new file last and compares with the `.dba`.
- [ ] **Step 2:** Run SCHEMA. Expected: FAIL (files missing).
- [ ] **Step 3:** Write the three files (one `ALTER TABLE cjwnl_ab_variant ADD COLUMN origin …` each, no `IF NOT EXISTS`),
  the doc entries.
- [ ] **Step 4:** Run SCHEMA. Expected: PASS. **Step 5:** Commit.

## Task 3.1: Client seam and null client

**Files:** Create `classes/aiassist/cjwnewsletteraiclient.php`, `cjwnewsletterainullclient.php`,
`cjwnewsletterai.php`; test `extension/cjw_newsletter/tests/cjwNewsletterAiClientTest.php`.

**Interfaces:** Produces
`interface CjwNewsletterAiClient { available(): bool; unavailableReason(): string; complete( string $system, string $user, array $context ): string; toneGuide(): string; }`
(`$context` keys `command`, `object_id`, `version`, `language`);
`CjwNewsletterAi::client( ?array $activeExtensions = null, ?array $settings = null ): CjwNewsletterAiClient`.

- [ ] **Step 1:** Tests `testWithoutExpaiTheClientIsTheNullClient` (`client( array() )` → `CjwNewsletterAiNullClient`,
  `available() === false`, `complete()` throws `RuntimeException` with "The AI service is not available."),
  `testDisabledSettingGivesTheNullClient` (`client( array( 'expai' ), array( 'Enabled' => 'disabled' ) )`).
- [ ] **Step 2:** Run UNIT `cjwNewsletterAiClientTest`. Expected: FAIL (class not found).
- [ ] **Step 3:** Implement; `toneGuide()` of the null client returns `''`. Regenerate autoloads.
- [ ] **Step 4:** Run. Expected: PASS. **Step 5:** Commit.

## Task 3.2: Request input

**Files:** Create `classes/aiassist/cjwnewsletteraiinput.php`; test `tests/cjwNewsletterAiInputTest.php`.

**Interfaces:** Produces `CjwNewsletterAiInput::fromOutputs( array $outputs, string $listName, string $languageName, int $max ): array`
→ `array( 'subject' => string, 'text' => string, 'truncated' => bool, 'list' => string, 'language' => string )`,
`$outputs` = format id → `array( 'subject', 'html', 'text' )`; `forEdition( $editionObject, int $version, string $language ): array`
(same shape, via `getOutputRaw()`).

- [ ] **Step 1:** Tests: `testPlaceholdersStayPlaceholders` (text contains `[[first_name]]` and `#_hash_unsubscribe_#`
  unchanged), `testNoSubscriberDataInTheInput` (fixture subscriber `nltest-ai@example.invalid` / "Erika" absent from
  `serialize( $result )`), `testHtmlBecomesTextWhenNoTextBody`, `testCutAtTheLimit` (`$max = 50` → `mb_strlen( text ) <= 50`,
  `truncated === true`).
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Implement (HTML → text with `strip_tags` after `<br>`/`</p>` →
  newline, entities decoded, whitespace collapsed). **Step 4:** Run. Expected: PASS. **Step 5:** Commit.

## Task 3.3: expai client

**Files:** Create `classes/aiassist/cjwnewsletteraiexpaiclient.php`; extend `cjwNewsletterAiClientTest`.

**Interfaces:** Consumes 3.1. Produces `CjwNewsletterAiExpaiClient implements CjwNewsletterAiClient`,
`__construct( array $settings, $config = null )`; `toneGuide()` reads `expai.ini [FieldAction_preset_newsletter_tone] Instruction`.

- [ ] **Step 1:** Tests with doubles of `expAiConfig`, `expAiGate`, `expAiDataPolicy`, `expAiUsageRecorder`,
  `expAiWebBudget` (declared under `class_exists( …, false )`): `testSwitchedOffIsUnavailable` (reason = gate message),
  `testWithoutExpaiWriteIsRefused`, `testDataPolicyRefusesBeforeAnyProviderCall` (provider double records 0 calls),
  `testActionNameIsNewsletterCommand` (recorder context `action === 'newsletter:subjects'`).
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Implement in the order of D2. **Step 4:** Run. Expected: PASS.
- [ ] **Step 5:** `php -l` on the four files; commit.

## Task 4.1: Proposals logic

**Files:** Create `classes/aiassist/cjwnewsletteraiproposals.php`; test `tests/cjwNewsletterAiProposalsTest.php`.

**Interfaces:** Produces `CjwNewsletterAiProposals::prompt( array $input, string $toneGuide, int $count, int $recommendedLength ): array`
→ `array( 'system' => string, 'user' => string )`; `parse( string $answer, int $count ): string[]`;
`remember( array $session, int $objectId, array $subjects ): array` (returns the new session array, ≤ 20 per object,
newest kept); `originOf( string $subject, array $remembered ): string` (`'ai'|'person'`).

- [ ] **Step 1:** Tests: `testOverlongProposalIsCutTo255`, `testDuplicatesAndEmptiesDropped`,
  `testBrokenAnswerGivesNoProposals` (`parse( 'no json', 5 ) === array()`), `testNonStringsIgnored` (Review Focus 1),
  `testRememberKeepsTwenty`, `testOriginExactMatchOnly` (`'Spring news'` → `ai`, `'Spring news!'` → `person`),
  `testOriginOfAnotherEdition` (Review Focus 5), `testPromptKeepsPlaceholdersInstruction` (system mentions `[[`).
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Implement. **Step 4:** Run. Expected: PASS. **Step 5:** Commit.

## Task 4.2: View `newsletter/ai_assist`

**Files:** Create `modules/newsletter/ai_assist.php`, `classes/runnable/views/newsletter/ai_assist.php`; modify
`modules/newsletter/module.php`; test `tests/tests/extension/cjw_newsletter/cjwNewsletterAiAssistViewTest.php`.

**Interfaces:** Consumes 3.1–4.1. Produces POST `newsletter/ai_assist` with `Command` (`subjects`|`review`), `NodeID`,
`Language`; JSON `{ok: bool, items: array, note: string, error: string}`; session key `CJWNL_AI_PROPOSALS`.

- [ ] **Step 1:** LIVE tests `testGetIsRefused`, `testUserWithoutSendIsRefused`, `testWithoutExpaiAnswersNotAvailable`
  (`ok === false`, `error` = "The AI service is not available."), `testNodeThatIsNoEditionIsRefused` (Review Focus 4).
- [ ] **Step 2:** Run LIVE. Expected: FAIL (or skip without kernel; then `php -l` the test).
- [ ] **Step 3:** Implement (class `Exponential\View\Extension\CjwNewsletter\Newsletter\AiAssist extends \Exponential\Runnable\ModuleView`,
  as `Send`). **Step 4:** Run. Expected: PASS or skip without error. **Step 5:** Commit.

## Task 4.3: Hooks: origin on store; INI block; report label

**Files:** Create `classes/aiassist/cjwnewsletteraiassisthooks.php`; modify `settings/cjw_newsletter.ini`,
`design/{admin4,standard}/templates/newsletter/statistics/ab_table.tpl`; test `tests/cjwNewsletterAiAssistHooksTest.php`.

**Interfaces:** Produces `CjwNewsletterAiAssistHooks::sendFormStored( $send, $http, $objectVersion )` and (5.2)
`sendFormValidate( $http, $objectVersion ): string[]`; internal seam `markOrigins( array $variants, array $remembered ): array`
(variant key → origin) used by the test.

- [ ] **Step 1:** Tests `testOnlyExactMatchesBecomeAi`, `testVariantAStaysPerson`, `testSessionEntryCleared`.
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Implement; add the INI block of D11; label
  `{'AI proposal'|i18n( 'cjw_newsletter/aiassist' )}` when `origin` is `ai`. **Step 4:** UNIT PASS; TPL 0 findings.
- [ ] **Step 5:** Commit.

## Task 4.4: Script and send form part

**Files:** Create `design/standard/javascript/cjwnl_ai_assist.js`,
`design/{admin4,standard}/templates/newsletter/aiassist/send_form_part.tpl`, `tests/js/cjwnl_ai_assist.test.mjs`.

**Interfaces:** Produces `CjwnlAiAssist.firstEmptyIndex( values: string[] ): number` (−1 when none),
`useDisabled( values ): boolean`, `proposalItems( json ): {text, label}[]`, `findingItems( json ): {kind, passage, suggestion}[]`;
`module.exports = CjwnlAiAssist` when `typeof module !== 'undefined'`.

- [ ] **Step 1:** JS tests: `['Typed', '']` → index 1 (Scenario "Use fills an empty variant"); `['A', 'B']` → −1 and
  `useDisabled === true` ("No empty variant"); `proposalItems( {ok:true, items:['X']} )` → one item labelled
  "AI — check"; `proposalItems( {ok:false} )` → `[]`.
- [ ] **Step 2:** Run JS. Expected: FAIL. **Step 3:** Implement; page wiring only fills on a click, reads the token
  from `input[name="ezxform_token"]`. Templates draw the AI controls (`hidden`, with
  `ezscript_require( array( 'cjwnl_ai_assist.js' ) )`) only when the fetch `fetch( 'newsletter', 'ai_available' )`
  (added to the function collection: `CjwNewsletterAi::client()->available()`) is true — Scenarios "AI extension not
  installed", "Master switch off", "Editor without AI permission" (no control shown).
- [ ] **Step 4:** JS PASS; TPL; `grep -c '<script>'` on both templates = 0. **Step 5:** Commit.

## Task 4.5: Doc part 1

**Files:** Create `doc/ai-assist.md`; modify `README.md`.

- [ ] **Step 1:** Write the sections of tasks.md 4.5. **Step 2:** Run the key loop of 4.5. Expected: no output.
- [ ] **Step 3:** Commit.

## Task 5.1: Copy check rules

**Files:** Create `classes/aiassist/cjwnewslettercopycheck.php`; test `tests/cjwNewsletterCopyCheckTest.php`.

**Interfaces:** Produces `CjwNewsletterCopyCheck::check( array $outputs, array $settings, callable $urlState, ?callable $aiMarks ): array`
→ list of `array( 'id' => string, 'level' => 'warning'|'info', 'format' => int|null, 'place' => string )`;
`$urlState( string $url ): array( 'state' => 'valid'|'broken'|'unknown', 'last_checked' => int )`;
`$aiMarks(): array` of `array( 'object' => string, 'field' => string )`.

- [ ] **Step 1:** Tests named after the scenarios listed in tasks.md 5.1, plus `testMalformedHtmlStillChecked`
  (Review Focus 3) and `testPlaceholderCountsInSubjectLength` (Review Focus 2); one negative case per id
  (`alt=""` → no `image_alt`; `mailto:` → no `unchecked_link`; empty `PreheaderClass` → no `preheader`).
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Implement the table of D7 (`DOMDocument`, errors suppressed).
- [ ] **Step 4:** Run. Expected: PASS. **Step 5:** Commit.

## Task 5.2: Copy check on the page; blocking

**Files:** Modify `modules/newsletter/function_definition.php`, `modules/newsletter/cjwnewsletterfunctioncollection.php`,
the two `aiassist/send_form_part.tpl`, `cjwnewsletteraiassisthooks.php`; extend `cjwNewsletterAiAssistHooksTest`,
`cjwNewsletterAiAssistViewTest`.

**Interfaces:** Consumes 5.1. Produces fetch `fetch( 'newsletter', 'copy_check', hash( 'node_id', $node_id ) )` → findings.

- [ ] **Step 1:** UNIT tests `testNothingBlocksByDefault` (Scenario "Default"), `testListedCheckBlocks`
  (`BlockingChecks[]=unsubscribe_link` → one error naming it); LIVE `testSendPageShowsCopyCheck`,
  `testTestSendIsNotBlocked`.
- [ ] **Step 2:** Run. Expected: FAIL. **Step 3:** Implement (link state via `eZURL::fetchExactByUrl`, AI marks via
  `expAiFieldProvenance::states()` for the edition and child articles only when the class exists).
- [ ] **Step 4:** UNIT PASS; LIVE PASS or skip; TPL. **Step 5:** Commit.

## Task 5.3: AI review

**Files:** Create `classes/aiassist/cjwnewsletteraireview.php`; modify the view (command `review`), the script; test
`tests/cjwNewsletterAiReviewTest.php`, extend the JS test.

**Interfaces:** Produces `CjwNewsletterAiReview::prompt( array $input, string $toneGuide ): array` (system, user);
`parse( string $answer ): array` of `array( 'kind', 'passage', 'suggestion' )`, kinds `spelling|grammar|tone|spam|unclear`.

- [ ] **Step 1:** Tests `testTypoFinding` (fake answer → kind `spelling`, suggestion `receive`), `testUnknownKindBecomesUnclear`,
  `testPassageCutAt200`, `testAtMostFifty`, `testLanguageChosenIsReviewed` (input built for `ger-DE`),
  `testTruncatedInputGivesNote`; JS `findingItems()` maps kinds.
- [ ] **Step 2:** Run UNIT and JS. Expected: FAIL. **Step 3:** Implement. **Step 4:** PASS. **Step 5:** Commit.

## Task 5.4: Doc part 2

- [ ] **Step 1:** Write the copy-check and review sections. **Step 2:** Run the id loop of tasks.md 5.4. Expected: no
  output. **Step 3:** Commit.

## Task 6.1: Tone preset

**Files:** Create `settings/expai.ini.append.php`; extend `cjwNewsletterAiClientTest`; doc part 3.

- [ ] **Step 1:** Tests `testToneGuideIsThePresetInstruction` (expai.ini double returns the shipped text),
  `testOverrideWins` (Scenario "Site changes its tone").
- [ ] **Step 2:** Run UNIT. Expected: FAIL. **Step 3:** Write the INI of D10 and the doc. **Step 4:** UNIT PASS;
  `php -l` on the INI. **Step 5:** Commit.

## Task 6.2: Live integration

- [ ] **Step 1:** Run the steps of tasks.md 6.2 on a test list with throwaway addresses; browser console open.
- [ ] **Step 2:** Write each result (and any CSP report) to `verify.md`. **Step 3:** Commit.

## Task 6.3: Project checks

- [ ] **Step 1:** CLEAR, then every command of tasks.md 6.3. Expected: exit 0 each, skips documented.
- [ ] **Step 2:** CHANGELOG entry; results to `verify.md`. **Step 3:** Commit.
