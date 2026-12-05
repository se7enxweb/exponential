# Proposal

Feature set 22 of the headless program (bookmarks), after `add-api-mailpreferences`. Meant for upstream
(se7enxweb/exponential). The plan named the services bridge for it; a typed set of its own is smaller for clients and
the bridge's expbookmark reads stay as they are.

## Why

Apps and editor front ends show the user's bookmarks and let them bookmark content.

## What Changes

- The set `bookmarks` (`expApiBookmarkOperations`): list (all or one folder), folders, add, remove; signed-in users,
  their own only; key scope read.

## Capabilities

### New Capabilities
- `api/bookmarks`: the user's bookmarks of content.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
