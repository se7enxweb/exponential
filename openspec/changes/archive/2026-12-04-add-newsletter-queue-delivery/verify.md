# Verification Report

**Change:** `add-newsletter-queue-delivery`
**Verified at:** 2026-12-03
**Carried by:** se7enxweb/cjw_newsletter pull request #15 (feature/queue-delivery) and the release pull request #17
(release/5.0.0), released as cjw_newsletter 5.0.0; kernel test updates on main ffa3cb78a0 and 2144d8344d.

Written after the implementation; the change is archived with the kernel landing that requires the release.

## 1. Structural validation

- [x] Checked by hand against the rules of `openspec/config.yaml` and
  `doc/eng-us/standards/planned-changes-with-openspec.md`: proposal names the ticket (#16821) and what is out of scope;
  the specs hold behavior only, every requirement has at least one WHEN/THEN scenario; design, tasks and plan exist.
- [ ] `openspec validate add-newsletter-queue-delivery --strict` was not run: the OpenSpec command line tool is not
  installed on the nodes, and fetching it with npx was refused by the permission system of the session.

## 2. Task completion

Every task of groups 1 to 5 is done (code and tests in the package; checked task by task against the code of
release/5.0.0). Group 6:

| Task | State |
|---|---|
| 6.1 NL, NLDB, LINT, REF, verify.md | done: this report (section 4) |
| 6.2 package branch, PR, archive | done: PR #15 merged, PR #17 merged, release 5.0.0, archived with the kernel landing |

Differences from the plan, kept on purpose:
- The database tests of the claims (`cjwNewsletterSendItemClaimDbTest`, `cjwNewsletterDeliverSendHandlerTest`,
  `cjwNewsletterSendUnknownViewTest`, `cjwNewsletterQueueDispatchLiveTest`) are live tests on an installed site
  (the kernel's `cjwNewsletterTestCase` with throwaway rows) instead of `ezpDatabaseTestCase`: the engine CI installs a
  site on each of seven databases and runs them there.
- A scheduled send is queued with the key `cjwnl-create:at:<timestamp>`; the minute key is used for series steps only.
- The dashboard has a block "Queue delivery"; the bridge interface has `withLock()` and `countsByState()` as well.
- No unit test of `CjwNewsletterSystemMailHandler::run()`'s "no longer pending" path; it is covered by the live
  hand-off tests only.

## 3. Scenario coverage

| Requirement | Test | Result |
|---|---|---|
| Off by default; on only with expqueue and its tables | `cjwNewsletterQueueDeliveryAvailabilityTest` | pass |
| One delivery job per send, a dead job is not replaced | `cjwNewsletterQueueEnsureDeliveryTest`, `cjwNewsletterQueueDispatchTest` | pass |
| At most once: claims, disjoint batches, guarded writes | `cjwNewsletterSendItemClaimDbTest` | pass (7 engines, CI) |
| Unknown outcome after the claim timeout, send again / close | `cjwNewsletterSendItemClaimDbTest::testStaleClaimsBecomeUnknownAndAreResolved`, `cjwNewsletterSendUnknownViewTest`, `cjwNewsletterQueueCommandTest` | pass |
| Batches, rate limits, pauses, retries through the job | `cjwNewsletterDeliverDeferTest`, `cjwNewsletterDeliverSendHandlerTest` | pass |
| The cron with queue delivery in effect sends nothing | `cjwNewsletterQueueDispatchLiveTest` | pass |
| System mails retried by a job | `cjwNewsletterSystemMailHandoffTest` | pass |
| The send statistic shows the delivery state | `cjwNewsletterQueueSendStateTemplateTest`, `cjwNewsletterAdmin4Test` (A4-08) | pass |

## 4. Project checks

| Check | Command | Result |
|---|---|---|
| Package tests, SQLite | `vendor/bin/phpunit extension/cjw_newsletter/tests` in a kernel tree (main) with an installed SQLite site | 375 tests, 0 failures, 3 skipped (no fake IMAP server in the installed expcomponents-mail) |
| Package tests, MongoDB 7 | same, MongoDB site | 375 tests, 0 failures, 3 skipped |
| Live suite, SQLite | `EXP_TEST_SITEACCESS=admin vendor/bin/phpunit --testsuite cjw_newsletter` | 505 tests, 0 failures after the kernel test updates |
| Live suite, MongoDB 7 | same | 505 tests, 0 failures with the kernel fixes 5889041460 and 25b8e73737 |
| Engine CI, 7 databases | `.github/workflows/engines.yml` on PR #17 (SQLite, PostgreSQL 17, MongoDB 7, MariaDB 11.8, MySQL 8.0, Oracle Free 23, SQL Server 2022: install, tables, schema check, upgrade check from the baseline and 4.3.6, package tests, live suite) | all 7 green (run 47081087135; MongoDB after the kernel fixes 5889041460, 25b8e73737, re-run) |
| php -l | every PHP file of the package with PHP 8.0 and PHP 8.5 | 384 files, 0 errors |
| Templates | `bin/php/eztemplatecheck.php` on the 11 changed templates (standard and admin4) | all valid |
| Kernel gates | `xsh dev:offload:gates ffa3cb78a0 --base=origin/main -- --fast` (live test updates) | PASS |

Defects found and fixed while verifying (release/5.0.0): an "Array to string conversion" warning in the mailbox
item view (the bounce classification is a list); the bounce count of a send was text on databases other than SQLite;
the user and blacklist lists did not count on MongoDB; a second eznewsletter migration run took everything over again
on MongoDB; an edition that renders nothing did not stop a send with claims. The kernel's live tests were brought in
line with cjw_newsletter 4.3 (admin4 markup, the bounce code of the single classification, ids as numbers, the
siteaccess, language and root folder of the site under test).
