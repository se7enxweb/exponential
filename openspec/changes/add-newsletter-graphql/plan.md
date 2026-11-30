# add-newsletter-graphql Implementation Plan

> Implement this plan task by task, in order. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Newsletter sign-up, confirm and unsubscribe on the kernel's GraphQL API for headless front ends, anonymous and
without address enumeration, with the consent text and version recorded on the API and the HTML form alike, and
subscription events on the existing webhooks and subscriptions.

**Architecture:** One sign-up service (`CjwNewsletterSignup`) serves the HTML form and the API; a schema extension of
the package adds one query and three mutations behind an own guard that mirrors the kernel's mutation rules minus the
anonymous one; consent comes from INI and is recorded in the kernel's consent log and two new subscription columns;
an extension-point handler writes `mutation` events to the kernel's event journal.

**Tech Stack:** PHP 8.1–8.5, Exponential 6 kernel (GraphQL API with `webonyx/graphql-php` 15, mutation extensions since
6.0.15, e-mail preferences), `cjw_newsletter` 4.3.x, PHPUnit 13.

**Spec:** `specs/newsletter/graphql-api/spec.md`, `specs/newsletter/signup-consent/spec.md` and `design.md` in this
change directory; they win over this plan.

## Global Constraints

- All code in `extension/cjw_newsletter` (package `se7enxweb/cjw_newsletter`); **no edit in `lib/` or `kernel/`**.
- Upstream code: comments self-contained, English, **no decision IDs, no ticket numbers** (proposal: meant for
  upstream); no siteaccess, customer or installation detail in code, tests, docs or commit messages.
- Kernel interfaces used as they are: `expGraphQLSchemaExtension`, `expGraphQLMutationExtension`,
  `expGraphQLMutations::enabled()` / `::WRITE_SCOPE`, `expGraphQLRateLimiter::directoryOf()` / `->hit()`,
  `expGraphQLEventListener::mutation()`, `expConsentLog`, `expConsentContext::fromRequest( 'signup', … )`.
