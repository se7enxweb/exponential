# Tasks

Places and abbreviations (every task names its place):

- **WORKTREE** = a separate worktree, e.g. `../exponential-add-newsletter-queue-delivery` (branch
  `change/add-newsletter-queue-delivery` from `main`; fresh worktree: a real `vendor/` from `composer install`, no
  symlink to another checkout, then `php bin/php/ezpgenerateautoloads.php -e`)
- **PKG** = the package clone of `se7enxweb/cjw_newsletter` the same diff goes to once the change is applied here
  (the developer's fork of it); not touched before group 6
- **NL** = `cd WORKTREE && rm -f var/cache/ini/*.php && vendor/bin/phpunit --no-coverage extension/cjw_newsletter/tests/<File>.php`
  (root bootstrap, as the newsletter's existing tests run; they are not in tests.yml)
- **NLDB** = `cd WORKTREE && rm -f var/cache/ini/*.php && EXP_TEST_DB_USER=<account> EXP_TEST_DB_PASSWORD=… vendor/bin/phpunit
  --no-coverage --group database extension/cjw_newsletter/tests/<File>.php` (throwaway database; skipped, not green,
  without the account — a skip is not a pass)
- **LINT** = `cd WORKTREE && git diff --name-only --diff-filter=AM main -- '*.php' | xargs -n1 php -l` (every new or changed PHP file)
- **REF** = `cd WORKTREE && openspec validate add-newsletter-queue-delivery --strict` (valid)

Code is meant for upstream: self-contained comments without decision IDs or ticket numbers; the copyright head of
the neighbouring newsletter files; English `Added:`/`Fixed:`/`Updated:` commits without change name or ticket.
Test addresses only `example.org`/`example.net`/`example.invalid`.

## 1. Availability and the queue bridge

- [x] 1.1 `[QueueDeliverySettings]` in `cjw_newsletter.ini` (`QueueDelivery`, `EditionClass`, `SeriesClass`,
      `CreateClass`, `ClaimTimeout`) and `CjwNewsletterQueueDelivery::inEffect()` / `reason()` (D2); unit test
      `cjwNewsletterQueueDeliveryAvailabilityTest` (off, on without expqueue active, on without tables, on).
- [x] 1.2 Interface `CjwNewsletterQueue`, implementation `CjwNewsletterExpQueue`, test fake (D1);
      `settings/expqueue.ini.append.php` with the three job types and the transport resources (D3, D5); autoloads.
- [x] 1.3 `ensureDelivery()` under the dispatcher lock with `external_ref` (D4); unit test
      `cjwNewsletterQueueEnsureDeliveryTest` (none active → one job; active → none; done → new job; dead → none).

## 2. The claim and the item states

- [x] 2.1 `STATUS_SENDING`, `STATUS_UNKNOWN`; claim and guarded writes in `CjwNewsletterDeliverability` (D7);
      `startBatch( $send, $cli, $always )` (D6); database test `cjwNewsletterSendItemClaimDbTest`.
- [x] 2.2 Stale claims → unknown; `getSendItemsStatistic()` with `items_sending`/`items_unknown`; the finishing rule;
      same database test, plus a unit test that the 4.3 figures are unchanged without the new states.
- [x] 2.3 `CjwNewsletterRunner::processSend()` extracted from `doQueueProcess()` with claims when
      `QueueDelivery=enabled`; the existing newsletter tests stay green (NL over `extension/cjw_newsletter/tests/`).

## 3. The handlers

- [x] 3.1 `CjwNewsletterDeliverSendHandler` and the pure defer computation (D4); unit test
      `cjwNewsletterDeliverDeferTest`, handler test `cjwNewsletterDeliverSendHandlerTest` (file transport).
- [x] 3.2 `CjwNewsletterQueueCreateHandler` (D3); handler test (runs `queueCreate()` once, a held lock → `defer( 30 )`).
- [x] 3.3 `CjwNewsletterSystemMailHandler` and the hand-off in `sendSubcriptionMail()` (D9); unit test
      `cjwNewsletterSystemMailHandoffTest` (temporary → queued without address; permanent → not queued; off → as before).

## 4. Hooks and the cron path

- [x] 4.1 `CjwNewsletterQueueDeliveryHooks` (D10) in its own `[ExtensionPointSettings]` block after the series block;
      unit test `cjwNewsletterQueueDeliveryHooksTest` (send now, scheduled, series step due at entry, bulk, not in effect).
- [x] 4.2 `doQueueProcess()` dispatch mode (D8): no mail sent, `queueProcessBefore` still called, dead job → nothing;
      unit test `cjwNewsletterQueueDispatchTest`. How it reaches a server: no new cronjob part, no new table; the INI
      switch and an expqueue worker (`doc/queue-delivery.md`).

## 5. Admin, console, documentation

- [x] 5.1 `design:newsletter/queue/send_state.tpl` in design/standard and design/admin4, included in the send
      statistic; view `newsletter/send_unknown` (policy `newsletter/send`, form token, audit event) (D11);
      `cjwNewsletterAdmin4Test` extended, template test for the standard design.
- [x] 5.2 `ext:cjw_newsletter:queue --unknown` and `--resolve-unknown=<id> --action=resend|close` (D11); test of the
      option parsing and the resolution.
- [x] 5.3 `doc/queue-delivery.md` (switch, workers, classes, resources and the overshoot, unknown items, fallback),
      `doc/deliverability.md` cross-reference, README, CHANGELOG (`Unreleased`), upgrade note on status values 2 and 3;
      translations of the new strings (ger-DE at least, the others through the package's translation round).

## 6. Verify and carry to the package

- [x] 6.1 NL over `extension/cjw_newsletter/tests/`, NLDB for the database tests, LINT, REF; write `verify.md`.
- [x] 6.2 Same diff to PKG on a branch, package tests there, PR to `se7enxweb/cjw_newsletter`; archive this change
      once `composer.json` here requires the release that carries it.
