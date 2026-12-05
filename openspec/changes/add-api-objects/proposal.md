# Proposal

Feature set 24 of the headless program (trash, sections, states, relations), after `add-api-navigation`. Meant for
upstream (se7enxweb/exponential).

## Why

Front ends and editor tools need an object's reverse relations ("used in"), its states, the sections and the trash;
the content API answers the fields and outgoing relation fields only.

## What Changes

- The set `objects` (`expApiObjectOperations`), reads only: `objects.relations` (both ways, kinds by the relation bits,
  the attribute of an attribute relation), `objects.states`, `objects.sections` (`section/view`), `objects.trash`
  (`content/restore`). The writes stay where they are (GraphQL mutations, bulk jobs); the set id is `objects` because
  `/content/{}` is a path of the content API.

## Capabilities

### New Capabilities
- `api/objects`: relations, states, sections and the trash.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
