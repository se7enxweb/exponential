# Proposal

The first of the headless feature sets (plan: many sets such as search, media, editorial, notifications, taxonomy,
SEO, webhooks, accounts, health, each on the one contract). Meant for upstream (se7enxweb/exponential). Depends on
the content contract (pull request "Exponential headless contract": the content REST API v1, the OpenAPI 3.1 document
and the GraphQL SDL from the content classes, the hashes, the contract check).

## Why

The contract describes the content classes. Everything else a headless client needs (search suggestions, image
variations, version diffs, notifications, the health of a site ...) has to be on the same contract, or REST and
GraphQL drift, clients get hand-written shapes, and the contract check cannot see a breaking change. Each feature
set would otherwise build its own REST routes, its own GraphQL fields and its own documentation of both.

## What Changes

- An operation catalogue beside the class catalogue: classes implementing `expApiOperationProvider` (rest.ini
  `[ApiOperationSettings] ProviderList[]`) describe operations once: id, kind, HTTP method and path, input and output
  JSON Schema, policy, API key scope, handler, deprecation. A set is served only where `EnabledSetList[]` names it
  (none by default) and the content API is on.
- From one descriptor: a REST route below `/api/content/v1/<set>`, a GraphQL root field `<set><Name>` (query or
  mutation), the OpenAPI path and components, the SDL types, a part of the schema hash.
- The same call path for both transports (`expApiOperationCatalogue::run()`): policy of the user, scope of the API
  key, input checked against the input schema, problems with stable codes (problem+json in REST, `extensions.code`
  in GraphQL), optional answer check (`ValidateAnswers`).
- What a request sees is filtered by its rights (`visibleTo()`), with only the schemas the visible operations use;
  internal operations never reach a public request.
- The contract check covers operations of every method: an operation removed without deprecation is breaking, a
  deprecated one may go.
- The kernel's own set `operations` lists what a request may call (`/api/content/v1/operations`, `operationsList`).
- `expJsonSchemaValidator` checks `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum`.
- Reserved GraphQL type names: `JSONValue` and the types of the set `operations`.

## Capabilities

### New Capabilities
- `api/operation-catalogue`: feature-set operations on the one contract.

### Modified Capabilities
- The content contract's OpenAPI document, hash and contract check include the operations (none while no set is on).

## Impact

- Kernel: `kernel/classes/api/` (new), two hooks in `kernel/classes/contentapi/` (the document adds the operations,
  the provider adds their routes), `kernel/classes/expjsonschemavalidator.php`, `expGraphQLNaming::RESERVED_TYPES`,
  `settings/rest.ini`, `settings/graphql.ini`, the EN and DE headless documentation, tests in `kernel-classes`. No
  table.
- A default installation is unchanged: no set is on, the document, the SDL and both hashes stay as they are.

## Out of scope

- The feature sets themselves (each its own change).
- TypeScript methods for mutations (the generator gains request bodies in its own change).
