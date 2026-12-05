# api/migration Specification

## Purpose

Gives the state of the migrations through the API contract, under the GraphQL names clients already use.

## Requirements

### Requirement: The fields taken over unchanged
While the set `migration` is switched on, the GraphQL fields `migrationStatus`, `migrations`, `migrationRuns` and
`migrationRun` SHALL have the arguments, defaults, descriptions and types they had, and the same answers.

#### Scenario: The same query
- **WHEN** a client with `migration/read` sends a query of the four fields before and after the set is switched on
- **THEN** the data of both answers is the same

### Requirement: One definition
The hand-written extension SHALL step aside while the set serves the fields, and serve them while it is off.

#### Scenario: The set off
- **WHEN** the set `migration` is not in `EnabledSetList[]`
- **THEN** `expMigrationGraphQLExtension` serves the fields and REST has no `/migration` route

### Requirement: Read only, not public
The set SHALL offer no mutation and SHALL never be listed to a public request.

#### Scenario: An anonymous request
- **WHEN** an anonymous client reads `/api/content/v1/migration/status`
- **THEN** the answer is 401 and the operation is not in its OpenAPI document
