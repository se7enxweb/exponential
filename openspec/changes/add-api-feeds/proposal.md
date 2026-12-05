# Proposal

Feature set 27 of the headless program (feeds), kernel part, after `add-api-community`. Meant for upstream
(se7enxweb/exponential). The plan named the services bridge and a syndication release; JSON Feed from the RSS exports
needs neither.

## Why

Front ends and apps read JSON; the RSS exports exist only as XML.

## What Changes

- The set `feeds` (`expApiFeedOperations`): `feeds.list` (active exports), `feeds.items` (JSON Feed 1.1 read from the
  export's own Atom, so the items cannot differ from the public address). Public.

## Capabilities

### New Capabilities
- `api/feeds`: the RSS exports as JSON Feed.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
