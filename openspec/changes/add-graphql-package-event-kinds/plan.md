# add-graphql-package-event-kinds Implementation Plan

> Implement this plan task by task, in order. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Packages register event kinds of their own for the GraphQL event journal, and webhooks and subscriptions
deliver them when asked for, instead of packages misusing the kind `mutation`.

**Architecture:** An optional interface `expGraphQLEventExtension` on classes of `SchemaExtensionList[]` declares
kinds; a registry `expGraphQLEventKinds` validates them per siteaccess; `expGraphQLEventListener::packageEvent()`
notes events with a declared `data` map; webhooks and subscriptions accept the kinds when named, keep "no events" =
core kinds, and check object and/or policy access.

**Tech Stack:** PHP 8.1–8.5, Exponential kernel GraphQL API (`webonyx/graphql-php` 15), PHPUnit 13.

**Spec:** `specs/graphql/package-event-kinds/spec.md` and `design.md` in this change directory; they win over this
plan.

## Global Constraints

- Kernel change meant for upstream: comments self-contained and English, **no decision ids, no ticket numbers** in
  code; no siteaccess, customer or installation detail in code, tests, docs or commit messages.
- Surgical edits: no reformatting of neighbouring lines in `kernel/classes/graphql/`.
- Core kinds, payloads and `expGraphQLEventListener::mutation()` unchanged; existing tests stay green unchanged.
- `expGraphQLEvents` stays plain PHP (no kernel class needed to read the journal): the pattern helpers live there,
  the registry (needs the extensions) in `expGraphQLEventKinds`.
- Limits (constants on `expGraphQLEventKinds`): `MAX_FIELDS = 20`, `MAX_STRING = 1000`, `MAX_LIST = 100`,
  `MAX_DATA_BYTES = 8192`, `MAX_KIND_LENGTH = 64`; kind pattern `/^[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)+$/`, namespace
  pattern `/^[a-z][a-z0-9]*(\.[a-z][a-z0-9]*)*\.\*$/`, field name pattern `/^[a-z][A-Za-z0-9]*$/`.
- Warnings and errors name kind and field, never a value.
- Tests without database, in `tests/tests/kernel/classes/graphql/`; a fixture class
  `tests/tests/kernel/classes/graphql/fixtures/expGraphQLEventKindsFixtureExtension.php` implementing
  `expGraphQLSchemaExtension` and `expGraphQLEventExtension` (kinds `test.thing.happened` with object,
  `test.account.changed` with policy `user/selfedit`).
- Run lines (from `.github/workflows/tests.yml`), cold INI cache first (`rm -f var/cache/ini/*.php`):
  `vendor/bin/phpunit --no-coverage --testsuite kernel-classes`,
  `vendor/bin/phpunit --no-coverage --testsuite kernel-private`, `vendor/bin/phpunit --no-coverage --testsuite lib`.
  A single file: `vendor/bin/phpunit --no-coverage tests/tests/kernel/classes/graphql/<File>.php`.
- Work in a worktree `exponential-add-graphql-package-event-kinds` (own instructions: on the external disk), `vendor/`
  copied, `php bin/php/ezpgenerateautoloads.php -e`.

---

## Task 1.1: Pattern helpers in the journal class

**Files:** `kernel/classes/graphql/expgraphqlevents.php`; test `tests/tests/kernel/classes/graphql/expGraphQLEventKindsTest.php`

**Scenarios:** A valid kind; An invalid kind

- [ ] **Step 1:** Write `testPackageKindPattern`: `newsletter.subscription.confirmed` yes; `confirmed`, `publish`,
  `Newsletter.x`, `a_b.c`, `a..b`, 65 characters no; `isNamespacePattern( 'newsletter.*' )` yes, `*`, `newsletter*` no;
  `isCoreKind( 'mutation' )` yes, `ping` no
- [ ] **Step 2:** Run the file; expect failures (methods missing)
- [ ] **Step 3:** Add the three static methods with the patterns of the constraints
- [ ] **Step 4:** Run the file and `expGraphQLRealTimeTest`; expect green
- [ ] **Step 5:** Commit

## Task 1.2: Interface `expGraphQLEventExtension`

**Files:** create `kernel/classes/graphql/expgraphqleventextension.php`; `autoload/ezp_kernel.php` (one line, by hand)

- [ ] **Step 1:** In `expGraphQLEventKindsTest`, `testFixtureImplementsTheInterface` (`interface_exists`, fixture
  `instanceof`)
- [ ] **Step 2:** Run; expect failure
- [ ] **Step 3:** Write the interface with the docblock of design D1 (declaration shape; fields carry ids and states,
  never addresses or names) and the autoload line; create the fixture class
- [ ] **Step 4:** Run; expect green
- [ ] **Step 5:** Commit

## Task 1.3: Registry `expGraphQLEventKinds`

**Files:** create `kernel/classes/graphql/expgraphqleventkinds.php`; `autoload/ezp_kernel.php`

