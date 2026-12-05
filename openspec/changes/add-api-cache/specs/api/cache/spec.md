# api/cache Specification

## Purpose

Shows and purges Exponential's own HTTP caches through the API contract.

## Requirements

### Requirement: The scope cache
`cache.purge` SHALL be refused to an API key without the scope cache, also when its owner holds setup/managecache.

#### Scenario: An edit key
- **WHEN** an administrator's key with the scopes read and edit asks for a purge
- **THEN** the answer is 403 insufficient_scope

### Requirement: A dry run purges nothing
`cache.purge` with dryRun SHALL answer what it would purge and SHALL purge nothing.

#### Scenario: Two tags
- **WHEN** a dry run names c329 and l331
- **THEN** the answer lists both tags and the caches are unchanged
