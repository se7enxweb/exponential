# api/bulk Specification

## Purpose

Lets front ends and agents plan, start, follow and cancel the kernel's content jobs through the API contract.

## Requirements

### Requirement: A dry run writes nothing
`bulk.contentJobs.start` with `dryRun: true` SHALL check the operation as the requesting user and answer its plan
(nodes, locks, the job holding one of them) without creating a job or taking a lock.

#### Scenario: Planning a hide
- **WHEN** a user plans hiding a subtree of five nodes
- **THEN** the answer names 5 nodes and the subtree lock, and no job exists afterwards

### Requirement: Jobs of others
A job SHALL be answered only to its owner, to `content/jobs` and to unlimited `content/remove` (`content/create` for a
copy); for anybody else it SHALL answer 404.

#### Scenario: Another user's job
- **WHEN** a user without content/jobs asks for a job of another user
- **THEN** the answer is 404

### Requirement: Offered types only
`bulk.contentJobs.start` SHALL refuse a type that `[BulkApiSettings] ContentJobTypeList[]` does not name, with 404
`unknown_type`.

#### Scenario: A package install
- **WHEN** a request starts the type packageinstall
- **THEN** the answer is 404 unknown_type