**Scenarios:** A kind is known while its extension is available; A kind is unknown where its extension is not
available; An invalid kind; Two extensions declare the same kind; A kind with neither object nor policy

- [ ] **Step 1:** Write tests: `fromExtensions( [fixture] )->known()` lists both kinds with their extension name;
  an extension with `isAvailable() === false` contributes nothing; refusals with reasons (pattern, duplicate — first
  wins, neither object nor policy, 21 fields, bad field name, bad field type); `enumName()` /
  `kindOfEnumName()` round trip; `definition()` of an unknown kind is null
- [ ] **Step 2:** Run; expect failures
- [ ] **Step 3:** Implement `fromExtensions()`, `forSiteAccess()` (cached per request from
  `expGraphQLSchemaExtensions::fromSettings()`, reset method for tests), `known()`, `definition()`, `refused()`,
  `enumName()`, `kindOfEnumName()`, `filterFields( $kind, array $fields )` (returns data and warnings, used in 2.2)
- [ ] **Step 4:** Run; expect green
- [ ] **Step 5:** Commit

## Task 1.5: Docs of the declaration

**Files:** `doc/eng-us/features/6.0/graphql.md` (section "Schema extensions")

- [ ] **Step 1:** Add "Event kinds": the interface, a declaration example (`shop.order.paid` with policy), naming,
  limits, "no person data"
- [ ] **Step 2:** Commit

## Task 2.1: `data` in the record

**Files:** `kernel/classes/graphql/expgraphqlevents.php`; test `expGraphQLRealTimeTest.php`

**Scenarios:** An event with a content object

- [ ] **Step 1:** Extend `testARecordHasTheTypesOfItsFields`: `data` with int, string, bool, int list, string list is
  kept with its types; a nested array inside `data` is dropped; `publicFields()` has `data` for a package kind (an empty
  object when none) and no `data` key for a core kind
- [ ] **Step 2:** Run; expect failure
- [ ] **Step 3:** Implement in `record()` and `publicFields()`
- [ ] **Step 4:** Run the file; expect green (old assertions unchanged)
- [ ] **Step 5:** Commit

## Task 2.2: `packageEvent()` and `note()`

**Files:** `kernel/classes/graphql/expgraphqleventlistener.php`; test `expGraphQLRealTimeTest.php`

**Scenarios:** An event with a content object; An event without a content object; An unknown kind; Nobody listens;
An undeclared field is dropped; Data too large

- [ ] **Step 1:** Write tests with `expGraphQLEventListener::$journal`, `$forceActive` and the registry set from the
  fixture: object kind written at flush with `data` and object fields (object fetched as in the existing listener
  test, or `complete()` skipped by giving `classIdentifier`); policy kind without object written; unknown kind →
  false, nothing pending; object kind without object → false; undeclared `email` dropped; 9 KB string list → event
  without `data`; `forceActive = false` → nothing; migration `none` drops, `summary` writes it individually with
  `migration`
- [ ] **Step 2:** Run; expect failures
- [ ] **Step 3:** Implement `packageEvent()` and the `note()` condition; errors via `eZDebug::writeError`/`writeWarning`
- [ ] **Step 4:** Run the file; expect green
- [ ] **Step 5:** Commit

## Task 2.4: Docs of emitting

**Files:** `doc/eng-us/features/6.0/graphql.md` ("Real time")

- [ ] **Step 1:** "Events of packages": `packageEvent()`, when it writes, limits, what a failure does
- [ ] **Step 2:** Commit

## Task 3.1: `problem()` and `warnings[]`

**Files:** `kernel/classes/graphql/expgraphqlwebhooks.php`; test `expGraphQLRealTimeTest.php`

**Scenarios:** Kind not registered here

- [ ] **Step 1:** Extend `testAnEndPointIsCheckedWhenItIsRead`: `Events[]=shop.order.paid` (not registered) → no
  problem, `warnings` names it; `Events[]=newsletter.*` → no problem; `Events[]=paid` → problem "unknown event"
- [ ] **Step 2:** Run; expect failure
- [ ] **Step 3:** Implement
- [ ] **Step 4:** Run; expect green
- [ ] **Step 5:** Commit

## Task 3.2: `wants()`

**Files:** `expgraphqlwebhooks.php`; test `expGraphQLRealTimeTest.php`

**Scenarios:** Named kind delivered; Namespace delivered; No events named; Filters by class or subtree

- [ ] **Step 1:** Tests: end point without events gets `publish`, not `test.thing.happened`; with
  `test.thing.happened` gets it; with `test.*` gets both test kinds and not `publish`; `ClassList[]=article` and an
  object-less event → not wanted
- [ ] **Step 2:** Run; expect failures
- [ ] **Step 3:** Implement (empty events → `matches()` with `events` = `expGraphQLEvents::ALL`; else own check for
  named kinds and namespaces, then `matches()` without `events`)
