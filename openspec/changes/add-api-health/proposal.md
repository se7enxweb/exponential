# Proposal

Feature set S3 of the headless program (after `add-api-operation-catalogue` and `add-api-ezjscore-bridge`). Meant for
upstream (se7enxweb/exponential).

## Why

Monitors and dashboards need to know whether an installation can serve and which contract it serves. Today that is
`exp:systeminfo` on the server, Velocity's `/Q/health` (Velocity only) and `expsystem::health` behind ezjscore, none of
them on the contract.

## What Changes

- The set `health` (`expApiHealthOperations`): `health.live` (public, no database), `health.ready` (public; 503 with
  the problem `unavailable` when the database, var, cache or storage fails; check names for `setup/system_info` only)
  and `health.status` (`setup/system_info`, internal: kernel and PHP versions, contract hashes, extensions with
  versions, job queue, webhooks, search engine, checks).
- `exp:api:operations:export` writes the reference document (the core document with the operations of every
  available provider, switched on or not, or of the named sets): what `@exponentialcms/api` is generated from.
- `expApiOperationCatalogue::reference()`, `onlySets()`, `filter()`.

## Capabilities

### New Capabilities
- `api/health`: live, ready and status of the installation on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, one command, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation,
tests. Off by default.
