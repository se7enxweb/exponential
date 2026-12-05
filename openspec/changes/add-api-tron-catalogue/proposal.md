# Proposal

Feature set S2 of the headless program (after `add-api-operation-catalogue`, `add-api-ezjscore-bridge` and
`add-api-health`). Meant for upstream (se7enxweb/exponential).

## Why

tron's tools carry input and output JSON Schemas, but only an MCP client that speaks `tools/list` can read them, and
nothing tells a client that a tool changed. Agent frameworks and the generated AI tools SDK need the catalogue on the
contract, with a hash per tool and for the catalogue, and a file to generate from.

## What Changes

- The set `tron` (`expApiTronOperations`), available only where tron's classes (`tronRegistry`, `tronTool`,
  `tronFactory`, `tronKernel`) exist. It reads tron's own registry; no tool is described twice.
  - `tron.tools` (`GET /tron/tools`, filters `program` and `write`), `tron.tool` (`GET /tron/tools/{name}`),
    `tron.catalogueHash` (`GET /tron/hash`). Policy `tron/use`, internal (never public).
  - Each tool is listed only when the requester holds its policy (`yes`, or `limited` with `limitedOk`), as tron
    decides for `tools/list`.
  - A hash per tool (SHA-256 of canonical JSON, 16 digits) and a catalogue hash (of the sorted `<name> <hash>` lines),
    both recomputable by a client.
- `exp:tron:catalogue:export [--output=] [--check=]`: the whole catalogue as `tron-catalogue.json` and its `.sha`,
  the reference `@exponentialcms/ai-tools` generates its tool types from.
- No tron release: the provider lives in the kernel and needs nothing new from tron.

## Capabilities

### New Capabilities
- `api/tron`: tron's tool catalogue on the contract, permission-filtered and hashed.

## Impact

Kernel: `kernel/classes/api/sets/`, one command, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation,
tests. Off by default; without tron the set does not exist.
