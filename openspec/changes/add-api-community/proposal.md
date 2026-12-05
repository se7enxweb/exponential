# Proposal

Feature set 21 of the headless program (community), kernel part, after `add-api-bookmarks`. Meant for upstream
(se7enxweb/exponential). The star ratings of the extension ezstarrating follow as its own release.

## Why

Comments, reviews and poll results are what visitors do on a site; front ends need them typed, with the content
policies deciding who may write and moderate.

## What Changes

- The set `community` (`expApiCommunityOperations`): comments list, add, moderate; reviews list with stars, add;
  poll results. Voting stays `forms.submit`.

## Capabilities

### New Capabilities
- `api/community`: comments, reviews and poll results.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini`, EN and DE documentation, tests. Off by default.
