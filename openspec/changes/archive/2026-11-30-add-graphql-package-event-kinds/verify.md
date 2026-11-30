# Verification Report

**Change:** `add-graphql-package-event-kinds`
**Verified at:** 2026-11-30
**Commit range:** `6422303b5b..2d4927b90c` on main (the code, tests and documentation of the change)

Written after the implementation; the change is archived once it is merged into main.

## 1. Structural validation

- [x] `openspec validate add-graphql-package-event-kinds --strict` passes (OpenSpec 2.2.0)

## 2. Task completion

- [x] Every tasks.md checkbox of groups 1 to 6.3 is done

| Task | Reason open | Blocks archive |
|---|---|---|
| 6.4 Merge into main | done by the push of this range | no |

Changes to the plan made while reviewing it against the code (recorded in design.md and tasks.md): core events keep
their webhook payload byte for byte (`data` only on package events); the webhook form offers registered namespaces
as check boxes instead of a free text field (no new interface strings to translate); the access rule is the plain
function `expGraphQLSubscriptions::packageEventReadable()`; the subscription enum follows the extensions the schema is
built with (`expGraphQLTypes::eventKinds()`). Found while gating: the listener dropped a whole event when the current
user could not be read (a process without a database); it now writes the event with user 0 and logs a warning.

## 3. Scenario coverage

| Requirement | Scenario | Test | Result |
|---|---|---|---|
| Packages register event kinds | A kind is known while its extension is available; unknown where not available | `expGraphQLEventKindsTest::testAKindIsKnownWhileItsExtensionIsAvailable`; enum in `expGraphQLRealTimeTest::testSubscriptionsFollowPackageKindsWhenAskedFor` (plain builder has no value) | pass |
| Packages register event kinds | The core kinds are unchanged | the existing tests of `expGraphQLRealTimeTest`, `expGraphQLSchemaTest` unchanged and green; core payload has no `data` (`testTheRequestOfADelivery`) | pass |
| Package kinds are namespaced | A valid kind; An invalid kind; Two extensions declare the same kind | `expGraphQLEventKindsTest::testPackageKindPattern`, `testRefusedDeclarationsAndTheirReasons` | pass |
| The enum name of a package kind | Enum and payload names | `expGraphQLEventKindsTest::testEnumNames`; header in `testPackageKindsAreDeliveredOnlyWhereTheyAreNamed` | pass |
| A package emits an event of its kind | With a content object; Without; An unknown kind; Nobody listens | `expGraphQLRealTimeTest::testAPackageEventIsNotedAndWrittenAtTheEndOfTheRequest`, `testAPackageEventDuringAMigration` | pass |
| Fields declared and bounded | An undeclared field is dropped; Data too large | `expGraphQLEventKindsTest::testTheFieldsOfAnEventAreFilteredByTheDeclaration`, `expGraphQLRealTimeTest::testARecordKeepsTheDataOfAPackageEvent` | pass |
| Who may hear an event | Object-bound readable / not readable; Policy-bound limited; Neither object nor policy | `expGraphQLRealTimeTest::testWhoMayHearAnEventOfAPackageKind`; refusal in `testRefusedDeclarationsAndTheirReasons` | pass |
| Webhooks deliver package kinds that are named | Named kind; Namespace; No events named; Kind not registered here; Filters by class or subtree | `expGraphQLRealTimeTest::testAnEndPointIsCheckedWhenItIsRead`, `testPackageKindsAreDeliveredOnlyWhereTheyAreNamed` | pass |
| Subscriptions follow package kinds | Subscribing to a package kind; A package switched off | `expGraphQLRealTimeTest::testSubscriptionsFollowPackageKindsWhenAskedFor` (`kindInSchema()`) | pass |
| The schema hash reflects the event kinds | A package adds a kind | `testSubscriptionsFollowPackageKindsWhenAskedFor` (three hashes differ) | pass |
| Setup and status list the kinds | The webhook form | `expGraphQLSetupTest::testTheWebhookFormOffersAndKeepsPackageKinds`, `testTheStatusListsTheEventKinds`; templates checked with `eztemplatecheck.php` | pass; no browser check of the page |

## 4. Project checks

All runs on the database node, without a database, in a clean tree of `2d4927b90c` (`xsh dev:offload:gates`), cold INI cache.

| Check | Command | Result |
|---|---|---|
| Per-commit gates | `xsh dev:offload:gates 2d4927b90c --base=origin/main -- --fast` | PASS: lint, lint80, js, commits, packagist, manifest, phpcs, phpstan, phpunit-changed (198 test files, among them every file of `tests/tests/kernel/classes/graphql/`) |
| Suite kernel-private | `vendor/bin/phpunit --no-coverage --testsuite kernel-private` | OK, 794 tests, 4430 assertions (2 warnings, 5 skipped, 1 risky) |
| Suite lib | `vendor/bin/phpunit --no-coverage --testsuite lib` | OK, 14325 tests, 240300 assertions (10 skipped, 1 risky) |
| Suite kernel-classes | `vendor/bin/phpunit --no-coverage --testsuite kernel-classes` | 9276 tests, 504163 assertions, 1 failure: `expHelpCommandMemoryLimitTest::testAHigherLimitOrNoneIsKept` (expects `-1`, gets the node's `4999M`), a known environment issue of the database node, unrelated to this change |
| GraphQL tests | `vendor/bin/phpunit --no-coverage tests/tests/kernel/classes/graphql/` | OK, 130 tests, 1404 assertions (1 skipped: the query budget needs a content database) |
| Command contract | `vendor/bin/phpunit --no-coverage tests/tests/kernel/private/classes/commands/expGraphQLCommandContractTest.php` | OK, 4 tests, 150 assertions |
| Help | `expHelpTranslatedDocumentationTest`, `expHelpExamplesGeneratorTest`, `expI18nTranslationWavesTest` | OK |
| Generated pages | `./console exp:help:examples --check` and `--check --language=ger-de` | no graphql page differs |
| Templates | `php bin/php/eztemplatecheck.php` on both `graphql/playground.tpl` | valid |
| php -l | every changed PHP file (gate lint, lint80) | PASS |

## 5. Platform matrix

No database table, no search engine: the journal stays files. Not applicable.
