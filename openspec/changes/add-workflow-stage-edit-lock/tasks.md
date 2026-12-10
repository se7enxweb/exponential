# Tasks

Requires `add-workflow-review-options` (reviewer edits, `expWorkflowTaskLogic::approversFor()`) and
`fix-workflow-security-hardening` in the tree. Test layout as in `add-workflow-definitions/tasks.md`:
`U <Name>Test` = `vendor/bin/phpunit --no-coverage --fail-on-risky --fail-on-warning --bootstrap extension/expworkflow/tests/phpunit/bootstrap.php extension/expworkflow/tests/phpunit/unit/<Name>Test.php`;
`DB <Name>Test` = `EXP_TEST_DB_USER=… EXP_TEST_DB_PASSWORD=… vendor/bin/phpunit --no-coverage --group database --testsuite expworkflow --filter <Name>Test`
(a skip for a missing test account is not a pass). No check runs a `bin/php` script against a site database.

## 1. Definition and rule

- [x] 1.1 Check that the dependencies are in the tree and that `content/edit/access` and `ezpContentLimitationHandler` exist (`git log`, `grep`). Check: the two greps find `filterEditAccess` and the interface
- [x] 1.2 Add `edit` to the stage reading of `expWorkflowDefinition` and the validator findings `invalid_edit`, `edit_assignees_empty`, `edit_conflicts_reviewer_edit` (D1, D5, D6); list them in `doc/index.md` (findings table). Check: `U expWorkflowValidatorTest` passes with the scenarios of the definition spec (unknown value, assignees without assignees, old definition valid) and the conflict case; `U expWorkflowDocsTest` passes with a case: the three keys appear in `doc/index.md`
- [x] 1.3 Implement `expWorkflowEditLockRule::allows()` on arrays (D1, D2). Check: `U expWorkflowEditLockRuleTest` passes for each value (`anyone`, `author`, `assignees` with group members and chosen reviewers, `nobody`), no stage, and "never grants"

## 2. Enforcement

- [x] 2.1 Add the listener `content/edit/access` (D2) and register it in `settings/site.ini.append.php`. Check: `DB expWorkflowEditLockTest` passes: Scenario: Nobody edits in legal check, Scenario: Only assignees edit in review, Scenario: Roles still count, Scenario: No instance, Scenario: Direct address (the edit view refuses), a draft creation for published content refused
- [x] 2.2 Add the gate row of D4 (`edit_locked`, system user exempt) to `expWorkflowGateDecision` and `expWorkflowGateType`. Check: `U expWorkflowGateDecisionTest` passes with the new row; `DB expWorkflowEditLockTest` passes Scenario: Publish of an old draft (draft remains, history note) and the approved publish by the system user is not refused
- [x] 2.3 Keep the filter cheap: one indexed query per check, no cache, no lookup beyond it for content without an instance. Check: `DB expWorkflowEditLockTest` counts the queries of ten edit checks on content without an instance (zero extra after the first) and the result is recorded in the test docblock
- [x] 2.4 Check the reviewer edit with the lock on. Check: `DB expWorkflowReviewerEditTest` passes with a case for `edit: assignees` plus `reviewers_may_edit` (Scenario: Reviewer corrects through the copy)
- [x] 2.5 Document the rule, its narrowing-only semantics, the publish row and the kernel hooks used in `doc/index.md` (new section "Edit lock") and `doc/invariants.md` (invariants: filter never grants; system user exempt; no kernel change). Check: `U expWorkflowDocsTest` passes with a case: `edit: nobody` and `content/edit/access` appear in the section

## 3. Policy limitation

- [x] 3.1 Add `expWorkflowPolicy::stages()`, the `module/functionlist` listener and `expWorkflowStageLimitation` with `checkAccess()` and `permissionSQL()` (D3); register the handler in `[RoleSettings] LimitationHandlers[]`. Check: `U expWorkflowStageLimitationTest` passes (value list from published definitions, removed stage matches nothing, SQL is a self-contained condition); `DB expWorkflowStageLimitationTest` passes Scenario: Cross-workflow role, Scenario: Content without an instance, and an editable-list fetch with and without the limitation
- [x] 3.2 Document the limitation, its relation to the State limitation, and the combine-with-a-policy-for-unbound-content advice in `doc/index.md` and `USAGE.md`. Check: `U expWorkflowDocsTest` passes with a case: `Workflow stage` appears in both

## 4. Editor, tab and texts

- [x] 4.1 Add the radio group to the stage panel and the lock mark on the box; `toDefinition()` drops `anyone` (D6). Check: `U expWorkflowEditorConfigTest` and the node tests of the editor scripts pass with Scenario: Choose nobody and Scenario: Back to default; `U expWorkflowDesignTest` passes for the templates (no inline style, no `<select>`)
- [x] 4.2 Add the Workflow tab line. Check: `U expWorkflowDesignTest` passes with a case for Scenario: Tab text
- [x] 4.3 Add translations (`ger-DE`) for finding texts, editor labels, tab line and the refusal note `edit_locked`. Check: the catalogue guard test of the extension passes
- [x] 4.4 Run the extension suites and the lint. Check: the unit suite of expworkflow (step "Run the expworkflow unit tests" of `.github/workflows/phpunit.yml`) passes; `openspec/bin/ref --check` reports 0 errors

## Workflow follow-up

- Decide the open questions in design.md.
