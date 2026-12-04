# Design

## Context

Read against `extension/cjw_newsletter` 4.3.3 (tracked copy of `se7enxweb/cjw_newsletter`) and `extension/expai` as
installed on 2026-11-30.

- **A/B subject test.** `CjwNewsletterAbTester` (`classes/statistics/cjwnewsletterabtester.php`) validates and creates
  the test from the send form: `validate( $subjects, $samplePercent, $waitHours, $trackingMode )` and
  `create( $send, $subjects, … )`. Variant A keeps the edition's own subject (stored as `''`), variants B, C, … come
  from `CjwNewsletterStatistics[AbSubject][]` (≤ 255 characters each, 2–5 variants from `[ABTestSettings] Variants`).
  Rows: `cjwnl_ab_test`, `cjwnl_ab_variant` (`id`, `ab_test_id`, `variant_key`, `subject`, counters, `created`). The
  inputs are drawn by the statistics send form part (`design/{admin4,standard}/templates/newsletter/statistics/
  send_form_part.tpl`, class `nl-stat-subject`); the report is `newsletter/ab_test` (`statistics/ab_test.tpl`,
  `ab_table.tpl`).
- **Send page and extension points.** `newsletter/send/<node>` (policy `newsletter/send`,
  `classes/runnable/views/newsletter/send.php`) is the confirmation page itself: it draws the parts of
  `[ExtensionPointSettings] SendFormParts[]` (variables `node_id`, `object_version`), asks
  `CjwNewsletterExtensionPoints::errors( 'sendFormValidate', [$http, $objectVersion] )` before the send is made and
  calls `sendFormStored( $send, $http, $objectVersion )` after. The test send has its own path (`testSendRecipients`,
  `TestFormParts[]`) and does not pass `sendFormValidate`.
- **What a send contains.** The subject comes from the skin's output format template (`{set-block variable=$subject}`,
  in the bundled skins prefix + the edition's name). `CjwNewsletterEdition::getOutputRaw( $objectId, $version,
  $formatId, $siteAccess, $skin, …, $language )` renders an output format of an edition **before** conditions and
  placeholders are resolved; `CjwNewsletterRendering::mailFor()` resolves them for one subscriber. Placeholders are
  `[[first_name]]`-style and `#_hash_unsubscribe_#`-style (`CjwNewsletterPlaceholders`); the bundled skins link
  `newsletter/unsubscribe/#_hash_unsubscribe_#`; `[[unsubscribe_url]]` and `[[manage_url]]` are the placeholder forms.
- **Classes.** `cjw_newsletter_edition` (title, short_title: ezstring; short_description, description: ezxmltext;
  newsletter_edition: cjwnewsletteredition) and `cjw_newsletter_article` (title: ezstring; short_description:
  ezxmltext; read from `packages/cjw_newsletter_classes-1.0-1.ezpkg`). Articles are children of the edition node.
- **Link check.** The kernel stores linked addresses in `ezurl` (`eZURL`, `is_valid`, `last_checked`), kept by the
  cronjob `cronjobs/linkcheck.php`; `eZURL::fetchExactByUrl( $url )` finds a row.
- **expai.** Off by default (`[AISettings] Enabled=false`). Another extension uses it the way
  `exp_oe_tiptap/classes/ai/expoetiptapaiexpaiprovider.php` does: `available()` (expai in `ActiveExtensions`,
  `expAiConfig` and `expAiUsageRecorder` exist), `expAiGate::switchedOff()`, policy `expai/write`,
  `expAiConfig::mayUseModel()`, `expAiWebBudget::assertFits( $alias, 'field' )`, `expAiDataPolicy::allowsObject()`,
  and the provider wrapped in `expAiUsageRecorder` with an action name (`tiptap:<command>`). The edit form already
  offers Rewrite (with an instruction), the Improve menu (More formal, More casual, …) and per-class presets
  (`[EditPresets] Presets[]`, `[Presets] Class_<class>[<preset>]=<attributes>`, `[FieldAction_preset_<name>]`), on
  `ezstring`/`eztext`/`ezxmltext`. expai's lists are never emptied, so another extension's `expai.ini.append.php` adds
  to them.
- **Field provenance** (`add-ai-field-provenance`, built in `extension/expai`): `expAiFieldProvenance::states(
  eZContentObject $object, $version, $language )` returns per class attribute id `ai`, `checked`, `human` or `empty`;
  every AI field action writes the rows, so the tone preset is covered without any code here.
- **Admin4** pages run under `script-src 'self'` (no inline script); the package already loads its own script with
  `ezscript_require()` (`design/standard/javascript/cjw_newsletter.js`). `ezformtoken` checks every POST, also an
  `X-CSRF-Token` header.

## Goals / Non-Goals