- [ ] **Step 4:** Run; expect green, including `testDeliveriesAreRetriedWithBackOffAndThenGivenUp` and
  `testAnEndPointOfSiteaccessesGetsTheirContentOnly` unchanged
- [ ] **Step 5:** Commit

## Task 3.3: Payload

**Files:** `expgraphqlwebhooks.php`; test `expGraphQLRealTimeTest.php` (`testTheRequestOfADelivery`)

- [ ] **Step 1:** Assert a package event's body has `data.contentEvent.event` = dotted kind and `data.contentEvent.data`,
  header `X-Exponential-Event: test.thing.happened`
- [ ] **Step 2:** Run; expect failure (no `data` yet if 2.1 not wired into `request()`; else green — then go on)
- [ ] **Step 3:** Implement if needed
- [ ] **Step 4:** Run; expect green
- [ ] **Step 5:** Commit

## Task 3.5: Settings comments and docs

**Files:** `settings/graphql.ini` (comments only), `doc/eng-us/features/6.0/graphql.md` ("Webhooks"),
`doc/eng-us/examples/ini-settings/graphql/GraphQLWebhooks.md`

- [ ] **Step 1:** Document package kinds and namespaces in `Events[]`, "none named: core kinds only", warnings
- [ ] **Step 2:** Run the tests that read `settings/graphql.ini`, if any (`grep -rl graphql.ini tests/tests`); expect
  green
- [ ] **Step 3:** Commit

## Task 4.1–4.4: Enum, `data`, delivery, hash

**Files:** `kernel/classes/graphql/expgraphqlsubscriptions.php`, `expgraphqlnaming.php`, `expgraphqlschemabuilder.php`;
tests `expGraphQLRealTimeTest.php`, `expGraphQLSchemaTest.php`

**Scenarios:** Subscribing to a package kind; A package switched off; Object-bound event, readable; Object-bound
event, not readable; Policy-bound event with limited access; A package adds a kind

- [ ] **Step 1:** Tests: the schema built with the fixture has `ContentEventKind.test_thing_happened` and
  `ContentEvent.data`; `prepare()` of `contentEvents(events: [test_thing_happened])` sets the dotted kind in its
  filter; `contentEvents` without `events` filters to `ALL`; `deliverEvent()` returns null for an unknown kind, for a
  policy kind when `hasAccessTo` is `limited` (user double as in the existing snapshot tests), data for `yes`;
  `schemaHash()` differs with one more declared kind
- [ ] **Step 2:** Run; expect failures
- [ ] **Step 3:** Implement `kindType()`, `ContentEventDatum`, `RESERVED_TYPES`, `prepare()` mapping of enum names,
  the default of `contentEvents`, `deliverEvent()` rules, `schemaHash()`
- [ ] **Step 4:** Run both files and the whole `kernel-classes` graphql directory; expect green
- [ ] **Step 5:** Commit

## Task 4.6: Docs of subscriptions

**Files:** `doc/eng-us/features/6.0/graphql.md` ("Subscriptions")

- [ ] **Step 1:** Example `subscription { contentEvents(events: [newsletter_subscription_confirmed]) { event data {
  name value } } }`; default without `events`
- [ ] **Step 2:** Commit

## Task 5.1–5.3: Setup and console

**Files:** `kernel/private/classes/views/graphql/playground.php` and its template under `design/`,
`kernel/private/classes/commands/expgraphqlstatus.php`, the webhooks command; tests `expGraphQLSetupTest.php`,
`tests/tests/kernel/private/classes/commands/expGraphQLCommandContractTest.php`

**Scenarios:** The webhook form

- [ ] **Step 1:** Tests: the form's event list contains the registered kinds; saving `test.thing.happened` keeps it;
  `exp:graphql:status` prints "Event kinds" with `test.thing.happened` and a refused declaration
- [ ] **Step 2:** Run; expect failures
- [ ] **Step 3:** Implement (template in the standard and admin4 designs that render the setup page)
- [ ] **Step 4:** Run `kernel-classes` graphql tests and `kernel-private` commands tests; expect green
- [ ] **Step 5:** Commit

## Task 5.4: Docs of setup and console

- [ ] **Step 1:** "Console commands" and "The playground and the session end point"
- [ ] **Step 2:** Commit

## Task 6.1–6.3: Release note and checks

- [ ] **Step 1:** CHANGELOG entry (files, what changed, the symptom it removes)
- [ ] **Step 2:** `rm -f var/cache/ini/*.php`; run `kernel-classes`, `kernel-private`, `lib`; compare with the
  documented baseline; `openspec validate add-graphql-package-event-kinds --strict`
- [ ] **Step 3:** Write `verify.md` with run lines and results
- [ ] **Step 4:** Commit

## Task 6.4: Merge

- [ ] **Step 1:** Merge into `main` with an English description
- [ ] **Step 2:** Note in `add-newsletter-graphql` that the extension point exists (its D9 follow-up)
