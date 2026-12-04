# Proposal

Feature set S11 of the headless program (after `add-api-i18n`). Meant for upstream (se7enxweb/exponential).

## Why

A headless front end has to route every address the way the site does: redirects of old addresses, moved aliases,
wildcards, not found. The content API's `/resolve` finds content at an alias only. Search engines need `hreflang`
alternates and sitemaps, which today come from extensions rendering HTML or XML.

## What Changes

- The set `seo` (`expApiSeoOperations`):
  - `seo.resolve` (public): exp_url_redirect, then URL aliases (moved, redirecting, other case: 301), then wildcards,
    then system addresses; content the requester may not read is notFound.
  - `seo.alternates` (public, readable location): the alias path per translation, without the PathPrefix.
  - `seo.sitemap` (public): visible main locations of a subtree the requester may read, paged, with lastmod.
  - `seo.redirects` (`content/urltranslator`, internal): the redirects of old addresses.

## Capabilities

### New Capabilities
- `api/seo`: routing and search engine data on the contract.

## Impact

Kernel: `kernel/classes/api/sets/`, `settings/rest.ini` (`ProviderList[]`), EN and DE documentation, tests. Off by
default. Meta data (xrowmetadata release) and redirect writes follow.
