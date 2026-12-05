# Proposal

Set 6 (media), later part: setting the focal point and crop, after `add-api-search-saved`. Meant for upstream.

## Why

Front ends with an image editor could not set the focal point the aliases follow.

## What Changes

- `media.focalPoint.set` on a draft of the requester (content/edit), through `eZImageAliasHandler::setFocalPoint()`.

## Capabilities

### Modified Capabilities
- `api/media`

## Impact

Kernel: `kernel/classes/api/sets/expapimediaoperations.php`, EN and DE documentation, tests. Off by default.
