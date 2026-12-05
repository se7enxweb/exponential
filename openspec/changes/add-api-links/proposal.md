# Proposal

A new feature set `links` on the API contract: the external links of the content, as the URL management shows them.
Meant for upstream.

## Why

An editor's dashboard or a link report had no way to read which links the link check found broken, which it never
checked, and where a link is used, without the administration's HTML pages.

## What Changes

- `links.list`: the links of published content (`eZURL::fetchList()` with `only_published`), by validity, checked or
  never checked, text, sort, paged.
- `links.get`: one link with the published content that uses it (`eZURLObjectLink::fetchObjectVersionList()`), named
  only where the requester may read it, the rest counted.
- `links.setValid`: what "Set valid" and "Set invalid" of the URL management do (`eZURL::setIsValid()`).
- Policy `url/*`, never a public request; every operation names its problems. Off by default.

## Capabilities

### New Capabilities
- `api/links`

## Impact

Kernel: `kernel/classes/api/sets/expapilinkoperations.php`, `settings/rest.ini` (ProviderList), EN and DE
documentation, a test. No schema change.
