# Proposal

A new feature set `urlaliases` on the API contract: the addresses of a node (generated and custom aliases) and the URL
wildcards, read and managed. Meant for upstream.

## Why

Custom aliases and wildcards could be managed only on the administration's URL alias pages. A headless front end, a
migration or an SEO tool had no way to add a campaign address to a node or a wildcard for an old section without
those pages or the database.

## What Changes

- The actions of the pages become shared functions, called by the pages and by the set:
  `Exponential\View\Kernel\Content\Urlalias::addAlias()`, `removeAliases()`, `audit()` and
  `UrlaliasWildcard::createWildcard()`, `removeWildcards()`, `audit()`. The pages behave as before.
- `urlaliases.node`: generated names and custom aliases of a node through `eZURLAliasQuery`, as the page reads them.
- `urlaliases.node.add`, `urlaliases.node.remove`: one alias at a time; remove only a key of that node's custom aliases.
- `urlaliases.wildcards`, `urlaliases.wildcards.add`, `urlaliases.wildcards.remove`: through
  `eZURLWildcard::fetchFilteredList()` and the page's functions.
- Every answer of the pages (`feedback-*`, `error-*`) maps to success or a named problem; "remove all" is not offered.
- Policy `content/urltranslator`, changes with scope `edit`, never a public request. Off by default.

## Capabilities

### New Capabilities
- `api/urlaliases`

## Impact

Kernel: `kernel/classes/api/sets/expapiurlaliasoperations.php`, the views `urlalias.php` and `urlalias_wildcard.php`
(actions moved into static functions), `settings/rest.ini`, `autoload/ezp_kernel.php`, EN and DE documentation, a test.
No schema change.
