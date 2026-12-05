# api/operation-catalogue Specification

## Purpose

Lets the kernel and extensions add operations (feature sets) to the one API contract: each operation described once,
served by REST and GraphQL alike, documented in the OpenAPI document and the SDL, hashed and checked for breaking
changes, shown only to who may call it.

## Requirements

### Requirement: Sets are off until switched on
An operation SHALL be served, documented and hashed only when its set is named in `[ApiOperationSettings]
EnabledSetList[]` of the siteaccess and the content API is on there. With no set on, the OpenAPI document, the SDL
and their hashes SHALL be the same as without the catalogue.

#### Scenario: A new installation
- **WHEN** no set is switched on
- **THEN** there is no operation route, no operation field in the GraphQL schema and the schema hash is unchanged

#### Scenario: A set is switched on
- **WHEN** `EnabledSetList[]=health` names an available provider
- **THEN** its operations and those of the set `operations` are served, documented and part of the hash

### Requirement: One descriptor, two formats
Every operation SHALL have a REST route `/api/content/v1/<set><path>` and a GraphQL root field named by its id in
camel case, with the same arguments (required ones non-null), the same answer shape (component schemas and GraphQL
types of the same name) and the same deprecation.

#### Scenario: Parity
- **WHEN** a provider describes a query with a required integer `id` and a component answer
- **THEN** the OpenAPI document has a `get` with a required parameter `id` and the SDL a field `<name>(id: Int!)` of
  the component's type

### Requirement: One call path
Both transports SHALL run an operation through the same checks: the user's policy for the operation, the API key's
scope, and the input against the input schema; refusals SHALL carry the same stable code family (HTTP status and
`code` in problem+json, the matching `extensions.code` in GraphQL).

#### Scenario: Invalid input
- **WHEN** an input breaks the input schema
- **THEN** REST answers 422 with `code` `invalid` and the failed checks, GraphQL an error with `VALIDATION`

#### Scenario: Missing scope
- **WHEN** an API key without the operation's scope calls it
- **THEN** the call is refused with 403 `insufficient_scope`

### Requirement: Shown by permission
The document, the SDL, the GraphQL schema and the operation list SHALL show only the operations the requester may
call and the schemas those use; an operation marked internal SHALL never be shown to a public request. The console
shows every operation that is on.

#### Scenario: Anonymous request
- **WHEN** an anonymous request reads the OpenAPI document
- **THEN** it lists only operations with the policy `public`, without internal ones

### Requirement: Faulty providers are left out whole
A provider with any invalid descriptor or schema SHALL be left out completely, with the reason in the error log.

#### Scenario: A schema without the set prefix
- **WHEN** a provider of the set `fixture` has a schema `Unprefixed`
- **THEN** none of its operations is served and the error log names the schema

### Requirement: Breaking changes are flagged
The contract check SHALL report as breaking an operation of any method removed without being deprecated in the
compared document, and as additive one removed after deprecation.

#### Scenario: Removing a deprecated operation
- **WHEN** an operation deprecated in the exported document is gone
- **THEN** the contract check reports it as additive and passes
