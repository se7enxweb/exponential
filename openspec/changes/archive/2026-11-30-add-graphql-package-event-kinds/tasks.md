# Tasks

All code in the kernel (`kernel/classes/graphql/`, `kernel/private/classes/`), meant for upstream: comments
self-contained, no decision ids. Tests in `tests/tests/kernel/classes/graphql/` (suite `kernel-classes`, no
database), next to `expGraphQLRealTimeTest` and `expGraphQLMutationExtensionTest`; a fixture extension class under
`tests/tests/kernel/classes/graphql/fixtures/`. Each group updates `doc/eng-us/features/6.0/graphql.md` (and its German page) for what it
adds; group 6 adds the CHANGELOG entry.

## 1. Kinds: naming, interface, registry (D1, D2, D4, D5)

- [x] 1.1 `expGraphQLEvents::isPackageKind()`, `isNamespacePattern()`, `isCoreKind()` (plain PHP); the existing
      `isEvent()` unchanged
- [x] 1.2 Interface `expGraphQLEventExtension` (`eventKinds()`), autoload line in `autoload/ezp_kernel.php`
- [x] 1.3 `expGraphQLEventKinds`: `fromExtensions()` with the checks of D1/D2/D4/D5 (pattern, duplicate, no object and
      no policy, field names, field types, at most 20 fields), `forSiteAccess()`, `known()`, `definition()`,
      `refused()`, `enumName()`, `kindOfEnumName()`; autoload line
- [x] 1.4 Test `expGraphQLEventKindsTest`: valid kinds, each refusal with its reason, list order wins a duplicate, an
      unavailable extension contributes nothing, enum name round trip
- [x] 1.5 Docs: "Schema extensions" gets "Event kinds" (interface, declaration, naming, no person data)

## 2. Journal and listener (D3, D4)

- [x] 2.1 `expGraphQLEvents::record()` keeps a `data` map of scalars and scalar lists; `publicFields()` returns `data`
      for package kinds only (core payloads unchanged)
- [x] 2.2 `expGraphQLEventListener::packageEvent()`; `note()` lets object-less package kinds through; field filtering
      and limits (truncate, cut, drop over 8 KB) with warnings naming field and kind, never the value; migration rule
      of D3
- [x] 2.3 Tests in `expGraphQLRealTimeTest`: a package event is written at the end of the request with `data` and the
      object fields; unknown kind → nothing written, error logged; undeclared/mistyped field dropped; too large data;
      nobody listening; migration `none` and `summary`; core kinds and `mutation()` unchanged (existing tests green)
- [x] 2.4 Docs: "Real time" gets "Events of packages" (emitting, fields, limits)

## 3. Webhooks (D6)

- [x] 3.1 `problem()` accepts core kinds, package kinds and namespace patterns; `endpoint()` adds `warnings[]` for
      package kinds and namespaces not registered here
- [x] 3.2 `wants()`: no events named → core kinds only; else the kind named or under a named namespace; class/subtree
      filters as before
- [x] 3.3 `request()`: `data` in the payload event
- [x] 3.4 Tests in `expGraphQLRealTimeTest`: named kind delivered with `data` and header; namespace; empty events gets
      no package kind; unregistered kind → warning, end point active, still delivered; class filter and object-less
      event; an unknown core-like name still a problem
- [x] 3.5 `settings/graphql.ini` comments of `[GraphQLWebhooks]` (package kinds, namespaces); docs "Webhooks"; the
      example page `doc/eng-us/examples/ini-settings/graphql/GraphQLWebhooks.md`

## 4. Subscriptions and schema (D5, D7, D8)

- [x] 4.1 `kindType()` with registered kinds; `contentEvents` without `events` → core kinds only
- [x] 4.2 `ContentEvent.data` and type `ContentEventDatum`; both names in `expGraphQLNaming::RESERVED_TYPES`
- [x] 4.3 `deliverEvent()`: unknown kind skipped; object rule and policy rule of D5
- [x] 4.4 `schemaHash()` includes the kinds and their field names
- [x] 4.5 Tests: a schema with a fixture extension has the enum value and `data`; a subscription to the kind gets the
      event; without `events` it does not; policy `yes` / `limited`; unknown kind skipped; hash changes when a kind is
      added (in `expGraphQLRealTimeTest` / `expGraphQLSchemaTest`)
- [x] 4.6 Docs "Subscriptions": asking for package kinds, `data`

## 5. Setup and console (D9)

- [x] 5.1 Webhook form of Setup > GraphQL: core and registered kinds with descriptions, a check box per registered
      namespace (no new strings to translate); saving keeps every name `isEventName()` accepts
- [x] 5.2 `exp:graphql:status`: block "Event kinds" and refused declarations; `exp:graphql:webhooks`: warnings
- [x] 5.3 Tests: `expGraphQLSetupTest` (form keeps a package kind), `expGraphQLCommandContractTest` (status lists kinds)
- [x] 5.4 Docs: "Console commands", "The playground and the session end point"

## 6. Release note and checks

- [x] 6.1 CHANGELOG entry for this change (files, what changed, the symptom it removes: a webhook naming a package
      kind is refused as a whole; a package event without object never reaches a subscriber)
- [x] 6.2 Suite `kernel-classes` and `lib` with a cold INI cache against the documented baseline; `kernel-private`
      for the commands and the playground; `openspec validate add-graphql-package-event-kinds --strict`
- [x] 6.3 `verify.md` with the run lines and results
- [x] 6.4 Merge into `main`; then `add-newsletter-graphql` can register its kinds
      (its design D9, follow-up)

No CLI script, cronjob or database table is added.