- Every kernel class is optional at runtime: `class_exists()` / `interface_exists()` before use; without it the
  feature it serves is off, nothing fails (except D1's documented class load on a pre-6.0.15 kernel with GraphQL).
- Never log, audit or put into an event the address, names or a hash; rate identities for addresses are
  `cjwnl-address:` + `hash( 'sha256', strtolower( trim( $email ) ) )`.
- Defaults (`cjw_newsletter.ini [GraphQLSettings]`): `PublicListList[]` empty, `ConfirmUrl=` empty,
  `SubscribeLimitPerClient=10`, `SubscribeLimitPerClientWindow=3600`, `SubscribeLimitPerAddress=3`,
  `SubscribeLimitPerAddressWindow=86400`, `HashLimitPerClient=30`, `HashLimitPerClientWindow=3600`.
  `[ConsentSettings] Version=`, `Text=`, `ListVersion[]`, `ListText[]` empty.
- Status values: subscribe `ACCEPTED` | `SUBSCRIBED`; confirm `CONFIRMED`; unsubscribe `UNSUBSCRIBED`; event names
  `newsletterSubscriptionConfirmed`, `newsletterUnsubscribed`; audit `newsletter.graphql.mutation` and
  `newsletter.graphql.mutation.failed`; schema extension `name()` = `cjw_newsletter/1`.
- Tests never write to a site database: unit tests in `extension/cjw_newsletter/tests/` (no database), live tests in
  `tests/tests/extension/cjw_newsletter/` on `cjwNewsletterTestCase` (throwaway `nltest-*@example.invalid` data);
  live runs need `EXP_TEST_DB_USER`/`EXP_TEST_DB_PASSWORD`, otherwise they are skipped — a skipped run is not a pass.
- GraphQL tests skip without the library like `expMigrationGraphQLExtensionTest::setUpBeforeClass()` (fail under `CI`).
- After any INI change: `rm -f var/cache/ini/*.php` and `php bin/php/ezcache.php --clear-all` per siteaccess VarDir.
- Commits with explicit paths; English message.

Run lines used below:
- UNIT `php vendor/bin/phpunit --no-coverage extension/cjw_newsletter/tests/<File>.php`
- LIVE `php vendor/bin/phpunit --no-coverage --testsuite cjw_newsletter --filter <Class>`
- SCHEMA `php vendor/bin/phpunit --no-coverage tests/tests/extension/cjw_newsletter/cjwNewsletterSchemaTest.php`

## Review Focus

1. **A known address with changed input** (other list, new name, interests): nothing of the person changes, and the
   answer equals a new address's — test `testKnownAddressChangesNothing` in 2.4.
2. **Address case and whitespace** (`Known@Example.org `): treated as the stored `known@example.org` for lookup and
   for the address limit — test `testAddressIsMatchedCaseInsensitively` in 2.4.
3. **A list that is public but unreadable for the caller** (content/read limited by section): not listed and refused
   on subscribe — test `testPublicButUnreadableListIsRefused` in 3.5.
4. **`ConfirmUrl` without `{hash}` or with `http:`**: ignored, the mail links to the site, a warning is logged — test
   `testInvalidConfirmUrlFallsBackToSite` in 3.5.
5. **Mutations sent in one request with an over-limit one in between**: the earlier mutations keep their answers, the
   over-limit one is `RATE_LIMITED`, nothing of it stored — test `testRateLimitedMutationLeavesOthers` in 3.5.

---

## Task 1.1: Consent settings

**Files:**
- Modify: `extension/cjw_newsletter/settings/cjw_newsletter.ini` (new section `[ConsentSettings]`, commented)
- Create: `extension/cjw_newsletter/classes/signup/cjwnewsletterconsent.php`
- Test: `extension/cjw_newsletter/tests/cjwNewsletterConsentTest.php`

**Interfaces:**
- Produces: `CjwNewsletterConsent::forList( int $listObjectId, eZINI $ini = null ): ?array` → `array( 'version' => string, 'text' => string )` or null;
  `CjwNewsletterConsent::wording( array $consent, string $channel ): string` → `<text> [consent version <v>, <channel>]`

- [ ] **Step 1: Write the failing test** — `testSiteaccessTextApplies` (Version `2026-11`, Text `T1` → `forList(5)` = `['version'=>'2026-11','text'=>'T1']`),
      `testListTextWins` (`ListVersion[7]=b-1`, `ListText[7]=T2` → `forList(7)` = `b-1`/`T2`, `forList(5)` = `2026-11`/`T1`),
      `testNothingConfiguredIsNull` (empty → null), `testVersionWithoutTextIsNull`,
      `testWording` (`wording(['version'=>'2026-11','text'=>'T1'],'graphql')` = `'T1 [consent version 2026-11, graphql]'`); INI from a fixture `eZINI` instance.
- [ ] **Step 2: Run** UNIT `cjwNewsletterConsentTest` — Expected: FAIL, class not found
- [ ] **Step 3: Implement** `forList()` / `wording()`; list values win only when both list keys are set
- [ ] **Step 4: Run** UNIT — Expected: PASS
- [ ] **Step 5: Commit** `Added: consent text and version per siteaccess and list for newsletter sign-ups`

## Task 1.2: Subscription columns

**Files:**
- Modify: `extension/cjw_newsletter/sql/mysql/schema.sql`, `sql/postgresql/schema.sql`, `sql/sqlite/schema.sql` (table `cjwnl_subscription`)
- Create: `extension/cjw_newsletter/update/database/{mysql,postgresql,sqlite}/5.0/dbupdate-4.3.4-to-5.0.0.sql`
- Modify: `extension/cjw_newsletter/classes/cjwnewslettersubscription.php` (`definition()` fields `consent_version`, `consent_channel`, string, default `''`)
- Modify: `extension/cjw_newsletter/share/db_schema.dba` (if the schema test compares it)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterSchemaTest.php`

**Interfaces:**
- Produces: `cjwnl_subscription.consent_version varchar(64) NOT NULL DEFAULT ''`, `consent_channel varchar(16) NOT NULL DEFAULT ''`; persistent attributes of the same names

- [ ] **Step 1: Write the failing test** — extend `cjwNewsletterSchemaTest`: both columns in every `schema.sql`, in every
      `5.0/dbupdate-4.3.4-to-5.0.0.sql` as `ALTER TABLE cjwnl_subscription ADD COLUMN …`, and in `definition()`
- [ ] **Step 2: Run** SCHEMA — Expected: FAIL on the missing columns
- [ ] **Step 3: Implement** the SQL (MySQL/SQLite `varchar(64) NOT NULL DEFAULT ''`; PostgreSQL `character varying(64) DEFAULT ''::character varying NOT NULL`) and the definition
- [ ] **Step 4: Run** SCHEMA — Expected: PASS (the live part may skip without a database grant; say so in verify.md)
- [ ] **Step 5: Commit** `Added: consent version and channel on newsletter subscriptions`

## Task 1.3: Consent context of a sign-up

**Files:**
- Modify: `extension/cjw_newsletter/classes/cjwnewslettermailpreferences.php` (`withSignupConsent()`, `subscriptionChanged()` pending branch)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterSignupConsentTest.php`

**Interfaces:**
- Consumes: `CjwNewsletterConsent::wording()` (1.1)
- Produces: `CjwNewsletterMailPreferences::withSignupConsent( string $wording, callable $create ): mixed` — runs `$create`, the `pending` rows written meanwhile have source `signup` and `$wording`; returns `$create()`'s value

- [ ] **Step 1: Write the failing test** (live) — `testPendingRowCarriesSignupWording`: inside `withSignupConsent( 'T1 [consent version 2026-11, form]', … )` create a pending
      subscription for `nltest-consent@example.invalid`; the newest `expConsentLog` row for it has `action` `pending`, `source` `signup`, `wording` exactly that string;
      `testOutsideScopeUnchanged`: a pending subscription created without the scope has source `bridge` and the system text; `testScopeEndsOnException`
- [ ] **Step 2: Run** LIVE `cjwNewsletterSignupConsentTest` — Expected: FAIL, method not found
- [ ] **Step 3: Implement** a static context set in `try` / reset in `finally`; `subscriptionChanged()` uses it only for `$kind === 'pending'`
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: the consent log row of a newsletter sign-up records the text shown and its version`

## Task 1.4: Consent in the subscription view

**Files:**
- Modify: `extension/cjw_newsletter/design/standard/templates/newsletter/subscription_view.tpl`, `design/admin4/templates/newsletter/subscription_view.tpl`
- Modify: `extension/cjw_newsletter/translations/*/translation.ts` (context `cjw_newsletter/subscription_view`, string `Consent`)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterAdminViewsTest.php`

- [ ] **Step 1: Write the failing test** — `testSubscriptionViewShowsConsent`: a subscription with `consent_version` `2026-11`, `consent_channel` `graphql` renders `2026-11` and `graphql`; one without shows no consent line
- [ ] **Step 2: Run** LIVE `cjwNewsletterAdminViewsTest` — Expected: FAIL
- [ ] **Step 3: Implement** one line "Consent: <version> (<channel>)", values `|wash`
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: the subscription view shows the consent version and channel`

## Task 1.5: Documentation of the consent part

**Files:**
- Modify: `extension/cjw_newsletter/README.md` (section "Consent text and version"; upgrade note: the 5.0.0 update script runs once before the release is used, like 4.3.4)

- [ ] **Step 1:** Write the README section: settings with an example, what is recorded where, "raise `Version` whenever `Text` changes", without the kernel's e-mail preferences only the columns are written
- [ ] **Step 2:** Add the upgrade note next to the 4.3.4 one
- [ ] **Step 3: Commit** `Documented: newsletter consent text and version`

## Task 2.1: Sign-up service

**Files:**
- Create: `extension/cjw_newsletter/classes/signup/cjwnewslettersignup.php`
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterSignupTest.php`

**Interfaces:**
- Consumes: `CjwNewsletterConsent` (1.1), `withSignupConsent()` (1.3)
- Produces: `CjwNewsletterSignup::__construct( string $channel /* 'form'|'graphql' */, ?CjwNewsletterSignupLimits $limits = null )`;
  `->subscribe( array $input, ?eZUser $user, array $allowedListIds, string $confirmUrl = '' ): array`
  → `array( 'status' => 'ACCEPTED'|'SUBSCRIBED'|null, 'errors' => array( field => message ) )`;
  `$input` keys: `email`, `lists` (`array( listId => outputFormatIds[] )`), `consent_version`, `interest_ids`, `salutation`, `first_name`, `last_name`, `consent_ticked` (form only)

- [ ] **Step 1: Write the failing tests** (live) — `testNewAddressPendingAndOptInMail` (pending subscription to list A, one opt-in mail in the file transport, `ACCEPTED`, columns `2026-11`/`form`);
      `testOwnAccountAddressConfirmedWithoutMail` (`SUBSCRIBED`, no mail); `testKnownAddressChangesNothing` (confirmed subscriber of A, input list B + new first name → `ACCEPTED`, information mail, no subscription to B, name unchanged);
      `testBlacklistedGetsNoMail` (`ACCEPTED`, no mail); `testInputErrorsBeforeLookup` (known address, no list → errors has `list_array`, no mail);
      `testListNotAllowed`, `testInterestNotOffered`, `testOutputFormatNotOffered`, `testStaleConsentVersion` (each: error naming the value, nothing stored, no mail);
      `testAddressIsMatchedCaseInsensitively`
- [ ] **Step 2: Run** LIVE `cjwNewsletterSignupTest` — Expected: FAIL, class not found
- [ ] **Step 3: Implement** in the order of design D4 (check all, then lookup); create through `CjwNewsletterSubscription::createSubscriptionByArray( …, STATUS_PENDING, true, 'subscribe' )` inside `withSignupConsent()`, then set `consent_version`/`consent_channel` and `store()`; interests with `CjwNewsletterInterests::setForUser( $userId, $wanted, $offered )`; suppressed = `expMailSuppression` says so (when the class exists)
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: one newsletter sign-up service that checks before it looks up the address`

