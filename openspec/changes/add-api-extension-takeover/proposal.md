# Proposal

Part of feature set S16 of the headless program (after `add-api-analytics-audit`). Meant for upstream
(se7enxweb/exponential).

## Why

Extensions defined GraphQL fields by hand before the operation catalogue existed (cjw_newsletter: `newsletterLists`,
`newsletterSubscribe`, `newsletterConfirm`, `newsletterUnsubscribe`). Moving them onto the catalogue gives one contract
(REST, OpenAPI, SDL, hash, contract check) instead of two definitions, but only if clients see the same field names,
arguments, type names, nullability and error codes as before.

## What Changes

- A component schema may carry `x-graphql-name`: the GraphQL type name it keeps (an input type without the suffix
  `Input`, an enum). Checked like a component name: the set prefix, not taken by another component or name.
- `expApiOperationCall::$context`: the `expGraphQLContext` of a call over GraphQL (null over REST and in the console),
  for a set that applies the GraphQL API's own rules (HTTP method, form token, API key scopes, audit).
- `expApiProblem`'s fifth argument: the GraphQL code when it is not the status's (`DISABLED`).
- The set `operations` is served only beside another set that is there, so a set an extension switches on for itself
  adds nothing while its own switch is off.

## Capabilities

### Modified Capabilities
- `api/operations`: the catalogue serves fields an extension defined before, unchanged for clients.

## Impact

Kernel: `kernel/classes/api/` (catalogue, call, problem, GraphQL extension), EN and DE documentation, tests. Nothing
changes for the existing sets.
