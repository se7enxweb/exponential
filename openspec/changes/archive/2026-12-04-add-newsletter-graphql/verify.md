# Verification Report

**Change:** `add-newsletter-graphql`
**Verified at:** 2026-12-03
**Carried by:** se7enxweb/cjw_newsletter pull request #13 (feature/graphql) and the release pull request #17
(release/5.0.0), released as cjw_newsletter 5.0.0 with the update file `update/database/<engine>/5.0/dbupdate-4.3.4-to-5.0.0.*`
(MySQL, PostgreSQL, SQLite, Oracle, SQL Server; JSON for MongoDB). Kernel event kinds: archived change
`add-graphql-package-event-kinds` (#16825).

## 1. Structural validation

- [x] Checked by hand against the rules of `openspec/config.yaml` and
  `doc/eng-us/standards/planned-changes-with-openspec.md` (ticket #16822 named, out of scope stated, behavior-only
  specs with WHEN/THEN scenarios, design, tasks and plan present).
- [ ] `openspec validate add-newsletter-graphql --strict` was not run: the OpenSpec command line tool is not installed
  on the nodes, and fetching it with npx was refused by the permission system of the session.

## 2. Task completion

Every task of groups 1 to 5 and 6.1 is done; 6.2 and 6.3 are this report. Differences from the plan, kept on purpose:

- The live tests are in the package (`cjwNewsletterSignupLiveTest`, `cjwNewsletterGraphQLLiveTest`,
  `cjwNewsletterConsentSchemaTest`, `cjwNewsletterGraphQLHooksTest`) on the kernel's `cjwNewsletterTestCase`, instead of
  new files in the kernel's `tests/tests/extension/cjw_newsletter/`: they change with the package and run in its engine CI.
- An empty consent text takes a translated default text; the shipped default is version 1 with that text. An empty
  version switches the consent off.
- D9 is superseded by #16825, which is in the kernel: confirmed and ended subscriptions are the package's own event kinds
  `newsletter.subscription.confirmed` and `newsletter.unsubscribed` (schema extension `CjwNewsletterGraphQLEventKinds`);
  where the kinds are not registered the kernel's `mutation` event with the names of the plan is written.
- The audit events are named `system.cjw_newsletter.graphql.mutation` and `...mutation.failed`.

## 3. Scenario coverage

| Requirement | Test | Result |
|---|---|---|
| Consent text and version per siteaccess and list | `cjwNewsletterConsentTest` | pass |
| Consent recorded on the subscription and in the consent log | `cjwNewsletterConsentSchemaTest`, `cjwNewsletterSignupLiveTest::testConsentRowCarriesSignupWording` | pass |
| The form checks every field first and answers the same for every address | `cjwNewsletterSignupLiveTest` (form tests) | pass |
| Limits per address and per caller | `cjwNewsletterSignupLimitsTest`, `cjwNewsletterSignupLiveTest::testOverAddressLimitSendsNothing` | pass |
| newsletterLists, newsletterSubscribe, newsletterConfirm, newsletterUnsubscribe on public lists only | `cjwNewsletterGraphQLLiveTest` | pass |
| Guard: the kernel's rules except the refusal of anonymous callers | `cjwNewsletterGraphQLGuardTest` | pass |
| Events of the package's kinds, fallback to `mutation` | `cjwNewsletterGraphQLHooksTest`, `cjwNewsletterGraphQLLiveTest::testConfirmThroughApiIsAPackageEvent` | pass |

## 4. Project checks

| Check | Command | Result |
|---|---|---|
| Package tests, SQLite / MongoDB 7 | `vendor/bin/phpunit extension/cjw_newsletter/tests` | 375 tests, 0 failures each |
| Sign-up live tests | `vendor/bin/phpunit extension/cjw_newsletter/tests/cjwNewsletterSignupLiveTest.php` | 25 tests OK |
| Kernel GraphQL regression | `vendor/bin/phpunit tests/tests/kernel/classes/graphql/` | 138 tests OK, 1 skipped (query budget needs a content database) |
| Engine CI, 7 databases | `.github/workflows/engines.yml` on PR #17, schema check and upgrade check of the 5.0 update file included | all 7 green (run 47081087135; MongoDB after the kernel fixes 5889041460, 25b8e73737, re-run) |
| php -l | every PHP file with PHP 8.0 and 8.5 | 0 errors |
| Templates | `bin/php/eztemplatecheck.php` on `subscribe.tpl`, both `subscription_view.tpl`, the two mail templates | valid |

The minimum kernel for the GraphQL part is Exponential 6.0.15 (README); there is no check in code, as decided.