## Task 2.2: Address limit

**Files:**
- Create: `extension/cjw_newsletter/classes/signup/cjwnewslettersignuplimits.php`
- Modify: `extension/cjw_newsletter/settings/cjw_newsletter.ini` (`[GraphQLSettings]` limit keys with the defaults of Global Constraints)
- Test: `extension/cjw_newsletter/tests/cjwNewsletterSignupLimitsTest.php`

**Interfaces:**
- Produces: `CjwNewsletterSignupLimits::__construct( ?expGraphQLRateLimiter $limiter, array $settings )`;
  `->addressAllowed( string $email ): bool`; `->clientHit( string $identity, string $kind /* 'subscribe'|'hash' */ ): array` (the limiter's `hit()` answer);
  `static fromSettings(): self` (null limiter when the kernel class is missing → everything allowed)

- [ ] **Step 1: Write the failing test** — temp directory limiter: `testFourthMailForAddressIsRefused` (limit 3/86400: three `true`, fourth `false`); `testAddressKeyIsHashed` (no file name or content contains the address);
      `testCaseAndSpaceSameCounter`; `testZeroSwitchesOff`; `testNoLimiterAllowsAll`; `testClientLimit` (10 then refused, `reset` > 0)
- [ ] **Step 2: Run** UNIT `cjwNewsletterSignupLimitsTest` — Expected: FAIL
- [ ] **Step 3: Implement**; wire into `CjwNewsletterSignup` so `addressAllowed()` is asked only right before a mail would be sent (silent: still `ACCEPTED`)
- [ ] **Step 4: Run** UNIT and LIVE `cjwNewsletterSignupTest` (add `testOverAddressLimitSendsNothing`) — Expected: PASS
- [ ] **Step 5: Commit** `Added: a per-address limit on newsletter sign-up mails`

## Task 2.3: The HTML form uses the service

**Files:**
- Modify: `extension/cjw_newsletter/classes/runnable/views/newsletter/subscribe.php`
- Modify: `extension/cjw_newsletter/design/standard/templates/newsletter/subscribe.tpl` (consent text `|wash`, checkbox `Subscription_ConsentTicked`, hidden `Subscription_ConsentVersion`; one per applicable version when lists differ)
- Modify: translations (`cjw_newsletter/subscription`: "You must agree to the consent text.", "The consent text has changed. Please read it again.")
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterViewsTest.php`

- [ ] **Step 1: Write the failing tests** — `testFormShowsConsentAndRequiresTick`, `testFormRefusesStaleVersion`, `testFormWithoutConsentAsBefore` (no box, sign-up works), `testFormKnownAddressGetsSameWarnings`
- [ ] **Step 2: Run** LIVE `cjwNewsletterViewsTest` — Expected: FAIL
- [ ] **Step 3: Implement**: the view builds `$input` from POST, calls `CjwNewsletterSignup( 'form' )`, maps errors to `$warningArr`, keeps the templates and `subscribeValidate`/`subscribeInput` of the feature areas
- [ ] **Step 4: Run** LIVE `cjwNewsletterViewsTest` and `cjwNewsletterSubscriptionTest` — Expected: PASS, no former test changed
- [ ] **Step 5: Commit** `Changed: the newsletter form shows the consent text and checks its fields before it looks up the address`

## Task 2.4: Form tests of the service paths

Covered by 2.1–2.3 tests; this task adds what remains of the spec "signup-consent": `testKnownAddressNoConsentRow` (no consent row for a known address) in `cjwNewsletterSignupConsentTest`.

- [ ] **Step 1:** Write `testKnownAddressNoConsentRow`; **Step 2:** run LIVE, expect FAIL only if 2.1 wrote a row; **Step 3:** fix; **Step 4:** PASS; **Step 5:** commit `Tested: no consent row for a known address`

## Task 2.5: README for the form

- [ ] **Step 1:** README: the consent box of the form, the address limit and its settings; **Step 2:** commit `Documented: newsletter form consent and address limit`

## Task 3.1: Schema extension with the public lists

**Files:**
- Create: `extension/cjw_newsletter/settings/graphql.ini.append.php` (`[GraphQLSettings] SchemaExtensionList[]=CjwNewsletterGraphQLExtension`)
- Create: `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlextension.php`
- Modify: `extension/cjw_newsletter/settings/cjw_newsletter.ini` (`[GraphQLSettings] PublicListList[]`, `ConfirmUrl=`)
- Run: `php bin/php/ezpgenerateautoloads.php -e`
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterGraphQLTest.php` (harness as `expMigrationGraphQLExtensionTest::query()`, with an anonymous `eZUser` and `AUTH_ANONYMOUS`)

**Interfaces:**
- Produces: GraphQL types and fields of design D11; `CjwNewsletterGraphQLExtension::publicLists( expGraphQLContext $ctx ): CjwNewsletterList[]`

- [ ] **Step 1: Write the failing tests** — `testNoPublicListNoSchema` (introspection has no `newsletterLists`); `testPublicListAnswered` (A public with consent: `{ newsletterLists { id name description outputFormats { id name } interests { id name } consent { version text } } }` = A only);
      `testNoSubscribePolicyEmpty`; `testPublicWithoutConsentLeftOut`; `testPublicButUnreadableListIsRefused` (listing part)
- [ ] **Step 2: Run** LIVE `cjwNewsletterGraphQLTest` — Expected: FAIL
- [ ] **Step 3: Implement** `isAvailable()`, `name()` = `cjw_newsletter/1`, `queryFields()`; `description` from `short_description` as plain text
- [ ] **Step 4: Run** LIVE — Expected: PASS; also `expGraphQLMutationsTest` (kernel-classes, `--filter expGraphQL`) still PASS
- [ ] **Step 5: Commit** `Added: the public newsletter lists on the GraphQL API`

## Task 3.2: Guard

**Files:**
- Create: `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlguard.php`
- Test: `extension/cjw_newsletter/tests/cjwNewsletterGraphQLGuardTest.php` (skips without the kernel's GraphQL classes)

**Interfaces:**
- Produces: `CjwNewsletterGraphQLGuard::refusal( expGraphQLContext $ctx, string $policyFunction ): ?array` → `array( message, code )` or null

- [ ] **Step 1: Write the failing tests** — `testParityWithKernelForSignedInUsers`: for every combination of `MutationsEnabled` (enabled/disabled), `httpMethod` (GET/POST), `authMode` (token/apikey/session), scopes (with/without `graphql:write`), `formTokenChecked` (true/false), with a signed-in user holding the policy, `refusal()` equals `expGraphQLMutations::refusal()` in code and message;
      `testAnonymousPostAllowed` (null while `AnonymousMutations` disabled); `testMissingPolicyForbidden`
- [ ] **Step 2: Run** UNIT `cjwNewsletterGraphQLGuardTest` — Expected: FAIL
- [ ] **Step 3: Implement** rule order of design D3; audit refusals as `newsletter.graphql.mutation.failed`
- [ ] **Step 4: Run** UNIT — Expected: PASS
- [ ] **Step 5: Commit** `Added: the guard of the newsletter mutations, open to anonymous callers`

## Task 3.3: `newsletterSubscribe`

**Files:**
- Modify: `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlextension.php` (`mutationFields()`)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterGraphQLTest.php`

**Interfaces:**
- Consumes: `CjwNewsletterGraphQLGuard::refusal()` (3.2), `CjwNewsletterSignup( 'graphql' )->subscribe()` (2.1), `CjwNewsletterSignupLimits::clientHit()` (2.2)

- [ ] **Step 1: Write the failing tests** — `testAnonymousSubscribeWithAnonymousMutationsOff` (`ACCEPTED`; `createContent` in the same request refused `FORBIDDEN`); `testSubscribeGetRefused`; `testMutationsOffDisabled`; `testKeyWithoutWriteScope`; `testSessionWithoutToken`;
      `testListNotPublicBadInput`; `testStaleVersionNamesCurrent` (message contains `2026-12`); `testSameAnswerForEveryAddress` (new, known, blacklisted, over address limit → identical JSON);
      `testClientLimitRateLimited` (11th → `RATE_LIMITED`); `testRateLimitedMutationLeavesOthers`; `testAuditHasNoAddress`
- [ ] **Step 2: Run** LIVE `cjwNewsletterGraphQLTest` — Expected: FAIL
- [ ] **Step 3: Implement** the resolver: guard → client limit (`cjwnl-client:ip:<REMOTE_ADDR>` | `user:<id>` | `key:<id>`) → service → `expGraphQLError( BAD_USER_INPUT )` with the first error, else the payload; audit `newsletter.graphql.mutation`
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: newsletter sign-up through the GraphQL API with double opt-in`

## Task 3.4: Confirmation link to the front end

**Files:**
- Modify: `extension/cjw_newsletter/classes/cjwnewsletteruser.php` (`sendSubcriptionMail( $mailTemplate, array $extraVariables = array() )` and the two callers)
- Modify: `design/standard/templates/newsletter/mail/subscription_confirmation.tpl`, `subscription_information.tpl` (`$confirm_url` wins over the built link when set)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterGraphQLTest.php`

- [ ] **Step 1: Write the failing tests** — `testConfirmUrlInOptInMail` (`https://front.example.org/newsletter/confirm/{hash}` → mail body has it with the hash), `testNoConfirmUrlLinksToSite`, `testFormMailIgnoresConfirmUrl`, `testInvalidConfirmUrlFallsBackToSite`
- [ ] **Step 2: Run** LIVE — Expected: FAIL
- [ ] **Step 3: Implement**; valid = starts with `https://` and contains `{hash}`, else `eZDebug::writeWarning()` and the site link
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: the opt-in mail of an API sign-up can link to the front end`

## Task 3.5: Remaining API tests

Covered by 3.1–3.4; adds `testPublicButUnreadableListIsRefused` (subscribe part) and `testInterestNotOfferedApi` if not yet there.

- [ ] **Step 1–4:** write, run (FAIL only if a path is missing), fix, PASS; **Step 5:** commit `Tested: newsletter GraphQL refusals`

## Task 3.6: `doc/graphql.md`

- [ ] **Step 1:** Write `extension/cjw_newsletter/doc/graphql.md`: requirements (kernel 6.0.15 or later, 7.0.0 included, `webonyx/graphql-php`), settings, schema (D11), curl and `fetch` examples for list, subscribe, confirm, unsubscribe, limits, answers, consent recording; README links it
- [ ] **Step 2:** Commit `Documented: the newsletter on the GraphQL API`

## Task 4.1: `newsletterConfirm` and `newsletterUnsubscribe`

**Files:**
- Modify: `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlextension.php`
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterGraphQLHashTest.php`

- [ ] **Step 1: Write the failing tests** — `testConfirmTwoPending` (`CONFIRMED`, `listIds` = public ones of A, B; consent rows `on`); `testConfirmListsOnlyPublicIds`; `testUnsubscribeTwice` (both `UNSUBSCRIBED`, one `off` row);
      `testUnknownHashNotFound`; `testBlacklistedNotFound`; `testRemovedPersonNotFound`; policies `newsletter/configure` / `newsletter/unsubscribe` missing → `FORBIDDEN`
- [ ] **Step 2: Run** LIVE `cjwNewsletterGraphQLHashTest` — Expected: FAIL
- [ ] **Step 3: Implement** with `CjwNewsletterUser::fetchByHash()` + `confirmAll()` and `CjwNewsletterSubscription::fetchByHash()` + `unsubscribe()` (skip when `isRemoved()`), status checks as in `configure.php` / `unsubscribe.php`
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: newsletter confirm and unsubscribe through the GraphQL API`

## Task 4.2: Hash limit

- [ ] **Step 1:** `testHashLimit` (31st hash mutation within the hour → `RATE_LIMITED`); **Step 2:** FAIL; **Step 3:** `clientHit( …, 'hash' )` in both resolvers; **Step 4:** PASS; **Step 5:** commit `Added: a per-client limit on newsletter hash mutations`

## Task 4.3: Remaining hash tests

Covered by 4.1/4.2. Run LIVE `cjwNewsletterGraphQLHashTest` once more with a cold INI cache; commit only if a test was added.

## Task 4.4: Docs for confirm and unsubscribe

- [ ] **Step 1:** `doc/graphql.md`: a front end's confirm and unsubscribe pages (read the hash from the path, call the mutation, show the answer; the one-click POST of mail clients still goes to the site); **Step 2:** commit

## Task 5.1: Events

**Files:**
- Create: `extension/cjw_newsletter/classes/graphql/cjwnewslettergraphqlhooks.php`
- Modify: `extension/cjw_newsletter/settings/cjw_newsletter.ini` (own `[ExtensionPointSettings]` block, `Handlers[]=CjwNewsletterGraphQLHooks`)
- Test: `tests/tests/extension/cjw_newsletter/cjwNewsletterGraphQLEventsTest.php` (journal in a temp dir via `expGraphQLEventListener` forced active, as `expGraphQLRealTimeTest` does)

**Interfaces:**
- Produces: `CjwNewsletterGraphQLHooks::subscriptionStatusChanged( CjwNewsletterSubscription $subscription, ?int $oldStatus, bool $bulk ): void`

- [ ] **Step 1: Write the failing tests** — `testConfirmedThroughPageWritesEvent` (one record: `event` `mutation`, `mutation` `newsletterSubscriptionConfirmed`, `objectId` = list object id, no key with the address in the JSON); `testConfirmedThroughApiWritesEvent`;
      `testRemovedWritesUnsubscribed`; `testBulkWritesNothing`; `testConfirmedToApprovedWritesNothing`; `testPendingWritesNothing`
- [ ] **Step 2: Run** LIVE `cjwNewsletterGraphQLEventsTest` — Expected: FAIL
- [ ] **Step 3: Implement** per design D9
- [ ] **Step 4: Run** LIVE — Expected: PASS
- [ ] **Step 5: Commit** `Added: newsletter subscription events on GraphQL webhooks and subscriptions`

## Task 5.2: Event tests

Covered by 5.1.

## Task 5.3: Docs for events

- [ ] **Step 1:** `doc/graphql.md`: webhook example (`Events[]=mutation`, `ClassList[]=cjw_newsletter_list`), subscription example `contentEvents( events: [mutation] ) { mutation objectId }`, why the kind is `mutation`; **Step 2:** commit

## Task 6.1: Changelog and translations

- [ ] **Step 1:** CHANGELOG entry for the next minor release; every new string in the package's translation files (at least ger-DE complete, others marked unfinished); **Step 2:** commit

## Task 6.2: Checks

- [ ] **Step 1:** `git diff --name-only --diff-filter=AM main -- '*.php' | xargs -n1 php -l` — Expected: no error
- [ ] **Step 2:** `rm -f var/cache/ini/*.php`, then `php vendor/bin/phpunit --no-coverage --testsuite cjw_newsletter` with `EXP_TEST_DB_USER`/`EXP_TEST_DB_PASSWORD` — Expected: 0 errors, 0 failures, count of skipped stated
- [ ] **Step 3:** every UNIT file of this plan — Expected: PASS
- [ ] **Step 4:** `php vendor/bin/phpunit --no-coverage --testsuite kernel-classes --filter expGraphQL` — Expected: as before the change
- [ ] **Step 5:** `openspec validate add-newsletter-graphql --strict` — Expected: valid

## Task 6.3: verify.md

- [ ] **Step 1:** Write `verify.md` with each run line and its result from 6.2, the skipped counts and why, and the README/doc sections that describe the behavior; **Step 2:** commit