**Goals:**
- Subject proposals for the existing A/B test, chosen by the editor, with their origin recorded.
- A copy check on the send page that works without expai, plus an AI review on request.
- Tone help on the edition's fields by reusing expai's field actions and marks.
- No subscriber data in any AI request; every request under expai's switch, permissions, data policy, limits, log.
- Without expai, or with it switched off: no AI control, no error, rule checks unchanged.

**Non-Goals:**
- Changing expai or the kernel; a second provenance mechanism; queued AI jobs; storing review results.
- Writing variant A (the edition's subject) from the send page.
- Layout blocks, queue delivery, GraphQL (own changes).

## Decisions

### D1 Carrying package: cjw_newsletter calls expai
All code, templates, script, settings and docs land in `extension/cjw_newsletter`. The newsletter calls expai through
an adapter, as exp_oe_tiptap does; expai is not changed.
Alternative considered: expai ships a "newsletter part" (field action or panel section). Rejected: the subjects are
not content fields (expai's field actions run in `content/edit` on attributes), the part would need cjw_newsletter's
send form, A/B tables and extension points, and the dependency would point the wrong way (expai is installed on
sites without a newsletter). The tiptap adapter shows the newsletter-side pattern works under all of expai's rules.

### D2 One client seam, one expai implementation
`CjwNewsletterAiClient` (interface): `available(): bool`, `unavailableReason(): string`, `complete( $system, $user,
array $context ): string` where `$context` = `command` (`subjects`|`review`), `object_id`, `version`, `language`.
`CjwNewsletterAiExpaiClient` implements it after `expOETiptapAIExpaiProvider`, in this order: expai available →
`[AiAssistSettings] Enabled` → `expAiGate::switchedOff()` → policy `expai/write` → model (`[AiAssistSettings]
ExpaiModel`, empty = expai's model for the user) and `mayUseModel()` → `expAiWebBudget::assertFits( $alias, 'field' )`
→ `expAiDataPolicy::allowsObject( $editionObject )` → `expAiUsageRecorder` with action `newsletter:<command>` and the
edition's main node. `CjwNewsletterAi::client()` returns the expai client or a `CjwNewsletterAiNullClient` (never
available) when expai is absent — checked with `class_exists( 'expAiConfig' )` and the active extension list, so a site
without expai never loads an expai class. Unit tests use a fake client.

### D3 What a request may contain
`CjwNewsletterAiInput::forEdition( $editionObject, $version, $language, $formatId )` builds the request text from
`CjwNewsletterEdition::getOutputRaw()` only: the subject and the text version (the HTML version converted to text when
the format has no text body), placeholders and conditions untouched, the list's name and the language name. It never
calls `mailFor()`, `CjwNewsletterPlaceholders::values*()` or any subscriber, statistic or segment class. The system
prompt says that `[[…]]` and `#_…_#` tokens are placeholders to keep as they are. A unit test renders an edition with
a fixture subscriber present and asserts that the subscriber's address and name do not occur in the request.
The text is cut at `[AiAssistSettings] MaxInputCharacters` (default 20000, as expai's `MaxFieldLength`); the answer
then says the review covers the start only.

### D4 Endpoint: one JSON view, two commands
`newsletter/ai_assist` (module `newsletter`, policy function `send`, POST only, params none): `Command` =
`subjects`|`review`, `NodeID` (the edition node), `Language` (optional). It loads the edition's current version as the
send page does, refuses when the user may not read the node, and answers JSON `{ok, items, note, error}`. The form
token comes from the send form's `ezxform_token` field (sent as `X-CSRF-Token`). The request is synchronous on
expai's standard lane, like expai's field actions; expai's provider time limit applies.
The send form part draws its controls `hidden`; `design/standard/javascript/cjwnl_ai_assist.js` (plain JavaScript,
loaded with `ezscript_require()`, used by admin4 and standard) shows them, calls the view and draws the result. No
script, no AI controls; the rest of the send page is unchanged.
Alternative considered: a POST back to `newsletter/send` with a new button. Rejected: the send view would need a new
action branch and would re-render the whole form, losing what the editor typed in other parts.

### D5 Proposals: listed, chosen, never overwriting
`subjects` asks for `[AiAssistSettings] ProposalCount` (default 5) proposals as JSON `{subjects: [...]}` (parsed with
expai's `expAiText::extractJson()` when present, else `json_decode`), cleans each (one line, no surrounding quotes, cut
to 255; empty and duplicate ones dropped) and stores them in the session under
`CJWNL_AI_PROPOSALS_<edition object id>` (the last 20 per edition). The script lists them with the label
"AI — check" and a "Use" button. "Use" writes the proposal into the first `CjwNewsletterStatistics[AbSubject][]` input
whose value is empty and ticks `CjwNewsletterStatistics[AbTest]`; with no empty input the button is disabled with the
hint. This follows the rule of `add-ai-field-provenance` D5: AI never replaces what a person wrote; a click aimed at one
field is that person's decision. Nothing is posted that the editor did not put into an input.
Variant A is not touched (non-goal).

### D6 Origin of a variant: one column
`cjwnl_ab_variant.origin` (varchar 10, not null, default `person`; values `person`, `ai`). In `sendFormStored` the
handler `CjwNewsletterAiAssistHooks` reads the session proposals of the edition and sets `origin = ai` on each B, C, …
variant of the new test whose subject is byte-for-byte one of them; then it clears the session entry. The A/B report
shows "AI proposal" next to such variants. Statistics and the winner rule are unchanged.
Schema: `share/db_schema.dba`, the three `sql/*/schema.sql`, and the next upgrade file of the package
(`update/database/{mysql,postgresql,sqlite}/5.1/dbupdate-5.0.0-to-5.1.0.sql`, one `ALTER TABLE … ADD COLUMN`).
Release order of the newsletter changes with schema, set by the owner: `add-newsletter-graphql` 5.0.0, this change
5.1.0, `add-newsletter-layout-editions` 5.2.0 (`add-newsletter-queue-delivery` adds no schema). If 5.0.0 is not
released yet when this change lands, its statement goes into the still unreleased
`5.0/dbupdate-4.3.4-to-5.0.0.sql` instead, and no 5.1 file is created. An existing installation runs the file once per
engine (`doc/upgrade-<x.y>.md`); `cjwNewsletterSchemaTest` applies it.
Alternative considered: no column, link to expai's usage log. Rejected: the log records the request, not which
proposal ended up in the test, and is pruned by expai's retention.

### D7 Rule checks: `CjwNewsletterCopyCheck`
Kernel-free class: `check( array $outputs, array $settings, callable $urlState, ?callable $aiMarks ): Finding[]`.
`$outputs` = per output format the raw subject, HTML and text from `getOutputRaw()` in the list's main language,
`$urlState( $url )` returns `valid|broken|unknown` with `last_checked` (implementation: `eZURL::fetchExactByUrl`),
`$aiMarks` returns the unchecked AI fields (implementation below; `null` without expai). Checks and ids:

| id | finding | setting |
|---|---|---|
| `subject_length` | subject (placeholders counted as written) > recommended | `SubjectRecommendedLength=60` |
| `preheader` | element with the class is missing or longer than recommended; skipped when the class is empty | `PreheaderClass=`, `PreheaderRecommendedLength=100` |
| `unsubscribe_link` | none of `#_hash_unsubscribe_#`, `[[unsubscribe_url]]`, `[[manage_url]]`, `newsletter/unsubscribe/` in a body | — |
| `required_text` | a configured text missing (case-insensitive, in each body) | `RequiredText[]` (empty) |
| `image_alt` | `<img>` without `alt` attribute (`alt=""` is fine) | — |
| `empty_link` | `<a>` with no or empty `href`, or `#` | — |
| `broken_link` | `$urlState` = broken | — |
| `unchecked_link` | `$urlState` = unknown (info level); skipped for placeholders, `mailto:`, `tel:` | — |
| `subject_caps` | letters of the subject mostly capitals | `CapitalsShare=0.6` |
| `subject_exclamation` | more `!` than allowed | `MaxExclamationMarks=1` |
| `image_only` | HTML with images and fewer text characters than the minimum | `MinTextCharacters=200` |
| `unchecked_ai` | a field of the edition or an article with state `ai` | — |

HTML is parsed with `DOMDocument` (errors suppressed, as `parseOutputXmlString` does). `$aiMarks`:
`expAiFieldProvenance::states()` for the edition object and each child article object (current version, main
language), state `ai` → finding with object name and attribute name; only when that class exists.
The send form part `design:newsletter/aiassist/send_form_part.tpl` draws the findings at the top of the send page
(via a template fetch of the handler: `fetch( 'newsletter', 'copy_check', hash( 'node_id', … ) )`, added to
`cjwnewsletterfunctioncollection.php`). Results are computed per page view, not stored.

### D8 Blocking: named checks only
`[CopyCheckSettings] BlockingChecks[]` (empty by default). `sendFormValidate` of `CjwNewsletterAiAssistHooks` runs the
rule checks and returns one error per finding of a listed check; the send view then refuses as it does for every part.
The test send does not pass `sendFormValidate`, so it is never stopped. The AI review never blocks.

### D9 AI review
`review` sends the text of D3 for the chosen language (default the list's main language; offered: the languages the
edition is rendered in, as on the send page) and asks for JSON `{findings: [{kind, passage, suggestion}]}` with
`kind` ∈ `spelling`, `grammar`, `tone`, `spam`, `unclear`; unknown kinds become `unclear`, a passage longer than 200
characters is cut, at most 50 findings are shown. The script draws them under the rule findings, labelled as coming
from the AI service. Nothing is stored; the request is in expai's usage log.

### D10 Tone: one guide, expai's preset
`settings/expai.ini.append.php` of cjw_newsletter adds `[EditPresets] Presets[]=newsletter_tone`,
`[Presets] Class_cjw_newsletter_edition[newsletter_tone]=short_description,description` and
`Class_cjw_newsletter_article[newsletter_tone]=short_description`, and `[FieldAction_preset_newsletter_tone]`
(`Label=Newsletter tone`, `Handler=expAiPromptFieldAction`, `Datatypes[]=eztext`, `Datatypes[]=ezxmltext`,
`Input=none`, `Instruction=` a neutral default: friendly, clear, direct, keep facts, links and placeholders).
That `Instruction` **is** the tone guide: the subject and review requests read it from `expai.ini` (D2 client) and put
it in their system prompt, so a site sets its tone in one place (`settings/override/expai.ini.append.php`). The file is
read only where expai is active; elsewhere it has no effect. The marks come from expai's field actions as for any field.

### D11 Settings
`cjw_newsletter.ini`, in a block of its own (next free `N` number, header line like the others):
`[ExtensionPointSettings] Handlers[]=CjwNewsletterAiAssistHooks`, `SendFormParts[]=design:newsletter/aiassist/
send_form_part.tpl`; `[AiAssistSettings] Enabled=enabled` (AI parts offered when expai is there and switched on; expai's
own switch is off by default), `ExpaiModel=`, `ProposalCount=5`, `MaxInputCharacters=20000`;
`[CopyCheckSettings] Enabled=enabled` and the keys of D7 and D8. All are package defaults in the extension's own
settings; a site changes them in `settings/override/cjw_newsletter.ini.append.php`. Nothing secret.

### D12 Policies
No new policy function. The view and the copy check need `newsletter/send` and read access to the edition node; the
AI commands additionally need expai's `expai/write` and the model permission (`expai/model_use`), checked by the client.

### D13 Tests
- Kernel-free (`extension/cjw_newsletter/tests/`): `cjwNewsletterCopyCheckTest` (each check, each setting, scenarios of
  the copy-check spec), `cjwNewsletterAiInputTest` (placeholders kept, no subscriber data, cut at the limit),
  `cjwNewsletterAiProposalsTest` (cleaning, 255 cap, duplicates, session list of 20, origin matching byte-for-byte),
  `cjwNewsletterAiReviewTest` (parsing, unknown kinds, caps), `cjwNewsletterAiClientTest` (null client without expai:
  `class_exists( …, false )` doubles, never the real expai), `cjwNewsletterAiAssistHooksTest` (blocking only listed
  checks).
- Schema: `cjwNewsletterSchemaTest` learns the new upgrade file.
- Live (`--testsuite cjw_newsletter`): the view refuses GET, a user without `newsletter/send`, and answers
  "not available" without expai; the send page draws the copy check.
- Script: the decisions of the script (which input "Use" fills, when it is disabled, how an answer becomes list items)
  are plain functions on one object, `CjwnlAiAssist`, exported for Node when `module` exists; `node --test
  extension/cjw_newsletter/tests/js/cjwnl_ai_assist.test.mjs` tests them without a DOM and without dependencies (the
  package has no Node setup). The wiring to the page is checked in the browser on the send page (task 6.2).
- Templates: `exptemplatecheck.php --level=compile` on both designs.

## Risks / Trade-offs

- **Long requests in a web request.** A review of a long edition can take tens of seconds; expai's provider time limit
  and `MaxInputCharacters` bound it. Queuing it would need a result store and polling; not worth it for a click the
  editor waits for.
- **Session-based origin.** A proposal used in another browser tab of the same session still counts; a proposal typed
  by hand that happens to match byte-for-byte counts as AI. Both are harmless for a label.
- **Raw output ≠ every subscriber's mail.** Conditions and interest blocks are unresolved, so a check sees all
  conditional parts at once. That is the safe side for a pre-send check.
- **Link state can be stale.** "Broken" is what the link check last saw; the finding names the date.
- **Schema version clash** with other pending newsletter changes; D6 names the rule.

## Migration Plan

Package release with the upgrade file; installations run it once per engine (doc). Nothing changes for a site until
expai is active and switched on (AI parts) — the rule checks appear at once, as warnings only. Installations raise the
`composer.json` constraint once the release exists and run the upgrade file once.

## Open Questions

None open for building. Two points were decided here and are for the maintainer to confirm in the pull request:
- Recurring sends made by schedules do not pass the send form and are not checked (Non-Goal of this change).
- `[AiAssistSettings] Enabled=enabled` (confirmed by the owner) relies on expai's own switch, which is off by default; a
  maintainer who prefers an explicit opt-in sets the package default to `disabled` — one line, no other change.
